@php
    $bankEditPayload = json_encode([
        'subject_id' => $bank->subject_id,
        'title' => $bank->title,
        'topic' => $bank->topic ?? '',
        'description' => $bank->description ?? '',
    ]);
    $subjectType = $bank->subject?->subject_type ?? 'general';
    $optionPlaceholder = match ($subjectType) {
        'mathematics' => 'Teks / Formula Opsi (mis. \(\frac{dy}{dx} = 2x\) atau \(x = 5\))',
        'physics' => 'Teks / Rumus Opsi (mis. \(F = 20\text{ N}\) atau \(\vec{v} = 10\text{ m/s}\))',
        'chemistry' => 'Teks / Senyawa Opsi (mis. \(\ce{H2SO4}\) atau \(0,5\text{ mol}\))',
        'javanese' => 'Teks Aksara Jawa / Latin (mis. ꧋ꦲꦤꦕꦫꦏ꧉ atau Krama Inggil)',
        default => 'Teks / Formula Opsi Jawaban',
    };
    $optionSnippets = match ($subjectType) {
        'mathematics' => [
            ['label' => 'Pecahan \(\frac{a}{b}\)', 'val' => '\(\frac{a}{b}\)'],
            ['label' => 'Akar \(\sqrt{x}\)', 'val' => '\(\sqrt{x}\)'],
            ['label' => 'Pangkat \(x^2\)', 'val' => '\(x^2\)'],
            ['label' => 'Integral \(\int\)', 'val' => '\(\int f(x)\,dx\)'],
            ['label' => 'Matriks', 'val' => '\(\begin{pmatrix} a & b \\ c & d \end{pmatrix}\)'],
        ],
        'physics' => [
            ['label' => 'Vektor \(\vec{F}\)', 'val' => '\(\vec{F} = m\cdot\vec{a}\)'],
            ['label' => 'Satuan N', 'val' => '\(\text{ N}\)'],
            ['label' => 'Satuan m/s²', 'val' => '\(\text{ m/s}^2\)'],
            ['label' => 'Joule (J)', 'val' => '\(\text{ Joule}\)'],
            ['label' => 'Ohm (\(\Omega\))', 'val' => '\(\Omega\)'],
        ],
        'chemistry' => [
            ['label' => 'Senyawa \(\ce{...}\)', 'val' => '\(\ce{H2SO4}\)'],
            ['label' => 'Reaksi \(\ce{->}\)', 'val' => '\(\ce{A + B -> C}\)'],
            ['label' => 'Setimbang \(\ce{<=>}\)', 'val' => '\(\ce{N2 + 3H2 <=> 2NH3}\)'],
            ['label' => 'Ion \(\ce{Na+}\)', 'val' => '\(\ce{Na+}\)'],
            ['label' => 'ΔH kJ/mol', 'val' => '\(\Delta H = -92,4\text{ kJ/mol}\)'],
        ],
        'javanese' => [
            ['label' => '꧋ Adeg-adeg', 'val' => '꧋'],
            ['label' => '꧉ Pada Lungsi', 'val' => '꧉'],
            ['label' => 'ꦲꦤꦕꦫꦏ', 'val' => 'ꦲꦤꦕꦫꦏ'],
            ['label' => 'ꦏꦿꦩꦲꦶꦁꦒꦶꦭ꧀', 'val' => 'ꦏꦿꦩꦲꦶꦁꦒꦶꦭ꧀'],
            ['label' => 'ꦔoko / Krama', 'val' => 'Krama Inggil'],
        ],
        default => [
            ['label' => 'Formula \(...\)', 'val' => '\(x^2\)'],
            ['label' => 'Kimia \(\ce{...}\)', 'val' => '\(\ce{H2O}\)'],
        ],
    };
@endphp
<x-app-shell :title="$bank->title" :breadcrumbs="[
    ['label' => 'Bank Soal', 'url' => route('teacher.question-banks.index')],
    ['label' => $bank->title],
]">
    <x-page-header
        :eyebrow="$bank->subject?->code . ' • ' . $bank->subject?->typeLabel()"
        :title="$bank->title"
        :description="$bank->description ?: ('Repositori butir soal terstruktur untuk mata pelajaran ' . ($bank->subject?->name ?? ''))"
    >
        <x-slot:actions>
            <x-button :href="route('teacher.question-banks.export', $bank)" variant="secondary" icon="download">
                Ekspor Butir (JSON)
            </x-button>

            <x-button type="button" variant="secondary" icon="upload" data-modal-open="modal-import-questions">
                Impor Soal (JSON)
            </x-button>

            <x-button
                type="button"
                variant="secondary"
                icon="pencil"
                data-edit-trigger="modal-edit-bank"
                :data-edit-action="route('teacher.question-banks.update', $bank)"
                :data-edit-payload="$bankEditPayload"
            >
                Edit Bank Soal
            </x-button>

            <form method="POST" action="{{ route('teacher.question-banks.destroy', $bank) }}" data-confirm="Hapus Bank Soal '{{ $bank->title }}' beserta seluruh butir soalnya?">
                @csrf
                @method('DELETE')
                <x-button type="submit" variant="danger" size="md" icon="trash-2">Hapus Bank Soal</x-button>
            </form>
        </x-slot:actions>
    </x-page-header>

    <div class="split-layout">
        <div class="split-layout__main">
            @forelse ($questions as $idx => $question)
                @php
                    $opts = $question->options->values();
                    $editQuestionPayload = json_encode([
                        'question_type' => $question->question_type,
                        'difficulty' => $question->difficulty,
                        'topic_tag' => $question->topic_tag ?? '',
                        'default_points' => (float) $question->default_points,
                        'question_json' => $question->question_json,
                        'explanation_json' => $question->explanation_json,
                        'options[0][text]' => isset($opts[0]) ? app(\App\Services\ContentService::class)->extractPlainText($opts[0]->content_json ?? []) : '',
                        'options[0][is_correct]' => isset($opts[0]) ? (bool) $opts[0]->is_correct : true,
                        'options[1][text]' => isset($opts[1]) ? app(\App\Services\ContentService::class)->extractPlainText($opts[1]->content_json ?? []) : '',
                        'options[1][is_correct]' => isset($opts[1]) ? (bool) $opts[1]->is_correct : false,
                        'options[2][text]' => isset($opts[2]) ? app(\App\Services\ContentService::class)->extractPlainText($opts[2]->content_json ?? []) : '',
                        'options[2][is_correct]' => isset($opts[2]) ? (bool) $opts[2]->is_correct : false,
                        'options[3][text]' => isset($opts[3]) ? app(\App\Services\ContentService::class)->extractPlainText($opts[3]->content_json ?? []) : '',
                        'options[3][is_correct]' => isset($opts[3]) ? (bool) $opts[3]->is_correct : false,
                        'numeric_answer' => $question->correct_answer_payload['value'] ?? '',
                        'numeric_tolerance' => $question->correct_answer_payload['tolerance'] ?? 0.01,
                        'accepted_answers' => isset($question->correct_answer_payload['accepted']) && is_array($question->correct_answer_payload['accepted'])
                            ? implode(', ', $question->correct_answer_payload['accepted'])
                            : '',
                    ]);
                @endphp
                <div class="question-card">
                    <div class="question-card__header">
                        <div class="flex items-center gap-2">
                            <x-badge variant="primary">Butir #{{ $questions->firstItem() + $idx }}</x-badge>
                            <x-badge variant="info">{{ $question->typeLabel() }}</x-badge>
                            <x-badge variant="neutral">Kesulitan: {{ strtoupper($question->difficulty) }}</x-badge>
                            @if ($question->topic_tag)
                                <x-badge variant="neutral">{{ $question->topic_tag }}</x-badge>
                            @endif
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-small font-semibold">{{ number_format((float) $question->default_points, 0) }} Poin</span>
                            <x-button
                                type="button"
                                variant="secondary"
                                size="sm"
                                icon="pencil"
                                data-edit-trigger="modal-edit-question"
                                :data-edit-action="route('teacher.questions.update', [$bank, $question])"
                                :data-edit-payload="$editQuestionPayload"
                            >
                                Edit Soal
                            </x-button>
                            <form method="POST" action="{{ route('teacher.questions.destroy', [$bank, $question]) }}" data-confirm="Hapus butir soal ini?">
                                @csrf
                                @method('DELETE')
                                <x-button type="submit" variant="ghost" size="sm" icon="trash-2">Hapus</x-button>
                            </form>
                        </div>
                    </div>

                    <x-content-renderer :html="$question->question_html" :json="$question->question_json" :fullWidth="true" />

                    @if ($question->options->isNotEmpty())
                        <div class="flex flex-col gap-2">
                            @foreach ($question->options as $opt)
                                <div class="question-option">
                                    <span class="font-bold">{{ $opt->option_key }}.</span>
                                    <div class="flex-1">
                                        <x-content-renderer :html="$opt->content_html" :json="$opt->content_json" :fullWidth="true" />
                                    </div>
                                    @if ($opt->is_correct)
                                        <x-badge variant="success">Kunci Jawaban</x-badge>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @elseif ($question->question_type === 'numeric')
                        <div class="text-small">
                            Kunci Jawaban Numerik: <x-badge variant="success">{{ $question->correct_answer_payload['value'] ?? 0 }} (± {{ $question->correct_answer_payload['tolerance'] ?? 0.01 }})</x-badge>
                        </div>
                    @endif

                    @if ($question->explanation_html)
                        <div class="learning-callout">
                            <div class="learning-callout__title">Pembahasan & Langkah Penyelesaian:</div>
                            <div class="learning-callout__body">
                                <x-content-renderer :html="$question->explanation_html" :json="$question->explanation_json" :fullWidth="true" />
                            </div>
                        </div>
                    @endif
                </div>
            @empty
                <x-empty-state title="Belum Ada Butir Soal" description="Tambahkan butir soal baru melalui formulir di samping." />
            @endforelse

            <x-pagination :paginator="$questions" />
        </div>

        <aside class="split-layout__aside">
            <div class="surface-panel">
                <h3 class="text-h3 mb-4">Tambah Butir Soal Baru</h3>
                <form method="POST" action="{{ route('teacher.questions.store', $bank) }}">
                    @csrf
                    <div class="form-grid form-grid--2">
                        <x-select
                            name="question_type"
                            label="Jenis Soal"
                            :options="[
                                'multiple_choice' => 'Pilihan Ganda',
                                'multiple_answer' => 'Pilihan Ganda Kompleks',
                                'true_false' => 'Benar / Salah',
                                'numeric' => 'Numerik / Hitungan',
                                'short_answer' => 'Jawaban Singkat',
                                'essay' => 'Uraian / Esai',
                            ]"
                            :required="true"
                        />
                        <x-select
                            name="difficulty"
                            label="Tingkat Kesulitan"
                            :options="['easy' => 'Mudah', 'medium' => 'Sedang', 'hard' => 'Sulit / HOTS']"
                            selected="medium"
                            :required="true"
                        />
                    </div>

                    <div class="form-grid form-grid--2">
                        <x-input name="topic_tag" label="Subtopik / Indikator" :value="$bank->topic" />
                        <x-input name="default_points" type="number" label="Bobot Poin" value="25" :required="true" />
                    </div>

                    <div class="mb-4">
                        <x-content-editor
                            name="question_text"
                            jsonName="question_json"
                            :subjectContext="$bank->subject?->subject_type ?? 'general'"
                            :label="'Naskah Pertanyaan — ' . ($bank->subject?->name ?? '')"
                            :rows="4"
                        />
                    </div>

                    <div class="mb-4" data-question-type-section="multiple_choice,multiple_answer,true_false" data-options-group>
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                            <span class="text-caption font-semibold">Opsi Jawaban Pilihan Ganda ({{ $bank->subject?->typeLabel() }}):</span>
                            <div class="flex flex-wrap items-center gap-1">
                                <span class="text-caption text-muted">Sisipkan ke Opsi:</span>
                                @foreach ($optionSnippets as $snip)
                                    <button type="button" class="content-editor__chip" data-option-snippet="{{ $snip['val'] }}">{{ $snip['label'] }}</button>
                                @endforeach
                            </div>
                        </div>
                        @foreach (['A', 'B', 'C', 'D'] as $idx => $letter)
                            <div class="flex items-center gap-2 mb-2">
                                <input type="hidden" name="options[{{ $idx }}][key]" value="{{ $letter }}">
                                <x-checkbox name="options[{{ $idx }}][is_correct]" :checked="$idx === 0" :label="$letter" />
                                <input
                                    type="text"
                                    name="options[{{ $idx }}][text]"
                                    data-option-input
                                    class="form-input"
                                    placeholder="Opsi {{ $letter }} — {{ $optionPlaceholder }}"
                                >
                            </div>
                        @endforeach
                    </div>

                    <div class="form-grid form-grid--2" data-question-type-section="numeric">
                        <x-input name="numeric_answer" type="number" step="any" label="Kunci Numerik (Bila Soal Numerik)" placeholder="Mis: 12.5" />
                        <x-input name="numeric_tolerance" type="number" step="any" label="Toleransi Desimal" value="0.01" />
                    </div>

                    <div data-question-type-section="short_answer">
                        <x-input name="accepted_answers" label="Daftar Jawaban Singkat yang Diterima (Pisahkan koma)" placeholder="Contoh: krama inggil, basa krama" />
                    </div>

                    <div class="mb-4">
                        <x-content-editor
                            name="explanation_text"
                            jsonName="explanation_json"
                            :subjectContext="$bank->subject?->subject_type ?? 'general'"
                            label="Pembahasan & Langkah Penyelesaian (Formula, Reaksi, atau Aksara Jawa)"
                            :rows="3"
                            :compact="true"
                        />
                    </div>

                    <x-button type="submit" variant="primary" icon="plus" class="w-full">Simpan Butir Soal</x-button>
                </form>
            </div>
        </aside>
    </div>

    <x-modal id="modal-edit-question" title="Edit Butir Soal & Pembahasan" size="lg">
        <form method="POST" action="#" data-edit-form>
            @csrf
            @method('PUT')
            <div class="form-grid form-grid--2">
                <x-select
                    name="question_type"
                    label="Jenis Soal"
                    :options="[
                        'multiple_choice' => 'Pilihan Ganda',
                        'multiple_answer' => 'Pilihan Ganda Kompleks',
                        'true_false' => 'Benar / Salah',
                        'numeric' => 'Numerik / Hitungan',
                        'short_answer' => 'Jawaban Singkat',
                        'essay' => 'Uraian / Esai',
                    ]"
                    :required="true"
                />
                <x-select
                    name="difficulty"
                    label="Tingkat Kesulitan"
                    :options="['easy' => 'Mudah', 'medium' => 'Sedang', 'hard' => 'Sulit / HOTS']"
                    :required="true"
                />
            </div>

            <div class="form-grid form-grid--2">
                <x-input name="topic_tag" label="Subtopik / Indikator" />
                <x-input name="default_points" type="number" label="Bobot Poin" :required="true" />
            </div>

            <div class="mb-4">
                <x-content-editor
                    name="question_text"
                    jsonName="question_json"
                    :subjectContext="$bank->subject?->subject_type ?? 'general'"
                    :label="'Edit Naskah Pertanyaan — ' . ($bank->subject?->name ?? '')"
                    :rows="3"
                    :compact="true"
                />
            </div>

            <div class="mb-4" data-question-type-section="multiple_choice,multiple_answer,true_false" data-options-group>
                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                    <span class="text-caption font-semibold">Opsi Jawaban Pilihan Ganda ({{ $bank->subject?->typeLabel() }}):</span>
                    <div class="flex flex-wrap items-center gap-1">
                        <span class="text-caption text-muted">Sisipkan ke Opsi:</span>
                        @foreach ($optionSnippets as $snip)
                            <button type="button" class="content-editor__chip" data-option-snippet="{{ $snip['val'] }}">{{ $snip['label'] }}</button>
                        @endforeach
                    </div>
                </div>
                @foreach (['A', 'B', 'C', 'D'] as $idx => $letter)
                    <div class="flex items-center gap-2 mb-2">
                        <input type="hidden" name="options[{{ $idx }}][key]" value="{{ $letter }}">
                        <x-checkbox name="options[{{ $idx }}][is_correct]" :checked="$idx === 0" :label="$letter" />
                        <input
                            type="text"
                            name="options[{{ $idx }}][text]"
                            data-option-input
                            class="form-input"
                            placeholder="Opsi {{ $letter }} — {{ $optionPlaceholder }}"
                        >
                    </div>
                @endforeach
            </div>

            <div class="form-grid form-grid--2" data-question-type-section="numeric">
                <x-input name="numeric_answer" type="number" step="any" label="Kunci Numerik (Bila Soal Numerik)" />
                <x-input name="numeric_tolerance" type="number" step="any" label="Toleransi Desimal" value="0.01" />
            </div>

            <div data-question-type-section="short_answer">
                <x-input name="accepted_answers" label="Daftar Jawaban Singkat yang Diterima (Pisahkan koma)" />
            </div>

            <div class="mb-4">
                <x-content-editor
                    name="explanation_text"
                    jsonName="explanation_json"
                    :subjectContext="$bank->subject?->subject_type ?? 'general'"
                    label="Edit Pembahasan & Langkah Penyelesaian"
                    :rows="3"
                    :compact="true"
                />
            </div>

            <div class="flex justify-end gap-2">
                <x-button type="button" variant="secondary" data-modal-close>Batal</x-button>
                <x-button type="submit" variant="primary" icon="save">Perbarui Butir Soal</x-button>
            </div>
        </form>
    </x-modal>

    <x-modal id="modal-edit-bank" title="Edit Informasi Bank Soal">
        <form method="POST" action="{{ route('teacher.question-banks.update', $bank) }}" data-edit-form>
            @csrf
            @method('PUT')
            <x-select name="subject_id" label="Mata Pelajaran" :options="$subjects->pluck('name', 'id')->toArray()" :selected="$bank->subject_id" :required="true" />
            <x-input name="title" label="Nama Bank Soal" :value="$bank->title" :required="true" />
            <x-input name="topic" label="Topik / Bab" :value="$bank->topic" />
            <x-textarea name="description" label="Deskripsi" :rows="3" :value="$bank->description" />
            <div class="flex justify-end gap-2">
                <x-button type="button" variant="secondary" data-modal-close>Batal</x-button>
                <x-button type="submit" variant="primary" icon="save">Perbarui Bank Soal</x-button>
            </div>
        </form>
    </x-modal>

    <x-modal id="modal-import-questions" title="Impor Butir Soal (Berkas JSON)">
        <form method="POST" action="{{ route('teacher.question-banks.import', $bank) }}" enctype="multipart/form-data">
            @csrf
            <p class="text-small text-muted mb-3">
                Unggah berkas JSON butir soal yang diekspor dari sistem ini atau format bank soal terstruktur.
            </p>
            <div class="mb-4">
                <input type="file" name="import_file" accept=".json,application/json" class="form-input" required>
            </div>
            <div class="flex justify-end gap-2">
                <x-button type="button" variant="secondary" data-modal-close>Batal</x-button>
                <x-button type="submit" variant="primary" icon="upload">Unggah & Proses Impor</x-button>
            </div>
        </form>
    </x-modal>

    @push('scripts')
        <script src="{{ asset('js/pages/teacher-assessment.js') }}" defer></script>
    @endpush
</x-app-shell>
