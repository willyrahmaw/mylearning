<x-app-shell title="Kalender Belajar & Agenda" :breadcrumbs="[
    ['label' => 'Siswa', 'url' => route('student.dashboard')],
    ['label' => 'Kalender Belajar'],
]">
    <x-page-header
        eyebrow="JADWAL & MANAJEMEN WAKTU AKADEMIK"
        title="Kalender Belajar & Agenda Akademik"
        description="Pantau seluruh batas waktu (deadline) tugas mandiri, jadwal pembukaan kuis, dan agenda pembelajaran aktif Anda dalam satu tampilan terpadu."
    >
        <x-slot:actions>
            <div class="flex items-center gap-2">
                <x-button :href="route('student.calendar.index', ['month' => now()->format('Y-m')])" variant="secondary" size="sm" icon="calendar">
                    Bulan Ini
                </x-button>
            </div>
        </x-slot:actions>
    </x-page-header>

    <x-stat-strip :items="[
        ['label' => 'Total Agenda Terjadwal', 'value' => $totalAgenda, 'meta' => 'Tugas & Ujian terintegrasi'],
        ['label' => 'Tugas Menunggu', 'value' => $pendingAssignments, 'meta' => 'Perlu segera diselesaikan'],
        ['label' => 'Kuis Siap Dikerjakan', 'value' => $activeQuizzes, 'meta' => 'Evaluasi formatif aktif'],
        ['label' => 'Agenda Tuntas', 'value' => $completedAgenda, 'meta' => $completionPercent . '% telah diselesaikan'],
    ]" />

    <div class="split-layout">
        {{-- Kolom Kiri: Visual Kalender Bulanan & Daftar Agenda --}}
        <div class="split-layout__main">
            {{-- Panel 1: Kalender Bulanan Interaktif --}}
            <div class="surface-panel mb-8">
                <div class="flex flex-wrap items-center justify-between gap-4 pb-4 mb-6 border-b border-border">
                    <div>
                        <span class="text-caption font-bold text-primary-700 tracking-wider uppercase">Tinjauan Jadwal Bulanan</span>
                        <h2 class="text-h2 font-bold text-text mt-1">
                            {{ $currentMonth->translatedFormat('F Y') }}
                        </h2>
                    </div>

                    <div class="flex items-center gap-2">
                        <x-button :href="route('student.calendar.index', ['month' => $prevMonth, 'filter' => $activeFilter])" variant="secondary" size="sm" icon="chevron-left">
                            Bulan Lalu
                        </x-button>
                        <x-button :href="route('student.calendar.index', ['month' => $nextMonth, 'filter' => $activeFilter])" variant="secondary" size="sm" icon="chevron-right">
                            Bulan Depan
                        </x-button>
                    </div>
                </div>

                <div class="calendar-wrapper">
                    {{-- Header Nama Hari --}}
                    <div class="calendar-weekdays">
                        <div>Sen</div>
                        <div>Sel</div>
                        <div>Rab</div>
                        <div>Kam</div>
                        <div>Jum</div>
                        <div>Sab</div>
                        <div>Min</div>
                    </div>

                    {{-- Kisi-kisi Hari Kalender --}}
                    <div class="calendar-grid">
                        @foreach ($calendarDays as $day)
                            @php
                                $isOutside = ! $day['isCurrentMonth'];
                                $isToday = $day['isToday'];
                                $hasEvents = $day['events']->isNotEmpty();
                            @endphp
                            <div class="calendar-day {{ $isOutside ? 'calendar-day--outside' : '' }} {{ $isToday ? 'calendar-day--today' : '' }}">
                                <div class="calendar-day__header">
                                    <span class="calendar-day__number">{{ $day['dayNumber'] }}</span>
                                    @if ($isToday)
                                        <span class="calendar-day__today-pill">Hari ini</span>
                                    @endif
                                </div>

                                @if ($hasEvents)
                                    <div class="calendar-day__events">
                                        @foreach ($day['events']->take(2) as $dev)
                                            <a href="{{ $dev['url'] }}"
                                               class="calendar-event-pill calendar-event-pill--{{ $dev['type'] }}"
                                               title="{{ $dev['title'] }} ({{ $dev['subject'] }})">
                                                {{ $dev['type'] === 'assignment' ? '📝' : '⏱️' }} {{ $dev['title'] }}
                                            </a>
                                        @endforeach
                                        @if ($day['events']->count() > 2)
                                            <span class="text-caption text-muted font-semibold pl-1">
                                                +{{ $day['events']->count() - 2 }} lainnya
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Panel 2: Daftar Detail Agenda & Batas Waktu --}}
            <div class="surface-panel">
                <div class="flex flex-wrap items-center justify-between gap-4 pb-4 mb-6 border-b border-border">
                    <div>
                        <span class="text-caption font-bold text-primary-700 tracking-wider uppercase">Daftar Agenda Akademik</span>
                        <h3 class="text-h3 font-bold text-text mt-1">Kegiatan & Batas Waktu Terjadwal</h3>
                    </div>

                    {{-- Segment Filter Tabs --}}
                    <div class="calendar-filter-tabs">
                        <a href="{{ route('student.calendar.index', ['month' => $currentMonth->format('Y-m'), 'filter' => 'all']) }}"
                           class="calendar-filter-tab {{ $activeFilter === 'all' ? 'calendar-filter-tab--active' : '' }}">
                            Semua Agenda ({{ $totalAgenda }})
                        </a>
                        <a href="{{ route('student.calendar.index', ['month' => $currentMonth->format('Y-m'), 'filter' => 'assignment']) }}"
                           class="calendar-filter-tab {{ $activeFilter === 'assignment' ? 'calendar-filter-tab--active' : '' }}">
                            Tugas Mandiri ({{ $events->where('type', 'assignment')->count() }})
                        </a>
                        <a href="{{ route('student.calendar.index', ['month' => $currentMonth->format('Y-m'), 'filter' => 'quiz']) }}"
                           class="calendar-filter-tab {{ $activeFilter === 'quiz' ? 'calendar-filter-tab--active' : '' }}">
                            Kuis & Ujian ({{ $events->where('type', 'quiz')->count() }})
                        </a>
                        <a href="{{ route('student.calendar.index', ['month' => $currentMonth->format('Y-m'), 'filter' => 'pending']) }}"
                           class="calendar-filter-tab {{ $activeFilter === 'pending' ? 'calendar-filter-tab--active' : '' }}">
                            Belum Selesai ({{ $events->where('is_completed', false)->count() }})
                        </a>
                    </div>
                </div>

                @if ($filteredEvents->isEmpty())
                    <x-empty-state
                        title="Tidak Ada Agenda yang Sesuai"
                        description="Tidak ditemukan jadwal tugas atau kuis untuk kategori filter yang sedang dipilih."
                    />
                @else
                    <div class="flex flex-col gap-4">
                        @foreach ($filteredEvents as $event)
                            <div class="student-agenda-card student-agenda-card--{{ $event['variant'] }}">
                                <div class="flex items-start gap-4 min-w-0 flex-1">
                                    {{-- Apple / Google Calendar Style Date Badge --}}
                                    <div class="calendar-date-badge calendar-date-badge--{{ $event['type'] }}">
                                        <span class="calendar-date-badge__month">
                                            {{ $event['date'] ? $event['date']->translatedFormat('M') : 'AGENDA' }}
                                        </span>
                                        <span class="calendar-date-badge__day">
                                            {{ $event['date'] ? $event['date']->format('d') : '--' }}
                                        </span>
                                    </div>

                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2 mb-1.5">
                                            <x-badge :variant="$event['variant']">{{ $event['status'] }}</x-badge>
                                            <x-badge variant="neutral">{{ $event['type'] === 'assignment' ? 'Tugas Mandiri' : 'Kuis Formatif' }}</x-badge>
                                            <span class="text-caption font-semibold text-muted">{{ $event['subject'] }}</span>
                                        </div>

                                        <h4 class="font-bold text-text text-base leading-snug">
                                            {{ $event['title'] }}
                                        </h4>

                                        <div class="text-caption text-muted mt-2 flex flex-wrap items-center gap-x-4 gap-y-1">
                                            <span>Kursus: <strong class="text-text font-medium">{{ $event['course'] }}</strong></span>
                                            <span>&bull;</span>
                                            <span>Batas Waktu: <strong class="text-text font-semibold">{{ $event['date'] ? $event['date']->translatedFormat('l, d F Y — H:i') : 'Tanpa Batas Waktu' }} WIB</strong></span>
                                        </div>
                                    </div>
                                </div>

                                <div class="shrink-0 pt-1">
                                    <x-button :href="$event['url']" :variant="$event['is_completed'] ? 'secondary' : 'primary'" size="sm" :icon="$event['is_completed'] ? 'check-circle' : 'arrow-right'">
                                        {{ $event['is_completed'] ? 'Lihat Hasil' : 'Buka Aktivitas' }}
                                    </x-button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- Kolom Kanan: Ringkasan & Panduan --}}
        <aside class="split-layout__aside">
            {{-- Panel 1: Progres Penyelesaian Agenda --}}
            <div class="surface-panel mb-6">
                <div class="flex items-center justify-between pb-3 mb-4 border-b border-border">
                    <h3 class="text-h3 font-bold">Progres Penyelesaian</h3>
                    <span class="text-caption font-bold text-primary-700">{{ $completionPercent }}%</span>
                </div>

                <div class="mb-3">
                    <x-progress-bar :value="$completionPercent" :showValue="false" variant="success" />
                </div>
                <p class="text-small text-muted">
                    {{ $completedAgenda }} dari {{ $totalAgenda }} kegiatan akademik aktif telah Anda selesaikan.
                </p>
            </div>

            {{-- Panel 2: Agenda Mendekati Batas Waktu --}}
            <div class="surface-panel mb-6">
                <div class="flex items-center justify-between pb-3 mb-4 border-b border-border">
                    <h3 class="text-h3 font-bold flex items-center gap-2">
                        <i data-lucide="clock" class="w-5 h-5 text-warning"></i>
                        Agenda Mendesak
                    </h3>
                    <span class="text-caption font-semibold text-muted">Batas Dekat</span>
                </div>

                @php
                    $urgentEvents = $events->where('is_completed', false)->take(3);
                @endphp

                @if ($urgentEvents->isEmpty())
                    <p class="text-small text-muted">
                        Semua tugas dan kuis telah diselesaikan dengan baik! Tidak ada batas waktu yang mendesak.
                    </p>
                @else
                    <div class="row-list">
                        @foreach ($urgentEvents as $uev)
                            <div class="row-list__item">
                                <div class="min-w-0 pr-2">
                                    <div class="text-small font-semibold text-text truncate">{{ $uev['title'] }}</div>
                                    <div class="text-caption text-muted mt-0.5">
                                        {{ $uev['subject'] }} &bull; {{ $uev['date'] ? $uev['date']->format('d M, H:i') : '-' }}
                                    </div>
                                </div>
                                <x-button :href="$uev['url']" variant="secondary" size="sm">
                                    Buka
                                </x-button>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Panel 3: Panduan & Keterangan Warna --}}
            <div class="surface-panel">
                <div class="flex items-center justify-between pb-3 mb-4 border-b border-border">
                    <h3 class="text-h3 font-bold flex items-center gap-2">
                        <i data-lucide="info" class="w-5 h-5 text-primary-600"></i>
                        Panduan Kalender
                    </h3>
                </div>

                <div class="flex flex-col gap-3 text-small">
                    <div class="flex items-center gap-2.5">
                        <span class="w-3.5 h-3.5 rounded bg-primary-100 border border-primary-300 shrink-0"></span>
                        <span class="text-muted"><strong>Tugas Mandiri:</strong> Pengumpulan berkas atau teks jawaban.</span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <span class="w-3.5 h-3.5 rounded bg-success/20 border border-success/40 shrink-0"></span>
                        <span class="text-muted"><strong>Kuis Formatif:</strong> Evaluasi online dengan batas waktu ujian.</span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <span class="w-3.5 h-3.5 rounded bg-warning/20 border border-warning/40 shrink-0"></span>
                        <span class="text-muted"><strong>Menunggu Pengerjaan:</strong> Belum diserahkan oleh siswa.</span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <span class="w-3.5 h-3.5 rounded bg-success/40 border border-success shrink-0"></span>
                        <span class="text-muted"><strong>Selesai / Dikumpulkan:</strong> Telah tuntas dikerjakan.</span>
                    </div>
                </div>
            </div>
        </aside>
    </div>
</x-app-shell>
