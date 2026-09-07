<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Beranda') &middot; {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('images/hpykaryawan-transparan.png') }}" type="image/png">
    @include('partials.head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="grain min-h-full bg-ink text-body" x-data="{ sidebarOpen: false }">

    <a href="#konten" class="skip-link">Langsung ke konten</a>

    {{-- Sidebar --}}
    @include('partials.sidebar')

    {{-- Lapisan gelap di balik sidebar pada layar kecil --}}
    <div x-show="sidebarOpen" x-motion="scrim" x-cloak @click="sidebarOpen = false"
         class="fixed inset-0 z-30 bg-black/40 backdrop-blur-sm lg:hidden" aria-hidden="true"></div>

    <div class="flex min-h-dvh flex-col lg:pl-60">
        @include('partials.topbar')

        <main id="konten" tabindex="-1" class="m-page w-full flex-1 p-4 outline-none sm:p-6 lg:p-8">
            @hasSection('heading')
                <div class="mb-6">
                    <h1 class="text-xl font-semibold tracking-tight text-bright">@yield('heading')</h1>
                    @hasSection('subheading')
                        <p class="mt-1 text-sm text-dim">@yield('subheading')</p>
                    @endif
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="px-6 pb-6 text-center text-xs text-dim">
            &copy; {{ date('Y') }} HPY Solution &middot;
            <a href="https://hpysolution.com" target="_blank" rel="noopener" class="transition-colors hover:text-primary">hpysolution.com</a>
        </footer>
    </div>

    @include('partials.toast')

    @livewireScripts
    @stack('scripts')
</body>
</html>
