@extends('layouts.auth')

@section('title', 'Lupa Kata Sandi — Kasirku')

@section('content')
    <div class="flex flex-col gap-4">
        <div>
            <h1>Lupa Kata Sandi</h1>
            <p class="text-sm text-muted mt-1">
                Masukkan email terdaftar untuk menerima tautan reset (berlaku 30 menit, 1 kali pakai).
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

        <form method="POST" action="/forgot-password" class="flex flex-col gap-4">
            @csrf

            <div class="field">
                <label class="field__label" for="forgot-email">Email</label>
                <input
                    id="forgot-email"
                    class="field__control"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                >
            </div>

            <x-button type="submit" variant="primary" full>Kirim Tautan Reset</x-button>
        </form>

        <p class="text-sm text-muted text-center">
            <a href="/login">Kembali ke halaman masuk</a>
        </p>
    </div>
@endsection
