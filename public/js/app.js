// ==========================================
// GLOBAL SWEETALERT2 TOP-END TOAST WRAPPER
// Mengubah semua notifikasi non-konfirmasi (desktop & mobile) menjadi Toast di pojok kanan atas
// ==========================================
(function () {
  if (typeof window === 'undefined' || !window.Swal || window.Swal._alMuttaqinToastWrapped) {
    return;
  }

  var originalSwalFire = window.Swal.fire.bind(window.Swal);

  function stripModalPopupClasses(cls) {
    if (!cls) return '';
    return String(cls)
      .replace(/\bswal2-modern-popup\b/g, '')
      .replace(/\bswal2-modern-title\b/g, '')
      .replace(/\bswal2-modern-html\b/g, '')
      .replace(/\s+/g, ' ')
      .trim();
  }

  function mergeClass(base, extra) {
    var cleanExtra = stripModalPopupClasses(extra);
    if (!cleanExtra) return base;
    if (cleanExtra.split(' ').indexOf(base) !== -1) return cleanExtra;
    return base + ' ' + cleanExtra;
  }

  window.Swal.fire = function () {
    var args = Array.prototype.slice.call(arguments);
    var opts;

    if (args.length === 1 && args[0] && typeof args[0] === 'object' && !Array.isArray(args[0])) {
      opts = Object.assign({}, args[0]);
    } else if (args.length > 0 && typeof args[0] === 'string') {
      opts = {
        title: args[0],
        html: args[1] !== undefined ? args[1] : undefined,
        icon: args[2] !== undefined ? args[2] : undefined
      };
    } else {
      return originalSwalFire.apply(window.Swal, args);
    }

    // Pertahankan modal tengah khusus dialog interaktif: konfirmasi, input, loading, atau opt-out eksplisit (toast: false)
    var isInteractiveModal =
      opts.toast === false ||
      opts.showCancelButton === true ||
      opts.showDenyButton === true ||
      Boolean(opts.input) ||
      (opts.allowOutsideClick === false && !opts.timer && opts.toast !== true);

    if (isInteractiveModal) {
      return originalSwalFire(opts);
    }

    var isDark = document.documentElement.classList.contains('dark-mode') ||
      (document.body && document.body.classList.contains('dark-mode'));
    var origCustom = (opts.customClass && typeof opts.customClass === 'object') ? opts.customClass : {};
    var origDidOpen = opts.didOpen;

    var toastOpts = Object.assign({}, opts, {
      toast: true,
      position: 'top-end',
      showConfirmButton: false,
      showCloseButton: opts.showCloseButton !== undefined ? opts.showCloseButton : true,
      timer: opts.timer !== undefined ? opts.timer : (opts.icon === 'error' ? 5000 : 3500),
      timerProgressBar: opts.timerProgressBar !== undefined ? opts.timerProgressBar : true,
      background: opts.background || (isDark ? '#141C28' : '#FFFFFF'),
      color: opts.color || (isDark ? '#F8FAFC' : '#111827'),
      customClass: Object.assign({}, origCustom, {
        container: mergeClass('swal2-app-toast-container', origCustom.container),
        popup: mergeClass('swal2-app-toast', origCustom.popup),
        title: mergeClass('swal2-app-toast-title', origCustom.title),
        htmlContainer: mergeClass('swal2-app-toast-html', origCustom.htmlContainer),
        timerProgressBar: mergeClass('swal2-app-toast-timer', origCustom.timerProgressBar),
        closeButton: mergeClass('swal2-app-toast-close', origCustom.closeButton)
      }),
      didOpen: function (toastEl) {
        if (toastEl && window.Swal) {
          toastEl.addEventListener('mouseenter', window.Swal.stopTimer);
          toastEl.addEventListener('mouseleave', window.Swal.resumeTimer);
        }
        if (typeof origDidOpen === 'function') {
          origDidOpen(toastEl);
        }
      }
    });

    delete toastOpts.backdrop;

    return originalSwalFire(toastOpts);
  };

  window.Swal._alMuttaqinToastWrapped = true;
})();

document.addEventListener('DOMContentLoaded', function () {
  const sidebarToggleBtns = document.querySelectorAll('.js-sidebar-toggle');
  const sidebarOverlay = document.querySelector('.sidebar-overlay');
  const brandWrapper = document.querySelector('.brand-wrapper');
  const themeToggleBtn = document.getElementById('themeToggleBtn');
  const body = document.body;

  // Restore Theme state
  const savedTheme = localStorage.getItem('theme');
  if (savedTheme === 'dark') {
    document.documentElement.classList.add('dark-mode');
    body.classList.add('dark-mode');
  }

  // Theme Toggle Button Handler (Only on Dashboard)
  if (themeToggleBtn) {
    themeToggleBtn.addEventListener('click', function () {
      const isDark = document.documentElement.classList.toggle('dark-mode');
      body.classList.toggle('dark-mode', isDark);
      localStorage.setItem('theme', isDark ? 'dark' : 'light');
    });
  }

  function updateBrandTooltip() {
    if (brandWrapper) {
      if (window.innerWidth > 768 && body.classList.contains('sidebar-collapsed')) {
        brandWrapper.setAttribute('title', 'Buka Menu Sidebar');
      } else {
        const origTitle = brandWrapper.getAttribute('data-original-title') || 'Beranda';
        brandWrapper.setAttribute('title', origTitle);
      }
    }
  }

  // Restore sidebar state from localStorage for desktop (sinkron pada <html> & <body>)
  function setSidebarCollapsed(collapsed) {
    document.documentElement.classList.toggle('sidebar-collapsed', collapsed);
    body.classList.toggle('sidebar-collapsed', collapsed);
    try { localStorage.setItem('sidebar_collapsed', collapsed ? 'true' : 'false'); } catch (err) {}
  }

  const isDesktop = window.innerWidth > 768;
  const savedSidebar = localStorage.getItem('sidebar_collapsed');

  if (isDesktop && savedSidebar === 'true') {
    document.documentElement.classList.add('sidebar-collapsed');
    body.classList.add('sidebar-collapsed');
  } else {
    document.documentElement.classList.remove('sidebar-collapsed');
    body.classList.remove('sidebar-collapsed');
  }
  updateBrandTooltip();

  // Toggle button click handler
  sidebarToggleBtns.forEach(btn => {
    btn.addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      if (window.innerWidth <= 768) {
        body.classList.toggle('sidebar-mobile-open');
      } else {
        setSidebarCollapsed(!body.classList.contains('sidebar-collapsed'));
        updateBrandTooltip();
      }
    });
  });

  // Clicking brand logo in collapsed mode expands sidebar
  if (brandWrapper) {
    brandWrapper.addEventListener('click', function (e) {
      if (window.innerWidth > 768 && body.classList.contains('sidebar-collapsed')) {
        e.preventDefault();
        setSidebarCollapsed(false);
        updateBrandTooltip();
      }
    });
  }

  // Close sidebar when clicking outside on mobile
  if (sidebarOverlay) {
    sidebarOverlay.addEventListener('click', function () {
      body.classList.remove('sidebar-mobile-open');
    });
  }

  // Submenu Dropdown Toggles (Perizinan, Rekap Absensi, etc.)
  document.querySelectorAll('.nav-group').forEach(group => {
    const toggleBtn = group.querySelector('.nav-item-has-sub');
    if (toggleBtn) {
      toggleBtn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        if (body.classList.contains('sidebar-collapsed')) {
          setSidebarCollapsed(false);
          group.classList.add('open');
        } else {
          group.classList.toggle('open');
        }

        if (group.classList.contains('open')) {
          setTimeout(() => {
            group.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            setTimeout(() => {
              const nav = document.getElementById('sidebarNav') || document.querySelector('.sidebar-nav');
              if (nav) {
                try { sessionStorage.setItem('sidebar_nav_scroll_top', String(Math.round(nav.scrollTop))); } catch (err) {}
              }
            }, 220);
          }, 80);
        }
      });
    }
  });

  // Kunci posisi scroll sidebar saat berpindah antar menu (tidak kembali ke atas)
  const sidebarNavEl = document.getElementById('sidebarNav') || document.querySelector('.sidebar-nav');
  if (sidebarNavEl) {
    const SCROLL_KEY = 'sidebar_nav_scroll_top';
    const OFFSET_KEY = 'sidebar_nav_clicked_offset';

    const saveSidebarScroll = function (clickedEl) {
      try {
        sessionStorage.setItem(SCROLL_KEY, String(Math.round(sidebarNavEl.scrollTop)));
        if (clickedEl && typeof clickedEl.getBoundingClientRect === 'function') {
          const navRect = sidebarNavEl.getBoundingClientRect();
          const itemRect = clickedEl.getBoundingClientRect();
          sessionStorage.setItem(OFFSET_KEY, String(Math.round(itemRect.top - navRect.top)));
        } else {
          sessionStorage.removeItem(OFFSET_KEY);
        }
      } catch (err) {}
    };

    const restoreSidebarScroll = function (isFinalPass) {
      try {
        const savedRaw = sessionStorage.getItem(SCROLL_KEY);
        const savedOffsetRaw = sessionStorage.getItem(OFFSET_KEY);
        const activeLink = sidebarNavEl.querySelector('.subnav-item.active, .nav-item.active:not(.nav-item-has-sub)');

        if (savedRaw !== null) {
          const savedTop = parseInt(savedRaw, 10);
          if (!isNaN(savedTop) && savedTop >= 0) {
            sidebarNavEl.scrollTop = savedTop;
          }

          // Jika grup menu di atasnya otomatis tertutup setelah pindah menu sehingga menu aktif terpotong di luar area pandang,
          // sesuaikan seminimal mungkin agar menu aktif tetap di posisi visual semula
          if (activeLink && sidebarNavEl.clientHeight > 0) {
            const navRect = sidebarNavEl.getBoundingClientRect();
            const itemRect = activeLink.getBoundingClientRect();
            const relTop = itemRect.top - navRect.top;
            const relBottom = itemRect.bottom - navRect.top;
            const isOutOfView = relTop < 0 || relBottom > sidebarNavEl.clientHeight;

            if (isOutOfView) {
              const prevOffset = savedOffsetRaw !== null ? parseInt(savedOffsetRaw, 10) : NaN;
              if (!isNaN(prevOffset) && prevOffset >= 0 && prevOffset <= sidebarNavEl.clientHeight - 24) {
                sidebarNavEl.scrollTop = Math.max(0, sidebarNavEl.scrollTop + (relTop - prevOffset));
              } else {
                activeLink.scrollIntoView({ behavior: 'auto', block: 'nearest' });
              }
              sessionStorage.setItem(SCROLL_KEY, String(Math.round(sidebarNavEl.scrollTop)));
            }
          }
          if (isFinalPass) {
            sessionStorage.removeItem(OFFSET_KEY);
          }
        } else if (activeLink && sidebarNavEl.clientHeight > 0) {
          // Kunjungan tab baru langsung ke menu bagian bawah: pastikan menu aktif terlihat
          const navRect = sidebarNavEl.getBoundingClientRect();
          const itemRect = activeLink.getBoundingClientRect();
          if (itemRect.top < navRect.top || itemRect.bottom > navRect.bottom) {
            activeLink.scrollIntoView({ behavior: 'auto', block: 'center' });
            sessionStorage.setItem(SCROLL_KEY, String(Math.round(sidebarNavEl.scrollTop)));
          }
        }
      } catch (err) {}
    };

    restoreSidebarScroll(false);
    requestAnimationFrame(function () {
      restoreSidebarScroll(true);
    });

    let scrollSaveTicking = false;
    sidebarNavEl.addEventListener('scroll', function () {
      if (scrollSaveTicking) return;
      scrollSaveTicking = true;
      requestAnimationFrame(function () {
        scrollSaveTicking = false;
        try {
          sessionStorage.setItem(SCROLL_KEY, String(Math.round(sidebarNavEl.scrollTop)));
        } catch (err) {}
      });
    }, { passive: true });

    window.addEventListener('pagehide', function () {
      try {
        sessionStorage.setItem(SCROLL_KEY, String(Math.round(sidebarNavEl.scrollTop)));
      } catch (err) {}
    });

    // Simpan posisi scroll tepat saat link menu diklik
    sidebarNavEl.querySelectorAll('a.nav-item, a.subnav-item').forEach(function (link) {
      link.addEventListener('click', function () {
        saveSidebarScroll(link);
      });
    });
  }

  // Kunci posisi scroll halaman utama saat klik Simpan / submit form yang kembali ke halaman & tab yang sama
  (function initFormScrollPreservation() {
    const PAGE_SCROLL_KEY = 'app_form_scroll_restore';

    function resolveAnchorEl(formOrId) {
      if (!formOrId) return null;
      if (typeof formOrId === 'string') {
        return document.getElementById(formOrId);
      }
      if (formOrId.getAttribute) {
        const explicitId = formOrId.getAttribute('data-scroll-anchor');
        if (explicitId) {
          const found = document.getElementById(explicitId);
          if (found) return found;
        }
      }
      if (formOrId.closest) {
        const rowWithId = formOrId.closest('tr[id], [data-scroll-anchor]');
        if (rowWithId) {
          const id = rowWithId.getAttribute('data-scroll-anchor') || rowWithId.id;
          if (id) return document.getElementById(id) || rowWithId;
        }
      }
      return null;
    }

    function saveCurrentScrollPosition(formOrAnchorId) {
      try {
        const y = Math.round(window.scrollY || document.documentElement.scrollTop || 0);
        const tab = new URLSearchParams(window.location.search).get('tab') || '';
        const anchorEl = resolveAnchorEl(formOrAnchorId);
        const payload = {
          path: window.location.pathname,
          tab: tab,
          y: y,
          anchorId: anchorEl && anchorEl.id ? anchorEl.id : null,
          anchorTop: anchorEl ? Math.round(anchorEl.getBoundingClientRect().top) : null,
          ts: Date.now()
        };
        sessionStorage.setItem(PAGE_SCROLL_KEY, JSON.stringify(payload));
      } catch (err) {}
    }

    window.saveCurrentScrollPosition = saveCurrentScrollPosition;

    function restoreSavedPageScroll(clearAfter) {
      try {
        const raw = sessionStorage.getItem(PAGE_SCROLL_KEY);
        if (!raw) return;
        const data = JSON.parse(raw);
        if (!data || !data.ts || (Date.now() - data.ts) > 15000) {
          sessionStorage.removeItem(PAGE_SCROLL_KEY);
          return;
        }
        const curTab = new URLSearchParams(window.location.search).get('tab') || '';
        if (data.path !== window.location.pathname || (data.tab || '') !== curTab) {
          return;
        }
        let targetY = typeof data.y === 'number' ? data.y : 0;
        if (data.anchorId && typeof data.anchorTop === 'number') {
          const anchorEl = document.getElementById(data.anchorId);
          if (anchorEl) {
            const curY = window.scrollY || document.documentElement.scrollTop || 0;
            targetY = Math.max(0, Math.round(curY + anchorEl.getBoundingClientRect().top - data.anchorTop));
          }
        }
        window.scrollTo({ top: targetY, behavior: 'auto' });
        if (clearAfter) {
          sessionStorage.removeItem(PAGE_SCROLL_KEY);
        }
      } catch (err) {}
    }

    restoreSavedPageScroll(false);
    requestAnimationFrame(function () {
      restoreSavedPageScroll(false);
    });
    window.addEventListener('load', function () {
      restoreSavedPageScroll(true);
    }, { once: true });

    // Bubble-phase: simpan posisi scroll untuk form yang tetap melakukan navigasi penuh
    document.addEventListener('submit', function (e) {
      if (e.defaultPrevented) return;
      const form = e.target;
      if (!form || form.tagName !== 'FORM') return;
      if (form.getAttribute('data-no-scroll-restore') === '1') return;
      const method = (form.getAttribute('method') || 'GET').toUpperCase();
      if (method === 'GET') return;
      saveCurrentScrollPosition(form);
    });
  })();

  // ==========================================
  // UNIVERSAL TOAST & ZERO-RELOAD LIVE UPDATE ENGINE
  // Memungkinkan pembaruan data (simpan/edit/hapus) di seluruh halaman langsung
  // memperbarui tampilan secara real-time tanpa reload halaman, sekaligus menjaga
  // posisi scroll, halaman tabel, pencarian, dan filter tetap utuh.
  // ==========================================
  (function initUniversalLiveUpdates() {
    var DEFERRED_TOAST_KEY = 'app_live_deferred_toast';

    function showAppToast(icon, title, text) {
      if (!text && !title) return;
      if (typeof Swal === 'undefined') return;
      var isDark = document.documentElement.classList.contains('dark-mode') || document.body.classList.contains('dark-mode');
      Swal.fire({
        toast: true,
        position: 'top-end',
        icon: icon || 'success',
        title: title || (icon === 'error' ? 'Terjadi Kesalahan!' : 'Berhasil!'),
        text: text || '',
        timer: icon === 'error' ? 5000 : 3500,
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
    }
    window.showAppToast = showAppToast;

    // Tampilkan toast tertunda jika sebelumnya ada redirect lintas halaman dari live form
    try {
      var deferredRaw = sessionStorage.getItem(DEFERRED_TOAST_KEY);
      if (deferredRaw) {
        sessionStorage.removeItem(DEFERRED_TOAST_KEY);
        var deferred = JSON.parse(deferredRaw);
        if (deferred && deferred.ts && (Date.now() - deferred.ts) < 15000 && (deferred.text || deferred.title)) {
          setTimeout(function () {
            showAppToast(deferred.icon || 'success', deferred.title, deferred.text);
          }, 80);
        }
      }
    } catch (err) {}

    function extractFlashFromDoc(doc) {
      if (!doc || !doc.body) return null;
      var errMsg = doc.body.getAttribute('data-flash-error');
      if (errMsg && errMsg.trim() !== '') {
        return { icon: 'error', title: 'Terjadi Kesalahan!', text: errMsg.trim() };
      }
      var okMsg = doc.body.getAttribute('data-flash-success');
      if (okMsg && okMsg.trim() !== '') {
        return { icon: 'success', title: 'Berhasil!', text: okMsg.trim() };
      }
      var errBanner = doc.querySelector('.alert-error, .er-alert-error, .alert-danger');
      if (errBanner) {
        var eText = (errBanner.textContent || '').replace(/\s+/g, ' ').trim();
        if (eText) return { icon: 'error', title: 'Terjadi Kesalahan!', text: eText };
      }
      var okBanner = doc.querySelector('.alert-success, .er-alert-success');
      if (okBanner) {
        var oText = (okBanner.textContent || '').replace(/\s+/g, ' ').trim();
        if (oText) return { icon: 'success', title: 'Berhasil!', text: oText };
      }
      return null;
    }

    function isExcludedLiveUrl(urlObj) {
      if (!urlObj || urlObj.origin !== window.location.origin) return true;
      return /\/(login|logout|register|password|switch-lembaga|lembaga\/switch|room|export|download|cetak|print|pdf|excel|template)(\/|$|\?)/i.test(urlObj.pathname);
    }

    function executeSwappedScripts(container) {
      // Hapus listener document yang pernah didaftarkan oleh script halaman hasil swap sebelumnya agar tidak ganda
      if (Array.isArray(window._liveSwapDocListeners)) {
        window._liveSwapDocListeners.forEach(function (entry) {
          try {
            document.removeEventListener(entry.type, entry.listener, entry.options);
          } catch (e) {}
        });
      }
      window._liveSwapDocListeners = [];

      var scripts = Array.from(container.querySelectorAll('script'));
      if (scripts.length === 0) return;

      var pendingDomReady = [];
      var origDocAdd = document.addEventListener.bind(document);

      document.addEventListener = function (type, listener, options) {
        if (type === 'DOMContentLoaded' && typeof listener === 'function') {
          pendingDomReady.push(listener);
          return;
        }
        window._liveSwapDocListeners.push({ type: type, listener: listener, options: options });
        return origDocAdd(type, listener, options);
      };

      try {
        scripts.forEach(function (oldScript) {
          if (oldScript.src) return;
          var sType = (oldScript.getAttribute('type') || '').trim().toLowerCase();
          if (sType && sType !== 'text/javascript' && sType !== 'application/javascript') return;
          var code = oldScript.textContent || '';
          if (!code.trim()) return;

          var hasTopConstOrLet = /^\s*(const|let)\s+/m.test(code) && !/['"]use strict['"]/.test(code);
          var execCode = hasTopConstOrLet ? ('{\n' + code + '\n}') : code;

          var freshScript = document.createElement('script');
          freshScript.textContent = execCode;
          oldScript.parentNode.replaceChild(freshScript, oldScript);
        });

        pendingDomReady.forEach(function (fn) {
          try {
            fn.call(document, new Event('DOMContentLoaded'));
          } catch (err) {
            console.warn('Live swap init callback error:', err);
          }
        });
      } finally {
        document.addEventListener = origDocAdd;
      }
    }

    function stripDuplicateFlashBanners(root) {
      if (!root) return;
      root.querySelectorAll('.alert-banner.alert-success, .alert-banner.alert-error, .alert-banner.alert-danger, .er-alert-success, .er-alert-danger, .pk-alert-success, .pk-alert-danger').forEach(function (el) {
        if (el.closest('.app-modal, .er-modal-backdrop, .pk-modal-backdrop')) return;
        // Pertahankan banner validasi yang berisi daftar kesalahan (<ul>) agar pengguna bisa melihat detail tiap kolom
        if (el.querySelector('ul')) return;
        el.remove();
      });
    }

    function applyLiveHtmlUpdate(html, finalUrlStr, opts) {
      opts = opts || {};
      var currentMain = document.querySelector('main.app-content');
      if (!currentMain) return false;

      // Jangan swap halaman berbasis Alpine.js, Chart.js, atau skrip eksternal <script src> agar state reaktif/skrip tetap utuh
      if (opts.liveMode !== 'in-place' && currentMain.querySelector('[x-data], canvas, script[src]')) return false;

      var parser = new DOMParser();
      var doc = parser.parseFromString(html, 'text/html');
      var toastData = opts.toast || extractFlashFromDoc(doc);

      // Perbarui meta CSRF jika berubah
      var newCsrf = doc.querySelector('meta[name="csrf-token"]');
      var curCsrf = document.querySelector('meta[name="csrf-token"]');
      if (newCsrf && curCsrf && newCsrf.getAttribute('content')) {
        curCsrf.setAttribute('content', newCsrf.getAttribute('content'));
      }

      var finalUrl = new URL(finalUrlStr || window.location.href, window.location.origin);
      var curUrl = new URL(window.location.href);

      // Mode IN-PLACE: data sudah tampil di input pengguna -> nol DOM swap, nol kedipan, scroll 100% diam!
      if (opts.liveMode === 'in-place') {
        if (typeof window.closeAllFiSelects === 'function') {
          window.closeAllFiSelects();
        }
        if (finalUrl.href !== window.location.href && finalUrl.pathname === curUrl.pathname) {
          try {
            history.replaceState(null, '', finalUrl.pathname + finalUrl.search + finalUrl.hash);
          } catch (e) {}
        }
        if (toastData) {
          showAppToast(toastData.icon, toastData.title, toastData.text);
        }
        return true;
      }

      var newMain = doc.querySelector('main.app-content');
      if (!newMain || newMain.querySelector('[x-data], canvas')) return false;

      var curTab = curUrl.searchParams.get('tab') || '';
      var newTab = finalUrl.searchParams.get('tab') || '';
      var sameTab = (finalUrl.pathname === curUrl.pathname) && (curTab === newTab);

      // 1. Rekam posisi scroll & anchor sebelum swap
      var savedY = Math.round(window.scrollY || document.documentElement.scrollTop || 0);
      var anchorId = null;
      var anchorTop = null;
      if (opts.anchorEl && opts.anchorEl.id) {
        anchorId = opts.anchorEl.id;
        anchorTop = Math.round(opts.anchorEl.getBoundingClientRect().top);
      }

      // Kunci tinggi <main> sementara dan matikan transisi selama 1 frame agar scroll tidak pernah meloncat ke atas
      var prevMinHeight = currentMain.style.minHeight;
      var lockedHeight = Math.max(currentMain.offsetHeight || 0, window.innerHeight || 0);
      currentMain.style.minHeight = lockedHeight + 'px';
      document.documentElement.classList.add('no-sidebar-transition');

      var releaseLayoutLock = function () {
        currentMain.style.minHeight = prevMinHeight || '';
        document.documentElement.classList.remove('no-sidebar-transition');
      };

      // Mode PARTIAL TARGET SWAP: hanya perbarui satu kartu/tabel tanpa menyentuh header/tab/filter atas
      if (opts.liveTarget) {
        var curTarget = document.querySelector(opts.liveTarget);
        var newTarget = doc.querySelector(opts.liveTarget);
        if (curTarget && newTarget) {
          if (typeof window.closeAllFiSelects === 'function') {
            window.closeAllFiSelects();
          }
          document.querySelectorAll('.app-modal.is-active, .app-modal.active').forEach(function (m) {
            m.classList.remove('is-active', 'active');
          });
          document.querySelectorAll('.er-modal-backdrop.open, .pk-modal-backdrop.open').forEach(function (m) {
            m.classList.remove('open');
          });
          document.body.style.overflow = '';

          curTarget.innerHTML = newTarget.innerHTML;
          if (typeof window.initFilamentTables === 'function') {
            window.initFilamentTables();
          }
          if (typeof window.initFilamentSelects === 'function') {
            window.initFilamentSelects();
          }
          if (finalUrl.href !== window.location.href && finalUrl.pathname === curUrl.pathname) {
            try {
              history.replaceState(null, '', finalUrl.pathname + finalUrl.search + finalUrl.hash);
            } catch (e) {}
          }
          window.scrollTo({ top: savedY, behavior: 'auto' });
          requestAnimationFrame(function () {
            window.scrollTo({ top: savedY, behavior: 'auto' });
            releaseLayoutLock();
          });
          if (toastData) {
            showAppToast(toastData.icon, toastData.title, toastData.text);
          }
          return true;
        }
      }

      var tableStates = [];
      currentMain.querySelectorAll('.fi-ta-enhanced').forEach(function (card) {
        if (typeof card._fiGetState === 'function') {
          tableStates.push(card._fiGetState());
        } else {
          tableStates.push(null);
        }
      });

      // 2. Tutup modal terbuka & bersihkan portal/modal hoisted lama agar tidak menumpuk
      if (typeof window.closeAllFiSelects === 'function') {
        window.closeAllFiSelects();
      }
      document.querySelectorAll('.app-modal.is-active, .app-modal.active').forEach(function (m) {
        m.classList.remove('is-active', 'active');
      });
      document.querySelectorAll('.er-modal-backdrop.open, .pk-modal-backdrop.open').forEach(function (m) {
        m.classList.remove('open');
      });
      document.body.style.overflow = '';

      document.querySelectorAll('[data-fi-hoisted-modal="1"]').forEach(function (m) {
        m.remove();
      });
      document.querySelectorAll('.fi-select-popover').forEach(function (p) {
        p.remove();
      });

      // 3. Jika Toast akan ditampilkan, hapus banner flash duplikat di dalam newMain agar posisi konten tidak bergeser turun
      if (toastData) {
        stripDuplicateFlashBanners(newMain);
      }

      // 4. Swap konten <main class="app-content"> sambil mempertahankan .page-header jika identik
      var existingHeader = currentMain.querySelector(':scope > .page-header');
      var incomingHeader = newMain.querySelector(':scope > .page-header');
      if (existingHeader && incomingHeader && existingHeader.outerHTML === incomingHeader.outerHTML) {
        incomingHeader.remove();
        while (existingHeader.nextSibling) {
          currentMain.removeChild(existingHeader.nextSibling);
        }
        var frag = document.createDocumentFragment();
        while (newMain.firstChild) {
          frag.appendChild(newMain.firstChild);
        }
        currentMain.appendChild(frag);
      } else {
        currentMain.innerHTML = newMain.innerHTML;
      }

      // 5. Jalankan ulang script inline di dalam <main> secara aman
      executeSwappedScripts(currentMain);

      // 6. Re-inisialisasi tabel, kartu mobile, dan select dropdown kustom
      if (typeof window.initFilamentTables === 'function') {
        window.initFilamentTables();
      }
      if (typeof window.initStandaloneFlutterMobileTables === 'function') {
        window.initStandaloneFlutterMobileTables();
      }
      if (typeof window.initFilamentSelects === 'function') {
        window.initFilamentSelects();
      }

      // 7. Pulihkan state tabel (halaman pagination, pencarian, per-halaman, filter) jika tetap di tab yang sama
      if (sameTab && tableStates.length > 0) {
        var newEnhancedCards = currentMain.querySelectorAll('.fi-ta-enhanced');
        newEnhancedCards.forEach(function (card, idx) {
          if (tableStates[idx] && typeof card._fiRestoreState === 'function') {
            card._fiRestoreState(tableStates[idx]);
          }
        });
      }

      // Beri tahu modul halaman spesifik agar bisa mengikat ulang listener/tabel tanpa reload
      try {
        document.dispatchEvent(new CustomEvent('app:live-swapped', {
          detail: { url: finalUrl.href, pathname: finalUrl.pathname }
        }));
      } catch (e) {}

      // 8. Sinkronkan URL browser tanpa reload
      if (finalUrl.href !== window.location.href && finalUrl.pathname === curUrl.pathname) {
        try {
          history.replaceState(null, '', finalUrl.pathname + finalUrl.search + finalUrl.hash);
        } catch (e) {}
      }

      // 9. Pulihkan posisi scroll secara presisi SEBELUM melepaskan kunci tinggi halaman
      var preserveScroll = opts.preserveScroll !== undefined ? !!opts.preserveScroll : sameTab;
      if (preserveScroll) {
        var restoreNow = function () {
          var targetY = savedY;
          if (anchorId && typeof anchorTop === 'number') {
            var newAnchor = document.getElementById(anchorId);
            if (newAnchor) {
              var curY = window.scrollY || document.documentElement.scrollTop || 0;
              targetY = Math.max(0, Math.round(curY + newAnchor.getBoundingClientRect().top - anchorTop));
            }
          }
          window.scrollTo({ top: targetY, behavior: 'auto' });
        };
        restoreNow();
        requestAnimationFrame(function () {
          restoreNow();
          releaseLayoutLock();
        });
      } else {
        window.scrollTo({ top: 0, behavior: 'auto' });
        requestAnimationFrame(releaseLayoutLock);
      }

      // 10. Tampilkan notifikasi toast (dari server flash atau opsi pemanggil)
      if (toastData) {
        showAppToast(toastData.icon, toastData.title, toastData.text);
      }

      return true;
    }
    window.applyLiveHtmlUpdate = applyLiveHtmlUpdate;

    function liveRefreshCurrentPage(opts) {
      opts = opts || {};
      var targetUrl = opts.url || window.location.href;
      return fetch(targetUrl, {
        method: 'GET',
        credentials: 'same-origin',
        headers: {
          'Accept': 'text/html, application/xhtml+xml',
          'X-App-Live-Form': '1'
        }
      })
      .then(function (res) {
        if (!res.ok) throw new Error('HTTP ' + res.status);
        return res.text().then(function (html) {
          var ok = applyLiveHtmlUpdate(html, res.url, opts);
          if (!ok) {
            window.location.href = res.url || targetUrl;
          }
        });
      })
      .catch(function () {
        if (typeof window.saveCurrentScrollPosition === 'function') {
          window.saveCurrentScrollPosition();
        }
        window.location.reload();
      });
    }
    window.liveRefreshCurrentPage = liveRefreshCurrentPage;

    // Interceptor universal (bubble-phase) untuk seluruh form pembaruan data (POST/PUT/PATCH/DELETE)
    document.addEventListener('submit', function (e) {
      if (e.defaultPrevented) return;

      var form = e.target;
      if (!form || form.tagName !== 'FORM') return;
      if (form.hasAttribute('data-no-live') || form.dataset.noLive === '1') return;
      if ((form.getAttribute('target') || '').toLowerCase() === '_blank') return;

      var method = (form.getAttribute('method') || 'GET').toUpperCase();
      if (method === 'GET') return;

      var currentMain = document.querySelector('main.app-content');
      if (!currentMain || !currentMain.contains(form) && !form.closest('.app-modal, .er-modal-backdrop, .pk-modal-backdrop')) {
        // Izinkan juga form modal yang di-hoist ke body, tapi abaikan form di sidebar/topbar (misal logout)
        if (!form.hasAttribute('data-fi-hoisted-modal') && !form.closest('[data-fi-hoisted-modal="1"]')) {
          return;
        }
      }
      if (currentMain && currentMain.querySelector('[x-data], canvas')) return;

      var actionAttr = form.getAttribute('action') || window.location.href;
      var actionUrl;
      try {
        actionUrl = new URL(actionAttr, window.location.origin);
      } catch (err) {
        return;
      }
      if (isExcludedLiveUrl(actionUrl)) return;

      e.preventDefault();
      try { sessionStorage.removeItem('app_form_scroll_restore'); } catch (err) {}

      // Cegah double-submit
      if (form.dataset.liveSubmitting === '1') return;
      form.dataset.liveSubmitting = '1';

      var submitter = e.submitter || null;
      var formData;
      try {
        formData = submitter ? new FormData(form, submitter) : new FormData(form);
      } catch (err) {
        formData = new FormData(form);
        if (submitter && submitter.name) {
          formData.append(submitter.name, submitter.value || '');
        }
      }

      var busyBtn = (submitter && (submitter.tagName === 'BUTTON' || submitter.tagName === 'INPUT'))
        ? submitter
        : form.querySelector('button[type="submit"], input[type="submit"]');
      var prevDisabled = busyBtn ? busyBtn.disabled : false;
      var prevOpacity = busyBtn ? busyBtn.style.opacity : '';
      if (busyBtn) {
        busyBtn.disabled = true;
        busyBtn.style.opacity = '0.7';
      }

      // Baca mode pembaruan form (in-place / partial target / default smart swap)
      var liveMode = (form.getAttribute('data-live-mode') || '').trim().toLowerCase();
      var liveTarget = (form.getAttribute('data-live-target') || '').trim();

      // Cari anchor baris/kartu agar posisi scroll terkunci akurat
      var anchorEl = null;
      var explicitAnchor = form.getAttribute('data-scroll-anchor');
      if (explicitAnchor) {
        anchorEl = document.getElementById(explicitAnchor);
      }
      if (!anchorEl) {
        var closestAnchored = form.closest('tr[id], .er-card[id], .table-card[id], .form-section-card[id]');
        if (closestAnchored) anchorEl = closestAnchored;
      }

      fetch(actionUrl.toString(), {
        method: 'POST',
        body: formData,
        credentials: 'same-origin',
        redirect: 'follow',
        headers: {
          'Accept': 'text/html, application/xhtml+xml, application/json;q=0.9',
          'X-App-Live-Form': '1'
        }
      })
      .then(function (res) {
        var contentType = (res.headers.get('content-type') || '').toLowerCase();

        // Kasus 1: Endpoint mengembalikan JSON
        if (contentType.indexOf('application/json') !== -1) {
          return res.json().then(function (data) {
            if (!res.ok || (data && data.ok === false) || (data && data.success === false)) {
              var msg = (data && data.message) || 'Gagal menyimpan perubahan.';
              if (data && data.errors) {
                var k = Object.keys(data.errors)[0];
                if (k && data.errors[k] && data.errors[k][0]) msg = data.errors[k][0];
              }
              showAppToast('error', 'Terjadi Kesalahan!', msg);
              return;
            }
            var okText = (data && data.message) || 'Perubahan berhasil disimpan.';
            return liveRefreshCurrentPage({
              anchorEl: anchorEl,
              toast: { icon: 'success', title: 'Berhasil!', text: okText }
            });
          });
        }

        // Kasus 2: Non-HTML (misal unduhan file/PDF/Excel)
        if (contentType.indexOf('text/html') === -1) {
          return res.blob().then(function (blob) {
            var disp = res.headers.get('content-disposition') || '';
            var match = /filename\*?=(?:UTF-8''|")?([^";\r\n]+)/i.exec(disp);
            var filename = match ? decodeURIComponent(match[1].replace(/"/g, '')) : 'unduhan';
            var blobUrl = URL.createObjectURL(blob);
            var a = document.createElement('a');
            a.href = blobUrl;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            setTimeout(function () { URL.revokeObjectURL(blobUrl); }, 2000);
          });
        }

        // Kasus 3: Respons HTML standar Laravel
        if (!res.ok) {
          if (res.status === 419) {
            showAppToast('warning', 'Sesi Halaman Kedaluwarsa', 'Silakan muat ulang halaman lalu simpan kembali.');
            return;
          }
          if (res.status === 403) {
            showAppToast('error', 'Akses Ditolak', 'Anda tidak memiliki izin untuk melakukan tindakan ini.');
            return;
          }
          showAppToast('error', 'Gagal Memproses (' + res.status + ')', 'Terjadi kendala pada server. Silakan periksa isian atau muat ulang halaman.');
          return;
        }

        return res.text().then(function (html) {
          var finalUrl = new URL(res.url || window.location.href, window.location.origin);
          var curUrl = new URL(window.location.href);

          // Jika server mengarahkan ke halaman BERBEDA (misal /pendaftaran/create -> /pendaftaran/12 atau /login),
          // bawa flash toast via sessionStorage lalu navigasi ke halaman tujuan tanpa double-POST
          if (finalUrl.pathname !== curUrl.pathname) {
            var tempDoc = new DOMParser().parseFromString(html, 'text/html');
            var flash = extractFlashFromDoc(tempDoc);
            if (flash) {
              try {
                sessionStorage.setItem(DEFERRED_TOAST_KEY, JSON.stringify({
                  icon: flash.icon,
                  title: flash.title,
                  text: flash.text,
                  ts: Date.now()
                }));
              } catch (err) {}
            }
            window.location.href = finalUrl.href;
            return;
          }

          // Tetap di halaman yang sama: perbarui DOM langsung di tempat tanpa reload halaman!
          var swapped = applyLiveHtmlUpdate(html, finalUrl.href, {
            anchorEl: anchorEl,
            liveMode: liveMode,
            liveTarget: liveTarget
          });
          if (!swapped) {
            if (typeof window.saveCurrentScrollPosition === 'function') {
              window.saveCurrentScrollPosition(form);
            }
            window.location.href = finalUrl.href;
          }
        });
      })
      .catch(function () {
        showAppToast('error', 'Terjadi Kesalahan!', 'Gagal terhubung ke server. Silakan coba lagi.');
      })
      .finally(function () {
        delete form.dataset.liveSubmitting;
        if (busyBtn && document.body.contains(busyBtn)) {
          busyBtn.disabled = prevDisabled;
          busyBtn.style.opacity = prevOpacity;
        }
      });
    });
  })();

  // Close sidebar on mobile when navigating (both nav-item and subnav-item)
  document.querySelectorAll('.sidebar-nav .nav-item:not(.nav-item-has-sub), .sidebar-nav .subnav-item').forEach(item => {
    item.addEventListener('click', function () {
      if (window.innerWidth <= 768) {
        body.classList.remove('sidebar-mobile-open');
      }
    });
  });

  // Close sidebar on Escape key
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && body.classList.contains('sidebar-mobile-open')) {
      body.classList.remove('sidebar-mobile-open');
    }
  });

  // Sticky Topbar Glass Scroll State (hanya sentuh DOM saat status berubah)
  const appHeader = document.querySelector('.app-header');
  if (appHeader) {
    let lastHeaderScrolled = null;
    const syncHeaderGlass = function () {
      const scrolled = window.scrollY > 8;
      if (scrolled !== lastHeaderScrolled) {
        lastHeaderScrolled = scrolled;
        appHeader.classList.toggle('is-scrolled', scrolled);
      }
    };
    syncHeaderGlass();
    window.addEventListener('scroll', syncHeaderGlass, { passive: true });
  }

  // Handle window resize
  window.addEventListener('resize', function () {
    if (window.innerWidth > 768) {
      body.classList.remove('sidebar-mobile-open');
      const saved = localStorage.getItem('sidebar_collapsed');
      const isCol = saved === 'true';
      document.documentElement.classList.toggle('sidebar-collapsed', isCol);
      body.classList.toggle('sidebar-collapsed', isCol);
    }
  });

  // ==========================================
  // UNIVERSAL APP MODAL CONTROLLER
  // ==========================================
  function openAppModal(modalId) {
    var modal = document.getElementById(modalId);
    if (modal) {
      modal.classList.add('is-active');
      document.body.style.overflow = 'hidden';
      var firstInput = modal.querySelector('input:not([type="hidden"]), select, textarea');
      if (firstInput) {
        setTimeout(function() { firstInput.focus(); }, 100);
      }
    }
  }

  function closeAppModal(modal) {
    if (modal) {
      modal.classList.remove('is-active');
      if (!document.querySelector('.app-modal.is-active')) {
        document.body.style.overflow = '';
      }
    }
  }

  document.addEventListener('click', function (e) {
    var targetBtn = e.target.closest('[data-modal-target]');
    if (targetBtn) {
      e.preventDefault();
      var targetId = targetBtn.getAttribute('data-modal-target');
      openAppModal(targetId);
      return;
    }

    var closeBtn = e.target.closest('[data-modal-close]');
    if (closeBtn) {
      e.preventDefault();
      closeAppModal(closeBtn.closest('.app-modal'));
      return;
    }

    if (e.target.classList.contains('app-modal')) {
      closeAppModal(e.target);
    }
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      var activeModal = document.querySelector('.app-modal.is-active');
      if (activeModal) {
        closeAppModal(activeModal);
      }
    }
  });

  // ==========================================
  // GAMBAR 5 CENTERED CONFIRMATION MODAL (.fi-confirm-*)
  // ==========================================
  function ensureGlobalFiConfirmModal() {
    var existing = document.getElementById('globalFiConfirmModal');
    if (existing) return existing;

    var backdrop = document.createElement('div');
    backdrop.id = 'globalFiConfirmModal';
    backdrop.className = 'fi-confirm-backdrop';
    backdrop.setAttribute('role', 'dialog');
    backdrop.setAttribute('aria-modal', 'true');
    backdrop.innerHTML =
      '<div class="fi-confirm-dialog">' +
        '<button type="button" class="fi-confirm-close" data-fi-confirm-close aria-label="Tutup">' +
          '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
            '<line x1="18" y1="6" x2="6" y2="18"></line>' +
            '<line x1="6" y1="6" x2="18" y2="18"></line>' +
          '</svg>' +
        '</button>' +
        '<div class="fi-confirm-icon is-danger" data-fi-confirm-icon>' +
          '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
            '<polyline points="3 6 5 6 21 6"></polyline>' +
            '<path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>' +
            '<line x1="10" y1="11" x2="10" y2="17"></line>' +
            '<line x1="14" y1="11" x2="14" y2="17"></line>' +
          '</svg>' +
        '</div>' +
        '<h3 class="fi-confirm-title" data-fi-confirm-title>Konfirmasi</h3>' +
        '<p class="fi-confirm-desc" data-fi-confirm-desc>Apakah Anda yakin ingin melanjutkan tindakan ini?</p>' +
        '<div class="fi-confirm-actions">' +
          '<button type="button" class="fi-confirm-btn-cancel" data-fi-confirm-cancel>Batal</button>' +
          '<button type="button" class="fi-confirm-btn-submit" data-fi-confirm-submit>Hapus</button>' +
        '</div>' +
      '</div>';

    document.body.appendChild(backdrop);

    backdrop.addEventListener('click', function (ev) {
      if (ev.target === backdrop || ev.target.closest('[data-fi-confirm-close]') || ev.target.closest('[data-fi-confirm-cancel]')) {
        backdrop.classList.remove('is-open');
      }
    });

    document.addEventListener('keydown', function (ev) {
      if (ev.key === 'Escape' && backdrop.classList.contains('is-open')) {
        backdrop.classList.remove('is-open');
      }
    });

    return backdrop;
  }

  window.showFiConfirmModal = function (opts) {
    opts = opts || {};
    var modal = ensureGlobalFiConfirmModal();
    var iconWrap = modal.querySelector('[data-fi-confirm-icon]');
    var titleEl = modal.querySelector('[data-fi-confirm-title]');
    var descEl = modal.querySelector('[data-fi-confirm-desc]');
    var cancelBtn = modal.querySelector('[data-fi-confirm-cancel]');
    var submitBtn = modal.querySelector('[data-fi-confirm-submit]');

    var variant = opts.variant || 'danger';
    iconWrap.className = 'fi-confirm-icon ' + (variant === 'primary' ? 'is-primary' : 'is-danger');
    if (variant === 'primary') {
      iconWrap.innerHTML =
        '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
          '<polyline points="20 6 9 17 4 12"></polyline>' +
        '</svg>';
    } else {
      iconWrap.innerHTML =
        '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
          '<polyline points="3 6 5 6 21 6"></polyline>' +
          '<path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>' +
          '<line x1="10" y1="11" x2="10" y2="17"></line>' +
          '<line x1="14" y1="11" x2="14" y2="17"></line>' +
        '</svg>';
    }

    titleEl.textContent = opts.title || 'Konfirmasi';
    descEl.textContent = opts.description || 'Apakah Anda yakin ingin melakukan tindakan ini?';
    cancelBtn.textContent = opts.cancelText || 'Batal';
    submitBtn.textContent = opts.confirmText || (variant === 'primary' ? 'Lanjutkan' : 'Hapus');
    submitBtn.disabled = false;
    submitBtn.className = 'fi-confirm-btn-submit' + (variant === 'primary' ? ' is-primary' : '');

    var newSubmit = submitBtn.cloneNode(true);
    submitBtn.parentNode.replaceChild(newSubmit, submitBtn);

    newSubmit.addEventListener('click', function () {
      if (typeof opts.onConfirm === 'function') {
        var res = opts.onConfirm(newSubmit, modal);
        if (res && typeof res.then === 'function') {
          newSubmit.disabled = true;
          newSubmit.textContent = 'Memproses...';
          res.finally(function () {
            modal.classList.remove('is-open');
          });
          return;
        }
      }
      modal.classList.remove('is-open');
    });

    modal.classList.add('is-open');
  };

  // ==========================================
  // UNIVERSAL CONFIRMATION HANDLER (GAMBAR 5 + SWAL FALLBACK)
  // ==========================================
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.js-swal-confirm');
    if (!btn) return;

    e.preventDefault();
    e.stopPropagation();

    var form = btn.closest('form');
    var title = btn.getAttribute('data-title') || 'Konfirmasi';
    var text = btn.getAttribute('data-text') || '';
    var html = btn.getAttribute('data-html') || '';
    var icon = btn.getAttribute('data-icon') || 'warning';
    var confirmText = btn.getAttribute('data-confirm-text') || 'Hapus';
    var cancelText = btn.getAttribute('data-cancel-text') || 'Batal';
    var confirmColor = (btn.getAttribute('data-confirm-color') || '#DC2626').toUpperCase();

    function submitTargetForm() {
      if (!form) return;
      if (btn.name && btn.value) {
        var hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = btn.name;
        hidden.value = btn.value;
        form.appendChild(hidden);
      }
      if (typeof form.requestSubmit === 'function') {
        form.requestSubmit();
      } else {
        form.submit();
      }
    }

    if (btn.closest('.fi-ta-ctn') || typeof Swal === 'undefined') {
      var cleanDesc = text;
      if (!cleanDesc && html) {
        var tmp = document.createElement('div');
        tmp.innerHTML = html.replace(/<br\s*\/?>/gi, ' ');
        cleanDesc = (tmp.textContent || tmp.innerText || '').replace(/\s+/g, ' ').trim();
      }
      var isPositive = confirmColor.indexOf('10B981') !== -1 || confirmColor.indexOf('059669') !== -1 || confirmColor.indexOf('0052FF') !== -1 || confirmColor.indexOf('2563EB') !== -1;
      window.showFiConfirmModal({
        title: title.replace(/\?$/, ''),
        description: cleanDesc || 'Apakah Anda yakin ingin melakukan tindakan ini?',
        confirmText: confirmText,
        cancelText: cancelText,
        variant: isPositive ? 'primary' : 'danger',
        onConfirm: submitTargetForm
      });
      return;
    }

    var isDark = document.documentElement.classList.contains('dark-mode') || document.body.classList.contains('dark-mode');

    var swalOptions = {
      title: title,
      icon: icon,
      showCancelButton: true,
      confirmButtonText: confirmText,
      cancelButtonText: cancelText,
      confirmButtonColor: confirmColor,
      cancelButtonColor: isDark ? '#334155' : '#94A3B8',
      reverseButtons: true,
      focusCancel: true,
      background: isDark ? '#141C28' : '#FFFFFF',
      color: isDark ? '#F8FAFC' : '#111827',
      backdrop: 'rgba(15, 23, 42, 0.45)',
      customClass: {
        popup: 'swal2-modern-popup',
        title: 'swal2-modern-title',
        htmlContainer: 'swal2-modern-html',
        confirmButton: 'swal2-modern-btn swal2-btn-confirm',
        cancelButton: 'swal2-modern-btn swal2-btn-cancel'
      }
    };

    if (html) {
      swalOptions.html = html;
    } else if (text) {
      swalOptions.text = text;
    }

    Swal.fire(swalOptions).then(function (result) {
      if (result.isConfirmed) {
        submitTargetForm();
      }
    });
  });

  // ==========================================
  // UNIVERSAL FILAMENT V4 TABLE ENHANCER (.fi-ta-ctn)
  // ==========================================
  function humanizeFilterLabel(ctrl) {
    var explicitLabel = ctrl.getAttribute('aria-label') || ctrl.getAttribute('title');
    if (explicitLabel && explicitLabel.length < 40) return explicitLabel;

    if (ctrl.tagName === 'SELECT' && ctrl.options.length > 0) {
      var firstOpt = (ctrl.options[0].textContent || '').trim();
      if (/^semua\s+/i.test(firstOpt)) {
        return firstOpt.replace(/^semua\s+/i, '').trim();
      }
    }

    var rawName = (ctrl.getAttribute('name') || ctrl.id || 'Filter')
      .replace(/^filter_/, '')
      .replace(/_id$/, '')
      .replace(/_/g, ' ');
    return rawName.charAt(0).toUpperCase() + rawName.slice(1);
  }

  function downloadSelectedCsv(table, selectedRows) {
    var headers = [];
    var ths = Array.from(table.tHead.rows[0].cells);
    var skipCols = new Set();

    ths.forEach(function (th, idx) {
      var txt = (th.textContent || '').replace(/\s+/g, ' ').trim();
      if (th.classList.contains('fi-ta-th-check') || /^aksi/i.test(txt) || (!txt && idx === ths.length - 1)) {
        skipCols.add(idx);
      } else {
        headers.push('"' + txt.replace(/"/g, '""') + '"');
      }
    });

    var lines = [headers.join(',')];
    selectedRows.forEach(function (tr) {
      var vals = [];
      Array.from(tr.cells).forEach(function (td, idx) {
        if (skipCols.has(idx)) return;
        var cellTxt = (td.textContent || '').replace(/\s+/g, ' ').trim();
        vals.push('"' + cellTxt.replace(/"/g, '""') + '"');
      });
      lines.push(vals.join(','));
    });

    var csvContent = '\uFEFF' + lines.join('\r\n');
    var blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    var url = URL.createObjectURL(blob);
    var link = document.createElement('a');
    link.href = url;
    link.download = 'data-terpilih-' + new Date().toISOString().slice(0, 10) + '.csv';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
  }

  // ==========================================
  // GLOBAL AUTO-FLUTTER MOBILE CARD ENGINE (<= 768px)
  // Mengonversi otomatis tabel standar yang belum punya tampilan mobile khusus menjadi kartu Material 3
  // ==========================================
  function hoistModalsFromTable(table) {
    if (!table || !table.tBodies || !table.tBodies.length) return;
    var modals = table.tBodies[0].querySelectorAll('.app-modal, .clean-modal-backdrop, .pk-modal-backdrop, [role="dialog"]');
    Array.from(modals).forEach(function (mdl) {
      mdl.classList.add('fl-auto-bottom-modal');
      mdl.setAttribute('data-fi-hoisted-modal', '1');
      document.body.appendChild(mdl);
    });
  }

  function shouldAutoFlutterTable(table, card) {
    if (!table || !card || !table.tHead || !table.tHead.rows.length || !table.tBodies.length) return false;
    if (table.closest('form')) return false;
    if (table.closest('.app-modal, .clean-modal-backdrop, .pk-modal-backdrop, [role="dialog"]')) return false;
    if (table.hasAttribute('data-no-flutter-mobile') || card.hasAttribute('data-no-flutter-mobile')) return false;
    if (table.classList.contains('no-flutter-mobile') || card.classList.contains('no-flutter-mobile')) return false;
    if (
      card.classList.contains('dw-desktop-only') ||
      card.classList.contains('soal-desktop-only') ||
      card.classList.contains('ujian-cfg-desktop-only') ||
      card.classList.contains('has-mobile-list') ||
      card.querySelector('.mobile-siswa-list')
    ) {
      return false;
    }

    // Lewati tabel matriks kalender / multi-row header (mis. absensi 31 tanggal)
    if (table.tHead.rows.length > 1) return false;
    var allThs = Array.from(table.tHead.rows[0].cells);
    var realThs = allThs.filter(function (th) { return !th.classList.contains('fi-ta-th-check'); });
    if (realThs.length < 2 || realThs.length > 14) return false;
    for (var i = 0; i < realThs.length; i++) {
      if ((realThs[i].colSpan || 1) > 1 || realThs[i].classList.contains('th-date-group')) {
        return false;
      }
    }

    // Hoist modal tertanam di dalam <td> sebelum mengecek input inline
    hoistModalsFromTable(table);

    // Lewati tabel editor spreadsheet yang punya input/select/textarea aktif di dalam sel
    var tbody = table.tBodies[0];
    var inlineInputs = tbody.querySelectorAll('input:not(.fi-ta-checkbox):not([type="hidden"]):not([type="submit"]):not([type="button"]), select, textarea');
    if (inlineInputs.length > 0) return false;

    return true;
  }

  function deriveShortActionLabel(el) {
    var existing = (el.textContent || '').replace(/\s+/g, ' ').trim();
    if (existing) return '';
    var raw = (el.getAttribute('title') || el.getAttribute('aria-label') || '').trim();
    if (!raw) return '';
    if (/edit|ubah|perbarui/i.test(raw)) return 'Edit';
    if (/hapus|delete/i.test(raw)) return 'Hapus';
    if (/lihat|detail|biodata|pratinjau|preview/i.test(raw)) return 'Detail';
    if (/cetak|print/i.test(raw)) return 'Cetak';
    if (/unduh|download|ekspor/i.test(raw)) return 'Unduh';
    if (/kembali|aktif/i.test(raw)) return 'Aktifkan';
    if (/lepas|unpair/i.test(raw)) return 'Lepas';
    if (/salin|copy/i.test(raw)) return 'Salin';
    if (/upload|unggah/i.test(raw)) return 'Upload';
    if (/koreksi|nilai/i.test(raw)) return 'Nilai';
    var words = raw.split(/\s+/).slice(0, 2).join(' ');
    return words.length > 14 ? words.slice(0, 14) : words;
  }

  function computeInitials(text) {
    var clean = String(text || '').replace(/[^A-Za-z0-9\s]/g, ' ').trim();
    if (!clean) return '#';
    var parts = clean.split(/\s+/).filter(Boolean);
    if (parts.length >= 2) {
      return (parts[0].charAt(0) + parts[1].charAt(0)).toUpperCase();
    }
    return clean.slice(0, 2).toUpperCase();
  }

  function proxyUnboundButtons(cloneRoot, origRoot) {
    var cloneBtns = Array.from(cloneRoot.querySelectorAll('button'));
    var origBtns = Array.from(origRoot.querySelectorAll('button'));
    cloneBtns.forEach(function (cBtn, idx) {
      var origBtn = origBtns[idx];
      if (!origBtn) return;
      var btnType = (cBtn.getAttribute('type') || 'submit').toLowerCase();
      var hasOwnBehavior =
        (btnType === 'submit' && cBtn.closest('form')) ||
        cBtn.hasAttribute('data-modal-target') ||
        cBtn.classList.contains('js-swal-confirm') ||
        cBtn.hasAttribute('onclick');
      if (!hasOwnBehavior) {
        cBtn.addEventListener('click', function (ev) {
          ev.preventDefault();
          origBtn.click();
        });
      }
    });
  }

  function buildAutoFlutterCardsForTable(table, card, tableWrap, rowMetaOpt, onSelectChange) {
    hoistModalsFromTable(table);

    var headRow = table.tHead.rows[0];
    var headers = Array.from(headRow.cells).map(function (th, idx) {
      var label = (th.textContent || '').replace(/\s+/g, ' ').trim();
      var isCheck = th.classList.contains('fi-ta-th-check');
      var isNo = !isCheck && /^(no\.?|#)$/i.test(label);
      var isAction = !isCheck && /^(aksi|action|kelola|opsi|tindakan)$/i.test(label);
      return { idx: idx, label: label, isCheck: isCheck, isNo: isNo, isAction: isAction };
    });

    var tbody = table.tBodies[0];
    var rows = rowMetaOpt
      ? rowMetaOpt.map(function (m) { return m.tr; })
      : Array.from(tbody.rows).filter(function (tr) {
          if (tr.classList.contains('fi-ta-no-match-row')) return false;
          var onlyCell = tr.cells.length === 1 ? tr.cells[0] : null;
          return !(onlyCell && (onlyCell.colSpan > 1 || onlyCell.classList.contains('cell-empty')));
        });

    // Jika kolom terakhir tidak berlabel "Aksi" tapi seluruh isinya tombol/tautan, perlakukan sebagai aksi
    var actionCol = headers.find(function (h) { return h.isAction; });
    if (!actionCol && rows.length > 0 && headers.length >= 2) {
      var lastH = headers[headers.length - 1];
      if (!lastH.isCheck && !lastH.isNo) {
        var sampleTd = rows[0].cells[lastH.idx];
        if (sampleTd && sampleTd.querySelector('.action-btn-group, .action-btn, form button[type="submit"]')) {
          lastH.isAction = true;
          actionCol = lastH;
        }
      }
    }

    var noCol = headers.find(function (h) { return h.isNo; });
    var candidateContentCols = headers.filter(function (h) { return !h.isCheck && !h.isNo && !h.isAction; });

    // Prioritas 3-tahap: utamakan Nama/Judul/Materi/Pengguna dulu, baru entitas lain, dan Kode/Serial terakhir
    var titleCol = candidateContentCols.find(function (h) {
      return /nama|judul|mapel|mata pelajaran|materi|kegiatan|santri|santriwati|siswa|pengguna|guru|ustadz|buku|ujian|perizinan|pelanggaran|agenda|acara/i.test(h.label);
    }) || candidateContentCols.find(function (h) {
      return /kelas|kamar|peran|jabatan|template|lembaga|hari|jam|tanggal/i.test(h.label);
    }) || candidateContentCols.find(function (h) {
      return !/^(kode|serial|id)$/i.test(h.label);
    }) || candidateContentCols[0] || null;

    // Promosikan maksimal 2 kolom pendek bertipe kode/status/kategori/jenjang ke strip badge di header kartu
    var badgeCols = candidateContentCols.filter(function (h) {
      return h !== titleCol && /kode|serial|status|jenjang|kategori|tipe|peran|hasil|asrama/i.test(h.label);
    }).slice(0, 2);

    var existingList = card.querySelector(':scope > .fl-auto-card-list');
    if (existingList) existingList.remove();

    var listEl = document.createElement('div');
    listEl.className = 'fl-auto-card-list';
    var cardPairs = [];

    function stripClonedIds(root) {
      if (!root || !root.querySelectorAll) return;
      if (root.hasAttribute && root.hasAttribute('id')) root.removeAttribute('id');
      root.querySelectorAll('[id]').forEach(function (n) { n.removeAttribute('id'); });
    }

    function renderSingleCard(tr, metaItem) {
      var cardEl = document.createElement('div');
      cardEl.className = 'fl-auto-card';

      // 1. Header Kartu
      var headEl = document.createElement('div');
      headEl.className = 'fl-auto-card-head';

      var cardCb = null;
      var nativeCb = !metaItem ? tr.querySelector('td.fi-ta-td-check input[type="checkbox"], td:first-child input.fi-ta-checkbox') : null;
      if (metaItem && metaItem.cb) {
        cardCb = document.createElement('input');
        cardCb.type = 'checkbox';
        cardCb.className = 'fi-ta-checkbox fl-auto-cb';
        cardCb.checked = !!metaItem.selected;
        cardCb.setAttribute('aria-label', 'Pilih item');
        cardCb.addEventListener('change', function () {
          metaItem.selected = cardCb.checked;
          if (typeof onSelectChange === 'function') onSelectChange();
        });
        headEl.appendChild(cardCb);
      } else if (nativeCb) {
        cardCb = document.createElement('input');
        cardCb.type = 'checkbox';
        cardCb.className = 'fi-ta-checkbox fl-auto-cb';
        cardCb.checked = !!nativeCb.checked;
        cardCb.setAttribute('aria-label', 'Pilih item');
        cardCb.addEventListener('change', function () {
          nativeCb.checked = cardCb.checked;
          cardEl.classList.toggle('is-selected', cardCb.checked);
          nativeCb.dispatchEvent(new Event('change', { bubbles: true }));
        });
        nativeCb.addEventListener('change', function () {
          cardCb.checked = nativeCb.checked;
          cardEl.classList.toggle('is-selected', nativeCb.checked);
        });
        headEl.appendChild(cardCb);
      }

      var titleTd = titleCol ? tr.cells[titleCol.idx] : null;
      var titlePlain = titleTd ? (titleTd.textContent || '').replace(/\s+/g, ' ').trim() : '';
      var noTd = noCol ? tr.cells[noCol.idx] : null;
      var noPlain = noTd ? (noTd.textContent || '').replace(/\s+/g, ' ').trim() : '';

      var avatarEl = document.createElement('div');
      avatarEl.className = 'fl-auto-avatar';
      avatarEl.textContent = computeInitials(titlePlain || noPlain || '#');
      headEl.appendChild(avatarEl);

      var headInfo = document.createElement('div');
      headInfo.className = 'fl-auto-head-info';

      var titleRow = document.createElement('div');
      titleRow.className = 'fl-auto-title-row';

      var titleBox = document.createElement('div');
      titleBox.className = 'fl-auto-title';
      if (titleTd) {
        var titleClone = titleTd.cloneNode(true);
        proxyUnboundButtons(titleClone, titleTd);
        while (titleClone.firstChild) titleBox.appendChild(titleClone.firstChild);
      } else {
        titleBox.textContent = '-';
      }
      titleRow.appendChild(titleBox);

      if (noPlain && noPlain.length <= 8) {
        var noBadge = document.createElement('span');
        noBadge.className = 'fl-auto-no-pill';
        noBadge.textContent = /^\d+$/.test(noPlain) ? ('#' + noPlain) : noPlain;
        titleRow.appendChild(noBadge);
      }
      headInfo.appendChild(titleRow);

      if (badgeCols.length > 0) {
        var badgeRow = document.createElement('div');
        badgeRow.className = 'fl-auto-badge-row';
        var hasAnyBadge = false;
        badgeCols.forEach(function (bc) {
          var bTd = tr.cells[bc.idx];
          if (!bTd) return;
          var bTxt = (bTd.textContent || '').replace(/\s+/g, ' ').trim();
          if (!bTxt || bTxt === '-' || bTxt === '—') return;
          var bClone = bTd.cloneNode(true);
          stripClonedIds(bClone);
          proxyUnboundButtons(bClone, bTd);
          if (!bClone.querySelector('span, code, a, button')) {
            var pill = document.createElement('span');
            pill.className = 'fl-auto-no-pill';
            pill.textContent = bTxt;
            badgeRow.appendChild(pill);
          } else {
            while (bClone.firstChild) badgeRow.appendChild(bClone.firstChild);
          }
          hasAnyBadge = true;
        });
        if (hasAnyBadge) headInfo.appendChild(badgeRow);
      }

      headEl.appendChild(headInfo);
      cardEl.appendChild(headEl);

      // 2. Detail Rows (Pasangan Label -> Nilai)
      var detailBox = document.createElement('div');
      detailBox.className = 'fl-auto-detail-box';
      var detailCount = 0;

      candidateContentCols.forEach(function (h) {
        if (h === titleCol || badgeCols.indexOf(h) !== -1) return;
        var td = tr.cells[h.idx];
        if (!td) return;
        var valText = (td.textContent || '').replace(/\s+/g, ' ').trim();
        var hasVisual = Boolean(td.querySelector('img, svg, a, button, span, code'));
        if ((!valText || valText === '-' || valText === '—') && !hasVisual) return;

        var dRow = document.createElement('div');
        dRow.className = 'fl-auto-detail-row';

        var dLbl = document.createElement('span');
        dLbl.className = 'fl-auto-detail-lbl';
        dLbl.textContent = h.label || 'Info';

        var dVal = document.createElement('div');
        dVal.className = 'fl-auto-detail-val';
        var tdClone = td.cloneNode(true);
        stripClonedIds(tdClone);
        proxyUnboundButtons(tdClone, td);
        while (tdClone.firstChild) dVal.appendChild(tdClone.firstChild);

        dRow.appendChild(dLbl);
        dRow.appendChild(dVal);
        detailBox.appendChild(dRow);
        detailCount++;
      });

      if (detailCount > 0) {
        cardEl.appendChild(detailBox);
      }

      // 3. Action Buttons Row (1-Tap Friendly)
      if (actionCol && tr.cells[actionCol.idx]) {
        var aTd = tr.cells[actionCol.idx];
        var hasControls = Boolean(aTd.querySelector('a, button, form'));
        if (hasControls) {
          var actionsWrap = document.createElement('div');
          actionsWrap.className = 'fl-auto-card-actions';

          var aClone = aTd.cloneNode(true);
          stripClonedIds(aClone);
          proxyUnboundButtons(aClone, aTd);

          // Beri label teks singkat pada tombol ikon saja agar mudah dipahami di mobile
          aClone.querySelectorAll('a, button').forEach(function (ctrl) {
            var shortLbl = deriveShortActionLabel(ctrl);
            if (shortLbl) {
              var sp = document.createElement('span');
              sp.className = 'fl-auto-act-lbl';
              sp.textContent = shortLbl;
              ctrl.appendChild(sp);
            }
          });

          // Jika ada .action-btn-group, pindahkan anak-anaknya langsung agar grid rapi
          var btnGroup = aClone.querySelector('.action-btn-group');
          var sourceNode = btnGroup || aClone;
          while (sourceNode.firstChild) {
            var ch = sourceNode.firstChild;
            if (ch.nodeType === 3 && !ch.textContent.trim()) {
              sourceNode.removeChild(ch);
              continue;
            }
            actionsWrap.appendChild(ch);
          }

          if (actionsWrap.children.length > 0) {
            cardEl.appendChild(actionsWrap);
          }
        }
      }

      if (metaItem) {
        metaItem.flCard = cardEl;
        metaItem.flCb = cardCb;
      }

      return cardEl;
    }

    rows.forEach(function (tr, i) {
      var mItem = rowMetaOpt ? rowMetaOpt[i] : null;
      var cardNode = renderSingleCard(tr, mItem);
      if (tr.style.display === 'none' || tr.hidden || tr.classList.contains('hidden')) {
        cardNode.style.display = 'none';
      }
      listEl.appendChild(cardNode);
      cardPairs.push({ tr: tr, card: cardNode });
    });

    // Empty state card
    var emptyEl = document.createElement('div');
    emptyEl.className = 'fl-auto-empty';
    var origEmptyCell = tbody.querySelector('td[colspan], td.cell-empty');
    var emptyMsg = origEmptyCell ? (origEmptyCell.textContent || '').replace(/\s+/g, ' ').trim() : 'Belum ada data untuk ditampilkan.';
    emptyEl.textContent = emptyMsg || 'Tidak ada data yang cocok.';
    var initialVisibleCount = cardPairs.filter(function (p) { return p.card.style.display !== 'none'; }).length;
    emptyEl.style.display = initialVisibleCount === 0 ? '' : 'none';
    listEl.appendChild(emptyEl);

    if (tableWrap) {
      tableWrap.classList.add('fl-auto-table-wrap');
    }
    if (tableWrap && tableWrap.parentElement === card) {
      tableWrap.insertAdjacentElement('afterend', listEl);
    } else {
      card.appendChild(listEl);
    }
    card.classList.add('has-fl-auto-cards');

    function syncStandaloneVisibility() {
      var visibleCnt = 0;
      cardPairs.forEach(function (p) {
        var hidden = p.tr.style.display === 'none' || p.tr.hidden || p.tr.classList.contains('hidden');
        p.card.style.display = hidden ? 'none' : '';
        if (!hidden) visibleCnt++;
      });
      emptyEl.style.display = visibleCnt === 0 ? '' : 'none';
    }

    return {
      listEl: listEl,
      emptyEl: emptyEl,
      syncStandaloneVisibility: syncStandaloneVisibility
    };
  }

  function isMobileCardViewport() {
    return window.innerWidth <= 768;
  }

  var lazyFlutterCardBuilders = [];
  var lazyFlutterResizeBound = false;

  function registerLazyFlutterBuilder(fn) {
    if (typeof fn !== 'function') return;
    lazyFlutterCardBuilders.push(fn);
    if (!lazyFlutterResizeBound) {
      lazyFlutterResizeBound = true;
      var resizeTimer = null;
      window.addEventListener('resize', function () {
        if (!isMobileCardViewport()) return;
        if (resizeTimer) clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function () {
          if (!isMobileCardViewport()) return;
          var pending = lazyFlutterCardBuilders.splice(0, lazyFlutterCardBuilders.length);
          pending.forEach(function (builder) {
            try { builder(); } catch (err) {}
          });
          initStandaloneFlutterMobileTables();
        }, 140);
      }, { passive: true });
    }
  }

  function initStandaloneFlutterMobileTables() {
    if (!isMobileCardViewport()) {
      registerLazyFlutterBuilder(function () {});
      return;
    }
    var candidates = document.querySelectorAll('.table-card:not(.fi-ta-enhanced) table, .fi-ta-ctn:not(.fi-ta-enhanced) table, .form-section-card:not(.fi-ta-enhanced) table');
    candidates.forEach(function (table) {
      var card = table.closest('.table-card, .fi-ta-ctn, .form-section-card');
      if (!card || card.classList.contains('fi-ta-enhanced') || card.dataset.flAutoBound === '1') return;
      if (!shouldAutoFlutterTable(table, card)) return;

      var tableWrap = table.closest('.table-wrapper, .fi-ta-table-wrap, .table-container') || table.parentElement;
      var handle = buildAutoFlutterCardsForTable(table, card, tableWrap, null, null);
      card.dataset.flAutoBound = '1';

      // Pantau perubahan baris (AJAX / filter / pagination custom) agar kartu mobile selalu sinkron
      var tbody = table.tBodies[0];
      if (tbody && typeof MutationObserver !== 'undefined') {
        var rebuildTimer = null;
        var visTimer = null;
        var obs = new MutationObserver(function (mutations) {
          var needsRebuild = mutations.some(function (mut) { return mut.type === 'childList'; });
          if (needsRebuild) {
            if (rebuildTimer) clearTimeout(rebuildTimer);
            rebuildTimer = setTimeout(function () {
              handle = buildAutoFlutterCardsForTable(table, card, tableWrap, null, null);
            }, 60);
          } else {
            if (visTimer) clearTimeout(visTimer);
            visTimer = setTimeout(function () {
              if (handle && typeof handle.syncStandaloneVisibility === 'function') {
                handle.syncStandaloneVisibility();
              }
            }, 20);
          }
        });
        obs.observe(tbody, { childList: true, subtree: true, attributes: true, attributeFilter: ['style', 'class', 'hidden'] });
      }
    });
  }

  function initFilamentTables() {
    var candidateSelector = '.table-card table, table.permission-table, table.mapel-data-table';
    var candidateTables = document.querySelectorAll(candidateSelector);

    candidateTables.forEach(function (table, tableIdx) {
      if (table.closest('.fi-ta-ctn')) return;
      if (table.closest('form')) return;
      if (table.closest('.app-modal, .pk-modal-backdrop, [role="dialog"]')) return;
      if (table.id === 'tableSiswaAbsensi') return;
      if (table.id === 'tableRecent' || table.dataset.noFilamentTable === 'true' || table.classList.contains('no-filament-table') || table.closest('.no-fi-enhance, .no-filament-table')) return;
      if (!table.tHead || !table.tHead.rows.length || !table.tBodies.length) return;
      if (table.tHead.rows[0].cells.length < 3) return;

      var card = table.closest('.table-card, .mapel-table-card, .form-section-card');
      if (!card || card.classList.contains('fi-ta-enhanced')) return;

      card.classList.add('table-card', 'fi-ta-ctn', 'fi-ta-enhanced');
      card.style.overflow = 'visible';
      card.style.padding = '0';

      var tableWrap = table.parentElement;
      if (tableWrap && tableWrap !== card) {
        tableWrap.classList.add('table-wrapper', 'fi-ta-table-wrap');
      }
      table.classList.add('fi-ta-table');

      // Normalize header inline uppercase styles so Filament v4 sentence-case applies cleanly
      var headRow = table.tHead.rows[0];
      headRow.style.textTransform = 'none';
      headRow.style.letterSpacing = '0';
      Array.from(headRow.cells).forEach(function (th) {
        th.style.textTransform = 'none';
        th.style.letterSpacing = '0';
      });

      // Dock sibling mobile card list inside unified .fi-ta-ctn card
      var mobileList = card.querySelector('.mobile-card-list, .mobile-siswa-list');
      if (!mobileList && card.nextElementSibling && card.nextElementSibling.matches('.mobile-card-list, .mobile-siswa-list')) {
        mobileList = card.nextElementSibling;
        if (tableWrap && tableWrap.parentElement === card) {
          tableWrap.insertAdjacentElement('afterend', mobileList);
        } else {
          card.appendChild(mobileList);
        }
      }
      if (mobileList && mobileList.classList.contains('mobile-siswa-list')) {
        card.classList.add('has-mobile-list');
        if (tableWrap) {
          tableWrap.classList.add('has-mobile-list');
        }
      }

      // Remove duplicate mobile pagination inside mobileList if desktop pagination already exists
      var desktopServerPagination = null;
      Array.from(card.children).forEach(function (child) {
        if (child !== mobileList && child !== tableWrap && (child.querySelector('nav[role="navigation"], .pagination') || child.matches('nav[role="navigation"]'))) {
          desktopServerPagination = child;
        }
      });
      if (mobileList && desktopServerPagination) {
        Array.from(mobileList.children).forEach(function (mc) {
          if (!mc.classList.contains('mobile-card-item') && !mc.classList.contains('mobile-siswa-card') && !mc.classList.contains('mobile-empty-card')) {
            if (mc.querySelector('nav, .pagination')) {
              mc.style.display = 'none';
            }
          }
        });
      }

      // Discover associated filter container (inside card or preceding sibling)
      var filterContainer = card.querySelector('.mapel-toolbar-wrap');
      if (!filterContainer) {
        var prev = card.previousElementSibling;
        if (prev && (prev.classList.contains('filter-card') || prev.classList.contains('mstr-topbar') || prev.querySelector('input[name="search"], select[onchange*="submit"]'))) {
          filterContainer = prev;
        }
      }

      var origForm = filterContainer ? filterContainer.querySelector('form') : null;
      var origSearchInput = filterContainer ? filterContainer.querySelector('input[name="search"], .mstr-search-input, input[type="text"]') : null;
      var origResetLink = filterContainer ? filterContainer.querySelector('a.filter-btn-reset, a.mapel-btn-reset, a[title*="Reset"]') : null;
      var quickTabsWrap = filterContainer ? filterContainer.querySelector('.mstr-tabs-wrap') : null;

      // Identify real data rows vs empty-state row
      var tbody = table.tBodies[0];
      var allBodyRows = Array.from(tbody.rows);
      var dataRows = [];
      var emptyRows = [];

      allBodyRows.forEach(function (tr) {
        var onlyCell = tr.cells.length === 1 ? tr.cells[0] : null;
        if (onlyCell && (onlyCell.colSpan > 1 || onlyCell.classList.contains('cell-empty'))) {
          onlyCell.colSpan = onlyCell.colSpan + 1;
          emptyRows.push(tr);
        } else {
          dataRows.push(tr);
        }
      });

      var mobileCards = mobileList
        ? Array.from(mobileList.querySelectorAll('.mobile-card-item, .mobile-siswa-card'))
        : [];

      // Inject Master Header Checkbox + Row Checkboxes + Synced Mobile Checkboxes
      var thCheck = document.createElement('th');
      thCheck.className = 'fi-ta-th-check';
      if (table.tHead.rows.length > 1) {
        thCheck.rowSpan = table.tHead.rows.length;
      }
      var masterCheck = document.createElement('input');
      masterCheck.type = 'checkbox';
      masterCheck.className = 'fi-ta-checkbox';
      masterCheck.setAttribute('aria-label', 'Pilih semua baris');
      thCheck.appendChild(masterCheck);
      headRow.insertBefore(thCheck, headRow.firstChild);

      // Map top header cells to sub-header cells (for multi-row matrix thead) and tbody column indices
      var subHeadRow = table.tHead.rows.length > 1 ? table.tHead.rows[1] : null;
      var bodyColCursor = 0;
      var subHeadCursor = 0;
      var headColMeta = Array.from(headRow.cells).map(function (th, hIdx) {
        var span = Math.max(1, th.colSpan || 1);
        var rSpan = Math.max(1, th.rowSpan || 1);
        var bodyCols = [];
        for (var c = 0; c < span; c++) {
          bodyCols.push(bodyColCursor++);
        }
        var subCells = [];
        if (subHeadRow && rSpan === 1) {
          for (var s = 0; s < span; s++) {
            if (subHeadRow.cells[subHeadCursor]) {
              subCells.push(subHeadRow.cells[subHeadCursor]);
            }
            subHeadCursor++;
          }
        }
        var isDateOrGroup = subCells.length > 0 || span > 1 || th.classList.contains('th-date-group');
        return {
          th: th,
          hIdx: hIdx,
          span: span,
          isDateOrGroup: isDateOrGroup,
          bodyCols: bodyCols,
          subCells: subCells
        };
      });

      function buildRowMetaList(targetDataRows, targetMobileCards) {
        return targetDataRows.map(function (tr, idx) {
          var tdCheck = tr.querySelector(':scope > td.fi-ta-td-check');
          var cb;
          if (!tdCheck) {
            tdCheck = document.createElement('td');
            tdCheck.className = 'fi-ta-td-check';
            cb = document.createElement('input');
            cb.type = 'checkbox';
            cb.className = 'fi-ta-checkbox';
            cb.setAttribute('aria-label', 'Pilih baris ' + (idx + 1));
            tdCheck.appendChild(cb);
            tr.insertBefore(tdCheck, tr.firstChild);
          } else {
            cb = tdCheck.querySelector('input[type="checkbox"]');
          }

          var mCard = targetMobileCards[idx] || null;
          var mCb = null;
          if (mCard) {
            mCb = mCard.querySelector('input.fi-ta-checkbox');
            if (!mCb) {
              mCb = document.createElement('input');
              mCb.type = 'checkbox';
              mCb.className = 'fi-ta-checkbox';
              mCb.setAttribute('aria-label', 'Pilih item ' + (idx + 1));
              mCb.addEventListener('click', function (e) {
                e.stopPropagation();
              });
              var titleWrap = mCard.querySelector('.mobile-siswa-nama-wrap, .mobile-card-title-wrap');
              if (titleWrap) {
                titleWrap.insertBefore(mCb, titleWrap.firstChild);
              } else {
                var wrapDiv = document.createElement('div');
                wrapDiv.className = 'fi-mobile-check-wrap';
                wrapDiv.appendChild(mCb);
                mCard.insertBefore(wrapDiv, mCard.firstChild);
              }
            }
          }

          // Detect delete form inside row (or paired mobile card)
          var deleteForm = null;
          var formsInRow = tr.querySelectorAll('form');
          formsInRow.forEach(function (f) {
            var methodInput = f.querySelector('input[name="_method"]');
            var delBtn = f.querySelector('.action-btn-delete, .btn-delete, [title*="Hapus"], [aria-label*="Hapus"]');
            if ((methodInput && methodInput.value.toUpperCase() === 'DELETE') || delBtn) {
              deleteForm = f;
            }
          });

          return {
            idx: idx,
            tr: tr,
            cb: cb,
            mCard: mCard,
            mCb: mCb,
            selected: false,
            deleteForm: deleteForm,
            searchText: ((tr.textContent || '') + (isMobileCardViewport() && mCard ? (' ' + mCard.textContent) : '')).replace(/\s+/g, ' ').toLowerCase()
          };
        });
      }

      var rowMeta = buildRowMetaList(dataRows, mobileCards);

      var hasDeletableRows = rowMeta.some(function (m) { return !!m.deleteForm; });

      // Build Filament v4 Top Header Toolbar ([ ⋮ Aksi ] on Left | [ Search ] + [ Funnel Filter ] on Right)
      var toolbar = document.createElement('div');
      toolbar.className = 'fi-ta-header-toolbar';

      var toolbarLeft = document.createElement('div');
      toolbarLeft.className = 'fi-ta-toolbar-left';

      var bulkWrap = document.createElement('div');
      bulkWrap.className = 'fi-ta-bulk-wrap';
      var bulkBtn = document.createElement('button');
      bulkBtn.type = 'button';
      bulkBtn.className = 'fi-ta-bulk-btn is-disabled';
      bulkBtn.disabled = true;
      bulkBtn.innerHTML =
        '<svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">' +
          '<path d="M10 3a1.5 1.5 0 110 3 1.5 1.5 0 010-3zM10 8.5a1.5 1.5 0 110 3 1.5 1.5 0 010-3zM11.5 15.5a1.5 1.5 0 10-3 0 1.5 1.5 0 003 0z" />' +
        '</svg>' +
        '<span>Aksi</span>' +
        '<span class="fi-ta-bulk-count" style="display:none;">0</span>';

      var bulkMenu = document.createElement('div');
      bulkMenu.className = 'fi-ta-bulk-menu';

      bulkWrap.appendChild(bulkBtn);
      bulkWrap.appendChild(bulkMenu);
      toolbarLeft.appendChild(bulkWrap);

      // Dock quick tab pills (e.g. Master Kelas / Master Jam Pelajaran) right beside Bulk Actions
      if (quickTabsWrap) {
        toolbarLeft.appendChild(quickTabsWrap);
      } else if (filterContainer && !origForm) {
        var quickLinks = filterContainer.querySelectorAll('a.btn');
        if (quickLinks.length > 0) {
          var pillGroup = document.createElement('div');
          pillGroup.style.cssText = 'display:flex; flex-wrap:wrap; gap:6px; align-items:center;';
          quickLinks.forEach(function (lnk) { pillGroup.appendChild(lnk); });
          toolbarLeft.appendChild(pillGroup);
        }
      }

      // Right Toolbar: Search + Funnel Filter Popover (Gambar 3 & Gambar 4)
      var toolbarRight = document.createElement('div');
      toolbarRight.className = 'fi-ta-toolbar-right';

      var searchWrap = document.createElement('div');
      searchWrap.className = 'fi-ta-search-wrap';
      var searchPlaceholder = origSearchInput ? (origSearchInput.getAttribute('placeholder') || 'Cari data...') : 'Cari data...';
      var initialSearchVal = origSearchInput ? (origSearchInput.value || '') : '';
      searchWrap.innerHTML =
        '<svg class="fi-ta-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
          '<circle cx="11" cy="11" r="8"></circle>' +
          '<line x1="21" y1="21" x2="16.65" y2="16.65"></line>' +
        '</svg>' +
        '<input type="text" class="fi-ta-search-input" placeholder="' + searchPlaceholder.replace(/"/g, '&quot;') + '">' +
        '<button type="button" class="fi-ta-search-clear" title="Bersihkan pencarian" aria-label="Bersihkan pencarian">' +
          '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">' +
            '<line x1="18" y1="6" x2="6" y2="18"></line>' +
            '<line x1="6" y1="6" x2="18" y2="18"></line>' +
          '</svg>' +
        '</button>';

      var searchInput = searchWrap.querySelector('.fi-ta-search-input');
      var searchClear = searchWrap.querySelector('.fi-ta-search-clear');
      searchInput.value = initialSearchVal;
      if (initialSearchVal) searchClear.classList.add('is-visible');

      // Funnel Filter Popover right next to Search
      var filterWrap = document.createElement('div');
      filterWrap.className = 'fi-ta-filter-wrap';
      filterWrap.innerHTML =
        '<button type="button" class="fi-ta-filter-btn" title="Filter Data" aria-label="Filter Data">' +
          '<svg viewBox="0 0 20 20" fill="currentColor">' +
            '<path fill-rule="evenodd" d="M2.628 1.601C5.028 1.206 7.49 1 10 1s4.973.206 7.372.601a.75.75 0 01.628.74v2.288a2.25 2.25 0 01-.659 1.59l-4.682 4.683a2.25 2.25 0 00-.659 1.59v3.037c0 .684-.31 1.33-.844 1.757l-1.937 1.55A.75.75 0 018 18.25v-5.757a2.25 2.25 0 00-.659-1.591L2.659 6.22A2.25 2.25 0 012 4.629V2.34a.75.75 0 01.628-.74z" clip-rule="evenodd" />' +
          '</svg>' +
          '<span class="fi-ta-filter-badge">0</span>' +
        '</button>' +
        '<div class="fi-ta-filter-popover">' +
          '<div class="fi-ta-sheet-handle"><span></span></div>' +
          '<div class="fi-ta-filter-head">' +
            '<span class="fi-ta-filter-title">Filter</span>' +
            '<button type="button" class="fi-ta-filter-reset">Reset</button>' +
          '</div>' +
          '<div class="fi-ta-filter-body"></div>' +
          '<div class="fi-ta-filter-actions">' +
            '<button type="button" class="fi-ta-filter-apply" style="width:100%;">Terapkan filter</button>' +
          '</div>' +
        '</div>';

      var filterBtn = filterWrap.querySelector('.fi-ta-filter-btn');
      var filterBadge = filterWrap.querySelector('.fi-ta-filter-badge');
      var filterPopover = filterWrap.querySelector('.fi-ta-filter-popover');
      var filterBody = filterWrap.querySelector('.fi-ta-filter-body');
      var filterResetBtn = filterWrap.querySelector('.fi-ta-filter-reset');
      var filterApplyBtn = filterWrap.querySelector('.fi-ta-filter-apply');

      // Populate Filter Popover from server <form> controls OR auto-detected client column filters
      var syncedServerControls = [];
      var clientColumnFilters = [];

      if (origForm) {
        var formControls = Array.from(origForm.querySelectorAll('select, input[type="date"], input[type="month"]'));
        formControls.forEach(function (ctrl) {
          if (!ctrl.name || ctrl.name === 'search') return;
          var fieldWrap = document.createElement('div');
          fieldWrap.className = 'fi-ta-filter-field';
          var lbl = document.createElement('label');
          lbl.className = 'fi-ta-filter-label';
          lbl.textContent = humanizeFilterLabel(ctrl);

          var clone = ctrl.cloneNode(true);
          clone.removeAttribute('id');
          clone.removeAttribute('onchange');
          clone.removeAttribute('style');
          clone.className = ctrl.tagName === 'SELECT' ? 'fi-ta-filter-select' : 'fi-ta-filter-input';
          clone.value = ctrl.value;

          fieldWrap.appendChild(lbl);
          fieldWrap.appendChild(clone);
          filterBody.appendChild(fieldWrap);
          syncedServerControls.push({ orig: ctrl, proxy: clone });
        });
      }

      // If no server select/date controls exist, build smart client-side column filter(s)
      if (syncedServerControls.length === 0) {
        var headerCells = Array.from(headRow.cells);
        headerCells.forEach(function (th, colIdx) {
          if (colIdx === 0 || clientColumnFilters.length >= 2) return;
          var hText = (th.textContent || '').replace(/\s+/g, ' ').trim();
          if (!hText || /^(no|#|urutan|aksi|nama|guru|pengguna|tanggal|materi|keterangan)/i.test(hText)) return;

          var uniqVals = [];
          rowMeta.forEach(function (m) {
            var cell = m.tr.cells[colIdx];
            if (!cell) return;
            var val = (cell.textContent || '').replace(/\s+/g, ' ').trim();
            if (val && val !== '-' && val.length <= 32 && uniqVals.indexOf(val) === -1) {
              uniqVals.push(val);
            }
          });

          if (uniqVals.length >= 2 && uniqVals.length <= 12) {
            var fieldWrap = document.createElement('div');
            fieldWrap.className = 'fi-ta-filter-field';
            var lbl = document.createElement('label');
            lbl.className = 'fi-ta-filter-label';
            lbl.textContent = hText;

            var sel = document.createElement('select');
            sel.className = 'fi-ta-filter-select';
            var optAll = document.createElement('option');
            optAll.value = '';
            optAll.textContent = 'Semua ' + hText;
            sel.appendChild(optAll);

            uniqVals.sort().forEach(function (v) {
              var o = document.createElement('option');
              o.value = v.toLowerCase();
              o.textContent = v;
              sel.appendChild(o);
            });

            fieldWrap.appendChild(lbl);
            fieldWrap.appendChild(sel);
            filterBody.appendChild(fieldWrap);
            clientColumnFilters.push({ colIdx: colIdx, select: sel, appliedValue: '' });
          }
        });

        // Always ensure at least 1 filter control exists in popover
        if (clientColumnFilters.length === 0) {
          var fallbackWrap = document.createElement('div');
          fallbackWrap.className = 'fi-ta-filter-field';
          fallbackWrap.innerHTML =
            '<label class="fi-ta-filter-label">Kata Kunci Spesifik</label>' +
            '<input type="text" class="fi-ta-filter-input" data-fi-keyword-filter placeholder="Filter teks kolom...">';
          filterBody.appendChild(fallbackWrap);
        }
      }

      var keywordFilterInput = filterBody.querySelector('[data-fi-keyword-filter]');
      var appliedKeywordFilter = '';

      function updateFilterBadge() {
        var activeCount = 0;
        syncedServerControls.forEach(function (pair) {
          var v = (pair.orig.value || '').trim();
          var defVal = pair.orig.getAttribute('data-default-value');
          if (defVal !== null) {
            if (v !== defVal) activeCount++;
          } else if (v !== '' && v.toLowerCase() !== 'all') {
            activeCount++;
          }
        });
        clientColumnFilters.forEach(function (cf) {
          if (cf.appliedValue !== '') activeCount++;
        });
        if (appliedKeywordFilter !== '') activeCount++;

        filterBadge.textContent = String(activeCount);
        filterBadge.classList.toggle('has-active', activeCount > 0);
        filterBtn.classList.toggle('has-filters', activeCount > 0);
      }
      updateFilterBadge();

      // Hide docked original filter bar cleanly while keeping its <form> in DOM for submission
      if (filterContainer) {
        filterContainer.classList.add('fi-filter-docked');
      }

      // Column Customizer Popover (Gambar Referensi Filament v4)
      var colWrap = document.createElement('div');
      colWrap.className = 'fi-ta-col-wrap';
      colWrap.innerHTML =
        '<button type="button" class="fi-ta-col-btn" title="Sesuaikan Kolom" aria-label="Sesuaikan Kolom">' +
          '<svg viewBox="0 0 20 20" fill="currentColor">' +
            '<rect x="3" y="3" width="3.2" height="14" rx="1.6" />' +
            '<rect x="8.4" y="3" width="3.2" height="14" rx="1.6" />' +
            '<rect x="13.8" y="3" width="3.2" height="14" rx="1.6" />' +
          '</svg>' +
        '</button>' +
        '<div class="fi-ta-col-popover">' +
          '<div class="fi-ta-sheet-handle"><span></span></div>' +
          '<div class="fi-ta-col-head">' +
            '<span class="fi-ta-col-title">Kolom</span>' +
            '<button type="button" class="fi-ta-col-reset">Reset</button>' +
          '</div>' +
          '<div class="fi-ta-col-search-wrap">' +
            '<input type="text" class="fi-ta-col-search" placeholder="Cari nama kolom...">' +
          '</div>' +
          '<div class="fi-ta-col-list"></div>' +
          '<div class="fi-ta-col-actions">' +
            '<button type="button" class="fi-ta-col-done">Tutup</button>' +
          '</div>' +
        '</div>';

      var colBtn = colWrap.querySelector('.fi-ta-col-btn');
      var colPopover = colWrap.querySelector('.fi-ta-col-popover');
      var colSearchInput = colWrap.querySelector('.fi-ta-col-search');
      var colListEl = colWrap.querySelector('.fi-ta-col-list');
      var colResetBtn = colWrap.querySelector('.fi-ta-col-reset');
      var colDoneBtn = colWrap.querySelector('.fi-ta-col-done');

      filterPopover._hostWrap = filterWrap;
      colPopover._hostWrap = colWrap;

      var fiPopoverBackdrop = document.getElementById('fiTaPopoverBackdrop');
      if (!fiPopoverBackdrop) {
        fiPopoverBackdrop = document.createElement('div');
        fiPopoverBackdrop.id = 'fiTaPopoverBackdrop';
        fiPopoverBackdrop.className = 'fi-ta-popover-backdrop';
        document.body.appendChild(fiPopoverBackdrop);
      }

      function syncGlobalPopoverBackdrop() {
        var anyOpen = !!document.querySelector('.fi-ta-filter-popover.is-open, .fi-ta-col-popover.is-open');
        if (fiPopoverBackdrop) {
          fiPopoverBackdrop.classList.toggle('is-open', anyOpen && window.innerWidth <= 768);
        }
        if (window.innerWidth <= 768 && anyOpen) {
          document.body.style.overflow = 'hidden';
        } else if (!document.querySelector('.mobile-bottom-sheet.is-open, .app-modal.is-active, .guru-modal-backdrop.is-open')) {
          document.body.style.overflow = '';
        }
      }

      function closeFilterAndColPopovers() {
        document.querySelectorAll('.fi-ta-filter-popover.is-open, .fi-ta-col-popover.is-open').forEach(function (pop) {
          pop.classList.remove('is-open');
          if (pop._hostWrap && pop.parentElement !== pop._hostWrap) {
            pop._hostWrap.appendChild(pop);
          }
        });
        filterPopover.classList.remove('is-open');
        colPopover.classList.remove('is-open');
        if (filterPopover.parentElement !== filterWrap) filterWrap.appendChild(filterPopover);
        if (colPopover.parentElement !== colWrap) colWrap.appendChild(colPopover);
        syncGlobalPopoverBackdrop();
      }

      if (!fiPopoverBackdrop.dataset.boundClose) {
        fiPopoverBackdrop.dataset.boundClose = '1';
        fiPopoverBackdrop.addEventListener('click', function () {
          closeFilterAndColPopovers();
        });
      }

      function toggleSheetOrPopover(targetPopover, hostWrap) {
        var wasOpen = targetPopover.classList.contains('is-open');
        bulkMenu.classList.remove('is-open');
        closeFilterAndColPopovers();
        if (!wasOpen) {
          if (window.innerWidth <= 768) {
            document.body.appendChild(targetPopover);
          } else if (targetPopover.parentElement !== hostWrap) {
            hostWrap.appendChild(targetPopover);
          }
          targetPopover.classList.add('is-open');
          syncGlobalPopoverBackdrop();
        }
      }

      toolbarRight.appendChild(searchWrap);
      toolbarRight.appendChild(filterWrap);
      toolbarRight.appendChild(colWrap);
      toolbar.appendChild(toolbarLeft);
      toolbar.appendChild(toolbarRight);

      // Selection Indicator Strip (Gambar 5: X dipilih | Pilih semua Z | Batalkan pilihan)
      var selectionBar = document.createElement('div');
      selectionBar.className = 'fi-ta-selection-bar';
      selectionBar.innerHTML =
        '<span class="fi-ta-selection-count">0 data dipilih</span>' +
        '<div class="fi-ta-selection-links">' +
          '<button type="button" class="fi-ta-link-select-all">Pilih semua</button>' +
          '<button type="button" class="fi-ta-link-deselect">Batalkan pilihan</button>' +
        '</div>';

      var selCountLabel = selectionBar.querySelector('.fi-ta-selection-count');
      var btnSelectAllFiltered = selectionBar.querySelector('.fi-ta-link-select-all');
      var btnDeselectAll = selectionBar.querySelector('.fi-ta-link-deselect');

      card.insertBefore(selectionBar, card.firstChild);
      card.insertBefore(toolbar, selectionBar);

      // Client-side Pagination Footer (when no Laravel server-side pagination is present)
      var hasServerPages = !!desktopServerPagination;
      var currentPage = 1;
      var perPage = 10;
      var footerInfoEl = null;
      var perPageSelect = null;
      var pagesWrapEl = null;

      if (desktopServerPagination) {
        desktopServerPagination.classList.add('fi-ta-footer');
        desktopServerPagination.style.padding = '12px 16px';
      } else {
        var footer = document.createElement('div');
        footer.className = 'fi-ta-footer fi-ta-footer-3col';
        footer.innerHTML =
          '<div class="fi-ta-footer-info">Menampilkan 0 data</div>' +
          '<div class="fi-ta-perpage">' +
            '<span class="fi-ta-perpage-label">Per halaman</span>' +
            '<select class="fi-ta-perpage-select" aria-label="Per halaman">' +
              '<option value="10" selected>10</option>' +
              '<option value="25">25</option>' +
              '<option value="50">50</option>' +
              '<option value="99999">Semua</option>' +
            '</select>' +
          '</div>' +
          '<div class="fi-ta-pages"></div>';
        card.appendChild(footer);
        footerInfoEl = footer.querySelector('.fi-ta-footer-info');
        perPageSelect = footer.querySelector('.fi-ta-perpage-select');
        pagesWrapEl = footer.querySelector('.fi-ta-pages');

        perPageSelect.addEventListener('change', function () {
          perPage = parseInt(perPageSelect.value, 10) || 10;
          currentPage = 1;
          renderTableState();
        });
      }

      // Dynamic client-side empty search row
      var noMatchRow = document.createElement('tr');
      noMatchRow.style.display = 'none';
      var noMatchTd = document.createElement('td');
      noMatchTd.colSpan = headRow.cells.length;
      noMatchTd.style.cssText = 'padding:36px 16px; text-align:center; color:#6B7280; font-size:13.5px;';
      noMatchTd.textContent = 'Tidak ada data yang cocok dengan pencarian atau filter.';
      noMatchRow.appendChild(noMatchTd);
      if (dataRows.length > 0) {
        tbody.appendChild(noMatchRow);
      }

      // Column Customizer Logic & Persistence (Filament v4)
      var tableStorageKey = 'fi_cols_' + (table.id || (card.id ? card.id : window.location.pathname.replace(/[^a-zA-Z0-9_-]/g, '_')));
      var savedCols = {};
      try {
        savedCols = JSON.parse(localStorage.getItem(tableStorageKey) || '{}');
      } catch (e) {
        savedCols = {};
      }

      function updateColspans() {
        var visibleCount = 0;
        headColMeta.forEach(function (meta) {
          if (meta.th.style.display !== 'none') visibleCount += meta.span;
        });
        if (noMatchTd) noMatchTd.colSpan = Math.max(1, visibleCount);
        emptyRows.forEach(function (er) {
          if (er.cells[0]) er.cells[0].colSpan = Math.max(1, visibleCount);
        });
      }

      function applyColVisibility(colIdx, isVisible) {
        var meta = headColMeta[colIdx];
        if (meta) {
          meta.th.style.display = isVisible ? '' : 'none';
          meta.subCells.forEach(function (subTh) {
            subTh.style.display = isVisible ? '' : 'none';
          });
          dataRows.forEach(function (tr) {
            meta.bodyCols.forEach(function (bIdx) {
              if (tr.cells[bIdx]) {
                tr.cells[bIdx].style.display = isVisible ? '' : 'none';
              }
            });
          });
        } else {
          if (headRow && headRow.cells[colIdx]) {
            headRow.cells[colIdx].style.display = isVisible ? '' : 'none';
          }
          dataRows.forEach(function (tr) {
            if (tr.cells[colIdx]) {
              tr.cells[colIdx].style.display = isVisible ? '' : 'none';
            }
          });
        }
        if (mobileList) {
          mobileList.querySelectorAll('[data-col-idx="' + colIdx + '"]').forEach(function (el) {
            el.style.display = isVisible ? '' : 'none';
          });
        }
        updateColspans();
      }

      var hasHiddenCols = false;
      Array.from(headRow.cells).forEach(function (th, idx) {
        if (idx === 0 || th.classList.contains('fi-ta-th-check')) return;
        var colTitle = (th.querySelector('span') ? th.querySelector('span').textContent : th.textContent || '').replace(/\s+/g, ' ').trim() || ('Kolom ' + idx);

        var isMobileViewport = window.innerWidth <= 768;
        var hasMobileDefHidden = !!(mobileList && mobileList.querySelector('[data-col-idx="' + idx + '"][data-mobile-default-hidden="true"]'));
        var defaultVisible = (!th.hasAttribute('data-col-hidden') && th.getAttribute('data-col-hidden') !== 'true') && !(isMobileViewport && hasMobileDefHidden);
        var isVisible = savedCols[idx] !== undefined ? !!savedCols[idx] : defaultVisible;
        if (!isVisible) hasHiddenCols = true;

        applyColVisibility(idx, isVisible);

        var itemLabel = document.createElement('label');
        itemLabel.className = 'fi-ta-col-item';
        itemLabel.innerHTML =
          '<input type="checkbox" class="fi-ta-checkbox fi-ta-col-check" data-col-idx="' + idx + '"' + (isVisible ? ' checked' : '') + '>' +
          '<span class="fi-ta-col-item-text">' + colTitle.replace(/</g, '&lt;').replace(/>/g, '&gt;') + '</span>';

        var colCb = itemLabel.querySelector('input');
        colCb.addEventListener('change', function () {
          var checked = this.checked;
          savedCols[idx] = checked;
          try {
            localStorage.setItem(tableStorageKey, JSON.stringify(savedCols));
          } catch (e) {}
          applyColVisibility(idx, checked);
          var anyHidden = Array.from(headRow.cells).some(function (cell, i) {
            return i > 0 && cell.style.display === 'none';
          });
          colBtn.classList.toggle('has-hidden-cols', anyHidden);
        });

        colListEl.appendChild(itemLabel);
      });

      // Quick filter search inside column customizer popover
      if (colSearchInput) {
        colSearchInput.addEventListener('input', function () {
          var q = (colSearchInput.value || '').trim().toLowerCase();
          colListEl.querySelectorAll('.fi-ta-col-item').forEach(function (item) {
            var txt = (item.querySelector('.fi-ta-col-item-text') ? item.querySelector('.fi-ta-col-item-text').textContent : '').toLowerCase();
            item.style.display = (q === '' || txt.indexOf(q) !== -1) ? '' : 'none';
          });
        });
      }

      colBtn.classList.toggle('has-hidden-cols', hasHiddenCols);
      updateColspans();

      colResetBtn.addEventListener('click', function () {
        var isMobileViewport = window.innerWidth <= 768;
        Array.from(headRow.cells).forEach(function (th, idx) {
          if (idx === 0) return;
          var hasMobDefHid = !!(mobileList && mobileList.querySelector('[data-col-idx="' + idx + '"][data-mobile-default-hidden="true"]'));
          var defVis = (!th.hasAttribute('data-col-hidden') || th.getAttribute('data-col-hidden') !== 'true') && !(isMobileViewport && hasMobDefHid);
          applyColVisibility(idx, defVis);
        });
        colListEl.querySelectorAll('.fi-ta-col-check').forEach(function (cb) {
          var idx = parseInt(cb.dataset.colIdx, 10);
          var th = headRow.cells[idx];
          var hasMobDefHid = !!(mobileList && mobileList.querySelector('[data-col-idx="' + idx + '"][data-mobile-default-hidden="true"]'));
          cb.checked = th ? ((!th.hasAttribute('data-col-hidden') || th.getAttribute('data-col-hidden') !== 'true') && !(isMobileViewport && hasMobDefHid)) : true;
        });
        if (colSearchInput) {
          colSearchInput.value = '';
          colListEl.querySelectorAll('.fi-ta-col-item').forEach(function (item) { item.style.display = ''; });
        }
        savedCols = {};
        try {
          localStorage.removeItem(tableStorageKey);
        } catch (e) {}
        var anyHidden = Array.from(headRow.cells).some(function (cell, i) {
          return i > 0 && cell.style.display === 'none';
        });
        colBtn.classList.toggle('has-hidden-cols', anyHidden);
      });

      colBtn.addEventListener('click', function (ev) {
        ev.stopPropagation();
        toggleSheetOrPopover(colPopover, colWrap);
        if (colPopover.classList.contains('is-open') && colSearchInput && window.innerWidth > 768) {
          setTimeout(function () { colSearchInput.focus(); }, 50);
        }
      });

      if (colDoneBtn) {
        colDoneBtn.addEventListener('click', function (ev) {
          ev.stopPropagation();
          closeFilterAndColPopovers();
        });
      }

      colPopover.addEventListener('click', function (ev) {
        ev.stopPropagation();
      });

      function getFilteredMeta() {
        var q = (searchInput.value || '').trim().toLowerCase();
        // If search matches initial server-filtered query and user hasn't typed anything new, don't double-exclude rows whose server match was on a hidden field
        var effectiveQ = (origSearchInput && q === initialSearchVal.trim().toLowerCase()) ? '' : q;

        return rowMeta.filter(function (m) {
          if (effectiveQ && m.searchText.indexOf(effectiveQ) === -1) return false;
          if (appliedKeywordFilter && m.searchText.indexOf(appliedKeywordFilter) === -1) return false;

          for (var i = 0; i < clientColumnFilters.length; i++) {
            var cf = clientColumnFilters[i];
            if (cf.appliedValue) {
              var cell = m.tr.cells[cf.colIdx];
              var cText = cell ? (cell.textContent || '').replace(/\s+/g, ' ').trim().toLowerCase() : '';
              if (cText !== cf.appliedValue) return false;
            }
          }
          return true;
        });
      }

      function getPageMeta(filtered) {
        if (hasServerPages) return filtered;
        var totalPages = Math.max(1, Math.ceil(filtered.length / perPage));
        if (currentPage > totalPages) currentPage = totalPages;
        var start = (currentPage - 1) * perPage;
        return filtered.slice(start, start + perPage);
      }

      function renderBulkMenu(selectedCount) {
        bulkMenu.innerHTML = '';
        var selectedItems = rowMeta.filter(function (m) { return m.selected; });
        if (selectedItems.length === 0) return;

        if (selectedCount === 1) {
          var selMeta = selectedItems[0];
          var tr = selMeta.tr;
          var viewLnk = tr.querySelector('a.action-btn-view, a.btn-view, a[title*="Lihat"], a[href*="show"]') || (tr.dataset && tr.dataset.viewUrl ? { href: tr.dataset.viewUrl } : null);
          var printLnk = tr.querySelector('a.action-btn-print, a.btn-print, a[title*="Cetak"], a[href*="cetak"]') || (tr.dataset && tr.dataset.cetakUrl ? { href: tr.dataset.cetakUrl } : null);
          var editLnk = tr.querySelector('a.action-btn-edit, a.btn-edit, a.action-btn-koreksi, a[title*="Edit"], a[href*="edit"]') || (tr.dataset && tr.dataset.editUrl ? { href: tr.dataset.editUrl } : null);
          var identitasUrl = (tr.dataset && tr.dataset.identitasUrl) ? tr.dataset.identitasUrl : null;
          var koreksiBtn = tr.querySelector('button.btn-koreksi, button.action-btn-koreksi');
          var nisBtn = tr.querySelector('button.btn-nis-edit');
          var rfidBtn = tr.querySelector('button.btn-rfid-pair, button[data-uid], button[title*="RFID"]');
          var delBtn = tr.querySelector('.action-btn-delete, .btn-delete, button.js-swal-confirm');

          // 0. Koreksi Presensi Guru (Modal Button)
          if (koreksiBtn) {
            var bKoreksi = document.createElement('button');
            bKoreksi.type = 'button';
            bKoreksi.className = 'fi-ta-bulk-item';
            bKoreksi.innerHTML =
              '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
                '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>' +
                '<path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>' +
              '</svg>' +
              '<span>Koreksi Presensi Guru</span>';
            bKoreksi.addEventListener('click', function () {
              bulkMenu.classList.remove('is-open');
              koreksiBtn.click();
            });
            bulkMenu.appendChild(bKoreksi);
          }

          // 1. Lihat Formulir Siswa
          if (viewLnk) {
            var aView = document.createElement('a');
            aView.className = 'fi-ta-bulk-item';
            aView.href = viewLnk.href;
            aView.innerHTML =
              '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
                '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>' +
                '<circle cx="12" cy="12" r="3"></circle>' +
              '</svg>' +
              '<span>Lihat Detail</span>';
            bulkMenu.appendChild(aView);
          }

          // 2. Cetak Formulir / Biodata
          if (printLnk) {
            var aPrint = document.createElement('a');
            aPrint.className = 'fi-ta-bulk-item';
            aPrint.href = printLnk.href;
            aPrint.target = '_blank';
            aPrint.innerHTML =
              '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
                '<polyline points="6 9 6 2 18 2 18 9"></polyline>' +
                '<path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>' +
                '<rect x="6" y="14" width="12" height="8"></rect>' +
              '</svg>' +
              '<span>Cetak Formulir / Biodata</span>';
            bulkMenu.appendChild(aPrint);
          }

          // 2b. Cetak Identitas (Stiker Kepemilikan) - khusus Pondok
          if (identitasUrl) {
            var aIdentitas = document.createElement('a');
            aIdentitas.className = 'fi-ta-bulk-item';
            aIdentitas.href = identitasUrl;
            aIdentitas.target = '_blank';
            aIdentitas.innerHTML =
              '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
                '<rect x="3" y="4" width="18" height="16" rx="2"></rect>' +
                '<circle cx="9" cy="10" r="2"></circle>' +
                '<path d="M15 8h2"></path>' +
                '<path d="M15 12h2"></path>' +
                '<path d="M7 16c.5-1.5 1.7-2 2-2s1.5.5 2 2"></path>' +
              '</svg>' +
              '<span>Cetak Identitas</span>';
            bulkMenu.appendChild(aIdentitas);
          }

          // 3. Edit Data Siswa
          if (editLnk) {
            var aEdit = document.createElement('a');
            aEdit.className = 'fi-ta-bulk-item';
            aEdit.href = editLnk.href;
            aEdit.innerHTML =
              '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
                '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>' +
                '<path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>' +
              '</svg>' +
              '<span>Edit Data</span>';
            bulkMenu.appendChild(aEdit);
          }

          // 3b. Atur / Ubah NIS (Custom)
          if (nisBtn) {
            var bNis = document.createElement('button');
            bNis.type = 'button';
            bNis.className = 'fi-ta-bulk-item';
            bNis.innerHTML =
              '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
                '<rect x="3" y="4" width="18" height="16" rx="2"></rect>' +
                '<line x1="7" y1="9" x2="17" y2="9"></line>' +
                '<line x1="7" y1="13" x2="13" y2="13"></line>' +
              '</svg>' +
              '<span>Atur / Ubah NIS</span>';
            bNis.addEventListener('click', function () {
              bulkMenu.classList.remove('is-open');
              nisBtn.click();
            });
            bulkMenu.appendChild(bNis);
          }

          // 4. Pairing Kartu RFID
          if (rfidBtn) {
            var bRfid = document.createElement('button');
            bRfid.type = 'button';
            bRfid.className = 'fi-ta-bulk-item';
            bRfid.innerHTML =
              '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
                '<rect x="2" y="5" width="20" height="14" rx="2"></rect>' +
                '<line x1="2" y1="10" x2="22" y2="10"></line>' +
              '</svg>' +
              '<span>Pairing Kartu RFID</span>';
            bRfid.addEventListener('click', function () {
              bulkMenu.classList.remove('is-open');
              rfidBtn.click();
            });
            bulkMenu.appendChild(bRfid);
          }

          if (viewLnk || printLnk || identitasUrl || editLnk || nisBtn || rfidBtn || koreksiBtn) {
            var div1 = document.createElement('div');
            div1.className = 'fi-ta-bulk-divider';
            bulkMenu.appendChild(div1);
          }

          // 4. Hapus Siswa
          if (delBtn || selMeta.deleteForm) {
            var bDelOne = document.createElement('button');
            bDelOne.type = 'button';
            bDelOne.className = 'fi-ta-bulk-item is-danger';
            bDelOne.innerHTML =
              '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
                '<polyline points="3 6 5 6 21 6"></polyline>' +
                '<path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>' +
              '</svg>' +
              '<span>Hapus Data</span>';
            bDelOne.addEventListener('click', function () {
              bulkMenu.classList.remove('is-open');
              if (delBtn) {
                delBtn.click();
              } else if (selMeta.deleteForm) {
                if (typeof selMeta.deleteForm.requestSubmit === 'function') {
                  selMeta.deleteForm.requestSubmit();
                } else {
                  selMeta.deleteForm.submit();
                }
              }
            });
            bulkMenu.appendChild(bDelOne);
          }
        } else {
          // Multiple rows selected
          var deletableSelected = selectedItems.filter(function (m) { return m.deleteForm; });
          if (deletableSelected.length > 0) {
            var bDelAll = document.createElement('button');
            bDelAll.type = 'button';
            bDelAll.className = 'fi-ta-bulk-item is-danger';
            bDelAll.innerHTML =
              '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
                '<polyline points="3 6 5 6 21 6"></polyline>' +
                '<path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>' +
              '</svg>' +
              '<span>Hapus terpilih (' + selectedCount + ')</span>';
            bDelAll.addEventListener('click', function () {
              bulkMenu.classList.remove('is-open');
              window.showFiConfirmModal({
                title: 'Hapus data terpilih',
                description: 'Apakah Anda yakin ingin menghapus ' + deletableSelected.length + ' data yang dipilih? Tindakan ini tidak dapat dibatalkan.',
                confirmText: 'Hapus',
                cancelText: 'Batal',
                variant: 'danger',
                onConfirm: function () {
                  var okCount = 0;
                  var failCount = 0;
                  return deletableSelected.reduce(function (chain, item) {
                    return chain.then(function () {
                      return fetch(item.deleteForm.action, {
                        method: 'POST',
                        body: new FormData(item.deleteForm),
                        credentials: 'same-origin',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                      }).then(function (r) {
                        if (r && r.ok) { okCount++; } else { failCount++; }
                      }).catch(function () {
                        failCount++;
                      });
                    });
                  }, Promise.resolve()).then(function () {
                    var toastObj = failCount === 0
                      ? { icon: 'success', title: 'Berhasil!', text: okCount + ' data terpilih berhasil dihapus.' }
                      : (okCount > 0
                        ? { icon: 'warning', title: 'Sebagian Gagal', text: okCount + ' data terhapus, ' + failCount + ' data gagal dihapus.' }
                        : { icon: 'error', title: 'Gagal Menghapus', text: 'Tidak ada data yang berhasil dihapus. Periksa izin akses Anda.' });
                    if (typeof window.liveRefreshCurrentPage === 'function') {
                      window.liveRefreshCurrentPage({ toast: toastObj });
                    } else {
                      window.location.reload();
                    }
                  });
                }
              });
            });
            bulkMenu.appendChild(bDelAll);
          }
        }

        // Ekspor CSV Terpilih (always available)
        var bCsv = document.createElement('button');
        bCsv.type = 'button';
        bCsv.className = 'fi-ta-bulk-item is-primary';
        bCsv.innerHTML =
          '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
            '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>' +
            '<polyline points="7 10 12 15 17 10"></polyline>' +
            '<line x1="12" y1="15" x2="12" y2="3"></line>' +
          '</svg>' +
          '<span>Ekspor CSV terpilih</span>';
        bCsv.addEventListener('click', function () {
          bulkMenu.classList.remove('is-open');
          var selTrs = selectedItems.map(function (m) { return m.tr; });
          if (selTrs.length) downloadSelectedCsv(table, selTrs);
        });
        bulkMenu.appendChild(bCsv);

        var div2 = document.createElement('div');
        div2.className = 'fi-ta-bulk-divider';
        bulkMenu.appendChild(div2);

        // Batalkan Pilihan
        var bCancel = document.createElement('button');
        bCancel.type = 'button';
        bCancel.className = 'fi-ta-bulk-item';
        bCancel.innerHTML =
          '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
            '<line x1="18" y1="6" x2="6" y2="18"></line>' +
            '<line x1="6" y1="6" x2="18" y2="18"></line>' +
          '</svg>' +
          '<span>Batalkan pilihan</span>';
        bCancel.addEventListener('click', function () {
          bulkMenu.classList.remove('is-open');
          clearAllSelections();
        });
        bulkMenu.appendChild(bCancel);
      }

      function syncSelectionUI(filtered, pageItems) {
        var selectedCount = 0;
        rowMeta.forEach(function (m) {
          if (m.selected) selectedCount++;
          m.cb.checked = m.selected;
          m.tr.classList.toggle('is-selected', m.selected);
          if (m.mCb) m.mCb.checked = m.selected;
          if (m.mCard) m.mCard.classList.toggle('is-selected', m.selected);
          if (m.flCb) m.flCb.checked = m.selected;
          if (m.flCard) m.flCard.classList.toggle('is-selected', m.selected);
        });

        var allPageChecked = pageItems.length > 0 && pageItems.every(function (m) { return m.selected; });
        var somePageChecked = pageItems.some(function (m) { return m.selected; });
        masterCheck.checked = allPageChecked;
        masterCheck.indeterminate = !allPageChecked && somePageChecked;

        var countBadge = bulkBtn.querySelector('.fi-ta-bulk-count');
        if (selectedCount > 0) {
          bulkBtn.disabled = false;
          bulkBtn.classList.remove('is-disabled');
          bulkBtn.classList.add('is-active-selection');
          countBadge.style.display = 'inline-flex';
          countBadge.textContent = String(selectedCount);
          selectionBar.classList.add('is-visible');
          selCountLabel.textContent = selectedCount + ' data dipilih';
          btnSelectAllFiltered.textContent = 'Pilih semua ' + filtered.length;
          renderBulkMenu(selectedCount);
        } else {
          bulkBtn.disabled = true;
          bulkBtn.classList.add('is-disabled');
          bulkBtn.classList.remove('is-active-selection');
          countBadge.style.display = 'none';
          bulkMenu.classList.remove('is-open');
          selectionBar.classList.remove('is-visible');
          bulkMenu.innerHTML = '';
        }
      }

      function renderPaginationControls(totalFiltered) {
        if (hasServerPages || !footerInfoEl) return;

        if (totalFiltered === 0) {
          footerInfoEl.textContent = 'Menampilkan 0 data';
          pagesWrapEl.style.display = 'none';
          return;
        }

        var totalPages = Math.max(1, Math.ceil(totalFiltered / perPage));
        if (currentPage > totalPages) currentPage = totalPages;
        var from = (currentPage - 1) * perPage + 1;
        var to = Math.min(currentPage * perPage, totalFiltered);
        footerInfoEl.textContent = 'Menampilkan ' + from + ' sampai ' + to + ' dari ' + totalFiltered + ' data';

        if (totalPages <= 1) {
          pagesWrapEl.style.display = 'none';
          pagesWrapEl.innerHTML = '';
          return;
        }

        pagesWrapEl.style.display = 'inline-flex';
        pagesWrapEl.innerHTML = '';

        function addPageBtn(label, targetPage, disabled, active) {
          var b = document.createElement('button');
          b.type = 'button';
          b.className = 'fi-ta-page-btn' + (active ? ' is-active' : '');
          b.disabled = !!disabled;
          b.textContent = label;
          if (!disabled && !active) {
            b.addEventListener('click', function () {
              currentPage = targetPage;
              renderTableState();
            });
          }
          pagesWrapEl.appendChild(b);
        }

        addPageBtn('‹', currentPage - 1, currentPage <= 1, false);
        for (var p = 1; p <= totalPages; p++) {
          if (totalPages <= 7 || p === 1 || p === totalPages || Math.abs(p - currentPage) <= 1) {
            addPageBtn(String(p), p, false, p === currentPage);
          } else if (pagesWrapEl.lastChild && pagesWrapEl.lastChild.textContent !== '…') {
            addPageBtn('…', p, true, false);
          }
        }
        addPageBtn('›', currentPage + 1, currentPage >= totalPages, false);
      }

      var flAuto = null;

      function renderTableState() {
        var filtered = getFilteredMeta();
        var pageItems = getPageMeta(filtered);
        var visibleSet = new Set(pageItems);

        rowMeta.forEach(function (m) {
          var show = visibleSet.has(m);
          m.tr.style.display = show ? '' : 'none';
          if (m.mCard) m.mCard.style.display = show ? '' : 'none';
          if (m.flCard) m.flCard.style.display = show ? '' : 'none';
        });

        if (dataRows.length > 0) {
          noMatchRow.style.display = filtered.length === 0 ? '' : 'none';
        }
        if (flAuto && flAuto.emptyEl) {
          flAuto.emptyEl.style.display = filtered.length === 0 ? '' : 'none';
        }

        renderPaginationControls(filtered.length);
        syncSelectionUI(filtered, pageItems);
      }

      var isGetServerForm = !!(
        origForm &&
        origSearchInput &&
        origSearchInput.getAttribute('name') &&
        (origForm.getAttribute('method') || 'GET').toUpperCase() === 'GET'
      );
      var useLiveServerSearch = !!(isGetServerForm && (hasServerPages || initialSearchVal.trim() !== ''));
      var isServerFetching = false;
      var liveSearchTimer = null;
      var liveSearchAbort = null;
      var lastFetchedQuery = initialSearchVal.trim();

      function wireRowMetaListeners() {
        rowMeta.forEach(function (m) {
          if (m.cb) {
            m.cb.addEventListener('change', function () {
              m.selected = m.cb.checked;
              var filtered = getFilteredMeta();
              syncSelectionUI(filtered, getPageMeta(filtered));
            });
          }
          m.tr.addEventListener('click', function (ev) {
            if (ev.target.closest('input, button, a, label, select, textarea')) return;
            if (!m.cb) return;
            m.cb.checked = !m.cb.checked;
            m.selected = m.cb.checked;
            var filtered = getFilteredMeta();
            syncSelectionUI(filtered, getPageMeta(filtered));
          });
          if (m.mCb) {
            m.mCb.addEventListener('change', function () {
              m.selected = m.mCb.checked;
              var filtered = getFilteredMeta();
              syncSelectionUI(filtered, getPageMeta(filtered));
            });
          }
        });
      }

      function applyAllSavedColVisibility() {
        Array.from(headRow.cells).forEach(function (th, idx) {
          if (idx === 0 || th.classList.contains('fi-ta-th-check')) return;
          applyColVisibility(idx, th.style.display !== 'none');
        });
      }

      function buildServerSearchUrl(queryText) {
        var actionAttr = origForm.getAttribute('action') || window.location.pathname;
        var parsedAction = new URL(actionAttr, window.location.origin);
        var targetUrl = new URL(parsedAction.pathname, window.location.origin);
        var params = new URLSearchParams();
        var fd = new FormData(origForm);
        var searchFieldName = origSearchInput.getAttribute('name') || 'search';

        fd.forEach(function (val, key) {
          if (key === 'page' || key === searchFieldName) return;
          var sVal = String(val || '').trim();
          if (sVal !== '') {
            params.append(key, sVal);
          }
        });

        var qTrim = String(queryText || '').trim();
        if (qTrim !== '') {
          params.set(searchFieldName, qTrim);
        }

        targetUrl.search = params.toString();
        return targetUrl;
      }

      function runLiveServerSearch(queryText) {
        if (!useLiveServerSearch || !origForm || !origSearchInput) return;

        var qTrim = String(queryText || '').trim();
        if (qTrim === lastFetchedQuery && !isServerFetching) {
          return;
        }

        if (liveSearchAbort) {
          try { liveSearchAbort.abort(); } catch (e) {}
        }
        liveSearchAbort = typeof AbortController !== 'undefined' ? new AbortController() : null;
        isServerFetching = true;
        searchWrap.classList.add('is-searching');
        if (noMatchTd) {
          noMatchTd.textContent = 'Mencari di seluruh data...';
        }
        if (flAuto && flAuto.emptyEl) {
          flAuto.emptyEl.textContent = 'Mencari di seluruh data...';
        }

        var targetUrl = buildServerSearchUrl(qTrim);
        var fetchOpts = {
          credentials: 'same-origin',
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        };
        if (liveSearchAbort) {
          fetchOpts.signal = liveSearchAbort.signal;
        }

        fetch(targetUrl.toString(), fetchOpts)
          .then(function (resp) {
            if (!resp.ok) throw new Error('HTTP ' + resp.status);
            return resp.text();
          })
          .then(function (html) {
            var parser = new DOMParser();
            var doc = parser.parseFromString(html, 'text/html');
            var docTable = table.id
              ? doc.getElementById(table.id)
              : (doc.querySelectorAll(candidateSelector)[tableIdx] || null);

            if (!docTable || !docTable.tBodies || !docTable.tBodies.length) {
              throw new Error('Target table not found');
            }

            var docCard = docTable.closest('.table-card, .mapel-table-card, .form-section-card');
            var docTbody = docTable.tBodies[0];

            // Replace tbody rows cleanly while keeping searchInput focus intact
            tbody.innerHTML = '';
            dataRows = [];
            emptyRows = [];

            Array.from(docTbody.rows).forEach(function (srcTr) {
              var importedTr = document.importNode(srcTr, true);
              var onlyCell = importedTr.cells.length === 1 ? importedTr.cells[0] : null;
              if (onlyCell && (onlyCell.colSpan > 1 || onlyCell.classList.contains('cell-empty'))) {
                onlyCell.colSpan = onlyCell.colSpan + 1;
                emptyRows.push(importedTr);
              } else {
                dataRows.push(importedTr);
              }
              tbody.appendChild(importedTr);
            });

            if (noMatchTd) {
              noMatchTd.textContent = 'Tidak ada data yang cocok dengan pencarian atau filter.';
            }
            noMatchRow.style.display = 'none';
            if (dataRows.length > 0) {
              tbody.appendChild(noMatchRow);
            }

            // Sync manual mobile list if present
            mobileCards = [];
            if (mobileList && docCard) {
              var docMobileList = docCard.querySelector('.mobile-card-list, .mobile-siswa-list');
              if (!docMobileList && docCard.nextElementSibling && docCard.nextElementSibling.matches('.mobile-card-list, .mobile-siswa-list')) {
                docMobileList = docCard.nextElementSibling;
              }
              if (docMobileList) {
                mobileList.innerHTML = docMobileList.innerHTML;
                Array.from(mobileList.children).forEach(function (mc) {
                  if (!mc.classList.contains('mobile-card-item') && !mc.classList.contains('mobile-siswa-card') && !mc.classList.contains('mobile-empty-card')) {
                    if (mc.querySelector('nav, .pagination')) {
                      mc.style.display = 'none';
                    }
                  }
                });
                mobileCards = Array.from(mobileList.querySelectorAll('.mobile-card-item, .mobile-siswa-card'));
              }
            }

            // Sync server pagination footer dynamically
            var docPagination = null;
            if (docCard) {
              Array.from(docCard.children).forEach(function (ch) {
                if (
                  !ch.classList.contains('mobile-card-list') &&
                  !ch.classList.contains('mobile-siswa-list') &&
                  !ch.contains(docTable) &&
                  (ch.querySelector('nav[role="navigation"], .pagination') || ch.matches('nav[role="navigation"]'))
                ) {
                  docPagination = ch;
                }
              });
            }

            if (docPagination) {
              if (!desktopServerPagination) {
                desktopServerPagination = document.createElement('div');
                desktopServerPagination.className = 'fi-ta-footer';
                desktopServerPagination.style.padding = '12px 16px';
                card.appendChild(desktopServerPagination);
              }
              desktopServerPagination.innerHTML = docPagination.innerHTML;
              desktopServerPagination.style.display = '';
              hasServerPages = true;
            } else if (desktopServerPagination) {
              desktopServerPagination.innerHTML = '';
              desktopServerPagination.style.display = 'none';
            }

            rowMeta = buildRowMetaList(dataRows, mobileCards);
            wireRowMetaListeners();
            applyAllSavedColVisibility();
            updateColspans();

            if (shouldAutoFlutterTable(table, card) && isMobileCardViewport()) {
              flAuto = buildAutoFlutterCardsForTable(table, card, tableWrap, rowMeta, function () {
                var filtered = getFilteredMeta();
                syncSelectionUI(filtered, getPageMeta(filtered));
              });
            } else {
              flAuto = null;
            }

            initialSearchVal = qTrim;
            lastFetchedQuery = qTrim;
            isServerFetching = false;
            searchWrap.classList.remove('is-searching');

            if (qTrim === (searchInput.value || '').trim() && window.history && typeof window.history.replaceState === 'function') {
              var newRelativeUrl = targetUrl.pathname + targetUrl.search + window.location.hash;
              window.history.replaceState(null, '', newRelativeUrl);
            }

            renderTableState();
          })
          .catch(function (err) {
            if (err && err.name === 'AbortError') return;
            isServerFetching = false;
            searchWrap.classList.remove('is-searching');
            if (noMatchTd) {
              noMatchTd.textContent = 'Tidak ada data yang cocok dengan pencarian atau filter.';
            }
            renderTableState();
          });
      }

      // Wire row & mobile checkboxes + click to select
      wireRowMetaListeners();

      masterCheck.addEventListener('change', function () {
        var filtered = getFilteredMeta();
        var pageItems = getPageMeta(filtered);
        pageItems.forEach(function (m) {
          m.selected = masterCheck.checked;
        });
        syncSelectionUI(filtered, pageItems);
      });

      btnSelectAllFiltered.addEventListener('click', function () {
        var filtered = getFilteredMeta();
        filtered.forEach(function (m) { m.selected = true; });
        syncSelectionUI(filtered, getPageMeta(filtered));
      });

      function clearAllSelections() {
        rowMeta.forEach(function (m) { m.selected = false; });
        var filtered = getFilteredMeta();
        syncSelectionUI(filtered, getPageMeta(filtered));
      }

      btnDeselectAll.addEventListener('click', clearAllSelections);

      // Wire Bulk Actions Menu toggle & outside click
      bulkBtn.addEventListener('click', function (ev) {
        ev.stopPropagation();
        if (bulkBtn.disabled) return;
        closeFilterAndColPopovers();
        bulkMenu.classList.toggle('is-open');
      });

      // Wire Search Input (live client filter + seamless AJAX server search for paginated tables)
      searchInput.addEventListener('input', function () {
        searchClear.classList.toggle('is-visible', searchInput.value.length > 0);
        if (origSearchInput) origSearchInput.value = searchInput.value;
        currentPage = 1;

        if (useLiveServerSearch) {
          if (searchInput.value.trim() !== lastFetchedQuery) {
            if (noMatchTd) noMatchTd.textContent = 'Mencari di seluruh data...';
            if (flAuto && flAuto.emptyEl) flAuto.emptyEl.textContent = 'Mencari di seluruh data...';
          }
          renderTableState();
          if (liveSearchTimer) clearTimeout(liveSearchTimer);
          var qVal = searchInput.value;
          liveSearchTimer = setTimeout(function () {
            runLiveServerSearch(qVal);
          }, 220);
        } else {
          renderTableState();
        }
      });

      searchInput.addEventListener('keydown', function (ev) {
        if (ev.key === 'Enter' && origForm) {
          ev.preventDefault();
          if (origSearchInput) origSearchInput.value = searchInput.value;
          if (useLiveServerSearch) {
            if (liveSearchTimer) clearTimeout(liveSearchTimer);
            runLiveServerSearch(searchInput.value);
          } else {
            origForm.submit();
          }
        }
      });

      searchClear.addEventListener('click', function () {
        searchInput.value = '';
        searchClear.classList.remove('is-visible');
        if (origSearchInput) origSearchInput.value = '';
        if (useLiveServerSearch) {
          if (liveSearchTimer) clearTimeout(liveSearchTimer);
          runLiveServerSearch('');
          searchInput.focus();
          return;
        }
        if (origSearchInput && initialSearchVal && origForm) {
          origForm.submit();
          return;
        }
        currentPage = 1;
        renderTableState();
      });

      // Wire Filter Funnel Popover / Mobile Bottom Sheet
      filterBtn.addEventListener('click', function (ev) {
        ev.stopPropagation();
        toggleSheetOrPopover(filterPopover, filterWrap);
      });

      filterPopover.addEventListener('click', function (ev) {
        ev.stopPropagation();
      });

      filterApplyBtn.addEventListener('click', function () {
        if (origForm && syncedServerControls.length > 0) {
          syncedServerControls.forEach(function (pair) {
            pair.orig.value = pair.proxy.value;
          });
          if (origSearchInput) origSearchInput.value = searchInput.value;
          origForm.submit();
          return;
        }

        clientColumnFilters.forEach(function (cf) {
          cf.appliedValue = (cf.select.value || '').trim().toLowerCase();
        });
        if (keywordFilterInput) {
          appliedKeywordFilter = (keywordFilterInput.value || '').trim().toLowerCase();
        }
        currentPage = 1;
        updateFilterBadge();
        closeFilterAndColPopovers();
        renderTableState();
      });

      filterResetBtn.addEventListener('click', function () {
        if (origResetLink && origResetLink.href) {
          window.location.href = origResetLink.href;
          return;
        }
        if (origForm && syncedServerControls.length > 0) {
          syncedServerControls.forEach(function (pair) {
            var defV = pair.orig.getAttribute('data-default-value');
            var resetVal = defV !== null ? defV : '';
            pair.proxy.value = resetVal;
            pair.orig.value = resetVal;
          });
          if (origSearchInput) origSearchInput.value = '';
          origForm.submit();
          return;
        }
        clientColumnFilters.forEach(function (cf) {
          cf.select.value = '';
          cf.select.dispatchEvent(new Event('fi-select:sync'));
          cf.appliedValue = '';
        });
        if (keywordFilterInput) {
          keywordFilterInput.value = '';
          appliedKeywordFilter = '';
        }
        searchInput.value = '';
        searchClear.classList.remove('is-visible');
        currentPage = 1;
        updateFilterBadge();
        closeFilterAndColPopovers();
        renderTableState();
      });

      document.addEventListener('click', function (ev) {
        if (!document.body.contains(card)) return;
        if (!bulkWrap.contains(ev.target)) bulkMenu.classList.remove('is-open');
        var clickedInFiSelect = ev.target && ev.target.closest && ev.target.closest('.fi-select-popover');
        var clickedInFilter = filterWrap.contains(ev.target) || filterPopover.contains(ev.target) || Boolean(clickedInFiSelect);
        var clickedInCol = colWrap.contains(ev.target) || colPopover.contains(ev.target);
        if (!clickedInFilter && filterPopover.classList.contains('is-open')) {
          closeFilterAndColPopovers();
        }
        if (!clickedInCol && colPopover.classList.contains('is-open')) {
          closeFilterAndColPopovers();
        }
      });

      document.addEventListener('keydown', function (ev) {
        if (!document.body.contains(card)) return;
        if (ev.key === 'Escape') {
          bulkMenu.classList.remove('is-open');
          closeFilterAndColPopovers();
        }
      });

      // Column Sorting (Gambar 3 Chevron Sort)
      var currentSortCol = -1;
      var currentSortAsc = true;
      Array.from(headRow.cells).forEach(function (th, colIdx) {
        if (colIdx === 0) return;
        var meta = headColMeta[colIdx];
        if (meta && meta.isDateOrGroup) return;
        var labelTxt = (th.textContent || '').replace(/\s+/g, ' ').trim();
        if (!labelTxt || /^aksi/i.test(labelTxt)) return;

        var sortBtn = document.createElement('button');
        sortBtn.type = 'button';
        sortBtn.className = 'fi-ta-th-sort';
        sortBtn.innerHTML =
          '<span>' + labelTxt + '</span>' +
          '<svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">' +
            '<path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />' +
          '</svg>';

        th.textContent = '';
        th.appendChild(sortBtn);

        sortBtn.addEventListener('click', function () {
          if (currentSortCol === colIdx) {
            currentSortAsc = !currentSortAsc;
          } else {
            currentSortCol = colIdx;
            currentSortAsc = true;
          }

          headRow.querySelectorAll('.fi-ta-th-sort').forEach(function (b) {
            b.classList.remove('is-sorted');
            var svg = b.querySelector('svg');
            if (svg) svg.style.transform = '';
          });
          sortBtn.classList.add('is-sorted');
          var activeSvg = sortBtn.querySelector('svg');
          if (activeSvg) activeSvg.style.transform = currentSortAsc ? 'rotate(180deg)' : 'rotate(0deg)';

          var targetBodyIdx = (meta && meta.bodyCols.length > 0) ? meta.bodyCols[0] : colIdx;
          rowMeta.sort(function (a, b) {
            var aTxt = a.tr.cells[targetBodyIdx] ? (a.tr.cells[targetBodyIdx].textContent || '').trim() : '';
            var bTxt = b.tr.cells[targetBodyIdx] ? (b.tr.cells[targetBodyIdx].textContent || '').trim() : '';
            var aNum = parseFloat(aTxt.replace(/[^\d.-]/g, ''));
            var bNum = parseFloat(bTxt.replace(/[^\d.-]/g, ''));
            var cmp = (!isNaN(aNum) && !isNaN(bNum) && /^\d/.test(aTxt) && /^\d/.test(bTxt))
              ? (aNum - bNum)
              : aTxt.localeCompare(bTxt, 'id', { sensitivity: 'base' });
            return currentSortAsc ? cmp : -cmp;
          });

          rowMeta.forEach(function (m) {
            tbody.insertBefore(m.tr, noMatchRow);
            if (m.mCard && mobileList) mobileList.appendChild(m.mCard);
            if (m.flCard && flAuto && flAuto.listEl) flAuto.listEl.insertBefore(m.flCard, flAuto.emptyEl || null);
          });
          renderTableState();
        });
      });

      function ensureAutoFlutterCards() {
        if (flAuto || !isMobileCardViewport()) return;
        if (shouldAutoFlutterTable(table, card)) {
          flAuto = buildAutoFlutterCardsForTable(table, card, tableWrap, rowMeta, function () {
            var filtered = getFilteredMeta();
            syncSelectionUI(filtered, getPageMeta(filtered));
          });
          renderTableState();
        }
      }

      if (isMobileCardViewport()) {
        if (shouldAutoFlutterTable(table, card)) {
          flAuto = buildAutoFlutterCardsForTable(table, card, tableWrap, rowMeta, function () {
            var filtered = getFilteredMeta();
            syncSelectionUI(filtered, getPageMeta(filtered));
          });
        }
      } else {
        registerLazyFlutterBuilder(ensureAutoFlutterCards);
      }

      // Hooks untuk sinkronisasi & pemulihan state tabel saat live update tanpa reload
      card._fiGetState = function () {
        return {
          search: searchInput ? (searchInput.value || '') : '',
          currentPage: currentPage,
          perPage: perPage,
          keyword: appliedKeywordFilter || '',
          colFilters: clientColumnFilters.map(function (cf) {
            return { colIdx: cf.colIdx, val: cf.appliedValue || '' };
          })
        };
      };

      card._fiRestoreState = function (st) {
        if (!st) return;
        if (searchInput && typeof st.search === 'string') {
          searchInput.value = st.search;
          if (searchClear) {
            searchClear.classList.toggle('is-visible', st.search.trim() !== '');
          }
        }
        if (typeof st.perPage === 'number' && st.perPage > 0) {
          perPage = st.perPage;
          if (perPageSelect) {
            perPageSelect.value = String(st.perPage);
          }
        }
        if (typeof st.keyword === 'string') {
          appliedKeywordFilter = st.keyword;
          if (keywordFilterInput) keywordFilterInput.value = st.keyword;
        }
        if (Array.isArray(st.colFilters)) {
          st.colFilters.forEach(function (savedCf) {
            clientColumnFilters.forEach(function (cf) {
              if (cf.colIdx === savedCf.colIdx) {
                cf.appliedValue = savedCf.val || '';
                if (cf.select) {
                  cf.select.value = savedCf.val || '';
                  cf.select.dispatchEvent(new Event('fi-select:sync'));
                }
              }
            });
          });
        }
        if (typeof st.currentPage === 'number' && st.currentPage >= 1) {
          currentPage = st.currentPage;
        }
        updateFilterBadge();
        renderTableState();
      };

      card._fiRefreshRow = function (targetTr) {
        if (!targetTr) return;
        for (var r = 0; r < rowMeta.length; r++) {
          if (rowMeta[r].tr === targetTr) {
            var m = rowMeta[r];
            m.searchText = ((m.tr.textContent || '') + ' ' + (m.mCard ? m.mCard.textContent : '')).replace(/\s+/g, ' ').toLowerCase();
            break;
          }
        }
      };

      renderTableState();
    });
  }

  window.refreshFiTableRow = function (tr) {
    if (!tr || !tr.closest) return;
    var card = tr.closest('.fi-ta-enhanced');
    if (card && typeof card._fiRefreshRow === 'function') {
      card._fiRefreshRow(tr);
    }
  };
  window.initFilamentTables = initFilamentTables;
  window.initStandaloneFlutterMobileTables = initStandaloneFlutterMobileTables;

  initFilamentTables();
  initStandaloneFlutterMobileTables();
  document.documentElement.classList.remove('fi-booting');
  requestAnimationFrame(function () {
    document.documentElement.classList.remove('no-sidebar-transition');
  });

  /* ========================================================
     FILAMENT 3.x STANDARDIZED SELECT DROPDOWN ENGINE (NATIVE: FALSE)
     Upgrades <select> elements into searchable custom dropdowns with:
     - Searchbox with live instant filter
     - Prefix icons (user, home-modern, cpu-chip, clock, academic-cap, tag, etc.)
     - Multiple selection pills with remove badges
     - Preloaded options and interactive empty status messages
     - Full two-way synchronization with native <select> & forms
     ======================================================== */
  function getFilamentIconSvg(name) {
    switch (name) {
      case 'user':
        return '<svg viewBox="0 0 20 20" fill="currentColor"><path d="M10 8a3 3 0 100-6 3 3 0 000 6zM3.465 14.493a1.23 1.23 0 00.41 1.412A9.957 9.957 0 0010 18c2.31 0 4.438-.784 6.131-2.1.43-.333.604-.903.408-1.41a7.002 7.002 0 00-13.074.003z"/></svg>';
      case 'home-modern':
        return '<svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M9.293 2.293a1 1 0 011.414 0l7 7A1 1 0 0117 11h-1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-3a1 1 0 00-1-1H9a1 1 0 00-1 1v3a1 1 0 01-1 1H5a1 1 0 01-1-1v-6H3a1 1 0 01-.707-1.707l7-7z" clip-rule="evenodd"/></svg>';
      case 'cpu-chip':
        return '<svg viewBox="0 0 20 20" fill="currentColor"><path d="M13 7H7v6h6V7z"/><path fill-rule="evenodd" d="M7 2a1 1 0 012 0v1h2V2a1 1 0 112 0v1h2a2 2 0 012 2v2h1a1 1 0 110 2h-1v2h1a1 1 0 110 2h-1v2a2 2 0 01-2 2h-2v1a1 1 0 11-2 0v-1H9v1a1 1 0 11-2 0v-1H5a2 2 0 01-2-2v-2H2a1 1 0 110-2h1V9H2a1 1 0 010-2h1V5a2 2 0 012-2h2V2zM5 5h10v10H5V5z" clip-rule="evenodd"/></svg>';
      case 'clock':
        return '<svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm.75-13a.75.75 0 00-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 000-1.5h-3.25V5z" clip-rule="evenodd"/></svg>';
      case 'academic-cap':
        return '<svg viewBox="0 0 20 20" fill="currentColor"><path d="M10.394 2.08a1 1 0 00-.788 0l-7 3a1 1 0 000 1.84L5.25 8.051a.999.999 0 01.356-.257l4-1.714a1 1 0 11.788 1.838L7.667 9.088l1.94.831a1 1 0 00.787 0l7-3a1 1 0 000-1.838l-7-3zM3.31 9.397L5 10.12v4.102a8.969 8.969 0 00-1.05-.174 1 1 0 01-.89-.89 11.115 11.115 0 01-.25-2.762zM9.3 11.712l-2.05-.879v3.407a10.96 10.96 0 005.5 0v-3.407l-2.05.879a1.002 1.002 0 01-.9 0zM15 10.12l1.69-.723a11.115 11.115 0 01-.25 2.762 1 1 0 01-.89.89 8.968 8.968 0 00-1.05.174V10.12z"/></svg>';
      case 'tag':
        return '<svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M4.5 2A2.5 2.5 0 002 4.5v3.879a2.5 2.5 0 00.732 1.767l7.5 7.5a2.5 2.5 0 003.536 0l3.878-3.878a2.5 2.5 0 000-3.536l-7.5-7.5A2.5 2.5 0 008.38 2H4.5zM5 6a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/></svg>';
      case 'calendar':
        return '<svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z" clip-rule="evenodd"/></svg>';
      case 'building':
        return '<svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M4 4a2 2 0 012-2h8a2 2 0 012 2v12a1 1 0 01-1 1h-2a1 1 0 01-1-1v-2a1 1 0 00-1-1H9a1 1 0 00-1 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V4zm3 1h2v2H7V5zm2 4H7v2h2V9zm2-4h2v2h-2V5zm2 4h-2v2h2V9z" clip-rule="evenodd"/></svg>';
      default:
        return '';
    }
  }

  function detectSelectPrefixIcon(el) {
    var explicit = el.getAttribute('data-prefix-icon');
    if (explicit) return explicit;
    var key = ((el.name || '') + ' ' + (el.id || '') + ' ' + (el.className || '')).toLowerCase();
    if (/kamar|room/i.test(key)) return 'home-modern';
    if (/siswa|santri|user|pegawai|guru|wali|pemilik/i.test(key)) return 'user';
    if (/device|perangkat|esp32|rfid|chip/i.test(key)) return 'cpu-chip';
    if (/sesi|jam|waktu|time|clock/i.test(key)) return 'clock';
    if (/kelas|jenjang|mapel|sekolah|jurusan/i.test(key)) return 'academic-cap';
    if (/status|kondisi|kategori/i.test(key)) return 'tag';
    if (/tanggal|date|tgl|bulan|tahun/i.test(key)) return 'calendar';
    if (/lembaga|gedung|kantor|asrama/i.test(key)) return 'building';
    return '';
  }

  function isMobileDropdownViewport() {
    return window.innerWidth <= 768;
  }

  function getOrCreateFlutterDropdownBackdrop() {
    var backdrop = document.getElementById('flDropdownBackdrop');
    if (!backdrop) {
      backdrop = document.createElement('div');
      backdrop.id = 'flDropdownBackdrop';
      backdrop.className = 'fl-dd-backdrop';
      backdrop.addEventListener('click', function (e) {
        e.stopPropagation();
        if (window.closeAllFiSelects) window.closeAllFiSelects();
      });
      document.body.appendChild(backdrop);
    }
    return backdrop;
  }

  var openFiSelectWraps = new Set();

  function isExcludedFilamentSelect(selectEl) {
    if (!selectEl || selectEl.tagName !== 'SELECT') return true;
    return (
      selectEl.dataset.fiSelectEnhanced === 'true' ||
      selectEl.classList.contains('no-fi-select') ||
      selectEl.classList.contains('swal2-select') ||
      selectEl.hasAttribute('x-model') ||
      selectEl.hasAttribute('x-model.number') ||
      selectEl.hasAttribute('x-model.lazy') ||
      Boolean(selectEl.closest('.swal2-container, .swal2-popup')) ||
      Boolean(selectEl.closest('.fi-filter-docked')) ||
      (selectEl.size && selectEl.size > 1) ||
      Boolean(selectEl.closest('.fi-select-wrap'))
    );
  }

  function initFilamentSelects() {
    var selects = document.querySelectorAll('select:not(.no-fi-select):not(.swal2-select)');

    selects.forEach(function (selectEl) {
      if (isExcludedFilamentSelect(selectEl)) {
        return;
      }
      selectEl.dataset.fiSelectEnhanced = 'true';

      var isPerPage =
        selectEl.classList.contains('fi-ta-perpage-select') ||
        Boolean(selectEl.closest('.fi-ta-footer')) ||
        selectEl.name === 'per_page' ||
        /perPage/i.test(selectEl.getAttribute('x-model') || selectEl.getAttribute('x-model.number') || '');
      var isEmbedded = selectEl.classList.contains('bg-transparent');
      var isMultiple = selectEl.multiple || selectEl.hasAttribute('multiple') || /\[\]$/.test(selectEl.name);
      var isSearchable = !isPerPage && selectEl.getAttribute('data-searchable') !== 'false';
      var iconName = (isPerPage || isEmbedded) ? '' : detectSelectPrefixIcon(selectEl);
      var iconSvg = getFilamentIconSvg(iconName);
      var searchPrompt = selectEl.getAttribute('data-search-prompt') || 'Cari opsi...';
      var noResultsMsg = selectEl.getAttribute('data-no-results-message') || 'Tidak ada hasil yang cocok';

      // Container wrap
      var wrap = document.createElement('div');
      wrap.className = 'fi-select-wrap';
      if (isPerPage) wrap.classList.add('is-compact', 'is-inline-auto');
      if (isEmbedded) wrap.classList.add('is-embedded');
      if (selectEl.style.flex) {
        wrap.style.flex = selectEl.style.flex;
        wrap.style.minWidth = '0';
      }
      if (selectEl.disabled) wrap.classList.add('is-disabled');

      // Trigger button
      var trigger = document.createElement('div');
      trigger.className = 'fi-select-trigger';
      trigger.tabIndex = 0;
      trigger.setAttribute('role', 'combobox');
      trigger.setAttribute('aria-expanded', 'false');
      if (selectEl.disabled) trigger.classList.add('is-disabled');

      var main = document.createElement('div');
      main.className = 'fi-select-main';

      if (iconSvg) {
        var prefixIconEl = document.createElement('span');
        prefixIconEl.className = 'fi-select-prefix-icon';
        prefixIconEl.innerHTML = iconSvg;
        main.appendChild(prefixIconEl);
      }

      var labelWrap = document.createElement('div');
      labelWrap.className = 'fi-select-label-wrap';
      main.appendChild(labelWrap);
      trigger.appendChild(main);

      // Actions (Clear button & Modern Indigo Chevron)
      var actions = document.createElement('div');
      actions.className = 'fi-select-actions';

      var clearBtn = document.createElement('button');
      clearBtn.type = 'button';
      clearBtn.className = 'fi-select-clear';
      clearBtn.innerHTML = '&times;';
      clearBtn.title = 'Hapus pilihan';
      clearBtn.style.display = 'none';
      actions.appendChild(clearBtn);

      var chevron = document.createElement('span');
      chevron.className = 'fi-select-chevron';
      chevron.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>';
      actions.appendChild(chevron);
      trigger.appendChild(actions);

      // Popover (mendukung Flutter Material Portal Overlay pada mobile & di dalam modal/bottom sheet)
      var popover = document.createElement('div');
      popover.className = 'fi-select-popover';

      var searchBox = document.createElement('div');
      searchBox.className = 'fi-select-search-box';
      var searchIcon = document.createElement('span');
      searchIcon.className = 'fi-select-search-icon';
      searchIcon.innerHTML = '<svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd"/></svg>';
      var searchInput = document.createElement('input');
      searchInput.type = 'text';
      searchInput.className = 'fi-select-search-input';
      searchInput.placeholder = searchPrompt;
      searchInput.autocomplete = 'off';
      searchBox.appendChild(searchIcon);
      searchBox.appendChild(searchInput);
      if (isSearchable) {
        popover.appendChild(searchBox);
      }

      var optionsList = document.createElement('div');
      optionsList.className = 'fi-select-options-list';
      popover.appendChild(optionsList);

      var emptyEl = document.createElement('div');
      emptyEl.className = 'fi-select-empty fi-select-empty-msg';
      emptyEl.textContent = noResultsMsg;
      emptyEl.style.display = 'none';
      popover.appendChild(emptyEl);

      wrap.appendChild(trigger);
      wrap.appendChild(popover);

      // Hide native select visually while keeping in form accessible for HTML5 validation
      selectEl.style.position = 'absolute';
      selectEl.style.opacity = '0';
      selectEl.style.width = '1px';
      selectEl.style.height = '1px';
      selectEl.style.padding = '0';
      selectEl.style.margin = '-1px';
      selectEl.style.overflow = 'hidden';
      selectEl.style.clip = 'rect(0, 0, 0, 0)';
      selectEl.style.border = '0';
      selectEl.style.pointerEvents = 'none';
      selectEl.tabIndex = -1;

      selectEl.addEventListener('invalid', function (e) {
        e.preventDefault();
        openPopover();
        trigger.focus();
        trigger.style.borderColor = '#EF4444';
        trigger.style.boxShadow = '0 0 0 3px rgba(239, 68, 68, 0.18)';
      });
      selectEl.addEventListener('change', function () {
        trigger.style.borderColor = '';
        trigger.style.boxShadow = '';
      });

      selectEl.parentNode.insertBefore(wrap, selectEl.nextSibling);

      function buildOptionNode(opt) {
        var item = document.createElement('div');
        item.className = 'fi-select-option';
        if (opt.selected) item.classList.add('is-selected');
        if (opt.disabled) item.classList.add('is-disabled');
        item.dataset.value = opt.value;

        var itemLabel = document.createElement('span');
        itemLabel.className = 'fi-select-option-label';
        itemLabel.textContent = (opt.text || opt.value || '(Kosong)').trim();
        item.appendChild(itemLabel);

        var checkSvg = document.createElement('span');
        checkSvg.className = 'fi-select-option-check';
        checkSvg.innerHTML = '<svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>';
        item.appendChild(checkSvg);

        item.addEventListener('click', function (e) {
          e.stopPropagation();
          if (opt.disabled) return;

          if (isMultiple) {
            opt.selected = !opt.selected;
            syncFromNative();
            selectEl.dispatchEvent(new Event('change', { bubbles: true }));
            selectEl.dispatchEvent(new Event('input', { bubbles: true }));
          } else {
            selectEl.value = opt.value;
            syncFromNative();
            closePopover();
            selectEl.dispatchEvent(new Event('change', { bubbles: true }));
            selectEl.dispatchEvent(new Event('input', { bubbles: true }));
          }
        });

        return item;
      }

      // Helper function to render options list (mendukung <optgroup> & option.hidden)
      function renderOptions() {
        optionsList.innerHTML = '';
        var visibleOptionCount = 0;

        Array.from(selectEl.children).forEach(function (child) {
          if (child.tagName === 'OPTGROUP') {
            if (child.hidden) return;
            var groupOpts = Array.from(child.children).filter(function (o) {
              return o.tagName === 'OPTION' && !o.hidden;
            });
            if (groupOpts.length === 0) return;

            var groupEl = document.createElement('div');
            groupEl.className = 'fi-select-group-label';
            groupEl.textContent = child.label || '';
            optionsList.appendChild(groupEl);

            groupOpts.forEach(function (opt) {
              var node = buildOptionNode(opt);
              node.dataset.groupLabel = child.label || '';
              optionsList.appendChild(node);
              visibleOptionCount++;
            });
          } else if (child.tagName === 'OPTION') {
            if (child.hidden) return;
            optionsList.appendChild(buildOptionNode(child));
            visibleOptionCount++;
          }
        });

        // Sembunyikan kotak pencarian bila opsi ringkas (<= 7) agar tampil super bersih seperti kartu dropdown modern
        if (isSearchable) {
          var hideSearch = visibleOptionCount <= 7;
          searchBox.style.display = hideSearch ? 'none' : 'flex';
        }
      }

      // Sync trigger display and option checkmarks from native <select>
      function syncFromNative() {
        if (selectEl.disabled) {
          wrap.classList.add('is-disabled');
          trigger.classList.add('is-disabled');
        } else {
          wrap.classList.remove('is-disabled');
          trigger.classList.remove('is-disabled');
        }

        var selectedOpts = Array.from(selectEl.selectedOptions);
        labelWrap.innerHTML = '';

        if (isMultiple) {
          if (selectedOpts.length === 0) {
            var placeholder = document.createElement('span');
            placeholder.className = 'fi-select-placeholder';
            placeholder.textContent = selectEl.getAttribute('data-placeholder') || 'Pilih opsi...';
            labelWrap.appendChild(placeholder);
            clearBtn.style.display = 'none';
          } else {
            var pillsWrap = document.createElement('div');
            pillsWrap.className = 'fi-select-pills-wrap';
            selectedOpts.forEach(function (opt) {
              var pill = document.createElement('span');
              pill.className = 'fi-select-pill';
              pill.textContent = opt.text;

              var removeBtn = document.createElement('button');
              removeBtn.type = 'button';
              removeBtn.className = 'fi-select-pill-remove';
              removeBtn.innerHTML = '&times;';
              removeBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                opt.selected = false;
                syncFromNative();
                selectEl.dispatchEvent(new Event('change', { bubbles: true }));
                selectEl.dispatchEvent(new Event('input', { bubbles: true }));
              });

              pill.appendChild(removeBtn);
              pillsWrap.appendChild(pill);
            });
            labelWrap.appendChild(pillsWrap);
            clearBtn.style.display = 'inline-flex';
          }
        } else {
          var sel = selectEl.selectedIndex >= 0 ? selectEl.options[selectEl.selectedIndex] : null;
          if (sel && sel.value !== '') {
            var valEl = document.createElement('span');
            valEl.className = 'fi-select-single-value';
            valEl.textContent = (sel.text || '').trim();
            labelWrap.appendChild(valEl);
            clearBtn.style.display = (isPerPage || isEmbedded || selectEl.hasAttribute('required')) ? 'none' : 'inline-flex';
          } else {
            var pl = document.createElement('span');
            pl.className = 'fi-select-placeholder';
            pl.textContent = (sel && sel.text) ? sel.text.trim() : (selectEl.getAttribute('data-placeholder') || 'Pilih opsi...');
            labelWrap.appendChild(pl);
            clearBtn.style.display = 'none';
          }
        }

        // Update .is-selected pada opsi hanya jika popover sudah pernah di-render (O(N) dengan Set)
        if (optionsList.childElementCount > 0) {
          var selectedValSet = new Set(selectedOpts.map(function (o) { return o.value; }));
          optionsList.querySelectorAll('.fi-select-option').forEach(function (optItem) {
            optItem.classList.toggle('is-selected', selectedValSet.has(optItem.dataset.value));
          });
        }
      }

      popover.addEventListener('click', function (e) {
        e.stopPropagation();
      });

      function shouldUsePortal() {
        return true;
      }

      function positionPortalPopover() {
        var rect = trigger.getBoundingClientRect();
        var mobile = isMobileDropdownViewport();
        var vpW = window.innerWidth;
        var vpH = window.innerHeight;
        var pad = mobile ? 12 : 10;
        var gap = 8;

        popover.classList.add('is-portal', 'is-open');
        popover.classList.toggle('is-flutter-mobile', mobile);
        popover.classList.remove('is-dropup');

        var minW = isPerPage ? Math.max(rect.width, 84) : Math.max(rect.width, mobile ? 180 : 190);
        var menuW = Math.min(vpW - pad * 2, minW);
        var left = Math.max(pad, Math.min(rect.left, vpW - menuW - pad));
        var spaceBelow = vpH - rect.bottom - pad - gap;
        var spaceAbove = rect.top - pad - gap;
        var openUp = spaceBelow < 180 && spaceAbove > spaceBelow;
        var maxCap = mobile ? Math.min(340, Math.round(vpH * 0.56)) : 320;
        var availH = Math.max(130, Math.min(maxCap, openUp ? spaceAbove : spaceBelow));

        popover.style.left = left + 'px';
        popover.style.right = 'auto';
        popover.style.width = menuW + 'px';
        popover.style.maxHeight = availH + 'px';

        var searchH = (searchBox && searchBox.style.display !== 'none') ? (searchBox.offsetHeight || 44) : 0;
        optionsList.style.maxHeight = Math.max(100, availH - searchH - 8) + 'px';

        var actualH = Math.min(popover.offsetHeight || availH, availH);
        if (openUp) {
          popover.classList.add('is-dropup');
          popover.style.top = Math.max(pad, rect.top - actualH - gap) + 'px';
          popover.style.bottom = 'auto';
        } else {
          popover.style.top = Math.min(vpH - actualH - pad, rect.bottom + gap) + 'px';
          popover.style.bottom = 'auto';
        }

        var selectedItem = optionsList.querySelector('.fi-select-option.is-selected');
        if (selectedItem) {
          requestAnimationFrame(function () {
            var targetScroll = selectedItem.offsetTop - (optionsList.clientHeight / 2) + (selectedItem.offsetHeight / 2);
            optionsList.scrollTop = Math.max(0, targetScroll);
          });
        }
      }

      function openPopover() {
        if (selectEl.disabled) return;
        if (window.closeAllFiSelects) {
          window.closeAllFiSelects(wrap);
        }

        wrap.classList.add('is-open');
        openFiSelectWraps.add(wrap);
        trigger.setAttribute('aria-expanded', 'true');
        renderOptions();
        syncFromNative();
        searchInput.value = '';
        filterOptions('');

        if (shouldUsePortal()) {
          document.body.appendChild(popover);
          var backdrop = getOrCreateFlutterDropdownBackdrop();
          backdrop.classList.add('is-open');
          backdrop.classList.toggle('is-mobile', isMobileDropdownViewport());
          positionPortalPopover();
        } else {
          popover.classList.remove('is-portal', 'is-flutter-mobile', 'is-open');
          popover.style.top = '';
          popover.style.bottom = '';
          popover.style.left = '';
          popover.style.right = '';
          popover.style.width = '';
          popover.style.maxHeight = '';
          optionsList.style.maxHeight = '';
          if (popover.parentNode !== wrap) {
            wrap.appendChild(popover);
          }

          var rect = wrap.getBoundingClientRect();
          var spaceBelow = window.innerHeight - rect.bottom;
          var spaceAbove = rect.top;
          if (spaceBelow < 250 && spaceAbove > 250) {
            popover.classList.add('is-dropup');
          } else {
            popover.classList.remove('is-dropup');
          }
        }

        // Hanya auto-focus search di Desktop agar keyboard HP tidak melonjak
        if (isSearchable && !isMobileDropdownViewport() && searchBox.style.display !== 'none') {
          setTimeout(function () { searchInput.focus(); }, 50);
        }
      }

      function closePopover() {
        wrap.classList.remove('is-open');
        openFiSelectWraps.delete(wrap);
        trigger.setAttribute('aria-expanded', 'false');
        popover.classList.remove('is-open', 'is-portal', 'is-flutter-mobile', 'is-dropup');
        popover.style.top = '';
        popover.style.bottom = '';
        popover.style.left = '';
        popover.style.right = '';
        popover.style.width = '';
        popover.style.maxHeight = '';
        optionsList.style.maxHeight = '';
        if (popover.parentNode !== wrap) {
          wrap.appendChild(popover);
        }
        var anyOpenPortal = document.querySelector('.fi-select-popover.is-portal.is-open');
        var backdrop = document.getElementById('flDropdownBackdrop');
        if (backdrop && !anyOpenPortal) {
          backdrop.classList.remove('is-open', 'is-mobile');
        }
      }

      wrap._fiClosePopover = closePopover;
      wrap._fiReposition = function () {
        if (popover.classList.contains('is-portal') && popover.classList.contains('is-open')) {
          positionPortalPopover();
        }
      };

      function filterOptions(query) {
        var q = (query || '').toLowerCase().trim();
        var count = 0;
        var visibleByGroup = {};

        optionsList.querySelectorAll('.fi-select-option').forEach(function (child) {
          var txt = (child.textContent || '').toLowerCase();
          var show = !q || txt.includes(q);
          child.style.display = show ? '' : 'none';
          if (show) {
            count++;
            if (child.dataset.groupLabel) {
              visibleByGroup[child.dataset.groupLabel] = true;
            }
          }
        });

        optionsList.querySelectorAll('.fi-select-group-label').forEach(function (gl) {
          gl.style.display = visibleByGroup[gl.textContent] ? '' : 'none';
        });

        emptyEl.style.display = count === 0 ? 'block' : 'none';
      }

      // Event handlers
      trigger.addEventListener('click', function (e) {
        if (e.target.closest('.fi-select-clear') || e.target.closest('.fi-select-pill-remove')) return;
        e.stopPropagation();
        if (wrap.classList.contains('is-open')) {
          closePopover();
        } else {
          openPopover();
        }
      });

      trigger.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          if (wrap.classList.contains('is-open')) {
            closePopover();
          } else {
            openPopover();
          }
        } else if (e.key === 'Escape') {
          closePopover();
        }
      });

      clearBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        if (isMultiple) {
          Array.from(selectEl.options).forEach(function (opt) { opt.selected = false; });
        } else {
          selectEl.value = '';
        }
        syncFromNative();
        selectEl.dispatchEvent(new Event('change', { bubbles: true }));
        selectEl.dispatchEvent(new Event('input', { bubbles: true }));
      });

      searchInput.addEventListener('input', function () {
        filterOptions(this.value);
      });

      searchInput.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
          e.stopPropagation();
          closePopover();
        }
      });

      // Sinkron otomatis ketika skrip halaman mengubah selectEl.value / disabled / <option> secara programmatic
      try {
        var proto = Object.getPrototypeOf(selectEl);
        var valDesc = proto ? Object.getOwnPropertyDescriptor(proto, 'value') : null;
        if (valDesc && valDesc.get && valDesc.set) {
          Object.defineProperty(selectEl, 'value', {
            configurable: true,
            get: function () { return valDesc.get.call(this); },
            set: function (v) {
              valDesc.set.call(this, v);
              syncFromNative();
            }
          });
        }
        var disDesc = proto ? Object.getOwnPropertyDescriptor(proto, 'disabled') : null;
        if (disDesc && disDesc.get && disDesc.set) {
          Object.defineProperty(selectEl, 'disabled', {
            configurable: true,
            get: function () { return disDesc.get.call(this); },
            set: function (v) {
              disDesc.set.call(this, v);
              wrap.classList.toggle('is-disabled', !!v);
              trigger.disabled = !!v;
            }
          });
        }
      } catch (err) {}

      // Observasi perubahan daftar <option> / atribut disabled dinamis (mis. filter kelas/mapel berantai)
      if (typeof MutationObserver !== 'undefined') {
        try {
          var optObs = new MutationObserver(function () {
            wrap.classList.toggle('is-disabled', !!selectEl.disabled);
            trigger.disabled = !!selectEl.disabled;
            if (wrap.classList.contains('is-open')) {
              renderOptions();
            }
            syncFromNative();
          });
          optObs.observe(selectEl, { childList: true, attributes: true, attributeFilter: ['disabled'] });
        } catch (err) {}
      }

      if (selectEl.form && !selectEl.form.dataset.fiSelectResetBound) {
        selectEl.form.dataset.fiSelectResetBound = 'true';
        selectEl.form.addEventListener('reset', function () {
          setTimeout(function () {
            selectEl.form.querySelectorAll('select[data-fi-select-enhanced="true"]').forEach(function (s) {
              s.dispatchEvent(new Event('fi-select:sync'));
            });
          }, 0);
        });
      }

      // Synchronize when native select changes programmatically (render opsi secara lazy hanya saat terbuka)
      selectEl.addEventListener('change', function () {
        if (wrap.classList.contains('is-open')) {
          renderOptions();
        }
        syncFromNative();
      });
      selectEl.addEventListener('fi-select:sync', function () {
        if (wrap.classList.contains('is-open')) {
          renderOptions();
        }
        syncFromNative();
      });

      // Initial render: hanya sinkronisasi label trigger ringan; opsi dropdown di-render lazy saat diklik
      syncFromNative();
      if (selectEl.hasAttribute('x-model') || selectEl.hasAttribute('x-model.number')) {
        setTimeout(function () {
          if (wrap.classList.contains('is-open')) {
            renderOptions();
          }
          syncFromNative();
        }, 120);
      }
    });

    // Global click outside, Escape, & viewport resize listeners
    if (!window._fiSelectGlobalClickBound) {
      window._fiSelectGlobalClickBound = true;
      window._fiLastViewportWidth = window.innerWidth;
      document.addEventListener('click', function (e) {
        if (!e.target.closest('.fi-select-wrap') && !e.target.closest('.fi-select-popover')) {
          if (window.closeAllFiSelects) window.closeAllFiSelects();
        }
      });
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
          if (window.closeAllFiSelects) window.closeAllFiSelects();
        }
      });
      window.addEventListener('resize', function () {
        var widthChanged = Math.abs(window.innerWidth - (window._fiLastViewportWidth || window.innerWidth)) > 20;
        window._fiLastViewportWidth = window.innerWidth;
        var activeIsSearch = document.activeElement && document.activeElement.classList && document.activeElement.classList.contains('fi-select-search-input');

        if (activeIsSearch && !widthChanged) {
          // Keyboard virtual HP muncul: posisikan ulang menu di ruang tersisa tanpa menutup dropdown
          document.querySelectorAll('.fi-select-wrap.is-open').forEach(function (w) {
            if (typeof w._fiReposition === 'function') w._fiReposition();
          });
          return;
        }

        if (widthChanged) {
          if (window.closeAllFiSelects) window.closeAllFiSelects();
          initFilamentSelects();
        }
      });

      // Reposisi popover portal saat halaman/kontainer di-scroll — O(1) idle saat tidak ada dropdown terbuka
      var fiSelectScrollRaf = 0;
      window.addEventListener('scroll', function (ev) {
        if (openFiSelectWraps.size === 0) return;
        if (ev.target && ev.target.closest && ev.target.closest('.fi-select-popover')) return;
        if (fiSelectScrollRaf) return;
        fiSelectScrollRaf = requestAnimationFrame(function () {
          fiSelectScrollRaf = 0;
          openFiSelectWraps.forEach(function (w) {
            if (typeof w._fiReposition === 'function') w._fiReposition();
          });
        });
      }, true);

      // Amati elemen <select> yang ditambahkan secara dinamis oleh skrip halaman (modal, baris dinamis, AJAX)
      if (typeof MutationObserver !== 'undefined' && document.body) {
        var fiSelectMutTimer = null;
        var fiSelectObserver = new MutationObserver(function (mutations) {
          var foundNewSelect = false;
          for (var m = 0; m < mutations.length; m++) {
            var added = mutations[m].addedNodes;
            for (var n = 0; n < added.length; n++) {
              var node = added[n];
              if (node && node.nodeType === 1) {
                if (
                  (node.classList && (node.classList.contains('swal2-container') || node.classList.contains('swal2-popup') || node.classList.contains('swal2-select'))) ||
                  (node.closest && node.closest('.swal2-container, .swal2-popup'))
                ) {
                  continue;
                }
                if (node.tagName === 'SELECT') {
                  if (!isExcludedFilamentSelect(node)) {
                    foundNewSelect = true;
                    break;
                  }
                } else if (node.querySelectorAll) {
                  var nestedSelects = node.querySelectorAll('select:not([data-fi-select-enhanced]):not(.no-fi-select):not(.swal2-select)');
                  for (var s = 0; s < nestedSelects.length; s++) {
                    if (!isExcludedFilamentSelect(nestedSelects[s])) {
                      foundNewSelect = true;
                      break;
                    }
                  }
                  if (foundNewSelect) break;
                }
              }
            }
            if (foundNewSelect) break;
          }
          if (foundNewSelect) {
            clearTimeout(fiSelectMutTimer);
            fiSelectMutTimer = setTimeout(initFilamentSelects, 50);
          }
        });
        fiSelectObserver.observe(document.body, { childList: true, subtree: true });
      }
    }
  }

  window.closeAllFiSelects = function (exceptWrap) {
    document.querySelectorAll('.fi-select-wrap.is-open').forEach(function (w) {
      if (exceptWrap && w === exceptWrap) return;
      if (typeof w._fiClosePopover === 'function') {
        w._fiClosePopover();
      } else {
        w.classList.remove('is-open');
      }
    });
    if (!exceptWrap) {
      var backdrop = document.getElementById('flDropdownBackdrop');
      if (backdrop) backdrop.classList.remove('is-open', 'is-mobile');
    }
  };

  window.initFilamentSelects = initFilamentSelects;
  initFilamentSelects();

  // =========================================================================
  // AUTO-NORMALISASI KAPITALISASI TEKS SAAT INPUT SELESAI DIKETIK (BLUR)
  // - Nama / Judul / Entitas -> Title Case cerdas (pertahankan akronim/gelar/Romawi/apostrof)
  // - Deskripsi / Catatan / Textarea -> Sentence Case cerdas (awal kalimat kapital)
  // =========================================================================
  (function initGlobalTextAutoCase() {
    var PROTECTED_TITLE = {
      smp: 'SMP', sma: 'SMA', smk: 'SMK', sd: 'SD', sdit: 'SDIT', it: 'IT', ra: 'RA', tk: 'TK', mi: 'MI', min: 'MIN',
      mts: 'MTs', mtsn: 'MTsN', ma: 'MA', man: 'MAN', sdn: 'SDN', smpn: 'SMPN', sman: 'SMAN', smkn: 'SMKN',
      paud: 'PAUD', tpq: 'TPQ', tpa: 'TPA', ipa: 'IPA', ips: 'IPS', pai: 'PAI',
      pjok: 'PJOK', ppkn: 'PPKn', pkn: 'PKn', tik: 'TIK', bk: 'BK', osis: 'OSIS', pmr: 'PMR', pks: 'PKS',
      lkbb: 'LKBB', pbb: 'PBB', mtq: 'MTQ', bta: 'BTA', btq: 'BTQ', spmb: 'SPMB', psb: 'PSB', ppdb: 'PPDB',
      nis: 'NIS', nisn: 'NISN', nik: 'NIK', nip: 'NIP', kip: 'KIP', kk: 'KK', ktp: 'KTP', rt: 'RT', rw: 'RW',
      wib: 'WIB', wita: 'WITA', wit: 'WIT', rfid: 'RFID', nfc: 'NFC', usb: 'USB', esp32: 'ESP32', qr: 'QR', pdf: 'PDF',
      pns: 'PNS', asn: 'ASN', tni: 'TNI', polri: 'POLRI', bumn: 'BUMN', nkri: 'NKRI', ri: 'RI', uud: 'UUD',
      wni: 'WNI', wna: 'WNA', qs: 'QS', hr: 'HR', swt: 'SWT', saw: 'SAW', cbt: 'CBT', ljk: 'LJK',
      pts: 'PTS', pas: 'PAS', pat: 'PAT', uas: 'UAS', uts: 'UTS', anbk: 'ANBK', akm: 'AKM',
      i: 'I', ii: 'II', iii: 'III', iv: 'IV', v: 'V', vi: 'VI', vii: 'VII', viii: 'VIII', ix: 'IX', x: 'X', xi: 'XI', xii: 'XII'
    };

    var DEGREES = {
      's.pd': 'S.Pd', 's.pd.i': 'S.Pd.I', 's.pdi': 'S.Pd.I', 'm.pd': 'M.Pd', 'm.pd.i': 'M.Pd.I',
      's.ag': 'S.Ag', 'm.ag': 'M.Ag', 's.kom': 'S.Kom', 'm.kom': 'M.Kom', 's.e': 'S.E', 's.h': 'S.H',
      'm.h': 'M.H', 's.si': 'S.Si', 'm.si': 'M.Si', 's.t': 'S.T', 'm.t': 'M.T', 's.sos': 'S.Sos',
      's.psi': 'S.Psi', 's.km': 'S.KM', 's.farm': 'S.Farm', 's.kep': 'S.Kep', 's.ak': 'S.Ak',
      'm.m': 'M.M', 'm.a': 'M.A', 'b.a': 'B.A', 'a.md': 'A.Md', 'ph.d': 'Ph.D',
      dr: 'Dr', drs: 'Drs', dra: 'Dra', prof: 'Prof', kh: 'KH', 'k.h': 'K.H', hj: 'Hj', lc: 'Lc', gr: 'Gr', apt: 'Apt'
    };

    var SENTENCE_PROTECTED = {
      smp: 'SMP', sma: 'SMA', smk: 'SMK', sdit: 'SDIT', mts: 'MTs', paud: 'PAUD', tpq: 'TPQ', tpa: 'TPA',
      ipa: 'IPA', ips: 'IPS', pai: 'PAI', pjok: 'PJOK', ppkn: 'PPKn', pkn: 'PKn', tik: 'TIK', osis: 'OSIS',
      pmr: 'PMR', pks: 'PKS', lkbb: 'LKBB', pbb: 'PBB', mtq: 'MTQ', bta: 'BTA', btq: 'BTQ', spmb: 'SPMB',
      psb: 'PSB', ppdb: 'PPDB', nis: 'NIS', nisn: 'NISN', nik: 'NIK', nip: 'NIP', kip: 'KIP', ktp: 'KTP',
      wib: 'WIB', rfid: 'RFID', nfc: 'NFC', esp32: 'ESP32', pdf: 'PDF', nkri: 'NKRI', uud: 'UUD',
      pns: 'PNS', asn: 'ASN', tni: 'TNI', polri: 'POLRI', bumn: 'BUMN', swt: 'SWT', saw: 'SAW',
      allah: 'Allah', "al-qur'an": "Al-Qur'an", 'al-quran': 'Al-Quran', "qur'an": "Qur'an",
      'al-hadist': 'Al-Hadist', 'al-hadits': 'Al-Hadits', 'al-muttaqin': 'Al-Muttaqin',
      indonesia: 'Indonesia', madiun: 'Madiun', microsoft: 'Microsoft', word: 'Word', excel: 'Excel', powerpoint: 'PowerPoint'
    };

    var NON_END_ABBR = ['dll','dsb','dst','dkk','no','hal','tgl','dr','drs','dra','prof','h','hj','kh','k','jl','jln','kab','kec','kel','ds','s.d','qs','hr'];

    function ucfirstLower(w) {
      var l = w.toLowerCase();
      return l ? l.charAt(0).toUpperCase() + l.slice(1) : '';
    }

    function formatTitleToken(tok) {
      if (!tok) return '';
      var m = tok.match(/^([(\["'“‘]*)(.+?)([)\],"'”’!?;:]*)$/);
      if (!m) return tok;
      var prefix = m[1], core = m[2], suffix = m[3];
      var trailingDot = core.endsWith('.') ? '.' : '';
      var coreNoDot = trailingDot ? core.slice(0, -1) : core;
      var lowerCore = core.toLowerCase();
      var lowerNoDot = coreNoDot.toLowerCase();

      if (DEGREES[lowerCore]) return prefix + DEGREES[lowerCore] + suffix;
      if (lowerNoDot && DEGREES[lowerNoDot]) return prefix + DEGREES[lowerNoDot] + trailingDot + suffix;
      if (PROTECTED_TITLE[lowerNoDot]) return prefix + PROTECTED_TITLE[lowerNoDot] + trailingDot + suffix;
      if (/^(?=.*\d)(?=.*[a-z])[a-z0-9]+$/i.test(coreNoDot)) return prefix + coreNoDot.toUpperCase() + trailingDot + suffix;
      if (coreNoDot.indexOf('/') !== -1) {
        return prefix + coreNoDot.split('/').map(formatTitleToken).join('/') + trailingDot + suffix;
      }
      if (coreNoDot.indexOf('-') !== -1) {
        return prefix + coreNoDot.split('-').map(formatTitleToken).join('-') + trailingDot + suffix;
      }
      if (/['’]/.test(coreNoDot)) {
        var q = coreNoDot.indexOf('’') !== -1 ? '’' : "'";
        var doneFirst = false;
        var parts = coreNoDot.split(/['’]/).map(function (p) {
          if (!p) return '';
          if (!doneFirst) { doneFirst = true; return ucfirstLower(p); }
          return p.toLowerCase();
        });
        return prefix + parts.join(q) + trailingDot + suffix;
      }
      return prefix + ucfirstLower(coreNoDot) + trailingDot + suffix;
    }

    function titleCase(str) {
      if (typeof str !== 'string') return str;
      var trimmed = str.replace(/\r\n?/g, '\n').replace(/[ \t]+/g, ' ').trim();
      if (!trimmed || trimmed === '-') return trimmed;
      return trimmed.split('\n').map(function (line) {
        var l = line.replace(/\s+/g, ' ').trim();
        return l ? l.split(' ').map(formatTitleToken).join(' ') : '';
      }).join('\n');
    }

    function sentenceCase(str) {
      if (typeof str !== 'string') return str;
      var text = str.replace(/\r\n?/g, '\n').split('\n').map(function (l) {
        return l.replace(/[ \t]+/g, ' ').trim();
      }).join('\n').trim();
      if (!text || text === '-') return text;

      var letters = text.match(/[A-Za-zÀ-ÖØ-öø-ÿ]/g) || [];
      if (!letters.length) return text;
      var uppers = letters.filter(function (c) { return c === c.toUpperCase() && c !== c.toLowerCase(); }).length;
      var isAllCaps = letters.length >= 4 && (uppers / letters.length) >= 0.8;

      var words = text.match(/\b[A-Za-zÀ-ÖØ-öø-ÿ]{2,}\b/g) || [];
      var titleWords = words.filter(function (w) {
        return w.charAt(0) === w.charAt(0).toUpperCase() && w.slice(1) === w.slice(1).toLowerCase();
      }).length;
      var isForcedTitle = !isAllCaps && words.length >= 4 && (titleWords / words.length) >= 0.75;

      if (isAllCaps || isForcedTitle) {
        text = text.toLowerCase();
      }

      text = text.split('\n').map(function (line) {
        if (!line) return '';
        line = line.replace(/^([\s\-\*•\d\.\)\(]*)([a-zà-öø-ÿ])/, function (_, a, b) {
          return a + b.toUpperCase();
        });
        line = line.replace(/(\b[A-Za-zÀ-ÖØ-öø-ÿ\.]+)?([.!?])(\s+)([(\["'“‘]*)([a-zà-öø-ÿ])/g, function (full, prev, p, sp, openQ, ch) {
          var prevClean = (prev || '').replace(/\.$/, '').toLowerCase();
          if (p === '.' && prevClean && NON_END_ABBR.indexOf(prevClean) !== -1) return full;
          return (prev || '') + p + sp + openQ + ch.toUpperCase();
        });
        return line;
      }).join('\n');

      text = text
        .replace(/\bsd\s+it\b/gi, 'SD IT')
        .replace(/\bal\s+muttaqin\b/gi, 'Al Muttaqin')
        .replace(/\bal\s+qur'an\b/gi, "Al Qur'an")
        .replace(/\bal\s+quran\b/gi, 'Al Quran')
        .replace(/\bbahasa\s+indonesia\b/gi, 'Bahasa Indonesia')
        .replace(/\bbahasa\s+inggris\b/gi, 'Bahasa Inggris')
        .replace(/\bbahasa\s+arab\b/gi, 'Bahasa Arab')
        .replace(/\bbahasa\s+jawa\b/gi, 'Bahasa Jawa')
        .replace(/\bkota\s+madiun\b/gi, 'Kota Madiun')
        .replace(/\bjawa\s+timur\b/gi, 'Jawa Timur');

      text = text.replace(/(?<![A-Za-z0-9À-ÖØ-öø-ÿ])([A-Za-z0-9À-ÖØ-öø-ÿ\-']+)(?![A-Za-z0-9À-ÖØ-öø-ÿ])/g, function (tok) {
        return SENTENCE_PROTECTED[tok.toLowerCase()] || tok;
      });

      return text;
    }

    window.AlMuttaqinText = { titleCase: titleCase, sentenceCase: sentenceCase };

    var EXCLUDE_RE = /(search|cari|filter|username|email|password|kode|code|nis|nisn|nik|nip|nuptk|npsn|rfid|uid|token|slug|url|website|device|ip_|hp|telp|telepon|whatsapp|wa_|pertanyaan|opsi_|jawaban|pedoman|tahun|kunci|jam_|waktu)/i;
    var TITLE_RE = /(^name$|nama|alamat|wali_kamar|jabatan|tempat|pamong|penulis|penerbit|judul|kamar|mata_pelajaran|ekskul|peran|ruang|pengawas|pekerjaan|kelurahan|kecamatan|kab_kota|provinsi|daerah|desa|kelompok|agama|jurusan|sesi|gelombang)/i;
    var SENTENCE_RE = /(deskripsi|catatan|keterangan|pelanggaran|sakit|alergi|penyakit|keahlian|peraturan)/i;

    function detectMode(el) {
      if (!el || el.readOnly || el.disabled || el.hasAttribute('data-no-autocase')) return null;
      var explicit = el.getAttribute('data-text-case');
      if (explicit === 'title' || explicit === 'sentence') return explicit;
      if (explicit === 'none') return null;

      var tag = el.tagName;
      if (tag !== 'INPUT' && tag !== 'TEXTAREA') return null;
      if (tag === 'INPUT' && (el.type || 'text').toLowerCase() !== 'text') return null;

      // Lewati form GET (pencarian & filter)
      if (el.form && (el.form.method || '').toLowerCase() === 'get') return null;

      var key = ((el.name || '') + ' ' + (el.id || '')).trim();
      if (key && EXCLUDE_RE.test(key)) return null;

      if (tag === 'TEXTAREA') return 'sentence';
      if (key && SENTENCE_RE.test(key)) return 'sentence';
      if (key && TITLE_RE.test(key)) return 'title';
      return null;
    }

    document.addEventListener('blur', function (e) {
      var el = e.target;
      var mode = detectMode(el);
      if (!mode || !el.value) return;
      var formatted = mode === 'title' ? titleCase(el.value) : sentenceCase(el.value);
      if (formatted !== el.value) {
        el.value = formatted;
        el.dispatchEvent(new Event('input', { bubbles: true }));
      }
    }, true);
  })();

  // =========================================================================
  // GLOBAL SERVER-SIDE PER-PAGE DROPDOWN HANDLER (10, 25, 50, Semua)
  // =========================================================================
  (function initGlobalServerPerPage() {
    document.addEventListener('change', function (e) {
      var sel = e.target && e.target.closest ? e.target.closest('.js-server-perpage-select') : null;
      if (!sel) return;
      var val = (sel.value || '10').trim();
      var pageName = sel.getAttribute('data-page-name') || 'page';
      try {
        var url = new URL(window.location.href);
        url.searchParams.set('per_page', val);
        url.searchParams.delete(pageName);
        window.location.href = url.toString();
      } catch (err) {
        window.location.search = '?per_page=' + encodeURIComponent(val);
      }
    });

    // Pertahankan ?per_page=... saat pengguna memakai form filter/pencarian GET
    function syncPerPageIntoGetForms() {
      try {
        var curUrl = new URL(window.location.href);
        var activePerPage = curUrl.searchParams.get('per_page');
        if (!activePerPage) return;
        var root = document.querySelector('main.app-content') || document.body;
        root.querySelectorAll('form').forEach(function (form) {
          var method = (form.getAttribute('method') || 'GET').toUpperCase();
          if (method !== 'GET') return;
          var existing = form.querySelector('input[name="per_page"], select[name="per_page"]');
          if (existing) return;
          var hidden = document.createElement('input');
          hidden.type = 'hidden';
          hidden.name = 'per_page';
          hidden.value = activePerPage;
          form.appendChild(hidden);
        });
      } catch (err) {}
    }

    syncPerPageIntoGetForms();
  })();
});
