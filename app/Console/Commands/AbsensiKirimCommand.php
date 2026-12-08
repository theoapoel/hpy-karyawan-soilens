<?php

namespace App\Console\Commands;

use App\Services\KirimAbsensiService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Kirim rekap harian mesin absensi ke ERP HPY (Absensi → Employee Checkin → Attendance),
 * atau tarik kembali (batalkan + hapus) yang pernah dikirim.
 */
class AbsensiKirimCommand extends Command
{
    protected $signature = 'absensi:kirim
        {--dari= : Tanggal awal (Y-m-d), kosong = semua}
        {--sampai= : Tanggal akhir (Y-m-d), kosong = semua}
        {--tarik : Tarik kembali: batalkan dan hapus dokumen ERP yang pernah dikirim}
        {--tandai : Isi "Sumber Absensi" = Mesin Fingerprint pada dokumen yang pernah dikirim tetapi belum bertanda}';

    protected $description = 'Kirim rekap mesin absensi ke ERP HPY sebagai Absensi, Employee Checkin, dan Attendance';

    public function handle(KirimAbsensiService $kirim): int
    {
        $r = $kirim->ringkasan();
        $this->line("Rekap terpetakan: {$r['terpetakan']} (terkirim {$r['terkirim']}, belum {$r['belum']}); tanpa pemetaan: {$r['tanpa_peta']}");

        $dari = $this->option('dari') ? Carbon::parse($this->option('dari')) : null;
        $sampai = $this->option('sampai') ? Carbon::parse($this->option('sampai')) : null;

        $bar = null;
        $progres = function (int $ke, int $total) use (&$bar) {
            $bar ??= tap($this->output->createProgressBar($total))->start();
            $bar->setProgress($ke);
        };

        foreach ($kirim->pastikanCustomField() as $dt) {
            $this->info("Custom field \"Sumber Absensi\" dibuat pada {$dt}.");
        }

        if (config('erp.rantai_absensi') === 'server' && ! $this->option('tarik') && ! $this->option('tandai')) {
            $status = $kirim->pastikanServerScript();
            $this->line('Server Script "'.KirimAbsensiService::SERVER_SCRIPT."\": {$status}.");
        }

        if ($this->option('tandai')) {
            $hasil = $kirim->tandaiSumber($progres);
            $bar?->finish();
            $this->newLine();
            $this->info("Ditandai: {$hasil['attendance']} Attendance, {$hasil['absensi']} Absensi; gagal: ".count($hasil['gagal']));

            foreach ($hasil['gagal'] as $g) {
                $this->error("  $g");
            }

            return $hasil['gagal'] ? self::FAILURE : self::SUCCESS;
        }

        if ($this->option('tarik')) {
            $hasil = $kirim->tarikKembali($dari, $sampai, $progres);
            $bar?->finish();
            $this->newLine();
            $this->info("Ditarik: {$hasil['attendance']} Attendance, {$hasil['absensi']} Absensi, {$hasil['checkin']} Employee Checkin; gagal: ".count($hasil['gagal']));

            foreach ($hasil['gagal'] as $g) {
                $this->error("  $g");
            }

            return $hasil['gagal'] ? self::FAILURE : self::SUCCESS;
        }

        $hasil = $kirim->kirim($dari, $sampai, $progres);
        $bar?->finish();
        $this->newLine();

        $this->info("Attendance dikirim: {$hasil['dikirim']}, sudah ada: {$hasil['sudah_ada']}, dilewati: {$hasil['dilewati']}; Absensi: {$hasil['absensi']}, Checkin: {$hasil['checkin']}; gagal: ".count($hasil['gagal']));

        foreach ($hasil['gagal'] as $g) {
            $this->error("  PIN {$g['pin']} {$g['tanggal']}: {$g['pesan']}");
        }

        return $hasil['gagal'] ? self::FAILURE : self::SUCCESS;
    }
}
