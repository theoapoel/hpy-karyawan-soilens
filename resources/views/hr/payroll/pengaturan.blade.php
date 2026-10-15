@extends('layouts.app')

@section('title', 'Pengaturan Payroll')
@section('heading', 'Pengaturan Payroll')
@section('subheading', 'Pengaturan penggajian pada ERP HPY: dasar perhitungan hari kerja, pembulatan, dan pengiriman slip gaji.')

@section('content')
    @livewire('hr.payroll-settings')
@endsection
