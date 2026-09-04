<?php

namespace Tests\Feature;

use App\Livewire\HR\AttendanceReport;
use App\Models\User;
use App\Services\Erp\EmployeeService;
use App\Services\Erp\LaporanKehadiranService;
use App\Support\LaporanKehadiranExcel;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Mockery;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

/**
 * Laporan kehadiran bulanan: komponen Livewire dan ekspor Excel,
 * memakai data tiruan sehingga tidak bergantung pada ERP HPY.
 */
class LaporanKehadiranTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // APP_URL lokal memakai sub-direktori; permintaan uji harus dihitung dari akar domain.
        config(['app.url' => 'http://localhost']);
        URL::forceRootUrl('http://localhost');
    }

    protected function penggunaHr(): User
    {
        $u = new User(['name' => 'hr', 'full_name' => 'Staf HR', 'email' => 'hr@contoh.test', 'role' => 'hr_manager', 'employee_id' => 'HR-EMP-00001']);
        $u->id = 1;
        $u->exists = true;

        return $u;
    }

    protected function penggunaKaryawan(): User
    {
        $u = new User(['name' => 'kar', 'full_name' => 'Karyawan Biasa', 'email' => 'kar@contoh.test', 'role' => 'employee', 'employee_id' => 'HR-EMP-00002']);
        $u->id = 2;
        $u->exists = true;

        return $u;
    }

    /** Laporan tiruan dua karyawan pada bulan yang sudah lewat. */
    protected function laporanTiruan(int $tahun = 2026, int $bulan = 8): array
    {
        $awal = Carbon::create($tahun, $bulan, 1)->startOfDay();
        $hari = [];

        for ($t = $awal->copy(); $t->month === $bulan; $t->addDay()) {
            $hari[] = [
                'tanggal' => $t->toDateString(), 'hari' => $t->day, 'singkat' => $t->translatedFormat('D'),
                'akhir_pekan' => $t->isWeekend(), 'libur' => $t->day === 17 ? 'Hari Kemerdekaan' : null,
                'hari_ini' => false, 'lewat' => true,
            ];
        }

        $buatBaris = function (string $id, string $nama, array $khusus) use ($hari) {
            $sel = [];
            $total = ['hadir' => 0, 'wfh' => 0, 'setengah' => 0, 'cuti' => 0, 'absen' => 0, 'libur' => 0, 'akhir_pekan' => 0, 'belum' => 0, 'nonaktif' => 0, 'terlambat' => 0, 'pulang_awal' => 0, 'jam' => 0.0];
            $cuti = [];

            foreach ($hari as $h) {
                $status = $khusus[$h['hari']] ?? ($h['libur'] ? 'Holiday' : ($h['akhir_pekan'] ? 'Weekend' : 'Present'));
                $adaCatatan = in_array($status, ['Present', 'Absent', 'On Leave', 'Half Day', 'Work From Home'], true);
                $terlambat = $adaCatatan && $h['hari'] === 5;

                $sel[$h['hari']] = [
                    'status' => $status, 'kode' => LaporanKehadiranService::kode($status),
                    'masuk' => $adaCatatan && $status !== 'On Leave' ? ($terlambat ? '08:42' : '07:55') : null,
                    'pulang' => $adaCatatan && $status !== 'On Leave' ? '17:05' : null,
                    'jam' => $adaCatatan && $status !== 'On Leave' ? 8.5 : 0.0,
                    'terlambat' => $terlambat, 'pulang_awal' => false,
                    'jenis_cuti' => $status === 'On Leave' ? 'Cuti Tahunan' : null, 'shift' => null,
                    'nomor' => $adaCatatan ? 'HR-ATT-TEST-'.$h['hari'] : null, 'keterangan' => $h['libur'],
                ];

                $kunci = LaporanKehadiranService::STATUS[$status]['kunci'];
                $total[$kunci]++;
                $total['jam'] += $sel[$h['hari']]['jam'];
                $total['terlambat'] += $terlambat ? 1 : 0;

                if ($status === 'On Leave') {
                    $cuti['Cuti Tahunan'] = ($cuti['Cuti Tahunan'] ?? 0) + 1;
                }
            }

            $hariKerja = $total['hadir'] + $total['wfh'] + $total['setengah'] + $total['cuti'] + $total['absen'] + $total['belum'];
            $total['hari_kerja'] = $hariKerja;
            $total['hari_hadir'] = $total['hadir'] + $total['wfh'] + 0.5 * $total['setengah'];
            $total['persen'] = round($total['hari_hadir'] / $hariKerja * 100, 1);

            return [
                'id' => $id, 'nama' => $nama, 'departemen' => 'Operasional', 'jabatan' => 'Staf', 'status_karyawan' => 'Active',
                'bergabung' => '2025-01-01', 'keluar' => null, 'sel' => $sel, 'total' => $total, 'cuti_per_jenis' => $cuti,
            ];
        };

        $baris = [
            $buatBaris('HR-EMP-00001', 'Alam Budi', [12 => 'On Leave', 13 => 'On Leave']),
            $buatBaris('HR-EMP-00002', 'Citra Dewi', [20 => 'Absent', 21 => 'Unmarked', 24 => 'Half Day']),
        ];

        $harian = array_map(function ($h) use ($baris) {
            $angka = ['hadir' => 0, 'wfh' => 0, 'setengah' => 0, 'cuti' => 0, 'absen' => 0, 'belum' => 0, 'terlambat' => 0];

            foreach ($baris as $b) {
                $k = LaporanKehadiranService::STATUS[$b['sel'][$h['hari']]['status']]['kunci'];

                if (array_key_exists($k, $angka)) {
                    $angka[$k]++;
                }
            }

            return ['tanggal' => $h['tanggal'], 'hari' => $h['hari'], 'singkat' => $h['singkat'], 'akhir_pekan' => $h['akhir_pekan'], 'libur' => $h['libur']] + $angka;
        }, $hari);

        $rekap = ['karyawan' => 2, 'hadir' => 0, 'wfh' => 0, 'setengah' => 0, 'cuti' => 0, 'absen' => 0, 'belum' => 0, 'libur' => 0, 'terlambat' => 0, 'pulang_awal' => 0, 'jam' => 0.0, 'hari_kerja' => 0, 'hari_hadir' => 0.0];

        foreach ($baris as $b) {
            foreach (array_keys($rekap) as $k) {
                if ($k !== 'karyawan') {
                    $rekap[$k] += $b['total'][$k];
                }
            }
        }

        $rekap['persen'] = round($rekap['hari_hadir'] / $rekap['hari_kerja'] * 100, 1);
        $rekap['karyawan_penuh'] = 0;
        $rekap['karyawan_terlambat'] = 2;
        $rekap['karyawan_absen'] = 1;

        return [
            'tahun' => $tahun, 'bulan' => $bulan, 'periode' => $awal->translatedFormat('F Y'),
            'awal' => $awal->toDateString(), 'akhir' => $awal->copy()->endOfMonth()->toDateString(),
            'dibuat' => now()->translatedFormat('d F Y H:i'), 'filter' => ['employee' => null, 'department' => null],
            'hari' => $hari, 'baris' => $baris, 'harian' => $harian, 'rekap' => $rekap, 'jenis_cuti' => ['Cuti Tahunan'],
        ];
    }

    protected function tiruLayanan(array $laporan): void
    {
        $layanan = Mockery::mock(LaporanKehadiranService::class);
        $layanan->shouldReceive('tercache')->andReturn($laporan);
        $layanan->shouldReceive('lupakan');
        $this->app->instance(LaporanKehadiranService::class, $layanan);

        $karyawan = Mockery::mock(EmployeeService::class);
        $karyawan->shouldReceive('daftar')->andReturn(['data' => [['name' => 'HR-EMP-00001', 'employee_name' => 'Alam Budi']]]);
        $karyawan->shouldReceive('departemen', 'departemenTerpakai')->andReturn(['Operasional']);
        $this->app->instance(EmployeeService::class, $karyawan);
    }

    public function test_hr_melihat_matriks_ringkasan_dan_rincian(): void
    {
        $laporan = $this->laporanTiruan();
        $this->tiruLayanan($laporan);

        $komponen = Livewire::actingAs($this->penggunaHr())
            ->test(AttendanceReport::class, ['bulan' => 8, 'tahun' => 2026])
            ->call('muat')
            ->assertSee('Tingkat kehadiran')
            ->assertSee('Alam Budi')
            ->assertSee('Citra Dewi')
            ->assertSee('Hari Kemerdekaan')
            ->assertSee('Hadir per hari')
            ->assertSeeHtml('sel-cuti')
            ->assertSeeHtml('sel-absen')
            ->assertSeeHtml('tanda-terlambat');

        $komponen->call('ubahTampilan', 'ringkasan')
            ->assertSee('Cuti Tahunan')
            ->assertSee('Kehadiran');

        $komponen->call('urutkan', 'absen')
            ->assertSet('urut', 'absen')
            ->assertSet('arah', 'desc');

        $this->assertSame('HR-EMP-00002', $komponen->instance()->barisTersaring[0]['id']);

        $komponen->set('cari', 'citra')
            ->assertSee('Citra Dewi')
            ->assertDontSeeHtml('baris-HR-EMP-00001');

        $komponen->call('pilihKaryawan', 'HR-EMP-00002')
            ->assertSee('Tidak hadir')
            ->assertSeeHtml('role="dialog"');

        $komponen->call('cetak')
            ->assertSet('semuaBaris', true)
            ->assertDispatched('cetak-siap');
    }

    public function test_karyawan_biasa_hanya_melihat_dirinya_tanpa_penyaring(): void
    {
        $this->tiruLayanan($this->laporanTiruan());

        Livewire::actingAs($this->penggunaKaryawan())
            ->test(AttendanceReport::class, ['bulan' => 8, 'tahun' => 2026])
            ->assertSet('employee', 'HR-EMP-00002')
            ->call('muat')
            ->assertDontSeeHtml('id="lk-karyawan"')
            ->assertDontSeeHtml('id="lk-departemen"')
            ->assertSee('Tingkat kehadiran');
    }

    public function test_navigasi_bulan_dan_batas_nilai(): void
    {
        $this->tiruLayanan($this->laporanTiruan());

        Livewire::actingAs($this->penggunaHr())
            ->test(AttendanceReport::class, ['bulan' => 1, 'tahun' => 2026])
            ->call('bulanSebelumnya')
            ->assertSet('bulan', 12)
            ->assertSet('tahun', 2025)
            ->call('bulanBerikutnya')
            ->assertSet('bulan', 1)
            ->assertSet('tahun', 2026);
    }

    public function test_ekspor_excel_menghasilkan_tiga_lembar(): void
    {
        $laporan = $this->laporanTiruan();
        $excel = new LaporanKehadiranExcel();
        $berkas = tempnam(sys_get_temp_dir(), 'lk').'.xlsx';

        $excel->buat($laporan)->save($berkas);

        $buku = IOFactory::load($berkas);
        $this->assertSame(['Matriks', 'Ringkasan', 'Rincian'], $buku->getSheetNames());

        $matriks = $buku->getSheet(0);
        $this->assertStringContainsString('Agustus 2026', (string) $matriks->getCell('A1')->getValue());
        $this->assertSame('Alam Budi', $matriks->getCell('C6')->getValue());
        $this->assertSame('H*', $matriks->getCell('I6')->getValue()); // tanggal 5 = kolom I, terlambat
        $this->assertSame('C', $matriks->getCell('P6')->getValue());  // tanggal 12 = cuti
        $this->assertSame('L', $matriks->getCell('U6')->getValue());  // tanggal 17 = libur

        $this->assertSame('Laporan-Kehadiran-2026-08-Semua.xlsx', $excel->namaBerkas($laporan));

        @unlink($berkas);
    }

    public function test_unduhan_excel_karyawan_biasa_dibatasi_ke_dirinya(): void
    {
        $laporan = $this->laporanTiruan();
        $layanan = Mockery::mock(LaporanKehadiranService::class);
        $layanan->shouldReceive('tercache')
            ->once()
            ->withArgs(fn ($tahun, $bulan, $employee, $dept) => $employee === 'HR-EMP-00002' && $dept === null)
            ->andReturn($laporan);
        $this->app->instance(LaporanKehadiranService::class, $layanan);

        $this->withoutMiddleware(\App\Http\Middleware\EnsureErpSession::class)
            ->actingAs($this->penggunaKaryawan())
            ->get('/attendance/laporan/excel?bulan=8&tahun=2026&karyawan=HR-EMP-00001&departemen=Operasional')
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_halaman_laporan_tampil(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\EnsureErpSession::class)
            ->actingAs($this->penggunaHr())
            ->get('/attendance/laporan')
            ->assertOk()
            ->assertSee('Laporan Kehadiran Bulanan')
            ->assertSee('Kalender kehadiran');
    }
}
