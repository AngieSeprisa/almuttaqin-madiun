@extends('layouts.app')

@section('title', 'Kurikulum Pengajian')

@section('header-actions')
@if($selectedKelas)
<div class="pk-header-actions">
    <form method="POST" action="{{ route('kurikulum-pengajian.seed-lambatan') }}" style="margin:0;" onsubmit="return confirm('Tambahkan 13 materi contoh standar (Al-Qur\'an Juz 18-30, kitab hadist & materi pendukung) ke {{ $selectedKelas->nama_kelas }}?');">
        @csrf
        <input type="hidden" name="kelas_pengajian_id" value="{{ $selectedKelas->id }}">
        <button type="submit" class="btn btn-secondary btn-sm">Muat Template Standar</button>
    </form>
    @if($kelasList->count() > 1)
        <button type="button" class="btn btn-secondary btn-sm" onclick="document.getElementById('pkCopyModal').style.display='flex'">Salin dari Kelas Lain</button>
    @endif
    <button type="button" class="btn btn-primary btn-sm" onclick="openKurikulumModal()">+ Tambah Materi</button>
</div>
@endif
@endsection

@section('content')
<div class="pk-page">

    {{-- Tab Pill Pilih Kelas Pengajian --}}
    <div class="pk-kelas-pills">
        @foreach($kelasList as $kls)
            @php
                $isActive = $selectedKelas && (int) $selectedKelas->id === (int) $kls->id;
                $cnt = (int) ($kurikulumCounts[$kls->id] ?? 0);
            @endphp
            <a href="{{ route('kurikulum-pengajian.index', ['kelas_pengajian_id' => $kls->id]) }}"
               class="pk-kelas-pill {{ $isActive ? 'is-active' : '' }}">
                <span>{{ $kls->nama_kelas }}</span>
                <span class="pk-pill-badge">{{ $cnt }}</span>
            </a>
        @endforeach
    </div>

    @if(!$selectedKelas)
        <div class="pk-card" style="padding:36px; text-align:center; color:var(--text-muted);">
            Belum ada Kelas Pengajian pada lokasi ini. Silakan buat kelas pengajian di menu <strong>Plotting Pengajian</strong>.
        </div>
    @else
        <div class="pk-card">
            <div class="pk-card-header">
                <div>
                    <h2 class="pk-card-title">Daftar Materi Kurikulum — {{ $selectedKelas->nama_kelas }}</h2>
                    <div class="pk-card-sub">
                        Total {{ $kurikulumItems->count() }} materi &bull; {{ number_format((int) $kurikulumItems->sum('jumlah_halaman')) }} total halaman
                    </div>
                </div>
                <a href="{{ route('pondok.rapor.index', ['kelas_pengajian_id' => $selectedKelas->id]) }}" class="btn btn-secondary btn-sm">
                    Buka Rapor Pondok &rarr;
                </a>
            </div>

            <div class="pk-table-wrap">
                <table class="pk-table">
                    <thead>
                        <tr>
                            <th style="width:60px; text-align:center;">Urut</th>
                            <th>Nama Materi (Tampil di Rapor)</th>
                            <th style="width:130px; text-align:center;">Jumlah Halaman</th>
                            <th style="min-width:210px;">Sinkronisasi Capaian Materi</th>
                            <th style="width:150px; text-align:center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($kurikulumItems as $item)
                            <tr>
                                <td style="text-align:center; font-weight:700; color:var(--text-muted);">{{ $item->urutan }}</td>
                                <td>
                                    <div style="font-weight:700; color:var(--text-primary);">{{ $item->nama_materi_tampil }}</div>
                                    @if($item->materi)
                                        <div style="font-size:11.5px; color:var(--text-muted);">Tertaut ke Daftar Materi: {{ $item->materi->nama_materi }}</div>
                                    @endif
                                </td>
                                <td style="text-align:center; font-weight:700;">{{ $item->jumlah_halaman }}</td>
                                <td>
                                    @if($item->sumber_capaian === 'quran_juz_range')
                                        <span class="pk-badge pk-badge-emerald">{{ $item->sumber_label }}</span>
                                    @elseif($item->sumber_capaian === 'hadist')
                                        <span class="pk-badge pk-badge-blue">{{ $item->sumber_label }}</span>
                                    @else
                                        <span class="pk-badge pk-badge-slate">Input Manual</span>
                                    @endif
                                </td>
                                <td style="text-align:center;">
                                    <div style="display:inline-flex; gap:6px;">
                                        <button type="button"
                                                class="btn btn-secondary btn-sm"
                                                onclick='openKurikulumModal(@json($item))'>
                                            Edit
                                        </button>
                                        <form method="POST" action="{{ route('kurikulum-pengajian.destroy', $item->id) }}" style="margin:0;" onsubmit="return confirm('Hapus materi {{ addslashes($item->nama_materi_tampil) }} dari kurikulum?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="text-align:center; padding:36px; color:var(--text-muted);">
                                    Kurikulum materi untuk <strong>{{ $selectedKelas->nama_kelas }}</strong> masih kosong.<br>
                                    Klik <strong>+ Tambah Materi</strong> atau <strong>Muat Template Standar</strong> untuk memulai.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>

@if($selectedKelas)
{{-- Modal Tambah / Edit Materi Kurikulum --}}
<div id="pkItemModal" class="pk-modal-backdrop" style="display:none;">
    <div class="pk-modal">
        <div class="pk-modal-head">
            <h3 id="pkModalTitle">Tambah Materi Kurikulum</h3>
            <button type="button" class="pk-modal-close" onclick="closeKurikulumModal()">&times;</button>
        </div>
        <form id="pkItemForm" method="POST" action="{{ route('kurikulum-pengajian.store') }}">
            @csrf
            <input type="hidden" name="_method" id="pkFormMethod" value="POST">
            <input type="hidden" name="kelas_pengajian_id" value="{{ $selectedKelas->id }}">

            <div class="pk-modal-body">
                <div class="pk-field">
                    <label>Sumber Materi &amp; Sinkronisasi Capaian</label>
                    <select name="sumber_capaian" id="pkSumberSelect" class="pk-input" onchange="syncSumberFields()">
                        <option value="hadist">Kitab Al-Hadist (Tersambung Capaian Materi)</option>
                        <option value="quran_juz_range">Al-Qur'an / Rentang Juz (Tersambung Capaian Materi)</option>
                        <option value="manual">Materi Khusus / Manual (cth: Pegon, Tata Krama)</option>
                    </select>
                </div>

                @php
                    $existingMateriIds = $kurikulumItems->pluck('pondok_materi_id')->filter()->map(fn($v) => (int) $v)->all();
                @endphp

                {{-- Mode TAMBAH: Multi-select checklist Kitab Al-Hadist --}}
                <div class="pk-field" id="pkHadistMultiWrap">
                    <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:6px;">
                        <label style="margin:0;">Pilih Kitab Al-Hadist (Bisa pilih lebih dari 1)</label>
                        <span id="pkHadistSelectedBadge" class="pk-badge pk-badge-blue">0 kitab dipilih</span>
                    </div>
                    <div class="pk-multi-toolbar">
                        <input type="text" id="pkHadistSearch" class="pk-input" style="padding:6px 10px; font-size:13px;" placeholder="Cari nama kitab..." oninput="filterHadistChecklist()">
                        <button type="button" class="pk-mini-btn" onclick="toggleAllVisibleHadist(true)">Pilih Semua</button>
                        <button type="button" class="pk-mini-btn" onclick="toggleAllVisibleHadist(false)">Bersihkan</button>
                    </div>
                    <div class="pk-checklist-box" id="pkHadistChecklist">
                        @forelse($materiHadistList as $mh)
                            @php $alreadyIn = in_array((int) $mh->id, $existingMateriIds, true); @endphp
                            <label class="pk-check-row {{ $alreadyIn ? 'is-existing' : '' }}" data-search="{{ mb_strtolower($mh->nama_materi) }}">
                                <input type="checkbox"
                                       name="pondok_materi_ids[]"
                                       value="{{ $mh->id }}"
                                       class="js-hadist-cb"
                                       data-nama="{{ $mh->nama_materi }}"
                                       data-hal="{{ $mh->jumlah_halaman }}"
                                       data-existing="{{ $alreadyIn ? '1' : '0' }}"
                                       onchange="syncHadistMultiState()">
                                <span class="pk-check-name">{{ $mh->nama_materi }}</span>
                                <span class="pk-check-meta">
                                    {{ $mh->jumlah_halaman }} hal
                                    @if($alreadyIn)
                                        <em class="pk-existing-tag">Sudah ada</em>
                                    @endif
                                </span>
                            </label>
                        @empty
                            <div style="padding:12px; text-align:center; font-size:12.5px; color:var(--text-muted);">
                                Belum ada kitab Al-Hadist di Daftar Materi.
                            </div>
                        @endforelse
                    </div>
                    <div id="pkMultiInfoBanner" class="pk-multi-info" style="display:none;"></div>
                </div>

                {{-- Mode EDIT: Single dropdown Kitab Al-Hadist --}}
                <div class="pk-field" id="pkHadistSingleWrap" style="display:none;">
                    <label>Pilih Kitab Al-Hadist (dari Daftar Materi)</label>
                    <select id="pkHadistPicker" class="pk-input" onchange="applyPickedHadist()">
                        <option value="">-- Pilih kitab (atau biarkan kosong) --</option>
                        @foreach($materiHadistList as $mh)
                            <option value="{{ $mh->id }}" data-nama="{{ $mh->nama_materi }}" data-hal="{{ $mh->jumlah_halaman }}">
                                {{ $mh->nama_materi }} ({{ $mh->jumlah_halaman }} hal)
                            </option>
                        @endforeach
                    </select>
                </div>

                <div id="pkQuranPickerWrap" style="display:none;">
                    <div class="pk-field">
                        <label>Paket Al-Qur'an (Opsional — dari Daftar Materi)</label>
                        <select id="pkQuranPicker" class="pk-input" onchange="applyPickedQuran()">
                            <option value="">-- Rentang Juz Custom --</option>
                            @foreach($materiQuranList as $mq)
                                <option value="{{ $mq->id }}"
                                        data-nama="{{ $mq->nama_materi }}"
                                        data-hal="{{ $mq->jumlah_halaman }}"
                                        data-paket="{{ $mq->paket_quran }}">
                                    {{ $mq->nama_materi }} ({{ $mq->jumlah_halaman }} hal)
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="pk-grid-2">
                        <div class="pk-field">
                            <label>Juz Awal</label>
                            <input type="number" name="juz_awal" id="pkJuzAwal" min="1" max="30" value="18" class="pk-input" oninput="updateJuzPreview()">
                        </div>
                        <div class="pk-field">
                            <label>Juz Akhir</label>
                            <input type="number" name="juz_akhir" id="pkJuzAkhir" min="1" max="30" value="30" class="pk-input" oninput="updateJuzPreview()">
                        </div>
                    </div>
                </div>

                <input type="hidden" name="pondok_materi_id" id="pkPondokMateriId" value="">

                <div id="pkSingleMetaFields">
                    <div class="pk-field" style="margin-bottom:12px;">
                        <label>Nama Materi yang Tampil di Rapor <span style="color:#dc2626;">*</span></label>
                        <input type="text" name="nama_materi_tampil" id="pkNamaMateri" required maxlength="180" class="pk-input" placeholder="cth: Al Quran : Juz 18-30 / K. Sholah / Tata Krama">
                    </div>

                    <div class="pk-grid-2">
                        <div class="pk-field">
                            <label>Jumlah Halaman <span style="color:#dc2626;">*</span></label>
                            <input type="number" name="jumlah_halaman" id="pkJumlahHalaman" required min="1" max="5000" value="100" class="pk-input">
                        </div>
                        <div class="pk-field">
                            <label>Nomor Urut</label>
                            <input type="number" name="urutan" id="pkUrutan" min="1" max="999" value="{{ $kurikulumItems->count() + 1 }}" class="pk-input">
                        </div>
                    </div>
                </div>
            </div>

            <div class="pk-modal-foot">
                <button type="button" class="btn btn-secondary btn-sm" onclick="closeKurikulumModal()">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm" id="pkSubmitBtn">Simpan Materi</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Salin Kurikulum dari Kelas Lain --}}
@if($kelasList->count() > 1)
<div id="pkCopyModal" class="pk-modal-backdrop" style="display:none;">
    <div class="pk-modal">
        <div class="pk-modal-head">
            <h3>Salin Kurikulum ke {{ $selectedKelas->nama_kelas }}</h3>
            <button type="button" class="pk-modal-close" onclick="document.getElementById('pkCopyModal').style.display='none'">&times;</button>
        </div>
        <form method="POST" action="{{ route('kurikulum-pengajian.copy') }}">
            @csrf
            <input type="hidden" name="target_kelas_id" value="{{ $selectedKelas->id }}">
            <div class="pk-modal-body">
                <div class="pk-field">
                    <label>Ambil Daftar Materi dari Kelas:</label>
                    <select name="source_kelas_id" class="pk-input" required>
                        @foreach($kelasList as $kls)
                            @if((int) $kls->id !== (int) $selectedKelas->id)
                                <option value="{{ $kls->id }}">{{ $kls->nama_kelas }} ({{ $kurikulumCounts[$kls->id] ?? 0 }} materi)</option>
                            @endif
                        @endforeach
                    </select>
                </div>
                <label style="display:flex; align-items:center; gap:8px; font-size:13px; color:var(--text-secondary); cursor:pointer;">
                    <input type="checkbox" name="replace_existing" value="1">
                    <span>Ganti semua materi yang sudah ada di {{ $selectedKelas->nama_kelas }}</span>
                </label>
            </div>
            <div class="pk-modal-foot">
                <button type="button" class="btn btn-secondary btn-sm" onclick="document.getElementById('pkCopyModal').style.display='none'">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Salin Kurikulum</button>
            </div>
        </form>
    </div>
</div>
@endif
@endif

<style>
    .pk-page { width: 100%; max-width: none; margin: 0; }
    .pk-header-actions { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
    .pk-kelas-pills { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 16px; background: var(--bg-surface); padding: 8px; border-radius: 14px; border: 1px solid var(--border-light); }
    .pk-kelas-pill { display: inline-flex; align-items: center; gap: 8px; padding: 7px 14px; border-radius: 10px; font-size: 13px; font-weight: 600; color: var(--text-secondary); text-decoration: none; border: 1px solid transparent; transition: all .15s; }
    .pk-kelas-pill:hover { background: var(--bg-main, #f8fafc); color: var(--text-primary); }
    .pk-kelas-pill.is-active { background: #ffffff; color: #1d4ed8; border-color: #3b82f6; box-shadow: 0 1px 4px rgba(59,130,246,0.16); }
    .pk-pill-badge { background: #e2e8f0; color: #334155; font-size: 11px; font-weight: 700; padding: 1px 7px; border-radius: 999px; }
    .pk-kelas-pill.is-active .pk-pill-badge { background: #dbeafe; color: #1d4ed8; }
    .pk-card { background: var(--bg-surface); border: 1px solid var(--border-light); border-radius: 16px; overflow: hidden; box-shadow: 0 2px 10px rgba(15,23,42,0.04); }
    .pk-card-header { padding: 14px 18px; border-bottom: 1px solid var(--border-light); display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
    .pk-card-title { margin: 0; font-size: 15.5px; font-weight: 700; color: var(--text-primary); }
    .pk-card-sub { font-size: 12px; color: var(--text-muted); margin-top: 2px; }
    .pk-table-wrap { overflow-x: auto; }
    .pk-table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
    .pk-table thead th { background: #102a56; color: #ffffff; padding: 11px 14px; text-align: left; font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; }
    .pk-table tbody td { padding: 11px 14px; border-bottom: 1px solid var(--border-subtle, #eef2f7); vertical-align: middle; }
    .pk-badge { display: inline-flex; padding: 3px 9px; border-radius: 999px; font-size: 11.5px; font-weight: 700; }
    .pk-badge-emerald { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
    .pk-badge-blue { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
    .pk-badge-slate { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }
    .pk-modal-backdrop { position: fixed; inset: 0; background: rgba(15,23,42,0.52); z-index: 1200; align-items: center; justify-content: center; padding: 16px; }
    .pk-modal { background: var(--bg-surface, #fff); border-radius: 16px; width: 100%; max-width: 580px; max-height: 92vh; display: flex; flex-direction: column; overflow: hidden; box-shadow: 0 20px 50px rgba(15,23,42,0.28); }
    .pk-modal-head { padding: 14px 18px; border-bottom: 1px solid var(--border-light); display: flex; justify-content: space-between; align-items: center; }
    .pk-modal-head h3 { margin: 0; font-size: 16px; font-weight: 800; }
    .pk-modal-close { border: none; background: none; font-size: 22px; color: var(--text-muted); cursor: pointer; }
    .pk-modal-body { padding: 16px 18px; display: flex; flex-direction: column; gap: 12px; overflow-y: auto; }
    .pk-modal-foot { padding: 12px 18px; border-top: 1px solid var(--border-light); display: flex; justify-content: flex-end; gap: 8px; }
    .pk-field label { display: block; font-size: 12.5px; font-weight: 700; color: var(--text-secondary); margin-bottom: 5px; }
    .pk-input { width: 100%; padding: 8px 11px; border: 1px solid var(--border-light); border-radius: 9px; font-size: 14px; background: var(--bg-surface); color: var(--text-primary); }
    .pk-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .pk-multi-toolbar { display: flex; gap: 6px; align-items: center; margin-bottom: 8px; }
    .pk-mini-btn { padding: 6px 10px; font-size: 12px; font-weight: 700; border-radius: 8px; border: 1px solid var(--border-light); background: #fff; color: var(--text-secondary); cursor: pointer; white-space: nowrap; }
    .pk-mini-btn:hover { background: #eff6ff; border-color: #3b82f6; color: #1d4ed8; }
    .pk-checklist-box { border: 1px solid var(--border-light); border-radius: 10px; max-height: 220px; overflow-y: auto; background: #fafcff; }
    .pk-check-row { display: flex !important; align-items: center; gap: 9px; padding: 8px 11px; margin: 0 !important; border-bottom: 1px solid #eef2f7; cursor: pointer; font-weight: 500 !important; }
    .pk-check-row:last-child { border-bottom: none; }
    .pk-check-row:hover { background: #eff6ff; }
    .pk-check-row.is-existing { opacity: 0.7; background: #f8fafc; }
    .pk-check-name { flex: 1; font-size: 13px; color: var(--text-primary); font-weight: 600; }
    .pk-check-meta { font-size: 12px; color: var(--text-muted); white-space: nowrap; display: inline-flex; align-items: center; gap: 6px; }
    .pk-existing-tag { font-style: normal; font-size: 10.5px; font-weight: 700; padding: 1px 6px; border-radius: 999px; background: #e2e8f0; color: #475569; }
    .pk-multi-info { margin-top: 8px; padding: 9px 12px; border-radius: 9px; background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; font-size: 12.5px; line-height: 1.45; }
    @media (max-width: 768px) { .pk-input { font-size: 16px; } }
</style>

<script>
const storeUrl = @json(route('kurikulum-pengajian.store'));
const updateUrlTpl = @json(route('kurikulum-pengajian.update', ['kurikulum' => '__ID__']));
const defaultNextUrutan = {{ $kurikulumItems->count() + 1 }};

let pkIsEditMode = false;

function syncSumberFields() {
    const val = document.getElementById('pkSumberSelect').value;
    document.getElementById('pkHadistMultiWrap').style.display = (val === 'hadist' && !pkIsEditMode) ? 'block' : 'none';
    document.getElementById('pkHadistSingleWrap').style.display = (val === 'hadist' && pkIsEditMode) ? 'block' : 'none';
    document.getElementById('pkQuranPickerWrap').style.display = val === 'quran_juz_range' ? 'block' : 'none';
    if (val === 'manual') {
        document.getElementById('pkPondokMateriId').value = '';
    }
    syncHadistMultiState();
}

function filterHadistChecklist() {
    const q = (document.getElementById('pkHadistSearch')?.value || '').trim().toLowerCase();
    document.querySelectorAll('#pkHadistChecklist .pk-check-row').forEach(function (row) {
        const hay = row.getAttribute('data-search') || '';
        row.style.display = (!q || hay.includes(q)) ? 'flex' : 'none';
    });
}

function toggleAllVisibleHadist(checked) {
    document.querySelectorAll('#pkHadistChecklist .pk-check-row').forEach(function (row) {
        if (row.style.display === 'none') return;
        const cb = row.querySelector('.js-hadist-cb');
        if (!cb) return;
        if (checked && cb.getAttribute('data-existing') === '1') return;
        cb.checked = checked;
    });
    syncHadistMultiState();
}

function syncHadistMultiState() {
    const val = document.getElementById('pkSumberSelect').value;
    const isMultiMode = (val === 'hadist' && !pkIsEditMode);
    const checked = isMultiMode ? Array.from(document.querySelectorAll('#pkHadistChecklist .js-hadist-cb:checked')) : [];
    const badge = document.getElementById('pkHadistSelectedBadge');
    const info = document.getElementById('pkMultiInfoBanner');
    const singleWrap = document.getElementById('pkSingleMetaFields');
    const namaInput = document.getElementById('pkNamaMateri');
    const halInput = document.getElementById('pkJumlahHalaman');
    const submitBtn = document.getElementById('pkSubmitBtn');

    if (badge) badge.textContent = checked.length + ' kitab dipilih';

    if (isMultiMode && checked.length >= 2) {
        if (singleWrap) singleWrap.style.display = 'none';
        if (namaInput) namaInput.required = false;
        if (halInput) halInput.required = false;
        if (info) {
            info.style.display = 'block';
            info.innerHTML = '<strong>' + checked.length + ' kitab Al-Hadist dipilih.</strong> Nama kitab dan jumlah halaman akan diisi otomatis sesuai Daftar Materi lalu ditambahkan berurutan sekaligus.';
        }
        if (submitBtn) submitBtn.textContent = 'Simpan ' + checked.length + ' Kitab';
    } else {
        if (singleWrap) singleWrap.style.display = 'block';
        if (namaInput) namaInput.required = true;
        if (halInput) halInput.required = true;
        if (info) info.style.display = 'none';
        if (submitBtn) submitBtn.textContent = 'Simpan Materi';

        if (isMultiMode && checked.length === 1) {
            const cb = checked[0];
            document.getElementById('pkPondokMateriId').value = cb.value;
            if (namaInput) namaInput.value = cb.getAttribute('data-nama') || '';
            if (halInput) halInput.value = cb.getAttribute('data-hal') || 100;
        }
    }
}

function applyPickedHadist() {
    const sel = document.getElementById('pkHadistPicker');
    const opt = sel.options[sel.selectedIndex];
    document.getElementById('pkPondokMateriId').value = sel.value || '';
    if (opt && sel.value) {
        document.getElementById('pkNamaMateri').value = opt.getAttribute('data-nama') || '';
        document.getElementById('pkJumlahHalaman').value = opt.getAttribute('data-hal') || 100;
    }
}

function applyPickedQuran() {
    const sel = document.getElementById('pkQuranPicker');
    const opt = sel.options[sel.selectedIndex];
    document.getElementById('pkPondokMateriId').value = sel.value || '';
    if (opt && sel.value) {
        const paket = opt.getAttribute('data-paket') || '';
        const hal = opt.getAttribute('data-hal') || 604;
        if (paket === 'lambatan') {
            document.getElementById('pkJuzAwal').value = 18;
            document.getElementById('pkJuzAkhir').value = 30;
            document.getElementById('pkNamaMateri').value = 'Al Quran : Juz 18-30';
        } else if (paket === 'cepatan') {
            document.getElementById('pkJuzAwal').value = 1;
            document.getElementById('pkJuzAkhir').value = 17;
            document.getElementById('pkNamaMateri').value = 'Al Quran : Juz 1-17';
        } else {
            document.getElementById('pkJuzAwal').value = 1;
            document.getElementById('pkJuzAkhir').value = 30;
            document.getElementById('pkNamaMateri').value = 'Al Quran : Juz 1-30';
        }
        document.getElementById('pkJumlahHalaman').value = hal;
    }
}

function updateJuzPreview() {
    const awal = Math.max(1, Math.min(30, parseInt(document.getElementById('pkJuzAwal').value || '1', 10)));
    const akhir = Math.max(awal, Math.min(30, parseInt(document.getElementById('pkJuzAkhir').value || String(awal), 10)));
    if (!document.getElementById('pkQuranPicker').value) {
        let total = 0;
        for (let j = awal; j <= akhir; j++) {
            if (j === 1) total += 21;
            else if (j === 30) total += 23;
            else total += 20;
        }
        document.getElementById('pkJumlahHalaman').value = total;
        document.getElementById('pkNamaMateri').value = awal === akhir ? ('Al Quran : Juz ' + awal) : ('Al Quran : Juz ' + awal + '-' + akhir);
    }
}

function openKurikulumModal(item = null) {
    const form = document.getElementById('pkItemForm');
    const title = document.getElementById('pkModalTitle');
    const methodEl = document.getElementById('pkFormMethod');

    if (item) {
        pkIsEditMode = true;
        title.textContent = 'Edit Materi Kurikulum';
        form.action = updateUrlTpl.replace('__ID__', String(item.id));
        methodEl.value = 'PUT';
        document.querySelectorAll('#pkHadistChecklist .js-hadist-cb').forEach(cb => cb.checked = false);
        document.getElementById('pkSumberSelect').value = item.sumber_capaian || 'manual';
        document.getElementById('pkPondokMateriId').value = item.pondok_materi_id || '';
        document.getElementById('pkHadistPicker').value = item.sumber_capaian === 'hadist' ? (item.pondok_materi_id || '') : '';
        document.getElementById('pkQuranPicker').value = item.sumber_capaian === 'quran_juz_range' ? (item.pondok_materi_id || '') : '';
        document.getElementById('pkJuzAwal').value = item.juz_awal || 1;
        document.getElementById('pkJuzAkhir').value = item.juz_akhir || 30;
        document.getElementById('pkNamaMateri').value = item.nama_materi_tampil || '';
        document.getElementById('pkJumlahHalaman').value = item.jumlah_halaman || 1;
        document.getElementById('pkUrutan').value = item.urutan || 1;
    } else {
        pkIsEditMode = false;
        title.textContent = 'Tambah Materi Kurikulum';
        form.action = storeUrl;
        methodEl.value = 'POST';
        document.querySelectorAll('#pkHadistChecklist .js-hadist-cb').forEach(cb => cb.checked = false);
        const searchEl = document.getElementById('pkHadistSearch');
        if (searchEl) { searchEl.value = ''; filterHadistChecklist(); }
        document.getElementById('pkSumberSelect').value = 'hadist';
        document.getElementById('pkPondokMateriId').value = '';
        document.getElementById('pkHadistPicker').value = '';
        document.getElementById('pkQuranPicker').value = '';
        document.getElementById('pkJuzAwal').value = 18;
        document.getElementById('pkJuzAkhir').value = 30;
        document.getElementById('pkNamaMateri').value = '';
        document.getElementById('pkJumlahHalaman').value = 100;
        document.getElementById('pkUrutan').value = defaultNextUrutan;
    }

    document.getElementById('pkSumberSelect').dispatchEvent(new Event('change', { bubbles: true }));
    syncSumberFields();
    document.getElementById('pkItemModal').style.display = 'flex';
}

function closeKurikulumModal() {
    document.getElementById('pkItemModal').style.display = 'none';
}
</script>
@endsection
