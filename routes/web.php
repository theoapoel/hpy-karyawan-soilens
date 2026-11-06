<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\HR\AttendanceController;
use App\Http\Controllers\HR\CheckinController;
use App\Http\Controllers\HR\EmployeeController;
use App\Http\Controllers\HR\HolidayController;
use App\Http\Controllers\HR\KerjaHariLiburController;
use App\Http\Controllers\HR\LeaveAllocationController;
use App\Http\Controllers\HR\LeaveController;
use App\Http\Controllers\HR\ModulErpController;
use App\Http\Controllers\HR\SalarySlipController;
use App\Http\Controllers\HR\UlangTahunController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rute Web - HPY Karyawan
|--------------------------------------------------------------------------
|
| Seluruh halaman modul HR memerlukan sesi ERP HPY yang masih berlaku.
|
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'tampilkan'])->name('login');
    Route::post('/login', [LoginController::class, 'masuk'])
        ->middleware('throttle:10,1')
        ->name('login.proses');
});

Route::post('/logout', [LoginController::class, 'keluar'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'erp.session'])->group(function () {
    Route::get('/', fn () => redirect()->route('dashboard'))->name('beranda');

    Route::view('/dashboard', 'dashboard')->name('dashboard');

    // Karyawan
    Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
    Route::get('/employees/tambah', [EmployeeController::class, 'create'])->name('employees.create');
    Route::get('/profil-saya', [EmployeeController::class, 'profilSaya'])->name('employees.profil');
    Route::get('/employees/{id}', [EmployeeController::class, 'show'])->name('employees.show');
    Route::get('/employees/{id}/ubah', [EmployeeController::class, 'edit'])->name('employees.edit');

    // Absensi masuk/pulang
    Route::get('/checkin', [CheckinController::class, 'index'])->name('checkin.index');

    // Rekap kehadiran
    Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');

    // Laporan kehadiran bulanan (matriks karyawan × tanggal) + unduhan Excel
    Route::get('/attendance/laporan', [AttendanceController::class, 'laporan'])->name('laporan-kehadiran.index');
    Route::get('/attendance/laporan/excel', [AttendanceController::class, 'unduhExcel'])->name('laporan-kehadiran.excel');

    // Laporan ulang tahun karyawan + unduhan Excel (khusus HR)
    Route::get('/ulang-tahun', [UlangTahunController::class, 'index'])->name('laporan-ulang-tahun.index');
    Route::get('/ulang-tahun/excel', [UlangTahunController::class, 'unduhExcel'])->name('laporan-ulang-tahun.excel');

    // Laporan kerja di hari libur + unduhan Excel
    Route::get('/kerja-libur', [KerjaHariLiburController::class, 'index'])->name('laporan-kerja-libur.index');
    Route::get('/kerja-libur/excel', [KerjaHariLiburController::class, 'unduhExcel'])->name('laporan-kerja-libur.excel');

    // Import data mesin absensi (khusus HR; komponen Livewire menolak peran lain)
    Route::view('/import-absensi', 'hr.import-absensi.index')->name('import-absensi.index');

    // Cuti
    Route::get('/leave', [LeaveController::class, 'index'])->name('leave.index');

    // Alokasi (jatah) cuti dari ERP
    Route::get('/leave-allocation', [LeaveAllocationController::class, 'index'])->name('leave-allocation.index');

    // Slip gaji
    Route::get('/salary-slip', [SalarySlipController::class, 'index'])->name('salary-slip.index');
    // Nomor slip ERP mengandung garis miring (mis. "Sal Slip/HR-EMP-00001/00001").
    Route::get('/salary-slip/{nomor}/unduh', [SalarySlipController::class, 'unduh'])->where('nomor', '.*')->name('salary-slip.unduh');
    Route::get('/salary-slip/{nomor}', [SalarySlipController::class, 'show'])->where('nomor', '.*')->name('salary-slip.show');

    // Pengaturan payroll (Single doctype Payroll Settings; komponen menolak selain HR Manager)
    Route::view('/payroll/pengaturan', 'hr.payroll.pengaturan')->name('payroll.pengaturan');

    // Pengaturan tampil/sembunyi menu sidebar (komponen menolak selain akun Administrator)
    Route::view('/pengaturan/menu', 'hr.pengaturan.menu')->name('pengaturan.menu');

    // Hari libur
    Route::get('/holiday', [HolidayController::class, 'index'])->name('holiday.index');

    // Modul ERP generik: Performance, Recruitment, Lifecycle, Training, Loans.
    // Daftar modul dan hak aksesnya diatur pada config/modul_erp.php.
    Route::get('/modul/{modul}', [ModulErpController::class, 'index'])->name('modul.index');
    Route::get('/modul/{modul}/{nomor}', [ModulErpController::class, 'show'])
        ->where('nomor', '.*')
        ->name('modul.show');
});
