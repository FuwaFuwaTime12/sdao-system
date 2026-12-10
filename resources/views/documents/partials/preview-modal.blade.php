@push('modals')
{{-- Shared Scanned Document In-Browser Preview Modal --}}
<div class="modal doc-modal-clean" id="docPreviewModal" tabindex="-1" aria-labelledby="docPreviewTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" style="max-width: 920px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header bg-white border-bottom py-3 px-4">
                <div class="d-flex align-items-center gap-3 flex-grow-1 min-w-0">
                    <div class="doc-kpi-icon bg-soft-blue" style="width: 38px; height: 38px;">
                        <i class="fas fa-file-lines"></i>
                    </div>
                    <div class="min-w-0 flex-grow-1">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <h5 class="modal-title fw-bold mb-0 text-dark" id="docPreviewTitle">Document Preview</h5>
                            <span class="badge rounded-pill bg-soft-green border border-success-subtle flex-shrink-0" style="font-size: 0.72rem;">
                                <i class="fas fa-check-circle me-1"></i>Archived
                            </span>
                            <span id="docPreviewPageBadge" class="badge bg-light text-secondary border d-none" style="font-size: 0.7rem;"></span>
                        </div>
                        <div class="small text-muted text-truncate" id="docPreviewSubtitle">Student Compliance Record</div>
                    </div>
                </div>
                <button type="button" class="btn-close flex-shrink-0" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-3 bg-light" style="height: min(62vh, 520px); display: flex; flex-direction: column;">
                <div id="docPreviewLoading" class="d-flex flex-column align-items-center justify-content-center flex-grow-1 text-muted">
                    <div class="spinner-border text-primary mb-2" role="status"></div>
                    <div class="small fw-medium">Rendering document preview...</div>
                </div>

                {{-- Canvas-based PDF renderer (eliminates native PDF plugin compositor glitches) --}}
                <div id="docPreviewCanvasWrap" class="pdf-canvas-stage d-none"></div>

                {{-- Automatic iframe fallback when offline / PDF.js unavailable --}}
                <div id="docPreviewFrameWrap" class="d-none flex-grow-1 bg-white border rounded-3 overflow-hidden"></div>

                {{-- Responsive Image Viewer --}}
                <div id="docPreviewImageWrap" class="d-none flex-grow-1 text-center bg-white border rounded-3 p-3 overflow-auto">
                    <img id="docPreviewImage" src="" alt="Scanned Document Preview" class="img-fluid rounded shadow-sm" style="max-height: 100%; object-fit: contain;">
                </div>
            </div>

            <div class="modal-footer bg-white border-top py-2 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="small text-muted" id="docPreviewMeta">
                    <i class="far fa-file me-1"></i> <span id="docPreviewFilename">—</span>
                    <span class="mx-2">&bull;</span>
                    <i class="far fa-calendar-check me-1"></i> Recorded <span id="docPreviewDate">—</span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a id="docPreviewNewTab" href="#" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-arrow-up-right-from-square me-1"></i> Open in Tab
                    </a>
                    <a id="docPreviewDownload" href="#" class="btn btn-sm btn-primary">
                        <i class="fas fa-download me-1"></i> Download Copy
                    </a>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endpush

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script>
    (function () {
        if (window.pdfjsLib) {
            window.pdfjsLib.GlobalWorkerOptions.workerSrc =
                'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
        }

        const previewModalEl = document.getElementById('docPreviewModal');
        if (!previewModalEl) return;

        const previewModal = bootstrap.Modal.getOrCreateInstance(previewModalEl);
        const titleEl = document.getElementById('docPreviewTitle');
        const subtitleEl = document.getElementById('docPreviewSubtitle');
        const pageBadgeEl = document.getElementById('docPreviewPageBadge');
        const filenameEl = document.getElementById('docPreviewFilename');
        const dateEl = document.getElementById('docPreviewDate');
        const loadingEl = document.getElementById('docPreviewLoading');
        const canvasWrapEl = document.getElementById('docPreviewCanvasWrap');
        const frameWrapEl = document.getElementById('docPreviewFrameWrap');
        const imgWrapEl = document.getElementById('docPreviewImageWrap');
        const imgEl = document.getElementById('docPreviewImage');
        const newTabEl = document.getElementById('docPreviewNewTab');
        const downloadEl = document.getElementById('docPreviewDownload');

        let activePdfTask = null;

        function clearPreviewMedia() {
            if (activePdfTask) {
                try { activePdfTask.destroy(); } catch (e) {}
                activePdfTask = null;
            }
            canvasWrapEl.innerHTML = '';
            frameWrapEl.innerHTML = '';
            imgEl.removeAttribute('src');
            canvasWrapEl.classList.add('d-none');
            frameWrapEl.classList.add('d-none');
            imgWrapEl.classList.add('d-none');
            pageBadgeEl.classList.add('d-none');
            pageBadgeEl.textContent = '';
            loadingEl.classList.remove('d-none');
        }

        function mountIframeFallback(previewUrl, docLabel) {
            const iframe = document.createElement('iframe');
            iframe.title = docLabel + ' PDF Preview';
            iframe.style.width = '100%';
            iframe.style.height = '100%';
            iframe.style.border = '0';
            iframe.style.display = 'block';
            iframe.onload = function () {
                loadingEl.classList.add('d-none');
                frameWrapEl.classList.remove('d-none');
            };
            iframe.src = previewUrl;
            frameWrapEl.appendChild(iframe);
        }

        async function renderPdfViaCanvas(previewUrl, docLabel) {
            if (!window.pdfjsLib) {
                mountIframeFallback(previewUrl, docLabel);
                return;
            }

            try {
                const task = window.pdfjsLib.getDocument({
                    url: previewUrl,
                    withCredentials: true,
                });
                activePdfTask = task;
                const pdf = await task.promise;
                if (activePdfTask !== task) return; // Modal closed/reopened mid-load

                pageBadgeEl.textContent = pdf.numPages + (pdf.numPages === 1 ? ' page' : ' pages');
                pageBadgeEl.classList.remove('d-none');

                const bodyWidth = previewModalEl.querySelector('.modal-body')?.clientWidth || 780;
                const targetWidth = Math.max(480, Math.min(760, bodyWidth - 68));
                const dpr = Math.min(window.devicePixelRatio || 1, 2);

                for (let pageNum = 1; pageNum <= pdf.numPages; pageNum++) {
                    const page = await pdf.getPage(pageNum);
                    if (activePdfTask !== task) return;

                    const baseViewport = page.getViewport({ scale: 1 });
                    const scale = targetWidth / baseViewport.width;
                    const viewport = page.getViewport({ scale: scale });

                    const canvas = document.createElement('canvas');
                    canvas.className = 'pdf-page-sheet';
                    canvas.width = Math.floor(viewport.width * dpr);
                    canvas.height = Math.floor(viewport.height * dpr);
                    canvas.style.width = Math.floor(viewport.width) + 'px';
                    canvas.style.height = Math.floor(viewport.height) + 'px';

                    const ctx = canvas.getContext('2d');
                    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

                    await page.render({ canvasContext: ctx, viewport: viewport }).promise;
                    canvasWrapEl.appendChild(canvas);
                }

                loadingEl.classList.add('d-none');
                canvasWrapEl.classList.remove('d-none');
            } catch (err) {
                // Fall back to iframe if worker or PDF.js fails in offline mode
                canvasWrapEl.innerHTML = '';
                mountIframeFallback(previewUrl, docLabel);
            }
        }

        function openDocumentPreview(trigger) {
            const previewUrl = trigger.getAttribute('data-preview-url');
            const downloadUrl = trigger.getAttribute('data-download-url');
            const docLabel = trigger.getAttribute('data-doc-label') || 'Document Preview';
            const studentName = trigger.getAttribute('data-student-name') || '';
            const studentNumber = trigger.getAttribute('data-student-number') || '';
            const filename = trigger.getAttribute('data-filename') || 'document';
            const uploadedAt = trigger.getAttribute('data-uploaded-at') || '—';
            const isImage = trigger.getAttribute('data-is-image') === '1';

            titleEl.textContent = docLabel;
            subtitleEl.textContent = studentName + (studentNumber ? ' (' + studentNumber + ')' : '');
            filenameEl.textContent = filename;
            dateEl.textContent = uploadedAt;
            newTabEl.href = previewUrl;
            downloadEl.href = downloadUrl;

            clearPreviewMedia();
            previewModal.show();

            if (isImage) {
                imgEl.onload = function () {
                    loadingEl.classList.add('d-none');
                    imgWrapEl.classList.remove('d-none');
                };
                imgEl.src = previewUrl;
            } else {
                renderPdfViaCanvas(previewUrl, docLabel);
            }
        }

        document.addEventListener('click', function (e) {
            const el = e.target.closest('.js-preview-doc');
            if (!el) return;
            openDocumentPreview(el);
        });

        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter' && e.key !== ' ') return;
            const el = e.target.closest('.js-preview-doc');
            if (!el) return;
            e.preventDefault();
            openDocumentPreview(el);
        });

        previewModalEl.addEventListener('hidden.bs.modal', clearPreviewMedia);

        // Shared Dropzone Enhancement (used in both quick-upload modal and student document vault)
        document.querySelectorAll('.js-dropzone-input').forEach(function (input) {
            const dropzone = input.closest('.doc-dropzone');
            if (!dropzone) return;
            const labelEl = dropzone.querySelector('.js-dropzone-filename');

            function updateSelection(file) {
                if (file && labelEl) {
                    const sizeKb = file.size >= 1048576
                        ? (file.size / 1048576).toFixed(2) + ' MB'
                        : Math.max(1, Math.round(file.size / 1024)) + ' KB';

                    labelEl.textContent = '';
                    const nameSpan = document.createElement('span');
                    nameSpan.className = 'text-primary fw-semibold';
                    nameSpan.textContent = file.name;

                    const sizeSpan = document.createElement('span');
                    sizeSpan.className = 'text-muted';
                    sizeSpan.textContent = ' (' + sizeKb + ')';

                    labelEl.appendChild(nameSpan);
                    labelEl.appendChild(sizeSpan);
                    dropzone.classList.add('has-file');
                }
            }

            input.addEventListener('change', function () {
                if (input.files && input.files[0]) {
                    updateSelection(input.files[0]);
                }
            });

            ['dragenter', 'dragover'].forEach(function (evt) {
                dropzone.addEventListener(evt, function (e) {
                    e.preventDefault();
                    dropzone.classList.add('is-dragover');
                });
            });

            ['dragleave', 'drop'].forEach(function (evt) {
                dropzone.addEventListener(evt, function (e) {
                    e.preventDefault();
                    dropzone.classList.remove('is-dragover');
                });
            });

            dropzone.addEventListener('drop', function (e) {
                if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                    input.files = e.dataTransfer.files;
                    updateSelection(e.dataTransfer.files[0]);
                }
            });
        });
    })();
</script>
@endpush
