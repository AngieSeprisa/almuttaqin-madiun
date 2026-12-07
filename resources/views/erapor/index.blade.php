@extends('layouts.app')

@section('title', 'Beranda e-Rapor')

@section('content')
<div class="er-wrap">
    @include('erapor._toolbar')

    {{-- Ringkasan Metrik --}}
    <div class="er-stats-grid">
        <div class="er-stat-card">
            <span class="er-stat-label">Kesiapan Semester</span>
            <span class="er-stat-value">{{ $progressPercent }}%</span>
            <div class="er-progress-bar"><div class="er-progress-fill" style="width: {{ $progressPercent }}%"></div></div>
            <span class="er-stat-hint">{{ $doneCount }} dari {{ count($checklist) }} tahap selesai</span>
        </div>
        <div class="er-stat-card">
            <span class="er-stat-label">Rombel / Kelas Aktif</span>
            <span class="er-stat-value">{{ $stats['kelas'] }}</span>
            <span class="er-stat-hint">{{ $stats['pembelajaran'] }} pembelajaran di rapor</span>
        </div>
        <div class="er-stat-card">
            <span class="er-stat-label">Tujuan Pembelajaran (TP)</span>
            <span class="er-stat-value">{{ $stats['tp'] }}</span>
            <span class="er-stat-hint">Semester {{ $periode->semester }}</span>
        </div>
        <div class="er-stat-card">
            <span class="er-stat-label">Nilai Rapor Tersimpan</span>
            <span class="er-stat-value">{{ $stats['nilai'] }}</span>
            <span class="er-stat-hint">{{ $stats['ekskul_nilai'] }} nilai ekskul • {{ $stats['catatan_wali'] }} catatan wali</span>
        </div>
    </div>

    {{-- Pintasan Kerja Sesuai Peran --}}
    <div class="er-card">
        <div class="er-card-header">
            <div>
                <h2 class="er-card-title">Alur Kerja Cepat e-Rapor (Kurikulum Merdeka PPA 2025)</h2>
                <p class="er-card-subtitle">
                    @if($myPembelajaransCount > 0)
                        Anda mengampu <strong>{{ $myPembelajaransCount }} pembelajaran</strong> semester ini.
                    @endif
                    @if($myWaliClasses->isNotEmpty())
                        Anda adalah Wali Kelas <strong>{{ $myWaliClasses->pluck('nama_kelas')->implode(', ') }}</strong>.
                    @endif
                    @if($myPembelajaransCount === 0 && $myWaliClasses->isEmpty())
                        Pilih menu di bawah untuk menyiapkan referensi, mengisi nilai, atau mencetak rapor.
                    @endif
                </p>
            </div>
        </div>
        <div class="er-card-body" style="display:flex; flex-wrap:wrap; gap:10px;">
            @if(auth()->user()->canDo('erapor_pengaturan', 'view'))
                <a href="{{ route('erapor.referensi.index') }}" class="er-btn er-btn-outline">1. Pengaturan &amp; Referensi</a>
            @endif
            @if(auth()->user()->canDo('erapor_tp', 'view'))
                <a href="{{ route('erapor.tp.index') }}" class="er-btn er-btn-outline">2. Tujuan Pembelajaran (TP)</a>
            @endif
            @if(auth()->user()->canDo('erapor_nilai', 'view'))
                <a href="{{ route('erapor.nilai.index') }}" class="er-btn er-btn-primary">3. Input Nilai &amp; Deskripsi</a>
            @endif
            @if(auth()->user()->canDo('erapor_ekskul', 'view'))
                <a href="{{ route('erapor.ekskul.index') }}" class="er-btn er-btn-outline">4. Nilai Ekstrakurikuler</a>
            @endif
            @if(auth()->user()->canDo('erapor_wali_kelas', 'view'))
                <a href="{{ route('erapor.wali-kelas.index') }}" class="er-btn er-btn-outline">5. Kelengkapan Wali Kelas</a>
            @endif
            @if(auth()->user()->canDo('erapor_cetak', 'view'))
                <a href="{{ route('erapor.cetak.index') }}" class="er-btn er-btn-success">6. Leger &amp; Cetak Rapor</a>
            @endif
        </div>
    </div>

    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap:18px;">
        {{-- Checklist Status Kerja --}}
        <div class="er-card">
            <div class="er-card-header">
                <div>
                    <h2 class="er-card-title">Checklist Persiapan e-Rapor</h2>
                    <p class="er-card-subtitle">Status kelengkapan persiapan {{ $lembaga->nama }} — {{ $periode->label }}</p>
                </div>
            </div>
            <div class="er-card-body" style="padding:0;">
                @foreach($checklist as $item)
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; padding:12px 18px; border-bottom:1px solid var(--border-light);">
                        <div style="display:flex; align-items:flex-start; gap:10px;">
                            <span style="width:22px; height:22px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; flex-shrink:0; font-size:12px; font-weight:800; {{ $item['done'] ? 'background:#10b981;color:#fff;' : 'background:#e2e8f0;color:#64748b;' }}">
                                {{ $item['done'] ? '✓' : '•' }}
                            </span>
                            <div>
                                <div style="font-size:13px; font-weight:600; color:var(--text-primary);">{{ $item['label'] }}</div>
                                <div style="font-size:12px; color:var(--text-muted);">{{ $item['info'] }}</div>
                            </div>
                        </div>
                        <a href="{{ $item['url'] }}" class="er-btn er-btn-sm er-btn-outline">Buka</a>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Progres Penilaian per Kelas --}}
        <div class="er-card">
            <div class="er-card-header">
                <div>
                    <h2 class="er-card-title">Progres Penilaian per Rombel</h2>
                    <p class="er-card-subtitle">Jumlah mapel yang sudah tuntas dinilai per kelas</p>
                </div>
            </div>
            <div class="er-table-wrap">
                <table class="er-table">
                    <thead>
                        <tr>
                            <th>Kelas</th>
                            <th>Wali Kelas</th>
                            <th>Siswa</th>
                            <th>Mapel Tuntas</th>
                            <th>Catatan Wali</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($classProgress as $row)
                            <tr>
                                <td>
                                    <strong>{{ $row['classroom']->nama_kelas }}</strong>
                                    <div style="font-size:11px; color:var(--text-muted);">Fase {{ $row['classroom']->resolved_fase }}</div>
                                </td>
                                <td>{{ $row['classroom']->waliKelas?->nama_bergelar ?? 'Belum diatur' }}</td>
                                <td>{{ $row['student_count'] }}</td>
                                <td>
                                    <div style="display:flex; align-items:center; gap:8px;">
                                        <span class="er-badge {{ $row['pb_total'] > 0 && $row['pb_complete'] === $row['pb_total'] ? 'er-badge-success' : 'er-badge-warning' }}">
                                            {{ $row['pb_complete'] }} / {{ $row['pb_total'] }}
                                        </span>
                                        <span style="font-size:11.5px; color:var(--text-muted);">{{ $row['percent'] }}%</span>
                                    </div>
                                </td>
                                <td>{{ $row['catatan_filled'] }} / {{ $row['student_count'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="text-align:center; padding:24px; color:var(--text-muted);">
                                    Belum ada kelas aktif untuk {{ $lembaga->nama }}. Silakan atur di menu Plotting Kelas.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
