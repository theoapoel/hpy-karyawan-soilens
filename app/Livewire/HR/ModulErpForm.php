<?php

namespace App\Livewire\HR;

use App\Exceptions\ErpException;
use App\Services\Erp\ModulErpService;
use Livewire\Component;

/**
 * Formulir pembuatan/pengubahan dokumen modul ERP generik. Daftar field,
 * tipe input, dan nilai bawaan dibaca dari config/modul_erp.php. Mendukung
 * satu atau beberapa tabel anak (anak_form) seperti daftar KRA pada
 * Appraisal Template atau pendapatan/potongan pada Salary Structure.
 *
 * Bila $nomor diisi, komponen bekerja dalam mode ubah untuk dokumen draf.
 */
class ModulErpForm extends Component
{
    public string $slug;

    /** Nomor dokumen yang diubah; null = mode buat baru. */
    public ?string $nomor = null;

    public bool $terbuka = false;

    public ?string $galat = null;

    /** Nilai isian formulir, kunci = nama field ERP. */
    public array $isian = [];

    /** Baris tabel anak, kunci = nama field tabel anak. */
    public array $anak = [];

    /** Opsi field bertipe link, kunci = nama field (atau "tabel.kolom"). */
    public array $opsi = [];

    public function mount(string $slug, ?string $nomor = null): void
    {
        $this->slug = $slug;
        $this->nomor = $nomor;
        $this->kosongkan();

        // Buka formulir langsung lewat tautan ?buka=1 (mis. dari panduan).
        if (! $nomor && request()->boolean('buka') && ModulErpService::bolehMembuat(auth()->user(), $this->konfig)) {
            $this->muatOpsi(app(ModulErpService::class));
            $this->terbuka = true;
        }
    }

    public function getKonfigProperty(): array
    {
        return ModulErpService::konfigurasi($this->slug) ?? abort(404);
    }

    public function getModeUbahProperty(): bool
    {
        return $this->nomor !== null;
    }

    /** Daftar tabel anak pada formulir (bisa kosong). */
    public function getTabelAnakProperty(): array
    {
        return ModulErpService::tabelAnakForm($this->konfig);
    }

    /** Field formulir yang tampil pada mode saat ini. */
    public function getFieldFormProperty(): array
    {
        return array_values(array_filter(
            $this->konfig['form'] ?? [],
            fn ($f) => ! ($this->modeUbah && ! empty($f['hanya_baru']))
        ));
    }

    public function buka(ModulErpService $layanan): void
    {
        $konfig = $this->konfig;

        if ($this->modeUbah) {
            $this->bukaUbah($layanan);

            return;
        }

        if (! ModulErpService::bolehMembuat(auth()->user(), $konfig)) {
            $this->dispatch('toast', type: 'error', message: 'Anda tidak memiliki wewenang untuk membuat data ini.');

            return;
        }

        $this->kosongkan();
        $this->muatOpsi($layanan);
        $this->terbuka = true;
    }

    /** Muat dokumen draf ke formulir untuk diubah. */
    protected function bukaUbah(ModulErpService $layanan): void
    {
        $konfig = $this->konfig;

        try {
            $dokumen = $layanan->detail($konfig, $this->nomor);
        } catch (ErpException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());

            return;
        }

        if (! ModulErpService::bolehMengubah(auth()->user(), $konfig, $dokumen)) {
            $this->dispatch('toast', type: 'error', message: 'Dokumen ini tidak dapat diubah dari portal.');

            return;
        }

        $this->kosongkan();

        foreach ($this->fieldForm as $field) {
            $nilai = $dokumen[$field['field']] ?? null;
            $this->isian[$field['field']] = $field['tipe'] === 'centang' ? (bool) $nilai : (string) ($nilai ?? '');
        }

        foreach ($this->tabelAnak as $tabel) {
            $baris = [];

            foreach ($dokumen[$tabel['field']] ?? [] as $b) {
                $satu = [];

                foreach ($tabel['kolom'] as $kolom) {
                    $nilai = $b[$kolom['field']] ?? null;
                    $satu[$kolom['field']] = ($kolom['tipe'] ?? '') === 'centang' ? (bool) $nilai : (string) ($nilai ?? '');
                }

                $baris[] = $satu;
            }

            $this->anak[$tabel['field']] = $baris ?: [$this->barisKosong($tabel)];
        }

        $this->muatOpsi($layanan);
        $this->terbuka = true;
    }

    public function tutup(): void
    {
        $this->terbuka = false;
    }

    public function tambahBaris(string $tabel): void
    {
        $konfigTabel = $this->konfigTabel($tabel);

        if ($konfigTabel) {
            $this->anak[$tabel][] = $this->barisKosong($konfigTabel);
        }
    }

    public function hapusBaris(string $tabel, int $indeks): void
    {
        unset($this->anak[$tabel][$indeks]);
        $this->anak[$tabel] = array_values($this->anak[$tabel] ?? []);
    }

    public function simpan(ModulErpService $layanan): void
    {
        $this->galat = null;
        $konfig = $this->konfig;
        $pengguna = auth()->user();

        if (! $this->modeUbah && ! ModulErpService::bolehMembuat($pengguna, $konfig)) {
            return;
        }

        if ($this->modeUbah && (($konfig['ubah_peran'] ?? null) === null || ! in_array($pengguna->role, $konfig['ubah_peran'], true))) {
            return;
        }

        // Validasi field wajib sesuai konfigurasi.
        foreach ($this->fieldForm as $field) {
            if (! empty($field['wajib']) && blank($this->isian[$field['field']] ?? null)) {
                $this->galat = 'Kolom "'.$field['label'].'" wajib diisi.';

                return;
            }
        }

        // Mode buat: field kosong dibuang agar nilai bawaan modul berlaku.
        // Mode ubah: field kosong dikirim sebagai null agar bisa dikosongkan di ERP.
        $data = $this->modeUbah
            ? array_map(fn ($v) => $v === '' ? null : $v, $this->isian)
            : array_filter($this->isian, fn ($v) => $v !== null && $v !== '');

        foreach ($this->tabelAnak as $tabel) {
            $baris = collect($this->anak[$tabel['field']] ?? [])
                ->filter(fn ($b) => collect($b)->contains(fn ($v) => filled($v) && $v !== false))
                ->map(fn ($b) => collect($b)->map(fn ($v) => is_bool($v) ? (int) $v : $v)->filter(fn ($v) => $v !== '')->all())
                ->values();

            foreach ($tabel['kolom'] as $kolom) {
                if (! empty($kolom['wajib']) && $baris->contains(fn ($b) => blank($b[$kolom['field']] ?? null))) {
                    $this->galat = 'Setiap baris "'.$tabel['label'].'" harus memiliki '.$kolom['label'].'.';

                    return;
                }
            }

            if ($baris->isEmpty() && ! empty($tabel['wajib'])) {
                $this->galat = 'Isi minimal satu baris pada "'.$tabel['label'].'".';

                return;
            }

            $data[$tabel['field']] = $baris->all();
        }

        try {
            if ($this->modeUbah) {
                $layanan->ubah($konfig, $this->nomor, $data);

                $this->dispatch('toast', type: 'success', message: $konfig['label'].' '.$this->nomor.' berhasil diperbarui.');
                $this->tutup();
                $this->redirect(route('modul.show', [$this->slug, $this->nomor]));

                return;
            }

            $dokumen = $layanan->buat($konfig, $data, $pengguna);

            $this->dispatch('toast', type: 'success', message: $konfig['label'].' '.$dokumen['name'].' berhasil dibuat.');
            $this->dispatch('modul-diperbarui');
            $this->tutup();

            if (! empty($konfig['buka_detail_setelah_buat'])) {
                $this->redirect(route('modul.show', [$this->slug, $dokumen['name']]));
            }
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
        $this->anak = [];

        foreach ($this->fieldForm as $field) {
            $this->isian[$field['field']] = match ($field['tipe']) {
                'centang' => (bool) ($field['bawaan'] ?? false),
                default => (string) ($field['bawaan'] ?? ''),
            };
        }

        foreach ($this->tabelAnak as $tabel) {
            $this->anak[$tabel['field']] = [$this->barisKosong($tabel)];
        }
    }

    protected function konfigTabel(string $field): ?array
    {
        foreach ($this->tabelAnak as $tabel) {
            if ($tabel['field'] === $field) {
                return $tabel;
            }
        }

        return null;
    }

    protected function barisKosong(array $tabel): array
    {
        $baris = [];

        foreach ($tabel['kolom'] as $kolom) {
            $baris[$kolom['field']] = ($kolom['tipe'] ?? '') === 'centang' ? (bool) ($kolom['bawaan'] ?? false) : (string) ($kolom['bawaan'] ?? '');
        }

        return $baris;
    }

    protected function muatOpsi(ModulErpService $layanan): void
    {
        $this->opsi = [];

        foreach ($this->fieldForm as $field) {
            if ($field['tipe'] === 'link') {
                $this->opsi[$field['field']] = $layanan->opsiLink($field['doctype'], $field['label_field'] ?? null, $field['filter'] ?? []);
            }
        }

        foreach ($this->tabelAnak as $tabel) {
            foreach ($tabel['kolom'] as $kolom) {
                if (($kolom['tipe'] ?? '') === 'link') {
                    $this->opsi[$tabel['field'].'.'.$kolom['field']] = $layanan->opsiLink($kolom['doctype'], $kolom['label_field'] ?? null, $kolom['filter'] ?? []);
                }
            }
        }
    }

    public function render()
    {
        return view('livewire.hr.modul-erp-form', [
            'konfig' => $this->konfig,
            'fieldForm' => $this->fieldForm,
            'tabelAnak' => $this->tabelAnak,
            'modeUbah' => $this->modeUbah,
        ]);
    }
}
