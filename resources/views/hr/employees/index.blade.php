@extends('layouts.app')

@section('title', 'Karyawan')
@section('heading', 'Karyawan')
@section('subheading', 'Data karyawan dari ERP HPY.')

@section('content')
    @if (auth()->user()->isHrManager())
        <div class="mb-4 flex justify-end">
            <a href="{{ route('employees.create') }}" class="btn-primary">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" d="M12 5v14M5 12h14"/>
                </svg>
                Tambah Karyawan
            </a>
        </div>
    @endif

    @livewire('hr.employee-table')
@endsection
