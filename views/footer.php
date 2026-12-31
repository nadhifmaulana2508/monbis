</main>
    <!-- TUTUP AREA KONTEN -->
  </div>
  <!-- TUTUP BUNGKUS KANAN -->
</div>
<!-- TUTUP WRAPPER UTAMA -->

<!-- MODAL PEMBERITAHUAN MONBIS -->
<div id="monbisAnnouncementModal" class="monbis-announcement hidden" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="monbisAnnouncementTitle">
    <div class="monbis-announcement__backdrop" data-announcement-close></div>
    <article class="monbis-announcement__card">
        <header class="monbis-announcement__head">
            <div class="monbis-announcement__title-wrap">
                <span class="monbis-announcement__icon" aria-hidden="true">i</span>
                <div>
                    <span class="monbis-announcement__eyebrow">Pemberitahuan Monbis</span>
                    <h2 id="monbisAnnouncementTitle">Perubahan Signifikan MONBIS v1.1</h2>
                </div>
            </div>
            <button type="button" class="monbis-announcement__close" data-announcement-close aria-label="Tutup pemberitahuan">&times;</button>
        </header>
        <div class="monbis-announcement__body">
            <p id="monbisAnnouncementMessage"></p>
            <div class="monbis-announcement__period" id="monbisAnnouncementPeriod"></div>
            <button type="button" class="monbis-announcement__confirm" data-announcement-close>Saya Mengerti</button>
        </div>
    </article>
</div>

<!-- FLOATING HELPDESK BUTTON -->
<!-- <div class="fixed bottom-4 right-4 z-[60] flex flex-col items-end gap-1">
    <div id="helpdeskContainer" 
         class="flex items-center bg-[#0056b3] text-white shadow-lg rounded-full overflow-hidden transition-all duration-300 ease-in-out cursor-pointer"
         style="max-width: 48px; padding: 12px;"
         onclick="handleHelpdeskClick()">
        <div class="flex items-center gap-3 whitespace-nowrap">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 11h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-5Zm0 0a9 9 0 1 1 18 0m0 0v5a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3Z"/><path d="M21 16v2a4 4 0 0 1-4 4h-5"/>
            </svg>
            <div id="helpdeskText" class="hidden flex flex-col leading-none pr-4">
                <span class="text-[11px] font-bold uppercase tracking-tight">Helpdesk</span>
                <span class="text-[9px] opacity-90">Sambatan</span>
            </div>
        </div>
    </div>
</div> -->

<script>
    // --- GLOBAL USER EXPORT (PERBAIKAN BUG KODE) ---
    // Dipindah ke paling atas agar script di halaman menu bisa langsung membaca
    window.getUser = function() {
        if (window.__USER) return window.__USER;
        try {
            const rawUser = localStorage.getItem('dpk_user');
            if (rawUser) return JSON.parse(rawUser);
        } catch(e) {}
        return null;
    };

    function monbisResolvePegId(user) {
        const keys = ['id_peg', 'idPeg', 'id_pegawai', 'idPegawai', 'employee_id'];
        for (const key of keys) {
            const value = String(user?.[key] || '').trim();
            if (value === '102-119') return value;
        }
        return '';
    }

    // RBAC menu terpusat. User tanpa matrix hanya mendapat akses dashboard.
    window.MonbisRbac = window.MonbisRbac || (() => {
        const featureKeyFromHref = link => {
            const explicitFeatureKey = String(link?.getAttribute('data-rbac-feature') || '').trim();
            if (explicitFeatureKey) return explicitFeatureKey;
            const href = link?.getAttribute('href') || '';
            const raw = String(href || '').split(/[?#]/)[0].replace(/^\.\//, '').replace(/^\/+/, '');
            const slug = raw.split('/').pop().replace(/\.php$/i, '').trim();
            return slug ? `page:${slug}` : '';
        };
        const headers = () => ({ 'Content-Type': 'application/json' });
        const markReady = () => {
            document.documentElement.classList.remove('monbis-rbac-pending');
            document.documentElement.classList.add('monbis-rbac-ready');
        };
        const can = (user, featureKey, action = 'can_view') => {
            const rbac = user?.rbac;
            if (!rbac) return false;
            if (rbac.admin) return true;
            return Number(rbac.permissions?.[featureKey]?.[action] || 0) === 1;
        };
        const apply = (user, options = {}) => {
            if (document.documentElement.classList.contains('monbis-rbac-pending') && options.ready !== true) return false;
            if (window.__RBAC_INITIAL__ && window.__RBAC_INITIAL_READY__ && !window.__RBAC_FRESH_LOADED__ && options.ready !== true) return false;
            const rbac = user?.rbac;
            if (!rbac) return false;
            const rbacMenu = document.getElementById('menuRbacAdmin');
            if (!rbac?.configured) {
            if (rbacMenu) rbacMenu.style.setProperty('display', rbac?.admin || can(user, 'page:setting_rbac') ? 'flex' : 'none', 'important');
                markReady();
                return true;
            }
        if (rbacMenu) rbacMenu.style.setProperty('display', rbac.admin || can(user, 'page:setting_rbac') ? 'flex' : 'none', 'important');
            const links = [...document.querySelectorAll('#sidebar nav a[href]')];
            if (rbac.admin) {
                links.forEach(link => link.style.removeProperty('display'));
                document.querySelectorAll('#sidebar nav .accordion-group').forEach(group => group.style.removeProperty('display'));
                markReady();
                return true;
            }
            links.forEach(link => {
                const key = featureKeyFromHref(link);
                if (!key) return;
                if (can(user, key)) link.style.removeProperty('display');
                else link.style.setProperty('display', 'none', 'important');
            });
            document.querySelectorAll('#sidebar nav .accordion-group').forEach(group => {
                const visible = [...group.querySelectorAll('a[href]')].some(link => getComputedStyle(link).display !== 'none');
                group.style.setProperty('display', visible ? 'block' : 'none', 'important');
            });
            markReady();
            return true;
        };
        const load = async user => {
            if (!user) return user;

            // Akses awal sudah dihitung server saat halaman dirender.
            // Bentuk ulang permission minimal dari payload itu agar halaman
            // tidak perlu menunggu request RBAC kedua setiap pindah menu.
            const initial = window.__RBAC_INITIAL__;
            if (initial && Array.isArray(initial.allowed)) {
                const permissions = initial.permissions && typeof initial.permissions === 'object'
                    ? initial.permissions
                    : {};
                if (!Object.keys(permissions).length) {
                    initial.allowed.forEach(featureKey => {
                        permissions[featureKey] = {
                            can_view: 1,
                            can_create: 0,
                            can_update: 0,
                            can_delete: 0,
                            can_export: 0
                        };
                    });
                }
                user.rbac = {
                    admin: Boolean(initial.admin),
                    configured: true,
                    permissions
                };
                window.__USER = user;
                window.__RBAC_FRESH_LOADED__ = true;
                apply(user, {ready:true});
                return user;
            }

            try {
                const response = await fetch('./api/index.php?request=rbac', {
                    method: 'POST', credentials: 'same-origin', headers: headers(), body: JSON.stringify({type:'me'})
                });
                const json = await response.json().catch(() => ({}));
                if (!response.ok || Number(json.status) >= 400 || !json.data) return user;
                user.rbac = json.data;
                window.__USER = user;
                try { localStorage.setItem('dpk_user', JSON.stringify(user)); } catch (error) {}
                window.__RBAC_FRESH_LOADED__ = true;
                apply(user, {ready:true});
            } catch (error) {
                console.warn('RBAC tidak dapat dimuat:', error);
            }
            return user;
        };
        return { apply, load, can, featureKeyFromHref };
    })();

    // --- 1. SCRIPT HELPDESK ---
    let isExpanded = false;
    function handleHelpdeskClick() {
        const container = document.getElementById('helpdeskContainer');
        const text = document.getElementById('helpdeskText');
        if (!isExpanded) {
            container.style.maxWidth = '200px';
            text.classList.remove('hidden');
            isExpanded = true;
            setTimeout(() => { if(isExpanded) closeHelpdesk(); }, 5000);
        } else {
            window.open('https://helpdesk.bkkjateng.co.id/', '_blank');
            closeHelpdesk();
        }
    }
    function closeHelpdesk() {
        const container = document.getElementById('helpdeskContainer');
        const text = document.getElementById('helpdeskText');
        container.style.maxWidth = '48px';
        text.classList.add('hidden');
        isExpanded = false;
    }

    // --- 2. SCRIPT DROPDOWN PROFILE ---
    const btnProfile = document.getElementById('btnProfileMenu');
    const menuProfile = document.getElementById('dropdownProfileMenu');
    if(btnProfile && menuProfile) {
        btnProfile.addEventListener('click', (e) => {
            e.stopPropagation();
            menuProfile.classList.toggle('hidden');
        });
        document.addEventListener('click', (e) => {
            if (!menuProfile.contains(e.target) && !btnProfile.contains(e.target)) {
                menuProfile.classList.add('hidden');
            }
        });
    }

    // --- 3. SCRIPT RENDER USER & ROLE (SSO SYNC AUTO-FETCH) ---
    (async () => {
        const USER_KEY = 'dpk_user', USER_VERIFIED_KEY = 'dpk_user_verified_at';
        const WHOAMI_REFRESH_MS = 5 * 60 * 1000;
        const isLoginPage = <?= json_encode(($page ?? '') === 'login') ?>;
        if (isLoginPage) return;

        const rawUser = localStorage.getItem(USER_KEY);

        function paint(u) {
            if (!u) return false;
            const name = document.getElementById('navUserName'),
                  br = document.getElementById('navBranch'),
                  acc = document.getElementById('accHandle'),
                  menuMonevDev = document.getElementById('menuMonevDev'),
                  menuKpiBisnis = document.getElementById('menuKpiBisnis'),
                  menuLayananDigital = document.getElementById('menuLayananDigital'),
                  menuEventAdmin = document.getElementById('menuEventAdmin'),
                  menuInputRbb = document.getElementById('menuInputRbb');

            if (name) name.textContent = u.full_name || u.nama || '-';
            if (br) br.textContent = u.branch_name || u.unit_kerja || '-';
            if (acc) acc.textContent = (u.account_handle || u.username || u.email || u.employee_id || u.kode || '-');

            const unitKerja = String(u.unit_kerja || '').trim().toLowerCase();
            const isBoardUser = unitKerja.includes('dewan komisaris') && unitKerja.includes('direksi');
            const isDev = (String(u.role || '').toLowerCase() === 'dev' || unitKerja === 'divisi operasional' || isBoardUser || unitKerja === 'divisi perencanaan dan litbang');
            const hasReportAccess = [
                'page:lapkeu_kantor', 'page:lap_neraca', 'page:lap_neraca_ak_akp',
                'page:lap_laba_rugi', 'page:rekap_lapkeu', 'page:rbb_vs_realisasi',
                'page:ikhtisar', 'page:paparan_rbb_realisasi', 'page:aging_kredit'
            ].some(featureKey => window.MonbisRbac?.can?.(u, featureKey) === true);
            const isKpiAllowed = !isBoardUser && (isDev || unitKerja === 'divisi sdm dan umum');
            const isLayananDigitalAllowed = !isBoardUser && isDev;
            if (window.__RBAC_INITIAL__ && !window.__RBAC_FRESH_LOADED__) {
                window.MonbisRbac?.apply?.(u);
                window.MonbisTheme?.sync?.(u);
                return true;
            }
            if (menuMonevDev) {
                menuMonevDev.style.setProperty('display', isDev || hasReportAccess ? 'block' : 'none', 'important');
            }
            if (menuKpiBisnis) {
                menuKpiBisnis.style.setProperty('display', isKpiAllowed ? 'block' : 'none', 'important');
            }
            if (menuLayananDigital) {
                menuLayananDigital.style.setProperty('display', isLayananDigitalAllowed ? 'block' : 'none', 'important');
            }
            if (menuEventAdmin) {
                const isEventAdmin = monbisResolvePegId(u) === '102-119';
                menuEventAdmin.style.setProperty('display', isEventAdmin ? 'block' : 'none', 'important');
            }
            if (menuInputRbb) {
                const canAccessRbb = (window.MonbisRbbAccess || monbisResolvePegId)(u) === true
                    || monbisResolvePegId(u) === '102-119';
                menuInputRbb.style.setProperty('display', canAccessRbb ? 'block' : 'none', 'important');
            }
            window.MonbisRbac?.apply?.(u);
            window.MonbisTheme?.sync?.(u);
            return true;
        }

        if (rawUser) {
            try { window.__USER = JSON.parse(rawUser); paint(window.__USER); window.MonbisRbac.load(window.__USER); } catch(e) {}
        }

        const lastVerified = Number(localStorage.getItem(USER_VERIFIED_KEY) || 0);
        const needVerify = !rawUser || !lastVerified || (Date.now() - lastVerified > WHOAMI_REFRESH_MS);
        if (!needVerify) return;

        try {
            const res = await fetch(`${window.BASE_APP || ''}/api/auth/whoami`, {
                method: 'GET',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' }
            });

            if (res.ok) {
                const json = await res.json();
                if (json.status === 200 && json.data) {
                    let u = json.data;
                    
                    if (u.job_position === "Divisi Operasional" || u.unit_kerja === "Divisi Operasional") {
                        u.role = "dev";
                    }

                    // Daftarkan ke Global agar script lain bisa akses kodenya
                    window.__USER = u;
                    localStorage.setItem(USER_KEY, JSON.stringify(u));
                    localStorage.setItem(USER_VERIFIED_KEY, String(Date.now()));
                    paint(u);
                    window.MonbisRbac.load(u);
                }
            }
        } catch (error) {
            console.error("Gagal sinkronisasi data SSO:", error);
        }
    })();

    // --- 5. FUNGSI LOGOUT SSO ---
    async function logoutSSO(e) {
        if(e) e.preventDefault();
        const baseApp = window.BASE_APP || window.location.origin + (window.location.pathname.startsWith('/report-dpk') ? '/report-dpk' : '');
        try {
            const response = await fetch(`${baseApp}/api/auth/logout`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: '{}'
            });
            if (!response.ok) throw new Error(`Logout gagal (HTTP ${response.status})`);
        } catch (error) {
            console.error('Sesi Monbis gagal diakhiri:', error);
            return;
        }
        localStorage.removeItem('dpk_token');
        localStorage.removeItem('dpk_user');
        localStorage.removeItem('dpk_user_verified_at');
        localStorage.removeItem('monbis_last_activity_at');
        window.location.href = baseApp + '/login';
    }

    // Sesi browser berakhir setelah dua jam tanpa aktivitas; timestamp dibagi antar-tab.
    (() => {
        if (!<?= !empty($isLoggedIn) ? 'true' : 'false' ?>) return;

        const IDLE_LIMIT_MS = 2 * 60 * 60 * 1000;
        const ACTIVITY_KEY = 'monbis_last_activity_at';
        const baseApp = window.BASE_APP || window.location.origin + (window.location.pathname.startsWith('/report-dpk') ? '/report-dpk' : '');
        let lastActivity = Number(localStorage.getItem(ACTIVITY_KEY) || 0);
        let lastSavedAt = 0;
        let timer = null;
        let ending = false;

        const now = () => Date.now();
        const saveActivity = timestamp => {
            lastActivity = timestamp;
            if (timestamp - lastSavedAt >= 15000) {
                try { localStorage.setItem(ACTIVITY_KEY, String(timestamp)); } catch (error) {}
                lastSavedAt = timestamp;
            }
        };
        const endSession = async () => {
            if (ending) return;
            ending = true;
            clearTimeout(timer);
            try {
                await fetch(`${baseApp}/api/auth/logout`, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json' },
                    body: '{}'
                });
            } catch (error) {
                console.warn('Cookie sesi akan kedaluwarsa di server jika logout tidak terjangkau.');
            }
            localStorage.removeItem('dpk_user');
            localStorage.removeItem('dpk_user_verified_at');
            localStorage.removeItem(ACTIVITY_KEY);
            window.location.replace(`${baseApp}/login`);
        };
        const schedule = () => {
            clearTimeout(timer);
            const remaining = IDLE_LIMIT_MS - (now() - lastActivity);
            if (remaining <= 0) {
                endSession();
                return;
            }
            timer = setTimeout(endSession, remaining);
        };
        const recordActivity = () => {
            const timestamp = now();
            if (timestamp - lastActivity >= IDLE_LIMIT_MS) {
                endSession();
                return;
            }
            saveActivity(timestamp);
            schedule();
        };

        if (!lastActivity) {
            lastActivity = now();
            try { localStorage.setItem(ACTIVITY_KEY, String(lastActivity)); } catch (error) {}
            lastSavedAt = lastActivity;
        }
        schedule();
        ['pointerdown', 'keydown', 'touchstart', 'scroll', 'click'].forEach(eventName => {
            document.addEventListener(eventName, recordActivity, { passive: true });
        });
        window.addEventListener('focus', recordActivity);
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') recordActivity();
        });
        window.addEventListener('storage', event => {
            if (event.key !== ACTIVITY_KEY) return;
            if (!event.newValue) {
                endSession();
                return;
            }
            const sharedActivity = Number(event.newValue);
            if (Number.isFinite(sharedActivity) && sharedActivity > lastActivity) {
                lastActivity = sharedActivity;
                schedule();
            }
        });

        window.setInterval(async () => {
            if (now() - lastActivity >= IDLE_LIMIT_MS) {
                endSession();
                return;
            }
            try {
                const response = await fetch(`${baseApp}/api/auth/keepalive`, {
                    credentials: 'same-origin',
                    cache: 'no-store'
                });
                if (response.status === 401) endSession();
            } catch (error) {}
        }, 5 * 60 * 1000);
    })();

    // --- 6. EVENT THEME NAVBAR & SIDEBAR ---
    (function () {
        // Theme navbar/sidebar hanya diperlukan setelah sesi login terverifikasi.
        if (!<?= !empty($isLoggedIn) ? 'true' : 'false' ?>) return;

        const API_EVENT_ACTIVE = './api/event_theme/active';
        const root = document.documentElement;
        let currentTheme = null;

        function assetUrl(path) {
            if (!path) return '';
            if (/^https?:\/\//i.test(path)) return path;
            return './' + String(path).replace(/^\.?\//, '');
        }

        function applyTheme(theme) {
            const sidebar = document.getElementById('sidebar');
            const sidebarPromo = document.getElementById('monbisSidebarPromo');
            const badge = document.getElementById('monbisEventBadge');
            const badgeTitle = document.getElementById('monbisEventTitle');
            const badgeImage = document.getElementById('monbisEventImage');
            const isDark = root.getAttribute('data-monbis-theme') === 'dark';
            currentTheme = theme || null;

            if (!theme) {
                root.style.removeProperty('--monbis-event-accent');
                root.style.removeProperty('--monbis-event-header-bg');
                root.style.removeProperty('--monbis-event-sidebar-bg');
                root.style.removeProperty('--monbis-event-text');
                root.style.removeProperty('--monbis-event-sidebar-text');
                root.style.removeProperty('--monbis-event-font');
                if (sidebar) sidebar.style.backgroundImage = '';
                if (sidebarPromo) {
                    sidebarPromo.style.backgroundImage = '';
                    sidebarPromo.classList.remove('has-image');
                    const title = sidebarPromo.querySelector('strong');
                    const desc = sidebarPromo.querySelector('span');
                    if (title) title.textContent = 'Semangat kerja';
                    if (desc) desc.textContent = 'Data rapi, keputusan cepat';
                }
                badge?.classList.remove('is-active');
                return;
            }

            root.style.setProperty('--monbis-event-accent', theme.accent_color || '#2563eb');
            root.style.setProperty('--monbis-event-header-bg', isDark ? '#111827' : (theme.header_bg || '#ffffff'));
            root.style.setProperty('--monbis-event-sidebar-bg', isDark ? '#0f172a' : (theme.sidebar_bg || '#ffffff'));
            root.style.setProperty('--monbis-event-text', isDark ? '#e5e7eb' : (theme.text_color || '#0f172a'));
            root.style.setProperty('--monbis-event-sidebar-text', isDark ? '#cbd5e1' : (theme.sidebar_text || '#334155'));
            root.style.setProperty('--monbis-event-font', theme.font_family || 'Roboto, Arial, system-ui, sans-serif');

            const img = assetUrl(theme.image_path);
            if (sidebar && img) {
                const shade = isDark ? 'rgba(15,23,42,.9), rgba(15,23,42,.96)' : 'rgba(255,255,255,.88), rgba(255,255,255,.96)';
                sidebar.style.backgroundImage = `linear-gradient(180deg, ${shade}), url("${img}")`;
                sidebar.style.backgroundSize = 'cover';
                sidebar.style.backgroundPosition = 'center bottom';
            } else if (sidebar) {
                sidebar.style.backgroundImage = '';
            }
            if (sidebarPromo) {
                if (img) {
                    sidebarPromo.style.backgroundImage = `url("${img}")`;
                    sidebarPromo.style.backgroundSize = theme.image_fit || 'cover';
                    sidebarPromo.style.backgroundPosition = theme.image_position || 'center';
                    sidebarPromo.style.backgroundRepeat = 'no-repeat';
                    sidebarPromo.classList.add('has-image');
                } else {
                    sidebarPromo.style.backgroundImage = '';
                    sidebarPromo.style.backgroundSize = '';
                    sidebarPromo.style.backgroundPosition = '';
                    sidebarPromo.style.backgroundRepeat = '';
                    sidebarPromo.classList.remove('has-image');
                }
                const title = sidebarPromo.querySelector('strong');
                const desc = sidebarPromo.querySelector('span');
                if (title) title.textContent = theme.event_name || 'Event Monbis';
                if (desc) desc.textContent = img ? 'Tema event aktif' : 'Data rapi, keputusan cepat';
            }

            if (badge && badgeTitle) {
                badgeTitle.textContent = theme.event_name || 'Event Monbis';
                badge.title = theme.event_name || '';
                badge.classList.add('is-active');
            }
            if (badgeImage) {
                if (img) {
                    badgeImage.src = img;
                    badgeImage.classList.remove('hidden');
                } else {
                    badgeImage.removeAttribute('src');
                    badgeImage.classList.add('hidden');
                }
            }
        }

        async function refreshEventTheme() {
            try {
                const res = await fetch(API_EVENT_ACTIVE, { cache:'no-store' });
                const json = await res.json();
                applyTheme(json && json.status === 200 ? json.data : null);
            } catch (error) {
                console.warn('Gagal memuat event theme:', error);
            }
        }

        window.MonbisEventTheme = window.MonbisEventTheme || {};
        window.MonbisEventTheme.refresh = refreshEventTheme;
        window.MonbisEventTheme.apply = applyTheme;
        document.addEventListener('monbis-theme-change', () => applyTheme(currentTheme));

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', refreshEventTheme);
        } else {
            refreshEventTheme();
        }
    })();
</script>

<style>
    .monbis-announcement {
        position:fixed;
        inset:0;
        z-index:5000;
        display:flex;
        align-items:center;
        justify-content:center;
        padding:16px;
        font-family:var(--monbis-event-font, Roboto, Arial, system-ui, sans-serif);
    }
    .monbis-announcement.hidden { display:none; }
    .monbis-announcement__backdrop {
        position:absolute;
        inset:0;
        background:rgba(15,23,42,.62);
        backdrop-filter:blur(6px);
    }
    .monbis-announcement__card {
        position:relative;
        z-index:1;
        width:min(640px, calc(100vw - 32px));
        overflow:hidden;
        border:1px solid #dbe3ee;
        border-radius:18px;
        background:#fff;
        color:#0f172a;
        box-shadow:0 30px 80px rgba(15,23,42,.30);
    }
    .monbis-announcement__head {
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:14px;
        padding:16px 18px;
        border-bottom:1px solid #e2e8f0;
        background:linear-gradient(180deg,#fff,#f8fafc);
    }
    .monbis-announcement__title-wrap { display:flex; align-items:center; gap:11px; min-width:0; }
    .monbis-announcement__icon {
        display:inline-flex;
        align-items:center;
        justify-content:center;
        width:36px;
        height:36px;
        flex:0 0 36px;
        border:1px solid #bfdbfe;
        border-radius:10px;
        background:#eff6ff;
        color:#2563eb;
        font-size:17px;
        font-weight:900;
    }
    .monbis-announcement__eyebrow {
        display:block;
        margin-bottom:3px;
        color:#64748b;
        font-size:9px;
        font-weight:900;
        letter-spacing:.13em;
        text-transform:uppercase;
    }
    .monbis-announcement__head h2 { margin:0; color:#0f172a; font-size:18px; font-weight:950; line-height:1.25; }
    .monbis-announcement__close {
        display:inline-flex;
        align-items:center;
        justify-content:center;
        width:34px;
        height:34px;
        flex:0 0 34px;
        border:1px solid #fecaca;
        border-radius:9px;
        background:#fff1f2;
        color:#e11d48;
        font-size:24px;
        line-height:1;
        cursor:pointer;
    }
    .monbis-announcement__close:hover { background:#ffe4e6; }
    .monbis-announcement__body { padding:18px; }
    .monbis-announcement__body p {
        margin:0;
        color:#475569;
        font-size:13px;
        line-height:1.7;
        white-space:pre-line;
    }
    .monbis-announcement__period {
        margin-top:14px;
        padding:9px 11px;
        border:1px solid #dbeafe;
        border-radius:10px;
        background:#eff6ff;
        color:#1d4ed8;
        font-size:11px;
        font-weight:800;
    }
    .monbis-announcement__confirm {
        display:inline-flex;
        align-items:center;
        justify-content:center;
        min-height:38px;
        margin-top:16px;
        padding:0 16px;
        border:0;
        border-radius:10px;
        background:#2563eb;
        color:#fff;
        font-size:12px;
        font-weight:900;
        cursor:pointer;
        box-shadow:0 9px 18px rgba(37,99,235,.2);
    }
    .monbis-announcement__confirm:hover { background:#1d4ed8; }
    :root[data-monbis-theme="dark"] .monbis-announcement__card { border-color:#334155; background:#111827; color:#f8fafc; }
    :root[data-monbis-theme="dark"] .monbis-announcement__head { border-color:#334155; background:linear-gradient(180deg,#111827,#0f172a); }
    :root[data-monbis-theme="dark"] .monbis-announcement__head h2 { color:#f8fafc; }
    :root[data-monbis-theme="dark"] .monbis-announcement__body p { color:#cbd5e1; }
    :root[data-monbis-theme="dark"] .monbis-announcement__period { border-color:#1e3a8a; background:#172554; color:#bfdbfe; }
    @media (max-width:640px) {
        .monbis-announcement { align-items:flex-end; padding:0; }
        .monbis-announcement__card { width:100%; border-right:0; border-bottom:0; border-left:0; border-radius:18px 18px 0 0; }
        .monbis-announcement__head { padding:13px 14px; }
        .monbis-announcement__body { padding:14px; }
        .monbis-announcement__head h2 { font-size:16px; }
        .monbis-announcement__confirm { width:100%; }
    }
    .monbis-ai-chat {
        position:fixed;
        left:18px;
        bottom:18px;
        z-index:1200;
        font-family:var(--monbis-event-font, Roboto, Arial, system-ui, sans-serif);
    }
    .monbis-ai-chat__button {
        display:none !important;
        width:46px;
        height:46px;
        border:1px solid rgba(37,99,235,.28);
        border-radius:16px;
        background:linear-gradient(135deg,#2563eb,#06b6d4);
        color:#fff;
        display:none !important;
        align-items:center;
        justify-content:center;
        box-shadow:0 18px 38px rgba(37,99,235,.26);
        cursor:pointer;
    }
    .monbis-ai-chat__button svg { width:23px; height:23px; }
    /* The sidebar promo is the only chatbot trigger. */
    #monbisAiToggle { display:none !important; visibility:hidden !important; pointer-events:none !important; }
    .monbis-ai-chat__panel {
        position:absolute;
        left:0;
        bottom:0;
        width:min(390px, calc(100vw - 24px));
        height:min(680px, calc(100dvh - 112px));
        max-height:calc(100dvh - 112px);
        background:#fff;
        color:#0f172a;
        border:1px solid #dbe6f3;
        border-radius:18px;
        box-shadow:0 24px 80px rgba(15,23,42,.24);
        overflow:hidden;
        display:none;
    }
    .monbis-ai-chat.is-open .monbis-ai-chat__panel { display:flex; flex-direction:column; }
    .monbis-ai-chat__head {
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:10px;
        padding:12px 13px;
        border-bottom:1px solid #e2e8f0;
        background:linear-gradient(180deg,#f8fbff,#fff);
    }
    .monbis-ai-chat__title { display:flex; align-items:center; gap:9px; min-width:0; }
    .monbis-ai-chat__icon {
        width:34px;
        height:34px;
        border-radius:12px;
        background:#eaf2ff;
        color:#2563eb;
        display:flex;
        align-items:center;
        justify-content:center;
        flex:0 0 auto;
    }
    .monbis-ai-chat__icon svg { width:18px; height:18px; }
    .monbis-ai-chat__title strong { display:block; font-size:14px; font-weight:900; line-height:1.15; }
    .monbis-ai-chat__title span { display:block; font-size:10px; color:#64748b; font-weight:700; margin-top:2px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:260px; }
    .monbis-ai-chat__close {
        width:32px;
        height:32px;
        border-radius:10px;
        border:1px solid #dbe6f3;
        background:#fff;
        color:#64748b;
        cursor:pointer;
        font-weight:900;
    }
    .monbis-ai-chat__body {
        padding:12px;
        overflow:auto;
        min-height:0;
        flex:1 1 auto;
        display:flex;
        flex-direction:column;
        gap:9px;
    }
    .monbis-ai-chat__msg {
        max-width:92%;
        padding:9px 10px;
        border-radius:13px;
        font-size:12px;
        line-height:1.45;
        white-space:pre-wrap;
        font-weight:650;
    }
    .monbis-ai-chat__msg--bot { background:#f1f5f9; color:#243044; align-self:flex-start; }
    .monbis-ai-chat__msg--user { background:#2563eb; color:#fff; align-self:flex-end; }
    .monbis-ai-chat__foot {
        padding:10px;
        border-top:1px solid #e2e8f0;
        display:flex;
        gap:8px;
        background:#fff;
    }
    .monbis-ai-chat__input {
        flex:1;
        min-width:0;
        height:38px;
        border:1px solid #cbd5e1;
        border-radius:12px;
        padding:0 10px;
        font-size:12px;
        font-weight:750;
        outline:none;
    }
    .monbis-ai-chat__input:focus { border-color:#2563eb; box-shadow:0 0 0 3px rgba(37,99,235,.12); }
    .monbis-ai-chat__send {
        width:40px;
        height:38px;
        border:0;
        border-radius:12px;
        background:#059669;
        color:#fff;
        cursor:pointer;
        display:flex;
        align-items:center;
        justify-content:center;
    }
    .monbis-ai-chat__send:disabled { opacity:.55; cursor:wait; }
    .monbis-ai-chat__send svg { width:18px; height:18px; }
    .monbis-ai-chat__quick {
        display:flex;
        gap:6px;
        padding:0 10px 10px;
        background:#fff;
        flex-wrap:wrap;
    }
    .monbis-ai-chat__quick button {
        border:1px solid #dbe6f3;
        background:#f8fafc;
        color:#334155;
        border-radius:999px;
        padding:6px 9px;
        font-size:10px;
        font-weight:850;
        cursor:pointer;
    }
    [data-monbis-theme="dark"] .monbis-ai-chat__panel {
        background:#0f172a;
        color:#e5e7eb;
        border-color:#334155;
        box-shadow:0 24px 80px rgba(0,0,0,.45);
    }
    [data-monbis-theme="dark"] .monbis-ai-chat__head,
    [data-monbis-theme="dark"] .monbis-ai-chat__foot,
    [data-monbis-theme="dark"] .monbis-ai-chat__quick { background:#111827; border-color:#334155; }
    [data-monbis-theme="dark"] .monbis-ai-chat__msg--bot { background:#1e293b; color:#e5e7eb; }
    [data-monbis-theme="dark"] .monbis-ai-chat__close,
    [data-monbis-theme="dark"] .monbis-ai-chat__input,
    [data-monbis-theme="dark"] .monbis-ai-chat__quick button {
        background:#0f172a;
        color:#e5e7eb;
        border-color:#334155;
    }
    @media (max-width:640px) {
        .monbis-ai-chat { left:12px; bottom:12px; }
        .monbis-ai-chat__button { width:42px; height:42px; border-radius:14px; }
        .monbis-ai-chat__panel { left:0; width:calc(100vw - 24px); max-height:72dvh; }
    }
</style>

<div class="monbis-ai-chat" id="monbisAiChat">
    <div class="monbis-ai-chat__panel" role="dialog" aria-label="Chatbot Monbis">
        <div class="monbis-ai-chat__head">
            <div class="monbis-ai-chat__title">
                <div class="monbis-ai-chat__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 8V4H8"/><rect x="4" y="8" width="16" height="12" rx="3"/><path d="M2 14h2M20 14h2M9 13h.01M15 13h.01M9 17h6"/></svg>
                </div>
                <div>
                    <strong>Asisten Data</strong>
                    <span id="monbisAiPageLabel">Menjelaskan halaman aktif</span>
                </div>
            </div>
            <button type="button" class="monbis-ai-chat__close" id="monbisAiClose" aria-label="Tutup">×</button>
        </div>
        <div class="monbis-ai-chat__body" id="monbisAiBody">
            <div class="monbis-ai-chat__msg monbis-ai-chat__msg--bot">Halo, aku bisa bantu jelaskan data pada halaman yang sedang dibuka. Data yang dikirim hanya ringkasan tampilan, bukan API key atau data rahasia.</div>
        </div>
        <div class="monbis-ai-chat__quick">
            <button type="button" data-ai-question="Jelaskan ringkasan kondisi halaman ini.">Ringkasan</button>
            <button type="button" data-ai-question="Apa anomali atau risiko utama dari data ini?">Risiko</button>
            <button type="button" data-ai-question="Apa tindak lanjut yang disarankan?">Tindak lanjut</button>
        </div>
        <form class="monbis-ai-chat__foot" id="monbisAiForm">
            <input class="monbis-ai-chat__input" id="monbisAiInput" placeholder="Tanya data halaman ini..." autocomplete="off">
            <button class="monbis-ai-chat__send" id="monbisAiSend" type="submit" aria-label="Kirim">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 2 11 13"/><path d="m22 2-7 20-4-9-9-4Z"/></svg>
            </button>
        </form>
    </div>
    <button type="button" class="monbis-ai-chat__button" id="monbisAiToggle" title="Asisten Data" aria-label="Asisten Data">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 8V4H8"/><rect x="4" y="8" width="16" height="12" rx="3"/><path d="M2 14h2M20 14h2M9 13h.01M15 13h.01M9 17h6"/></svg>
    </button>
</div>

<script>
    (function () {
        const root = document.getElementById('monbisAiChat');
        if (!root || window.__MONBIS_AI_CHAT_INIT__) return;
        window.__MONBIS_AI_CHAT_INIT__ = true;

        const body = document.getElementById('monbisAiBody');
        const input = document.getElementById('monbisAiInput');
        const form = document.getElementById('monbisAiForm');
        const send = document.getElementById('monbisAiSend');
        const label = document.getElementById('monbisAiPageLabel');
        const API_CHAT = './api/chatbot/ask';

        function canUseAi() {
            const user = window.getUser?.();
            if (!user) return false;
            return user.role === 'dev'
                || user.unit_kerja === 'Divisi Operasional'
                || user.unit_kerja === 'Dewan Komisaris dan Direksi';
        }

        function syncAiAccess() {
            const allowed = canUseAi();
            root.dataset.access = allowed ? 'allowed' : 'denied';
            const promo = document.getElementById('monbisSidebarPromo');
            const promoTitle = document.getElementById('monbisSidebarPromoTitle');
            const promoSubtitle = document.getElementById('monbisSidebarPromoSubtitle');
            promo?.setAttribute('aria-disabled', allowed ? 'false' : 'true');
            promo?.classList.toggle('is-ai-access', allowed);
            promo?.setAttribute('aria-label', allowed ? 'Buka Asisten Data' : 'Semangat kerja');
            if (promoTitle) promoTitle.textContent = allowed ? 'Asisten Data' : 'Semangat kerja';
            if (promoSubtitle) promoSubtitle.textContent = allowed ? 'Tanya kondisi halaman' : 'Data rapi, keputusan cepat';
        }

        syncAiAccess();
        const accessTimer = window.setInterval(() => {
            syncAiAccess();
            if (window.getUser?.()) window.clearInterval(accessTimer);
        }, 500);

        function clean(text, max = 160) {
            return String(text || '').replace(/\s+/g, ' ').trim().slice(0, max);
        }

        function visible(el) {
            if (!el) return false;
            const style = window.getComputedStyle(el);
            return style.display !== 'none' && style.visibility !== 'hidden' && el.offsetParent !== null;
        }

        function addMessage(text, type) {
            const msg = document.createElement('div');
            msg.className = 'monbis-ai-chat__msg monbis-ai-chat__msg--' + (type || 'bot');
            msg.textContent = text;
            body.appendChild(msg);
            body.scrollTop = body.scrollHeight;
            return msg;
        }

        function cleanAnswer(text) {
            return String(text || '')
                .replace(/\*\*(.*?)\*\*/gs, '$1')
                .replace(/\*(.*?)\*/gs, '$1')
                .replace(/^\s*#{1,6}\s*/gm, '')
                .replace(/[ \t]+\n/g, '\n')
                .trim();
        }

        function pageTitle() {
            const candidates = [
                document.querySelector('.mb-page-title h1'),
                document.querySelector('.mb-page-header h1'),
                document.querySelector('main h1'),
                document.querySelector('h1'),
                document.querySelector('.mb-report-toolbar__title')
            ];
            for (const node of candidates) {
                const text = clean(node?.textContent, 90);
                if (text) return text;
            }
            return clean(document.title || location.pathname, 90);
        }

        function collectFilters(scope) {
            return Array.from(scope.querySelectorAll('input, select'))
                .filter(node => visible(node) && !node.closest('.monbis-ai-chat') && !node.closest('.mb-modal'))
                .slice(0, 12)
                .map(node => {
                    const field = node.closest('label,.mb-field');
                    const labelText = clean(field?.querySelector('span,label,.mb-field-label')?.textContent || node.getAttribute('aria-label') || node.id || node.name, 40);
                    const value = node.tagName === 'SELECT'
                        ? clean(node.options[node.selectedIndex]?.text || node.value, 70)
                        : clean(node.value, 70);
                    return value ? { label: labelText, value } : null;
                })
                .filter(Boolean);
        }

        function collectCards(scope) {
            const selectors = '.mb-summary-card,.mb-metric-card,.mb-report-card,[class*="metric"],[class*="card"]';
            return Array.from(scope.querySelectorAll(selectors))
                .filter(node => visible(node) && !node.closest('.monbis-ai-chat') && !node.closest('.mb-modal') && !node.querySelector('table'))
                .slice(0, 16)
                .map(node => clean(node.textContent, 220))
                .filter(text => text && text.length > 8);
        }

        function collectTables(scope) {
            return Array.from(scope.querySelectorAll('table'))
                .filter(table => visible(table) && !table.closest('.monbis-ai-chat') && !table.closest('.mb-modal'))
                .slice(0, 2)
                .map(table => {
                    const headers = Array.from(table.querySelectorAll('thead th')).map(th => clean(th.textContent, 36)).filter(Boolean).slice(0, 12);
                    const rows = Array.from(table.querySelectorAll('tbody tr'))
                        .filter(tr => visible(tr))
                        .slice(0, 12)
                        .map(tr => Array.from(tr.children).map(td => clean(td.textContent, 60)).filter(Boolean).slice(0, 12))
                        .filter(row => row.length);
                    return { headers, rows };
                })
                .filter(table => table.headers.length || table.rows.length);
        }

        function collectContext() {
            const main = document.querySelector('main') || document.body;
            const title = pageTitle();
            if (label) label.textContent = title;
            return {
                page: title,
                path: location.pathname,
                filters: collectFilters(main),
                cards: collectCards(main),
                tables: collectTables(main),
                note: 'Konteks dipotong otomatis untuk hemat token. Detail nasabah/rekening tidak perlu dijelaskan.'
            };
        }

        async function ask(question) {
            if (!canUseAi()) return;
            const q = clean(question || input.value, 1000);
            if (!q) return;
            addMessage(q, 'user');
            input.value = '';
            send.disabled = true;
            const waiting = addMessage('Membaca halaman dan bertanya ke Gemini...', 'bot');
            try {
                const res = await fetch(API_CHAT, {
                    method:'POST',
                    headers:{ 'Content-Type':'application/json' },
                    body:JSON.stringify({ question:q, context:collectContext() })
                });
                const json = await res.json();
                if (!res.ok || json.status !== 200) throw new Error(json.message || 'Gagal meminta jawaban chatbot.');
                waiting.textContent = cleanAnswer(json.data?.answer || 'Belum ada jawaban.');
            } catch (error) {
                waiting.textContent = error.message || 'Chatbot gagal memproses data.';
            } finally {
                send.disabled = false;
            }
        }

        document.getElementById('monbisAiToggle')?.addEventListener('click', () => {
            root.classList.toggle('is-open');
            collectContext();
            if (root.classList.contains('is-open')) setTimeout(() => input?.focus(), 80);
        });
        const sidebarTrigger = document.getElementById('monbisSidebarPromo');
        function toggleFromSidebar() {
            if (!canUseAi()) return;
            root.classList.toggle('is-open');
            collectContext();
            if (root.classList.contains('is-open')) setTimeout(() => input?.focus(), 80);
        }
        sidebarTrigger?.addEventListener('click', toggleFromSidebar);
        sidebarTrigger?.addEventListener('keydown', event => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                toggleFromSidebar();
            }
        });
        document.getElementById('monbisAiClose')?.addEventListener('click', () => root.classList.remove('is-open'));
        form?.addEventListener('submit', event => {
            event.preventDefault();
            ask(input.value);
        });
        document.querySelectorAll('[data-ai-question]').forEach(btn => {
            btn.addEventListener('click', () => ask(btn.dataset.aiQuestion || 'Jelaskan data halaman ini.'));
        });
    })();
</script>

<script>
    (function () {
        // Notifikasi hanya diambil setelah sesi Monbis terverifikasi.
        if (!<?= !empty($isLoggedIn) ? 'true' : 'false' ?>) return;

        const API = './api/event_theme/notification';
        const PENDING_KEY = 'monbis_login_announcement_pending';
        const modal = document.getElementById('monbisAnnouncementModal');
        const title = document.getElementById('monbisAnnouncementTitle');
        const message = document.getElementById('monbisAnnouncementMessage');
        const period = document.getElementById('monbisAnnouncementPeriod');

        function closeAnnouncement() {
            if (!modal) return;
            modal.classList.add('hidden');
            modal.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('overflow-hidden');
            document.documentElement.classList.remove('overflow-hidden');
        }

        function formatDate(value) {
            if (!value) return '';
            const date = new Date(value + 'T00:00:00');
            if (Number.isNaN(date.getTime())) return value;
            return date.toLocaleDateString('id-ID', { day:'2-digit', month:'long', year:'numeric' });
        }

        function openAnnouncement(data) {
            if (!modal || !data) return;
            if (title) title.textContent = data.title || 'Pemberitahuan Monbis';
            if (message) message.textContent = data.message || '';
            if (period) {
                const start = formatDate(data.start_date);
                const end = formatDate(data.end_date);
                period.textContent = start && end ? `Berlaku ${start} s/d ${end}` : 'Pemberitahuan aktif';
                period.classList.toggle('hidden', !start && !end);
            }
            modal.classList.remove('hidden');
            modal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('overflow-hidden');
            document.documentElement.classList.add('overflow-hidden');
        }

        async function refreshAnnouncement() {
            let pending = false;
            try { pending = sessionStorage.getItem(PENDING_KEY) === '1'; } catch (error) {}
            if (!pending || !modal) return;

            try {
                const res = await fetch(API, { cache:'no-store' });
                const json = await res.json();
                const data = json && json.status === 200 ? json.data : null;
                try { sessionStorage.removeItem(PENDING_KEY); } catch (error) {}
                if (data) openAnnouncement(data);
            } catch (error) {
                console.warn('Gagal memuat pemberitahuan Monbis:', error);
            }
        }

        window.MonbisAnnouncement = window.MonbisAnnouncement || {};
        window.MonbisAnnouncement.refresh = refreshAnnouncement;
        window.MonbisAnnouncement.open = openAnnouncement;
        window.MonbisAnnouncement.close = closeAnnouncement;

        document.querySelectorAll('[data-announcement-close]').forEach(button => {
            button.addEventListener('click', closeAnnouncement);
        });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && modal && !modal.classList.contains('hidden')) closeAnnouncement();
        });

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', refreshAnnouncement, { once:true });
        } else {
            refreshAnnouncement();
        }
    })();
</script>

<script>
(() => {
    const isAuthenticated = <?= !empty($isLoggedIn) ? 'true' : 'false' ?>;
    const pageSlug = <?= json_encode((string)($page ?? ''), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    if (!isAuthenticated || !pageSlug) return;

    const auditEndpoint = './api/index.php?request=audit_log';
    const actionPattern = /(detail|rincian)/i;
    const downloadPattern = /(download|unduh|export|excel|xlsx|xls|csv)/i;
    const downloadHintPattern = /(download|unduh|export|excel|xlsx|xls|csv)/i;
    const detailHintPattern = /(detail|rincian)/i;

    document.addEventListener('click', event => {
        if (!event.isTrusted) return;
        const target = event.target instanceof Element ? event.target : event.target?.parentElement;
        const control = target?.closest('a[href], button, [role="button"], [onclick], [data-action], [data-audit-action], input[type="submit"], input[type="button"]');
        if (!control || control.disabled || control.getAttribute('aria-disabled') === 'true') return;
        if (control.closest('[data-audit-ignore]')) return;

        const tagName = String(control.tagName || '').toLowerCase();
        const controlText = ['a', 'button', 'input'].includes(tagName) ? control.innerText : '';
        const label = [
            control.getAttribute('data-audit-label'),
            control.getAttribute('aria-label'),
            control.getAttribute('title'),
            controlText,
            tagName === 'input' ? control.value : ''
        ].filter(Boolean).join(' ').replace(/\s+/g, ' ').trim();
        const href = control.getAttribute('href') || '';
        const declaredAction = (control.getAttribute('data-audit-action') || control.getAttribute('data-action') || '').toLowerCase();
        const classHints = typeof control.className === 'string' ? control.className : '';
        const actionHints = [control.id, classHints, control.getAttribute('onclick')].filter(Boolean).join(' ');
        const opensDetailModal = /modal/i.test(actionHints)
            && /(open|show|load)/i.test(actionHints)
            && Array.from(document.querySelectorAll('[id]')).some(node => {
                const id = node.id.toLowerCase();
                return id.includes('modal') && id.includes('detail');
            });
        const downloadAttribute = control.hasAttribute('download');
        let actionType = '';
        if (declaredAction === 'download' || downloadAttribute || control.hasAttribute('data-download') || downloadPattern.test(label) || downloadHintPattern.test(href) || downloadHintPattern.test(actionHints)) {
            actionType = 'download';
        } else if (declaredAction === 'detail' || actionPattern.test(label) || detailHintPattern.test(actionHints) || opensDetailModal) {
            actionType = 'detail';
        }
        if (!actionType) return;

        const evidence = [label, href, actionHints].join(' ');
        const downloadQualifiers = [];
        if (/(excel|xlsx|xls)/i.test(evidence)) downloadQualifiers.push('Excel');
        if (/csv/i.test(evidence)) downloadQualifiers.push('CSV');
        if (/(rekap|summary)/i.test(evidence)) downloadQualifiers.push('Rekap');
        const actionLabel = actionType === 'download' ? ['Download', ...downloadQualifiers].join(' ') : 'Detail';
        fetch(auditEndpoint, {
            method: 'POST',
            credentials: 'same-origin',
            keepalive: true,
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ page_slug: pageSlug, action_type: actionType, action_label: actionLabel })
        }).catch(() => {});
    }, true);
})();
</script>

</body>
</html>
