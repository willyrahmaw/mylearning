@props([
    'name' => '',
    'value' => '',
    'checked' => false,
    'label' => '',
])
<label class="form-check">
    <input
        type="radio"
        name="{{ $name }}"
        value="{{ $value }}"
        @checked($checked)
        {{ $attributes->merge(['class' => 'form-check__input']) }}
    >
    <span>{{ $label ?: $slot }}</span>
</label>

