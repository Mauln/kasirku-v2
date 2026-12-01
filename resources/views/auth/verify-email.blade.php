@extends('layouts.auth')

@section('title', 'Verifikasi Email — Kasirku')

@section('content')
    <div class="flex flex-col gap-4">
        <div>
            <h1>Verifikasi Email Anda</h1>
            <p class="text-sm text-muted mt-1">
                Kami telah mengirim tautan verifikasi (berlaku 24 jam) ke <strong>{{ $email }}</strong>.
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

        <form method="POST" action="/verify-email/resend">
            @csrf
            <x-button type="submit" variant="primary" full>Kirim Ulang Email Verifikasi (Maks 3×/24 Jam)</x-button>
        </form>

        <x-button variant="secondary" full href="/app/dashboard">Lanjut ke Dashboard</x-button>
    </div>
@endsection
