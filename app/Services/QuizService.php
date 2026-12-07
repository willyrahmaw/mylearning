<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class QuizService
{
    public function __construct(
        protected ContentService $contentService,
        protected GradingService $gradingService
    ) {}

    public function paginateQuizzesForUser(User $user, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = Quiz::query()
            ->with(['course.subject', 'course.schoolClass', 'chapter'])
            ->withCount(['quizQuestions', 'attempts']);

        if ($user->isTeacher()) {
            $query->whereHas('course', fn ($q) => $q->where('teacher_id', $user->id));
        } elseif ($user->isStudent()) {
            $classIds = $user->enrollments()->where('status', 'active')->pluck('class_id');
            $query->whereHas('course', fn ($q) => $q->whereIn('class_id', $classIds))
                ->where('status', 'published')
                ->with(['attempts' => fn ($q) => $q->where('student_id', $user->id)]);
        }

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhereHas('course.subject', fn ($s) => $s->where('name', 'like', "%{$search}%"));
            });
        }

        if (! empty($filters['quiz_type'])) {
            $query->where('quiz_type', $filters['quiz_type']);
        }

        if (! empty($filters['course_id'])) {
            $query->where('course_id', (int) $filters['course_id']);
        }

        $requestedSort = $filters['sort'] ?? 'created_at';
        $sortField = in_array($requestedSort, ['title', 'quiz_type', 'duration_minutes', 'passing_score', 'created_at'], true)
            ? $requestedSort
            : 'created_at';
        $sortDir = strtolower($filters['direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($sortField, $sortDir)->paginate($perPage)->withQueryString();
    }

    public function saveQuiz(Course $course, array $data, User $actor, ?Quiz $quiz = null): Quiz
    {
        return DB::transaction(function () use ($course, $data, $actor, $quiz) {
            $subjectContext = $course->subject?->subject_type ?? 'general';
            $compiled = $this->contentService->compileWithFallback($data['instructions_json'] ?? null, $data['instructions_text'] ?? '', $subjectContext);

            $payload = [
                'course_id' => $course->id,
                'chapter_id' => ! empty($data['chapter_id']) ? (int) $data['chapter_id'] : null,
                'created_by' => $quiz?->created_by ?? $actor->id,
                'title' => trim($data['title']),
                'quiz_type' => $data['quiz_type'] ?? 'quiz',
                'instructions_json' => $compiled['json'],
                'instructions_html' => $compiled['html'],
                'duration_minutes' => (int) ($data['duration_minutes'] ?? 45),
                'max_attempts' => (int) ($data['max_attempts'] ?? 1),
                'passing_score' => (float) ($data['passing_score'] ?? 75.0),
                'randomize_questions' => (bool) ($data['randomize_questions'] ?? false),
                'randomize_options' => (bool) ($data['randomize_options'] ?? false),
                'show_explanation_after' => $data['show_explanation_after'] ?? 'immediate',
                'starts_at' => $data['starts_at'] ?? now()->subHour(),
                'ends_at' => $data['ends_at'] ?? now()->addDays(14),
                'status' => $data['status'] ?? 'published',
            ];

            if ($quiz) {
                $quiz->update($payload);
            } else {
                $quiz = Quiz::create($payload);
            }

            if (! empty($data['question_ids']) && is_array($data['question_ids'])) {
                $quiz->quizQuestions()->delete();
                $order = 1;
                foreach ($data['question_ids'] as $qId) {
                    $question = Question::find((int) $qId);
                    if ($question) {
                        $quiz->quizQuestions()->create([
                            'question_id' => $question->id,
                            'points' => (float) ($data['points'][$qId] ?? $question->default_points ?? 10.0),
                            'sort_order' => $order++,
                        ]);
                    }
                }
            }

            return $quiz->fresh(['course.subject', 'quizQuestions.question.options']);
        });
    }

    public function startOrResumeAttempt(Quiz $quiz, User $student): QuizAttempt
    {
        $inProgress = QuizAttempt::where('quiz_id', $quiz->id)
            ->where('student_id', $student->id)
            ->where('status', 'in_progress')
            ->first();

        if ($inProgress) {
            if ($inProgress->expires_at && now()->greaterThan($inProgress->expires_at)) {
                return $this->submitAttempt($inProgress);
            }

            return $inProgress;
        }

        $completedCount = QuizAttempt::where('quiz_id', $quiz->id)
            ->where('student_id', $student->id)
            ->count();

        $questionIds = $quiz->quizQuestions()->orderBy('sort_order')->pluck('question_id')->toArray();
        if ($quiz->randomize_questions) {
            shuffle($questionIds);
        }

        return QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'student_id' => $student->id,
            'attempt_number' => $completedCount + 1,
            'question_order' => $questionIds,
            'started_at' => now(),
            'expires_at' => now()->addMinutes(max(5, (int) $quiz->duration_minutes)),
            'status' => 'in_progress',
        ]);
    }

    public function saveAnswer(QuizAttempt $attempt, Question $question, array $payload): QuizAnswer
    {
        $subjectContext = $question->subject?->subject_type ?? 'general';
        $answerJson = null;
        $answerHtml = null;

        if ($question->question_type === 'essay') {
            $compiled = $this->contentService->compileWithFallback($payload['answer_json'] ?? null, $payload['answer_text'] ?? '', $subjectContext);
            $answerJson = $compiled['json'];
            $answerHtml = $compiled['html'];
        }

        $selectedOptionIds = null;
        if (isset($payload['selected_option_ids'])) {
            $selectedOptionIds = is_array($payload['selected_option_ids'])
                ? array_values(array_map('intval', $payload['selected_option_ids']))
                : [(int) $payload['selected_option_ids']];
        } elseif (isset($payload['option_id'])) {
            $selectedOptionIds = [(int) $payload['option_id']];
        }

        return QuizAnswer::updateOrCreate(
            [
                'quiz_attempt_id' => $attempt->id,
                'question_id' => $question->id,
            ],
            [
                'selected_option_ids' => $selectedOptionIds,
                'answer_text' => isset($payload['answer_text']) ? trim((string) $payload['answer_text']) : null,
                'answer_numeric' => isset($payload['answer_numeric']) && $payload['answer_numeric'] !== '' ? (float) $payload['answer_numeric'] : null,
                'answer_json' => $answerJson,
                'answer_html' => $answerHtml,
                'is_flagged' => (bool) ($payload['is_flagged'] ?? false),
            ]
        );
    }

    /**
     * Submit a quiz attempt and run auto-grading across all objective & numeric questions.
     */
    public function submitAttempt(QuizAttempt $attempt, array $submittedAnswers = []): QuizAttempt
    {
        return DB::transaction(function () use ($attempt, $submittedAnswers) {
            $quiz = $attempt->quiz()->with(['course', 'quizQuestions.question.options'])->firstOrFail();

            foreach ($submittedAnswers as $questionId => $ansPayload) {
                $quizQ = $quiz->quizQuestions->firstWhere('question_id', (int) $questionId);
                if ($quizQ && $quizQ->question && is_array($ansPayload)) {
                    $this->saveAnswer($attempt, $quizQ->question, $ansPayload);
                }
            }

            $answersByQ = $attempt->answers()->get()->keyBy('question_id');
            $totalPossiblePoints = (float) $quiz->quizQuestions->sum('points');
            $earnedAutoPoints = 0.0;
            $earnedManualPoints = 0.0;
            $hasEssay = false;

            foreach ($quiz->quizQuestions as $quizQuestion) {
                $question = $quizQuestion->question;
                if (! $question) {
                    continue;
                }

                $maxPoints = (float) $quizQuestion->points;
                /** @var QuizAnswer|null $answer */
                $answer = $answersByQ->get($question->id);

                if (! $answer) {
                    $answer = QuizAnswer::create([
                        'quiz_attempt_id' => $attempt->id,
                        'question_id' => $question->id,
                        'is_correct' => false,
                        'points_awarded' => 0,
                    ]);
                }

                if ($question->question_type === 'essay') {
                    $hasEssay = true;
                    if ($answer->points_awarded !== null) {
                        $earnedManualPoints += (float) $answer->points_awarded;
                    }
                    continue;
                }

                $evaluation = $this->evaluateObjectiveQuestion($question, $answer, $maxPoints);
                $answer->update([
                    'is_correct' => $evaluation['is_correct'],
                    'points_awarded' => $evaluation['points'],
                ]);

                $earnedAutoPoints += $evaluation['points'];
            }

            // Normalize score to 0 - 100 scale
            $divisor = $totalPossiblePoints > 0 ? $totalPossiblePoints : 100.0;
            $normalizedAuto = round(($earnedAutoPoints / $divisor) * 100, 2);
            $normalizedManual = round(($earnedManualPoints / $divisor) * 100, 2);
            $totalScore = min(100.0, round($normalizedAuto + $normalizedManual, 2));

            $attempt->update([
                'submitted_at' => $attempt->submitted_at ?? now(),
                'status' => $hasEssay ? 'submitted' : 'graded',
                'auto_score' => $normalizedAuto,
                'manual_score' => $normalizedManual,
                'total_score' => $totalScore,
            ]);

            $this->gradingService->recalculateCourseGrade($quiz->course, $attempt->student);

            return $attempt->fresh(['answers.question.options', 'quiz.course.subject']);
        });
    }

    protected function evaluateObjectiveQuestion(Question $question, QuizAnswer $answer, float $maxPoints): array
    {
        $type = $question->question_type;

        if ($type === 'multiple_choice' || $type === 'true_false') {
            $correctOptionIds = $question->options->where('is_correct', true)->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
            $selected = array_map('intval', $answer->selected_option_ids ?? []);

            if (! empty($correctOptionIds) && count($selected) === 1 && in_array($selected[0], $correctOptionIds, true)) {
                return ['is_correct' => true, 'points' => $maxPoints];
            }

            // Fallback for true_false stored in correct_answer_payload
            if ($type === 'true_false' && isset($question->correct_answer_payload['boolean']) && $answer->answer_text !== null) {
                $expected = (bool) $question->correct_answer_payload['boolean'];
                $given = filter_var($answer->answer_text, FILTER_VALIDATE_BOOLEAN);
                if ($expected === $given) {
                    return ['is_correct' => true, 'points' => $maxPoints];
                }
            }

            return ['is_correct' => false, 'points' => 0.0];
        }

        if ($type === 'multiple_answer') {
            $correctIds = $question->options->where('is_correct', true)->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();
            $selectedIds = collect($answer->selected_option_ids ?? [])->map(fn ($id) => (int) $id)->sort()->values()->all();

            $isCorrect = ! empty($correctIds) && $correctIds === $selectedIds;

            return ['is_correct' => $isCorrect, 'points' => $isCorrect ? $maxPoints : 0.0];
        }

        if ($type === 'numeric') {
            $expected = (float) ($question->correct_answer_payload['value'] ?? 0.0);
            $tolerance = (float) ($question->correct_answer_payload['tolerance'] ?? 0.01);
            $given = $answer->answer_numeric !== null
                ? (float) $answer->answer_numeric
                : (is_numeric($answer->answer_text) ? (float) $answer->answer_text : null);

            if ($given !== null && abs($given - $expected) <= $tolerance) {
                return ['is_correct' => true, 'points' => $maxPoints];
            }

            return ['is_correct' => false, 'points' => 0.0];
        }

        if ($type === 'short_answer') {
            $acceptedList = $question->correct_answer_payload['accepted'] ?? [];
            $given = mb_strtolower(trim((string) $answer->answer_text));

            foreach ($acceptedList as $accepted) {
                if ($given !== '' && $given === mb_strtolower(trim((string) $accepted))) {
                    return ['is_correct' => true, 'points' => $maxPoints];
                }
            }

            return ['is_correct' => false, 'points' => 0.0];
        }

        return ['is_correct' => false, 'points' => 0.0];
    }
}

