@php
    $pengguna = auth()->user();

    // Daftar menu: config/menu.php; tampil/sembunyi diatur Administrator (App\Services\MenuService).
    $layananMenu = app(\App\Services\MenuService::class);
    $menu = $layananMenu->utamaUntuk($pengguna);

    $aktif = fn (string $route) => request()->routeIs(str_replace('.index', '.*', $route)) || request()->routeIs($route);
@endphp

<aside id="sidebar"
       class="fixed inset-y-0 left-0 z-40 flex w-60 flex-col border-r border-edge bg-surface transition-transform duration-200 ease-out motion-reduce:transition-none lg:translate-x-0"
       :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
       @keydown.escape.window="sidebarOpen = false"
       aria-label="Navigasi utama">

    {{-- Logo berwarna gelap: .logo-plate memberi alas putih pada tema gelap --}}
    <a href="{{ route('dashboard') }}" class="flex h-16 shrink-0 items-center border-b border-edge px-4" title="Ke dashboard">
        <span class="logo-plate max-w-full">
            <img src="{{ asset('images/hpykaryawan-transparan.png') }}" alt="HPY Karyawan" class="max-h-9 w-auto max-w-full object-contain">
        </span>
    </a>

    <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
        <p class="px-3 pb-1 text-[10px] font-medium uppercase tracking-[0.16em] text-dim">Menu</p>

        @foreach ($menu as $item)
            <a href="{{ route($item['route']) }}"
               class="side-link {{ $aktif($item['route']) ? 'active' : '' }}"
               @if ($aktif($item['route'])) aria-current="page" @endif>
                <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.75"
                     stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="{{ $item['icon'] }}"></path>
                </svg>
                {{ $item['label'] }}
            </a>
        @endforeach

        {{-- Grup modul ERP (Performance, Recruitment, Lifecycle, Training, Loans) --}}
        @foreach ($layananMenu->grupUntuk($pengguna) as $kodeGrup => $grup)
            @php
                $aktifGrup = (request()->routeIs('modul.*')
                        && in_array(request()->route('modul'), $grup['modul'], true))
                    || collect($grup['tautan'] ?? [])->contains(fn ($t) => request()->routeIs($t['route']));
            @endphp

            <div x-data="{ buka: {{ $aktifGrup ? 'true' : 'false' }} }">
                <button type="button" @click="buka = !buka" :aria-expanded="buka"
                        class="side-link justify-between {{ $aktifGrup ? 'active' : '' }}">
                    <span class="flex items-center gap-2.5">
                        <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.75"
                             stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="{{ $grup['icon'] }}"></path>
                        </svg>
                        {{ $grup['label'] }}
                    </span>
                    <svg class="h-4 w-4 shrink-0 transition-transform duration-200 motion-reduce:transition-none"
                         :class="buka && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M6 9l6 6 6-6"></path>
                    </svg>
                </button>

                <div x-show="buka" x-motion="reveal" x-cloak class="mt-1 space-y-0.5 pl-7">
                    @foreach ($grup['modul'] as $slugModul)
                        @php
                            $konfigModul = \App\Services\Erp\ModulErpService::konfigurasi($slugModul);
                            $aktifModul = request()->routeIs('modul.*') && request()->route('modul') === $slugModul;
                        @endphp
                        <a href="{{ route('modul.index', $slugModul) }}"
                           class="side-link side-sub {{ $aktifModul ? 'active' : '' }}"
                           @if ($aktifModul) aria-current="page" @endif>
                            {{ $konfigModul['label'] }}
                        </a>
                    @endforeach

                    @foreach ($grup['tautan'] ?? [] as $tautan)
                        @continue(! Route::has($tautan['route']))
                        <a href="{{ route($tautan['route']) }}"
                           class="side-link side-sub {{ request()->routeIs($tautan['route']) ? 'active' : '' }}"
                           @if (request()->routeIs($tautan['route'])) aria-current="page" @endif>
                            {{ $tautan['label'] }}
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach

        @if ($pengguna && ($pengguna->punyaDataKaryawan() || $pengguna->isAdministrator()))
            <p class="px-3 pb-1 pt-4 text-[10px] font-medium uppercase tracking-[0.16em] text-dim">Akun</p>
        @endif

        @if ($pengguna && $pengguna->isAdministrator())
            <a href="{{ route('pengaturan.menu') }}"
               class="side-link {{ request()->routeIs('pengaturan.menu') ? 'active' : '' }}"
               @if (request()->routeIs('pengaturan.menu')) aria-current="page" @endif>
                <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.75"
                     stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M4 6h10M18 6h2M4 12h2M10 12h10M4 18h8M16 18h4M16 4v4M8 10v4M14 16v4"></path>
                </svg>
                Pengaturan Menu
            </a>
        @endif

        @if ($pengguna && $pengguna->punyaDataKaryawan())
            <a href="{{ route('employees.profil') }}"
               class="side-link {{ request()->routeIs('employees.profil') ? 'active' : '' }}"
               @if (request()->routeIs('employees.profil')) aria-current="page" @endif>
                <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.75"
                     stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M12 12a4 4 0 100-8 4 4 0 000 8zM6 20a6 6 0 0112 0"></path>
                </svg>
                Profil Saya
            </a>
        @endif
    </nav>

    <div class="shrink-0 space-y-3 border-t border-edge px-3 py-3">
        @auth
            <form method="POST" action="{{ route('logout') }}" x-data="{ kirim: false }" @submit="kirim = true">
                @csrf
                <button type="submit" class="side-link hover:bg-danger/10 hover:text-danger" :disabled="kirim">
                    <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.75"
                         stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M16 17l5-5-5-5M21 12H9M12 19H5V5h7"></path>
                    </svg>
                    <span x-text="kirim ? 'Keluar…' : 'Keluar'">Keluar</span>
                </button>
            </form>
        @endauth

        <div class="px-3">
            <p class="mb-2 flex items-center gap-2 text-[10px] font-medium uppercase tracking-[0.16em] text-dim">
                <span class="h-1.5 w-1.5 rounded-full bg-success" aria-hidden="true"></span>
                Powered by
            </p>
            <a href="https://hpysolution.com" target="_blank" rel="noopener" title="HPY Solution"
               class="logo-plate rounded-lg transition-opacity hover:opacity-80">
                <img src="{{ asset('images/hpysolution.png') }}" alt="HPY Solution" class="h-9 w-auto object-contain">
            </a>
            <p class="mt-2 text-xs text-dim">HPY Karyawan &middot; Versi {{ config('app.version', '1.0.0') }}</p>
        </div>
    </div>
</aside>
