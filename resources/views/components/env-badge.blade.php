@php
    $targetAudience = $audience ?? 'merchant';
    $env = strtolower((string) config('app.env', 'local'));
    $isProduction = $env === 'production';
    $showBadge = ! ($isProduction && $targetAudience !== 'admin');

    $label = match ($env) {
        'production' => 'PRODUCTION',
        'production-test', 'prod-test' => 'PRODUCTION-TEST',
        'staging' => 'STAGING',
        default => 'DEV',
    };

    $modifier = match ($env) {
        'production' => 'production',
        'production-test', 'prod-test' => 'prod-test',
        'staging' => 'staging',
        default => 'dev',
    };
@endphp

@if ($showBadge)
    <span
        class="env-badge env-badge--{{ $modifier }}"
        role="status"
        aria-label="Environment aplikasi: {{ $label }}"
        title="{{ $label }} · {{ config('app.url') }} · v{{ config('app.version', '2.0.0-alpha.1') }}"
    >
        {{ $label }}
    </span>
@endif
