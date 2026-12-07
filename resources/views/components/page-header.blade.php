@props([
    'eyebrow' => null,
    'title' => '',
    'description' => null,
])
<header class="page-header" data-aos="fade-up">
    <div class="page-header__main">
        @if ($eyebrow)
            <div class="page-header__eyebrow">{{ $eyebrow }}</div>
        @endif
        <h1 class="page-header__title">{{ $title }}</h1>
        @if ($description)
            <p class="page-header__description">{{ $description }}</p>
        @endif
    </div>

    @if (isset($actions) && !$actions->isEmpty())
        <div class="page-header__actions">
            {{ $actions }}
        </div>
    @endif
</header>

