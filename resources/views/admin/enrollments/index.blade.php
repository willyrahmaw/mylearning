<x-app-shell title="Enrollment Siswa & Penugasan Guru" :breadcrumbs="[['label' => 'Administrator', 'url' => route('admin.dashboard')], ['label' => 'Enrollment & Pengampu']]">
    <x-page-header
        eyebrow="PENEMPATAN AKADEMIK & PENUGASAN"
        title="Enrollment Siswa & Penugasan Guru Pengampu"
        description="Kelola penempatan peserta didik ke dalam rombongan belajar serta atur penugasan guru pengampu untuk setiap mata pelajaran."
    >
        <x-slot:actions>
            <x-button type="button" variant="primary" icon="user-plus" data-modal-open="modal-enroll-student">
                Enrol Siswa Baru
            </x-button>
            <x-button type="button" variant="secondary" icon="briefcase" data-modal-open="modal-assign-teacher">
                Tugaskan Guru
            </x-button>
        </x-slot:actions>
    </x-page-header>

    @if (isset($stats))
        <x-stat-strip :items="[
            ['label' => 'Total Siswa Ter-enrol', 'value' => $stats['total_enrollments'], 'meta' => 'Peserta terhubung ke rombel aktif'],
            ['label' => 'Penugasan Guru Pengampu', 'value' => $stats['total_teacher_subjects'], 'meta' => 'Guru aktif mengampu mata pelajaran'],
            ['label' => 'Rombongan Belajar', 'value' => $stats['total_classes'], 'meta' => 'Kelas jenjang SD, SMP, & SMA'],
            ['label' => 'Mata Pelajaran Aktif', 'value' => $stats['total_subjects'], 'meta' => 'Kurikulum terintegrasi platform'],
        ]" />
    @endif

    <x-tabs :tabs="[
        'students' => 'Enrollment Siswa (' . $enrollments->total() . ')',
        'teachers' => 'Penugasan Guru Pengampu (' . count($teacherSubjects) . ')',
    ]" :active="request('tab', 'students')">

        {{-- TAB 1: ENROLLMENT SISWA --}}
        <div data-tab-panel="students" class="tabs__panel {{ request('tab', 'students') === 'students' ? 'tabs__panel--active' : '' }}">
            <x-section title="Daftar Siswa Terdaftar di Kelas" subtitle="Peserta dapat mengakses seluruh materi, video, latihan, dan evaluasi pada rombongan belajar yang terdaftar.">
                <x-data-table
                    :headers="['Peserta Didik', 'Email Akun', 'Jenjang & Rombel', 'Status Belajar', 'Aksi']"
                    :paginator="$enrollments"
                >
                    <x-slot:filters>
                        <x-filter-bar :action="route('admin.enrollments.index')" searchPlaceholder="Cari nama peserta atau email...">
                            <input type="hidden" name="tab" value="students">

                            <x-select
                                name="class_id"
                                placeholder="Semua Kelas"
                                :options="$classes->pluck('name', 'id')->toArray()"
                                :selected="request('class_id')"
                            />
                        </x-filter-bar>
                    </x-slot:filters>

                    @forelse ($enrollments as $enr)
                        @php
                            $eduLevel = $enr->schoolClass?->education_level
                                ?? $enr->student?->education_level
                                ?? ($enr->student?->isStudentSd() ? 'sd' : ($enr->student?->isStudentSmp() ? 'smp' : 'sma'));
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
                                    <x-avatar :name="$enr->student?->name ?? 'Siswa'" size="sm" />
                                    <div>
                                        <div class="font-semibold text-text">{{ $enr->student?->name }}</div>
                                        <div class="text-caption text-muted">{{ $enr->student?->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="text-caption text-muted">{{ $enr->student?->email ?: '-' }}</span></td>
                            <td>
                                <div class="flex items-center gap-2">
                                    <span class="font-medium text-small">Kelas {{ $enr->schoolClass?->name }}</span>
                                    <x-badge :variant="$levelBadgeVariant">{{ strtoupper((string) $eduLevel) }}</x-badge>
                                </div>
                            </td>
                            <td>
                                <x-badge variant="success">{{ strtoupper($enr->status) }}</x-badge>
                            </td>
                            <td>
                                <form method="POST" action="{{ route('admin.enrollments.destroy', $enr) }}" data-confirm="Batalkan enrollment {{ $enr->student?->name }} dari kelas {{ $enr->schoolClass?->name }}?">
                                    @csrf
                                    @method('DELETE')
                                    <x-button type="submit" variant="ghost" size="sm" icon="trash-2">Cabut</x-button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-empty-state
                                    title="Belum Ada Enrollment Peserta"
                                    description="Gunakan tombol 'Enrol Siswa Baru' di atas untuk mendaftarkan siswa ke dalam kelas."
                                />
                            </td>
                        </tr>
                    @endforelse
                </x-data-table>
            </x-section>
        </div>

        {{-- TAB 2: PENUGASAN GURU PENGAMPU --}}
        <div data-tab-panel="teachers" class="tabs__panel {{ request('tab') === 'teachers' ? 'tabs__panel--active' : '' }}">
            <x-section title="Penugasan Guru / Mentor Pengampu Mata Pelajaran" subtitle="Otomatis menyinkronkan hak akses pengelolaan modul materi, bank soal, dan evaluasi siswa untuk kelas terkait.">
                <x-data-table :headers="['Mata Pelajaran & Kode', 'Rumpun Engine', 'Rombongan Belajar / Kelas', 'Guru Pengampu', 'Aksi']">
                    @forelse ($teacherSubjects as $ts)
                        @php
                            $badgeVariant = match($ts->subject?->subject_type) {
                                'mathematics' => 'primary',
                                'physics' => 'info',
                                'chemistry' => 'warning',
                                'javanese' => 'success',
                                default => 'neutral'
                            };
                        @endphp
                        <tr>
                            <td>
                                <div class="font-semibold text-text">{{ $ts->subject?->name }}</div>
                                <div class="text-caption text-muted">Kode: {{ $ts->subject?->code }}</div>
                            </td>
                            <td>
                                <x-badge :variant="$badgeVariant">{{ $ts->subject?->typeLabel() }}</x-badge>
                            </td>
                            <td>
                                <x-badge variant="neutral">Kelas {{ $ts->schoolClass?->name }}</x-badge>
                            </td>
                            <td>
                                <div class="flex items-center gap-3">
                                    <x-avatar :name="$ts->teacher?->name ?? 'Guru'" size="sm" />
                                    <div>
                                        <div class="font-semibold text-text">{{ $ts->teacher?->name }}</div>
                                        <div class="text-caption text-muted">{{ $ts->teacher?->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <form method="POST" action="{{ route('admin.enrollments.destroy-teacher', $ts) }}" data-confirm="Hapus penugasan guru {{ $ts->teacher?->name }} dari mata pelajaran {{ $ts->subject?->name }}?">
                                    @csrf
                                    @method('DELETE')
                                    <x-button type="submit" variant="ghost" size="sm" icon="trash-2">Hapus</x-button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-empty-state
                                    title="Belum Ada Penugasan Guru"
                                    description="Gunakan tombol 'Tugaskan Guru' di atas untuk mengaitkan guru ke mata pelajaran dan kelas."
                                />
                            </td>
                        </tr>
                    @endforelse
                </x-data-table>
            </x-section>
        </div>

    </x-tabs>

    {{-- MODAL ENROLL SISWA --}}
    <x-modal id="modal-enroll-student" title="Daftarkan Siswa ke Kelas (Enrollment)">
        <form method="POST" action="{{ route('admin.enrollments.store') }}">
            @csrf
            <div class="flex flex-col gap-4">
                <x-select
                    name="student_id"
                    label="Pilih Peserta / Siswa"
                    :options="$students->mapWithKeys(fn($s) => [$s->id => $s->name . ' (' . ($s->email ?: strtoupper($s->education_level ?? 'Siswa')) . ')'])->toArray()"
                    placeholder="-- Pilih Peserta Didik --"
                    :required="true"
                    :searchable="true"
                />

                <x-select
                    name="class_id"
                    label="Pilih Kelas / Rombongan Belajar"
                    :options="$classes->pluck('name', 'id')->toArray()"
                    placeholder="-- Pilih Kelas --"
                    :required="true"
                    :searchable="true"
                />
            </div>

            <div class="flex items-center justify-end gap-3 mt-6 pt-4 border-t border-[var(--border)]">
                <x-button type="button" variant="secondary" data-modal-close>Batal</x-button>
                <x-button type="submit" variant="primary" icon="user-plus">Enrol Siswa</x-button>
            </div>
        </form>
    </x-modal>

    {{-- MODAL TUGASKAN GURU --}}
    <x-modal id="modal-assign-teacher" title="Tugaskan Guru Pengampu Mata Pelajaran">
        <form method="POST" action="{{ route('admin.enrollments.assign-teacher') }}">
            @csrf
            <div class="flex flex-col gap-4">
                <x-select
                    name="teacher_id"
                    label="Pilih Guru / Mentor"
                    :options="$teachers->pluck('name', 'id')->toArray()"
                    placeholder="-- Pilih Guru Pengampu --"
                    :required="true"
                    :searchable="true"
                />

                <x-select
                    name="subject_id"
                    label="Pilih Mata Pelajaran"
                    :options="$subjects->mapWithKeys(fn($sub) => [$sub->id => $sub->code . ' — ' . $sub->name])->toArray()"
                    placeholder="-- Pilih Mata Pelajaran --"
                    :required="true"
                    :searchable="true"
                />

                <x-select
                    name="class_id"
                    label="Pilih Kelas / Program"
                    :options="$classes->pluck('name', 'id')->toArray()"
                    placeholder="-- Pilih Kelas --"
                    :required="true"
                    :searchable="true"
                />
            </div>

            <div class="flex items-center justify-end gap-3 mt-6 pt-4 border-t border-[var(--border)]">
                <x-button type="button" variant="secondary" data-modal-close>Batal</x-button>
                <x-button type="submit" variant="primary" icon="briefcase">Simpan Penugasan Guru</x-button>
            </div>
        </form>
    </x-modal>

    @push('scripts')
        <script src="{{ asset('js/pages/admin-management.js') }}" defer></script>
    @endpush
</x-app-shell>
