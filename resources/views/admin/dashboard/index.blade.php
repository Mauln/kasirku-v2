@extends('layouts.admin')

@section('title', 'Backoffice Internal — Kasirku')

@section('header_title', 'Internal Operations & Security')

@section('header_actions')
    <x-badge variant="success">MFA VERIFIED</x-badge>
    <x-badge variant="info">{{ strtoupper((string) $admin->role) }}</x-badge>
    <form method="POST" action="/admin/logout">
        @csrf
        <x-button type="submit" variant="secondary" size="sm">Keluar</x-button>
    </form>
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

        <x-card title="Staff Internal &amp; Kontrol MFA ({{ $staffList->count() }})">
            <div class="data-table-wrap">
                <table class="data-table">
                    <thead class="data-table__head">
                        <tr>
                            <th class="data-table__th">Nama</th>
                            <th class="data-table__th">Email</th>
                            <th class="data-table__th">Role</th>
                            <th class="data-table__th">Status MFA</th>
                            <th class="data-table__th">Aksi Keamanan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($staffList as $staff)
                            <tr class="data-table__row">
                                <td class="data-table__td"><strong>{{ $staff->name }}</strong></td>
                                <td class="data-table__td">{{ $staff->email }}</td>
                                <td class="data-table__td"><x-badge variant="info">{{ strtoupper((string) $staff->role) }}</x-badge></td>
                                <td class="data-table__td">
                                    @if ($staff->mfa_enabled_at)
                                        <x-badge variant="success">Aktif</x-badge>
                                    @else
                                        <x-badge variant="warning">Belum Setup</x-badge>
                                    @endif
                                </td>
                                <td class="data-table__td">
                                    @if ($admin->role === 'super_admin' && $staff->mfa_enabled_at !== null)
                                        <x-button
                                            type="button"
                                            variant="danger"
                                            size="sm"
                                            data-modal-open="#reset-mfa-modal-{{ $staff->id }}"
                                        >
                                            Reset MFA
                                        </x-button>
                                    @else
                                        <span class="text-xs text-muted">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>

        <x-card title="Matriks RBAC Backoffice (24 Modul &times; 5 Role)">
            <div class="data-table-wrap">
                <table class="data-table">
                    <thead class="data-table__head">
                        <tr>
                            <th class="data-table__th">Modul</th>
                            <th class="data-table__th">super_admin</th>
                            <th class="data-table__th">support</th>
                            <th class="data-table__th">finance</th>
                            <th class="data-table__th">ops</th>
                            <th class="data-table__th">partnership</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($adminMatrix as $module => $roles)
                            <tr class="data-table__row">
                                <td class="data-table__td"><code>{{ $module }}</code></td>
                                @foreach (['super_admin', 'support', 'finance', 'ops', 'partnership'] as $roleKey)
                                    <td class="data-table__td">
                                        @php $perm = $roles[$roleKey] ?? 'muted'; @endphp
                                        <x-badge variant="{{ $perm === 'rw' ? 'success' : ($perm === 'r' ? 'info' : 'muted') }}">
                                            {{ strtoupper($roles[$roleKey] ?? 'none') }}
                                        </x-badge>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>

        <x-card title="Audit Log Immutable Terbaru ({{ $recentAudits->count() }})">
            <div class="data-table-wrap">
                <table class="data-table">
                    <thead class="data-table__head">
                        <tr>
                            <th class="data-table__th">Waktu</th>
                            <th class="data-table__th">Aktor</th>
                            <th class="data-table__th">Aksi</th>
                            <th class="data-table__th">Entitas</th>
                            <th class="data-table__th">IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentAudits as $audit)
                            <tr class="data-table__row">
                                <td class="data-table__td">{{ $audit->created_at?->format('d M Y H:i:s') ?? '-' }}</td>
                                <td class="data-table__td">{{ $audit->actor_type }}#{{ $audit->actor_id ?? '-' }}</td>
                                <td class="data-table__td"><code>{{ $audit->action }}</code></td>
                                <td class="data-table__td">{{ $audit->entity_type ?? '-' }} {{ $audit->entity_id ?? '' }}</td>
                                <td class="data-table__td"><code>{{ $audit->ip_address ?? '-' }}</code></td>
                            </tr>
                        @empty
                            <tr class="data-table__row">
                                <td colspan="5" class="data-table__td text-muted">Belum ada catatan audit.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>

    @if ($admin->role === 'super_admin')
        @push('modals')
            @foreach ($staffList as $staff)
                @if ($staff->mfa_enabled_at !== null)
                    <x-modal id="reset-mfa-modal-{{ $staff->id }}" title="Reset MFA: {{ $staff->name }}" size="md">
                        <form method="POST" action="/admin/staff/{{ $staff->id }}/reset-mfa" class="flex flex-col gap-3">
                            @csrf

                            <p class="text-sm text-muted">
                                Tindakan ini akan menghapus secret TOTP serta recovery codes milik <strong>{{ $staff->email }}</strong> dan mencabut semua sesinya.
                            </p>

                            <div class="field">
                                <label class="field__label" for="reset-pw-{{ $staff->id }}">Kata Sandi Super Admin Anda</label>
                                <input id="reset-pw-{{ $staff->id }}" class="field__control" type="password" name="current_password" required>
                            </div>

                            <div class="field">
                                <label class="field__label" for="reset-totp-{{ $staff->id }}">Kode TOTP Super Admin Saat Ini</label>
                                <input id="reset-totp-{{ $staff->id }}" class="field__control" type="text" name="totp_code" inputmode="numeric" maxlength="6" required>
                            </div>

                            <div class="field">
                                <label class="field__label" for="reset-reason-{{ $staff->id }}">Alasan Reset MFA</label>
                                <input id="reset-reason-{{ $staff->id }}" class="field__control" type="text" name="reason" minlength="5" required>
                            </div>

                            <div class="field">
                                <label class="field__label" for="reset-confirm-{{ $staff->id }}">Ketik RESET MFA</label>
                                <input id="reset-confirm-{{ $staff->id }}" class="field__control" type="text" name="confirmation" placeholder="RESET MFA" required>
                            </div>

                            <label class="field__check">
                                <input class="field__check-input" type="checkbox" name="understood" value="1" required>
                                <span>Saya memahami staf wajib setup TOTP baru saat login berikutnya.</span>
                            </label>

                            <div class="flex justify-end gap-2 mt-2">
                                <x-button type="button" variant="secondary" data-modal-close>Batal</x-button>
                                <x-button type="submit" variant="danger">Reset MFA Sekarang</x-button>
                            </div>
                        </form>
                    </x-modal>
                @endif
            @endforeach
        @endpush
    @endif
@endsection
