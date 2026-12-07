<?php

namespace App\Services;

use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class QuestionBankService
{
    public function __construct(
        protected ContentService $contentService
    ) {}

    public function paginateBanks(User $user, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = QuestionBank::query()
            ->with(['subject', 'creator'])
            ->withCount('questions');

        if ($user->isTeacher()) {
            $subjectIds = $user->teacherSubjects()->pluck('subject_id')->merge(
                $user->taughtCourses()->pluck('subject_id')
            )->unique();
            if ($subjectIds->isNotEmpty()) {
                $query->whereIn('subject_id', $subjectIds);
            }
        }

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('topic', 'like', "%{$search}%")
                    ->orWhereHas('subject', fn ($s) => $s->where('name', 'like', "%{$search}%"));
            });
        }

        if (! empty($filters['subject_id'])) {
            $query->where('subject_id', (int) $filters['subject_id']);
        }

        return $query->latest()->paginate($perPage)->withQueryString();
    }

    public function paginateQuestions(QuestionBank $bank, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = Question::query()
            ->where('question_bank_id', $bank->id)
            ->with(['options', 'subject']);

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('question_html', 'like', "%{$search}%")
                    ->orWhere('topic_tag', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['question_type'])) {
            $query->where('question_type', $filters['question_type']);
        }

        if (! empty($filters['difficulty'])) {
            $query->where('difficulty', $filters['difficulty']);
        }

        return $query->orderBy('id')->paginate($perPage)->withQueryString();
    }

    public function saveBank(array $data, User $actor, ?QuestionBank $bank = null): QuestionBank
    {
        $payload = [
            'subject_id' => (int) $data['subject_id'],
            'created_by' => $bank?->created_by ?? $actor->id,
            'title' => trim($data['title']),
            'topic' => $data['topic'] ?? null,
            'description' => $data['description'] ?? null,
        ];

        if ($bank) {
            $bank->update($payload);

            return $bank->fresh('subject');
        }

        return QuestionBank::create($payload);
    }

    public function saveQuestion(QuestionBank $bank, array $data, ?Question $question = null): Question
    {
        return DB::transaction(function () use ($bank, $data, $question) {
            $subjectContext = $bank->subject?->subject_type ?? 'general';
            $questionCompiled = $this->contentService->compileWithFallback($data['question_json'] ?? null, $data['question_text'] ?? '', $subjectContext);
            $explanationCompiled = $this->contentService->compileWithFallback($data['explanation_json'] ?? null, $data['explanation_text'] ?? '', $subjectContext);

            $questionType = in_array($data['question_type'] ?? 'multiple_choice', [
                'multiple_choice',
                'multiple_answer',
                'true_false',
                'short_answer',
                'numeric',
                'essay',
            ], true) ? $data['question_type'] : 'multiple_choice';

            $correctPayload = $data['correct_answer_payload'] ?? [];
            if ($questionType === 'numeric' && isset($data['numeric_answer'])) {
                $correctPayload = [
                    'value' => (float) $data['numeric_answer'],
                    'tolerance' => isset($data['numeric_tolerance']) ? (float) $data['numeric_tolerance'] : 0.01,
                    'unit' => $data['numeric_unit'] ?? '',
                ];
            } elseif ($questionType === 'short_answer' && isset($data['accepted_answers'])) {
                $accepted = is_array($data['accepted_answers'])
                    ? $data['accepted_answers']
                    : array_map('trim', explode(',', (string) $data['accepted_answers']));
                $correctPayload = ['accepted' => array_values(array_filter($accepted))];
            } elseif ($questionType === 'true_false' && isset($data['boolean_answer'])) {
                $correctPayload = ['boolean' => filter_var($data['boolean_answer'], FILTER_VALIDATE_BOOLEAN)];
            }

            $payload = [
                'question_bank_id' => $bank->id,
                'subject_id' => $bank->subject_id,
                'question_type' => $questionType,
                'difficulty' => in_array($data['difficulty'] ?? 'medium', ['easy', 'medium', 'hard'], true) ? $data['difficulty'] : 'medium',
                'topic_tag' => $data['topic_tag'] ?? $bank->topic,
                'question_json' => $questionCompiled['json'],
                'question_html' => $questionCompiled['html'],
                'correct_answer_payload' => $correctPayload,
                'explanation_json' => $explanationCompiled['json'],
                'explanation_html' => $explanationCompiled['html'],
                'default_points' => (float) ($data['default_points'] ?? 10.0),
            ];

            if ($question) {
                $question->update($payload);
            } else {
                $question = Question::create($payload);
            }

            if (in_array($questionType, ['multiple_choice', 'multiple_answer', 'true_false'], true) && ! empty($data['options']) && is_array($data['options'])) {
                $question->options()->delete();
                $index = 1;
                foreach ($data['options'] as $opt) {
                    $optCompiled = $this->contentService->compile($opt['content_json'] ?? $opt['text'] ?? '', $subjectContext);
                    $question->options()->create([
                        'option_key' => $opt['key'] ?? chr(64 + $index),
                        'content_json' => $optCompiled['json'],
                        'content_html' => $optCompiled['html'],
                        'is_correct' => (bool) ($opt['is_correct'] ?? false),
                        'sort_order' => $index,
                    ]);
                    $index++;
                }
            }

            return $question->fresh('options');
        });
    }

    public function exportBankQuestionsJson(QuestionBank $bank): array
    {
        $bank->load(['subject', 'questions.options']);

        return [
            'bank_title' => $bank->title,
            'subject_code' => $bank->subject?->code,
            'subject_type' => $bank->subject?->subject_type,
            'exported_at' => now()->toIso8601String(),
            'questions' => $bank->questions->map(function (Question $q) {
                return [
                    'question_type' => $q->question_type,
                    'difficulty' => $q->difficulty,
                    'topic_tag' => $q->topic_tag,
                    'default_points' => $q->default_points,
                    'question_json' => $q->question_json,
                    'correct_answer_payload' => $q->correct_answer_payload,
                    'explanation_json' => $q->explanation_json,
                    'options' => $q->options->map(fn ($o) => [
                        'key' => $o->option_key,
                        'content_json' => $o->content_json,
                        'is_correct' => (bool) $o->is_correct,
                    ])->toArray(),
                ];
            })->toArray(),
        ];
    }

    public function importBankQuestionsJson(QuestionBank $bank, array $importPayload): int
    {
        $questions = $importPayload['questions'] ?? [];
        if (! is_array($questions)) {
            return 0;
        }

        $importedCount = 0;
        foreach ($questions as $qData) {
            if (! empty($qData['question_json']) || ! empty($qData['question_text'])) {
                $this->saveQuestion($bank, $qData);
                $importedCount++;
            }
        }

        return $importedCount;
    }
}

