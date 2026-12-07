<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Grade;
use App\Models\Lesson;
use App\Models\LessonAttachment;
use App\Models\LessonProgress;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Services\AnalyticsService;
use App\Services\AssignmentService;
use App\Services\CourseService;
use App\Services\ProgressService;
use App\Services\QuizService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class StudentPortalController extends Controller
{
    public function __construct(
        protected AnalyticsService $analyticsService,
        protected CourseService $courseService,
        protected ProgressService $progressService,
        protected AssignmentService $assignmentService,
        protected QuizService $quizService
    ) {}

    public function dashboard(Request $request): View
    {
        $data = $this->analyticsService->getStudentDashboardData($request->user());

        return view('student.dashboard', $data);
    }

    public function courses(Request $request): View
    {
        $student = $request->user();
        $courses = $this->courseService->paginateCoursesForUser($student, $request->all(), 10);

        $progressByCourse = [];
        foreach ($courses as $course) {
            $progressByCourse[$course->id] = $this->progressService->getCourseProgressForStudent($course, $student);
        }

        return view('student.courses.index', [
            'courses' => $courses,
            'progressByCourse' => $progressByCourse,
        ]);
    }

    public function showCourse(Request $request, Course $course): View
    {
        Gate::authorize('view', $course);

        $student = $request->user();
        $course->load(['subject', 'schoolClass', 'teacher', 'chapters.lessons.videos', 'assignments', 'quizzes']);

        $progressStats = $this->progressService->getCourseProgressForStudent($course, $student);
        $lessonIds = $course->lessons->pluck('id');
        $progressMap = LessonProgress::where('student_id', $student->id)
            ->whereIn('lesson_id', $lessonIds)
            ->pluck('status', 'lesson_id')
            ->toArray();

        return view('student.courses.show', [
            'course' => $course,
            'progressStats' => $progressStats,
            'progressMap' => $progressMap,
        ]);
    }

    public function showLesson(Request $request, Course $course, Lesson $lesson): View
    {
        Gate::authorize('view', $course);

        $student = $request->user();
        $course->load(['subject', 'schoolClass', 'chapters.lessons']);
        $lesson->load(['chapter', 'content', 'videos', 'attachments', 'discussions.user', 'discussions.replies.user']);

        $currentProgress = $this->progressService->recordAccess($lesson, $student, 30);

        $lessonIds = $course->lessons->pluck('id');
        $progressMap = LessonProgress::where('student_id', $student->id)
            ->whereIn('lesson_id', $lessonIds)
            ->pluck('status', 'lesson_id')
            ->toArray();

        // Find next lesson in sequence
        $allLessons = $course->chapters->flatMap->lessons->values();
        $currentIndex = $allLessons->search(fn ($item) => $item->id === $lesson->id);
        $nextLesson = ($currentIndex !== false && isset($allLessons[$currentIndex + 1])) ? $allLessons[$currentIndex + 1] : null;

        return view('student.lessons.show', [
            'course' => $course,
            'lesson' => $lesson,
            'currentProgress' => $currentProgress,
            'progressMap' => $progressMap,
            'nextLesson' => $nextLesson,
        ]);
    }

    public function completeLesson(Request $request, Course $course, Lesson $lesson): RedirectResponse
    {
        Gate::authorize('view', $course);

        $seconds = (int) $request->input('time_spent_seconds', 60);
        $this->progressService->markCompleted($lesson, $request->user(), $seconds);

        if ($request->filled('next_lesson_id')) {
            $next = Lesson::find((int) $request->input('next_lesson_id'));
            if ($next) {
                return redirect()->route('student.lessons.show', [$course, $next])
                    ->with('success', 'Subbab ditandai selesai! Melanjutkan ke subbab berikutnya.');
            }
        }

        return back()->with('success', 'Selamat! Materi telah ditandai selesai dipelajari.');
    }

    public function postLessonDiscussion(Request $request, Course $course, Lesson $lesson): RedirectResponse
    {
        Gate::authorize('view', $course);

        $validated = $request->validate([
            'comment_text' => ['required_without:comment_json', 'nullable', 'string', 'max:2000'],
            'comment_json' => ['nullable'],
            'parent_id' => ['nullable', 'exists:lesson_discussions,id'],
        ]);

        $this->progressService->addDiscussionComment($lesson, $request->user(), $validated);

        return back()->with('success', 'Pertanyaan atau tanggapan Anda berhasil dikirim ke forum diskusi materi.');
    }

    public function downloadAttachment(Course $course, LessonAttachment $attachment)
    {
        Gate::authorize('view', $course);

        $attachment->increment('download_count');

        if (Storage::disk('public')->exists($attachment->file_path)) {
            return Storage::disk('public')->download($attachment->file_path, $attachment->file_name);
        }

        return back()->with('error', 'File lampiran tidak ditemukan di penyimpanan.');
    }

    public function assignments(Request $request): View
    {
        $assignments = $this->assignmentService->paginateAssignmentsForUser($request->user(), $request->all(), 10);

        return view('student.assignments.index', [
            'assignments' => $assignments,
        ]);
    }

    public function showAssignment(Request $request, Assignment $assignment): View
    {
        $assignment->load(['course.subject', 'course.schoolClass', 'chapter']);
        Gate::authorize('view', $assignment);

        $submission = $assignment->submissions()
            ->where('student_id', $request->user()->id)
            ->first();

        return view('student.assignments.show', [
            'assignment' => $assignment,
            'submission' => $submission,
        ]);
    }

    public function submitAssignment(Request $request, Assignment $assignment): RedirectResponse
    {
        $assignment->load('course.subject');
        Gate::authorize('view', $assignment);

        $validated = $request->validate([
            'answer_text' => ['nullable', 'string'],
            'answer_json' => ['nullable'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240'],
        ]);

        $this->assignmentService->submitAssignment($assignment, $request->user(), $validated);

        return back()->with('success', 'Jawaban tugas Anda berhasil dikumpulkan!');
    }

    public function quizzes(Request $request): View
    {
        $quizzes = $this->quizService->paginateQuizzesForUser($request->user(), $request->all(), 10);

        return view('student.quizzes.index', [
            'quizzes' => $quizzes,
        ]);
    }

    public function showQuiz(Request $request, Quiz $quiz): View
    {
        $quiz->load(['course.subject', 'course.schoolClass', 'quizQuestions']);
        Gate::authorize('view', $quiz);

        $attempts = QuizAttempt::where('quiz_id', $quiz->id)
            ->where('student_id', $request->user()->id)
            ->with(['answers.question.options'])
            ->latest()
            ->get();

        return view('student.quizzes.show', [
            'quiz' => $quiz,
            'attempts' => $attempts,
        ]);
    }

    public function startQuiz(Request $request, Quiz $quiz): RedirectResponse
    {
        $quiz->load('course');
        Gate::authorize('view', $quiz);

        $attempt = $this->quizService->startOrResumeAttempt($quiz, $request->user());

        return redirect()->route('student.quizzes.runner', [$quiz, $attempt]);
    }

    public function runQuiz(Request $request, Quiz $quiz, QuizAttempt $attempt): View|RedirectResponse
    {
        $quiz->load(['course.subject', 'quizQuestions.question.options']);
        Gate::authorize('view', $quiz);

        if ((int) $attempt->student_id !== (int) $request->user()->id) {
            abort(403);
        }

        if ($attempt->status !== 'in_progress') {
            return redirect()->route('student.quizzes.show', $quiz);
        }

        $remainingSeconds = $attempt->expires_at ? max(0, (int) now()->diffInSeconds($attempt->expires_at, false)) : ($quiz->duration_minutes * 60);
        $answersMap = $attempt->answers()->get()->keyBy('question_id');

        return view('student.quizzes.runner', [
            'quiz' => $quiz,
            'attempt' => $attempt,
            'remainingSeconds' => $remainingSeconds,
            'answersMap' => $answersMap,
        ]);
    }

    public function saveQuizAnswer(Request $request, Quiz $quiz, QuizAttempt $attempt)
    {
        $quiz->load(['course', 'quizQuestions.question']);
        Gate::authorize('view', $quiz);

        if ((int) $attempt->student_id !== (int) $request->user()->id || $attempt->status !== 'in_progress') {
            abort(403);
        }

        $questionId = (int) $request->input('question_id');
        $quizQuestion = $quiz->quizQuestions->firstWhere('question_id', $questionId);
        if (! $quizQuestion || ! $quizQuestion->question) {
            return response()->json(['status' => 'error', 'message' => 'Pertanyaan tidak ditemukan.'], 404);
        }

        $payload = is_array($request->input('payload')) ? $request->input('payload') : [];
        $answer = $this->quizService->saveAnswer($attempt, $quizQuestion->question, $payload);

        return response()->json([
            'status' => 'ok',
            'question_id' => $questionId,
            'is_flagged' => (bool) $answer->is_flagged,
        ]);
    }

    public function submitQuiz(Request $request, Quiz $quiz, QuizAttempt $attempt): RedirectResponse
    {
        $quiz->load('course');
        Gate::authorize('view', $quiz);

        if ((int) $attempt->student_id !== (int) $request->user()->id) {
            abort(403);
        }

        $answers = $request->input('answers', []);
        $this->quizService->submitAttempt($attempt, is_array($answers) ? $answers : []);

        return redirect()->route('student.quizzes.show', $quiz)
            ->with('success', 'Ujian selesai dikumpulkan! Skor dan pembahasan telah tersedia.');
    }

    public function grades(Request $request): View
    {
        $query = Grade::with(['course.subject', 'course.schoolClass', 'course.teacher', 'semester.academicYear'])
            ->where('student_id', $request->user()->id);

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->whereHas('course.subject', fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
        }

        $requestedSort = $request->input('sort', 'final_score');
        $sortField = in_array($requestedSort, ['assignment_avg', 'quiz_avg', 'exam_score', 'final_score'], true)
            ? $requestedSort
            : 'final_score';
        $sortDir = strtolower($request->input('direction', 'desc')) === 'asc' ? 'asc' : 'desc';

        $grades = $query->orderBy($sortField, $sortDir)->paginate(10)->withQueryString();

        return view('student.grades.index', [
            'grades' => $grades,
        ]);
    }

    public function progress(Request $request): View
    {
        $data = $this->analyticsService->getStudentDashboardData($request->user());
        $lessonLogs = LessonProgress::with(['lesson.chapter.course.subject'])
            ->where('student_id', $request->user()->id)
            ->orderByDesc('last_accessed_at')
            ->paginate(10);

        return view('student.progress.index', [
            'stats' => $data['stats'],
            'courseCards' => $data['course_cards'],
            'lessonLogs' => $lessonLogs,
        ]);
    }
}

