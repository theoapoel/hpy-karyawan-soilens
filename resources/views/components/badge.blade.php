@props(['color' => 'slate'])

@php
    // Nama warna semantik dipetakan ke pil bergaya HPYERP (titik + tint).
    $tone = [
        'slate' => 'pill-gray',
        'gray' => 'pill-gray',
        'primary' => 'pill-primary',
        'secondary' => 'pill-primary',
        'info' => 'pill-primary',
        'success' => 'pill-green',
        'green' => 'pill-green',
        'danger' => 'pill-red',
        'red' => 'pill-red',
        'warning' => 'pill-amber',
        'amber' => 'pill-amber',
    ][$color] ?? 'pill-gray';
@endphp

<span {{ $attributes->merge(['class' => "pill $tone"]) }}>{{ $slot }}</span>
