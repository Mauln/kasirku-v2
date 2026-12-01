@props([
    'label',
    'used' => 0,
    'limit' => 1,
])

@php
    $safeLimit = max(1, (int) $limit);
    $pct = min(100, (int) round(((int) $used / $safeLimit) * 100));
    $stateClass = $pct >= 100 ? 'quota-meter--danger' : ($pct >= 80 ? 'quota-meter--warning' : '');
@endphp

<div class="quota-meter {{ $stateClass }}">
    <div class="quota-meter__meta">
        <span>{{ $label }}</span>
        <span>{{ $used }}/{{ $limit }} ({{ $pct }}%)</span>
    </div>
    <div
        class="quota-meter__track"
        role="progressbar"
        aria-label="{{ $label }}"
        aria-valuemin="0"
        aria-valuemax="100"
        aria-valuenow="{{ $pct }}"
    >
        <div class="quota-meter__fill" style="width: {{ $pct }}%"></div>
    </div>
</div>
