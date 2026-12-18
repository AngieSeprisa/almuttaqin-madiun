@extends('layouts.app')

@section('title', 'Event Perizinan Massal')

@section('header-actions')
<div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
    <a href="{{ route('perizinan.sambang') }}" class="btn btn-secondary">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px;">
            <polyline points="15 18 9 12 15 6"></polyline>
        </svg>
        Perizinan Sambang
    </a>
    @if(!auth()->check() || auth()->user()->canDo('perizinan_sambang', 'create'))
    <button type="button" class="btn btn-primary" data-modal-target="modalCreateEvent">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:16px;height:16px;">
            <line x1="12" y1="5" x2="12" y2="19"></line>
            <line x1="5" y1="12" x2="19" y2="12"></line>
        </svg>
        Buat Event Massal
    </button>
    @endif
</div>
@endsection

@section('content')
@php
    $totalEvents = $events->count();
    $activeEvents = $events->where('is_active', true)->count();
    $totalSedangPulang = (int) $events->sum('sedang_pulang_count');
    $defaultKembali = \Carbon\Carbon::parse($today)->addDays(7)->toDateString();
@endphp

<style>
    .ev-page { display:flex; flex-direction:column; gap:18px; width:100%; }
    .ev-stats-grid { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:14px; }
    .ev-stat-card {
        background:var(--bg-card, #fff);
        border:1px solid var(--border-light, #e2e8f0);
        border-radius:14px;
        padding:16px 18px;
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:12px;
    }
    .ev-stat-label { font-size:12.5px; color:var(--text-muted, #64748b); font-weight:500; }
    .ev-stat-value { font-size:26px; font-weight:700; color:var(--text-primary, #0f172a); line-height:1.15; margin-top:4px; }
    .ev-stat-icon {
        width:42px; height:42px; border-radius:12px;
        display:flex; align-items:center; justify-content:center; flex-shrink:0;
    }
    .ev-tip-box {
        background:#f8fafc;
        border:1px solid #e2e8f0;
        border-left:4px solid #2563eb;
        border-radius:12px;
        padding:12px 16px;
        font-size:13px;
        color:#334155;
        line-height:1.55;
    }
    .ev-badge {
        display:inline-flex; align-items:center; gap:5px;
        padding:3px 9px; border-radius:999px; font-size:11.5px; font-weight:600; white-space:nowrap;
    }
    .ev-badge-active { background:#dcfce7; color:#15803d; }
    .ev-badge-inactive { background:#f1f5f9; color:#64748b; }
    .ev-badge-pulang { background:#dbeafe; color:#1d4ed8; }
    .ev-badge-kembali { background:#d1fae5; color:#047857; }
    .ev-badge-lokasi { background:#f3e8ff; color:#6b21a8; }
    .ev-badge-device { background:#f1f5f9; color:#334155; border:1px solid #e2e8f0; font-weight:500; font-size:11px; }
    .ev-device-grid {
        display:grid; grid-template-columns:repeat(auto-fill, minmax(210px, 1fr));
        gap:8px; max-height:200px; overflow-y:auto; padding:4px 2px;
    }
    .ev-device-option {
        display:flex; align-items:flex-start; gap:8px;
        padding:9px 11px; border-radius:10px;
        border:1px solid var(--border-light, #e2e8f0);
        background:var(--bg-card, #fff);
        cursor:pointer; transition:border-color .15s, background .15s;
    }
    .ev-device-option:hover { border-color:#93c5fd; background:#f8fafc; }
    .ev-device-option input[type="checkbox"] { margin-top:2px; width:16px; height:16px; accent-color:#2563eb; flex-shrink:0; }
    .ev-form-grid-2 { display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:12px; }
    .ev-table-actions { display:flex; align-items:center; justify-content:center; gap:6px; flex-wrap:wrap; }
    .ev-btn-kiosk {
        display:inline-flex; align-items:center; gap:5px;
        padding:6px 11px; border-radius:8px; font-size:12.5px; font-weight:600;
        background:#2563eb; color:#fff; text-decoration:none; border:none; cursor:pointer;
        white-space:nowrap;
    }
    .ev-btn-kiosk:hover { background:#1d4ed8; color:#fff; }
    @media (max-width: 768px) {
        .ev-stats-grid { grid-template-columns:1fr; }
        .ev-form-grid-2 { grid-template-columns:1fr; }
    }
</style>

<div class="ev-page">
    @if (session('success'))
    <div class="alert-banner alert-success">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:20px;height:20px;flex-shrink:0;">
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
            <polyline points="22 4 12 14.01 9 11.01"></polyline>
        </svg>
        <div>{{ session('success') }}</div>
    </div>
    @endif

    @if ($errors->any())
    <div class="alert-banner alert-error">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:20px;height:20px;flex-shrink:0;">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
        </svg>
        <div>
            <strong>Periksa kembali isian event:</strong>
            <ul style="margin:4px 0 0 18px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
    @endif

    {{-- Ringkasan Cepat --}}
    <div class="ev-stats-grid">
        <div class="ev-stat-card">
            <div>
                <div class="ev-stat-label">Total Event Terdaftar</div>
                <div class="ev-stat-value">{{ $totalEvents }}</div>
            </div>
            <div class="ev-stat-icon" style="background:#eff6ff; color:#2563eb;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:20px;height:20px;">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
            </div>
        </div>
        <div class="ev-stat-card">
            <div>
                <div class="ev-stat-label">Event Aktif Menerima Tap</div>
                <div class="ev-stat-value" style="color:#15803d;">{{ $activeEvents }}</div>
            </div>
            <div class="ev-stat-icon" style="background:#dcfce7; color:#15803d;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:20px;height:20px;">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
            </div>
        </div>
        <div class="ev-stat-card">
            <div>
                <div class="ev-stat-label">Santri Sedang Pulang (Via Event)</div>
                <div class="ev-stat-value" style="color:#1d4ed8;">{{ $totalSedangPulang }}</div>
            </div>
            <div class="ev-stat-icon" style="background:#dbeafe; color:#1d4ed8;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:20px;height:20px;">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
            </div>
        </div>
    </div>

    <div class="ev-tip-box">
        <strong>Alur Cepat Pulang Serentak:</strong>
        Buat event baru dengan keterangan &amp; tanggal pulang–kembali, lalu pilih mesin RFID ESP32 (opsional) atau langsung klik <strong>Buka Live Kiosk</strong> untuk tap pakai RFID USB / NFC HP / klik nama santri. Saat santri kembali ke pondok, cukup ubah mode event ke <strong>Tap Kembali</strong> atau klik <strong>Tandai Semua Sudah Kembali</strong>.
    </div>

    {{-- Tabel Daftar Event --}}
    <div class="table-card">
        <div class="table-wrapper">
            <table class="modern-table no-flutter-mobile" data-no-flutter-mobile="true" data-no-filament-table="true">
                <thead>
                    <tr>
                        <th>Nama Event &amp; Keterangan</th>
                        <th>Periode Izin</th>
                        <th>Lokasi</th>
                        <th>Mode &amp; Status</th>
                        <th>Progres Santri</th>
                        <th>Mesin ESP32</th>
                        <th style="text-align:center; width:240px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($events as $ev)
                    @php
                        $evDevices = collect($ev->device_ids ?? []);
                        $canMutate = (bool) ($ev->can_mutate ?? false);
                    @endphp
                    <tr>
                        <td>
                            <div style="font-weight:700; color:var(--text-primary); font-size:14px;">{{ $ev->nama_event }}</div>
                            <div style="font-size:12.5px; color:var(--text-muted); margin-top:2px;">{{ $ev->keterangan }}</div>
                            @if($ev->waktu_mulai_tap || $ev->waktu_selesai_tap)
                                <div style="font-size:11.5px; color:#475569; margin-top:4px;">
                                    Jadwal tap: {{ $ev->waktu_mulai_tap ? $ev->waktu_mulai_tap->format('d/m H:i') : 'Bebas' }}
                                    &ndash; {{ $ev->waktu_selesai_tap ? $ev->waktu_selesai_tap->format('d/m H:i') : 'Bebas' }}
                                </div>
                            @endif
                        </td>
                        <td style="white-space:nowrap;">
                            <div style="font-weight:600; color:var(--text-primary);">{{ $ev->tanggal_mulai?->translatedFormat('d M Y') ?? '-' }}</div>
                            <div style="font-size:12px; color:var(--text-muted);">s.d. {{ $ev->tanggal_kembali?->translatedFormat('d M Y') ?? '-' }}</div>
                        </td>
                        <td>
                            <span class="ev-badge ev-badge-lokasi">{{ $ev->lokasi_label }}</span>
                        </td>
                        <td>
                            <div style="display:flex; flex-direction:column; gap:5px; align-items:flex-start;">
                                <span class="ev-badge {{ $ev->is_active ? 'ev-badge-active' : 'ev-badge-inactive' }}">
                                    <span style="width:6px; height:6px; border-radius:50%; background:{{ $ev->is_active ? '#16a34a' : '#94a3b8' }};"></span>
                                    {{ $ev->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                                <span class="ev-badge {{ $ev->mode_tap === 'kembali' ? 'ev-badge-kembali' : 'ev-badge-pulang' }}">
                                    {{ $ev->mode_label }}
                                </span>
                            </div>
                        </td>
                        <td style="white-space:nowrap;">
                            <div style="font-size:13px; font-weight:700; color:var(--text-primary);">
                                {{ $ev->total_tercatat_count ?? 0 }} Tercatat
                            </div>
                            <div style="font-size:12px; color:var(--text-muted); margin-top:2px;">
                                <span style="color:#1d4ed8; font-weight:600;">{{ $ev->sedang_pulang_count ?? 0 }} pulang</span>
                                &bull;
                                <span style="color:#047857; font-weight:600;">{{ $ev->sudah_kembali_count ?? 0 }} kembali</span>
                            </div>
                        </td>
                        <td>
                            @if($evDevices->isEmpty())
                                <span style="font-size:12px; color:var(--text-muted);">Web Kiosk Saja</span>
                            @else
                                <div style="display:flex; flex-wrap:wrap; gap:4px; max-width:200px;">
                                    @foreach($evDevices as $devId)
                                        @php $devObj = $deviceMap->get($devId); @endphp
                                        <span class="ev-badge ev-badge-device" title="{{ $devId }}">
                                            {{ $devObj ? $devObj->nama_lokasi : $devId }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        <td style="text-align:center;">
                            <div class="ev-table-actions">
                                <a href="{{ route('perizinan.sambang.event.show', $ev) }}" class="ev-btn-kiosk">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px;">
                                        <rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect>
                                        <line x1="8" y1="21" x2="16" y2="21"></line>
                                        <line x1="12" y1="17" x2="12" y2="21"></line>
                                    </svg>
                                    Live Kiosk
                                </a>

                                @if($canMutate && (!auth()->check() || auth()->user()->canDo('perizinan_sambang', 'edit')))
                                <form action="{{ route('perizinan.sambang.event.toggle', $ev) }}" method="POST" style="display:inline; margin:0;">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="action-btn {{ $ev->is_active ? 'action-btn-success' : 'action-btn-edit' }}"
                                        title="{{ $ev->is_active ? 'Nonaktifkan Event' : 'Aktifkan Event' }}">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M18.36 6.64a9 9 0 1 1-12.73 0"></path>
                                            <line x1="12" y1="2" x2="12" y2="12"></line>
                                        </svg>
                                    </button>
                                </form>

                                <button type="button" class="action-btn action-btn-edit"
                                    onclick="openEditEventModal({{ Js::from([
                                        'id' => $ev->id,
                                        'update_url' => route('perizinan.sambang.event.update', $ev),
                                        'nama_event' => $ev->nama_event,
                                        'keterangan' => $ev->keterangan,
                                        'lokasi_pondok' => $ev->lokasi_pondok,
                                        'tanggal_mulai' => $ev->tanggal_mulai?->format('Y-m-d'),
                                        'tanggal_kembali' => $ev->tanggal_kembali?->format('Y-m-d'),
                                        'mode_tap' => $ev->mode_tap,
                                        'is_active' => (bool) $ev->is_active,
                                        'waktu_mulai_tap' => $ev->waktu_mulai_tap?->format('Y-m-d\TH:i') ?? '',
                                        'waktu_selesai_tap' => $ev->waktu_selesai_tap?->format('Y-m-d\TH:i') ?? '',
                                        'device_ids' => $ev->device_ids ?? [],
                                    ]) }})"
                                    title="Edit Event">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                    </svg>
                                </button>
                                @endif

                                @if($canMutate && (!auth()->check() || auth()->user()->canDo('perizinan_sambang', 'delete')))
                                <form action="{{ route('perizinan.sambang.event.destroy', $ev) }}" method="POST" style="display:inline; margin:0;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button" class="action-btn action-btn-delete js-swal-confirm"
                                        data-title="Hapus Event Massal?"
                                        data-html="Event <strong>{{ $ev->nama_event }}</strong> akan dihapus.<br><span style='font-size:12.5px; color:var(--text-muted);'>Catatan perizinan santri yang sudah masuk ke Perizinan Sambang tetap tersimpan aman.</span>"
                                        data-icon="warning"
                                        data-confirm-text="Ya, Hapus Event"
                                        data-confirm-color="#DC2626"
                                        data-cancel-text="Batal"
                                        title="Hapus Event">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <polyline points="3 6 5 6 21 6"></polyline>
                                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                        </svg>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" style="text-align:center; padding:42px 20px; color:var(--text-muted);">
                            <div style="font-size:15px; font-weight:600; color:var(--text-primary); margin-bottom:4px;">Belum ada Event Perizinan Massal</div>
                            <div style="font-size:13px; margin-bottom:14px;">Buat event untuk kepulangan serentak agar santri cukup tap kartu RFID.</div>
                            @if(!auth()->check() || auth()->user()->canDo('perizinan_sambang', 'create'))
                            <button type="button" class="btn btn-primary" data-modal-target="modalCreateEvent">+ Buat Event Pertama</button>
                            @endif
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- MODAL BUAT EVENT BARU --}}
@if(!auth()->check() || auth()->user()->canDo('perizinan_sambang', 'create'))
<div class="app-modal" id="modalCreateEvent" role="dialog" aria-modal="true" aria-labelledby="modalCreateEventTitle">
    <div class="modal-dialog" style="max-width:620px;">
        <form action="{{ route('perizinan.sambang.event.store') }}" method="POST" id="formCreateEvent" data-no-live="1">
            @csrf
            <input type="hidden" name="open_kiosk" id="create_open_kiosk" value="0">

            <div class="modal-header">
                <div class="modal-header-title">
                    <div class="modal-icon-badge" style="background:#eff6ff; color:#2563eb;">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                    </div>
                    <h3 class="modal-title" id="modalCreateEventTitle">Buat Event Perizinan Massal</h3>
                </div>
                <button type="button" class="modal-close-btn" data-modal-close aria-label="Tutup">&times;</button>
            </div>

            <div class="modal-body" style="display:flex; flex-direction:column; gap:14px; text-align:left;">
                <div class="form-group" style="margin:0;">
                    <label for="create_nama_event" class="form-label">Nama Event <span class="required-mark">*</span></label>
                    <input type="text" name="nama_event" id="create_nama_event" class="form-control"
                           data-autocase="title"
                           placeholder="Contoh: Pulang Serentak Libur Semester Ganjil"
                           value="{{ old('nama_event') }}" required>
                </div>

                <div class="form-group" style="margin:0;">
                    <label for="create_keterangan" class="form-label">Keterangan Izin Otomatis <span class="required-mark">*</span></label>
                    <textarea name="keterangan" id="create_keterangan" rows="2" class="form-control"
                              data-autocase="sentence"
                              placeholder="Teks ini otomatis masuk ke kolom keterangan setiap santri yang tap..." required>{{ old('keterangan') }}</textarea>
                </div>

                <div class="ev-form-grid-2">
                    <div class="form-group" style="margin:0;">
                        <label for="create_tgl_mulai" class="form-label">Tanggal Mulai Pulang <span class="required-mark">*</span></label>
                        <input type="date" name="tanggal_mulai" id="create_tgl_mulai" class="form-control"
                               value="{{ old('tanggal_mulai', $today) }}" required>
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label for="create_tgl_kembali" class="form-label">Tanggal Estimasi Kembali <span class="required-mark">*</span></label>
                        <input type="date" name="tanggal_kembali" id="create_tgl_kembali" class="form-control"
                               value="{{ old('tanggal_kembali', $defaultKembali) }}" required>
                    </div>
                </div>

                <div class="ev-form-grid-2">
                    <div class="form-group" style="margin:0;">
                        <label for="create_mode_tap" class="form-label">Mode Tap Awal <span class="required-mark">*</span></label>
                        <select name="mode_tap" id="create_mode_tap" class="form-select" required>
                            <option value="pulang" selected>Tap Pulang (Catat Izin &rarr; Status Pulang)</option>
                            <option value="kembali">Tap Kembali (Catat Kembali &rarr; Status Aktif)</option>
                        </select>
                    </div>

                    <div class="form-group" style="margin:0;">
                        <label for="create_lokasi_pondok" class="form-label">Cakupan Lokasi Asrama</label>
                        @if($activeLokasi !== null)
                            <input type="hidden" name="lokasi_pondok" value="{{ $activeLokasi }}">
                            <input type="text" class="form-control" value="{{ \App\Support\PondokLokasi::detailLabel($activeLokasi) }}" readonly style="background:var(--nav-hover-bg);">
                        @else
                            <select name="lokasi_pondok" id="create_lokasi_pondok" class="form-select">
                                @foreach(\App\Support\PondokLokasi::options(true) as $lokKey => $lokLabel)
                                    <option value="{{ $lokKey }}" {{ old('lokasi_pondok', 'semua') === $lokKey ? 'selected' : '' }}>{{ $lokLabel }}</option>
                                @endforeach
                            </select>
                        @endif
                    </div>
                </div>

                <div class="ev-form-grid-2">
                    <div class="form-group" style="margin:0;">
                        <label for="create_waktu_mulai" class="form-label">Batas Mulai Tap (Opsional)</label>
                        <input type="datetime-local" name="waktu_mulai_tap" id="create_waktu_mulai" class="form-control" value="{{ old('waktu_mulai_tap') }}">
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label for="create_waktu_selesai" class="form-label">Batas Selesai Tap (Opsional)</label>
                        <input type="datetime-local" name="waktu_selesai_tap" id="create_waktu_selesai" class="form-control" value="{{ old('waktu_selesai_tap') }}">
                    </div>
                </div>

                <div class="form-group" style="margin:0;">
                    <label class="form-label">Mesin RFID ESP32 yang Dipakai (Opsional)</label>
                    <div style="font-size:12px; color:var(--text-muted); margin-bottom:6px;">
                        Centang mesin ESP32 yang ingin dialihkan sementara ke mode <strong>IZIN PULANG / KEMBALI</strong>. Mesin lain tetap berjalan normal. Tanpa memilih mesin pun, Anda tetap bisa tap lewat <strong>Live Kiosk Web</strong>.
                    </div>
                    @if($devices->isEmpty())
                        <div style="padding:10px 12px; border-radius:10px; background:#f8fafc; border:1px dashed #cbd5e1; font-size:12.5px; color:#64748b;">
                            Belum ada perangkat ESP32 terdaftar untuk lokasi ini. Event tetap dapat digunakan penuh melalui Live Kiosk Web.
                        </div>
                    @else
                        <div class="ev-device-grid">
                            @foreach($devices as $dev)
                            <label class="ev-device-option">
                                <input type="checkbox" name="device_ids[]" value="{{ $dev->device_id }}">
                                <div style="min-width:0;">
                                    <div style="font-size:13px; font-weight:600; color:var(--text-primary); line-height:1.25;">{{ $dev->nama_lokasi ?: $dev->device_id }}</div>
                                    <div style="font-size:11px; color:var(--text-muted); margin-top:2px;">
                                        <code>{{ $dev->device_id }}</code> &bull; {{ \App\Support\PondokLokasi::shortLabel($dev->lokasi_pondok) }}
                                    </div>
                                </div>
                            </label>
                            @endforeach
                        </div>
                    @endif
                </div>

                <label style="display:flex; align-items:center; gap:9px; padding:10px 12px; border-radius:10px; background:#f0fdf4; border:1px solid #bbf7d0; cursor:pointer;">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" checked style="width:17px; height:17px; accent-color:#16a34a;">
                    <div>
                        <div style="font-size:13px; font-weight:700; color:#166534;">Aktifkan Event Sekarang</div>
                        <div style="font-size:11.5px; color:#15803d;">Santri dapat langsung melakukan tap begitu event disimpan.</div>
                    </div>
                </label>
            </div>

            <div class="modal-footer" style="display:flex; justify-content:flex-end; gap:8px; flex-wrap:wrap;">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-secondary" onclick="document.getElementById('create_open_kiosk').value='0'">Simpan Saja</button>
                <button type="submit" class="btn btn-primary" onclick="document.getElementById('create_open_kiosk').value='1'">Simpan &amp; Buka Live Kiosk</button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- MODAL EDIT EVENT --}}
@if(!auth()->check() || auth()->user()->canDo('perizinan_sambang', 'edit'))
<div class="app-modal" id="modalEditEvent" role="dialog" aria-modal="true" aria-labelledby="modalEditEventTitle">
    <div class="modal-dialog" style="max-width:620px;">
        <form id="formEditEvent" action="" method="POST">
            @csrf
            @method('PUT')

            <div class="modal-header">
                <div class="modal-header-title">
                    <div class="modal-icon-badge edit-badge">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                        </svg>
                    </div>
                    <h3 class="modal-title" id="modalEditEventTitle">Edit Event Perizinan Massal</h3>
                </div>
                <button type="button" class="modal-close-btn" data-modal-close aria-label="Tutup">&times;</button>
            </div>

            <div class="modal-body" style="display:flex; flex-direction:column; gap:14px; text-align:left;">
                <div class="form-group" style="margin:0;">
                    <label for="edit_nama_event" class="form-label">Nama Event <span class="required-mark">*</span></label>
                    <input type="text" name="nama_event" id="edit_nama_event" class="form-control" data-autocase="title" required>
                </div>

                <div class="form-group" style="margin:0;">
                    <label for="edit_keterangan" class="form-label">Keterangan Izin Otomatis <span class="required-mark">*</span></label>
                    <textarea name="keterangan" id="edit_keterangan" rows="2" class="form-control" data-autocase="sentence" required></textarea>
                </div>

                <div class="ev-form-grid-2">
                    <div class="form-group" style="margin:0;">
                        <label for="edit_tgl_mulai" class="form-label">Tanggal Mulai Pulang <span class="required-mark">*</span></label>
                        <input type="date" name="tanggal_mulai" id="edit_tgl_mulai" class="form-control" required>
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label for="edit_tgl_kembali" class="form-label">Tanggal Estimasi Kembali <span class="required-mark">*</span></label>
                        <input type="date" name="tanggal_kembali" id="edit_tgl_kembali" class="form-control" required>
                    </div>
                </div>

                <div class="ev-form-grid-2">
                    <div class="form-group" style="margin:0;">
                        <label for="edit_mode_tap" class="form-label">Mode Tap <span class="required-mark">*</span></label>
                        <select name="mode_tap" id="edit_mode_tap" class="form-select" required>
                            <option value="pulang">Tap Pulang</option>
                            <option value="kembali">Tap Kembali</option>
                        </select>
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label for="edit_lokasi_pondok" class="form-label">Cakupan Lokasi Asrama</label>
                        @if($activeLokasi !== null)
                            <input type="hidden" name="lokasi_pondok" value="{{ $activeLokasi }}">
                            <input type="text" class="form-control" value="{{ \App\Support\PondokLokasi::detailLabel($activeLokasi) }}" readonly style="background:var(--nav-hover-bg);">
                        @else
                            <select name="lokasi_pondok" id="edit_lokasi_pondok" class="form-select">
                                @foreach(\App\Support\PondokLokasi::options(true) as $lokKey => $lokLabel)
                                    <option value="{{ $lokKey }}">{{ $lokLabel }}</option>
                                @endforeach
                            </select>
                        @endif
                    </div>
                </div>

                <div class="ev-form-grid-2">
                    <div class="form-group" style="margin:0;">
                        <label for="edit_waktu_mulai" class="form-label">Batas Mulai Tap (Opsional)</label>
                        <input type="datetime-local" name="waktu_mulai_tap" id="edit_waktu_mulai" class="form-control">
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label for="edit_waktu_selesai" class="form-label">Batas Selesai Tap (Opsional)</label>
                        <input type="datetime-local" name="waktu_selesai_tap" id="edit_waktu_selesai" class="form-control">
                    </div>
                </div>

                @if($devices->isNotEmpty())
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Mesin RFID ESP32 Tertaut</label>
                    <div class="ev-device-grid" id="editDeviceCheckboxes">
                        @foreach($devices as $dev)
                        <label class="ev-device-option">
                            <input type="checkbox" name="device_ids[]" value="{{ $dev->device_id }}" class="js-edit-device-cb">
                            <div style="min-width:0;">
                                <div style="font-size:13px; font-weight:600; color:var(--text-primary); line-height:1.25;">{{ $dev->nama_lokasi ?: $dev->device_id }}</div>
                                <div style="font-size:11px; color:var(--text-muted); margin-top:2px;">
                                    <code>{{ $dev->device_id }}</code> &bull; {{ \App\Support\PondokLokasi::shortLabel($dev->lokasi_pondok) }}
                                </div>
                            </div>
                        </label>
                        @endforeach
                    </div>
                </div>
                @endif

                <label style="display:flex; align-items:center; gap:9px; padding:10px 12px; border-radius:10px; background:#f8fafc; border:1px solid #e2e8f0; cursor:pointer;">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" id="edit_is_active" value="1" style="width:17px; height:17px; accent-color:#16a34a;">
                    <span style="font-size:13px; font-weight:600; color:var(--text-primary);">Status Event Aktif</span>
                </label>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endif

<script>
function openEditEventModal(data) {
    var form = document.getElementById('formEditEvent');
    if (!form) return;
    form.action = data.update_url;

    document.getElementById('edit_nama_event').value = data.nama_event || '';
    document.getElementById('edit_keterangan').value = data.keterangan || '';
    document.getElementById('edit_tgl_mulai').value = data.tanggal_mulai || '';
    document.getElementById('edit_tgl_kembali').value = data.tanggal_kembali || '';
    document.getElementById('edit_waktu_mulai').value = data.waktu_mulai_tap || '';
    document.getElementById('edit_waktu_selesai').value = data.waktu_selesai_tap || '';

    var modeEl = document.getElementById('edit_mode_tap');
    if (modeEl) {
        modeEl.value = data.mode_tap || 'pulang';
        modeEl.dispatchEvent(new Event('change', { bubbles: true }));
    }

    var lokEl = document.getElementById('edit_lokasi_pondok');
    if (lokEl) {
        lokEl.value = data.lokasi_pondok || 'semua';
        lokEl.dispatchEvent(new Event('change', { bubbles: true }));
    }

    var activeCb = document.getElementById('edit_is_active');
    if (activeCb) activeCb.checked = !!data.is_active;

    var selected = Array.isArray(data.device_ids) ? data.device_ids : [];
    document.querySelectorAll('.js-edit-device-cb').forEach(function (cb) {
        cb.checked = selected.indexOf(cb.value) !== -1;
    });

    var modal = document.getElementById('modalEditEvent');
    if (modal) {
        modal.classList.add('is-active');
        document.body.style.overflow = 'hidden';
    }
}
</script>
@endsection
