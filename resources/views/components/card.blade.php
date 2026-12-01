@props([
    'variant' => 'default',
    'title' => null,
    'subtitle' => null,
])

@php
    $variantClass = match ($variant) {
        'clickable' => 'card--clickable',
        'plan' => 'card--plan',
        'plan-active' => 'card--plan-active',
        'stat' => 'card--stat',
        'pos-product' => 'card--pos-product',
        'notification' => 'card--notification',
        'setup' => 'card--setup',
        default => '',
    };
@endphp

<section {{ $attributes->merge(['class' => trim("card {$variantClass}")]) }}>
    @if ($title || $subtitle)
        <header class="card__header">
            <div>
                @if ($title)
                    <h2 class="card__title">{{ $title }}</h2>
                @endif
                @if ($subtitle)
                    <p class="card__subtitle">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($badge)
                <div>{{ $badge }}</div>
            @endisset
        </header>
    @endif

    <div class="card__body">
        {{ $slot }}
    </div>

    @isset($footer)
        <footer class="card__footer">
            {{ $footer }}
        </footer>
    @endisset
</section>
