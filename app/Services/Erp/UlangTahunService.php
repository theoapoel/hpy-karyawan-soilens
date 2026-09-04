<?php

namespace App\Services\Erp;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Laporan ulang tahun karyawan (pengganti "Employee Birthday" pada ERP HPY).
 *
 * Membaca tanggal lahir seluruh karyawan aktif, lalu menyusun daftar per bulan
 * berikut usia yang akan dicapai, jarak hari dari hari ini, dan rekap setahun.
 */
class UlangTahunService
{
    public const FIELD = [
        'name', 'employee_name', 'date_of_birth', 'gender', 'department', 'designation',
        'image', 'date_of_joining', 'company', 'status',
    ];

    public function __construct(protected ErpAuthService $auth) {}

    protected function erp(): ErpClient
    {
        return $this->auth->klien();
    }

    /* ---------------------------------------------------------------------
     | Cache
     |-------------------------------------------------------------------- */

    /** Seluruh karyawan aktif (dari cache singkat). */
    public function karyawanAktif(): array
    {
        $ttl = max(0, (int) config('laporan_kehadiran.cache_detik', 120)) * 5;

        if ($ttl === 0) {
            return $this->ambilKaryawan();
        }

        return Cache::remember('laporan-ulang-tahun:v1:karyawan', $ttl, fn () => $this->ambilKaryawan());
    }

    public function lupakan(): void
    {
        Cache::forget('laporan-ulang-tahun:v1:karyawan');
    }

    /* ---------------------------------------------------------------------
     | Penyusunan
     |-------------------------------------------------------------------- */

    /**
     * Daftar ulang tahun pada satu bulan, diurutkan per tanggal.
     *
     * @return array{tahun:int,bulan:int,periode:string,dibuat:string,baris:array,rekap:array,tanpa_tanggal:array}
     */
    public function bulanan(int $tahun, int $bulan, ?string $department = null): array
    {
        $hariIni = now()->startOfDay();
        $karyawan = $this->saring($this->karyawanAktif(), $department);

        $baris = [];
        $tanpaTanggal = [];

        foreach ($karyawan as $k) {
            $lahir = $this->tanggalLahir($k);

            if (! $lahir) {
                $tanpaTanggal[] = ['id' => $k['name'], 'nama' => $k['employee_name'] ?: $k['name'], 'departemen' => $k['department'] ?: null];

                continue;
            }

            if ((int) $lahir->month !== $bulan) {
                continue;
            }

            $baris[] = $this->susunBaris($k, $lahir, $tahun, $hariIni);
        }

        usort($baris, fn ($a, $b) => [$a['hari'], $a['nama']] <=> [$b['hari'], $b['nama']]);

        $rekap = [
            'bulan_ini' => count($baris),
            'hari_ini' => count(array_filter($baris, fn ($b) => $b['jarak'] === 0)),
            'tujuh_hari' => count(array_filter($baris, fn ($b) => $b['jarak'] !== null && $b['jarak'] >= 0 && $b['jarak'] <= 7)),
            'sudah_lewat' => count(array_filter($baris, fn ($b) => $b['jarak'] !== null && $b['jarak'] < 0)),
            'karyawan' => count($karyawan),
            'tanpa_tanggal' => count($tanpaTanggal),
            'rata_usia' => $this->rataUsia($karyawan, $hariIni),
        ];

        return [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'periode' => Carbon::create($tahun, $bulan, 1)->translatedFormat('F Y'),
            'dibuat' => now()->translatedFormat('d F Y H:i'),
            'filter' => ['department' => $department],
            'baris' => $baris,
            'rekap' => $rekap,
            'tanpa_tanggal' => $tanpaTanggal,
        ];
    }

    /** Rekap setahun: jumlah dan beberapa nama per bulan. */
    public function tahunan(int $tahun, ?string $department = null): array
    {
        $hariIni = now()->startOfDay();
        $karyawan = $this->saring($this->karyawanAktif(), $department);
        $perBulan = array_fill(1, 12, []);

        foreach ($karyawan as $k) {
            $lahir = $this->tanggalLahir($k);

            if ($lahir) {
                $perBulan[(int) $lahir->month][] = $this->susunBaris($k, $lahir, $tahun, $hariIni);
            }
        }

        $hasil = [];

        foreach ($perBulan as $bulan => $daftar) {
            usort($daftar, fn ($a, $b) => [$a['hari'], $a['nama']] <=> [$b['hari'], $b['nama']]);

            $hasil[] = [
                'bulan' => $bulan,
                'nama_bulan' => Carbon::create($tahun, $bulan, 1)->translatedFormat('F'),
                'jumlah' => count($daftar),
                'baris' => $daftar,
                'bulan_ini' => $tahun === (int) $hariIni->year && $bulan === (int) $hariIni->month,
            ];
        }

        return $hasil;
    }

    /** Ulang tahun terdekat dari hari ini (untuk dashboard atau pratinjau). */
    public function terdekat(int $jumlah = 5): array
    {
        $hariIni = now()->startOfDay();
        $daftar = [];

        foreach ($this->karyawanAktif() as $k) {
            $lahir = $this->tanggalLahir($k);

            if (! $lahir) {
                continue;
            }

            $berikut = $lahir->copy()->year($hariIni->year);

            if ($berikut->lt($hariIni)) {
                $berikut->addYear();
            }

            $daftar[] = $this->susunBaris($k, $lahir, (int) $berikut->year, $hariIni);
        }

        usort($daftar, fn ($a, $b) => [$a['jarak'], $a['nama']] <=> [$b['jarak'], $b['nama']]);

        return array_slice($daftar, 0, $jumlah);
    }

    protected function susunBaris(array $k, Carbon $lahir, int $tahun, Carbon $hariIni): array
    {
        // 29 Februari pada tahun non-kabisat dirayakan 28 Februari.
        $hariUlangTahun = min((int) $lahir->day, Carbon::create($tahun, (int) $lahir->month, 1)->daysInMonth);
        $tanggal = Carbon::create($tahun, (int) $lahir->month, $hariUlangTahun)->startOfDay();
        $jarak = (int) $hariIni->diffInDays($tanggal, false);

        return [
            'id' => $k['name'],
            'nama' => $k['employee_name'] ?: $k['name'],
            'departemen' => $k['department'] ?: null,
            'jabatan' => $k['designation'] ?: null,
            'gender' => $k['gender'] ?: null,
            'foto' => $k['image'] ?: null,
            'lahir' => $lahir->toDateString(),
            'tanggal' => $tanggal->toDateString(),
            'hari' => (int) $tanggal->day,
            'nama_hari' => $tanggal->translatedFormat('l'),
            'usia' => max(0, $tahun - (int) $lahir->year),
            'jarak' => $jarak,
            'hari_ini' => $jarak === 0,
            'akhir_pekan' => $tanggal->isWeekend(),
            'bergabung' => $k['date_of_joining'] ?: null,
        ];
    }

    protected function rataUsia(array $karyawan, Carbon $hariIni): ?float
    {
        $usia = [];

        foreach ($karyawan as $k) {
            if ($lahir = $this->tanggalLahir($k)) {
                $usia[] = $lahir->diffInYears($hariIni);
            }
        }

        return $usia ? round(array_sum($usia) / count($usia), 1) : null;
    }

    protected function tanggalLahir(array $k): ?Carbon
    {
        if (empty($k['date_of_birth'])) {
            return null;
        }

        try {
            return Carbon::parse($k['date_of_birth'])->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    protected function saring(array $karyawan, ?string $department): array
    {
        if (! $department) {
            return $karyawan;
        }

        return array_values(array_filter($karyawan, fn ($k) => ($k['department'] ?? null) === $department));
    }

    protected function ambilKaryawan(): array
    {
        $hasil = [];
        $mulai = 0;
        $ukuran = 500;

        do {
            $halaman = $this->erp()->getResource('Employee', [['status', '=', 'Active']], self::FIELD, $ukuran, $mulai, 'employee_name asc');
            $hasil = array_merge($hasil, $halaman);
            $mulai += $ukuran;
        } while (count($halaman) === $ukuran && $mulai < 20000);

        return $hasil;
    }
}
