<?php

namespace App\Livewire\HR;

use App\Exceptions\ErpException;
use App\Services\Erp\ModulErpService;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Tabel daftar dokumen modul ERP generik. Kolom, filter status, lingkup
 * kepemilikan, dan aksi perubahan status dibaca dari config/modul_erp.php.
 */
class ModulErpTable extends Component
{
    public string $slug;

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

    public function mount(string $slug): void
    {
        $this->slug = $slug;
        $konfig = $this->konfig;

        // Modul tanpa field pemilik selalu berlingkup "semua".
        if (empty($konfig['milik_karyawan'])) {
            $this->lingkup = 'semua';
        } elseif (! auth()->user()->bolehLihatSemua()) {
            $this->lingkup = 'saya';
        } elseif (! request()->has('lingkup')) {
            // Pengguna HR langsung melihat seluruh karyawan (akun HR/Administrator
            // sering tidak tertaut ke data karyawan, sehingga "Milik saya" kosong).
            $this->lingkup = $konfig['lingkup_bawaan'] ?? 'semua';
        }

        // Muat data langsung pada render pertama (dipakai panduan/screenshot).
        if (request()->boolean('muat')) {
            $this->muat(app(ModulErpService::class));
        }
    }

    public function getKonfigProperty(): array
    {
        return ModulErpService::konfigurasi($this->slug) ?? abort(404);
    }

    #[On('modul-diperbarui')]
    public function muat(ModulErpService $layanan): void
    {
        $this->siap = false;
        $this->galat = null;

        $konfig = $this->konfig;
        $pengguna = auth()->user();
        $filter = [];

        if ($this->status !== '' && isset($konfig['status'])) {
            $filter[$konfig['status']['field']] = $this->status;
        }

        $fieldMilik = $konfig['milik_karyawan'] ?? null;

        if ($fieldMilik && ($this->lingkup === 'saya' || ! $pengguna->bolehLihatSemua())) {
            if (! $pengguna->punyaDataKaryawan()) {
                $this->data = [];
                $this->total = 0;
                $this->siap = true;

                return;
            }

            $filter[$fieldMilik] = $pengguna->employee_id;
        }

        try {
            $hasil = $layanan->daftar($konfig, $filter, $this->halaman, $this->perHalaman);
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
            $this->muat(app(ModulErpService::class));
        }
    }

    public function keHalaman(int $halaman): void
    {
        $this->halaman = max(1, min($halaman, $this->totalHalaman));
        $this->muat(app(ModulErpService::class));
    }

    /** Jalankan aksi perubahan status (mis. setujui pengajuan pinjaman). */
    public function ubahStatus(string $nomor, string $status, ModulErpService $layanan): void
    {
        $konfig = $this->konfig;

        if (! ModulErpService::bolehUbahStatus(auth()->user(), $konfig)) {
            $this->dispatch('toast', type: 'error', message: 'Anda tidak memiliki wewenang untuk aksi ini.');

            return;
        }

        try {
            $layanan->ubahStatus($konfig, $nomor, $status);
            $this->dispatch('toast', type: 'success', message: 'Status berhasil diperbarui.');
            $this->muat($layanan);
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
        return view('livewire.hr.modul-erp-table', ['konfig' => $this->konfig]);
    }
}
