@props([
    'label',
    'value' => '0',
    'caption' => null,
    'color' => 'primary', // primary | secondary | success | danger | warning
    'icon' => 'M12 21a9 9 0 110-18 9 9 0 010 18z',
])

@php
    $tone = [
        'primary' => 'bg-primary/10 text-primary',
        'secondary' => 'bg-secondary/10 text-secondary',
        'success' => 'bg-success/10 text-success',
        'danger' => 'bg-danger/10 text-danger',
        'warning' => 'bg-warning/10 text-warning',
    ][$color] ?? 'bg-primary/10 text-primary';
@endphp

<div {{ $attributes->merge(['class' => 'card card-body flex items-center gap-4']) }}>
    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg {{ $tone }}">
        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8"
             stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
            <path d="{{ $icon }}"></path>
        </svg>
    </span>
    <div class="min-w-0">
        <p class="truncate text-sm text-slate-500">{{ $label }}</p>
        <p class="text-2xl font-semibold text-dark">{{ $value }}</p>
        @if ($caption)
            <p class="truncate text-xs text-slate-400">{{ $caption }}</p>
        @endif
    </div>
</div>
