<x-app-shell title="Manajemen Pengguna" :breadcrumbs="[['label' => 'Administrator', 'url' => route('admin.dashboard')], ['label' => 'Pengguna Sistem']]">
    <x-page-header
        eyebrow="MANAJEMEN PENGGUNA & OTORISASI"
        title="Direktori Administrator, Guru & Siswa"
        description="Kelola akun pengguna secara terpusat dengan pencarian cepat, filter peran & jenjang pendidikan, serta manajemen data berbasis modal modern."
    >
        <x-slot:actions>
            <x-button type="button" variant="primary" icon="user-plus" data-modal-open="modal-create-user">
                Tambah Pengguna
            </x-button>
        </x-slot:actions>
    </x-page-header>

    @if (isset($stats))
        <x-stat-strip :items="[
            ['label' => 'Total Akun Terdaftar', 'value' => $stats['total'], 'meta' => 'Seluruh pengguna aktif & nonaktif'],
            ['label' => 'Guru Pengampu', 'value' => $stats['teachers'], 'meta' => 'Matematika, Fisika, Kimia & B. Jawa'],
            ['label' => 'Peserta Didik (Siswa)', 'value' => $stats['students'], 'meta' => 'Jenjang SD, SMP, dan SMA'],
            ['label' => 'Administrator Platform', 'value' => $stats['admins'], 'meta' => 'Akses tata kelola sistem'],
        ]" />
    @endif

    <x-section title="Daftar Pengguna Sistem" subtitle="Kelola seluruh akun pengguna platform LMS secara aman dengan filter peran dan status akun.">
        <x-data-table
            :headers="[
                ['label' => 'Pengguna', 'sortable' => 'name'],
                'Peran & Jenjang',
                'Status Akun',
                ['label' => 'Login Terakhir', 'sortable' => 'last_login_at'],
                'Aksi',
            ]"
            :paginator="$users"
        >
            <x-slot:filters>
                <x-filter-bar :action="route('admin.users.index')" searchPlaceholder="Cari nama atau email pengguna...">
                    <x-select
                        name="role"
                        placeholder="Semua Role"
                        :options="[
                            'admin' => 'Administrator',
                            'teacher' => 'Guru Pengampu',
                            'student_sd' => 'Siswa SD',
                            'student_smp' => 'Siswa SMP',
                            'student_sma' => 'Siswa SMA',
                            'student' => 'Siswa (Umum)',
                        ]"
                        :selected="request('role')"
                    />

                    <x-select
                        name="status"
                        placeholder="Semua Status"
                        :options="[
                            '1' => 'Akun Aktif',
                            '0' => 'Akun Nonaktif',
                        ]"
                        :selected="request('status')"
                    />
                </x-filter-bar>
            </x-slot:filters>

            @forelse ($users as $usr)
                <tr>
                    <td>
                        <div class="flex items-center gap-3">
                            <x-avatar :name="$usr->name" size="sm" />
                            <div>
                                <div class="font-semibold text-text">{{ $usr->name }}</div>
                                <div class="text-caption text-muted">{{ $usr->email }}</div>
                            </div>
                        </div>
                    </td>
                    <td>
                        @php
                            $roleVariant = match($usr->role?->slug) {
                                'admin' => 'primary',
                                'teacher' => 'info',
                                'student_sd' => 'warning',
                                'student_smp' => 'info',
                                'student_sma' => 'success',
                                default => 'neutral'
                            };
                        @endphp
                        <x-badge :variant="$roleVariant">
                            {{ $usr->role?->name ?? 'Siswa' }}
                        </x-badge>
                    </td>
                    <td>
                        <x-badge :variant="$usr->is_active ? 'success' : 'danger'">
                            {{ $usr->is_active ? 'Aktif' : 'Nonaktif' }}
                        </x-badge>
                    </td>
                    <td class="text-caption text-muted">{{ $usr->last_login_at?->diffForHumans() ?? 'Belum pernah' }}</td>
                    <td>
                        @php
                            $userEditPayload = json_encode([
                                'name' => $usr->name,
                                'email' => $usr->email,
                                'role_slug' => $usr->role?->slug ?? 'student',
                                'phone' => $usr->phone ?? '',
                                'is_active' => $usr->is_active,
                            ]);
                        @endphp
                        <div class="flex items-center gap-2">
                            <x-button
                                type="button"
                                variant="ghost"
                                size="sm"
                                icon="pencil"
                                data-edit-trigger="modal-edit-user"
                                :data-edit-action="route('admin.users.update', $usr)"
                                :data-edit-payload="$userEditPayload"
                            >
                                Edit
                            </x-button>

                            @if ($usr->id !== auth()->id())
                                <form method="POST" action="{{ route('admin.users.destroy', $usr) }}" data-confirm="Hapus pengguna {{ $usr->name }}?">
                                    @csrf
                                    @method('DELETE')
                                    <x-button type="submit" variant="ghost" size="sm" icon="trash-2">Hapus</x-button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">
                        <x-empty-state
                            title="Tidak Ada Pengguna Ditemukan"
                            description="Sesuaikan kata kunci pencarian atau ubah filter peran/status akun."
                        />
                    </td>
                </tr>
            @endforelse
        </x-data-table>
    </x-section>

    {{-- MODAL TAMBAH PENGGUNA --}}
    <x-modal id="modal-create-user" title="Tambah Pengguna Baru">
        <form method="POST" action="{{ route('admin.users.store') }}">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <x-input name="name" label="Nama Lengkap" placeholder="Contoh: Budi Santoso" :required="true" />
                </div>
                <x-input name="email" type="email" label="Alamat Email" placeholder="nama@email.com" :required="true" />
                <x-input name="phone" label="Nomor Telepon / WhatsApp" placeholder="Contoh: 08123456789" />
                <div class="md:col-span-2">
                    <x-select
                        name="role_slug"
                        label="Peran Pengguna (Role)"
                        :options="[
                            'student_sd' => 'Siswa SD (Sekolah Dasar)',
                            'student_smp' => 'Siswa SMP (Sekolah Menengah Pertama)',
                            'student_sma' => 'Siswa SMA (Sekolah Menengah Atas)',
                            'teacher' => 'Guru Pengampu',
                            'admin' => 'Administrator',
                            'student' => 'Siswa (Umum)',
                        ]"
                        selected="student_sma"
                        :required="true"
                        :searchable="true"
                    />
                </div>
                <div class="md:col-span-2">
                    <x-input name="password" type="password" label="Kata Sandi Awal" value="password123" :required="true" hint="Pengguna dapat mengubah kata sandi ini setelah masuk pertama kali." />
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 mt-6 pt-4 border-t border-[var(--border)]">
                <x-button type="button" variant="secondary" data-modal-close>Batal</x-button>
                <x-button type="submit" variant="primary" icon="user-plus">Simpan Pengguna</x-button>
            </div>
        </form>
    </x-modal>

    {{-- MODAL EDIT PENGGUNA --}}
    <x-modal id="modal-edit-user" title="Edit Akun Pengguna">
        <form method="POST" action="" data-edit-form>
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <x-input name="name" label="Nama Lengkap" :required="true" />
                </div>
                <x-input name="email" type="email" label="Alamat Email" :required="true" />
                <x-input name="phone" label="Nomor Telepon / WhatsApp" />
                <div class="md:col-span-2">
                    <x-select
                        name="role_slug"
                        label="Peran Pengguna (Role)"
                        :options="[
                            'student_sd' => 'Siswa SD (Sekolah Dasar)',
                            'student_smp' => 'Siswa SMP (Sekolah Menengah Pertama)',
                            'student_sma' => 'Siswa SMA (Sekolah Menengah Atas)',
                            'teacher' => 'Guru Pengampu',
                            'admin' => 'Administrator',
                            'student' => 'Siswa (Umum)',
                        ]"
                        :required="true"
                    />
                </div>
                <div class="md:col-span-2">
                    <x-input name="password" type="password" label="Kata Sandi Baru" hint="Kosongkan bila tidak ingin mengubah kata sandi." />
                </div>
                <div class="md:col-span-2">
                    <x-checkbox name="is_active" label="Status Akun Aktif" :checked="true" />
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 mt-6 pt-4 border-t border-[var(--border)]">
                <x-button type="button" variant="secondary" data-modal-close>Batal</x-button>
                <x-button type="submit" variant="primary" icon="save">Perbarui Pengguna</x-button>
            </div>
        </form>
    </x-modal>

    @push('scripts')
        <script src="{{ asset('js/pages/admin-management.js') }}" defer></script>
    @endpush
</x-app-shell>
