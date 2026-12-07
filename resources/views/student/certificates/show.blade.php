<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sertifikat Kelulusan — {{ $course->title }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ file_exists(public_path('css/app.css')) ? filemtime(public_path('css/app.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/pages/certificate.css') }}?v={{ file_exists(public_path('css/pages/certificate.css')) ? filemtime(public_path('css/pages/certificate.css')) : time() }}">
</head>
<body class="certificate-body">
    {{-- Toolbar (No Print) --}}
    <div class="certificate-toolbar no-print">
        <a href="{{ route('student.certificates.index') }}" class="btn btn--secondary btn--sm">
            <i data-lucide="arrow-left" class="w-4 h-4 mr-1.5"></i>
            Kembali ke Daftar Sertifikat
        </a>
        <div class="flex items-center gap-2">
            <button type="button" onclick="window.print()" class="btn btn--primary btn--sm">
                <i data-lucide="printer" class="w-4 h-4 mr-1.5"></i>
                Cetak / Simpan PDF
            </button>
        </div>
    </div>

    {{-- CERTIFICATE SHEET --}}
    <div class="certificate-sheet">
        {{-- Watermark Ornaments --}}
        <div class="certificate-watermark certificate-watermark--br"></div>
        <div class="certificate-watermark certificate-watermark--tl"></div>

        <div class="certificate-inner-frame">
            {{-- Institutional Header --}}
            <div class="certificate-header">
                <div class="certificate-logo">
                    ML
                </div>
                <div class="certificate-institution">
                    <div class="certificate-institution__name">{{ $platformName }}</div>
                    <div class="certificate-institution__sub">Kredensial Digital Resmi &bull; Terverifikasi Sah</div>
                </div>
            </div>

            <h1 class="certificate-title">
                SERTIFIKAT KELULUSAN
            </h1>
            <p class="certificate-subtitle">
                Certificate of Completion &amp; Academic Mastery
            </p>

            <div class="certificate-divider"></div>

            <p class="certificate-award-text">
                Sertifikat ini secara resmi diberikan dan dianugerahkan kepada:
            </p>

            {{-- Student Name --}}
            <div class="certificate-recipient">
                {{ $user->name }}
            </div>

            <p class="certificate-reason">
                Atas keberhasilan menyelesaikan seluruh modul kurikulum pembelajaran digital, materi interaktif, video, penugasan mandiri, dan evaluasi capaian kompetensi pada kursus:
            </p>

            {{-- Course Title & Subject Card --}}
            <div class="certificate-course-card">
                <div class="certificate-course-card__subject">{{ $course->subject?->name ?? 'Mata Pelajaran' }}</div>
                <div class="certificate-course-card__title">{{ $course->title }}</div>
                @if ($grade)
                    <div class="certificate-course-card__grade">
                        Predikat: <strong class="text-text font-bold">Tuntas</strong> (Nilai Evaluasi: {{ number_format((float) $grade->final_score, 1) }} / Huruf Mutu: {{ $grade->letter_grade }})
                    </div>
                @endif
            </div>

            {{-- Signatures & Metadata Footer --}}
            <div class="certificate-footer">
                <div class="certificate-credential">
                    <div class="text-caption font-bold text-muted uppercase tracking-wider">Nomor Kredensial</div>
                    <div class="certificate-credential__number">{{ $certNumber }}</div>
                    <div class="text-caption text-muted mt-0.5">Diterbitkan: {{ $issuedDate->translatedFormat('d F Y') }}</div>
                </div>

                <div class="text-center">
                    <div class="certificate-seal">
                        <i data-lucide="shield-check" class="w-6 h-6 text-primary-600"></i>
                        <span class="certificate-seal__text">VERIFIED</span>
                    </div>
                </div>

                <div class="certificate-signature">
                    <div class="certificate-signature__name">{{ $course->teacher?->name ?? 'Instruktur Pengampu' }}</div>
                    <div class="certificate-signature__role">Instruktur &amp; Tim Pengembang Kurikulum</div>
                    <div class="certificate-signature__status">
                        <i data-lucide="check-circle" class="w-3.5 h-3.5"></i>
                        Sah &amp; Tercatat Sistem
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="{{ asset('vendor/lucide/lucide.min.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });
    </script>
</body>
</html>
