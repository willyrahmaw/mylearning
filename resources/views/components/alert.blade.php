@props([
    'variant' => 'info',
    'title' => null,
])
@php
    $icon = match ($variant) {
        'success' => 'check-circle-2',
        'warning' => 'alert-triangle',
        'danger' => 'alert-octagon',
        default => 'info',
    };
@endphp
<div {{ $attributes->merge(['class' => "alert alert--{$variant}"]) }} role="alert">
    <i data-lucide="{{ $icon }}" class="btn__icon"></i>
    <div>
        @if ($title)
            <div class="font-semibold">{{ $title }}</div>
        @endif
        <div>{{ $slot }}</div>
    </div>
</div>

