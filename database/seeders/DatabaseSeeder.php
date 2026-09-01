<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Isi data awal aplikasi.
     *
     * Data pengguna tidak di-seed: akun dibuat otomatis saat pengguna
     * berhasil masuk memakai akun ERP HPY miliknya.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
        ]);
    }
}
