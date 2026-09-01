<?php

namespace App\Livewire\HR;

use App\Exceptions\ErpException;
use App\Services\Erp\ModulErpService;
use Livewire\Component;

/**
 * Formulir pembuatan dokumen modul ERP generik. Daftar field, tipe input,
 * dan nilai bawaan dibaca dari config/modul_erp.php. Mendukung satu tabel
 * anak sederhana (anak_form) seperti daftar KRA pada Appraisal Template.
 */
class ModulErpForm extends Component
{
    public string $slug;

    public bool $terbuka = false;

    public ?string $galat = null;

    /** Nilai isian formulir, kunci = nama field ERP. */
    public array $isian = [];

    /** Baris tabel anak (bila modul memakai anak_form). */
    public array $anak = [];

    /** Opsi field bertipe link, kunci = nama field. */
    public array $opsi = [];

    public function mount(string $slug): void
    {
        $this->slug = $slug;
        $this->kosongkan();

        // Buka formulir langsung lewat tautan ?buka=1 (mis. dari panduan).
        if (request()->boolean('buka') && ModulErpService::bolehMembuat(auth()->user(), $this->konfig)) {
            $this->muatOpsi(app(ModulErpService::class));
            $this->terbuka = true;
        }
    }

    public function getKonfigProperty(): array
    {
        return ModulErpService::konfigurasi($this->slug) ?? abort(404);
    }

    public function buka(ModulErpService $layanan): void
    {
        $konfig = $this->konfig;

        if (! ModulErpService::bolehMembuat(auth()->user(), $konfig)) {
            $this->dispatch('toast', type: 'error', message: 'Anda tidak memiliki wewenang untuk membuat data ini.');

            return;
        }

        $this->kosongkan();
        $this->muatOpsi($layanan);
        $this->terbuka = true;
    }

    public function tutup(): void
    {
        $this->terbuka = false;
    }

    public function tambahBaris(): void
    {
        $this->anak[] = $this->barisKosong();
    }

    public function hapusBaris(int $indeks): void
    {
        unset($this->anak[$indeks]);
        $this->anak = array_values($this->anak);
    }

    public function simpan(ModulErpService $layanan): void
    {
        $this->galat = null;
        $konfig = $this->konfig;

        if (! ModulErpService::bolehMembuat(auth()->user(), $konfig)) {
            return;
        }

        // Validasi field wajib sesuai konfigurasi.
        foreach ($konfig['form'] as $field) {
            if (! empty($field['wajib']) && blank($this->isian[$field['field']] ?? null)) {
                $this->galat = 'Kolom "'.$field['label'].'" wajib diisi.';

                return;
            }
        }

        $data = array_filter($this->isian, fn ($v) => $v !== null && $v !== '');

        if ($anakForm = $konfig['anak_form'] ?? null) {
            $baris = collect($this->anak)
                ->filter(fn ($b) => collect($b)->contains(fn ($v) => filled($v)))
                ->values();

            foreach ($anakForm['kolom'] as $kolom) {
                if (! empty($kolom['wajib']) && $baris->contains(fn ($b) => blank($b[$kolom['field']] ?? null))) {
                    $this->galat = 'Setiap baris "'.$anakForm['label'].'" harus memiliki '.$kolom['label'].'.';

                    return;
                }
            }

            if ($baris->isEmpty()) {
                $this->galat = 'Isi minimal satu baris pada "'.$anakForm['label'].'".';

                return;
            }

            $data[$anakForm['field']] = $baris->all();
        }

        try {
            $dokumen = $layanan->buat($konfig, $data, auth()->user());

            $this->dispatch('toast', type: 'success', message: $konfig['label'].' '.$dokumen['name'].' berhasil dibuat.');
            $this->dispatch('modul-diperbarui');
            $this->tutup();
        } catch (ErpException $e) {
            $this->galat = $e->getMessage();
        }
    }

    /* ---------------------------------------------------------------------
     | Internal
     |-------------------------------------------------------------------- */

    protected function kosongkan(): void
    {
        $this->galat = null;
        $this->isian = [];
        $konfig = $this->konfig;

        foreach ($konfig['form'] ?? [] as $field) {
            $this->isian[$field['field']] = $field['tipe'] === 'centang' ? false : '';
        }

        $this->anak = isset($konfig['anak_form']) ? [$this->barisKosong()] : [];
    }

    protected function barisKosong(): array
    {
        $baris = [];

        foreach ($this->konfig['anak_form']['kolom'] ?? [] as $kolom) {
            $baris[$kolom['field']] = '';
        }

        return $baris;
    }

    protected function muatOpsi(ModulErpService $layanan): void
    {
        $this->opsi = [];
        $konfig = $this->konfig;

        foreach ($konfig['form'] ?? [] as $field) {
            if ($field['tipe'] === 'link') {
                $this->opsi[$field['field']] = $layanan->opsiLink($field['doctype'], $field['label_field'] ?? null);
            }
        }

        foreach ($konfig['anak_form']['kolom'] ?? [] as $kolom) {
            if (($kolom['tipe'] ?? '') === 'link') {
                $this->opsi['anak.'.$kolom['field']] = $layanan->opsiLink($kolom['doctype'], $kolom['label_field'] ?? null);
            }
        }
    }

    public function render()
    {
        return view('livewire.hr.modul-erp-form', ['konfig' => $this->konfig]);
    }
}
