@props([
    'name' => '',
    'options' => [],
    'selected' => null,
    'placeholder' => null,
    'label' => null,
    'hint' => null,
    'required' => false,
    'searchable' => true,
])
@php
    $currentValue = (string) old($name, $selected);
    $isSearchable = ($searchable !== false) && ($attributes->get('searchable') !== 'false') && ($attributes->get('data-searchable') !== 'false');
@endphp
@if ($label)
    <x-form-group :label="$label" :name="$name" :hint="$hint" :required="$required">
        <select
            id="{{ $name }}"
            name="{{ $name }}"
            @required($required)
            data-searchable="{{ $isSearchable ? 'true' : 'false' }}"
            {{ $attributes->merge(['class' => 'form-select ' . ($errors->has($name) ? 'form-select--error' : '')]) }}
        >
            @if ($placeholder)
                <option value="">{{ $placeholder }}</option>
            @endif
            @foreach ($options as $val => $text)
                <option value="{{ $val }}" @selected((string) $val === $currentValue)>{{ $text }}</option>
            @endforeach
            {{ $slot }}
        </select>
    </x-form-group>
@else
    <select
        id="{{ $name }}"
        name="{{ $name }}"
        @required($required)
        data-searchable="{{ $isSearchable ? 'true' : 'false' }}"
        {{ $attributes->merge(['class' => 'form-select ' . ($errors->has($name) ? 'form-select--error' : '')]) }}
    >
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $val => $text)
            <option value="{{ $val }}" @selected((string) $val === $currentValue)>{{ $text }}</option>
        @endforeach
        {{ $slot }}
    </select>
@endif
