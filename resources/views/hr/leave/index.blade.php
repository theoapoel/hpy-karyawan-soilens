@extends('layouts.app')

@section('title', 'Cuti')
@section('heading', 'Cuti')
@section('subheading', 'Pengajuan cuti dan saldo cuti Anda.')

@section('content')
    <div class="card card-body">
        @livewire('hr.leave-form')
    </div>

    @livewire('hr.leave-approval-table')
@endsection
