<x-app-shell :title="'Katalog Kursus ' . auth()->user()->educationLevelLabel()" :breadcrumbs="[['label' => 'Pelajar', 'url' => route('student.dashboard')], ['label' => 'Katalog Kursus']]">
    <x-page-header
        :eyebrow="'KATALOG KURSUS TERBUKA • ' . strtoupper(auth()->user()->educationLevelLabel())"
        title="Katalog Kursus & Materi Terbuka"
        :description="'Temukan dan ikuti kursus interaktif sesuai jenjang ' . auth()->user()->educationLevelLabel() . '. Pilih materi yang Anda minati dan mulai belajar mandiri secara terstruktur.'"
    >
        <x-slot:actions>
            <x-badge variant="primary">{{ auth()->user()->educationLevelLabel() }}</x-badge>
            <x-button :href="route('student.courses.index')" variant="secondary" icon="book-marked">Kursus Saya</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-stat-strip :items="[
        ['label' => 'Kursus ' . auth()->user()->educationLevelLabel(), 'value' => $courses->total(), 'meta' => 'Materi terbuka aktif'],
        ['label' => 'Bidang Studi', 'value' => $subjects->count(), 'meta' => 'MIPA & Muatan Lokal'],
        ['label' => 'Kursus Terdaftar', 'value' => count($enrolledClassIds), 'meta' => 'Kelas aktif yang Anda ikuti'],
    ]" />

    {{-- Pill Navigasi Cepat Rumpun Mata Pelajaran --}}
    @if ($subjects->isNotEmpty())
        <div class="catalog-subject-pills mb-6">
            <a href="{{ route('student.catalog.index', array_filter(request()->except('subject_id', 'page'))) }}" class="catalog-pill {{ !request('subject_id') ? 'catalog-pill--active' : '' }}">
                Semua Bidang
            </a>
            @foreach ($subjects as $subj)
                @php
                    $icon = match($subj->type) {
                        'mathematics' => '📐',
                        'physics' => '⚡',
                        'chemistry' => '🧪',
                        'javanese' => '📜',
                        default => '📚'
                    };
                @endphp
                <a href="{{ route('student.catalog.index', array_merge(request()->except('page'), ['subject_id' => $subj->id])) }}" class="catalog-pill {{ (string) request('subject_id') === (string) $subj->id ? 'catalog-pill--active' : '' }}">
                    {{ $icon }} {{ $subj->name }}
                </a>
            @endforeach
        </div>
    @endif

    <x-filter-bar :action="route('student.catalog.index')" class="filter-bar--standalone" searchPlaceholder="Cari judul kursus, topik, atau mata pelajaran...">
        <x-select
            name="subject_id"
            placeholder="Semua Mata Pelajaran"
            :options="$subjects->pluck('name', 'id')->toArray()"
            :selected="request('subject_id')"
        />

        @if (! $studentLevel)
            <x-select
                name="education_level"
                placeholder="Semua Tingkat"
                :options="[
                    'sd' => 'Tingkat Dasar (SD)',
                    'smp' => 'Tingkat Menengah (SMP)',
                    'sma' => 'Tingkat Lanjut (SMA)',
                ]"
                :selected="request('education_level')"
            />
        @endif
    </x-filter-bar>

    @if ($courses->isEmpty())
        <x-empty-state
            title="Tidak Ada Kursus Ditemukan"
            description="Belum ada kursus yang tersedia untuk kata kunci pencarian atau filter yang Anda pilih."
        />
    @else
        <div class="student-catalog-grid">
            @foreach ($courses as $course)
                @php
                    $isEnrolled = in_array($course->class_id, (array) $enrolledClassIds, true);
                    $subjectType = $course->subject?->type ?? 'general';
                    $subjectVariant = match($subjectType) {
                        'mathematics' => 'primary',
                        'physics' => 'info',
                        'chemistry' => 'warning',
                        'javanese' => 'success',
                        default => 'neutral'
                    };
                    $totalMinutes = $course->chapters->flatMap->lessons->sum('estimated_duration_minutes');
                    $hours = floor($totalMinutes / 60);
                    $mins = $totalMinutes % 60;
                    $durationLabel = $hours > 0 ? "{$hours}j {$mins}m" : ($mins > 0 ? "{$mins} mnt" : null);
                @endphp
                <div class="student-course-card student-course-card--{{ $subjectType }}">
                    <div>
                        <div class="student-course-card__badge-row">
                            <div class="flex items-center gap-2">
                                <x-badge :variant="$subjectVariant">
                                    {{ $course->subject?->code ?? 'KURSUS' }}
                                </x-badge>
                                <span class="text-caption font-bold text-muted">{{ $course->subject?->name }}</span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                @if ($isEnrolled)
                                    <x-badge variant="success">
                                        <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i>
                                        Terdaftar
                                    </x-badge>
                                @else
                                    <x-badge variant="neutral">{{ $course->educationLevelLabel() }}</x-badge>
                                    <span class="text-caption font-semibold text-muted">Kelas {{ $course->schoolClass?->name ?? 'Umum' }}</span>
                                @endif
                            </div>
                        </div>

                        <h3 class="student-course-card__title student-course-card__title--clamped">
                            <a href="{{ route('student.courses.show', $course) }}" class="hover:text-primary-600 transition-colors">
                                {{ $course->title }}
                            </a>
                        </h3>
                        <p class="student-course-card__desc student-course-card__desc--clamped">
                            {{ $course->description ?: 'Pelajari konsep mendalam, formula interaktif, video pembahasan, dan latihan soal terintegrasi.' }}
                        </p>

                        <div class="student-course-card__stats">
                            @if ($durationLabel)
                                <x-badge variant="neutral">
                                    <i data-lucide="clock" class="w-3.5 h-3.5 mr-1 text-primary-600"></i> {{ $durationLabel }}
                                </x-badge>
                            @endif
                            <x-badge variant="neutral">
                                <i data-lucide="book-open" class="w-3.5 h-3.5 mr-1 text-primary-600"></i> {{ $course->chapters_count }} Bab
                            </x-badge>
                            <x-badge variant="neutral">
                                <i data-lucide="file-text" class="w-3.5 h-3.5 mr-1 text-primary-600"></i> {{ $course->lessons_count }} Subbab
                            </x-badge>
                        </div>
                    </div>

                    <div class="student-course-card__footer">
                        <div class="student-course-card__instructor">
                            <x-avatar :name="$course->teacher?->name ?? 'Instruktur'" size="sm" />
                            <div class="min-w-0">
                                <span class="text-caption text-muted block leading-none mb-1">Pengampu Kursus</span>
                                <strong class="text-small text-text font-semibold truncate block">{{ $course->teacher?->name ?? 'Instruktur' }}</strong>
                            </div>
                        </div>

                        @if ($isEnrolled)
                            <x-button :href="route('student.courses.show', $course)" variant="primary" size="md" icon="arrow-right" class="w-full">
                                Buka Kursus
                            </x-button>
                        @else
                            <form method="POST" action="{{ route('student.catalog.enroll', $course) }}" class="w-full m-0">
                                @csrf
                                <x-button type="submit" variant="secondary" size="md" icon="plus" class="w-full">
                                    Daftar Kursus Ini
                                </x-button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <x-pagination :paginator="$courses" />
    @endif

    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/pages/dashboard-student.css') }}?v={{ file_exists(public_path('css/pages/dashboard-student.css')) ? filemtime(public_path('css/pages/dashboard-student.css')) : time() }}">
    @endpush
</x-app-shell>
