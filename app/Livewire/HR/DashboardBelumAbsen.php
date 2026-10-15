<?php

namespace App\Livewire\HR;

use App\Exceptions\ErpException;
use App\Services\Erp\CheckinService;
use Livewire\Component;

/**
 * Daftar karyawan yang belum absen masuk hari ini pada Dashboard HR.
 * Hanya untuk pengguna yang boleh melihat seluruh karyawan.
 */
class DashboardBelumAbsen extends Component
{
    /** Jumlah baris yang ditampilkan sebelum tombol "Tampilkan semua". */
    public const BATAS = 8;

    public bool $siap = false;

    public ?string $galat = null;

    public array $data = ['daftar' => [], 'aktif' => 0, 'sudah' => 0, 'libur' => 0, 'cuti' => 0];

    public bool $semua = false;

    public ?string $dimuatPukul = null;

    public function muat(CheckinService $absensi): void
    {
        if (! auth()->user()->bolehLihatSemua()) {
            $this->galat = 'Anda tidak memiliki akses ke data seluruh karyawan.';
            $this->siap = true;

            return;
        }

        try {
            $this->data = $absensi->belumAbsenMasuk();
            $this->dimuatPukul = now()->format('H:i');
        } catch (ErpException $e) {
            $this->galat = $e->getMessage();
        }

        $this->siap = true;
    }

    /** Muat ulang atas permintaan pengguna (tombol segarkan). */
    public function segarkan(CheckinService $absensi): void
    {
        $this->siap = false;
        $this->galat = null;
        $this->muat($absensi);
    }

    public function getDaftarTampilProperty(): array
    {
        $daftar = $this->data['daftar'];

        return $this->semua ? $daftar : array_slice($daftar, 0, self::BATAS);
    }

    /** Seluruh karyawan yang tersisa sedang libur: hari ini hari libur perusahaan. */
    public function getHariLiburProperty(): bool
    {
        return $this->data['daftar'] === []
            && $this->data['sudah'] === 0
            && $this->data['libur'] > 0;
    }

    public function render()
    {
        return view('livewire.hr.dashboard-belum-absen');
    }
}
