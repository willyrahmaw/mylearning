@props([
    'label' => 'Menu',
    'icon' => 'more-horizontal',
    'searchable' => false,
    'searchPlaceholder' => 'Cari menu...',
])
<div class="dropdown" @if($searchable) data-searchable="true" @endif>
    <button type="button" class="btn btn--secondary btn--sm" data-dropdown-toggle>
        @if ($icon)
            <i data-lucide="{{ $icon }}" class="btn__icon"></i>
        @endif
        <span>{{ $label }}</span>
    </button>
    <div class="dropdown__menu">
        @if ($searchable)
            <div class="dropdown__search-wrap">
                <i data-lucide="search" class="dropdown__search-icon"></i>
                <input
                    type="text"
                    class="dropdown__search-input"
                    data-dropdown-search
                    placeholder="{{ $searchPlaceholder }}"
                    autocomplete="off"
                >
            </div>
        @endif
        {{ $slot }}
    </div>
</div>
