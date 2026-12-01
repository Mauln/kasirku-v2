@extends('layouts.auth')

@section('title', 'Halaman Tidak Ditemukan — Kasirku')

@section('content')
    <div class="flex flex-col gap-4 text-center" role="alert">
        <h1>404 &mdash; Halaman Tidak Ditemukan</h1>
        <p class="text-sm text-muted">
            Halaman tidak ditemukan atau Anda tidak memiliki izin melihat resource ini.
        </p>
        <div class="flex flex-col gap-2 mt-2">
            <x-button variant="primary" full href="/app">Kembali Dashboard</x-button>
            <x-button variant="ghost" full href="mailto:support@kasirku.id">Hubungi Support</x-button>
        </div>
    </div>
@endsection
