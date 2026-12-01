@extends('layouts.auth')

@section('title', 'Verifikasi MFA — Backoffice Kasirku')

@section('content')
    <div class="flex flex-col gap-4">
        <div>
            <div class="flex items-center justify-between gap-2">
                <h1>Verifikasi MFA</h1>
                <x-badge variant="info">{{ strtoupper((string) $admin->role) }}</x-badge>
            </div>
            <p class="text-sm text-muted mt-1">
                Masukkan kode TOTP 6 digit dari aplikasi autentikator atau salah satu recovery code sekali pakai untuk akun <strong>{{ $admin->email }}</strong>.
            </p>
        </div>

        <div class="banner banner--trial" role="status">
            <div class="banner__content">
                Batas percobaan sesi ini: {{ max(0, $maxAttempts - $attemptsUsed) }} dari {{ $maxAttempts }} percobaan tersisa. Gagal {{ $maxAttempts }}x mencabut sesi otomatis.
            </div>
        </div>

        @if ($errors->any())
            <div class="banner banner--expired" role="alert">
                <div class="banner__content">{{ $errors->first() }}</div>
            </div>
        @endif

        <form method="POST" action="/admin/mfa/verify" class="flex flex-col gap-4">
            @csrf

            <div class="field {{ $errors->has('code') ? 'field--error' : '' }}">
                <label class="field__label" for="mfa-verify-code">Kode TOTP atau Recovery Code</label>
                <input
                    id="mfa-verify-code"
                    class="field__control"
                    type="text"
                    name="code"
                    placeholder="123456 atau XXXX-XXXX"
                    required
                    autofocus
                >
            </div>

            <x-button type="submit" variant="primary" full>Verifikasi &amp; Masuk</x-button>
        </form>

        <form method="POST" action="/admin/logout">
            @csrf
            <x-button type="submit" variant="ghost" full>Keluar dari Sesi</x-button>
        </form>
    </div>
@endsection
