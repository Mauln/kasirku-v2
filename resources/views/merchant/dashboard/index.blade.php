@extends('layouts.app')

@section('title', 'Dashboard Usaha — Kasirku')

@section('header_title', $tenant?->name ?? 'Merchant Workspace')

@section('header_actions')
    <x-badge variant="info">{{ strtoupper((string) $user->role) }}</x-badge>
    <form method="POST" action="/logout">
        @csrf
        <x-button type="submit" variant="secondary" size="sm">Keluar Semua Sesi</x-button>
    </form>
@endsection

@section('banners')
    @if ($user->email_verified_at === null)
        <div class="banner banner--trial" role="region" aria-label="Verifikasi email diperlukan">
            <div class="banner__content">
                <span>Email <strong>{{ $user->email }}</strong> belum diverifikasi. Cek inbox Anda untuk mengaktifkan verifikasi penuh.</span>
            </div>
            <div class="banner__actions">
                <form method="POST" action="/verify-email/resend">
                    @csrf
                    <x-button type="submit" variant="secondary" size="sm">Kirim Ulang Verifikasi</x-button>
                </form>
            </div>
        </div>
    @endif

    @if ($tenant && $tenant->status === 'trial')
        <div class="banner banner--info" role="region" aria-label="Status paket trial">
            <div class="banner__content">
                <span>
                    Status langganan: <strong>Trial 14 Hari</strong>
                    @if ($tenant->trial_ends_at)
                        (berakhir {{ $tenant->trial_ends_at->translatedFormat('d M Y') }})
                    @endif
                </span>
            </div>
        </div>
    @endif
@endsection

@section('content')
    <div class="flex flex-col gap-6">
        @if (session('status'))
            <div class="banner banner--info" role="status">
                <div class="banner__content">{{ session('status') }}</div>
            </div>
        @endif

        @if ($errors->any())
            <div class="banner banner--expired" role="alert">
                <div class="banner__content">{{ $errors->first() }}</div>
            </div>
        @endif

        @if (!empty($setupChecklist['should_show']))
            <x-setup-checklist :steps="$setupChecklist['steps']" />
        @endif

        <div class="grid grid--cols-3 gap-4">
            <x-card title="Profil Tenant">
                <dl class="flex flex-col gap-2 text-sm">
                    <div class="flex justify-between gap-2">
                        <dt class="text-muted">Nama Usaha</dt>
                        <dd><strong>{{ $tenant?->name ?? '-' }}</strong></dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-muted">Slug</dt>
                        <dd><code>{{ $tenant?->slug ?? '-' }}</code></dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-muted">Status Tenant</dt>
                        <dd><x-badge variant="info">{{ strtoupper((string) ($tenant?->status ?? 'trial')) }}</x-badge></dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-muted">Zona Waktu</dt>
                        <dd>{{ config('app.timezone', 'Asia/Jakarta') }}</dd>
                    </div>
                </dl>
            </x-card>

            <x-card title="Akun Pengguna">
                <dl class="flex flex-col gap-2 text-sm">
                    <div class="flex justify-between gap-2">
                        <dt class="text-muted">Nama</dt>
                        <dd><strong>{{ $user->name }}</strong></dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-muted">Email</dt>
                        <dd>{{ $user->email }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-muted">Peran RBAC</dt>
                        <dd><x-badge variant="success">{{ strtoupper((string) $user->role) }}</x-badge></dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-muted">Verifikasi Email</dt>
                        <dd>{{ $user->email_verified_at ? 'Terverifikasi' : 'Menunggu' }}</dd>
                    </div>
                </dl>
            </x-card>

            <x-card title="Outlet &amp; Tim Operasional">
                <dl class="flex flex-col gap-2 text-sm">
                    <div class="flex justify-between gap-2">
                        <dt class="text-muted">Jumlah Outlet</dt>
                        <dd><strong>{{ isset($outlets) ? $outlets->count() : 0 }} Outlet</strong></dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-muted">Anggota Aktif</dt>
                        <dd><strong>{{ $teamCount ?? 1 }} Orang</strong></dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-muted">Onboarding</dt>
                        <dd><x-badge variant="success">Selesai (4/4)</x-badge></dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-muted">Setup Checklist</dt>
                        <dd>
                            @if (!empty($setupChecklist['is_completed']))
                                <x-badge variant="success">Setup Selesai (10/10)</x-badge>
                            @elseif (!empty($setupChecklist['is_dismissed']))
                                <x-badge variant="info">Dilewati ({{ $setupChecklist['completed_count'] ?? 1 }}/10)</x-badge>
                            @else
                                <x-badge variant="info">{{ $setupChecklist['completed_count'] ?? ($tenant?->setup_step ?? 1) }} / 10</x-badge>
                            @endif
                        </dd>
                    </div>
                </dl>
                <div class="flex flex-wrap gap-2 mt-4">
                    @if ($user->role !== 'cashier')
                        <x-button href="/app/outlets" variant="secondary" size="sm">Kelola Outlet</x-button>
                        <x-button href="/app/team" variant="secondary" size="sm">Kelola Tim</x-button>
                    @endif
                </div>
            </x-card>
        </div>

        <x-card title="Sesi Aktif ({{ $activeSessions->count() }})">
            <div class="data-table-wrap">
                <table class="data-table data-table--responsive">
                    <thead class="data-table__head">
                        <tr>
                            <th class="data-table__th">Perangkat / User-Agent</th>
                            <th class="data-table__th">Alamat IP</th>
                            <th class="data-table__th">Aktivitas Terakhir</th>
                            <th class="data-table__th">Masa Sesi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($activeSessions as $session)
                            <tr class="data-table__row">
                                <td class="data-table__td" data-label="Perangkat">{{ \Illuminate\Support\Str::limit((string) ($session->user_agent ?? 'Browser'), 64) }}</td>
                                <td class="data-table__td" data-label="Alamat IP"><code>{{ $session->ip_address ?? '-' }}</code></td>
                                <td class="data-table__td" data-label="Aktivitas">{{ $session->last_activity_at?->format('d M Y H:i') ?? '-' }}</td>
                                <td class="data-table__td" data-label="Masa Sesi">{{ $session->is_remember_me ? '30 Hari (Remember)' : '8 Jam (Standar)' }}</td>
                            </tr>
                        @empty
                            <tr class="data-table__row">
                                <td colspan="4" class="data-table__td text-muted">Belum ada metadata sesi aktif tercatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
@endsection
