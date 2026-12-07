@props([
    'items' => [],
])
<nav class="breadcrumb" aria-label="Breadcrumb">
    <span class="breadcrumb__item">
        <i data-lucide="home" class="btn__icon"></i>
    </span>
    @foreach ($items as $item)
        <span class="breadcrumb__item">
            <i data-lucide="chevron-right" class="btn__icon"></i>
            @if (!empty($item['url']) && !$loop->last)
                <a href="{{ $item['url'] }}" class="breadcrumb__link">{{ $item['label'] }}</a>
            @else
                <span class="breadcrumb__current">{{ $item['label'] }}</span>
            @endif
        </span>
    @endforeach
</nav>

