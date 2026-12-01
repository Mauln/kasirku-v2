@extends('layouts.auth')

@section('title', 'Daftar Usaha Baru — Kasirku')

@section('content')
    <div class="flex flex-col gap-4">
        <div class="auth-steps" aria-label="Tahap registrasi">
            <div class="auth-steps__item auth-steps__item--active">1. Info Usaha</div>
            <div class="auth-steps__item">2. OTP WhatsApp</div>
            <div class="auth-steps__item">3. Kata Sandi</div>
        </div>

        <div>
            <h1>Daftar Usaha Baru</h1>
            <p class="text-sm text-muted mt-1">Nikmati paket Trial 14 hari dengan 21 fitur lengkap.</p>
        </div>

        @if ($errors->any())
            <div class="banner banner--expired" role="alert">
                <div class="banner__content">{{ $errors->first() }}</div>
            </div>
        @endif

        <form method="POST" action="/register" class="flex flex-col gap-3">
            @csrf

            <div class="field {{ $errors->has('business_name') ? 'field--error' : '' }}">
                <label class="field__label" for="business_name">Nama Usaha <span class="field__required">*</span></label>
                <input
                    id="business_name"
                    class="field__control"
                    type="text"
                    name="business_name"
                    value="{{ old('business_name') }}"
                    placeholder="Contoh: Kopi Nusantara"
                    required
                >
            </div>

            <div class="field {{ $errors->has('owner_name') ? 'field--error' : '' }}">
                <label class="field__label" for="owner_name">Nama Pemilik <span class="field__required">*</span></label>
                <input
                    id="owner_name"
                    class="field__control"
                    type="text"
                    name="owner_name"
                    value="{{ old('owner_name') }}"
                    required
                >
            </div>

            <div class="field {{ $errors->has('email') ? 'field--error' : '' }}">
                <label class="field__label" for="reg-email">Email Pemilik <span class="field__required">*</span></label>
                <input
                    id="reg-email"
                    class="field__control"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                >
            </div>

            <div class="field {{ $errors->has('phone') ? 'field--error' : '' }}">
                <label class="field__label" for="reg-phone">Nomor WhatsApp <span class="field__required">*</span></label>
                <input
                    id="reg-phone"
                    class="field__control"
                    type="tel"
                    name="phone"
                    value="{{ old('phone') }}"
                    placeholder="081234567890"
                    required
                >
                <span class="field__hint">Kode OTP 6 digit berlaku 5 menit akan dikirim ke nomor ini.</span>
            </div>

            <label class="field__check">
                <input class="field__check-input" type="checkbox" name="consent" value="1" required>
                <span>Saya menyetujui Kebijakan Privasi &amp; pemrosesan data usaha (UU PDP).</span>
            </label>

            <x-button type="submit" variant="primary" full>Kirim Kode OTP</x-button>
        </form>

        <p class="text-sm text-muted text-center">
            Sudah punya akun? <a href="/login">Masuk</a>
        </p>
    </div>
@endsection
