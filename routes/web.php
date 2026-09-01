<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\HR\AttendanceController;
use App\Http\Controllers\HR\CheckinController;
use App\Http\Controllers\HR\EmployeeController;
use App\Http\Controllers\HR\HolidayController;
use App\Http\Controllers\HR\LeaveController;
use App\Http\Controllers\HR\ModulErpController;
use App\Http\Controllers\HR\SalarySlipController;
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

    // Import data mesin absensi (khusus HR; komponen Livewire menolak peran lain)
    Route::view('/import-absensi', 'hr.import-absensi.index')->name('import-absensi.index');

    // Cuti
    Route::get('/leave', [LeaveController::class, 'index'])->name('leave.index');

    // Slip gaji
    Route::get('/salary-slip', [SalarySlipController::class, 'index'])->name('salary-slip.index');
    Route::get('/salary-slip/{nomor}', [SalarySlipController::class, 'show'])->name('salary-slip.show');
    Route::get('/salary-slip/{nomor}/unduh', [SalarySlipController::class, 'unduh'])->name('salary-slip.unduh');

    // Hari libur
    Route::get('/holiday', [HolidayController::class, 'index'])->name('holiday.index');

    // Modul ERP generik: Performance, Recruitment, Lifecycle, Training, Loans.
    // Daftar modul dan hak aksesnya diatur pada config/modul_erp.php.
    Route::get('/modul/{modul}', [ModulErpController::class, 'index'])->name('modul.index');
    Route::get('/modul/{modul}/{nomor}', [ModulErpController::class, 'show'])
        ->where('nomor', '.*')
        ->name('modul.show');
});
