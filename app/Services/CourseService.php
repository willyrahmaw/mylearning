<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Chapter;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CourseService
{
    public function getActiveSemester(): ?Semester
    {
        return Semester::with('academicYear')->where('is_active', true)->first()
            ?? Semester::with('academicYear')->latest('id')->first();
    }

    public function getOrCreateDefaultAcademicYear(): AcademicYear
    {
        return AcademicYear::where('is_active', true)->first()
            ?? AcademicYear::latest('id')->first()
            ?? AcademicYear::create([
                'name' => 'General',
                'start_date' => '2026-01-01',
                'end_date' => '2030-12-31',
                'is_active' => true,
            ]);
    }

    public function getOrCreateDefaultSemester(): Semester
    {
        $semester = $this->getActiveSemester();
        if ($semester) {
            return $semester;
        }

        $year = $this->getOrCreateDefaultAcademicYear();

        return Semester::create([
            'academic_year_id' => $year->id,
            'code' => '1',
            'name' => 'Program Reguler',
            'is_active' => true,
        ]);
    }

    public function setActiveSemester(Semester $semester): Semester
    {
        return DB::transaction(function () use ($semester) {
            AcademicYear::query()->update(['is_active' => false]);
            Semester::query()->update(['is_active' => false]);

            $semester->academicYear()->update(['is_active' => true]);
            $semester->update(['is_active' => true]);

            return $semester->fresh('academicYear');
        });
    }

    public function paginateClasses(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = SchoolClass::query()
            ->with(['academicYear', 'homeroomTeacher'])
            ->withCount(['enrollments', 'courses']);

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhereHas('homeroomTeacher', fn ($t) => $t->where('name', 'like', "%{$search}%"));
            });
        }

        if (! empty($filters['grade_level'])) {
            $query->where('grade_level', $filters['grade_level']);
        }

        if (! empty($filters['education_level'])) {
            $eduLevel = strtolower((string) $filters['education_level']);
            $query->where(function ($q) use ($eduLevel) {
                $q->where('education_level', $eduLevel);
                if ($eduLevel === 'sd') {
                    $q->orWhereIn('grade_level', ['1', '2', '3', '4', '5', '6']);
                } elseif ($eduLevel === 'smp') {
                    $q->orWhereIn('grade_level', ['7', '8', '9']);
                } elseif ($eduLevel === 'sma') {
                    $q->orWhereIn('grade_level', ['10', '11', '12']);
                }
            });
        }

        $requestedSort = $filters['sort'] ?? 'name';
        $sortField = in_array($requestedSort, ['name', 'grade_level', 'capacity', 'created_at'], true)
            ? $requestedSort
            : 'name';
        $sortDir = strtolower($filters['direction'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

        return $query->orderBy($sortField, $sortDir)->paginate($perPage)->withQueryString();
    }

    public function saveClass(array $data, ?SchoolClass $schoolClass = null): SchoolClass
    {
        $academicYearId = ! empty($data['academic_year_id'])
            ? (int) $data['academic_year_id']
            : ($schoolClass?->academic_year_id ?? $this->getOrCreateDefaultAcademicYear()->id);

        $grade = (int) $data['grade_level'];
        $eduLevel = ! empty($data['education_level'])
            ? $data['education_level']
            : ($grade >= 1 && $grade <= 6 ? 'sd' : ($grade >= 7 && $grade <= 9 ? 'smp' : 'sma'));

        $payload = [
            'academic_year_id' => $academicYearId,
            'homeroom_teacher_id' => $data['homeroom_teacher_id'] ?? null,
            'name' => trim($data['name']),
            'grade_level' => (string) $data['grade_level'],
            'education_level' => $eduLevel,
            'capacity' => (int) ($data['capacity'] ?? 36),
        ];

        if ($schoolClass) {
            $schoolClass->update($payload);

            return $schoolClass->fresh(['academicYear', 'homeroomTeacher']);
        }

        return SchoolClass::create($payload);
    }

    public function enrollStudent(int $studentId, int $classId, int $semesterId, string $status = 'active'): Enrollment
    {
        return Enrollment::updateOrCreate(
            [
                'student_id' => $studentId,
                'class_id' => $classId,
                'semester_id' => $semesterId,
            ],
            [
                'status' => $status,
                'enrolled_at' => now(),
            ]
        );
    }

    public function paginateCoursesForUser(User $user, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = Course::query()
            ->with(['subject', 'schoolClass', 'teacher', 'semester.academicYear'])
            ->withCount(['chapters', 'lessons', 'assignments', 'quizzes']);

        if ($user->isTeacher()) {
            $query->where('teacher_id', $user->id);
        } elseif ($user->isStudent()) {
            $enrolledClassIds = $user->enrollments()->where('status', 'active')->pluck('class_id');
            $level = $user->educationLevel();

            $query->where('status', 'published');

            if ($enrolledClassIds->isNotEmpty()) {
                $query->where(function ($q) use ($enrolledClassIds, $level) {
                    $q->whereIn('class_id', $enrolledClassIds);
                    if ($level) {
                        $q->orWhere('education_level', $level)
                          ->orWhereHas('schoolClass', fn ($sc) => $sc->where('education_level', $level));
                    }
                });
            } elseif ($level) {
                $query->where(function ($q) use ($level) {
                    $q->where('education_level', $level)
                      ->orWhereHas('schoolClass', fn ($sc) => $sc->where('education_level', $level));
                });
            }
        }

        if (! empty($filters['education_level'])) {
            $eduLevel = strtolower(trim((string) $filters['education_level']));
            $query->where(function ($q) use ($eduLevel) {
                $q->where('education_level', $eduLevel)
                  ->orWhereHas('schoolClass', fn ($sc) => $sc->where('education_level', $eduLevel));
            });
        }

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhereHas('subject', fn ($s) => $s->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"))
                    ->orWhereHas('schoolClass', fn ($c) => $c->where('name', 'like', "%{$search}%"));
            });
        }

        if (! empty($filters['subject_id'])) {
            $query->where('subject_id', (int) $filters['subject_id']);
        }

        if (! empty($filters['subject'])) {
            $code = strtoupper(trim((string) $filters['subject']));
            $query->whereHas('subject', fn ($s) => $s->where('code', $code));
        }

        if (! empty($filters['class_id'])) {
            $query->where('class_id', (int) $filters['class_id']);
        }

        $requestedCourseSort = $filters['sort'] ?? 'title';
        $sortField = in_array($requestedCourseSort, ['title', 'status', 'created_at'], true)
            ? $requestedCourseSort
            : 'title';
        $sortDir = strtolower($filters['direction'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

        return $query->orderBy($sortField, $sortDir)->paginate($perPage)->withQueryString();
    }

    public function saveCourse(array $data, ?Course $course = null): Course
    {
        $objectives = $data['learning_objectives'] ?? [];
        if (is_string($objectives)) {
            $objectives = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $objectives) ?: [])));
        }

        $semesterId = ! empty($data['semester_id'])
            ? (int) $data['semester_id']
            : ($course?->semester_id ?? $this->getOrCreateDefaultSemester()->id);

        $slugBase = Str::slug(($data['title'] ?? 'course') . '-' . ($data['class_id'] ?? ''));

        $schoolClass = SchoolClass::find($data['class_id'] ?? $course?->class_id);
        $eduLevel = $data['education_level'] ?? $schoolClass?->educationLevel() ?? 'sma';

        $payload = [
            'subject_id' => (int) $data['subject_id'],
            'class_id' => (int) $data['class_id'],
            'teacher_id' => (int) $data['teacher_id'],
            'semester_id' => $semesterId,
            'title' => trim($data['title']),
            'slug' => $course?->slug ?? ($slugBase . '-' . substr(md5((string) microtime(true)), 0, 5)),
            'description' => $data['description'] ?? null,
            'learning_objectives' => $objectives,
            'status' => $data['status'] ?? 'published',
            'education_level' => $eduLevel,
        ];

        if ($course) {
            $course->update($payload);

            return $course->fresh(['subject', 'schoolClass', 'teacher', 'semester']);
        }

        return Course::create($payload);
    }

    public function saveChapter(Course $course, array $data, ?Chapter $chapter = null): Chapter
    {
        $nextOrder = $chapter?->sort_order ?? (($course->chapters()->max('sort_order') ?? 0) + 1);

        $payload = [
            'course_id' => $course->id,
            'title' => trim($data['title']),
            'description' => $data['description'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? $nextOrder),
            'is_published' => isset($data['is_published']) ? (bool) $data['is_published'] : true,
        ];

        if ($chapter) {
            $chapter->update($payload);

            return $chapter->fresh();
        }

        return Chapter::create($payload);
    }
}
