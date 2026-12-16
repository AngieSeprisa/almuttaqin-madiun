@extends('layouts.app')

@section('title', 'Plotting Wali Kamar')

@section('content')
<div class="pwk-page">
    <div class="pwk-header">
        <div>
            <div class="pwk-breadcrumb">Pengaturan Pondok &rsaquo; Plotting Wali Kamar</div>
            <h1 class="pwk-title">Plotting Wali Kamar / Pamong</h1>
            <p class="pwk-subtitle">
                Tetapkan akun Pamong / Wali Kamar dan label jabatan tanda tangan pada tiap kamar. Wali kamar yang ditunjuk hanya dapat mengakses &amp; mengisi Rapor Pondok untuk santri di kamarnya sendiri.
            </p>
        </div>
        <div class="pwk-stats">
            <div class="pwk-stat-pill">
                <span class="pwk-stat-label">Total Kamar</span>
                <strong class="pwk-stat-val">{{ $kamars->count() }}</strong>
            </div>
            <div class="pwk-stat-pill pwk-stat-pill-ok">
                <span class="pwk-stat-label">Sudah Ada Wali</span>
                <strong class="pwk-stat-val" id="pwkCountPlotted">{{ $totalTerplotting }}</strong>
            </div>
        </div>
    </div>

    <div class="pwk-card">
        <div class="pwk-toolbar">
            <form method="GET" action="{{ route('plotting-wali-kamar.index') }}" class="pwk-search-form">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama kamar, wali kamar, atau jabatan..." class="pwk-input">
                <button type="submit" class="btn btn-primary btn-sm">Cari</button>
                @if($search !== '')
                    <a href="{{ route('plotting-wali-kamar.index') }}" class="btn btn-secondary btn-sm">Reset</a>
                @endif
            </form>
            <div class="pwk-toolbar-note">
                Lokasi aktif: <strong>{{ $pondokCtx['detail_label'] ?? 'Semua Lokasi' }}</strong>
            </div>
        </div>

        <div class="pwk-table-wrap">
            <table class="pwk-table">
                <thead>
                    <tr>
                        <th style="width:48px; text-align:center;">No</th>
                        <th style="min-width:170px;">Kamar Asrama</th>
                        <th style="width:95px; text-align:center;">Penghuni</th>
                        <th style="min-width:220px;">Akun Wali Kamar (Login Rapor)</th>
                        <th style="min-width:185px;">Nama di TTD Rapor</th>
                        <th style="min-width:175px;">Jabatan TTD (cth: Pamong Kelas 7)</th>
                        <th style="width:110px; text-align:center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($kamars as $idx => $kamar)
                        @php
                            $count = $penghuniCounts[$kamar->id] ?? 0;
                            $currentNama = $kamar->wali_kamar ?: ($kamar->waliKamarUser?->name ?? '');
                            $currentJabatan = $kamar->jabatan_wali_kamar ?? '';
                        @endphp
                        <tr data-kamar-row="{{ $kamar->id }}">
                            <td style="text-align:center; color:var(--text-muted); font-weight:600;">{{ $idx + 1 }}</td>
                            <td>
                                <div class="pwk-kamar-name">{{ $kamar->display_name }}</div>
                                <div class="pwk-kamar-meta">
                                    <span>{{ $kamar->kategori_asrama ?: 'Umum' }}</span>
                                    <span>&bull;</span>
                                    <span>{{ $kamar->lokasi_label }}</span>
                                </div>
                            </td>
                            <td style="text-align:center;">
                                <span class="pwk-badge-count">{{ $count }} Santri</span>
                            </td>
                            <td>
                                <select class="pwk-select pwk-user-select"
                                        data-kamar-id="{{ $kamar->id }}"
                                        aria-label="Akun Wali Kamar {{ $kamar->display_name }}">
                                    <option value="">-- Belum ditautkan akun --</option>
                                    @foreach($kandidatUsers as $u)
                                        <option value="{{ $u->id }}"
                                                data-user-name="{{ $u->name }}"
                                                {{ (int) $kamar->wali_kamar_user_id === (int) $u->id ? 'selected' : '' }}>
                                            {{ $u->name }} ({{ $u->username }})
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <input type="text"
                                       class="pwk-input pwk-nama-input"
                                       data-kamar-id="{{ $kamar->id }}"
                                       value="{{ $currentNama }}"
                                       placeholder="Otomatis dari akun / ketik manual">
                            </td>
                            <td>
                                <input type="text"
                                       class="pwk-input pwk-jabatan-input"
                                       data-kamar-id="{{ $kamar->id }}"
                                       value="{{ $currentJabatan }}"
                                       placeholder="Pamong / Pamong Kelas 7">
                            </td>
                            <td style="text-align:center;">
                                <button type="button"
                                        class="btn btn-primary btn-sm pwk-save-btn"
                                        data-kamar-id="{{ $kamar->id }}"
                                        data-url="{{ route('plotting-wali-kamar.update', $kamar->id) }}">
                                    Simpan
                                </button>
                                <div class="pwk-row-status" id="pwkStatus-{{ $kamar->id }}"></div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align:center; padding:32px; color:var(--text-muted);">
                                Belum ada kamar aktif pada lokasi ini. Silakan tambahkan kamar terlebih dahulu di menu <strong>Plotting Kamar</strong>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
    .pwk-page { max-width: 1260px; margin: 0 auto; }
    .pwk-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap; margin-bottom: 18px; }
    .pwk-breadcrumb { font-size: 12.5px; color: var(--text-muted); margin-bottom: 4px; }
    .pwk-title { font-size: 22px; font-weight: 800; color: var(--text-primary); margin: 0; }
    .pwk-subtitle { font-size: 13px; color: var(--text-secondary); margin: 6px 0 0; max-width: 720px; line-height: 1.5; }
    .pwk-stats { display: flex; gap: 10px; flex-wrap: wrap; }
    .pwk-stat-pill { background: var(--bg-surface); border: 1px solid var(--border-light); border-radius: 12px; padding: 8px 14px; display: flex; flex-direction: column; min-width: 112px; }
    .pwk-stat-pill-ok { border-color: #bbf7d0; background: #f0fdf4; }
    .pwk-stat-label { font-size: 11px; color: var(--text-muted); font-weight: 600; text-transform: uppercase; letter-spacing: .04em; }
    .pwk-stat-val { font-size: 18px; font-weight: 800; color: var(--text-primary); }
    .pwk-card { background: var(--bg-surface); border: 1px solid var(--border-light); border-radius: 16px; overflow: hidden; box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04); }
    .pwk-toolbar { padding: 14px 18px; border-bottom: 1px solid var(--border-light); display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
    .pwk-search-form { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; flex: 1; min-width: 240px; }
    .pwk-toolbar-note { font-size: 12.5px; color: var(--text-secondary); }
    .pwk-input, .pwk-select { width: 100%; padding: 8px 11px; border: 1px solid var(--border-light); border-radius: 9px; font-size: 14px; background: var(--bg-surface); color: var(--text-primary); }
    .pwk-search-form .pwk-input { max-width: 320px; }
    .pwk-table-wrap { overflow-x: auto; }
    .pwk-table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
    .pwk-table thead th { background: #102a56; color: #ffffff; padding: 11px 12px; text-align: left; font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; white-space: nowrap; }
    .pwk-table tbody td { padding: 11px 12px; border-bottom: 1px solid var(--border-subtle, #eef2f7); vertical-align: middle; }
    .pwk-kamar-name { font-weight: 700; color: var(--text-primary); }
    .pwk-kamar-meta { font-size: 11.5px; color: var(--text-muted); display: flex; gap: 6px; margin-top: 2px; }
    .pwk-badge-count { display: inline-flex; padding: 3px 9px; border-radius: 999px; font-size: 12px; font-weight: 700; background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; white-space: nowrap; }
    .pwk-row-status { font-size: 11px; margin-top: 4px; font-weight: 600; min-height: 15px; }
    @media (max-width: 768px) {
        .pwk-input, .pwk-select { font-size: 16px; }
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

    // Saat akun wali kamar dipilih, otomatis isi nama tampil jika kosong atau masih mengikuti nama akun sebelumnya
    document.querySelectorAll('.pwk-user-select').forEach(function (sel) {
        sel.addEventListener('change', function () {
            const kamarId = sel.getAttribute('data-kamar-id');
            const namaInput = document.querySelector('.pwk-nama-input[data-kamar-id="' + kamarId + '"]');
            const selectedOpt = sel.options[sel.selectedIndex];
            const userName = selectedOpt ? (selectedOpt.getAttribute('data-user-name') || '') : '';
            if (namaInput && userName) {
                namaInput.value = userName;
            }
        });
    });

    function recalcPlotted() {
        let count = 0;
        document.querySelectorAll('tr[data-kamar-row]').forEach(function (tr) {
            const kamarId = tr.getAttribute('data-kamar-row');
            const selVal = tr.querySelector('.pwk-user-select')?.value || '';
            const namaVal = (tr.querySelector('.pwk-nama-input')?.value || '').trim();
            if (selVal !== '' || namaVal !== '') count++;
        });
        const el = document.getElementById('pwkCountPlotted');
        if (el) el.textContent = String(count);
    }

    document.querySelectorAll('.pwk-save-btn').forEach(function (btn) {
        btn.addEventListener('click', async function () {
            const kamarId = btn.getAttribute('data-kamar-id');
            const url = btn.getAttribute('data-url');
            const userId = document.querySelector('.pwk-user-select[data-kamar-id="' + kamarId + '"]')?.value || '';
            const nama = document.querySelector('.pwk-nama-input[data-kamar-id="' + kamarId + '"]')?.value || '';
            const jabatan = document.querySelector('.pwk-jabatan-input[data-kamar-id="' + kamarId + '"]')?.value || '';
            const statusEl = document.getElementById('pwkStatus-' + kamarId);

            btn.disabled = true;
            const origText = btn.textContent;
            btn.textContent = 'Menyimpan...';
            if (statusEl) { statusEl.textContent = ''; statusEl.style.color = ''; }

            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        wali_kamar_user_id: userId ? parseInt(userId, 10) : null,
                        wali_kamar: nama.trim() || null,
                        jabatan_wali_kamar: jabatan.trim() || null
                    })
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    throw new Error(data.message || 'Gagal menyimpan data wali kamar.');
                }

                const namaInput = document.querySelector('.pwk-nama-input[data-kamar-id="' + kamarId + '"]');
                if (namaInput && typeof data.wali_kamar === 'string') {
                    namaInput.value = data.wali_kamar;
                }
                if (statusEl) {
                    statusEl.textContent = 'Tersimpan';
                    statusEl.style.color = '#15803d';
                }
                recalcPlotted();
                if (window.Swal) {
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: data.message, showConfirmButton: false, timer: 2200 });
                }
            } catch (err) {
                if (statusEl) {
                    statusEl.textContent = 'Gagal';
                    statusEl.style.color = '#dc2626';
                }
                if (window.Swal) {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: err.message });
                } else {
                    alert(err.message);
                }
            } finally {
                btn.disabled = false;
                btn.textContent = origText;
            }
        });
    });
});
</script>
@endsection
