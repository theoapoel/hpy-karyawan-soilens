@php
    $user = auth()->user();
@endphp

<header class="sticky top-0 z-20 flex h-16 items-center justify-between gap-3 border-b border-edge bg-surface/85 px-4 backdrop-blur-md sm:px-6 lg:px-8">

    <div class="flex min-w-0 items-center gap-2">
        <button type="button" @click="sidebarOpen = !sidebarOpen"
                class="icon-btn lg:hidden" aria-label="Buka menu navigasi"
                aria-controls="sidebar" :aria-expanded="sidebarOpen">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"
                 viewBox="0 0 24 24" aria-hidden="true">
                <path d="M4 6h16M4 12h16M4 18h16"></path>
            </svg>
        </button>

        <span class="logo-plate sm:hidden">
            <img src="{{ asset('images/hpykaryawan-transparan.png') }}" alt="HPY Karyawan" class="h-7 w-auto">
        </span>

        {{-- Jejak lokasi: nama aplikasi / judul halaman --}}
        <nav class="hidden min-w-0 items-center gap-2 text-sm sm:flex" aria-label="Lokasi halaman">
            <span class="text-dim">{{ config('app.name') }}</span>
            <span class="text-dim" aria-hidden="true">/</span>
            <span class="truncate font-medium text-bright">@yield('title', 'Beranda')</span>
        </nav>
    </div>

    <div class="flex items-center gap-1 sm:gap-2">
        <button type="button" class="theme-toggle" @click="$store.theme?.toggle()"
                :aria-label="$store.theme?.dark ? 'Ganti ke tema terang' : 'Ganti ke tema gelap'"
                :title="$store.theme?.dark ? 'Tema terang' : 'Tema gelap'">
            <svg x-show="$store.theme?.dark" x-cloak class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.75"
                 stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>
            </svg>
            <svg x-show="!$store.theme?.dark" class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.75"
                 stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M21 12.8A9 9 0 1111.2 3a7 7 0 009.8 9.8z"/>
            </svg>
        </button>

        @if ($user)
            <div class="relative ml-1 border-l border-edge pl-2 sm:pl-3" x-data="{ open: false }"
                 @click.outside="open = false" @keydown.escape.window="open = false">
                <button type="button" @click="open = !open" :aria-expanded="open" aria-haspopup="menu"
                        class="flex cursor-pointer items-center gap-2.5 rounded-lg py-1 pl-1 pr-2 transition-colors duration-150 hover:bg-hover">
                    @if ($user->avatar_url)
                        <img src="{{ $user->avatar_url }}" alt="" class="h-8 w-8 rounded-full object-cover">
                    @else
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-primary text-xs font-semibold text-on-accent" aria-hidden="true">
                            {{ $user->inisial() }}
                        </span>
                    @endif
                    <span class="hidden max-w-40 truncate text-sm text-bright sm:block">{{ $user->namaTampilan() }}</span>
                    <svg class="h-3.5 w-3.5 text-dim transition-transform duration-150 motion-reduce:transition-none" :class="open && 'rotate-180'"
                         fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M6 9l6 6 6-6"></path>
                    </svg>
                </button>

                <div x-show="open" x-motion="dropdown" x-cloak role="menu" aria-label="Menu akun"
                     class="absolute right-0 top-full z-50 mt-2 w-64 overflow-hidden rounded-lg border border-edge-2 bg-surface-2 py-1 shadow-xl">
                    <div class="border-b border-edge px-3 py-2.5">
                        <p class="truncate text-sm font-medium text-bright">{{ $user->namaTampilan() }}</p>
                        <p class="truncate text-[11px] text-dim">{{ $user->email }}</p>
                        @if ($user->punyaDataKaryawan())
                            <p class="mt-1 truncate text-[11px] text-dim">
                                {{ $user->employee_id }}@if ($user->designation) &middot; {{ $user->designation }}@endif &middot; {{ $user->labelPeran() }}
                            </p>
                        @else
                            <p class="mt-1 text-[11px] text-warning-ink">{{ $user->labelPeran() }} &middot; Belum tertaut data karyawan</p>
                        @endif
                    </div>

                    @if ($user->punyaDataKaryawan())
                        <a href="{{ route('employees.profil') }}" role="menuitem"
                           class="flex w-full items-center gap-2 px-3 py-2 text-left text-sm text-body transition-colors hover:bg-hover hover:text-bright">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"
                                 stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M12 12a4 4 0 100-8 4 4 0 000 8zM6 20a6 6 0 0112 0"></path>
                            </svg>
                            Profil Saya
                        </a>
                    @endif

                    @if ($user->isAdministrator())
                        <a href="{{ route('pengaturan.menu') }}" role="menuitem"
                           class="flex w-full items-center gap-2 px-3 py-2 text-left text-sm text-body transition-colors hover:bg-hover hover:text-bright">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"
                                 stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M4 6h10M18 6h2M4 12h2M10 12h10M4 18h8M16 18h4M16 4v4M8 10v4M14 16v4"></path>
                            </svg>
                            Pengaturan Menu
                        </a>
                    @endif

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" role="menuitem"
                                class="flex w-full cursor-pointer items-center gap-2 px-3 py-2 text-left text-sm text-body transition-colors hover:bg-hover hover:text-danger">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"
                                 stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M16 17l5-5-5-5M21 12H9M12 19H5V5h7"></path>
                            </svg>
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        @endif
    </div>
</header>
