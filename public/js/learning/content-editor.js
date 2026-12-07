/**
 * Universal Content Editor & Visual Block Authoring Studio
 * Supports structured blocks (Heading, Paragraph, Formula, Chemistry, Javanese Text, Callout, List, Table)
 * and Raw Text/LaTeX mode with live KaTeX + mhchem + Javanese Unicode preview.
 */
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-content-editor]').forEach((editorRoot) => {
        const textarea = editorRoot.querySelector('[data-editor-textarea]');
        const jsonInput = editorRoot.querySelector('[data-editor-json]');
        const blocksPanel = editorRoot.querySelector('[data-editor-blocks-panel]');
        const rawPanel = editorRoot.querySelector('[data-editor-raw-panel]');
        const previewBox = editorRoot.querySelector('[data-editor-preview]');
        const subjectContext = editorRoot.getAttribute('data-subject-context') || 'general';

        let activeInputEl = textarea;
        let currentMode = 'blocks';
        let blocks = [];

        function uid() {
            return 'blk_' + Math.random().toString(36).substring(2, 9);
        }

        function escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function wrapJavaneseInline(str) {
            const safeHtml = escapeHtml(str)
                .replace(/&lt;(\/?(strong|b|em|i|sub|sup|code|br))&gt;/gi, '<$1>')
                .replace(/&lt;a\s+href=&quot;(https?:\/\/[^&]+|\/[^&]*)&quot;&gt;([\s\S]*?)&lt;\/a&gt;/gi, '<a href="$1" target="_blank" rel="noopener noreferrer" class="learning-link">$2</a>');
            return safeHtml.replace(
                /([\uA980-\uA9DF][\uA980-\uA9DF\s]*)/g,
                '<span class="jv-text" lang="jv">$1</span>'
            );
        }

        function parseRawTextToBlocks(rawText) {
            const chunks = String(rawText || '')
                .split(/\n{2,}/)
                .map((p) => p.trim())
                .filter(Boolean);

            if (chunks.length === 0) {
                return [
                    {
                        id: uid(),
                        type: 'paragraph',
                        data: { text: '' },
                    },
                ];
            }

            return chunks.map((chunk) => {
                if (chunk.startsWith('## ')) {
                    return { id: uid(), type: 'heading', data: { level: 2, text: chunk.replace(/^##\s+/, '') } };
                }
                if (chunk.startsWith('### ')) {
                    return { id: uid(), type: 'heading', data: { level: 3, text: chunk.replace(/^###\s+/, '') } };
                }
                if (chunk.startsWith('\\[') && chunk.endsWith('\\]')) {
                    const inner = chunk.slice(2, -2).trim();
                    const isChem = inner.includes('\\ce{');
                    return {
                        id: uid(),
                        type: isChem ? 'chemistry' : 'formula',
                        data: { mode: isChem ? 'chemistry' : 'math', latex: inner, caption: '' },
                    };
                }
                if (/^[\uA980-\uA9DF]/.test(chunk)) {
                    return {
                        id: uid(),
                        type: 'javanese_text',
                        data: { script: chunk, latin: '', speech_level: 'krama_inggil', meaning: '' },
                    };
                }
                return { id: uid(), type: 'paragraph', data: { text: chunk } };
            });
        }

        function serializeBlocksToRawText(blockList) {
            return blockList
                .map((blk) => {
                    const d = blk.data || {};
                    switch (blk.type) {
                        case 'heading':
                            return (Number(d.level) === 3 ? '### ' : '## ') + (d.text || '');
                        case 'formula':
                        case 'chemistry':
                            return '\\[' + (d.latex || '') + '\\]';
                        case 'javanese_text':
                            return (d.script || '') + (d.latin ? '\n(' + d.latin + ')' : '');
                        case 'callout':
                            return (d.title ? d.title + ': ' : '') + (d.text || '');
                        case 'list':
                            return (Array.isArray(d.items) ? d.items : []).map((i) => '- ' + i).join('\n');
                        default:
                            return d.text || '';
                    }
                })
                .filter(Boolean)
                .join('\n\n');
        }

        function createDefaultBlock(type) {
            switch (type) {
                case 'heading':
                    return { id: uid(), type: 'heading', data: { level: 2, text: 'Subtopik Pembelajaran Baru' } };
                case 'formula':
                    return {
                        id: uid(),
                        type: 'formula',
                        data: {
                            mode: 'math',
                            latex: subjectContext === 'physics' ? '\\sum \\vec{F} = m \\cdot \\vec{a}\\text{ (N)}' : '\\int_{a}^{b} f(x)\\,dx = F(b) - F(a)',
                            caption: 'Persamaan matematis / hukum fisika',
                        },
                    };
                case 'chemistry':
                    return {
                        id: uid(),
                        type: 'chemistry',
                        data: {
                            mode: 'chemistry',
                            latex: '\\ce{H2SO4(aq) + 2NaOH(aq) -> Na2SO4(aq) + 2H2O(l)}',
                            caption: 'Persamaan reaksi kimia setara',
                        },
                    };
                case 'javanese_text':
                    return {
                        id: uid(),
                        type: 'javanese_text',
                        data: {
                            script: '꧋ꦲꦤꦕꦫꦏꦣꦠꦱꦮꦭꦥꦝꦗꦪꦚꦩꦒꦧꦛꦔ꧉',
                            latin: 'Hana caraka, data sawala, padha jayanya, maga bathanga.',
                            speech_level: 'krama_inggil',
                            meaning: 'Aksara Jawa carakan lengkap.',
                        },
                    };
                case 'callout':
                    return {
                        id: uid(),
                        type: 'callout',
                        data: {
                            variant: 'info',
                            title: 'Konsep Kunci',
                            text: 'Tuliskan rangkuman konsep penting atau rumus utama yang wajib diingat siswa.',
                        },
                    };
                case 'list':
                    return {
                        id: uid(),
                        type: 'list',
                        data: {
                            style: 'ordered',
                            items: ['Langkah penyelesaian pertama', 'Langkah penyelesaian kedua'],
                        },
                    };
                case 'table':
                    return {
                        id: uid(),
                        type: 'table',
                        data: {
                            headers: ['Besaran / Unsur', 'Simbol / Rumus', 'Satuan / Keterangan'],
                            rows: [
                                ['Asam Sulfat', '\\(\\ce{H2SO4}\\)', 'Larutan Elektrolit Kuat'],
                                ['Gaya Resultan', '\\(\\vec{F}\\)', 'Newton (N)'],
                            ],
                        },
                    };
                case 'blockquote':
                    return {
                        id: uid(),
                        type: 'blockquote',
                        data: {
                            text: 'Tuliskan kutipan ilmiah, definisi teorema, atau paribasan Jawa di sini.',
                            cite: 'Sumber Referensi / Tokoh Ilmuwan',
                        },
                    };
                case 'image':
                    return {
                        id: uid(),
                        type: 'image',
                        data: {
                            url: '',
                            caption: 'Keterangan gambar / diagram eksperimen',
                        },
                    };
                case 'youtube':
                    return {
                        id: uid(),
                        type: 'youtube',
                        data: {
                            video_id: 'https://www.youtube.com/watch?v=fNk_zzaMoSs',
                            title: 'Video Penjelasan Visual Materi',
                        },
                    };
                case 'code':
                    return {
                        id: uid(),
                        type: 'code',
                        data: {
                            code: '// Contoh perhitungan / pseudocode\nkecepatan = jarak / waktu;',
                            language: 'text',
                        },
                    };
                default:
                    return { id: uid(), type: 'paragraph', data: { text: '' } };
            }
        }

        function subjectHintText() {
            if (subjectContext === 'mathematics') {
                return 'Mendukung formula LaTeX Matematika \\(...\\)';
            }
            if (subjectContext === 'physics') {
                return 'Mendukung rumus Fisika, vektor \\(\\vec{F}\\), dan satuan SI';
            }
            if (subjectContext === 'chemistry') {
                return 'Mendukung rumus senyawa & reaksi Kimia \\(\\ce{...}\\)';
            }
            if (subjectContext === 'javanese') {
                return 'Mendukung Aksara Jawa Unicode ꧋ꦲꦤꦕꦫꦏ꧉ & Teks Latin';
            }
            return 'Mendukung notasi ilmiah & konten terstruktur';
        }

        function blockTypeLabel(type) {
            const map = {
                heading: 'Judul Subtopik',
                paragraph: 'Paragraf Penjelasan',
                formula: subjectContext === 'physics' ? 'Blok Rumus Fisika & Satuan SI' : 'Blok Rumus Matematika / Kalkulus',
                chemistry: 'Blok Persamaan Reaksi Kimia (mhchem)',
                javanese_text: 'Kartu Aksara Jawa & Unggah-Ungguh',
                callout: 'Kotak Konsep / Catatan Penting',
                blockquote: 'Kutipan / Definisi (Blockquote)',
                list: 'Daftar Langkah / Poin',
                table: 'Tabel Data',
                image: 'Gambar / Diagram Ilustrasi',
                youtube: 'Embed Video YouTube Inline',
                code: 'Kode / Preformatted Text',
            };
            return map[type] || 'Paragraf';
        }

        function renderBlocksPanel() {
            if (!blocksPanel) return;
            blocksPanel.innerHTML = '';

            blocks.forEach((blk, idx) => {
                const card = document.createElement('div');
                card.className = 'editor-block';
                card.setAttribute('data-block-index', String(idx));

                const d = blk.data || {};
                let bodyFieldsHtml = '';

                if (blk.type === 'heading') {
                    bodyFieldsHtml = `
                        <div class="form-grid form-grid--2">
                            <div>
                                <label class="form-label">Level Heading</label>
                                <select class="form-select" data-block-field="level">
                                    <option value="2" ${Number(d.level) === 2 ? 'selected' : ''}>Heading 2 (Subbab Utama)</option>
                                    <option value="3" ${Number(d.level) === 3 ? 'selected' : ''}>Heading 3 (Sub-bagian)</option>
                                </select>
                            </div>
                            <div>
                                <label class="form-label">Teks Judul</label>
                                <input type="text" class="form-input" data-block-field="text" value="${escapeHtml(d.text || '')}" placeholder="Judul bagian materi...">
                            </div>
                        </div>
                    `;
                } else if (blk.type === 'formula' || blk.type === 'chemistry') {
                    const formulaLabel = blk.type === 'chemistry'
                        ? 'Notasi Reaksi Kimia (mhchem \\ce{...})'
                        : (subjectContext === 'physics' ? 'Rumus Fisika & Besaran Vektor (LaTeX)' : 'Formula Matematika / Kalkulus (LaTeX)');
                    const formulaPlaceholder = blk.type === 'chemistry'
                        ? 'Contoh: \\ce{H2SO4(aq) + 2NaOH(aq) -> Na2SO4(aq) + 2H2O(l)}'
                        : (subjectContext === 'physics' ? 'Contoh: \\sum \\vec{F} = m \\cdot \\vec{a}\\text{ (N)}' : 'Contoh: \\int_{a}^{b} f(x)\\,dx = F(b) - F(a)');
                    bodyFieldsHtml = `
                        <div>
                            <label class="form-label">${formulaLabel}</label>
                            <input type="text" class="form-input" data-block-field="latex" data-raw-latex="true" value="${escapeHtml(d.latex || '')}" placeholder="${formulaPlaceholder}">
                        </div>
                        <div>
                            <label class="form-label">Keterangan Rumus / Definisi Variabel (Opsional)</label>
                            <input type="text" class="form-input" data-block-field="caption" value="${escapeHtml(d.caption || '')}" placeholder="Keterangan persamaan...">
                        </div>
                    `;
                } else if (blk.type === 'javanese_text') {
                    bodyFieldsHtml = `
                        <div>
                            <label class="form-label">Teks Aksara Jawa (Unicode Hanacaraka)</label>
                            <textarea rows="2" class="form-textarea jv-text" data-block-field="script" placeholder="꧋ꦲꦤꦕꦫꦏ...">${escapeHtml(d.script || '')}</textarea>
                        </div>
                        <div class="form-grid form-grid--2">
                            <div>
                                <label class="form-label">Tingkatan Bahasa (Unggah-Ungguh)</label>
                                <select class="form-select" data-block-field="speech_level">
                                    <option value="ngoko" ${d.speech_level === 'ngoko' ? 'selected' : ''}>Ngoko Lugu / Alus</option>
                                    <option value="krama_madya" ${d.speech_level === 'krama_madya' ? 'selected' : ''}>Krama Madya</option>
                                    <option value="krama_inggil" ${d.speech_level === 'krama_inggil' ? 'selected' : ''}>Krama Inggil</option>
                                </select>
                            </div>
                            <div>
                                <label class="form-label">Transliterasi Latin</label>
                                <input type="text" class="form-input" data-block-field="latin" value="${escapeHtml(d.latin || '')}" placeholder="Transliterasi bacaan Latin...">
                            </div>
                        </div>
                        <div>
                            <label class="form-label">Makna / Arti Bahasa Indonesia</label>
                            <input type="text" class="form-input" data-block-field="meaning" value="${escapeHtml(d.meaning || '')}" placeholder="Terjemahan atau makna filosofis...">
                        </div>
                    `;
                } else if (blk.type === 'callout') {
                    bodyFieldsHtml = `
                        <div class="form-grid form-grid--2">
                            <div>
                                <label class="form-label">Tipe Kotak</label>
                                <select class="form-select" data-block-field="variant">
                                    <option value="info" ${d.variant === 'info' ? 'selected' : ''}>Konsep Penting (Biru)</option>
                                    <option value="formula" ${d.variant === 'formula' ? 'selected' : ''}>Rangkuman Rumus (Sian)</option>
                                    <option value="warning" ${d.variant === 'warning' ? 'selected' : ''}>Perhatian / Kesalahan Umum (Kuning)</option>
                                    <option value="javanese" ${d.variant === 'javanese' ? 'selected' : ''}>Kaidah Unggah-Ungguh / Tips (Hijau)</option>
                                </select>
                            </div>
                            <div>
                                <label class="form-label">Judul Kotak Konsep</label>
                                <input type="text" class="form-input" data-block-field="title" value="${escapeHtml(d.title || '')}" placeholder="Contoh: Ingat Kaidah Stoikiometri!">
                            </div>
                        </div>
                        <div>
                            <label class="form-label">Isi Penjelasan (${subjectHintText()})</label>
                            <textarea rows="2" class="form-textarea" data-block-field="text">${escapeHtml(d.text || '')}</textarea>
                        </div>
                    `;
                } else if (blk.type === 'list') {
                    const itemsText = (Array.isArray(d.items) ? d.items : []).join('\n');
                    bodyFieldsHtml = `
                        <div class="form-grid form-grid--2">
                            <div>
                                <label class="form-label">Gaya Daftar</label>
                                <select class="form-select" data-block-field="style">
                                    <option value="ordered" ${d.style === 'ordered' ? 'selected' : ''}>Berurutan (1, 2, 3...)</option>
                                    <option value="unordered" ${d.style !== 'ordered' ? 'selected' : ''}>Poin Bullet (•)</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="form-label">Butir-Butir Daftar (Satu baris = satu poin, ${subjectHintText()})</label>
                            <textarea rows="3" class="form-textarea" data-block-field="items_lines">${escapeHtml(itemsText)}</textarea>
                        </div>
                    `;
                } else if (blk.type === 'table') {
                    const headersLine = (Array.isArray(d.headers) ? d.headers : []).join(' | ');
                    const rowsLines = (Array.isArray(d.rows) ? d.rows : []).map((r) => (Array.isArray(r) ? r.join(' | ') : '')).join('\n');
                    bodyFieldsHtml = `
                        <div>
                            <label class="form-label">Header Kolom Tabel (Pisahkan dengan tanda | )</label>
                            <input type="text" class="form-input" data-block-field="headers_pipe" value="${escapeHtml(headersLine)}" placeholder="Kolom 1 | Kolom 2 | Kolom 3">
                        </div>
                        <div>
                            <label class="form-label">Baris Data Tabel (Satu baris per data, pisahkan kolom dengan tanda | )</label>
                            <textarea rows="3" class="form-textarea" data-block-field="rows_pipe">${escapeHtml(rowsLines)}</textarea>
                        </div>
                    `;
                } else if (blk.type === 'blockquote') {
                    bodyFieldsHtml = `
                        <div>
                            <label class="form-label">Isi Kutipan / Definisi (${subjectHintText()})</label>
                            <textarea rows="2" class="form-textarea" data-block-field="text" placeholder="Tuliskan kutipan ilmiah, bunyi hukum, atau paribasan Jawa...">${escapeHtml(d.text || '')}</textarea>
                        </div>
                        <div>
                            <label class="form-label">Sumber / Tokoh (Opsional)</label>
                            <input type="text" class="form-input" data-block-field="cite" value="${escapeHtml(d.cite || '')}" placeholder="Contoh: Isaac Newton — Principia Mathematica">
                        </div>
                    `;
                } else if (blk.type === 'image') {
                    bodyFieldsHtml = `
                        <div>
                            <label class="form-label">URL Gambar / Diagram Ilustrasi</label>
                            <input type="text" class="form-input" data-block-field="url" value="${escapeHtml(d.url || '')}" placeholder="https://contoh.com/diagram-eksperimen.png atau /storage/...">
                        </div>
                        <div>
                            <label class="form-label">Keterangan Gambar / Caption (${subjectHintText()})</label>
                            <input type="text" class="form-input" data-block-field="caption" value="${escapeHtml(d.caption || '')}" placeholder="Penjelasan gambar atau grafik...">
                        </div>
                    `;
                } else if (blk.type === 'youtube') {
                    bodyFieldsHtml = `
                        <div class="form-grid form-grid--2">
                            <div>
                                <label class="form-label">URL Video YouTube atau Video ID</label>
                                <input type="text" class="form-input" data-block-field="video_id" value="${escapeHtml(d.video_id || '')}" placeholder="https://www.youtube.com/watch?v=... atau ID 11 karakter">
                            </div>
                            <div>
                                <label class="form-label">Judul / Keterangan Video</label>
                                <input type="text" class="form-input" data-block-field="title" value="${escapeHtml(d.title || '')}" placeholder="Judul video penjelasan...">
                            </div>
                        </div>
                    `;
                } else if (blk.type === 'code') {
                    bodyFieldsHtml = `
                        <div>
                            <label class="form-label">Teks Preformatted / Kode / Algoritma</label>
                            <textarea rows="3" class="form-textarea font-mono" data-block-field="code" placeholder="Ketik blok kode atau teks preformatted...">${escapeHtml(d.code || '')}</textarea>
                        </div>
                    `;
                } else {
                    bodyFieldsHtml = `
                        <div>
                            <label class="form-label">Paragraf Materi (${subjectHintText()})</label>
                            <textarea rows="3" class="form-textarea" data-block-field="text" placeholder="Tuliskan penjelasan materi...">${escapeHtml(d.text || '')}</textarea>
                        </div>
                    `;
                }

                card.innerHTML = `
                    <div class="editor-block__header">
                        <span class="editor-block__badge">#${idx + 1} • ${blockTypeLabel(blk.type)}</span>
                        <div class="editor-block__actions">
                            <button type="button" class="editor-block__action-btn" data-block-move="up" title="Pindah ke Atas">↑ Naik</button>
                            <button type="button" class="editor-block__action-btn" data-block-move="down" title="Pindah ke Bawah">↓ Turun</button>
                            <button type="button" class="editor-block__action-btn" data-block-duplicate title="Duplikasi Blok">Duplikat</button>
                            <button type="button" class="editor-block__action-btn editor-block__action-btn--danger" data-block-delete title="Hapus Blok">Hapus</button>
                        </div>
                    </div>
                    <div class="flex flex-col gap-3">
                        ${bodyFieldsHtml}
                    </div>
                `;

                card.querySelectorAll('input, textarea, select').forEach((fieldEl) => {
                    fieldEl.addEventListener('focus', () => {
                        activeInputEl = fieldEl;
                    });
                    fieldEl.addEventListener('input', () => {
                        updateBlockFromField(idx, fieldEl);
                    });
                    fieldEl.addEventListener('change', () => {
                        updateBlockFromField(idx, fieldEl);
                    });
                });

                card.querySelector('[data-block-move="up"]')?.addEventListener('click', () => {
                    if (idx > 0) {
                        const tmp = blocks[idx - 1];
                        blocks[idx - 1] = blocks[idx];
                        blocks[idx] = tmp;
                        renderBlocksPanel();
                        syncOutputs();
                    }
                });

                card.querySelector('[data-block-move="down"]')?.addEventListener('click', () => {
                    if (idx < blocks.length - 1) {
                        const tmp = blocks[idx + 1];
                        blocks[idx + 1] = blocks[idx];
                        blocks[idx] = tmp;
                        renderBlocksPanel();
                        syncOutputs();
                    }
                });

                card.querySelector('[data-block-duplicate]')?.addEventListener('click', () => {
                    const copy = JSON.parse(JSON.stringify(blocks[idx]));
                    copy.id = uid();
                    blocks.splice(idx + 1, 0, copy);
                    renderBlocksPanel();
                    syncOutputs();
                });

                card.querySelector('[data-block-delete]')?.addEventListener('click', () => {
                    if (blocks.length <= 1) {
                        blocks = [{ id: uid(), type: 'paragraph', data: { text: '' } }];
                    } else {
                        blocks.splice(idx, 1);
                    }
                    renderBlocksPanel();
                    syncOutputs();
                });

                blocksPanel.appendChild(card);
            });
        }

        function updateBlockFromField(idx, fieldEl) {
            const blk = blocks[idx];
            if (!blk) return;
            const key = fieldEl.getAttribute('data-block-field');
            const val = fieldEl.value;

            if (key === 'level') {
                blk.data.level = Number(val) || 2;
            } else if (key === 'items_lines') {
                blk.data.items = val.split(/\r?\n/).map((s) => s.trim()).filter(Boolean);
            } else if (key === 'headers_pipe') {
                blk.data.headers = val.split('|').map((s) => s.trim()).filter(Boolean);
            } else if (key === 'rows_pipe') {
                blk.data.rows = val
                    .split(/\r?\n/)
                    .map((line) => line.trim())
                    .filter(Boolean)
                    .map((line) => line.split('|').map((cell) => cell.trim()));
            } else if (key) {
                blk.data[key] = val;
            }

            syncOutputs();
        }

        function renderPreviewHtml(blockList) {
            return blockList
                .map((blk) => {
                    const d = blk.data || {};
                    switch (blk.type) {
                        case 'heading': {
                            const lvl = Number(d.level) === 3 ? 3 : 2;
                            return `<h${lvl} class="learning-content__heading learning-content__heading--h${lvl}">${wrapJavaneseInline(d.text || '')}</h${lvl}>`;
                        }
                        case 'formula':
                        case 'chemistry': {
                            const modeCls = blk.type === 'chemistry' ? 'learning-formula--chemistry' : 'learning-formula--math';
                            const cap = d.caption ? `<figcaption class="learning-formula__caption">${wrapJavaneseInline(d.caption)}</figcaption>` : '';
                            return `<figure class="learning-formula ${modeCls}"><div class="learning-formula__expression">\\[${escapeHtml(d.latex || '')}\\]</div>${cap}</figure>`;
                        }
                        case 'javanese_text': {
                            const lvlLabel = d.speech_level === 'krama_inggil' ? 'Krama Inggil' : d.speech_level === 'krama_madya' ? 'Krama Madya' : 'Ngoko';
                            const lat = d.latin ? `<div class="learning-javanese__latin"><strong>Transliterasi Latin:</strong> ${escapeHtml(d.latin)}</div>` : '';
                            const mean = d.meaning ? `<div class="learning-javanese__meaning"><strong>Makna / Teges:</strong> ${escapeHtml(d.meaning)}</div>` : '';
                            return `<section class="learning-javanese" lang="jv"><div class="learning-javanese__header"><span class="badge badge--primary">${lvlLabel}</span><span class="learning-javanese__label">Aksara Jawa Unicode</span></div><div class="learning-javanese__script">${escapeHtml(d.script || '')}</div>${lat}${mean}</section>`;
                        }
                        case 'callout': {
                            const v = d.variant || 'info';
                            return `<aside class="learning-callout learning-callout--${escapeHtml(v)}"><h4 class="learning-callout__title">${wrapJavaneseInline(d.title || 'Catatan Penting')}</h4><div class="learning-callout__body">${wrapJavaneseInline(d.text || '')}</div></aside>`;
                        }
                        case 'list': {
                            const tag = d.style === 'ordered' ? 'ol' : 'ul';
                            const items = (Array.isArray(d.items) ? d.items : []).map((i) => `<li>${wrapJavaneseInline(i)}</li>`).join('');
                            return `<${tag} class="learning-content__list">${items}</${tag}>`;
                        }
                        case 'table': {
                            const ths = (Array.isArray(d.headers) ? d.headers : []).map((h) => `<th>${wrapJavaneseInline(h)}</th>`).join('');
                            const trs = (Array.isArray(d.rows) ? d.rows : [])
                                .map((row) => `<tr>${(Array.isArray(row) ? row : []).map((c) => `<td>${wrapJavaneseInline(c)}</td>`).join('')}</tr>`)
                                .join('');
                            return `<div class="learning-table-wrap"><table class="learning-table"><thead><tr>${ths}</tr></thead><tbody>${trs}</tbody></table></div>`;
                        }
                        case 'blockquote': {
                            const citeHtml = d.cite ? `<footer class="learning-blockquote__cite">— ${wrapJavaneseInline(d.cite)}</footer>` : '';
                            return `<blockquote class="learning-blockquote"><p class="learning-blockquote__text">${wrapJavaneseInline(d.text || '')}</p>${citeHtml}</blockquote>`;
                        }
                        case 'image': {
                            if (!d.url) return `<div class="text-caption text-muted">[Gambar Ilustrasi: masukkan URL gambar]</div>`;
                            const capHtml = d.caption ? `<figcaption class="learning-figure__caption">${wrapJavaneseInline(d.caption)}</figcaption>` : '';
                            return `<figure class="learning-figure"><img src="${escapeHtml(d.url)}" alt="${escapeHtml(d.caption || 'Ilustrasi')}" class="learning-figure__img">${capHtml}</figure>`;
                        }
                        case 'youtube': {
                            const rawVid = String(d.video_id || '').trim();
                            const match = rawVid.match(/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([a-zA-Z0-9_\-]{6,15})/);
                            const vid = match ? match[1] : rawVid.replace(/[^a-zA-Z0-9_\-]/g, '');
                            if (!vid) return `<div class="text-caption text-muted">[Video YouTube: masukkan URL YouTube]</div>`;
                            return `<div class="learning-video-embed"><div class="learning-video-embed__ratio"><iframe src="https://www.youtube.com/embed/${escapeHtml(vid)}?rel=0&modestbranding=1" title="${escapeHtml(d.title || 'Video Pembelajaran')}" loading="lazy" allowfullscreen></iframe></div><p class="learning-video-embed__caption">${escapeHtml(d.title || 'Video Pembelajaran')}</p></div>`;
                        }
                        case 'code': {
                            return `<pre class="learning-code"><code>${escapeHtml(d.code || '')}</code></pre>`;
                        }
                        default:
                            return d.text ? `<p class="learning-content__paragraph">${wrapJavaneseInline(d.text)}</p>` : '';
                    }
                })
                .join('\n');
        }

        function syncOutputs() {
            const payload = {
                version: '1.0',
                subject_context: subjectContext,
                blocks,
            };

            if (jsonInput) {
                jsonInput.value = JSON.stringify(payload);
            }

            if (textarea && currentMode === 'blocks') {
                textarea.value = serializeBlocksToRawText(blocks);
            }

            if (previewBox) {
                previewBox.innerHTML = renderPreviewHtml(blocks);
                if (window.LMS && window.LMS.math) {
                    window.LMS.math.renderAll(previewBox);
                } else if (window.LmsMathRender && typeof window.LmsMathRender.renderAll === 'function') {
                    window.LmsMathRender.renderAll(previewBox);
                }
            }
        }

        // Initialize initial blocks
        try {
            const rawInit = editorRoot.getAttribute('data-initial-blocks');
            const parsedInit = rawInit ? JSON.parse(rawInit) : [];
            if (Array.isArray(parsedInit) && parsedInit.length > 0) {
                blocks = parsedInit;
            } else {
                blocks = parseRawTextToBlocks(textarea ? textarea.value : '');
            }
        } catch (e) {
            blocks = parseRawTextToBlocks(textarea ? textarea.value : '');
        }

        renderBlocksPanel();
        syncOutputs();

        // Mode switcher
        editorRoot.querySelectorAll('[data-editor-mode-btn]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const targetMode = btn.getAttribute('data-editor-mode-btn') || 'blocks';
                currentMode = targetMode;

                editorRoot.querySelectorAll('[data-editor-mode-btn]').forEach((b) => {
                    b.classList.toggle('content-editor__mode-btn--active', b === btn);
                });

                if (targetMode === 'raw') {
                    blocksPanel?.classList.add('hidden');
                    rawPanel?.classList.remove('hidden');
                    if (textarea) {
                        textarea.value = serializeBlocksToRawText(blocks);
                        activeInputEl = textarea;
                    }
                } else {
                    if (textarea) {
                        blocks = parseRawTextToBlocks(textarea.value);
                    }
                    rawPanel?.classList.add('hidden');
                    blocksPanel?.classList.remove('hidden');
                    renderBlocksPanel();
                    syncOutputs();
                }
            });
        });

        // Add block toolbar buttons
        editorRoot.querySelectorAll('[data-add-block]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const type = btn.getAttribute('data-add-block') || 'paragraph';
                blocks.push(createDefaultBlock(type));
                if (currentMode !== 'blocks') {
                    editorRoot.querySelector('[data-editor-mode-btn="blocks"]')?.click();
                } else {
                    renderBlocksPanel();
                    syncOutputs();
                }
            });
        });

        // Subject Palette Tabs
        editorRoot.querySelectorAll('[data-palette-tab]').forEach((tabBtn) => {
            tabBtn.addEventListener('click', () => {
                const targetPalette = tabBtn.getAttribute('data-palette-tab');
                editorRoot.querySelectorAll('[data-palette-tab]').forEach((b) => {
                    b.classList.toggle('content-editor__palette-tab--active', b === tabBtn);
                });
                editorRoot.querySelectorAll('[data-palette-panel]').forEach((panel) => {
                    panel.classList.toggle('hidden', panel.getAttribute('data-palette-panel') !== targetPalette);
                });
            });
        });

        // Insert snippet into active input (or create/append to last block)
        editorRoot.querySelectorAll('[data-insert-snippet]').forEach((chip) => {
            chip.addEventListener('click', (event) => {
                event.preventDefault();
                const targetField = activeInputEl && editorRoot.contains(activeInputEl)
                    ? activeInputEl
                    : editorRoot.querySelector('[data-editor-blocks-panel] textarea, [data-editor-blocks-panel] input[type="text"]') || textarea;

                if (!targetField) return;

                const isRawLatexField = targetField.getAttribute('data-raw-latex') === 'true';
                const snippet = isRawLatexField
                    ? (chip.getAttribute('data-insert-raw') || chip.getAttribute('data-insert-snippet') || '')
                    : (chip.getAttribute('data-insert-snippet') || '');

                const start = targetField.selectionStart || targetField.value.length;
                const end = targetField.selectionEnd || targetField.value.length;
                const current = targetField.value;
                targetField.value = current.substring(0, start) + snippet + current.substring(end);
                const nextPos = start + snippet.length;
                targetField.focus();
                if (typeof targetField.setSelectionRange === 'function') {
                    targetField.setSelectionRange(nextPos, nextPos);
                }
                targetField.dispatchEvent(new Event('input', { bubbles: true }));
            });
        });

        textarea?.addEventListener('input', () => {
            if (currentMode === 'raw') {
                blocks = parseRawTextToBlocks(textarea.value);
                syncOutputs();
            }
        });

        // Inline format wrap buttons (bold, italic, sub, sup, code)
        editorRoot.querySelectorAll('[data-format-wrap]').forEach((fmtBtn) => {
            fmtBtn.addEventListener('click', (event) => {
                event.preventDefault();
                const tag = fmtBtn.getAttribute('data-format-wrap') || 'strong';
                const targetField = activeInputEl && editorRoot.contains(activeInputEl)
                    ? activeInputEl
                    : editorRoot.querySelector('[data-editor-blocks-panel] textarea, [data-editor-blocks-panel] input[type="text"]') || textarea;

                if (!targetField) return;

                const start = targetField.selectionStart ?? targetField.value.length;
                const end = targetField.selectionEnd ?? targetField.value.length;
                const selected = targetField.value.substring(start, end) || 'teks';
                const wrapped = `<${tag}>${selected}</${tag}>`;

                targetField.value = targetField.value.substring(0, start) + wrapped + targetField.value.substring(end);
                targetField.focus();
                if (typeof targetField.setSelectionRange === 'function') {
                    targetField.setSelectionRange(start + tag.length + 2, start + tag.length + 2 + selected.length);
                }
                targetField.dispatchEvent(new Event('input', { bubbles: true }));
            });
        });

        // Programmatic API so external modal scripts can populate this editor instance dynamically
        editorRoot.setEditorContent = (rawOrJson) => {
            if (rawOrJson && typeof rawOrJson === 'object' && Array.isArray(rawOrJson.blocks) && rawOrJson.blocks.length > 0) {
                blocks = JSON.parse(JSON.stringify(rawOrJson.blocks));
            } else if (typeof rawOrJson === 'string' && rawOrJson.trim().startsWith('{')) {
                try {
                    const parsed = JSON.parse(rawOrJson);
                    blocks = Array.isArray(parsed.blocks) && parsed.blocks.length > 0
                        ? parsed.blocks
                        : parseRawTextToBlocks(rawOrJson);
                } catch (e) {
                    blocks = parseRawTextToBlocks(rawOrJson);
                }
            } else {
                blocks = parseRawTextToBlocks(String(rawOrJson || ''));
            }
            if (textarea) {
                textarea.value = serializeBlocksToRawText(blocks);
            }
            renderBlocksPanel();
            syncOutputs();
        };
    });
});
