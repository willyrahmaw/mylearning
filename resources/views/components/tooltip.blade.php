@props([
    'text' => '',
])
<span title="{{ $text }}" {{ $attributes }}>
    {{ $slot }}
</span>

