@php
    $pengguna = auth()->user();

    // 'peran' menentukan siapa yang boleh melihat menu; null berarti semua peran.
    $menu = [
        ['route' => 'dashboard', 'label' => 'Dashboard', 'peran' => null,
         'icon' => 'M3 12l9-9 9 9M5 10v10h14V10'],
        ['route' => 'employees.index', 'label' => 'Karyawan', 'peran' => ['hr_manager', 'hr_user'],
         'icon' => 'M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87M12 12a4 4 0 100-8 4 4 0 000 8z'],
        // Sementara disembunyikan dari menu; halaman /checkin tetap bisa diakses langsung.
        // ['route' => 'checkin.index', 'label' => 'Absensi Saya', 'peran' => null,
        //  'icon' => 'M12 8v4l3 2M12 21a9 9 0 110-18 9 9 0 010 18z'],
        ['route' => 'attendance.index', 'label' => 'Kehadiran', 'peran' => null,
         'icon' => 'M8 3v4M16 3v4M3 9h18M4 5h16v16H4z'],
        ['route' => 'laporan-kehadiran.index', 'label' => 'Laporan Kehadiran', 'peran' => null,
         'icon' => 'M4 5h16v14H4zM4 10h16M4 15h16M10 10v9M15 10v9'],
        ['route' => 'laporan-ulang-tahun.index', 'label' => 'Ulang Tahun', 'peran' => null,
         'icon' => 'M4 10h16v10H4zM2 10l10-6 10 6M12 4v16M8 14h.01M16 14h.01'],
        ['route' => 'laporan-kerja-libur.index', 'label' => 'Kerja di Hari Libur', 'peran' => null,
         'icon' => 'M8 3v4M16 3v4M3 9h18M4 5h16v16H4zM9 14l2 2 4-4'],
        ['route' => 'import-absensi.index', 'label' => 'Import Absensi', 'peran' => ['hr_manager', 'hr_user'],
         'icon' => 'M12 16V4m0 0l-4 4m4-4l4 4M4 20h16'],
        ['route' => 'leave.index', 'label' => 'Cuti', 'peran' => null,
         'icon' => 'M9 12l2 2 4-4M5 4h14v16H5z'],
        ['route' => 'leave-allocation.index', 'label' => 'Alokasi Cuti', 'peran' => null,
         'icon' => 'M4 6h16M4 12h10M4 18h6M17 15l2 2 4-4'],
        ['route' => 'holiday.index', 'label' => 'Hari Libur', 'peran' => null,
         'icon' => 'M12 3v18M3 12h18M6 6l12 12M18 6L6 18'],
    ];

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
            @continue (! Route::has($item['route']))
            @continue ($item['peran'] && $pengguna && ! in_array($pengguna->role, $item['peran'], true))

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
        @foreach (\App\Services\Erp\ModulErpService::grupUntuk($pengguna) as $kodeGrup => $grup)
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

        @if ($pengguna && $pengguna->punyaDataKaryawan())
            <p class="px-3 pb-1 pt-4 text-[10px] font-medium uppercase tracking-[0.16em] text-dim">Akun</p>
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
