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
