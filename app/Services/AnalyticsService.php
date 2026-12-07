<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Quiz;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;

class AnalyticsService
{
    public function __construct(
        protected ProgressService $progressService,
        protected CourseService $courseService
    ) {}

    public function getAdminDashboardData(): array
    {
        $totalStudents = User::whereHas('role', fn ($q) => $q->where('slug', 'like', 'student%'))->count();
        $totalTeachers = User::whereHas('role', fn ($q) => $q->where('slug', 'teacher'))->count();
        $totalClasses = SchoolClass::count();
        $totalSubjects = Subject::count();
        $totalCourses = Course::count();
        $totalLessons = Lesson::count();

        $completedProgressCount = LessonProgress::where('status', 'completed')->count();
        $totalProgressRecords = max(1, LessonProgress::count());
        $completionRate = round(($completedProgressCount / $totalProgressRecords) * 100, 1);

        $subjectPerformance = Subject::with(['courses.grades', 'courses.lessons', 'questions'])->get()->map(function (Subject $subject) {
            $grades = $subject->courses->flatMap->grades;
            $avgScore = $grades->isNotEmpty() ? round((float) $grades->avg('final_score'), 1) : 0.0;
            $masteryCount = $grades->where('final_score', '>=', 75)->count();
            $masteryRate = $grades->isNotEmpty() ? (int) round(($masteryCount / $grades->count()) * 100) : 0;

            return [
                'subject' => $subject,
                'courses_count' => $subject->courses->count(),
                'lessons_count' => $subject->courses->sum(fn ($c) => $c->lessons->count()),
                'questions_count' => $subject->questions->count(),
                'avg_score' => $avgScore,
                'mastery_rate' => $masteryRate,
            ];
        });

        $recentActivities = ActivityLog::with(['user.role', 'course.subject'])
            ->latest('created_at')
            ->limit(8)
            ->get();

        return [
            'active_semester' => $this->courseService->getActiveSemester(),
            'stats' => [
                'students' => $totalStudents,
                'teachers' => $totalTeachers,
                'classes' => $totalClasses,
                'subjects' => $totalSubjects,
                'courses' => $totalCourses,
                'lessons' => $totalLessons,
                'completion_rate' => $completionRate,
                'average_grade' => round((float) (Grade::avg('final_score') ?? 0), 1),
            ],
            'subject_performance' => $subjectPerformance,
            'recent_activities' => $recentActivities,
        ];
    }

    public function getTeacherDashboardData(User $teacher): array
    {
        $courses = Course::with(['subject', 'schoolClass.enrollments', 'chapters.lessons', 'assignments', 'quizzes', 'grades.student'])
            ->where('teacher_id', $teacher->id)
            ->get();

        $courseIds = $courses->pluck('id');
        $classIds = $courses->pluck('class_id')->unique();
        $totalStudents = Enrollment::whereIn('class_id', $classIds)->where('status', 'active')->distinct('student_id')->count('student_id');

        $pendingSubmissions = AssignmentSubmission::with(['assignment.course.subject', 'assignment.course.schoolClass', 'student'])
            ->whereHas('assignment', fn ($q) => $q->whereIn('course_id', $courseIds))
            ->where('status', 'submitted')
            ->orderBy('submitted_at')
            ->limit(10)
            ->get();

        $activeQuizzes = Quiz::with(['course.subject', 'course.schoolClass'])
            ->withCount('attempts')
            ->whereIn('course_id', $courseIds)
            ->where('status', 'published')
            ->latest()
            ->limit(6)
            ->get();

        // Detect students needing attention (at-risk students: final_score < 75 or late submissions)
        $atRiskStudents = Grade::with(['student', 'course.subject', 'course.schoolClass'])
            ->whereIn('course_id', $courseIds)
            ->where('final_score', '<', 76)
            ->orderBy('final_score')
            ->limit(6)
            ->get();

        return [
            'active_semester' => $this->courseService->getActiveSemester(),
            'stats' => [
                'courses_count' => $courses->count(),
                'students_count' => $totalStudents,
                'pending_grading' => $pendingSubmissions->count(),
                'active_quizzes' => $activeQuizzes->count(),
                'avg_course_score' => round((float) (Grade::whereIn('course_id', $courseIds)->avg('final_score') ?? 0), 1),
            ],
            'courses' => $courses,
            'pending_submissions' => $pendingSubmissions,
            'active_quizzes' => $activeQuizzes,
            'at_risk_students' => $atRiskStudents,
        ];
    }

    public function getStudentDashboardData(User $student): array
    {
        $enrolledClassIds = $student->enrollments()->where('status', 'active')->pluck('class_id');
        $level = $student->educationLevel();

        $courseQuery = Course::with(['subject', 'schoolClass', 'teacher', 'chapters.lessons'])
            ->where('status', 'published');

        if ($enrolledClassIds->isNotEmpty()) {
            $courseQuery->whereIn('class_id', $enrolledClassIds);
        } elseif ($level) {
            $courseQuery->where(function ($q) use ($level) {
                $q->where('education_level', $level)
                  ->orWhereHas('schoolClass', fn ($sc) => $sc->where('education_level', $level));
            });
        }

        $courses = $courseQuery->get();

        $courseCards = $courses->map(function (Course $course) use ($student) {
            $progress = $this->progressService->getCourseProgressForStudent($course, $student);
            $grade = Grade::where('course_id', $course->id)->where('student_id', $student->id)->first();

            return [
                'course' => $course,
                'progress' => $progress,
                'grade' => $grade,
            ];
        });

        $courseIds = $courses->pluck('id');

        $upcomingAssignments = Assignment::with(['course.subject'])
            ->whereIn('course_id', $courseIds)
            ->where('status', 'published')
            ->whereDoesntHave('submissions', fn ($q) => $q->where('student_id', $student->id))
            ->orderBy('due_at')
            ->get()
            ->unique(fn ($a) => $a->course_id . '-' . $a->title)
            ->take(5)
            ->values();

        $upcomingQuizzes = Quiz::with(['course.subject'])
            ->whereIn('course_id', $courseIds)
            ->where('status', 'published')
            ->orderBy('ends_at')
            ->get()
            ->unique(fn ($q) => $q->course_id . '-' . $q->title)
            ->take(5)
            ->values();

        $recentGrades = Grade::with(['course.subject'])
            ->where('student_id', $student->id)
            ->orderByDesc('updated_at')
            ->limit(6)
            ->get();

        $totalLessons = $courseCards->sum(fn ($c) => $c['progress']['total_lessons']);
        $completedLessons = $courseCards->sum(fn ($c) => $c['progress']['completed_lessons']);
        $overallPercent = $totalLessons > 0 ? (int) round(($completedLessons / $totalLessons) * 100) : 0;

        return [
            'active_semester' => $this->courseService->getActiveSemester(),
            'continue_learning' => $this->progressService->getContinueLearningItem($student),
            'stats' => [
                'courses_count' => $courses->count(),
                'completed_lessons' => $completedLessons,
                'total_lessons' => $totalLessons,
                'overall_progress' => $overallPercent,
                'pending_assignments' => $upcomingAssignments->count(),
                'average_grade' => round((float) ($recentGrades->avg('final_score') ?? 0), 1),
            ],
            'course_cards' => $courseCards,
            'upcoming_assignments' => $upcomingAssignments,
            'upcoming_quizzes' => $upcomingQuizzes,
            'recent_grades' => $recentGrades,
        ];
    }

    /**
     * Topic-level mastery and student difficulty analytics for Teacher & Admin.
     */
    public function getTopicAnalytics(?User $teacher = null): array
    {
        $query = QuizAnswer::query()
            ->with(['question.subject', 'attempt.quiz.course']);

        if ($teacher && $teacher->isTeacher()) {
            $query->whereHas('attempt.quiz.course', fn ($q) => $q->where('teacher_id', $teacher->id));
        }

        $answers = $query->get();

        $topicBreakdown = $answers->groupBy(fn (QuizAnswer $a) => ($a->question?->subject?->code ?? 'UMUM') . ' — ' . ($a->question?->topic_tag ?: 'Topik Umum'))
            ->map(function ($group, $topicLabel) {
                $total = $group->count();
                $correct = $group->where('is_correct', true)->count();
                $accuracy = $total > 0 ? round(($correct / $total) * 100, 1) : 0.0;
                $first = $group->first();

                return [
                    'topic_label' => $topicLabel,
                    'subject_name' => $first?->question?->subject?->name ?? 'Umum',
                    'subject_type' => $first?->question?->subject?->subject_type ?? 'general',
                    'total_responses' => $total,
                    'correct_responses' => $correct,
                    'accuracy_percent' => $accuracy,
                    'status' => $accuracy >= 75 ? 'Tuntas' : ($accuracy >= 60 ? 'Cukup' : 'Perlu Pengayaan'),
                ];
            })
            ->sortBy('accuracy_percent')
            ->values()
            ->all();

        return $topicBreakdown;
    }
}

