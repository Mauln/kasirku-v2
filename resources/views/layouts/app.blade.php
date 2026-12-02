<!doctype html>
<html lang="id" data-offline="false">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="error-report-url" content="/app/api/errors/report">
    <title>@yield('title', 'Dashboard — Kasirku')</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="stylesheet" href="/css/app.css?v={{ config('app.version', '2.0.0-alpha.1') }}">
</head>
<body>
    <a class="skip-link" href="#main-content">Lewati ke konten utama</a>

    @if (! app()->environment('production'))
        <div class="banner banner--demo" role="region" aria-label="Informasi mode demo">
            <div class="banner__content">
                <span>Anda berada di environment <strong>{{ strtoupper((string) app()->environment()) }}</strong> — data demo.</span>
            </div>
        </div>
    @endif

    <div class="state-offline-banner" role="alert" aria-live="assertive">
        <span>Koneksi terputus. Mode baca-saja aktif dan perubahan lokal tersimpan.</span>
    </div>

    <div class="app-shell">
        <aside class="nav-sidebar no-print" aria-label="Menu Merchant">
            <div class="nav-sidebar__brand">
                <a href="/app" aria-label="Beranda Kasirku">
                    <img src="/images/logo-lockup.svg" alt="Kasirku" width="148" height="32">
                </a>
            </div>
            <ul class="nav-sidebar__list">
                <li><a class="nav-sidebar__link {{ request()->is('app/dashboard') ? 'nav-sidebar__link--active' : '' }}" href="/app/dashboard">Dashboard</a></li>
                <li><a class="nav-sidebar__link {{ request()->is('app/pos*') ? 'nav-sidebar__link--active' : '' }}" href="/app/pos">POS Kasir</a></li>
                <li><a class="nav-sidebar__link {{ request()->is('app/reports*') ? 'nav-sidebar__link--active' : '' }}" href="/app/reports">Laporan</a></li>
                <li><a class="nav-sidebar__link {{ request()->is('app/products*') ? 'nav-sidebar__link--active' : '' }}" href="/app/products">Produk &amp; Modifier</a></li>
                <li><a class="nav-sidebar__link {{ request()->is('app/inventory*') ? 'nav-sidebar__link--active' : '' }}" href="/app/inventory">Inventori</a></li>
                <li><a class="nav-sidebar__link {{ request()->is('app/customers*') ? 'nav-sidebar__link--active' : '' }}" href="/app/customers">Pelanggan &amp; Kasbon</a></li>
                <li><a class="nav-sidebar__link {{ request()->is('app/promotions*') ? 'nav-sidebar__link--active' : '' }}" href="/app/promotions">Promosi</a></li>
                <li><a class="nav-sidebar__link {{ request()->is('app/shifts*') ? 'nav-sidebar__link--active' : '' }}" href="/app/shifts">Laporan Shift</a></li>
                <li><a class="nav-sidebar__link {{ request()->is('app/outlets*') ? 'nav-sidebar__link--active' : '' }}" href="/app/outlets">Kelola Outlet</a></li>
                <li><a class="nav-sidebar__link {{ request()->is('app/team*') ? 'nav-sidebar__link--active' : '' }}" href="/app/team">Tim &amp; Akses</a></li>
                <li><a class="nav-sidebar__link {{ request()->is('app/devices*') ? 'nav-sidebar__link--active' : '' }}" href="/app/devices">Device POS</a></li>
                <li><a class="nav-sidebar__link {{ request()->is('app/subscription*') ? 'nav-sidebar__link--active' : '' }}" href="/app/subscription">Langganan</a></li>
                <li><a class="nav-sidebar__link {{ request()->is('app/settings*') ? 'nav-sidebar__link--active' : '' }}" href="/app/settings">Pengaturan</a></li>
            </ul>
        </aside>

        <div class="app-shell__main">
            <header class="app-shell__topbar no-print">
                <div class="flex items-center gap-3">
                    <strong>@yield('header_title', 'Merchant Workspace')</strong>
                </div>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        class="search-trigger"
                        data-global-search-open
                        aria-label="Buka Pencarian Global (Ctrl+K)"
                    >
                        <span>Cari cepat...</span>
                        <kbd class="search-trigger__kbd">Ctrl+K</kbd>
                    </button>
                    @include('components.env-badge', ['audience' => 'merchant'])
                    @yield('header_actions')
                </div>
            </header>

            @yield('banners')

            <main id="main-content" class="app-shell__content" tabindex="-1">
                @yield('content')
            </main>
        </div>
    </div>

    <nav class="nav-bottom no-print" aria-label="Navigasi Cepat Mobile">
        <a class="nav-bottom__item {{ request()->is('app') ? 'nav-bottom__item--active' : '' }}" href="/app">Home</a>
        <a class="nav-bottom__item {{ request()->is('app/pos*') ? 'nav-bottom__item--active' : '' }}" href="/app/pos">POS</a>
        <a class="nav-bottom__item {{ request()->is('app/reports*') ? 'nav-bottom__item--active' : '' }}" href="/app/reports">Laporan</a>
        <a class="nav-bottom__item {{ request()->is('app/products*') ? 'nav-bottom__item--active' : '' }}" href="/app/products">Produk</a>
        <a class="nav-bottom__item {{ request()->is('app/settings*') ? 'nav-bottom__item--active' : '' }}" href="/app/settings">Atur</a>
    </nav>

    <x-modal id="global-search-modal" title="Pencarian Global (Ctrl+K)" size="lg">
        <div class="search-palette">
            <div class="search-palette__input-wrap">
                <label class="sr-only" for="global-search-query">Cari produk, pelanggan, order, PO, atau supplier</label>
                <input
                    id="global-search-query"
                    type="search"
                    class="input"
                    placeholder="Ketik kata kunci pencarian (maks. 5 per kategori)..."
                    autocomplete="off"
                    data-global-search-input
                >
                <p class="text-xs text-muted" data-global-search-status aria-live="polite"></p>
            </div>
            <div class="search-palette__results" data-global-search-results>
                <div class="search-palette__empty">
                    Ketik kata kunci untuk mencari data usaha Anda.
                </div>
            </div>
        </div>
    </x-modal>

    @include('components.toast')
    @stack('modals')

    <script type="module" src="/js/app.js?v={{ config('app.version', '2.0.0-alpha.1') }}"></script>
    @stack('scripts')
</body>
</html>
