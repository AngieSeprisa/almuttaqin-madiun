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
        <span>Ekspor Excel</span>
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

    {{-- 1. Tab Jenjang / Lembaga --}}
    <div class="kt-jenjang-bar">
        <div class="kt-jenjang-tabs" role="tablist" aria-label="Pilih Jenjang Lembaga">
            @foreach($tabs as $tab)
                @php
                    $isActiveTab = $tab['key'] === $activeTab['key'];
                    $tabUrl = route('analisis.ketertiban.index', array_merge($exportQuery, [
                        'jenjang' => $tab['key'],
                        'kelas'   => null,
                        'kamar'   => null,
                    ]));
                    $compBadges = [];
                    if (!empty($tab['components']['sholat']))    $compBadges[] = 'Sholat';
                    if (!empty($tab['components']['sekolah']))   $compBadges[] = 'Sekolah';
                    if (!empty($tab['components']['pengajian'])) $compBadges[] = 'Pengajian';
                @endphp
                @if($isLockedRoom)
                    <div class="kt-jenjang-tab active is-locked" role="tab" aria-selected="true">
                        <span class="kt-tab-label">{{ $tab['label'] }}</span>
                        <span class="kt-tab-sub">{{ implode(' • ', $compBadges) }}</span>
                    </div>
                @else
                    <a href="{{ $tabUrl }}"
                       class="kt-jenjang-tab {{ $isActiveTab ? 'active' : '' }}"
                       role="tab"
                       aria-selected="{{ $isActiveTab ? 'true' : 'false' }}">
                        <span class="kt-tab-label">{{ $tab['label'] }}</span>
                        <span class="kt-tab-sub">{{ implode(' • ', $compBadges) }}</span>
                    </a>
                @endif
            @endforeach
        </div>

        <div class="kt-formula-strip">
            <span class="kt-formula-chip chip-h">Hadir <strong>+1</strong></span>
            <span class="kt-formula-chip chip-t">Telat <strong>0</strong></span>
            <span class="kt-formula-chip chip-i">Izin / Sakit / Haid <strong>0</strong></span>
            <span class="kt-formula-chip chip-a">Alpha <strong>-1</strong></span>
        </div>
    </div>

    {{-- 2. Panel Filter Periode & Demografi --}}
    <div class="form-section-card kt-filter-card">
        <form action="{{ route('analisis.ketertiban.index') }}" method="GET" id="ktFilterForm" class="kt-filter-form">
            <input type="hidden" name="jenjang" value="{{ $activeTab['key'] }}">
            <input type="hidden" name="periode" id="ktPeriodeInput" value="{{ $filters['periode'] }}">

            {{-- Baris 1: Preset Periode + Rentang Kustom --}}
            <div class="kt-period-row">
                <div class="kt-period-pills">
                    @foreach([
                        'minggu_ini' => 'Minggu Ini',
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

                <div class="kt-custom-dates" id="ktCustomDatesWrap" style="{{ $filters['periode'] === 'kustom' ? 'display:flex;' : 'display:none;' }}">
                    <input type="date" name="start_date" id="ktStartDate" value="{{ $filters['start_date'] }}" class="form-control kt-date-input" aria-label="Tanggal Mulai">
                    <span class="kt-date-sep">s.d.</span>
                    <input type="date" name="end_date" id="ktEndDate" value="{{ $filters['end_date'] }}" class="form-control kt-date-input" aria-label="Tanggal Selesai">
                    <button type="submit" class="btn btn-primary btn-sm kt-apply-date-btn">Terapkan</button>
                </div>

                <div class="kt-period-badge">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                    </svg>
                    <span>{{ $period['label'] }}</span>
                </div>
            </div>

            {{-- Baris 2: Filter Kelas, Kamar, Gender, Pencarian --}}
            <div class="kt-filter-controls">
                @if(!empty($kelasOptions))
                <select name="kelas" class="form-select kt-filter-select" onchange="this.form.submit()" aria-label="Filter Kelas">
                    <option value="">Semua Kelas</option>
                    @foreach($kelasOptions as $kls)
                        <option value="{{ $kls }}" {{ $filters['kelas'] === $kls ? 'selected' : '' }}>
                            Kelas {{ \App\Http\Controllers\PlottingKelasController::toRomanDisplay($kls) }}
                        </option>
                    @endforeach
                </select>
                @endif

                @if(!empty($kamarOptions))
                <select name="kamar" class="form-select kt-filter-select" onchange="this.form.submit()" aria-label="Filter Kamar">
                    <option value="">Semua Kamar</option>
                    @foreach($kamarOptions as $kmr)
                        <option value="{{ $kmr }}" {{ $filters['kamar'] === $kmr ? 'selected' : '' }}>
                            {{ $kmr }}
                        </option>
                    @endforeach
                </select>
                @endif

                <select name="gender" class="form-select kt-filter-select" onchange="this.form.submit()" aria-label="Filter Putra/Putri">
                    <option value="">Putra &amp; Putri</option>
                    <option value="L" {{ $filters['gender'] === 'L' ? 'selected' : '' }}>Putra (L)</option>
                    <option value="P" {{ $filters['gender'] === 'P' ? 'selected' : '' }}>Putri (P)</option>
                </select>

                <div class="kt-search-box">
                    <input type="text"
                           name="search"
                           value="{{ $filters['search'] }}"
                           class="form-control kt-search-input"
                           placeholder="Cari nama siswa / NISN...">
                    <button type="submit" class="btn btn-primary kt-search-btn" aria-label="Cari">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                    </button>
                </div>

                @if($hasExtraFilter)
                <a href="{{ route('analisis.ketertiban.index', ['jenjang' => $activeTab['key']]) }}" class="btn btn-secondary kt-reset-btn">
                    Reset
                </a>
                @endif
            </div>

            {{-- Info Sumber Data Aktif --}}
            <div class="kt-source-hint">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="16" x2="12" y2="12"></line>
                    <line x1="12" y1="8" x2="12.01" y2="8"></line>
                </svg>
                <span>
                    Komponen jenjang <strong>{{ $activeTab['label'] }}</strong>: <strong>{{ $componentLabel }}</strong>.
                    @if(!empty($components['sholat']))
                        Slot sholat aktif tercatat: <strong>{{ $stats['slot_sholat_aktif'] }}</strong> sesi (hari libur/tanpa tap otomatis netral).
                    @endif
                    @if(!empty($components['sekolah']))
                        Jurnal sekolah terisi: <strong>{{ $stats['jurnal_sekolah_terisi'] }}</strong>.
                    @endif
                    @if(!empty($components['pengajian']))
                        Jurnal mengaji terisi: <strong>{{ $stats['jurnal_pengajian_terisi'] }}</strong>.
                    @endif
                </span>
            </div>
        </form>
    </div>

    {{-- 3. Ringkasan Statistik (4 KPI Cards) --}}
    <div class="kt-kpi-grid">
        <div class="kt-kpi-card">
            <div class="kt-kpi-icon icon-blue">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
            </div>
            <div class="kt-kpi-body">
                <span class="kt-kpi-label">Siswa Dievaluasi</span>
                <div class="kt-kpi-value">{{ number_format($stats['total_siswa']) }}</div>
                <span class="kt-kpi-sub">Jenjang {{ $activeTab['label'] }}</span>
            </div>
        </div>

        <div class="kt-kpi-card">
            <div class="kt-kpi-icon icon-emerald">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="23 6 13.5 15.5 8.5 10.5 1 18"></polyline>
                    <polyline points="17 6 23 6 23 12"></polyline>
                </svg>
            </div>
            <div class="kt-kpi-body">
                <span class="kt-kpi-label">Rata-Rata Poin</span>
                <div class="kt-kpi-value {{ $stats['rata_rata_poin'] > 0 ? 'kt-poin-pos' : ($stats['rata_rata_poin'] < 0 ? 'kt-poin-neg' : '') }}">
                    {{ $stats['rata_rata_poin'] > 0 ? '+' . $stats['rata_rata_poin'] : $stats['rata_rata_poin'] }}
                </div>
                <span class="kt-kpi-sub">Kehadiran tepat waktu {{ $stats['tingkat_hadir_persen'] }}%</span>
            </div>
        </div>

        <div class="kt-kpi-card">
            <div class="kt-kpi-icon icon-amber">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="8" r="7"></circle>
                    <polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"></polyline>
                </svg>
            </div>
            <div class="kt-kpi-body">
                <span class="kt-kpi-label">Poin Tertinggi</span>
                <div class="kt-kpi-value kt-poin-pos">{{ $formatPoin((int) $stats['poin_tertinggi']) }}</div>
                <span class="kt-kpi-sub kt-truncate">
                    {{ !empty($podiumTop3[0]) ? $podiumTop3[0]['nama_bersih'] : 'Belum ada catatan' }}
                </span>
            </div>
        </div>

        <div class="kt-kpi-card">
            <div class="kt-kpi-icon icon-rose">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                    <line x1="12" y1="9" x2="12" y2="13"></line>
                    <line x1="12" y1="17" x2="12.01" y2="17"></line>
                </svg>
            </div>
            <div class="kt-kpi-body">
                <span class="kt-kpi-label">Perlu Pembinaan</span>
                <div class="kt-kpi-value {{ $stats['jumlah_perlu_pembinaan'] > 0 ? 'kt-poin-neg' : '' }}">
                    {{ number_format($stats['jumlah_perlu_pembinaan']) }}
                </div>
                <span class="kt-kpi-sub">Total {{ number_format($stats['total_alpa']) }} catatan Alpha (-1)</span>
            </div>
        </div>
    </div>

    {{-- 4. Sorotan: Podium Top 3 & Daftar Perlu Pembinaan --}}
    <div class="kt-spotlight-grid">

        {{-- Podium Top 3 --}}
        <div class="form-section-card kt-spotlight-card">
            <div class="kt-section-head">
                <div>
                    <h2 class="kt-section-title">Podium Top 3 Tertertib</h2>
                    <p class="kt-section-sub">Peraih akumulasi poin ketertiban tertinggi ({{ $activeTab['label'] }})</p>
                </div>
                <span class="kt-head-pill pill-gold">Top 3</span>
            </div>

            @if(!empty($podiumTop3))
                @php
                    // Susun urutan visual podium: #2 (kiri), #1 (tengah), #3 (kanan)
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
                            <div class="kt-podium-score {{ $poinClass($it['total_poin']) }}">
                                {{ $formatPoin($it['total_poin']) }} <span>poin</span>
                            </div>
                            <div class="kt-podium-mini">
                                H:{{ $it['total_hadir'] }} • A:{{ $it['total_alpa'] }}
                            </div>
                        </button>
                    @endforeach
                </div>
            @else
                <div class="kt-empty-mini">Belum ada siswa aktif pada filter ini.</div>
            @endif
        </div>

        {{-- Daftar Perlu Pembinaan --}}
        <div class="form-section-card kt-spotlight-card">
            <div class="kt-section-head">
                <div>
                    <h2 class="kt-section-title">Perlu Pembinaan</h2>
                    <p class="kt-section-sub">Siswa dengan poin terendah atau catatan Alpha terbanyak</p>
                </div>
                <span class="kt-head-pill pill-rose">Prioritas</span>
            </div>

            @if(!empty($perluPembinaan))
                <div class="kt-pembinaan-list">
                    @foreach($perluPembinaan as $pb)
                        @php
                            $pbMeta = $activeTab['key'] === 'reguler'
                                ? ($pb['kamar'] !== '-' ? $pb['kamar'] : 'Reguler')
                                : trim(($pb['kelas'] !== '-' ? 'Kelas ' . \App\Http\Controllers\PlottingKelasController::toRomanDisplay($pb['kelas']) : '') . ($pb['kamar'] !== '-' ? ' • ' . $pb['kamar'] : ''));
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

    {{-- 5. Klasemen Lengkap (Desktop Table + Mobile Flutter Cards) --}}
    <div class="form-section-card kt-klasemen-card">
        <div class="kt-klasemen-header">
            <div>
                <h2 class="kt-section-title">Klasemen Ketertiban Siswa — {{ $activeTab['label'] }}</h2>
                <p class="kt-section-sub">
                    Diurutkan dari total poin tertinggi → alpha paling sedikit → hadir terbanyak. Klik nama siswa untuk melihat riwayat poin.
                </p>
            </div>
            <span class="kt-count-badge">{{ count($rows) }} Siswa</span>
        </div>

        {{-- A. Tampilan Desktop Table (no-fi-enhance agar tidak diduplikasi global enhancer) --}}
        <div class="kt-desktop-table-wrap">
            <div class="kt-table-scroll">
                <table class="kt-table no-fi-enhance">
                    <thead>
                        <tr>
                            <th style="width:68px; text-align:center;">Rank</th>
                            <th style="min-width:210px;">Nama Siswa</th>
                            @if(!empty($components['sholat']))
                                <th style="width:110px; text-align:center;">Sholat</th>
                            @endif
                            @if(!empty($components['sekolah']))
                                <th style="width:110px; text-align:center;">Sekolah</th>
                            @endif
                            @if(!empty($components['pengajian']))
                                <th style="width:110px; text-align:center;">Pengajian</th>
                            @endif
                            <th style="width:175px; text-align:center;">H / T / I / A</th>
                            <th style="width:110px; text-align:center;">Total Poin</th>
                            <th style="width:130px; text-align:center;">Predikat</th>
                            <th style="width:86px; text-align:center;">Rincian</th>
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
                                    $rowSub[] = 'NISN: ' . $row['nisn'];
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
                                    <div class="kt-student-name">{{ $row['nama_bersih'] }}</div>
                                    <div class="kt-student-sub">{{ implode(' • ', $rowSub) ?: $row['jenjang'] }}</div>
                                </td>

                                @if(!empty($components['sholat']))
                                <td style="text-align:center;">
                                    <div class="kt-comp-poin {{ $poinClass($row['poin_sholat']) }}">{{ $formatPoin($row['poin_sholat']) }}</div>
                                    <div class="kt-comp-sub">H:{{ $row['sholat']['h'] }} A:{{ $row['sholat']['a'] }}</div>
                                </td>
                                @endif

                                @if(!empty($components['sekolah']))
                                <td style="text-align:center;">
                                    <div class="kt-comp-poin {{ $poinClass($row['poin_sekolah']) }}">{{ $formatPoin($row['poin_sekolah']) }}</div>
                                    <div class="kt-comp-sub">H:{{ $row['sekolah']['h'] }} A:{{ $row['sekolah']['a'] }}</div>
                                </td>
                                @endif

                                @if(!empty($components['pengajian']))
                                <td style="text-align:center;">
                                    <div class="kt-comp-poin {{ $poinClass($row['poin_pengajian']) }}">{{ $formatPoin($row['poin_pengajian']) }}</div>
                                    <div class="kt-comp-sub">H:{{ $row['pengajian']['h'] }} A:{{ $row['pengajian']['a'] }}</div>
                                </td>
                                @endif

                                <td style="text-align:center;">
                                    <div class="kt-htia-group">
                                        <span class="kt-mini-pill mp-h" title="Hadir (+1)">{{ $row['total_hadir'] }}</span>
                                        <span class="kt-mini-pill mp-t" title="Terlambat (0)">{{ $row['total_terlambat'] }}</span>
                                        <span class="kt-mini-pill mp-i" title="Izin/Sakit/Haid (0)">{{ $row['total_izin'] }}</span>
                                        <span class="kt-mini-pill mp-a" title="Alpha (-1)">{{ $row['total_alpa'] }}</span>
                                    </div>
                                </td>

                                <td style="text-align:center;">
                                    <div class="kt-total-poin {{ $poinClass($row['total_poin']) }}">
                                        {{ $formatPoin($row['total_poin']) }}
                                    </div>
                                    <div class="kt-pct-sub">{{ $row['tingkat_ketertiban'] }}% hadir</div>
                                </td>

                                <td style="text-align:center;">
                                    <span class="kt-predikat-badge badge-{{ $row['predikat_badge'] }}">
                                        {{ $row['predikat'] }}
                                    </span>
                                </td>

                                <td style="text-align:center;">
                                    <button type="button"
                                            class="kt-detail-btn"
                                            onclick="event.stopPropagation(); openKtDetailModal({{ $row['siswa_id'] }}, {{ $rk }})"
                                            title="Lihat Riwayat Poin">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                        <span>Detail</span>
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
                            <div class="kt-m-sub">{{ implode(' • ', $mMeta) ?: $row['jenjang'] }}</div>
                        </div>
                        <div class="kt-m-score-box">
                            <div class="kt-m-score {{ $poinClass($row['total_poin']) }}">{{ $formatPoin($row['total_poin']) }}</div>
                            <div class="kt-m-score-lbl">poin</div>
                        </div>
                    </div>

                    <div class="kt-m-chips">
                        @if(!empty($components['sholat']))
                            <span class="kt-m-comp">Sholat: <strong class="{{ $poinClass($row['poin_sholat']) }}">{{ $formatPoin($row['poin_sholat']) }}</strong></span>
                        @endif
                        @if(!empty($components['sekolah']))
                            <span class="kt-m-comp">Sekolah: <strong class="{{ $poinClass($row['poin_sekolah']) }}">{{ $formatPoin($row['poin_sekolah']) }}</strong></span>
                        @endif
                        @if(!empty($components['pengajian']))
                            <span class="kt-m-comp">Pengajian: <strong class="{{ $poinClass($row['poin_pengajian']) }}">{{ $formatPoin($row['poin_pengajian']) }}</strong></span>
                        @endif
                    </div>

                    <div class="kt-m-bottom">
                        <div class="kt-htia-group">
                            <span class="kt-mini-pill mp-h">H:{{ $row['total_hadir'] }}</span>
                            <span class="kt-mini-pill mp-t">T:{{ $row['total_terlambat'] }}</span>
                            <span class="kt-mini-pill mp-i">I:{{ $row['total_izin'] }}</span>
                            <span class="kt-mini-pill mp-a">A:{{ $row['total_alpa'] }}</span>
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
    gap: 16px;
    width: 100%;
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
.kt-btn-excel svg, .kt-btn-pdf svg {
    width: 15px;
    height: 15px;
    flex-shrink: 0;
}
.kt-btn-excel {
    background: rgba(16, 185, 129, 0.12);
    color: #047857;
    border: 1px solid rgba(16, 185, 129, 0.35);
}
.kt-btn-excel:hover {
    background: #059669;
    color: #ffffff;
    border-color: #059669;
}
.kt-btn-pdf {
    background: #2563eb;
    color: #ffffff;
    border: 1px solid #2563eb;
    box-shadow: 0 2px 6px rgba(37, 99, 235, 0.2);
}
.kt-btn-pdf:hover {
    background: #1d4ed8;
    color: #ffffff;
}
.dark-mode .kt-btn-excel {
    background: rgba(16, 185, 129, 0.18);
    color: #34d399;
    border-color: rgba(16, 185, 129, 0.4);
}

/* Jenjang Tabs & Formula Bar */
.kt-jenjang-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
}
.kt-jenjang-tabs {
    display: flex;
    align-items: center;
    gap: 8px;
    overflow-x: auto;
    padding-bottom: 2px;
    max-width: 100%;
    -webkit-overflow-scrolling: touch;
}
.kt-jenjang-tab {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    padding: 8px 14px;
    border-radius: 12px;
    background: var(--bg-card, #ffffff);
    border: 1px solid var(--border-light, #e2e8f0);
    text-decoration: none !important;
    color: var(--text-primary, #0f172a);
    transition: all 0.15s ease;
    flex-shrink: 0;
}
.kt-jenjang-tab:hover {
    border-color: #93c5fd;
    background: #f8fafc;
}
.kt-jenjang-tab.active {
    background: #2563eb;
    border-color: #2563eb;
    color: #ffffff;
    box-shadow: 0 4px 12px rgba(37, 99, 235, 0.22);
}
.kt-tab-label {
    font-size: 13.5px;
    font-weight: 800;
    line-height: 1.2;
}
.kt-tab-sub {
    font-size: 10.5px;
    font-weight: 500;
    opacity: 0.78;
    margin-top: 2px;
}
.kt-jenjang-tab.active .kt-tab-sub {
    color: #dbeafe;
    opacity: 1;
}
.dark-mode .kt-jenjang-tab {
    background: #141c28;
    border-color: #263449;
    color: #e2e8f0;
}
.dark-mode .kt-jenjang-tab.active {
    background: #2563eb;
    border-color: #3b82f6;
    color: #ffffff;
}

.kt-formula-strip {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}
.kt-formula-chip {
    font-size: 11.5px;
    font-weight: 600;
    padding: 4px 9px;
    border-radius: 999px;
    white-space: nowrap;
}
.kt-formula-chip.chip-h { background: rgba(16, 185, 129, 0.12); color: #059669; }
.kt-formula-chip.chip-t { background: rgba(249, 115, 22, 0.12); color: #ea580c; }
.kt-formula-chip.chip-i { background: rgba(37, 99, 235, 0.12); color: #2563eb; }
.kt-formula-chip.chip-a { background: rgba(239, 68, 68, 0.12); color: #dc2626; }
.dark-mode .kt-formula-chip.chip-h { color: #34d399; }
.dark-mode .kt-formula-chip.chip-t { color: #fb923c; }
.dark-mode .kt-formula-chip.chip-i { color: #60a5fa; }
.dark-mode .kt-formula-chip.chip-a { color: #f87171; }

/* Filter Card */
.kt-filter-card {
    padding: 16px 18px !important;
}
.kt-filter-form {
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.kt-period-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    flex-wrap: wrap;
}
.kt-period-pills {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    background: var(--bg-page, #f1f5f9);
    padding: 4px;
    border-radius: 11px;
    border: 1px solid var(--border-light, #e2e8f0);
    flex-wrap: wrap;
}
.kt-period-pill {
    border: none;
    background: transparent;
    color: var(--text-secondary, #475569);
    font-size: 12.5px;
    font-weight: 700;
    padding: 6px 12px;
    border-radius: 8px;
    cursor: pointer;
    font-family: inherit;
    transition: all 0.15s ease;
}
.kt-period-pill:hover {
    color: var(--text-primary, #0f172a);
}
.kt-period-pill.active {
    background: #ffffff;
    color: #2563eb;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.1);
}
.dark-mode .kt-period-pills {
    background: #0f172a;
    border-color: #263449;
}
.dark-mode .kt-period-pill.active {
    background: #1e293b;
    color: #60a5fa;
}
.kt-custom-dates {
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}
.kt-date-input {
    width: auto !important;
    min-width: 138px;
    height: 36px;
    font-size: 12.5px;
    padding: 4px 10px;
}
.kt-date-sep {
    font-size: 12px;
    color: var(--text-secondary);
    font-weight: 600;
}
.kt-apply-date-btn {
    height: 36px;
    padding: 0 14px;
    font-size: 12.5px;
}
.kt-period-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12.5px;
    font-weight: 700;
    color: var(--text-secondary, #475569);
    background: var(--bg-page, #f8fafc);
    border: 1px solid var(--border-light, #e2e8f0);
    padding: 6px 12px;
    border-radius: 999px;
}
.kt-period-badge svg {
    width: 14px;
    height: 14px;
    color: #2563eb;
}

.kt-filter-controls {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}
.kt-filter-select {
    width: auto !important;
    min-width: 148px;
    height: 38px;
    font-size: 13px;
}
.kt-search-box {
    display: flex;
    align-items: center;
    flex: 1 1 220px;
    max-width: 340px;
    position: relative;
}
.kt-search-input {
    height: 38px;
    padding-right: 44px;
    font-size: 13px;
}
.kt-search-btn {
    position: absolute;
    right: 3px;
    top: 3px;
    height: 32px;
    width: 34px;
    padding: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 7px;
}
.kt-search-btn svg {
    width: 15px;
    height: 15px;
}
.kt-reset-btn {
    height: 38px;
    padding: 0 14px;
    display: inline-flex;
    align-items: center;
    font-size: 12.5px;
    text-decoration: none !important;
}

.kt-source-hint {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    font-size: 12px;
    line-height: 1.45;
    color: var(--text-secondary, #475569);
    background: rgba(37, 99, 235, 0.05);
    border: 1px solid rgba(37, 99, 235, 0.15);
    padding: 8px 12px;
    border-radius: 10px;
}
.kt-source-hint svg {
    width: 15px;
    height: 15px;
    color: #2563eb;
    flex-shrink: 0;
    margin-top: 2px;
}
.dark-mode .kt-source-hint {
    background: rgba(59, 130, 246, 0.1);
    border-color: rgba(59, 130, 246, 0.25);
    color: #cbd5e1;
}

/* KPI Grid */
.kt-kpi-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
}
.kt-kpi-card {
    display: flex;
    align-items: center;
    gap: 14px;
    background: var(--bg-card, #ffffff);
    border: 1px solid var(--border-light, #e2e8f0);
    border-radius: 16px;
    padding: 16px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
}
.dark-mode .kt-kpi-card {
    background: #141c28;
    border-color: #263449;
}
.kt-kpi-icon {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.kt-kpi-icon svg { width: 21px; height: 21px; }
.kt-kpi-icon.icon-blue    { background: rgba(37, 99, 235, 0.12); color: #2563eb; }
.kt-kpi-icon.icon-emerald { background: rgba(16, 185, 129, 0.12); color: #059669; }
.kt-kpi-icon.icon-amber   { background: rgba(245, 158, 11, 0.14); color: #d97706; }
.kt-kpi-icon.icon-rose    { background: rgba(239, 68, 68, 0.12); color: #dc2626; }
.kt-kpi-body {
    min-width: 0;
    flex: 1;
}
.kt-kpi-label {
    font-size: 11.5px;
    font-weight: 600;
    color: var(--text-secondary, #64748b);
    display: block;
}
.kt-kpi-value {
    font-size: 24px;
    font-weight: 800;
    line-height: 1.2;
    color: var(--text-primary, #0f172a);
    margin: 2px 0;
}
.kt-kpi-sub {
    font-size: 11.5px;
    color: var(--text-secondary, #64748b);
    display: block;
}
.kt-truncate {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

/* Spotlight Grid: Podium & Perlu Pembinaan */
.kt-spotlight-grid {
    display: grid;
    grid-template-columns: 1.25fr 1fr;
    gap: 16px;
}
.kt-spotlight-card {
    padding: 18px !important;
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
    font-size: 15.5px;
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
    padding: 4px 10px;
    border-radius: 999px;
    white-space: nowrap;
}
.kt-head-pill.pill-gold { background: rgba(245, 158, 11, 0.15); color: #b45309; }
.kt-head-pill.pill-rose { background: rgba(239, 68, 68, 0.14); color: #dc2626; }
.dark-mode .kt-head-pill.pill-gold { color: #fbbf24; }
.dark-mode .kt-head-pill.pill-rose { color: #f87171; }

/* Podium Stage */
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
    border-radius: 16px;
    border: 1px solid var(--border-light, #e2e8f0);
    background: var(--bg-page, #f8fafc);
    cursor: pointer;
    font-family: inherit;
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.kt-podium-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(15, 23, 42, 0.08);
}
.kt-podium-item.rank-1 {
    background: linear-gradient(180deg, rgba(254, 243, 199, 0.65) 0%, rgba(255, 255, 255, 0.95) 100%);
    border-color: #f59e0b;
    padding-top: 20px;
    padding-bottom: 18px;
}
.dark-mode .kt-podium-item {
    background: #1a2436;
    border-color: #2b3a52;
}
.dark-mode .kt-podium-item.rank-1 {
    background: linear-gradient(180deg, rgba(245, 158, 11, 0.2) 0%, rgba(26, 36, 54, 0.95) 100%);
    border-color: #d97706;
}
.kt-podium-medal {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 900;
    font-size: 13px;
    margin-bottom: 8px;
}
.kt-podium-medal.medal-1 { background: #f59e0b; color: #ffffff; width: 44px; height: 44px; box-shadow: 0 4px 12px rgba(245, 158, 11, 0.35); }
.kt-podium-medal.medal-1 svg { width: 22px; height: 22px; }
.kt-podium-medal.medal-2 { background: #94a3b8; color: #ffffff; }
.kt-podium-medal.medal-3 { background: #c27803; color: #ffffff; }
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
.kt-podium-meta {
    font-size: 11px;
    color: var(--text-secondary, #64748b);
    margin-top: 2px;
}
.kt-podium-score {
    font-size: 20px;
    font-weight: 900;
    margin-top: 8px;
    line-height: 1;
}
.kt-podium-score span {
    font-size: 11px;
    font-weight: 600;
    opacity: 0.75;
}
.kt-podium-mini {
    font-size: 11px;
    font-weight: 600;
    color: var(--text-secondary, #64748b);
    margin-top: 5px;
}

/* Perlu Pembinaan List */
.kt-pembinaan-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.kt-pembinaan-row {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    text-align: left;
    padding: 10px 12px;
    border-radius: 12px;
    background: rgba(239, 68, 68, 0.04);
    border: 1px solid rgba(239, 68, 68, 0.16);
    cursor: pointer;
    font-family: inherit;
    transition: all 0.15s ease;
}
.kt-pembinaan-row:hover {
    background: rgba(239, 68, 68, 0.09);
    border-color: rgba(239, 68, 68, 0.35);
}
.dark-mode .kt-pembinaan-row {
    background: rgba(239, 68, 68, 0.08);
    border-color: rgba(239, 68, 68, 0.25);
}
.kt-pembinaan-rank {
    font-size: 12px;
    font-weight: 800;
    color: #dc2626;
    min-width: 34px;
    text-align: center;
    background: rgba(239, 68, 68, 0.12);
    padding: 4px 6px;
    border-radius: 8px;
}
.kt-pembinaan-info {
    flex: 1;
    min-width: 0;
}
.kt-pembinaan-name {
    font-size: 13px;
    font-weight: 700;
    color: var(--text-primary, #0f172a);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.kt-pembinaan-meta {
    font-size: 11px;
    color: var(--text-secondary, #64748b);
}
.kt-pembinaan-right {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    flex-shrink: 0;
}
.kt-pembinaan-poin {
    font-size: 14px;
    font-weight: 900;
    line-height: 1.1;
}
.kt-pembinaan-alpha {
    font-size: 10.5px;
    font-weight: 700;
    color: #dc2626;
}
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

.kt-empty-mini {
    text-align: center;
    padding: 24px 12px;
    font-size: 13px;
    color: var(--text-secondary, #64748b);
}

/* Klasemen Card & Desktop Table */
.kt-klasemen-card {
    padding: 18px !important;
}
.kt-klasemen-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 14px;
    flex-wrap: wrap;
}
.kt-count-badge {
    font-size: 12px;
    font-weight: 700;
    padding: 4px 11px;
    border-radius: 999px;
    background: rgba(37, 99, 235, 0.1);
    color: #2563eb;
}
.dark-mode .kt-count-badge { color: #60a5fa; }

.kt-table-scroll {
    overflow-x: auto;
    border: 1px solid var(--border-light, #e2e8f0);
    border-radius: 12px;
}
.kt-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}
.kt-table thead th {
    background: #f8fafc;
    color: #475569;
    font-size: 11.5px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    padding: 11px 12px;
    border-bottom: 1px solid #e2e8f0;
    white-space: nowrap;
}
.dark-mode .kt-table thead th {
    background: #1a2436;
    color: #94a3b8;
    border-bottom-color: #2b3a52;
}
.kt-table tbody td {
    padding: 11px 12px;
    border-bottom: 1px solid #f1f5f9;
    vertical-align: middle;
}
.dark-mode .kt-table tbody td {
    border-bottom-color: #1e293b;
}
.kt-clickable-row {
    cursor: pointer;
    transition: background-color 0.12s ease;
}
.kt-clickable-row:hover {
    background: rgba(37, 99, 235, 0.04);
}
.kt-clickable-row.is-top3 {
    background: rgba(16, 185, 129, 0.03);
}
.dark-mode .kt-clickable-row:hover {
    background: rgba(59, 130, 246, 0.08);
}

.kt-rank-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    font-size: 12.5px;
    font-weight: 900;
    flex-shrink: 0;
}
.kt-rank-badge.rk-1 { background: #f59e0b; color: #ffffff; box-shadow: 0 2px 6px rgba(245, 158, 11, 0.35); }
.kt-rank-badge.rk-2 { background: #94a3b8; color: #ffffff; }
.kt-rank-badge.rk-3 { background: #c27803; color: #ffffff; }
.kt-rank-badge.rk-n { background: #f1f5f9; color: #475569; }
.dark-mode .kt-rank-badge.rk-n { background: #1e293b; color: #cbd5e1; }

.kt-student-name {
    font-weight: 700;
    color: var(--text-primary, #0f172a);
    font-size: 13.5px;
}
.kt-student-sub {
    font-size: 11.5px;
    color: var(--text-secondary, #64748b);
    margin-top: 2px;
}

.kt-poin-pos { color: #059669 !important; }
.kt-poin-neg { color: #dc2626 !important; }
.kt-poin-zero { color: #64748b !important; }
.dark-mode .kt-poin-pos { color: #34d399 !important; }
.dark-mode .kt-poin-neg { color: #f87171 !important; }
.dark-mode .kt-poin-zero { color: #94a3b8 !important; }

.kt-comp-poin {
    font-size: 14px;
    font-weight: 800;
}
.kt-comp-sub {
    font-size: 10.5px;
    color: var(--text-secondary, #64748b);
}
.kt-total-poin {
    font-size: 17px;
    font-weight: 900;
    line-height: 1.1;
}
.kt-pct-sub {
    font-size: 10.5px;
    color: var(--text-secondary, #64748b);
    margin-top: 2px;
}

.kt-htia-group {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    flex-wrap: wrap;
    justify-content: center;
}
.kt-mini-pill {
    font-size: 11px;
    font-weight: 700;
    padding: 2px 6px;
    border-radius: 6px;
    min-width: 24px;
    text-align: center;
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

.kt-detail-btn {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 5px 10px;
    border-radius: 8px;
    border: 1px solid var(--border-light, #cbd5e1);
    background: var(--bg-card, #ffffff);
    color: var(--text-primary, #334155);
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    font-family: inherit;
    transition: all 0.15s ease;
}
.kt-detail-btn:hover {
    background: #2563eb;
    border-color: #2563eb;
    color: #ffffff;
}
.kt-detail-btn svg { width: 13px; height: 13px; }
.dark-mode .kt-detail-btn {
    background: #1e293b;
    border-color: #334155;
    color: #e2e8f0;
}

.kt-empty-table {
    text-align: center;
    padding: 36px 16px !important;
    color: var(--text-secondary, #64748b);
    font-size: 13.5px;
}

/* Mobile Flutter Cards */
.kt-mobile-card-list {
    display: none;
    flex-direction: column;
    gap: 10px;
}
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
.kt-m-card.is-top3 {
    border-color: rgba(16, 185, 129, 0.45);
    background: rgba(16, 185, 129, 0.03);
}
.dark-mode .kt-m-card {
    background: #1a2436;
    border-color: #2b3a52;
}
.kt-m-top {
    display: flex;
    align-items: center;
    gap: 10px;
}
.kt-m-ident {
    flex: 1;
    min-width: 0;
}
.kt-m-name {
    font-size: 14px;
    font-weight: 800;
    color: var(--text-primary, #0f172a);
    line-height: 1.25;
}
.kt-m-sub {
    font-size: 11.5px;
    color: var(--text-secondary, #64748b);
    margin-top: 2px;
}
.kt-m-score-box {
    text-align: right;
    flex-shrink: 0;
}
.kt-m-score {
    font-size: 20px;
    font-weight: 900;
    line-height: 1;
}
.kt-m-score-lbl {
    font-size: 10px;
    font-weight: 600;
    color: var(--text-secondary, #64748b);
    text-transform: uppercase;
}
.kt-m-chips {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}
.kt-m-comp {
    font-size: 11.5px;
    background: var(--bg-card, #f8fafc);
    border: 1px solid var(--border-light, #e2e8f0);
    padding: 3px 8px;
    border-radius: 8px;
    color: var(--text-secondary, #475569);
}
.dark-mode .kt-m-comp {
    background: #0f172a;
    border-color: #263449;
    color: #cbd5e1;
}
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
.dark-mode .kt-modal-dialog {
    background: #141c28;
    border-color: #263449;
}
.kt-modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 16px 20px;
    border-bottom: 1px solid var(--border-light, #e2e8f0);
}
.kt-modal-head-left {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
}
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
.kt-modal-title {
    margin: 0;
    font-size: 16px;
    font-weight: 800;
    color: var(--text-primary, #0f172a);
}
.kt-modal-subtitle {
    margin: 2px 0 0;
    font-size: 12px;
    color: var(--text-secondary, #64748b);
}
.kt-modal-close {
    border: none;
    background: transparent;
    font-size: 26px;
    line-height: 1;
    color: var(--text-secondary, #64748b);
    cursor: pointer;
    padding: 2px 6px;
}
.kt-modal-body {
    padding: 18px 20px;
    overflow-y: auto;
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.kt-modal-footer {
    padding: 12px 20px;
    border-top: 1px solid var(--border-light, #e2e8f0);
    display: flex;
    justify-content: flex-end;
}
.kt-modal-loading {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    padding: 40px 12px;
    color: var(--text-secondary);
    font-size: 13.5px;
}
.kt-spinner {
    width: 18px;
    height: 18px;
    border: 2.5px solid #2563eb;
    border-right-color: transparent;
    border-radius: 50%;
    animation: ktSpin 0.7s linear infinite;
}
@keyframes ktSpin { to { transform: rotate(360deg); } }

.kt-modal-summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
    gap: 10px;
}
.kt-modal-stat-card {
    background: var(--bg-page, #f8fafc);
    border: 1px solid var(--border-light, #e2e8f0);
    border-radius: 12px;
    padding: 11px 12px;
}
.dark-mode .kt-modal-stat-card {
    background: #1a2436;
    border-color: #2b3a52;
}
.kt-modal-stat-label {
    font-size: 11px;
    font-weight: 700;
    color: var(--text-secondary, #64748b);
    text-transform: uppercase;
}
.kt-modal-stat-val {
    font-size: 20px;
    font-weight: 900;
    margin-top: 2px;
}
.kt-modal-stat-meta {
    font-size: 11px;
    color: var(--text-secondary, #64748b);
    margin-top: 2px;
}

.kt-modal-filter-tabs {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}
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
.kt-modal-ftab.active {
    background: #2563eb;
    border-color: #2563eb;
    color: #ffffff;
}

.kt-history-list {
    display: flex;
    flex-direction: column;
    gap: 7px;
}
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
.dark-mode .kt-history-item {
    background: #1a2436;
    border-color: #2b3a52;
}
.kt-history-left {
    min-width: 0;
    flex: 1;
}
.kt-history-title {
    font-size: 13px;
    font-weight: 700;
    color: var(--text-primary, #0f172a);
}
.kt-history-meta {
    font-size: 11.5px;
    color: var(--text-secondary, #64748b);
    margin-top: 2px;
}
.kt-history-right {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-shrink: 0;
}
.kt-history-poin {
    font-size: 13.5px;
    font-weight: 900;
    min-width: 30px;
    text-align: right;
}

/* Responsive Breakpoints */
@media (max-width: 1100px) {
    .kt-kpi-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .kt-spotlight-grid {
        grid-template-columns: 1fr;
    }
}
@media (max-width: 768px) {
    .kt-desktop-table-wrap {
        display: none !important;
    }
    .kt-mobile-card-list {
        display: flex !important;
    }
    .kt-kpi-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    .kt-kpi-card {
        padding: 12px;
        gap: 10px;
    }
    .kt-kpi-icon {
        width: 36px;
        height: 36px;
    }
    .kt-kpi-value {
        font-size: 19px;
    }
    .kt-podium-stage {
        gap: 7px;
    }
    .kt-podium-item {
        padding: 10px 6px;
    }
    .kt-podium-name {
        font-size: 11.5px;
    }
    .kt-podium-score {
        font-size: 16px;
    }
    .kt-filter-select {
        flex: 1 1 130px;
    }
    .kt-search-box {
        max-width: none;
        flex: 1 1 100%;
    }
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
        document.getElementById('ktModalSubtitle').textContent = metaParts.join(' • ');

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
                    <div class="kt-modal-stat-meta">H:${sum.sholat.h} • T:${sum.sholat.t} • I:${sum.sholat.i} • A:${sum.sholat.a}</div>
                </div>
            `;
        }
        if (comp.sekolah && sum.sekolah) {
            cardsHtml += `
                <div class="kt-modal-stat-card">
                    <div class="kt-modal-stat-label">Sekolah</div>
                    <div class="kt-modal-stat-val ${poinCls(sum.sekolah.poin)}">${fmtPoin(sum.sekolah.poin)}</div>
                    <div class="kt-modal-stat-meta">H:${sum.sekolah.h} • T:${sum.sekolah.t} • I:${sum.sekolah.i} • A:${sum.sekolah.a}</div>
                </div>
            `;
        }
        if (comp.pengajian && sum.pengajian) {
            cardsHtml += `
                <div class="kt-modal-stat-card">
                    <div class="kt-modal-stat-label">Pengajian</div>
                    <div class="kt-modal-stat-val ${poinCls(sum.pengajian.poin)}">${fmtPoin(sum.pengajian.poin)}</div>
                    <div class="kt-modal-stat-meta">H:${sum.pengajian.h} • T:${sum.pengajian.t} • I:${sum.pengajian.i} • A:${sum.pengajian.a}</div>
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
                    <div class="kt-history-meta">${escapeHtml(item.tanggal_label)} • ${escapeHtml(item.kategori_label)} • ${escapeHtml(item.keterangan)}</div>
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
