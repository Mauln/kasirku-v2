@props([
    'title' => 'Belum ada data',
    'message' => 'Data akan muncul setelah Anda menambahkannya.',
    'actionLabel' => null,
    'actionHref' => null,
])

<div class="state-empty" role="region" aria-label="{{ $title }}">
    <span class="state-empty__icon" aria-hidden="true">&#128230;</span>
    <h3>{{ $title }}</h3>
    <p class="text-sm text-muted">{{ $message }}</p>
    @if ($actionLabel && $actionHref)
        <x-button variant="primary" :href="$actionHref">{{ $actionLabel }}</x-button>
    @endif
</div>
