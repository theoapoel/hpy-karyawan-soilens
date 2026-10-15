@extends('layouts.app')

@section('title', 'Alokasi Cuti')
@section('heading', 'Alokasi Cuti')
@section('subheading', 'Jatah cuti yang dialokasikan, sudah terpakai, dan sisanya, sesuai data Leave Allocation di ERP HPY.')

@section('content')
    @if (auth()->user()->bolehLihatSemua())
        <div class="mb-4 flex justify-end">
            @livewire('hr.modul-erp-form', ['slug' => 'leave-allocation'], key('form-leave-allocation'))
        </div>
    @endif

    @livewire('hr.leave-allocation-table')
@endsection
