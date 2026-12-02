@if ($query === '')
    <div class="search-palette__empty">
        Ketik nama produk, SKU, pelanggan, nomor order{{ in_array($role, ['owner', 'admin'], true) ? ', PO, atau supplier' : '' }} untuk mencari (maks. 5 hasil per kategori).
    </div>
@elseif ($total_count === 0)
    <div class="search-palette__empty">
        Tidak ditemukan hasil untuk <strong>"{{ $query }}"</strong>.
    </div>
@else
    @foreach ($groups as $group)
        @if (count($group['items']) > 0)
            <section class="search-palette__group" aria-label="Kategori {{ $group['label'] }}">
                <h3 class="search-palette__group-title">{{ $group['label'] }} ({{ count($group['items']) }})</h3>
                <ul class="search-palette__list">
                    @foreach ($group['items'] as $item)
                        <li>
                            <a class="search-palette__item" href="{{ $item['url'] }}">
                                <span class="search-palette__item-title">{{ $item['title'] }}</span>
                                @if (!empty($item['subtitle']))
                                    <span class="search-palette__item-meta">{{ $item['subtitle'] }}</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    @endforeach
@endif
