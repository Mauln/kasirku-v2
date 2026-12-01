@props([
    'featureName',
    'requiredPlan' => 'Starter',
    'upgradeHref' => '/app/subscription',
])

<div class="card state-locked" aria-disabled="true">
    <div class="state-locked__overlay">
        <span class="state-locked__icon" aria-hidden="true">&#128274;</span>
        <strong>{{ $featureName }}</strong>
        <p class="text-sm text-muted">Tersedia di paket {{ $requiredPlan }}.</p>
        <x-button variant="upgrade" size="sm" :href="$upgradeHref">
            Lihat Paket
        </x-button>
    </div>

    <div aria-hidden="true">
        {{ $slot }}
    </div>
</div>
