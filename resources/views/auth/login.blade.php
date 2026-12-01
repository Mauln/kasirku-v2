@extends('layouts.auth')

@section('title', 'Masuk Dashboard — Kasirku')

@section('content')
    <div class="flex flex-col gap-4">
        <div>
            <h1>Masuk ke Dashboard</h1>
            <p class="text-sm text-muted mt-1">Gunakan email dan kata sandi akun usaha Anda.</p>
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

        <form method="POST" action="/login" class="flex flex-col gap-4">
            @csrf

            <div class="field {{ $errors->has('email') ? 'field--error' : '' }}">
                <label class="field__label" for="login-email">Email</label>
                <input
                    id="login-email"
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
                <label class="field__label" for="login-password">Kata Sandi</label>
                <input
                    id="login-password"
                    class="field__control"
                    type="password"
                    name="password"
                    required
                    autocomplete="current-password"
                >
            </div>

            <div class="flex items-center justify-between gap-2">
                <label class="field__check">
                    <input class="field__check-input" type="checkbox" name="remember" value="1">
                    <span>Ingat saya 30 hari</span>
                </label>
                <a class="text-sm" href="/forgot-password">Lupa kata sandi?</a>
            </div>

            <x-button type="submit" variant="primary" full>Masuk Dashboard</x-button>
        </form>

        <p class="text-sm text-muted text-center">
            Belum punya akun usaha? <a href="/register">Daftar Gratis 14 Hari</a>
        </p>
    </div>
@endsection
