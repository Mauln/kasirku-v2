@props([
    'outstandingFormatted' => 'Rp 0',
    'overdue' => false,
])

<span
    class="badge {{ $overdue ? 'badge--danger' : 'badge--kasbon' }}"
    role="status"
    aria-label="Kasbon tertunggak: {{ $outstandingFormatted }}"
>
    Kasbon: {{ $outstandingFormatted }}
</span>
