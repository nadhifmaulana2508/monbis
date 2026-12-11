(() => {
  'use strict';

  const BREAKPOINT = 768;
  const SVG_NS = 'http://www.w3.org/2000/svg';
  const iconPaths = {
    layout: ['M3 3h8v8H3z','M13 3h8v5h-8z','M13 10h8v11h-8z','M3 13h8v8H3z'],
    chart: ['M3 3v18h18','M8 16v-4','M13 16V8','M18 16v-7'],
    briefcase: ['M3 7h18v13H3z','M8 7V4h8v3','M3 12h18','M10 12v2h4v-2'],
    target: ['M12 2a10 10 0 1 0 10 10','M12 7a5 5 0 1 0 5 5','M12 12h.01','M19 5l-7 7'],
    calculator: ['M5 3h14v18H5z','M8 7h8','M8 11h.01','M12 11h.01','M16 11h.01','M8 15h.01','M12 15h.01','M16 15h.01','M8 19h.01','M12 19h.01','M16 19h.01'],
    archive: ['M3 4h18v5H3z','M5 9v11h14V9','M10 13h4'],
    file: ['M14 2H6v20h12V8z','M14 2v6h6','M9 13h6','M9 17h6'],
    smartphone: ['M6 2h12v20H6z','M11 18h2'],
    users: ['M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2','M10 11a4 4 0 1 0 0-8','M20 21v-2a4 4 0 0 0-3-3.87','M16 3.13a4 4 0 0 1 0 7.75'],
    arrows: ['M17 3l4 4-4 4','M3 7h18','M7 21l-4-4 4-4','M21 17H3'],
    route: ['M4 19a2 2 0 1 0 0-4 2 2 0 0 0 0 4','M20 7a2 2 0 1 0 0-4 2 2 0 0 0 0 4','M6 17h4a4 4 0 0 0 4-4V7a4 4 0 0 1 4-4'],
    calendar: ['M4 5h16v16H4z','M8 3v4','M16 3v4','M4 10h16','M8 14h.01','M12 14h.01','M16 14h.01','M8 17h.01','M12 17h.01'],
    timer: ['M12 8v5l3 2','M9 2h6','M12 4a9 9 0 1 0 9 9','M19 5l2 2'],
    percent: ['M19 5 5 19','M7 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4','M19 20a2 2 0 1 0 0-4 2 2 0 0 0 0 4'],
    activity: ['M3 12h4l3-8 4 16 3-8h4'],
    layers: ['m12 2 9 5-9 5-9-5 9-5Z','m3 12 9 5 9-5','m3 17 9 5 9-5'],
    clipboard: ['M9 4h6l1 2h3v16H5V6h3z','M9 4V2h6v2','M9 11h6','M9 15h6','M9 19h3'],
    fileChart: ['M14 2H6v20h12V8z','M14 2v6h6','M9 17v-3','M12 17v-6','M15 17v-5'],
    rotate: ['M3 12a9 9 0 1 0 3-6.7L3 8','M3 3v5h5'],
    pin: ['M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z','M12 10h.01'],
    landmark: ['m3 10 9-7 9 7','M5 10v10','M9 10v10','M15 10v10','M19 10v10','M3 21h18','M2 10h20'],
    scale: ['m16 3 5 5-5 5','M21 8H9a6 6 0 0 0 0 12h3','M7 8l-4 7h8L7 8z'],
    files: ['M14 2H6v16h12V6z','M14 2v4h4','M8 10h6','M8 13h6','M10 22h10V8'],
    presentation: ['M3 4h18v12H3z','M12 16v5','M8 21h8','M7 9h4','M7 12h10'],
    creditCard: ['M3 5h18v14H3z','M3 10h18','M7 15h4'],
    wallet: ['M4 5h16v15H4z','M4 8h16','M15 14h2'],
    scan: ['M4 8V4h4','M16 4h4v4','M20 16v4h-4','M8 20H4v-4','M4 12h16'],
    sliders: ['M4 6h16','M4 12h16','M4 18h16','M8 6a2 2 0 1 0 0 .01','M15 12a2 2 0 1 0 0 .01','M10 18a2 2 0 1 0 0 .01'],
    gauge: ['M3 19a9 9 0 1 1 18 0','M12 13l4-4','M7 19h.01','M12 19h.01','M17 19h.01'],
    zap: ['m13 2-3 9h7l-6 11 2-9H6l7-11z'],
    award: ['M12 15a6 6 0 1 0 0-12 6 6 0 0 0 0 12z','m8 14-1 8 5-3 5 3-1-8'],
    palette: ['M12 3a9 9 0 1 0 0 18h1a2 2 0 0 0 1-3.7 1.5 1.5 0 0 1 1-2.8h2a4 4 0 0 0 4-4.5A9 9 0 0 0 12 3Z','M7.5 10h.01','M11 7h.01','M16 8h.01'],
    shield: ['M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z','m9 12 2 2 4-4'],
    list: ['M9 6h12','M9 12h12','M9 18h12','m3 6 1 1 2-2','m3 12 1 1 2-2','m3 18 1 1 2-2'],
    search: ['M11 19a8 8 0 1 0 0-16 8 8 0 0 0 0 16Z','m21 21-4.3-4.3'],
    fileEdit: ['M14 2H6v20h12V8z','M14 2v6h6','M9 14h3','m14 17 5-5 2 2-5 5-3 1z'],
    database: ['M4 5c0-1.1 3.6-2 8-2s8 .9 8 2-3.6 2-8 2-8-.9-8-2Z','M4 5v14c0 1.1 3.6 2 8 2s8-.9 8-2V5','M4 12c0 1.1 3.6 2 8 2s8-.9 8-2'],
    trending: ['M3 17 9 11l4 4 8-8','M15 7h6v6'],
    userPlus: ['M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2','M10 11a4 4 0 1 0 0-8','M19 8v6','M16 11h6'],
    fileCheck: ['M14 2H6v20h12V8z','M14 2v6h6','M9 14l2 2 4-4'],
    settings: ['M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z','M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1-1.7 2.9-.2-.1a1.7 1.7 0 0 0-1.9.3l-.1.1h-3.4l-.1-.2a1.7 1.7 0 0 0-1.5-1h-.2l-2.9-1.7.1-.2a1.7 1.7 0 0 0-.3-1.9l-.1-.1v-3.4l.2-.1a1.7 1.7 0 0 0 1-1.5v-.2l1.7-2.9.2.1a1.7 1.7 0 0 0 1.9-.3l.1-.1h3.4l.1.2a1.7 1.7 0 0 0 1.5 1h.2l2.9 1.7-.1.2a1.7 1.7 0 0 0 .3 1.9l.1.1v3.4Z']
  };
  const parentIcons = {
    Pemasaran: 'briefcase',
    Monitoring: 'target',
    Kalkulator: 'calculator',
    Collection: 'archive',
    Laporan: 'file',
    'Layanan Digital': 'smartphone',
    'Dev Report': 'chart',
    'Input RBB': 'fileChart',
    'KPI Bisnis': 'gauge',
    Admin: 'sliders'
  };
  const routeIcons = {
    dashboard:'layout', realisasi_kredit_growth:'chart', realisasi_ao:'users', realisasi_rbb:'trending',
    migrasi_bucket_sc:'arrows', recom_pipelane:'route', jatuh_tempo:'calendar',
    search_debitur:'search', mob:'calendar', otp_baru:'timer', rekap_rr:'percent', potensi_npl:'target', flow_par:'activity', otp_bucket_fe:'layers',
    proyeksi_rr:'chart', komitmen_rekap:'clipboard', komitmen_kalkulator:'calculator',
    npl:'chart', migrasi_kolek:'arrows', actual_kredit:'fileChart', migrasi_bucket:'arrows', recovery_npl:'rotate', npl_25_besar:'chart', recovery_ph:'archive', maping_ao_remedial:'pin',
    lapkeu_kantor:'landmark', lap_neraca:'scale', lap_laba_rugi:'chart', rekap_lapkeu:'files', rbb_vs_realisasi:'trending', ikhtisar:'file', paparan_rbb_realisasi:'presentation', aging_kredit:'timer',
    layanan_digital:'smartphone', va:'creditCard', branchless:'wallet', qris_merchant:'scan',
    report_npl:'chart', report_recovery_npl:'rotate', report_mutasi_kredit:'arrows', report_potensi_npl:'target', report_flowpar:'activity', rbb_produksi_kredit:'chart', report_realisasi_ao:'users', report_otp:'timer', pipelane_monitoring_kredit:'route', prospek:'userPlus', gambaran_kredit_cabang:'landmark',
    input_rbb:'fileChart', input_rbb_aba:'fileEdit', setting_kpi_jabatan:'sliders', hitung_kpi_ao:'gauge', generate_kpi_ao:'zap', rekap_kpi_ao:'clipboard', raport_cabang:'award',
    event_theme_admin:'palette', setting_rbac:'shield', audit_log:'list',
    'input_rbb_detail:kredit':'fileCheck', 'input_rbb_detail:damas':'database', 'input_rbb_detail:pendapatan':'trending', 'input_rbb_detail:beban':'chart'
  };

  const makeIcon = (name) => {
    const svg = document.createElementNS(SVG_NS, 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('fill', 'none');
    svg.setAttribute('stroke', 'currentColor');
    svg.setAttribute('stroke-width', '1.8');
    svg.setAttribute('stroke-linecap', 'round');
    svg.setAttribute('stroke-linejoin', 'round');
    svg.setAttribute('aria-hidden', 'true');
    svg.classList.add('sidebar-menu-icon');
    (iconPaths[name] || iconPaths.file).forEach((d) => {
      const path = document.createElementNS(SVG_NS, 'path');
      path.setAttribute('d', d);
      svg.append(path);
    });
    return svg;
  };

  const routeIcon = (link) => {
    const url = new URL(link.href, window.location.href);
    const page = url.pathname.replace(/\/+$/, '').split('/').pop().replace(/\.php$/i, '');
    const key = page === 'input_rbb_detail' ? `${page}:${url.searchParams.get('bagian') || ''}` : page;
    return routeIcons[key] || 'file';
  };

  const enhanceIcons = (nav) => {
    nav.querySelectorAll(':scope > a[href]').forEach((link) => {
      const existingIcon = link.querySelector(':scope > svg');
      if (existingIcon) existingIcon.replaceWith(makeIcon(routeIcon(link)));
      link.title = link.textContent.trim();
    });

    nav.querySelectorAll(':scope > .accordion-group').forEach((group) => {
      const button = group.querySelector(':scope > .accordion-btn');
      const label = button?.querySelector('span')?.textContent.trim() || '';
      const oldIcon = button?.querySelector(':scope > div > svg');
      if (button && label) button.title = label;
      if (oldIcon) oldIcon.replaceWith(makeIcon(parentIcons[label] || 'file'));

      group.querySelectorAll(':scope > .accordion-content > a[href]').forEach((link) => {
        const labelText = link.textContent.trim();
        const labelNode = document.createElement('span');
        labelNode.className = 'sidebar-submenu-label';
        labelNode.textContent = labelText;
        link.replaceChildren(makeIcon(routeIcon(link)), labelNode);
      });
    });
  };

  const initSidebar = () => {
    const sidebar = document.getElementById('sidebar');
    const nav = sidebar?.querySelector('nav');
    if (!sidebar || !nav || sidebar.dataset.sidebarReady === '1') return;

    sidebar.dataset.sidebarReady = '1';
    enhanceIcons(nav);
    const shell = sidebar.closest('.monbis-app-shell');
    const overlay = document.getElementById('sidebarOverlay');
    const toggleButtons = [...document.querySelectorAll('[data-sidebar-toggle-control]')];
    const groups = [...nav.querySelectorAll(':scope > .accordion-group')];
    const parts = (group) => ({
      button: group?.querySelector(':scope > .accordion-btn'),
      content: group?.querySelector(':scope > .accordion-content')
    });
    const isDesktop = () => window.innerWidth >= BREAKPOINT;

    let expanded = false;
    let desktopMode = isDesktop();
    let openGroup = null;
    const groupScrollPositions = new WeakMap();

    const syncToggleControl = (open) => {
      const label = open ? 'Tutup sidebar' : 'Buka sidebar';
      toggleButtons.forEach((button) => {
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
        button.setAttribute('aria-label', label);
        button.setAttribute('title', label);
        button.querySelector('[data-sidebar-toggle-icon="closed"]')?.classList.toggle('hidden', open);
        button.querySelector('[data-sidebar-toggle-icon="open"]')?.classList.toggle('hidden', !open);
      });
    };

    const setExpanded = (value) => {
      const next = Boolean(value) && isDesktop();
      if (next === expanded) {
        syncToggleControl(expanded);
        return;
      }
      expanded = next;
      sidebar.classList.toggle('is-expanded', expanded);
      sidebar.dataset.sidebarState = expanded ? 'open' : 'closed';
      shell?.classList.toggle('sidebar-expanded', expanded);
      syncToggleControl(expanded);
    };

    const setGroupState = (group, open) => {
      const {button, content} = parts(group);
      if (!button || !content) return;
      content.classList.toggle('hidden', !open);
      button.classList.toggle('is-open', open);
      button.setAttribute('aria-expanded', open ? 'true' : 'false');
      button.querySelector('.caret')?.classList.toggle('rotate-180', open);
      if (open) openGroup = group;
      else if (openGroup === group) openGroup = null;
    };

    const revealOpenGroup = (group, behavior = 'smooth') => {
      const {content} = parts(group);
      if (!content || content.classList.contains('hidden')) return;

      window.requestAnimationFrame(() => {
        const navRect = nav.getBoundingClientRect();
        const groupRect = group.getBoundingClientRect();
        const contentRect = content.getBoundingClientRect();
        const visibleTop = navRect.top + 12;
        const visibleBottom = navRect.bottom - 12;
        const groupTop = Math.min(groupRect.top, contentRect.top);
        const groupBottom = Math.max(groupRect.bottom, contentRect.bottom);
        const groupCenter = (groupTop + groupBottom) / 2;
        const navCenter = (visibleTop + visibleBottom) / 2;
        let offset = 0;

        if (groupBottom > visibleBottom) {
          offset = groupBottom - visibleBottom;
        } else if (groupTop < visibleTop) {
          offset = groupTop - visibleTop;
        } else if (Math.abs(groupCenter - navCenter) > 28) {
          offset = groupCenter - navCenter;
        }

        if (Math.abs(offset) > 1) {
          nav.scrollBy({top: offset, behavior});
        }
      });
    };

    const restoreGroupScroll = (group) => {
      if (!groupScrollPositions.has(group)) return;
      const scrollTop = groupScrollPositions.get(group);
      nav.scrollTo({top: scrollTop, behavior:'smooth'});
      groupScrollPositions.delete(group);
    };

    const closeOpenGroup = (except = null) => {
      if (openGroup && openGroup !== except) setGroupState(openGroup, false);
    };

    groups.forEach((group, index) => {
      const {button, content} = parts(group);
      if (!button || !content) return;
      const contentId = content.id || `sidebar-menu-${index}`;
      content.id = contentId;
      button.type = 'button';
      button.setAttribute('aria-expanded', 'false');
      button.setAttribute('aria-controls', contentId);
    });

    const normalizePage = (value) => {
      try {
        const url = new URL(value, window.location.href);
        const path = url.pathname.replace(/\/+$/, '');
        return path.split('/').pop() || 'dashboard';
      } catch (error) {
        return String(value || '').split('?')[0].replace(/^\.?\//, '').replace(/\/+$/, '');
      }
    };

    const currentPage = normalizePage(window.location.href);
    let activeLink = null;
    nav.querySelectorAll('a[href]').forEach((link) => {
      const active = normalizePage(link.href) === currentPage;
      link.classList.toggle('is-active', active);
      if (!active) link.classList.remove('bg-blue-50', 'text-blue-600');
      if (active && !activeLink) activeLink = link;
    });

    const activeGroup = activeLink?.closest('.accordion-group');
    if (activeGroup) {
      activeGroup.querySelector(':scope > .accordion-btn')?.classList.add('is-active');
      setGroupState(activeGroup, true);
      revealOpenGroup(activeGroup, 'auto');
    }

    const openMobile = () => {
      if (isDesktop()) return;
      sidebar.classList.remove('-translate-x-full');
      overlay?.classList.remove('hidden');
      document.body.classList.add('sidebar-mobile-open');
      syncToggleControl(true);
    };

    const closeMobile = (force = false) => {
      if (isDesktop() && !force) return;
      sidebar.classList.add('-translate-x-full');
      overlay?.classList.add('hidden');
      document.body.classList.remove('sidebar-mobile-open');
      syncToggleControl(false);
    };

    const toggleSidebar = () => {
      if (isDesktop()) {
        setExpanded(!expanded);
        return;
      }
      if (sidebar.classList.contains('-translate-x-full')) openMobile();
      else closeMobile();
    };

    nav.addEventListener('click', (event) => {
      const button = event.target.closest('.accordion-btn');
      if (!button || !nav.contains(button)) return;
      const group = groups.find((item) => parts(item).button === button);
      if (!group) return;
      event.preventDefault();
      event.stopPropagation();
      if (isDesktop() && !expanded) setExpanded(true);
      const content = parts(group).content;
      const isOpen = Boolean(content && !content.classList.contains('hidden'));
      if (isOpen) {
        setGroupState(group, false);
        restoreGroupScroll(group);
      }
      else {
        groupScrollPositions.set(group, nav.scrollTop);
        closeOpenGroup(group);
        setGroupState(group, true);
        revealOpenGroup(group);
      }
    });

    nav.addEventListener('click', (event) => {
      if (event.target.closest('a[href]') && !isDesktop()) closeMobile();
    });

    sidebar.addEventListener('focusin', () => {
      if (isDesktop() && !expanded) setExpanded(true);
    });
    toggleButtons.forEach((button) => button.addEventListener('click', toggleSidebar));
    overlay?.addEventListener('click', closeMobile);
    syncToggleControl(false);

    document.addEventListener('keydown', (event) => {
      if (event.key !== 'Escape') return;
      if (!isDesktop()) closeMobile();
      else setExpanded(false);
    });

    const syncViewportMode = () => {
      const nextDesktopMode = isDesktop();
      if (nextDesktopMode === desktopMode) return;
      desktopMode = nextDesktopMode;
      if (nextDesktopMode) {
        closeMobile(true);
        setExpanded(false);
      } else {
        expanded = false;
        sidebar.classList.remove('is-expanded');
        shell?.classList.remove('sidebar-expanded');
        syncToggleControl(false);
      }
    };

    const mediaQuery = window.matchMedia(`(min-width: ${BREAKPOINT}px)`);
    mediaQuery.addEventListener?.('change', syncViewportMode);
    window.addEventListener('resize', syncViewportMode, {passive: true});
  };

  const initFullscreenSidebar = () => {
    const sidebar = document.getElementById('sidebar');
    if (!sidebar) return;

    const root = document.documentElement;
    let hideTimer = 0;
    const isFullscreen = () => Boolean(document.fullscreenElement || document.webkitFullscreenElement)
      || (window.innerWidth >= BREAKPOINT && window.screen.height > 0 && window.innerHeight >= window.screen.height - 24);
    const syncFullscreen = () => {
      const active = window.innerWidth >= BREAKPOINT && isFullscreen();
      root.classList.toggle('monbis-fullscreen-sidebar', active);
      if (!active) {
        window.clearTimeout(hideTimer);
        root.classList.remove('monbis-fullscreen-sidebar-visible');
      }
    };
    const onPointerMove = (event) => {
      if (!root.classList.contains('monbis-fullscreen-sidebar')) return;
      if (event.clientX <= 14) {
        window.clearTimeout(hideTimer);
        root.classList.add('monbis-fullscreen-sidebar-visible');
        return;
      }
      if (!root.classList.contains('monbis-fullscreen-sidebar-visible')) return;

      const rect = sidebar.getBoundingClientRect();
      if (event.clientX <= rect.right + 8 && event.clientY >= rect.top && event.clientY <= rect.bottom) {
        window.clearTimeout(hideTimer);
        return;
      }
      window.clearTimeout(hideTimer);
      hideTimer = window.setTimeout(() => root.classList.remove('monbis-fullscreen-sidebar-visible'), 800);
    };

    document.addEventListener('fullscreenchange', syncFullscreen);
    document.addEventListener('webkitfullscreenchange', syncFullscreen);
    document.addEventListener('pointermove', onPointerMove, {passive: true});
    window.addEventListener('resize', syncFullscreen, {passive: true});
    syncFullscreen();
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
      initSidebar();
      initFullscreenSidebar();
    }, {once: true});
  } else {
    initSidebar();
    initFullscreenSidebar();
  }
})();
