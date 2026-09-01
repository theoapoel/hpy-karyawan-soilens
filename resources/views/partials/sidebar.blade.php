@php
    $pengguna = auth()->user();

    // 'peran' menentukan siapa yang boleh melihat menu; null berarti semua peran.
    $menu = [
        ['route' => 'dashboard', 'label' => 'Dashboard', 'peran' => null,
         'icon' => 'M3 12l9-9 9 9M5 10v10h14V10'],
        ['route' => 'employees.index', 'label' => 'Karyawan', 'peran' => ['hr_manager', 'hr_user'],
         'icon' => 'M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87M12 12a4 4 0 100-8 4 4 0 000 8z'],
        ['route' => 'checkin.index', 'label' => 'Absensi Saya', 'peran' => null,
         'icon' => 'M12 8v4l3 2M12 21a9 9 0 110-18 9 9 0 010 18z'],
        ['route' => 'attendance.index', 'label' => 'Kehadiran', 'peran' => null,
         'icon' => 'M8 3v4M16 3v4M3 9h18M4 5h16v16H4z'],
        ['route' => 'import-absensi.index', 'label' => 'Import Absensi', 'peran' => ['hr_manager', 'hr_user'],
         'icon' => 'M12 16V4m0 0l-4 4m4-4l4 4M4 20h16'],
        ['route' => 'leave.index', 'label' => 'Cuti', 'peran' => null,
         'icon' => 'M9 12l2 2 4-4M5 4h14v16H5z'],
        ['route' => 'salary-slip.index', 'label' => 'Slip Gaji', 'peran' => null,
         'icon' => 'M7 8h10M7 12h6M6 3h12v18l-3-2-3 2-3-2-3 2z'],
        ['route' => 'holiday.index', 'label' => 'Hari Libur', 'peran' => null,
         'icon' => 'M12 3v18M3 12h18M6 6l12 12M18 6L6 18'],
    ];
@endphp

<aside class="fixed inset-y-0 left-0 z-40 w-64 transform overflow-y-auto bg-primary transition-transform duration-200 lg:translate-x-0"
       :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">

    {{-- Pita putih agar logo (berwarna gelap) terbaca jelas di atas sidebar biru --}}
    <div class="bg-white px-4 py-5 shadow-sm">
        <a href="{{ route('dashboard') }}" class="block">
            <img src="{{ asset('images/hpykaryawan-transparan.png') }}" alt="HPY Karyawan" class="h-auto w-full">
        </a>
    </div>

    <nav class="space-y-1 p-3 pb-32">
        @foreach ($menu as $item)
            @continue (! Route::has($item['route']))
            @continue ($item['peran'] && $pengguna && ! in_array($pengguna->role, $item['peran'], true))

            <a href="{{ route($item['route']) }}"
               class="sidebar-link {{ request()->routeIs(str_replace('.index', '.*', $item['route'])) || request()->routeIs($item['route']) ? 'sidebar-link-active' : '' }}">
                <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8"
                     stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                    <path d="{{ $item['icon'] }}"></path>
                </svg>
                {{ $item['label'] }}
            </a>
        @endforeach

        {{-- Grup modul ERP (Performance, Recruitment, Lifecycle, Training, Loans) --}}
        @foreach (\App\Services\Erp\ModulErpService::grupUntuk($pengguna) as $kodeGrup => $grup)
            @php
                $aktifGrup = request()->routeIs('modul.*')
                    && in_array(request()->route('modul'), $grup['modul'], true);
            @endphp

            <div x-data="{ buka: {{ $aktifGrup ? 'true' : 'false' }} }">
                <button type="button" @click="buka = !buka"
                        class="sidebar-link w-full justify-between {{ $aktifGrup ? 'sidebar-link-active' : '' }}">
                    <span class="flex items-center gap-3">
                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8"
                             stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                            <path d="{{ $grup['icon'] }}"></path>
                        </svg>
                        {{ $grup['label'] }}
                    </span>
                    <svg class="h-4 w-4 shrink-0 transition-transform" :class="buka ? 'rotate-180' : ''"
                         fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24">
                        <path d="M6 9l6 6 6-6"></path>
                    </svg>
                </button>

                <div x-show="buka" x-transition.opacity.duration.150ms class="mt-1 space-y-1 pl-6" @if(!$aktifGrup) style="display:none" @endif>
                    @foreach ($grup['modul'] as $slugModul)
                        @php $konfigModul = \App\Services\Erp\ModulErpService::konfigurasi($slugModul); @endphp
                        <a href="{{ route('modul.index', $slugModul) }}"
                           class="sidebar-link py-2 text-sm {{ request()->routeIs('modul.*') && request()->route('modul') === $slugModul ? 'sidebar-link-active' : '' }}">
                            {{ $konfigModul['label'] }}
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach

        @if ($pengguna && $pengguna->punyaDataKaryawan())
            <a href="{{ route('employees.profil') }}"
               class="sidebar-link {{ request()->routeIs('employees.profil') ? 'sidebar-link-active' : '' }}">
                <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8"
                     stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                    <path d="M12 12a4 4 0 100-8 4 4 0 000 8zM6 20a6 6 0 0112 0"></path>
                </svg>
                Profil Saya
            </a>
        @endif
    </nav>

    <div class="absolute inset-x-0 bottom-0 space-y-3 border-t border-white/10 bg-primary p-3">
        @auth
            <form method="POST" action="{{ route('logout') }}" x-data="{ kirim: false }" @submit="kirim = true">
                @csrf
                <button type="submit" class="sidebar-link w-full text-blue-100 hover:bg-danger hover:text-white"
                        :disabled="kirim">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8"
                         stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                        <path d="M16 17l5-5-5-5M21 12H9M12 19H5V5h7"></path>
                    </svg>
                    <span x-text="kirim ? 'Keluar…' : 'Keluar'">Keluar</span>
                </button>
            </form>
        @endauth

        <p class="px-3 text-xs text-blue-300">
            HPY Karyawan &middot; Versi {{ config('app.version', '1.0.0') }}
        </p>
    </div>
</aside>
