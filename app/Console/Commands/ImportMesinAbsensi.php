<?php

namespace App\Console\Commands;

use App\Services\AbsensiImportService;
use Illuminate\Console\Command;

/**
 * Import data mesin absensi ZKTeco (USERINFO & CHECKINOUT) dari Excel
 * lewat terminal. Logika import ada di AbsensiImportService.
 */
class ImportMesinAbsensi extends Command
{
    protected $signature = 'absensi:import
        {--users= : Path file Excel USERINFO}
        {--checkinout= : Path file Excel CHECKINOUT}
        {--dedup=120 : Abaikan tap berjarak <= N detik dari tap sebelumnya saat rekap}';

    protected $description = 'Import data mesin absensi (USERINFO & CHECKINOUT) dari Excel lalu hitung rekap harian';

    public function handle(AbsensiImportService $import): int
    {
        $usersFile = $this->option('users');
        $logsFile = $this->option('checkinout');

        if (! $usersFile && ! $logsFile) {
            $this->error('Berikan minimal salah satu: --users=path.xlsx atau --checkinout=path.xlsx');

            return self::FAILURE;
        }

        if ($usersFile) {
            $hasil = $import->importUsers($usersFile);
            $this->info("Users: {$hasil['imported']} karyawan diimport/diperbarui.");
        }

        if ($logsFile) {
            $hasil = $import->importLogs($logsFile);
            $this->info("Log tap: {$hasil['new']} baru, {$hasil['duplicate']} duplikat, {$hasil['skipped']} tidak valid.");

            $rekap = $import->rekapHarian((int) $this->option('dedup'));
            $this->info("Rekap harian: {$rekap['days']} baris user-tanggal diperbarui.");
        }

        return self::SUCCESS;
    }
}
