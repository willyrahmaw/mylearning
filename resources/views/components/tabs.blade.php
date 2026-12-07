@props([
    'tabs' => [],
    'active' => null,
])
@php
    $defaultTab = $active ?? (array_key_first($tabs) ?: 'tab-1');
@endphp
<div class="tabs" data-tabs>
    <div class="tabs__list" role="tablist">
        @foreach ($tabs as $key => $label)
            <button
                type="button"
                role="tab"
                data-tab-target="{{ $key }}"
                class="tabs__trigger {{ $key === $defaultTab ? 'tabs__trigger--active' : '' }}"
            >
                {{ $label }}
            </button>
        @endforeach
    </div>
    <div class="tabs__content">
        {{ $slot }}
    </div>
</div>

