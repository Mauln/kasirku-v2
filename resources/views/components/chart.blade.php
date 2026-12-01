@props([
    'id',
    'title',
    'ariaLabel',
    'type' => 'line',
])

<section class="card" aria-label="{{ $title }}">
    <header class="card__header">
        <h3 class="card__title">{{ $title }}</h3>
        @isset($actions)
            <div>{{ $actions }}</div>
        @endisset
    </header>

    <div class="chart-panel">
        <canvas
            id="{{ $id }}"
            class="chart-panel__canvas"
            role="img"
            aria-label="{{ $ariaLabel }}"
            data-chart-type="{{ $type }}"
        ></canvas>
    </div>
</section>
