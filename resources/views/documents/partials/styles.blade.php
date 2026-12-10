@push('styles')
<style>
    /* Bootstrap 5 lacks min-w-0 utility used in flex children */
    .min-w-0 { min-width: 0 !important; }

    /* Shared Soft Tints & KPI Pills matching SDAOne Dashboard */
    .bg-soft-blue { background-color: #eff6ff; color: #2563eb; }
    .bg-soft-green { background-color: #ecfdf5; color: #059669; }
    .bg-soft-purple { background-color: #f5f3ff; color: #7c3aed; }
    .bg-soft-amber { background-color: #fffbeb; color: #d97706; }
    .bg-soft-rose { background-color: #fff1f2; color: #e11d48; }
    .bg-soft-slate { background-color: #f1f5f9; color: #475569; }

    .doc-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 13px 14px;
        height: 100%;
        display: flex;
        align-items: center;
        gap: 11px;
        text-decoration: none;
        color: inherit;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
        transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
    }
    a.doc-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(15, 23, 42, 0.06);
        border-color: #cbd5e1;
        color: inherit;
    }
    .doc-kpi-card.kpi-active {
        border-color: var(--nu-royal);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }
    .doc-kpi-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.96rem;
        flex-shrink: 0;
    }
    .doc-kpi-label {
        font-size: 0.67rem;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        margin-bottom: 2px;
    }
    .doc-kpi-val {
        font-size: 1.3rem;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.1;
    }
    .doc-kpi-sub {
        font-size: 0.72rem;
        color: #64748b;
        margin-top: 2px;
    }

    .archive-panel {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
        overflow: hidden;
    }

    /* Filter Toolbar Controls */
    .archive-filter-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
    }
    .archive-search-wrap {
        flex: 1 1 215px;
        min-width: 195px;
    }
    .archive-select-program {
        flex: 0 1 185px;
        min-width: 145px;
    }
    .archive-select-year {
        flex: 0 0 112px;
    }
    .archive-select-status {
        flex: 0 0 142px;
    }
    .archive-filter-actions {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-shrink: 0;
    }
    .archive-filter-bar .form-select,
    .archive-filter-bar .form-control,
    .archive-filter-bar .input-group-text {
        height: 38px;
        font-size: 0.84rem;
    }
    .archive-filter-bar .form-select {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        -webkit-appearance: none !important;
        appearance: none !important;
    }

    /* Student Initials Avatar */
    .student-avatar {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 0.75rem;
        flex-shrink: 0;
        letter-spacing: 0.3px;
    }
    .student-avatar-lg {
        width: 50px;
        height: 50px;
        border-radius: 13px;
        font-size: 1rem;
    }
    .student-id-pill {
        display: inline-block;
        background-color: #f1f5f9;
        color: #334155;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 2px 8px;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.76rem;
        font-weight: 600;
        line-height: 1.4;
    }

    /* Interactive Document Status Pills */
    .doc-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 0.73rem;
        font-weight: 600;
        border: 1px solid transparent;
        cursor: pointer;
        transition: all 0.15s ease;
        white-space: nowrap;
        line-height: 1.25;
    }
    .doc-pill-ok {
        background-color: #ecfdf5;
        color: #047857;
        border-color: #a7f3d0;
    }
    .doc-pill-ok:hover {
        background-color: #d1fae5;
        border-color: #6ee7b7;
        color: #065f46;
        transform: translateY(-1px);
    }
    .doc-pill-missing {
        background-color: #fff1f2;
        color: #be123c;
        border-color: #fecdd3;
    }
    .doc-pill-missing:hover {
        background-color: #ffe4e6;
        border-color: #fda4af;
        color: #9f1239;
        transform: translateY(-1px);
    }

    /* Filter Chips */
    .filter-chip-group {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
    }
    .filter-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 11px;
        border-radius: 999px;
        font-size: 0.75rem;
        font-weight: 600;
        text-decoration: none;
        color: #475569;
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        transition: all 0.15s ease;
    }
    .filter-chip:hover {
        background-color: #f1f5f9;
        color: var(--nu-blue);
        border-color: #cbd5e1;
    }
    .filter-chip.active {
        background-color: #eff6ff;
        color: var(--nu-royal);
        border-color: #bfdbfe;
    }
    .filter-chip-count {
        background: rgba(15, 23, 42, 0.07);
        border-radius: 999px;
        padding: 1px 6px;
        font-size: 0.69rem;
    }
    .filter-chip.active .filter-chip-count {
        background: rgba(37, 99, 235, 0.14);
        color: var(--nu-royal);
    }

    /* Table Refinement */
    .archive-table thead th {
        background-color: #f8fafc;
        color: #64748b;
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        border-bottom: 1px solid #e2e8f0;
        padding: 11px 10px;
        white-space: nowrap;
    }
    .archive-table tbody td {
        padding: 11px 10px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        font-size: 0.84rem;
    }
    .archive-table tbody tr:last-child td {
        border-bottom: none;
    }
    .archive-table tbody tr:hover {
        background-color: #f8fafc;
    }

    /* Upload Dropzone */
    .doc-dropzone {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 20px 14px;
        border: 1.5px dashed #cbd5e1;
        border-radius: 12px;
        background-color: #f8fafc;
        cursor: pointer;
        transition: all 0.16s ease;
        width: 100%;
    }
    .doc-dropzone:hover,
    .doc-dropzone.is-dragover,
    .doc-dropzone.has-file {
        border-color: var(--nu-royal);
        background-color: #eff6ff;
    }
    .doc-dropzone-icon {
        width: 42px;
        height: 42px;
        border-radius: 11px;
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        color: var(--nu-royal);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        margin-bottom: 8px;
    }

    /* Vault Preview Stage on Show Page */
    .doc-preview-stage {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
        height: 148px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        position: relative;
        overflow: hidden;
        cursor: pointer;
        transition: border-color 0.15s ease;
    }
    .doc-preview-stage:hover {
        border-color: var(--nu-royal);
    }
    .doc-preview-stage img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .doc-stage-overlay {
        position: absolute;
        inset: 0;
        background: rgba(15, 23, 42, 0.5);
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        font-size: 0.78rem;
        font-weight: 600;
        opacity: 0;
        transition: opacity 0.16s ease;
    }
    .doc-preview-stage:hover .doc-stage-overlay {
        opacity: 1;
    }

    /* Modal Layering & Solid Surface Guarantee */
    .modal-backdrop {
        z-index: 1050 !important;
    }
    .modal.doc-modal-clean {
        z-index: 1060 !important;
    }
    .modal.doc-modal-clean .modal-dialog {
        transform: none !important;
        transition: none !important;
    }
    .modal.doc-modal-clean .modal-content {
        background-color: #ffffff !important;
        opacity: 1 !important;
    }

    /* High-DPI PDF.js Canvas Viewer inside Preview Modal */
    .pdf-canvas-stage {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 14px;
        padding: 16px;
        background-color: #e2e8f0;
        border-radius: 10px;
        overflow: auto;
        flex: 1 1 auto;
    }
    .pdf-page-sheet {
        background: #ffffff;
        border-radius: 6px;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.14);
        max-width: 100%;
        height: auto;
        display: block;
    }
</style>
@endpush
