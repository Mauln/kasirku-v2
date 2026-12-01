@extends('layouts.auth')

@section('title', 'Onboarding 3/4: Survei Singkat — Kasirku')

@section('content')
    <div class="wizard-steps" aria-label="Progres onboarding 4 langkah">
        <div class="wizard-steps__item wizard-steps__item--done">1. Usaha</div>
        <div class="wizard-steps__item wizard-steps__item--done">2. Alamat &amp; Outlet</div>
        <div class="wizard-steps__item wizard-steps__item--active">3. Survei</div>
        <div class="wizard-steps__item">4. Konfirmasi</div>
    </div>

    <h1 class="text-xl font-bold">Survei Singkat (Opsional)</h1>
    <p class="text-sm text-muted mt-1">
        Langkah 3 dari 4 — Bantu kami menyesuaikan panduan awal untuk usaha Anda, atau lewati langsung ke tahap akhir.
    </p>

    @if (session('status'))
        <div class="banner banner--info mt-3" role="status">
            <div class="banner__content">{{ session('status') }}</div>
        </div>
    @endif

    @if ($errors->any())
        <div class="banner banner--expired mt-3" role="alert">
            <div class="banner__content">{{ $errors->first() }}</div>
        </div>
    @endif

    <form method="POST" action="/app/onboarding/step-3" class="flex flex-col gap-3 mt-4">
        @csrf

        <x-input
            name="how_heard"
            type="select"
            label="Dari mana Anda mengenal Kasirku?"
            :error="$errors->first('how_heard')"
        >
            <option value="">Pilih sumber informasi...</option>
            <option value="Rekomendasi Teman / Pemilik Usaha">Rekomendasi Teman / Pemilik Usaha</option>
            <option value="Media Sosial (Instagram / TikTok)">Media Sosial (Instagram / TikTok)</option>
            <option value="Pencarian Google">Pencarian Google</option>
            <option value="Partner / Reseller Lokal">Partner / Reseller Lokal</option>
        </x-input>

        <x-input
            name="primary_goal"
            type="select"
            label="Prioritas utama menggunakan Kasirku"
            :error="$errors->first('primary_goal')"
        >
            <option value="">Pilih prioritas utama...</option>
            <option value="Rapikan transaksi kasir & struk harian">Rapikan transaksi kasir &amp; struk harian</option>
            <option value="Kontrol stok & laporan laba rugi">Kontrol stok &amp; laporan laba rugi</option>
            <option value="Kelola banyak cabang / kasir">Kelola banyak cabang / kasir</option>
        </x-input>

        <div class="wizard-actions">
            <x-button href="/app/onboarding/step-2" variant="secondary">Kembali</x-button>
            <div class="flex flex-wrap gap-2">
                <x-button type="submit" name="skip" value="1" variant="secondary">Lewati Survei</x-button>
                <x-button type="submit">Simpan &amp; Lanjut</x-button>
            </div>
        </div>
    </form>
@endsection
