<x-app-shell title="Kuis & Ujian Siswa" :breadcrumbs="[['label' => 'Siswa', 'url' => route('student.dashboard')], ['label' => 'Kuis & Ujian']]">
    <x-page-header
        eyebrow="EVALUASI AKADEMIK"
        title="Jadwal Kuis & Ujian Berwaktu"
        description="Ikuti kuis dan ujian mata pelajaran, serta pelajari pembahasan langkah demi langkah setelah selesai."
    />

    <x-section title="Daftar Sesi Evaluasi & Kuis" subtitle="Selesaikan latihan mandiri, kuis formatif, dan ujian semester secara tepat waktu.">
        <x-data-table
            :headers="[
                ['label' => 'Judul Kuis / Ujian', 'sortable' => 'title'],
                'Mata Pelajaran',
                ['label' => 'Durasi & Soal', 'sortable' => 'duration_minutes'],
                ['label' => 'KKM', 'sortable' => 'passing_score'],
                'Skor Terbaik',
                'Aksi',
            ]"
            :paginator="$quizzes"
        >
            <x-slot:filters>
                <x-filter-bar :action="route('student.quizzes.index')" searchPlaceholder="Cari kuis atau ujian...">
                    <x-select
                        name="quiz_type"
                        placeholder="Semua Jenis"
                        :options="['practice' => 'Latihan Mandiri', 'quiz' => 'Kuis Evaluasi', 'midterm' => 'UTS', 'final_exam' => 'UAS']"
                        :selected="request('quiz_type')"
                        data-auto-submit
                    />
                </x-filter-bar>
            </x-slot:filters>

            @forelse ($quizzes as $qz)
                @php
                    $bestScore = $qz->attempts->max('total_score');
                @endphp
                <tr>
                    <td class="font-semibold">{{ $qz->title }}</td>
                    <td><x-badge variant="primary">{{ $qz->course?->subject?->code }} — {{ $qz->course?->subject?->name }}</x-badge></td>
                    <td>{{ $qz->duration_minutes }} Menit • {{ $qz->quiz_questions_count }} Soal</td>
                    <td>{{ number_format((float) $qz->passing_score, 0) }}</td>
                    <td>
                        @if ($bestScore !== null)
                            <x-grade-badge :score="$bestScore" />
                        @else
                            <span class="text-muted">Belum dikerjakan</span>
                        @endif
                    </td>
                    <td>
                        <x-button :href="route('student.quizzes.show', $qz)" variant="primary" size="sm" icon="arrow-right">
                            Buka Evaluasi
                        </x-button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">
                        <x-empty-state title="Belum Ada Kuis Terjadwal" />
                    </td>
                </tr>
            @endforelse
        </x-data-table>
    </x-section>
</x-app-shell>

