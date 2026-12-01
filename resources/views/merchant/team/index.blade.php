@extends('layouts.app')

@section('title', 'Tim, Undangan & PIN Kasir — Kasirku')

@section('header_title', 'Manajemen Tim & Akses')

@section('header_actions')
    <x-badge variant="info">{{ $members->count() }} Anggota</x-badge>
    <x-button href="/app/outlets" variant="secondary" size="sm">Kelola Outlet</x-button>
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

        <x-card title="Undang Anggota Tim Baru">
            <form method="POST" action="/app/team/invite" class="grid grid--cols-3 gap-4">
                @csrf

                <x-input
                    name="email"
                    type="email"
                    label="Email Anggota"
                    placeholder="kasir@tokoanda.id"
                    required
                    :error="$errors->first('email')"
                />

                <x-input
                    name="role"
                    type="select"
                    label="Peran RBAC"
                    required
                    :error="$errors->first('role')"
                >
                    <option value="cashier">Kasir (POS &amp; Shift)</option>
                    @if ($canInviteAdmin)
                        <option value="admin">Admin (Kelola Cabang &amp; Produk)</option>
                    @endif
                </x-input>

                <div class="flex items-end">
                    <x-button type="submit">Kirim Undangan (48 Jam)</x-button>
                </div>
            </form>
        </x-card>

        <x-card title="Undangan Menunggu ({{ $pendingInvitations->count() }})">
            <div class="data-table-wrap">
                <table class="data-table data-table--responsive">
                    <thead class="data-table__head">
                        <tr>
                            <th class="data-table__th">Email</th>
                            <th class="data-table__th">Peran</th>
                            <th class="data-table__th">Berlaku Hingga</th>
                            <th class="data-table__th">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pendingInvitations as $invite)
                            <tr class="data-table__row">
                                <td class="data-table__td" data-label="Email">{{ $invite->email }}</td>
                                <td class="data-table__td" data-label="Peran">
                                    <x-badge variant="info">{{ strtoupper($invite->role) }}</x-badge>
                                </td>
                                <td class="data-table__td" data-label="Kedaluwarsa">{{ $invite->expires_at->format('d M Y H:i') }}</td>
                                <td class="data-table__td" data-label="Aksi">
                                    <form method="POST" action="/app/team/invitations/{{ $invite->id }}/revoke">
                                        @csrf
                                        <x-button type="submit" variant="danger" size="sm">Batalkan</x-button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr class="data-table__row">
                                <td colspan="4" class="data-table__td text-muted">Tidak ada undangan tertunda.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        <x-card title="Daftar Anggota Tim &amp; PIN 6 Digit">
            <div class="data-table-wrap">
                <table class="data-table data-table--responsive">
                    <thead class="data-table__head">
                        <tr>
                            <th class="data-table__th">Nama &amp; Email</th>
                            <th class="data-table__th">Peran &amp; Status</th>
                            <th class="data-table__th">PIN POS (6 Digit)</th>
                            <th class="data-table__th">Akses Outlet</th>
                            <th class="data-table__th">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($members as $member)
                            <tr class="data-table__row">
                                <td class="data-table__td" data-label="Nama">
                                    <strong>{{ $member->name }}</strong>
                                    <div class="text-xs text-muted">{{ $member->email }}</div>
                                </td>
                                <td class="data-table__td" data-label="Peran">
                                    <x-badge variant="info">{{ strtoupper($member->role) }}</x-badge>
                                    <x-badge :variant="$member->is_active ? 'success' : 'warning'">
                                        {{ $member->is_active ? 'AKTIF' : 'NONAKTIF' }}
                                    </x-badge>
                                </td>
                                <td class="data-table__td" data-label="PIN POS">
                                    <form method="POST" action="/app/team/{{ $member->id }}/pin" class="team-pin-form">
                                        @csrf
                                        <input
                                            type="password"
                                            name="pin"
                                            inputmode="numeric"
                                            maxlength="6"
                                            pattern="[0-9]{6}"
                                            placeholder="{{ $member->pin_hash ? '••••••' : 'Set 6 digit' }}"
                                            class="field__control team-pin-form__input"
                                            data-pin-input
                                            required
                                        >
                                        <x-button type="submit" size="sm" variant="secondary">Simpan PIN</x-button>
                                    </form>
                                </td>
                                <td class="data-table__td" data-label="Akses Outlet">
                                    @if ($member->isOwner())
                                        <span class="text-xs text-muted">Semua Outlet (Owner)</span>
                                    @else
                                        <form method="POST" action="/app/team/{{ $member->id }}/outlets" class="flex flex-col gap-2">
                                            @csrf
                                            <div class="team-outlet-list">
                                                @php
                                                    $assignedIds = $member->outlets->pluck('id')->all();
                                                @endphp
                                                @foreach ($outlets as $outlet)
                                                    <label class="team-outlet-list__item">
                                                        <input
                                                            type="checkbox"
                                                            name="outlet_ids[]"
                                                            value="{{ $outlet->id }}"
                                                            @checked(in_array($outlet->id, $assignedIds, true))
                                                        >
                                                        <span>{{ $outlet->code }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                            <div>
                                                <x-button type="submit" size="sm" variant="secondary">Update Outlet</x-button>
                                            </div>
                                        </form>
                                    @endif
                                </td>
                                <td class="data-table__td" data-label="Aksi">
                                    @if (! $member->isOwner())
                                        <form method="POST" action="/app/team/{{ $member->id }}/toggle-active">
                                            @csrf
                                            <x-button
                                                type="submit"
                                                size="sm"
                                                :variant="$member->is_active ? 'danger' : 'secondary'"
                                            >
                                                {{ $member->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </x-button>
                                        </form>
                                    @else
                                        <span class="text-xs text-muted">Pemilik Utama</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
@endsection
