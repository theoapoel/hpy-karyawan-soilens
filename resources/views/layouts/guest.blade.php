<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk') &middot; {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('images/hpykaryawan-transparan.png') }}" type="image/png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="flex min-h-full items-center justify-center bg-light p-4">

    <div class="w-full max-w-md">
        <div class="overflow-hidden rounded-2xl bg-white shadow-lg ring-1 ring-slate-200">

            <div class="flex justify-center border-b border-slate-100 px-8 pb-7 pt-8">
                <img src="{{ asset('images/hpykaryawan-transparan.png') }}" alt="HPY Karyawan"
                     class="h-auto w-60 max-w-full">
            </div>

            <div class="px-8 py-8">
                @yield('content')
            </div>
        </div>

        <p class="mt-6 text-center text-xs text-slate-400">
            &copy; {{ date('Y') }} HPY Solution &middot;
            <a href="https://hpysolution.com" target="_blank" rel="noopener"
               class="text-slate-500 hover:text-primary">hpysolution.com</a>
        </p>
    </div>

    @include('partials.toast')

    @livewireScripts
    @stack('scripts')
</body>
</html>
