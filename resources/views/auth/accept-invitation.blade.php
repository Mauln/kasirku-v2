@extends('layouts.auth')

@section('title', 'Terima Undangan Tim — Kasirku')

@section('content')
    <h1 class="text-xl font-bold">Bergabung ke {{ $invitation->tenant?->name ?? 'Kasirku' }}</h1>
    <p class="text-sm text-muted mt-1">
        Anda diundang sebagai <strong>{{ strtoupper($invitation->role) }}</strong> dengan email <code>{{ $invitation->email }}</code>.
    </p>

    @if ($errors->any())
        <div class="banner banner--expired mt-3" role="alert">
            <div class="banner__content">{{ $errors->first() }}</div>
        </div>
    @endif

    <form method="POST" action="/invitations/{{ $token }}" class="flex flex-col gap-3 mt-4">
        @csrf

        <x-input
            name="name"
            label="Nama Lengkap"
            placeholder="Rina Wijaya"
            required
            :error="$errors->first('name')"
        />

        <x-input
            name="phone"
            label="Nomor WhatsApp (Opsional)"
            placeholder="081234567890"
            :error="$errors->first('phone')"
        />

        <x-input
            name="password"
            type="password"
            label="Kata Sandi Akun"
            hint="8–20 karakter, wajib 1 huruf, 1 angka, dan 1 simbol."
            required
            :error="$errors->first('password')"
        />

        <x-input
            name="password_confirmation"
            type="password"
            label="Konfirmasi Kata Sandi"
            required
        />

        <x-input
            name="pin"
            type="password"
            label="PIN POS 6 Digit (Opsional)"
            placeholder="123456"
            maxlength="6"
            inputmode="numeric"
            data-pin-input
            :error="$errors->first('pin')"
        />

        @if ($outlets->isNotEmpty())
            <div class="field">
                <span class="field__label">Outlet Ditugaskan</span>
                <div class="team-outlet-list mt-1">
                    @foreach ($outlets as $outlet)
                        <label class="team-outlet-list__item">
                            <input type="checkbox" name="outlet_ids[]" value="{{ $outlet->id }}" checked>
                            <span>{{ $outlet->name }} ({{ $outlet->code }})</span>
                        </label>
                    @endforeach
                </div>
            </div>
        @endif

        <x-button type="submit" full class="mt-2">Aktifkan Akun Tim</x-button>
    </form>
@endsection
