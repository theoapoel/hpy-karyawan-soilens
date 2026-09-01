@props(['color' => 'slate'])

@php
    $tone = [
        'slate' => 'bg-slate-100 text-slate-700',
        'primary' => 'bg-primary/10 text-primary',
        'secondary' => 'bg-secondary/10 text-sky-700',
        'success' => 'bg-success/10 text-emerald-700',
        'danger' => 'bg-danger/10 text-red-700',
        'warning' => 'bg-warning/10 text-amber-700',
    ][$color] ?? 'bg-slate-100 text-slate-700';
@endphp

<span {{ $attributes->merge(['class' => "badge $tone"]) }}>{{ $slot }}</span>
