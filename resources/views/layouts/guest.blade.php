<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk') &middot; {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('images/hpykaryawan-transparan.png') }}" type="image/png">
    @include('partials.head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="flex min-h-full bg-ink text-body">

    {{-- Panel brand: kolom kiri, hanya di layar lebar --}}
    <div class="hidden w-[52%] lg:block xl:w-[56%]">
        @include('partials.login-backdrop')
    </div>

    {{-- Kolom form --}}
    <div class="relative flex flex-1 flex-col bg-surface">
        <div class="absolute right-5 top-5 z-10" x-data>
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
        </div>

        <div class="flex flex-1 items-center justify-center px-6 py-12">
            <div class="m-page w-full max-w-sm">
                <span class="logo-plate -ml-2 mb-6">
                    <img src="{{ asset('images/hpykaryawan-transparan.png') }}" alt="HPY Karyawan"
                         class="h-20 w-auto max-w-full object-contain">
                </span>

                @yield('content')
            </div>
        </div>

        <div class="flex flex-col items-center gap-1.5 px-6 pb-5 text-[11px] text-dim">
            <span class="uppercase tracking-wider">Powered by</span>
            <a href="https://hpysolution.com/?utm_source=hpykaryawan&utm_medium=app&utm_campaign=powered_by"
               target="_blank" rel="noopener" class="logo-plate">
                <img src="{{ asset('images/hpysolution.png') }}" alt="HPY Solution" class="h-7 w-auto object-contain">
            </a>
        </div>
    </div>

    @include('partials.toast')

    @livewireScripts
    @stack('scripts')
</body>
</html>
