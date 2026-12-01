@extends('layouts.auth')

@section('title', 'Fitur Terkunci — Kasirku')

@section('content')
    <div class="flex flex-col gap-4 text-center" role="alert">
        <div>
            <span class="state-locked__icon" aria-hidden="true">&#128274;</span>
        </div>
        <h1>{{ $featureName ?? 'Fitur Lanjutan' }}</h1>
        <p class="text-sm text-muted">
            Fitur ini tersedia di paket <strong>{{ $requiredPlan ?? 'Starter' }}</strong>. Upgrade untuk mengakses.
        </p>

        @if (!empty($benefits))
            <ul class="text-sm" style="text-align: left; padding-left: 1.25rem;">
                @foreach ($benefits as $benefit)
                    <li>{{ $benefit }}</li>
                @endforeach
            </ul>
        @endif

        <div class="flex flex-col gap-2 mt-2">
            <x-button variant="upgrade" full href="/app/subscription">Lihat Paket</x-button>
            <x-button variant="secondary" full href="/app">Kembali Dashboard</x-button>
        </div>
    </div>
@endsection
