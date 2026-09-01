@extends('layouts.app')

@section('title', $konfig['label'])
@section('heading', $konfig['label'])
@section('subheading', $konfig['deskripsi'])

@section('content')
    @if (! empty($konfig['form']))
        <div class="mb-4 flex justify-end">
            @livewire('hr.modul-erp-form', ['slug' => $konfig['slug']], key('form-'.$konfig['slug']))
        </div>
    @endif

    @livewire('hr.modul-erp-table', ['slug' => $konfig['slug']], key('tabel-'.$konfig['slug']))
@endsection
