@extends('layouts.app')

@section('title', 'Absensi Saya')
@section('heading', 'Absensi Saya')
@section('subheading', 'Catat kehadiran masuk dan pulang Anda.')

@section('content')
    <div class="mx-auto max-w-2xl">
        <x-card>
            @livewire('hr.checkin-widget')
        </x-card>
    </div>
@endsection
