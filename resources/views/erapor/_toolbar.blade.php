@once
@push('styles')
<style>
    .er-wrap { display: flex; flex-direction: column; gap: 18px; }
    .er-bar {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 12px; padding: 12px 18px; background: var(--bg-card, #ffffff);
        border: 1px solid var(--border-light, #e2e8f0); border-radius: 16px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .er-bar-left, .er-bar-right { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
    .er-pill-group {
        display: inline-flex; align-items: center; gap: 4px; padding: 5px;
        background: var(--bg-card, #ffffff); border-radius: 9999px;
        border: 1px solid var(--border-light, #e2e8f0);
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
        max-width: 100%; overflow-x: auto; scrollbar-width: none; -ms-overflow-style: none;
    }
    .er-pill-group::-webkit-scrollbar { display: none; }
    .er-pill {
        padding: 8px 16px; border-radius: 9999px; font-size: 12.5px; font-weight: 600;
        color: var(--text-secondary, #64748b); text-decoration: none; white-space: nowrap;
        flex-shrink: 0; transition: all .16s ease;
    }
    .er-pill:hover { color: var(--text-primary, #0f172a); background: var(--bg-page, #f1f5f9); }
    .er-pill.active { background: #1d4ed8; color: #ffffff; box-shadow: 0 2px 6px rgba(29, 78, 216, 0.28); }
    .er-card {
        background: var(--bg-card, #ffffff); border: 1px solid var(--border-light, #e2e8f0);
        border-radius: 16px; overflow: hidden; box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .er-card-header {
        padding: 15px 20px; border-bottom: 1px solid var(--border-light, #e2e8f0);
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
    }
    .er-card-title { font-size: 15px; font-weight: 700; color: var(--text-primary, #0f172a); margin: 0; }
    .er-card-subtitle { font-size: 12.5px; color: var(--text-muted, #64748b); margin: 2px 0 0; }
    .er-card-body { padding: 18px 20px; }
    .er-stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(165px, 1fr)); gap: 14px; }
    .er-stat-card {
        background: var(--bg-card, #ffffff); border: 1px solid var(--border-light, #e2e8f0);
        border-radius: 16px; padding: 16px 18px; display: flex; flex-direction: column; gap: 6px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .er-stat-label { font-size: 12px; font-weight: 600; color: var(--text-muted, #64748b); }
    .er-stat-value { font-size: 24px; font-weight: 800; color: var(--text-primary, #0f172a); line-height: 1.1; }
    .er-stat-hint { font-size: 11.5px; color: var(--text-muted, #64748b); }
    .er-badge {
        display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px;
        border-radius: 999px; font-size: 12px; font-weight: 600; white-space: nowrap;
    }
    .er-badge-success { background: rgba(16, 185, 129, 0.14); color: #047857; }
    .er-badge-danger { background: rgba(239, 68, 68, 0.14); color: #b91c1c; }
    .er-badge-warning { background: rgba(245, 158, 11, 0.15); color: #b45309; }
    .er-badge-info { background: rgba(37, 99, 235, 0.12); color: #1d4ed8; }
    .er-badge-neutral { background: rgba(100, 116, 139, 0.14); color: var(--text-secondary, #475569); }
    .er-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: 6px;
        padding: 8px 14px; border-radius: 9px; font-size: 13px; font-weight: 600;
        border: 1px solid transparent; cursor: pointer; text-decoration: none; transition: all .15s;
        line-height: 1.2;
    }
    .er-btn-sm { padding: 6px 11px; font-size: 12px; border-radius: 8px; }
    .er-btn-primary { background: #2563eb; color: #ffffff; }
    .er-btn-primary:hover { background: #1d4ed8; color: #ffffff; }
    .er-btn-success { background: #059669; color: #ffffff; }
    .er-btn-success:hover { background: #047857; color: #ffffff; }
    .er-btn-amber { background: #d97706; color: #ffffff; }
    .er-btn-amber:hover { background: #b45309; color: #ffffff; }
    .er-btn-danger { background: #dc2626; color: #ffffff; }
    .er-btn-danger:hover { background: #b91c1c; color: #ffffff; }
    .er-btn-outline {
        background: var(--bg-card, #ffffff); color: var(--text-primary, #1e293b);
        border-color: var(--border-light, #cbd5e1);
    }
    .er-btn-outline:hover { background: var(--bg-page, #f8fafc); }
    .er-input, .er-select, .er-textarea {
        width: 100%; padding: 8px 11px; border-radius: 9px; font-size: 13px;
        border: 1px solid var(--border-light, #cbd5e1);
        background: var(--bg-card, #ffffff); color: var(--text-primary, #0f172a);
        transition: border-color .15s;
    }
    .er-input:focus, .er-select:focus, .er-textarea:focus {
        outline: none; border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }
    .er-table th.er-col-num,
    .er-table td.er-col-num {
        width: 88px;
        min-width: 82px;
        padding-left: 8px !important;
        padding-right: 8px !important;
        text-align: center !important;
    }
    .er-num-input {
        width: 72px;
        min-width: 64px;
        margin: 0 auto;
        display: block;
        padding: 7px 6px !important;
        text-align: center;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        -moz-appearance: textfield;
    }
    .er-num-input::-webkit-outer-spin-button,
    .er-num-input::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    .er-label { display: block; font-size: 12px; font-weight: 600; color: var(--text-secondary, #475569); margin-bottom: 5px; }
    .er-form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; }
    .er-table-wrap { width: 100%; overflow-x: auto; }
    .er-table { width: 100%; border-collapse: collapse; font-size: 13px; }
    .er-table th {
        text-align: left; padding: 13px 16px; font-size: 11.5px; font-weight: 700;
        text-transform: uppercase; letter-spacing: .04em; color: #ffffff;
        background: #0f2c59; border-bottom: none;
        white-space: nowrap;
    }
    html.dark-mode .er-table th {
        background: #0b1f40; color: #f8fafc;
    }
    .er-table td {
        padding: 13px 16px; border-bottom: 1px solid var(--border-light, #f1f5f9);
        color: var(--text-primary, #0f172a); vertical-align: middle;
    }
    .er-table tbody tr:hover { background: rgba(15, 44, 89, 0.025); }
    .er-tabs {
        display: inline-flex; flex-wrap: nowrap; overflow-x: auto; gap: 4px;
        padding: 5px; background: var(--bg-card, #ffffff);
        border: 1px solid var(--border-light, #e2e8f0); border-radius: 9999px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
        max-width: 100%; scrollbar-width: none; -ms-overflow-style: none;
    }
    .er-tabs::-webkit-scrollbar { display: none; }
    .er-tab {
        padding: 8px 16px; border-radius: 9999px; font-size: 12.5px; font-weight: 600;
        color: var(--text-secondary, #64748b); text-decoration: none; white-space: nowrap;
        flex-shrink: 0; transition: all .16s ease;
    }
    .er-tab:hover { background: var(--bg-page, #f1f5f9); color: var(--text-primary, #0f172a); }
    .er-tab.active { background: #1d4ed8; color: #ffffff; box-shadow: 0 2px 6px rgba(29, 78, 216, 0.28); }
    .er-alert {
        padding: 12px 16px; border-radius: 12px; font-size: 13px; font-weight: 500;
        display: flex; align-items: center; justify-content: space-between; gap: 10px;
    }
    .er-alert-success { background: rgba(16, 185, 129, 0.12); border: 1px solid rgba(16, 185, 129, 0.35); color: #065f46; }
    .er-alert-danger { background: rgba(239, 68, 68, 0.12); border: 1px solid rgba(239, 68, 68, 0.35); color: #991b1b; }
    .er-alert-warning { background: rgba(245, 158, 11, 0.12); border: 1px solid rgba(245, 158, 11, 0.35); color: #92400e; }
    .er-progress-bar { width: 100%; height: 8px; background: var(--bg-page, #e2e8f0); border-radius: 999px; overflow: hidden; }
    .er-progress-fill { height: 100%; background: linear-gradient(90deg, #2563eb, #10b981); border-radius: 999px; transition: width .3s; }
    .er-modal-backdrop {
        position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); z-index: 1200;
        display: none; align-items: center; justify-content: center; padding: 16px;
    }
    .er-modal-backdrop.open { display: flex; }
    .er-modal {
        width: 100%; max-width: 600px; max-height: 90vh; overflow-y: auto;
        background: var(--bg-card, #ffffff); border-radius: 16px;
        border: 1px solid var(--border-light, #e2e8f0);
        box-shadow: 0 20px 50px rgba(15, 23, 42, 0.3);
    }
    .dark-mode .er-badge-success { color: #34d399; }
    .dark-mode .er-badge-danger { color: #f87171; }
    .dark-mode .er-badge-warning { color: #fbbf24; }
    .dark-mode .er-badge-info { color: #60a5fa; }
    .dark-mode .er-alert-success { color: #6ee7b7; }
    .dark-mode .er-alert-danger { color: #fca5a5; }
    .dark-mode .er-alert-warning { color: #fcd34d; }
    @media (max-width: 768px) {
        .er-bar { padding: 12px 14px; }
        .er-card-header, .er-card-body { padding: 14px; }
    }
</style>
@endpush
@endonce

@if(session('success'))
    <div class="er-alert er-alert-success" id="erFlashSuccess">
        <span>{{ session('success') }}</span>
        <button type="button" onclick="this.parentElement.remove()" style="background:none;border:none;font-size:18px;cursor:pointer;color:inherit;">&times;</button>
    </div>
@endif
@if(session('error'))
    <div class="er-alert er-alert-danger" id="erFlashError">
        <span>{{ session('error') }}</span>
        <button type="button" onclick="this.parentElement.remove()" style="background:none;border:none;font-size:18px;cursor:pointer;color:inherit;">&times;</button>
    </div>
@endif
@if($errors->any())
    <div class="er-alert er-alert-danger">
        <span>{{ $errors->first() }}</span>
        <button type="button" onclick="this.parentElement.remove()" style="background:none;border:none;font-size:18px;cursor:pointer;color:inherit;">&times;</button>
    </div>
@endif

@if($isYayasan && $lembagas->count() > 1)
    {{-- Tab Pindah Lembaga: Model Pill Terpusat di Tengah Halaman --}}
    <div class="ui-tabs-center">
        <div class="ui-pill-tabs er-pill-group" role="tablist" aria-label="Pindah Lembaga e-Rapor">
            @foreach($lembagas as $lem)
                <a href="{{ request()->fullUrlWithQuery(['lembaga_id' => $lem->id, 'periode_id' => null]) }}"
                   class="ui-pill-tab er-pill {{ $lembaga->id === $lem->id ? 'active' : '' }}"
                   role="tab"
                   aria-selected="{{ $lembaga->id === $lem->id ? 'true' : 'false' }}"
                   title="{{ $lem->nama }}">
                    {{ strtoupper($lem->singkatan ?: $lem->kode) }}
                </a>
            @endforeach
        </div>
    </div>
@endif

<div class="er-bar">
    <div class="er-bar-left">
        @if(!$isYayasan || $lembagas->count() <= 1)
            <span class="er-badge er-badge-info">{{ $lembaga->nama }}</span>
        @endif

        <form action="{{ route('erapor.switch-periode') }}" method="POST" style="display:inline-flex; align-items:center; gap:6px; margin:0;">
            @csrf
            <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
            <label for="erSwitchPeriode" style="font-size:12px; font-weight:600; color:var(--text-muted); margin:0;">Semester:</label>
            <select id="erSwitchPeriode" name="periode_id" class="er-select" style="width:auto; min-width:190px; padding:6px 10px;" onchange="this.form.submit()">
                @foreach($periodes as $per)
                    <option value="{{ $per->id }}" {{ $periode->id === $per->id ? 'selected' : '' }}>
                        {{ $per->label }} {{ $per->is_active ? '(Aktif)' : '(Arsip)' }}
                    </option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="er-bar-right">
        @if($periode->is_input_open)
            <span class="er-badge er-badge-success">Input Nilai Dibuka</span>
        @else
            <span class="er-badge er-badge-danger">Input Nilai Ditutup</span>
        @endif

        @if($isAdminErapor && auth()->user()->canDo('erapor_pengaturan', 'edit'))
            <form action="{{ route('erapor.toggle-input') }}" method="POST" style="margin:0;">
                @csrf
                <input type="hidden" name="lembaga_id" value="{{ $lembaga->id }}">
                <button type="submit" class="er-btn er-btn-sm {{ $periode->is_input_open ? 'er-btn-outline' : 'er-btn-success' }}">
                    {{ $periode->is_input_open ? 'Tutup Akses Input' : 'Buka Akses Input' }}
                </button>
            </form>
        @endif
    </div>
</div>
