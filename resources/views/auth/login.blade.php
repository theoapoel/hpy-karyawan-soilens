@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
    <h1 class="text-xl font-medium text-bright">Masuk</h1>
    <p class="mb-6 mt-1 text-sm text-dim">Gunakan akun ERP HPY Anda.</p>

    <form method="POST" action="{{ route('login.proses') }}" x-data="{ tampil: false, kirim: false }"
          @submit="kirim = true" class="space-y-4">
        @csrf

        @if (session('warning'))
            <div class="notice notice-amber" role="status">{{ session('warning') }}</div>
        @endif

        @error('email')
            <div class="notice notice-red" role="alert">{{ $message }}</div>
        @enderror

        <div class="space-y-1">
            <label for="email" class="block text-xs text-dim">Email atau Username</label>
            <input id="email" name="email" type="text" required autofocus autocomplete="username"
                   value="{{ old('email') }}" placeholder="nama@perusahaan.co.id"
                   class="form-input" :readonly="kirim" @error('email') aria-invalid="true" @enderror>
        </div>

        <div class="space-y-1">
            <label for="password" class="block text-xs text-dim">Password</label>
            <div class="relative">
                <input id="password" name="password" type="password" required autocomplete="current-password"
                       :type="tampil ? 'text' : 'password'" placeholder="••••••••"
                       class="form-input pr-10" :readonly="kirim">
                <button type="button" tabindex="-1" @click="tampil = !tampil"
                        class="icon-btn absolute right-0.5 top-1/2 h-8 w-8 -translate-y-1/2"
                        :aria-label="tampil ? 'Sembunyikan password' : 'Tampilkan password'" :aria-pressed="tampil">
                    <svg x-show="!tampil" class="h-[15px] w-[15px]" fill="none" stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>
                    </svg>
                    <svg x-show="tampil" x-cloak class="h-[15px] w-[15px]" fill="none" stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M3 3l18 18M10.6 10.6A3 3 0 0013.4 13.4M9.9 5.2A9.6 9.6 0 0112 5c6.4 0 10 7 10 7a17 17 0 01-3.2 4.1M6.3 6.4A17 17 0 002 12s3.6 7 10 7c1.2 0 2.3-.2 3.3-.6"/>
                    </svg>
                </button>
            </div>
        </div>

        <label class="flex cursor-pointer select-none items-center gap-2 text-sm text-body">
            <input type="checkbox" name="remember" value="1" class="form-check">
            Ingat saya di perangkat ini
        </label>

        <button type="submit" class="btn-primary w-full justify-center py-2.5" :disabled="kirim">
            <svg x-show="kirim" x-cloak class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/>
            </svg>
            <svg x-show="!kirim" class="h-[15px] w-[15px]" fill="none" stroke="currentColor" stroke-width="2"
                 stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4M10 17l5-5-5-5M15 12H3"/>
            </svg>
            <span x-text="kirim ? 'Memproses…' : 'Masuk'">Masuk</span>
        </button>

        <p class="text-center text-xs text-dim">Lupa password? Hubungi administrator ERP HPY perusahaan Anda.</p>
    </form>
@endsection
