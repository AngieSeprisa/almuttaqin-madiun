@php
    $authUser = auth()->user();
    $accessibleLembagas = $authUser ? $authUser->accessibleLembagas() : collect();
    $currentLembaga = $authUser ? $authUser->currentLembaga() : null;
    $pondokCtx = $authUser ? \App\Support\PondokLokasi::resolveContext($authUser) : null;

    $brandLogo = $currentLembaga
        ? $currentLembaga->logo_ui_url
        : (file_exists(public_path('images/ui/logo.png')) ? asset('images/ui/logo.png') : asset('images/logo.png'));
    $brandFavicon = $currentLembaga ? $currentLembaga->logo_url : asset('images/logo.png');
    $brandTitle = ($pondokCtx && !empty($pondokCtx['brand_title']))
        ? $pondokCtx['brand_title']
        : ($currentLembaga ? $currentLembaga->brand_title : 'PONDOK PESANTREN AL MUTTAQIN');
    $brandAlt = $brandTitle;

    $mobileBrandShort = ($pondokCtx && !empty($pondokCtx['mobile_title']))
        ? $pondokCtx['mobile_title']
        : ($currentLembaga ? $currentLembaga->mobile_topbar_title : 'Al Muttaqin');

    $isBeranda = request()->routeIs('beranda*') || request()->is('beranda*') || request()->routeIs('dashboard*') || request()->is('dashboard*') || request()->is('/');
    $isMenuCategoryPage = request()->routeIs('menu.category');
    $showMobileBottomNav = ($isBeranda && !request()->routeIs('dashboard-presensi*')) || $isMenuCategoryPage;

    $navMenu = \App\Support\NavigationMenu::forCurrentRequest($authUser);
    $navCategories = $navMenu['categories'];
    $navMobileTabs = $navMenu['mobile_tabs'];
    $navMobileDock = $navMenu['mobile_nav'];
    $mobileBackUrl = !$showMobileBottomNav
        ? \App\Support\NavigationMenu::resolveActiveCategoryUrl($authUser)
        : route('beranda');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Beranda')</title>

    <!-- Web App & PWA Meta (iOS & Android) -->
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Al-Muttaqin">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="application-name" content="Al-Muttaqin">
    <meta name="theme-color" content="#2563eb">

    <!-- Icons & Favicons -->
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}?v=2">
    <link rel="apple-touch-icon-precomposed" href="{{ asset('apple-touch-icon-precomposed.png') }}?v=2">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}?v=2">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}?v=2">
    <link rel="icon" type="image/png" href="{{ $brandFavicon }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=2">
    <link rel="manifest" href="{{ asset('manifest.json') }}?v=2">
    <!-- Preconnect & Non-blocking Google Fonts (tidak memblokir render awal) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"></noscript>
    <script>
        (function() {
            var docEl = document.documentElement;
            try {
                if (localStorage.getItem('theme') === 'dark') {
                    docEl.classList.add('dark-mode');
                }
                if (window.innerWidth > 768 && localStorage.getItem('sidebar_collapsed') === 'true') {
                    docEl.classList.add('sidebar-collapsed');
                }
            } catch (e) {}
            docEl.classList.add('no-sidebar-transition', 'fi-booting');
            setTimeout(function() {
                docEl.classList.remove('fi-booting', 'no-sidebar-transition');
            }, 1200);
        })();
    </script>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ filemtime(public_path('css/style.css')) }}">
    @stack('styles')
    <style>[x-cloak] { display: none !important; }</style>

    <!-- Core Scripts (Deferred di <head> agar diunduh paralel bersama HTML tanpa memblokir render) -->
    <script defer src="{{ asset('js/vendor/alpine.min.js') }}" onerror="this.onerror=null;this.src='https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js'"></script>
    <script defer src="{{ asset('js/sweetalert2.all.min.js') }}"></script>
    <script defer src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>
</head>
@php
    $resolvedBodyClass = trim(($showMobileBottomNav ? '' : 'is-mobile-inner-page ') . trim((string) $__env->yieldContent('body_class')));
    $flashSuccessAttr = is_string(session('success')) ? session('success') : '';
    $flashErrorAttr = is_string(session('error')) ? session('error') : '';
@endphp
<body{!! $resolvedBodyClass !== '' ? ' class="' . e($resolvedBodyClass) . '"' : '' !!}{!! $flashSuccessAttr !== '' ? ' data-flash-success="' . e($flashSuccessAttr) . '"' : '' !!}{!! $flashErrorAttr !== '' ? ' data-flash-error="' . e($flashErrorAttr) . '"' : '' !!}>
    <div class="sidebar-overlay"></div>

    <div class="app-layout">
        <!-- Floating Sidebar -->
        <aside class="app-sidebar" id="appSidebar">
            <div class="sidebar-header">
                <a href="{{ route('beranda') }}" class="brand-wrapper" title="{{ $brandAlt }}" data-original-title="{{ $brandAlt }}">
                    <div class="brand-logo-wrap">
                        <img src="{{ $brandLogo }}" alt="Logo {{ $brandAlt }}" class="brand-logo-img" width="28" height="28" decoding="async">
                    </div>
                    <div class="brand-info">
                        <span class="brand-title">{{ $brandTitle }}</span>
                    </div>
                </a>
                
                <!-- Collapse Button on top right of sidebar -->
                <button type="button" class="sidebar-collapse-btn js-sidebar-toggle" aria-label="Buka/Tutup Menu" title="Buka/Tutup Menu">
                    <svg class="sidebar-icon-desktop" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="18" height="18" x="3" y="3" rx="2.5"></rect>
                        <line x1="9" y1="3" x2="9" y2="21"></line>
                    </svg>
                    <svg class="sidebar-icon-mobile" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>

            {{-- Dropdown Pindah Lembaga & Pemilih Lokasi Pondok (Pondok vs Rusun Santri) --}}
            @php
                $showSidebarRoomArea = ($authUser && $currentLembaga && $accessibleLembagas->count() > 1)
                    || ($pondokCtx && $pondokCtx['room_type'] === 'pondok' && ($pondokCtx['is_locked_lokasi'] || $pondokCtx['can_switch_lokasi']))
                    || ($pondokCtx && $pondokCtx['room_type'] === 'yayasan' && $pondokCtx['can_switch_lokasi']);
            @endphp
            @if($showSidebarRoomArea)
            <div class="sidebar-room-area">
                @if($authUser && $currentLembaga && $accessibleLembagas->count() > 1)
                <div class="sidebar-room-wrap" id="sidebarRoomWrap">
                    <button type="button" class="sidebar-room-btn" id="sidebarRoomToggle" aria-label="Pilih Lembaga" title="{{ $currentLembaga->brand_title }}">
                        <span class="sidebar-room-current-name">{{ $currentLembaga->brand_title }}</span>
                        <svg class="sidebar-room-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>
                    <div class="sidebar-room-dropdown" id="sidebarRoomMenu">
                        <div class="sidebar-room-list">
                            @foreach($accessibleLembagas as $lem)
                            <a href="{{ route('switch-lembaga', ['kode' => $lem->kode]) }}" class="sidebar-room-item {{ $currentLembaga->kode === $lem->kode ? 'active' : '' }}">
                                <span class="sidebar-room-item-name">{{ $lem->brand_title }}</span>
                                @if($currentLembaga->kode === $lem->kode)
                                <svg class="sidebar-room-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"></polyline>
                                </svg>
                                @endif
                            </a>
                            @endforeach
                        </div>
                    </div>
                </div>
                @endif

                @if($pondokCtx && $pondokCtx['can_switch_lokasi'])
                @php
                    $curLok = $pondokCtx['single_lokasi'] ?? 'semua';
                @endphp
                <div id="sidebarLokasiSwitcher" style="margin-top:{{ ($accessibleLembagas->count() > 1) ? '8px' : '0' }}; display:grid; grid-template-columns:repeat(3,1fr); gap:3px; background:var(--bg-body,#f1f5f9); border:1px solid var(--border-color,#e2e8f0); border-radius:10px; padding:3px;">
                    @foreach(['semua' => 'Semua', 'pondok' => 'Pondok', 'rusun' => 'Rusun'] as $lokKey => $lokLabel)
                    <a href="{{ route('switch-lokasi-pondok', ['lokasi' => $lokKey]) }}"
                       style="text-align:center; font-size:11px; font-weight:{{ $curLok === $lokKey ? '700' : '600' }}; padding:5px 4px; border-radius:7px; text-decoration:none; transition:background 0.15s; {{ $curLok === $lokKey ? 'background:var(--bg-surface,#fff); color:#1d4ed8; box-shadow:0 1px 2px rgba(15,23,42,0.08); border:1px solid #bfdbfe;' : 'color:var(--text-muted,#64748b); border:1px solid transparent;' }}"
                       title="{{ \App\Support\PondokLokasi::detailLabel($lokKey) }}">
                        {{ $lokLabel }}
                    </a>
                    @endforeach
                </div>
                @elseif($pondokCtx && $pondokCtx['room_type'] === 'pondok' && $pondokCtx['is_locked_lokasi'])
                <div id="sidebarLokasiBadge" style="margin-top:{{ ($accessibleLembagas->count() > 1) ? '8px' : '0' }}; display:flex; align-items:center; gap:6px; padding:6px 10px; border-radius:9px; font-size:11.5px; font-weight:700; {{ $pondokCtx['single_lokasi'] === 'rusun' ? 'background:#eef2ff; color:#4338ca; border:1px solid #c7d2fe;' : 'background:#ecfdf5; color:#047857; border:1px solid #a7f3d0;' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" style="width:13px; height:13px; flex-shrink:0;">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                        <circle cx="12" cy="10" r="3"></circle>
                    </svg>
                    <span style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ $pondokCtx['detail_label'] }}</span>
                </div>
                @endif
            </div>
            @endif

            <nav class="sidebar-nav" id="sidebarNav" aria-label="Menu Utama Sidebar">
                @foreach($navCategories as $catIndex => $category)
                    <div class="sidebar-section-label {{ $catIndex > 0 ? 'sidebar-section-divider' : '' }}" data-category-key="{{ $category['key'] }}">
                        {{ $category['label'] }}
                    </div>

                    @foreach($category['direct_items'] as $directItem)
                        <a href="{{ $directItem['url'] }}" class="nav-item {{ !empty($directItem['is_active']) ? 'active' : '' }}" title="{{ $directItem['label'] }}">
                            <span class="nav-item-icon">
                                {!! \App\Support\NavigationMenu::iconSvg($directItem['icon']) !!}
                            </span>
                            <span class="nav-item-text">{{ $directItem['label'] }}</span>
                        </a>
                    @endforeach

                    @foreach($category['groups'] as $group)
                        <div class="nav-group {{ !empty($group['is_active']) ? 'open' : '' }}" id="{{ $group['id'] }}">
                            <button type="button" class="nav-item nav-item-has-sub {{ !empty($group['is_active']) ? 'active' : '' }}" id="{{ $group['toggle_id'] }}" title="{!! str_replace('"', '&quot;', $group['label']) !!}">
                                <span class="nav-item-icon">
                                    {!! \App\Support\NavigationMenu::iconSvg($group['icon']) !!}
                                </span>
                                <span class="nav-item-text">{{ $group['label'] }}</span>
                                <span class="nav-item-arrow">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="6 9 12 15 18 9"></polyline>
                                    </svg>
                                </span>
                            </button>

                            <div class="sidebar-subnav">
                                @foreach($group['items'] as $subItem)
                                    <a href="{{ $subItem['url'] }}"
                                       class="subnav-item {{ !empty($subItem['is_active']) ? 'active' : '' }}"
                                       title="{{ $subItem['title'] ?? $subItem['label'] }}"
                                       @if(!empty($subItem['badge'])) style="position:relative;" @endif>
                                        <span class="subnav-dot" @if(!empty($subItem['dot_color'])) style="background:{{ $subItem['dot_color'] }};" @endif></span>
                                        <span class="subnav-text">{{ $subItem['label'] }}</span>
                                        @if(!empty($subItem['badge']))
                                            <span style="margin-left:auto; background:#EF4444; color:#ffffff; font-size:10.5px; font-weight:700; padding:1px 6px; border-radius:10px; line-height:1.2;">{{ $subItem['badge'] }}</span>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                @endforeach
            </nav>
            <script>
                (function () {
                    try {
                        var nav = document.getElementById('sidebarNav');
                        if (!nav) return;
                        var saved = sessionStorage.getItem('sidebar_nav_scroll_top');
                        if (saved !== null) {
                            var topVal = parseInt(saved, 10);
                            if (!isNaN(topVal) && topVal >= 0) {
                                nav.scrollTop = topVal;
                            }
                        }
                    } catch (e) {}
                })();
            </script>
        </aside>

        <!-- Main Content Area -->
        <div class="main-wrapper">
            <header class="app-header">
                <div class="header-left">
                    <!-- Clean Hamburger Button (Hidden on mobile where Bottom Nav is used) -->
                    <button type="button" class="topbar-toggle-btn js-sidebar-toggle" aria-label="Buka/Tutup Menu" title="Buka/Tutup Menu">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="3" y1="6" x2="21" y2="6"></line>
                            <line x1="3" y1="12" x2="21" y2="12"></line>
                            <line x1="3" y1="18" x2="21" y2="18"></line>
                        </svg>
                    </button>

                    @if(!$showMobileBottomNav)
                    <!-- Tombol Kembali ke Kategori Asal (Hanya tampil di halaman dalam menu pada Mobile) -->
                    <a href="{{ $mobileBackUrl }}" class="mobile-topbar-back-btn" id="mobileTopbarBackBtn" aria-label="Kembali" title="Kembali">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="19" y1="12" x2="5" y2="12"></line>
                            <polyline points="12 19 5 12 12 5"></polyline>
                        </svg>
                    </a>
                    @endif

                    <!-- Mobile Topbar Brand (Tampil di Mobile <= 768px menggantikan tombol hamburger) -->
                    <a href="{{ route('beranda') }}" class="mobile-topbar-brand" title="{{ $brandAlt }}">
                        <img src="{{ $brandLogo }}" alt="Logo {{ $brandAlt }}" class="mobile-topbar-logo" width="28" height="28" decoding="async">
                        <span class="mobile-topbar-title">{{ $mobileBrandShort }}</span>
                    </a>
                </div>

                <div class="header-right">
                    <!-- Kolom Pencarian Cerdas (Cari — di Mobile berupa tombol ikon 🔍 agar nama lembaga lega) -->
                    <div class="topbar-search-wrap" id="topbarSearchWrap">
                        <button type="button" class="topbar-icon-btn mobile-search-trigger" id="mobileSearchTrigger" aria-label="Buka Pencarian" title="Cari">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="11" cy="11" r="8"></circle>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                            </svg>
                        </button>
                        <div class="topbar-search-input-box">
                            <svg class="topbar-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="11" cy="11" r="8"></circle>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                            </svg>
                            <input type="text"
                                   id="topbarSearchInput"
                                   class="topbar-search-input"
                                   placeholder="Cari"
                                   autocomplete="off"
                                   aria-label="Cari data atau halaman">
                            <span class="topbar-search-spinner" id="topbarSearchSpinner" style="display:none;"></span>
                            <button type="button" class="mobile-search-close" id="mobileSearchClose" aria-label="Tutup Pencarian">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="18" y1="6" x2="6" y2="18"></line>
                                    <line x1="6" y1="6" x2="18" y2="18"></line>
                                </svg>
                            </button>
                        </div>
                        {{-- Dropdown Hasil Pencarian Interaktif --}}
                        <div class="topbar-search-dropdown" id="topbarSearchDropdown" style="display:none;">
                            <div class="topbar-search-results" id="topbarSearchResults"></div>
                        </div>
                    </div>

                    <!-- Notifikasi Bell -->
                    <div class="topbar-notif-wrap" id="topbarNotifWrap">
                        @php
                            $pendingGuruCount = (int) ($navMenu['pending_guru_count'] ?? 0);
                            $pendingAccountCount = ($authUser && $authUser->canApproveUserRegistrations())
                                ? \App\Models\User::pendingRegistrationsCount()
                                : 0;
                            $totalNotifCount = $pendingGuruCount + $pendingAccountCount;
                        @endphp
                        <button type="button" class="topbar-icon-btn" id="topbarNotifToggle" aria-label="Notifikasi" title="Notifikasi">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                                <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                            </svg>
                            @if($totalNotifCount > 0)
                                <span class="topbar-notif-badge"></span>
                            @endif
                        </button>
                        <div class="topbar-notif-menu" id="topbarNotifMenu" style="display:none;">
                            <div class="topbar-notif-header">
                                <span style="font-weight:700; font-size:13px; color:var(--text-primary);">Notifikasi</span>
                                @if($totalNotifCount > 0)
                                    <span class="topbar-notif-count">{{ $totalNotifCount }} Baru</span>
                                @endif
                            </div>
                            <div class="topbar-notif-body">
                                @if($pendingAccountCount > 0)
                                    <a href="{{ route('pengguna.index') }}#antreanPersetujuan" class="topbar-notif-link">
                                        <div class="topbar-notif-dot" style="background:#F59E0B;"></div>
                                        <div>
                                            <div style="font-weight:600; font-size:12.5px; color:var(--text-primary);">Persetujuan Akun Baru</div>
                                            <div style="font-size:11.5px; color:var(--text-muted); margin-top:2px;">Ada {{ $pendingAccountCount }} pendaftar akun menunggu persetujuan Anda.</div>
                                        </div>
                                    </a>
                                @endif
                                @if($pendingGuruCount > 0)
                                    <a href="{{ route('guru-sekolah.index') }}" class="topbar-notif-link">
                                        <div class="topbar-notif-dot"></div>
                                        <div>
                                            <div style="font-weight:600; font-size:12.5px; color:var(--text-primary);">Persetujuan Guru Sekolah</div>
                                            <div style="font-size:11.5px; color:var(--text-muted); margin-top:2px;">Ada {{ $pendingGuruCount }} pengajuan mapel menunggu verifikasi.</div>
                                        </div>
                                    </a>
                                @endif
                                @if($totalNotifCount === 0)
                                    <div style="padding:16px; text-align:center; color:var(--text-muted); font-size:12.5px;">
                                        Tidak ada notifikasi baru saat ini.
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- User Profile Avatar (Circle Foto / Inisial jika belum) -->
                    @if($authUser)
                    <div class="user-menu-wrap" id="userMenuWrap">
                        <button type="button" class="user-avatar-btn" id="userDropdownToggle" aria-label="Menu Akun: {{ $authUser->name }}" title="{{ $authUser->name }}" style="width:36px; height:36px; min-width:36px; min-height:36px; max-width:36px; max-height:36px; border-radius:50%; overflow:hidden; padding:0; display:inline-flex; align-items:center; justify-content:center; flex-shrink:0;">
                            @if($authUser->foto_url)
                                <img src="{{ $authUser->foto_url }}" alt="{{ $authUser->name }}" class="topbar-avatar-circle topbar-avatar-img" width="36" height="36" loading="lazy" decoding="async" style="width:36px; height:36px; min-width:36px; min-height:36px; max-width:36px; max-height:36px; border-radius:50%; object-fit:cover; display:block; flex-shrink:0;">
                            @else
                                <div class="topbar-avatar-circle topbar-avatar-initials" style="width:36px; height:36px; min-width:36px; min-height:36px; max-width:36px; max-height:36px; border-radius:50%;">
                                    {{ $authUser->initials }}
                                </div>
                            @endif
                        </button>
                        <div class="user-dropdown" id="userDropdownMenu" style="display:none;">
                            <div class="user-dropdown-info">
                                <div style="font-weight:700;font-size:13.5px;color:var(--text-primary);">{{ $authUser->name }}</div>
                                <div class="user-dropdown-email">{{ $authUser->email ?: ($authUser->jabatan ?: 'ID Login: ' . $authUser->name) }}</div>
                                <div style="margin-top:6px;">
                                    <span class="badge-lembaga badge-lembaga-{{ $authUser->role === 'yayasan' ? 'yayasan' : 'smp' }}">
                                        {{ str_replace('_', ' ', $authUser->role) }}
                                    </span>
                                </div>
                            </div>
                            <a href="{{ route('profile') }}" class="user-dropdown-item">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:16px;height:16px;color:var(--text-muted);">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="12" cy="7" r="4"></circle>
                                </svg>
                                <span>Profil Pengguna</span>
                            </a>
                            <a href="{{ route('user') }}" class="user-dropdown-item">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:16px;height:16px;color:var(--text-muted);">
                                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                </svg>
                                <span>Keamanan & Sandi</span>
                            </a>
                            <div class="user-dropdown-item js-theme-toggle" id="themeToggleBtn" style="cursor:pointer; display:flex; align-items:center; justify-content:space-between;">
                                <div style="display:flex; align-items:center; gap:8px;">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:16px;height:16px;color:var(--text-muted);">
                                        <circle cx="12" cy="12" r="5"></circle>
                                        <line x1="12" y1="1" x2="12" y2="3"></line>
                                        <line x1="12" y1="21" x2="12" y2="23"></line>
                                        <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                                        <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                                        <line x1="1" y1="12" x2="3" y2="12"></line>
                                        <line x1="21" y1="12" x2="23" y2="12"></line>
                                        <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                                        <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
                                    </svg>
                                    <span>Mode Gelap / Terang</span>
                                </div>
                                <span id="themeToggleStatus" style="font-size:11px; padding:2px 8px; border-radius:10px; background:var(--bg-page); border:1px solid var(--border-light); font-weight:600; color:var(--text-secondary);">Siang</span>
                            </div>
                            <form action="{{ route('logout') }}" method="POST" style="margin:0;">
                                @csrf
                                <button type="submit" class="user-dropdown-logout-btn">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:16px;height:16px;">
                                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                                        <polyline points="16 17 21 12 16 7"></polyline>
                                        <line x1="21" y1="12" x2="9" y2="12"></line>
                                    </svg>
                                    <span>Keluar</span>
                                </button>
                            </form>
                        </div>
                    </div>
                    @endif
                </div>
            </header>

            <main class="app-content">
                {{-- Standardized Page Header untuk seluruh modul, KECUALI Beranda (Dashboard) --}}
                @if(!$isBeranda)
                    @if(trim($__env->yieldContent('page_header')))
                        @yield('page_header')
                    @else
                        <x-page-header :title="$__env->yieldContent('page-title', $__env->yieldContent('title'))">
                            <x-slot:actions>
                                @yield('header-actions')
                            </x-slot:actions>
                        </x-page-header>
                    @endif
                @endif
                @if($authUser && $authUser->must_change_password && !request()->routeIs('user*'))
                <div class="alert-banner-warning" style="margin-bottom:20px; display:flex; align-items:center; justify-content:space-between; gap:14px; padding:12px 18px; border-radius:12px; background:rgba(245, 158, 11, 0.1); border:1px solid rgba(245, 158, 11, 0.3); color:#B45309; flex-wrap:wrap;">
                    <div style="display:flex; align-items:center; gap:10px;">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:20px; height:20px; flex-shrink:0; color:#D97706;">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                        <div style="font-size:13.5px;">
                            <strong>Perhatian:</strong> Akun Anda saat ini menggunakan kata sandi sementara dari Admin. Demi keamanan, silakan ubah kata sandi akun Anda.
                        </div>
                    </div>
                    <a href="{{ route('user') }}" class="btn btn-sm" style="background:#D97706; color:#FFFFFF; border:none; border-radius:8px; font-weight:600; font-size:12.5px; padding:6px 14px; text-decoration:none;">
                        Ubah Sandi Sekarang
                    </a>
                </div>
                @endif

                @yield('content')
            </main>
            <script>
                (function () {
                    try {
                        var raw = sessionStorage.getItem('app_form_scroll_restore');
                        if (!raw) return;
                        var data = JSON.parse(raw);
                        if (!data || !data.ts || (Date.now() - data.ts) > 15000) {
                            sessionStorage.removeItem('app_form_scroll_restore');
                            return;
                        }
                        var curTab = new URLSearchParams(window.location.search).get('tab') || '';
                        if (data.path !== window.location.pathname || (data.tab || '') !== curTab) {
                            return;
                        }
                        if ('scrollRestoration' in history) {
                            history.scrollRestoration = 'manual';
                        }
                        var targetY = typeof data.y === 'number' ? data.y : 0;
                        if (data.anchorId) {
                            var anchorEl = document.getElementById(data.anchorId);
                            if (anchorEl && typeof data.anchorTop === 'number') {
                                var curY = window.scrollY || document.documentElement.scrollTop || 0;
                                targetY = Math.max(0, Math.round(curY + anchorEl.getBoundingClientRect().top - data.anchorTop));
                            }
                        }
                        window.scrollTo(0, targetY);
                    } catch (e) {}
                })();
            </script>
        </div>
    </div>

    {{-- =====================================================================
         MOBILE BOTTOM NAVIGATION BAR (Floating Curved Notch Dock — Mobile Only <= 768px)
         Tampil hanya di Beranda & Halaman Kategori agar tidak mengganggu saat sudah masuk menu
         ===================================================================== --}}
    @if($showMobileBottomNav && !empty($navMobileTabs))
    <nav class="mobile-bottom-nav" id="mobileBottomNav" aria-label="Navigasi Utama Mobile">
        <div class="mbn-dock">
            {{-- Latar Melayang dengan Lekukan Kurva Sempurna di Tengah --}}
            <div class="mbn-dock-bg" aria-hidden="true">
                <div class="mbn-dock-wing mbn-dock-wing-left"></div>
                <svg class="mbn-dock-notch" viewBox="0 0 116 66" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none">
                    <path d="M0 0 H12 C24 0 26 6 31 18 C36 30 46 37 58 37 C70 37 80 30 85 18 C90 6 92 0 104 0 H116 V66 H0 Z" fill="currentColor"/>
                </svg>
                <div class="mbn-dock-wing mbn-dock-wing-right"></div>
            </div>

            {{-- Slot Tab Kiri --}}
            <div class="mbn-side mbn-side-left">
                @foreach($navMobileDock['left'] as $tab)
                    <a href="{{ $tab['url'] }}"
                       class="mbn-item {{ !empty($tab['is_active']) ? 'is-active' : '' }}"
                       data-mbn-key="{{ $tab['key'] }}">
                        <span class="mbn-icon-wrap">
                            {!! \App\Support\NavigationMenu::iconSvg($tab['icon']) !!}
                            @if(!empty($tab['badge']))
                                <span class="mbn-badge">{{ $tab['badge'] > 9 ? '9+' : $tab['badge'] }}</span>
                            @endif
                        </span>
                        <span class="mbn-label">{{ $tab['label'] }}</span>
                    </a>
                @endforeach
            </div>

            {{-- Slot Tengah: Tombol Lingkaran Melayang "Beranda" --}}
            @php $centerTab = $navMobileDock['center']; @endphp
            <div class="mbn-center-slot">
                <a href="{{ $centerTab['url'] }}"
                   class="mbn-item mbn-item-center {{ !empty($centerTab['is_active']) ? 'is-active' : '' }}"
                   data-mbn-key="{{ $centerTab['key'] }}"
                   aria-label="{{ $centerTab['label'] }}">
                    <span class="mbn-center-fab">
                        {!! \App\Support\NavigationMenu::iconSvg($centerTab['icon']) !!}
                    </span>
                    <span class="mbn-label mbn-label-center">{{ $centerTab['label'] }}</span>
                </a>
            </div>

            {{-- Slot Tab Kanan --}}
            <div class="mbn-side mbn-side-right">
                @foreach($navMobileDock['right'] as $tab)
                    <a href="{{ $tab['url'] }}"
                       class="mbn-item {{ !empty($tab['is_active']) ? 'is-active' : '' }}"
                       data-mbn-key="{{ $tab['key'] }}">
                        <span class="mbn-icon-wrap">
                            {!! \App\Support\NavigationMenu::iconSvg($tab['icon']) !!}
                            @if(!empty($tab['badge']))
                                <span class="mbn-badge">{{ $tab['badge'] > 9 ? '9+' : $tab['badge'] }}</span>
                            @endif
                        </span>
                        <span class="mbn-label">{{ $tab['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </nav>
    @endif

    <!-- Core Scripts sudah dimuat dengan defer di <head> -->

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Dropdown Elements
            var roomBtn = document.getElementById('sidebarRoomToggle');
            var roomMenu = document.getElementById('sidebarRoomMenu');
            var userBtn = document.getElementById('userDropdownToggle');
            var userMenu = document.getElementById('userDropdownMenu');
            var notifBtn = document.getElementById('topbarNotifToggle');
            var notifMenu = document.getElementById('topbarNotifMenu');

            // Search Elements
            var appHeaderEl = document.querySelector('.app-header');
            var searchWrap = document.getElementById('topbarSearchWrap');
            var searchInput = document.getElementById('topbarSearchInput');
            var searchDropdown = document.getElementById('topbarSearchDropdown');
            var searchResults = document.getElementById('topbarSearchResults');
            var searchSpinner = document.getElementById('topbarSearchSpinner');
            var mobileSearchTrigger = document.getElementById('mobileSearchTrigger');
            var mobileSearchClose = document.getElementById('mobileSearchClose');

            function closeMobileSearch() {
                if (appHeaderEl) appHeaderEl.classList.remove('is-mobile-search-open');
                if (searchDropdown) searchDropdown.style.display = 'none';
            }

            if (mobileSearchTrigger && appHeaderEl) {
                mobileSearchTrigger.addEventListener('click', function(e) {
                    e.stopPropagation();
                    closeAllDropdowns();
                    appHeaderEl.classList.add('is-mobile-search-open');
                    if (searchInput) {
                        setTimeout(function() { searchInput.focus(); }, 40);
                    }
                });
            }

            if (mobileSearchClose) {
                mobileSearchClose.addEventListener('click', function(e) {
                    e.stopPropagation();
                    if (searchInput) searchInput.value = '';
                    closeMobileSearch();
                });
            }

            // Theme indicator sync
            var themeStatus = document.getElementById('themeToggleStatus');
            var themeBtn = document.getElementById('themeToggleBtn');
            function updateThemeIndicator() {
                if (themeStatus) {
                    var isDark = document.documentElement.classList.contains('dark-mode') || document.body.classList.contains('dark-mode');
                    themeStatus.textContent = isDark ? 'Malam' : 'Siang';
                }
            }
            updateThemeIndicator();
            if (themeBtn) {
                themeBtn.addEventListener('click', function() {
                    setTimeout(updateThemeIndicator, 60);
                });
            }

            // Close all dropdowns helper
            function closeAllDropdowns(except) {
                if (roomMenu && except !== roomMenu) roomMenu.classList.remove('show');
                if (userMenu && except !== userMenu) userMenu.style.display = 'none';
                if (notifMenu && except !== notifMenu) notifMenu.style.display = 'none';
                if (searchDropdown && except !== searchDropdown) searchDropdown.style.display = 'none';
            }

            // Room Switcher toggle
            if (roomBtn && roomMenu) {
                roomBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    var willOpen = !roomMenu.classList.contains('show');
                    closeAllDropdowns();
                    if (willOpen) roomMenu.classList.add('show');
                });
            }

            // User dropdown toggle
            if (userBtn && userMenu) {
                userBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    var willOpen = userMenu.style.display === 'none' || !userMenu.style.display;
                    closeAllDropdowns();
                    if (willOpen) userMenu.style.display = 'block';
                });
            }

            // Notification dropdown toggle
            if (notifBtn && notifMenu) {
                notifBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    var willOpen = notifMenu.style.display === 'none' || !notifMenu.style.display;
                    closeAllDropdowns();
                    if (willOpen) notifMenu.style.display = 'block';
                });
            }

            // Quick Search Interactive Logic
            var searchDebounceTimer = null;
            var searchCache = {};
            var searchAbort = null;

            function getCategoryIcon(catKey) {
                switch(catKey) {
                    case 'menu':
                        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>';
                    case 'siswa':
                        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>';
                    case 'guru':
                        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>';
                    case 'pendaftaran':
                        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>';
                    default:
                        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>';
                }
            }

            function escapeHtml(text) {
                if (!text) return '';
                var map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
                return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
            }

            function renderSearchResults(categories, query) {
                if (!searchResults) return;
                var totalItems = 0;
                var html = '';

                categories.forEach(function(cat) {
                    if (cat.items && cat.items.length > 0) {
                        totalItems += cat.items.length;
                        html += '<div class="topbar-search-category">' + escapeHtml(cat.category) + '</div>';
                        cat.items.forEach(function(item) {
                            var iconHtml = getCategoryIcon(item.icon);
                            html += '<a href="' + escapeHtml(item.url) + '" class="topbar-search-item">' +
                                        '<div class="topbar-search-item-icon">' + iconHtml + '</div>' +
                                        '<div class="topbar-search-item-content">' +
                                            '<div class="topbar-search-item-title">' + escapeHtml(item.title) + '</div>' +
                                            (item.subtitle ? '<div class="topbar-search-item-meta">' + escapeHtml(item.subtitle) + '</div>' : '') +
                                        '</div>' +
                                        (item.badge ? '<span class="topbar-search-item-badge">' + escapeHtml(item.badge) + '</span>' : '') +
                                    '</a>';
                        });
                    }
                });

                if (totalItems === 0) {
                    html = '<div class="topbar-search-empty">Tidak ada data yang sesuai dengan "' + escapeHtml(query) + '"</div>';
                }

                searchResults.innerHTML = html;
                searchDropdown.style.display = 'block';
            }

            if (searchInput) {
                searchInput.addEventListener('input', function() {
                    var q = searchInput.value.trim();
                    if (searchDebounceTimer) clearTimeout(searchDebounceTimer);
                    if (searchAbort) searchAbort.abort();

                    if (q.length === 0) {
                        if (searchSpinner) searchSpinner.style.display = 'none';
                        if (searchDropdown) searchDropdown.style.display = 'none';
                        return;
                    }

                    if (searchCache[q]) {
                        if (searchSpinner) searchSpinner.style.display = 'none';
                        renderSearchResults(searchCache[q], q);
                        return;
                    }

                    if (searchSpinner) searchSpinner.style.display = 'block';

                    // Update pratinjau dropdown agar tidak tertinggal teks query lama
                    if (searchResults && searchDropdown.style.display === 'block') {
                        searchResults.innerHTML = '<div class="topbar-search-empty" style="color:var(--text-muted); padding:16px; text-align:center;">Mencari "' + escapeHtml(q) + '"...</div>';
                    }

                    searchDebounceTimer = setTimeout(function() {
                        searchAbort = new AbortController();
                        fetch('{{ route("quick-search") }}?q=' + encodeURIComponent(q), {
                            signal: searchAbort.signal,
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                        })
                        .then(function(res) { 
                            if (!res.ok) throw new Error('HTTP ' + res.status);
                            return res.json(); 
                        })
                        .then(function(data) {
                            if (searchInput.value.trim() !== q) return;
                            if (searchSpinner) searchSpinner.style.display = 'none';
                            var categories = data.results || [];
                            searchCache[q] = categories;
                            renderSearchResults(categories, q);
                        })
                        .catch(function(err) {
                            if (err.name === 'AbortError') return;
                            if (searchInput.value.trim() === q) {
                                if (searchSpinner) searchSpinner.style.display = 'none';
                                renderSearchResults([], q);
                            }
                            console.error('Quick search error:', err);
                        });
                    }, 200);
                });

                searchInput.addEventListener('focus', function() {
                    var q = searchInput.value.trim();
                    if (q.length > 0 && searchResults && searchResults.innerHTML) {
                        closeAllDropdowns(searchDropdown);
                        searchDropdown.style.display = 'block';
                    }
                });

                searchInput.addEventListener('keydown', function(e) {
                    if (e.key === 'Escape') {
                        if (searchDropdown) searchDropdown.style.display = 'none';
                        closeMobileSearch();
                    }
                });
            }

            // Global Click Outside handler
            document.addEventListener('click', function(e) {
                if (roomMenu && !roomMenu.contains(e.target) && e.target !== roomBtn && !roomBtn?.contains(e.target)) {
                    roomMenu.classList.remove('show');
                }
                if (userMenu && !userMenu.contains(e.target) && e.target !== userBtn && !userBtn?.contains(e.target)) {
                    userMenu.style.display = 'none';
                }
                if (notifMenu && !notifMenu.contains(e.target) && e.target !== notifBtn && !notifBtn?.contains(e.target)) {
                    notifMenu.style.display = 'none';
                }
                if (searchWrap && !searchWrap.contains(e.target)) {
                    if (searchDropdown) searchDropdown.style.display = 'none';
                    if (appHeaderEl && appHeaderEl.classList.contains('is-mobile-search-open')) {
                        closeMobileSearch();
                    }
                }
            });
        });
    </script>

    {{-- SweetAlert2 Flash Messages (Toast Pojok Kanan Atas — Desktop & Mobile) --}}
    @if(session('success'))
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var isDark = document.documentElement.classList.contains('dark-mode') || document.body.classList.contains('dark-mode');
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: 'Berhasil!',
                text: {!! json_encode(session('success')) !!},
                timer: 3500,
                timerProgressBar: true,
                showConfirmButton: false,
                showCloseButton: true,
                background: isDark ? '#141C28' : '#FFFFFF',
                color: isDark ? '#F8FAFC' : '#111827',
                customClass: {
                    container: 'swal2-app-toast-container',
                    popup: 'swal2-app-toast',
                    title: 'swal2-app-toast-title',
                    htmlContainer: 'swal2-app-toast-html',
                    timerProgressBar: 'swal2-app-toast-timer',
                    closeButton: 'swal2-app-toast-close'
                }
            });
        });
    </script>
    @endif

    @if(session('error'))
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var isDark = document.documentElement.classList.contains('dark-mode') || document.body.classList.contains('dark-mode');
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'error',
                title: 'Terjadi Kesalahan!',
                text: {!! json_encode(session('error')) !!},
                timer: 5000,
                timerProgressBar: true,
                showConfirmButton: false,
                showCloseButton: true,
                background: isDark ? '#141C28' : '#FFFFFF',
                color: isDark ? '#F8FAFC' : '#111827',
                customClass: {
                    container: 'swal2-app-toast-container',
                    popup: 'swal2-app-toast',
                    title: 'swal2-app-toast-title',
                    htmlContainer: 'swal2-app-toast-html',
                    timerProgressBar: 'swal2-app-toast-timer',
                    closeButton: 'swal2-app-toast-close'
                }
            });
        });
    </script>
    @endif

    {{-- Pop-Up Pengingat Lengkapi Profil Setelah Login --}}
    @php
        $shouldShowProfilePopup = $authUser
            && session('show_incomplete_profile_popup')
            && !$authUser->isProfileComplete()
            && !request()->routeIs('profile*');
        $missingProfileFields = [];
        $profileCompletionPercent = 100;
        if ($shouldShowProfilePopup) {
            session()->forget('show_incomplete_profile_popup');
            $missingProfileFields = $authUser->missingProfileFields();
            $profileCompletionPercent = $authUser->profileCompletionPercent();
        }
    @endphp
    @if($shouldShowProfilePopup)
    <div class="profile-nudge-backdrop is-open" id="incompleteProfilePopup" role="dialog" aria-modal="true" aria-labelledby="profileNudgeTitle">
        <div class="profile-nudge-card">
            <button type="button" class="profile-nudge-close" id="btnCloseProfileNudge" aria-label="Tutup">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>

            <div class="profile-nudge-pill">
                <span>Kelengkapan Profil {{ $profileCompletionPercent }}%</span>
            </div>

            <h2 class="profile-nudge-title" id="profileNudgeTitle">
                Lengkapi Profil<br>Akun Anda
            </h2>

            <p class="profile-nudge-desc">
                Halo <strong>{{ $authUser->name }}</strong>, beberapa informasi biodata dan kontak Anda masih kosong. Lengkapi sekarang agar data akun tercatat lengkap.
            </p>

            <div class="profile-nudge-missing-box">
                <div class="profile-nudge-missing-label">Belum dilengkapi:</div>
                <div class="profile-nudge-missing-list">
                    @foreach($missingProfileFields as $missingLabel)
                        <span class="profile-nudge-missing-chip">{{ $missingLabel }}</span>
                    @endforeach
                </div>
            </div>

            <a href="{{ route('profile') }}#formBiodataProfil" class="profile-nudge-cta" id="btnGoCompleteProfile">
                Lengkapi Profil Sekarang
            </a>

            <button type="button" class="profile-nudge-later" id="btnLaterProfileNudge">
                Nanti Saja
            </button>
        </div>
    </div>
    <script>
        (function () {
            var popup = document.getElementById('incompleteProfilePopup');
            if (!popup) return;
            var btnClose = document.getElementById('btnCloseProfileNudge');
            var btnLater = document.getElementById('btnLaterProfileNudge');

            function closeNudge() {
                popup.classList.remove('is-open');
                setTimeout(function () {
                    if (popup && popup.parentNode) {
                        popup.style.display = 'none';
                    }
                }, 180);
            }

            if (btnClose) btnClose.addEventListener('click', closeNudge);
            if (btnLater) btnLater.addEventListener('click', closeNudge);
            popup.addEventListener('click', function (e) {
                if (e.target === popup) closeNudge();
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && popup.classList.contains('is-open')) {
                    closeNudge();
                }
            });
        })();
    </script>
    @endif

    @stack('scripts')
</body>
</html>
