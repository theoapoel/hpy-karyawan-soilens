@extends('layouts.app')

@section('title', 'Import Absensi')
@section('heading', 'Import Absensi')
@section('subheading', 'Tiga langkah: sinkron karyawan dari ERP, unggah log mesin, lalu pratinjau dan kirim ke ERP.')

@section('content')
    @livewire('hr.import-absensi')
@endsection
