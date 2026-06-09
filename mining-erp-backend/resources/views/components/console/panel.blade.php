@props([
    'title',
    'subtitle' => null,
])

<section {{ $attributes->merge(['class' => 'forge-panel']) }}>
    <div class="forge-panel__header">
        <div>
            <h2 class="forge-panel__title">{{ $title }}</h2>
            @if ($subtitle)
                <p class="forge-panel__subtitle">{{ $subtitle }}</p>
            @endif
        </div>

        @isset($actions)
            <div>{{ $actions }}</div>
        @endisset
    </div>

    <div class="forge-panel__body">
        {{ $slot }}
    </div>
</section>
