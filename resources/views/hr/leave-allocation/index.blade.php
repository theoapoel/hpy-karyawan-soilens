@extends('layouts.app')

@section('title', 'Alokasi Cuti')
@section('heading', 'Alokasi Cuti')
@section('subheading', 'Jatah cuti yang dialokasikan, sudah terpakai, dan sisanya, sesuai data Leave Allocation di ERP HPY.')

@section('content')
    @livewire('hr.leave-allocation-table')
@endsection
