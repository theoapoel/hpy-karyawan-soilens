@extends('layouts.app')

@section('title', 'Ulang Tahun Karyawan')
@section('heading', 'Ulang Tahun Karyawan')
@section('subheading', 'Siapa saja yang berulang tahun bulan ini dan sepanjang tahun, berdasarkan tanggal lahir di ERP HPY.')

@section('content')
    @livewire('hr.birthday-report')
@endsection
