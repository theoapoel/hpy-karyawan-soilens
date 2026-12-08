<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\FingerprintEmployee;
use App\Services\Erp\ErpAuthService;
use App\Services\Erp\ErpClient;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Kirim rekap harian mesin absensi ke ERP HPY dengan rantai yang sama seperti
 * form Absensi (selfie + GPS) yang dipakai karyawan toko:
 *
 *   Absensi (IN/OUT, tersubmit, time_server = jam tap)
 *     └─ Employee Checkin (IN/OUT, time = jam tap, abs_code → Absensi, device_id = SN mesin)
 *          └─ Attendance (Present, tersubmit, in_time/out_time/working_hours)
 *
 * Client Script "Absensi-Form" memanggil API simpan_attendance/simpan_checkin
 * yang selalu memakai jam sekarang, sehingga untuk data mesin yang sudah lewat
 * ketiga dokumen dibuat langsung dengan field yang sama persis.
 *
 * Hanya PIN yang sudah dipetakan ke Employee ERP yang dikirim. Rekap yang sudah
 * punya nama dokumen ERP dilewati; bila di ERP sudah ada Attendance untuk
 * employee + tanggal yang sama, dokumen itu yang dipakai tanpa membuat duplikat.
 */
class KirimAbsensiService
{
    public const SELFIE_PLACEHOLDER = 'fingerprint-mesin.png';

    public const TIME_ZONE = 'Asia/Jakarta';

    /** Custom field "Sumber Absensi" pada Attendance dan Absensi; nilai untuk data mesin. */
    public const FIELD_SUMBER = 'sumber_absensi';

    public const SUMBER_MESIN = 'Mesin Fingerprint';

    public function __construct(protected ErpAuthService $auth) {}

    /**
     * @return array{dikirim: int, sudah_ada: int, dilewati: int, absensi: int, checkin: int, gagal: array<int, array{pin: int, tanggal: string, pesan: string}>}
     */
    public function kirim(?Carbon $dari = null, ?Carbon $sampai = null, ?callable $progres = null): array
    {
        if (config('erp.rantai_absensi') === 'server') {
            return $this->kirimLewatAbsensi($dari, $sampai, $progres);
        }

        $klien = $this->auth->klien();
        $peta = FingerprintEmployee::whereNotNull('erp_employee')->get()->keyBy('machine_userid');

        $rekap = Attendance::belumDikirim()
            ->whereIn('machine_userid', $peta->keys())
            ->when($dari, fn ($q) => $q->where('work_date', '>=', $dari->toDateString()))
            ->when($sampai, fn ($q) => $q->where('work_date', '<=', $sampai->toDateString()))
            ->orderBy('work_date')->orderBy('machine_userid')
            ->get();

        $hasil = ['dikirim' => 0, 'sudah_ada' => 0, 'dilewati' => 0, 'absensi' => 0, 'checkin' => 0, 'gagal' => []];

        if ($rekap->isEmpty()) {
            return $hasil;
        }

        $employeeIds = $peta->pluck('erp_employee')->values()->all();
        $awal = $rekap->min('work_date')->toDateString();
        $akhir = $rekap->max('work_date')->toDateString();

        // Dokumen yang sudah ada di ERP pada rentang yang sama, untuk mencegah duplikat.
        $attendanceAda = collect($klien->getResource('Attendance', [
            ['employee', 'in', $employeeIds], ['attendance_date', '>=', $awal], ['attendance_date', '<=', $akhir], ['docstatus', '!=', 2],
        ], ['name', 'employee', 'attendance_date'], 5000))->keyBy(fn ($a) => $a['employee'].'|'.$a['attendance_date']);

        $checkinAda = collect($klien->getResource('Employee Checkin', [
            ['employee', 'in', $employeeIds], ['time', '>=', $awal.' 00:00:00'], ['time', '<=', $akhir.' 23:59:59'],
        ], ['name', 'employee', 'time', 'attendance', 'abs_code'], 20000))->keyBy(fn ($c) => $c['employee'].'|'.substr($c['time'], 0, 19));

        $absensiAda = collect($klien->getResource('Absensi', [
            ['employee', 'in', $employeeIds], ['time_server', '>=', $awal.' 00:00:00'], ['time_server', '<=', $akhir.' 23:59:59'], ['docstatus', '!=', 2],
        ], ['name', 'employee', 'time_server'], 20000))->keyBy(fn ($c) => $c['employee'].'|'.substr($c['time_server'], 0, 19));

        $employeeInfo = collect($klien->getResource('Employee', [['name', 'in', $employeeIds]], ['name', 'company', 'user_id'], 1000))->keyBy('name');
        $selfie = $this->selfiePlaceholder($klien);

        foreach ($rekap as $i => $r) {
            $fp = $peta[$r->machine_userid];

            if ($progres) {
                $progres($i + 1, $rekap->count());
            }

            if (! $r->check_in) {
                $hasil['dilewati']++;

                continue;
            }

            try {
                $info = $employeeInfo[$fp->erp_employee] ?? throw new \RuntimeException("Employee {$fp->erp_employee} tidak ditemukan di ERP.");
                $tanggal = $r->work_date->toDateString();
                $isi = ['erp_dikirim_pada' => now()];

                // 1. Absensi IN / OUT
                $isi['erp_absensi_in'] = $this->pastikanAbsensi($klien, $absensiAda, $fp, $info, $r->check_in, 'IN', $selfie, $hasil['absensi']);
                $isi['erp_absensi_out'] = $r->check_out
                    ? $this->pastikanAbsensi($klien, $absensiAda, $fp, $info, $r->check_out, 'OUT', $selfie, $hasil['absensi'])
                    : null;

                // 2. Attendance (buat baru atau pakai yang sudah ada)
                $ada = $attendanceAda[$fp->erp_employee.'|'.$tanggal] ?? null;

                if ($ada) {
                    $isi['erp_attendance'] = $ada['name'];
                    $hasil['sudah_ada']++;
                } else {
                    $doc = $klien->createDocument('Attendance', $this->susunAttendance($fp, $r, $info['company']));
                    $isi['erp_attendance'] = $doc['name'] ?? $doc['data']['name'] ?? null;
                    $attendanceAda[$fp->erp_employee.'|'.$tanggal] = ['name' => $isi['erp_attendance']];
                    $hasil['dikirim']++;
                }

                // 3. Employee Checkin IN / OUT, ditautkan ke Absensi dan Attendance
                $isi['erp_checkin_in'] = $this->pastikanCheckin($klien, $checkinAda, $fp, $info, $r->check_in, 'IN', $isi['erp_attendance'], $isi['erp_absensi_in'], $selfie, $hasil['checkin']);
                $isi['erp_checkin_out'] = $r->check_out
                    ? $this->pastikanCheckin($klien, $checkinAda, $fp, $info, $r->check_out, 'OUT', $isi['erp_attendance'], $isi['erp_absensi_out'], $selfie, $hasil['checkin'])
                    : null;

                $r->forceFill($isi)->save();
            } catch (\Throwable $e) {
                $hasil['gagal'][] = ['pin' => $r->machine_userid, 'tanggal' => $r->work_date->toDateString(), 'pesan' => $e->getMessage()];
            }
        }

        return $hasil;
    }

    /**
     * Pratinjau apa yang akan dikirim: satu baris per rekap belum terkirim, dengan
     * tanda apakah Attendance untuk employee + tanggal itu sudah ada di ERP.
     *
     * @return array{total: int, attendance_baru: int, attendance_ada: int, absensi: int, checkin: int, dilewati: int, baris: array<int, array<string, mixed>>}
     */
    public function pratinjau(?Carbon $dari = null, ?Carbon $sampai = null, int $maksBaris = 200): array
    {
        $klien = $this->auth->klien();
        $peta = FingerprintEmployee::whereNotNull('erp_employee')->get()->keyBy('machine_userid');

        $rekap = Attendance::belumDikirim()
            ->whereIn('machine_userid', $peta->keys())
            ->when($dari, fn ($q) => $q->where('work_date', '>=', $dari->toDateString()))
            ->when($sampai, fn ($q) => $q->where('work_date', '<=', $sampai->toDateString()))
            ->orderBy('work_date')->orderBy('machine_userid')
            ->get();

        $hasil = ['total' => $rekap->count(), 'attendance_baru' => 0, 'attendance_ada' => 0, 'absensi' => 0, 'checkin' => 0, 'dilewati' => 0, 'baris' => []];

        if ($rekap->isEmpty()) {
            return $hasil;
        }

        $attendanceAda = collect($klien->getResource('Attendance', [
            ['employee', 'in', $peta->pluck('erp_employee')->values()->all()],
            ['attendance_date', '>=', $rekap->min('work_date')->toDateString()],
            ['attendance_date', '<=', $rekap->max('work_date')->toDateString()],
            ['docstatus', '!=', 2],
        ], ['name', 'employee', 'attendance_date'], 5000))->keyBy(fn ($a) => $a['employee'].'|'.$a['attendance_date']);

        foreach ($rekap as $r) {
            $fp = $peta[$r->machine_userid];
            $tanggal = $r->work_date->toDateString();
            $ada = $attendanceAda[$fp->erp_employee.'|'.$tanggal]['name'] ?? null;

            if (! $r->check_in) {
                $hasil['dilewati']++;
                $keterangan = 'dilewati: tidak ada jam masuk';
            } else {
                $ada ? $hasil['attendance_ada']++ : $hasil['attendance_baru']++;
                $n = $r->check_out ? 2 : 1;
                $hasil['absensi'] += $n;
                $hasil['checkin'] += $n;
                $keterangan = $ada ? "Attendance sudah ada ({$ada}), hanya Absensi + Checkin" : 'Absensi + Checkin + Attendance baru';
            }

            if (count($hasil['baris']) < $maksBaris) {
                $hasil['baris'][] = [
                    'pin' => $r->machine_userid,
                    'nama' => $fp->erp_employee_name,
                    'employee' => $fp->erp_employee,
                    'tanggal' => $tanggal,
                    'masuk' => $r->check_in?->format('H:i'),
                    'pulang' => $r->check_out?->format('H:i'),
                    'jam' => $r->check_out ? round(abs($r->check_out->diffInMinutes($r->check_in)) / 60, 2) : null,
                    'keterangan' => $keterangan,
                ];
            }
        }

        return $hasil;
    }

    /**
     * Rantai lewat ERP: portal hanya memasukkan Absensi (tersubmit, sumber Mesin
     * Fingerprint); Server Script SERVER_SCRIPT di ERP yang membuat Employee
     * Checkin dan Attendance dengan jam time_server. Dikirim per kelompok lewat
     * frappe.client.insert_many; bila satu kelompok ditolak, isinya dikirim
     * ulang satu per satu agar hanya hari yang bermasalah yang gagal.
     *
     * Absensi yang sudah ada pada jam yang sama tidak dibuat ulang, jadi perintah
     * aman diulang bila terputus di tengah jalan.
     */
    public function kirimLewatAbsensi(?Carbon $dari = null, ?Carbon $sampai = null, ?callable $progres = null, int $rekapPerKelompok = 10): array
    {
        $klien = $this->auth->klien();
        $peta = FingerprintEmployee::whereNotNull('erp_employee')->get()->keyBy('machine_userid');

        $rekap = Attendance::belumDikirim()
            ->whereIn('machine_userid', $peta->keys())
            ->when($dari, fn ($q) => $q->where('work_date', '>=', $dari->toDateString()))
            ->when($sampai, fn ($q) => $q->where('work_date', '<=', $sampai->toDateString()))
            ->orderBy('work_date')->orderBy('machine_userid')
            ->get();

        $hasil = ['dikirim' => 0, 'sudah_ada' => 0, 'dilewati' => 0, 'absensi' => 0, 'checkin' => 0, 'gagal' => []];

        if ($rekap->isEmpty()) {
            return $hasil;
        }

        $employeeIds = $peta->pluck('erp_employee')->values()->all();
        $employeeInfo = $this->denganCobaUlang(fn () => collect($klien->getResource('Employee', [['name', 'in', $employeeIds]], ['name', 'company', 'user_id'], 0))->keyBy('name'));
        $selfie = $this->denganCobaUlang(fn () => $this->selfiePlaceholder($klien));
        $ke = 0;

        foreach ($rekap->groupBy(fn ($r) => $r->work_date->format('Y-m')) as $bulan => $isiBulan) {
            // Absensi yang sudah ada di bulan ini (+1 hari untuk jam pulang lewat tengah malam).
            $awal = Carbon::parse($bulan.'-01');
            $absensiAda = $this->denganCobaUlang(fn () => $this->absensiPadaRentang($klien, $employeeIds, $awal, $awal->copy()->endOfMonth()->addDay()));

            foreach ($isiBulan->chunk($rekapPerKelompok) as $kelompok) {
                $sebelum = $hasil;

                // Bila koneksi putus, kelompok diulang dari awal setelah membaca ulang
                // Absensi di ERP, sehingga yang sempat masuk tidak dibuat dua kali.
                $this->denganCobaUlang(
                    // Bukan arrow fn: $absensiAda dan $hasil harus berupa referensi, bukan salinan.
                    function (bool $ulang) use ($klien, $kelompok, $peta, $employeeInfo, $selfie, &$absensiAda, &$hasil) {
                        $this->prosesKelompok($klien, $kelompok, $peta, $employeeInfo, $selfie, $absensiAda, $hasil, $ulang);
                    },
                    function () use (&$hasil, $sebelum) {
                        $hasil = $sebelum;
                    },
                );

                $ke += $kelompok->count();
                if ($progres) {
                    $progres(min($ke, $rekap->count()), $rekap->count());
                }
            }
        }

        return $hasil;
    }

    /**
     * Jalankan $kerja; bila gagal karena koneksi ke ERP (putus/timeout), tunggu
     * lalu ulangi (maks. 30 kali, jeda 20 detik bertambah hingga 5 menit).
     * $kerja menerima true pada percobaan ulang. Kesalahan lain langsung diteruskan.
     */
    protected function denganCobaUlang(callable $kerja, ?callable $sebelumUlang = null): mixed
    {
        for ($coba = 1; ; $coba++) {
            try {
                return $kerja($coba > 1);
            } catch (\Throwable $e) {
                if (! $this->gangguanKoneksi($e) || $coba >= 30) {
                    throw $e;
                }

                \Illuminate\Support\Facades\Log::warning("Kirim absensi: koneksi ERP terganggu (percobaan {$coba}), diulang. ".$e->getMessage());
                sleep(min(20 * $coba, 300));

                if ($sebelumUlang) {
                    $sebelumUlang();
                }
            }
        }
    }

    /** Kesalahan jaringan (putus, timeout), bukan penolakan data oleh ERP. */
    protected function gangguanKoneksi(\Throwable $e): bool
    {
        for ($x = $e; $x; $x = $x->getPrevious()) {
            if ($x instanceof \GuzzleHttp\Exception\TransferException) {
                return true;
            }

            // Server sibuk / gateway timeout: permintaan bisa saja masih diproses.
            if ($x instanceof \App\Exceptions\ErpException && in_array($x->status, [429, 502, 503, 504], true)) {
                return true;
            }
        }

        return false;
    }

    /** Kirim satu kelompok rekap sebagai Absensi lalu catat nama dokumen ERP di lokal. */
    protected function prosesKelompok(ErpClient $klien, Collection $kelompok, Collection $peta, Collection $employeeInfo, string $selfie, Collection &$absensiAda, array &$hasil, bool $ulang): void
    {
        $waktuKelompok = $kelompok->flatMap(fn ($r) => array_filter([$r->check_in, $r->check_out]));
        $empKelompok = $kelompok->map(fn ($r) => $peta[$r->machine_userid]->erp_employee)->unique()->values()->all();

        if ($ulang && $waktuKelompok->isNotEmpty()) {
            $absensiAda = $absensiAda->merge($this->absensiPadaRentang($klien, $empKelompok, $waktuKelompok->min(), $waktuKelompok->max(), true));
        }

        $docs = [];

        foreach ($kelompok as $r) {
            if (! $r->check_in) {
                $hasil['dilewati']++;

                continue;
            }

            $fp = $peta[$r->machine_userid];
            $info = $employeeInfo[$fp->erp_employee] ?? null;

            if (! $info) {
                $hasil['gagal'][] = ['pin' => $r->machine_userid, 'tanggal' => $r->work_date->toDateString(), 'pesan' => "Employee {$fp->erp_employee} tidak ditemukan di ERP."];

                continue;
            }

            foreach (['IN' => $r->check_in, 'OUT' => $r->check_out] as $jenis => $waktu) {
                if ($waktu && ! isset($absensiAda[$fp->erp_employee.'|'.$waktu->format('Y-m-d H:i:s')])) {
                    $docs[$r->id][] = $this->susunAbsensi($fp, $info, $waktu, $jenis, $selfie);
                }
            }
        }

        $this->masukkanAbsensi($klien, $docs, $kelompok, $hasil);

        if ($waktuKelompok->isEmpty()) {
            return;
        }

        // Baca balik nama Absensi, Checkin, dan Attendance yang dibuat ERP lalu catat di lokal.
        $absensiAda = $absensiAda->merge($this->absensiPadaRentang($klien, $empKelompok, $waktuKelompok->min(), $waktuKelompok->max(), true));

        $namaAbsensi = $kelompok->flatMap(function ($r) use ($peta, $absensiAda) {
            $emp = $peta[$r->machine_userid]->erp_employee;

            return array_filter([
                $r->check_in ? ($absensiAda[$emp.'|'.$r->check_in->format('Y-m-d H:i:s')]['name'] ?? null) : null,
                $r->check_out ? ($absensiAda[$emp.'|'.$r->check_out->format('Y-m-d H:i:s')]['name'] ?? null) : null,
            ]);
        })->values()->all();

        $checkin = $namaAbsensi
            ? collect($klien->getResource('Employee Checkin', [['abs_code', 'in', $namaAbsensi]], ['name', 'abs_code', 'attendance'], 0))->keyBy('abs_code')
            : collect();

        foreach ($kelompok as $r) {
            if (! $r->check_in) {
                continue;
            }

            $emp = $peta[$r->machine_userid]->erp_employee;
            $absIn = $absensiAda[$emp.'|'.$r->check_in->format('Y-m-d H:i:s')]['name'] ?? null;
            $absOut = $r->check_out ? ($absensiAda[$emp.'|'.$r->check_out->format('Y-m-d H:i:s')]['name'] ?? null) : null;

            if (! $absIn || ($r->check_out && ! $absOut)) {
                continue; // gagal, sudah dicatat di $hasil['gagal']
            }

            $ciIn = $checkin[$absIn] ?? null;
            $ciOut = $absOut ? ($checkin[$absOut] ?? null) : null;

            if (! $ciIn || ($absOut && ! $ciOut)) {
                $hasil['gagal'][] = ['pin' => $r->machine_userid, 'tanggal' => $r->work_date->toDateString(), 'pesan' => "Absensi {$absIn} masuk, tetapi Employee Checkin tidak dibuat ERP (periksa Server Script \"".self::SERVER_SCRIPT.'").'];

                continue;
            }

            $r->forceFill([
                'erp_absensi_in' => $absIn,
                'erp_absensi_out' => $absOut,
                'erp_checkin_in' => $ciIn['name'],
                'erp_checkin_out' => $ciOut['name'] ?? null,
                'erp_attendance' => $ciIn['attendance'],
                'erp_dikirim_pada' => now(),
            ])->save();

            $hasil['dikirim']++;
        }
    }

    /** Server Script ERP yang membuat Employee Checkin + Attendance dari Absensi mesin. */
    public const SERVER_SCRIPT = 'Absensi Mesin - Checkin dan Attendance';

    /**
     * Pastikan Server Script SERVER_SCRIPT ada dan isinya sama dengan
     * resources/erp/server-script/absensi-mesin-rantai.py. Mengembalikan
     * 'dibuat', 'diperbarui', atau 'sama'.
     */
    public function pastikanServerScript(): string
    {
        $isi = str_replace("\r\n", "\n", (string) file_get_contents(resource_path('erp/server-script/absensi-mesin-rantai.py')));

        $status = $this->pasangServerScript(self::SERVER_SCRIPT, $isi, [
            'script_type' => 'DocType Event',
            'reference_doctype' => 'Absensi',
            'doctype_event' => 'After Submit',
        ]);

        // Versi API dari logika yang sama: jalankan ulang rantai untuk Absensi mesin
        // yang sudah tersubmit (Absensi tidak bisa di-cancel di soilens).
        $this->pasangServerScript(self::SERVER_SCRIPT_ULANG, self::KEPALA_ULANG.$isi, [
            'script_type' => 'API',
            'api_method' => self::METODE_ULANG,
        ]);

        return $status;
    }

    /** Server Script API yang menjalankan ulang rantai untuk satu Absensi tersubmit. */
    public const SERVER_SCRIPT_ULANG = 'Absensi Mesin - Ulangi Rantai';

    public const METODE_ULANG = 'absensi_mesin_ulangi';

    private const KEPALA_ULANG = <<<'PY'
# API: jalankan ulang rantai Absensi Mesin untuk Absensi yang sudah tersubmit
# (dipanggil portal untuk perbaikan). Logika di bawah sama dengan Server Script
# "Absensi Mesin - Checkin dan Attendance".
doc = frappe.get_doc("Absensi", frappe.form_dict.get("name"))
if doc.docstatus != 1:
    frappe.throw("Absensi " + doc.name + " belum tersubmit")
frappe.response["message"] = doc.name


PY;

    protected function pasangServerScript(string $nama, string $isi, array $jenis): string
    {
        $klien = $this->auth->klien();
        $ada = $klien->getResource('Server Script', [['name', '=', $nama]], ['name', 'script', 'disabled'], 1);
        $data = $jenis + ['script' => $isi, 'disabled' => 0];

        if (! $ada) {
            $klien->createDocument('Server Script', ['name' => $nama, '__newname' => $nama] + $data);

            return 'dibuat';
        }

        if (trim($ada[0]['script']) === trim($isi) && ! $ada[0]['disabled']) {
            return 'sama';
        }

        $klien->updateDocument('Server Script', $nama, $data);

        return 'diperbarui';
    }

    /** Absensi di ERP pada rentang waktu, dikunci "employee|time_server". */
    protected function absensiPadaRentang(ErpClient $klien, array $employeeIds, Carbon $awal, Carbon $akhir, bool $persisJam = false): Collection
    {
        return collect($klien->getResource('Absensi', [
            ['employee', 'in', $employeeIds],
            ['time_server', '>=', $persisJam ? $awal->format('Y-m-d H:i:s') : $awal->toDateString().' 00:00:00'],
            ['time_server', '<=', $persisJam ? $akhir->format('Y-m-d H:i:s') : $akhir->toDateString().' 23:59:59'],
            ['docstatus', '=', 1],
        ], ['name', 'employee', 'time_server'], 0))->keyBy(fn ($c) => $c['employee'].'|'.substr($c['time_server'], 0, 19));
    }

    /**
     * Kirim Absensi satu kelompok sekaligus; bila ditolak, ulangi per hari
     * (IN lalu OUT) dan catat hari yang gagal.
     *
     * @param  array<int, array<int, array<string, mixed>>>  $docs  id rekap => dokumen Absensi
     */
    protected function masukkanAbsensi(ErpClient $klien, array $docs, Collection $kelompok, array &$hasil): void
    {
        $semua = array_merge(...array_values($docs ?: [[]]));

        if (! $semua) {
            return;
        }

        try {
            $klien->callMethod('frappe.client.insert_many', ['docs' => $semua], 'POST');
            $hasil['absensi'] += count($semua);
            $hasil['checkin'] += count($semua);

            return;
        } catch (\Throwable $e) {
            // Koneksi putus/timeout: server mungkin masih memproses, jadi jangan kirim
            // satu per satu sekarang; biarkan kelompok diulang setelah jeda.
            if ($this->gangguanKoneksi($e)) {
                throw $e;
            }
            // ERP menolak isi kelompok: lanjut satu per satu di bawah
        }

        // Bila permintaan tadi sebenarnya sudah diproses ERP (mis. putus karena timeout),
        // Absensi yang sudah masuk tidak boleh dibuat lagi.
        $waktu = collect($semua)->pluck('time_server')->sort()->values();
        $sudahMasuk = $this->absensiPadaRentang(
            $klien,
            collect($semua)->pluck('employee')->unique()->values()->all(),
            Carbon::parse($waktu->first()),
            Carbon::parse($waktu->last()),
            true,
        );

        foreach ($kelompok as $r) {
            foreach ($docs[$r->id] ?? [] as $doc) {
                if (isset($sudahMasuk[$doc['employee'].'|'.$doc['time_server']])) {
                    continue;
                }

                try {
                    $klien->createDocument('Absensi', $doc);
                    $hasil['absensi']++;
                    $hasil['checkin']++;
                } catch (\Throwable $e) {
                    if ($this->gangguanKoneksi($e)) {
                        throw $e;
                    }

                    $hasil['gagal'][] = ['pin' => $r->machine_userid, 'tanggal' => $r->work_date->toDateString(), 'pesan' => "Absensi {$doc['type']} {$doc['time_server']}: ".$e->getMessage()];

                    break; // OUT tanpa IN tidak dikirim
                }
            }
        }
    }

    /** Isi dokumen Absensi untuk satu tap mesin. */
    protected function susunAbsensi(FingerprintEmployee $fp, array $info, Carbon $waktu, string $jenis, string $selfie): array
    {
        return [
            'doctype' => 'Absensi',
            'user' => $info['user_id'] ?: 'Administrator',
            'type' => $jenis,
            'employee' => $fp->erp_employee,
            'nama' => $fp->erp_employee_name,
            'time_server' => $waktu->format('Y-m-d H:i:s'),
            'time_zone' => self::TIME_ZONE,
            'selfie' => $selfie,
            'lokasi_absen' => $this->lokasiMesin($fp),
            'remarks' => $this->keterangan($fp),
            self::FIELD_SUMBER => self::SUMBER_MESIN,
            'docstatus' => 1,
        ];
    }

    /** Buat dokumen Absensi tersubmit bila belum ada pada jam itu; kembalikan namanya. */
    protected function pastikanAbsensi(ErpClient $klien, Collection $ada, FingerprintEmployee $fp, array $info, Carbon $waktu, string $jenis, string $selfie, int &$hitung): string
    {
        $kunci = $fp->erp_employee.'|'.$waktu->format('Y-m-d H:i:s');

        if (isset($ada[$kunci])) {
            return $ada[$kunci]['name'];
        }

        $doc = $klien->createDocument('Absensi', [
            'user' => $info['user_id'] ?: 'Administrator',
            'type' => $jenis,
            'employee' => $fp->erp_employee,
            'nama' => $fp->erp_employee_name,
            'time_server' => $waktu->format('Y-m-d H:i:s'),
            'time_zone' => self::TIME_ZONE,
            'selfie' => $selfie,
            'lokasi_absen' => $this->lokasiMesin($fp),
            'remarks' => $this->keterangan($fp),
            self::FIELD_SUMBER => self::SUMBER_MESIN,
            'docstatus' => 1,
        ]);

        $nama = $doc['name'] ?? $doc['data']['name'] ?? '';
        $ada[$kunci] = ['name' => $nama];
        $hitung++;

        return $nama;
    }

    /** Buat Employee Checkin bila belum ada pada jam itu (field sama seperti API simpan_checkin); kembalikan namanya. */
    protected function pastikanCheckin(ErpClient $klien, Collection $ada, FingerprintEmployee $fp, array $info, Carbon $waktu, string $jenis, ?string $attendance, ?string $absensi, string $selfie, int &$hitung): string
    {
        $kunci = $fp->erp_employee.'|'.$waktu->format('Y-m-d H:i:s');

        if (isset($ada[$kunci])) {
            $perbaikan = [];

            if ($attendance && empty($ada[$kunci]['attendance'])) {
                $perbaikan['attendance'] = $attendance;
            }

            if ($absensi && empty($ada[$kunci]['abs_code'])) {
                $perbaikan['abs_code'] = $absensi;
            }

            if ($perbaikan) {
                $klien->updateDocument('Employee Checkin', $ada[$kunci]['name'], $perbaikan);
            }

            return $ada[$kunci]['name'];
        }

        $doc = $klien->createDocument('Employee Checkin', [
            'employee' => $fp->erp_employee,
            'employee_name' => $fp->erp_employee_name,
            'log_type' => $jenis,
            'time' => $waktu->format('Y-m-d H:i:s'),
            'device_id' => $fp->machine_sn ?: 'fingerprint',
            'attendance' => $attendance,
            'skip_auto_attendance' => 0,
            'abs_code' => $absensi,
            'warehouse' => $this->lokasiMesin($fp),
            'lokasi_absen' => $this->lokasiMesin($fp),
            'remarks' => $this->keterangan($fp),
            'time_zone' => self::TIME_ZONE,
            'selfie_image' => $selfie,
            'company' => $info['company'],
        ]);

        $nama = $doc['name'] ?? $doc['data']['name'] ?? '';
        $ada[$kunci] = ['name' => $nama, 'attendance' => $attendance, 'abs_code' => $absensi];
        $hitung++;

        return $nama;
    }

    protected function susunAttendance(FingerprintEmployee $fp, Attendance $r, string $company): array
    {
        $jam = $r->check_out ? round(abs($r->check_out->diffInMinutes($r->check_in)) / 60, 2) : 0;

        return [
            'employee' => $fp->erp_employee,
            'employee_name' => $fp->erp_employee_name,
            'attendance_date' => $r->work_date->toDateString(),
            'status' => 'Present',
            'company' => $company,
            'in_time' => $r->check_in->format('Y-m-d H:i:s'),
            'out_time' => $r->check_out?->format('Y-m-d H:i:s'),
            'working_hours' => $jam,
            self::FIELD_SUMBER => self::SUMBER_MESIN,
            'docstatus' => 1,
        ];
    }

    /**
     * Pastikan custom field "Sumber Absensi" ada pada Attendance dan Absensi di ERP
     * (definisi di resources/erp/custom-field). Mengembalikan nama doctype yang baru dibuatkan.
     *
     * @return array<int, string>
     */
    public function pastikanCustomField(): array
    {
        $klien = $this->auth->klien();
        $dibuat = [];

        foreach (['Attendance' => 'attendance', 'Absensi' => 'absensi'] as $doctype => $berkas) {
            $ada = $klien->getResource('Custom Field', [['dt', '=', $doctype], ['fieldname', '=', self::FIELD_SUMBER]], ['name'], 1);

            if ($ada) {
                continue;
            }

            $definisi = json_decode((string) file_get_contents(resource_path("erp/custom-field/{$berkas}-".self::FIELD_SUMBER.'.json')), true);
            unset($definisi['doctype']);
            $klien->createDocument('Custom Field', $definisi);
            $dibuat[] = $doctype;
        }

        return $dibuat;
    }

    /**
     * Isi "Sumber Absensi" = Mesin Fingerprint pada dokumen ERP yang pernah dikirim
     * portal tetapi belum bertanda (mis. dikirim sebelum field ini ada).
     *
     * @return array{attendance: int, absensi: int, gagal: array<int, string>}
     */
    public function tandaiSumber(?callable $progres = null): array
    {
        $klien = $this->auth->klien();
        $hasil = ['attendance' => 0, 'absensi' => 0, 'gagal' => []];

        $rows = Attendance::whereNotNull('erp_attendance')->get();
        $namaAtt = $rows->pluck('erp_attendance')->filter()->unique()->values();
        $namaAbs = $rows->flatMap(fn ($r) => [$r->erp_absensi_in, $r->erp_absensi_out])->filter()->unique()->values();

        $belum = [];
        foreach ([['Attendance', $namaAtt, 'attendance'], ['Absensi', $namaAbs, 'absensi']] as [$doctype, $nama, $kunci]) {
            foreach ($nama->chunk(100) as $potong) {
                $ada = $klien->getResource($doctype, [['name', 'in', $potong->values()->all()], [self::FIELD_SUMBER, 'is', 'not set']], ['name'], 1000);
                foreach ($ada as $d) {
                    $belum[] = [$doctype, $d['name'], $kunci];
                }
            }
        }

        foreach ($belum as $i => [$doctype, $nama, $kunci]) {
            if ($progres) {
                $progres($i + 1, count($belum));
            }

            try {
                $klien->updateDocument($doctype, $nama, [self::FIELD_SUMBER => self::SUMBER_MESIN]);
                $hasil[$kunci]++;
            } catch (\Throwable $e) {
                $hasil['gagal'][] = "{$doctype} {$nama}: {$e->getMessage()}";
            }
        }

        return $hasil;
    }

    protected function lokasiMesin(FingerprintEmployee $fp): string
    {
        return 'Mesin Fingerprint'.($fp->machine_sn ? ' '.$fp->machine_sn : '');
    }

    protected function keterangan(FingerprintEmployee $fp): string
    {
        return 'Import mesin fingerprint PIN '.$fp->machine_userid.' ('.$fp->name.')';
    }

    /**
     * URL gambar placeholder untuk field selfie (wajib pada Absensi). Diunggah
     * sekali dari resources/erp/file bila belum ada di ERP.
     */
    protected function selfiePlaceholder(ErpClient $klien): string
    {
        $ada = $klien->getResource('File', [['file_name', '=', self::SELFIE_PLACEHOLDER], ['is_private', '=', 0]], ['file_url'], 1);

        if ($ada) {
            return $ada[0]['file_url'];
        }

        $file = $klien->uploadFile(resource_path('erp/file/'.self::SELFIE_PLACEHOLDER), self::SELFIE_PLACEHOLDER);

        return $file['file_url'] ?? throw new \RuntimeException('Gambar placeholder selfie gagal diunggah ke ERP.');
    }

    /**
     * Batalkan dan hapus dokumen ERP yang pernah dikirim (Checkin, Absensi, lalu
     * Attendance), lalu kosongkan jejaknya di lokal agar bisa dikirim ulang.
     *
     * @return array{attendance: int, absensi: int, checkin: int, gagal: array<int, string>}
     */
    public function tarikKembali(?Carbon $dari = null, ?Carbon $sampai = null, ?callable $progres = null): array
    {
        $klien = $this->auth->klien();
        $rows = Attendance::whereNotNull('erp_attendance')
            ->when($dari, fn ($q) => $q->where('work_date', '>=', $dari->toDateString()))
            ->when($sampai, fn ($q) => $q->where('work_date', '<=', $sampai->toDateString()))
            ->get();

        $hasil = ['attendance' => 0, 'absensi' => 0, 'checkin' => 0, 'gagal' => []];

        foreach ($rows as $i => $r) {
            if ($progres) {
                $progres($i + 1, $rows->count());
            }

            try {
                foreach ([$r->erp_checkin_in, $r->erp_checkin_out] as $n) {
                    if ($n && $this->hapusDokumen($klien, 'Employee Checkin', $n)) {
                        $hasil['checkin']++;
                    }
                }

                foreach ([$r->erp_absensi_in, $r->erp_absensi_out] as $n) {
                    if ($n && $this->hapusDokumen($klien, 'Absensi', $n)) {
                        $hasil['absensi']++;
                    }
                }

                if ($this->hapusDokumen($klien, 'Attendance', $r->erp_attendance)) {
                    $hasil['attendance']++;
                }

                $r->forceFill([
                    'erp_attendance' => null, 'erp_absensi_in' => null, 'erp_absensi_out' => null,
                    'erp_checkin_in' => null, 'erp_checkin_out' => null, 'erp_dikirim_pada' => null,
                ])->save();
            } catch (\Throwable $e) {
                $hasil['gagal'][] = "PIN {$r->machine_userid} {$r->work_date->toDateString()}: {$e->getMessage()}";
            }
        }

        return $hasil;
    }

    /** Batalkan (bila tersubmit) lalu hapus; false bila dokumen sudah tidak ada. */
    protected function hapusDokumen(ErpClient $klien, string $doctype, string $nama): bool
    {
        $d = $klien->getResource($doctype, ['name' => $nama], ['name', 'docstatus'], 1);

        if (! $d) {
            return false;
        }

        if ((int) $d[0]['docstatus'] === 1) {
            $klien->callMethod('frappe.client.cancel', ['doctype' => $doctype, 'name' => $nama], 'POST');
        }

        $klien->deleteDocument($doctype, $nama);

        return true;
    }

    /** Ringkasan untuk tampilan: total rekap terpetakan, sudah/belum dikirim. */
    public function ringkasan(): array
    {
        $pin = FingerprintEmployee::whereNotNull('erp_employee')->pluck('machine_userid');
        $q = Attendance::whereIn('machine_userid', $pin);

        return [
            'terpetakan' => (clone $q)->count(),
            'terkirim' => (clone $q)->whereNotNull('erp_attendance')->count(),
            'belum' => (clone $q)->belumDikirim()->count(),
            'tanpa_peta' => Attendance::whereNotIn('machine_userid', $pin)->count(),
        ];
    }
}
