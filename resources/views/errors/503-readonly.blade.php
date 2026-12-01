@extends('layouts.auth')

@section('title', 'Mode Read-Only — Kasirku')

@section('content')
    <div class="flex flex-col gap-4 text-center" role="alert">
        <span class="badge badge--expired">READ-ONLY</span>
        <h1>Mode Read-Only Aktif</h1>
        <p class="text-sm text-muted">
            Mode read-only. Perpanjang langganan untuk melanjutkan aksi tulis &amp; transaksi POS.
        </p>
        <div class="flex flex-col gap-2 mt-2">
            <x-button variant="primary" full href="/app/subscription">Perpanjang Sekarang</x-button>
            <x-button variant="ghost" full href="/app">Kembali Dashboard</x-button>
        </div>
    </div>
@endsection
