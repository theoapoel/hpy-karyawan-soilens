<?php

namespace App\Services;

use App\Models\Pengaturan;
use App\Services\Erp\ModulErpService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Throwable;

/**
 * Menu sidebar dan pengaturan tampil/sembunyi-nya.
 *
 * Daftar menu berasal dari config/menu.php (menu utama) dan
 * config/modul_erp.php (grup modul). Akun Administrator memilih menu mana
 * yang disembunyikan; pilihan itu disimpan di tabel `pengaturan` dan berlaku
 * untuk semua pengguna.
 *
 * Kunci menu:
 *  - menu utama   : nama rute, mis. "employees.index"
 *  - grup         : "grup:{kode}", mis. "grup:payroll"
 *  - modul grup   : "modul:{slug}", mis. "modul:salary-slip"
 *  - tautan grup  : "tautan:{rute}", mis. "tautan:payroll.pengaturan"
 *
 * Menyembunyikan menu hanya menghilangkan tautannya dari sidebar; hak akses
 * halaman tetap diatur peran masing-masing.
 */
class MenuService
{
    public const KUNCI = 'menu_tersembunyi';

    /** Dimuat sekali per request (layanan didaftarkan sebagai singleton). */
    protected ?array $tersembunyi = null;

    /** @return array<int, string> kunci menu yang disembunyikan */
    public function tersembunyi(): array
    {
        if ($this->tersembunyi !== null) {
            return $this->tersembunyi;
        }

        try {
            $nilai = Pengaturan::find(self::KUNCI)?->nilai;
        } catch (Throwable $e) {
            // Tabel belum dimigrasikan: anggap tidak ada yang disembunyikan.
            Log::warning('Pengaturan menu tidak terbaca: '.$e->getMessage());
            $nilai = null;
        }

        return $this->tersembunyi = array_values(array_filter((array) $nilai, 'is_string'));
    }

    public function tampil(string $kunci): bool
    {
        return ! in_array($kunci, $this->tersembunyi(), true);
    }

    /** Simpan daftar menu yang disembunyikan; kunci tak dikenal dan menu wajib diabaikan. */
    public function simpan(array $kunci): void
    {
        $bersih = array_values(array_intersect($this->semuaKunci(), $kunci));

        Pengaturan::updateOrCreate(['kunci' => self::KUNCI], ['nilai' => $bersih]);

        $this->tersembunyi = $bersih;
    }

    /** Menu utama yang ditampilkan di sidebar untuk pengguna. */
    public function utamaUntuk($pengguna): array
    {
        return array_values(array_filter(config('menu.utama', []), function (array $item) use ($pengguna) {
            if (! Route::has($item['route']) || ! $this->tampil($item['route'])) {
                return false;
            }

            return ! ($item['peran'] && $pengguna && ! in_array($pengguna->role, $item['peran'], true));
        }));
    }

    /** Grup modul ERP yang ditampilkan di sidebar untuk pengguna. */
    public function grupUntuk($pengguna): array
    {
        $hasil = [];

        foreach (ModulErpService::grupUntuk($pengguna) as $kode => $grup) {
            if (! $this->tampil("grup:$kode")) {
                continue;
            }

            $grup['modul'] = array_values(array_filter($grup['modul'], fn ($slug) => $this->tampil("modul:$slug")));
            $grup['tautan'] = array_values(array_filter($grup['tautan'] ?? [], fn ($t) => $this->tampil('tautan:'.$t['route'])));

            if ($grup['modul'] || $grup['tautan']) {
                $hasil[$kode] = $grup;
            }
        }

        return $hasil;
    }

    /**
     * Seluruh menu yang tersedia, untuk halaman Pengaturan Menu.
     *
     * @return array{utama: array<int, array>, grup: array<int, array>}
     */
    public function daftar(): array
    {
        $wajib = config('menu.wajib', []);

        $utama = [];

        foreach (config('menu.utama', []) as $item) {
            if (! Route::has($item['route'])) {
                continue;
            }

            $utama[] = [
                'kunci' => $item['route'],
                'label' => $item['label'],
                'peran' => $this->labelPeran($item['peran'] ?? null),
                'wajib' => in_array($item['route'], $wajib, true),
            ];
        }

        $grup = [];

        foreach (config('modul_erp.grup', []) as $kode => $g) {
            $anak = [];

            foreach ($g['modul'] ?? [] as $slug) {
                $konfig = config("modul_erp.modul.$slug");

                if ($konfig) {
                    $anak[] = ['kunci' => "modul:$slug", 'label' => $konfig['label'] ?? $slug, 'peran' => $this->labelPeran($konfig['peran'] ?? null)];
                }
            }

            foreach ($g['tautan'] ?? [] as $t) {
                if (Route::has($t['route'])) {
                    $anak[] = ['kunci' => 'tautan:'.$t['route'], 'label' => $t['label'], 'peran' => $this->labelPeran($t['peran'] ?? null)];
                }
            }

            $grup[] = ['kunci' => "grup:$kode", 'label' => $g['label'], 'anak' => $anak];
        }

        return ['utama' => $utama, 'grup' => $grup];
    }

    /** @return array<int, string> semua kunci menu yang boleh disembunyikan */
    public function semuaKunci(): array
    {
        $daftar = $this->daftar();
        $kunci = [];

        foreach ($daftar['utama'] as $item) {
            if (! $item['wajib']) {
                $kunci[] = $item['kunci'];
            }
        }

        foreach ($daftar['grup'] as $grup) {
            $kunci[] = $grup['kunci'];

            foreach ($grup['anak'] as $anak) {
                $kunci[] = $anak['kunci'];
            }
        }

        return $kunci;
    }

    protected function labelPeran(?array $peran): string
    {
        if (! $peran) {
            return 'Semua peran';
        }

        $label = ['hr_manager' => 'Manajer HR', 'hr_user' => 'Staf HR', 'employee' => 'Karyawan'];

        return implode(', ', array_map(fn ($p) => $label[$p] ?? $p, $peran));
    }
}
