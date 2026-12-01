<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kasirku — Guard Failure</title>
    <style>
        :root {
            --color-bg-page: #f7f9fa;
            --color-bg-card: #ffffff;
            --color-text-primary: #1a2b2e;
            --color-text-muted: #6b7a7e;
            --color-border: #e3e8eb;
            --color-danger: #d94141;
            --color-danger-soft: #fdecec;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 2rem 1rem;
            font-family: system-ui, -apple-system, sans-serif;
            background-color: var(--color-bg-page);
            color: var(--color-text-primary);
        }
        .guard-card {
            max-width: 720px;
            margin: 0 auto;
            background-color: var(--color-bg-card);
            border: 1px solid var(--color-border);
            border-radius: 12px;
            padding: 1.5rem;
        }
        .guard-card__badge {
            display: inline-block;
            padding: 0.25rem 0.625rem;
            border-radius: 6px;
            background-color: var(--color-danger-soft);
            color: var(--color-danger);
            font-size: 0.75rem;
            font-weight: 700;
        }
        .guard-card__title {
            margin: 0.75rem 0 0.5rem;
            font-size: 1.25rem;
        }
        .guard-card__desc {
            margin: 0 0 1rem;
            color: var(--color-text-muted);
            font-size: 0.875rem;
        }
        .guard-list {
            margin: 0;
            padding: 0;
            list-style: none;
        }
        .guard-list__item {
            padding: 0.75rem;
            border: 1px solid var(--color-border);
            border-radius: 8px;
            margin-bottom: 0.5rem;
            font-size: 0.875rem;
        }
    </style>
</head>
<body>
    <main class="guard-card" role="alert">
        <span class="guard-card__badge">PRODUCTION GUARD BLOCKED</span>
        <h1 class="guard-card__title">Konfigurasi Lingkungan Tidak Memenuhi Syarat Produksi</h1>
        <p class="guard-card__desc">
            Aplikasi dihentikan oleh Production Guard Rules. Nilai variabel sensitif disembunyikan (***).
        </p>
        <ul class="guard-list">
            @foreach ($violations ?? [] as $item)
                <li class="guard-list__item">
                    <strong>Rule #{{ $item['rule'] }} ({{ $item['env_key'] }}=***)</strong>:
                    {{ $item['message'] }} — Diharapkan: <code>{{ $item['expected'] }}</code>
                </li>
            @endforeach
        </ul>
    </main>
</body>
</html>
