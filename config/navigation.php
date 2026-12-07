<?php

return [
    'school_name' => 'Digital Learning Platform',
    'app_tagline' => 'Interactive Skill & Subject Mastery',

    'roles' => [
        'admin' => [
            [
                'group' => 'UTAMA',
                'items' => [
                    [
                        'label' => 'Dashboard Eksekutif',
                        'icon' => 'layout-dashboard',
                        'route' => 'admin.dashboard',
                        'active_patterns' => ['admin.dashboard'],
                    ],
                ],
            ],
            [
                'group' => 'AKADEMIK',
                'items' => [
                    [
                        'label' => 'Kelas & Program Belajar',
                        'icon' => 'school',
                        'route' => 'admin.classes.index',
                        'active_patterns' => ['admin.classes.*'],
                        'permission' => 'academic.manage',
                    ],
                    [
                        'label' => 'Mata Pelajaran & Topik',
                        'icon' => 'book-open-check',
                        'route' => 'admin.subjects.index',
                        'active_patterns' => ['admin.subjects.*'],
                        'permission' => 'academic.manage',
                    ],
                    [
                        'label' => 'Pendaftaran & Pengampu',
                        'icon' => 'user-check',
                        'route' => 'admin.enrollments.index',
                        'active_patterns' => ['admin.enrollments.*'],
                        'permission' => 'academic.manage',
                    ],
                ],
            ],
            [
                'group' => 'PEMBELAJARAN',
                'items' => [
                    [
                        'label' => 'Pengguna (Instruktur & Pelajar)',
                        'icon' => 'users',
                        'route' => 'admin.users.index',
                        'active_patterns' => ['admin.users.*'],
                        'permission' => 'users.manage',
                    ],
                    [
                        'label' => 'Monitoring Aktivitas',
                        'icon' => 'activity',
                        'route' => 'admin.monitoring.activity',
                        'active_patterns' => ['admin.monitoring.*'],
                    ],
                ],
            ],
            [
                'group' => 'PENILAIAN',
                'items' => [
                    [
                        'label' => 'Laporan Akademik & Analitik',
                        'icon' => 'bar-chart-3',
                        'route' => 'admin.reports.academic',
                        'active_patterns' => ['admin.reports.*'],
                    ],
                ],
            ],
            [
                'group' => 'SISTEM',
                'items' => [
                    [
                        'label' => 'Pengumuman Platform',
                        'icon' => 'megaphone',
                        'route' => 'admin.announcements.index',
                        'active_patterns' => ['admin.announcements.*'],
                    ],
                    [
                        'label' => 'Pengaturan Platform',
                        'icon' => 'settings',
                        'route' => 'admin.settings.index',
                        'active_patterns' => ['admin.settings.*'],
                    ],
                ],
            ],
        ],

        'teacher' => [
            [
                'group' => 'UTAMA',
                'items' => [
                    [
                        'label' => 'Dashboard Instruktur',
                        'icon' => 'layout-dashboard',
                        'route' => 'teacher.dashboard',
                        'active_patterns' => ['teacher.dashboard'],
                    ],
                ],
            ],
            [
                'group' => 'PEMBELAJARAN',
                'items' => [
                    [
                        'label' => 'Kursus & Materi Belajar',
                        'icon' => 'book-open',
                        'route' => 'teacher.courses.index',
                        'active_patterns' => ['teacher.courses.*', 'teacher.lessons.*'],
                        'permission' => 'courses.manage',
                    ],
                    [
                        'label' => 'Bank Soal Multi-Format',
                        'icon' => 'database',
                        'route' => 'teacher.question-banks.index',
                        'active_patterns' => ['teacher.question-banks.*'],
                        'permission' => 'assessments.manage',
                    ],
                    [
                        'label' => 'Agenda & Jadwal',
                        'icon' => 'calendar',
                        'route' => 'teacher.calendar.index',
                        'active_patterns' => ['teacher.calendar.*'],
                    ],
                ],
            ],
            [
                'group' => 'PENILAIAN',
                'items' => [
                    [
                        'label' => 'Tugas & Pengumpulan',
                        'icon' => 'file-check-2',
                        'route' => 'teacher.assignments.index',
                        'active_patterns' => ['teacher.assignments.*'],
                        'permission' => 'assessments.manage',
                        'badge_key' => 'pending_submissions',
                    ],
                    [
                        'label' => 'Kuis & Ujian',
                        'icon' => 'timer',
                        'route' => 'teacher.quizzes.index',
                        'active_patterns' => ['teacher.quizzes.*'],
                        'permission' => 'assessments.manage',
                    ],
                    [
                        'label' => 'Rekap Nilai & Prestasi',
                        'icon' => 'award',
                        'route' => 'teacher.grades.index',
                        'active_patterns' => ['teacher.grades.*'],
                        'permission' => 'grades.manage',
                    ],
                ],
            ],
            [
                'group' => 'SISTEM',
                'items' => [
                    [
                        'label' => 'Learning Analytics',
                        'icon' => 'trending-up',
                        'route' => 'teacher.analytics.index',
                        'active_patterns' => ['teacher.analytics.*'],
                    ],
                ],
            ],
        ],

        'student' => [
            [
                'group' => 'UTAMA',
                'items' => [
                    [
                        'label' => 'Beranda Belajar',
                        'icon' => 'layout-dashboard',
                        'route' => 'student.dashboard',
                        'active_patterns' => ['student.dashboard'],
                    ],
                ],
            ],
            [
                'group' => 'PEMBELAJARAN',
                'items' => [
                    [
                        'label' => 'Katalog Kursus Terbuka',
                        'icon' => 'compass',
                        'route' => 'student.catalog.index',
                        'active_patterns' => ['student.catalog.*'],
                    ],
                    [
                        'label' => 'Kursus Saya',
                        'icon' => 'book-marked',
                        'route' => 'student.courses.index',
                        'active_patterns' => ['student.courses.*', 'student.lessons.*'],
                        'permission' => 'learning.access',
                    ],
                    [
                        'label' => 'Pustaka Modul & Rumus',
                        'icon' => 'folder-down',
                        'route' => 'student.resources.index',
                        'active_patterns' => ['student.resources.*'],
                    ],
                    [
                        'label' => 'Kalender Belajar',
                        'icon' => 'calendar',
                        'route' => 'student.calendar.index',
                        'active_patterns' => ['student.calendar.*'],
                    ],
                    [
                        'label' => 'Progres Belajar',
                        'icon' => 'line-chart',
                        'route' => 'student.progress.index',
                        'active_patterns' => ['student.progress.*'],
                        'permission' => 'learning.access',
                    ],
                ],
            ],
            [
                'group' => 'PENILAIAN',
                'items' => [
                    [
                        'label' => 'Sertifikat & Pencapaian',
                        'icon' => 'award',
                        'route' => 'student.certificates.index',
                        'active_patterns' => ['student.certificates.*'],
                    ],
                    [
                        'label' => 'Tugas & Pengumpulan',
                        'icon' => 'clipboard-list',
                        'route' => 'student.assignments.index',
                        'active_patterns' => ['student.assignments.*'],
                        'badge_key' => 'student_pending_assignments',
                    ],
                    [
                        'label' => 'Kuis & Ujian',
                        'icon' => 'check-square',
                        'route' => 'student.quizzes.index',
                        'active_patterns' => ['student.quizzes.*'],
                    ],
                    [
                        'label' => 'Hasil Nilai & Feedback',
                        'icon' => 'graduation-cap',
                        'route' => 'student.grades.index',
                        'active_patterns' => ['student.grades.*'],
                    ],
                ],
            ],
        ],
    ],
];
