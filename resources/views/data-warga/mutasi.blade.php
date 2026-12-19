@extends('layouts.app')

@section('title', 'Mutasi')

@section('header-actions')
@if(!auth()->check() || auth()->user()->canDo('mutasi_warga', 'create'))
<div class="dw-desktop-header-actions" style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
    <button type="button" class="btn btn-primary" data-modal-target="modalTambahMutasi">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px;">
            <line x1="12" y1="5" x2="12" y2="19"></line>
            <line x1="5" y1="12" x2="19" y2="12"></line>
        </svg>
        <span>Tambah Siswa Mutasi</span>
    </button>
</div>
@endif
@endsection

@section('content')
@php
    $canCreateMutasi = !auth()->check() || auth()->user()->canDo('mutasi_warga', 'create');
    $canEditMutasi   = !auth()->check() || auth()->user()->canDo('mutasi_warga', 'edit');
    $activeMutasiFilterCnt = (count($jenjangList ?? []) > 1 && request()->filled('jenjang')) ? 1 : 0;
@endphp
<div class="dw-page-shell {{ $canCreateMutasi ? 'has-mobile-bottom-bar' : '' }}" style="display:flex; flex-direction:column; gap:18px;">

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
    @php
        $mutasiPalette = [
            'smp'     => '#2563eb',
            'sma'     => '#047857',
            'sdit'    => '#0891b2',
            'ra'      => '#7c3aed',
            'reguler' => '#d97706',
        ];
        $mutasiFallback = ['#4f46e5', '#0891b2', '#ea580c', '#db2777'];
    @endphp
    <div class="dw-desktop-only" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(190px, 1fr)); gap:14px;">
        <div class="form-section-card" style="padding:16px 18px;">
            <div style="font-size:12px; font-weight:600; color:var(--text-secondary);">
                Total Siswa Mutasi{{ !empty($scopedFormal) ? ' (' . $scopedFormal->nama_singkat . ')' : '' }}
            </div>
            <div style="font-size:26px; font-weight:800; color:var(--text-primary); margin-top:4px;">{{ number_format($totalMutasi) }}</div>
        </div>
        @foreach($mutasiStats ?? [] as $mIdx => $mStat)
            @php
                $mColor = $mutasiPalette[$mStat['kode']] ?? $mutasiFallback[$mIdx % count($mutasiFallback)];
            @endphp
            <div class="form-section-card" style="padding:16px 18px;">
                <div style="font-size:12px; font-weight:600; color:{{ $mColor }};">{{ $mStat['label'] }}</div>
                <div style="font-size:26px; font-weight:800; color:{{ $mColor }}; margin-top:4px;">{{ number_format($mStat['count']) }}</div>
            </div>
        @endforeach
    </div>

    {{-- Filter & Pencarian (Desktop) --}}
    <div class="form-section-card filter-card dw-desktop-only">
        <form action="{{ route('data-warga.mutasi') }}" method="GET" class="filter-form">
            <div class="filter-group-left">
                @if(count($jenjangList ?? []) > 1)
                <div class="filter-select-wrap">
                    <div class="filter-select-icon-left">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px;">
                            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                        </svg>
                    </div>
                    <select name="jenjang" class="form-select filter-select" onchange="this.form.submit()">
                        <option value="">Semua Jenjang</option>
                        @foreach($jenjangList as $j)
                            <option value="{{ $j }}" {{ request('jenjang') === $j ? 'selected' : '' }}>{{ $j }}</option>
                        @endforeach
                    </select>
                </div>
                @endif

                @if(request('search') || (count($jenjangList ?? []) > 1 && request('jenjang')))
                <a href="{{ route('data-warga.mutasi') }}" class="btn btn-sm btn-secondary filter-btn-reset" title="Reset Filter">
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
                       class="form-control filter-search-input" placeholder="Cari nama siswa, tujuan mutasi, atau keterangan...">
                <button type="submit" class="btn btn-secondary filter-search-btn" title="Cari">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px;">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                </button>
            </div>
        </form>
    </div>

    {{-- Tabel Siswa Mutasi (Desktop) --}}
    <div class="table-card dw-desktop-only">
        <div class="table-wrapper">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th style="width:52px;">No</th>
                        <th>Nama Lengkap</th>
                        <th>Jenjang</th>
                        <th>Kamar / Kelas</th>
                        <th>Tanggal Mutasi</th>
                        <th>Tujuan Mutasi</th>
                        <th>Keterangan</th>
                        <th style="text-align:center; width:150px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($siswaMutasi as $idx => $item)
                    @php
                        $j = $item->jenjang ?? ($item->pendaftaran?->jenjang ?? 'Reguler');
                        $badgeColor = match($j) {
                            'SMP' => 'smp',
                            'SMA' => 'sma',
                            default => 'pondok',
                        };
                    @endphp
                    <tr>
                        <td>{{ $siswaMutasi->firstItem() + $idx }}</td>
                        <td>
                            <div style="font-weight:700; color:var(--text-primary); font-size:13.5px;">{{ $item->nama_lengkap }}</div>
                        </td>
                        <td>
                            <span class="badge-lembaga badge-lembaga-{{ $badgeColor }}">{{ $j }}</span>
                        </td>
                        <td>
                            {{ implode(' • ', array_filter([$item->kamar, $item->kelas])) ?: '-' }}
                        </td>
                        <td>{{ $item->tanggal_mutasi ? $item->tanggal_mutasi->translatedFormat('d M Y') : '-' }}</td>
                        <td>{{ $item->tujuan_mutasi ?: '-' }}</td>
                        <td>{{ $item->keterangan_status ?: '-' }}</td>
                        <td style="text-align:center;">
                            <div class="action-btn-group">
                                <a href="{{ route('siswa.show', $item->id) }}" class="action-btn action-btn-view" title="Lihat Biodata">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                </a>

                                @if(!auth()->check() || auth()->user()->canDo('mutasi_warga', 'edit'))
                                <button type="button"
                                        class="action-btn action-btn-edit"
                                        data-modal-target="modalEditMutasi{{ $item->id }}"
                                        title="Edit Mutasi">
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
                            <div style="font-size:14px; font-weight:700; color:var(--text-primary);">Belum ada data siswa mutasi</div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($siswaMutasi->total() > 0)
        <div style="padding:12px 16px; border-top:1px solid var(--border-subtle);">
            {{ $siswaMutasi->links() }}
        </div>
        @endif
    </div>

    {{-- TAMPILAN MOBILE FLUTTER (<= 768px) — DATA MUTASI --}}
    <div class="fl-dw-mobile-only" id="mutasiMobileFlutterView">
        {{-- Hero Total Siswa Mutasi + Strip Horizontal per Lembaga --}}
        <div class="fl-dw-hero is-amber">
            <div>
                <div class="fl-dw-hero-label">
                    Total Siswa Mutasi{{ !empty($scopedFormal) ? ' (' . $scopedFormal->nama_singkat . ')' : '' }}
                </div>
                <div class="fl-dw-hero-num">{{ number_format($totalMutasi) }}</div>
            </div>
            <div class="fl-dw-hero-icon">
                <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="17 1 21 5 17 9"></polyline>
                    <path d="M3 11V9a4 4 0 0 1 4-4h14"></path>
                    <polyline points="7 23 3 19 7 15"></polyline>
                    <path d="M21 13v2a4 4 0 0 1-4 4H3"></path>
                </svg>
            </div>
        </div>

        @if(!empty($mutasiStats))
        <div class="fl-dw-stat-strip">
            @foreach($mutasiStats as $mIdx => $mStat)
                @php
                    $mColor = $mutasiPalette[$mStat['kode']] ?? $mutasiFallback[$mIdx % count($mutasiFallback)];
                @endphp
                <div class="fl-dw-stat-chip-card">
                    <div class="fl-dw-stat-chip-lbl" style="color:{{ $mColor }};">{{ $mStat['label'] }}</div>
                    <div class="fl-dw-stat-chip-num" style="color:{{ $mColor }};">{{ number_format($mStat['count']) }}</div>
                </div>
            @endforeach
        </div>
        @endif

        {{-- Search Pill + Filter Button --}}
        <form action="{{ route('data-warga.mutasi') }}" method="GET" class="fl-dw-search-row">
            @if(count($jenjangList ?? []) > 1 && request()->filled('jenjang'))
                <input type="hidden" name="jenjang" value="{{ request('jenjang') }}">
            @endif
            <div class="fl-dw-search-box">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="search" name="search" value="{{ request('search') }}" class="fl-dw-search-input" placeholder="Cari siswa, tujuan mutasi, keterangan...">
            </div>
            @if(count($jenjangList ?? []) > 1)
            <button type="button" class="fl-dw-filter-btn {{ $activeMutasiFilterCnt > 0 ? 'has-filter' : '' }}" onclick="openDwSheet('mutasiFilterSheet')">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
                    <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                </svg>
                <span>Filter</span>
                @if($activeMutasiFilterCnt > 0)
                    <span class="fl-dw-filter-dot">{{ $activeMutasiFilterCnt }}</span>
                @endif
            </button>
            @endif
        </form>

        <div class="fl-dw-meta-strip">
            <span style="font-size:12px; font-weight:700; color:#64748b;">
                {{ $siswaMutasi->total() }} Siswa Mutasi
                @if($siswaMutasi->hasPages()) &bull; Hal {{ $siswaMutasi->currentPage() }}/{{ $siswaMutasi->lastPage() }} @endif
            </span>
            @if(request()->filled('search') || (count($jenjangList ?? []) > 1 && request()->filled('jenjang')))
            <div class="fl-dw-chips">
                @if(count($jenjangList ?? []) > 1 && request()->filled('jenjang'))
                    <span class="fl-dw-chip-tag">{{ request('jenjang') }}</span>
                @endif
                <a href="{{ route('data-warga.mutasi') }}" class="fl-dw-chip-reset">Reset &times;</a>
            </div>
            @endif
        </div>

        {{-- Daftar Kartu Siswa Mutasi --}}
        @forelse($siswaMutasi as $item)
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
                    <div class="fl-dw-avatar is-amber">{{ $initials }}</div>
                    <div class="fl-dw-head-info">
                        <div class="fl-dw-name">{{ $item->nama_lengkap }}</div>
                        <div class="fl-dw-badges" style="margin-top:5px;">
                            <span class="badge-lembaga badge-lembaga-{{ $badgeColor }}">{{ $j }}</span>
                            @if($item->tanggal_mutasi)
                                <span style="font-size:11px; font-weight:700; color:#92400e; background:#fef3c7; border:1px solid #fde68a; padding:2px 8px; border-radius:999px;">
                                    {{ $item->tanggal_mutasi->translatedFormat('d M Y') }}
                                </span>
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
                        <span class="fl-dw-detail-lbl">Tujuan Mutasi</span>
                        <span class="fl-dw-detail-val">{{ $item->tujuan_mutasi ?: '-' }}</span>
                    </div>
                    @if($item->keterangan_status)
                    <div class="fl-dw-detail-row">
                        <span class="fl-dw-detail-lbl">Keterangan</span>
                        <span class="fl-dw-detail-val">{{ $item->keterangan_status }}</span>
                    </div>
                    @endif
                </div>

                <div class="fl-dw-card-actions {{ !$canEditMutasi ? 'is-single' : '' }}">
                    <a href="{{ route('siswa.show', $item->id) }}" class="fl-dw-btn is-blue">
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        <span>Biodata</span>
                    </a>
                    @if($canEditMutasi)
                    <button type="button" class="fl-dw-btn is-amber" data-modal-target="modalEditMutasi{{ $item->id }}">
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
                <div style="font-weight:700; color:#334155; margin-bottom:4px;">Belum ada data siswa mutasi</div>
                @if($canCreateMutasi)
                    <div>Ketuk tombol <strong>Tambah Siswa Mutasi</strong> di bagian bawah layar.</div>
                @endif
            </div>
        @endforelse

        @if($siswaMutasi->total() > 0)
            <div style="padding:4px 0 8px;">{{ $siswaMutasi->links() }}</div>
        @endif
    </div>
</div>

@if($canCreateMutasi)
<div class="fl-dw-bottom-bar" id="mutasiMobileBottomBar">
    <button type="button" class="fl-dw-fab-primary" data-modal-target="modalTambahMutasi">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5">
            <line x1="12" y1="5" x2="12" y2="19"></line>
            <line x1="5" y1="12" x2="19" y2="12"></line>
        </svg>
        <span>Tambah Siswa Mutasi</span>
    </button>
</div>
@endif

@if(count($jenjangList ?? []) > 1)
{{-- Bottom Sheet Filter Mutasi --}}
<div class="fl-dw-sheet-backdrop" id="dwSheetBackdrop" onclick="closeDwSheets()"></div>
<div class="fl-dw-bottom-sheet" id="mutasiFilterSheet">
    <div class="fl-dw-sheet-handle"></div>
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
        <h3 style="margin:0; font-size:16px; font-weight:800; color:#0f172a;">Filter Siswa Mutasi</h3>
        <button type="button" onclick="closeDwSheets()" style="border:none; background:none; font-size:22px; color:#64748b;">&times;</button>
    </div>
    <form action="{{ route('data-warga.mutasi') }}" method="GET" style="display:flex; flex-direction:column; gap:12px;">
        @if(request()->filled('search'))
            <input type="hidden" name="search" value="{{ request('search') }}">
        @endif
        <div>
            <label style="display:block; font-size:12.5px; font-weight:700; color:#334155; margin-bottom:5px;">Jenjang</label>
            <select name="jenjang" class="form-select">
                <option value="">Semua Jenjang</option>
                @foreach($jenjangList as $j)
                    <option value="{{ $j }}" {{ request('jenjang') === $j ? 'selected' : '' }}>{{ $j }}</option>
                @endforeach
            </select>
        </div>
        <div style="display:grid; grid-template-columns:1fr 1.6fr; gap:10px; margin-top:4px;">
            <a href="{{ route('data-warga.mutasi') }}" class="fl-dw-fab-secondary" style="justify-content:center;">Reset</a>
            <button type="submit" class="fl-dw-fab-primary">Terapkan Filter</button>
        </div>
    </form>
</div>
@endif

{{-- Modal Edit Mutasi (diletakkan di luar tabel desktop agar tetap bisa dibuka dari kartu mobile Flutter) --}}
@if($canEditMutasi)
@foreach($siswaMutasi as $item)
<div class="app-modal dw-flutter-modal" id="modalEditMutasi{{ $item->id }}" role="dialog" aria-modal="true">
    <div class="modal-dialog" style="max-width:480px;">
        <div class="fl-dw-modal-handle"></div>
        <form action="{{ route('data-warga.mutasi.update', $item->id) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h3 class="modal-title">Edit Data Mutasi</h3>
                <button type="button" class="modal-close-btn" data-modal-close aria-label="Tutup">&times;</button>
            </div>
            <div class="modal-body" style="text-align:left; display:flex; flex-direction:column; gap:12px;">
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Nama Siswa</label>
                    <input type="text" value="{{ $item->nama_lengkap }}" class="form-control" disabled>
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Tanggal Mutasi <span class="required-mark">*</span></label>
                    <input type="date" name="tanggal_mutasi" value="{{ $item->tanggal_mutasi ? $item->tanggal_mutasi->format('Y-m-d') : date('Y-m-d') }}" class="form-control" required>
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Tujuan Mutasi</label>
                    <input type="text" name="tujuan_mutasi" value="{{ $item->tujuan_mutasi }}" class="form-control">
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

{{-- Modal Tambah Siswa Mutasi --}}
<div class="app-modal dw-flutter-modal" id="modalTambahMutasi" role="dialog" aria-modal="true">
    <div class="modal-dialog" style="max-width:480px;">
        <div class="fl-dw-modal-handle"></div>
        <form action="{{ route('data-warga.mutasi.store') }}" method="POST">
            @csrf
            <div class="modal-header">
                <h3 class="modal-title">Tambah Siswa Mutasi</h3>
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
                    <label class="form-label">Tanggal Mutasi <span class="required-mark">*</span></label>
                    <input type="date" name="tanggal_mutasi" value="{{ date('Y-m-d') }}" class="form-control" required>
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Tujuan Mutasi</label>
                    <input type="text" name="tujuan_mutasi" class="form-control">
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

