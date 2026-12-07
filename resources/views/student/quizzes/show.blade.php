<x-app-shell :title="$quiz->title" :breadcrumbs="[
    ['label' => 'Kuis & Ujian', 'url' => route('student.quizzes.index')],
    ['label' => $quiz->title],
]">
    <x-page-header
        :eyebrow="$quiz->course?->subject?->code . ' • ' . $quiz->course?->subject?->name"
        :title="$quiz->title"
        :description="'Durasi: ' . $quiz->duration_minutes . ' Menit • Jumlah Soal: ' . $quiz->quizQuestions->count() . ' • Batas Lulus (KKM): ' . number_format((float) $quiz->passing_score, 0)"
    >
        <x-slot:actions>
            <form method="POST" action="{{ route('student.quizzes.start', $quiz) }}">
                @csrf
                <x-button type="submit" variant="primary" size="lg" icon="play">
                    Mulai / Lanjutkan Ujian
                </x-button>
            </form>
        </x-slot:actions>
    </x-page-header>

    <div class="split-layout">
        <div class="split-layout__main">
            <div class="surface-panel">
                <h2 class="text-h3 mb-3">Petunjuk Pengerjaan</h2>
                <x-content-renderer :html="$quiz->instructions_html" :json="$quiz->instructions_json" :fullWidth="true" />
            </div>

            @if ($attempts->isNotEmpty())
                @php
                    $latestAttempt = $attempts->first();
                    $answersByQuestion = $latestAttempt->answers->keyBy('question_id');
                @endphp
                <x-section title="Hasil & Pembahasan Lengkap (Percobaan #{{ $latestAttempt->attempt_number }})" subtitle="Perhatikan pembahasan langkah demi langkah pada setiap butir soal di bawah ini.">
                    @foreach ($quiz->quizQuestions as $idx => $qq)
                        @if ($qq->question)
                            <x-question-card
                                :question="$qq->question"
                                :number="$idx + 1"
                                :points="$qq->points"
                                :answer="$answersByQuestion->get($qq->question_id)"
                                :readonly="true"
                                :showExplanation="$quiz->show_explanation_after === 'immediate'"
                            />
                        @endif
                    @endforeach
                </x-section>
            @endif
        </div>

        <aside class="split-layout__aside">
            <div class="surface-panel">
                <h3 class="text-h3 mb-3">Riwayat Percobaan Anda</h3>
                <div class="row-list">
                    @forelse ($attempts as $att)
                        <div class="row-list__item">
                            <div>
                                <div class="font-semibold">Percobaan #{{ $att->attempt_number }}</div>
                                <div class="text-caption text-muted">{{ $att->submitted_at?->format('d M Y, H:i') ?? 'Sedang berlangsung' }}</div>
                            </div>
                            <x-grade-badge :score="$att->total_score" />
                        </div>
                    @empty
                        <p class="text-small text-muted py-2">Anda belum memulai percobaan pada kuis ini.</p>
                    @endforelse
                </div>
            </div>
        </aside>
    </div>
</x-app-shell>

