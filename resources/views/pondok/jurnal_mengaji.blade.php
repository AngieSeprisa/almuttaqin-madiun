@extends('layouts.app')

@section('title', 'Jurnal Mengaji Pondok')

@section('header-actions')
@if(!auth()->check() || auth()->user()->canDo('jurnal_mengaji', 'create'))
<button type="button" class="btn btn-primary" data-modal-target="modalTambahJurnalMengaji" style="display:inline-flex; align-items:center; gap:6px;">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px;">
        <line x1="12" y1="5" x2="12" y2="19"></line>
        <line x1="5" y1="12" x2="19" y2="12"></line>
    </svg>
    <span>Input Jurnal Mengaji</span>
</button>
@endif
@endsection

@push('styles')
<style>
    .jm-stats-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 12px;
    }

    @media (max-width: 768px) {
        .jm-stats-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 8px;
        }
    }

    .jm-stat-card {
        background: var(--card-bg, #ffffff);
        border: 1px solid var(--border-light, #e2e8f0);
        border-radius: 14px;
        padding: 13px 16px;
        display: flex;
        flex-direction: column;
        gap: 3px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }

    .jm-stat-lbl {
        font-size: 12px;
        font-weight: 600;
        color: #64748b;
    }

    .jm-stat-val {
        font-size: 22px;
        font-weight: 800;
        line-height: 1.2;
        color: var(--text-primary, #0f172a);
    }

    .jm-stat-sub {
        font-size: 11px;
        color: #94a3b8;
    }

    .jm-indikator-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 11px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }

    .jm-indikator-badge.status-tercapai {
        background: #ecfdf5;
        color: #047857;
        border: 1px solid #a7f3d0;
    }

    .jm-indikator-badge.status-kurang {
        background: #fffbeb;
        color: #b45309;
        border: 1px solid #fde68a;
    }

    .jm-indikator-badge.status-terlampaui {
        background: #eef2ff;
        color: #4338ca;
        border: 1px solid #c7d2fe;
    }

    .dark-mode .jm-indikator-badge.status-tercapai {
        background: rgba(16, 185, 129, 0.18);
        color: #34d399;
        border-color: rgba(16, 185, 129, 0.35);
    }

    .dark-mode .jm-indikator-badge.status-kurang {
        background: rgba(245, 158, 11, 0.18);
        color: #fbbf24;
        border-color: rgba(245, 158, 11, 0.35);
    }

    .dark-mode .jm-indikator-badge.status-terlampaui {
        background: rgba(99, 102, 241, 0.2);
        color: #a5b4fc;
        border-color: rgba(99, 102, 241, 0.35);
    }

    .jm-target-card {
        padding: 13px 16px;
        border-radius: 14px;
        background: linear-gradient(135deg, #f8fafc 0%, #eff6ff 100%);
        border: 1px solid #bfdbfe;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .dark-mode .jm-target-card {
        background: rgba(30, 41, 59, 0.8);
        border-color: #334155;
    }

    .jm-target-card-top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
    }

    .jm-target-card-meta {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
        font-size: 11px;
        font-weight: 700;
        color: #2563eb;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }

    .dark-mode .jm-target-card-meta {
        color: #60a5fa;
    }

    .jm-target-card-title {
        font-size: 15px;
        font-weight: 800;
        color: var(--text-primary, #0f172a);
        line-height: 1.35;
        margin-top: 3px;
    }

    .jm-target-card-sub {
        font-size: 12px;
        color: #64748b;
        font-weight: 500;
        margin-top: 2px;
    }

    .dark-mode .jm-target-card-sub {
        color: #94a3b8;
    }

    .jm-target-switch-pills {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
        padding-top: 6px;
        border-top: 1px dashed rgba(59, 130, 246, 0.25);
    }

    .jm-target-pill-btn {
        border: 1px solid #bfdbfe;
        background: #ffffff;
        color: #1e40af;
        border-radius: 999px;
        padding: 3px 10px;
        font-size: 11.5px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .jm-target-pill-btn.active {
        background: #2563eb;
        border-color: #2563eb;
        color: #ffffff;
    }

    .dark-mode .jm-target-pill-btn {
        background: #0f172a;
        border-color: #334155;
        color: #93c5fd;
    }

    .dark-mode .jm-target-pill-btn.active {
        background: #2563eb;
        border-color: #3b82f6;
        color: #ffffff;
    }

    .app-modal .modal-body {
        overflow-x: hidden;
    }

    .app-modal .modal-body > * {
        flex-shrink: 0;
        min-width: 0;
        max-width: 100%;
    }

    .app-modal .form-group {
        min-width: 0;
    }

    .app-modal .fi-select-wrap,
    .app-modal .fi-select-btn,
    .app-modal .form-control,
    .app-modal .form-select {
        max-width: 100%;
        min-width: 0;
    }

    .jm-grid-3 {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px;
    }

    .jm-grid-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .jm-quran-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .jm-surat-pair {
        display: grid;
        grid-template-columns: minmax(0, 1.55fr) minmax(68px, 0.85fr);
        gap: 8px;
        min-width: 0;
    }

    .jm-hadist-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .jm-absensi-tools {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .jm-absensi-search-input {
        height: 26px;
        width: 145px;
        font-size: 11.5px;
        padding: 0 8px;
    }

    .jm-absensi-box {
        border: 1px solid #bfdbfe;
        border-radius: 12px;
        background: var(--card-bg, #ffffff);
        flex-shrink: 0;
        display: flex;
        flex-direction: column;
    }

    .dark-mode .jm-absensi-box {
        border-color: #334155;
    }

    .jm-absensi-header {
        padding: 10px 14px;
        background: var(--bg-card-header, #f8fafc);
        border-bottom: 1px solid var(--border-light, #e2e8f0);
        border-radius: 12px 12px 0 0;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .jm-absensi-header-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        flex-wrap: wrap;
    }

    .jm-absensi-counters {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
    }

    .jm-abs-stat-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
    }

    .jm-absensi-list {
        min-height: 120px;
        max-height: 240px;
        overflow-y: auto;
        overflow-x: hidden;
        border-radius: 0 0 12px 12px;
    }

    @media (max-width: 640px) {
        .app-modal .modal-dialog {
            width: calc(100vw - 16px) !important;
            max-width: calc(100vw - 16px) !important;
            margin: 8px auto !important;
        }

        .app-modal .modal-header {
            padding: 12px 14px;
        }

        .app-modal .modal-title {
            font-size: 15px;
        }

        .app-modal .modal-body {
            padding: 12px 14px !important;
            gap: 11px !important;
            max-height: 78vh !important;
        }

        .app-modal .modal-footer {
            padding: 10px 14px;
            gap: 8px;
        }

        .jm-target-card {
            padding: 10px 12px;
            gap: 6px;
        }

        .jm-target-card-top {
            gap: 8px;
        }

        .jm-target-card-title {
            font-size: 13.5px;
        }

        .jm-target-card-sub {
            font-size: 11.5px;
        }

        .jm-indikator-badge {
            padding: 3px 9px;
            font-size: 11px;
        }

        .jm-grid-3 {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }

        .jm-grid-3 > .form-group:nth-child(3) {
            grid-column: 1 / -1;
        }

        .jm-grid-2 {
            grid-template-columns: minmax(0, 1fr);
            gap: 8px;
        }

        .jm-quran-grid {
            grid-template-columns: minmax(0, 1fr);
            gap: 8px;
        }

        .jm-surat-pair {
            grid-template-columns: minmax(0, 1.6fr) minmax(64px, 0.8fr);
            gap: 8px;
        }

        .jm-hadist-grid {
            gap: 8px;
        }

        .jm-absensi-header {
            padding: 9px 11px;
            gap: 6px;
        }

        .jm-absensi-tools {
            width: 100%;
        }

        .jm-absensi-search-input {
            flex: 1;
            width: auto;
            min-width: 0;
        }

        .jm-abs-stat-pill {
            padding: 1px 6px;
            font-size: 10.5px;
        }

        .jm-absensi-row {
            padding: 7px 10px;
            gap: 6px;
        }

        .jm-status-pills {
            gap: 3px;
        }

        .jm-pill-btn {
            min-width: 24px;
            height: 24px;
            padding: 0 5px;
            font-size: 11px;
            border-radius: 6px;
        }
    }

    .jm-absensi-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 8px 14px;
        border-bottom: 1px solid var(--border-light, #f1f5f9);
        content-visibility: auto;
        contain-intrinsic-size: auto 48px;
    }

    .jm-absensi-row:last-child {
        border-bottom: none;
    }

    .jm-status-pills {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        flex-shrink: 0;
    }

    .jm-pill-label {
        position: relative;
        cursor: pointer;
        user-select: none;
    }

    .jm-pill-label input[type="radio"] {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }

    .jm-pill-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 28px;
        height: 26px;
        padding: 0 7px;
        border-radius: 7px;
        font-size: 11.5px;
        font-weight: 700;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #475569;
    }

    .dark-mode .jm-pill-btn {
        background: #1e293b;
        border-color: #334155;
        color: #cbd5e1;
    }

    .jm-pill-label input[value="hadir"]:checked + .jm-pill-btn {
        background: #10b981;
        border-color: #059669;
        color: #ffffff;
    }

    .jm-pill-label input[value="terlambat"]:checked + .jm-pill-btn {
        background: #0ea5e9;
        border-color: #0284c7;
        color: #ffffff;
    }

    .jm-pill-label input[value="izin"]:checked + .jm-pill-btn {
        background: #3b82f6;
        border-color: #2563eb;
        color: #ffffff;
    }

    .jm-pill-label input[value="sakit"]:checked + .jm-pill-btn {
        background: #f59e0b;
        border-color: #d97706;
        color: #ffffff;
    }

    .jm-pill-label input[value="alpa"]:checked + .jm-pill-btn {
        background: #ef4444;
        border-color: #dc2626;
        color: #ffffff;
    }

    /* ===== Opsi Lanjut Materi Berikutnya (toggle switch) ===== */
    .jm-next-box {
        border: 1px solid var(--border-light, #e2e8f0);
        border-radius: 10px;
        background: var(--bg-card, #ffffff);
        overflow: visible;
        position: relative;
        transition: border-color .15s ease, box-shadow .15s ease;
    }

    .jm-next-box.is-active {
        border-color: #bfdbfe;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, .06);
    }

    .jm-next-toggle {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 10px 12px;
        margin: 0;
        cursor: pointer;
        user-select: none;
    }

    .jm-next-toggle-title {
        font-size: 13px;
        font-weight: 600;
        color: var(--text-primary, #0f172a);
        min-width: 0;
    }

    .jm-switch {
        position: relative;
        flex-shrink: 0;
        width: 36px;
        height: 20px;
    }

    .jm-switch input {
        position: absolute;
        opacity: 0;
        width: 0;
        height: 0;
    }

    .jm-switch-track {
        position: absolute;
        inset: 0;
        border-radius: 999px;
        background: #e2e8f0;
        transition: background .18s ease;
    }

    .jm-switch-track::after {
        content: '';
        position: absolute;
        top: 2px;
        left: 2px;
        width: 16px;
        height: 16px;
        border-radius: 50%;
        background: #ffffff;
        box-shadow: 0 1px 2px rgba(15, 23, 42, .2);
        transition: transform .18s ease;
    }

    .jm-switch input:checked + .jm-switch-track {
        background: #2563eb;
    }

    .jm-switch input:checked + .jm-switch-track::after {
        transform: translateX(16px);
    }

    .jm-switch input:focus-visible + .jm-switch-track {
        box-shadow: 0 0 0 3px rgba(37, 99, 235, .25);
    }

    .jm-next-body {
        display: none;
        flex-direction: column;
        gap: 10px;
        padding: 12px;
        border-top: 1px solid var(--border-light, #e2e8f0);
        background: var(--bg-card-header, #f8fafc);
        border-radius: 0 0 10px 10px;
    }

    .jm-next-body .fi-select-wrap.is-open {
        z-index: 1060;
    }

    @media (max-width: 640px) {
        .jm-next-toggle {
            padding: 10px;
            gap: 10px;
        }

        .jm-next-body {
            padding: 10px;
        }

        .jm-next-body .jm-hadist-grid {
            gap: 8px;
        }

        .app-modal .fi-select-popover {
            max-height: 240px;
        }

        .app-modal .fi-select-options-list {
            max-height: 190px;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
        }

        .app-modal .fi-select-option {
            min-height: 40px;
            padding-top: 9px;
            padding-bottom: 9px;
            font-size: 13px;
        }

        .app-modal .fi-select-option-label {
            white-space: normal;
            word-break: break-word;
            line-height: 1.35;
        }

        .app-modal .fi-select-search-input {
            font-size: 14px;
        }
    }

    .dark-mode .jm-switch-track {
        background: #334155;
    }

    .dark-mode .jm-next-box.is-active {
        border-color: #1e40af;
    }

    .jm-khatam-badge {
        display: inline-flex;
        align-items: center;
        padding: 1px 8px;
        border-radius: 999px;
        font-size: 10.5px;
        font-weight: 700;
        letter-spacing: .02em;
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
    }
</style>
@endpush

@section('content')
@php
    $hariIndo = [
        'Sunday'    => 'Minggu',
        'Monday'    => 'Senin',
        'Tuesday'   => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday'  => 'Kamis',
        'Friday'    => 'Jumat',
        'Saturday'  => 'Sabtu',
    ];
    $currentRoute = route('pondok.jurnal.index');
@endphp

<div style="display:flex; flex-direction:column; gap:16px; width:100%;">

    @if(session('success'))
    <div class="alert-banner alert-success">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:20px;height:20px;flex-shrink:0;">
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
            <polyline points="22 4 12 14.01 9 11.01"></polyline>
        </svg>
        <div>{{ session('success') }}</div>
    </div>
    @endif

    @if(session('error'))
    <div class="alert-banner alert-error">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:20px;height:20px;flex-shrink:0;">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
        </svg>
        <div>{{ session('error') }}</div>
    </div>
    @endif

    {{-- Kartu Ringkasan Indikator Ketercapaian --}}
    <div class="jm-stats-grid">
        <div class="jm-stat-card">
            <span class="jm-stat-lbl">Total Jurnal Kelas</span>
            <span class="jm-stat-val">{{ $stats['total'] }}</span>
            <span class="jm-stat-sub">Pencapaian & absensi tercatat</span>
        </div>
        <div class="jm-stat-card">
            <span class="jm-stat-lbl" style="color:#047857;">Indikator: Tercapai</span>
            <span class="jm-stat-val" style="color:#047857;">{{ $stats['tercapai'] }}</span>
            <span class="jm-stat-sub">Sesuai target materi</span>
        </div>
        <div class="jm-stat-card">
            <span class="jm-stat-lbl" style="color:#b45309;">Indikator: Kurang</span>
            <span class="jm-stat-val" style="color:#b45309;">{{ $stats['kurang'] }}</span>
            <span class="jm-stat-sub">Di bawah target materi</span>
        </div>
        <div class="jm-stat-card">
            <span class="jm-stat-lbl" style="color:#4338ca;">Indikator: Terlampaui</span>
            <span class="jm-stat-val" style="color:#4338ca;">{{ $stats['terlampaui'] }}</span>
            <span class="jm-stat-sub">Melebihi target materi</span>
        </div>
    </div>

    {{-- Filter Docked untuk Untitled UI Table Enhancer --}}
    <div class="filter-card" style="padding:14px 16px;">
        <form action="{{ $currentRoute }}" method="GET" style="display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap;">
            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                <input type="date" name="tanggal" value="{{ request('tanggal') }}" class="form-control" style="width:auto; height:36px; font-size:13px;" onchange="this.form.submit()" aria-label="Tanggal">

                <select name="kelas_pengajian_id" class="form-select" style="width:auto; min-width:175px; height:36px; font-size:13px;" onchange="this.form.submit()" aria-label="Kelas Pengajian">
                    <option value="">Semua Kelas</option>
                    @foreach($kelasList as $kls)
                        <option value="{{ $kls->id }}" {{ (string) request('kelas_pengajian_id') === (string) $kls->id ? 'selected' : '' }}>
                            {{ $kls->nama_kelas }}
                        </option>
                    @endforeach
                </select>

                <select name="status_ketercapaian" class="form-select" style="width:auto; min-width:165px; height:36px; font-size:13px;" onchange="this.form.submit()" aria-label="Indikator Ketercapaian">
                    <option value="">Semua Indikator</option>
                    <option value="tercapai" {{ request('status_ketercapaian') === 'tercapai' ? 'selected' : '' }}>Tercapai</option>
                    <option value="kurang" {{ request('status_ketercapaian') === 'kurang' ? 'selected' : '' }}>Kurang</option>
                    <option value="terlampaui" {{ request('status_ketercapaian') === 'terlampaui' ? 'selected' : '' }}>Terlampaui</option>
                </select>

                <select name="kategori" class="form-select" style="width:auto; min-width:140px; height:36px; font-size:13px;" onchange="this.form.submit()" aria-label="Kategori Materi">
                    <option value="">Semua Kategori</option>
                    <option value="al_quran" {{ request('kategori') === 'al_quran' ? 'selected' : '' }}>Al-Qur'an</option>
                    <option value="al_hadist" {{ request('kategori') === 'al_hadist' ? 'selected' : '' }}>Al-Hadist</option>
                </select>

                @if(request()->hasAny(['tanggal', 'kelas_pengajian_id', 'status_ketercapaian', 'kategori', 'search']))
                    <a href="{{ $currentRoute }}" class="btn btn-secondary" style="height:36px; padding:0 12px; display:inline-flex; align-items:center;">Reset</a>
                @endif
            </div>

            <div style="display:flex; align-items:center; gap:8px;">
                <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari kelas, materi, pengajar..." style="height:36px; font-size:13px; width:220px;">
                <button type="submit" class="btn btn-primary" style="height:36px; padding:0 12px;">Cari</button>
            </div>
        </form>
    </div>

    {{-- Tabel Pencapaian & Absensi Pengajian Per Kelas (Custom Blade Tailwind Table - Untitled UI Style) --}}
    <div class="table-card">
        <div class="table-wrapper">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th style="width:50px; text-align:center;">No</th>
                        <th>Tanggal & Pengajar</th>
                        <th>Kelas Pengajian</th>
                        <th>Materi Pondok</th>
                        <th>Target Materi</th>
                        <th>Pencapaian Kelas</th>
                        <th style="text-align:center;">Indikator Ketercapaian</th>
                        <th style="text-align:center;">Kehadiran Santri</th>
                        <th>Catatan</th>
                        <th style="width:105px; text-align:center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($jurnals as $idx => $item)
                    @php
                        $dt = \Carbon\Carbon::parse($item->tanggal);
                        $hari = $hariIndo[$dt->format('l')] ?? $dt->format('l');
                        $hadirTotal = (int) $item->total_hadir + (int) $item->total_terlambat;
                        $santriTotal = (int) $item->total_santri;
                        $isLengkap = $santriTotal > 0 && $hadirTotal >= $santriTotal;
                    @endphp
                    <tr>
                        <td style="text-align:center; font-weight:600; color:var(--text-secondary);">{{ $idx + 1 }}</td>
                        <td>
                            <div style="font-weight:700; color:var(--text-primary);">{{ $hari }}, {{ $dt->format('d/m/Y') }}</div>
                            <div style="display:flex; align-items:center; gap:6px; margin-top:2px; flex-wrap:wrap;">
                                <span style="font-size:11px; font-weight:600; color:#2563eb; background:#eff6ff; padding:1px 7px; border-radius:999px;">
                                    {{ $item->sesi_label }}
                                </span>
                                <span style="font-size:12px; color:var(--text-secondary);">{{ $item->nama_pengajar ?: '-' }}</span>
                            </div>
                        </td>
                        <td>
                            <span class="badge-lembaga" style="background:rgba(37, 99, 235, 0.1); color:#1d4ed8; font-weight:700;">
                                {{ $item->kelasPengajian?->nama_kelas ?? '-' }}
                            </span>
                        </td>
                        <td>
                            <div style="font-weight:700; color:var(--text-primary);">{{ $item->materi?->nama_materi ?? '-' }}</div>
                            <span style="font-size:11.5px; font-weight:600; color:{{ $item->materi?->isAlHadist() ? '#1d4ed8' : '#047857' }};">
                                {{ $item->materi?->kategori_label ?? "Al-Qur'an" }}
                            </span>
                            @if($item->is_khatam && $item->lanjutanMateri)
                                <div style="font-size:11.5px; font-weight:600; color:#475569; margin-top:3px;">
                                    Lanjut: <span style="color:#2563eb; font-weight:700;">{{ $item->lanjutanMateri->nama_materi }}</span>
                                </div>
                            @endif
                        </td>
                        <td>
                            <span style="font-size:12.5px; font-weight:600; color:var(--text-secondary);">
                                {{ $item->target_label }}
                            </span>
                        </td>
                        <td>
                            @if($item->is_khatam)
                                <div style="margin-bottom:4px;">
                                    <span class="jm-khatam-badge">Khatam</span>
                                </div>
                            @endif
                            <span style="font-size:13px; font-weight:700; color:var(--text-primary); line-height:1.4;">
                                {{ $item->capaian_label }}
                            </span>
                        </td>
                        <td style="text-align:center;">
                            <div style="display:flex; flex-direction:column; align-items:center; gap:3px;">
                                <span class="jm-indikator-badge status-{{ $item->status_ketercapaian }}">
                                    @if($item->status_ketercapaian === 'tercapai')
                                        ✓ Tercapai
                                    @elseif($item->status_ketercapaian === 'terlampaui')
                                        ↑ Terlampaui
                                    @else
                                        ! Kurang
                                    @endif
                                </span>
                                <span style="font-size:11px; color:var(--text-secondary); font-weight:600;">
                                    {{ $item->selisih_label }}
                                </span>
                            </div>
                        </td>
                        <td style="text-align:center;">
                            @if($santriTotal > 0)
                                <button type="button" onclick="openModalAndScrollAbsensi('{{ $item->id }}')" style="background:none; border:none; padding:0; cursor:pointer; display:inline-flex; flex-direction:column; align-items:center; gap:3px;" title="Klik untuk melihat / edit absensi santri">
                                    <span style="display:inline-flex; align-items:center; gap:4px; padding:3px 10px; border-radius:999px; font-size:12px; font-weight:700; {{ $isLengkap ? 'background:#ecfdf5; color:#047857; border:1px solid #a7f3d0;' : 'background:#fffbeb; color:#b45309; border:1px solid #fde68a;' }}">
                                        {{ $isLengkap ? '✓ ' . $hadirTotal . '/' . $santriTotal : 'H: ' . $hadirTotal . '/' . $santriTotal }}
                                    </span>
                                    @if(!$isLengkap)
                                        <span style="font-size:10.5px; color:var(--text-secondary); font-weight:600;">
                                            I:{{ (int) $item->total_izin }} S:{{ (int) $item->total_sakit }} A:{{ (int) $item->total_alpa }}
                                        </span>
                                    @endif
                                </button>
                            @else
                                <button type="button" onclick="openModalAndScrollAbsensi('{{ $item->id }}')" class="btn btn-sm btn-secondary" style="height:26px; padding:0 10px; font-size:11.5px; font-weight:600; color:#2563eb; border-color:#bfdbfe; background:#eff6ff;">
                                    Isi Absensi
                                </button>
                            @endif
                        </td>
                        <td style="font-size:12px; color:var(--text-secondary);">
                            {{ $item->catatan ?: '-' }}
                        </td>
                        <td style="text-align:center;">
                            <div class="action-btn-group" style="justify-content:center;">
                                @if(!auth()->check() || auth()->user()->canDo('jurnal_mengaji', 'edit'))
                                <button type="button" class="action-btn action-btn-edit" onclick="openEditJurnalModal({{ (int) $item->id }}, false)" title="Edit Jurnal & Absensi">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                    </svg>
                                </button>
                                @endif
                                @if(!auth()->check() || auth()->user()->canDo('jurnal_mengaji', 'delete'))
                                <button type="button" class="action-btn action-btn-delete" onclick="openDeleteJurnalModal({{ (int) $item->id }})" title="Hapus Jurnal">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <polyline points="3 6 5 6 21 6"></polyline>
                                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                    </svg>
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" style="text-align:center; padding:44px 16px; color:var(--text-secondary);">
                            <div style="display:flex; flex-direction:column; align-items:center; gap:8px;">
                                <span style="font-size:14px; font-weight:600;">Belum ada data jurnal mengaji yang dicatat</span>
                                <span style="font-size:12.5px;">Catat pencapaian pengajian dan absensi santri per kelas untuk memantau ketercapaian materi.</span>
                                @if(!auth()->check() || auth()->user()->canDo('jurnal_mengaji', 'create'))
                                <button type="button" class="btn btn-sm btn-primary" data-modal-target="modalTambahJurnalMengaji" style="margin-top:4px;">
                                    + Input Jurnal Mengaji Pertama
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

{{-- MODAL INPUT JURNAL MENGAJI + ABSENSI SANTRI --}}
<div class="app-modal" id="modalTambahJurnalMengaji" role="dialog" aria-modal="true">
    <div class="modal-dialog" style="max-width:650px;">
        <form action="{{ route('pondok.jurnal.store') }}" method="POST">
            @csrf
            <div class="modal-header">
                <h3 class="modal-title">Input Jurnal & Absensi Pengajian</h3>
                <button type="button" class="modal-close-btn" data-modal-close aria-label="Tutup">&times;</button>
            </div>

            <div class="modal-body" style="text-align:left; display:flex; flex-direction:column; gap:14px; max-height:76vh; overflow-y:auto;">
                {{-- KARTU TARGET PENGAJIAN DI BAGIAN ATAS FORM (SINKRON OTOMATIS KETIKA KELAS DIPILIH) --}}
                <div class="jm-target-card" id="jm_add_target_card">
                    <input type="hidden" name="target_pengajian_id" id="jm_add_target_ref" value="{{ old('target_pengajian_id', request('target_id')) }}">
                    <input type="hidden" name="target_surat_nomor" id="jm_add_target_surat" value="{{ old('target_surat_nomor') }}">
                    <input type="hidden" name="target_ayat" id="jm_add_target_ayat" value="{{ old('target_ayat') }}">
                    <input type="hidden" name="target_surat_akhir_nomor" id="jm_add_target_surat_akhir" value="{{ old('target_surat_akhir_nomor') }}">
                    <input type="hidden" name="target_ayat_akhir" id="jm_add_target_ayat_akhir" value="{{ old('target_ayat_akhir') }}">
                    <input type="hidden" name="target_halaman" id="jm_add_target_hal" value="{{ old('target_halaman') }}">
                    <input type="hidden" name="target_baris" id="jm_add_target_baris" value="{{ old('target_baris') }}">
                    <input type="hidden" name="target_halaman_awal" id="jm_add_target_hal_awal" value="{{ old('target_halaman_awal') }}">
                    <input type="hidden" name="target_baris_awal" id="jm_add_target_baris_awal" value="{{ old('target_baris_awal') }}">
                    <input type="hidden" name="target_halaman_akhir" id="jm_add_target_hal_akhir" value="{{ old('target_halaman_akhir') }}">
                    <input type="hidden" name="target_baris_akhir" id="jm_add_target_baris_akhir" value="{{ old('target_baris_akhir') }}">

                    <div class="jm-target-card-top">
                        <div style="min-width:0; flex:1;">
                            <div class="jm-target-card-meta">
                                <span>Target Pengajian</span>
                                <span id="jm_add_card_date_pill" style="display:none; background:#dbeafe; color:#1d4ed8; padding:1px 8px; border-radius:999px; font-size:10.5px; text-transform:none;"></span>
                                <span id="jm_add_card_materi_pill" style="display:none; background:#e0e7ff; color:#3730a3; padding:1px 8px; border-radius:999px; font-size:10.5px; text-transform:none;"></span>
                            </div>
                            <div class="jm-target-card-title" id="jm_add_card_title">Pilih Kelas Pengajian terlebih dahulu</div>
                            <div class="jm-target-card-sub" id="jm_add_card_sub">Target materi kelas akan langsung tampil di kartu ini sesuai Menu Target Pengajian.</div>
                        </div>
                        <span id="jm_add_live_badge" class="jm-indikator-badge status-tercapai">✓ Tercapai</span>
                    </div>

                    <div class="jm-target-switch-pills" id="jm_add_card_pills" style="display:none;"></div>
                </div>

                <div class="jm-grid-3">
                    <div class="form-group">
                        <label class="form-label">Tanggal <span class="required-mark">*</span></label>
                        <input type="date" name="tanggal" id="jm_add_tanggal" value="{{ old('tanggal', date('Y-m-d')) }}" class="form-control" required onchange="onJurnalKelasOrTanggalChanged('add', false)">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Sesi Pengajian</label>
                        <select name="sesi_pengajian" id="jm_add_sesi" class="form-select">
                            @foreach($sesiList as $sKey => $sLbl)
                                <option value="{{ $sKey }}" {{ old('sesi_pengajian', 'bada_maghrib') === $sKey ? 'selected' : '' }}>
                                    {{ $sLbl }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Kelas Pengajian <span class="required-mark">*</span></label>
                        <select name="kelas_pengajian_id" id="jm_add_kelas" class="form-select" required onchange="onJurnalKelasOrTanggalChanged('add', true)">
                            <option value="">Pilih Kelas</option>
                            @foreach($kelasList as $kls)
                                <option value="{{ $kls->id }}" {{ (string) old('kelas_pengajian_id') === (string) $kls->id ? 'selected' : '' }}>
                                    {{ $kls->nama_kelas }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="jm-grid-2">
                    <div class="form-group">
                        <label class="form-label">Materi Pondok <span class="required-mark">*</span></label>
                        <select name="pondok_materi_id" id="jm_add_materi" class="form-select" required onchange="onJurnalMateriChanged('add')">
                            <option value="" data-kategori="al_quran" data-halaman="604" data-baris="15" data-hal-awal="1" data-hal-akhir="604">Pilih Materi</option>
                            @foreach($materiList as $m)
                                <option value="{{ $m->id }}"
                                        data-kategori="{{ $m->kategori }}"
                                        data-halaman="{{ (int) $m->jumlah_halaman }}"
                                        data-baris="{{ (int) $m->jumlah_baris }}"
                                        data-hal-awal="{{ (int) $m->effective_halaman_awal }}"
                                        data-hal-akhir="{{ (int) $m->effective_halaman_akhir }}"
                                        {{ (string) old('pondok_materi_id') === (string) $m->id ? 'selected' : '' }}>
                                    {{ $m->nama_materi }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Pengajar</label>
                        <input type="text" name="nama_pengajar" list="daftarGuruPondokJurnal" value="{{ old('nama_pengajar', auth()->user()?->name) }}" class="form-control" placeholder="Nama pengajar...">
                        <datalist id="daftarGuruPondokJurnal">
                            @foreach($pengajarList ?? [] as $pg)
                                <option value="{{ $pg->name }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                </div>

                {{-- SEKSI AL-QUR'AN: PENCAPAIAN KELAS (AWAL SURAT & AKHIR SURAT) --}}
                <div id="jm_add_quran_wrap" style="display:flex; flex-direction:column; gap:10px; padding:12px 14px; border-radius:12px; background:var(--bg-card-header); border:1px solid var(--border-light);">
                    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:6px;">
                        <strong style="font-size:12px; color:#2563eb; text-transform:uppercase;">Pencapaian Kelas</strong>
                        <span id="jm_add_quran_hint" style="font-size:11px; color:var(--text-muted);"></span>
                    </div>
                    <div class="jm-quran-grid">
                        <div class="jm-surat-pair">
                            <div class="form-group" style="margin:0;">
                                <label class="form-label" style="font-size:12px;">Awal Surat <span class="required-mark">*</span></label>
                                <select name="capaian_surat_nomor" id="jm_add_capaian_surat" class="form-select" onchange="onJurnalAwalSuratChanged('add', 'capaian')">
                                    @foreach($daftarSurat as $srt)
                                        <option value="{{ $srt['nomor'] }}" data-ayat="{{ $srt['jumlah_ayat'] }}" data-hal-awal="{{ $srt['halaman_awal'] }}" data-hal-akhir="{{ $srt['halaman_akhir'] }}">
                                            {{ $srt['nomor'] }}. {{ $srt['nama'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group" style="margin:0;">
                                <label class="form-label" style="font-size:12px;">Ayat <span class="required-mark">*</span></label>
                                <input type="number" name="capaian_ayat" id="jm_add_capaian_ayat" min="1" value="{{ old('capaian_ayat', 1) }}" class="form-control" oninput="updateLiveIndikator('add')">
                            </div>
                        </div>
                        <div class="jm-surat-pair">
                            <div class="form-group" style="margin:0;">
                                <label class="form-label" style="font-size:12px;">Akhir Surat <span class="required-mark">*</span></label>
                                <select name="capaian_surat_akhir_nomor" id="jm_add_capaian_surat_akhir" class="form-select" onchange="updateLiveIndikator('add')">
                                    @foreach($daftarSurat as $srt)
                                        <option value="{{ $srt['nomor'] }}" data-ayat="{{ $srt['jumlah_ayat'] }}" data-hal-awal="{{ $srt['halaman_awal'] }}" data-hal-akhir="{{ $srt['halaman_akhir'] }}">
                                            {{ $srt['nomor'] }}. {{ $srt['nama'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group" style="margin:0;">
                                <label class="form-label" style="font-size:12px;">Ayat <span class="required-mark">*</span></label>
                                <input type="number" name="capaian_ayat_akhir" id="jm_add_capaian_ayat_akhir" min="1" value="{{ old('capaian_ayat_akhir', 1) }}" class="form-control" oninput="updateLiveIndikator('add')">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- SEKSI AL-HADIST: PENCAPAIAN KELAS (AWAL & AKHIR) --}}
                <div id="jm_add_hadist_wrap" style="display:none; flex-direction:column; gap:12px; padding:12px 14px; border-radius:12px; background:var(--bg-card-header); border:1px solid var(--border-light);">
                    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:6px;">
                        <strong style="font-size:12px; color:#2563eb; text-transform:uppercase;">Pencapaian Kelas (Al-Hadist)</strong>
                        <span id="jm_add_hadist_hint" style="font-size:11px; color:var(--text-muted);">Tentukan halaman & baris awal s/d akhir</span>
                    </div>

                    {{-- Baris Awal Hadist --}}
                    <div class="jm-surat-pair">
                        <div class="form-group" style="margin:0;">
                            <label class="form-label" style="font-size:12px;">Halaman Awal <span class="required-mark">*</span></label>
                            <input type="number" name="halaman_awal" id="jm_add_halaman_awal" min="1" value="{{ old('halaman_awal', 1) }}" class="form-control" oninput="onJurnalHadistAwalChanged('add')">
                        </div>
                        <div class="form-group" style="margin:0;">
                            <label class="form-label" style="font-size:12px;">Baris Awal <span class="required-mark">*</span></label>
                            <input type="number" name="baris_awal" id="jm_add_baris_awal" min="1" value="{{ old('baris_awal', 1) }}" class="form-control" oninput="updateLiveIndikator('add')">
                        </div>
                    </div>

                    {{-- Baris Akhir Hadist --}}
                    <div class="jm-surat-pair">
                        <div class="form-group" style="margin:0;">
                            <label class="form-label" style="font-size:12px;">Halaman Akhir <span class="required-mark">*</span></label>
                            <input type="number" name="halaman_akhir" id="jm_add_halaman_akhir" min="1" value="{{ old('halaman_akhir', 1) }}" class="form-control" oninput="updateLiveIndikator('add')">
                        </div>
                        <div class="form-group" style="margin:0;">
                            <label class="form-label" style="font-size:12px;">Baris Akhir <span class="required-mark">*</span></label>
                            <input type="number" name="baris_akhir" id="jm_add_baris_akhir" min="1" value="{{ old('baris_akhir', 1) }}" class="form-control" oninput="updateLiveIndikator('add')">
                        </div>
                    </div>

                    {{-- OPSI LANJUT MATERI BERIKUTNYA --}}
                    <div class="jm-next-box" id="jm_add_next_box">
                        <label class="jm-next-toggle" for="jm_add_is_khatam">
                            <span class="jm-next-toggle-title">Lanjut materi berikutnya</span>
                            <span class="jm-switch">
                                <input type="checkbox" name="is_khatam" id="jm_add_is_khatam" value="1" onchange="toggleHadistKhatam('add')">
                                <span class="jm-switch-track"></span>
                            </span>
                        </label>

                        <div class="jm-next-body" id="jm_add_khatam_section">
                            <input type="hidden" name="lanjutan_halaman_awal" id="jm_add_lanjutan_halaman_awal" value="1">
                            <input type="hidden" name="lanjutan_baris_awal" id="jm_add_lanjutan_baris_awal" value="1">

                            <div class="form-group" style="margin:0;">
                                <label class="form-label" style="font-size:12px;">Materi Berikutnya <span class="required-mark">*</span></label>
                                <select name="lanjutan_materi_id" id="jm_add_lanjutan_materi" class="form-select" onchange="updateLiveIndikator('add')">
                                    <option value="">Pilih materi berikutnya</option>
                                    @foreach($materiList->where('kategori', 'al_hadist') as $mh)
                                        <option value="{{ $mh->id }}" data-halaman="{{ $mh->jumlah_halaman }}" data-baris="{{ $mh->jumlah_baris }}">
                                            {{ $mh->nama_materi }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="jm-hadist-grid">
                                <div class="form-group" style="margin:0;">
                                    <label class="form-label" style="font-size:12px;">Halaman Akhir <span class="required-mark">*</span></label>
                                    <input type="number" name="lanjutan_halaman_akhir" id="jm_add_lanjutan_halaman_akhir" min="1" value="1" class="form-control" oninput="updateLiveIndikator('add')">
                                </div>
                                <div class="form-group" style="margin:0;">
                                    <label class="form-label" style="font-size:12px;">Baris Akhir <span class="required-mark">*</span></label>
                                    <input type="number" name="lanjutan_baris_akhir" id="jm_add_lanjutan_baris_akhir" min="1" value="1" class="form-control" oninput="updateLiveIndikator('add')">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- SEKSI ABSENSI SANTRI PENGAJIAN --}}
                <div class="jm-absensi-box" id="jm_add_absensi_box">
                    <div class="jm-absensi-header">
                        <div class="jm-absensi-header-top">
                            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                <strong style="font-size:12px; color:#2563eb; text-transform:uppercase;">Absensi Santri Pengajian</strong>
                                <span id="jm_add_absensi_count" style="font-size:11px; font-weight:700; padding:2px 8px; border-radius:999px; background:#eff6ff; color:#1d4ed8;">0 Santri</span>
                            </div>
                            <div class="jm-absensi-tools">
                                <input type="text" id="jm_add_absensi_search" class="form-control jm-absensi-search-input" placeholder="Cari nama santri..." oninput="filterAbsensiRows('add', this.value)">
                                <button type="button" class="btn btn-sm btn-secondary" onclick="markAllHadir('add')" style="height:26px; padding:0 10px; font-size:11.5px; flex-shrink:0;">
                                    ✓ Hadirkan Semua
                                </button>
                            </div>
                        </div>
                        <div class="jm-absensi-counters" id="jm_add_absensi_counters" style="display:none;">
                            <span class="jm-abs-stat-pill" style="background:#ecfdf5; color:#047857; border:1px solid #a7f3d0;">Hadir: <b id="jm_add_cnt_hadir">0</b></span>
                            <span class="jm-abs-stat-pill" style="background:#f0f9ff; color:#0369a1; border:1px solid #bae6fd;">Terlambat: <b id="jm_add_cnt_terlambat">0</b></span>
                            <span class="jm-abs-stat-pill" style="background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe;">Izin: <b id="jm_add_cnt_izin">0</b></span>
                            <span class="jm-abs-stat-pill" style="background:#fffbeb; color:#b45309; border:1px solid #fde68a;">Sakit: <b id="jm_add_cnt_sakit">0</b></span>
                            <span class="jm-abs-stat-pill" style="background:#fef2f2; color:#b91c1c; border:1px solid #fecaca;">Alpa: <b id="jm_add_cnt_alpa">0</b></span>
                        </div>
                    </div>
                    <div id="jm_add_absensi_container" class="jm-absensi-list">
                        <div style="padding:24px 14px; text-align:center; font-size:12.5px; color:var(--text-secondary);">
                            Pilih Kelas Pengajian terlebih dahulu untuk menampilkan daftar absensi santri.
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Catatan</label>
                    <textarea name="catatan" rows="2" class="form-control" placeholder="Catatan evaluasi pengajian kelas...">{{ old('catatan') }}</textarea>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Jurnal & Absensi</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL EDIT JURNAL MENGAJI REUSABLE (1 MODAL UNTUK SEMUA BARIS — HEMAT 97% DOM & RAM) --}}
<div class="app-modal" id="modalEditJurnalSingle" role="dialog" aria-modal="true">
    <div class="modal-dialog" style="max-width:650px;">
        <form id="formEditJurnalSingle" action="" method="POST">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h3 class="modal-title">Edit Jurnal & Absensi Pengajian</h3>
                <button type="button" class="modal-close-btn" data-modal-close aria-label="Tutup">&times;</button>
            </div>

            <div class="modal-body" style="text-align:left; display:flex; flex-direction:column; gap:14px; max-height:76vh; overflow-y:auto;">
                {{-- KARTU TARGET PENGAJIAN DI BAGIAN ATAS FORM EDIT --}}
                <div class="jm-target-card" id="jm_edit_target_card">
                    <input type="hidden" name="target_pengajian_id" id="jm_edit_target_ref" value="">
                    <input type="hidden" name="target_surat_nomor" id="jm_edit_target_surat" value="1">
                    <input type="hidden" name="target_ayat" id="jm_edit_target_ayat" value="1">
                    <input type="hidden" name="target_surat_akhir_nomor" id="jm_edit_target_surat_akhir" value="1">
                    <input type="hidden" name="target_ayat_akhir" id="jm_edit_target_ayat_akhir" value="1">
                    <input type="hidden" name="target_halaman" id="jm_edit_target_hal" value="1">
                    <input type="hidden" name="target_baris" id="jm_edit_target_baris" value="1">
                    <input type="hidden" name="target_halaman_awal" id="jm_edit_target_hal_awal" value="1">
                    <input type="hidden" name="target_baris_awal" id="jm_edit_target_baris_awal" value="1">
                    <input type="hidden" name="target_halaman_akhir" id="jm_edit_target_hal_akhir" value="1">
                    <input type="hidden" name="target_baris_akhir" id="jm_edit_target_baris_akhir" value="1">

                    <div class="jm-target-card-top">
                        <div style="min-width:0; flex:1;">
                            <div class="jm-target-card-meta">
                                <span>Target Pengajian</span>
                                <span id="jm_edit_card_date_pill" style="display:none; background:#dbeafe; color:#1d4ed8; padding:1px 8px; border-radius:999px; font-size:10.5px; text-transform:none;"></span>
                                <span id="jm_edit_card_materi_pill" style="display:none; background:#e0e7ff; color:#3730a3; padding:1px 8px; border-radius:999px; font-size:10.5px; text-transform:none;"></span>
                            </div>
                            <div class="jm-target-card-title" id="jm_edit_card_title">-</div>
                            <div class="jm-target-card-sub" id="jm_edit_card_sub">-</div>
                        </div>
                        <span id="jm_edit_live_badge" class="jm-indikator-badge status-tercapai">✓ Tercapai</span>
                    </div>

                    <div class="jm-target-switch-pills" id="jm_edit_card_pills" style="display:none;"></div>
                </div>

                <div class="jm-grid-3">
                    <div class="form-group">
                        <label class="form-label">Tanggal <span class="required-mark">*</span></label>
                        <input type="date" name="tanggal" id="jm_edit_tanggal" value="" class="form-control" required onchange="onJurnalKelasOrTanggalChanged('edit', false)">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Sesi Pengajian</label>
                        <select name="sesi_pengajian" id="jm_edit_sesi" class="form-select">
                            @foreach($sesiList as $sKey => $sLbl)
                                <option value="{{ $sKey }}">{{ $sLbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Kelas Pengajian <span class="required-mark">*</span></label>
                        <select name="kelas_pengajian_id" id="jm_edit_kelas" class="form-select" required onchange="onJurnalKelasOrTanggalChanged('edit', true)">
                            @foreach($kelasList as $kls)
                                <option value="{{ $kls->id }}">{{ $kls->nama_kelas }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="jm-grid-2">
                    <div class="form-group">
                        <label class="form-label">Materi Pondok <span class="required-mark">*</span></label>
                        <select name="pondok_materi_id" id="jm_edit_materi" class="form-select" required onchange="onJurnalMateriChanged('edit')">
                            @foreach($materiList as $m)
                                <option value="{{ $m->id }}"
                                        data-kategori="{{ $m->kategori }}"
                                        data-halaman="{{ (int) $m->jumlah_halaman }}"
                                        data-baris="{{ (int) $m->jumlah_baris }}"
                                        data-hal-awal="{{ (int) $m->effective_halaman_awal }}"
                                        data-hal-akhir="{{ (int) $m->effective_halaman_akhir }}">
                                    {{ $m->nama_materi }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Pengajar</label>
                        <input type="text" name="nama_pengajar" id="jm_edit_pengajar" list="daftarGuruPondokJurnal" value="" class="form-control">
                    </div>
                </div>

                <div id="jm_edit_quran_wrap" style="display:flex; flex-direction:column; gap:10px; padding:12px 14px; border-radius:12px; background:var(--bg-card-header); border:1px solid var(--border-light);">
                    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:6px;">
                        <strong style="font-size:12px; color:#2563eb; text-transform:uppercase;">Pencapaian Kelas</strong>
                        <span id="jm_edit_quran_hint" style="font-size:11px; color:var(--text-muted);"></span>
                    </div>
                    <div class="jm-quran-grid">
                        <div class="jm-surat-pair">
                            <div class="form-group" style="margin:0;">
                                <label class="form-label" style="font-size:12px;">Awal Surat <span class="required-mark">*</span></label>
                                <select name="capaian_surat_nomor" id="jm_edit_capaian_surat" class="form-select" onchange="onJurnalAwalSuratChanged('edit', 'capaian')">
                                    @foreach($daftarSurat as $srt)
                                        <option value="{{ $srt['nomor'] }}" data-ayat="{{ $srt['jumlah_ayat'] }}" data-hal-awal="{{ $srt['halaman_awal'] }}" data-hal-akhir="{{ $srt['halaman_akhir'] }}">
                                            {{ $srt['nomor'] }}. {{ $srt['nama'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group" style="margin:0;">
                                <label class="form-label" style="font-size:12px;">Ayat <span class="required-mark">*</span></label>
                                <input type="number" name="capaian_ayat" id="jm_edit_capaian_ayat" min="1" value="1" class="form-control" oninput="updateLiveIndikator('edit')">
                            </div>
                        </div>
                        <div class="jm-surat-pair">
                            <div class="form-group" style="margin:0;">
                                <label class="form-label" style="font-size:12px;">Akhir Surat <span class="required-mark">*</span></label>
                                <select name="capaian_surat_akhir_nomor" id="jm_edit_capaian_surat_akhir" class="form-select" onchange="updateLiveIndikator('edit')">
                                    @foreach($daftarSurat as $srt)
                                        <option value="{{ $srt['nomor'] }}" data-ayat="{{ $srt['jumlah_ayat'] }}" data-hal-awal="{{ $srt['halaman_awal'] }}" data-hal-akhir="{{ $srt['halaman_akhir'] }}">
                                            {{ $srt['nomor'] }}. {{ $srt['nama'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group" style="margin:0;">
                                <label class="form-label" style="font-size:12px;">Ayat <span class="required-mark">*</span></label>
                                <input type="number" name="capaian_ayat_akhir" id="jm_edit_capaian_ayat_akhir" min="1" value="1" class="form-control" oninput="updateLiveIndikator('edit')">
                            </div>
                        </div>
                    </div>
                </div>

                <div id="jm_edit_hadist_wrap" style="display:none; flex-direction:column; gap:12px; padding:12px 14px; border-radius:12px; background:var(--bg-card-header); border:1px solid var(--border-light);">
                    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:6px;">
                        <strong style="font-size:12px; color:#2563eb; text-transform:uppercase;">Pencapaian Kelas (Al-Hadist)</strong>
                        <span id="jm_edit_hadist_hint" style="font-size:11px; color:var(--text-muted);">Tentukan halaman & baris awal s/d akhir</span>
                    </div>

                    <div class="jm-surat-pair">
                        <div class="form-group" style="margin:0;">
                            <label class="form-label" style="font-size:12px;">Halaman Awal <span class="required-mark">*</span></label>
                            <input type="number" name="halaman_awal" id="jm_edit_halaman_awal" min="1" value="1" class="form-control" oninput="onJurnalHadistAwalChanged('edit')">
                        </div>
                        <div class="form-group" style="margin:0;">
                            <label class="form-label" style="font-size:12px;">Baris Awal <span class="required-mark">*</span></label>
                            <input type="number" name="baris_awal" id="jm_edit_baris_awal" min="1" value="1" class="form-control" oninput="updateLiveIndikator('edit')">
                        </div>
                    </div>

                    <div class="jm-surat-pair">
                        <div class="form-group" style="margin:0;">
                            <label class="form-label" style="font-size:12px;">Halaman Akhir <span class="required-mark">*</span></label>
                            <input type="number" name="halaman_akhir" id="jm_edit_halaman_akhir" min="1" value="1" class="form-control" oninput="updateLiveIndikator('edit')">
                        </div>
                        <div class="form-group" style="margin:0;">
                            <label class="form-label" style="font-size:12px;">Baris Akhir <span class="required-mark">*</span></label>
                            <input type="number" name="baris_akhir" id="jm_edit_baris_akhir" min="1" value="1" class="form-control" oninput="updateLiveIndikator('edit')">
                        </div>
                    </div>

                    <div class="jm-next-box" id="jm_edit_next_box">
                        <label class="jm-next-toggle" for="jm_edit_is_khatam">
                            <span class="jm-next-toggle-title">Lanjut materi berikutnya</span>
                            <span class="jm-switch">
                                <input type="checkbox" name="is_khatam" id="jm_edit_is_khatam" value="1" onchange="toggleHadistKhatam('edit')">
                                <span class="jm-switch-track"></span>
                            </span>
                        </label>

                        <div class="jm-next-body" id="jm_edit_khatam_section" style="display:none;">
                            <input type="hidden" name="lanjutan_halaman_awal" id="jm_edit_lanjutan_halaman_awal" value="1">
                            <input type="hidden" name="lanjutan_baris_awal" id="jm_edit_lanjutan_baris_awal" value="1">

                            <div class="form-group" style="margin:0;">
                                <label class="form-label" style="font-size:12px;">Materi Berikutnya <span class="required-mark">*</span></label>
                                <select name="lanjutan_materi_id" id="jm_edit_lanjutan_materi" class="form-select" onchange="updateLiveIndikator('edit')">
                                    <option value="">Pilih materi berikutnya</option>
                                    @foreach($materiList->where('kategori', 'al_hadist') as $mh)
                                        <option value="{{ $mh->id }}" data-halaman="{{ $mh->jumlah_halaman }}" data-baris="{{ $mh->jumlah_baris }}">
                                            {{ $mh->nama_materi }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="jm-hadist-grid">
                                <div class="form-group" style="margin:0;">
                                    <label class="form-label" style="font-size:12px;">Halaman Akhir <span class="required-mark">*</span></label>
                                    <input type="number" name="lanjutan_halaman_akhir" id="jm_edit_lanjutan_halaman_akhir" min="1" value="1" class="form-control" oninput="updateLiveIndikator('edit')">
                                </div>
                                <div class="form-group" style="margin:0;">
                                    <label class="form-label" style="font-size:12px;">Baris Akhir <span class="required-mark">*</span></label>
                                    <input type="number" name="lanjutan_baris_akhir" id="jm_edit_lanjutan_baris_akhir" min="1" value="1" class="form-control" oninput="updateLiveIndikator('edit')">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- SEKSI ABSENSI SANTRI PENGAJIAN (EDIT) --}}
                <div class="jm-absensi-box" id="jm_edit_absensi_box">
                    <div class="jm-absensi-header">
                        <div class="jm-absensi-header-top">
                            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                <strong style="font-size:12px; color:#2563eb; text-transform:uppercase;">Absensi Santri Pengajian</strong>
                                <span id="jm_edit_absensi_count" style="font-size:11px; font-weight:700; padding:2px 8px; border-radius:999px; background:#eff6ff; color:#1d4ed8;">0 Santri</span>
                            </div>
                            <div class="jm-absensi-tools">
                                <input type="text" id="jm_edit_absensi_search" class="form-control jm-absensi-search-input" placeholder="Cari nama santri..." oninput="filterAbsensiRows('edit', this.value)">
                                <button type="button" class="btn btn-sm btn-secondary" onclick="markAllHadir('edit')" style="height:26px; padding:0 10px; font-size:11.5px; flex-shrink:0;">
                                    ✓ Hadirkan Semua
                                </button>
                            </div>
                        </div>
                        <div class="jm-absensi-counters" id="jm_edit_absensi_counters" style="display:none;">
                            <span class="jm-abs-stat-pill" style="background:#ecfdf5; color:#047857; border:1px solid #a7f3d0;">Hadir: <b id="jm_edit_cnt_hadir">0</b></span>
                            <span class="jm-abs-stat-pill" style="background:#f0f9ff; color:#0369a1; border:1px solid #bae6fd;">Terlambat: <b id="jm_edit_cnt_terlambat">0</b></span>
                            <span class="jm-abs-stat-pill" style="background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe;">Izin: <b id="jm_edit_cnt_izin">0</b></span>
                            <span class="jm-abs-stat-pill" style="background:#fffbeb; color:#b45309; border:1px solid #fde68a;">Sakit: <b id="jm_edit_cnt_sakit">0</b></span>
                            <span class="jm-abs-stat-pill" style="background:#fef2f2; color:#b91c1c; border:1px solid #fecaca;">Alpa: <b id="jm_edit_cnt_alpa">0</b></span>
                        </div>
                    </div>
                    <div id="jm_edit_absensi_container" class="jm-absensi-list"></div>
                </div>

                <div class="form-group">
                    <label class="form-label">Catatan</label>
                    <textarea name="catatan" id="jm_edit_catatan" rows="2" class="form-control"></textarea>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL HAPUS JURNAL MENGAJI REUSABLE --}}
<div class="app-modal" id="modalHapusJurnalSingle" role="dialog" aria-modal="true">
    <div class="modal-dialog" style="max-width:420px;">
        <form id="formHapusJurnalSingle" action="" method="POST">
            @csrf
            @method('DELETE')
            <div class="modal-header">
                <h3 class="modal-title">Hapus Jurnal Mengaji</h3>
                <button type="button" class="modal-close-btn" data-modal-close aria-label="Tutup">&times;</button>
            </div>
            <div class="modal-body" style="text-align:left;">
                <p style="margin:0; font-size:13.5px;">
                    Yakin ingin menghapus jurnal mengaji kelas <strong id="jm_del_kelas_label">-</strong> tanggal <strong id="jm_del_tanggal_label">-</strong>?
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-danger">Ya, Hapus</button>
            </div>
        </form>
    </div>
</div>

@php
    $jurnalsForJs = [];
    foreach ($jurnals as $item) {
        $jurnalsForJs[(int) $item->id] = [
            'id'                       => (int) $item->id,
            'update_url'               => route('pondok.jurnal.update', $item->id),
            'delete_url'               => route('pondok.jurnal.destroy', $item->id),
            'tanggal'                  => \Carbon\Carbon::parse($item->tanggal)->format('Y-m-d'),
            'tanggal_label'            => \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y'),
            'sesi_pengajian'           => $item->sesi_pengajian ?: 'bada_maghrib',
            'kelas_pengajian_id'       => (int) $item->kelas_pengajian_id,
            'nama_kelas'               => $item->kelasPengajian?->nama_kelas ?? '-',
            'pondok_materi_id'         => (int) $item->pondok_materi_id,
            'nama_materi'              => $item->materi?->nama_materi ?? '-',
            'target_pengajian_id'      => $item->target_pengajian_id ? (int) $item->target_pengajian_id : '',
            'target_label'             => $item->target_label,
            'target_surat_nomor'       => (int) ($item->target_surat_nomor ?: 1),
            'target_ayat'              => (int) ($item->target_ayat ?: 1),
            'target_surat_akhir_nomor' => (int) ($item->target_surat_akhir_nomor ?: ($item->target_surat_nomor ?: 1)),
            'target_ayat_akhir'        => (int) ($item->target_ayat_akhir ?: ($item->target_ayat ?: 1)),
            'target_halaman'           => (int) $item->target_halaman,
            'target_baris'             => (int) $item->target_baris,
            'target_halaman_awal'      => (int) ($item->target_halaman_awal ?: $item->targetPengajian?->halaman_awal ?: $item->target_halaman ?: 1),
            'target_baris_awal'        => (int) ($item->target_baris_awal ?: $item->targetPengajian?->baris_awal ?: $item->target_baris ?: 1),
            'target_halaman_akhir'     => (int) ($item->target_halaman_akhir ?: $item->targetPengajian?->halaman_akhir ?: $item->target_halaman ?: 1),
            'target_baris_akhir'       => (int) ($item->target_baris_akhir ?: $item->targetPengajian?->baris_akhir ?: $item->target_baris ?: 1),
            'capaian_surat_nomor'      => (int) ($item->capaian_surat_nomor ?: 1),
            'capaian_ayat'             => (int) ($item->capaian_ayat ?: 1),
            'capaian_surat_akhir_nomor'=> (int) ($item->capaian_surat_akhir_nomor ?: ($item->capaian_surat_nomor ?: 1)),
            'capaian_ayat_akhir'       => (int) ($item->capaian_ayat_akhir ?: ($item->capaian_ayat ?: 1)),
            'halaman_awal'             => (int) ($item->halaman_awal ?: $item->capaian_halaman ?: 1),
            'baris_awal'               => (int) ($item->baris_awal ?: $item->capaian_baris ?: 1),
            'halaman_akhir'            => (int) ($item->halaman_akhir ?: $item->capaian_halaman ?: 1),
            'baris_akhir'              => (int) ($item->baris_akhir ?: $item->capaian_baris ?: 1),
            'is_khatam'                => (bool) $item->is_khatam,
            'lanjutan_materi_id'       => $item->lanjutan_materi_id ? (int) $item->lanjutan_materi_id : '',
            'lanjutan_halaman_awal'    => (int) ($item->lanjutan_halaman_awal ?: 1),
            'lanjutan_baris_awal'      => (int) ($item->lanjutan_baris_awal ?: 1),
            'lanjutan_halaman_akhir'   => (int) ($item->lanjutan_halaman_akhir ?: 1),
            'lanjutan_baris_akhir'     => (int) ($item->lanjutan_baris_akhir ?: 1),
            'nama_pengajar'            => $item->nama_pengajar ?: '',
            'catatan'                  => $item->catatan ?: '',
            'status_ketercapaian'      => $item->status_ketercapaian ?: 'tercapai',
            'status_label'             => $item->status_label ?: '✓ Tercapai',
            'absensi_map'              => $item->absensis->pluck('status', 'siswa_id')->toArray(),
        ];
    }

    $targetsForJs = $targetList->map(function ($t) {
        $isHadist = ($t->materi?->kategori ?? 'al_quran') === 'al_hadist';
        return [
            'id'                => (int) $t->id,
            'tanggal'           => \Carbon\Carbon::parse($t->tanggal)->format('Y-m-d'),
            'tanggal_label'     => \Carbon\Carbon::parse($t->tanggal)->format('d/m/Y'),
            'kelas_id'          => (int) $t->kelas_pengajian_id,
            'nama_kelas'        => $t->kelasPengajian?->nama_kelas ?? '-',
            'materi_id'         => (int) $t->pondok_materi_id,
            'nama_materi'       => $t->materi?->nama_materi ?? '-',
            'kategori'          => $isHadist ? 'al_hadist' : 'al_quran',
            'target_label'      => $t->target_label,
            'surat_nomor'       => $isHadist ? null : (int) ($t->surat_nomor ?: 1),
            'ayat'              => $isHadist ? null : (int) ($t->ayat ?: 1),
            'surat_akhir_nomor' => $isHadist ? null : (int) ($t->surat_akhir_nomor ?: ($t->surat_nomor ?: 1)),
            'ayat_akhir'        => $isHadist ? null : (int) ($t->ayat_akhir ?: ($t->ayat ?: 1)),
            'halaman_awal'      => $isHadist ? (int) ($t->halaman_awal ?: $t->target_halaman ?: 1) : null,
            'baris_awal'        => $isHadist ? (int) ($t->baris_awal ?: $t->target_baris ?: 1) : null,
            'halaman_akhir'     => $isHadist ? (int) ($t->halaman_akhir ?: $t->target_halaman ?: 1) : null,
            'baris_akhir'       => $isHadist ? (int) ($t->baris_akhir ?: $t->target_baris ?: 1) : null,
            'target_halaman'    => (int) $t->target_halaman,
            'target_baris'      => $isHadist ? (int) ($t->target_baris ?? 0) : null,
            'keterangan'        => $t->keterangan ?: '',
        ];
    })->values()->all();
@endphp

<script>
var SANTRI_BY_KELAS = @json($santriByKelas ?? []);
var TARGET_LIST = @json($targetsForJs ?? []);
var LATEST_CAPAIAN_MAP = @json($latestCapaianByKelasMateri ?? []);
var JURNAL_MAP = @json($jurnalsForJs ?? []);
var JM_ABSENSI_STATE = {};
var JM_FILTER_TIMERS = {};

function getLatestCapaian(kelasId, materiId) {
    if (!kelasId || !materiId || !LATEST_CAPAIAN_MAP) return null;
    var key = String(kelasId) + '_' + String(materiId);
    return LATEST_CAPAIAN_MAP[key] || null;
}

function updateCapaianHint(prefix, latestObj) {
    var hHint = document.getElementById('jm_' + prefix + '_hadist_hint');
    var qHint = document.getElementById('jm_' + prefix + '_quran_hint');

    if (latestObj && latestObj.label) {
        var suffix = latestObj.tanggal_label ? ' (' + latestObj.tanggal_label + ')' : '';
        var msg = 'Melanjutkan pencapaian terakhir: ' + latestObj.label + suffix;
        if (latestObj.kategori === 'al_hadist') {
            if (hHint) {
                hHint.textContent = msg;
                hHint.style.color = '#0369a1';
                hHint.style.fontWeight = '600';
            }
            if (qHint) {
                qHint.textContent = '';
            }
        } else {
            if (qHint) {
                qHint.textContent = msg;
                qHint.style.color = '#0369a1';
                qHint.style.fontWeight = '600';
            }
            if (hHint) {
                hHint.textContent = 'Tentukan halaman & baris awal s/d akhir';
                hHint.style.color = 'var(--text-muted)';
                hHint.style.fontWeight = '';
            }
        }
        return;
    }

    if (hHint) {
        hHint.textContent = 'Tentukan halaman & baris awal s/d akhir';
        hHint.style.color = 'var(--text-muted)';
        hHint.style.fontWeight = '';
    }
    if (qHint) {
        qHint.textContent = '';
        qHint.style.color = 'var(--text-muted)';
        qHint.style.fontWeight = '';
    }
}

function applyCapaianDefaults(prefix, targetObj) {
    var elKls = document.getElementById('jm_' + prefix + '_kelas');
    var elMat = document.getElementById('jm_' + prefix + '_materi');
    var kelasId = (elKls && elKls.value) ? String(elKls.value) : (targetObj ? String(targetObj.kelas_id) : '');
    var materiId = (elMat && elMat.value) ? String(elMat.value) : (targetObj ? String(targetObj.materi_id) : '');
    var kat = targetObj ? targetObj.kategori : getMateriKategori(prefix);

    var elCSurat = document.getElementById('jm_' + prefix + '_capaian_surat');
    var elCAyat = document.getElementById('jm_' + prefix + '_capaian_ayat');
    var elCSuratAkhir = document.getElementById('jm_' + prefix + '_capaian_surat_akhir');
    var elCAyatAkhir = document.getElementById('jm_' + prefix + '_capaian_ayat_akhir');
    var elCHal = document.getElementById('jm_' + prefix + '_capaian_hal');
    var elCBar = document.getElementById('jm_' + prefix + '_capaian_baris');
    var elCHalAwal = document.getElementById('jm_' + prefix + '_halaman_awal');
    var elCBarAwal = document.getElementById('jm_' + prefix + '_baris_awal');
    var elCHalAkhir = document.getElementById('jm_' + prefix + '_halaman_akhir');
    var elCBarAkhir = document.getElementById('jm_' + prefix + '_baris_akhir');

    var latest = (prefix === 'add') ? getLatestCapaian(kelasId, materiId) : null;
    if (latest && latest.kategori !== kat) {
        latest = null;
    }

    // Prioritaskan posisi terakhir pencapaian kelas pada kombinasi kelas & materi yang sama
    if (latest) {
        if (kat === 'al_hadist') {
            var lHal = latest.halaman || 1;
            var lBar = latest.baris || 1;
            if (elCHalAwal) elCHalAwal.value = lHal;
            if (elCBarAwal) elCBarAwal.value = lBar;
            if (elCHalAkhir) elCHalAkhir.value = lHal;
            if (elCBarAkhir) elCBarAkhir.value = lBar;
            if (elCHal) elCHal.value = lHal;
            if (elCBar) elCBar.value = lBar;
            updateCapaianHint(prefix, latest);
            return;
        }

        if (latest.surat_nomor && latest.ayat) {
            var sVal = String(latest.surat_nomor);
            var optValid = true;
            if (elCSurat) {
                var matchedOpt = elCSurat.querySelector('option[value="' + sVal + '"]');
                if (!matchedOpt || matchedOpt.disabled) {
                    optValid = false;
                }
            }
            if (optValid) {
                if (elCSurat) {
                    elCSurat.value = sVal;
                    syncFiSelect(elCSurat);
                }
                if (elCAyat) elCAyat.value = latest.ayat;
                if (elCSuratAkhir) {
                    elCSuratAkhir.value = sVal;
                    syncFiSelect(elCSuratAkhir);
                }
                if (elCAyatAkhir) elCAyatAkhir.value = latest.ayat;
                updateCapaianHint(prefix, latest);
                return;
            }
        }
    }

    updateCapaianHint(prefix, null);

    if (targetObj) {
        if (targetObj.kategori === 'al_hadist') {
            var hAwal = targetObj.halaman_awal || targetObj.target_halaman || 1;
            var bAwal = targetObj.baris_awal || targetObj.target_baris || 1;
            var hAkhir = targetObj.halaman_akhir || targetObj.halaman_awal || targetObj.target_halaman || 1;
            var bAkhir = targetObj.baris_akhir || targetObj.baris_awal || targetObj.target_baris || 1;

            if (elCHalAwal) elCHalAwal.value = hAwal;
            if (elCBarAwal) elCBarAwal.value = bAwal;
            if (elCHalAkhir) elCHalAkhir.value = hAkhir;
            if (elCBarAkhir) elCBarAkhir.value = bAkhir;
            if (elCHal) elCHal.value = hAkhir;
            if (elCBar) elCBar.value = bAkhir;
        } else {
            var sAwal = String(targetObj.surat_nomor || 1);
            var sAkhir = String(targetObj.surat_akhir_nomor || targetObj.surat_nomor || 1);
            if (elCSurat) {
                elCSurat.value = sAwal;
                syncFiSelect(elCSurat);
            }
            if (elCAyat) elCAyat.value = targetObj.ayat || 1;
            if (elCSuratAkhir) {
                elCSuratAkhir.value = sAkhir;
                syncFiSelect(elCSuratAkhir);
            }
            if (elCAyatAkhir) elCAyatAkhir.value = targetObj.ayat_akhir || targetObj.ayat || 1;
        }
        return;
    }

    // Jika belum ada jurnal sebelumnya maupun target, reset ke awal agar nilai materi sebelumnya tidak terbawa
    if (prefix === 'add') {
        if (kat === 'al_hadist') {
            if (elCHalAwal) elCHalAwal.value = 1;
            if (elCBarAwal) elCBarAwal.value = 1;
            if (elCHalAkhir) elCHalAkhir.value = 1;
            if (elCBarAkhir) elCBarAkhir.value = 1;
            if (elCHal) elCHal.value = 1;
            if (elCBar) elCBar.value = 1;
        } else {
            var firstEnabled = null;
            if (elCSurat) {
                for (var oi = 0; oi < elCSurat.options.length; oi++) {
                    if (!elCSurat.options[oi].disabled) {
                        firstEnabled = elCSurat.options[oi].value;
                        break;
                    }
                }
                if (firstEnabled !== null) {
                    elCSurat.value = firstEnabled;
                    syncFiSelect(elCSurat);
                }
            }
            if (elCAyat) elCAyat.value = 1;
            if (elCSuratAkhir && firstEnabled !== null) {
                elCSuratAkhir.value = firstEnabled;
                syncFiSelect(elCSuratAkhir);
            }
            if (elCAyatAkhir) elCAyatAkhir.value = 1;
        }
    }
}

function syncFiSelect(selectEl) {
    if (!selectEl) return;
    selectEl.dispatchEvent(new Event('fi-select:sync'));
}

function getMateriKategori(prefix) {
    var sel = document.getElementById('jm_' + prefix + '_materi');
    if (!sel) return 'al_quran';
    var opt = sel.options[sel.selectedIndex];
    return (opt && opt.getAttribute('data-kategori')) || 'al_quran';
}

function filterJurnalSuratOptions(selectEl, halAwal, halAkhir) {
    if (!selectEl) return;
    var firstValid = null;
    var currentValid = false;

    for (var i = 0; i < selectEl.options.length; i++) {
        var o = selectEl.options[i];
        var sAwal = parseInt(o.getAttribute('data-hal-awal') || '1', 10) || 1;
        var sAkhir = parseInt(o.getAttribute('data-hal-akhir') || '604', 10) || 604;
        var inRange = (sAkhir >= halAwal && sAwal <= halAkhir);
        o.hidden = !inRange;
        o.disabled = !inRange;
        if (inRange) {
            if (firstValid === null) firstValid = o.value;
            if (o.value === selectEl.value) currentValid = true;
        }
    }

    if (!currentValid && firstValid !== null) {
        selectEl.value = firstValid;
    }

    syncFiSelect(selectEl);
}

function onJurnalAwalSuratChanged(prefix, group) {
    var selAwal = document.getElementById('jm_' + prefix + '_' + group + '_surat');
    var selAkhir = document.getElementById('jm_' + prefix + '_' + group + '_surat_akhir');
    if (selAwal && selAkhir) {
        selAkhir.value = selAwal.value;
        syncFiSelect(selAkhir);
    }
    updateLiveIndikator(prefix);
}

function onJurnalHadistAwalChanged(prefix) {
    var elAwal = document.getElementById('jm_' + prefix + '_halaman_awal');
    var elAkhir = document.getElementById('jm_' + prefix + '_halaman_akhir');
    if (elAwal && elAkhir) {
        var vAwal = parseInt(elAwal.value || '1', 10);
        var vAkhir = parseInt(elAkhir.value || '1', 10);
        if (vAkhir < vAwal || !elAkhir.value) {
            elAkhir.value = vAwal;
        }
    }
    updateLiveIndikator(prefix);
}

function toggleHadistKhatam(prefix) {
    var chk = document.getElementById('jm_' + prefix + '_is_khatam');
    var sec = document.getElementById('jm_' + prefix + '_khatam_section');
    var box = document.getElementById('jm_' + prefix + '_next_box');
    var on = !!(chk && chk.checked);
    if (sec) {
        sec.style.display = on ? 'flex' : 'none';
    }
    if (box) {
        box.classList.toggle('is-active', on);
    }
    updateLiveIndikator(prefix);
}

function syncJurnalMateriMode(prefix) {
    var sel = document.getElementById('jm_' + prefix + '_materi');
    var opt = sel && sel.options[sel.selectedIndex] ? sel.options[sel.selectedIndex] : null;
    var kat = (opt && opt.getAttribute('data-kategori')) || 'al_quran';
    var halAwal = parseInt((opt && opt.getAttribute('data-hal-awal')) || '1', 10) || 1;
    var halAkhir = parseInt((opt && opt.getAttribute('data-hal-akhir')) || '604', 10) || 604;

    var qWrap = document.getElementById('jm_' + prefix + '_quran_wrap');
    var hWrap = document.getElementById('jm_' + prefix + '_hadist_wrap');
    if (qWrap) qWrap.style.display = (kat === 'al_hadist') ? 'none' : 'flex';
    if (hWrap) hWrap.style.display = (kat === 'al_hadist') ? 'flex' : 'none';

    if (kat !== 'al_hadist') {
        filterJurnalSuratOptions(document.getElementById('jm_' + prefix + '_capaian_surat'), halAwal, halAkhir);
        filterJurnalSuratOptions(document.getElementById('jm_' + prefix + '_capaian_surat_akhir'), halAwal, halAkhir);
    }

    updateLiveIndikator(prefix);
}

function applyTargetToForm(prefix, targetObj, autoFillCapaian, candidateTargets) {
    var elRef = document.getElementById('jm_' + prefix + '_target_ref');
    var elMat = document.getElementById('jm_' + prefix + '_materi');
    var elTSurat = document.getElementById('jm_' + prefix + '_target_surat');
    var elTAyat = document.getElementById('jm_' + prefix + '_target_ayat');
    var elTSuratAkhir = document.getElementById('jm_' + prefix + '_target_surat_akhir');
    var elTAyatAkhir = document.getElementById('jm_' + prefix + '_target_ayat_akhir');
    var elTHal = document.getElementById('jm_' + prefix + '_target_hal');
    var elTBar = document.getElementById('jm_' + prefix + '_target_baris');
    var elTHalAwal = document.getElementById('jm_' + prefix + '_target_hal_awal');
    var elTBarAwal = document.getElementById('jm_' + prefix + '_target_baris_awal');
    var elTHalAkhir = document.getElementById('jm_' + prefix + '_target_hal_akhir');
    var elTBarAkhir = document.getElementById('jm_' + prefix + '_target_baris_akhir');

    var elCSurat = document.getElementById('jm_' + prefix + '_capaian_surat');
    var elCAyat = document.getElementById('jm_' + prefix + '_capaian_ayat');
    var elCSuratAkhir = document.getElementById('jm_' + prefix + '_capaian_surat_akhir');
    var elCAyatAkhir = document.getElementById('jm_' + prefix + '_capaian_ayat_akhir');
    var elCHal = document.getElementById('jm_' + prefix + '_capaian_hal');
    var elCBar = document.getElementById('jm_' + prefix + '_capaian_baris');
    var elCHalAwal = document.getElementById('jm_' + prefix + '_halaman_awal');
    var elCBarAwal = document.getElementById('jm_' + prefix + '_baris_awal');
    var elCHalAkhir = document.getElementById('jm_' + prefix + '_halaman_akhir');
    var elCBarAkhir = document.getElementById('jm_' + prefix + '_baris_akhir');

    var titleEl = document.getElementById('jm_' + prefix + '_card_title');
    var subEl = document.getElementById('jm_' + prefix + '_card_sub');
    var datePill = document.getElementById('jm_' + prefix + '_card_date_pill');
    var matPill = document.getElementById('jm_' + prefix + '_card_materi_pill');
    var pillsWrap = document.getElementById('jm_' + prefix + '_card_pills');

    if (!targetObj) {
        // Bersihkan seluruh input target tersembunyi agar nilai target materi lain tidak ikut terkirim
        if (elRef) elRef.value = '';
        if (elTSurat) elTSurat.value = '';
        if (elTAyat) elTAyat.value = '';
        if (elTSuratAkhir) elTSuratAkhir.value = '';
        if (elTAyatAkhir) elTAyatAkhir.value = '';
        if (elTHal) elTHal.value = '';
        if (elTBar) elTBar.value = '';
        if (elTHalAwal) elTHalAwal.value = '';
        if (elTBarAwal) elTBarAwal.value = '';
        if (elTHalAkhir) elTHalAkhir.value = '';
        if (elTBarAkhir) elTBarAkhir.value = '';

        if (datePill) datePill.style.display = 'none';
        if (matPill) matPill.style.display = 'none';
        if (pillsWrap) {
            var availList = candidateTargets || [];
            if (availList.length > 0) {
                var htmlAvail = '';
                for (var pIdx = 0; pIdx < availList.length; pIdx++) {
                    var av = availList[pIdx];
                    htmlAvail += '<button type="button" class="jm-target-pill-btn" onclick="selectTargetFromCardPill(\'' + prefix + '\', ' + av.id + ')">';
                    htmlAvail += av.nama_materi + ' • ' + av.target_label;
                    htmlAvail += '</button>';
                }
                pillsWrap.innerHTML = htmlAvail;
                pillsWrap.style.display = 'flex';
            } else {
                pillsWrap.style.display = 'none';
                pillsWrap.innerHTML = '';
            }
        }
        var klsSel = document.getElementById('jm_' + prefix + '_kelas');
        if (!klsSel || !klsSel.value) {
            if (titleEl) titleEl.textContent = 'Pilih Kelas Pengajian terlebih dahulu';
            if (subEl) subEl.textContent = 'Target materi kelas akan langsung tampil di kartu ini sesuai Menu Target Pengajian.';
        } else {
            if (titleEl) titleEl.textContent = 'Belum ada target pengajian untuk materi ini';
            if (subEl) subEl.innerHTML = 'Silakan tambahkan target di menu <a href="{{ route("pondok.target.index") }}" style="color:#2563eb;font-weight:700;text-decoration:underline;">Target Pengajian</a> atau langsung isi pencapaian kelas di bawah.';
        }
        syncJurnalMateriMode(prefix);
        if (autoFillCapaian) {
            applyCapaianDefaults(prefix, null);
        } else {
            updateCapaianHint(prefix, null);
        }
        updateLiveIndikator(prefix);
        return;
    }

    if (elRef) elRef.value = targetObj.id;
    var isTargetHadist = targetObj.kategori === 'al_hadist';
    if (elTSurat) elTSurat.value = isTargetHadist ? '' : (targetObj.surat_nomor || 1);
    if (elTAyat) elTAyat.value = isTargetHadist ? '' : (targetObj.ayat || 1);
    if (elTSuratAkhir) elTSuratAkhir.value = isTargetHadist ? '' : (targetObj.surat_akhir_nomor || targetObj.surat_nomor || 1);
    if (elTAyatAkhir) elTAyatAkhir.value = isTargetHadist ? '' : (targetObj.ayat_akhir || targetObj.ayat || 1);
    if (elTHal) elTHal.value = targetObj.target_halaman || targetObj.halaman_akhir || 1;
    if (elTBar) elTBar.value = isTargetHadist ? (targetObj.target_baris || targetObj.baris_akhir || 1) : '';
    if (elTHalAwal) elTHalAwal.value = isTargetHadist ? (targetObj.halaman_awal || 1) : '';
    if (elTBarAwal) elTBarAwal.value = isTargetHadist ? (targetObj.baris_awal || 1) : '';
    if (elTHalAkhir) elTHalAkhir.value = isTargetHadist ? (targetObj.halaman_akhir || targetObj.halaman_awal || 1) : '';
    if (elTBarAkhir) elTBarAkhir.value = isTargetHadist ? (targetObj.baris_akhir || targetObj.baris_awal || 1) : '';

    if (datePill) {
        datePill.textContent = targetObj.tanggal_label;
        datePill.style.display = 'inline-flex';
    }
    if (matPill) {
        matPill.textContent = targetObj.nama_materi;
        matPill.style.display = 'inline-flex';
    }
    if (titleEl) {
        titleEl.textContent = targetObj.target_label;
    }
    if (subEl) {
        var subText = targetObj.nama_kelas;
        if (targetObj.keterangan) {
            subText += ' • ' + targetObj.keterangan;
        }
        subEl.textContent = subText;
    }

    if (pillsWrap) {
        var list = candidateTargets || [];
        if (list.length > 1) {
            var htmlPills = '';
            for (var i = 0; i < list.length; i++) {
                var cand = list[i];
                var isAct = (cand.id === targetObj.id) ? ' active' : '';
                htmlPills += '<button type="button" class="jm-target-pill-btn' + isAct + '" onclick="selectTargetFromCardPill(\'' + prefix + '\', ' + cand.id + ')">';
                htmlPills += cand.nama_materi + ' • ' + cand.target_label;
                htmlPills += '</button>';
            }
            pillsWrap.innerHTML = htmlPills;
            pillsWrap.style.display = 'flex';
        } else {
            pillsWrap.style.display = 'none';
            pillsWrap.innerHTML = '';
        }
    }

    if (elMat && String(elMat.value) !== String(targetObj.materi_id)) {
        elMat.value = String(targetObj.materi_id);
        syncFiSelect(elMat);
    }

    syncJurnalMateriMode(prefix);

    if (autoFillCapaian) {
        applyCapaianDefaults(prefix, targetObj);
    }

    updateLiveIndikator(prefix);
}

function getCandidateTargetsForKelas(kelasId, tanggalStr) {
    if (!kelasId) return [];
    var kId = parseInt(kelasId, 10);
    var classTargets = [];
    for (var i = 0; i < TARGET_LIST.length; i++) {
        if (parseInt(TARGET_LIST[i].kelas_id, 10) === kId) {
            classTargets.push(TARGET_LIST[i]);
        }
    }
    if (classTargets.length === 0) return [];

    if (tanggalStr) {
        var exactDate = [];
        for (var j = 0; j < classTargets.length; j++) {
            if (classTargets[j].tanggal === tanggalStr) {
                exactDate.push(classTargets[j]);
            }
        }
        if (exactDate.length > 0) return exactDate;
    }

    var latestDate = classTargets[0].tanggal;
    var latestList = [];
    for (var m = 0; m < classTargets.length; m++) {
        if (classTargets[m].tanggal === latestDate) {
            latestList.push(classTargets[m]);
        }
    }
    return latestList.length > 0 ? latestList : [classTargets[0]];
}

function selectTargetFromCardPill(prefix, targetId) {
    var tId = parseInt(targetId, 10);
    var found = null;
    for (var i = 0; i < TARGET_LIST.length; i++) {
        if (parseInt(TARGET_LIST[i].id, 10) === tId) {
            found = TARGET_LIST[i];
            break;
        }
    }
    if (!found) return;

    var elKls = document.getElementById('jm_' + prefix + '_kelas');
    var elTgl = document.getElementById('jm_' + prefix + '_tanggal');
    var candidates = getCandidateTargetsForKelas(elKls ? elKls.value : found.kelas_id, elTgl ? elTgl.value : found.tanggal);
    applyTargetToForm(prefix, found, true, candidates);
}

function onJurnalKelasOrTanggalChanged(prefix, autoFillCapaian) {
    var elKls = document.getElementById('jm_' + prefix + '_kelas');
    var elTgl = document.getElementById('jm_' + prefix + '_tanggal');
    var elMat = document.getElementById('jm_' + prefix + '_materi');
    var kelasId = elKls ? elKls.value : '';
    var tanggalStr = elTgl ? elTgl.value : '';

    renderAbsensiList(prefix, kelasId);

    if (!kelasId) {
        applyTargetToForm(prefix, null, false, []);
        return;
    }

    var candidates = getCandidateTargetsForKelas(kelasId, tanggalStr);
    if (candidates.length === 0) {
        applyTargetToForm(prefix, null, autoFillCapaian !== false && prefix === 'add', []);
        return;
    }

    var chosen = candidates[0];
    if (elMat && elMat.value) {
        for (var i = 0; i < candidates.length; i++) {
            if (String(candidates[i].materi_id) === String(elMat.value)) {
                chosen = candidates[i];
                break;
            }
        }
    }

    applyTargetToForm(prefix, chosen, autoFillCapaian !== false, candidates);
}

function onJurnalMateriChanged(prefix) {
    var elKls = document.getElementById('jm_' + prefix + '_kelas');
    var elTgl = document.getElementById('jm_' + prefix + '_tanggal');
    var elMat = document.getElementById('jm_' + prefix + '_materi');
    var kelasId = elKls ? elKls.value : '';
    var tanggalStr = elTgl ? elTgl.value : '';
    var materiId = elMat ? elMat.value : '';

    if (kelasId && materiId) {
        var candidates = getCandidateTargetsForKelas(kelasId, tanggalStr);
        var matched = null;
        for (var i = 0; i < candidates.length; i++) {
            if (String(candidates[i].materi_id) === String(materiId)) {
                matched = candidates[i];
                break;
            }
        }
        if (!matched) {
            for (var j = 0; j < TARGET_LIST.length; j++) {
                if (String(TARGET_LIST[j].kelas_id) === String(kelasId) && String(TARGET_LIST[j].materi_id) === String(materiId)) {
                    matched = TARGET_LIST[j];
                    break;
                }
            }
        }
        if (matched) {
            applyTargetToForm(prefix, matched, prefix === 'add', candidates);
            return;
        }
        // Tidak ada target untuk kombinasi kelas + materi ini: kosongkan target sebelumnya agar tidak bocor,
        // lalu tetap isi capaian otomatis dari jurnal terakhir jika tersedia
        applyTargetToForm(prefix, null, prefix === 'add', candidates);
        return;
    }

    syncJurnalMateriMode(prefix);
    updateCapaianHint(prefix, null);
}

function updateLiveIndikator(prefix) {
    var badge = document.getElementById('jm_' + prefix + '_live_badge');
    var isKhatamChk = document.getElementById('jm_' + prefix + '_is_khatam');
    if (isKhatamChk && isKhatamChk.checked) {
        if (badge) {
            badge.className = 'jm-indikator-badge status-terlampaui';
            badge.textContent = '↑ Terlampaui (Khatam)';
        }
        return;
    }

    var kat = getMateriKategori(prefix);
    var cmp = 0;

    if (kat === 'al_hadist') {
        var tHal = parseInt((document.getElementById('jm_' + prefix + '_target_hal_akhir') || document.getElementById('jm_' + prefix + '_target_hal') || {}).value || '0', 10) || 0;
        var cHal = parseInt((document.getElementById('jm_' + prefix + '_halaman_akhir') || document.getElementById('jm_' + prefix + '_capaian_hal') || {}).value || '0', 10) || 0;
        var tBaris = parseInt((document.getElementById('jm_' + prefix + '_target_baris_akhir') || document.getElementById('jm_' + prefix + '_target_baris') || {}).value || '0', 10) || 0;
        var cBaris = parseInt((document.getElementById('jm_' + prefix + '_baris_akhir') || document.getElementById('jm_' + prefix + '_capaian_baris') || {}).value || '0', 10) || 0;

        if (cHal !== tHal) {
            cmp = cHal > tHal ? 1 : -1;
        } else if (cBaris !== tBaris) {
            cmp = cBaris > tBaris ? 1 : -1;
        }
    } else {
        var tSurat = parseInt((document.getElementById('jm_' + prefix + '_target_surat_akhir') || document.getElementById('jm_' + prefix + '_target_surat') || {}).value || '1', 10) || 1;
        var cSurat = parseInt((document.getElementById('jm_' + prefix + '_capaian_surat_akhir') || document.getElementById('jm_' + prefix + '_capaian_surat') || {}).value || '1', 10) || 1;
        var tAyat = parseInt((document.getElementById('jm_' + prefix + '_target_ayat_akhir') || document.getElementById('jm_' + prefix + '_target_ayat') || {}).value || '1', 10) || 1;
        var cAyat = parseInt((document.getElementById('jm_' + prefix + '_capaian_ayat_akhir') || document.getElementById('jm_' + prefix + '_capaian_ayat') || {}).value || '1', 10) || 1;

        if (cSurat !== tSurat) {
            cmp = cSurat > tSurat ? 1 : -1;
        } else if (cAyat !== tAyat) {
            cmp = cAyat > tAyat ? 1 : -1;
        }
    }

    if (!badge) return;

    badge.className = 'jm-indikator-badge ';
    if (cmp > 0) {
        badge.className += 'status-terlampaui';
        badge.textContent = '↑ Terlampaui';
    } else if (cmp < 0) {
        badge.className += 'status-kurang';
        badge.textContent = '! Kurang';
    } else {
        badge.className += 'status-tercapai';
        badge.textContent = '✓ Tercapai';
    }
}

function jmEscapeHtml(str) {
    return String(str || '').replace(/[&<>"']/g, function (c) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
}

function jmSyncCounterEls(prefix, counts) {
    var keys = ['hadir', 'terlambat', 'izin', 'sakit', 'alpa'];
    for (var k = 0; k < keys.length; k++) {
        var el = document.getElementById('jm_' + prefix + '_cnt_' + keys[k]);
        if (el) el.textContent = counts[keys[k]] || 0;
    }
}

function bindAbsensiContainerEvents(prefix) {
    var container = document.getElementById('jm_' + prefix + '_absensi_container');
    if (!container || container.dataset.jmDelegated === '1') return;
    container.dataset.jmDelegated = '1';
    container.addEventListener('change', function (e) {
        var target = e.target;
        if (!target || target.type !== 'radio') return;
        var row = target.closest('.jm-absensi-row');
        var st = JM_ABSENSI_STATE[prefix];
        if (row && st && st.counts) {
            var prev = row.getAttribute('data-status') || '';
            var next = target.value || '';
            if (prev !== next) {
                if (st.counts.hasOwnProperty(prev) && st.counts[prev] > 0) st.counts[prev]--;
                if (st.counts.hasOwnProperty(next)) st.counts[next]++;
                row.setAttribute('data-status', next);
                jmSyncCounterEls(prefix, st.counts);
                return;
            }
        }
        updateAbsensiCounters(prefix);
    });
}

function renderAbsensiList(prefix, kelasId, overrideMap) {
    var container = document.getElementById('jm_' + prefix + '_absensi_container');
    var countBadge = document.getElementById('jm_' + prefix + '_absensi_count');
    var countersBar = document.getElementById('jm_' + prefix + '_absensi_counters');
    if (!container) return;

    bindAbsensiContainerEvents(prefix);

    var existingMap = overrideMap || {};
    if (!overrideMap && container.getAttribute('data-existing')) {
        try {
            existingMap = JSON.parse(container.getAttribute('data-existing')) || {};
        } catch (e) {
            existingMap = {};
        }
    }

    var list = (kelasId && SANTRI_BY_KELAS[kelasId]) ? SANTRI_BY_KELAS[kelasId] : [];
    if (countBadge) {
        countBadge.textContent = list.length + ' Santri';
    }

    if (!kelasId) {
        if (countersBar) countersBar.style.display = 'none';
        JM_ABSENSI_STATE[prefix] = { counts: { hadir: 0, terlambat: 0, izin: 0, sakit: 0, alpa: 0 }, rows: [] };
        container.innerHTML = '<div style="padding:24px 14px; text-align:center; font-size:12.5px; color:var(--text-secondary);">Pilih Kelas Pengajian terlebih dahulu untuk menampilkan daftar absensi santri.</div>';
        return;
    }

    if (list.length === 0) {
        if (countersBar) countersBar.style.display = 'none';
        JM_ABSENSI_STATE[prefix] = { counts: { hadir: 0, terlambat: 0, izin: 0, sakit: 0, alpa: 0 }, rows: [] };
        container.innerHTML = '<div style="padding:20px 14px; text-align:center; font-size:12.5px; color:var(--text-secondary);">Belum ada santri pada kelas pengajian ini. Silakan atur melalui menu <a href="{{ route("plotting-pengajian.index") }}" style="color:#2563eb;font-weight:700;text-decoration:underline;">Plotting Kelas Pengajian</a>.</div>';
        return;
    }

    var statuses = [
        { val: 'hadir',     lbl: 'H', title: 'Hadir' },
        { val: 'terlambat', lbl: 'T', title: 'Terlambat' },
        { val: 'izin',      lbl: 'I', title: 'Izin' },
        { val: 'sakit',     lbl: 'S', title: 'Sakit' },
        { val: 'alpa',      lbl: 'A', title: 'Alpa' }
    ];

    var counts = { hadir: 0, terlambat: 0, izin: 0, sakit: 0, alpa: 0 };
    var parts = [];
    for (var i = 0; i < list.length; i++) {
        var sw = list[i];
        var chosen = existingMap[sw.id] || sw.default_status || 'hadir';
        if (!counts.hasOwnProperty(chosen)) chosen = 'hadir';
        counts[chosen]++;

        var infoBadge = sw.info_izin
            ? '<span style="font-size:10.5px; font-weight:600; color:#b45309; background:#fef3c7; padding:1px 6px; border-radius:999px; margin-left:6px;">' + jmEscapeHtml(sw.info_izin) + '</span>'
            : '';
        var metaInfo = [];
        if (sw.kamar && sw.kamar !== '-') metaInfo.push('Kamar ' + jmEscapeHtml(sw.kamar));
        if (sw.kelas && sw.kelas !== '-') metaInfo.push('Kelas ' + jmEscapeHtml(sw.kelas));
        var metaStr = metaInfo.length ? '<div style="font-size:11px; color:var(--text-secondary);">' + metaInfo.join(' • ') + '</div>' : '';

        parts.push('<div class="jm-absensi-row" data-status="' + chosen + '" data-santri-name="' + jmEscapeHtml(String(sw.nama_lengkap || '').toLowerCase()) + '">');
        parts.push('<div style="min-width:0; flex:1;"><div style="font-size:13px; font-weight:600; color:var(--text-primary); white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">' + (i + 1) + '. ' + jmEscapeHtml(sw.nama_lengkap) + infoBadge + '</div>' + metaStr + '</div>');
        parts.push('<div class="jm-status-pills">');
        for (var j = 0; j < statuses.length; j++) {
            var st = statuses[j];
            var checked = (chosen === st.val) ? ' checked' : '';
            parts.push('<label class="jm-pill-label" title="' + st.title + '"><input type="radio" name="absensi[' + sw.id + ']" value="' + st.val + '"' + checked + '><span class="jm-pill-btn">' + st.lbl + '</span></label>');
        }
        parts.push('</div></div>');
    }

    container.innerHTML = parts.join('');

    var rowNodes = container.querySelectorAll('.jm-absensi-row');
    var cachedRows = [];
    for (var r = 0; r < rowNodes.length; r++) {
        cachedRows.push({
            el: rowNodes[r],
            name: rowNodes[r].getAttribute('data-santri-name') || ''
        });
    }
    JM_ABSENSI_STATE[prefix] = { counts: counts, rows: cachedRows };

    if (countersBar) countersBar.style.display = 'flex';
    jmSyncCounterEls(prefix, counts);
}

function updateAbsensiCounters(prefix) {
    var container = document.getElementById('jm_' + prefix + '_absensi_container');
    if (!container) return;

    var counts = { hadir: 0, terlambat: 0, izin: 0, sakit: 0, alpa: 0 };
    var checkedRadios = container.querySelectorAll('input[type="radio"]:checked');
    for (var i = 0; i < checkedRadios.length; i++) {
        var val = checkedRadios[i].value;
        if (counts.hasOwnProperty(val)) {
            counts[val]++;
        }
    }

    if (JM_ABSENSI_STATE[prefix]) {
        JM_ABSENSI_STATE[prefix].counts = counts;
    }
    jmSyncCounterEls(prefix, counts);
}

function filterAbsensiRows(prefix, keyword) {
    if (JM_FILTER_TIMERS[prefix]) clearTimeout(JM_FILTER_TIMERS[prefix]);
    JM_FILTER_TIMERS[prefix] = setTimeout(function () {
        var q = String(keyword || '').trim().toLowerCase();
        var st = JM_ABSENSI_STATE[prefix];
        if (st && st.rows && st.rows.length > 0) {
            for (var i = 0; i < st.rows.length; i++) {
                st.rows[i].el.style.display = (!q || st.rows[i].name.indexOf(q) !== -1) ? 'flex' : 'none';
            }
            return;
        }
        var container = document.getElementById('jm_' + prefix + '_absensi_container');
        if (!container) return;
        var rows = container.querySelectorAll('.jm-absensi-row');
        for (var j = 0; j < rows.length; j++) {
            var nm = rows[j].getAttribute('data-santri-name') || '';
            rows[j].style.display = (!q || nm.indexOf(q) !== -1) ? 'flex' : 'none';
        }
    }, 80);
}

function markAllHadir(prefix) {
    var container = document.getElementById('jm_' + prefix + '_absensi_container');
    if (!container) return;
    var radios = container.querySelectorAll('input[type="radio"][value="hadir"]');
    for (var i = 0; i < radios.length; i++) {
        radios[i].checked = true;
        var row = radios[i].closest('.jm-absensi-row');
        if (row) row.setAttribute('data-status', 'hadir');
    }
    var counts = { hadir: radios.length, terlambat: 0, izin: 0, sakit: 0, alpa: 0 };
    if (JM_ABSENSI_STATE[prefix]) {
        JM_ABSENSI_STATE[prefix].counts = counts;
    }
    jmSyncCounterEls(prefix, counts);
}

function openEditJurnalModal(jurnalId, scrollToAbsensi) {
    var item = JURNAL_MAP ? JURNAL_MAP[String(jurnalId)] : null;
    if (!item) return;

    var modal = document.getElementById('modalEditJurnalSingle');
    var form = document.getElementById('formEditJurnalSingle');
    if (!modal || !form) return;

    form.action = item.update_url;

    var setVal = function (id, val) {
        var el = document.getElementById(id);
        if (el) el.value = (val === null || val === undefined) ? '' : String(val);
    };

    setVal('jm_edit_target_ref', item.target_pengajian_id);
    setVal('jm_edit_target_surat', item.target_surat_nomor);
    setVal('jm_edit_target_ayat', item.target_ayat);
    setVal('jm_edit_target_surat_akhir', item.target_surat_akhir_nomor);
    setVal('jm_edit_target_ayat_akhir', item.target_ayat_akhir);
    setVal('jm_edit_target_hal', item.target_halaman);
    setVal('jm_edit_target_baris', item.target_baris);
    setVal('jm_edit_target_hal_awal', item.target_halaman_awal);
    setVal('jm_edit_target_baris_awal', item.target_baris_awal);
    setVal('jm_edit_target_hal_akhir', item.target_halaman_akhir);
    setVal('jm_edit_target_baris_akhir', item.target_baris_akhir);

    var datePill = document.getElementById('jm_edit_card_date_pill');
    var matPill = document.getElementById('jm_edit_card_materi_pill');
    var titleEl = document.getElementById('jm_edit_card_title');
    var subEl = document.getElementById('jm_edit_card_sub');
    var pillsWrap = document.getElementById('jm_edit_card_pills');
    if (datePill) { datePill.textContent = item.tanggal_label; datePill.style.display = 'inline-flex'; }
    if (matPill) { matPill.textContent = item.nama_materi; matPill.style.display = 'inline-flex'; }
    if (titleEl) titleEl.textContent = item.target_label || '-';
    if (subEl) subEl.textContent = item.nama_kelas || '-';
    if (pillsWrap) { pillsWrap.style.display = 'none'; pillsWrap.innerHTML = ''; }

    setVal('jm_edit_tanggal', item.tanggal);
    setVal('jm_edit_sesi', item.sesi_pengajian);
    setVal('jm_edit_kelas', item.kelas_pengajian_id);
    setVal('jm_edit_materi', item.pondok_materi_id);
    setVal('jm_edit_pengajar', item.nama_pengajar);
    setVal('jm_edit_catatan', item.catatan);

    syncFiSelect(document.getElementById('jm_edit_sesi'));
    syncFiSelect(document.getElementById('jm_edit_kelas'));
    syncFiSelect(document.getElementById('jm_edit_materi'));

    syncJurnalMateriMode('edit');

    setVal('jm_edit_capaian_surat', item.capaian_surat_nomor);
    setVal('jm_edit_capaian_ayat', item.capaian_ayat);
    setVal('jm_edit_capaian_surat_akhir', item.capaian_surat_akhir_nomor);
    setVal('jm_edit_capaian_ayat_akhir', item.capaian_ayat_akhir);
    syncFiSelect(document.getElementById('jm_edit_capaian_surat'));
    syncFiSelect(document.getElementById('jm_edit_capaian_surat_akhir'));

    setVal('jm_edit_halaman_awal', item.halaman_awal);
    setVal('jm_edit_baris_awal', item.baris_awal);
    setVal('jm_edit_halaman_akhir', item.halaman_akhir);
    setVal('jm_edit_baris_akhir', item.baris_akhir);

    var chkKhatam = document.getElementById('jm_edit_is_khatam');
    if (chkKhatam) chkKhatam.checked = !!item.is_khatam;
    setVal('jm_edit_lanjutan_materi', item.lanjutan_materi_id);
    setVal('jm_edit_lanjutan_halaman_awal', item.lanjutan_halaman_awal);
    setVal('jm_edit_lanjutan_baris_awal', item.lanjutan_baris_awal);
    setVal('jm_edit_lanjutan_halaman_akhir', item.lanjutan_halaman_akhir);
    setVal('jm_edit_lanjutan_baris_akhir', item.lanjutan_baris_akhir);
    syncFiSelect(document.getElementById('jm_edit_lanjutan_materi'));
    toggleHadistKhatam('edit');

    var searchInp = document.getElementById('jm_edit_absensi_search');
    if (searchInp) searchInp.value = '';
    renderAbsensiList('edit', String(item.kelas_pengajian_id), item.absensi_map || {});
    updateLiveIndikator('edit');

    modal.classList.add('is-active');
    document.body.style.overflow = 'hidden';

    if (scrollToAbsensi) {
        var box = document.getElementById('jm_edit_absensi_box');
        if (box) {
            setTimeout(function () {
                box.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }, 90);
        }
    }
}

function openDeleteJurnalModal(jurnalId) {
    var item = JURNAL_MAP ? JURNAL_MAP[String(jurnalId)] : null;
    if (!item) return;

    var modal = document.getElementById('modalHapusJurnalSingle');
    var form = document.getElementById('formHapusJurnalSingle');
    if (!modal || !form) return;

    form.action = item.delete_url;
    var kLbl = document.getElementById('jm_del_kelas_label');
    var tLbl = document.getElementById('jm_del_tanggal_label');
    if (kLbl) kLbl.textContent = item.nama_kelas || '-';
    if (tLbl) tLbl.textContent = item.tanggal_label || '-';

    modal.classList.add('is-active');
    document.body.style.overflow = 'hidden';
}

function openModalAndScrollAbsensi(jurnalId) {
    openEditJurnalModal(jurnalId, true);
}

function applyTargetByIdToAddModal(targetId) {
    var tId = parseInt(targetId, 10);
    var found = null;
    for (var i = 0; i < TARGET_LIST.length; i++) {
        if (parseInt(TARGET_LIST[i].id, 10) === tId) {
            found = TARGET_LIST[i];
            break;
        }
    }
    if (!found) return;

    var elTgl = document.getElementById('jm_add_tanggal');
    var elKls = document.getElementById('jm_add_kelas');
    if (elTgl) elTgl.value = found.tanggal;
    if (elKls) {
        elKls.value = String(found.kelas_id);
        syncFiSelect(elKls);
        renderAbsensiList('add', elKls.value);
    }

    var candidates = getCandidateTargetsForKelas(found.kelas_id, found.tanggal);
    applyTargetToForm('add', found, true, candidates);
}

document.addEventListener('DOMContentLoaded', function () {
    syncJurnalMateriMode('add');
    var addKls = document.getElementById('jm_add_kelas');
    if (addKls && addKls.value) {
        onJurnalKelasOrTanggalChanged('add', true);
    }

    // Bersihkan daftar absensi modal edit ketika ditutup agar RAM tetap lega di HP memori penuh
    var editModal = document.getElementById('modalEditJurnalSingle');
    if (editModal) {
        editModal.addEventListener('click', function (ev) {
            if (ev.target === editModal || (ev.target && ev.target.closest && ev.target.closest('[data-modal-close]'))) {
                var c = document.getElementById('jm_edit_absensi_container');
                if (c) c.innerHTML = '';
                delete JM_ABSENSI_STATE.edit;
            }
        });
    }

    @if(request()->filled('target_id'))
        applyTargetByIdToAddModal('{{ request('target_id') }}');
        var modal = document.getElementById('modalTambahJurnalMengaji');
        if (modal) {
            modal.classList.add('is-active');
            document.body.style.overflow = 'hidden';
        }
    @endif
});
</script>
@endsection
