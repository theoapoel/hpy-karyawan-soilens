@props([
    'variant' => 'primary', // primary | secondary | accent | outline | danger
    'type' => 'button',
    'href' => null,
])

@php
    $class = [
        'primary' => 'btn-primary',
        'secondary' => 'btn-secondary',
        'accent' => 'btn-accent',
        'outline' => 'btn-outline',
        'danger' => 'btn-danger',
    ][$variant] ?? 'btn-primary';
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</button>
@endif
