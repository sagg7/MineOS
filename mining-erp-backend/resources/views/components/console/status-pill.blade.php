@props([
    'tone' => 'success',
    'icon' => null,
    'label',
])

@php
    $toneClass = match ($tone) {
        'warning', 'watch' => 'forge-accent-warning',
        'danger', 'critical' => 'forge-accent-danger',
        default => 'forge-accent-success',
    };
@endphp

<span {{ $attributes->merge(['class' => "forge-pill {$toneClass}"]) }}>
    @if ($icon)
        <span class="material-symbols-outlined text-[1rem]">{{ $icon }}</span>
    @endif
    <span>{{ $label }}</span>
</span>
