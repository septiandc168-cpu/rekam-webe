@props([
    'type', // 'rencana' | 'laporan'
    'model',
])

@if (auth()->check() && auth()->user()->role?->role_name === 'admin')
    @php
        $submissionUuid = $model->uuid ?? $model->id;
    @endphp

    <style>
        .ai-review-card {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
        }

        .ai-review-header {
            background-color: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
        }

        .ai-review-header::after {
            display: none;
            content: none;
        }

        .ai-review-check-item {
            border-left: 3px solid #cbd5e1;
            background-color: #f8fafc;
            border-radius: 4px;
            padding: 8px 12px;
        }

        .ai-review-check-item.status-sesuai {
            border-left-color: #28a745;
        }

        .ai-review-check-item.status-perlu_perhatian {
            border-left-color: #ffc107;
        }

        .ai-review-check-item.status-kurang_jelas {
            border-left-color: #dc3545;
        }

        .ai-revision-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            margin-bottom: 6px;
            padding: 5px 8px;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
        }

        .btn-ai-outline-navy {
            color: #001f3f;
            background-color: #ffffff;
            border: 1px solid #001f3f;
            font-size: 0.78rem;
            font-weight: 600;
        }

        .btn-ai-outline-navy:hover:not(:disabled) {
            color: #ffffff;
            background-color: #001f3f;
        }
    </style>

    <div class="card shadow-sm mb-4 ai-review-card d-print-none"
        id="ai-admin-review-panel"
        data-ai-type="{{ $type }}"
        data-ai-id="{{ $submissionUuid }}"
        data-review-url="{{ route('ai.review-submission') }}"
        data-draft-url="{{ route('ai.draft-revision') }}">
        <div class="card-header ai-review-header py-2 px-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center" style="gap: 8px;">
            <div>
                <h6 class="mb-0 font-weight-bold text-dark">
                    <i class="fas fa-magic text-navy mr-1"></i> Asisten Verifikasi AI
                </h6>
                <small class="text-muted d-block">
                    Ringkasan otomatis &amp; pemeriksaan konsistensi untuk membantu review Admin.
                </small>
            </div>
            <div class="d-flex align-items-center flex-shrink-0 ml-sm-auto" style="gap: 6px;">
                <button type="button" class="btn btn-sm bg-navy text-white font-weight-bold" id="btn-ai-analyze-submission">
                    <i class="fas fa-search mr-1"></i> Analisis AI
                </button>
            </div>
        </div>
        <div class="card-body p-3 d-none" id="ai-review-result"></div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const panel = document.getElementById('ai-admin-review-panel');
            if (!panel) return;

            const submissionType = panel.dataset.aiType;
            const submissionId = panel.dataset.aiId;
            const reviewUrl = panel.dataset.reviewUrl;
            const draftUrl = panel.dataset.draftUrl;
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            const analyzeBtn = document.getElementById('btn-ai-analyze-submission');
            const resultContainer = document.getElementById('ai-review-result');
            let latestRevisionFindings = [];
            let hasAnalyzedOnce = false;

            function escapeHtml(text) {
                const div = document.createElement('div');
                div.textContent = text == null ? '' : String(text);
                return div.innerHTML;
            }

            function showAlert(icon, title, text) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon,
                        title,
                        text,
                        confirmButtonColor: '#001f3f',
                        confirmButtonText: 'Mengerti'
                    });
                } else {
                    alert(text);
                }
            }

            function showToast(icon, title) {
                if (typeof Swal !== 'undefined') {
                    Swal.mixin({
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 2600,
                        timerProgressBar: true
                    }).fire({ icon, title });
                }
            }

            function renderStatusBadge(status) {
                if (status === 'sesuai') {
                    return '<span class="badge badge-success">Sesuai</span>';
                }
                if (status === 'kurang_jelas') {
                    return '<span class="badge badge-danger">Kurang Jelas</span>';
                }
                return '<span class="badge badge-warning text-dark">Perlu Perhatian</span>';
            }

            function renderReviewResult(analysis) {
                latestRevisionFindings = Array.isArray(analysis.saran_poin_revisi)
                    ? analysis.saran_poin_revisi.slice()
                    : [];

                if (!latestRevisionFindings.length && Array.isArray(analysis.pengecekan_silang)) {
                    analysis.pengecekan_silang.forEach(function(item) {
                        if (item.status !== 'sesuai' && item.catatan) {
                            latestRevisionFindings.push(`${item.aspek}: ${item.catatan}`);
                        }
                    });
                }

                const summaryItems = (analysis.ringkasan || []).map(function(point) {
                    return `<li class="mb-1">${escapeHtml(point)}</li>`;
                }).join('');

                const checksHtml = (analysis.pengecekan_silang || []).map(function(check) {
                    const safeStatus = ['sesuai', 'perlu_perhatian', 'kurang_jelas'].includes(check.status)
                        ? check.status
                        : 'perlu_perhatian';
                    return `
                        <div class="ai-review-check-item status-${safeStatus} mb-2">
                            <div class="d-flex justify-content-between align-items-center mb-1" style="gap: 8px;">
                                <strong class="text-dark" style="font-size: 0.86rem;">${escapeHtml(check.aspek)}</strong>
                                ${renderStatusBadge(safeStatus)}
                            </div>
                            <div class="text-muted" style="font-size: 0.84rem; line-height: 1.45;">${escapeHtml(check.catatan)}</div>
                        </div>
                    `;
                }).join('');

                const revisionPointsHtml = (analysis.saran_poin_revisi || []).length
                    ? `<div class="mt-3">
                            <div class="font-weight-bold text-dark mb-1" style="font-size: 0.86rem;">
                                <i class="fas fa-exclamation-circle text-warning mr-1"></i> Poin yang Disarankan untuk Diperjelas / Direvisi:
                            </div>
                            <ul class="mb-2 pl-3 text-dark" style="font-size: 0.84rem;">
                                ${analysis.saran_poin_revisi.map(p => `<li class="mb-1">${escapeHtml(p)}</li>`).join('')}
                            </ul>
                       </div>`
                    : '';

                const canOpenRevisiModal = Boolean(document.getElementById('modal-revisi'));
                const openRevisiBtnHtml = (canOpenRevisiModal && latestRevisionFindings.length)
                    ? `<button type="button" class="btn btn-sm btn-warning text-dark font-weight-bold mt-2" id="btn-ai-open-revisi-draft">
                            <i class="fas fa-edit mr-1"></i> Gunakan Temuan sebagai Draf Revisi
                       </button>`
                    : '';

                resultContainer.innerHTML = `
                    <div class="row">
                        <div class="col-lg-5 mb-3 mb-lg-0">
                            <h6 class="font-weight-bold text-dark mb-2" style="font-size: 0.88rem;">
                                <i class="fas fa-list-ul text-navy mr-1"></i> Ringkasan Pengajuan
                            </h6>
                            <ul class="pl-3 mb-0 text-dark" style="font-size: 0.85rem; line-height: 1.5;">
                                ${summaryItems || '<li>Tidak ada ringkasan.</li>'}
                            </ul>
                        </div>
                        <div class="col-lg-7">
                            <h6 class="font-weight-bold text-dark mb-2" style="font-size: 0.88rem;">
                                <i class="fas fa-check-double text-navy mr-1"></i> Pemeriksaan Konsistensi &amp; Kelengkapan
                            </h6>
                            ${checksHtml || '<div class="text-muted small">Tidak ada catatan pengecekan silang.</div>'}
                        </div>
                    </div>
                    ${revisionPointsHtml}
                    ${analysis.kesimpulan ? `<div class="alert alert-light border mt-3 mb-1 py-2 px-3" style="font-size: 0.85rem;"><strong>Kesimpulan Awal AI:</strong> ${escapeHtml(analysis.kesimpulan)}</div>` : ''}
                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mt-2" style="gap: 8px;">
                        <small class="text-muted"><i class="fas fa-info-circle mr-1"></i>Hasil AI hanya sebagai alat bantu; keputusan verifikasi akhir tetap ditentukan oleh Admin.</small>
                        ${openRevisiBtnHtml}
                    </div>
                `;
                resultContainer.classList.remove('d-none');

                const openRevisiBtn = document.getElementById('btn-ai-open-revisi-draft');
                if (openRevisiBtn) {
                    openRevisiBtn.addEventListener('click', function() {
                        const modalEl = document.getElementById('modal-revisi');
                        if (!modalEl) return;
                        if (typeof $ !== 'undefined' && typeof $.fn.modal === 'function') {
                            $('#modal-revisi').modal('show');
                        }
                        const modalDraftBtn = modalEl.querySelector('.btn-ai-draft-revision');
                        if (modalDraftBtn) {
                            modalDraftBtn.click();
                        }
                    });
                }
            }

            if (analyzeBtn) {
                analyzeBtn.addEventListener('click', async function() {
                    const originalHtml = analyzeBtn.innerHTML;
                    analyzeBtn.disabled = true;
                    analyzeBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Menganalisis...';

                    try {
                        const response = await fetch(reviewUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            },
                            body: JSON.stringify({
                                type: submissionType,
                                id: submissionId,
                                force: hasAnalyzedOnce
                            })
                        });

                        const data = await response.json().catch(() => ({}));
                        if (!response.ok) {
                            throw new Error(data.message || 'Gagal menganalisis pengajuan dengan AI.');
                        }

                        hasAnalyzedOnce = true;
                        renderReviewResult(data.analysis || {});
                        analyzeBtn.innerHTML = '<i class="fas fa-sync-alt mr-1"></i> Analisis Ulang';
                        showToast('success', data.cached ? 'Analisis AI dimuat dari cache.' : 'Analisis AI selesai dibuat.');
                    } catch (err) {
                        analyzeBtn.innerHTML = originalHtml;
                        showAlert('warning', 'Asisten Verifikasi AI', err.message || 'Terjadi kesalahan saat menghubungi layanan AI.');
                    } finally {
                        analyzeBtn.disabled = false;
                    }
                });
            }

            // Tambahkan Asisten Draf Catatan Revisi otomatis ke dalam #modal-revisi
            const modalRevisi = document.getElementById('modal-revisi');
            const revisionTextarea = modalRevisi ? modalRevisi.querySelector('textarea') : null;
            if (modalRevisi && revisionTextarea && !modalRevisi.querySelector('.ai-revision-bar')) {
                const bar = document.createElement('div');
                bar.className = 'ai-revision-bar';
                bar.innerHTML = `
                    <span class="small font-weight-bold text-secondary">
                        <i class="fas fa-magic text-navy mr-1"></i> Asisten Catatan Revisi AI
                    </span>
                    <div class="d-flex align-items-center flex-wrap" style="gap: 5px;">
                        <button type="button" class="btn btn-sm btn-ai-outline-navy btn-ai-draft-revision"
                            title="Susun atau rapikan catatan revisi formal berdasarkan data pengajuan & poin yang sudah Anda tulis">
                            <i class="fas fa-magic mr-1"></i> Buat Draf Catatan AI
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary d-none btn-ai-undo-revision"
                            style="font-size: 0.78rem;">
                            <i class="fas fa-undo mr-1"></i> Kembalikan
                        </button>
                    </div>
                `;
                revisionTextarea.parentNode.insertBefore(bar, revisionTextarea);

                const hint = document.createElement('small');
                hint.className = 'text-muted d-block mt-1';
                hint.innerHTML = '<i class="fas fa-info-circle mr-1"></i>Tulis poin perbaikan singkat atau langsung klik <strong>Buat Draf Catatan AI</strong>. Periksa dan sesuaikan terlebih dahulu sebelum mengirim permintaan revisi.';
                revisionTextarea.parentNode.appendChild(hint);

                const draftBtn = bar.querySelector('.btn-ai-draft-revision');
                const undoBtn = bar.querySelector('.btn-ai-undo-revision');
                let previousNote = null;

                draftBtn.addEventListener('click', async function() {
                    const originalHtml = draftBtn.innerHTML;
                    const currentNotes = revisionTextarea.value || '';
                    draftBtn.disabled = true;
                    undoBtn.disabled = true;
                    draftBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Menyusun...';

                    try {
                        const response = await fetch(draftUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            },
                            body: JSON.stringify({
                                type: submissionType,
                                id: submissionId,
                                notes: currentNotes,
                                findings: latestRevisionFindings
                            })
                        });

                        const data = await response.json().catch(() => ({}));
                        if (!response.ok) {
                            throw new Error(data.message || 'Gagal menyusun draf catatan revisi.');
                        }

                        previousNote = currentNotes;
                        revisionTextarea.value = data.draft || '';
                        revisionTextarea.dispatchEvent(new Event('input', { bubbles: true }));
                        undoBtn.classList.remove('d-none');
                        showToast('success', 'Draf catatan revisi berhasil disusun.');
                    } catch (err) {
                        showAlert('warning', 'Asisten Catatan Revisi AI', err.message || 'Terjadi kesalahan saat menghubungi layanan AI.');
                    } finally {
                        draftBtn.disabled = false;
                        undoBtn.disabled = false;
                        draftBtn.innerHTML = originalHtml;
                    }
                });

                undoBtn.addEventListener('click', function() {
                    if (previousNote !== null) {
                        revisionTextarea.value = previousNote;
                        revisionTextarea.dispatchEvent(new Event('input', { bubbles: true }));
                        previousNote = null;
                        undoBtn.classList.add('d-none');
                        showToast('info', 'Catatan dikembalikan ke teks sebelumnya.');
                    }
                });
            }
        });
    </script>
@endif
