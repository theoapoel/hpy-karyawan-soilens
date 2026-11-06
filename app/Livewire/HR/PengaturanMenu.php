<?php

namespace App\Livewire\HR;

use App\Services\MenuService;
use Livewire\Component;

/**
 * Pengaturan tampil/sembunyi menu sidebar. Khusus akun Administrator;
 * pilihan berlaku untuk semua pengguna portal.
 */
class PengaturanMenu extends Component
{
    /** Kunci menu yang dicentang (ditampilkan). */
    public array $terlihat = [];

    public function mount(MenuService $menu): void
    {
        abort_unless(auth()->user()?->isAdministrator(), 403);

        $this->terlihat = array_values(array_diff($menu->semuaKunci(), $menu->tersembunyi()));
    }

    public function tampilkanSemua(MenuService $menu): void
    {
        $this->terlihat = $menu->semuaKunci();
    }

    public function simpan(MenuService $menu)
    {
        abort_unless(auth()->user()?->isAdministrator(), 403);

        $menu->simpan(array_diff($menu->semuaKunci(), $this->terlihat));

        session()->flash('success', 'Pengaturan menu tersimpan.');

        // Muat ulang halaman agar sidebar langsung mengikuti pengaturan baru.
        return $this->redirectRoute('pengaturan.menu');
    }

    public function render(MenuService $menu)
    {
        return view('livewire.hr.pengaturan-menu', ['daftar' => $menu->daftar()]);
    }
}
