<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $peran = [
            [
                'key' => 'hr_manager',
                'label' => 'Manajer HR',
                'description' => 'Akses seluruh modul, termasuk persetujuan cuti dan pengelolaan data karyawan.',
                'level' => 30,
            ],
            [
                'key' => 'hr_user',
                'label' => 'Staf HR',
                'description' => 'Melihat seluruh data karyawan serta mencatat kehadiran dan absensi.',
                'level' => 20,
            ],
            [
                'key' => 'employee',
                'label' => 'Karyawan',
                'description' => 'Hanya dapat mengakses data dan pengajuan miliknya sendiri.',
                'level' => 10,
            ],
        ];

        foreach ($peran as $item) {
            DB::table('roles')->updateOrInsert(
                ['key' => $item['key']],
                $item + ['created_at' => now(), 'updated_at' => now()],
            );
        }
    }
}
