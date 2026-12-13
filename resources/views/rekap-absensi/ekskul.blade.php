@extends('layouts.app')

@section('title', 'Rekap Presensi Ekstrakurikuler')

@section('content')
@php
    $tz = config('app.timezone') ?: 'Asia/Jakarta';
    $todayStr = now()->timezone($tz)->format('Y-m-d');
    $bulanList = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    $activeFilterCount = 0;
    if (($rentang ?? 'harian') !== 'harian') $activeFilterCount++;
    if (($rentang ?? 'harian') !== 'bulanan' && !empty($tanggal) && $tanggal !== $todayStr) $activeFilterCount++;
    if ($selectedEkskul && $ekskuls->isNotEmpty() && (string) $selectedEkskul->id !== (string) $ekskuls->first()->id) $activeFilterCount++;
@endphp

<div class="rkp-page-container">

    {{-- Switcher Jenjang Yayasan (Pill Tengah Halaman) --}}
    @if(!empty($isYayasan) && isset($sekolahLembagas) && $sekolahLembagas->count() > 1)
    <div class="ui-tabs-center">
        <div class="ui-pill-tabs yayasan-switch-wrap" role="tablist" aria-label="Pindah Lembaga Rekap Ekskul">
            @foreach($sekolahLembagas as $lem)
                <a href="{{ route('rekap-absensi.ekskul', ['lembaga' => strtolower($lem->kode)]) }}"
                   class="ui-pill-tab yayasan-tab-btn {{ ($kodeLembaga ?? '') === strtolower($lem->kode) ? 'active' : '' }}">
                    {{ strtoupper($lem->singkatan ?: $lem->kode) }}
                </a>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Baris Atas: Tombol Buka Panel Filter (Tertutup Default) --}}
    <div class="rkp-top-controls">
        <button type="button"
                id="btnBukaPanelFilter"
                class="rkp-filter-reopen-btn"
                onclick="togglePanelFilterEkskul()"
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
    </div>

    {{-- 1. PANEL FILTER REKAP EKSTRAKURIKULER (Tertutup Default) --}}
    <div class="rkp-filter-card" id="panelFilterRekap" style="display:none;">
        <form action="{{ route('rekap-absensi.ekskul') }}" method="GET" id="formEkskulFilter">
            @if(!empty($isYayasan))
                <input type="hidden" name="lembaga" value="{{ $kodeLembaga }}">
            @endif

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
                    <h4 class="rkp-filter-heading">Filter Rekap Ekstrakurikuler</h4>
                </div>
                <a href="{{ route('rekap-absensi.ekskul', !empty($isYayasan) ? ['lembaga' => $kodeLembaga] : []) }}" class="rkp-filter-reset-link">Atur ulang filter &times;</a>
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
                                <option value="">Semua Bulan</option>
                                @foreach($bulanList as $num => $namaB)
                                    <option value="{{ $num }}" {{ (int) request('bulan', $bulan) === $num ? 'selected' : '' }}>{{ $namaB }}</option>
                                @endforeach
                            </select>
                            <select name="tahun" class="fi-select" style="flex:1;" onchange="this.form.submit()">
                                @for($y = date('Y') - 1; $y <= date('Y') + 1; $y++)
                                    <option value="{{ $y }}" {{ (int) request('tahun', $tahun) === $y ? 'selected' : '' }}>{{ $y }}</option>
                                @endfor
                            </select>
                        </div>
                    @endif
                </div>

                {{-- Filter Ekstrakurikuler --}}
                <div class="rkp-filter-item">
                    <label class="rkp-filter-label">Ekstrakurikuler</label>
                    <select name="ekskul_id" class="fi-select" onchange="this.form.submit()">
                        @foreach($ekskuls as $ek)
                            <option value="{{ $ek->id }}" {{ ($selectedEkskul && $selectedEkskul->id == $ek->id) ? 'selected' : '' }}>
                                {{ $ek->nama_ekskul }}{{ $ek->is_wajib ? ' (Wajib)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="rkp-filter-actions">
                <button type="submit" class="rkp-btn-primary">Terapkan Filter</button>
                <button type="button" onclick="togglePanelFilterEkskul()" class="rkp-btn-close-filter">Tutup Panel Filter &times;</button>
            </div>
        </form>
    </div>

    {{-- 2. CARD UTAMA DATA PRESENSI EKSTRAKURIKULER (Tanpa Kartu Donat; Mobile ala Rekap Sholat, Desktop Matriks) --}}
    <div class="rkp-table-card no-flutter-mobile" data-no-flutter-mobile="true">

        {{-- Toolbar --}}
        <div class="rkp-toolbar">
            <div class="rkp-title-block">
                <div class="rkp-title-row">
                    <h2 class="rkp-title">Data Presensi Ekstrakurikuler</h2>
                    <span class="rkp-count-badge" id="ekSiswaCountBadge">{{ $matriksSiswa->count() }} Siswa</span>
                </div>
                <div class="rkp-meta-row">
                    <span class="rkp-meta-pill">{{ $selectedEkskul ? $selectedEkskul->nama_ekskul : 'Belum Ada Ekskul' }}</span>
                    @if($selectedEkskul?->is_wajib)
                        <span class="rkp-meta-pill" style="background:#DCFCE7; color:#15803D; border:1px solid #BBF7D0;">Wajib</span>
                    @endif
                    <span class="rkp-meta-dot">&bull;</span>
                    <span class="rkp-meta-text">{{ $periodeLabel ?? '' }}</span>
                </div>
            </div>

            <div class="rkp-actions">
                {{-- Live Search Instan --}}
                <div class="rkp-search-wrap">
                    <svg class="rkp-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input type="text"
                           id="ekLiveSearch"
                           placeholder="Cari nama atau NISN..."
                           class="rkp-search-input"
                           autocomplete="off">
                    <button type="button" id="ekSearchClear" class="rkp-search-clear" title="Hapus pencarian" style="display:none;">
                        <svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="18" y1="6" x2="6" y2="18"></line>
                            <line x1="6" y1="6" x2="18" y2="18"></line>
                        </svg>
                    </button>
                </div>

                {{-- Refresh --}}
                <a href="{{ route('rekap-absensi.ekskul', !empty($isYayasan) ? ['lembaga' => $kodeLembaga] : []) }}" class="rkp-btn-icon" title="Reset / Reload">
                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="23 4 23 10 17 10"></polyline>
                        <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path>
                    </svg>
                </a>

                {{-- Laporan WA --}}
                @if($selectedEkskul && $matriksSiswa->isNotEmpty())
                <button type="button" class="rkp-btn-wa" onclick="openWaModal()" title="Buka &amp; Salin Format Laporan WhatsApp">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor">
                        <path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0 0 12.04 2m.01 1.67c2.2 0 4.26.86 5.82 2.41 1.56 1.56 2.41 3.63 2.41 5.83s-.85 4.27-2.41 5.83c-1.55 1.55-3.62 2.41-5.82 2.41-1.5 0-2.97-.39-4.27-1.13l-.3-.17-3.17.83.85-3.09-.2-.31c-.81-1.33-1.25-2.88-1.25-4.47 0-2.2 0.86-4.27 2.42-5.83 1.56-1.55 3.63-2.41 5.82-2.41m-2.64 5.34c-.16 0-.39.06-.6.28-.2.22-.79.77-.79 1.88s.81 2.18.92 2.33c.12.16 1.57 2.4 3.82 3.37.53.23.95.37 1.28.47.54.17 1.03.15 1.42.09.43-.06 1.33-.54 1.52-1.07.19-.52.19-.97.13-1.07-.06-.09-.22-.16-.47-.28-.25-.12-1.47-.72-1.7-.81-.23-.08-.39-.12-.56.12-.17.25-.65.81-.8 1-.15.19-.3.21-.55.09-.25-.12-1.07-.39-2.04-1.25-.75-.67-1.26-1.5-1.41-1.75-.15-.25-.02-.39.11-.51.11-.11.25-.28.37-.42.12-.15.16-.25.25-.42.08-.16.04-.31-.02-.43s-.56-1.36-.77-1.86c-.2-.48-.41-.42-.56-.43h-.48z"/>
                    </svg>
                    <span>Laporan WA</span>
                </button>
                @endif

                {{-- Input Jurnal --}}
                <a href="{{ route('sekolah.ekskul.index', !empty($isYayasan) ? ['lembaga' => $kodeLembaga] : []) }}" class="rkp-btn-primary" style="text-decoration:none;">
                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                    <span>Input Jurnal</span>
                </a>
            </div>
        </div>

        {{-- A. TAMPILAN RINGKAS MOBILE (<= 768px — Persis Rekap Sholat: Nama | Hadir | Telat | Izin | Alfa) --}}
        <div class="rkp-mobile-summary" id="ekMobileSummary">
            <div class="rkp-tap-hint">
                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="16" x2="12" y2="12"></line>
                    <line x1="12" y1="8" x2="12.01" y2="8"></line>
                </svg>
                <span>Ketuk nama siswa untuk melihat detail kehadiran</span>
            </div>

            @if($totalPertemuan === 0 && $matriksSiswa->isNotEmpty())
                <div class="rkp-empty-banner">
                    Belum ada pertemuan latihan pada periode ini. Ubah tanggal atau pilih Mingguan/Bulanan di <strong>Filter Rekap</strong>.
                </div>
            @endif

            <div class="rkp-m-header">
                <span class="rkp-m-col-nama">Nama</span>
                <span class="rkp-m-col-num">Hadir</span>
                <span class="rkp-m-col-num">Telat</span>
                <span class="rkp-m-col-num">Izin</span>
                <span class="rkp-m-col-num">Alfa</span>
            </div>

            <div class="rkp-m-list" id="ekMobileList">
                @forelse($matriksSiswa as $item)
                    @php
                        $mIzinTotal = (int) ($item['total_izin_sakit'] ?? (($item['total_i'] ?? 0) + ($item['total_s'] ?? 0)));
                        $mTelat = (int) ($item['total_t'] ?? 0);
                        $searchBlob = mb_strtolower($item['nama'] . ' ' . ($item['nisn'] ?? '') . ' ' . ($item['kelas'] ?? ''));
                    @endphp
                    <button type="button"
                            class="rkp-m-row"
                            data-rkp-row
                            data-rkp-search="{{ $searchBlob }}"
                            onclick="openEkskulDetail({{ (int) $item['id'] }})">
                        <span class="rkp-m-name">{{ $item['nama'] }}</span>
                        <span class="rkp-num-pill {{ $item['total_h'] > 0 ? 'is-h' : 'is-zero' }}">{{ $item['total_h'] }}</span>
                        <span class="rkp-num-pill {{ $mTelat > 0 ? 'is-t' : 'is-zero' }}">{{ $mTelat }}</span>
                        <span class="rkp-num-pill {{ $mIzinTotal > 0 ? 'is-i' : 'is-zero' }}">{{ $mIzinTotal }}</span>
                        <span class="rkp-num-pill {{ $item['total_a'] > 0 ? 'is-a' : 'is-zero' }}">{{ $item['total_a'] }}</span>
                    </button>
                @empty
                    <div class="rkp-empty-state">
                        <div>Belum ada anggota terdaftar di ekstrakurikuler ini.</div>
                        <a href="{{ route('plotting-ekskul.index', !empty($isYayasan) ? ['lembaga' => $kodeLembaga] : []) }}" class="rkp-btn-secondary" style="margin-top:10px; display:inline-flex;">
                            Buka Plotting Ekstrakurikuler &rarr;
                        </a>
                    </div>
                @endforelse
                <div class="rkp-empty-state" id="ekMobileNoMatch" style="display:none;">Tidak ada siswa yang cocok dengan pencarian Anda.</div>
            </div>
        </div>

        {{-- B. TAMPILAN MATRIKS DESKTOP (> 768px) --}}
        <div class="rkp-desktop-matrix">
            <div class="rkp-matrix-scroll">
                <table class="rkp-matrix-table">
                    <thead>
                        <tr>
                            <th class="th-fixed-no">NO</th>
                            <th class="th-fixed-nama">NAMA SISWA</th>
                            <th style="min-width:80px; text-align:center;">KELAS</th>
                            @forelse($jurnals as $j)
                                <th class="th-session" title="{{ $j->hari }}, {{ \Carbon\Carbon::parse($j->tanggal)->translatedFormat('d M Y') }} - Materi: {{ $j->materi }}">
                                    <div style="font-size:10px; font-weight:600; color:#64748B;">{{ substr($j->hari, 0, 3) }}</div>
                                    <div style="font-size:11.5px; font-weight:700;">{{ \Carbon\Carbon::parse($j->tanggal)->format('d/m') }}</div>
                                </th>
                            @empty
                                <th style="padding:10px 16px; font-size:11.5px; color:#64748B;">BELUM ADA PERTEMUAN</th>
                            @endforelse
                            <th class="th-stat th-stat-h" title="Hadir">H</th>
                            <th class="th-stat th-stat-t" title="Terlambat">T</th>
                            <th class="th-stat th-stat-i" title="Izin &amp; Sakit">I</th>
                            <th class="th-stat th-stat-a" title="Alfa">A</th>
                            <th style="width:74px; text-align:center; font-size:11px; font-weight:700;">% HADIR</th>
                            <th class="th-aksi">AKSI</th>
                        </tr>
                    </thead>
                    <tbody id="ekDesktopTbody">
                        @forelse($matriksSiswa as $index => $item)
                            @php
                                $dIzinTotal = (int) ($item['total_izin_sakit'] ?? (($item['total_i'] ?? 0) + ($item['total_s'] ?? 0)));
                                $dTelat = (int) ($item['total_t'] ?? 0);
                                $searchBlob = mb_strtolower($item['nama'] . ' ' . ($item['nisn'] ?? '') . ' ' . ($item['kelas'] ?? ''));
                            @endphp
                            <tr data-rkp-desktop-row data-rkp-search="{{ $searchBlob }}">
                                <td class="th-fixed-no">{{ $index + 1 }}</td>
                                <td class="td-nama">
                                    <button type="button" class="rkp-name-link" onclick="openEkskulDetail({{ (int) $item['id'] }})">
                                        {{ $item['nama'] }}
                                    </button>
                                </td>
                                <td style="text-align:center;">
                                    <span class="rkp-meta-pill">{{ $item['kelas'] }}</span>
                                </td>
                                @if($totalPertemuan > 0)
                                    @foreach($jurnals as $j)
                                        @php $st = $item['pertemuan'][$j->id] ?? null; @endphp
                                        <td>
                                            @if($st === 'hadir')
                                                <span class="status-badge-h" title="Hadir">H</span>
                                            @elseif($st === 'terlambat')
                                                <span class="status-badge-t" title="Terlambat">T</span>
                                            @elseif($st === 'sakit')
                                                <span class="status-badge-s" title="Sakit">S</span>
                                            @elseif($st === 'izin')
                                                <span class="status-badge-i" title="Izin">I</span>
                                            @elseif($st === 'alpa')
                                                <span class="status-badge-a" title="Alpa">A</span>
                                            @else
                                                <span class="status-badge-empty">-</span>
                                            @endif
                                        </td>
                                    @endforeach
                                @else
                                    <td style="text-align:center; color:#94A3B8; font-size:12px;">-</td>
                                @endif
                                <td class="td-stat-h">{{ $item['total_h'] }}</td>
                                <td class="td-stat-t">{{ $dTelat }}</td>
                                <td class="td-stat-i">{{ $dIzinTotal }}</td>
                                <td class="td-stat-a">{{ $item['total_a'] }}</td>
                                <td style="text-align:center; font-weight:700; font-size:12px; color:{{ $item['persen_hadir'] >= 75 ? '#059669' : '#DC2626' }};">
                                    {{ $item['persen_hadir'] }}%
                                </td>
                                <td>
                                    <button type="button" class="rkp-btn-detail" onclick="openEkskulDetail({{ (int) $item['id'] }})">
                                        Detail
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ 9 + max(1, $totalPertemuan) }}" class="rkp-empty-state">
                                    <div>Belum ada anggota terdaftar di ekstrakurikuler ini.</div>
                                    <a href="{{ route('plotting-ekskul.index', !empty($isYayasan) ? ['lembaga' => $kodeLembaga] : []) }}" class="rkp-btn-secondary" style="margin-top:10px; display:inline-flex;">
                                        Buka Plotting Ekstrakurikuler &rarr;
                                    </a>
                                </td>
                            </tr>
                        @endforelse
                        <tr id="ekDesktopNoMatch" style="display:none;">
                            <td colspan="99" class="rkp-empty-state">Tidak ada siswa yang cocok dengan pencarian Anda.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

{{-- MODAL / BOTTOM SHEET DETAIL KEHADIRAN PER SISWA EKSKUL --}}
<div id="modalDetailEkskul" class="rkp-modal-backdrop" style="display:none;">
    <div class="rkp-modal-dialog">
        <div class="rkp-sheet-handle"><span></span></div>
        <div class="rkp-modal-header">
            <div>
                <h3 class="rkp-modal-title" id="ekDetailTitle">Detail Kehadiran Siswa</h3>
                <div class="rkp-modal-sub" id="ekDetailSub">-</div>
            </div>
            <button type="button" class="rkp-modal-close-btn" onclick="closeEkskulDetail()">&times;</button>
        </div>

        <div class="rkp-modal-body">
            <div class="rkp-detail-metrics">
                <div class="rkp-detail-metric is-h">
                    <span class="rkp-dm-label">Hadir</span>
                    <span class="rkp-dm-val" id="ekDetailH">0</span>
                </div>
                <div class="rkp-detail-metric is-t">
                    <span class="rkp-dm-label">Telat</span>
                    <span class="rkp-dm-val" id="ekDetailT">0</span>
                </div>
                <div class="rkp-detail-metric is-i">
                    <span class="rkp-dm-label">Izin / Sakit</span>
                    <span class="rkp-dm-val" id="ekDetailI">0</span>
                </div>
                <div class="rkp-detail-metric is-a">
                    <span class="rkp-dm-label">Alfa</span>
                    <span class="rkp-dm-val" id="ekDetailA">0</span>
                </div>
            </div>

            <div class="rkp-detail-list" id="ekDetailList"></div>
        </div>

        <div class="rkp-modal-footer">
            <button type="button" class="rkp-btn-secondary" onclick="closeEkskulDetail()">Tutup</button>
        </div>
    </div>
</div>

{{-- MODAL LAPORAN WHATSAPP --}}
@if($selectedEkskul)
<div class="rkp-modal-backdrop" id="modalLaporanWA" style="display:none;">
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
                    <h3 class="rkp-modal-title">Laporan WhatsApp Presensi Ekstrakurikuler</h3>
                    <div class="rkp-modal-sub">{{ $selectedEkskul->nama_ekskul }} &bull; {{ $periodeLabel ?? '' }}</div>
                </div>
            </div>
            <button type="button" class="rkp-modal-close-btn" onclick="closeWaModal()">&times;</button>
        </div>

        <div class="rkp-modal-body">
            <div>
                <label class="rkp-filter-label">Teks Pesan WhatsApp</label>
                <textarea id="waTextarea" class="rkp-wa-textarea" spellcheck="false"></textarea>
            </div>
            <div id="copyNotif" style="display:none; padding:8px 12px; background:#dcfce7; color:#15803d; font-size:12px; font-weight:600; border-radius:8px; text-align:center;">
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
            </div>
        </div>
    </div>
</div>
@endif

<style>
.yayasan-switch-wrap {
    display: inline-flex; align-items: center; gap: 4px; background: #FFFFFF;
    border-radius: 9999px; padding: 5px; border: 1px solid #E2E8F0;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
}
html.dark-mode .yayasan-switch-wrap { background: #141C28; border-color: #263346; }
.yayasan-tab-btn {
    padding: 7px 16px; font-size: 12.5px; font-weight: 600; color: #64748B;
    text-decoration: none; border-radius: 9999px; transition: all 0.15s ease;
}
.yayasan-tab-btn:hover { color: #0F172A; background: #F1F5F9; }
html.dark-mode .yayasan-tab-btn:hover { color: #F8FAFC; background: rgba(255,255,255,0.06); }
.yayasan-tab-btn.active { background: #1D4ED8; color: #FFFFFF; box-shadow: 0 2px 6px rgba(29, 78, 216, 0.28); }
</style>

<script>
    const matriksData = @json($matriksSiswa);
    const namaEkskul = @json($selectedEkskul?->nama_ekskul ?? '');
    const pembinaEkskul = @json($selectedEkskul?->nama_pembina ?? '');
    const totalPertemuan = {{ (int) $totalPertemuan }};
    const periodeLabel = @json($periodeLabel ?? '');

    const EKSKUL_BY_ID = {};
    (matriksData || []).forEach(function(item) {
        EKSKUL_BY_ID[String(item.id)] = item;
    });

    function togglePanelFilterEkskul() {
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

    function escapeHtmlEk(text) {
        if (!text) return '';
        var map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
    }

    function openEkskulDetail(siswaId) {
        var row = EKSKUL_BY_ID[String(siswaId)];
        var modal = document.getElementById('modalDetailEkskul');
        if (!row || !modal) return;
        if (modal.parentElement !== document.body) document.body.appendChild(modal);

        var izinTotal = (row.total_izin_sakit !== undefined) ? row.total_izin_sakit : ((row.total_i || 0) + (row.total_s || 0));
        document.getElementById('ekDetailTitle').textContent = row.nama || 'Detail Siswa';
        document.getElementById('ekDetailSub').textContent =
            'Kelas: ' + (row.kelas || '-') + ' • ' + (namaEkskul || 'Ekstrakurikuler') + ' • ' + periodeLabel;
        document.getElementById('ekDetailH').textContent = row.total_h || 0;
        document.getElementById('ekDetailT').textContent = row.total_t || 0;
        document.getElementById('ekDetailI').textContent = izinTotal;
        document.getElementById('ekDetailA').textContent = row.total_a || 0;

        var listEl = document.getElementById('ekDetailList');
        var riwayat = row.riwayat || [];
        if (riwayat.length === 0) {
            listEl.innerHTML = '<div class="rkp-detail-empty">Belum ada pertemuan ekstrakurikuler pada periode ini.</div>';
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
                        '<div class="rkp-detail-item-title">' + escapeHtmlEk(item.materi || 'Pertemuan') + '</div>' +
                        '<div class="rkp-detail-item-meta">' + escapeHtmlEk(item.tanggal || '') + '</div>' +
                        (item.keterangan ? '<div class="rkp-detail-item-note">Ket: ' + escapeHtmlEk(item.keterangan) + '</div>' : '') +
                    '</div>' +
                    '<span class="rkp-st-badge ' + badgeCls + '">' + escapeHtmlEk(item.status || '-') + '</span>' +
                '</div>';
            });
            listEl.innerHTML = html;
        }

        modal.style.setProperty('display', 'flex', 'important');
        document.body.style.overflow = 'hidden';
    }

    function closeEkskulDetail() {
        var modal = document.getElementById('modalDetailEkskul');
        if (modal) {
            modal.style.setProperty('display', 'none', 'important');
            document.body.style.overflow = '';
        }
    }

    function applyEkskulSearch(rawQuery) {
        var q = (rawQuery || '').trim().toLowerCase();
        var clearBtn = document.getElementById('ekSearchClear');
        if (clearBtn) clearBtn.style.display = q.length > 0 ? 'flex' : 'none';

        var mobileRows = document.querySelectorAll('#ekMobileList [data-rkp-row]');
        var desktopRows = document.querySelectorAll('#ekDesktopTbody [data-rkp-desktop-row]');
        var visM = 0;
        var visD = 0;

        mobileRows.forEach(function(el) {
            var hay = el.getAttribute('data-rkp-search') || '';
            var show = !q || hay.indexOf(q) !== -1;
            el.style.display = show ? '' : 'none';
            if (show) visM++;
        });
        desktopRows.forEach(function(el) {
            var hay = el.getAttribute('data-rkp-search') || '';
            var show = !q || hay.indexOf(q) !== -1;
            el.style.display = show ? '' : 'none';
            if (show) visD++;
        });

        var noM = document.getElementById('ekMobileNoMatch');
        if (noM) noM.style.display = (mobileRows.length > 0 && visM === 0) ? 'block' : 'none';
        var noD = document.getElementById('ekDesktopNoMatch');
        if (noD) noD.style.display = (desktopRows.length > 0 && visD === 0) ? '' : 'none';

        var badge = document.getElementById('ekSiswaCountBadge');
        if (badge) {
            var cnt = mobileRows.length > 0 ? visM : visD;
            badge.textContent = cnt + ' Siswa';
        }
    }

    function openWaModal() {
        var modal = document.getElementById('modalLaporanWA');
        if (!modal) return;
        if (modal.parentElement !== document.body) document.body.appendChild(modal);
        renderWaText();
        modal.style.setProperty('display', 'flex', 'important');
        document.body.style.overflow = 'hidden';
    }

    function closeWaModal() {
        var modal = document.getElementById('modalLaporanWA');
        if (modal) {
            modal.style.setProperty('display', 'none', 'important');
            document.body.style.overflow = '';
        }
    }

    function renderWaText() {
        var ta = document.getElementById('waTextarea');
        if (!ta) return;
        var text = "*LAPORAN PRESENSI EKSTRAKURIKULER*\n";
        text += "*" + namaEkskul + "*\n";
        text += "Pembina: " + (pembinaEkskul || '-') + "\n";
        text += "Periode: " + periodeLabel + "\n";
        text += "Total Pertemuan: " + totalPertemuan + " kali\n";
        text += "----------------------------------------\n\n";
        text += "*DAFTAR KEHADIRAN ANGGOTA:*\n";

        (matriksData || []).forEach(function(s, idx) {
            text += (idx + 1) + ". *" + s.nama + "* (" + s.kelas + ")\n";
            text += "   Hadir: " + s.total_h + " | Sakit: " + s.total_s + " | Izin: " + s.total_i + " | Alpa: " + s.total_a + " (" + s.persen_hadir + "%)\n";
        });

        text += "\n----------------------------------------\n";
        text += "_Laporan otomatis digenerate dari Sistem SIAKAD Al-Muttaqin_";
        ta.value = text;
    }

    function showEkskulCopyToast() {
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
        var ta = document.getElementById('waTextarea');
        if (!ta) return;
        ta.select();
        ta.setSelectionRange(0, 99999);
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(ta.value).then(showEkskulCopyToast).catch(function() {
                document.execCommand('copy');
                showEkskulCopyToast();
            });
        } else {
            document.execCommand('copy');
            showEkskulCopyToast();
        }
    }

    window.togglePanelFilterEkskul = togglePanelFilterEkskul;
    window.openEkskulDetail = openEkskulDetail;
    window.closeEkskulDetail = closeEkskulDetail;
    window.openWaModal = openWaModal;
    window.closeWaModal = closeWaModal;
    window.copyWaText = copyWaText;

    document.addEventListener('click', function(e) {
        var mDet = document.getElementById('modalDetailEkskul');
        if (mDet && e.target === mDet) closeEkskulDetail();
        var mWa = document.getElementById('modalLaporanWA');
        if (mWa && e.target === mWa) closeWaModal();
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeEkskulDetail();
            closeWaModal();
        }
    });

    document.addEventListener('DOMContentLoaded', function() {
        var input = document.getElementById('ekLiveSearch');
        var clearBtn = document.getElementById('ekSearchClear');
        if (input) {
            input.addEventListener('input', function() { applyEkskulSearch(this.value); });
        }
        if (clearBtn && input) {
            clearBtn.addEventListener('click', function() {
                input.value = '';
                applyEkskulSearch('');
                input.focus();
            });
        }
    });
</script>
@endsection
