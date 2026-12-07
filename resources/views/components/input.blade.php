@props([
    'name' => '',
    'type' => 'text',
    'value' => '',
    'label' => null,
    'hint' => null,
    'required' => false,
])
@if ($label)
    <x-form-group :label="$label" :name="$name" :hint="$hint" :required="$required">
        @if ($type === 'password')
            <div class="password-input-wrap">
                <input
                    type="password"
                    id="{{ $name }}"
                    name="{{ $name }}"
                    value="{{ old($name, $value) }}"
                    @required($required)
                    {{ $attributes->merge(['class' => 'form-input ' . ($errors->has($name) ? 'form-input--error' : '')]) }}
                >
                <button
                    type="button"
                    class="password-toggle-btn"
                    data-password-toggle
                    aria-label="Tampilkan kata sandi"
                    title="Tampilkan kata sandi"
                >
                    <i data-lucide="eye" class="w-4 h-4"></i>
                </button>
            </div>
        @else
            <input
                type="{{ $type }}"
                id="{{ $name }}"
                name="{{ $name }}"
                value="{{ old($name, $value) }}"
                @required($required)
                {{ $attributes->merge(['class' => 'form-input ' . ($errors->has($name) ? 'form-input--error' : '')]) }}
            >
        @endif
    </x-form-group>
@else
    @if ($type === 'password')
        <div class="password-input-wrap">
            <input
                type="password"
                id="{{ $name }}"
                name="{{ $name }}"
                value="{{ old($name, $value) }}"
                @required($required)
                {{ $attributes->merge(['class' => 'form-input ' . ($errors->has($name) ? 'form-input--error' : '')]) }}
            >
            <button
                type="button"
                class="password-toggle-btn"
                data-password-toggle
                aria-label="Tampilkan kata sandi"
                title="Tampilkan kata sandi"
            >
                <i data-lucide="eye" class="w-4 h-4"></i>
            </button>
        </div>
    @else
        <input
            type="{{ $type }}"
            id="{{ $name }}"
            name="{{ $name }}"
            value="{{ old($name, $value) }}"
            @required($required)
            {{ $attributes->merge(['class' => 'form-input ' . ($errors->has($name) ? 'form-input--error' : '')]) }}
        >
    @endif
@endif
