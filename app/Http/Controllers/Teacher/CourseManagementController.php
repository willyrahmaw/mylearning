<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\CourseRequest;
use App\Http\Requests\LessonRequest;
use App\Models\Chapter;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonAttachment;
use App\Models\LessonVideo;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Subject;
use App\Services\CourseService;
use App\Services\LessonService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CourseManagementController extends Controller
{
    public function __construct(
        protected CourseService $courseService,
        protected LessonService $lessonService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $courses = $this->courseService->paginateCoursesForUser($user, $request->all(), 10);
        $subjects = $user->assignedSubjects();
        $classes = SchoolClass::orderBy('name')->get();
        $semesters = Semester::with('academicYear')->orderByDesc('is_active')->get();

        return view('teacher.courses.index', [
            'courses' => $courses,
            'subjects' => $subjects,
            'classes' => $classes,
            'semesters' => $semesters,
        ]);
    }

    public function store(CourseRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['teacher_id'] = $request->user()->id;

        $course = $this->courseService->saveCourse($data);

        return redirect()->route('teacher.courses.show', $course)->with('success', 'Kursus pembelajaran baru berhasil dibuat.');
    }

    public function show(Course $course): View
    {
        Gate::authorize('manage', $course);

        $course->load([
            'subject',
            'schoolClass.enrollments.student',
            'semester.academicYear',
            'chapters.lessons.videos',
            'chapters.lessons.attachments',
            'chapters.lessons.progress',
            'chapters.lessons.content',
            'assignments',
            'quizzes',
        ]);
        $subjects = request()->user()->assignedSubjects();
        $classes = SchoolClass::orderBy('name')->get();
        $semesters = Semester::with('academicYear')->orderByDesc('is_active')->get();

        return view('teacher.courses.show', [
            'course' => $course,
            'subjects' => $subjects,
            'classes' => $classes,
            'semesters' => $semesters,
        ]);
    }

    public function update(CourseRequest $request, Course $course): RedirectResponse
    {
        Gate::authorize('manage', $course);

        $data = $request->validated();
        $data['teacher_id'] = $course->teacher_id;

        $this->courseService->saveCourse($data, $course);

        return back()->with('success', 'Informasi & tujuan pembelajaran kursus berhasil diperbarui.');
    }

    public function destroy(Course $course): RedirectResponse
    {
        Gate::authorize('manage', $course);

        $course->delete();

        return redirect()->route('teacher.courses.index')->with('success', 'Kursus pembelajaran berhasil dihapus.');
    }

    public function storeChapter(Request $request, Course $course): RedirectResponse
    {
        Gate::authorize('manage', $course);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:1'],
        ]);

        $this->courseService->saveChapter($course, $validated);

        return back()->with('success', 'Bab pembelajaran berhasil ditambahkan.');
    }

    public function updateChapter(Request $request, Course $course, Chapter $chapter): RedirectResponse
    {
        Gate::authorize('manage', $course);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:1'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $this->courseService->saveChapter($course, $validated, $chapter);

        return back()->with('success', 'Bab pembelajaran berhasil diperbarui.');
    }

    public function reorderChapter(Request $request, Course $course, Chapter $chapter): RedirectResponse
    {
        Gate::authorize('manage', $course);

        $direction = $request->input('direction', 'down') === 'up' ? 'up' : 'down';
        $this->lessonService->reorderChapter($chapter, $direction);

        return back()->with('success', 'Urutan bab pembelajaran berhasil diperbarui.');
    }

    public function destroyChapter(Course $course, Chapter $chapter): RedirectResponse
    {
        Gate::authorize('manage', $course);

        $chapter->delete();

        return back()->with('success', 'Bab beserta subbab di dalamnya berhasil dihapus.');
    }

    public function createLesson(Course $course, Chapter $chapter): View
    {
        Gate::authorize('manage', $course);

        return view('teacher.lessons.editor', [
            'course' => $course->load(['subject', 'schoolClass', 'chapters.lessons']),
            'chapter' => $chapter,
            'lesson' => null,
        ]);
    }

    public function storeLesson(LessonRequest $request, Course $course, Chapter $chapter): RedirectResponse
    {
        Gate::authorize('manage', $course);

        $lesson = $this->lessonService->saveLesson($chapter, $request->validated(), $request->user());

        return redirect()->route('teacher.lessons.edit', [$course, $lesson])->with('success', 'Materi pembelajaran & konten terpadu berhasil disimpan.');
    }

    public function editLesson(Course $course, Lesson $lesson): View
    {
        Gate::authorize('manage', $course);

        $lesson->load(['chapter', 'content.editor', 'videos', 'attachments', 'progress']);

        return view('teacher.lessons.editor', [
            'course' => $course->load(['subject', 'schoolClass.enrollments', 'chapters.lessons']),
            'chapter' => $lesson->chapter,
            'lesson' => $lesson,
        ]);
    }

    public function updateLesson(LessonRequest $request, Course $course, Lesson $lesson): RedirectResponse
    {
        Gate::authorize('manage', $course);

        $this->lessonService->saveLesson($lesson->chapter, $request->validated(), $request->user(), $lesson);

        return back()->with('success', 'Materi pembelajaran, blok konten & multimedia berhasil diperbarui.');
    }

    public function reorderLesson(Request $request, Course $course, Lesson $lesson): RedirectResponse
    {
        Gate::authorize('manage', $course);

        $direction = $request->input('direction', 'down') === 'up' ? 'up' : 'down';
        $this->lessonService->reorderLesson($lesson, $direction);

        return back()->with('success', 'Urutan subbab materi berhasil diperbarui.');
    }

    public function toggleLessonStatus(Course $course, Lesson $lesson): RedirectResponse
    {
        Gate::authorize('manage', $course);

        $updated = $this->lessonService->toggleStatus($lesson);
        $label = $updated->status === 'published' ? 'Published (Tampil di Siswa)' : 'Draft (Disembunyikan)';

        return back()->with('success', "Status materi '{$updated->title}' diubah menjadi {$label}.");
    }

    public function duplicateLesson(Request $request, Course $course, Lesson $lesson): RedirectResponse
    {
        Gate::authorize('manage', $course);

        $copy = $this->lessonService->duplicateLesson($lesson, $request->user());

        return redirect()->route('teacher.lessons.edit', [$course, $copy])->with('success', "Materi '{$lesson->title}' berhasil diduplikasi sebagai Draft.");
    }

    public function previewLesson(Course $course, Lesson $lesson): View
    {
        Gate::authorize('manage', $course);

        $course->load(['subject', 'schoolClass', 'chapters.lessons']);
        $lesson->load(['chapter', 'content', 'videos', 'attachments']);

        return view('teacher.lessons.preview', [
            'course' => $course,
            'lesson' => $lesson,
        ]);
    }

    public function destroyAttachment(Course $course, Lesson $lesson, LessonAttachment $attachment): RedirectResponse
    {
        Gate::authorize('manage', $course);

        $this->lessonService->deleteAttachment($attachment);

        return back()->with('success', 'File lampiran modul berhasil dihapus.');
    }

    public function destroyVideo(Course $course, Lesson $lesson, LessonVideo $video): RedirectResponse
    {
        Gate::authorize('manage', $course);

        $this->lessonService->deleteVideo($video);

        return back()->with('success', 'Video YouTube pendamping berhasil dihapus.');
    }

    public function destroyLesson(Course $course, Lesson $lesson): RedirectResponse
    {
        Gate::authorize('manage', $course);

        $lesson->delete();

        return redirect()->route('teacher.courses.show', $course)->with('success', 'Subbab materi berhasil dihapus.');
    }
}
