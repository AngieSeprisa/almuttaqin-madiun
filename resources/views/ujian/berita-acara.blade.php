@extends('layouts.app')

@section('title', 'Daftar Hadir & Berita Acara Ujian')

@section('header-actions')
@if($ujian)
<div class="ba-desktop-header-actions" style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
    <a href="{{ route('ujian.cetak-daftar-hadir', ['ujian' => $ujian->id, 'mode' => $hasSavedDaftarHadir ? 'terisi' : 'blanko']) }}" target="_blank" class="btn btn-secondary" style="display:inline-flex; align-items:center; gap:6px; padding:7px 14px; font-size:13px; border-radius:8px; font-weight:600; text-decoration:none;">
        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2">
            <polyline points="6 9 6 2 18 2 18 9"></polyline>
            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
            <rect x="6" y="14" width="12" height="8"></rect>
        </svg>
        <span>Cetak Daftar Hadir</span>
    </a>
    <a href="{{ route('ujian.cetak-berita-acara', ['ujian' => $ujian->id, 'paket' => 1, 'mode' => $hasSavedDaftarHadir ? 'terisi' : 'blanko']) }}" target="_blank" class="btn btn-primary" style="display:inline-flex; align-items:center; gap:6px; padding:7px 15px; font-size:13px; border-radius:8px; font-weight:600; text-decoration:none;">
        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
            <polyline points="14 2 14 8 20 8"></polyline>
            <line x1="16" y1="13" x2="8" y2="13"></line>
            <line x1="16" y1="17" x2="8" y2="17"></line>
        </svg>
        <span>Cetak Berita Acara</span>
    </a>
</div>
@endif
@endsection

@section('content')
<style>
    /* ================================================================
       LAYOUT DESKTOP & MOBILE FLUTTER (MATERIAL 3) — DAFTAR HADIR & BA
       ================================================================ */
    .ba-shell {
        display: grid;
        grid-template-columns: 350px minmax(0, 1fr);
        gap: 20px;
        align-items: start;
    }
    .ba-panel {
        background: var(--bg-surface, #ffffff);
        border: 1px solid var(--border-light, #e2e8f0);
        border-radius: 14px;
        padding: 18px 20px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
    }
    .ba-filter-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
        margin-bottom: 8px;
    }
    .ba-input, .ba-select, .ba-textarea {
        width: 100%;
        padding: 9px 12px;
        font-size: 13px;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        background: #ffffff;
        color: #0f172a;
        font-family: inherit;
        box-sizing: border-box;
    }
    .ba-input:focus, .ba-select:focus, .ba-textarea:focus {
        outline: none;
        border-color: #0052FF;
        box-shadow: 0 0 0 3px rgba(0, 82, 255, 0.12);
    }
    .ba-info-list {
        margin-top: 14px;
        padding-top: 12px;
        border-top: 1px solid #f1f5f9;
        display: flex;
        flex-direction: column;
        gap: 6px;
        font-size: 12.5px;
    }
    .ba-info-row {
        display: flex;
        justify-content: space-between;
        gap: 10px;
    }
    .ba-info-lbl { color: #64748b; }
    .ba-info-val { color: #0f172a; font-weight: 600; text-align: right; }

    /* Segmented Tab Bar (Desktop Pill Tengah & Material 3 Mobile) */
    .ba-tabs-center {
        display: flex;
        justify-content: center;
        width: 100%;
        margin-bottom: 16px;
    }
    .fl-segmented-tabs {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: var(--bg-surface, #ffffff);
        padding: 5px;
        border-radius: 9999px;
        border: 1px solid var(--border-light, #e2e8f0);
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
    }
    .fl-seg-btn {
        border: none;
        background: transparent;
        color: #64748b;
        padding: 9px 18px;
        border-radius: 9999px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: all 0.18s ease;
    }
    .fl-seg-btn:hover {
        color: #0f172a;
        background: #f1f5f9;
    }
    .fl-seg-btn.active {
        background: #1D4ED8;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(29, 78, 216, 0.28);
    }
    .fl-seg-badge {
        font-size: 11px;
        font-weight: 800;
        padding: 2px 7px;
        border-radius: 999px;
        background: #f1f5f9;
        color: #475569;
    }
    .fl-seg-btn.active .fl-seg-badge {
        background: rgba(255, 255, 255, 0.22);
        color: #ffffff;
    }

    /* Live Counter Cards */
    .fl-stat-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 10px;
        margin-bottom: 14px;
    }
    .fl-stat-card {
        border-radius: 12px;
        padding: 10px 12px;
        border: 1px solid transparent;
        display: flex;
        flex-direction: column;
        gap: 2px;
    }
    .fl-stat-card.is-hadir { background: #ecfdf5; border-color: #a7f3d0; color: #065f46; }
    .fl-stat-card.is-sakit { background: #fffbeb; border-color: #fde68a; color: #92400e; }
    .fl-stat-card.is-izin  { background: #eff6ff; border-color: #bfdbfe; color: #1e40af; }
    .fl-stat-card.is-alpa  { background: #fef2f2; border-color: #fecaca; color: #991b1b; }
    .fl-stat-num { font-size: 20px; font-weight: 900; line-height: 1.1; }
    .fl-stat-lbl { font-size: 11.5px; font-weight: 700; opacity: 0.9; }

    /* Toolbar Daftar Hadir */
    .dh-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 12px;
    }
    .dh-search-wrap {
        flex: 1;
        min-width: 200px;
        position: relative;
    }
    .dh-search-wrap input {
        padding-left: 34px;
    }
    .dh-search-icon {
        position: absolute;
        left: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        pointer-events: none;
    }

    /* Daftar Siswa Terpadu (Row rapi di Desktop -> Flutter Card di Mobile) */
    .dh-list-head {
        display: grid;
        grid-template-columns: 52px minmax(180px, 1.4fr) 256px minmax(140px, 1fr);
        gap: 12px;
        padding: 10px 14px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px 10px 0 0;
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
    }
    .dh-list-body {
        display: flex;
        flex-direction: column;
        border: 1px solid #e2e8f0;
        border-top: none;
        border-radius: 0 0 10px 10px;
        overflow: hidden;
    }
    .fl-student-row {
        display: grid;
        grid-template-columns: 52px minmax(180px, 1.4fr) 256px minmax(140px, 1fr);
        gap: 12px;
        align-items: center;
        padding: 10px 14px;
        background: #ffffff;
        border-bottom: 1px solid #f1f5f9;
        transition: background 0.15s ease;
    }
    .fl-student-row:last-child { border-bottom: none; }
    .fl-student-row[data-status="sakit"] { background: #fffdf5; }
    .fl-student-row[data-status="izin"]  { background: #f8fbff; }
    .fl-student-row[data-status="alpa"]  { background: #fff7f7; }

    .fl-num-avatar {
        width: 38px;
        height: 38px;
        border-radius: 12px;
        background: #eff6ff;
        color: #1d4ed8;
        font-weight: 800;
        font-size: 13.5px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-family: monospace;
    }
    .fl-student-row[data-status="hadir"] .fl-num-avatar { background: #ecfdf5; color: #059669; }
    .fl-student-row[data-status="sakit"] .fl-num-avatar { background: #fef3c7; color: #b45309; }
    .fl-student-row[data-status="izin"]  .fl-num-avatar { background: #dbeafe; color: #1d4ed8; }
    .fl-student-row[data-status="alpa"]  .fl-num-avatar { background: #fee2e2; color: #dc2626; }

    .fl-student-meta { min-width: 0; }
    .fl-student-name {
        font-size: 13.5px;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.3;
    }
    .fl-student-sub {
        font-size: 11.5px;
        color: #64748b;
        margin-top: 2px;
        font-family: monospace;
    }

    /* 4 Choice Chips Status (Hadir / Sakit / Izin / Alpa) */
    .fl-status-group {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 6px;
    }
    .fl-chip-label {
        position: relative;
        cursor: pointer;
        user-select: none;
    }
    .fl-chip-label input[type="radio"] {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }
    .fl-chip-pill {
        display: flex;
        align-items: center;
        justify-content: center;
        height: 34px;
        border-radius: 9px;
        border: 1.5px solid #e2e8f0;
        background: #f8fafc;
        color: #475569;
        font-size: 12px;
        font-weight: 700;
        transition: all 0.14s ease;
    }
    .fl-chip-label input[value="hadir"]:checked + .fl-chip-pill {
        background: #059669;
        border-color: #059669;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(5, 150, 105, 0.25);
    }
    .fl-chip-label input[value="sakit"]:checked + .fl-chip-pill {
        background: #d97706;
        border-color: #d97706;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(217, 119, 6, 0.25);
    }
    .fl-chip-label input[value="izin"]:checked + .fl-chip-pill {
        background: #2563eb;
        border-color: #2563eb;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(37, 99, 235, 0.25);
    }
    .fl-chip-label input[value="alpa"]:checked + .fl-chip-pill {
        background: #dc2626;
        border-color: #dc2626;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(220, 38, 38, 0.25);
    }

    /* Form Berita Acara */
    .ba-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }
    .ba-field label {
        display: block;
        font-size: 12.5px;
        font-weight: 700;
        color: #334155;
        margin-bottom: 5px;
    }
    .ba-quick-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 8px;
    }
    .ba-quick-chip {
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #334155;
        font-size: 11.5px;
        font-weight: 600;
        padding: 5px 10px;
        border-radius: 999px;
        cursor: pointer;
    }
    .ba-quick-chip:hover {
        border-color: #0052FF;
        color: #0052FF;
        background: #eff6ff;
    }
    .ba-absent-box {
        background: #fff7ed;
        border: 1px solid #fed7aa;
        border-radius: 12px;
        padding: 12px 14px;
        margin-bottom: 16px;
    }
    .ba-desktop-submit-bar {
        margin-top: 16px;
        padding-top: 14px;
        border-top: 1px solid #f1f5f9;
        display: flex;
        justify-content: flex-end;
        gap: 10px;
    }

    /* Elemen Khusus Mobile Flutter (tersembunyi di Desktop) */
    .fl-mobile-exam-bar,
    .fl-mobile-bottom-bar,
    .fl-sheet-backdrop,
    .fl-bottom-sheet {
        display: none;
    }

    /* ================================================================
       MODE MOBILE FLUTTER (<= 768px) — MATERIAL 3 APP FEEL
       ================================================================ */
    @media (max-width: 960px) {
        .ba-shell {
            grid-template-columns: 1fr;
        }
    }
    @media (max-width: 768px) {
        .ba-desktop-sidebar,
        .ba-desktop-header-actions,
        .dh-list-head,
        .ba-desktop-submit-bar {
            display: none !important;
        }

        .ba-shell {
            display: flex;
            flex-direction: column;
            gap: 12px;
            padding-bottom: 84px; /* ruang sticky bottom bar Flutter */
        }

        .ba-panel {
            background: transparent;
            border: none;
            box-shadow: none;
            padding: 0;
        }

        /* Flutter App Header Card untuk Ujian Aktif */
        .fl-mobile-exam-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: linear-gradient(135deg, #0052FF 0%, #1d4ed8 100%);
            color: #ffffff;
            border-radius: 18px;
            padding: 14px 16px;
            box-shadow: 0 8px 20px rgba(0, 82, 255, 0.22);
            cursor: pointer;
        }
        .fl-mobile-exam-chip {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 11px;
            font-weight: 700;
            background: rgba(255, 255, 255, 0.2);
            padding: 3px 9px;
            border-radius: 999px;
            margin-bottom: 5px;
        }
        .fl-mobile-exam-title {
            font-size: 15.5px;
            font-weight: 800;
            line-height: 1.25;
        }
        .fl-mobile-exam-sub {
            font-size: 12px;
            opacity: 0.9;
            margin-top: 2px;
        }
        .fl-mobile-switch-pill {
            background: #ffffff;
            color: #0052FF;
            border: none;
            border-radius: 12px;
            padding: 8px 12px;
            font-size: 12px;
            font-weight: 800;
            flex-shrink: 0;
            box-shadow: 0 2px 6px rgba(0,0,0,0.12);
        }

        /* Segmented Tab Bar Material 3 */
        .ba-tabs-center {
            display: block;
            margin-bottom: 12px;
        }
        .fl-segmented-tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            width: 100%;
            background: #e2e8f0;
            border: none;
            border-radius: 16px;
            padding: 4px;
            box-shadow: none;
        }
        .fl-seg-btn {
            padding: 11px 10px;
            border-radius: 12px;
            font-size: 13px;
        }
        .fl-seg-btn.active {
            background: #ffffff;
            color: #1D4ED8;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08);
        }
        .fl-seg-btn.active .fl-seg-badge {
            background: #dbeafe;
            color: #1d4ed8;
        }

        /* Stat Cards Kompak 4 Kolom */
        .fl-stat-grid {
            gap: 8px;
            margin-bottom: 12px;
        }
        .fl-stat-card {
            border-radius: 14px;
            padding: 9px 8px;
            text-align: center;
            align-items: center;
        }
        .fl-stat-num { font-size: 18px; }
        .fl-stat-lbl { font-size: 10.5px; }

        /* Kartu Siswa Gaya Flutter ListTile */
        .dh-list-body {
            border: none;
            border-radius: 0;
            gap: 10px;
            overflow: visible;
        }
        .fl-student-row {
            display: flex;
            flex-direction: column;
            align-items: stretch;
            gap: 10px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-left: 4px solid #10b981;
            border-radius: 16px;
            padding: 13px 14px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        }
        .fl-student-row[data-status="sakit"] { border-left-color: #f59e0b; background: #ffffff; }
        .fl-student-row[data-status="izin"]  { border-left-color: #2563eb; background: #ffffff; }
        .fl-student-row[data-status="alpa"]  { border-left-color: #ef4444; background: #ffffff; }

        .fl-student-top-mobile {
            display: flex;
            align-items: center;
            gap: 11px;
        }
        .fl-num-avatar {
            width: 42px;
            height: 42px;
            border-radius: 14px;
            font-size: 14px;
        }
        .fl-student-name { font-size: 14px; }
        .fl-chip-pill {
            height: 40px;
            border-radius: 11px;
            font-size: 12.5px;
        }
        .fl-ket-wrap.hide-on-hadir {
            display: none;
        }

        /* Form Berita Acara Card di Mobile */
        .ba-mobile-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 15px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        }
        .ba-form-grid {
            grid-template-columns: 1fr;
            gap: 12px;
        }

        /* Sticky Flutter Bottom Action Bar */
        .fl-mobile-bottom-bar {
            display: flex;
            align-items: center;
            gap: 10px;
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 950;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(10px);
            border-top: 1px solid #e2e8f0;
            padding: 10px 14px calc(10px + env(safe-area-inset-bottom, 0px));
            box-shadow: 0 -6px 20px rgba(15, 23, 42, 0.08);
        }
        .fl-fab-primary {
            flex: 1;
            height: 46px;
            border: none;
            border-radius: 14px;
            background: #0052FF;
            color: #ffffff;
            font-size: 14px;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(0, 82, 255, 0.28);
        }
        .fl-fab-secondary {
            height: 46px;
            padding: 0 15px;
            border: 1.5px solid #cbd5e1;
            border-radius: 14px;
            background: #ffffff;
            color: #0f172a;
            font-size: 13px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            cursor: pointer;
        }

        /* Flutter Modal Bottom Sheet */
        .fl-sheet-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.55);
            z-index: 1200;
        }
        .fl-sheet-backdrop.open { display: block; }
        .fl-bottom-sheet {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 1210;
            background: #ffffff;
            border-radius: 22px 22px 0 0;
            padding: 10px 16px calc(18px + env(safe-area-inset-bottom, 0px));
            max-height: 82vh;
            overflow-y: auto;
            box-shadow: 0 -10px 35px rgba(15, 23, 42, 0.25);
        }
        .fl-bottom-sheet.open { display: block; }
        .fl-sheet-handle {
            width: 42px;
            height: 4.5px;
            border-radius: 999px;
            background: #cbd5e1;
            margin: 0 auto 12px;
        }
        .fl-sheet-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 12px 14px;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            background: #ffffff;
            text-decoration: none;
            color: #0f172a;
            margin-bottom: 8px;
        }
        .fl-sheet-item.is-selected {
            border-color: #0052FF;
            background: #eff6ff;
        }
    }

    /* Wrapper agar baris desktop tetap menjaga 4 kolom grid walaupun ada pembungkus mobile */
    @media (min-width: 769px) {
        .fl-student-top-mobile {
            display: contents;
        }
    }
</style>

@php
    $groupedUjians = $ujians->groupBy(function ($u) {
        $kelasLabel = $u->kelas?->nama_kelas ?? 'Tanpa Kelas';
        $lembagaTag = $u->kelas?->lembaga?->singkatan ?: ($u->kelas?->jenjang ?: '');
        return $lembagaTag !== '' ? "Kelas {$kelasLabel} ({$lembagaTag})" : "Kelas {$kelasLabel}";
    });

    $baTanggal = old('tanggal_pelaksanaan', $beritaAcara?->tanggal_pelaksanaan?->format('Y-m-d') ?? $ujian?->tanggal_ujian?->format('Y-m-d') ?? now()->toDateString());
    $baSesiId = old('ujian_sesi_jam_id', $beritaAcara?->ujian_sesi_jam_id ?? '');
    $baJamMulai = old('jam_mulai', $beritaAcara?->jam_mulai ?? '');
    $baJamSelesai = old('jam_selesai', $beritaAcara?->jam_selesai ?? '');
    $baRuang = old('ruang', $beritaAcara?->ruang ?? ($ujian?->kelas ? ('Ruang ' . $ujian->kelas->nama_kelas) : ''));
    $baP1Id = old('pengawas_1_id', $beritaAcara?->pengawas_1_id ?? $ujian?->guru_id ?? '');
    $baP1Nama = old('pengawas_1_nama', $beritaAcara?->pengawas_1_display ?: ($ujian?->guru?->name ?? ''));
    $baP2Id = old('pengawas_2_id', $beritaAcara?->pengawas_2_id ?? '');
    $baP2Nama = old('pengawas_2_nama', $beritaAcara?->pengawas_2_display ?? '');
    $baLjkCount = old('jumlah_ljk_terkumpul', $beritaAcara ? $beritaAcara->jumlah_ljk_terkumpul : $counts['hadir']);
    $baCatatan = old('catatan_kejadian', $beritaAcara?->catatan_kejadian ?: \App\Models\UjianBeritaAcara::defaultCatatan());
    $baStatus = old('status', $beritaAcara?->status ?? 'selesai');
@endphp

<div>
    @if(session('success'))
        <div class="alert-banner alert-success" style="margin-bottom:14px;">
            <div>{{ session('success') }}</div>
        </div>
    @endif
    @if(session('error'))
        <div class="alert-banner alert-error" style="margin-bottom:14px;">
            <div>{{ session('error') }}</div>
        </div>
    @endif
    @if($errors->any())
        <div class="alert-banner alert-error" style="margin-bottom:14px;">
            <div>
                @foreach($errors->all() as $err)
                    <div>{{ $err }}</div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="ba-shell">
        {{-- MOBILE FLUTTER HEADER CARD: PEMILIH UJIAN (<= 768px) --}}
        <div class="fl-mobile-exam-bar" onclick="openMobileSheet('examPickerSheet')">
            <div style="min-width:0;">
                <div class="fl-mobile-exam-chip">
                    <span>{{ $ujian?->kelas?->nama_kelas ? ('Kelas ' . $ujian->kelas->nama_kelas) : 'Pilih Ujian' }}</span>
                    @if($beritaAcara && $beritaAcara->status === 'selesai')
                        <span>&bull; Selesai</span>
                    @endif
                </div>
                <div class="fl-mobile-exam-title">
                    {{ $ujian?->mapel?->mata_pelajaran ?? ($ujian?->nama_ujian ?? 'Belum Ada Ujian Dipilih') }}
                </div>
                <div class="fl-mobile-exam-sub">
                    @if($ujian)
                        {{ $ujian->nama_ujian }} &bull; {{ $counts['seharusnya'] }} Peserta
                    @else
                        Ketuk untuk memilih jadwal ujian
                    @endif
                </div>
            </div>
            <button type="button" class="fl-mobile-switch-pill">Ganti</button>
        </div>

        {{-- DESKTOP SIDEBAR: PEMILIH UJIAN & RINGKASAN --}}
        <div class="ba-desktop-sidebar">
            <div class="ba-panel">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; gap:8px;">
                    <h3 style="font-size:15px; font-weight:700; color:#0f172a; margin:0;">Pilih Ujian</h3>
                    <div style="display:flex; align-items:center; gap:8px;">
                        @if(!empty($filterKelasId) || !empty($filterMapelId))
                            <a href="{{ route('ujian.berita-acara', ['tab' => $activeTab]) }}" style="font-size:11.5px; font-weight:700; color:#dc2626; text-decoration:none;">Reset</a>
                        @endif
                        <span id="baCountBadge" style="font-size:11.5px; font-weight:600; color:#64748b;">{{ $ujians->count() }} Ujian</span>
                    </div>
                </div>

                <form method="GET" action="{{ route('ujian.berita-acara') }}" id="baSelectForm">
                    <input type="hidden" name="tab" id="baSelectTabHidden" value="{{ $activeTab }}">
                    @if(($allUjians ?? $ujians)->isNotEmpty())
                    <div class="ba-filter-grid">
                        <select name="filter_kelas_id" id="baFilterKelas" class="ba-select" onchange="onBaFilterChanged()" aria-label="Filter Kelas">
                            <option value="">Semua Kelas</option>
                            @foreach($kelasOptions as $kOpt)
                                <option value="{{ $kOpt->id }}" {{ (int) ($filterKelasId ?? 0) === (int) $kOpt->id ? 'selected' : '' }}>
                                    Kelas {{ $kOpt->nama_kelas }}
                                </option>
                            @endforeach
                        </select>
                        <select name="filter_mapel_id" id="baFilterMapel" class="ba-select" onchange="onBaFilterChanged()" aria-label="Filter Mapel">
                            <option value="">Semua Mapel</option>
                            @foreach($mapelOptions as $mOpt)
                                <option value="{{ $mOpt->id }}" {{ (int) ($filterMapelId ?? 0) === (int) $mOpt->id ? 'selected' : '' }}>
                                    {{ $mOpt->mata_pelajaran }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div style="margin-bottom:10px;">
                        <input type="text" id="baSearchUjian" class="ba-input" oninput="filterBaUjians()" onkeydown="onBaSearchKeydown(event)" placeholder="Cari mapel, kelas, atau nama ujian...">
                    </div>
                    @endif

                    <select name="ujian_id" id="baUjianSelect" onchange="if(this.value) this.form.submit();" class="ba-select" style="font-weight:600;">
                        <option value="" id="baSearchPlaceholder" hidden disabled>-- Pilih ujian hasil pencarian --</option>
                        @forelse($groupedUjians as $groupLabel => $groupItems)
                            <optgroup label="{{ $groupLabel }}">
                                @foreach($groupItems as $u)
                                    @php
                                        $mNama = $u->mapel?->mata_pelajaran ?? 'Mapel -';
                                        $kNama = $u->kelas?->nama_kelas ?? 'Kelas -';
                                    @endphp
                                    <option value="{{ $u->id }}"
                                            data-search="{{ strtolower($mNama . ' ' . $u->nama_ujian . ' ' . $kNama . ' ' . $u->kode_ujian) }}"
                                            {{ $ujian && $ujian->id === $u->id ? 'selected' : '' }}>
                                        {{ $mNama }} — {{ $u->nama_ujian }} ({{ $kNama }})
                                    </option>
                                @endforeach
                            </optgroup>
                        @empty
                            <option value="">Tidak ada ujian yang cocok dengan filter</option>
                        @endforelse
                    </select>
                </form>

                @if($ujian)
                <div class="ba-info-list">
                    <div class="ba-info-row">
                        <span class="ba-info-lbl">Mata Pelajaran</span>
                        <span class="ba-info-val" style="color:#0052FF;">{{ $ujian->mapel?->mata_pelajaran ?? '-' }}</span>
                    </div>
                    <div class="ba-info-row">
                        <span class="ba-info-lbl">Kelas</span>
                        <span class="ba-info-val">{{ $ujian->kelas?->nama_kelas ?? '-' }}</span>
                    </div>
                    <div class="ba-info-row">
                        <span class="ba-info-lbl">Lembaga</span>
                        <span class="ba-info-val">{{ $lembaga?->nama ?? '-' }}</span>
                    </div>
                    <div class="ba-info-row">
                        <span class="ba-info-lbl">Tanggal Ujian</span>
                        <span class="ba-info-val">{{ $ujian->tanggal_ujian?->format('d/m/Y') ?? '-' }}</span>
                    </div>
                    <div class="ba-info-row">
                        <span class="ba-info-lbl">Daftar Hadir</span>
                        <span class="ba-info-val" style="color:{{ $hasSavedDaftarHadir ? '#059669' : '#d97706' }};">
                            {{ $hasSavedDaftarHadir ? 'Sudah Diisi' : 'Belum Disimpan' }}
                        </span>
                    </div>
                    <div class="ba-info-row">
                        <span class="ba-info-lbl">Berita Acara</span>
                        <span class="ba-info-val" style="color:{{ ($beritaAcara && $beritaAcara->status === 'selesai') ? '#059669' : '#64748b' }};">
                            {{ $beritaAcara ? ucfirst($beritaAcara->status) : 'Belum Disimpan' }}
                        </span>
                    </div>
                </div>
                @endif
            </div>
        </div>

        {{-- AREA UTAMA: TAB DAFTAR HADIR & TAB BERITA ACARA --}}
        <div class="ba-panel">
            @if($ujian)
            {{-- Segmented Tab Switcher (Pill Tengah di Desktop, Material 3 di Mobile) --}}
            <div class="ba-tabs-center">
                <div class="fl-segmented-tabs" role="tablist">
                    <button type="button" id="tabBtnDaftarHadir" class="fl-seg-btn {{ $activeTab === 'daftar_hadir' ? 'active' : '' }}" onclick="switchBaTab('daftar_hadir')">
                        <span>Daftar Hadir</span>
                        <span class="fl-seg-badge">{{ $counts['seharusnya'] }}</span>
                    </button>
                    <button type="button" id="tabBtnBeritaAcara" class="fl-seg-btn {{ $activeTab === 'berita_acara' ? 'active' : '' }}" onclick="switchBaTab('berita_acara')">
                        <span>Berita Acara</span>
                        <span class="fl-seg-badge">{{ ($beritaAcara && $beritaAcara->status === 'selesai') ? 'Selesai' : 'Draft' }}</span>
                    </button>
                </div>
            </div>

            {{-- Live Stat Cards (selalu terlihat di kedua tab) --}}
            <div class="fl-stat-grid">
                <div class="fl-stat-card is-hadir">
                    <span class="fl-stat-num" id="statHadir">{{ $counts['hadir'] }}</span>
                    <span class="fl-stat-lbl">Hadir</span>
                </div>
                <div class="fl-stat-card is-sakit">
                    <span class="fl-stat-num" id="statSakit">{{ $counts['sakit'] }}</span>
                    <span class="fl-stat-lbl">Sakit</span>
                </div>
                <div class="fl-stat-card is-izin">
                    <span class="fl-stat-num" id="statIzin">{{ $counts['izin'] }}</span>
                    <span class="fl-stat-lbl">Izin</span>
                </div>
                <div class="fl-stat-card is-alpa">
                    <span class="fl-stat-num" id="statAlpa">{{ $counts['alpa'] }}</span>
                    <span class="fl-stat-lbl">Alpa</span>
                </div>
            </div>

            {{-- ============================================================
                 TAB 1: DAFTAR HADIR PESERTA UJIAN
                 ============================================================ --}}
            <div id="paneDaftarHadir" style="display:{{ $activeTab === 'daftar_hadir' ? 'block' : 'none' }};">
                <form method="POST" action="{{ route('ujian.daftar-hadir.save', $ujian->id) }}" id="formDaftarHadir">
                    @csrf

                    <div class="dh-toolbar">
                        <div class="dh-search-wrap">
                            <svg class="dh-search-icon" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="11" cy="11" r="8"></circle>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                            </svg>
                            <input type="text" id="dhSearchSiswa" class="ba-input" oninput="filterSiswaRows()" placeholder="Cari nama atau nomor ujian siswa...">
                        </div>
                        <button type="button" onclick="markAllHadir()" class="btn btn-secondary" style="padding:8px 13px; font-size:12.5px; border-radius:10px; font-weight:600;">
                            Semua Hadir
                        </button>
                    </div>

                    @if($pesertaRows->isNotEmpty())
                        <div class="dh-list-head">
                            <div>No.</div>
                            <div>Peserta Ujian</div>
                            <div style="text-align:center;">Kehadiran</div>
                            <div>Keterangan</div>
                        </div>
                        <div class="dh-list-body" id="dhStudentList">
                            @foreach($pesertaRows as $row)
                            <div class="fl-student-row"
                                 data-status="{{ $row->status }}"
                                 data-search="{{ strtolower($row->nama . ' ' . $row->nomor_ujian . ' ' . $row->nisn) }}">
                                <div class="fl-student-top-mobile">
                                    <div class="fl-num-avatar">{{ $row->nomor_ujian }}</div>
                                    <div class="fl-student-meta">
                                        <div class="fl-student-name">{{ $row->nama }}</div>
                                        <div class="fl-student-sub">NISN: {{ $row->nisn }}</div>
                                    </div>
                                </div>

                                <input type="hidden" name="nomor_ujian[{{ $row->siswa_id }}]" value="{{ $row->nomor_ujian }}">

                                <div class="fl-status-group">
                                    @foreach(['hadir' => 'Hadir', 'sakit' => 'Sakit', 'izin' => 'Izin', 'alpa' => 'Alpa'] as $stVal => $stLbl)
                                    <label class="fl-chip-label">
                                        <input type="radio"
                                               name="status[{{ $row->siswa_id }}]"
                                               value="{{ $stVal }}"
                                               {{ $row->status === $stVal ? 'checked' : '' }}
                                               onchange="onStatusChanged(this)">
                                        <span class="fl-chip-pill">{{ $stLbl }}</span>
                                    </label>
                                    @endforeach
                                </div>

                                <div class="fl-ket-wrap {{ $row->status === 'hadir' && $row->keterangan === '' ? 'hide-on-hadir' : '' }}">
                                    <input type="text"
                                           name="keterangan[{{ $row->siswa_id }}]"
                                           value="{{ $row->keterangan }}"
                                           class="ba-input"
                                           style="padding:7px 10px; font-size:12.5px;"
                                           placeholder="Keterangan (opsional)...">
                                </div>
                            </div>
                            @endforeach
                        </div>

                        <div class="ba-desktop-submit-bar">
                            <a href="{{ route('ujian.cetak-daftar-hadir', ['ujian' => $ujian->id, 'mode' => 'blanko']) }}" target="_blank" class="btn btn-secondary" style="padding:9px 14px; font-size:13px; border-radius:9px; text-decoration:none;">
                                Cetak Blanko TTD (A4)
                            </a>
                            <button type="submit" class="btn btn-primary" style="padding:9px 20px; font-size:13.5px; border-radius:9px; font-weight:700;">
                                Simpan Daftar Hadir
                            </button>
                        </div>
                    @else
                        <div style="text-align:center; padding:36px 16px; color:#64748b; background:#ffffff; border:1px dashed #cbd5e1; border-radius:14px;">
                            Belum ada siswa terdaftar di kelas <strong>{{ $ujian->kelas?->nama_kelas ?? '-' }}</strong>.
                        </div>
                    @endif
                </form>
            </div>

            {{-- ============================================================
                 TAB 2: BERITA ACARA PELAKSANAAN UJIAN
                 ============================================================ --}}
            <div id="paneBeritaAcara" style="display:{{ $activeTab === 'berita_acara' ? 'block' : 'none' }};">
                {{-- Ringkasan Peserta Tidak Hadir (Otomatis dari Daftar Hadir) --}}
                @if($tidakHadirList->isNotEmpty())
                <div class="ba-absent-box">
                    <div style="font-size:12.5px; font-weight:800; color:#9a3412; margin-bottom:6px;">
                        Peserta Tidak Hadir ({{ $tidakHadirList->count() }} Siswa — Otomatis dari Daftar Hadir)
                    </div>
                    <div style="display:flex; flex-wrap:wrap; gap:6px;">
                        @foreach($tidakHadirList as $abs)
                            <span style="display:inline-flex; align-items:center; gap:5px; font-size:12px; font-weight:600; background:#ffffff; border:1px solid #fdba74; color:#7c2d12; padding:4px 9px; border-radius:999px;">
                                <strong>#{{ $abs->nomor_ujian }}</strong> {{ $abs->nama }} ({{ ucfirst($abs->status) }})
                            </span>
                        @endforeach
                    </div>
                </div>
                @endif

                <form method="POST" action="{{ route('ujian.berita-acara.save', $ujian->id) }}" id="formBeritaAcara">
                    @csrf
                    <div class="ba-mobile-card">
                        <div class="ba-form-grid">
                            <div class="ba-field">
                                <label for="baTanggalInput">Tanggal Pelaksanaan</label>
                                <input type="date" id="baTanggalInput" name="tanggal_pelaksanaan" value="{{ $baTanggal }}" class="ba-input" required>
                            </div>

                            <div class="ba-field">
                                <label for="baSesiSelect">Jam Sesi Ujian</label>
                                <select id="baSesiSelect" name="ujian_sesi_jam_id" class="ba-select" onchange="applySesiJamToBeritaAcara(this)">
                                    <option value="">-- Pilih Jam Sesi (Opsional) --</option>
                                    @foreach($sesiJams as $sj)
                                        <option value="{{ $sj->id }}"
                                                data-mulai="{{ $sj->jam_mulai_formatted }}"
                                                data-selesai="{{ $sj->jam_selesai_formatted }}"
                                                {{ (string) $baSesiId === (string) $sj->id ? 'selected' : '' }}>
                                            {{ $sj->label_lengkap }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="ba-field">
                                <label for="baJamMulai">Jam Mulai</label>
                                <input type="time" id="baJamMulai" name="jam_mulai" value="{{ $baJamMulai }}" class="ba-input">
                            </div>

                            <div class="ba-field">
                                <label for="baJamSelesai">Jam Selesai</label>
                                <input type="time" id="baJamSelesai" name="jam_selesai" value="{{ $baJamSelesai }}" class="ba-input">
                            </div>

                            <div class="ba-field">
                                <label for="baRuangInput">Ruang Ujian</label>
                                <input type="text" id="baRuangInput" name="ruang" value="{{ $baRuang }}" class="ba-input" placeholder="Mis. Ruang 7B">
                            </div>

                            <div class="ba-field">
                                <label for="baLjkInput">Jumlah Lembar LJK Terkumpul</label>
                                <input type="number" id="baLjkInput" name="jumlah_ljk_terkumpul" value="{{ $baLjkCount }}" min="0" max="500" class="ba-input">
                            </div>

                            <div class="ba-field">
                                <label for="baPengawas1Select">Pengawas Ruang 1 (Pilih Guru)</label>
                                <select id="baPengawas1Select" name="pengawas_1_id" class="ba-select" onchange="syncPengawasName(this, 'baPengawas1Nama')">
                                    <option value="">-- Pilih Guru / Ketik Manual --</option>
                                    @foreach($gurus as $g)
                                        <option value="{{ $g->id }}" data-name="{{ $g->name }}" {{ (string) $baP1Id === (string) $g->id ? 'selected' : '' }}>
                                            {{ $g->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="ba-field">
                                <label for="baPengawas1Nama">Nama Tercetak Pengawas 1</label>
                                <input type="text" id="baPengawas1Nama" name="pengawas_1_nama" value="{{ $baP1Nama }}" class="ba-input" placeholder="Nama lengkap pengawas ruang 1">
                            </div>

                            <div class="ba-field">
                                <label for="baPengawas2Select">Pengawas Ruang 2 (Opsional)</label>
                                <select id="baPengawas2Select" name="pengawas_2_id" class="ba-select" onchange="syncPengawasName(this, 'baPengawas2Nama')">
                                    <option value="">-- Tidak Ada / Pilih Guru --</option>
                                    @foreach($gurus as $g)
                                        <option value="{{ $g->id }}" data-name="{{ $g->name }}" {{ (string) $baP2Id === (string) $g->id ? 'selected' : '' }}>
                                            {{ $g->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="ba-field">
                                <label for="baPengawas2Nama">Nama Tercetak Pengawas 2 (Opsional)</label>
                                <input type="text" id="baPengawas2Nama" name="pengawas_2_nama" value="{{ $baP2Nama }}" class="ba-input" placeholder="Kosongkan jika hanya 1 pengawas">
                            </div>
                        </div>

                        <div class="ba-field" style="margin-top:14px;">
                            <label for="baCatatanInput">Catatan Kejadian Selama Ujian</label>
                            <div class="ba-quick-chips">
                                <button type="button" class="ba-quick-chip" onclick="setBaCatatan('Pelaksanaan ujian berjalan dengan tertib, aman, dan lancar.')">Tertib &amp; Lancar</button>
                                <button type="button" class="ba-quick-chip" onclick="appendBaCatatan('Terdapat peserta yang mengikuti ujian susulan.')">+ Siswa Susulan</button>
                                <button type="button" class="ba-quick-chip" onclick="appendBaCatatan('Ada peserta yang hadir terlambat.')">+ Hadir Terlambat</button>
                                <button type="button" class="ba-quick-chip" onclick="appendBaCatatan('Sempat terjadi kendala teknis proyektor/listrik namun telah teratasi.')">+ Kendala Teknis</button>
                            </div>
                            <textarea id="baCatatanInput" name="catatan_kejadian" rows="4" class="ba-textarea">{{ $baCatatan }}</textarea>
                        </div>

                        <div class="ba-field" style="margin-top:12px;">
                            <label for="baStatusSelect">Status Berita Acara</label>
                            <select id="baStatusSelect" name="status" class="ba-select" style="max-width:240px;">
                                <option value="selesai" {{ $baStatus === 'selesai' ? 'selected' : '' }}>Selesai / Final</option>
                                <option value="draft" {{ $baStatus === 'draft' ? 'selected' : '' }}>Draft (Sementara)</option>
                            </select>
                        </div>

                        <div class="ba-desktop-submit-bar">
                            <a href="{{ route('ujian.cetak-berita-acara', ['ujian' => $ujian->id]) }}" target="_blank" class="btn btn-secondary" style="padding:9px 14px; font-size:13px; border-radius:9px; text-decoration:none;">
                                Cetak Berita Acara (A4)
                            </a>
                            <button type="submit" class="btn btn-primary" style="padding:9px 20px; font-size:13.5px; border-radius:9px; font-weight:700;">
                                Simpan Berita Acara
                            </button>
                        </div>
                    </div>
                </form>
            </div>
            @else
            <div style="text-align:center; padding:48px 20px; color:#64748b;">
                @if(!empty($filterKelasId) || !empty($filterMapelId))
                    <div style="font-weight:700; color:#334155; margin-bottom:6px;">Tidak ada ujian yang cocok dengan filter yang dipilih.</div>
                    <div style="font-size:13px; margin-bottom:14px;">Silakan ubah pilihan kelas/mapel atau reset filter untuk melihat semua ujian.</div>
                    <a href="{{ route('ujian.berita-acara', ['tab' => $activeTab]) }}" class="btn btn-secondary" style="font-size:12.5px; padding:7px 14px; text-decoration:none;">Reset Filter</a>
                @else
                    Belum ada data ujian yang tersedia. Silakan buat ujian terlebih dahulu pada menu <strong>Soal Ujian</strong>.
                @endif
            </div>
            @endif
        </div>
    </div>
</div>

{{-- STICKY MOBILE FLUTTER BOTTOM ACTION BAR (<= 768px) --}}
@if($ujian)
<div class="fl-mobile-bottom-bar" id="mobileBottomBar">
    <button type="button" class="fl-fab-secondary" onclick="openMobileSheet('printOptionsSheet')">
        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2">
            <polyline points="6 9 6 2 18 2 18 9"></polyline>
            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
            <rect x="6" y="14" width="12" height="8"></rect>
        </svg>
        <span>Cetak</span>
    </button>
    <button type="button" class="fl-fab-primary" id="mobilePrimarySaveBtn" onclick="submitActiveForm()">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4">
            <polyline points="20 6 9 17 4 12"></polyline>
        </svg>
        <span id="mobilePrimarySaveText">{{ $activeTab === 'berita_acara' ? 'Simpan Berita Acara' : 'Simpan Daftar Hadir' }}</span>
    </button>
</div>
@endif

{{-- MOBILE FLUTTER BOTTOM SHEET: PILIH UJIAN --}}
<div class="fl-sheet-backdrop" id="sheetBackdrop" onclick="closeAllMobileSheets()"></div>

<div class="fl-bottom-sheet" id="examPickerSheet">
    <div class="fl-sheet-handle"></div>
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
        <h3 style="margin:0; font-size:16px; font-weight:800; color:#0f172a;">Pilih Ujian</h3>
        <button type="button" onclick="closeAllMobileSheets()" style="border:none; background:none; font-size:22px; color:#64748b;">&times;</button>
    </div>
    <div class="ba-filter-grid" style="margin-bottom:8px;">
        <select id="mobFilterKelas" class="ba-select" onchange="filterMobileExamList()">
            <option value="">Semua Kelas</option>
            @foreach($kelasOptions as $kOpt)
                <option value="{{ $kOpt->id }}">Kelas {{ $kOpt->nama_kelas }}</option>
            @endforeach
        </select>
        <select id="mobFilterMapel" class="ba-select" onchange="filterMobileExamList()">
            <option value="">Semua Mapel</option>
            @foreach($mapelOptions as $mOpt)
                <option value="{{ $mOpt->id }}">{{ $mOpt->mata_pelajaran }}</option>
            @endforeach
        </select>
    </div>
    <input type="text" id="mobSearchExam" class="ba-input" oninput="filterMobileExamList()" placeholder="Cari mapel atau kelas..." style="margin-bottom:12px;">
    <div id="mobExamList">
        @foreach(($allUjians ?? $ujians) as $u)
            @php
                $mNama = $u->mapel?->mata_pelajaran ?? 'Mapel -';
                $kNama = $u->kelas?->nama_kelas ?? 'Kelas -';
            @endphp
            <a href="{{ route('ujian.berita-acara', ['ujian_id' => $u->id, 'tab' => $activeTab]) }}"
               class="fl-sheet-item {{ $ujian && $ujian->id === $u->id ? 'is-selected' : '' }}"
               data-kelas-id="{{ $u->kelas_id ?? '' }}"
               data-mapel-id="{{ $u->mapel_id ?? '' }}"
               data-search="{{ strtolower($mNama . ' ' . $u->nama_ujian . ' ' . $kNama) }}">
                <div style="min-width:0;">
                    <div style="font-size:14px; font-weight:800; color:#0f172a;">{{ $mNama }}</div>
                    <div style="font-size:12px; color:#64748b; margin-top:2px;">Kelas {{ $kNama }} &bull; {{ $u->nama_ujian }}</div>
                </div>
                <span style="font-size:11px; font-weight:700; padding:4px 9px; border-radius:999px; background:{{ $u->daftar_hadirs_count > 0 ? '#ecfdf5' : '#f1f5f9' }}; color:{{ $u->daftar_hadirs_count > 0 ? '#059669' : '#64748b' }}; flex-shrink:0;">
                    {{ $u->daftar_hadirs_count > 0 ? 'Terisi' : 'Belum' }}
                </span>
            </a>
        @endforeach
    </div>
</div>

{{-- MOBILE FLUTTER BOTTOM SHEET: OPSI CETAK A4 --}}
@if($ujian)
<div class="fl-bottom-sheet" id="printOptionsSheet">
    <div class="fl-sheet-handle"></div>
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
        <h3 style="margin:0; font-size:16px; font-weight:800; color:#0f172a;">Cetak Berkas Ujian (A4)</h3>
        <button type="button" onclick="closeAllMobileSheets()" style="border:none; background:none; font-size:22px; color:#64748b;">&times;</button>
    </div>
    <a href="{{ route('ujian.cetak-daftar-hadir', ['ujian' => $ujian->id, 'mode' => 'terisi']) }}" target="_blank" class="fl-sheet-item">
        <div>
            <div style="font-size:14px; font-weight:700;">Cetak Daftar Hadir (Status Terisi)</div>
            <div style="font-size:12px; color:#64748b;">Menampilkan rekap Hadir/Sakit/Izin/Alpa yang sudah diinput</div>
        </div>
        <span style="color:#0052FF; font-weight:800;">&rarr;</span>
    </a>
    <a href="{{ route('ujian.cetak-daftar-hadir', ['ujian' => $ujian->id, 'mode' => 'blanko']) }}" target="_blank" class="fl-sheet-item">
        <div>
            <div style="font-size:14px; font-weight:700;">Cetak Blanko Daftar Hadir (TTD)</div>
            <div style="font-size:12px; color:#64748b;">Kolom tanda tangan zig-zag untuk tanda tangan siswa</div>
        </div>
        <span style="color:#0052FF; font-weight:800;">&rarr;</span>
    </a>
    <a href="{{ route('ujian.cetak-berita-acara', ['ujian' => $ujian->id]) }}" target="_blank" class="fl-sheet-item">
        <div>
            <div style="font-size:14px; font-weight:700;">Cetak Berita Acara Saja</div>
            <div style="font-size:12px; color:#64748b;">1 halaman A4 resmi berkop lembaga</div>
        </div>
        <span style="color:#0052FF; font-weight:800;">&rarr;</span>
    </a>
    <a href="{{ route('ujian.cetak-berita-acara', ['ujian' => $ujian->id, 'paket' => 1, 'mode' => $hasSavedDaftarHadir ? 'terisi' : 'blanko']) }}" target="_blank" class="fl-sheet-item is-selected">
        <div>
            <div style="font-size:14px; font-weight:800; color:#0052FF;">Cetak Paket (Berita Acara + Daftar Hadir)</div>
            <div style="font-size:12px; color:#475569;">Sekali cetak untuk seluruh berkas ruang ujian</div>
        </div>
        <span style="color:#0052FF; font-weight:800;">&rarr;</span>
    </a>
</div>
@endif

<script>
    let currentBaTab = @json($activeTab);

    function switchBaTab(tab) {
        currentBaTab = tab;
        const isBa = (tab === 'berita_acara');
        const pDh = document.getElementById('paneDaftarHadir');
        const pBa = document.getElementById('paneBeritaAcara');
        if (pDh) pDh.style.display = isBa ? 'none' : 'block';
        if (pBa) pBa.style.display = isBa ? 'block' : 'none';

        document.getElementById('tabBtnDaftarHadir')?.classList.toggle('active', !isBa);
        document.getElementById('tabBtnBeritaAcara')?.classList.toggle('active', isBa);

        const hiddenTab = document.getElementById('baSelectTabHidden');
        if (hiddenTab) hiddenTab.value = tab;

        const mobileText = document.getElementById('mobilePrimarySaveText');
        if (mobileText) {
            mobileText.textContent = isBa ? 'Simpan Berita Acara' : 'Simpan Daftar Hadir';
        }
    }

    function submitActiveForm() {
        const formId = currentBaTab === 'berita_acara' ? 'formBeritaAcara' : 'formDaftarHadir';
        const form = document.getElementById(formId);
        if (form) form.submit();
    }

    function recalcLiveCounts() {
        const totals = { hadir: 0, sakit: 0, izin: 0, alpa: 0 };
        document.querySelectorAll('#dhStudentList .fl-student-row').forEach(row => {
            const st = row.getAttribute('data-status') || 'hadir';
            if (totals[st] !== undefined) totals[st]++;
        });
        const map = { statHadir: totals.hadir, statSakit: totals.sakit, statIzin: totals.izin, statAlpa: totals.alpa };
        Object.keys(map).forEach(id => {
            const el = document.getElementById(id);
            if (el) el.textContent = map[id];
        });
    }

    function onStatusChanged(radio) {
        const row = radio.closest('.fl-student-row');
        if (!row) return;
        const val = radio.value;
        row.setAttribute('data-status', val);

        const ketWrap = row.querySelector('.fl-ket-wrap');
        const ketInput = ketWrap ? ketWrap.querySelector('input') : null;
        if (ketWrap) {
            if (val === 'hadir' && (!ketInput || ketInput.value.trim() === '')) {
                ketWrap.classList.add('hide-on-hadir');
            } else {
                ketWrap.classList.remove('hide-on-hadir');
            }
        }
        recalcLiveCounts();
    }

    function markAllHadir() {
        document.querySelectorAll('#dhStudentList input[type="radio"][value="hadir"]').forEach(r => {
            r.checked = true;
            onStatusChanged(r);
        });
    }

    function filterSiswaRows() {
        const q = (document.getElementById('dhSearchSiswa')?.value || '').trim().toLowerCase();
        document.querySelectorAll('#dhStudentList .fl-student-row').forEach(row => {
            const hay = row.getAttribute('data-search') || '';
            row.style.display = (!q || hay.includes(q)) ? '' : 'none';
        });
    }

    function onBaFilterChanged() {
        const sel = document.getElementById('baUjianSelect');
        if (sel) sel.disabled = true;
        document.getElementById('baSelectForm')?.submit();
    }

    const activeBaUjianId = @json($ujian?->id ? (string) $ujian->id : '');

    function filterBaUjians() {
        const q = (document.getElementById('baSearchUjian')?.value || '').trim().toLowerCase();
        const sel = document.getElementById('baUjianSelect');
        const placeholder = document.getElementById('baSearchPlaceholder');
        if (!sel) return;

        let visible = 0;
        let selVisible = false;

        sel.querySelectorAll('optgroup').forEach(g => {
            let gCount = 0;
            g.querySelectorAll('option').forEach(o => {
                const ok = !q || (o.getAttribute('data-search') || '').includes(q);
                o.hidden = !ok;
                o.disabled = !ok;
                if (ok) {
                    gCount++;
                    visible++;
                    if (o.value === activeBaUjianId && activeBaUjianId !== '') {
                        if (q === '') o.selected = true;
                        if (o.selected) selVisible = true;
                    } else if (o.selected) {
                        selVisible = true;
                    }
                }
            });
            g.hidden = (gCount === 0);
        });

        const badge = document.getElementById('baCountBadge');
        if (badge) badge.textContent = visible + ' Ujian';

        if (placeholder) {
            if (!selVisible && q !== '') {
                placeholder.hidden = false;
                placeholder.textContent = visible > 0
                    ? `-- Pilih (${visible} ujian cocok) --`
                    : '-- Tidak ada ujian cocok --';
                placeholder.selected = true;
            } else {
                placeholder.hidden = true;
            }
        }
        sel.dispatchEvent(new Event('fi-select:sync'));
    }

    function onBaSearchKeydown(e) {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        const sel = document.getElementById('baUjianSelect');
        if (!sel) return;
        const firstVisible = Array.from(sel.querySelectorAll('optgroup option')).find(o => !o.hidden && !o.disabled && o.value);
        if (firstVisible) {
            firstVisible.selected = true;
            document.getElementById('baSelectForm')?.submit();
        }
    }

    function filterMobileExamList() {
        const kVal = (document.getElementById('mobFilterKelas')?.value || '').trim();
        const mVal = (document.getElementById('mobFilterMapel')?.value || '').trim();
        const q = (document.getElementById('mobSearchExam')?.value || '').trim().toLowerCase();
        document.querySelectorAll('#mobExamList .fl-sheet-item').forEach(item => {
            const ok = (!kVal || item.getAttribute('data-kelas-id') === kVal)
                && (!mVal || item.getAttribute('data-mapel-id') === mVal)
                && (!q || (item.getAttribute('data-search') || '').includes(q));
            item.style.display = ok ? 'flex' : 'none';
        });
    }

    function applySesiJamToBeritaAcara(selectEl) {
        const opt = selectEl.options[selectEl.selectedIndex];
        if (!opt) return;
        const mulai = opt.getAttribute('data-mulai');
        const selesai = opt.getAttribute('data-selesai');
        if (mulai) document.getElementById('baJamMulai').value = mulai;
        if (selesai) document.getElementById('baJamSelesai').value = selesai;
    }

    function syncPengawasName(selectEl, targetInputId) {
        const opt = selectEl.options[selectEl.selectedIndex];
        const name = opt ? (opt.getAttribute('data-name') || '') : '';
        if (name) {
            const inp = document.getElementById(targetInputId);
            if (inp) inp.value = name;
        }
    }

    function setBaCatatan(text) {
        const ta = document.getElementById('baCatatanInput');
        if (ta) ta.value = text;
    }

    function appendBaCatatan(text) {
        const ta = document.getElementById('baCatatanInput');
        if (!ta) return;
        const cur = ta.value.trim();
        ta.value = cur === '' ? text : (cur + '\n' + text);
    }

    function openMobileSheet(sheetId) {
        closeAllMobileSheets();
        document.getElementById('sheetBackdrop')?.classList.add('open');
        document.getElementById(sheetId)?.classList.add('open');
    }

    function closeAllMobileSheets() {
        if (window.closeAllFiSelects) window.closeAllFiSelects();
        document.getElementById('sheetBackdrop')?.classList.remove('open');
        document.querySelectorAll('.fl-bottom-sheet.open').forEach(el => el.classList.remove('open'));
    }
</script>
@endsection
