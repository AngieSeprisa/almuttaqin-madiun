@extends('layouts.app')

@section('title', 'Input Nilai & Deskripsi Rapor')

@section('content')
<div class="er-wrap">
    @include('erapor._toolbar')

    @if(!$canEdit)
        <div class="er-alert er-alert-warning">
            <span><strong>Mode Baca Saja:</strong> Akses input nilai untuk semester {{ $periode->label }} sedang ditutup oleh Admin e-Rapor.</span>
        </div>
    @endif

    {{-- Panel Filter Kelas & Mata Pelajaran yang Ringkas & Terstruktur --}}
    @php
        $dinilaiCount = $selectedPb ? $students->filter(fn ($sw) => $nilais->get($sw->id)?->nilai_akhir !== null)->count() : 0;
        $totalSiswaCount = $students->count();
    @endphp
    <div class="er-card">
        <div class="er-card-header" style="gap:12px;">
            <div>
                <h2 class="er-card-title">Filter Kelas &amp; Mata Pelajaran</h2>
                <p class="er-card-subtitle">Pilih kelas terlebih dahulu, lalu pilih mata pelajaran yang akan dinilai</p>
            </div>
            @if($selectedPb)
                <div style="display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
                    <a href="{{ route('erapor.nilai.template', ['lembaga_id' => $lembaga->id, 'pembelajaran_id' => $selectedPb->id]) }}"
                       class="er-btn er-btn-sm er-btn-outline" title="Unduh template Excel untuk diisi nilai &amp; deskripsi">
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                        <span>Format Excel</span>
                    </a>
                    @if($canEdit)
                        <button type="button" class="er-btn er-btn-sm er-btn-amber" onclick="document.getElementById('importNilaiModal').classList.add('open')">
                            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
                            <span>Import Excel</span>
                        </button>
                    @endif
                    <a href="{{ route('erapor.nilai.export-kemendikdasmen', ['lembaga_id' => $lembaga->id, 'pembelajaran_id' => $selectedPb->id]) }}"
                       class="er-btn er-btn-sm er-btn-success" title="File Excel siap bantu upload ke e-Rapor Kemendikdasmen / Dapodik">
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
                        <span>Export Kemendikdasmen</span>
                    </a>
                </div>
            @endif
        </div>

        <div class="er-card-body" style="padding:16px 20px;">
            @if($pembelajarans->isEmpty())
                <div style="text-align:center; padding:18px; color:var(--text-muted);">
                    Belum ada Data Pembelajaran yang ditugaskan untuk Anda pada semester <strong>{{ $periode->label }}</strong>.
                    @if($isAdminErapor)
                        Silakan sinkronkan atau tambahkan di <a href="{{ route('erapor.referensi.index', ['tab' => 'pembelajaran']) }}">Pengaturan &rarr; Data Pembelajaran</a>.
                    @endif
                </div>
            @else
                <div class="er-nilai-filter-grid">
                    {{-- 1. Filter Kelas --}}
                    <form method="GET" action="{{ route('erapor.nilai.index') }}" style="margin:0;">
                        <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
                        @if($selectedPb)
                            <input type="hidden" name="mata_pelajaran_id" value="{{ $selectedPb->mata_pelajaran_id }}">
                        @endif
                        <label class="er-label" for="erFilterKelas">1. Pilih Kelas</label>
                        <select id="erFilterKelas" name="classroom_id" class="er-select" onchange="this.form.submit()">
                            @foreach($availableClassrooms as $cls)
                                @php
                                    $clsName = (string) $cls->nama_kelas;
                                    $clsLabel = stripos($clsName, 'kelas') !== false ? $clsName : 'Kelas ' . $clsName;
                                @endphp
                                <option value="{{ $cls->id }}" {{ (int) $selectedClassroomId === (int) $cls->id ? 'selected' : '' }}>
                                    {{ $clsLabel }}
                                </option>
                            @endforeach
                        </select>
                    </form>

                    {{-- 2. Filter Mata Pelajaran di Kelas Terpilih --}}
                    <form method="GET" action="{{ route('erapor.nilai.index') }}" style="margin:0;">
                        <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
                        <label class="er-label" for="erFilterMapel">2. Pilih Mata Pelajaran</label>
                        <select id="erFilterMapel" name="pembelajaran_id" class="er-select" onchange="this.form.submit()">
                            @foreach($classPembelajarans as $pb)
                                <option value="{{ $pb->id }}" {{ $selectedPb && $selectedPb->id === $pb->id ? 'selected' : '' }}>
                                    {{ $pb->mataPelajaran?->mata_pelajaran }} — {{ $pb->guru?->name ?: 'Belum ada guru' }}
                                </option>
                            @endforeach
                        </select>
                    </form>

                    @if($selectedPb && !empty($ujianRefs) && $canEdit)
                        <div style="display:flex; align-items:flex-end;">
                            <button type="button" class="er-btn er-btn-outline" style="width:100%; white-space:nowrap;" onclick="applyUjianRefs()">
                                Isi dari Nilai Ujian ({{ count($ujianRefs) }})
                            </button>
                        </div>
                    @endif
                </div>

                @if($selectedPb)
                    {{-- Strip Info Ringkas + TP Aktif (terintegrasi agar hemat ruang & mudah dipahami) --}}
                    <div class="er-nilai-meta-strip">
                        <div class="er-nilai-meta-pills">
                            <span class="er-badge er-badge-neutral">
                                Pengampu: <strong style="color:var(--text-primary);">{{ $selectedPb->guru?->name ?: 'Belum diatur' }}</strong>
                            </span>
                            <span class="er-badge {{ $dinilaiCount === $totalSiswaCount && $totalSiswaCount > 0 ? 'er-badge-success' : 'er-badge-info' }}">
                                Progres: {{ $dinilaiCount }} / {{ $totalSiswaCount }} Siswa Dinilai
                            </span>
                            <span class="er-badge {{ $tps->isNotEmpty() ? 'er-badge-info' : 'er-badge-warning' }}">
                                Tujuan Pembelajaran: {{ $tps->count() }} TP
                            </span>
                        </div>
                        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                            @if($tps->isNotEmpty())
                                <button type="button" class="er-btn er-btn-sm er-btn-outline" id="btnToggleTpList" onclick="toggleTpRefPanel()">
                                    Sembunyikan Daftar TP
                                </button>
                            @endif
                            @if(auth()->user()->canDo('erapor_tp', 'view'))
                                <a href="{{ route('erapor.tp.index', ['mata_pelajaran_id' => $selectedPb->mata_pelajaran_id, 'tingkat' => $selectedPb->classroom?->tingkat, 'semester' => $periode->semester]) }}"
                                   class="er-btn er-btn-sm er-btn-outline">Kelola TP</a>
                            @endif
                        </div>
                    </div>

                    @if($tps->isEmpty())
                        <div class="er-nilai-tp-note">
                            Belum ada TP aktif untuk <strong>{{ $selectedPb->mataPelajaran?->mata_pelajaran }} Tingkat {{ $selectedPb->classroom?->tingkat }}</strong>. Anda tetap bisa mengisi <strong>Nilai Akhir</strong> dan <strong>Deskripsi</strong> secara manual / via <strong>Import Excel</strong>, atau klik <strong>Kelola TP</strong> bila ingin deskripsi terbentuk otomatis.
                        </div>
                    @else
                        <div class="er-nilai-tp-list" id="erTpRefPanel">
                            @foreach($tps as $tIdx => $tp)
                                <div class="er-nilai-tp-item">
                                    <span class="er-badge er-badge-info" style="padding:2px 8px; font-size:11px; flex-shrink:0;">TP {{ $tIdx + 1 }}</span>
                                    <span>{{ $tp->deskripsi }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                @endif
            @endif
        </div>
    </div>

    <style>
        .er-nilai-filter-grid {
            display: grid;
            grid-template-columns: minmax(190px, 260px) minmax(240px, 1fr) auto;
            gap: 14px;
            align-items: end;
        }
        .er-nilai-meta-strip {
            margin-top: 14px;
            padding-top: 14px;
            border-top: 1px solid var(--border-light, #e2e8f0);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .er-nilai-meta-pills {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }
        .er-nilai-tp-note {
            margin-top: 10px;
            padding: 9px 12px;
            border-radius: 10px;
            background: rgba(245, 158, 11, 0.09);
            border: 1px solid rgba(245, 158, 11, 0.25);
            color: #92400e;
            font-size: 12.5px;
            line-height: 1.45;
        }
        html.dark-mode .er-nilai-tp-note {
            background: rgba(245, 158, 11, 0.14);
            color: #fcd34d;
        }
        .er-nilai-tp-list {
            margin-top: 10px;
            padding: 10px 12px;
            border-radius: 10px;
            background: var(--bg-page, #f8fafc);
            border: 1px solid var(--border-light, #e2e8f0);
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .er-nilai-tp-item {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            font-size: 12.5px;
            line-height: 1.4;
            color: var(--text-primary, #0f172a);
        }
        @media (max-width: 768px) {
            .er-nilai-filter-grid {
                grid-template-columns: 1fr;
                gap: 10px;
            }
        }
    </style>

    @if($selectedPb)
        {{-- Tabel Input Nilai Rapor --}}
        <div class="er-card" id="erNilaiCard">
            <form action="{{ route('erapor.nilai.save') }}" method="POST" id="formBulkNilai" data-live-target="#erNilaiCard">
                @csrf
                <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
                <input type="hidden" name="pembelajaran_id" value="{{ $selectedPb->id }}">

                <div class="er-card-header">
                    <div>
                        <h2 class="er-card-title">Input Nilai — Kelas {{ $selectedPb->classroom?->nama_kelas }} &bull; {{ $selectedPb->mataPelajaran?->mata_pelajaran }} ({{ $students->count() }} Siswa)</h2>
                        <p class="er-card-subtitle">
                            @if($tps->isNotEmpty())
                                Centang <strong>T</strong> untuk TP yang dicapai sangat baik, dan <strong>R</strong> untuk TP yang perlu peningkatan
                            @else
                                Isi <strong>Nilai Akhir (0–100)</strong>, lalu klik <strong>Edit Deskripsi</strong> atau gunakan <strong>Import Excel</strong> untuk mengisi deskripsi capaian
                            @endif
                        </p>
                    </div>
                    @if($canEdit)
                        <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
                            @if($tps->isNotEmpty())
                                <label style="font-size:12px; display:inline-flex; align-items:center; gap:5px; cursor:pointer;">
                                    <input type="checkbox" name="regenerate_deskripsi" value="1"> Generate ulang semua deskripsi
                                </label>
                            @endif
                            <button type="submit" class="er-btn er-btn-primary">Simpan Semua Nilai</button>
                        </div>
                    @endif
                </div>

                <div class="er-table-wrap">
                    <table class="er-table">
                        <thead>
                            <tr>
                                <th style="width:45px;">No</th>
                                <th style="min-width:190px;">Nama Peserta Didik</th>
                                <th class="er-col-num" style="width:104px;">Nilai Akhir</th>
                                @if($tps->isNotEmpty())
                                    <th style="min-width:190px;">TP Tercapai Optimal (T)</th>
                                    <th style="min-width:190px;">TP Perlu Peningkatan (R)</th>
                                @endif
                                <th style="min-width:260px;">Pratinjau Deskripsi Capaian</th>
                                <th style="width:120px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($students as $i => $sw)
                                @php
                                    $n = $nilais->get($sw->id);
                                    $optIds = (array) ($n?->tp_optimal_ids ?? []);
                                    $perluIds = (array) ($n?->tp_perlu_peningkatan_ids ?? []);
                                    $ref = $ujianRefs[$sw->id] ?? null;
                                @endphp
                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    <td>
                                        <strong>{{ $sw->nama_lengkap }}</strong>
                                        <div style="font-size:11.5px; color:var(--text-muted);">NISN: {{ $sw->nisn ?: '-' }}</div>
                                        @if($ref)
                                            <div style="margin-top:4px;">
                                                <span class="er-badge er-badge-info" style="font-size:11px; padding:2px 7px;">
                                                    Ref Ujian: {{ $ref['rata'] }} ({{ $ref['jml'] }}x)
                                                </span>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="er-col-num">
                                        <input type="number"
                                               inputmode="numeric"
                                               name="rows[{{ $sw->id }}][nilai_akhir]"
                                               class="er-input er-num-input js-nilai-input"
                                               data-ujian-ref="{{ $ref['rata'] ?? '' }}"
                                               min="0" max="100"
                                               value="{{ $n?->nilai_akhir }}"
                                               placeholder="0-100"
                                               {{ $canEdit ? '' : 'disabled' }}>
                                    </td>

                                    @if($tps->isNotEmpty())
                                        <td>
                                            <div style="display:flex; flex-wrap:wrap; gap:6px;">
                                                @foreach($tps as $tIdx => $tp)
                                                    <label style="display:inline-flex; align-items:center; gap:3px; padding:3px 7px; border-radius:7px; background:rgba(16,185,129,0.1); font-size:11.5px; font-weight:600; cursor:pointer;">
                                                        <input type="checkbox"
                                                               class="js-tp-check"
                                                               data-siswa="{{ $sw->id }}"
                                                               data-tp="{{ $tp->id }}"
                                                               data-kind="opt"
                                                               name="rows[{{ $sw->id }}][tp_optimal][]"
                                                               value="{{ $tp->id }}"
                                                               {{ in_array($tp->id, $optIds, true) ? 'checked' : '' }}
                                                               {{ $canEdit ? '' : 'disabled' }}>
                                                        TP{{ $tIdx + 1 }}
                                                    </label>
                                                @endforeach
                                            </div>
                                        </td>
                                        <td>
                                            <div style="display:flex; flex-wrap:wrap; gap:6px;">
                                                @foreach($tps as $tIdx => $tp)
                                                    <label style="display:inline-flex; align-items:center; gap:3px; padding:3px 7px; border-radius:7px; background:rgba(245,158,11,0.12); font-size:11.5px; font-weight:600; cursor:pointer;">
                                                        <input type="checkbox"
                                                               class="js-tp-check"
                                                               data-siswa="{{ $sw->id }}"
                                                               data-tp="{{ $tp->id }}"
                                                               data-kind="perlu"
                                                               name="rows[{{ $sw->id }}][tp_perlu][]"
                                                               value="{{ $tp->id }}"
                                                               {{ in_array($tp->id, $perluIds, true) ? 'checked' : '' }}
                                                               {{ $canEdit ? '' : 'disabled' }}>
                                                        TP{{ $tIdx + 1 }}
                                                    </label>
                                                @endforeach
                                            </div>
                                        </td>
                                    @endif

                                    <td style="font-size:12px; line-height:1.45;">
                                        @if($n && ($n->deskripsi_optimal || $n->deskripsi_perlu_peningkatan))
                                            @if($n->deskripsi_optimal)
                                                <div style="color:#065f46; margin-bottom:4px;">{{ $n->deskripsi_optimal }}</div>
                                            @endif
                                            @if($n->deskripsi_perlu_peningkatan)
                                                <div style="color:#b45309;">{{ $n->deskripsi_perlu_peningkatan }}</div>
                                            @endif
                                            @if($n->is_deskripsi_manual)
                                                <span class="er-badge er-badge-neutral" style="font-size:10.5px; padding:1px 6px; margin-top:3px;">Diedit manual</span>
                                            @endif
                                        @else
                                            <span style="color:var(--text-muted);">Belum ada deskripsi</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($n && $canEdit)
                                            @php
                                                $descModalPayload = [
                                                    'action'  => route('erapor.nilai.update-deskripsi', $n),
                                                    'nama'    => $sw->nama_lengkap,
                                                    'optimal' => $n->deskripsi_optimal ?? '',
                                                    'perlu'   => $n->deskripsi_perlu_peningkatan ?? '',
                                                ];
                                            @endphp
                                            <div style="display:flex; flex-direction:column; gap:6px;">
                                                <button type="button" class="er-btn er-btn-sm er-btn-outline"
                                                        onclick="openDescModal({{ \Illuminate\Support\Js::from($descModalPayload) }})">
                                                    Edit Deskripsi
                                                </button>
                                                <button type="button" class="er-btn er-btn-sm er-btn-danger"
                                                        onclick="deleteNilaiRow('{{ route('erapor.nilai.destroy', $n) }}', '{{ addslashes($sw->nama_lengkap) }}')">
                                                    Hapus
                                                </button>
                                            </div>
                                        @else
                                            <span style="font-size:11.5px; color:var(--text-muted);">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" style="text-align:center; padding:24px; color:var(--text-muted);">Belum ada siswa di kelas ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($canEdit && $students->isNotEmpty())
                    <div style="padding:14px 20px; border-top:1px solid var(--border-light); display:flex; justify-content:flex-end;">
                        <button type="submit" class="er-btn er-btn-primary">Simpan Semua Nilai &amp; Generate Deskripsi</button>
                    </div>
                @endif
            </form>
        </div>

        {{-- Form Delete Terpisah (menghindari nested form) --}}
        <form id="deleteNilaiForm" method="POST" data-live-target="#erNilaiCard" style="display:none;">
            @csrf
            @method('DELETE')
            <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
        </form>

        {{-- Modal Edit Deskripsi Manual --}}
        <div class="er-modal-backdrop" id="descModal" onclick="if(event.target===this)this.classList.remove('open')">
            <div class="er-modal">
                <div class="er-card-header">
                    <h3 class="er-card-title" id="descModalTitle">Edit Deskripsi Manual</h3>
                    <button type="button" onclick="document.getElementById('descModal').classList.remove('open')" style="background:none;border:none;font-size:20px;cursor:pointer;color:var(--text-muted);">&times;</button>
                </div>
                <form id="descModalForm" method="POST" data-live-target="#erNilaiCard" class="er-card-body" style="display:flex; flex-direction:column; gap:12px;">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
                    <div>
                        <label class="er-label">Deskripsi Kompetensi Tercapai Optimal</label>
                        <textarea name="deskripsi_optimal" id="dm_optimal" rows="3" class="er-textarea"></textarea>
                    </div>
                    <div>
                        <label class="er-label">Deskripsi Kompetensi Perlu Peningkatan</label>
                        <textarea name="deskripsi_perlu_peningkatan" id="dm_perlu" rows="3" class="er-textarea"></textarea>
                    </div>
                    <div style="display:flex; justify-content:flex-end; gap:8px;">
                        <button type="button" class="er-btn er-btn-outline" onclick="document.getElementById('descModal').classList.remove('open')">Batal</button>
                        <button type="submit" class="er-btn er-btn-primary">Simpan Deskripsi</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Import Excel Nilai --}}
        <div class="er-modal-backdrop" id="importNilaiModal" onclick="if(event.target===this)this.classList.remove('open')">
            <div class="er-modal">
                <div class="er-card-header">
                    <h3 class="er-card-title">Import Nilai Rapor dari Excel</h3>
                    <button type="button" onclick="document.getElementById('importNilaiModal').classList.remove('open')" style="background:none;border:none;font-size:20px;cursor:pointer;color:var(--text-muted);">&times;</button>
                </div>
                <form action="{{ route('erapor.nilai.import') }}" method="POST" enctype="multipart/form-data" class="er-card-body" style="display:flex; flex-direction:column; gap:12px;">
                    @csrf
                    <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
                    <input type="hidden" name="pembelajaran_id" value="{{ $selectedPb->id }}">
                    <p style="font-size:13px; color:var(--text-secondary); margin:0; line-height:1.5;">
                        Unduh dulu <strong>Format Excel</strong> agar susunan kolom sudah sesuai. Anda dapat mengisi <strong>Nilai Akhir</strong> disertai kode TP (<code>T</code>/<code>R</code>) untuk deskripsi otomatis, <strong>atau langsung mengisi teks</strong> pada kolom <strong>Deskripsi Tercapai Optimal</strong> &amp; <strong>Deskripsi Perlu Peningkatan</strong> (opsional).
                    </p>
                    <div>
                        <label class="er-label">Pilih File Excel (.xlsx / .xls)</label>
                        <input type="file" name="file" class="er-input" accept=".xlsx,.xls,.csv" required>
                    </div>
                    <div style="display:flex; justify-content:flex-end; gap:8px;">
                        <button type="button" class="er-btn er-btn-outline" onclick="document.getElementById('importNilaiModal').classList.remove('open')">Batal</button>
                        <button type="submit" class="er-btn er-btn-success">Upload &amp; Import</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

<script>
    // Cegah TP yang sama dicentang di Optimal (T) dan Perlu Peningkatan (R) bersamaan
    document.querySelectorAll('.js-tp-check').forEach(function(cb) {
        cb.addEventListener('change', function() {
            if (!this.checked) return;
            const siswa = this.dataset.siswa;
            const tp = this.dataset.tp;
            const opposite = this.dataset.kind === 'opt' ? 'perlu' : 'opt';
            const other = document.querySelector(`.js-tp-check[data-siswa="${siswa}"][data-tp="${tp}"][data-kind="${opposite}"]`);
            if (other) other.checked = false;
        });
    });

    function applyUjianRefs() {
        let filled = 0;
        document.querySelectorAll('.js-nilai-input').forEach(function(inp) {
            const ref = inp.dataset.ujianRef;
            if (ref !== '' && (inp.value === '' || inp.value === null)) {
                inp.value = ref;
                filled++;
            }
        });
        alert(filled > 0 ? filled + ' nilai kosong diisi dari referensi rata-rata ujian. Klik Simpan Semua Nilai untuk menyimpan.' : 'Semua siswa yang memiliki nilai ujian sudah terisi.');
    }

    function toggleTpRefPanel() {
        const panel = document.getElementById('erTpRefPanel');
        const btn = document.getElementById('btnToggleTpList');
        if (!panel || !btn) return;
        const hidden = panel.style.display === 'none';
        panel.style.display = hidden ? 'flex' : 'none';
        btn.textContent = hidden ? 'Sembunyikan Daftar TP' : 'Lihat Daftar TP';
    }

    function openDescModal(data) {
        document.getElementById('descModalTitle').textContent = 'Edit Deskripsi: ' + data.nama;
        document.getElementById('descModalForm').action = data.action;
        document.getElementById('dm_optimal').value = data.optimal;
        document.getElementById('dm_perlu').value = data.perlu;
        document.getElementById('descModal').classList.add('open');
    }

    function deleteNilaiRow(url, nama) {
        if (!confirm('Hapus nilai rapor atas nama ' + nama + '?')) return;
        const f = document.getElementById('deleteNilaiForm');
        f.action = url;
        if (typeof f.requestSubmit === 'function') {
            f.requestSubmit();
        } else {
            f.submit();
        }
    }
</script>
@endsection
