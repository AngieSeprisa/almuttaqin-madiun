@php
    $pickerId = $pickerId ?? 'ujianExamPicker';
    $actionRoute = $actionRoute ?? route('ujian.nilai');
    $badgeText = $badgeText ?? 'Pilih Ujian';
    $titleText = $titleText ?? 'Pilih Ujian yang Ingin Ditampilkan';
    $subtitleText = $subtitleText ?? 'Saring cepat berdasarkan kelas, mata pelajaran, atau ketik langsung di kotak pencarian.';
    $kelasSelectId = $kelasSelectId ?? ($pickerId . '_kelas');
    $mapelSelectId = $mapelSelectId ?? ($pickerId . '_mapel');
    $allList = ($allUjians ?? $ujians ?? collect())->values();
    $filterKelasId = $filterKelasId ?? null;
    $filterMapelId = $filterMapelId ?? null;

    $sudahAdaNilaiTotal = $allList->filter(fn ($item) => (int) ($item->peserta_hasils_count ?? $item->hasils_count ?? 0) > 0)->count();

    $activeKelasLabel = $ujian?->kelas?->nama_kelas ?? '-';
    $activeMapelLabel = $ujian?->mapel?->mata_pelajaran ?? 'Pilih Ujian';
    $activeUjianNama = $ujian?->nama_ujian ?? 'Belum ada ujian dipilih';
    $activeSoalLabel = $ujian ? ($ujian->ringkasan_soal . ($ujian->hasPg() ? " ({$ujian->jumlah_opsi} Opsi)" : '')) : '';
    $activeGuruLabel = $ujian?->guru?->name ?? '-';
    $activePesertaCount = $ujian ? (int) ($ujian->peserta_hasils_count ?? $ujian->hasils_count ?? 0) : 0;

    $pickerItemsJson = $allList->map(function ($u) {
        $kelasNama = $u->kelas?->nama_kelas ?? 'Tanpa Kelas';
        $lembagaTag = $u->kelas?->lembaga?->singkatan ?: ($u->kelas?->jenjang ?: '');
        $groupLabel = $lembagaTag !== '' ? "Kelas {$kelasNama} • {$lembagaTag}" : "Kelas {$kelasNama}";
        $mapelNama = $u->mapel?->mata_pelajaran ?? 'Mata Pelajaran -';
        $soalInfo = $u->ringkasan_soal . ($u->hasPg() ? " ({$u->jumlah_opsi} Opsi)" : '');
        $count = (int) ($u->peserta_hasils_count ?? $u->hasils_count ?? 0);

        return [
            'id'          => (int) $u->id,
            'kelas_id'    => $u->kelas_id ? (int) $u->kelas_id : 0,
            'mapel_id'    => $u->mapel_id ? (int) $u->mapel_id : 0,
            'kelas'       => $kelasNama,
            'group_label' => $groupLabel,
            'mapel'       => $mapelNama,
            'nama'        => $u->nama_ujian,
            'kode'        => $u->kode_ujian,
            'guru'        => $u->guru?->name ?? '-',
            'soal'        => $soalInfo,
            'count'       => $count,
            'search'      => strtolower("{$kelasNama} {$lembagaTag} {$mapelNama} {$u->nama_ujian} {$u->kode_ujian} " . ($u->guru?->name ?? '')),
        ];
    })->values()->all();
@endphp

@once
<style>
    .ep-card {
        background: var(--bg-surface, #ffffff);
        border: 1px solid var(--border-light, #e2e8f0);
        border-radius: 14px;
        padding: 16px 20px;
        margin-bottom: 18px;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
        position: relative;
    }
    .ep-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 13px;
    }
    .ep-head-left {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }
    .ep-step-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 999px;
        background: #eff6ff;
        color: #1d4ed8;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        white-space: nowrap;
        flex-shrink: 0;
    }
    .ep-title {
        font-size: 14px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.25;
    }
    .ep-subtitle {
        font-size: 12px;
        color: #64748b;
        margin-top: 2px;
    }
    .ep-head-meta {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        font-size: 12px;
        color: #64748b;
    }
    .ep-meta-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 9px;
        border-radius: 999px;
        background: #f1f5f9;
        color: #334155;
        font-weight: 700;
        font-size: 11.5px;
    }
    .ep-meta-chip-green {
        background: #ecfdf5;
        color: #047857;
    }
    .ep-reset-btn {
        border: none;
        background: #fef2f2;
        color: #dc2626;
        font-size: 11.5px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 999px;
        cursor: pointer;
        display: none;
        align-items: center;
        gap: 4px;
    }
    .ep-reset-btn:hover {
        background: #fee2e2;
    }

    .ep-controls {
        display: grid;
        grid-template-columns: 168px 215px minmax(0, 1fr);
        gap: 10px;
        align-items: stretch;
    }
    @media (max-width: 960px) {
        .ep-controls {
            grid-template-columns: 1fr 1fr;
        }
        .ep-picker-col {
            grid-column: 1 / -1;
        }
    }
    @media (max-width: 520px) {
        .ep-controls {
            grid-template-columns: 1fr;
        }
    }
    .ep-col {
        display: flex;
        flex-direction: column;
        min-width: 0;
    }
    .ep-label {
        font-size: 11px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        margin-bottom: 5px;
    }
    .ep-filter-select {
        width: 100%;
        height: 52px;
        padding: 0 34px 0 12px;
        font-size: 13px;
        font-weight: 600;
        color: #0f172a;
        background-color: #f8fafc;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 10px center;
        background-size: 15px 15px;
        border: 1.5px solid #dbe2ea;
        border-radius: 11px;
        appearance: none;
        -webkit-appearance: none;
        cursor: pointer;
        transition: all 0.15s ease;
        box-sizing: border-box;
    }
    .ep-filter-select:hover {
        border-color: #93c5fd;
        background-color: #ffffff;
    }
    .ep-filter-select:focus {
        outline: none;
        border-color: #0052FF;
        background-color: #ffffff;
        box-shadow: 0 0 0 3px rgba(0, 82, 255, 0.12);
    }
    .ep-filter-select.has-value {
        border-color: #60a5fa;
        background-color: #eff6ff;
        color: #1e40af;
    }

    /* Rich Dropdown Trigger */
    .ep-dropdown-wrap {
        position: relative;
        width: 100%;
    }
    .ep-trigger {
        width: 100%;
        min-height: 52px;
        padding: 7px 14px;
        border-radius: 11px;
        border: 1.5px solid #93c5fd;
        background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        cursor: pointer;
        text-align: left;
        transition: all 0.16s ease;
        box-sizing: border-box;
    }
    .ep-trigger:hover {
        border-color: #0052FF;
        box-shadow: 0 3px 10px rgba(0, 82, 255, 0.09);
    }
    .ep-dropdown-wrap.is-open .ep-trigger {
        border-color: #0052FF;
        box-shadow: 0 0 0 3px rgba(0, 82, 255, 0.14);
        background: #ffffff;
    }
    .ep-trigger-main {
        min-width: 0;
        flex: 1;
    }
    .ep-trigger-top {
        display: flex;
        align-items: center;
        gap: 7px;
        flex-wrap: nowrap;
        min-width: 0;
    }
    .ep-kelas-pill {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 6px;
        background: #1d4ed8;
        color: #ffffff;
        font-size: 11px;
        font-weight: 800;
        white-space: nowrap;
        flex-shrink: 0;
    }
    .ep-mapel-name {
        font-size: 13.5px;
        font-weight: 800;
        color: #0f172a;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .ep-trigger-sub {
        font-size: 11.5px;
        color: #64748b;
        margin-top: 2px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .ep-trigger-right {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-shrink: 0;
    }
    .ep-count-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
    }
    .ep-count-pill.has-score {
        background: #dcfce7;
        color: #166534;
    }
    .ep-count-pill.empty-score {
        background: #f1f5f9;
        color: #64748b;
    }
    .ep-chevron {
        color: #475569;
        transition: transform 0.18s ease;
        flex-shrink: 0;
    }
    .ep-dropdown-wrap.is-open .ep-chevron {
        transform: rotate(180deg);
        color: #0052FF;
    }

    /* Elevated Popover Panel */
    .ep-panel {
        position: absolute;
        top: calc(100% + 6px);
        left: 0;
        right: 0;
        z-index: 950;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 14px;
        box-shadow: 0 18px 40px -8px rgba(15, 23, 42, 0.2), 0 4px 12px rgba(15, 23, 42, 0.06);
        display: none;
        flex-direction: column;
        overflow: hidden;
    }
    .ep-dropdown-wrap.is-open .ep-panel {
        display: flex;
    }
    .ep-panel-top {
        padding: 10px 12px;
        border-bottom: 1px solid #e2e8f0;
        background: #f8fafc;
    }
    .ep-search-wrap {
        position: relative;
        display: flex;
        align-items: center;
    }
    .ep-search-icon {
        position: absolute;
        left: 11px;
        color: #94a3b8;
        pointer-events: none;
    }
    .ep-search-input {
        width: 100%;
        padding: 8px 32px 8px 34px;
        border-radius: 9px;
        border: 1.5px solid #cbd5e1;
        background: #ffffff;
        font-size: 13px;
        color: #0f172a;
        box-sizing: border-box;
    }
    .ep-search-input:focus {
        outline: none;
        border-color: #0052FF;
        box-shadow: 0 0 0 3px rgba(0, 82, 255, 0.1);
    }
    .ep-search-clear {
        position: absolute;
        right: 8px;
        border: none;
        background: #e2e8f0;
        color: #475569;
        width: 20px;
        height: 20px;
        border-radius: 50%;
        font-size: 13px;
        line-height: 1;
        cursor: pointer;
        display: none;
        align-items: center;
        justify-content: center;
    }
    .ep-status-tabs {
        display: flex;
        align-items: center;
        gap: 6px;
        margin-top: 8px;
        flex-wrap: wrap;
    }
    .ep-status-tab {
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #475569;
        font-size: 11.5px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 999px;
        cursor: pointer;
        transition: all 0.14s ease;
    }
    .ep-status-tab:hover {
        border-color: #93c5fd;
        color: #1d4ed8;
    }
    .ep-status-tab.active {
        background: #0052FF;
        border-color: #0052FF;
        color: #ffffff;
    }
    .ep-status-tab.ep-tab-green.active {
        background: #059669;
        border-color: #059669;
        color: #ffffff;
    }

    .ep-list {
        max-height: 360px;
        overflow-y: auto;
        padding: 6px;
    }
    .ep-group-hdr {
        position: sticky;
        top: -6px;
        z-index: 2;
        padding: 6px 10px;
        margin: 4px 0 3px;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        color: #475569;
        background: #f1f5f9;
        border-radius: 7px;
    }
    .ep-item {
        width: 100%;
        border: 1px solid transparent;
        background: transparent;
        border-radius: 10px;
        padding: 9px 11px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        text-align: left;
        cursor: pointer;
        transition: background 0.12s ease, border-color 0.12s ease;
        margin-bottom: 2px;
        box-sizing: border-box;
    }
    .ep-item:hover,
    .ep-item.is-focused {
        background: #f0f7ff;
        border-color: #bfdbfe;
    }
    .ep-item.is-selected {
        background: #eff6ff;
        border-color: #60a5fa;
    }
    .ep-item-left {
        display: flex;
        align-items: flex-start;
        gap: 9px;
        min-width: 0;
        flex: 1;
    }
    .ep-item-check {
        width: 18px;
        height: 18px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        margin-top: 2px;
        color: #ffffff;
        background: #0052FF;
    }
    .ep-item-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #cbd5e1;
        flex-shrink: 0;
        margin: 7px 5px 0;
    }
    .ep-item-dot.has-score {
        background: #10b981;
    }
    .ep-item-text {
        min-width: 0;
        flex: 1;
    }
    .ep-item-mapel {
        font-size: 13.5px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.25;
    }
    .ep-item-sub {
        font-size: 11.5px;
        color: #64748b;
        margin-top: 2px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .ep-item-badges {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-shrink: 0;
    }
    .ep-item-kelas {
        padding: 2px 7px;
        border-radius: 6px;
        background: #e0e7ff;
        color: #3730a3;
        font-size: 11px;
        font-weight: 800;
    }
    .ep-empty {
        padding: 28px 16px;
        text-align: center;
        color: #64748b;
        font-size: 13px;
    }

    /* Dark Mode Support */
    body.dark-mode .ep-card,
    html.dark-mode .ep-card {
        background: #141c28;
        border-color: #263244;
    }
    body.dark-mode .ep-title,
    html.dark-mode .ep-title,
    body.dark-mode .ep-mapel-name,
    html.dark-mode .ep-mapel-name,
    body.dark-mode .ep-item-mapel,
    html.dark-mode .ep-item-mapel {
        color: #f8fafc;
    }
    body.dark-mode .ep-filter-select,
    html.dark-mode .ep-filter-select,
    body.dark-mode .ep-trigger,
    html.dark-mode .ep-trigger,
    body.dark-mode .ep-panel,
    html.dark-mode .ep-panel,
    body.dark-mode .ep-search-input,
    html.dark-mode .ep-search-input {
        background: #0f172a;
        border-color: #334155;
        color: #f8fafc;
    }
    body.dark-mode .ep-panel-top,
    html.dark-mode .ep-panel-top,
    body.dark-mode .ep-group-hdr,
    html.dark-mode .ep-group-hdr {
        background: #1e293b;
        border-color: #334155;
        color: #cbd5e1;
    }
    body.dark-mode .ep-item:hover,
    html.dark-mode .ep-item:hover,
    body.dark-mode .ep-item.is-selected,
    html.dark-mode .ep-item.is-selected {
        background: #1e293b;
        border-color: #3b82f6;
    }
</style>
@endonce

<div class="ep-card" id="{{ $pickerId }}Card" data-exam-picker="{{ $pickerId }}">
    <div class="ep-head">
        <div class="ep-head-left">
            <span class="ep-step-badge">{{ $badgeText }}</span>
            <div style="min-width:0;">
                <div class="ep-title">{{ $titleText }}</div>
                <div class="ep-subtitle">{{ $subtitleText }}</div>
            </div>
        </div>
        <div class="ep-head-meta">
            <span class="ep-meta-chip"><span id="{{ $pickerId }}VisibleCount">{{ $allList->count() }}</span> / {{ $allList->count() }} Ujian</span>
            <span class="ep-meta-chip ep-meta-chip-green">{{ $sudahAdaNilaiTotal }} Sudah Ada Nilai</span>
            <button type="button" id="{{ $pickerId }}ResetBtn" class="ep-reset-btn" onclick="window.examPickerReset('{{ $pickerId }}')">
                &times; Reset Filter
            </button>
        </div>
    </div>

    <div class="ep-controls">
        {{-- Filter Kelas --}}
        <div class="ep-col">
            <label for="{{ $kelasSelectId }}" class="ep-label">Filter Kelas</label>
            <select id="{{ $kelasSelectId }}"
                    name="filter_kelas_id"
                    class="ep-filter-select no-fi-select {{ !empty($filterKelasId) ? 'has-value' : '' }}"
                    onchange="window.examPickerFilterChanged('{{ $pickerId }}', true)">
                <option value="">Semua Kelas</option>
                @foreach(($kelasOptions ?? collect()) as $kOpt)
                    <option value="{{ $kOpt->id }}" {{ (int) ($filterKelasId ?? 0) === (int) $kOpt->id ? 'selected' : '' }}>
                        Kelas {{ $kOpt->nama_kelas }}
                    </option>
                @endforeach
            </select>
        </div>

        {{-- Filter Mata Pelajaran --}}
        <div class="ep-col">
            <label for="{{ $mapelSelectId }}" class="ep-label">Filter Mata Pelajaran</label>
            <select id="{{ $mapelSelectId }}"
                    name="filter_mapel_id"
                    class="ep-filter-select no-fi-select {{ !empty($filterMapelId) ? 'has-value' : '' }}"
                    onchange="window.examPickerFilterChanged('{{ $pickerId }}', true)">
                <option value="">Semua Mapel</option>
                @foreach(($mapelOptions ?? collect()) as $mOpt)
                    <option value="{{ $mOpt->id }}" {{ (int) ($filterMapelId ?? 0) === (int) $mOpt->id ? 'selected' : '' }}>
                        {{ $mOpt->mata_pelajaran }}
                    </option>
                @endforeach
            </select>
        </div>

        {{-- Rich Dropdown Pilih Ujian --}}
        <div class="ep-col ep-picker-col">
            <label class="ep-label" for="{{ $pickerId }}Trigger">Ujian Aktif (Klik untuk Ganti)</label>
            <div class="ep-dropdown-wrap" id="{{ $pickerId }}Wrap">
                <button type="button"
                        id="{{ $pickerId }}Trigger"
                        class="ep-trigger"
                        aria-haspopup="listbox"
                        aria-expanded="false"
                        onclick="window.examPickerToggle('{{ $pickerId }}')">
                    <div class="ep-trigger-main">
                        <div class="ep-trigger-top">
                            @if($ujian)
                                <span class="ep-kelas-pill">Kelas {{ $activeKelasLabel }}</span>
                                <span class="ep-mapel-name">{{ $activeMapelLabel }}</span>
                            @else
                                <span class="ep-mapel-name" style="color:#64748b;">-- Pilih Ujian --</span>
                            @endif
                        </div>
                        <div class="ep-trigger-sub">
                            @if($ujian)
                                {{ $activeUjianNama }} &bull; {{ $activeSoalLabel }} &bull; Guru: {{ $activeGuruLabel }}
                            @else
                                Klik di sini untuk mencari dan memilih ujian
                            @endif
                        </div>
                    </div>
                    <div class="ep-trigger-right">
                        @if($ujian)
                            <span class="ep-count-pill {{ $activePesertaCount > 0 ? 'has-score' : 'empty-score' }}">
                                @if($activePesertaCount > 0)
                                    &#10003; {{ $activePesertaCount }} Siswa
                                @else
                                    0 Siswa
                                @endif
                            </span>
                        @endif
                        <svg class="ep-chevron" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </div>
                </button>

                <div class="ep-panel" id="{{ $pickerId }}Panel" role="listbox" aria-label="Daftar Ujian">
                    <div class="ep-panel-top">
                        <div class="ep-search-wrap">
                            <svg class="ep-search-icon" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2">
                                <circle cx="11" cy="11" r="8"></circle>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                            </svg>
                            <input type="text"
                                   id="{{ $pickerId }}Search"
                                   class="ep-search-input"
                                   placeholder="Cari mapel, kelas, nama ujian, atau guru..."
                                   autocomplete="off"
                                   oninput="window.examPickerRender('{{ $pickerId }}')"
                                   onkeydown="window.examPickerKeydown(event, '{{ $pickerId }}')">
                            <button type="button"
                                    id="{{ $pickerId }}SearchClear"
                                    class="ep-search-clear"
                                    title="Hapus pencarian"
                                    onclick="window.examPickerClearSearch('{{ $pickerId }}')">&times;</button>
                        </div>

                        <div class="ep-status-tabs">
                            <button type="button" class="ep-status-tab active" data-ep-tab="all" onclick="window.examPickerSetStatus('{{ $pickerId }}', 'all')">
                                Semua (<span id="{{ $pickerId }}TabAll">0</span>)
                            </button>
                            <button type="button" class="ep-status-tab ep-tab-green" data-ep-tab="scored" onclick="window.examPickerSetStatus('{{ $pickerId }}', 'scored')">
                                Sudah Ada Nilai (<span id="{{ $pickerId }}TabScored">0</span>)
                            </button>
                            <button type="button" class="ep-status-tab" data-ep-tab="empty" onclick="window.examPickerSetStatus('{{ $pickerId }}', 'empty')">
                                Belum Ada Nilai (<span id="{{ $pickerId }}TabEmpty">0</span>)
                            </button>
                        </div>
                    </div>

                    <div class="ep-list" id="{{ $pickerId }}List"></div>
                </div>
            </div>
        </div>
    </div>
</div>

@once
<script>
    window.__examPickers = window.__examPickers || {};

    function epEscHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    window.examPickerInit = function (cfg) {
        window.__examPickers[cfg.id] = Object.assign({
            statusMode: 'all',
            focusedIdx: -1,
            visibleItems: [],
        }, cfg);
        window.examPickerRender(cfg.id);
    };

    window.examPickerToggle = function (id, forceOpen) {
        const wrap = document.getElementById(id + 'Wrap');
        const trigger = document.getElementById(id + 'Trigger');
        const search = document.getElementById(id + 'Search');
        if (!wrap) return;

        const shouldOpen = forceOpen !== undefined ? Boolean(forceOpen) : !wrap.classList.contains('is-open');

        // Tutup picker lain jika ada lebih dari satu di halaman
        Object.keys(window.__examPickers).forEach(otherId => {
            if (otherId !== id) {
                const otherWrap = document.getElementById(otherId + 'Wrap');
                const otherTrig = document.getElementById(otherId + 'Trigger');
                if (otherWrap) otherWrap.classList.remove('is-open');
                if (otherTrig) otherTrig.setAttribute('aria-expanded', 'false');
            }
        });

        wrap.classList.toggle('is-open', shouldOpen);
        if (trigger) trigger.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');

        if (shouldOpen) {
            window.examPickerRender(id);
            if (search) {
                setTimeout(() => { search.focus(); }, 30);
            }
            const activeItem = document.querySelector('#' + id + 'List .ep-item.is-selected');
            if (activeItem && typeof activeItem.scrollIntoView === 'function') {
                setTimeout(() => { activeItem.scrollIntoView({ block: 'nearest' }); }, 40);
            }
        }
    };

    window.examPickerFilterChanged = function (id, openAfter) {
        const cfg = window.__examPickers[id];
        if (!cfg) return;
        const kEl = document.getElementById(cfg.kelasSelectId);
        const mEl = document.getElementById(cfg.mapelSelectId);
        if (kEl) kEl.classList.toggle('has-value', Boolean(kEl.value));
        if (mEl) mEl.classList.toggle('has-value', Boolean(mEl.value));

        window.examPickerRender(id);
        if (openAfter) {
            window.examPickerToggle(id, true);
        }
    };

    window.examPickerSetStatus = function (id, mode) {
        const cfg = window.__examPickers[id];
        if (!cfg) return;
        cfg.statusMode = mode;
        const panel = document.getElementById(id + 'Panel');
        if (panel) {
            panel.querySelectorAll('.ep-status-tab').forEach(btn => {
                btn.classList.toggle('active', btn.getAttribute('data-ep-tab') === mode);
            });
        }
        window.examPickerRender(id);
    };

    window.examPickerClearSearch = function (id) {
        const search = document.getElementById(id + 'Search');
        if (search) {
            search.value = '';
            search.focus();
        }
        window.examPickerRender(id);
    };

    window.examPickerReset = function (id) {
        const cfg = window.__examPickers[id];
        if (!cfg) return;
        const kEl = document.getElementById(cfg.kelasSelectId);
        const mEl = document.getElementById(cfg.mapelSelectId);
        const search = document.getElementById(id + 'Search');
        if (kEl) { kEl.value = ''; kEl.classList.remove('has-value'); }
        if (mEl) { mEl.value = ''; mEl.classList.remove('has-value'); }
        if (search) search.value = '';
        cfg.statusMode = 'all';
        const panel = document.getElementById(id + 'Panel');
        if (panel) {
            panel.querySelectorAll('.ep-status-tab').forEach(btn => {
                btn.classList.toggle('active', btn.getAttribute('data-ep-tab') === 'all');
            });
        }
        window.examPickerRender(id);
    };

    window.examPickerSelect = function (id, ujianId) {
        const cfg = window.__examPickers[id];
        if (!cfg || !ujianId) return;
        const kEl = document.getElementById(cfg.kelasSelectId);
        const mEl = document.getElementById(cfg.mapelSelectId);
        const params = new URLSearchParams();
        params.set('ujian_id', String(ujianId));
        if (kEl && kEl.value) params.set('filter_kelas_id', kEl.value);
        if (mEl && mEl.value) params.set('filter_mapel_id', mEl.value);
        const sep = cfg.actionRoute.indexOf('?') !== -1 ? '&' : '?';
        window.location.href = cfg.actionRoute + sep + params.toString();
    };

    window.examPickerRender = function (id) {
        const cfg = window.__examPickers[id];
        if (!cfg) return;

        const kEl = document.getElementById(cfg.kelasSelectId);
        const mEl = document.getElementById(cfg.mapelSelectId);
        const searchEl = document.getElementById(id + 'Search');
        const clearBtn = document.getElementById(id + 'SearchClear');
        const resetBtn = document.getElementById(id + 'ResetBtn');
        const listEl = document.getElementById(id + 'List');
        if (!listEl) return;

        const kelasVal = kEl ? Number(kEl.value || 0) : 0;
        const mapelVal = mEl ? Number(mEl.value || 0) : 0;
        const query = (searchEl ? searchEl.value : '').trim().toLowerCase();

        if (clearBtn) clearBtn.style.display = query ? 'inline-flex' : 'none';
        if (resetBtn) {
            const hasAnyFilter = Boolean(kelasVal || mapelVal || query || cfg.statusMode !== 'all');
            resetBtn.style.display = hasAnyFilter ? 'inline-flex' : 'none';
        }

        // Saring berdasarkan kelas, mapel, dan kata kunci terlebih dahulu untuk menghitung jumlah per tab status
        const baseFiltered = cfg.items.filter(item => {
            if (kelasVal && item.kelas_id !== kelasVal) return false;
            if (mapelVal && item.mapel_id !== mapelVal) return false;
            if (query && item.search.indexOf(query) === -1) return false;
            return true;
        });

        const scoredCount = baseFiltered.filter(it => it.count > 0).length;
        const emptyCount = baseFiltered.length - scoredCount;

        const tAll = document.getElementById(id + 'TabAll');
        const tScored = document.getElementById(id + 'TabScored');
        const tEmpty = document.getElementById(id + 'TabEmpty');
        const visEl = document.getElementById(id + 'VisibleCount');
        if (tAll) tAll.textContent = String(baseFiltered.length);
        if (tScored) tScored.textContent = String(scoredCount);
        if (tEmpty) tEmpty.textContent = String(emptyCount);

        const finalItems = baseFiltered.filter(item => {
            if (cfg.statusMode === 'scored') return item.count > 0;
            if (cfg.statusMode === 'empty') return item.count === 0;
            return true;
        });

        if (visEl) visEl.textContent = String(finalItems.length);
        cfg.visibleItems = finalItems;
        cfg.focusedIdx = -1;

        if (finalItems.length === 0) {
            listEl.innerHTML = `
                <div class="ep-empty">
                    <div style="font-weight:700; color:#334155; margin-bottom:4px;">Tidak ada ujian yang cocok</div>
                    <div style="font-size:12px;">Coba ubah filter kelas/mapel atau hapus kata pencarian.</div>
                </div>
            `;
            return;
        }

        // Kelompokkan rapi per kelas
        const groups = [];
        const groupMap = {};
        finalItems.forEach((item, flatIdx) => {
            if (!groupMap[item.group_label]) {
                groupMap[item.group_label] = [];
                groups.push({ label: item.group_label, items: groupMap[item.group_label] });
            }
            groupMap[item.group_label].push({ item, flatIdx });
        });

        let html = '';
        groups.forEach(grp => {
            html += `<div class="ep-group-hdr">${epEscHtml(grp.label)}</div>`;
            grp.items.forEach(({ item, flatIdx }) => {
                const isSel = Number(cfg.activeUjianId) === item.id;
                const leadIcon = isSel
                    ? `<span class="ep-item-check" aria-hidden="true"><svg viewBox="0 0 24 24" width="11" height="11" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"></polyline></svg></span>`
                    : `<span class="ep-item-dot ${item.count > 0 ? 'has-score' : ''}" aria-hidden="true"></span>`;

                const countBadge = item.count > 0
                    ? `<span class="ep-count-pill has-score">&#10003; ${item.count} Siswa</span>`
                    : `<span class="ep-count-pill empty-score">0 Siswa</span>`;

                html += `
                    <button type="button"
                            class="ep-item ${isSel ? 'is-selected' : ''}"
                            role="option"
                            aria-selected="${isSel ? 'true' : 'false'}"
                            data-ep-idx="${flatIdx}"
                            onclick="window.examPickerSelect('${epEscHtml(id)}', ${item.id})">
                        <div class="ep-item-left">
                            ${leadIcon}
                            <div class="ep-item-text">
                                <div class="ep-item-mapel">${epEscHtml(item.mapel)}</div>
                                <div class="ep-item-sub">${epEscHtml(item.nama)} &bull; ${epEscHtml(item.soal)} &bull; ${epEscHtml(item.guru)}</div>
                            </div>
                        </div>
                        <div class="ep-item-badges">
                            <span class="ep-item-kelas">${epEscHtml(item.kelas)}</span>
                            ${countBadge}
                        </div>
                    </button>
                `;
            });
        });

        listEl.innerHTML = html;
    };

    window.examPickerKeydown = function (e, id) {
        const cfg = window.__examPickers[id];
        if (!cfg) return;
        const listEl = document.getElementById(id + 'List');
        if (!listEl) return;

        if (e.key === 'Escape') {
            e.preventDefault();
            window.examPickerToggle(id, false);
            return;
        }

        const total = cfg.visibleItems.length;
        if (total === 0) return;

        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            if (e.key === 'ArrowDown') {
                cfg.focusedIdx = (cfg.focusedIdx + 1) % total;
            } else {
                cfg.focusedIdx = cfg.focusedIdx <= 0 ? (total - 1) : (cfg.focusedIdx - 1);
            }
            listEl.querySelectorAll('.ep-item').forEach(el => {
                const idx = Number(el.getAttribute('data-ep-idx'));
                const isFoc = idx === cfg.focusedIdx;
                el.classList.toggle('is-focused', isFoc);
                if (isFoc && typeof el.scrollIntoView === 'function') {
                    el.scrollIntoView({ block: 'nearest' });
                }
            });
        } else if (e.key === 'Enter') {
            e.preventDefault();
            const target = cfg.focusedIdx >= 0 ? cfg.visibleItems[cfg.focusedIdx] : cfg.visibleItems[0];
            if (target) {
                window.examPickerSelect(id, target.id);
            }
        }
    };

    document.addEventListener('click', function (e) {
        Object.keys(window.__examPickers || {}).forEach(id => {
            const card = document.getElementById(id + 'Card');
            const wrap = document.getElementById(id + 'Wrap');
            if (wrap && wrap.classList.contains('is-open') && card && !card.contains(e.target)) {
                window.examPickerToggle(id, false);
            }
        });
    });
</script>
@endonce

<script>
    (function () {
        const initFn = function () {
            if (typeof window.examPickerInit === 'function') {
                window.examPickerInit({
                    id: @json($pickerId),
                    actionRoute: @json($actionRoute),
                    kelasSelectId: @json($kelasSelectId),
                    mapelSelectId: @json($mapelSelectId),
                    activeUjianId: {{ $ujian ? (int) $ujian->id : 0 }},
                    items: @json($pickerItemsJson),
                });
            }
        };
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initFn);
        } else {
            initFn();
        }
    })();
</script>
