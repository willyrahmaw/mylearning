@props([
    'name' => 'User',
    'size' => 'md',
])
@php
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $initials = mb_strtoupper((isset($parts[0]) ? mb_substr($parts[0], 0, 1) : 'U') . (isset($parts[1]) ? mb_substr($parts[1], 0, 1) : ''));
    $sizeClass = $size !== 'md' ? "avatar--{$size}" : '';
@endphp
<span {{ $attributes->merge(['class' => "avatar {$sizeClass}"]) }} title="{{ $name }}">
    {{ $initials }}
</span>

