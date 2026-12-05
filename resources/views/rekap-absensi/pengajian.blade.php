@extends('layouts.app')

@section('title', 'Rekap Presensi Pengajian')

@section('content')
@php
    $tz = config('app.timezone') ?: 'Asia/Jakarta';
    $todayStr = now()->timezone($tz)->format('Y-m-d');
    $namaBulanList = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $activeFilterCount = 0;
    if (($rentang ?? 'harian') !== 'harian') $activeFilterCount++;
    if (($rentang ?? 'harian') !== 'bulanan' && !empty($tanggal) && $tanggal !== $todayStr) $activeFilterCount++;
    if ($selectedKelas && $kelasList->isNotEmpty() && (string) $selectedKelas->id !== (string) $kelasList->first()->id) $activeFilterCount++;
@endphp

<div class="rkp-page-container">

    {{-- Tombol buka panel filter (tertutup default agar tampilan langsung fokus ke data) --}}
    <button type="button"
            id="btnBukaPanelFilter"
            class="rkp-filter-reopen-btn"
            onclick="togglePanelFilter()"
            aria-controls="panelFilterRekap"
            aria-expanded="false"
            style="display:inline-flex;">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="4" y1="21" x2="4" y2="14"></line>
            <line x1="4" y1="10" x2="4" y2="3"></line>
            <line x1="12" y1="21" x2="12" y2="12"></line>
            <line x1="12" y1="8" x2="12" y2="3"></line>
            <line x1="20" y1="21" x2="20" y2="16"></line>
            <line x1="20" y1="12" x2="20" y2="3"></line>
            <line x1="1" y1="14" x2="7" y2="14"></line>
            <line x1="9" y1="8" x2="15" y2="8"></line>
            <line x1="17" y1="16" x2="23" y2="16"></line>
        </svg>
        <span>Tampilkan Filter Rekap</span>
        @if($activeFilterCount > 0)
            <span class="rkp-filter-count-pill">{{ $activeFilterCount }}</span>
        @endif
    </button>

    {{-- 1. PANEL FILTER REKAP PENGAJIAN (Tertutup default, dibuka via tombol di atas) --}}
    <div class="rkp-filter-card" id="panelFilterRekap" style="display:none;">
        <form action="{{ route('rekap.pengajian.index') }}" method="GET" id="formPengajianFilter">
            <div class="rkp-filter-head">
                <div class="rkp-filter-head-left">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="#6366f1" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="4" y1="21" x2="4" y2="14"></line>
                        <line x1="4" y1="10" x2="4" y2="3"></line>
                        <line x1="12" y1="21" x2="12" y2="12"></line>
                        <line x1="12" y1="8" x2="12" y2="3"></line>
                        <line x1="20" y1="21" x2="20" y2="16"></line>
                        <line x1="20" y1="12" x2="20" y2="3"></line>
                        <line x1="1" y1="14" x2="7" y2="14"></line>
                        <line x1="9" y1="8" x2="15" y2="8"></line>
                        <line x1="17" y1="16" x2="23" y2="16"></line>
                    </svg>
                    <h4 class="rkp-filter-heading">Filter Rekap Pengajian</h4>
                </div>
                <a href="{{ route('rekap.pengajian.index') }}" class="rkp-filter-reset-link">Atur ulang filter &times;</a>
            </div>

            <div class="rkp-filter-grid">
                {{-- Periode --}}
                <div class="rkp-filter-item">
                    <label class="rkp-filter-label">Periode</label>
                    <select name="rentang" class="fi-select" onchange="this.form.submit()">
                        <option value="harian" {{ ($rentang ?? 'harian') === 'harian' ? 'selected' : '' }}>Harian</option>
                        <option value="mingguan" {{ ($rentang ?? '') === 'mingguan' ? 'selected' : '' }}>Mingguan</option>
                        <option value="bulanan" {{ ($rentang ?? '') === 'bulanan' ? 'selected' : '' }}>Bulanan</option>
                    </select>
                </div>

                {{-- Tanggal atau Bulan & Tahun --}}
                <div class="rkp-filter-item">
                    @if(($rentang ?? 'harian') !== 'bulanan')
                        <label class="rkp-filter-label">Tanggal</label>
                        <input type="date" name="tanggal" value="{{ $tanggal }}" class="rkp-input" onchange="this.form.submit()">
                    @else
                        <label class="rkp-filter-label">Bulan &amp; Tahun</label>
                        <div style="display:flex; gap:8px;">
                            <select name="bulan" class="fi-select" style="flex:1.3;" onchange="this.form.submit()">
                                @foreach($namaBulanList as $num => $lbl)
                                    <option value="{{ $num }}" {{ (int) $bulan === (int) $num ? 'selected' : '' }}>{{ $lbl }}</option>
                                @endforeach
                            </select>
                            <select name="tahun" class="fi-select" style="flex:1;" onchange="this.form.submit()">
                                @for($y = date('Y') + 1; $y >= 2023; $y--)
                                    <option value="{{ $y }}" {{ (int) $tahun === (int) $y ? 'selected' : '' }}>{{ $y }}</option>
                                @endfor
                            </select>
                        </div>
                    @endif
                </div>

                {{-- Kelas Pengajian --}}
                <div class="rkp-filter-item">
                    <label class="rkp-filter-label">Kelas Pengajian</label>
                    <select name="kelas_pengajian_id" class="fi-select" onchange="this.form.submit()">
                        @foreach($kelasList as $kp)
                            <option value="{{ $kp->id }}" {{ (string) $selectedKelasId === (string) $kp->id ? 'selected' : '' }}>
                                {{ $kp->nama_kelas }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="rkp-filter-actions">
                <button type="submit" class="rkp-btn-primary">Terapkan Filter</button>
                <button type="button" onclick="togglePanelFilter()" class="rkp-btn-close-filter">Tutup Panel Filter &times;</button>
            </div>
        </form>
    </div>

    {{-- 2. CARD UTAMA DATA PRESENSI PENGAJIAN --}}
    <div class="rkp-table-card no-flutter-mobile" data-no-flutter-mobile="true">

        {{-- Toolbar --}}
        <div class="rkp-toolbar">
            <div class="rkp-title-block">
                <div class="rkp-title-row">
                    <h2 class="rkp-title">Data Presensi Pengajian</h2>
                    <span class="rkp-count-badge" id="pjSantriCountBadge">{{ $totalSantri }} Santri</span>
                </div>
                <div class="rkp-meta-row">
                    <span class="rkp-meta-pill">{{ $selectedKelas ? $selectedKelas->nama_kelas : 'Semua Kelas' }}</span>
                    <span class="rkp-meta-dot">&bull;</span>
                    <span class="rkp-meta-text">{{ $periodeLabel ?? $monthName }}</span>
                </div>
                <div class="rkp-sesi-legend">Sesi Pengajian: Bada Subuh, Pagi 1, Pagi 2, Siang, Bada Maghrib, Malam</div>
            </div>

            <div class="rkp-actions">
                {{-- Pencarian Nama Instan (Tanpa Reload) --}}
                <div class="rkp-search-wrap">
                    <svg class="rkp-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input type="text"
                           id="pjLiveSearch"
                           value="{{ $search ?? '' }}"
                           placeholder="Cari nama atau NISN..."
                           class="rkp-search-input"
                           autocomplete="off">
                    <button type="button" id="pjSearchClear" class="rkp-search-clear" title="Hapus pencarian" style="{{ empty($search) ? 'display:none;' : 'display:flex;' }}">
                        <svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="18" y1="6" x2="6" y2="18"></line>
                            <line x1="6" y1="6" x2="18" y2="18"></line>
                        </svg>
                    </button>
                </div>

                {{-- Refresh / Reset --}}
                <a href="{{ route('rekap.pengajian.index') }}" class="rkp-btn-icon" title="Reset / Reload">
                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="23 4 23 10 17 10"></polyline>
                        <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path>
                    </svg>
                </a>

                {{-- Laporan WhatsApp --}}
                <button type="button" class="rkp-btn-wa" onclick="openWaModal()" title="Buka &amp; Salin Format Laporan WhatsApp">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor">
                        <path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0 0 12.04 2m.01 1.67c2.2 0 4.26.86 5.82 2.41 1.56 1.56 2.41 3.63 2.41 5.83s-.85 4.27-2.41 5.83c-1.55 1.55-3.62 2.41-5.82 2.41-1.5 0-2.97-.39-4.27-1.13l-.3-.17-3.17.83.85-3.09-.2-.31c-.81-1.33-1.25-2.88-1.25-4.47 0-2.2 0.86-4.27 2.42-5.83 1.56-1.55 3.63-2.41 5.82-2.41m-2.64 5.34c-.16 0-.39.06-.6.28-.2.22-.79.77-.79 1.88s.81 2.18.92 2.33c.12.16 1.57 2.4 3.82 3.37.53.23.95.37 1.28.47.54.17 1.03.15 1.42.09.43-.06 1.33-.54 1.52-1.07.19-.52.19-.97.13-1.07-.06-.09-.22-.16-.47-.28-.25-.12-1.47-.72-1.7-.81-.23-.08-.39-.12-.56.12-.17.25-.65.81-.8 1-.15.19-.3.21-.55.09-.25-.12-1.07-.39-2.04-1.25-.75-.67-1.26-1.5-1.41-1.75-.15-.25-.02-.39.11-.51.11-.11.25-.28.37-.42.12-.15.16-.25.25-.42.08-.16.04-.31-.02-.43s-.56-1.36-.77-1.86c-.2-.48-.41-.42-.56-.43h-.48z"/>
                    </svg>
                    <span>Laporan WhatsApp</span>
                </button>

                {{-- Unduh CSV --}}
                <a href="{{ route('rekap.pengajian.export', request()->query()) }}" class="rkp-btn-secondary" title="Unduh Rekap CSV">
                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                        <polyline points="7 10 12 15 17 10"></polyline>
                        <line x1="12" y1="15" x2="12" y2="3"></line>
                    </svg>
                    <span>Unduh CSV</span>
                </a>
            </div>
        </div>

        {{-- A. TAMPILAN RINGKAS MOBILE (<= 768px — Persis Rekap Sholat: Nama | Hadir | Telat | Izin | Alfa tanpa geser) --}}
        <div class="rkp-mobile-summary" id="pjMobileSummary">
            <div class="rkp-tap-hint">
                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="16" x2="12" y2="12"></line>
                    <line x1="12" y1="8" x2="12.01" y2="8"></line>
                </svg>
                <span>Ketuk nama santri untuk melihat detail kehadiran</span>
            </div>

            @if(empty($dateColumns))
                <div class="rkp-empty-banner">
                    Belum ada jurnal mengajar pengajian pada periode ini. Ketuk nama santri atau ubah periode di <strong>Filter Rekap</strong>.
                </div>
            @endif

            <div class="rkp-m-header">
                <span class="rkp-m-col-nama">Nama</span>
                <span class="rkp-m-col-num">Hadir</span>
                <span class="rkp-m-col-num">Telat</span>
                <span class="rkp-m-col-num">Izin</span>
                <span class="rkp-m-col-num">Alfa</span>
            </div>

            <div class="rkp-m-list" id="pjMobileList">
                @forelse($matrixRows as $row)
                    @php
                        $mIzinTotal = (int) ($row['total_izin_sakit'] ?? (($row['total_i'] ?? 0) + ($row['total_s'] ?? 0)));
                        $searchBlob = mb_strtolower($row['nama_lengkap'] . ' ' . ($row['nisn'] ?? '') . ' ' . ($row['kamar'] ?? ''));
                    @endphp
                    <button type="button"
                            class="rkp-m-row"
                            data-rkp-row
                            data-rkp-search="{{ $searchBlob }}"
                            onclick="openPengajianDetail({{ (int) $row['siswa_id'] }})">
                        <span class="rkp-m-name">{{ $row['nama_lengkap'] }}</span>
                        <span class="rkp-num-pill {{ $row['total_h'] > 0 ? 'is-h' : 'is-zero' }}">{{ $row['total_h'] }}</span>
                        <span class="rkp-num-pill {{ $row['total_t'] > 0 ? 'is-t' : 'is-zero' }}">{{ $row['total_t'] }}</span>
                        <span class="rkp-num-pill {{ $mIzinTotal > 0 ? 'is-i' : 'is-zero' }}">{{ $mIzinTotal }}</span>
                        <span class="rkp-num-pill {{ $row['total_a'] > 0 ? 'is-a' : 'is-zero' }}">{{ $row['total_a'] }}</span>
                    </button>
                @empty
                    <div class="rkp-empty-state">Tidak ada data santri pada kelas pengajian ini.</div>
                @endforelse
                <div class="rkp-empty-state" id="pjMobileNoMatch" style="display:none;">Tidak ada santri yang cocok dengan pencarian Anda.</div>
            </div>
        </div>

        {{-- B. TAMPILAN MATRIKS DESKTOP (> 768px — Matriks tanggal/sesi lengkap + klik nama buka detail) --}}
        <div class="rkp-desktop-matrix">
            <div class="rkp-matrix-scroll">
                @if(empty($dateColumns))
                    <div class="rkp-empty-state">
                        Belum ada absensi jurnal mengajar pengajian yang dimasukkan untuk kelas dan {{ ($rentang ?? 'harian') === 'bulanan' ? 'bulan' : 'periode' }} ini.
                    </div>
                @else
                <table class="rkp-matrix-table">
                    <thead>
                        <tr>
                            <th rowspan="2" class="th-fixed-no">NO</th>
                            <th rowspan="2" class="th-fixed-nama">NAMA SANTRI</th>
                            @foreach($dateColumns as $col)
                                <th colspan="{{ count($col['sessions']) }}" class="th-date">
                                    {{ $col['day_num'] }}
                                </th>
                            @endforeach
                            <th rowspan="2" class="th-stat th-stat-h" title="Hadir">H</th>
                            <th rowspan="2" class="th-stat th-stat-t" title="Terlambat">T</th>
                            <th rowspan="2" class="th-stat th-stat-i" title="Izin &amp; Sakit">I</th>
                            <th rowspan="2" class="th-stat th-stat-a" title="Alfa">A</th>
                            <th rowspan="2" class="th-aksi">AKSI</th>
                        </tr>
                        <tr>
                            @foreach($dateColumns as $col)
                                @foreach($col['sessions'] as $sess)
                                    <th class="th-session" title="{{ $sess['label'] }}">{{ $sess['short'] }}</th>
                                @endforeach
                            @endforeach
                        </tr>
                    </thead>
                    <tbody id="pjDesktopTbody">
                        @forelse($matrixRows as $row)
                            @php
                                $dIzinTotal = (int) ($row['total_izin_sakit'] ?? (($row['total_i'] ?? 0) + ($row['total_s'] ?? 0)));
                                $searchBlob = mb_strtolower($row['nama_lengkap'] . ' ' . ($row['nisn'] ?? '') . ' ' . ($row['kamar'] ?? ''));
                            @endphp
                            <tr data-rkp-desktop-row data-rkp-search="{{ $searchBlob }}">
                                <td class="th-fixed-no">{{ $row['no'] }}</td>
                                <td class="td-nama">
                                    <button type="button" class="rkp-name-link" onclick="openPengajianDetail({{ (int) $row['siswa_id'] }})">
                                        {{ $row['nama_lengkap'] }}
                                    </button>
                                </td>
                                @foreach($dateColumns as $dStr => $col)
                                    @foreach($col['sessions'] as $sess)
                                        @php
                                            $cellKey = "{$dStr}_{$sess['key']}";
                                            $cell = $row['cells'][$cellKey] ?? ['code' => '-', 'badge' => 'status-badge-empty'];
                                        @endphp
                                        <td><span class="{{ $cell['badge'] }}">{{ $cell['code'] }}</span></td>
                                    @endforeach
                                @endforeach
                                <td class="td-stat-h">{{ $row['total_h'] }}</td>
                                <td class="td-stat-t">{{ $row['total_t'] }}</td>
                                <td class="td-stat-i">{{ $dIzinTotal }}</td>
                                <td class="td-stat-a">{{ $row['total_a'] }}</td>
                                <td>
                                    <button type="button" class="rkp-btn-detail" onclick="openPengajianDetail({{ (int) $row['siswa_id'] }})">
                                        Detail
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="rkp-empty-state">Tidak ada data santri pada kelas pengajian ini.</td>
                            </tr>
                        @endforelse
                        <tr id="pjDesktopNoMatch" style="display:none;">
                            <td colspan="99" class="rkp-empty-state">Tidak ada santri yang cocok dengan pencarian Anda.</td>
                        </tr>
                    </tbody>
                </table>
                @endif
            </div>
        </div>
    </div>

</div>

{{-- MODAL / BOTTOM SHEET DETAIL KEHADIRAN PER SANTRI --}}
<div id="modalDetailPengajian" class="rkp-modal-backdrop" style="display:none;">
    <div class="rkp-modal-dialog">
        <div class="rkp-sheet-handle"><span></span></div>
        <div class="rkp-modal-header">
            <div>
                <h3 class="rkp-modal-title" id="pjDetailTitle">Detail Kehadiran Santri</h3>
                <div class="rkp-modal-sub" id="pjDetailSub">-</div>
            </div>
            <button type="button" class="rkp-modal-close-btn" onclick="closePengajianDetail()">&times;</button>
        </div>

        <div class="rkp-modal-body">
            <div class="rkp-detail-metrics">
                <div class="rkp-detail-metric is-h">
                    <span class="rkp-dm-label">Hadir</span>
                    <span class="rkp-dm-val" id="pjDetailH">0</span>
                </div>
                <div class="rkp-detail-metric is-t">
                    <span class="rkp-dm-label">Telat</span>
                    <span class="rkp-dm-val" id="pjDetailT">0</span>
                </div>
                <div class="rkp-detail-metric is-i">
                    <span class="rkp-dm-label">Izin / Sakit</span>
                    <span class="rkp-dm-val" id="pjDetailI">0</span>
                </div>
                <div class="rkp-detail-metric is-a">
                    <span class="rkp-dm-label">Alfa</span>
                    <span class="rkp-dm-val" id="pjDetailA">0</span>
                </div>
            </div>

            <div class="rkp-detail-list" id="pjDetailList"></div>
        </div>

        <div class="rkp-modal-footer">
            <button type="button" class="rkp-btn-secondary" onclick="closePengajianDetail()">Tutup</button>
        </div>
    </div>
</div>

{{-- MODAL LAPORAN WHATSAPP PENGAJIAN --}}
<div id="modalLaporanWA" class="rkp-modal-backdrop" style="display:none;">
    <div class="rkp-modal-dialog" style="max-width: 620px;">
        <div class="rkp-sheet-handle"><span></span></div>
        <div class="rkp-modal-header">
            <div style="display:flex; align-items:center; gap:12px;">
                <div style="width:38px; height:38px; border-radius:10px; background:#dcfce7; display:flex; align-items:center; justify-content:center; color:#16a34a; flex-shrink:0;">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor">
                        <path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0 0 12.04 2m.01 1.67c2.2 0 4.26.86 5.82 2.41 1.56 1.56 2.41 3.63 2.41 5.83s-.85 4.27-2.41 5.83c-1.55 1.55-3.62 2.41-5.82 2.41-1.5 0-2.97-.39-4.27-1.13l-.3-.17-3.17.83.85-3.09-.2-.31c-.81-1.33-1.25-2.88-1.25-4.47 0-2.2 0.86-4.27 2.42-5.83 1.56-1.55 3.63-2.41 5.82-2.41m-2.64 5.34c-.16 0-.39.06-.6.28-.2.22-.79.77-.79 1.88s.81 2.18.92 2.33c.12.16 1.57 2.4 3.82 3.37.53.23.95.37 1.28.47.54.17 1.03.15 1.42.09.43-.06 1.33-.54 1.52-1.07.19-.52.19-.97.13-1.07-.06-.09-.22-.16-.47-.28-.25-.12-1.47-.72-1.7-.81-.23-.08-.39-.12-.56.12-.17.25-.65.81-.8 1-.15.19-.3.21-.55.09-.25-.12-1.07-.39-2.04-1.25-.75-.67-1.26-1.5-1.41-1.75-.15-.25-.02-.39.11-.51.11-.11.25-.28.37-.42.12-.15.16-.25.25-.42.08-.16.04-.31-.02-.43s-.56-1.36-.77-1.86c-.2-.48-.41-.42-.56-.43h-.48z"/>
                    </svg>
                </div>
                <div>
                    <h3 class="rkp-modal-title">Preview Laporan WhatsApp</h3>
                    <div class="rkp-modal-sub">
                        Laporan absensi kelas {{ strtolower($selectedKelas ? $selectedKelas->nama_kelas : 'pengajian') }}
                    </div>
                </div>
            </div>
            <button type="button" class="rkp-modal-close-btn" onclick="closeWaModal()">&times;</button>
        </div>

        <div class="rkp-modal-body">
            <div class="rkp-wa-filters">
                <div>
                    <label class="rkp-filter-label">Pilih Tanggal Laporan</label>
                    <select id="waDateSelect" class="fi-select" onchange="renderPengajianWaPreview()">
                        @forelse($dateList as $dItem)
                            <option value="{{ $dItem['date'] }}" {{ $loop->last ? 'selected' : '' }}>
                                {{ $dItem['formatted'] }}
                            </option>
                        @empty
                            <option value="{{ $tanggal }}">{{ $periodeLabel ?? $tanggal }}</option>
                        @endforelse
                    </select>
                </div>
                <div>
                    <label class="rkp-filter-label">Filter Kamar</label>
                    <select id="waKamarSelect" class="fi-select" onchange="renderPengajianWaPreview()">
                        <option value="semua">-- Semua Kamar --</option>
                        @foreach($kamarList as $kmr)
                            <option value="{{ $kmr }}">{{ $kmr }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="rkp-filter-label">Teks Pesan WhatsApp</label>
                <textarea id="waTextarea" class="rkp-wa-textarea" spellcheck="false"></textarea>
            </div>

            <div id="copyNotif" style="display:none;margin-top:8px;padding:8px;background:#dcfce7;color:#15803d;font-size:12px;font-weight:600;border-radius:8px;text-align:center;">
                Format WhatsApp berhasil disalin ke clipboard!
            </div>
        </div>

        <div class="rkp-modal-footer" style="justify-content:space-between;">
            <span style="font-size:12px; color:var(--text-muted);">Salin atau kirim langsung ke WhatsApp.</span>
            <div style="display:flex; align-items:center; gap:8px;">
                <button type="button" class="rkp-btn-secondary" onclick="closeWaModal()">Tutup</button>
                <button type="button" class="rkp-btn-wa" onclick="copyWaText()" id="btnSalinWa">
                    <span id="btnSalinWaText">Salin Teks</span>
                </button>
                <button type="button" class="rkp-btn-secondary" onclick="openWaWeb()" title="Buka WhatsApp Web" style="color:#16a34a; border-color:#86efac;">
                    WA Web
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    window.PENGAJIAN_MATRIX_ROWS = {!! json_encode($matrixRows) !!};
    window.PENGAJIAN_DATE_LIST = {!! json_encode($dateList) !!};
    window.PENGAJIAN_DATE_COLS = {!! json_encode($dateColumns) !!};
    window.PENGAJIAN_KELAS_NAME = {!! json_encode($selectedKelas ? strtoupper($selectedKelas->nama_kelas) : 'PENGAJIAN') !!};
    window.PENGAJIAN_PERIODE_LABEL = {!! json_encode($periodeLabel ?? $monthName) !!};

    var PENGAJIAN_BY_ID = {};
    (window.PENGAJIAN_MATRIX_ROWS || []).forEach(function(r) {
        PENGAJIAN_BY_ID[String(r.siswa_id)] = r;
    });

    function togglePanelFilter() {
        var panel = document.getElementById('panelFilterRekap');
        var btnReopen = document.getElementById('btnBukaPanelFilter');
        if (!panel) return;
        if (panel.style.display === 'none') {
            panel.style.display = 'block';
            if (btnReopen) {
                btnReopen.style.display = 'none';
                btnReopen.setAttribute('aria-expanded', 'true');
            }
        } else {
            panel.style.display = 'none';
            if (btnReopen) {
                btnReopen.style.display = 'inline-flex';
                btnReopen.setAttribute('aria-expanded', 'false');
            }
        }
    }

    function escapeHtml(text) {
        if (!text) return '';
        var map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
    }

    function openPengajianDetail(siswaId) {
        var row = PENGAJIAN_BY_ID[String(siswaId)];
        var modal = document.getElementById('modalDetailPengajian');
        if (!row || !modal) return;

        if (modal.parentElement !== document.body) {
            document.body.appendChild(modal);
        }

        var izinTotal = (row.total_izin_sakit !== undefined) ? row.total_izin_sakit : ((row.total_i || 0) + (row.total_s || 0));
        document.getElementById('pjDetailTitle').textContent = row.nama_lengkap || 'Detail Santri';
        document.getElementById('pjDetailSub').textContent =
            'NISN: ' + (row.nisn || '-') + ' • Kamar: ' + (row.kamar || '-') + ' • ' + (window.PENGAJIAN_PERIODE_LABEL || '');

        document.getElementById('pjDetailH').textContent = row.total_h || 0;
        document.getElementById('pjDetailT').textContent = row.total_t || 0;
        document.getElementById('pjDetailI').textContent = izinTotal;
        document.getElementById('pjDetailA').textContent = row.total_a || 0;

        var listEl = document.getElementById('pjDetailList');
        var riwayat = row.riwayat || [];
        if (riwayat.length === 0) {
            listEl.innerHTML = '<div class="rkp-detail-empty">Belum ada catatan jurnal pengajian pada periode ini.</div>';
        } else {
            var html = '';
            riwayat.forEach(function(item) {
                var badgeCls = 'rkp-st-empty';
                if (item.code === 'H') badgeCls = 'rkp-st-h';
                else if (item.code === 'T') badgeCls = 'rkp-st-t';
                else if (item.code === 'I') badgeCls = 'rkp-st-i';
                else if (item.code === 'S') badgeCls = 'rkp-st-s';
                else if (item.code === 'A') badgeCls = 'rkp-st-a';

                html += '<div class="rkp-detail-item">' +
                    '<div class="rkp-detail-item-main">' +
                        '<div class="rkp-detail-item-title">' + escapeHtml(item.sesi || '-') + '</div>' +
                        '<div class="rkp-detail-item-meta">' + escapeHtml(item.tanggal || '') +
                            (item.materi && item.materi !== '-' ? ' • ' + escapeHtml(item.materi) : '') +
                            (item.pengajar && item.pengajar !== '-' ? ' • ' + escapeHtml(item.pengajar) : '') +
                        '</div>' +
                        (item.keterangan ? '<div class="rkp-detail-item-note">Ket: ' + escapeHtml(item.keterangan) + '</div>' : '') +
                    '</div>' +
                    '<span class="rkp-st-badge ' + badgeCls + '">' + escapeHtml(item.status || '-') + '</span>' +
                '</div>';
            });
            listEl.innerHTML = html;
        }

        modal.style.setProperty('display', 'flex', 'important');
        document.body.style.overflow = 'hidden';
    }

    function closePengajianDetail() {
        var modal = document.getElementById('modalDetailPengajian');
        if (modal) {
            modal.style.setProperty('display', 'none', 'important');
            document.body.style.overflow = '';
        }
    }

    function applyPengajianSearch(rawQuery) {
        var q = (rawQuery || '').trim().toLowerCase();
        var clearBtn = document.getElementById('pjSearchClear');
        if (clearBtn) clearBtn.style.display = q.length > 0 ? 'flex' : 'none';

        var mobileRows = document.querySelectorAll('#pjMobileList [data-rkp-row]');
        var desktopRows = document.querySelectorAll('#pjDesktopTbody [data-rkp-desktop-row]');
        var visibleMobile = 0;
        var visibleDesktop = 0;

        mobileRows.forEach(function(el) {
            var hay = el.getAttribute('data-rkp-search') || '';
            var show = !q || hay.indexOf(q) !== -1;
            el.style.display = show ? '' : 'none';
            if (show) visibleMobile++;
        });

        desktopRows.forEach(function(el) {
            var hay = el.getAttribute('data-rkp-search') || '';
            var show = !q || hay.indexOf(q) !== -1;
            el.style.display = show ? '' : 'none';
            if (show) visibleDesktop++;
        });

        var noMobile = document.getElementById('pjMobileNoMatch');
        if (noMobile) noMobile.style.display = (mobileRows.length > 0 && visibleMobile === 0) ? 'block' : 'none';

        var noDesktop = document.getElementById('pjDesktopNoMatch');
        if (noDesktop) noDesktop.style.display = (desktopRows.length > 0 && visibleDesktop === 0) ? '' : 'none';

        var badge = document.getElementById('pjSantriCountBadge');
        if (badge) {
            var count = mobileRows.length > 0 ? visibleMobile : visibleDesktop;
            badge.textContent = count + ' Santri';
        }
    }

    function renderPengajianWaPreview() {
        var dateEl = document.getElementById('waDateSelect');
        var kamarEl = document.getElementById('waKamarSelect');
        var textarea = document.getElementById('waTextarea');
        if (!textarea) return;

        var selDate = dateEl ? dateEl.value : '';
        var selKamar = kamarEl ? kamarEl.value : 'semua';

        var dateObj = null;
        if (window.PENGAJIAN_DATE_LIST) {
            for (var i = 0; i < window.PENGAJIAN_DATE_LIST.length; i++) {
                if (window.PENGAJIAN_DATE_LIST[i].date === selDate) {
                    dateObj = window.PENGAJIAN_DATE_LIST[i];
                    break;
                }
            }
            if (!dateObj && window.PENGAJIAN_DATE_LIST.length > 0) {
                dateObj = window.PENGAJIAN_DATE_LIST[window.PENGAJIAN_DATE_LIST.length - 1];
            }
        }

        var dayName = dateObj ? dateObj.day_name : 'Hari';
        var formattedDate = dateObj ? dateObj.formatted : selDate;
        var sessions = (dateObj && dateObj.sessions) ? dateObj.sessions : [];

        var targetKelas = window.PENGAJIAN_KELAS_NAME;
        if (selKamar !== 'semua') {
            targetKelas += ' (KAMAR ' + selKamar.toUpperCase() + ')';
        }

        var header = "🗓️ *LAPORAN ABSENSI KELAS " + targetKelas + "*\n" +
                     "_" + dayName + ", " + formattedDate + "_\n\n" +
                     "*Daftar Kehadiran Siswa:*";

        var filtered = (window.PENGAJIAN_MATRIX_ROWS || []).filter(function(r) {
            if (selKamar !== 'semua' && r.kamar && r.kamar.toLowerCase().indexOf(selKamar.toLowerCase()) === -1) {
                return false;
            }
            return true;
        });

        var lines = [];
        var totalHadir = 0;
        var totalTelatIzin = 0;
        var totalAlfa = 0;

        if (sessions.length === 0) {
            textarea.value = "Belum ada absensi jurnal mengajar pengajian yang dimasukkan untuk kelas dan periode ini.";
            return;
        }

        filtered.forEach(function(r, idx) {
            var emojis = [];
            var ketNotes = [];
            sessions.forEach(function(sess) {
                var cellKey = (dateObj ? dateObj.date : selDate) + '_' + sess.key;
                var cell = (r.cells && r.cells[cellKey]) ? r.cells[cellKey] : null;
                var code = cell ? cell.code : '-';
                var sessName = (sess.short || sess.label || sess.key || '').toLowerCase();
                if (code === 'H') {
                    emojis.push('✅');
                    totalHadir++;
                } else if (code === 'T') {
                    emojis.push('⚠️');
                    ketNotes.push('telat - ' + sessName);
                    totalTelatIzin++;
                } else if (code === 'I') {
                    emojis.push('✉️');
                    ketNotes.push('izin - ' + sessName);
                    totalTelatIzin++;
                } else if (code === 'S') {
                    emojis.push('🏥');
                    ketNotes.push('sakit - ' + sessName);
                    totalTelatIzin++;
                } else if (code === 'A') {
                    emojis.push('❌');
                    ketNotes.push('alpa - ' + sessName);
                    totalAlfa++;
                } else {
                    emojis.push('➖');
                }
            });
            var ketStr = ketNotes.length > 0 ? ' (' + ketNotes.join(', ') + ')' : '';
            lines.push((idx + 1) + '. ' + (r.nama_bersih || r.nama_lengkap) + ' ' + emojis.join(' ') + ketStr);
        });

        var body = lines.length > 0 ? lines.join("\n") : "Tidak ada siswa pada kelompok ini.";
        var summary = "*Ringkasan Kehadiran:*\n" +
                      "• Total Santri: " + filtered.length + " Siswa\n" +
                      "• Total Hadir: " + totalHadir + "\n" +
                      "• Total Izin/Sakit/Telat: " + totalTelatIzin + "\n" +
                      "• Total Alfa: " + totalAlfa;

        textarea.value = header + "\n\n" + body + "\n\n" + summary;
    }

    function openWaModal() {
        var modal = document.getElementById('modalLaporanWA');
        if (modal) {
            if (modal.parentElement !== document.body) document.body.appendChild(modal);
            modal.style.setProperty('display', 'flex', 'important');
            document.body.style.overflow = 'hidden';
            renderPengajianWaPreview();
        }
    }

    function closeWaModal() {
        var modal = document.getElementById('modalLaporanWA');
        if (modal) {
            modal.style.setProperty('display', 'none', 'important');
            document.body.style.overflow = '';
        }
    }

    function showPengajianCopyToast() {
        var btnText = document.getElementById('btnSalinWaText');
        if (btnText) {
            btnText.textContent = 'Tersalin! ✓';
            setTimeout(function() { btnText.textContent = 'Salin Teks'; }, 2000);
        }
        if (window.Swal) {
            Swal.fire({
                icon: 'success',
                title: 'Berhasil Disalin!',
                text: 'Format laporan WhatsApp berhasil disalin ke clipboard.',
                timer: 2000,
                showConfirmButton: false,
                toast: true,
                position: 'top-end'
            });
        } else {
            var notif = document.getElementById('copyNotif');
            if (notif) {
                notif.style.display = 'block';
                setTimeout(function() { notif.style.display = 'none'; }, 2000);
            }
        }
    }

    function copyWaText() {
        var textarea = document.getElementById('waTextarea');
        if (!textarea) return;
        textarea.select();
        textarea.setSelectionRange(0, 99999);
        var text = textarea.value;
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(showPengajianCopyToast).catch(function() {
                document.execCommand('copy');
                showPengajianCopyToast();
            });
        } else {
            document.execCommand('copy');
            showPengajianCopyToast();
        }
    }

    function openWaWeb() {
        var textarea = document.getElementById('waTextarea');
        if (!textarea) return;
        window.open('https://web.whatsapp.com/send?text=' + encodeURIComponent(textarea.value), '_blank');
    }

    window.togglePanelFilter = togglePanelFilter;
    window.openPengajianDetail = openPengajianDetail;
    window.closePengajianDetail = closePengajianDetail;
    window.openWaModal = openWaModal;
    window.closeWaModal = closeWaModal;
    window.copyWaText = copyWaText;
    window.openWaWeb = openWaWeb;
    window.renderPengajianWaPreview = renderPengajianWaPreview;

    document.addEventListener('click', function(e) {
        var mWa = document.getElementById('modalLaporanWA');
        if (mWa && e.target === mWa) closeWaModal();
        var mDet = document.getElementById('modalDetailPengajian');
        if (mDet && e.target === mDet) closePengajianDetail();
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeWaModal();
            closePengajianDetail();
        }
    });

    document.addEventListener('DOMContentLoaded', function() {
        var input = document.getElementById('pjLiveSearch');
        var clearBtn = document.getElementById('pjSearchClear');
        if (input) {
            input.addEventListener('input', function() { applyPengajianSearch(this.value); });
            if (input.value) applyPengajianSearch(input.value);
        }
        if (clearBtn && input) {
            clearBtn.addEventListener('click', function() {
                input.value = '';
                applyPengajianSearch('');
                input.focus();
            });
        }
        renderPengajianWaPreview();
    });
</script>
@endsection
