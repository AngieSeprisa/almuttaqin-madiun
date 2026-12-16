@extends('layouts.app')

@section('title', $categoryPage['title'])
@section('body_class', 'is-mobile-menu-page')

@section('page_header')
<!-- Custom Mobile Category App Header -->
@endsection

@section('content')
@php
    $authUser = auth()->user();
    $accessibleLembagas = $authUser ? $authUser->accessibleLembagas() : collect();
    $currentLembaga = $authUser ? $authUser->currentLembaga() : null;
    $pondokCtx = $authUser ? \App\Support\PondokLokasi::resolveContext($authUser) : null;
@endphp

<div class="mcat-page" id="mobileCategoryPage" data-category-page="{{ $categoryPage['key'] }}">
    {{-- Header Minimalis Persis Referensi: Tombol Kembali ← + Judul di Tengah --}}
    <div class="mcat-topbar">
        <a href="{{ route('beranda') }}"
           class="mcat-back-btn"
           id="mcatBackBtn"
           aria-label="Kembali">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
        </a>
        <h1 class="mcat-topbar-title">{{ $categoryPage['title'] }}</h1>
        <span class="mcat-topbar-spacer" aria-hidden="true"></span>
    </div>

    {{-- Kotak Pencarian Instan ("Kamu lagi cari menu apa?") --}}
    <div class="mcat-search-area">
        <div class="mcat-search-box">
            <svg class="mcat-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
            <input type="text"
                   id="mcatSearchInput"
                   class="mcat-search-input"
                   placeholder="Kamu lagi cari menu apa?"
                   autocomplete="off"
                   aria-label="Cari menu">
            <button type="button"
                    id="mcatSearchClear"
                    class="mcat-search-clear"
                    aria-label="Hapus pencarian"
                    style="display:none;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>
    </div>

    {{-- Pemilih Ruang Lembaga (Dropdown Ringkas — Khusus Akun Multi-Lembaga di Halaman Pengaturan) --}}
    @if(!empty($categoryPage['show_room_switcher']) && $authUser && $currentLembaga && $accessibleLembagas->count() > 1)
    <section class="mcat-section mcat-room-section" id="mobileRoomSwitcher">
        <div class="mcat-section-title">Ruang Lembaga Aktif</div>
        <div class="mcat-room-dd" id="mobileRoomDropdownWrap">
            <button type="button"
                    class="mcat-room-dd-trigger"
                    id="mobileRoomDropdownBtn"
                    aria-haspopup="listbox"
                    aria-expanded="false"
                    aria-controls="mobileRoomDropdownMenu">
                <span class="mcat-room-dd-value">{{ $currentLembaga->brand_title }}</span>
                <span class="mcat-room-dd-chevron" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </span>
            </button>
            <div class="mcat-room-dd-menu" id="mobileRoomDropdownMenu" role="listbox" aria-label="Pilih Ruang Lembaga">
                @foreach($accessibleLembagas as $lem)
                    <a href="{{ route('switch-lembaga', ['kode' => $lem->kode]) }}"
                       class="mcat-room-dd-item {{ $currentLembaga->kode === $lem->kode ? 'is-active' : '' }}"
                       role="option"
                       aria-selected="{{ $currentLembaga->kode === $lem->kode ? 'true' : 'false' }}">
                        <span>{{ $lem->brand_title }}</span>
                        @if($currentLembaga->kode === $lem->kode)
                            <svg class="mcat-room-dd-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 6 9 17 4 12"></polyline>
                            </svg>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    {{-- Pemilih Lokasi Pondok (Khusus Yayasan / Pengurus Lintas Lokasi di halaman Pengaturan) --}}
    @if($categoryPage['key'] === 'pengaturan' && $pondokCtx && $pondokCtx['can_switch_lokasi'])
    @php $curLokMobile = $pondokCtx['single_lokasi'] ?? 'semua'; @endphp
    <section class="mcat-section {{ (!empty($categoryPage['show_room_switcher']) && $accessibleLembagas->count() > 1) ? 'has-divider' : '' }}" id="mobileLokasiSwitcher">
        <div class="mcat-section-title">Lokasi Asrama Pondok</div>
        <div style="display:grid; grid-template-columns:repeat(3,1fr); gap:6px; background:var(--bg-body,#f1f5f9); border:1px solid var(--border-color,#e2e8f0); border-radius:12px; padding:4px;">
            @foreach(['semua' => 'Semua', 'pondok' => 'Pondok', 'rusun' => 'Rusun Santri'] as $lokKey => $lokLabel)
                <a href="{{ route('switch-lokasi-pondok', ['lokasi' => $lokKey]) }}"
                   style="text-align:center; font-size:12.5px; font-weight:{{ $curLokMobile === $lokKey ? '700' : '600' }}; padding:8px 6px; border-radius:9px; text-decoration:none; {{ $curLokMobile === $lokKey ? 'background:var(--bg-surface,#fff); color:#1d4ed8; box-shadow:0 1px 3px rgba(15,23,42,0.08); border:1px solid #bfdbfe;' : 'color:var(--text-muted,#64748b); border:1px solid transparent;' }}">
                    {{ $lokLabel }}
                </a>
            @endforeach
        </div>
    </section>
    @endif

    {{-- Daftar Grup Menu (Grid 4 Kolom Lingkaran Pastel Warna-Warni) --}}
    <div id="mcatPrimaryGroups">
        @foreach($categoryPage['groups'] as $groupIndex => $group)
            <section class="mcat-section {{ ($groupIndex > 0 || (!empty($categoryPage['show_room_switcher']) && $accessibleLembagas->count() > 1)) ? 'has-divider' : '' }}"
                     data-mcat-group>
                <h2 class="mcat-section-title">{{ $group['label'] }}</h2>

                <div class="mcat-icon-grid">
                    @foreach($group['items'] as $item)
                        @php
                            $shortLabel = $item['short_label'] ?? $item['label'];
                            $tone = $item['tone'] ?? 'blue';
                            $iconKey = $item['icon'] ?? $group['icon'] ?? 'beranda';
                            $searchTokens = mb_strtolower(trim($item['label'] . ' ' . $shortLabel . ' ' . $group['label']));
                        @endphp
                        <a href="{{ $item['url'] }}"
                           class="mcat-icon-tile {{ !empty($item['is_active']) ? 'is-active' : '' }}"
                           title="{{ $item['title'] ?? $item['label'] }}"
                           data-mcat-item
                           data-mcat-search="{{ $searchTokens }}">
                            <span class="mcat-icon-circle mcat-tone-{{ $tone }}">
                                {!! \App\Support\NavigationMenu::iconSvg($iconKey) !!}
                                @if(!empty($item['badge']))
                                    <span class="mcat-icon-badge">{{ $item['badge'] > 9 ? '9+' : $item['badge'] }}</span>
                                @endif
                            </span>
                            <span class="mcat-icon-label">{{ $shortLabel }}</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

    {{-- Seksi Pencarian Lintas Kategori ("Menu di Kategori Lain") --}}
    @if(!empty($categoryPage['other_items']))
    <section class="mcat-section has-divider" id="mcatOtherSection" style="display:none;">
        <h2 class="mcat-section-title">Menu di Kategori Lain</h2>
        <div class="mcat-icon-grid" id="mcatOtherGrid">
            @foreach($categoryPage['other_items'] as $other)
                @php
                    $shortLabel = $other['short_label'] ?? $other['label'];
                    $tone = $other['tone'] ?? 'blue';
                    $iconKey = $other['icon'] ?? 'beranda';
                @endphp
                <a href="{{ $other['url'] }}"
                   class="mcat-icon-tile"
                   title="{{ $other['label'] }} ({{ $other['category_label'] }})"
                   data-mcat-other-item
                   data-mcat-search="{{ $other['search_text'] }}"
                   style="display:none;">
                    <span class="mcat-icon-circle mcat-tone-{{ $tone }}">
                        {!! \App\Support\NavigationMenu::iconSvg($iconKey) !!}
                        @if(!empty($other['badge']))
                            <span class="mcat-icon-badge">{{ $other['badge'] > 9 ? '9+' : $other['badge'] }}</span>
                        @endif
                    </span>
                    <span class="mcat-icon-label">{{ $shortLabel }}</span>
                    <span class="mcat-icon-cat-tag">{{ $other['category_short'] }}</span>
                </a>
            @endforeach
        </div>
    </section>
    @endif

    {{-- Empty State Pencarian --}}
    <div class="mcat-empty-state" id="mcatEmptyState" style="display:none;">
        <div class="mcat-empty-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
        </div>
        <div class="mcat-empty-title">Menu tidak ditemukan</div>
        <p class="mcat-empty-desc" id="mcatEmptyDesc">Coba kata kunci lain untuk menemukan menu yang Anda cari.</p>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var searchInput = document.getElementById('mcatSearchInput');
    var clearBtn = document.getElementById('mcatSearchClear');
    var groupSections = document.querySelectorAll('[data-mcat-group]');
    var roomSection = document.getElementById('mobileRoomSwitcher');
    var otherSection = document.getElementById('mcatOtherSection');
    var otherItems = document.querySelectorAll('[data-mcat-other-item]');
    var emptyState = document.getElementById('mcatEmptyState');
    var emptyDesc = document.getElementById('mcatEmptyDesc');

    function matchesTokens(haystack, tokens) {
        for (var i = 0; i < tokens.length; i++) {
            if (haystack.indexOf(tokens[i]) === -1) return false;
        }
        return true;
    }

    function filterMenus(rawQuery) {
        var q = (rawQuery || '').trim().toLowerCase();
        var tokens = q ? q.split(/\s+/).filter(Boolean) : [];
        if (clearBtn) {
            clearBtn.style.display = q.length > 0 ? 'inline-flex' : 'none';
        }

        if (roomSection) {
            roomSection.style.display = q.length > 0 ? 'none' : '';
        }

        var primaryMatchedTotal = 0;
        groupSections.forEach(function (sec) {
            var items = sec.querySelectorAll('[data-mcat-item]');
            var visibleCount = 0;
            items.forEach(function (tile) {
                var hay = tile.getAttribute('data-mcat-search') || '';
                var show = tokens.length === 0 || matchesTokens(hay, tokens);
                tile.style.display = show ? '' : 'none';
                if (show) visibleCount++;
            });
            sec.style.display = visibleCount > 0 ? '' : 'none';
            primaryMatchedTotal += visibleCount;
        });

        var otherMatchedTotal = 0;
        if (otherSection) {
            if (tokens.length === 0) {
                otherSection.style.display = 'none';
                otherItems.forEach(function (tile) { tile.style.display = 'none'; });
            } else {
                otherItems.forEach(function (tile) {
                    var hay = tile.getAttribute('data-mcat-search') || '';
                    var show = matchesTokens(hay, tokens);
                    tile.style.display = show ? '' : 'none';
                    if (show) otherMatchedTotal++;
                });
                otherSection.style.display = otherMatchedTotal > 0 ? '' : 'none';
            }
        }

        if (emptyState) {
            var noResults = tokens.length > 0 && primaryMatchedTotal === 0 && otherMatchedTotal === 0;
            emptyState.style.display = noResults ? 'flex' : 'none';
            if (noResults && emptyDesc) {
                emptyDesc.textContent = 'Tidak ada menu yang cocok dengan "' + (rawQuery || '').trim() + '".';
            }
        }
    }

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            filterMenus(this.value);
        });
        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && this.value) {
                this.value = '';
                filterMenus('');
            }
        });
    }

    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            if (searchInput) {
                searchInput.value = '';
                filterMenus('');
                searchInput.focus();
            }
        });
    }

    // Dropdown Ruang Lembaga (bergaya soft-floating card modern)
    var roomDdWrap = document.getElementById('mobileRoomDropdownWrap');
    var roomDdBtn = document.getElementById('mobileRoomDropdownBtn');
    if (roomDdWrap && roomDdBtn) {
        function closeRoomDropdown() {
            roomDdWrap.classList.remove('is-open');
            roomDdBtn.setAttribute('aria-expanded', 'false');
        }
        roomDdBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            var willOpen = !roomDdWrap.classList.contains('is-open');
            if (willOpen) {
                roomDdWrap.classList.add('is-open');
                roomDdBtn.setAttribute('aria-expanded', 'true');
            } else {
                closeRoomDropdown();
            }
        });
        document.addEventListener('click', function (e) {
            if (!roomDdWrap.contains(e.target)) {
                closeRoomDropdown();
            }
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && roomDdWrap.classList.contains('is-open')) {
                closeRoomDropdown();
            }
        });
    }
});
</script>
@endsection
