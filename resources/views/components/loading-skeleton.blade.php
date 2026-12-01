@props([
    'lines' => 3,
    'card' => false,
])

<div class="card" aria-busy="true" aria-label="Memuat konten">
    @if ($card)
        <div class="state-skeleton state-skeleton--card mb-4"></div>
    @endif

    @for ($i = 0; $i < (int) $lines; $i++)
        <div class="state-skeleton state-skeleton--line"></div>
    @endfor
</div>
