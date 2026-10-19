<?php

namespace App\Services\Erp;

use Illuminate\Support\Carbon;

/**
 * Laporan karyawan yang bekerja pada hari libur
 * (pengganti "Employees Working on a Holiday" pada ERP HPY).
 *
 * Hari libur ditentukan per karyawan lewat PetaLiburService (Holiday List
 * karyawan, lalu bawaan perusahaan, lalu akhir pekan dari konfigurasi).
 * Catatan kehadiran berstatus Hadir, Setengah Hari, atau Kerja dari Rumah
 * pada hari-hari itu dihitung sebagai kerja di hari libur.
 */
class KerjaHariLiburService
{
    public const FIELD = [
        'name', 'employee', 'employee_name', 'attendance_date', 'status', 'shift',
        'working_hours', 'in_time', 'out_time', 'department', 'docstatus',
    ];

    public const STATUS_BEKERJA = ['Present', 'Half Day', 'Work From Home'];

    public function __construct(
        protected ErpAuthService $auth,
        protected PetaLiburService $petaLibur,
    ) {}

    protected function erp(): ErpClient
    {
        return $this->auth->klien();
    }

    public function tercache(Carbon $dari, Carbon $sampai, ?string $employeeId = null, ?string $department = null): array
    {
        $ttl = max(0, (int) config('laporan_kehadiran.cache_detik', 120));

        return $ttl === 0
            ? $this->susun($dari, $sampai, $employeeId, $department)
            : LaporanKehadiranService::cacheLaporan()->remember($this->kunci($dari, $sampai, $employeeId, $department), $ttl, fn () => $this->susun($dari, $sampai, $employeeId, $department));
    }

    public function lupakan(Carbon $dari, Carbon $sampai, ?string $employeeId = null, ?string $department = null): void
    {
        LaporanKehadiranService::cacheLaporan()->forget($this->kunci($dari, $sampai, $employeeId, $department));

        foreach (range((int) $dari->year, (int) $sampai->year) as $tahun) {
            $this->petaLibur->lupakan($tahun);
        }
    }

    protected function kunci(Carbon $dari, Carbon $sampai, ?string $employeeId, ?string $department): string
    {
        return sprintf('laporan-kerja-libur:v2:%s:%s:%s:%s:%s', auth()->id() ?? 'sistem', $dari->toDateString(), $sampai->toDateString(), $employeeId ?: '*', $department ? sha1($department) : '*');
    }

    public function susun(Carbon $dari, Carbon $sampai, ?string $employeeId = null, ?string $department = null): array
    {
        $dari = $dari->copy()->startOfDay();
        $sampai = $sampai->copy()->startOfDay();

        $peta = ['daftar' => [], 'bawaan' => []];

        foreach (range((int) $dari->year, (int) $sampai->year) as $tahun) {
            $p = $this->petaLibur->tahun($tahun);
            $peta['daftar'] = array_replace_recursive($peta['daftar'], $p['daftar']);
            $peta['bawaan'] += $p['bawaan'];
        }

        // Master karyawan: Holiday List dan departemen (kolom department pada Attendance sering kosong).
        $filterKaryawan = $employeeId ? [['name', '=', $employeeId]] : [];
        $karyawan = collect($this->ambilSemua('Employee', $filterKaryawan, ['name', 'employee_name', 'department', 'holiday_list', 'company']))->keyBy('name');

        $filter = [
            ['attendance_date', 'between', [$dari->toDateString(), $sampai->toDateString()]],
            ['status', 'in', self::STATUS_BEKERJA],
        ];

        if (config('laporan_kehadiran.hanya_tersubmit', true)) {
            $filter[] = ['docstatus', '=', 1];
        }

        if ($employeeId) {
            $filter[] = ['employee', '=', $employeeId];
        }

        $baris = [];

        $catatanHadir = app(JamAbsensiService::class)->lengkapi(
            $this->ambilSemua('Attendance', $filter, self::FIELD, 'attendance_date asc, employee_name asc')
        );

        foreach ($catatanHadir as $c) {
            $k = $karyawan->get($c['employee'], []);
            $departemen = $c['department'] ?: ($k['department'] ?? null);

            if ($department && $departemen !== $department) {
                continue;
            }

            $info = $this->petaLibur->libur($peta, $k['holiday_list'] ?? null, $k['company'] ?? null, $c['attendance_date']);

            if (! $info) {
                continue;
            }

            $tanggal = Carbon::parse($c['attendance_date']);

            $baris[] = [
                'nomor' => $c['name'],
                'id' => $c['employee'],
                'nama' => $c['employee_name'] ?: $c['employee'],
                'departemen' => $departemen ?: null,
                'daftar_libur' => $k['holiday_list'] ?? null,
                'tanggal' => $c['attendance_date'],
                'nama_hari' => $tanggal->translatedFormat('l'),
                'jenis' => $info['jenis'],
                'keterangan' => $info['keterangan'],
                'status' => $c['status'],
                'label_status' => LaporanKehadiranService::label($c['status']),
                'kode' => LaporanKehadiranService::kode($c['status']),
                'masuk' => $this->jam($c['in_time'] ?? null),
                'pulang' => $this->jam($c['out_time'] ?? null),
                'jam' => round((float) ($c['working_hours'] ?? 0), 2),
                'shift' => $c['shift'] ?: null,
                'bobot' => $c['status'] === 'Half Day' ? 0.5 : 1,
            ];
        }

        $perKaryawan = [];
        $perTanggal = [];

        foreach ($baris as $b) {
            $pk = &$perKaryawan[$b['id']];
            $pk ??= ['id' => $b['id'], 'nama' => $b['nama'], 'departemen' => $b['departemen'], 'daftar_libur' => $b['daftar_libur'], 'hari' => 0, 'akhir_pekan' => 0, 'libur' => 0, 'jam' => 0.0, 'tanggal' => []];
            $pk['hari'] += $b['bobot'];
            $pk[$b['jenis']]++;
            $pk['jam'] += $b['jam'];
            $pk['tanggal'][] = $b['tanggal'];
            unset($pk);

            $pt = &$perTanggal[$b['tanggal']];
            $pt ??= ['tanggal' => $b['tanggal'], 'nama_hari' => $b['nama_hari'], 'jenis' => $b['jenis'], 'keterangan' => $b['keterangan'], 'jumlah' => 0, 'jam' => 0.0];
            $pt['jumlah']++;
            $pt['jam'] += $b['jam'];

            // Bila pada tanggal yang sama ada libur nasional dan libur mingguan, tampilkan libur nasional.
            if ($b['jenis'] === 'libur') {
                $pt['jenis'] = 'libur';
                $pt['keterangan'] = $b['keterangan'];
            }

            unset($pt);
        }

        $perKaryawan = array_values($perKaryawan);
        usort($perKaryawan, fn ($a, $b) => [$b['hari'], $a['nama']] <=> [$a['hari'], $b['nama']]);
        ksort($perTanggal);

        $karyawanBerdaftar = $karyawan->filter(fn ($k) => $this->petaLibur->punyaDaftar($peta, $k['holiday_list'] ?? null, $k['company'] ?? null))->count();

        return [
            'dari' => $dari->toDateString(),
            'sampai' => $sampai->toDateString(),
            'periode' => $dari->translatedFormat('d M Y').' – '.$sampai->translatedFormat('d M Y'),
            'dibuat' => now()->translatedFormat('d F Y H:i'),
            'filter' => ['employee' => $employeeId, 'department' => $department],
            'baris' => $baris,
            'per_karyawan' => $perKaryawan,
            'per_tanggal' => array_values($perTanggal),
            'rekap' => [
                'catatan' => count($baris),
                'hari' => array_sum(array_column($baris, 'bobot')),
                'karyawan' => count($perKaryawan),
                'akhir_pekan' => count(array_filter($baris, fn ($b) => $b['jenis'] === 'akhir_pekan')),
                'libur' => count(array_filter($baris, fn ($b) => $b['jenis'] === 'libur')),
                'jam' => round(array_sum(array_column($baris, 'jam')), 2),
                'jumlah_daftar_libur' => count($peta['daftar']),
                'karyawan_berdaftar' => $karyawanBerdaftar,
                'karyawan_total' => $karyawan->count(),
                'tanggal_tersibuk' => collect($perTanggal)->sortByDesc('jumlah')->first(),
            ],
        ];
    }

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
}
