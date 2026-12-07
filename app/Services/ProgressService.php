<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonDiscussion;
use App\Models\LessonProgress;
use App\Models\User;

class ProgressService
{
    public function __construct(
        protected ContentService $contentService
    ) {}

    public function recordAccess(Lesson $lesson, User $student, int $additionalSeconds = 0, int $videoSeconds = 0): LessonProgress
    {
        $progress = LessonProgress::firstOrNew([
            'lesson_id' => $lesson->id,
            'student_id' => $student->id,
        ]);

        if (! $progress->exists || $progress->status === 'not_started') {
            $progress->status = 'in_progress';
            $progress->progress_percent = max((int) $progress->progress_percent, 35);
        }

        $progress->time_spent_seconds = (int) $progress->time_spent_seconds + max(0, $additionalSeconds);
        $progress->video_watched_seconds = max((int) $progress->video_watched_seconds, max(0, $videoSeconds));
        $progress->last_accessed_at = now();
        $progress->save();

        return $progress;
    }

    public function markCompleted(Lesson $lesson, User $student, int $additionalSeconds = 60): LessonProgress
    {
        $progress = LessonProgress::firstOrNew([
            'lesson_id' => $lesson->id,
            'student_id' => $student->id,
        ]);

        $progress->status = 'completed';
        $progress->progress_percent = 100;
        $progress->time_spent_seconds = (int) $progress->time_spent_seconds + max(0, $additionalSeconds);
        $progress->last_accessed_at = now();
        $progress->completed_at = now();
        $progress->save();

        return $progress;
    }

    public function getCourseProgressForStudent(Course $course, User $student): array
    {
        $allLessonIds = $course->chapters->flatMap->lessons->pluck('id')->values()->all();
        $totalLessons = count($allLessonIds);

        if ($totalLessons === 0) {
            return [
                'total_lessons' => 0,
                'completed_lessons' => 0,
                'progress_percent' => 0,
                'percent' => 0,
                'time_spent_minutes' => 0,
                'is_completed' => false,
            ];
        }

        $completedCount = LessonProgress::where('student_id', $student->id)
            ->whereIn('lesson_id', $allLessonIds)
            ->where('status', 'completed')
            ->count();

        $totalSeconds = (int) LessonProgress::where('student_id', $student->id)
            ->whereIn('lesson_id', $allLessonIds)
            ->sum('time_spent_seconds');

        $percent = round(($completedCount / $totalLessons) * 100);

        return [
            'total_lessons' => $totalLessons,
            'completed_lessons' => $completedCount,
            'progress_percent' => $percent,
            'percent' => $percent,
            'time_spent_minutes' => round($totalSeconds / 60),
            'is_completed' => $completedCount >= $totalLessons,
        ];
    }

    public function getContinueLearningItem(User $student): ?array
    {
        $lastProgress = LessonProgress::with(['lesson.chapter.course.subject'])
            ->where('student_id', $student->id)
            ->where('status', 'in_progress')
            ->orderByDesc('last_accessed_at')
            ->first();

        if (! $lastProgress || ! $lastProgress->lesson) {
            $lastProgress = LessonProgress::with(['lesson.chapter.course.subject'])
                ->where('student_id', $student->id)
                ->orderByDesc('last_accessed_at')
                ->first();
        }

        if (! $lastProgress || ! $lastProgress->lesson) {
            return null;
        }

        $lesson = $lastProgress->lesson;
        $chapter = $lesson->chapter;
        $course = $chapter?->course;

        if (! $course) {
            return null;
        }

        return [
            'lesson' => $lesson,
            'chapter' => $chapter,
            'course' => $course,
            'subject' => $course->subject,
            'progress' => $lastProgress,
            'progress_percent' => (int) $lastProgress->progress_percent,
            'last_accessed_at' => $lastProgress->last_accessed_at,
            'action_url' => route('student.lessons.show', [$course, $lesson]),
        ];
    }

    public function addDiscussionComment(Lesson $lesson, User $user, array $data): LessonDiscussion
    {
        $subjectContext = $lesson->chapter?->course?->subject?->subject_type ?? 'general';
        $compiled = $this->contentService->compileWithFallback($data['comment_json'] ?? null, $data['comment_text'] ?? '', $subjectContext);

        return LessonDiscussion::create([
            'lesson_id' => $lesson->id,
            'user_id' => $user->id,
            'parent_id' => ! empty($data['parent_id']) ? (int) $data['parent_id'] : null,
            'comment_json' => $compiled['json'],
            'comment_html' => $compiled['html'],
            'comment_text' => $compiled['plain_text'] ?: ($data['comment_text'] ?? ''),
        ]);
    }
}
