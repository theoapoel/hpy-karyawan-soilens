<?php

namespace App\Livewire\HR;

use App\Exceptions\ErpException;
use App\Services\Erp\LeaveService;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Daftar pengajuan cuti: milik sendiri untuk karyawan,
 * seluruh pengajuan berikut tombol persetujuan untuk Manajer HR.
 */
class LeaveApprovalTable extends Component
{
    #[Url(as: 'status', except: '')]
    public string $status = '';

    #[Url(as: 'lingkup', except: 'saya')]
    public string $lingkup = 'saya';

    #[Url(as: 'hlm', except: 1)]
    public int $halaman = 1;

    public int $perHalaman = 15;

    public array $data = [];

    public int $total = 0;

    public bool $siap = false;

    public ?string $galat = null;

    /** Nomor pengajuan yang sedang diproses persetujuannya. */
    public ?string $sedangDitinjau = null;

    public string $catatan = '';

    public function mount(): void
    {
        if (! auth()->user()->bolehLihatSemua()) {
            $this->lingkup = 'saya';
        }
    }

    #[On('cuti-diperbarui')]
    public function muat(LeaveService $cuti): void
    {
        $this->siap = false;
        $this->galat = null;

        $pengguna = auth()->user();
        $filter = ['status' => $this->status];

        if ($this->lingkup === 'saya' || ! $pengguna->bolehLihatSemua()) {
            $filter['employee'] = $pengguna->employee_id;
        }

        // Karyawan tanpa data karyawan terkait tidak memiliki pengajuan apa pun.
        if (($filter['employee'] ?? null) === null && $this->lingkup === 'saya') {
            $this->data = [];
            $this->total = 0;
            $this->siap = true;

            return;
        }

        try {
            $hasil = $cuti->daftar($filter, $this->halaman, $this->perHalaman);
            $this->data = $hasil['data'];
            $this->total = $hasil['total'];
        } catch (ErpException $e) {
            $this->galat = $e->getMessage();
            $this->data = [];
            $this->total = 0;
        }

        $this->siap = true;
    }

    public function updated(string $properti): void
    {
        if (in_array($properti, ['status', 'lingkup'], true)) {
            $this->halaman = 1;
        }

        if ($properti !== 'catatan') {
            $this->muat(app(LeaveService::class));
        }
    }

    public function keHalaman(int $halaman): void
    {
        $this->halaman = max(1, min($halaman, $this->totalHalaman));
        $this->muat(app(LeaveService::class));
    }

    public function tinjau(?string $nomor): void
    {
        $this->sedangDitinjau = $nomor;
        $this->catatan = '';
    }

    public function setujui(string $nomor, LeaveService $cuti): void
    {
        $this->proses($nomor, 'setujui', $cuti);
    }

    public function tolak(string $nomor, LeaveService $cuti): void
    {
        $this->proses($nomor, 'tolak', $cuti);
    }

    public function batalkan(string $nomor, LeaveService $cuti): void
    {
        $this->proses($nomor, 'batalkan', $cuti);
    }

    protected function proses(string $nomor, string $aksi, LeaveService $cuti): void
    {
        if (in_array($aksi, ['setujui', 'tolak'], true) && ! auth()->user()->bolehMenyetujui()) {
            $this->dispatch('toast', type: 'error', message: 'Anda tidak memiliki wewenang untuk memproses pengajuan ini.');

            return;
        }

        try {
            match ($aksi) {
                'setujui' => $cuti->setujui($nomor, $this->catatan ?: null),
                'tolak' => $cuti->tolak($nomor, $this->catatan ?: null),
                'batalkan' => $cuti->batalkan($nomor),
            };

            $pesan = match ($aksi) {
                'setujui' => 'Pengajuan cuti disetujui.',
                'tolak' => 'Pengajuan cuti ditolak.',
                'batalkan' => 'Pengajuan cuti dibatalkan.',
            };

            $this->dispatch('toast', type: 'success', message: $pesan);
            $this->tinjau(null);
            $this->muat($cuti);
        } catch (ErpException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function getTotalHalamanProperty(): int
    {
        return max(1, (int) ceil($this->total / $this->perHalaman));
    }

    public function render()
    {
        return view('livewire.hr.leave-approval-table');
    }
}
