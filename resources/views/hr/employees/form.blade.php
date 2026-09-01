@extends('layouts.app')

@section('title', $employeeId ? 'Ubah Karyawan' : 'Tambah Karyawan')
@section('heading', $employeeId ? 'Ubah Data Karyawan' : 'Tambah Karyawan')
@section('subheading', $employeeId
    ? 'Perubahan langsung tersimpan ke ERP HPY.'
    : 'Data karyawan baru akan tersimpan di ERP HPY.')

@section('content')
    <div class="mb-4">
        <a href="{{ $employeeId ? route('employees.show', $employeeId) : route('employees.index') }}"
           class="inline-flex items-center gap-1 text-sm text-slate-500 hover:text-primary">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" d="M15 18l-6-6 6-6"/>
            </svg>
            Kembali
        </a>
    </div>

    @livewire('hr.employee-form', ['employeeId' => $employeeId])
@endsection
