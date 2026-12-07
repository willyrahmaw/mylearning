<x-app-shell title="Pengaturan Platform & Branding" :breadcrumbs="[['label' => 'Administrator', 'url' => route('admin.dashboard')], ['label' => 'Pengaturan Platform']]">
    <x-page-header
        eyebrow="TATA KELOLA SISTEM & IDENTITAS"
        title="Pengaturan Platform & Branding LMS"
        description="Konfigurasi identitas platform, kontak bantuan publik, pendaftaran mandiri kursus, serta teks sambutan pengguna secara dinamis."
    />

    <form method="POST" action="{{ route('admin.settings.update') }}">
        @csrf

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 flex flex-col gap-6">
                <x-section title="Identitas & Merek Platform" subtitle="Informasi utama yang ditampilkan kepada seluruh pengguna dan pengunjung platform.">
                    <div class="flex flex-col gap-4">
                        <x-input
                            name="platform_name"
                            label="Nama Platform LMS"
                            :value="old('platform_name', $settings['platform_name'])"
                            placeholder="Contoh: Digital Learning Platform"
                            :required="true"
                        />

                        <x-input
                            name="platform_tagline"
                            label="Tagline / Slogan Pembelajaran"
                            :value="old('platform_tagline', $settings['platform_tagline'])"
                            placeholder="Contoh: Interactive Skill & Subject Mastery"
                            :required="true"
                        />

                        <x-textarea
                            name="welcome_banner_text"
                            label="Pesan Sambutan Utama (Hero Banner)"
                            rows="3"
                            placeholder="Teks sambutan yang tampil pada beranda peserta didik..."
                        >{{ old('welcome_banner_text', $settings['welcome_banner_text']) }}</x-textarea>
                    </div>
                </x-section>

                <x-section title="Kebijakan Kursus & Pendaftaran Publik" subtitle="Atur fleksibilitas akses materi bagi peserta didik umum.">
                    <div class="flex flex-col gap-4">
                        <div class="p-4 bg-[var(--canvas)] rounded-[var(--radius-lg)] border border-[var(--border)] flex items-start gap-4">
                            <i data-lucide="compass" class="w-6 h-6 text-[var(--primary-600)] shrink-0 mt-0.5"></i>
                            <div class="flex-1">
                                <div class="font-semibold text-text">Izinkan Pendaftaran Mandiri (Self-Enrollment)</div>
                                <div class="text-caption text-muted mt-1">
                                    Bila diaktifkan, peserta didik umum dapat secara mandiri memilih dan mendaftar ke kursus yang dipublikasikan melalui menu Katalog Kursus tanpa perlu menunggu enrollment manual oleh administrator.
                                </div>
                                <div class="mt-3">
                                    <x-checkbox
                                        name="allow_self_enrollment"
                                        label="Aktifkan Pendaftaran Mandiri Kursus"
                                        :checked="old('allow_self_enrollment', $settings['allow_self_enrollment'])"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>
                </x-section>
            </div>

            <div class="flex flex-col gap-6">
                <x-section title="Kontak Bantuan & Support" subtitle="Saluran resmi pengaduan dan bantuan teknis bagi peserta.">
                    <div class="flex flex-col gap-4">
                        <x-input
                            name="support_email"
                            type="email"
                            label="Email Dukungan / Layanan Pelanggan"
                            :value="old('support_email', $settings['support_email'])"
                            placeholder="support@domain.com"
                            :required="true"
                        />

                        <x-input
                            name="support_whatsapp"
                            label="Nomor WhatsApp Layanan Bantuan"
                            :value="old('support_whatsapp', $settings['support_whatsapp'])"
                            placeholder="Contoh: 081234567890"
                        />

                        <div class="pt-4 border-t border-[var(--border)]">
                            <x-button type="submit" variant="primary" icon="save" class="w-full">
                                Simpan Perubahan Pengaturan
                            </x-button>
                        </div>
                    </div>
                </x-section>

                <x-section title="Ringkasan Status" subtitle="Kondisi konfigurasi aktif">
                    <div class="row-list">
                        <div class="row-list__item">
                            <span class="text-small text-muted">Akses Publik</span>
                            <x-badge variant="success">Umum / Terbuka</x-badge>
                        </div>
                        <div class="row-list__item">
                            <span class="text-small text-muted">Pendaftaran Mandiri</span>
                            <x-badge :variant="$settings['allow_self_enrollment'] ? 'success' : 'neutral'">
                                {{ $settings['allow_self_enrollment'] ? 'Diizinkan' : 'Terkunci' }}
                            </x-badge>
                        </div>
                    </div>
                </x-section>
            </div>
        </div>
    </form>
</x-app-shell>

