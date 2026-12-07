@php
    $quizEditPayload = json_encode([
        'course_id' => $quiz->course_id,
        'title' => $quiz->title,
        'quiz_type' => $quiz->quiz_type,
        'duration_minutes' => $quiz->duration_minutes,
        'passing_score' => $quiz->passing_score,
        'max_attempts' => $quiz->max_attempts,
        'show_explanation_after' => $quiz->show_explanation_after ?? 'immediate',
        'starts_at' => $quiz->starts_at?->format('Y-m-d\TH:i'),
        'ends_at' => $quiz->ends_at?->format('Y-m-d\TH:i'),
        'randomize_questions' => (bool) $quiz->randomize_questions,
        'randomize_options' => (bool) $quiz->randomize_options,
        'instructions_json' => $quiz->instructions_json,
    ]);
@endphp
<x-app-shell :title="$quiz->title" :breadcrumbs="[
    ['label' => 'Kuis & Ujian', 'url' => route('teacher.quizzes.index')],
    ['label' => $quiz->title],
]">
    <x-page-header
        :eyebrow="$quiz->course?->subject?->code . ' • ' . strtoupper($quiz->quiz_type) . ' • KELAS ' . $quiz->course?->schoolClass?->name"
        :title="$quiz->title"
        :description="'Durasi: ' . $quiz->duration_minutes . ' Menit • KKM: ' . number_format((float) $quiz->passing_score, 0) . ' • Maks Percobaan: ' . $quiz->max_attempts"
    >
        <x-slot:actions>
            <x-button
                type="button"
                variant="secondary"
                icon="pencil"
                data-edit-trigger="modal-edit-quiz"
                :data-edit-action="route('teacher.quizzes.update', $quiz)"
                :data-edit-payload="$quizEditPayload"
            >
                Edit Pengaturan
            </x-button>

            <form method="POST" action="{{ route('teacher.quizzes.destroy', $quiz) }}" data-confirm="Hapus kuis / ujian '{{ $quiz->title }}'?">
                @csrf
                @method('DELETE')
                <x-button type="submit" variant="danger" size="md" icon="trash-2">Hapus Kuis</x-button>
            </form>
        </x-slot:actions>
    </x-page-header>

    <div class="split-layout">
        <div class="split-layout__main">
            <x-section title="Riwayat Percobaan & Nilai Siswa" subtitle="Skor objektif & numerik dihitung otomatis. Soal uraian dapat dinilai secara manual di bawah.">
                <x-data-table :headers="['Siswa', 'Percobaan Ke-', 'Waktu Selesai', 'Status', 'Skor Otomatis', 'Skor Manual', 'Skor Akhir']">
                    @forelse ($quiz->attempts as $att)
                        <tr>
                            <td class="font-semibold">{{ $att->student?->name }}</td>
                            <td>#{{ $att->attempt_number }}</td>
                            <td class="text-small text-muted">{{ $att->submitted_at?->format('d M Y, H:i') ?? 'Sedang mengerjakan' }}</td>
                            <td>
                                <x-badge :variant="$att->status === 'graded' ? 'success' : 'warning'">
                                    {{ strtoupper($att->status) }}
                                </x-badge>
                            </td>
                            <td>{{ number_format((float) $att->auto_score, 1) }}</td>
                            <td>{{ number_format((float) $att->manual_score, 1) }}</td>
                            <td><x-grade-badge :score="$att->total_score" /></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <x-empty-state title="Belum Ada Siswa Mengerjakan Kuis Ini" />
                            </td>
                        </tr>
                    @endforelse
                </x-data-table>
            </x-section>

            @php
                $essayAnswers = $quiz->attempts->flatMap(function ($attempt) {
                    return $attempt->answers->filter(fn ($ans) => $ans->question?->question_type === 'essay')->map(function ($ans) use ($attempt) {
                        $ans->student_name = $attempt->student?->name;
                        return $ans;
                    });
                });
            @endphp

            @if ($essayAnswers->isNotEmpty())
                <x-section title="Penilaian Manual Soal Uraian (Esai)" subtitle="Periksa jawaban uraian siswa dan berikan poin serta umpan balik.">
                    <div class="flex flex-col gap-4">
                        @foreach ($essayAnswers as $essayAns)
                            <div class="surface-panel">
                                <div class="flex items-center justify-between mb-3 pb-2 border-b border-border">
                                    <div>
                                        <span class="font-bold">{{ $essayAns->student_name }}</span>
                                        <span class="text-caption text-muted ml-2">• Soal Uraian</span>
                                    </div>
                                    <x-badge :variant="$essayAns->points_awarded !== null ? 'success' : 'warning'">
                                        {{ $essayAns->points_awarded !== null ? 'Poin: ' . $essayAns->points_awarded : 'Belum Dinilai' }}
                                    </x-badge>
                                </div>
                                <div class="mb-3">
                                    <div class="text-caption text-muted mb-1">Pertanyaan:</div>
                                    <x-content-renderer :html="$essayAns->question?->question_html" :fullWidth="true" />
                                </div>
                                <div class="mb-4">
                                    <div class="text-caption text-muted mb-1">Jawaban Uraian Siswa:</div>
                                    <x-content-renderer :html="$essayAns->answer_html ?: e($essayAns->answer_text)" :json="$essayAns->answer_json" :fullWidth="true" />
                                </div>
                                <form method="POST" action="{{ route('teacher.quiz-answers.grade', $essayAns) }}" class="pt-3 border-t border-border">
                                    @csrf
                                    <div class="form-grid form-grid--2">
                                        <x-input
                                            name="points_awarded"
                                            type="number"
                                            step="0.5"
                                            label="Poin Diberikan (Maks {{ number_format((float) ($essayAns->question?->default_points ?? 25), 0) }})"
                                            :value="$essayAns->points_awarded ?? ($essayAns->question?->default_points ?? 25)"
                                            :required="true"
                                        />
                                        <x-input
                                            name="teacher_feedback"
                                            label="Catatan / Feedback Guru"
                                            :value="$essayAns->teacher_feedback ?? ''"
                                            placeholder="Langkah penyelesaian sudah tepat..."
                                        />
                                    </div>
                                    <div class="flex justify-end">
                                        <x-button type="submit" variant="primary" size="sm" icon="check">Simpan Nilai Uraian</x-button>
                                    </div>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </x-section>
            @endif

            <x-section title="Daftar Butir Soal dalam Kuis Ini" subtitle="Seluruh formula, reaksi kimia, dan Aksara Jawa dirender sebagaimana tampil di layar siswa.">
                @foreach ($quiz->quizQuestions as $idx => $qq)
                    @if ($qq->question)
                        <x-question-card
                            :question="$qq->question"
                            :number="$idx + 1"
                            :points="$qq->points"
                            :readonly="true"
                            :showExplanation="true"
                        />
                    @endif
                @endforeach
            </x-section>
        </div>

        <aside class="split-layout__aside">
            <div class="surface-panel">
                <h3 class="text-h3 mb-3">Statistik Kuis</h3>
                <div class="row-list">
                    <div class="row-list__item">
                        <span class="text-small text-muted">Jumlah Butir Soal</span>
                        <span class="font-bold">{{ $quiz->quizQuestions->count() }} Soal</span>
                    </div>
                    <div class="row-list__item">
                        <span class="text-small text-muted">Rata-rata Skor</span>
                        <span class="font-bold">{{ number_format((float) ($quiz->attempts->avg('total_score') ?? 0), 1) }}</span>
                    </div>
                </div>
            </div>
        </aside>
    </div>

    <x-modal id="modal-edit-quiz" title="Edit Pengaturan Kuis / Ujian" size="lg">
        <form method="POST" action="{{ route('teacher.quizzes.update', $quiz) }}" data-edit-form>
            @csrf
            @method('PUT')
            <input type="hidden" name="course_id" value="{{ $quiz->course_id }}">
            <x-input name="title" label="Judul Kuis / Ujian" :value="$quiz->title" :required="true" />
            <div class="form-grid form-grid--2">
                <x-select
                    name="quiz_type"
                    label="Jenis Evaluasi"
                    :options="['practice' => 'Latihan Mandiri', 'quiz' => 'Kuis Evaluasi', 'midterm' => 'Ujian Tengah Semester', 'final_exam' => 'Ujian Akhir Semester']"
                    :selected="$quiz->quiz_type"
                    :required="true"
                />
                <x-input name="duration_minutes" type="number" label="Durasi (Menit)" :value="$quiz->duration_minutes" :required="true" />
            </div>
            <div class="form-grid form-grid--2">
                <x-input name="passing_score" type="number" label="Ambang KKM" :value="$quiz->passing_score" :required="true" />
                <x-input name="max_attempts" type="number" label="Maksimal Percobaan" :value="$quiz->max_attempts" :required="true" />
            </div>
            <div class="form-grid form-grid--2">
                <x-input name="starts_at" type="datetime-local" label="Jadwal Mulai Ujian" :value="$quiz->starts_at?->format('Y-m-d\TH:i')" />
                <x-input name="ends_at" type="datetime-local" label="Jadwal Berakhir Ujian" :value="$quiz->ends_at?->format('Y-m-d\TH:i')" />
            </div>
            <x-select
                name="show_explanation_after"
                label="Tampilkan Pembahasan"
                :options="['immediate' => 'Langsung Setelah Dikumpulkan', 'after_close' => 'Setelah Ujian Ditutup', 'never' => 'Sembunyikan']"
                :selected="$quiz->show_explanation_after ?? 'immediate'"
                :required="true"
            />
            <div class="form-grid form-grid--2 mb-4">
                <div>
                    <input type="hidden" name="randomize_questions" value="0">
                    <x-checkbox name="randomize_questions" :checked="(bool) $quiz->randomize_questions" label="Acak urutan soal untuk setiap siswa" />
                </div>
                <div>
                    <input type="hidden" name="randomize_options" value="0">
                    <x-checkbox name="randomize_options" :checked="(bool) $quiz->randomize_options" label="Acak urutan opsi jawaban pilihan ganda" />
                </div>
            </div>
            <div class="mb-4">
                <x-content-editor
                    name="instructions_text"
                    jsonName="instructions_json"
                    :jsonValue="$quiz->instructions_json"
                    :subjectContext="$quiz->course?->subject?->subject_type ?? 'general'"
                    label="Edit Petunjuk Pengerjaan"
                    :rows="2"
                    :compact="true"
                />
            </div>
            <div class="flex justify-end gap-2">
                <x-button type="button" variant="secondary" data-modal-close>Batal</x-button>
                <x-button type="submit" variant="primary" icon="save">Perbarui Kuis</x-button>
            </div>
        </form>
    </x-modal>

    @push('scripts')
        <script src="{{ asset('js/pages/teacher-assessment.js') }}" defer></script>
    @endpush
</x-app-shell>
