@extends('layouts.auth')

@section('title', 'Onboarding 1/4: Profil Usaha — Kasirku')

@section('content')
    <div class="wizard-steps" aria-label="Progres onboarding 4 langkah">
        <div class="wizard-steps__item wizard-steps__item--active">1. Usaha</div>
        <div class="wizard-steps__item">2. Alamat &amp; Outlet</div>
        <div class="wizard-steps__item">3. Survei</div>
        <div class="wizard-steps__item">4. Konfirmasi</div>
    </div>

    <h1 class="text-xl font-bold">Profil Usaha Anda</h1>
    <p class="text-sm text-muted mt-1">
        Langkah 1 dari 4 — Ceritakan jenis usaha agar pengaturan awal Kasirku sesuai kebutuhan operasional Anda.
    </p>

    @if ($errors->any())
        <div class="banner banner--expired mt-3" role="alert">
            <div class="banner__content">{{ $errors->first() }}</div>
        </div>
    @endif

    <form method="POST" action="/app/onboarding/step-1" class="flex flex-col gap-3 mt-4">
        @csrf

        <x-input
            name="business_type"
            type="select"
            label="Kategori Usaha"
            required
            :error="$errors->first('business_type')"
        >
            <option value="">Pilih kategori usaha...</option>
            @foreach ($businessTypes as $type)
                <option value="{{ $type }}" @selected(old('business_type', $tenant?->business_type) === $type)>
                    {{ $type }}
                </option>
            @endforeach
        </x-input>

        <x-input
            name="industry"
            type="select"
            label="Bidang Industri"
            required
            :error="$errors->first('industry')"
        >
            <option value="">Pilih bidang industri...</option>
            @foreach ($industries as $industry)
                <option value="{{ $industry }}" @selected(old('industry', $tenant?->industry) === $industry)>
                    {{ $industry }}
                </option>
            @endforeach
        </x-input>

        <x-input
            name="instagram"
            label="Instagram (Opsional)"
            placeholder="@kopinusantara.id"
            :value="old('instagram', $tenant?->social_media['instagram'] ?? '')"
            :error="$errors->first('instagram')"
        />

        <x-input
            name="tiktok"
            label="TikTok (Opsional)"
            placeholder="@kopinusantara"
            :value="old('tiktok', $tenant?->social_media['tiktok'] ?? '')"
            :error="$errors->first('tiktok')"
        />

        <x-input
            name="website"
            label="Website (Opsional)"
            placeholder="https://kopinusantara.id"
            :value="old('website', $tenant?->social_media['website'] ?? '')"
            :error="$errors->first('website')"
        />

        <div class="wizard-actions">
            <span class="text-xs text-muted">Tenant: <strong>{{ $tenant?->name }}</strong></span>
            <x-button type="submit">Lanjut ke Alamat &amp; Outlet</x-button>
        </div>
    </form>
@endsection
