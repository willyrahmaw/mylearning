<x-app-shell title="Pengumuman Akademik" :breadcrumbs="[['label' => 'Administrator', 'url' => route('admin.dashboard')], ['label' => 'Pengumuman Akademik']]">
    <x-page-header
        eyebrow="KOMUNIKASI & INFORMASI AKADEMIK"
        title="Pengumuman Akademik Terpadu"
        description="Kelola siaran informasi resmi sekolah untuk seluruh warga sekolah, guru pengampu, peserta didik, atau kelas kursus tertentu."
    >
        <x-slot:actions>
            <x-button type="button" variant="primary" icon="plus" data-modal-open="modal-create-announcement">
                Buat Pengumuman
            </x-button>
        </x-slot:actions>
    </x-page-header>

    @if (isset($stats))
        <x-stat-strip :items="[
            ['label' => 'Total Pengumuman', 'value' => $stats['total'], 'meta' => 'Seluruh siaran tercatat di sistem'],
            ['label' => 'Pengumuman Disematkan', 'value' => $stats['pinned'], 'meta' => 'Prioritas teratas pada portal'],
            ['label' => 'Khusus Peserta Didik', 'value' => $stats['student'], 'meta' => 'Sasaran siswa SD, SMP, & SMA'],
            ['label' => 'Khusus Guru Pengampu', 'value' => $stats['teacher'], 'meta' => 'Instruksi & koordinasi akademik'],
        ]" />
    @endif

    <x-section title="Daftar Pengumuman Sekolah" subtitle="Seluruh siaran pengumuman aktif yang tampil di portal siswa, guru, dan dashboard administrator.">
        <x-data-table
            :headers="[
                ['label' => 'Judul & Ringkasan Pengumuman', 'sortable' => 'title'],
                ['label' => 'Sasaran Penerima', 'sortable' => 'target_role'],
                'Tautan Kursus',
                ['label' => 'Waktu Penerbitan', 'sortable' => 'published_at'],
                'Aksi',
            ]"
            :paginator="$announcements"
        >
            <x-slot:filters>
                <x-filter-bar :action="route('admin.announcements.index')" searchPlaceholder="Cari judul atau isi pengumuman...">
                    <x-select
                        name="target_role"
                        placeholder="Semua Sasaran"
                        :options="[
                            'student' => 'Khusus Siswa',
                            'teacher' => 'Khusus Guru Pengampu',
                            'admin' => 'Internal Administrator'
                        ]"
                        :selected="request('target_role')"
                    />
                </x-filter-bar>
            </x-slot:filters>

            @forelse ($announcements as $ann)
                @php
                    $roleVariant = match($ann->target_role) {
                        'student' => 'success',
                        'teacher' => 'info',
                        'admin' => 'primary',
                        default => 'neutral'
                    };
                @endphp
                <tr>
                    <td>
                        <div class="flex items-center gap-2 mb-1.5">
                            @if ($ann->is_pinned)
                                <x-badge variant="warning">
                                    <i data-lucide="pin" class="w-3 h-3 inline"></i> Disematkan
                                </x-badge>
                            @endif
                            <span class="font-semibold text-text text-base">{{ $ann->title }}</span>
                        </div>
                        <div class="text-caption text-muted max-w-xl">
                            <x-content-renderer :html="$ann->content_html" />
                        </div>
                    </td>
                    <td>
                        <x-badge :variant="$roleVariant">
                            {{ $ann->target_role ? strtoupper($ann->target_role) : 'SEMUA WARGA SEKOLAH' }}
                        </x-badge>
                    </td>
                    <td>
                        @if ($ann->course)
                            <div class="font-medium text-small text-text">{{ $ann->course->title }}</div>
                            <div class="text-caption text-muted">Kelas {{ $ann->course->schoolClass?->name }}</div>
                        @else
                            <x-badge variant="neutral">Global Sekolah</x-badge>
                        @endif
                    </td>
                    <td>
                        <div class="font-medium text-small text-text">{{ $ann->published_at?->format('d M Y, H:i') }}</div>
                        <div class="text-caption text-muted">Oleh: {{ $ann->author?->name ?? 'Administrator' }}</div>
                    </td>
                    <td>
                        @php
                            $annEditPayload = json_encode([
                                'title' => $ann->title,
                                'target_role' => $ann->target_role ?? '',
                                'course_id' => $ann->course_id ?? '',
                                'content_text' => trim(strip_tags($ann->content_html)),
                                'is_pinned' => $ann->is_pinned,
                            ]);
                        @endphp
                        <div class="flex items-center gap-2">
                            <x-button
                                type="button"
                                variant="ghost"
                                size="sm"
                                icon="pencil"
                                data-edit-trigger="modal-edit-announcement"
                                :data-edit-action="route('admin.announcements.update', $ann)"
                                :data-edit-payload="$annEditPayload"
                            >
                                Edit
                            </x-button>

                            <form method="POST" action="{{ route('admin.announcements.destroy', $ann) }}" data-confirm="Hapus pengumuman '{{ $ann->title }}'?">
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
                            title="Belum Ada Pengumuman Akademik"
                            description="Gunakan tombol 'Buat Pengumuman' di atas untuk menyiarkan informasi baru."
                        />
                    </td>
                </tr>
            @endforelse
        </x-data-table>
    </x-section>

    {{-- MODAL TAMBAH PENGUMUMAN --}}
    <x-modal id="modal-create-announcement" title="Buat Pengumuman Akademik Baru">
        <form method="POST" action="{{ route('admin.announcements.store') }}">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <x-input name="title" label="Judul Pengumuman" placeholder="Contoh: Jadwal Simulasi Ujian Akhir Semester..." :required="true" />
                </div>
                <x-select
                    name="target_role"
                    label="Sasaran Penerima"
                    placeholder="Semua Warga Sekolah"
                    :options="[
                        'student' => 'Khusus Peserta Didik (Siswa)',
                        'teacher' => 'Khusus Guru Pengampu',
                        'admin' => 'Internal Administrator'
                    ]"
                />
                <x-select
                    name="course_id"
                    label="Tautkan ke Kursus (Opsional)"
                    placeholder="Pengumuman Global Sekolah"
                    :options="$courses->pluck('title', 'id')->toArray()"
                    :searchable="true"
                />
                <div class="md:col-span-2">
                    <x-textarea
                        name="content_text"
                        label="Isi Pengumuman"
                        placeholder="Tuliskan isi pengumuman lengkap (mendukung rumus matematika, notasi kimia, dan aksara Jawa)..."
                        :rows="4"
                        :required="true"
                    />
                </div>
                <div class="md:col-span-2">
                    <x-checkbox name="is_pinned" label="Sematkan (Pin) di urutan teratas dashboard" />
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 mt-6 pt-4 border-t border-[var(--border)]">
                <x-button type="button" variant="secondary" data-modal-close>Batal</x-button>
                <x-button type="submit" variant="primary" icon="megaphone">Publikasikan Pengumuman</x-button>
            </div>
        </form>
    </x-modal>

    {{-- MODAL EDIT PENGUMUMAN --}}
    <x-modal id="modal-edit-announcement" title="Perbarui Pengumuman Akademik">
        <form method="POST" action="" data-edit-form>
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <x-input name="title" label="Judul Pengumuman" :required="true" />
                </div>
                <x-select
                    name="target_role"
                    label="Sasaran Penerima"
                    placeholder="Semua Warga Sekolah"
                    :options="[
                        'student' => 'Khusus Peserta Didik (Siswa)',
                        'teacher' => 'Khusus Guru Pengampu',
                        'admin' => 'Internal Administrator'
                    ]"
                />
                <x-select
                    name="course_id"
                    label="Tautkan ke Kursus (Opsional)"
                    placeholder="Pengumuman Global Sekolah"
                    :options="$courses->pluck('title', 'id')->toArray()"
                    :searchable="true"
                />
                <div class="md:col-span-2">
                    <x-textarea name="content_text" label="Isi Pengumuman" :rows="4" :required="true" />
                </div>
                <div class="md:col-span-2">
                    <x-checkbox name="is_pinned" label="Sematkan (Pin) di urutan teratas" />
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 mt-6 pt-4 border-t border-[var(--border)]">
                <x-button type="button" variant="secondary" data-modal-close>Batal</x-button>
                <x-button type="submit" variant="primary" icon="save">Simpan Perubahan</x-button>
            </div>
        </form>
    </x-modal>

    @push('scripts')
        <script src="{{ asset('js/pages/admin-management.js') }}" defer></script>
    @endpush
</x-app-shell>
