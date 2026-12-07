<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk ke Portal Akademik — {{ config('app.name', 'MyLearning LMS') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ file_exists(public_path('css/app.css')) ? filemtime(public_path('css/app.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/pages/auth.css') }}?v={{ file_exists(public_path('css/pages/auth.css')) ? filemtime(public_path('css/pages/auth.css')) : time() }}">
</head>
<body>
    @if (session('success'))
        <div class="hidden" data-flash-message="{{ session('success') }}" data-flash-type="success"></div>
    @elseif (session('error'))
        <div class="hidden" data-flash-message="{{ session('error') }}" data-flash-type="error"></div>
    @endif

    <div class="auth-shell">
        <div class="auth-panel">
            <div class="auth-panel__visual">
                <img
                    src="{{ asset('images/auth-illustration.jpg') }}"
                    alt="Ilustrasi Ekosistem Pembelajaran Digital MyLearning LMS"
                    class="auth-panel__illustration"
                >
            </div>

            <div class="auth-panel__form">
                <div class="auth-panel__brand">
                    <div class="sidebar__logo" aria-hidden="true">
                        <i data-lucide="graduation-cap" class="sidebar__icon"></i>
                    </div>
                    <div>
                        <div class="auth-panel__brand-title">{{ config('app.name', 'MyLearning LMS') }}</div>
                        <div class="auth-panel__brand-sub">{{ config('navigation.school_name') }}</div>
                    </div>
                </div>

                <div class="auth-panel__form-header">
                    <div class="page-header__eyebrow">AUTENTIKASI PENGGUNA</div>
                    <h1 class="text-h2 mt-1">Masuk ke Ruang Akademik</h1>
                    <p class="text-small text-muted mt-1">Gunakan kredensial akun Administrator, Guru Pengampu, atau Siswa.</p>
                </div>

                @if ($errors->any() || session('success') || session('error'))
                    <div class="auth-panel__alerts">
                        @if ($errors->any())
                            <x-alert variant="danger" title="Gagal Masuk">
                                {{ $errors->first() }}
                            </x-alert>
                        @endif

                        @if (session('success'))
                            <x-alert variant="success" title="Informasi">
                                {{ session('success') }}
                            </x-alert>
                        @endif

                        @if (session('error'))
                            <x-alert variant="danger" title="Perhatian">
                                {{ session('error') }}
                            </x-alert>
                        @endif
                    </div>
                @endif

                <form method="POST" action="{{ route('login.attempt') }}">
                    @csrf
                    <x-input
                        name="email"
                        type="email"
                        label="Alamat Email Sekolah"
                        placeholder="nama@mylearning.sch.id"
                        autocomplete="email"
                        :value="old('email', 'siswa@mylearning.sch.id')"
                        :required="true"
                    />

                    <x-input
                        name="password"
                        type="password"
                        label="Kata Sandi"
                        placeholder="Masukkan kata sandi"
                        autocomplete="current-password"
                        value="password"
                        :required="true"
                    />

                    <div class="auth-panel__remember">
                        <x-checkbox name="remember" label="Ingat sesi saya di perangkat ini" />
                    </div>

                    <x-button type="submit" variant="primary" size="lg" icon="log-in" class="w-full">
                        Masuk ke Portal Pembelajaran
                    </x-button>
                </form>

                <div class="demo-credentials">
                    <div class="demo-credentials__header">
                        <span>Isi Cepat Akun Demo</span>
                        <span>Password: <code>password</code></span>
                    </div>
                    <div class="demo-credentials__grid">
                        <button type="button" class="demo-credential-btn" data-demo-email="admin@mylearning.sch.id" data-demo-password="password">
                            <span class="demo-credential-btn__info">
                                <span class="demo-credential-btn__name">Dr. Arya Wijaya</span>
                                <span class="demo-credential-btn__email">Administrator</span>
                            </span>
                            <x-badge variant="primary">Admin</x-badge>
                        </button>
                        <button type="button" class="demo-credential-btn" data-demo-email="guru.matematika@mylearning.sch.id" data-demo-password="password">
                            <span class="demo-credential-btn__info">
                                <span class="demo-credential-btn__name">Drs. Hendra Kusuma</span>
                                <span class="demo-credential-btn__email">Guru Matematika</span>
                            </span>
                            <x-badge variant="info">Mat</x-badge>
                        </button>
                        <button type="button" class="demo-credential-btn" data-demo-email="guru.fisika@mylearning.sch.id" data-demo-password="password">
                            <span class="demo-credential-btn__info">
                                <span class="demo-credential-btn__name">Bambang Wicaksono, M.Sc.</span>
                                <span class="demo-credential-btn__email">Guru Fisika</span>
                            </span>
                            <x-badge variant="info">Fisika</x-badge>
                        </button>
                        <button type="button" class="demo-credential-btn" data-demo-email="guru.kimia@mylearning.sch.id" data-demo-password="password">
                            <span class="demo-credential-btn__info">
                                <span class="demo-credential-btn__name">Ratna Pratiwi, M.Si.</span>
                                <span class="demo-credential-btn__email">Guru Kimia</span>
                            </span>
                            <x-badge variant="info">Kimia</x-badge>
                        </button>
                        <button type="button" class="demo-credential-btn" data-demo-email="guru.jawa@mylearning.sch.id" data-demo-password="password">
                            <span class="demo-credential-btn__info">
                                <span class="demo-credential-btn__name">KRT. Suryo Hadiningrat</span>
                                <span class="demo-credential-btn__email">Guru Bahasa Jawa</span>
                            </span>
                            <x-badge variant="warning">Jawa</x-badge>
                        </button>
                        <button type="button" class="demo-credential-btn" data-demo-email="siswa.sd@mylearning.sch.id" data-demo-password="password">
                            <span class="demo-credential-btn__info">
                                <span class="demo-credential-btn__name">Budi Santoso</span>
                                <span class="demo-credential-btn__email">Kelas 5 SD Prestasi</span>
                            </span>
                            <x-badge variant="success">SD</x-badge>
                        </button>
                        <button type="button" class="demo-credential-btn" data-demo-email="siswa.smp@mylearning.sch.id" data-demo-password="password">
                            <span class="demo-credential-btn__info">
                                <span class="demo-credential-btn__name">Siti Rahmawati</span>
                                <span class="demo-credential-btn__email">Kelas VIII Unggulan</span>
                            </span>
                            <x-badge variant="success">SMP</x-badge>
                        </button>
                        <button type="button" class="demo-credential-btn" data-demo-email="siswa@mylearning.sch.id" data-demo-password="password">
                            <span class="demo-credential-btn__info">
                                <span class="demo-credential-btn__name">Nadya Putri Maharani</span>
                                <span class="demo-credential-btn__email">Siswa XI MIPA 1</span>
                            </span>
                            <x-badge variant="success">SMA</x-badge>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="{{ asset('vendor/lucide/lucide.min.js') }}" defer></script>
    <script src="{{ asset('vendor/sweetalert2/sweetalert2.all.min.js') }}" defer></script>
    <script src="{{ asset('js/core/ui.js') }}?v={{ file_exists(public_path('js/core/ui.js')) ? filemtime(public_path('js/core/ui.js')) : time() }}" defer></script>
    <script src="{{ asset('js/core/icons.js') }}" defer></script>
</body>
</html>
