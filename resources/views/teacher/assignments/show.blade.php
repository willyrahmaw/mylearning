@php
    $assignmentSubjectType = $assignment->course?->subject?->subject_type ?? (auth()->user()?->primarySubjectType() ?? 'mathematics');
    $feedbackLabel = match ($assignmentSubjectType) {
        'mathematics' => 'Feedback & Pembahasan Guru (Mendukung LaTeX Matematika)',
        'physics' => 'Feedback & Pembahasan Guru (Mendukung Rumus Fisika & Satuan SI)',
        'chemistry' => 'Feedback & Pembahasan Guru (Mendukung Persamaan Reaksi mhchem)',
        'javanese' => 'Feedback & Pembahasan Guru (Mendukung Aksara Jawa Unicode)',
        default => 'Feedback & Pembahasan Guru',
    };
    $feedbackPlaceholder = match ($assignmentSubjectType) {
        'mathematics' => 'Contoh: Langkah aturan rantai \(f\'(x) = 2x\) sudah tepat!',
        'physics' => 'Contoh: Perhitungan gaya \(\sum F = m \cdot a\) dan satuan \(\text{N}\) sudah tepat!',
        'chemistry' => 'Contoh: Langkah stoikiometri \(\ce{H2SO4}\) sudah tepat!',
        'javanese' => 'Contoh: Panulisan sandhangan lan unggah-ungguh krama inggil sampun leres!',
        default => 'Contoh: Langkah penyelesaian sudah tepat!',
    };
    $assignmentEditPayload = json_encode([
        'course_id' => $assignment->course_id,
        'title' => $assignment->title,
        'max_score' => $assignment->max_score,
        'due_at' => $assignment->due_at?->format('Y-m-d\TH:i'),
        'allow_late_submission' => (bool) $assignment->allow_late_submission,
        'instructions_json' => $assignment->instructions_json,
    ]);
@endphp
<x-app-shell :title="$assignment->title" :breadcrumbs="[
    ['label' => 'Tugas', 'url' => route('teacher.assignments.index')],
    ['label' => $assignment->title],
]">
    <x-page-header
        :eyebrow="$assignment->course?->subject?->code . ' • KELAS ' . $assignment->course?->schoolClass?->name"
        :title="$assignment->title"
        :description="'Tenggat: ' . ($assignment->due_at?->format('d M Y, H:i') ?? '-') . ' • Nilai Maksimal: ' . number_format((float) $assignment->max_score, 0)"
    >
        <x-slot:actions>
            <x-button
                type="button"
                variant="secondary"
                icon="pencil"
                data-edit-trigger="modal-edit-assignment"
                :data-edit-action="route('teacher.assignments.update', $assignment)"
                :data-edit-payload="$assignmentEditPayload"
            >
                Edit Tugas
            </x-button>

            <form method="POST" action="{{ route('teacher.assignments.destroy', $assignment) }}" data-confirm="Hapus tugas '{{ $assignment->title }}'?">
                @csrf
                @method('DELETE')
                <x-button type="submit" variant="danger" size="md" icon="trash-2">Hapus Tugas</x-button>
            </form>
        </x-slot:actions>
    </x-page-header>

    <div class="split-layout">
        <div class="split-layout__main">
            <div class="surface-panel">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <h2 class="text-h3">Instruksi Tugas</h2>
                    @if ($assignment->attachment_path)
                        <x-button :href="asset('storage/' . $assignment->attachment_path)" target="_blank" variant="secondary" size="sm" icon="download">
                            Unduh Lampiran Soal Guru
                        </x-button>
                    @endif
                </div>
                <x-content-renderer :html="$assignment->instructions_html" :json="$assignment->instructions_json" :fullWidth="true" />
            </div>

            <x-section title="Daftar Pengumpulan Jawaban Siswa" subtitle="Berikan nilai dan umpan balik (feedback) sesuai mata pelajaran ini.">
                <div class="flex flex-col gap-6">
                    @forelse ($assignment->submissions as $sub)
                        <div class="surface-panel">
                            <div class="flex flex-wrap items-center justify-between gap-3 pb-3 mb-4 border-b border-border">
                                <div class="flex items-center gap-3">
                                    <x-avatar :name="$sub->student?->name" />
                                    <div>
                                        <div class="font-bold">{{ $sub->student?->name }}</div>
                                        <div class="text-caption text-muted">
                                            Dikumpulkan: {{ $sub->submitted_at?->format('d M Y, H:i') }}
                                            @if ($sub->is_late)
                                                • <span class="text-danger font-semibold">Terlambat</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <x-badge :variant="$sub->status === 'graded' ? 'success' : 'warning'">
                                        {{ $sub->status === 'graded' ? 'Sudah Dinilai' : 'Menunggu Penilaian' }}
                                    </x-badge>
                                    @if ($sub->score !== null)
                                        <x-grade-badge :score="$sub->score" />
                                    @endif
                                </div>
                            </div>

                            <div class="mb-4">
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                    <span class="text-caption font-semibold text-muted">Jawaban Siswa:</span>
                                    @if ($sub->file_path)
                                        <x-button :href="asset('storage/' . $sub->file_path)" target="_blank" variant="secondary" size="sm" icon="paperclip">
                                            Lampiran Siswa: {{ $sub->file_name ?: 'Unduh Berkas' }}
                                        </x-button>
                                    @endif
                                </div>
                                <x-content-renderer :html="$sub->answer_html" :json="$sub->answer_json" :fullWidth="true" />
                            </div>

                            @if ($sub->feedback_html)
                                <div class="learning-callout mb-4">
                                    <div class="learning-callout__title">Umpan Balik & Pembahasan Guru Tersimpan:</div>
                                    <div class="learning-callout__body">
                                        <x-content-renderer :html="$sub->feedback_html" :json="$sub->feedback_json" :fullWidth="true" />
                                    </div>
                                </div>
                            @endif

                            <form method="POST" action="{{ route('teacher.submissions.grade', $sub) }}" class="pt-4 border-t border-border">
                                @csrf
                                <div class="form-grid form-grid--2">
                                    <x-input
                                        name="score"
                                        type="number"
                                        step="0.5"
                                        label="Nilai Siswa (0 - {{ number_format((float) $assignment->max_score, 0) }})"
                                        :value="$sub->score ?? 90"
                                        :required="true"
                                    />
                                    <x-input
                                        name="feedback_text"
                                        :label="$feedbackLabel"
                                        :value="strip_tags($sub->feedback_html ?? '')"
                                        :placeholder="$feedbackPlaceholder"
                                    />
                                </div>
                                <div class="flex justify-end">
                                    <x-button type="submit" variant="primary" size="sm" icon="check">Simpan Nilai & Feedback</x-button>
                                </div>
                            </form>
                        </div>
                    @empty
                        <x-empty-state title="Belum Ada Siswa Mengumpulkan Tugas Ini" />
                    @endforelse
                </div>
            </x-section>
        </div>

        <aside class="split-layout__aside">
            <div class="surface-panel">
                <h3 class="text-h3 mb-3">Ringkasan Pengumpulan</h3>
                <div class="row-list">
                    <div class="row-list__item">
                        <span class="text-small text-muted">Total Terkumpul</span>
                        <span class="font-bold">{{ $assignment->submissions->count() }} Siswa</span>
                    </div>
                    <div class="row-list__item">
                        <span class="text-small text-muted">Sudah Dinilai</span>
                        <span class="font-bold">{{ $assignment->submissions->where('status', 'graded')->count() }} Siswa</span>
                    </div>
                </div>
            </div>
        </aside>
    </div>

    <x-modal id="modal-edit-assignment" title="Edit Tugas & Instruksi" size="lg">
        <form method="POST" action="{{ route('teacher.assignments.update', $assignment) }}" enctype="multipart/form-data" data-edit-form>
            @csrf
            @method('PUT')
            <input type="hidden" name="course_id" value="{{ $assignment->course_id }}">
            <x-input name="title" label="Judul Tugas" :value="$assignment->title" :required="true" />
            <div class="form-grid form-grid--2">
                <x-input name="max_score" type="number" label="Nilai Maksimal" :value="$assignment->max_score" :required="true" />
                <x-input name="due_at" type="datetime-local" label="Tenggat Waktu (Deadline)" :value="$assignment->due_at?->format('Y-m-d\TH:i')" :required="true" />
            </div>
            <div class="mb-4">
                <x-content-editor
                    name="instructions_text"
                    jsonName="instructions_json"
                    :jsonValue="$assignment->instructions_json"
                    :subjectContext="$assignmentSubjectType"
                    label="Edit Instruksi & Soal Tugas"
                    :rows="4"
                    :compact="true"
                />
            </div>
            <div class="mb-4">
                <input type="hidden" name="allow_late_submission" value="0">
                <x-checkbox name="allow_late_submission" :checked="(bool) $assignment->allow_late_submission" label="Izinkan pengumpulan terlambat" />
            </div>
            <x-file-upload name="attachment" label="Ganti Lampiran Soal (Opsional)" />
            <div class="flex justify-end gap-2 mt-4">
                <x-button type="button" variant="secondary" data-modal-close>Batal</x-button>
                <x-button type="submit" variant="primary" icon="save">Perbarui Tugas</x-button>
            </div>
        </form>
    </x-modal>

    @push('scripts')
        <script src="{{ asset('js/pages/teacher-assessment.js') }}" defer></script>
    @endpush
</x-app-shell>
