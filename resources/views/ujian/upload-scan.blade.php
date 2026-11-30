@extends('layouts.app')

@section('title', 'Koreksi LJK Otomatis' . ($ujian ? ': ' . $ujian->nama_ujian : ''))

@section('header-actions')
@if($ujian)
<div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
    <a href="{{ route('ujian.hasil', $ujian->id) }}" class="btn btn-secondary" style="display:inline-flex; align-items:center; gap:6px; padding:7px 14px; font-size:13px; border-radius:8px;">
        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M18 20V10M12 20V4M6 20v-6"></path>
        </svg>
        <span>Lihat Rekap Hasil</span>
    </a>
    <a href="{{ route('ujian.cetak-ljk', $ujian->id) }}" target="_blank" class="btn btn-secondary" style="display:inline-flex; align-items:center; gap:6px; padding:7px 14px; font-size:13px; border-radius:8px;">
        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2">
            <polyline points="6 9 6 2 18 2 18 9"></polyline>
            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
            <rect x="6" y="14" width="12" height="8"></rect>
        </svg>
        <span>Cetak LJK</span>
    </a>
    <a href="{{ route('ujian.soal') }}" class="btn btn-secondary" style="display:inline-flex; align-items:center; gap:6px; padding:7px 14px; font-size:13px; border-radius:8px;">
        &larr; Soal Ujian
    </a>
</div>
@endif
@endsection

@section('content')
<style>
    .upload-container {
        width: 100%;
    }
    .koreksi-step-card {
        background: var(--bg-surface, #ffffff);
        border: 1px solid var(--border-light, #e2e8f0);
        border-radius: 14px;
        padding: 18px 20px;
        margin-bottom: 16px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
    }
    .koreksi-step-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 14px;
    }
    .koreksi-step-title {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .koreksi-step-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 3px 10px;
        border-radius: 999px;
        background: #eff6ff;
        color: #1d4ed8;
        font-size: 11.5px;
        font-weight: 800;
        letter-spacing: 0.03em;
        text-transform: uppercase;
    }
    .koreksi-filter-grid {
        display: grid;
        grid-template-columns: 180px 210px 1fr;
        gap: 10px;
        align-items: end;
    }
    @media (max-width: 900px) {
        .koreksi-filter-grid {
            grid-template-columns: 1fr;
        }
    }
    .koreksi-field-lbl {
        display: block;
        font-size: 11.5px;
        font-weight: 700;
        color: #475569;
        margin-bottom: 5px;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }
    .koreksi-select {
        width: 100%;
        padding: 8px 12px;
        font-size: 13px;
        border: 1px solid #cbd5e1;
        border-radius: 9px;
        background: #ffffff;
        color: #0f172a;
        box-sizing: border-box;
    }
    .koreksi-select:focus {
        outline: none;
        border-color: #0052FF;
        box-shadow: 0 0 0 3px rgba(0, 82, 255, 0.12);
    }
    .active-target-banner {
        background: linear-gradient(135deg, #eff6ff 0%, #f8fafc 100%);
        border: 1.5px solid #93c5fd;
        border-radius: 14px;
        padding: 16px 20px;
        margin-bottom: 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
    }
    .active-target-pills {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
        margin-top: 6px;
    }
    .target-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 700;
    }
    .target-pill-mapel {
        background: #1d4ed8;
        color: #ffffff;
        font-size: 13px;
        padding: 5px 12px;
    }
    .target-pill-kelas {
        background: #dbeafe;
        color: #1e40af;
    }
    .target-pill-soal {
        background: #ecfdf5;
        color: #065f46;
        border: 1px solid #a7f3d0;
    }
    .target-pill-guard {
        background: #ffffff;
        color: #334155;
        border: 1px solid #cbd5e1;
        font-weight: 600;
    }
    .mismatch-inline-banner {
        display: none;
        background: #fffbeb;
        border: 1.5px solid #f59e0b;
        border-radius: 14px;
        padding: 16px 20px;
        margin-bottom: 18px;
        color: #78350f;
    }
    .dropzone-box {
        background: var(--bg-surface, #ffffff);
        border: 2px dashed #0052FF;
        border-radius: 16px;
        padding: 36px 24px;
        text-align: center;
        cursor: pointer;
        transition: all 0.2s ease;
        position: relative;
    }
    .dropzone-box:hover, .dropzone-box.dragover {
        background: #f0f6ff;
        border-color: #003ecb;
        transform: translateY(-2px);
    }
    .dropzone-target-chip {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 6px 14px;
        border-radius: 999px;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1e40af;
        font-size: 12.5px;
        font-weight: 700;
        margin-bottom: 16px;
    }
    .dropzone-icon-circle {
        width: 64px;
        height: 64px;
        margin: 0 auto 14px;
        border-radius: 50%;
        background: #eff6ff;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #0052FF;
    }
    .guide-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px 20px;
        margin-top: 24px;
    }
    .guide-step {
        display: flex;
        gap: 12px;
        align-items: flex-start;
        margin-bottom: 10px;
        font-size: 13px;
        color: #475569;
    }
    .guide-step-num {
        width: 22px;
        height: 22px;
        border-radius: 50%;
        background: #0052FF;
        color: #fff;
        font-weight: 700;
        font-size: 11px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .progress-card {
        background: var(--bg-surface, #ffffff);
        border: 1px solid var(--border-light, #e2e8f0);
        border-radius: 14px;
        padding: 24px;
        margin-top: 20px;
        display: none;
    }
    .progress-bar-bg {
        width: 100%;
        height: 10px;
        background: #e2e8f0;
        border-radius: 999px;
        overflow: hidden;
        margin: 14px 0 10px;
    }
    .progress-bar-fill {
        height: 100%;
        width: 0%;
        background: linear-gradient(90deg, #0052FF, #00C49F);
        border-radius: 999px;
        transition: width 0.3s ease;
    }
    .result-card {
        background: var(--bg-surface, #ffffff);
        border: 1px solid var(--border-light, #e2e8f0);
        border-radius: 14px;
        padding: 22px;
        margin-top: 20px;
        display: none;
    }
    .result-filter-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        margin: 14px 0 12px;
        padding: 10px 14px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
    }
    .result-filter-pills {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
    }
    .rf-pill {
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #475569;
        font-size: 12px;
        font-weight: 700;
        padding: 5px 12px;
        border-radius: 999px;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .rf-pill.active {
        background: #0052FF;
        color: #ffffff;
        border-color: #0052FF;
    }
    .rf-pill.rf-warn.active {
        background: #d97706;
        border-color: #d97706;
        color: #ffffff;
    }
    .manual-check-callout {
        display: none;
        background: #fffbeb;
        border: 1px solid #fcd34d;
        border-left: 4px solid #f59e0b;
        color: #92400e;
        padding: 11px 14px;
        border-radius: 10px;
        font-size: 12.5px;
        margin-bottom: 12px;
        line-height: 1.45;
    }
    .btn-cek-manual {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 6px 11px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
        border: 1px solid transparent;
        transition: all 0.15s ease;
        white-space: nowrap;
    }
    .btn-cek-manual-warn {
        background: #fef3c7;
        border-color: #f59e0b;
        color: #92400e;
    }
    .btn-cek-manual-warn:hover {
        background: #f59e0b;
        color: #ffffff;
    }
    .btn-cek-manual-soft {
        background: #eff6ff;
        border-color: #bfdbfe;
        color: #1d4ed8;
    }
    .btn-cek-manual-soft:hover {
        background: #1d4ed8;
        color: #ffffff;
    }
    .koreksi-tabs {
        display: flex;
        gap: 8px;
        margin-bottom: 18px;
        border-bottom: 2px solid #e2e8f0;
    }
    .koreksi-tab-btn {
        padding: 10px 18px;
        font-size: 13.5px;
        font-weight: 700;
        color: #64748b;
        background: transparent;
        border: none;
        border-bottom: 3px solid transparent;
        margin-bottom: -2px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        border-radius: 8px 8px 0 0;
        transition: all 0.15s ease;
    }
    .koreksi-tab-btn:hover {
        color: #0052FF;
    }
    .koreksi-tab-btn.active {
        color: #0052FF;
        border-bottom-color: #0052FF;
        background: #eff6ff;
    }
    .essay-panel-card {
        background: var(--bg-surface, #ffffff);
        border: 1px solid var(--border-light, #e2e8f0);
        border-radius: 14px;
        padding: 20px 22px;
        margin-bottom: 18px;
    }
    .essay-score-input {
        width: 96px;
        padding: 6px 10px;
        font-size: 13.5px;
        font-weight: 700;
        text-align: center;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #ffffff;
        color: #0f172a;
    }
    .essay-score-input:focus {
        outline: none;
        border-color: #7c3aed;
        box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.15);
    }

    /* Modal Cek & Koreksi Jawaban Manual */
    .cm-modal-overlay {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.58);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 1060;
        padding: 16px;
    }
    .cm-modal-card {
        background: #ffffff;
        border-radius: 16px;
        width: 100%;
        max-width: 880px;
        max-height: 90vh;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        box-shadow: 0 24px 48px rgba(15, 23, 42, 0.25);
    }
    .cm-modal-head {
        padding: 16px 22px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        flex-shrink: 0;
        background: #ffffff;
    }
    .cm-modal-body {
        padding: 16px 22px;
        overflow-y: auto;
        flex: 1 1 auto;
        min-height: 0;
    }
    .cm-modal-foot {
        padding: 14px 22px;
        border-top: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        background: #f8fafc;
        flex-shrink: 0;
    }
    .cm-q-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(158px, 1fr));
        gap: 10px;
    }
    .cm-q-card {
        border: 1.5px solid #e2e8f0;
        border-radius: 10px;
        padding: 9px 10px;
        background: #f8fafc;
        transition: border-color 0.15s ease, background 0.15s ease;
    }
    .cm-q-card.is-ganda {
        border-color: #f59e0b;
        background: #fffbeb;
        box-shadow: 0 0 0 2px rgba(245, 158, 11, 0.15);
    }
    .cm-q-card.is-kosong {
        border-color: #cbd5e1;
        background: #f1f5f9;
    }
    .cm-opt-btn {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        border: 1.5px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        font-size: 11.5px;
        font-weight: 800;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: all 0.12s ease;
    }
    .cm-opt-btn:hover {
        border-color: #0052FF;
        color: #0052FF;
    }
    .cm-opt-btn.selected {
        background: #0052FF;
        border-color: #0052FF;
        color: #ffffff;
    }
    .cm-opt-btn.is-kunci-hint:not(.selected) {
        border-style: dashed;
        border-color: #10b981;
    }
    .cm-opt-clear {
        width: 24px;
        height: 28px;
        border-radius: 6px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #94a3b8;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .cm-opt-clear:hover {
        border-color: #ef4444;
        color: #ef4444;
        background: #fef2f2;
    }
</style>

@php
    $groupedUjians = ($ujians ?? collect())->groupBy(function ($u) {
        $kelasLabel = $u->kelas?->nama_kelas ?? 'Tanpa Kelas';
        $lembagaTag = $u->kelas?->lembaga?->singkatan ?: ($u->kelas?->jenjang ?: '');
        return $lembagaTag !== '' ? "Kelas {$kelasLabel} ({$lembagaTag})" : "Kelas {$kelasLabel}";
    });
@endphp

<div class="upload-container">
    @if(session('success'))
        <div style="background:#ecfdf5; border:1px solid #a7f3d0; color:#065f46; padding:12px 16px; border-radius:10px; margin-bottom:16px; font-size:14px; display:flex; align-items:center; gap:8px;">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="20 6 9 17 4 12"></polyline>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div style="background:#fef2f2; border:1px solid #fecaca; color:#991b1b; padding:12px 16px; border-radius:10px; margin-bottom:16px; font-size:14px;">
            {{ session('error') }}
        </div>
    @endif

    {{-- LANGKAH 1: PILIH KELAS, MATA PELAJARAN & UJIAN --}}
    @if(($allUjiansCount ?? ($ujians?->count() ?? 0)) > 0)
    <div class="koreksi-step-card">
        <div class="koreksi-step-head">
            <div class="koreksi-step-title">
                <span class="koreksi-step-badge">Langkah 1</span>
                <div>
                    <div style="font-size:14.5px; font-weight:800; color:#0f172a;">Pilih Kelas &amp; Mata Pelajaran yang Akan Dikoreksi</div>
                    <div style="font-size:12px; color:#64748b;">Pastikan kelas dan mata pelajaran sesuai dengan tumpukan lembar LJK yang akan Anda unggah.</div>
                </div>
            </div>
            <div style="display:flex; align-items:center; gap:10px;">
                @if(!empty($filterKelasId) || !empty($filterMapelId))
                    <a href="{{ route('ujian.koreksi') }}" style="font-size:12px; font-weight:700; color:#dc2626; text-decoration:none;">Reset Filter</a>
                @endif
                <span style="font-size:12px; color:#64748b;">Menampilkan <strong>{{ $ujians->count() }}</strong> dari {{ $allUjiansCount ?? $ujians->count() }} ujian</span>
            </div>
        </div>

        <form method="GET" action="{{ route('ujian.koreksi') }}" id="koreksiFilterForm">
            <div class="koreksi-filter-grid">
                <div>
                    <label for="koreksiFilterKelas" class="koreksi-field-lbl">Filter Kelas</label>
                    <select name="filter_kelas_id" id="koreksiFilterKelas" class="koreksi-select no-fi-select" onchange="onKoreksiFilterChanged()">
                        <option value="">Semua Kelas</option>
                        @foreach(($kelasOptions ?? collect()) as $kOpt)
                            <option value="{{ $kOpt->id }}" {{ (int) ($filterKelasId ?? 0) === (int) $kOpt->id ? 'selected' : '' }}>
                                Kelas {{ $kOpt->nama_kelas }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="koreksiFilterMapel" class="koreksi-field-lbl">Filter Mata Pelajaran</label>
                    <select name="filter_mapel_id" id="koreksiFilterMapel" class="koreksi-select no-fi-select" onchange="onKoreksiFilterChanged()">
                        <option value="">Semua Mapel</option>
                        @foreach(($mapelOptions ?? collect()) as $mOpt)
                            <option value="{{ $mOpt->id }}" {{ (int) ($filterMapelId ?? 0) === (int) $mOpt->id ? 'selected' : '' }}>
                                {{ $mOpt->mata_pelajaran }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="selectUjian" class="koreksi-field-lbl">Pilih Ujian Aktif</label>
                    <select name="ujian_id" id="selectUjian" class="koreksi-select no-fi-select" style="font-weight:700; border-color:#93c5fd; background:#f8fbff;" onchange="if(this.value) this.form.submit();">
                        @forelse($groupedUjians as $groupLabel => $groupItems)
                            <optgroup label="{{ $groupLabel }}">
                                @foreach($groupItems as $u)
                                    @php
                                        $mLabel = $u->mapel?->mata_pelajaran ?? 'Mapel -';
                                        $kLabel = $u->kelas?->nama_kelas ?? '-';
                                        $sLabel = $u->ringkasan_soal . ($u->hasPg() ? " ({$u->jumlah_opsi} Opsi)" : '');
                                    @endphp
                                    <option value="{{ $u->id }}" {{ ($ujian && $ujian->id == $u->id) ? 'selected' : '' }}>
                                        {{ $mLabel }} — {{ $u->nama_ujian }} [Kelas {{ $kLabel }} • {{ $sLabel }}]
                                    </option>
                                @endforeach
                            </optgroup>
                        @empty
                            <option value="">Tidak ada ujian yang cocok dengan filter</option>
                        @endforelse
                    </select>
                </div>
            </div>
        </form>
    </div>
    @endif

    @if(!$ujian)
    <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:14px; padding:48px 24px; text-align:center; color:#64748b;">
        <svg viewBox="0 0 24 24" width="48" height="48" fill="none" stroke="#94a3b8" stroke-width="1.5" style="margin-bottom:16px;">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
            <polyline points="14 2 14 8 20 8"></polyline>
        </svg>
        <h3 style="font-size:16px; font-weight:700; color:#1e293b; margin:0 0 8px;">Belum Ada Ujian yang Dipilih</h3>
        <p style="font-size:13px; margin:0 auto 16px; max-width:420px;">Silakan buat ujian baru, ubah filter kelas/mapel di atas, atau unggah soal terlebih dahulu sebelum melakukan koreksi scan LJK.</p>
        <a href="{{ route('ujian.soal') }}" class="btn btn-primary" style="font-size:13px; padding:8px 18px; border-radius:8px;">
            Ke Menu Soal Ujian
        </a>
    </div>
    @else
    @php
        $weights = $ujian->getEffectiveWeights();
        $resolvedTab = ($activeTab ?? 'omr');
        if (!$ujian->hasEssay()) {
            $resolvedTab = 'omr';
        } elseif (!$ujian->hasPg()) {
            $resolvedTab = 'essay';
        }
        $hasilsBySiswa = $hasilsBySiswa ?? collect();
        $essayDinilaiCount = $hasilsBySiswa->whereNotNull('nilai_essay')->count();
        $activeMapelNama = $ujian->mapel?->mata_pelajaran ?? '-';
        $activeKelasNama = $ujian->kelas?->nama_kelas ?? '-';
        $activeSoalRingkas = $ujian->ringkasan_soal . ($ujian->hasPg() ? " ({$ujian->jumlah_opsi} Opsi)" : '');
    @endphp

    {{-- BANNER TARGET AKTIF (SANGAT JELAS AGAR TIDAK SALAH MAPEL) --}}
    <div class="active-target-banner">
        <div>
            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                <span class="koreksi-step-badge" style="background:#1d4ed8; color:#ffffff;">Langkah 2 • Target Aktif</span>
                <span style="font-size:12px; color:#475569; font-weight:600;">{{ $ujian->kode_ujian }}</span>
                @if($ujian->hasEssay())
                    <span class="badge" style="background:#f5f3ff; color:#6d28d9; font-weight:700; padding:2px 8px; border-radius:6px; font-size:11px;">
                        Bobot PG {{ $weights['pg'] }}% &bull; Essay {{ $weights['essay'] }}%
                    </span>
                @endif
            </div>
            <h2 style="font-size:18px; font-weight:800; margin:6px 0 2px; color:#0f172a;">{{ $ujian->nama_ujian }}</h2>
            <div class="active-target-pills">
                <span class="target-pill target-pill-mapel">Mapel: {{ $activeMapelNama }}</span>
                <span class="target-pill target-pill-kelas">Kelas {{ $activeKelasNama }}</span>
                <span class="target-pill target-pill-soal">{{ $activeSoalRingkas }}</span>
                <span class="target-pill target-pill-guard" title="Jika file scan LJK yang diunggah milik mapel/ujian lain, sistem otomatis berhenti dan menawarkan pindah ke ujian yang benar.">
                    🛡️ Verifikasi Mapel Otomatis Aktif
                </span>
            </div>
            <div style="font-size:12px; color:#475569; margin-top:6px;">
                Guru Pengampu: <strong>{{ $ujian->guru?->name ?? '-' }}</strong>
            </div>
        </div>
        <div style="text-align:right; background:#ffffff; border:1px solid #bfdbfe; border-radius:12px; padding:10px 16px; min-width:130px;">
            <span style="font-size:11.5px; color:#64748b; font-weight:600;">Sudah Dikoreksi</span>
            <div style="font-size:22px; font-weight:800; color:#0052FF; line-height:1.2; margin-top:2px;">
                <span id="headerSudahDikoreksi">{{ $pesertaDikoreksiCount ?? ($ujian->hasils_count ?? 0) }}</span>
                <span style="font-size:12.5px; font-weight:500; color:#64748b;">Siswa</span>
            </div>
        </div>
    </div>

    {{-- Banner Peringatan Salah Mapel (muncul otomatis jika user mengunggah LJK ujian lain) --}}
    <div id="mismatchInlineBanner" class="mismatch-inline-banner">
        <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:14px; flex-wrap:wrap;">
            <div style="flex:1; min-width:240px;">
                <div style="font-size:14.5px; font-weight:800; color:#92400e; margin-bottom:4px;">
                    ⚠️ Berkas LJK Tidak Cocok dengan Mata Pelajaran Aktif!
                </div>
                <div id="mismatchInlineText" style="font-size:13px; line-height:1.5; color:#78350f;"></div>
            </div>
            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                <a id="mismatchSwitchBtn" href="#" class="btn btn-primary" style="font-size:13px; padding:8px 16px; border-radius:8px; font-weight:700; text-decoration:none;">
                    Pindah ke Ujian yang Benar &rarr;
                </a>
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('mismatchInlineBanner').style.display='none'" style="font-size:12.5px; padding:8px 12px; border-radius:8px;">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    @if($ujian->hasEssay())
    <div class="koreksi-tabs">
        @if($ujian->hasPg())
        <button type="button" id="tabBtnOmr" class="koreksi-tab-btn {{ $resolvedTab === 'omr' ? 'active' : '' }}" onclick="switchKoreksiTab('omr')">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                <polyline points="17 8 12 3 7 8"></polyline>
                <line x1="12" y1="3" x2="12" y2="15"></line>
            </svg>
            <span>Koreksi LJK (PG)</span>
        </button>
        @endif
        <button type="button" id="tabBtnEssay" class="koreksi-tab-btn {{ $resolvedTab === 'essay' ? 'active' : '' }}" onclick="switchKoreksiTab('essay')">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M12 20h9"></path>
                <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
            </svg>
            <span>Input &amp; Upload Nilai Essay ({{ $essayDinilaiCount }}/{{ ($siswasHadir ?? $siswasKelas)->count() }})</span>
        </button>
    </div>
    @endif

    <div id="panelOmr" style="display:{{ $resolvedTab === 'omr' ? 'block' : 'none' }};">
    <!-- Dropzone Area -->
    <div class="dropzone-box" id="dropzoneBox" onclick="document.getElementById('fileInput').click()">
        <input type="file" id="fileInput" name="file_scan" accept=".pdf,.jpg,.jpeg,.png,.webp" multiple style="display:none;" onchange="handleFileSelected(this.files)">

        <div class="dropzone-target-chip">
            <span>Mengoreksi untuk:</span>
            <span>{{ $activeMapelNama }} &bull; Kelas {{ $activeKelasNama }} &bull; {{ $activeSoalRingkas }}</span>
        </div>

        <div class="dropzone-icon-circle">
            <svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                <polyline points="17 8 12 3 7 8"></polyline>
                <line x1="12" y1="3" x2="12" y2="15"></line>
            </svg>
        </div>

        <h3 style="font-size:16px; font-weight:700; color:#1e293b; margin:0 0 6px;">
            Pilih atau Tarik File Hasil Scan LJK {{ $activeMapelNama }} ke Sini
        </h3>
        <p style="font-size:13px; color:#64748b; margin:0 auto 16px; max-width:560px;">
            Mendukung <strong>PDF multi-halaman</strong> (baik ukuran asli maupun hasil kompresi kecil) serta gambar <strong>JPG/PNG</strong>. Setiap halaman dirender beresolusi tinggi secara lokal, dicek kecocokan mapelnya, lalu dikoreksi satu per satu.
        </p>

        <button type="button" class="btn btn-primary" style="padding:9px 22px; font-size:13px; border-radius:8px; pointer-events:none;">
            Pilih Berkas LJK ({{ $activeMapelNama }})
        </button>
    </div>

    <!-- Progress Card -->
    <div class="progress-card" id="progressCard">
        <div style="display:flex; justify-content:space-between; align-items:center;">
            <div>
                <strong style="font-size:15px; color:#1e293b;" id="progressTitle">Mengunggah file scan...</strong>
                <div style="font-size:13px; color:#64748b;" id="progressSubtitle">Mohon tunggu, berkas sedang diproses.</div>
            </div>
            <span style="font-size:16px; font-weight:700; color:#0052FF;" id="progressPercent">0%</span>
        </div>

        <div class="progress-bar-bg">
            <div class="progress-bar-fill" id="progressBarFill"></div>
        </div>

        <div style="display:flex; align-items:center; gap:8px; font-size:12px; color:#64748b; margin-top:8px;">
            <svg class="spinner-icon" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" style="animation:spin 1s linear infinite;">
                <circle cx="12" cy="12" r="10" stroke-opacity="0.25"></circle>
                <path d="M12 2a10 10 0 0 1 10 10" stroke="#0052FF"></path>
            </svg>
            <span id="progressStep">Sedang memproses halaman secara berurutan...</span>
        </div>
    </div>

    <!-- Results Card -->
    <div class="result-card" id="resultCard">
        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:14px; flex-wrap:wrap; gap:12px;">
            <div style="display:flex; align-items:center; gap:10px;">
                <div style="width:38px; height:38px; border-radius:50%; background:#ecfdf5; color:#059669; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                </div>
                <div>
                    <h3 style="font-size:16px; font-weight:700; margin:0; color:#1e293b;">Koreksi Selesai &mdash; {{ $activeMapelNama }} (Kelas {{ $activeKelasNama }})</h3>
                    <p style="font-size:13px; color:#64748b; margin:2px 0 0;" id="resultSummaryText">Hasil pemindaian berhasil diproses.</p>
                </div>
            </div>

            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <button type="button" class="btn btn-secondary" onclick="resetUploadForm()" style="font-size:13px; padding:7px 14px; border-radius:8px;">
                    Unggah Lagi
                </button>
                <a href="{{ route('ujian.hasil', $ujian->id) }}" class="btn btn-primary" style="font-size:13px; padding:7px 16px; border-radius:8px; display:inline-flex; align-items:center; gap:6px;">
                    <span>Buka Rekapitulasi Nilai &rarr;</span>
                </a>
            </div>
        </div>

        <div id="manualCheckCallout" class="manual-check-callout">
            <strong>Apa arti status "Perlu Cek Manual"?</strong> Artinya pada lembar tersebut terdeteksi <strong>jawaban ganda</strong> (misal dua bulatan dihitamkan atau bekas hapusan kurang bersih) atau <strong>nama siswa belum terbaca</strong>. Klik tombol <strong>Cek &amp; Edit Jawaban</strong> pada baris terkait untuk memilih jawaban yang benar langsung di sini tanpa perlu pindah halaman.
        </div>

        <div class="result-filter-bar">
            <div class="result-filter-pills">
                <button type="button" id="rfAll" class="rf-pill active" onclick="setResultFilter('all')">Semua (<span id="rfCountAll">0</span>)</button>
                <button type="button" id="rfManual" class="rf-pill rf-warn" onclick="setResultFilter('perlu_cek_manual')">Perlu Cek Manual (<span id="rfCountManual">0</span>)</button>
                <button type="button" id="rfValid" class="rf-pill" onclick="setResultFilter('valid')">Valid (<span id="rfCountValid">0</span>)</button>
            </div>
            <input type="text" id="resultSearchInput" class="koreksi-select" style="width:230px; padding:6px 11px; font-size:12.5px;" placeholder="Cari nama siswa atau halaman..." oninput="renderScanResultRows()">
        </div>

        <div class="table-card no-fi-enhance" style="margin-top:8px;">
            <div class="table-wrapper">
                <table id="resultTable" class="modern-table no-filament-table" data-no-filament-table="true">
                    <thead>
                        <tr>
                            <th style="width:62px; text-align:center;">Hal</th>
                            <th>Nama Siswa &amp; Catatan Scan</th>
                            <th style="width:72px; text-align:center;">Benar</th>
                            <th style="width:72px; text-align:center;">Salah</th>
                            <th style="width:74px; text-align:center;">Kosong</th>
                            <th style="width:82px; text-align:center;">Nilai</th>
                            <th style="width:140px; text-align:center;">Status Scan</th>
                            <th style="width:160px; text-align:center;">Aksi Cek Manual</th>
                        </tr>
                    </thead>
                    <tbody id="resultTableBody">
                        <!-- Populated via JS -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Panduan Pemindaian LJK -->
    <div class="guide-box">
        <h4 style="font-size:14px; font-weight:700; color:#1e293b; margin:0 0 12px; display:flex; align-items:center; gap:8px;">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="16" x2="12" y2="12"></line>
                <line x1="12" y1="8" x2="12.01" y2="8"></line>
            </svg>
            Petunjuk Pemindaian Scanner LJK Agar Akurasi Maksimal:
        </h4>
        <div class="guide-step">
            <span class="guide-step-num">1</span>
            <div><strong>Pastikan Kelas &amp; Mata Pelajaran Sudah Sesuai:</strong> Sistem membaca QR/Barcode pada lembar LJK dan otomatis mencegah pemindaian jika berkas yang diunggah berasal dari ujian/mapel lain.</div>
        </div>
        <div class="guide-step">
            <span class="guide-step-num">2</span>
            <div><strong>4 Kotak Sudut (Fiducial Markers) Terlihat Jelas:</strong> Jangan sampai terpotong saat scan. File PDF hasil kompresi tetap didukung dengan kalibrasi adaptif &amp; mikro-penyelarasan otomatis.</div>
        </div>
        <div class="guide-step">
            <span class="guide-step-num">3</span>
            <div><strong>Tindaklanjuti Status "Perlu Cek Manual":</strong> Klik tombol <strong>Cek &amp; Edit Jawaban</strong> pada baris kuning untuk memperbaiki nomor yang terdeteksi ganda atau kosong, lalu simpan agar status otomatis menjadi <strong>Valid</strong>.</div>
        </div>
    </div>
    </div><!-- /#panelOmr -->

    @if($ujian->hasEssay())
    <div id="panelEssay" style="display:{{ $resolvedTab === 'essay' ? 'block' : 'none' }};">
        {{-- Card A: Upload Excel Nilai Essay --}}
        <div class="essay-panel-card">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:14px; margin-bottom:14px;">
                <div>
                    <h3 style="font-size:15.5px; font-weight:700; color:#1e293b; margin:0 0 4px;">Upload Nilai Essay via Excel (.xlsx / .csv)</h3>
                    <p style="font-size:12.5px; color:#64748b; margin:0;">
                        Unduh template Excel yang sudah memuat daftar siswa kelas ini, isi kolom <strong>Nilai Essay (0-100)</strong>, lalu unggah kembali. Nilai Akhir dihitung otomatis (PG {{ $weights['pg'] }}% + Essay {{ $weights['essay'] }}%).
                    </p>
                </div>
                <a href="{{ route('ujian.template-essay', $ujian->id) }}" class="btn btn-secondary" style="display:inline-flex; align-items:center; gap:6px; padding:8px 14px; font-size:13px; border-radius:8px; background:#ecfdf5; border-color:#a7f3d0; color:#065f46; font-weight:600;">
                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                        <polyline points="7 10 12 15 17 10"></polyline>
                        <line x1="12" y1="15" x2="12" y2="3"></line>
                    </svg>
                    <span>Unduh Template Excel</span>
                </a>
            </div>

            <form method="POST" action="{{ route('ujian.upload-essay', $ujian->id) }}" enctype="multipart/form-data" style="display:flex; align-items:center; gap:10px; flex-wrap:wrap; background:#f8fafc; border:1px dashed #cbd5e1; border-radius:10px; padding:12px 14px;">
                @csrf
                <input type="file" name="file_essay" accept=".xlsx,.xls,.csv" required style="flex:1; min-width:220px; font-size:13px; color:#334155;">
                <button type="submit" class="btn btn-primary" style="padding:8px 18px; font-size:13px; border-radius:8px; font-weight:600; display:inline-flex; align-items:center; gap:6px;">
                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                        <polyline points="17 8 12 3 7 8"></polyline>
                        <line x1="12" y1="3" x2="12" y2="15"></line>
                    </svg>
                    <span>Upload Nilai Essay</span>
                </button>
            </form>
        </div>

        {{-- Card B: Input Langsung Nilai Essay per Siswa --}}
        <div class="essay-panel-card" style="padding:0; overflow:hidden;">
            <form method="POST" action="{{ route('ujian.save-essay', $ujian->id) }}">
                @csrf
                <div style="padding:16px 20px; border-bottom:1px solid var(--border-light, #e2e8f0); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                    <div>
                        <h3 style="font-size:15.5px; font-weight:700; color:#1e293b; margin:0 0 2px;">Input Langsung Nilai Essay Siswa</h3>
                        <div style="font-size:12.5px; color:#64748b;">
                            Masukkan nilai essay skala <strong>0 - 100</strong>. Nilai Akhir terhitung otomatis sesuai bobot PG {{ $weights['pg'] }}% &amp; Essay {{ $weights['essay'] }}%.
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary" style="padding:8px 18px; font-size:13px; border-radius:8px; font-weight:600;">
                        Simpan Nilai Essay
                    </button>
                </div>

                <div class="table-wrapper">
                    <table class="modern-table">
                        <thead>
                            <tr>
                                <th style="width:50px; text-align:center;">No</th>
                                <th style="width:140px;">NISN</th>
                                <th>Nama Siswa</th>
                                @if($ujian->hasPg())
                                    <th style="width:120px; text-align:center;">Nilai PG ({{ $weights['pg'] }}%)</th>
                                @endif
                                <th style="width:150px; text-align:center;">Nilai Essay ({{ $weights['essay'] }}%)</th>
                                <th style="width:130px; text-align:center;">Nilai Akhir</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($siswasKelas as $idx => $sw)
                                @php
                                    $absentInfo = ($absentMap ?? [])[(int) $sw->id] ?? null;
                                    $hasilSw = $absentInfo ? null : $hasilsBySiswa->get($sw->id);
                                    $valPg = $hasilSw && $hasilSw->nilai_pg !== null ? (float) $hasilSw->nilai_pg : 0.0;
                                    $valEssay = $hasilSw && $hasilSw->nilai_essay !== null ? (float) $hasilSw->nilai_essay : null;
                                    $valAkhir = $hasilSw ? (float) $hasilSw->nilai_akhir : $ujian->hitungNilaiAkhir($valPg, $valEssay);
                                @endphp
                                <tr style="{{ $absentInfo ? 'background:#fffbeb; opacity:0.82;' : '' }}">
                                    <td style="text-align:center; color:var(--text-muted); font-weight:600;">{{ $idx + 1 }}</td>
                                    <td style="font-family:monospace; color:var(--text-secondary); font-weight:600;">{{ $sw->nisn ?: '-' }}</td>
                                    <td class="cell-nama">
                                        <div style="font-weight:700; color:var(--text-primary); font-size:13.5px; display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                            <span>{{ $sw->nama_lengkap }}</span>
                                            @if($absentInfo)
                                                <span style="display:inline-flex; padding:2px 8px; border-radius:999px; font-size:11px; font-weight:700; background:#fef3c7; color:#92400e; border:1px solid #fcd34d;">
                                                    Tidak Hadir ({{ $absentInfo['label'] }})
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    @if($ujian->hasPg())
                                        <td style="text-align:center; font-weight:700; color:#1d4ed8; font-size:14px;">
                                            {{ ($hasilSw && !$absentInfo) ? number_format($valPg, 1) : '-' }}
                                        </td>
                                    @endif
                                    <td style="text-align:center;">
                                        @if($absentInfo)
                                            <span style="font-size:12px; color:#b45309; font-weight:600;">Tidak ikut ujian</span>
                                        @else
                                            <input type="number"
                                                   step="0.01"
                                                   min="0"
                                                   max="100"
                                                   name="nilai_essay[{{ $sw->id }}]"
                                                   class="essay-score-input"
                                                   value="{{ $valEssay !== null ? $valEssay : '' }}"
                                                   placeholder="0 - 100"
                                                   data-pg="{{ $valPg }}"
                                                   data-target="preview_akhir_{{ $sw->id }}"
                                                   oninput="updateEssayPreview(this)">
                                        @endif
                                    </td>
                                    <td style="text-align:center;">
                                        @if($absentInfo)
                                            <span style="font-size:13px; color:#94a3b8; font-weight:700;">-</span>
                                        @else
                                            <span id="preview_akhir_{{ $sw->id }}" style="font-size:15px; font-weight:800; color:{{ $valAkhir >= 75 ? '#16a34a' : ($valAkhir >= 60 ? '#ca8a04' : '#64748b') }};">
                                                {{ number_format($valAkhir, 1) }}
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="cell-empty">Belum ada siswa aktif terdaftar pada kelas ujian ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($siswasKelas->isNotEmpty())
                <div style="padding:14px 20px; border-top:1px solid var(--border-light, #e2e8f0); background:#f8fafc; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                    <span style="font-size:12.5px; color:#64748b;">Pastikan menekan tombol simpan setelah selesai menginput nilai.</span>
                    <button type="submit" class="btn btn-primary" style="padding:8px 22px; font-size:13px; border-radius:8px; font-weight:600;">
                        Simpan Nilai Essay
                    </button>
                </div>
                @endif
            </form>
        </div>
    </div>
    @endif
    @endif
</div>

{{-- MODAL CEK & KOREKSI MANUAL JAWABAN PG LANGSUNG DI HALAMAN KOREKSI --}}
@if($ujian && $ujian->hasPg())
<div id="modalCekManual" class="cm-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="cmModalTitle">
    <div class="cm-modal-card">
        <div class="cm-modal-head">
            <div>
                <h3 id="cmModalTitle" style="font-size:16px; font-weight:800; margin:0; color:#0f172a;">Cek &amp; Koreksi Manual Jawaban</h3>
                <div id="cmModalSubtitle" style="font-size:12.5px; color:#64748b; margin-top:3px;">Memeriksa jawaban siswa</div>
            </div>
            <button type="button" onclick="closeCekManualModal()" style="border:none; background:#f1f5f9; width:32px; height:32px; border-radius:8px; font-size:20px; line-height:1; cursor:pointer; color:#64748b;">&times;</button>
        </div>

        <div class="cm-modal-body">
            <div id="cmNoteBox" style="background:#fffbeb; border:1px solid #fcd34d; border-radius:10px; padding:10px 14px; font-size:12.5px; color:#92400e; margin-bottom:14px; line-height:1.5;"></div>

            <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; margin-bottom:12px;">
                <div class="result-filter-pills">
                    <button type="button" id="cmFilterAll" class="rf-pill active" onclick="setModalQuestionFilter('all')">Semua Nomor ({{ $ujian->jumlah_soal }})</button>
                    <button type="button" id="cmFilterIssue" class="rf-pill rf-warn" onclick="setModalQuestionFilter('issue')">Hanya Ganda / Bermasalah (<span id="cmIssueCount">0</span>)</button>
                    <button type="button" id="cmFilterKosong" class="rf-pill" onclick="setModalQuestionFilter('kosong')">Kosong (<span id="cmKosongCount">0</span>)</button>
                </div>
                <div style="font-size:11.5px; color:#64748b;">
                    Lingkaran garis putus-putus hijau = Kunci Jawaban &bull; Klik <strong>&times;</strong> untuk mengosongkan
                </div>
            </div>

            <div id="cmQuestionGrid" class="cm-q-grid"></div>
        </div>

        <div class="cm-modal-foot">
            <div id="cmLiveScore" style="font-size:13px; color:#334155; font-weight:600;">
                Benar: <strong style="color:#059669;" id="cmPrevBenar">0</strong> &bull;
                Salah: <strong style="color:#dc2626;" id="cmPrevSalah">0</strong> &bull;
                Kosong: <strong style="color:#64748b;" id="cmPrevKosong">0</strong> &bull;
                Nilai PG: <strong style="color:#0052FF; font-size:15px;" id="cmPrevNilai">0</strong>
            </div>
            <div style="display:flex; gap:8px;">
                <button type="button" class="btn btn-secondary" onclick="closeCekManualModal()" style="font-size:13px; padding:8px 16px; border-radius:8px;">Batal</button>
                <button type="button" id="cmSaveBtn" class="btn btn-primary" onclick="saveCekManualModal()" style="font-size:13px; padding:8px 18px; border-radius:8px; font-weight:700;">
                    Simpan &amp; Tandai Valid
                </button>
            </div>
        </div>
    </div>
</div>
@endif

<style>
@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}
</style>

<!-- PDF.js, jsQR & ZBar WebAssembly (Self-hosted dengan fallback CDN) -->
<script src="{{ asset('js/vendor/pdfjs/pdf.min.js') }}"
        onerror="this.onerror=null;this.src='https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js'"></script>
<script src="{{ asset('js/vendor/jsqr/jsqr.js') }}"
        onerror="this.onerror=null;this.src='https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js'"></script>
<script src="{{ asset('js/vendor/zbar/zbar-wasm.js') }}"
        onerror="this.onerror=null;this.src='https://cdn.jsdelivr.net/npm/@undecaf/zbar-wasm@0.9.15/dist/index.js'"></script>
<script src="{{ asset('js/vendor/zbar/barcode-detector-polyfill.js') }}"
        onerror="this.onerror=null;this.src='https://cdn.jsdelivr.net/npm/@undecaf/barcode-detector-polyfill@0.9.21/dist/index.js'"></script>

<script>
    function onKoreksiFilterChanged() {
        const form = document.getElementById('koreksiFilterForm');
        const sel = document.getElementById('selectUjian');
        if (sel) sel.value = '';
        if (form) form.submit();
    }
</script>

@if($ujian)
<script>
    const dropzone = document.getElementById('dropzoneBox');
    const fileInput = document.getElementById('fileInput');
    const progressCard = document.getElementById('progressCard');
    const progressBarFill = document.getElementById('progressBarFill');
    const progressPercent = document.getElementById('progressPercent');
    const progressTitle = document.getElementById('progressTitle');
    const progressSubtitle = document.getElementById('progressSubtitle');
    const progressStep = document.getElementById('progressStep');
    const resultCard = document.getElementById('resultCard');
    const resultTableBody = document.getElementById('resultTableBody');
    const resultSummaryText = document.getElementById('resultSummaryText');

    const ACTIVE_UJIAN_ID = {{ (int) $ujian->id }};
    const ACTIVE_UJIAN_KODE = @json($ujian->kode_ujian);
    const ACTIVE_UJIAN_MAPEL = @json($activeMapelNama);
    const ACTIVE_UJIAN_KELAS = @json($activeKelasNama);
    const ACTIVE_UJIAN_SOAL = @json($activeSoalRingkas);
    const JUMLAH_SOAL_PG = {{ (int) $ujian->jumlah_soal }};
    const JUMLAH_OPSI_PG = {{ (int) $ujian->jumlah_opsi }};
    const OPSI_LETTERS = JUMLAH_OPSI_PG >= 5 ? ['A', 'B', 'C', 'D', 'E'] : ['A', 'B', 'C', 'D'];
    const KUNCI_MAP = @json($kunciMap ?? []);
    const BOBOT_MAP = @json($bobotMap ?? []);
    const BOBOT_BENAR_DEFAULT = {{ (float) ($ujian->bobot_benar ?? 1.0) }};
    const UJIAN_LOOKUP = @json($ujianLookup ?? []);

    const PROCESS_SCAN_URL = '{{ route('ujian.process-scan', $ujian->id) }}';
    const ASSIGN_SISWA_URL = '{{ route('ujian.assign-hasil-siswa', $ujian->id) }}';
    const UPDATE_MANUAL_URL_PATTERN = '{{ route('ujian.update-hasil-manual', [$ujian->id, ':hasil_id']) }}';
    const SISWAS_KELAS = @json($siswasHadir ?? $siswasKelas ?? []);
    const CSRF_TOKEN = '{{ csrf_token() }}';
    const PDF_WORKER_URL = '{{ asset('js/vendor/pdfjs/pdf.worker.min.js') }}';

    // State hasil scan untuk pembaruan real-time & modal cek manual
    let scanResultsList = [];
    let activeResultFilter = 'all';
    let modalEditingHalaman = null;
    let modalDraftAnswers = {};
    let modalQuestionFilter = 'all';

    if (typeof window.BarcodeDetector === 'undefined' && typeof barcodeDetectorPolyfill !== 'undefined') {
        window.BarcodeDetector = barcodeDetectorPolyfill.BarcodeDetectorPolyfill;
    }

    let qrDetectorInstance = null;

    function configurePdfJsWorker() {
        if (window.pdfjsLib && window.pdfjsLib.GlobalWorkerOptions) {
            window.pdfjsLib.GlobalWorkerOptions.workerSrc = PDF_WORKER_URL;
        }
    }

    ['dragenter', 'dragover'].forEach(eventName => {
        dropzone.addEventListener(eventName, (e) => {
            e.preventDefault();
            e.stopPropagation();
            dropzone.classList.add('dragover');
        });
    });

    ['dragleave', 'drop'].forEach(eventName => {
        dropzone.addEventListener(eventName, (e) => {
            e.preventDefault();
            e.stopPropagation();
            dropzone.classList.remove('dragover');
        });
    });

    dropzone.addEventListener('drop', (e) => {
        const dt = e.dataTransfer;
        const files = dt.files;
        if (files && files.length > 0) {
            handleFileSelected(files);
        }
    });

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function updateProgress(pct, title, subtitle, step) {
        const safePct = Math.max(0, Math.min(100, Math.round(pct)));
        progressBarFill.style.width = safePct + '%';
        progressPercent.textContent = safePct + '%';
        if (title !== undefined) progressTitle.textContent = title;
        if (subtitle !== undefined) progressSubtitle.textContent = subtitle;
        if (step !== undefined) progressStep.textContent = step;
    }

    /**
     * Cek cepat apakah payload QR/Barcode yang terbaca di browser milik ujian/mapel lain
     */
    function detectClientSideExamMismatch(qrPayload) {
        if (!qrPayload || typeof qrPayload !== 'string') return null;
        const trimmed = qrPayload.trim();
        let detectedId = null;
        let detectedKode = null;

        try {
            const parsed = JSON.parse(trimmed);
            if (parsed && parsed.u) detectedId = Number(parsed.u);
            if (parsed && parsed.k) detectedKode = String(parsed.k).trim();
        } catch (e) {}

        if (!detectedId) {
            const m = trimmed.match(/^LJK-(\d+)-(\d{1,6})$/i);
            if (m) detectedId = Number(m[1]);
        }

        if (detectedId && detectedId !== ACTIVE_UJIAN_ID) {
            const info = UJIAN_LOOKUP[String(detectedId)];
            if (info) {
                return {
                    detected_ujian_id: info.id,
                    detected_ujian_nama: info.nama,
                    detected_ujian_mapel: info.mapel,
                    detected_ujian_kelas: info.kelas,
                    detected_ujian_soal: info.soal,
                    detected_ujian_url: info.url,
                    expected_ujian_mapel: ACTIVE_UJIAN_MAPEL,
                    expected_ujian_kelas: ACTIVE_UJIAN_KELAS,
                    expected_ujian_soal: ACTIVE_UJIAN_SOAL,
                };
            }
        }

        if (detectedKode && detectedKode.toUpperCase() !== String(ACTIVE_UJIAN_KODE || '').toUpperCase()) {
            const matchByKode = Object.values(UJIAN_LOOKUP).find(
                u => String(u.kode || '').toUpperCase() === detectedKode.toUpperCase()
            );
            if (matchByKode && Number(matchByKode.id) !== ACTIVE_UJIAN_ID) {
                return {
                    detected_ujian_id: matchByKode.id,
                    detected_ujian_nama: matchByKode.nama,
                    detected_ujian_mapel: matchByKode.mapel,
                    detected_ujian_kelas: matchByKode.kelas,
                    detected_ujian_soal: matchByKode.soal,
                    detected_ujian_url: matchByKode.url,
                    expected_ujian_mapel: ACTIVE_UJIAN_MAPEL,
                    expected_ujian_kelas: ACTIVE_UJIAN_KELAS,
                    expected_ujian_soal: ACTIVE_UJIAN_SOAL,
                };
            }
        }

        return null;
    }

    /**
     * Tampilkan peringatan tegas salah mata pelajaran + tombol 1-klik pindah ke ujian yang benar
     */
    function showExamMismatchDialog(info) {
        progressCard.style.display = 'none';
        dropzone.style.display = 'block';
        fileInput.value = '';

        const detMapel = info.detected_ujian_mapel || '-';
        const detKelas = info.detected_ujian_kelas || '-';
        const detSoal = info.detected_ujian_soal || '';
        const detNama = info.detected_ujian_nama || detMapel;
        const expMapel = info.expected_ujian_mapel || ACTIVE_UJIAN_MAPEL;
        const expKelas = info.expected_ujian_kelas || ACTIVE_UJIAN_KELAS;
        const expSoal = info.expected_ujian_soal || ACTIVE_UJIAN_SOAL;
        const switchUrl = info.detected_ujian_url || '';

        // Tampilkan juga banner inline persisten di atas dropzone
        const banner = document.getElementById('mismatchInlineBanner');
        const bannerText = document.getElementById('mismatchInlineText');
        const switchBtn = document.getElementById('mismatchSwitchBtn');
        if (banner && bannerText) {
            bannerText.innerHTML =
                `LJK yang Anda unggah terdeteksi milik <strong>${escapeHtml(detMapel)} (Kelas ${escapeHtml(detKelas)}${detSoal ? ' • ' + escapeHtml(detSoal) : ''})</strong>, ` +
                `sedangkan ujian yang sedang aktif adalah <strong>${escapeHtml(expMapel)} (Kelas ${escapeHtml(expKelas)} • ${escapeHtml(expSoal)})</strong>. ` +
                `Pemindaian dihentikan otomatis agar tidak merusak nilai mata pelajaran yang salah.`;
            if (switchBtn && switchUrl) {
                switchBtn.href = switchUrl;
                switchBtn.textContent = `Pindah ke ${detMapel} (Kelas ${detKelas}) →`;
                switchBtn.style.display = 'inline-flex';
            } else if (switchBtn) {
                switchBtn.style.display = 'none';
            }
            banner.style.display = 'block';
        }

        if (window.Swal) {
            Swal.fire({
                toast: false,
                position: 'center',
                icon: 'warning',
                title: 'Mata Pelajaran LJK Tidak Cocok!',
                html: `
                    <div style="text-align:left; font-size:13.5px; line-height:1.55; color:#334155;">
                        <div style="background:#eff6ff; border:1px solid #93c5fd; border-radius:10px; padding:10px 12px; margin-bottom:10px;">
                            <div style="font-size:11px; font-weight:800; color:#1d4ed8; text-transform:uppercase;">LJK yang Anda Unggah:</div>
                            <div style="font-weight:800; color:#0f172a; font-size:14.5px;">${escapeHtml(detMapel)} &bull; Kelas ${escapeHtml(detKelas)}</div>
                            <div style="font-size:12px; color:#475569;">${escapeHtml(detNama)}${detSoal ? ' • ' + escapeHtml(detSoal) : ''}</div>
                        </div>
                        <div style="background:#fef2f2; border:1px solid #fecaca; border-radius:10px; padding:10px 12px; margin-bottom:10px;">
                            <div style="font-size:11px; font-weight:800; color:#b91c1c; text-transform:uppercase;">Ujian yang Sedang Dipilih Sekarang:</div>
                            <div style="font-weight:800; color:#0f172a; font-size:14px;">${escapeHtml(expMapel)} &bull; Kelas ${escapeHtml(expKelas)}</div>
                            <div style="font-size:12px; color:#475569;">${escapeHtml(expSoal)}</div>
                        </div>
                        <div style="font-size:12.5px; color:#64748b;">
                            Pemindaian dihentikan otomatis dan <strong>nilai tidak disimpan</strong> agar tidak menimpa mata pelajaran yang salah.
                        </div>
                    </div>
                `,
                showCancelButton: true,
                confirmButtonText: switchUrl ? `Pindah ke ${detMapel} (${detKelas})` : 'Mengerti',
                cancelButtonText: 'Tutup',
                confirmButtonColor: '#0052FF',
                cancelButtonColor: '#64748b',
                timer: undefined,
                showConfirmButton: true,
            }).then((res) => {
                if (res.isConfirmed && switchUrl) {
                    window.location.href = switchUrl;
                }
            });
        } else {
            const go = confirm(
                `Salah Mata Pelajaran!\n\nLJK yang diunggah: ${detMapel} (Kelas ${detKelas})\nUjian aktif: ${expMapel} (Kelas ${expKelas})\n\nPindah ke halaman koreksi ${detMapel} sekarang?`
            );
            if (go && switchUrl) {
                window.location.href = switchUrl;
            }
        }
    }

    /**
     * Ekspor canvas menjadi JPEG berkualitas tinggi dengan batas aman < 1.65 MB
     * (menjaga ketajaman bulatan & mencegah double-compression blur pada PDF hasil kompresi)
     */
    function canvasToSafeJpegBlob(canvas) {
        return new Promise((resolve, reject) => {
            const qualities = [0.92, 0.86, 0.78];
            let idx = 0;

            function tryNext() {
                canvas.toBlob((blob) => {
                    if (!blob) {
                        reject(new Error('Gagal mengonversi halaman ke gambar JPEG.'));
                        return;
                    }
                    if (blob.size <= 1650 * 1024 || idx >= qualities.length - 1) {
                        resolve(blob);
                    } else {
                        idx++;
                        tryNext();
                    }
                }, 'image/jpeg', qualities[idx]);
            }

            tryNext();
        });
    }

    /**
     * Tingkatkan kontras grayscale untuk membantu pembacaan QR/Barcode pada PDF hasil kompresi kecil
     */
    function stretchContrastImageData(imgData, binarize) {
        const src = imgData.data;
        const len = src.length;
        const out = new ImageData(imgData.width, imgData.height);
        const dst = out.data;
        const hist = new Uint32Array(256);
        const totalPx = len / 4;

        for (let i = 0; i < len; i += 4) {
            const g = Math.round(0.299 * src[i] + 0.587 * src[i + 1] + 0.114 * src[i + 2]);
            hist[g]++;
        }

        let acc = 0;
        let lo = 0;
        let hi = 255;
        const pLoTarget = totalPx * 0.03;
        const pHiTarget = totalPx * 0.94;
        for (let v = 0; v < 256; v++) {
            acc += hist[v];
            if (acc >= pLoTarget) { lo = v; break; }
        }
        acc = 0;
        for (let v = 0; v < 256; v++) {
            acc += hist[v];
            if (acc >= pHiTarget) { hi = v; break; }
        }
        const span = Math.max(20, hi - lo);
        const mid = lo + span * 0.54;

        for (let i = 0; i < len; i += 4) {
            const g = 0.299 * src[i] + 0.587 * src[i + 1] + 0.114 * src[i + 2];
            let val;
            if (binarize) {
                val = g < mid ? 0 : 255;
            } else {
                val = Math.max(0, Math.min(255, Math.round(((g - lo) / span) * 255)));
            }
            dst[i] = val;
            dst[i + 1] = val;
            dst[i + 2] = val;
            dst[i + 3] = 255;
        }
        return out;
    }

    async function tryDecodeImageData(imgData, canvasEl) {
        const tw = imgData.width;
        const th = imgData.height;

        if (typeof window.jsQR === 'function') {
            try {
                const qrResult = window.jsQR(imgData.data, tw, th, { inversionAttempts: 'attemptBoth' });
                if (qrResult && qrResult.data && qrResult.data.trim().length > 0) {
                    return qrResult.data.trim();
                }
            } catch (e) {}
        }

        if (typeof zbarWasm !== 'undefined' && typeof zbarWasm.scanImageData === 'function') {
            try {
                const symbols = await zbarWasm.scanImageData(imgData);
                if (symbols && symbols.length > 0) {
                    for (const sym of symbols) {
                        const val = sym.decode ? sym.decode() : '';
                        if (val && val.trim().length > 0) {
                            return val.trim();
                        }
                    }
                }
            } catch (e) {}
        }

        if (qrDetectorInstance && canvasEl) {
            try {
                const codes = await qrDetectorInstance.detect(canvasEl);
                if (codes && codes.length > 0 && codes[0].rawValue) {
                    return String(codes[0].rawValue).trim();
                }
            } catch (e) {}
        }

        return null;
    }

    /**
     * Dekode QR Code / Barcode identitas siswa langsung di browser menggunakan jsQR / ZBar / BarcodeDetector
     * dengan fallback contrast-stretch & upscale khusus untuk PDF hasil kompresi kecil
     */
    async function decodeQrFromCanvas(sourceCanvas) {
        const w = sourceCanvas.width;
        const h = sourceCanvas.height;
        if (!w || !h) return null;

        if (!qrDetectorInstance && typeof window.BarcodeDetector !== 'undefined') {
            try {
                qrDetectorInstance = new window.BarcodeDetector({ formats: ['qr_code', 'code_128', 'code_39'] });
            } catch (e) {
                try { qrDetectorInstance = new window.BarcodeDetector(); } catch (e2) {}
            }
        }

        const regions = [
            { x: Math.floor(w * 0.55), y: Math.floor(h * 0.02), w: Math.ceil(w * 0.43), h: Math.ceil(h * 0.30) },
            { x: Math.floor(w * 0.48), y: 0, w: Math.ceil(w * 0.52), h: Math.ceil(h * 0.36) },
            { x: 0, y: 0, w: w, h: Math.ceil(h * 0.45) },
            { x: 0, y: 0, w: w, h: h },
        ];

        const cropCanvas = document.createElement('canvas');
        const cropCtx = cropCanvas.getContext('2d', { willReadFrequently: true });

        // Pass 1: Pembacaan normal cepat
        for (const reg of regions) {
            if (reg.w < 40 || reg.h < 40) continue;

            const maxDim = 1100;
            const scale = Math.min(1, maxDim / Math.max(reg.w, reg.h));
            const tw = Math.max(40, Math.round(reg.w * scale));
            const th = Math.max(40, Math.round(reg.h * scale));

            cropCanvas.width = tw;
            cropCanvas.height = th;
            cropCtx.drawImage(sourceCanvas, reg.x, reg.y, reg.w, reg.h, 0, 0, tw, th);
            const imgData = cropCtx.getImageData(0, 0, tw, th);

            const found = await tryDecodeImageData(imgData, cropCanvas);
            if (found) return found;
        }

        // Pass 2: Upscale + peningkatan kontras & binerisasi area QR/Barcode kanan atas (khusus PDF terkompresi buram)
        const qrReg = regions[0];
        if (qrReg.w >= 40 && qrReg.h >= 40) {
            const upScale = Math.min(2.0, 1200 / Math.max(qrReg.w, qrReg.h));
            const tw = Math.max(80, Math.round(qrReg.w * Math.max(1.35, upScale)));
            const th = Math.max(80, Math.round(qrReg.h * Math.max(1.35, upScale)));

            cropCanvas.width = tw;
            cropCanvas.height = th;
            cropCtx.imageSmoothingEnabled = true;
            cropCtx.drawImage(sourceCanvas, qrReg.x, qrReg.y, qrReg.w, qrReg.h, 0, 0, tw, th);
            const rawImg = cropCtx.getImageData(0, 0, tw, th);

            for (const binMode of [false, true]) {
                const enhanced = stretchContrastImageData(rawImg, binMode);
                cropCtx.putImageData(enhanced, 0, 0);
                const found = await tryDecodeImageData(enhanced, cropCanvas);
                if (found) return found;
            }
        }

        return null;
    }

    /**
     * Render file gambar (JPG/PNG/WebP) ke canvas dengan ukuran optimal (~1800px max lebar)
     */
    function loadImageFileToCanvas(file) {
        return new Promise((resolve, reject) => {
            const url = URL.createObjectURL(file);
            const img = new Image();
            img.onload = () => {
                URL.revokeObjectURL(url);
                const maxW = 1800;
                const scale = img.naturalWidth > maxW ? (maxW / img.naturalWidth) : 1;
                const canvas = document.createElement('canvas');
                canvas.width = Math.round(img.naturalWidth * scale);
                canvas.height = Math.round(img.naturalHeight * scale);
                const ctx = canvas.getContext('2d', { willReadFrequently: true });
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
                resolve(canvas);
            };
            img.onerror = () => {
                URL.revokeObjectURL(url);
                reject(new Error('Gagal membaca berkas gambar ' + file.name));
            };
            img.src = url;
        });
    }

    /**
     * Kirim satu halaman JPEG (+ QR payload jika terbaca) ke server untuk dikoreksi OMR
     */
    async function uploadSinglePageToServer(blob, filename, pageNumber, qrPayload) {
        const formData = new FormData();
        formData.append('file_scan', blob, filename);
        formData.append('page_number', String(pageNumber));
        if (qrPayload) {
            formData.append('qr_payload', qrPayload);
        }
        formData.append('_token', CSRF_TOKEN);

        const response = await fetch(PROCESS_SCAN_URL, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: formData,
        });

        let payload = null;
        try {
            payload = await response.json();
        } catch (e) {
            throw new Error(`Respons server tidak valid (HTTP ${response.status}).`);
        }

        if (!response.ok || !payload || !payload.success) {
            let msg = (payload && payload.message) ? payload.message : `Gagal memproses halaman #${pageNumber} (HTTP ${response.status}).`;
            if (payload && payload.errors) {
                const firstErr = Object.values(payload.errors).flat()[0];
                if (firstErr) msg = firstErr;
            }
            throw new Error(msg);
        }

        return payload.data;
    }

    /**
     * Render dan proses seluruh halaman berkas PDF di browser lalu kirim satu per satu ke server
     */
    async function processPdfClientSide(file, pageOffset, aggregated) {
        configurePdfJsWorker();
        if (!window.pdfjsLib) {
            throw new Error('Pustaka pembaca PDF di browser belum termuat. Silakan periksa koneksi internet lalu muat ulang halaman.');
        }

        updateProgress(5, 'Membuka dokumen PDF ' + file.name + '...', 'Menghitung jumlah halaman lembar jawab...', 'Memuat PDF secara lokal di browser...');
        const arrayBuffer = await file.arrayBuffer();
        const pdfDoc = await window.pdfjsLib.getDocument({ data: arrayBuffer }).promise;
        const numPages = pdfDoc.numPages;

        const renderCanvas = document.createElement('canvas');
        const renderCtx = renderCanvas.getContext('2d', { willReadFrequently: true });

        try {
            for (let p = 1; p <= numPages; p++) {
                const globalPage = pageOffset + p;
                const basePct = ((p - 1) / numPages) * 100;

                updateProgress(
                    Math.max(5, basePct + (25 / numPages)),
                    `Memproses Halaman ${p} dari ${numPages}...`,
                    `Berkas: ${file.name} (${(file.size / (1024 * 1024)).toFixed(2)} MB)`,
                    `Merender gambar LJK resolusi tinggi & membaca QR/Barcode halaman #${p}...`
                );

                const page = await pdfDoc.getPage(p);
                const unscaledViewport = page.getViewport({ scale: 1.0 });
                // Target lebar ~1800px (~215 DPI A4) agar PDF kompresi kecil (6 MB) maupun asli (80 MB) tetap tajam
                const targetWidth = 1800;
                const scale = Math.min(3.0, Math.max(1.4, targetWidth / unscaledViewport.width));
                const viewport = page.getViewport({ scale });

                renderCanvas.width = Math.round(viewport.width);
                renderCanvas.height = Math.round(viewport.height);
                renderCtx.fillStyle = '#ffffff';
                renderCtx.fillRect(0, 0, renderCanvas.width, renderCanvas.height);

                await page.render({ canvasContext: renderCtx, viewport }).promise;

                // Baca QR/Barcode langsung di browser
                const qrPayload = await decodeQrFromCanvas(renderCanvas);

                // Cek cepat salah mapel sebelum mengirim ke server
                const clientMismatch = detectClientSideExamMismatch(qrPayload);
                if (clientMismatch) {
                    page.cleanup();
                    return { count: p - 1, mismatch: clientMismatch };
                }

                // Ekspor JPEG berkualitas tinggi (< 1.65 MB)
                const jpegBlob = await canvasToSafeJpegBlob(renderCanvas);

                updateProgress(
                    basePct + (65 / numPages),
                    `Mengoreksi OMR Halaman ${p} dari ${numPages}...`,
                    `Ukuran kirim: ${(jpegBlob.size / 1024).toFixed(0)} KB` + (qrPayload ? ' • Identitas LJK Terbaca' : ''),
                    `Memverifikasi mapel, kalibrasi marker & menilai bulatan jawaban halaman #${p}...`
                );

                const serverData = await uploadSinglePageToServer(
                    jpegBlob,
                    `ljk_page_${globalPage}.jpg`,
                    globalPage,
                    qrPayload
                );

                // Cek respons server bila mismatch terdeteksi via Barcode 1D / OCR server-side
                const mismatchRow = (serverData && Array.isArray(serverData.rincian))
                    ? serverData.rincian.find(item => item && item.exam_mismatch)
                    : null;
                if (mismatchRow) {
                    page.cleanup();
                    return { count: p - 1, mismatch: mismatchRow };
                }

                mergePageResult(aggregated, serverData);
                updateProgress((p / numPages) * 100, `Halaman ${p} dari ${numPages} selesai`, undefined, `Selesai memproses halaman #${p}.`);

                page.cleanup();
            }
        } finally {
            await pdfDoc.destroy();
        }

        return { count: numPages, mismatch: null };
    }

    function mergePageResult(aggregated, serverData) {
        if (!serverData) return;
        aggregated.total_halaman += (serverData.total_halaman || 0);
        aggregated.berhasil += (serverData.berhasil || 0);
        aggregated.perlu_cek += (serverData.perlu_cek || 0);
        if (Array.isArray(serverData.rincian)) {
            aggregated.rincian.push(...serverData.rincian);
        }
    }

    async function handleFileSelected(fileList) {
        if (!fileList || fileList.length === 0) return;

        const files = Array.from(fileList);
        const validExts = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];

        for (const f of files) {
            const ext = (f.name.split('.').pop() || '').toLowerCase();
            if (!validExts.includes(ext)) {
                showError('Format berkas "' + f.name + '" tidak didukung. Harap pilih berkas PDF, JPG, atau PNG.');
                return;
            }
        }

        const mismatchBanner = document.getElementById('mismatchInlineBanner');
        if (mismatchBanner) mismatchBanner.style.display = 'none';

        dropzone.style.display = 'none';
        progressCard.style.display = 'block';
        resultCard.style.display = 'none';
        updateProgress(5, 'Menyiapkan berkas scan...', `${files.length} berkas dipilih`, 'Memulai ekstraksi halaman...');

        const aggregated = {
            total_halaman: 0,
            berhasil: 0,
            perlu_cek: 0,
            rincian: [],
        };

        try {
            let pageCounter = 0;

            for (let i = 0; i < files.length; i++) {
                const file = files[i];
                const ext = (file.name.split('.').pop() || '').toLowerCase();

                if (ext === 'pdf') {
                    const pdfRes = await processPdfClientSide(file, pageCounter, aggregated);
                    if (pdfRes && pdfRes.mismatch) {
                        showExamMismatchDialog(pdfRes.mismatch);
                        return;
                    }
                    pageCounter += (pdfRes ? pdfRes.count : 0);
                } else {
                    pageCounter++;
                    const basePct = (i / files.length) * 100;
                    updateProgress(
                        Math.max(10, basePct + (25 / files.length)),
                        `Memproses gambar ${i + 1} dari ${files.length}...`,
                        `${file.name} (${(file.size / (1024 * 1024)).toFixed(2)} MB)`,
                        'Mengoptimalkan resolusi gambar & membaca QR/Barcode siswa...'
                    );

                    const canvas = await loadImageFileToCanvas(file);
                    const qrPayload = await decodeQrFromCanvas(canvas);

                    const clientMismatch = detectClientSideExamMismatch(qrPayload);
                    if (clientMismatch) {
                        showExamMismatchDialog(clientMismatch);
                        return;
                    }

                    const jpegBlob = await canvasToSafeJpegBlob(canvas);

                    updateProgress(
                        basePct + (65 / files.length),
                        `Mengoreksi OMR gambar ${i + 1} dari ${files.length}...`,
                        `Ukuran kirim: ${(jpegBlob.size / 1024).toFixed(0)} KB` + (qrPayload ? ' • Identitas LJK Terbaca' : ''),
                        'Memverifikasi mapel, kalibrasi marker & menilai bulatan jawaban...'
                    );

                    const serverData = await uploadSinglePageToServer(
                        jpegBlob,
                        `ljk_img_${pageCounter}.jpg`,
                        pageCounter,
                        qrPayload
                    );

                    const mismatchRow = (serverData && Array.isArray(serverData.rincian))
                        ? serverData.rincian.find(item => item && item.exam_mismatch)
                        : null;
                    if (mismatchRow) {
                        showExamMismatchDialog(mismatchRow);
                        return;
                    }

                    mergePageResult(aggregated, serverData);
                }
            }

            updateProgress(100, 'Koreksi LJK Selesai!', `Total ${aggregated.total_halaman} halaman berhasil diproses.`, 'Menampilkan rekap hasil...');
            setTimeout(() => {
                progressCard.style.display = 'none';
                showScanResults(aggregated);
            }, 300);
        } catch (err) {
            showError(err && err.message ? err.message : 'Terjadi kesalahan saat memproses berkas LJK.');
        }
    }

    function buildSiswaOptionsHtml(selectedId) {
        let opts = '';
        if (Array.isArray(SISWAS_KELAS)) {
            SISWAS_KELAS.forEach(s => {
                const isSel = (selectedId && Number(selectedId) === Number(s.id)) ? 'selected' : '';
                opts += `<option value="${s.id}" ${isSel}>${escapeHtml(s.nama_lengkap)} (ID: ${s.id})</option>`;
            });
        }
        return opts;
    }

    function toggleSiswaSelect(halaman) {
        const wrap = document.getElementById(`siswa_select_wrap_${halaman}`);
        if (wrap) {
            wrap.style.display = (wrap.style.display === 'none' || wrap.style.display === '') ? 'block' : 'none';
        }
    }

    function getRowByHalaman(halaman) {
        return scanResultsList.find(item => Number(item.halaman) === Number(halaman)) || null;
    }

    function getGandaNumbersForRow(row) {
        const list = [];
        if (row && row.jawaban && typeof row.jawaban === 'object') {
            for (let no = 1; no <= JUMLAH_SOAL_PG; no++) {
                const ans = row.jawaban[no] ?? row.jawaban[String(no)] ?? null;
                if (String(ans || '').toUpperCase() === 'GANDA') {
                    list.push(no);
                }
            }
        }
        return list;
    }

    function refreshResultSummaryCounters() {
        const total = scanResultsList.length;
        const manualCount = scanResultsList.filter(r => r.status_scan === 'perlu_cek_manual' || !r.siswa_id).length;
        const validCount = total - manualCount;

        if (resultSummaryText) {
            resultSummaryText.textContent = `Total ${total} halaman diproses. Valid: ${validCount} lembar, Perlu Cek Manual: ${manualCount} lembar.`;
        }
        const cAll = document.getElementById('rfCountAll');
        const cMan = document.getElementById('rfCountManual');
        const cVal = document.getElementById('rfCountValid');
        if (cAll) cAll.textContent = String(total);
        if (cMan) cMan.textContent = String(manualCount);
        if (cVal) cVal.textContent = String(validCount);

        const callout = document.getElementById('manualCheckCallout');
        if (callout) {
            callout.style.display = manualCount > 0 ? 'block' : 'none';
        }
    }

    function setResultFilter(mode) {
        activeResultFilter = mode;
        ['rfAll', 'rfManual', 'rfValid'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.classList.remove('active');
        });
        const activeId = mode === 'perlu_cek_manual' ? 'rfManual' : (mode === 'valid' ? 'rfValid' : 'rfAll');
        const activeEl = document.getElementById(activeId);
        if (activeEl) activeEl.classList.add('active');
        renderScanResultRows();
    }

    async function assignSiswaFromSelect(halaman, siswaId) {
        if (!siswaId) return;
        const row = getRowByHalaman(halaman);
        if (!row) return;

        try {
            const res = await fetch(ASSIGN_SISWA_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                },
                body: JSON.stringify({
                    hasil_id: row.hasil_id || null,
                    siswa_id: Number(siswaId),
                    jawaban: row.jawaban || {},
                }),
            });

            const payload = await res.json();
            if (!res.ok || !payload.success) {
                showToastMessage('error', payload.message || 'Gagal menghubungkan siswa.');
                return;
            }

            row.hasil_id = payload.data.hasil_id;
            row.siswa_id = payload.data.siswa_id;
            row.nama_siswa = payload.data.nama_siswa;
            row.status_scan = payload.data.status_scan || 'valid';
            row.catatan_scan = payload.data.catatan_scan || ('Diverifikasi manual (' + payload.data.nama_siswa + ')');
            if (payload.data.jumlah_benar !== undefined) row.jumlah_benar = payload.data.jumlah_benar;
            if (payload.data.jumlah_salah !== undefined) row.jumlah_salah = payload.data.jumlah_salah;
            if (payload.data.jumlah_kosong !== undefined) row.jumlah_kosong = payload.data.jumlah_kosong;
            if (payload.data.nilai_akhir !== undefined) row.nilai_akhir = payload.data.nilai_akhir;
            if (payload.data.jawaban_siswa) row.jawaban = payload.data.jawaban_siswa;

            refreshResultSummaryCounters();
            renderScanResultRows();
            showToastMessage('success', 'Nama siswa diperbarui: ' + row.nama_siswa);
        } catch (e) {
            showToastMessage('error', 'Terjadi kesalahan: ' + e.message);
        }
    }

    function showScanResults(data) {
        scanResultsList = Array.isArray(data.rincian) ? data.rincian.map(r => Object.assign({}, r)) : [];
        activeResultFilter = 'all';
        resultCard.style.display = 'block';
        refreshResultSummaryCounters();
        setResultFilter('all');
    }

    function renderScanResultRows() {
        const query = ((document.getElementById('resultSearchInput')?.value) || '').trim().toLowerCase();

        const filtered = scanResultsList.filter(r => {
            const needsCheck = (r.status_scan === 'perlu_cek_manual' || !r.siswa_id);
            if (activeResultFilter === 'perlu_cek_manual' && !needsCheck) return false;
            if (activeResultFilter === 'valid' && needsCheck) return false;
            if (query) {
                const hay = `#${r.halaman} ${r.nama_siswa || ''} ${r.catatan_scan || ''}`.toLowerCase();
                if (!hay.includes(query)) return false;
            }
            return true;
        });

        let rowsHtml = '';
        if (filtered.length > 0) {
            filtered.forEach(r => {
                const isIdentified = !!r.siswa_id;
                const gandaNums = getGandaNumbersForRow(r);
                const needsCheck = (r.status_scan === 'perlu_cek_manual' || !isIdentified);
                const rowBg = needsCheck ? 'background:#fffdf5;' : '';

                let statusHtml = '';
                if (!needsCheck) {
                    statusHtml = '<span class="status-pill status-sudah_kembali" style="font-size:11.5px; font-weight:700;">Valid</span>';
                } else if (!isIdentified) {
                    const absentSub = r.siswa_tidak_hadir
                        ? `Siswa tidak hadir (${r.detected_absent_status || 'Absen'})`
                        : 'Nama belum terbaca';
                    statusHtml = `
                        <span class="status-pill status-pending" style="font-size:11.5px; font-weight:700;">Perlu Cek Manual</span>
                        <div style="font-size:11px; color:#b45309; margin-top:3px; font-weight:600;">${escapeHtml(absentSub)}</div>
                    `;
                } else {
                    const reasonSub = gandaNums.length > 0
                        ? `${gandaNums.length} soal ganda (No. ${gandaNums.join(', ')})`
                        : 'Perlu verifikasi jawaban';
                    statusHtml = `
                        <button type="button" onclick="openCekManualModal(${r.halaman})" style="border:none; background:none; padding:0; cursor:pointer;" title="Klik untuk cek & perbaiki jawaban manual">
                            <span class="status-pill status-pending" style="font-size:11.5px; font-weight:700;">Perlu Cek Manual</span>
                        </button>
                        <div style="font-size:11px; color:#b45309; margin-top:3px; font-weight:600;">${escapeHtml(reasonSub)}</div>
                    `;
                }

                let aksiHtml = '';
                if (isIdentified && r.hasil_id && JUMLAH_SOAL_PG > 0) {
                    if (needsCheck) {
                        aksiHtml = `
                            <button type="button" class="btn-cek-manual btn-cek-manual-warn" onclick="openCekManualModal(${r.halaman})">
                                <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                </svg>
                                <span>Cek &amp; Edit Jawaban</span>
                            </button>
                        `;
                    } else {
                        aksiHtml = `
                            <button type="button" class="btn-cek-manual btn-cek-manual-soft" onclick="openCekManualModal(${r.halaman})">
                                <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                                <span>Detail / Edit</span>
                            </button>
                        `;
                    }
                } else if (!isIdentified) {
                    aksiHtml = '<span style="font-size:11.5px; color:#b45309; font-weight:600;">Pilih nama siswa dulu</span>';
                } else {
                    aksiHtml = '-';
                }

                rowsHtml += `
                    <tr style="${rowBg}">
                        <td style="text-align:center; font-weight:700; color:var(--text-muted);">#${r.halaman}</td>
                        <td class="cell-nama">
                            <div id="unassigned_notice_${r.halaman}" style="${isIdentified ? 'display:none;' : 'display:block; margin-bottom:4px; color:#d97706; font-weight:700;'}">
                                ⚠️ ${escapeHtml(r.nama_siswa || 'Siswa Belum Dipilih')}
                            </div>
                            <div id="siswa_display_${r.halaman}" style="${isIdentified ? 'display:flex;' : 'display:none;'} align-items:center; gap:8px; flex-wrap:wrap;">
                                <div style="font-weight:700; color:var(--text-primary); font-size:13.5px;" id="siswa_nama_${r.halaman}">${escapeHtml(r.nama_siswa || 'Tidak Dikenali')}</div>
                                <button type="button" onclick="toggleSiswaSelect(${r.halaman})" class="btn btn-sm btn-secondary" style="font-size:11px; padding:2px 8px; border-radius:5px;" title="Ganti Nama Siswa">Ganti Siswa</button>
                            </div>
                            <div id="siswa_select_wrap_${r.halaman}" style="${isIdentified ? 'display:none;' : 'display:block;'} margin-top:5px;">
                                <select class="form-control no-fi-select" style="font-size:12px; padding:4px 8px; border-radius:6px; border:1px solid #3b82f6; max-width:290px; background:#f0f6ff;" onchange="assignSiswaFromSelect(${r.halaman}, this.value)">
                                    <option value="">-- Pilih Nama Siswa Manual --</option>
                                    ${buildSiswaOptionsHtml(r.siswa_id)}
                                </select>
                            </div>
                            <div style="font-size:11.5px; color:${needsCheck ? '#b45309' : 'var(--text-muted)'}; margin-top:3px;" id="catatan_scan_${r.halaman}">${escapeHtml(r.catatan_scan || '-')}</div>
                        </td>
                        <td style="text-align:center; color:#059669; font-weight:700; font-size:14px;">${r.jumlah_benar ?? 0}</td>
                        <td style="text-align:center; color:#dc2626; font-weight:700; font-size:14px;">${r.jumlah_salah ?? 0}</td>
                        <td style="text-align:center; color:var(--text-muted); font-size:14px;">${r.jumlah_kosong ?? 0}</td>
                        <td style="text-align:center;">
                            <span style="font-weight:800; color:var(--electric-blue, #0052FF); font-size:15px;">${Number(r.nilai_akhir ?? 0).toLocaleString('id-ID', { maximumFractionDigits: 2 })}</span>
                        </td>
                        <td style="text-align:center;" id="status_badge_${r.halaman}">${statusHtml}</td>
                        <td style="text-align:center;">${aksiHtml}</td>
                    </tr>
                `;
            });
        } else {
            rowsHtml = '<tr><td colspan="8" class="cell-empty">Tidak ada data hasil scan yang sesuai dengan filter.</td></tr>';
        }

        resultTableBody.innerHTML = rowsHtml;
    }

    // =========================================================================
    // MODAL CEK & KOREKSI JAWABAN MANUAL LANGSUNG DI HALAMAN KOREKSI
    // =========================================================================
    function openCekManualModal(halaman) {
        const row = getRowByHalaman(halaman);
        if (!row || !row.hasil_id) return;

        modalEditingHalaman = halaman;
        modalDraftAnswers = {};
        for (let no = 1; no <= JUMLAH_SOAL_PG; no++) {
            const val = (row.jawaban && (row.jawaban[no] !== undefined ? row.jawaban[no] : row.jawaban[String(no)])) ?? '';
            modalDraftAnswers[no] = val ? String(val).toUpperCase() : '';
        }

        const titleEl = document.getElementById('cmModalTitle');
        const subEl = document.getElementById('cmModalSubtitle');
        const noteEl = document.getElementById('cmNoteBox');
        if (titleEl) titleEl.textContent = `Cek & Edit Jawaban: ${row.nama_siswa || 'Siswa'}`;
        if (subEl) subEl.textContent = `Halaman #${row.halaman} • ${ACTIVE_UJIAN_MAPEL} (Kelas ${ACTIVE_UJIAN_KELAS}) • ${JUMLAH_SOAL_PG} Soal PG`;

        const gandaNums = getGandaNumbersForRow(row);
        if (noteEl) {
            if (gandaNums.length > 0) {
                noteEl.style.background = '#fffbeb';
                noteEl.style.borderColor = '#fcd34d';
                noteEl.style.color = '#92400e';
                noteEl.innerHTML = `<strong>Alasan Perlu Cek Manual:</strong> ${escapeHtml(row.catatan_scan || '')}<br>Silakan klik 1 pilihan jawaban yang sesuai dengan lembar fisik siswa pada nomor yang ditandai <strong>GANDA</strong>, lalu klik <strong>Simpan &amp; Tandai Valid</strong>.`;
            } else {
                noteEl.style.background = '#eff6ff';
                noteEl.style.borderColor = '#bfdbfe';
                noteEl.style.color = '#1e40af';
                noteEl.innerHTML = `<strong>Mode Verifikasi &amp; Edit:</strong> ${escapeHtml(row.catatan_scan || 'Semua nomor terdeteksi normal. Anda tetap dapat mengubah jawaban jika ditemukan kekeliruan.')}`;
            }
        }

        // Jika ada nomor ganda, langsung tampilkan semua nomor tapi sorot merah/kuning dan update hitungan filter
        modalQuestionFilter = gandaNums.length > 0 ? 'issue' : 'all';
        renderModalQuestionGrid();
        updateModalFilterButtons();

        const modal = document.getElementById('modalCekManual');
        if (modal) modal.style.display = 'flex';
    }

    function closeCekManualModal() {
        const modal = document.getElementById('modalCekManual');
        if (modal) modal.style.display = 'none';
        modalEditingHalaman = null;
    }

    function setModalQuestionFilter(mode) {
        modalQuestionFilter = mode;
        updateModalFilterButtons();
        renderModalQuestionGrid();
    }

    function updateModalFilterButtons() {
        ['cmFilterAll', 'cmFilterIssue', 'cmFilterKosong'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.classList.remove('active');
        });
        const mapId = modalQuestionFilter === 'issue' ? 'cmFilterIssue' : (modalQuestionFilter === 'kosong' ? 'cmFilterKosong' : 'cmFilterAll');
        const activeEl = document.getElementById(mapId);
        if (activeEl) activeEl.classList.add('active');
    }

    function selectModalAnswer(no, opt) {
        if (opt === '') {
            modalDraftAnswers[no] = '';
        } else if (modalDraftAnswers[no] === opt) {
            modalDraftAnswers[no] = '';
        } else {
            modalDraftAnswers[no] = opt;
        }
        renderModalQuestionGrid();
    }

    function renderModalQuestionGrid() {
        const grid = document.getElementById('cmQuestionGrid');
        if (!grid) return;
        const row = getRowByHalaman(modalEditingHalaman);
        const gandaDetail = (row && row.ganda_detail) ? row.ganda_detail : {};

        let issueCount = 0;
        let kosongCount = 0;
        let benar = 0;
        let salah = 0;
        let totalDidapat = 0;
        let totalMaks = 0;

        for (let no = 1; no <= JUMLAH_SOAL_PG; no++) {
            const ans = modalDraftAnswers[no] || '';
            const kunci = (KUNCI_MAP[no] || KUNCI_MAP[String(no)] || '').toUpperCase();
            const bobot = parseFloat(BOBOT_MAP[no] ?? BOBOT_MAP[String(no)] ?? BOBOT_BENAR_DEFAULT) || 1.0;
            totalMaks += bobot;

            if (ans === 'GANDA') {
                issueCount++;
                salah++;
            } else if (!ans) {
                kosongCount++;
            } else if (kunci && ans === kunci) {
                benar++;
                totalDidapat += bobot;
            } else {
                salah++;
            }
        }

        const cIssue = document.getElementById('cmIssueCount');
        const cKosong = document.getElementById('cmKosongCount');
        if (cIssue) cIssue.textContent = String(issueCount);
        if (cKosong) cKosong.textContent = String(kosongCount);

        const prevBenar = document.getElementById('cmPrevBenar');
        const prevSalah = document.getElementById('cmPrevSalah');
        const prevKosong = document.getElementById('cmPrevKosong');
        const prevNilai = document.getElementById('cmPrevNilai');
        const nilaiPg = totalMaks > 0 ? ((totalDidapat / totalMaks) * 100) : 0;
        if (prevBenar) prevBenar.textContent = String(benar);
        if (prevSalah) prevSalah.textContent = String(salah);
        if (prevKosong) prevKosong.textContent = String(kosongCount);
        if (prevNilai) prevNilai.textContent = nilaiPg.toFixed(1);

        // Jika filter 'issue' kosong setelah semua ganda diperbaiki, otomatis kembali tampilkan semua nomor
        if (modalQuestionFilter === 'issue' && issueCount === 0) {
            modalQuestionFilter = 'all';
            updateModalFilterButtons();
        }

        let html = '';
        for (let no = 1; no <= JUMLAH_SOAL_PG; no++) {
            const ans = modalDraftAnswers[no] || '';
            const kunci = (KUNCI_MAP[no] || KUNCI_MAP[String(no)] || '').toUpperCase();
            const isGanda = ans === 'GANDA';
            const isKosong = !ans;

            if (modalQuestionFilter === 'issue' && !isGanda) continue;
            if (modalQuestionFilter === 'kosong' && !isKosong) continue;

            const cardCls = isGanda ? 'is-ganda' : (isKosong ? 'is-kosong' : '');
            const detectedOpts = gandaDetail[no] || gandaDetail[String(no)] || null;
            let statusBadge = '';
            if (isGanda) {
                const detailTxt = Array.isArray(detectedOpts) && detectedOpts.length ? ` (${detectedOpts.join(',')})` : '';
                statusBadge = `<span style="font-size:10.5px; font-weight:800; color:#b45309; background:#fef3c7; padding:1px 6px; border-radius:4px;">GANDA${escapeHtml(detailTxt)}</span>`;
            } else if (isKosong) {
                statusBadge = `<span style="font-size:10.5px; font-weight:700; color:#64748b;">Kosong</span>`;
            } else if (kunci && ans === kunci) {
                statusBadge = `<span style="font-size:10.5px; font-weight:800; color:#059669;">Benar ✓</span>`;
            } else if (kunci) {
                statusBadge = `<span style="font-size:10.5px; font-weight:700; color:#dc2626;">Kunci: ${escapeHtml(kunci)}</span>`;
            }

            let optsHtml = '';
            OPSI_LETTERS.forEach(opt => {
                const selCls = ans === opt ? 'selected' : '';
                const kunciCls = kunci === opt ? 'is-kunci-hint' : '';
                optsHtml += `<button type="button" class="cm-opt-btn ${selCls} ${kunciCls}" onclick="selectModalAnswer(${no}, '${opt}')">${opt}</button>`;
            });
            optsHtml += `<button type="button" class="cm-opt-clear" title="Kosongkan jawaban nomor ${no}" onclick="selectModalAnswer(${no}, '')">&times;</button>`;

            html += `
                <div class="cm-q-card ${cardCls}">
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:4px; margin-bottom:7px;">
                        <span style="font-size:12.5px; font-weight:800; color:#0f172a;">No. ${no}</span>
                        ${statusBadge}
                    </div>
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:3px;">
                        ${optsHtml}
                    </div>
                </div>
            `;
        }

        if (!html) {
            html = '<div style="grid-column:1/-1; text-align:center; padding:24px; color:#64748b; font-size:13px;">Tidak ada nomor soal pada filter ini.</div>';
        }
        grid.innerHTML = html;
    }

    async function saveCekManualModal() {
        const row = getRowByHalaman(modalEditingHalaman);
        if (!row || !row.hasil_id) return;

        const saveBtn = document.getElementById('cmSaveBtn');
        const originalText = saveBtn ? saveBtn.textContent : 'Simpan & Tandai Valid';
        if (saveBtn) {
            saveBtn.disabled = true;
            saveBtn.textContent = 'Menyimpan...';
        }

        try {
            const url = UPDATE_MANUAL_URL_PATTERN.replace(':hasil_id', String(row.hasil_id));
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    jawaban: modalDraftAnswers,
                }),
            });

            const payload = await res.json();
            if (!res.ok || !payload.success) {
                throw new Error((payload && payload.message) ? payload.message : 'Gagal menyimpan koreksi manual.');
            }

            const updated = payload.data || {};
            row.jawaban = updated.jawaban_siswa || Object.assign({}, modalDraftAnswers);
            row.jumlah_benar = updated.jumlah_benar ?? row.jumlah_benar;
            row.jumlah_salah = updated.jumlah_salah ?? row.jumlah_salah;
            row.jumlah_kosong = updated.jumlah_kosong ?? row.jumlah_kosong;
            row.nilai_pg = updated.nilai_pg ?? row.nilai_pg;
            row.nilai_akhir = updated.nilai_akhir ?? row.nilai_akhir;
            row.status_scan = updated.status_scan || 'valid';
            row.catatan_scan = updated.catatan_scan || 'Telah diverifikasi manual oleh Guru.';

            closeCekManualModal();
            refreshResultSummaryCounters();
            renderScanResultRows();
            showToastMessage('success', payload.message || 'Koreksi manual berhasil disimpan.');
        } catch (err) {
            showToastMessage('error', err.message || 'Gagal menyimpan koreksi manual.');
        } finally {
            if (saveBtn) {
                saveBtn.disabled = false;
                saveBtn.textContent = originalText;
            }
        }
    }

    // Tutup modal cek manual saat klik backdrop atau tekan Escape
    const cmOverlay = document.getElementById('modalCekManual');
    if (cmOverlay) {
        cmOverlay.addEventListener('click', (e) => {
            if (e.target === cmOverlay) closeCekManualModal();
        });
    }
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modalEditingHalaman !== null) {
            closeCekManualModal();
        }
    });

    function showToastMessage(icon, text) {
        if (window.Swal) {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: icon,
                title: text,
                showConfirmButton: false,
                timer: 3200,
                timerProgressBar: true,
            });
        } else {
            alert(text);
        }
    }

    function showError(message) {
        progressCard.style.display = 'none';
        dropzone.style.display = 'block';
        fileInput.value = '';
        if (window.Swal) {
            Swal.fire({
                toast: false,
                position: 'center',
                icon: 'error',
                title: 'Kesalahan Scan LJK',
                text: message,
                confirmButtonColor: '#0052FF',
            });
        } else {
            alert('Kesalahan Scan LJK:\n' + message);
        }
    }

    function resetUploadForm() {
        resultCard.style.display = 'none';
        dropzone.style.display = 'block';
        fileInput.value = '';
    }

    const BOBOT_PG_PCT = {{ $weights['pg'] ?? 100 }};
    const BOBOT_ESSAY_PCT = {{ $weights['essay'] ?? 0 }};

    function switchKoreksiTab(tab) {
        const panelOmr = document.getElementById('panelOmr');
        const panelEssay = document.getElementById('panelEssay');
        const btnOmr = document.getElementById('tabBtnOmr');
        const btnEssay = document.getElementById('tabBtnEssay');

        if (panelOmr) panelOmr.style.display = tab === 'omr' ? 'block' : 'none';
        if (panelEssay) panelEssay.style.display = tab === 'essay' ? 'block' : 'none';
        if (btnOmr) btnOmr.classList.toggle('active', tab === 'omr');
        if (btnEssay) btnEssay.classList.toggle('active', tab === 'essay');
    }

    function updateEssayPreview(inputEl) {
        const pg = parseFloat(inputEl.getAttribute('data-pg') || '0') || 0;
        const raw = inputEl.value.trim();
        const essay = raw === '' ? 0 : Math.max(0, Math.min(100, parseFloat(raw) || 0));
        const akhir = ((pg * BOBOT_PG_PCT) + (essay * BOBOT_ESSAY_PCT)) / 100;
        const target = document.getElementById(inputEl.getAttribute('data-target'));
        if (target) {
            target.textContent = akhir.toFixed(1);
            target.style.color = akhir >= 75 ? '#16a34a' : (akhir >= 60 ? '#ca8a04' : '#dc2626');
        }
    }
</script>
@endif
@endsection
