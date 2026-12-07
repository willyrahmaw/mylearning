<x-app-shell title="Mata Pelajaran & Learning Engine" :breadcrumbs="[['label' => 'Administrator', 'url' => route('admin.dashboard')], ['label' => 'Mata Pelajaran']]">
    <x-page-header
        eyebrow="KURIKULUM & LEARNING CONTENT ENGINE"
        title="Mata Pelajaran Terintegrasi"
        description="Kelola kurikulum mata pelajaran Matematika, Fisika, Kimia, dan Bahasa Jawa beserta preset formula, simbol sains, dan aksara Unicode."
    >
        <x-slot:actions>
            <x-button type="button" variant="primary" icon="plus" data-modal-open="modal-create-subject">
                Tambah Mata Pelajaran
            </x-button>
        </x-slot:actions>
    </x-page-header>

    @if (isset($stats))
        <x-stat-strip :items="[
            ['label' => 'Total Mata Pelajaran', 'value' => $stats['total'], 'meta' => 'Kurikulum terdaftar di platform'],
            ['label' => 'Matematika & Fisika', 'value' => $stats['math_physics'], 'meta' => 'KaTeX Kalkulus & Satuan SI'],
            ['label' => 'Kimia Stoikiometri', 'value' => $stats['chemistry'], 'meta' => 'Formula mhchem & Reaksi'],
            ['label' => 'Bahasa & Aksara Jawa', 'value' => $stats['javanese'], 'meta' => 'Unicode Hanacaraka & Krama'],
        ]" />
    @endif

    <x-section title="Direktori Mata Pelajaran Platform" subtitle="Daftar mata pelajaran beserta konfigurasi preset editor rumus/aksara, kursus, dan bank soal terkait.">
        <x-data-table
            :headers="[
                ['label' => 'Kode', 'sortable' => 'code'],
                ['label' => 'Nama Mata Pelajaran', 'sortable' => 'name'],
                ['label' => 'Preset Engine', 'sortable' => 'subject_type'],
                'Jenjang',
                'Kursus & Bank Soal',
                'Status',
                'Aksi',
            ]"
            :paginator="$subjects"
        >
            <x-slot:filters>
                <x-filter-bar :action="route('admin.subjects.index')" searchPlaceholder="Cari kode atau nama mata pelajaran...">
                    <x-select
                        name="subject_type"
                        placeholder="Semua Rumpun Engine"
                        :options="[
                            'mathematics' => 'Matematika (KaTeX)',
                            'physics' => 'Fisika (KaTeX & SI)',
                            'chemistry' => 'Kimia (mhchem)',
                            'javanese' => 'Bahasa Jawa (Unicode)',
                            'general' => 'Umum',
                        ]"
                        :selected="request('subject_type')"
                    />

                    <x-select
                        name="education_level"
                        placeholder="Semua Jenjang"
                        :options="[
                            'all' => 'Semua Jenjang (Fleksibel)',
                            'sd' => 'Jenjang SD',
                            'smp' => 'Jenjang SMP',
                            'sma' => 'Jenjang SMA',
                        ]"
                        :selected="request('education_level')"
                    />
                </x-filter-bar>
            </x-slot:filters>

            @forelse ($subjects as $sub)
                @php
                    $badgeVariant = match($sub->subject_type) {
                        'mathematics' => 'primary',
                        'physics' => 'info',
                        'chemistry' => 'warning',
                        'javanese' => 'success',
                        default => 'neutral'
                    };
                    $eduBadgeVariant = match($sub->education_level) {
                        'sd' => 'warning',
                        'smp' => 'info',
                        'sma' => 'primary',
                        default => 'neutral'
                    };
                @endphp
                <tr>
                    <td><code>{{ $sub->code }}</code></td>
                    <td>
                        <div class="font-semibold text-text">{{ $sub->name }}</div>
                        <div class="text-caption text-muted">{{ $sub->description ?: 'Tidak ada deskripsi kurikulum.' }}</div>
                    </td>
                    <td>
                        <x-badge :variant="$badgeVariant">{{ $sub->typeLabel() }}</x-badge>
                    </td>
                    <td>
                        <x-badge :variant="$eduBadgeVariant">
                            {{ $sub->education_level ? strtoupper($sub->education_level) : 'SEMUA' }}
                        </x-badge>
                    </td>
                    <td>
                        <div class="font-medium text-small">{{ $sub->courses_count }} Kursus</div>
                        <div class="text-caption text-muted">{{ $sub->questions_count }} Butir Soal</div>
                    </td>
                    <td>
                        <x-badge :variant="$sub->is_active ? 'success' : 'neutral'">
                            {{ $sub->is_active ? 'Aktif' : 'Nonaktif' }}
                        </x-badge>
                    </td>
                    <td>
                        @php
                            $subjectEditPayload = json_encode([
                                'code' => $sub->code,
                                'name' => $sub->name,
                                'subject_type' => $sub->subject_type,
                                'education_level' => $sub->education_level ?? 'all',
                                'description' => $sub->description ?? '',
                                'is_active' => $sub->is_active,
                            ]);
                        @endphp
                        <div class="flex items-center gap-2">
                            <x-button
                                type="button"
                                variant="ghost"
                                size="sm"
                                icon="pencil"
                                data-edit-trigger="modal-edit-subject"
                                :data-edit-action="route('admin.subjects.update', $sub)"
                                :data-edit-payload="$subjectEditPayload"
                            >
                                Edit
                            </x-button>

                            <form method="POST" action="{{ route('admin.subjects.destroy', $sub) }}" data-confirm="Hapus mata pelajaran {{ $sub->name }}?">
                                @csrf
                                @method('DELETE')
                                <x-button type="submit" variant="ghost" size="sm" icon="trash-2">Hapus</x-button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">
                        <x-empty-state
                            title="Belum Ada Mata Pelajaran"
                            description="Gunakan tombol 'Tambah Mata Pelajaran' di atas untuk menambahkan kurikulum baru."
                        />
                    </td>
                </tr>
            @endforelse
        </x-data-table>
    </x-section>

    {{-- MODAL TAMBAH MATA PELAJARAN --}}
    <x-modal id="modal-create-subject" title="Tambah Mata Pelajaran Baru">
        <form method="POST" action="{{ route('admin.subjects.store') }}">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-input name="code" label="Kode Mata Pelajaran" placeholder="Contoh: MAT, FIS, KIM, BJW" :required="true" />
                <x-input name="name" label="Nama Mata Pelajaran" placeholder="Contoh: Kimia Stoikiometri SMA" :required="true" />
                <x-select
                    name="subject_type"
                    label="Mode Learning Content Engine"
                    :options="[
                        'mathematics' => 'Matematika (KaTeX Kalkulus & Matriks)',
                        'physics' => 'Fisika (Rumus Vektor & Satuan SI)',
                        'chemistry' => 'Kimia (mhchem Reaksi & Senyawa)',
                        'javanese' => 'Bahasa Jawa (Unicode Hanacaraka & Krama)',
                        'general' => 'Umum',
                    ]"
                    :required="true"
                />
                <x-select
                    name="education_level"
                    label="Target Jenjang Pendidikan"
                    :options="[
                        'all' => 'Semua Jenjang (Fleksibel)',
                        'sd' => 'Jenjang SD (Sekolah Dasar)',
                        'smp' => 'Jenjang SMP (Sekolah Menengah Pertama)',
                        'sma' => 'Jenjang SMA (Sekolah Menengah Atas)',
                    ]"
                    selected="all"
                />
                <div class="md:col-span-2">
                    <x-textarea name="description" label="Deskripsi Singkat Kurikulum" placeholder="Jelaskan ringkasan materi atau tujuan pembelajaran mata pelajaran ini..." :rows="3" />
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 mt-6 pt-4 border-t border-[var(--border)]">
                <x-button type="button" variant="secondary" data-modal-close>Batal</x-button>
                <x-button type="submit" variant="primary" icon="plus">Simpan Mata Pelajaran</x-button>
            </div>
        </form>
    </x-modal>

    {{-- MODAL EDIT MATA PELAJARAN --}}
    <x-modal id="modal-edit-subject" title="Edit Mata Pelajaran">
        <form method="POST" action="" data-edit-form>
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-input name="code" label="Kode Mata Pelajaran" :required="true" />
                <x-input name="name" label="Nama Mata Pelajaran" :required="true" />
                <x-select
                    name="subject_type"
                    label="Mode Learning Content Engine"
                    :options="[
                        'mathematics' => 'Matematika (KaTeX Kalkulus & Matriks)',
                        'physics' => 'Fisika (Rumus Vektor & Satuan SI)',
                        'chemistry' => 'Kimia (mhchem Reaksi & Senyawa)',
                        'javanese' => 'Bahasa Jawa (Unicode Hanacaraka & Krama)',
                        'general' => 'Umum',
                    ]"
                    :required="true"
                />
                <x-select
                    name="education_level"
                    label="Target Jenjang Pendidikan"
                    :options="[
                        'all' => 'Semua Jenjang (Fleksibel)',
                        'sd' => 'Jenjang SD (Sekolah Dasar)',
                        'smp' => 'Jenjang SMP (Sekolah Menengah Pertama)',
                        'sma' => 'Jenjang SMA (Sekolah Menengah Atas)',
                    ]"
                />
                <div class="md:col-span-2">
                    <x-textarea name="description" label="Deskripsi Singkat Kurikulum" :rows="3" />
                </div>
                <div class="md:col-span-2">
                    <x-checkbox name="is_active" label="Mata Pelajaran Aktif" :checked="true" />
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 mt-6 pt-4 border-t border-[var(--border)]">
                <x-button type="button" variant="secondary" data-modal-close>Batal</x-button>
                <x-button type="submit" variant="primary" icon="save">Perbarui Mata Pelajaran</x-button>
            </div>
        </form>
    </x-modal>

    @push('scripts')
        <script src="{{ asset('js/pages/admin-management.js') }}" defer></script>
    @endpush
</x-app-shell>
