@php
    $sesisJson = $sesis->map(function ($s) {
        $allocs = isset($s->allocations) ? $s->allocations : collect();
        $allocDeviceIds = $allocs->pluck('device_id')->filter()->join(' ');
        $allocTargets = $allocs->pluck('target_filter')->filter()->join(' ');

        $allocationsList = $allocs->map(function ($alloc) {
            $genderTag = $alloc->target_gender === 'L' ? ' [Putra]' : ($alloc->target_gender === 'P' ? ' [Putri]' : '');
            $targetDetail = '';
            if ($alloc->target_kategori === 'kamar' && $alloc->target_filter) {
                $targetDetail = 'Kamar: ' . \Illuminate\Support\Str::limit($alloc->target_filter, 32);
            } elseif ($alloc->target_kategori === 'kelas_pengajian' && $alloc->target_filter) {
                $targetDetail = 'Pengajian: ' . \Illuminate\Support\Str::limit($alloc->target_filter, 32);
            } elseif ($alloc->target_kategori === 'kelas_sekolah' && $alloc->target_filter) {
                $targetDetail = 'Sekolah: ' . $alloc->target_filter;
            }

            return [
                'device_id'     => ($alloc->device_id ?: 'Semua Mesin') . $genderTag,
                'lokasi'        => $alloc->device?->nama_lokasi ?: '',
                'gender'        => $alloc->target_gender ?? '',
                'target_detail' => $targetDetail,
            ];
        })->values()->all();

        $targetKat = $s->target_kategori ?? 'semua_santri';
        if ($allocs->isNotEmpty()) {
            $targetSummary = $allocs->map(function ($a) {
                $g = $a->target_gender === 'L' ? 'Putra' : ($a->target_gender === 'P' ? 'Putri' : '');
                return match($a->target_kategori) {
                    'gender'          => ($g ? "Khusus {$g}" : 'Semua Santri'),
                    'kamar'           => 'Kamar: ' . ($a->target_filter ?: 'Semua') . ($g ? " [{$g}]" : ''),
                    'kelas_pengajian' => 'Pengajian: ' . ($a->target_filter ?: 'Semua') . ($g ? " [{$g}]" : ''),
                    'kelas_sekolah'   => 'Sekolah: ' . ($a->target_filter ?: 'Semua') . ($g ? " [{$g}]" : ''),
                    'pegawai'         => 'Pegawai',
                    default           => 'Semua Santri' . ($g ? " [{$g}]" : ''),
                };
            })->unique()->values()->implode(' • ');
        } elseif ($targetKat === 'kamar_khusus') {
            $targetSummary = 'Kamar: ' . ($s->target_filter ?: 'Reguler');
        } elseif ($targetKat === 'sekolah') {
            $targetSummary = 'Sekolah (' . ($s->target_filter ?: 'Semua Siswa') . ')';
        } elseif ($targetKat === 'pegawai') {
            $targetSummary = 'Guru & Pegawai';
        } else {
            $targetSummary = 'Semua Santri';
        }

        return [
            'id'               => $s->id,
            'kode_sesi'        => $s->kode_sesi,
            'nama_sesi'        => $s->nama_sesi,
            'jam_mulai'        => substr((string) $s->jam_mulai, 0, 5),
            'jam_selesai'      => substr((string) $s->jam_selesai, 0, 5),
            'toleransi_menit'  => (int) ($s->toleransi_menit ?? 15),
            'device_id_target' => $s->device_id_target ?? '',
            'nama_lokasi'      => $s->nama_lokasi ?? '',
            'kategori'         => strtolower((string) ($s->kategori ?? 'sholat')),
            'target_kategori'  => $targetKat,
            'target_filter'    => $s->target_filter ?? '',
            'alloc_devices'    => $allocDeviceIds,
            'alloc_targets'    => $allocTargets,
            'allocations_list' => $allocationsList,
            'target_summary'   => $targetSummary,
            'edit_url'         => route('pengaturan.sesi.edit', $s->id),
        ];
    })->values();

    $devicesJson = $allDevices->map(function ($d) {
        $lastSeenLabel = $d->last_seen_at
            ? 'Terhubung ' . \Carbon\Carbon::parse($d->last_seen_at)->diffForHumans()
            : 'Belum pernah mengirim sinyal';

        return [
            'id'              => $d->id,
            'device_id'       => $d->device_id,
            'nama_lokasi'     => $d->nama_lokasi ?? '',
            'kategori_area'   => strtolower((string) ($d->kategori_area ?? 'pondok')),
            'ip_address'      => $d->ip_address ?? '',
            'status_aktif'    => (bool) $d->status_aktif,
            'total_sesi'      => (int) ($d->total_sesi ?? 0),
            'is_unlabeled'    => str_contains(strtolower((string) ($d->nama_lokasi ?? '')), 'belum diberi lokasi'),
            'last_seen_label' => $lastSeenLabel,
            'toggle_url'      => route('pengaturan.sesi.device.toggle', $d->id),
            'delete_url'      => route('pengaturan.sesi.device.destroy', $d->id),
        ];
    })->values();

    $initialTab = request('tab') === 'devices' ? 'devices' : 'sesi';
@endphp

@extends('layouts.presensi-nfc', [
    'nfcPage' => 'pengaturan',
    'activeSidebarKey' => $initialTab,
    'sesiCount' => $sesis->count(),
    'deviceCount' => $allDevices->count(),
])

@section('title', 'Pengaturan Sesi & Perangkat Presensi RFID')

@push('styles')
<style>
    /* ========================================================
       FLUTTER MATERIAL 3 MOBILE VIEW — PENGATURAN SESI & ESP32
       ======================================================== */
    .ps-mobile-only,
    .ps-mobile-bottom-bar,
    .ps-mobile-sheet-backdrop,
    .ps-mobile-sheet {
        display: none;
    }

    @media (max-width: 768px) {
        .ps-desktop-only {
            display: none !important;
        }
        .ps-page-shell {
            padding-bottom: 16px;
        }
        .ps-page-shell > .ps-mobile-only {
            margin-top: 0 !important;
        }
        .ps-mobile-only {
            display: flex !important;
            flex-direction: column;
            gap: 12px;
            width: 100%;
            min-width: 0;
        }

        /* Flutter Hero Summary Banner */
        .ps-fl-hero {
            border-radius: 20px;
            padding: 15px 16px;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: linear-gradient(135deg, #0052FF 0%, #1d4ed8 100%);
            box-shadow: 0 8px 20px rgba(0, 82, 255, 0.22);
            transition: background 0.25s ease;
        }
        .ps-fl-hero.is-live {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            box-shadow: 0 8px 20px rgba(5, 150, 105, 0.24);
        }
        .ps-fl-hero-icon {
            width: 46px;
            height: 46px;
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.2);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        /* Compact 3-Column Metric Tiles */
        .ps-fl-stat-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 8px;
        }
        .ps-fl-stat-tile {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 10px 8px;
            text-align: center;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
            transition: border-color 0.15s ease, transform 0.12s ease;
        }
        .ps-fl-stat-tile:active {
            transform: scale(0.98);
        }
        .ps-fl-stat-tile.is-active {
            border-color: #93c5fd;
            background: #eff6ff;
        }

        /* Flutter Material 3 Segmented Tab Bar */
        .ps-fl-tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4px;
            padding: 4px;
            border-radius: 15px;
            background: #e2e8f0;
        }
        .ps-fl-tab-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 9px 10px;
            border-radius: 11px;
            border: none;
            background: transparent;
            color: #475569;
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.18s ease;
            min-width: 0;
        }
        .ps-fl-tab-btn.is-active {
            background: #ffffff;
            color: #0052FF;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08);
        }
        .ps-fl-tab-badge {
            font-size: 10.5px;
            font-weight: 800;
            padding: 1px 6px;
            border-radius: 999px;
            background: rgba(15, 23, 42, 0.08);
            color: inherit;
        }
        .ps-fl-tab-btn.is-active .ps-fl-tab-badge {
            background: #eff6ff;
            color: #0052FF;
        }

        /* Search Pill + Filter Button */
        .ps-fl-search-row {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .ps-fl-search-box {
            flex: 1;
            min-width: 0;
            position: relative;
            display: flex;
            align-items: center;
        }
        .ps-fl-search-input {
            width: 100%;
            height: 44px;
            padding: 0 34px 0 38px;
            border-radius: 14px;
            border: 1.5px solid #e2e8f0;
            background: #ffffff;
            font-size: 13.5px;
            color: #0f172a;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
            outline: none;
        }
        .ps-fl-search-input:focus {
            border-color: #0052FF;
            box-shadow: 0 0 0 3px rgba(0, 82, 255, 0.12);
        }
        .ps-fl-filter-btn {
            height: 44px;
            padding: 0 13px;
            border-radius: 14px;
            border: 1.5px solid #e2e8f0;
            background: #ffffff;
            color: #334155;
            font-size: 12.5px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            flex-shrink: 0;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
        }
        .ps-fl-filter-btn.has-filter {
            border-color: #0052FF;
            background: #eff6ff;
            color: #0052FF;
        }

        /* Swipeable Flutter ChoiceChips */
        .ps-fl-chip-strip {
            display: flex;
            align-items: center;
            gap: 7px;
            overflow-x: auto;
            padding: 2px 1px 4px;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
        }
        .ps-fl-chip-strip::-webkit-scrollbar {
            display: none;
        }
        .ps-fl-choice-chip {
            flex: 0 0 auto;
            padding: 6px 13px;
            border-radius: 999px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            color: #475569;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .ps-fl-choice-chip.is-selected {
            background: #0052FF;
            border-color: #0052FF;
            color: #ffffff;
            box-shadow: 0 3px 10px rgba(0, 82, 255, 0.24);
        }

        /* Compact Mobile Table (Pas Layar, 0px Geser Horizontal) */
        .ps-m-tap-hint {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 11.5px;
            font-weight: 500;
            color: #64748b;
            padding: 0 2px;
        }
        .ps-m-table-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        }
        .ps-m-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
        }
        .ps-m-table thead th {
            background: #0F2C59 !important;
            color: #ffffff !important;
            font-size: 10px !important;
            font-weight: 700 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.03em !important;
            padding: 10px 6px !important;
            border: none !important;
            text-align: left;
            vertical-align: middle;
        }
        .ps-m-table thead th.col-chk {
            width: 34px;
            text-align: center;
            padding: 10px 2px 10px 8px !important;
        }
        .ps-m-table thead th.col-waktu {
            width: 92px;
            text-align: left;
        }
        .ps-m-table thead th.col-area {
            width: 72px;
            text-align: center;
        }
        .ps-m-table thead th.col-status {
            width: 78px;
            text-align: right;
            padding-right: 10px !important;
        }
        .ps-m-table tbody tr.ps-m-row {
            border-bottom: 1px solid #f1f5f9;
            background: #ffffff;
            cursor: pointer;
            -webkit-tap-highlight-color: transparent;
            transition: background-color 0.12s ease;
        }
        .ps-m-table tbody tr.ps-m-row:last-child {
            border-bottom: none;
        }
        .ps-m-table tbody tr.ps-m-row:active {
            background: #eff6ff;
        }
        .ps-m-table tbody tr.ps-m-row.is-selected {
            background: #f0f6ff;
        }
        .ps-m-table tbody td {
            padding: 10px 6px;
            vertical-align: middle;
            font-size: 12.5px;
            color: #0f172a;
        }
        .ps-m-table tbody td.col-chk {
            width: 34px;
            text-align: center;
            padding: 10px 2px 10px 8px;
        }
        .ps-m-table tbody td.col-status {
            text-align: right;
            padding-right: 8px;
        }
        .ps-m-title {
            font-size: 13px;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.28;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            word-break: break-word;
        }
        .ps-m-sub {
            margin-top: 2px;
            font-size: 10.5px;
            color: #64748b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .ps-m-time-main {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 11.5px;
            font-weight: 700;
            color: #1d4ed8;
            white-space: nowrap;
            line-height: 1.25;
        }
        .ps-m-time-sub {
            margin-top: 2px;
            font-size: 10px;
            font-weight: 600;
            color: #64748b;
            white-space: nowrap;
        }
        .ps-m-status-wrap {
            display: inline-flex;
            align-items: center;
            justify-content: flex-end;
            gap: 3px;
            white-space: nowrap;
        }
        .ps-m-chevron {
            width: 14px;
            height: 14px;
            color: #94a3b8;
            flex-shrink: 0;
        }
        .ps-fl-detail-box {
            background: #f8fafc;
            border: 1px solid #f1f5f9;
            border-radius: 13px;
            padding: 11px 12px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .ps-fl-action-btn {
            min-height: 41px;
            padding: 9px 10px;
            border-radius: 12px;
            font-size: 12.5px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            width: 100%;
            text-decoration: none;
            transition: transform 0.12s ease, opacity 0.15s ease;
        }
        .ps-fl-action-btn:active {
            transform: scale(0.97);
        }

        /* Dark Mode Mobile Table & Sheet */
        html.dark-mode .ps-m-table-card {
            background: #141c28;
            border-color: #263449;
        }
        html.dark-mode .ps-m-table thead th {
            background: #0B1F40 !important;
            color: #f8fafc !important;
        }
        html.dark-mode .ps-m-table tbody tr.ps-m-row {
            background: #141c28;
            border-bottom-color: #1e293b;
        }
        html.dark-mode .ps-m-table tbody tr.ps-m-row.is-selected {
            background: rgba(29, 78, 216, 0.16);
        }
        html.dark-mode .ps-m-title {
            color: #f8fafc;
        }
        html.dark-mode .ps-m-sub,
        html.dark-mode .ps-m-time-sub,
        html.dark-mode .ps-m-tap-hint {
            color: #94a3b8;
        }
        html.dark-mode .ps-m-time-main {
            color: #60a5fa;
        }
        html.dark-mode .ps-mobile-sheet {
            background: #141c28;
            color: #f8fafc;
        }
        html.dark-mode .ps-fl-detail-box {
            background: #0f172a;
            border-color: #1e293b;
        }

        @media (max-width: 380px) {
            .ps-m-table thead th {
                font-size: 9.5px !important;
                padding: 9px 4px !important;
            }
            .ps-m-table thead th.col-waktu {
                width: 84px;
            }
            .ps-m-table thead th.col-status {
                width: 72px;
            }
            .ps-m-table tbody td {
                padding: 9px 4px;
            }
            .ps-m-title {
                font-size: 12.5px;
            }
            .ps-m-time-main {
                font-size: 11px;
            }
        }

        /* Sticky Mobile Bottom Bar (Flutter FAB / Bulk Bar) */
        .ps-mobile-bottom-bar {
            display: flex !important;
            align-items: center;
            gap: 10px;
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 95;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-top: 1px solid #e2e8f0;
            padding: 10px 14px calc(10px + env(safe-area-inset-bottom, 0px));
            box-shadow: 0 -6px 20px rgba(15, 23, 42, 0.08);
        }
        .ps-fl-fab-primary {
            flex: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12.5px 16px;
            border-radius: 14px;
            border: none;
            background: #0052FF;
            color: #ffffff;
            font-size: 14px;
            font-weight: 800;
            text-decoration: none;
            cursor: pointer;
            box-shadow: 0 6px 16px rgba(0, 82, 255, 0.28);
        }
        .ps-fl-fab-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 12px 14px;
            border-radius: 14px;
            border: 1.5px solid #cbd5e1;
            background: #ffffff;
            color: #1e293b;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
        }
        .ps-fl-fab-danger {
            flex: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 12px 14px;
            border-radius: 14px;
            border: none;
            background: #e11d48;
            color: #ffffff;
            font-size: 13.5px;
            font-weight: 800;
            cursor: pointer;
            box-shadow: 0 6px 16px rgba(225, 29, 72, 0.25);
        }

        /* Flutter Material 3 Bottom Sheet */
        .ps-mobile-sheet-backdrop {
            display: block;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.54);
            z-index: 180;
        }
        .ps-mobile-sheet {
            display: block;
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 190;
            background: #ffffff;
            border-radius: 24px 24px 0 0;
            padding: 10px 16px calc(18px + env(safe-area-inset-bottom, 0px));
            max-height: 85vh;
            overflow-y: auto;
            box-shadow: 0 -12px 32px rgba(15, 23, 42, 0.22);
            animation: psFlSlideUp 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .ps-fl-handle {
            width: 40px;
            height: 4px;
            border-radius: 999px;
            background: #cbd5e1;
            margin: 2px auto 12px;
        }
        .ps-fl-opt-tile {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 11px 13px;
            border-radius: 13px;
            border: 1.5px solid #e2e8f0;
            background: #ffffff;
            color: #1e293b;
            font-size: 13px;
            font-weight: 600;
            text-align: left;
            cursor: pointer;
            transition: all 0.14s ease;
        }
        .ps-fl-opt-tile.is-selected {
            border-color: #0052FF;
            background: #eff6ff;
            color: #0052FF;
            font-weight: 700;
        }

        @keyframes psFlSlideUp {
            from { transform: translateY(100%); }
            to { transform: translateY(0); }
        }
    }
</style>
@endpush

@section('content')
<div class="nfc-tw-scope ps-page-shell space-y-5"
     x-data="pengaturanSesiApp()"
     x-init="initApp()"
     @nfc-tab-switch.window="switchTab($event.detail.tab)">

    <!-- ======================================================= -->
    <!-- FILAMENT V4 PAGE HEADER: BREADCRUMB + TITLE + BLUE CTA  -->
    <!-- ======================================================= -->
    <div class="ps-desktop-only flex flex-col gap-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white border border-slate-200 rounded-2xl px-6 py-4 shadow-[0_2px_8px_rgba(15,23,42,0.04)]">
            <div class="min-w-0">
                <!-- Breadcrumb -->
                <nav class="flex items-center gap-2 text-[13px] font-medium text-gray-500 mb-1" aria-label="Breadcrumb">
                    <span>Perangkat &amp; RFID</span>
                    <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                    <span class="text-gray-700 font-semibold"
                          x-text="activeTab === 'devices' ? 'Perangkat ESP32' : 'Jadwal Sesi'">Jadwal Sesi</span>
                </nav>

                <!-- Bold Page Title -->
                <h1 class="text-2xl sm:text-[26px] font-extrabold tracking-tight text-gray-950 leading-tight">
                    <span x-show="activeTab === 'sesi'">Pengaturan Sesi &amp; Perangkat Presensi</span>
                    <span x-show="activeTab === 'devices'" x-cloak>Perangkat Mesin NFC (ESP32)</span>
                </h1>

                <p class="text-xs sm:text-[13px] text-gray-500 mt-1"
                   x-text="activeTab === 'sesi'
                       ? 'Kelola jadwal presensi otomatis, toleransi keterlambatan, alokasi mesin ESP32, dan target peserta.'
                       : 'Kelola nomor seri hardware ESP32 yang terdeteksi otomatis dan tetapkan nama lokasi pemasangannya.'">
                    Kelola jadwal presensi otomatis, toleransi keterlambatan, alokasi mesin ESP32, dan target peserta.
                </p>
            </div>

            <!-- Primary Action Button: Royal Blue (#1D4ED8) -->
            <div class="flex items-center gap-2.5 shrink-0">
                <a href="{{ route('dashboard-presensi') }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-white hover:bg-gray-50 border border-gray-200 text-gray-700 text-xs sm:text-sm font-semibold shadow-[0_1px_2px_rgba(0,0,0,0.03)] transition whitespace-nowrap">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span>Monitor Live RFID</span>
                </a>

                <a href="{{ route('pengaturan.sesi.create') }}"
                   x-show="activeTab === 'sesi'"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#1D4ED8] hover:bg-[#1E40AF] active:bg-[#1E3A8A] text-white text-sm font-semibold shadow-sm shadow-[#1D4ED8]/25 transition whitespace-nowrap">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Tambah Sesi Baru</span>
                </a>

                <button type="button"
                        x-show="activeTab === 'devices'"
                        x-cloak
                        @click="openCreateDeviceModal()"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#1D4ED8] hover:bg-[#1E40AF] active:bg-[#1E3A8A] text-white text-sm font-semibold shadow-sm shadow-[#1D4ED8]/25 transition whitespace-nowrap">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.141 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0" />
                    </svg>
                    <span>Deteksi / Daftarkan ESP32</span>
                </button>
            </div>
        </div>

        <!-- Sub-Tab Switcher (Pill Tengah) + Waktu Sistem Real-Time -->
        <div class="grid grid-cols-1 md:grid-cols-[1fr_auto_1fr] items-center gap-3">
            <div class="hidden md:block"></div>
            <div class="inline-flex items-center justify-self-center p-1.5 rounded-full bg-white border border-slate-200 shadow-[0_2px_8px_rgba(15,23,42,0.05)] gap-1">
                <button type="button"
                        @click="switchTab('sesi')"
                        :class="activeTab === 'sesi' ? 'bg-[#1D4ED8] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs sm:text-[13px] font-semibold transition whitespace-nowrap">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="9"></circle>
                        <polyline points="12 7 12 12 15 15"></polyline>
                    </svg>
                    <span>Jadwal Sesi</span>
                    <span :class="activeTab === 'sesi' ? 'bg-white/20 text-white' : 'bg-[#EFF4FF] text-[#1D4ED8]'"
                          class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full text-[11px] font-bold">{{ $sesis->count() }}</span>
                </button>
                <button type="button"
                        @click="switchTab('devices')"
                        :class="activeTab === 'devices' ? 'bg-[#1D4ED8] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs sm:text-[13px] font-semibold transition whitespace-nowrap">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <rect x="4" y="4" width="16" height="16" rx="2"></rect>
                        <rect x="9" y="9" width="6" height="6"></rect>
                    </svg>
                    <span>Perangkat ESP32</span>
                    <span :class="activeTab === 'devices' ? 'bg-white/20 text-white' : 'bg-[#EFF4FF] text-[#1D4ED8]'"
                          class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full text-[11px] font-bold">{{ $allDevices->count() }}</span>
                </button>
            </div>

            <div class="inline-flex items-center justify-self-center md:justify-self-end gap-2 px-3.5 py-2 rounded-full bg-white border border-slate-200 text-xs font-medium text-gray-600 shadow-[0_1px_3px_rgba(0,0,0,0.03)]">
                <span class="w-2 h-2 rounded-full bg-[#1D4ED8]"></span>
                <span>Waktu Sistem:</span>
                <span class="font-mono font-bold text-gray-900" x-text="clock">00:00:00</span>
                <span class="px-1.5 py-0.5 rounded-full bg-[#EFF4FF] text-[#1D4ED8] font-bold text-[10px]">WIB</span>
            </div>
        </div>
    </div>

    <!-- ======================================================= -->
    <!-- NOTIFIKASI FLASH SUKSES / VALIDASI ERROR (LIGHT MODE)   -->
    <!-- ======================================================= -->
    @if(session('success'))
        <div x-data="{ show: true }" x-show="show" x-transition
             class="flex items-center justify-between gap-3 px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 shadow-2xs">
            <div class="flex items-center gap-3">
                <div class="w-7 h-7 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
                <span class="text-sm font-semibold">{{ session('success') }}</span>
            </div>
            <button type="button" @click="show = false" class="p-1 rounded-lg text-emerald-600 hover:bg-emerald-100 transition">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    @endif

    @if(session('error') || $errors->any())
        <div x-data="{ show: true }" x-show="show" x-transition
             class="flex items-start justify-between gap-3 px-4 py-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 shadow-2xs">
            <div class="flex items-start gap-3">
                <div class="w-7 h-7 rounded-lg bg-rose-100 text-rose-600 flex items-center justify-center shrink-0 mt-0.5">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <div class="text-sm">
                    @if(session('error'))
                        <div class="font-semibold">{{ session('error') }}</div>
                    @endif
                    @if($errors->any())
                        <div class="font-semibold mb-1">Mohon periksa kembali input Anda:</div>
                        <ul class="list-disc list-inside text-xs text-rose-700 space-y-0.5">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
            <button type="button" @click="show = false" class="p-1 rounded-lg text-rose-600 hover:bg-rose-100 transition">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    @endif

    <!-- ======================================================= -->
    <!-- 4 KARTU RINGKASAN STATISTIK (CLEAN WHITE CARDS - DESKTOP)-->
    <!-- ======================================================= -->
    <div class="ps-desktop-only grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <!-- Total Sesi -->
        <div class="bg-white border border-gray-200 rounded-xl p-4 sm:p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] flex items-start justify-between">
            <div>
                <div class="text-xs font-semibold text-gray-500">Total Sesi Presensi</div>
                <div class="text-2xl sm:text-3xl font-extrabold text-gray-950 font-mono mt-1">{{ $sesis->count() }}</div>
                <div class="text-xs text-gray-500 mt-1">Jadwal otomatis terdaftar</div>
            </div>
            <div class="w-10 h-10 rounded-lg bg-[#EFF4FF] border border-[#0052FF]/15 text-[#0052FF] flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
            </div>
        </div>

        <!-- Sesi Aktif Jam Ini -->
        <div class="bg-white border border-gray-200 rounded-xl p-4 sm:p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] flex items-start justify-between">
            <div class="min-w-0 pr-2">
                <div class="text-xs font-semibold text-emerald-600 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping"></span>
                    <span>Sesi Aktif Jam Ini</span>
                </div>
                <div class="text-base sm:text-lg font-extrabold text-gray-950 truncate mt-1.5"
                     x-text="activeSessionsNow().length > 0 ? activeSessionsNow()[0].nama_sesi : 'Standby / Di Luar Jam'"></div>
                <div class="text-xs text-gray-500 mt-1"
                     x-text="activeSessionsNow().length > 0 ? (activeSessionsNow().length + ' sesi sedang berjalan aktif') : 'Menunggu jadwal berikutnya'"></div>
            </div>
            <div class="w-10 h-10 rounded-lg bg-emerald-50 border border-emerald-200/70 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                </svg>
            </div>
        </div>

        <!-- Mesin ESP32 Aktif -->
        <div class="bg-white border border-gray-200 rounded-xl p-4 sm:p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] flex items-start justify-between">
            <div>
                <div class="text-xs font-semibold text-gray-500">Mesin ESP32 Aktif</div>
                <div class="text-2xl sm:text-3xl font-extrabold text-gray-950 font-mono mt-1">
                    {{ $devices->count() }}
                    <span class="text-sm font-medium text-gray-400">/ {{ $allDevices->count() }}</span>
                </div>
                <div class="text-xs text-gray-500 mt-1">Titik pembaca kartu NFC</div>
            </div>
            <div class="w-10 h-10 rounded-lg bg-[#EFF4FF] border border-[#0052FF]/15 text-[#0052FF] flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                </svg>
            </div>
        </div>

        <!-- Kamar Santri Terdata -->
        <div class="bg-white border border-gray-200 rounded-xl p-4 sm:p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] flex items-start justify-between">
            <div>
                <div class="text-xs font-semibold text-gray-500">Kamar Santri Terdata</div>
                <div class="text-2xl sm:text-3xl font-extrabold text-gray-950 font-mono mt-1">{{ $kamars->count() }}</div>
                <div class="text-xs text-gray-500 mt-1">Asrama, SMP/SMA &amp; Pegawai</div>
            </div>
            <div class="w-10 h-10 rounded-lg bg-gray-100 border border-gray-200 text-gray-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </div>
        </div>
    </div>

    <!-- ======================================================= -->
    <!-- VIEW 1: KARTU TABEL JADWAL SESI (FILAMENT V4 - DESKTOP) -->
    <!-- ======================================================= -->
    <section x-show="activeTab === 'sesi'"
             class="ps-desktop-only bg-white border border-gray-200 rounded-xl shadow-[0_1px_3px_rgba(0,0,0,0.03)] overflow-visible">

        <!-- Card Top Toolbar: Bulk Actions + Category Pills + Search + Funnel Filter -->
        <div class="px-4 py-3.5 border-b border-gray-200 rounded-t-xl flex flex-wrap items-center justify-between gap-3 bg-white">
            <div class="flex flex-wrap items-center gap-2.5">
                <!-- Bulk Actions Dropdown (Gambar 5 Style - Aktif Setelah Data Dipilih) -->
                <div class="relative" @click.outside="showBulkMenu = false">
                    <button type="button"
                            :disabled="selectedSesiIds.length === 0"
                            @click="if (selectedSesiIds.length > 0) showBulkMenu = !showBulkMenu"
                            :class="selectedSesiIds.length > 0 ? 'bg-white text-gray-800 border-gray-300 hover:bg-gray-50 shadow-2xs cursor-pointer' : 'bg-gray-50 text-gray-400 border-gray-200 opacity-65 cursor-not-allowed'"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border text-xs sm:text-[13px] font-semibold transition">
                        <svg class="w-4 h-4 text-gray-500" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M10 3a1.5 1.5 0 110 3 1.5 1.5 0 010-3zM10 8.5a1.5 1.5 0 110 3 1.5 1.5 0 010-3zM11.5 15.5a1.5 1.5 0 10-3 0 1.5 1.5 0 003 0z" />
                        </svg>
                        <span>Aksi</span>
                        <span x-show="selectedSesiIds.length > 0"
                              x-cloak
                              x-text="selectedSesiIds.length"
                              class="inline-flex items-center justify-center min-w-[18px] h-[18px] px-1 rounded-full bg-[#0052FF] text-white text-[11px] font-bold"></span>
                    </button>

                    <div x-show="showBulkMenu && selectedSesiIds.length > 0"
                         x-cloak
                         x-transition
                         class="absolute left-0 mt-1.5 w-52 bg-white border border-gray-200 rounded-xl shadow-xl p-1.5 z-40">
                        <button type="button"
                                @click="showBulkMenu = false; showBulkDeleteModal = true"
                                class="w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-left text-[13px] font-semibold text-rose-600 hover:bg-rose-50 transition">
                            <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                            <span>Hapus terpilih</span>
                        </button>
                        <div class="my-1 border-t border-gray-100"></div>
                        <button type="button"
                                @click="selectedSesiIds = []; showBulkMenu = false"
                                class="w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-left text-[13px] font-medium text-gray-600 hover:bg-gray-50 transition">
                            <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                            <span>Batalkan pilihan</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Right: Search Input + Funnel Filter Button (Persis Gambar 3 & 4) -->
            <div class="flex items-center gap-2 ml-auto w-full sm:w-auto">
                <div class="relative flex-1 sm:w-64 sm:flex-none">
                    <svg class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <input type="text"
                           x-model="searchQuery"
                           @input="sesiPage = 1"
                           placeholder="Cari sesi, kode, lokasi..."
                           class="w-full pl-9 pr-8 py-1.5 rounded-lg bg-white border border-gray-200 focus:border-[#0052FF] focus:ring-2 focus:ring-[#0052FF]/15 text-sm text-gray-900 placeholder-gray-400 outline-none transition">
                    <button type="button"
                            x-show="searchQuery.length > 0"
                            @click="searchQuery = ''; sesiPage = 1"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-700">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Funnel Filter Button with Active Count Badge -->
                <div class="relative shrink-0" @click.outside="showSesiFilterPopover = false">
                    <button type="button"
                            @click="draftKategori = filterKategori; draftTarget = filterTarget; showSesiFilterPopover = !showSesiFilterPopover"
                            :class="(showSesiFilterPopover || activeFilterCount() > 0) ? 'border-[#0052FF] bg-[#EFF4FF]/60 text-[#0052FF]' : 'border-gray-200 bg-white hover:bg-gray-50 text-gray-500 hover:text-gray-800'"
                            class="relative w-9 h-9 rounded-lg border flex items-center justify-center transition"
                            title="Filter Jadwal Sesi">
                        <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M2.628 1.601C5.028 1.206 7.49 1 10 1s4.973.206 7.372.601a.75.75 0 01.628.74v2.288a2.25 2.25 0 01-.659 1.59l-4.682 4.683a2.25 2.25 0 00-.659 1.59v3.037c0 .684-.31 1.33-.844 1.757l-1.937 1.55A.75.75 0 018 18.25v-5.757a2.25 2.25 0 00-.659-1.591L2.659 6.22A2.25 2.25 0 012 4.629V2.34a.75.75 0 01.628-.74z" clip-rule="evenodd" />
                        </svg>
                        <span class="absolute -top-1.5 -right-1.5 min-w-[18px] h-[18px] px-1 rounded-md text-[10px] font-bold flex items-center justify-center border"
                              :class="activeFilterCount() > 0 ? 'bg-[#0052FF] text-white border-[#0052FF]' : 'bg-[#EFF4FF] text-[#0052FF] border-[#0052FF]/20'"
                              x-text="activeFilterCount()">0</span>
                    </button>

                    <!-- Popover Filter (Persis Gambar 4) -->
                    <div x-show="showSesiFilterPopover" x-cloak x-transition
                         class="absolute right-0 mt-2 w-72 bg-white border border-gray-200 rounded-xl shadow-xl z-40 overflow-hidden">
                        <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
                            <span class="text-sm font-bold text-gray-900">Filter</span>
                            <button type="button"
                                    @click="resetSesiFilters()"
                                    class="text-xs font-semibold text-rose-600 hover:underline">Reset</button>
                        </div>
                        <div class="p-4 space-y-3.5">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">Kategori Sesi</label>
                                <select x-model="draftKategori"
                                        class="w-full rounded-lg border border-gray-200 px-3 py-2 text-xs font-medium text-gray-800 outline-none focus:border-[#0052FF] focus:ring-2 focus:ring-[#0052FF]/15">
                                    <option value="all">Semua Kategori</option>
                                    <option value="sholat">Sholat</option>
                                    <option value="pengajian">Pengajian</option>
                                    <option value="sekolah">Sekolah</option>
                                    <option value="makan">Makan</option>
                                    <option value="pegawai">Pegawai</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">Target Peserta</label>
                                <select x-model="draftTarget"
                                        class="w-full rounded-lg border border-gray-200 px-3 py-2 text-xs font-medium text-gray-800 outline-none focus:border-[#0052FF] focus:ring-2 focus:ring-[#0052FF]/15">
                                    <option value="all">Semua Target</option>
                                    <option value="semua_santri">Semua Santri</option>
                                    <option value="kamar_khusus">Kamar Khusus</option>
                                    <option value="sekolah">Siswa Sekolah</option>
                                    <option value="pegawai">Guru &amp; Pegawai</option>
                                </select>
                            </div>
                            <button type="button"
                                    @click="applySesiFilters()"
                                    class="w-full py-2 px-3 rounded-lg bg-[#0052FF] hover:bg-[#0043D4] text-white text-xs font-semibold shadow-sm shadow-[#0052FF]/20 transition">
                                Terapkan filter
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Custom Kolom Toggle Button + Popover (Gambar Referensi) -->
                <div class="relative shrink-0" @click.outside="showSesiColPopover = false">
                    <button type="button"
                            @click="showSesiColPopover = !showSesiColPopover"
                            :class="hasHiddenSesiCols() ? 'border-[#0052FF] bg-[#EFF4FF]/60 text-[#0052FF]' : 'border-gray-200 bg-white hover:bg-gray-50 text-gray-500 hover:text-gray-800'"
                            class="relative w-9 h-9 rounded-lg border flex items-center justify-center transition"
                            title="Sesuaikan Kolom">
                        <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor">
                            <rect x="3" y="3" width="3.2" height="14" rx="1.6" />
                            <rect x="8.4" y="3" width="3.2" height="14" rx="1.6" />
                            <rect x="13.8" y="3" width="3.2" height="14" rx="1.6" />
                        </svg>
                    </button>

                    <div x-show="showSesiColPopover" x-cloak x-transition
                         class="absolute right-0 mt-2 w-52 bg-white border border-gray-200 rounded-xl shadow-xl p-3 z-40">
                        <div class="flex items-center justify-between pb-2 mb-2 border-b border-gray-100">
                            <span class="text-xs font-bold text-gray-900">Kolom</span>
                            <button type="button"
                                    @click="resetSesiCols()"
                                    class="text-[11px] font-semibold text-[#0052FF] hover:underline">Reset</button>
                        </div>
                        <div class="space-y-1 max-h-60 overflow-y-auto">
                            <label class="flex items-center gap-2 p-1 rounded hover:bg-gray-50 cursor-pointer text-xs font-medium text-gray-700">
                                <input type="checkbox" x-model="sesiCols.nama" @change="saveSesiCols()" class="w-3.5 h-3.5 rounded border-gray-300 text-[#0052FF] accent-[#0052FF]">
                                <span>Nama & Kode Sesi</span>
                            </label>
                            <label class="flex items-center gap-2 p-1 rounded hover:bg-gray-50 cursor-pointer text-xs font-medium text-gray-700">
                                <input type="checkbox" x-model="sesiCols.perangkat" @change="saveSesiCols()" class="w-3.5 h-3.5 rounded border-gray-300 text-[#0052FF] accent-[#0052FF]">
                                <span>Perangkat ESP32</span>
                            </label>
                            <label class="flex items-center gap-2 p-1 rounded hover:bg-gray-50 cursor-pointer text-xs font-medium text-gray-700">
                                <input type="checkbox" x-model="sesiCols.kategori" @change="saveSesiCols()" class="w-3.5 h-3.5 rounded border-gray-300 text-[#0052FF] accent-[#0052FF]">
                                <span>Kategori</span>
                            </label>
                            <label class="flex items-center gap-2 p-1 rounded hover:bg-gray-50 cursor-pointer text-xs font-medium text-gray-700">
                                <input type="checkbox" x-model="sesiCols.aktif" @change="saveSesiCols()" class="w-3.5 h-3.5 rounded border-gray-300 text-[#0052FF] accent-[#0052FF]">
                                <span>Aktif Jam Ini</span>
                            </label>
                            <label class="flex items-center gap-2 p-1 rounded hover:bg-gray-50 cursor-pointer text-xs font-medium text-gray-700">
                                <input type="checkbox" x-model="sesiCols.jadwal" @change="saveSesiCols()" class="w-3.5 h-3.5 rounded border-gray-300 text-[#0052FF] accent-[#0052FF]">
                                <span>Jadwal & Target</span>
                            </label>
                            <label class="flex items-center gap-2 p-1 rounded hover:bg-gray-50 cursor-pointer text-xs font-medium text-gray-700">
                                <input type="checkbox" x-model="sesiCols.aksi" @change="saveSesiCols()" class="w-3.5 h-3.5 rounded border-gray-300 text-[#0052FF] accent-[#0052FF]">
                                <span>Aksi</span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Selection Indicator Strip (Gambar 5 Style) -->
        <div x-show="selectedSesiIds.length > 0"
             x-cloak
             class="px-4 py-2.5 bg-[#F8FAFF] border-b border-gray-200 flex flex-wrap items-center justify-between gap-2 text-xs sm:text-[13px]">
            <span class="font-semibold text-gray-800">
                <span x-text="selectedSesiIds.length"></span> jadwal sesi dipilih
            </span>
            <div class="inline-flex items-center gap-3">
                <button type="button"
                        @click="selectAllFilteredSesi()"
                        class="font-semibold text-[#0052FF] hover:underline">
                    Pilih semua <span x-text="filteredSesiIds().length"></span>
                </button>
                <button type="button"
                        @click="selectedSesiIds = []"
                        class="font-semibold text-rose-600 hover:underline">
                    Batalkan pilihan
                </button>
            </div>
        </div>

        <!-- Tabel Sesi Presensi -->
        <div class="overflow-x-auto custom-scroll">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#0F2C59] text-[11.5px] font-bold uppercase tracking-wider text-white">
                        <th class="py-3.5 pl-4 pr-2 w-10">
                            <input type="checkbox"
                                   :checked="isAllPageSesiSelected()"
                                   @change="toggleSelectPageSesi($event.target.checked)"
                                   class="w-4 h-4 rounded border-white/50 bg-white/15 text-[#2563EB] accent-[#2563EB] focus:ring-white/30 cursor-pointer"
                                   aria-label="Pilih semua sesi di halaman ini">
                        </th>
                        <th class="py-3.5 px-4 whitespace-nowrap" x-show="sesiCols.nama">
                            <div class="inline-flex items-center gap-1">
                                <span>Nama &amp; Kode Sesi</span>
                                <svg class="w-3.5 h-3.5 text-white/75" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </th>
                        <th class="py-3.5 px-4 whitespace-nowrap" x-show="sesiCols.perangkat">Perangkat ESP32</th>
                        <th class="py-3.5 px-4 whitespace-nowrap" x-show="sesiCols.kategori">Kategori</th>
                        <th class="py-3.5 px-4 text-center whitespace-nowrap" x-show="sesiCols.aktif">Aktif Jam Ini</th>
                        <th class="py-3.5 px-4 whitespace-nowrap" x-show="sesiCols.jadwal">
                            <div class="inline-flex items-center gap-1">
                                <span>Jadwal &amp; Target</span>
                                <svg class="w-3.5 h-3.5 text-white/75" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </th>
                        <th class="py-3.5 pl-4 pr-5 text-right whitespace-nowrap" x-show="sesiCols.aksi">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm bg-white">
                    @forelse($sesis as $s)
                        @php
                            $jamMulaiShort = substr((string) $s->jam_mulai, 0, 5);
                            $jamSelesaiShort = substr((string) $s->jam_selesai, 0, 5);
                            $targetKat = $s->target_kategori ?? 'semua_santri';
                            $kat = strtolower((string) ($s->kategori ?? 'sholat'));

                            $kategoriPill = match($kat) {
                                'sholat' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
                                'pengajian' => 'bg-teal-50 text-teal-700 ring-teal-600/20',
                                'sekolah' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
                                'makan' => 'bg-purple-50 text-purple-700 ring-purple-600/20',
                                'pegawai' => 'bg-[#EFF4FF] text-[#0052FF] ring-[#0052FF]/20',
                                default => 'bg-gray-100 text-gray-700 ring-gray-500/20',
                            };
                        @endphp
                        <tr x-show="isSesiRowVisible({{ $s->id }})"
                            :class="isSesiSelected({{ $s->id }}) ? 'bg-[#F8FAFF] shadow-[inset_3px_0_0_#0052FF]' : 'hover:bg-gray-50/80'"
                            class="transition-colors">

                            <!-- Checkbox Row -->
                            <td class="py-3.5 pl-4 pr-2">
                                <input type="checkbox"
                                       :checked="isSesiSelected({{ $s->id }})"
                                       @change="toggleSesiSelect({{ $s->id }}, $event.target.checked)"
                                       class="w-4 h-4 rounded border-gray-300 text-[#0052FF] accent-[#0052FF] focus:ring-[#0052FF]/25 cursor-pointer"
                                       aria-label="Pilih {{ $s->nama_sesi }}">
                            </td>

                            <!-- Nama Sesi & Kode -->
                            <td class="py-3.5 px-4 min-w-[190px]" x-show="sesiCols.nama">
                                <div class="font-semibold text-gray-900">{{ $s->nama_sesi }}</div>
                                <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-xs text-gray-500">
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-gray-100 text-gray-700 font-mono text-[11px] font-semibold whitespace-nowrap">
                                        {{ $s->kode_sesi }}
                                    </span>
                                    <span>•</span>
                                    @if(($s->toleransi_menit ?? 0) > 0)
                                        <span class="whitespace-nowrap">Toleransi {{ $s->toleransi_menit }} menit</span>
                                    @else
                                        <span class="whitespace-nowrap">Tanpa batas terlambat</span>
                                    @endif
                                </div>
                            </td>

                            <!-- Perangkat ESP32 -->
                            <td class="py-3.5 px-4 min-w-[200px]" x-show="sesiCols.perangkat">
                                @if(isset($s->allocations) && $s->allocations->isNotEmpty())
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach($s->allocations as $alloc)
                                            @php
                                                $genderTag = '';
                                                if ($alloc->target_gender === 'L') {
                                                    $genderTag = ' [Putra]';
                                                } elseif ($alloc->target_gender === 'P') {
                                                    $genderTag = ' [Putri]';
                                                }

                                                $badgeColor = match($alloc->target_gender) {
                                                    'L' => 'bg-[#EFF4FF] text-[#0052FF] border-[#0052FF]/20',
                                                    'P' => 'bg-pink-50 text-pink-700 border-pink-200',
                                                    default => 'bg-gray-100 text-gray-800 border-gray-200',
                                                };

                                                $devLabel = trim((string) ($alloc->device_id ?: 'Semua Mesin'));
                                                $locLabel = trim((string) ($alloc->device?->nama_lokasi ?? ''));
                                                $showLocDiff = $locLabel !== '' && strcasecmp($locLabel, $devLabel) !== 0;

                                                $targetDetail = '';
                                                if ($alloc->target_kategori === 'kamar' && $alloc->target_filter) {
                                                    $targetDetail = 'Kamar: ' . \Illuminate\Support\Str::limit($alloc->target_filter, 18);
                                                } elseif ($alloc->target_kategori === 'kelas_pengajian' && $alloc->target_filter) {
                                                    $targetDetail = 'Pengajian: ' . \Illuminate\Support\Str::limit($alloc->target_filter, 18);
                                                } elseif ($alloc->target_kategori === 'kelas_sekolah' && $alloc->target_filter) {
                                                    $targetDetail = 'Sekolah: ' . $alloc->target_filter;
                                                }
                                            @endphp
                                            <div class="inline-flex items-center gap-1.5 flex-wrap">
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md font-mono text-[11px] font-semibold border whitespace-nowrap {{ $badgeColor }}">
                                                    <svg class="w-3.5 h-3.5 shrink-0 opacity-75" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <rect x="4" y="4" width="16" height="16" rx="2"></rect>
                                                        <rect x="9" y="9" width="6" height="6"></rect>
                                                    </svg>
                                                    <span>{{ $devLabel }}{{ $genderTag }}</span>
                                                </span>
                                                @if($showLocDiff)
                                                    <span class="text-[11px] text-gray-500 font-medium whitespace-nowrap">({{ $locLabel }})</span>
                                                @endif
                                                @if($targetDetail)
                                                    <span class="text-[10.5px] text-gray-400 whitespace-nowrap">• {{ $targetDetail }}</span>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @elseif($s->device_id_target)
                                    @php
                                        $devTarget = trim((string) $s->device_id_target);
                                        $locTarget = trim((string) ($s->nama_lokasi ?? ''));
                                    @endphp
                                    <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-[#EFF4FF] text-[#0052FF] border border-[#0052FF]/20 font-mono text-[11px] font-semibold whitespace-nowrap">
                                        {{ $devTarget }}
                                    </div>
                                    @if($locTarget !== '' && strcasecmp($locTarget, $devTarget) !== 0)
                                        <div class="text-xs text-gray-500 mt-1">{{ $locTarget }}</div>
                                    @endif
                                @else
                                    <span class="text-gray-700 font-medium whitespace-nowrap">Semua Perangkat</span>
                                    <div class="text-xs text-gray-400 whitespace-nowrap">Lintas lokasi (Global)</div>
                                @endif
                            </td>

                            <!-- Kategori Pill (Persis Status Pill Gambar Referensi) -->
                            <td class="py-3.5 px-4 whitespace-nowrap" x-show="sesiCols.kategori">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold ring-1 ring-inset {{ $kategoriPill }}">
                                    {{ $kat }}
                                </span>
                            </td>

                            <!-- Aktif Jam Ini (Check / Cross Circle Persis Gambar Referensi) -->
                            <td class="py-3.5 px-4 text-center" x-show="sesiCols.aktif">
                                <template x-if="isTimeActive('{{ $jamMulaiShort }}', '{{ $jamSelesaiShort }}')">
                                    <svg class="w-5 h-5 text-emerald-600 mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" title="Sedang Aktif Jam Ini">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </template>
                                <template x-if="!isTimeActive('{{ $jamMulaiShort }}', '{{ $jamSelesaiShort }}')">
                                    <svg class="w-5 h-5 text-rose-500 mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" title="Di Luar Jam Aktif">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </template>
                            </td>

                            <!-- Jadwal & Target -->
                            <td class="py-3.5 px-4 whitespace-nowrap" x-show="sesiCols.jadwal">
                                <div class="font-mono text-xs font-semibold text-gray-800">
                                    {{ $jamMulaiShort }} - {{ $jamSelesaiShort }} WIB
                                </div>
                                <div class="text-xs text-gray-500 mt-0.5">
                                    @if(isset($s->allocations) && $s->allocations->isNotEmpty())
                                        @php
                                            $targetSummaries = $s->allocations->map(function($a) {
                                                $g = $a->target_gender === 'L' ? 'Putra' : ($a->target_gender === 'P' ? 'Putri' : '');
                                                return match($a->target_kategori) {
                                                    'gender' => ($g ? "Khusus $g" : 'Semua Santri'),
                                                    'kamar' => 'Kamar: ' . ($a->target_filter ?: 'Semua') . ($g ? " [$g]" : ''),
                                                    'kelas_pengajian' => 'Pengajian: ' . ($a->target_filter ?: 'Semua') . ($g ? " [$g]" : ''),
                                                    'kelas_sekolah' => 'Sekolah: ' . ($a->target_filter ?: 'Semua') . ($g ? " [$g]" : ''),
                                                    'pegawai' => 'Pegawai',
                                                    default => 'Semua Santri' . ($g ? " [$g]" : ''),
                                                };
                                            })->unique()->values();
                                        @endphp
                                        <span>{{ $targetSummaries->implode(' • ') }}</span>
                                    @elseif($targetKat === 'kamar_khusus')
                                        Kamar: <span class="font-semibold text-gray-700">{{ $s->target_filter ?: 'Reguler' }}</span>
                                    @elseif($targetKat === 'sekolah')
                                        Sekolah ({{ $s->target_filter ?: 'Semua Siswa' }})
                                    @elseif($targetKat === 'pegawai')
                                        Guru &amp; Pegawai
                                    @else
                                        Semua Santri
                                    @endif
                                </div>
                            </td>

                            <!-- Inline Actions: Electric Blue Edit + Red Delete -->
                            <td class="py-3.5 pl-4 pr-5 whitespace-nowrap text-right" x-show="sesiCols.aksi">
                                <div class="inline-flex items-center justify-end gap-3.5">
                                    <a href="{{ route('pengaturan.sesi.edit', $s->id) }}"
                                       class="inline-flex items-center gap-1 text-xs font-semibold text-[#0052FF] hover:text-[#0043D4] transition">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                        <span>Edit</span>
                                    </a>

                                    <button type="button"
                                            @click="confirmDeleteSesi({{ $s->id }}, @js($s->nama_sesi), @js($s->kode_sesi))"
                                            class="inline-flex items-center gap-1 text-xs font-semibold text-rose-600 hover:text-rose-700 transition">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                        <span>Delete</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-14 px-6 text-center">
                                <div class="w-12 h-12 rounded-xl bg-gray-100 text-gray-400 flex items-center justify-center mx-auto mb-3">
                                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                                <div class="text-sm font-bold text-gray-900">Belum Ada Sesi Presensi</div>
                                <p class="text-xs text-gray-500 mt-1">Klik tombol "Tambah Sesi Baru" di kanan atas untuk membuat jadwal presensi pertama.</p>
                            </td>
                        </tr>
                    @endforelse

                    @if($sesis->isNotEmpty())
                        <tr x-show="filteredSesiIds().length === 0" x-cloak>
                            <td colspan="7" class="py-12 px-6 text-center text-sm text-gray-500">
                                Tidak ada jadwal sesi yang cocok dengan filter pencarian.
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        <!-- Bottom Footer: Showing X to Y + Per Page Selector -->
        <div class="px-4 py-3 border-t border-gray-200 rounded-b-xl bg-white flex flex-wrap items-center justify-between gap-3 text-xs sm:text-sm">
            <div class="font-medium text-gray-700" x-text="sesiPaginationLabel()">
                Menampilkan {{ $sesis->count() }} jadwal sesi
            </div>

            <div class="inline-flex items-center rounded-lg border border-gray-200 bg-white overflow-hidden shadow-2xs">
                <span class="px-3 py-1.5 text-xs font-medium text-gray-500 border-r border-gray-200 bg-gray-50/60">Per halaman</span>
                <select x-model.number="sesiPerPage"
                        @change="sesiPage = 1"
                        class="px-2.5 py-1.5 text-xs font-semibold text-gray-900 bg-white outline-none cursor-pointer">
                    <option :value="10">10</option>
                    <option :value="25">25</option>
                    <option :value="50">50</option>
                </select>
            </div>

            <div class="inline-flex items-center gap-1.5" x-show="sesiTotalPages() > 1" x-cloak>
                <button type="button"
                        @click="if (sesiPage > 1) sesiPage--"
                        :disabled="sesiPage <= 1"
                        class="px-2.5 py-1.5 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 disabled:opacity-40 text-xs font-semibold text-gray-700 transition">
                    Sebelumnya
                </button>
                <span class="px-2 text-xs font-semibold text-gray-600" x-text="sesiPage + ' / ' + sesiTotalPages()"></span>
                <button type="button"
                        @click="if (sesiPage < sesiTotalPages()) sesiPage++"
                        :disabled="sesiPage >= sesiTotalPages()"
                        class="px-2.5 py-1.5 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 disabled:opacity-40 text-xs font-semibold text-gray-700 transition">
                    Berikutnya
                </button>
            </div>
        </div>
    </section>

    <!-- ======================================================= -->
    <!-- VIEW 2: KARTU TABEL PERANGKAT ESP32 (DESKTOP)           -->
    <!-- ======================================================= -->
    <section x-show="activeTab === 'devices'"
             x-cloak
             class="ps-desktop-only bg-white border border-gray-200 rounded-xl shadow-[0_1px_3px_rgba(0,0,0,0.03)] overflow-hidden">

        <!-- Card Top Toolbar -->
        <div class="px-4 py-3.5 border-b border-gray-200 rounded-t-xl flex flex-wrap items-center justify-between gap-3 bg-white">
            <div class="flex items-center gap-2"></div>

            <!-- Right: Search Input + Funnel Filter Button -->
            <div class="flex items-center gap-2 ml-auto w-full sm:w-auto">
                <div class="relative flex-1 sm:w-64 sm:flex-none">
                    <svg class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <input type="text"
                           x-model="deviceSearchQuery"
                           placeholder="Cari serial ESP32 atau lokasi..."
                           class="w-full pl-9 pr-8 py-1.5 rounded-lg bg-white border border-gray-200 focus:border-[#0052FF] focus:ring-2 focus:ring-[#0052FF]/15 text-sm text-gray-900 placeholder-gray-400 outline-none transition">
                    <button type="button"
                            x-show="deviceSearchQuery.length > 0"
                            @click="deviceSearchQuery = ''"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-700">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Funnel Filter Button with Active Count Badge -->
                <div class="relative shrink-0" @click.outside="showDeviceFilterPopover = false">
                    <button type="button"
                            @click="draftDeviceStatus = deviceStatusFilter; draftDeviceArea = deviceAreaFilter; showDeviceFilterPopover = !showDeviceFilterPopover"
                            :class="(showDeviceFilterPopover || activeDeviceFilterCount() > 0) ? 'border-[#0052FF] bg-[#EFF4FF]/60 text-[#0052FF]' : 'border-gray-200 bg-white hover:bg-gray-50 text-gray-500 hover:text-gray-800'"
                            class="relative w-9 h-9 rounded-lg border flex items-center justify-center transition"
                            title="Filter Perangkat">
                        <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M2.628 1.601C5.028 1.206 7.49 1 10 1s4.973.206 7.372.601a.75.75 0 01.628.74v2.288a2.25 2.25 0 01-.659 1.59l-4.682 4.683a2.25 2.25 0 00-.659 1.59v3.037c0 .684-.31 1.33-.844 1.757l-1.937 1.55A.75.75 0 018 18.25v-5.757a2.25 2.25 0 00-.659-1.591L2.659 6.22A2.25 2.25 0 012 4.629V2.34a.75.75 0 01.628-.74z" clip-rule="evenodd" />
                        </svg>
                        <span class="absolute -top-1.5 -right-1.5 min-w-[18px] h-[18px] px-1 rounded-md text-[10px] font-bold flex items-center justify-center border"
                              :class="activeDeviceFilterCount() > 0 ? 'bg-[#0052FF] text-white border-[#0052FF]' : 'bg-[#EFF4FF] text-[#0052FF] border-[#0052FF]/20'"
                              x-text="activeDeviceFilterCount()">0</span>
                    </button>

                    <!-- Popover Filter -->
                    <div x-show="showDeviceFilterPopover" x-cloak x-transition
                         class="absolute right-0 mt-2 w-72 bg-white border border-gray-200 rounded-xl shadow-xl z-40 overflow-hidden">
                        <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
                            <span class="text-sm font-bold text-gray-900">Filter</span>
                            <button type="button"
                                    @click="resetDeviceFilters()"
                                    class="text-xs font-semibold text-rose-600 hover:underline">Reset</button>
                        </div>
                        <div class="p-4 space-y-3.5">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">Status Perangkat</label>
                                <select x-model="draftDeviceStatus"
                                        class="w-full px-3 py-2 rounded-lg bg-white border border-gray-200 text-sm font-medium text-gray-800 outline-none focus:border-[#0052FF] focus:ring-2 focus:ring-[#0052FF]/15 transition">
                                    <option value="all">Semua Status ({{ $allDevices->count() }})</option>
                                    <option value="aktif">Aktif / Online ({{ $devices->count() }})</option>
                                    <option value="nonaktif">Nonaktif ({{ max(0, $allDevices->count() - $devices->count()) }})</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">Kategori Area</label>
                                <select x-model="draftDeviceArea"
                                        class="w-full px-3 py-2 rounded-lg bg-white border border-gray-200 text-sm font-medium text-gray-800 outline-none focus:border-[#0052FF] focus:ring-2 focus:ring-[#0052FF]/15 transition">
                                    <option value="all">Semua Area</option>
                                    <option value="pondok">Pondok / Asrama</option>
                                    <option value="sekolah">Sekolah Formal</option>
                                </select>
                            </div>
                        </div>
                        <div class="px-4 py-3 border-t border-gray-100 bg-gray-50/50 flex justify-end">
                            <button type="button"
                                    @click="applyDeviceFilters()"
                                    class="px-4 py-2 rounded-lg bg-[#0052FF] hover:bg-[#0043D4] text-white text-xs font-semibold shadow-sm shadow-[#0052FF]/20 transition">
                                Terapkan filter
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabel Perangkat ESP32 -->
        <div class="overflow-x-auto custom-scroll">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#0F2C59] text-[11.5px] font-bold uppercase tracking-wider text-white">
                        <th class="py-3.5 pl-4 pr-2 w-10">
                            <span class="inline-block w-4 h-4 rounded border border-white/50 bg-white/15"></span>
                        </th>
                        <th class="py-3.5 px-4 whitespace-nowrap">Serial Hardware ESP32</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">Nama Lokasi</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">Area</th>
                        <th class="py-3.5 px-4 text-center whitespace-nowrap">Aktif</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">Koneksi &amp; Sesi</th>
                        <th class="py-3.5 pl-4 pr-5 text-right whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm bg-white">
                    @forelse($allDevices as $dev)
                        @php
                            $isNewUnlabeled = str_contains(strtolower((string) $dev->nama_lokasi), 'belum diberi lokasi');
                            $lastSeenFormatted = $dev->last_seen_at
                                ? \Carbon\Carbon::parse($dev->last_seen_at)->diffForHumans()
                                : null;
                        @endphp
                        <tr x-show="matchesDeviceFilter({{ $dev->id }})"
                            class="hover:bg-gray-50/80 transition-colors">

                            <td class="py-3.5 pl-4 pr-2">
                                <span class="inline-block w-4 h-4 rounded border border-gray-300 bg-white"></span>
                            </td>

                            <!-- Serial Hardware -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-[#EFF4FF] text-[#0052FF] font-mono text-xs font-bold border border-[#0052FF]/15">
                                    {{ $dev->device_id }}
                                </span>
                            </td>

                            <!-- Nama Lokasi -->
                            <td class="py-3.5 px-4">
                                <div class="font-semibold {{ $isNewUnlabeled ? 'text-amber-700' : 'text-gray-900' }}">
                                    {{ $dev->nama_lokasi }}
                                </div>
                                @if($isNewUnlabeled)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 mt-1">
                                        Beri Nama Lokasi
                                    </span>
                                @endif
                            </td>

                            <!-- Area Pill -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold bg-gray-100 text-gray-700 ring-1 ring-inset ring-gray-500/20">
                                    {{ strtolower($dev->kategori_area) }}
                                </span>
                            </td>

                            <!-- Status Aktif Icon -->
                            <td class="py-3.5 px-4 text-center">
                                @if($dev->status_aktif)
                                    <svg class="w-5 h-5 text-emerald-600 mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                @else
                                    <svg class="w-5 h-5 text-rose-500 mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                @endif
                            </td>

                            <!-- Koneksi & Sesi -->
                            <td class="py-3.5 px-4 whitespace-nowrap text-xs">
                                <div class="font-medium text-gray-800">
                                    @if(!empty($dev->ip_address))
                                        <span class="font-mono">IP: {{ $dev->ip_address }}</span>
                                        <span class="text-gray-300 mx-1">•</span>
                                    @endif
                                    <span class="font-semibold text-[#0052FF]">{{ $dev->total_sesi }} sesi</span>
                                </div>
                                <div class="text-gray-500 mt-0.5">
                                    @if($lastSeenFormatted)
                                        Terhubung {{ $lastSeenFormatted }}
                                    @else
                                        Belum pernah mengirim sinyal
                                    @endif
                                </div>
                            </td>

                            <!-- Inline Actions -->
                            <td class="py-3.5 pl-4 pr-5 whitespace-nowrap text-right">
                                <div class="inline-flex items-center justify-end gap-3.5">
                                    <!-- Edit Lokasi (Electric Blue) -->
                                    <button type="button"
                                            @click="openEditDeviceModal({{ $dev->id }}, @js($dev->device_id), @js($dev->nama_lokasi), @js($dev->kategori_area))"
                                            class="inline-flex items-center gap-1 text-xs font-semibold text-[#0052FF] hover:text-[#0043D4] transition">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                        <span>Edit Lokasi</span>
                                    </button>

                                    <!-- Toggle Aktif / Nonaktif -->
                                    <form action="{{ route('pengaturan.sesi.device.toggle', $dev->id) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="inline-flex items-center gap-1 text-xs font-semibold text-gray-600 hover:text-gray-900 transition">
                                            <span>{{ $dev->status_aktif ? 'Matikan' : 'Aktifkan' }}</span>
                                        </button>
                                    </form>

                                    <!-- Delete Perangkat -->
                                    <form action="{{ route('pengaturan.sesi.device.destroy', $dev->id) }}" method="POST" class="inline"
                                          onsubmit="return confirm('Hapus perangkat {{ $dev->device_id }}? Sesi yang terhubung ke alat ini akan otomatis dikembalikan ke Semua Perangkat (Global).');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="inline-flex items-center gap-1 text-xs font-semibold text-rose-600 hover:text-rose-700 transition">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                            <span>Delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-14 px-6 text-center">
                                <div class="w-12 h-12 rounded-xl bg-[#EFF4FF] border border-[#0052FF]/15 text-[#0052FF] flex items-center justify-center mx-auto mb-3">
                                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                                    </svg>
                                </div>
                                <div class="text-sm font-bold text-gray-900">Belum Ada Perangkat Fisik ESP32 Terdaftar</div>
                                <p class="text-xs text-gray-500 mt-1 max-w-lg mx-auto leading-relaxed">
                                    Begitu mesin ESP32 dinyalakan atau digunakan men-tap kartu NFC, <strong class="text-gray-800">Serial Unik Hardware ESP32</strong> akan otomatis terdeteksi di sini dan Anda tinggal menamai lokasinya.
                                </p>
                                <button type="button"
                                        @click="openCreateDeviceModal()"
                                        class="mt-4 inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#0052FF] hover:bg-[#0043D4] text-white text-xs font-semibold shadow-sm transition">
                                    <span>Pindai / Daftarkan Serial ESP32 Sekarang</span>
                                </button>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-4 py-3 border-t border-gray-200 bg-white flex items-center justify-between text-xs sm:text-sm">
            <div class="font-medium text-gray-700" x-text="'Menampilkan ' + filteredDevicesCount() + ' dari {{ $allDevices->count() }} perangkat ESP32'"></div>
            <div class="text-xs text-gray-400">Auto-discovery MQTT aktif</div>
        </div>
    </section>

    <!-- ======================================================= -->
    <!-- TAMPILAN MOBILE FLUTTER (<= 768px) — PENGATURAN SESI    -->
    <!-- ======================================================= -->
    <div class="ps-mobile-only" id="pengaturanSesiMobileFlutterView">
        <!-- Mobile Header + Live WIB Clock Pill -->
        <div class="flex items-start justify-between gap-2.5">
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                    Pengaturan NFC &bull; <span class="text-[#0052FF]" x-text="activeTab === 'devices' ? 'Perangkat ESP32' : 'Jadwal Sesi'">Jadwal Sesi</span>
                </div>
                <h2 class="text-[19px] font-extrabold tracking-tight text-slate-900 leading-tight mt-0.5"
                    x-text="activeTab === 'devices' ? 'Perangkat Mesin ESP32' : 'Pengaturan Sesi'">
                    Pengaturan Sesi
                </h2>
            </div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-full bg-white border border-slate-200 shadow-2xs shrink-0 mt-0.5">
                <span class="w-2 h-2 rounded-full bg-[#0052FF] animate-pulse"></span>
                <span class="font-mono text-[11.5px] font-bold text-slate-800" x-text="clock">00:00:00</span>
                <span class="text-[10px] font-extrabold text-[#0052FF]">WIB</span>
            </div>
        </div>

        <!-- Flutter Hero Summary Banner: Sesi Aktif Jam Ini -->
        <div class="ps-fl-hero" :class="activeSessionsNow().length > 0 ? 'is-live' : ''">
            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-1.5 text-[11.5px] font-bold text-white/90">
                    <span class="w-2 h-2 rounded-full bg-white animate-ping"></span>
                    <span>Sesi Aktif Jam Ini</span>
                </div>
                <div class="text-[18px] font-extrabold leading-snug truncate mt-1"
                     x-text="activeSessionsNow().length > 0 ? activeSessionsNow()[0].nama_sesi : 'Standby / Di Luar Jam'"></div>
                <div class="text-[11.5px] font-medium text-white/85 mt-0.5"
                     x-text="activeSessionsNow().length > 0 ? (activeSessionsNow().length + ' sesi sedang berjalan aktif') : 'Menunggu jadwal presensi berikutnya'"></div>
            </div>
            <div class="ps-fl-hero-icon">
                <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                </svg>
            </div>
        </div>

        <!-- Compact 3-Column Metric Tiles -->
        <div class="ps-fl-stat-grid">
            <button type="button"
                    @click="switchTab('sesi')"
                    class="ps-fl-stat-tile"
                    :class="activeTab === 'sesi' ? 'is-active' : ''">
                <div class="font-mono text-[20px] font-extrabold text-slate-900 leading-tight">{{ $sesis->count() }}</div>
                <div class="text-[11px] font-bold text-slate-500 mt-0.5">Total Sesi</div>
            </button>
            <button type="button"
                    @click="switchTab('devices')"
                    class="ps-fl-stat-tile"
                    :class="activeTab === 'devices' ? 'is-active' : ''">
                <div class="font-mono text-[20px] font-extrabold text-[#0052FF] leading-tight">
                    {{ $devices->count() }}<span class="text-[12px] font-semibold text-slate-400">/{{ $allDevices->count() }}</span>
                </div>
                <div class="text-[11px] font-bold text-slate-500 mt-0.5">ESP32 Aktif</div>
            </button>
            <div class="ps-fl-stat-tile">
                <div class="font-mono text-[20px] font-extrabold text-emerald-700 leading-tight">{{ $kamars->count() }}</div>
                <div class="text-[11px] font-bold text-slate-500 mt-0.5">Kamar Data</div>
            </div>
        </div>

        <!-- Flutter Material 3 Segmented Tab Switcher -->
        <div class="ps-fl-tabs" role="tablist" aria-label="Tab Pengaturan Sesi">
            <button type="button"
                    role="tab"
                    @click="switchTab('sesi')"
                    class="ps-fl-tab-btn"
                    :class="activeTab === 'sesi' ? 'is-active' : ''">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1">
                    <circle cx="12" cy="12" r="9"></circle>
                    <polyline points="12 7 12 12 15 14"></polyline>
                </svg>
                <span class="truncate">Jadwal Sesi</span>
                <span class="ps-fl-tab-badge">{{ $sesis->count() }}</span>
            </button>
            <button type="button"
                    role="tab"
                    @click="switchTab('devices')"
                    class="ps-fl-tab-btn"
                    :class="activeTab === 'devices' ? 'is-active' : ''">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1">
                    <rect x="4" y="4" width="16" height="16" rx="2"></rect>
                    <rect x="9" y="9" width="6" height="6"></rect>
                </svg>
                <span class="truncate">Perangkat</span>
                <span class="ps-fl-tab-badge">{{ $allDevices->count() }}</span>
            </button>
        </div>

        <!-- =================================================== -->
        <!-- MOBILE TAB 1: DAFTAR KARTU JADWAL SESI              -->
        <!-- =================================================== -->
        <div x-show="activeTab === 'sesi'" class="flex flex-col gap-3">
            <!-- Search Pill + Filter Button -->
            <div class="ps-fl-search-row">
                <div class="ps-fl-search-box">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3.5 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input type="search"
                           x-model="searchQuery"
                           @input="sesiPage = 1"
                           placeholder="Cari sesi, kode, atau ESP32..."
                           class="ps-fl-search-input">
                    <button type="button"
                            x-show="searchQuery.length > 0"
                            x-cloak
                            @click="searchQuery = ''; sesiPage = 1"
                            class="absolute right-3 text-slate-400 hover:text-slate-700">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <button type="button"
                        @click="draftKategori = filterKategori; draftTarget = filterTarget; showMobileSesiFilter = true"
                        class="ps-fl-filter-btn"
                        :class="activeFilterCount() > 0 ? 'has-filter' : ''">
                    <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M2.628 1.601C5.028 1.206 7.49 1 10 1s4.973.206 7.372.601a.75.75 0 01.628.74v2.288a2.25 2.25 0 01-.659 1.59l-4.682 4.683a2.25 2.25 0 00-.659 1.59v3.037c0 .684-.31 1.33-.844 1.757l-1.937 1.55A.75.75 0 018 18.25v-5.757a2.25 2.25 0 00-.659-1.591L2.659 6.22A2.25 2.25 0 012 4.629V2.34a.75.75 0 01.628-.74z" clip-rule="evenodd" />
                    </svg>
                    <span>Filter</span>
                    <span x-show="activeFilterCount() > 0"
                          x-cloak
                          x-text="activeFilterCount()"
                          class="inline-flex items-center justify-center min-w-[18px] h-[18px] px-1 rounded-full bg-[#0052FF] text-white text-[10.5px] font-extrabold"></span>
                </button>
            </div>

            <!-- Swipeable Quick Category ChoiceChips -->
            <div class="ps-fl-chip-strip">
                <template x-for="kf in kategoriFilters" :key="kf.value">
                    <button type="button"
                            @click="filterKategori = kf.value; sesiPage = 1"
                            class="ps-fl-choice-chip"
                            :class="filterKategori === kf.value ? 'is-selected' : ''"
                            x-text="kf.label"></button>
                </template>
            </div>

            <!-- Meta Strip + Select Page Toggle -->
            <div class="flex items-center justify-between gap-2 px-0.5">
                <span class="text-[12px] font-bold text-slate-500" x-text="sesiPaginationLabel()"></span>
                <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button"
                            x-show="searchQuery.length > 0 || activeFilterCount() > 0"
                            x-cloak
                            @click="searchQuery = ''; resetSesiFilters()"
                            class="px-2.5 py-1 rounded-full bg-rose-50 border border-rose-200 text-rose-600 text-[11px] font-bold">
                        Reset &times;
                    </button>
                    @if($sesis->isNotEmpty())
                    <button type="button"
                            @click="toggleSelectPageSesi(!isAllPageSesiSelected())"
                            :class="isAllPageSesiSelected() ? 'bg-[#EFF4FF] border-[#0052FF] text-[#0052FF]' : 'bg-white border-slate-200 text-slate-600'"
                            class="px-2.5 py-1 rounded-full border text-[11px] font-bold">
                        <span x-text="isAllPageSesiSelected() ? 'Batal Pilih' : 'Pilih Semua'"></span>
                    </button>
                    @endif
                </div>
            </div>

            <!-- Petunjuk Ringkas -->
            <div class="ps-m-tap-hint">
                <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="#2563eb" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="16" x2="12" y2="12"></line>
                    <line x1="12" y1="8" x2="12.01" y2="8"></line>
                </svg>
                <span>Ketuk baris sesi untuk melihat detail perangkat, target &amp; aksi</span>
            </div>

            <!-- Tabel Ringkas Mobile Jadwal Sesi (Pas Layar, Tanpa Geser) -->
            @if($sesis->isNotEmpty())
            <div class="ps-m-table-card" x-show="filteredSesiIds().length > 0">
                <table class="ps-m-table no-flutter-mobile" data-no-flutter-mobile="true">
                    <thead>
                        <tr>
                            <th class="col-chk">
                                <input type="checkbox"
                                       :checked="isAllPageSesiSelected()"
                                       @change="toggleSelectPageSesi($event.target.checked)"
                                       class="w-3.5 h-3.5 rounded border-white/50 accent-[#2563EB] cursor-pointer"
                                       aria-label="Pilih semua sesi">
                            </th>
                            <th>Sesi</th>
                            <th class="col-waktu">Waktu</th>
                            <th class="col-status">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sesis as $s)
                            @php
                                $jamMulaiShort = substr((string) $s->jam_mulai, 0, 5);
                                $jamSelesaiShort = substr((string) $s->jam_selesai, 0, 5);
                                $kat = strtolower((string) ($s->kategori ?? 'sholat'));
                            @endphp
                            <tr x-show="isSesiRowVisible({{ $s->id }})"
                                :class="isSesiSelected({{ $s->id }}) ? 'is-selected' : ''"
                                @click="openMobileSesiDetail({{ $s->id }})"
                                class="ps-m-row">
                                <td class="col-chk" @click.stop>
                                    <input type="checkbox"
                                           :checked="isSesiSelected({{ $s->id }})"
                                           @change="toggleSesiSelect({{ $s->id }}, $event.target.checked)"
                                           class="w-4 h-4 rounded border-slate-300 text-[#0052FF] accent-[#0052FF] cursor-pointer"
                                           aria-label="Pilih {{ $s->nama_sesi }}">
                                </td>
                                <td>
                                    <div class="ps-m-title">{{ $s->nama_sesi }}</div>
                                    <div class="ps-m-sub">
                                        <span class="capitalize font-semibold">{{ $kat }}</span>
                                        <span>&bull;</span>
                                        <span class="font-mono">{{ $s->kode_sesi }}</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="ps-m-time-main">{{ $jamMulaiShort }}–{{ $jamSelesaiShort }}</div>
                                    <div class="ps-m-time-sub">
                                        @if(($s->toleransi_menit ?? 0) > 0)
                                            Tol. {{ $s->toleransi_menit }} mnt
                                        @else
                                            Tanpa batas
                                        @endif
                                    </div>
                                </td>
                                <td class="col-status">
                                    <span class="ps-m-status-wrap">
                                        <template x-if="isTimeActive('{{ $jamMulaiShort }}', '{{ $jamSelesaiShort }}')">
                                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-extrabold">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                Aktif
                                            </span>
                                        </template>
                                        <template x-if="!isTimeActive('{{ $jamMulaiShort }}', '{{ $jamSelesaiShort }}')">
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-slate-500 text-[10px] font-bold">
                                                Standby
                                            </span>
                                        </template>
                                        <svg class="ps-m-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="9 18 15 12 9 6"></polyline>
                                        </svg>
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
                <div class="bg-white border border-dashed border-slate-300 rounded-2xl p-8 text-center">
                    <div class="text-sm font-bold text-slate-800">Belum Ada Sesi Presensi</div>
                    <p class="text-xs text-slate-500 mt-1">Ketuk tombol <strong>Tambah Sesi Baru</strong> di bagian bawah layar.</p>
                </div>
            @endif

            @if($sesis->isNotEmpty())
                <div x-show="filteredSesiIds().length === 0" x-cloak
                     class="bg-white border border-dashed border-slate-300 rounded-2xl p-7 text-center">
                    <div class="text-sm font-bold text-slate-800">Tidak ada jadwal yang cocok</div>
                    <p class="text-xs text-slate-500 mt-1">Coba ubah kata kunci atau reset filter kategori.</p>
                </div>
            @endif

            <!-- Mobile Pagination Sesi -->
            <div x-show="sesiTotalPages() > 1" x-cloak
                 class="flex items-center justify-between gap-2 bg-white border border-slate-200 rounded-2xl px-3 py-2.5 shadow-2xs">
                <button type="button"
                        @click="if (sesiPage > 1) sesiPage--"
                        :disabled="sesiPage <= 1"
                        class="px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 disabled:opacity-40 text-xs font-bold text-slate-700">
                    &larr; Sebelumnya
                </button>
                <span class="text-xs font-extrabold text-slate-700" x-text="'Hal ' + sesiPage + ' / ' + sesiTotalPages()"></span>
                <button type="button"
                        @click="if (sesiPage < sesiTotalPages()) sesiPage++"
                        :disabled="sesiPage >= sesiTotalPages()"
                        class="px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 disabled:opacity-40 text-xs font-bold text-slate-700">
                    Berikutnya &rarr;
                </button>
            </div>
        </div>

        <!-- =================================================== -->
        <!-- MOBILE TAB 2: DAFTAR KARTU PERANGKAT ESP32          -->
        <!-- =================================================== -->
        <div x-show="activeTab === 'devices'" x-cloak class="flex flex-col gap-3">
            <!-- Search Pill + Filter Button -->
            <div class="ps-fl-search-row">
                <div class="ps-fl-search-box">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3.5 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input type="search"
                           x-model="deviceSearchQuery"
                           placeholder="Cari serial ESP32 atau lokasi..."
                           class="ps-fl-search-input">
                    <button type="button"
                            x-show="deviceSearchQuery.length > 0"
                            x-cloak
                            @click="deviceSearchQuery = ''"
                            class="absolute right-3 text-slate-400 hover:text-slate-700">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <button type="button"
                        @click="draftDeviceStatus = deviceStatusFilter; draftDeviceArea = deviceAreaFilter; showMobileDeviceFilter = true"
                        class="ps-fl-filter-btn"
                        :class="activeDeviceFilterCount() > 0 ? 'has-filter' : ''">
                    <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M2.628 1.601C5.028 1.206 7.49 1 10 1s4.973.206 7.372.601a.75.75 0 01.628.74v2.288a2.25 2.25 0 01-.659 1.59l-4.682 4.683a2.25 2.25 0 00-.659 1.59v3.037c0 .684-.31 1.33-.844 1.757l-1.937 1.55A.75.75 0 018 18.25v-5.757a2.25 2.25 0 00-.659-1.591L2.659 6.22A2.25 2.25 0 012 4.629V2.34a.75.75 0 01.628-.74z" clip-rule="evenodd" />
                    </svg>
                    <span>Filter</span>
                    <span x-show="activeDeviceFilterCount() > 0"
                          x-cloak
                          x-text="activeDeviceFilterCount()"
                          class="inline-flex items-center justify-center min-w-[18px] h-[18px] px-1 rounded-full bg-[#0052FF] text-white text-[10.5px] font-extrabold"></span>
                </button>
            </div>

            <!-- Quick Status Chips -->
            <div class="ps-fl-chip-strip">
                <button type="button"
                        @click="deviceStatusFilter = 'all'"
                        class="ps-fl-choice-chip"
                        :class="deviceStatusFilter === 'all' ? 'is-selected' : ''">
                    Semua ({{ $allDevices->count() }})
                </button>
                <button type="button"
                        @click="deviceStatusFilter = 'aktif'"
                        class="ps-fl-choice-chip"
                        :class="deviceStatusFilter === 'aktif' ? 'is-selected' : ''">
                    Aktif ({{ $devices->count() }})
                </button>
                <button type="button"
                        @click="deviceStatusFilter = 'nonaktif'"
                        class="ps-fl-choice-chip"
                        :class="deviceStatusFilter === 'nonaktif' ? 'is-selected' : ''">
                    Nonaktif ({{ max(0, $allDevices->count() - $devices->count()) }})
                </button>
            </div>

            <div class="flex items-center justify-between gap-2 px-0.5">
                <span class="text-[12px] font-bold text-slate-500"
                      x-text="filteredDevicesCount() + ' dari {{ $allDevices->count() }} perangkat ESP32'"></span>
                <span class="text-[11px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full">
                    MQTT Auto-Discovery
                </span>
            </div>

            <!-- Petunjuk Ringkas Perangkat -->
            <div class="ps-m-tap-hint">
                <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="#2563eb" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="16" x2="12" y2="12"></line>
                    <line x1="12" y1="8" x2="12.01" y2="8"></line>
                </svg>
                <span>Ketuk baris perangkat untuk melihat IP, koneksi &amp; aksi</span>
            </div>

            <!-- Tabel Ringkas Mobile Perangkat ESP32 (Pas Layar, Tanpa Geser) -->
            @if($allDevices->isNotEmpty())
            <div class="ps-m-table-card" x-show="filteredDevicesCount() > 0">
                <table class="ps-m-table no-flutter-mobile" data-no-flutter-mobile="true">
                    <thead>
                        <tr>
                            <th>Perangkat / Lokasi</th>
                            <th class="col-area">Area</th>
                            <th class="col-status">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($allDevices as $dev)
                            @php
                                $isNewUnlabeled = str_contains(strtolower((string) $dev->nama_lokasi), 'belum diberi lokasi');
                            @endphp
                            <tr x-show="matchesDeviceFilter({{ $dev->id }})"
                                @click="openMobileDeviceDetail({{ $dev->id }})"
                                class="ps-m-row">
                                <td>
                                    <div class="ps-m-title {{ $isNewUnlabeled ? '!text-amber-700' : '' }}">{{ $dev->nama_lokasi }}</div>
                                    <div class="ps-m-sub font-mono">{{ $dev->device_id }}</div>
                                </td>
                                <td style="text-align:center;">
                                    <div class="text-[11.5px] font-bold capitalize text-slate-700">{{ strtolower($dev->kategori_area) }}</div>
                                    <div class="ps-m-time-sub">{{ $dev->total_sesi }} sesi</div>
                                </td>
                                <td class="col-status">
                                    <span class="ps-m-status-wrap">
                                        @if($dev->status_aktif)
                                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-extrabold">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                Aktif
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded-full bg-rose-50 border border-rose-200 text-rose-600 text-[10px] font-bold">
                                                Off
                                            </span>
                                        @endif
                                        <svg class="ps-m-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="9 18 15 12 9 6"></polyline>
                                        </svg>
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div x-show="filteredDevicesCount() === 0" x-cloak
                 class="bg-white border border-dashed border-slate-300 rounded-2xl p-7 text-center">
                <div class="text-sm font-bold text-slate-800">Tidak ada perangkat yang cocok</div>
                <p class="text-xs text-slate-500 mt-1">Coba ubah kata kunci pencarian atau reset filter.</p>
            </div>
            @else
                <div class="bg-white border border-dashed border-slate-300 rounded-2xl p-8 text-center">
                    <div class="text-sm font-bold text-slate-900">Belum Ada Perangkat ESP32</div>
                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                        Nyalakan ESP32 atau tap 1 kartu NFC agar serial hardware otomatis terdeteksi.
                    </p>
                </div>
            @endif
        </div>
    </div>

    <!-- ======================================================= -->
    <!-- STICKY MOBILE BOTTOM ACTION BAR (FLUTTER FAB / BULK)    -->
    <!-- ======================================================= -->
    <div class="ps-mobile-bottom-bar" id="pengaturanSesiMobileBottomBar">
        <template x-if="activeTab === 'sesi' && selectedSesiIds.length > 0">
            <div class="flex items-center gap-2 w-full">
                <button type="button"
                        @click="selectedSesiIds = []"
                        class="ps-fl-fab-secondary shrink-0">
                    <span>Batal (<span x-text="selectedSesiIds.length"></span>)</span>
                </button>
                <button type="button"
                        @click="showBulkDeleteModal = true"
                        class="ps-fl-fab-danger">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                    <span>Hapus Terpilih</span>
                </button>
            </div>
        </template>

        <template x-if="activeTab === 'sesi' && selectedSesiIds.length === 0">
            <a href="{{ route('pengaturan.sesi.create') }}" class="ps-fl-fab-primary">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Sesi Baru</span>
            </a>
        </template>

        <template x-if="activeTab === 'devices'">
            <button type="button" @click="openCreateDeviceModal()" class="ps-fl-fab-primary">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.141 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0" />
                </svg>
                <span>Deteksi / Daftarkan ESP32</span>
            </button>
        </template>
    </div>

    <!-- ======================================================= -->
    <!-- FLUTTER BOTTOM SHEET: FILTER JADWAL SESI (MOBILE)       -->
    <!-- ======================================================= -->
    <div x-show="showMobileSesiFilter" x-cloak class="ps-mobile-sheet-backdrop" @click="showMobileSesiFilter = false"></div>
    <div x-show="showMobileSesiFilter" x-cloak class="ps-mobile-sheet" id="mobileSesiFilterSheet">
        <div class="ps-fl-handle"></div>
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-extrabold text-slate-900">Filter Jadwal Sesi</h3>
            <button type="button" @click="showMobileSesiFilter = false" class="text-2xl leading-none text-slate-400 px-1">&times;</button>
        </div>

        <div class="space-y-4">
            <div>
                <div class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Kategori Sesi</div>
                <div class="grid grid-cols-2 gap-2">
                    <template x-for="kf in kategoriFilters" :key="'mob-kat-' + kf.value">
                        <button type="button"
                                @click="draftKategori = kf.value"
                                class="ps-fl-opt-tile"
                                :class="draftKategori === kf.value ? 'is-selected' : ''">
                            <span x-text="kf.label"></span>
                            <svg x-show="draftKategori === kf.value" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </button>
                    </template>
                </div>
            </div>

            <div>
                <div class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Target Peserta</div>
                <div class="flex flex-col gap-2">
                    @foreach([
                        ['value' => 'all', 'label' => 'Semua Target'],
                        ['value' => 'semua_santri', 'label' => 'Semua Santri'],
                        ['value' => 'kamar_khusus', 'label' => 'Kamar Khusus'],
                        ['value' => 'sekolah', 'label' => 'Siswa Sekolah'],
                        ['value' => 'pegawai', 'label' => 'Guru & Pegawai'],
                    ] as $tOpt)
                    <button type="button"
                            @click="draftTarget = '{{ $tOpt['value'] }}'"
                            class="ps-fl-opt-tile"
                            :class="draftTarget === '{{ $tOpt['value'] }}' ? 'is-selected' : ''">
                        <span>{{ $tOpt['label'] }}</span>
                        <svg x-show="draftTarget === '{{ $tOpt['value'] }}'" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    </button>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2.5 pt-2">
                <button type="button" @click="resetSesiFilters()" class="ps-fl-fab-secondary w-full">Reset</button>
                <button type="button" @click="applySesiFilters()" class="ps-fl-fab-primary w-full">Terapkan Filter</button>
            </div>
        </div>
    </div>

    <!-- ======================================================= -->
    <!-- FLUTTER BOTTOM SHEET: FILTER PERANGKAT ESP32 (MOBILE)   -->
    <!-- ======================================================= -->
    <div x-show="showMobileDeviceFilter" x-cloak class="ps-mobile-sheet-backdrop" @click="showMobileDeviceFilter = false"></div>
    <div x-show="showMobileDeviceFilter" x-cloak class="ps-mobile-sheet" id="mobileDeviceFilterSheet">
        <div class="ps-fl-handle"></div>
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-extrabold text-slate-900">Filter Perangkat ESP32</h3>
            <button type="button" @click="showMobileDeviceFilter = false" class="text-2xl leading-none text-slate-400 px-1">&times;</button>
        </div>

        <div class="space-y-4">
            <div>
                <div class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Status Perangkat</div>
                <div class="flex flex-col gap-2">
                    @foreach([
                        ['value' => 'all', 'label' => 'Semua Status (' . $allDevices->count() . ')'],
                        ['value' => 'aktif', 'label' => 'Aktif / Online (' . $devices->count() . ')'],
                        ['value' => 'nonaktif', 'label' => 'Nonaktif (' . max(0, $allDevices->count() - $devices->count()) . ')'],
                    ] as $stOpt)
                    <button type="button"
                            @click="draftDeviceStatus = '{{ $stOpt['value'] }}'"
                            class="ps-fl-opt-tile"
                            :class="draftDeviceStatus === '{{ $stOpt['value'] }}' ? 'is-selected' : ''">
                        <span>{{ $stOpt['label'] }}</span>
                        <svg x-show="draftDeviceStatus === '{{ $stOpt['value'] }}'" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    </button>
                    @endforeach
                </div>
            </div>

            <div>
                <div class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Kategori Area</div>
                <div class="flex flex-col gap-2">
                    @foreach([
                        ['value' => 'all', 'label' => 'Semua Area'],
                        ['value' => 'pondok', 'label' => 'Pondok / Asrama'],
                        ['value' => 'sekolah', 'label' => 'Sekolah Formal'],
                    ] as $arOpt)
                    <button type="button"
                            @click="draftDeviceArea = '{{ $arOpt['value'] }}'"
                            class="ps-fl-opt-tile"
                            :class="draftDeviceArea === '{{ $arOpt['value'] }}' ? 'is-selected' : ''">
                        <span>{{ $arOpt['label'] }}</span>
                        <svg x-show="draftDeviceArea === '{{ $arOpt['value'] }}'" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    </button>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2.5 pt-2">
                <button type="button" @click="resetDeviceFilters()" class="ps-fl-fab-secondary w-full">Reset</button>
                <button type="button" @click="applyDeviceFilters()" class="ps-fl-fab-primary w-full">Terapkan Filter</button>
            </div>
        </div>
    </div>

    <!-- ======================================================= -->
    <!-- BOTTOM SHEET DETAIL & AKSI: JADWAL SESI (MOBILE)        -->
    <!-- ======================================================= -->
    <div x-show="detailSesi !== null" x-cloak class="ps-mobile-sheet-backdrop" @click="closeMobileSesiDetail()"></div>
    <div x-show="detailSesi !== null" x-cloak class="ps-mobile-sheet" id="mobileSesiDetailSheet" @keydown.escape.window="closeMobileSesiDetail()">
        <div class="ps-fl-handle"></div>
        <template x-if="detailSesi">
            <div class="space-y-3.5">
                <!-- Header Sheet -->
                <div class="flex items-start justify-between gap-2.5">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-mono text-[11px] font-bold" x-text="detailSesi.kode_sesi"></span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-[#EFF4FF] text-[#1D4ED8] text-[11px] font-bold capitalize" x-text="detailSesi.kategori"></span>
                            <template x-if="isTimeActive(detailSesi.jam_mulai, detailSesi.jam_selesai)">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10.5px] font-extrabold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    Aktif
                                </span>
                            </template>
                            <template x-if="!isTimeActive(detailSesi.jam_mulai, detailSesi.jam_selesai)">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-slate-500 text-[10.5px] font-bold">
                                    Standby
                                </span>
                            </template>
                        </div>
                        <h3 class="text-[17px] font-extrabold text-slate-900 leading-snug mt-1.5 break-words" x-text="detailSesi.nama_sesi"></h3>
                    </div>
                    <button type="button" @click="closeMobileSesiDetail()" class="text-2xl leading-none text-slate-400 px-1 shrink-0" aria-label="Tutup">&times;</button>
                </div>

                <!-- Highlight Jam & Toleransi -->
                <div class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl bg-[#EFF4FF] border border-[#0052FF]/15">
                    <div class="inline-flex items-center gap-1.5 font-mono text-[13px] font-extrabold text-[#1D4ED8]">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <circle cx="12" cy="12" r="9"></circle>
                            <polyline points="12 7 12 12 15 14"></polyline>
                        </svg>
                        <span x-text="detailSesi.jam_mulai + ' – ' + detailSesi.jam_selesai + ' WIB'"></span>
                    </div>
                    <span class="text-[11px] font-bold text-slate-700 bg-white px-2.5 py-0.5 rounded-lg border border-slate-200 shrink-0"
                          x-text="detailSesi.toleransi_menit > 0 ? ('Toleransi ' + detailSesi.toleransi_menit + ' mnt') : 'Tanpa batas'"></span>
                </div>

                <!-- Detail Perangkat ESP32 & Target Peserta -->
                <div class="ps-fl-detail-box">
                    <div>
                        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Perangkat ESP32</div>
                        <template x-if="detailSesi.allocations_list && detailSesi.allocations_list.length > 0">
                            <div class="flex flex-col gap-1.5">
                                <template x-for="(al, aIdx) in detailSesi.allocations_list" :key="'al-' + aIdx">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md font-mono text-[11px] font-bold border bg-white text-slate-800 border-slate-200">
                                            <span class="break-all" x-text="al.device_id"></span>
                                        </span>
                                        <span x-show="al.lokasi" class="text-[12px] text-slate-600 font-medium" x-text="al.lokasi"></span>
                                        <span x-show="al.target_detail" class="text-[11px] text-slate-400" x-text="'• ' + al.target_detail"></span>
                                    </div>
                                </template>
                            </div>
                        </template>
                        <template x-if="(!detailSesi.allocations_list || detailSesi.allocations_list.length === 0) && detailSesi.device_id_target">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-[#EFF4FF] text-[#1D4ED8] border border-[#0052FF]/20 font-mono text-[11px] font-bold" x-text="detailSesi.device_id_target"></span>
                                <span class="text-[12px] font-medium text-slate-600" x-text="detailSesi.nama_lokasi || 'Lokasi belum diatur'"></span>
                            </div>
                        </template>
                        <template x-if="(!detailSesi.allocations_list || detailSesi.allocations_list.length === 0) && !detailSesi.device_id_target">
                            <div class="text-[12.5px] font-bold text-slate-700">Semua Perangkat <span class="font-normal text-slate-400">(Lintas lokasi / Global)</span></div>
                        </template>
                    </div>

                    <div class="pt-2 border-t border-slate-200/70 flex items-start justify-between gap-3">
                        <span class="text-[12px] font-semibold text-slate-500 shrink-0">Target Peserta</span>
                        <span class="text-[12.5px] font-bold text-slate-800 text-right break-words" x-text="detailSesi.target_summary"></span>
                    </div>
                </div>

                <!-- Tombol Aksi -->
                <div class="grid grid-cols-2 gap-2.5 pt-1">
                    <a :href="detailSesi.edit_url"
                       class="ps-fl-action-btn bg-[#1D4ED8] text-white border border-[#1D4ED8]">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        <span>Edit Sesi</span>
                    </a>
                    <button type="button"
                            @click="const s = detailSesi; closeMobileSesiDetail(); confirmDeleteSesi(s.id, s.nama_sesi, s.kode_sesi)"
                            class="ps-fl-action-btn bg-rose-50 border border-rose-200 text-rose-600">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                        <span>Hapus</span>
                    </button>
                </div>
            </div>
        </template>
    </div>

    <!-- ======================================================= -->
    <!-- BOTTOM SHEET DETAIL & AKSI: PERANGKAT ESP32 (MOBILE)    -->
    <!-- ======================================================= -->
    <div x-show="detailDevice !== null" x-cloak class="ps-mobile-sheet-backdrop" @click="closeMobileDeviceDetail()"></div>
    <div x-show="detailDevice !== null" x-cloak class="ps-mobile-sheet" id="mobileDeviceDetailSheet" @keydown.escape.window="closeMobileDeviceDetail()">
        <div class="ps-fl-handle"></div>
        <template x-if="detailDevice">
            <div class="space-y-3.5">
                <div class="flex items-start justify-between gap-2.5">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-[#EFF4FF] text-[#1D4ED8] border border-[#0052FF]/20 font-mono text-[11px] font-bold break-all" x-text="detailDevice.device_id"></span>
                            <span x-show="detailDevice.status_aktif" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10.5px] font-extrabold">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                Aktif
                            </span>
                            <span x-show="!detailDevice.status_aktif" class="inline-flex items-center px-2 py-0.5 rounded-full bg-rose-50 border border-rose-200 text-rose-600 text-[10.5px] font-bold">
                                Nonaktif
                            </span>
                        </div>
                        <h3 class="text-[17px] font-extrabold text-slate-900 leading-snug mt-1.5 break-words" x-text="detailDevice.nama_lokasi"></h3>
                    </div>
                    <button type="button" @click="closeMobileDeviceDetail()" class="text-2xl leading-none text-slate-400 px-1 shrink-0" aria-label="Tutup">&times;</button>
                </div>

                <div class="ps-fl-detail-box">
                    <div class="flex items-center justify-between gap-2 text-[12.5px]">
                        <span class="font-semibold text-slate-500">Area &amp; Sesi</span>
                        <span class="font-bold text-slate-800">
                            <span class="capitalize" x-text="detailDevice.kategori_area"></span>
                            <span class="text-slate-300 mx-1">&bull;</span>
                            <span class="text-[#1D4ED8]" x-text="detailDevice.total_sesi + ' sesi'"></span>
                        </span>
                    </div>
                    <div x-show="detailDevice.ip_address" class="flex items-center justify-between gap-2 text-[12.5px]">
                        <span class="font-semibold text-slate-500">Alamat IP</span>
                        <span class="font-mono font-bold text-slate-800" x-text="detailDevice.ip_address"></span>
                    </div>
                    <div class="flex items-center justify-between gap-2 text-[12.5px]">
                        <span class="font-semibold text-slate-500">Koneksi</span>
                        <span class="font-semibold text-slate-700 text-right" x-text="detailDevice.last_seen_label"></span>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-2 pt-1">
                    <button type="button"
                            @click="const d = detailDevice; closeMobileDeviceDetail(); openEditDeviceModal(d.id, d.device_id, d.nama_lokasi, d.kategori_area)"
                            class="ps-fl-action-btn bg-[#1D4ED8] border border-[#1D4ED8] text-white">
                        <span>Lokasi</span>
                    </button>
                    <form :action="detailDevice.toggle_url" method="POST" class="m-0">
                        @csrf
                        @method('PATCH')
                        <button type="submit"
                                :class="detailDevice.status_aktif ? 'bg-amber-50 border border-amber-200 text-amber-700' : 'bg-emerald-50 border border-emerald-200 text-emerald-700'"
                                class="ps-fl-action-btn">
                            <span x-text="detailDevice.status_aktif ? 'Matikan' : 'Aktifkan'"></span>
                        </button>
                    </form>
                    <form :action="detailDevice.delete_url" method="POST" class="m-0"
                          @submit="if (!confirm('Hapus perangkat ' + detailDevice.device_id + '? Sesi yang terhubung ke alat ini akan otomatis dikembalikan ke Semua Perangkat (Global).')) $event.preventDefault()">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="ps-fl-action-btn bg-rose-50 border border-rose-200 text-rose-600">
                            <span>Hapus</span>
                        </button>
                    </form>
                </div>
            </div>
        </template>
    </div>



    <!-- ======================================================= -->
    <!-- MODAL KONFIRMASI HAPUS SESI TUNGGAL (GAMBAR 5 STYLE)    -->
    <!-- ======================================================= -->
    <div x-show="deleteTarget.show" x-cloak
         class="fixed inset-0 z-[200] flex items-end sm:items-center justify-center p-0 sm:p-4"
         @keydown.escape.window="deleteTarget.show = false">
        <div x-show="deleteTarget.show" x-transition.opacity @click="deleteTarget.show = false" class="fixed inset-0 bg-gray-900/45 backdrop-blur-[2px]"></div>

        <div x-show="deleteTarget.show"
             x-transition
             class="relative w-full sm:max-w-[400px] bg-white border border-gray-200 rounded-t-[24px] sm:rounded-2xl shadow-2xl p-6 pb-8 sm:pb-6 text-center z-10">
            <div class="w-10 h-1 rounded-full bg-slate-300 mx-auto mb-4 sm:hidden"></div>
            <button type="button"
                    @click="deleteTarget.show = false"
                    class="absolute top-4 right-4 w-8 h-8 rounded-lg text-gray-400 hover:text-gray-700 hover:bg-gray-100 flex items-center justify-center transition"
                    aria-label="Tutup">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>

            <div class="w-12 h-12 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center mx-auto mb-3.5">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
            </div>
            <h3 class="text-base font-bold text-gray-950">Hapus jadwal sesi</h3>
            <p class="text-sm text-gray-500 mt-1.5 leading-relaxed">
                Apakah Anda yakin ingin menghapus sesi <strong class="text-gray-900" x-text="deleteTarget.nama"></strong>
                (<span class="font-mono text-rose-600 font-semibold" x-text="deleteTarget.kode"></span>)?
            </p>

            <form :action="'/pengaturan-sesi/' + deleteTarget.id" method="POST" class="mt-6 grid grid-cols-2 gap-3">
                @csrf
                @method('DELETE')
                <button type="button"
                        @click="deleteTarget.show = false"
                        class="w-full py-2.5 px-4 rounded-xl sm:rounded-lg bg-white hover:bg-gray-50 text-gray-800 text-sm font-semibold border border-gray-300 shadow-2xs transition">
                    Batal
                </button>
                <button type="submit"
                        class="w-full py-2.5 px-4 rounded-xl sm:rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold shadow-sm transition">
                    Hapus
                </button>
            </form>
        </div>
    </div>

    <!-- ======================================================= -->
    <!-- MODAL KONFIRMASI HAPUS SESI TERPILIH / BULK (GAMBAR 5)  -->
    <!-- ======================================================= -->
    <div x-show="showBulkDeleteModal" x-cloak
         class="fixed inset-0 z-[200] flex items-end sm:items-center justify-center p-0 sm:p-4"
         @keydown.escape.window="showBulkDeleteModal = false">
        <div x-show="showBulkDeleteModal" x-transition.opacity @click="showBulkDeleteModal = false" class="fixed inset-0 bg-gray-900/45 backdrop-blur-[2px]"></div>

        <div x-show="showBulkDeleteModal"
             x-transition
             class="relative w-full sm:max-w-[400px] bg-white border border-gray-200 rounded-t-[24px] sm:rounded-2xl shadow-2xl p-6 pb-8 sm:pb-6 text-center z-10">
            <div class="w-10 h-1 rounded-full bg-slate-300 mx-auto mb-4 sm:hidden"></div>
            <button type="button"
                    @click="showBulkDeleteModal = false"
                    class="absolute top-4 right-4 w-8 h-8 rounded-lg text-gray-400 hover:text-gray-700 hover:bg-gray-100 flex items-center justify-center transition"
                    aria-label="Tutup">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>

            <div class="w-12 h-12 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center mx-auto mb-3.5">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
            </div>
            <h3 class="text-base font-bold text-gray-950">Hapus jadwal sesi terpilih</h3>
            <p class="text-sm text-gray-500 mt-1.5 leading-relaxed">
                Apakah Anda yakin ingin menghapus <strong class="text-gray-900" x-text="selectedSesiIds.length"></strong> jadwal sesi yang dipilih?
            </p>

            <form action="{{ route('pengaturan.sesi.bulk-destroy') }}" method="POST" class="mt-6 grid grid-cols-2 gap-3">
                @csrf
                <input type="hidden" name="sesi_ids" :value="selectedSesiIds.join(',')">
                <button type="button"
                        @click="showBulkDeleteModal = false"
                        class="w-full py-2.5 px-4 rounded-xl sm:rounded-lg bg-white hover:bg-gray-50 text-gray-800 text-sm font-semibold border border-gray-300 shadow-2xs transition">
                    Batal
                </button>
                <button type="submit"
                        class="w-full py-2.5 px-4 rounded-xl sm:rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold shadow-sm transition">
                    Hapus
                </button>
            </form>
        </div>
    </div>

    <!-- ======================================================= -->
    <!-- MODAL DETEKSI / DAFTARKAN / EDIT LOKASI ESP32           -->
    <!-- ======================================================= -->
    <div x-show="showDeviceModal" x-cloak
         class="fixed inset-0 z-[200] flex items-end sm:items-center justify-center p-0 sm:p-4"
         @keydown.escape.window="closeDeviceModal()">
        <div x-show="showDeviceModal" x-transition.opacity @click="closeDeviceModal()" class="fixed inset-0 bg-gray-900/45 backdrop-blur-[2px]"></div>

        <div x-show="showDeviceModal"
             x-transition
             class="relative w-full sm:max-w-lg max-h-[90vh] overflow-y-auto bg-white border border-gray-200 rounded-t-[24px] sm:rounded-2xl shadow-2xl z-10">
            <div class="w-10 h-1 rounded-full bg-slate-300 mx-auto mt-3 sm:hidden"></div>
            <div class="px-5 sm:px-6 py-4 border-b border-gray-200 flex items-center justify-between bg-white">
                <div>
                    <h3 class="text-base font-extrabold text-gray-950"
                        x-text="deviceModalMode === 'create' ? 'Deteksi / Daftarkan Serial ESP32' : 'Ubah Nama Lokasi Perangkat'"></h3>
                    <p class="text-xs text-gray-500 mt-0.5"
                       x-text="deviceModalMode === 'create' ? 'Nyalakan ESP32 atau tap 1 kartu agar Serial Hardware terbaca otomatis.' : 'Berikan nama lokasi agar mudah dikenali pada pilihan sesi.'"></p>
                </div>
                <button type="button" @click="closeDeviceModal()" class="p-1.5 rounded-lg text-gray-400 hover:text-gray-700 hover:bg-gray-100 transition">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form :action="deviceModalMode === 'create' ? '{{ route('pengaturan.sesi.device.store') }}' : ('/pengaturan-sesi/device/' + deviceForm.id)" method="POST">
                @csrf
                <template x-if="deviceModalMode === 'edit'">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="p-5 sm:p-6 space-y-4 bg-white">
                    <!-- Radar Auto-Detect Serial Live (Electric Blue Theme) -->
                    <div x-show="deviceModalMode === 'create'"
                         class="p-3.5 rounded-xl border transition"
                         :class="detectedDevice.device_id ? 'bg-[#EFF4FF] border-[#0052FF]/30' : 'bg-gray-50 border-gray-200'">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full"
                                      :class="detectedDevice.device_id ? 'bg-[#0052FF] animate-ping' : 'bg-gray-400 animate-pulse'"></span>
                                <span class="text-xs font-bold uppercase tracking-wider"
                                      :class="detectedDevice.device_id ? 'text-[#0052FF]' : 'text-gray-500'"
                                      x-text="detectedDevice.device_id ? 'Serial Alat Terdeteksi!' : 'Memindai Sinyal MQTT ESP32...'"></span>
                            </div>
                            <button type="button"
                                    x-show="detectedDevice.device_id"
                                    @click="deviceForm.device_id = detectedDevice.device_id"
                                    class="px-2.5 py-1 rounded-md bg-[#0052FF] hover:bg-[#0043D4] text-white text-[11px] font-semibold transition">
                                Pakai Serial Ini
                            </button>
                        </div>

                        <template x-if="detectedDevice.device_id">
                            <div class="mt-2 text-xs text-gray-700 font-mono">
                                ID: <strong class="text-gray-950" x-text="detectedDevice.device_id"></strong>
                                <span x-show="detectedDevice.ip" x-text="' • IP: ' + detectedDevice.ip"></span>
                                <span x-show="detectedDevice.timestamp" class="text-gray-500" x-text="' (' + detectedDevice.timestamp + ')'"></span>
                            </div>
                        </template>
                        <template x-if="!detectedDevice.device_id">
                            <p class="mt-1.5 text-[11px] text-gray-500">
                                Colokkan daya ke ESP32 atau tempelkan kartu apa saja pada reader — nomor seri akan muncul otomatis di sini.
                            </p>
                        </template>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                            Serial Hardware ESP32 (Unik) <span class="text-rose-500">*</span>
                        </label>
                        <input type="text"
                               name="device_id"
                               x-model="deviceForm.device_id"
                               :readonly="deviceModalMode === 'edit'"
                               required
                               maxlength="50"
                               placeholder="Contoh: ESP32-A4CF1298B3E0"
                               :class="deviceModalMode === 'edit' ? 'bg-gray-100 text-gray-500 cursor-not-allowed' : 'bg-white text-gray-900'"
                               class="w-full px-3.5 py-2.5 rounded-xl sm:rounded-lg border border-gray-300 focus:border-[#0052FF] focus:ring-2 focus:ring-[#0052FF]/15 text-sm font-mono font-bold placeholder-gray-400 outline-none transition">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                            Nama Lokasi Pemasangan <span class="text-rose-500">*</span>
                        </label>
                        <input type="text"
                               name="nama_lokasi"
                               x-model="deviceForm.nama_lokasi"
                               required
                               maxlength="100"
                               placeholder="Contoh: Pintu Kamar Reguler / Teras Masjid"
                               class="w-full px-3.5 py-2.5 rounded-xl sm:rounded-lg bg-white border border-gray-300 focus:border-[#0052FF] focus:ring-2 focus:ring-[#0052FF]/15 text-sm text-gray-900 placeholder-gray-400 outline-none transition">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1.5">Kategori Area</label>
                        <select name="kategori_area"
                                x-model="deviceForm.kategori_area"
                                class="hidden md:block w-full px-3.5 py-2 rounded-lg bg-white border border-gray-300 focus:border-[#0052FF] focus:ring-2 focus:ring-[#0052FF]/15 text-sm text-gray-900 outline-none transition">
                            <option value="pondok">Pondok / Asrama</option>
                            <option value="sekolah">Sekolah (SMP / SMA)</option>
                            <option value="dapur">Dapur / Ruang Makan</option>
                            <option value="umum">Area Umum / Kantor</option>
                        </select>
                        <div class="grid grid-cols-2 gap-2 md:hidden">
                            @foreach([
                                ['value' => 'pondok', 'label' => 'Pondok / Asrama'],
                                ['value' => 'sekolah', 'label' => 'Sekolah (SMP/SMA)'],
                                ['value' => 'dapur', 'label' => 'Dapur / Makan'],
                                ['value' => 'umum', 'label' => 'Umum / Kantor'],
                            ] as $areaOpt)
                            <button type="button"
                                    @click="deviceForm.kategori_area = '{{ $areaOpt['value'] }}'"
                                    class="ps-fl-opt-tile text-xs"
                                    :class="deviceForm.kategori_area === '{{ $areaOpt['value'] }}' ? 'is-selected' : ''">
                                <span class="truncate">{{ $areaOpt['label'] }}</span>
                                <svg x-show="deviceForm.kategori_area === '{{ $areaOpt['value'] }}'" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.6">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                            </button>
                            @endforeach
                        </div>
                    </div>

                    @if(empty($activeLokasi))
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1.5">Lokasi Asrama Pondok</label>
                        <select name="lokasi_pondok"
                                x-model="deviceForm.lokasi_pondok"
                                class="w-full px-3.5 py-2 rounded-lg bg-white border border-gray-300 focus:border-[#0052FF] focus:ring-2 focus:ring-[#0052FF]/15 text-sm text-gray-900 outline-none transition">
                            <option value="pondok">Pondok (SMP &amp; Reguler)</option>
                            <option value="rusun">Rusun Santri (SMA)</option>
                            <option value="semua">Semua Lokasi (Pondok &amp; Rusun)</option>
                        </select>
                    </div>
                    @endif
                </div>

                <div class="px-5 sm:px-6 py-4 pb-6 sm:pb-4 border-t border-gray-200 bg-gray-50/70 grid grid-cols-2 sm:flex sm:items-center sm:justify-end gap-2.5">
                    <button type="button"
                            @click="closeDeviceModal()"
                            class="px-4 py-2.5 sm:py-2 rounded-xl sm:rounded-lg bg-white hover:bg-gray-50 text-gray-700 text-sm font-semibold border border-gray-300 transition">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-5 py-2.5 sm:py-2 rounded-xl sm:rounded-lg bg-[#0052FF] hover:bg-[#0043D4] active:bg-[#0038B3] text-white text-sm font-semibold shadow-sm shadow-[#0052FF]/20 transition"
                            x-text="deviceModalMode === 'create' ? 'Simpan Perangkat' : 'Simpan Nama Lokasi'">
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    function pengaturanSesiApp() {
        return {
            activeTab: @json($initialTab),
            clock: '00:00:00',
            currentHHMM: '00:00',
            searchQuery: '',
            filterKategori: 'all',
            filterTarget: 'all',
            draftKategori: 'all',
            draftTarget: 'all',
            selectedSesiIds: [],
            showBulkMenu: false,
            showBulkDeleteModal: false,
            sesiPerPage: 10,
            sesiPage: 1,
            showSesiFilterPopover: false,
            showSesiColPopover: false,
            showMobileSesiFilter: false,
            showMobileDeviceFilter: false,
            detailSesi: null,
            detailDevice: null,
            sesiCols: {
                nama: true,
                perangkat: true,
                kategori: true,
                aktif: true,
                jadwal: true,
                aksi: true
            },
            deviceSearchQuery: '',
            deviceStatusFilter: 'all',
            deviceAreaFilter: 'all',
            draftDeviceStatus: 'all',
            draftDeviceArea: 'all',
            showDeviceFilterPopover: false,
            showDeviceModal: false,
            deviceModalMode: 'create',
            devicePollTimer: null,
            detectedDevice: {
                device_id: null,
                ip: null,
                timestamp: null
            },
            deviceForm: {
                id: null,
                device_id: '',
                nama_lokasi: '',
                kategori_area: 'pondok'
            },
            sesisData: @json($sesisJson),
            devicesData: @json($devicesJson),
            kategoriFilters: [
                { value: 'all', label: 'Semua' },
                { value: 'sholat', label: 'Sholat' },
                { value: 'pengajian', label: 'Pengajian' },
                { value: 'sekolah', label: 'Sekolah' },
                { value: 'makan', label: 'Makan' },
                { value: 'pegawai', label: 'Pegawai' }
            ],
            deleteTarget: {
                show: false,
                id: null,
                nama: '',
                kode: ''
            },

            initApp() {
                this.updateClock();
                this.loadSesiCols();
                setInterval(() => this.updateClock(), 1000);
            },

            loadSesiCols() {
                try {
                    const saved = localStorage.getItem('fi_cols_sesi');
                    if (saved) {
                        this.sesiCols = Object.assign(this.sesiCols, JSON.parse(saved));
                    }
                } catch(e) {}
            },

            saveSesiCols() {
                try {
                    localStorage.setItem('fi_cols_sesi', JSON.stringify(this.sesiCols));
                } catch(e) {}
            },

            resetSesiCols() {
                this.sesiCols = {
                    nama: true,
                    perangkat: true,
                    kategori: true,
                    aktif: true,
                    jadwal: true,
                    aksi: true
                };
                try {
                    localStorage.removeItem('fi_cols_sesi');
                } catch(e) {}
            },

            hasHiddenSesiCols() {
                return Object.values(this.sesiCols).some(v => v === false);
            },

            switchTab(tab) {
                if (tab === 'devices' || tab === 'sesi') {
                    this.activeTab = tab;
                    window.dispatchEvent(new CustomEvent('nfc-sync-sidebar', { detail: { tab } }));
                    try {
                        const url = new URL(window.location.href);
                        if (tab === 'devices') {
                            url.searchParams.set('tab', 'devices');
                        } else {
                            url.searchParams.delete('tab');
                        }
                        window.history.replaceState({}, '', url.pathname + url.search);
                    } catch(e) {}
                }
            },

            updateClock() {
                const now = new Date();
                this.clock = now.toLocaleTimeString('id-ID', { hour12: false });
                const hh = String(now.getHours()).padStart(2, '0');
                const mm = String(now.getMinutes()).padStart(2, '0');
                this.currentHHMM = `${hh}:${mm}`;
            },

            isTimeActive(start, end) {
                if (!start || !end) return false;
                if (start <= end) {
                    return this.currentHHMM >= start && this.currentHHMM <= end;
                }
                return this.currentHHMM >= start || this.currentHHMM <= end;
            },

            activeSessionsNow() {
                return this.sesisData.filter(s => this.isTimeActive(s.jam_mulai, s.jam_selesai));
            },

            activeFilterCount() {
                let count = 0;
                if (this.filterKategori !== 'all') count++;
                if (this.filterTarget !== 'all') count++;
                return count;
            },

            applySesiFilters() {
                this.filterKategori = this.draftKategori;
                this.filterTarget = this.draftTarget;
                this.sesiPage = 1;
                this.showSesiFilterPopover = false;
                this.showMobileSesiFilter = false;
            },

            resetSesiFilters() {
                this.filterKategori = 'all';
                this.filterTarget = 'all';
                this.draftKategori = 'all';
                this.draftTarget = 'all';
                this.sesiPage = 1;
                this.showSesiFilterPopover = false;
                this.showMobileSesiFilter = false;
            },

            filteredSesiIds() {
                const q = this.searchQuery.trim().toLowerCase();
                return this.sesisData
                    .filter(s => {
                        if (this.filterKategori !== 'all' && s.kategori !== this.filterKategori) {
                            return false;
                        }
                        if (this.filterTarget !== 'all' && (s.target_kategori || 'semua_santri') !== this.filterTarget) {
                            return false;
                        }
                        if (!q) return true;
                        return (s.kode_sesi && s.kode_sesi.toLowerCase().includes(q))
                            || (s.nama_sesi && s.nama_sesi.toLowerCase().includes(q))
                            || (s.nama_lokasi && s.nama_lokasi.toLowerCase().includes(q))
                            || (s.device_id_target && s.device_id_target.toLowerCase().includes(q))
                            || (s.target_filter && s.target_filter.toLowerCase().includes(q))
                            || (s.alloc_devices && s.alloc_devices.toLowerCase().includes(q))
                            || (s.alloc_targets && s.alloc_targets.toLowerCase().includes(q));
                    })
                    .map(s => Number(s.id));
            },

            pageSesiIds() {
                const allIds = this.filteredSesiIds();
                const safePage = Math.min(this.sesiPage, Math.max(1, Math.ceil(allIds.length / this.sesiPerPage)));
                const start = (safePage - 1) * this.sesiPerPage;
                return allIds.slice(start, start + this.sesiPerPage);
            },

            isSesiSelected(id) {
                return this.selectedSesiIds.includes(Number(id));
            },

            toggleSesiSelect(id, checked) {
                const numId = Number(id);
                if (checked) {
                    if (!this.selectedSesiIds.includes(numId)) {
                        this.selectedSesiIds.push(numId);
                    }
                } else {
                    this.selectedSesiIds = this.selectedSesiIds.filter(x => x !== numId);
                }
            },

            isAllPageSesiSelected() {
                const pIds = this.pageSesiIds();
                return pIds.length > 0 && pIds.every(id => this.selectedSesiIds.includes(id));
            },

            toggleSelectPageSesi(checked) {
                const pIds = this.pageSesiIds();
                if (checked) {
                    const merged = new Set([...this.selectedSesiIds, ...pIds]);
                    this.selectedSesiIds = Array.from(merged);
                } else {
                    this.selectedSesiIds = this.selectedSesiIds.filter(id => !pIds.includes(id));
                }
            },

            selectAllFilteredSesi() {
                const merged = new Set([...this.selectedSesiIds, ...this.filteredSesiIds()]);
                this.selectedSesiIds = Array.from(merged);
            },

            sesiTotalPages() {
                const total = this.filteredSesiIds().length;
                return Math.max(1, Math.ceil(total / this.sesiPerPage));
            },

            isSesiRowVisible(id) {
                return this.pageSesiIds().includes(Number(id));
            },

            sesiPaginationLabel() {
                const total = this.filteredSesiIds().length;
                if (total === 0) return 'Menampilkan 0 jadwal sesi';
                const safePage = Math.min(this.sesiPage, this.sesiTotalPages());
                const from = (safePage - 1) * this.sesiPerPage + 1;
                const to = Math.min(safePage * this.sesiPerPage, total);
                return `Menampilkan ${from} sampai ${to} dari ${total} jadwal sesi`;
            },

            activeDeviceFilterCount() {
                let count = 0;
                if (this.deviceStatusFilter !== 'all') count++;
                if (this.deviceAreaFilter !== 'all') count++;
                return count;
            },

            applyDeviceFilters() {
                this.deviceStatusFilter = this.draftDeviceStatus;
                this.deviceAreaFilter = this.draftDeviceArea;
                this.showDeviceFilterPopover = false;
                this.showMobileDeviceFilter = false;
            },

            resetDeviceFilters() {
                this.draftDeviceStatus = 'all';
                this.draftDeviceArea = 'all';
                this.deviceStatusFilter = 'all';
                this.deviceAreaFilter = 'all';
                this.showDeviceFilterPopover = false;
                this.showMobileDeviceFilter = false;
            },

            matchesDeviceFilter(id) {
                const d = this.devicesData.find(item => Number(item.id) === Number(id));
                if (!d) return true;
                if (this.deviceStatusFilter === 'aktif' && !d.status_aktif) return false;
                if (this.deviceStatusFilter === 'nonaktif' && d.status_aktif) return false;
                if (this.deviceAreaFilter !== 'all' && (d.kategori_area || '').toLowerCase() !== this.deviceAreaFilter.toLowerCase()) return false;
                const q = this.deviceSearchQuery.trim().toLowerCase();
                if (!q) return true;
                return (d.device_id && d.device_id.toLowerCase().includes(q))
                    || (d.nama_lokasi && d.nama_lokasi.toLowerCase().includes(q))
                    || (d.ip_address && d.ip_address.toLowerCase().includes(q))
                    || (d.kategori_area && d.kategori_area.toLowerCase().includes(q));
            },

            filteredDevicesCount() {
                return this.devicesData.filter(d => this.matchesDeviceFilter(d.id)).length;
            },


            confirmDeleteSesi(id, nama, kode) {
                this.deleteTarget = {
                    show: true,
                    id: id,
                    nama: nama,
                    kode: kode
                };
            },

            openMobileSesiDetail(id) {
                this.detailSesi = this.sesisData.find(s => Number(s.id) === Number(id)) || null;
            },

            closeMobileSesiDetail() {
                this.detailSesi = null;
            },

            openMobileDeviceDetail(id) {
                this.detailDevice = this.devicesData.find(d => Number(d.id) === Number(id)) || null;
            },

            closeMobileDeviceDetail() {
                this.detailDevice = null;
            },

            openCreateDeviceModal() {
                this.deviceModalMode = 'create';
                this.deviceForm = {
                    id: null,
                    device_id: '',
                    nama_lokasi: '',
                    kategori_area: 'pondok',
                    lokasi_pondok: @json($activeLokasi ?? 'pondok')
                };
                this.showDeviceModal = true;
                this.pollDetectedDevice();
                if (this.devicePollTimer) clearInterval(this.devicePollTimer);
                this.devicePollTimer = setInterval(() => this.pollDetectedDevice(), 2000);
            },

            openEditDeviceModal(id, deviceId, namaLokasi, kategoriArea, lokasiPondok) {
                const matched = (this.devicesData || []).find(d => Number(d.id) === Number(id));
                this.deviceModalMode = 'edit';
                this.deviceForm = {
                    id: id,
                    device_id: deviceId,
                    nama_lokasi: (namaLokasi || '').includes('Belum Diberi Lokasi') ? '' : namaLokasi,
                    kategori_area: kategoriArea || 'pondok',
                    lokasi_pondok: lokasiPondok || (matched && matched.lokasi_pondok) || @json($activeLokasi ?? 'pondok')
                };
                if (this.devicePollTimer) {
                    clearInterval(this.devicePollTimer);
                    this.devicePollTimer = null;
                }
                this.showDeviceModal = true;
            },

            closeDeviceModal() {
                this.showDeviceModal = false;
                if (this.devicePollTimer) {
                    clearInterval(this.devicePollTimer);
                    this.devicePollTimer = null;
                }
            },

            pollDetectedDevice() {
                fetch('{{ route("pengaturan.sesi.last-device") }}')
                    .then(res => res.json())
                    .then(data => {
                        if (data && data.device_id) {
                            this.detectedDevice = data;
                            if (!this.deviceForm.device_id) {
                                this.deviceForm.device_id = data.device_id;
                            }
                            if (!this.deviceForm.nama_lokasi && data.nama_lokasi && !data.nama_lokasi.includes('Belum Diberi Lokasi')) {
                                this.deviceForm.nama_lokasi = data.nama_lokasi;
                            }
                        }
                    })
                    .catch(() => {});
            }
        };
    }
</script>
@endpush
