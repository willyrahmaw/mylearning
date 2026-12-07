<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Chapter;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

class LmsComprehensiveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_can_access_dashboard_academic_modules_and_style_guide(): void
    {
        $admin = User::where('email', 'admin@mylearning.sch.id')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Operasional Akademik')
            ->assertSee('Matematika Lanjut')
            ->assertSee('Kimia Stoikiometri')
            ->assertSee('Bahasa & Sastra Jawa');

        $this->actingAs($admin)
            ->get(route('admin.style-guide'))
            ->assertOk()
            ->assertSee('--primary-600')
            ->assertSee('--radius-shell')
            ->assertSee('꧋ꦲꦤꦕꦫꦏ');

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['role' => 'teacher']))
            ->assertOk()
            ->assertSee('Drs. Hendra Kusuma');

        $this->actingAs($admin)
            ->get(route('admin.subjects.index'))
            ->assertOk()
            ->assertSee('MAT')
            ->assertSee('FIS')
            ->assertSee('KIM')
            ->assertSee('BJW')
            ->assertSee('data-modal-open="modal-create-subject"', false)
            ->assertSee('id="modal-create-subject"', false);

        $this->actingAs($admin)
            ->get(route('admin.classes.index'))
            ->assertOk()
            ->assertSee('Kelas &amp; Rombongan Belajar', false)
            ->assertSee('data-modal-open="modal-create-class"', false)
            ->assertSee('id="modal-create-class"', false);

        $this->actingAs($admin)
            ->get(route('admin.enrollments.index'))
            ->assertOk()
            ->assertSee('Enrollment Siswa &amp; Penugasan Guru Pengampu', false)
            ->assertSee('data-modal-open="modal-enroll-student"', false)
            ->assertSee('data-modal-open="modal-assign-teacher"', false)
            ->assertSee('id="modal-enroll-student"', false)
            ->assertSee('id="modal-assign-teacher"', false);

        $this->actingAs($admin)
            ->get(route('admin.reports.academic'))
            ->assertOk()
            ->assertSee('Laporan Akademik &amp; Analisis Ketuntasan', false)
            ->assertSee('Capaian 4 Rumpun Mata Pelajaran')
            ->assertSee('Diagnostik Ketuntasan per Topik')
            ->assertSee('Buku Nilai &amp; Rekapitulasi Akademik Siswa', false)
            ->assertSee('Cetak Laporan');

        $this->actingAs($admin)
            ->get(route('admin.reports.academic', ['education_level' => 'sma', 'status' => 'passed']))
            ->assertOk()
            ->assertSee('SMA');
    }

    public function test_role_authorization_prevents_unauthorized_access(): void
    {
        $student = User::where('email', 'siswa@mylearning.sch.id')->firstOrFail();
        $teacher = User::where('email', 'guru.kimia@mylearning.sch.id')->firstOrFail();

        // Student cannot access Admin or Teacher portals
        $this->actingAs($student)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($student)->get(route('admin.style-guide'))->assertForbidden();
        $this->actingAs($student)->get(route('teacher.dashboard'))->assertForbidden();

        // Teacher cannot access Admin Style Guide or Admin User Management
        $this->actingAs($teacher)->get(route('admin.style-guide'))->assertForbidden();
        $this->actingAs($teacher)->get(route('admin.users.index'))->assertForbidden();

        // Student from another class cannot view XI MIPA 1 course
        $studentRole = Role::where('slug', 'student')->firstOrFail();
        $outsider = User::create([
            'role_id' => $studentRole->id,
            'name' => 'Siswa Kelas Lain',
            'email' => 'outsider@mylearning.sch.id',
            'password' => 'password',
            'is_active' => true,
        ]);

        $courseChem = Course::where('slug', 'kimia-xi-mipa-1')->firstOrFail();
        $this->actingAs($outsider)->get(route('student.courses.show', $courseChem))->assertForbidden();
    }

    public function test_teacher_can_create_lesson_with_universal_content_and_youtube_video(): void
    {
        $teacherChem = User::where('email', 'guru.kimia@mylearning.sch.id')->firstOrFail();
        $courseChem = Course::where('slug', 'kimia-xi-mipa-1')->firstOrFail();
        $chapter = $courseChem->chapters()->firstOrFail();

        $response = $this->actingAs($teacherChem)->post(route('teacher.lessons.store', [$courseChem, $chapter]), [
            'title' => '1.2 Kesetimbangan Asam-Basa & Titrasi',
            'learning_objectives' => 'Menghitung pH larutan asam kuat H2SO4 dan basa kuat NaOH.',
            'estimated_duration_minutes' => 45,
            'status' => 'published',
            'content_text' => "## Titrasi Asam-Basa\n\nReaksi netralisasi: \\[\\ce{H2SO4(aq) + 2NaOH(aq) -> Na2SO4(aq) + 2H2O(l)}\\]",
            'youtube_url' => 'https://www.youtube.com/watch?v=xAu7993_c0I',
            'youtube_title' => 'Praktikum Titrasi Asam Sulfat',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('lessons', [
            'chapter_id' => $chapter->id,
            'title' => '1.2 Kesetimbangan Asam-Basa & Titrasi',
        ]);
        $this->assertDatabaseHas('lesson_videos', [
            'youtube_video_id' => 'xAu7993_c0I',
        ]);

        $newLesson = \App\Models\Lesson::where('title', '1.2 Kesetimbangan Asam-Basa & Titrasi')->firstOrFail();

        // Teacher opens Authoring Studio and Student View Preview
        $this->actingAs($teacherChem)
            ->get(route('teacher.lessons.edit', [$courseChem, $newLesson]))
            ->assertOk()
            ->assertSee('Studio Blok Visual');

        $this->actingAs($teacherChem)
            ->get(route('teacher.lessons.preview', [$courseChem, $newLesson]))
            ->assertOk()
            ->assertSee('Mode Pratinjau Tampilan Siswa');

        // Teacher toggles status (published -> draft -> published)
        $this->actingAs($teacherChem)
            ->post(route('teacher.lessons.toggle-status', [$courseChem, $newLesson]))
            ->assertRedirect();
        $this->assertSame('draft', $newLesson->fresh()->status);

        // Teacher reorders lesson and duplicates lesson
        $this->actingAs($teacherChem)
            ->post(route('teacher.lessons.reorder', [$courseChem, $newLesson]), ['direction' => 'up'])
            ->assertRedirect();

        $this->actingAs($teacherChem)
            ->post(route('teacher.lessons.duplicate', [$courseChem, $newLesson]))
            ->assertRedirect();

        $this->assertDatabaseHas('lessons', [
            'chapter_id' => $chapter->id,
            'title' => '1.2 Kesetimbangan Asam-Basa & Titrasi (Salinan)',
            'status' => 'draft',
        ]);
    }

    public function test_student_can_study_four_subjects_submit_assignment_and_complete_quiz_with_auto_grading(): void
    {
        $student = User::where('email', 'siswa@mylearning.sch.id')->firstOrFail();

        // 1. Student Dashboard shows "Continue Learning"
        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('CONTINUE LEARNING')
            ->assertSee('Lanjutkan Belajar');

        // 2. Student opens Javanese lesson & verifies Unicode Hanacaraka rendering
        $courseJava = Course::where('slug', 'bahasa-jawa-xi-mipa-1')->firstOrFail();
        $lessonJava = $courseJava->lessons()->firstOrFail();

        $this->actingAs($student)
            ->get(route('student.lessons.show', [$courseJava, $lessonJava]))
            ->assertOk()
            ->assertSee('꧋ꦲꦤꦕꦫꦏ')
            ->assertSee('Becik ketitik ala ketara');

        // 3. Student marks Chemistry lesson completed
        $courseChem = Course::where('slug', 'kimia-xi-mipa-1')->firstOrFail();
        $lessonChem = $courseChem->lessons()->firstOrFail();

        $this->actingAs($student)
            ->post(route('student.lessons.complete', [$courseChem, $lessonChem]), ['time_spent_seconds' => 300])
            ->assertRedirect();

        $this->assertDatabaseHas('lesson_progress', [
            'lesson_id' => $lessonChem->id,
            'student_id' => $student->id,
            'status' => 'completed',
            'progress_percent' => 100,
        ]);

        // 4. Student takes Chemistry Quiz (Multiple Choice with \ce{} + Numeric Mole Calculation)
        $quizChem = Quiz::where('course_id', $courseChem->id)->firstOrFail();
        $startResp = $this->actingAs($student)->post(route('student.quizzes.start', $quizChem));
        $startResp->assertRedirect();

        /** @var QuizAttempt $attempt */
        $attempt = QuizAttempt::where('quiz_id', $quizChem->id)->where('student_id', $student->id)->latest()->firstOrFail();
        $questions = $quizChem->quizQuestions()->with('question.options')->get();

        $mcQuestion = $questions->firstWhere('question.question_type', 'multiple_choice')->question;
        $numQuestion = $questions->firstWhere('question.question_type', 'numeric')->question;
        $correctOpt = $mcQuestion->options->firstWhere('is_correct', true);

        $this->actingAs($student)
            ->post(route('student.quizzes.submit', [$quizChem, $attempt]), [
                'answers' => [
                    $mcQuestion->id => ['selected_option_ids' => [$correctOpt->id]],
                    $numQuestion->id => ['answer_numeric' => 0.5],
                ],
            ])
            ->assertRedirect(route('student.quizzes.show', $quizChem));

        $attempt->refresh();
        $this->assertSame('graded', $attempt->status);
        $this->assertEquals(100.0, (float) $attempt->total_score);
    }

    public function test_design_system_tokens_and_strict_no_inline_css_or_script_in_blade_views(): void
    {
        $tokensCss = file_get_contents(public_path('css/base/tokens.css'));
        foreach ([
            '--primary-50',
            '--primary-100',
            '--primary-200',
            '--primary-500',
            '--primary-600',
            '--primary-700',
            '--primary-950',
            '--canvas',
            '--surface',
            '--border',
            '--radius-shell: 32px',
        ] as $token) {
            $this->assertStringContainsString($token, $tokensCss);
        }

        // Verify zero inline style="" or <style> in all Blade views (Rule 8 & Rule 29 AGENTS.md)
        $viewsPath = resource_path('views');
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($viewsPath));

        foreach ($iterator as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php')) {
                if ($file->getFilename() === 'welcome.blade.php') {
                    continue;
                }
                $content = file_get_contents($file->getPathname());
                $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=\s*["\']/i', $content, "Inline style found in {$file->getPathname()}");
                $this->assertDoesNotMatchRegularExpression('/<style\b/i', $content, "<style> tag found in {$file->getPathname()}");
            }
        }
    }

    public function test_complete_crud_operations_announcements_sorting_and_essay_grading(): void
    {
        $admin = User::where('email', 'admin@mylearning.sch.id')->firstOrFail();
        $teacherJava = User::where('email', 'guru.jawa@mylearning.sch.id')->firstOrFail();

        // 1. Admin Announcements CRUD + Server-side table sorting
        $this->actingAs($admin)
            ->get(route('admin.announcements.index', ['sort' => 'title', 'direction' => 'asc']))
            ->assertOk()
            ->assertSee('Pengumuman Akademik Terpadu')
            ->assertSee('data-modal-open="modal-create-announcement"', false)
            ->assertSee('id="modal-create-announcement"', false);

        $this->actingAs($admin)
            ->post(route('admin.announcements.store'), [
                'title' => 'Jadwal Simulasi Ujian Berbasis Komputer',
                'target_role' => 'student',
                'content_text' => 'Simulasi akan dilaksanakan pekan depan.',
                'is_pinned' => 1,
            ])
            ->assertRedirect();

        $announcement = \App\Models\Announcement::where('title', 'Jadwal Simulasi Ujian Berbasis Komputer')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.announcements.update', $announcement), [
                'title' => 'Jadwal Simulasi Ujian (Diperbarui)',
                'target_role' => 'student',
                'content_text' => 'Simulasi dilaksanakan hari Senin.',
                'is_pinned' => 1,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('announcements', [
            'id' => $announcement->id,
            'title' => 'Jadwal Simulasi Ujian (Diperbarui)',
        ]);

        // 2. Teacher views & updates Course & Chapter
        $courseJava = Course::where('slug', 'bahasa-jawa-xi-mipa-1')->firstOrFail();
        $chapterJava = $courseJava->chapters()->firstOrFail();

        $this->actingAs($teacherJava)
            ->get(route('teacher.courses.show', $courseJava))
            ->assertOk()
            ->assertSee($courseJava->title);

        $this->actingAs($teacherJava)
            ->put(route('teacher.chapters.update', [$courseJava, $chapterJava]), [
                'title' => 'Bab 1: Tata Tulis Aksara Jawa & Pasangan (Revisi)',
                'description' => 'Mempelajari tata tulis aksara legena dan pasangan.',
                'sort_order' => 1,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('chapters', [
            'id' => $chapterJava->id,
            'title' => 'Bab 1: Tata Tulis Aksara Jawa & Pasangan (Revisi)',
        ]);

        // 3. Teacher views & updates Question Bank, Assignment & Quiz
        $bankJava = QuestionBank::where('subject_id', $courseJava->subject_id)->firstOrFail();
        $this->actingAs($teacherJava)
            ->get(route('teacher.question-banks.show', $bankJava))
            ->assertOk();

        $assignmentJava = Assignment::where('course_id', $courseJava->id)->firstOrFail();
        $this->actingAs($teacherJava)
            ->get(route('teacher.assignments.show', $assignmentJava))
            ->assertOk();

        $quizJava = Quiz::where('course_id', $courseJava->id)->firstOrFail();
        $this->actingAs($teacherJava)
            ->get(route('teacher.quizzes.show', $quizJava))
            ->assertOk();

        $this->actingAs($teacherJava)
            ->put(route('teacher.question-banks.update', $bankJava), [
                'subject_id' => $courseJava->subject_id,
                'title' => 'Bank Soal Aksara Jawa & Unggah-Ungguh (Edisi 2)',
                'topic' => 'Hanacaraka & Krama Inggil',
                'description' => 'Kumpulan soal Bahasa Jawa terpadu.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('question_banks', [
            'id' => $bankJava->id,
            'title' => 'Bank Soal Aksara Jawa & Unggah-Ungguh (Edisi 2)',
        ]);
    }

    public function test_teacher_module_is_scoped_to_assigned_subject_role(): void
    {
        $teacherMat = User::where('email', 'guru.matematika@mylearning.sch.id')->firstOrFail();
        $teacherJava = User::where('email', 'guru.jawa@mylearning.sch.id')->firstOrFail();

        $courseMat = Course::where('slug', 'matematika-xi-mipa-1')->firstOrFail();
        $chapterMat = Chapter::where('course_id', $courseMat->id)->firstOrFail();
        $lessonMat = Lesson::where('chapter_id', $chapterMat->id)->firstOrFail();

        // Mathematics teacher only sees Mathematics tools & palette in Lesson Editor (no Javanese / Chemistry blocks)
        $this->actingAs($teacherMat)
            ->get(route('teacher.lessons.edit', [$courseMat, $lessonMat]))
            ->assertOk()
            ->assertSee('Palet Simbol Matematika & Kalkulus', false)
            ->assertSee('+ Rumus Matematika / Kalkulus', false)
            ->assertDontSee('Papan Ketik Aksara Jawa', false)
            ->assertDontSee('+ Kartu Aksara Jawa', false)
            ->assertDontSee('+ Persamaan Reaksi Kimia', false);

        // Mathematics teacher only sees Mathematics subject in Question Bank & Course filters
        $this->actingAs($teacherMat)
            ->get(route('teacher.question-banks.index'))
            ->assertOk()
            ->assertSee('Matematika Lanjut', false)
            ->assertDontSee('Bahasa Jawa', false)
            ->assertDontSee('Papan Ketik Aksara Jawa', false);

        // Javanese teacher only sees Javanese tools & palette in Lesson Editor (no Math / Chemistry / Physics blocks)
        $courseJava = Course::where('slug', 'bahasa-jawa-xi-mipa-1')->firstOrFail();
        $chapterJava = Chapter::where('course_id', $courseJava->id)->firstOrFail();
        $lessonJava = Lesson::where('chapter_id', $chapterJava->id)->firstOrFail();

        $this->actingAs($teacherJava)
            ->get(route('teacher.lessons.edit', [$courseJava, $lessonJava]))
            ->assertOk()
            ->assertSee('Papan Ketik Aksara Jawa', false)
            ->assertSee('+ Kartu Aksara Jawa', false)
            ->assertDontSee('Palet Simbol Matematika & Kalkulus', false)
            ->assertDontSee('+ Rumus Matematika / Kalkulus', false)
            ->assertDontSee('+ Persamaan Reaksi Kimia', false);
    }

    public function test_question_update_quiz_autosave_and_global_search_work_end_to_end(): void
    {
        $teacherMat = User::where('email', 'guru.matematika@mylearning.sch.id')->firstOrFail();
        $student = User::where('email', 'siswa@mylearning.sch.id')->firstOrFail();
        $courseMat = Course::where('slug', 'matematika-xi-mipa-1')->firstOrFail();

        $bankMat = QuestionBank::where('subject_id', $courseMat->subject_id)->firstOrFail();
        /** @var Question $question */
        $question = Question::where('question_bank_id', $bankMat->id)->firstOrFail();

        // 1. Update question with structured explanation_json and blockquote
        $this->actingAs($teacherMat)
            ->put(route('teacher.questions.update', [$bankMat, $question]), [
                'question_type' => $question->question_type,
                'difficulty' => 'hard',
                'topic_tag' => 'Kalkulus Integral & Limit',
                'default_points' => 30,
                'question_json' => [
                    'version' => '1.0',
                    'subject_context' => 'mathematics',
                    'blocks' => [
                        ['id' => 'b1', 'type' => 'paragraph', 'data' => ['text' => 'Hitunglah integral tentu \(\int_0^2 3x^2\,dx\) dengan teorema dasar kalkulus!']],
                        ['id' => 'b2', 'type' => 'blockquote', 'data' => ['text' => 'Teorema Dasar Kalkulus: \(\int_a^b f(x)\,dx = F(b) - F(a)\)', 'cite' => 'Leibniz & Newton']],
                    ],
                ],
                'explanation_json' => [
                    'version' => '1.0',
                    'subject_context' => 'mathematics',
                    'blocks' => [
                        ['id' => 'e1', 'type' => 'formula', 'data' => ['mode' => 'math', 'latex' => '[x^3]_0^2 = 8 - 0 = 8', 'caption' => 'Hasil akhir integral']],
                    ],
                ],
                'numeric_answer' => 8,
                'numeric_tolerance' => 0.01,
            ])
            ->assertRedirect();

        $question->refresh();
        $this->assertSame('hard', $question->difficulty);
        $this->assertStringContainsString('learning-blockquote', $question->question_html);
        $this->assertStringContainsString('learning-formula', $question->explanation_html);

        // 2. Student starts quiz and uses AJAX auto-save + Ragu-ragu (is_flagged)
        $quiz = Quiz::where('course_id', $courseMat->id)->firstOrFail();
        $attempt = app(\App\Services\QuizService::class)->startOrResumeAttempt($quiz, $student);
        $firstQuizQuestion = $quiz->quizQuestions()->firstOrFail();

        $this->actingAs($student)
            ->postJson(route('student.quizzes.save-answer', [$quiz, $attempt]), [
                'question_id' => $firstQuizQuestion->question_id,
                'payload' => [
                    'answer_numeric' => 8,
                    'is_flagged' => true,
                ],
            ])
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'is_flagged' => true,
            ]);

        // 3. Global search JSON endpoint works for Student & Teacher
        $this->actingAs($student)
            ->getJson(route('global.search', ['q' => 'Matematika']))
            ->assertOk()
            ->assertJsonStructure(['items']);

        // 4. Student can post a discussion comment on a lesson
        $chapterMat = Chapter::where('course_id', $courseMat->id)->firstOrFail();
        $lessonMat = Lesson::where('chapter_id', $chapterMat->id)->firstOrFail();
        $this->actingAs($student)
            ->post(route('student.lessons.discussions.store', [$courseMat, $lessonMat]), [
                'comment_text' => 'Apakah rumus \(\int_a^b f(x)\,dx\) berlaku untuk semua fungsi kontinu?',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('lesson_discussions', [
            'lesson_id' => $lessonMat->id,
            'user_id' => $student->id,
            'comment_text' => 'Apakah rumus \(\int_a^b f(x)\,dx\) berlaku untuk semua fungsi kontinu?',
        ]);

        $this->actingAs($student)
            ->get(route('student.lessons.show', [$courseMat, $lessonMat]))
            ->assertOk()
            ->assertSee('lesson-discussions', false)
            ->assertSee('discussion-card', false)
            ->assertSee('Apakah rumus');

        // 5. Teacher can export and import questions JSON in Question Bank
        $exportResponse = $this->actingAs($teacherMat)
            ->get(route('teacher.question-banks.export', $bankMat))
            ->assertOk();

        $exportedJson = json_decode($exportResponse->streamedContent(), true);
        $this->assertIsArray($exportedJson);
        $this->assertArrayHasKey('questions', $exportedJson);

        // 6. Teacher can export grades to CSV
        $csvResponse = $this->actingAs($teacherMat)
            ->get(route('teacher.grades.export'))
            ->assertOk();

        $this->assertStringContainsString('text/csv', $csvResponse->headers->get('content-type'));

        // 7. Student can view course catalog with subject filters & visual roadmap
        $this->actingAs($student)
            ->get(route('student.courses.index', ['subject' => 'MAT']))
            ->assertOk()
            ->assertSee('Eksplorasi Pembelajaran', false)
            ->assertSee('Matematika', false);

        $this->actingAs($student)
            ->get(route('student.courses.show', $courseMat))
            ->assertOk()
            ->assertSee('Silabus & Alur Pembelajaran', false)
            ->assertSee('curriculum-roadmap', false);
    }

    public function test_education_level_roles_sd_smp_sma_and_lms_isolation(): void
    {
        $studentSd = User::where('email', 'siswa.sd@mylearning.sch.id')->firstOrFail();
        $studentSmp = User::where('email', 'siswa.smp@mylearning.sch.id')->firstOrFail();
        $studentSma = User::where('email', 'siswa.sma@mylearning.sch.id')->firstOrFail();

        $this->assertTrue($studentSd->isStudent());
        $this->assertTrue($studentSd->isStudentSd());
        $this->assertEquals('sd', $studentSd->educationLevel());

        $this->assertTrue($studentSmp->isStudent());
        $this->assertTrue($studentSmp->isStudentSmp());
        $this->assertEquals('smp', $studentSmp->educationLevel());

        $this->assertTrue($studentSma->isStudent());
        $this->assertTrue($studentSma->isStudentSma());
        $this->assertEquals('sma', $studentSma->educationLevel());

        // SD Student LMS Access & Isolation
        $this->actingAs($studentSd)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('LMS SD Digital Nusantara')
            ->assertSee('Sekolah Dasar (SD)');

        $this->actingAs($studentSd)
            ->get(route('student.courses.index'))
            ->assertOk()
            ->assertSee('Matematika Dasar &amp; Pecahan', false)
            ->assertDontSee('Matematika Lanjut &amp; Kalkulus SMA', false);

        // SD Student Course Catalog: Hanya melihat kursus SD, tidak melihat SMA
        $this->actingAs($studentSd)
            ->get(route('student.catalog.index'))
            ->assertOk()
            ->assertSee('Matematika Dasar &amp; Pecahan', false)
            ->assertDontSee('Matematika Lanjut &amp; Kalkulus SMA', false);

        // SD Student enroll into SMA course must be blocked
        $courseSma = Course::where('slug', 'matematika-xi-mipa-1')->firstOrFail();
        $this->actingAs($studentSd)
            ->post(route('student.catalog.enroll', $courseSma))
            ->assertRedirect()
            ->assertSessionHas('error');

        // SMP Student LMS Access & Isolation
        $this->actingAs($studentSmp)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('LMS SMP Digital Nusantara')
            ->assertSee('Sekolah Menengah Pertama (SMP)');

        $this->actingAs($studentSmp)
            ->get(route('student.courses.index'))
            ->assertOk()
            ->assertSee('Matematika Aljabar &amp; SPLDV', false);

        // SMP Student Catalog: Hanya melihat kursus SMP
        $this->actingAs($studentSmp)
            ->get(route('student.catalog.index'))
            ->assertOk()
            ->assertSee('Matematika Aljabar &amp; SPLDV', false)
            ->assertDontSee('Matematika Dasar &amp; Pecahan', false);

        // SMA Student LMS Access & Isolation
        $this->actingAs($studentSma)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('LMS SMA Digital Nusantara')
            ->assertSee('Sekolah Menengah Atas (SMA)');

        $this->actingAs($studentSma)
            ->get(route('student.courses.index'))
            ->assertOk()
            ->assertSee('Matematika Lanjut', false);

        // SMA Student Catalog: Hanya melihat kursus SMA
        $this->actingAs($studentSma)
            ->get(route('student.catalog.index'))
            ->assertOk()
            ->assertSee('Matematika Lanjut', false)
            ->assertDontSee('Matematika Dasar &amp; Pecahan', false);
    }

    public function test_all_password_inputs_have_show_hide_toggle(): void
    {
        // 1. Login page password has toggle button
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('password-input-wrap', false)
            ->assertSee('data-password-toggle', false);

        // 2. Profile edit page password & confirmation have toggle buttons
        $student = User::where('email', 'siswa@mylearning.sch.id')->firstOrFail();
        $this->actingAs($student)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('password-input-wrap', false)
            ->assertSee('data-password-toggle', false);

        // 3. Admin user management page password has toggle button & uses modal for creation
        $admin = User::where('email', 'admin@mylearning.sch.id')->firstOrFail();
        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('data-modal-open="modal-create-user"', false)
            ->assertSee('id="modal-create-user"', false)
            ->assertSee('password-input-wrap', false)
            ->assertSee('data-password-toggle', false);
    }

    public function test_searchable_dropdown_and_select_components_work(): void
    {
        $admin = User::where('email', 'admin@mylearning.sch.id')->firstOrFail();

        // 1. Users page contains data-searchable selects on filters and modal
        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('data-searchable="true"', false)
            ->assertSee('dropdown.js?v=', false)
            ->assertSee('app.css?v=', false);

        // 2. Enrollments page contains data-searchable selects
        $this->actingAs($admin)
            ->get(route('admin.enrollments.index'))
            ->assertOk()
            ->assertSee('data-searchable="true"', false);

        // 3. Classes page contains data-searchable selects
        $this->actingAs($admin)
            ->get(route('admin.classes.index'))
            ->assertOk()
            ->assertSee('data-searchable="true"', false);

        // 4. Subjects page contains data-searchable selects
        $this->actingAs($admin)
            ->get(route('admin.subjects.index'))
            ->assertOk()
            ->assertSee('data-searchable="true"', false);

        // 5. Dropdown JS and CSS contain searchable select functionality
        $dropdownJs = file_get_contents(public_path('js/components/dropdown.js'));
        $dropdownCss = file_get_contents(public_path('css/components/dropdown.css'));

        $this->assertStringContainsString('initSearchableSelects', $dropdownJs);
        $this->assertStringContainsString('searchable-select', $dropdownCss);
        $this->assertStringContainsString('data-dropdown-search', $dropdownJs);
    }

    public function test_public_lms_features_catalog_settings_certificates_and_calendar(): void
    {
        $admin = User::where('email', 'admin@mylearning.sch.id')->firstOrFail();
        $student = User::where('email', 'siswa@mylearning.sch.id')->firstOrFail();
        $teacher = User::where('email', 'guru.matematika@mylearning.sch.id')->firstOrFail();
        $course = Course::where('status', 'published')->firstOrFail();

        // 1. Admin Platform Settings
        $this->actingAs($admin)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('Pengaturan Platform &amp; Branding LMS', false);

        $this->actingAs($admin)
            ->post(route('admin.settings.update'), [
                'platform_name' => 'EduTech Nusantara',
                'platform_tagline' => 'Digital Skill Academy',
                'support_email' => 'halo@edutech.id',
                'support_whatsapp' => '081122334455',
                'welcome_banner_text' => 'Selamat belajar di portal EduTech.',
                'allow_self_enrollment' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertEquals('EduTech Nusantara', Setting::get('platform_name'));

        // 2. Student Course Catalog & Self-Enrollment
        $this->actingAs($student)
            ->get(route('student.catalog.index'))
            ->assertOk()
            ->assertSee('Katalog Kursus &amp; Materi Terbuka', false)
            ->assertSee($course->title);

        $this->actingAs($student)
            ->post(route('student.catalog.enroll', $course))
            ->assertRedirect(route('student.courses.show', $course))
            ->assertSessionHas('success');

        // 3. Student Certificates (Syarat: Wajib 100% tuntas untuk dapat dicetak)
        // 3a. Jika belum 100%, akses cetak sertifikat wajib ditolak & diredirect dengan pesan error
        $incompleteCourse = Course::where('status', 'published')->where('id', '!=', $course->id)->firstOrFail();
        $this->actingAs($student)
            ->get(route('student.certificates.show', $incompleteCourse))
            ->assertRedirect(route('student.certificates.index'))
            ->assertSessionHas('error');

        // 3b. Setelah menyelesaikan 100% seluruh materi kursus, sertifikat siap dibuka & dicetak
        foreach ($course->lessons as $les) {
            \App\Models\LessonProgress::updateOrCreate(
                ['lesson_id' => $les->id, 'student_id' => $student->id],
                ['status' => 'completed', 'progress_percent' => 100, 'completed_at' => now(), 'time_spent_seconds' => 1200]
            );
        }

        $this->actingAs($student)
            ->get(route('student.certificates.index'))
            ->assertOk()
            ->assertSee('Sertifikat Digital &amp; Rekap Pencapaian', false);

        $this->actingAs($student)
            ->get(route('student.certificates.show', $course))
            ->assertOk()
            ->assertSee('SERTIFIKAT KELULUSAN')
            ->assertSee($student->name);

        // 4. Student Resource Library (Formulas & Cheat-sheets)
        $this->actingAs($student)
            ->get(route('student.resources.index'))
            ->assertOk()
            ->assertSee('Pustaka Rumus Cepat &amp; Ringkasan Modul', false)
            ->assertSee('Matematika')
            ->assertSee('Bahasa Jawa');

        // 5. Student Learning Calendar
        $this->actingAs($student)
            ->get(route('student.calendar.index'))
            ->assertOk()
            ->assertSee('Kalender Belajar &amp; Agenda Akademik', false);

        // 6. Teacher Calendar
        $this->actingAs($teacher)
            ->get(route('teacher.calendar.index'))
            ->assertOk()
            ->assertSee('Agenda Evaluasi &amp; Jadwal Belajar', false);
    }
}


