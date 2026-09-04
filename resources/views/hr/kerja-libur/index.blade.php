@extends('layouts.app')

@section('title', 'Kerja di Hari Libur')
@section('heading', 'Kerja di Hari Libur')
@section('subheading', 'Karyawan yang tercatat hadir pada akhir pekan atau hari libur, untuk dasar lembur dan cuti pengganti.')

@section('content')
    @livewire('hr.holiday-work-report')
@endsection
