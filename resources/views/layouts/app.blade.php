<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Beranda') &middot; {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('images/hpykaryawan-transparan.png') }}" type="image/png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="h-full bg-light" x-data="{ sidebarOpen: false }">

    {{-- Sidebar --}}
    @include('partials.sidebar')

    {{-- Overlay sidebar untuk layar kecil --}}
    <div x-show="sidebarOpen"
         x-transition.opacity
         @click="sidebarOpen = false"
         class="fixed inset-0 z-30 bg-dark/50 lg:hidden"
         style="display: none"></div>

    <div class="lg:pl-64">
        @include('partials.topbar')

        <main class="p-4 sm:p-6">
            @hasSection('heading')
                <div class="mb-6">
                    <h1 class="text-xl font-semibold text-dark">@yield('heading')</h1>
                    @hasSection('subheading')
                        <p class="mt-1 text-sm text-slate-500">@yield('subheading')</p>
                    @endif
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="px-6 pb-6 text-center text-xs text-slate-400">
            &copy; {{ date('Y') }} HPY Solution &middot;
            <a href="https://hpysolution.com" target="_blank" rel="noopener" class="hover:text-primary">hpysolution.com</a>
        </footer>
    </div>

    @include('partials.toast')

    @livewireScripts
    @stack('scripts')
</body>
</html>
