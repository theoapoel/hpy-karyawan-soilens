<?php

namespace App\Livewire\HR;

use App\Exceptions\ErpException;
use App\Services\Erp\ModulErpService;
use Livewire\Component;

/**
 * Tombol aksi pada halaman detail dokumen modul ERP generik:
 * ajukan (submit), batalkan (cancel), hapus, serta metode server khusus
 * (mis. "Ambil Karyawan" dan "Buat Slip Gaji" pada Payroll Entry).
 * Aksi yang tersedia dibaca dari config/modul_erp.php.
 */
class ModulErpAksi extends Component
{
    public string $slug;

    public string $nomor;

    /** Salinan dokumen untuk menentukan tombol yang tampil. */
    public array $dokumen = [];

    public bool $sibuk = false;

    public function mount(string $slug, string $nomor, array $dokumen): void
    {
        $this->slug = $slug;
        $this->nomor = $nomor;
        $this->dokumen = $dokumen;
    }

    public function getKonfigProperty(): array
    {
        return ModulErpService::konfigurasi($this->slug) ?? abort(404);
    }

    /** Jalankan aksi dokumen: ajukan / batalkan / hapus. */
    public function aksi(string $kode, ModulErpService $layanan): void
    {
        $konfig = $this->konfig;
        $boleh = ModulErpService::aksiDokumenUntuk(auth()->user(), $konfig, $this->dokumen);

        if (! isset($boleh[$kode])) {
            $this->dispatch('toast', type: 'error', message: 'Aksi ini tidak tersedia untuk Anda.');

            return;
        }

        try {
            $layanan->aksiDokumen($konfig, $this->nomor, $kode);
        } catch (ErpException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());

            return;
        }

        $pesan = match ($kode) {
            'ajukan' => $konfig['label'].' '.$this->nomor.' berhasil diajukan (submit).',
            'batalkan' => $konfig['label'].' '.$this->nomor.' dibatalkan.',
            'hapus' => $konfig['label'].' '.$this->nomor.' dihapus.',
        };

        session()->flash('success', $pesan);

        $this->redirect($kode === 'hapus'
            ? route('modul.index', $this->slug)
            : route('modul.show', [$this->slug, $this->nomor]));
    }

    /** Jalankan metode server sesuai indeks pada konfigurasi aksi_metode. */
    public function metode(string $namaMetode, ModulErpService $layanan): void
    {
        $konfig = $this->konfig;
        $tersedia = collect(ModulErpService::aksiMetodeUntuk(auth()->user(), $konfig, $this->dokumen))
            ->firstWhere('metode', $namaMetode);

        if (! $tersedia) {
            $this->dispatch('toast', type: 'error', message: 'Aksi ini tidak tersedia untuk Anda.');

            return;
        }

        try {
            $balasan = $layanan->jalankanMetode($konfig, $this->nomor, $tersedia);
        } catch (ErpException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());

            return;
        }

        session()->flash('success', $tersedia['sukses'] ?? ($tersedia['label'].' berhasil dijalankan.'.($balasan ? ' '.$balasan : '')));

        $this->redirect(route('modul.show', [$this->slug, $this->nomor]));
    }

    public function render()
    {
        $pengguna = auth()->user();
        $konfig = $this->konfig;

        return view('livewire.hr.modul-erp-aksi', [
            'konfig' => $konfig,
            'aksiDokumen' => ModulErpService::aksiDokumenUntuk($pengguna, $konfig, $this->dokumen),
            'aksiMetode' => ModulErpService::aksiMetodeUntuk($pengguna, $konfig, $this->dokumen),
            'bolehUbah' => ModulErpService::bolehMengubah($pengguna, $konfig, $this->dokumen),
        ]);
    }
}
