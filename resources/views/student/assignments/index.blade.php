<x-app-shell title="Tugas & Pengumpulan Saya" :breadcrumbs="[['label' => 'Siswa', 'url' => route('student.dashboard')], ['label' => 'Tugas & Pengumpulan']]">
    <x-page-header
        eyebrow="EVALUASI & PENUGASAN"
        title="Daftar Tugas & Status Pengumpulan"
        description="Kumpulkan jawaban tugas Anda menggunakan editor kaya rumus/Aksara Jawa maupun unggahan dokumen."
    />

    <x-section title="Semua Tugas Terjadwal" subtitle="Pantau batas waktu pengerjaan dan periksa hasil evaluasi tugas dari instruktur.">
        <x-data-table
            :headers="[
                ['label' => 'Judul Tugas', 'sortable' => 'title'],
                'Mata Pelajaran',
                ['label' => 'Batas Waktu', 'sortable' => 'due_at'],
                'Status Pengumpulan',
                'Nilai',
                'Aksi',
            ]"
            :paginator="$assignments"
        >
            <x-slot:filters>
                <x-filter-bar :action="route('student.assignments.index')" searchPlaceholder="Cari tugas..." />
            </x-slot:filters>

            @forelse ($assignments as $asg)
                @php
                    $mySub = $asg->submissions->first();
                @endphp
                <tr>
                    <td class="font-semibold">{{ $asg->title }}</td>
                    <td><x-badge variant="primary">{{ $asg->course?->subject?->code }} — {{ $asg->course?->subject?->name }}</x-badge></td>
                    <td class="text-small">{{ $asg->due_at?->format('d M Y, H:i') }}</td>
                    <td>
                        @if ($mySub)
                            <x-badge :variant="$mySub->status === 'graded' ? 'success' : 'info'">
                                {{ $mySub->status === 'graded' ? 'Telah Dinilai' : 'Sudah Dikumpulkan' }}
                            </x-badge>
                        @else
                            <x-badge variant="warning">Belum Dikumpulkan</x-badge>
                        @endif
                    </td>
                    <td>
                        @if ($mySub && $mySub->score !== null)
                            <x-grade-badge :score="$mySub->score" />
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </td>
                    <td>
                        <x-button :href="route('student.assignments.show', $asg)" variant="secondary" size="sm" icon="arrow-right">
                            {{ $mySub ? 'Lihat Jawaban & Nilai' : 'Kerjakan Tugas' }}
                        </x-button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">
                        <x-empty-state title="Belum Ada Tugas" />
                    </td>
                </tr>
            @endforelse
        </x-data-table>
    </x-section>
</x-app-shell>

