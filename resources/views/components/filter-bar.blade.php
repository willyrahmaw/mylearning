@props([
    'action' => '',
    'searchPlaceholder' => 'Cari data...',
    'searchValue' => request('search', ''),
])
<form method="GET" action="{{ $action }}" {{ $attributes->merge(['class' => 'filter-bar']) }} data-server-table-form>
    <x-search-input :placeholder="$searchPlaceholder" :value="$searchValue" />
    <div class="filter-bar__controls">
        {{ $slot }}
        <x-button type="submit" variant="secondary" size="sm" icon="sliders-horizontal">Terapkan</x-button>
        @if (request()->hasAny(['search', 'role', 'status', 'subject_id', 'subject_type', 'class_id', 'grade_level', 'education_level', 'question_type', 'difficulty', 'quiz_type']))
            <x-button :href="$action" variant="ghost" size="sm" icon="rotate-ccw">Reset</x-button>
        @endif
    </div>
</form>

