<?php

namespace App\Services;

class ContentService
{
    /**
     * Normalize raw input (JSON string, array, or plain text) into the unified Content Engine JSON structure.
     */
    public function normalizeContentJson(mixed $input, string $subjectContext = 'general'): array
    {
        if (is_string($input)) {
            $trimmed = trim($input);
            if ($trimmed !== '' && (str_starts_with($trimmed, '{') || str_starts_with($trimmed, '['))) {
                $decoded = json_decode($trimmed, true);
                if (is_array($decoded)) {
                    $input = $decoded;
                }
            }
        }

        if (is_array($input)) {
            if (isset($input['blocks']) && is_array($input['blocks'])) {
                return [
                    'version' => $input['version'] ?? '1.0',
                    'subject_context' => $input['subject_context'] ?? $subjectContext,
                    'blocks' => array_values(array_map([$this, 'sanitizeBlock'], $input['blocks'])),
                ];
            }

            if (array_is_list($input)) {
                return [
                    'version' => '1.0',
                    'subject_context' => $subjectContext,
                    'blocks' => array_values(array_map([$this, 'sanitizeBlock'], $input)),
                ];
            }
        }

        $text = is_scalar($input) ? trim((string) $input) : '';

        return [
            'version' => '1.0',
            'subject_context' => $subjectContext,
            'blocks' => $text !== '' ? [
                [
                    'id' => 'blk_' . substr(md5($text), 0, 8),
                    'type' => 'paragraph',
                    'data' => ['text' => $text],
                ],
            ] : [],
        ];
    }

    /**
     * Sanitize a single content block against XSS while preserving LaTeX, mhchem (\ce{...}), and Javanese Unicode.
     */
    public function sanitizeBlock(array $block): array
    {
        $type = $block['type'] ?? 'paragraph';
        $data = is_array($block['data'] ?? null) ? $block['data'] : [];
        $id = isset($block['id']) && is_string($block['id']) ? preg_replace('/[^a-zA-Z0-9_\-]/', '', $block['id']) : 'blk_' . bin2hex(random_bytes(4));

        return [
            'id' => $id ?: 'blk_1',
            'type' => in_array($type, [
                'heading',
                'paragraph',
                'formula',
                'chemistry',
                'javanese_text',
                'list',
                'callout',
                'blockquote',
                'table',
                'youtube',
                'image',
                'code',
            ], true) ? $type : 'paragraph',
            'data' => $this->sanitizeBlockData($type, $data),
        ];
    }

    protected function sanitizeBlockData(string $type, array $data): array
    {
        return match ($type) {
            'heading' => [
                'level' => in_array((int) ($data['level'] ?? 2), [2, 3, 4], true) ? (int) ($data['level'] ?? 2) : 2,
                'text' => $this->cleanInlineText((string) ($data['text'] ?? '')),
            ],
            'formula', 'chemistry' => [
                'mode' => ($type === 'chemistry' || ($data['mode'] ?? '') === 'chemistry') ? 'chemistry' : 'math',
                'latex' => trim(preg_replace('/<\/?[a-zA-Z][a-zA-Z0-9\-]*(?:\s[^>]*)?>/', '', (string) ($data['latex'] ?? '')) ?? ''),
                'caption' => $this->cleanInlineText((string) ($data['caption'] ?? '')),
            ],
            'javanese_text' => [
                'script' => trim(preg_replace('/<\/?[a-zA-Z][a-zA-Z0-9\-]*(?:\s[^>]*)?>/', '', (string) ($data['script'] ?? '')) ?? ''),
                'latin' => $this->cleanInlineText((string) ($data['latin'] ?? '')),
                'speech_level' => in_array($data['speech_level'] ?? 'ngoko', ['ngoko', 'krama_madya', 'krama_inggil'], true)
                    ? $data['speech_level']
                    : 'ngoko',
                'meaning' => $this->cleanInlineText((string) ($data['meaning'] ?? '')),
            ],
            'list' => [
                'style' => ($data['style'] ?? 'unordered') === 'ordered' ? 'ordered' : 'unordered',
                'items' => array_values(array_filter(array_map(
                    fn ($item) => $this->cleanInlineText((string) $item),
                    is_array($data['items'] ?? null) ? $data['items'] : []
                ))),
            ],
            'callout' => [
                'variant' => in_array($data['variant'] ?? 'info', ['info', 'formula', 'warning', 'javanese'], true)
                    ? $data['variant']
                    : 'info',
                'title' => $this->cleanInlineText((string) ($data['title'] ?? '')),
                'text' => $this->cleanInlineText((string) ($data['text'] ?? '')),
            ],
            'blockquote' => [
                'text' => $this->cleanInlineText((string) ($data['text'] ?? '')),
                'cite' => $this->cleanInlineText((string) ($data['cite'] ?? '')),
            ],
            'table' => [
                'headers' => array_map(
                    fn ($h) => $this->cleanInlineText((string) $h),
                    is_array($data['headers'] ?? null) ? $data['headers'] : []
                ),
                'rows' => array_map(
                    fn ($row) => is_array($row) ? array_map(fn ($cell) => $this->cleanInlineText((string) $cell), $row) : [],
                    is_array($data['rows'] ?? null) ? $data['rows'] : []
                ),
            ],
            'youtube' => [
                'video_id' => $this->extractYoutubeId((string) ($data['video_id'] ?? $data['url'] ?? '')),
                'title' => $this->cleanInlineText((string) ($data['title'] ?? 'Video Pembelajaran')),
            ],
            'image' => [
                'url' => filter_var((string) ($data['url'] ?? ''), FILTER_SANITIZE_URL),
                'caption' => $this->cleanInlineText((string) ($data['caption'] ?? '')),
            ],
            'code' => [
                'code' => (string) ($data['code'] ?? ''),
                'language' => preg_replace('/[^a-z0-9\-]/i', '', (string) ($data['language'] ?? 'text')),
            ],
            default => [
                'text' => $this->cleanInlineText((string) ($data['text'] ?? $data['html'] ?? '')),
            ],
        };
    }

    protected function extractYoutubeId(string $raw): string
    {
        $trimmed = trim($raw);
        if (preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([a-zA-Z0-9_\-]{6,15})/', $trimmed, $m)) {
            return $m[1];
        }

        return preg_replace('/[^a-zA-Z0-9_\-]/', '', $trimmed) ?? '';
    }

    /**
     * Clean inline text: strip unsafe HTML tags while preserving math comparisons (<, >, <=>) and safe formatting tags.
     */
    public function cleanInlineText(string $text): string
    {
        $trimmed = trim($text);
        if ($trimmed === '') {
            return '';
        }

        // Only strip actual HTML tags (<tag...>, </tag>) not in the safe inline whitelist, preserving math '< 0' and '<=>'
        $cleaned = preg_replace_callback(
            '/<(\/?)([a-zA-Z][a-zA-Z0-9\-]*)(\s[^>]*)?>/',
            static function (array $m): string {
                $closing = $m[1];
                $tag = strtolower($m[2]);
                $attrs = $m[3] ?? '';
                if (in_array($tag, ['b', 'strong', 'em', 'i', 'sub', 'sup', 'code', 'br'], true)) {
                    return $tag === 'br' ? '<br>' : "<{$closing}{$tag}>";
                }
                if ($tag === 'a') {
                    if ($closing === '/') {
                        return '</a>';
                    }
                    if (preg_match('/href\s*=\s*["\'](https?:\/\/[^\s"\'<>]+|\/[^\s"\'<>]*)["\']/i', $attrs, $hrefMatch)) {
                        $safeUrl = htmlspecialchars($hrefMatch[1], ENT_QUOTES, 'UTF-8');
                        return "<a href=\"{$safeUrl}\" target=\"_blank\" rel=\"noopener noreferrer\" class=\"learning-link\">";
                    }
                }

                return '';
            },
            $trimmed
        ) ?? $trimmed;

        return $cleaned;
    }

    /**
     * Compile structured content JSON into safe, semantic HTML ready for <x-learning.content-renderer>
     */
    public function renderToHtml(array $contentJson): string
    {
        $blocks = $contentJson['blocks'] ?? [];
        if (! is_array($blocks) || empty($blocks)) {
            return '';
        }

        $htmlParts = [];

        foreach ($blocks as $block) {
            $type = $block['type'] ?? 'paragraph';
            $data = $block['data'] ?? [];

            switch ($type) {
                case 'heading':
                    $level = in_array((int) ($data['level'] ?? 2), [2, 3, 4], true) ? (int) $data['level'] : 2;
                    $text = $this->formatInlineNotations((string) ($data['text'] ?? ''));
                    $htmlParts[] = "<h{$level} class=\"learning-content__heading learning-content__heading--h{$level}\">{$text}</h{$level}>";
                    break;

                case 'formula':
                case 'chemistry':
                    $latex = htmlspecialchars((string) ($data['latex'] ?? ''), ENT_QUOTES, 'UTF-8');
                    $caption = $this->formatInlineNotations((string) ($data['caption'] ?? ''));
                    $modeClass = ($type === 'chemistry' || ($data['mode'] ?? '') === 'chemistry')
                        ? 'learning-formula--chemistry'
                        : 'learning-formula--math';
                    $captionHtml = $caption !== '' ? "<figcaption class=\"learning-formula__caption\">{$caption}</figcaption>" : '';
                    $htmlParts[] = "<figure class=\"learning-formula {$modeClass}\" data-math-block=\"true\"><div class=\"learning-formula__expression\">\\[{$latex}\\]</div>{$captionHtml}</figure>";
                    break;

                case 'javanese_text':
                    $script = htmlspecialchars((string) ($data['script'] ?? ''), ENT_QUOTES, 'UTF-8');
                    $latin = $this->formatInlineNotations((string) ($data['latin'] ?? ''));
                    $meaning = $this->formatInlineNotations((string) ($data['meaning'] ?? ''));
                    $level = match ($data['speech_level'] ?? 'ngoko') {
                        'krama_inggil' => 'Krama Inggil',
                        'krama_madya' => 'Krama Madya',
                        default => 'Ngoko Lugu / Alus',
                    };
                    $latinHtml = $latin !== '' ? "<div class=\"learning-javanese__latin\"><strong>Transliterasi Latin:</strong> {$latin}</div>" : '';
                    $meaningHtml = $meaning !== '' ? "<div class=\"learning-javanese__meaning\"><strong>Makna / Teges:</strong> {$meaning}</div>" : '';
                    $htmlParts[] = "<section class=\"learning-javanese\" lang=\"jv\"><div class=\"learning-javanese__header\"><span class=\"badge badge--primary\">{$level}</span><span class=\"learning-javanese__label\">Aksara Jawa Unicode</span></div><div class=\"learning-javanese__script\" dir=\"ltr\">{$script}</div>{$latinHtml}{$meaningHtml}</section>";
                    break;

                case 'list':
                    $tag = ($data['style'] ?? 'unordered') === 'ordered' ? 'ol' : 'ul';
                    $listClass = $tag === 'ol' ? 'learning-content__list learning-content__list--ordered' : 'learning-content__list';
                    $itemsHtml = '';
                    foreach (($data['items'] ?? []) as $item) {
                        $itemsHtml .= '<li>' . $this->formatInlineNotations((string) $item) . '</li>';
                    }
                    $htmlParts[] = "<{$tag} class=\"{$listClass}\">{$itemsHtml}</{$tag}>";
                    break;

                case 'callout':
                    $variant = htmlspecialchars((string) ($data['variant'] ?? 'info'), ENT_QUOTES, 'UTF-8');
                    $title = $this->formatInlineNotations((string) ($data['title'] ?? 'Catatan Penting'));
                    $text = $this->formatInlineNotations((string) ($data['text'] ?? ''));
                    $htmlParts[] = "<aside class=\"learning-callout learning-callout--{$variant}\"><h4 class=\"learning-callout__title\">{$title}</h4><div class=\"learning-callout__body\">{$text}</div></aside>";
                    break;

                case 'blockquote':
                    $text = $this->formatInlineNotations((string) ($data['text'] ?? ''));
                    $cite = $this->formatInlineNotations((string) ($data['cite'] ?? ''));
                    $citeHtml = $cite !== '' ? "<footer class=\"learning-blockquote__cite\">— {$cite}</footer>" : '';
                    if ($text !== '') {
                        $htmlParts[] = "<blockquote class=\"learning-blockquote\"><p class=\"learning-blockquote__text\">{$text}</p>{$citeHtml}</blockquote>";
                    }
                    break;

                case 'table':
                    $headers = $data['headers'] ?? [];
                    $rows = $data['rows'] ?? [];
                    $thead = '';
                    if (! empty($headers)) {
                        $ths = implode('', array_map(fn ($h) => '<th>' . $this->formatInlineNotations((string) $h) . '</th>', $headers));
                        $thead = "<thead><tr>{$ths}</tr></thead>";
                    }
                    $tbodyRows = [];
                    foreach ($rows as $row) {
                        if (is_array($row)) {
                            $tds = implode('', array_map(fn ($cell) => '<td>' . $this->formatInlineNotations((string) $cell) . '</td>', $row));
                            $tbodyRows[] = "<tr>{$tds}</tr>";
                        }
                    }
                    $tbody = '<tbody>' . implode('', $tbodyRows) . '</tbody>';
                    $htmlParts[] = "<div class=\"learning-table-wrap\"><table class=\"learning-table\">{$thead}{$tbody}</table></div>";
                    break;

                case 'youtube':
                    $videoId = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) ($data['video_id'] ?? ''));
                    $title = htmlspecialchars((string) ($data['title'] ?? 'Video Pembelajaran'), ENT_QUOTES, 'UTF-8');
                    if ($videoId !== '') {
                        $htmlParts[] = "<div class=\"learning-video-embed\" data-youtube-id=\"{$videoId}\"><div class=\"learning-video-embed__ratio\"><iframe src=\"https://www.youtube.com/embed/{$videoId}?rel=0&modestbranding=1\" title=\"{$title}\" loading=\"lazy\" allowfullscreen></iframe></div><p class=\"learning-video-embed__caption\">{$title}</p></div>";
                    }
                    break;

                case 'image':
                    $url = htmlspecialchars((string) ($data['url'] ?? ''), ENT_QUOTES, 'UTF-8');
                    $caption = $this->formatInlineNotations((string) ($data['caption'] ?? ''));
                    if ($url !== '') {
                        $captionHtml = $caption !== '' ? "<figcaption class=\"learning-figure__caption\">{$caption}</figcaption>" : '';
                        $htmlParts[] = "<figure class=\"learning-figure\"><img src=\"{$url}\" alt=\"" . strip_tags($caption ?: 'Ilustrasi Materi') . "\" class=\"learning-figure__img\" loading=\"lazy\">{$captionHtml}</figure>";
                    }
                    break;

                case 'code':
                    $code = htmlspecialchars((string) ($data['code'] ?? ''), ENT_QUOTES, 'UTF-8');
                    $lang = htmlspecialchars((string) ($data['language'] ?? 'text'), ENT_QUOTES, 'UTF-8');
                    if ($code !== '') {
                        $htmlParts[] = "<pre class=\"learning-code\" data-lang=\"{$lang}\"><code>{$code}</code></pre>";
                    }
                    break;

                default:
                    $text = $this->formatInlineNotations((string) ($data['text'] ?? $data['html'] ?? ''));
                    if ($text !== '') {
                        $htmlParts[] = "<p class=\"learning-content__paragraph\">{$text}</p>";
                    }
                    break;
            }
        }

        return implode("\n", $htmlParts);
    }

    /**
     * Wrap inline Javanese Unicode runs (U+A980 - U+A9DF) with <span class="jv-text" lang="jv"> so Noto Sans Javanese applies automatically.
     */
    public function formatInlineNotations(string $text): string
    {
        $cleaned = $this->cleanInlineText($text);

        return preg_replace_callback(
            '/([\x{A980}-\x{A9DF}][\x{A980}-\x{A9DF}\s]*)/u',
            fn (array $m) => '<span class="jv-text" lang="jv">' . $m[1] . '</span>',
            $cleaned
        ) ?? $cleaned;
    }

    public function extractPlainText(array $contentJson): string
    {
        $parts = [];
        foreach (($contentJson['blocks'] ?? []) as $block) {
            $data = $block['data'] ?? [];
            foreach (['text', 'latex', 'caption', 'script', 'latin', 'meaning', 'title'] as $key) {
                if (! empty($data[$key]) && is_string($data[$key])) {
                    $parts[] = strip_tags($data[$key]);
                }
            }
            if (! empty($data['items']) && is_array($data['items'])) {
                $parts[] = strip_tags(implode(' ', $data['items']));
            }
        }

        return trim(implode(' ', $parts));
    }

    /**
     * Compile raw input (JSON or text) into [json, html, plain_text] tuple.
     */
    public function compile(mixed $input, string $subjectContext = 'general'): array
    {
        $json = $this->normalizeContentJson($input, $subjectContext);
        $html = $this->renderToHtml($json);
        $plain = $this->extractPlainText($json);

        return [
            'json' => $json,
            'html' => $html,
            'plain_text' => $plain,
        ];
    }

    /**
     * Compile preferring structured JSON if non-empty, otherwise falling back to plain/raw text.
     */
    public function compileWithFallback(mixed $jsonInput, mixed $textInput, string $subjectContext = 'general'): array
    {
        if (! empty($jsonInput)) {
            $compiled = $this->compile($jsonInput, $subjectContext);
            if ($compiled['plain_text'] !== '' || str_contains($compiled['html'], '<img') || str_contains($compiled['html'], '<iframe')) {
                return $compiled;
            }
        }

        return $this->compile($textInput ?? '', $subjectContext);
    }

    /**
     * Default symbol & notation presets for the 4 core subjects in Universal Content Editor.
     */
    public function getSubjectEditorPresets(): array
    {
        return [
            'mathematics' => [
                'label' => 'Matematika & Kalkulus',
                'snippets' => [
                    ['label' => 'Pecahan', 'latex' => '\\frac{a}{b}'],
                    ['label' => 'Akar Pangkat', 'latex' => '\\sqrt[n]{x}'],
                    ['label' => 'Integral Tentu', 'latex' => '\\int_{a}^{b} f(x)\\,dx'],
                    ['label' => 'Limit', 'latex' => '\\lim_{x \\to 0} \\frac{\\sin x}{x} = 1'],
                    ['label' => 'Turunan', 'latex' => '\\frac{df}{dx} = \\lim_{h \\to 0} \\frac{f(x+h)-f(x)}{h}'],
                    ['label' => 'Matriks 2x2', 'latex' => '\\begin{pmatrix} a & b \\\\ c & d \\end{pmatrix}'],
                    ['label' => 'Sistem Persamaan', 'latex' => '\\begin{cases} 2x + y = 7 \\\\ x - y = 2 \\end{cases}'],
                    ['label' => 'Rumus ABC', 'latex' => 'x_{1,2} = \\frac{-b \\pm \\sqrt{b^2 - 4ac}}{2a}'],
                ],
            ],
            'physics' => [
                'label' => 'Fisika & Besaran SI',
                'snippets' => [
                    ['label' => 'Hukum II Newton', 'latex' => '\\sum \\vec{F} = m \\cdot \\vec{a}\\text{ (N)}'],
                    ['label' => 'GLBB', 'latex' => 's = v_0 t + \\frac{1}{2} a t^2\\text{ (m)}'],
                    ['label' => 'Energi Kinetik', 'latex' => 'E_k = \\frac{1}{2} m v^2\\text{ (Joule)}'],
                    ['label' => 'Hukum Coulomb', 'latex' => 'F = k \\frac{|q_1 q_2|}{r^2}\\text{ (N)}'],
                    ['label' => 'Persamaan Gas Ideal', 'latex' => 'P \\cdot V = n \\cdot R \\cdot T'],
                    ['label' => 'Gelombang Berjalan', 'latex' => 'y = A \\sin(\\omega t - kx)'],
                    ['label' => 'Satuan SI Lengkap', 'latex' => '\\text{kg}\\cdot\\text{m/s}^2, \\quad \\Omega, \\quad \\mu\\text{C}, \\quad \\text{W/m}^2'],
                ],
            ],
            'chemistry' => [
                'label' => 'Kimia & Stoikiometri (mhchem)',
                'snippets' => [
                    ['label' => 'Air & Asam Sulfat', 'latex' => '\\ce{H2O(l)}, \\quad \\ce{H2SO4(aq)}, \\quad \\ce{CO2(g)}'],
                    ['label' => 'Ion & Muatan', 'latex' => '\\ce{Na+}, \\quad \\ce{Ca^2+}, \\quad \\ce{SO4^2-}, \\quad \\ce{NH4+}'],
                    ['label' => 'Kesetimbangan Haber', 'latex' => '\\ce{N2(g) + 3H2(g) <=> 2NH3(g)} \\quad \\Delta H = -92,4\\text{ kJ/mol}'],
                    ['label' => 'Reaksi Redoks', 'latex' => '\\ce{MnO4-(aq) + 8H+(aq) + 5Fe^2+(aq) -> Mn^2+(aq) + 5Fe^3+(aq) + 4H2O(l)}'],
                    ['label' => 'Netralisasi Asam-Basa', 'latex' => '\\ce{HCl(aq) + NaOH(aq) -> NaCl(aq) + H2O(l)}'],
                    ['label' => 'Rumus Mol & Molaritas', 'latex' => 'n = \\frac{m}{M_r}\\text{ (mol)}, \\quad M = \\frac{n}{V}\\text{ (mol/L)}'],
                ],
            ],
            'javanese' => [
                'label' => 'Bahasa & Aksara Jawa (Unicode Hanacaraka)',
                'characters' => [
                    'nglegena' => ['ꦲ' => 'ha', 'ꦤ' => 'na', 'ꦕ' => 'ca', 'ꦫ' => 'ra', 'ꦏ' => 'ka', 'ꦣ' => 'da', 'ꦠ' => 'ta', 'ꦱ' => 'sa', 'ꦮ' => 'wa', 'ꦭ' => 'la', 'ꦥ' => 'pa', 'ꦝ' => 'dha', 'ꦗ' => 'ja', 'ꦪ' => 'ya', 'ꦚ' => 'nya', 'ꦩ' => 'ma', 'ꦒ' => 'ga', 'ꦧ' => 'ba', 'ꦛ' => 'tha', 'ꦔ' => 'nga'],
                    'sandhangan' => ['ꦶ' => 'wulu (i)', 'ꦸ' => 'suku (u)', 'ꦺ' => 'taling (é)', 'ꦼ' => 'pepet (e)', 'ꦺꦴ' => 'taling tarung (o)', 'ꦂ' => 'layar (-r)', 'ꦁ' => 'cecak (-ng)', 'ꦃ' => 'wignyan (-h)', '꧀' => 'pangkon (paten)', 'ꦽ' => 'keret (-re)', 'ꦾ' => 'pengkal (-ya)', 'ꦿ' => 'cakra (-ra)'],
                    'murda_swara' => ['ꦑ' => 'Ka Murda', 'ꦓ' => 'Ga Murda', 'ꦖ' => 'Ca Murda', 'ꦟ' => 'Na Murda', 'ꦡ' => 'Ta Murda', 'ꦦ' => 'Pa Murda', 'ꦯ' => 'Sa Murda', 'ꦄ' => 'Swara A', 'ꦆ' => 'Swara I', 'ꦈ' => 'Swara U', 'ꦌ' => 'Swara E', 'ꦎ' => 'Swara O'],
                    'angka_tanda' => ['꧋' => 'adeg-adeg', '꧈' => 'pada lingsa (,)', '꧉' => 'pada lungsi (.)', '꧐' => '0', '꧑' => '1', '꧒' => '2', '꧓' => '3', '꧔' => '4', '꧕' => '5', '꧖' => '6', '꧗' => '7', '꧘' => '8', '꧙' => '9'],
                ],
            ],
        ];
    }
}

