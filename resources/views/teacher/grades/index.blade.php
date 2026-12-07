<x-app-shell title="Buku Nilai & Evaluasi" :breadcrumbs="[['label' => 'Guru', 'url' => route('teacher.dashboard')], ['label' => 'Buku Nilai']]">
    <x-page-header
        eyebrow="REKAPITULASI PENILAIAN"
        title="Buku Nilai (Gradebook) Siswa"
        description="Nilai akhir dihitung secara otomatis dari rata-rata Tugas, Kuis, dan Ujian pada setiap kursus yang Anda ampu."
    >
        <x-slot:actions>
            <x-button :href="route('teacher.grades.export', request()->all())" variant="secondary" icon="download">
                Unduh Rekap Nilai (CSV)
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <x-data-table
        :headers="[
            'Siswa',
            'Email Siswa',
            'Mata Pelajaran & Kelas',
            ['label' => 'Rata Tugas', 'sortable' => 'assignment_avg'],
            ['label' => 'Rata Kuis', 'sortable' => 'quiz_avg'],
            ['label' => 'Skor Ujian', 'sortable' => 'exam_score'],
            ['label' => 'Nilai Akhir', 'sortable' => 'final_score'],
            'Predikat',
        ]"
        :paginator="$grades"
    >
        <x-slot:filters>
            <x-filter-bar :action="route('teacher.grades.index')" searchPlaceholder="Cari nama siswa atau email...">
                <x-select
                    name="course_id"
                    placeholder="Semua Kursus Diampu"
                    :options="$courses->mapWithKeys(fn ($c) => [$c->id => ($c->subject?->code . ' — ' . $c->title)])->toArray()"
                    :selected="request('course_id')"
                    data-auto-submit
                />
            </x-filter-bar>
        </x-slot:filters>

        @forelse ($grades as $grade)
            <tr>
                <td class="font-semibold">{{ $grade->student?->name }}</td>
                <td><span class="text-caption text-muted">{{ $grade->student?->email ?: '-' }}</span></td>
                <td>
                    <div class="font-semibold">{{ $grade->course?->subject?->name }}</div>
                    <div class="text-caption text-muted">Kelas {{ $grade->course?->schoolClass?->name }}</div>
                </td>
                <td>{{ number_format((float) $grade->assignment_avg, 1) }}</td>
                <td>{{ number_format((float) $grade->quiz_avg, 1) }}</td>
                <td>{{ number_format((float) $grade->exam_score, 1) }}</td>
                <td><x-grade-badge :score="$grade->final_score" :letter="$grade->letter_grade" /></td>
                <td>
                    <x-badge :variant="$grade->final_score >= 75 ? 'success' : 'warning'">
                        {{ $grade->final_score >= 75 ? 'Tuntas' : 'Perlu Pengayaan' }}
                    </x-badge>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8">
                    <x-empty-state title="Belum Ada Data Nilai" />
                </td>
            </tr>
        @endforelse
    </x-data-table>
</x-app-shell>

