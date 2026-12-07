<x-app-shell :title="$lesson->title" :breadcrumbs="[
    ['label' => 'Mata Pelajaran', 'url' => route('student.courses.index')],
    ['label' => $course->title, 'url' => route('student.courses.show', $course)],
    ['label' => $lesson->title],
]">
    <x-page-header
        :eyebrow="$course->subject?->code . ' • ' . ($lesson->chapter?->title ?? 'Kurikulum') . ' • ESTIMASI ' . $lesson->estimated_duration_minutes . ' MENIT'"
        :title="$lesson->title"
        :description="$lesson->learning_objectives"
    >
        <x-slot:actions>
            @if ($currentProgress->status === 'completed')
                <x-badge variant="success">Materi Telah Selesai Dipelajari</x-badge>
            @else
                <x-badge variant="primary">Sedang Dipelajari</x-badge>
            @endif
            <x-button :href="route('student.courses.show', $course)" variant="secondary" size="sm" icon="list">
                Daftar Bab
            </x-button>
            <x-button type="button" variant="secondary" size="sm" icon="maximize-2" data-focus-mode-toggle>
                Mode Fokus
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="lesson-viewer-layout">
        <article class="lesson-reader-card">
            <div class="lesson-reader-card__meta">
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge variant="primary">{{ $course->subject?->typeLabel() }}</x-badge>
                    <x-badge variant="neutral">Bab {{ $lesson->chapter?->sort_order ?? 1 }} • Subbab {{ $lesson->sort_order }}</x-badge>
                    <x-badge variant="info">Waktu Baca ±{{ $lesson->estimated_duration_minutes }} Menit</x-badge>
                    <x-badge variant="success"><span data-study-timer>Durasi Aktif: 00:00</span></x-badge>
                </div>
                <span class="text-caption text-muted">
                    Instruktur: {{ $course->teacher?->name ?? '-' }}
                </span>
            </div>

            @if ($lesson->learning_objectives)
                <div class="lesson-reader-card__objectives">
                    <div class="text-caption font-bold text-primary-700">TUJUAN PEMBELAJARAN SUBBAB INI</div>
                    <div class="text-small">{{ $lesson->learning_objectives }}</div>
                </div>
            @endif

            @if ($lesson->videos->isNotEmpty())
                <div class="flex flex-col gap-4">
                    @foreach ($lesson->videos as $video)
                        <x-youtube-player :video="$video" />
                    @endforeach
                </div>
            @endif

            @if ($lesson->content)
                <x-content-renderer
                    :html="$lesson->content->rendered_html"
                    :json="$lesson->content->content_json"
                    :fullWidth="true"
                />
            @else
                <x-empty-state title="Materi Sedang Disiapkan oleh Guru" />
            @endif

            @if ($lesson->attachments->isNotEmpty())
                <div class="pt-6 border-t border-border">
                    <h3 class="text-h3 mb-3">Lampiran & Lembar Kerja Materi</h3>
                    <div class="row-list">
                        @foreach ($lesson->attachments as $att)
                            <div class="row-list__item">
                                <div>
                                    <div class="font-semibold">{{ $att->title }}</div>
                                    <div class="text-caption text-muted">{{ $att->file_name }} ({{ $att->formattedSize() }})</div>
                                </div>
                                <x-button :href="route('student.attachments.download', [$course, $att])" variant="secondary" size="sm" icon="download">
                                    Unduh Modul
                                </x-button>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="lesson-reader-card__footer">
                <x-button :href="route('student.courses.show', $course)" variant="secondary" icon="arrow-left">
                    Kembali ke Daftar Bab
                </x-button>

                <form method="POST" action="{{ route('student.lessons.complete', [$course, $lesson]) }}" data-lesson-complete-form>
                    @csrf
                    <input type="hidden" name="time_spent_seconds" value="120">
                    @if ($nextLesson)
                        <input type="hidden" name="next_lesson_id" value="{{ $nextLesson->id }}">
                    @endif
                    <x-button type="submit" variant="primary" size="lg" icon="check-circle-2">
                        {{ $nextLesson ? 'Tandai Selesai & Lanjut Materi Berikutnya' : 'Tandai Selesai Dipelajari' }}
                    </x-button>
                </form>
            </div>

            {{-- Forum Tanya Jawab & Diskusi Materi --}}
            <section class="lesson-discussions" id="discussions-section">
                <div class="lesson-discussions__header">
                    <div class="lesson-discussions__heading-group">
                        <div class="lesson-discussions__title-row">
                            <span class="lesson-discussions__icon-wrap">
                                <i data-lucide="messages-square" class="lesson-discussions__icon"></i>
                            </span>
                            <h3 class="lesson-discussions__title">Tanya Jawab & Diskusi Materi</h3>
                        </div>
                        <p class="lesson-discussions__subtitle">Diskusikan rumus, persamaan reaksi, aksara Jawa, atau konsep subbab ini bersama guru dan rekan sekelas.</p>
                    </div>
                    <x-badge variant="primary" class="lesson-discussions__count">
                        <i data-lucide="message-circle" class="w-3.5 h-3.5"></i>
                        {{ $lesson->discussions->count() }} Diskusi
                    </x-badge>
                </div>

                {{-- Form Kirim Pertanyaan Baru --}}
                <form method="POST" action="{{ route('student.lessons.discussions.store', [$course, $lesson]) }}" class="discussion-composer">
                    @csrf
                    <div class="discussion-composer__header">
                        <x-avatar :name="auth()->user()->name" size="sm" />
                        <div class="discussion-composer__meta">
                            <span class="discussion-composer__author">{{ auth()->user()->name }}</span>
                            <span class="discussion-composer__hint">Pertanyaan baru atau catatan diskusi materi</span>
                        </div>
                    </div>

                    <div class="discussion-composer__editor">
                        <x-content-editor
                            name="comment_text"
                            jsonName="comment_json"
                            :subjectContext="$course->subject?->subject_type ?? 'general'"
                            label="Tuliskan Pertanyaan / Catatan Diskusi (Mendukung Formula & Aksara Jawa)"
                            :rows="3"
                            :compact="true"
                        />
                    </div>

                    <div class="discussion-composer__footer">
                        <x-button type="submit" variant="primary" size="md" icon="send">
                            Kirim Diskusi
                        </x-button>
                    </div>
                </form>

                {{-- Daftar Komentar & Tanggapan --}}
                <div class="discussion-feed">
                    @forelse ($lesson->discussions as $disc)
                        <div class="discussion-card">
                            <div class="discussion-card__header">
                                <div class="discussion-card__author">
                                    <x-avatar :name="$disc->user?->name" size="sm" />
                                    <div class="discussion-card__author-info">
                                        <div class="discussion-card__author-name-row">
                                            <span class="discussion-card__author-name">{{ $disc->user?->name }}</span>
                                            @if ($disc->user?->isTeacher())
                                                <x-badge variant="primary">Instruktur</x-badge>
                                            @elseif ($disc->user?->isAdmin())
                                                <x-badge variant="warning">Admin</x-badge>
                                            @else
                                                <x-badge variant="neutral">Siswa</x-badge>
                                            @endif
                                        </div>
                                        <span class="discussion-card__timestamp">
                                            {{ $disc->created_at->diffForHumans() }}
                                        </span>
                                    </div>
                                </div>
                                <div class="discussion-card__actions">
                                    <button type="button" class="btn btn--secondary btn--sm discussion-card__reply-btn" data-reply-toggle="{{ $disc->id }}">
                                        <i data-lucide="reply" class="w-3.5 h-3.5"></i>
                                        <span>Balas</span>
                                    </button>
                                </div>
                            </div>

                            <div class="discussion-card__body">
                                <x-content-renderer :html="$disc->comment_html" :json="$disc->comment_json" :fullWidth="true" />
                            </div>

                            {{-- Replies Tree --}}
                            @if ($disc->replies->isNotEmpty())
                                <div class="discussion-replies">
                                    @foreach ($disc->replies as $rep)
                                        <div class="discussion-reply-item {{ $rep->user?->isTeacher() ? 'discussion-reply-item--teacher' : '' }}">
                                            <div class="discussion-reply-item__header">
                                                <div class="discussion-reply-item__author">
                                                    <x-avatar :name="$rep->user?->name" size="sm" />
                                                    <div class="discussion-reply-item__author-info">
                                                        <div class="discussion-reply-item__name-row">
                                                            <span class="discussion-reply-item__name">{{ $rep->user?->name }}</span>
                                                            @if ($rep->user?->isTeacher())
                                                                <x-badge variant="primary">Instruktur</x-badge>
                                                            @elseif ($rep->user?->isAdmin())
                                                                <x-badge variant="warning">Admin</x-badge>
                                                            @else
                                                                <x-badge variant="neutral">Siswa</x-badge>
                                                            @endif
                                                        </div>
                                                        <span class="discussion-reply-item__timestamp">{{ $rep->created_at->diffForHumans() }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="discussion-reply-item__body">
                                                <x-content-renderer :html="$rep->comment_html" :json="$rep->comment_json" :fullWidth="true" />
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            {{-- Inline Reply Form --}}
                            <form method="POST" action="{{ route('student.lessons.discussions.store', [$course, $lesson]) }}" class="discussion-reply-form hidden" data-reply-form="{{ $disc->id }}">
                                @csrf
                                <input type="hidden" name="parent_id" value="{{ $disc->id }}">
                                <div class="discussion-reply-form__input-group">
                                    <label for="reply-input-{{ $disc->id }}" class="sr-only">Tuliskan tanggapan balasan</label>
                                    <input
                                        id="reply-input-{{ $disc->id }}"
                                        type="text"
                                        name="comment_text"
                                        class="form-input discussion-reply-form__input"
                                        placeholder="Tuliskan tanggapan balasan..."
                                        required
                                    >
                                </div>
                                <div class="discussion-reply-form__actions">
                                    <button type="button" class="btn btn--ghost btn--sm" data-reply-cancel="{{ $disc->id }}">
                                        Batal
                                    </button>
                                    <button type="submit" class="btn btn--primary btn--sm">
                                        <i data-lucide="corner-down-right" class="w-3.5 h-3.5"></i>
                                        <span>Kirim Balasan</span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    @empty
                        <x-empty-state
                            title="Belum Ada Diskusi"
                            description="Jadilah yang pertama mengajukan pertanyaan atau diskusi mengenai materi ini."
                        />
                    @endforelse
                </div>
            </section>
        </article>

        <x-lesson-nav :course="$course" :currentLesson="$lesson" :progressMap="$progressMap" />
    </div>
</x-app-shell>
