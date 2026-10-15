<?php

namespace App\Livewire\HR;

use App\Exceptions\ErpException;
use App\Services\Erp\ErpAuthService;
use Livewire\Component;

/**
 * Pengaturan payroll (Single doctype "Payroll Settings" pada ERP HPY).
 * Hanya HR Manager yang boleh membuka dan menyimpan.
 */
class PayrollSettings extends Component
{
    public const DOCTYPE = 'Payroll Settings';

    /** Daftar field yang dikelola: field => [label, tipe, opsi|null, bantuan]. */
    public const FIELD = [
        'payroll_based_on' => ['Dasar perhitungan hari kerja', 'pilih', ['Leave' => 'Cuti (Leave Application)', 'Attendance' => 'Kehadiran (Attendance)'], 'Menentukan bagaimana hari tidak dibayar dihitung pada slip gaji.'],
        'consider_unmarked_attendance_as' => ['Kehadiran tak tercatat dianggap', 'pilih', ['Present' => 'Hadir', 'Absent' => 'Tidak hadir'], 'Berlaku bila dasar perhitungan = Kehadiran.'],
        'include_holidays_in_total_working_days' => ['Hari libur dihitung sebagai hari kerja', 'centang', null, null],
        'daily_wages_fraction_for_half_day' => ['Fraksi upah untuk setengah hari', 'angka', null, 'Contoh 0,5 = setengah upah harian.'],
        'max_working_hours_against_timesheet' => ['Maks. jam kerja per timesheet', 'angka', null, null],
        'disable_rounded_total' => ['Nonaktifkan pembulatan total', 'centang', null, null],
        'show_leave_balances_in_salary_slip' => ['Tampilkan saldo cuti di slip gaji', 'centang', null, null],
        'email_salary_slip_to_employee' => ['Kirim slip gaji lewat email ke karyawan', 'centang', null, 'Dikirim saat slip gaji diajukan (submit).'],
        'encrypt_salary_slips_in_emails' => ['Enkripsi PDF slip gaji pada email', 'centang', null, null],
        'password_policy' => ['Pola kata sandi PDF', 'teks', null, 'Contoh: {employee_name}{date_of_birth:%Y%m%d}. Berlaku bila enkripsi aktif.'],
    ];

    public array $isian = [];

    public bool $siap = false;

    public ?string $galat = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->isHrManager(), 403);
    }

    public function muat(ErpAuthService $auth): void
    {
        $this->galat = null;

        try {
            $dokumen = $auth->klien()->getDocument(self::DOCTYPE, self::DOCTYPE);
        } catch (ErpException $e) {
            $this->galat = $e->getMessage();
            $this->siap = true;

            return;
        }

        foreach (self::FIELD as $field => [, $tipe]) {
            $nilai = $dokumen[$field] ?? null;
            $this->isian[$field] = $tipe === 'centang' ? (bool) $nilai : (string) ($nilai ?? '');
        }

        $this->siap = true;
    }

    public function simpan(ErpAuthService $auth): void
    {
        abort_unless(auth()->user()?->isHrManager(), 403);

        $muatan = [];

        foreach (self::FIELD as $field => [, $tipe]) {
            $nilai = $this->isian[$field] ?? null;

            $muatan[$field] = match ($tipe) {
                'centang' => $nilai ? 1 : 0,
                'angka' => $nilai === '' || $nilai === null ? 0 : (float) $nilai,
                default => $nilai,
            };
        }

        try {
            $auth->klien()->updateDocument(self::DOCTYPE, self::DOCTYPE, $muatan);
            $this->dispatch('toast', type: 'success', message: 'Pengaturan payroll tersimpan di ERP HPY.');
        } catch (ErpException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.hr.payroll-settings', ['daftarField' => self::FIELD]);
    }
}
