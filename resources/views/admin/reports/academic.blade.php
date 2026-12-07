<x-app-shell title="Laporan Akademik & Learning Analytics" :breadcrumbs="[['label' => 'Administrator', 'url' => route('admin.dashboard')], ['label' => 'Laporan Akademik']]">
    <x-page-header
        eyebrow="LEARNING ANALYTICS & REKAPITULASI HASIL BELAJAR"
        title="Laporan Akademik & Analisis Ketuntasan"
        description="Pusat evaluasi akademik terpadu: pantau rekapitulasi nilai peserta didik, perbandingan performa 4 rumpun mata pelajaran, dan diagnostik topik materi."
    >
        <x-slot:actions>
            <x-button type="button" variant="secondary" icon="printer" onclick="window.print()">Cetak Laporan</x-button>
            <x-button :href="route('admin.dashboard')" variant="ghost" icon="layout-dashboard">Dashboard</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-stat-strip :items="[
        ['label' => 'Rata-rata Nilai Platform', 'value' => $stats['average_grade'], 'meta' => 'Skala 0 - 100 • Standar KKM ≥ 75.0'],
        ['label' => 'Tingkat Ketuntasan Materi', 'value' => $stats['completion_rate'] . '%', 'meta' => 'Seluruh modul pembelajaran aktif'],
        ['label' => 'Total Modul & Subbab', 'value' => $stats['lessons'], 'meta' => '4 rumpun kurikulum terintegrasi'],
        ['label' => 'Total Peserta Didik', 'value' => $stats['students'], 'meta' => $stats['classes'] . ' rombongan belajar (SD, SMP, SMA)'],
    ]" />

    <x-tabs :tabs="[
        'grades' => 'Buku Nilai Siswa (' . $grades->total() . ')',
        'subjects' => 'Performa 4 Rumpun Mapel',
        'topics' => 'Diagnostik Ketuntasan Topik (' . count($topicAnalytics) . ')',
    ]" :active="request('tab', 'grades')">

        {{-- TAB 1: BUKU NILAI & REKAPITULASI SISWA --}}
        <div data-tab-panel="grades" class="tabs__panel {{ request('tab', 'grades') === 'grades' ? 'tabs__panel--active' : '' }}">
            <x-section title="Buku Nilai & Rekapitulasi Akademik Siswa" subtitle="Daftar nilai akhir siswa berdasarkan bobot terstandar: Rata-rata Tugas (35%), Kuis/Latihan (30%), dan Ujian Akhir (35%).">
                <x-data-table
                    :headers="['Peserta Didik', 'Jenjang & Rombel', 'Mata Pelajaran', 'Rata Tugas (35%)', 'Rata Kuis (30%)', 'Ujian (35%)', 'Nilai Akhir', 'Status Kelulusan']"
                    :paginator="$grades"
                >
                    <x-slot:filters>
                        <x-filter-bar :action="route('admin.reports.academic')" searchPlaceholder="Cari nama atau email siswa...">
                            <input type="hidden" name="tab" value="grades">

                            <x-select
                                name="education_level"
                                placeholder="Semua Jenjang"
                                :options="[
                                    'sd' => 'Jenjang SD',
                                    'smp' => 'Jenjang SMP',
                                    'sma' => 'Jenjang SMA',
                                ]"
                                :selected="request('education_level')"
                            />

                            <x-select
                                name="subject_id"
                                placeholder="Semua Mata Pelajaran"
                                :options="$subjects->pluck('name', 'id')->toArray()"
                                :selected="request('subject_id')"
                                :searchable="true"
                            />

                            <x-select
                                name="status"
                                placeholder="Semua Status"
                                :options="[
                                    'passed' => 'Tuntas (≥ 75)',
                                    'remedial' => 'Perlu Remedial (< 75)',
                                ]"
                                :selected="request('status')"
                            />
                        </x-filter-bar>
                    </x-slot:filters>

                    @forelse ($grades as $grade)
                        @php
                            $eduLevel = $grade->course?->education_level
                                ?? $grade->student?->education_level
                                ?? ($grade->student?->isStudentSd() ? 'sd' : ($grade->student?->isStudentSmp() ? 'smp' : 'sma'));
                            $levelBadgeVariant = match($eduLevel) {
                                'sd' => 'warning',
                                'smp' => 'info',
                                'sma' => 'primary',
                                default => 'neutral'
                            };
                        @endphp
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <x-avatar :name="$grade->student?->name ?? 'Siswa'" size="sm" />
                                    <div>
                                        <div class="font-semibold text-text">{{ $grade->student?->name }}</div>
                                        <div class="text-caption text-muted">
                                            {{ $grade->student?->email ?? '-' }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="flex items-center gap-2">
                                    <span class="font-medium text-small">Kelas {{ $grade->course?->schoolClass?->name ?? '-' }}</span>
                                    <x-badge :variant="$levelBadgeVariant">{{ strtoupper((string) $eduLevel) }}</x-badge>
                                </div>
                            </td>
                            <td>
                                <div class="font-semibold text-text">{{ $grade->course?->subject?->name }}</div>
                                <div class="text-caption text-muted">{{ $grade->course?->title }}</div>
                            </td>
                            <td>
                                <span class="font-medium">{{ number_format((float) $grade->assignment_avg, 1) }}</span>
                            </td>
                            <td>
                                <span class="font-medium">{{ number_format((float) $grade->quiz_avg, 1) }}</span>
                            </td>
                            <td>
                                <span class="font-medium">{{ number_format((float) $grade->exam_score, 1) }}</span>
                            </td>
                            <td>
                                <x-grade-badge :score="$grade->final_score" :letter="$grade->letter_grade" />
                            </td>
                            <td>
                                <x-badge :variant="$grade->final_score >= 75 ? 'success' : 'danger'">
                                    {{ $grade->final_score >= 75 ? 'Tuntas (Lulus KKM)' : 'Perlu Remedial' }}
                                </x-badge>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <x-empty-state
                                    title="Belum Ada Rekap Nilai"
                                    description="Tidak ditemukan data nilai siswa yang sesuai dengan kriteria pencarian dan filter saat ini."
                                />
                            </td>
                        </tr>
                    @endforelse
                </x-data-table>
            </x-section>
        </div>

        {{-- TAB 2: PERFORMA 4 RUMPUN MATA PELAJARAN --}}
        <div data-tab-panel="subjects" class="tabs__panel {{ request('tab') === 'subjects' ? 'tabs__panel--active' : '' }}">
            <x-section title="Capaian 4 Rumpun Mata Pelajaran (Learning Content Engine)" subtitle="Komparasi terintegrasi kurikulum Matematika, Fisika, Kimia, dan Bahasa Jawa.">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                    <div class="surface-panel flex flex-col gap-1">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-caption text-muted font-semibold uppercase">Matematika</span>
                            <x-badge variant="primary">KaTeX Ready</x-badge>
                        </div>
                        <div class="text-h3 font-bold text-text">Kalkulus & Aljabar</div>
                        <div class="text-caption text-muted">Mendukung pecahan, matriks, limit, turunan & integral.</div>
                    </div>

                    <div class="surface-panel flex flex-col gap-1">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-caption text-muted font-semibold uppercase">Fisika</span>
                            <x-badge variant="info">Satuan SI</x-badge>
                        </div>
                        <div class="text-h3 font-bold text-text">Mekanika & Gelombang</div>
                        <div class="text-caption text-muted">Persamaan gerak, hukum fisika, vektor & konversi satuan.</div>
                    </div>

                    <div class="surface-panel flex flex-col gap-1">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-caption text-muted font-semibold uppercase">Kimia</span>
                            <x-badge variant="warning">mhchem Ready</x-badge>
                        </div>
                        <div class="text-h3 font-bold text-text">Stoikiometri & Reaksi</div>
                        <div class="text-caption text-muted">Penulisan rumus molekul, ion muatan, dan reaksi kimia seimbang.</div>
                    </div>

                    <div class="surface-panel flex flex-col gap-1">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-caption text-muted font-semibold uppercase">Bahasa Jawa</span>
                            <x-badge variant="success">Unicode Aksara</x-badge>
                        </div>
                        <div class="text-h3 font-bold text-text">꧋ꦲꦤꦕꦫꦏ</div>
                        <div class="text-caption text-muted">Sandhangan, pasangan, murda, swara & tingkatan basa krama.</div>
                    </div>
                </div>

                <x-data-table :headers="['Mata Pelajaran & Kode', 'Rumpun Engine', 'Kursus & Modul', 'Bank Soal', 'Rata-rata Nilai', 'Ketuntasan Belajar']">
                    @forelse ($subjectPerformance as $item)
                        <tr>
                            <td>
                                <div class="font-semibold text-text">{{ $item['subject']->name }}</div>
                                <div class="text-caption text-muted">Kode: {{ $item['subject']->code }}</div>
                            </td>
                            <td>
                                @php
                                    $badgeVariant = match($item['subject']->subject_type) {
                                        'mathematics' => 'primary',
                                        'physics' => 'info',
                                        'chemistry' => 'warning',
                                        'javanese' => 'success',
                                        default => 'neutral'
                                    };
                                @endphp
                                <x-badge :variant="$badgeVariant">{{ $item['subject']->typeLabel() }}</x-badge>
                            </td>
                            <td>
                                <div class="font-medium text-small">{{ $item['courses_count'] }} Kursus</div>
                                <div class="text-caption text-muted">{{ $item['lessons_count'] }} Modul Materi</div>
                            </td>
                            <td>
                                <span class="font-medium text-small">{{ $item['questions_count'] }} Butir Soal</span>
                            </td>
                            <td>
                                <x-grade-badge :score="$item['avg_score']" />
                            </td>
                            <td>
                                <div class="w-40">
                                    <x-progress-bar :value="$item['mastery_rate']" :label="$item['mastery_rate'] . '% Tuntas'" variant="success" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-empty-state title="Belum Ada Data Mata Pelajaran" />
                            </td>
                        </tr>
                    @endforelse
                </x-data-table>
            </x-section>
        </div>

        {{-- TAB 3: DIAGNOSTIK KETUNTASAN PER TOPIK --}}
        <div data-tab-panel="topics" class="tabs__panel {{ request('tab') === 'topics' ? 'tabs__panel--active' : '' }}">
            <x-section title="Diagnostik Ketuntasan per Topik & Rekomendasi Remedial" subtitle="Mendeteksi akurasi pemahaman siswa per topik untuk rekomendasi tindak lanjut pengayaan atau remedial.">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @forelse ($topicAnalytics as $topic)
                        @php
                            $isPassed = $topic['accuracy_percent'] >= 75;
                        @endphp
                        <div class="surface-panel flex flex-col justify-between gap-4">
                            <div>
                                <div class="flex items-start justify-between gap-2 mb-2">
                                    <div class="font-semibold text-text text-base leading-snug">
                                        {{ $topic['topic_label'] }}
                                    </div>
                                    <x-badge :variant="$isPassed ? 'success' : 'warning'">
                                        {{ $topic['status'] }}
                                    </x-badge>
                                </div>
                                <div class="text-caption text-muted">
                                    Mata Pelajaran: <span class="font-medium text-text">{{ $topic['subject_name'] ?? 'Umum' }}</span>
                                </div>
                            </div>

                            <div class="flex flex-col gap-2">
                                <x-progress-bar
                                    :value="$topic['accuracy_percent']"
                                    :label="$topic['correct_responses'] . ' dari ' . $topic['total_responses'] . ' Jawaban Benar (' . $topic['accuracy_percent'] . '%)'"
                                    :variant="$isPassed ? 'success' : 'warning'"
                                />

                                <div class="pt-2 border-t border-[var(--border)] flex items-center justify-between text-caption">
                                    <span class="text-muted">Rekomendasi:</span>
                                    <span class="font-semibold {{ $isPassed ? 'text-success' : 'text-warning' }}">
                                        {{ $isPassed ? 'Siap Evaluasi Sumatif' : 'Prioritas Pengayaan Guru' }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full">
                            <x-empty-state
                                title="Belum Ada Data Diagnostik Topik"
                                description="Data diagnostik akan terbentuk secara otomatis seiring aktivitas kuis dan latihan siswa."
                            />
                        </div>
                    @endforelse
                </div>
            </x-section>
        </div>

    </x-tabs>
</x-app-shell>
