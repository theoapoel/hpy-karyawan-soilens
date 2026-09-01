@extends('layouts.app')

@section('title', 'Import Absensi')
@section('heading', 'Import Absensi')
@section('subheading', 'Unggah file Excel dari mesin absensi (userinfo & checkin-out).')

@section('content')
    @livewire('hr.import-absensi')
@endsection
