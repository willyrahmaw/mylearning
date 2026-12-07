<x-app-shell :title="'Pratinjau Siswa: ' . $lesson->title" :breadcrumbs="[
    ['label' => 'Kursus', 'url' => route('teacher.courses.index')],
    ['label' => $course->title, 'url' => route('teacher.courses.show', $course)],
    ['label' => 'Editor: ' . $lesson->title, 'url' => route('teacher.lessons.edit', [$course, $lesson])],
    ['label' => 'Pratinjau Layar Siswa'],
]">
    <x-alert variant="info" title="Mode Pratinjau Tampilan Siswa (Student Reading View)">
        Halaman ini menampilkan materi, formula KaTeX/mhchem, Aksara Jawa Unicode, dan video YouTube persis sebagaimana terlihat oleh siswa Kelas {{ $course->schoolClass?->name }}.
    </x-alert>

    <div class="mt-4">
        <x-page-header
            :eyebrow="$course->subject?->code . ' • BAB ' . ($lesson->chapter?->sort_order ?? 1) . ': ' . strtoupper($lesson->chapter?->title ?? '')"
            :title="$lesson->title"
            :description="$lesson->learning_objectives"
        >
            <x-slot:actions>
                <x-button :href="route('teacher.lessons.edit', [$course, $lesson])" variant="primary" icon="edit-3">
                    Kembali ke Studio Editor
                </x-button>
                <x-button :href="route('teacher.courses.show', $course)" variant="secondary" icon="list">
                    Daftar Kurikulum
                </x-button>
            </x-slot:actions>
        </x-page-header>
    </div>

    <div class="lesson-viewer-layout">
        <article class="lesson-reader-card">
            <div class="lesson-reader-card__meta">
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge variant="primary">{{ $course->subject?->typeLabel() }}</x-badge>
                    <x-badge :variant="$lesson->status === 'published' ? 'success' : 'warning'">
                        {{ $lesson->status === 'published' ? 'Published' : 'Draft' }}
                    </x-badge>
                    <x-badge variant="neutral">Estimasi {{ $lesson->estimated_duration_minutes }} Menit</x-badge>
                </div>
                <span class="text-caption text-muted">Revisi v{{ $lesson->content?->version ?? 1 }}</span>
            </div>

            @if ($lesson->learning_objectives)
                <div class="lesson-reader-card__objectives">
                    <div class="text-caption font-bold text-primary-700">TUJUAN PEMBELAJARAN SUBBAB INI</div>
                    <div class="text-small">{{ $lesson->learning_objectives }}</div>
                </div>
            @endif

            @if ($lesson->videos->isNotEmpty())
                <div class="flex flex-col gap-4">
                    @foreach ($lesson->videos as $video)
                        <x-youtube-player :video="$video" />
                    @endforeach
                </div>
            @endif

            <x-content-renderer
                :html="$lesson->content?->rendered_html ?? ''"
                :json="$lesson->content?->content_json"
                :fullWidth="true"
            />

            @if ($lesson->attachments->isNotEmpty())
                <div class="pt-6 border-t border-border">
                    <h3 class="text-h3 mb-3">Modul & Lampiran Pembelajaran</h3>
                    <div class="row-list">
                        @foreach ($lesson->attachments as $att)
                            <div class="row-list__item">
                                <div>
                                    <div class="font-semibold">{{ $att->title }}</div>
                                    <div class="text-caption text-muted">{{ $att->file_name }} • {{ $att->formattedSize() }}</div>
                                </div>
                                <x-badge variant="primary">Siap Diunduh Siswa</x-badge>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="lesson-reader-card__footer">
                <x-button :href="route('teacher.courses.show', $course)" variant="secondary" icon="arrow-left">
                    Kembali ke Daftar Bab
                </x-button>
                <x-button :href="route('teacher.lessons.edit', [$course, $lesson])" variant="primary" icon="edit-3">
                    Edit Materi Ini di Studio
                </x-button>
            </div>
        </article>

        <x-lesson-nav :course="$course" :currentLesson="$lesson" :previewMode="true" />
    </div>
</x-app-shell>
