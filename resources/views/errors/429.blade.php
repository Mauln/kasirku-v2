@extends('layouts.auth')

@section('title', 'Terlalu Banyak Permintaan — Kasirku')

@section('content')
    <div class="flex flex-col gap-4 text-center" role="alert">
        <h1>429 &mdash; Permintaan Dibatasi</h1>
        <p class="text-sm text-muted">
            Terlalu banyak permintaan dalam waktu singkat. Tunggu beberapa saat lalu coba lagi.
        </p>
        <div class="mt-2">
            <x-button variant="secondary" full href="{{ url()->previous('/') }}">Coba Lagi</x-button>
        </div>
    </div>
@endsection
