<?php

namespace App\Console\Commands;

use App\Exceptions\ErpException;
use App\Services\Erp\ErpClient;
use Illuminate\Console\Command;

/**
 * Uji koneksi dan kredensial ke ERP HPY.
 *
 * Contoh: php artisan erp:test --usr=nama@perusahaan.com --pwd=rahasia
 */
class ErpTestCommand extends Command
{
    protected $signature = 'erp:test
                            {--usr= : Email pengguna ERP HPY}
                            {--pwd= : Kata sandi pengguna ERP HPY}
                            {--doctype=Employee : Data yang dicoba diambil setelah login}';

    protected $description = 'Menguji koneksi ke server ERP HPY';

    public function handle(ErpClient $erp): int
    {
        $this->line('Server ERP HPY : '.config('erp.url'));
        $this->line('Verifikasi SSL : '.(config('erp.verify_ssl') ? 'aktif' : 'nonaktif'));
        $this->line('Kunci API      : '.($erp->hasApiKey() ? 'tersedia' : 'belum diisi'));
        $this->newLine();

        $usr = $this->option('usr') ?: config('erp.user');
        $pwd = $this->option('pwd') ?: config('erp.password');

        try {
            if ($usr && $pwd) {
                $sesi = $erp->login($usr, $pwd);
                $this->info('Login berhasil sebagai: '.($sesi['full_name'] ?? $usr));
                $this->line('Sesi diperoleh : '.substr($sesi['sid'], 0, 12).'…');
            } elseif ($erp->hasApiKey()) {
                $erp->withApiKey();
                $this->info('Menggunakan kunci API server.');
            } else {
                $this->error('Isi ERP_API_KEY/ERP_API_SECRET di .env, atau jalankan dengan --usr dan --pwd.');

                return self::FAILURE;
            }

            $pengguna = $erp->penggunaAktif();
            $this->line('Pengguna aktif : '.($pengguna ?? 'tidak terdeteksi'));

            $doctype = $this->option('doctype');
            $data = $erp->getResource($doctype, [], ['name'], 5);
            $this->info("Berhasil membaca {$doctype}: ".count($data).' baris contoh.');

            foreach ($data as $baris) {
                $this->line('  - '.($baris['name'] ?? '?'));
            }

            $this->newLine();
            $this->info('Koneksi ke ERP HPY berfungsi dengan baik.');

            return self::SUCCESS;
        } catch (ErpException $e) {
            $this->newLine();
            $this->error('Gagal: '.$e->getMessage());

            if ($e->status) {
                $this->line('Kode status: '.$e->status);
            }

            return self::FAILURE;
        }
    }
}
