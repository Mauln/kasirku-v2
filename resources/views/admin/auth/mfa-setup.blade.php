@extends('layouts.auth')

@section('title', 'Aktivasi MFA TOTP — Backoffice Kasirku')

@section('content')
    <div class="flex flex-col gap-4">
        <div class="auth-steps" aria-label="Tahap aktivasi MFA">
            <div class="auth-steps__item auth-steps__item--active">1. Secret TOTP</div>
            <div class="auth-steps__item">2. Verifikasi 6 Digit</div>
            <div class="auth-steps__item">3. Recovery Codes</div>
        </div>

        <div>
            <h1>Aktivasi Autentikasi 2 Faktor</h1>
            <p class="text-sm text-muted mt-1">
                Daftarkan akun <strong>{{ $admin->email }}</strong> ke aplikasi autentikator (Google Authenticator / 1Password / Bitwarden) sebelum mengakses Backoffice.
            </p>
        </div>

        @if ($errors->any())
            <div class="banner banner--expired" role="alert">
                <div class="banner__content">{{ $errors->first() }}</div>
            </div>
        @endif

        <div class="flex flex-col gap-2">
            <span class="field__label">Secret Key Base32</span>
            <div class="mfa-secret-box">
                <code id="mfa-secret-value" class="mfa-secret-box__code">{{ $secret }}</code>
                <x-button type="button" variant="secondary" size="sm" data-copy-target="#mfa-secret-value">
                    Salin Secret
                </x-button>
            </div>
        </div>

        <div class="flex flex-col gap-2">
            <span class="field__label">Provisioning URI (otpauth://)</span>
            <div class="mfa-secret-box">
                <code id="mfa-uri-value" class="text-xs text-muted">{{ $provisioningUri }}</code>
                <x-button type="button" variant="secondary" size="sm" data-copy-target="#mfa-uri-value">
                    Salin URI
                </x-button>
            </div>
        </div>

        <form method="POST" action="/admin/mfa/setup" class="flex flex-col gap-4">
            @csrf

            <div class="field {{ $errors->has('totp_code') ? 'field--error' : '' }}">
                <label class="field__label" for="mfa-setup-code">Kode TOTP 6 Digit dari Autentikator</label>
                <input
                    id="mfa-setup-code"
                    class="field__control"
                    type="text"
                    name="totp_code"
                    inputmode="numeric"
                    pattern="[0-9]{6}"
                    maxlength="6"
                    placeholder="000000"
                    required
                    autofocus
                >
            </div>

            <x-button type="submit" variant="primary" full>Aktifkan MFA &amp; Buat Recovery Codes</x-button>
        </form>

        <form method="POST" action="/admin/logout">
            @csrf
            <x-button type="submit" variant="ghost" full>Keluar</x-button>
        </form>
    </div>
@endsection

@section('footer', 'RFC 6238 TOTP — SHA1 30 Detik 6 Digit')
