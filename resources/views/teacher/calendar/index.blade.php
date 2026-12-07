<x-app-shell title="Agenda & Jadwal Mengajar" :breadcrumbs="[['label' => 'Instruktur', 'url' => route('teacher.dashboard')], ['label' => 'Agenda & Jadwal Mengajar']]">
    <x-page-header
        eyebrow="MANAJEMEN PENGAJARAN"
        title="Agenda Evaluasi & Jadwal Belajar"
        description="Pantau batas waktu tugas yang diberikan kepada pelajar, jadwal ujian aktif, dan jumlah partisipasi pengumpulan peserta."
    />

    <x-stat-strip :items="[
        ['label' => 'Total Agenda Terjadwal', 'value' => $events->count(), 'meta' => 'Tugas & Ujian aktif'],
        ['label' => 'Tugas Diberikan', 'value' => $events->where('type', 'assignment')->count(), 'meta' => 'Memiliki batas waktu pengumpulan'],
        ['label' => 'Ujian / Kuis Terjadwal', 'value' => $events->where('type', 'quiz')->count(), 'meta' => 'Sesi evaluasi interaktif'],
    ]" />

    <x-section title="Daftar Jadwal Mengajar Terdekat" subtitle="Urutan agenda pembelajaran yang sedang berjalan.">
        @if ($events->isEmpty())
            <x-empty-state
                title="Belum Ada Agenda Evaluasi"
                description="Buat tugas atau jadwalkan kuis baru melalui menu Penilaian untuk menambahkan agenda bagi peserta didik."
            />
        @else
            <div class="flex flex-col gap-4">
                @foreach ($events as $event)
                    <div class="student-agenda-card">
                        <div class="flex items-start gap-4">
                            <div class="student-agenda-card__icon {{ $event['type'] === 'assignment' ? 'student-agenda-card__icon--assignment' : 'student-agenda-card__icon--quiz' }}">
                                <i data-lucide="{{ $event['type'] === 'assignment' ? 'file-check-2' : 'timer' }}" class="w-6 h-6"></i>
                            </div>
                            <div>
                                <div class="flex items-center gap-2 mb-1">
                                    <x-badge variant="{{ $event['type'] === 'assignment' ? 'primary' : 'info' }}">
                                        {{ $event['type'] === 'assignment' ? 'Tugas Terstruktur' : 'Kuis / Ujian' }}
                                    </x-badge>
                                    <span class="text-caption text-muted font-medium">{{ $event['count_label'] }}</span>
                                </div>
                                <h4 class="font-bold text-text text-base">{{ $event['title'] }}</h4>
                                <div class="text-caption text-muted mt-1">
                                    Kursus: <span class="font-medium text-text">{{ $event['course'] }}</span> &bull;
                                    Sasaran: <span class="font-medium text-text">{{ $event['class'] }}</span> &bull;
                                    Waktu: <span class="font-semibold text-text">{{ $event['date'] ? $event['date']->translatedFormat('l, d F Y - H:i') : 'Tanpa Batas Waktu' }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="shrink-0 flex items-center gap-2">
                            <x-button :href="$event['url']" variant="secondary" size="sm" icon="eye">
                                Kelola Aktivitas
                            </x-button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-section>
</x-app-shell>

