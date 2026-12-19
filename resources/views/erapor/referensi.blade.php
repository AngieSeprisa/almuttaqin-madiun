@extends('layouts.app')

@section('title', 'Pengaturan & Referensi e-Rapor')

@section('content')
<div class="er-wrap">
    @include('erapor._toolbar')

    {{-- Navigasi 7 Tab Referensi (Terpusat & Bebas Scrollbar Kasar) --}}
    <div class="ui-tabs-center">
        <div class="ui-pill-tabs er-tabs" role="tablist" aria-label="Tab Pengaturan e-Rapor">
            @php
                $tabs = [
                    'periode'      => '1. Periode & Tanggal Rapor',
                    'sekolah'      => '2. Sekolah, KS & Logo/TTD',
                    'guru'         => '3. Gelar & TTD Guru',
                    'rombel'       => '4. Wali Kelas & Rombel',
                    'mapel'        => '5. Mapping Mapel Rapor',
                    'pembelajaran' => '6. Data Pembelajaran',
                    'siswa'        => '7. Pelengkap & Foto Siswa',
                ];
            @endphp
            @foreach($tabs as $tKey => $tLabel)
                <a href="{{ route('erapor.referensi.index', ['tab' => $tKey, 'lembaga_id' => $lembaga->id]) }}"
                   class="ui-pill-tab er-tab {{ $activeTab === $tKey ? 'active' : '' }}"
                   role="tab"
                   aria-selected="{{ $activeTab === $tKey ? 'true' : 'false' }}">
                    {{ $tLabel }}
                </a>
            @endforeach
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- TAB 1: PERIODE SEMESTER, TANGGAL RAPOR & SETTING CETAK                --}}
    {{-- ===================================================================== --}}
    @if($activeTab === 'periode')
    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap:18px;">
        <div class="er-card">
            <div class="er-card-header">
                <div>
                    <h2 class="er-card-title">Pengaturan Tanggal &amp; Cetak Rapor ({{ $periode->label }})</h2>
                    <p class="er-card-subtitle">Berlaku untuk seluruh cetakan rapor pada periode terpilih</p>
                </div>
            </div>
            <div class="er-card-body">
                <form action="{{ route('erapor.referensi.periode.update', $periode) }}" method="POST" data-live-mode="in-place" style="display:flex; flex-direction:column; gap:14px;">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
                    <div class="er-form-grid">
                        <div>
                            <label class="er-label">Tanggal Mulai Semester (untuk Tarik Absensi)</label>
                            <input type="date" name="tanggal_mulai" class="er-input" value="{{ $periode->tanggal_mulai?->format('Y-m-d') }}">
                        </div>
                        <div>
                            <label class="er-label">Tanggal Selesai Semester</label>
                            <input type="date" name="tanggal_selesai" class="er-input" value="{{ $periode->tanggal_selesai?->format('Y-m-d') }}">
                        </div>
                        <div>
                            <label class="er-label">Tempat Tanda Tangan Rapor</label>
                            <input type="text" name="tempat_rapor" class="er-input" value="{{ $periode->tempat_rapor }}" placeholder="Madiun">
                        </div>
                        <div>
                            <label class="er-label">Tanggal Rapor</label>
                            <input type="date" name="tanggal_rapor" class="er-input" value="{{ $periode->tanggal_rapor?->format('Y-m-d') }}">
                        </div>
                        <div>
                            <label class="er-label">Label Kepala Sekolah</label>
                            <input type="text" name="label_kepala_sekolah" class="er-input" value="{{ $periode->label_kepala_sekolah }}" placeholder="Kepala Sekolah / Plt. Kepala Sekolah">
                        </div>
                        <div>
                            <label class="er-label">Label Nomor Induk Pegawai</label>
                            <select name="label_nip" class="er-select">
                                @foreach(['NIP', 'NIY', 'NUPTK'] as $lbl)
                                    <option value="{{ $lbl }}" {{ $periode->label_nip === $lbl ? 'selected' : '' }}>{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="er-label">Ukuran Kertas Default</label>
                            <select name="kertas" class="er-select">
                                <option value="A4" {{ ($settingCetak['kertas'] ?? 'A4') === 'A4' ? 'selected' : '' }}>A4 (210 x 297 mm)</option>
                                <option value="F4" {{ ($settingCetak['kertas'] ?? 'A4') === 'F4' ? 'selected' : '' }}>F4 / Folio (215 x 330 mm)</option>
                            </select>
                        </div>
                        <div>
                            <label class="er-label">Posisi TTD Kepala Sekolah</label>
                            <select name="posisi_ttd_ks" class="er-select">
                                <option value="tengah" {{ ($settingCetak['posisi_ttd_ks'] ?? 'tengah') === 'tengah' ? 'selected' : '' }}>Tengah (Bawah)</option>
                                <option value="kanan" {{ ($settingCetak['posisi_ttd_ks'] ?? '') === 'kanan' ? 'selected' : '' }}>Kanan</option>
                                <option value="kiri" {{ ($settingCetak['posisi_ttd_ks'] ?? '') === 'kiri' ? 'selected' : '' }}>Kiri</option>
                            </select>
                        </div>
                    </div>

                    <div style="display:grid; grid-template-columns: repeat(4, 1fr); gap:10px;">
                        <div>
                            <label class="er-label">Margin Atas (mm)</label>
                            <input type="number" name="margin_top" class="er-input" value="{{ $settingCetak['margin_top'] ?? 15 }}" min="5" max="40">
                        </div>
                        <div>
                            <label class="er-label">Margin Kanan (mm)</label>
                            <input type="number" name="margin_right" class="er-input" value="{{ $settingCetak['margin_right'] ?? 15 }}" min="5" max="40">
                        </div>
                        <div>
                            <label class="er-label">Margin Bawah (mm)</label>
                            <input type="number" name="margin_bottom" class="er-input" value="{{ $settingCetak['margin_bottom'] ?? 15 }}" min="5" max="40">
                        </div>
                        <div>
                            <label class="er-label">Margin Kiri (mm)</label>
                            <input type="number" name="margin_left" class="er-input" value="{{ $settingCetak['margin_left'] ?? 15 }}" min="5" max="40">
                        </div>
                    </div>

                    <div style="display:flex; flex-wrap:wrap; gap:18px; padding-top:4px;">
                        <label style="display:inline-flex; align-items:center; gap:8px; font-size:13px; cursor:pointer;">
                            <input type="checkbox" name="is_input_open" value="1" {{ $periode->is_input_open ? 'checked' : '' }}>
                            <span>Buka Akses Input Nilai Guru &amp; Wali Kelas</span>
                        </label>
                        <label style="display:inline-flex; align-items:center; gap:8px; font-size:13px; cursor:pointer;">
                            <input type="checkbox" name="tampilkan_ttd" value="1" {{ !empty($settingCetak['tampilkan_ttd']) ? 'checked' : '' }}>
                            <span>Tampilkan Gambar TTD/Stempel saat Cetak</span>
                        </label>
                        <label style="display:inline-flex; align-items:center; gap:8px; font-size:13px; cursor:pointer;">
                            <input type="checkbox" name="ttd_validasi" value="1" {{ $periode->ttd_validasi ? 'checked' : '' }}>
                            <span>Aktifkan Footer Validasi Wali Kelas</span>
                        </label>
                    </div>

                    <div>
                        <button type="submit" class="er-btn er-btn-primary">Simpan Pengaturan Periode</button>
                    </div>
                </form>
            </div>
        </div>

        <div style="display:flex; flex-direction:column; gap:18px;">
            <div class="er-card">
                <div class="er-card-header">
                    <h2 class="er-card-title">Buat Periode Semester Baru</h2>
                </div>
                <div class="er-card-body">
                    <form action="{{ route('erapor.referensi.periode.store') }}" method="POST" style="display:flex; flex-direction:column; gap:12px;">
                        @csrf
                        <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
                        <div class="er-form-grid">
                            <div>
                                <label class="er-label">Tahun Ajaran *</label>
                                <input type="text" name="tahun_ajaran" class="er-input" placeholder="2025/2026" required>
                            </div>
                            <div>
                                <label class="er-label">Semester *</label>
                                <select name="semester" class="er-select" required>
                                    <option value="Ganjil">Ganjil (Semester 1)</option>
                                    <option value="Genap">Genap (Semester 2)</option>
                                </select>
                            </div>
                            <div>
                                <label class="er-label">Tempat Rapor</label>
                                <input type="text" name="tempat_rapor" class="er-input" value="{{ $periode->tempat_rapor ?: 'Madiun' }}">
                            </div>
                            <div>
                                <label class="er-label">Tanggal Rapor</label>
                                <input type="date" name="tanggal_rapor" class="er-input">
                            </div>
                        </div>
                        <label style="display:inline-flex; align-items:center; gap:8px; font-size:13px; cursor:pointer;">
                            <input type="checkbox" name="set_active" value="1" checked>
                            <span>Langsung jadikan semester aktif</span>
                        </label>
                        <div>
                            <button type="submit" class="er-btn er-btn-success">+ Tambah Periode</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="er-card">
                <div class="er-card-header">
                    <h2 class="er-card-title">Daftar Periode ({{ $lembaga->nama }})</h2>
                </div>
                <div class="er-table-wrap">
                    <table class="er-table">
                        <thead>
                            <tr>
                                <th>Tahun Ajaran &amp; Semester</th>
                                <th>Tgl Rapor</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($periodes as $per)
                                <tr>
                                    <td><strong>{{ $per->label }}</strong></td>
                                    <td>{{ $per->tanggal_rapor ? $per->tanggal_rapor->format('d/m/Y') : '-' }}</td>
                                    <td>
                                        @if($per->is_active)
                                            <span class="er-badge er-badge-success">Aktif</span>
                                        @else
                                            <span class="er-badge er-badge-neutral">Arsip</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if(!$per->is_active)
                                            <form action="{{ route('erapor.referensi.periode.activate', $per) }}" method="POST" style="margin:0;">
                                                @csrf
                                                <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
                                                <button type="submit" class="er-btn er-btn-sm er-btn-outline">Aktifkan</button>
                                            </form>
                                        @else
                                            <span style="font-size:12px; color:var(--text-muted);">Sedang aktif</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- TAB 2: IDENTITAS SEKOLAH, KEPALA SEKOLAH & LOGO/TTD/KOP               --}}
    {{-- ===================================================================== --}}
    @elseif($activeTab === 'sekolah')
    <div class="er-card">
        <div class="er-card-header">
            <div>
                <h2 class="er-card-title">Identitas Satuan Pendidikan, Kepala Sekolah &amp; Gambar Rapor</h2>
                <p class="er-card-subtitle">Dicetak pada Sampul, Identitas Sekolah, Nilai Rapor, dan Transkrip — {{ $lembaga->nama }}</p>
            </div>
        </div>
        <div class="er-card-body">
            <form action="{{ route('erapor.referensi.sekolah.update') }}" method="POST" enctype="multipart/form-data" style="display:flex; flex-direction:column; gap:18px;">
                @csrf
                <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">

                <div class="er-form-grid">
                    <div>
                        <label class="er-label">NPSN</label>
                        <input type="text" name="npsn" class="er-input" value="{{ $lembaga->npsn }}" placeholder="Contoh: 20534123">
                    </div>
                    <div>
                        <label class="er-label">NSS / NIS</label>
                        <input type="text" name="nss" class="er-input" value="{{ $lembaga->nss }}" placeholder="Opsional">
                    </div>
                    <div>
                        <label class="er-label">Telepon</label>
                        <input type="text" name="telepon" class="er-input" value="{{ $lembaga->telepon }}">
                    </div>
                    <div>
                        <label class="er-label">Email Sekolah</label>
                        <input type="email" name="email" class="er-input" value="{{ $lembaga->email }}">
                    </div>
                    <div>
                        <label class="er-label">Website</label>
                        <input type="text" name="website" class="er-input" value="{{ $lembaga->website }}" placeholder="https://almuttaqin-madiun.my.id">
                    </div>
                    <div>
                        <label class="er-label">Kode Pos</label>
                        <input type="text" name="kode_pos" class="er-input" value="{{ $lembaga->kode_pos }}" placeholder="63134">
                    </div>
                </div>

                <div>
                    <label class="er-label">Alamat Jalan Lengkap</label>
                    <input type="text" name="alamat" class="er-input" value="{{ $lembaga->alamat }}">
                </div>

                <div class="er-form-grid">
                    <div>
                        <label class="er-label">Desa / Kelurahan</label>
                        <input type="text" name="kelurahan" class="er-input" value="{{ $lembaga->kelurahan }}" placeholder="Josenan">
                    </div>
                    <div>
                        <label class="er-label">Kecamatan</label>
                        <input type="text" name="kecamatan" class="er-input" value="{{ $lembaga->kecamatan }}" placeholder="Taman">
                    </div>
                    <div>
                        <label class="er-label">Kabupaten / Kota</label>
                        <input type="text" name="kab_kota" class="er-input" value="{{ $lembaga->kab_kota }}" placeholder="Kota Madiun">
                    </div>
                    <div>
                        <label class="er-label">Provinsi</label>
                        <input type="text" name="provinsi" class="er-input" value="{{ $lembaga->provinsi }}" placeholder="Jawa Timur">
                    </div>
                </div>

                <hr style="border:none; border-top:1px solid var(--border-light); margin:2px 0;">

                <div class="er-form-grid">
                    <div>
                        <label class="er-label">Nama Lengkap Kepala Sekolah (beserta gelar)</label>
                        <input type="text" name="kepala_sekolah_nama" class="er-input" value="{{ $lembaga->kepala_sekolah_nama }}" placeholder="Contoh: Drs. H. Ahmad Fauzi, M.Pd.">
                    </div>
                    <div>
                        <label class="er-label">NIP / NIY Kepala Sekolah</label>
                        <input type="text" name="kepala_sekolah_nip" class="er-input" value="{{ $lembaga->kepala_sekolah_nip }}" placeholder="Kosongkan / isi '-' jika tidak ada">
                    </div>
                    <div>
                        <label class="er-label">Status Jabatan Kepala Sekolah</label>
                        <select name="kepala_sekolah_status" class="er-select">
                            @foreach(['Kepala Sekolah', 'Plt. Kepala Sekolah', 'Kepala Madrasah'] as $st)
                                <option value="{{ $st }}" {{ ($lembaga->kepala_sekolah_status ?: 'Kepala Sekolah') === $st ? 'selected' : '' }}>{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="er-label">Label NIP Default</label>
                        <select name="label_nip" class="er-select">
                            @foreach(['NIP', 'NIY', 'NUPTK'] as $ln)
                                <option value="{{ $ln }}" {{ ($lembaga->label_nip ?: 'NIP') === $ln ? 'selected' : '' }}>{{ $ln }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <hr style="border:none; border-top:1px solid var(--border-light); margin:2px 0;">

                <div class="er-form-grid">
                    <div>
                        <label class="er-label">Logo Sekolah (1:1 PNG/JPG)</label>
                        <div style="margin-bottom:8px;">
                            <img src="{{ $lembaga->logo_url }}" alt="Logo Sekolah" style="height:54px; object-fit:contain; border:1px solid var(--border-light); padding:4px; border-radius:8px; background:#fff;">
                        </div>
                        <input type="file" name="logo" class="er-input" accept="image/*">
                    </div>
                    <div>
                        <label class="er-label">Logo Pemda / Yayasan (Sampul Rapor)</label>
                        @if($lembaga->logo_pemda_url)
                            <div style="margin-bottom:8px; display:flex; align-items:center; gap:10px;">
                                <img src="{{ $lembaga->logo_pemda_url }}" alt="Logo Pemda" style="height:54px; object-fit:contain; border:1px solid var(--border-light); padding:4px; border-radius:8px; background:#fff;">
                                <label style="font-size:12px; color:#dc2626;"><input type="checkbox" name="hapus_logo_pemda" value="1"> Hapus</label>
                            </div>
                        @endif
                        <input type="file" name="logo_pemda" class="er-input" accept="image/*">
                    </div>
                    <div>
                        <label class="er-label">TTD + Stempel Kepala Sekolah (PNG transparan)</label>
                        @if($lembaga->ttd_kepala_sekolah_url)
                            <div style="margin-bottom:8px; display:flex; align-items:center; gap:10px;">
                                <img src="{{ $lembaga->ttd_kepala_sekolah_url }}" alt="TTD KS" style="height:54px; object-fit:contain; border:1px solid var(--border-light); padding:4px; border-radius:8px; background:#fff;">
                                <label style="font-size:12px; color:#dc2626;"><input type="checkbox" name="hapus_ttd_kepala_sekolah" value="1"> Hapus</label>
                            </div>
                        @endif
                        <input type="file" name="ttd_kepala_sekolah" class="er-input" accept="image/*">
                    </div>
                    <div>
                        <label class="er-label">Gambar Kop Sekolah (Untuk Transkrip)</label>
                        @if($lembaga->gambar_kop_url)
                            <div style="margin-bottom:8px; display:flex; align-items:center; gap:10px;">
                                <img src="{{ $lembaga->gambar_kop_url }}" alt="Kop Sekolah" style="height:54px; max-width:180px; object-fit:contain; border:1px solid var(--border-light); padding:4px; border-radius:8px; background:#fff;">
                                <label style="font-size:12px; color:#dc2626;"><input type="checkbox" name="hapus_gambar_kop" value="1"> Hapus</label>
                            </div>
                        @endif
                        <input type="file" name="gambar_kop" class="er-input" accept="image/*">
                    </div>
                </div>

                <div>
                    <button type="submit" class="er-btn er-btn-primary">Simpan Identitas Sekolah &amp; Gambar Rapor</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- TAB 3: DATA GURU (GELAR DEPAN/BELAKANG, NIP & UPLOAD TTD)             --}}
    {{-- ===================================================================== --}}
    @elseif($activeTab === 'guru')
    <div class="er-card">
        <div class="er-card-header">
            <div>
                <h2 class="er-card-title">Data Guru: Gelar &amp; Tanda Tangan Rapor</h2>
                <p class="er-card-subtitle">Atur gelar depan, gelar belakang, NIP/NIY, dan gambar TTD PNG transparan untuk wali kelas</p>
            </div>
        </div>
        <div class="er-table-wrap">
            <table class="er-table">
                <thead>
                    <tr>
                        <th>Nama Guru &amp; Tampilan Rapor</th>
                        <th>Gelar Depan</th>
                        <th>Gelar Belakang</th>
                        <th>NIP / NIY</th>
                        <th>TTD (PNG)</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($teachers as $guru)
                        <tr id="er-guru-row-{{ $guru->id }}">
                            <td>
                                <form id="erGuruForm{{ $guru->id }}"
                                      action="{{ route('erapor.referensi.guru.update', $guru) }}"
                                      method="POST"
                                      enctype="multipart/form-data"
                                      class="js-er-inline-save"
                                      data-save-kind="guru"
                                      data-row-id="er-guru-row-{{ $guru->id }}"
                                      data-scroll-anchor="er-guru-row-{{ $guru->id }}"
                                      style="display:none;">
                                    @csrf
                                    <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
                                </form>
                                <strong>{{ $guru->name }}</strong>
                                <div class="js-er-nama-bergelar" style="font-size:11.5px; color:var(--text-muted);">Tampil di rapor: {{ $guru->nama_bergelar }}</div>
                            </td>
                            <td style="min-width:110px;">
                                <input type="text" name="gelar_depan" form="erGuruForm{{ $guru->id }}" class="er-input" value="{{ $guru->gelar_depan }}" placeholder="Drs. / H.">
                            </td>
                            <td style="min-width:130px;">
                                <input type="text" name="gelar_belakang" form="erGuruForm{{ $guru->id }}" class="er-input" value="{{ $guru->gelar_belakang }}" placeholder="S.Pd. / M.Pd.">
                            </td>
                            <td style="min-width:140px;">
                                <input type="text" name="nip" form="erGuruForm{{ $guru->id }}" class="er-input" value="{{ $guru->nip }}" placeholder="NIP / NIY">
                            </td>
                            <td style="min-width:190px;">
                                <div class="js-er-ttd-preview-wrap" data-form-id="erGuruForm{{ $guru->id }}">
                                    @if($guru->ttd_url)
                                        <div style="display:flex; align-items:center; gap:8px; margin-bottom:6px;">
                                            <img src="{{ $guru->ttd_url }}" alt="TTD" style="height:32px; background:#fff; border:1px solid var(--border-light); border-radius:6px; padding:2px;">
                                            <label style="font-size:11px; color:#dc2626;"><input type="checkbox" name="hapus_ttd" form="erGuruForm{{ $guru->id }}" value="1"> Hapus</label>
                                        </div>
                                    @endif
                                </div>
                                <input type="file" name="ttd_file" form="erGuruForm{{ $guru->id }}" class="er-input js-er-ttd-file" accept="image/*" style="padding:4px 6px; font-size:11.5px;">
                            </td>
                            <td>
                                <button type="submit" form="erGuruForm{{ $guru->id }}" class="er-btn er-btn-sm er-btn-primary js-er-save-btn">Simpan</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" style="text-align:center; padding:24px; color:var(--text-muted);">Belum ada guru terdaftar di lembaga ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- TAB 4: ROMBEL, WALI KELAS & SNAPSHOT ANGGOTA ROMBEL                   --}}
    {{-- ===================================================================== --}}
    @elseif($activeTab === 'rombel')
    <div class="er-card">
        <div class="er-card-header">
            <div>
                <h2 class="er-card-title">Rombongan Belajar, Wali Kelas &amp; Snapshot Anggota</h2>
                <p class="er-card-subtitle">Snapshot menyimpan daftar anggota kelas semester {{ $periode->label }} agar histori rapor tidak berubah saat siswa naik kelas tahun depan</p>
            </div>
            <form action="{{ route('erapor.referensi.rombel.sync-snapshot') }}" method="POST" style="margin:0;">
                @csrf
                <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
                <button type="submit" class="er-btn er-btn-success">Sinkron Snapshot Semua Kelas</button>
            </form>
        </div>
        <div class="er-table-wrap">
            <table class="er-table">
                <thead>
                    <tr>
                        <th>Kelas</th>
                        <th>Wali Kelas</th>
                        <th>Fase</th>
                        <th>Kurikulum</th>
                        <th>Jenis Rombel</th>
                        <th>Snapshot Siswa</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($classrooms as $cls)
                        <tr id="er-rombel-row-{{ $cls->id }}">
                            <td>
                                <form id="erRombelForm{{ $cls->id }}"
                                      action="{{ route('erapor.referensi.rombel.update', $cls) }}"
                                      method="POST"
                                      class="js-er-inline-save"
                                      data-save-kind="rombel"
                                      data-row-id="er-rombel-row-{{ $cls->id }}"
                                      data-scroll-anchor="er-rombel-row-{{ $cls->id }}"
                                      style="display:none;">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
                                </form>
                                <strong>{{ $cls->nama_kelas }}</strong>
                                <div style="font-size:11.5px; color:var(--text-muted);">Tingkat {{ $cls->tingkat }}</div>
                            </td>
                            <td style="min-width:210px;">
                                <select name="wali_kelas_id" form="erRombelForm{{ $cls->id }}" class="er-select">
                                    <option value="">-- Pilih Wali Kelas --</option>
                                    @foreach($teachers as $t)
                                        <option value="{{ $t->id }}" {{ (int) $cls->wali_kelas_id === (int) $t->id ? 'selected' : '' }}>
                                            {{ $t->nama_bergelar }}
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                            <td style="width:90px;">
                                <select name="fase" form="erRombelForm{{ $cls->id }}" class="er-select">
                                    @foreach(['A', 'B', 'C', 'D', 'E', 'F'] as $f)
                                        <option value="{{ $f }}" {{ $cls->resolved_fase === $f ? 'selected' : '' }}>Fase {{ $f }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td style="min-width:165px;">
                                <select name="kurikulum" form="erRombelForm{{ $cls->id }}" class="er-select">
                                    @foreach(['Kurikulum Merdeka', 'Kurikulum 2013'] as $kur)
                                        <option value="{{ $kur }}" {{ ($cls->kurikulum ?: 'Kurikulum Merdeka') === $kur ? 'selected' : '' }}>{{ $kur }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td style="min-width:130px;">
                                <select name="jenis_rombel" form="erRombelForm{{ $cls->id }}" class="er-select">
                                    @foreach(['Reguler', 'Mapel Pilihan'] as $jr)
                                        <option value="{{ $jr }}" {{ ($cls->jenis_rombel ?: 'Reguler') === $jr ? 'selected' : '' }}>{{ $jr }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <span class="er-badge {{ ($snapshotCounts[$cls->id] ?? 0) > 0 ? 'er-badge-success' : 'er-badge-warning' }}">
                                    {{ $snapshotCounts[$cls->id] ?? 0 }} siswa
                                </span>
                            </td>
                            <td>
                                <button type="submit" form="erRombelForm{{ $cls->id }}" class="er-btn er-btn-sm er-btn-primary js-er-save-btn">Simpan</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" style="text-align:center; padding:24px; color:var(--text-muted);">Belum ada ruang kelas aktif.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- TAB 5: MAPPING MATA PELAJARAN & TAMPILAN RAPOR                        --}}
    {{-- ===================================================================== --}}
    @elseif($activeTab === 'mapel')
    <div class="er-card">
        <div class="er-card-header">
            <div>
                <h2 class="er-card-title">Mapping Mata Pelajaran &amp; Tampilan Rapor</h2>
                <p class="er-card-subtitle">Atur nama singkat (header Leger &amp; Grafik maks 20 karakter), nama lokal di rapor, kelompok, dan urutan</p>
            </div>
            <form method="GET" action="{{ route('erapor.referensi.index') }}" style="display:flex; gap:8px; flex-wrap:wrap; margin:0;">
                <input type="hidden" name="tab" value="mapel">
                <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
                <select name="tingkat" class="er-select" style="width:auto;" onchange="this.form.submit()">
                    @foreach($tingkatOptions as $t)
                        <option value="{{ $t }}" {{ $selectedTingkat === $t ? 'selected' : '' }}>Tingkat {{ $t }}</option>
                    @endforeach
                </select>
                <select name="kurikulum" class="er-select" style="width:auto;" onchange="this.form.submit()">
                    @foreach(['Kurikulum Merdeka', 'Kurikulum 2013'] as $kur)
                        <option value="{{ $kur }}" {{ $selectedKurikulum === $kur ? 'selected' : '' }}>{{ $kur }}</option>
                    @endforeach
                </select>
            </form>
        </div>
        <div class="er-card-body" style="padding:0;">
            <form action="{{ route('erapor.referensi.mapel.save') }}" method="POST" data-live-mode="in-place">
                @csrf
                <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
                <input type="hidden" name="tingkat" value="{{ $selectedTingkat }}">
                <input type="hidden" name="kurikulum" value="{{ $selectedKurikulum }}">
                <div class="er-table-wrap">
                    <table class="er-table">
                        <thead>
                            <tr>
                                <th>Mata Pelajaran</th>
                                <th>Nama Singkat (Maks 20)</th>
                                <th>Nama Lokal di Rapor</th>
                                <th>Kelompok Rapor</th>
                                <th class="er-col-num">Urut</th>
                                <th>Mulok</th>
                                <th>Transkrip</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($mapels as $idx => $mp)
                                @php $m = $mappings->get($mp->id); @endphp
                                <tr>
                                    <td>
                                        <strong>{{ $mp->mata_pelajaran }}</strong>
                                        <div style="font-size:11px; color:var(--text-muted);">Kode: {{ $mp->kode }}</div>
                                    </td>
                                    <td style="min-width:130px;">
                                        <input type="text" name="items[{{ $mp->id }}][nama_singkat]" class="er-input" maxlength="20" value="{{ $mp->nama_singkat ?: $mp->short_label }}">
                                    </td>
                                    <td style="min-width:210px;">
                                        <input type="text" name="items[{{ $mp->id }}][nama_lokal]" class="er-input" value="{{ $m?->nama_lokal_rapor ?: $mp->mata_pelajaran }}">
                                    </td>
                                    <td style="min-width:190px;">
                                        <select name="items[{{ $mp->id }}][kelompok]" class="er-select">
                                            @foreach(\App\Models\EraporMapelMapping::KELOMPOK_OPTIONS as $kel)
                                                <option value="{{ $kel }}" {{ ($m?->kelompok ?: ($mp->is_mapel_lokal ? 'Muatan Lokal' : 'Mata Pelajaran Wajib')) === $kel ? 'selected' : '' }}>
                                                    {{ $kel }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="er-col-num">
                                        <input type="number" inputmode="numeric" name="items[{{ $mp->id }}][urutan]" class="er-input er-num-input" min="1" max="200" value="{{ $m?->urutan ?? ($idx + 1) }}">
                                    </td>
                                    <td style="text-align:center;">
                                        <input type="checkbox" name="items[{{ $mp->id }}][is_mapel_lokal]" value="1" {{ $mp->is_mapel_lokal ? 'checked' : '' }}>
                                    </td>
                                    <td style="text-align:center;">
                                        <input type="checkbox" name="items[{{ $mp->id }}][is_transkrip]" value="1" {{ ($mp->is_transkrip ?? true) ? 'checked' : '' }}>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" style="text-align:center; padding:24px; color:var(--text-muted);">Belum ada mata pelajaran di Plotting Mata Pelajaran.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($mapels->isNotEmpty())
                <div style="padding:14px 20px; border-top:1px solid var(--border-light); display:flex; justify-content:flex-end;">
                    <button type="submit" class="er-btn er-btn-primary">Simpan Mapping Tingkat {{ $selectedTingkat }}</button>
                </div>
                @endif
            </form>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- TAB 6: DATA PEMBELAJARAN (KELAS + MAPEL + GURU PENGAMPU)              --}}
    {{-- ===================================================================== --}}
    @elseif($activeTab === 'pembelajaran')
    <div style="display:flex; flex-direction:column; gap:18px;">
        <div class="er-card">
            <div class="er-card-header">
                <div>
                    <h2 class="er-card-title">Data Pembelajaran Semester {{ $periode->label }}</h2>
                    <p class="er-card-subtitle">Pemetaan Guru Pengampu per Mapel di setiap kelas (dapat ditarik otomatis dari Jadwal Pelajaran)</p>
                </div>
                <form action="{{ route('erapor.referensi.pembelajaran.sync') }}" method="POST" style="margin:0;">
                    @csrf
                    <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
                    <input type="hidden" name="classroom_id" value="{{ $selectedKelasId }}">
                    <button type="submit" class="er-btn er-btn-success">Auto-Sinkron dari Jadwal Pelajaran</button>
                </form>
            </div>
            <div class="er-card-body">
                <form action="{{ route('erapor.referensi.pembelajaran.store') }}" method="POST" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap:12px; align-items:end;">
                    @csrf
                    <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
                    <div>
                        <label class="er-label">Kelas *</label>
                        <select name="classroom_id" class="er-select" required>
                            @foreach($classrooms as $cls)
                                <option value="{{ $cls->id }}" {{ (int) $selectedKelasId === (int) $cls->id ? 'selected' : '' }}>
                                    {{ $cls->nama_kelas }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="er-label">Mata Pelajaran *</label>
                        <select name="mata_pelajaran_id" class="er-select" required>
                            @foreach($mapels as $mp)
                                <option value="{{ $mp->id }}">{{ $mp->mata_pelajaran }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="er-label">Guru Pengampu</label>
                        <select name="guru_id" class="er-select">
                            <option value="">-- Pilih Guru --</option>
                            @foreach($teachers as $t)
                                <option value="{{ $t->id }}">{{ $t->nama_bergelar }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div style="display:flex; align-items:center; gap:10px;">
                        <label style="font-size:12.5px; white-space:nowrap;">
                            <input type="checkbox" name="tampil_di_rapor" value="1" checked> Tampil di Rapor
                        </label>
                        <button type="submit" class="er-btn er-btn-primary" style="white-space:nowrap;">+ Tambah</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="er-card">
            <div class="er-card-header">
                <h2 class="er-card-title">Daftar Pembelajaran Aktif</h2>
                <form method="GET" action="{{ route('erapor.referensi.index') }}" style="margin:0;">
                    <input type="hidden" name="tab" value="pembelajaran">
                    <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
                    <select name="classroom_id" class="er-select" style="width:auto;" onchange="this.form.submit()">
                        @foreach($classrooms as $cls)
                            <option value="{{ $cls->id }}" {{ (int) $selectedKelasId === (int) $cls->id ? 'selected' : '' }}>
                                Kelas {{ $cls->nama_kelas }}
                            </option>
                        @endforeach
                    </select>
                </form>
            </div>
            <div class="er-table-wrap">
                <table class="er-table">
                    <thead>
                        <tr>
                            <th>Kelas</th>
                            <th>Mata Pelajaran</th>
                            <th>Guru Pengampu</th>
                            <th>Tampil di Rapor</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pembelajarans as $pb)
                            <tr id="er-pb-row-{{ $pb->id }}">
                                <td><strong>{{ $pb->classroom?->nama_kelas }}</strong></td>
                                <td>{{ $pb->mataPelajaran?->mata_pelajaran }}</td>
                                <td style="min-width:220px;">
                                    <form action="{{ route('erapor.referensi.pembelajaran.update', $pb) }}"
                                          method="POST"
                                          class="js-er-inline-save"
                                          data-save-kind="pembelajaran"
                                          data-row-id="er-pb-row-{{ $pb->id }}"
                                          data-scroll-anchor="er-pb-row-{{ $pb->id }}"
                                          style="display:flex; gap:8px; align-items:center; margin:0;">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
                                        <select name="guru_id" class="er-select">
                                            <option value="">-- Belum Diplot --</option>
                                            @foreach($teachers as $t)
                                                <option value="{{ $t->id }}" {{ (int) $pb->guru_id === (int) $t->id ? 'selected' : '' }}>
                                                    {{ $t->nama_bergelar }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <label style="font-size:12px; white-space:nowrap;">
                                            <input type="checkbox" name="tampil_di_rapor" value="1" {{ $pb->tampil_di_rapor ? 'checked' : '' }}> Rapor
                                        </label>
                                        <button type="submit" class="er-btn er-btn-sm er-btn-primary js-er-save-btn">Simpan</button>
                                    </form>
                                </td>
                                <td>
                                    <span class="er-badge js-er-pb-tampil-badge {{ $pb->tampil_di_rapor ? 'er-badge-success' : 'er-badge-neutral' }}">
                                        {{ $pb->tampil_di_rapor ? 'Ya' : 'Disembunyikan' }}
                                    </span>
                                </td>
                                <td>
                                    <form action="{{ route('erapor.referensi.pembelajaran.destroy', $pb) }}" method="POST" onsubmit="return confirm('Hapus pembelajaran ini beserta nilai yang terkait?')" style="margin:0;">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
                                        <button type="submit" class="er-btn er-btn-sm er-btn-danger">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="text-align:center; padding:24px; color:var(--text-muted);">
                                    Belum ada pembelajaran di kelas ini. Klik <strong>Auto-Sinkron dari Jadwal Pelajaran</strong> atau tambah manual di atas.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- TAB 7: BIODATA PELENGKAP SISWA & UPLOAD PAS FOTO MASSAL               --}}
    {{-- ===================================================================== --}}
    @elseif($activeTab === 'siswa')
    <div style="display:flex; flex-direction:column; gap:18px;">
        <div class="er-card">
            <div class="er-card-header">
                <div>
                    <h2 class="er-card-title">Upload Massal Pas Foto Siswa (Berdasarkan NISN / NIS)</h2>
                    <p class="er-card-subtitle">Beri nama file foto sesuai NISN atau NIS siswa (misal <code>0091234567.jpg</code>) lalu unggah sekaligus</p>
                </div>
            </div>
            <div class="er-card-body">
                <form action="{{ route('erapor.referensi.siswa.foto-massal') }}" method="POST" enctype="multipart/form-data" style="display:flex; flex-wrap:wrap; gap:12px; align-items:center;">
                    @csrf
                    <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
                    <input type="file" name="fotos[]" class="er-input" style="max-width:380px;" accept="image/*" multiple required>
                    <button type="submit" class="er-btn er-btn-primary">Upload &amp; Pasangkan Massal</button>
                </form>
            </div>
        </div>

        <div class="er-card">
            <div class="er-card-header">
                <h2 class="er-card-title">Biodata Pelengkap Rapor Siswa</h2>
                <form method="GET" action="{{ route('erapor.referensi.index') }}" style="display:flex; gap:8px; flex-wrap:wrap; margin:0;">
                    <input type="hidden" name="tab" value="siswa">
                    <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
                    <select name="kelas_siswa" class="er-select" style="width:auto;" onchange="this.form.submit()">
                        <option value="">Semua Kelas</option>
                        @foreach($classrooms as $cls)
                            <option value="{{ $cls->nama_kelas }}" {{ $siswaKelasFilter === $cls->nama_kelas ? 'selected' : '' }}>{{ $cls->nama_kelas }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="search_siswa" class="er-input" style="width:200px;" value="{{ $siswaSearch }}" placeholder="Cari nama / NISN...">
                    <button type="submit" class="er-btn er-btn-sm er-btn-outline">Cari</button>
                </form>
            </div>
            <div class="er-table-wrap">
                <table class="er-table">
                    <thead>
                        <tr>
                            <th>Foto</th>
                            <th>Siswa &amp; NIS/NISN</th>
                            <th>Kelas</th>
                            <th>Agama &amp; Status Keluarga</th>
                            <th>Diterima Di Kelas / Tgl</th>
                            <th>Wali Siswa</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($siswas as $sw)
                            <tr id="er-siswa-row-{{ $sw->id }}">
                                <td>
                                    @if($sw->foto_siswa_url)
                                        <img src="{{ $sw->foto_siswa_url }}" alt="Foto" style="width:38px; height:48px; object-fit:cover; border-radius:6px; border:1px solid var(--border-light);">
                                    @else
                                        <div style="width:38px; height:48px; border-radius:6px; background:var(--bg-page); border:1px dashed var(--border-light); display:flex; align-items:center; justify-content:center; font-size:10px; color:var(--text-muted);">3x4</div>
                                    @endif
                                </td>
                                <td>
                                    <strong>{{ $sw->nama_lengkap }}</strong>
                                    <div style="font-size:11.5px; color:var(--text-muted);">NIS: {{ $sw->no_induk_tampil ?: '-' }} • NISN: {{ $sw->nisn ?: '-' }}</div>
                                </td>
                                <td>{{ $sw->kelas ?: '-' }}</td>
                                <td>
                                    {{ $sw->agama_tampil }}
                                    <div style="font-size:11.5px; color:var(--text-muted);">{{ $sw->status_dalam_keluarga ?: 'Anak Kandung' }}</div>
                                </td>
                                <td>
                                    {{ $sw->diterima_di_kelas ?: '-' }}
                                    <div style="font-size:11.5px; color:var(--text-muted);">{{ $sw->tanggal_diterima ? $sw->tanggal_diterima->format('d/m/Y') : '-' }}</div>
                                </td>
                                <td>{{ $sw->wali_nama ?: '-' }}</td>
                                <td>
                                    @php
                                        $siswaModalPayload = [
                                            'id'                    => $sw->id,
                                            'action'                => route('erapor.referensi.siswa.update', $sw),
                                            'nama'                  => $sw->nama_lengkap,
                                            'nis'                   => $sw->nis ?: '',
                                            'no_pendaftaran'        => $sw->no_pendaftaran ?: '-',
                                            'agama'                 => $sw->agama_tampil,
                                            'status_dalam_keluarga' => $sw->status_dalam_keluarga ?: 'Anak Kandung',
                                            'telepon_siswa'         => $sw->telepon_siswa ?: '',
                                            'diterima_di_kelas'     => $sw->diterima_di_kelas ?: '',
                                            'tanggal_diterima'      => $sw->tanggal_diterima?->format('Y-m-d') ?: '',
                                            'wali_nama'             => $sw->wali_nama ?: '',
                                            'wali_pekerjaan'        => $sw->wali_pekerjaan ?: '',
                                            'wali_alamat'           => $sw->wali_alamat ?: '',
                                            'wali_hp'               => $sw->wali_hp ?: '',
                                            'nomor_ijazah_nasional' => $sw->nomor_ijazah_nasional ?: '',
                                            'nomor_transkrip'       => $sw->nomor_transkrip ?: '',
                                        ];
                                    @endphp
                                    <button type="button" class="er-btn er-btn-sm er-btn-outline"
                                            onclick="openSiswaModal({{ \Illuminate\Support\Js::from($siswaModalPayload) }})">
                                        Edit Pelengkap
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" style="text-align:center; padding:24px; color:var(--text-muted);">Tidak ada data siswa ditemukan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if(method_exists($siswas, 'links') && $siswas->total() > 0)
                <div style="padding:14px 18px; border-top:1px solid var(--border-light);">{{ $siswas->links() }}</div>
            @endif
        </div>
    </div>

    {{-- Modal Edit Biodata Pelengkap Siswa --}}
    <div class="er-modal-backdrop" id="siswaPelengkapModal" onclick="if(event.target===this)this.classList.remove('open')">
        <div class="er-modal">
            <div class="er-card-header">
                <h3 class="er-card-title" id="modalSiswaTitle">Biodata Pelengkap Rapor</h3>
                <button type="button" onclick="document.getElementById('siswaPelengkapModal').classList.remove('open')" style="background:none;border:none;font-size:20px;cursor:pointer;color:var(--text-muted);">&times;</button>
            </div>
            <form id="modalSiswaForm" method="POST" enctype="multipart/form-data" class="er-card-body" style="display:flex; flex-direction:column; gap:12px;">
                @csrf
                <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
                <div class="er-form-grid">
                    <div>
                        <label class="er-label">NIS (Custom)</label>
                        <input type="text" name="nis" id="ms_nis" maxlength="50" class="er-input" placeholder="Isi NIS custom">
                        <div id="ms_no_pendaftaran_info" style="font-size:11px; color:var(--text-muted); margin-top:2px;"></div>
                    </div>
                    <div>
                        <label class="er-label">Agama</label>
                        <input type="text" name="agama" id="ms_agama" class="er-input">
                    </div>
                    <div>
                        <label class="er-label">Status dalam Keluarga</label>
                        <input type="text" name="status_dalam_keluarga" id="ms_status_kel" class="er-input">
                    </div>
                    <div>
                        <label class="er-label">No. Telp Siswa / Rumah</label>
                        <input type="text" name="telepon_siswa" id="ms_telp" class="er-input">
                    </div>
                    <div>
                        <label class="er-label">Diterima di Kelas</label>
                        <input type="text" name="diterima_di_kelas" id="ms_diterima_kelas" class="er-input" placeholder="VII A">
                    </div>
                    <div>
                        <label class="er-label">Tanggal Diterima</label>
                        <input type="date" name="tanggal_diterima" id="ms_tgl_diterima" class="er-input">
                    </div>
                    <div>
                        <label class="er-label">Pas Foto 3x4 (JPG/PNG)</label>
                        <input type="file" name="foto_siswa" class="er-input" accept="image/*">
                    </div>
                    <div>
                        <label class="er-label">Nama Wali (opsional)</label>
                        <input type="text" name="wali_nama" id="ms_wali_nama" class="er-input">
                    </div>
                    <div>
                        <label class="er-label">Pekerjaan Wali</label>
                        <input type="text" name="wali_pekerjaan" id="ms_wali_pek" class="er-input">
                    </div>
                    <div>
                        <label class="er-label">No. HP Wali</label>
                        <input type="text" name="wali_hp" id="ms_wali_hp" class="er-input">
                    </div>
                    <div>
                        <label class="er-label">Nomor Ijazah Nasional</label>
                        <input type="text" name="nomor_ijazah_nasional" id="ms_ijazah" class="er-input">
                    </div>
                    <div>
                        <label class="er-label">Nomor Transkrip</label>
                        <input type="text" name="nomor_transkrip" id="ms_transkrip" class="er-input">
                    </div>
                </div>
                <div>
                    <label class="er-label">Alamat Wali</label>
                    <textarea name="wali_alamat" id="ms_wali_alamat" rows="2" class="er-textarea"></textarea>
                </div>
                <div style="display:flex; justify-content:flex-end; gap:8px; padding-top:6px;">
                    <button type="button" class="er-btn er-btn-outline" onclick="document.getElementById('siswaPelengkapModal').classList.remove('open')">Batal</button>
                    <button type="submit" class="er-btn er-btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
    <script>
        function openSiswaModal(data) {
            document.getElementById('modalSiswaTitle').textContent = 'Biodata Pelengkap: ' + data.nama;
            var modalForm = document.getElementById('modalSiswaForm');
            modalForm.action = data.action;
            if (data.id) {
                modalForm.setAttribute('data-scroll-anchor', 'er-siswa-row-' + data.id);
            }
            var elNis = document.getElementById('ms_nis');
            if (elNis) elNis.value = data.nis || '';
            var elNoDaftar = document.getElementById('ms_no_pendaftaran_info');
            if (elNoDaftar) elNoDaftar.textContent = 'No. Pendaftaran: ' + (data.no_pendaftaran || '-');
            document.getElementById('ms_agama').value = data.agama;
            document.getElementById('ms_status_kel').value = data.status_dalam_keluarga;
            document.getElementById('ms_telp').value = data.telepon_siswa;
            document.getElementById('ms_diterima_kelas').value = data.diterima_di_kelas;
            document.getElementById('ms_tgl_diterima').value = data.tanggal_diterima;
            document.getElementById('ms_wali_nama').value = data.wali_nama;
            document.getElementById('ms_wali_pek').value = data.wali_pekerjaan;
            document.getElementById('ms_wali_hp').value = data.wali_hp;
            document.getElementById('ms_wali_alamat').value = data.wali_alamat;
            document.getElementById('ms_ijazah').value = data.nomor_ijazah_nasional;
            document.getElementById('ms_transkrip').value = data.nomor_transkrip;
            document.getElementById('siswaPelengkapModal').classList.add('open');
        }
    </script>
    @endif

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            function showEraporToast(icon, title, text) {
                if (typeof Swal === 'undefined') return;
                var isDark = document.documentElement.classList.contains('dark-mode') || document.body.classList.contains('dark-mode');
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: icon,
                    title: title,
                    text: text,
                    timer: icon === 'error' ? 5000 : 3500,
                    timerProgressBar: true,
                    showConfirmButton: false,
                    showCloseButton: true,
                    background: isDark ? '#141C28' : '#FFFFFF',
                    color: isDark ? '#F8FAFC' : '#111827',
                    customClass: {
                        container: 'swal2-app-toast-container',
                        popup: 'swal2-app-toast',
                        title: 'swal2-app-toast-title',
                        htmlContainer: 'swal2-app-toast-html',
                        timerProgressBar: 'swal2-app-toast-timer',
                        closeButton: 'swal2-app-toast-close'
                    }
                });
            }

            document.querySelectorAll('form.js-er-inline-save').forEach(function (form) {
                form.addEventListener('submit', function (e) {
                    e.preventDefault();

                    var rowId = form.getAttribute('data-row-id');
                    var rowEl = rowId ? document.getElementById(rowId) : form.closest('tr');
                    var saveBtn = (rowEl && rowEl.querySelector('.js-er-save-btn')) || form.querySelector('button[type="submit"]');
                    var originalLabel = saveBtn ? saveBtn.textContent : 'Simpan';

                    if (saveBtn) {
                        saveBtn.disabled = true;
                        saveBtn.textContent = 'Menyimpan...';
                    }

                    var fd = new FormData(form);
                    fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: fd
                    })
                    .then(function (res) {
                        return res.json().then(function (body) {
                            return { ok: res.ok, body: body };
                        }).catch(function () {
                            return { ok: false, body: { message: 'Gagal memproses respons server.' } };
                        });
                    })
                    .then(function (result) {
                        if (!result.ok || !result.body || result.body.ok === false) {
                            var errMsg = (result.body && result.body.message) || 'Gagal menyimpan perubahan.';
                            if (result.body && result.body.errors) {
                                var firstKey = Object.keys(result.body.errors)[0];
                                if (firstKey && result.body.errors[firstKey] && result.body.errors[firstKey][0]) {
                                    errMsg = result.body.errors[firstKey][0];
                                }
                            }
                            showEraporToast('error', 'Terjadi Kesalahan!', errMsg);
                            return;
                        }

                        var kind = form.getAttribute('data-save-kind');
                        if (kind === 'guru' && rowEl) {
                            var namaEl = rowEl.querySelector('.js-er-nama-bergelar');
                            if (namaEl && result.body.nama_bergelar) {
                                namaEl.textContent = 'Tampil di rapor: ' + result.body.nama_bergelar;
                            }
                            var previewWrap = rowEl.querySelector('.js-er-ttd-preview-wrap');
                            if (previewWrap) {
                                if (result.body.ttd_url) {
                                    var formIdAttr = previewWrap.getAttribute('data-form-id') || form.id;
                                    var sep = result.body.ttd_url.indexOf('?') === -1 ? '?' : '&';
                                    previewWrap.innerHTML =
                                        '<div style="display:flex; align-items:center; gap:8px; margin-bottom:6px;">' +
                                            '<img src="' + result.body.ttd_url + sep + 't=' + Date.now() + '" alt="TTD" style="height:32px; background:#fff; border:1px solid var(--border-light); border-radius:6px; padding:2px;">' +
                                            '<label style="font-size:11px; color:#dc2626;"><input type="checkbox" name="hapus_ttd" form="' + formIdAttr + '" value="1"> Hapus</label>' +
                                        '</div>';
                                } else {
                                    previewWrap.innerHTML = '';
                                }
                            }
                            var fileInp = rowEl.querySelector('.js-er-ttd-file');
                            if (fileInp) fileInp.value = '';
                        } else if (kind === 'pembelajaran' && rowEl) {
                            var badgeEl = rowEl.querySelector('.js-er-pb-tampil-badge');
                            if (badgeEl) {
                                var tampil = !!result.body.tampil_di_rapor;
                                badgeEl.className = 'er-badge js-er-pb-tampil-badge ' + (tampil ? 'er-badge-success' : 'er-badge-neutral');
                                badgeEl.textContent = tampil ? 'Ya' : 'Disembunyikan';
                            }
                        }

                        showEraporToast('success', 'Berhasil!', result.body.message || 'Data berhasil diperbarui.');
                    })
                    .catch(function () {
                        showEraporToast('error', 'Terjadi Kesalahan!', 'Koneksi terputus saat menyimpan data.');
                    })
                    .finally(function () {
                        if (saveBtn) {
                            saveBtn.disabled = false;
                            saveBtn.textContent = originalLabel;
                        }
                    });
                });
            });
        });
    </script>
</div>
@endsection
