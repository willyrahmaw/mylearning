@props([
    'items' => [],
])
<div class="stat-strip" data-aos="fade-up">
    @foreach ($items as $item)
        <div class="stat-strip__item">
            <span class="stat-strip__label">{{ $item['label'] }}</span>
            <span class="stat-strip__value">{{ $item['value'] }}</span>
            @if (!empty($item['meta']))
                <span class="stat-strip__meta">{{ $item['meta'] }}</span>
            @endif
        </div>
    @endforeach
    {{ $slot }}
</div>

