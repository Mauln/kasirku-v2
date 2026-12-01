@extends('layouts.auth')

@section('title', 'Onboarding 4/4: Konfirmasi Akhir — Kasirku')

@section('content')
    <div class="wizard-steps" aria-label="Progres onboarding 4 langkah">
        <div class="wizard-steps__item wizard-steps__item--done">1. Usaha</div>
        <div class="wizard-steps__item wizard-steps__item--done">2. Alamat &amp; Outlet</div>
        <div class="wizard-steps__item wizard-steps__item--done">3. Survei</div>
        <div class="wizard-steps__item wizard-steps__item--active">4. Konfirmasi</div>
    </div>

    <h1 class="text-xl font-bold">Konfirmasi &amp; Mulai Pakai Kasirku</h1>
    <p class="text-sm text-muted mt-1">
        Langkah 4 dari 4 — Periksa ringkasan profil usaha dan outlet utama sebelum masuk ke workspace merchant.
    </p>

    @if ($errors->any())
        <div class="banner banner--expired mt-3" role="alert">
            <div class="banner__content">{{ $errors->first() }}</div>
        </div>
    @endif

    <div class="wizard-summary mt-4">
        <div class="wizard-summary__row">
            <span class="wizard-summary__label">Nama Usaha</span>
            <span class="wizard-summary__value">{{ $tenant?->name ?? '-' }}</span>
        </div>
        <div class="wizard-summary__row">
            <span class="wizard-summary__label">Kategori &amp; Industri</span>
            <span class="wizard-summary__value">{{ $tenant?->business_type ?? '-' }} · {{ $tenant?->industry ?? '-' }}</span>
        </div>
        <div class="wizard-summary__row">
            <span class="wizard-summary__label">Lokasi Usaha</span>
            <span class="wizard-summary__value">{{ $tenant?->district }}, {{ $tenant?->city }}, {{ $tenant?->province }}</span>
        </div>
        <div class="wizard-summary__row">
            <span class="wizard-summary__label">Outlet Utama</span>
            <span class="wizard-summary__value">
                {{ $firstOutlet ? "{$firstOutlet->name} ({$firstOutlet->code}) · {$firstOutlet->timezone}" : 'Belum tersedia' }}
            </span>
        </div>
    </div>

    <form method="POST" action="/app/onboarding/step-4" class="flex flex-col gap-3 mt-4">
        @csrf

        <label class="flex items-start gap-2 text-sm">
            <input type="checkbox" name="confirm_ready" value="1" required>
            <span>Saya menyatakan data usaha dan outlet utama di atas sudah benar dan siap beroperasi.</span>
        </label>

        <div class="wizard-actions">
            <x-button href="/app/onboarding/step-3" variant="secondary">Kembali</x-button>
            <x-button type="submit">Selesaikan Onboarding &amp; Masuk Dashboard</x-button>
        </div>
    </form>
@endsection
