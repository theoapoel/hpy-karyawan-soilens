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
<body class="grain flex min-h-full flex-col items-center justify-center bg-ink p-4 text-body">

    <div class="fixed right-4 top-4 z-10" x-data>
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

    <div class="m-page w-full max-w-md">
        <div class="card overflow-hidden shadow-xl">
            <div class="brand-bar" aria-hidden="true"></div>

            <div class="flex justify-center border-b border-edge px-8 pb-7 pt-8">
                <span class="logo-plate">
                    <img src="{{ asset('images/hpykaryawan-transparan.png') }}" alt="HPY Karyawan"
                         class="h-auto w-56 max-w-full">
                </span>
            </div>

            <div class="px-8 py-8">
                @yield('content')
            </div>
        </div>

        <p class="mt-6 text-center text-xs text-dim">
            &copy; {{ date('Y') }} HPY Solution &middot;
            <a href="https://hpysolution.com" target="_blank" rel="noopener"
               class="transition-colors hover:text-primary">hpysolution.com</a>
        </p>
    </div>

    @include('partials.toast')

    @livewireScripts
    @stack('scripts')
</body>
</html>
