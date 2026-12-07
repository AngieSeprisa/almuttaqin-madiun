@extends('layouts.app')

@section('title', 'Tujuan Pembelajaran (TP)')

@section('content')
<div class="er-wrap">
    @include('erapor._toolbar')

    {{-- Filter Mapel, Tingkat & Semester --}}
    <div class="er-card">
        <div class="er-card-header">
            <div>
                <h2 class="er-card-title">Filter Tujuan Pembelajaran (Fase {{ $selectedFase }})</h2>
                <p class="er-card-subtitle">Sesuai Panduan e-Rapor SMP v2025.2, deskripsi TP otomatis diformat diawali huruf kecil tanpa kata "Peserta didik dapat"</p>
            </div>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                @if($selectedMapelId)
                    <a href="{{ route('erapor.tp.template', ['lembaga_id' => $lembaga->id, 'mata_pelajaran_id' => $selectedMapelId, 'tingkat' => $selectedTingkat, 'semester' => $selectedSemester]) }}"
                       class="er-btn er-btn-sm er-btn-outline">Download Template Excel</a>
                @endif
            </div>
        </div>
        <div class="er-card-body">
            <form method="GET" action="{{ route('erapor.tp.index') }}" class="er-form-grid" style="align-items:end;">
                <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
                <div>
                    <label class="er-label">Mata Pelajaran</label>
                    <select name="mata_pelajaran_id" class="er-select" onchange="this.form.submit()">
                        @forelse($mapels as $mp)
                            <option value="{{ $mp->id }}" {{ (int) $selectedMapelId === (int) $mp->id ? 'selected' : '' }}>
                                {{ $mp->mata_pelajaran }}
                            </option>
                        @empty
                            <option value="">-- Belum ada mapel --</option>
                        @endforelse
                    </select>
                </div>
                <div>
                    <label class="er-label">Tingkat Kelas</label>
                    <select name="tingkat" class="er-select" onchange="this.form.submit()">
                        @foreach($tingkatOptions as $t)
                            <option value="{{ $t }}" {{ (int) $selectedTingkat === (int) $t ? 'selected' : '' }}>
                                Tingkat {{ $t }} (Fase {{ \App\Models\Classroom::defaultFaseForTingkat($t) }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="er-label">Semester</label>
                    <select name="semester" class="er-select" onchange="this.form.submit()">
                        <option value="Ganjil" {{ $selectedSemester === 'Ganjil' ? 'selected' : '' }}>Ganjil</option>
                        <option value="Genap" {{ $selectedSemester === 'Genap' ? 'selected' : '' }}>Genap</option>
                    </select>
                </div>
            </form>
        </div>
    </div>

    @if($selectedMapelId)
    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap:18px;">
        {{-- Tambah TP Manual (Bisa Multi-Baris Sekaligus) --}}
        <div class="er-card">
            <div class="er-card-header">
                <h2 class="er-card-title">Tambah Tujuan Pembelajaran</h2>
            </div>
            <div class="er-card-body">
                <form action="{{ route('erapor.tp.store') }}" method="POST" style="display:flex; flex-direction:column; gap:12px;">
                    @csrf
                    <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
                    <input type="hidden" name="mata_pelajaran_id" value="{{ $selectedMapelId }}">
                    <input type="hidden" name="tingkat" value="{{ $selectedTingkat }}">
                    <input type="hidden" name="semester" value="{{ $selectedSemester }}">
                    <div>
                        <label class="er-label">Deskripsi TP (1 baris = 1 Tujuan Pembelajaran)</label>
                        <textarea name="deskripsi_list" rows="4" class="er-textarea" required
                                  placeholder="memahami operasi hitung bilangan bulat serta penerapannya dalam kehidupan sehari-hari&#10;menganalisis bentuk aljabar dan menyelesaikan persamaan linear satu variabel"></textarea>
                    </div>
                    <div>
                        <button type="submit" class="er-btn er-btn-primary">+ Simpan TP</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Import Excel TP --}}
        <div class="er-card">
            <div class="er-card-header">
                <h2 class="er-card-title">Import TP dari Excel</h2>
            </div>
            <div class="er-card-body">
                <form action="{{ route('erapor.tp.import') }}" method="POST" enctype="multipart/form-data" style="display:flex; flex-direction:column; gap:12px;">
                    @csrf
                    <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
                    <input type="hidden" name="mata_pelajaran_id" value="{{ $selectedMapelId }}">
                    <input type="hidden" name="tingkat" value="{{ $selectedTingkat }}">
                    <input type="hidden" name="semester" value="{{ $selectedSemester }}">
                    <div>
                        <label class="er-label">Pilih File Excel (.xlsx / .xls)</label>
                        <input type="file" name="file" class="er-input" accept=".xlsx,.xls,.csv" required>
                        <div style="font-size:11.5px; color:var(--text-muted); margin-top:5px;">
                            Gunakan tombol <strong>Download Template Excel</strong> di atas agar format kolom sesuai.
                        </div>
                    </div>
                    <div>
                        <button type="submit" class="er-btn er-btn-success">Upload &amp; Import Excel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Daftar TP Tersimpan --}}
    <div class="er-card">
        <div class="er-card-header">
            <h2 class="er-card-title">Daftar Tujuan Pembelajaran ({{ $tps->count() }} TP)</h2>
        </div>
        <div class="er-table-wrap">
            <table class="er-table">
                <thead>
                    <tr>
                        <th style="width:55px;">No</th>
                        <th>Deskripsi Tujuan Pembelajaran</th>
                        <th style="width:120px;">Status</th>
                        <th style="width:155px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tps as $i => $tp)
                        <tr>
                            <td><strong>TP {{ $i + 1 }}</strong></td>
                            <td>
                                <form action="{{ route('erapor.tp.update', $tp) }}" method="POST" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap; margin:0;">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
                                    <input type="text" name="deskripsi" class="er-input" style="flex:1; min-width:260px;" value="{{ $tp->deskripsi }}" required>
                                    <label style="font-size:12px; white-space:nowrap;">
                                        <input type="checkbox" name="is_active" value="1" {{ $tp->is_active ? 'checked' : '' }}> Aktif
                                    </label>
                                    <button type="submit" class="er-btn er-btn-sm er-btn-primary">Simpan</button>
                                </form>
                            </td>
                            <td>
                                <span class="er-badge {{ $tp->is_active ? 'er-badge-success' : 'er-badge-neutral' }}">
                                    {{ $tp->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td>
                                <form action="{{ route('erapor.tp.destroy', $tp) }}" method="POST" onsubmit="return confirm('Hapus Tujuan Pembelajaran ini?')" style="margin:0;">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
                                    <button type="submit" class="er-btn er-btn-sm er-btn-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="text-align:center; padding:28px; color:var(--text-muted);">
                                Belum ada Tujuan Pembelajaran untuk mapel, tingkat, dan semester ini. Silakan tambahkan di form atas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif
</div>
@endsection
