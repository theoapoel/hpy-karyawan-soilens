@extends('layouts.app')

@section('title', $judul)
@section('heading', $judul)
@section('subheading', 'Modul ini sedang disiapkan.')

@section('content')
    <x-card>
        <div class="flex flex-col items-center justify-center gap-3 py-16 text-center">
            <span class="flex h-14 w-14 items-center justify-center rounded-full bg-primary/10 text-primary">
                <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v5l3 2M12 21a9 9 0 110-18 9 9 0 010 18z"></path>
                </svg>
            </span>
            <h2 class="text-base font-semibold text-dark">{{ $judul }}</h2>
            <p class="max-w-md text-sm text-slate-500">
                Halaman ini akan tersedia pada tahap pengerjaan berikutnya.
            </p>
        </div>
    </x-card>
@endsection
