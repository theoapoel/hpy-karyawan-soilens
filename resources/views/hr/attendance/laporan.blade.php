@extends('layouts.app')

@section('title', 'Laporan Kehadiran')
@section('heading', 'Laporan Kehadiran Bulanan')
@section('subheading', auth()->user()->bolehLihatSemua()
    ? 'Matriks kehadiran seluruh karyawan per tanggal, lengkap dengan rekap, keterlambatan, dan ekspor Excel.'
    : 'Matriks kehadiran Anda per tanggal, lengkap dengan rekap bulanan dan ekspor Excel.')

@section('content')
    <div class="cetak-sembunyi mb-4 flex flex-wrap items-center gap-2 text-sm">
        <a href="{{ route('attendance.index') }}" class="link inline-flex items-center gap-1">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M15 18l-6-6 6-6"/></svg>
            Kalender kehadiran
        </a>
    </div>

    @livewire('hr.attendance-report')
@endsection
