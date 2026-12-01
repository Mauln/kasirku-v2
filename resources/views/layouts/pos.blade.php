<!doctype html>
<html lang="id" data-offline="false">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="error-report-url" content="/app/api/errors/report">
    <title>@yield('title', 'POS Kasir — Kasirku')</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="stylesheet" href="/css/app.css?v={{ config('app.version', '2.0.0-alpha.1') }}">
</head>
<body>
    <a class="skip-link" href="#pos-workspace">Lewati ke layar POS</a>

    <div class="state-offline-banner" role="alert" aria-live="assertive">
        <span>Koneksi terputus. Keranjang tersimpan lokal dan siap disinkronkan saat online.</span>
    </div>

    <div class="pos-shell">
        <header class="pos-shell__header no-print">
            <div class="flex items-center gap-3">
                <img src="/images/logo-icon.svg" alt="Kasirku" width="32" height="32">
                <div>
                    <strong>@yield('outlet_name', 'Kasirku POS')</strong>
                    <span class="text-xs">@yield('cashier_name', 'Kasir Aktif')</span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @yield('pos_header_controls')
                @include('components.env-badge', ['audience' => 'merchant'])
            </div>
        </header>

        <main id="pos-workspace" class="pos-shell__workspace" tabindex="-1">
            @yield('content')
        </main>
    </div>

    @include('components.toast')
    @stack('modals')

    <script type="module" src="/js/app.js?v={{ config('app.version', '2.0.0-alpha.1') }}"></script>
    @stack('scripts')
</body>
</html>
