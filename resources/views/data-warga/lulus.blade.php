@extends('layouts.app')

@section('title', 'Lulus')

@section('header-actions')
@if(!auth()->check() || auth()->user()->canDo('lulus_warga', 'create'))
<div class="dw-desktop-header-actions" style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
    <button type="button" class="btn btn-primary" data-modal-target="modalTambahLulus">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px;">
            <line x1="12" y1="5" x2="12" y2="19"></line>
            <line x1="5" y1="12" x2="19" y2="12"></line>
        </svg>
        <span>Tambah Siswa Lulus</span>
    </button>
</div>
@endif
@endsection

@section('content')
@php
    $canCreateLulus = !auth()->check() || auth()->user()->canDo('lulus_warga', 'create');
    $canEditLulus   = !auth()->check() || auth()->user()->canDo('lulus_warga', 'edit');
    $activeLulusFilterCnt = (request()->filled('kategori_lulus') ? 1 : 0)
        + ((count($jenjangList ?? []) > 1 && request()->filled('jenjang')) ? 1 : 0)
        + (($tahunList->isNotEmpty() && request()->filled('tahun_lulus')) ? 1 : 0);
@endphp
<div class="dw-page-shell {{ $canCreateLulus ? 'has-mobile-bottom-bar' : '' }}" style="display:flex; flex-direction:column; gap:18px;">

    @if (session('success'))
    <div class="alert-banner alert-success">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:20px;height:20px;flex-shrink:0;">
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
            <polyline points="22 4 12 14.01 9 11.01"></polyline>
        </svg>
        <div>{{ session('success') }}</div>
    </div>
    @endif

    @if ($errors->any())
    <div class="alert-banner alert-error">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:20px;height:20px;flex-shrink:0;">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
        </svg>
        <div>
            <strong>Terjadi kesalahan:</strong>
            <ul style="margin: 4px 0 0 18px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
    @endif

    {{-- Kartu Statistik (Desktop) --}}
    <div class="dw-desktop-only" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:14px;">
        <div class="form-section-card" style="padding:16px 18px;">
            <div style="font-size:12px; font-weight:600; color:var(--text-secondary);">Total Siswa Lulus</div>
            <div style="font-size:26px; font-weight:800; color:var(--text-primary); margin-top:4px;">{{ number_format($totalLulus) }}</div>
        </div>
        <div class="form-section-card" style="padding:16px 18px;">
            <div style="font-size:12px; font-weight:600; color:#047857;">Lulus Pondok</div>
            <div style="font-size:26px; font-weight:800; color:#047857; margin-top:4px;">{{ number_format($lulusPondok) }}</div>
        </div>
        <div class="form-section-card" style="padding:16px 18px;">
            <div style="font-size:12px; font-weight:600; color:#2563eb;">Lulus Sekolah</div>
            <div style="font-size:26px; font-weight:800; color:#2563eb; margin-top:4px;">{{ number_format($lulusSekolah) }}</div>
        </div>
    </div>

    {{-- Filter & Pencarian (Desktop) --}}
    <div class="form-section-card filter-card dw-desktop-only">
        <form action="{{ route('data-warga.lulus') }}" method="GET" class="filter-form">
            <div class="filter-group-left">
                <div class="filter-select-wrap">
                    <div class="filter-select-icon-left">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px;">
                            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                        </svg>
                    </div>
                    <select name="kategori_lulus" class="form-select filter-select" onchange="this.form.submit()">
                        <option value="">Semua Kelulusan</option>
                        @foreach($kategoriLulusList as $kat)
                            <option value="{{ $kat }}" {{ request('kategori_lulus') === $kat ? 'selected' : '' }}>{{ $kat }}</option>
                        @endforeach
                    </select>
                </div>

                @if(count($jenjangList ?? []) > 1)
                <div class="filter-select-wrap">
                    <select name="jenjang" class="form-select filter-select" onchange="this.form.submit()">
                        <option value="">Semua Jenjang</option>
                        @foreach($jenjangList as $j)
                            <option value="{{ $j }}" {{ request('jenjang') === $j ? 'selected' : '' }}>{{ $j }}</option>
                        @endforeach
                    </select>
                </div>
                @endif

                @if($tahunList->isNotEmpty())
                <div class="filter-select-wrap">
                    <select name="tahun_lulus" class="form-select filter-select" onchange="this.form.submit()">
                        <option value="">Semua Tahun</option>
                        @foreach($tahunList as $thn)
                            <option value="{{ $thn }}" {{ (string) request('tahun_lulus') === (string) $thn ? 'selected' : '' }}>{{ $thn }}</option>
                        @endforeach
                    </select>
                </div>
                @endif

                @if(request('search') || request('kategori_lulus') || request('jenjang') || request('tahun_lulus'))
                <a href="{{ route('data-warga.lulus') }}" class="btn btn-sm btn-secondary filter-btn-reset" title="Reset Filter">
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
                       class="form-control filter-search-input" placeholder="Cari nama siswa, kamar, atau tahun lulus...">
                <button type="submit" class="btn btn-secondary filter-search-btn" title="Cari">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px;">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                </button>
            </div>
        </form>
    </div>

    {{-- Tabel Siswa Lulus (Desktop) --}}
    <div class="table-card dw-desktop-only">
        <div class="table-wrapper">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th style="width:52px;">No</th>
                        <th>Nama Lengkap</th>
                        <th>Jenjang</th>
                        <th>Kamar / Kelas</th>
                        <th>Kelulusan</th>
                        <th>Tahun Lulus</th>
                        <th>Tanggal Lulus</th>
                        <th style="text-align:center; width:150px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($siswaLulus as $idx => $item)
                    @php
                        $j = $item->jenjang ?? ($item->pendaftaran?->jenjang ?? 'Reguler');
                        $badgeColor = match($j) {
                            'SMP' => 'smp',
                            'SMA' => 'sma',
                            default => 'pondok',
                        };
                    @endphp
                    <tr>
                        <td>{{ $siswaLulus->firstItem() + $idx }}</td>
                        <td>
                            <div style="font-weight:700; color:var(--text-primary); font-size:13.5px;">{{ $item->nama_lengkap }}</div>
                            @if($item->keterangan_status)
                                <div style="font-size:11.5px; color:var(--text-muted); margin-top:2px;">{{ $item->keterangan_status }}</div>
                            @endif
                        </td>
                        <td>
                            <span class="badge-lembaga badge-lembaga-{{ $badgeColor }}">{{ $j }}</span>
                        </td>
                        <td>
                            {{ implode(' • ', array_filter([$item->kamar, $item->kelas])) ?: '-' }}
                        </td>
                        <td>
                            <span class="status-pill status-sudah_kembali" style="font-size:11.5px;">
                                {{ $item->kategori_lulus ?: 'Pondok / Sekolah' }}
                            </span>
                        </td>
                        <td style="font-weight:700;">{{ $item->tahun_lulus ?: '-' }}</td>
                        <td>{{ $item->tanggal_lulus ? $item->tanggal_lulus->translatedFormat('d M Y') : '-' }}</td>
                        <td style="text-align:center;">
                            <div class="action-btn-group">
                                <a href="{{ route('siswa.show', $item->id) }}" class="action-btn action-btn-view" title="Lihat Biodata">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                </a>

                                @if(!auth()->check() || auth()->user()->canDo('lulus_warga', 'edit'))
                                <button type="button"
                                        class="action-btn action-btn-edit"
                                        data-modal-target="modalEditLulus{{ $item->id }}"
                                        title="Edit Kelulusan">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                    </svg>
                                </button>

                                <form action="{{ route('data-warga.kembalikan-aktif', $item->id) }}" method="POST" style="display:inline;">
                                    @csrf
                                    @method('PATCH')
                                    <button type="button"
                                            class="action-btn action-btn-delete js-swal-confirm"
                                            data-title="Kembalikan ke Siswa Aktif?"
                                            data-html="Kembalikan status <strong>{{ $item->nama_lengkap }}</strong> menjadi siswa aktif?"
                                            data-icon="question"
                                            data-confirm-text="Ya, Kembalikan"
                                            data-confirm-color="#2563eb"
                                            data-cancel-text="Batal"
                                            title="Kembalikan ke Siswa Aktif">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="1 4 1 10 7 10"></polyline>
                                            <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path>
                                        </svg>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" style="padding:36px 16px; text-align:center;">
                            <div style="font-size:14px; font-weight:700; color:var(--text-primary);">Belum ada data siswa lulus</div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($siswaLulus->total() > 0)
        <div style="padding:12px 16px; border-top:1px solid var(--border-subtle);">
            {{ $siswaLulus->links() }}
        </div>
        @endif
    </div>

    {{-- TAMPILAN MOBILE FLUTTER (<= 768px) — DATA LULUS --}}
    <div class="fl-dw-mobile-only" id="lulusMobileFlutterView">
        {{-- Stat 3 Kolom Kompak Material 3 --}}
        <div class="fl-dw-stat-grid-3">
            <div class="fl-dw-stat-tile">
                <div class="fl-dw-stat-tile-num" style="color:var(--text-primary);">{{ number_format($totalLulus) }}</div>
                <div class="fl-dw-stat-tile-lbl">Total Lulus</div>
            </div>
            <div class="fl-dw-stat-tile" style="border-color:#a7f3d0; background:#ecfdf5;">
                <div class="fl-dw-stat-tile-num" style="color:#047857;">{{ number_format($lulusPondok) }}</div>
                <div class="fl-dw-stat-tile-lbl" style="color:#065f46;">Lulus Pondok</div>
            </div>
            <div class="fl-dw-stat-tile" style="border-color:#bfdbfe; background:#eff6ff;">
                <div class="fl-dw-stat-tile-num" style="color:#1d4ed8;">{{ number_format($lulusSekolah) }}</div>
                <div class="fl-dw-stat-tile-lbl" style="color:#1e40af;">Lulus Sekolah</div>
            </div>
        </div>

        {{-- Search Pill + Filter Button --}}
        <form action="{{ route('data-warga.lulus') }}" method="GET" class="fl-dw-search-row">
            @if(request()->filled('kategori_lulus'))
                <input type="hidden" name="kategori_lulus" value="{{ request('kategori_lulus') }}">
            @endif
            @if(request()->filled('jenjang'))
                <input type="hidden" name="jenjang" value="{{ request('jenjang') }}">
            @endif
            @if(request()->filled('tahun_lulus'))
                <input type="hidden" name="tahun_lulus" value="{{ request('tahun_lulus') }}">
            @endif
            <div class="fl-dw-search-box">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="search" name="search" value="{{ request('search') }}" class="fl-dw-search-input" placeholder="Cari siswa lulus, kamar, tahun...">
            </div>
            <button type="button" class="fl-dw-filter-btn {{ $activeLulusFilterCnt > 0 ? 'has-filter' : '' }}" onclick="openDwSheet('lulusFilterSheet')">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
                    <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                </svg>
                <span>Filter</span>
                @if($activeLulusFilterCnt > 0)
                    <span class="fl-dw-filter-dot">{{ $activeLulusFilterCnt }}</span>
                @endif
            </button>
        </form>

        <div class="fl-dw-meta-strip">
            <span style="font-size:12px; font-weight:700; color:#64748b;">
                {{ $siswaLulus->total() }} Siswa Lulus
                @if($siswaLulus->hasPages()) &bull; Hal {{ $siswaLulus->currentPage() }}/{{ $siswaLulus->lastPage() }} @endif
            </span>
            @if(request()->filled('kategori_lulus') || request()->filled('jenjang') || request()->filled('tahun_lulus') || request()->filled('search'))
            <div class="fl-dw-chips">
                @if(request()->filled('kategori_lulus'))
                    <span class="fl-dw-chip-tag">{{ request('kategori_lulus') }}</span>
                @endif
                @if(request()->filled('jenjang'))
                    <span class="fl-dw-chip-tag">{{ request('jenjang') }}</span>
                @endif
                @if(request()->filled('tahun_lulus'))
                    <span class="fl-dw-chip-tag">{{ request('tahun_lulus') }}</span>
                @endif
                <a href="{{ route('data-warga.lulus') }}" class="fl-dw-chip-reset">Reset &times;</a>
            </div>
            @endif
        </div>

        {{-- Daftar Kartu Siswa Lulus --}}
        @forelse($siswaLulus as $item)
            @php
                $j = $item->jenjang ?? ($item->pendaftaran?->jenjang ?? 'Reguler');
                $badgeColor = match($j) {
                    'SMP' => 'smp',
                    'SMA' => 'sma',
                    default => 'pondok',
                };
                $parts = preg_split('/\s+/', trim((string) $item->nama_lengkap)) ?: [];
                $initials = strtoupper(mb_substr($parts[0] ?? 'S', 0, 1) . mb_substr($parts[1] ?? ($parts[0] ?? ''), $parts[1] ?? null ? 0 : 1, 1));
                $kamarKelas = implode(' • ', array_filter([$item->kamar, $item->kelas])) ?: '-';
            @endphp
            <div class="fl-dw-card">
                <div class="fl-dw-card-head">
                    <div class="fl-dw-avatar is-emerald">{{ $initials }}</div>
                    <div class="fl-dw-head-info">
                        <div class="fl-dw-name">{{ $item->nama_lengkap }}</div>
                        <div class="fl-dw-badges" style="margin-top:5px;">
                            <span class="badge-lembaga badge-lembaga-{{ $badgeColor }}">{{ $j }}</span>
                            <span class="status-pill status-sudah_kembali" style="font-size:11px; padding:2px 8px;">{{ $item->kategori_lulus ?: 'Pondok / Sekolah' }}</span>
                            @if($item->tahun_lulus)
                                <span style="font-size:11.5px; font-weight:800; color:#334155; background:#f1f5f9; padding:2px 8px; border-radius:999px;">{{ $item->tahun_lulus }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="fl-dw-detail-box">
                    <div class="fl-dw-detail-row">
                        <span class="fl-dw-detail-lbl">Kamar / Kelas</span>
                        <span class="fl-dw-detail-val">{{ $kamarKelas }}</span>
                    </div>
                    <div class="fl-dw-detail-row">
                        <span class="fl-dw-detail-lbl">Tanggal Lulus</span>
                        <span class="fl-dw-detail-val">{{ $item->tanggal_lulus ? $item->tanggal_lulus->translatedFormat('d M Y') : '-' }}</span>
                    </div>
                    @if($item->keterangan_status)
                    <div class="fl-dw-detail-row">
                        <span class="fl-dw-detail-lbl">Keterangan</span>
                        <span class="fl-dw-detail-val">{{ $item->keterangan_status }}</span>
                    </div>
                    @endif
                </div>

                <div class="fl-dw-card-actions {{ !$canEditLulus ? 'is-single' : '' }}">
                    <a href="{{ route('siswa.show', $item->id) }}" class="fl-dw-btn is-blue">
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        <span>Biodata</span>
                    </a>
                    @if($canEditLulus)
                    <button type="button" class="fl-dw-btn is-amber" data-modal-target="modalEditLulus{{ $item->id }}">
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                        </svg>
                        <span>Edit</span>
                    </button>
                    <form action="{{ route('data-warga.kembalikan-aktif', $item->id) }}" method="POST" style="margin:0;">
                        @csrf
                        @method('PATCH')
                        <button type="button"
                                class="fl-dw-btn is-emerald js-swal-confirm"
                                data-title="Kembalikan ke Siswa Aktif?"
                                data-html="Kembalikan status <strong>{{ $item->nama_lengkap }}</strong> menjadi siswa aktif?"
                                data-icon="question"
                                data-confirm-text="Ya, Kembalikan"
                                data-confirm-color="#2563eb"
                                data-cancel-text="Batal">
                            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="1 4 1 10 7 10"></polyline>
                                <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path>
                            </svg>
                            <span>Aktifkan</span>
                        </button>
                    </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="fl-dw-empty">
                <div style="font-weight:700; color:#334155; margin-bottom:4px;">Belum ada data siswa lulus</div>
                @if($canCreateLulus)
                    <div>Ketuk tombol <strong>Tambah Siswa Lulus</strong> di bagian bawah layar.</div>
                @endif
            </div>
        @endforelse

        @if($siswaLulus->total() > 0)
            <div style="padding:4px 0 8px;">{{ $siswaLulus->links() }}</div>
        @endif
    </div>
</div>

@if($canCreateLulus)
<div class="fl-dw-bottom-bar" id="lulusMobileBottomBar">
    <button type="button" class="fl-dw-fab-primary" data-modal-target="modalTambahLulus">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5">
            <line x1="12" y1="5" x2="12" y2="19"></line>
            <line x1="5" y1="12" x2="19" y2="12"></line>
        </svg>
        <span>Tambah Siswa Lulus</span>
    </button>
</div>
@endif

{{-- Bottom Sheet Filter Lulus --}}
<div class="fl-dw-sheet-backdrop" id="dwSheetBackdrop" onclick="closeDwSheets()"></div>
<div class="fl-dw-bottom-sheet" id="lulusFilterSheet">
    <div class="fl-dw-sheet-handle"></div>
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
        <h3 style="margin:0; font-size:16px; font-weight:800; color:#0f172a;">Filter Siswa Lulus</h3>
        <button type="button" onclick="closeDwSheets()" style="border:none; background:none; font-size:22px; color:#64748b;">&times;</button>
    </div>
    <form action="{{ route('data-warga.lulus') }}" method="GET" style="display:flex; flex-direction:column; gap:12px;">
        @if(request()->filled('search'))
            <input type="hidden" name="search" value="{{ request('search') }}">
        @endif
        <div>
            <label style="display:block; font-size:12.5px; font-weight:700; color:#334155; margin-bottom:5px;">Kategori Kelulusan</label>
            <select name="kategori_lulus" class="form-select">
                <option value="">Semua Kelulusan</option>
                @foreach($kategoriLulusList as $kat)
                    <option value="{{ $kat }}" {{ request('kategori_lulus') === $kat ? 'selected' : '' }}>{{ $kat }}</option>
                @endforeach
            </select>
        </div>
        @if(count($jenjangList ?? []) > 1)
        <div>
            <label style="display:block; font-size:12.5px; font-weight:700; color:#334155; margin-bottom:5px;">Jenjang</label>
            <select name="jenjang" class="form-select">
                <option value="">Semua Jenjang</option>
                @foreach($jenjangList as $j)
                    <option value="{{ $j }}" {{ request('jenjang') === $j ? 'selected' : '' }}>{{ $j }}</option>
                @endforeach
            </select>
        </div>
        @endif
        @if($tahunList->isNotEmpty())
        <div>
            <label style="display:block; font-size:12.5px; font-weight:700; color:#334155; margin-bottom:5px;">Tahun Lulus</label>
            <select name="tahun_lulus" class="form-select">
                <option value="">Semua Tahun</option>
                @foreach($tahunList as $thn)
                    <option value="{{ $thn }}" {{ (string) request('tahun_lulus') === (string) $thn ? 'selected' : '' }}>{{ $thn }}</option>
                @endforeach
            </select>
        </div>
        @endif
        <div style="display:grid; grid-template-columns:1fr 1.6fr; gap:10px; margin-top:4px;">
            <a href="{{ route('data-warga.lulus') }}" class="fl-dw-fab-secondary" style="justify-content:center;">Reset</a>
            <button type="submit" class="fl-dw-fab-primary">Terapkan Filter</button>
        </div>
    </form>
</div>

{{-- Modal Edit Lulus (diletakkan di luar tabel desktop agar tetap bisa dibuka dari kartu mobile Flutter) --}}
@if($canEditLulus)
@foreach($siswaLulus as $item)
<div class="app-modal dw-flutter-modal" id="modalEditLulus{{ $item->id }}" role="dialog" aria-modal="true">
    <div class="modal-dialog" style="max-width:480px;">
        <div class="fl-dw-modal-handle"></div>
        <form action="{{ route('data-warga.lulus.update', $item->id) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h3 class="modal-title">Edit Data Kelulusan</h3>
                <button type="button" class="modal-close-btn" data-modal-close aria-label="Tutup">&times;</button>
            </div>
            <div class="modal-body" style="text-align:left; display:flex; flex-direction:column; gap:12px;">
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Nama Siswa</label>
                    <input type="text" value="{{ $item->nama_lengkap }}" class="form-control" disabled>
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Kelulusan <span class="required-mark">*</span></label>
                    <select name="kategori_lulus" class="form-select" required>
                        @foreach($kategoriLulusList as $kat)
                            <option value="{{ $kat }}" {{ ($item->kategori_lulus ?: 'Pondok') === $kat ? 'selected' : '' }}>{{ $kat }}</option>
                        @endforeach
                    </select>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                    <div class="form-group" style="margin:0;">
                        <label class="form-label">Tahun Lulus <span class="required-mark">*</span></label>
                        <input type="text" name="tahun_lulus" value="{{ $item->tahun_lulus ?: date('Y') }}" class="form-control" required>
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label class="form-label">Tanggal Lulus</label>
                        <input type="date" name="tanggal_lulus" value="{{ $item->tanggal_lulus ? $item->tanggal_lulus->format('Y-m-d') : date('Y-m-d') }}" class="form-control">
                    </div>
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Keterangan</label>
                    <textarea name="keterangan_status" rows="2" class="form-control">{{ $item->keterangan_status }}</textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endforeach
@endif

{{-- Modal Tambah Siswa Lulus --}}
<div class="app-modal dw-flutter-modal" id="modalTambahLulus" role="dialog" aria-modal="true">
    <div class="modal-dialog" style="max-width:480px;">
        <div class="fl-dw-modal-handle"></div>
        <form action="{{ route('data-warga.lulus.store') }}" method="POST">
            @csrf
            <div class="modal-header">
                <h3 class="modal-title">Tambah Siswa Lulus</h3>
                <button type="button" class="modal-close-btn" data-modal-close aria-label="Tutup">&times;</button>
            </div>
            <div class="modal-body" style="text-align:left; display:flex; flex-direction:column; gap:12px;">
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Pilih Siswa <span class="required-mark">*</span></label>
                    <select name="siswa_id" class="form-select" required>
                        <option value="">-- Pilih Siswa --</option>
                        @foreach($siswaAktifList as $sw)
                            <option value="{{ $sw->id }}">{{ $sw->nama_lengkap }} — {{ $sw->jenjang ?: 'Reguler' }} • {{ $sw->kamar ?: '-' }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Kelulusan <span class="required-mark">*</span></label>
                    <select name="kategori_lulus" class="form-select" required>
                        @foreach($kategoriLulusList as $kat)
                            <option value="{{ $kat }}">{{ $kat }}</option>
                        @endforeach
                    </select>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                    <div class="form-group" style="margin:0;">
                        <label class="form-label">Tahun Lulus <span class="required-mark">*</span></label>
                        <input type="text" name="tahun_lulus" value="{{ date('Y') }}" class="form-control" required>
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label class="form-label">Tanggal Lulus</label>
                        <input type="date" name="tanggal_lulus" value="{{ date('Y-m-d') }}" class="form-control">
                    </div>
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Keterangan</label>
                    <textarea name="keterangan_status" rows="2" class="form-control"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>
<script>
    function openDwSheet(id) {
        closeDwSheets();
        document.getElementById('dwSheetBackdrop')?.classList.add('open');
        document.getElementById(id)?.classList.add('open');
    }
    function closeDwSheets() {
        if (window.closeAllFiSelects) window.closeAllFiSelects();
        document.getElementById('dwSheetBackdrop')?.classList.remove('open');
        document.querySelectorAll('.fl-dw-bottom-sheet.open').forEach(el => el.classList.remove('open'));
    }
</script>
@endsection

