@props([
    'steps' => [],
    'current' => 1,
])
<div class="stepper">
    @foreach ($steps as $idx => $stepLabel)
        @php
            $stepNum = $idx + 1;
        @endphp
        <div class="stepper__step {{ $stepNum <= $current ? 'stepper__step--active' : '' }}">
            <x-badge :variant="$stepNum <= $current ? 'primary' : 'neutral'">{{ $stepNum }}</x-badge>
            <span>{{ $stepLabel }}</span>
        </div>
    @endforeach
</div>

