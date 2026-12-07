@php
    $totalMinutes = $course->chapters->flatMap->lessons->sum('estimated_duration_minutes');
    $hours = floor($totalMinutes / 60);
    $mins = $totalMinutes % 60;
    $durationLabel = $hours > 0 ? "{$hours} Jam {$mins} Menit" : "{$mins} Menit";
    $totalLessons = $course->chapters->flatMap->lessons->count();
    $uniqueQuizzes = $course->quizzes->unique('title');
    $uniqueAssignments = $course->assignments->unique('title');
    $totalQuizzes = $uniqueQuizzes->count();
    $totalAssignments = $uniqueAssignments->count();

    // Cari subbab yang belum selesai untuk pintasan belajar cepat
    $firstUncompleted = $course->chapters->flatMap->lessons->first(fn ($l) => ($progressMap[$l->id] ?? 'not_started') !== 'completed');
@endphp

<x-app-shell :title="$course->title" :breadcrumbs="[
    ['label' => 'Jelajah Kursus', 'url' => route('student.courses.index')],
    ['label' => $course->title],
]">
    {{-- Editorial Page Header --}}
    <x-page-header
        :eyebrow="($course->subject?->code ?? 'KURSUS') . ' • KELAS ' . ($course->schoolClass?->name ?? 'UMUM') . ' • ' . strtoupper($course->educationLevelLabel())"
        :title="$course->title"
        :description="$course->description"
    >
        <x-slot:actions>
            <div class="flex items-center gap-3">
                <div class="text-right">
                    <div class="text-caption text-muted">Instruktur Pengampu</div>
                    <div class="font-bold text-body">{{ $course->teacher?->name ?? '-' }}</div>
                </div>
                <x-avatar :name="$course->teacher?->name ?? 'G'" size="md" />
            </div>
        </x-slot:actions>
    </x-page-header>

    {{-- Strip Metrik Kursus Terstruktur --}}
    <x-stat-strip :items="[
        ['label' => 'Estimasi Waktu Belajar', 'value' => $durationLabel, 'meta' => 'Total durasi seluruh subbab'],
        ['label' => 'Struktur Kurikulum', 'value' => $course->chapters->count() . ' Bab', 'meta' => $totalLessons . ' Subbab materi aktif'],
        ['label' => 'Kuis Evaluasi', 'value' => $totalQuizzes . ' Sesi', 'meta' => 'Ujian formatif terintegrasi'],
        ['label' => 'Tugas Terjadwal', 'value' => $totalAssignments . ' Tugas', 'meta' => 'Latihan terstruktur mandiri'],
    ]" />

    <div class="split-layout">
        {{-- Kolom Kiri: Silabus & Alur Pembelajaran Visual --}}
        <div class="split-layout__main">
            <div class="mb-6">
                <h2 class="text-h2 font-bold text-text">Silabus & Alur Pembelajaran</h2>
                <p class="text-small text-muted mt-1">Pelajari setiap subbab secara berurutan, tonton video penjelasan, dan tuntaskan lembar latihan.</p>
            </div>

            @forelse ($course->chapters as $chapter)
                    @php
                        $cleanChapterTitle = preg_replace('/^Bab\s+\d+:\s*/i', '', $chapter->title);
                        $cleanChapterTitle = preg_replace('/^Bab\s+\d+\s*[-–—]\s*/i', '', $cleanChapterTitle);
                    @endphp
                    <div class="surface-panel mb-8">
                        <div class="pb-5 mb-8 border-b border-border">
                            <span class="text-caption font-bold text-text uppercase tracking-wider">BAB {{ $chapter->sort_order }}</span>
                            <div class="flex items-start justify-between gap-4 mt-2">
                                <h3 class="text-h3 font-bold text-text leading-snug">{{ $cleanChapterTitle }}</h3>
                                <x-badge variant="neutral" class="shrink-0">{{ $chapter->lessons->count() }} Subbab</x-badge>
                            </div>
                            @if ($chapter->description)
                                <p class="text-small text-muted mt-2.5 leading-relaxed">{{ $chapter->description }}</p>
                            @endif
                        </div>

                        <div class="curriculum-roadmap">
                            @foreach ($chapter->lessons as $lesson)
                                @php
                                    $status = $progressMap[$lesson->id] ?? 'not_started';
                                    $cleanLessonTitle = preg_replace('/^\d+\.\d+[\.\s]*/', '', $lesson->title);
                                @endphp
                                <div class="roadmap-step roadmap-step--{{ $status }}">
                                    <div class="roadmap-step__indicator">
                                        @if ($status === 'completed')
                                            <i data-lucide="check" class="roadmap-step__icon"></i>
                                        @elseif ($status === 'in_progress')
                                            <i data-lucide="play" class="roadmap-step__icon"></i>
                                        @else
                                            <span class="roadmap-step__dot"></span>
                                        @endif
                                    </div>

                                    <div class="roadmap-step__content">
                                        <div class="flex items-start justify-between gap-8">
                                            <div class="min-w-0 flex-1">
                                                <a href="{{ route('student.lessons.show', [$course, $lesson]) }}" class="roadmap-step__title">
                                                    {{ $chapter->sort_order }}.{{ $lesson->sort_order }} {{ $cleanLessonTitle }}
                                                </a>
                                                @if ($lesson->learning_objectives)
                                                    <p class="text-small text-muted mt-2.5 leading-relaxed">{{ $lesson->learning_objectives }}</p>
                                                @endif
                                                <div class="flex flex-wrap items-center gap-2.5 mt-4">
                                                    <x-badge variant="neutral">±{{ $lesson->estimated_duration_minutes }} Mnt</x-badge>
                                                    @if ($lesson->videos->isNotEmpty())
                                                        <x-badge variant="info">Video YouTube</x-badge>
                                                    @endif
                                                    @if ($lesson->attachments->isNotEmpty())
                                                        <x-badge variant="primary">{{ $lesson->attachments->count() }} Modul File</x-badge>
                                                    @endif
                                                </div>
                                            </div>

                                            <div class="shrink-0 pt-0.5">
                                                <x-button :href="route('student.lessons.show', [$course, $lesson])" :variant="$status === 'completed' ? 'secondary' : 'primary'" size="sm">
                                                    {{ $status === 'completed' ? 'Pelajari Ulang' : ($status === 'in_progress' ? 'Lanjutkan' : 'Mulai Subbab') }}
                                                </x-button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
            @empty
                <x-empty-state
                    title="Silabus Sedang Disiapkan"
                    description="Instruktur sedang menyusun struktur bab dan subbab materi untuk kursus ini."
                />
            @endforelse
        </div>

        {{-- Kolom Kanan: Progres Kursus, Capaian, & Agenda Khusus --}}
        <aside class="split-layout__aside">
            {{-- Panel 1: Progres Penguasaan Kursus --}}
            <div class="surface-panel">
                <div class="flex items-center justify-between pb-3 mb-4 border-b border-border">
                    <h3 class="text-h3 font-bold">Progres Penguasaan</h3>
                    <span class="text-caption font-bold text-primary-700">{{ $progressStats['percent'] }}%</span>
                </div>

                <div class="mb-3">
                    <x-progress-bar :value="$progressStats['percent']" :showValue="false" variant="success" />
                </div>
                <p class="text-small text-muted mb-4">
                    {{ $progressStats['completed_lessons'] }} dari {{ $progressStats['total_lessons'] }} subbab telah Anda selesaikan.
                </p>

                @if ($firstUncompleted)
                    <div class="pt-3 border-t border-border">
                        <x-button :href="route('student.lessons.show', [$course, $firstUncompleted])" variant="primary" size="md" icon="play" class="w-full">
                            {{ isset($progressMap[$firstUncompleted->id]) && $progressMap[$firstUncompleted->id] === 'in_progress' ? 'Lanjutkan Belajar Subbab' : 'Mulai Belajar Sekarang' }}
                        </x-button>
                    </div>
                @elseif ($progressStats['percent'] >= 100)
                    <div class="pt-3 border-t border-border">
                        <x-button :href="route('student.certificates.index')" variant="primary" size="md" icon="award" class="w-full">
                            Klaim Sertifikat Kursus
                        </x-button>
                    </div>
                @endif
            </div>

            {{-- Panel 2: Evaluasi & Tugas Kursus Ini --}}
            @if ($uniqueAssignments->isNotEmpty() || $uniqueQuizzes->isNotEmpty())
                <div class="surface-panel">
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-border">
                        <h3 class="text-h3 font-bold flex items-center gap-2">
                            <i data-lucide="check-square" class="w-5 h-5 text-primary-600"></i>
                            Evaluasi Kursus
                        </h3>
                        <span class="text-caption font-semibold text-muted">
                            {{ $totalAssignments + $totalQuizzes }} Kegiatan
                        </span>
                    </div>

                    <div class="row-list">
                        @foreach ($uniqueAssignments as $asg)
                            <div class="row-list__item">
                                <div class="min-w-0 pr-2">
                                    <div class="text-small font-semibold text-text truncate">{{ $asg->title }}</div>
                                    <div class="text-caption text-muted mt-0.5">
                                        Tugas &bull; Batas: {{ $asg->due_at?->format('d M, H:i') ?? 'Tanpa Batas' }}
                                    </div>
                                </div>
                                <x-button :href="route('student.assignments.show', $asg)" variant="secondary" size="sm">
                                    Lihat
                                </x-button>
                            </div>
                        @endforeach

                        @foreach ($uniqueQuizzes as $qz)
                            <div class="row-list__item">
                                <div class="min-w-0 pr-2">
                                    <div class="text-small font-semibold text-text truncate">{{ $qz->title }}</div>
                                    <div class="text-caption text-muted mt-0.5">
                                        Kuis &bull; {{ $qz->duration_minutes }} Menit
                                    </div>
                                </div>
                                <x-button :href="route('student.quizzes.show', $qz)" variant="secondary" size="sm">
                                    Buka
                                </x-button>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Panel 3: Target Capaian Pembelajaran --}}
            @if (is_array($course->learning_objectives) && !empty($course->learning_objectives))
                <div class="surface-panel">
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-border">
                        <h3 class="text-h3 font-bold flex items-center gap-2">
                            <i data-lucide="target" class="w-5 h-5 text-primary-600"></i>
                            Target Capaian
                        </h3>
                        <span class="text-caption font-semibold text-muted">{{ count($course->learning_objectives) }} Poin</span>
                    </div>
                    <ul class="learning-content__list text-small">
                        @foreach ($course->learning_objectives as $obj)
                            <li>{{ $obj }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </aside>
    </div>
</x-app-shell>
