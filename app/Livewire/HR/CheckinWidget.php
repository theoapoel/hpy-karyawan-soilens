<?php

namespace App\Livewire\HR;

use App\Exceptions\ErpException;
use App\Services\Erp\CheckinService;
use Illuminate\Support\Carbon;
use Livewire\Component;

/**
 * Tombol absensi masuk/pulang beserta riwayat singkat.
 */
class CheckinWidget extends Component
{
    /** Tampilan ringkas untuk dashboard. */
    public bool $ringkas = false;

    public ?string $statusTerakhir = null;

    public array $hariIni = [];

    public array $mingguIni = [];

    public ?string $galat = null;

    public bool $siap = false;

    public ?float $lintang = null;

    public ?float $bujur = null;

    public ?string $catatanLokasi = null;

    public function muat(CheckinService $absensi): void
    {
        $karyawan = auth()->user()->employee_id;

        if (! $karyawan) {
            $this->galat = 'Akun Anda belum tertaut dengan data karyawan di ERP HPY. Hubungi administrator.';
            $this->siap = true;

            return;
        }

        try {
            $this->hariIni = $absensi->hariIni($karyawan);
            $this->statusTerakhir = $this->hariIni
                ? (strtoupper($this->hariIni[0]['log_type'] ?? '') === 'OUT' ? 'pulang' : 'masuk')
                : null;

            if (! $this->ringkas) {
                $this->mingguIni = $absensi->mingguIni($karyawan);
            }
        } catch (ErpException $e) {
            $this->galat = $e->getMessage();
        }

        $this->siap = true;
    }

    /** Titik lokasi dikirim dari peramban sebelum absensi disimpan. */
    public function setLokasi(?float $lintang, ?float $bujur, ?string $catatan = null): void
    {
        $this->lintang = $lintang;
        $this->bujur = $bujur;
        $this->catatanLokasi = $catatan;
    }

    public function catat(string $jenis, CheckinService $absensi): void
    {
        $karyawan = auth()->user()->employee_id;

        if (! $karyawan) {
            $this->dispatch('toast', type: 'error', message: 'Akun Anda belum tertaut dengan data karyawan.');

            return;
        }

        try {
            $absensi->catat($karyawan, $jenis, $this->lintang, $this->bujur);

            $this->dispatch('toast', type: 'success', message: $jenis === 'OUT'
                ? 'Absensi pulang tercatat pukul '.now()->format('H:i').'.'
                : 'Absensi masuk tercatat pukul '.now()->format('H:i').'.');

            $this->muat($absensi);
        } catch (ErpException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    /** Riwayat minggu ini dikelompokkan per tanggal. */
    public function getRiwayatMingguanProperty(): array
    {
        return collect($this->mingguIni)
            ->groupBy(fn ($baris) => Carbon::parse($baris['time'])->toDateString())
            ->sortKeysDesc()
            ->all();
    }

    public function render()
    {
        return view('livewire.hr.checkin-widget');
    }
}
