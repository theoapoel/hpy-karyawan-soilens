<?php

namespace Tests\Feature;

use App\Livewire\HR\PengaturanMenu;
use App\Models\Pengaturan;
use App\Models\User;
use App\Services\MenuService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class PengaturanMenuTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost']);
        URL::forceRootUrl('http://localhost');
        Pengaturan::where('kunci', MenuService::KUNCI)->delete();
    }

    protected function pengguna(string $email, string $peran = 'hr_manager'): User
    {
        $u = new User(['name' => $email, 'full_name' => 'Uji', 'email' => $email, 'role' => $peran]);
        $u->id = 1;
        $u->exists = true;

        return $u;
    }

    protected function ruteUtama(User $pengguna): array
    {
        return array_column(app(MenuService::class)->utamaUntuk($pengguna), 'route');
    }

    public function test_hanya_akun_administrator_yang_dikenali(): void
    {
        $this->assertTrue($this->pengguna('Administrator')->isAdministrator());
        $this->assertTrue($this->pengguna('administrator')->isAdministrator());
        $this->assertFalse($this->pengguna('hr@contoh.test')->isAdministrator());
    }

    public function test_dashboard_tidak_bisa_disembunyikan(): void
    {
        $menu = app(MenuService::class);

        $this->assertNotContains('dashboard', $menu->semuaKunci());
        $this->assertContains('employees.index', $menu->semuaKunci());
        $this->assertContains('grup:payroll', $menu->semuaKunci());
        $this->assertContains('modul:salary-slip', $menu->semuaKunci());
        $this->assertContains('tautan:payroll.pengaturan', $menu->semuaKunci());

        $menu->simpan(['dashboard', 'leave.index', 'tidak-dikenal']);

        $this->assertSame(['leave.index'], $menu->tersembunyi());
        $this->assertContains('dashboard', $this->ruteUtama($this->pengguna('Administrator')));
    }

    public function test_menu_tersembunyi_hilang_untuk_semua_pengguna(): void
    {
        $admin = $this->pengguna('Administrator');
        $this->assertContains('leave.index', $this->ruteUtama($admin));

        app(MenuService::class)->simpan(['leave.index', 'holiday.index']);
        $this->app->forgetScopedInstances();

        foreach ([$admin, $this->pengguna('staf@contoh.test', 'employee')] as $pengguna) {
            $rute = $this->ruteUtama($pengguna);
            $this->assertNotContains('leave.index', $rute);
            $this->assertNotContains('holiday.index', $rute);
            $this->assertContains('attendance.index', $rute);
        }
    }

    public function test_peran_tetap_membatasi_menu(): void
    {
        $this->assertNotContains('employees.index', $this->ruteUtama($this->pengguna('staf@contoh.test', 'employee')));
        $this->assertContains('employees.index', $this->ruteUtama($this->pengguna('hr@contoh.test', 'hr_user')));
    }

    public function test_selain_administrator_ditolak(): void
    {
        $this->actingAs($this->pengguna('hr@contoh.test', 'hr_manager'));

        Livewire::test(PengaturanMenu::class)->assertForbidden();
    }

    public function test_administrator_menyimpan_pilihan_menu(): void
    {
        $this->actingAs($this->pengguna('Administrator', 'hr_user'));

        $semua = app(MenuService::class)->semuaKunci();

        Livewire::test(PengaturanMenu::class)
            ->assertSet('terlihat', $semua)
            ->set('terlihat', array_values(array_diff($semua, ['leave.index', 'grup:loan'])))
            ->call('simpan')
            ->assertRedirect(route('pengaturan.menu'));

        $this->assertEqualsCanonicalizing(['leave.index', 'grup:loan'], Pengaturan::find(MenuService::KUNCI)->nilai);

        $this->app->forgetScopedInstances();

        Livewire::test(PengaturanMenu::class)
            ->assertSet('terlihat', array_values(array_diff($semua, ['leave.index', 'grup:loan'])))
            ->call('tampilkanSemua')
            ->assertSet('terlihat', $semua);
    }
}
