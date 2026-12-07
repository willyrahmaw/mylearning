@props([
    'name' => '',
    'checked' => false,
    'label' => '',
])
<label class="form-check">
    <input
        type="checkbox"
        role="switch"
        name="{{ $name }}"
        value="1"
        @checked(old($name, $checked))
        {{ $attributes->merge(['class' => 'form-check__input']) }}
    >
    <span>{{ $label ?: $slot }}</span>
</label>

