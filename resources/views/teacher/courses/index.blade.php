<x-app-shell title="Kursus & Materi Ajar" :breadcrumbs="[['label' => 'Guru', 'url' => route('teacher.dashboard')], ['label' => 'Kursus & Materi']]">
    <x-page-header
        eyebrow="MANAJEMEN KURIKULUM & MATERI AJAR"
        title="Kursus & Mata Pelajaran yang Diampu"
        description="Pilih kursus kelas untuk menyusun Bab dan Subbab Materi, atau klik Buat Kursus Kelas Baru untuk memulai kelas baru."
    >
        <x-slot:actions>
            <x-button type="button" variant="primary" icon="plus" data-modal-open="modal-create-course">
                Buat Kursus Kelas Baru
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <x-data-table
        :headers="[
            ['label' => 'Kursus & Mata Pelajaran', 'sortable' => 'title'],
            'Kelas / Program',
            'Struktur Materi',
            'Evaluasi',
            ['label' => 'Status', 'sortable' => 'status'],
            'Aksi Kurikulum',
        ]"
        :paginator="$courses"
    >
        <x-slot:filters>
            <x-filter-bar :action="route('teacher.courses.index')" searchPlaceholder="Cari judul kursus, mata pelajaran, atau kelas...">
                <x-select
                    name="subject_id"
                    placeholder="Semua Mata Pelajaran"
                    :options="$subjects->pluck('name', 'id')->toArray()"
                    :selected="request('subject_id')"
                    data-auto-submit
                />
                <x-select
                    name="class_id"
                    placeholder="Semua Kelas"
                    :options="$classes->pluck('name', 'id')->toArray()"
                    :selected="request('class_id')"
                    data-auto-submit
                />
            </x-filter-bar>
        </x-slot:filters>

        @forelse ($courses as $course)
            @php
                $objectivesText = is_array($course->learning_objectives) ? implode(PHP_EOL, $course->learning_objectives) : '';
                $courseEditPayload = json_encode([
                    'subject_id' => $course->subject_id,
                    'class_id' => $course->class_id,
                    'title' => $course->title,
                    'description' => $course->description ?? '',
                    'learning_objectives' => $objectivesText,
                    'status' => $course->status,
                ]);
            @endphp
            <tr>
                <td>
                    <div class="flex items-center gap-2">
                        <x-badge variant="primary">{{ $course->subject?->code }}</x-badge>
                        <a href="{{ route('teacher.courses.show', $course) }}" class="font-semibold hover:text-primary-600">
                            {{ $course->title }}
                        </a>
                    </div>
                    <div class="text-caption text-muted mt-1">{{ $course->subject?->typeLabel() }}</div>
                </td>
                <td><x-badge variant="neutral">{{ $course->schoolClass?->name }}</x-badge></td>
                <td>
                    <span class="font-semibold">{{ $course->chapters_count }} Bab</span> • {{ $course->lessons_count }} Materi
                </td>
                <td>{{ $course->assignments_count }} Tugas • {{ $course->quizzes_count }} Kuis</td>
                <td>
                    <x-badge :variant="$course->status === 'published' ? 'success' : 'warning'">
                        {{ strtoupper($course->status) }}
                    </x-badge>
                </td>
                <td>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-button :href="route('teacher.courses.show', $course)" variant="primary" size="sm" icon="book-open">
                            Kelola Bab & Materi
                        </x-button>

                        <x-button
                            type="button"
                            variant="ghost"
                            size="sm"
                            icon="pencil"
                            data-edit-trigger="modal-edit-course"
                            :data-edit-action="route('teacher.courses.update', $course)"
                            :data-edit-payload="$courseEditPayload"
                        >
                            Edit
                        </x-button>

                        <form method="POST" action="{{ route('teacher.courses.destroy', $course) }}" data-confirm="Hapus kursus '{{ $course->title }}'?">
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
                    <x-empty-state
                        title="Belum Ada Kursus Kelas"
                        description="Klik tombol 'Buat Kursus Kelas Baru' di kanan atas untuk membuat kursus dan mulai menyusun bab pembelajaran."
                    />
                </td>
            </tr>
        @endforelse
    </x-data-table>

    {{-- Modal: Buat Kursus Kelas Baru (Otomatis redirect ke detail kursus untuk tambah Bab) --}}
    @php
        $teacherPrimarySubjectType = auth()->user()?->primarySubjectType() ?? 'mathematics';
        $coursePlaceholder = match ($teacherPrimarySubjectType) {
            'mathematics' => 'Contoh: Matematika Kalkulus — XI MIPA 1',
            'physics' => 'Contoh: Fisika Mekanika & Dinamika — XI MIPA 1',
            'chemistry' => 'Contoh: Kimia Stoikiometri — XI MIPA 1',
            'javanese' => 'Contoh: Basa Jawa & Aksara Hanacaraka — XI MIPA 1',
            default => 'Contoh: Matematika Lanjut — XI MIPA 1',
        };
    @endphp
    <x-modal id="modal-create-course" title="Buat Kursus Kelas Baru">
        <form method="POST" action="{{ route('teacher.courses.store') }}">
            @csrf
            <x-input name="title" label="Judul Kursus" :placeholder="$coursePlaceholder" :required="true" />
            <div class="form-grid form-grid--3">
                <x-select name="subject_id" label="Mata Pelajaran" :options="$subjects->pluck('name', 'id')->toArray()" :required="true" />
                <x-select name="class_id" label="Kelas / Program" :options="$classes->pluck('name', 'id')->toArray()" :required="true" />
                <x-select
                    name="status"
                    label="Status Publikasi"
                    :options="['published' => 'Published (Aktif)', 'draft' => 'Draft']"
                    selected="published"
                />
            </div>
            <x-textarea name="description" label="Deskripsi Singkat Kursus" :rows="2" placeholder="Gambaran umum cakupan materi pada kursus ini..." />
            <x-textarea name="learning_objectives" label="Capaian Pembelajaran (Satu per baris)" :rows="3" placeholder="Siswa mampu memahami..." />
            <div class="flex justify-end gap-2 mt-4">
                <x-button type="button" variant="secondary" data-modal-close>Batal</x-button>
                <x-button type="submit" variant="primary" icon="arrow-right">Simpan & Lanjut Tambah Bab</x-button>
            </div>
        </form>
    </x-modal>

    {{-- Modal: Edit Kursus --}}
    <x-modal id="modal-edit-course" title="Edit Informasi Kursus">
        <form method="POST" action="" data-edit-form>
            @csrf
            @method('PUT')
            <x-input name="title" label="Judul Kursus" :required="true" />
            <div class="form-grid form-grid--3">
                <x-select name="subject_id" label="Mata Pelajaran" :options="$subjects->pluck('name', 'id')->toArray()" :required="true" />
                <x-select name="class_id" label="Kelas / Program" :options="$classes->pluck('name', 'id')->toArray()" :required="true" />
                <x-select
                    name="status"
                    label="Status Kursus"
                    :options="['published' => 'Published', 'draft' => 'Draft', 'archived' => 'Archived']"
                />
            </div>
            <x-textarea name="description" label="Deskripsi Singkat Kursus" :rows="2" />
            <x-textarea name="learning_objectives" label="Capaian Pembelajaran (Satu per baris)" :rows="3" />
            <div class="flex justify-end gap-2 mt-4">
                <x-button type="button" variant="secondary" data-modal-close>Batal</x-button>
                <x-button type="submit" variant="primary" icon="save">Simpan Perubahan</x-button>
            </div>
        </form>
    </x-modal>

    @push('scripts')
        <script src="{{ asset('js/pages/teacher-editor.js') }}" defer></script>
    @endpush
</x-app-shell>
