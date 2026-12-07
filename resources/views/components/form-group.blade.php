@props([
    'label' => null,
    'name' => null,
    'hint' => null,
    'required' => false,
])
<div {{ $attributes->merge(['class' => 'form-group']) }}>
    @if ($label)
        <label @if ($name) for="{{ $name }}" @endif class="form-group__label">
            <span>{{ $label }}</span>
            @if ($required)
                <span class="form-group__required">*</span>
            @endif
        </label>
    @endif

    {{ $slot }}

    @if ($hint)
        <span class="form-group__hint">{{ $hint }}</span>
    @endif

    @if ($name && $errors->has($name))
        <span class="form-group__error">{{ $errors->first($name) }}</span>
    @endif
</div>

