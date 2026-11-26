<?php

namespace App\Services\Erp;

use App\Exceptions\ErpException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Laporan kehadiran per bulan atau rentang tanggal: matriks karyawan × tanggal berikut rekap,
 * persentase kehadiran, keterlambatan, dan rincian per hari.
 *
 * Pengganti "Monthly Attendance Sheet" pada ERP HPY. Data tetap dibaca
 * dari doctype Attendance, Employee, dan Holiday List; laporan disusun
 * di sisi portal agar bisa dicari, diurutkan, diekspor, dan dicetak.
 */
class LaporanKehadiranService
{
    public const FIELD = [
        'name', 'employee', 'employee_name', 'attendance_date', 'status', 'leave_type', 'shift',
        'working_hours', 'in_time', 'out_time', 'late_entry', 'early_exit', 'department', 'docstatus',
        'sumber_absensi',
    ];

    public const FIELD_KARYAWAN = [
        'name', 'employee_name', 'department', 'designation', 'status',
        'date_of_joining', 'relieving_date', 'company', 'holiday_list',
    ];

    /**
     * Status kehadiran ERP HPY ditambah status sintetis laporan
     * (Holiday, Weekend, Unmarked, Inactive). `kunci` dipakai sebagai nama
     * kolom rekap; `kode` adalah singkatan pada sel matriks.
     */
    public const STATUS = [
        'Present' => ['kode' => 'H', 'label' => 'Hadir', 'kunci' => 'hadir'],
        'Work From Home' => ['kode' => 'WFH', 'label' => 'Kerja dari Rumah', 'kunci' => 'wfh'],
        'Half Day' => ['kode' => 'SH', 'label' => 'Setengah Hari', 'kunci' => 'setengah'],
        'On Leave' => ['kode' => 'C', 'label' => 'Cuti', 'kunci' => 'cuti'],
        'Absent' => ['kode' => 'A', 'label' => 'Tidak Hadir', 'kunci' => 'absen'],
        'Holiday' => ['kode' => 'L', 'label' => 'Hari Libur', 'kunci' => 'libur'],
        'Weekend' => ['kode' => '', 'label' => 'Akhir Pekan', 'kunci' => 'akhir_pekan'],
        'Unmarked' => ['kode' => '–', 'label' => 'Belum Tercatat', 'kunci' => 'belum'],
        'Inactive' => ['kode' => '', 'label' => 'Belum / Tidak Lagi Bekerja', 'kunci' => 'nonaktif'],
    ];

    /** Urutan status pada keterangan warna dan grafik. */
    public const URUTAN_LEGENDA = ['Present', 'Work From Home', 'Half Day', 'On Leave', 'Absent', 'Holiday', 'Unmarked'];

    /** Bila satu hari punya lebih dari satu catatan, status di atas menang. */
    protected const PRIORITAS = ['Present', 'Half Day', 'Work From Home', 'On Leave', 'Absent'];

    public function __construct(
        protected ErpAuthService $auth,
        protected PetaLiburService $petaLibur,
    ) {}

    protected function erp(): ErpClient
    {
        return $this->auth->klien();
    }

    /* ---------------------------------------------------------------------
     | Cache
     |-------------------------------------------------------------------- */

    /** Laporan dari cache; disusun ulang bila belum ada atau sudah kedaluwarsa. */
    public function tercache(Carbon $dari, Carbon $sampai, ?string $employeeId = null, ?string $department = null, ?string $sumber = null): array
    {
        $ttl = max(0, (int) config('laporan_kehadiran.cache_detik', 120));
        $sumber = self::normalkanSumber($sumber);

        if ($ttl === 0) {
            return $this->susun($dari, $sampai, $employeeId, $department, $sumber);
        }

        return static::cacheLaporan()->remember(
            $this->kunciCache($dari, $sampai, $employeeId, $department, $sumber),
            $ttl,
            fn () => $this->susun($dari, $sampai, $employeeId, $department, $sumber),
        );
    }

    /** Buang laporan dari cache agar pemuatan berikutnya membaca ulang ERP HPY. */
    public function lupakan(Carbon $dari, Carbon $sampai, ?string $employeeId = null, ?string $department = null, ?string $sumber = null): void
    {
        static::cacheLaporan()->forget($this->kunciCache($dari, $sampai, $employeeId, $department, self::normalkanSumber($sumber)));
    }

    /** Label periode: "Agustus 2026" untuk sebulan penuh, selain itu rentang tanggalnya. */
    public static function labelPeriode(Carbon $awal, Carbon $akhir): string
    {
        if ($awal->day === 1 && $akhir->isSameDay($awal->copy()->endOfMonth())) {
            return $awal->translatedFormat('F Y');
        }

        if ($awal->isSameDay($akhir)) {
            return $awal->translatedFormat('j F Y');
        }

        if ($awal->isSameMonth($akhir, true)) {
            return $awal->format('j').' – '.$akhir->translatedFormat('j F Y');
        }

        return $awal->translatedFormat($awal->year === $akhir->year ? 'j M' : 'j M Y').' – '.$akhir->translatedFormat('j M Y');
    }

    /** Nilai penyaring sumber: null (semua), 'mesin', atau 'selain'. */
    public static function normalkanSumber(?string $sumber): ?string
    {
        return in_array($sumber, ['mesin', 'selain'], true) ? $sumber : null;
    }

    /**
     * Pilihan penyaring sumber untuk tampilan: 'selain' = bukan dari mesin
     * (absensi lewat HP, termasuk catatan manual), 'mesin' = hasil import mesin absen.
     */
    public const SUMBER = [
        'selain' => 'HP',
        'mesin' => 'Mesin Absen',
    ];

    /** Sumber yang terpilih saat halaman laporan dibuka. */
    public const SUMBER_BAWAAN = 'selain';

    public const SUMBER_MESIN = 'Mesin Fingerprint';

    /**
     * Store cache untuk laporan besar. Laporan sebulan penuh bisa melebihi
     * `max_allowed_packet` MySQL, jadi jangan disimpan di store `database`.
     */
    public static function cacheLaporan(): \Illuminate\Contracts\Cache\Repository
    {
        return Cache::store(config('laporan_kehadiran.cache_store', 'file'));
    }

    protected function kunciCache(Carbon $dari, Carbon $sampai, ?string $employeeId, ?string $department, ?string $sumber = null): string
    {
        return sprintf(
            'laporan-kehadiran:v4:%s:%s:%s:%s:%s:%s',
            auth()->id() ?? 'sistem',
            $dari->toDateString(),
            $sampai->toDateString(),
            $employeeId ?: '*',
            $department ? sha1($department) : '*',
            $sumber ?: '*',
        );
    }

    /* ---------------------------------------------------------------------
     | Penyusunan laporan
     |-------------------------------------------------------------------- */

    /**
     * Susun laporan untuk rentang tanggal (sebulan penuh atau rentang bebas).
     * Sel tiap baris dikunci dengan tanggal (Y-m-d) karena rentang bisa melintasi bulan.
     *
     * @return array{
     *     tahun: int, bulan: int, periode: string, awal: string, akhir: string, dibuat: string,
     *     sebulan_penuh: bool, lintas_bulan: bool,
     *     filter: array, hari: array, baris: array, harian: array, rekap: array, jenis_cuti: array
     * }
     */
    public function susun(Carbon $dari, Carbon $sampai, ?string $employeeId = null, ?string $department = null, ?string $sumber = null): array
    {
        $awal = $dari->copy()->startOfDay();
        $akhir = $sampai->copy()->startOfDay();

        if ($awal->gt($akhir)) {
            [$awal, $akhir] = [$akhir, $awal];
        }

        $sumber = self::normalkanSumber($sumber);
        $lintasBulan = ! $awal->isSameMonth($akhir, true);

        // Peta libur seluruh tahun yang tercakup rentang.
        $peta = ['daftar' => [], 'bawaan' => []];

        foreach (range((int) $awal->year, (int) $akhir->year) as $tahunLibur) {
            $p = $this->petaLibur->tahun($tahunLibur);
            $peta['daftar'] = array_replace_recursive($peta['daftar'], $p['daftar']);
            $peta['bawaan'] += $p['bawaan'];
        }

        $hari = $this->susunHari($awal, $akhir, $peta, $lintasBulan);
        $karyawan = $this->ambilKaryawan($employeeId, $department);
        $catatan = $this->ambilKehadiran($awal, $akhir, $employeeId);

        // Penyaring sumber: hanya catatan dari mesin fingerprint, atau hanya yang bukan dari mesin.
        if ($sumber) {
            $catatan = array_values(array_filter($catatan, function ($c) use ($sumber) {
                $dariMesin = ($c['sumber_absensi'] ?? '') === self::SUMBER_MESIN;

                return $sumber === 'mesin' ? $dariMesin : ! $dariMesin;
            }));
        }

        // Karyawan yang punya catatan tetapi tidak lagi aktif (mis. keluar di tengah bulan)
        // tetap ditampilkan selama tidak ada penyaring departemen.
        if (! $employeeId && ! $department) {
            $karyawan = $this->lengkapiKaryawanDariCatatan($karyawan, $catatan);
        }

        // Dengan penyaring sumber, tampilkan hanya karyawan yang punya catatan dari sumber itu
        // (kecuali laporan satu karyawan, yang tetap ditampilkan walau kosong).
        if ($sumber && ! $employeeId) {
            $punya = array_flip(array_unique(array_column($catatan, 'employee')));
            $karyawan = array_values(array_filter($karyawan, fn ($k) => isset($punya[$k['name']])));
        }

        $petaCatatan = [];

        foreach ($catatan as $c) {
            $petaCatatan[$c['employee']][$c['attendance_date']][] = $c;
        }

        $baris = [];

        foreach ($karyawan as $k) {
            $baris[] = $this->susunBaris($k, $hari, $petaCatatan[$k['name']] ?? [], $peta);
        }

        $harian = $this->susunHarian($hari, $baris);
        $rekap = $this->susunRekap($baris);

        $jenisCuti = collect($baris)
            ->flatMap(fn ($b) => array_keys($b['cuti_per_jenis']))
            ->unique()
            ->sort()
            ->values()
            ->all();

        return [
            'tahun' => (int) $awal->year,
            'bulan' => (int) $awal->month,
            'periode' => self::labelPeriode($awal, $akhir),
            'awal' => $awal->toDateString(),
            'akhir' => $akhir->toDateString(),
            'sebulan_penuh' => $awal->day === 1 && $akhir->isSameDay($awal->copy()->endOfMonth()),
            'lintas_bulan' => $lintasBulan,
            'dibuat' => now()->translatedFormat('d F Y H:i'),
            'filter' => ['employee' => $employeeId, 'department' => $department, 'sumber' => $sumber],
            'hari' => $hari,
            'baris' => $baris,
            'harian' => $harian,
            'rekap' => $rekap,
            'jenis_cuti' => $jenisCuti,
        ];
    }

    /** Daftar tanggal pada rentang berikut penanda akhir pekan, libur, dan hari ini. */
    protected function susunHari(Carbon $awal, Carbon $akhir, array $peta, bool $lintasBulan = false): array
    {
        $akhirPekan = array_map('intval', (array) config('laporan_kehadiran.akhir_pekan', [0, 6]));
        // Kepala tabel hanya menandai libur umum (Holiday List bawaan perusahaan);
        // libur bergilir per karyawan ditandai pada sel masing-masing.
        $libur = $this->petaLibur->liburUmum($peta);
        $hariIni = now()->startOfDay();

        $hari = [];

        for ($t = $awal->copy(); $t->lte($akhir); $t->addDay()) {
            $kunci = $t->toDateString();

            $hari[] = [
                'tanggal' => $kunci,
                'hari' => (int) $t->day,
                // Kepala kolom: tanggal saja, atau tanggal/bulan bila rentang melintasi bulan.
                'label' => $lintasBulan ? $t->format('j/n') : (string) $t->day,
                'singkat' => $t->translatedFormat('D'),
                'akhir_pekan' => in_array((int) $t->dayOfWeek, $akhirPekan, true),
                'libur' => $libur[$kunci] ?? null,
                'hari_ini' => $t->isSameDay($hariIni),
                'lewat' => $t->lte($hariIni),
            ];
        }

        return $hari;
    }

    /** Satu baris matriks untuk seorang karyawan. */
    protected function susunBaris(array $karyawan, array $hari, array $catatanPerTanggal, array $peta = ['daftar' => [], 'bawaan' => []]): array
    {
        $bergabung = ! empty($karyawan['date_of_joining']) ? Carbon::parse($karyawan['date_of_joining'])->startOfDay() : null;
        $keluar = ! empty($karyawan['relieving_date']) ? Carbon::parse($karyawan['relieving_date'])->startOfDay() : null;

        $sel = [];
        $total = [
            'hadir' => 0, 'wfh' => 0, 'setengah' => 0, 'cuti' => 0, 'absen' => 0,
            'libur' => 0, 'akhir_pekan' => 0, 'belum' => 0, 'nonaktif' => 0,
            'terlambat' => 0, 'pulang_awal' => 0, 'jam' => 0.0,
        ];
        $cutiPerJenis = [];

        foreach ($hari as $h) {
            $daftar = $catatanPerTanggal[$h['tanggal']] ?? [];
            $tanggal = Carbon::parse($h['tanggal']);

            // Libur menurut Holiday List karyawan ini (atau bawaan perusahaan / akhir pekan konfigurasi).
            $liburKaryawan = $this->petaLibur->libur($peta, $karyawan['holiday_list'] ?? null, $karyawan['company'] ?? null, $h['tanggal']);
            $keteranganLibur = $liburKaryawan ? $liburKaryawan['keterangan'] : $h['libur'];

            if ($daftar) {
                $c = $this->pilihCatatan($daftar);
                $status = $c['status'] ?: 'Unmarked';

                $info = [
                    'status' => $status,
                    'kode' => self::kode($status),
                    'masuk' => $this->jam($c['in_time'] ?? null),
                    'pulang' => $this->jam($c['out_time'] ?? null),
                    'jam' => round((float) ($c['working_hours'] ?? 0), 2),
                    'terlambat' => ! empty($c['late_entry']),
                    'pulang_awal' => ! empty($c['early_exit']),
                    'jenis_cuti' => ! empty($c['leave_type']) ? $c['leave_type'] : null,
                    'shift' => ! empty($c['shift']) ? $c['shift'] : null,
                    'nomor' => $c['name'] ?? null,
                    'sumber' => ! empty($c['sumber_absensi']) ? $c['sumber_absensi'] : null,
                    'keterangan' => $liburKaryawan ? 'Bekerja pada hari libur: '.$keteranganLibur : null,
                    'hari_libur' => $liburKaryawan !== null,
                ];

                $total['jam'] += $info['jam'];
                $total['terlambat'] += $info['terlambat'] ? 1 : 0;
                $total['pulang_awal'] += $info['pulang_awal'] ? 1 : 0;

                if ($info['jenis_cuti'] && in_array($status, ['On Leave', 'Half Day'], true)) {
                    $bobot = $status === 'Half Day' ? 0.5 : 1;
                    $cutiPerJenis[$info['jenis_cuti']] = ($cutiPerJenis[$info['jenis_cuti']] ?? 0) + $bobot;
                }
            } else {
                $status = match (true) {
                    ($bergabung && $tanggal->lt($bergabung)) || ($keluar && $tanggal->gt($keluar)) => 'Inactive',
                    ($liburKaryawan['jenis'] ?? null) === 'libur' => 'Holiday',
                    ($liburKaryawan['jenis'] ?? null) === 'akhir_pekan' => 'Weekend',
                    $h['lewat'] => 'Unmarked',
                    default => null,
                };

                $info = [
                    'status' => $status,
                    'kode' => self::kode($status),
                    'masuk' => null,
                    'pulang' => null,
                    'jam' => 0.0,
                    'terlambat' => false,
                    'pulang_awal' => false,
                    'jenis_cuti' => null,
                    'shift' => null,
                    'nomor' => null,
                    'sumber' => null,
                    'keterangan' => $liburKaryawan ? $keteranganLibur : null,
                    'hari_libur' => $liburKaryawan !== null,
                ];
            }

            if ($status && isset(self::STATUS[$status])) {
                $kunci = self::STATUS[$status]['kunci'];
                $total[$kunci] = ($total[$kunci] ?? 0) + 1;
            }

            $sel[$h['tanggal']] = $info;
        }

        // Hari kerja efektif = hari yang seharusnya terisi (hadir, cuti, tidak hadir, belum tercatat).
        $hariKerja = $total['hadir'] + $total['wfh'] + $total['setengah'] + $total['cuti'] + $total['absen'] + $total['belum'];
        $hariHadir = $total['hadir'] + $total['wfh'] + 0.5 * $total['setengah'];

        $total['hari_kerja'] = $hariKerja;
        $total['hari_hadir'] = $hariHadir;
        $total['persen'] = $hariKerja > 0 ? round($hariHadir / $hariKerja * 100, 1) : null;
        $total['jam'] = round($total['jam'], 2);

        return [
            'id' => $karyawan['name'],
            'nama' => $karyawan['employee_name'] ?: $karyawan['name'],
            'departemen' => $karyawan['department'] ?: null,
            'jabatan' => $karyawan['designation'] ?: null,
            'status_karyawan' => $karyawan['status'] ?? null,
            'daftar_libur' => $karyawan['holiday_list'] ?? null,
            'bergabung' => $bergabung?->toDateString(),
            'keluar' => $keluar?->toDateString(),
            'sel' => $sel,
            'total' => $total,
            'cuti_per_jenis' => $cutiPerJenis,
        ];
    }

    /** Jumlah per status untuk setiap tanggal (baris total dan grafik). */
    protected function susunHarian(array $hari, array $baris): array
    {
        $harian = [];

        foreach ($hari as $h) {
            $angka = ['hadir' => 0, 'wfh' => 0, 'setengah' => 0, 'cuti' => 0, 'absen' => 0, 'belum' => 0, 'terlambat' => 0];

            foreach ($baris as $b) {
                $sel = $b['sel'][$h['tanggal']] ?? null;

                if (! $sel || ! $sel['status']) {
                    continue;
                }

                $kunci = self::STATUS[$sel['status']]['kunci'] ?? null;

                if ($kunci && array_key_exists($kunci, $angka)) {
                    $angka[$kunci]++;
                }

                if ($sel['terlambat']) {
                    $angka['terlambat']++;
                }
            }

            $harian[] = [
                'tanggal' => $h['tanggal'],
                'hari' => $h['hari'],
                'label' => $h['label'] ?? (string) $h['hari'],
                'singkat' => $h['singkat'],
                'akhir_pekan' => $h['akhir_pekan'],
                'libur' => $h['libur'],
            ] + $angka;
        }

        return $harian;
    }

    /** Rekap seluruh karyawan pada bulan tersebut. */
    protected function susunRekap(array $baris): array
    {
        $rekap = [
            'karyawan' => count($baris),
            'hadir' => 0, 'wfh' => 0, 'setengah' => 0, 'cuti' => 0, 'absen' => 0, 'belum' => 0, 'libur' => 0,
            'terlambat' => 0, 'pulang_awal' => 0, 'jam' => 0.0, 'hari_kerja' => 0, 'hari_hadir' => 0.0,
        ];

        foreach ($baris as $b) {
            foreach (['hadir', 'wfh', 'setengah', 'cuti', 'absen', 'belum', 'libur', 'terlambat', 'pulang_awal', 'jam', 'hari_kerja', 'hari_hadir'] as $k) {
                $rekap[$k] += $b['total'][$k];
            }
        }

        $rekap['jam'] = round($rekap['jam'], 2);
        $rekap['persen'] = $rekap['hari_kerja'] > 0 ? round($rekap['hari_hadir'] / $rekap['hari_kerja'] * 100, 1) : null;
        $rekap['karyawan_penuh'] = collect($baris)
            ->filter(fn ($b) => $b['total']['hari_kerja'] > 0 && $b['total']['persen'] >= 100)
            ->count();
        $rekap['karyawan_terlambat'] = collect($baris)->filter(fn ($b) => $b['total']['terlambat'] > 0)->count();
        $rekap['karyawan_absen'] = collect($baris)->filter(fn ($b) => $b['total']['absen'] > 0)->count();

        return $rekap;
    }

    /* ---------------------------------------------------------------------
     | Pengambilan data
     |-------------------------------------------------------------------- */

    protected function ambilKaryawan(?string $employeeId, ?string $department): array
    {
        if ($employeeId) {
            return $this->ambilSemua('Employee', [['name', '=', $employeeId]], self::FIELD_KARYAWAN);
        }

        $filter = [['status', '=', 'Active']];

        if ($department) {
            $filter[] = ['department', '=', $department];
        }

        return $this->ambilSemua('Employee', $filter, self::FIELD_KARYAWAN, 'employee_name asc');
    }

    protected function ambilKehadiran(Carbon $awal, Carbon $akhir, ?string $employeeId): array
    {
        $filter = [['attendance_date', 'between', [$awal->toDateString(), $akhir->toDateString()]]];

        if (config('laporan_kehadiran.hanya_tersubmit', true)) {
            $filter[] = ['docstatus', '=', 1];
        }

        if ($employeeId) {
            $filter[] = ['employee', '=', $employeeId];
        }

        $catatan = $this->ambilSemua('Attendance', $filter, $this->fieldKehadiran(), 'attendance_date asc, name asc');

        // Khusus gacima: jam masuk/pulang dilengkapi dari Employee Checkin (no-op di server lain).
        return app(JamAbsensiService::class)->lengkapi($catatan);
    }

    /**
     * Daftar field Attendance yang boleh diminta di server aktif. Custom field
     * sumber_absensi baru ada setelah pengiriman absensi mesin dari portal
     * pernah dijalankan; di server lain (mis. gacima) meminta field itu membuat
     * HPYERP menolak seluruh kueri ("Field not permitted in query").
     * Hasil dicache 1 hari per server.
     */
    protected function fieldKehadiran(): array
    {
        $ada = Cache::remember('erp:attendance-fields:v1', now()->addDay(), function () {
            try {
                $hasil = $this->erp()->callMethod('frappe.desk.form.load.getdoctype', ['doctype' => 'Attendance']);
                $doc = collect($hasil['docs'] ?? [])->firstWhere('name', 'Attendance');

                return collect($doc['fields'] ?? [])->pluck('fieldname')->filter()->values()->all();
            } catch (ErpException $e) {
                return []; // meta tidak terbaca: jangan menebak, pakai daftar lengkap.
            }
        });

        if (! $ada) {
            return self::FIELD;
        }

        return array_values(array_filter(self::FIELD, fn ($f) => $f === 'name' || in_array($f, $ada, true)));
    }

    /** Tambahkan karyawan yang muncul di catatan kehadiran tetapi tidak ada di daftar aktif. */
    protected function lengkapiKaryawanDariCatatan(array $karyawan, array $catatan): array
    {
        $dikenal = array_flip(array_column($karyawan, 'name'));
        $hilang = collect($catatan)
            ->pluck('employee')
            ->unique()
            ->reject(fn ($id) => isset($dikenal[$id]))
            ->values()
            ->all();

        if (! $hilang) {
            return $karyawan;
        }

        $tambahan = $this->ambilSemua('Employee', [['name', 'in', $hilang]], self::FIELD_KARYAWAN, 'employee_name asc');
        $ditemukan = array_flip(array_column($tambahan, 'name'));

        // Karyawan yang dokumennya tidak terbaca (mis. tanpa izin) tetap ditampilkan seadanya.
        foreach ($hilang as $id) {
            if (! isset($ditemukan[$id])) {
                $nama = collect($catatan)->firstWhere('employee', $id)['employee_name'] ?? $id;
                $tambahan[] = [
                    'name' => $id, 'employee_name' => $nama, 'department' => null, 'designation' => null,
                    'status' => null, 'date_of_joining' => null, 'relieving_date' => null,
                ];
            }
        }

        return collect(array_merge($karyawan, $tambahan))
            ->sortBy('employee_name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();
    }

    /** Ambil seluruh dokumen yang cocok, halaman demi halaman. */
    protected function ambilSemua(string $doctype, array $filter, array $field, ?string $urut = null, int $ukuran = 500): array
    {
        $hasil = [];
        $mulai = 0;

        do {
            $halaman = $this->erp()->getResource($doctype, $filter, $field, $ukuran, $mulai, $urut);
            $hasil = array_merge($hasil, $halaman);
            $mulai += $ukuran;
        } while (count($halaman) === $ukuran && $mulai < 20000);

        return $hasil;
    }

    /* ---------------------------------------------------------------------
     | Pembantu
     |-------------------------------------------------------------------- */

    protected function pilihCatatan(array $daftar): array
    {
        if (count($daftar) === 1) {
            return $daftar[0];
        }

        usort($daftar, function ($a, $b) {
            $pa = array_search($a['status'] ?? '', self::PRIORITAS, true);
            $pb = array_search($b['status'] ?? '', self::PRIORITAS, true);

            return ($pa === false ? 99 : $pa) <=> ($pb === false ? 99 : $pb);
        });

        return $daftar[0];
    }

    protected function jam(?string $waktu): ?string
    {
        if (! $waktu) {
            return null;
        }

        try {
            return Carbon::parse($waktu)->format('H:i');
        } catch (\Throwable) {
            return null;
        }
    }

    public static function kode(?string $status): string
    {
        return self::STATUS[$status]['kode'] ?? ($status ? mb_strtoupper(mb_substr($status, 0, 2)) : '');
    }

    public static function label(?string $status): string
    {
        return self::STATUS[$status]['label'] ?? ($status ?: 'Tidak Ada Data');
    }

    /** Nama kelas CSS untuk sel matriks, mis. "sel-hadir". */
    public static function kelasSel(?string $status): string
    {
        $kunci = self::STATUS[$status]['kunci'] ?? 'kosong';

        return 'sel-'.str_replace('_', '-', $kunci);
    }
}
