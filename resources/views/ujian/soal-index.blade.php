@extends('layouts.app')

@section('title', 'Soal Ujian')

@section('header-actions')
<div class="soal-desktop-header-actions" style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
    <a href="{{ route('ujian.download-template') }}" class="btn btn-secondary" style="display:inline-flex; align-items:center; gap:6px; padding:7px 14px; font-size:13px; border-radius:8px;">
        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
            <polyline points="7 10 12 15 17 10"></polyline>
            <line x1="12" y1="15" x2="12" y2="3"></line>
        </svg>
        <span>Unduh Template Word (.docx)</span>
    </a>

    @if(!auth()->check() || auth()->user()->canDo('ujian', 'create'))
    <a href="{{ route('ujian.create') }}" class="btn btn-primary" style="display:inline-flex; align-items:center; gap:6px; padding:7px 16px; font-size:13px; border-radius:8px; font-weight:600;">
        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2">
            <line x1="12" y1="5" x2="12" y2="19"></line>
            <line x1="5" y1="12" x2="19" y2="12"></line>
        </svg>
        <span>Buat Ujian Baru</span>
    </a>
    @endif
</div>
@endsection

@section('content')
<style>
    .ujian-tabs-bar {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: var(--bg-surface, #ffffff);
        border: 1px solid var(--border-light, #e2e8f0);
        border-radius: 9999px;
        padding: 5px;
        width: fit-content;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
    }
    .ujian-tab-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 8px 18px;
        border-radius: 9999px;
        font-size: 13px;
        font-weight: 600;
        color: var(--text-secondary, #64748b);
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .ujian-tab-link:hover {
        color: var(--text-primary, #0f172a);
        background: var(--bg-page, #f1f5f9);
    }
    .ujian-tab-link.active {
        background: #1D4ED8;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(29, 78, 216, 0.28);
    }

    /* Elemen Khusus Mobile Flutter (tersembunyi di Desktop) */
    .fl-soal-mobile-only,
    .fl-soal-bottom-bar,
    .fl-soal-sheet-backdrop,
    .fl-soal-bottom-sheet,
    .fl-modal-handle {
        display: none;
    }

    /* ================================================================
       MODE MOBILE FLUTTER (<= 768px) — MATERIAL 3 APP FEEL
       ================================================================ */
    @media (max-width: 768px) {
        body .soal-desktop-header-actions,
        body .soal-page-shell .soal-desktop-only,
        body .soal-page-shell .filter-card.soal-desktop-only,
        body .soal-page-shell .table-card.soal-desktop-only,
        body .soal-page-shell .table-card.fi-ta-enhanced.soal-desktop-only,
        body .soal-page-shell .fi-ta-ctn.soal-desktop-only {
            display: none !important;
        }

        .soal-page-shell {
            gap: 12px !important;
            padding-bottom: 92px; /* ruang sticky bottom bar Flutter */
        }

        /* Flutter Full-Width Segmented Tab Bar */
        .ujian-tabs-bar {
            display: grid;
            grid-template-columns: 1fr 1fr;
            width: 100%;
            background: #e2e8f0;
            border: none;
            border-radius: 16px;
            padding: 4px;
            gap: 4px;
        }
        .ujian-tab-link {
            padding: 11px 10px;
            border-radius: 12px;
            font-size: 13.5px;
            font-weight: 700;
        }
        .ujian-tab-link.active {
            background: #ffffff;
            color: #0052FF;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.10);
        }

        body .soal-page-shell #soalMobileFlutterView,
        .fl-soal-mobile-only {
            display: flex !important;
            flex-direction: column;
            gap: 12px;
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }

        /* Search Pill + Filter Chip ala Flutter AppBar */
        .fl-soal-search-row {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .fl-soal-search-box {
            flex: 1;
            min-width: 0;
            position: relative;
            display: flex;
            align-items: center;
        }
        .fl-soal-search-box svg {
            position: absolute;
            left: 13px;
            color: #94a3b8;
            pointer-events: none;
        }
        .fl-soal-search-input {
            width: 100%;
            height: 44px;
            padding: 0 14px 0 38px;
            border-radius: 14px;
            border: 1.5px solid #e2e8f0;
            background: #ffffff;
            font-size: 13.5px;
            color: #0f172a;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
            outline: none;
        }
        .fl-soal-search-input:focus {
            border-color: #0052FF;
            box-shadow: 0 0 0 3px rgba(0, 82, 255, 0.12);
        }
        .fl-soal-filter-btn {
            height: 44px;
            padding: 0 14px;
            border-radius: 14px;
            border: 1.5px solid #e2e8f0;
            background: #ffffff;
            color: #334155;
            font-size: 13px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            flex-shrink: 0;
            position: relative;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
        }
        .fl-soal-filter-btn.has-filter {
            border-color: #0052FF;
            background: #eff6ff;
            color: #0052FF;
        }
        .fl-filter-count-dot {
            min-width: 19px;
            height: 19px;
            padding: 0 5px;
            border-radius: 999px;
            background: #0052FF;
            color: #ffffff;
            font-size: 11px;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        /* Ringkasan & Filter Chips Aktif */
        .fl-soal-meta-strip {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
            padding: 0 2px;
        }
        .fl-active-chips {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px;
        }
        .fl-chip-tag {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 700;
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
        }
        .fl-chip-reset {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 700;
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
            text-decoration: none;
        }

        /* Flutter Material 3 Card Daftar Ujian */
        .fl-exam-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            padding: 14px;
            box-shadow: 0 3px 10px rgba(15, 23, 42, 0.04);
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .fl-exam-card-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            flex-wrap: wrap;
        }
        .fl-exam-subject-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 999px;
            background: #eff6ff;
            color: #0052FF;
            font-size: 12px;
            font-weight: 800;
            max-width: 100%;
        }
        .fl-exam-code {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 11px;
            font-weight: 700;
            color: #475569;
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            padding: 3px 8px;
            border-radius: 8px;
            flex-shrink: 0;
        }
        .fl-exam-title {
            font-size: 15px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.3;
            word-break: break-word;
        }
        .fl-exam-meta-line {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px 12px;
            font-size: 12px;
            color: #64748b;
        }
        .fl-exam-meta-item {
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .fl-exam-status-row {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px;
        }
        .fl-status-chip {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 10px;
            border-radius: 10px;
            font-size: 11.5px;
            font-weight: 700;
            text-decoration: none;
        }
        .fl-status-chip.is-ok {
            background: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
        }
        .fl-status-chip.is-warn {
            background: #fffbeb;
            color: #b45309;
            border: 1px solid #fde68a;
        }
        .fl-status-chip.is-empty {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }
        .fl-status-chip.is-info {
            background: #f8fafc;
            color: #334155;
            border: 1px solid #e2e8f0;
        }

        /* Baris Tombol Aksi 1-Tap di Bawah Kartu */
        .fl-exam-actions {
            display: grid;
            grid-template-columns: 1fr 1fr auto;
            gap: 7px;
            padding-top: 10px;
            border-top: 1px solid #f1f5f9;
        }
        .fl-exam-actions.has-kunci {
            grid-template-columns: 1fr 1fr 0.85fr auto;
        }
        .fl-card-btn {
            min-height: 38px;
            padding: 7px 10px;
            border-radius: 11px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            color: #1e293b;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            cursor: pointer;
            transition: transform 0.1s ease, background 0.15s ease;
        }
        .fl-card-btn:active {
            transform: scale(0.97);
        }
        .fl-card-btn.is-primary {
            background: #eff6ff;
            border-color: #bfdbfe;
            color: #0052FF;
        }
        .fl-card-btn.is-upload {
            background: #ecfdf5;
            border-color: #a7f3d0;
            color: #047857;
        }
        .fl-card-btn.is-more {
            width: 38px;
            padding: 0;
        }

        /* Empty State Flutter */
        .fl-empty-card {
            background: #ffffff;
            border: 1.5px dashed #cbd5e1;
            border-radius: 18px;
            padding: 32px 20px;
            text-align: center;
            color: #64748b;
            font-size: 13.5px;
        }

        /* Sticky Mobile Flutter Bottom Action Bar */
        .fl-soal-bottom-bar {
            display: flex;
            align-items: center;
            gap: 10px;
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 950;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-top: 1px solid #e2e8f0;
            padding: 10px 14px calc(10px + env(safe-area-inset-bottom, 0px));
            box-shadow: 0 -6px 20px rgba(15, 23, 42, 0.08);
        }
        .fl-fab-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 12px 14px;
            border-radius: 14px;
            border: 1.5px solid #cbd5e1;
            background: #ffffff;
            color: #1e293b;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            flex-shrink: 0;
        }
        .fl-fab-primary {
            flex: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 13px 16px;
            border-radius: 14px;
            border: none;
            background: #0052FF;
            color: #ffffff;
            font-size: 14px;
            font-weight: 800;
            text-decoration: none;
            box-shadow: 0 6px 16px rgba(0, 82, 255, 0.28);
        }

        /* Flutter ModalBottomSheet (Filter & More Actions) */
        .fl-soal-sheet-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.5);
            z-index: 1080;
            display: none;
        }
        .fl-soal-sheet-backdrop.open {
            display: block;
        }
        .fl-soal-bottom-sheet {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 1090;
            background: #ffffff;
            border-radius: 22px 22px 0 0;
            padding: 10px 16px calc(18px + env(safe-area-inset-bottom, 0px));
            max-height: 82vh;
            overflow-y: auto;
            box-shadow: 0 -10px 30px rgba(15, 23, 42, 0.2);
            display: none;
        }
        .fl-soal-bottom-sheet.open {
            display: block;
            animation: flSheetSlideUp 0.2s ease-out;
        }
        @keyframes flSheetSlideUp {
            from { transform: translateY(100%); }
            to { transform: translateY(0); }
        }
        .fl-sheet-handle,
        .fl-modal-handle {
            display: block;
            width: 40px;
            height: 4px;
            border-radius: 999px;
            background: #cbd5e1;
            margin: 2px auto 12px;
        }
        .fl-sheet-tile {
            display: flex;
            align-items: center;
            gap: 12px;
            width: 100%;
            padding: 12px 14px;
            border-radius: 14px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            color: #0f172a;
            text-decoration: none;
            font-size: 13.5px;
            font-weight: 700;
            margin-bottom: 8px;
            cursor: pointer;
            text-align: left;
        }
        .fl-sheet-tile.is-danger {
            background: #fef2f2;
            border-color: #fecaca;
            color: #dc2626;
        }
        .fl-sheet-tile-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: #f1f5f9;
            color: #334155;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .fl-sheet-tile.is-danger .fl-sheet-tile-icon {
            background: #fee2e2;
            color: #dc2626;
        }

        /* Ubah Modal Upload Word & Modal Timer menjadi Flutter Bottom Sheet di Mobile */
        #uploadModal,
        #timerModal {
            align-items: flex-end !important;
            padding: 0 !important;
        }
        #uploadModal .modal-box,
        #timerModal .modal-box {
            max-width: 100% !important;
            border-radius: 22px 22px 0 0 !important;
            padding-top: 8px;
            max-height: 88vh;
            overflow-y: auto;
            animation: flSheetSlideUp 0.2s ease-out;
        }
    }
</style>
@php
    $canCreateUjian = !auth()->check() || auth()->user()->canDo('ujian', 'create');
    $canEditUjian = !auth()->check() || auth()->user()->canDo('ujian', 'edit');
    $canDeleteUjian = !auth()->check() || auth()->user()->canDo('ujian', 'delete');
    $activeFilterCount = (request()->filled('kelas_id') ? 1 : 0) + (request()->filled('mapel_id') ? 1 : 0);
    $activeKelasLabel = request()->filled('kelas_id')
        ? optional($kelases->firstWhere('id', (int) request('kelas_id')))->nama_kelas
        : null;
    $activeMapelLabel = request()->filled('mapel_id')
        ? optional($mapels->firstWhere('id', (int) request('mapel_id')))->mata_pelajaran
        : null;
@endphp
<div class="soal-page-shell" style="display:flex; flex-direction:column; gap:18px; width:100%; max-width:100%; min-width:0;">

    {{-- Tab Navigasi Soal Ujian & Pengaturan --}}
    <div class="ui-tabs-center">
        <div class="ujian-tabs-bar" role="tablist" aria-label="Navigasi Ujian">
            <a href="{{ route('ujian.soal') }}" class="ujian-tab-link active">
                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <line x1="16" y1="13" x2="8" y2="13"></line>
                    <line x1="16" y1="17" x2="8" y2="17"></line>
                </svg>
                <span>Soal Ujian</span>
            </a>
            <a href="{{ route('ujian.pengaturan') }}" class="ujian-tab-link">
                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="3"></circle>
                    <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                </svg>
                <span>Pengaturan</span>
            </a>
        </div>
    </div>

    {{-- Feedback Alerts --}}
    @if(session('success'))
    <div class="alert-banner alert-success" style="display:flex; align-items:center; gap:10px; padding:12px 18px; border-radius:12px; background:rgba(16, 185, 129, 0.1); border:1px solid rgba(16, 185, 129, 0.25); color:#065F46;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:18px;height:18px;flex-shrink:0; color:#10B981;">
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
            <polyline points="22 4 12 14.01 9 11.01"></polyline>
        </svg>
        <div style="font-weight:600; font-size:13.5px;">{{ session('success') }}</div>
    </div>
    @endif

    @if(session('error'))
    <div class="alert-banner alert-danger" style="display:flex; align-items:center; gap:10px; padding:12px 18px; border-radius:12px; background:#fef2f2; border:1px solid #fecaca; color:#991b1b;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:18px;height:18px;flex-shrink:0;">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
        </svg>
        <div style="font-weight:600; font-size:13.5px;">{{ session('error') }}</div>
    </div>
    @endif

    @if($errors->any())
    <div class="alert-banner alert-danger" style="display:flex; align-items:flex-start; gap:10px; padding:12px 18px; border-radius:12px; background:#fef2f2; border:1px solid #fecaca; color:#991b1b;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:18px;height:18px;flex-shrink:0; margin-top:2px;">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
        </svg>
        <div style="font-weight:600; font-size:13.5px;">
            @foreach($errors->all() as $err)
                <div>{{ $err }}</div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Filter & Search Bar Card (Desktop Only) --}}
    <div class="form-section-card filter-card soal-desktop-only">
        <form action="{{ route('ujian.soal') }}" method="GET" class="filter-form">
            <div class="filter-group-left">
                {{-- Filter Kelas --}}
                <div class="filter-select-wrap">
                    <div class="filter-select-icon-left">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:15px;height:15px;">
                            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        </svg>
                    </div>
                    <select name="kelas_id" id="filter_kelas_id" class="form-select filter-select" onchange="this.form.submit()">
                        <option value="">Semua Kelas</option>
                        @foreach($kelases as $k)
                            <option value="{{ $k->id }}" {{ request('kelas_id') == $k->id ? 'selected' : '' }}>{{ $k->nama_kelas }}</option>
                        @endforeach
                    </select>
                    <div class="filter-select-icon-right">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:15px;height:15px;">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </div>
                </div>

                {{-- Filter Mapel --}}
                <div class="filter-select-wrap">
                    <div class="filter-select-icon-left">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:15px;height:15px;">
                            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                        </svg>
                    </div>
                    <select name="mapel_id" id="filter_mapel_id" class="form-select filter-select" onchange="this.form.submit()">
                        <option value="">Semua Mapel</option>
                        @foreach($mapels as $m)
                            <option value="{{ $m->id }}" {{ request('mapel_id') == $m->id ? 'selected' : '' }}>{{ $m->mata_pelajaran }}</option>
                        @endforeach
                    </select>
                    <div class="filter-select-icon-right">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:15px;height:15px;">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </div>
                </div>

                @if(request('search') || request('kelas_id') || request('mapel_id'))
                    <a href="{{ route('ujian.soal') }}" class="btn btn-sm btn-secondary filter-btn-reset" title="Reset Filter">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:13px;height:13px;">
                            <line x1="18" y1="6" x2="6" y2="18"></line>
                            <line x1="6" y1="6" x2="18" y2="18"></line>
                        </svg>
                        <span>Reset</span>
                    </a>
                @endif
            </div>

            {{-- Pencarian --}}
            <div class="filter-search-wrap">
                <input type="text" name="search" value="{{ request('search') }}"
                       class="form-control filter-search-input" placeholder="Cari nama ujian atau kode ujian...">
                <button type="submit" class="btn btn-secondary filter-search-btn" title="Cari">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px;">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                </button>
            </div>
        </form>
    </div>

    {{-- Tabel Soal Ujian (Desktop Only) --}}
    <div class="table-card soal-desktop-only">
        <div class="table-wrapper">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th style="width:50px; text-align:center;">No</th>
                        <th style="width:130px;">Kode Ujian</th>
                        <th style="min-width:180px;">Nama Ujian</th>
                        <th style="min-width:140px;">Mapel & Kelas</th>
                        <th style="min-width:140px;">Guru Pengampu</th>
                        <th style="width:110px; text-align:center;">Soal & Timer</th>
                        <th style="width:130px; text-align:center;">Naskah Word</th>
                        <th style="width:125px; text-align:center;">Kunci Jawaban</th>
                        <th style="text-align:center; width:150px; white-space:nowrap;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($ujians as $idx => $ujian)
                    <tr>
                        <td style="text-align:center; color:var(--text-muted); font-weight:600;">
                            {{ $ujians->firstItem() ? ($ujians->firstItem() + $idx) : ($idx + 1) }}
                        </td>
                        <td>
                            <span style="display:inline-flex; align-items:center; padding:3px 9px; border-radius:6px; background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; font-family:monospace; font-size:12px; font-weight:700;">
                                {{ $ujian->kode_ujian }}
                            </span>
                        </td>
                        <td class="cell-nama">
                            <div style="font-weight:700; color:var(--text-primary); font-size:13.5px;">{{ $ujian->nama_ujian }}</div>
                            <div style="font-size:12px; color:var(--text-muted); margin-top:2px;">
                                Tanggal: {{ $ujian->tanggal_ujian?->format('d/m/Y') ?? '-' }}
                            </div>
                        </td>
                        <td>
                            <div style="font-weight:600; color:var(--text-primary); font-size:13px;">{{ $ujian->mapel?->mata_pelajaran ?? '-' }}</div>
                            <div style="font-size:12px; color:var(--text-muted); margin-top:2px;">
                                Kelas: <span style="font-weight:600; color:var(--text-secondary);">{{ $ujian->kelas?->nama_kelas ?? '-' }}</span>
                            </div>
                        </td>
                        <td style="font-size:13px; color:var(--text-secondary);">
                            {{ $ujian->guru?->name ?? '-' }}
                        </td>
                        <td style="text-align:center;">
                            <div style="font-weight:700; color:var(--text-primary); font-size:13px;">{{ $ujian->ringkasan_soal }}</div>
                            <div style="font-size:11.5px; color:var(--text-muted);">
                                @if($ujian->hasPg() && $ujian->hasEssay())
                                    PG {{ (float) $ujian->bobot_pg }}% &bull; Essay {{ (float) $ujian->bobot_essay }}%
                                @elseif($ujian->hasEssay())
                                    {{ $ujian->timer_essay_default ?? 180 }} dtk/essay
                                @else
                                    {{ $ujian->timer_default }} dtk/soal
                                @endif
                            </div>
                        </td>
                        <td style="text-align:center;">
                            @if($ujian->soals_count > 0)
                                <a href="{{ route('ujian.butir-soal', $ujian->id) }}" class="status-pill status-sudah_kembali" style="font-size:11px; padding:3px 8px; text-decoration:none;" title="Lihat &amp; Kelola Butir Soal (Rumus &amp; Gambar)">
                                    @if(($ujian->soals_essay_count ?? 0) > 0 && ($ujian->soals_pg_count ?? 0) > 0)
                                        {{ $ujian->soals_pg_count }} PG + {{ $ujian->soals_essay_count }} Essay
                                    @elseif(($ujian->soals_essay_count ?? 0) > 0)
                                        {{ $ujian->soals_essay_count }} Essay
                                    @else
                                        {{ $ujian->soals_count }} Soal
                                    @endif
                                </a>
                                @if($ujian->file_soal)
                                    <div style="margin-top:3px;">
                                        <a href="{{ asset('storage/' . $ujian->file_soal) }}" target="_blank" style="font-size:11px; color:var(--electric-blue); font-weight:600; text-decoration:none;">Unduh Word</a>
                                    </div>
                                @endif
                            @else
                                <a href="{{ route('ujian.butir-soal', $ujian->id) }}" class="status-pill status-melewati_batas" style="font-size:11px; padding:3px 8px; text-decoration:none;" title="Kelola atau Tambah Butir Soal Manual">
                                    Belum Upload
                                </a>
                            @endif
                        </td>
                        <td style="text-align:center;">
                            @if(!$ujian->hasPg() && $ujian->hasEssay())
                                <span class="status-pill status-sudah_kembali" style="font-size:11px; padding:3px 8px;">
                                    Essay ({{ $ujian->jumlah_soal_essay }})
                                </span>
                            @elseif($ujian->kuncis_count >= $ujian->jumlah_soal && $ujian->jumlah_soal > 0)
                                <span class="status-pill status-sudah_kembali" style="font-size:11px; padding:3px 8px;">
                                    Lengkap ({{ $ujian->kuncis_count }})
                                </span>
                            @elseif($ujian->kuncis_count > 0)
                                <span class="status-pill status-pending" style="font-size:11px; padding:3px 8px;">
                                    {{ $ujian->kuncis_count }}/{{ $ujian->jumlah_soal }} Kunci
                                </span>
                            @else
                                <span class="status-pill status-melewati_batas" style="font-size:11px; padding:3px 8px;">
                                    Kosong (0)
                                </span>
                            @endif
                        </td>
                        <td style="text-align:center;">
                            <div class="action-btn-group">
                                {{-- Tombol Kelola & Pratinjau Butir Soal (Rumus & Gambar) --}}
                                <a href="{{ route('ujian.butir-soal', $ujian->id) }}" class="action-btn action-btn-view" title="Kelola &amp; Pratinjau Butir Soal (Rumus &amp; Gambar)" aria-label="Butir Soal {{ $ujian->nama_ujian }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                        <polyline points="14 2 14 8 20 8"></polyline>
                                        <line x1="16" y1="13" x2="8" y2="13"></line>
                                        <line x1="16" y1="17" x2="8" y2="17"></line>
                                    </svg>
                                </a>

                                {{-- Tombol Upload Word --}}
                                <button type="button"
                                        class="action-btn action-btn-success"
                                        data-upload-url="{{ route('ujian.upload-word', $ujian->id) }}"
                                        data-nama="{{ $ujian->nama_ujian }}"
                                        data-timer-pg="{{ $ujian->timer_default ?? 90 }}"
                                        data-timer-essay="{{ $ujian->timer_essay_default ?? 180 }}"
                                        onclick="openUploadModal(this)"
                                        title="Upload Naskah Word"
                                        aria-label="Upload Word {{ $ujian->nama_ujian }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                        <polyline points="17 8 12 3 7 8"></polyline>
                                        <line x1="12" y1="3" x2="12" y2="15"></line>
                                    </svg>
                                </button>

                                {{-- Tombol Kunci Jawaban --}}
                                @if($ujian->hasPg())
                                <a href="{{ route('ujian.kunci', $ujian->id) }}" class="action-btn action-btn-view" title="Kunci Jawaban" aria-label="Kunci Jawaban {{ $ujian->nama_ujian }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="7.5" cy="15.5" r="5.5"></circle>
                                        <path d="M21 2l-9.6 9.6"></path>
                                        <path d="M15.5 7.5l3 3L22 7l-3-3"></path>
                                    </svg>
                                </a>
                                @endif

                                {{-- Tombol Timer --}}
                                <button type="button"
                                        class="action-btn action-btn-edit"
                                        data-timer-url="{{ route('ujian.update-timer', $ujian->id) }}"
                                        data-nama="{{ $ujian->nama_ujian }}"
                                        data-timer-pg="{{ $ujian->timer_default ?? 90 }}"
                                        data-timer-essay="{{ $ujian->timer_essay_default ?? 180 }}"
                                        onclick="openTimerModal(this)"
                                        title="Atur Timer Soal"
                                        aria-label="Atur Timer {{ $ujian->nama_ujian }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="12" cy="12" r="10"></circle>
                                        <polyline points="12 6 12 12 16 14"></polyline>
                                    </svg>
                                </button>

                                {{-- Tombol Ubah Ujian --}}
                                @if(!auth()->check() || auth()->user()->canDo('ujian', 'edit'))
                                <a href="{{ route('ujian.edit', $ujian->id) }}" class="action-btn action-btn-edit" title="Ubah Ujian" aria-label="Ubah Ujian {{ $ujian->nama_ujian }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                    </svg>
                                </a>
                                @endif

                                {{-- Tombol Hapus Ujian --}}
                                @if(!auth()->check() || auth()->user()->canDo('ujian', 'delete'))
                                <form action="{{ route('ujian.destroy', $ujian->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('Apakah Anda yakin ingin menghapus ujian {{ addslashes($ujian->nama_ujian) }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="action-btn action-btn-delete" title="Hapus Ujian" aria-label="Hapus Ujian {{ $ujian->nama_ujian }}">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="3 6 5 6 21 6"></polyline>
                                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                        </svg>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="cell-empty">
                            Belum ada data ujian yang dibuat. Silakan klik tombol <strong>"+ Buat Ujian Baru"</strong> di pojok kanan atas.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($ujians->total() > 0)
        <div style="padding:16px 20px; border-top:1px solid var(--border-light);">
            {{ $ujians->links() }}
        </div>
        @endif
    </div>

    {{-- TAMPILAN MOBILE FLUTTER (<= 768px): Diletakkan setelah .table-card agar tidak di-dock oleh global app.js --}}
    <div class="fl-soal-mobile-only" id="soalMobileFlutterView">
        <form action="{{ route('ujian.soal') }}" method="GET" class="fl-soal-search-row">
            @if(request()->filled('kelas_id'))
                <input type="hidden" name="kelas_id" value="{{ request('kelas_id') }}">
            @endif
            @if(request()->filled('mapel_id'))
                <input type="hidden" name="mapel_id" value="{{ request('mapel_id') }}">
            @endif
            <div class="fl-soal-search-box">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="search" name="search" value="{{ request('search') }}" class="fl-soal-search-input" placeholder="Cari ujian, mapel, atau kode...">
            </div>
            <button type="button" class="fl-soal-filter-btn {{ $activeFilterCount > 0 ? 'has-filter' : '' }}" onclick="openSoalSheet('soalFilterSheet')">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
                    <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                </svg>
                <span>Filter</span>
                @if($activeFilterCount > 0)
                    <span class="fl-filter-count-dot">{{ $activeFilterCount }}</span>
                @endif
            </button>
        </form>

        <div class="fl-soal-meta-strip">
            <span style="font-size:12px; font-weight:700; color:#64748b;">
                {{ $ujians->total() }} Ujian
                @if($ujians->hasPages()) &bull; Hal {{ $ujians->currentPage() }}/{{ $ujians->lastPage() }} @endif
            </span>
            @if($activeKelasLabel || $activeMapelLabel || request()->filled('search'))
                <div class="fl-active-chips">
                    @if($activeKelasLabel)
                        <span class="fl-chip-tag">Kelas {{ $activeKelasLabel }}</span>
                    @endif
                    @if($activeMapelLabel)
                        <span class="fl-chip-tag">{{ $activeMapelLabel }}</span>
                    @endif
                    <a href="{{ route('ujian.soal') }}" class="fl-chip-reset">Reset &times;</a>
                </div>
            @endif
        </div>

        @forelse($ujians as $ujian)
            @php
                $soalStatusText = $ujian->soals_count > 0
                    ? (($ujian->soals_essay_count ?? 0) > 0 && ($ujian->soals_pg_count ?? 0) > 0
                        ? $ujian->soals_pg_count . ' PG + ' . $ujian->soals_essay_count . ' Essay'
                        : (($ujian->soals_essay_count ?? 0) > 0
                            ? $ujian->soals_essay_count . ' Essay'
                            : $ujian->soals_count . ' Soal'))
                    : 'Belum Upload';

                if (!$ujian->hasPg() && $ujian->hasEssay()) {
                    $kunciClass = 'is-ok';
                    $kunciLabel = 'Essay (' . $ujian->jumlah_soal_essay . ')';
                } elseif ($ujian->kuncis_count >= $ujian->jumlah_soal && $ujian->jumlah_soal > 0) {
                    $kunciClass = 'is-ok';
                    $kunciLabel = 'Kunci Lengkap (' . $ujian->kuncis_count . ')';
                } elseif ($ujian->kuncis_count > 0) {
                    $kunciClass = 'is-warn';
                    $kunciLabel = 'Kunci ' . $ujian->kuncis_count . '/' . $ujian->jumlah_soal;
                } else {
                    $kunciClass = 'is-empty';
                    $kunciLabel = 'Kunci Kosong';
                }

                $morePayload = [
                    'nama'        => $ujian->nama_ujian,
                    'sub'         => ($ujian->mapel?->mata_pelajaran ?? '-') . ' • Kelas ' . ($ujian->kelas?->nama_kelas ?? '-'),
                    'butir_url'   => route('ujian.butir-soal', $ujian->id),
                    'word_url'    => $ujian->file_soal ? asset('storage/' . $ujian->file_soal) : null,
                    'timer_url'   => route('ujian.update-timer', $ujian->id),
                    'timer_pg'    => (int) ($ujian->timer_default ?? 90),
                    'timer_essay' => (int) ($ujian->timer_essay_default ?? 180),
                    'edit_url'    => $canEditUjian ? route('ujian.edit', $ujian->id) : null,
                    'delete_url'  => $canDeleteUjian ? route('ujian.destroy', $ujian->id) : null,
                ];
            @endphp
            <div class="fl-exam-card">
                <div class="fl-exam-card-top">
                    <span class="fl-exam-subject-pill">
                        <span>{{ $ujian->mapel?->mata_pelajaran ?? 'Mapel -' }}</span>
                        <span style="opacity:0.5;">&bull;</span>
                        <span>Kelas {{ $ujian->kelas?->nama_kelas ?? '-' }}</span>
                    </span>
                    <span class="fl-exam-code">{{ $ujian->kode_ujian }}</span>
                </div>

                <div class="fl-exam-title">{{ $ujian->nama_ujian }}</div>

                <div class="fl-exam-meta-line">
                    <span class="fl-exam-meta-item">
                        <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                        <span>{{ $ujian->tanggal_ujian?->format('d/m/Y') ?? '-' }}</span>
                    </span>
                    <span class="fl-exam-meta-item">
                        <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                        <span>{{ $ujian->guru?->name ?? '-' }}</span>
                    </span>
                    <span class="fl-exam-meta-item">
                        <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                        <span>{{ $ujian->ringkasan_soal }}</span>
                    </span>
                </div>

                <div class="fl-exam-status-row">
                    <a href="{{ route('ujian.butir-soal', $ujian->id) }}" class="fl-status-chip {{ $ujian->soals_count > 0 ? 'is-ok' : 'is-empty' }}">
                        <span>Word: {{ $soalStatusText }}</span>
                    </a>
                    <span class="fl-status-chip {{ $kunciClass }}">{{ $kunciLabel }}</span>
                </div>

                <div class="fl-exam-actions {{ $ujian->hasPg() ? 'has-kunci' : '' }}">
                    <a href="{{ route('ujian.butir-soal', $ujian->id) }}" class="fl-card-btn is-primary">
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                        </svg>
                        <span>Butir Soal</span>
                    </a>
                    <button type="button"
                            class="fl-card-btn is-upload"
                            data-upload-url="{{ route('ujian.upload-word', $ujian->id) }}"
                            data-nama="{{ $ujian->nama_ujian }}"
                            data-timer-pg="{{ $ujian->timer_default ?? 90 }}"
                            data-timer-essay="{{ $ujian->timer_essay_default ?? 180 }}"
                            onclick="openUploadModal(this)">
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                            <polyline points="17 8 12 3 7 8"></polyline>
                            <line x1="12" y1="3" x2="12" y2="15"></line>
                        </svg>
                        <span>Upload</span>
                    </button>
                    @if($ujian->hasPg())
                    <a href="{{ route('ujian.kunci', $ujian->id) }}" class="fl-card-btn">
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="7.5" cy="15.5" r="5.5"></circle>
                            <path d="M21 2l-9.6 9.6"></path>
                        </svg>
                        <span>Kunci</span>
                    </a>
                    @endif
                    <button type="button"
                            class="fl-card-btn is-more"
                            data-more='@json($morePayload)'
                            onclick="openSoalMoreSheet(this)"
                            aria-label="Aksi lainnya {{ $ujian->nama_ujian }}">
                        <svg viewBox="0 0 24 24" width="17" height="17" fill="currentColor">
                            <circle cx="12" cy="5" r="2"></circle>
                            <circle cx="12" cy="12" r="2"></circle>
                            <circle cx="12" cy="19" r="2"></circle>
                        </svg>
                    </button>
                </div>
            </div>
        @empty
            <div class="fl-empty-card">
                <div style="font-weight:700; color:#334155; margin-bottom:4px;">Belum ada data ujian</div>
                <div>Silakan ketuk tombol <strong>Buat Ujian Baru</strong> di bagian bawah layar.</div>
            </div>
        @endforelse

        @if($ujians->total() > 0)
            <div style="padding:4px 0 8px;">
                {{ $ujians->links() }}
            </div>
        @endif
    </div>
</div>

{{-- STICKY MOBILE FLUTTER BOTTOM ACTION BAR (<= 768px) --}}
<div class="fl-soal-bottom-bar" id="soalMobileBottomBar">
    <a href="{{ route('ujian.download-template') }}" class="fl-fab-secondary">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2">
            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
            <polyline points="7 10 12 15 17 10"></polyline>
            <line x1="12" y1="15" x2="12" y2="3"></line>
        </svg>
        <span>Template</span>
    </a>
    @if($canCreateUjian)
    <a href="{{ route('ujian.create') }}" class="fl-fab-primary">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5">
            <line x1="12" y1="5" x2="12" y2="19"></line>
            <line x1="5" y1="12" x2="19" y2="12"></line>
        </svg>
        <span>Buat Ujian Baru</span>
    </a>
    @endif
</div>

{{-- FLUTTER BOTTOM SHEET BACKDROP --}}
<div class="fl-soal-sheet-backdrop" id="soalSheetBackdrop" onclick="closeAllSoalSheets()"></div>

{{-- FLUTTER BOTTOM SHEET: FILTER KELAS & MAPEL --}}
<div class="fl-soal-bottom-sheet" id="soalFilterSheet">
    <div class="fl-sheet-handle"></div>
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
        <h3 style="margin:0; font-size:16px; font-weight:800; color:#0f172a;">Filter Soal Ujian</h3>
        <button type="button" onclick="closeAllSoalSheets()" style="border:none; background:none; font-size:22px; color:#64748b;">&times;</button>
    </div>
    <form action="{{ route('ujian.soal') }}" method="GET" style="display:flex; flex-direction:column; gap:12px;">
        @if(request()->filled('search'))
            <input type="hidden" name="search" value="{{ request('search') }}">
        @endif
        <div>
            <label for="mobSoalKelas" style="display:block; font-size:12.5px; font-weight:700; color:#334155; margin-bottom:5px;">Kelas</label>
            <select name="kelas_id" id="mobSoalKelas" class="form-select" style="width:100%; height:44px; border-radius:12px; padding:0 12px; border:1.5px solid #cbd5e1; font-size:14px;">
                <option value="">Semua Kelas</option>
                @foreach($kelases as $k)
                    <option value="{{ $k->id }}" {{ request('kelas_id') == $k->id ? 'selected' : '' }}>Kelas {{ $k->nama_kelas }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="mobSoalMapel" style="display:block; font-size:12.5px; font-weight:700; color:#334155; margin-bottom:5px;">Mata Pelajaran</label>
            <select name="mapel_id" id="mobSoalMapel" class="form-select" style="width:100%; height:44px; border-radius:12px; padding:0 12px; border:1.5px solid #cbd5e1; font-size:14px;">
                <option value="">Semua Mapel</option>
                @foreach($mapels as $m)
                    <option value="{{ $m->id }}" {{ request('mapel_id') == $m->id ? 'selected' : '' }}>{{ $m->mata_pelajaran }}</option>
                @endforeach
            </select>
        </div>
        <div style="display:grid; grid-template-columns:1fr 1.6fr; gap:10px; margin-top:4px;">
            <a href="{{ route('ujian.soal') }}" class="fl-fab-secondary" style="justify-content:center;">Reset</a>
            <button type="submit" class="fl-fab-primary" style="cursor:pointer;">Terapkan Filter</button>
        </div>
    </form>
</div>

{{-- FLUTTER BOTTOM SHEET: AKSI LAINNYA PER UJIAN --}}
<div class="fl-soal-bottom-sheet" id="soalMoreSheet">
    <div class="fl-sheet-handle"></div>
    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:10px; margin-bottom:14px;">
        <div style="min-width:0;">
            <h3 id="moreSheetTitle" style="margin:0; font-size:15.5px; font-weight:800; color:#0f172a; line-height:1.3;">Aksi Ujian</h3>
            <div id="moreSheetSub" style="font-size:12px; color:#64748b; margin-top:2px;"></div>
        </div>
        <button type="button" onclick="closeAllSoalSheets()" style="border:none; background:none; font-size:22px; color:#64748b; line-height:1;">&times;</button>
    </div>

    <a href="#" id="moreActionWord" target="_blank" class="fl-sheet-tile" style="display:none;">
        <span class="fl-sheet-tile-icon" style="background:#eff6ff; color:#0052FF;">
            <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                <polyline points="7 10 12 15 17 10"></polyline>
                <line x1="12" y1="15" x2="12" y2="3"></line>
            </svg>
        </span>
        <div>
            <div>Unduh Naskah Word (.docx)</div>
            <div style="font-size:11.5px; font-weight:500; color:#64748b;">Download berkas soal yang sudah diupload</div>
        </div>
    </a>

    <button type="button" id="moreActionTimer" class="fl-sheet-tile" onclick="triggerMoreTimer()">
        <span class="fl-sheet-tile-icon" style="background:#fffbeb; color:#d97706;">
            <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
        </span>
        <div>
            <div>Atur Timer Soal</div>
            <div style="font-size:11.5px; font-weight:500; color:#64748b;">Ubah waktu hitung mundur PG &amp; Essay di proyektor</div>
        </div>
    </button>

    <a href="#" id="moreActionEdit" class="fl-sheet-tile" style="display:none;">
        <span class="fl-sheet-tile-icon" style="background:#eff6ff; color:#2563eb;">
            <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
            </svg>
        </span>
        <div>
            <div>Ubah Detail Ujian</div>
            <div style="font-size:11.5px; font-weight:500; color:#64748b;">Edit nama ujian, kelas, mapel, tanggal, atau bobot</div>
        </div>
    </a>

    <form id="moreActionDeleteForm" method="POST" style="display:none; margin:0;" onsubmit="return confirm('Apakah Anda yakin ingin menghapus ujian ini?');">
        @csrf
        @method('DELETE')
        <button type="submit" class="fl-sheet-tile is-danger" style="margin-bottom:0;">
            <span class="fl-sheet-tile-icon">
                <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="3 6 5 6 21 6"></polyline>
                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                </svg>
            </span>
            <div>
                <div>Hapus Ujian</div>
                <div style="font-size:11.5px; font-weight:500; color:#ef4444;">Hapus permanen data ujian &amp; butir soalnya</div>
            </div>
        </button>
    </form>
</div>

<!-- Modal Upload Word Soal -->
<div class="modal-overlay" id="uploadModal" onclick="if(event.target===this) closeUploadModal()" style="position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(15, 23, 42, 0.55); display:none; align-items:center; justify-content:center; z-index:1050; padding:20px;">
    <div class="modal-box" style="background:#ffffff; border-radius:14px; width:100%; max-width:540px; box-shadow:0 20px 25px -5px rgba(0,0,0,0.1); overflow:hidden;">
        <div class="fl-modal-handle"></div>
        <form method="POST" id="formUploadDocx" enctype="multipart/form-data">
            @csrf
            <div style="padding:18px 22px; border-bottom:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center;">
                <h3 style="margin:0; font-size:16px; font-weight:700; color:#1e293b;" id="uploadModalTitle">Upload Naskah Soal Word</h3>
                <button type="button" onclick="closeUploadModal()" style="border:none; background:none; font-size:20px; cursor:pointer; color:#94a3b8;">&times;</button>
            </div>
            <div style="padding:20px 22px;">
                <div style="margin-bottom:14px;">
                    <label style="font-size:13px; font-weight:600; display:block; margin-bottom:6px; color:#1e293b;">Pilih Berkas Word (.docx)</label>
                    <input type="file" name="file_word" id="uploadWordFileInput" accept=".docx,application/vnd.openxmlformats-officedocument.wordprocessingml.document" required style="width:100%; font-size:13px; padding:8px; border:1px dashed #cbd5e1; border-radius:8px; background:#f8fafc;">
                    <span style="font-size:11.5px; color:#64748b; margin-top:4px; display:block;">
                        Format .docx. Otomatis membaca soal PG (opsi A-E &amp; Kunci:), bagian <code>[ESSAY]</code>, rumus matematika (Word Equation / pangkat), serta gambar pada soal &amp; opsi.
                    </span>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:14px;">
                    <div>
                        <label style="font-size:13px; font-weight:600; display:block; margin-bottom:6px; color:#1e293b;">Timer Soal PG (Detik)</label>
                        <input type="number" name="timer_per_soal" id="uploadTimerInput" min="10" max="1800" value="90" style="width:100%; padding:8px 12px; font-size:13px; border:1px solid #cbd5e1; border-radius:8px;">
                    </div>
                    <div>
                        <label style="font-size:13px; font-weight:600; display:block; margin-bottom:6px; color:#1e293b;">Timer Soal Essay (Detik)</label>
                        <input type="number" name="timer_essay" id="uploadTimerEssayInput" min="15" max="3600" value="180" style="width:100%; padding:8px 12px; font-size:13px; border:1px solid #cbd5e1; border-radius:8px;">
                    </div>
                </div>
            </div>
            <div style="padding:14px 22px; border-top:1px solid #e2e8f0; background:#f8fafc; display:flex; justify-content:flex-end; gap:8px;">
                <button type="button" class="btn btn-secondary" onclick="closeUploadModal()" style="padding:7px 14px; font-size:13px; border-radius:8px;">Batal</button>
                <button type="submit" id="btnSubmitUploadWord" class="btn btn-primary" style="padding:7px 16px; font-size:13px; border-radius:8px;">Mulai Proses Ekstraksi</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Atur Timer -->
<div class="modal-overlay" id="timerModal" onclick="if(event.target===this) closeTimerModal()" style="position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(15, 23, 42, 0.55); display:none; align-items:center; justify-content:center; z-index:1050; padding:20px;">
    <div class="modal-box" style="background:#ffffff; border-radius:14px; width:100%; max-width:540px; box-shadow:0 20px 25px -5px rgba(0,0,0,0.1); overflow:hidden;">
        <div class="fl-modal-handle"></div>
        <form method="POST" id="formTimer">
            @csrf
            <div style="padding:18px 22px; border-bottom:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center;">
                <h3 style="margin:0; font-size:16px; font-weight:700; color:#1e293b;" id="timerModalTitle">Pengaturan Timer Soal</h3>
                <button type="button" onclick="closeTimerModal()" style="border:none; background:none; font-size:20px; cursor:pointer; color:#94a3b8;">&times;</button>
            </div>
            <div style="padding:20px 22px;">
                <div style="margin-bottom:14px;">
                    <label style="font-size:13px; font-weight:600; display:block; margin-bottom:6px; color:#1e293b;">Timer Default Soal PG (Detik)</label>
                    <input type="number" name="timer_default" id="timerDefaultInput" min="10" max="1800" required style="width:100%; padding:8px 12px; font-size:13px; border:1px solid #cbd5e1; border-radius:8px;">
                </div>
                <div style="margin-bottom:14px;">
                    <label style="font-size:13px; font-weight:600; display:block; margin-bottom:6px; color:#1e293b;">Timer Default Soal Essay (Detik)</label>
                    <input type="number" name="timer_essay_default" id="timerEssayDefaultInput" min="15" max="3600" style="width:100%; padding:8px 12px; font-size:13px; border:1px solid #cbd5e1; border-radius:8px;">
                    <span style="font-size:11.5px; color:#64748b; margin-top:4px; display:block;">
                        Waktu hitung mundur per nomor soal saat ditampilkan di layar proyektor.
                    </span>
                </div>
            </div>
            <div style="padding:14px 22px; border-top:1px solid #e2e8f0; background:#f8fafc; display:flex; justify-content:flex-end; gap:8px;">
                <button type="button" class="btn btn-secondary" onclick="closeTimerModal()" style="padding:7px 14px; font-size:13px; border-radius:8px;">Tutup</button>
                <button type="submit" class="btn btn-primary" style="padding:7px 16px; font-size:13px; border-radius:8px;">Simpan Timer</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openUploadModal(btn) {
        var nama = btn.getAttribute('data-nama') || '';
        var timerPg = btn.getAttribute('data-timer-pg') || 90;
        var timerEssay = btn.getAttribute('data-timer-essay') || 180;
        var uploadUrl = btn.getAttribute('data-upload-url') || '';

        document.getElementById('uploadModalTitle').textContent = 'Upload Soal: ' + nama;
        document.getElementById('uploadTimerInput').value = timerPg;
        document.getElementById('uploadTimerEssayInput').value = timerEssay;
        document.getElementById('uploadWordFileInput').value = '';
        document.getElementById('formUploadDocx').action = uploadUrl;
        var submitBtn = document.getElementById('btnSubmitUploadWord');
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Mulai Proses Ekstraksi';
        }
        document.getElementById('uploadModal').style.display = 'flex';
    }
    function closeUploadModal() {
        document.getElementById('uploadModal').style.display = 'none';
    }

    var formUploadDocx = document.getElementById('formUploadDocx');
    if (formUploadDocx) {
        formUploadDocx.addEventListener('submit', function () {
            var submitBtn = document.getElementById('btnSubmitUploadWord');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Memproses...';
            }
        });
    }

    function openTimerModal(btn) {
        var nama = btn.getAttribute('data-nama') || '';
        var timerPg = btn.getAttribute('data-timer-pg') || 90;
        var timerEssay = btn.getAttribute('data-timer-essay') || 180;
        var timerUrl = btn.getAttribute('data-timer-url') || '';

        document.getElementById('timerModalTitle').textContent = 'Atur Timer: ' + nama;
        document.getElementById('timerDefaultInput').value = timerPg;
        document.getElementById('timerEssayDefaultInput').value = timerEssay;
        document.getElementById('formTimer').action = timerUrl;
        document.getElementById('timerModal').style.display = 'flex';
    }
    function closeTimerModal() {
        document.getElementById('timerModal').style.display = 'none';
    }

    let currentMoreExamData = null;

    function openSoalSheet(sheetId) {
        closeAllSoalSheets();
        document.getElementById('soalSheetBackdrop')?.classList.add('open');
        document.getElementById(sheetId)?.classList.add('open');
    }

    function closeAllSoalSheets() {
        if (window.closeAllFiSelects) window.closeAllFiSelects();
        document.getElementById('soalSheetBackdrop')?.classList.remove('open');
        document.querySelectorAll('.fl-soal-bottom-sheet.open').forEach(el => el.classList.remove('open'));
    }

    function openSoalMoreSheet(btn) {
        try {
            currentMoreExamData = JSON.parse(btn.getAttribute('data-more') || '{}');
        } catch (e) {
            currentMoreExamData = null;
        }
        if (!currentMoreExamData) return;

        document.getElementById('moreSheetTitle').textContent = currentMoreExamData.nama || 'Aksi Ujian';
        document.getElementById('moreSheetSub').textContent = currentMoreExamData.sub || '';

        const wordEl = document.getElementById('moreActionWord');
        if (currentMoreExamData.word_url) {
            wordEl.href = currentMoreExamData.word_url;
            wordEl.style.display = 'flex';
        } else {
            wordEl.style.display = 'none';
        }

        const editEl = document.getElementById('moreActionEdit');
        if (currentMoreExamData.edit_url) {
            editEl.href = currentMoreExamData.edit_url;
            editEl.style.display = 'flex';
        } else {
            editEl.style.display = 'none';
        }

        const delForm = document.getElementById('moreActionDeleteForm');
        if (currentMoreExamData.delete_url) {
            delForm.action = currentMoreExamData.delete_url;
            delForm.style.display = 'block';
        } else {
            delForm.style.display = 'none';
        }

        openSoalSheet('soalMoreSheet');
    }

    function triggerMoreTimer() {
        if (!currentMoreExamData) return;
        closeAllSoalSheets();
        document.getElementById('timerModalTitle').textContent = 'Atur Timer: ' + (currentMoreExamData.nama || '');
        document.getElementById('timerDefaultInput').value = currentMoreExamData.timer_pg || 90;
        document.getElementById('timerEssayDefaultInput').value = currentMoreExamData.timer_essay || 180;
        document.getElementById('formTimer').action = currentMoreExamData.timer_url || '';
        document.getElementById('timerModal').style.display = 'flex';
    }
</script>
@endsection
