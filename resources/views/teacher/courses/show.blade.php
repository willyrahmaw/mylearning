@php
    $objectivesText = is_array($course->learning_objectives) ? implode(PHP_EOL, $course->learning_objectives) : '';
    $courseEditPayload = json_encode([
        'subject_id' => $course->subject_id,
        'class_id' => $course->class_id,
        'semester_id' => $course->semester_id,
        'title' => $course->title,
        'description' => $course->description ?? '',
        'learning_objectives' => $objectivesText,
        'status' => $course->status,
    ]);

    $allLessons = $course->chapters->flatMap(fn ($c) => $c->lessons);
    $totalLessons = $allLessons->count();
    $publishedLessons = $allLessons->where('status', 'published')->count();
    $draftLessons = $totalLessons - $publishedLessons;
    $totalVideos = $allLessons->sum(fn ($l) => $l->videos->count());
    $totalAttachments = $allLessons->sum(fn ($l) => $l->attachments->count());
    $totalStudents = $course->schoolClass?->enrollments->count() ?? 0;

    $totalPossibleCompletions = $totalLessons * max(1, $totalStudents);
    $actualCompletions = $allLessons->sum(fn ($l) => $l->progress->where('status', 'completed')->count());
    $completionRate = $totalLessons > 0 && $totalStudents > 0
        ? round(($actualCompletions / $totalPossibleCompletions) * 100)
        : 0;

    $courseStats = [
        [
            'label' => 'Struktur Kurikulum',
            'value' => $course->chapters->count() . ' Bab • ' . $totalLessons . ' Materi',
            'meta' => 'Mode Engine: ' . ($course->subject?->typeLabel() ?? 'Umum'),
        ],
        [
            'label' => 'Status Publikasi Materi',
            'value' => $publishedLessons . ' Tayang',
            'meta' => $draftLessons . ' Materi berstatus Draft',
        ],
        [
            'label' => 'Multimedia & Modul',
            'value' => $totalVideos . ' Video • ' . $totalAttachments . ' File',
            'meta' => 'YouTube Embed & Lampiran PDF/Dokumen',
        ],
        [
            'label' => 'Ketuntasan Baca Siswa',
            'value' => $completionRate . '%',
            'meta' => $totalStudents . ' Siswa Terdaftar di Kelas ' . ($course->schoolClass?->name ?? '-'),
        ],
    ];
@endphp
<x-app-shell :title="$course->title" :breadcrumbs="[['label' => 'Kursus', 'url' => route('teacher.courses.index')], ['label' => $course->title]]">
    <x-page-header
        :eyebrow="$course->subject?->code . ' • ' . $course->subject?->typeLabel() . ' • KELAS ' . $course->schoolClass?->name"
        :title="$course->title"
        :description="$course->description"
    >
        <x-slot:actions>
            <x-button type="button" variant="primary" icon="folder-plus" data-modal-open="modal-create-chapter">
                Tambah Bab Baru
            </x-button>
            <x-button
                type="button"
                variant="secondary"
                icon="settings"
                data-edit-trigger="modal-edit-course"
                :data-edit-action="route('teacher.courses.update', $course)"
                :data-edit-payload="$courseEditPayload"
            >
                Edit Kursus
            </x-button>
            <x-button :href="route('teacher.assignments.index', ['course_id' => $course->id])" variant="secondary" icon="file-check-2">Tugas Kelas</x-button>
            <x-button :href="route('teacher.quizzes.index', ['course_id' => $course->id])" variant="secondary" icon="timer">Kuis & Ujian</x-button>
            <form method="POST" action="{{ route('teacher.courses.destroy', $course) }}" data-confirm="Hapus kursus '{{ $course->title }}' beserta bab dan materi di dalamnya?">
                @csrf
                @method('DELETE')
                <x-button type="submit" variant="danger" size="md" icon="trash-2">Hapus Kursus</x-button>
            </form>
        </x-slot:actions>
    </x-page-header>

    <div class="mb-6">
        <x-stat-strip :items="$courseStats" />
    </div>

    <div class="split-layout">
        <div class="split-layout__main">
            @forelse ($course->chapters as $cIdx => $chapter)
                <div class="surface-panel">
                    <div class="flex flex-wrap items-center justify-between gap-3 pb-4 mb-4 border-b border-border">
                        <div>
                            <div class="flex items-center gap-2 mb-1">
                                <x-badge variant="primary">BAB #{{ $chapter->sort_order }}</x-badge>
                                <span class="text-caption text-muted">{{ $chapter->lessons->count() }} Subbab Materi</span>
                            </div>
                            <h2 class="text-h3">{{ $chapter->title }}</h2>
                            @if ($chapter->description)
                                <p class="text-small text-muted">{{ $chapter->description }}</p>
                            @endif
                        </div>
                        @php
                            $chapterEditPayload = json_encode([
                                'title' => $chapter->title,
                                'description' => $chapter->description ?? '',
                                'sort_order' => $chapter->sort_order,
                            ]);
                        @endphp
                        <div class="flex flex-wrap items-center gap-2">
                            <form method="POST" action="{{ route('teacher.chapters.reorder', [$course, $chapter]) }}">
                                @csrf
                                <input type="hidden" name="direction" value="up">
                                <x-button type="submit" variant="ghost" size="sm" icon="arrow-up" :disabled="$cIdx === 0">Naik</x-button>
                            </form>
                            <form method="POST" action="{{ route('teacher.chapters.reorder', [$course, $chapter]) }}">
                                @csrf
                                <input type="hidden" name="direction" value="down">
                                <x-button type="submit" variant="ghost" size="sm" icon="arrow-down" :disabled="$cIdx === $course->chapters->count() - 1">Turun</x-button>
                            </form>

                            <x-button
                                type="button"
                                variant="ghost"
                                size="sm"
                                icon="pencil"
                                data-edit-trigger="modal-edit-chapter"
                                :data-edit-action="route('teacher.chapters.update', [$course, $chapter])"
                                :data-edit-payload="$chapterEditPayload"
                            >
                                Edit Bab
                            </x-button>

                            <form method="POST" action="{{ route('teacher.chapters.destroy', [$course, $chapter]) }}" data-confirm="Hapus '{{ $chapter->title }}' beserta seluruh subbab materi di dalamnya?">
                                @csrf
                                @method('DELETE')
                                <x-button type="submit" variant="ghost" size="sm" icon="trash-2">Hapus Bab</x-button>
                            </form>

                            <x-button :href="route('teacher.lessons.create', [$course, $chapter])" variant="primary" size="sm" icon="file-plus">
                                Tambah Subbab / Materi
                            </x-button>
                        </div>
                    </div>

                    <div class="curriculum-lesson-list">
                        @forelse ($chapter->lessons as $lIdx => $lesson)
                            @php
                                $completedCount = $lesson->progress->where('status', 'completed')->count();
                                $lessonPercent = $totalStudents > 0 ? round(($completedCount / $totalStudents) * 100) : 0;
                                $blockCount = is_array($lesson->content?->content_json['blocks'] ?? null)
                                    ? count($lesson->content->content_json['blocks'])
                                    : 0;
                            @endphp
                            <div class="curriculum-lesson-card">
                                <div class="curriculum-lesson-card__top">
                                    <div class="curriculum-lesson-card__title-group">
                                        <div class="curriculum-lesson-card__heading">
                                            <span class="curriculum-lesson-card__number">{{ $chapter->sort_order }}.{{ $lesson->sort_order }}</span>
                                            <a href="{{ route('teacher.lessons.edit', [$course, $lesson]) }}" class="curriculum-lesson-card__title">
                                                {{ $lesson->title }}
                                            </a>
                                            <x-badge :variant="$lesson->status === 'published' ? 'success' : 'warning'">
                                                {{ $lesson->status === 'published' ? 'Published' : 'Draft' }}
                                            </x-badge>
                                        </div>
                                        @if ($lesson->learning_objectives)
                                            <p class="text-small text-muted">{{ $lesson->learning_objectives }}</p>
                                        @endif
                                    </div>

                                    <div class="curriculum-lesson-card__actions">
                                        <x-button :href="route('teacher.lessons.edit', [$course, $lesson])" variant="primary" size="sm" icon="edit-3">
                                            Studio Editor
                                        </x-button>

                                        <x-button :href="route('teacher.lessons.preview', [$course, $lesson])" variant="secondary" size="sm" icon="eye">
                                            Pratinjau
                                        </x-button>

                                        <form method="POST" action="{{ route('teacher.lessons.toggle-status', [$course, $lesson]) }}">
                                            @csrf
                                            <x-button type="submit" variant="ghost" size="sm" :icon="$lesson->status === 'published' ? 'eye-off' : 'check-circle'">
                                                {{ $lesson->status === 'published' ? 'Jadikan Draft' : 'Publish' }}
                                            </x-button>
                                        </form>

                                        <form method="POST" action="{{ route('teacher.lessons.reorder', [$course, $lesson]) }}">
                                            @csrf
                                            <input type="hidden" name="direction" value="up">
                                            <x-button type="submit" variant="ghost" size="sm" icon="chevron-up" :disabled="$lIdx === 0" />
                                        </form>
                                        <form method="POST" action="{{ route('teacher.lessons.reorder', [$course, $lesson]) }}">
                                            @csrf
                                            <input type="hidden" name="direction" value="down">
                                            <x-button type="submit" variant="ghost" size="sm" icon="chevron-down" :disabled="$lIdx === $chapter->lessons->count() - 1" />
                                        </form>

                                        <form method="POST" action="{{ route('teacher.lessons.duplicate', [$course, $lesson]) }}">
                                            @csrf
                                            <x-button type="submit" variant="ghost" size="sm" icon="copy">Duplikat</x-button>
                                        </form>

                                        <form method="POST" action="{{ route('teacher.lessons.destroy', [$course, $lesson]) }}" data-confirm="Hapus subbab materi '{{ $lesson->title }}'?">
                                            @csrf
                                            @method('DELETE')
                                            <x-button type="submit" variant="ghost" size="sm" icon="trash-2">Hapus</x-button>
                                        </form>
                                    </div>
                                </div>

                                <div class="curriculum-lesson-card__footer">
                                    <div class="curriculum-lesson-card__badges">
                                        <x-badge variant="neutral">±{{ $lesson->estimated_duration_minutes }} Menit</x-badge>
                                        @if ($blockCount > 0)
                                            <x-badge variant="neutral">{{ $blockCount }} Blok Konten</x-badge>
                                        @endif
                                        @if ($lesson->videos->isNotEmpty())
                                            <x-badge variant="info">{{ $lesson->videos->count() }} Video YouTube</x-badge>
                                        @endif
                                        @if ($lesson->attachments->isNotEmpty())
                                            <x-badge variant="primary">{{ $lesson->attachments->count() }} File Modul</x-badge>
                                        @endif
                                    </div>
                                    <span class="text-caption font-semibold text-muted">
                                        Ketuntasan Baca Siswa: {{ $completedCount }}/{{ $totalStudents }} ({{ $lessonPercent }}%)
                                    </span>
                                </div>
                            </div>
                        @empty
                            <p class="text-small text-muted py-3">Belum ada subbab pada bab ini. Klik "Tambah Subbab / Materi" untuk membuka Authoring Studio.</p>
                        @endforelse
                    </div>
                </div>
            @empty
                <div class="surface-panel">
                    <x-empty-state title="Kursus Baru Berhasil Dibuat — Belum Ada Bab Pembelajaran" description="Klik tombol 'Tambah Bab Baru' untuk mulai menyusun bab pertama dan materi pembelajaran.">
                        <x-slot:action>
                            <x-button type="button" variant="primary" icon="folder-plus" data-modal-open="modal-create-chapter">
                                Tambah Bab Pertama Sekarang
                            </x-button>
                        </x-slot:action>
                    </x-empty-state>
                </div>
            @endforelse
        </div>

        <aside class="split-layout__aside">
            <div class="surface-panel">
                <h3 class="text-h3 mb-2">Informasi Kelas & Kurikulum</h3>
                <div class="row-list">
                    <div class="row-list__item">
                        <span class="text-small text-muted">Rombel</span>
                        <span class="font-semibold">{{ $course->schoolClass?->name }}</span>
                    </div>
                    <div class="row-list__item">
                        <span class="text-small text-muted">Jumlah Siswa</span>
                        <span class="font-semibold">{{ $course->schoolClass?->enrollments->count() ?? 0 }} Siswa</span>
                    </div>
                    <div class="row-list__item">
                        <span class="text-small text-muted">Mode Konten</span>
                        <x-badge variant="primary">{{ $course->subject?->typeLabel() }}</x-badge>
                    </div>
                </div>
                @if (!empty($course->learning_objectives))
                    <div class="mt-4 pt-4 border-t border-border">
                        <div class="text-caption font-bold text-muted mb-2">CAPAIAN PEMBELAJARAN:</div>
                        <ul class="learning-content__list text-small">
                            @foreach ((array) $course->learning_objectives as $obj)
                                <li>{{ $obj }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </aside>
    </div>

    <x-modal id="modal-create-chapter" title="Tambah Bab Pembelajaran Baru">
        <form method="POST" action="{{ route('teacher.chapters.store', $course) }}">
            @csrf
            <x-input name="title" label="Judul Bab" placeholder="Contoh: Bab 2: Kesetimbangan Kimia & Pergeseran Le Chatelier" :required="true" />
            <x-textarea name="description" label="Ringkasan Tujuan Bab" :rows="3" placeholder=" Kompetensi yang ingin dicapai pada bab ini..." />
            <x-input name="sort_order" type="number" label="Urutan Bab" :value="$course->chapters->count() + 1" :required="true" />
            <div class="flex justify-end gap-2 mt-4">
                <x-button type="button" variant="secondary" data-modal-close>Batal</x-button>
                <x-button type="submit" variant="primary" icon="plus">Simpan Bab</x-button>
            </div>
        </form>
    </x-modal>

    <x-modal id="modal-edit-course" title="Pengaturan Informasi Kursus">
        <form method="POST" action="{{ route('teacher.courses.update', $course) }}" data-edit-form>
            @csrf
            @method('PUT')
            <x-select name="subject_id" label="Mata Pelajaran" :options="$subjects->pluck('name', 'id')->toArray()" :selected="$course->subject_id" :required="true" />
            <x-select name="class_id" label="Kelas / Program" :options="$classes->pluck('name', 'id')->toArray()" :selected="$course->class_id" :required="true" />
            <x-input name="title" label="Judul Kursus" :value="$course->title" :required="true" />
            <x-textarea name="description" label="Deskripsi Singkat" :rows="3" :value="$course->description" />
            <x-textarea name="learning_objectives" label="Capaian Pembelajaran (Satu per baris)" :rows="3" :value="$objectivesText" />
            <x-select name="status" label="Status Kursus" :options="['published' => 'Published', 'draft' => 'Draft', 'archived' => 'Archived']" :selected="$course->status" />
            <div class="flex justify-end gap-2">
                <x-button type="button" variant="secondary" data-modal-close>Batal</x-button>
                <x-button type="submit" variant="primary" icon="save">Simpan Kursus</x-button>
            </div>
        </form>
    </x-modal>

    <x-modal id="modal-edit-chapter" title="Edit Bab Pembelajaran">
        <form method="POST" action="" data-edit-form>
            @csrf
            @method('PUT')
            <x-input name="title" label="Judul Bab" :required="true" />
            <x-textarea name="description" label="Ringkasan Tujuan Bab" :rows="3" />
            <x-input name="sort_order" type="number" label="Urutan Bab" :required="true" />
            <div class="flex justify-end gap-2">
                <x-button type="button" variant="secondary" data-modal-close>Batal</x-button>
                <x-button type="submit" variant="primary" icon="save">Perbarui Bab</x-button>
            </div>
        </form>
    </x-modal>

    @push('scripts')
        <script src="{{ asset('js/pages/teacher-editor.js') }}" defer></script>
    @endpush
</x-app-shell>
