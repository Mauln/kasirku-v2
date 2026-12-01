@props([
    'name',
    'label' => null,
    'type' => 'text',
    'id' => null,
    'value' => '',
    'placeholder' => '',
    'required' => false,
    'readonly' => false,
    'disabled' => false,
    'error' => null,
    'hint' => null,
])

@php
    $inputId = $id ?? 'field-' . str_replace(['[', ']', '.'], '-', $name);
    $errorId = $inputId . '-error';
@endphp

<div class="field {{ $error ? 'field--error' : '' }}">
    @if ($label)
        <label class="field__label" for="{{ $inputId }}">
            {{ $label }}
            @if ($required)
                <span class="field__required" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    @if ($type === 'textarea')
        <textarea
            id="{{ $inputId }}"
            name="{{ $name }}"
            placeholder="{{ $placeholder }}"
            @required($required)
            @readonly($readonly)
            @disabled($disabled)
            @if ($required) aria-required="true" @endif
            @if ($error) aria-invalid="true" aria-describedby="{{ $errorId }}" @endif
            {{ $attributes->merge(['class' => 'field__textarea']) }}
        >{{ old($name, $value) }}</textarea>
    @elseif ($type === 'select')
        <select
            id="{{ $inputId }}"
            name="{{ $name }}"
            @required($required)
            @disabled($disabled)
            @if ($required) aria-required="true" @endif
            @if ($error) aria-invalid="true" aria-describedby="{{ $errorId }}" @endif
            {{ $attributes->merge(['class' => 'field__select']) }}
        >
            {{ $slot }}
        </select>
    @else
        <input
            id="{{ $inputId }}"
            name="{{ $name }}"
            type="{{ $type }}"
            value="{{ old($name, $value) }}"
            placeholder="{{ $placeholder }}"
            @required($required)
            @readonly($readonly)
            @disabled($disabled)
            @if ($required) aria-required="true" @endif
            @if ($error) aria-invalid="true" aria-describedby="{{ $errorId }}" @endif
            {{ $attributes->merge(['class' => 'field__control']) }}
        >
    @endif

    @if ($error)
        <p id="{{ $errorId }}" class="field__error" role="alert">{{ $error }}</p>
    @elseif ($hint)
        <p class="field__hint">{{ $hint }}</p>
    @endif
</div>
