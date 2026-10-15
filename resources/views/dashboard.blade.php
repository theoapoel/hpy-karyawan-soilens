@extends('layouts.app')

@php
    $jam = now()->hour;
    $sapaan = match (true) {
        $jam < 11 => 'Selamat pagi',
        $jam < 15 => 'Selamat siang',
        $jam < 19 => 'Selamat sore',
        default => 'Selamat malam',
    };
    $namaDepan = explode(' ', trim(auth()->user()->name))[0];
@endphp

@section('title', 'Dashboard')
@section('heading', "{$sapaan}, {$namaDepan}")
@section('subheading', 'Ringkasan kehadiran dan aktivitas karyawan hari ini.')

@section('content')
    @livewire('hr.dashboard-ringkasan')

    <div class="mt-6">
        @livewire('hr.dashboard-grafik')
    </div>

    {{-- Grafik 7 hari di atas tetap satu kolom penuh; widget ringkas di bawah ini dibagi dua kolom.
         "Belum Absen Masuk" menampilkan data seluruh karyawan, jadi hanya untuk HR. --}}
    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        @livewire('hr.dashboard-kehadiran-bulanan')

        @if (auth()->user()->bolehLihatSemua())
            @livewire('hr.dashboard-belum-absen')
        @endif
    </div>

    {{-- Kartu "Absensi Cepat" sementara disembunyikan (bersama menu Absensi Saya).
         Untuk menampilkan lagi, kembalikan grid lg:grid-cols-3 dan blok berikut:
         <x-card title="Absensi Cepat" subtitle="Catat kehadiran Anda hari ini">
             @livewire('hr.checkin-widget', ['ringkas' => true])
         </x-card> --}}
@endsection
