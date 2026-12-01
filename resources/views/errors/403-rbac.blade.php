@extends('layouts.auth')

@section('title', 'Akses Ditolak — Kasirku')

@section('content')
    <div class="flex flex-col gap-4 text-center" role="alert">
        <h1>403 &mdash; Akses Dibatasi</h1>
        <p class="text-sm text-muted">
            Tidak memiliki akses. Hubungi Super Admin.
        </p>
        <div class="mt-2">
            @if (request()->is('admin*'))
                <x-button variant="secondary" full href="/admin">Kembali ke Backoffice</x-button>
            @else
                <x-button variant="secondary" full href="/app/dashboard">Kembali ke Dashboard</x-button>
            @endif
        </div>
    </div>
@endsection
