@extends('layouts.auth')

@section('title', 'Onboarding 2/4: Alamat & Outlet Pertama — Kasirku')

@section('content')
    <div class="wizard-steps" aria-label="Progres onboarding 4 langkah">
        <div class="wizard-steps__item wizard-steps__item--done">1. Usaha</div>
        <div class="wizard-steps__item wizard-steps__item--active">2. Alamat &amp; Outlet</div>
        <div class="wizard-steps__item">3. Survei</div>
        <div class="wizard-steps__item">4. Konfirmasi</div>
    </div>

    <h1 class="text-xl font-bold">Alamat &amp; Outlet Pertama</h1>
    <p class="text-sm text-muted mt-1">
        Langkah 2 dari 4 — Lokasi ini otomatis membuat outlet utama (<code>OUT-01</code>) beserta zona waktu lokalnya.
    </p>

    @if (session('status'))
        <div class="banner banner--info mt-3" role="status">
            <div class="banner__content">{{ session('status') }}</div>
        </div>
    @endif

    @if ($errors->any())
        <div class="banner banner--expired mt-3" role="alert">
            <div class="banner__content">{{ $errors->first() }}</div>
        </div>
    @endif

    <form
        method="POST"
        action="/app/onboarding/step-2"
        class="flex flex-col gap-3 mt-4"
        data-region-tree='@json($regionTree)'
    >
        @csrf

        <x-input
            name="address"
            type="textarea"
            label="Alamat Lengkap Outlet"
            placeholder="Jl. Kemang Raya No. 18"
            required
            :value="old('address', $tenant?->address ?? '')"
            :error="$errors->first('address')"
        />

        <x-input
            name="province"
            type="select"
            label="Provinsi"
            required
            data-region-province
            :error="$errors->first('province')"
        >
            <option value="">Pilih Provinsi...</option>
            @foreach ($provinces as $prov)
                <option value="{{ $prov }}" @selected(old('province', $tenant?->province) === $prov)>
                    {{ $prov }}
                </option>
            @endforeach
        </x-input>

        <x-input
            name="city"
            type="select"
            label="Kota / Kabupaten"
            required
            data-region-city
            data-selected-city="{{ old('city', $tenant?->city ?? '') }}"
            :error="$errors->first('city')"
        >
            <option value="">Pilih Kota / Kabupaten...</option>
            @foreach ($cities as $cityName)
                <option value="{{ $cityName }}" @selected(old('city', $tenant?->city) === $cityName)>
                    {{ $cityName }}
                </option>
            @endforeach
        </x-input>

        <x-input
            name="district"
            type="select"
            label="Kecamatan"
            required
            data-region-district
            data-selected-district="{{ old('district', $tenant?->district ?? '') }}"
            :error="$errors->first('district')"
        >
            <option value="">Pilih Kecamatan...</option>
            @foreach ($districts as $districtName)
                <option value="{{ $districtName }}" @selected(old('district', $tenant?->district) === $districtName)>
                    {{ $districtName }}
                </option>
            @endforeach
        </x-input>

        <x-input
            name="postal_code"
            label="Kode Pos (Opsional)"
            placeholder="12730"
            maxlength="5"
            :value="old('postal_code', $tenant?->postal_code ?? '')"
            :error="$errors->first('postal_code')"
        />

        <div class="wizard-actions">
            <x-button href="/app/onboarding/step-1" variant="secondary">Kembali</x-button>
            <x-button type="submit">Buat Outlet Pertama &amp; Lanjut</x-button>
        </div>
    </form>
@endsection
