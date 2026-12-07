@props([
    'name' => 'content_text',
    'jsonName' => 'content_json',
    'value' => '',
    'jsonValue' => null,
    'subjectContext' => 'general',
    'label' => null,
    'rows' => 10,
    'compact' => false,
])
@php
    $presets = app(\App\Services\ContentService::class)->getSubjectEditorPresets();
    $initialBlocks = [];
    $initialText = $value;

    if (is_array($jsonValue) && !empty($jsonValue['blocks'])) {
        $initialBlocks = $jsonValue['blocks'];
    } elseif (is_string($jsonValue) && trim($jsonValue) !== '') {
        $decoded = json_decode($jsonValue, true);
        if (is_array($decoded) && !empty($decoded['blocks'])) {
            $initialBlocks = $decoded['blocks'];
        }
    }

    if (empty($initialText) && !empty($initialBlocks)) {
        $parts = [];
        foreach ($initialBlocks as $blk) {
            $bType = $blk['type'] ?? 'paragraph';
            $bData = $blk['data'] ?? [];
            if ($bType === 'heading') {
                $parts[] = '## ' . ($bData['text'] ?? '');
            } elseif ($bType === 'formula' || $bType === 'chemistry') {
                $parts[] = '\[' . ($bData['latex'] ?? '') . '\]';
            } elseif ($bType === 'javanese_text') {
                $parts[] = ($bData['script'] ?? '') . (!empty($bData['latin']) ? "\n(" . $bData['latin'] . ')' : '');
            } elseif ($bType === 'callout') {
                $parts[] = ($bData['title'] ?? '') . ': ' . ($bData['text'] ?? '');
            } elseif ($bType === 'list') {
                $parts[] = implode("\n", array_map(fn ($i) => '- ' . $i, $bData['items'] ?? []));
            } else {
                $parts[] = $bData['text'] ?? $bData['html'] ?? '';
            }
        }
        $initialText = implode("\n\n", array_filter($parts));
    }

    // Determine allowed subject types based on explicit $subjectContext or logged-in Teacher's assigned subjects
    if (in_array($subjectContext, ['mathematics', 'physics', 'chemistry', 'javanese'], true)) {
        $allowedTypes = [$subjectContext];
    } elseif (auth()->check() && auth()->user()->isTeacher()) {
        $allowedTypes = auth()->user()->allowedSubjectTypes();
    } else {
        $allowedTypes = ['mathematics', 'physics', 'chemistry', 'javanese'];
    }

    $effectiveContext = $allowedTypes[0] ?? 'mathematics';
    $activePalette = $effectiveContext;
    $initialBlocksJson = json_encode($initialBlocks);

    $contextMeta = match ($effectiveContext) {
        'mathematics' => [
            'studio_label' => 'Studio Konten Pembelajaran — Matematika & Kalkulus',
            'placeholder' => 'Ketik penjelasan materi atau rumus LaTeX Matematika seperti \(\int_a^b f(x)\,dx\) di sini...',
            'preview_label' => 'PRATINJAU INTERAKTIF SISWA (Formula Matematika & Kalkulus KaTeX)',
        ],
        'physics' => [
            'studio_label' => 'Studio Konten Pembelajaran — Fisika & Besaran SI',
            'placeholder' => 'Ketik penjelasan materi, hukum Fisika, vektor \(\vec{F} = m\cdot\vec{a}\), dan satuan SI di sini...',
            'preview_label' => 'PRATINJAU INTERAKTIF SISWA (Persamaan Fisika & Satuan SI)',
        ],
        'chemistry' => [
            'studio_label' => 'Studio Konten Pembelajaran — Kimia & Stoikiometri (mhchem)',
            'placeholder' => 'Ketik penjelasan materi, rumus senyawa \(\ce{H2SO4}\), atau persamaan reaksi kimia di sini...',
            'preview_label' => 'PRATINJAU INTERAKTIF SISWA (Notasi Senyawa & Reaksi Kimia mhchem)',
        ],
        'javanese' => [
            'studio_label' => 'Studio Konten Pembelajaran — Bahasa & Sastra Jawa (Hanacaraka)',
            'placeholder' => 'Ketik materi wacan Bahasa Jawa atau Aksara Jawa Unicode ꧋ꦲꦤꦕꦫꦏ꧉ di sini...',
            'preview_label' => 'PRATINJAU INTERAKTIF SISWA (Aksara Jawa Unicode Noto Sans Javanese)',
        ],
        default => [
            'studio_label' => 'Studio Konten Pembelajaran Terpadu',
            'placeholder' => 'Ketik penjelasan materi pembelajaran di sini...',
            'preview_label' => 'PRATINJAU INTERAKTIF SISWA',
        ],
    };

    $resolvedLabel = $label ?: $contextMeta['studio_label'];
@endphp

<div
    class="content-editor {{ $compact ? 'content-editor--compact' : '' }}"
    data-content-editor
    data-subject-context="{{ $effectiveContext }}"
    data-initial-blocks="{{ $initialBlocksJson }}"
>
    {{-- Header: Label + Mode Switcher (Visual Block Studio vs Raw Text) --}}
    <div class="content-editor__header">
        <div class="flex items-center gap-2">
            <i data-lucide="layers" class="btn__icon text-primary-600"></i>
            <span class="text-small font-bold">{{ $resolvedLabel }}</span>
        </div>
        <div class="content-editor__mode-switch">
            <button type="button" class="content-editor__mode-btn content-editor__mode-btn--active" data-editor-mode-btn="blocks">
                Studio Blok Visual
            </button>
            <button type="button" class="content-editor__mode-btn" data-editor-mode-btn="raw">
                Mode Teks Cepat
            </button>
        </div>
    </div>

    {{-- Toolbar: Add Structured Learning Blocks (Scoped to Subject Role) --}}
    <div class="content-editor__toolbar">
        <span class="text-caption font-bold text-muted">Tambah Blok Materi:</span>
        <button type="button" class="content-editor__tool-btn" data-add-block="heading">
            <i data-lucide="heading-2" class="btn__icon"></i>
            <span>+ Judul Subtopik</span>
        </button>
        <button type="button" class="content-editor__tool-btn" data-add-block="paragraph">
            <i data-lucide="align-left" class="btn__icon"></i>
            <span>+ Paragraf Penjelasan</span>
        </button>

        @if (in_array('mathematics', $allowedTypes, true))
            <button type="button" class="content-editor__tool-btn" data-add-block="formula">
                <i data-lucide="sigma" class="btn__icon"></i>
                <span>+ Rumus Matematika / Kalkulus</span>
            </button>
        @elseif (in_array('physics', $allowedTypes, true))
            <button type="button" class="content-editor__tool-btn" data-add-block="formula">
                <i data-lucide="gauge" class="btn__icon"></i>
                <span>+ Rumus Fisika & Satuan SI</span>
            </button>
        @endif

        @if (in_array('chemistry', $allowedTypes, true))
            <button type="button" class="content-editor__tool-btn" data-add-block="chemistry">
                <i data-lucide="flask-conical" class="btn__icon"></i>
                <span>+ Persamaan Reaksi Kimia</span>
            </button>
            @if (!in_array('mathematics', $allowedTypes, true) && !in_array('physics', $allowedTypes, true))
                <button type="button" class="content-editor__tool-btn" data-add-block="formula">
                    <i data-lucide="calculator" class="btn__icon"></i>
                    <span>+ Rumus Hitungan Mol / pH</span>
                </button>
            @endif
        @endif

        @if (in_array('javanese', $allowedTypes, true))
            <button type="button" class="content-editor__tool-btn" data-add-block="javanese_text">
                <i data-lucide="languages" class="btn__icon"></i>
                <span>+ Kartu Aksara Jawa & Unggah-Ungguh</span>
            </button>
        @endif

        <button type="button" class="content-editor__tool-btn" data-add-block="callout">
            <i data-lucide="lightbulb" class="btn__icon"></i>
            <span>+ Kotak Konsep Penting</span>
        </button>
        <button type="button" class="content-editor__tool-btn" data-add-block="blockquote">
            <i data-lucide="quote" class="btn__icon"></i>
            <span>+ Kutipan</span>
        </button>
        <button type="button" class="content-editor__tool-btn" data-add-block="list">
            <i data-lucide="list-ordered" class="btn__icon"></i>
            <span>+ Langkah / Daftar</span>
        </button>
        <button type="button" class="content-editor__tool-btn" data-add-block="table">
            <i data-lucide="table" class="btn__icon"></i>
            <span>+ Tabel Data</span>
        </button>
        <button type="button" class="content-editor__tool-btn" data-add-block="image">
            <i data-lucide="image" class="btn__icon"></i>
            <span>+ Gambar</span>
        </button>
        <button type="button" class="content-editor__tool-btn" data-add-block="youtube">
            <i data-lucide="video" class="btn__icon"></i>
            <span>+ Video YouTube</span>
        </button>
        <button type="button" class="content-editor__tool-btn" data-add-block="code">
            <i data-lucide="code" class="btn__icon"></i>
            <span>+ Kode / Preformatted</span>
        </button>
    </div>

    {{-- Inline Formatting Quick Bar (Bold, Italic, Sub/Sup, Link) --}}
    <div class="editor-inline-bar">
        <span class="text-caption font-bold text-muted">Format Teks:</span>
        <button type="button" class="editor-inline-bar__btn" data-format-wrap="strong" title="Tebal (Bold)"><strong>B</strong> Tebal</button>
        <button type="button" class="editor-inline-bar__btn" data-format-wrap="em" title="Miring (Italic)"><em>I</em> Miring</button>
        <button type="button" class="editor-inline-bar__btn" data-format-wrap="sup" title="Pangkat Atas (Superscript)">X<sup>2</sup> Pangkat</button>
        <button type="button" class="editor-inline-bar__btn" data-format-wrap="sub" title="Indeks Bawah (Subscript)">H<sub>2</sub> Indeks</button>
        <button type="button" class="editor-inline-bar__btn" data-format-wrap="code" title="Kode Inline"><code>&lt;/&gt;</code> Kode</button>
        <button type="button" class="editor-inline-bar__btn" data-insert-snippet='<a href="https://">Teks Tautan</a>' data-insert-raw='<a href="https://">Teks Tautan</a>' title="Sisipkan Hyperlink">🔗 Tautan</button>
    </div>

    {{-- Subject-Specific Smart Palette Tabs (Only shows tabs relevant to this teacher's subject!) --}}
    <div class="content-editor__palette-tabs">
        <div class="content-editor__palette-nav">
            @if (in_array('mathematics', $allowedTypes, true))
                <button type="button" class="content-editor__palette-tab {{ $activePalette === 'mathematics' ? 'content-editor__palette-tab--active' : '' }}" data-palette-tab="mathematics">
                    Palet Simbol Matematika & Kalkulus
                </button>
            @endif
            @if (in_array('physics', $allowedTypes, true))
                <button type="button" class="content-editor__palette-tab {{ $activePalette === 'physics' ? 'content-editor__palette-tab--active' : '' }}" data-palette-tab="physics">
                    Palet Rumus Fisika & Satuan SI
                </button>
            @endif
            @if (in_array('chemistry', $allowedTypes, true))
                <button type="button" class="content-editor__palette-tab {{ $activePalette === 'chemistry' ? 'content-editor__palette-tab--active' : '' }}" data-palette-tab="chemistry">
                    Palet Reaksi Kimia & Senyawa (mhchem)
                </button>
            @endif
            @if (in_array('javanese', $allowedTypes, true))
                <button type="button" class="content-editor__palette-tab {{ $activePalette === 'javanese' ? 'content-editor__palette-tab--active' : '' }}" data-palette-tab="javanese">
                    Papan Ketik Aksara Jawa (Unicode Hanacaraka)
                </button>
            @endif
        </div>
        <span class="text-caption text-muted">Klik tombol di bawah untuk menyisipkan ke kolom yang sedang aktif</span>
    </div>

    {{-- Palette 1: Matematika --}}
    @if (in_array('mathematics', $allowedTypes, true))
        <div class="content-editor__palette {{ $activePalette === 'mathematics' ? '' : 'hidden' }}" data-palette-panel="mathematics">
            @foreach ($presets['mathematics']['snippets'] as $snip)
                <button type="button" class="content-editor__chip" data-insert-snippet="\({{ $snip['latex'] }}\)" data-insert-raw="{{ $snip['latex'] }}">
                    {{ $snip['label'] }}
                </button>
            @endforeach
        </div>
    @endif

    {{-- Palette 2: Fisika --}}
    @if (in_array('physics', $allowedTypes, true))
        <div class="content-editor__palette {{ $activePalette === 'physics' ? '' : 'hidden' }}" data-palette-panel="physics">
            @foreach ($presets['physics']['snippets'] as $snip)
                <button type="button" class="content-editor__chip" data-insert-snippet="\({{ $snip['latex'] }}\)" data-insert-raw="{{ $snip['latex'] }}">
                    {{ $snip['label'] }}
                </button>
            @endforeach
        </div>
    @endif

    {{-- Palette 3: Kimia --}}
    @if (in_array('chemistry', $allowedTypes, true))
        <div class="content-editor__palette {{ $activePalette === 'chemistry' ? '' : 'hidden' }}" data-palette-panel="chemistry">
            @foreach ($presets['chemistry']['snippets'] as $snip)
                <button type="button" class="content-editor__chip" data-insert-snippet="\({{ $snip['latex'] }}\)" data-insert-raw="{{ $snip['latex'] }}">
                    {{ $snip['label'] }}
                </button>
            @endforeach
            <button type="button" class="content-editor__chip" data-insert-snippet="\(\ce{H2O}\)" data-insert-raw="\ce{H2O}">H₂O</button>
            <button type="button" class="content-editor__chip" data-insert-snippet="\(\ce{CO2}\)" data-insert-raw="\ce{CO2}">CO₂</button>
            <button type="button" class="content-editor__chip" data-insert-snippet="\(\ce{H2SO4}\)" data-insert-raw="\ce{H2SO4}">H₂SO₄</button>
            <button type="button" class="content-editor__chip" data-insert-snippet="\(\ce{Na+}\)" data-insert-raw="\ce{Na+}">Na⁺</button>
        </div>
    @endif

    {{-- Palette 4: Bahasa Jawa (Unicode Hanacaraka) --}}
    @if (in_array('javanese', $allowedTypes, true))
        <div class="content-editor__palette {{ $activePalette === 'javanese' ? '' : 'hidden' }}" data-palette-panel="javanese">
            @foreach ($presets['javanese']['characters']['nglegena'] as $char => $latin)
                <button type="button" class="content-editor__chip content-editor__chip--jv" data-insert-snippet="{{ $char }}" data-insert-raw="{{ $char }}" title="Aksara {{ $latin }}">
                    {{ $char }} <span class="text-caption">{{ $latin }}</span>
                </button>
            @endforeach
            @foreach ($presets['javanese']['characters']['sandhangan'] as $char => $latin)
                <button type="button" class="content-editor__chip content-editor__chip--jv" data-insert-snippet="{{ $char }}" data-insert-raw="{{ $char }}" title="Sandhangan {{ $latin }}">
                    {{ $char }} <span class="text-caption">{{ $latin }}</span>
                </button>
            @endforeach
            @foreach ($presets['javanese']['characters']['angka_tanda'] as $char => $latin)
                <button type="button" class="content-editor__chip content-editor__chip--jv" data-insert-snippet="{{ $char }}" data-insert-raw="{{ $char }}" title="{{ $latin }}">
                    {{ $char }}
                </button>
            @endforeach
        </div>
    @endif

    {{-- Editor Body: Visual Block List + Raw Textarea Fallback --}}
    <div class="content-editor__body">
        <input type="hidden" name="{{ $jsonName }}" data-editor-json value="{{ is_string($jsonValue) ? $jsonValue : json_encode($jsonValue) }}">

        {{-- Mode 1: Visual Block Builder --}}
        <div class="editor-block-list" data-editor-blocks-panel></div>

        {{-- Mode 2: Raw Textarea --}}
        <div class="hidden" data-editor-raw-panel>
            <textarea
                name="{{ $name }}"
                rows="{{ $rows }}"
                class="form-textarea"
                data-editor-textarea
                placeholder="{{ $contextMeta['placeholder'] }}"
            >{{ old($name, $initialText) }}</textarea>
        </div>
    </div>

    {{-- Live Preview --}}
    <div class="content-editor__preview">
        <div class="flex items-center justify-between mb-3 pb-2 border-b border-border">
            <span class="text-caption font-bold text-muted">{{ $contextMeta['preview_label'] }}</span>
            <x-badge variant="primary">Real-Time Render</x-badge>
        </div>
        <div class="learning-content learning-content--full" data-editor-preview></div>
    </div>
</div>
