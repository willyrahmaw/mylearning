@props([
    'course' => null,
    'currentLesson' => null,
    'progressMap' => [],
    'previewMode' => false,
])
@php
    $allCourseLessons = $course ? $course->chapters->flatMap(fn ($c) => $c->lessons) : collect();
    $totalLessonsCount = $allCourseLessons->count();
    $completedLessonsCount = collect($progressMap)->filter(fn ($st) => $st === 'completed')->count();
    $completionPercent = $totalLessonsCount > 0 ? round(($completedLessonsCount / $totalLessonsCount) * 100) : 0;
@endphp
<aside class="lesson-nav-sticky" aria-label="Daftar Bab & Materi">
    <div class="lesson-nav__header">
        <div class="flex items-center justify-between gap-2">
            <span class="text-caption font-bold text-primary-600">DAFTAR BAB & SUBBAB</span>
            <x-badge variant="neutral">{{ $totalLessonsCount }} Materi</x-badge>
        </div>
        <div class="font-bold text-small">{{ $course?->title ?? 'Struktur Materi' }}</div>
        @if (!$previewMode && $totalLessonsCount > 0)
            <x-progress-bar
                :value="$completionPercent"
                :label="$completedLessonsCount . ' / ' . $totalLessonsCount . ' Selesai (' . $completionPercent . '%)'"
                variant="success"
            />
        @endif
    </div>

    @if ($course)
        @foreach ($course->chapters as $chapter)
            <div class="lesson-nav__group">
                <div class="lesson-nav__chapter">
                    BAB {{ $chapter->sort_order }}: {{ $chapter->title }}
                </div>
                @foreach ($chapter->lessons as $item)
                    @php
                        $isCurrent = $currentLesson && $currentLesson->id === $item->id;
                        $status = $progressMap[$item->id] ?? 'not_started';
                        $icon = $isCurrent
                            ? 'play-circle'
                            : ($status === 'completed' ? 'check-circle-2' : ($status === 'in_progress' ? 'clock' : 'circle'));
                        $itemUrl = $previewMode
                            ? route('teacher.lessons.preview', [$course, $item])
                            : route('student.lessons.show', [$course, $item]);
                    @endphp
                    <a
                        href="{{ $itemUrl }}"
                        class="lesson-nav__item {{ $isCurrent ? 'lesson-nav__item--active' : '' }} {{ $status === 'completed' ? 'lesson-nav__item--completed' : '' }}"
                    >
                        <i data-lucide="{{ $icon }}" class="lesson-nav__icon"></i>
                        <div class="lesson-nav__item-body">
                            <span>{{ $item->title }}</span>
                            <span class="lesson-nav__item-meta">
                                {{ $item->estimated_duration_minutes }} menit
                                @if ($item->videos && $item->videos->isNotEmpty())
                                    • Video YouTube
                                @endif
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>
        @endforeach
    @endif
</aside>
