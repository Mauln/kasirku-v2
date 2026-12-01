@props([
    'name' => 'pin',
    'length' => 6,
    'cashierName' => 'Kasir',
    'remainingAttempts' => null,
])

<div
    class="pin-pad"
    role="group"
    aria-label="PIN input untuk {{ $cashierName }}"
    data-pin-pad="true"
    data-pin-length="{{ $length }}"
>
    <input type="hidden" name="{{ $name }}" value="">

    <div class="pin-pad__dots" aria-live="polite" aria-label="Status digit PIN">
        @for ($i = 0; $i < (int) $length; $i++)
            <span class="pin-pad__dot" data-pin-dot="true"></span>
        @endfor
    </div>

    <div class="pin-pad__grid">
        @foreach ([1, 2, 3, 4, 5, 6, 7, 8, 9] as $digit)
            <button
                type="button"
                class="pin-pad__key"
                data-pin-key="{{ $digit }}"
                aria-label="Angka {{ $digit }}"
            >
                {{ $digit }}
            </button>
        @endforeach

        <button
            type="button"
            class="pin-pad__key"
            data-pin-key="backspace"
            aria-label="Hapus digit terakhir"
        >
            &larr;
        </button>
        <button type="button" class="pin-pad__key" data-pin-key="0" aria-label="Angka 0">0</button>
        <button
            type="button"
            class="pin-pad__key"
            data-pin-key="clear"
            aria-label="Bersihkan PIN"
        >
            C
        </button>
    </div>

    @if ($remainingAttempts !== null)
        <p class="text-xs text-muted" role="status">
            Sisa percobaan: {{ $remainingAttempts }} sebelum lockout
        </p>
    @endif
</div>
