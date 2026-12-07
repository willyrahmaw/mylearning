@props([
    'latex' => '',
    'caption' => null,
    'chemistry' => false,
])
<figure class="learning-formula {{ $chemistry ? 'learning-formula--chemistry' : 'learning-formula--math' }}">
    <div class="learning-formula__expression">\[{{ $latex }}\]</div>
    @if ($caption)
        <figcaption class="learning-formula__caption">{{ $caption }}</figcaption>
    @endif
</figure>

