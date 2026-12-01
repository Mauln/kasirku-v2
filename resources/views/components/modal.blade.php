@props([
    'id',
    'title',
    'size' => 'md',
    'critical' => false,
])

@php
    $roleAttr = $critical ? 'alertdialog' : 'dialog';
@endphp

<div
    id="{{ $id }}"
    class="modal modal--{{ $size }}"
    role="{{ $roleAttr }}"
    aria-modal="true"
    aria-hidden="true"
    aria-labelledby="{{ $id }}-title"
    data-critical="{{ $critical ? 'true' : 'false' }}"
>
    <div class="modal__dialog">
        <header class="modal__header">
            <h2 id="{{ $id }}-title" class="modal__title">{{ $title }}</h2>
            @unless ($critical)
                <button
                    type="button"
                    class="modal__close"
                    data-modal-close
                    aria-label="Tutup modal {{ $title }}"
                >
                    &times;
                </button>
            @endunless
        </header>

        <div class="modal__body">
            {{ $slot }}
        </div>

        @isset($footer)
            <footer class="modal__footer">
                {{ $footer }}
            </footer>
        @endisset
    </div>
</div>
