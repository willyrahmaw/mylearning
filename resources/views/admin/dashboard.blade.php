<x-app-shell title="Dashboard Eksekutif Administrator" :breadcrumbs="[['label' => 'Administrator'], ['label' => 'Dashboard Eksekutif']]">
    <x-page-header
        eyebrow="IKHTISAR EKSEKUTIF • DIGITAL LEARNING PLATFORM"
        title="Operasional Akademik & Pembelajaran Digital"
        description="Pusat kendali eksekutif untuk memantau keterlaksanaan kurikulum 4 mata pelajaran, keterlibatan guru & siswa, serta status operasional pembelajaran."
    >
        <x-slot:actions>
            <x-button :href="route('admin.reports.academic')" variant="secondary" icon="bar-chart-3">Laporan Akademik</x-button>
            <x-button :href="route('admin.users.index')" variant="primary" icon="user-plus">Kelola Pengguna</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-stat-strip :items="[
        ['label' => 'Siswa Aktif', 'value' => $stats['students'], 'meta' => 'Peserta belajar SD, SMP, & SMA'],
        ['label' => 'Guru Pengampu', 'value' => $stats['teachers'], 'meta' => 'Matematika, Fisika, Kimia & B. Jawa'],
        ['label' => 'Kelas & Kursus', 'value' => $stats['classes'] . ' / ' . $stats['courses'], 'meta' => $stats['lessons'] . ' modul materi terpublikasi'],
        ['label' => 'Tingkat Ketuntasan', 'value' => $stats['completion_rate'] . '%', 'meta' => 'Rata-rata nilai platform: ' . $stats['average_grade']],
    ]" />

    <x-tabs :tabs="[
        'curriculum' => 'Capaian 4 Mata Pelajaran',
        'monitoring' => 'Monitoring & Aktivitas Belajar',
        'governance' => 'Pusat Tata Kelola & Sistem',
    ]" :active="request('tab', 'curriculum')">

        {{-- TAB 1: CAPAIAN 4 MAPEL INTI --}}
        <div data-tab-panel="curriculum" class="tabs__panel {{ request('tab', 'curriculum') === 'curriculum' ? 'tabs__panel--active' : '' }}">
            <x-section title="Capaian 4 Mata Pelajaran Inti" subtitle="Perbandingan jumlah kursus, modul pembelajaran, bank soal, nilai rata-rata, dan tingkat ketuntasan kurikulum.">
                <div class="admin-engine-grid">
                    <div class="admin-engine-card admin-engine-card--mathematics">
                        <div class="admin-engine-card__top">
                            <span class="admin-engine-card__eyebrow">Matematika Lanjut</span>
                            <x-badge variant="primary">Formula &amp; Grafik</x-badge>
                        </div>
                        <div class="admin-engine-card__title">Kalkulus &amp; Aljabar</div>
                        <div class="admin-engine-card__desc">Persamaan limit, turunan, integral &amp; aljabar matriks.</div>
                    </div>

                    <div class="admin-engine-card admin-engine-card--physics">
                        <div class="admin-engine-card__top">
                            <span class="admin-engine-card__eyebrow">Fisika Terapan</span>
                            <x-badge variant="info">Satuan SI</x-badge>
                        </div>
                        <div class="admin-engine-card__title">Mekanika &amp; Gaya</div>
                        <div class="admin-engine-card__desc">Hukum Newton, vektor, usaha &amp; konversi besaran satuan.</div>
                    </div>

                    <div class="admin-engine-card admin-engine-card--chemistry">
                        <div class="admin-engine-card__top">
                            <span class="admin-engine-card__eyebrow">Kimia Stoikiometri</span>
                            <x-badge variant="warning">Reaksi Kimia</x-badge>
                        </div>
                        <div class="admin-engine-card__title">Reaksi &amp; Mol</div>
                        <div class="admin-engine-card__desc">Persamaan reaksi setara, muatan ion, dan rumus molekul.</div>
                    </div>

                    <div class="admin-engine-card admin-engine-card--javanese">
                        <div class="admin-engine-card__top">
                            <span class="admin-engine-card__eyebrow">Bahasa &amp; Sastra Jawa</span>
                            <x-badge variant="success">Aksara Jawa</x-badge>
                        </div>
                        <div class="admin-engine-card__title jv-text" lang="jv">꧋ꦲꦤꦕꦫꦏ</div>
                        <div class="admin-engine-card__desc">Sandhangan, pasangan, murda, swara &amp; unggah-ungguh basa.</div>
                    </div>
                </div>

                <x-data-table :headers="['Kode & Mata Pelajaran', 'Bidang Studi', 'Kursus / Materi', 'Bank Soal', 'Rata-rata Nilai', 'Ketuntasan Belajar']">
                    @foreach ($subject_performance as $item)
                        @php
                            $badgeVariant = match($item['subject']->subject_type) {
                                'mathematics' => 'primary',
                                'physics' => 'info',
                                'chemistry' => 'warning',
                                'javanese' => 'success',
                                default => 'neutral'
                            };
                        @endphp
                        <tr>
                            <td>
                                <div class="font-semibold text-text">{{ $item['subject']->name }}</div>
                                <div class="text-caption text-muted">Kode: {{ $item['subject']->code }}</div>
                            </td>
                            <td>
                                <x-badge :variant="$badgeVariant">{{ $item['subject']->typeLabel() }}</x-badge>
                            </td>
                            <td>
                                <div class="font-medium text-small text-text">{{ $item['courses_count'] }} Kursus</div>
                                <div class="text-caption text-muted">{{ $item['lessons_count'] }} Modul Materi</div>
                            </td>
                            <td>
                                <span class="font-medium text-small text-text">{{ $item['questions_count'] }} Butir Soal</span>
                            </td>
                            <td>
                                <x-grade-badge :score="$item['avg_score']" />
                            </td>
                            <td>
                                <div class="w-44">
                                    <x-progress-bar :value="$item['mastery_rate']" :label="$item['mastery_rate'] . '% Tuntas'" variant="success" />
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-data-table>
            </x-section>
        </div>

        {{-- TAB 2: MONITORING & AKTIVITAS SISWA --}}
        <div data-tab-panel="monitoring" class="tabs__panel {{ request('tab') === 'monitoring' ? 'tabs__panel--active' : '' }}">
            <x-section title="Log Aktivitas Pembelajaran Terkini" subtitle="Catatan interaksi pengerjaan materi pembelajaran, pengumpulan tugas, dan kuis secara waktu nyata.">
                <div class="surface-panel flex flex-col gap-4">
                    <div class="activity-feed">
                        @forelse ($recent_activities as $log)
                            @php
                                $userRole = $log->user?->role?->slug ?? 'student';
                                $roleVariant = match($userRole) {
                                    'admin' => 'primary',
                                    'teacher' => 'info',
                                    default => 'success'
                                };
                            @endphp
                            <div class="activity-feed__item">
                                <x-avatar :name="$log->user?->name ?? 'Sistem'" size="sm" />
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2 mb-0.5">
                                        <span class="text-small font-semibold text-text truncate">{{ $log->user?->name ?? 'Sistem LMS' }}</span>
                                        <x-badge :variant="$roleVariant">{{ $log->user?->role?->name ?? 'Sistem' }}</x-badge>
                                    </div>
                                    <div class="text-caption text-muted">
                                        Aksi: <code class="font-semibold text-text">{{ $log->action }}</code>
                                        @if ($log->course)
                                            • Kursus: <span class="font-medium text-text">{{ $log->course->title }}</span>
                                        @endif
                                        • {{ $log->created_at?->diffForHumans() }}
                                    </div>
                                </div>
                            </div>
                        @empty
                            <p class="text-small text-muted py-6 text-center">Belum ada aktivitas pembelajaran tercatat pada sistem.</p>
                        @endforelse
                    </div>

                    <div class="pt-4 border-t border-[var(--border)] flex items-center justify-between">
                        <span class="text-caption text-muted">Menampilkan 8 aktivitas pembelajaran terbaru.</span>
                        <x-button :href="route('admin.monitoring.activity')" variant="secondary" size="sm" icon="arrow-right">
                            Buka Seluruh Monitoring Aktivitas
                        </x-button>
                    </div>
                </div>
            </x-section>
        </div>

        {{-- TAB 3: PUSAT TATA KELOLA & SISTEM --}}
        <div data-tab-panel="governance" class="tabs__panel {{ request('tab') === 'governance' ? 'tabs__panel--active' : '' }}">
            <x-section title="Pusat Tata Kelola Akademik & Administrasi" subtitle="Pintasan administrasi kurikulum, penempatan rombel, dan evaluasi hasil belajar.">
                <div class="admin-governance-grid">
                    <div class="surface-panel flex flex-col justify-between gap-3">
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <span class="font-semibold text-text text-base">Kelas & Rombongan Belajar</span>
                                <x-badge variant="primary">SD / SMP / SMA</x-badge>
                            </div>
                            <p class="text-small text-muted">Kelola kapasitas siswa, tingkat kelas, dan penugasan wali kelas pendamping.</p>
                        </div>
                        <x-button :href="route('admin.classes.index')" variant="secondary" size="sm" icon="arrow-right">
                            Kelola Kelas
                        </x-button>
                    </div>

                    <div class="surface-panel flex flex-col justify-between gap-3">
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <span class="font-semibold text-text text-base">Kurikulum & Mata Pelajaran</span>
                                <x-badge variant="info">4 Rumpun</x-badge>
                            </div>
                            <p class="text-small text-muted">Atur kurikulum dan materi Matematika, Fisika, Kimia, serta Bahasa &amp; Aksara Jawa.</p>
                        </div>
                        <x-button :href="route('admin.subjects.index')" variant="secondary" size="sm" icon="arrow-right">
                            Kelola Mata Pelajaran
                        </x-button>
                    </div>

                    <div class="surface-panel flex flex-col justify-between gap-3">
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <span class="font-semibold text-text text-base">Enrollment & Pengampu</span>
                                <x-badge variant="success">Penempatan</x-badge>
                            </div>
                            <p class="text-small text-muted">Daftarkan siswa ke rombongan belajar dan tugaskan guru pengampu mata pelajaran.</p>
                        </div>
                        <x-button :href="route('admin.enrollments.index')" variant="secondary" size="sm" icon="arrow-right">
                            Kelola Enrollment
                        </x-button>
                    </div>

                    <div class="surface-panel flex flex-col justify-between gap-3">
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <span class="font-semibold text-text text-base">Buku Nilai & Analitik</span>
                                <x-badge variant="neutral">Evaluasi</x-badge>
                            </div>
                            <p class="text-small text-muted">Rekapitulasi nilai tugas (35%), kuis (30%), dan ujian akhir (35%) secara terpadu.</p>
                        </div>
                        <x-button :href="route('admin.reports.academic')" variant="secondary" size="sm" icon="arrow-right">
                            Buka Laporan Nilai
                        </x-button>
                    </div>

                    <div class="surface-panel flex flex-col justify-between gap-3">
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <span class="font-semibold text-text text-base">Pengumuman Akademik</span>
                                <x-badge variant="warning">Broadcast</x-badge>
                            </div>
                            <p class="text-small text-muted">Siarkan informasi penting dan jadwal akademik ke seluruh guru dan peserta didik.</p>
                        </div>
                        <x-button :href="route('admin.announcements.index')" variant="secondary" size="sm" icon="arrow-right">
                            Kelola Pengumuman
                        </x-button>
                    </div>

                    <div class="surface-panel flex flex-col justify-between gap-3">
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <span class="font-semibold text-text text-base">Pengaturan Platform</span>
                                <x-badge variant="primary">Konfigurasi</x-badge>
                            </div>
                            <p class="text-small text-muted">Atur identitas sekolah, branding platform, kontak dukungan, dan pendaftaran mandiri.</p>
                        </div>
                        <x-button :href="route('admin.settings.index')" variant="secondary" size="sm" icon="settings">
                            Buka Pengaturan
                        </x-button>
                    </div>
                </div>
            </x-section>
        </div>

    </x-tabs>
</x-app-shell>
