<!doctype html>
<html lang="id" data-offline="false">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="error-report-url" content="/admin/api/errors/report">
    <title>@yield('title', 'Backoffice Internal — Kasirku')</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="stylesheet" href="/css/app.css?v={{ config('app.version', '2.0.0-alpha.1') }}">
</head>
<body>
    <a class="skip-link" href="#admin-main-content">Lewati ke konten backoffice</a>

    <div class="admin-shell">
        <aside class="nav-sidebar nav-sidebar--admin no-print" aria-label="Menu Backoffice Internal">
            <div class="nav-sidebar__brand">
                <a href="/admin" aria-label="Kasirku Backoffice">
                    <img src="/images/logo-wordmark.svg" alt="Kasirku" width="128" height="32">
                </a>
                <span class="badge badge--info">OPS</span>
            </div>
            <ul class="nav-sidebar__list">
                <li><a class="nav-sidebar__link {{ request()->is('admin') ? 'nav-sidebar__link--active' : '' }}" href="/admin">Dashboard</a></li>
                <li><a class="nav-sidebar__link {{ request()->is('admin/tenants*') ? 'nav-sidebar__link--active' : '' }}" href="/admin/tenants">Tenants</a></li>
                <li><a class="nav-sidebar__link {{ request()->is('admin/subscriptions*') ? 'nav-sidebar__link--active' : '' }}" href="/admin/subscriptions">Subscriptions</a></li>
                <li><a class="nav-sidebar__link {{ request()->is('admin/features*') ? 'nav-sidebar__link--active' : '' }}" href="/admin/features">Feature Flags &amp; Quota</a></li>
                <li><a class="nav-sidebar__link {{ request()->is('admin/support*') ? 'nav-sidebar__link--active' : '' }}" href="/admin/support">Support &amp; Tickets</a></li>
                <li><a class="nav-sidebar__link {{ request()->is('admin/audit*') ? 'nav-sidebar__link--active' : '' }}" href="/admin/audit">Audit Log</a></li>
                <li><a class="nav-sidebar__link {{ request()->is('admin/exports*') ? 'nav-sidebar__link--active' : '' }}" href="/admin/exports">Export &amp; Deletion</a></li>
                <li><a class="nav-sidebar__link {{ request()->is('admin/partners*') ? 'nav-sidebar__link--active' : '' }}" href="/admin/partners">Partners</a></li>
                <li><a class="nav-sidebar__link {{ request()->is('admin/staff*') ? 'nav-sidebar__link--active' : '' }}" href="/admin/staff">Staff &amp; MFA</a></li>
            </ul>
        </aside>

        <div class="admin-shell__main">
            <header class="admin-shell__topbar no-print">
                <strong>@yield('header_title', 'Internal Operations')</strong>
                <div class="flex items-center gap-2">
                    @include('components.env-badge', ['audience' => 'admin'])
                    @yield('header_actions')
                </div>
            </header>

            @yield('banners')

            <main id="admin-main-content" class="admin-shell__content" tabindex="-1">
                @yield('content')
            </main>
        </div>
    </div>

    @include('components.toast')
    @stack('modals')

    <script type="module" src="/js/app.js?v={{ config('app.version', '2.0.0-alpha.1') }}"></script>
    @stack('scripts')
</body>
</html>
