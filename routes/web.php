<?php

use App\Http\Controllers\Admin\AcademicController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Student\CalendarController;
use App\Http\Controllers\Student\CertificateController;
use App\Http\Controllers\Student\CourseCatalogController;
use App\Http\Controllers\Student\ResourceLibraryController;
use App\Http\Controllers\Student\StudentPortalController;
use App\Http\Controllers\Teacher\AssessmentController;
use App\Http\Controllers\Teacher\CourseManagementController;
use App\Http\Controllers\Teacher\TeacherCalendarController;
use App\Http\Controllers\Teacher\TeacherDashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'home'])->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/profile', [AuthController::class, 'editProfile'])->name('profile.edit');
    Route::put('/profile', [AuthController::class, 'updateProfile'])->name('profile.update');
    Route::post('/notifications/{id}/read', [AuthController::class, 'markNotificationRead'])->name('notifications.read');
    Route::get('/search', [AuthController::class, 'globalSearch'])->name('global.search');

    // =========================================================================
    // ADMINISTRATOR PORTAL (/admin/...)
    // =========================================================================
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/style-guide', [AdminDashboardController::class, 'styleGuide'])->name('style-guide');
        Route::get('/monitoring/activities', [AdminDashboardController::class, 'activityLogs'])->name('monitoring.activity');
        Route::get('/reports/academic', [AdminDashboardController::class, 'academicReports'])->name('reports.academic');

        // Academic Years & Semesters
        Route::get('/academic-years', [AcademicController::class, 'academicYears'])->name('academic-years.index');
        Route::post('/academic-years', [AcademicController::class, 'storeAcademicYear'])->name('academic-years.store');
        Route::delete('/academic-years/{academicYear}', [AcademicController::class, 'destroyAcademicYear'])->name('academic-years.destroy');
        Route::post('/semesters/{semester}/activate', [AcademicController::class, 'activateSemester'])->name('semesters.activate');

        // School Classes
        Route::get('/classes', [AcademicController::class, 'classes'])->name('classes.index');
        Route::post('/classes', [AcademicController::class, 'storeClass'])->name('classes.store');
        Route::put('/classes/{schoolClass}', [AcademicController::class, 'updateClass'])->name('classes.update');
        Route::delete('/classes/{schoolClass}', [AcademicController::class, 'destroyClass'])->name('classes.destroy');

        // Subjects
        Route::get('/subjects', [AcademicController::class, 'subjects'])->name('subjects.index');
        Route::post('/subjects', [AcademicController::class, 'storeSubject'])->name('subjects.store');
        Route::put('/subjects/{subject}', [AcademicController::class, 'updateSubject'])->name('subjects.update');
        Route::delete('/subjects/{subject}', [AcademicController::class, 'destroySubject'])->name('subjects.destroy');

        // Enrollments & Teacher Assignments
        Route::get('/enrollments', [AcademicController::class, 'enrollments'])->name('enrollments.index');
        Route::post('/enrollments', [AcademicController::class, 'storeEnrollment'])->name('enrollments.store');
        Route::delete('/enrollments/{enrollment}', [AcademicController::class, 'destroyEnrollment'])->name('enrollments.destroy');
        Route::post('/enrollments/teacher-subject', [AcademicController::class, 'assignTeacherSubject'])->name('enrollments.assign-teacher');
        Route::delete('/enrollments/teacher-subject/{teacherSubject}', [AcademicController::class, 'destroyTeacherSubject'])->name('enrollments.destroy-teacher');

        // Announcements
        Route::get('/announcements', [AcademicController::class, 'announcements'])->name('announcements.index');
        Route::post('/announcements', [AcademicController::class, 'storeAnnouncement'])->name('announcements.store');
        Route::put('/announcements/{announcement}', [AcademicController::class, 'updateAnnouncement'])->name('announcements.update');
        Route::delete('/announcements/{announcement}', [AcademicController::class, 'destroyAnnouncement'])->name('announcements.destroy');

        // Users
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        // Platform Settings
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
    });

    // =========================================================================
    // TEACHER PORTAL (/teacher/...)
    // =========================================================================
    Route::middleware('role:teacher,admin')->prefix('teacher')->name('teacher.')->group(function () {
        Route::get('/dashboard', [TeacherDashboardController::class, 'index'])->name('dashboard');
        Route::get('/analytics', [TeacherDashboardController::class, 'analytics'])->name('analytics.index');

        // Courses, Chapters & Lessons (Universal Content Editor + YouTube)
        Route::get('/courses', [CourseManagementController::class, 'index'])->name('courses.index');
        Route::post('/courses', [CourseManagementController::class, 'store'])->name('courses.store');
        Route::get('/courses/{course}', [CourseManagementController::class, 'show'])->name('courses.show');
        Route::put('/courses/{course}', [CourseManagementController::class, 'update'])->name('courses.update');
        Route::delete('/courses/{course}', [CourseManagementController::class, 'destroy'])->name('courses.destroy');
        Route::post('/courses/{course}/chapters', [CourseManagementController::class, 'storeChapter'])->name('chapters.store');
        Route::put('/courses/{course}/chapters/{chapter}', [CourseManagementController::class, 'updateChapter'])->name('chapters.update');
        Route::post('/courses/{course}/chapters/{chapter}/reorder', [CourseManagementController::class, 'reorderChapter'])->name('chapters.reorder');
        Route::delete('/courses/{course}/chapters/{chapter}', [CourseManagementController::class, 'destroyChapter'])->name('chapters.destroy');
        Route::get('/courses/{course}/chapters/{chapter}/lessons/create', [CourseManagementController::class, 'createLesson'])->name('lessons.create');
        Route::post('/courses/{course}/chapters/{chapter}/lessons', [CourseManagementController::class, 'storeLesson'])->name('lessons.store');
        Route::get('/courses/{course}/lessons/{lesson}/edit', [CourseManagementController::class, 'editLesson'])->name('lessons.edit');
        Route::get('/courses/{course}/lessons/{lesson}/preview', [CourseManagementController::class, 'previewLesson'])->name('lessons.preview');
        Route::put('/courses/{course}/lessons/{lesson}', [CourseManagementController::class, 'updateLesson'])->name('lessons.update');
        Route::post('/courses/{course}/lessons/{lesson}/reorder', [CourseManagementController::class, 'reorderLesson'])->name('lessons.reorder');
        Route::post('/courses/{course}/lessons/{lesson}/toggle-status', [CourseManagementController::class, 'toggleLessonStatus'])->name('lessons.toggle-status');
        Route::post('/courses/{course}/lessons/{lesson}/duplicate', [CourseManagementController::class, 'duplicateLesson'])->name('lessons.duplicate');
        Route::delete('/courses/{course}/lessons/{lesson}/attachments/{attachment}', [CourseManagementController::class, 'destroyAttachment'])->name('lessons.attachments.destroy');
        Route::delete('/courses/{course}/lessons/{lesson}/videos/{video}', [CourseManagementController::class, 'destroyVideo'])->name('lessons.videos.destroy');
        Route::delete('/courses/{course}/lessons/{lesson}', [CourseManagementController::class, 'destroyLesson'])->name('lessons.destroy');

        // Assignments & Submissions
        Route::get('/assignments', [AssessmentController::class, 'assignments'])->name('assignments.index');
        Route::post('/assignments', [AssessmentController::class, 'storeAssignment'])->name('assignments.store');
        Route::get('/assignments/{assignment}', [AssessmentController::class, 'showAssignment'])->name('assignments.show');
        Route::put('/assignments/{assignment}', [AssessmentController::class, 'updateAssignment'])->name('assignments.update');
        Route::delete('/assignments/{assignment}', [AssessmentController::class, 'destroyAssignment'])->name('assignments.destroy');
        Route::post('/submissions/{submission}/grade', [AssessmentController::class, 'gradeSubmission'])->name('submissions.grade');

        // Question Banks & Multi-Format Questions
        Route::get('/question-banks', [AssessmentController::class, 'questionBanks'])->name('question-banks.index');
        Route::post('/question-banks', [AssessmentController::class, 'storeQuestionBank'])->name('question-banks.store');
        Route::get('/question-banks/{questionBank}', [AssessmentController::class, 'showQuestionBank'])->name('question-banks.show');
        Route::put('/question-banks/{questionBank}', [AssessmentController::class, 'updateQuestionBank'])->name('question-banks.update');
        Route::delete('/question-banks/{questionBank}', [AssessmentController::class, 'destroyQuestionBank'])->name('question-banks.destroy');
        Route::get('/question-banks/{questionBank}/export', [AssessmentController::class, 'exportBankQuestions'])->name('question-banks.export');
        Route::post('/question-banks/{questionBank}/import', [AssessmentController::class, 'importBankQuestions'])->name('question-banks.import');
        Route::post('/question-banks/{questionBank}/questions', [AssessmentController::class, 'storeQuestion'])->name('questions.store');
        Route::put('/question-banks/{questionBank}/questions/{question}', [AssessmentController::class, 'updateQuestion'])->name('questions.update');
        Route::delete('/question-banks/{questionBank}/questions/{question}', [AssessmentController::class, 'destroyQuestion'])->name('questions.destroy');

        // Quizzes & Exams
        Route::get('/quizzes', [AssessmentController::class, 'quizzes'])->name('quizzes.index');
        Route::post('/quizzes', [AssessmentController::class, 'storeQuiz'])->name('quizzes.store');
        Route::get('/quizzes/{quiz}', [AssessmentController::class, 'showQuiz'])->name('quizzes.show');
        Route::put('/quizzes/{quiz}', [AssessmentController::class, 'updateQuiz'])->name('quizzes.update');
        Route::delete('/quizzes/{quiz}', [AssessmentController::class, 'destroyQuiz'])->name('quizzes.destroy');
        Route::post('/quiz-answers/{answer}/grade', [AssessmentController::class, 'gradeEssayAnswer'])->name('quiz-answers.grade');

        // Gradebook
        Route::get('/grades', [AssessmentController::class, 'grades'])->name('grades.index');
        Route::get('/grades/export', [AssessmentController::class, 'exportGradesCsv'])->name('grades.export');

        // Calendar & Schedule
        Route::get('/calendar', [TeacherCalendarController::class, 'index'])->name('calendar.index');
    });

    // =========================================================================
    // STUDENT PORTAL (/student/...)
    // =========================================================================
    Route::middleware('role:student')->prefix('student')->name('student.')->group(function () {
        Route::get('/dashboard', [StudentPortalController::class, 'dashboard'])->name('dashboard');
        Route::get('/courses', [StudentPortalController::class, 'courses'])->name('courses.index');
        Route::get('/courses/{course}', [StudentPortalController::class, 'showCourse'])->name('courses.show');
        Route::get('/courses/{course}/lessons/{lesson}', [StudentPortalController::class, 'showLesson'])->name('lessons.show');
        Route::post('/courses/{course}/lessons/{lesson}/complete', [StudentPortalController::class, 'completeLesson'])->name('lessons.complete');
        Route::post('/courses/{course}/lessons/{lesson}/discussions', [StudentPortalController::class, 'postLessonDiscussion'])->name('lessons.discussions.store');
        Route::get('/courses/{course}/attachments/{attachment}/download', [StudentPortalController::class, 'downloadAttachment'])->name('attachments.download');

        Route::get('/assignments', [StudentPortalController::class, 'assignments'])->name('assignments.index');
        Route::get('/assignments/{assignment}', [StudentPortalController::class, 'showAssignment'])->name('assignments.show');
        Route::post('/assignments/{assignment}/submit', [StudentPortalController::class, 'submitAssignment'])->name('assignments.submit');

        Route::get('/quizzes', [StudentPortalController::class, 'quizzes'])->name('quizzes.index');
        Route::get('/quizzes/{quiz}', [StudentPortalController::class, 'showQuiz'])->name('quizzes.show');
        Route::post('/quizzes/{quiz}/start', [StudentPortalController::class, 'startQuiz'])->name('quizzes.start');
        Route::get('/quizzes/{quiz}/attempts/{attempt}', [StudentPortalController::class, 'runQuiz'])->name('quizzes.runner');
        Route::post('/quizzes/{quiz}/attempts/{attempt}/save-answer', [StudentPortalController::class, 'saveQuizAnswer'])->name('quizzes.save-answer');
        Route::post('/quizzes/{quiz}/attempts/{attempt}/submit', [StudentPortalController::class, 'submitQuiz'])->name('quizzes.submit');

        Route::get('/grades', [StudentPortalController::class, 'grades'])->name('grades.index');
        Route::get('/progress', [StudentPortalController::class, 'progress'])->name('progress.index');

        // Course Catalog & Self-Enrollment
        Route::get('/catalog', [CourseCatalogController::class, 'index'])->name('catalog.index');
        Route::post('/catalog/{course}/enroll', [CourseCatalogController::class, 'enroll'])->name('catalog.enroll');

        // Digital Certificates
        Route::get('/certificates', [CertificateController::class, 'index'])->name('certificates.index');
        Route::get('/certificates/{course}', [CertificateController::class, 'show'])->name('certificates.show');

        // Resource Library (Formula & Module cheatsheets)
        Route::get('/resources', [ResourceLibraryController::class, 'index'])->name('resources.index');

        // Learning Calendar
        Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
    });
});
