@props([
    'name' => '',
    'value' => '1',
    'checked' => false,
    'label' => '',
])
<label class="form-check">
    <input
        type="checkbox"
        name="{{ $name }}"
        value="{{ $value }}"
        @checked(old($name, $checked))
        {{ $attributes->merge(['class' => 'form-check__input']) }}
    >
    <span>{{ $label ?: $slot }}</span>
</label>

