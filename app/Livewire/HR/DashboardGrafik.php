<?php

namespace App\Livewire\HR;

use App\Exceptions\ErpException;
use App\Services\Erp\AttendanceService;
use Livewire\Component;

/**
 * Grafik kehadiran tujuh hari terakhir pada Dashboard HR.
 */
class DashboardGrafik extends Component
{
    public bool $siap = false;

    public ?string $galat = null;

    public array $grafik = [];

    public function muat(AttendanceService $kehadiran): void
    {
        try {
            $pengguna = auth()->user();
            $milikSendiri = $pengguna->bolehLihatSemua() ? null : $pengguna->employee_id;

            $this->grafik = $kehadiran->tujuhHariTerakhir($milikSendiri);
        } catch (ErpException $e) {
            $this->galat = $e->getMessage();
        }

        $this->siap = true;
    }

    public function getAdaDataProperty(): bool
    {
        return collect($this->grafik)
            ->sum(fn ($h) => $h['hadir'] + $h['cuti'] + $h['absen'] + $h['setengah_hari']) > 0;
    }

    public function render()
    {
        return view('livewire.hr.dashboard-grafik');
    }
}
