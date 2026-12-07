<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;

class AssignmentService
{
    public function __construct(
        protected ContentService $contentService
    ) {}

    public function paginateAssignmentsForUser(User $user, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = Assignment::query()
            ->with(['course.subject', 'course.schoolClass', 'chapter', 'creator'])
            ->withCount('submissions');

        if ($user->isTeacher()) {
            $query->whereHas('course', fn ($q) => $q->where('teacher_id', $user->id));
        } elseif ($user->isStudent()) {
            $classIds = $user->enrollments()->where('status', 'active')->pluck('class_id');
            $query->whereHas('course', fn ($q) => $q->whereIn('class_id', $classIds))
                ->where('status', 'published')
                ->with(['submissions' => fn ($q) => $q->where('student_id', $user->id)]);
        }

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhereHas('course.subject', fn ($s) => $s->where('name', 'like', "%{$search}%"));
            });
        }

        if (! empty($filters['course_id'])) {
            $query->where('course_id', (int) $filters['course_id']);
        }

        $requestedSort = $filters['sort'] ?? 'due_at';
        $sortField = in_array($requestedSort, ['title', 'due_at', 'max_score', 'created_at'], true)
            ? $requestedSort
            : 'due_at';
        $sortDir = strtolower($filters['direction'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

        return $query->orderBy($sortField, $sortDir)->paginate($perPage)->withQueryString();
    }

    public function saveAssignment(Course $course, array $data, User $actor, ?Assignment $assignment = null): Assignment
    {
        $subjectContext = $course->subject?->subject_type ?? 'general';
        $compiled = $this->contentService->compileWithFallback($data['instructions_json'] ?? null, $data['instructions_text'] ?? '', $subjectContext);

        $attachmentPath = $assignment?->attachment_path;
        if (! empty($data['attachment']) && $data['attachment'] instanceof UploadedFile) {
            $attachmentPath = $data['attachment']->store('assignments/' . $course->id, 'public');
        }

        $payload = [
            'course_id' => $course->id,
            'chapter_id' => ! empty($data['chapter_id']) ? (int) $data['chapter_id'] : null,
            'created_by' => $assignment?->created_by ?? $actor->id,
            'title' => trim($data['title']),
            'instructions_json' => $compiled['json'],
            'instructions_html' => $compiled['html'],
            'attachment_path' => $attachmentPath,
            'submission_types' => $data['submission_types'] ?? ['rich_text', 'file'],
            'allowed_extensions' => $data['allowed_extensions'] ?? ['pdf', 'doc', 'docx', 'jpg', 'png'],
            'max_score' => (float) ($data['max_score'] ?? 100),
            'due_at' => $data['due_at'] ?? now()->addDays(7),
            'allow_late_submission' => isset($data['allow_late_submission']) ? (bool) $data['allow_late_submission'] : true,
            'status' => $data['status'] ?? 'published',
        ];

        if ($assignment) {
            $assignment->update($payload);

            return $assignment->fresh(['course.subject', 'chapter']);
        }

        return Assignment::create($payload);
    }

    public function submitAssignment(Assignment $assignment, User $student, array $data): AssignmentSubmission
    {
        $subjectContext = $assignment->course?->subject?->subject_type ?? 'general';
        $compiled = $this->contentService->compileWithFallback($data['answer_json'] ?? null, $data['answer_text'] ?? '', $subjectContext);

        $existing = AssignmentSubmission::where('assignment_id', $assignment->id)
            ->where('student_id', $student->id)
            ->first();

        $filePath = $existing?->file_path;
        $fileName = $existing?->file_name;

        if (! empty($data['attachment']) && $data['attachment'] instanceof UploadedFile) {
            $filePath = $data['attachment']->store('submissions/' . $assignment->id, 'public');
            $fileName = $data['attachment']->getClientOriginalName();
        }

        $isLate = $assignment->due_at ? now()->greaterThan($assignment->due_at) : false;

        return AssignmentSubmission::updateOrCreate(
            [
                'assignment_id' => $assignment->id,
                'student_id' => $student->id,
            ],
            [
                'answer_json' => $compiled['json'],
                'answer_html' => $compiled['html'],
                'file_path' => $filePath,
                'file_name' => $fileName,
                'submitted_at' => now(),
                'is_late' => $isLate,
                'status' => 'submitted',
            ]
        );
    }
}
