@props([
    'name' => '',
    'value' => '',
    'label' => null,
    'hint' => null,
    'rows' => 4,
    'required' => false,
])
@if ($label)
    <x-form-group :label="$label" :name="$name" :hint="$hint" :required="$required">
        <textarea
            id="{{ $name }}"
            name="{{ $name }}"
            rows="{{ $rows }}"
            @required($required)
            {{ $attributes->merge(['class' => 'form-textarea ' . ($errors->has($name) ? 'form-textarea--error' : '')]) }}
        >{{ old($name, $value) }}</textarea>
    </x-form-group>
@else
    <textarea
        id="{{ $name }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @required($required)
        {{ $attributes->merge(['class' => 'form-textarea ' . ($errors->has($name) ? 'form-textarea--error' : '')]) }}
    >{{ old($name, $value) }}</textarea>
@endif

