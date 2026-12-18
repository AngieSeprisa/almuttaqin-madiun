@extends('layouts.app')

@section('title', 'Live Kiosk: ' . $event->nama_event)

@section('header-actions')
<div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
    <a href="{{ route('perizinan.sambang.event.index') }}" class="btn btn-secondary">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px;">
            <polyline points="15 18 9 12 15 6"></polyline>
        </svg>
        Daftar Event
    </a>

    @if($canMutate && (!auth()->check() || auth()->user()->canDo('perizinan_sambang', 'edit')))
    <button type="button" class="btn btn-secondary" id="btnToggleActive" onclick="kioskToggleActive()">
        <span id="dotToggleActive" style="width:8px; height:8px; border-radius:50%; background:{{ $event->is_active ? '#16a34a' : '#94a3b8' }}; display:inline-block;"></span>
        <span id="labelToggleActive">{{ $event->is_active ? 'Event Aktif' : 'Event Nonaktif' }}</span>
    </button>
    @endif

    @if(!auth()->check() || auth()->user()->canDo('perizinan_sambang', 'edit'))
    <button type="button" class="btn btn-primary" id="btnMassKembali" onclick="kioskMassKembali()"
            style="background:#059669; border-color:#059669;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:15px;height:15px;">
            <polyline points="20 6 9 17 4 12"></polyline>
        </svg>
        <span>Tandai Semua Kembali</span>
    </button>
    @endif
</div>
@endsection

@section('content')
<style>
    .kk-page { display:flex; flex-direction:column; gap:18px; width:100%; }
    .kk-banner {
        background:var(--bg-card, #fff);
        border:1px solid var(--border-light, #e2e8f0);
        border-radius:16px;
        padding:16px 20px;
        display:flex;
        flex-wrap:wrap;
        align-items:center;
        justify-content:space-between;
        gap:14px;
    }
    .kk-mode-switch {
        display:inline-flex;
        background:#f1f5f9;
        padding:4px;
        border-radius:999px;
        border:1px solid #e2e8f0;
        gap:4px;
    }
    .kk-mode-btn {
        border:none;
        background:transparent;
        padding:7px 16px;
        border-radius:999px;
        font-size:13px;
        font-weight:700;
        color:#475569;
        cursor:pointer;
        transition:background .15s, color .15s, box-shadow .15s;
        white-space:nowrap;
    }
    .kk-mode-btn.active-pulang {
        background:#ffffff;
        color:#1d4ed8;
        box-shadow:0 0 0 1.5px #3b82f6, 0 2px 6px rgba(37,99,235,.15);
    }
    .kk-mode-btn.active-kembali {
        background:#ffffff;
        color:#047857;
        box-shadow:0 0 0 1.5px #10b981, 0 2px 6px rgba(16,185,129,.15);
    }
    .kk-stats { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:12px; }
    .kk-stat-card {
        background:var(--bg-card, #fff);
        border:1px solid var(--border-light, #e2e8f0);
        border-radius:14px;
        padding:14px 16px;
    }
    .kk-stat-label { font-size:12px; color:var(--text-muted, #64748b); font-weight:600; }
    .kk-stat-val { font-size:26px; font-weight:800; color:var(--text-primary, #0f172a); line-height:1.15; margin-top:4px; }
    .kk-stat-sub { font-size:11.5px; color:var(--text-muted, #64748b); margin-top:2px; }
    .kk-progress-bar {
        width:100%; height:8px; background:#e2e8f0; border-radius:999px; overflow:hidden; margin-top:8px;
    }
    .kk-progress-fill { height:100%; background:#2563eb; border-radius:999px; transition:width .3s ease; }

    .kk-tap-grid { display:grid; grid-template-columns:1.25fr 1fr; gap:16px; }
    .kk-card {
        background:var(--bg-card, #fff);
        border:1px solid var(--border-light, #e2e8f0);
        border-radius:16px;
        overflow:hidden;
    }
    .kk-kiosk-head {
        padding:14px 18px;
        display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap;
        border-bottom:1px solid var(--border-light, #e2e8f0);
    }
    .kk-kiosk-head.mode-pulang { background:#eff6ff; color:#1e40af; }
    .kk-kiosk-head.mode-kembali { background:#ecfdf5; color:#065f46; }
    .kk-kiosk-head.mode-inactive { background:#f1f5f9; color:#475569; }

    .kk-rfid-input {
        width:100%;
        padding:14px 16px;
        font-size:18px !important;
        font-weight:700;
        letter-spacing:0.04em;
        border-radius:12px;
        border:2px solid #93c5fd;
        background:#f8fafc;
        color:#0f172a;
        outline:none;
        transition:border-color .15s, box-shadow .15s;
    }
    .kk-rfid-input:focus {
        border-color:#2563eb;
        background:#ffffff;
        box-shadow:0 0 0 4px rgba(37, 99, 235, 0.14);
    }

    .kk-feedback {
        margin-top:14px;
        border-radius:14px;
        padding:14px 16px;
        border:1px solid #e2e8f0;
        background:#f8fafc;
        min-height:84px;
        display:flex;
        align-items:center;
        gap:14px;
    }
    .kk-feedback.is-ok { background:#ecfdf5; border-color:#6ee7b7; color:#065f46; }
    .kk-feedback.is-pulang-ok { background:#eff6ff; border-color:#93c5fd; color:#1e40af; }
    .kk-feedback.is-already { background:#fffbeb; border-color:#fcd34d; color:#92400e; }
    .kk-feedback.is-error { background:#fef2f2; border-color:#fca5a5; color:#991b1b; }
    .kk-fb-icon {
        width:44px; height:44px; border-radius:12px; flex-shrink:0;
        display:flex; align-items:center; justify-content:center;
        background:rgba(255,255,255,0.8); font-size:20px; font-weight:800;
    }

    .kk-quick-list {
        display:flex; flex-direction:column; gap:6px;
        max-height:228px; overflow-y:auto; margin-top:10px;
    }
    .kk-quick-row {
        display:flex; align-items:center; justify-content:space-between; gap:10px;
        padding:9px 12px; border-radius:10px;
        border:1px solid #e2e8f0; background:#ffffff;
    }
    .kk-quick-row:hover { border-color:#bfdbfe; background:#f8fafc; }

    .kk-tabs-wrap { display:flex; justify-content:center; }
    .kk-tabs-pill {
        display:inline-flex; gap:6px; padding:5px;
        background:#ffffff; border:1px solid #e2e8f0; border-radius:999px;
        box-shadow:0 1px 3px rgba(15,23,42,.05);
    }
    .kk-tab-btn {
        border:none; background:transparent; padding:8px 18px; border-radius:999px;
        font-size:13px; font-weight:600; color:#475569; cursor:pointer;
        display:inline-flex; align-items:center; gap:7px;
    }
    .kk-tab-btn.is-active {
        background:#ffffff; color:#1d4ed8; font-weight:700;
        box-shadow:0 0 0 1.5px #3b82f6;
    }
    .kk-tab-count {
        font-size:11px; font-weight:700; padding:1px 7px; border-radius:999px;
        background:#eff6ff; color:#1d4ed8;
    }
    .kk-filter-bar {
        display:flex; flex-wrap:wrap; align-items:center; gap:10px;
        padding:14px 18px; border-bottom:1px solid var(--border-light, #e2e8f0);
        background:#f8fafc;
    }
    .kk-filter-bar input, .kk-filter-bar select {
        font-size:16px !important;
        padding:8px 12px;
        border-radius:10px;
        border:1px solid #cbd5e1;
        background:#fff;
    }
    .kk-src-badge {
        display:inline-flex; align-items:center; gap:4px;
        padding:2px 8px; border-radius:999px; font-size:11px; font-weight:600;
    }
    .kk-src-esp32 { background:#ede9fe; color:#6d28d9; }
    .kk-src-web_kiosk { background:#dbeafe; color:#1d4ed8; }
    .kk-src-manual { background:#f1f5f9; color:#475569; }
    .kk-mini-btn {
        border:none; border-radius:8px; padding:5px 10px; font-size:12px; font-weight:600;
        cursor:pointer; white-space:nowrap;
    }
    .kk-mini-btn-primary { background:#2563eb; color:#fff; }
    .kk-mini-btn-primary:hover { background:#1d4ed8; }
    .kk-mini-btn-success { background:#10b981; color:#fff; }
    .kk-mini-btn-success:hover { background:#059669; }
    .kk-mini-btn-danger { background:#fee2e2; color:#b91c1c; }
    .kk-mini-btn-danger:hover { background:#fecaca; }

    @media (max-width: 960px) {
        .kk-stats { grid-template-columns:repeat(2, minmax(0, 1fr)); }
        .kk-tap-grid { grid-template-columns:1fr; }
    }
</style>

<div class="kk-page">
    {{-- Banner Info Event & Switch Mode --}}
    <div class="kk-banner">
        <div style="display:flex; flex-direction:column; gap:5px; min-width:240px; flex:1;">
            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                <span style="font-size:17px; font-weight:800; color:var(--text-primary);">{{ $event->nama_event }}</span>
                <span style="padding:2px 9px; border-radius:999px; font-size:11.5px; font-weight:700; background:#f3e8ff; color:#6b21a8;">
                    {{ $event->lokasi_label }}
                </span>
                <span id="livePulseBadge" style="display:inline-flex; align-items:center; gap:5px; padding:2px 9px; border-radius:999px; font-size:11.5px; font-weight:600; background:#ecfdf5; color:#047857;">
                    <span style="width:7px; height:7px; border-radius:50%; background:#10b981;"></span>
                    Live &bull; <span id="liveServerTime">{{ $initialData['server_time'] }}</span> WIB
                </span>
            </div>
            <div style="font-size:13px; color:#334155;">
                <strong>Keterangan Otomatis:</strong> {{ $event->keterangan }}
            </div>
            <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap; font-size:12px; color:var(--text-muted);">
                <span>Periode: <strong>{{ $initialData['event']['tanggal_mulai_fmt'] }}</strong> s.d. <strong>{{ $initialData['event']['tanggal_kembali_fmt'] }}</strong></span>
                <span>&bull;</span>
                <span>
                    Mesin ESP32:
                    @if($assignedDevices->isEmpty())
                        <strong>Web Kiosk Saja</strong>
                    @else
                        @foreach($assignedDevices as $dev)
                            <span style="display:inline-block; padding:1px 7px; border-radius:999px; background:#f1f5f9; color:#334155; font-weight:600; margin-right:3px;">
                                {{ $dev->nama_lokasi ?: $dev->device_id }}
                            </span>
                        @endforeach
                    @endif
                </span>
            </div>
        </div>

        @if($canMutate && (!auth()->check() || auth()->user()->canDo('perizinan_sambang', 'edit')))
        <div style="display:flex; flex-direction:column; align-items:flex-end; gap:5px;">
            <span style="font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.04em; color:var(--text-muted);">Mode Tap Aktif (Kiosk &amp; ESP32)</span>
            <div class="kk-mode-switch" role="group" aria-label="Pilih Mode Tap">
                <button type="button" id="btnModePulang" class="kk-mode-btn {{ $event->mode_tap === 'pulang' ? 'active-pulang' : '' }}"
                        onclick="kioskSwitchMode('pulang')">
                    Tap Pulang
                </button>
                <button type="button" id="btnModeKembali" class="kk-mode-btn {{ $event->mode_tap === 'kembali' ? 'active-kembali' : '' }}"
                        onclick="kioskSwitchMode('kembali')">
                    Tap Kembali
                </button>
            </div>
        </div>
        @endif
    </div>

    {{-- 4 Kartu Statistik Live --}}
    <div class="kk-stats">
        <div class="kk-stat-card">
            <div class="kk-stat-label">Target Santri Asrama</div>
            <div class="kk-stat-val" id="statTarget">{{ $initialData['stats']['total_target'] }}</div>
            <div class="kk-stat-sub">Santri terdaftar ({{ $event->lokasi_label }})</div>
        </div>
        <div class="kk-stat-card">
            <div class="kk-stat-label">Sudah Tap / Tercatat Pulang</div>
            <div class="kk-stat-val" style="color:#1d4ed8;" id="statTercatat">{{ $initialData['stats']['total_tercatat'] }}</div>
            <div class="kk-progress-bar">
                <div class="kk-progress-fill" id="statProgressFill" style="width:{{ $initialData['stats']['persen_pulang'] }}%;"></div>
            </div>
            <div class="kk-stat-sub"><span id="statPersen">{{ $initialData['stats']['persen_pulang'] }}</span>% dari target</div>
        </div>
        <div class="kk-stat-card">
            <div class="kk-stat-label">Masih di Rumah (Pulang)</div>
            <div class="kk-stat-val" style="color:#d97706;" id="statSedangPulang">{{ $initialData['stats']['sedang_pulang'] }}</div>
            <div class="kk-stat-sub">Belum kembali ke pondok</div>
        </div>
        <div class="kk-stat-card">
            <div class="kk-stat-label">Sudah Kembali ke Pondok</div>
            <div class="kk-stat-val" style="color:#047857;" id="statSudahKembali">{{ $initialData['stats']['sudah_kembali'] }}</div>
            <div class="kk-stat-sub">Belum tap pulang: <strong id="statBelumPulang">{{ $initialData['stats']['belum_pulang'] }}</strong> santri</div>
        </div>
    </div>

    {{-- Panel Dual Tap: Scan RFID Kiosk + Cari Manual Tanpa Kartu --}}
    @if(!auth()->check() || auth()->user()->canDo('perizinan_sambang', 'create'))
    <div class="kk-tap-grid">
        {{-- Panel Kiri: USB RFID / NFC Auto-Focus --}}
        <div class="kk-card">
            <div id="kioskHead" class="kk-kiosk-head {{ !$event->is_active ? 'mode-inactive' : ($event->mode_tap === 'kembali' ? 'mode-kembali' : 'mode-pulang') }}">
                <div>
                    <div id="kioskHeadTitle" style="font-size:15px; font-weight:800;">
                        @if(!$event->is_active)
                            Event Sedang Nonaktif
                        @elseif($event->mode_tap === 'kembali')
                            Mode TAP KEMBALI &mdash; Tempelkan Kartu Santri
                        @else
                            Mode TAP PULANG &mdash; Tempelkan Kartu Santri
                        @endif
                    </div>
                    <div style="font-size:12px; opacity:.85; margin-top:2px;">
                        Mendukung USB RFID Reader, NFC HP, maupun tap langsung di mesin ESP32 tertaut.
                    </div>
                </div>
                <div style="display:flex; align-items:center; gap:10px; font-size:12px; font-weight:600;">
                    <label style="display:inline-flex; align-items:center; gap:5px; cursor:pointer;">
                        <input type="checkbox" id="chkAutoFocus" checked style="width:15px; height:15px; accent-color:#2563eb;">
                        Auto-fokus
                    </label>
                    <label style="display:inline-flex; align-items:center; gap:5px; cursor:pointer;">
                        <input type="checkbox" id="chkBeepSound" checked style="width:15px; height:15px; accent-color:#2563eb;">
                        Suara
                    </label>
                </div>
            </div>

            <div style="padding:18px;">
                <form id="kioskScanForm" data-no-live="1" onsubmit="handleKioskRfidSubmit(event)" style="display:flex; gap:10px;">
                    <input type="text"
                           id="kioskRfidInput"
                           class="kk-rfid-input"
                           data-no-autocase="1"
                           autocomplete="off"
                           autocorrect="off"
                           spellcheck="false"
                           placeholder="Arahkan kursor di sini lalu tap kartu RFID / tekan Enter..."
                           autofocus>
                    <button type="submit" class="btn btn-primary" style="padding:0 20px; border-radius:12px; white-space:nowrap;">
                        Catat Tap
                    </button>
                </form>

                <div id="kioskFeedback" class="kk-feedback">
                    <div class="kk-fb-icon" id="kioskFbIcon" style="color:#2563eb;">RFID</div>
                    <div style="min-width:0; flex:1;">
                        <div id="kioskFbTitle" style="font-size:15px; font-weight:800;">Siap Menerima Tap Kartu</div>
                        <div id="kioskFbSub" style="font-size:13px; opacity:.85; margin-top:2px;">
                            Tempelkan kartu santri pada RFID USB Reader atau pada mesin ESP32 yang terhubung.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Panel Kanan: Catat Cepat Tanpa Kartu --}}
        <div class="kk-card">
            <div style="padding:14px 18px; border-bottom:1px solid var(--border-light, #e2e8f0); background:#f8fafc;">
                <div style="font-size:14.5px; font-weight:800; color:var(--text-primary);">Catat Cepat Tanpa Kartu</div>
                <div style="font-size:12px; color:var(--text-muted); margin-top:2px;" id="quickSearchHint">
                    Untuk santri yang lupa / tidak membawa kartu RFID &mdash; ketik nama lalu klik 1 kali.
                </div>
            </div>
            <div style="padding:14px 18px;">
                <input type="text"
                       id="quickManualSearch"
                       class="form-control"
                       data-no-autocase="1"
                       style="font-size:16px;"
                       placeholder="Ketik nama santri atau kamar..."
                       oninput="renderQuickManualList()">
                <div id="quickManualList" class="kk-quick-list"></div>
            </div>
        </div>
    </div>
    @endif

    {{-- Tab Monitor: Sudah Tercatat & Belum Tap Pulang --}}
    <div class="kk-tabs-wrap">
        <div class="kk-tabs-pill" role="tablist">
            <button type="button" id="tabBtnRecorded" class="kk-tab-btn is-active" onclick="switchMonitorTab('recorded')">
                <span>Sudah Tercatat di Event</span>
                <span class="kk-tab-count" id="tabCountRecorded">{{ $initialData['stats']['total_tercatat'] }}</span>
            </button>
            <button type="button" id="tabBtnBelum" class="kk-tab-btn" onclick="switchMonitorTab('belum')">
                <span>Belum Tap Pulang</span>
                <span class="kk-tab-count" id="tabCountBelum" style="background:#fef3c7; color:#92400e;">{{ $initialData['stats']['belum_pulang'] }}</span>
            </button>
        </div>
    </div>

    {{-- Panel Tab 1: Sudah Tercatat --}}
    <div id="panelRecorded" class="kk-card">
        <div class="kk-filter-bar">
            <input type="text" id="recSearch" data-no-autocase="1" placeholder="Cari nama / kamar..." style="flex:1; min-width:190px;" oninput="renderRecordedTable()">
            <select id="recKamar" onchange="renderRecordedTable()">
                <option value="">Semua Kamar</option>
            </select>
            <select id="recStatus" onchange="renderRecordedTable()">
                <option value="">Semua Status</option>
                <option value="sambang">Masih Pulang</option>
                <option value="sudah_kembali">Sudah Kembali</option>
            </select>
        </div>
        <div class="table-wrapper">
            <table class="modern-table no-filament-table no-flutter-mobile" data-no-filament-table="true" data-no-flutter-mobile="true">
                <thead>
                    <tr>
                        <th style="width:46px;">No</th>
                        <th>Nama Santri</th>
                        <th>Kamar</th>
                        <th>Jam Tap Pulang</th>
                        <th>Jam Tap Kembali</th>
                        <th>Sumber Tap</th>
                        <th>Status</th>
                        <th style="text-align:center; width:150px;">Aksi</th>
                    </tr>
                </thead>
                <tbody id="recordedTableBody"></tbody>
            </table>
        </div>
    </div>

    {{-- Panel Tab 2: Belum Tap Pulang --}}
    <div id="panelBelum" class="kk-card" style="display:none;">
        <div class="kk-filter-bar">
            <input type="text" id="belumSearch" data-no-autocase="1" placeholder="Cari santri yang belum tap pulang..." style="flex:1; min-width:190px;" oninput="renderBelumTable()">
            <select id="belumKamar" onchange="renderBelumTable()">
                <option value="">Semua Kamar</option>
            </select>
        </div>
        <div class="table-wrapper">
            <table class="modern-table no-filament-table no-flutter-mobile" data-no-filament-table="true" data-no-flutter-mobile="true">
                <thead>
                    <tr>
                        <th style="width:46px;">No</th>
                        <th>Nama Santri</th>
                        <th>Kamar</th>
                        <th>Jenjang / Kelas</th>
                        <th>Kartu RFID</th>
                        <th style="text-align:center; width:140px;">Aksi</th>
                    </tr>
                </thead>
                <tbody id="belumTableBody"></tbody>
            </table>
        </div>
    </div>
</div>

<script>
(function () {
    var CSRF_TOKEN = @json(csrf_token());
    var URLS = {
        live: @json(route('perizinan.sambang.event.live', $event)),
        tap: @json(route('perizinan.sambang.event.tap', $event)),
        toggle: @json(route('perizinan.sambang.event.toggle', $event)),
        mode: @json(route('perizinan.sambang.event.mode', $event)),
        massKembali: @json(route('perizinan.sambang.event.massKembali', $event)),
        deleteRecordBase: @json(url('/perizinan/sambang/event/' . $event->id . '/record'))
    };
    var CAN_CREATE = @json(!auth()->check() || auth()->user()->canDo('perizinan_sambang', 'create'));
    var CAN_EDIT = @json(!auth()->check() || auth()->user()->canDo('perizinan_sambang', 'edit'));
    var CAN_DELETE = @json(!auth()->check() || auth()->user()->canDo('perizinan_sambang', 'delete'));

    var state = @json($initialData);
    var activeTab = 'recorded';
    var isBusyTap = false;
    var audioCtx = null;

    function esc(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function playBeep(kind) {
        var chk = document.getElementById('chkBeepSound');
        if (chk && !chk.checked) return;
        try {
            var AC = window.AudioContext || window.webkitAudioContext;
            if (!AC) return;
            if (!audioCtx) audioCtx = new AC();
            if (audioCtx.state === 'suspended') audioCtx.resume();

            function tone(freq, start, dur, type) {
                var osc = audioCtx.createOscillator();
                var gain = audioCtx.createGain();
                osc.type = type || 'sine';
                osc.frequency.setValueAtTime(freq, audioCtx.currentTime + start);
                gain.gain.setValueAtTime(0.16, audioCtx.currentTime + start);
                gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + start + dur);
                osc.connect(gain);
                gain.connect(audioCtx.destination);
                osc.start(audioCtx.currentTime + start);
                osc.stop(audioCtx.currentTime + start + dur);
            }

            if (kind === 'ok') {
                tone(880, 0, 0.11, 'sine');
                tone(1320, 0.11, 0.15, 'sine');
            } else if (kind === 'already') {
                tone(660, 0, 0.1, 'triangle');
                tone(660, 0.14, 0.1, 'triangle');
            } else {
                tone(240, 0, 0.25, 'sawtooth');
            }
        } catch (e) {}
    }

    function focusRfidInput() {
        var chk = document.getElementById('chkAutoFocus');
        var inp = document.getElementById('kioskRfidInput');
        if (!inp || (chk && !chk.checked)) return;
        var active = document.activeElement;
        if (active && active !== document.body && active !== inp && ['INPUT', 'TEXTAREA', 'SELECT'].indexOf(active.tagName) !== -1) {
            return;
        }
        inp.focus();
    }

    function setFeedback(type, title, subtitle) {
        var box = document.getElementById('kioskFeedback');
        var icon = document.getElementById('kioskFbIcon');
        var ttl = document.getElementById('kioskFbTitle');
        var sub = document.getElementById('kioskFbSub');
        if (!box) return;

        box.className = 'kk-feedback ' + (
            type === 'pulang_ok' ? 'is-pulang-ok' :
            type === 'kembali_ok' ? 'is-ok' :
            type === 'already' ? 'is-already' :
            type === 'error' ? 'is-error' : ''
        );

        icon.textContent = type === 'error' ? '!' : (type === 'already' ? 'i' : 'OK');
        icon.style.color = type === 'error' ? '#dc2626' : (type === 'already' ? '#d97706' : (type === 'pulang_ok' ? '#1d4ed8' : '#047857'));
        ttl.textContent = title;
        sub.textContent = subtitle;
    }

    function populateKamarSelect(selectId, kamars) {
        var sel = document.getElementById(selectId);
        if (!sel) return;
        var current = sel.value;
        var html = '<option value="">Semua Kamar</option>';
        (kamars || []).forEach(function (k) {
            html += '<option value="' + esc(k) + '"' + (k === current ? ' selected' : '') + '>' + esc(k) + '</option>';
        });
        sel.innerHTML = html;
    }

    function renderAll() {
        var ev = state.event || {};
        var st = state.stats || {};

        var elTime = document.getElementById('liveServerTime');
        if (elTime && state.server_time) elTime.textContent = state.server_time;

        document.getElementById('statTarget').textContent = st.total_target ?? 0;
        document.getElementById('statTercatat').textContent = st.total_tercatat ?? 0;
        document.getElementById('statSedangPulang').textContent = st.sedang_pulang ?? 0;
        document.getElementById('statSudahKembali').textContent = st.sudah_kembali ?? 0;
        document.getElementById('statBelumPulang').textContent = st.belum_pulang ?? 0;
        document.getElementById('statPersen').textContent = st.persen_pulang ?? 0;
        document.getElementById('statProgressFill').style.width = Math.min(100, st.persen_pulang || 0) + '%';

        document.getElementById('tabCountRecorded').textContent = st.total_tercatat ?? 0;
        document.getElementById('tabCountBelum').textContent = st.belum_pulang ?? 0;

        // Sinkronkan tampilan header mode & status aktif
        var dot = document.getElementById('dotToggleActive');
        var lbl = document.getElementById('labelToggleActive');
        if (dot) dot.style.background = ev.is_active ? '#16a34a' : '#94a3b8';
        if (lbl) lbl.textContent = ev.is_active ? 'Event Aktif' : 'Event Nonaktif';

        var bPulang = document.getElementById('btnModePulang');
        var bKembali = document.getElementById('btnModeKembali');
        if (bPulang && bKembali) {
            bPulang.className = 'kk-mode-btn' + (ev.mode_tap === 'pulang' ? ' active-pulang' : '');
            bKembali.className = 'kk-mode-btn' + (ev.mode_tap === 'kembali' ? ' active-kembali' : '');
        }

        var head = document.getElementById('kioskHead');
        var headTitle = document.getElementById('kioskHeadTitle');
        if (head && headTitle) {
            if (!ev.is_active) {
                head.className = 'kk-kiosk-head mode-inactive';
                headTitle.textContent = 'Event Sedang Nonaktif — Aktifkan untuk Mulai Tap';
            } else if (ev.mode_tap === 'kembali') {
                head.className = 'kk-kiosk-head mode-kembali';
                headTitle.textContent = 'Mode TAP KEMBALI — Tempelkan Kartu Santri';
            } else {
                head.className = 'kk-kiosk-head mode-pulang';
                headTitle.textContent = 'Mode TAP PULANG — Tempelkan Kartu Santri';
            }
        }

        populateKamarSelect('recKamar', state.kamars);
        populateKamarSelect('belumKamar', state.kamars);

        renderQuickManualList();
        renderRecordedTable();
        renderBelumTable();
    }

    function renderSourceBadge(src, deviceId) {
        if (src === 'esp32') {
            return '<span class="kk-src-badge kk-src-esp32">ESP32' + (deviceId ? ': ' + esc(deviceId) : '') + '</span>';
        }
        if (src === 'web_kiosk') {
            return '<span class="kk-src-badge kk-src-web_kiosk">Web Kiosk</span>';
        }
        return '<span class="kk-src-badge kk-src-manual">Manual</span>';
    }

    window.renderQuickManualList = function () {
        var wrap = document.getElementById('quickManualList');
        var inp = document.getElementById('quickManualSearch');
        if (!wrap) return;

        var mode = (state.event && state.event.mode_tap) ? state.event.mode_tap : 'pulang';
        var q = (inp ? inp.value : '').trim().toLowerCase();

        var sourceList = [];
        if (mode === 'kembali') {
            sourceList = (state.records || [])
                .filter(function (r) { return r.status !== 'sudah_kembali'; })
                .map(function (r) { return { id: r.siswa_id, nama: r.nama, kamar: r.kamar }; });
        } else {
            sourceList = (state.belum_pulang || [])
                .map(function (s) { return { id: s.id, nama: s.nama_lengkap, kamar: s.kamar }; });
        }

        var filtered = sourceList.filter(function (item) {
            if (!q) return true;
            return (item.nama || '').toLowerCase().indexOf(q) !== -1 ||
                   (item.kamar || '').toLowerCase().indexOf(q) !== -1;
        });

        var shown = filtered.slice(0, 12);
        if (shown.length === 0) {
            wrap.innerHTML = '<div style="padding:18px; text-align:center; color:#64748b; font-size:13px;">' +
                (q ? 'Santri tidak ditemukan.' : (mode === 'kembali' ? 'Semua santri pada event ini sudah kembali.' : 'Seluruh santri target sudah tercatat pulang.')) +
                '</div>';
            return;
        }

        var btnClass = mode === 'kembali' ? 'kk-mini-btn kk-mini-btn-success' : 'kk-mini-btn kk-mini-btn-primary';
        var btnText = mode === 'kembali' ? 'Catat Kembali' : 'Catat Pulang';

        wrap.innerHTML = shown.map(function (item) {
            return '<div class="kk-quick-row">' +
                '<div style="min-width:0;">' +
                    '<div style="font-size:13.5px; font-weight:700; color:#0f172a; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">' + esc(item.nama) + '</div>' +
                    '<div style="font-size:11.5px; color:#64748b;">' + esc(item.kamar) + '</div>' +
                '</div>' +
                '<button type="button" class="' + btnClass + '" onclick="kioskTapManual(' + Number(item.id) + ', \'' + mode + '\')">' + btnText + '</button>' +
            '</div>';
        }).join('');
    };

    window.renderRecordedTable = function () {
        var tbody = document.getElementById('recordedTableBody');
        if (!tbody) return;
        var q = (document.getElementById('recSearch')?.value || '').trim().toLowerCase();
        var km = document.getElementById('recKamar')?.value || '';
        var st = document.getElementById('recStatus')?.value || '';

        var rows = (state.records || []).filter(function (r) {
            if (km && r.kamar !== km) return false;
            if (st === 'sambang' && r.status === 'sudah_kembali') return false;
            if (st === 'sudah_kembali' && r.status !== 'sudah_kembali') return false;
            if (q && (r.nama || '').toLowerCase().indexOf(q) === -1 && (r.kamar || '').toLowerCase().indexOf(q) === -1) return false;
            return true;
        });

        if (rows.length === 0) {
            tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; padding:32px; color:#64748b;">Belum ada santri yang tercatat pada event ini.</td></tr>';
            return;
        }

        tbody.innerHTML = rows.map(function (r, idx) {
            var isKembali = r.status === 'sudah_kembali';
            var statusPill = isKembali
                ? '<span class="status-pill status-sudah_kembali">Sudah Kembali</span>'
                : (r.effective_status === 'melewati_batas'
                    ? '<span class="status-pill status-melewati_batas">Melewati Batas</span>'
                    : '<span class="status-pill status-sambang">Sedang Pulang</span>');

            var actions = '';
            if (!isKembali && CAN_CREATE && r.siswa_id) {
                actions += '<button type="button" class="kk-mini-btn kk-mini-btn-success" onclick="kioskTapManual(' + Number(r.siswa_id) + ', \'kembali\')">Kembali</button> ';
            }
            if (CAN_DELETE) {
                actions += '<button type="button" class="kk-mini-btn kk-mini-btn-danger" onclick="kioskDeleteRecord(' + Number(r.id) + ', \'' + esc(r.nama).replace(/'/g, "\\'") + '\')">Batal</button>';
            }

            return '<tr>' +
                '<td>' + (idx + 1) + '</td>' +
                '<td style="font-weight:700; color:#0f172a;">' + esc(r.nama) + '</td>' +
                '<td>' + esc(r.kamar) + '</td>' +
                '<td style="white-space:nowrap;">' + esc(r.tap_pulang_at || '-') + '</td>' +
                '<td style="white-space:nowrap;">' + esc(r.tap_kembali_at || '-') + '</td>' +
                '<td>' + renderSourceBadge(r.tap_source, r.tap_device_id) + '</td>' +
                '<td>' + statusPill + '</td>' +
                '<td style="text-align:center; white-space:nowrap;">' + actions + '</td>' +
            '</tr>';
        }).join('');
    };

    window.renderBelumTable = function () {
        var tbody = document.getElementById('belumTableBody');
        if (!tbody) return;
        var q = (document.getElementById('belumSearch')?.value || '').trim().toLowerCase();
        var km = document.getElementById('belumKamar')?.value || '';

        var rows = (state.belum_pulang || []).filter(function (s) {
            if (km && s.kamar !== km) return false;
            if (q && (s.nama_lengkap || '').toLowerCase().indexOf(q) === -1 && (s.kamar || '').toLowerCase().indexOf(q) === -1) return false;
            return true;
        });

        if (rows.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding:32px; color:#047857; font-weight:600;">Semua santri pada filter ini sudah tercatat pulang.</td></tr>';
            return;
        }

        tbody.innerHTML = rows.map(function (s, idx) {
            var rfidBadge = s.has_rfid
                ? '<span style="display:inline-block; padding:2px 8px; border-radius:999px; font-size:11px; font-weight:600; background:#dcfce7; color:#15803d;">Terdaftar</span>'
                : '<span style="display:inline-block; padding:2px 8px; border-radius:999px; font-size:11px; font-weight:600; background:#fef3c7; color:#92400e;">Belum Ada</span>';

            var actionHtml = CAN_CREATE
                ? '<button type="button" class="kk-mini-btn kk-mini-btn-primary" onclick="kioskTapManual(' + Number(s.id) + ', \'pulang\')">Catat Pulang</button>'
                : '-';

            return '<tr>' +
                '<td>' + (idx + 1) + '</td>' +
                '<td style="font-weight:700; color:#0f172a;">' + esc(s.nama_lengkap) + '</td>' +
                '<td>' + esc(s.kamar) + '</td>' +
                '<td>' + esc(s.jenjang) + (s.kelas && s.kelas !== '-' ? ' • ' + esc(s.kelas) : '') + '</td>' +
                '<td>' + rfidBadge + '</td>' +
                '<td style="text-align:center;">' + actionHtml + '</td>' +
            '</tr>';
        }).join('');
    };

    window.switchMonitorTab = function (tab) {
        activeTab = tab;
        document.getElementById('panelRecorded').style.display = tab === 'recorded' ? '' : 'none';
        document.getElementById('panelBelum').style.display = tab === 'belum' ? '' : 'none';
        document.getElementById('tabBtnRecorded').classList.toggle('is-active', tab === 'recorded');
        document.getElementById('tabBtnBelum').classList.toggle('is-active', tab === 'belum');
    };

    async function sendTap(payload) {
        if (isBusyTap) return;
        isBusyTap = true;
        try {
            var res = await fetch(URLS.tap, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify(payload)
            });
            var data = await res.json();

            if (data.live) {
                state = data.live;
                renderAll();
            }

            if (data.ok && !data.duplicate) {
                playBeep('ok');
                var labelAction = data.action === 'kembali' ? 'BERHASIL KEMBALI' : 'BERHASIL IZIN PULANG';
                var siswaInfo = data.siswa ? (data.siswa.nama + ' (' + data.siswa.kamar + ')') : '';
                setFeedback(
                    data.action === 'kembali' ? 'kembali_ok' : 'pulang_ok',
                    labelAction + ' — ' + siswaInfo,
                    data.message + (data.tap_time ? ' [' + data.tap_time + ' WIB]' : '')
                );
            } else if (data.duplicate) {
                playBeep('already');
                setFeedback('already', 'SUDAH TERCATAT', data.message);
            } else {
                playBeep('error');
                setFeedback('error', 'TAP DITOLAK', data.message || 'Gagal mencatat tap.');
            }
        } catch (err) {
            playBeep('error');
            setFeedback('error', 'KONEKSI GAGAL', 'Gagal menghubungi server. Periksa jaringan lalu coba tap ulang.');
        } finally {
            isBusyTap = false;
            focusRfidInput();
        }
    }

    window.handleKioskRfidSubmit = function (e) {
        e.preventDefault();
        var inp = document.getElementById('kioskRfidInput');
        if (!inp) return;
        var uid = inp.value.trim();
        inp.value = '';
        if (!uid) return;
        sendTap({ rfid_uid: uid });
    };

    window.kioskTapManual = function (siswaId, modeOverride) {
        sendTap({ siswa_id: siswaId, mode_override: modeOverride });
    };

    window.kioskSwitchMode = async function (nextMode) {
        try {
            var res = await fetch(URLS.mode, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify({ mode_tap: nextMode })
            });
            var data = await res.json();
            if (data.ok) {
                state.event.mode_tap = data.mode_tap;
                state.event.mode_label = data.mode_label;
                renderAll();
                setFeedback(
                    data.mode_tap === 'kembali' ? 'kembali_ok' : 'pulang_ok',
                    'MODE DIGANTI: ' + (data.mode_label || '').toUpperCase(),
                    'Kiosk & mesin ESP32 tertaut otomatis beralih ke mode ' + data.mode_label + '.'
                );
            }
        } catch (e) {
            setFeedback('error', 'GAGAL UBAH MODE', 'Tidak dapat mengubah mode event.');
        }
    };

    window.kioskToggleActive = async function () {
        try {
            var res = await fetch(URLS.toggle, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify({})
            });
            var data = await res.json();
            if (data.ok) {
                state.event.is_active = data.is_active;
                state.event.accepting_tap = data.accepting_tap;
                renderAll();
                setFeedback(
                    data.is_active ? 'kembali_ok' : 'already',
                    data.is_active ? 'EVENT DIAKTIFKAN' : 'EVENT DINONAKTIFKAN',
                    data.message
                );
            }
        } catch (e) {
            setFeedback('error', 'GAGAL', 'Tidak dapat mengubah status event.');
        }
    };

    window.kioskMassKembali = async function () {
        var count = (state.stats && state.stats.sedang_pulang) ? state.stats.sedang_pulang : 0;
        if (count === 0) {
            setFeedback('already', 'TIDAK ADA SANTRI PULANG', 'Semua santri yang tercatat pada event ini sudah berstatus kembali.');
            return;
        }
        var okConfirm = true;
        if (window.Swal) {
            var r = await window.Swal.fire({
                title: 'Tandai Semua Sudah Kembali?',
                html: 'Sebanyak <strong>' + count + ' santri</strong> yang masih berstatus pulang pada event ini akan ditandai <strong>Sudah Kembali</strong> dan statusnya kembali <strong>Aktif</strong>.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, Tandai Semua Kembali',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#059669'
            });
            okConfirm = r.isConfirmed;
        } else {
            okConfirm = window.confirm('Tandai ' + count + ' santri sudah kembali?');
        }
        if (!okConfirm) return;

        try {
            var res = await fetch(URLS.massKembali, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify({})
            });
            var data = await res.json();
            if (data.live) {
                state = data.live;
                renderAll();
            }
            if (data.ok) {
                playBeep('ok');
                setFeedback('kembali_ok', 'SELESAI MASSAL', data.message);
            }
        } catch (e) {
            setFeedback('error', 'GAGAL', 'Gagal memperbarui status santri secara massal.');
        }
    };

    window.kioskDeleteRecord = async function (recordId, nama) {
        var okConfirm = true;
        if (window.Swal) {
            var r = await window.Swal.fire({
                title: 'Batalkan Catatan Izin?',
                html: 'Catatan izin untuk <strong>' + esc(nama) + '</strong> akan dihapus dari event ini dan status santri kembali Aktif.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Batalkan',
                cancelButtonText: 'Tutup',
                confirmButtonColor: '#dc2626'
            });
            okConfirm = r.isConfirmed;
        } else {
            okConfirm = window.confirm('Batalkan catatan izin untuk ' + nama + '?');
        }
        if (!okConfirm) return;

        try {
            var res = await fetch(URLS.deleteRecordBase + '/' + recordId, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                }
            });
            var data = await res.json();
            if (data.live) {
                state = data.live;
                renderAll();
            }
            if (data.ok) {
                setFeedback('already', 'CATATAN DIBATALKAN', data.message);
            }
        } catch (e) {
            setFeedback('error', 'GAGAL', 'Tidak dapat membatalkan catatan.');
        }
    };

    async function pollLive() {
        if (document.hidden || isBusyTap) return;
        try {
            var res = await fetch(URLS.live, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            var data = await res.json();
            if (data && data.stats) {
                state = data;
                renderAll();
            }
        } catch (e) {}
    }

    // Inisialisasi awal & live polling setiap 3 detik
    renderAll();
    focusRfidInput();
    var pollTimer = setInterval(pollLive, 3000);

    // Bersihkan timer jika SPA/navigasi mengganti halaman
    window.addEventListener('beforeunload', function () {
        clearInterval(pollTimer);
    });
})();
</script>
@endsection
