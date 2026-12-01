<!doctype html>
<html lang="id" data-offline="false">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk — Kasirku')</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="stylesheet" href="/css/app.css?v={{ config('app.version', '2.0.0-alpha.1') }}">
</head>
<body>
    <main class="auth-shell">
        <div class="auth-shell__brand">
            <img src="/images/logo-lockup.svg" alt="Kasirku" width="180" height="38">
            @include('components.env-badge', ['audience' => 'merchant'])
        </div>

        <section class="auth-shell__card" aria-label="Form autentikasi">
            @yield('content')
        </section>

        <footer class="auth-shell__footer">
            @yield('footer', 'Kasirku v2.0 — POS UMKM Indonesia')
        </footer>
    </main>

    @include('components.toast')
    <script type="module" src="/js/app.js?v={{ config('app.version', '2.0.0-alpha.1') }}"></script>
    @stack('scripts')
</body>
</html>
