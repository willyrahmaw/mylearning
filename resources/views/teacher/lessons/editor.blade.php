@php
    $isEdit = $lesson !== null;
    $pageTitle = $isEdit ? 'Authoring Studio: ' . $lesson->title : 'Buat Materi Baru — ' . $chapter->title;
    $totalStudents = $course->schoolClass?->enrollments?->count() ?? 0;
    $completedStudents = $isEdit ? $lesson->progress->where('status', 'completed')->count() : 0;
    $subjectType = $course->subject?->subject_type ?? 'general';
    $subjectExamples = match ($subjectType) {
        'mathematics' => [
            'desc' => 'Susun materi interaktif berbasis blok untuk Matematika & Kalkulus lengkap dengan rumus KaTeX, video YouTube & modul latihan.',
            'title_placeholder' => 'Contoh: 1.2 Turunan Fungsi Trigonometri & Aturan Rantai',
            'obj_placeholder' => 'Siswa dapat menentukan turunan fungsi komposisi dengan aturan rantai...',
        ],
        'physics' => [
            'desc' => 'Susun materi interaktif berbasis blok untuk Fisika & Besaran SI lengkap dengan persamaan vektor, video eksperimen & modul.',
            'title_placeholder' => 'Contoh: 1.2 Hukum II Newton & Dinamika Partikel',
            'obj_placeholder' => 'Siswa dapat menganalisis resultan gaya dan percepatan benda pada bidang miring...',
        ],
        'chemistry' => [
            'desc' => 'Susun materi interaktif berbasis blok untuk Kimia & Stoikiometri lengkap dengan persamaan reaksi mhchem, video & modul.',
            'title_placeholder' => 'Contoh: 1.2 Persamaan Reaksi Redoks & Stoikiometri Larutan',
            'obj_placeholder' => 'Siswa dapat menyetarakan reaksi redoks dan menghitung konsentrasi molar...',
        ],
        'javanese' => [
            'desc' => 'Susun materi interaktif berbasis blok untuk Bahasa & Sastra Jawa lengkap dengan Aksara Jawa Unicode, unggah-ungguh & modul.',
            'title_placeholder' => 'Contoh: 1.2 Sandhangan Swara, Panyigeg Wanda & Unggah-Ungguh Basa',
            'obj_placeholder' => 'Siswa dapat menulis dan membaca kalimat beraksara Jawa dengan sandhangan lengkap...',
        ],
        default => [
            'desc' => 'Susun materi interaktif berbasis blok lengkap dengan video YouTube & lampiran modul.',
            'title_placeholder' => 'Judul subbab pembelajaran...',
            'obj_placeholder' => 'Tujuan pembelajaran spesifik...',
        ],
    };
@endphp
<x-app-shell :title="$pageTitle" :breadcrumbs="[
    ['label' => 'Kursus', 'url' => route('teacher.courses.index')],
    ['label' => $course->title, 'url' => route('teacher.courses.show', $course)],
    ['label' => $isEdit ? $lesson->title : 'Materi Baru'],
]">
    <x-page-header
        :eyebrow="$course->subject?->code . ' • TEACHER AUTHORING STUDIO (' . strtoupper($course->subject?->typeLabel() ?? 'UMUM') . ')'"
        :title="$pageTitle"
        :description="$subjectExamples['desc']"
    >
        <x-slot:actions>
            <x-button :href="route('teacher.courses.show', $course)" variant="secondary" icon="arrow-left">
                Kembali ke Kurikulum
            </x-button>

            @if ($isEdit)
                <x-button :href="route('teacher.lessons.preview', [$course, $lesson])" variant="secondary" icon="eye">
                    Pratinjau Layar Siswa
                </x-button>

                <form method="POST" action="{{ route('teacher.lessons.duplicate', [$course, $lesson]) }}">
                    @csrf
                    <x-button type="submit" variant="secondary" icon="copy">Duplikat Materi</x-button>
                </form>

                <form method="POST" action="{{ route('teacher.lessons.destroy', [$course, $lesson]) }}" data-confirm="Hapus subbab materi '{{ $lesson->title }}'?">
                    @csrf
                    @method('DELETE')
                    <x-button type="submit" variant="danger" size="md" icon="trash-2">Hapus</x-button>
                </form>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="split-layout">
        {{-- MAIN COLUMN (2/3): Lesson Content & Block Authoring Form --}}
        <div class="split-layout__main">
            <form
                id="lesson-studio-form"
                method="POST"
                action="{{ $isEdit ? route('teacher.lessons.update', [$course, $lesson]) : route('teacher.lessons.store', [$course, $chapter]) }}"
                enctype="multipart/form-data"
            >
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div class="surface-panel mb-6">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 mb-4 border-b border-border">
                        <div>
                            <h2 class="text-h3">Identitas & Capaian Subbab</h2>
                            <p class="text-caption text-muted">Bab: {{ $chapter->sort_order }}. {{ $chapter->title }}</p>
                        </div>
                        @if ($isEdit && $lesson->content)
                            <div class="flex items-center gap-2">
                                <x-badge variant="primary">Revisi v{{ $lesson->content->version }}</x-badge>
                                <x-badge :variant="$lesson->status === 'published' ? 'success' : 'warning'">
                                    {{ strtoupper($lesson->status) }}
                                </x-badge>
                            </div>
                        @endif
                    </div>

                    <div class="form-grid form-grid--2">
                        <x-input
                            name="title"
                            label="Judul Subbab / Materi Pembelajaran"
                            :value="$lesson?->title ?? ''"
                            :placeholder="$subjectExamples['title_placeholder']"
                            :required="true"
                        />

                        <x-input
                            name="learning_objectives"
                            label="Tujuan Pembelajaran Spesifik (Indikator Kompetensi)"
                            :value="$lesson?->learning_objectives ?? ''"
                            :placeholder="$subjectExamples['obj_placeholder']"
                        />
                    </div>

                    <div class="form-grid form-grid--3">
                        <x-select
                            name="status"
                            label="Status Publikasi"
                            :options="['published' => 'Published (Tampil di Siswa)', 'draft' => 'Draft (Disembunyikan)']"
                            :selected="$lesson?->status ?? 'published'"
                        />
                        <x-input
                            name="estimated_duration_minutes"
                            type="number"
                            label="Estimasi Waktu Belajar (Menit)"
                            :value="$lesson?->estimated_duration_minutes ?? 40"
                        />
                        <x-input
                            name="sort_order"
                            type="number"
                            label="Nomor Urut Subbab"
                            :value="$lesson?->sort_order ?? ($chapter->lessons->count() + 1)"
                        />
                    </div>
                </div>

                <div class="surface-panel mb-6">
                    <x-content-editor
                        name="content_text"
                        jsonName="content_json"
                        :jsonValue="$lesson?->content?->content_json"
                        :subjectContext="$course->subject?->subject_type ?? 'general'"
                        :rows="12"
                    />
                </div>

                <div class="surface-panel mb-6">
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                        <div>
                            <h3 class="text-h3">Tambahkan Video YouTube & Modul Lampiran Baru</h3>
                            <p class="text-caption text-muted">Isi kolom di bawah bila ingin menyematkan video YouTube baru atau mengunggah modul PDF/dokumen tambahan saat menyimpan materi.</p>
                        </div>
                    </div>

                    <div class="form-grid form-grid--2">
                        <x-input
                            name="youtube_url"
                            label="Tambah URL Video YouTube Baru (Opsional)"
                            placeholder="https://www.youtube.com/watch?v=..."
                            data-youtube-input
                            data-youtube-preview="yt-editor-preview"
                        />
                        <x-input
                            name="youtube_title"
                            label="Judul Video Pendamping"
                            placeholder="Contoh: Demonstrasi Praktikum / Pembahasan Soal"
                        />
                    </div>

                    <div id="yt-editor-preview" class="mb-4"></div>

                    <div class="form-grid form-grid--2 pt-4 border-t border-border">
                        <x-input
                            name="attachment_title"
                            label="Judul Modul / Lampiran Baru (Opsional)"
                            placeholder="Contoh: Lembar Kerja Siswa (LKS) Bab 1"
                        />
                        <x-file-upload
                            name="attachment"
                            label="Pilih File (PDF, DOCX, PNG, JPG maks 10MB)"
                        />
                    </div>

                    <div class="flex justify-end gap-3 pt-4 mt-4 border-t border-border">
                        <x-button type="submit" variant="primary" size="lg" icon="save">
                            {{ $isEdit ? 'Simpan Seluruh Perubahan Materi' : 'Simpan & Terbitkan Materi' }}
                        </x-button>
                    </div>
                </div>
            </form>
        </div>

        {{-- ASIDE COLUMN (1/3): Multimedia Manager, Attachments & Quick Curriculum Switcher --}}
        <aside class="split-layout__aside">
            @if ($isEdit)
                <div class="surface-panel">
                    <h3 class="text-h3 mb-3">Status & Ketuntasan Siswa</h3>
                    <div class="row-list">
                        <div class="row-list__item">
                            <span class="text-small text-muted">Status Saat Ini</span>
                            <x-badge :variant="$lesson->status === 'published' ? 'success' : 'warning'">
                                {{ $lesson->status === 'published' ? 'Published' : 'Draft' }}
                            </x-badge>
                        </div>
                        <div class="row-list__item">
                            <span class="text-small text-muted">Siswa Tuntas Membaca</span>
                            <span class="font-bold">{{ $completedStudents }} / {{ $totalStudents }} Siswa</span>
                        </div>
                        <div class="row-list__item">
                            <span class="text-small text-muted">Versi Dokumen</span>
                            <span class="font-semibold">v{{ $lesson->content?->version ?? 1 }}</span>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('teacher.lessons.toggle-status', [$course, $lesson]) }}" class="mt-4">
                        @csrf
                        <x-button type="submit" variant="secondary" size="sm" :icon="$lesson->status === 'published' ? 'eye-off' : 'check-circle'" class="w-full">
                            {{ $lesson->status === 'published' ? 'Ubah ke Mode Draft' : 'Publikasikan ke Siswa Sekarang' }}
                        </x-button>
                    </form>
                </div>

                {{-- Existing YouTube Videos Manager --}}
                <div class="surface-panel">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-h3">Daftar Video YouTube ({{ $lesson->videos->count() }})</h3>
                        <x-badge variant="info">IFrame Embed</x-badge>
                    </div>

                    @forelse ($lesson->videos as $vid)
                        <div class="mb-4 pb-4 border-b border-border">
                            <x-youtube-player :video="$vid" />
                            <div class="flex items-center justify-between gap-2 mt-2">
                                <div class="text-caption font-semibold">{{ $vid->title }}</div>
                                <form method="POST" action="{{ route('teacher.lessons.videos.destroy', [$course, $lesson, $vid]) }}" data-confirm="Hapus video YouTube '{{ $vid->title }}'?">
                                    @csrf
                                    @method('DELETE')
                                    <x-button type="submit" variant="ghost" size="sm" icon="trash-2">Hapus</x-button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="text-small text-muted">Belum ada video YouTube pada subbab ini. Tambahkan URL pada formulir di kiri.</p>
                    @endforelse
                </div>

                {{-- Existing File Attachments Manager --}}
                <div class="surface-panel">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-h3">File Lampiran Modul ({{ $lesson->attachments->count() }})</h3>
                        <x-badge variant="primary">Unduhan</x-badge>
                    </div>

                    @if ($lesson->attachments->isNotEmpty())
                        <div class="row-list">
                            @foreach ($lesson->attachments as $att)
                                <div class="row-list__item">
                                    <div>
                                        <div class="text-small font-semibold">{{ $att->title }}</div>
                                        <div class="text-caption text-muted">
                                            {{ $att->file_name }} • {{ $att->formattedSize() }} • {{ $att->download_count }}x diunduh
                                        </div>
                                    </div>
                                    <form method="POST" action="{{ route('teacher.lessons.attachments.destroy', [$course, $lesson, $att]) }}" data-confirm="Hapus file lampiran '{{ $att->title }}'?">
                                        @csrf
                                        @method('DELETE')
                                        <x-button type="submit" variant="ghost" size="sm" icon="trash-2">Hapus</x-button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-small text-muted">Belum ada file modul PDF/dokumen yang dilampirkan.</p>
                    @endif
                </div>
            @endif

            {{-- Quick Curriculum Switcher --}}
            <div class="surface-panel">
                <h3 class="text-h3 mb-3">Navigasi Cepat Subbab</h3>
                <div class="row-list">
                    @foreach ($course->chapters as $chap)
                        <div class="py-2">
                            <div class="text-caption font-bold text-muted mb-1">BAB {{ $chap->sort_order }}: {{ $chap->title }}</div>
                            @foreach ($chap->lessons as $navLesson)
                                <div class="flex items-center justify-between py-1">
                                    <a href="{{ route('teacher.lessons.edit', [$course, $navLesson]) }}" class="text-small {{ ($isEdit && $lesson->id === $navLesson->id) ? 'font-bold text-primary-600' : 'text-muted' }}">
                                        {{ $chap->sort_order }}.{{ $navLesson->sort_order }} {{ $navLesson->title }}
                                    </a>
                                    <x-badge :variant="$navLesson->status === 'published' ? 'success' : 'neutral'">
                                        {{ $navLesson->status === 'published' ? 'Live' : 'Draft' }}
                                    </x-badge>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        </aside>
    </div>

    @push('scripts')
        <script src="{{ asset('js/pages/teacher-editor.js') }}" defer></script>
    @endpush
</x-app-shell>
