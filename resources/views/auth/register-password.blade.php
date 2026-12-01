@extends('layouts.auth')

@section('title', 'Buat Kata Sandi — Kasirku')

@section('content')
    <div class="flex flex-col gap-4">
        <div class="auth-steps" aria-label="Tahap registrasi">
            <div class="auth-steps__item auth-steps__item--done">1. Info Usaha</div>
            <div class="auth-steps__item auth-steps__item--done">2. OTP WhatsApp</div>
            <div class="auth-steps__item auth-steps__item--active">3. Kata Sandi</div>
        </div>

        <div>
            <h1>Buat Kata Sandi Akun</h1>
            <p class="text-sm text-muted mt-1">Usaha: <strong>{{ $businessName }}</strong> ({{ $email }})</p>
        </div>

        @if ($errors->any())
            <div class="banner banner--expired" role="alert">
                <div class="banner__content">{{ $errors->first() }}</div>
            </div>
        @endif

        <form method="POST" action="/register/password" class="flex flex-col gap-3">
            @csrf

            <div class="field {{ $errors->has('password') ? 'field--error' : '' }}">
                <label class="field__label" for="reg-password">Kata Sandi <span class="field__required">*</span></label>
                <input
                    id="reg-password"
                    class="field__control"
                    type="password"
                    name="password"
                    minlength="8"
                    maxlength="20"
                    data-password-policy-input="true"
                    required
                    autocomplete="new-password"
                >
                <span class="field__hint" data-password-policy-status="true">
                    Wajib 8–20 karakter dengan minimal 1 huruf, 1 angka, dan 1 simbol.
                </span>
            </div>

            <div class="field">
                <label class="field__label" for="reg-password-confirm">Konfirmasi Kata Sandi <span class="field__required">*</span></label>
                <input
                    id="reg-password-confirm"
                    class="field__control"
                    type="password"
                    name="password_confirmation"
                    minlength="8"
                    maxlength="20"
                    required
                    autocomplete="new-password"
                >
            </div>

            <x-button type="submit" variant="primary" full>Aktifkan Akun &amp; Mulai Trial</x-button>
        </form>
    </div>
@endsection
