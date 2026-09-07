@props([
    'size' => 'md',   // sm | md | lg
    'label' => null,  // teks di samping spinner; bila kosong tetap ada teks tersembunyi untuk screen reader
])

@php
    $dimensi = ['sm' => 'h-4 w-4', 'md' => 'h-6 w-6', 'lg' => 'h-8 w-8'][$size] ?? 'h-6 w-6';
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2 text-dim']) }} role="status" aria-live="polite">
    <svg class="{{ $dimensi }} shrink-0 animate-spin text-primary motion-reduce:animate-none" viewBox="0 0 24 24" fill="none" aria-hidden="true">
        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"/>
        <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"/>
    </svg>
    @if ($label)
        <span>{{ $label }}</span>
    @else
        <span class="sr-only">Memuat…</span>
    @endif
</span>
