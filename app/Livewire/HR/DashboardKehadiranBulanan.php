<?php

namespace App\Livewire\HR;

use App\Exceptions\ErpException;
use App\Services\Erp\AttendanceService;
use Livewire\Component;

/**
 * Donut ringkasan kehadiran bulan berjalan pada Dashboard HR.
 */
class DashboardKehadiranBulanan extends Component
{
    public bool $siap = false;

    public ?string $galat = null;

    public array $ringkasan = [];

    public function muat(AttendanceService $kehadiran): void
    {
        try {
            $pengguna = auth()->user();
            $milikSendiri = $pengguna->bolehLihatSemua() ? null : $pengguna->employee_id;

            $this->ringkasan = $kehadiran->ringkasanBulanIni($milikSendiri);
        } catch (ErpException $e) {
            $this->galat = $e->getMessage();
        }

        $this->siap = true;
    }

    public function getAdaDataProperty(): bool
    {
        return collect($this->ringkasan)
            ->only(['hadir', 'setengah_hari', 'cuti', 'absen'])
            ->sum() > 0;
    }

    public function render()
    {
        return view('livewire.hr.dashboard-kehadiran-bulanan');
    }
}
