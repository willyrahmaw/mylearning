<x-app-shell title="Bank Soal Multi-Format" :breadcrumbs="[['label' => 'Guru', 'url' => route('teacher.dashboard')], ['label' => 'Bank Soal']]">
    <x-page-header
        eyebrow="ASSESSMENT ENGINE"
        title="Bank Soal Mata Pelajaran yang Diampu"
        description="Kelola repositori soal Pilihan Ganda, Pilihan Ganda Kompleks, Benar/Salah, Jawaban Singkat, Numerik, dan Esai sesuai mata pelajaran Anda."
    >
        <x-slot:actions>
            <x-button type="button" variant="primary" icon="plus" data-modal-open="modal-create-bank">
                Buat Bank Soal Baru
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <x-data-table :headers="['Judul Bank Soal', 'Mata Pelajaran', 'Topik / Kompetensi', 'Jumlah Butir', 'Aksi']" :paginator="$banks">
        <x-slot:filters>
            <x-filter-bar :action="route('teacher.question-banks.index')" searchPlaceholder="Cari bank soal atau topik...">
                <x-select
                    name="subject_id"
                    placeholder="Semua Mata Pelajaran"
                    :options="$subjects->pluck('name', 'id')->toArray()"
                    :selected="request('subject_id')"
                    data-auto-submit
                />
            </x-filter-bar>
        </x-slot:filters>

        @forelse ($banks as $bank)
            <tr>
                <td>
                    <div class="font-semibold">{{ $bank->title }}</div>
                    <div class="text-caption text-muted">{{ $bank->description }}</div>
                </td>
                <td><x-badge variant="primary">{{ $bank->subject?->code }} — {{ $bank->subject?->name }}</x-badge></td>
                <td>{{ $bank->topic ?: '-' }}</td>
                <td><x-badge variant="info">{{ $bank->questions_count }} Butir Soal</x-badge></td>
                <td>
                    <div class="flex items-center gap-2">
                        <x-button :href="route('teacher.question-banks.show', $bank)" variant="primary" size="sm" icon="list-checks">
                            Kelola Butir Soal
                        </x-button>
                        <form method="POST" action="{{ route('teacher.question-banks.destroy', $bank) }}" data-confirm="Hapus Bank Soal '{{ $bank->title }}'?">
                            @csrf
                            @method('DELETE')
                            <x-button type="submit" variant="ghost" size="sm" icon="trash-2">Hapus</x-button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5">
                    <x-empty-state title="Belum Ada Bank Soal" description="Klik tombol 'Buat Bank Soal Baru' di kanan atas untuk memulai." />
                </td>
            </tr>
        @endforelse
    </x-data-table>

    <x-modal id="modal-create-bank" title="Buat Bank Soal Baru">
        <form method="POST" action="{{ route('teacher.question-banks.store') }}">
            @csrf
            <x-select name="subject_id" label="Mata Pelajaran" :options="$subjects->pluck('name', 'id')->toArray()" :required="true" />
            <x-input name="title" label="Judul Bank Soal" placeholder="Contoh: Bank Soal Stoikiometri & Redoks" :required="true" />
            <x-input name="topic" label="Topik Utama" placeholder="Contoh: Penyetaraan Reaksi Kimia" />
            <x-textarea name="description" label="Deskripsi" :rows="3" />
            <div class="flex justify-end gap-2 mt-4">
                <x-button type="button" variant="secondary" data-modal-close>Batal</x-button>
                <x-button type="submit" variant="primary" icon="arrow-right">Simpan & Lanjut Tambah Soal</x-button>
            </div>
        </form>
    </x-modal>
</x-app-shell>
