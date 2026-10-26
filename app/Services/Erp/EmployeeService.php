<?php

namespace App\Services\Erp;

use App\Exceptions\ErpException;
use Illuminate\Support\Facades\Cache;

/**
 * Layanan data karyawan pada ERP HPY.
 */
class EmployeeService
{
    /** Kolom ringkas untuk tampilan daftar. */
    public const FIELD_DAFTAR = [
        'name', 'employee_name', 'user_id', 'status', 'department', 'designation',
        'company', 'date_of_joining', 'image', 'cell_number', 'personal_email', 'gender',
    ];

    /**
     * Umur cache daftar pilihan (jabatan, departemen, perusahaan, dsb.) dalam menit.
     * Dibuat singkat agar master baru di HPYERP cepat muncul di dropdown; tanpa ini
     * perubahan master bisa tertahan sampai cache lama kedaluwarsa.
     */
    public const MENIT_CACHE_PILIHAN = 10;

    public function __construct(protected ErpAuthService $auth) {}

    protected function erp(): ErpClient
    {
        return $this->auth->klien();
    }

    /**
     * Daftar karyawan dengan pencarian dan penyaringan.
     *
     * @return array{data: array, total: int}
     */
    public function daftar(array $filter = [], int $halaman = 1, int $perHalaman = 15): array
    {
        $kondisi = $this->susunFilter($filter);

        $total = $this->erp()->countResource('Employee', $kondisi);

        $data = $this->erp()->getResource(
            'Employee',
            $kondisi,
            self::FIELD_DAFTAR,
            $perHalaman,
            ($halaman - 1) * $perHalaman,
            'employee_name asc',
        );

        return ['data' => $data, 'total' => $total];
    }

    /** Detail lengkap satu karyawan. */
    public function detail(string $id): array
    {
        return $this->erp()->getDocument('Employee', $id);
    }

    /** Cari karyawan berdasarkan akun pengguna. */
    public function cariBerdasarkanEmail(string $email): ?array
    {
        $hasil = $this->erp()->getResource('Employee', ['user_id' => $email], self::FIELD_DAFTAR, 1);

        return $hasil[0] ?? null;
    }

    /** Jumlah karyawan berstatus aktif. */
    public function jumlahAktif(): int
    {
        return $this->erp()->countResource('Employee', ['status' => 'Active']);
    }

    /** Simpan karyawan baru. */
    public function simpan(array $data): array
    {
        return $this->erp()->createDocument('Employee', $data);
    }

    /** Perbarui data karyawan. */
    public function perbarui(string $id, array $data): array
    {
        return $this->erp()->updateDocument('Employee', $id, $data);
    }

    /* ---------------------------------------------------------------------
     | Data pendukung penyaringan
     |-------------------------------------------------------------------- */

    /** Daftar departemen (di-cache 1 jam karena jarang berubah). */
    public function departemen(): array
    {
        return $this->pilihan('Department', 'departemen');
    }

    /** Daftar jabatan. */
    public function jabatan(): array
    {
        return $this->pilihan('Designation', 'jabatan');
    }

    /** Daftar perusahaan. */
    public function perusahaan(): array
    {
        return $this->pilihan('Company', 'perusahaan');
    }

    /** Daftar jenis kelamin yang terdaftar di server. */
    public function jenisKelamin(): array
    {
        return $this->pilihan('Gender', 'jenis-kelamin');
    }

    /** Daftar jenis kepegawaian. */
    public function jenisKepegawaian(): array
    {
        return $this->pilihan('Employment Type', 'jenis-kepegawaian');
    }

    /**
     * Calon penyetuju (cuti, biaya, permintaan sif) berupa akun pengguna ERP yang aktif.
     *
     * @return array<string, string> email akun => nama lengkap
     */
    public function calonPenyetuju(): array
    {
        return Cache::remember('erp:pilihan:penyetuju', now()->addMinutes(self::MENIT_CACHE_PILIHAN), function () {
            try {
                $data = $this->erp()->getResource(
                    'User',
                    [['enabled', '=', 1], ['name', 'not in', ['Administrator', 'Guest']]],
                    ['name', 'full_name'],
                    500,
                    0,
                    'full_name asc',
                );
            } catch (ErpException $e) {
                return [];
            }

            return collect($data)
                ->mapWithKeys(fn ($u) => [$u['name'] => $u['full_name'] ?: $u['name']])
                ->all();
        });
    }

    /**
     * Calon atasan langsung berupa karyawan berstatus aktif.
     *
     * @return array<string, string> nomor karyawan => nama karyawan
     */
    public function calonAtasan(?string $kecuali = null): array
    {
        $daftar = Cache::remember('erp:pilihan:atasan', now()->addMinutes(self::MENIT_CACHE_PILIHAN), function () {
            try {
                $data = $this->erp()->getResource(
                    'Employee',
                    ['status' => 'Active'],
                    ['name', 'employee_name', 'designation'],
                    500,
                    0,
                    'employee_name asc',
                );
            } catch (ErpException $e) {
                return [];
            }

            return collect($data)
                ->mapWithKeys(fn ($k) => [
                    $k['name'] => trim($k['employee_name'].($k['designation'] ? ' — '.$k['designation'] : '')),
                ])
                ->all();
        });

        // Seorang karyawan tidak boleh menjadi atasan dirinya sendiri.
        return $kecuali ? collect($daftar)->except($kecuali)->all() : $daftar;
    }

    /**
     * Daftar nama dokumen master (Department, Designation, Company, dsb.),
     * di-cache 1 jam. Kegagalan ERP tidak ikut di-cache.
     */
    protected function pilihan(string $doctype, string $kunci): array
    {
        $cache = "erp:pilihan:{$kunci}";

        if (($ada = Cache::get($cache)) !== null) {
            return $ada;
        }

        try {
            $hasil = collect($this->erp()->getResource($doctype, [], ['name'], 200, 0, 'name asc'))
                ->pluck('name')
                ->reject(fn ($n) => $n === 'All Departments')
                ->values()
                ->all();
        } catch (ErpException $e) {
            return [];
        }

        Cache::put($cache, $hasil, now()->addMinutes(self::MENIT_CACHE_PILIHAN));

        return $hasil;
    }

    /** Kosongkan cache pilihan agar data baru langsung terlihat. */
    public function segarkanPilihan(): void
    {
        foreach (['departemen', 'jabatan', 'perusahaan', 'jenis-kelamin', 'jenis-kepegawaian', 'penyetuju', 'atasan'] as $kunci) {
            Cache::forget("erp:pilihan:{$kunci}");
        }
    }

    /** Departemen yang benar-benar dipakai pada data karyawan (untuk penyaring). */
    public function departemenTerpakai(): array
    {
        return $this->terpakai('department', 'departemen');
    }

    /** Jabatan yang benar-benar dipakai pada data karyawan (untuk penyaring). */
    public function jabatanTerpakai(): array
    {
        return $this->terpakai('designation', 'jabatan');
    }

    /**
     * Pilihan penyaring: nilai unik kolom pada dokumen Employee. Bila belum ada
     * karyawan yang mengisinya, pakai master ERP (Department non-grup / Designation)
     * supaya penyaring tetap tersedia. Kegagalan ERP tidak ikut di-cache.
     */
    protected function terpakai(string $kolom, string $kunci): array
    {
        $cache = "erp:terpakai:{$kunci}";

        if (($ada = Cache::get($cache)) !== null) {
            return $ada;
        }

        try {
            $nilai = collect($this->erp()->getResource('Employee', [[$kolom, '!=', '']], [$kolom], 1000))
                ->pluck($kolom)
                ->filter()
                ->unique();

            if ($nilai->isEmpty()) {
                $nilai = $kolom === 'department'
                    ? collect($this->erp()->getResource('Department', [['is_group', '=', 0]], ['name'], 500))->pluck('name')
                    : collect($this->erp()->getResource('Designation', [], ['name'], 500))->pluck('name');
            }

            $hasil = $nilai->filter()->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE)->values()->all();
        } catch (ErpException $e) {
            return [];
        }

        Cache::put($cache, $hasil, now()->addMinutes(self::MENIT_CACHE_PILIHAN));

        return $hasil;
    }

    /** Terjemahkan penyaring antarmuka menjadi filter server. */
    protected function susunFilter(array $filter): array
    {
        $kondisi = [];

        if (! empty($filter['status'])) {
            $kondisi[] = ['status', '=', $filter['status']];
        }

        if (! empty($filter['department'])) {
            $kondisi[] = ['department', '=', $filter['department']];
        }

        if (! empty($filter['designation'])) {
            $kondisi[] = ['designation', '=', $filter['designation']];
        }

        if (! empty($filter['company'])) {
            $kondisi[] = ['company', '=', $filter['company']];
        }

        if (! empty($filter['employment_type'])) {
            $kondisi[] = ['employment_type', '=', $filter['employment_type']];
        }

        if (! empty($filter['cari'])) {
            $kondisi[] = ['employee_name', 'like', '%'.$filter['cari'].'%'];
        }

        return $kondisi;
    }
}
