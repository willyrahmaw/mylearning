<x-app-shell title="Hasil Nilai & Transkrip Akademik" :breadcrumbs="[['label' => 'Siswa', 'url' => route('student.dashboard')], ['label' => 'Hasil Nilai']]">
    <x-page-header
        eyebrow="TRANSKRIP AKADEMIK SISWA"
        title="Rekapitulasi Nilai Tugas, Kuis, Ujian & Predikat"
        description="Pantau pencapaian akademik Anda pada mata pelajaran Matematika, Fisika, Kimia, dan Bahasa Jawa."
    />

    <x-section title="Rekapitulasi Nilai Per Kursus" subtitle="Ringkasan komponen nilai tugas, kuis berbobot, skor ujian, dan predikat kelulusan Anda.">
        <x-data-table
            :headers="[
                'Mata Pelajaran & Kursus',
                'Instruktur Pengampu',
                ['label' => 'Rata Tugas (35%)', 'sortable' => 'assignment_avg'],
                ['label' => 'Rata Kuis (30%)', 'sortable' => 'quiz_avg'],
                ['label' => 'Ujian (35%)', 'sortable' => 'exam_score'],
                ['label' => 'Nilai Akhir', 'sortable' => 'final_score'],
                'Status',
            ]"
            :paginator="$grades"
        >
            <x-slot:filters>
                <x-filter-bar :action="route('student.grades.index')" searchPlaceholder="Cari mata pelajaran..." />
            </x-slot:filters>
            @forelse ($grades as $grade)
                <tr>
                    <td>
                        <div class="flex items-center gap-2">
                            <x-badge variant="primary">{{ $grade->course?->subject?->code }}</x-badge>
                            <span class="font-semibold">{{ $grade->course?->subject?->name }}</span>
                        </div>
                        <div class="text-caption text-muted">Kelas {{ $grade->course?->schoolClass?->name }}</div>
                    </td>
                    <td>{{ $grade->course?->teacher?->name }}</td>
                    <td>{{ number_format((float) $grade->assignment_avg, 1) }}</td>
                    <td>{{ number_format((float) $grade->quiz_avg, 1) }}</td>
                    <td>{{ number_format((float) $grade->exam_score, 1) }}</td>
                    <td><x-grade-badge :score="$grade->final_score" :letter="$grade->letter_grade" /></td>
                    <td>
                        <x-badge :variant="$grade->final_score >= 75 ? 'success' : 'warning'">
                            {{ $grade->final_score >= 75 ? 'Lulus KKM' : 'Perlu Pengayaan' }}
                        </x-badge>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">
                        <x-empty-state title="Belum Ada Rekap Nilai" />
                    </td>
                </tr>
            @endforelse
        </x-data-table>
    </x-section>
</x-app-shell>

