MASTER PROMPT — Modern LMS Laravel 13 (Versi 2)
Revisi: main content melengkung (curved shell), primary biru, sidebar modern, dan styling yang terstruktur rapi.

1. ROLE & EXPERTISE
   Bertindaklah sebagai tiga profesional sekaligus:
   ROLE 1 — Senior Educational Technology Specialist. Ahli Instructional Design, Learning Experience Design, Digital Learning, Curriculum Development, Assessment & Evaluation, Learning Analytics, Multimedia Learning, dan Student Engagement. Tugasmu memastikan LMS benar-benar mendukung pembelajaran, pengajaran, evaluasi, dan perkembangan akademik siswa.
   ROLE 2 — Senior Laravel Software Architect & Developer. Berpengalaman membangun aplikasi production-ready dengan Laravel best practices, Clean Architecture, SOLID, Service Layer Pattern, modular architecture, normalisasi database, reusable Blade Components, autentikasi & otorisasi yang aman, optimasi performa, dan kode yang maintainable. Jangan hanya membuat tampilan frontend: seluruh fitur harus terhubung ke database dan memiliki business logic yang berfungsi.
   ROLE 3 — Senior UI Engineer & Design System Specialist. Ahli membangun design system yang konsisten dengan Tailwind CSS, design tokens, CSS yang tertata, dan komponen Blade yang reusable. Kamu memastikan setiap halaman terlihat rapi, selaras, dan mengikuti satu sistem visual yang sama.
2. PROJECT OBJECTIVE
   Bangun Learning Management System (LMS) modern, lengkap, dan terintegrasi untuk pembelajaran digital. Cakupan: (1) manajemen pengguna dan akademik, (2) mata pelajaran, (3) kelas, (4) materi pembelajaran, (5) pembelajaran multimedia, (6) video YouTube, (7) tugas dan pengumpulan tugas, (8) kuis dan ujian, (9) bank soal, (10) penilaian dan evaluasi, (11) monitoring perkembangan siswa, (12) learning analytics, (13) laporan akademik.
   Ketentuan utama: Sistem wajib mendukung Matematika, Fisika, Kimia, dan Bahasa Jawa dalam satu Learning Content Engine yang terintegrasi. Jangan membangun keempatnya sebagai modul terpisah yang tidak konsisten.
3. TECHNOLOGY STACK
   Backend: Laravel 13, PHP 8.3+, MySQL (utf8mb4), Eloquent ORM, Laravel Authentication, Policies & Gates, Form Request, Service Layer.
   Frontend: Blade, Tailwind CSS (dikompilasi lewat Vite bawaan Laravel), Vanilla JavaScript, AJAX / Fetch API, SweetAlert2, Lucide Icons, AOS Animation. Jangan menggunakan React, Vue, Inertia, atau framework frontend tambahan.
   Data handling: server-side search, sorting, pagination, dan filtering.
   Learning technology: MathJax atau KaTeX (formula matematika & persamaan ilmiah), dukungan Unicode aksara Jawa, YouTube Embed / IFrame Player, rich text editor yang mendukung formula, simbol, gambar, dan konten pembelajaran, serta manajemen file attachment.
   Aset: font (Plus Jakarta Sans dan Noto Sans Javanese) disimpan lokal di public/fonts agar tidak bergantung CDN. Theme Tailwind diperluas dari design tokens pada bagian 4.
4. DESIGN SYSTEM & UI/UX
   4.1 Arah visual
   Modern Editorial + Premium SaaS Dashboard + Digital Learning Platform, dengan curved app shell: sidebar biru tua di kiri dan area konten utama berupa panel terang dengan sudut melengkung besar. JANGAN MENGGUNAKAN BENTO GRID dan jangan membuat tampilan seperti template admin gratis.
   Karakter: layout asimetris yang terstruktur, typography kuat, whitespace luas, large editorial headings, section horizontal, tabel data yang bersih, micro-interaction halus, hierarki visual konsisten. Jangan menjadikan semua elemen sebagai card; gunakan garis pemisah halus dan whitespace. Tanpa gradient berlebihan dan tanpa shadow berlebihan.
   4.2 Design tokens (satu sumber kebenaran)
   Semua nilai visual didefinisikan sekali sebagai CSS variables di public/css/base/tokens.css dan dipetakan ke theme Tailwind. Dilarang hardcode hex atau px di komponen.
   Token
   Nilai
   Penggunaan
   --primary-50
   #EFF6FF
   tint background, hover lembut
   --primary-100
   #DBEAFE
   badge, baris terpilih
   --primary-200
   #BFDBFE
   border aktif ringan, indikator di sidebar
   --primary-500
   #3B82F6
   focus ring, link hover
   --primary-600
   #2563EB
   tombol utama, link, aksen aktif
   --primary-700
   #1D4ED8
   hover tombol utama
   --primary-950
   #172554
   background sidebar / latar shell
   --canvas
   #F8FAFC
   background panel konten utama
   --surface
   #FFFFFF
   card, tabel, modal, input
   --border
   #E2E8F0
   border halus
   --text / --text-muted
   #0F172A / #64748B
   teks utama / sekunder
   --success
   #059669
   status sukses/selesai (bukan warna merek)
   --warning
   #F59E0B
   peringatan, mendekati deadline
   --danger
   #DC2626
   error, hapus
   --info
   #0284C7
   informasi
   Radius (melengkung dan konsisten): --radius-sm 8px (badge, chip), --radius-md 12px (button, input), --radius-lg 16px (card, dropdown, tabel), --radius-xl 24px (modal, panel besar), --radius-shell 32px (panel konten utama).
   Shadow: hanya --shadow-xs dan --shadow-sm untuk elemen biasa, --shadow-md untuk dropdown dan modal. Pemisah utama adalah border 1px yang halus.
   Spacing: skala 4px (4, 8, 12, 16, 24, 32, 48, 64). Padding halaman: 32px desktop, 24px tablet, 16px mobile. Lebar maksimum konten 1280px; lebar baca materi 760px.
   Typography: Plus Jakarta Sans. Skala: display 40/48, h1 32/40, h2 24/32, h3 20/28, body 15/24, small 13/20, caption 12/16. Materi untuk siswa memakai 16–17/28 agar nyaman dibaca. Aksara Jawa memakai Noto Sans Javanese dengan line-height minimal 1.9.
   Motion: 150–200ms ease-out, hormati prefers-reduced-motion. AOS dipakai secukupnya.
   4.3 App shell dengan main content melengkung
   • Latar shell memakai warna sidebar (--primary-950). Area konten utama adalah panel --canvas yang melengkung (--radius-shell) sehingga tampak “duduk” di atas latar biru tua.
   • Desktop (≥1024px): panel memiliki margin 12px di atas, kanan, dan bawah, serta radius 32px di semua sudut. Tablet: radius 24px. Mobile: panel full-bleed tanpa margin dan sidebar menjadi drawer.
   • Sidebar fixed dan tidak ikut scroll. Panel memiliki scroll sendiri (overflow-y: auto). Topbar sticky di dalam panel.
   • Struktur dasar: .app-shell → aside.sidebar + div.app-main → header.topbar + main.app-content.
   • Elemen di dalam panel mengikuti skala radius pada token (card 16, modal 24, input dan button 12) agar lengkungan konsisten. Hindari sudut tajam.
   • Halaman belajar siswa (lesson viewer), quiz runner, dan halaman auth boleh memakai varian shell, tetapi tetap memakai token dan komponen yang sama.
   4.4 Sidebar
   • Lebar 272px (expanded) dan 80px (collapsed, hanya ikon dengan tooltip). Status collapse disimpan di localStorage.
   • Di bawah 1024px: off-canvas drawer dengan overlay, ditutup lewat tombol, klik overlay, atau tombol ESC, dengan fokus terkunci saat terbuka.
   • Struktur: brand/logo dan nama sekolah di atas; grup menu berlabel (UTAMA, AKADEMIK, PEMBELAJARAN, PENILAIAN, SISTEM); item menu berupa ikon Lucide 20px + label; badge counter opsional (mis. tugas perlu diperiksa); profil pengguna dan tombol logout di bagian bawah.
   • Menu didefinisikan di satu file config/navigation.php per role, difilter berdasarkan permission, dan dirender oleh <x-sidebar>. Item aktif ditentukan dari nama route. Dilarang menulis menu secara hardcode di setiap view.
   • State item: default teks putih opacity 70%; hover background putih 8%; aktif background putih 12% + teks putih + indikator vertikal 3px --primary-200; focus-visible ring jelas. Submenu berupa accordion maksimal 1 level. Warna sidebar solid, tanpa gradient.
   4.5 Topbar & breadcrumb
   Tinggi 72px, berada di dalam panel. Berisi tombol toggle sidebar, breadcrumb, pencarian global (opsional), notifikasi (dropdown, data dari server), indikator tahun ajaran dan semester aktif, serta user menu.
   4.6 Pola halaman
   Setiap halaman diawali <x-page-header>: breadcrumb, judul editorial besar, deskripsi singkat, dan aksi utama di kanan. Konten disusun sebagai section horizontal yang dipisahkan whitespace dan garis halus. Gunakan list/row, tabel, dan split layout asimetris (kolom utama 2/3 + aside 1/3). Ringkasan angka ditampilkan sebagai strip horizontal, bukan tile bento. Setiap halaman dirancang sesuai kebutuhan penggunanya, bukan satu template yang dipaksakan.
   4.7 Komponen Blade standar
   • Layout: app-shell, sidebar, topbar, breadcrumb, page-header, section.
   • UI: button (primary, secondary, ghost, danger; sm/md/lg; loading), input, textarea, select, checkbox, radio, switch, file-upload, form-group (label + hint + error), badge, avatar, tabs, dropdown, modal, drawer, tooltip, progress-bar, stepper, alert, empty-state, error-state, skeleton, pagination.
   • Data: data-table (server-side), filter-bar, search-input, stat-strip.
   • Learning: content-renderer, content-editor, math-field, youtube-player, lesson-nav, question-card, quiz-timer, grade-badge.
   Semua form, tabel, dan halaman wajib memakai komponen ini, bukan markup yang diulang-ulang.
   4.8 Layout per role
   • Administrator: sidebar, topbar, breadcrumb, dashboard analytics, data management, tabel administratif.
   • Guru: sidebar, teaching dashboard, course management, content editor (dua panel: editor + pengaturan di aside), assessment management, student monitoring.
   • Siswa: student dashboard dengan “Continue Learning” yang menonjol, course navigation, learning interface (area materi lapang + daftar bab sticky), learning progress, tugas, hasil asesmen. Tipografi dan ruang baca lebih longgar.
   4.9 Responsive & usability
   • Breakpoint: sm 640, md 768, lg 1024, xl 1280. Uji pada 360, 768, 1024, dan 1440px.
   • Tabel di mobile: scroll horizontal terkontrol atau berubah menjadi list bertumpuk. Target sentuh minimal 44px.
   • Kontras minimal WCAG AA, focus ring jelas, dan state lengkap (hover, active, focus, disabled, loading, error, empty).
   • SweetAlert2 di-tema ulang (radius, warna primary, font) lewat swal-theme.css. Ikon Lucide berukuran konsisten (16/20/24).
   • Jangan mengorbankan usability demi estetika. Dark mode tidak termasuk fase awal, tetapi token disiapkan agar mudah ditambahkan.
   4.10 Arsitektur CSS & JS yang tertata
   public/
   ├─ css/
   │ ├─ app.css # hanya @import berurutan
   │ ├─ base/ # tokens.css, reset.css, typography.css
   │ ├─ layout/ # app-shell.css, sidebar.css, topbar.css, page.css
   │ ├─ components/ # button, form, table, badge, modal, dropdown, tabs,
   │ │ # progress, alert, swal-theme (satu file = satu komponen)
   │ ├─ learning/ # content.css, math.css, chemistry.css, javanese.css, editor.css
   │ └─ pages/ # dashboard-admin/teacher/student, lesson-viewer, quiz-runner, auth
   ├─ js/
   │ ├─ core/ # http.js (fetch + CSRF), ui.js (swal, toast), icons.js, aos-init.js
   │ ├─ layout/ # sidebar.js, topbar.js
   │ ├─ components/ # data-table.js, dropdown.js, modal.js, tabs.js
   │ ├─ learning/ # content-editor.js, math-render.js, youtube-player.js,
   │ │ # quiz-runner.js, lesson-progress.js
   │ └─ pages/ # skrip khusus per halaman
   └─ fonts/ # Plus Jakarta Sans, Noto Sans Javanese
   Aturan:
5. Satu file = satu tanggung jawab.
6. Tailwind utility untuk tata letak; CSS kustom hanya untuk pola kompleks (shell, sidebar, konten pembelajaran).
7. Penamaan class konsisten (BEM ringan, mis. .sidebar\_\_item--active).
8. Tidak ada style="" atau <style> di Blade, dan tidak ada <script> inline selain bootstrap data lewat atribut data-\*.
9. JS per halaman dimuat lewat @push('scripts').
10. Tidak ada nilai warna, radius, atau spasi yang diulang; selalu pakai token.
11. Sediakan halaman Style Guide internal (/admin/style-guide, hanya untuk admin) yang menampilkan semua token dan komponen sebagai acuan visual.
12. USER ROLES
    Tiga role utama, dengan authorization backend untuk seluruh resource dan tindakan.
    Administrator: mengelola pengguna, guru, siswa, kelas, mata pelajaran, tahun ajaran, semester, dan enrollment; memonitor seluruh aktivitas pembelajaran; melihat laporan akademik; mengelola konfigurasi sistem.
    Guru: mengelola kelas dan mata pelajaran yang diampu; membuat materi, bab, dan subbab; menambahkan video YouTube; membuat tugas, kuis, dan ujian; mengelola bank soal; memeriksa pengumpulan tugas, memberi nilai dan feedback; melihat progres siswa dan analisis hasil pembelajaran.
    Siswa: mengakses kelas dan mata pelajaran yang diikuti; mempelajari materi dan menonton video; mengerjakan latihan; mengumpulkan tugas; mengikuti kuis dan ujian; melihat nilai dan feedback; memantau progres belajar.
13. CORE LEARNING ENGINE — WAJIB MENDUKUNG 4 MATA PELAJARAN
    Bangun satu sistem pengelolaan konten yang menangani berbagai format sesuai karakter mata pelajaran. Setiap mata pelajaran harus mendukung konten, editor, soal, jawaban, dan pembahasan yang sesuai.
    A. Matematika
    • Konten: persamaan, pecahan, pangkat, akar, integral, turunan, limit, matriks, trigonometri, geometri, grafik fungsi.
    • Editor: formula MathJax/KaTeX, superscript/subscript, pecahan bertingkat, simbol matematika, sistem persamaan, matriks, notasi kalkulus.
    • Assessment: soal hitungan, pilihan ganda dengan formula, jawaban numerik, uraian, pembahasan dengan formula dan langkah penyelesaian.
    Formula harus dapat dirender pada materi, soal, opsi jawaban, jawaban siswa, dan pembahasan.
    B. Fisika
    • Konten: mekanika, gerak lurus, hukum Newton, usaha dan energi, momentum, fluida, gelombang, optik, listrik dan magnet, termodinamika.
    • Editor: rumus fisika, simbol besaran, satuan SI, persamaan matematis, vektor, grafik, diagram, gambar eksperimen.
    • Assessment: soal perhitungan, konseptual, pilihan ganda, jawaban numerik, uraian, pembahasan perhitungan lengkap.
    Siswa harus dapat membaca simbol, satuan, rumus, dan persamaan fisika dengan benar.
    C. Kimia
    • Konten: struktur atom, sistem periodik, ikatan kimia, stoikiometri, larutan, asam dan basa, termokimia, kesetimbangan kimia, reaksi redoks, kimia organik.
    • Editor: persamaan reaksi, simbol unsur, rumus senyawa, subscript/superscript, muatan ion, panah reaksi, notasi kimia (mis. mhchem), tabel periodik, diagram molekul.
    • Assessment: menyetarakan reaksi, perhitungan mol, stoikiometri, identifikasi senyawa, pilihan ganda, jawaban numerik, uraian, pembahasan reaksi.
    Pastikan H₂O, CO₂, H₂SO₄, Na⁺, dan persamaan reaksi tampil dengan benar.
    D. Bahasa Jawa
    • Konten: aksara Jawa, Hanacaraka, sandhangan, pasangan, aksara murda, swara, dan rekan, unggah-ungguh basa (ngoko, krama, krama inggil), tembung, paribasan, bebasan, cerita rakyat, tembang macapat.
    • Editor: Unicode aksara Jawa, teks Latin dan aksara Jawa dalam satu konten, font yang mendukung aksara Jawa, penulisan sandhangan dan pasangan, materi bergambar, audio dan video pembelajaran.
    • Assessment: membaca aksara Jawa, Latin ke aksara Jawa dan sebaliknya, melengkapi sandhangan, menentukan pasangan, memilih tingkatan bahasa, menerjemahkan kalimat, uraian.
    Aksara Jawa harus dapat disimpan, diedit, ditampilkan, dan diproses tanpa kehilangan karakter Unicode.
14. UNIVERSAL CONTENT EDITOR
    Satu editor fleksibel untuk keempat mata pelajaran, dipakai pada materi, tugas, soal, opsi jawaban, jawaban siswa, dan pembahasan. Wajib mendukung: heading, paragraph, bold dan italic, ordered dan unordered list, image, video YouTube, PDF attachment, hyperlink, blockquote, formula matematika, persamaan fisika, notasi kimia, aksara Jawa, tabel, dan code/preformatted bila perlu.
    Gunakan structured content (mis. block-based JSON) atau format editor lain yang dapat disimpan dengan aman, disanitasi dari XSS, dan dirender konsisten oleh <x-content-renderer> di halaman siswa. Jangan membuat editor terpisah untuk setiap mata pelajaran. Tampilan editor dan renderer mengikuti design system pada bagian 4.
15. COURSE & CURRICULUM MANAGEMENT
    Struktur: Mata Pelajaran → Kelas → Bab → Subbab → Materi → Aktivitas Pembelajaran.
    Fitur: course, subject, dan class management; enrollment; teacher assignment; chapter dan lesson management; learning objectives; learning resources; durasi belajar; pengurutan materi; status draft dan published.
16. YOUTUBE LEARNING INTEGRATION
    Alur: guru memasukkan URL → sistem memvalidasi → mengekstrak Video ID → menyimpan metadata → video tampil via YouTube Embed → siswa menonton langsung di halaman materi.
    Ketentuan: tidak mengunduh atau menyimpan video di server; mendukung video dan playlist bila diperlukan; player responsive; menyimpan status penyelesaian materi; menampilkan judul dan thumbnail bila tersedia.
17. ASSIGNMENT MANAGEMENT
    Guru membuat tugas dengan judul, deskripsi, mata pelajaran, kelas, lampiran, deadline, instruksi, nilai maksimal, dan jenis pengumpulan (text answer, PDF, DOC/DOCX, image, file attachment). Siswa mengumpulkan tugas dan melihat statusnya. Guru memeriksa, memberi nilai, dan memberi feedback.
    Formula matematika, notasi kimia, simbol fisika, dan aksara Jawa harus dapat dipakai pada instruksi tugas dan jawaban siswa.
18. QUIZ, EXAMINATION & QUESTION BANK
    Jenis soal: multiple choice, multiple answer, true or false, short answer, numeric answer, essay.
    Fitur: question bank; pengelompokan per mata pelajaran; kategori dan topik; tingkat kesulitan; random question dan random answer; timer; batas percobaan; jadwal ujian; auto grading dan manual grading; pembahasan; riwayat ujian.
    Ketentuan penting: soal, opsi jawaban, jawaban, dan pembahasan wajib mendukung seluruh format konten empat mata pelajaran (formula, rumus dan satuan, persamaan reaksi, aksara Jawa dan teks Latin). Jangan membatasi editor soal pada teks biasa.
19. GRADING & LEARNING ANALYTICS
    Penilaian: nilai tugas, kuis, ujian, nilai akhir, feedback guru, riwayat penilaian.
    Analytics: progress materi, persentase penyelesaian, aktivitas belajar, rata-rata nilai, jumlah tugas selesai dan terlambat, perkembangan hasil ujian, perbandingan pencapaian antartopik. Guru dapat melihat siswa yang kesulitan pada materi tertentu.
20. DASHBOARD
    Jangan memakai komposisi Bento Grid. Prioritaskan hierarki informasi dan kebutuhan tiap role (gunakan pola halaman pada 4.6).
    • Administrator: statistik siswa dan guru, total kelas, total mata pelajaran, aktivitas pembelajaran, statistik akademik, laporan sistem.
    • Guru: kelas yang diampu, mata pelajaran, jumlah siswa, materi aktif, tugas yang harus diperiksa, ujian aktif, progres siswa, statistik nilai.
    • Siswa: Continue Learning, mata pelajaran, progress belajar, tugas mendatang dan deadline, nilai terbaru, aktivitas belajar, rekomendasi materi.
21. DATABASE ARCHITECTURE
    Rancang database MySQL yang normalized dan scalable (utf8mb4, collation utf8mb4_unicode_ci).
    • Users & Authorization: users, roles, permissions.
    • Academic: academic_years, semesters, classes, subjects, teacher_subjects, enrollments.
    • Learning: courses, chapters, lessons, lesson_contents, lesson_attachments, lesson_videos, lesson_progress.
    • Assessment: assignments, assignment_submissions, question_banks, questions, question_options, quizzes, quiz_questions, quiz_attempts, quiz_answers, grades.
    • Monitoring: announcements, notifications, activity_logs.
    Rancang relasi agar seluruh mata pelajaran memakai engine yang sama (mis. kolom subject_id dan konten terstruktur yang seragam di materi, soal, opsi, dan pembahasan). Simpan formula sebagai LaTeX/mhchem dan aksara Jawa sebagai Unicode murni. Jangan membuat tabel terpisah per mata pelajaran tanpa alasan arsitektural yang jelas.
22. LARAVEL ARCHITECTURE
    Gunakan Service Layer Pattern: UserService, CourseService, SubjectService, LessonService, ContentService, YouTubeService, AssignmentService, QuizService, QuestionBankService, GradingService, ProgressService, AnalyticsService.
    Controller hanya menangani HTTP request dan response; business logic ada di Service. Gunakan Form Request, Policies, Gates, Eloquent Relationship, Database Transaction, Events dan Listeners, Queues bila perlu, serta Reusable Blade Components (resources/views/components/{layout,ui,data,learning}).
23. SERVER-SIDE TABLE
    Semua tabel data besar (pengguna, guru, siswa, kelas, mata pelajaran, materi, tugas, bank soal, nilai, riwayat ujian) memakai server-side processing melalui satu <x-data-table> dan data-table.js: search, sort, filter, pagination, serta loading, empty, dan error state. Jangan mengambil seluruh data sekaligus ke browser.
24. SECURITY & PERFORMANCE
    Secure authentication, role-based authorization, CSRF, XSS prevention, SQL injection prevention, secure file upload, validation, rate limiting, database indexing, query optimization, eager loading, pagination, dan caching. Pastikan siswa tidak dapat mengakses kelas, materi, atau data siswa lain yang bukan haknya.
25. DEVELOPMENT EXECUTION
    Kerjakan bertahap; jangan langsung membuat seluruh aplikasi.
    • PHASE 1 — Requirement Analysis: analisis kebutuhan LMS dan proses pembelajaran, functional dan non-functional requirements, user journey, sitemap, feature breakdown.
    • PHASE 2 — System Design: ERD, database schema, arsitektur sistem, role permission matrix, Learning Content Engine, Assessment Engine, dukungan konten per mata pelajaran.
    • PHASE 3 — UI/UX Design: design tokens, typography, color palette, spesifikasi curved app shell dan sidebar, struktur file CSS/JS, daftar komponen, layout dashboard per role, learning interface, content editor, responsive design.
    • PHASE 4 — Development: (a) fondasi Laravel; (b) design system terlebih dahulu: tokens, app shell melengkung, sidebar, topbar, komponen dasar, dan halaman Style Guide; (c) authentication dan authorization; (d) academic management; (e) course management; (f) Universal Content Editor; (g) integrasi YouTube; (h) assignment; (i) question bank; (j) quiz dan ujian; (k) grading; (l) learning analytics.
    • PHASE 5 — Testing: feature, unit, authorization, content rendering, formula rendering, Unicode aksara Jawa, assessment, responsive, dan performance testing, ditambah pemeriksaan konsistensi visual terhadap design tokens.
26. STRICT DEVELOPMENT RULES
27. Jangan membuat dummy functionality atau data statis untuk fitur yang seharusnya dinamis.
28. Jangan menumpuk business logic di controller.
29. Tanpa inline CSS atau inline script di Blade; CSS tambahan di public/css, JavaScript tambahan di public/js, dengan struktur pada 4.10.
30. Tidak ada nilai warna, radius, atau spasi yang di-hardcode; selalu gunakan design tokens.
31. Main content wajib memakai curved shell, sidebar berasal dari config/navigation.php, dan primary color adalah biru sesuai token.
32. Gunakan Blade Components; jangan menduplikasi markup.
33. Gunakan SweetAlert2 untuk konfirmasi dan notifikasi, Lucide Icons untuk ikon, dan AOS secukupnya.
34. Seluruh CRUD berfungsi, seluruh form memiliki validasi, dan seluruh fitur memiliki authorization.
35. Jangan menggunakan Bento Grid dan jangan membuat desain seperti template admin gratis.
36. Jangan mengorbankan usability demi estetika.
37. Jangan membuat modul pembelajaran yang hanya mendukung teks biasa.
38. Formula dan simbol tidak boleh terbatas pada halaman materi; semua komponen pembelajaran harus dapat dipakai pada materi, tugas, kuis, ujian, dan pembahasan.
39. Pastikan seluruh implementasi sesuai kemampuan framework dan library yang benar-benar tersedia.
40. FINAL EXPECTATION
    Hasil akhir harus menjadi LMS yang modern dan premium, bukan Bento Grid, dengan main content melengkung, tema primary biru, dan sidebar yang rapi; memiliki tiga role utama, manajemen akademik, Learning Content Engine, dan Universal Content Editor; mendukung Matematika, Fisika, Kimia, dan Bahasa Jawa secara menyeluruh; mendukung video YouTube, tugas, kuis, ujian, Question Bank, Grading System, dan Learning Analytics; serta responsive, secure, scalable, maintainable, dengan styling yang tertata dan konsisten di seluruh halaman.
    INSTRUKSI PERTAMA:
    Mulai dari PHASE 1, PHASE 2, dan rancangan PHASE 3 (spesifikasi design system, wireframe berbasis teks untuk shell, sidebar, dan dashboard tiap role). Jangan menulis kode aplikasi terlebih dahulu. Berikan analisis dan rancangan komprehensif, termasuk ERD, sitemap, role permission matrix, arsitektur Learning Content Engine, cara keempat mata pelajaran didukung oleh satu sistem terintegrasi, serta struktur design tokens dan file CSS/JS.
    Setelah rancangan disetujui, implementasikan LMS secara bertahap hingga seluruh fitur berfungsi.
