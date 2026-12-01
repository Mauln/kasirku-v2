@props([
    'count' => 0,
    'modalId' => 'hold-orders-modal',
])

<button
    type="button"
    class="hold-badge"
    role="status"
    aria-label="{{ $count }} order hold aktif"
    data-modal-open="{{ $modalId }}"
>
    <span>&#9208; Hold: {{ $count }}</span>
</button>
