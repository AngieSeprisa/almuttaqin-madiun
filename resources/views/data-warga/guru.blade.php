@extends('layouts.app')

@section('title', 'Guru')

@section('header-actions')
@php
    $isFormalLocked       = auth()->check() && !auth()->user()->isYayasan() && !empty($scopedFormal);
    $canManageGuruSekolah = auth()->check() && (auth()->user()->isYayasan() || auth()->user()->canDo('guru_sekolah', 'view'));
    $canManageGuruPondok  = !$isFormalLocked && auth()->check() && (auth()->user()->isYayasan() || auth()->user()->canDo('guru_pondok', 'view'));
@endphp
@if($canManageGuruSekolah || $canManageGuruPondok)
<div class="dw-desktop-header-actions" style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
    @if($canManageGuruPondok)
    <a href="{{ route('guru-pondok.index') }}" class="btn btn-secondary">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px;">
            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
            <polyline points="9 22 9 12 15 12 15 22"></polyline>
        </svg>
        <span>Plotting Guru Pondok</span>
    </a>
    @endif
    @if($canManageGuruSekolah)
    <a href="{{ route('guru-sekolah.index') }}" class="btn btn-primary">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px;">
            <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
            <circle cx="8.5" cy="7" r="4"></circle>
            <line x1="20" y1="8" x2="20" y2="14"></line>
            <line x1="23" y1="11" x2="17" y2="11"></line>
        </svg>
        <span>Kelola Guru Sekolah</span>
    </a>
    @endif
</div>
@endif
@endsection

@section('content')
@php
    $isFormalLocked       = auth()->check() && !auth()->user()->isYayasan() && !empty($scopedFormal);
    $canManageGuruSekolah = auth()->check() && (auth()->user()->isYayasan() || auth()->user()->canDo('guru_sekolah', 'view'));
    $canManageGuruPondok  = !$isFormalLocked && auth()->check() && (auth()->user()->isYayasan() || auth()->user()->canDo('guru_pondok', 'view'));
    $hasGuruBottomBar     = $canManageGuruSekolah || $canManageGuruPondok;
    $activeGuruFilterCnt  = ($sekolahLembagas->count() > 1 && request('lembaga_id') && request('lembaga_id') !== 'semua') ? 1 : 0;
    $activeGuruLembagaLbl = $activeGuruFilterCnt > 0
        ? optional($sekolahLembagas->firstWhere('id', (int) request('lembaga_id')))->singkatan
            ?: optional($sekolahLembagas->firstWhere('id', (int) request('lembaga_id')))->nama
        : null;
@endphp
<div class="dw-page-shell {{ $hasGuruBottomBar ? 'has-mobile-bottom-bar' : '' }}" style="display:flex; flex-direction:column; gap:18px;">

    @if (session('success'))
    <div class="alert-banner alert-success">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:20px;height:20px;flex-shrink:0;">
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
            <polyline points="22 4 12 14.01 9 11.01"></polyline>
        </svg>
        <div>{{ session('success') }}</div>
    </div>
    @endif

    {{-- Kartu Statistik --}}
    @php
        $statPalette = [
            'pondok' => '#059669',
            'smp'    => '#2563eb',
            'sma'    => '#047857',
            'sdit'   => '#0891b2',
            'ra'     => '#d97706',
        ];
        $fallbackPalette = ['#4f46e5', '#0891b2', '#7c3aed', '#db2777', '#ea580c'];
    @endphp
    <div class="dw-desktop-only" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(190px, 1fr)); gap:14px;">
        <div class="form-section-card" style="padding:16px 18px;">
            <div style="font-size:12px; font-weight:600; color:var(--text-secondary);">Total Guru Terdaftar</div>
            <div style="font-size:26px; font-weight:800; color:var(--text-primary); margin-top:4px;">{{ number_format($totalGuru) }}</div>
        </div>
        @foreach($lembagaGuruStats ?? [] as $statIdx => $stat)
            @php
                $kodeKey = strtolower((string) ($stat['kode'] ?? ''));
                $statColor = $statPalette[$kodeKey] ?? $fallbackPalette[$statIdx % count($fallbackPalette)];
            @endphp
            <div class="form-section-card" style="padding:16px 18px;">
                <div style="font-size:12px; font-weight:600; color:{{ $statColor }};">{{ $stat['label'] }}</div>
                <div style="font-size:26px; font-weight:800; color:{{ $statColor }}; margin-top:4px;">{{ number_format($stat['count'] ?? 0) }}</div>
            </div>
        @endforeach
    </div>

    {{-- Filter & Pencarian (Desktop) --}}
    <div class="form-section-card filter-card dw-desktop-only">
        <form action="{{ route('data-warga.guru') }}" method="GET" class="filter-form">
            <div class="filter-group-left">
                @if($sekolahLembagas->count() > 1)
                <div class="filter-select-wrap">
                    <div class="filter-select-icon-left">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px;">
                            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                        </svg>
                    </div>
                    <select name="lembaga_id" class="form-select filter-select" onchange="this.form.submit()">
                        <option value="semua" {{ ($selectedLembagaId === 'semua' || empty($selectedLembagaId)) ? 'selected' : '' }}>Semua Lembaga</option>
                        @foreach($sekolahLembagas as $lemb)
                            <option value="{{ $lemb->id }}" {{ (string) $selectedLembagaId === (string) $lemb->id ? 'selected' : '' }}>
                                {{ $lemb->singkatan ?: $lemb->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @endif

                @if(request('search') || ($sekolahLembagas->count() > 1 && request('lembaga_id') && request('lembaga_id') !== 'semua'))
                <a href="{{ route('data-warga.guru', $sekolahLembagas->count() > 1 ? ['lembaga_id' => 'semua'] : []) }}" class="btn btn-sm btn-secondary filter-btn-reset" title="Reset Filter">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:13px;height:13px;">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                    <span>Reset</span>
                </a>
                @endif
            </div>

            <div class="filter-search-wrap">
                <input type="text" name="search" value="{{ request('search') }}"
                       class="form-control filter-search-input" placeholder="Cari nama guru, NIP, atau mata pelajaran...">
                <button type="submit" class="btn btn-secondary filter-search-btn" title="Cari">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px;">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                </button>
            </div>
        </form>
    </div>

    {{-- Tabel Daftar Guru (Desktop) --}}
    <div class="table-card dw-desktop-only">
        <div class="table-wrapper">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th style="width:52px;">No</th>
                        <th>Nama Guru</th>
                        <th>NIP</th>
                        <th>Lembaga</th>
                        <th>Mapel / Pengajian Diampu</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($gurus as $idx => $guru)
                    @php
                        $lembagaLabels = collect();
                        if ($guru->is_guru_pondok) {
                            $lembagaLabels->push('Pondok');
                        }
                        if ($guru->is_guru_sekolah) {
                            if ($guru->primaryLembaga) {
                                $lbl = $guru->primaryLembaga->singkatan ?: $guru->primaryLembaga->nama;
                                if (!$lembagaLabels->contains($lbl)) {
                                    $lembagaLabels->push($lbl);
                                }
                            }
                            foreach ($guru->lembagas as $l) {
                                $lbl = $l->singkatan ?: $l->nama;
                                if ($l->isFormalSchool() && !$lembagaLabels->contains($lbl)) {
                                    $lembagaLabels->push($lbl);
                                }
                            }
                        }
                        $mapelList = $guru->is_guru_sekolah ? array_values(array_filter(array_map('trim', explode(',', (string) $guru->mata_pelajaran)))) : [];
                        $pondokKelasLabels = [];
                        if ($guru->is_guru_pondok) {
                            foreach ($guru->daftar_kelas_pengajian_ids as $kId) {
                                if (!empty($kelasPengajianMap[$kId])) {
                                    $pondokKelasLabels[] = $kelasPengajianMap[$kId];
                                }
                            }
                        }
                        $pondokMateriList = $guru->is_guru_pondok ? $guru->daftar_materi_pondok : [];
                    @endphp
                    <tr>
                        <td>{{ $gurus->firstItem() + $idx }}</td>
                        <td>
                            <div style="font-weight:700; color:var(--text-primary); font-size:13.5px;">{{ $guru->name }}</div>
                            @if($guru->email)
                                <div style="font-size:12px; color:var(--text-muted); margin-top:2px;">{{ $guru->email }}</div>
                            @endif
                        </td>
                        <td style="font-family:monospace; font-size:12.5px;">{{ $guru->nip ?: '-' }}</td>
                        <td>
                            @if($lembagaLabels->isNotEmpty())
                                <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                                    @foreach($lembagaLabels as $lbl)
                                        @php
                                            $badgeClass = strtolower($lbl) === 'smp' ? 'smp' : (strtolower($lbl) === 'sma' ? 'sma' : 'pondok');
                                        @endphp
                                        <span class="badge-lembaga badge-lembaga-{{ $badgeClass }}">{{ $lbl }}</span>
                                    @endforeach
                                </div>
                            @else
                                <span style="color:var(--text-muted); font-size:12px;">-</span>
                            @endif
                        </td>
                        <td>
                            @if(!empty($mapelList) || !empty($pondokKelasLabels) || !empty($pondokMateriList))
                                <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                                    @foreach($mapelList as $m)
                                        <span style="display:inline-flex; align-items:center; padding:3px 9px; border-radius:6px; background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; font-size:12px; font-weight:600;">
                                            {{ $m }}
                                        </span>
                                    @endforeach
                                    @foreach($pondokKelasLabels as $kLbl)
                                        <span style="display:inline-flex; align-items:center; padding:3px 9px; border-radius:6px; background:#ecfdf5; color:#047857; border:1px solid #a7f3d0; font-size:12px; font-weight:600;">
                                            {{ $kLbl }}
                                        </span>
                                    @endforeach
                                    @foreach($pondokMateriList as $pm)
                                        <span style="display:inline-flex; align-items:center; padding:3px 9px; border-radius:6px; background:#f0fdf4; color:#15803d; border:1px solid #bbf7d0; font-size:12px; font-weight:600;">
                                            {{ $pm }}
                                        </span>
                                    @endforeach
                                </div>
                            @else
                                <span style="color:var(--text-muted); font-size:12px;">-</span>
                            @endif
                        </td>
                        <td>
                            <span class="status-pill status-sudah_kembali" style="font-size:11.5px;">Aktif</span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" style="padding:36px 16px; text-align:center;">
                            <div style="font-size:14px; font-weight:700; color:var(--text-primary);">Belum ada data guru terdaftar</div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($gurus->total() > 0)
        <div style="padding:12px 16px; border-top:1px solid var(--border-subtle);">
            {{ $gurus->links() }}
        </div>
        @endif
    </div>

    {{-- TAMPILAN MOBILE FLUTTER (<= 768px) — DATA GURU --}}
    <div class="fl-dw-mobile-only" id="guruMobileFlutterView">
        {{-- Hero Total Guru + Strip Horizontal per Lembaga --}}
        <div class="fl-dw-hero">
            <div>
                <div class="fl-dw-hero-label">Total Guru Terdaftar</div>
                <div class="fl-dw-hero-num">{{ number_format($totalGuru) }}</div>
            </div>
            <div class="fl-dw-hero-icon">
                <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
            </div>
        </div>

        @if(!empty($lembagaGuruStats))
        <div class="fl-dw-stat-strip">
            @foreach($lembagaGuruStats as $statIdx => $stat)
                @php
                    $kodeKey = strtolower((string) ($stat['kode'] ?? ''));
                    $statColor = $statPalette[$kodeKey] ?? $fallbackPalette[$statIdx % count($fallbackPalette)];
                @endphp
                <div class="fl-dw-stat-chip-card">
                    <div class="fl-dw-stat-chip-lbl" style="color:{{ $statColor }};">{{ $stat['label'] }}</div>
                    <div class="fl-dw-stat-chip-num" style="color:{{ $statColor }};">{{ number_format($stat['count'] ?? 0) }}</div>
                </div>
            @endforeach
        </div>
        @endif

        {{-- Search Pill + Filter Button --}}
        <form action="{{ route('data-warga.guru') }}" method="GET" class="fl-dw-search-row">
            @if($sekolahLembagas->count() > 1 && request()->filled('lembaga_id'))
                <input type="hidden" name="lembaga_id" value="{{ request('lembaga_id') }}">
            @endif
            <div class="fl-dw-search-box">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="search" name="search" value="{{ request('search') }}" class="fl-dw-search-input" placeholder="Cari guru, NIP, atau mapel...">
            </div>
            @if($sekolahLembagas->count() > 1)
            <button type="button" class="fl-dw-filter-btn {{ $activeGuruFilterCnt > 0 ? 'has-filter' : '' }}" onclick="openDwSheet('guruFilterSheet')">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
                    <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                </svg>
                <span>Filter</span>
                @if($activeGuruFilterCnt > 0)
                    <span class="fl-dw-filter-dot">{{ $activeGuruFilterCnt }}</span>
                @endif
            </button>
            @endif
        </form>

        <div class="fl-dw-meta-strip">
            <span style="font-size:12px; font-weight:700; color:#64748b;">
                {{ $gurus->total() }} Guru
                @if($gurus->hasPages()) &bull; Hal {{ $gurus->currentPage() }}/{{ $gurus->lastPage() }} @endif
            </span>
            @if($activeGuruLembagaLbl || request()->filled('search'))
            <div class="fl-dw-chips">
                @if($activeGuruLembagaLbl)
                    <span class="fl-dw-chip-tag">{{ $activeGuruLembagaLbl }}</span>
                @endif
                <a href="{{ route('data-warga.guru', $sekolahLembagas->count() > 1 ? ['lembaga_id' => 'semua'] : []) }}" class="fl-dw-chip-reset">Reset &times;</a>
            </div>
            @endif
        </div>

        {{-- Kartu Daftar Guru --}}
        @forelse($gurus as $guru)
            @php
                $lembagaLabels = collect();
                if ($guru->is_guru_pondok) {
                    $lembagaLabels->push('Pondok');
                }
                if ($guru->is_guru_sekolah) {
                    if ($guru->primaryLembaga) {
                        $lbl = $guru->primaryLembaga->singkatan ?: $guru->primaryLembaga->nama;
                        if (!$lembagaLabels->contains($lbl)) $lembagaLabels->push($lbl);
                    }
                    foreach ($guru->lembagas as $l) {
                        $lbl = $l->singkatan ?: $l->nama;
                        if ($l->isFormalSchool() && !$lembagaLabels->contains($lbl)) $lembagaLabels->push($lbl);
                    }
                }
                $mapelList = $guru->is_guru_sekolah ? array_values(array_filter(array_map('trim', explode(',', (string) $guru->mata_pelajaran)))) : [];
                $pondokKelasLabels = [];
                if ($guru->is_guru_pondok) {
                    foreach ($guru->daftar_kelas_pengajian_ids as $kId) {
                        if (!empty($kelasPengajianMap[$kId])) $pondokKelasLabels[] = $kelasPengajianMap[$kId];
                    }
                }
                $pondokMateriList = $guru->is_guru_pondok ? $guru->daftar_materi_pondok : [];
                $parts = preg_split('/\s+/', trim((string) $guru->name)) ?: [];
                $initials = strtoupper(mb_substr($parts[0] ?? 'G', 0, 1) . mb_substr($parts[1] ?? ($parts[0] ?? ''), $parts[1] ?? null ? 0 : 1, 1));
            @endphp
            <div class="fl-dw-card">
                <div class="fl-dw-card-head">
                    <div class="fl-dw-avatar">{{ $initials }}</div>
                    <div class="fl-dw-head-info">
                        <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:8px;">
                            <div class="fl-dw-name">{{ $guru->name }}</div>
                            <span class="status-pill status-sudah_kembali" style="font-size:10.5px; padding:2px 8px; flex-shrink:0;">Aktif</span>
                        </div>
                        @if($guru->email)
                            <div class="fl-dw-sub">{{ $guru->email }}</div>
                        @endif
                        @if($guru->nip)
                            <div class="fl-dw-sub" style="font-family:monospace;">NIP: {{ $guru->nip }}</div>
                        @endif
                    </div>
                </div>

                @if($lembagaLabels->isNotEmpty())
                <div class="fl-dw-badges">
                    @foreach($lembagaLabels as $lbl)
                        @php $badgeClass = strtolower($lbl) === 'smp' ? 'smp' : (strtolower($lbl) === 'sma' ? 'sma' : 'pondok'); @endphp
                        <span class="badge-lembaga badge-lembaga-{{ $badgeClass }}">{{ $lbl }}</span>
                    @endforeach
                </div>
                @endif

                @if(!empty($mapelList) || !empty($pondokKelasLabels) || !empty($pondokMateriList))
                <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap; padding-top:6px; border-top:1px solid #f1f5f9;">
                    @foreach($mapelList as $m)
                        <span style="display:inline-flex; align-items:center; padding:3px 9px; border-radius:8px; background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; font-size:11.5px; font-weight:600;">{{ $m }}</span>
                    @endforeach
                    @foreach($pondokKelasLabels as $kLbl)
                        <span style="display:inline-flex; align-items:center; padding:3px 9px; border-radius:8px; background:#ecfdf5; color:#047857; border:1px solid #a7f3d0; font-size:11.5px; font-weight:600;">{{ $kLbl }}</span>
                    @endforeach
                    @foreach($pondokMateriList as $pm)
                        <span style="display:inline-flex; align-items:center; padding:3px 9px; border-radius:8px; background:#f0fdf4; color:#15803d; border:1px solid #bbf7d0; font-size:11.5px; font-weight:600;">{{ $pm }}</span>
                    @endforeach
                </div>
                @endif
            </div>
        @empty
            <div class="fl-dw-empty">
                <div style="font-weight:700; color:#334155; margin-bottom:4px;">Belum ada data guru terdaftar</div>
                <div>Coba ubah filter atau kata kunci pencarian.</div>
            </div>
        @endforelse

        @if($gurus->total() > 0)
            <div style="padding:4px 0 8px;">{{ $gurus->links() }}</div>
        @endif
    </div>
</div>

@if($hasGuruBottomBar)
<div class="fl-dw-bottom-bar" id="guruMobileBottomBar">
    @if($canManageGuruPondok)
    <a href="{{ route('guru-pondok.index') }}" class="fl-dw-fab-secondary">
        <span>Guru Pondok</span>
    </a>
    @endif
    @if($canManageGuruSekolah)
    <a href="{{ route('guru-sekolah.index') }}" class="fl-dw-fab-primary">
        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.2">
            <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
            <circle cx="8.5" cy="7" r="4"></circle>
            <line x1="20" y1="8" x2="20" y2="14"></line>
            <line x1="23" y1="11" x2="17" y2="11"></line>
        </svg>
        <span>Kelola Guru Sekolah</span>
    </a>
    @endif
</div>
@endif

@if($sekolahLembagas->count() > 1)
<div class="fl-dw-sheet-backdrop" id="dwSheetBackdrop" onclick="closeDwSheets()"></div>
<div class="fl-dw-bottom-sheet" id="guruFilterSheet">
    <div class="fl-dw-sheet-handle"></div>
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
        <h3 style="margin:0; font-size:16px; font-weight:800; color:#0f172a;">Filter Data Guru</h3>
        <button type="button" onclick="closeDwSheets()" style="border:none; background:none; font-size:22px; color:#64748b;">&times;</button>
    </div>
    <form action="{{ route('data-warga.guru') }}" method="GET" style="display:flex; flex-direction:column; gap:12px;">
        @if(request()->filled('search'))
            <input type="hidden" name="search" value="{{ request('search') }}">
        @endif
        <div>
            <label for="mobGuruLembaga" style="display:block; font-size:12.5px; font-weight:700; color:#334155; margin-bottom:5px;">Lembaga</label>
            <select name="lembaga_id" id="mobGuruLembaga" class="form-select">
                <option value="semua" {{ ($selectedLembagaId === 'semua' || empty($selectedLembagaId)) ? 'selected' : '' }}>Semua Lembaga</option>
                @foreach($sekolahLembagas as $lemb)
                    <option value="{{ $lemb->id }}" {{ (string) $selectedLembagaId === (string) $lemb->id ? 'selected' : '' }}>
                        {{ $lemb->singkatan ?: $lemb->nama }}
                    </option>
                @endforeach
            </select>
        </div>
        <div style="display:grid; grid-template-columns:1fr 1.6fr; gap:10px; margin-top:4px;">
            <a href="{{ route('data-warga.guru', ['lembaga_id' => 'semua']) }}" class="fl-dw-fab-secondary" style="justify-content:center;">Reset</a>
            <button type="submit" class="fl-dw-fab-primary">Terapkan Filter</button>
        </div>
    </form>
</div>
<script>
    function openDwSheet(id) {
        closeDwSheets();
        document.getElementById('dwSheetBackdrop')?.classList.add('open');
        document.getElementById(id)?.classList.add('open');
    }
    function closeDwSheets() {
        if (window.closeAllFiSelects) window.closeAllFiSelects();
        document.getElementById('dwSheetBackdrop')?.classList.remove('open');
        document.querySelectorAll('.fl-dw-bottom-sheet.open').forEach(el => el.classList.remove('open'));
    }
</script>
@endif
@endsection

