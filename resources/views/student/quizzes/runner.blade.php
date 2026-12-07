@php
    $orderedQuizQuestions = $quiz->quizQuestions;
    if (!empty($attempt->question_order) && is_array($attempt->question_order)) {
        $orderFlip = array_flip($attempt->question_order);
        $orderedQuizQuestions = $quiz->quizQuestions->sortBy(fn ($qq) => $orderFlip[$qq->question_id] ?? $qq->sort_order)->values();
    }
@endphp
<x-app-shell :title="'Ujian Berlangsung: ' . $quiz->title" :breadcrumbs="[
    ['label' => 'Kuis & Ujian', 'url' => route('student.quizzes.index')],
    ['label' => $quiz->title],
]">
    <x-page-header
        :eyebrow="'PERCOBAAN #' . $attempt->attempt_number . ' • ' . $quiz->course?->subject?->name"
        :title="$quiz->title"
        description="Jawablah seluruh pertanyaan dengan teliti sebelum waktu habis. Sistem menyimpan progres secara otomatis dan mengumpulkan jawaban saat waktu berakhir."
    />

    <form
        method="POST"
        action="{{ route('student.quizzes.submit', [$quiz, $attempt]) }}"
        data-quiz-form
        data-save-answer-url="{{ route('student.quizzes.save-answer', [$quiz, $attempt]) }}"
        data-confirm="Apakah Anda yakin ingin mengumpulkan seluruh jawaban ujian ini sekarang?"
        data-confirm-title="Kumpulkan Ujian"
    >
        @csrf

        <div class="quiz-runner-grid">
            <div>
                @foreach ($orderedQuizQuestions as $idx => $qq)
                    @if ($qq->question)
                        <x-question-card
                            :question="$qq->question"
                            :number="$idx + 1"
                            :points="$qq->points"
                            :answer="$answersMap->get($qq->question_id)"
                            :readonly="false"
                            :showExplanation="false"
                            :randomizeOptions="(bool) $quiz->randomize_options"
                            :attemptId="$attempt->id"
                        />
                    @endif
                @endforeach

                <div class="flex justify-end">
                    <x-button type="submit" variant="primary" size="lg" icon="check-circle-2">
                        Selesai & Kumpulkan Jawaban Ujian
                    </x-button>
                </div>
            </div>

            <aside class="lesson-nav-sticky">
                <x-quiz-timer :remainingSeconds="$remainingSeconds" />

                <div class="flex items-center justify-between text-caption text-muted">
                    <span>Status Simpan:</span>
                    <span class="font-semibold text-success" data-quiz-save-status>Siap / Tersimpan</span>
                </div>

                <div>
                    <div class="text-caption font-semibold text-muted mb-2">Navigasi Nomor Soal:</div>
                    <div class="quiz-number-grid">
                        @foreach ($orderedQuizQuestions as $idx => $qq)
                            @php
                                $ansItem = $answersMap->get($qq->question_id);
                                $hasAns = $ansItem && (!empty($ansItem->selected_option_ids) || $ansItem->answer_numeric !== null || trim((string) $ansItem->answer_text) !== '');
                                $isFlg = (bool) ($ansItem?->is_flagged ?? false);
                            @endphp
                            <a
                                href="#question-{{ $qq->question_id }}"
                                class="quiz-number-btn {{ $hasAns ? 'quiz-number-btn--answered' : '' }} {{ $isFlg ? 'quiz-number-btn--flagged' : '' }}"
                                data-question-nav="{{ $qq->question_id }}"
                            >
                                {{ $idx + 1 }}
                            </a>
                        @endforeach
                    </div>
                </div>

                <x-button type="submit" variant="primary" icon="send" class="w-full">
                    Kumpulkan Ujian
                </x-button>
            </aside>
        </div>
    </form>
</x-app-shell>

