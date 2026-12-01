<!doctype html>
<html lang="id" data-offline="false">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Kasirku v2.0 — POS &amp; Operasional UMKM Indonesia</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="stylesheet" href="/css/app.css?v={{ config('app.version', '2.0.0-alpha.1') }}">
</head>
<body class="landing-shell">
    <header class="landing-header">
        <a href="/" aria-label="Kasirku Beranda">
            <img src="/images/logo-lockup.svg" alt="Kasirku" width="160" height="34">
        </a>
        <div class="flex items-center gap-2">
            @include('components.env-badge', ['audience' => 'merchant'])
            <x-button variant="secondary" href="/login">Masuk</x-button>
            <x-button variant="primary" href="/register">Coba Gratis 14 Hari</x-button>
        </div>
    </header>

    <main class="landing-hero">
        <section class="landing-hero__banner">
            <span class="badge badge--info">Multi-Tenant SaaS POS UMKM Indonesia</span>
            <h1 class="mt-4">Kelola Kasir, Stok, Kasbon &amp; Laporan Usaha dalam Satu Sistem</h1>
            <p class="mt-3">
                Dirancang cepat untuk tablet kasir (login PIN ≤5 detik), aman berbasis sesi Redis,
                dan patuh UU PDP. Mulai dengan uji coba penuh 14 hari tanpa kartu kredit.
            </p>
            <div class="flex flex-wrap gap-3 mt-6">
                <x-button variant="primary" href="/register">Daftar Usaha Sekarang</x-button>
                <x-button variant="secondary" href="/login">Masuk ke Dashboard</x-button>
                <x-button variant="ghost" href="/admin/login">Backoffice Internal</x-button>
            </div>
        </section>

        <section class="landing-grid" aria-label="Keunggulan Kasirku v2.0">
            <article class="card">
                <h2 class="card__title">Autentikasi &amp; Keamanan Berlapis</h2>
                <p class="text-sm text-muted mt-2">
                    Verifikasi OTP WhatsApp, session Redis terenkripsi, RBAC 3 role merchant &amp; 5 role internal, serta MFA TOTP wajib untuk tim operasional.
                </p>
            </article>
            <article class="card">
                <h2 class="card__title">Isolasi Multi-Tenant Ketat</h2>
                <p class="text-sm text-muted mt-2">
                    Setiap usaha memiliki tenant UUID terisolasi lengkap dengan Global Scope otomatis serta audit log immutable.
                </p>
            </article>
            <article class="card">
                <h2 class="card__title">Vanilla Speed-First UI</h2>
                <p class="text-sm text-muted mt-2">
                    Arsitektur CSS murni &amp; ES2022 tanpa framework berat agar loading tetap ringan di jaringan toko.
                </p>
            </article>
        </section>
    </main>

    <script type="module" src="/js/app.js?v={{ config('app.version', '2.0.0-alpha.1') }}"></script>
</body>
</html>
