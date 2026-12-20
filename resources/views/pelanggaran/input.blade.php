@extends('layouts.app')

@section('title', 'Input Pelanggaran')

@section('header-actions')
@if(!auth()->check() || auth()->user()->canDo('pelanggaran_rekap', 'view'))
<a href="{{ route('pelanggaran.rekap') }}" class="btn btn-secondary">
    Rekap Pelanggaran
</a>
@endif
@endsection

@push('styles')
<style>
    .plg-label-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 6px;
    }

    .plg-label-row .form-label {
        margin-bottom: 0;
    }

    .plg-count-badge {
        font-size: 11.5px;
        font-weight: 700;
        padding: 2px 9px;
        border-radius: 999px;
        background: rgba(0, 82, 255, 0.09);
        color: #0052FF;
        white-space: nowrap;
    }

    .plg-selected-wrap {
        display: none;
        flex-wrap: wrap;
        align-items: center;
        gap: 7px;
        margin-top: 10px;
        padding: 10px 12px;
        border-radius: 12px;
        background: var(--bg-page, #F8FAFC);
        border: 1px solid var(--border-light, #E2E8F0);
    }

    .plg-selected-wrap.has-items {
        display: flex;
    }

    .plg-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 10px;
        border-radius: 999px;
        background: #EEF2FF;
        border: 1px solid #C7D2FE;
        color: #1E3A8A;
        font-size: 12.5px;
        font-weight: 600;
        line-height: 1.2;
        max-width: 100%;
    }

    .plg-chip-kelas {
        font-size: 11px;
        font-weight: 700;
        padding: 1px 6px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.85);
        color: #4338CA;
    }

    .plg-chip-remove {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 18px;
        height: 18px;
        border-radius: 50%;
        border: none;
        background: rgba(59, 130, 246, 0.16);
        color: #1D4ED8;
        font-size: 13px;
        font-weight: 700;
        line-height: 1;
        cursor: pointer;
        padding: 0;
        transition: all 0.15s ease;
    }

    .plg-chip-remove:hover {
        background: #EF4444;
        color: #FFFFFF;
    }

    .plg-clear-all-btn {
        margin-left: auto;
        border: none;
        background: transparent;
        color: #DC2626;
        font-size: 11.5px;
        font-weight: 700;
        cursor: pointer;
        padding: 3px 6px;
        border-radius: 6px;
    }

    .plg-clear-all-btn:hover {
        background: rgba(239, 68, 68, 0.1);
    }

    .plg-ac-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .plg-ac-right {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        flex-shrink: 0;
    }

    .plg-ac-kelas {
        font-size: 11px;
        font-weight: 600;
        padding: 2px 7px;
        border-radius: 999px;
        background: var(--bg-page, #F1F5F9);
        color: var(--text-secondary, #475569);
    }

    .plg-ac-check {
        width: 18px;
        height: 18px;
        border-radius: 5px;
        border: 1.5px solid #CBD5E1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: transparent;
        background: #FFFFFF;
        transition: all 0.15s ease;
    }

    .autocomplete-item.is-picked .plg-ac-check {
        background: #0052FF;
        border-color: #0052FF;
        color: #FFFFFF;
    }

    .autocomplete-item.is-picked {
        background: rgba(0, 82, 255, 0.06);
        font-weight: 600;
    }

    .dark-mode .plg-count-badge {
        background: rgba(59, 130, 246, 0.2);
        color: #93C5FD;
    }

    .dark-mode .plg-selected-wrap {
        background: #0F172A;
        border-color: #283548;
    }

    .dark-mode .plg-chip {
        background: rgba(59, 130, 246, 0.18);
        border-color: rgba(96, 165, 250, 0.35);
        color: #DBEAFE;
    }

    .dark-mode .plg-chip-kelas {
        background: rgba(15, 23, 42, 0.65);
        color: #93C5FD;
    }

    .dark-mode .plg-chip-remove {
        background: rgba(147, 197, 253, 0.2);
        color: #DBEAFE;
    }

    .dark-mode .plg-ac-check {
        background: #1E293B;
        border-color: #475569;
    }
</style>
@endpush

@section('content')
@php
    $oldSiswaIds = old('siswa_ids', old('siswa_id') ? [old('siswa_id')] : []);
    if (!is_array($oldSiswaIds)) {
        $oldSiswaIds = [$oldSiswaIds];
    }
    $oldSiswaIds = array_values(array_unique(array_filter(array_map('intval', $oldSiswaIds))));
@endphp

<div style="display:flex; flex-direction:column; gap:18px; width:100%;">

    @if ($errors->any())
    <div class="alert-banner alert-error">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:20px;height:20px;flex-shrink:0;">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
        </svg>
        <div>
            <ul style="margin:0; padding-left:18px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
    @endif

    <div class="form-section-card" style="padding:24px 26px;">
        <form action="{{ route('pelanggaran.store') }}" method="POST" id="formInputPelanggaran" data-no-live="1">
            @csrf

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:18px; margin-bottom:18px; align-items:start;">
                <div class="form-group" style="position:relative;">
                    <div class="plg-label-row">
                        <label for="input_nama_siswa" class="form-label">Nama <span class="required-mark">*</span></label>
                        <span class="plg-count-badge" id="plgSelectedBadge">Bisa pilih lebih dari 1</span>
                    </div>
                    <div style="position:relative; display:flex; align-items:center;">
                        <input type="text" id="input_nama_siswa" class="form-control" placeholder="Ketik nama siswa (bisa tambah lebih dari 1)..." autocomplete="off" style="padding-right:34px;">
                        <div id="btn_toggle_prediksi" style="position:absolute; right:12px; cursor:pointer; color:var(--text-muted); display:flex; align-items:center; user-select:none;">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:16px;height:16px;">
                                <polyline points="6 9 12 15 18 9"></polyline>
                            </svg>
                        </div>
                    </div>
                    <div id="list_prediksi" class="autocomplete-dropdown"></div>

                    {{-- Hidden container untuk siswa_ids[] --}}
                    <div id="plgHiddenInputs"></div>

                    {{-- Chip daftar siswa terpilih --}}
                    <div id="plgSelectedChips" class="plg-selected-wrap"></div>
                </div>

                <div class="form-group">
                    <div class="plg-label-row">
                        <label for="kelas_siswa" class="form-label">Kelas</label>
                    </div>
                    <input type="text" id="kelas_siswa" class="form-control" readonly placeholder="Otomatis terisi" style="background-color:var(--nav-hover-bg); cursor:not-allowed;">
                </div>
            </div>

            <div class="form-group" style="margin-bottom:22px;">
                <label for="pelanggaran" class="form-label">Pelanggaran <span class="required-mark">*</span></label>
                <textarea name="pelanggaran" id="pelanggaran" rows="4" class="form-control" placeholder="Tulis pelanggaran..." required>{{ old('pelanggaran') }}</textarea>
            </div>

            <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;">
                <span style="font-size:12px; color:var(--text-muted);">
                    Jika memilih lebih dari 1 siswa, masing-masing akan tercatat sebagai baris tersendiri di Rekap Pelanggaran.
                </span>
                <button type="submit" class="btn btn-primary" id="btnSubmitPelanggaran" style="padding:10px 24px;">
                    Simpan
                </button>
            </div>
        </form>
    </div>

</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var dataSiswa = @json($daftarSiswa->map(fn ($s) => ['id' => (int) $s->id, 'nama' => $s->nama_lengkap, 'kelas' => $s->kelas_tampil])->values());
    var initialSelectedIds = @json($oldSiswaIds);

    var inputNama = document.getElementById('input_nama_siswa');
    var inputKelas = document.getElementById('kelas_siswa');
    var listPrediksi = document.getElementById('list_prediksi');
    var btnToggle = document.getElementById('btn_toggle_prediksi');
    var formEl = document.getElementById('formInputPelanggaran');
    var hiddenInputsWrap = document.getElementById('plgHiddenInputs');
    var chipsWrap = document.getElementById('plgSelectedChips');
    var badgeEl = document.getElementById('plgSelectedBadge');
    var submitBtn = document.getElementById('btnSubmitPelanggaran');

    if (!inputNama || !listPrediksi) return;

    var selectedList = [];
    var selectedIndex = -1;

    function isSelected(id) {
        return selectedList.some(function (s) { return Number(s.id) === Number(id); });
    }

    function syncSelectedUI() {
        hiddenInputsWrap.innerHTML = '';
        chipsWrap.innerHTML = '';

        selectedList.forEach(function (item) {
            var hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'siswa_ids[]';
            hidden.value = String(item.id);
            hiddenInputsWrap.appendChild(hidden);

            var chip = document.createElement('span');
            chip.className = 'plg-chip';

            var nameSpan = document.createElement('span');
            nameSpan.textContent = item.nama;
            chip.appendChild(nameSpan);

            if (item.kelas && item.kelas !== '-') {
                var klsSpan = document.createElement('span');
                klsSpan.className = 'plg-chip-kelas';
                klsSpan.textContent = item.kelas;
                chip.appendChild(klsSpan);
            }

            var removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'plg-chip-remove';
            removeBtn.setAttribute('aria-label', 'Hapus ' + item.nama);
            removeBtn.innerHTML = '&times;';
            removeBtn.addEventListener('click', function () {
                removeSiswa(item.id);
            });
            chip.appendChild(removeBtn);

            chipsWrap.appendChild(chip);
        });

        if (selectedList.length >= 2) {
            var clearBtn = document.createElement('button');
            clearBtn.type = 'button';
            clearBtn.className = 'plg-clear-all-btn';
            clearBtn.textContent = 'Hapus semua';
            clearBtn.addEventListener('click', function () {
                selectedList = [];
                syncSelectedUI();
                if (listPrediksi.classList.contains('is-open')) {
                    renderPrediksi(inputNama.value);
                }
            });
            chipsWrap.appendChild(clearBtn);
        }

        chipsWrap.classList.toggle('has-items', selectedList.length > 0);

        // Perbarui kotak Kelas otomatis
        if (selectedList.length === 0) {
            inputKelas.value = '';
        } else {
            var uniqKelas = [];
            selectedList.forEach(function (s) {
                var k = (s.kelas || '-').trim();
                if (k && uniqKelas.indexOf(k) === -1) {
                    uniqKelas.push(k);
                }
            });
            inputKelas.value = uniqKelas.join(', ');
        }

        if (badgeEl) {
            badgeEl.textContent = selectedList.length > 0
                ? (selectedList.length + ' siswa dipilih')
                : 'Bisa pilih lebih dari 1';
        }

        if (submitBtn) {
            submitBtn.textContent = selectedList.length > 1
                ? ('Simpan (' + selectedList.length + ' Siswa)')
                : 'Simpan';
        }

        inputNama.placeholder = selectedList.length > 0
            ? 'Tambah nama siswa lain (opsional)...'
            : 'Ketik nama siswa (bisa tambah lebih dari 1)...';
    }

    function toggleSiswa(item) {
        if (isSelected(item.id)) {
            selectedList = selectedList.filter(function (s) { return Number(s.id) !== Number(item.id); });
        } else {
            selectedList.push({
                id: Number(item.id),
                nama: item.nama,
                kelas: item.kelas || '-'
            });
        }
        syncSelectedUI();
        inputNama.value = '';
        inputNama.focus();
        renderPrediksi('');
    }

    function removeSiswa(id) {
        selectedList = selectedList.filter(function (s) { return Number(s.id) !== Number(id); });
        syncSelectedUI();
        if (listPrediksi.classList.contains('is-open')) {
            renderPrediksi(inputNama.value);
        }
    }

    function renderPrediksi(query) {
        var q = String(query || '').trim().toLowerCase();
        var filtered = dataSiswa.filter(function (s) {
            if (!q) return true;
            return s.nama.toLowerCase().indexOf(q) !== -1 || String(s.kelas || '').toLowerCase().indexOf(q) !== -1;
        });

        listPrediksi.innerHTML = '';
        selectedIndex = -1;

        if (filtered.length === 0) {
            var empty = document.createElement('div');
            empty.className = 'autocomplete-empty';
            empty.textContent = 'Siswa tidak ditemukan';
            listPrediksi.appendChild(empty);
        } else {
            filtered.forEach(function (item) {
                var picked = isSelected(item.id);
                var el = document.createElement('div');
                el.className = 'autocomplete-item plg-ac-item' + (picked ? ' is-picked' : '');
                el.setAttribute('data-id', item.id);
                el.setAttribute('data-nama', item.nama);
                el.setAttribute('data-kelas', item.kelas || '-');

                var leftSpan = document.createElement('span');
                leftSpan.textContent = item.nama;
                el.appendChild(leftSpan);

                var rightSpan = document.createElement('span');
                rightSpan.className = 'plg-ac-right';

                if (item.kelas && item.kelas !== '-') {
                    var klsBadge = document.createElement('span');
                    klsBadge.className = 'plg-ac-kelas';
                    klsBadge.textContent = item.kelas;
                    rightSpan.appendChild(klsBadge);
                }

                var checkBox = document.createElement('span');
                checkBox.className = 'plg-ac-check';
                checkBox.innerHTML = '<svg viewBox="0 0 20 20" fill="currentColor" style="width:12px;height:12px;"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>';
                rightSpan.appendChild(checkBox);

                el.appendChild(rightSpan);

                el.addEventListener('mousedown', function (e) {
                    e.preventDefault();
                    toggleSiswa(item);
                });

                listPrediksi.appendChild(el);
            });
        }

        listPrediksi.classList.add('is-open');
    }

    function tutupPrediksi() {
        listPrediksi.classList.remove('is-open');
        selectedIndex = -1;
    }

    function updateSelection(items) {
        items.forEach(function (item, idx) {
            if (idx === selectedIndex) {
                item.classList.add('is-selected');
                item.scrollIntoView({ block: 'nearest' });
            } else {
                item.classList.remove('is-selected');
            }
        });
    }

    // Restore old selections if validation returned
    if (Array.isArray(initialSelectedIds) && initialSelectedIds.length > 0) {
        initialSelectedIds.forEach(function (oldId) {
            var oldMatch = dataSiswa.find(function (s) { return Number(s.id) === Number(oldId); });
            if (oldMatch && !isSelected(oldMatch.id)) {
                selectedList.push({
                    id: Number(oldMatch.id),
                    nama: oldMatch.nama,
                    kelas: oldMatch.kelas || '-'
                });
            }
        });
    }
    syncSelectedUI();

    inputNama.addEventListener('input', function () {
        renderPrediksi(this.value);
    });

    inputNama.addEventListener('focus', function () {
        renderPrediksi(this.value);
    });

    if (btnToggle) {
        btnToggle.addEventListener('click', function (e) {
            e.stopPropagation();
            if (listPrediksi.classList.contains('is-open')) {
                tutupPrediksi();
            } else {
                inputNama.focus();
                renderPrediksi(inputNama.value);
            }
        });
    }

    inputNama.addEventListener('keydown', function (e) {
        var items = listPrediksi.querySelectorAll('.autocomplete-item');
        if (!listPrediksi.classList.contains('is-open') || items.length === 0) {
            if (e.key === 'ArrowDown') {
                renderPrediksi(this.value);
            }
            return;
        }

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            selectedIndex = (selectedIndex + 1) % items.length;
            updateSelection(items);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            selectedIndex = (selectedIndex - 1 + items.length) % items.length;
            updateSelection(items);
        } else if (e.key === 'Enter') {
            e.preventDefault();
            var targetIdx = selectedIndex >= 0 && selectedIndex < items.length ? selectedIndex : 0;
            var it = items[targetIdx];
            if (it) {
                toggleSiswa({
                    id: it.getAttribute('data-id'),
                    nama: it.getAttribute('data-nama'),
                    kelas: it.getAttribute('data-kelas')
                });
            }
        } else if (e.key === 'Escape') {
            tutupPrediksi();
        }
    });

    document.addEventListener('click', function (e) {
        if (
            !inputNama.contains(e.target) &&
            !listPrediksi.contains(e.target) &&
            (!btnToggle || !btnToggle.contains(e.target)) &&
            (!chipsWrap || !chipsWrap.contains(e.target))
        ) {
            tutupPrediksi();
        }
    });

    if (formEl) {
        formEl.addEventListener('submit', function (e) {
            // Jika user mengetik nama persis 1 siswa tanpa sempat klik chip, bantu tambahkan otomatis
            if (selectedList.length === 0 && inputNama.value.trim() !== '') {
                var exact = dataSiswa.find(function (s) {
                    return s.nama.toLowerCase() === inputNama.value.trim().toLowerCase();
                });
                if (exact) {
                    selectedList.push({ id: Number(exact.id), nama: exact.nama, kelas: exact.kelas || '-' });
                    syncSelectedUI();
                }
            }

            if (selectedList.length === 0) {
                e.preventDefault();
                inputNama.focus();
                renderPrediksi(inputNama.value);
            }
        });
    }
});
</script>
@endpush
@endsection
