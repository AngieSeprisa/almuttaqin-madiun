@extends('layouts.app')

@section('title', 'Kelola Butir Soal — ' . $ujian->nama_ujian)

@section('header-actions')
    <a href="{{ route('ujian.soal') }}" class="btn btn-secondary" style="display:inline-flex; align-items:center; gap:6px; text-decoration:none; border-radius:8px; padding:8px 14px; font-size:13px;">
        &larr; Kembali ke Soal Ujian
    </a>
    <a href="{{ route('ujian.proyektor', $ujian->id) }}" target="_blank" class="btn btn-secondary" style="display:inline-flex; align-items:center; gap:6px; text-decoration:none; border-radius:8px; padding:8px 14px; font-size:13px;">
        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2">
            <polygon points="5 3 19 12 5 21 5 3"></polygon>
        </svg>
        <span>Pratinjau Proyektor</span>
    </a>
    @if(!auth()->check() || auth()->user()->canDo('ujian_soal', 'create') || auth()->user()->canDo('ujian', 'create') || auth()->user()->canDo('ujian_soal', 'edit') || auth()->user()->canDo('ujian', 'edit'))
    <button type="button" onclick="openAddSoalModal('pg')" class="btn btn-primary" style="display:inline-flex; align-items:center; gap:6px; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:600;">
        + Tambah Butir Soal
    </button>
    @endif
@endsection

@section('content')
<link rel="stylesheet" href="{{ asset('vendor/katex/katex.min.css') }}">
<style>
    .butir-card {
        background: var(--bg-surface, #ffffff);
        border: 1px solid var(--border-light, #e2e8f0);
        border-radius: 12px;
        padding: 18px 20px;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    .butir-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        padding-bottom: 10px;
        border-bottom: 1px solid var(--border-light, #f1f5f9);
    }
    .butir-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 999px;
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
    }
    .butir-badge.is-essay {
        background: #faf5ff;
        color: #7e22ce;
        border-color: #d8b4fe;
    }
    .butir-q-text {
        font-size: 14.5px;
        line-height: 1.65;
        color: var(--text-primary, #0f172a);
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .soal-text-block {
        word-break: break-word;
    }
    .soal-table-wrap {
        width: 100%;
        overflow-x: auto;
        margin: 4px 0;
    }
    .soal-table {
        border-collapse: collapse;
        min-width: 260px;
        max-width: 100%;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        overflow: hidden;
        font-size: 13.5px;
    }
    .soal-table th,
    .soal-table td {
        border: 1px solid #cbd5e1;
        padding: 8px 12px;
        text-align: center;
        vertical-align: middle;
        color: #0f172a;
    }
    .soal-table th {
        background: #f1f5f9;
        font-weight: 700;
        color: #1e293b;
    }
    .soal-table td.soal-table-media-cell {
        background: #ffffff;
        padding: 10px 12px;
    }
    .soal-inline-img-group {
        display: inline-flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }
    .soal-inline-img {
        height: 56px;
        width: auto;
        max-width: 140px;
        object-fit: contain;
        vertical-align: middle;
        cursor: zoom-in;
        border-radius: 4px;
    }
    .butir-img-row {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }
    .butir-img-thumb {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        padding: 8px;
        max-width: 280px;
        cursor: zoom-in;
    }
    .butir-img-thumb img {
        max-width: 100%;
        max-height: 170px;
        object-fit: contain;
        display: block;
    }
    .butir-opt-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    @media (max-width: 768px) {
        .butir-opt-grid {
            grid-template-columns: 1fr;
        }
    }
    .butir-opt-item {
        border: 1px solid var(--border-light, #e2e8f0);
        border-radius: 10px;
        padding: 10px 12px;
        display: flex;
        align-items: flex-start;
        gap: 10px;
        background: var(--bg-subtle, #f8fafc);
        font-size: 13.5px;
        line-height: 1.5;
    }
    .butir-opt-item.is-key {
        border-color: #10b981;
        background: #ecfdf5;
    }
    .butir-opt-letter {
        width: 26px;
        height: 26px;
        border-radius: 7px;
        background: #e2e8f0;
        color: #0f172a;
        font-weight: 800;
        font-size: 12.5px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .butir-opt-item.is-key .butir-opt-letter {
        background: #059669;
        color: #ffffff;
    }
    .butir-opt-img {
        margin-top: 6px;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 6px;
        display: inline-block;
        cursor: zoom-in;
    }
    .butir-opt-img img {
        max-width: 180px;
        max-height: 95px;
        object-fit: contain;
        display: block;
    }

    /* Toolbar Rumus Cepat & Live Preview */
    .math-toolbar {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        padding: 8px 10px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        margin-bottom: 10px;
    }
    .math-chip {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        color: #0f172a;
        border-radius: 6px;
        padding: 4px 9px;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
    }
    .math-chip:hover {
        border-color: #0052FF;
        color: #0052FF;
        background: #eff6ff;
    }
    .live-preview-box {
        margin-top: 6px;
        padding: 10px 12px;
        border-radius: 8px;
        background: #f8fafc;
        border: 1px dashed #cbd5e1;
        font-size: 14px;
        line-height: 1.6;
        color: #0f172a;
        min-height: 36px;
    }
    .paste-zone {
        border: 1px dashed #94a3b8;
        border-radius: 8px;
        padding: 10px 12px;
        background: #f8fafc;
        font-size: 12px;
        color: #475569;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
    }
    .paste-zone:focus-within,
    .paste-zone.active-paste {
        border-color: #0052FF;
        background: #eff6ff;
    }
    .img-zoom-modal {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.85);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 2000;
        padding: 20px;
        cursor: zoom-out;
    }
    .img-zoom-modal img {
        background: #ffffff;
        padding: 14px;
        border-radius: 12px;
        max-width: 90vw;
        max-height: 85vh;
        object-fit: contain;
    }
</style>

<div style="display:flex; flex-direction:column; gap:18px; width:100%;">
    {{-- Info Ringkas Ujian --}}
    <div class="form-section-card" style="padding:16px 20px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
        <div>
            <div style="font-size:16px; font-weight:800; color:var(--text-primary);">{{ $ujian->nama_ujian }}</div>
            <div style="font-size:13px; color:var(--text-muted); margin-top:3px;">
                {{ $ujian->mapel?->mata_pelajaran ?? '-' }} &bull; Kelas {{ $ujian->kelas?->nama_kelas ?? '-' }} &bull;
                <strong>{{ $soalsPg->count() }} PG</strong>@if($soalsEssay->count() > 0) + <strong>{{ $soalsEssay->count() }} Essay</strong>@endif
            </div>
        </div>
        <div style="font-size:12px; color:#475569; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:8px 12px;">
            Mendukung rumus matematika <code>$...$</code> (otomatis dari Word Equation) &amp; gambar soal/opsi (upload atau tempel <code>Ctrl+V</code>).
        </div>
    </div>

    @if(session('success'))
    <div class="alert-banner alert-success">
        <div>{{ session('success') }}</div>
    </div>
    @endif
    @if(session('error'))
    <div class="alert-banner alert-error">
        <div>{{ session('error') }}</div>
    </div>
    @endif
    @if($errors->any())
    <div class="alert-banner alert-error">
        <div>
            @foreach($errors->all() as $err)
                <div>{{ $err }}</div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Bagian Soal Pilihan Ganda --}}
    @if($soalsPg->isNotEmpty())
    <div style="display:flex; flex-direction:column; gap:12px;" class="katex-render-scope">
        <div style="font-size:14px; font-weight:800; color:var(--text-primary);">Soal Pilihan Ganda ({{ $soalsPg->count() }} Butir)</div>
        @foreach($soalsPg as $s)
        @php
            $qImgs = $s->gambar_urls;
            $optImgs = $s->opsi_gambar_urls;
            $editPayload = [
                'id' => $s->id,
                'update_url' => route('ujian.butir-soal.update', [$ujian->id, $s->id]),
                'tipe_soal' => 'pg',
                'nomor_soal' => $s->nomor_soal,
                'pertanyaan' => $s->pertanyaan,
                'opsi_a' => $s->opsi_a,
                'opsi_b' => $s->opsi_b,
                'opsi_c' => $s->opsi_c,
                'opsi_d' => $s->opsi_d,
                'opsi_e' => $s->opsi_e,
                'kunci_jawaban' => $s->kunci_jawaban ?: 'A',
                'timer_detik' => $s->timer_detik ?: ($ujian->timer_default ?: 90),
                'gambar_url' => $qImgs[0] ?? null,
                'opsi_gambar_urls' => $optImgs,
            ];
        @endphp
        <div class="butir-card">
            <div class="butir-head">
                <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                    <span class="butir-badge">PG No. {{ $s->nomor_soal }}</span>
                    <span style="font-size:12px; font-weight:700; color:#059669; background:#ecfdf5; border:1px solid #a7f3d0; padding:3px 9px; border-radius:999px;">
                        Kunci: {{ strtoupper($s->kunci_jawaban ?: 'A') }}
                    </span>
                    <span style="font-size:12px; color:var(--text-muted);">{{ $s->timer_detik }} detik</span>
                </div>
                <div class="action-btn-group">
                    <button type="button" class="action-btn action-btn-edit"
                            data-soal='@json($editPayload)'
                            onclick="openEditSoalModal(this)"
                            title="Edit Soal &amp; Gambar">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                        </svg>
                    </button>
                    <form action="{{ route('ujian.butir-soal.destroy', [$ujian->id, $s->id]) }}" method="POST" style="display:inline;" onsubmit="return confirm('Hapus soal PG nomor {{ $s->nomor_soal }}?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="action-btn action-btn-delete" title="Hapus Soal">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="3 6 5 6 21 6"></polyline>
                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                            </svg>
                        </button>
                    </form>
                </div>
            </div>

            @if(trim((string) $s->pertanyaan) !== '')
                <div class="butir-q-text" dir="auto">{!! $s->pertanyaan_html !!}</div>
            @endif

            @if(!empty($qImgs))
                <div class="butir-img-row">
                    @foreach($qImgs as $imgUrl)
                        <div class="butir-img-thumb" onclick="openImgZoom('{{ $imgUrl }}')">
                            <img src="{{ $imgUrl }}" alt="Gambar Soal {{ $s->nomor_soal }}">
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="butir-opt-grid">
                @foreach(['A', 'B', 'C', 'D', 'E'] as $letter)
                    @php
                        $oText = trim((string) $s->{'opsi_' . strtolower($letter)});
                        $oImg = $optImgs[$letter] ?? null;
                        $isKey = strtoupper((string) $s->kunci_jawaban) === $letter;
                    @endphp
                    @if($oText !== '' || $oImg)
                        <div class="butir-opt-item {{ $isKey ? 'is-key' : '' }}">
                            <span class="butir-opt-letter">{{ $letter }}</span>
                            <div style="min-width:0; flex:1;">
                                @if($oText !== '')
                                    <div style="white-space:pre-line;" dir="auto">{{ $oText }}</div>
                                @endif
                                @if($oImg)
                                    <div class="butir-opt-img" onclick="openImgZoom('{{ $oImg }}')">
                                        <img src="{{ $oImg }}" alt="Gambar Opsi {{ $letter }}">
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
        @endforeach
    </div>
    @endif

    {{-- Bagian Soal Essay --}}
    @if($soalsEssay->isNotEmpty())
    <div style="display:flex; flex-direction:column; gap:12px;" class="katex-render-scope">
        <div style="font-size:14px; font-weight:800; color:var(--text-primary);">Soal Essay / Uraian ({{ $soalsEssay->count() }} Butir)</div>
        @foreach($soalsEssay as $s)
        @php
            $qImgs = $s->gambar_urls;
            $editPayload = [
                'id' => $s->id,
                'update_url' => route('ujian.butir-soal.update', [$ujian->id, $s->id]),
                'tipe_soal' => 'essay',
                'nomor_soal' => $s->nomor_soal,
                'pertanyaan' => $s->pertanyaan,
                'skor_maks' => $s->skor_maks,
                'pedoman_jawaban' => $s->pedoman_jawaban,
                'timer_detik' => $s->timer_detik ?: ($ujian->timer_essay_default ?: 180),
                'gambar_url' => $qImgs[0] ?? null,
                'opsi_gambar_urls' => [],
            ];
        @endphp
        <div class="butir-card">
            <div class="butir-head">
                <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                    <span class="butir-badge is-essay">Essay No. {{ $s->nomor_soal }}</span>
                    @if($s->skor_maks)
                        <span style="font-size:12px; font-weight:700; color:#7e22ce;">Skor Maks: {{ (float) $s->skor_maks }}</span>
                    @endif
                    <span style="font-size:12px; color:var(--text-muted);">{{ $s->timer_detik }} detik</span>
                </div>
                <div class="action-btn-group">
                    <button type="button" class="action-btn action-btn-edit"
                            data-soal='@json($editPayload)'
                            onclick="openEditSoalModal(this)"
                            title="Edit Soal &amp; Gambar">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                        </svg>
                    </button>
                    <form action="{{ route('ujian.butir-soal.destroy', [$ujian->id, $s->id]) }}" method="POST" style="display:inline;" onsubmit="return confirm('Hapus soal Essay nomor {{ $s->nomor_soal }}?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="action-btn action-btn-delete" title="Hapus Soal">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="3 6 5 6 21 6"></polyline>
                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                            </svg>
                        </button>
                    </form>
                </div>
            </div>

            @if(trim((string) $s->pertanyaan) !== '')
                <div class="butir-q-text" dir="auto">{!! $s->pertanyaan_html !!}</div>
            @endif

            @if(!empty($qImgs))
                <div class="butir-img-row">
                    @foreach($qImgs as $imgUrl)
                        <div class="butir-img-thumb" onclick="openImgZoom('{{ $imgUrl }}')">
                            <img src="{{ $imgUrl }}" alt="Gambar Essay {{ $s->nomor_soal }}">
                        </div>
                    @endforeach
                </div>
            @endif

            @if(!empty($s->pedoman_jawaban))
                <div style="font-size:12.5px; color:#475569; background:#faf5ff; border:1px solid #e9d5ff; border-radius:8px; padding:8px 12px;">
                    <strong>Pedoman Jawaban:</strong> {{ $s->pedoman_jawaban }}
                </div>
            @endif
        </div>
        @endforeach
    </div>
    @endif

    @if($soalsPg->isEmpty() && $soalsEssay->isEmpty())
    <div class="form-section-card" style="padding:36px 24px; text-align:center;">
        <div style="font-size:15px; font-weight:700; color:var(--text-primary); margin-bottom:6px;">Belum Ada Butir Soal</div>
        <div style="font-size:13px; color:var(--text-muted); margin-bottom:16px;">
            Upload naskah Word (.docx) dari halaman Soal Ujian atau tambahkan butir soal secara manual (mendukung rumus matematika &amp; gambar).
        </div>
        <button type="button" onclick="openAddSoalModal('pg')" class="btn btn-primary" style="padding:8px 18px; border-radius:8px;">
            + Tambah Butir Soal Pertama
        </button>
    </div>
    @endif
</div>

{{-- Lightbox Zoom Gambar --}}
<div class="img-zoom-modal" id="imgZoomModal" onclick="this.style.display='none'">
    <img id="imgZoomSrc" src="" alt="Perbesaran Gambar">
</div>

{{-- Modal Tambah / Edit Butir Soal --}}
<div id="soalEditorModal" style="position:fixed; inset:0; background:rgba(15, 23, 42, 0.58); display:none; align-items:center; justify-content:center; z-index:1100; padding:16px;">
    <div style="background:#ffffff; border-radius:14px; width:100%; max-width:780px; max-height:92vh; display:flex; flex-direction:column; overflow:hidden; box-shadow:0 24px 48px rgba(0,0,0,0.2);">
        <form method="POST" id="formButirSoal" enctype="multipart/form-data" style="display:flex; flex-direction:column; max-height:92vh;">
            @csrf
            <input type="hidden" name="_method" id="soalMethodInput" value="POST">

            <div style="padding:16px 22px; border-bottom:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center;">
                <h3 style="margin:0; font-size:16px; font-weight:800; color:#0f172a;" id="soalModalTitle">Tambah Butir Soal</h3>
                <button type="button" onclick="closeSoalModal()" style="border:none; background:none; font-size:22px; cursor:pointer; color:#94a3b8;">&times;</button>
            </div>

            <div style="padding:18px 22px; overflow-y:auto; display:flex; flex-direction:column; gap:14px;">
                {{-- Tipe Soal & Timer --}}
                <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:12px;">
                    <div id="tipeSoalWrap">
                        <label style="font-size:12.5px; font-weight:700; display:block; margin-bottom:5px; color:#334155;">Tipe Soal</label>
                        <select name="tipe_soal" id="soalTipeSelect" onchange="toggleSoalTipeFields()" style="width:100%; padding:8px 10px; border:1px solid #cbd5e1; border-radius:8px; font-size:13px;">
                            <option value="pg">Pilihan Ganda (PG)</option>
                            <option value="essay">Essay / Uraian</option>
                        </select>
                    </div>
                    <div id="kunciPgWrap">
                        <label style="font-size:12.5px; font-weight:700; display:block; margin-bottom:5px; color:#334155;">Kunci Jawaban</label>
                        <select name="kunci_jawaban" id="soalKunciSelect" style="width:100%; padding:8px 10px; border:1px solid #cbd5e1; border-radius:8px; font-size:13px;">
                            <option value="A">A</option>
                            <option value="B">B</option>
                            <option value="C">C</option>
                            <option value="D">D</option>
                            <option value="E">E</option>
                        </select>
                    </div>
                    <div>
                        <label style="font-size:12.5px; font-weight:700; display:block; margin-bottom:5px; color:#334155;">Timer (Detik)</label>
                        <input type="number" name="timer_detik" id="soalTimerInput" min="10" max="3600" value="{{ $ujian->timer_default ?? 90 }}" style="width:100%; padding:8px 10px; border:1px solid #cbd5e1; border-radius:8px; font-size:13px;">
                    </div>
                </div>

                {{-- Toolbar Sisip Cepat Rumus Matematika --}}
                <div>
                    <label style="font-size:12.5px; font-weight:700; display:block; margin-bottom:5px; color:#334155;">Sisip Cepat Rumus / Simbol (klik ke kotak teks aktif)</label>
                    <div class="math-toolbar">
                        <button type="button" class="math-chip" onclick="insertMathSnippet('$\\dfrac{a}{b}$')">Pecahan</button>
                        <button type="button" class="math-chip" onclick="insertMathSnippet('$x^{2}$')">Pangkat</button>
                        <button type="button" class="math-chip" onclick="insertMathSnippet('$x_{1}$')">Indeks</button>
                        <button type="button" class="math-chip" onclick="insertMathSnippet('$\\sqrt{x}$')">Akar √</button>
                        <button type="button" class="math-chip" onclick="insertMathSnippet('$\\sqrt[3]{x}$')">Akar n</button>
                        <button type="button" class="math-chip" onclick="insertMathSnippet('$\\times$')">×</button>
                        <button type="button" class="math-chip" onclick="insertMathSnippet('$\\div$')">÷</button>
                        <button type="button" class="math-chip" onclick="insertMathSnippet('$\\pm$')">±</button>
                        <button type="button" class="math-chip" onclick="insertMathSnippet('$\\le$')">≤</button>
                        <button type="button" class="math-chip" onclick="insertMathSnippet('$\\ge$')">≥</button>
                        <button type="button" class="math-chip" onclick="insertMathSnippet('$\\ne$')">≠</button>
                        <button type="button" class="math-chip" onclick="insertMathSnippet('$\\pi$')">π</button>
                        <button type="button" class="math-chip" onclick="insertMathSnippet('$^{\\circ}$')">°</button>
                        <button type="button" class="math-chip" onclick="insertMathSnippet('$\\angle$')">∠</button>
                        <button type="button" class="math-chip" onclick="insertMathSnippet('$\\begin{pmatrix} a & b \\\\ c & d \\end{pmatrix}$')">Matriks</button>
                    </div>
                </div>

                {{-- Pertanyaan + Live Preview --}}
                <div>
                    <label style="font-size:12.5px; font-weight:700; display:block; margin-bottom:5px; color:#334155;">Pertanyaan</label>
                    <textarea name="pertanyaan" id="soalPertanyaanInput" rows="3" onfocus="setActiveMathInput(this)" oninput="updateMathPreview('soalPertanyaanInput', 'previewPertanyaan')" placeholder="Tulis pertanyaan di sini. Contoh rumus: Hitung nilai $\dfrac{3}{4} + \sqrt{16}$" style="width:100%; padding:10px 12px; border:1px solid #cbd5e1; border-radius:8px; font-size:13.5px; font-family:inherit;"></textarea>
                    <div class="live-preview-box" id="previewPertanyaan" style="display:none;"></div>
                </div>

                {{-- Gambar Pertanyaan (Upload / Paste Ctrl+V) --}}
                <div>
                    <label style="font-size:12.5px; font-weight:700; display:block; margin-bottom:5px; color:#334155;">Gambar Pertanyaan (Opsional — Upload atau Klik area ini lalu Paste Ctrl+V)</label>
                    <div class="paste-zone" tabindex="0" data-file-input="inputGambarSoal" data-preview-box="previewGambarSoal">
                        <input type="file" name="gambar" id="inputGambarSoal" accept="image/*" onchange="previewSelectedFile(this, 'previewGambarSoal')" style="font-size:12.5px;">
                        <label style="display:inline-flex; align-items:center; gap:5px; font-size:12px; color:#dc2626; cursor:pointer;" id="wrapHapusGambarSoal">
                            <input type="checkbox" name="hapus_gambar" id="chkHapusGambarSoal" value="1">
                            <span>Hapus gambar lama</span>
                        </label>
                    </div>
                    <div id="previewGambarSoal" style="margin-top:8px; display:none;"></div>
                </div>

                {{-- Opsi A-E (khusus PG) --}}
                <div id="pgOptionsSection" style="display:flex; flex-direction:column; gap:10px;">
                    <div style="font-size:13px; font-weight:800; color:#0f172a; margin-top:4px;">Pilihan Jawaban (A–E)</div>
                    @foreach(['a', 'b', 'c', 'd', 'e'] as $l)
                    @php $L = strtoupper($l); @endphp
                    <div style="border:1px solid #e2e8f0; border-radius:10px; padding:10px 12px; display:flex; flex-direction:column; gap:7px;">
                        <div style="display:flex; align-items:center; gap:8px;">
                            <span style="width:26px; height:26px; border-radius:6px; background:#eff6ff; color:#1d4ed8; font-weight:800; font-size:12.5px; display:inline-flex; align-items:center; justify-content:center; flex-shrink:0;">{{ $L }}</span>
                            <input type="text" name="opsi_{{ $l }}" id="soalOpsi{{ $L }}" onfocus="setActiveMathInput(this)" oninput="updateMathPreview('soalOpsi{{ $L }}', 'previewOpsi{{ $L }}')" placeholder="Teks / rumus opsi {{ $L }} {{ $l === 'e' ? '(opsional)' : '' }}" style="flex:1; padding:7px 10px; border:1px solid #cbd5e1; border-radius:7px; font-size:13px;">
                        </div>
                        <div class="live-preview-box" id="previewOpsi{{ $L }}" style="display:none; margin-top:0; padding:6px 10px; min-height:28px; font-size:13px;"></div>
                        <div class="paste-zone" tabindex="0" data-file-input="inputGambarOpsi{{ $L }}" data-preview-box="previewGambarOpsi{{ $L }}" style="padding:6px 10px;">
                            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                <span style="font-size:11.5px; font-weight:600; color:#64748b;">Gambar Opsi {{ $L }}:</span>
                                <input type="file" name="gambar_opsi_{{ $l }}" id="inputGambarOpsi{{ $L }}" accept="image/*" onchange="previewSelectedFile(this, 'previewGambarOpsi{{ $L }}')" style="font-size:11.5px;">
                            </div>
                            <label style="display:none; align-items:center; gap:4px; font-size:11.5px; color:#dc2626; cursor:pointer;" id="wrapHapusGambarOpsi{{ $L }}">
                                <input type="checkbox" name="hapus_gambar_opsi_{{ $l }}" id="chkHapusGambarOpsi{{ $L }}" value="1">
                                <span>Hapus gambar</span>
                            </label>
                        </div>
                        <div id="previewGambarOpsi{{ $L }}" style="display:none;"></div>
                    </div>
                    @endforeach
                </div>

                {{-- Bagian Khusus Essay --}}
                <div id="essayExtraSection" style="display:none; flex-direction:column; gap:10px;">
                    <div>
                        <label style="font-size:12.5px; font-weight:700; display:block; margin-bottom:5px; color:#334155;">Skor Maksimal (Opsional)</label>
                        <input type="number" step="0.5" name="skor_maks" id="soalSkorMaksInput" min="0" max="1000" placeholder="Mis. 20" style="width:180px; padding:8px 10px; border:1px solid #cbd5e1; border-radius:8px; font-size:13px;">
                    </div>
                    <div>
                        <label style="font-size:12.5px; font-weight:700; display:block; margin-bottom:5px; color:#334155;">Pedoman Jawaban / Rubrik (Opsional)</label>
                        <textarea name="pedoman_jawaban" id="soalPedomanInput" rows="2" style="width:100%; padding:8px 10px; border:1px solid #cbd5e1; border-radius:8px; font-size:13px;"></textarea>
                    </div>
                </div>
            </div>

            <div style="padding:14px 22px; border-top:1px solid #e2e8f0; background:#f8fafc; display:flex; justify-content:flex-end; gap:8px;">
                <button type="button" class="btn btn-secondary" onclick="closeSoalModal()" style="padding:8px 16px; border-radius:8px; font-size:13px;">Batal</button>
                <button type="submit" class="btn btn-primary" style="padding:8px 18px; border-radius:8px; font-size:13px; font-weight:700;">Simpan Butir Soal</button>
            </div>
        </form>
    </div>
</div>

<script src="{{ asset('vendor/katex/katex.min.js') }}"></script>
<script src="{{ asset('vendor/katex/auto-render.min.js') }}"></script>
<script>
    const storeUrl = @json(route('ujian.butir-soal.store', $ujian->id));
    const defaultTimerPg = {{ (int) ($ujian->timer_default ?? 90) }};
    const defaultTimerEssay = {{ (int) ($ujian->timer_essay_default ?? 180) }};
    let activeMathInput = null;

    function escapeHtml(s) {
        return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function renderKaTeX(el) {
        if (!el || typeof window.renderMathInElement !== 'function') return;
        try {
            window.renderMathInElement(el, {
                delimiters: [
                    { left: '$$', right: '$$', display: true },
                    { left: '\\[', right: '\\]', display: true },
                    { left: '$', right: '$', display: false },
                    { left: '\\(', right: '\\)', display: false },
                ],
                throwOnError: false,
                strict: false,
            });
        } catch (e) {}
    }

    function openImgZoom(url) {
        document.getElementById('imgZoomSrc').src = url;
        document.getElementById('imgZoomModal').style.display = 'flex';
    }

    function setActiveMathInput(el) {
        activeMathInput = el;
    }

    function insertMathSnippet(snippet) {
        const target = activeMathInput || document.getElementById('soalPertanyaanInput');
        if (!target) return;
        const start = target.selectionStart ?? target.value.length;
        const end = target.selectionEnd ?? target.value.length;
        target.value = target.value.slice(0, start) + snippet + target.value.slice(end);
        target.focus();
        const pos = start + snippet.length;
        target.setSelectionRange(pos, pos);
        target.dispatchEvent(new Event('input'));
    }

    const storageBaseUrl = @json(rtrim(asset('storage'), '/'));

    function renderRichQuestionPreview(raw) {
        const lines = String(raw ?? '').split(/\r?\n/);
        const isTbl = l => {
            const t = l.trim();
            return t.length >= 3 && t.startsWith('|') && t.endsWith('|');
        };
        const parseRow = l => l.trim().slice(1, -1).split(/(?<!\\)\|/).map(c => c.replace(/\\\|/g, '|').trim());
        const isSep = cells => cells.length > 0 && cells.every(c => /^:?-{2,}:?$/.test(c));
        const fmtCell = text => {
            let count = 0;
            const out = escapeHtml(text).replace(/\[\[IMG:([A-Za-z0-9_\-\/]+\.(?:png|jpg|jpeg|gif|webp|svg))\]\]/gi, (_, p) => {
                if (p.includes('..')) return '';
                count++;
                const u = escapeHtml(storageBaseUrl + '/' + p.replace(/^\/+/, ''));
                return `<img src="${u}" class="soal-inline-img" onclick="openImgZoom(this.src)" alt="Ilustrasi">`;
            }).trim();
            if (count > 0 && out.replace(/<img\b[^>]*>/g, '').trim() === '') {
                return `<div class="soal-inline-img-group">${out}</div>`;
            }
            return out;
        };

        const blocks = [];
        let i = 0;
        while (i < lines.length) {
            if (isTbl(lines[i])) {
                const rows = [];
                while (i < lines.length && isTbl(lines[i])) {
                    rows.push(parseRow(lines[i]));
                    i++;
                }
                const hasSep = rows.length >= 2 && isSep(rows[1]);
                const firstHasImg = rows[0].some(c => c.includes('[[IMG:'));
                let html = '<div class="soal-table-wrap"><table class="soal-table">';
                if (hasSep && !firstHasImg) {
                    html += '<thead><tr>' + rows[0].map(c => `<th>${fmtCell(c)}</th>`).join('') + '</tr></thead><tbody>';
                    for (let r = 2; r < rows.length; r++) {
                        html += '<tr>' + rows[r].map(c => `<td${c.includes('[[IMG:') ? ' class="soal-table-media-cell"' : ''}>${fmtCell(c)}</td>`).join('') + '</tr>';
                    }
                    html += '</tbody>';
                } else {
                    html += '<tbody>';
                    rows.forEach((row, rIdx) => {
                        if (rIdx === 1 && hasSep) return;
                        html += '<tr>' + row.map(c => `<td${c.includes('[[IMG:') ? ' class="soal-table-media-cell"' : ''}>${fmtCell(c)}</td>`).join('') + '</tr>';
                    });
                    html += '</tbody>';
                }
                html += '</table></div>';
                blocks.push(html);
            } else {
                const txt = [];
                while (i < lines.length && !isTbl(lines[i])) {
                    txt.push(fmtCell(lines[i]));
                    i++;
                }
                blocks.push(`<div class="soal-text-block">${txt.join('<br>')}</div>`);
            }
        }
        return blocks.join('');
    }

    function updateMathPreview(inputId, previewId) {
        const input = document.getElementById(inputId);
        const box = document.getElementById(previewId);
        if (!input || !box) return;
        const val = input.value.trim();
        if (val === '' || (!val.includes('$') && !val.includes('|') && !val.includes('[[IMG:'))) {
            box.style.display = 'none';
            box.innerHTML = '';
            return;
        }
        box.style.display = 'block';
        box.innerHTML = renderRichQuestionPreview(val);
        renderKaTeX(box);
    }

    function showPreviewImage(boxId, url) {
        const box = document.getElementById(boxId);
        if (!box) return;
        if (!url) {
            box.style.display = 'none';
            box.innerHTML = '';
            return;
        }
        box.style.display = 'block';
        box.innerHTML = `<img src="${escapeHtml(url)}" style="max-width:220px; max-height:110px; border:1px solid #cbd5e1; border-radius:8px; padding:4px; background:#ffffff; display:block;">`;
    }

    function previewSelectedFile(fileInput, boxId) {
        if (fileInput.files && fileInput.files[0]) {
            const url = URL.createObjectURL(fileInput.files[0]);
            showPreviewImage(boxId, url);
        }
    }

    function toggleSoalTipeFields() {
        const tipe = document.getElementById('soalTipeSelect').value;
        const isEssay = tipe === 'essay';
        document.getElementById('pgOptionsSection').style.display = isEssay ? 'none' : 'flex';
        document.getElementById('kunciPgWrap').style.display = isEssay ? 'none' : 'block';
        document.getElementById('essayExtraSection').style.display = isEssay ? 'flex' : 'none';
    }

    function resetEditorFields() {
        document.getElementById('formButirSoal').reset();
        document.getElementById('previewPertanyaan').style.display = 'none';
        showPreviewImage('previewGambarSoal', null);
        document.getElementById('wrapHapusGambarSoal').style.display = 'none';
        ['A', 'B', 'C', 'D', 'E'].forEach(L => {
            document.getElementById('previewOpsi' + L).style.display = 'none';
            showPreviewImage('previewGambarOpsi' + L, null);
            document.getElementById('wrapHapusGambarOpsi' + L).style.display = 'none';
        });
    }

    function openAddSoalModal(defaultTipe) {
        resetEditorFields();
        document.getElementById('soalModalTitle').textContent = 'Tambah Butir Soal Baru';
        document.getElementById('formButirSoal').action = storeUrl;
        document.getElementById('soalMethodInput').value = 'POST';
        document.getElementById('tipeSoalWrap').style.display = 'block';
        document.getElementById('soalTipeSelect').value = defaultTipe || 'pg';
        document.getElementById('soalTimerInput').value = (defaultTipe === 'essay') ? defaultTimerEssay : defaultTimerPg;
        toggleSoalTipeFields();
        activeMathInput = document.getElementById('soalPertanyaanInput');
        document.getElementById('soalEditorModal').style.display = 'flex';
    }

    function openEditSoalModal(btn) {
        resetEditorFields();
        const data = JSON.parse(btn.getAttribute('data-soal') || '{}');
        const isEssay = data.tipe_soal === 'essay';

        document.getElementById('soalModalTitle').textContent = 'Edit Soal ' + (isEssay ? 'Essay' : 'PG') + ' Nomor ' + data.nomor_soal;
        document.getElementById('formButirSoal').action = data.update_url;
        document.getElementById('soalMethodInput').value = 'PUT';
        document.getElementById('tipeSoalWrap').style.display = 'none';
        document.getElementById('soalTipeSelect').value = isEssay ? 'essay' : 'pg';
        document.getElementById('soalTimerInput').value = data.timer_detik || (isEssay ? defaultTimerEssay : defaultTimerPg);
        document.getElementById('soalPertanyaanInput').value = data.pertanyaan || '';
        updateMathPreview('soalPertanyaanInput', 'previewPertanyaan');

        if (data.gambar_url) {
            showPreviewImage('previewGambarSoal', data.gambar_url);
            document.getElementById('wrapHapusGambarSoal').style.display = 'inline-flex';
        }

        if (isEssay) {
            document.getElementById('soalSkorMaksInput').value = data.skor_maks ?? '';
            document.getElementById('soalPedomanInput').value = data.pedoman_jawaban || '';
        } else {
            document.getElementById('soalKunciSelect').value = (data.kunci_jawaban || 'A').toUpperCase();
            ['A', 'B', 'C', 'D', 'E'].forEach(L => {
                const key = 'opsi_' + L.toLowerCase();
                document.getElementById('soalOpsi' + L).value = data[key] || '';
                updateMathPreview('soalOpsi' + L, 'previewOpsi' + L);
                const imgUrl = (data.opsi_gambar_urls || {})[L] || null;
                if (imgUrl) {
                    showPreviewImage('previewGambarOpsi' + L, imgUrl);
                    document.getElementById('wrapHapusGambarOpsi' + L).style.display = 'inline-flex';
                }
            });
        }

        toggleSoalTipeFields();
        activeMathInput = document.getElementById('soalPertanyaanInput');
        document.getElementById('soalEditorModal').style.display = 'flex';
    }

    function closeSoalModal() {
        document.getElementById('soalEditorModal').style.display = 'none';
    }

    // Dukungan Paste gambar (Ctrl+V) langsung dari Snipping Tool / Screenshot ke kotak upload gambar
    document.querySelectorAll('.paste-zone').forEach(zone => {
        zone.addEventListener('paste', function (e) {
            const items = (e.clipboardData || window.clipboardData)?.items || [];
            for (const item of items) {
                if (item.type && item.type.startsWith('image/')) {
                    const blob = item.getAsFile();
                    if (!blob) continue;
                    const ext = (blob.type.split('/')[1] || 'png').replace('jpeg', 'jpg');
                    const file = new File([blob], 'paste_' + Date.now() + '.' + ext, { type: blob.type });
                    const dt = new DataTransfer();
                    dt.items.add(file);
                    const fileInput = document.getElementById(zone.getAttribute('data-file-input'));
                    if (fileInput) {
                        fileInput.files = dt.files;
                        previewSelectedFile(fileInput, zone.getAttribute('data-preview-box'));
                    }
                    e.preventDefault();
                    break;
                }
            }
        });
    });

    // Render KaTeX pada seluruh kartu soal saat halaman terbuka
    window.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('.katex-render-scope').forEach(renderKaTeX);
    });
</script>
@endsection
