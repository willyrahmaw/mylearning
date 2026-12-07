@props([
    'title' => null,
    'subtitle' => null,
])
<section {{ $attributes->merge(['class' => 'page-section']) }}>
    @if ($title || isset($actions))
        <div class="page-section__header">
            <div>
                @if ($title)
                    <h2 class="page-section__title">{{ $title }}</h2>
                @endif
                @if ($subtitle)
                    <p class="page-section__subtitle">{{ $subtitle }}</p>
                @endif
            </div>
            @if (isset($actions))
                <div class="page-header__actions">
                    {{ $actions }}
                </div>
            @endif
        </div>
    @endif

    {{ $slot }}
</section>

