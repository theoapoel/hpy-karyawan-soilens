@extends('layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Dashboard HR')
@section('subheading', 'Ringkasan kehadiran dan aktivitas karyawan hari ini.')

@section('content')
    @livewire('hr.dashboard-ringkasan')

    <div class="mt-6">
        @livewire('hr.dashboard-grafik')
    </div>

    {{-- Kartu "Absensi Cepat" sementara disembunyikan (bersama menu Absensi Saya).
         Untuk menampilkan lagi, kembalikan grid lg:grid-cols-3 dan blok berikut:
         <x-card title="Absensi Cepat" subtitle="Catat kehadiran Anda hari ini">
             @livewire('hr.checkin-widget', ['ringkas' => true])
         </x-card> --}}
@endsection
