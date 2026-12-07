<?php

namespace App\Services;

use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Grade;
use App\Models\PortalNotification;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class GradingService
{
    public function __construct(
        protected ContentService $contentService
    ) {}

    public function gradeAssignmentSubmission(AssignmentSubmission $submission, array $data, User $grader): AssignmentSubmission
    {
        return DB::transaction(function () use ($submission, $data, $grader) {
            $assignment = $submission->assignment()->with('course.subject')->firstOrFail();
            $subjectContext = $assignment->course?->subject?->subject_type ?? 'general';
            $compiledFeedback = $this->contentService->compileWithFallback($data['feedback_json'] ?? null, $data['feedback_text'] ?? '', $subjectContext);

            $maxScore = (float) $assignment->max_score;
            $score = min($maxScore, max(0.0, (float) ($data['score'] ?? 0)));

            $submission->update([
                'score' => $score,
                'feedback_json' => $compiledFeedback['json'],
                'feedback_html' => $compiledFeedback['html'],
                'status' => 'graded',
                'graded_by' => $grader->id,
                'graded_at' => now(),
            ]);

            $this->recalculateCourseGrade($assignment->course, $submission->student);

            PortalNotification::create([
                'user_id' => $submission->student_id,
                'type' => 'assignment.graded',
                'title' => 'Tugas Dinilai: ' . $assignment->title,
                'body' => "Nilai Anda: {$score} / {$maxScore}. Klik untuk melihat pembahasan & umpan balik guru.",
                'action_url' => route('student.assignments.show', $assignment),
            ]);

            return $submission->fresh(['assignment.course', 'student', 'grader']);
        });
    }

    public function gradeQuizEssayAnswer(QuizAnswer $answer, float $pointsAwarded, ?string $feedback, User $grader): QuizAttempt
    {
        return DB::transaction(function () use ($answer, $pointsAwarded, $feedback) {
            $attempt = $answer->attempt()->with(['quiz.course', 'quiz.quizQuestions', 'student'])->firstOrFail();
            $quizQuestion = $attempt->quiz->quizQuestions->firstWhere('question_id', $answer->question_id);
            $maxPoints = $quizQuestion ? (float) $quizQuestion->points : 10.0;
            $clamped = min($maxPoints, max(0.0, $pointsAwarded));

            $answer->update([
                'points_awarded' => $clamped,
                'is_correct' => $clamped >= ($maxPoints * 0.6),
                'teacher_feedback' => $feedback,
            ]);

            $totalPossible = (float) $attempt->quiz->quizQuestions->sum('points');
            $divisor = $totalPossible > 0 ? $totalPossible : 100.0;

            $allAnswers = $attempt->answers()->with('question')->get();
            $manualPoints = $allAnswers->filter(fn ($a) => $a->question?->question_type === 'essay')->sum('points_awarded');
            $normalizedManual = round(($manualPoints / $divisor) * 100, 2);
            $totalScore = min(100.0, round((float) $attempt->auto_score + $normalizedManual, 2));

            $attempt->update([
                'manual_score' => $normalizedManual,
                'total_score' => $totalScore,
                'status' => 'graded',
            ]);

            $this->recalculateCourseGrade($attempt->quiz->course, $attempt->student);

            return $attempt->fresh(['answers.question', 'student']);
        });
    }

    public function recalculateCourseGrade(Course $course, User $student): Grade
    {
        $assignmentIds = $course->assignments()->pluck('id');
        $assignmentAvg = 0.0;
        if ($assignmentIds->isNotEmpty()) {
            $avg = AssignmentSubmission::whereIn('assignment_id', $assignmentIds)
                ->where('student_id', $student->id)
                ->whereNotNull('score')
                ->avg('score');
            $assignmentAvg = $avg !== null ? round((float) $avg, 2) : 0.0;
        }

        $quizIds = $course->quizzes()->whereIn('quiz_type', ['practice', 'quiz'])->pluck('id');
        $quizAvg = 0.0;
        if ($quizIds->isNotEmpty()) {
            $avg = QuizAttempt::whereIn('quiz_id', $quizIds)
                ->where('student_id', $student->id)
                ->whereIn('status', ['submitted', 'graded'])
                ->avg('total_score');
            $quizAvg = $avg !== null ? round((float) $avg, 2) : 0.0;
        }

        $examIds = $course->quizzes()->whereIn('quiz_type', ['midterm', 'final_exam'])->pluck('id');
        $examScore = 0.0;
        if ($examIds->isNotEmpty()) {
            $avg = QuizAttempt::whereIn('quiz_id', $examIds)
                ->where('student_id', $student->id)
                ->whereIn('status', ['submitted', 'graded'])
                ->max('total_score');
            $examScore = $avg !== null ? round((float) $avg, 2) : 0.0;
        }

        // Weighted calculation based on components that have been assessed
        $weights = [];
        if ($assignmentAvg > 0) {
            $weights[] = ['score' => $assignmentAvg, 'weight' => 0.35];
        }
        if ($quizAvg > 0) {
            $weights[] = ['score' => $quizAvg, 'weight' => 0.30];
        }
        if ($examScore > 0) {
            $weights[] = ['score' => $examScore, 'weight' => 0.35];
        }

        $finalScore = 0.0;
        if (! empty($weights)) {
            $totalWeight = array_sum(array_column($weights, 'weight'));
            $weightedSum = array_reduce($weights, fn ($carry, $item) => $carry + ($item['score'] * $item['weight']), 0.0);
            $finalScore = round($weightedSum / $totalWeight, 2);
        }

        return Grade::updateOrCreate(
            [
                'course_id' => $course->id,
                'student_id' => $student->id,
            ],
            [
                'semester_id' => $course->semester_id,
                'assignment_avg' => $assignmentAvg,
                'quiz_avg' => $quizAvg,
                'exam_score' => $examScore,
                'final_score' => $finalScore,
                'letter_grade' => $this->toLetterGrade($finalScore),
            ]
        );
    }

    public function toLetterGrade(float $score): string
    {
        return match (true) {
            $score >= 90 => 'A',
            $score >= 82 => 'A-',
            $score >= 75 => 'B+',
            $score >= 68 => 'B',
            $score >= 60 => 'C',
            default => 'D',
        };
    }
}

