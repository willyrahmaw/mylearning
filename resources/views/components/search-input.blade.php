@props([
    'name' => 'search',
    'placeholder' => 'Ketik kata kunci pencarian...',
    'value' => '',
])
<div class="filter-bar__search">
    <i data-lucide="search" class="filter-bar__search-icon"></i>
    <input
        type="search"
        name="{{ $name }}"
        value="{{ $value }}"
        placeholder="{{ $placeholder }}"
        class="form-input filter-bar__search-input"
    >
</div>

