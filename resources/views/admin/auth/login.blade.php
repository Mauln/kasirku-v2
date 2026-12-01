@extends('layouts.auth')

@section('title', 'Masuk Backoffice Internal — Kasirku')

@section('content')
    <div class="flex flex-col gap-4">
        <div>
            <div class="flex items-center justify-between gap-2">
                <h1>Backoffice Internal</h1>
                <x-badge variant="warning">MFA WAJIB</x-badge>
            </div>
            <p class="text-sm text-muted mt-1">
                Akses terbatas untuk tim operasional internal Kasirku. Hanya 1 sesi aktif diperbolehkan per akun.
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

        <form method="POST" action="/admin/login" class="flex flex-col gap-4">
            @csrf

            <div class="field {{ $errors->has('email') ? 'field--error' : '' }}">
                <label class="field__label" for="admin-login-email">Email Internal</label>
                <input
                    id="admin-login-email"
                    class="field__control"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    autocomplete="email"
                    autofocus
                >
            </div>

            <div class="field {{ $errors->has('password') ? 'field--error' : '' }}">
                <label class="field__label" for="admin-login-password">Kata Sandi</label>
                <input
                    id="admin-login-password"
                    class="field__control"
                    type="password"
                    name="password"
                    required
                    autocomplete="current-password"
                >
            </div>

            <x-button type="submit" variant="primary" full>Lanjut Verifikasi MFA</x-button>
        </form>
    </div>
@endsection

@section('footer', 'Kasirku Backoffice Security — Single Active Session + TOTP')
