<x-app-shell title="Manajemen Kelas & Rombel" :breadcrumbs="[['label' => 'Administrator', 'url' => route('admin.dashboard')], ['label' => 'Kelas & Rombel']]">
    <x-page-header
        eyebrow="MANAJEMEN AKADEMIK & ROMBONGAN BELAJAR"
        title="Kelas & Rombongan Belajar"
        description="Kelola daftar kelas dan program belajar jenjang SD, SMP, SMA, penetapan wali kelas, kapasitas kursi, serta pemantauan enrollment."
    >
        <x-slot:actions>
            <x-button type="button" variant="primary" icon="plus" data-modal-open="modal-create-class">
                Tambah Kelas
            </x-button>
        </x-slot:actions>
    </x-page-header>

    @if (isset($stats))
        <x-stat-strip :items="[
            ['label' => 'Total Rombel Kelas', 'value' => $stats['total'], 'meta' => 'Seluruh kelas terdaftar'],
            ['label' => 'Jenjang SD (Kelas 1-6)', 'value' => $stats['sd'], 'meta' => 'Sekolah Dasar'],
            ['label' => 'Jenjang SMP (Kelas 7-9)', 'value' => $stats['smp'], 'meta' => 'Sekolah Menengah Pertama'],
            ['label' => 'Jenjang SMA (Kelas 10-12)', 'value' => $stats['sma'], 'meta' => 'Sekolah Menengah Atas'],
        ]" />
    @endif

    <x-section title="Direktori Kelas & Rombongan Belajar" subtitle="Kelola seluruh kelas, tingkat jenjang, kuota kapasitas siswa, dan guru wali kelas.">
        <x-data-table
            :headers="[
                ['label' => 'Nama Kelas / Program', 'sortable' => 'name'],
                ['label' => 'Jenjang & Tingkat', 'sortable' => 'grade_level'],
                'Wali Kelas / Mentor',
                ['label' => 'Kapasitas & Enrollment', 'sortable' => 'capacity'],
                'Aksi',
            ]"
            :paginator="$classes"
        >
            <x-slot:filters>
                <x-filter-bar :action="route('admin.classes.index')" searchPlaceholder="Cari nama kelas atau mentor...">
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
                        name="grade_level"
                        placeholder="Semua Tingkat / Kelas"
                        :options="[
                            '1' => 'Kelas 1 SD', '2' => 'Kelas 2 SD', '3' => 'Kelas 3 SD', '4' => 'Kelas 4 SD', '5' => 'Kelas 5 SD', '6' => 'Kelas 6 SD',
                            '7' => 'Kelas 7 SMP', '8' => 'Kelas 8 SMP', '9' => 'Kelas 9 SMP',
                            '10' => 'Kelas 10 SMA', '11' => 'Kelas 11 SMA', '12' => 'Kelas 12 SMA',
                        ]"
                        :selected="request('grade_level')"
                    />
                </x-filter-bar>
            </x-slot:filters>

            @forelse ($classes as $cls)
                @php
                    $eduLevel = $cls->education_level ?? $cls->educationLevel();
                    $badgeVariant = match($eduLevel) {
                        'sd' => 'warning',
                        'smp' => 'info',
                        'sma' => 'primary',
                        default => 'neutral'
                    };
                @endphp
                <tr>
                    <td>
                        <div class="font-semibold text-text text-base">{{ $cls->name }}</div>
                        <div class="text-caption text-muted">Kapasitas Maksimal: {{ $cls->capacity }} Kursi</div>
                    </td>
                    <td>
                        <div class="flex items-center gap-1.5">
                            <x-badge :variant="$badgeVariant">{{ $cls->educationLevelLabel() }}</x-badge>
                            <x-badge variant="neutral">Kelas {{ $cls->grade_level }}</x-badge>
                        </div>
                    </td>
                    <td>
                        @if ($cls->homeroomTeacher)
                            <div class="flex items-center gap-2">
                                <x-avatar :name="$cls->homeroomTeacher->name" size="sm" />
                                <div>
                                    <div class="font-medium text-text">{{ $cls->homeroomTeacher->name }}</div>
                                    <div class="text-caption text-muted">{{ $cls->homeroomTeacher->email }}</div>
                                </div>
                            </div>
                        @else
                            <span class="text-caption text-muted italic">Belum ditentukan</span>
                        @endif
                    </td>
                    <td>
                        <div class="font-medium text-small text-text">
                            {{ $cls->enrollments_count }} / {{ $cls->capacity }} Peserta Ter-enrol
                        </div>
                        <div class="text-caption text-muted">
                            {{ $cls->courses_count }} Kursus Pembelajaran Aktif
                        </div>
                    </td>
                    <td>
                        @php
                            $classEditPayload = json_encode([
                                'name' => $cls->name,
                                'grade_level' => $cls->grade_level,
                                'education_level' => $cls->education_level ?? $cls->educationLevel(),
                                'homeroom_teacher_id' => $cls->homeroom_teacher_id ?? '',
                                'capacity' => $cls->capacity,
                            ]);
                        @endphp
                        <div class="flex items-center gap-2">
                            <x-button
                                type="button"
                                variant="ghost"
                                size="sm"
                                icon="pencil"
                                data-edit-trigger="modal-edit-class"
                                :data-edit-action="route('admin.classes.update', $cls)"
                                :data-edit-payload="$classEditPayload"
                            >
                                Edit
                            </x-button>

                            <form method="POST" action="{{ route('admin.classes.destroy', $cls) }}" data-confirm="Hapus kelas {{ $cls->name }}?">
                                @csrf
                                @method('DELETE')
                                <x-button type="submit" variant="ghost" size="sm" icon="trash-2">Hapus</x-button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">
                        <x-empty-state
                            title="Belum Ada Kelas"
                            description="Gunakan tombol 'Tambah Kelas' di atas untuk membuat rombongan belajar baru."
                        />
                    </td>
                </tr>
            @endforelse
        </x-data-table>
    </x-section>

    {{-- MODAL TAMBAH KELAS --}}
    <x-modal id="modal-create-class" title="Tambah Kelas / Rombongan Belajar Baru">
        <form method="POST" action="{{ route('admin.classes.store') }}">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <x-input name="name" label="Nama Kelas / Program Belajar" placeholder="Contoh: XI MIPA 2 atau Kelas 4 SD Amanah" :required="true" />
                </div>
                <x-select
                    name="education_level"
                    label="Jenjang Pendidikan"
                    :options="[
                        'sd' => 'SD (Sekolah Dasar)',
                        'smp' => 'SMP (Sekolah Menengah Pertama)',
                        'sma' => 'SMA (Sekolah Menengah Atas)'
                    ]"
                    selected="sma"
                    :required="true"
                />
                <x-select
                    name="grade_level"
                    label="Tingkat / Kelas"
                    :options="[
                        '1' => 'Kelas 1 SD', '2' => 'Kelas 2 SD', '3' => 'Kelas 3 SD', '4' => 'Kelas 4 SD', '5' => 'Kelas 5 SD', '6' => 'Kelas 6 SD',
                        '7' => 'Kelas 7 SMP', '8' => 'Kelas 8 SMP', '9' => 'Kelas 9 SMP',
                        '10' => 'Kelas 10 SMA', '11' => 'Kelas 11 SMA', '12' => 'Kelas 12 SMA',
                    ]"
                    selected="11"
                    :required="true"
                />
                <x-input name="capacity" type="number" label="Kapasitas Maksimal Peserta" value="36" :required="true" />
                <x-select
                    name="homeroom_teacher_id"
                    label="Wali Kelas / Mentor Pendamping"
                    placeholder="-- Pilih Guru / Mentor --"
                    :options="$teachers->pluck('name', 'id')->toArray()"
                    :searchable="true"
                />
            </div>

            <div class="flex items-center justify-end gap-3 mt-6 pt-4 border-t border-[var(--border)]">
                <x-button type="button" variant="secondary" data-modal-close>Batal</x-button>
                <x-button type="submit" variant="primary" icon="plus">Simpan Kelas</x-button>
            </div>
        </form>
    </x-modal>

    {{-- MODAL EDIT KELAS --}}
    <x-modal id="modal-edit-class" title="Edit Data Kelas / Program">
        <form method="POST" action="" data-edit-form>
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <x-input name="name" label="Nama Kelas / Program Belajar" :required="true" />
                </div>
                <x-select
                    name="education_level"
                    label="Jenjang Pendidikan"
                    :options="[
                        'sd' => 'SD (Sekolah Dasar)',
                        'smp' => 'SMP (Sekolah Menengah Pertama)',
                        'sma' => 'SMA (Sekolah Menengah Atas)'
                    ]"
                    :required="true"
                />
                <x-select
                    name="grade_level"
                    label="Tingkat / Kelas"
                    :options="[
                        '1' => 'Kelas 1 SD', '2' => 'Kelas 2 SD', '3' => 'Kelas 3 SD', '4' => 'Kelas 4 SD', '5' => 'Kelas 5 SD', '6' => 'Kelas 6 SD',
                        '7' => 'Kelas 7 SMP', '8' => 'Kelas 8 SMP', '9' => 'Kelas 9 SMP',
                        '10' => 'Kelas 10 SMA', '11' => 'Kelas 11 SMA', '12' => 'Kelas 12 SMA',
                    ]"
                    :required="true"
                />
                <x-input name="capacity" type="number" label="Kapasitas Maksimal Peserta" :required="true" />
                <x-select
                    name="homeroom_teacher_id"
                    label="Wali Kelas / Mentor Pendamping"
                    placeholder="-- Pilih Guru / Mentor --"
                    :options="$teachers->pluck('name', 'id')->toArray()"
                    :searchable="true"
                />
            </div>

            <div class="flex items-center justify-end gap-3 mt-6 pt-4 border-t border-[var(--border)]">
                <x-button type="button" variant="secondary" data-modal-close>Batal</x-button>
                <x-button type="submit" variant="primary" icon="save">Perbarui Kelas</x-button>
            </div>
        </form>
    </x-modal>

    @push('scripts')
        <script src="{{ asset('js/pages/admin-management.js') }}" defer></script>
    @endpush
</x-app-shell>
