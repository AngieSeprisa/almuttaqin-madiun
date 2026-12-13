@extends('layouts.app')

@section('title', 'Penilaian Ekstrakurikuler e-Rapor')

@section('content')
<div class="er-wrap">
    @include('erapor._toolbar')

    @if(!$canEdit)
        <div class="er-alert er-alert-warning">
            <span><strong>Mode Baca Saja:</strong> Akses input nilai ekstrakurikuler sedang ditutup oleh Admin e-Rapor.</span>
        </div>
    @endif

    <div class="er-card">
        <div class="er-card-header">
            <div>
                <h2 class="er-card-title">Pilih Ekstrakurikuler</h2>
                <p class="er-card-subtitle">Isi predikat &amp; deskripsi capaian kegiatan ekstrakurikuler yang akan tampil pada rapor</p>
            </div>
            @if($selectedEkskul)
                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                    <a href="{{ route('erapor.ekskul.template', array_filter(['lembaga_id' => $lembaga->id, 'ekstrakurikuler_id' => $selectedEkskul->id, 'kelas' => $filterKelas ?: null])) }}"
                       class="er-btn er-btn-sm er-btn-outline">Download Format Excel</a>
                    @if($canEdit)
                        <button type="button" class="er-btn er-btn-sm er-btn-amber" onclick="document.getElementById('importEkskulModal').classList.add('open')">
                            Import Excel
                        </button>
                    @endif
                </div>
            @endif
        </div>
        <div class="er-card-body">
            @if($ekskuls->isEmpty())
                <div style="text-align:center; padding:18px; color:var(--text-muted);">
                    Belum ada kegiatan ekstrakurikuler yang tersedia untuk akun / lembaga ini.
                </div>
            @else
                <form method="GET" action="{{ route('erapor.ekskul.index') }}" class="er-form-grid" style="align-items:end;">
                    <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
                    <div>
                        <label class="er-label">Kegiatan Ekstrakurikuler</label>
                        <select name="ekstrakurikuler_id" class="er-select" onchange="this.form.submit()">
                            @foreach($ekskuls as $ek)
                                <option value="{{ $ek->id }}" {{ $selectedEkskul && $selectedEkskul->id === $ek->id ? 'selected' : '' }}>
                                    {{ $ek->nama_ekskul }}{{ $ek->is_wajib ? ' [Wajib]' : '' }} {{ $ek->nama_pembina ? '(' . $ek->nama_pembina . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="er-label">Filter Kelas (Opsional)</label>
                        <select name="kelas" class="er-select" onchange="this.form.submit()">
                            <option value="">Semua Kelas Anggota</option>
                            @foreach($classrooms as $cls)
                                <option value="{{ $cls->nama_kelas }}" {{ $filterKelas === $cls->nama_kelas ? 'selected' : '' }}>{{ $cls->nama_kelas }}</option>
                            @endforeach
                        </select>
                    </div>
                </form>
            @endif
        </div>
    </div>

    @if($selectedEkskul)
    <div class="er-card" id="erEkskulCard">
        <form action="{{ route('erapor.ekskul.save') }}" method="POST" data-live-target="#erEkskulCard">
            @csrf
            <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
            <input type="hidden" name="ekstrakurikuler_id" value="{{ $selectedEkskul->id }}">
            @if($filterKelas !== '')
                <input type="hidden" name="kelas" value="{{ $filterKelas }}">
            @endif

            <div class="er-card-header">
                <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                    <h2 class="er-card-title">Anggota {{ $selectedEkskul->nama_ekskul }} ({{ $members->count() }} Siswa)</h2>
                    @if($selectedEkskul->is_wajib)
                        <span style="display:inline-flex; align-items:center; padding:2px 9px; border-radius:999px; font-size:11px; font-weight:700; background:#DCFCE7; color:#15803D; border:1px solid #BBF7D0;">Wajib &bull; Semua Siswa</span>
                    @endif
                </div>
                @if($canEdit && $members->isNotEmpty())
                    <button type="submit" class="er-btn er-btn-primary">Simpan Nilai Ekskul</button>
                @endif
            </div>

            <div class="er-table-wrap">
                <table class="er-table">
                    <thead>
                        <tr>
                            <th style="width:45px;">No</th>
                            <th style="min-width:190px;">Nama Siswa</th>
                            <th style="width:90px;">Kelas</th>
                            <th style="width:175px;">Predikat</th>
                            <th style="min-width:280px;">Keterangan / Deskripsi</th>
                            <th style="width:85px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($members as $i => $m)
                            @php $ne = $nilaiMap->get($m->id); @endphp
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>
                                    <strong>{{ $m->nama_lengkap }}</strong>
                                    <div style="font-size:11.5px; color:var(--text-muted);">NISN: {{ $m->nisn ?: '-' }}</div>
                                </td>
                                <td>{{ $m->kelas ?: '-' }}</td>
                                <td>
                                    <select name="rows[{{ $m->id }}][predikat]" class="er-select" {{ $canEdit ? '' : 'disabled' }}>
                                        <option value="">-- Pilih --</option>
                                        @foreach(\App\Models\EraporNilaiEkskul::PREDIKAT_OPTIONS as $pred)
                                            <option value="{{ $pred }}" {{ $ne?->predikat === $pred ? 'selected' : '' }}>{{ $pred }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <textarea name="rows[{{ $m->id }}][deskripsi]" rows="2" class="er-textarea"
                                              placeholder="Contoh: Sangat aktif mengikuti latihan dan menunjukkan kedisiplinan tinggi."
                                              {{ $canEdit ? '' : 'disabled' }}>{{ $ne?->deskripsi }}</textarea>
                                </td>
                                <td>
                                    @if($ne && $canEdit)
                                        <button type="button" class="er-btn er-btn-sm er-btn-danger"
                                                onclick="deleteEkskulRow('{{ route('erapor.ekskul.destroy', $ne) }}')">Hapus</button>
                                    @else
                                        <span style="color:var(--text-muted);">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align:center; padding:24px; color:var(--text-muted);">
                                    Belum ada anggota terdaftar di ekstrakurikuler ini. Atur anggota di menu Pengaturan Sekolah &rarr; Ekstrakurikuler.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($canEdit && $members->isNotEmpty())
                <div style="padding:14px 20px; border-top:1px solid var(--border-light); display:flex; justify-content:flex-end;">
                    <button type="submit" class="er-btn er-btn-primary">Simpan Nilai Ekskul</button>
                </div>
            @endif
        </form>
    </div>

    <form id="deleteEkskulForm" method="POST" data-live-target="#erEkskulCard" style="display:none;">
        @csrf
        @method('DELETE')
        <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
        @if($filterKelas !== '')
            <input type="hidden" name="kelas" value="{{ $filterKelas }}">
        @endif
    </form>

    <div class="er-modal-backdrop" id="importEkskulModal" onclick="if(event.target===this)this.classList.remove('open')">
        <div class="er-modal">
            <div class="er-card-header">
                <h3 class="er-card-title">Import Nilai Ekskul dari Excel</h3>
                <button type="button" onclick="document.getElementById('importEkskulModal').classList.remove('open')" style="background:none;border:none;font-size:20px;cursor:pointer;color:var(--text-muted);">&times;</button>
            </div>
            <form action="{{ route('erapor.ekskul.import') }}" method="POST" enctype="multipart/form-data" class="er-card-body" style="display:flex; flex-direction:column; gap:12px;">
                @csrf
                <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
                <input type="hidden" name="ekstrakurikuler_id" value="{{ $selectedEkskul->id }}">
                @if($filterKelas !== '')
                    <input type="hidden" name="kelas" value="{{ $filterKelas }}">
                @endif
                <div>
                    <label class="er-label">Pilih File Excel (.xlsx / .xls)</label>
                    <input type="file" name="file" class="er-input" accept=".xlsx,.xls,.csv" required>
                </div>
                <div style="display:flex; justify-content:flex-end; gap:8px;">
                    <button type="button" class="er-btn er-btn-outline" onclick="document.getElementById('importEkskulModal').classList.remove('open')">Batal</button>
                    <button type="submit" class="er-btn er-btn-success">Upload &amp; Import</button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>

<script>
    function deleteEkskulRow(url) {
        if (!confirm('Hapus nilai ekstrakurikuler siswa ini?')) return;
        const f = document.getElementById('deleteEkskulForm');
        f.action = url;
        if (typeof f.requestSubmit === 'function') {
            f.requestSubmit();
        } else {
            f.submit();
        }
    }
</script>
@endsection
