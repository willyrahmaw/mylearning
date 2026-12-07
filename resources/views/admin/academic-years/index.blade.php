<x-app-shell title="Tahun Ajaran & Semester" :breadcrumbs="[['label' => 'Administrator', 'url' => route('admin.dashboard')], ['label' => 'Tahun Ajaran & Semester']]">
    <x-page-header
        eyebrow="MANAJEMEN AKADEMIK"
        title="Tahun Ajaran & Periode Semester"
        description="Kelola kalender akademik dan tetapkan satu semester aktif sebagai acuan seluruh kursus dan evaluasi."
    />

    <div class="split-layout">
        <div class="split-layout__main">
            <x-data-table :headers="['Tahun Ajaran', 'Rentang Tanggal', 'Daftar Semester', 'Status Periode', 'Aksi']" :paginator="$academicYears">
                @forelse ($academicYears as $year)
                    <tr>
                        <td class="font-semibold">{{ $year->name }}</td>
                        <td class="text-muted">{{ $year->start_date?->format('d M Y') }} – {{ $year->end_date?->format('d M Y') }}</td>
                        <td>
                            <div class="flex flex-col gap-2">
                                @foreach ($year->semesters as $sem)
                                    <div class="flex items-center justify-between gap-3">
                                        <span>{{ $sem->name }} (Kode {{ $sem->code }})</span>
                                        @if ($sem->is_active)
                                            <x-badge variant="success">Semester Aktif</x-badge>
                                        @else
                                            <form method="POST" action="{{ route('admin.semesters.activate', $sem) }}">
                                                @csrf
                                                <x-button type="submit" variant="secondary" size="sm" icon="check-circle">Aktifkan</x-button>
                                            </form>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </td>
                        <td>
                            @if ($year->is_active)
                                <x-badge variant="primary">Tahun Aktif</x-badge>
                            @else
                                <x-badge variant="neutral">Arsip</x-badge>
                            @endif
                        </td>
                        <td>
                            @if (! $year->is_active)
                                <form method="POST" action="{{ route('admin.academic-years.destroy', $year) }}" data-confirm="Hapus tahun ajaran {{ $year->name }}?">
                                    @csrf
                                    @method('DELETE')
                                    <x-button type="submit" variant="ghost" size="sm" icon="trash-2">Hapus</x-button>
                                </form>
                            @else
                                <span class="text-caption text-muted">Periode Utama</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <x-empty-state title="Belum Ada Tahun Ajaran" />
                        </td>
                    </tr>
                @endforelse
            </x-data-table>
        </div>

        <aside class="split-layout__aside">
            <div class="surface-panel">
                <h3 class="text-h3 mb-4">Tambah Tahun Ajaran / Semester</h3>
                <form method="POST" action="{{ route('admin.academic-years.store') }}">
                    @csrf
                    <x-input name="name" label="Nama Tahun Ajaran" placeholder="Contoh: 2027/2028" :required="true" />
                    <x-input name="start_date" type="date" label="Tanggal Mulai" :required="true" />
                    <x-input name="end_date" type="date" label="Tanggal Berakhir" :required="true" />
                    <x-select
                        name="semester_code"
                        label="Semester"
                        :options="['1' => 'Semester Ganjil (1)', '2' => 'Semester Genap (2)']"
                        :required="true"
                    />
                    <div class="mb-4">
                        <x-checkbox name="is_active" label="Jadikan sebagai periode akademik aktif sekarang" />
                    </div>
                    <x-button type="submit" variant="primary" icon="plus" class="w-full">Simpan Periode Akademik</x-button>
                </form>
            </div>
        </aside>
    </div>

    @push('scripts')
        <script src="{{ asset('js/pages/admin-management.js') }}" defer></script>
    @endpush
</x-app-shell>
