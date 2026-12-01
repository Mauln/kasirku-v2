@props([
    'headers' => [],
    'rowCount' => null,
    'responsive' => true,
])

<div class="data-table-wrap">
    <table
        class="data-table {{ $responsive ? 'data-table--responsive' : '' }}"
        role="table"
        @if ($rowCount !== null) aria-rowcount="{{ $rowCount }}" @endif
    >
        @if (count($headers) > 0)
            <thead class="data-table__head">
                <tr>
                    @foreach ($headers as $heading)
                        <th class="data-table__th" scope="col">{{ $heading }}</th>
                    @endforeach
                </tr>
            </thead>
        @endif
        <tbody>
            {{ $slot }}
        </tbody>
    </table>

    @isset($pagination)
        <div class="data-table__pagination">
            {{ $pagination }}
        </div>
    @endisset
</div>
