<x-app-shell title="Learning Analytics Guru" :breadcrumbs="[['label' => 'Guru', 'url' => route('teacher.dashboard')], ['label' => 'Learning Analytics']]">
    <x-page-header
        eyebrow="LEARNING ANALYTICS & MONITORING"
        title="Analisis Hasil Pembelajaran & Ketuntasan Topik"
        description="Identifikasi ketuntasan antartopik serta pantau siswa yang mengalami kesulitan pada materi tertentu."
    />

    <x-stat-strip :items="[
        ['label' => 'Kursus Diampu', 'value' => $stats['courses_count'], 'meta' => 'Semester aktif'],
        ['label' => 'Total Siswa', 'value' => $stats['students_count'], 'meta' => 'Dipantau secara aktif'],
        ['label' => 'Rata-rata Nilai', 'value' => $stats['avg_course_score'], 'meta' => 'Skala 0 - 100'],
        ['label' => 'Siswa Perlu Pendampingan', 'value' => $atRiskStudents->count(), 'meta' => 'Skor di bawah KKM 75'],
    ]" />

    <div class="split-layout">
        <div class="split-layout__main">
            {{-- Diagnostic Heatmap: Topik Sulit & Rekomendasi Remedial --}}
            <x-section title="Diagnostik Topik Sulit & Butir Soal Bermasalah" subtitle="Peta konsep di mana siswa paling sering salah menjawab butir soal kuis & evaluasi.">
                <div class="surface-panel flex flex-col gap-4 mb-6">
                    @php
                        $strugglingTopics = collect($topicAnalytics)->filter(fn ($t) => $t['accuracy_percent'] < 75);
                    @endphp

                    @if ($strugglingTopics->isNotEmpty())
                        <div class="learning-callout learning-callout--warning mb-2">
                            <div class="learning-callout__title">⚠️ Peringatan Pembelajaran Diagnostik</div>
                            <div class="learning-callout__body text-small">
                                Terdapat <strong>{{ $strugglingTopics->count() }} topik</strong> dengan tingkat akurasi di bawah 75%. Pertimbangkan untuk memberikan materi penguatan atau remedial pada subtopik terkait.
                            </div>
                        </div>
                    @endif

                    <div class="diagnostic-topic-grid">
                        @foreach ($topicAnalytics as $topic)
                            @php
                                $isHard = $topic['accuracy_percent'] < 60;
                                $isMedium = $topic['accuracy_percent'] >= 60 && $topic['accuracy_percent'] < 75;
                                $cardModifier = $isHard ? 'diagnostic-topic-card--danger' : ($isMedium ? 'diagnostic-topic-card--warning' : 'diagnostic-topic-card--success');
                            @endphp
                            <div class="diagnostic-topic-card {{ $cardModifier }}">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-caption font-bold text-muted">{{ $topic['subject_name'] }}</span>
                                    <x-badge :variant="$isHard ? 'danger' : ($isMedium ? 'warning' : 'success')">
                                        {{ $topic['status'] }} ({{ $topic['accuracy_percent'] }}%)
                                    </x-badge>
                                </div>
                                <div class="font-bold text-body">{{ $topic['topic_label'] }}</div>
                                <div class="text-caption text-muted">
                                    Akurasi Siswa: {{ $topic['correct_responses'] }} benar dari {{ $topic['total_responses'] }} jawaban ({{ 100 - $topic['accuracy_percent'] }}% tingkat kesalahan)
                                </div>
                                <x-progress-bar :value="$topic['accuracy_percent']" :variant="$isHard ? 'danger' : ($isMedium ? 'warning' : 'success')" />
                            </div>
                        @endforeach
                    </div>
                </div>
            </x-section>

            <x-section title="Perbandingan Pencapaian Antartopik" subtitle="Persentase akurasi jawaban siswa per topik kompetensi.">
                <div class="surface-panel flex flex-col gap-4">
                    @forelse ($topicAnalytics as $topic)
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <div>
                                    <span class="font-semibold">{{ $topic['topic_label'] }}</span>
                                    <span class="text-caption text-muted ml-2">({{ $topic['correct_responses'] }}/{{ $topic['total_responses'] }} benar)</span>
                                </div>
                                <x-badge :variant="$topic['accuracy_percent'] >= 75 ? 'success' : 'warning'">
                                    {{ $topic['status'] }}
                                </x-badge>
                            </div>
                            <x-progress-bar :value="$topic['accuracy_percent']" variant="primary" />
                        </div>
                    @empty
                        <x-empty-state title="Belum Ada Data Analisis Topik" />
                    @endforelse
                </div>
            </x-section>
        </div>

        <aside class="split-layout__aside">
            <div class="surface-panel">
                <h3 class="text-h3 mb-3">Siswa yang Membutuhkan Pendampingan</h3>
                <div class="flex flex-col gap-3">
                    @forelse ($atRiskStudents as $risk)
                        <div class="at-risk-item">
                            <div class="font-bold">{{ $risk->student?->name }}</div>
                            <div class="text-caption text-muted">
                                {{ $risk->course?->title }} • Nilai Akhir: <strong>{{ $risk->final_score }} ({{ $risk->letter_grade }})</strong>
                            </div>
                        </div>
                    @empty
                        <p class="text-small text-muted">Seluruh siswa di kelas Anda telah melampaui batas KKM.</p>
                    @endforelse
                </div>
            </div>
        </aside>
    </div>
</x-app-shell>

