<x-app-shell title="Mata Pelajaran Saya" :breadcrumbs="[['label' => 'Siswa', 'url' => route('student.dashboard')], ['label' => 'Jelajah Kursus']]">
    {{-- Editorial Page Header --}}
    <x-page-header
        :eyebrow="'JELAJAH KURSUS • ' . strtoupper(auth()->user()->educationLevelLabel())"
        :title="'Eksplorasi Pembelajaran ' . auth()->user()->educationLevelLabel()"
        description="Pelajari materi terstruktur sesuai jenjang Anda dengan modul interaktif, rumus ilmiah, video pembelajaran, dan naskah aksara Jawa."
    >
        <x-slot:actions>
            <x-badge variant="primary">LMS {{ auth()->user()->educationLevelLabel() }}</x-badge>
            <x-button :href="route('student.catalog.index')" variant="secondary" icon="compass">Katalog Terbuka</x-button>
        </x-slot:actions>
    </x-page-header>

    {{-- Filter Bar Rumpun Mata Pelajaran --}}
    <div class="surface-panel p-4 mb-6 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('student.courses.index') }}" class="btn btn--sm {{ !request('subject') ? 'btn--primary' : 'btn--secondary' }}">
                Semua Bidang
            </a>
            <a href="{{ route('student.courses.index', ['subject' => 'MAT']) }}" class="btn btn--sm {{ request('subject') === 'MAT' ? 'btn--primary' : 'btn--secondary' }}">
                📐 Matematika
            </a>
            <a href="{{ route('student.courses.index', ['subject' => 'FIS']) }}" class="btn btn--sm {{ request('subject') === 'FIS' ? 'btn--primary' : 'btn--secondary' }}">
                ⚡ Fisika
            </a>
            <a href="{{ route('student.courses.index', ['subject' => 'KIM']) }}" class="btn btn--sm {{ request('subject') === 'KIM' ? 'btn--primary' : 'btn--secondary' }}">
                🧪 Kimia
            </a>
            <a href="{{ route('student.courses.index', ['subject' => 'BJW']) }}" class="btn btn--sm {{ request('subject') === 'BJW' ? 'btn--primary' : 'btn--secondary' }}">
                📜 Bahasa Jawa
            </a>
        </div>

        <span class="text-caption font-semibold text-muted">
            Menampilkan {{ $courses->total() }} Kursus Terdaftar
        </span>
    </div>

    {{-- Course Cards Grid --}}
    <div class="student-courses-grid">
        @forelse ($courses as $course)
            @php
                $prog = $progressByCourse[$course->id] ?? ['percent' => 0, 'completed_lessons' => 0, 'total_lessons' => 0];
                $totalMinutes = $course->chapters->flatMap->lessons->sum('estimated_duration_minutes');
                $hours = floor($totalMinutes / 60);
                $mins = $totalMinutes % 60;
                $durationLabel = $hours > 0 ? "{$hours} Jam {$mins} Mnt" : "{$mins} Menit";
                $subjectType = $course->subject?->type ?? 'general';
                $subjectVariant = match($subjectType) {
                    'mathematics' => 'primary',
                    'physics' => 'info',
                    'chemistry' => 'warning',
                    'javanese' => 'success',
                    default => 'neutral'
                };
            @endphp
            <div class="student-course-item student-course-item--{{ $subjectType }} flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-3 mb-2.5">
                        <div class="flex items-center gap-2">
                            <x-badge :variant="$subjectVariant">{{ $course->subject?->code }}</x-badge>
                            <span class="text-caption font-bold text-muted">{{ $course->subject?->name }}</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <x-badge variant="neutral">{{ $course->educationLevelLabel() }}</x-badge>
                            <span class="text-caption font-semibold text-muted">Kelas {{ $course->schoolClass?->name }}</span>
                        </div>
                    </div>

                    <h2 class="student-course-card__title student-course-card__title--clamped">
                        <a href="{{ route('student.courses.show', $course) }}">
                            {{ $course->title }}
                        </a>
                    </h2>
                    <p class="student-course-card__desc student-course-card__desc--clamped">
                        {{ $course->description }}
                    </p>

                    <div class="flex flex-wrap items-center gap-2">
                        <x-badge variant="neutral">⏱️ {{ $durationLabel }}</x-badge>
                        <x-badge variant="neutral">📚 {{ $course->chapters_count ?? $course->chapters->count() }} Bab</x-badge>
                        <x-badge variant="neutral">📝 {{ $course->lessons_count ?? $course->chapters->flatMap->lessons->count() }} Subbab</x-badge>
                    </div>
                </div>

                <div class="student-course-item__footer">
                    <x-progress-bar :value="$prog['percent']" label="Progres Belajar" variant="success" />

                    <div class="student-course-item__bottom-row">
                        <div class="student-course-item__instructor">
                            <x-avatar :name="$course->teacher?->name ?? 'Instruktur'" size="sm" />
                            <span class="truncate">Instruktur: <strong class="text-text font-medium">{{ $course->teacher?->name ?? '-' }}</strong></span>
                        </div>
                        <x-button :href="route('student.courses.show', $course)" variant="primary" size="sm" icon="arrow-right" class="shrink-0">
                            {{ $prog['percent'] > 0 ? 'Lanjutkan Belajar' : 'Mulai Belajar' }}
                        </x-button>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-2">
                <x-empty-state title="Belum Ada Kursus yang Cocok" description="Tidak ada kursus yang ditemukan untuk filter yang dipilih." />
            </div>
        @endforelse
    </div>

    <x-pagination :paginator="$courses" />

    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/pages/dashboard-student.css') }}?v={{ file_exists(public_path('css/pages/dashboard-student.css')) ? filemtime(public_path('css/pages/dashboard-student.css')) : time() }}">
    @endpush
</x-app-shell>
