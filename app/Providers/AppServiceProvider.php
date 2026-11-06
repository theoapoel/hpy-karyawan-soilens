<?php

namespace App\Providers;

use App\Auth\ErpUserProvider;
use App\Livewire\HR\AttendanceCalendar;
use App\Livewire\HR\AttendanceReport;
use App\Livewire\HR\CheckinWidget;
use App\Livewire\HR\DashboardGrafik;
use App\Livewire\HR\DashboardRingkasan;
use App\Livewire\HR\EmployeeForm;
use App\Livewire\HR\EmployeeTable;
use App\Livewire\HR\ImportAbsensi;
use App\Livewire\HR\LeaveAllocationTable;
use App\Livewire\HR\LeaveApprovalTable;
use App\Livewire\HR\LeaveForm;
use App\Livewire\HR\ModulErpForm;
use App\Livewire\HR\ModulErpTable;
use App\Services\Erp\ErpClient;
use App\Support\LivewireSubDirektori;
use Illuminate\Support\Carbon;
use Livewire\Mechanisms\HandleRequests\HandleRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Daftarkan layanan aplikasi.
     */
    public function register(): void
    {
        // Instance baru tiap resolusi agar sesi antar pengguna tidak tercampur.
        $this->app->bind(ErpClient::class, fn () => new ErpClient(config('erp')));

        // Satu instance per request: pengaturan menu cukup dibaca sekali.
        $this->app->scoped(\App\Services\MenuService::class);

        // Dukungan pemasangan pada sub-direktori (lihat kelas terkait).
        $this->app->singleton(HandleRequests::class, LivewireSubDirektori::class);
    }

    /**
     * Jalankan proses bootstrap aplikasi.
     */
    public function boot(): void
    {
        Carbon::setLocale('id');

        Auth::provider('erp', fn ($app, array $config) => new ErpUserProvider(
            $app['hash'],
            $config['model'],
        ));

        // Nama komponen Livewire didaftarkan manual agar tetap ringkas: hr.nama-komponen
        Livewire::component('hr.dashboard-ringkasan', DashboardRingkasan::class);
        Livewire::component('hr.dashboard-grafik', DashboardGrafik::class);
        Livewire::component('hr.dashboard-kehadiran-bulanan', \App\Livewire\HR\DashboardKehadiranBulanan::class);
        Livewire::component('hr.dashboard-belum-absen', \App\Livewire\HR\DashboardBelumAbsen::class);
        Livewire::component('hr.pengaturan-menu', \App\Livewire\HR\PengaturanMenu::class);
        Livewire::component('hr.employee-table', EmployeeTable::class);
        Livewire::component('hr.employee-form', EmployeeForm::class);
        Livewire::component('hr.checkin-widget', CheckinWidget::class);
        Livewire::component('hr.attendance-calendar', AttendanceCalendar::class);
        Livewire::component('hr.attendance-report', AttendanceReport::class);
        Livewire::component('hr.birthday-report', \App\Livewire\HR\BirthdayReport::class);
        Livewire::component('hr.holiday-work-report', \App\Livewire\HR\HolidayWorkReport::class);
        Livewire::component('hr.leave-form', LeaveForm::class);
        Livewire::component('hr.leave-approval-table', LeaveApprovalTable::class);
        Livewire::component('hr.leave-allocation-table', LeaveAllocationTable::class);
        Livewire::component('hr.modul-erp-form', ModulErpForm::class);
        Livewire::component('hr.modul-erp-table', ModulErpTable::class);
        Livewire::component('hr.import-absensi', ImportAbsensi::class);
        Livewire::component('hr.modul-erp-aksi', \App\Livewire\HR\ModulErpAksi::class);
        Livewire::component('hr.payroll-settings', \App\Livewire\HR\PayrollSettings::class);
        Livewire::component('hr.payroll-bayar', \App\Livewire\HR\PayrollBayar::class);
    }
}
