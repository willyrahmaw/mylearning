<x-app-shell title="Monitoring Aktivitas Pembelajaran" :breadcrumbs="[['label' => 'Administrator', 'url' => route('admin.dashboard')], ['label' => 'Monitoring Aktivitas']]">
    <x-page-header
        eyebrow="AUDIT & MONITORING SISTEM"
        title="Log Aktivitas Pembelajaran & Pengguna"
        description="Rekam jejak autentikasi, pembaruan materi, pengerjaan ujian, dan tata kelola sistem secara real-time."
    />

    <x-data-table :headers="['Waktu', 'Pengguna', 'Peran', 'Kode Aksi', 'Alamat IP']" :paginator="$logs">
        <x-slot:filters>
            <x-filter-bar :action="route('admin.monitoring.activity')" searchPlaceholder="Cari nama pengguna atau kode aksi..." />
        </x-slot:filters>

        @forelse ($logs as $log)
            <tr>
                <td class="text-caption text-muted">{{ $log->created_at?->format('d M Y, H:i:s') }}</td>
                <td class="font-semibold">{{ $log->user?->name ?? 'Sistem' }}</td>
                <td><x-badge variant="neutral">{{ $log->user?->role?->name ?? 'System' }}</x-badge></td>
                <td><code>{{ $log->action }}</code></td>
                <td class="text-caption text-muted">{{ $log->ip_address }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="5">
                    <x-empty-state title="Belum Ada Log Aktivitas" />
                </td>
            </tr>
        @endforelse
    </x-data-table>
</x-app-shell>

