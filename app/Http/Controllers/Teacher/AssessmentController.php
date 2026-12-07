<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\AssignmentRequest;
use App\Http\Requests\QuestionRequest;
use App\Http\Requests\QuizRequest;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Grade;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Quiz;
use App\Models\QuizAnswer;
use App\Models\Subject;
use App\Services\AssignmentService;
use App\Services\GradingService;
use App\Services\QuestionBankService;
use App\Services\QuizService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AssessmentController extends Controller
{
    public function __construct(
        protected AssignmentService $assignmentService,
        protected QuestionBankService $questionBankService,
        protected QuizService $quizService,
        protected GradingService $gradingService
    ) {}

    // --- ASSIGNMENTS ---
    public function assignments(Request $request): View
    {
        $assignments = $this->assignmentService->paginateAssignmentsForUser($request->user(), $request->all(), 10);
        $courses = Course::with(['subject', 'schoolClass'])->where('teacher_id', $request->user()->id)->get();

        return view('teacher.assignments.index', [
            'assignments' => $assignments,
            'courses' => $courses,
        ]);
    }

    public function storeAssignment(AssignmentRequest $request): RedirectResponse
    {
        $course = Course::with('subject')->findOrFail($request->input('course_id'));
        Gate::authorize('manage', $course);

        $assignment = $this->assignmentService->saveAssignment($course, $request->validated(), $request->user());

        return redirect()->route('teacher.assignments.show', $assignment)->with('success', 'Tugas berhasil diterbitkan.');
    }

    public function showAssignment(Assignment $assignment): View
    {
        $assignment->load(['course.subject', 'course.schoolClass.enrollments.student', 'submissions.student', 'submissions.grader']);
        Gate::authorize('manage', $assignment);

        return view('teacher.assignments.show', [
            'assignment' => $assignment,
        ]);
    }

    public function updateAssignment(AssignmentRequest $request, Assignment $assignment): RedirectResponse
    {
        $assignment->load('course.subject');
        Gate::authorize('manage', $assignment);

        $this->assignmentService->saveAssignment($assignment->course, $request->validated(), $request->user(), $assignment);

        return back()->with('success', 'Tugas berhasil diperbarui.');
    }

    public function destroyAssignment(Assignment $assignment): RedirectResponse
    {
        Gate::authorize('manage', $assignment);

        $assignment->delete();

        return redirect()->route('teacher.assignments.index')->with('success', 'Tugas berhasil dihapus.');
    }

    public function gradeSubmission(Request $request, AssignmentSubmission $submission): RedirectResponse
    {
        $submission->load('assignment.course');
        Gate::authorize('manage', $submission->assignment);

        $validated = $request->validate([
            'score' => ['required', 'numeric', 'min:0', 'max:100'],
            'feedback_text' => ['nullable', 'string'],
            'feedback_json' => ['nullable'],
        ]);

        $this->gradingService->gradeAssignmentSubmission($submission, $validated, $request->user());

        return back()->with('success', 'Nilai & feedback tugas siswa berhasil disimpan.');
    }

    // --- QUESTION BANKS ---
    public function questionBanks(Request $request): View
    {
        $user = $request->user();
        $banks = $this->questionBankService->paginateBanks($user, $request->all(), 10);
        $subjects = $user->assignedSubjects();

        return view('teacher.question-banks.index', [
            'banks' => $banks,
            'subjects' => $subjects,
        ]);
    }

    public function storeQuestionBank(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subject_id' => ['required', 'exists:subjects,id'],
            'title' => ['required', 'string', 'max:255'],
            'topic' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
        ]);

        $bank = $this->questionBankService->saveBank($validated, $request->user());

        return redirect()->route('teacher.question-banks.show', $bank)->with('success', 'Bank soal berhasil dibuat.');
    }

    public function showQuestionBank(Request $request, QuestionBank $questionBank): View
    {
        $questionBank->load('subject');
        $questions = $this->questionBankService->paginateQuestions($questionBank, $request->all(), 10);
        $subjects = $request->user()->assignedSubjects();

        return view('teacher.question-banks.show', [
            'bank' => $questionBank,
            'questions' => $questions,
            'subjects' => $subjects,
        ]);
    }

    public function updateQuestionBank(Request $request, QuestionBank $questionBank): RedirectResponse
    {
        $validated = $request->validate([
            'subject_id' => ['required', 'exists:subjects,id'],
            'title' => ['required', 'string', 'max:255'],
            'topic' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
        ]);

        $this->questionBankService->saveBank($validated, $request->user(), $questionBank);

        return back()->with('success', 'Informasi Bank Soal berhasil diperbarui.');
    }

    public function destroyQuestionBank(QuestionBank $questionBank): RedirectResponse
    {
        $questionBank->delete();

        return redirect()->route('teacher.question-banks.index')->with('success', 'Bank soal berhasil dihapus.');
    }

    public function storeQuestion(QuestionRequest $request, QuestionBank $questionBank): RedirectResponse
    {
        $questionBank->load('subject');
        $this->questionBankService->saveQuestion($questionBank, $request->validated());

        return back()->with('success', 'Butir soal berhasil ditambahkan ke Bank Soal.');
    }

    public function updateQuestion(QuestionRequest $request, QuestionBank $questionBank, Question $question): RedirectResponse
    {
        $questionBank->load('subject');
        $this->questionBankService->saveQuestion($questionBank, $request->validated(), $question);

        return back()->with('success', 'Butir soal berhasil diperbarui.');
    }

    public function destroyQuestion(QuestionBank $questionBank, Question $question): RedirectResponse
    {
        $question->delete();

        return back()->with('success', 'Butir soal berhasil dihapus.');
    }

    public function exportBankQuestions(QuestionBank $questionBank)
    {
        $payload = $this->questionBankService->exportBankQuestionsJson($questionBank);
        $filename = 'bank_soal_' . \Illuminate\Support\Str::slug($questionBank->title) . '_' . date('Ymd_His') . '.json';

        return response()->streamDownload(function () use ($payload) {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }, $filename, [
            'Content-Type' => 'application/json; charset=UTF-8',
        ]);
    }

    public function importBankQuestions(Request $request, QuestionBank $questionBank): RedirectResponse
    {
        $request->validate([
            'import_file' => ['required', 'file', 'mimes:json,txt', 'max:5120'],
        ]);

        $fileContent = file_get_contents($request->file('import_file')->getRealPath());
        $decoded = json_decode($fileContent, true);

        if (! is_array($decoded)) {
            return back()->with('error', 'Format berkas JSON tidak valid.');
        }

        $count = $this->questionBankService->importBankQuestionsJson($questionBank, $decoded);

        return back()->with('success', "Berhasil mengimpor {$count} butir soal ke Bank Soal.");
    }

    // --- QUIZZES & EXAMS ---
    public function quizzes(Request $request): View
    {
        $user = $request->user();
        $quizzes = $this->quizService->paginateQuizzesForUser($user, $request->all(), 10);
        $courses = Course::with(['subject', 'schoolClass'])->where('teacher_id', $user->id)->get();
        $subjectIds = $user->assignedSubjectIds();
        $questions = Question::with('subject')->whereIn('subject_id', $subjectIds)->latest()->limit(60)->get();

        return view('teacher.quizzes.index', [
            'quizzes' => $quizzes,
            'courses' => $courses,
            'questions' => $questions,
        ]);
    }

    public function storeQuiz(QuizRequest $request): RedirectResponse
    {
        $course = Course::with('subject')->findOrFail($request->input('course_id'));
        Gate::authorize('manage', $course);

        $quiz = $this->quizService->saveQuiz($course, $request->validated(), $request->user());

        return redirect()->route('teacher.quizzes.show', $quiz)->with('success', 'Kuis / Ujian berhasil diterbitkan.');
    }

    public function showQuiz(Quiz $quiz): View
    {
        $quiz->load(['course.subject', 'course.schoolClass', 'quizQuestions.question.options', 'attempts.student', 'attempts.answers.question']);
        Gate::authorize('manage', $quiz);

        $availableQuestions = Question::where('subject_id', $quiz->course->subject_id)->with('options')->get();

        return view('teacher.quizzes.show', [
            'quiz' => $quiz,
            'availableQuestions' => $availableQuestions,
        ]);
    }

    public function updateQuiz(QuizRequest $request, Quiz $quiz): RedirectResponse
    {
        $quiz->load('course.subject');
        Gate::authorize('manage', $quiz);

        $this->quizService->saveQuiz($quiz->course, $request->validated(), $request->user(), $quiz);

        return back()->with('success', 'Pengaturan Kuis / Ujian berhasil diperbarui.');
    }

    public function destroyQuiz(Quiz $quiz): RedirectResponse
    {
        Gate::authorize('manage', $quiz);

        $quiz->delete();

        return redirect()->route('teacher.quizzes.index')->with('success', 'Kuis / Ujian berhasil dihapus.');
    }

    public function gradeEssayAnswer(Request $request, QuizAnswer $answer): RedirectResponse
    {
        $validated = $request->validate([
            'points_awarded' => ['required', 'numeric', 'min:0'],
            'teacher_feedback' => ['nullable', 'string'],
        ]);

        $this->gradingService->gradeQuizEssayAnswer(
            $answer,
            (float) $validated['points_awarded'],
            $validated['teacher_feedback'] ?? null,
            $request->user()
        );

        return back()->with('success', 'Penilaian manual soal uraian berhasil disimpan.');
    }

    // --- GRADEBOOK ---
    public function grades(Request $request): View
    {
        $courses = Course::with(['subject', 'schoolClass'])->where('teacher_id', $request->user()->id)->get();
        $courseIds = $courses->pluck('id');

        $gradesQuery = Grade::with(['student', 'course.subject', 'course.schoolClass', 'semester'])
            ->whereIn('course_id', $courseIds);

        if ($request->filled('course_id')) {
            $gradesQuery->where('course_id', (int) $request->input('course_id'));
        }
        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $gradesQuery->whereHas('student', fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
        }

        $requestedSort = $request->input('sort', 'final_score');
        $sortField = in_array($requestedSort, ['assignment_avg', 'quiz_avg', 'exam_score', 'final_score'], true)
            ? $requestedSort
            : 'final_score';
        $sortDir = strtolower($request->input('direction', 'desc')) === 'asc' ? 'asc' : 'desc';

        return view('teacher.grades.index', [
            'grades' => $gradesQuery->orderBy($sortField, $sortDir)->paginate(12)->withQueryString(),
            'courses' => $courses,
        ]);
    }

    public function exportGradesCsv(Request $request)
    {
        $courses = Course::with(['subject', 'schoolClass'])->where('teacher_id', $request->user()->id)->get();
        $courseIds = $courses->pluck('id');

        $gradesQuery = Grade::with(['student', 'course.subject', 'course.schoolClass'])
            ->whereIn('course_id', $courseIds);

        if ($request->filled('course_id')) {
            $gradesQuery->where('course_id', (int) $request->input('course_id'));
        }
        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $gradesQuery->whereHas('student', fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
        }

        $grades = $gradesQuery->orderByDesc('final_score')->get();

        $filename = 'rekap_nilai_' . date('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($grades) {
            $handle = fopen('php://output', 'w');
            // Write UTF-8 BOM so Excel opens with proper accents & characters
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['Nama Siswa', 'Email Siswa', 'Mata Pelajaran', 'Kelas', 'Rata Tugas (35%)', 'Rata Kuis (30%)', 'Ujian (35%)', 'Nilai Akhir', 'Huruf Mutu', 'Status']);

            foreach ($grades as $g) {
                fputcsv($handle, [
                    $g->student?->name ?? '-',
                    $g->student?->email ?? '-',
                    $g->course?->subject?->name ?? '-',
                    $g->course?->schoolClass?->name ?? '-',
                    number_format((float) $g->assignment_avg, 2),
                    number_format((float) $g->quiz_avg, 2),
                    number_format((float) $g->exam_score, 2),
                    number_format((float) $g->final_score, 2),
                    $g->letter_grade,
                    $g->final_score >= 75 ? 'Tuntas' : 'Perlu Pengayaan',
                ]);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}

