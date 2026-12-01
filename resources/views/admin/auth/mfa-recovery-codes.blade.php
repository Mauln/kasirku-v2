@extends('layouts.auth')

@section('title', 'Simpan Recovery Codes — Backoffice Kasirku')

@section('content')
    <div class="flex flex-col gap-4">
        <div class="auth-steps" aria-label="Tahap aktivasi MFA">
            <div class="auth-steps__item auth-steps__item--done">1. Secret TOTP</div>
            <div class="auth-steps__item auth-steps__item--done">2. Verifikasi 6 Digit</div>
            <div class="auth-steps__item auth-steps__item--active">3. Recovery Codes</div>
        </div>

        <div>
            <h1>Simpan 10 Recovery Codes</h1>
            <p class="text-sm text-muted mt-1">
                Kode di bawah hanya ditampilkan satu kali dan tersimpan terenkripsi di server. Setiap kode hanya dapat dipakai satu kali jika perangkat TOTP Anda tidak tersedia.
            </p>
        </div>

        @if ($errors->any())
            <div class="banner banner--expired" role="alert">
                <div class="banner__content">{{ $errors->first() }}</div>
            </div>
        @endif

        <div class="mfa-recovery-grid" aria-label="Daftar 10 recovery codes">
            @foreach ($recoveryCodes as $code)
                <code class="mfa-recovery-grid__item" data-recovery-code>{{ $code }}</code>
            @endforeach
        </div>

        <x-button type="button" variant="secondary" full data-download-recovery>
            Unduh Recovery Codes (.txt)
        </x-button>

        <form method="POST" action="/admin/mfa/recovery-ack" class="flex flex-col gap-4">
            @csrf

            <label class="field__check">
                <input class="field__check-input" type="checkbox" name="saved_confirmation" value="1" required>
                <span>Saya sudah menyimpan ke-10 recovery codes ini di tempat yang aman.</span>
            </label>

            <x-button type="submit" variant="primary" full>Masuk ke Backoffice Dashboard</x-button>
        </form>
    </div>
@endsection
