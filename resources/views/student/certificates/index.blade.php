<x-app-shell title="Sertifikat & Pencapaian" :breadcrumbs="[['label' => 'Pelajar', 'url' => route('student.dashboard')], ['label' => 'Sertifikat & Pencapaian']]">
    <x-page-header
        eyebrow="PRESTASI & KELULUSAN KURSUS"
        title="Sertifikat Digital & Rekap Pencapaian"
        description="Dokumentasikan bukti penguasaan materi pembelajaran digital Anda. Sertifikat resmi kelulusan dapat dicetak atau disimpan dalam format PDF setelah Anda menyelesaikan 100% seluruh materi pembelajaran kursus."
    />

    <x-section title="Daftar Sertifikat Kursus" subtitle="Pantau kemajuan belajar dan klaim sertifikat kelulusan resmi Anda (Syarat: Wajib 100% tuntas).">
        @if ($certificates->isEmpty())
            <x-empty-state
                title="Belum Ada Kursus yang Diikuti"
                description="Buka menu Katalog Kursus Terbuka untuk mendaftar materi pertama Anda dan mulai kumpulkan sertifikat kompetensi."
            >
                <div class="mt-4">
                    <x-button :href="route('student.catalog.index')" variant="primary" icon="compass">
                        Jelajahi Katalog Kursus
                    </x-button>
                </div>
            </x-empty-state>
        @else
            <div class="certificate-cards-grid">
                @foreach ($certificates as $item)
                    @php
                        $c = $item['course'];
                        $eligible = $item['is_eligible'];
                    @endphp
                    <div class="certificate-preview-card {{ $eligible ? 'certificate-preview-card--eligible' : 'certificate-preview-card--locked' }}">
                        <div>
                            <div class="flex items-center justify-between gap-3 mb-3">
                                <x-badge :variant="$eligible ? 'success' : 'neutral'">
                                    <i data-lucide="{{ $eligible ? 'award' : 'lock' }}" class="w-3.5 h-3.5 mr-1"></i>
                                    {{ $eligible ? 'Siap Dicetak (100% Tuntas)' : 'Terkunci (Belum 100%)' }}
                                </x-badge>
                                <span class="text-caption text-muted font-mono">{{ $item['cert_number'] }}</span>
                            </div>

                            <h3 class="text-h3 font-bold text-text mb-2">{{ $c->title }}</h3>
                            <p class="text-small text-muted mb-4">
                                Mata Pelajaran: <span class="font-medium text-text">{{ $c->subject?->name }}</span> &bull; Instruktur: <span class="font-medium text-text">{{ $c->teacher?->name }}</span>
                            </p>

                            <div class="certificate-preview-card__progress-box">
                                <x-progress-bar :value="$item['progress']" label="Progres Ketuntasan Materi" :variant="$eligible ? 'success' : 'primary'" />
                                <div class="flex items-center justify-between text-caption text-muted mt-2">
                                    <span>{{ $item['completed_lessons'] }} dari {{ $item['total_lessons'] }} pelajaran tuntas ({{ $item['progress'] }}%)</span>
                                    @if ($item['grade'])
                                        <span class="font-semibold text-text">Nilai Akhir: {{ number_format((float) $item['grade']->final_score, 1) }} ({{ $item['grade']->letter_grade }})</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div>
                            @if ($eligible)
                                <x-button :href="route('student.certificates.show', $c)" variant="primary" icon="printer" class="w-full">
                                    Buka & Cetak Sertifikat Resmi
                                </x-button>
                            @else
                                <div class="flex flex-col gap-3">
                                    <div class="certificate-lock-notice">
                                        <i data-lucide="alert-circle" class="certificate-lock-notice__icon"></i>
                                        <span>Belum dapat dicetak. Selesaikan seluruh materi ({{ $item['completed_lessons'] }}/{{ $item['total_lessons'] }} tuntas, {{ $item['progress'] }}%) untuk membuka hak cetak.</span>
                                    </div>
                                    <x-button :href="route('student.courses.show', $c)" variant="secondary" icon="arrow-right" class="w-full">
                                        Lanjutkan Belajar Materi Kursus Ini
                                    </x-button>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-section>

    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/pages/dashboard-student.css') }}?v={{ file_exists(public_path('css/pages/dashboard-student.css')) ? filemtime(public_path('css/pages/dashboard-student.css')) : time() }}">
    @endpush
</x-app-shell>
