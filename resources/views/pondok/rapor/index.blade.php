@extends('layouts.app')

@section('title', 'Rapor Pondok')

@section('header-actions')
<div class="pr-header-actions">
    @if($isAdmin && auth()->user()->canDo('kurikulum_pengajian', 'view'))
        <a href="{{ route('kurikulum-pengajian.index') }}" class="btn btn-secondary btn-sm">Atur Kurikulum Pengajian</a>
    @endif
    @if($isAdmin && auth()->user()->canDo('plotting_wali_kamar', 'view'))
        <a href="{{ route('plotting-wali-kamar.index') }}" class="btn btn-secondary btn-sm">Plotting Wali Kamar</a>
    @endif
</div>
@endsection

@section('content')
<div class="pr-page">

    {{-- Tab Switcher (untuk Admin ada 2 tab; Wali Kamar langsung ke Input & Cetak) --}}
    @if($isAdmin)
    <div class="pr-tabs-wrap">
        <div class="pr-tabs">
            <a href="{{ route('pondok.rapor.index', ['tab' => 'rapor', 'periode_id' => $periode->id]) }}"
               class="pr-tab {{ $activeTab === 'rapor' ? 'is-active' : '' }}">
                Input &amp; Cetak Rapor
            </a>
            <a href="{{ route('pondok.rapor.index', ['tab' => 'periode', 'periode_id' => $periode->id]) }}"
               class="pr-tab {{ $activeTab === 'periode' ? 'is-active' : '' }}">
                Periode &amp; Pengaturan Cetak
            </a>
        </div>
    </div>
    @endif

    @if($activeTab === 'periode' && $isAdmin)
        {{-- TAB 2: PERIODE & PENGATURAN CETAK --}}
        <div class="pr-grid-2">
            <div class="pr-card">
                <div class="pr-card-head">
                    <h3>Pengaturan Tanggal &amp; Watermark ({{ $periode->label }})</h3>
                </div>
                <form method="POST" action="{{ route('pondok.rapor.periode.update', $periode->id) }}" class="pr-card-body">
                    @csrf
                    @method('PUT')
                    <div class="pr-field">
                        <label>Tempat Tanda Tangan Rapor</label>
                        <input type="text" name="tempat_rapor" class="pr-input" value="{{ $periode->tempat_rapor ?: 'Madiun' }}" required>
                    </div>
                    <div class="pr-field">
                        <label>Tanggal Rapor</label>
                        <input type="date" name="tanggal_rapor" class="pr-input" value="{{ $periode->tanggal_rapor?->toDateString() }}">
                    </div>
                    <label style="display:flex; align-items:center; gap:8px; font-size:13.5px; cursor:pointer;">
                        <input type="checkbox" name="tampilkan_watermark" value="1" {{ $periode->tampilkan_watermark ? 'checked' : '' }}>
                        <span>Tampilkan watermark logo Pondok Pesantren Al Muttaqin di belakang tabel rapor</span>
                    </label>
                    <div>
                        <button type="submit" class="btn btn-primary btn-sm">Simpan Pengaturan Cetak</button>
                    </div>
                </form>
            </div>

            <div class="pr-card">
                <div class="pr-card-head">
                    <h3>Buat Periode Rapor Baru</h3>
                </div>
                <form method="POST" action="{{ route('pondok.rapor.periode.store') }}" class="pr-card-body">
                    @csrf
                    <div class="pr-grid-2-tight">
                        <div class="pr-field">
                            <label>Tahun Ajaran <span style="color:#dc2626;">*</span></label>
                            <input type="text" name="tahun_ajaran" class="pr-input" placeholder="2026/2027" required>
                        </div>
                        <div class="pr-field">
                            <label>Semester <span style="color:#dc2626;">*</span></label>
                            <select name="semester" class="pr-input" required>
                                <option value="Ganjil">Ganjil</option>
                                <option value="Genap">Genap</option>
                            </select>
                        </div>
                    </div>
                    <div class="pr-grid-2-tight">
                        <div class="pr-field">
                            <label>Tempat Rapor</label>
                            <input type="text" name="tempat_rapor" class="pr-input" value="Madiun">
                        </div>
                        <div class="pr-field">
                            <label>Tanggal Rapor</label>
                            <input type="date" name="tanggal_rapor" class="pr-input" value="{{ now()->toDateString() }}">
                        </div>
                    </div>
                    <input type="hidden" name="tampilkan_watermark" value="1">
                    <label style="display:flex; align-items:center; gap:8px; font-size:13px; cursor:pointer;">
                        <input type="checkbox" name="set_active" value="1" checked>
                        <span>Langsung jadikan periode aktif</span>
                    </label>
                    <div>
                        <button type="submit" class="btn btn-primary btn-sm">+ Tambah Periode</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="pr-card" style="margin-top:16px;">
            <div class="pr-card-head">
                <h3>Daftar Periode Rapor Pondok</h3>
            </div>
            <div class="pr-table-wrap">
                <table class="pr-table">
                    <thead>
                        <tr>
                            <th>Periode</th>
                            <th>Tempat &amp; Tanggal Rapor</th>
                            <th>Status</th>
                            <th style="text-align:center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($periodes as $p)
                            <tr>
                                <td><strong>{{ $p->label }}</strong></td>
                                <td>{{ $p->tanggal_rapor_formatted }}</td>
                                <td>
                                    @if($p->is_active)
                                        <span class="pr-badge pr-badge-ok">Aktif</span>
                                    @else
                                        <span class="pr-badge pr-badge-muted">Arsip</span>
                                    @endif
                                </td>
                                <td style="text-align:center;">
                                    @if(!$p->is_active)
                                        <form method="POST" action="{{ route('pondok.rapor.periode.activate', $p->id) }}" style="margin:0; display:inline;">
                                            @csrf
                                            <button type="submit" class="btn btn-secondary btn-sm">Aktifkan</button>
                                        </form>
                                    @else
                                        <a href="{{ route('pondok.rapor.index', ['tab' => 'periode', 'periode_id' => $p->id]) }}" class="btn btn-secondary btn-sm">Pilih</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @else
        {{-- TAB 1: INPUT & CETAK RAPOR SANTRI --}}
        @if(!$isAdmin && $allowedKamars->isEmpty())
            <div class="pr-alert-warn">
                <strong>Akun Anda belum ditugaskan sebagai Wali Kamar.</strong>
                Wali kamar hanya dapat mengakses Rapor Pondok untuk santri di kamarnya sendiri. Silakan hubungi Admin Pondok untuk menetapkan kamar binaan Anda di menu <strong>Pengaturan Pondok &rarr; Plotting Wali Kamar</strong>.
            </div>
        @elseif(!$isAdmin)
            <div class="pr-alert-info">
                Anda masuk sebagai <strong>Wali Kamar</strong> untuk:
                <strong>{{ $allowedKamars->map(fn($k) => $k->display_name)->implode(', ') }}</strong>.
                Daftar di bawah hanya menampilkan santri pada kamar binaan Anda.
            </div>
        @endif

        <div class="pr-card pr-card-visible">
            <div class="pr-filter-bar">
                <form method="GET" action="{{ route('pondok.rapor.index') }}" class="pr-filter-grid">
                    <div class="pr-filter-col">
                        <label class="pr-filter-label">Periode</label>
                        <select name="periode_id" class="pr-input" onchange="this.form.submit()">
                            @foreach($periodes as $p)
                                <option value="{{ $p->id }}" {{ (int) $periode->id === (int) $p->id ? 'selected' : '' }}>
                                    {{ $p->label }} {{ $p->is_active ? '(Aktif)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="pr-filter-col">
                        <label class="pr-filter-label">Kelas Pengajian</label>
                        <select name="kelas_pengajian_id" class="pr-input" onchange="this.form.submit()">
                            <option value="">Semua Kelas Pengajian</option>
                            @foreach($kelasList as $kls)
                                <option value="{{ $kls->id }}" {{ (int) $filterKelasId === (int) $kls->id ? 'selected' : '' }}>
                                    {{ $kls->nama_kelas }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="pr-filter-col">
                        <label class="pr-filter-label">Kamar Asrama</label>
                        <select name="kamar" class="pr-input" onchange="this.form.submit()">
                            <option value="">{{ $isAdmin ? 'Semua Kamar' : 'Semua Kamar Binaan Saya' }}</option>
                            @foreach($allowedKamars as $km)
                                <option value="{{ $km->nama_kamar }}" {{ $filterKamar === $km->nama_kamar ? 'selected' : '' }}>
                                    {{ $km->display_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="pr-filter-col">
                        <label class="pr-filter-label">Cari Santri / NIS</label>
                        <div class="pr-search-row">
                            <input type="text" name="search" value="{{ $search }}" placeholder="Nama santri atau NIS..." class="pr-input">
                            <button type="submit" class="btn btn-primary btn-sm" style="white-space:nowrap;">Cari</button>
                        </div>
                    </div>
                </form>

                <div class="pr-toolbar-meta">
                    <div class="pr-toolbar-count">
                        Menampilkan <strong>{{ $rows->count() }}</strong> santri
                        @if($filterKelasId || $filterKamar !== '' || $search !== '')
                            &bull; <a href="{{ route('pondok.rapor.index', ['periode_id' => $periode->id]) }}" style="color:#2563eb; font-weight:700; text-decoration:none;">Reset Filter</a>
                        @endif
                    </div>
                    @if($rows->isNotEmpty())
                        <a href="{{ route('pondok.rapor.cetak-massal', array_filter([
                            'periode_id' => $periode->id,
                            'kelas_pengajian_id' => $filterKelasId,
                            'kamar' => $filterKamar ?: null,
                        ])) }}" target="_blank" class="btn btn-success btn-sm" style="white-space:nowrap;">
                            Cetak Massal ({{ $rows->count() }} Santri)
                        </a>
                    @endif
                </div>
            </div>

            <div class="pr-table-wrap">
                <table class="pr-table">
                    <thead>
                        <tr>
                            <th style="width:48px; text-align:center;">No</th>
                            <th>Santri &amp; Kelas Pengajian</th>
                            <th>Kamar &amp; Pamong</th>
                            <th style="text-align:center;">Tgl Masuk Kelas</th>
                            <th style="text-align:center;">Status Rapor</th>
                            <th style="width:195px; text-align:center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $idx => $row)
                            @php
                                $sw = $row['siswa'];
                                $rapor = $row['rapor'];
                            @endphp
                            <tr id="prRow-{{ $sw->id }}">
                                <td style="text-align:center; color:var(--text-muted); font-weight:600;">{{ $idx + 1 }}</td>
                                <td>
                                    <div style="font-weight:700; color:var(--text-primary);">{{ $sw->nama_lengkap }}</div>
                                    <div style="font-size:12px; color:var(--text-muted);">
                                        {{ $sw->kelasPengajian?->nama_kelas ?: 'Belum masuk kelas pengajian' }}
                                        @if($sw->no_induk_tampil)
                                            &bull; NIS: {{ $sw->no_induk_tampil }}
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div style="font-weight:600;">{{ $sw->kamar ?: '-' }}</div>
                                    <div style="font-size:11.5px; color:var(--text-muted);" class="js-row-pamong">
                                        {{ $row['pamong_nama'] ?: 'Wali kamar belum diatur' }}
                                    </div>
                                </td>
                                <td style="text-align:center; font-size:12.5px;" class="js-row-tgl">
                                    {{ $row['tanggal_masuk'] ? \Carbon\Carbon::parse($row['tanggal_masuk'])->translatedFormat('d M Y') : '-' }}
                                </td>
                                <td style="text-align:center;" class="js-row-status">
                                    @if($rapor && $row['is_nilai_lengkap'] && $row['materi_count'] > 0)
                                        <span class="pr-badge pr-badge-ok">Lengkap ({{ $row['materi_count'] }} Materi)</span>
                                    @elseif($rapor)
                                        <span class="pr-badge pr-badge-warn">Sebagian</span>
                                    @else
                                        <span class="pr-badge pr-badge-muted">Belum Diisi</span>
                                    @endif
                                </td>
                                <td style="text-align:center;">
                                    <div style="display:inline-flex; gap:6px; align-items:center; flex-wrap:nowrap;">
                                        <button type="button"
                                                class="btn btn-primary btn-sm"
                                                style="white-space:nowrap;"
                                                onclick="openRaporModal({{ $sw->id }})">
                                            Input Rapor
                                        </button>
                                        <a href="{{ route('pondok.rapor.cetak', ['siswa' => $sw->id, 'periode_id' => $periode->id]) }}"
                                           target="_blank"
                                           class="btn btn-secondary btn-sm"
                                           style="white-space:nowrap;">
                                            Cetak
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align:center; padding:34px; color:var(--text-muted);">
                                    Tidak ada data santri yang cocok dengan filter saat ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>

{{-- MODAL INPUT RAPOR PONDOK SANTRI (LIVE SAVE TANPA RELOAD) --}}
<div id="prModalBackdrop" class="pr-modal-backdrop" style="display:none;">
    <div class="pr-modal">
        <div class="pr-modal-head">
            <div>
                <h3 id="prModalTitle" style="margin:0; font-size:17px; font-weight:800;">Input Rapor Pondok</h3>
                <div id="prModalSubtitle" style="font-size:12px; color:var(--text-muted); margin-top:2px;">-</div>
            </div>
            <button type="button" class="pr-modal-close" onclick="closeRaporModal()">&times;</button>
        </div>

        <div class="pr-modal-body" id="prModalBody">
            <input type="hidden" id="prSiswaId" value="">

            {{-- Identitas --}}
            <div class="pr-section-box">
                <div class="pr-section-title">Identitas di Header Rapor</div>
                <div class="pr-grid-3">
                    <div class="pr-field">
                        <label>Nama Santri</label>
                        <input type="text" id="prNamaSantri" class="pr-input" readonly style="background:#f8fafc;">
                    </div>
                    <div class="pr-field">
                        <label>Tanggal Masuk Kelas Pengajian</label>
                        <input type="date" id="prTanggalMasuk" class="pr-input">
                    </div>
                    <div class="pr-field">
                        <label>Kelas (Tampil di Rapor)</label>
                        <input type="text" id="prKelasTampil" class="pr-input" placeholder="cth: Lambatan">
                    </div>
                </div>
            </div>

            {{-- 1. Materi Makna --}}
            <div class="pr-section-box">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:10px;">
                    <div class="pr-section-title" style="margin:0;">1. Materi Makna</div>
                    <div style="display:flex; gap:6px; flex-wrap:wrap;">
                        <button type="button" class="btn btn-secondary btn-sm" id="prBtnTarikCapaian" onclick="tarikDariCapaian()">
                            Tarik dari Capaian Materi
                        </button>
                        <button type="button" class="btn btn-secondary btn-sm" onclick="addCustomMateriRow()">
                            + Tambah Baris
                        </button>
                    </div>
                </div>

                <div style="overflow-x:auto;">
                    <table class="pr-inner-table">
                        <thead>
                            <tr>
                                <th style="width:38px; text-align:center;">No</th>
                                <th>Materi</th>
                                <th style="width:90px; text-align:center;">Jml Hal</th>
                                <th style="width:185px; text-align:center;">Halaman Terisi</th>
                                <th style="min-width:190px;">Keterangan (Tampil di Rapor)</th>
                                <th style="width:42px;"></th>
                            </tr>
                        </thead>
                        <tbody id="prMateriTbody"></tbody>
                    </table>
                </div>
            </div>

            {{-- 2. Kemampuan --}}
            <div class="pr-section-box">
                <div class="pr-section-title">2. Kemampuan (Nilai Angka &amp; Terbilang Huruf Otomatis)</div>
                <table class="pr-inner-table">
                    <thead>
                        <tr>
                            <th style="width:44px; text-align:center;">No</th>
                            <th>Materi</th>
                            <th style="width:120px; text-align:center;">Angka (0–100)</th>
                            <th>Huruf (Terbilang Otomatis)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td style="text-align:center;">1</td>
                            <td><strong>Bacaan</strong></td>
                            <td><input type="number" id="prNilaiBacaan" min="0" max="100" class="pr-input pr-num-input" oninput="refreshTerbilang()"></td>
                            <td><span id="prHurufBacaan" class="pr-terbilang-preview">-</span></td>
                        </tr>
                        <tr>
                            <td style="text-align:center;">2</td>
                            <td><strong>Hafalan</strong></td>
                            <td><input type="number" id="prNilaiHafalan" min="0" max="100" class="pr-input pr-num-input" oninput="refreshTerbilang()"></td>
                            <td><span id="prHurufHafalan" class="pr-terbilang-preview">-</span></td>
                        </tr>
                        <tr>
                            <td style="text-align:center;">3</td>
                            <td><strong>Makna dan Keterangan</strong></td>
                            <td><input type="number" id="prNilaiMakna" min="0" max="100" class="pr-input pr-num-input" oninput="refreshTerbilang()"></td>
                            <td><span id="prHurufMakna" class="pr-terbilang-preview">-</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            {{-- 3. Catatan Pamong & Tanda Tangan --}}
            <div class="pr-section-box">
                <div class="pr-section-title">3. Catatan Pamong &amp; Penandatangan</div>
                <div class="pr-field" style="margin-bottom:10px;">
                    <label>Catatan Pamong</label>
                    <textarea id="prCatatanPamong" rows="3" class="pr-input" placeholder="Tulis catatan pembinaan, akhlak, dan perkembangan mengaji santri..."></textarea>
                </div>
                <div class="pr-grid-2-tight">
                    <div class="pr-field">
                        <label>Jabatan Tanda Tangan (otomatis dari Plotting Wali Kamar)</label>
                        <input type="text" id="prPamongJabatan" class="pr-input" placeholder="cth: Pamong Kelas 7">
                    </div>
                    <div class="pr-field">
                        <label>Nama Pamong / Wali Kamar</label>
                        <input type="text" id="prPamongNama" class="pr-input" placeholder="cth: RUSDI NURMANAKIB">
                    </div>
                </div>
            </div>
        </div>

        <div class="pr-modal-foot">
            <a id="prBtnCetakModal" href="#" target="_blank" class="btn btn-secondary btn-sm">Cetak A4</a>
            <div style="display:flex; gap:8px;">
                <button type="button" class="btn btn-secondary btn-sm" onclick="closeRaporModal()">Tutup</button>
                <button type="button" class="btn btn-primary btn-sm" id="prBtnSimpan" onclick="saveRaporModal()">Simpan Rapor</button>
            </div>
        </div>
    </div>
</div>

<style>
    .pr-page { width: 100%; max-width: none; margin: 0; }
    .pr-header-actions { display: flex; gap: 8px; flex-wrap: wrap; }
    .pr-tabs-wrap { display: flex; justify-content: center; margin-bottom: 16px; }
    .pr-tabs { display: inline-flex; gap: 6px; padding: 5px; background: var(--bg-surface); border: 1px solid var(--border-light); border-radius: 999px; }
    .pr-tab { padding: 7px 18px; border-radius: 999px; font-size: 13px; font-weight: 700; color: var(--text-secondary); text-decoration: none; border: 1px solid transparent; }
    .pr-tab.is-active { background: #fff; color: #1d4ed8; border-color: #3b82f6; box-shadow: 0 1px 4px rgba(59,130,246,0.16); }
    .pr-alert-warn { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 14px 16px; border-radius: 12px; font-size: 13.5px; margin-bottom: 14px; line-height: 1.5; }
    .pr-alert-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 12px; font-size: 13px; margin-bottom: 14px; }
    .pr-card { background: var(--bg-surface); border: 1px solid var(--border-light); border-radius: 16px; overflow: hidden; box-shadow: 0 2px 10px rgba(15,23,42,0.04); }
    .pr-card-visible { overflow: visible; }
    .pr-card-head { padding: 14px 18px; border-bottom: 1px solid var(--border-light); }
    .pr-card-head h3 { margin: 0; font-size: 15px; font-weight: 800; }
    .pr-card-body { padding: 16px 18px; display: flex; flex-direction: column; gap: 12px; }
    .pr-filter-bar { padding: 16px 18px 14px; border-bottom: 1px solid var(--border-light); display: flex; flex-direction: column; gap: 12px; }
    .pr-filter-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)) minmax(230px, 1.25fr); gap: 12px; align-items: end; }
    .pr-filter-col { display: flex; flex-direction: column; gap: 5px; min-width: 0; }
    .pr-filter-label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: var(--text-muted); margin: 0; }
    .pr-search-row { display: flex; gap: 6px; align-items: stretch; }
    .pr-search-row .pr-input { flex: 1; min-width: 0; }
    .pr-toolbar-meta { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; padding-top: 10px; border-top: 1px dashed var(--border-light); }
    .pr-toolbar-count { font-size: 12.5px; color: var(--text-secondary); }
    .pr-input { width: 100%; padding: 8px 11px; border: 1px solid var(--border-light); border-radius: 9px; font-size: 14px; background: var(--bg-surface); color: var(--text-primary); }
    .pr-table-wrap { overflow-x: auto; border-bottom-left-radius: 16px; border-bottom-right-radius: 16px; }
    @media (max-width: 1100px) {
        .pr-filter-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 640px) {
        .pr-filter-grid { grid-template-columns: 1fr; }
    }
    .pr-table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
    .pr-table thead th { background: #102a56; color: #fff; padding: 11px 14px; text-align: left; font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; white-space: nowrap; }
    .pr-table tbody td { padding: 11px 14px; border-bottom: 1px solid var(--border-subtle, #eef2f7); vertical-align: middle; }
    .pr-badge { display: inline-flex; padding: 3px 10px; border-radius: 999px; font-size: 11.5px; font-weight: 700; white-space: nowrap; }
    .pr-badge-ok { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
    .pr-badge-warn { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
    .pr-badge-muted { background: #f1f5f9; color: #64748b; border: 1px solid #cbd5e1; }
    .pr-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
    .pr-grid-2-tight { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .pr-grid-3 { display: grid; grid-template-columns: 1.3fr 1fr 1fr; gap: 10px; }
    .pr-field label { display: block; font-size: 12px; font-weight: 700; color: var(--text-secondary); margin-bottom: 4px; }
    .pr-modal-backdrop { position: fixed; inset: 0; background: rgba(15,23,42,0.58); z-index: 1300; align-items: center; justify-content: center; padding: 14px; }
    .pr-modal { background: var(--bg-surface, #fff); border-radius: 16px; width: 100%; max-width: 920px; max-height: 92vh; display: flex; flex-direction: column; overflow: hidden; box-shadow: 0 24px 60px rgba(15,23,42,0.32); }
    .pr-modal-head { padding: 14px 18px; border-bottom: 1px solid var(--border-light); display: flex; justify-content: space-between; align-items: center; }
    .pr-modal-close { border: none; background: none; font-size: 24px; color: var(--text-muted); cursor: pointer; line-height: 1; }
    .pr-modal-body { padding: 16px 18px; overflow-y: auto; display: flex; flex-direction: column; gap: 14px; }
    .pr-modal-foot { padding: 12px 18px; border-top: 1px solid var(--border-light); display: flex; justify-content: space-between; align-items: center; background: #f8fafc; }
    .pr-section-box { border: 1px solid var(--border-light); border-radius: 12px; padding: 12px 14px; background: var(--bg-surface); }
    .pr-section-title { font-size: 13.5px; font-weight: 800; color: #102a56; margin-bottom: 10px; }
    .pr-inner-table { width: 100%; border-collapse: collapse; font-size: 13px; }
    .pr-inner-table th { background: #f1f5f9; color: #334155; padding: 7px 9px; font-size: 11.5px; text-align: left; border-bottom: 1px solid #cbd5e1; }
    .pr-inner-table td { padding: 7px 8px; border-bottom: 1px solid #eef2f7; vertical-align: middle; }
    .pr-num-input { text-align: center; font-weight: 700; padding: 6px 8px; }
    .pr-terbilang-preview { font-weight: 700; color: #1d4ed8; font-size: 13.5px; }
    .pr-mini-btn { padding: 3px 7px; font-size: 11px; font-weight: 700; border-radius: 6px; border: 1px solid #cbd5e1; background: #fff; color: #334155; cursor: pointer; }
    .pr-mini-btn:hover { background: #eff6ff; border-color: #3b82f6; color: #1d4ed8; }
    .pr-ket-pill { display: inline-block; padding: 3px 9px; border-radius: 6px; font-size: 12px; font-weight: 700; }
    .pr-ket-belum { background: #f1f5f9; color: #64748b; }
    .pr-ket-sedang { background: #eff6ff; color: #1d4ed8; }
    .pr-ket-khatam { background: #ecfdf5; color: #047857; }
    @media (max-width: 768px) {
        .pr-grid-2, .pr-grid-2-tight, .pr-grid-3 { grid-template-columns: 1fr; }
        .pr-input { font-size: 16px; }
        .pr-input-auto, .pr-input-search { width: 100%; }
    }
</style>

<script>
const PR_PERIODE_ID = {{ (int) $periode->id }};
const PR_SHOW_URL_TPL = @json(route('pondok.rapor.santri.show', ['siswa' => '__ID__']));
const PR_SAVE_URL_TPL = @json(route('pondok.rapor.santri.save', ['siswa' => '__ID__']));
const PR_TARIK_URL_TPL = @json(route('pondok.rapor.santri.tarik-capaian', ['siswa' => '__ID__']));
const PR_CETAK_URL_TPL = @json(route('pondok.rapor.cetak', ['siswa' => '__ID__']));
const PR_CSRF = '{{ csrf_token() }}';

let prCurrentMateris = [];

function terbilangIndonesia(val) {
    if (val === '' || val === null || val === undefined || isNaN(Number(val))) return '-';
    const n = Math.round(Number(val));
    if (n < 0) return 'Minus ' + terbilangIndonesia(Math.abs(n));
    const sat = ['Nol','Satu','Dua','Tiga','Empat','Lima','Enam','Tujuh','Delapan','Sembilan','Sepuluh','Sebelas'];
    function spell(x) {
        if (x < 12) return sat[x];
        if (x < 20) return sat[x - 10] + ' Belas';
        if (x < 100) {
            const p = Math.floor(x / 10), s = x % 10;
            return sat[p] + ' Puluh' + (s > 0 ? ' ' + spell(s) : '');
        }
        if (x < 200) {
            const s = x - 100;
            return 'Seratus' + (s > 0 ? ' ' + spell(s) : '');
        }
        if (x < 1000) {
            const r = Math.floor(x / 100), s = x % 100;
            return sat[r] + ' Ratus' + (s > 0 ? ' ' + spell(s) : '');
        }
        return String(x);
    }
    return spell(n).replace(/\s+/g, ' ').trim();
}

function formatKeteranganMateri(terisi, total) {
    const t = Math.max(0, parseInt(terisi || 0, 10));
    const j = Math.max(0, parseInt(total || 0, 10));
    if (t <= 0) return { text: 'Belum dikaji', cls: 'pr-ket-belum' };
    if (j > 0 && t >= j) return { text: 'Khatam', cls: 'pr-ket-khatam' };
    if (j > 0) return { text: t + ' dari ' + j + ' halaman terisi', cls: 'pr-ket-sedang' };
    return { text: t + ' halaman terisi', cls: 'pr-ket-sedang' };
}

function refreshTerbilang() {
    document.getElementById('prHurufBacaan').textContent = terbilangIndonesia(document.getElementById('prNilaiBacaan').value);
    document.getElementById('prHurufHafalan').textContent = terbilangIndonesia(document.getElementById('prNilaiHafalan').value);
    document.getElementById('prHurufMakna').textContent = terbilangIndonesia(document.getElementById('prNilaiMakna').value);
}

function renderMateriTable() {
    const tbody = document.getElementById('prMateriTbody');
    if (!prCurrentMateris.length) {
        tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding:18px; color:#64748b;">Belum ada daftar materi kurikulum untuk kelas pengajian santri ini. Klik <strong>+ Tambah Baris</strong> atau atur di <strong>Pengaturan Pondok &rarr; Kurikulum Pengajian</strong>.</td></tr>';
        return;
    }

    tbody.innerHTML = prCurrentMateris.map((m, idx) => {
        const ket = formatKeteranganMateri(m.halaman_terisi, m.jumlah_halaman);
        return `
            <tr>
                <td style="text-align:center; font-weight:700; color:#64748b;">${idx + 1}</td>
                <td>
                    <input type="text" class="pr-input" style="padding:5px 8px; font-size:13px;"
                           value="${escapeAttr(m.nama_materi)}"
                           oninput="prCurrentMateris[${idx}].nama_materi = this.value">
                </td>
                <td>
                    <input type="number" min="0" max="5000" class="pr-input pr-num-input" style="font-size:13px;"
                           value="${parseInt(m.jumlah_halaman || 0, 10)}"
                           oninput="updateMateriNumber(${idx}, 'jumlah_halaman', this.value)">
                </td>
                <td>
                    <div style="display:flex; align-items:center; gap:4px; justify-content:center;">
                        <input type="number" min="0" max="${Math.max(5000, parseInt(m.jumlah_halaman || 0, 10))}"
                               class="pr-input pr-num-input" style="width:72px; font-size:13px;"
                               id="prTerisi-${idx}"
                               value="${parseInt(m.halaman_terisi || 0, 10)}"
                               oninput="updateMateriNumber(${idx}, 'halaman_terisi', this.value)">
                        <button type="button" class="pr-mini-btn" onclick="setMateriQuick(${idx}, 0)" title="Belum dikaji">0</button>
                        <button type="button" class="pr-mini-btn" onclick="setMateriQuick(${idx}, 'khatam')" title="Tandai Khatam (100%)">Khatam</button>
                    </div>
                </td>
                <td>
                    <span id="prKet-${idx}" class="pr-ket-pill ${ket.cls}">${ket.text}</span>
                </td>
                <td style="text-align:center;">
                    <button type="button" class="pr-mini-btn" style="color:#dc2626;" onclick="removeMateriRow(${idx})" title="Hapus baris">&times;</button>
                </td>
            </tr>
        `;
    }).join('');
}

function escapeAttr(str) {
    return String(str ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

function updateMateriNumber(idx, field, val) {
    const num = Math.max(0, parseInt(val || '0', 10) || 0);
    prCurrentMateris[idx][field] = num;
    const ket = formatKeteranganMateri(prCurrentMateris[idx].halaman_terisi, prCurrentMateris[idx].jumlah_halaman);
    const el = document.getElementById('prKet-' + idx);
    if (el) {
        el.textContent = ket.text;
        el.className = 'pr-ket-pill ' + ket.cls;
    }
}

function setMateriQuick(idx, mode) {
    const total = Math.max(0, parseInt(prCurrentMateris[idx].jumlah_halaman || 0, 10));
    const nextVal = mode === 'khatam' ? total : 0;
    prCurrentMateris[idx].halaman_terisi = nextVal;
    const inp = document.getElementById('prTerisi-' + idx);
    if (inp) inp.value = nextVal;
    updateMateriNumber(idx, 'halaman_terisi', nextVal);
}

function addCustomMateriRow() {
    prCurrentMateris.push({
        kurikulum_id: null,
        nama_materi: '',
        jumlah_halaman: 50,
        halaman_terisi: 0,
        keterangan_custom: ''
    });
    renderMateriTable();
}

function removeMateriRow(idx) {
    prCurrentMateris.splice(idx, 1);
    renderMateriTable();
}

async function openRaporModal(siswaId) {
    const backdrop = document.getElementById('prModalBackdrop');
    document.getElementById('prSiswaId').value = String(siswaId);
    document.getElementById('prModalTitle').textContent = 'Memuat Rapor Pondok...';
    document.getElementById('prModalSubtitle').textContent = 'Mohon tunggu sebentar';
    document.getElementById('prBtnCetakModal').href = PR_CETAK_URL_TPL.replace('__ID__', String(siswaId)) + '?periode_id=' + PR_PERIODE_ID;
    backdrop.style.display = 'flex';

    try {
        const res = await fetch(PR_SHOW_URL_TPL.replace('__ID__', String(siswaId)) + '?periode_id=' + PR_PERIODE_ID, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        if (!res.ok || !data.success) throw new Error(data.message || 'Gagal memuat data rapor.');

        document.getElementById('prModalTitle').textContent = 'Rapor Pondok — ' + data.siswa.nama_lengkap;
        document.getElementById('prModalSubtitle').textContent = data.periode.label + ' • Kamar: ' + data.siswa.kamar;
        document.getElementById('prNamaSantri').value = data.siswa.nama_lengkap;
        document.getElementById('prTanggalMasuk').value = data.rapor.tanggal_masuk || '';
        document.getElementById('prKelasTampil').value = data.rapor.nama_kelas_tampil || '';
        document.getElementById('prNilaiBacaan').value = data.rapor.nilai_bacaan ?? '';
        document.getElementById('prNilaiHafalan').value = data.rapor.nilai_hafalan ?? '';
        document.getElementById('prNilaiMakna').value = data.rapor.nilai_makna_keterangan ?? '';
        document.getElementById('prCatatanPamong').value = data.rapor.catatan_pamong || '';
        document.getElementById('prPamongJabatan').value = data.rapor.pamong_jabatan || 'Pamong';
        document.getElementById('prPamongNama').value = data.rapor.pamong_nama || '';

        prCurrentMateris = (data.materis || []).map(m => ({
            kurikulum_id: m.kurikulum_id || null,
            nama_materi: m.nama_materi || '',
            jumlah_halaman: parseInt(m.jumlah_halaman || 0, 10),
            halaman_terisi: parseInt(m.halaman_terisi || 0, 10),
            keterangan_custom: m.keterangan_custom || ''
        }));

        renderMateriTable();
        refreshTerbilang();
    } catch (err) {
        closeRaporModal();
        if (window.Swal) Swal.fire({ icon: 'error', title: 'Gagal', text: err.message });
        else alert(err.message);
    }
}

function closeRaporModal() {
    document.getElementById('prModalBackdrop').style.display = 'none';
}

async function tarikDariCapaian() {
    const siswaId = document.getElementById('prSiswaId').value;
    if (!siswaId) return;
    const btn = document.getElementById('prBtnTarikCapaian');
    btn.disabled = true;
    btn.textContent = 'Menarik...';
    try {
        const res = await fetch(PR_TARIK_URL_TPL.replace('__ID__', siswaId), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': PR_CSRF,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ periode_id: PR_PERIODE_ID })
        });
        const data = await res.json();
        if (!res.ok || !data.success) throw new Error(data.message || 'Gagal menarik capaian materi.');

        prCurrentMateris = (data.materis || []).map(m => ({
            kurikulum_id: m.kurikulum_id || null,
            nama_materi: m.nama_materi || '',
            jumlah_halaman: parseInt(m.jumlah_halaman || 0, 10),
            halaman_terisi: parseInt(m.halaman_terisi || 0, 10),
            keterangan_custom: m.keterangan_custom || ''
        }));
        renderMateriTable();
        if (window.Swal) {
            Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: data.message, showConfirmButton: false, timer: 2200 });
        }
    } catch (err) {
        alert(err.message);
    } finally {
        btn.disabled = false;
        btn.textContent = 'Tarik dari Capaian Materi';
    }
}

async function saveRaporModal() {
    const siswaId = document.getElementById('prSiswaId').value;
    if (!siswaId) return;

    const cleanMateris = prCurrentMateris
        .filter(m => String(m.nama_materi || '').trim() !== '')
        .map(m => ({
            kurikulum_id: m.kurikulum_id || null,
            nama_materi: String(m.nama_materi).trim(),
            jumlah_halaman: Math.max(0, parseInt(m.jumlah_halaman || 0, 10) || 0),
            halaman_terisi: Math.max(0, parseInt(m.halaman_terisi || 0, 10) || 0),
            keterangan_custom: m.keterangan_custom || null
        }));

    const payload = {
        periode_id: PR_PERIODE_ID,
        nama_kelas_tampil: document.getElementById('prKelasTampil').value.trim() || null,
        tanggal_masuk: document.getElementById('prTanggalMasuk').value || null,
        nilai_bacaan: document.getElementById('prNilaiBacaan').value !== '' ? parseInt(document.getElementById('prNilaiBacaan').value, 10) : null,
        nilai_hafalan: document.getElementById('prNilaiHafalan').value !== '' ? parseInt(document.getElementById('prNilaiHafalan').value, 10) : null,
        nilai_makna_keterangan: document.getElementById('prNilaiMakna').value !== '' ? parseInt(document.getElementById('prNilaiMakna').value, 10) : null,
        catatan_pamong: document.getElementById('prCatatanPamong').value.trim() || null,
        pamong_jabatan: document.getElementById('prPamongJabatan').value.trim() || null,
        pamong_nama: document.getElementById('prPamongNama').value.trim() || null,
        materis: cleanMateris
    };

    const btn = document.getElementById('prBtnSimpan');
    btn.disabled = true;
    btn.textContent = 'Menyimpan...';

    try {
        const res = await fetch(PR_SAVE_URL_TPL.replace('__ID__', siswaId), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': PR_CSRF,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (!res.ok || !data.success) throw new Error(data.message || 'Gagal menyimpan rapor.');

        // Perbarui badge baris tabel secara instan tanpa reload halaman
        const tr = document.getElementById('prRow-' + siswaId);
        if (tr) {
            const statusTd = tr.querySelector('.js-row-status');
            if (statusTd) {
                if (data.is_nilai_lengkap && data.materi_count > 0) {
                    statusTd.innerHTML = `<span class="pr-badge pr-badge-ok">Lengkap (${data.materi_count} Materi)</span>`;
                } else {
                    statusTd.innerHTML = '<span class="pr-badge pr-badge-warn">Sebagian</span>';
                }
            }
            const pamongEl = tr.querySelector('.js-row-pamong');
            if (pamongEl && data.pamong_nama) {
                pamongEl.textContent = data.pamong_nama;
            }
            const tglTd = tr.querySelector('.js-row-tgl');
            if (tglTd && data.tanggal_masuk) {
                tglTd.textContent = data.tanggal_masuk;
            }
        }

        if (window.Swal) {
            Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: data.message, showConfirmButton: false, timer: 2300 });
        }
    } catch (err) {
        if (window.Swal) Swal.fire({ icon: 'error', title: 'Gagal', text: err.message });
        else alert(err.message);
    } finally {
        btn.disabled = false;
        btn.textContent = 'Simpan Rapor';
    }
}
</script>
@endsection
