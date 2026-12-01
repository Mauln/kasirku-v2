@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
    'loading' => false,
    'disabled' => false,
    'full' => false,
])

@php
    $classes = collect([
        'btn',
        "btn--{$variant}",
        $size === 'sm' ? 'btn--sm' : null,
        $full ? 'btn--full' : null,
        $loading ? 'btn--loading' : null,
    ])->filter()->implode(' ');
@endphp

@if ($href)
    <a
        href="{{ $href }}"
        {{ $attributes->merge(['class' => $classes]) }}
        @if ($disabled) aria-disabled="true" @endif
    >
        {{ $slot }}
    </a>
@else
    <button
        type="{{ $type }}"
        {{ $attributes->merge(['class' => $classes]) }}
        @disabled($disabled || $loading)
    >
        {{ $slot }}
    </button>
@endif
