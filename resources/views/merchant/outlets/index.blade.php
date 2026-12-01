@extends('layouts.app')

@section('title', 'Kelola Outlet — Kasirku')

@section('header_title', 'Manajemen Outlet')

@section('header_actions')
    <x-badge variant="info">{{ $outlets->count() }} Outlet</x-badge>
    <x-button href="/app/team" variant="secondary" size="sm">Tim &amp; PIN</x-button>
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

        @if (! $canCreateMultiOutlet && $multiOutletBlockMessage)
            <div class="banner banner--trial" role="region" aria-label="Batas fitur multi-outlet">
                <div class="banner__content">
                    <span><strong>Multi-Outlet Terkunci:</strong> {{ $multiOutletBlockMessage }}</span>
                </div>
            </div>
        @endif

        <x-card title="Tambah Outlet Baru">
            <form method="POST" action="/app/outlets" class="grid grid--cols-2 gap-4">
                @csrf

                <x-input
                    name="name"
                    label="Nama Cabang / Outlet"
                    placeholder="Kopi Nusantara — Cabang Sudirman"
                    required
                    :disabled="! $canCreateMultiOutlet"
                    :error="$errors->first('name')"
                />

                <x-input
                    name="code"
                    label="Kode Outlet (Opsional)"
                    placeholder="OUT-02"
                    :disabled="! $canCreateMultiOutlet"
                    :error="$errors->first('code')"
                />

                <x-input
                    name="phone"
                    label="Telepon Outlet"
                    placeholder="081234567890"
                    :disabled="! $canCreateMultiOutlet"
                    :error="$errors->first('phone')"
                />

                <x-input
                    name="timezone"
                    type="select"
                    label="Zona Waktu"
                    required
                    :disabled="! $canCreateMultiOutlet"
                    :error="$errors->first('timezone')"
                >
                    @foreach ($timezones as $tz)
                        <option value="{{ $tz }}">{{ $tz }}</option>
                    @endforeach
                </x-input>

                <div class="col-span-full">
                    <x-input
                        name="address"
                        type="textarea"
                        label="Alamat Outlet"
                        placeholder="Jl. Jend. Sudirman Kav. 52"
                        :disabled="! $canCreateMultiOutlet"
                        :error="$errors->first('address')"
                    />
                </div>

                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="tax_inclusive" value="1" @disabled(! $canCreateMultiOutlet)>
                    <span>Harga produk sudah termasuk pajak (Tax Inclusive)</span>
                </label>

                <div class="flex justify-end">
                    <x-button type="submit" :disabled="! $canCreateMultiOutlet">Tambah Outlet</x-button>
                </div>
            </form>
        </x-card>

        <section class="outlet-grid" aria-label="Daftar outlet tenant">
            @foreach ($outlets as $outlet)
                <x-card :title="$outlet->name" :subtitle="'Kode: ' . $outlet->code">
                    <x-slot:badge>
                        <x-badge :variant="$outlet->is_active ? 'success' : 'warning'">
                            {{ $outlet->is_active ? 'AKTIF' : 'NONAKTIF' }}
                        </x-badge>
                    </x-slot:badge>

                    <div class="outlet-card__meta">
                        <span>Zona Waktu: <strong>{{ $outlet->timezone }}</strong></span>
                        <span>Alamat: {{ $outlet->address ?: '-' }}</span>
                        <span>Telepon: {{ $outlet->phone ?: '-' }}</span>
                        <span>Pajak Inklusif: {{ $outlet->tax_inclusive ? 'Ya' : 'Tidak' }}</span>
                        <span>Staf Ditugaskan: {{ $outlet->user_outlets_count ?? 0 }} orang</span>
                    </div>

                    <form method="POST" action="/app/outlets/{{ $outlet->id }}" class="flex flex-col gap-2 mt-4">
                        @csrf
                        @method('PUT')

                        <x-input
                            :id="'outlet-name-' . $outlet->id"
                            name="name"
                            label="Ubah Nama Outlet"
                            :value="$outlet->name"
                            required
                        />

                        <x-input
                            :id="'outlet-tz-' . $outlet->id"
                            name="timezone"
                            type="select"
                            label="Ubah Zona Waktu"
                            required
                        >
                            @foreach ($timezones as $tz)
                                <option value="{{ $tz }}" @selected($outlet->timezone === $tz)>{{ $tz }}</option>
                            @endforeach
                        </x-input>

                        <x-input
                            :id="'outlet-addr-' . $outlet->id"
                            name="address"
                            label="Ubah Alamat"
                            :value="$outlet->address ?? ''"
                        />

                        <div class="flex flex-wrap gap-2 mt-2">
                            <x-button type="submit" size="sm">Simpan Perubahan</x-button>
                        </div>
                    </form>

                    <form method="POST" action="/app/outlets/{{ $outlet->id }}/toggle" class="mt-2">
                        @csrf
                        <x-button
                            type="submit"
                            size="sm"
                            :variant="$outlet->is_active ? 'danger' : 'secondary'"
                        >
                            {{ $outlet->is_active ? 'Nonaktifkan Outlet' : 'Aktifkan Outlet' }}
                        </x-button>
                    </form>
                </x-card>
            @endforeach
        </section>
    </div>
@endsection
