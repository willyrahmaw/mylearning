<x-app-shell title="Manajemen Tugas Siswa" :breadcrumbs="[['label' => 'Guru', 'url' => route('teacher.dashboard')], ['label' => 'Tugas & Pengumpulan']]">
    <x-page-header
        eyebrow="PENILAIAN & TUGAS"
        title="Manajemen Tugas & Pemeriksaan Pengumpulan"
        description="Buat tugas untuk mata pelajaran yang Anda ampu serta periksa hasil kerja siswa."
    >
        <x-slot:actions>
            <x-button type="button" variant="primary" icon="plus" data-modal-open="modal-create-assignment">
                Buat Tugas Baru
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <x-data-table
        :headers="[
            ['label' => 'Judul Tugas', 'sortable' => 'title'],
            'Kursus & Kelas',
            ['label' => 'Batas Waktu', 'sortable' => 'due_at'],
            'Pengumpulan',
            ['label' => 'Skor Maks', 'sortable' => 'max_score'],
            'Aksi',
        ]"
        :paginator="$assignments"
    >
        <x-slot:filters>
            <x-filter-bar :action="route('teacher.assignments.index')" searchPlaceholder="Cari judul tugas..." />
        </x-slot:filters>

        @forelse ($assignments as $asg)
            <tr>
                <td>
                    <div class="font-semibold">{{ $asg->title }}</div>
                    <div class="text-caption text-muted">{{ $asg->course?->subject?->name }}</div>
                </td>
                <td><x-badge variant="primary">{{ $asg->course?->schoolClass?->name }}</x-badge></td>
                <td class="text-small">{{ $asg->due_at?->format('d M Y, H:i') }}</td>
                <td><x-badge variant="info">{{ $asg->submissions_count }} Dikumpulkan</x-badge></td>
                <td>{{ number_format((float) $asg->max_score, 0) }}</td>
                <td>
                    <div class="flex items-center gap-2">
                        <x-button :href="route('teacher.assignments.show', $asg)" variant="primary" size="sm" icon="check-square">
                            Periksa ({{ $asg->submissions_count }})
                        </x-button>
                        <form method="POST" action="{{ route('teacher.assignments.destroy', $asg) }}" data-confirm="Hapus tugas '{{ $asg->title }}'?">
                            @csrf
                            @method('DELETE')
                            <x-button type="submit" variant="ghost" size="sm" icon="trash-2">Hapus</x-button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6">
                    <x-empty-state title="Belum Ada Tugas" description="Klik tombol 'Buat Tugas Baru' di kanan atas untuk menerbitkan tugas." />
                </td>
            </tr>
        @endforelse
    </x-data-table>

    <x-modal id="modal-create-assignment" title="Buat Tugas Baru" size="lg">
        <form method="POST" action="{{ route('teacher.assignments.store') }}" enctype="multipart/form-data">
            @csrf
            <x-select
                name="course_id"
                label="Pilih Kursus & Kelas"
                :options="$courses->mapWithKeys(fn ($c) => [$c->id => ($c->subject?->code . ' — ' . $c->title)])->toArray()"
                :selected="request('course_id')"
                :required="true"
            />
            <x-input name="title" label="Judul Tugas" placeholder="Contoh: Tugas Analisis Reaksi Redoks" :required="true" />
            <div class="form-grid form-grid--2">
                <x-input name="max_score" type="number" label="Nilai Maksimal" value="100" :required="true" />
                <x-input name="due_at" type="datetime-local" label="Tenggat Pengumpulan" :value="now()->addDays(5)->format('Y-m-d\TH:i')" :required="true" />
            </div>
            <div class="mb-4">
                <x-content-editor
                    name="instructions_text"
                    jsonName="instructions_json"
                    :subjectContext="auth()->user()?->primarySubjectType() ?? 'general'"
                    label="Instruksi & Soal Tugas (Mendukung Formula, Persamaan Reaksi & Aksara Jawa)"
                    :rows="4"
                    :compact="true"
                />
            </div>
            <div class="form-grid form-grid--2 mb-4">
                <div>
                    <div class="form-label mb-2">Jenis Pengumpulan yang Diizinkan</div>
                    <div class="flex flex-col gap-2">
                        <label class="form-check">
                            <input type="checkbox" name="submission_types[]" value="rich_text" checked>
                            <span>Jawaban Teks Terstruktur & Formula</span>
                        </label>
                        <label class="form-check">
                            <input type="checkbox" name="submission_types[]" value="file" checked>
                            <span>Lampiran Berkas (PDF, DOCX, Gambar)</span>
                        </label>
                    </div>
                </div>
                <div>
                    <div class="form-label mb-2">Kebijakan Tenggat Waktu</div>
                    <input type="hidden" name="allow_late_submission" value="0">
                    <x-checkbox name="allow_late_submission" :checked="true" label="Izinkan pengumpulan terlambat (ditandai Terlambat)" />
                </div>
            </div>
            <x-file-upload name="attachment" label="Lampiran Soal / Modul Referensi (Opsional — PDF, DOCX, Gambar)" />
            <div class="flex justify-end gap-2 mt-4">
                <x-button type="button" variant="secondary" data-modal-close>Batal</x-button>
                <x-button type="submit" variant="primary" icon="plus">Terbitkan Tugas</x-button>
            </div>
        </form>
    </x-modal>
</x-app-shell>
