<x-app-shell title="Manajemen Kuis & Ujian" :breadcrumbs="[['label' => 'Guru', 'url' => route('teacher.dashboard')], ['label' => 'Kuis & Ujian']]">
    <x-page-header
        eyebrow="PENILAIAN TERJADWAL"
        title="Manajemen Kuis & Ujian Berwaktu"
        description="Rakit kuis latihan, kuis harian, UTS, maupun UAS dari Bank Soal dengan auto-grading dan pembahasan."
    >
        <x-slot:actions>
            <x-button type="button" variant="primary" icon="plus" data-modal-open="modal-create-quiz">
                Terbitkan Kuis / Ujian Baru
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <x-data-table
        :headers="[
            ['label' => 'Judul Kuis / Ujian', 'sortable' => 'title'],
            'Kursus & Kelas',
            ['label' => 'Tipe', 'sortable' => 'quiz_type'],
            ['label' => 'Durasi & Soal', 'sortable' => 'duration_minutes'],
            'Percobaan Siswa',
            'Aksi',
        ]"
        :paginator="$quizzes"
    >
        <x-slot:filters>
            <x-filter-bar :action="route('teacher.quizzes.index')" searchPlaceholder="Cari kuis atau ujian...">
                <x-select
                    name="quiz_type"
                    placeholder="Semua Tipe Evaluasi"
                    :options="['practice' => 'Latihan Mandiri', 'quiz' => 'Kuis Evaluasi', 'midterm' => 'UTS', 'final_exam' => 'UAS']"
                    :selected="request('quiz_type')"
                    data-auto-submit
                />
            </x-filter-bar>
        </x-slot:filters>

        @forelse ($quizzes as $qz)
            <tr>
                <td>
                    <div class="font-semibold">{{ $qz->title }}</div>
                    <div class="text-caption text-muted">{{ $qz->course?->subject?->name }}</div>
                </td>
                <td><x-badge variant="primary">{{ $qz->course?->schoolClass?->name }}</x-badge></td>
                <td><x-badge variant="neutral">{{ strtoupper($qz->quiz_type) }}</x-badge></td>
                <td>{{ $qz->duration_minutes }} Menit • {{ $qz->quiz_questions_count }} Soal</td>
                <td><x-badge variant="info">{{ $qz->attempts_count }} Percobaan</x-badge></td>
                <td>
                    <div class="flex items-center gap-2">
                        <x-button :href="route('teacher.quizzes.show', $qz)" variant="primary" size="sm" icon="eye">
                            Detail & Hasil
                        </x-button>
                        <form method="POST" action="{{ route('teacher.quizzes.destroy', $qz) }}" data-confirm="Hapus kuis / ujian '{{ $qz->title }}'?">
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
                    <x-empty-state title="Belum Ada Kuis / Ujian" description="Klik tombol 'Terbitkan Kuis / Ujian Baru' di kanan atas untuk memulai." />
                </td>
            </tr>
        @endforelse
    </x-data-table>

    <x-modal id="modal-create-quiz" title="Terbitkan Kuis / Ujian Baru" size="lg">
        <form method="POST" action="{{ route('teacher.quizzes.store') }}">
            @csrf
            <x-select
                name="course_id"
                label="Pilih Kursus & Kelas"
                :options="$courses->mapWithKeys(fn ($c) => [$c->id => ($c->subject?->code . ' — ' . $c->title)])->toArray()"
                :selected="request('course_id')"
                :required="true"
            />
            <x-input name="title" label="Judul Kuis / Ujian" placeholder="Contoh: Ujian Bab Stoikiometri" :required="true" />
            <div class="form-grid form-grid--2">
                <x-select
                    name="quiz_type"
                    label="Jenis Evaluasi"
                    :options="['practice' => 'Latihan Mandiri', 'quiz' => 'Kuis Evaluasi', 'midterm' => 'Ujian Tengah Semester', 'final_exam' => 'Ujian Akhir Semester']"
                    selected="quiz"
                    :required="true"
                />
                <x-input name="duration_minutes" type="number" label="Durasi (Menit)" value="30" :required="true" />
            </div>
            <div class="form-grid form-grid--2">
                <x-input name="max_attempts" type="number" label="Batas Percobaan" value="2" :required="true" />
                <x-input name="passing_score" type="number" label="Batas Lulus (KKM)" value="75" :required="true" />
            </div>
            <div class="form-grid form-grid--2">
                <x-input name="starts_at" type="datetime-local" label="Jadwal Mulai Ujian" :value="now()->format('Y-m-d\TH:i')" />
                <x-input name="ends_at" type="datetime-local" label="Jadwal Berakhir Ujian" :value="now()->addDays(14)->format('Y-m-d\TH:i')" />
            </div>
            <x-select
                name="show_explanation_after"
                label="Tampilkan Pembahasan"
                :options="['immediate' => 'Langsung Setelah Dikumpulkan', 'after_close' => 'Setelah Ujian Ditutup', 'never' => 'Sembunyikan']"
                selected="immediate"
                :required="true"
            />
            <div class="form-grid form-grid--2 mb-4">
                <div>
                    <input type="hidden" name="randomize_questions" value="0">
                    <x-checkbox name="randomize_questions" :checked="true" label="Acak urutan soal untuk setiap siswa" />
                </div>
                <div>
                    <input type="hidden" name="randomize_options" value="0">
                    <x-checkbox name="randomize_options" :checked="true" label="Acak urutan opsi jawaban pilihan ganda" />
                </div>
            </div>
            <div class="mb-4">
                <x-content-editor
                    name="instructions_text"
                    jsonName="instructions_json"
                    :subjectContext="auth()->user()?->primarySubjectType() ?? 'general'"
                    label="Petunjuk Pengerjaan Kuis / Ujian"
                    :rows="2"
                    :compact="true"
                />
            </div>

            <div class="form-group">
                <label class="form-group__label">Pilih Soal dari Bank Soal</label>
                <div class="flex flex-col gap-2 max-h-48 overflow-y-auto p-3 border border-border rounded-md">
                    @foreach ($questions as $q)
                        <x-checkbox
                            name="question_ids[]"
                            :value="$q->id"
                            :label="'[' . ($q->subject?->code ?? 'MAPEL') . '] ' . \Illuminate\Support\Str::limit(strip_tags($q->question_html), 55)"
                        />
                    @endforeach
                </div>
            </div>

            <div class="flex justify-end gap-2 mt-4">
                <x-button type="button" variant="secondary" data-modal-close>Batal</x-button>
                <x-button type="submit" variant="primary" icon="plus">Terbitkan Kuis / Ujian</x-button>
            </div>
        </form>
    </x-modal>
</x-app-shell>
