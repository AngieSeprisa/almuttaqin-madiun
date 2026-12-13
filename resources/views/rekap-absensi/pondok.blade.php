@extends('layouts.app')

@section('title', $pageTitle ?? 'Rekap Presensi Pondok')

@section('content')
<style>
    /* Root styling */
    .rp-page-container {
        display: flex;
        flex-direction: column;
        gap: 18px;
    }

    /* Top Stats Grid (Filament 3.x Style) */
    .rp-stats-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 14px;
    }
    @media (max-width: 1200px) {
        .rp-stats-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }
    @media (max-width: 768px) {
        .rp-stats-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (max-width: 480px) {
        .rp-stats-grid {
            grid-template-columns: 1fr;
        }
    }

    .rp-stat-card {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        padding: 14px 18px;
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .rp-stat-card:hover {
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.07);
    }
    .rp-stat-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 6px;
    }
    .rp-stat-label {
        font-size: 11.5px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }
    .rp-stat-icon-wrap {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .rp-stat-value {
        font-size: 26px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.1;
        margin-bottom: 2px;
    }
    .rp-stat-desc {
        font-size: 11px;
        color: #94a3b8;
    }

    /* Filament 3.x Table Container */
    .fi-ta-ctn {
        background-color: #ffffff;
        border-radius: 12px;
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05), 0 1px 2px -1px rgba(0, 0, 0, 0.05);
        border: 1px solid #e5e7eb;
        overflow: hidden;
    }

    /* Filters Section Above Content (Filament Style) */
    .fi-ta-filters {
        padding: 16px 22px 18px;
        background: #ffffff;
    }
    .fi-ta-filters-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 14px;
    }
    .fi-ta-filters-heading {
        font-size: 14px;
        font-weight: 700;
        color: #111827;
        margin: 0;
    }
    .fi-ta-filters-reset-btn {
        font-size: 13px;
        font-weight: 600;
        color: #e11d48;
        background: transparent;
        border: none;
        cursor: pointer;
        text-decoration: none;
        transition: color 0.15s ease;
        padding: 0;
    }
    .fi-ta-filters-reset-btn:hover {
        color: #be123c;
        text-decoration: underline;
    }

    /* Grid Filter Fields (Responsive 4 columns) */
    .fi-ta-filters-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        align-items: end;
    }
    .rp-filter-row2 {
        display: grid;
        grid-template-columns: minmax(0, 1.55fr) minmax(0, 1fr);
        gap: 14px;
        margin-top: 14px;
        align-items: end;
    }
    .rp-filter-lock-box {
        display: flex;
        align-items: center;
        gap: 9px;
        min-height: 40px;
        padding: 9px 12px;
        background: #f8fafc;
        border: 1px dashed #cbd5e1;
        border-radius: 10px;
        font-size: 12px;
        line-height: 1.45;
        color: #64748b;
        box-sizing: border-box;
        width: 100%;
    }
    .rp-filter-lock-box svg {
        flex-shrink: 0;
        color: #94a3b8;
    }
    .rp-filter-actions-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-top: 16px;
        padding-top: 14px;
        border-top: 1px solid #f1f5f9;
        flex-wrap: wrap;
    }
    .rp-filter-close-btn {
        background: transparent;
        border: none;
        color: #64748b;
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
        padding: 6px 10px;
        border-radius: 8px;
        transition: color 0.15s ease, background-color 0.15s ease;
    }
    .rp-filter-close-btn:hover {
        color: #0f172a;
        background: #f1f5f9;
    }
    .rp-filter-reopen-btn {
        display: none;
        align-items: center;
        justify-content: center;
        gap: 8px;
        align-self: flex-start;
        padding: 9px 16px;
        border-radius: 12px;
        border: 1px solid #dbeafe;
        background: #ffffff;
        color: #2563eb;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }
    .rp-filter-reopen-btn:hover {
        background: #eff6ff;
        border-color: #93c5fd;
    }
    .rp-filter-count-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 20px;
        height: 20px;
        padding: 0 6px;
        border-radius: 999px;
        background: #2563eb;
        color: #ffffff;
        font-size: 11px;
        font-weight: 700;
        line-height: 1;
    }
    .dark-mode .rp-filter-count-pill {
        background: #3b82f6;
        color: #ffffff;
    }
    @media (max-width: 1200px) {
        .fi-ta-filters-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (max-width: 768px) {
        .fi-filter-card {
            border-radius: 18px;
            border-color: #e2e8f0;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.05);
        }
        .fi-ta-filters {
            padding: 15px 16px 16px;
            border-radius: 18px;
        }
        .fi-ta-filters-header {
            gap: 10px;
            flex-wrap: wrap;
        }
        .fi-ta-filters-grid,
        .rp-filter-row2 {
            grid-template-columns: minmax(0, 1fr);
            gap: 12px;
        }
        .rp-filter-row2 {
            margin-top: 12px;
        }
        .fi-filter-item .fi-select-trigger {
            min-height: 44px !important;
            border-radius: 12px !important;
            padding: 9px 12px !important;
        }
        .fi-filter-item .fi-input,
        .fi-filter-item .fi-select {
            height: 44px;
            border-radius: 12px;
            font-size: 13.5px;
        }
        .rp-filter-lock-box {
            min-height: 44px;
            border-radius: 12px;
            padding: 10px 12px;
            font-size: 12px;
        }
        .rp-filter-actions-bar {
            margin-top: 14px;
            padding-top: 12px;
            gap: 10px;
        }
        .rp-filter-actions-bar .fi-btn-primary {
            flex: 1 1 auto;
            justify-content: center;
            height: 42px;
            border-radius: 12px;
            font-size: 13.5px;
        }
        .rp-filter-reopen-btn {
            width: 100%;
            border-radius: 14px;
            padding: 11px 16px;
        }
    }

    .fi-filter-item {
        display: flex;
        flex-direction: column;
        gap: 6px;
        min-width: 0;
        max-width: 100%;
    }
    .fi-filter-item .fi-select-wrap {
        width: 100% !important;
        max-width: 100% !important;
        min-width: 0 !important;
    }
    .fi-filter-item .fi-select-trigger {
        width: 100% !important;
        max-width: 100% !important;
        min-width: 0 !important;
        min-height: 40px !important;
        border-radius: 10px !important;
    }
    .fi-filter-item .fi-select-label-wrap {
        min-width: 0 !important;
        max-width: 100% !important;
        overflow: hidden !important;
        flex-wrap: nowrap !important;
    }
    .fi-filter-item .fi-select-single-value,
    .fi-filter-item .fi-select-placeholder {
        display: block;
        max-width: 100%;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .fi-filter-label {
        font-size: 12.5px;
        font-weight: 600;
        color: #374151;
    }
    .fi-select, .fi-input {
        width: 100%;
        max-width: 100%;
        height: 40px;
        padding: 8px 12px;
        font-size: 13px;
        line-height: 1.4;
        color: #111827;
        background-color: #ffffff;
        border: 1px solid #d1d5db;
        border-radius: 10px;
        box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.04);
        outline: none;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
        box-sizing: border-box;
    }
    .fi-select {
        padding-right: 32px;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
        background-position: right 10px center;
        background-repeat: no-repeat;
        background-size: 16px 16px;
        appearance: none;
        -webkit-appearance: none;
    }
    .fi-select:focus, .fi-input:focus {
        border-color: #6366f1;
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15);
    }

    /* Divider */
    .fi-ta-divider {
        border-top: 1px solid #e5e7eb;
    }

    /* Toolbar Search & Actions */
    .fi-ta-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 12px 22px;
        gap: 14px;
        flex-wrap: wrap;
        background: #ffffff;
    }
    .fi-ta-title-wrap {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .fi-ta-title {
        font-size: 14px;
        font-weight: 700;
        color: #111827;
        margin: 0;
    }
    .fi-ta-badge {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 9999px;
        font-size: 11.5px;
        font-weight: 600;
        background: #f3f4f6;
        color: #4b5563;
        border: 1px solid #e5e7eb;
    }
    .fi-ta-actions {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }
    .fi-ta-search-wrap {
        position: relative;
        width: 260px;
        display: flex;
        align-items: center;
    }
    .fi-ta-search-btn {
        position: absolute;
        left: 10px;
        top: 50%;
        transform: translateY(-50%);
        background: transparent;
        border: none;
        padding: 4px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        color: #64748b;
        border-radius: 6px;
        transition: color 0.15s ease;
        z-index: 2;
    }
    .fi-ta-search-btn:hover {
        color: #2563eb;
    }
    .fi-ta-search-icon {
        width: 15px;
        height: 15px;
        color: currentColor;
    }
    .fi-ta-search-input {
        width: 100%;
        height: 38px;
        padding: 7px 34px 7px 38px;
        font-size: 13px;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        background: #ffffff;
        color: #111827;
        box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        outline: none;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
        box-sizing: border-box;
    }
    .rp-search-highlight {
        background: #fef08a;
        color: #111827;
        border-radius: 3px;
        padding: 0 2px;
        font-weight: 700;
    }
    html.dark-mode .rp-search-highlight {
        background: #854d0e;
        color: #fef9c3;
    }
    .fi-ta-search-input:focus {
        border-color: #6366f1;
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15);
    }
    .fi-ta-search-clear {
        position: absolute;
        right: 8px;
        top: 50%;
        transform: translateY(-50%);
        width: 20px;
        height: 20px;
        border-radius: 50%;
        background: #e2e8f0;
        color: #64748b;
        border: none;
        cursor: pointer;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 0;
        transition: all 0.15s ease;
        z-index: 2;
    }
    .fi-ta-search-clear:hover {
        background: #cbd5e1;
        color: #0f172a;
    }
    .fi-btn-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 38px;
        height: 38px;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        background: #ffffff;
        color: #4b5563;
        cursor: pointer;
        transition: all 0.15s ease;
        text-decoration: none;
    }
    .fi-btn-icon:hover {
        background: #f9fafb;
        border-color: #9ca3af;
        color: #111827;
    }

    .fi-filter-card {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        overflow: visible;
        margin-bottom: 4px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
    }
    .btn-detail-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 14px;
        border-radius: 20px;
        background: #eff6ff;
        color: #2563eb;
        border: 1px solid #dbeafe;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .btn-detail-pill:hover {
        background: #dbeafe;
        color: #1d4ed8;
    }

    /* Buttons */
    .fi-btn-wa {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 38px;
        padding: 0 14px;
        border-radius: 8px;
        background: #16a34a;
        color: #ffffff;
        font-size: 13px;
        font-weight: 600;
        border: none;
        cursor: pointer;
        text-decoration: none;
        transition: background-color 0.15s ease;
    }
    .fi-btn-wa:hover {
        background: #15803d;
        color: #ffffff;
    }
    .fi-btn-secondary {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 38px;
        padding: 0 12px;
        border-radius: 8px;
        background: #ffffff;
        color: #374151;
        font-size: 13px;
        font-weight: 600;
        border: 1px solid #d1d5db;
        cursor: pointer;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .fi-btn-secondary:hover {
        background: #f9fafb;
        border-color: #9ca3af;
        color: #111827;
    }
    .fi-btn-primary {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 38px;
        padding: 0 14px;
        border-radius: 8px;
        background: #4f46e5;
        color: #ffffff;
        font-size: 13px;
        font-weight: 600;
        border: none;
        cursor: pointer;
        text-decoration: none;
        transition: background-color 0.15s ease;
    }
    .fi-btn-primary:hover {
        background: #4338ca;
        color: #ffffff;
    }

    /* Filament Table */
    .fi-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        font-size: 13.5px;
    }
    .fi-table thead th {
        background: #0F2C59;
        color: #ffffff;
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 13px 22px;
        border-bottom: none;
        text-align: left;
    }
    .fi-table tbody tr {
        transition: background-color 0.12s ease;
    }
    .fi-table tbody tr.fi-row-santri {
        cursor: pointer;
    }
    .fi-table tbody tr:hover {
        background-color: #f8fafc;
    }
    .fi-table tbody td {
        padding: 13px 22px;
        border-bottom: 1px solid #f3f4f6;
        color: #1f2937;
        vertical-align: middle;
    }
    .fi-table tbody tr:last-child td {
        border-bottom: none;
    }
    .fi-nama-link {
        font-weight: 600;
        color: #111827;
        cursor: pointer;
        display: inline-block;
        transition: color 0.15s ease;
        text-decoration: none;
    }
    .fi-nama-link:hover {
        color: #2563eb;
        text-decoration: underline;
    }
    .rp-mobile-tap-hint {
        display: none;
        font-size: 11.5px;
        color: #64748b;
        padding: 0 16px 10px;
        background: #ffffff;
    }
    .rp-num-val {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
    }

    /* =====================================================================
       MOBILE FLUTTER STYLE TABLE (Susunan Sama Seperti Desktop, Tanpa Aksi)
       ===================================================================== */
    @media (max-width: 768px) {
        .fi-ta-ctn {
            border-radius: 18px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.05);
            border-color: #e2e8f0;
        }
        .fi-ta-toolbar {
            padding: 14px 16px 10px;
            gap: 10px;
        }
        .fi-ta-actions {
            width: 100%;
            gap: 8px;
        }
        .fi-ta-search-wrap {
            width: 100%;
            flex: 1 1 100%;
        }
        .fi-btn-wa,
        .fi-btn-secondary {
            height: 36px;
            padding: 0 11px;
            font-size: 12px;
            border-radius: 10px;
            flex: 1 1 auto;
            justify-content: center;
        }
        .fi-btn-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            flex: 0 0 36px;
        }
        .rp-mobile-tap-hint {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .rp-table-wrap {
            padding: 0 10px 10px;
            overflow-x: hidden !important;
        }
        .fi-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: separate;
            border-spacing: 0 6px;
            font-size: 12.5px;
        }
        /* Hilangkan kolom Aksi di mobile (klik pada nama untuk membuka detail) */
        .fi-table th.rp-col-aksi,
        .fi-table td.rp-col-aksi {
            display: none !important;
        }
        .app-content #tablePresensiPondokFilament thead th,
        .fi-table thead th {
            background: #0F2C59 !important;
            color: #ffffff !important;
            font-size: 10px !important;
            font-weight: 700 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.01em !important;
            padding: 10px 2px !important;
            border: none !important;
            line-height: 1.2 !important;
            box-sizing: border-box !important;
            box-shadow: 1px 0 0 #0F2C59;
        }
        .app-content #tablePresensiPondokFilament thead th:first-child,
        .fi-table thead th:first-child {
            width: auto !important;
            padding: 10px 6px 10px 12px !important;
            border-radius: 12px 0 0 12px;
        }
        .app-content #tablePresensiPondokFilament thead th.rp-col-num,
        .fi-table thead th.rp-col-num {
            width: 44px !important;
            text-align: center !important;
            white-space: nowrap !important;
            padding: 10px 2px !important;
        }
        .app-content #tablePresensiPondokFilament thead th.rp-col-alfa,
        .fi-table thead th.rp-col-alfa {
            width: 48px !important;
            padding: 10px 6px 10px 2px !important;
            border-radius: 0 12px 12px 0;
            box-shadow: none;
        }
        /* Setiap baris tampil sebagai Flutter ListTile Card horizontal sejajar kolom */
        .fi-table tbody tr.fi-row-santri {
            background: #ffffff;
            -webkit-tap-highlight-color: transparent;
        }
        .fi-table tbody tr.fi-row-santri td {
            padding: 11px 2px;
            border-top: 1px solid #edf2f7;
            border-bottom: 1px solid #edf2f7;
            background: #ffffff;
            transition: background-color 0.14s ease, border-color 0.14s ease;
        }
        .fi-table tbody tr.fi-row-santri td:first-child {
            padding-left: 12px;
            padding-right: 6px;
            border-left: 1px solid #edf2f7;
            border-radius: 14px 0 0 14px;
        }
        .fi-table tbody tr.fi-row-santri td.rp-col-alfa {
            padding-left: 2px;
            padding-right: 6px;
            border-right: 1px solid #edf2f7;
            border-radius: 0 14px 14px 0;
        }
        .fi-table tbody tr.fi-row-santri:active td {
            background: #eff6ff !important;
            border-color: #bfdbfe !important;
        }
        .fi-table tbody tr.fi-row-santri:last-child td {
            border-bottom: 1px solid #edf2f7;
        }
        .fi-nama-link {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            font-size: 12.5px;
            font-weight: 700;
            line-height: 1.32;
            color: #0f172a !important;
            word-break: break-word;
        }
        .rp-num-val {
            min-width: 28px;
            height: 26px;
            padding: 0 5px;
            border-radius: 9px;
            font-size: 12px;
            font-weight: 800;
        }
        .rp-num-val.num-h { background: rgba(22, 163, 74, 0.11); color: #15803d; }
        .rp-num-val.num-t { background: rgba(217, 119, 6, 0.11); color: #b45309; }
        .rp-num-val.num-i { background: rgba(79, 70, 229, 0.11); color: #4338ca; }
        .rp-num-val.num-a { background: rgba(220, 38, 38, 0.11); color: #dc2626; }
        .rp-num-val.is-zero {
            background: #f8fafc !important;
            color: #94a3b8 !important;
            font-weight: 600;
        }
        .fi-ta-footer {
            padding: 12px 14px;
            font-size: 12px;
            justify-content: center;
            text-align: center;
        }
        .rp-footer-controls {
            justify-content: center;
            flex-wrap: wrap;
            gap: 10px !important;
        }
        /* Modal Rincian & WA tampil seperti Flutter Bottom Sheet di mobile */
        .rp-modal-backdrop {
            align-items: flex-end !important;
            padding: 0 !important;
        }
        .rp-modal-dialog {
            max-width: 100% !important;
            border-radius: 22px 22px 0 0 !important;
            max-height: 88vh;
            border-bottom: none;
        }
        .rp-sheet-handle {
            display: block !important;
        }
        .rp-modal-header {
            padding: 10px 18px 12px;
        }
        .rp-modal-body {
            padding: 12px 16px 16px;
        }
        .rp-modal-footer {
            padding: 12px 16px calc(16px + env(safe-area-inset-bottom, 0px));
        }
        .rp-metrics-box {
            grid-template-columns: repeat(3, 1fr);
            gap: 8px 0;
        }
        .rp-modal-table thead th,
        .rp-modal-table tbody td {
            padding: 8px 9px;
            font-size: 11.5px;
            white-space: nowrap;
        }
        .rp-modal-table tbody td.js-col-keterangan {
            white-space: normal;
            min-width: 135px;
        }
        .rp-wa-filters-grid {
            grid-template-columns: minmax(0, 1fr) !important;
            gap: 10px !important;
        }
    }
    @media (max-width: 380px) {
        .app-content #tablePresensiPondokFilament thead th,
        .fi-table thead th {
            font-size: 9.5px !important;
            letter-spacing: 0 !important;
            padding: 9px 1px !important;
        }
        .app-content #tablePresensiPondokFilament thead th:first-child,
        .fi-table thead th:first-child {
            padding: 9px 4px 9px 10px !important;
        }
        .app-content #tablePresensiPondokFilament thead th.rp-col-num,
        .fi-table thead th.rp-col-num {
            width: 39px !important;
        }
        .app-content #tablePresensiPondokFilament thead th.rp-col-alfa,
        .fi-table thead th.rp-col-alfa {
            width: 42px !important;
            padding: 9px 5px 9px 1px !important;
        }
        .fi-table tbody tr.fi-row-santri td:first-child {
            padding-left: 10px;
        }
        .fi-table tbody tr.fi-row-santri td.rp-col-alfa {
            padding-right: 5px;
        }
        .fi-nama-link {
            font-size: 12px;
        }
        .rp-num-val {
            min-width: 24px;
            height: 24px;
            font-size: 11.5px;
            border-radius: 8px;
        }
    }

    /* Dark Mode Support */
    .dark-mode .fi-filter-card,
    .dark-mode .fi-ta-filters,
    .dark-mode .fi-ta-ctn,
    .dark-mode .fi-ta-toolbar,
    .dark-mode .fi-ta-footer,
    .dark-mode .rp-mobile-tap-hint {
        background: #141c28;
        border-color: #263449;
    }
    .dark-mode .fi-ta-filters-heading,
    .dark-mode .fi-ta-title,
    .dark-mode .fi-nama-link {
        color: #f8fafc !important;
    }
    .dark-mode .fi-filter-label {
        color: #cbd5e1;
    }
    .dark-mode .rp-filter-lock-box {
        background: #0f172a;
        border-color: #334155;
        color: #94a3b8;
    }
    .dark-mode .rp-filter-actions-bar {
        border-top-color: #1e293b;
    }
    .dark-mode .app-content #tablePresensiPondokFilament thead th,
    .dark-mode .fi-table thead th {
        background: #0B1F40 !important;
        color: #f8fafc !important;
        border: none !important;
        box-shadow: 1px 0 0 #0B1F40;
    }
    .dark-mode .app-content #tablePresensiPondokFilament thead th.rp-col-alfa,
    .dark-mode .fi-table thead th.rp-col-alfa {
        box-shadow: none;
    }
    .dark-mode .fi-table tbody tr.fi-row-santri td {
        background: #141c28;
        border-color: #263449 !important;
    }
    .dark-mode .fi-table tbody tr.fi-row-santri:hover td {
        background: #1a2436;
    }
    .dark-mode .rp-num-val.is-zero {
        background: #1e293b !important;
        color: #64748b !important;
    }
    .dark-mode .rp-filter-reopen-btn {
        background: #141c28;
        border-color: #263449;
        color: #60a5fa;
    }

    .rp-sheet-handle {
        display: none;
        width: 40px;
        height: 4px;
        border-radius: 999px;
        background: #cbd5e1;
        margin: 10px auto 2px;
        flex-shrink: 0;
    }
    .rp-modal-table-wrap {
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    .rp-wa-filters-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
    }

    /* Filament Footer & Pagination */
    .fi-ta-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 12px 22px;
        border-top: 1px solid #e5e7eb;
        background: #ffffff;
        gap: 12px;
        flex-wrap: wrap;
        font-size: 13px;
        color: #6b7280;
    }
    .fi-pagination {
        display: flex;
        align-items: center;
        gap: 4px;
    }
    .fi-page-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 30px;
        height: 30px;
        padding: 0 8px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        color: #4b5563;
        text-decoration: none;
        border: 1px solid transparent;
        transition: all 0.15s ease;
    }
    .fi-page-btn:hover {
        background: #f3f4f6;
        color: #111827;
    }
    .fi-page-btn.active {
        background: #f3f4f6;
        color: #ea580c;
        border-color: #fed7aa;
    }
    .fi-page-ellipsis {
        padding: 0 4px;
        color: #9ca3af;
    }

    /* Modal Backdrop & Dialog */
    .rp-modal-backdrop {
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        bottom: 0 !important;
        width: 100vw !important;
        height: 100vh !important;
        background: rgba(15, 23, 42, 0.48) !important;
        backdrop-filter: blur(4px) !important;
        -webkit-backdrop-filter: blur(4px) !important;
        z-index: 999999 !important;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
        box-sizing: border-box;
    }
    .rp-modal-dialog {
        width: 100%;
        max-width: 640px;
        background: #ffffff;
        border-radius: 16px;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        overflow: hidden;
        border: 1px solid #e5e7eb;
        display: flex;
        flex-direction: column;
        max-height: 88vh;
    }
    .rp-modal-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        padding: 16px 22px 14px;
        border-bottom: 1px solid #f3f4f6;
    }
    .rp-modal-title {
        font-size: 15.5px;
        font-weight: 700;
        color: #111827;
        margin: 0;
    }
    .rp-modal-sub {
        font-size: 12px;
        color: #6b7280;
        margin-top: 3px;
    }
    .rp-modal-close-btn {
        background: transparent;
        border: none;
        color: #9ca3af;
        font-size: 22px;
        line-height: 1;
        cursor: pointer;
        padding: 4px;
        border-radius: 6px;
        transition: color 0.15s ease;
    }
    .rp-modal-close-btn:hover {
        color: #111827;
    }
    .rp-modal-body {
        padding: 16px 22px;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        gap: 14px;
    }
    .rp-metrics-box {
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        padding: 12px 6px;
        background: #ffffff;
    }
    .rp-metric-item {
        text-align: center;
        border-right: 1px solid #f3f4f6;
        padding: 0 4px;
    }
    .rp-metric-item:last-child {
        border-right: none;
    }
    .rp-metric-label {
        display: block;
        font-size: 11px;
        font-weight: 700;
        color: #6b7280;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        margin-bottom: 4px;
    }
    .rp-metric-value {
        font-size: 18px;
        font-weight: 800;
        color: #111827;
        line-height: 1.1;
    }
    .rp-modal-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12.5px;
    }
    .rp-modal-table thead th {
        text-align: left;
        padding: 8px 12px;
        background: #f9fafb;
        color: #4b5563;
        font-size: 11.5px;
        font-weight: 700;
        border-bottom: 1px solid #e5e7eb;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }
    .rp-modal-table tbody td {
        padding: 10px 12px;
        border-bottom: 1px solid #f3f4f6;
        color: #374151;
        vertical-align: middle;
    }
    .rp-modal-table tbody tr:last-child td {
        border-bottom: none;
    }
    .rp-badge-status {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 4px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.2px;
    }
    .status-badge-alpa { background: #fee2e2; color: #dc2626; }
    .status-badge-hadir { background: #dcfce7; color: #15803d; }
    .status-badge-terlambat { background: #fef3c7; color: #b45309; }
    .status-badge-izin { background: #dbeafe; color: #1d4ed8; }
    .status-badge-sakit { background: #f3e8ff; color: #7e22ce; }
    .status-badge-haid { background: #fdf2f8; color: #db2777; border: 1px solid #fbcfe8; }
    .status-badge-belum { background: #f3f4f6; color: #9ca3af; }

    /* Interactive Status Badge & Popover */
    .rp-badge-clickable {
        cursor: pointer;
        transition: all 0.15s ease-in-out;
        border: none;
        outline: none;
        display: inline-flex;
        align-items: center;
        gap: 3px;
        box-shadow: 0 1px 2px rgba(0,0,0,0.06);
        user-select: none;
        padding: 3px 8px;
    }
    .rp-badge-clickable:hover {
        transform: translateY(-1px);
        box-shadow: 0 3px 6px rgba(0,0,0,0.12);
        filter: brightness(0.96);
    }
    .rp-status-popover {
        position: fixed;
        z-index: 10000000;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.15), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
        width: 210px;
        padding: 6px;
        box-sizing: border-box;
    }
    .rp-status-popover-title {
        font-size: 10px;
        font-weight: 700;
        color: #94a3b8;
        padding: 4px 8px 6px;
        letter-spacing: 0.5px;
    }
    .rp-status-option {
        display: flex;
        align-items: center;
        gap: 8px;
        width: 100%;
        padding: 7px 10px;
        border-radius: 8px;
        border: none;
        background: transparent;
        cursor: pointer;
        font-size: 12px;
        text-align: left;
        transition: background 0.15s ease;
    }
    .rp-status-option:hover {
        background: #f1f5f9;
    }
    .rp-status-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        flex-shrink: 0;
    }
    .rp-toast-notification {
        position: fixed;
        bottom: 24px;
        right: 24px;
        z-index: 10000001;
        padding: 10px 18px;
        border-radius: 10px;
        background: #0f172a;
        color: #ffffff;
        font-size: 13px;
        font-weight: 600;
        box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        display: flex;
        align-items: center;
        gap: 8px;
        transition: opacity 0.25s ease;
    }

    .rp-modal-footer {
        padding: 12px 22px 16px;
        border-top: 1px solid #f3f4f6;
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 10px;
    }
    .rp-btn-tutup {
        padding: 7px 18px;
        border-radius: 8px;
        border: 1px solid #d1d5db;
        background: #ffffff;
        color: #374151;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .rp-btn-tutup:hover {
        background: #f9fafb;
        border-color: #9ca3af;
    }

    /* WhatsApp Textarea */
    .rp-wa-textarea {
        width: 100%;
        height: 250px;
        padding: 12px;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
        font-size: 12.5px;
        line-height: 1.5;
        color: #111827;
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        outline: none;
        resize: vertical;
        box-sizing: border-box;
        white-space: pre-wrap;
    }
    .rp-wa-textarea:focus {
        border-color: #16a34a;
        box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.15);
        background: #ffffff;
    }
</style>

<div class="rp-page-container">

    @if(empty($forcedKategori))
    {{-- Kartu Statistik Ringkasan --}}
    <div class="rp-stats-grid" style="margin-bottom: 14px;">
        <div class="rp-stat-card">
            <div class="rp-stat-header">
                <span class="rp-stat-label">Total Target Santri</span>
                <div class="rp-stat-icon-wrap" style="background:#eff6ff;color:#2563eb;">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                </div>
            </div>
            <div class="rp-stat-value">{{ $stats['total_target'] }}</div>
        </div>
        <div class="rp-stat-card">
            <div class="rp-stat-header">
                <span class="rp-stat-label">Hadir Tepat Waktu</span>
                <div class="rp-stat-icon-wrap" style="background:#f0fdf4;color:#16a34a;">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                </div>
            </div>
            <div class="rp-stat-value" style="color:#15803d;">{{ $stats['hadir'] }}</div>
        </div>
        <div class="rp-stat-card">
            <div class="rp-stat-header">
                <span class="rp-stat-label">Terlambat</span>
                <div class="rp-stat-icon-wrap" style="background:#fffbeb;color:#d97706;">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                </div>
            </div>
            <div class="rp-stat-value" style="color:#b45309;">{{ $stats['terlambat'] }}</div>
        </div>
        <div class="rp-stat-card">
            <div class="rp-stat-header">
                <span class="rp-stat-label">Sakit / Izin</span>
                <div class="rp-stat-icon-wrap" style="background:#f5f3ff;color:#7c3aed;">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
                </div>
            </div>
            <div class="rp-stat-value" style="color:#6d28d9;">{{ $stats['izin_sakit'] }}</div>
        </div>
        <div class="rp-stat-card">
            <div class="rp-stat-header">
                <span class="rp-stat-label">Alpha / Tidak Hadir</span>
                <div class="rp-stat-icon-wrap" style="background:#fef2f2;color:#dc2626;">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
                </div>
            </div>
            <div class="rp-stat-value" style="color:#b91c1c;">{{ $stats['alfa'] }}</div>
        </div>
    </div>
    @endif

    @php
        $isFilterCollapsedDefault = (($routeBase ?? '') === 'rekap.sholat');
        $todayDate = now()->timezone(config('app.timezone') ?: 'Asia/Jakarta')->format('Y-m-d');
        $activeFilterCount = 0;
        if (($rentang ?? 'harian') !== 'harian') $activeFilterCount++;
        if (!empty($sesi_id) && $sesi_id !== 'semua') $activeFilterCount++;
        if (!empty($kamar)) $activeFilterCount++;
        if (!empty($statusAbsensi)) $activeFilterCount++;
        if (($urutan ?? 'kehadiran_desc') !== 'kehadiran_desc') $activeFilterCount++;
        if (($rentang ?? 'harian') !== 'bulanan' && !empty($tanggal) && $tanggal !== $todayDate) $activeFilterCount++;
    @endphp

    {{-- Tombol buka kembali panel filter jika ditutup (tampil default pada Rekap Sholat) --}}
    <button type="button"
            id="btnBukaPanelFilter"
            class="rp-filter-reopen-btn"
            onclick="togglePanelFilter()"
            aria-controls="panelFilterRekap"
            aria-expanded="{{ $isFilterCollapsedDefault ? 'false' : 'true' }}"
            style="{{ $isFilterCollapsedDefault ? 'display:inline-flex;' : 'display:none;' }}">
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
            <span class="rp-filter-count-pill">{{ $activeFilterCount }}</span>
        @endif
    </button>

    {{-- 1. PANEL FILTER REKAP PRESENSI --}}
    <div class="fi-filter-card" id="panelFilterRekap" @if($isFilterCollapsedDefault) style="display:none;" @endif>
        <form action="{{ route(($routeBase ?? 'rekap.pondok') . '.index') }}" method="GET" id="formFilamentFilters">
            <input type="hidden" name="search" id="filterHiddenSearch" value="{{ $search }}">
            <input type="hidden" name="per_page" value="{{ $perPage }}">
            @if(!empty($forcedKategori))
                <input type="hidden" name="kategori" value="{{ $forcedKategori }}">
            @endif

            <div class="fi-ta-filters">
                <div class="fi-ta-filters-header" style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
                    <div style="display:flex;align-items:center;gap:8px;">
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
                        <h4 class="fi-ta-filters-heading" style="font-size:14px;font-weight:700;color:#1e293b;margin:0;">Filter Rekap Presensi</h4>
                    </div>
                    <a href="{{ route(($routeBase ?? 'rekap.pondok') . '.index') }}" class="fi-ta-filters-reset-btn" style="color:#e11d48;font-size:13px;font-weight:600;text-decoration:none;">
                        Atur ulang filter &times;
                    </a>
                </div>

                {{-- Baris 1: Periode, Sesi/Waktu, Tanggal, Asrama/Kamar --}}
                <div class="fi-ta-filters-grid">
                    {{-- Periode --}}
                    <div class="fi-filter-item">
                        <label class="fi-filter-label">Periode</label>
                        <select name="rentang" class="fi-select" onchange="this.form.submit()">
                            <option value="harian" {{ $rentang === 'harian' ? 'selected' : '' }}>Harian</option>
                            <option value="mingguan" {{ $rentang === 'mingguan' ? 'selected' : '' }}>Mingguan</option>
                            <option value="bulanan" {{ $rentang === 'bulanan' ? 'selected' : '' }}>Bulanan</option>
                        </select>
                    </div>

                    {{-- Sesi / Waktu --}}
                    <div class="fi-filter-item">
                        <label class="fi-filter-label">Sesi / Waktu</label>
                        <select name="sesi_id" class="fi-select" onchange="this.form.submit()">
                            @foreach($sesiOptions as $sId => $sLabel)
                                <option value="{{ $sId }}" {{ (string) $sesi_id === (string) $sId ? 'selected' : '' }}>{{ $sLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Tanggal / Bulan --}}
                    <div class="fi-filter-item">
                        @if($rentang !== 'bulanan')
                            <label class="fi-filter-label">Tanggal</label>
                            <input type="date" name="tanggal" value="{{ $tanggal }}" class="fi-input" onchange="this.form.submit()">
                        @else
                            <label class="fi-filter-label">Bulan &amp; Tahun</label>
                            <div style="display:flex;gap:6px;">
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

                    {{-- Asrama / Kamar --}}
                    <div class="fi-filter-item">
                        <label class="fi-filter-label">Asrama / Kamar</label>
                        <select name="kamar" class="fi-select" onchange="this.form.submit()">
                            <option value="">Semua Kamar</option>
                            @foreach($kamarList as $kmr)
                                <option value="{{ $kmr }}" {{ $kamar === $kmr ? 'selected' : '' }}>{{ $kmr }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Baris 2: Status Absensi Sesi & Urutan --}}
                <div class="rp-filter-row2">
                    <div class="fi-filter-item">
                        <label class="fi-filter-label">Status Absensi Sesi</label>
                        @if($sesi_id === 'semua' || empty($sesi_id))
                            <div class="rp-filter-lock-box">
                                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                </svg>
                                <span>Filter "Belum Absen" aktif setelah Anda memilih salah satu Sesi / Waktu di atas</span>
                            </div>
                        @else
                            <select name="status_absensi" class="fi-select" onchange="this.form.submit()">
                                <option value="">Semua Status</option>
                                <option value="hadir" {{ ($statusAbsensi ?? '') === 'hadir' ? 'selected' : '' }}>Hadir</option>
                                <option value="terlambat" {{ ($statusAbsensi ?? '') === 'terlambat' ? 'selected' : '' }}>Terlambat</option>
                                <option value="izin" {{ ($statusAbsensi ?? '') === 'izin' ? 'selected' : '' }}>Izin / Sakit</option>
                                <option value="alpa" {{ ($statusAbsensi ?? '') === 'alpa' ? 'selected' : '' }}>Alfa</option>
                                <option value="belum_absen" {{ ($statusAbsensi ?? '') === 'belum_absen' ? 'selected' : '' }}>Belum Absen</option>
                            </select>
                        @endif
                    </div>

                    <div class="fi-filter-item">
                        <label class="fi-filter-label">Urutan</label>
                        <select name="urutan" class="fi-select" onchange="this.form.submit()">
                            <option value="kehadiran_desc" {{ ($urutan ?? 'kehadiran_desc') === 'kehadiran_desc' ? 'selected' : '' }}>Kehadiran Tertinggi ke Terendah</option>
                            <option value="kehadiran_asc" {{ ($urutan ?? '') === 'kehadiran_asc' ? 'selected' : '' }}>Kehadiran Terendah ke Tertinggi</option>
                            <option value="alfa_desc" {{ ($urutan ?? '') === 'alfa_desc' ? 'selected' : '' }}>Alfa Terbanyak</option>
                            <option value="nama_asc" {{ ($urutan ?? '') === 'nama_asc' ? 'selected' : '' }}>Nama Santri (A-Z)</option>
                        </select>
                    </div>
                </div>

                {{-- Baris 3: Tombol Terapkan & Tutup Panel --}}
                <div class="rp-filter-actions-bar">
                    <button type="submit" class="fi-btn-primary" style="background:#2563eb;padding:0 22px;">
                        Terapkan Filter
                    </button>
                    <button type="button" onclick="togglePanelFilter()" class="rp-filter-close-btn">
                        Tutup Panel Filter &times;
                    </button>
                </div>
            </div>
        </form>
    </div>

    {{-- 2. FILAMENT TABLE CONTAINER (Desktop & Mobile Flutter Horizontal Style) --}}
    <div class="fi-ta-ctn no-flutter-mobile" data-no-flutter-mobile="true">

        {{-- TOOLBAR SEARCH & ACTIONS --}}
        <div class="fi-ta-toolbar">
            <div class="fi-ta-title-wrap">
                <h3 class="fi-ta-title">{{ $tableTitle ?? 'Data Presensi Pondok' }}</h3>
                <span class="fi-ta-badge" id="rpSantriCountBadge">{{ $stats['total_target'] }} Santri</span>
            </div>

            <div class="fi-ta-actions">
                {{-- Live Search --}}
                <div class="fi-ta-search-wrap">
                    <button type="button" class="fi-ta-search-btn" id="btnExecuteSearch" title="Cari Santri">
                        <svg class="fi-ta-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                    </button>
                    <input type="text"
                           id="filamentLiveSearch"
                           value="{{ $search }}"
                           placeholder="Cari nama atau NISN..."
                           class="fi-ta-search-input"
                           autocomplete="off">
                    <button type="button" id="btnSearchClear" class="fi-ta-search-clear" title="Hapus pencarian" style="{{ empty($search) ? 'display:none;' : 'display:flex;' }}">
                        <svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="18" y1="6" x2="6" y2="18"></line>
                            <line x1="6" y1="6" x2="18" y2="18"></line>
                        </svg>
                    </button>
                </div>

                {{-- Refresh Button --}}
                <a href="{{ route(($routeBase ?? 'rekap.pondok') . '.index') }}" class="fi-btn-icon" title="Reset / Reload">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px;">
                        <polyline points="23 4 23 10 17 10"></polyline>
                        <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path>
                    </svg>
                </a>

                {{-- Tombol Laporan WhatsApp --}}
                <button type="button" class="fi-btn-wa" onclick="openWaModal()" title="Buka &amp; Salin Format Laporan WhatsApp">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor">
                        <path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0 0 12.04 2m.01 1.67c2.2 0 4.26.86 5.82 2.41 1.56 1.56 2.41 3.63 2.41 5.83s-.85 4.27-2.41 5.83c-1.55 1.55-3.62 2.41-5.82 2.41-1.5 0-2.97-.39-4.27-1.13l-.3-.17-3.17.83.85-3.09-.2-.31c-.81-1.33-1.25-2.88-1.25-4.47 0-2.2 0.86-4.27 2.42-5.83 1.56-1.55 3.63-2.41 5.82-2.41m-2.64 5.34c-.16 0-.39.06-.6.28-.2.22-.79.77-.79 1.88s.81 2.18.92 2.33c.12.16 1.57 2.4 3.82 3.37.53.23.95.37 1.28.47.54.17 1.03.15 1.42.09.43-.06 1.33-.54 1.52-1.07.19-.52.19-.97.13-1.07-.06-.09-.22-.16-.47-.28-.25-.12-1.47-.72-1.7-.81-.23-.08-.39-.12-.56.12-.17.25-.65.81-.8 1-.15.19-.3.21-.55.09-.25-.12-1.07-.39-2.04-1.25-.75-.67-1.26-1.5-1.41-1.75-.15-.25-.02-.39.11-.51.11-.11.25-.28.37-.42.12-.15.16-.25.25-.42.08-.16.04-.31-.02-.43s-.56-1.36-.77-1.86c-.2-.48-.41-.42-.56-.43h-.48z"/>
                    </svg>
                    <span>Laporan WhatsApp</span>
                </button>

                {{-- Unduh Rekap Excel / CSV --}}
                <a href="{{ route(($routeBase ?? 'rekap.pondok') . '.export', array_merge(request()->query(), ['format' => 'excel'])) }}"
                   id="btnUnduhRekap"
                   class="fi-btn-secondary"
                   title="Unduh Rekap Excel / CSV">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px;">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                        <polyline points="7 10 12 15 17 10"></polyline>
                        <line x1="12" y1="15" x2="12" y2="3"></line>
                    </svg>
                    <span>Unduh Rekap</span>
                </a>

                {{-- Cetak / PDF --}}
                <a href="{{ route(($routeBase ?? 'rekap.pondok') . '.export', array_merge(request()->query(), ['format' => 'pdf'])) }}"
                   id="btnCetakPdf"
                   target="_blank"
                   class="fi-btn-secondary"
                   title="Cetak Laporan / Simpan PDF">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px;">
                        <polyline points="6 9 6 2 18 2 18 9"></polyline>
                        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                        <rect x="6" y="14" width="12" height="8"></rect>
                    </svg>
                    <span>Cetak PDF</span>
                </a>
            </div>
        </div>

        {{-- Petunjuk klik nama pada mobile --}}
        <div class="rp-mobile-tap-hint">
            <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="#2563eb" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="16" x2="12" y2="12"></line>
                <line x1="12" y1="8" x2="12.01" y2="8"></line>
            </svg>
            <span>Ketuk nama santri untuk melihat &amp; ubah detail kehadiran</span>
        </div>

        {{-- FILAMENT TABLE (Desktop: Nama, Hadir, Telat, Izin, Alfa, Aksi | Mobile Flutter: Nama, Hadir, Telat, Izin, Alfa tanpa Aksi) --}}
        <div class="rp-table-wrap" style="overflow-x:auto;">
            <table class="fi-table no-flutter-mobile" id="tablePresensiPondokFilament" data-no-flutter-mobile="true">
                <thead>
                    <tr>
                        <th style="width:36%;">Nama</th>
                        <th class="rp-col-num" style="text-align:center;width:12%;">Hadir</th>
                        <th class="rp-col-num" style="text-align:center;width:12%;">Telat</th>
                        <th class="rp-col-num" style="text-align:center;width:12%;">Izin</th>
                        <th class="rp-col-num rp-col-alfa" style="text-align:center;width:12%;">Alfa</th>
                        <th class="rp-col-aksi" style="text-align:center;width:16%;">Aksi</th>
                    </tr>
                </thead>
                <tbody id="rpTableBody">
                    @forelse($paginatedRows as $row)
                    @php
                        $izinTotal = (int) $row['total_i'] + (int) $row['total_s'];
                    @endphp
                    <tr class="fi-row-santri js-trigger-detail"
                        data-siswa-id="{{ $row['siswa_id'] }}"
                        data-search="{{ mb_strtolower($row['nama_lengkap'] . ' ' . $row['nisn'] . ' ' . $row['kamar'] . ' ' . $row['kelas']) }}">
                        {{-- Nama Santri Clickable (Memicu Modal Pop-up Rincian) --}}
                        <td>
                            <a href="javascript:void(0)"
                               class="fi-nama-link js-trigger-detail"
                               data-siswa-id="{{ $row['siswa_id'] }}">
                                {{ $row['nama_lengkap'] }}
                            </a>
                        </td>

                        {{-- Hadir --}}
                        <td class="rp-col-num" style="text-align:center;">
                            <span id="colHadir-{{ $row['siswa_id'] }}"
                                  class="rp-num-val num-h {{ (int) $row['total_h'] === 0 ? 'is-zero' : '' }}"
                                  style="color:#15803d;">{{ $row['total_h'] }}</span>
                        </td>

                        {{-- Telat --}}
                        <td class="rp-col-num" style="text-align:center;">
                            <span id="colTelat-{{ $row['siswa_id'] }}"
                                  class="rp-num-val num-t {{ (int) $row['total_t'] === 0 ? 'is-zero' : '' }}"
                                  style="color:#b45309;">{{ $row['total_t'] }}</span>
                        </td>

                        {{-- Izin (Izin + Sakit) --}}
                        <td class="rp-col-num" style="text-align:center;">
                            <span id="colIzin-{{ $row['siswa_id'] }}"
                                  class="rp-num-val num-i {{ $izinTotal === 0 ? 'is-zero' : '' }}"
                                  style="color:#4338ca;">{{ $izinTotal }}</span>
                        </td>

                        {{-- Alfa --}}
                        <td class="rp-col-num rp-col-alfa" style="text-align:center;">
                            <span id="colAlfa-{{ $row['siswa_id'] }}"
                                  class="rp-num-val num-a {{ (int) $row['total_a'] === 0 ? 'is-zero' : '' }}"
                                  style="color:#dc2626;">{{ $row['total_a'] }}</span>
                        </td>

                        {{-- Aksi (Desktop saja; di mobile dihilangkan dan cukup klik nama) --}}
                        <td class="rp-col-aksi" style="text-align:center;">
                            <button type="button"
                                    class="btn-detail-pill js-trigger-detail"
                                    data-siswa-id="{{ $row['siswa_id'] }}"
                                    title="Lihat Rincian Kehadiran Siswa">
                                <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                                <span>Detail</span>
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" style="text-align:center;padding:48px 16px;color:#9ca3af;">
                            Tidak ada data presensi pondok santri yang ditemukan sesuai filter.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- FOOTER PAGINATION --}}
        <div class="fi-ta-footer">
            <div id="rpPaginationInfo">
                @php
                    $from = $paginatedRows->total() > 0 ? ($paginatedRows->currentPage() - 1) * $paginatedRows->perPage() + 1 : 0;
                    $to = min($paginatedRows->currentPage() * $paginatedRows->perPage(), $paginatedRows->total());
                @endphp
                Showing {{ $from }} to {{ $to }} of {{ $paginatedRows->total() }} results
            </div>

            <div class="rp-footer-controls" id="rpFooterControls" style="display:flex;align-items:center;gap:16px;">
                {{-- Per Page Dropdown --}}
                <div style="display:flex;align-items:center;gap:6px;">
                    <span>Per page</span>
                    <select class="fi-select"
                            style="width:auto;height:32px;padding:4px 28px 4px 8px;font-size:12.5px;"
                            onchange="changePerPage(this.value)">
                        <option value="10" {{ $perPage == 10 ? 'selected' : '' }}>10</option>
                        <option value="25" {{ $perPage == 25 ? 'selected' : '' }}>25</option>
                        <option value="50" {{ $perPage == 50 ? 'selected' : '' }}>50</option>
                        <option value="100" {{ $perPage == 100 ? 'selected' : '' }}>100</option>
                    </select>
                </div>

                {{-- Pagination Links --}}
                <div class="fi-pagination">
                    @if($paginatedRows->onFirstPage())
                        <span class="fi-page-btn" style="opacity:0.35;cursor:default;">&lt;</span>
                    @else
                        <a href="{{ $paginatedRows->previousPageUrl() }}" class="fi-page-btn">&lt;</a>
                    @endif

                    @php
                        $last = $paginatedRows->lastPage();
                        $curr = $paginatedRows->currentPage();
                        $pages = [];
                        if ($last <= 7) {
                            $pages = range(1, $last);
                        } else {
                            if ($curr <= 3) {
                                $pages = [1, 2, 3, 4, '...', $last];
                            } elseif ($curr >= $last - 2) {
                                $pages = [1, '...', $last - 3, $last - 2, $last - 1, $last];
                            } else {
                                $pages = [1, '...', $curr - 1, $curr, $curr + 1, '...', $last];
                            }
                        }
                    @endphp

                    @foreach($pages as $p)
                        @if($p === '...')
                            <span class="fi-page-ellipsis">&hellip;</span>
                        @elseif((int) $p === (int) $curr)
                            <span class="fi-page-btn active">{{ $p }}</span>
                        @else
                            <a href="{{ $paginatedRows->url($p) }}" class="fi-page-btn">{{ $p }}</a>
                        @endif
                    @endforeach

                    @if($paginatedRows->hasMorePages())
                        <a href="{{ $paginatedRows->nextPageUrl() }}" class="fi-page-btn">&gt;</a>
                    @else
                        <span class="fi-page-btn" style="opacity:0.35;cursor:default;">&gt;</span>
                    @endif
                </div>
            </div>
        </div>

    </div>

</div>

{{-- MODAL 1: RINCIAN KEHADIRAN SISWA --}}
<div id="modalRincianSiswa" class="rp-modal-backdrop" style="display:none;">
    <div class="rp-modal-dialog">
        <div class="rp-sheet-handle"></div>
        <div class="rp-modal-header">
            <div>
                <h3 class="rp-modal-title">Rincian Kehadiran Siswa</h3>
                <div class="rp-modal-sub" id="modalSubtitleText">Nama Siswa &bull; NISN: -</div>
            </div>
            <button type="button" class="rp-modal-close-btn" onclick="closeRincianModal()">&times;</button>
        </div>
        <div class="rp-modal-body">
            <div class="rp-metrics-box">
                <div class="rp-metric-item">
                    <span class="rp-metric-label">HADIR</span>
                    <span class="rp-metric-value" id="modalMetricHadir">0</span>
                </div>
                <div class="rp-metric-item">
                    <span class="rp-metric-label">TERLAMBAT</span>
                    <span class="rp-metric-value" id="modalMetricTerlambat">0</span>
                </div>
                <div class="rp-metric-item">
                    <span class="rp-metric-label">IZIN</span>
                    <span class="rp-metric-value" id="modalMetricIzin">0</span>
                </div>
                <div class="rp-metric-item">
                    <span class="rp-metric-label">SAKIT</span>
                    <span class="rp-metric-value" id="modalMetricSakit">0</span>
                </div>
                <div class="rp-metric-item">
                    <span class="rp-metric-label">ALPA</span>
                    <span class="rp-metric-value" id="modalMetricAlpa">0</span>
                </div>
            </div>

            <div class="rp-modal-table-wrap">
                <table class="rp-modal-table no-flutter-mobile" data-no-flutter-mobile="true">
                    <thead>
                        <tr>
                            <th style="width:25%;">TANGGAL</th>
                            <th style="width:25%;">MATA PELAJARAN / SESI</th>
                            <th style="width:18%;">STATUS</th>
                            <th style="width:32%;">KETERANGAN</th>
                        </tr>
                    </thead>
                    <tbody id="modalRiwayatTableBody"></tbody>
                </table>
            </div>
        </div>
        <div class="rp-modal-footer">
            <button type="button" class="rp-btn-tutup" onclick="closeRincianModal()">Tutup</button>
        </div>
    </div>
</div>

{{-- POPOVER CEPAT UBAH STATUS KEHADIRAN --}}
<div id="popoverStatusPresensi" class="rp-status-popover" style="display:none;">
    <div class="rp-status-popover-title">UBAH STATUS KEHADIRAN:</div>
    <button type="button" class="rp-status-option" data-status="hadir" onclick="selectQuickStatus('hadir')">
        <span class="rp-status-dot" style="background:#22c55e;"></span>
        <span style="font-weight:600;color:#15803d;">HADIR</span>
        <span style="font-size:11px;color:#6b7280;margin-left:auto;">(Tepat Waktu)</span>
    </button>
    <button type="button" class="rp-status-option" data-status="terlambat" onclick="selectQuickStatus('terlambat')">
        <span class="rp-status-dot" style="background:#f59e0b;"></span>
        <span style="font-weight:600;color:#b45309;">TERLAMBAT</span>
        <span style="font-size:11px;color:#6b7280;margin-left:auto;">(Lewat Toleransi)</span>
    </button>
    <button type="button" class="rp-status-option" data-status="izin" onclick="selectQuickStatus('izin')">
        <span class="rp-status-dot" style="background:#3b82f6;"></span>
        <span style="font-weight:600;color:#1d4ed8;">IZIN</span>
        <span style="font-size:11px;color:#6b7280;margin-left:auto;">(Izin Manual)</span>
    </button>
    <button type="button" class="rp-status-option" data-status="sakit" onclick="selectQuickStatus('sakit')">
        <span class="rp-status-dot" style="background:#a855f7;"></span>
        <span style="font-weight:600;color:#7e22ce;">SAKIT</span>
        <span style="font-size:11px;color:#6b7280;margin-left:auto;">(Sakit/Rawat)</span>
    </button>
    <button type="button" class="rp-status-option" data-status="haid" onclick="selectQuickStatus('haid')">
        <span class="rp-status-dot" style="background:#db2777;"></span>
        <span style="font-weight:600;color:#db2777;">HAID</span>
        <span style="font-size:11px;color:#6b7280;margin-left:auto;">(Udzur Sholat)</span>
    </button>
    <button type="button" class="rp-status-option" data-status="alpa" onclick="selectQuickStatus('alpa')">
        <span class="rp-status-dot" style="background:#ef4444;"></span>
        <span style="font-weight:600;color:#dc2626;">ALPA</span>
        <span style="font-size:11px;color:#6b7280;margin-left:auto;">(Tidak Hadir)</span>
    </button>
</div>

{{-- TOAST NOTIFIKASI HASIL UBAH STATUS --}}
<div id="toastStatusPresensi" class="rp-toast-notification" style="display:none;"></div>

{{-- MODAL 2: LAPORAN WHATSAPP (FORMAT BERSIH SESUAI STANDAR) --}}
<div id="modalLaporanWA" class="rp-modal-backdrop" style="display:none;">
    <div class="rp-modal-dialog">
        <div class="rp-sheet-handle"></div>
        <div class="rp-modal-header">
            <div>
                <h3 class="rp-modal-title" style="display:flex;align-items:center;gap:8px;">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" style="color:#16a34a;">
                        <path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0 0 12.04 2m.01 1.67c2.2 0 4.26.86 5.82 2.41 1.56 1.56 2.41 3.63 2.41 5.83s-.85 4.27-2.41 5.83c-1.55 1.55-3.62 2.41-5.82 2.41-1.5 0-2.97-.39-4.27-1.13l-.3-.17-3.17.83.85-3.09-.2-.31c-.81-1.33-1.25-2.88-1.25-4.47 0-2.2 0.86-4.27 2.42-5.83 1.56-1.55 3.63-2.41 5.82-2.41m-2.64 5.34c-.16 0-.39.06-.6.28-.2.22-.79.77-.79 1.88s.81 2.18.92 2.33c.12.16 1.57 2.4 3.82 3.37.53.23.95.37 1.28.47.54.17 1.03.15 1.42.09.43-.06 1.33-.54 1.52-1.07.19-.52.19-.97.13-1.07-.06-.09-.22-.16-.47-.28-.25-.12-1.47-.72-1.7-.81-.23-.08-.39-.12-.56.12-.17.25-.65.81-.8 1-.15.19-.3.21-.55.09-.25-.12-1.07-.39-2.04-1.25-.75-.67-1.26-1.5-1.41-1.75-.15-.25-.02-.39.11-.51.11-.11.25-.28.37-.42.12-.15.16-.25.25-.42.08-.16.04-.31-.02-.43s-.56-1.36-.77-1.86c-.2-.48-.41-.42-.56-.43h-.48z"/>
                    </svg>
                    Laporan WhatsApp Presensi
                </h3>
            </div>
            <button type="button" class="rp-modal-close-btn" onclick="closeWaModal()">&times;</button>
        </div>
        <div class="rp-modal-body">
            <div class="rp-wa-filters-grid">
                {{-- Dropdown Jenjang --}}
                <div class="fi-filter-item">
                    <label class="fi-filter-label">Jenjang</label>
                    <select id="waJenjangSelect" class="fi-select" onchange="renderWaReportPreview()">
                        <option value="semua">Semua Jenjang</option>
                        <option value="smp" {{ strtolower($jenjang ?? '') === 'smp' ? 'selected' : '' }}>SMP</option>
                        <option value="sma" {{ strtolower($jenjang ?? '') === 'sma' ? 'selected' : '' }}>SMA</option>
                        <option value="reguler" {{ strtolower($jenjang ?? '') === 'reguler' ? 'selected' : '' }}>Reguler</option>
                    </select>
                </div>

                {{-- Dropdown Kamar --}}
                <div class="fi-filter-item">
                    <label class="fi-filter-label">Kamar</label>
                    <select id="waKamarSelect" class="fi-select" onchange="renderWaReportPreview()">
                        <option value="semua">Semua Kamar</option>
                        @foreach($kamarList as $kmr)
                            <option value="{{ $kmr }}" {{ ($kamar ?? '') === $kmr ? 'selected' : '' }}>{{ $kmr }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Dropdown Sesi (Default: Semua Sesi Sholat 5 Waktu) --}}
                <div class="fi-filter-item">
                    <label class="fi-filter-label">Sesi</label>
                    <select id="waSessionSelect" class="fi-select" onchange="renderWaReportPreview()">
                        @foreach($waSessions as $sKey => $sMeta)
                            <option value="{{ $sKey }}" {{ $sKey === $waPrimarySlot ? 'selected' : '' }}>
                                {{ $sMeta['label'] }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Textarea Pratinjau Teks WhatsApp --}}
            <div>
                <label class="fi-filter-label" style="margin-bottom:6px;display:block;">Teks Pesan WhatsApp:</label>
                <textarea id="waMessageTextarea" class="rp-wa-textarea" spellcheck="false">{{ $waText }}</textarea>
            </div>

            <div id="waCopyNotification" style="display:none;padding:8px 12px;background:#dcfce7;color:#15803d;border:1px solid #86efac;border-radius:8px;font-size:12.5px;font-weight:600;text-align:center;">
                Format WhatsApp berhasil disalin ke clipboard! Siap dipaste ke grup WhatsApp.
            </div>
        </div>
        <div class="rp-modal-footer">
            <button type="button" class="rp-btn-tutup" onclick="closeWaModal()">Tutup</button>
            <button type="button" class="fi-btn-secondary" onclick="openWhatsAppWeb()" title="Buka WhatsApp Web di tab baru">
                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
                    <polyline points="15 3 21 3 21 9"></polyline>
                    <line x1="10" y1="14" x2="21" y2="3"></line>
                </svg>
                <span>Buka WhatsApp Web</span>
            </button>
            <button type="button" class="fi-btn-wa" id="btnSalinWa" onclick="copyWaText()">
                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                    <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                </svg>
                <span id="btnSalinWaText">Salin Format WA</span>
            </button>
        </div>
    </div>
</div>

@php
    $santriMap = collect($rows)->keyBy('siswa_id')->map(function ($item) {
        return [
            'siswa_id'        => $item['siswa_id'],
            'nama'            => $item['nama_lengkap'],
            'nama_bersih'     => $item['nama_bersih'] ?? \App\Http\Controllers\RekapPondokController::cleanStudentName($item['nama_lengkap']),
            'nisn'            => $item['nisn'],
            'kamar'           => $item['kamar'],
            'kelas'           => $item['kelas'],
            'jenjang'         => $item['jenjang'],
            'hadir'           => $item['total_h'],
            'terlambat'       => $item['total_t'],
            'izin'            => $item['total_i'],
            'sakit'           => $item['total_s'],
            'alpa'            => $item['total_a'],
            'riwayat'         => $item['riwayat'],
            'status_per_sesi' => $item['status_per_sesi'] ?? [],
        ];
    });
@endphp

<script>
    window.REKAP_PONDOK_DATA = {!! json_encode($santriMap, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!};
    window.REKAP_PONDOK_ORDER = {!! json_encode(collect($rows)->pluck('siswa_id')->values()->all()) !!};
    window.REKAP_PAGE_ORDER = {!! json_encode(collect($paginatedRows->items())->pluck('siswa_id')->values()->all()) !!};
    window.REKAP_INITIAL_SEARCH = {!! json_encode((string) $search) !!};
    window.REKAP_PER_PAGE = {{ (int) $perPage }};
    window.REKAP_SHOLAT_DATA = window.REKAP_PONDOK_DATA; // Kompatibilitas alias
    window.WA_SESSIONS_DATA = {!! json_encode($waSessions, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!};
    window.WA_DATE_FORMATTED = {!! json_encode($waDateFormatted) !!};

    function changePerPage(val) {
        var url = new URL(window.location.href);
        url.searchParams.set('per_page', val);
        url.searchParams.set('page', 1);
        window.location.href = url.toString();
    }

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

    // Modal 1: Rincian Kehadiran Siswa
    function showRincianSantri(id) {
        if (!window.REKAP_PONDOK_DATA) return;
        var data = window.REKAP_PONDOK_DATA[id] || window.REKAP_PONDOK_DATA[String(id)];
        if (!data) {
            console.warn('Data santri tidak ditemukan untuk ID:', id);
            return;
        }
        openRincianModal(data);
    }

    function openRincianModal(data) {
        var modal = document.getElementById('modalRincianSiswa');
        if (!modal) return;

        var elSub = document.getElementById('modalSubtitleText');
        if (elSub) elSub.textContent = (data.nama || '-') + ' • NISN: ' + (data.nisn || '-');
        var elH = document.getElementById('modalMetricHadir');
        if (elH) elH.textContent = data.hadir || 0;
        var elT = document.getElementById('modalMetricTerlambat');
        if (elT) elT.textContent = data.terlambat || 0;
        var elI = document.getElementById('modalMetricIzin');
        if (elI) elI.textContent = data.izin || 0;
        var elS = document.getElementById('modalMetricSakit');
        if (elS) elS.textContent = data.sakit || 0;
        var elA = document.getElementById('modalMetricAlpa');
        if (elA) elA.textContent = data.alpa || 0;

        var tbody = document.getElementById('modalRiwayatTableBody');
        if (tbody) {
            tbody.innerHTML = '';
            var riwayat = data.riwayat || [];
            if (riwayat.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;padding:18px;color:#9ca3af;">Tidak ada data riwayat presensi sesi.</td></tr>';
            } else {
                riwayat.forEach(function (item) {
                    var tr = document.createElement('tr');
                    var siswaId = item.siswa_id || data.siswa_id;
                    var slotKey = item.slot_key || '';
                    var tanggal = item.tanggal || '';
                    var status = item.status || 'ALPA';
                    var badge = item.badge || 'status-badge-alpa';
                    var keterangan = item.keterangan || '-';

                    tr.innerHTML = '<td>' + tanggal + '</td>' +
                                   '<td><strong style="color:#111827;">' + (item.sesi || '-') + '</strong></td>' +
                                   '<td>' +
                                       '<button type="button" class="rp-badge-status rp-badge-clickable ' + badge + '" ' +
                                               'onclick="toggleStatusPopover(this, event, ' + siswaId + ', \'' + slotKey + '\', \'' + tanggal + '\', \'' + status + '\')" ' +
                                               'title="Klik untuk mengubah status kehadiran">' +
                                           '<span>' + status + '</span>' +
                                           '<svg viewBox="0 0 20 20" fill="currentColor" style="width:11px;height:11px;margin-left:3px;opacity:0.75;"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>' +
                                       '</button>' +
                                   '</td>' +
                                   '<td class="js-col-keterangan" style="color:#6b7280;font-size:12px;">' + keterangan + '</td>';
                    tbody.appendChild(tr);
                });
            }
        }

        modal.style.setProperty('display', 'flex', 'important');
        document.body.style.overflow = 'hidden';
    }

    function closeRincianModal() {
        var popover = document.getElementById('popoverStatusPresensi');
        if (popover) popover.style.display = 'none';
        currentTargetContext = null;

        var modal = document.getElementById('modalRincianSiswa');
        if (modal) {
            modal.style.setProperty('display', 'none', 'important');
            document.body.style.overflow = '';
        }
    }

    // Modal 2: Laporan WhatsApp
    function openWaModal() {
        var modal = document.getElementById('modalLaporanWA');
        if (!modal) return;
        modal.style.setProperty('display', 'flex', 'important');
        document.body.style.overflow = 'hidden';

        var notif = document.getElementById('waCopyNotification');
        if (notif) notif.style.display = 'none';

        var btnText = document.getElementById('btnSalinWaText');
        if (btnText) btnText.textContent = 'Salin Format WA';

        // Segarkan pratinjau teks WA sesuai filter aktif
        renderWaReportPreview();
    }

    function closeWaModal() {
        var modal = document.getElementById('modalLaporanWA');
        if (modal) {
            modal.style.setProperty('display', 'none', 'important');
            document.body.style.overflow = '';
        }
    }

    function renderWaReportPreview() {
        var jenjangEl = document.getElementById('waJenjangSelect');
        var kelasEl = document.getElementById('waKelasSelect');
        var kamarEl = document.getElementById('waKamarSelect');
        var sessionEl = document.getElementById('waSessionSelect');
        var textarea = document.getElementById('waMessageTextarea');
        if (!textarea) return;

        var selJenjang = jenjangEl ? (jenjangEl.value || 'semua').toLowerCase() : 'semua';
        var selKamar = kamarEl ? (kamarEl.value || 'semua').trim() : 'semua';
        var selSession = sessionEl ? sessionEl.value : 'semua';

        var sessionMeta = (window.WA_SESSIONS_DATA && window.WA_SESSIONS_DATA[selSession]) ? window.WA_SESSIONS_DATA[selSession] : {};
        var sessionLabel = (selSession === 'semua') ? 'Semua Sesi (5 Waktu)' : (sessionMeta.label || selSession.toUpperCase());
        var headerKegiatan = sessionMeta.header_kegiatan || 'SHOLAT';
        var headerWaktuLabel = (headerKegiatan === 'PENGAJIAN') ? 'Waktu Pengajian' : 'Waktu Sholat';

        // Filter santri berdasarkan Jenjang & Kamar
        var matchedStudents = [];
        var allSantri = Object.values(window.REKAP_PONDOK_DATA || {});

        allSantri.forEach(function (s) {
            // Filter Jenjang
            if (selJenjang !== 'semua' && selJenjang !== '') {
                var j = (s.jenjang || '').toLowerCase();
                var kmr = (s.kamar || '').toLowerCase();
                if (selJenjang === 'smp' && j.indexOf('smp') === -1) {
                    return;
                }
                if (selJenjang === 'sma' && j.indexOf('sma') === -1) {
                    return;
                }
                if (selJenjang === 'reguler') {
                    var isReg = j.indexOf('reguler') !== -1 || kmr.indexOf('reguler') !== -1 || (j.indexOf('smp') === -1 && j.indexOf('sma') === -1);
                    if (!isReg) return;
                }
            }

            // Filter Kamar
            if (selKamar !== 'semua' && selKamar !== '') {
                var k = (s.kamar || '').toLowerCase();
                var cleanK = k.replace(/^kamar\s+/i, '').trim();
                var cleanSel = selKamar.toLowerCase().replace(/^kamar\s+/i, '').trim();
                if (cleanK !== cleanSel && k.indexOf(selKamar.toLowerCase()) === -1 && selKamar.toLowerCase().indexOf(k) === -1 && cleanK.indexOf(cleanSel) === -1 && cleanSel.indexOf(cleanK) === -1) {
                    return;
                }
            }

            matchedStudents.push(s);
        });

        // Tentukan Sasaran Header
        var sasaran = 'SEMUA SANTRI';
        if (selJenjang !== 'semua' && selKamar !== 'semua' && selKamar !== '') {
            sasaran = selJenjang.toUpperCase() + ' - KAMAR ' + selKamar.toUpperCase();
        } else if (selJenjang !== 'semua') {
            sasaran = selJenjang.toUpperCase();
        } else if (selKamar !== 'semua' && selKamar !== '') {
            sasaran = 'KAMAR ' + selKamar.toUpperCase();
        }

        var dateLine = window.WA_DATE_FORMATTED ? (window.WA_DATE_FORMATTED + "\n\n") : '';
        var header = "📅 *LAPORAN ABSENSI " + headerKegiatan + " SISWA KELAS " + sasaran + "*\n" +
                     dateLine +
                     "*" + headerWaktuLabel + ":* " + sessionLabel + "\n\n" +
                     "*Daftar Kehadiran Siswa:*";

        var lines = [];
        var hadirCount = 0;
        var izinTerlambatCount = 0;
        var alpaCount = 0;

        var isSemua = (selSession === 'semua');
        var slots = ['subuh', 'dzuhur', 'ashar', 'maghrib', 'isya'];
        var slotNames = {
            'subuh': 'subuh',
            'dzuhur': 'dzuhur',
            'ashar': 'asar',
            'asar': 'asar',
            'maghrib': 'maghrib',
            'isya': 'isya'
        };

        matchedStudents.forEach(function (s, idx) {
            var cleanName = s.nama_bersih || s.nama || '';

            if (isSemua) {
                // Sesi Secara Default Semua: 5x absen hadir maka 5 icon centang
                var emojis = [];
                var ketNotes = [];
                slots.forEach(function (slotKey) {
                    var sName = slotNames[slotKey] || slotKey;
                    var stObj = (s.status_per_sesi && s.status_per_sesi[slotKey]) ? s.status_per_sesi[slotKey] : null;
                    if (stObj) {
                        var st = stObj.status;
                        if (st === 'hadir') {
                            emojis.push('✅');
                            hadirCount++;
                        } else if (st === 'terlambat') {
                            emojis.push('⚠️');
                            ketNotes.push('telat - ' + sName);
                            izinTerlambatCount++;
                        } else if (st === 'haid') {
                            emojis.push('🌸');
                            ketNotes.push('haid - ' + sName);
                            izinTerlambatCount++;
                        } else if (st === 'izin') {
                            emojis.push('✉️');
                            ketNotes.push('izin - ' + sName);
                            izinTerlambatCount++;
                        } else if (st === 'sakit') {
                            emojis.push('✉️');
                            ketNotes.push('sakit - ' + sName);
                            izinTerlambatCount++;
                        } else {
                            emojis.push('❌');
                            ketNotes.push('tidak absen - ' + sName);
                            alpaCount++;
                        }
                    } else {
                        emojis.push('❌');
                        ketNotes.push('tidak absen - ' + sName);
                        alpaCount++;
                    }
                });
                var ketStr = ketNotes.length > 0 ? ' (' + ketNotes.join(', ') + ')' : '';
                lines.push((idx + 1) + '. ' + cleanName + ' ' + emojis.join(' ') + ketStr);
            } else {
                // Sesi Spesifik Tunggal
                var sesiStatus = (s.status_per_sesi && s.status_per_sesi[selSession]) ? s.status_per_sesi[selSession] : null;
                var tag = '❌ - ALPA';
                if (sesiStatus) {
                    tag = sesiStatus.wa_emoji || '❌ - ALPA';
                    var st = sesiStatus.status;
                    if (st === 'hadir') {
                        hadirCount++;
                    } else if (st === 'terlambat' || st === 'izin' || st === 'sakit' || st === 'haid') {
                        izinTerlambatCount++;
                    } else {
                        alpaCount++;
                    }
                } else {
                    alpaCount++;
                }
                lines.push((idx + 1) + '. ' + cleanName + ' ' + tag);
            }
        });

        var body = lines.length > 0 ? lines.join("\n") : "Tidak ada siswa dalam kelompok ini.";
        var summary = "*Ringkasan Kehadiran:*\n" +
                      "• Total Santri: " + matchedStudents.length + " Siswa\n" +
                      (isSemua ?
                          ("• Total Hadir: " + hadirCount + " Siswa\n• Total Izin/Sakit/Terlambat: " + izinTerlambatCount + " Siswa\n• Total Alpha: " + alpaCount + " Siswa") :
                          ("• Hadir: " + hadirCount + " Siswa\n• Sakit/Izin/Terlambat: " + izinTerlambatCount + " Siswa\n• Alpha: " + alpaCount + " Siswa")
                      );

        textarea.value = header + "\n\n" + body + "\n\n" + summary;
    }

    // Expose fungsi ke window untuk akses instan dari event handler inline HTML
    window.openWaModal = openWaModal;
    window.closeWaModal = closeWaModal;
    window.renderWaReportPreview = renderWaReportPreview;
    window.copyWaText = copyWaText;
    window.openWhatsAppWeb = openWhatsAppWeb;

    function switchWaSession(slotKey) {
        renderWaReportPreview();
    }

    function copyWaText() {
        var textarea = document.getElementById('waMessageTextarea');
        if (!textarea) return;

        textarea.select();
        textarea.setSelectionRange(0, 99999);

        var text = textarea.value;
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(function () {
                showCopyFeedback();
            }).catch(function () {
                document.execCommand('copy');
                showCopyFeedback();
            });
        } else {
            document.execCommand('copy');
            showCopyFeedback();
        }
    }

    function showCopyFeedback() {
        var btnText = document.getElementById('btnSalinWaText');
        if (btnText) btnText.textContent = 'Tersalin! ✓';

        setTimeout(function () {
            if (btnText) btnText.textContent = 'Salin Format WA';
        }, 2000);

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
            var notif = document.getElementById('waCopyNotification');
            if (notif) notif.style.display = 'block';
        }
    }

    function openWhatsAppWeb() {
        var textarea = document.getElementById('waMessageTextarea');
        var text = textarea ? textarea.value : '';
        var url = 'https://web.whatsapp.com/send?text=' + encodeURIComponent(text);
        window.open(url, '_blank');
    }

    // Interactive Quick Status Popover Logic
    var currentTargetContext = null;

    function toggleStatusPopover(btnEl, e, siswaId, slotKey, tanggal, currentStatus) {
        if (e) {
            e.stopPropagation();
            e.preventDefault();
        }

        var popover = document.getElementById('popoverStatusPresensi');
        if (!popover) return;

        if (popover.style.display === 'block' && currentTargetContext && currentTargetContext.btnEl === btnEl) {
            popover.style.display = 'none';
            currentTargetContext = null;
            return;
        }

        currentTargetContext = {
            btnEl: btnEl,
            siswaId: siswaId,
            slotKey: slotKey,
            tanggal: tanggal,
            currentStatus: currentStatus,
            rowEl: btnEl.closest('tr')
        };

        var rect = btnEl.getBoundingClientRect();
        var popLeft = rect.left;
        var popTop = rect.bottom + 6;

        if (popLeft + 220 > window.innerWidth) {
            popLeft = window.innerWidth - 230;
        }
        if (popTop + 220 > window.innerHeight) {
            popTop = Math.max(10, rect.top - 220);
        }

        popover.style.left = popLeft + 'px';
        popover.style.top = popTop + 'px';
        popover.style.display = 'block';
    }

    function selectQuickStatus(newStatus) {
        var popover = document.getElementById('popoverStatusPresensi');
        if (popover) popover.style.display = 'none';

        if (!currentTargetContext) return;
        var ctx = currentTargetContext;
        currentTargetContext = null;

        var btnEl = ctx.btnEl;
        var siswaId = ctx.siswaId;
        var slotKey = ctx.slotKey;
        var tanggal = ctx.tanggal;
        var rowEl = ctx.rowEl;

        var origHtml = btnEl.innerHTML;
        btnEl.innerHTML = '<span style="opacity:0.8;">Simpan...</span>';
        btnEl.disabled = true;

        fetch('{{ route('rekap.pondok.update-status') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                siswa_id: siswaId,
                tanggal: tanggal,
                slot_key: slotKey,
                status: newStatus
            })
        })
        .then(function (res) {
            return res.json().then(function (json) {
                return { ok: res.ok, data: json };
            });
        })
        .then(function (result) {
            btnEl.disabled = false;
            if (!result.ok || !result.data.success) {
                btnEl.innerHTML = origHtml;
                alert('Gagal mengubah status: ' + ((result.data && result.data.message) || 'Terjadi kesalahan sistem'));
                return;
            }

            var itemData = result.data.data;

            // 1. Update button status badge & text
            btnEl.className = 'rp-badge-status rp-badge-clickable ' + itemData.badge;
            btnEl.innerHTML = '<span>' + itemData.status + '</span><svg viewBox="0 0 20 20" fill="currentColor" style="width:11px;height:11px;margin-left:3px;opacity:0.75;"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>';

            // 2. Update kolom keterangan
            if (rowEl) {
                var ketCell = rowEl.querySelector('.js-col-keterangan');
                if (ketCell) ketCell.textContent = itemData.keterangan;
            }

            // 3. Update window.REKAP_PONDOK_DATA cache
            if (window.REKAP_PONDOK_DATA && window.REKAP_PONDOK_DATA[siswaId]) {
                var sData = window.REKAP_PONDOK_DATA[siswaId];

                if (sData.riwayat) {
                    sData.riwayat.forEach(function (r) {
                        if (r.slot_key === slotKey && r.tanggal === tanggal) {
                            r.status = itemData.status;
                            r.badge = itemData.badge;
                            r.keterangan = itemData.keterangan;
                        }
                    });
                }

                if (!sData.status_per_sesi) sData.status_per_sesi = {};
                sData.status_per_sesi[slotKey] = {
                    status: itemData.status_raw,
                    jam: (itemData.status_raw === 'hadir' || itemData.status_raw === 'terlambat') ? 'Manual' : '-',
                    wa_emoji: itemData.wa_emoji
                };

                // Hitung ulang rincian
                var newH = 0, newT = 0, newI = 0, newS = 0, newA = 0;
                if (sData.riwayat) {
                    sData.riwayat.forEach(function (r) {
                        var st = (r.status || '').toUpperCase();
                        if (st === 'HADIR') newH++;
                        else if (st === 'TERLAMBAT') newT++;
                        else if (st === 'IZIN' || st === 'HAID') newI++;
                        else if (st === 'SAKIT') newS++;
                        else if (st === 'ALPA') newA++;
                    });
                }
                sData.hadir = newH;
                sData.terlambat = newT;
                sData.izin = newI;
                sData.sakit = newS;
                sData.alpa = newA;

                // 4. Update metrics di modal
                var elH = document.getElementById('modalMetricHadir');
                if (elH) elH.textContent = newH;
                var elT = document.getElementById('modalMetricTerlambat');
                if (elT) elT.textContent = newT;
                var elI = document.getElementById('modalMetricIzin');
                if (elI) elI.textContent = newI;
                var elS = document.getElementById('modalMetricSakit');
                if (elS) elS.textContent = newS;
                var elA = document.getElementById('modalMetricAlpa');
                if (elA) elA.textContent = newA;

                // 5. Update baris di tabel latar belakang (+ sinkronkan gaya pill Flutter is-zero)
                var colH = document.getElementById('colHadir-' + siswaId);
                if (colH) {
                    colH.textContent = newH;
                    colH.classList.toggle('is-zero', newH === 0);
                }
                var colT = document.getElementById('colTelat-' + siswaId);
                if (colT) {
                    colT.textContent = newT;
                    colT.classList.toggle('is-zero', newT === 0);
                }
                var colI = document.getElementById('colIzin-' + siswaId);
                if (colI) {
                    var totalIzin = newI + newS;
                    colI.textContent = totalIzin;
                    colI.classList.toggle('is-zero', totalIzin === 0);
                }
                var colA = document.getElementById('colAlfa-' + siswaId);
                if (colA) {
                    colA.textContent = newA;
                    colA.classList.toggle('is-zero', newA === 0);
                }
            }

            // 6. Tampilkan toast
            showStatusToast('Status presensi berhasil diubah ke ' + itemData.status);

            // 7. Update laporan WA bila preview terbuka
            if (typeof renderWaReportPreview === 'function') {
                renderWaReportPreview();
            }
        })
        .catch(function (err) {
            btnEl.disabled = false;
            btnEl.innerHTML = origHtml;
            alert('Terjadi kesalahan koneksi saat memperbarui status.');
        });
    }

    function showStatusToast(msg) {
        var toast = document.getElementById('toastStatusPresensi');
        if (!toast) return;
        toast.textContent = msg;
        toast.style.display = 'flex';
        toast.style.opacity = '1';
        setTimeout(function () {
            toast.style.opacity = '0';
            setTimeout(function () {
                toast.style.display = 'none';
            }, 300);
        }, 2500);
    }

    // Expose fungsi ke window
    window.toggleStatusPopover = toggleStatusPopover;
    window.selectQuickStatus = selectQuickStatus;
    window.showStatusToast = showStatusToast;

    // Pindahkan modals ke root <body>
    function setupModalDom() {
        var modal1 = document.getElementById('modalRincianSiswa');
        if (modal1 && modal1.parentElement !== document.body) {
            document.body.appendChild(modal1);
        }
        var modal2 = document.getElementById('modalLaporanWA');
        if (modal2 && modal2.parentElement !== document.body) {
            document.body.appendChild(modal2);
        }
        var pop = document.getElementById('popoverStatusPresensi');
        if (pop && pop.parentElement !== document.body) {
            document.body.appendChild(pop);
        }
        var toast = document.getElementById('toastStatusPresensi');
        if (toast && toast.parentElement !== document.body) {
            document.body.appendChild(toast);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', setupModalDom);
    } else {
        setupModalDom();
    }

    // Event delegation klik
    document.addEventListener('click', function (e) {
        var popover = document.getElementById('popoverStatusPresensi');
        if (popover && popover.style.display === 'block') {
            if (!popover.contains(e.target) && (!currentTargetContext || !currentTargetContext.btnEl.contains(e.target))) {
                popover.style.display = 'none';
                currentTargetContext = null;
            }
        }

        var trigger = e.target.closest('.js-trigger-detail');
        if (trigger) {
            e.preventDefault();
            var id = trigger.getAttribute('data-siswa-id');
            if (id && window.REKAP_PONDOK_DATA) {
                var d = window.REKAP_PONDOK_DATA[id] || window.REKAP_PONDOK_DATA[String(id)];
                if (d) {
                    openRincianModal(d);
                }
            }
        }

        var modal1 = document.getElementById('modalRincianSiswa');
        if (modal1 && e.target === modal1) {
            closeRincianModal();
        }

        var modal2 = document.getElementById('modalLaporanWA');
        if (modal2 && e.target === modal2) {
            closeWaModal();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            var popover = document.getElementById('popoverStatusPresensi');
            if (popover && popover.style.display === 'block') {
                popover.style.display = 'none';
                currentTargetContext = null;
            }
            closeRincianModal();
            closeWaModal();
        }
    });

    // Instant client-side live search (tanpa reload halaman & kursor tetap aktif saat mengetik)
    var searchInput = document.getElementById('filamentLiveSearch');
    var clearBtn = document.getElementById('btnSearchClear');
    var searchBtn = document.getElementById('btnExecuteSearch');
    var tableBodyEl = document.getElementById('rpTableBody');
    var countBadgeEl = document.getElementById('rpSantriCountBadge');
    var paginationInfoEl = document.getElementById('rpPaginationInfo');
    var footerControlsEl = document.getElementById('rpFooterControls');
    var hiddenSearchEl = document.getElementById('filterHiddenSearch');
    var btnUnduhRekapEl = document.getElementById('btnUnduhRekap');
    var btnCetakPdfEl = document.getElementById('btnCetakPdf');

    var initialServerSearch = (window.REKAP_INITIAL_SEARCH || '').trim().toLowerCase();
    var initialPaginationText = paginationInfoEl ? paginationInfoEl.textContent : '';
    var fullDatasetLoading = false;
    var fullDatasetLoaded = (initialServerSearch === '');

    function escapeHtmlRp(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function escapeRegexRp(str) {
        return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    }

    function highlightTextRp(text, tokens) {
        var safe = escapeHtmlRp(text);
        if (!tokens || tokens.length === 0) return safe;
        var validTokens = tokens.filter(function (t) { return t.length > 0; });
        if (validTokens.length === 0) return safe;
        try {
            var pattern = validTokens.map(escapeRegexRp).join('|');
            var regex = new RegExp('(' + pattern + ')', 'gi');
            return safe.replace(regex, '<mark class="rp-search-highlight">$1</mark>');
        } catch (e) {
            return safe;
        }
    }

    function buildSantriRowHtml(item, tokens) {
        var id = item.siswa_id;
        var hadir = Number(item.hadir || 0);
        var telat = Number(item.terlambat || 0);
        var izinTotal = Number(item.izin || 0) + Number(item.sakit || 0);
        var alfa = Number(item.alpa || 0);
        var searchHaystack = ((item.nama || '') + ' ' + (item.nisn || '') + ' ' + (item.kamar || '') + ' ' + (item.kelas || '')).toLowerCase();
        var namaHtml = highlightTextRp(item.nama || '', tokens);

        return '<tr class="fi-row-santri js-trigger-detail" data-siswa-id="' + id + '" data-search="' + escapeHtmlRp(searchHaystack) + '">' +
            '<td>' +
                '<a href="javascript:void(0)" class="fi-nama-link js-trigger-detail" data-siswa-id="' + id + '">' + namaHtml + '</a>' +
            '</td>' +
            '<td class="rp-col-num" style="text-align:center;">' +
                '<span id="colHadir-' + id + '" class="rp-num-val num-h ' + (hadir === 0 ? 'is-zero' : '') + '" style="color:#15803d;">' + hadir + '</span>' +
            '</td>' +
            '<td class="rp-col-num" style="text-align:center;">' +
                '<span id="colTelat-' + id + '" class="rp-num-val num-t ' + (telat === 0 ? 'is-zero' : '') + '" style="color:#b45309;">' + telat + '</span>' +
            '</td>' +
            '<td class="rp-col-num" style="text-align:center;">' +
                '<span id="colIzin-' + id + '" class="rp-num-val num-i ' + (izinTotal === 0 ? 'is-zero' : '') + '" style="color:#4338ca;">' + izinTotal + '</span>' +
            '</td>' +
            '<td class="rp-col-num rp-col-alfa" style="text-align:center;">' +
                '<span id="colAlfa-' + id + '" class="rp-num-val num-a ' + (alfa === 0 ? 'is-zero' : '') + '" style="color:#dc2626;">' + alfa + '</span>' +
            '</td>' +
            '<td class="rp-col-aksi" style="text-align:center;">' +
                '<button type="button" class="btn-detail-pill js-trigger-detail" data-siswa-id="' + id + '" title="Lihat Rincian Kehadiran Siswa">' +
                    '<svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
                        '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>' +
                        '<circle cx="12" cy="12" r="3"></circle>' +
                    '</svg>' +
                    '<span>Detail</span>' +
                '</button>' +
            '</td>' +
        '</tr>';
    }

    function syncSearchUrls(q) {
        if (hiddenSearchEl) {
            hiddenSearchEl.value = q;
        }
        try {
            var currUrl = new URL(window.location.href);
            if (q) {
                currUrl.searchParams.set('search', q);
                currUrl.searchParams.set('page', '1');
            } else {
                currUrl.searchParams.delete('search');
            }
            window.history.replaceState({}, '', currUrl.toString());
        } catch (e) {}

        [btnUnduhRekapEl, btnCetakPdfEl].forEach(function (linkEl) {
            if (!linkEl) return;
            try {
                var u = new URL(linkEl.href, window.location.origin);
                if (q) {
                    u.searchParams.set('search', q);
                } else {
                    u.searchParams.delete('search');
                }
                linkEl.href = u.toString();
            } catch (e) {}
        });
    }

    function updateClearBtn() {
        if (clearBtn && searchInput) {
            clearBtn.style.display = searchInput.value.trim().length > 0 ? 'flex' : 'none';
        }
    }

    function loadFullDatasetIfNeeded(callback) {
        if (fullDatasetLoaded) {
            if (callback) callback();
            return;
        }
        if (fullDatasetLoading) return;
        fullDatasetLoading = true;

        var fetchUrl = new URL(window.location.href);
        fetchUrl.searchParams.delete('search');
        fetchUrl.searchParams.delete('page');
        fetchUrl.searchParams.set('live_search_json', '1');

        fetch(fetchUrl.toString(), {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(function (res) { return res.json(); })
        .then(function (payload) {
            if (payload && payload.data && Array.isArray(payload.order)) {
                // Pertahankan perubahan status terbaru yang mungkin baru saja diedit user
                var existing = window.REKAP_PONDOK_DATA || {};
                Object.keys(payload.data).forEach(function (k) {
                    if (!existing[k]) {
                        existing[k] = payload.data[k];
                    }
                });
                window.REKAP_PONDOK_DATA = existing;
                window.REKAP_SHOLAT_DATA = existing;
                window.REKAP_PONDOK_ORDER = payload.order;
                window.REKAP_PAGE_ORDER = payload.order.slice(0, window.REKAP_PER_PAGE || 10);
                initialServerSearch = '';
                initialPaginationText = payload.order.length > 0
                    ? ('Showing 1 to ' + Math.min(window.REKAP_PAGE_ORDER.length, payload.order.length) + ' of ' + payload.order.length + ' results')
                    : 'Showing 0 to 0 of 0 results';
                fullDatasetLoaded = true;
            }
        })
        .catch(function () {})
        .finally(function () {
            fullDatasetLoading = false;
            if (callback) callback();
        });
    }

    function applyInstantSearch(rawQuery) {
        if (!tableBodyEl) return;

        var q = (rawQuery || '').trim();
        var qLower = q.toLowerCase();
        syncSearchUrls(q);

        // Jika halaman awalnya dibuka dengan ?search=ro, lalu user menghapus atau mengganti ke kata lain,
        // muat seluruh daftar santri sekali via AJAX ringan tanpa reload & tanpa hilangkan kursor
        if (!fullDatasetLoaded && (!qLower || qLower.indexOf(initialServerSearch) === -1)) {
            loadFullDatasetIfNeeded(function () {
                applyInstantSearch(searchInput ? searchInput.value : '');
            });
            return;
        }

        var allOrder = Array.isArray(window.REKAP_PONDOK_ORDER) ? window.REKAP_PONDOK_ORDER : [];
        var dataMap = window.REKAP_PONDOK_DATA || {};

        if (!qLower) {
            // Kosong -> kembalikan ke tampilan halaman aktif menggunakan data terbaru di memori
            var pageOrder = Array.isArray(window.REKAP_PAGE_ORDER) ? window.REKAP_PAGE_ORDER : allOrder.slice(0, window.REKAP_PER_PAGE || 10);
            var htmlReset = '';
            pageOrder.forEach(function (id) {
                var item = dataMap[id] || dataMap[String(id)];
                if (item) htmlReset += buildSantriRowHtml(item, []);
            });
            if (!htmlReset) {
                htmlReset = '<tr><td colspan="6" style="text-align:center;padding:48px 16px;color:#9ca3af;">Tidak ada data presensi pondok santri yang ditemukan sesuai filter.</td></tr>';
            }
            tableBodyEl.innerHTML = htmlReset;

            if (countBadgeEl) countBadgeEl.textContent = allOrder.length + ' Santri';
            if (paginationInfoEl) {
                paginationInfoEl.textContent = initialPaginationText || 'Showing 0 to 0 of 0 results';
            }
            if (footerControlsEl) footerControlsEl.style.display = 'flex';
            return;
        }

        // Filter instan seluruh santri (mendukung pencarian multi-kata)
        var tokens = qLower.split(/\s+/).filter(Boolean);
        var matchedItems = [];
        for (var i = 0; i < allOrder.length; i++) {
            var sid = allOrder[i];
            var rowItem = dataMap[sid] || dataMap[String(sid)];
            if (!rowItem) continue;
            var hay = (
                (rowItem.nama || '') + ' ' +
                (rowItem.nama_bersih || '') + ' ' +
                (rowItem.nisn || '') + ' ' +
                (rowItem.kamar || '') + ' ' +
                (rowItem.kelas || '')
            ).toLowerCase();

            var isMatch = true;
            for (var t = 0; t < tokens.length; t++) {
                if (hay.indexOf(tokens[t]) === -1) {
                    isMatch = false;
                    break;
                }
            }
            if (isMatch) {
                matchedItems.push(rowItem);
            }
        }

        if (matchedItems.length > 0) {
            var rowsHtml = '';
            for (var m = 0; m < matchedItems.length; m++) {
                rowsHtml += buildSantriRowHtml(matchedItems[m], tokens);
            }
            tableBodyEl.innerHTML = rowsHtml;
        } else {
            tableBodyEl.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:48px 16px;color:#9ca3af;">Tidak ada santri yang cocok dengan kata kunci <strong>&ldquo;' + escapeHtmlRp(q) + '&rdquo;</strong>.</td></tr>';
        }

        if (countBadgeEl) countBadgeEl.textContent = matchedItems.length + ' Santri';
        if (paginationInfoEl) {
            paginationInfoEl.textContent = matchedItems.length > 0
                ? ('Menampilkan ' + matchedItems.length + ' santri yang cocok dengan "' + q + '"')
                : ('0 hasil ditemukan untuk "' + q + '"');
        }
        if (footerControlsEl) footerControlsEl.style.display = 'none';
    }

    if (searchInput) {
        updateClearBtn();

        // Langsung saring nama secara instan setiap kali mengetik tanpa reload & kursor tetap aktif
        searchInput.addEventListener('input', function () {
            updateClearBtn();
            applyInstantSearch(this.value);
        });

        // Tekan Enter tetap menyaring instan tanpa me-reload halaman
        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                applyInstantSearch(this.value);
            } else if (e.key === 'Escape' && this.value) {
                this.value = '';
                updateClearBtn();
                applyInstantSearch('');
            }
        });
    }

    if (searchBtn) {
        searchBtn.addEventListener('click', function () {
            if (searchInput) {
                searchInput.focus();
                applyInstantSearch(searchInput.value);
            }
        });
    }

    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            if (searchInput) {
                searchInput.value = '';
                updateClearBtn();
                applyInstantSearch('');
                searchInput.focus();
            }
        });
    }
</script>
@endsection
