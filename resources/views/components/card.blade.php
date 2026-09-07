@props(['title' => null, 'subtitle' => null, 'glow' => false])

<div {{ $attributes->merge(['class' => 'card'.($glow ? ' card-glow' : '')]) }}>
    @if ($title || isset($actions))
        <div class="flex items-center justify-between gap-3 border-b border-edge px-5 py-4">
            <div class="min-w-0">
                @if ($title)
                    <h2 class="text-sm font-semibold text-bright">{{ $title }}</h2>
                @endif
                @if ($subtitle)
                    <p class="mt-0.5 text-xs text-dim">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex shrink-0 items-center gap-2">{{ $actions }}</div>
            @endisset
        </div>
    @endif

    <div class="card-body">
        {{ $slot }}
    </div>
</div>
