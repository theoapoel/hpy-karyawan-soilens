@props([
    'variant' => 'primary', // primary | secondary | accent | outline | ghost | danger
    'size' => null,         // null | sm
    'type' => 'button',
    'href' => null,
])

@php
    $class = [
        'primary' => 'btn-primary',
        'secondary' => 'btn-secondary',
        'accent' => 'btn-accent',
        'outline' => 'btn-ghost',
        'ghost' => 'btn-ghost',
        'danger' => 'btn-danger',
    ][$variant] ?? 'btn-primary';

    if ($size === 'sm') {
        $class .= ' btn-sm';
    }
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</button>
@endif
