<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

/**
 * BUKAN pengujian fungsional: alat bantu menyimpan HTML halaman modul
 * (dengan data live ERP) untuk pembuatan panduan bergambar.
 *
 * Jalankan: php artisan test --filter=PanduanHtmlTest
 * Keluaran folder diatur lewat env PANDUAN_DIR; tanpa itu test dilewati.
 */
class PanduanHtmlTest extends TestCase
{
    public function test_simpan_html_halaman_modul(): void
    {
        $dir = env('PANDUAN_DIR');

        if (! $dir) {
            $this->markTestSkipped('PANDUAN_DIR tidak diatur.');
        }

        @mkdir($dir, 0777, true);

        $pengguna = new User([
            'name' => 'Sendy Septian',
            'full_name' => 'Sendy Septian',
            'email' => 'panduan@lokal.test',
            'employee_id' => 'HR-EMP-00015',
            'employee_name' => 'Sendy Septian',
            'company' => 'SOILENS',
            'role' => 'hr_manager',
        ]);
        $pengguna->exists = true;

        $sesi = [config('erp.session_key') => 'dev-api'];

        // Permintaan pertama selalu 404 karena APP_URL memakai sub-path;
        // lakukan sekali sebagai pemanasan.
        $this->get('/login');

        // Halaman daftar (dengan data termuat) untuk seluruh modul.
        foreach (array_keys(config('modul_erp.modul')) as $slug) {
            $r = $this->actingAs($pengguna)->withSession($sesi)->get("/modul/$slug?muat=1&lingkup=semua");
            $r->assertOk();
            file_put_contents("$dir/daftar-$slug.html", $r->getContent());
        }

        // Halaman formulir terbuka untuk modul yang punya formulir.
        foreach (config('modul_erp.modul') as $slug => $k) {
            if (! empty($k['form'])) {
                $r = $this->actingAs($pengguna)->withSession($sesi)->get("/modul/$slug?muat=1&buka=1");
                $r->assertOk();
                file_put_contents("$dir/form-$slug.html", $r->getContent());
            }
        }

        // Contoh halaman detail dari dokumen yang benar-benar ada.
        $detail = [
            'job-applicant' => 'theo@soil.com',
            'separation' => 'HR-EMP-SEP-2025-00001',
            'loan-application' => 'ACC-LOAP-2023-00003',
        ];

        foreach ($detail as $slug => $nomor) {
            $r = $this->actingAs($pengguna)->withSession($sesi)->get("/modul/$slug/".rawurlencode($nomor));

            if ($r->getStatusCode() === 200) {
                file_put_contents("$dir/detail-$slug.html", $r->getContent());
            }
        }

        $this->assertTrue(true);
    }
}
