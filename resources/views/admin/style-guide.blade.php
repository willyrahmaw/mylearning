<x-app-shell title="Internal Style Guide & Design Tokens" :breadcrumbs="[['label' => 'Administrator', 'url' => route('admin.dashboard')], ['label' => 'Style Guide Internal']]">
    <x-page-header
        eyebrow="DESIGN SYSTEM • SATU SUMBER KEBENARAN"
        title="Style Guide Internal & Acuan Visual LMS"
        description="Dokumentasi hidup untuk Design Tokens (tokens.css), tipografi lokal, komponen Blade standar, dan perenderan 4 mata pelajaran inti."
    />

    <x-section title="1. Palet Warna & Design Tokens (public/css/base/tokens.css)" subtitle="Seluruh komponen menggunakan CSS variables berikut tanpa hardcode hex di komponen.">
        <div class="style-guide-swatch-grid">
            @foreach ([
                ['class' => 'swatch--primary-50', 'token' => '--primary-50', 'hex' => '#EFF6FF', 'desc' => 'Tint background & hover lembut'],
                ['class' => 'swatch--primary-100', 'token' => '--primary-100', 'hex' => '#DBEAFE', 'desc' => 'Badge & baris terpilih'],
                ['class' => 'swatch--primary-200', 'token' => '--primary-200', 'hex' => '#BFDBFE', 'desc' => 'Border aktif & indikator sidebar'],
                ['class' => 'swatch--primary-500', 'token' => '--primary-500', 'hex' => '#3B82F6', 'desc' => 'Focus ring & link hover'],
                ['class' => 'swatch--primary-600', 'token' => '--primary-600', 'hex' => '#2563EB', 'desc' => 'Tombol utama & aksen aktif'],
                ['class' => 'swatch--primary-700', 'token' => '--primary-700', 'hex' => '#1D4ED8', 'desc' => 'Hover tombol utama'],
                ['class' => 'swatch--primary-950', 'token' => '--primary-950', 'hex' => '#172554', 'desc' => 'Background sidebar & latar shell'],
                ['class' => 'swatch--canvas', 'token' => '--canvas', 'hex' => '#F8FAFC', 'desc' => 'Panel konten melengkung'],
                ['class' => 'swatch--surface', 'token' => '--surface', 'hex' => '#FFFFFF', 'desc' => 'Surface panel, tabel, input'],
                ['class' => 'swatch--success', 'token' => '--success', 'hex' => '#059669', 'desc' => 'Status selesai / lulus'],
                ['class' => 'swatch--warning', 'token' => '--warning', 'hex' => '#F59E0B', 'desc' => 'Peringatan / mendekati deadline'],
                ['class' => 'swatch--danger', 'token' => '--danger', 'hex' => '#DC2626', 'desc' => 'Error / hapus'],
            ] as $sw)
                <div class="style-guide-swatch">
                    <div class="style-guide-swatch__color {{ $sw['class'] }}"></div>
                    <div class="style-guide-swatch__meta">
                        <div class="font-bold"><code>{{ $sw['token'] }}</code></div>
                        <div class="text-muted">{{ $sw['hex'] }} • {{ $sw['desc'] }}</div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="surface-panel mt-6">
            <div class="font-semibold mb-3">Skala Border Radius & Curved App Shell Tokens</div>
            <div class="row-list">
                <div class="row-list__item">
                    <code>--radius-sm: 8px</code>
                    <span class="text-small text-muted">Badge, chip, indikator kecil</span>
                </div>
                <div class="row-list__item">
                    <code>--radius-md: 12px</code>
                    <span class="text-small text-muted">Button, input, select, item sidebar</span>
                </div>
                <div class="row-list__item">
                    <code>--radius-lg: 16px</code>
                    <span class="text-small text-muted">Surface panel, data-table, dropdown</span>
                </div>
                <div class="row-list__item">
                    <code>--radius-xl: 24px</code>
                    <span class="text-small text-muted">Modal, banner Continue Learning, tablet shell</span>
                </div>
                <div class="row-list__item">
                    <code>--radius-shell: 32px</code>
                    <span class="text-small text-muted">Curved App Shell (.app-main di atas latar --primary-950)</span>
                </div>
            </div>
        </div>
    </x-section>

    <x-section title="2. Tipografi Lokal (Plus Jakarta Sans & Noto Sans Javanese)" subtitle="Disimpan lokal di public/fonts/ tanpa ketergantungan CDN.">
        <div class="surface-panel flex flex-col gap-4">
            <div>
                <div class="text-caption text-muted">Display (40/48)</div>
                <div class="text-display">Transformasi Pendidikan Digital</div>
            </div>
            <div>
                <div class="text-caption text-muted">Heading 1 (32/40)</div>
                <div class="text-h1">Kurikulum Terpadu Sains, Matematika & Bahasa</div>
            </div>
            <div>
                <div class="text-caption text-muted">Reading Body (16.5/28 — Lebar Baca 760px)</div>
                <p class="text-reading">Ruang baca materi dirancang nyaman bagi mata siswa dengan kontras WCAG AA dan proporsi spasi vertikal yang terukur.</p>
            </div>
            <div>
                <div class="text-caption text-muted">Noto Sans Javanese (line-height >= 1.95)</div>
                <div class="jv-text text-h2" lang="jv">꧋ꦲꦤꦕꦫꦏ꧈ ꦣꦠꦱꦮꦭ꧈ ꦥꦝꦗꦪꦚ꧈ ꦩꦒꦧꦛꦔ꧉</div>
            </div>
        </div>
    </x-section>

    <x-section title="3. Komponen UI Standar (Buttons, Badges, Alerts & Progress)" subtitle="Seluruh halaman dirakit dari komponen Blade di resources/views/components/.">
        <div class="split-layout">
            <div class="split-layout__main">
                <div class="surface-panel flex flex-col gap-4">
                    <div class="font-semibold">Varian & Ukuran Tombol (<code>&lt;x-button&gt;</code>)</div>
                    <div class="flex flex-wrap items-center gap-3">
                        <x-button variant="primary" icon="check">Primary Action</x-button>
                        <x-button variant="secondary" icon="Sliders">Secondary</x-button>
                        <x-button variant="ghost" icon="eye">Ghost Button</x-button>
                        <x-button variant="danger" icon="trash-2">Danger</x-button>
                        <x-button variant="primary" size="sm">Small</x-button>
                        <x-button variant="primary" size="lg">Large Editorial</x-button>
                    </div>

                    <div class="font-semibold mt-2">Badges & Grade Badges (<code>&lt;x-badge&gt;</code> & <code>&lt;x-grade-badge&gt;</code>)</div>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-badge variant="primary">Matematika</x-badge>
                        <x-badge variant="info">Kimia Stoikiometri</x-badge>
                        <x-badge variant="success">Tuntas / Published</x-badge>
                        <x-badge variant="warning">Mendekati Tenggat</x-badge>
                        <x-badge variant="danger">Terlambat</x-badge>
                        <x-grade-badge :score="94.5" letter="A" />
                    </div>

                    <div class="font-semibold mt-2">Progress Bar (<code>&lt;x-progress-bar&gt;</code>)</div>
                    <x-progress-bar :value="85" label="Ketuntasan Materi Kelas XI MIPA 1" variant="success" />
                </div>
            </div>

            <aside class="split-layout__aside">
                <x-alert variant="info" title="Informasi Kurikulum">
                    Semua rumus dirender otomatis di materi, soal, opsi, dan pembahasan.
                </x-alert>
                <x-alert variant="success" title="Validasi Unicode">
                    Karakter Aksara Jawa tersimpan utuh dengan <code>utf8mb4_unicode_ci</code>.
                </x-alert>
            </aside>
        </div>
    </x-section>

    <x-section title="4. Showcase Unified Learning Content Engine (4 Mata Pelajaran)" subtitle="Output langsung dari <x-content-renderer> untuk Matematika, Fisika, Kimia (mhchem), dan Bahasa Jawa.">
        <div class="surface-panel">
            <x-content-renderer :html="$sampleRendered" :fullWidth="true" />
        </div>
    </x-section>
</x-app-shell>
