<x-app-shell title="Profil & Keamanan Akun" :breadcrumbs="[['label' => 'Profil Pengguna']]">
    <x-page-header
        eyebrow="PENGATURAN AKUN"
        title="Profil & Keamanan Pengguna"
        description="Perbarui informasi identitas dan kata sandi akses portal pembelajaran Anda."
    />

    <div class="split-layout">
        <div class="split-layout__main">
            <div class="surface-panel">
                <h2 class="text-h3 mb-4">Informasi Personal</h2>
                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf
                    @method('PUT')

                    <div class="form-grid form-grid--2">
                        <x-input name="name" label="Nama Lengkap" :value="$user->name" :required="true" />
                        <x-input name="phone" label="Nomor Telepon / WhatsApp" :value="$user->phone" />
                    </div>

                    <div class="form-grid form-grid--2">
                        <x-input name="password" type="password" label="Kata Sandi Baru (Opsional)" hint="Kosongkan bila tidak ingin mengubah kata sandi." />
                        <x-input name="password_confirmation" type="password" label="Konfirmasi Kata Sandi Baru" />
                    </div>

                    <div class="flex justify-end mt-4">
                        <x-button type="submit" variant="primary" icon="save">Simpan Perubahan</x-button>
                    </div>
                </form>
            </div>
        </div>

        <aside class="split-layout__aside">
            <div class="surface-panel">
                <div class="flex items-center gap-3 mb-4">
                    <x-avatar :name="$user->name" size="lg" />
                    <div>
                        <div class="font-bold">{{ $user->name }}</div>
                        <div class="text-caption text-muted">{{ $user->email }}</div>
                    </div>
                </div>
                <div class="row-list">
                    <div class="row-list__item">
                        <span class="text-small text-muted">Peran Sistem</span>
                        <x-badge variant="primary">{{ $user->role?->name }}</x-badge>
                    </div>
                    <div class="row-list__item">
                        <span class="text-small text-muted">Nomor Telepon</span>
                        <span class="text-small font-semibold">{{ $user->phone ?: '-' }}</span>
                    </div>
                </div>
            </div>
        </aside>
    </div>
</x-app-shell>

