@extends('layouts.auth')

@section('title', 'Pemeliharaan Terjadwal — Kasirku')

@section('content')
    <div class="flex flex-col gap-4 text-center" role="alert">
        <span class="badge badge--warning">MAINTENANCE</span>
        <h1>Pemeliharaan Sistem</h1>
        <p class="text-sm text-muted">
            Layanan sedang dalam pemeliharaan singkat untuk peningkatan stabilitas. Data Anda tetap aman.
        </p>
        <div class="mt-2">
            <x-button variant="secondary" full href="{{ url()->current() }}">Muat Ulang</x-button>
        </div>
    </div>
@endsection
