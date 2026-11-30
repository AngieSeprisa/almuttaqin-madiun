@extends('layouts.app')

@section('title', 'Input NFC')

@section('content')
<div class="nfc-page-wrapper">

    {{-- Notifikasi Sukses / Error Standar --}}
    @if(session('success'))
    <div class="alert-banner alert-success" style="margin-bottom: 16px;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:20px;height:20px;flex-shrink:0;">
            <polyline points="20 6 9 17 4 12"></polyline>
        </svg>
        <span>{{ session('success') }}</span>
    </div>
    @endif

    {{-- Mini Stats Grid Standar Aplikasi --}}
    <div class="stats-grid" style="margin-bottom:0;">
        <div class="stat-card">
            <div class="stat-card-header">
                <span class="stat-card-title">Santri Terdaftar</span>
                <div class="stat-icon-wrapper stat-icon-aktif">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                        <line x1="2" y1="10" x2="22" y2="10"></line>
                    </svg>
                </div>
            </div>
            <div class="stat-card-body">
                <div class="stat-number" id="statTerdaftar">{{ $totalTerdaftar }}</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-card-header">
                <span class="stat-card-title">Santri Belum</span>
                <div class="stat-icon-wrapper stat-icon-pulang">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                </div>
            </div>
            <div class="stat-card-body">
                <div class="stat-number" id="statBelum">{{ $totalBelum }}</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-card-header">
                <span class="stat-card-title">Guru Terdaftar</span>
                <div class="stat-icon-wrapper stat-icon-total">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                    </svg>
                </div>
            </div>
            <div class="stat-card-body">
                <div class="stat-number" id="statGuruTerdaftar">{{ $totalGuruTerdaftar ?? 0 }}</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-card-header">
                <span class="stat-card-title">Guru Belum</span>
                <div class="stat-icon-wrapper stat-icon-sakit">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </div>
            </div>
            <div class="stat-card-body">
                <div class="stat-number" id="statGuruBelum">{{ $totalGuruBelum ?? 0 }}</div>
            </div>
        </div>
    </div>

    {{-- Form Utama Pairing Kartu --}}
    <div class="form-section-card fi-section-card" style="margin-bottom:0;">
        <form id="nfcAssignForm" action="{{ route('nfc.assign', [], false) }}" method="POST" autocomplete="off">
            @csrf

            {{-- Mode Pemilihan Target: Santri vs Guru/Pegawai --}}
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:20px; padding-bottom:16px; border-bottom:1px solid var(--border-light, #e5e7eb); flex-wrap:wrap; gap:12px;">
                <div class="nfc-target-pills">
                    <button type="button" class="nfc-pill-btn active" id="btnTabSiswa" data-target="siswa">
                        👨‍🎓 Santri
                    </button>
                    <button type="button" class="nfc-pill-btn" id="btnTabGuru" data-target="guru">
                        👨‍🏫 Guru / Pegawai
                    </button>
                </div>
                <span class="nfc-filter-hint" id="targetHintText" style="font-size:12.5px; color:var(--text-secondary, #4b5563);">
                    Mode Pairing: <strong style="color:var(--text-primary, #111827);">Santri</strong>
                </span>
            </div>
            <input type="hidden" name="tipe" id="targetTypeInput" value="siswa">
            <input type="hidden" name="user_id" id="selectedUserId">

            <div class="nfc-form-grid">
                {{-- 1. Input Nomor Serial Kartu --}}
                <div class="nfc-field-wrap">
                    <div class="nfc-field-head">
                        <label for="rfid_serial" class="nfc-field-label">
                            Nomor Serial Kartu (NFC)
                        </label>
                        <span id="serialStatusBadge" class="nfc-live-badge standby">
                            <span class="pulse-indicator"></span>
                            <span>Siap Tap Kartu</span>
                        </span>
                    </div>

                    <div class="nfc-serial-input-box">
                        <div class="nfc-input-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                                <line x1="2" y1="10" x2="22" y2="10"></line>
                            </svg>
                        </div>
                        <input type="text"
                               name="rfid_uid"
                               id="rfid_serial"
                               class="form-control nfc-serial-input"
                               placeholder="Tempelkan kartu pada alat USB reader..."
                               maxlength="32"
                               autofocus
                               required>
                        <button type="button" class="nfc-input-clear-btn" id="btnClearSerial" title="Reset nomor serial" style="display:none;">
                            &times;
                        </button>
                    </div>

                    {{-- Peringatan jika kartu sudah milik orang lain --}}
                    <div id="cardOwnerAlert" class="nfc-warning-banner" style="display:none;">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                        <div id="cardOwnerText" class="nfc-warning-text"></div>
                    </div>
                </div>

                {{-- 2. Pilih Nama Santri / Guru --}}
                <div class="nfc-field-wrap">
                    <div class="nfc-field-head">
                        <label for="siswaSearchInput" class="nfc-field-label" id="labelTargetSearch">
                            Pilih Nama Santri
                        </label>
                        <span id="selectedSiswaBadge" class="nfc-selected-tag" style="display:none;">
                            Santri Terpilih
                        </span>
                    </div>

                    <div class="nfc-combobox-wrap" id="siswaCombobox">
                        <input type="hidden" name="siswa_id" id="selectedSiswaId">

                        <div class="nfc-combobox-input-box">
                            <div class="nfc-input-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="12" cy="7" r="4"></circle>
                                </svg>
                            </div>
                            <input type="text"
                                   id="siswaSearchInput"
                                   class="form-control nfc-combobox-input"
                                   placeholder="Ketik 2-3 huruf nama santri..."
                                   autocomplete="off">
                            <button type="button" class="nfc-input-clear-btn" id="btnClearSiswa" title="Batalkan pilihan" style="display:none;">
                                &times;
                            </button>
                        </div>

                        {{-- Dropdown Hasil Pencarian Santri --}}
                        <div class="nfc-dropdown-list" id="siswaDropdownList" style="display:none;">
                            <div class="nfc-dropdown-filter-tags">
                                <span class="nfc-filter-hint">Pilih santri untuk memasangkan kartu:</span>
                            </div>
                            <div class="nfc-dropdown-items" id="siswaDropdownItems"></div>
                        </div>

                        {{-- Preview Santri Terpilih --}}
                        <div id="selectedSiswaCard" class="nfc-preview-card" style="display:none;">
                            <div class="nfc-preview-avatar">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="12" cy="7" r="4"></circle>
                                </svg>
                            </div>
                            <div class="nfc-preview-info">
                                <div class="nfc-preview-nama" id="prevNama">-</div>
                                <div class="nfc-preview-meta" id="prevMeta">-</div>
                            </div>
                            <button type="button" class="nfc-preview-change-btn" id="btnChangeSiswa" title="Ganti Santri">
                                Ubah
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 3. Tombol Aksi Simpan --}}
            <div class="nfc-form-actions">
                <button type="submit" class="btn btn-primary nfc-btn-save" id="btnSubmitForm" disabled>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px;">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                    <span>Simpan Kartu</span>
                </button>
                <button type="button" class="btn btn-secondary nfc-btn-reset" id="btnResetAll">
                    <span>Batal / Reset</span>
                </button>
            </div>
        </form>
    </div>

    {{-- Tabel Riwayat Input Terkini (Desktop Table + Mobile Flutter Cards) --}}
    <div class="table-card nfc-table-card no-fi-enhance" data-no-filament-table="true" data-no-flutter-mobile="true">
        <div class="nfc-card-header">
            <div class="nfc-card-header-left" style="display:flex; align-items:center; gap:8px;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:18px;height:18px;color:var(--electric-blue, #0052ff);flex-shrink:0;">
                    <circle cx="12" cy="12" r="10"></circle>
                    <polyline points="12 6 12 12 16 14"></polyline>
                </svg>
                <h3 class="nfc-card-title">Riwayat Input Terkini</h3>
            </div>
            <div class="nfc-card-header-right">
                <span class="nfc-card-subtext">Menampilkan 10 kartu terakhir yang berhasil dipasangkan</span>
            </div>
        </div>

        <div class="table-wrapper nfc-desktop-table-wrap">
            <table class="modern-table no-filament-table" id="tableRecent" data-no-filament-table="true" data-no-flutter-mobile="true">
                <thead>
                    <tr>
                        <th style="width: 50px; text-align: center;">No</th>
                        <th style="width: 170px;">Nomor Serial Kartu</th>
                        <th>Nama (Santri / Guru)</th>
                        <th style="width: 160px;">Peran / Jenjang</th>
                        <th style="width: 180px;">Kamar / Staf</th>
                        <th style="width: 120px; text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody id="recentListBody">
                    @forelse($recentPairings as $idx => $r)
                    <tr id="row-{{ $r->tipe ?? 'siswa' }}-{{ $r->id }}" data-id="{{ $r->id }}" data-tipe="{{ $r->tipe ?? 'siswa' }}" data-serial="{{ $r->rfid_uid }}">
                        <td style="color:var(--text-muted); font-size:12px; text-align: center;">{{ $idx + 1 }}</td>
                        <td>
                            <span class="nfc-table-serial-badge">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:12px;height:12px;">
                                    <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                                    <line x1="2" y1="10" x2="22" y2="10"></line>
                                </svg>
                                <code>{{ $r->rfid_uid }}</code>
                            </span>
                        </td>
                        <td class="cell-nama">
                            <span class="nama-text" style="font-weight:600;">{{ $r->nama_lengkap }}</span>
                        </td>
                        <td>
                            @if(($r->tipe ?? 'siswa') === 'guru')
                                <span class="badge-lembaga badge-lembaga-sma" style="background:#e0e7ff; color:#3730a3; font-weight:700;">Guru / Pegawai</span>
                                @if($r->kelas)
                                    <span style="font-size:12px; color:var(--text-muted); margin-left:4px;">{{ $r->kelas }}</span>
                                @endif
                            @else
                                @php
                                    $j = $r->jenjang ?? ($r->pendaftaran?->jenjang ?? 'Reguler');
                                    $badgeColor = match(strtoupper($j)) {
                                        'SMP' => 'smp',
                                        'SMA' => 'sma',
                                        default => 'pondok',
                                    };
                                @endphp
                                <span class="badge-lembaga badge-lembaga-{{ $badgeColor }}">{{ $j }}</span>
                                @if($r->kelas)
                                    <span style="font-size:12px; color:var(--text-muted); margin-left:4px;">{{ $r->kelas }}</span>
                                @endif
                            @endif
                        </td>
                        <td style="color:var(--text-muted);">{{ $r->kamar ?: '-' }}</td>
                        <td style="text-align: center;">
                            <button type="button"
                                    class="action-btn action-btn-koreksi btn-unpair-card"
                                    data-id="{{ $r->id }}"
                                    data-tipe="{{ $r->tipe ?? 'siswa' }}"
                                    data-nama="{{ $r->nama_lengkap }}"
                                    data-serial="{{ $r->rfid_uid }}"
                                    title="Lepas Kartu">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:13px;height:13px;">
                                    <line x1="18" y1="6" x2="6" y2="18"></line>
                                    <line x1="6" y1="6" x2="18" y2="18"></line>
                                </svg>
                                <span>Lepas</span>
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr id="rowEmptyRecent">
                        <td colspan="6" class="cell-empty" style="text-align:center; padding:32px 16px; color:var(--text-muted);">
                            Belum ada riwayat pairing kartu pada sesi ini.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Daftar Kartu Riwayat NFC Mobile Bergaya Flutter (<= 768px) --}}
        <div class="nfc-mobile-recent-list" id="nfcMobileRecentList">
            @forelse($recentPairings as $idx => $r)
                @php
                    $isGuru = ($r->tipe ?? 'siswa') === 'guru';
                    $j = $r->jenjang ?? ($r->pendaftaran?->jenjang ?? 'Reguler');
                    $badgeColor = match(strtoupper($j)) {
                        'SMP' => 'smp',
                        'SMA' => 'sma',
                        default => 'pondok',
                    };
                    $nameParts = preg_split('/\s+/', trim((string) $r->nama_lengkap)) ?: [];
                    $initials = strtoupper(mb_substr($nameParts[0] ?? 'N', 0, 1) . mb_substr($nameParts[1] ?? ($nameParts[0] ?? ''), isset($nameParts[1]) ? 0 : 1, 1));
                @endphp
                <div class="nfc-fl-recent-card" id="mcard-{{ $r->tipe ?? 'siswa' }}-{{ $r->id }}" data-id="{{ $r->id }}" data-tipe="{{ $r->tipe ?? 'siswa' }}" data-serial="{{ $r->rfid_uid }}">
                    <div class="nfc-fl-recent-top">
                        <span class="nfc-table-serial-badge">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:12px;height:12px;">
                                <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                                <line x1="2" y1="10" x2="22" y2="10"></line>
                            </svg>
                            <code>{{ $r->rfid_uid }}</code>
                        </span>
                        <span class="nfc-fl-no-pill">#{{ $idx + 1 }}</span>
                    </div>

                    <div class="nfc-fl-recent-body">
                        <div class="nfc-fl-avatar {{ $isGuru ? 'is-guru' : '' }}">{{ $initials }}</div>
                        <div class="nfc-fl-recent-info">
                            <div class="nfc-fl-recent-name">{{ $r->nama_lengkap }}</div>
                            <div class="nfc-fl-recent-meta">
                                @if($isGuru)
                                    <span class="badge-lembaga badge-lembaga-sma" style="background:#e0e7ff; color:#3730a3; font-weight:700;">Guru / Pegawai</span>
                                @else
                                    <span class="badge-lembaga badge-lembaga-{{ $badgeColor }}">{{ $j }}</span>
                                @endif
                                @if($r->kelas)
                                    <span class="nfc-fl-meta-text">{{ $r->kelas }}</span>
                                @endif
                                @if($r->kamar)
                                    <span class="nfc-fl-meta-text">&bull; {{ $r->kamar }}</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="nfc-fl-recent-foot">
                        <button type="button"
                                class="btn-unpair-card nfc-fl-unpair-btn"
                                data-id="{{ $r->id }}"
                                data-tipe="{{ $r->tipe ?? 'siswa' }}"
                                data-nama="{{ $r->nama_lengkap }}"
                                data-serial="{{ $r->rfid_uid }}"
                                title="Lepas Kartu">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px;">
                                <line x1="18" y1="6" x2="6" y2="18"></line>
                                <line x1="6" y1="6" x2="18" y2="18"></line>
                            </svg>
                            <span>Lepas Kartu</span>
                        </button>
                    </div>
                </div>
            @empty
                <div class="nfc-fl-empty" id="nfcMobileEmptyRecent">
                    Belum ada riwayat pairing kartu pada sesi ini.
                </div>
            @endforelse
        </div>
    </div>
</div>

{{-- Data Santri & Guru untuk Client-Side Autocomplete Cepat --}}
<script>
    window.DATA_SISWAS = @json($siswas);
    window.DATA_GURUS = @json($gurus);
</script>

<style>
/* ==================== TAMPILAN FILAMENT CLEAN ==================== */
.nfc-target-pills {
    display: inline-flex;
    gap: 6px;
    padding: 4px;
    border-radius: 8px;
    background: #f1f5f9;
}

.nfc-pill-btn {
    padding: 6px 14px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    border: none;
    background: transparent;
    color: #64748b;
    cursor: pointer;
    transition: all 0.15s ease;
}

.nfc-pill-btn.active {
    background: #ffffff;
    color: #0052ff;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
}
.nfc-page-wrapper {
    display: flex;
    flex-direction: column;
    gap: 20px;
    width: 100%;
    padding-bottom: 40px;
}

/* Section Card (Filament Styled) */
.fi-section-card,
.form-section-card {
    background: var(--card-bg, #ffffff);
    border: 1px solid var(--border-light, #e5e7eb);
    border-radius: 12px;
    padding: 24px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
}

.nfc-form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 24px;
    margin-bottom: 24px;
}

@media (max-width: 768px) {
    .nfc-form-grid {
        grid-template-columns: 1fr;
        gap: 18px;
    }
}

.nfc-field-wrap {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.nfc-field-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    min-height: 22px;
}

.nfc-field-label {
    font-size: 13.5px;
    font-weight: 600;
    color: var(--text-main, #1e293b);
    margin: 0;
}

/* Live Badge Status */
.nfc-live-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 2px 8px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 600;
}

.nfc-live-badge.standby {
    background: rgba(100, 116, 139, 0.1);
    color: #64748b;
    border: 1px solid rgba(100, 116, 139, 0.2);
}

.nfc-live-badge.ready {
    background: rgba(16, 185, 129, 0.12);
    color: #059669;
    border: 1px solid rgba(16, 185, 129, 0.3);
}

.pulse-indicator {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #64748b;
}

.nfc-live-badge.ready .pulse-indicator {
    background: #10b981;
    box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.25);
}

.nfc-selected-tag {
    font-size: 11px;
    font-weight: 600;
    color: #0052ff;
    background: rgba(0, 82, 255, 0.08);
    padding: 2px 7px;
    border-radius: 6px;
}

/* Input Box Styling */
.nfc-serial-input-box,
.nfc-combobox-input-box {
    position: relative;
    display: flex;
    align-items: center;
    width: 100%;
}

.nfc-input-icon {
    position: absolute;
    left: 14px;
    width: 18px;
    height: 18px;
    color: var(--text-muted, #94a3b8);
    pointer-events: none;
    display: flex;
    align-items: center;
    justify-content: center;
}

.nfc-input-icon svg {
    width: 16px;
    height: 16px;
}

.nfc-serial-input,
.nfc-combobox-input {
    width: 100%;
    height: 44px;
    padding: 0 36px 0 42px;
    border-radius: 8px;
    border: 1px solid var(--border-light, #d1d5db);
    background: var(--card-bg, #ffffff);
    color: var(--text-main, #1e293b);
    font-size: 14.5px;
    transition: all 0.15s ease-in-out;
}

.nfc-serial-input {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-weight: 700;
    letter-spacing: 0.5px;
}

.nfc-serial-input:focus,
.nfc-combobox-input:focus {
    border-color: var(--primary-color, #0052ff);
    box-shadow: 0 0 0 3px rgba(0, 82, 255, 0.15);
    outline: none;
}

.nfc-serial-input.is-scanned {
    border-color: #10b981;
    background: rgba(16, 185, 129, 0.04);
}

.nfc-input-clear-btn {
    position: absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    width: 24px;
    height: 24px;
    border: none;
    background: transparent;
    color: var(--text-muted, #94a3b8);
    font-size: 18px;
    line-height: 1;
    cursor: pointer;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.nfc-input-clear-btn:hover {
    color: #ef4444;
}

/* Warning Banner Saat Kartu Sudah Dipakai */
.nfc-warning-banner {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    padding: 9px 12px;
    border-radius: 8px;
    background: rgba(245, 158, 11, 0.1);
    border: 1px solid rgba(245, 158, 11, 0.3);
    color: #b45309;
    font-size: 12.5px;
    line-height: 1.4;
    margin-top: 4px;
}

.dark-mode .nfc-warning-banner {
    background: rgba(245, 158, 11, 0.15);
    color: #fcd34d;
}

.nfc-warning-banner svg {
    width: 16px;
    height: 16px;
    flex-shrink: 0;
    margin-top: 1px;
}

/* Combobox Dropdown */
.nfc-combobox-wrap {
    position: relative;
    width: 100%;
}

.nfc-dropdown-list {
    position: absolute;
    top: calc(100% + 4px);
    left: 0;
    right: 0;
    z-index: 50;
    background: var(--card-bg, #ffffff);
    border: 1px solid var(--border-light, #e5e7eb);
    border-radius: 8px;
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
    max-height: 260px;
    overflow-y: auto;
}

.nfc-dropdown-filter-tags {
    padding: 8px 12px;
    border-bottom: 1px solid var(--border-light, #f1f5f9);
    background: var(--bg-surface, #f8fafc);
}

.nfc-filter-hint {
    font-size: 11.5px;
    color: var(--text-muted, #64748b);
}

.nfc-dropdown-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 9px 12px;
    cursor: pointer;
    border-bottom: 1px solid var(--border-light, #f8fafc);
    transition: background 0.12s ease;
}

.nfc-dropdown-item:hover,
.nfc-dropdown-item.active {
    background: rgba(0, 82, 255, 0.06);
}

.nfc-item-name {
    font-size: 13.5px;
    font-weight: 600;
    color: var(--text-main, #1e293b);
}

.nfc-item-sub {
    font-size: 11.5px;
    color: var(--text-muted, #64748b);
}

.nfc-item-badge {
    font-size: 11px;
    padding: 2px 6px;
    border-radius: 4px;
    font-weight: 600;
}

.nfc-badge-empty {
    background: #f1f5f9;
    color: #64748b;
}

.nfc-badge-has {
    background: rgba(16, 185, 129, 0.1);
    color: #059669;
}

.nfc-dropdown-empty {
    padding: 16px;
    text-align: center;
    font-size: 13px;
    color: var(--text-muted, #94a3b8);
}

/* Preview Card Santri Terpilih */
.nfc-preview-card {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 14px;
    border-radius: 8px;
    background: rgba(0, 82, 255, 0.05);
    border: 1px solid rgba(0, 82, 255, 0.2);
}

.nfc-preview-avatar {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: #0052ff;
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.nfc-preview-avatar svg {
    width: 18px;
    height: 18px;
}

.nfc-preview-info {
    flex: 1;
    min-width: 0;
}

.nfc-preview-nama {
    font-size: 13.5px;
    font-weight: 700;
    color: var(--text-main, #1e293b);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.nfc-preview-meta {
    font-size: 11.5px;
    color: var(--text-muted, #64748b);
}

.nfc-preview-change-btn {
    border: none;
    background: transparent;
    color: #0052ff;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    padding: 4px 8px;
    border-radius: 4px;
}

.nfc-preview-change-btn:hover {
    background: rgba(0, 82, 255, 0.1);
}

/* Actions Footer */
.nfc-form-actions {
    display: flex;
    align-items: center;
    gap: 10px;
    padding-top: 6px;
    border-top: 1px solid var(--border-light, #f1f5f9);
}

.nfc-btn-save {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 20px;
    font-weight: 600;
    font-size: 13.5px;
}

.nfc-btn-save:disabled {
    opacity: 0.55;
    cursor: not-allowed;
}

.nfc-btn-reset {
    padding: 10px 18px;
    font-size: 13.5px;
}

/* Table Card */
.nfc-table-card {
    background: var(--card-bg, #ffffff);
    border: 1px solid var(--border-light, #e5e7eb);
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
}

.nfc-card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 20px;
    border-bottom: 1px solid var(--border-light, #e5e7eb);
    background: var(--bg-surface, #f8fafc);
}

.nfc-card-title {
    font-size: 14.5px;
    font-weight: 700;
    color: var(--text-primary, #111827);
    margin: 0;
}

.nfc-card-subtext {
    font-size: 12.5px;
    color: var(--text-secondary, #64748b);
}

.nfc-table-card .modern-table {
    width: 100%;
    margin-bottom: 0;
    border-collapse: separate;
    border-spacing: 0;
}

.nfc-table-card .modern-table th {
    background: var(--bg-surface, #f8fafc);
    color: var(--text-secondary, #475569);
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    padding: 12px 16px;
    border-bottom: 1px solid var(--border-light, #e2e8f0);
}

.nfc-table-card .modern-table td {
    padding: 14px 16px;
    vertical-align: middle;
    border-bottom: 1px solid var(--border-light, #f1f5f9);
    font-size: 13.5px;
}

.nfc-table-card .modern-table tr:last-child td {
    border-bottom: none;
}

.nfc-table-card .modern-table tr:hover td {
    background: rgba(0, 82, 255, 0.02);
}

.nfc-table-serial-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 3px 8px;
    border-radius: 6px;
    background: rgba(0, 82, 255, 0.08);
    color: #0052ff;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-weight: 600;
    font-size: 12px;
}

.btn-unpair-card {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 4px 10px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
    color: #dc2626;
    background: rgba(239, 68, 68, 0.1);
    border: 1px solid rgba(239, 68, 68, 0.25);
    cursor: pointer;
    transition: all 0.15s ease;
}

.btn-unpair-card:hover {
    background: #dc2626;
    color: #ffffff;
    border-color: #dc2626;
}

/* ==================== FLUTTER MATERIAL 3 MOBILE (<= 768px) ==================== */
.nfc-mobile-recent-list {
    display: none;
}

@media (max-width: 768px) {
    .nfc-page-wrapper {
        gap: 14px;
        padding-bottom: 32px;
    }
    .nfc-page-wrapper .fi-section-card,
    .nfc-page-wrapper .form-section-card {
        padding: 16px;
        border-radius: 18px;
    }
    .nfc-target-pills {
        display: grid;
        grid-template-columns: 1fr 1fr;
        width: 100%;
        gap: 4px;
        padding: 4px;
        border-radius: 14px;
        background: #e2e8f0;
    }
    html.dark-mode .nfc-target-pills {
        background: #0f172a;
    }
    .nfc-pill-btn {
        padding: 9px 10px;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 700;
        text-align: center;
    }
    .nfc-pill-btn.active {
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08);
    }
    .nfc-serial-input,
    .nfc-combobox-input {
        height: 46px;
        border-radius: 14px;
        font-size: 14px;
    }
    .nfc-form-actions {
        display: grid;
        grid-template-columns: 1.45fr 1fr;
        gap: 10px;
        padding-top: 12px;
    }
    .nfc-btn-save,
    .nfc-btn-reset {
        width: 100%;
        min-height: 46px;
        border-radius: 14px;
        justify-content: center;
        font-weight: 700;
        font-size: 13.5px;
        padding: 10px 14px;
    }
    .nfc-table-card {
        border-radius: 18px;
    }
    .nfc-card-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 4px;
        padding: 14px 16px;
    }
    .nfc-card-subtext {
        font-size: 12px;
        line-height: 1.35;
    }
    .nfc-desktop-table-wrap {
        display: none !important;
    }
    .nfc-mobile-recent-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
        padding: 12px;
    }
    .nfc-fl-recent-card {
        background: #ffffff;
        border: 1.5px solid #e2e8f0;
        border-radius: 16px;
        padding: 13px;
        display: flex;
        flex-direction: column;
        gap: 10px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
    }
    html.dark-mode .nfc-fl-recent-card {
        background: #1e293b;
        border-color: #334155;
    }
    .nfc-fl-recent-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }
    .nfc-fl-no-pill {
        font-size: 11px;
        font-weight: 800;
        color: #64748b;
        background: #f1f5f9;
        padding: 2px 8px;
        border-radius: 999px;
    }
    html.dark-mode .nfc-fl-no-pill {
        background: #334155;
        color: #cbd5e1;
    }
    .nfc-fl-recent-body {
        display: flex;
        align-items: center;
        gap: 11px;
        min-width: 0;
    }
    .nfc-fl-avatar {
        width: 40px;
        height: 40px;
        border-radius: 13px;
        background: #eff6ff;
        color: #0052ff;
        font-size: 13.5px;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .nfc-fl-avatar.is-guru {
        background: #eef2ff;
        color: #4338ca;
    }
    .nfc-fl-recent-info {
        flex: 1;
        min-width: 0;
    }
    .nfc-fl-recent-name {
        font-size: 14px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.3;
        word-break: break-word;
    }
    html.dark-mode .nfc-fl-recent-name {
        color: #f8fafc;
    }
    .nfc-fl-recent-meta {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 5px;
        margin-top: 4px;
    }
    .nfc-fl-meta-text {
        font-size: 11.5px;
        font-weight: 600;
        color: #64748b;
    }
    html.dark-mode .nfc-fl-meta-text {
        color: #94a3b8;
    }
    .nfc-fl-recent-foot {
        padding-top: 9px;
        border-top: 1px solid #f1f5f9;
    }
    html.dark-mode .nfc-fl-recent-foot {
        border-top-color: #334155;
    }
    .nfc-fl-unpair-btn {
        width: 100%;
        min-height: 38px;
        justify-content: center;
        border-radius: 11px;
        font-size: 12.5px;
        font-weight: 700;
        padding: 8px 12px;
    }
    .nfc-fl-empty {
        text-align: center;
        padding: 26px 16px;
        border-radius: 16px;
        border: 1.5px dashed #cbd5e1;
        color: #64748b;
        font-size: 13px;
        font-weight: 600;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const inputSerial = document.getElementById('rfid_serial');
    const btnClearSerial = document.getElementById('btnClearSerial');
    const badgeStatus = document.getElementById('serialStatusBadge');
    const cardOwnerAlert = document.getElementById('cardOwnerAlert');
    const cardOwnerText = document.getElementById('cardOwnerText');

    const btnTabSiswa = document.getElementById('btnTabSiswa');
    const btnTabGuru = document.getElementById('btnTabGuru');
    const targetTypeInput = document.getElementById('targetTypeInput');
    const targetHintText = document.getElementById('targetHintText');
    const labelTargetSearch = document.getElementById('labelTargetSearch');

    const inputSiswaSearch = document.getElementById('siswaSearchInput');
    const inputSiswaId = document.getElementById('selectedSiswaId');
    const inputUserId = document.getElementById('selectedUserId');
    const btnClearSiswa = document.getElementById('btnClearSiswa');
    const siswaDropdown = document.getElementById('siswaDropdownList');
    const siswaDropdownItems = document.getElementById('siswaDropdownItems');
    const selectedSiswaCard = document.getElementById('selectedSiswaCard');
    const prevNama = document.getElementById('prevNama');
    const prevMeta = document.getElementById('prevMeta');
    const btnChangeSiswa = document.getElementById('btnChangeSiswa');
    const selectedSiswaBadge = document.getElementById('selectedSiswaBadge');

    const btnSubmitForm = document.getElementById('btnSubmitForm');
    const btnResetAll = document.getElementById('btnResetAll');
    const nfcForm = document.getElementById('nfcAssignForm');
    const recentTbody = document.getElementById('recentListBody');

    const siswasData = window.DATA_SISWAS || [];
    const gurusData = window.DATA_GURUS || [];

    let currentTarget = 'siswa'; // 'siswa' | 'guru'

    btnTabSiswa.addEventListener('click', function () {
        setTargetMode('siswa');
    });

    btnTabGuru.addEventListener('click', function () {
        setTargetMode('guru');
    });

    function setTargetMode(mode) {
        currentTarget = mode;
        targetTypeInput.value = mode;

        if (mode === 'siswa') {
            btnTabSiswa.classList.add('active');
            btnTabGuru.classList.remove('active');
            labelTargetSearch.textContent = 'Pilih Nama Santri';
            inputSiswaSearch.placeholder = 'Ketik 2-3 huruf nama santri...';
            targetHintText.innerHTML = 'Mode Pairing: <strong>Santri</strong>';
            selectedSiswaBadge.textContent = 'Santri Terpilih';
            btnChangeSiswa.title = 'Ganti Santri';
        } else {
            btnTabGuru.classList.add('active');
            btnTabSiswa.classList.remove('active');
            labelTargetSearch.textContent = 'Pilih Nama Guru / Pegawai';
            inputSiswaSearch.placeholder = 'Ketik 2-3 huruf nama guru/pegawai...';
            targetHintText.innerHTML = 'Mode Pairing: <strong>Guru / Pegawai</strong>';
            selectedSiswaBadge.textContent = 'Guru Terpilih';
            btnChangeSiswa.title = 'Ganti Guru';
        }

        clearSelectedEntity();
        if (inputSiswaSearch.value.trim()) {
            showDropdown(inputSiswaSearch.value.trim());
        }
    }

    function clearSelectedEntity() {
        inputSiswaId.value = '';
        inputUserId.value = '';
        selectedSiswaCard.style.display = 'none';
        inputSiswaSearch.parentElement.style.display = 'flex';
        selectedSiswaBadge.style.display = 'none';
        checkInputCompleteness();
    }

    // Focus awal pada input nomor serial
    setTimeout(() => inputSerial.focus(), 100);

    // 1. Logika Input Serial dari USB Reader
    inputSerial.addEventListener('input', function () {
        const val = this.value.trim();
        btnClearSerial.style.display = val ? 'flex' : 'none';
        checkInputCompleteness();
    });

    // Menangkap tombol ENTER otomatis yang dikirimkan oleh USB Reader
    inputSerial.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const val = this.value.trim();
            if (val.length >= 4) {
                onCardDetected(val);
            }
        }
    });

    btnClearSerial.addEventListener('click', function () {
        resetSerialField();
        inputSerial.focus();
    });

    function resetSerialField() {
        inputSerial.value = '';
        inputSerial.classList.remove('is-scanned');
        btnClearSerial.style.display = 'none';
        badgeStatus.className = 'nfc-live-badge standby';
        badgeStatus.innerHTML = '<span class="pulse-indicator"></span><span>Siap Tap Kartu</span>';
        cardOwnerAlert.style.display = 'none';
        cardOwnerText.textContent = '';
        checkInputCompleteness();
    }

    function onCardDetected(serial) {
        inputSerial.classList.add('is-scanned');
        badgeStatus.className = 'nfc-live-badge ready';
        badgeStatus.innerHTML = '<span class="pulse-indicator"></span><span>Kartu Terbaca</span>';

        // Cek ke server apakah kartu sudah terdaftar (santri atau guru)
        fetch(`{{ route('nfc.check-card', [], false) }}?serial=${encodeURIComponent(serial)}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'assigned') {
                cardOwnerAlert.style.display = 'flex';
                cardOwnerText.innerHTML = `<strong>Perhatian:</strong> ${data.message} Jika Anda menyimpan, kartu akan dipindahkan ke pemilik baru.`;
            } else {
                cardOwnerAlert.style.display = 'none';
                cardOwnerText.textContent = '';
            }

            // Kursor otomatis berpindah ke kotak pencarian
            if (!inputSiswaId.value && !inputUserId.value) {
                inputSiswaSearch.focus();
                showDropdown('');
            }
            checkInputCompleteness();
        })
        .catch(err => {
            console.error('Check card error:', err);
            checkInputCompleteness();
        });
    }

    // 2. Logika Pemilihan Nama (Combobox)
    inputSiswaSearch.addEventListener('focus', function () {
        showDropdown(this.value.trim());
    });

    inputSiswaSearch.addEventListener('input', function () {
        const query = this.value.trim();
        btnClearSiswa.style.display = query ? 'flex' : 'none';
        showDropdown(query);
    });

    document.addEventListener('click', function (e) {
        if (!e.target.closest('#siswaCombobox')) {
            siswaDropdown.style.display = 'none';
        }
    });

    btnClearSiswa.addEventListener('click', function () {
        inputSiswaSearch.value = '';
        btnClearSiswa.style.display = 'none';
        showDropdown('');
        inputSiswaSearch.focus();
    });

    btnChangeSiswa.addEventListener('click', function () {
        clearSelectedEntity();
        inputSiswaSearch.value = '';
        inputSiswaSearch.focus();
        showDropdown('');
    });

    function formatKamar(kamar) {
        if (!kamar) return '';
        kamar = String(kamar).trim();
        return /^kamar\b/i.test(kamar) ? kamar : 'Kamar ' + kamar;
    }

    function formatKelas(kelas) {
        if (!kelas) return '';
        kelas = String(kelas).trim();
        return /^kelas\b/i.test(kelas) ? kelas : 'Kelas ' + kelas;
    }

    function showDropdown(query) {
        const q = query.toLowerCase();
        siswaDropdownItems.innerHTML = '';

        if (currentTarget === 'guru') {
            let matches = gurusData;
            if (q) {
                matches = gurusData.filter(g => {
                    const name = (g.name || '').toLowerCase();
                    const nip = (g.nip || '').toLowerCase();
                    const jabatan = (g.jabatan || '').toLowerCase();
                    const role = (g.role || '').toLowerCase();
                    return name.includes(q) || nip.includes(q) || jabatan.includes(q) || role.includes(q);
                });
            }

            if (matches.length === 0) {
                siswaDropdownItems.innerHTML = '<div class="nfc-dropdown-empty">Tidak ada Guru/Pegawai yang cocok.</div>';
                siswaDropdown.style.display = 'block';
                return;
            }

            matches.slice(0, 20).forEach(g => {
                const item = document.createElement('div');
                item.className = 'nfc-dropdown-item';

                const meta = [
                    g.jabatan ? g.jabatan : (g.role ? g.role.toUpperCase() : 'GURU/PEGAWAI'),
                    g.nip ? 'NIP: ' + g.nip : null
                ].filter(Boolean).join(' • ');

                const badgeHtml = g.rfid_uid
                    ? `<span class="nfc-item-badge nfc-badge-has">Kartu: ${g.rfid_uid}</span>`
                    : `<span class="nfc-item-badge nfc-badge-empty">Belum Ber-kartu</span>`;

                item.innerHTML = `
                    <div>
                        <div class="nfc-item-name">${escapeHtml(g.name)}</div>
                        <div class="nfc-item-sub">${escapeHtml(meta)}</div>
                    </div>
                    <div>${badgeHtml}</div>
                `;

                item.addEventListener('click', () => selectGuru(g));
                siswaDropdownItems.appendChild(item);
            });
        } else {
            let matches = siswasData;
            if (q) {
                matches = siswasData.filter(s => {
                    const nama = (s.nama_lengkap || '').toLowerCase();
                    const jenjang = (s.jenjang || '').toLowerCase();
                    const kamar = (s.kamar || '').toLowerCase();
                    return nama.includes(q) || jenjang.includes(q) || kamar.includes(q);
                });
            }

            if (matches.length === 0) {
                siswaDropdownItems.innerHTML = '<div class="nfc-dropdown-empty">Tidak ada santri yang cocok.</div>';
                siswaDropdown.style.display = 'block';
                return;
            }

            matches.slice(0, 20).forEach(s => {
                const item = document.createElement('div');
                item.className = 'nfc-dropdown-item';

                const metaInfo = [
                    s.jenjang || 'Pondok', 
                    s.kelas ? formatKelas(s.kelas) : null, 
                    s.kamar ? formatKamar(s.kamar) : null
                ].filter(Boolean).join(' • ');

                const badgeHtml = s.rfid_uid
                    ? `<span class="nfc-item-badge nfc-badge-has">Kartu: ${s.rfid_uid}</span>`
                    : `<span class="nfc-item-badge nfc-badge-empty">Belum Ber-kartu</span>`;

                item.innerHTML = `
                    <div>
                        <div class="nfc-item-name">${escapeHtml(s.nama_lengkap)}</div>
                        <div class="nfc-item-sub">${escapeHtml(metaInfo)}</div>
                    </div>
                    <div>${badgeHtml}</div>
                `;

                item.addEventListener('click', () => selectSiswa(s));
                siswaDropdownItems.appendChild(item);
            });
        }

        siswaDropdown.style.display = 'block';
    }

    function selectSiswa(s) {
        inputSiswaId.value = s.id;
        inputUserId.value = '';
        prevNama.textContent = s.nama_lengkap;

        const metaInfo = [
            s.jenjang || 'Pondok', 
            s.kelas ? formatKelas(s.kelas) : null, 
            s.kamar ? formatKamar(s.kamar) : null
        ].filter(Boolean).join(' • ');
        prevMeta.textContent = metaInfo;

        selectedSiswaCard.style.display = 'flex';
        inputSiswaSearch.parentElement.style.display = 'none';
        selectedSiswaBadge.style.display = 'inline-block';
        siswaDropdown.style.display = 'none';

        checkInputCompleteness();
        if (inputSerial.value.trim().length >= 4) {
            btnSubmitForm.focus();
        }
    }

    function selectGuru(g) {
        inputUserId.value = g.id;
        inputSiswaId.value = '';
        prevNama.textContent = g.name;

        const meta = [
            g.jabatan ? g.jabatan : (g.role ? g.role.toUpperCase() : 'GURU/PEGAWAI'),
            g.nip ? 'NIP: ' + g.nip : null
        ].filter(Boolean).join(' • ');
        prevMeta.textContent = meta;

        selectedSiswaCard.style.display = 'flex';
        inputSiswaSearch.parentElement.style.display = 'none';
        selectedSiswaBadge.style.display = 'inline-block';
        siswaDropdown.style.display = 'none';

        checkInputCompleteness();
        if (inputSerial.value.trim().length >= 4) {
            btnSubmitForm.focus();
        }
    }

    // 3. Validasi Kelengkapan Input
    function checkInputCompleteness() {
        const hasSerial = inputSerial.value.trim().length >= 4;
        const hasTarget = currentTarget === 'guru' ? (inputUserId.value !== '') : (inputSiswaId.value !== '');
        btnSubmitForm.disabled = !(hasSerial && hasTarget);
    }

    // 4. Tombol Reset / Batal
    btnResetAll.addEventListener('click', function () {
        resetSerialField();
        btnChangeSiswa.click();
        inputSerial.focus();
    });

    // 5. Submit Form via AJAX
    nfcForm.addEventListener('submit', function (e) {
        e.preventDefault();
        const serial = inputSerial.value.trim();
        const siswaId = inputSiswaId.value;
        const userId = inputUserId.value;

        if (!serial) return;
        if (currentTarget === 'guru' && !userId) return;
        if (currentTarget === 'siswa' && !siswaId) return;

        btnSubmitForm.disabled = true;
        btnSubmitForm.innerHTML = '<span>Menyimpan...</span>';

        const payload = {
            rfid_uid: serial,
            tipe: currentTarget,
        };
        if (currentTarget === 'guru') {
            payload.user_id = userId;
        } else {
            payload.siswa_id = siswaId;
        }

        fetch('{{ route("nfc.assign", [], false) }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(payload)
        })
        .then(async res => {
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                const errMsg = data.message || (data.errors ? Object.values(data.errors).flat().join(', ') : 'HTTP error ' + res.status);
                throw new Error(errMsg);
            }
            return data;
        })
        .then(data => {
            if (data.success) {
                if (window.Swal) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil Dipasangkan!',
                        text: data.message,
                        timer: 2000,
                        showConfirmButton: false,
                        toast: true,
                        position: 'top-end'
                    });
                } else {
                    alert(data.message);
                }

                // Tambahkan baris baru ke tabel riwayat
                if (currentTarget === 'guru') {
                    prependRecentRow({
                        id: userId,
                        tipe: 'guru',
                        nama_lengkap: prevNama.textContent,
                        jenjang: 'Guru',
                        kelas: prevMeta.textContent,
                        kamar: 'Staf / Pendidik',
                        rfid_uid: serial
                    });
                    const foundG = gurusData.find(g => g.id == userId);
                    if (foundG) foundG.rfid_uid = serial;

                    const statG = document.getElementById('statGuruTerdaftar');
                    const statGB = document.getElementById('statGuruBelum');
                    if (statG && statGB) {
                        statG.textContent = parseInt(statG.textContent || '0', 10) + 1;
                        statGB.textContent = Math.max(0, parseInt(statGB.textContent || '0', 10) - 1);
                    }
                } else {
                    prependRecentRow(data.siswa || {
                        id: siswaId,
                        tipe: 'siswa',
                        nama_lengkap: prevNama.textContent,
                        jenjang: 'Pondok',
                        kelas: '',
                        kamar: '',
                        rfid_uid: serial
                    });
                    const foundS = siswasData.find(s => s.id == siswaId);
                    if (foundS) foundS.rfid_uid = serial;

                    const statTerdaftar = document.getElementById('statTerdaftar');
                    const statBelum = document.getElementById('statBelum');
                    if (statTerdaftar && statBelum) {
                        statTerdaftar.textContent = parseInt(statTerdaftar.textContent || '0', 10) + 1;
                        statBelum.textContent = Math.max(0, parseInt(statBelum.textContent || '0', 10) - 1);
                    }
                }

                resetSerialField();
                btnChangeSiswa.click();
                inputSerial.focus();
            } else {
                alert(data.message || 'Gagal menyimpan data.');
            }
        })
        .catch(err => {
            console.error('Submit error:', err);
            if (confirm('Gagal menyimpan via AJAX: ' + err.message + '\n\nApakah Anda ingin mencoba simpan langsung formulir?')) {
                nfcForm.submit();
            }
        })
        .finally(() => {
            btnSubmitForm.disabled = false;
            btnSubmitForm.innerHTML = `
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px;">
                    <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
                <span>Simpan Kartu</span>
            `;
            checkInputCompleteness();
        });
    });

    // 6. Tombol Lepas Kartu (Unpair)
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-unpair-card');
        if (!btn) return;

        const id = btn.dataset.id;
        const tipe = btn.dataset.tipe || 'siswa';
        const nama = btn.dataset.nama;
        const serial = btn.dataset.serial;

        const confirmAction = () => {
            const payload = { tipe: tipe };
            if (tipe === 'guru') {
                payload.user_id = id;
            } else {
                payload.siswa_id = id;
            }

            fetch('{{ route("nfc.unpair", [], false) }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(payload)
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const row = document.getElementById(`row-${tipe}-${id}`);
                    if (row) row.remove();
                    const mCard = document.getElementById(`mcard-${tipe}-${id}`);
                    if (mCard) mCard.remove();
                    const mobileList = document.getElementById('nfcMobileRecentList');
                    if (mobileList && !mobileList.querySelector('.nfc-fl-recent-card') && !document.getElementById('nfcMobileEmptyRecent')) {
                        const emp = document.createElement('div');
                        emp.className = 'nfc-fl-empty';
                        emp.id = 'nfcMobileEmptyRecent';
                        emp.textContent = 'Belum ada riwayat pairing kartu pada sesi ini.';
                        mobileList.appendChild(emp);
                    }

                    if (tipe === 'guru') {
                        const foundG = gurusData.find(g => g.id == id);
                        if (foundG) foundG.rfid_uid = null;
                        const statG = document.getElementById('statGuruTerdaftar');
                        const statGB = document.getElementById('statGuruBelum');
                        if (statG && statGB) {
                            statG.textContent = Math.max(0, parseInt(statG.textContent || '0', 10) - 1);
                            statGB.textContent = parseInt(statGB.textContent || '0', 10) + 1;
                        }
                    } else {
                        const foundS = siswasData.find(s => s.id == id);
                        if (foundS) foundS.rfid_uid = null;
                        const statTerdaftar = document.getElementById('statTerdaftar');
                        const statBelum = document.getElementById('statBelum');
                        if (statTerdaftar && statBelum) {
                            statTerdaftar.textContent = Math.max(0, parseInt(statTerdaftar.textContent || '0', 10) - 1);
                            statBelum.textContent = parseInt(statBelum.textContent || '0', 10) + 1;
                        }
                    }

                    if (window.Swal) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Kartu Dilepas',
                            text: data.message,
                            timer: 1500,
                            showConfirmButton: false,
                            toast: true,
                            position: 'top-end'
                        });
                    }
                }
            })
            .catch(err => console.error('Unpair error:', err));
        };

        const targetLabel = tipe === 'guru' ? 'Guru/Pegawai' : 'Santri';
        if (window.Swal) {
            Swal.fire({
                title: `Lepas Kartu ${targetLabel}?`,
                html: `Apakah Anda yakin ingin melepas kartu <strong>${escapeHtml(serial)}</strong> dari ${targetLabel} <strong>${escapeHtml(nama)}</strong>?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#DC2626',
                cancelButtonColor: '#6B7280',
                confirmButtonText: 'Ya, Lepas Kartu',
                cancelButtonText: 'Batal'
            }).then(result => {
                if (result.isConfirmed) confirmAction();
            });
        } else {
            if (confirm(`Lepas kartu ${serial} dari ${nama}?`)) confirmAction();
        }
    });

    function prependRecentRow(item) {
        const emptyRow = document.getElementById('rowEmptyRecent');
        if (emptyRow) emptyRow.remove();

        const tipe = item.tipe || 'siswa';
        const oldRow = document.getElementById(`row-${tipe}-${item.id}`);
        if (oldRow) oldRow.remove();

        const tr = document.createElement('tr');
        tr.id = `row-${tipe}-${item.id}`;
        tr.dataset.id = item.id;
        tr.dataset.tipe = tipe;
        tr.dataset.serial = item.rfid_uid;

        let badgeHtml = '';
        if (tipe === 'guru') {
            badgeHtml = `<span class="badge-lembaga badge-lembaga-sma" style="background:#e0e7ff; color:#3730a3; font-weight:700;">Guru / Pegawai</span>`;
            if (item.kelas) {
                badgeHtml += `<span style="font-size:12px; color:var(--text-muted); margin-left:4px;">${escapeHtml(item.kelas)}</span>`;
            }
        } else {
            const badgeColor = (item.jenjang || '').toUpperCase() === 'SMP' ? 'smp' : ((item.jenjang || '').toUpperCase() === 'SMA' ? 'sma' : 'pondok');
            badgeHtml = `<span class="badge-lembaga badge-lembaga-${badgeColor}">${escapeHtml(item.jenjang || 'Pondok')}</span>`;
            if (item.kelas) {
                badgeHtml += `<span style="font-size:12px; color:var(--text-muted); margin-left:4px;">${escapeHtml(item.kelas)}</span>`;
            }
        }

        tr.innerHTML = `
            <td style="color:var(--text-muted); font-size:12px;">Baru</td>
            <td>
                <span class="nfc-table-serial-badge">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:12px;height:12px;">
                        <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                        <line x1="2" y1="10" x2="22" y2="10"></line>
                    </svg>
                    <code>${escapeHtml(item.rfid_uid)}</code>
                </span>
            </td>
            <td class="cell-nama">
                <span class="nama-text" style="font-weight:600;">${escapeHtml(item.nama_lengkap || item.nama)}</span>
            </td>
            <td>
                ${badgeHtml}
            </td>
            <td style="color:var(--text-muted);">${escapeHtml(item.kamar || (tipe === 'guru' ? 'Staf / Pendidik' : '-'))}</td>
            <td style="text-align: center;">
                <button type="button"
                        class="action-btn action-btn-koreksi btn-unpair-card"
                        data-id="${item.id}"
                        data-tipe="${tipe}"
                        data-nama="${escapeHtml(item.nama_lengkap || item.nama)}"
                        data-serial="${escapeHtml(item.rfid_uid)}"
                        title="Lepas Kartu">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:13px;height:13px;">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                    <span>Lepas</span>
                </button>
            </td>
        `;

        recentTbody.insertBefore(tr, recentTbody.firstChild);

        // Sinkronisasi kartu mobile Flutter (Riwayat Input Terkini)
        const mobileList = document.getElementById('nfcMobileRecentList');
        if (mobileList) {
            const mobileEmpty = document.getElementById('nfcMobileEmptyRecent');
            if (mobileEmpty) mobileEmpty.remove();
            const oldMCard = document.getElementById(`mcard-${tipe}-${item.id}`);
            if (oldMCard) oldMCard.remove();

            const namaVal = item.nama_lengkap || item.nama || '-';
            const parts = String(namaVal).trim().split(/\s+/).filter(Boolean);
            const initials = (parts.length >= 2 ? (parts[0][0] + parts[1][0]) : String(namaVal).slice(0, 2)).toUpperCase();
            const kamarVal = item.kamar || (tipe === 'guru' ? 'Staf / Pendidik' : '');

            const mCard = document.createElement('div');
            mCard.className = 'nfc-fl-recent-card';
            mCard.id = `mcard-${tipe}-${item.id}`;
            mCard.dataset.id = item.id;
            mCard.dataset.tipe = tipe;
            mCard.dataset.serial = item.rfid_uid;
            mCard.innerHTML = `
                <div class="nfc-fl-recent-top">
                    <span class="nfc-table-serial-badge">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:12px;height:12px;">
                            <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                            <line x1="2" y1="10" x2="22" y2="10"></line>
                        </svg>
                        <code>${escapeHtml(item.rfid_uid)}</code>
                    </span>
                    <span class="nfc-fl-no-pill" style="background:#eff6ff; color:#0052ff;">Baru</span>
                </div>
                <div class="nfc-fl-recent-body">
                    <div class="nfc-fl-avatar ${tipe === 'guru' ? 'is-guru' : ''}">${escapeHtml(initials)}</div>
                    <div class="nfc-fl-recent-info">
                        <div class="nfc-fl-recent-name">${escapeHtml(namaVal)}</div>
                        <div class="nfc-fl-recent-meta">
                            ${badgeHtml}
                            ${kamarVal ? `<span class="nfc-fl-meta-text">&bull; ${escapeHtml(kamarVal)}</span>` : ''}
                        </div>
                    </div>
                </div>
                <div class="nfc-fl-recent-foot">
                    <button type="button"
                            class="btn-unpair-card nfc-fl-unpair-btn"
                            data-id="${item.id}"
                            data-tipe="${tipe}"
                            data-nama="${escapeHtml(namaVal)}"
                            data-serial="${escapeHtml(item.rfid_uid)}"
                            title="Lepas Kartu">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px;">
                            <line x1="18" y1="6" x2="6" y2="18"></line>
                            <line x1="6" y1="6" x2="18" y2="18"></line>
                        </svg>
                        <span>Lepas Kartu</span>
                    </button>
                </div>
            `;
            mobileList.insertBefore(mCard, mobileList.firstChild);
        }
    }

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }
});
</script>
@endsection

