@php
    $hour = now()->hour;
    $timeGreeting = match(true) {
        $hour < 11 => 'Selamat Pagi',
        $hour < 15 => 'Selamat Siang',
        $hour < 18 => 'Selamat Sore',
        default => 'Selamat Malam'
    };
    $displayStudentName = trim(explode('(', auth()->user()->name)[0]);
@endphp

<x-app-shell :title="auth()->user()->portalTitle()" :breadcrumbs="[['label' => 'Siswa'], ['label' => 'Beranda']]">
    <x-page-header
        :eyebrow="'PORTAL SISWA • ' . auth()->user()->educationLevelLabel() . ' • ' . ($active_semester?->academicYear?->name ?? '2026/2027')"
        :title="$timeGreeting . ', ' . $displayStudentName"
        :description="auth()->user()->educationLevel() === 'sd'
            ? 'Akses modul belajar interaktif, berhitung seru, aksara Jawa dasar, dan tonton video menarik bersama gurumu!'
            : (auth()->user()->educationLevel() === 'smp'
                ? 'Eksplorasi konsep matematika aljabar, sains fisika & kimia, serta sastra Jawa dengan latihan praktis.'
                : 'Akses materi kalkulus, fisika mekanika, stoikiometri kimia, dan sastra Jawa terpadu dengan editor notasi lengkap.')"
    >
        <x-slot:actions>
            <x-badge variant="primary">{{ auth()->user()->educationLevelLabel() }}</x-badge>
            <x-button :href="route('student.catalog.index')" variant="secondary" icon="compass">Katalog Kursus</x-button>
            <x-button :href="route('student.courses.index')" variant="primary" icon="book-marked">Kursus Saya</x-button>
        </x-slot:actions>
    </x-page-header>

    {{-- Ringkasan Metrik Pembelajaran Siswa --}}
    <x-stat-strip :items="[
        ['label' => 'Mata Pelajaran Diikuti', 'value' => $stats['courses_count'], 'meta' => 'MIPA & Muatan Lokal Jawa'],
        ['label' => 'Progres Kurikulum', 'value' => $stats['overall_progress'] . '%', 'meta' => $stats['completed_lessons'] . ' dari ' . $stats['total_lessons'] . ' subbab tuntas'],
        ['label' => 'Tugas Mendatang', 'value' => $stats['pending_assignments'], 'meta' => 'Menunggu dikumpulkan'],
        ['label' => 'Rata-rata Nilai Akhir', 'value' => $stats['average_grade'], 'meta' => 'Skala capaian 0 - 100'],
    ]" />

    {{-- Highlight "Continue Learning" Terakhir --}}
    @if ($continue_learning)
        <section class="continue-learning-banner mb-8" data-aos="fade-up">
            <div class="continue-learning-banner__info">
                <div class="flex items-center gap-2 mb-1">
                    <span class="continue-learning-chip">
                        <span class="continue-learning-chip__dot"></span>
                        CONTINUE LEARNING
                    </span>
                    <span class="text-caption font-bold text-primary-700">
                        {{ $continue_learning['subject']?->code }} ({{ $continue_learning['subject']?->name }})
                    </span>
                </div>
                <h2 class="continue-learning-banner__title">{{ $continue_learning['lesson']->title }}</h2>
                <p class="continue-learning-banner__meta">
                    <strong class="text-text font-medium">{{ $continue_learning['chapter']->title }}</strong> &bull;
                    <strong class="text-text font-medium">{{ $continue_learning['course']->title }}</strong>
                    @if ($continue_learning['last_accessed_at'])
                        &bull; Terakhir dipelajari {{ $continue_learning['last_accessed_at']->diffForHumans() }}
                    @endif
                </p>
                <div class="mt-2 max-w-xl">
                    <x-progress-bar :value="$continue_learning['progress_percent']" label="Progres Kursus" variant="primary" />
                </div>
            </div>
            <div>
                <x-button
                    :href="route('student.lessons.show', [$continue_learning['course'], $continue_learning['lesson']])"
                    variant="primary"
                    size="lg"
                    icon="play"
                >
                    Lanjutkan Belajar
                </x-button>
            </div>
        </section>
    @endif

    {{-- Section 1: Mata Pelajaran & Kursus Aktif (Grid 2 Kolom Seimbang / 1 Kolom Penuh jika 1 Kursus) --}}
    <section class="student-dashboard-section">
        <div class="student-section-header">
            <div>
                <span class="student-section-header__eyebrow">KURIKULUM PEMBELAJARAN</span>
                <h2 class="student-section-header__title">Mata Pelajaran &amp; Kursus Aktif</h2>
            </div>
            <div class="student-section-header__actions">
                <x-badge variant="neutral">{{ $course_cards->count() }} Mata Pelajaran</x-badge>
                <x-button :href="route('student.courses.index')" variant="secondary" size="sm" icon="arrow-right">
                    Semua Kursus
                </x-button>
            </div>
        </div>

        <div class="student-dashboard-courses-grid {{ $course_cards->count() === 1 ? 'student-dashboard-courses-grid--single' : '' }}">
            @forelse ($course_cards as $card)
                @php
                    $crs = $card['course'];
                    $prog = $card['progress'];
                    $grd = $card['grade'];
                    $subjectType = $crs->subject?->subject_type ?? 'general';
                    $subjectVariant = match($subjectType) {
                        'mathematics' => 'primary',
                        'physics' => 'info',
                        'chemistry' => 'warning',
                        'javanese' => 'success',
                        default => 'neutral'
                    };
                    $totalMinutes = $crs->chapters->flatMap->lessons->sum('estimated_duration_minutes');
                    $hours = floor($totalMinutes / 60);
                    $mins = $totalMinutes % 60;
                    $durationLabel = $hours > 0 ? "{$hours}j {$mins}m" : "{$mins} mnt";
                    $rawClassName = $crs->schoolClass?->name ?? 'Umum';
                    $classLabel = str_starts_with(strtolower($rawClassName), 'kelas') ? $rawClassName : 'Kelas ' . $rawClassName;
                @endphp
                <div class="student-course-item student-course-item--{{ $subjectType }}">
                    <div class="student-course-item__header">
                        <div class="student-course-item__title-group">
                            <div class="student-course-item__badge-row">
                                <div class="flex items-center gap-2">
                                    <x-badge :variant="$subjectVariant">{{ $crs->subject?->code ?? 'KURSUS' }}</x-badge>
                                    <span class="text-caption font-bold text-muted">{{ $crs->subject?->name }}</span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <x-badge variant="neutral">{{ $crs->educationLevelLabel() }}</x-badge>
                                    <span class="text-caption font-semibold text-muted">{{ $classLabel }}</span>
                                </div>
                            </div>

                            <h3 class="student-course-item__title">
                                <a href="{{ route('student.courses.show', $crs) }}">
                                    {{ $crs->title }}
                                </a>
                            </h3>
                            <p class="student-course-item__desc">
                                {{ $crs->description }}
                            </p>

                            <div class="student-course-item__chips">
                                <x-badge variant="neutral">⏱️ {{ $durationLabel }}</x-badge>
                                <x-badge variant="neutral">📚 {{ $crs->chapters->count() }} Bab</x-badge>
                                <x-badge variant="neutral">📝 {{ $prog['completed_lessons'] }}/{{ $prog['total_lessons'] }} Subbab</x-badge>
                                @if ($grd)
                                    <x-grade-badge :score="$grd->final_score" :letter="$grd->letter_grade" />
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="student-course-item__footer">
                        <x-progress-bar :value="$prog['percent']" label="Tingkat Ketuntasan Materi" variant="success" />

                        <div class="student-course-item__bottom-row">
                            <div class="student-course-item__instructor">
                                <x-avatar :name="$crs->teacher?->name ?? 'Instruktur'" size="sm" />
                                <span class="truncate">Instruktur: <strong class="text-text font-medium">{{ $crs->teacher?->name ?? '-' }}</strong></span>
                            </div>
                            <x-button :href="route('student.courses.show', $crs)" variant="primary" size="sm" icon="arrow-right" class="shrink-0">
                                {{ $prog['percent'] > 0 ? 'Lanjutkan Belajar' : 'Mulai Belajar' }}
                            </x-button>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-2">
                    <x-empty-state
                        title="Belum Terdaftar pada Kursus Kelas"
                        description="Buka Katalog Kursus Terbuka untuk memilih materi belajar pertama Anda."
                    >
                        <div class="mt-4">
                            <x-button :href="route('student.catalog.index')" variant="primary" icon="compass">
                                Jelajahi Katalog Kursus
                            </x-button>
                        </div>
                    </x-empty-state>
                </div>
            @endforelse
        </div>
    </section>

    {{-- Section 2: Agenda Akademik & Evaluasi Nilai Rapor (Grid 2 Kolom Seimbang 1:1) --}}
    <section class="student-dashboard-section">
        <div class="student-dashboard-split-grid">
            {{-- Kolom Kiri: Agenda & Tenggat Waktu Terdekat --}}
            <div class="student-dashboard-panel">
                <div>
                    <div class="student-panel-header">
                        <h3 class="student-panel-header__title">
                            <i data-lucide="calendar-clock" class="student-panel-header__icon"></i>
                            Agenda &amp; Tenggat Waktu
                        </h3>
                        <span class="student-panel-header__count">
                            {{ $upcoming_assignments->count() + $upcoming_quizzes->count() }} Agenda
                        </span>
                    </div>

                    @if ($upcoming_assignments->isEmpty() && $upcoming_quizzes->isEmpty())
                        <div class="student-panel-empty">
                            <span class="student-panel-empty__icon">
                                <i data-lucide="check-circle" class="w-5 h-5"></i>
                            </span>
                            <p class="student-panel-empty__text">Semua tugas dan kuis telah diselesaikan dengan baik!</p>
                        </div>
                    @else
                        {{-- Sesi Tugas Mendatang --}}
                        @if ($upcoming_assignments->isNotEmpty())
                            <div class="agenda-section">
                                <div class="agenda-section__header">
                                    <span>Tenggat Tugas Terdekat</span>
                                    <span class="text-primary-700 font-bold">{{ $upcoming_assignments->count() }} Tugas</span>
                                </div>
                                <div class="row-list row-list--compact row-list--clean">
                                    @foreach ($upcoming_assignments as $asg)
                                        @php
                                            $isUrgent = $asg->due_at && $asg->due_at->isPast() ? 'danger' : ($asg->due_at && $asg->due_at->diffInDays(now()) <= 1 ? 'warning' : 'neutral');
                                        @endphp
                                        <div class="row-list__item">
                                            <div class="min-w-0 pr-2">
                                                <div class="text-small font-semibold text-text truncate">{{ $asg->title }}</div>
                                                <div class="text-caption text-muted mt-0.5">
                                                    {{ $asg->course?->subject?->name }} &bull;
                                                    <span class="{{ $isUrgent === 'warning' ? 'text-warning font-semibold' : ($isUrgent === 'danger' ? 'text-danger font-semibold' : '') }}">
                                                        {{ $asg->due_at?->format('d M, H:i') }}
                                                    </span>
                                                </div>
                                            </div>
                                            <x-button :href="route('student.assignments.show', $asg)" variant="primary" size="sm">
                                                Kerjakan
                                            </x-button>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        {{-- Sesi Kuis / Ujian Aktif --}}
                        @if ($upcoming_quizzes->isNotEmpty())
                            <div class="agenda-section mt-4">
                                <div class="agenda-section__header">
                                    <span>Sesi Ujian &amp; Kuis Aktif</span>
                                    <span class="text-info font-bold">{{ $upcoming_quizzes->count() }} Sesi</span>
                                </div>
                                <div class="row-list row-list--compact row-list--clean">
                                    @foreach ($upcoming_quizzes as $qz)
                                        <div class="row-list__item">
                                            <div class="min-w-0 pr-2">
                                                <div class="text-small font-semibold text-text truncate">{{ $qz->title }}</div>
                                                <div class="text-caption text-muted mt-0.5">
                                                    {{ $qz->course?->subject?->name }} &bull; {{ $qz->duration_minutes }} Menit
                                                </div>
                                            </div>
                                            <x-button :href="route('student.quizzes.show', $qz)" variant="secondary" size="sm">
                                                Ikuti
                                            </x-button>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endif
                </div>

                <div class="student-panel-footer">
                    <a href="{{ route('student.calendar.index') }}" class="student-panel-footer__link">
                        Buka Kalender Belajar &amp; Agenda Lengkap
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                </div>
            </div>

            {{-- Kolom Kanan: Evaluasi & Nilai Rapor --}}
            <div class="student-dashboard-panel">
                <div>
                    <div class="student-panel-header">
                        <h3 class="student-panel-header__title">
                            <i data-lucide="award" class="student-panel-header__icon"></i>
                            Evaluasi &amp; Nilai Terkini
                        </h3>
                        <span class="student-panel-header__count">{{ $recent_grades->count() }} Mata Pelajaran</span>
                    </div>

                    @if ($recent_grades->isEmpty())
                        <div class="student-panel-empty">
                            <span class="student-panel-empty__icon student-panel-empty__icon--neutral">
                                <i data-lucide="award" class="w-5 h-5"></i>
                            </span>
                            <p class="student-panel-empty__text">Belum ada nilai evaluasi yang diterbitkan oleh guru pengampu.</p>
                        </div>
                    @else
                        <div class="row-list row-list--compact row-list--clean">
                            @foreach ($recent_grades as $rg)
                                <div class="row-list__item">
                                    <div class="min-w-0 pr-2">
                                        <div class="text-small font-semibold text-text truncate">{{ $rg->course?->subject?->name ?? $rg->course?->title }}</div>
                                        <div class="text-caption text-muted mt-0.5">
                                            Rata-rata Tugas: {{ number_format((float) $rg->assignment_avg, 1) }} &bull; Kuis: {{ number_format((float) $rg->quiz_avg, 1) }}
                                        </div>
                                    </div>
                                    <x-grade-badge :score="$rg->final_score" :letter="$rg->letter_grade" />
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="student-panel-footer">
                    <a href="{{ route('student.certificates.index') }}" class="student-panel-footer__link">
                        Lihat Sertifikat &amp; Bukti Capaian Kompetensi
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- Section 3: Pintasan Cepat Alat Belajar (Grid 3 Kolom Simetris & Presisi) --}}
    <section class="student-dashboard-section">
        <div class="student-section-header">
            <div>
                <span class="student-section-header__eyebrow">FASILITAS BELAJAR SISWA</span>
                <h2 class="student-section-header__title">Pintasan Akses Cepat</h2>
            </div>
            <div class="student-section-header__actions">
                <x-badge variant="neutral">3 Layanan Terintegrasi</x-badge>
            </div>
        </div>

        <div class="student-quick-tools-grid">
            <a href="{{ route('student.resources.index') }}" class="student-quick-card student-quick-card--primary">
                <div class="student-quick-card__top">
                    <div class="student-quick-card__icon student-quick-card__icon--primary">
                        <i data-lucide="binary" class="w-5 h-5"></i>
                    </div>
                    <span class="student-quick-card__badge student-quick-card__badge--primary">MIPA &amp; Hanacaraka</span>
                </div>
                <div class="student-quick-card__body">
                    <h4 class="student-quick-card__title">Pustaka Rumus Cepat</h4>
                    <p class="student-quick-card__desc">Ringkasan formula Matematika, Fisika, Kimia, serta Unicode Aksara Jawa terintegrasi.</p>
                </div>
                <div class="student-quick-card__footer">
                    <span class="student-quick-card__meta">
                        <i data-lucide="sparkle" class="w-3.5 h-3.5 text-primary-500"></i>
                        4 Mata Pelajaran
                    </span>
                    <span class="student-quick-card__action">
                        Buka Referensi
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </span>
                </div>
            </a>

            <a href="{{ route('student.calendar.index') }}" class="student-quick-card student-quick-card--info">
                <div class="student-quick-card__top">
                    <div class="student-quick-card__icon student-quick-card__icon--info">
                        <i data-lucide="calendar-days" class="w-5 h-5"></i>
                    </div>
                    <span class="student-quick-card__badge student-quick-card__badge--info">Agenda &amp; Jadwal</span>
                </div>
                <div class="student-quick-card__body">
                    <h4 class="student-quick-card__title">Kalender Akademik</h4>
                    <p class="student-quick-card__desc">Pantau tenggat pengumpulan tugas, agenda ujian aktif, dan jadwal evaluasi belajar.</p>
                </div>
                <div class="student-quick-card__footer">
                    <span class="student-quick-card__meta">
                        <i data-lucide="clock" class="w-3.5 h-3.5 text-info"></i>
                        Sinkron Otomatis
                    </span>
                    <span class="student-quick-card__action">
                        Buka Kalender
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </span>
                </div>
            </a>

            <a href="{{ route('student.certificates.index') }}" class="student-quick-card student-quick-card--success">
                <div class="student-quick-card__top">
                    <div class="student-quick-card__icon student-quick-card__icon--success">
                        <i data-lucide="award" class="w-5 h-5"></i>
                    </div>
                    <span class="student-quick-card__badge student-quick-card__badge--success">Capaian Kompetensi</span>
                </div>
                <div class="student-quick-card__body">
                    <h4 class="student-quick-card__title">Sertifikat Digital</h4>
                    <p class="student-quick-card__desc">Klaim sertifikat kelulusan kursus dan unduh berkas resmi siap cetak format A4.</p>
                </div>
                <div class="student-quick-card__footer">
                    <span class="student-quick-card__meta">
                        <i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-success"></i>
                        Standar Cetak A4
                    </span>
                    <span class="student-quick-card__action">
                        Lihat Sertifikat
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </span>
                </div>
            </a>
        </div>
    </section>

    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/pages/dashboard-student.css') }}?v={{ file_exists(public_path('css/pages/dashboard-student.css')) ? filemtime(public_path('css/pages/dashboard-student.css')) : time() }}">
    @endpush
</x-app-shell>
