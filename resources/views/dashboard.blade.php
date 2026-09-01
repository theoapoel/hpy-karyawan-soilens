@extends('layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Dashboard HR')
@section('subheading', 'Ringkasan kehadiran dan aktivitas karyawan hari ini.')

@section('content')
    @livewire('hr.dashboard-ringkasan')

    <div class="mt-6 grid gap-4 lg:grid-cols-3">
        <div class="lg:col-span-2">
            @livewire('hr.dashboard-grafik')
        </div>

        <x-card title="Absensi Cepat" subtitle="Catat kehadiran Anda hari ini">
            @livewire('hr.checkin-widget', ['ringkas' => true])

            <div class="mt-4 border-t border-slate-100 pt-4">
                <a href="{{ route('checkin.index') }}" class="text-sm font-medium text-primary hover:underline">
                    Lihat riwayat absensi &rarr;
                </a>
            </div>
        </x-card>
    </div>
@endsection
