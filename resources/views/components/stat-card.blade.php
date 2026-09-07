@props([
    'label',
    'value' => '0',
    'caption' => null,
    'color' => 'primary', // primary | secondary | success | danger | warning | neutral
    'icon' => 'M12 21a9 9 0 110-18 9 9 0 010 18z',
])

@php
    $tone = [
        'primary' => 'bg-primary/10 text-primary',
        'secondary' => 'bg-primary/10 text-primary',
        'success' => 'bg-success/10 text-success',
        'danger' => 'bg-danger/10 text-danger',
        'warning' => 'bg-warning/15 text-warning',
        'neutral' => 'bg-hover text-bright',
    ][$color] ?? 'bg-primary/10 text-primary';
@endphp

<div {{ $attributes->merge(['class' => 'card card-glow p-5']) }}>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="truncate text-xs font-medium uppercase tracking-wide text-dim">{{ $label }}</p>
            <p class="num mt-2 text-2xl font-semibold leading-none text-bright">{{ $value }}</p>
            @if ($caption)
                <p class="mt-2 truncate text-xs text-dim">{{ $caption }}</p>
            @endif
        </div>
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg {{ $tone }}" aria-hidden="true">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75"
                 stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <path d="{{ $icon }}"></path>
            </svg>
        </span>
    </div>
</div>
