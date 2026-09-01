@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
    <div class="mb-6">
        <h1 class="text-xl font-semibold text-dark">Masuk</h1>
        <p class="mt-1 text-sm text-slate-500">Gunakan akun ERP HPY Anda untuk melanjutkan.</p>
    </div>

    @if (session('warning'))
        <div class="mb-5 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-amber-200">
            {{ session('warning') }}
        </div>
    @endif

    @error('email')
        <div class="mb-5 flex gap-2 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-200">
            <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v5M12 16h.01M12 21a9 9 0 110-18 9 9 0 010 18z"/>
            </svg>
            <span>{{ $message }}</span>
        </div>
    @enderror

    <form method="POST" action="{{ route('login.proses') }}" x-data="{ tampil: false, kirim: false }"
          @submit="kirim = true" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="form-label">Email</label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 7l9 6 9-6M4 5h16v14H4z"/>
                    </svg>
                </span>
                <input id="email" name="email" type="email" required autofocus autocomplete="username"
                       value="{{ old('email') }}" placeholder="nama@perusahaan.com"
                       class="form-input pl-10">
            </div>
        </div>

        <div>
            <label for="password" class="form-label">Kata Sandi</label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 11V8a4 4 0 118 0v3M5 11h14v10H5z"/>
                    </svg>
                </span>
                <input id="password" name="password" required autocomplete="current-password"
                       :type="tampil ? 'text' : 'password'" placeholder="Masukkan kata sandi"
                       class="form-input px-10">
                <button type="button" @click="tampil = !tampil"
                        class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600"
                        :aria-label="tampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'">
                    <svg x-show="!tampil" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                    <svg x-show="tampil" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.6 10.6A3 3 0 0013.4 13.4M9.9 5.2A9.6 9.6 0 0112 5c6.4 0 10 7 10 7a17 17 0 01-3.2 4.1M6.3 6.4A17 17 0 002 12s3.6 7 10 7c1.2 0 2.3-.2 3.3-.6"/>
                    </svg>
                </button>
            </div>
        </div>

        <label class="flex select-none items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" value="1"
                   class="h-4 w-4 rounded border-slate-300 text-primary focus:ring-primary">
            Ingat saya di perangkat ini
        </label>

        <button type="submit" class="btn-primary w-full py-2.5" :disabled="kirim">
            <svg x-show="kirim" x-cloak class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/>
            </svg>
            <span x-text="kirim ? 'Memproses…' : 'Masuk'">Masuk</span>
        </button>
    </form>

    <p class="mt-6 border-t border-slate-100 pt-5 text-center text-xs text-slate-400">
        Lupa kata sandi? Hubungi administrator ERP HPY perusahaan Anda.
    </p>
@endsection
