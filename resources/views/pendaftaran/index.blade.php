@extends('layouts.app')

@section('title', 'Pendaftaran Santri')

@section('header-actions')
<div style="display:flex; gap:10px; align-items:center;">
    <a href="{{ route('penerimaan.index') }}" class="btn btn-secondary">
        Link Penerimaan
    </a>
    @if(!auth()->check() || auth()->user()->canDo('pendaftaran', 'create'))
    <a href="{{ route('pendaftaran.create') }}" class="btn btn-primary">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:18px;height:18px;">
            <line x1="12" y1="5" x2="12" y2="19"></line>
            <line x1="5" y1="12" x2="19" y2="12"></line>
        </svg>
        Formulir Pendaftaran Baru
    </a>
    @endif
</div>
@endsection

@section('content')
<div style="display:flex; flex-direction:column; gap:20px; width:100%; max-width:100%; min-width:0;">

    {{-- Feedback Alerts --}}
    @if (session('success'))
    <div class="alert-banner alert-success">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:20px;height:20px;flex-shrink:0;">
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
            <polyline points="22 4 12 14.01 9 11.01"></polyline>
        </svg>
        <div>{{ session('success') }}</div>
    </div>
    @endif

    {{-- Mini Stats Grid --}}
    <div class="stats-grid" style="margin-bottom:0;">
        <div class="stat-card">
            <div class="stat-card-header">
                <span class="stat-card-title">Total Pendaftar</span>
                <div class="stat-icon-wrapper stat-icon-total">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                    </svg>
                </div>
            </div>
            <div class="stat-card-body">
                <div class="stat-number">{{ number_format($stats['total'], 0, ',', '.') }}</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-card-header">
                <span class="stat-card-title">Menunggu Verifikasi</span>
                <div class="stat-icon-wrapper stat-icon-pulang">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                </div>
            </div>
            <div class="stat-card-body">
                <div class="stat-number">{{ number_format($stats['pending'], 0, ',', '.') }}</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-card-header">
                <span class="stat-card-title">Diterima</span>
                <div class="stat-icon-wrapper stat-icon-aktif">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                </div>
            </div>
            <div class="stat-card-body">
                <div class="stat-number">{{ number_format($stats['diterima'], 0, ',', '.') }}</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-card-header">
                <span class="stat-card-title">Ditolak</span>
                <div class="stat-icon-wrapper stat-icon-sakit">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </div>
            </div>
            <div class="stat-card-body">
                <div class="stat-number">{{ number_format($stats['ditolak'], 0, ',', '.') }}</div>
            </div>
        </div>
    </div>

    {{-- Filter & Search Bar Card --}}
    <div class="form-section-card filter-card">
        <form action="{{ route('pendaftaran.index') }}" method="GET" class="filter-form">
            <div class="filter-group-left">
                {{-- Filter Event Penerimaan --}}
                @if(isset($penerimaanList) && $penerimaanList->isNotEmpty())
                <div class="filter-select-wrap">
                    <div class="filter-select-icon-left">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px;">
                            <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path>
                            <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path>
                        </svg>
                    </div>
                    <select name="penerimaan_id" id="filter_penerimaan_id" class="form-select filter-select" onchange="this.form.submit()">
                        <option value="">Semua Event</option>
                        @foreach($penerimaanList as $ev)
                            <option value="{{ $ev->id }}" {{ (string) request('penerimaan_id') === (string) $ev->id ? 'selected' : '' }}>{{ $ev->judul }}</option>
                        @endforeach
                    </select>
                    <div class="filter-select-icon-right">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px;">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </div>
                </div>
                @endif

                {{-- Filter Status Pendaftaran --}}
                <div class="filter-select-wrap">
                    <div class="filter-select-icon-left">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px;">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                    </div>
                    <select name="status" id="filter_status_pendaftaran" class="form-select filter-select" onchange="this.form.submit()">
                        <option value="">Semua Status</option>
                        <option value="Pending" {{ request('status') === 'Pending' ? 'selected' : '' }}>Pending ({{ $stats['pending'] }})</option>
                        <option value="Lulus Seleksi" {{ request('status') === 'Lulus Seleksi' ? 'selected' : '' }}>Lulus Seleksi ({{ $stats['lulus_seleksi'] ?? 0 }})</option>
                        <option value="Diterima" {{ request('status') === 'Diterima' ? 'selected' : '' }}>Diterima ({{ $stats['diterima'] }})</option>
                        <option value="Ditolak" {{ request('status') === 'Ditolak' ? 'selected' : '' }}>Ditolak ({{ $stats['ditolak'] }})</option>
                    </select>
                    <div class="filter-select-icon-right">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px;">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </div>
                </div>

                {{-- Filter Jenjang (Khusus ruang kerja global yayasan/pondok) --}}
                @if(empty($scopedFormal))
                <div class="filter-select-wrap">
                    <div class="filter-select-icon-left">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px;">
                            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                        </svg>
                    </div>
                    <select name="jenjang" id="filter_jenjang_pendaftaran" class="form-select filter-select" onchange="this.form.submit()">
                        <option value="">Semua Jenjang</option>
                        @foreach(($jenjangList ?? \App\Models\Lembaga::allJenjangOptions(true)) as $jOpt)
                        <option value="{{ $jOpt }}" {{ request('jenjang') === $jOpt ? 'selected' : '' }}>{{ $jOpt }}</option>
                        @endforeach
                    </select>
                    <div class="filter-select-icon-right">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px;">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </div>
                </div>
                @endif

                @if(request('penerimaan_id') || request('status') || request('jenjang') || request('search'))
                    <a href="{{ route('pendaftaran.index') }}" class="btn btn-sm btn-secondary filter-btn-reset" title="Reset Filter">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:13px;height:13px;">
                            <line x1="18" y1="6" x2="6" y2="18"></line>
                            <line x1="6" y1="6" x2="18" y2="18"></line>
                        </svg>
                        <span>Reset</span>
                    </a>
                @endif
            </div>

            <div class="filter-search-wrap">
                <input type="text" name="search" value="{{ request('search') }}"
                       class="form-control filter-search-input" placeholder="Cari NIK, NISN, Nama, Jenjang, Asal Sekolah...">
                <button type="submit" class="btn btn-secondary filter-search-btn" title="Cari">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px;">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                </button>
            </div>
        </form>
    </div>

    {{-- Tabel Pendaftaran --}}
    <div class="table-card">
        <div class="table-wrapper">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th style="min-width: 140px; white-space: nowrap;">No. Pendaftaran / NIK</th>
                        <th style="min-width: 180px;">Nama Calon Santri</th>
                        <th style="min-width: 80px; white-space: nowrap;">Jenjang</th>
                        <th style="min-width: 90px; white-space: nowrap;">JK & Usia</th>
                        <th style="min-width: 130px;">Sambung Asal</th>
                        <th style="min-width: 120px; white-space: nowrap;">Status Pendaftaran</th>
                        <th style="min-width: 110px; white-space: nowrap;">Tanggal Daftar</th>
                        <th style="text-align:center; min-width: 90px; width: 100px; white-space: nowrap;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pendaftarans as $pendaftar)
                    <tr>
                        <td>
                            <div style="font-weight:700; color:var(--text-primary);">{{ $pendaftar->no_induk ?? '-' }}</div>
                            @if(!empty($pendaftar->nis))
                                <div style="font-size:11.5px; color:#0369a1; font-family:monospace; font-weight:700;">NIS: {{ $pendaftar->nis }}</div>
                            @endif
                            <div style="font-size:12px; color:var(--text-muted); font-family:monospace;">{{ $pendaftar->nik }}</div>
                        </td>
                        <td class="cell-nama">
                            <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                                <span>{{ $pendaftar->nama_lengkap }}</span>
                                @if($pendaftar->is_lanjut_jenjang)
                                    <span style="display:inline-flex; align-items:center; padding:2px 7px; border-radius:999px; font-size:10.5px; font-weight:700; background:#eef2ff; color:#4338ca; border:1px solid #c7d2fe;" title="Siswa internal lanjut jenjang">
                                        Lanjut Jenjang{{ $pendaftar->jenjang_sebelumnya ? ' · ' . $pendaftar->jenjang_sebelumnya : '' }}
                                    </span>
                                @endif
                                @if($pendaftar->penerima_kip)
                                    <span class="badge-kip" title="Penerima KIP / PIP / PKH">KIP</span>
                                @endif
                            </div>
                            <div style="font-size:12px; color:var(--text-secondary); font-weight:normal;">
                                Panggilan: {{ $pendaftar->nama_panggilan }}
                                @if($pendaftar->nisn)
                                    • <span style="font-family:monospace; font-weight:600;">NISN: {{ $pendaftar->nisn }}</span>
                                @endif
                            </div>
                            @if($pendaftar->penerimaan)
                            <div style="font-size:11.5px; color:var(--electric-blue); font-weight:600; margin-top:2px;">
                                {{ $pendaftar->penerimaan->judul }}@if($pendaftar->gelombang) · {{ $pendaftar->gelombang->nama_gelombang }}@endif
                            </div>
                            @endif
                        </td>
                        <td>
                            @php
                                $jenjangClass = match($pendaftar->jenjang ?? 'Reguler') {
                                    'SMP' => 'jenjang-pill-smp',
                                    'SMA' => 'jenjang-pill-sma',
                                    default => 'jenjang-pill-reguler',
                                };
                            @endphp
                            <span class="jenjang-pill {{ $jenjangClass }}">{{ $pendaftar->jenjang ?? 'Reguler' }}</span>
                            @if($pendaftar->nama_sekolah_asal)
                                <div style="font-size:11.5px; color:var(--text-muted); max-width:140px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; margin-top:3px;" title="{{ $pendaftar->nama_sekolah_asal }}">
                                    {{ $pendaftar->nama_sekolah_asal }}
                                </div>
                            @endif
                        </td>
                        <td>
                            <div>{{ $pendaftar->jenis_kelamin }}</div>
                            <div style="font-size:12px; color:var(--text-muted);">
                                {{ $pendaftar->tanggal_lahir ? $pendaftar->tanggal_lahir->age . ' Thn' : '-' }}
                            </div>
                        </td>
                        <td>
                            <div>{{ $pendaftar->daerah }}</div>
                            <div style="font-size:12px; color:var(--text-muted);">
                                {{ $pendaftar->desa }} • {{ $pendaftar->kelompok }}
                            </div>
                        </td>
                        <td>
                            <span class="status-pill status-{{ \Illuminate\Support\Str::slug($pendaftar->status_pendaftaran) }}">
                                {{ $pendaftar->status_pendaftaran }}
                            </span>
                        </td>
                        <td style="font-size:13px; color:var(--text-secondary);">
                            {{ $pendaftar->created_at ? $pendaftar->created_at->format('d M Y') : '-' }}
                        </td>
                        <td style="text-align:center;">
                            <div class="action-btn-group">
                                {{-- Tombol Detail / Verifikasi (Hanya Icon Mata) --}}
                                <a href="{{ route('pendaftaran.show', $pendaftar->id) }}" class="action-btn action-btn-view" title="Detail & Verifikasi" aria-label="Detail {{ $pendaftar->nama_lengkap }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                </a>

                                {{-- Tombol Edit Formulir (Icon Pensil) --}}
                                @if(!auth()->check() || auth()->user()->canDo('pendaftaran', 'edit'))
                                <a href="{{ route('pendaftaran.edit', $pendaftar->id) }}" class="action-btn action-btn-edit" title="Edit Formulir Pendaftaran" aria-label="Edit Formulir {{ $pendaftar->nama_lengkap }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                    </svg>
                                </a>
                                @endif

                                {{-- Tombol Cetak Formulir (Hanya Icon Printer) --}}
                                <a href="{{ route('pendaftaran.cetak', $pendaftar->id) }}" class="action-btn action-btn-print" title="Cetak Formulir A4" aria-label="Cetak Formulir {{ $pendaftar->nama_lengkap }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="6 9 6 2 18 2 18 9"></polyline>
                                        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                                        <rect x="6" y="14" width="12" height="8"></rect>
                                    </svg>
                                </a>

                                {{-- Tombol Hapus Pendaftar --}}
                                @if(!auth()->check() || auth()->user()->canDo('pendaftaran', 'delete'))
                                <form action="{{ route('pendaftaran.destroy', $pendaftar->id) }}" method="POST" style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button" class="action-btn action-btn-delete js-swal-confirm"
                                            data-title="Hapus Data Pendaftar?"
                                            data-html="Hapus data pendaftaran <strong>{{ e($pendaftar->nama_lengkap) }}</strong> ({{ e($pendaftar->no_induk ?? '-') }})?"
                                            data-icon="warning"
                                            data-confirm-text="Ya, Hapus"
                                            data-confirm-color="#DC2626"
                                            data-cancel-text="Batal"
                                            title="Hapus Pendaftar" aria-label="Hapus {{ $pendaftar->nama_lengkap }}">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="3 6 5 6 21 6"></polyline>
                                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                        </svg>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="cell-empty">
                            Belum ada data pendaftar.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($pendaftarans->total() > 0)
        <div style="padding:16px 20px; border-top:1px solid var(--border-light);">
            {{ $pendaftarans->links() }}
        </div>
        @endif
    </div>

    {{-- Tampilan Mobile Card List (Khusus Tampilan Layar HP Sesuai Gambar) --}}
    <div class="mobile-card-list">
        @forelse ($pendaftarans as $pendaftar)
        @php
            $jenjangText = $pendaftar->jenjang ?? 'Reguler';
            $statusKey = \Illuminate\Support\Str::slug($pendaftar->status_pendaftaran ?? 'pending');
            $usiaText = $pendaftar->tanggal_lahir ? $pendaftar->tanggal_lahir->age . ' Thn' : '-';
            $jkText = $pendaftar->jenis_kelamin ? ($pendaftar->jenis_kelamin === 'Laki-laki' ? 'L' : 'P') : '-';
        @endphp
        <div class="mobile-card-item">
            <div class="mobile-card-info">
                <div class="mobile-card-title-wrap">
                    <span class="mobile-card-title">{{ $pendaftar->nama_lengkap }}</span>
                    @if($pendaftar->penerima_kip)
                        <span class="badge-kip" title="Penerima KIP / PIP / PKH" style="font-size:10px; padding:2px 6px;">KIP</span>
                    @endif
                </div>

                <div class="mobile-card-subtitle">
                    {{ $pendaftar->no_induk ?? '-' }}@if(!empty($pendaftar->nis)) • NIS: {{ $pendaftar->nis }}@endif • NIK: {{ $pendaftar->nik ?? '-' }}
                </div>

                <div class="mobile-card-meta-grid">
                    <div class="mobile-card-meta-item">
                        <span class="mobile-card-meta-label">Jenjang</span>
                        <span class="mobile-card-pill">{{ $jenjangText }}</span>
                    </div>
                    <div class="mobile-card-meta-item">
                        <span class="mobile-card-meta-label">JK / Usia</span>
                        <span class="mobile-card-pill">{{ $jkText }} ({{ $usiaText }})</span>
                    </div>
                    <div class="mobile-card-meta-item">
                        <span class="mobile-card-meta-label">&nbsp;</span>
                        <span class="mobile-card-pill status-{{ $statusKey }}">{{ $pendaftar->status_pendaftaran ?? 'Pending' }}</span>
                    </div>
                </div>
            </div>

            <div class="mobile-card-actions">
                <span class="mobile-card-action-title">Aksi</span>
                <div class="mobile-card-action-buttons">
                    {{-- Tombol Lihat / Detail --}}
                    <a href="{{ route('pendaftaran.show', $pendaftar->id) }}" class="mobile-btn-pastel mobile-btn-view" title="Detail & Verifikasi" aria-label="Detail {{ $pendaftar->nama_lengkap }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </a>

                    {{-- Tombol Edit --}}
                    @if(!auth()->check() || auth()->user()->canDo('pendaftaran', 'edit'))
                    <a href="{{ route('pendaftaran.edit', $pendaftar->id) }}" class="mobile-btn-pastel mobile-btn-edit" title="Edit Formulir" aria-label="Edit {{ $pendaftar->nama_lengkap }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                        </svg>
                    </a>
                    @endif

                    {{-- Tombol Cetak --}}
                    <a href="{{ route('pendaftaran.cetak', $pendaftar->id) }}" class="mobile-btn-pastel mobile-btn-print" title="Cetak Formulir A4" aria-label="Cetak {{ $pendaftar->nama_lengkap }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="6 9 6 2 18 2 18 9"></polyline>
                            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                            <rect x="6" y="14" width="12" height="8"></rect>
                        </svg>
                    </a>
                </div>
            </div>
        </div>
        @empty
        <div class="mobile-empty-card">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="width:36px;height:36px;color:var(--text-muted);">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
            </svg>
            <span>Belum ada calon santri yang mendaftar.</span>
        </div>
        @endforelse

        @if ($pendaftarans->total() > 0)
        <div style="padding:10px 0;">
            {{ $pendaftarans->links() }}
        </div>
        @endif
    </div>

</div>
@endsection
