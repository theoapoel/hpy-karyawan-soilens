<?php

namespace App\Livewire\HR;

use App\Exceptions\ErpException;
use App\Services\Erp\CheckinService;
use App\Services\Erp\EmployeeService;
use App\Services\Erp\LeaveService;
use Livewire\Component;

/**
 * Ringkasan angka dan grafik pada Dashboard HR.
 */
class DashboardRingkasan extends Component
{
    public bool $siap = false;

    public ?string $galat = null;

    public int $karyawanAktif = 0;

    public int $hadirHariIni = 0;

    public int $cutiHariIni = 0;

    public int $terlambatHariIni = 0;

    public int $menungguPersetujuan = 0;

    /** Data dimuat setelah halaman tampil agar halaman terasa cepat. */
    public function muat(
        EmployeeService $karyawan,
        CheckinService $absensi,
        LeaveService $cuti,
    ): void {
        try {
            $pengguna = auth()->user();

            $this->karyawanAktif = $karyawan->jumlahAktif();
            $this->hadirHariIni = $absensi->jumlahHadirHariIni();
            $this->terlambatHariIni = $absensi->jumlahTerlambatHariIni();
            $this->cutiHariIni = $cuti->jumlahCutiPada(now());
            $this->menungguPersetujuan = $pengguna->bolehMenyetujui() ? $cuti->jumlahMenunggu() : 0;
        } catch (ErpException $e) {
            $this->galat = $e->getMessage();
        }

        $this->siap = true;
    }

    public function render()
    {
        return view('livewire.hr.dashboard-ringkasan');
    }
}
