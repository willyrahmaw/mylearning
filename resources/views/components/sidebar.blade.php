@php
    $user = auth()->user();
    $roleSlug = $user?->roleSlug() ?? 'student';
    $roleKey = ($user && $user->isStudent()) ? 'student' : $roleSlug;
    $groups = config("navigation.roles.{$roleSlug}") ?? config("navigation.roles.{$roleKey}", []);
    $schoolName = match ($user?->educationLevel()) {
        'sd' => 'LMS SD Digital Nusantara',
        'smp' => 'LMS SMP Digital Nusantara',
        'sma' => 'LMS SMA Digital Nusantara',
        default => config('navigation.school_name', 'Digital Learning Platform'),
    };

    // Compute dynamic badge counters
    $badges = [];
    if ($user && $user->isTeacher()) {
        $badges['pending_submissions'] = \App\Models\AssignmentSubmission::whereHas('assignment.course', fn ($q) => $q->where('teacher_id', $user->id))
            ->where('status', 'submitted')
            ->count();
    } elseif ($user && $user->isStudent()) {
        $enrolledClassIds = $user->enrollments()->where('status', 'active')->pluck('class_id');
        $badges['student_pending_assignments'] = \App\Models\Assignment::whereHas('course', fn ($q) => $q->whereIn('class_id', $enrolledClassIds))
            ->where('status', 'published')
            ->whereDoesntHave('submissions', fn ($q) => $q->where('student_id', $user->id))
            ->count();
    }
@endphp

<aside class="sidebar" aria-label="Navigasi Utama">
    <div class="sidebar__brand">
        <div class="sidebar__logo" aria-hidden="true">
            <i data-lucide="graduation-cap" class="sidebar__icon"></i>
        </div>
        <div class="sidebar__brand-text">
            <div class="sidebar__brand-title">{{ config('app.name', 'MyLearning LMS') }}</div>
            <div class="sidebar__brand-subtitle">{{ $schoolName }}</div>
        </div>
    </div>

    <nav class="sidebar__nav">
        @foreach ($groups as $group)
            @php
                $visibleItems = collect($group['items'] ?? [])->filter(function ($item) use ($user) {
                    if (empty($item['permission'])) {
                        return true;
                    }
                    return $user && $user->hasPermission($item['permission']);
                });
            @endphp

            @if ($visibleItems->isNotEmpty())
                <div class="sidebar__group">
                    <div class="sidebar__group-label">{{ $group['group'] }}</div>
                    @foreach ($visibleItems as $item)
                        @php
                            $patterns = $item['active_patterns'] ?? (!empty($item['route']) ? [$item['route']] : []);
                            $isActive = false;
                            foreach ($patterns as $pattern) {
                                if (request()->routeIs($pattern)) {
                                    $isActive = true;
                                    break;
                                }
                            }
                            $badgeCount = !empty($item['badge_key']) ? ($badges[$item['badge_key']] ?? 0) : 0;
                            $children = $item['children'] ?? [];
                        @endphp
                        @if (!empty($children))
                            <div class="sidebar__accordion {{ $isActive ? 'sidebar__accordion--open' : '' }}" data-sidebar-accordion>
                                <button type="button"
                                        class="sidebar__item {{ $isActive ? 'sidebar__item--active' : '' }}"
                                        data-sidebar-accordion-trigger
                                        title="{{ $item['label'] }}">
                                    <i data-lucide="{{ $item['icon'] }}" class="sidebar__icon"></i>
                                    <span class="sidebar__label">{{ $item['label'] }}</span>
                                    <i data-lucide="chevron-down" class="sidebar__chevron"></i>
                                </button>
                                <div class="sidebar__submenu" data-sidebar-submenu>
                                    @foreach ($children as $child)
                                        @php
                                            $childActive = !empty($child['route']) && request()->routeIs($child['route']);
                                        @endphp
                                        <a href="{{ route($child['route']) }}"
                                           class="sidebar__subitem {{ $childActive ? 'sidebar__subitem--active' : '' }}">
                                            <span>{{ $child['label'] }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <a href="{{ route($item['route']) }}"
                               class="sidebar__item {{ $isActive ? 'sidebar__item--active' : '' }}"
                               title="{{ $item['label'] }}">
                                <i data-lucide="{{ $item['icon'] }}" class="sidebar__icon"></i>
                                <span class="sidebar__label">{{ $item['label'] }}</span>
                                @if ($badgeCount > 0)
                                    <span class="sidebar__badge">{{ $badgeCount }}</span>
                                @endif
                            </a>
                        @endif
                    @endforeach
                </div>
            @endif
        @endforeach
    </nav>
</aside>

