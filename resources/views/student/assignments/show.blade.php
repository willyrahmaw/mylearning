<x-app-shell :title="$assignment->title" :breadcrumbs="[
    ['label' => 'Tugas Saya', 'url' => route('student.assignments.index')],
    ['label' => $assignment->title],
]">
    <x-page-header
        :eyebrow="$assignment->course?->subject?->code . ' • ' . $assignment->course?->subject?->name"
        :title="$assignment->title"
        :description="'Tenggat Waktu: ' . ($assignment->due_at?->format('d M Y, H:i') ?? '-') . ' • Skor Maksimal: ' . number_format((float) $assignment->max_score, 0)"
    />

    <div class="split-layout">
        <div class="split-layout__main">
            <div class="surface-panel">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <h2 class="text-h3">Instruksi & Soal Tugas</h2>
                    @if ($assignment->attachment_path)
                        <x-button :href="asset('storage/' . $assignment->attachment_path)" target="_blank" variant="secondary" size="sm" icon="download">
                            Unduh Lampiran Soal
                        </x-button>
                    @endif
                </div>
                <x-content-renderer :html="$assignment->instructions_html" :json="$assignment->instructions_json" :fullWidth="true" />
            </div>

            @if ($submission && $submission->status === 'graded')
                <div class="surface-panel">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-h3">Hasil Penilaian & Feedback Instruktur</h3>
                        <x-grade-badge :score="$submission->score" />
                    </div>
                    <x-content-renderer :html="$submission->feedback_html" :json="$submission->feedback_json" :fullWidth="true" />
                </div>
            @endif

            <div class="surface-panel">
                <h2 class="text-h3 mb-4">Lembar Pengumpulan Jawaban Siswa</h2>
                <form method="POST" action="{{ route('student.assignments.submit', $assignment) }}" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-4">
                        <x-content-editor
                            name="answer_text"
                            jsonName="answer_json"
                            :jsonValue="$submission?->answer_json"
                            :subjectContext="$assignment->course?->subject?->subject_type ?? 'general'"
                            label="Jawaban Teks Terstruktur (Mendukung Rumus Matematika/Fisika, Reaksi Kimia & Aksara Jawa)"
                            :rows="8"
                        />
                    </div>

                    <x-file-upload name="attachment" label="Unggah Lampiran Jawaban (PDF, DOCX, Gambar — Opsional)" />

                    <div class="flex justify-end mt-4">
                        <x-button type="submit" variant="primary" size="lg" icon="send">
                            {{ $submission ? 'Perbarui Pengumpulan Tugas' : 'Kumpulkan Jawaban Tugas' }}
                        </x-button>
                    </div>
                </form>
            </div>
        </div>

        <aside class="split-layout__aside">
            <div class="surface-panel">
                <h3 class="text-h3 mb-3">Status Pengumpulan</h3>
                <div class="row-list">
                    <div class="row-list__item">
                        <span class="text-small text-muted">Status</span>
                        @if ($submission)
                            <x-badge variant="success">{{ strtoupper($submission->status) }}</x-badge>
                        @else
                            <x-badge variant="warning">Belum Dikumpulkan</x-badge>
                        @endif
                    </div>
                    @if ($submission)
                        <div class="row-list__item">
                            <span class="text-small text-muted">Waktu Kirim</span>
                            <span class="text-small font-semibold">{{ $submission->submitted_at?->format('d M Y, H:i') }}</span>
                        </div>
                        @if ($submission->file_path)
                            <div class="row-list__item">
                                <span class="text-small text-muted">Berkas Terkirim</span>
                                <a href="{{ asset('storage/' . $submission->file_path) }}" target="_blank" class="learning-link text-small">{{ $submission->file_name ?: 'Lihat Berkas' }}</a>
                            </div>
                        @endif
                    @endif
                </div>
            </div>
        </aside>
    </div>
</x-app-shell>

