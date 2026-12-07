@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
    'icon' => null,
    'loading' => false,
])
@php
    $classes = "btn btn--{$variant} btn--{$size}";
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)
            <i data-lucide="{{ $icon }}" class="btn__icon"></i>
        @endif
        <span>{{ $slot }}</span>
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }} @disabled($loading)>
        @if ($loading)
            <i data-lucide="loader-2" class="btn__icon"></i>
        @elseif ($icon)
            <i data-lucide="{{ $icon }}" class="btn__icon"></i>
        @endif
        <span>{{ $slot }}</span>
    </button>
@endif

