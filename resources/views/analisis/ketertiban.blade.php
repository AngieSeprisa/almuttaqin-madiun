@extends('layouts.app')

@section('title', 'Analisis Ketertiban Siswa')

@php
    $exportQuery = array_filter([
        'jenjang'    => $filters['jenjang'] ?? null,
        'periode'    => $filters['periode'] ?? null,
        'start_date' => $filters['start_date'] ?? null,
        'end_date'   => $filters['end_date'] ?? null,
        'kelas'      => $filters['kelas'] ?? null,
        'kamar'      => $filters['kamar'] ?? null,
        'gender'     => $filters['gender'] ?? null,
        'search'     => $filters['search'] ?? null,
    ], fn ($v) => $v !== null && $v !== '');

    $formatPoin = static function (int $p): string {
        return $p > 0 ? '+' . $p : (string) $p;
    };

    $poinClass = static function (int $p): string {
        if ($p > 0) return 'kt-poin-pos';
        if ($p < 0) return 'kt-poin-neg';
        return 'kt-poin-zero';
    };

    // Ringkas label tab yang panjang (mis. "RA AL MUTTAQIN KOTA MADIUN" -> "RA Kota Madiun")
    $shortTabLabel = static function (string $label): string {
        $clean = trim(preg_replace('/\s+/', ' ', $label));
        if (mb_strlen($clean) <= 14) {
            return $clean;
        }
        $short = preg_replace('/\bAL[\s\-]*MUTTAQIN\b/iu', '', $clean);
        $short = trim(preg_replace('/\s+/', ' ', (string) $short));
        if ($short === '') {
            return $clean;
        }
        // Rapikan huruf kapital berlebih tapi jaga akronim jenjang tetap kapital
        $titled = ucwords(mb_strtolower($short, 'UTF-8'));
        $titled = preg_replace_callback('/\b(Ra|Tk|Sd|Sdit|Mi|Smp|Mts|Sma|Smk|Ma|It)\b/u', fn ($m) => strtoupper($m[1]), $titled);
        return trim($titled);
    };

    // Inisial avatar 2 huruf untuk siswa
    $studentInitials = static function (string $name): string {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $first = mb_substr($parts[0] ?? 'S', 0, 1);
        $second = isset($parts[1]) ? mb_substr($parts[1], 0, 1) : mb_substr($parts[0] ?? '', 1, 1);
        return strtoupper($first . $second);
    };

    $hasExtraFilter = ($filters['kelas'] ?? '') !== ''
        || ($filters['kamar'] ?? '') !== ''
        || ($filters['gender'] ?? '') !== ''
        || ($filters['search'] ?? '') !== ''
        || ($filters['periode'] ?? 'bulan_ini') !== 'bulan_ini';
@endphp

@section('header-actions')
<div class="kt-header-actions">
    <a href="{{ route('analisis.ketertiban.export-excel', $exportQuery) }}" class="kt-btn-excel" title="Unduh Klasemen dalam format Excel (.xlsx)">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
            <polyline points="7 10 12 15 17 10"></polyline>
            <line x1="12" y1="15" x2="12" y2="3"></line>
        </svg>
        <span>Excel</span>
    </a>
    <a href="{{ route('analisis.ketertiban.cetak', $exportQuery) }}" target="_blank" class="kt-btn-pdf" title="Buka Pratinjau Cetak PDF A4 Berkop Resmi">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="6 9 6 2 18 2 18 9"></polyline>
            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
            <rect x="6" y="14" width="12" height="8"></rect>
        </svg>
        <span>Cetak PDF</span>
    </a>
</div>
@endsection

@section('content')
<div class="kt-container">

    {{-- 1. Panel Kontrol Terpadu: Jenjang + Periode + Filter + Info Skema --}}
    <div class="kt-control-panel">

        {{-- Baris A: Pill Tab Jenjang/Lembaga (rapih tanpa scrollbar kasar) + Badge Periode --}}
        <div class="kt-panel-top">
            <div class="kt-jenjang-tabs" role="tablist" aria-label="Pilih Jenjang Lembaga">
                @foreach($tabs as $tab)
                    @php
                        $isActiveTab = $tab['key'] === $activeTab['key'];
                        $tabUrl = route('analisis.ketertiban.index', array_merge($exportQuery, [
                            'jenjang' => $tab['key'],
                            'kelas'   => null,
                            'kamar'   => null,
                        ]));
                        $displayTabLabel = $shortTabLabel($tab['label']);
                    @endphp
                    @if($isLockedRoom)
                        <div class="kt-jenjang-pill active is-locked" role="tab" aria-selected="true" title="{{ $tab['lembaga_nama'] }}">
                            <span class="kt-pill-dot"></span>
                            <span>{{ $displayTabLabel }}</span>
                        </div>
                    @else
                        <a href="{{ $tabUrl }}"
                           class="kt-jenjang-pill {{ $isActiveTab ? 'active' : '' }}"
                           role="tab"
                           aria-selected="{{ $isActiveTab ? 'true' : 'false' }}"
                           title="{{ $tab['lembaga_nama'] }}">
                            @if($isActiveTab)<span class="kt-pill-dot"></span>@endif
                            <span>{{ $displayTabLabel }}</span>
                        </a>
                    @endif
                @endforeach
            </div>

            <div class="kt-period-badge" title="Rentang tanggal aktif">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
                <span>{{ $period['label'] }}</span>
            </div>
        </div>

        {{-- Baris B: Toolbar Filter 1 Baris (Periode + Dropdown + Pencarian) --}}
        <form action="{{ route('analisis.ketertiban.index') }}" method="GET" id="ktFilterForm" class="kt-filter-form">
            <input type="hidden" name="jenjang" value="{{ $activeTab['key'] }}">
            <input type="hidden" name="periode" id="ktPeriodeInput" value="{{ $filters['periode'] }}">

            <div class="kt-toolbar-row">
                {{-- Segmented Period Control --}}
                <div class="kt-period-pills" role="group" aria-label="Pilih Periode">
                    @foreach([
                        'minggu_ini' => 'Minggu',
                        'bulan_ini'  => 'Bulan Ini',
                        'semester'   => 'Semester',
                        'kustom'     => 'Kustom',
                    ] as $pKey => $pLabel)
                        <button type="button"
                                class="kt-period-pill {{ $filters['periode'] === $pKey ? 'active' : '' }}"
                                onclick="selectKtPeriod('{{ $pKey }}', this)">
                            {{ $pLabel }}
                        </button>
                    @endforeach
                </div>

                {{-- Filter Dropdowns (dibungkus container agar .fi-select-wrap tetap kompak 1 baris!) --}}
                <div class="kt-toolbar-filters">
                    @if(!empty($kelasOptions))
                    <div class="kt-select-box kt-select-kelas">
                        <select name="kelas" class="form-select" onchange="this.form.submit()" aria-label="Filter Kelas">
                            <option value="">Semua Kelas</option>
                            @foreach($kelasOptions as $kls)
                                <option value="{{ $kls }}" {{ $filters['kelas'] === $kls ? 'selected' : '' }}>
                                    Kelas {{ \App\Http\Controllers\PlottingKelasController::toRomanDisplay($kls) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @endif

                    @if(!empty($kamarOptions))
                    <div class="kt-select-box kt-select-kamar">
                        <select name="kamar" class="form-select" onchange="this.form.submit()" aria-label="Filter Kamar">
                            <option value="">Semua Kamar</option>
                            @foreach($kamarOptions as $kmr)
                                <option value="{{ $kmr }}" {{ $filters['kamar'] === $kmr ? 'selected' : '' }}>
                                    {{ $kmr }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @endif

                    <div class="kt-select-box kt-select-gender">
                        <select name="gender" class="form-select" onchange="this.form.submit()" aria-label="Filter Putra/Putri">
                            <option value="">Putra &amp; Putri</option>
                            <option value="L" {{ $filters['gender'] === 'L' ? 'selected' : '' }}>Putra (L)</option>
                            <option value="P" {{ $filters['gender'] === 'P' ? 'selected' : '' }}>Putri (P)</option>
                        </select>
                    </div>

                    <div class="kt-search-box">
                        <svg class="kt-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input type="text"
                               name="search"
                               value="{{ $filters['search'] }}"
                               class="kt-search-input"
                               placeholder="Cari nama / NISN...">
                        @if($filters['search'] !== '')
                            <button type="button" class="kt-search-clear" onclick="clearKtSearch()" title="Hapus pencarian">&times;</button>
                        @endif
                    </div>

                    @if($hasExtraFilter)
                    <a href="{{ route('analisis.ketertiban.index', ['jenjang' => $activeTab['key']]) }}" class="kt-reset-link" title="Reset semua filter">
                        Reset
                    </a>
                    @endif
                </div>
            </div>

            {{-- Rentang Tanggal Kustom (muncul saat tab Kustom dipilih) --}}
            <div class="kt-custom-dates" id="ktCustomDatesWrap" style="{{ $filters['periode'] === 'kustom' ? 'display:flex;' : 'display:none;' }}">
                <span class="kt-custom-label">Rentang Tanggal:</span>
                <input type="date" name="start_date" id="ktStartDate" value="{{ $filters['start_date'] }}" class="form-control kt-date-input" aria-label="Tanggal Mulai">
                <span class="kt-date-sep">s.d.</span>
                <input type="date" name="end_date" id="ktEndDate" value="{{ $filters['end_date'] }}" class="form-control kt-date-input" aria-label="Tanggal Selesai">
                <button type="submit" class="btn btn-primary btn-sm kt-apply-date-btn">Terapkan</button>
            </div>
        </form>

        {{-- Baris C: Footer Meta Halus (Komponen Aktif + Legenda Poin menyatu rapi) --}}
        <div class="kt-panel-meta">
            <div class="kt-meta-left">
                <span class="kt-meta-tag">{{ $shortTabLabel($activeTab['label']) }}</span>
                <span class="kt-meta-text">
                    <strong>{{ $componentLabel }}</strong>
                    @if(!empty($components['sholat']))
                        · {{ $stats['slot_sholat_aktif'] }} sesi sholat aktif
                    @endif
                    @if(!empty($components['sekolah']))
                        · {{ $stats['jurnal_sekolah_terisi'] }} jurnal sekolah
                    @endif
                    @if(!empty($components['pengajian']))
                        · {{ $stats['jurnal_pengajian_terisi'] }} jurnal mengaji
                    @endif
                </span>
            </div>
            <div class="kt-formula-inline">
                <span class="kt-f-dot dot-h"></span><span>Hadir <b>+1</b></span>
                <span class="kt-f-dot dot-t"></span><span>Telat <b>0</b></span>
                <span class="kt-f-dot dot-i"></span><span>Izin/Sakit/Haid <b>0</b></span>
                <span class="kt-f-dot dot-a"></span><span>Alpha <b>-1</b></span>
            </div>
        </div>
    </div>

    {{-- 2. Ringkasan Statistik (4 KPI Cards Elegan) --}}
    <div class="kt-kpi-grid">
        <div class="kt-kpi-card">
            <div class="kt-kpi-top">
                <span class="kt-kpi-label">Siswa Dievaluasi</span>
                <span class="kt-kpi-icon icon-blue">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                    </svg>
                </span>
            </div>
            <div class="kt-kpi-value">{{ number_format($stats['total_siswa']) }}</div>
            <div class="kt-kpi-sub">Jenjang {{ $shortTabLabel($activeTab['label']) }}</div>
        </div>

        <div class="kt-kpi-card">
            <div class="kt-kpi-top">
                <span class="kt-kpi-label">Rata-Rata Poin</span>
                <span class="kt-kpi-icon icon-emerald">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="23 6 13.5 15.5 8.5 10.5 1 18"></polyline>
                        <polyline points="17 6 23 6 23 12"></polyline>
                    </svg>
                </span>
            </div>
            <div class="kt-kpi-value {{ $stats['rata_rata_poin'] > 0 ? 'kt-poin-pos' : ($stats['rata_rata_poin'] < 0 ? 'kt-poin-neg' : '') }}">
                {{ $stats['rata_rata_poin'] > 0 ? '+' . $stats['rata_rata_poin'] : $stats['rata_rata_poin'] }}
            </div>
            <div class="kt-kpi-sub">Ketepatan hadir {{ $stats['tingkat_hadir_persen'] }}%</div>
        </div>

        <div class="kt-kpi-card">
            <div class="kt-kpi-top">
                <span class="kt-kpi-label">Poin Tertinggi</span>
                <span class="kt-kpi-icon icon-amber">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="8" r="7"></circle>
                        <polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"></polyline>
                    </svg>
                </span>
            </div>
            <div class="kt-kpi-value kt-poin-pos">{{ $formatPoin((int) $stats['poin_tertinggi']) }}</div>
            <div class="kt-kpi-sub kt-truncate" title="{{ !empty($podiumTop3[0]) ? $podiumTop3[0]['nama_bersih'] : '' }}">
                {{ !empty($podiumTop3[0]) ? $podiumTop3[0]['nama_bersih'] : 'Belum ada catatan' }}
            </div>
        </div>

        <div class="kt-kpi-card">
            <div class="kt-kpi-top">
                <span class="kt-kpi-label">Perlu Pembinaan</span>
                <span class="kt-kpi-icon icon-rose">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                        <line x1="12" y1="9" x2="12" y2="13"></line>
                        <line x1="12" y1="17" x2="12.01" y2="17"></line>
                    </svg>
                </span>
            </div>
            <div class="kt-kpi-value {{ $stats['jumlah_perlu_pembinaan'] > 0 ? 'kt-poin-neg' : '' }}">
                {{ number_format($stats['jumlah_perlu_pembinaan']) }}
            </div>
            <div class="kt-kpi-sub">{{ number_format($stats['total_alpa']) }} total catatan Alpha (-1)</div>
        </div>
    </div>

    {{-- 3. Sorotan: Podium Top 3 & Daftar Perlu Pembinaan --}}
    <div class="kt-spotlight-grid">

        {{-- Podium Top 3 --}}
        <div class="kt-card kt-spotlight-card">
            <div class="kt-section-head">
                <div>
                    <h2 class="kt-section-title">Podium Top 3 Tertertib</h2>
                    <p class="kt-section-sub">Peraih akumulasi poin ketertiban tertinggi · {{ $shortTabLabel($activeTab['label']) }}</p>
                </div>
                <span class="kt-head-pill pill-gold">Top 3</span>
            </div>

            @if(!empty($podiumTop3))
                @php
                    $podiumDisplay = [];
                    if (isset($podiumTop3[1])) $podiumDisplay[] = ['rank' => 2, 'item' => $podiumTop3[1]];
                    if (isset($podiumTop3[0])) $podiumDisplay[] = ['rank' => 1, 'item' => $podiumTop3[0]];
                    if (isset($podiumTop3[2])) $podiumDisplay[] = ['rank' => 3, 'item' => $podiumTop3[2]];
                @endphp
                <div class="kt-podium-stage">
                    @foreach($podiumDisplay as $slot)
                        @php
                            $rk = $slot['rank'];
                            $it = $slot['item'];
                            $subMeta = $activeTab['key'] === 'reguler'
                                ? ($it['kamar'] !== '-' ? $it['kamar'] : 'Reguler')
                                : ($it['kelas'] !== '-' ? 'Kelas ' . \App\Http\Controllers\PlottingKelasController::toRomanDisplay($it['kelas']) : $it['jenjang']);
                        @endphp
                        <button type="button"
                                class="kt-podium-item rank-{{ $rk }}"
                                onclick="openKtDetailModal({{ $it['siswa_id'] }}, {{ $it['peringkat'] }})">
                            <div class="kt-podium-medal medal-{{ $rk }}">
                                @if($rk === 1)
                                    <svg viewBox="0 0 24 24" fill="currentColor"><path d="M5 16L3 5l5.5 5L12 4l3.5 6L21 5l-2 11H5zm14 3c0 .6-.4 1-1 1H6c-.6 0-1-.4-1-1v-1h14v1z"/></svg>
                                @else
                                    <span>#{{ $rk }}</span>
                                @endif
                            </div>
                            <div class="kt-podium-name" title="{{ $it['nama_bersih'] }}">{{ $it['nama_bersih'] }}</div>
                            <div class="kt-podium-meta">{{ $subMeta }}</div>
                            <div class="kt-podium-score-pill {{ $poinClass($it['total_poin']) }}">
                                {{ $formatPoin($it['total_poin']) }} <span>poin</span>
                            </div>
                            <div class="kt-podium-mini">
                                H:{{ $it['total_hadir'] }} · T:{{ $it['total_terlambat'] }} · A:{{ $it['total_alpa'] }}
                            </div>
                        </button>
                    @endforeach
                </div>
            @else
                <div class="kt-empty-mini">Belum ada siswa aktif pada filter ini.</div>
            @endif
        </div>

        {{-- Daftar Perlu Pembinaan --}}
        <div class="kt-card kt-spotlight-card">
            <div class="kt-section-head">
                <div>
                    <h2 class="kt-section-title">Perlu Pembinaan</h2>
                    <p class="kt-section-sub">Prioritas perhatian berdasarkan poin terendah &amp; alpha terbanyak</p>
                </div>
                <span class="kt-head-pill pill-rose">Prioritas</span>
            </div>

            @if(!empty($perluPembinaan))
                <div class="kt-pembinaan-list">
                    @foreach($perluPembinaan as $pb)
                        @php
                            $pbMeta = $activeTab['key'] === 'reguler'
                                ? ($pb['kamar'] !== '-' ? $pb['kamar'] : 'Reguler')
                                : trim(($pb['kelas'] !== '-' ? 'Kelas ' . \App\Http\Controllers\PlottingKelasController::toRomanDisplay($pb['kelas']) : '') . ($pb['kamar'] !== '-' ? ' · ' . $pb['kamar'] : ''));
                        @endphp
                        <button type="button"
                                class="kt-pembinaan-row"
                                onclick="openKtDetailModal({{ $pb['siswa_id'] }}, {{ $pb['peringkat'] }})">
                            <div class="kt-pembinaan-rank">#{{ $pb['peringkat'] }}</div>
                            <div class="kt-pembinaan-info">
                                <div class="kt-pembinaan-name">{{ $pb['nama_bersih'] }}</div>
                                <div class="kt-pembinaan-meta">{{ $pbMeta ?: $pb['jenjang'] }}</div>
                            </div>
                            <div class="kt-pembinaan-right">
                                <span class="kt-pembinaan-poin {{ $poinClass($pb['total_poin']) }}">{{ $formatPoin($pb['total_poin']) }}</span>
                                <span class="kt-pembinaan-alpha">{{ $pb['total_alpa'] }} Alpha</span>
                            </div>
                            <svg class="kt-row-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="9 18 15 12 9 6"></polyline>
                            </svg>
                        </button>
                    @endforeach
                </div>
            @else
                <div class="kt-empty-positive">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                    <span>Alhamdulillah, tidak ada siswa yang tercatat Alpha pada periode ini.</span>
                </div>
            @endif
        </div>
    </div>

    {{-- 4. Klasemen Lengkap (Desktop Table + Mobile Flutter Cards) --}}
    <div class="kt-card kt-klasemen-card">
        <div class="kt-klasemen-header">
            <div>
                <h2 class="kt-section-title">Klasemen Ketertiban Siswa — {{ $shortTabLabel($activeTab['label']) }}</h2>
                <p class="kt-section-sub">
                    Urutan: Total Poin tertinggi → Alpha paling sedikit → Hadir terbanyak. Klik baris siswa untuk detail riwayat.
                </p>
            </div>
            <span class="kt-count-badge">{{ count($rows) }} Siswa</span>
        </div>

        {{-- A. Tampilan Desktop Table --}}
        <div class="kt-desktop-table-wrap">
            <div class="kt-table-scroll">
                <table class="kt-table no-fi-enhance">
                    <thead>
                        <tr>
                            <th style="width:64px; text-align:center;">Rank</th>
                            <th style="min-width:220px;">Siswa</th>
                            @if(!empty($components['sholat']))
                                <th style="width:105px; text-align:center;">Sholat</th>
                            @endif
                            @if(!empty($components['sekolah']))
                                <th style="width:105px; text-align:center;">Sekolah</th>
                            @endif
                            @if(!empty($components['pengajian']))
                                <th style="width:105px; text-align:center;">Pengajian</th>
                            @endif
                            <th style="width:205px; text-align:center;">H · T · I · A</th>
                            <th style="width:118px; text-align:center;">Total Poin</th>
                            <th style="width:136px; text-align:center;">Predikat</th>
                            <th style="width:46px; text-align:center;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $row)
                            @php
                                $rk = $row['peringkat'];
                                $rowSub = [];
                                if ($activeTab['key'] !== 'reguler' && $row['kelas'] !== '-') {
                                    $rowSub[] = 'Kelas ' . \App\Http\Controllers\PlottingKelasController::toRomanDisplay($row['kelas']);
                                }
                                if ($row['kamar'] !== '-') {
                                    $rowSub[] = $row['kamar'];
                                }
                                if ($row['nisn'] !== '-') {
                                    $rowSub[] = $row['nisn'];
                                }
                            @endphp
                            <tr class="kt-clickable-row {{ $rk <= 3 && $row['total_sesi'] > 0 ? 'is-top3' : '' }}"
                                onclick="openKtDetailModal({{ $row['siswa_id'] }}, {{ $rk }})">
                                <td style="text-align:center;">
                                    <span class="kt-rank-badge {{ $rk === 1 ? 'rk-1' : ($rk === 2 ? 'rk-2' : ($rk === 3 ? 'rk-3' : 'rk-n')) }}">
                                        {{ $rk }}
                                    </span>
                                </td>
                                <td>
                                    <div class="kt-student-cell">
                                        <span class="kt-avatar {{ $rk <= 3 && $row['total_sesi'] > 0 ? 'av-top' : ($row['total_poin'] < 0 ? 'av-neg' : 'av-std') }}">
                                            {{ $studentInitials($row['nama_bersih']) }}
                                        </span>
                                        <div class="kt-student-meta-wrap">
                                            <div class="kt-student-name">{{ $row['nama_bersih'] }}</div>
                                            <div class="kt-student-sub">{{ implode(' · ', $rowSub) ?: $row['jenjang'] }}</div>
                                        </div>
                                    </div>
                                </td>

                                @if(!empty($components['sholat']))
                                <td style="text-align:center;">
                                    <div class="kt-comp-poin {{ $poinClass($row['poin_sholat']) }}">{{ $formatPoin($row['poin_sholat']) }}</div>
                                    <div class="kt-comp-sub">H:{{ $row['sholat']['h'] }} · A:{{ $row['sholat']['a'] }}</div>
                                </td>
                                @endif

                                @if(!empty($components['sekolah']))
                                <td style="text-align:center;">
                                    <div class="kt-comp-poin {{ $poinClass($row['poin_sekolah']) }}">{{ $formatPoin($row['poin_sekolah']) }}</div>
                                    <div class="kt-comp-sub">H:{{ $row['sekolah']['h'] }} · A:{{ $row['sekolah']['a'] }}</div>
                                </td>
                                @endif

                                @if(!empty($components['pengajian']))
                                <td style="text-align:center;">
                                    <div class="kt-comp-poin {{ $poinClass($row['poin_pengajian']) }}">{{ $formatPoin($row['poin_pengajian']) }}</div>
                                    <div class="kt-comp-sub">H:{{ $row['pengajian']['h'] }} · A:{{ $row['pengajian']['a'] }}</div>
                                </td>
                                @endif

                                <td style="text-align:center;">
                                    <div class="kt-htia-group">
                                        <span class="kt-mini-pill mp-h" title="Hadir (+1)">H {{ $row['total_hadir'] }}</span>
                                        <span class="kt-mini-pill mp-t" title="Terlambat (0)">T {{ $row['total_terlambat'] }}</span>
                                        <span class="kt-mini-pill mp-i" title="Izin/Sakit/Haid (0)">I {{ $row['total_izin'] }}</span>
                                        <span class="kt-mini-pill mp-a" title="Alpha (-1)">A {{ $row['total_alpa'] }}</span>
                                    </div>
                                </td>

                                <td style="text-align:center;">
                                    <div class="kt-total-pill {{ $row['total_poin'] > 0 ? 'tp-pos' : ($row['total_poin'] < 0 ? 'tp-neg' : 'tp-zero') }}">
                                        {{ $formatPoin($row['total_poin']) }}
                                    </div>
                                    <div class="kt-mini-bar" title="Ketepatan hadir {{ $row['tingkat_ketertiban'] }}%">
                                        <div class="kt-mini-bar-fill {{ $row['tingkat_ketertiban'] >= 75 ? 'bf-good' : ($row['tingkat_ketertiban'] >= 50 ? 'bf-mid' : 'bf-low') }}"
                                             style="width: {{ min(100, max(0, $row['tingkat_ketertiban'])) }}%;"></div>
                                    </div>
                                    <div class="kt-pct-sub">{{ $row['tingkat_ketertiban'] }}%</div>
                                </td>

                                <td style="text-align:center;">
                                    <span class="kt-predikat-badge badge-{{ $row['predikat_badge'] }}">
                                        {{ $row['predikat'] }}
                                    </span>
                                </td>

                                <td style="text-align:center;">
                                    <button type="button"
                                            class="kt-detail-icon-btn"
                                            onclick="event.stopPropagation(); openKtDetailModal({{ $row['siswa_id'] }}, {{ $rk }})"
                                            title="Lihat Riwayat Poin">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="9 18 15 12 9 6"></polyline>
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="kt-empty-table">
                                    Tidak ada data siswa yang sesuai dengan filter saat ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- B. Tampilan Mobile Flutter Cards --}}
        <div class="kt-mobile-card-list">
            @forelse($rows as $row)
                @php
                    $rk = $row['peringkat'];
                    $mMeta = [];
                    if ($activeTab['key'] !== 'reguler' && $row['kelas'] !== '-') {
                        $mMeta[] = 'Kelas ' . \App\Http\Controllers\PlottingKelasController::toRomanDisplay($row['kelas']);
                    }
                    if ($row['kamar'] !== '-') {
                        $mMeta[] = $row['kamar'];
                    }
                @endphp
                <div class="kt-m-card {{ $rk <= 3 && $row['total_sesi'] > 0 ? 'is-top3' : '' }}"
                     onclick="openKtDetailModal({{ $row['siswa_id'] }}, {{ $rk }})">
                    <div class="kt-m-top">
                        <span class="kt-rank-badge {{ $rk === 1 ? 'rk-1' : ($rk === 2 ? 'rk-2' : ($rk === 3 ? 'rk-3' : 'rk-n')) }}">
                            {{ $rk }}
                        </span>
                        <div class="kt-m-ident">
                            <div class="kt-m-name">{{ $row['nama_bersih'] }}</div>
                            <div class="kt-m-sub">{{ implode(' · ', $mMeta) ?: $row['jenjang'] }}</div>
                        </div>
                        <div class="kt-m-score-box">
                            <div class="kt-m-score {{ $poinClass($row['total_poin']) }}">{{ $formatPoin($row['total_poin']) }}</div>
                            <div class="kt-m-score-lbl">poin</div>
                        </div>
                    </div>

                    <div class="kt-m-chips">
                        @if(!empty($components['sholat']))
                            <span class="kt-m-comp">Sholat <strong class="{{ $poinClass($row['poin_sholat']) }}">{{ $formatPoin($row['poin_sholat']) }}</strong></span>
                        @endif
                        @if(!empty($components['sekolah']))
                            <span class="kt-m-comp">Sekolah <strong class="{{ $poinClass($row['poin_sekolah']) }}">{{ $formatPoin($row['poin_sekolah']) }}</strong></span>
                        @endif
                        @if(!empty($components['pengajian']))
                            <span class="kt-m-comp">Pengajian <strong class="{{ $poinClass($row['poin_pengajian']) }}">{{ $formatPoin($row['poin_pengajian']) }}</strong></span>
                        @endif
                    </div>

                    <div class="kt-m-bottom">
                        <div class="kt-htia-group">
                            <span class="kt-mini-pill mp-h">H {{ $row['total_hadir'] }}</span>
                            <span class="kt-mini-pill mp-t">T {{ $row['total_terlambat'] }}</span>
                            <span class="kt-mini-pill mp-i">I {{ $row['total_izin'] }}</span>
                            <span class="kt-mini-pill mp-a">A {{ $row['total_alpa'] }}</span>
                        </div>
                        <span class="kt-predikat-badge badge-{{ $row['predikat_badge'] }}">{{ $row['predikat'] }}</span>
                    </div>
                </div>
            @empty
                <div class="kt-empty-mini">Tidak ada data siswa yang sesuai dengan filter saat ini.</div>
            @endforelse
        </div>
    </div>

</div>

{{-- Modal Detail Riwayat Poin Siswa --}}
<div id="ktDetailModal" class="kt-modal-backdrop" style="display:none;" role="dialog" aria-modal="true" aria-labelledby="ktModalTitle">
    <div class="kt-modal-dialog">
        <div class="kt-modal-header">
            <div class="kt-modal-head-left">
                <div class="kt-modal-rank-circle" id="ktModalRank">#1</div>
                <div>
                    <h3 class="kt-modal-title" id="ktModalTitle">Memuat...</h3>
                    <p class="kt-modal-subtitle" id="ktModalSubtitle">-</p>
                </div>
            </div>
            <button type="button" class="kt-modal-close" onclick="closeKtDetailModal()" aria-label="Tutup">&times;</button>
        </div>

        <div class="kt-modal-body" id="ktModalBody">
            <div class="kt-modal-loading">
                <span class="kt-spinner"></span>
                <span>Memuat riwayat poin siswa...</span>
            </div>
        </div>

        <div class="kt-modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeKtDetailModal()">Tutup</button>
        </div>
    </div>
</div>

@push('styles')
<style>
.kt-container {
    display: flex;
    flex-direction: column;
    gap: 14px;
    width: 100%;
    font-variant-numeric: tabular-nums;
}

/* Header Action Buttons */
.kt-header-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}
.kt-btn-excel, .kt-btn-pdf {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    height: 36px;
    padding: 0 13px;
    border-radius: 10px;
    font-size: 12.5px;
    font-weight: 700;
    text-decoration: none !important;
    transition: all 0.15s ease;
    white-space: nowrap;
}
.kt-btn-excel svg, .kt-btn-pdf svg { width: 15px; height: 15px; flex-shrink: 0; }
.kt-btn-excel {
    background: #ecfdf5;
    color: #047857;
    border: 1px solid #a7f3d0;
}
.kt-btn-excel:hover { background: #059669; color: #ffffff; border-color: #059669; }
.kt-btn-pdf {
    background: #2563eb;
    color: #ffffff;
    border: 1px solid #2563eb;
    box-shadow: 0 2px 6px rgba(37, 99, 235, 0.22);
}
.kt-btn-pdf:hover { background: #1d4ed8; color: #ffffff; }
.dark-mode .kt-btn-excel { background: rgba(16, 185, 129, 0.16); color: #34d399; border-color: rgba(16, 185, 129, 0.35); }

/* Unified Base Card */
.kt-card, .kt-control-panel {
    background: var(--bg-card, #ffffff);
    border: 1px solid var(--border-light, #e2e8f0);
    border-radius: 16px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
}
.dark-mode .kt-card, .dark-mode .kt-control-panel {
    background: #141c28;
    border-color: #263449;
}

/* =========================================================================
   1. UNIFIED CONTROL PANEL (Jenjang + Periode + Filters + Meta)
   ========================================================================= */
.kt-control-panel {
    display: flex;
    flex-direction: column;
    overflow: hidden;
}
.kt-panel-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 12px 16px;
    border-bottom: 1px solid var(--border-light, #edf2f7);
    flex-wrap: wrap;
}
.dark-mode .kt-panel-top { border-bottom-color: #1e293b; }

.kt-jenjang-tabs {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
    flex: 1 1 auto;
}
.kt-jenjang-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 13px;
    border-radius: 999px;
    font-size: 12.5px;
    font-weight: 700;
    color: var(--text-secondary, #475569);
    background: var(--bg-page, #f1f5f9);
    border: 1px solid transparent;
    text-decoration: none !important;
    transition: all 0.15s ease;
    white-space: nowrap;
}
.kt-jenjang-pill:hover {
    background: #e2e8f0;
    color: var(--text-primary, #0f172a);
}
.kt-jenjang-pill.active {
    background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
    color: #ffffff;
    box-shadow: 0 2px 8px rgba(37, 99, 235, 0.28);
}
.kt-pill-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #93c5fd;
    box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.28);
}
.dark-mode .kt-jenjang-pill {
    background: #1e293b;
    color: #94a3b8;
}
.dark-mode .kt-jenjang-pill:hover {
    background: #273549;
    color: #f8fafc;
}
.dark-mode .kt-jenjang-pill.active {
    background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
    color: #ffffff;
}

.kt-period-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    font-weight: 700;
    color: #1e40af;
    background: #eff6ff;
    border: 1px solid #dbeafe;
    padding: 5px 11px;
    border-radius: 999px;
    white-space: nowrap;
    flex-shrink: 0;
}
.kt-period-badge svg { width: 13px; height: 13px; color: #2563eb; }
.dark-mode .kt-period-badge {
    background: rgba(37, 99, 235, 0.16);
    border-color: rgba(59, 130, 246, 0.35);
    color: #93c5fd;
}

/* Single-row Toolbar */
.kt-filter-form {
    padding: 12px 16px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.kt-toolbar-row {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}
.kt-period-pills {
    display: inline-flex;
    align-items: center;
    gap: 2px;
    background: var(--bg-page, #f1f5f9);
    padding: 3px;
    border-radius: 10px;
    border: 1px solid var(--border-light, #e2e8f0);
    flex-shrink: 0;
}
.kt-period-pill {
    border: none;
    background: transparent;
    color: var(--text-secondary, #475569);
    font-size: 12px;
    font-weight: 700;
    padding: 6px 11px;
    border-radius: 7px;
    cursor: pointer;
    font-family: inherit;
    transition: all 0.15s ease;
    white-space: nowrap;
}
.kt-period-pill:hover { color: var(--text-primary, #0f172a); }
.kt-period-pill.active {
    background: #ffffff;
    color: #2563eb;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.1);
}
.dark-mode .kt-period-pills { background: #0f172a; border-color: #263449; }
.dark-mode .kt-period-pill.active { background: #1e293b; color: #60a5fa; }

/* Toolbar Filters — Kunci agar .fi-select-wrap sejajar 1 baris rapi! */
.kt-toolbar-filters {
    display: flex;
    align-items: center;
    gap: 8px;
    flex: 1 1 auto;
    flex-wrap: wrap;
    min-width: 0;
}
.kt-select-box {
    flex: 0 1 175px;
    min-width: 145px;
    max-width: 210px;
}
.kt-select-box.kt-select-gender {
    flex: 0 1 150px;
    min-width: 135px;
}
.kt-select-box .fi-select-wrap {
    width: 100% !important;
    margin: 0 !important;
}
.kt-select-box .fi-select-trigger {
    min-height: 36px !important;
    height: 36px !important;
    padding: 4px 10px !important;
    border-radius: 10px !important;
    font-size: 12.5px !important;
}

.kt-search-box {
    position: relative;
    flex: 1 1 200px;
    min-width: 180px;
    max-width: 300px;
    display: flex;
    align-items: center;
}
.kt-search-icon {
    position: absolute;
    left: 11px;
    width: 15px;
    height: 15px;
    color: #94a3b8;
    pointer-events: none;
}
.kt-search-input {
    width: 100%;
    height: 36px;
    padding: 0 30px 0 34px;
    border-radius: 10px;
    border: 1px solid var(--border-light, #cbd5e1);
    background: var(--bg-card, #ffffff);
    color: var(--text-primary, #0f172a);
    font-size: 12.5px;
    font-family: inherit;
    outline: none;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.kt-search-input:focus {
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}
.dark-mode .kt-search-input {
    background: #0f172a;
    border-color: #334155;
    color: #f8fafc;
}
.kt-search-clear {
    position: absolute;
    right: 6px;
    border: none;
    background: transparent;
    color: #94a3b8;
    font-size: 18px;
    line-height: 1;
    cursor: pointer;
    padding: 2px 5px;
}
.kt-search-clear:hover { color: #ef4444; }

.kt-reset-link {
    font-size: 12px;
    font-weight: 700;
    color: #dc2626;
    text-decoration: none !important;
    padding: 6px 10px;
    border-radius: 8px;
    background: rgba(239, 68, 68, 0.08);
    white-space: nowrap;
}
.kt-reset-link:hover { background: rgba(239, 68, 68, 0.15); }
.dark-mode .kt-reset-link { color: #f87171; }

.kt-custom-dates {
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    padding-top: 8px;
    border-top: 1px dashed var(--border-light, #e2e8f0);
}
.kt-custom-label { font-size: 12px; font-weight: 700; color: var(--text-secondary); }
.kt-date-input { width: auto !important; min-width: 138px; height: 34px; font-size: 12.5px; padding: 4px 10px; }
.kt-date-sep { font-size: 12px; color: var(--text-secondary); font-weight: 600; }
.kt-apply-date-btn { height: 34px; padding: 0 14px; font-size: 12.5px; }

/* Panel Meta Footer (Komponen + Rumus dalam 1 strip halus) */
.kt-panel-meta {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    flex-wrap: wrap;
    padding: 8px 16px;
    background: var(--bg-page, #f8fafc);
    border-top: 1px solid var(--border-light, #edf2f7);
    font-size: 11.5px;
    color: var(--text-secondary, #64748b);
}
.dark-mode .kt-panel-meta {
    background: #0f172a;
    border-top-color: #1e293b;
    color: #94a3b8;
}
.kt-meta-left {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}
.kt-meta-tag {
    font-size: 10.5px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    padding: 2px 8px;
    border-radius: 6px;
    background: rgba(37, 99, 235, 0.1);
    color: #2563eb;
}
.dark-mode .kt-meta-tag { color: #60a5fa; }
.kt-meta-text strong { color: var(--text-primary, #334155); }
.dark-mode .kt-meta-text strong { color: #e2e8f0; }

.kt-formula-inline {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
    font-size: 11.5px;
}
.kt-formula-inline b { color: var(--text-primary, #0f172a); }
.dark-mode .kt-formula-inline b { color: #f8fafc; }
.kt-f-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    display: inline-block;
    margin-left: 6px;
}
.kt-f-dot:first-child { margin-left: 0; }
.kt-f-dot.dot-h { background: #10b981; }
.kt-f-dot.dot-t { background: #f97316; }
.kt-f-dot.dot-i { background: #3b82f6; }
.kt-f-dot.dot-a { background: #ef4444; }

/* =========================================================================
   2. KPI CARDS (Kompak, Modern, Tinggi Seimbang)
   ========================================================================= */
.kt-kpi-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
}
.kt-kpi-card {
    background: var(--bg-card, #ffffff);
    border: 1px solid var(--border-light, #e2e8f0);
    border-radius: 14px;
    padding: 14px 16px;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.kt-kpi-card:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.06);
}
.dark-mode .kt-kpi-card {
    background: #141c28;
    border-color: #263449;
}
.kt-kpi-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}
.kt-kpi-label {
    font-size: 12px;
    font-weight: 600;
    color: var(--text-secondary, #64748b);
}
.kt-kpi-icon {
    width: 32px;
    height: 32px;
    border-radius: 9px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.kt-kpi-icon svg { width: 16px; height: 16px; }
.kt-kpi-icon.icon-blue    { background: rgba(37, 99, 235, 0.1); color: #2563eb; }
.kt-kpi-icon.icon-emerald { background: rgba(16, 185, 129, 0.12); color: #059669; }
.kt-kpi-icon.icon-amber   { background: rgba(245, 158, 11, 0.14); color: #d97706; }
.kt-kpi-icon.icon-rose    { background: rgba(239, 68, 68, 0.11); color: #dc2626; }
.kt-kpi-value {
    font-size: 26px;
    font-weight: 800;
    line-height: 1.15;
    color: var(--text-primary, #0f172a);
    margin-top: 6px;
}
.kt-kpi-sub {
    font-size: 11.5px;
    color: var(--text-secondary, #64748b);
    margin-top: 3px;
}
.kt-truncate { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

/* =========================================================================
   3. SPOTLIGHT: PODIUM TOP 3 & PERLU PEMBINAAN
   ========================================================================= */
.kt-spotlight-grid {
    display: grid;
    grid-template-columns: 1.25fr 1fr;
    gap: 14px;
}
.kt-spotlight-card {
    padding: 16px 18px;
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.kt-section-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 10px;
}
.kt-section-title {
    margin: 0;
    font-size: 15px;
    font-weight: 800;
    color: var(--text-primary, #0f172a);
}
.kt-section-sub {
    margin: 2px 0 0;
    font-size: 12px;
    color: var(--text-secondary, #64748b);
}
.kt-head-pill {
    font-size: 11px;
    font-weight: 800;
    padding: 3px 10px;
    border-radius: 999px;
    white-space: nowrap;
}
.kt-head-pill.pill-gold { background: #fef3c7; color: #b45309; }
.kt-head-pill.pill-rose { background: #fee2e2; color: #dc2626; }
.dark-mode .kt-head-pill.pill-gold { background: rgba(245, 158, 11, 0.2); color: #fbbf24; }
.dark-mode .kt-head-pill.pill-rose { background: rgba(239, 68, 68, 0.2); color: #f87171; }

.kt-podium-stage {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
    align-items: end;
    margin-top: auto;
}
.kt-podium-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    padding: 14px 10px;
    border-radius: 14px;
    border: 1px solid var(--border-light, #e2e8f0);
    background: var(--bg-page, #f8fafc);
    cursor: pointer;
    font-family: inherit;
    transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
}
.kt-podium-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 18px rgba(15, 23, 42, 0.08);
    border-color: #93c5fd;
}
.kt-podium-item.rank-1 {
    background: linear-gradient(180deg, #fffbeb 0%, #ffffff 100%);
    border-color: #fbbf24;
    padding-top: 22px;
    padding-bottom: 18px;
    box-shadow: 0 4px 14px rgba(245, 158, 11, 0.12);
}
.dark-mode .kt-podium-item { background: #1a2436; border-color: #2b3a52; }
.dark-mode .kt-podium-item.rank-1 {
    background: linear-gradient(180deg, rgba(245, 158, 11, 0.2) 0%, rgba(26, 36, 54, 0.96) 100%);
    border-color: #d97706;
}
.kt-podium-medal {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 900;
    font-size: 12.5px;
    margin-bottom: 8px;
}
.kt-podium-medal.medal-1 { background: linear-gradient(135deg, #f59e0b, #d97706); color: #ffffff; width: 42px; height: 42px; box-shadow: 0 4px 12px rgba(245, 158, 11, 0.35); }
.kt-podium-medal.medal-1 svg { width: 20px; height: 20px; }
.kt-podium-medal.medal-2 { background: linear-gradient(135deg, #94a3b8, #64748b); color: #ffffff; }
.kt-podium-medal.medal-3 { background: linear-gradient(135deg, #d97706, #92400e); color: #ffffff; }
.kt-podium-name {
    font-size: 13px;
    font-weight: 800;
    color: var(--text-primary, #0f172a);
    line-height: 1.25;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    min-height: 32px;
}
.kt-podium-meta { font-size: 11px; color: var(--text-secondary, #64748b); margin-top: 2px; }
.kt-podium-score-pill {
    font-size: 17px;
    font-weight: 900;
    margin-top: 8px;
    padding: 3px 10px;
    border-radius: 999px;
    background: rgba(16, 185, 129, 0.1);
    line-height: 1.2;
}
.kt-podium-score-pill span { font-size: 10.5px; font-weight: 700; opacity: 0.8; }
.kt-podium-mini { font-size: 11px; font-weight: 600; color: var(--text-secondary, #64748b); margin-top: 6px; }

/* Perlu Pembinaan */
.kt-pembinaan-list { display: flex; flex-direction: column; gap: 7px; }
.kt-pembinaan-row {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    text-align: left;
    padding: 9px 11px;
    border-radius: 12px;
    background: var(--bg-page, #fef2f2);
    border: 1px solid rgba(239, 68, 68, 0.15);
    cursor: pointer;
    font-family: inherit;
    transition: all 0.15s ease;
}
.kt-pembinaan-row:hover {
    background: #fee2e2;
    border-color: rgba(239, 68, 68, 0.35);
    transform: translateX(2px);
}
.dark-mode .kt-pembinaan-row {
    background: rgba(239, 68, 68, 0.08);
    border-color: rgba(239, 68, 68, 0.22);
}
.dark-mode .kt-pembinaan-row:hover { background: rgba(239, 68, 68, 0.14); }
.kt-pembinaan-rank {
    font-size: 11.5px;
    font-weight: 800;
    color: #dc2626;
    min-width: 34px;
    text-align: center;
    background: rgba(239, 68, 68, 0.12);
    padding: 4px 6px;
    border-radius: 8px;
}
.kt-pembinaan-info { flex: 1; min-width: 0; }
.kt-pembinaan-name {
    font-size: 13px;
    font-weight: 700;
    color: var(--text-primary, #0f172a);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.kt-pembinaan-meta { font-size: 11px; color: var(--text-secondary, #64748b); }
.kt-pembinaan-right { display: flex; flex-direction: column; align-items: flex-end; flex-shrink: 0; }
.kt-pembinaan-poin { font-size: 14px; font-weight: 900; line-height: 1.1; }
.kt-pembinaan-alpha { font-size: 10.5px; font-weight: 700; color: #dc2626; }
.kt-row-chevron { width: 15px; height: 15px; color: #94a3b8; flex-shrink: 0; }
.dark-mode .kt-pembinaan-alpha, .dark-mode .kt-pembinaan-rank { color: #f87171; }

.kt-empty-positive {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 18px 14px;
    border-radius: 12px;
    background: rgba(16, 185, 129, 0.08);
    border: 1px solid rgba(16, 185, 129, 0.22);
    color: #047857;
    font-size: 13px;
    font-weight: 600;
    margin: auto 0;
}
.kt-empty-positive svg { width: 22px; height: 22px; flex-shrink: 0; }
.dark-mode .kt-empty-positive { color: #34d399; }
.kt-empty-mini { text-align: center; padding: 24px 12px; font-size: 13px; color: var(--text-secondary, #64748b); }

/* =========================================================================
   4. KLASEMEN TABLE & MOBILE FLUTTER CARDS
   ========================================================================= */
.kt-klasemen-card { padding: 16px 18px; }
.kt-klasemen-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 12px;
    flex-wrap: wrap;
}
.kt-count-badge {
    font-size: 12px;
    font-weight: 700;
    padding: 4px 11px;
    border-radius: 999px;
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #dbeafe;
}
.dark-mode .kt-count-badge { background: rgba(37, 99, 235, 0.16); border-color: rgba(59, 130, 246, 0.3); color: #93c5fd; }

.kt-table-scroll {
    overflow-x: auto;
    border: 1px solid var(--border-light, #e2e8f0);
    border-radius: 12px;
}
.kt-table { width: 100%; border-collapse: collapse; font-size: 13px; }
.kt-table thead th {
    background: #f8fafc;
    color: #64748b;
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    padding: 10px 12px;
    border-bottom: 1px solid #e2e8f0;
    white-space: nowrap;
}
.dark-mode .kt-table thead th { background: #1a2436; color: #94a3b8; border-bottom-color: #2b3a52; }
.kt-table tbody td {
    padding: 10px 12px;
    border-bottom: 1px solid #f1f5f9;
    vertical-align: middle;
}
.dark-mode .kt-table tbody td { border-bottom-color: #1e293b; }
.kt-clickable-row { cursor: pointer; transition: background-color 0.12s ease; }
.kt-clickable-row:hover { background: rgba(37, 99, 235, 0.045); }
.kt-clickable-row.is-top3 { background: rgba(16, 185, 129, 0.028); }
.dark-mode .kt-clickable-row:hover { background: rgba(59, 130, 246, 0.08); }

.kt-rank-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    font-size: 12px;
    font-weight: 900;
    flex-shrink: 0;
}
.kt-rank-badge.rk-1 { background: linear-gradient(135deg, #f59e0b, #d97706); color: #ffffff; box-shadow: 0 2px 6px rgba(245, 158, 11, 0.35); }
.kt-rank-badge.rk-2 { background: linear-gradient(135deg, #94a3b8, #64748b); color: #ffffff; }
.kt-rank-badge.rk-3 { background: linear-gradient(135deg, #d97706, #92400e); color: #ffffff; }
.kt-rank-badge.rk-n { background: #f1f5f9; color: #475569; }
.dark-mode .kt-rank-badge.rk-n { background: #1e293b; color: #cbd5e1; }

.kt-student-cell { display: flex; align-items: center; gap: 10px; }
.kt-avatar {
    width: 34px;
    height: 34px;
    border-radius: 10px;
    font-size: 12px;
    font-weight: 800;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.kt-avatar.av-std { background: #eff6ff; color: #2563eb; }
.kt-avatar.av-top { background: #ecfdf5; color: #059669; }
.kt-avatar.av-neg { background: #fef2f2; color: #dc2626; }
.dark-mode .kt-avatar.av-std { background: rgba(37, 99, 235, 0.2); color: #93c5fd; }
.dark-mode .kt-avatar.av-top { background: rgba(16, 185, 129, 0.2); color: #34d399; }
.dark-mode .kt-avatar.av-neg { background: rgba(239, 68, 68, 0.2); color: #f87171; }
.kt-student-meta-wrap { min-width: 0; }
.kt-student-name { font-weight: 700; color: var(--text-primary, #0f172a); font-size: 13.5px; line-height: 1.25; }
.kt-student-sub { font-size: 11.5px; color: var(--text-secondary, #64748b); margin-top: 2px; }

.kt-poin-pos { color: #059669 !important; }
.kt-poin-neg { color: #dc2626 !important; }
.kt-poin-zero { color: #64748b !important; }
.dark-mode .kt-poin-pos { color: #34d399 !important; }
.dark-mode .kt-poin-neg { color: #f87171 !important; }
.dark-mode .kt-poin-zero { color: #94a3b8 !important; }

.kt-comp-poin { font-size: 14px; font-weight: 800; }
.kt-comp-sub { font-size: 10.5px; color: var(--text-secondary, #64748b); margin-top: 1px; }

.kt-total-pill {
    display: inline-block;
    font-size: 15px;
    font-weight: 900;
    padding: 2px 10px;
    border-radius: 8px;
    line-height: 1.25;
}
.kt-total-pill.tp-pos  { background: rgba(16, 185, 129, 0.12); color: #047857; }
.kt-total-pill.tp-neg  { background: rgba(239, 68, 68, 0.12); color: #dc2626; }
.kt-total-pill.tp-zero { background: rgba(148, 163, 184, 0.15); color: #475569; }
.dark-mode .kt-total-pill.tp-pos  { color: #34d399; }
.dark-mode .kt-total-pill.tp-neg  { color: #f87171; }
.dark-mode .kt-total-pill.tp-zero { color: #cbd5e1; }

.kt-mini-bar {
    width: 66px;
    height: 4px;
    border-radius: 999px;
    background: #e2e8f0;
    margin: 4px auto 2px;
    overflow: hidden;
}
.dark-mode .kt-mini-bar { background: #1e293b; }
.kt-mini-bar-fill { height: 100%; border-radius: 999px; }
.kt-mini-bar-fill.bf-good { background: #10b981; }
.kt-mini-bar-fill.bf-mid  { background: #f59e0b; }
.kt-mini-bar-fill.bf-low  { background: #ef4444; }
.kt-pct-sub { font-size: 10.5px; color: var(--text-secondary, #64748b); }

.kt-htia-group { display: inline-flex; align-items: center; gap: 4px; flex-wrap: nowrap; justify-content: center; }
.kt-mini-pill {
    font-size: 11px;
    font-weight: 700;
    padding: 2px 6px;
    border-radius: 6px;
    white-space: nowrap;
}
.mp-h { background: rgba(16, 185, 129, 0.12); color: #059669; }
.mp-t { background: rgba(249, 115, 22, 0.12); color: #ea580c; }
.mp-i { background: rgba(37, 99, 235, 0.12); color: #2563eb; }
.mp-a { background: rgba(239, 68, 68, 0.12); color: #dc2626; }
.dark-mode .mp-h { color: #34d399; }
.dark-mode .mp-t { color: #fb923c; }
.dark-mode .mp-i { color: #60a5fa; }
.dark-mode .mp-a { color: #f87171; }

.kt-predikat-badge {
    display: inline-block;
    font-size: 11px;
    font-weight: 800;
    padding: 4px 10px;
    border-radius: 999px;
    white-space: nowrap;
}
.badge-emerald { background: rgba(16, 185, 129, 0.14); color: #047857; }
.badge-blue    { background: rgba(37, 99, 235, 0.13); color: #1d4ed8; }
.badge-amber   { background: rgba(245, 158, 11, 0.15); color: #b45309; }
.badge-rose    { background: rgba(239, 68, 68, 0.14); color: #dc2626; }
.badge-neutral { background: rgba(148, 163, 184, 0.16); color: #475569; }
.dark-mode .badge-emerald { color: #34d399; }
.dark-mode .badge-blue    { color: #60a5fa; }
.dark-mode .badge-amber   { color: #fbbf24; }
.dark-mode .badge-rose    { color: #f87171; }
.dark-mode .badge-neutral { color: #cbd5e1; }

.kt-detail-icon-btn {
    width: 30px;
    height: 30px;
    border-radius: 8px;
    border: 1px solid transparent;
    background: transparent;
    color: #94a3b8;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.15s ease;
}
.kt-detail-icon-btn svg { width: 16px; height: 16px; }
.kt-clickable-row:hover .kt-detail-icon-btn {
    background: #eff6ff;
    color: #2563eb;
    border-color: #dbeafe;
}
.dark-mode .kt-clickable-row:hover .kt-detail-icon-btn {
    background: rgba(37, 99, 235, 0.2);
    color: #93c5fd;
    border-color: rgba(59, 130, 246, 0.3);
}

.kt-empty-table { text-align: center; padding: 36px 16px !important; color: var(--text-secondary, #64748b); font-size: 13.5px; }

/* Mobile Flutter Cards */
.kt-mobile-card-list { display: none; flex-direction: column; gap: 10px; }
.kt-m-card {
    background: var(--bg-page, #ffffff);
    border: 1px solid var(--border-light, #e2e8f0);
    border-radius: 16px;
    padding: 13px 14px;
    display: flex;
    flex-direction: column;
    gap: 10px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    cursor: pointer;
}
.kt-m-card.is-top3 { border-color: rgba(16, 185, 129, 0.45); background: rgba(16, 185, 129, 0.03); }
.dark-mode .kt-m-card { background: #1a2436; border-color: #2b3a52; }
.kt-m-top { display: flex; align-items: center; gap: 10px; }
.kt-m-ident { flex: 1; min-width: 0; }
.kt-m-name { font-size: 14px; font-weight: 800; color: var(--text-primary, #0f172a); line-height: 1.25; }
.kt-m-sub { font-size: 11.5px; color: var(--text-secondary, #64748b); margin-top: 2px; }
.kt-m-score-box { text-align: right; flex-shrink: 0; }
.kt-m-score { font-size: 20px; font-weight: 900; line-height: 1; }
.kt-m-score-lbl { font-size: 10px; font-weight: 600; color: var(--text-secondary, #64748b); text-transform: uppercase; }
.kt-m-chips { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
.kt-m-comp {
    font-size: 11.5px;
    background: var(--bg-card, #f8fafc);
    border: 1px solid var(--border-light, #e2e8f0);
    padding: 3px 8px;
    border-radius: 8px;
    color: var(--text-secondary, #475569);
}
.dark-mode .kt-m-comp { background: #0f172a; border-color: #263449; color: #cbd5e1; }
.kt-m-bottom {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding-top: 8px;
    border-top: 1px dashed var(--border-light, #e2e8f0);
}

/* Modal Detail */
.kt-modal-backdrop {
    position: fixed;
    inset: 0;
    z-index: 9999;
    background: rgba(15, 23, 42, 0.58);
    backdrop-filter: blur(3px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 16px;
}
.kt-modal-dialog {
    width: 100%;
    max-width: 780px;
    max-height: 88vh;
    background: var(--bg-card, #ffffff);
    border-radius: 18px;
    border: 1px solid var(--border-light, #e2e8f0);
    box-shadow: 0 20px 50px rgba(15, 23, 42, 0.25);
    display: flex;
    flex-direction: column;
    overflow: hidden;
}
.dark-mode .kt-modal-dialog { background: #141c28; border-color: #263449; }
.kt-modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 16px 20px;
    border-bottom: 1px solid var(--border-light, #e2e8f0);
}
.kt-modal-head-left { display: flex; align-items: center; gap: 12px; min-width: 0; }
.kt-modal-rank-circle {
    width: 40px;
    height: 40px;
    border-radius: 12px;
    background: rgba(37, 99, 235, 0.12);
    color: #2563eb;
    font-weight: 900;
    font-size: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.kt-modal-title { margin: 0; font-size: 16px; font-weight: 800; color: var(--text-primary, #0f172a); }
.kt-modal-subtitle { margin: 2px 0 0; font-size: 12px; color: var(--text-secondary, #64748b); }
.kt-modal-close { border: none; background: transparent; font-size: 26px; line-height: 1; color: var(--text-secondary, #64748b); cursor: pointer; padding: 2px 6px; }
.kt-modal-body { padding: 18px 20px; overflow-y: auto; flex: 1; display: flex; flex-direction: column; gap: 14px; }
.kt-modal-footer { padding: 12px 20px; border-top: 1px solid var(--border-light, #e2e8f0); display: flex; justify-content: flex-end; }
.kt-modal-loading { display: flex; align-items: center; justify-content: center; gap: 10px; padding: 40px 12px; color: var(--text-secondary); font-size: 13.5px; }
.kt-spinner { width: 18px; height: 18px; border: 2.5px solid #2563eb; border-right-color: transparent; border-radius: 50%; animation: ktSpin 0.7s linear infinite; }
@keyframes ktSpin { to { transform: rotate(360deg); } }

.kt-modal-summary-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 10px; }
.kt-modal-stat-card { background: var(--bg-page, #f8fafc); border: 1px solid var(--border-light, #e2e8f0); border-radius: 12px; padding: 11px 12px; }
.dark-mode .kt-modal-stat-card { background: #1a2436; border-color: #2b3a52; }
.kt-modal-stat-label { font-size: 11px; font-weight: 700; color: var(--text-secondary, #64748b); text-transform: uppercase; }
.kt-modal-stat-val { font-size: 20px; font-weight: 900; margin-top: 2px; }
.kt-modal-stat-meta { font-size: 11px; color: var(--text-secondary, #64748b); margin-top: 2px; }

.kt-modal-filter-tabs { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
.kt-modal-ftab {
    border: 1px solid var(--border-light, #cbd5e1);
    background: transparent;
    color: var(--text-secondary, #475569);
    font-size: 12px;
    font-weight: 700;
    padding: 5px 11px;
    border-radius: 999px;
    cursor: pointer;
    font-family: inherit;
}
.kt-modal-ftab.active { background: #2563eb; border-color: #2563eb; color: #ffffff; }

.kt-history-list { display: flex; flex-direction: column; gap: 7px; }
.kt-history-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 9px 12px;
    border-radius: 10px;
    border: 1px solid var(--border-light, #e2e8f0);
    background: var(--bg-card, #ffffff);
}
.dark-mode .kt-history-item { background: #1a2436; border-color: #2b3a52; }
.kt-history-left { min-width: 0; flex: 1; }
.kt-history-title { font-size: 13px; font-weight: 700; color: var(--text-primary, #0f172a); }
.kt-history-meta { font-size: 11.5px; color: var(--text-secondary, #64748b); margin-top: 2px; }
.kt-history-right { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
.kt-history-poin { font-size: 13.5px; font-weight: 900; min-width: 30px; text-align: right; }

/* Responsive */
@media (max-width: 1100px) {
    .kt-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .kt-spotlight-grid { grid-template-columns: 1fr; }
}
@media (max-width: 768px) {
    .kt-desktop-table-wrap { display: none !important; }
    .kt-mobile-card-list { display: flex !important; }
    .kt-panel-top { padding: 10px 12px; }
    .kt-jenjang-tabs {
        flex-wrap: nowrap;
        overflow-x: auto;
        scrollbar-width: none;
        -ms-overflow-style: none;
        padding-bottom: 2px;
    }
    .kt-jenjang-tabs::-webkit-scrollbar { display: none; }
    .kt-filter-form { padding: 10px 12px; }
    .kt-period-pills { width: 100%; justify-content: space-between; }
    .kt-period-pill { flex: 1; text-align: center; padding: 6px 6px; font-size: 11.5px; }
    .kt-select-box { flex: 1 1 46%; max-width: none; min-width: 120px; }
    .kt-search-box { flex: 1 1 100%; max-width: none; }
    .kt-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    .kt-kpi-card { padding: 12px; }
    .kt-kpi-value { font-size: 21px; }
    .kt-podium-stage { gap: 7px; }
    .kt-podium-item { padding: 10px 6px; }
    .kt-podium-name { font-size: 11.5px; }
    .kt-podium-score-pill { font-size: 14px; }
}
</style>
@endpush

@push('scripts')
@php
    $ktDetailUrlTemplate = url('/analisis/ketertiban/siswa/__SISWA_ID__');
    $ktActiveFiltersJs = [
        'jenjang'    => $activeTab['key'],
        'periode'    => $filters['periode'],
        'start_date' => $filters['start_date'],
        'end_date'   => $filters['end_date'],
    ];
@endphp
<script>
(function () {
    const KT_DETAIL_URL_TEMPLATE = @json($ktDetailUrlTemplate);
    const KT_ACTIVE_FILTERS = @json($ktActiveFiltersJs);

    let currentModalData = null;
    let activeHistoryFilter = 'semua';

    function escapeHtml(text) {
        if (text === null || text === undefined) return '';
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function fmtPoin(p) {
        const n = parseInt(p, 10) || 0;
        return n > 0 ? ('+' + n) : String(n);
    }

    function poinCls(p) {
        const n = parseInt(p, 10) || 0;
        if (n > 0) return 'kt-poin-pos';
        if (n < 0) return 'kt-poin-neg';
        return 'kt-poin-zero';
    }

    function statusBadgeHtml(status, label) {
        const s = String(status || '').toLowerCase();
        let cls = 'mp-h';
        if (s === 'terlambat') cls = 'mp-t';
        else if (s === 'izin' || s === 'sakit' || s === 'haid') cls = 'mp-i';
        else if (s === 'alpa' || s === 'alpha') cls = 'mp-a';
        return '<span class="kt-mini-pill ' + cls + '">' + escapeHtml(label || status) + '</span>';
    }

    window.clearKtSearch = function () {
        const form = document.getElementById('ktFilterForm');
        const input = form ? form.querySelector('input[name="search"]') : null;
        if (input) {
            input.value = '';
            form.submit();
        }
    };

    window.selectKtPeriod = function (periodeKey, btnEl) {
        const input = document.getElementById('ktPeriodeInput');
        const customWrap = document.getElementById('ktCustomDatesWrap');
        const form = document.getElementById('ktFilterForm');
        if (!input || !form) return;

        input.value = periodeKey;

        document.querySelectorAll('.kt-period-pill').forEach(btn => {
            btn.classList.remove('active');
        });
        if (btnEl) {
            btnEl.classList.add('active');
        }

        if (periodeKey === 'kustom') {
            if (customWrap) customWrap.style.display = 'flex';
            return;
        }

        if (customWrap) customWrap.style.display = 'none';
        form.submit();
    };

    function ensureModalMounted() {
        const modal = document.getElementById('ktDetailModal');
        if (modal && modal.parentElement !== document.body) {
            document.body.appendChild(modal);
        }
        return modal;
    }

    window.openKtDetailModal = function (siswaId, rankNum) {
        const modal = ensureModalMounted();
        if (!modal) return;

        const rankEl = document.getElementById('ktModalRank');
        const titleEl = document.getElementById('ktModalTitle');
        const subEl = document.getElementById('ktModalSubtitle');
        const bodyEl = document.getElementById('ktModalBody');

        if (rankEl) rankEl.textContent = '#' + (rankNum || '-');
        if (titleEl) titleEl.textContent = 'Memuat Rincian...';
        if (subEl) subEl.textContent = 'Mohon tunggu sebentar';
        if (bodyEl) {
            bodyEl.innerHTML = '<div class="kt-modal-loading"><span class="kt-spinner"></span><span>Mengambil riwayat poin ketertiban...</span></div>';
        }

        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';

        const params = new URLSearchParams({
            jenjang: KT_ACTIVE_FILTERS.jenjang || '',
            periode: KT_ACTIVE_FILTERS.periode || 'bulan_ini',
            start_date: KT_ACTIVE_FILTERS.start_date || '',
            end_date: KT_ACTIVE_FILTERS.end_date || '',
        });

        const url = KT_DETAIL_URL_TEMPLATE.replace('__SISWA_ID__', encodeURIComponent(siswaId)) + '?' + params.toString();

        fetch(url, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            }
        })
        .then(res => {
            if (!res.ok) throw new Error('HTTP ' + res.status);
            return res.json();
        })
        .then(json => {
            if (!json || !json.success || !json.data) {
                throw new Error('Data tidak tersedia');
            }
            currentModalData = json.data;
            activeHistoryFilter = 'semua';
            renderKtDetailModal();
        })
        .catch(() => {
            if (titleEl) titleEl.textContent = 'Gagal Memuat';
            if (bodyEl) {
                bodyEl.innerHTML = '<div class="kt-empty-mini">Tidak dapat memuat rincian poin siswa. Silakan coba lagi.</div>';
            }
        });
    };

    window.closeKtDetailModal = function () {
        const modal = document.getElementById('ktDetailModal');
        if (modal) {
            modal.style.display = 'none';
            document.body.style.overflow = '';
        }
    };

    window.setKtHistoryFilter = function (filterKey) {
        activeHistoryFilter = filterKey;
        renderKtHistoryRows();
        document.querySelectorAll('.kt-modal-ftab').forEach(btn => {
            btn.classList.toggle('active', btn.getAttribute('data-filter') === filterKey);
        });
    };

    function renderKtDetailModal() {
        const d = currentModalData;
        if (!d) return;

        const siswa = d.siswa || {};
        const sum = d.summary || {};
        const comp = d.components || {};

        document.getElementById('ktModalTitle').textContent = siswa.nama_bersih || siswa.nama_lengkap || '-';
        const metaParts = [];
        if (siswa.nisn && siswa.nisn !== '-') metaParts.push('NISN: ' + siswa.nisn);
        if (siswa.kelas && siswa.kelas !== '-') metaParts.push('Kelas ' + siswa.kelas);
        if (siswa.kamar && siswa.kamar !== '-') metaParts.push(siswa.kamar);
        if (d.period && d.period.label) metaParts.push(d.period.label);
        document.getElementById('ktModalSubtitle').textContent = metaParts.join(' · ');

        let cardsHtml = '';
        cardsHtml += `
            <div class="kt-modal-stat-card">
                <div class="kt-modal-stat-label">Total Poin</div>
                <div class="kt-modal-stat-val ${poinCls(sum.total_poin)}">${fmtPoin(sum.total_poin)}</div>
                <div class="kt-modal-stat-meta">${escapeHtml(sum.predikat || '-')} (${sum.tingkat_ketertiban || 0}%)</div>
            </div>
        `;
        if (comp.sholat && sum.sholat) {
            cardsHtml += `
                <div class="kt-modal-stat-card">
                    <div class="kt-modal-stat-label">Sholat</div>
                    <div class="kt-modal-stat-val ${poinCls(sum.sholat.poin)}">${fmtPoin(sum.sholat.poin)}</div>
                    <div class="kt-modal-stat-meta">H:${sum.sholat.h} · T:${sum.sholat.t} · I:${sum.sholat.i} · A:${sum.sholat.a}</div>
                </div>
            `;
        }
        if (comp.sekolah && sum.sekolah) {
            cardsHtml += `
                <div class="kt-modal-stat-card">
                    <div class="kt-modal-stat-label">Sekolah</div>
                    <div class="kt-modal-stat-val ${poinCls(sum.sekolah.poin)}">${fmtPoin(sum.sekolah.poin)}</div>
                    <div class="kt-modal-stat-meta">H:${sum.sekolah.h} · T:${sum.sekolah.t} · I:${sum.sekolah.i} · A:${sum.sekolah.a}</div>
                </div>
            `;
        }
        if (comp.pengajian && sum.pengajian) {
            cardsHtml += `
                <div class="kt-modal-stat-card">
                    <div class="kt-modal-stat-label">Pengajian</div>
                    <div class="kt-modal-stat-val ${poinCls(sum.pengajian.poin)}">${fmtPoin(sum.pengajian.poin)}</div>
                    <div class="kt-modal-stat-meta">H:${sum.pengajian.h} · T:${sum.pengajian.t} · I:${sum.pengajian.i} · A:${sum.pengajian.a}</div>
                </div>
            `;
        }

        let tabsHtml = `<button type="button" class="kt-modal-ftab active" data-filter="semua" onclick="setKtHistoryFilter('semua')">Semua (${(d.riwayat || []).length})</button>`;
        if (comp.sholat) {
            tabsHtml += `<button type="button" class="kt-modal-ftab" data-filter="sholat" onclick="setKtHistoryFilter('sholat')">Sholat</button>`;
        }
        if (comp.sekolah) {
            tabsHtml += `<button type="button" class="kt-modal-ftab" data-filter="sekolah" onclick="setKtHistoryFilter('sekolah')">Sekolah</button>`;
        }
        if (comp.pengajian) {
            tabsHtml += `<button type="button" class="kt-modal-ftab" data-filter="pengajian" onclick="setKtHistoryFilter('pengajian')">Pengajian</button>`;
        }
        tabsHtml += `<button type="button" class="kt-modal-ftab" data-filter="alpa" onclick="setKtHistoryFilter('alpa')">Hanya Alpha (-1)</button>`;

        document.getElementById('ktModalBody').innerHTML = `
            <div class="kt-modal-summary-grid">${cardsHtml}</div>
            <div class="kt-modal-filter-tabs">${tabsHtml}</div>
            <div class="kt-history-list" id="ktModalHistoryList"></div>
        `;

        renderKtHistoryRows();
    }

    function renderKtHistoryRows() {
        const container = document.getElementById('ktModalHistoryList');
        if (!container || !currentModalData) return;

        const all = currentModalData.riwayat || [];
        const filtered = all.filter(item => {
            if (activeHistoryFilter === 'semua') return true;
            if (activeHistoryFilter === 'alpa') return Number(item.poin) < 0;
            return item.kategori === activeHistoryFilter;
        });

        if (filtered.length === 0) {
            container.innerHTML = '<div class="kt-empty-mini">Tidak ada catatan pada kategori ini dalam periode terpilih.</div>';
            return;
        }

        container.innerHTML = filtered.map(item => `
            <div class="kt-history-item">
                <div class="kt-history-left">
                    <div class="kt-history-title">${escapeHtml(item.sesi)}</div>
                    <div class="kt-history-meta">${escapeHtml(item.tanggal_label)} · ${escapeHtml(item.kategori_label)} · ${escapeHtml(item.keterangan)}</div>
                </div>
                <div class="kt-history-right">
                    ${statusBadgeHtml(item.status, item.status_label)}
                    <span class="kt-history-poin ${poinCls(item.poin)}">${fmtPoin(item.poin)}</span>
                </div>
            </div>
        `).join('');
    }

    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('ktDetailModal');
        if (modal) {
            modal.addEventListener('click', function (e) {
                if (e.target === modal) closeKtDetailModal();
            });
        }
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeKtDetailModal();
        });
    });
})();
</script>
@endpush
@endsection
