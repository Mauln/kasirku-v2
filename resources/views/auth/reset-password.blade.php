@extends('layouts.auth')

@section('title', 'Atur Ulang Kata Sandi — Kasirku')

@section('content')
    <div class="flex flex-col gap-4">
        <div>
            <h1>Atur Ulang Kata Sandi</h1>
            <p class="text-sm text-muted mt-1">Setelah direset, seluruh sesi aktif Anda sebelumnya akan dicabut.</p>
        </div>

        @if ($errors->any())
            <div class="banner banner--expired" role="alert">
                <div class="banner__content">{{ $errors->first() }}</div>
            </div>
        @endif

        <form method="POST" action="/reset-password" class="flex flex-col gap-3">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="field {{ $errors->has('password') ? 'field--error' : '' }}">
                <label class="field__label" for="reset-password">Kata Sandi Baru</label>
                <input
                    id="reset-password"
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
                <label class="field__label" for="reset-password-confirm">Konfirmasi Kata Sandi Baru</label>
                <input
                    id="reset-password-confirm"
                    class="field__control"
                    type="password"
                    name="password_confirmation"
                    minlength="8"
                    maxlength="20"
                    required
                    autocomplete="new-password"
                >
            </div>

            <x-button type="submit" variant="primary" full>Simpan Kata Sandi Baru</x-button>
        </form>
    </div>
@endsection
