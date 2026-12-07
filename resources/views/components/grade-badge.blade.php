@props([
    'score' => 0,
    'letter' => null,
])
@php
    $num = (float) $score;
    $variant = $num >= 80 ? 'badge--success' : ($num >= 68 ? 'badge--primary' : ($num > 0 ? 'badge--warning' : 'badge--neutral'));
@endphp
<span class="grade-badge {{ $variant }}">
    {{ number_format($num, 1) }}{{ $letter ? " ({$letter})" : '' }}
</span>

