@props([
    'question' => null,
    'number' => 1,
    'points' => 10,
    'answer' => null,
    'readonly' => false,
    'showExplanation' => false,
    'randomizeOptions' => false,
    'attemptId' => 0,
])
@php
    $selectedIds = $answer?->selected_option_ids ?? [];
    $isFlagged = (bool) ($answer?->is_flagged ?? false);
    $optionsList = $question->options;
    if ($randomizeOptions && !$readonly && $optionsList->count() > 1) {
        $optionsList = $optionsList->sortBy(fn ($opt) => crc32($attemptId . '-' . $question->id . '-' . $opt->id))->values();
    }
@endphp
<article class="question-card" id="question-{{ $question->id }}" data-question-card="{{ $question->id }}">
    <div class="question-card__header">
        <div class="flex flex-wrap items-center gap-2">
            <x-badge variant="primary">Soal #{{ $number }}</x-badge>
            <x-badge variant="neutral">{{ $question->typeLabel() }}</x-badge>
            @if ($question->topic_tag)
                <x-badge variant="info">{{ $question->topic_tag }}</x-badge>
            @endif
        </div>
        <div class="flex items-center gap-3">
            @if (!$readonly)
                <label class="question-flag-toggle">
                    <input
                        type="checkbox"
                        name="answers[{{ $question->id }}][is_flagged]"
                        value="1"
                        data-question-flag="{{ $question->id }}"
                        @checked($isFlagged)
                    >
                    <span>Ragu-ragu</span>
                </label>
            @endif
            <span class="text-small font-semibold text-muted">{{ number_format((float) $points, 0) }} Poin</span>
        </div>
    </div>

    <x-content-renderer :html="$question->question_html" :json="$question->question_json" :fullWidth="true" />

    @if (in_array($question->question_type, ['multiple_choice', 'true_false'], true))
        <div class="flex flex-col gap-2">
            @foreach ($optionsList as $optIdx => $opt)
                <label class="question-option">
                    <input
                        type="radio"
                        name="answers[{{ $question->id }}][selected_option_ids][]"
                        value="{{ $opt->id }}"
                        class="form-check__input"
                        @checked(in_array($opt->id, $selectedIds))
                        @disabled($readonly)
                    >
                    <span class="font-semibold">{{ $randomizeOptions && !$readonly ? chr(65 + $optIdx) : $opt->option_key }}.</span>
                    <div class="flex-1">
                        <x-content-renderer :html="$opt->content_html" :json="$opt->content_json" :fullWidth="true" />
                    </div>
                    @if ($showExplanation && $opt->is_correct)
                        <x-badge variant="success">Kunci Jawaban</x-badge>
                    @endif
                </label>
            @endforeach
        </div>
    @elseif ($question->question_type === 'multiple_answer')
        <div class="flex flex-col gap-2">
            @foreach ($optionsList as $optIdx => $opt)
                <label class="question-option">
                    <input
                        type="checkbox"
                        name="answers[{{ $question->id }}][selected_option_ids][]"
                        value="{{ $opt->id }}"
                        class="form-check__input"
                        @checked(in_array($opt->id, $selectedIds))
                        @disabled($readonly)
                    >
                    <span class="font-semibold">{{ $randomizeOptions && !$readonly ? chr(65 + $optIdx) : $opt->option_key }}.</span>
                    <div class="flex-1">
                        <x-content-renderer :html="$opt->content_html" :json="$opt->content_json" :fullWidth="true" />
                    </div>
                    @if ($showExplanation && $opt->is_correct)
                        <x-badge variant="success">Benar</x-badge>
                    @endif
                </label>
            @endforeach
        </div>
    @elseif ($question->question_type === 'numeric')
        <x-input
            type="number"
            step="any"
            name="answers[{{ $question->id }}][answer_numeric]"
            label="Jawaban Numerik / Perhitungan"
            :value="$answer?->answer_numeric"
            placeholder="Contoh: 12 atau 0.5"
            :disabled="$readonly"
        />
        @if ($showExplanation && isset($question->correct_answer_payload['value']))
            <div class="text-small font-semibold">
                Kunci Jawaban Numerik: <x-badge variant="success">{{ $question->correct_answer_payload['value'] }} (± {{ $question->correct_answer_payload['tolerance'] ?? 0.01 }})</x-badge>
            </div>
        @endif
    @elseif ($question->question_type === 'short_answer')
        <x-input
            type="text"
            name="answers[{{ $question->id }}][answer_text]"
            label="Jawaban Singkat"
            :value="$answer?->answer_text"
            placeholder="Ketik jawaban singkat..."
            :disabled="$readonly"
        />
    @else
        @if ($readonly)
            <div class="surface-panel">
                <div class="text-caption font-semibold text-muted mb-2">Jawaban Uraian Siswa:</div>
                <x-content-renderer :html="$answer?->answer_html" :json="$answer?->answer_json" :fullWidth="true" />
            </div>
        @else
            <x-content-editor
                name="answers[{{ $question->id }}][answer_text]"
                jsonName="answers[{{ $question->id }}][answer_json]"
                :value="$answer?->answer_text ?? ''"
                :jsonValue="$answer?->answer_json"
                :subjectContext="$question->subject?->subject_type ?? 'general'"
                label="Jawaban Uraian (Mendukung Rumus, Reaksi Kimia & Aksara Jawa)"
                :rows="5"
            />
        @endif
    @endif

    @if ($showExplanation && ($question->explanation_html || $question->explanation_json))
        <div class="learning-callout">
            <div class="learning-callout__title">Pembahasan & Langkah Penyelesaian:</div>
            <div class="learning-callout__body">
                <x-content-renderer :html="$question->explanation_html" :json="$question->explanation_json" :fullWidth="true" />
            </div>
        </div>
    @endif
</article>

