@props([
    'steps' => [],
    'dismissAction' => '/app/setup/dismiss',
])

@php
    $totalSteps = max(1, count($steps));
    $completedSteps = collect($steps)->where('done', true)->count();
    $pct = (int) round(($completedSteps / $totalSteps) * 100);
@endphp

<section class="card card--setup" aria-label="Setup Awal Owner">
    <div class="card__header">
        <div>
            <h2 class="card__title">Selamat datang di Kasirku!</h2>
            <p class="card__subtitle">
                Selesaikan setup toko Anda untuk mulai berjualan ({{ $completedSteps }}/{{ count($steps) }} selesai).
            </p>
        </div>
        <span class="badge badge--info">{{ $pct }}%</span>
    </div>

    <div
        class="quota-meter__track"
        role="progressbar"
        aria-label="Progres Setup Awal Owner"
        aria-valuemin="0"
        aria-valuemax="100"
        aria-valuenow="{{ $pct }}"
    >
        <div class="quota-meter__fill" style="width: {{ $pct }}%"></div>
    </div>

    <ul class="setup-checklist__list" role="list">
        @foreach ($steps as $step)
            <li class="setup-checklist__item {{ !empty($step['done']) ? 'setup-checklist__item--done' : '' }}">
                <div>
                    <strong>{{ $step['title'] }}</strong>
                    <p class="text-xs text-muted">{{ $step['description'] ?? '' }}</p>
                </div>
                @if (!empty($step['done']))
                    <span class="badge badge--active">Selesai</span>
                @else
                    <div class="setup-checklist__actions">
                        <x-button variant="secondary" size="sm" :href="$step['href'] ?? '#'">
                            {{ $step['cta'] ?? 'Mulai' }}
                        </x-button>
                        @if (!empty($step['key']))
                            <form method="post" action="/app/setup/steps/{{ $step['key'] }}/complete">
                                @csrf
                                <x-button type="submit" variant="ghost" size="sm">
                                    {{ !empty($step['skippable']) ? 'Lewati' : 'Tandai Selesai' }}
                                </x-button>
                            </form>
                        @endif
                    </div>
                @endif
            </li>
        @endforeach
    </ul>

    <div class="flex justify-between items-center">
        <span class="text-xs text-muted">Checklist ini tidak memblokir penggunaan POS.</span>
        <form method="post" action="{{ $dismissAction }}">
            @csrf
            <x-button type="submit" variant="ghost" size="sm">Lewati, saya tahu caranya</x-button>
        </form>
    </div>
</section>
