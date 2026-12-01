@props([
    'merchantName' => 'Kasirku Merchant',
    'amountFormatted' => 'Rp 0',
    'qrImageUrl' => null,
])

<div class="qris-box">
    <h3>QRIS &mdash; {{ $merchantName }}</h3>

    <div class="qris-box__frame">
        @if ($qrImageUrl)
            <img
                src="{{ $qrImageUrl }}"
                alt="QR code QRIS"
                aria-label="QR code QRIS"
                width="200"
                height="200"
            >
        @else
            <span class="text-sm text-muted" aria-label="QR code QRIS belum diunggah">
                QRIS Statis Belum Diunggah
            </span>
        @endif
    </div>

    <p class="card__stat-value">{{ $amountFormatted }}</p>
    <p class="text-sm text-muted">
        Pelanggan scan QR dari aplikasi e-wallet atau mobile banking. Konfirmasi manual setelah dana masuk.
    </p>

    {{ $slot }}
</div>
