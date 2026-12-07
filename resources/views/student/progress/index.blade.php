<x-app-shell title="Monitoring Progres Belajar" :breadcrumbs="[['label' => 'Siswa', 'url' => route('student.dashboard')], ['label' => 'Progres Belajar']]">
    <x-page-header
        eyebrow="MONITORING AKTIVITAS BELAJAR"
        title="Progres Penyelesaian Materi & Riwayat Belajar"
        description="Catatan penyelesaian setiap subbab, waktu belajar, serta persentase ketuntasan per mata pelajaran."
    />

    <x-stat-strip :items="[
        ['label' => 'Total Progres Kurikulum', 'value' => $stats['overall_progress'] . '%', 'meta' => $stats['completed_lessons'] . '/' . $stats['total_lessons'] . ' materi selesai'],
        ['label' => 'Mata Pelajaran Aktif', 'value' => $stats['courses_count'], 'meta' => 'Terdaftar semester ini'],
        ['label' => 'Tugas Belum Selesai', 'value' => $stats['pending_assignments'], 'meta' => 'Perlu dikumpulkan'],
        ['label' => 'Rata-rata Nilai', 'value' => $stats['average_grade'], 'meta' => 'Skala 0 - 100'],
    ]" />

    <x-section title="Riwayat Aktivitas Membaca Materi & Video" subtitle="Daftar subbab yang terakhir Anda pelajari beserta durasi belajar.">
        <x-data-table :headers="['Subbab Materi', 'Mata Pelajaran', 'Status', 'Durasi Belajar', 'Terakhir Diakses']" :paginator="$lessonLogs">
            @forelse ($lessonLogs as $log)
                <tr>
                    <td class="font-semibold">{{ $log->lesson?->title }}</td>
                    <td><x-badge variant="primary">{{ $log->lesson?->chapter?->course?->subject?->name }}</x-badge></td>
                    <td>
                        <x-badge :variant="$log->status === 'completed' ? 'success' : 'warning'">
                            {{ $log->status === 'completed' ? 'Selesai (100%)' : 'Sedang Dipelajari' }}
                        </x-badge>
                    </td>
                    <td>{{ ceil(((int) $log->time_spent_seconds) / 60) }} Menit</td>
                    <td class="text-caption text-muted">{{ $log->last_accessed_at?->diffForHumans() }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">
                        <x-empty-state title="Belum Ada Riwayat Belajar" />
                    </td>
                </tr>
            @endforelse
        </x-data-table>
    </x-section>
</x-app-shell>

