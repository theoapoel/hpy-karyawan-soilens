<?php

namespace App\Console\Commands;

use App\Exceptions\ErpException;
use App\Services\Erp\ErpClient;
use Illuminate\Console\Command;

/**
 * Memasang / memperbarui Print Format "Slip Gaji HPY" di ERP HPY dari
 * resources/erp/print-format/slip-gaji-hpy.html.
 *
 * Contoh: php artisan erp:payroll-format-cetak --tulis --usr=… --pwd=…
 *         php artisan erp:payroll-format-cetak --tulis --uji="Sal Slip/HR-EMP-00004/00001"
 */
class ErpPayrollFormatCetakCommand extends Command
{
    protected $signature = 'erp:payroll-format-cetak
                            {--tulis : Tulis ke ERP HPY (tanpa ini hanya menampilkan ringkasan)}
                            {--uji= : Nomor slip gaji untuk diunduh sebagai PDF percobaan}
                            {--keluaran= : Lokasi berkas PDF percobaan}
                            {--usr= : Email pengguna ERP HPY}
                            {--pwd= : Kata sandi pengguna ERP HPY}';

    protected $description = 'Memasang format cetak slip gaji Indonesia (1 halaman A4) di ERP HPY';

    public function handle(ErpClient $erp): int
    {
        $nama = config('payroll.format_cetak');
        $berkas = resource_path('erp/print-format/slip-gaji-hpy.html');
        $html = file_get_contents($berkas);

        $this->line("Format cetak : $nama");
        $this->line('Sumber       : '.$berkas.' ('.strlen($html).' byte)');

        try {
            if ($this->option('usr') && $this->option('pwd')) {
                $erp->withSession($erp->login($this->option('usr'), $this->option('pwd'))['sid']);
            } else {
                $erp->withApiKey();
            }

            if (! $this->option('tulis')) {
                $this->info('Pratinjau saja. Tambahkan --tulis untuk memasang ke ERP HPY.');

                return self::SUCCESS;
            }

            $data = [
                'doc_type' => 'Salary Slip',
                'module' => 'Payroll',
                'standard' => 'No',
                'custom_format' => 1,
                'print_format_type' => 'Jinja',
                'disabled' => 0,
                'font_size' => 10,
                'margin_top' => 10,
                'margin_bottom' => 10,
                'margin_left' => 12,
                'margin_right' => 12,
                'page_number' => 'Hide',
                'html' => $html,
            ];

            $ada = $erp->getResource('Print Format', [['name', '=', $nama]], ['name'], 1);

            if ($ada) {
                $erp->updateDocument('Print Format', $nama, $data);
                $this->info("Format cetak \"$nama\" diperbarui.");
            } else {
                $erp->createDocument('Print Format', ['name' => $nama] + $data);
                $this->info("Format cetak \"$nama\" dibuat.");
            }

            if ($slip = $this->option('uji')) {
                $pdf = $erp->downloadRaw(config('erp.methods.download_pdf'), [
                    'doctype' => 'Salary Slip', 'name' => $slip, 'format' => $nama, 'no_letterhead' => 1,
                ]);
                $keluaran = $this->option('keluaran') ?: storage_path('app/slip-uji.pdf');
                file_put_contents($keluaran, $pdf);
                $this->info('PDF percobaan: '.$keluaran.' ('.strlen($pdf).' byte)');
            }
        } catch (ErpException $e) {
            $this->error('Gagal: '.$e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
