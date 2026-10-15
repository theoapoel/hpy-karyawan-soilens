<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Erp\AttendanceService;
use App\Services\Erp\CheckinService;
use App\Services\Erp\EmployeeService;
use App\Services\Erp\ErpAuthService;
use App\Services\Erp\ErpClient;
use App\Services\Erp\HolidayService;
use App\Services\Erp\LeaveService;
use App\Services\Erp\SalarySlipService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Throwable;

/**
 * Menguji seluruh modul HR terhadap data pada ERP HPY.
 *
 * Contoh: php artisan erp:uji-modul --usr=nama@perusahaan.com --pwd=rahasia
 */
class ErpUjiModulCommand extends Command
{
    protected $signature = 'erp:uji-modul {--usr=} {--pwd=}';

    protected $description = 'Menguji seluruh modul HR terhadap data ERP HPY';

    protected int $gagal = 0;

    public function handle(ErpClient $erp, ErpAuthService $auth): int
    {
        $usr = $this->option('usr');
        $pwd = $this->option('pwd');

        if (! $usr || ! $pwd) {
            $this->error('Jalankan dengan --usr dan --pwd.');

            return self::FAILURE;
        }

        // Siapkan sesi seperti saat pengguna masuk lewat peramban.
        Session::start();
        $sesi = $erp->login($usr, $pwd);
        $auth->simpanSesi($sesi['sid']);
        $pengguna = $auth->sinkronPengguna($usr, $sesi['full_name'] ?? null);
        Auth::login($pengguna);

        $this->info('Masuk sebagai '.$pengguna->namaTampilan().' ('.$pengguna->labelPeran().')');
        $this->line('Nomor karyawan: '.($pengguna->employee_id ?: 'tidak tertaut'));
        $this->newLine();

        $this->uji('Karyawan: daftar', fn () => $this->ringkas(app(EmployeeService::class)->daftar(['status' => 'Active'], 1, 5)));
        $this->uji('Karyawan: departemen', fn () => count(app(EmployeeService::class)->departemen()).' departemen');
        $this->uji('Karyawan: jabatan', fn () => count(app(EmployeeService::class)->jabatan()).' jabatan');
        $this->uji('Karyawan: detail', function () use ($pengguna) {
            $detail = app(EmployeeService::class)->detail($pengguna->employee_id);

            return ($detail['employee_name'] ?? '?').' / '.($detail['company'] ?? '-');
        });

        $this->uji('Absensi: riwayat hari ini', fn () => count(app(CheckinService::class)->hariIni($pengguna->employee_id)).' catatan');
        $this->uji('Absensi: riwayat minggu ini', fn () => count(app(CheckinService::class)->mingguIni($pengguna->employee_id)).' catatan');
        $this->uji('Absensi: hadir hari ini', fn () => app(CheckinService::class)->jumlahHadirHariIni().' karyawan');
        $this->uji('Absensi: terlambat hari ini', fn () => app(CheckinService::class)->jumlahTerlambatHariIni().' karyawan');

        $this->uji('Kehadiran: bulan berjalan', fn () => count(app(AttendanceService::class)->bulanan((int) now()->year, (int) now()->month)).' catatan');
        $this->uji('Kehadiran: 7 hari terakhir', fn () => count(app(AttendanceService::class)->tujuhHariTerakhir()).' hari');
        $this->uji('Kehadiran: bulan berisi data (Okt 2023)', fn () => count(app(AttendanceService::class)->bulanan(2023, 10)).' catatan');

        $this->uji('Cuti: daftar seluruh', fn () => $this->ringkas(app(LeaveService::class)->daftar([], 1, 5)));
        $this->uji('Cuti: jenis cuti', fn () => implode(', ', app(LeaveService::class)->jenisCuti()));
        $this->uji('Cuti: menunggu persetujuan', fn () => app(LeaveService::class)->jumlahMenunggu().' pengajuan');
        $this->uji('Cuti: sedang cuti hari ini', fn () => app(LeaveService::class)->jumlahCutiPada(now()).' karyawan');
        $this->uji('Cuti: saldo', function () use ($pengguna) {
            $saldo = app(LeaveService::class)->saldo($pengguna->employee_id);
            $tersedia = collect($saldo)->filter(fn ($v) => $v !== null)->count();

            return $tersedia.' dari '.count($saldo).' jenis cuti terbaca';
        });

        $this->uji('Slip gaji: daftar', fn () => count(app(SalarySlipService::class)->daftar($pengguna->employee_id)).' slip');

        // Modul payroll generik: cukup pastikan daftar tiap doctype terbaca.
        foreach (config('modul_erp.grup.payroll.modul', []) as $slug) {
            $konfig = \App\Services\Erp\ModulErpService::konfigurasi($slug);
            $this->uji('Payroll: '.$konfig['label'], fn () => $this->ringkas(app(\App\Services\Erp\ModulErpService::class)->daftar($konfig, [], 1, 5)));
        }

        $this->uji('Payroll: pengaturan (Payroll Settings)', function () use ($auth) {
            $p = $auth->klien()->getDocument('Payroll Settings', 'Payroll Settings');

            return 'dasar perhitungan: '.($p['payroll_based_on'] ?? '?');
        });

        $this->uji('Hari libur: tahun berjalan', fn () => count(app(HolidayService::class)->tahunan((int) now()->year)).' hari libur');
        $this->uji('Hari libur: 2024', fn () => count(app(HolidayService::class)->tahunan(2024)).' hari libur');
        $this->uji('Hari libur: berikutnya', function () {
            $libur = app(HolidayService::class)->berikutnya();

            return $libur ? $libur['tanggal'].' - '.$libur['keterangan'] : 'tidak ada';
        });

        $this->newLine();

        if ($this->gagal > 0) {
            $this->error($this->gagal.' pengujian gagal.');

            return self::FAILURE;
        }

        $this->info('Seluruh modul berfungsi.');

        return self::SUCCESS;
    }

    protected function uji(string $label, callable $aksi): void
    {
        try {
            $hasil = $aksi();
            $this->line('  <fg=green>OK</>   '.str_pad($label, 42).' '.$hasil);
        } catch (Throwable $e) {
            $this->gagal++;
            $this->line('  <fg=red>GAGAL</> '.str_pad($label, 42).' '.$e->getMessage());
        }
    }

    protected function ringkas(array $hasil): string
    {
        return count($hasil['data']).' baris dari total '.$hasil['total'];
    }
}
