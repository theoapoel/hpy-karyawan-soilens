@extends('layouts.app')

@section('title', 'Kehadiran')
@section('heading', 'Kehadiran')
@section('subheading', 'Rekap kehadiran bulanan dalam bentuk kalender.')

@section('content')
    @livewire('hr.attendance-calendar')
@endsection
