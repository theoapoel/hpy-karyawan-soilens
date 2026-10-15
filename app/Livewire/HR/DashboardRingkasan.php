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

    public ?int $trenHadir = null;

    public ?int $trenCuti = null;

    public ?int $trenTerlambat = null;

    /** Data dimuat setelah halaman tampil agar halaman terasa cepat. */
    public function muat(
        EmployeeService $karyawan,
        CheckinService $absensi,
        LeaveService $cuti,
    ): void {
        try {
            $pengguna = auth()->user();
            // Dibandingkan dengan hari yang sama minggu lalu agar tidak bias
            // hari kerja vs akhir pekan (mis. Senin dibandingkan Minggu).
            $mingguLalu = now()->subWeek();

            $this->karyawanAktif = $karyawan->jumlahAktif();

            $this->hadirHariIni = $absensi->jumlahHadirHariIni();
            $this->trenHadir = $this->hadirHariIni - $absensi->jumlahHadirHariIni($mingguLalu);

            $this->terlambatHariIni = $absensi->jumlahTerlambatHariIni();
            $this->trenTerlambat = $this->terlambatHariIni - $absensi->jumlahTerlambatHariIni('08:00:00', $mingguLalu);

            $this->cutiHariIni = $cuti->jumlahCutiPada(now());
            $this->trenCuti = $this->cutiHariIni - $cuti->jumlahCutiPada($mingguLalu);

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
