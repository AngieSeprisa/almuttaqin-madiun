@extends('layouts.app')

@section('title', 'Kelengkapan Wali Kelas')

@section('content')
<div class="er-wrap">
    @include('erapor._toolbar')

    @if(!$canEdit)
        <div class="er-alert er-alert-warning">
            <span><strong>Mode Baca Saja:</strong> Akses input kelengkapan wali kelas sedang ditutup oleh Admin e-Rapor.</span>
        </div>
    @endif

    <div class="er-card">
        <div class="er-card-header">
            <div>
                <h2 class="er-card-title">Pilih Kelas Binaan</h2>
                <p class="er-card-subtitle">Kelola ketidakhadiran semester, catatan wali kelas, ringkasan kokurikuler, dan kenaikan kelas/kelulusan</p>
            </div>
            @if($selectedClassroom)
                <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                    <a href="{{ route('erapor.wali-kelas.template', ['lembaga_id' => $lembaga->id, 'classroom_id' => $selectedClassroom->id]) }}"
                       class="er-btn er-btn-sm er-btn-outline">Download Format Excel</a>
                    @if($canEdit)
                        <button type="button" class="er-btn er-btn-sm er-btn-amber" onclick="document.getElementById('importWaliModal').classList.add('open')">
                            Import Excel
                        </button>
                        <form action="{{ route('erapor.wali-kelas.sync-absensi') }}" method="POST" data-live-target="#erWaliCard" style="margin:0;">
                            @csrf
                            <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
                            <input type="hidden" name="classroom_id" value="{{ $selectedClassroom->id }}">
                            <button type="submit" class="er-btn er-btn-sm er-btn-success" title="Hitung otomatis jumlah hari Sakit, Izin, dan Alpa dari Jurnal Sekolah">
                                Tarik Otomatis Absensi Sekolah
                            </button>
                        </form>
                    @endif
                </div>
            @endif
        </div>
        <div class="er-card-body">
            @if($classrooms->isEmpty())
                <div style="text-align:center; padding:18px; color:var(--text-muted);">
                    Anda belum ditetapkan sebagai Wali Kelas di rombel manapun.
                    @if($isAdminErapor)
                        Silakan atur di <a href="{{ route('erapor.referensi.index', ['tab' => 'rombel']) }}">Pengaturan &rarr; Wali Kelas &amp; Rombel</a>.
                    @endif
                </div>
            @else
                <form method="GET" action="{{ route('erapor.wali-kelas.index') }}" style="display:flex; flex-wrap:wrap; gap:12px; align-items:end;">
                    <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
                    <div style="min-width:260px;">
                        <label class="er-label">Rombongan Belajar / Kelas</label>
                        <select name="classroom_id" class="er-select" onchange="this.form.submit()">
                            @foreach($classrooms as $cls)
                                <option value="{{ $cls->id }}" {{ $selectedClassroom && $selectedClassroom->id === $cls->id ? 'selected' : '' }}>
                                    Kelas {{ $cls->nama_kelas }} — Wali: {{ $cls->waliKelas?->nama_bergelar ?? 'Belum diatur' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @if($selectedClassroom && $periode->isGenap() && $canEdit)
                        <button type="button" class="er-btn er-btn-outline" onclick="setAllKenaikan('naik', '{{ addslashes($suggestedNextClass) }}')">
                            Set Semua Naik Kelas
                        </button>
                        <button type="button" class="er-btn er-btn-outline" onclick="setAllKenaikan('lulus', '')">
                            Set Semua Lulus
                        </button>
                    @endif
                </form>
            @endif
        </div>
    </div>

    @if($selectedClassroom)
    <div class="er-card" id="erWaliCard">
        <form action="{{ route('erapor.wali-kelas.save') }}" method="POST" data-live-mode="in-place">
            @csrf
            <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
            <input type="hidden" name="classroom_id" value="{{ $selectedClassroom->id }}">

            <div class="er-card-header">
                <h2 class="er-card-title">Data Kelengkapan Rapor — Kelas {{ $selectedClassroom->nama_kelas }} ({{ $students->count() }} Siswa)</h2>
                @if($canEdit && $students->isNotEmpty())
                    <button type="submit" class="er-btn er-btn-primary">Simpan Semua Data</button>
                @endif
            </div>

            <div class="er-table-wrap">
                <table class="er-table">
                    <thead>
                        <tr>
                            <th style="width:42px;">No</th>
                            <th style="min-width:170px;">Nama Siswa</th>
                            <th class="er-col-num">Sakit</th>
                            <th class="er-col-num">Izin</th>
                            <th class="er-col-num">Alpa</th>
                            <th style="min-width:230px;">Catatan Wali Kelas</th>
                            <th style="min-width:210px;">Deskripsi Kokurikuler (Opsional)</th>
                            @if($periode->isGenap())
                                <th style="min-width:190px;">Kenaikan / Kelulusan</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($students as $i => $sw)
                            @php $cat = $catatanMap->get($sw->id); @endphp
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>
                                    <strong>{{ $sw->nama_lengkap }}</strong>
                                    <div style="font-size:11px; color:var(--text-muted);">NISN: {{ $sw->nisn ?: '-' }}</div>
                                </td>
                                <td class="er-col-num">
                                    <input type="number" inputmode="numeric" name="rows[{{ $sw->id }}][sakit]" class="er-input er-num-input" min="0" value="{{ $cat?->sakit ?? 0 }}" {{ $canEdit ? '' : 'disabled' }}>
                                </td>
                                <td class="er-col-num">
                                    <input type="number" inputmode="numeric" name="rows[{{ $sw->id }}][izin]" class="er-input er-num-input" min="0" value="{{ $cat?->izin ?? 0 }}" {{ $canEdit ? '' : 'disabled' }}>
                                </td>
                                <td class="er-col-num">
                                    <input type="number" inputmode="numeric" name="rows[{{ $sw->id }}][tanpa_keterangan]" class="er-input er-num-input" min="0" value="{{ $cat?->tanpa_keterangan ?? 0 }}" {{ $canEdit ? '' : 'disabled' }}>
                                </td>
                                <td>
                                    <textarea name="rows[{{ $sw->id }}][catatan_wali]" rows="2" class="er-textarea"
                                              placeholder="Pertahankan prestasi belajar, tingkatkan kedisiplinan..."
                                              {{ $canEdit ? '' : 'disabled' }}>{{ $cat?->catatan_wali }}</textarea>
                                </td>
                                <td>
                                    <textarea name="rows[{{ $sw->id }}][kokurikuler_deskripsi]" rows="2" class="er-textarea"
                                              placeholder="Capaian kegiatan kokurikuler / profil lulusan..."
                                              {{ $canEdit ? '' : 'disabled' }}>{{ $cat?->kokurikuler_deskripsi }}</textarea>
                                </td>
                                @if($periode->isGenap())
                                    <td>
                                        <div style="display:flex; flex-direction:column; gap:6px;">
                                            <select name="rows[{{ $sw->id }}][status_kenaikan]" class="er-select js-kenaikan-status" {{ $canEdit ? '' : 'disabled' }}>
                                                <option value="">-- Pilih Status --</option>
                                                @foreach(\App\Models\EraporCatatanWali::STATUS_KENAIKAN_OPTIONS as $kVal => $kLabel)
                                                    <option value="{{ $kVal }}" {{ $cat?->status_kenaikan === $kVal ? 'selected' : '' }}>{{ $kLabel }}</option>
                                                @endforeach
                                            </select>
                                            <input type="text" name="rows[{{ $sw->id }}][tujuan_kelas]" class="er-input js-kenaikan-tujuan"
                                                   value="{{ $cat?->tujuan_kelas ?? ($cat?->status_kenaikan === 'naik' ? $suggestedNextClass : '') }}"
                                                   placeholder="Kelas tujuan (mis. VIII)" {{ $canEdit ? '' : 'disabled' }}>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="8" style="text-align:center; padding:24px; color:var(--text-muted);">Belum ada siswa di kelas ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($canEdit && $students->isNotEmpty())
                <div style="padding:14px 20px; border-top:1px solid var(--border-light); display:flex; justify-content:flex-end;">
                    <button type="submit" class="er-btn er-btn-primary">Simpan Kelengkapan Wali Kelas</button>
                </div>
            @endif
        </form>
    </div>

    <div class="er-modal-backdrop" id="importWaliModal" onclick="if(event.target===this)this.classList.remove('open')">
        <div class="er-modal">
            <div class="er-card-header">
                <h3 class="er-card-title">Import Kelengkapan Wali Kelas dari Excel</h3>
                <button type="button" onclick="document.getElementById('importWaliModal').classList.remove('open')" style="background:none;border:none;font-size:20px;cursor:pointer;color:var(--text-muted);">&times;</button>
            </div>
            <form action="{{ route('erapor.wali-kelas.import') }}" method="POST" enctype="multipart/form-data" class="er-card-body" style="display:flex; flex-direction:column; gap:12px;">
                @csrf
                <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
                <input type="hidden" name="classroom_id" value="{{ $selectedClassroom->id }}">
                <p style="font-size:13px; color:var(--text-secondary); margin:0; line-height:1.5;">
                    Unduh dulu <strong>Format Excel</strong> agar kolom <strong>Sakit, Izin, Alpa, Catatan Wali Kelas, Deskripsi Kokurikuler</strong>{{ $periode->isGenap() ? ', Status Kenaikan & Tujuan Kelas' : '' }} sudah sesuai. Kolom yang dibiarkan kosong tidak menghapus data lama yang sudah tersimpan.
                </p>
                <div>
                    <label class="er-label">Pilih File Excel (.xlsx / .xls / .csv)</label>
                    <input type="file" name="file" class="er-input" accept=".xlsx,.xls,.csv" required>
                </div>
                <div style="display:flex; justify-content:flex-end; gap:8px;">
                    <button type="button" class="er-btn er-btn-outline" onclick="document.getElementById('importWaliModal').classList.remove('open')">Batal</button>
                    <button type="submit" class="er-btn er-btn-success">Upload &amp; Import</button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>

<script>
    function setAllKenaikan(status, tujuan) {
        document.querySelectorAll('.js-kenaikan-status').forEach(sel => sel.value = status);
        document.querySelectorAll('.js-kenaikan-tujuan').forEach(inp => inp.value = tujuan);
    }
</script>
@endsection
