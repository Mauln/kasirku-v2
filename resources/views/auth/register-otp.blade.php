@extends('layouts.auth')

@section('title', 'Verifikasi OTP WhatsApp — Kasirku')

@section('content')
    <div class="flex flex-col gap-4">
        <div class="auth-steps" aria-label="Tahap registrasi">
            <div class="auth-steps__item auth-steps__item--done">1. Info Usaha</div>
            <div class="auth-steps__item auth-steps__item--active">2. OTP WhatsApp</div>
            <div class="auth-steps__item">3. Kata Sandi</div>
        </div>

        <div>
            <h1>Masukkan Kode OTP</h1>
            <p class="text-sm text-muted mt-1">
                Kode 6 digit dikirim ke <strong>{{ $phone }}</strong> (berlaku 5 menit, maksimal 5 percobaan).
            </p>
        </div>

        @if (session('status'))
            <div class="banner banner--info" role="status">
                <div class="banner__content">{{ session('status') }}</div>
            </div>
        @endif

        @if ($errors->any())
            <div class="banner banner--expired" role="alert">
                <div class="banner__content">{{ $errors->first() }}</div>
            </div>
        @endif

        <form method="POST" action="/register/otp" class="flex flex-col gap-4">
            @csrf

            <div class="field {{ $errors->has('otp_code') ? 'field--error' : '' }}">
                <label class="field__label" for="otp_code">Kode OTP 6 Digit</label>
                <input
                    id="otp_code"
                    class="field__control text-mono"
                    type="text"
                    name="otp_code"
                    inputmode="numeric"
                    maxlength="6"
                    pattern="[0-9]{6}"
                    placeholder="123456"
                    required
                    autofocus
                >
            </div>

            <x-button type="submit" variant="primary" full>Verifikasi OTP</x-button>
        </form>

        <form method="POST" action="/register/otp/resend">
            @csrf
            <x-button type="submit" variant="secondary" full>Kirim Ulang Kode OTP</x-button>
        </form>
    </div>
@endsection
