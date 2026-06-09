@props([
    'title',
    'value',
    'suffix' => null,
    'meta' => null,
    'tone' => 'success',
    'icon' => null,
])

@php
    $toneClass = match ($tone) {
        'warning', 'watch' => 'forge-accent-warning',
        'danger', 'critical' => 'forge-accent-danger',
        default => 'forge-accent-success',
    };
@endphp

<article {{ $attributes->merge(['class' => "forge-stat {$toneClass}"]) }}>
    <div class="forge-stat__top">
        <div class="forge-stat__label">{{ $title }}</div>
        @if ($icon)
            <span class="material-symbols-outlined text-[1.35rem] opacity-70">{{ $icon }}</span>
        @endif
    </div>

    <div class="forge-stat__value">
        <span>{{ $value }}</span>
        @if ($suffix)
            <span class="forge-stat__suffix">{{ $suffix }}</span>
        @endif
    </div>

    @if ($meta)
        <p class="forge-stat__meta forge-mono">{{ $meta }}</p>
    @endif
</article>
