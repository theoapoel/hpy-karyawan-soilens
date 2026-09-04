<?php

namespace Tests\Feature;

use App\Livewire\HR\BirthdayReport;
use App\Models\User;
use App\Services\Erp\UlangTahunService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class LaporanUlangTahunTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost']);
        URL::forceRootUrl('http://localhost');
        Carbon::setTestNow('2026-09-04');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function pengguna(string $peran): User
    {
        $u = new User(['name' => $peran, 'full_name' => 'Uji', 'email' => "$peran@contoh.test", 'role' => $peran, 'employee_id' => 'HR-EMP-00001']);
        $u->id = $peran === 'employee' ? 2 : 1;
        $u->exists = true;

        return $u;
    }

    protected function tiruKaryawan(): void
    {
        $layanan = Mockery::mock(UlangTahunService::class)->makePartial();
        $layanan->shouldReceive('karyawanAktif')->andReturn([
            ['name' => 'HR-EMP-00001', 'employee_name' => 'Alam Budi', 'date_of_birth' => '1990-09-04', 'gender' => 'Male', 'department' => 'Operasional', 'designation' => 'Staf', 'image' => null, 'date_of_joining' => '2020-01-01', 'company' => 'X', 'status' => 'Active'],
            ['name' => 'HR-EMP-00002', 'employee_name' => 'Citra Dewi', 'date_of_birth' => '1995-09-20', 'gender' => 'Female', 'department' => 'Keuangan', 'designation' => 'Staf', 'image' => null, 'date_of_joining' => '2021-01-01', 'company' => 'X', 'status' => 'Active'],
            ['name' => 'HR-EMP-00003', 'employee_name' => 'Dedi', 'date_of_birth' => '2000-02-29', 'gender' => 'Male', 'department' => null, 'designation' => null, 'image' => null, 'date_of_joining' => null, 'company' => 'X', 'status' => 'Active'],
            ['name' => 'HR-EMP-00004', 'employee_name' => 'Eka', 'date_of_birth' => null, 'gender' => null, 'department' => null, 'designation' => null, 'image' => null, 'date_of_joining' => null, 'company' => 'X', 'status' => 'Active'],
        ]);
        $layanan->shouldReceive('lupakan');
        $this->app->instance(UlangTahunService::class, $layanan);
    }

    public function test_layanan_menghitung_usia_jarak_dan_kabisat(): void
    {
        $this->tiruKaryawan();
        $layanan = app(UlangTahunService::class);

        $sep = $layanan->bulanan(2026, 9);
        $this->assertSame(2, $sep['rekap']['bulan_ini']);
        $this->assertSame(1, $sep['rekap']['hari_ini']);
        $this->assertSame(1, $sep['rekap']['tanpa_tanggal']);
        $this->assertSame(36, $sep['baris'][0]['usia']);
        $this->assertSame(0, $sep['baris'][0]['jarak']);
        $this->assertSame(16, $sep['baris'][1]['jarak']);

        $feb = $layanan->bulanan(2026, 2);
        $this->assertSame('2026-02-28', $feb['baris'][0]['tanggal']); // 29 Feb pada tahun non-kabisat

        $tahunan = $layanan->tahunan(2026, 'Keuangan');
        $this->assertSame(1, array_sum(array_column($tahunan, 'jumlah')));
    }

    public function test_hr_melihat_daftar_dengan_usia_dan_ikhtisar_setahun(): void
    {
        $this->tiruKaryawan();

        $k = Livewire::actingAs($this->pengguna('hr_manager'))
            ->test(BirthdayReport::class, ['bulan' => 9, 'tahun' => 2026])
            ->call('muat')
            ->assertSee('Alam Budi')
            ->assertSee('Citra Dewi')
            ->assertSee('Usia ke-36')
            ->assertSee('Hari ini')
            ->assertSee('belum memiliki tanggal lahir')
            ->assertSeeHtml('/ulang-tahun/excel');

        $k->set('cari', 'citra')->assertDontSeeHtml('ut-HR-EMP-00001')->assertSeeHtml('ut-HR-EMP-00002');

        $k->set('cari', '')->call('ubahTampilan', 'tahun')->assertSee('Februari')->assertSee('Dedi');
        $k->call('pilihBulan', 2)->assertSet('tampilan', 'bulan')->assertSet('bulan', 2)->assertSee('Dedi');
    }

    public function test_karyawan_biasa_tanpa_usia_dan_tanpa_excel(): void
    {
        $this->tiruKaryawan();

        Livewire::actingAs($this->pengguna('employee'))
            ->test(BirthdayReport::class, ['bulan' => 9, 'tahun' => 2026])
            ->call('muat')
            ->assertSee('Alam Budi')
            ->assertDontSee('Usia ke-')
            ->assertDontSeeHtml('/ulang-tahun/excel');

        $this->withoutMiddleware(\App\Http\Middleware\EnsureErpSession::class)
            ->actingAs($this->pengguna('employee'))
            ->get('/ulang-tahun/excel?tahun=2026&bulan=9')
            ->assertForbidden();
    }

    public function test_hr_mengunduh_excel(): void
    {
        $this->tiruKaryawan();

        $this->withoutMiddleware(\App\Http\Middleware\EnsureErpSession::class)
            ->actingAs($this->pengguna('hr_manager'))
            ->get('/ulang-tahun/excel?tahun=2026&bulan=9')
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->withoutMiddleware(\App\Http\Middleware\EnsureErpSession::class)
            ->actingAs($this->pengguna('hr_manager'))
            ->get('/ulang-tahun')
            ->assertOk()
            ->assertSee('Ulang Tahun Karyawan');
    }
}
