<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SchoolClassRequest;
use App\Http\Requests\SubjectRequest;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\TeacherSubject;
use App\Models\User;
use App\Services\ContentService;
use App\Services\CourseService;
use App\Services\SubjectService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AcademicController extends Controller
{
    public function __construct(
        protected CourseService $courseService,
        protected SubjectService $subjectService,
        protected ContentService $contentService
    ) {}

    public function academicYears(): View
    {
        $academicYears = AcademicYear::with('semesters')->orderByDesc('name')->paginate(10);

        return view('admin.academic-years.index', [
            'academicYears' => $academicYears,
        ]);
    }

    public function storeAcademicYear(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'semester_code' => ['required', 'in:1,2'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $year = AcademicYear::updateOrCreate(
            ['name' => trim($validated['name'])],
            [
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'is_active' => (bool) ($validated['is_active'] ?? false),
            ]
        );

        $semName = $validated['semester_code'] === '1' ? 'Semester Ganjil' : 'Semester Genap';
        $semester = Semester::updateOrCreate(
            ['academic_year_id' => $year->id, 'code' => $validated['semester_code']],
            ['name' => $semName, 'is_active' => (bool) ($validated['is_active'] ?? false)]
        );

        if (! empty($validated['is_active'])) {
            $this->courseService->setActiveSemester($semester);
        }

        return back()->with('success', 'Tahun ajaran & semester berhasil disimpan.');
    }

    public function destroyAcademicYear(AcademicYear $academicYear): RedirectResponse
    {
        if ($academicYear->is_active) {
            return back()->with('error', 'Tahun ajaran yang sedang aktif tidak dapat dihapus.');
        }

        $academicYear->delete();

        return back()->with('success', 'Tahun ajaran berhasil dihapus.');
    }

    public function activateSemester(Semester $semester): RedirectResponse
    {
        $this->courseService->setActiveSemester($semester);

        return back()->with('success', "Periode akademik {$semester->academicYear->name} ({$semester->name}) diaktifkan.");
    }

    public function classes(Request $request): View
    {
        $classes = $this->courseService->paginateClasses($request->all(), 12);
        $academicYears = AcademicYear::orderByDesc('name')->get();
        $teachers = User::whereHas('role', fn ($q) => $q->where('slug', 'teacher'))->orderBy('name')->get();

        $stats = [
            'total' => SchoolClass::count(),
            'sd' => SchoolClass::where('education_level', 'sd')->orWhereIn('grade_level', ['1', '2', '3', '4', '5', '6'])->count(),
            'smp' => SchoolClass::where('education_level', 'smp')->orWhereIn('grade_level', ['7', '8', '9'])->count(),
            'sma' => SchoolClass::where('education_level', 'sma')->orWhereIn('grade_level', ['10', '11', '12'])->count(),
        ];

        return view('admin.classes.index', [
            'classes' => $classes,
            'academicYears' => $academicYears,
            'teachers' => $teachers,
            'stats' => $stats,
        ]);
    }

    public function storeClass(SchoolClassRequest $request): RedirectResponse
    {
        $this->courseService->saveClass($request->validated());

        return back()->with('success', 'Data kelas / rombongan belajar berhasil ditambahkan.');
    }

    public function updateClass(SchoolClassRequest $request, SchoolClass $schoolClass): RedirectResponse
    {
        $this->courseService->saveClass($request->validated(), $schoolClass);

        return back()->with('success', 'Data kelas berhasil diperbarui.');
    }

    public function destroyClass(SchoolClass $schoolClass): RedirectResponse
    {
        $schoolClass->delete();

        return back()->with('success', 'Kelas berhasil dihapus.');
    }

    public function subjects(Request $request): View
    {
        $subjects = $this->subjectService->paginateSubjects($request->all(), 12);

        $stats = [
            'total' => Subject::count(),
            'math_physics' => Subject::whereIn('subject_type', ['mathematics', 'physics'])->count(),
            'chemistry' => Subject::where('subject_type', 'chemistry')->count(),
            'javanese' => Subject::where('subject_type', 'javanese')->count(),
        ];

        return view('admin.subjects.index', [
            'subjects' => $subjects,
            'stats' => $stats,
        ]);
    }

    public function storeSubject(SubjectRequest $request): RedirectResponse
    {
        $this->subjectService->saveSubject($request->validated());

        return back()->with('success', 'Mata pelajaran berhasil disimpan ke Learning Engine.');
    }

    public function updateSubject(SubjectRequest $request, Subject $subject): RedirectResponse
    {
        $this->subjectService->saveSubject($request->validated(), $subject);

        return back()->with('success', 'Mata pelajaran berhasil diperbarui.');
    }

    public function destroySubject(Subject $subject): RedirectResponse
    {
        $subject->delete();

        return back()->with('success', 'Mata pelajaran berhasil dihapus.');
    }

    public function enrollments(Request $request): View
    {
        $enrollmentsQuery = Enrollment::with(['student', 'schoolClass', 'semester.academicYear'])->latest();
        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $enrollmentsQuery->whereHas('student', fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
        }
        if ($request->filled('class_id')) {
            $enrollmentsQuery->where('class_id', (int) $request->input('class_id'));
        }

        $teacherSubjects = TeacherSubject::with(['teacher', 'subject', 'schoolClass', 'semester.academicYear'])->latest()->get();
        $students = User::whereHas('role', fn ($q) => $q->where('slug', 'like', 'student%'))->orderBy('name')->get();
        $teachers = User::whereHas('role', fn ($q) => $q->where('slug', 'teacher'))->orderBy('name')->get();
        $classes = SchoolClass::orderBy('name')->get();
        $subjects = Subject::orderBy('code')->get();
        $semesters = Semester::with('academicYear')->orderByDesc('is_active')->get();

        $stats = [
            'total_enrollments' => Enrollment::count(),
            'total_teacher_subjects' => TeacherSubject::count(),
            'total_classes' => $classes->count(),
            'total_subjects' => $subjects->count(),
        ];

        return view('admin.enrollments.index', [
            'enrollments' => $enrollmentsQuery->paginate(12)->withQueryString(),
            'teacherSubjects' => $teacherSubjects,
            'students' => $students,
            'teachers' => $teachers,
            'classes' => $classes,
            'subjects' => $subjects,
            'semesters' => $semesters,
            'stats' => $stats,
        ]);
    }

    public function storeEnrollment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'exists:users,id'],
            'class_id' => ['required', 'exists:classes,id'],
            'semester_id' => ['nullable', 'exists:semesters,id'],
        ]);

        $semesterId = ! empty($validated['semester_id'])
            ? (int) $validated['semester_id']
            : $this->courseService->getOrCreateDefaultSemester()->id;

        $this->courseService->enrollStudent(
            (int) $validated['student_id'],
            (int) $validated['class_id'],
            $semesterId
        );

        return back()->with('success', 'Siswa berhasil didaftarkan (enrolled) ke kelas.');
    }

    public function assignTeacherSubject(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'teacher_id' => ['required', 'exists:users,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'class_id' => ['required', 'exists:classes,id'],
            'semester_id' => ['nullable', 'exists:semesters,id'],
        ]);

        $semesterId = ! empty($validated['semester_id'])
            ? (int) $validated['semester_id']
            : $this->courseService->getOrCreateDefaultSemester()->id;

        $assignment = $this->subjectService->assignTeacher(
            (int) $validated['teacher_id'],
            (int) $validated['subject_id'],
            (int) $validated['class_id'],
            $semesterId
        );

        // Also ensure a Course shell exists for this teacher/subject/class/semester
        $subject = Subject::findOrFail($validated['subject_id']);
        $schoolClass = SchoolClass::findOrFail($validated['class_id']);

        $existingCourse = Course::where('subject_id', $subject->id)
            ->where('class_id', $schoolClass->id)
            ->first();

        if (! $existingCourse) {
            $this->courseService->saveCourse([
                'subject_id' => $subject->id,
                'class_id' => $schoolClass->id,
                'teacher_id' => (int) $validated['teacher_id'],
                'semester_id' => $semesterId,
                'title' => "{$subject->name} — Kelas {$schoolClass->name}",
                'description' => $subject->description,
                'status' => 'published',
            ]);
        } else {
            $existingCourse->update(['teacher_id' => $assignment->teacher_id]);
        }

        return back()->with('success', 'Penugasan guru pengampu dan kursus kelas berhasil disinkronkan.');
    }

    public function destroyEnrollment(Enrollment $enrollment): RedirectResponse
    {
        $enrollment->delete();

        return back()->with('success', 'Data enrollment siswa berhasil dihapus.');
    }

    public function destroyTeacherSubject(TeacherSubject $teacherSubject): RedirectResponse
    {
        $teacherSubject->delete();

        return back()->with('success', 'Penugasan guru pengampu berhasil dihapus.');
    }

    public function announcements(Request $request): View
    {
        $query = Announcement::with(['author', 'course.subject', 'course.schoolClass']);

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('content_html', 'like', "%{$search}%");
            });
        }

        if ($request->filled('target_role')) {
            $query->where('target_role', $request->input('target_role'));
        }

        $requestedSort = $request->input('sort', 'published_at');
        $sortField = in_array($requestedSort, ['title', 'target_role', 'published_at', 'created_at'], true)
            ? $requestedSort
            : 'published_at';
        $sortDir = strtolower((string) $request->input('direction', 'desc')) === 'asc' ? 'asc' : 'desc';

        $announcements = $query->orderByDesc('is_pinned')->orderBy($sortField, $sortDir)->paginate(12)->withQueryString();
        $courses = Course::with(['subject', 'schoolClass'])->orderBy('title')->get();

        $stats = [
            'total' => Announcement::count(),
            'pinned' => Announcement::where('is_pinned', true)->count(),
            'student' => Announcement::where('target_role', 'student')->count(),
            'teacher' => Announcement::where('target_role', 'teacher')->count(),
        ];

        return view('admin.announcements.index', [
            'announcements' => $announcements,
            'courses' => $courses,
            'stats' => $stats,
        ]);
    }

    public function storeAnnouncement(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'target_role' => ['nullable', 'in:admin,teacher,student'],
            'course_id' => ['nullable', 'exists:courses,id'],
            'content_text' => ['required', 'string'],
            'is_pinned' => ['nullable', 'boolean'],
        ]);

        $compiled = $this->contentService->compile($validated['content_text']);

        Announcement::create([
            'author_id' => $request->user()->id,
            'course_id' => ! empty($validated['course_id']) ? (int) $validated['course_id'] : null,
            'target_role' => $validated['target_role'] ?: null,
            'title' => trim($validated['title']),
            'content_html' => $compiled['html'],
            'is_pinned' => (bool) ($validated['is_pinned'] ?? false),
            'published_at' => now(),
        ]);

        return back()->with('success', 'Pengumuman akademik berhasil diterbitkan.');
    }

    public function updateAnnouncement(Request $request, Announcement $announcement): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'target_role' => ['nullable', 'in:admin,teacher,student'],
            'course_id' => ['nullable', 'exists:courses,id'],
            'content_text' => ['required', 'string'],
            'is_pinned' => ['nullable', 'boolean'],
        ]);

        $compiled = $this->contentService->compile($validated['content_text']);

        $announcement->update([
            'course_id' => ! empty($validated['course_id']) ? (int) $validated['course_id'] : null,
            'target_role' => $validated['target_role'] ?: null,
            'title' => trim($validated['title']),
            'content_html' => $compiled['html'],
            'is_pinned' => (bool) ($validated['is_pinned'] ?? false),
        ]);

        return back()->with('success', 'Pengumuman akademik berhasil diperbarui.');
    }

    public function destroyAnnouncement(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        return back()->with('success', 'Pengumuman akademik berhasil dihapus.');
    }
}

