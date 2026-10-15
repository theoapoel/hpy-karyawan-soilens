<?php

namespace App\Livewire\HR;

use App\Exceptions\ErpException;
use App\Services\Erp\LeaveAllocationService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Daftar alokasi cuti: milik sendiri untuk karyawan,
 * seluruh karyawan berikut rekap per jenis cuti untuk tim HR.
 */
class LeaveAllocationTable extends Component
{
    #[Url(as: 'lingkup', except: 'saya')]
    public string $lingkup = 'saya';

    #[Url(as: 'tahun', except: '')]
    public string $tahun = '';

    #[Url(as: 'jenis', except: '')]
    public string $leaveType = '';

    #[Url(as: 'status', except: '1')]
    public string $docstatus = '1';

    #[Url(as: 'cari', except: '')]
    public string $cari = '';

    #[Url(as: 'hlm', except: 1)]
    public int $halaman = 1;

    public int $perHalaman = 15;

    public array $data = [];

    public int $total = 0;

    public bool $siap = false;

    public ?string $galat = null;

    /** Nomor alokasi yang sedang dibuka rinciannya. */
    public ?string $dibuka = null;

    public function mount(): void
    {
        if (! auth()->user()->bolehLihatSemua()) {
            $this->lingkup = 'saya';
        }

        if ($this->tahun === '') {
            $this->tahun = (string) now()->year;
        }
    }

    public function muat(LeaveAllocationService $layanan): void
    {
        $this->siap = false;
        $this->galat = null;

        $filter = $this->filter();

        if ($filter === null) {
            $this->data = [];
            $this->total = 0;
            $this->siap = true;

            return;
        }

        try {
            $hasil = $layanan->daftar($filter, $this->halaman, $this->perHalaman);
            $this->data = $hasil['data'];
            $this->total = $hasil['total'];
        } catch (ErpException $e) {
            $this->galat = $e->getMessage();
            $this->data = [];
            $this->total = 0;
        }

        $this->siap = true;
    }

    /** Null berarti pengguna tidak punya data karyawan dan lingkupnya "saya". */
    protected function filter(): ?array
    {
        $pengguna = auth()->user();
        $filter = [
            'leave_type' => $this->leaveType,
            'docstatus' => $this->docstatus,
            'tahun' => $this->tahun,
        ];

        if ($this->lingkup === 'saya' || ! $pengguna->bolehLihatSemua()) {
            if (! $pengguna->punyaDataKaryawan()) {
                return null;
            }

            $filter['employee'] = $pengguna->employee_id;
        } else {
            $filter['cari'] = $this->cari;
        }

        return $filter;
    }

    public function updated(string $properti): void
    {
        if (in_array($properti, ['lingkup', 'tahun', 'leaveType', 'docstatus', 'cari'], true)) {
            $this->halaman = 1;
            $this->dibuka = null;
            unset($this->rekap);
        }

        $this->muat(app(LeaveAllocationService::class));
    }

    public function keHalaman(int $halaman): void
    {
        $this->halaman = max(1, min($halaman, $this->totalHalaman));
        $this->muat(app(LeaveAllocationService::class));
    }

    public function buka(?string $nomor): void
    {
        $this->dibuka = $this->dibuka === $nomor ? null : $nomor;
    }

    #[On('modul-diperbarui')]
    public function segarkan(LeaveAllocationService $layanan): void
    {
        $layanan->lupakan();
        unset($this->rekap, $this->daftarTahun, $this->jenisCuti);
        $this->muat($layanan);
    }

    /* ---------------------------------------------------------------------
     | Data turunan
     |-------------------------------------------------------------------- */

    /** Rekap per jenis cuti untuk filter aktif (hanya alokasi aktif). */
    #[Computed]
    public function rekap(): array
    {
        if (! $this->siap || $this->galat) {
            return [];
        }

        $filter = $this->filter();

        if ($filter === null) {
            return [];
        }

        try {
            return app(LeaveAllocationService::class)->rekap($filter);
        } catch (ErpException) {
            return [];
        }
    }

    #[Computed]
    public function daftarTahun(): array
    {
        $tahun = app(LeaveAllocationService::class)->daftarTahun();

        if ($this->tahun !== '' && ! in_array((int) $this->tahun, $tahun, true)) {
            $tahun[] = (int) $this->tahun;
            rsort($tahun);
        }

        return $tahun;
    }

    #[Computed]
    public function jenisCuti(): array
    {
        return app(LeaveAllocationService::class)->jenisCuti();
    }

    public function getTotalHalamanProperty(): int
    {
        return max(1, (int) ceil($this->total / $this->perHalaman));
    }

    public function render()
    {
        return view('livewire.hr.leave-allocation-table');
    }
}
