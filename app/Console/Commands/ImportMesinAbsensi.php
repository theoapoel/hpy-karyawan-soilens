<?php

namespace App\Console\Commands;

use App\Services\AbsensiImportService;
use Illuminate\Console\Command;

/**
 * Import data mesin absensi ZKTeco lewat terminal: daftar karyawan (Excel
 * USERINFO atau daftar HR KODE/NAMA) dan log tap (Excel CHECKINOUT atau
 * attlog.dat dari USB mesin). Logika import ada di AbsensiImportService.
 */
class ImportMesinAbsensi extends Command
{
    protected $signature = 'absensi:import
        {--users= : Path file Excel karyawan mesin (USERINFO atau KODE/NAMA/KETERANGAN)}
        {--checkinout= : Path file log tap (Excel CHECKINOUT atau *_attlog.dat)}
        {--dedup=120 : Abaikan tap berjarak <= N detik dari tap sebelumnya saat rekap}';

    protected $description = 'Import data mesin absensi (karyawan & log tap, Excel atau attlog.dat) lalu hitung rekap harian';

    public function handle(AbsensiImportService $import): int
    {
        $usersFile = $this->option('users');
        $logsFile = $this->option('checkinout');

        if (! $usersFile && ! $logsFile) {
            $this->error('Berikan minimal salah satu: --users=path.xlsx atau --checkinout=path.xlsx|attlog.dat');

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
