<style>
    .ai-helper-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        margin-bottom: 6px;
        padding: 4px 8px;
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 4px;
    }

    .ai-helper-label {
        font-size: 0.72rem;
        color: #475569;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .ai-helper-actions {
        display: inline-flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 5px;
    }

    .btn-ai-assist {
        font-size: 0.72rem;
        line-height: 1.3;
        padding: 3px 9px;
        border-radius: 4px;
        font-weight: 600;
        transition: all 0.15s ease;
    }

    .btn-ai-generate {
        color: #001f3f;
        background-color: #ffffff;
        border: 1px solid #001f3f;
    }

    .btn-ai-generate:hover:not(:disabled) {
        color: #ffffff;
        background-color: #001f3f;
    }

    .btn-ai-refine {
        color: #334155;
        background-color: #ffffff;
        border: 1px solid #cbd5e1;
    }

    .btn-ai-refine:hover:not(:disabled) {
        color: #0f172a;
        background-color: #e2e8f0;
    }

    .btn-ai-undo {
        color: #9a3412;
        background-color: #fff7ed;
        border: 1px solid #fdba74;
    }

    .btn-ai-undo:hover:not(:disabled) {
        background-color: #ffedd5;
    }

    @media (min-width: 768px) {
        textarea[name="profil_peserta"] + .note-editor .note-editable {
            min-height: var(--profil-peserta-min-height, 161px);
        }
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const editors = document.querySelectorAll('form textarea.summernote-editor');
        if (!editors.length) return;

        const endpointUrl = @json(route('ai.assist-narrative'));
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        function showAiToast(icon, title) {
            if (typeof Swal !== 'undefined') {
                Swal.mixin({
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 2800,
                    timerProgressBar: true
                }).fire({ icon, title });
            }
        }

        function showAiError(message) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Asisten AI',
                    text: message,
                    confirmButtonColor: '#001f3f',
                    confirmButtonText: 'Mengerti'
                });
            } else {
                alert(message);
            }
        }

        function getEditorHtml(textarea) {
            if (typeof $ !== 'undefined' && typeof $.fn.summernote === 'function') {
                const $t = $(textarea);
                if ($t.data('summernote') || $t.next('.note-editor').length) {
                    return $t.summernote('code') || '';
                }
            }
            return textarea.value || '';
        }

        function setEditorHtml(textarea, html) {
            if (typeof $ !== 'undefined' && typeof $.fn.summernote === 'function') {
                const $t = $(textarea);
                if ($t.data('summernote') || $t.next('.note-editor').length) {
                    $t.summernote('code', html);
                }
            }
            textarea.value = html;
            textarea.dispatchEvent(new Event('input', { bubbles: true }));
            textarea.dispatchEvent(new Event('change', { bubbles: true }));
            if (typeof window.scheduleUpdateProgress === 'function') {
                window.scheduleUpdateProgress();
            }
        }

        function getRencanaUuid(form) {
            return ((form.querySelector('input[name="rencana_kegiatan_id"]')?.value || '').trim() ||
                (form.getAttribute('data-rencana-uuid') || '').trim());
        }

        function collectFormContext(form, currentFieldName) {
            const isRencana = form.id === 'rencana-kegiatan-form';
            const isLangsung = !!form.querySelector('input[name="is_laporan_langsung"]');
            const formType = isRencana ? 'rencana' : (isLangsung ? 'laporan_langsung' : 'laporan');

            const getVal = (selector) => (form.querySelector(selector)?.value || '').trim();
            const getNarrativeSnippet = (name) => {
                if (name === currentFieldName) return null;
                const el = form.querySelector(`textarea[name="${name}"]`);
                if (!el) return null;
                const html = getEditorHtml(el);
                const tmp = document.createElement('div');
                tmp.innerHTML = html;
                const plain = (tmp.textContent || tmp.innerText || '').replace(/\s+/g, ' ').trim();
                return plain ? plain.slice(0, 700) : null;
            };

            let jenisKegiatan = '';
            const jenisSelect = form.querySelector('select[name="jenis_kegiatan"]');
            if (jenisSelect && jenisSelect.value) {
                jenisKegiatan = jenisSelect.value === 'lainnya'
                    ? (getVal('input[name="jenis_kegiatan_lainnya"]') || 'Lainnya')
                    : (jenisSelect.options[jenisSelect.selectedIndex]?.text || jenisSelect.value);
            }

            const rencanaUuid = getRencanaUuid(form);

            return {
                rencana_kegiatan_id: rencanaUuid || null,
                context: {
                    form_type: formType,
                    nama_kegiatan: getVal('input[name="nama_kegiatan"]') || getVal('input[name="judul_kegiatan"]') || null,
                    jenis_kegiatan: jenisKegiatan || null,
                    lokasi: getVal('input[name="desa"]') || getVal('input[name="lokasi_kegiatan"]') || null,
                    tanggal_mulai: getVal('input[name="tanggal_mulai"]') || getVal('input[name="realisasi_tanggal_mulai"]') || null,
                    tanggal_selesai: getVal('input[name="tanggal_selesai"]') || getVal('input[name="realisasi_tanggal_selesai"]') || null,
                    peserta: getVal('input[name="estimasi_peserta"]') || getVal('input[name="realisasi_peserta"]') || null,
                    kelompok: getVal('input[name="kelompok"]') || null,
                    deskripsi_terisi: getNarrativeSnippet('deskripsi'),
                    tujuan_terisi: getNarrativeSnippet('tujuan'),
                    rangkaian_terisi: getNarrativeSnippet('rangkaian_kegiatan'),
                    hasil_terisi: getNarrativeSnippet('hasil_dicapai'),
                    output_terisi: getNarrativeSnippet('output_nyata'),
                    dampak_terisi: getNarrativeSnippet('dampak_awal'),
                    kendala_terisi: getNarrativeSnippet('kendala'),
                }
            };
        }

        const excludedFields = new Set(['rincian_kebutuhan', 'profil_peserta']);

        editors.forEach(function(textarea) {
            const fieldName = textarea.getAttribute('name');
            const form = textarea.closest('form');
            if (!fieldName || !form) return;
            if (excludedFields.has(fieldName) || textarea.dataset.aiAssist === 'false') return;

            // Hindari duplikasi bar jika script terpanggil ulang
            if (textarea.previousElementSibling && textarea.previousElementSibling.classList.contains('ai-helper-bar')) {
                return;
            }

            const bar = document.createElement('div');
            bar.className = 'ai-helper-bar';
            bar.innerHTML = `
                <span class="ai-helper-label">
                    <i class="fas fa-magic text-navy"></i> Asisten Penulisan AI
                </span>
                <div class="ai-helper-actions">
                    <button type="button" class="btn btn-ai-assist btn-ai-generate" data-ai-mode="generate"
                        title="Buat atau kembangkan draf dari poin singkat & konteks kegiatan">
                        <i class="fas fa-magic mr-1"></i> Buat Draf AI
                    </button>
                    <button type="button" class="btn btn-ai-assist btn-ai-refine" data-ai-mode="refine"
                        title="Rapikan ejaan dan susunan kalimat dari teks yang sudah ada">
                        <i class="fas fa-spell-check mr-1"></i> Rapikan Bahasa
                    </button>
                    <button type="button" class="btn btn-ai-assist btn-ai-undo d-none"
                        title="Kembalikan isi sebelum diubah AI">
                        <i class="fas fa-undo mr-1"></i> Kembalikan
                    </button>
                </div>
            `;

            textarea.parentNode.insertBefore(bar, textarea);

            const existingSmall = Array.from(textarea.parentNode.children).find(function(el) {
                return el.tagName === 'SMALL' && el.classList.contains('text-muted');
            });

            if (!textarea.parentNode.querySelector('.ai-helper-smalltext')) {
                const hasRencanaContext = Boolean(getRencanaUuid(form));
                const aiActionGuide = hasRencanaContext
                    ? 'klik <strong>Buat Draf AI</strong> langsung berdasarkan rencana kegiatan, atau tulis poin realisasi lalu klik <strong>Buat Draf AI</strong> / <strong>Rapikan Bahasa</strong>'
                    : 'lengkapi data kegiatan atau tulis poin singkat terlebih dahulu, lalu klik <strong>Buat Draf AI</strong> atau <strong>Rapikan Bahasa</strong>';
                const aiNote = document.createElement(existingSmall ? 'span' : 'small');
                aiNote.className = existingSmall
                    ? 'ai-helper-smalltext d-block mt-1'
                    : 'ai-helper-smalltext text-muted d-block mt-1';
                aiNote.innerHTML = `<i class="fas fa-magic mr-1 text-navy"></i>Untuk bantuan AI, ${aiActionGuide}. Periksa dan sesuaikan terlebih dahulu hasil draf AI sebelum disimpan.`;
                (existingSmall || textarea.parentNode).appendChild(aiNote);
            }

            let previousHtml = null;
            const generateBtn = bar.querySelector('.btn-ai-generate');
            const refineBtn = bar.querySelector('.btn-ai-refine');
            const undoBtn = bar.querySelector('.btn-ai-undo');

            function setLoading(activeBtn, isLoading) {
                [generateBtn, refineBtn, undoBtn].forEach(b => {
                    b.disabled = isLoading;
                });
                if (isLoading && activeBtn) {
                    activeBtn.dataset.originalHtml = activeBtn.innerHTML;
                    activeBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Memproses...';
                } else if (!isLoading && activeBtn && activeBtn.dataset.originalHtml) {
                    activeBtn.innerHTML = activeBtn.dataset.originalHtml;
                }
            }

            async function handleAiRequest(mode, btn) {
                const currentHtml = getEditorHtml(textarea);
                const payload = collectFormContext(form, fieldName);

                setLoading(btn, true);
                try {
                    const response = await fetch(endpointUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({
                            field: fieldName,
                            mode: mode,
                            content: currentHtml,
                            rencana_kegiatan_id: payload.rencana_kegiatan_id,
                            context: payload.context
                        })
                    });

                    const data = await response.json().catch(() => ({}));
                    if (!response.ok) {
                        throw new Error(data.message || 'Gagal memproses permintaan AI.');
                    }

                    previousHtml = currentHtml;
                    setEditorHtml(textarea, data.html);
                    undoBtn.classList.remove('d-none');
                    showAiToast('success', mode === 'refine' ? 'Teks berhasil dirapikan dengan AI.' : 'Draf narasi berhasil disusun oleh AI.');
                } catch (err) {
                    showAiError(err.message || 'Terjadi kesalahan saat menghubungi layanan AI.');
                } finally {
                    setLoading(btn, false);
                }
            }

            generateBtn.addEventListener('click', function() {
                handleAiRequest('generate', generateBtn);
            });

            refineBtn.addEventListener('click', function() {
                handleAiRequest('refine', refineBtn);
            });

            undoBtn.addEventListener('click', function() {
                if (previousHtml !== null) {
                    setEditorHtml(textarea, previousHtml);
                    previousHtml = null;
                    undoBtn.classList.add('d-none');
                    showAiToast('info', 'Teks dikembalikan ke versi sebelumnya.');
                }
            });
        });

        // Sejajarkan tinggi kotak editor Profil Peserta dengan kotak sebelah yang memiliki bar AI
        document.querySelectorAll('form textarea[name="profil_peserta"]').forEach(function(profilTextarea) {
            const row = profilTextarea.closest('.row');
            const siblingBar = row ? row.querySelector('.ai-helper-bar') : null;
            if (!row || !siblingBar) return;

            const syncHeight = function() {
                if (siblingBar.offsetHeight === 0) return;
                const marginBottom = parseFloat(window.getComputedStyle(siblingBar).marginBottom) || 0;
                const extraHeight = Math.round(siblingBar.offsetHeight + marginBottom);
                row.style.setProperty('--profil-peserta-min-height', `${120 + extraHeight}px`);
            };

            syncHeight();
            if (typeof ResizeObserver !== 'undefined') {
                new ResizeObserver(syncHeight).observe(siblingBar);
            } else {
                window.addEventListener('resize', syncHeight);
            }
        });
    });
</script>
