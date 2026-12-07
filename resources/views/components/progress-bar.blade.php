@props([
    'value' => 0,
    'label' => null,
    'variant' => 'primary',
    'showValue' => true,
])
@php
    $clamped = max(0, min(100, (int) $value));
    $stepped = (int) (round($clamped / 5) * 5);
    $widthClass = "w-pct-{$stepped}";
    $variantClass = $variant === 'success' ? 'progress__bar--success' : '';
@endphp
<div class="progress">
    @if ($label || $showValue)
        <div class="progress__header">
            <span>{{ $label }}</span>
            @if ($showValue)
                <span>{{ $clamped }}%</span>
            @endif
        </div>
    @endif
    <div class="progress__track" role="progressbar" aria-valuenow="{{ $clamped }}" aria-valuemin="0" aria-valuemax="100">
        <div class="progress__bar {{ $variantClass }} {{ $widthClass }}"></div>
    </div>
</div>

