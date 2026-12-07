<x-app-shell title="Teaching Dashboard Guru" :breadcrumbs="[['label' => 'Guru Pengampu'], ['label' => 'Teaching Dashboard']]">
    <x-page-header
        eyebrow="RUANG PENGAJARAN • {{ $active_semester?->academicYear?->name ?? '2026/2027' }}"
        title="Selamat Mengajar, {{ auth()->user()->name }}"
        description="Kelola materi kurikulum, periksa tugas yang masuk, dan pantau perkembangan akademik siswa Anda."
    >
        <x-slot:actions>
            <x-button :href="route('teacher.question-banks.index')" variant="secondary" icon="database">Bank Soal</x-button>
            <x-button :href="route('teacher.courses.index')" variant="primary" icon="book-open">Kelola Kursus & Materi</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-stat-strip :items="[
        ['label' => 'Kursus Diampu', 'value' => $stats['courses_count'], 'meta' => 'Aktif pada semester ini'],
        ['label' => 'Total Siswa', 'value' => $stats['students_count'], 'meta' => 'Terdaftar di kelas Anda'],
        ['label' => 'Perlu Diperiksa', 'value' => $stats['pending_grading'] . ' Tugas', 'meta' => 'Menunggu penilaian & feedback'],
        ['label' => 'Rata-rata Nilai Kelas', 'value' => $stats['avg_course_score'], 'meta' => $stats['active_quizzes'] . ' kuis/ujian aktif'],
    ]" />

    <div class="split-layout">
        <div class="split-layout__main">
            <x-section title="Antrean Pemeriksaan Tugas Siswa" subtitle="Pengumpulan tugas terbaru yang memerlukan pemeriksaan nilai dan pembahasan guru.">
                <div class="queue-list">
                    @forelse ($pending_submissions as $sub)
                        <div class="queue-item">
                            <div>
                                <div class="flex items-center gap-2 mb-1">
                                    <x-badge variant="primary">{{ $sub->assignment?->course?->subject?->code }}</x-badge>
                                    <span class="font-semibold">{{ $sub->assignment?->title }}</span>
                                </div>
                                <div class="text-small text-muted">
                                    Siswa: <strong>{{ $sub->student?->name }}</strong> ({{ $sub->assignment?->course?->schoolClass?->name }}) • Dikumpulkan {{ $sub->submitted_at?->diffForHumans() }}
                                </div>
                            </div>
                            <x-button :href="route('teacher.assignments.show', $sub->assignment_id)" variant="primary" size="sm" icon="check-square">
                                Periksa & Nilai
                            </x-button>
                        </div>
                    @empty
                        <x-empty-state
                            icon="check-circle-2"
                            title="Seluruh Tugas Telah Diperiksa"
                            description="Tidak ada pengumpulan tugas siswa yang menunggu pemeriksaan saat ini."
                        />
                    @endforelse
                </div>
            </x-section>

            <x-section title="Kelas & Mata Pelajaran yang Diampu" subtitle="Kelola struktur bab, subbab, konten multimedia, video YouTube, dan evaluasi.">
                <div class="row-list">
                    @forelse ($courses as $course)
                        <div class="row-list__item">
                            <div>
                                <div class="flex items-center gap-2 mb-1">
                                    <x-badge variant="primary">{{ $course->subject?->code }}</x-badge>
                                    <span class="font-bold">{{ $course->title }}</span>
                                    <x-badge variant="neutral">{{ $course->schoolClass?->name }}</x-badge>
                                </div>
                                <div class="text-small text-muted">
                                    {{ $course->chapters->count() }} Bab • {{ $course->chapters->sum(fn ($c) => $c->lessons->count()) }} Materi • {{ $course->assignments->count() }} Tugas • {{ $course->quizzes->count() }} Kuis
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <x-button :href="route('teacher.courses.show', $course)" variant="secondary" size="sm" icon="folder-kanban">Kelola Materi</x-button>
                            </div>
                        </div>
                    @empty
                        <x-empty-state title="Belum Ada Kursus Diampu" />
                    @endforelse
                </div>
            </x-section>
        </div>

        <aside class="split-layout__aside">
            <div class="surface-panel">
                <div class="flex items-start justify-between gap-2 mb-2">
                    <h3 class="text-h3">Deteksi Siswa Kesulitan</h3>
                    <x-badge variant="warning">Early Warning</x-badge>
                </div>
                <p class="text-small text-muted mb-4">Siswa dengan nilai di bawah KKM (75) yang memerlukan pengayaan.</p>
                <div class="flex flex-col gap-3">
                    @forelse ($at_risk_students as $risk)
                        <div class="at-risk-item">
                            <div class="font-semibold text-text">{{ $risk->student?->name }}</div>
                            <div class="text-caption text-muted">
                                {{ $risk->course?->subject?->name }} ({{ $risk->course?->schoolClass?->name }}) • Nilai Akhir: <strong class="text-text">{{ $risk->final_score }}</strong>
                            </div>
                        </div>
                    @empty
                        <p class="text-small text-muted">Seluruh siswa telah mencapai batas ketuntasan minimal.</p>
                    @endforelse
                </div>
            </div>

            <div class="surface-panel">
                @php
                    $uniqueActiveQuizzes = $active_quizzes->unique(fn ($qz) => $qz->course_id . '|' . $qz->title)->take(5);
                @endphp
                <div class="flex items-center justify-between gap-2 mb-3">
                    <h3 class="text-h3">Kuis &amp; Ujian Aktif</h3>
                    <x-badge variant="neutral">{{ $uniqueActiveQuizzes->count() }} Sesi</x-badge>
                </div>
                <div class="row-list row-list--compact">
                    @forelse ($uniqueActiveQuizzes as $qz)
                        <div class="row-list__item">
                            <div class="min-w-0 flex-1">
                                <div class="text-small font-semibold text-text truncate">{{ $qz->title }}</div>
                                <div class="text-caption text-muted mt-0.5">{{ $qz->course?->schoolClass?->name }} • {{ $qz->attempts_count }} Percobaan</div>
                            </div>
                            <x-button :href="route('teacher.quizzes.show', $qz)" variant="ghost" size="sm" icon="arrow-right" class="shrink-0">Detail</x-button>
                        </div>
                    @empty
                        <p class="text-small text-muted py-3">Belum ada kuis aktif.</p>
                    @endforelse
                </div>
            </div>
        </aside>
    </div>
</x-app-shell>

