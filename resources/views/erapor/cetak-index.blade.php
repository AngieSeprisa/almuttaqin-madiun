@extends('layouts.app')

@section('title', 'Leger & Cetak Rapor PPA 2025')

@section('content')
<div class="er-wrap">
    @include('erapor._toolbar')

    {{-- Pilihan Kelas & Pengaturan Kertas / Margin Cetak --}}
    <div class="er-card">
        <div class="er-card-header">
            <div>
                <h2 class="er-card-title">Leger Excel &amp; Pengaturan Cetak Rapor</h2>
                <p class="er-card-subtitle">Sesuaikan ukuran kertas (A4 / F4), margin (mm), dan opsi tanda tangan sebelum mencetak</p>
            </div>
        </div>
        <div class="er-card-body" style="display:flex; flex-direction:column; gap:16px;">
            @if($classrooms->isEmpty())
                <div style="text-align:center; padding:18px; color:var(--text-muted);">Belum ada kelas yang tersedia untuk dicetak.</div>
            @else
                <form method="GET" action="{{ route('erapor.cetak.index') }}" class="er-form-grid" style="align-items:end;">
                    <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
                    <div>
                        <label class="er-label">Pilih Kelas</label>
                        <select name="classroom_id" class="er-select" onchange="this.form.submit()">
                            @foreach($classrooms as $cls)
                                <option value="{{ $cls->id }}" {{ $selectedClassroom && $selectedClassroom->id === $cls->id ? 'selected' : '' }}>
                                    Kelas {{ $cls->nama_kelas }} — Wali: {{ $cls->waliKelas?->nama_bergelar ?? 'Belum diatur' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </form>

                @if($selectedClassroom)
                <div style="padding:14px; border-radius:12px; background:var(--bg-page); border:1px solid var(--border-light); display:flex; flex-direction:column; gap:12px;">
                    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(125px, 1fr)); gap:10px;">
                        <div>
                            <label class="er-label">Kertas</label>
                            <select id="optKertas" class="er-select">
                                <option value="A4" {{ ($settingCetak['kertas'] ?? 'A4') === 'A4' ? 'selected' : '' }}>A4 (210x297)</option>
                                <option value="F4" {{ ($settingCetak['kertas'] ?? '') === 'F4' ? 'selected' : '' }}>F4 (215x330)</option>
                            </select>
                        </div>
                        <div>
                            <label class="er-label">Margin Atas</label>
                            <input type="number" id="optMTop" class="er-input" value="{{ $settingCetak['margin_top'] ?? 15 }}" min="5" max="40">
                        </div>
                        <div>
                            <label class="er-label">Margin Kanan</label>
                            <input type="number" id="optMRight" class="er-input" value="{{ $settingCetak['margin_right'] ?? 15 }}" min="5" max="40">
                        </div>
                        <div>
                            <label class="er-label">Margin Bawah</label>
                            <input type="number" id="optMBottom" class="er-input" value="{{ $settingCetak['margin_bottom'] ?? 15 }}" min="5" max="40">
                        </div>
                        <div>
                            <label class="er-label">Margin Kiri</label>
                            <input type="number" id="optMLeft" class="er-input" value="{{ $settingCetak['margin_left'] ?? 15 }}" min="5" max="40">
                        </div>
                        <div>
                            <label class="er-label">Posisi TTD KS</label>
                            <select id="optPosisiKs" class="er-select">
                                <option value="tengah" {{ ($settingCetak['posisi_ttd_ks'] ?? 'tengah') === 'tengah' ? 'selected' : '' }}>Tengah</option>
                                <option value="kanan" {{ ($settingCetak['posisi_ttd_ks'] ?? '') === 'kanan' ? 'selected' : '' }}>Kanan</option>
                                <option value="kiri" {{ ($settingCetak['posisi_ttd_ks'] ?? '') === 'kiri' ? 'selected' : '' }}>Kiri</option>
                            </select>
                        </div>
                        <div>
                            <label class="er-label">TTD Gambar</label>
                            <select id="optTtd" class="er-select">
                                <option value="1" {{ !empty($settingCetak['tampilkan_ttd']) ? 'selected' : '' }}>Dengan TTD</option>
                                <option value="0" {{ empty($settingCetak['tampilkan_ttd']) ? 'selected' : '' }}>Tanpa TTD</option>
                            </select>
                        </div>
                    </div>

                    <div style="display:flex; flex-wrap:wrap; gap:10px; padding-top:4px;">
                        <a href="{{ route('erapor.cetak.leger-excel', ['lembaga_id' => $lembaga->id, 'classroom_id' => $selectedClassroom->id]) }}"
                           class="er-btn er-btn-success">Download Leger Semester Ini (.xlsx)</a>
                        <a href="{{ route('erapor.cetak.leger-semua-semester', ['lembaga_id' => $lembaga->id, 'classroom_id' => $selectedClassroom->id]) }}"
                           class="er-btn er-btn-outline">Download Leger Semua Semester (.xlsx)</a>
                        <button type="button" class="er-btn er-btn-amber" onclick="openPrintUrl('{{ route('erapor.cetak.pelengkap') }}', {{ $selectedClassroom->id }}, null)">
                            Cetak Pelengkap 1 Kelas
                        </button>
                        <button type="button" class="er-btn er-btn-primary" onclick="openPrintUrl('{{ route('erapor.cetak.rapor') }}', {{ $selectedClassroom->id }}, null)">
                            Cetak Nilai Rapor 1 Kelas (PPA 2025)
                        </button>
                    </div>
                </div>
                @endif
            @endif
        </div>
    </div>

    @if($selectedClassroom)
    {{-- Status Kelengkapan Penilaian per Mapel --}}
    <div class="er-card">
        <div class="er-card-header">
            <div>
                <h2 class="er-card-title">Cek Status Penilaian — Kelas {{ $selectedClassroom->nama_kelas }}</h2>
                <p class="er-card-subtitle">Pastikan seluruh mata pelajaran sudah lengkap nilai &amp; deskripsinya sebelum mencetak rapor</p>
            </div>
        </div>
        <div class="er-table-wrap">
            <table class="er-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Mata Pelajaran</th>
                        <th>Kelompok</th>
                        <th>Guru Pengampu</th>
                        <th>Nilai Terisi</th>
                        <th>Deskripsi Terisi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($statusMapel as $idx => $st)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td><strong>{{ $st['pembelajaran']->nama_rapor }}</strong></td>
                            <td><span class="er-badge er-badge-neutral">{{ $st['pembelajaran']->kelompok_rapor }}</span></td>
                            <td>{{ $st['pembelajaran']->guru?->nama_bergelar ?? 'Belum diplot' }}</td>
                            <td>
                                <span class="er-badge {{ $st['total_siswa'] > 0 && $st['sudah_nilai'] >= $st['total_siswa'] ? 'er-badge-success' : 'er-badge-warning' }}">
                                    {{ $st['sudah_nilai'] }} / {{ $st['total_siswa'] }}
                                </span>
                            </td>
                            <td>
                                <span class="er-badge {{ $st['total_siswa'] > 0 && $st['sudah_desc'] >= $st['total_siswa'] ? 'er-badge-success' : 'er-badge-warning' }}">
                                    {{ $st['sudah_desc'] }} / {{ $st['total_siswa'] }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" style="text-align:center; padding:20px; color:var(--text-muted);">Belum ada data pembelajaran di kelas ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Daftar Siswa untuk Cetak Satuan --}}
    <div class="er-card">
        <div class="er-card-header">
            <h2 class="er-card-title">Daftar Siswa &amp; Cetak Per Siswa ({{ $students->count() }} Siswa)</h2>
        </div>
        <div class="er-table-wrap">
            <table class="er-table">
                <thead>
                    <tr>
                        <th style="width:45px;">No</th>
                        <th>Nama Peserta Didik</th>
                        <th>Mapel Dinilai</th>
                        <th>Rata-Rata</th>
                        <th>Ekskul</th>
                        <th>S / I / A</th>
                        <th>Catatan Wali</th>
                        <th>Cetak Satuan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($students as $i => $sw)
                        @php $sum = $studentSummary[$sw->id] ?? []; @endphp
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>
                                <strong>{{ $sw->nama_lengkap }}</strong>
                                <div style="font-size:11.5px; color:var(--text-muted);">NIS: {{ $sw->no_induk_tampil ?: '-' }} • NISN: {{ $sw->nisn ?: '-' }}</div>
                            </td>
                            <td>
                                <span class="er-badge {{ ($sum['mapel_total'] ?? 0) > 0 && ($sum['mapel_dinilai'] ?? 0) >= ($sum['mapel_total'] ?? 0) ? 'er-badge-success' : 'er-badge-warning' }}">
                                    {{ $sum['mapel_dinilai'] ?? 0 }} / {{ $sum['mapel_total'] ?? 0 }}
                                </span>
                            </td>
                            <td><strong>{{ $sum['rata_rata'] ?? '-' }}</strong></td>
                            <td>{{ $sum['ekskul_count'] ?? 0 }}</td>
                            <td>{{ $sum['absen'] ?? '0/0/0' }}</td>
                            <td>
                                <span class="er-badge {{ !empty($sum['has_catatan']) ? 'er-badge-success' : 'er-badge-neutral' }}">
                                    {{ !empty($sum['has_catatan']) ? 'Sudah' : 'Belum' }}
                                </span>
                            </td>
                            <td>
                                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                    <button type="button" class="er-btn er-btn-sm er-btn-outline"
                                            onclick="openPrintUrl('{{ route('erapor.cetak.pelengkap') }}', {{ $selectedClassroom->id }}, {{ $sw->id }})">
                                        Pelengkap
                                    </button>
                                    <button type="button" class="er-btn er-btn-sm er-btn-primary"
                                            onclick="openPrintUrl('{{ route('erapor.cetak.rapor') }}', {{ $selectedClassroom->id }}, {{ $sw->id }})">
                                        Nilai Rapor
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" style="text-align:center; padding:24px; color:var(--text-muted);">Belum ada siswa di kelas ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif
</div>

<script>
    function openPrintUrl(baseUrl, classroomId, siswaId) {
        const params = new URLSearchParams({
            lembaga_id: '{{ $lembaga->id }}',
            classroom_id: String(classroomId),
            kertas: document.getElementById('optKertas').value,
            margin_top: document.getElementById('optMTop').value,
            margin_right: document.getElementById('optMRight').value,
            margin_bottom: document.getElementById('optMBottom').value,
            margin_left: document.getElementById('optMLeft').value,
            posisi_ttd_ks: document.getElementById('optPosisiKs').value,
            tampilkan_ttd: document.getElementById('optTtd').value,
        });
        if (siswaId) {
            params.set('siswa_id', String(siswaId));
        }
        window.open(baseUrl + '?' + params.toString(), '_blank');
    }
</script>
@endsection
