<?php

namespace Tests\Feature;

use App\Livewire\HR\HolidayWorkReport;
use App\Models\User;
use App\Services\Erp\EmployeeService;
use App\Services\Erp\KerjaHariLiburService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class LaporanKerjaLiburTest extends TestCase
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
        $u = new User(['name' => $peran, 'full_name' => 'Uji', 'email' => "$peran@contoh.test", 'role' => $peran, 'employee_id' => 'HR-EMP-00002']);
        $u->id = $peran === 'employee' ? 2 : 1;
        $u->exists = true;

        return $u;
    }

    protected function laporanTiruan(): array
    {
        $b = fn ($nomor, $id, $nama, $tanggal, $jenis, $ket, $status = 'Present') => [
            'nomor' => $nomor, 'id' => $id, 'nama' => $nama, 'departemen' => 'Operasional', 'daftar_libur' => null, 'tanggal' => $tanggal,
            'nama_hari' => Carbon::parse($tanggal)->translatedFormat('l'), 'jenis' => $jenis, 'keterangan' => $ket,
            'status' => $status, 'label_status' => $status === 'Half Day' ? 'Setengah Hari' : 'Hadir', 'kode' => 'H',
            'masuk' => '08:00', 'pulang' => '12:00', 'jam' => 4.0, 'shift' => null, 'bobot' => $status === 'Half Day' ? 0.5 : 1,
        ];

        $baris = [
            $b('ATT-1', 'HR-EMP-00001', 'Alam Budi', '2026-08-01', 'akhir_pekan', 'Sabtu'),
            $b('ATT-2', 'HR-EMP-00001', 'Alam Budi', '2026-08-17', 'libur', 'Hari Kemerdekaan'),
            $b('ATT-3', 'HR-EMP-00002', 'Citra Dewi', '2026-08-17', 'libur', 'Hari Kemerdekaan', 'Half Day'),
        ];

        return [
            'dari' => '2026-08-01', 'sampai' => '2026-08-31', 'periode' => '01 Agu 2026 – 31 Agu 2026', 'dibuat' => 'x',
            'filter' => ['employee' => null, 'department' => null], 'baris' => $baris,
            'per_karyawan' => [
                ['id' => 'HR-EMP-00001', 'nama' => 'Alam Budi', 'departemen' => 'Operasional', 'hari' => 2, 'akhir_pekan' => 1, 'libur' => 1, 'jam' => 8.0, 'tanggal' => ['2026-08-01', '2026-08-17']],
                ['id' => 'HR-EMP-00002', 'nama' => 'Citra Dewi', 'departemen' => 'Operasional', 'hari' => 0.5, 'akhir_pekan' => 0, 'libur' => 1, 'jam' => 4.0, 'tanggal' => ['2026-08-17']],
            ],
            'per_tanggal' => [
                ['tanggal' => '2026-08-01', 'nama_hari' => 'Sabtu', 'jenis' => 'akhir_pekan', 'keterangan' => 'Sabtu', 'jumlah' => 1, 'jam' => 4.0],
                ['tanggal' => '2026-08-17', 'nama_hari' => 'Senin', 'jenis' => 'libur', 'keterangan' => 'Hari Kemerdekaan', 'jumlah' => 2, 'jam' => 8.0],
            ],
            'hari_libur' => [],
            'rekap' => ['catatan' => 3, 'hari' => 2.5, 'karyawan' => 2, 'akhir_pekan' => 1, 'libur' => 2, 'jam' => 12.0, 'jumlah_daftar_libur' => 3, 'karyawan_berdaftar' => 1, 'karyawan_total' => 2,
                'tanggal_tersibuk' => ['tanggal' => '2026-08-17', 'nama_hari' => 'Senin', 'jenis' => 'libur', 'keterangan' => 'Hari Kemerdekaan', 'jumlah' => 2, 'jam' => 8.0]],
        ];
    }

    protected function tiru(): void
    {
        $layanan = Mockery::mock(KerjaHariLiburService::class);
        $layanan->shouldReceive('tercache')->andReturn($this->laporanTiruan());
        $layanan->shouldReceive('lupakan');
        $this->app->instance(KerjaHariLiburService::class, $layanan);

        $karyawan = Mockery::mock(EmployeeService::class);
        $karyawan->shouldReceive('daftar')->andReturn(['data' => [['name' => 'HR-EMP-00001', 'employee_name' => 'Alam Budi', 'department' => 'Operasional']]]);
        $this->app->instance(EmployeeService::class, $karyawan);
    }

    public function test_hr_melihat_tiga_tampilan_dan_penyaring(): void
    {
        $this->tiru();

        $k = Livewire::actingAs($this->pengguna('hr_manager'))
            ->test(HolidayWorkReport::class, ['dari' => '2026-08-01', 'sampai' => '2026-08-31'])
            ->call('muat')
            ->assertSee('Hari kerja di hari libur')
            ->assertSee('2,5')
            ->assertSee('Hari Kemerdekaan')
            ->assertSee('Setengah Hari')
            ->assertSeeHtml('/kerja-libur/excel');

        $k->call('ubahTampilan', 'karyawan')->assertSeeHtml('pk-HR-EMP-00001')->assertSee('01/08, 17/08');
        $k->call('ubahTampilan', 'tanggal')->assertSeeHtml('pt-2026-08-17');
        $k->call('ubahTampilan', 'rincian')->set('cari', 'citra')->assertSeeHtml('kl-ATT-3')->assertDontSeeHtml('kl-ATT-1');

        $k->set('sampai', '2026-07-01')->assertSet('dari', '2026-07-01')->assertSet('sampai', '2026-08-01');
        $k->call('preset', 'tahun')->assertSet('dari', '2026-01-01')->assertSet('sampai', '2026-12-31');
    }

    public function test_karyawan_biasa_terkunci_ke_dirinya(): void
    {
        $this->tiru();

        Livewire::actingAs($this->pengguna('employee'))
            ->test(HolidayWorkReport::class)
            ->assertSet('employee', 'HR-EMP-00002')
            ->assertSet('dari', '2026-09-01')
            ->call('muat')
            ->assertDontSeeHtml('id="kl-karyawan"');
    }

    public function test_unduhan_excel_dan_halaman(): void
    {
        $this->tiru();

        $this->withoutMiddleware(\App\Http\Middleware\EnsureErpSession::class)
            ->actingAs($this->pengguna('hr_manager'))
            ->get('/kerja-libur/excel?dari=2026-08-01&sampai=2026-08-31')
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->withoutMiddleware(\App\Http\Middleware\EnsureErpSession::class)
            ->actingAs($this->pengguna('hr_manager'))
            ->get('/kerja-libur/excel?dari=2026-08-31&sampai=2026-08-01')
            ->assertSessionHasErrors('sampai');

        $this->withoutMiddleware(\App\Http\Middleware\EnsureErpSession::class)
            ->actingAs($this->pengguna('employee'))
            ->get('/kerja-libur')
            ->assertOk()
            ->assertSee('Kerja di Hari Libur');
    }
}
