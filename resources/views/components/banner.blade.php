@props([
    'variant' => 'trial',
    'message',
    'primaryLabel' => null,
    'primaryHref' => null,
    'assertive' => false,
])

<div
    class="banner banner--{{ $variant }}"
    role="{{ in_array($variant, ['expired', 'trial'], true) ? 'alert' : 'status' }}"
    aria-live="{{ $assertive ? 'assertive' : 'polite' }}"
>
    <div class="banner__content">
        <span>{{ $message }}</span>
    </div>

    @if ($primaryLabel && $primaryHref)
        <div class="banner__actions">
            <x-button variant="secondary" size="sm" :href="$primaryHref">
                {{ $primaryLabel }}
            </x-button>
        </div>
    @endif
</div>
