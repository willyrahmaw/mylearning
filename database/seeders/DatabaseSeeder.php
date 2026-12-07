<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Chapter;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Permission;
use App\Models\PortalNotification;
use App\Models\QuestionBank;
use App\Models\Quiz;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\TeacherSubject;
use App\Models\User;
use App\Services\ContentService;
use App\Services\GradingService;
use App\Services\ProgressService;
use App\Services\QuestionBankService;
use App\Services\QuizService;
use App\Services\YouTubeService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $contentService = app(ContentService::class);
        $youTubeService = app(YouTubeService::class);
        $questionBankService = app(QuestionBankService::class);
        $quizService = app(QuizService::class);
        $gradingService = app(GradingService::class);
        $progressService = app(ProgressService::class);

        // =====================================================================
        // 1. ROLES & PERMISSIONS (Admin, Guru, Siswa SD, SMP, SMA)
        // =====================================================================
        $adminRole = Role::updateOrCreate(['slug' => 'admin'], [
            'name' => 'Administrator',
            'description' => 'Pengelola penuh sistem akademik, pengguna, kurikulum, dan analitik sekolah.',
        ]);
        $teacherRole = Role::updateOrCreate(['slug' => 'teacher'], [
            'name' => 'Guru Pengampu',
            'description' => 'Pengelola materi pembelajaran, Universal Content Editor, bank soal, tugas, kuis, dan penilaian.',
        ]);
        $studentRole = Role::updateOrCreate(['slug' => 'student'], [
            'name' => 'Siswa (Umum)',
            'description' => 'Peserta didik yang mengakses materi, video, tugas, kuis/ujian, dan memantau perkembangan akademik.',
        ]);
        $studentSdRole = Role::updateOrCreate(['slug' => 'student_sd'], [
            'name' => 'Siswa SD',
            'description' => 'Peserta didik jenjang Sekolah Dasar (SD Kelas 1 - 6) dengan modul dan antarmuka ramah anak.',
        ]);
        $studentSmpRole = Role::updateOrCreate(['slug' => 'student_smp'], [
            'name' => 'Siswa SMP',
            'description' => 'Peserta didik jenjang Sekolah Menengah Pertama (SMP Kelas 7 - 9) dengan eksplorasi sains & aljabar.',
        ]);
        $studentSmaRole = Role::updateOrCreate(['slug' => 'student_sma'], [
            'name' => 'Siswa SMA',
            'description' => 'Peserta didik jenjang Sekolah Menengah Atas (SMA Kelas 10 - 12) dengan kalkulus, mekanika & kimia lanjut.',
        ]);

        $permissionsData = [
            ['slug' => 'users.manage', 'name' => 'Kelola Pengguna', 'module' => 'users'],
            ['slug' => 'academic.manage', 'name' => 'Kelola Akademik', 'module' => 'academic'],
            ['slug' => 'style-guide.view', 'name' => 'Lihat Style Guide', 'module' => 'system'],
            ['slug' => 'courses.manage', 'name' => 'Kelola Kursus & Materi', 'module' => 'learning'],
            ['slug' => 'assessments.manage', 'name' => 'Kelola Tugas, Bank Soal & Ujian', 'module' => 'assessment'],
            ['slug' => 'grades.manage', 'name' => 'Kelola Penilaian & Evaluasi', 'module' => 'assessment'],
            ['slug' => 'learning.access', 'name' => 'Akses Ruang Belajar Siswa', 'module' => 'learning'],
        ];

        $permModels = collect($permissionsData)->mapWithKeys(fn ($p) => [
            $p['slug'] => Permission::updateOrCreate(['slug' => $p['slug']], $p),
        ]);

        $adminRole->permissions()->sync($permModels->pluck('id'));
        $teacherRole->permissions()->sync($permModels->only(['courses.manage', 'assessments.manage', 'grades.manage'])->pluck('id'));
        $studentRole->permissions()->sync($permModels->only(['learning.access'])->pluck('id'));
        $studentSdRole->permissions()->sync($permModels->only(['learning.access'])->pluck('id'));
        $studentSmpRole->permissions()->sync($permModels->only(['learning.access'])->pluck('id'));
        $studentSmaRole->permissions()->sync($permModels->only(['learning.access'])->pluck('id'));

        // =====================================================================
        // 2. USERS (1 Admin, 4 Specialized Subject Teachers, 6 Students)
        // =====================================================================
        $admin = User::updateOrCreate(['email' => 'admin@mylearning.sch.id'], [
            'role_id' => $adminRole->id,
            'name' => 'Dr. Arya Wijaya, M.Kom.',
            'password' => Hash::make('password'),
            'phone' => '081234500001',
            'is_active' => true,
            'last_login_at' => now()->subMinutes(10),
        ]);

        $teacherMath = User::updateOrCreate(['email' => 'guru.matematika@mylearning.sch.id'], [
            'role_id' => $teacherRole->id,
            'name' => 'Drs. Hendra Kusuma, M.Pd.',
            'password' => Hash::make('password'),
            'phone' => '081234500002',
            'is_active' => true,
            'last_login_at' => now()->subHours(1),
        ]);

        $teacherPhysics = User::updateOrCreate(['email' => 'guru.fisika@mylearning.sch.id'], [
            'role_id' => $teacherRole->id,
            'name' => 'Bambang Wicaksono, S.Si., M.Sc.',
            'password' => Hash::make('password'),
            'phone' => '081234500003',
            'is_active' => true,
            'last_login_at' => now()->subHours(2),
        ]);

        $teacherChem = User::updateOrCreate(['email' => 'guru.kimia@mylearning.sch.id'], [
            'role_id' => $teacherRole->id,
            'name' => 'Ratna Pratiwi, S.Pd., M.Si.',
            'password' => Hash::make('password'),
            'phone' => '081234500004',
            'is_active' => true,
            'last_login_at' => now()->subMinutes(35),
        ]);

        $teacherJava = User::updateOrCreate(['email' => 'guru.jawa@mylearning.sch.id'], [
            'role_id' => $teacherRole->id,
            'name' => 'KRT. Suryo Hadiningrat, S.S., M.Hum.',
            'password' => Hash::make('password'),
            'phone' => '081234500005',
            'is_active' => true,
            'last_login_at' => now()->subHours(3),
        ]);

        $student1 = User::updateOrCreate(['email' => 'siswa@mylearning.sch.id'], [
            'role_id' => $studentSmaRole->id,
            'name' => 'Nadya Putri Maharani (Siswa SMA)',
            'password' => Hash::make('password'),
            'phone' => '081355500001',
            'education_level' => 'sma',
            'is_active' => true,
            'last_login_at' => now()->subMinutes(5),
        ]);

        $studentSma = User::updateOrCreate(['email' => 'siswa.sma@mylearning.sch.id'], [
            'role_id' => $studentSmaRole->id,
            'name' => 'Nadya Putri Maharani',
            'password' => Hash::make('password'),
            'phone' => '081355500009',
            'education_level' => 'sma',
            'is_active' => true,
            'last_login_at' => now()->subMinutes(5),
        ]);

        $studentSd = User::updateOrCreate(['email' => 'siswa.sd@mylearning.sch.id'], [
            'role_id' => $studentSdRole->id,
            'name' => 'Budi Santoso (Siswa SD)',
            'password' => Hash::make('password'),
            'phone' => '081355500010',
            'education_level' => 'sd',
            'is_active' => true,
            'last_login_at' => now()->subHours(1),
        ]);

        $studentSmp = User::updateOrCreate(['email' => 'siswa.smp@mylearning.sch.id'], [
            'role_id' => $studentSmpRole->id,
            'name' => 'Siti Rahmawati (Siswa SMP)',
            'password' => Hash::make('password'),
            'phone' => '081355500011',
            'education_level' => 'smp',
            'is_active' => true,
            'last_login_at' => now()->subHours(2),
        ]);

        $student2 = User::updateOrCreate(['email' => 'andi.pratama@mylearning.sch.id'], [
            'role_id' => $studentSmaRole->id,
            'name' => 'Andi Pratama Saputra',
            'password' => Hash::make('password'),
            'phone' => '081355500002',
            'education_level' => 'sma',
            'is_active' => true,
            'last_login_at' => now()->subHours(4),
        ]);

        $student3 = User::updateOrCreate(['email' => 'rina.kartika@mylearning.sch.id'], [
            'role_id' => $studentSmaRole->id,
            'name' => 'Rina Kartika Sari',
            'password' => Hash::make('password'),
            'phone' => '081355500003',
            'education_level' => 'sma',
            'is_active' => true,
            'last_login_at' => now()->subHours(6),
        ]);

        $student4 = User::updateOrCreate(['email' => 'bagas.setiawan@mylearning.sch.id'], [
            'role_id' => $studentSmaRole->id,
            'name' => 'Bagas Setiawan Pratama',
            'password' => Hash::make('password'),
            'phone' => '081355500004',
            'education_level' => 'sma',
            'is_active' => true,
            'last_login_at' => now()->subHours(8),
        ]);

        $student5 = User::updateOrCreate(['email' => 'citra.lestari@mylearning.sch.id'], [
            'role_id' => $studentSmaRole->id,
            'name' => 'Citra Ayu Lestari',
            'password' => Hash::make('password'),
            'phone' => '081355500005',
            'education_level' => 'sma',
            'is_active' => true,
            'last_login_at' => now()->subHours(12),
        ]);

        $student6 = User::updateOrCreate(['email' => 'dimas.aditya@mylearning.sch.id'], [
            'role_id' => $studentSmaRole->id,
            'name' => 'Dimas Aditya Nugraha',
            'password' => Hash::make('password'),
            'phone' => '081355500006',
            'education_level' => 'sma',
            'is_active' => true,
            'last_login_at' => now()->subDay(),
        ]);

        // =====================================================================
        // 3. ACADEMIC YEARS, SEMESTERS & SCHOOL CLASSES (SD, SMP, SMA)
        // =====================================================================
        $prevYear = AcademicYear::updateOrCreate(['name' => '2025/2026'], [
            'start_date' => '2025-07-14',
            'end_date' => '2026-06-20',
            'is_active' => false,
        ]);
        Semester::updateOrCreate(
            ['academic_year_id' => $prevYear->id, 'code' => '2'],
            ['name' => 'Semester Genap', 'is_active' => false]
        );

        $academicYear = AcademicYear::updateOrCreate(['name' => '2026/2027'], [
            'start_date' => '2026-07-13',
            'end_date' => '2027-06-25',
            'is_active' => true,
        ]);

        $semesterGanjil = Semester::updateOrCreate(
            ['academic_year_id' => $academicYear->id, 'code' => '1'],
            ['name' => 'Semester Ganjil', 'is_active' => true]
        );
        Semester::updateOrCreate(
            ['academic_year_id' => $academicYear->id, 'code' => '2'],
            ['name' => 'Semester Genap', 'is_active' => false]
        );

        // Kelas SD, SMP, SMA
        $classSd = SchoolClass::updateOrCreate(
            ['academic_year_id' => $academicYear->id, 'name' => 'Kelas 5 SD Prestasi'],
            ['homeroom_teacher_id' => $teacherMath->id, 'grade_level' => '5', 'education_level' => 'sd', 'capacity' => 30]
        );

        $classSmp = SchoolClass::updateOrCreate(
            ['academic_year_id' => $academicYear->id, 'name' => 'VIII SMP Unggulan'],
            ['homeroom_teacher_id' => $teacherPhysics->id, 'grade_level' => '8', 'education_level' => 'smp', 'capacity' => 32]
        );

        $class11Mipa1 = SchoolClass::updateOrCreate(
            ['academic_year_id' => $academicYear->id, 'name' => 'XI MIPA 1'],
            ['homeroom_teacher_id' => $teacherMath->id, 'grade_level' => '11', 'education_level' => 'sma', 'capacity' => 36]
        );

        $class10Mipa1 = SchoolClass::updateOrCreate(
            ['academic_year_id' => $academicYear->id, 'name' => 'X MIPA 1'],
            ['homeroom_teacher_id' => $teacherPhysics->id, 'grade_level' => '10', 'education_level' => 'sma', 'capacity' => 36]
        );

        $class12Mipa1 = SchoolClass::updateOrCreate(
            ['academic_year_id' => $academicYear->id, 'name' => 'XII MIPA 1'],
            ['homeroom_teacher_id' => $teacherChem->id, 'grade_level' => '12', 'education_level' => 'sma', 'capacity' => 36]
        );

        // Enrollment per jenjang
        Enrollment::updateOrCreate(
            ['student_id' => $studentSd->id, 'class_id' => $classSd->id, 'semester_id' => $semesterGanjil->id],
            ['status' => 'active', 'enrolled_at' => now()->subMonths(2)]
        );

        Enrollment::updateOrCreate(
            ['student_id' => $studentSmp->id, 'class_id' => $classSmp->id, 'semester_id' => $semesterGanjil->id],
            ['status' => 'active', 'enrolled_at' => now()->subMonths(2)]
        );

        Enrollment::updateOrCreate(
            ['student_id' => $studentSma->id, 'class_id' => $class11Mipa1->id, 'semester_id' => $semesterGanjil->id],
            ['status' => 'active', 'enrolled_at' => now()->subMonths(2)]
        );

        foreach ([$student1, $student2, $student3, $student4, $student5] as $stu) {
            Enrollment::updateOrCreate(
                ['student_id' => $stu->id, 'class_id' => $class11Mipa1->id, 'semester_id' => $semesterGanjil->id],
                ['status' => 'active', 'enrolled_at' => now()->subMonths(2)]
            );
        }

        Enrollment::updateOrCreate(
            ['student_id' => $student6->id, 'class_id' => $class10Mipa1->id, 'semester_id' => $semesterGanjil->id],
            ['status' => 'active', 'enrolled_at' => now()->subMonths(2)]
        );

        // =====================================================================
        // 4. CORE SUBJECTS PER JENJANG (SD, SMP, SMA)
        // =====================================================================
        $presets = $contentService->getSubjectEditorPresets();

        // Mata Pelajaran SMA
        $subMath = Subject::updateOrCreate(['code' => 'MAT'], [
            'name' => 'Matematika Lanjut & Kalkulus SMA',
            'slug' => 'mat-matematika-lanjut-kalkulus',
            'subject_type' => 'mathematics',
            'education_level' => 'sma',
            'editor_preset' => $presets['mathematics'],
            'description' => 'Mencakup limit fungsi, turunan (diferensial), integral tentu & tak tentu, matriks, trigonometri, dan geometri analitik.',
            'is_active' => true,
        ]);

        $subPhys = Subject::updateOrCreate(['code' => 'FIS'], [
            'name' => 'Fisika Mekanika & Elektromagnetika SMA',
            'slug' => 'fis-fisika-mekanika-elektromagnetika',
            'subject_type' => 'physics',
            'education_level' => 'sma',
            'editor_preset' => $presets['physics'],
            'description' => 'Mencakup kinematika gerak lurus, Hukum Newton, usaha dan energi, momentum, fluida dinamis, gelombang, dan termodinamika.',
            'is_active' => true,
        ]);

        $subChem = Subject::updateOrCreate(['code' => 'KIM'], [
            'name' => 'Kimia Stoikiometri & Reaksi SMA',
            'slug' => 'kim-kimia-stoikiometri-reaksi',
            'subject_type' => 'chemistry',
            'education_level' => 'sma',
            'editor_preset' => $presets['chemistry'],
            'description' => 'Mencakup struktur atom, ikatan kimia, stoikiometri mol, kesetimbangan kimia, asam-basa, termokimia, dan reaksi redoks.',
            'is_active' => true,
        ]);

        $subJava = Subject::updateOrCreate(['code' => 'BJW'], [
            'name' => 'Bahasa & Sastra Jawa SMA (Kawruh Basa)',
            'slug' => 'bjw-bahasa-sastra-jawa',
            'subject_type' => 'javanese',
            'education_level' => 'sma',
            'editor_preset' => $presets['javanese'],
            'description' => 'Mencakup Aksara Jawa Hanacaraka (sandhangan, pasangan, aksara murda, swara, rekan), unggah-ungguh basa, dan serat sastra.',
            'is_active' => true,
        ]);

        // Mata Pelajaran SD
        $subMathSd = Subject::updateOrCreate(['code' => 'MAT-SD'], [
            'name' => 'Matematika Dasar SD',
            'slug' => 'mat-sd-matematika-dasar',
            'subject_type' => 'mathematics',
            'education_level' => 'sd',
            'editor_preset' => $presets['mathematics'],
            'description' => 'Operasi hitung bilangan bulat, pecahan biasa, desimal, dan keliling luas bangun datar.',
            'is_active' => true,
        ]);

        $subJavaSd = Subject::updateOrCreate(['code' => 'BJW-SD'], [
            'name' => 'Bahasa Jawa SD',
            'slug' => 'bjw-sd-bahasa-jawa-dasar',
            'subject_type' => 'javanese',
            'education_level' => 'sd',
            'editor_preset' => $presets['javanese'],
            'description' => 'Aksara Jawa legena dasar, sandhangan swara, serta unggah-ungguh basa ngoko.',
            'is_active' => true,
        ]);

        // Mata Pelajaran SMP
        $subMathSmp = Subject::updateOrCreate(['code' => 'MAT-SMP'], [
            'name' => 'Matematika Aljabar SMP',
            'slug' => 'mat-smp-matematika-aljabar',
            'subject_type' => 'mathematics',
            'education_level' => 'smp',
            'editor_preset' => $presets['mathematics'],
            'description' => 'Aljabar dasar, persamaan linier dua variabel (SPLDV), relasi fungsi, dan teorema Pythagoras.',
            'is_active' => true,
        ]);

        $subPhysSmp = Subject::updateOrCreate(['code' => 'FIS-SMP'], [
            'name' => 'IPA Fisika SMP',
            'slug' => 'fis-smp-ipa-fisika',
            'subject_type' => 'physics',
            'education_level' => 'smp',
            'editor_preset' => $presets['physics'],
            'description' => 'Hukum gerak Newton, gaya, percepatan, usaha, dan tekanan zat.',
            'is_active' => true,
        ]);

        // Teacher Subjects Assignment
        foreach ([
            [$teacherMath, $subMath, $class11Mipa1],
            [$teacherPhysics, $subPhys, $class11Mipa1],
            [$teacherChem, $subChem, $class11Mipa1],
            [$teacherJava, $subJava, $class11Mipa1],
            [$teacherMath, $subMath, $class10Mipa1],
            [$teacherPhysics, $subPhys, $class10Mipa1],
            [$teacherMath, $subMathSd, $classSd],
            [$teacherJava, $subJavaSd, $classSd],
            [$teacherMath, $subMathSmp, $classSmp],
            [$teacherPhysics, $subPhysSmp, $classSmp],
        ] as [$t, $s, $c]) {
            TeacherSubject::updateOrCreate(
                ['subject_id' => $s->id, 'class_id' => $c->id, 'semester_id' => $semesterGanjil->id],
                ['teacher_id' => $t->id]
            );
        }

        // Helper closure to create or update a Lesson with compiled structured blocks and optional YouTube video
        $seedLesson = function (
            Chapter $chapter,
            int $sortOrder,
            string $title,
            string $slug,
            string $objectives,
            int $duration,
            string $subjectType,
            array $blocks,
            User $teacher,
            ?string $ytUrl = null,
            ?string $ytTitle = null,
            ?int $ytDuration = null
        ) use ($contentService, $youTubeService): Lesson {
            $lesson = Lesson::updateOrCreate(
                ['chapter_id' => $chapter->id, 'sort_order' => $sortOrder],
                [
                    'title' => $title,
                    'slug' => $slug,
                    'learning_objectives' => $objectives,
                    'estimated_duration_minutes' => $duration,
                    'status' => 'published',
                ]
            );

            $compiled = $contentService->compile([
                'version' => '1.0',
                'subject_context' => $subjectType,
                'blocks' => $blocks,
            ], $subjectType);

            $lesson->content()->updateOrCreate(['lesson_id' => $lesson->id], [
                'content_json' => $compiled['json'],
                'rendered_html' => $compiled['html'],
                'plain_text' => $compiled['plain_text'],
                'version' => 1,
                'updated_by' => $teacher->id,
            ]);

            if ($ytUrl) {
                $youTubeService->syncLessonVideo($lesson, $ytUrl, $ytTitle ?? $title, $ytDuration ?? 600);
            }

            return $lesson;
        };

        // =====================================================================
        // 5A. KURSUS 1: MATEMATIKA LANJUT — KELAS XI MIPA 1 (2 Bab, 5 Materi)
        // =====================================================================
        $courseMath = Course::updateOrCreate(['slug' => 'matematika-xi-mipa-1'], [
            'subject_id' => $subMath->id,
            'class_id' => $class11Mipa1->id,
            'teacher_id' => $teacherMath->id,
            'semester_id' => $semesterGanjil->id,
            'title' => 'Matematika Lanjut — Kelas XI MIPA 1',
            'description' => 'Pembelajaran mendalam limit fungsi aljabar/trigonometri, turunan fungsi, integral tentu, serta aljabar matriks dan transformasi geometri.',
            'learning_objectives' => [
                'Menentukan nilai limit fungsi aljabar dan trigonometri.',
                'Menerapkan aturan rantai pada turunan fungsi dan menentukan titik stasioner.',
                'Menghitung luas daerah dengan integral tentu serta operasi determinan dan invers matriks.',
            ],
            'status' => 'published',
            'education_level' => 'sma',
        ]);

        $chapMath1 = Chapter::updateOrCreate(['course_id' => $courseMath->id, 'sort_order' => 1], [
            'title' => 'Bab 1: Limit, Turunan & Integral Kalkulus',
            'description' => 'Konsep dasar kalkulus diferensial dan integral beserta aplikasinya.',
            'is_published' => true,
        ]);

        $lessonMath1 = $seedLesson(
            $chapMath1,
            1,
            '1.1 Limit Fungsi, Turunan & Integral Tentu',
            'limit-fungsi-turunan-dan-integral-tentu',
            'Siswa memahami definisi turunan dari limit serta Teorema Dasar Kalkulus.',
            45,
            'mathematics',
            [
                ['id' => 'm1', 'type' => 'heading', 'data' => ['level' => 2, 'text' => 'Definisi Turunan Melalui Limit Fungsi']],
                ['id' => 'm2', 'type' => 'paragraph', 'data' => ['text' => 'Turunan pertama dari fungsi \\(f(x)\\) terhadap \\(x\\) didefinisikan sebagai laju perubahan sesaat ketika pertambahan \\(h\\) mendekati nol:']],
                ['id' => 'm3', 'type' => 'formula', 'data' => [
                    'mode' => 'math',
                    'latex' => "f'(x) = \\lim_{h \\to 0} \\frac{f(x+h) - f(x)}{h}",
                    'caption' => 'Definisi fundamental turunan fungsi dengan notasi limit',
                ]],
                ['id' => 'm4', 'type' => 'heading', 'data' => ['level' => 3, 'text' => 'Integral Tentu & Operasi Matriks']],
                ['id' => 'm5', 'type' => 'paragraph', 'data' => ['text' => 'Berdasarkan Teorema Dasar Kalkulus, hubungan antara antiturunan \\(F(x)\\) dan integral tentu pada interval \\([a, b]\\) serta transformasi matriks \\(2 \\times 2\\) dinyatakan sebagai berikut:']],
                ['id' => 'm6', 'type' => 'formula', 'data' => [
                    'mode' => 'math',
                    'latex' => "\\int_{a}^{b} f(x)\\,dx = \\left[ F(x) \\right]_{a}^{b} = F(b) - F(a), \\qquad A = \\begin{pmatrix} a_{11} & a_{12} \\\\ a_{21} & a_{22} \\end{pmatrix}, \\quad \\det(A) = a_{11}a_{22} - a_{12}a_{21}",
                    'caption' => 'Teorema Dasar Kalkulus dan Determinan Matriks Ordo 2x2',
                ]],
                ['id' => 'm7', 'type' => 'callout', 'data' => [
                    'variant' => 'formula',
                    'title' => 'Identitas Trigonometri & Limit Khusus',
                    'text' => 'Ingat selalu identitas \\(\\sin^2 x + \\cos^2 x = 1\\) serta sifat limit trigonometri \\(\\lim_{x \\to 0} \\frac{\\sin(ax)}{bx} = \\frac{a}{b}\\).',
                ]],
            ],
            $teacherMath,
            'https://www.youtube.com/watch?v=WUvTyaaNkzM',
            'Visualisasi Esensi Kalkulus: Limit, Turunan & Integral',
            1020
        );

        $lessonMath2 = $seedLesson(
            $chapMath1,
            2,
            '1.2 Aturan Rantai, Garis Singgung & Titik Stasioner',
            'aturan-rantai-garis-singgung-titik-stasioner',
            'Siswa mampu menurunkan fungsi komposisi dengan aturan rantai dan menganalisis nilai ekstrem lokal.',
            50,
            'mathematics',
            [
                ['id' => 'm2_1', 'type' => 'heading', 'data' => ['level' => 2, 'text' => 'Aturan Rantai (Chain Rule) pada Fungsi Komposisi']],
                ['id' => 'm2_2', 'type' => 'paragraph', 'data' => ['text' => 'Jika \\(y = f(u)\\) terdiferensialkan terhadap \\(u\\) dan \\(u = g(x)\\) terdiferensialkan terhadap \\(x\\), maka turunan fungsi komposisi \\((f \\circ g)(x)\\) dirumuskan:']],
                ['id' => 'm2_3', 'type' => 'formula', 'data' => [
                    'mode' => 'math',
                    'latex' => "\\frac{dy}{dx} = \\frac{dy}{du} \\cdot \\frac{du}{dx} = f'(g(x)) \\cdot g'(x)",
                    'caption' => 'Aturan Rantai Leibniz untuk turunan fungsi tersusun',
                ]],
                ['id' => 'm2_4', 'type' => 'table', 'data' => [
                    'headers' => ['Syarat Turunan', 'Jenis Titik Stasioner', 'Keterangan Kurva'],
                    'rows' => [
                        ['\\(f\'(c) = 0\\) dan \\(f\'\'(c) < 0\\)', 'Nilai Balik Maksimum Lokal', 'Kurva cekung ke bawah'],
                        ['\\(f\'(c) = 0\\) dan \\(f\'\'(c) > 0\\)', 'Nilai Balik Minimum Lokal', 'Kurva cekung ke atas'],
                        ['\\(f\'(c) = 0\\) dan \\(f\'\'(c) = 0\\)', 'Titik Belok Horizontal', 'Perubahan kecekungan kurva'],
                    ],
                ]],
            ],
            $teacherMath,
            'https://www.youtube.com/watch?v=H-ybCx8gt-8',
            'Visualisasi Aturan Rantai & Titik Stasioner Kalkulus',
            880
        );

        $lessonMath3 = $seedLesson(
            $chapMath1,
            3,
            '1.3 Aplikasi Integral Tentu: Luas Daerah & Volume Benda Putar',
            'aplikasi-integral-luas-daerah-volume-benda-putar',
            'Siswa mampu menghitung luas daerah di antara dua kurva dan volume benda putar mengelilingi sumbu-X.',
            45,
            'mathematics',
            [
                ['id' => 'm3_1', 'type' => 'heading', 'data' => ['level' => 2, 'text' => 'Luas Daerah di Antara Dua Kurva & Volume Benda Putar']],
                ['id' => 'm3_2', 'type' => 'paragraph', 'data' => ['text' => 'Untuk dua kurva kontinu \\(y_1 = f(x)\\) dan \\(y_2 = g(x)\\) dengan \\(f(x) \\ge g(x)\\) pada interval \\([a,b]\\), luas daerah \\(L\\) dan volume benda putar \\(V\\) terhadap sumbu-X adalah:']],
                ['id' => 'm3_3', 'type' => 'formula', 'data' => [
                    'mode' => 'math',
                    'latex' => "L = \\int_{a}^{b} \\left( f(x) - g(x) \\right)\\,dx, \\qquad V = \\pi \\int_{a}^{b} \\left( [f(x)]^2 - [g(x)]^2 \\right)\\,dx",
                    'caption' => 'Rumus luas daerah antara dua kurva dan metode cincin silinder benda putar',
                ]],
            ],
            $teacherMath
        );

        $chapMath2 = Chapter::updateOrCreate(['course_id' => $courseMath->id, 'sort_order' => 2], [
            'title' => 'Bab 2: Aljabar Matriks, Determinan & Transformasi Geometri',
            'description' => 'Operasi matriks, determinan, invers, serta matriks transformasi bidang datar.',
            'is_published' => true,
        ]);

        $lessonMath4 = $seedLesson(
            $chapMath2,
            1,
            '2.1 Operasi Matriks, Determinan & Invers Ordo 2x2 dan 3x3',
            'operasi-matriks-determinan-dan-invers',
            'Siswa dapat menghitung determinan, adjoin, dan matriks invers untuk menyelesaikan sistem persamaan linear.',
            45,
            'mathematics',
            [
                ['id' => 'm4_1', 'type' => 'heading', 'data' => ['level' => 2, 'text' => 'Invers Matriks Nonsingular & Penyelesaian SPL']],
                ['id' => 'm4_2', 'type' => 'paragraph', 'data' => ['text' => 'Jika matriks persegi \\(A\\) memiliki determinan \\(\\det(A) \\neq 0\\), maka invers matriks \\(A^{-1}\\) dapat digunakan untuk mencari solusi sistem persamaan linear \\(AX = B\\):']],
                ['id' => 'm4_3', 'type' => 'formula', 'data' => [
                    'mode' => 'math',
                    'latex' => "A^{-1} = \\frac{1}{\\det(A)} \\text{adj}(A) = \\frac{1}{ad - bc} \\begin{pmatrix} d & -b \\\\ -c & a \\end{pmatrix}, \\qquad X = A^{-1} B",
                    'caption' => 'Rumus invers matriks ordo 2x2 dan persamaan matriks SPL',
                ]],
            ],
            $teacherMath,
            'https://www.youtube.com/watch?v=kYB8IZa5AuE',
            'Transformasi Linear & Determinan Matriks Secara Geometris',
            650
        );

        // =====================================================================
        // 5B. KURSUS 2: FISIKA MEKANIKA & ENERGI — KELAS XI MIPA 1 (2 Bab, 4 Materi)
        // =====================================================================
        $coursePhys = Course::updateOrCreate(['slug' => 'fisika-xi-mipa-1'], [
            'subject_id' => $subPhys->id,
            'class_id' => $class11Mipa1->id,
            'teacher_id' => $teacherPhysics->id,
            'semester_id' => $semesterGanjil->id,
            'title' => 'Fisika Mekanika & Energi — Kelas XI MIPA 1',
            'description' => 'Mengkaji Hukum Newton, Usaha-Energi, Momentum Impuls, Dinamika Fluida, dan Termodinamika dengan satuan SI.',
            'learning_objectives' => [
                'Menganalisis resultan vektor gaya pada Hukum II Newton.',
                'Menghitung perubahan energi kinetik dan energi potensial mekanik.',
                'Menerapkan hukum kekekalan momentum dan persamaan Bernoulli pada fluida dinamis.',
            ],
            'status' => 'published',
            'education_level' => 'sma',
        ]);

        $chapPhys1 = Chapter::updateOrCreate(['course_id' => $coursePhys->id, 'sort_order' => 1], [
            'title' => 'Bab 1: Dinamika Gerak Lurus, Hukum Newton & Usaha-Energi',
            'description' => 'Hubungan gaya, massa, percepatan vektor, dan kekekalan energi mekanik.',
            'is_published' => true,
        ]);

        $lessonPhys1 = $seedLesson(
            $chapPhys1,
            1,
            '1.1 Hukum II Newton, Vektor Gaya & Teorema Usaha-Energi',
            'hukum-ii-newton-vektor-gaya-usaha-energi',
            'Siswa dapat membaca simbol vektor, satuan SI, dan menghitung percepatan serta usaha.',
            45,
            'physics',
            [
                ['id' => 'p1', 'type' => 'heading', 'data' => ['level' => 2, 'text' => 'Hukum II Newton & Persamaan Kinematika GLBB']],
                ['id' => 'p2', 'type' => 'paragraph', 'data' => ['text' => 'Percepatan sebuah benda \\(\\vec{a}\\) berbanding lurus dengan resultan gaya \\(\\sum \\vec{F}\\) yang bekerja padanya dan berbanding terbalik dengan massa kelembamannya \\(m\\) dalam satuan SI \\(\\text{kg}\\cdot\\text{m/s}^2\\) atau Newton (\\(\\text{N}\\)):']],
                ['id' => 'p3', 'type' => 'formula', 'data' => [
                    'mode' => 'math',
                    'latex' => "\\sum \\vec{F} = m \\cdot \\vec{a} \\quad (\\text{Satuan SI: } 1\\text{ N} = 1\\text{ kg}\\cdot\\text{m/s}^2), \\qquad s = v_0 t + \\frac{1}{2} a t^2",
                    'caption' => 'Persamaan vektor Hukum II Newton dan perpindahan GLBB',
                ]],
                ['id' => 'p4', 'type' => 'heading', 'data' => ['level' => 3, 'text' => 'Teorema Usaha dan Energi Kinetik']],
                ['id' => 'p5', 'type' => 'formula', 'data' => [
                    'mode' => 'math',
                    'latex' => "W = \\vec{F} \\cdot \\Delta \\vec{x} = F \\Delta x \\cos\\theta = \\Delta E_k = \\frac{1}{2} m v_t^2 - \\frac{1}{2} m v_0^2 \\quad (\\text{Joule})",
                    'caption' => 'Hubungan usaha oleh gaya konstan terhadap perubahan energi kinetik',
                ]],
                ['id' => 'p6', 'type' => 'table', 'data' => [
                    'headers' => ['Besaran Fisika', 'Simbol Vektor/Skalar', 'Satuan SI', 'Dimensi'],
                    'rows' => [
                        ['Gaya (Force)', '\\(\\vec{F}\\)', '\\(\\text{N} \\; (\\text{kg}\\cdot\\text{m/s}^2)\\)', '\\([M][L][T]^{-2}\\)'],
                        ['Usaha / Energi', '\\(W, \\; E_k, \\; E_p\\)', '\\(\\text{J} \\; (\\text{kg}\\cdot\\text{m}^2/\\text{s}^2)\\)', '\\([M][L]^2[T]^{-2}\\)'],
                        ['Momentum Linear', '\\(\\vec{p} = m\\vec{v}\\)', '\\(\\text{kg}\\cdot\\text{m/s}\\)', '\\([M][L][T]^{-1}\\)'],
                    ],
                ]],
            ],
            $teacherPhysics,
            'https://www.youtube.com/watch?v=kKKM8Y-u7ds',
            'Eksperimen Hukum Newton & Dinamika Gerak',
            640
        );

        $lessonPhys2 = $seedLesson(
            $chapPhys1,
            2,
            '1.2 Hukum Kekekalan Energi Mekanik & Daya Mekanis',
            'hukum-kekekalan-energi-mekanik-dan-daya',
            'Siswa mampu menerapkan hukum kekekalan energi mekanik pada medan gravitasi konservatif.',
            45,
            'physics',
            [
                ['id' => 'p2_1', 'type' => 'heading', 'data' => ['level' => 2, 'text' => 'Kekekalan Energi Mekanik pada Medan Konservatif']],
                ['id' => 'p2_2', 'type' => 'paragraph', 'data' => ['text' => 'Jika tidak ada gaya gesek (non-konservatif) yang bekerja, jumlah energi potensial gravitasi \\(E_p = mgh\\) dan energi kinetik \\(E_k = \\frac{1}{2}mv^2\\) bernilai konstan di setiap titik lintasan:']],
                ['id' => 'p2_3', 'type' => 'formula', 'data' => [
                    'mode' => 'math',
                    'latex' => "E_{m1} = E_{m2} \\iff m g h_1 + \\frac{1}{2} m v_1^2 = m g h_2 + \\frac{1}{2} m v_2^2, \\qquad P = \\frac{W}{t} = \\vec{F} \\cdot \\vec{v} \\; (\\text{Watt})",
                    'caption' => 'Persamaan Kekekalan Energi Mekanik dan Daya Instan',
                ]],
            ],
            $teacherPhysics
        );

        $chapPhys2 = Chapter::updateOrCreate(['course_id' => $coursePhys->id, 'sort_order' => 2], [
            'title' => 'Bab 2: Momentum, Impuls, Fluida Dinamis & Termodinamika',
            'description' => 'Tumbukan linear, debit aliran fluida kontinuitas-Bernoulli, dan Hukum I Termodinamika.',
            'is_published' => true,
        ]);

        $lessonPhys3 = $seedLesson(
            $chapPhys2,
            1,
            '2.1 Impuls, Momentum Linear & Tumbukan',
            'impuls-momentum-linear-dan-tumbukan',
            'Siswa dapat menghitung kecepatan benda pasca-tumbukan lenting sempurna dan tidak lenting.',
            45,
            'physics',
            [
                ['id' => 'p3_1', 'type' => 'heading', 'data' => ['level' => 2, 'text' => 'Teorema Impuls-Momentum & Kekekalan Momentum']],
                ['id' => 'p3_2', 'type' => 'paragraph', 'data' => ['text' => 'Impuls \\(\\vec{I}\\) yang diberikan oleh gaya rata-rata \\(\\vec{F}\\) selama selang waktu \\(\\Delta t\\) sama dengan perubahan momentum linear \\(\\Delta \\vec{p}\\):']],
                ['id' => 'p3_3', 'type' => 'formula', 'data' => [
                    'mode' => 'math',
                    'latex' => "\\vec{I} = \\int_{t_1}^{t_2} \\vec{F}\\,dt = m\\vec{v}_2 - m\\vec{v}_1, \\qquad m_1 \\vec{v}_1 + m_2 \\vec{v}_2 = m_1 \\vec{v}_1' + m_2 \\vec{v}_2'",
                    'caption' => 'Teorema Impuls-Momentum dan Hukum Kekekalan Momentum Linear',
                ]],
            ],
            $teacherPhysics
        );

        $lessonPhys4 = $seedLesson(
            $chapPhys2,
            2,
            '2.2 Persamaan Kontinuitas, Asas Bernoulli & Hukum I Termodinamika',
            'kontinuitas-asas-bernoulli-termodinamika',
            'Siswa memahami konservasi energi fluida mengalir (Bernoulli) serta kalor dan usaha gas ideal.',
            50,
            'physics',
            [
                ['id' => 'p4_1', 'type' => 'heading', 'data' => ['level' => 2, 'text' => 'Persamaan Bernoulli pada Fluida Ideal & Hukum I Termodinamika']],
                ['id' => 'p4_2', 'type' => 'formula', 'data' => [
                    'mode' => 'math',
                    'latex' => "P_1 + \\frac{1}{2}\\rho v_1^2 + \\rho g h_1 = P_2 + \\frac{1}{2}\\rho v_2^2 + \\rho g h_2, \\qquad Q = \\Delta U + W = \\Delta U + P\\,\\Delta V",
                    'caption' => 'Persamaan Bernoulli (Pa) dan Hukum I Termodinamika (Joule)',
                ]],
            ],
            $teacherPhysics
        );

        // =====================================================================
        // 5C. KURSUS 3: KIMIA STOIKIOMETRI & REAKSI — KELAS XI MIPA 1 (2 Bab, 4 Materi)
        // =====================================================================
        $courseChem = Course::updateOrCreate(['slug' => 'kimia-xi-mipa-1'], [
            'subject_id' => $subChem->id,
            'class_id' => $class11Mipa1->id,
            'teacher_id' => $teacherChem->id,
            'semester_id' => $semesterGanjil->id,
            'title' => 'Kimia Stoikiometri, Asam-Basa & Redoks — Kelas XI MIPA 1',
            'description' => 'Mempelajari penyetaraan reaksi kimia, perhitungan mol stoikiometri, kesetimbangan kimia, larutan asam-basa, dan reaksi redoks.',
            'learning_objectives' => [
                'Menyetarakan persamaan reaksi redoks dan stoikiometri larutan.',
                'Menghitung perubahan entalpi dan tetapan kesetimbangan kimia.',
                'Menganalisis pH larutan asam kuat, basa kuat, dan sistem penyangga.',
            ],
            'status' => 'published',
            'education_level' => 'sma',
        ]);

        $chapChem1 = Chapter::updateOrCreate(['course_id' => $courseChem->id, 'sort_order' => 1], [
            'title' => 'Bab 1: Stoikiometri, Kesetimbangan Kimia & Reaksi Redoks',
            'description' => 'Penulisan rumus senyawa, muatan ion, dan persamaan reaksi setara.',
            'is_published' => true,
        ]);

        $lessonChem1 = $seedLesson(
            $chapChem1,
            1,
            '1.1 Persamaan Reaksi Setara, Asam Sulfat & Kesetimbangan Amonia',
            'persamaan-reaksi-setara-asam-sulfat-kesetimbangan',
            'Siswa dapat menuliskan rumus H₂O, CO₂, H₂SO₄, Na⁺, serta menyetarakan reaksi redoks dan kesetimbangan.',
            40,
            'chemistry',
            [
                ['id' => 'c1', 'type' => 'heading', 'data' => ['level' => 2, 'text' => 'Rumus Senyawa, Ion & Stoikiometri Larutan']],
                ['id' => 'c2', 'type' => 'paragraph', 'data' => ['text' => 'Dalam stoikiometri larutan, molekul air \\(\\ce{H2O}\\), gas karbon dioksida \\(\\ce{CO2}\\), asam sulfat pekat \\(\\ce{H2SO4}\\), serta kation natrium \\(\\ce{Na+}\\) dan anion sulfat \\(\\ce{SO4^2-}\\) berinteraksi mengikuti hukum kekekalan massa Lavoisier.']],
                ['id' => 'c3', 'type' => 'chemistry', 'data' => [
                    'mode' => 'chemistry',
                    'latex' => "\\ce{H2SO4(aq) + 2NaOH(aq) -> Na2SO4(aq) + 2H2O(l)}",
                    'caption' => 'Reaksi penetralan asam sulfat oleh natrium hidroksida menghasilkan garam natrium sulfat dan air',
                ]],
                ['id' => 'c4', 'type' => 'heading', 'data' => ['level' => 3, 'text' => 'Kesetimbangan Reversibel Haber-Bosch & Reaksi Redoks Permanganometri']],
                ['id' => 'c5', 'type' => 'chemistry', 'data' => [
                    'mode' => 'chemistry',
                    'latex' => "\\ce{N2(g) + 3H2(g) <=> 2NH3(g)} \\quad \\Delta H^\\circ = -92,4\\text{ kJ/mol}",
                    'caption' => 'Kesetimbangan eksoterm sintesis gas amonia',
                ]],
                ['id' => 'c6', 'type' => 'chemistry', 'data' => [
                    'mode' => 'chemistry',
                    'latex' => "\\ce{MnO4-(aq) + 8H+(aq) + 5Fe^2+(aq) -> Mn^2+(aq) + 5Fe^3+(aq) + 4H2O(l)}",
                    'caption' => 'Persamaan ion bersih reaksi redoks ion permanganat dengan ion besi(II) dalam suasana asam',
                ]],
            ],
            $teacherChem,
            'https://www.youtube.com/watch?v=xAu7993_c0I',
            'Konsep Mol, Stoikiometri & Penyetaraan Reaksi Kimia',
            780
        );

        $lessonChem2 = $seedLesson(
            $chapChem1,
            2,
            '1.2 Perhitungan Mol, Pereaksi Pembatas & Kadar Larutan',
            'perhitungan-mol-pereaksi-pembatas-kadar-larutan',
            'Siswa mampu menentukan pereaksi pembatas, massa zat sisa, serta molaritas larutan.',
            45,
            'chemistry',
            [
                ['id' => 'c2_1', 'type' => 'heading', 'data' => ['level' => 2, 'text' => 'Hubungan Mol, Massa Molar, Molaritas & Volume Gas STP']],
                ['id' => 'c2_2', 'type' => 'formula', 'data' => [
                    'mode' => 'math',
                    'latex' => "n = \\frac{m}{M_r} = M \\cdot V_{\\text{L}} = \\frac{V_{\\text{STP}}}{22,4\\text{ L/mol}}",
                    'caption' => 'Konversi kuantitas mol dalam stoikiometri gas dan larutan',
                ]],
                ['id' => 'c2_3', 'type' => 'chemistry', 'data' => [
                    'mode' => 'chemistry',
                    'latex' => "\\ce{CH4(g) + 2O2(g) -> CO2(g) + 2H2O(g)}",
                    'caption' => 'Reaksi pembakaran sempurna gas metana menghasilkan karbon dioksida dan uap air',
                ]],
            ],
            $teacherChem
        );

        $chapChem2 = Chapter::updateOrCreate(['course_id' => $courseChem->id, 'sort_order' => 2], [
            'title' => 'Bab 2: Larutan Asam-Basa, Titrasi & Termokimia',
            'description' => 'Perhitungan pH larutan asam-basa, kurva titrasi, dan entalpi reaksi.',
            'is_published' => true,
        ]);

        $lessonChem3 = $seedLesson(
            $chapChem2,
            1,
            '2.1 Teori Asam-Basa & Perhitungan Derajat Keasaman (pH)',
            'teori-asam-basa-dan-perhitungan-ph',
            'Siswa dapat menghitung konsentrasi ion H⁺ dan nilai pH larutan asam kuat maupun asam lemah.',
            45,
            'chemistry',
            [
                ['id' => 'c3_1', 'type' => 'heading', 'data' => ['level' => 2, 'text' => 'Ionisasi Asam-Basa & Skala Logaritmik pH']],
                ['id' => 'c3_2', 'type' => 'chemistry', 'data' => [
                    'mode' => 'chemistry',
                    'latex' => "\\ce{CH3COOH(aq) + H2O(l) <=> CH3COO-(aq) + H3O+(aq)}",
                    'caption' => 'Kesetimbangan ionisasi asam asetat (asam lemah) dalam pelarut air',
                ]],
                ['id' => 'c3_3', 'type' => 'formula', 'data' => [
                    'mode' => 'math',
                    'latex' => "\\text{pH} = -\\log[\\ce{H+}], \\qquad [\\ce{H+}]_{\\text{lemah}} = \\sqrt{K_a \\cdot M_a}, \\qquad \\text{pH} + \\text{pOH} = 14",
                    'caption' => 'Rumus perhitungan derajat keasaman (pH) pada suhu 25°C',
                ]],
            ],
            $teacherChem
        );

        $lessonChem4 = $seedLesson(
            $chapChem2,
            2,
            '2.2 Termokimia: Perubahan Entalpi Standar & Hukum Hess',
            'termokimia-perubahan-entalpi-dan-hukum-hess',
            'Siswa mampu menghitung perubahan entalpi reaksi dari data entalpi pembentukan standar dan energi ikatan.',
            45,
            'chemistry',
            [
                ['id' => 'c4_1', 'type' => 'heading', 'data' => ['level' => 2, 'text' => 'Hukum Hess & Entalpi Pembentukan Standar']],
                ['id' => 'c4_2', 'type' => 'formula', 'data' => [
                    'mode' => 'math',
                    'latex' => "\\Delta H^\\circ_{\\text{reaksi}} = \\sum \\nu_{\\text{produk}}\\,\\Delta H^\\circ_f(\\text{produk}) - \\sum \\nu_{\\text{reaktan}}\\,\\Delta H^\\circ_f(\\text{reaktan})",
                    'caption' => 'Perhitungan perubahan entalpi reaksi berdasarkan Hukum Hess',
                ]],
            ],
            $teacherChem
        );

        // =====================================================================
        // 5D. KURSUS 4: BAHASA & AKSARA JAWA — KELAS XI MIPA 1 (2 Bab, 4 Materi)
        // =====================================================================
        $courseJava = Course::updateOrCreate(['slug' => 'bahasa-jawa-xi-mipa-1'], [
            'subject_id' => $subJava->id,
            'class_id' => $class11Mipa1->id,
            'teacher_id' => $teacherJava->id,
            'semester_id' => $semesterGanjil->id,
            'title' => 'Bahasa & Aksara Jawa — Kelas XI MIPA 1',
            'description' => 'Pembelajaran terpadu Aksara Jawa (Hanacaraka, Sandhangan, Pasangan, Aksara Murda), Unggah-Ungguh Basa, Paribasan, dan Tembang Macapat.',
            'learning_objectives' => [
                'Membaca dan menulis Aksara Jawa lengkap dengan sandhangan, pasangan, dan aksara murda.',
                'Menerapkan unggah-ungguh basa (Ngoko, Krama Madya, Krama Inggil) secara tepat.',
                'Menganalisis makna paribasan, bebasan, saloka, dan paugeran tembang macapat.',
            ],
            'status' => 'published',
            'education_level' => 'sma',
        ]);

        $chapJava1 = Chapter::updateOrCreate(['course_id' => $courseJava->id, 'sort_order' => 1], [
            'title' => 'Bab 1: Tata Tulis Aksara Jawa, Sandhangan, Pasangan & Unggah-Ungguh Basa',
            'description' => 'Kaidah penulisan Unicode Hanacaraka serta penerapan tingkatan bahasa Jawa.',
            'is_published' => true,
        ]);

        $lessonJava1 = $seedLesson(
            $chapJava1,
            1,
            '1.1 Aksara Legena, Sandhangan, Pasangan & Unggah-Ungguh Basa',
            'aksara-legena-sandhangan-pasangan-unggah-ungguh',
            'Siswa mampu membaca dan mengalihaksarakan kalimat beraksara Jawa serta membedakan Ngoko dan Krama Inggil.',
            45,
            'javanese',
            [
                ['id' => 'j1', 'type' => 'heading', 'data' => ['level' => 2, 'text' => 'Aksara Jawa Carakan (Hanacaraka) & Filosofi Luhur']],
                ['id' => 'j2', 'type' => 'paragraph', 'data' => ['text' => 'Aksara Jawa Carakan berjumlah 20 huruf dasar (<i>aksara nglegena</i>) yang dirangkai dengan <i>sandhangan swara</i> (wulu ꦶ, suku ꦸ, taling ꦺ, pepet ꦼ, taling tarung ꦺꦴ) dan <i>pasangan</i> untuk mematikan konsonan di tengah kata.']],
                ['id' => 'j3', 'type' => 'javanese_text', 'data' => [
                    'script' => '꧋ꦲꦤꦕꦫꦏ꧈ ꦣꦠꦱꦮꦭ꧈ ꦥꦝꦗꦪꦚ꧈ ꦩꦒꦧꦛꦔ꧉',
                    'latin' => 'Hana caraka, data sawala, padha jayanya, maga bathanga.',
                    'speech_level' => 'krama_inggil',
                    'meaning' => 'Ada utusan, saling berselisih, sama-sama kuat/digdaya, akhirnya sama-sama gugur.',
                ]],
                ['id' => 'j4', 'type' => 'javanese_text', 'data' => [
                    'script' => '꧋ꦲꦗꦢꦸꦩꦺꦃ꧈ ꦲꦗꦒꦸꦩꦸꦤꦤ꧀꧈ ꦲꦗꦏꦒꦺꦠꦤ꧀꧈ ꦧꦼꦕꦶꦏ꧀ꦏꦼꦠꦶꦠꦶꦏ꧀ꦲꦭꦏꦼꦠꦫ꧉',
                    'latin' => 'Aja dumèh, aja gumunan, aja kagètan. Becik ketitik ala ketara.',
                    'speech_level' => 'ngoko',
                    'meaning' => 'Jangan sombong karena kedudukan; perbuatan baik akan tampak dan perbuatan buruk akan terungkap.',
                ]],
                ['id' => 'j5', 'type' => 'table', 'data' => [
                    'headers' => ['Basa Ngoko Lugu', 'Basa Krama Madya', 'Basa Krama Inggil', 'Aksara Jawa (Krama Inggil)'],
                    'rows' => [
                        ['Aku mangan sega', 'Kula nedha sekul', 'Dalem dhahar sekul', '꧋ꦢꦄꦼꦩ꧀ꦝꦲꦂꦱꦼꦏꦸꦭ꧀꧉'],
                        ['Kowe lunga menyang sekolah', 'Sampeyan kesah dhateng sekolah', 'Panjenengan tindak dhateng pawiyatan', '꧋ꦥꦚ꧀ꦗꦼꦤꦼꦔꦤ꧀ꦠꦶꦤ꧀ꦢꦏ꧀ꦝꦠꦼꦁꦥꦮꦶꦪꦠꦤ꧀꧉'],
                        ['Bapak turu ing kamar', 'Bapak tilem wonten kamar', 'Rama sare wonten pasareyan', '꧋ꦫꦩꦱꦫꦺꦮꦺꦴꦤ꧀ꦠꦼꦤ꧀ꦥꦱꦫꦺꦪꦤ꧀꧉'],
                    ],
                ]],
            ],
            $teacherJava,
            'https://www.youtube.com/watch?v=9bZkp7q19f0',
            'Panduan Menulis Aksara Jawa, Sandhangan & Pasangan',
            720
        );

        $lessonJava2 = $seedLesson(
            $chapJava1,
            2,
            '1.2 Aksara Murda, Aksara Swara, Aksara Rekan & Angka Jawa',
            'aksara-murda-swara-rekan-angka-jawa',
            'Siswa dapat menuliskan nama gelar, nama geografis dengan Aksara Murda, serta penulisan Angka Jawa yang diapit pada pangkat.',
            45,
            'javanese',
            [
                ['id' => 'j2_1', 'type' => 'heading', 'data' => ['level' => 2, 'text' => 'Paugeran Panulisan Aksara Murda & Angka Jawa']],
                ['id' => 'j2_2', 'type' => 'paragraph', 'data' => ['text' => 'Aksara Murda (ꦑ, ꦓ, ꦡ, ꦯ, ꦦ, ꦟ, ꦨ) dipigunakake kanggo nulis asma luhur, gelar, utawa jeneng papan panggonan. Dene Angka Jawa (꧑ ꧒ ꧓ ꧔ ꧕ ꧖ ꧗ ꧘ ꧙ ꧐) wajib diapit tandha pada pangkat (꧇ ... ꧇).']],
                ['id' => 'j2_3', 'type' => 'javanese_text', 'data' => [
                    'script' => '꧋ꦑꦫꦠꦺꦴꦤ꧀ꦔꦪꦺꦴꦒꦾꦏꦂꦡꦲꦢꦶꦤꦶꦔꦿꦠ꧀ꦠꦲꦸꦤ꧀꧇꧒꧐꧒꧖꧇꧉',
                    'latin' => 'Karaton Ngayogyakarta Hadiningrat taun 2026.',
                    'speech_level' => 'krama_inggil',
                    'meaning' => 'Contoh penulisan Aksara Murda pada kata Karaton & Ngayogyakarta serta Angka Jawa 2026.',
                ]],
            ],
            $teacherJava
        );

        $chapJava2 = Chapter::updateOrCreate(['course_id' => $courseJava->id, 'sort_order' => 2], [
            'title' => 'Bab 2: Kawruh Basa: Paribasan, Bebasan, Saloka & Tembang Macapat',
            'description' => 'Ungkapan tradisional Jawa serta paugeran guru gatra, guru wilangan, dan guru lagu tembang macapat.',
            'is_published' => true,
        ]);

        $lessonJava3 = $seedLesson(
            $chapJava2,
            1,
            '2.1 Paribasan, Bebasan & Saloka ing Kabudayan Jawi',
            'paribasan-bebasan-lan-saloka-jawi',
            'Siswa mampu membedakan paribasan, bebasan, dan saloka beserta filosofi budi pekerti di dalamnya.',
            45,
            'javanese',
            [
                ['id' => 'j3_1', 'type' => 'heading', 'data' => ['level' => 2, 'text' => 'Bedane Paribasan, Bebasan, lan Saloka']],
                ['id' => 'j3_2', 'type' => 'javanese_text', 'data' => [
                    'script' => '꧋ꦗꦼꦂꦧꦱꦸꦏꦶꦩꦮꦧꦺꦪ꧉ ꧋ꦱꦼꦥꦶꦲꦶꦁꦥꦩꦿꦶꦃꦫꦩꦺꦲꦶꦁꦒꦮꦺ꧉',
                    'latin' => 'Jer basuki mawa beya. Sepi ing pamrih ramé ing gawé.',
                    'speech_level' => 'krama_madya',
                    'meaning' => 'Setiap keberhasilan menuntut pengorbanan; bekerja giat dengan tulus tanpa mengharap pamrih pribadi.',
                ]],
            ],
            $teacherJava
        );

        $lessonJava4 = $seedLesson(
            $chapJava2,
            2,
            '2.2 Paugeran Tembang Macapat (Gambuh, Pangkur & Dhandhanggula)',
            'paugeran-tembang-macapat-jawa',
            'Siswa memahami struktur guru gatra, guru wilangan, dan guru lagu pada tembang Macapat.',
            45,
            'javanese',
            [
                ['id' => 'j4_1', 'type' => 'heading', 'data' => ['level' => 2, 'text' => 'Paugeran Guru Gatra, Guru Wilangan, lan Guru Lagu']],
                ['id' => 'j4_2', 'type' => 'table', 'data' => [
                    'headers' => ['Jeneng Tembang', 'Guru Gatra', 'Guru Wilangan & Guru Lagu', 'Watak Tembang'],
                    'rows' => [
                        ['Pocung', '4 gatra', '12u, 6a, 8i, 12a', 'Sembrana parikena, cangkriman'],
                        ['Gambuh', '5 gatra', '7u, 10u, 12i, 8u, 8o', 'Grapyak, pitutur luhur'],
                        ['Pangkur', '7 gatra', '8a, 11i, 8u, 7a, 12u, 8a, 8i', 'Sereng, gagah, pitutur'],
                    ],
                ]],
            ],
            $teacherJava
        );

        // =====================================================================
        // 5E. KURSUS SD: MATEMATIKA DASAR — KELAS 5 SD PRESTASI
        // =====================================================================
        $courseSd = Course::updateOrCreate(['slug' => 'matematika-sd-kelas-5'], [
            'subject_id' => $subMathSd->id,
            'class_id' => $classSd->id,
            'teacher_id' => $teacherMath->id,
            'semester_id' => $semesterGanjil->id,
            'title' => 'Matematika Dasar & Pecahan — Kelas 5 SD Prestasi',
            'description' => 'Pembelajaran konsep dasar pecahan, penjumlahan penyebut beda, desimal, dan keliling luas persegi panjang.',
            'learning_objectives' => [
                'Menjumlahkan dan mengurangkan dua pecahan berpenyebut berbeda.',
                'Mengubah pecahan biasa menjadi pecahan desimal dan persen.',
                'Menghitung keliling serta luas bangun persegi dan persegi panjang.',
            ],
            'status' => 'published',
            'education_level' => 'sd',
        ]);

        $chapSd1 = Chapter::updateOrCreate(['course_id' => $courseSd->id, 'sort_order' => 1], [
            'title' => 'Bab 1: Pecahan Biasa & Desimal',
            'description' => 'Operasi hitung pecahan dasar untuk siswa SD.',
            'is_published' => true,
        ]);

        $lessonSd1 = $seedLesson(
            $chapSd1,
            1,
            '1.1 Penjumlahan & Pengurangan Pecahan Biasa',
            'penjumlahan-dan-pengurangan-pecahan-biasa',
            'Siswa mampu menyamakan penyebut dan menyelesaikan penjumlahan pecahan biasa.',
            35,
            'mathematics',
            [
                ['id' => 'sd1_1', 'type' => 'heading', 'data' => ['level' => 2, 'text' => 'Konsep Pecahan dengan Gambar & Formula']],
                ['id' => 'sd1_2', 'type' => 'paragraph', 'data' => ['text' => 'Pecahan adalah bagian dari satu kesatuan utuh. Jika sebuah lingkaran dibagi menjadi 4 bagian sama besar, satu potong bernilai satu per empat.']],
                ['id' => 'sd1_3', 'type' => 'formula', 'data' => [
                    'mode' => 'math',
                    'latex' => "\\frac{1}{4} + \\frac{2}{4} = \\frac{1 + 2}{4} = \\frac{3}{4}",
                    'caption' => 'Penjumlahan pecahan dengan penyebut yang sama',
                ]],
                ['id' => 'sd1_4', 'type' => 'callout', 'data' => [
                    'variant' => 'info',
                    'title' => 'Tips Menyamakan Penyebut',
                    'text' => 'Gunakan KPK (Kelipatan Persekutuan Terkecil) untuk pecahan dengan penyebut berbeda, misalnya \\(\\frac{1}{2} + \\frac{1}{3} = \\frac{3}{6} + \\frac{2}{6} = \\frac{5}{6}\\).',
                ]],
            ],
            $teacherMath,
            'https://www.youtube.com/watch?v=k3aXv3hT1e4',
            'Video Animasi Belajar Pecahan Dasar SD',
            420
        );

        $lessonSd2 = $seedLesson(
            $chapSd1,
            2,
            '1.2 Mengubah Pecahan ke Desimal & Persen',
            'mengubah-pecahan-ke-desimal-dan-persen',
            'Siswa dapat mengubah bentuk pecahan ke persepuluhan, perseratusan, dan bentuk persen.',
            35,
            'mathematics',
            [
                ['id' => 'sd2_1', 'type' => 'heading', 'data' => ['level' => 2, 'text' => 'Pecahan Desimal dan Persen (%)']],
                ['id' => 'sd2_2', 'type' => 'paragraph', 'data' => ['text' => 'Persen artinya per seratus. Mengubah pecahan menjadi persen dilakukan dengan mengalikan pecahan tersebut dengan 100%.']],
                ['id' => 'sd2_3', 'type' => 'formula', 'data' => [
                    'mode' => 'math',
                    'latex' => "\\frac{1}{2} = 0{,}5 = 50\\%, \\qquad \\frac{3}{4} = 0{,}75 = 75\\%",
                    'caption' => 'Contoh kesetaraan nilai pecahan, desimal, dan persen',
                ]],
            ],
            $teacherMath
        );

        // =====================================================================
        // 5F. KURSUS SMP: MATEMATIKA ALJABAR — KELAS VIII SMP UNGGULAN
        // =====================================================================
        $courseSmp = Course::updateOrCreate(['slug' => 'matematika-smp-kelas-8'], [
            'subject_id' => $subMathSmp->id,
            'class_id' => $classSmp->id,
            'teacher_id' => $teacherMath->id,
            'semester_id' => $semesterGanjil->id,
            'title' => 'Matematika Aljabar & SPLDV — Kelas VIII SMP Unggulan',
            'description' => 'Materi sistem persamaan linier dua variabel (SPLDV), aljabar substitusi-eliminasi, dan geometri Pythagoras tingkat SMP.',
            'learning_objectives' => [
                'Menentukan selesaian sistem persamaan linier dua variabel (SPLDV).',
                'Memodelkan permasalahan kontekstual ke dalam bentuk aljabar matematika.',
                'Membuktikan dan menerapkan teorema Pythagoras pada segitiga siku-siku.',
            ],
            'status' => 'published',
            'education_level' => 'smp',
        ]);

        $chapSmp1 = Chapter::updateOrCreate(['course_id' => $courseSmp->id, 'sort_order' => 1], [
            'title' => 'Bab 1: Sistem Persamaan Linier Dua Variabel (SPLDV)',
            'description' => 'Eksplorasi aljabar dengan variabel x dan y.',
            'is_published' => true,
        ]);

        $lessonSmp1 = $seedLesson(
            $chapSmp1,
            1,
            '1.1 Metode Eliminasi & Substitusi SPLDV',
            'metode-eliminasi-dan-substitusi-spldv',
            'Siswa mampu mencari nilai himpunan penyelesaian x dan y dari sistem persamaan.',
            45,
            'mathematics',
            [
                ['id' => 'smp1_1', 'type' => 'heading', 'data' => ['level' => 2, 'text' => 'Bentuk Umum dan Metode Gabungan SPLDV']],
                ['id' => 'smp1_2', 'type' => 'paragraph', 'data' => ['text' => 'Sistem persamaan linier dua variabel dengan variabel \\(x\\) dan \\(y\\) memiliki bentuk umum berikut:']],
                ['id' => 'smp1_3', 'type' => 'formula', 'data' => [
                    'mode' => 'math',
                    'latex' => "\\begin{cases} a_1 x + b_1 y = c_1 \\\\ a_2 x + b_2 y = c_2 \\end{cases}",
                    'caption' => 'Bentuk umum sistem persamaan linier dua variabel (SPLDV)',
                ]],
                ['id' => 'smp1_4', 'type' => 'paragraph', 'data' => ['text' => 'Contoh penyelesaian dengan substitusi: jika \\(2x + y = 8\\) dan \\(x - y = 1\\), maka \\(y = x - 1\\). Substitusikan ke persamaan pertama menghasilkan \\(2x + (x - 1) = 8 \\implies 3x = 9 \\implies x = 3, y = 2\\).']],
                ['id' => 'smp1_5', 'type' => 'formula', 'data' => [
                    'mode' => 'math',
                    'latex' => "\\text{Himpunan Penyelesaian (HP)} = \\{ (3, 2) \\}",
                    'caption' => 'Himpunan penyelesaian titik potong koordinat (x, y)',
                ]],
            ],
            $teacherMath,
            'https://www.youtube.com/watch?v=d_n00wS1hN8',
            'Video Pembahasan Cepat SPLDV SMP',
            540
        );

        $lessonSmp2 = $seedLesson(
            $chapSmp1,
            2,
            '1.2 Teorema Pythagoras pada Segitiga Siku-Siku',
            'teorema-pythagoras-pada-segitiga-siku-siku',
            'Siswa memahami hubungan kuadrat sisi miring (hipotenusa) dengan kuadrat kedua sisi siku-siku.',
            40,
            'mathematics',
            [
                ['id' => 'smp2_1', 'type' => 'heading', 'data' => ['level' => 2, 'text' => 'Dalil dan Rumus Pythagoras']],
                ['id' => 'smp2_2', 'type' => 'paragraph', 'data' => ['text' => 'Pada suatu segitiga siku-siku dengan panjang sisi siku-siku \\(a\\) dan \\(b\\), serta sisi miring \\(c\\), berlaku teorema:']],
                ['id' => 'smp2_3', 'type' => 'formula', 'data' => [
                    'mode' => 'math',
                    'latex' => "a^2 + b^2 = c^2 \\iff c = \\sqrt{a^2 + b^2}",
                    'caption' => 'Rumus Teorema Pythagoras',
                ]],
                ['id' => 'smp2_4', 'type' => 'callout', 'data' => [
                    'variant' => 'success',
                    'title' => 'Tripel Pythagoras Populer',
                    'text' => 'Tripel Pythagoras yang sering muncul antara lain \\((3, 4, 5)\\), \\((5, 12, 13)\\), \\((7, 24, 25)\\), dan \\((8, 15, 17)\\).',
                ]],
            ],
            $teacherMath
        );

        // =====================================================================
        // 6. STUDENT LESSON PROGRESS (Populates Continue Learning & Analytics)
        // =====================================================================
        $progressService->markCompleted($lessonMath1, $student1, 1800);
        $progressService->markCompleted($lessonMath2, $student1, 1650);
        $progressService->markCompleted($lessonPhys1, $student1, 1500);
        $progressService->markCompleted($lessonPhys2, $student1, 1420);
        $progressService->markCompleted($lessonJava1, $student1, 1650);
        $progressService->markCompleted($lessonJava2, $student1, 1500);
        $progressService->recordAccess($lessonChem1, $student1, 920, 480); // In-progress for Continue Learning banner

        // Progress untuk Siswa SD & SMP
        $progressService->markCompleted($lessonSd1, $studentSd, 1200);
        $progressService->recordAccess($lessonSd2, $studentSd, 400, 180);

        $progressService->markCompleted($lessonSmp1, $studentSmp, 1500);
        $progressService->recordAccess($lessonSmp2, $studentSmp, 600, 240);

        $progressService->markCompleted($lessonMath1, $student2, 1200);
        $progressService->markCompleted($lessonChem1, $student2, 1350);
        $progressService->recordAccess($lessonPhys1, $student2, 600, 200);

        $progressService->markCompleted($lessonMath1, $student3, 1400);
        $progressService->markCompleted($lessonJava1, $student3, 1600);
        $progressService->recordAccess($lessonJava2, $student3, 500, 120);

        $progressService->markCompleted($lessonPhys1, $student4, 1550);
        $progressService->markCompleted($lessonChem1, $student5, 1700);

        // =====================================================================
        // 7. QUESTION BANKS & MULTI-FORMAT QUESTIONS (4 Mapel Lengkap)
        // =====================================================================
        // --- 7A. Bank Soal Matematika ---
        $bankMath = QuestionBank::updateOrCreate(['subject_id' => $subMath->id, 'title' => 'Bank Soal Kalkulus & Matriks XI'], [
            'created_by' => $teacherMath->id,
            'topic' => 'Limit, Turunan, Integral & Matriks',
            'description' => 'Kumpulan soal evaluasi kalkulus diferensial, integral tentu, dan matriks dengan formula LaTeX.',
        ]);

        $qMath1 = $questionBankService->saveQuestion($bankMath, [
            'question_type' => 'multiple_choice',
            'difficulty' => 'medium',
            'topic_tag' => 'Turunan Fungsi Aljabar',
            'question_text' => 'Diketahui fungsi \\(f(x) = 3x^3 - 6x^2 + 4x - 5\\). Turunan pertama \\(f\'(x)\\) pada saat \\(x = 2\\) adalah ...',
            'explanation_text' => 'Langkah penyelesaian: \\(f\'(x) = \\frac{d}{dx}(3x^3 - 6x^2 + 4x - 5) = 9x^2 - 12x + 4\\). Substitusikan \\(x = 2\\): \\(f\'(2) = 9(2)^2 - 12(2) + 4 = 36 - 24 + 4 = 16\\).',
            'default_points' => 50,
            'options' => [
                ['key' => 'A', 'text' => '\\(f\'(2) = 12\\)', 'is_correct' => false],
                ['key' => 'B', 'text' => '\\(f\'(2) = 16\\)', 'is_correct' => true],
                ['key' => 'C', 'text' => '\\(f\'(2) = 20\\)', 'is_correct' => false],
                ['key' => 'D', 'text' => '\\(f\'(2) = 24\\)', 'is_correct' => false],
            ],
        ]);

        $qMath2 = $questionBankService->saveQuestion($bankMath, [
            'question_type' => 'numeric',
            'difficulty' => 'medium',
            'topic_tag' => 'Integral Tentu',
            'question_text' => 'Hitunglah nilai dari integral tentu \\(\\int_{0}^{3} (2x + 1)\\,dx\\). Tuliskan jawaban numerik Anda!',
            'numeric_answer' => 12,
            'numeric_tolerance' => 0.01,
            'explanation_text' => 'Penyelesaian: \\(\\int_{0}^{3} (2x+1)\\,dx = [x^2 + x]_{0}^{3} = (3^2 + 3) - 0 = 9 + 3 = 12\\).',
            'default_points' => 50,
        ]);

        $qMath3 = $questionBankService->saveQuestion($bankMath, [
            'question_type' => 'multiple_choice',
            'difficulty' => 'hard',
            'topic_tag' => 'Determinan Matriks',
            'question_text' => 'Diketahui matriks \\(A = \\begin{pmatrix} 5 & 2 \\\\ 3 & 4 \\end{pmatrix}\\). Nilai determinan \\(\\det(A)\\) adalah ...',
            'explanation_text' => 'Determinan matriks \\(2 \\times 2\\): \\(\\det(A) = (5)(4) - (2)(3) = 20 - 6 = 14\\).',
            'default_points' => 25,
            'options' => [
                ['key' => 'A', 'text' => '\\(\\det(A) = 14\\)', 'is_correct' => true],
                ['key' => 'B', 'text' => '\\(\\det(A) = 26\\)', 'is_correct' => false],
                ['key' => 'C', 'text' => '\\(\\det(A) = 10\\)', 'is_correct' => false],
                ['key' => 'D', 'text' => '\\(\\det(A) = -14\\)', 'is_correct' => false],
            ],
        ]);

        $qMath4 = $questionBankService->saveQuestion($bankMath, [
            'question_type' => 'essay',
            'difficulty' => 'hard',
            'topic_tag' => 'Titik Stasioner & Nilai Ekstrem',
            'question_text' => 'Tentukan koordinat titik balik maksimum dan minimum lokal dari fungsi \\(f(x) = x^3 - 3x^2 - 9x + 5\\) beserta langkah uji turunan pertamanya!',
            'explanation_text' => 'Syarat stasioner \\(f\'(x) = 3x^2 - 6x - 9 = 0 \\iff 3(x-3)(x+1) = 0\\), sehingga \\(x = -1\\) (maksimum lokal \\(f(-1) = 10\\)) dan \\(x = 3\\) (minimum lokal \\(f(3) = -22\\)).',
            'default_points' => 50,
        ]);

        // --- 7B. Bank Soal Fisika ---
        $bankPhys = QuestionBank::updateOrCreate(['subject_id' => $subPhys->id, 'title' => 'Bank Soal Dinamika Hukum Newton & Energi'], [
            'created_by' => $teacherPhysics->id,
            'topic' => 'Hukum II Newton, Usaha & Momentum',
            'description' => 'Soal perhitungan vektor gaya, percepatan, usaha-energi, dan momentum dalam satuan SI.',
        ]);

        $qPhys1 = $questionBankService->saveQuestion($bankPhys, [
            'question_type' => 'numeric',
            'difficulty' => 'medium',
            'topic_tag' => 'Hukum II Newton',
            'question_text' => 'Sebuah balok bermassa \\(m = 4\\text{ kg}\\) ditarik gaya mendatar \\(\\sum F = 20\\text{ N}\\) pada lantai licin. Berapakah percepatan \\(a\\) benda tersebut dalam satuan \\(\\text{m/s}^2\\)?',
            'numeric_answer' => 5,
            'numeric_tolerance' => 0.05,
            'explanation_text' => 'Berdasarkan Hukum II Newton: \\(a = \\frac{\\sum F}{m} = \\frac{20\\text{ N}}{4\\text{ kg}} = 5\\text{ m/s}^2\\).',
            'default_points' => 50,
        ]);

        $qPhys2 = $questionBankService->saveQuestion($bankPhys, [
            'question_type' => 'multiple_choice',
            'difficulty' => 'medium',
            'topic_tag' => 'Teorema Usaha & Energi Kinetik',
            'question_text' => 'Sebuah benda bermassa \\(m = 2\\text{ kg}\\) bergerak dengan kelajuan awal \\(v_0 = 3\\text{ m/s}\\) kemudian dipercepat hingga kelajuannya menjadi \\(v_t = 7\\text{ m/s}\\). Besar usaha total \\(W\\) yang bekerja pada benda adalah ...',
            'explanation_text' => 'Berdasarkan teorema usaha-energi kinetik: \\(W = \\Delta E_k = \\frac{1}{2}m(v_t^2 - v_0^2) = \\frac{1}{2}(2)(49 - 9) = 40\\text{ Joule}\\).',
            'default_points' => 50,
            'options' => [
                ['key' => 'A', 'text' => '\\(W = 20\\text{ J}\\)', 'is_correct' => false],
                ['key' => 'B', 'text' => '\\(W = 40\\text{ J}\\)', 'is_correct' => true],
                ['key' => 'C', 'text' => '\\(W = 49\\text{ J}\\)', 'is_correct' => false],
                ['key' => 'D', 'text' => '\\(W = 58\\text{ J}\\)', 'is_correct' => false],
            ],
        ]);

        $qPhys3 = $questionBankService->saveQuestion($bankPhys, [
            'question_type' => 'true_false',
            'difficulty' => 'easy',
            'topic_tag' => 'Kekekalan Energi Mekanik',
            'question_text' => 'Pada gerak jatuh bebas tanpa gesekan udara, jumlah energi potensial gravitasi \\(E_p = mgh\\) dan energi kinetik \\(E_k = \\frac{1}{2}mv^2\\) bernilai tetap di setiap ketinggian.',
            'explanation_text' => 'Gaya gravitasi merupakan gaya konservatif sehingga berlaku hukum kekekalan energi mekanik \\(E_m = E_p + E_k = \\text{konstan}\\).',
            'default_points' => 25,
            'options' => [
                ['key' => 'T', 'text' => 'Benar (Hukum Kekekalan Energi Mekanik Berlaku)', 'is_correct' => true],
                ['key' => 'F', 'text' => 'Salah', 'is_correct' => false],
            ],
        ]);

        $qPhys4 = $questionBankService->saveQuestion($bankPhys, [
            'question_type' => 'essay',
            'difficulty' => 'hard',
            'topic_tag' => 'Impuls & Momentum Linear',
            'question_text' => 'Bola bermassa \\(m = 0,5\\text{ kg}\\) bergerak dengan kecepatan \\(v_1 = 6\\text{ m/s}\\) ke kanan, kemudian dipukul hingga berbalik arah dengan kelajuan \\(v_2 = -10\\text{ m/s}\\). Hitunglah impuls \\(\\vec{I}\\) dan gaya rata-rata jika waktu kontak \\(\\Delta t = 0,02\\text{ s}\\)!',
            'explanation_text' => 'Impuls \\(I = m(v_2 - v_1) = 0,5(-10 - 6) = -8\\text{ N}\\cdot\\text{s}\\). Gaya rata-rata \\(F = I / \\Delta t = -8 / 0,02 = -400\\text{ N}\\).',
            'default_points' => 50,
        ]);

        // --- 7C. Bank Soal Kimia ---
        $bankChem = QuestionBank::updateOrCreate(['subject_id' => $subChem->id, 'title' => 'Bank Soal Stoikiometri & Reaksi Redoks'], [
            'created_by' => $teacherChem->id,
            'topic' => 'Penyetaraan Reaksi, Stoikiometri & Asam-Basa',
            'description' => 'Soal stoikiometri mol, asam-basa H2SO4, pH larutan, dan kesetimbangan kimia.',
        ]);

        $qChem1 = $questionBankService->saveQuestion($bankChem, [
            'question_type' => 'multiple_choice',
            'difficulty' => 'medium',
            'topic_tag' => 'Stoikiometri & Penyetaraan Reaksi',
            'question_text' => 'Perhatikan reaksi netralisasi asam sulfat berikut: \\(\\ce{a H2SO4(aq) + b NaOH(aq) -> c Na2SO4(aq) + d H2O(l)}\\). Koefisien \\(a, b, c, d\\) agar reaksi tersebut setara adalah ...',
            'explanation_text' => 'Satu molekul \\(\\ce{H2SO4}\\) melepaskan 2 ion \\(\\ce{H+}\\) sehingga membutuhkan 2 molekul \\(\\ce{NaOH}\\) untuk menghasilkan 1 \\(\\ce{Na2SO4}\\) dan 2 molekul \\(\\ce{H2O}\\). Maka koefisiennya adalah 1, 2, 1, 2.',
            'default_points' => 50,
            'options' => [
                ['key' => 'A', 'text' => '\\(1, 1, 1, 1\\)', 'is_correct' => false],
                ['key' => 'B', 'text' => '\\(1, 2, 1, 2\\) — \\(\\ce{H2SO4 + 2NaOH -> Na2SO4 + 2H2O}\\)', 'is_correct' => true],
                ['key' => 'C', 'text' => '\\(2, 1, 1, 2\\)', 'is_correct' => false],
                ['key' => 'D', 'text' => '\\(2, 2, 1, 4\\)', 'is_correct' => false],
            ],
        ]);

        $qChem2 = $questionBankService->saveQuestion($bankChem, [
            'question_type' => 'numeric',
            'difficulty' => 'hard',
            'topic_tag' => 'Perhitungan Mol',
            'question_text' => 'Berapa mol asam sulfat \\(\\ce{H2SO4}\\) (\\(M_r = 98\\text{ g/mol}\\)) yang terdapat dalam \\(49\\text{ gram}\\) \\(\\ce{H2SO4}\\) murni?',
            'numeric_answer' => 0.5,
            'numeric_tolerance' => 0.02,
            'explanation_text' => 'Menggunakan rumus \\(n = \\frac{m}{M_r} = \\frac{49}{98} = 0,5\\text{ mol}\\).',
            'default_points' => 50,
        ]);

        $qChem3 = $questionBankService->saveQuestion($bankChem, [
            'question_type' => 'multiple_choice',
            'difficulty' => 'medium',
            'topic_tag' => 'Derajat Keasaman (pH)',
            'question_text' => 'Nilai pH dari larutan asam sulfat \\(\\ce{H2SO4}\\) \\(0,005\\text{ M}\\) (diasumsikan terionisasi sempurna menjadi \\(\\ce{2H+ + SO4^2-}\\)) adalah ...',
            'explanation_text' => 'Konsentrasi \\([\\ce{H+}] = 2 \\times M_a = 2 \\times 0,005\\text{ M} = 0,01\\text{ M} = 10^{-2}\\text{ M}\\). Maka \\(\\text{pH} = -\\log(10^{-2}) = 2\\).',
            'default_points' => 50,
            'options' => [
                ['key' => 'A', 'text' => '\\(\\text{pH} = 1\\)', 'is_correct' => false],
                ['key' => 'B', 'text' => '\\(\\text{pH} = 2\\)', 'is_correct' => true],
                ['key' => 'C', 'text' => '\\(\\text{pH} = 3 - \\log 5\\)', 'is_correct' => false],
                ['key' => 'D', 'text' => '\\(\\text{pH} = 12\\)', 'is_correct' => false],
            ],
        ]);

        // --- 7D. Bank Soal Bahasa Jawa ---
        $bankJava = QuestionBank::updateOrCreate(['subject_id' => $subJava->id, 'title' => 'Bank Soal Aksara Jawa & Unggah-Ungguh Basa'], [
            'created_by' => $teacherJava->id,
            'topic' => 'Aksara Jawa, Krama Inggil & Paribasan',
            'description' => 'Soal membaca dan menulis Aksara Jawa Unicode, unggah-ungguh basa, serta paribasan.',
        ]);

        $qJava1 = $questionBankService->saveQuestion($bankJava, [
            'question_type' => 'multiple_choice',
            'difficulty' => 'medium',
            'topic_tag' => 'Alih Aksara Jawa',
            'question_text' => 'Wacanen ukara Aksara Jawa iki: ꧋ꦧꦼꦕꦶꦏ꧀ꦏꦼꦠꦶꦠꦶꦏ꧀ꦲꦭꦏꦼꦠꦫ꧉ Yen ditulis nganggo aksara Latin sing bener yaiku ...',
            'explanation_text' => 'Ukara ꧋ꦧꦼꦕꦶꦏ꧀ꦏꦼꦠꦶꦠꦶꦏ꧀ꦲꦭꦏꦼꦠꦫ꧉ migunakake sandhangan pepet (ꦼ) lan wulu (ꦶ) sarta pasangan ka (꧀ꦏ), diwaca: "Becik ketitik ala ketara".',
            'default_points' => 50,
            'options' => [
                ['key' => 'A', 'text' => 'Becik ketitik ala ketara (꧋ꦧꦼꦕꦶꦏ꧀ꦏꦼꦠꦶꦠꦶꦏ꧀ꦲꦭꦏꦼꦠꦫ꧉)', 'is_correct' => true],
                ['key' => 'B', 'text' => 'Hana caraka data sawala', 'is_correct' => false],
                ['key' => 'C', 'text' => 'Sapa temen bakal tinemu', 'is_correct' => false],
                ['key' => 'D', 'text' => 'Ajining dhiri dumunung ing lathi', 'is_correct' => false],
            ],
        ]);

        $qJava2 = $questionBankService->saveQuestion($bankJava, [
            'question_type' => 'multiple_choice',
            'difficulty' => 'easy',
            'topic_tag' => 'Unggah-Ungguh Basa (Krama Inggil)',
            'question_text' => 'Ukara ngoko: "Bapak mangan sega lan ngombe banyu". Yen diowahi dadi basa <b>Krama Inggil</b> sing trep yaiku ...',
            'explanation_text' => 'Tembung "mangan" ing Krama Inggil yaiku "dhahar", "sega" dadi "sekul", lan "ngombe banyu" dadi "unjuk toya".',
            'default_points' => 50,
            'options' => [
                ['key' => 'A', 'text' => 'Bapak nedha sekul kaliyan nginum toya', 'is_correct' => false],
                ['key' => 'B', 'text' => 'Rama dhahar sekul saha unjuk toya (꧋ꦫꦩꦝꦲꦂꦱꦼꦏꦸꦭ꧀ꦱꦲꦲꦸꦚ꧀ꦗꦸꦏ꧀ꦠꦺꦴꦪ꧉)', 'is_correct' => true],
                ['key' => 'C', 'text' => 'Bapak mangan sekul lan ngunjuk banyu', 'is_correct' => false],
                ['key' => 'D', 'text' => 'Rama nedha sega lan unjuk toya', 'is_correct' => false],
            ],
        ]);

        $qJava3 = $questionBankService->saveQuestion($bankJava, [
            'question_type' => 'multiple_choice',
            'difficulty' => 'medium',
            'topic_tag' => 'Sandhangan & Pasangan',
            'question_text' => 'Sandhangan swara ing Aksara Jawa kang gunane kanggo menehi swara vokal "u" (kaya ing tembung ꦧꦸꦏꦸ / buku) diarani ...',
            'explanation_text' => 'Sandhangan swara: Wulu (ꦶ = i), Suku (ꦸ = u), Taling (ꦺ = é/è), Pepet (ꦼ = ê), Taling Tarung (ꦺꦴ = o).',
            'default_points' => 50,
            'options' => [
                ['key' => 'A', 'text' => 'Wulu (ꦶ)', 'is_correct' => false],
                ['key' => 'B', 'text' => 'Suku (ꦸ)', 'is_correct' => true],
                ['key' => 'C', 'text' => 'Pepet (ꦼ)', 'is_correct' => false],
                ['key' => 'D', 'text' => 'Layar (ꦂ)', 'is_correct' => false],
            ],
        ]);

        // =====================================================================
        // 8. QUIZZES & EXAM ATTEMPTS (All 4 Subjects Have Quizzes & Attempts!)
        // =====================================================================
        $quizChem = $quizService->saveQuiz($courseChem, [
            'chapter_id' => $chapChem1->id,
            'title' => 'Kuis Evaluasi Stoikiometri & Penyetaraan Reaksi Kimia',
            'quiz_type' => 'quiz',
            'instructions_text' => 'Kerjakan soal stoikiometri \\(\\ce{H2SO4}\\) dan penyetaraan reaksi berikut dengan teliti.',
            'duration_minutes' => 30,
            'max_attempts' => 2,
            'passing_score' => 75,
            'show_explanation_after' => 'immediate',
            'question_ids' => [$qChem1->id, $qChem2->id],
        ], $teacherChem);

        $quizMath = $quizService->saveQuiz($courseMath, [
            'chapter_id' => $chapMath1->id,
            'title' => 'Kuis Kalkulus: Turunan & Integral Tentu',
            'quiz_type' => 'quiz',
            'instructions_text' => 'Evaluasi pemahaman rumus turunan \\(f\'(x)\\) dan integral tentu \\(\\int_a^b f(x)\\,dx\\).',
            'duration_minutes' => 45,
            'max_attempts' => 2,
            'passing_score' => 75,
            'show_explanation_after' => 'immediate',
            'question_ids' => [$qMath1->id, $qMath2->id],
        ], $teacherMath);

        $quizPhys = $quizService->saveQuiz($coursePhys, [
            'chapter_id' => $chapPhys1->id,
            'title' => 'Kuis Dinamika Hukum II Newton & Usaha-Energi',
            'quiz_type' => 'quiz',
            'instructions_text' => 'Kerjakan soal perhitungan gaya \\(\\sum \\vec{F} = m\\vec{a}\\) dan usaha \\(W = \\Delta E_k\\) dalam satuan SI.',
            'duration_minutes' => 40,
            'max_attempts' => 2,
            'passing_score' => 75,
            'show_explanation_after' => 'immediate',
            'question_ids' => [$qPhys1->id, $qPhys2->id],
        ], $teacherPhysics);

        $quizJava = $quizService->saveQuiz($courseJava, [
            'chapter_id' => $chapJava1->id,
            'title' => 'Kuis Aksara Jawa & Unggah-Ungguh Basa',
            'quiz_type' => 'quiz',
            'instructions_text' => 'Pilih wangsulan sing paling trep kanggo soal Aksara Jawa ꧋ꦲꦤꦕꦫꦏ꧉ lan Krama Inggil.',
            'duration_minutes' => 30,
            'max_attempts' => 2,
            'passing_score' => 75,
            'show_explanation_after' => 'immediate',
            'question_ids' => [$qJava1->id, $qJava2->id],
        ], $teacherJava);

        // Simulate Student Quiz Attempts across subjects
        $correctOptMath1 = $qMath1->options()->where('is_correct', true)->first();
        $wrongOptMath1 = $qMath1->options()->where('is_correct', false)->first();

        $attemptNadyaMath = $quizService->startOrResumeAttempt($quizMath, $student1);
        $quizService->submitAttempt($attemptNadyaMath, [
            $qMath1->id => ['selected_option_ids' => [$correctOptMath1->id]],
            $qMath2->id => ['answer_numeric' => 12],
        ]);

        $attemptAndiMath = $quizService->startOrResumeAttempt($quizMath, $student2);
        $quizService->submitAttempt($attemptAndiMath, [
            $qMath1->id => ['selected_option_ids' => [$wrongOptMath1->id]],
            $qMath2->id => ['answer_numeric' => 12],
        ]);

        $correctOptPhys2 = $qPhys2->options()->where('is_correct', true)->first();
        $attemptNadyaPhys = $quizService->startOrResumeAttempt($quizPhys, $student1);
        $quizService->submitAttempt($attemptNadyaPhys, [
            $qPhys1->id => ['answer_numeric' => 5],
            $qPhys2->id => ['selected_option_ids' => [$correctOptPhys2->id]],
        ]);

        $attemptRinaPhys = $quizService->startOrResumeAttempt($quizPhys, $student3);
        $quizService->submitAttempt($attemptRinaPhys, [
            $qPhys1->id => ['answer_numeric' => 5],
            $qPhys2->id => ['selected_option_ids' => [$correctOptPhys2->id]],
        ]);

        $correctOptJava1 = $qJava1->options()->where('is_correct', true)->first();
        $correctOptJava2 = $qJava2->options()->where('is_correct', true)->first();
        $attemptNadyaJava = $quizService->startOrResumeAttempt($quizJava, $student1);
        $quizService->submitAttempt($attemptNadyaJava, [
            $qJava1->id => ['selected_option_ids' => [$correctOptJava1->id]],
            $qJava2->id => ['selected_option_ids' => [$correctOptJava2->id]],
        ]);

        // =====================================================================
        // 9. ASSIGNMENTS & SUBMISSIONS (All 4 Subjects Have Assignments!)
        // =====================================================================
        // --- 9A. Tugas Matematika ---
        $assignMathInstr = $contentService->compile(
            'Tentukan turunan pertama dari \\(f(x) = (2x^2 + 3)^4\\) menggunakan aturan rantai, serta hitung nilai integral tentu \\(\\int_{1}^{4} (3x^2 - 2x)\\,dx\\) lengkap dengan langkah penyelesaiannya!',
            'mathematics'
        );
        $assignmentMath = Assignment::updateOrCreate(
            ['course_id' => $courseMath->id, 'title' => 'Tugas Kalkulus: Aturan Rantai & Integral Tentu'],
            [
                'chapter_id' => $chapMath1->id,
                'created_by' => $teacherMath->id,
                'instructions_json' => $assignMathInstr['json'],
                'instructions_html' => $assignMathInstr['html'],
                'submission_types' => ['rich_text', 'file'],
                'allowed_extensions' => ['pdf', 'docx', 'jpg', 'png'],
                'max_score' => 100,
                'due_at' => now()->addDays(5),
                'allow_late_submission' => true,
                'status' => 'published',
            ]
        );

        $nadyaMathAnswer = $contentService->compile(
            'Dengan aturan rantai: \\(f\'(x) = 4(2x^2+3)^3 \\cdot 4x = 16x(2x^2+3)^3\\). Untuk integral tentu: \\(\\int_{1}^{4} (3x^2 - 2x)\\,dx = [x^3 - x^2]_{1}^{4} = (64 - 16) - (1 - 1) = 48\\).',
            'mathematics'
        );
        $subMathNadya = AssignmentSubmission::updateOrCreate(
            ['assignment_id' => $assignmentMath->id, 'student_id' => $student1->id],
            [
                'answer_json' => $nadyaMathAnswer['json'],
                'answer_html' => $nadyaMathAnswer['html'],
                'submitted_at' => now()->subHours(5),
                'is_late' => false,
                'status' => 'submitted',
            ]
        );
        $gradingService->gradeAssignmentSubmission($subMathNadya, [
            'score' => 96,
            'feedback_text' => 'Penerapan aturan rantai \\(f\'(x) = 16x(2x^2+3)^3\\) dan batas integral tentu sudah sangat tepat!',
        ], $teacherMath);

        // Andi submits Math assignment (pending grading for Math teacher queue!)
        $andiMathAnswer = $contentService->compile(
            'Turunan fungsi komposisi: \\(f\'(x) = 16x(2x^2+3)^3\\). Hasil integral tentu pada batas \\([1,4]\\) adalah \\(48\\).',
            'mathematics'
        );
        AssignmentSubmission::updateOrCreate(
            ['assignment_id' => $assignmentMath->id, 'student_id' => $student2->id],
            [
                'answer_json' => $andiMathAnswer['json'],
                'answer_html' => $andiMathAnswer['html'],
                'submitted_at' => now()->subHours(2),
                'is_late' => false,
                'status' => 'submitted',
            ]
        );

        // --- 9B. Tugas Fisika ---
        $assignPhysInstr = $contentService->compile(
            'Sebuah benda bermassa \\(m = 5\\text{ kg}\\) berada di puncak bidang miring licin setinggi \\(h = 4\\text{ m}\\) (\\(g = 10\\text{ m/s}^2\\)). Hitunglah energi potensial di puncak dan kelajuan benda \\(v\\) saat tiba di dasar bidang miring!',
            'physics'
        );
        $assignmentPhys = Assignment::updateOrCreate(
            ['course_id' => $coursePhys->id, 'title' => 'Tugas Analisis Hukum Kekekalan Energi Mekanik'],
            [
                'chapter_id' => $chapPhys1->id,
                'created_by' => $teacherPhysics->id,
                'instructions_json' => $assignPhysInstr['json'],
                'instructions_html' => $assignPhysInstr['html'],
                'submission_types' => ['rich_text', 'file'],
                'allowed_extensions' => ['pdf', 'docx', 'jpg', 'png'],
                'max_score' => 100,
                'due_at' => now()->addDays(4),
                'allow_late_submission' => true,
                'status' => 'published',
            ]
        );

        $nadyaPhysAnswer = $contentService->compile(
            'Energi potensial di puncak: \\(E_p = mgh = 5 \\times 10 \\times 4 = 200\\text{ J}\\). Saat di dasar: \\(v = \\sqrt{2gh} = \\sqrt{2 \\times 10 \\times 4} = \\sqrt{80} = 4\\sqrt{5}\\text{ m/s}\\).',
            'physics'
        );
        AssignmentSubmission::updateOrCreate(
            ['assignment_id' => $assignmentPhys->id, 'student_id' => $student1->id],
            [
                'answer_json' => $nadyaPhysAnswer['json'],
                'answer_html' => $nadyaPhysAnswer['html'],
                'submitted_at' => now()->subHours(3),
                'is_late' => false,
                'status' => 'submitted',
            ]
        );

        // --- 9C. Tugas Kimia ---
        $assignChemInstr = $contentService->compile(
            'Tuliskan persamaan reaksi setara pembentukan amonia \\(\\ce{N2(g) + 3H2(g) <=> 2NH3(g)}\\) serta hitung massa \\(\\ce{H2SO4}\\) yang diperlukan untuk membuat \\(500\\text{ mL}\\) larutan \\(0,2\\text{ M}\\).',
            'chemistry'
        );
        $assignmentChem = Assignment::updateOrCreate(
            ['course_id' => $courseChem->id, 'title' => 'Tugas Analisis Stoikiometri & Kesetimbangan Reaksi'],
            [
                'chapter_id' => $chapChem1->id,
                'created_by' => $teacherChem->id,
                'instructions_json' => $assignChemInstr['json'],
                'instructions_html' => $assignChemInstr['html'],
                'submission_types' => ['rich_text', 'file'],
                'allowed_extensions' => ['pdf', 'docx', 'jpg', 'png'],
                'max_score' => 100,
                'due_at' => now()->addDays(4),
                'allow_late_submission' => true,
                'status' => 'published',
            ]
        );

        // Nadya submits Chemistry assignment (pending teacher grading so Chemistry teacher queue has live item)
        $nadyaChemAnswer = $contentService->compile(
            'Jumlah mol \\(\\ce{H2SO4}\\): \\(n = M \\times V = 0,2\\text{ mol/L} \\times 0,5\\text{ L} = 0,1\\text{ mol}\\). Massa \\(\\ce{H2SO4} = 0,1 \\times 98 = 9,8\\text{ gram}\\).',
            'chemistry'
        );
        AssignmentSubmission::updateOrCreate(
            ['assignment_id' => $assignmentChem->id, 'student_id' => $student1->id],
            [
                'answer_json' => $nadyaChemAnswer['json'],
                'answer_html' => $nadyaChemAnswer['html'],
                'submitted_at' => now()->subHours(3),
                'is_late' => false,
                'status' => 'submitted',
            ]
        );

        // --- 9D. Tugas Bahasa Jawa ---
        $assignJavaInstr = $contentService->compile(
            'Salinen ukara paribasan "Jer basuki mawa beya" dadi Aksara Jawa (꧋ꦗꦼꦂꦧꦱꦸꦏꦶꦩꦮꦧꦺꦪ꧉) lan jelasake tegese nganggo basa Krama!',
            'javanese'
        );
        $assignmentJava = Assignment::updateOrCreate(
            ['course_id' => $courseJava->id, 'title' => 'Tugas Alih Aksara Jawa & Paribasan'],
            [
                'chapter_id' => $chapJava1->id,
                'created_by' => $teacherJava->id,
                'instructions_json' => $assignJavaInstr['json'],
                'instructions_html' => $assignJavaInstr['html'],
                'submission_types' => ['rich_text', 'file'],
                'allowed_extensions' => ['pdf', 'docx', 'jpg', 'png'],
                'max_score' => 100,
                'due_at' => now()->addDays(3),
                'allow_late_submission' => true,
                'status' => 'published',
            ]
        );

        $nadyaJavaAnswer = $contentService->compile(
            '꧋ꦗꦼꦂꦧꦱꦸꦏꦶꦩꦮꦧꦺꦪ꧉ Tegesipun: Sedaya gegayuhan ingkang luhur mbetahaken pangurbanan saha ikhtiar.',
            'javanese'
        );
        $subJavaNadya = AssignmentSubmission::updateOrCreate(
            ['assignment_id' => $assignmentJava->id, 'student_id' => $student1->id],
            [
                'answer_json' => $nadyaJavaAnswer['json'],
                'answer_html' => $nadyaJavaAnswer['html'],
                'submitted_at' => now()->subDay(),
                'is_late' => false,
                'status' => 'submitted',
            ]
        );
        $gradingService->gradeAssignmentSubmission($subJavaNadya, [
            'score' => 94,
            'feedback_text' => 'Seratan Aksara Jawa (꧋ꦗꦼꦂꦧꦱꦸꦏꦶꦩꦮꦧꦺꦪ꧉) lan unggah-ungguh basa Krama sampun leres sanget!',
        ], $teacherJava);

        // Rina submits Javanese assignment (pending grading for Javanese teacher queue!)
        $rinaJavaAnswer = $contentService->compile(
            '꧋ꦗꦼꦂꦧꦱꦸꦏꦶꦩꦮꦧꦺꦪ꧉ Tegesipun saben kamulyan mbetahaken wragad lan rekasa.',
            'javanese'
        );
        AssignmentSubmission::updateOrCreate(
            ['assignment_id' => $assignmentJava->id, 'student_id' => $student3->id],
            [
                'answer_json' => $rinaJavaAnswer['json'],
                'answer_html' => $rinaJavaAnswer['html'],
                'submitted_at' => now()->subHours(1),
                'is_late' => false,
                'status' => 'submitted',
            ]
        );

        // Recalculate course grades
        $gradingService->recalculateCourseGrade($courseMath, $student1);
        $gradingService->recalculateCourseGrade($coursePhys, $student1);
        $gradingService->recalculateCourseGrade($courseJava, $student1);
        $gradingService->recalculateCourseGrade($courseMath, $student2);
        $gradingService->recalculateCourseGrade($coursePhys, $student3);

        // =====================================================================
        // 10. ANNOUNCEMENTS, NOTIFICATIONS & ACTIVITY LOGS
        // =====================================================================
        Announcement::updateOrCreate(['title' => 'Pelaksanaan Evaluasi Tengah Semester Ganjil 2026/2027'], [
            'author_id' => $admin->id,
            'target_role' => null,
            'content_html' => '<p>Seluruh siswa kelas X, XI, dan XII diharapkan menyelesaikan modul pembelajaran Matematika, Fisika, Kimia, dan Bahasa Jawa sebelum jadwal ujian dimulai.</p>',
            'is_pinned' => true,
            'published_at' => now()->subDay(),
        ]);

        Announcement::updateOrCreate(['title' => 'Pembaruan Studio Konten Pembelajaran Spesifik Mata Pelajaran'], [
            'author_id' => $admin->id,
            'target_role' => 'teacher',
            'content_html' => '<p>Bapak/Ibu Guru kini dapat menyusun materi dan bank soal dengan palet simbol yang otomatis disesuaikan dengan mata pelajaran yang diampu (Matematika, Fisika, Kimia, atau Bahasa Jawa).</p>',
            'is_pinned' => false,
            'published_at' => now()->subHours(12),
        ]);

        PortalNotification::updateOrCreate(
            ['user_id' => $teacherChem->id, 'title' => 'Pengumpulan Tugas Baru: Stoikiometri Kimia'],
            [
                'type' => 'submission.new',
                'body' => 'Nadya Putri Maharani (XI MIPA 1) telah mengumpulkan Tugas Analisis Stoikiometri & Kesetimbangan Reaksi.',
                'action_url' => '/teacher/assignments',
            ]
        );

        PortalNotification::updateOrCreate(
            ['user_id' => $teacherMath->id, 'title' => 'Pengumpulan Tugas Baru: Kalkulus Aturan Rantai'],
            [
                'type' => 'submission.new',
                'body' => 'Andi Pratama Saputra (XI MIPA 1) telah mengumpulkan Tugas Kalkulus: Aturan Rantai & Integral Tentu.',
                'action_url' => '/teacher/assignments',
            ]
        );

        PortalNotification::updateOrCreate(
            ['user_id' => $teacherPhysics->id, 'title' => 'Pengumpulan Tugas Baru: Kekekalan Energi Mekanik'],
            [
                'type' => 'submission.new',
                'body' => 'Nadya Putri Maharani (XI MIPA 1) telah mengumpulkan Tugas Analisis Hukum Kekekalan Energi Mekanik.',
                'action_url' => '/teacher/assignments',
            ]
        );

        PortalNotification::updateOrCreate(
            ['user_id' => $teacherJava->id, 'title' => 'Pengumpulan Tugas Baru: Alih Aksara Jawa'],
            [
                'type' => 'submission.new',
                'body' => 'Rina Kartika Sari (XI MIPA 1) telah mengumpulkan Tugas Alih Aksara Jawa & Paribasan.',
                'action_url' => '/teacher/assignments',
            ]
        );

        PortalNotification::updateOrCreate(
            ['user_id' => $student1->id, 'title' => 'Nilai Tugas Kalkulus & Bahasa Jawa Telah Terbit'],
            [
                'type' => 'grade.published',
                'body' => 'Tugas Kalkulus (Nilai: 96) dan Tugas Alih Aksara Jawa (Nilai: 94) telah dinilai oleh guru pengampu.',
                'action_url' => '/student/grades',
            ]
        );

        ActivityLog::updateOrCreate(
            ['user_id' => $teacherMath->id, 'action' => 'lesson.published'],
            [
                'course_id' => $courseMath->id,
                'subject_type' => 'lesson',
                'subject_id' => $lessonMath1->id,
                'metadata' => ['description' => 'Drs. Hendra Kusuma, M.Pd. mempublikasikan Bab 1 & Bab 2 Matematika Lanjut — Kelas XI MIPA 1.'],
                'ip_address' => '127.0.0.1',
                'created_at' => now()->subMinutes(45),
            ]
        );
        ActivityLog::updateOrCreate(
            ['user_id' => $teacherChem->id, 'action' => 'quiz.published'],
            [
                'course_id' => $courseChem->id,
                'subject_type' => 'quiz',
                'subject_id' => $quizChem->id,
                'metadata' => ['description' => 'Ratna Pratiwi, S.Pd., M.Si. menerbitkan Kuis Evaluasi Stoikiometri & Penyetaraan Reaksi Kimia.'],
                'ip_address' => '127.0.0.1',
                'created_at' => now()->subMinutes(30),
            ]
        );
        ActivityLog::updateOrCreate(
            ['user_id' => $student1->id, 'action' => 'quiz.completed'],
            [
                'course_id' => $courseJava->id,
                'subject_type' => 'quiz',
                'subject_id' => $quizJava->id,
                'metadata' => ['description' => 'Nadya Putri Maharani menyelesaikan Kuis Kalkulus, Kuis Dinamika Fisika, dan Kuis Aksara Jawa.'],
                'ip_address' => '127.0.0.1',
                'created_at' => now()->subMinutes(15),
            ]
        );
    }
}
