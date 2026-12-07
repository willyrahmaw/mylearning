<?php

namespace App\Services;

use App\Models\Subject;
use App\Models\TeacherSubject;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class SubjectService
{
    public function __construct(
        protected ContentService $contentService
    ) {}

    public function paginateSubjects(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = Subject::query()->withCount(['courses', 'questionBanks', 'questions']);

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['subject_type'])) {
            $query->where('subject_type', $filters['subject_type']);
        }

        if (! empty($filters['education_level'])) {
            $query->where('education_level', $filters['education_level']);
        }

        $requestedSort = $filters['sort'] ?? 'code';
        $sortField = in_array($requestedSort, ['code', 'name', 'subject_type', 'created_at'], true)
            ? $requestedSort
            : 'code';
        $sortDir = strtolower($filters['direction'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

        return $query->orderBy($sortField, $sortDir)->paginate($perPage)->withQueryString();
    }

    public function saveSubject(array $data, ?Subject $subject = null): Subject
    {
        $presets = $this->contentService->getSubjectEditorPresets();
        $subjectType = $data['subject_type'] ?? 'general';

        $payload = [
            'code' => strtoupper(trim($data['code'])),
            'name' => trim($data['name']),
            'slug' => Str::slug($data['code'] . '-' . $data['name']),
            'subject_type' => $subjectType,
            'education_level' => $data['education_level'] ?? ($subject?->education_level ?? 'all'),
            'editor_preset' => $presets[$subjectType] ?? ['label' => 'Umum', 'snippets' => []],
            'description' => $data['description'] ?? null,
            'is_active' => isset($data['is_active']) ? (bool) $data['is_active'] : true,
        ];

        if ($subject) {
            $subject->update($payload);

            return $subject->fresh();
        }

        return Subject::create($payload);
    }

    public function assignTeacher(int $teacherId, int $subjectId, int $classId, int $semesterId): TeacherSubject
    {
        return TeacherSubject::updateOrCreate(
            [
                'subject_id' => $subjectId,
                'class_id' => $classId,
                'semester_id' => $semesterId,
            ],
            [
                'teacher_id' => $teacherId,
            ]
        );
    }
}
