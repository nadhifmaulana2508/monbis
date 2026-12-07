<?php
require_once __DIR__ . '/../components/bootstrap.php';
mb_ui_assets('.');

$kdAccess = is_array($rbacInitialAccess['permissions'] ?? null) ? $rbacInitialAccess['permissions'] : [];
$kdIsAdmin = !empty($rbacInitialAccess['admin']);
$kdHasPageAccess = static function (string $slug) use ($kdAccess, $kdIsAdmin): bool {
    return $kdIsAdmin || !empty($kdAccess['page:' . $slug]['can_view']);
};
$kdBaseUrl = rtrim((string)BASE_APP, '/');
$kdLinks = [
    ['slug' => 'actual_kredit', 'title' => 'Report Actual Kredit', 'description' => 'Lihat rincian posisi actual dan perbandingan closing.'],
    ['slug' => 'proyeksi_rr', 'title' => 'Proyeksi RR & NPL', 'description' => 'Telusuri pergerakan actual dan rincian proyeksi.'],
    ['slug' => 'komitmen_rekap', 'title' => 'Rekap Komitmen', 'description' => 'Bandingkan posisi per cabang dan status input bulanan.'],
    ['slug' => 'komitmen_kalkulator', 'title' => 'Komitmen Kredit', 'description' => 'Susun asumsi dan simpan proyeksi cabang.'],
];
?>

<style>
  @font-face {
    font-family:'Geist Sans';
    src:url('<?= htmlspecialchars(BASE_APP . '/assets/fonts/geist-sans-variable.woff2', ENT_QUOTES, 'UTF-8') ?>') format('woff2');
    font-style:normal;
    font-weight:100 900;
    font-display:swap;
  }
  #komitmenDashboard {
    --kd-border:#e4e4e7;
    --kd-muted:#71717a;
    --kd-ink:#09090b;
    width:100%; min-width:0; height:auto; min-height:calc(100dvh - 64px); margin:0; overflow:visible;
    padding:10px; display:flex; flex-direction:column; gap:10px;
    color:#09090b; background:transparent;
    font-family:'Geist Sans',system-ui,'Segoe UI',Roboto,Arial,sans-serif;
  }
  #komitmenDashboard *,#komitmenDashboard *::before,#komitmenDashboard *::after { box-sizing:border-box; }
  #komitmenDashboard .kd-card { min-width:0; border:1px solid var(--kd-border); border-radius:9px; background:#fff; }
  #komitmenDashboard .kd-header { display:flex; align-items:center; justify-content:space-between; gap:14px; margin:0; padding:12px 14px; }
  #komitmenDashboard .kd-header .mb-page-header__copy { min-width:0; }
  #komitmenDashboard .kd-header .mb-page-header__title { margin:0; color:var(--kd-ink); font-size:18px; font-weight:850; line-height:1.2; }
  #komitmenDashboard .kd-header .mb-page-header__subtitle { max-width:none; margin:4px 0 0; color:var(--kd-muted); font-size:12px; line-height:1.45; }
  #komitmenDashboard .kd-message { display:flex; align-items:flex-start; gap:8px; margin:0; padding:9px 11px; border:1px solid #bfdbfe; border-left:3px solid #2563eb; border-radius:6px; background:#eff6ff; color:#334155; font-size:11px; line-height:1.45; }
  #komitmenDashboard .kd-message[hidden] { display:none !important; }
  #komitmenDashboard .kd-message.is-error { border-color:#fecaca; border-left-color:#dc2626; background:#fef2f2; color:#991b1b; }
  #komitmenDashboard .kd-message.is-empty { border-color:#fde68a; border-left-color:#d49b12; background:#fffbeb; color:#854d0e; }
  #komitmenDashboard .kd-message.is-success { border-color:#bbf7d0; border-left-color:#16a34a; background:#f0fdf4; color:#166534; }
  #komitmenDashboard .kd-cycle { display:grid; grid-template-columns:minmax(0,1.4fr) repeat(2,minmax(130px,.65fr)); align-items:center; gap:12px; padding:12px 14px; }
  #komitmenDashboard .kd-cycle.is-overview { grid-template-columns:minmax(0,1fr); }
  #komitmenDashboard .kd-cycle-main { min-width:0; }
  #komitmenDashboard .kd-eyebrow { display:block; margin-bottom:4px; color:#64748b; font-size:10px; font-weight:750; letter-spacing:.04em; text-transform:uppercase; }
  #komitmenDashboard .kd-cycle-title { display:flex; align-items:center; flex-wrap:wrap; gap:8px; margin:0; color:var(--kd-ink); font-size:15px; font-weight:800; line-height:1.35; }
  #komitmenDashboard .kd-cycle-meta { margin:4px 0 0; color:var(--kd-muted); font-size:12px; line-height:1.45; }
  #komitmenDashboard .kd-status { display:inline-flex; align-items:center; min-height:22px; padding:3px 7px; border:1px solid #dbe3ee; border-radius:5px; background:#f8fafc; color:#475569; font-size:10px; font-weight:800; white-space:nowrap; }
  #komitmenDashboard .kd-status.is-open { border-color:#bbf7d0; background:#f0fdf4; color:#166534; }
  #komitmenDashboard .kd-status.is-closed { border-color:#dbe3ee; background:#f8fafc; color:#475569; }
  #komitmenDashboard .kd-status.is-empty { border-color:#fde68a; background:#fffbeb; color:#854d0e; }
  #komitmenDashboard .kd-target { min-width:0; padding-left:12px; border-left:1px solid #e8edf4; }
  #komitmenDashboard .kd-target[hidden] { display:none !important; }
  #komitmenDashboard .kd-target span { display:block; color:var(--kd-muted); font-size:11px; }
  #komitmenDashboard .kd-target strong { display:block; margin-top:3px; color:#1e293b; font-size:16px; font-variant-numeric:tabular-nums; }
  #komitmenDashboard .kd-section-head { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; padding:12px 14px 8px; }
  #komitmenDashboard .kd-section-head h2 { margin:0; color:var(--kd-ink); font-size:14px; font-weight:800; }
  #komitmenDashboard .kd-section-head p { margin:3px 0 0; color:var(--kd-muted); font-size:11px; line-height:1.45; }
  #komitmenDashboard .kd-metrics { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:8px; padding:0 12px 12px; }
  #komitmenDashboard .kd-metric { min-width:0; padding:10px 11px; border:1px solid #e2e8f0; border-radius:7px; background:#fbfcfe; }
  #komitmenDashboard .kd-metric span { display:block; color:var(--kd-muted); font-size:11px; font-weight:600; line-height:1.35; }
  #komitmenDashboard .kd-metric strong { display:block; margin-top:4px; color:#0f172a; font-size:21px; font-variant-numeric:tabular-nums; line-height:1.2; }
  #komitmenDashboard .kd-scope-note { display:flex; align-items:flex-start; gap:9px; padding:11px 14px; border-top:1px solid #edf1f6; color:#475569; font-size:12px; line-height:1.5; }
  #komitmenDashboard .kd-scope-note[hidden] { display:none !important; }
  #komitmenDashboard .kd-scope-note svg { flex:0 0 17px; margin-top:1px; color:#2563eb; }
  #komitmenDashboard .kd-comparison-wrap { width:100%; min-width:0; overflow:auto; overscroll-behavior:contain; -webkit-overflow-scrolling:touch; scrollbar-width:thin; }
  #komitmenDashboard .kd-comparison-wrap.is-office-scroll { max-height:740px; overflow:auto; }
  #komitmenDashboard .kd-comparison { width:100%; min-width:920px; border-collapse:separate; border-spacing:0; color:#334155; font-size:12px; }
  #komitmenDashboard .kd-comparison th,#komitmenDashboard .kd-comparison td { padding:9px 10px; border-bottom:1px solid #e8edf4; text-align:right; vertical-align:middle; font-variant-numeric:tabular-nums; }
  #komitmenDashboard .kd-comparison th { background:#f5f8fc; color:#475569; font-size:10px; font-weight:800; line-height:1.3; }
  #komitmenDashboard .kd-comparison th:first-child,#komitmenDashboard .kd-comparison td:first-child { position:sticky; left:0; z-index:1; min-width:125px; text-align:left; }
  #komitmenDashboard .kd-comparison th:first-child { z-index:2; background:#f5f8fc; }
  #komitmenDashboard .kd-comparison td:first-child { background:#fff; color:#1e293b; font-weight:800; }
  #komitmenDashboard .kd-comparison tbody th:first-child { background:#fff; color:#1e293b; font-weight:800; }
  #komitmenDashboard .kd-comparison tbody th.kd-metric-name { min-width:95px; background:#fff; color:#475569; text-align:left; }
  #komitmenDashboard .kd-comparison tbody tr.is-consolidated-total > * { background:#eef3f8; color:#1e293b; font-weight:850; }
  #komitmenDashboard .kd-comparison tbody tr.is-consolidated-total th:first-child { background:#e5edf7; }
  #komitmenDashboard .kd-comparison tbody tr:last-child td { border-bottom:0; }
  #komitmenDashboard .kd-delta { display:inline-flex; align-items:center; gap:4px; color:#475569; white-space:nowrap; }
  #komitmenDashboard .kd-comparison td.kd-delta-cell.is-good { color:#15803d; font-weight:800; }
  #komitmenDashboard .kd-comparison td.kd-delta-cell.is-bad { color:#dc2626; font-weight:800; }
  #komitmenDashboard .kd-comparison td.kd-delta-cell.is-neutral { color:#64748b; }
  #komitmenDashboard .kd-comparison-mode { display:flex; flex:0 0 auto; gap:3px; padding:3px; border:1px solid #dce3ec; border-radius:7px; background:#f8fafc; }
  #komitmenDashboard .kd-comparison-mode[hidden] { display:none !important; }
  #komitmenDashboard .kd-comparison-mode button { min-height:30px; padding:5px 10px; border:0; border-radius:5px; background:transparent; color:#64748b; font:inherit; font-size:11px; font-weight:750; cursor:pointer; }
  #komitmenDashboard .kd-comparison-mode button[aria-pressed="true"] { background:#fff; color:#1e3a5f; box-shadow:0 1px 2px #0f172a1a; }
  #komitmenDashboard .kd-empty-detail { padding:18px 14px; color:var(--kd-muted); font-size:11px; text-align:center; }
  #komitmenDashboard .kd-muted { color:var(--kd-muted); }
  #komitmenDashboard .kd-links { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); column-gap:18px; padding:0 14px 8px; }
  #komitmenDashboard .kd-link { display:flex; min-width:0; min-height:52px; align-items:center; justify-content:space-between; gap:10px; padding:8px 2px; border:0; border-bottom:1px solid #e8edf4; border-radius:0; background:transparent; color:inherit; text-decoration:none; transition:color .15s,border-color .15s; }
  #komitmenDashboard .kd-link:hover { border-color:#93c5fd; color:#1d4ed8; }
  #komitmenDashboard .kd-link:focus-visible { outline:2px solid #2563eb; outline-offset:2px; }
  #komitmenDashboard .kd-link-copy { min-width:0; }
  #komitmenDashboard .kd-link strong { display:block; color:#1e3a5f; font-size:11px; font-weight:800; line-height:1.35; }
  #komitmenDashboard .kd-link small { display:block; margin-top:3px; color:var(--kd-muted); font-size:10px; line-height:1.35; }
  #komitmenDashboard .kd-link svg { flex:0 0 16px; color:#2563eb; }
  #komitmenDashboard :is(button,input,select,a):focus-visible { outline:2px solid #2563eb; outline-offset:2px; }
  #komitmenDashboardNavbarFilterPanel :is(button,input,select):focus-visible { outline:2px solid #2563eb; outline-offset:2px; }
  #komitmenDashboardNavbarFilterPanel:not(.hidden) { position:fixed; top:12px; right:auto; z-index:160; display:flex; width:min(720px,calc(100vw - 24px)); max-height:calc(100dvh - 24px); overflow:auto; }
  #komitmenDashboardNavbarFilterPanel .dashboard-navbar-filter__fields { grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px 16px; }
  #komitmenDashboardNavbarFilterPanel .dashboard-navbar-filter__actions { margin:0 -16px -16px; padding:14px 16px 16px; border-top:1px solid #e2e8f0; background:#fff; }
  #komitmenDashboardNavbarFilterPanel .dashboard-navbar-filter__submit { display:inline-flex !important; min-width:146px; min-height:54px; border:0; border-radius:0; background:#111827; box-shadow:none; font-size:13px; }
  #komitmenDashboardNavbarFilterPanel .dashboard-navbar-filter__submit:hover { background:#020617; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboardNavbarFilterPanel .dashboard-navbar-filter__actions { border-color:#334155; background:#0f172a; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboardNavbarFilterPanel .dashboard-navbar-filter__submit { background:#e2e8f0; color:#111827; }
  #komitmenDashboardNavbarFilterPanel .kd-filter-hint { margin:0; color:#64748b; font-size:10px; line-height:1.4; }
  #komitmenDashboardNavbarFilterPanel .kd-filter-hint[hidden] { display:none !important; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard { color:#cbd5e1; background:#0b1220; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-card { border-color:#334155; background:#111827; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-header .mb-page-header__title,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-cycle-title,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-target strong,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-metric strong,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-comparison td:first-child { color:#f1f5f9; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-header .mb-page-header__subtitle,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-cycle-meta,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-target span,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-metric span,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-section-head p,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-scope-note,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-link small { color:#a7b4c5; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-metric { border-color:#334155; background:#0f172a; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-target,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-scope-note { border-color:#334155; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-comparison th { background:#1e293b; color:#e2e8f0; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-comparison th:first-child { background:#1e293b; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-comparison td:first-child { background:#111827; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-comparison tbody tr.is-consolidated-total > * { background:#1e293b; color:#f1f5f9; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-comparison tbody tr.is-consolidated-total th:first-child { background:#27364a; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-comparison td.kd-delta-cell.is-good { color:#4ade80; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-comparison td.kd-delta-cell.is-bad { color:#fb7185; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-comparison td.kd-delta-cell.is-neutral { color:#94a3b8; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-comparison-mode { border-color:#334155; background:#0f172a; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-comparison-mode button[aria-pressed="true"] { background:#1e293b; color:#e2e8f0; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-comparison th,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-comparison td { border-color:#334155; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-link { border-color:#334155; background:transparent; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-link:hover { border-color:#60a5fa; color:#bfdbfe; background:transparent; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-link strong { color:#dbeafe; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-message { border-color:#1e3a5f; border-left-color:#60a5fa; background:#172554; color:#dbeafe; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-message.is-error { border-color:#7f1d1d; border-left-color:#f87171; background:#450a0a; color:#fecaca; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-message.is-empty { border-color:#713f12; border-left-color:#fbbf24; background:#422006; color:#fde68a; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-message.is-success { border-color:#14532d; border-left-color:#4ade80; background:#052e16; color:#bbf7d0; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboardNavbarFilterPanel .kd-filter-hint { color:#a7b4c5; }
  @media (max-width:1023px) {
    #komitmenDashboard .kd-cycle { grid-template-columns:minmax(0,1fr) repeat(2,minmax(110px,.55fr)); }
  }
  @media (max-width:767px) {
    #komitmenDashboard { padding:8px 8px 16px; gap:8px; }
    #komitmenDashboard .kd-header { align-items:flex-start; padding:11px 12px; }
    #komitmenDashboard .kd-header .mb-page-header__title { font-size:17px; }
    #komitmenDashboard .kd-cycle { grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px; padding:11px 12px; }
    #komitmenDashboard .kd-cycle-main { grid-column:1/-1; }
    #komitmenDashboard .kd-target { padding-left:0; border-left:0; }
    #komitmenDashboard .kd-metrics { grid-template-columns:repeat(2,minmax(0,1fr)); padding:0 9px 9px; }
    #komitmenDashboard .kd-links { grid-template-columns:1fr; padding:0 11px 8px; }
    #komitmenDashboard .kd-link { min-height:58px; }
    #komitmenDashboard .kd-comparison-wrap { overflow:visible; }
    #komitmenDashboard .kd-comparison-wrap.is-office-scroll { max-height:740px; overflow:auto; }
    #komitmenDashboard .kd-comparison { min-width:0; }
    #komitmenDashboard .kd-comparison thead { position:absolute; width:1px; height:1px; overflow:hidden; clip-path:inset(50%); white-space:nowrap; }
    #komitmenDashboard .kd-comparison tbody { display:grid; gap:8px; padding:0 9px 9px; }
    #komitmenDashboard .kd-comparison tr { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); overflow:hidden; border:1px solid #e2e8f0; border-radius:7px; }
    #komitmenDashboard .kd-comparison td { display:grid; gap:3px; min-width:0; padding:8px; border:0; border-bottom:1px solid #edf1f6; text-align:left; white-space:normal; overflow-wrap:anywhere; }
    #komitmenDashboard .kd-comparison :is(th,td):first-child { position:static; grid-column:1/-1; padding:9px 10px; border-bottom:1px solid #dce5ef; background:#f5f8fc; }
    #komitmenDashboard .kd-comparison th.kd-metric-name { display:block; grid-column:1/-1; padding:8px 10px; border:0; border-bottom:1px solid #edf1f6; background:#fff; text-align:left; }
    #komitmenDashboard .kd-comparison td:not(:first-child)::before { content:attr(data-label); color:#64748b; font-size:9px; font-weight:750; }
    #komitmenDashboard .kd-comparison .kd-empty-detail { grid-column:1/-1; }
    :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-comparison tr { border-color:#334155; }
    :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-comparison :is(th,td):first-child { border-color:#334155; background:#1e293b; }
    :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-comparison th.kd-metric-name { border-color:#334155; background:#111827; }
    :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-comparison td { border-color:#334155; }
    #komitmenDashboardNavbarFilterPanel:not(.hidden) { right:8px; width:calc(100vw - 16px); padding:12px; }
    #komitmenDashboardNavbarFilterPanel .dashboard-navbar-filter__fields { grid-template-columns:repeat(2,minmax(0,1fr)); gap:8px; }
    #komitmenDashboardNavbarFilterPanel .dashboard-navbar-filter__actions { margin:0 -12px -12px; padding:12px; justify-content:flex-end; }
  }
  @media (max-width:380px) {
    #komitmenDashboard .kd-metrics { grid-template-columns:1fr; }
    #komitmenDashboardNavbarFilterPanel .dashboard-navbar-filter__fields { grid-template-columns:1fr; }
  }
  @media (prefers-reduced-motion:reduce) {
    #komitmenDashboard *,#komitmenDashboard *::before,#komitmenDashboard *::after { scroll-behavior:auto !important; transition:none !important; animation:none !important; }
  }
  #komitmenDashboard { gap:12px; padding:18px; color:#26364c; background:#f1f3f8; }
  #komitmenDashboard .kd-card { border-color:#e3e8ef; border-radius:12px; box-shadow:0 1px 2px rgba(15,23,42,.05); }
  #komitmenDashboard .kd-header { min-height:84px; padding:16px 20px; }
  #komitmenDashboard .kd-header .mb-page-header__title { color:#102f50; font-size:27px; font-weight:800; letter-spacing:-.025em; }
  #komitmenDashboard .kd-header .mb-page-header__subtitle { color:#61768f; font-size:13px; }
  #komitmenDashboard .kd-header-actions { display:flex; align-items:center; gap:10px; }
  #komitmenDashboardNavbarFilterPanel .dashboard-navbar-filter__fields { grid-template-columns:repeat(2,minmax(0,1fr)); }
  #komitmenDashboard .kd-metrics { grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; padding:0; }
  #komitmenDashboard .kd-metric { min-height:128px; padding:17px 18px; border-color:#e3e8ef; border-radius:12px; background:#f8f9fc; box-shadow:0 2px 4px rgba(15,23,42,.06); }
  #komitmenDashboard .kd-metric--kyd { border-left:4px solid #e2a414; }
  #komitmenDashboard .kd-metric span { color:#71829a; font-size:12px; font-weight:650; }
  #komitmenDashboard .kd-metric strong { margin-top:5px; color:#102f50; font-size:27px; line-height:1.2; }
  #komitmenDashboard .kd-metric small { display:block; margin-top:4px; color:#6e8198; font-size:11px; line-height:1.45; }
  #komitmenDashboard .kd-metric-pair { display:flex; align-items:center; gap:10px; white-space:nowrap; }
  #komitmenDashboard .kd-metric-pair i { color:#61768f; font-size:20px; font-style:normal; font-weight:500; }
  #komitmenDashboard .kd-metric-pair .is-met { color:#168252; }
  #komitmenDashboard .kd-metric-pair .is-missed { color:#c83b30; }
  #komitmenDashboard .kd-metric-target { display:flex; align-items:baseline; gap:7px; }
  #komitmenDashboard .kd-metric-target small { color:#526983; font-size:16px; }
  #komitmenDashboard .kd-cycle { grid-template-columns:minmax(0,1fr) repeat(2,minmax(130px,.38fr)); padding:13px 18px; }
  #komitmenDashboard .kd-cycle-title { color:#183553; font-size:14px; }
  #komitmenDashboard .kd-cycle-meta { font-size:11px; }
  #komitmenDashboard .kd-dashboard-grid { display:grid; grid-template-columns:minmax(0,1.8fr) minmax(300px,.92fr); gap:12px; align-items:stretch; }
  #komitmenDashboard .kd-chart-card,
  #komitmenDashboard .kd-attention-card { display:flex; flex-direction:column; height:540px; min-height:0; overflow:hidden; }
  #komitmenDashboard .kd-section-head { padding:14px 16px 10px; }
  #komitmenDashboard .kd-section-head h2 { color:#153554; font-size:15px; }
  #komitmenDashboard .kd-section-head p { color:#71829a; font-size:11px; }
  #komitmenDashboard .kd-chart-head,
  #komitmenDashboard .kd-chart-legend,
  #komitmenDashboard .kd-chart-axis,
  #komitmenDashboard .kd-attention-card > .kd-section-head { flex:0 0 auto; }
  #komitmenDashboard .kd-chart-legend { display:flex; flex-wrap:wrap; gap:15px; padding:0 16px 10px; color:#6c7f96; font-size:10px; }
  #komitmenDashboard .kd-chart-legend button { display:inline-flex; min-height:24px; align-items:center; gap:6px; padding:2px 4px; border:0; border-radius:4px; background:transparent; color:inherit; font:inherit; cursor:pointer; }
  #komitmenDashboard .kd-chart-legend button:hover { background:#edf2f7; }
  #komitmenDashboard .kd-chart-legend button[aria-pressed="false"] { opacity:.48; }
  #komitmenDashboard .kd-chart-legend button[aria-pressed="false"] span { text-decoration:line-through; }
  #komitmenDashboard .kd-chart-legend button:focus-visible { outline:2px solid #5b8ec5; outline-offset:3px; border-radius:2px; }
  #komitmenDashboard .kd-chart-legend i { display:inline-block; width:15px; height:7px; border-radius:2px; background:#9eb4ca; }
  #komitmenDashboard .kd-chart-legend .is-closing { background:#7c91aa; }
  #komitmenDashboard .kd-chart-legend .is-projection { background:#c6cbd0; }
  #komitmenDashboard .kd-chart-legend .is-target { width:2px; height:13px; border-radius:0; background:#e5a20b; }
  #komitmenDashboard .kd-chart-axis { display:grid; grid-template-columns:130px minmax(0,1fr) 55px; gap:8px; padding:0 16px 5px; color:#8795a7; font-size:9px; }
  #komitmenDashboard .kd-chart-axis div { display:flex; justify-content:space-between; }
  #komitmenDashboard .kd-chart-rows { flex:1 1 auto; min-height:0; overflow:auto; padding:0 16px 12px; scrollbar-width:thin; }
  #komitmenDashboard .kd-chart-row { display:grid; grid-template-columns:130px minmax(0,1fr); gap:8px; align-items:center; min-height:53px; padding:6px 0; border-bottom:1px solid #edf0f4; }
  #komitmenDashboard .kd-chart-branch { overflow:hidden; color:#2c3e54; font-size:11px; font-weight:750; text-overflow:ellipsis; white-space:nowrap; }
  #komitmenDashboard .kd-chart-branch small { display:block; margin-top:2px; color:#8190a1; font-size:9px; font-weight:500; }
  #komitmenDashboard .kd-chart-series { display:grid; gap:3px; min-width:0; }
  #komitmenDashboard .kd-chart-measure { display:grid; grid-template-columns:48px minmax(0,1fr) 54px; gap:7px; align-items:center; color:#8795a7; font-size:9px; }
  #komitmenDashboard .kd-chart-value { color:#53667d; font-size:9px; font-variant-numeric:tabular-nums; text-align:right; }
  #komitmenDashboard .kd-chart-track { position:relative; height:8px; overflow:visible; border-radius:2px; background:linear-gradient(to right,transparent 49.7%,#d8dee6 50%,transparent 50.3%),#f0f3f6; }
  #komitmenDashboard .kd-chart-bar { position:absolute; left:0; z-index:1; display:block; max-width:100%; height:6px; border-radius:1px; background:#9eb4ca; }
  #komitmenDashboard .kd-chart-bar.is-actual { top:1px; background:#9eb4ca; }
  #komitmenDashboard .kd-chart-bar.is-closing { top:1px; background:#7c91aa; }
  #komitmenDashboard .kd-chart-bar.is-projection { top:1px; background:#c4c9cf; }
  #komitmenDashboard .kd-chart-bar.is-projection.is-met { background:#168252; }
  #komitmenDashboard .kd-chart-bar.is-projection.is-partial { background:#d39718; }
  #komitmenDashboard .kd-chart-bar.is-projection.is-missed { background:#cf4c40; }
  #komitmenDashboard .kd-chart-target { position:absolute; top:-3px; bottom:-3px; z-index:2; width:0; border-left:2px dashed #e5a20b; }
  #komitmenDashboard .kd-attention-card .kd-section-head { align-items:center; }
  #komitmenDashboard .kd-attention-count { display:inline-flex; min-width:25px; height:25px; align-items:center; justify-content:center; border-radius:50%; background:#eef2f6; color:#53667d; font-size:11px; font-weight:800; }
  #komitmenDashboard .kd-attention-list { flex:1 1 auto; min-height:0; overflow:auto; margin:0; padding:0 14px 6px; list-style:none; scrollbar-width:thin; }
  #komitmenDashboard .kd-chart-actions,
  #komitmenDashboard .kd-attention-actions { display:flex; align-items:center; gap:8px; flex:0 0 auto; }
  #komitmenDashboard .kd-list-toggle { min-height:30px; padding:5px 9px; border:1px solid #dce3ec; border-radius:6px; background:#f8f9fc; color:#315475; font:inherit; font-size:10px; font-weight:750; white-space:nowrap; cursor:pointer; }
  #komitmenDashboard .kd-list-toggle:hover { background:#eef3f8; }
  #komitmenDashboard .kd-list-toggle:focus-visible { outline:2px solid #5b8ec5; outline-offset:2px; }
  #komitmenDashboard .kd-list-toggle[hidden] { display:none !important; }
  #komitmenDashboard .kd-attention-item { display:flex; align-items:center; justify-content:space-between; gap:10px; min-height:68px; padding:10px 4px; border-top:1px solid #e8edf2; }
  #komitmenDashboard .kd-attention-copy { min-width:0; }
  #komitmenDashboard .kd-attention-copy strong { display:block; overflow:hidden; color:#243950; font-size:12px; font-weight:700; text-overflow:ellipsis; white-space:nowrap; }
  #komitmenDashboard .kd-attention-copy small { display:block; margin-top:4px; color:#6e8198; font-size:11px; line-height:1.4; }
  #komitmenDashboard .kd-attention-status { flex:0 0 auto; padding:5px 9px; border-radius:14px; background:#eef2f6; color:#62758b; font-size:10px; font-weight:700; }
  #komitmenDashboard .kd-attention-status.is-pending { background:#fff5db; color:#906313; }
  #komitmenDashboard .kd-attention-status.is-risk { background:#ffebea; color:#b83228; }
  #komitmenDashboard .kd-attention-status.is-good { background:#e8f7ee; color:#167347; }
  #komitmenDashboard .kd-empty { margin:0; padding:18px 16px 22px; color:#77879b; font-size:11px; text-align:center; }
  #komitmenDashboard .kd-empty[hidden] { display:none !important; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard { color:#d0d9e5; background:#0b1220; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-card { border-color:#334155; background:#111827; box-shadow:none; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-header .mb-page-header__title,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-cycle-title,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-metric strong,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-section-head h2,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-attention-copy strong { color:#e7edf5; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-header .mb-page-header__subtitle,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-metric span,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-metric small,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-section-head p,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-chart-legend,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-chart-axis,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-chart-branch,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-attention-copy small { color:#a7b6c9; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-chart-value { color:#b2c0d0; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-metric { border-color:#334155; background:#0f172a; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-list-toggle { border-color:#334155; background:#172033; color:#c9d9ec; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-list-toggle:hover { background:#1e293b; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-chart-row,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-attention-item { border-color:#2c394b; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-chart-track { background:linear-gradient(to right,transparent 49.7%,#4b5563 50%,transparent 50.3%),#1f2937; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-chart-bar.is-projection { background:#9ca3af; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-chart-bar.is-projection.is-met { background:#34d399; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-chart-bar.is-projection.is-partial { background:#fbbf24; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-chart-bar.is-projection.is-missed { background:#fb7185; }
  @media(max-width:1023px) {
    #komitmenDashboard { padding:14px; }
    #komitmenDashboard .kd-metrics { grid-template-columns:repeat(2,minmax(0,1fr)); }
    #komitmenDashboard .kd-dashboard-grid { grid-template-columns:minmax(0,1.35fr) minmax(270px,.9fr); }
    #komitmenDashboard .kd-chart-axis,#komitmenDashboard .kd-chart-row { grid-template-columns:105px minmax(0,1fr); }
    #komitmenDashboard .kd-chart-axis > :last-child { display:none; }
  }
  @media(max-width:767px) {
    #komitmenDashboard { gap:9px; padding:9px 8px 16px; }
    #komitmenDashboard .kd-header { align-items:flex-start; padding:13px; }
    #komitmenDashboard .kd-header .mb-page-header__title { font-size:21px; }
    #komitmenDashboard .kd-header-actions { align-items:flex-end; flex-direction:column; gap:5px; }
    #komitmenDashboard .kd-cycle { grid-template-columns:repeat(2,minmax(0,1fr)); gap:8px; padding:12px; }
    #komitmenDashboard .kd-cycle-main { grid-column:1/-1; }
    #komitmenDashboard .kd-target { padding-left:0; border-left:0; }
    #komitmenDashboard .kd-dashboard-grid { grid-template-columns:1fr; }
    #komitmenDashboard .kd-chart-card,#komitmenDashboard .kd-attention-card { height:auto; min-height:0; overflow:visible; }
    #komitmenDashboard .kd-metric { min-height:108px; padding:13px; }
    #komitmenDashboard .kd-metric strong { font-size:21px; }
    #komitmenDashboard .kd-metric-pair { gap:5px; font-size:18px !important; }
    #komitmenDashboard .kd-metric-pair i { font-size:16px; }
    #komitmenDashboard .kd-metric-target small { font-size:13px; }
    #komitmenDashboard .kd-chart-rows { max-height:420px; overflow:auto; padding:0 11px 10px; }
    #komitmenDashboard .kd-chart-axis { padding:0 11px 5px; }
    #komitmenDashboard .kd-chart-axis,#komitmenDashboard .kd-chart-row { grid-template-columns:94px minmax(0,1fr); gap:6px; }
    #komitmenDashboard .kd-chart-measure { grid-template-columns:40px minmax(0,1fr) 48px; gap:4px; }
    #komitmenDashboardNavbarFilterPanel:not(.hidden) { width:calc(100vw - 16px); right:8px; }
    #komitmenDashboardNavbarFilterPanel .dashboard-navbar-filter__fields { grid-template-columns:repeat(2,minmax(0,1fr)); }
  }
  @media(max-width:380px) {
    #komitmenDashboard { padding-right:6px; padding-left:6px; }
    #komitmenDashboard .kd-header { flex-wrap:wrap; }
    #komitmenDashboard .kd-header-actions { width:100%; align-items:flex-start; flex-direction:row; justify-content:space-between; }
    #komitmenDashboard .kd-metrics { grid-template-columns:repeat(2,minmax(0,1fr)); }
    #komitmenDashboard .kd-metric { min-height:104px; padding:11px; }
    #komitmenDashboard .kd-metric span { font-size:10px; }
    #komitmenDashboard .kd-metric strong { font-size:18px; }
    #komitmenDashboard .kd-metric-pair { font-size:15px !important; }
    #komitmenDashboard .kd-chart-axis,#komitmenDashboard .kd-chart-row { grid-template-columns:82px minmax(0,1fr); }
    #komitmenDashboard .kd-chart-measure { grid-template-columns:33px minmax(0,1fr) 43px; gap:3px; font-size:8px; }
  }
  #komitmenDashboard { gap:14px; padding:18px; color:#09090b; background:transparent; }
  #komitmenDashboard .kd-card { border-color:#e4e4e7; border-radius:8px; background:#fff; box-shadow:none; }
  #komitmenDashboard .kd-header { padding:16px 20px; }
  #komitmenDashboard .kd-header .mb-page-header__title { color:#09090b; font-size:clamp(24px,2.2vw,30px); font-weight:650; letter-spacing:-.035em; }
  #komitmenDashboard .kd-header .mb-page-header__subtitle,
  #komitmenDashboard .kd-cycle-meta,
  #komitmenDashboard .kd-target span,
  #komitmenDashboard .kd-metric span,
  #komitmenDashboard .kd-metric small,
  #komitmenDashboard .kd-section-head p,
  #komitmenDashboard .kd-chart-legend,
  #komitmenDashboard .kd-chart-axis,
  #komitmenDashboard .kd-chart-measure,
  #komitmenDashboard .kd-chart-value,
  #komitmenDashboard .kd-attention-copy small { color:#71717a; }
  #komitmenDashboard .kd-cycle-title,
  #komitmenDashboard .kd-target strong,
  #komitmenDashboard .kd-section-head h2,
  #komitmenDashboard .kd-chart-branch,
  #komitmenDashboard .kd-attention-copy strong { color:#09090b; }
  #komitmenDashboard .kd-metrics { gap:14px; }
  #komitmenDashboard .kd-metric { min-height:132px; padding:14px 18px; border-color:#e4e4e7; border-radius:8px; background:#fff; box-shadow:none; }
  #komitmenDashboard .kd-metric span { font-size:14px; }
  #komitmenDashboard .kd-metric strong { margin-top:5px; color:#09090b; font-size:clamp(28px,2.2vw,34px); font-weight:650; letter-spacing:-.035em; white-space:nowrap; }
  #komitmenDashboard .kd-metric small { margin-top:5px; font-size:12px; }
  #komitmenDashboard .kd-metric strong.kd-metric-pair { display:flex; align-items:center; gap:6px; }
  #komitmenDashboard .kd-metric-pair > span { font-size:clamp(23px,1.9vw,28px); }
  #komitmenDashboard .kd-metric-pair i { font-size:22px; }
  #komitmenDashboard .kd-metric-pair .is-met { color:#15803d; }
  #komitmenDashboard .kd-metric-pair .is-missed { color:#dc2626; }
  #komitmenDashboard .kd-metric-target > span { font-size:32px; }
  #komitmenDashboard .kd-metric-target small { color:#52525b; font-size:15px; }
  #komitmenDashboard .kd-section-head { align-items:center; padding:16px 20px 12px; }
  #komitmenDashboard .kd-section-head h2 { font-size:17px; font-weight:650; }
  #komitmenDashboard .kd-chart-switch { display:flex; gap:2px; padding:3px; border:1px solid #e4e4e7; border-radius:6px; background:#fafafa; }
  #komitmenDashboard .kd-chart-switch button { min-width:42px; min-height:30px; padding:4px 10px; border:0; border-radius:4px; background:transparent; color:#71717a; font:inherit; font-size:12px; font-weight:600; cursor:pointer; }
  #komitmenDashboard .kd-chart-switch button.is-active { background:#fff; color:#09090b; box-shadow:0 1px 2px rgba(24,24,27,.12); }
  #komitmenDashboard .kd-chart-legend span { display:inline-flex; align-items:center; gap:6px; }
  #komitmenDashboard .kd-chart-legend .is-target { height:14px; border-left:2px solid #eab308; background:transparent; }
  #komitmenDashboard .kd-chart-row { position:relative; min-height:58px; grid-template-columns:140px minmax(0,1fr); }
  #komitmenDashboard .kd-chart-row.has-chart-target::after { content:""; position:absolute; top:0; bottom:0; left:var(--kd-chart-target-x,-999px); z-index:3; width:2px; background:#eab308; pointer-events:none; }
  #komitmenDashboard .kd-chart-target { display:none; }
  #komitmenDashboard .kd-chart-branch { color:#18181b; font-size:13px; }
  #komitmenDashboard .kd-chart-track { height:9px; background:linear-gradient(to right,transparent 49.7%,#e4e4e7 50%,transparent 50.3%),#f4f4f5; }
  #komitmenDashboard .kd-chart-bar { height:7px; }
  #komitmenDashboard .kd-attention-copy strong { font-size:14px; }
  #komitmenDashboard .kd-attention-copy small { font-size:13px; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard { color:#e5e7eb; background:transparent; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-card { border-color:#29323e; background:linear-gradient(180deg,#12161d 0%,#0c0f14 100%); box-shadow:inset 0 1px 0 rgba(226,237,248,.045); }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-header .mb-page-header__title,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-cycle-title,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-target strong,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-section-head h2,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-chart-branch,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-attention-copy strong { color:#f8fafc; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-header .mb-page-header__subtitle,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-cycle-meta,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-metric span,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-metric small,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-section-head p,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-chart-legend,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-chart-axis,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-chart-measure,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-chart-value,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-attention-copy small { color:#a9b6c6; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-metric { border-color:#293544; background:linear-gradient(180deg,#141820 0%,#0d1118 100%); }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-metric strong { color:#e5e7eb; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-metric-pair .is-met { color:#34d399; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-metric-pair .is-missed { color:#fb7185; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-chart-switch { border-color:#334155; background:#0c0f14; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-chart-switch button { color:#94a3b8; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-chart-switch button.is-active { background:#1f2937; color:#f8fafc; box-shadow:none; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-chart-legend button:hover { background:#1e293b; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-chart-legend .is-actual { background:#8ab9ff; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-chart-legend .is-projection { background:#9ca3af; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-chart-legend .is-target { border-color:#fbbf24; background:transparent; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-chart-row { border-color:#29323e; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-chart-track { background:linear-gradient(to right,transparent 49.7%,#4b5563 50%,transparent 50.3%),#1f2937; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-chart-bar.is-actual { background:#8ab9ff; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-chart-bar.is-closing { background:#788da8; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-chart-bar.is-projection { background:#9ca3af; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-chart-bar.is-projection.is-met { background:#34d399; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-chart-bar.is-projection.is-missed { background:#fb7185; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-chart-row.has-chart-target::after { background:#fbbf24; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-comparison { color:#e5e7eb; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-comparison th,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-comparison th:first-child { border-color:#334155; background:#1e293b; color:#e2e8f0; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-comparison td { border-color:#334155; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-comparison td:first-child { background:#111827; color:#f8fafc; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-comparison tbody th:first-child { background:#111827; color:#f8fafc; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard .kd-comparison tbody th.kd-metric-name { background:#111827; color:#cbd5e1; }
  @media(max-width:1023px) {
    #komitmenDashboard .kd-metrics { grid-template-columns:repeat(2,minmax(0,1fr)); }
    #komitmenDashboard .kd-dashboard-grid { grid-template-columns:minmax(0,1.35fr) minmax(270px,.9fr); }
    #komitmenDashboard .kd-chart-axis,#komitmenDashboard .kd-chart-row { grid-template-columns:105px minmax(0,1fr); }
    #komitmenDashboard .kd-chart-axis > :last-child { display:none; }
  }
  @media(max-width:767px) {
    #komitmenDashboard { gap:10px; padding:12px 10px 18px; }
    #komitmenDashboard .kd-header { align-items:flex-start; padding:14px; }
    #komitmenDashboard .kd-header .mb-page-header__title { font-size:22px; }
    #komitmenDashboard .kd-header-actions { align-items:flex-end; flex-direction:column; gap:6px; }
    #komitmenDashboard .kd-cycle { grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px; padding:12px; }
    #komitmenDashboard .kd-cycle-main { grid-column:1/-1; }
    #komitmenDashboard .kd-target { padding-left:0; border-left:0; }
    #komitmenDashboard .kd-dashboard-grid { grid-template-columns:1fr; }
    #komitmenDashboard .kd-metric { min-height:136px; padding:16px; }
    #komitmenDashboard .kd-metric strong { font-size:clamp(26px,5vw,34px); white-space:normal; }
    #komitmenDashboard .kd-metric-pair { gap:5px; }
    #komitmenDashboard .kd-metric-pair > span { font-size:20px; }
    #komitmenDashboard .kd-metric-pair i { font-size:16px; }
    #komitmenDashboard .kd-metric-target > span { font-size:30px; }
    #komitmenDashboard .kd-chart-head { align-items:flex-start; }
    #komitmenDashboard .kd-chart-rows,#komitmenDashboard .kd-attention-list { flex:0 1 auto; max-height:420px; min-height:0; overflow:auto; }
    #komitmenDashboard .kd-chart-rows { padding:0 12px 12px; }
    #komitmenDashboard .kd-chart-axis { padding:0 12px 6px; }
    #komitmenDashboard .kd-chart-axis,#komitmenDashboard .kd-chart-row { grid-template-columns:94px minmax(0,1fr); gap:6px; }
    #komitmenDashboard .kd-chart-measure { grid-template-columns:40px minmax(0,1fr) 48px; gap:4px; }
  }
  @media(max-width:380px) {
    #komitmenDashboard .kd-metrics { grid-template-columns:1fr; }
    #komitmenDashboard .kd-chart-axis,#komitmenDashboard .kd-chart-row { grid-template-columns:82px minmax(0,1fr); }
    #komitmenDashboard .kd-chart-measure { grid-template-columns:33px minmax(0,1fr) 43px; gap:3px; }
  }
  #komitmenDashboard .kd-header-actions { flex-direction:row; align-items:flex-end; flex-wrap:wrap; justify-content:flex-end; }
  #komitmenDashboard .kd-chart-card,
  #komitmenDashboard .kd-attention-card { height:auto; min-height:0; overflow:visible; }
  #komitmenDashboard .kd-chart-rows,
  #komitmenDashboard .kd-attention-list { flex:0 0 auto; max-height:none; min-height:0; overflow:visible; }
  #komitmenDashboard .kd-dashboard-grid.is-compact .kd-chart-card,
  #komitmenDashboard .kd-dashboard-grid.is-compact .kd-attention-card { height:auto; min-height:0; overflow:visible; }
  #komitmenDashboard .kd-dashboard-grid.is-compact .kd-chart-rows { flex:0 1 auto; max-height:406px; min-height:0; overflow:auto; scrollbar-width:thin; }
  #komitmenDashboard .kd-dashboard-grid.is-compact .kd-attention-list { flex:0 1 auto; max-height:476px; min-height:0; overflow:auto; scrollbar-width:thin; }
  #komitmenDashboard #komitmenDashboardNavbarFilterToggle { flex:0 0 36px; margin-bottom:1px; }
  #komitmenDashboard .kd-list-toggle { min-height:36px; font-size:11px; }
  @media(max-width:767px) {
    #komitmenDashboard .kd-header-actions { flex-direction:row; align-items:flex-end; justify-content:flex-start; }
    #komitmenDashboard .kd-chart-card,
    #komitmenDashboard .kd-attention-card { height:auto; overflow:visible; }
  }
  #komitmenDashboard .kd-tab-panel { display:flex; min-width:0; flex-direction:column; gap:10px; }
  #komitmenDashboard .kd-tab-panel[hidden] { display:none !important; }
  #komitmenDashboard #kdViewToggle { display:inline-grid; width:36px; height:36px; flex:0 0 36px; place-items:center; padding:0; border:1px solid #2563eb; border-radius:9px; background:#2563eb; color:#fff; cursor:pointer; }
  #komitmenDashboard #kdViewToggle[hidden] { display:none !important; }
  #komitmenDashboard #kdViewToggle svg { width:19px; height:19px; }
  #komitmenDashboard #kdViewToggle:hover { border-color:#1d4ed8; background:#1d4ed8; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard #kdViewToggle { border-color:#2563eb; background:#2563eb; color:#fff; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenDashboard #kdViewToggle:hover { border-color:#1d4ed8; background:#1d4ed8; }
  @media(max-width:767px) {
    #komitmenDashboard .kd-header { flex-direction:row; flex-wrap:nowrap; align-items:flex-start; gap:8px; min-height:0; padding:11px 10px; }
    #komitmenDashboard .kd-header .mb-page-header__copy { flex:1 1 auto; min-width:0; }
    #komitmenDashboard .kd-header .mb-page-header__title { font-size:clamp(16px,4.4vw,19px); line-height:1.15; }
    #komitmenDashboard .kd-header .mb-page-header__subtitle { margin-top:4px; font-size:10px; line-height:1.35; white-space:normal; overflow-wrap:anywhere; }
    #komitmenDashboard .kd-header-actions { flex:0 0 auto; width:auto; align-items:center; justify-content:flex-end; flex-direction:row; flex-wrap:nowrap; gap:5px; margin-left:auto; }
    #komitmenDashboard .kd-header-actions .kd-list-toggle { min-height:34px; padding:4px 7px; font-size:10px; }
    #komitmenDashboard #kdViewToggle,#komitmenDashboard #komitmenDashboardNavbarFilterToggle { width:34px; height:34px; flex:0 0 34px; margin:0; }
  }
  @media(max-width:380px) {
    #komitmenDashboard .kd-header { padding:9px 8px; gap:5px; }
    #komitmenDashboard .kd-header .mb-page-header__title { font-size:16px; }
    #komitmenDashboard .kd-header .mb-page-header__subtitle { font-size:9px; }
    #komitmenDashboard .kd-header-actions { gap:4px; }
    #komitmenDashboard .kd-header-actions .kd-list-toggle { min-height:32px; padding:3px 5px; font-size:9px; }
    #komitmenDashboard #kdViewToggle,#komitmenDashboard #komitmenDashboardNavbarFilterToggle { width:32px; height:32px; flex-basis:32px; }
  }
  @media(max-width:767px) {
    #komitmenDashboard .kd-metrics { gap:8px; }
    #komitmenDashboard .kd-metric { min-height:0; padding:10px 11px; }
    #komitmenDashboard .kd-metric span { font-size:12px; line-height:1.25; }
    #komitmenDashboard .kd-metric strong { margin-top:3px; font-size:clamp(22px,5.5vw,25px); line-height:1.1; }
    #komitmenDashboard .kd-metric small { margin-top:3px; font-size:10px; line-height:1.3; }
    #komitmenDashboard .kd-metric-pair { gap:3px; }
    #komitmenDashboard .kd-metric-pair > span { font-size:clamp(15px,4vw,18px); }
    #komitmenDashboard .kd-metric-pair i { font-size:14px; }
    #komitmenDashboard .kd-metric-target > span { font-size:26px; }
    #komitmenDashboard .kd-metric-target small { font-size:12px; }
  }
</style>

<div id="komitmenDashboard" class="mb-report-page">
  <header class="mb-page-header kd-card kd-header">
    <div class="mb-page-header__copy">
      <h1 class="mb-page-header__title">Dashboard Komitmen</h1>
      <p id="kdAppliedContext" class="mb-page-header__subtitle">Memuat periode dan cakupan cabang.</p>
    </div>
    <div class="kd-header-actions">
      <button id="kdViewToggle" type="button" aria-controls="kdOverviewPanel kdComparisonPanel" aria-pressed="false" aria-label="Tampilkan perbandingan" title="Tampilkan perbandingan">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 7h13m0 0-3-3m3 3-3 3"></path><path d="M17 17H4m0 0 3 3m-3-3 3-3"></path></svg>
      </button>
      <button id="kdRowsToggle" class="kd-list-toggle" type="button" aria-expanded="false" aria-label="Tampilkan semua data di kedua kartu" hidden>Semua</button>
    </div>
  </header>

  <p id="kdMessage" class="kd-message" role="status" aria-live="polite">Memuat actual dan komitmen…</p>

  <div id="kdOverviewPanel" class="kd-tab-panel" role="region" aria-label="Ringkasan Dashboard Komitmen">
  <section id="kdCycleSection" class="kd-card kd-cycle" aria-labelledby="kdCycleSectionTitle">
    <div class="kd-cycle-main">
      <span class="kd-eyebrow">Status input komitmen bulanan</span>
      <h2 id="kdCycleSectionTitle" class="kd-cycle-title"><span id="kdCycleTitle">Memuat status input...</span><span id="kdCycleBadge" class="kd-status">Memuat</span></h2>
      <p id="kdSnapshotMeta" class="kd-cycle-meta">Tanggal closing dan actual akan tampil setelah posisi dimuat.</p>
    </div>
    <div class="kd-target" id="kdTargetRrWrap"><span>Target RR</span><strong id="kdTargetRr">-</strong></div>
    <div class="kd-target" id="kdTargetNplWrap"><span>Batas NPL</span><strong id="kdTargetNpl">-</strong></div>
  </section>

  <section class="kd-metrics" aria-label="Ringkasan actual dan komitmen">
    <article class="kd-metric kd-metric--kyd">
      <span>Total KYD actual</span><strong id="kdActualKyd">-</strong>
      <small id="kdActualKydNote">Menunggu data posisi.</small>
    </article>
    <article class="kd-metric">
      <span>RR actual → proyeksi EOM</span>
      <strong class="kd-metric-pair"><span id="kdActualRr">-</span><i aria-hidden="true">→</i><span id="kdProjectionRr">-</span></strong>
      <small id="kdRrNote">Menunggu komitmen periode ini.</small>
    </article>
    <article class="kd-metric">
      <span>NPL actual → proyeksi EOM</span>
      <strong class="kd-metric-pair"><span id="kdActualNpl">-</span><i aria-hidden="true">→</i><span id="kdProjectionNpl">-</span></strong>
      <small id="kdNplNote">Saldo NPL proyeksi <b id="kdProjectionNplBalance">-</b></small>
    </article>
    <article class="kd-metric">
      <span>Cabang actual mencapai 2 target</span>
      <strong class="kd-metric-target"><span id="kdTargetsMet">-</span><small id="kdActualTargetCount">/ - cabang actual</small></strong>
    </article>
  </section>

  <div id="kdDashboardGrid" class="kd-dashboard-grid">
    <section class="kd-card kd-chart-card" aria-labelledby="kdChartTitle">
      <div class="kd-section-head kd-chart-head">
        <div class="kd-chart-copy"><h2 id="kdChartTitle">RR per cabang, actual vs proyeksi EOM</h2><p id="kdChartNote">Garis menandai target periode.</p></div>
        <div class="kd-chart-actions">
          <div class="kd-chart-switch" role="group" aria-label="Pilih metrik grafik">
            <button type="button" data-chart-metric="rr" aria-pressed="true">RR</button>
            <button type="button" data-chart-metric="npl" aria-pressed="false">NPL</button>
          </div>
        </div>
      </div>
      <div class="kd-chart-legend" role="group" aria-label="Pilih seri grafik yang ditampilkan">
        <button type="button" data-chart-series="closing" aria-pressed="true"><i class="is-closing" aria-hidden="true"></i><span id="kdLegendClosing">Closing M-1</span></button>
        <button type="button" data-chart-series="actual" aria-pressed="true"><i class="is-actual" aria-hidden="true"></i><span id="kdLegendActual">RR actual</span></button>
        <button type="button" data-chart-series="projection" aria-pressed="true"><i class="is-projection" aria-hidden="true"></i><span id="kdLegendProjection">RR proyeksi EOM</span></button>
        <button type="button" data-chart-series="target" aria-pressed="true"><i class="is-target" aria-hidden="true"></i><span id="kdLegendTarget">Target RR</span></button>
      </div>
      <div class="kd-chart-axis" aria-hidden="true"><span></span><div id="kdChartAxisLabels"><span>0%</span><span>50%</span><span>100%</span></div><span></span></div>
      <div id="kdChartRows" class="kd-chart-rows" role="list" aria-label="Closing, RR actual dan proyeksi per cabang"></div>
      <p id="kdChartEmpty" class="kd-empty" hidden>Belum ada angka RR untuk filter ini.</p>
    </section>

    <section class="kd-card kd-attention-card" aria-labelledby="kdAttentionTitle">
      <div class="kd-section-head">
        <div><h2 id="kdAttentionTitle">Perlu perhatian</h2><p id="kdAttentionNote">Cabang tanpa posisi, simulasi, atau yang belum mencapai target.</p></div>
        <div class="kd-attention-actions">
          <span id="kdAttentionCount" class="kd-attention-count">0</span>
        </div>
      </div>
      <ul id="kdAttentionList" class="kd-attention-list" aria-live="polite"></ul>
      <p id="kdAttentionEmpty" class="kd-empty" hidden>Tidak ada cabang yang perlu perhatian pada periode ini.</p>
    </section>
  </div>
  </div>

  <div id="kdComparisonPanel" class="kd-tab-panel" role="region" aria-label="Perbandingan Korwil dan Kantor" hidden>
  <section id="kdBranchPanel" class="kd-card" aria-labelledby="kdBranchTitle" hidden>
    <div class="kd-section-head">
      <div><h2 id="kdBranchTitle">Perbandingan posisi cabang</h2><p id="kdBranchMeta">Nilai memakai definisi per cabang yang sama dengan Rekap Komitmen.</p></div>
      <div id="kdComparisonMode" class="kd-comparison-mode" role="group" aria-label="Tampilan perbandingan" hidden>
        <button type="button" data-comparison-mode="korwil" aria-pressed="true">Korwil</button>
        <button type="button" data-comparison-mode="office" aria-pressed="false">Kantor</button>
      </div>
    </div>
    <div id="kdComparisonWrap" class="kd-comparison-wrap">
      <table class="kd-comparison" aria-label="Perbandingan closing, proyeksi, dan actual per Korwil atau kantor">
        <thead><tr><th scope="col">Korwil / Kantor</th><th scope="col">Metrik</th><th scope="col">Closing M-1</th><th scope="col">Proyeksi EOM</th><th scope="col">Actual</th><th scope="col">Actual vs komitmen</th><th scope="col">Actual vs closing</th></tr></thead>
        <tbody id="kdComparisonRows"></tbody>
      </table>
    </div>
  </section>

  <section class="kd-card" aria-labelledby="kdLinksTitle">
    <div class="kd-section-head">
      <div><h2 id="kdLinksTitle">Lanjut ke halaman terkait</h2><p>Gunakan halaman laporan untuk rincian dan halaman komitmen untuk aksi.</p></div>
    </div>
    <nav id="kdLinks" class="kd-links" aria-label="Halaman actual dan komitmen">
      <?php foreach ($kdLinks as $link): ?>
        <?php if (!$kdHasPageAccess($link['slug'])) continue; ?>
        <a class="kd-link" href="<?= htmlspecialchars($kdBaseUrl . '/' . $link['slug'], ENT_QUOTES, 'UTF-8') ?>"<?= $link['slug'] === 'komitmen_kalkulator' ? ' id="kdCalculatorLink"' : '' ?>>
          <span class="kd-link-copy"><strong><?= htmlspecialchars($link['title'], ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars($link['description'], ENT_QUOTES, 'UTF-8') ?></small></span>
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"></path></svg>
        </a>
      <?php endforeach; ?>
    </nav>
  </section>
  </div>
</div>

<script>
(() => {
  const el = id => document.getElementById(id);
  const apiBase = `${window.BASE_APP || ''}/api/komitmen`;
  const apiCall = (url, options = {}) => window.apiFetch
    ? window.apiFetch(url, options)
    : fetch(url, { credentials: 'include', ...options });
  const number = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
  const state = { data: null, applied: null, optionsPeriod: '', busy: false, filterAbort: null, chartMetric: 'rr', chartItems: [], attentionItems: [], showAllRows: false, activeDashboardTab: 'summary', branchOnlyView: false, comparisonMode: 'korwil', comparisonScope: '', chartSeries: { closing: true, actual: true, projection: true, target: true } };
  const filterPanel = el('komitmenDashboardNavbarFilterPanel');
  const filterToggle = el('komitmenDashboardNavbarFilterToggle');
  const filterForm = filterPanel;

  function alignChartTargetLines() {
    for (const row of el('kdChartRows').querySelectorAll('.kd-chart-row.has-chart-target')) {
      const track = row.querySelector('.kd-chart-track');
      if (!track) continue;
      const ratio = Number(row.dataset.targetRatio);
      const x = track.getBoundingClientRect().left - row.getBoundingClientRect().left + track.clientWidth * ratio;
      row.style.setProperty('--kd-chart-target-x', x + 'px');
    }
  }
  const chartTargetObserver = typeof ResizeObserver === 'function'
    ? new ResizeObserver(alignChartTargetLines)
    : null;
  if (chartTargetObserver) chartTargetObserver.observe(el('kdChartRows'));
  window.addEventListener('resize', alignChartTargetLines, { passive: true });

  function money(value) {
    const amount = Number(value);
    return value == null || !Number.isFinite(amount) ? '-' : number.format(amount);
  }
  function compactMoney(value) {
    const amount = Number(value);
    if (value == null || !Number.isFinite(amount)) return '-';
    const absolute = Math.abs(amount);
    if (absolute >= 1e12) return `Rp ${(amount / 1e12).toLocaleString('en-US', { minimumFractionDigits:3, maximumFractionDigits:3 })} T`;
    if (absolute >= 1e6) return `Rp ${(amount / 1e6).toLocaleString('en-US', { minimumFractionDigits:2, maximumFractionDigits:2 })} M`;
    return `Rp ${money(amount)}`;
  }
  function percent(value) {
    const ratio = Number(value);
    return value == null || !Number.isFinite(ratio) ? '-' : `${(ratio * 100).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}%`;
  }
  function signedMoney(value) {
    if (value == null || !Number.isFinite(Number(value))) return '-';
    const delta = Number(value);
    return `${delta > 0 ? '↑' : delta < 0 ? '↓' : '→'} ${money(Math.abs(delta))}`;
  }
  function signedPercent(value) {
    if (value == null || !Number.isFinite(Number(value))) return '-';
    const delta = Number(value);
    const amount = (Math.abs(delta) * 100).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    return `${delta > 0 ? '↑' : delta < 0 ? '↓' : '→'} ${amount}%`;
  }
  function summarize(position) {
    if (!position || !Number(position.row_count || 0)) return null;
    const l = Number(position.l || 0);
    const dp = Number(position.dp || 0);
    const kl = Number(position.kl || 0);
    const d = Number(position.d || 0);
    const m = Number(position.m || 0);
    const kyd = l + dp + kl + d + m;
    const npl = kl + d + m;
    return {
      kyd,
      dpd0: Number(position.dpd0 || 0),
      nplBalance: npl,
      rr: kyd > 0 ? Number(position.dpd0 || 0) / kyd : null,
      npl: kyd > 0 ? npl / kyd : null,
    };
  }
  function summarizeProjection(record) {
    const balances = record?.projection?.balances;
    const ratios = record?.projection?.ratios;
    if (!balances || !ratios) return null;
    const kyd = Number(balances.kyd);
    const dpd0 = balances.dpd0 == null ? (ratios.rr == null ? null : Number(ratios.rr) * kyd) : Number(balances.dpd0);
    const nplBalance = balances.npl == null ? (ratios.npl == null ? null : Number(ratios.npl) * kyd) : Number(balances.npl);
    return {
      kyd, dpd0, nplBalance,
      rr: kyd > 0 && dpd0 != null ? dpd0 / kyd : null,
      npl: kyd > 0 && nplBalance != null ? nplBalance / kyd : null,
    };
  }
  function dateLabel(value) {
    const parts = String(value || '').split('-');
    return parts.length === 3 ? `${parts[2]}-${parts[1]}-${parts[0]}` : '-';
  }
  function periodLabel(value) {
    if (!/^\d{4}-\d{2}$/.test(String(value || ''))) return '-';
    const [year, month] = value.split('-').map(Number);
    return new Intl.DateTimeFormat('id-ID', { month: 'long', year: 'numeric', timeZone: 'UTC' }).format(new Date(Date.UTC(year, month - 1, 1)));
  }
  function branchName(data, code) {
    if (code === 'ALL') return 'Konsolidasi';
    const branch = (data?.branches || []).find(item => String(item.code).padStart(3, '0') === String(code).padStart(3, '0'));
    return `${String(code || '').padStart(3, '0')} · ${branch?.name || 'Cabang'}`;
  }
  function setMessage(message, kind = 'success') {
    const box = el('kdMessage');
    box.textContent = message || '';
    box.hidden = !message;
    box.classList.toggle('is-error', kind === 'error');
    box.classList.toggle('is-empty', kind === 'empty');
    box.classList.toggle('is-success', kind === 'success');
    box.dataset.state = kind;
  }
  function setDateBounds(month) {
    const input = el('kdActualDate');
    if (!/^\d{4}-\d{2}$/.test(String(month || ''))) {
      input.removeAttribute('min');
      input.removeAttribute('max');
      return;
    }
    const year = Number(month.slice(0, 4));
    const monthNumber = Number(month.slice(5, 7));
    const lastDay = new Date(year, monthNumber, 0).getDate();
    input.min = `${month}-01`;
    input.max = `${month}-${String(lastDay).padStart(2, '0')}`;
    if (input.value && (input.value < input.min || input.value > input.max)) input.value = '';
  }
  function addOption(select, value, label) {
    const option = document.createElement('option');
    option.value = value;
    option.textContent = label;
    select.append(option);
  }
  function setBranchOptions(data) {
    const select = el('kdBranch');
    select.replaceChildren();
    if (data.allow_branch_selection) {
      addOption(select, 'ALL', 'Konsolidasi');
      addOption(select, 'KORWIL:SEMARANG', 'Korwil Semarang');
      addOption(select, 'KORWIL:SOLO', 'Korwil Solo');
      addOption(select, 'KORWIL:BANYUMAS', 'Korwil Banyumas');
      addOption(select, 'KORWIL:PEKALONGAN', 'Korwil Pekalongan');
    }
    for (const branch of (data.branches || [])) {
      const code = String(branch.code).padStart(3, '0');
      addOption(select, code, `${code} · ${branch.name}`);
    }
    const selected = data.selected_korwil ? `KORWIL:${data.selected_korwil}` : (data.selected_branch || (data.allow_branch_selection ? 'ALL' : select.options[0]?.value || ''));
    select.value = Array.from(select.options).some(option => option.value === selected) ? selected : (select.options[0]?.value || '');
    select.disabled = !data.allow_branch_selection;
  }
  function setFilterBusy(busy) {
    state.busy = busy;
    for (const id of ['kdPeriod', 'kdBranch', 'kdActualDate']) el(id).disabled = busy || (id === 'kdBranch' && !state.data?.allow_branch_selection);
    el('komitmenDashboardApplyFilter').disabled = busy;
    if (filterToggle) filterToggle.disabled = busy;
  }
  function buildMetricRow(office, label, type, closing, projection, actual) {
    const tr = document.createElement('tr');
    const cells = [
      { value: office, name: 'Korwil / Kantor' },
      { value: label, name: 'Metrik' },
      { value: type === 'money' ? money(closing?.kyd) : percent(closing?.[type]), name: 'Closing M-1' },
      { value: type === 'money' ? money(projection?.kyd) : percent(projection?.[type]), name: 'Proyeksi EOM' },
      { value: type === 'money' ? money(actual?.kyd) : percent(actual?.[type]), name: 'Actual' },
      { value: type === 'money' ? signedMoney(actual && projection ? actual.kyd - projection.kyd : null) : signedPercent(actual && projection && actual[type] != null && projection[type] != null ? actual[type] - projection[type] : null), name: 'Actual vs komitmen' },
      { value: type === 'money' ? signedMoney(actual && closing ? actual.kyd - closing.kyd : null) : signedPercent(actual && closing && actual[type] != null && closing[type] != null ? actual[type] - closing[type] : null), name: 'Actual vs closing' },
    ];
    cells.forEach((item, index) => {
      const cell = document.createElement(index < 2 ? 'th' : 'td');
      if (index < 2) cell.scope = 'row';
      else cell.dataset.label = item.name;
      if (index === 1) cell.className = 'kd-metric-name';
      cell.textContent = item.value;
      if (item.value === '-') cell.classList.add('kd-muted');
      if (index === 5 || index === 6) {
        cell.classList.add('kd-delta-cell');
        const baseline = index === 5 ? projection : closing;
        const delta = actual && baseline
          ? type === 'money' ? Number(actual.kyd) - Number(baseline.kyd) : Number(actual[type]) - Number(baseline[type])
          : null;
        if (delta != null && Number.isFinite(delta)) {
          const favorable = type === 'npl' ? delta < 0 : delta > 0;
          cell.classList.add(delta === 0 ? 'is-neutral' : favorable ? 'is-good' : 'is-bad');
        }
      }
      tr.append(cell);
    });
    return tr;
  }
  function renderBranchComparison(data) {
    const panel = el('kdBranchPanel');
    const branch = data.selected_branch || 'ALL';
    const rows = Array.isArray(data.rows) ? data.rows : [];
    const isAllBranches = branch === 'ALL' && !data.selected_korwil;
    const isKorwil = branch === 'ALL' && !!data.selected_korwil;
    const korwil = data.selected_korwil ? data.selected_korwil.charAt(0) + data.selected_korwil.slice(1).toLowerCase() : '';
    const scope = `${data.period || ''}|${data.selected_korwil || branch}`;
    if (scope !== state.comparisonScope) {
      state.comparisonScope = scope;
      state.comparisonMode = isAllBranches ? 'korwil' : 'office';
    }
    const showModeSwitch = isAllBranches || isKorwil;
    const officeMode = state.comparisonMode === 'office';
    const modeSwitch = el('kdComparisonMode');
    const comparisonWrap = el('kdComparisonWrap');
    const comparisonTable = comparisonWrap.querySelector('table');
    modeSwitch.hidden = !showModeSwitch;
    comparisonWrap.classList.toggle('is-office-scroll', isAllBranches && officeMode);
    comparisonTable.classList.toggle('is-office-view', officeMode);
    for (const button of modeSwitch.querySelectorAll('[data-comparison-mode]')) {
      const selected = button.dataset.comparisonMode === state.comparisonMode;
      button.setAttribute('aria-pressed', String(selected));
    }
    panel.hidden = false;
    const body = el('kdComparisonRows');
    body.replaceChildren();
    el('kdBranchTitle').textContent = isAllBranches ? 'Konsolidasi' : isKorwil ? `Korwil ${korwil}` : branchName(data, branch);
    const row = rows.find(item => String(item.branch_code).padStart(3, '0') === String(branch).padStart(3, '0'));
    if ((isAllBranches || isKorwil) && !rows.length) {
      el('kdBranchMeta').textContent = `Closing ${dateLabel(data.closing_date)} · actual s.d. ${dateLabel(data.actual_date_selected)} · proyeksi ${dateLabel(data.projection_date)}.`;
      const tr = document.createElement('tr');
      const td = document.createElement('td');
      td.colSpan = 7;
      td.className = 'kd-empty-detail';
      td.textContent = 'Belum ada kantor dalam cakupan dan periode yang dipilih.';
      tr.append(td);
      body.append(tr);
      return;
    }
    if (!isAllBranches && !isKorwil && !row) {
      el('kdBranchMeta').textContent = `Closing ${dateLabel(data.closing_date)} · actual s.d. ${dateLabel(data.actual_date_selected)} · proyeksi ${dateLabel(data.projection_date)}.`;
      const tr = document.createElement('tr');
      const td = document.createElement('td');
      td.colSpan = 7;
      td.className = 'kd-empty-detail';
      td.textContent = 'Belum ada data posisi untuk cabang dan tanggal yang dipilih.';
      tr.append(td);
      body.append(tr);
      return;
    }
    const summarizeRows = (sourceRows, key) => {
      const values = sourceRows.map(item => key === 'commitment' ? summarizeProjection(item?.[key]) : summarize(item?.[key])).filter(Boolean);
      if (!values.length) return null;
      const kyd = values.reduce((sum, item) => sum + Number(item.kyd || 0), 0);
      const dpd0 = values.reduce((sum, item) => sum + Number(item.dpd0 || 0), 0);
      const nplBalance = values.reduce((sum, item) => sum + Number(item.nplBalance || 0), 0);
      return { kyd, dpd0, nplBalance, rr: kyd > 0 ? dpd0 / kyd : null, npl: kyd > 0 ? nplBalance / kyd : null };
    };
    const snapshot = row?.actual_date ? ` (${dateLabel(row.actual_date)})` : '';
    el('kdBranchMeta').textContent = `Closing ${dateLabel(data.closing_date)} · actual s.d. ${dateLabel(data.actual_date_selected)}${snapshot} · proyeksi ${dateLabel(data.projection_date)}.`;
    const appendGroupRows = (office, sourceRows, aggregate) => {
      const closing = aggregate ? summarizeRows(sourceRows, 'closing') : summarize(sourceRows[0]?.closing);
      const projection = aggregate ? summarizeRows(sourceRows, 'commitment') : summarizeProjection(sourceRows[0]?.commitment);
      const actual = aggregate ? summarizeRows(sourceRows, 'actual') : summarize(sourceRows[0]?.actual);
      const metricRows = [
        buildMetricRow(office, 'Total KYD', 'money', closing, projection, actual),
        buildMetricRow(office, 'RR', 'rr', closing, projection, actual),
        buildMetricRow(office, 'NPL Gross', 'npl', closing, projection, actual),
      ];
      if (office === 'Konsolidasi') metricRows.forEach(item => item.classList.add('is-consolidated-total'));
      body.append(...metricRows);
    };
    if (isAllBranches) appendGroupRows('Konsolidasi', rows, true);
    if (isAllBranches && !officeMode) {
      const korwilGroups = new Map();
      for (const item of rows) {
        const code = item.korwil_code || 'OTHER';
        if (!korwilGroups.has(code)) korwilGroups.set(code, { label: item.korwil_name || 'Korwil lain', rows: [] });
        korwilGroups.get(code).rows.push(item);
      }
      for (const group of korwilGroups.values()) appendGroupRows(group.label, group.rows, true);
    } else if (isAllBranches || isKorwil) {
      if (officeMode) {
        for (const item of rows) appendGroupRows(branchName(data, item.branch_code), [item], false);
      } else {
        appendGroupRows(`Korwil ${korwil}`, rows, true);
      }
    } else {
      appendGroupRows(branchName(data, branch), [row], false);
    }
  }
  function renderChart(chart = [], reset = true) {
    const host = el('kdChartRows');
    if (reset) {
      state.chartItems = Array.isArray(chart) ? chart : [];
      state.showAllRows = false;
    }
    const metric = state.chartMetric === 'npl' ? 'npl' : 'rr';
    const config = metric === 'npl'
      ? { label:'NPL', closing:'closing_npl', actual:'actual_npl', projection:'projection_npl', target:'target_npl', met:'npl_met', targetLabel:'Batas NPL' }
      : { label:'RR', closing:'closing_rr', actual:'actual_rr', projection:'projection_rr', target:'target_rr', met:'rr_met', targetLabel:'Target RR' };
    const chartScale = metric === 'npl' ? 0.5 : 1;
    const chartPercent = value => Math.max(0, Math.min(100, Number(value) / chartScale * 100));
    host.replaceChildren();
    el('kdChartTitle').textContent = config.label + ' per cabang, closing, actual, dan proyeksi EOM';
    host.setAttribute('aria-label', config.label + ' closing, actual, dan proyeksi per cabang');
    const axisLabels = el('kdChartAxisLabels').children;
    axisLabels[1].textContent = metric === 'npl' ? '25%' : '50%';
    axisLabels[2].textContent = metric === 'npl' ? '50%' : '100%';
    el('kdLegendActual').textContent = config.label + ' actual';
    el('kdLegendProjection').textContent = config.label + ' proyeksi EOM';
    el('kdLegendClosing').textContent = 'Closing M-1';
    el('kdLegendTarget').textContent = config.targetLabel;
    el('kdChartEmpty').textContent = 'Belum ada angka ' + config.label + ' untuk filter ini.';
    for (const button of document.querySelectorAll('[data-chart-metric]')) {
      const selected = button.dataset.chartMetric === metric;
      button.classList.toggle('is-active', selected);
      button.setAttribute('aria-pressed', String(selected));
    }
    for (const button of document.querySelectorAll('[data-chart-series]')) {
      button.setAttribute('aria-pressed', String(state.chartSeries[button.dataset.chartSeries]));
    }
    const cycle = state.data?.selected_cycle;
    const cycleTarget = cycle ? Number(cycle[metric === 'npl' ? 'target_npl' : 'target_rr']) / 100 : null;
    const hasBranchOverrides = cycleTarget != null && state.chartItems.some(item =>
      item[config.target] != null && Math.abs(Number(item[config.target]) - cycleTarget) > 0.000001
    );
    el('kdChartNote').textContent = cycle
      ? (hasBranchOverrides
        ? config.targetLabel + ' mengikuti target umum atau target khusus masing-masing cabang.'
        : config.targetLabel + ' ' + percent(cycleTarget) + ' untuk periode ini.')
      : config.targetLabel + ' tampil setelah input bulanan dibuka.';
    const rows = state.chartItems.filter(item => item[config.closing] != null || item[config.actual] != null || item[config.projection] != null);
    const visibleRows = rows;
    updateRowsToggle();
    el('kdChartEmpty').hidden = rows.length > 0;
    for (const item of visibleRows) {
      const row = document.createElement('div');
      row.className = 'kd-chart-row';
      row.setAttribute('role', 'listitem');
      const target = item[config.target];
      if (state.chartSeries.target && target != null && Number.isFinite(Number(target))) {
        row.classList.add('has-chart-target');
        row.dataset.targetRatio = String(chartPercent(target) / 100);
      }
      const branch = document.createElement('div');
      branch.className = 'kd-chart-branch';
      branch.textContent = item.branch_name || `Cabang ${item.branch_code}`;
      const code = document.createElement('small');
      code.textContent = String(item.branch_code || '').padStart(3, '0');
      branch.append(code);
      const series = document.createElement('div');
      series.className = 'kd-chart-series';
      for (const [label, value, tone] of [
        ['Closing', item[config.closing], 'closing'],
        ['Actual', item[config.actual], 'actual'],
        ['Proyeksi', item[config.projection], 'projection'],
      ]) {
        const measure = document.createElement('div');
        measure.className = 'kd-chart-measure';
        measure.hidden = !state.chartSeries[tone];
        const caption = document.createElement('span');
        caption.textContent = label;
        const track = document.createElement('div');
        track.className = 'kd-chart-track';
        track.setAttribute('aria-hidden', 'true');
        if (state.chartSeries.target && target != null && Number.isFinite(Number(target))) {
          const target = document.createElement('i');
          target.className = 'kd-chart-target';
          target.style.left = `${chartPercent(item[config.target])}%`;
          track.append(target);
        }
        if (value != null && Number.isFinite(Number(value))) {
          const bar = document.createElement('i');
          bar.className = `kd-chart-bar is-${tone}`;
          if (tone === 'projection' && item[config.met] != null) bar.classList.add(item[config.met] ? 'is-met' : 'is-missed');
          bar.style.width = `${chartPercent(value)}%`;
          track.append(bar);
        }
        const result = document.createElement('strong');
        result.className = 'kd-chart-value';
        result.textContent = percent(value);
        measure.append(caption, track, result);
        series.append(measure);
      }
      row.append(branch, series);
      host.append(row);
    }
    requestAnimationFrame(alignChartTargetLines);
  }
  function installChartControls() {
    for (const button of document.querySelectorAll('[data-chart-metric]')) {
      button.addEventListener('click', () => {
        state.chartMetric = button.dataset.chartMetric === 'npl' ? 'npl' : 'rr';
        renderChart(state.chartItems, false);
      });
    }
    for (const button of document.querySelectorAll('[data-chart-series]')) {
      button.addEventListener('click', () => {
        const series = button.dataset.chartSeries;
        state.chartSeries[series] = !state.chartSeries[series];
        renderChart(state.chartItems, false);
      });
    }
    for (const button of document.querySelectorAll('[data-comparison-mode]')) {
      button.addEventListener('click', () => {
        state.comparisonMode = button.dataset.comparisonMode === 'office' ? 'office' : 'korwil';
        if (state.data) renderBranchComparison(state.data);
      });
    }
  }
  function renderAttention(items = [], reset = true) {
    const host = el('kdAttentionList');
    host.replaceChildren();
    if (reset) {
      state.attentionItems = Array.isArray(items) ? items : [];
      state.showAllRows = false;
    }
    const attentionItems = state.attentionItems;
    const visibleItems = attentionItems;
    el('kdAttentionCount').textContent = number.format(attentionItems.length);
    el('kdAttentionEmpty').hidden = attentionItems.length > 0;
    updateRowsToggle();
    for (const item of visibleItems) {
      const row = document.createElement('li');
      row.className = 'kd-attention-item';
      const copy = document.createElement('div');
      copy.className = 'kd-attention-copy';
      const name = document.createElement('strong');
      name.textContent = item.branch_name || `Cabang ${item.branch_code}`;
      const status = document.createElement('small');
      status.textContent = item.status || 'Periksa data komitmen';
      copy.append(name, status);
      const badge = document.createElement('span');
      badge.className = `kd-attention-status is-${['empty','pending','risk'].includes(item.kind) ? item.kind : 'empty'}`;
      badge.textContent = item.kind === 'risk' ? 'target' : item.kind === 'pending' ? 'belum' : 'data';
      row.append(copy, badge);
      host.append(row);
    }
  }
  function updateRowsToggle() {
    const toggle = el('kdRowsToggle');
    const chartCount = state.chartItems.filter(item => item.closing_rr != null || item.actual_rr != null || item.projection_rr != null || item.closing_npl != null || item.actual_npl != null || item.projection_npl != null).length;
    const attentionCount = state.attentionItems.length;
    const consolidated = state.data?.selected_branch === 'ALL' && state.data?.allow_branch_selection;
    const hasMore = Math.max(chartCount, attentionCount) > 7;
    el('kdDashboardGrid').classList.toggle('is-compact', !state.showAllRows && consolidated && hasMore);
    toggle.hidden = state.activeDashboardTab !== 'summary' || !consolidated || !hasMore;
    toggle.textContent = state.showAllRows ? '7 saja' : 'Semua';
    toggle.setAttribute('aria-expanded', String(state.showAllRows));
    toggle.setAttribute('aria-label', state.showAllRows ? 'Tampilkan 7 data pada kedua kartu' : `Tampilkan semua data pada kedua kartu, hingga ${number.format(Math.max(chartCount, attentionCount))} cabang`);
    toggle.title = toggle.getAttribute('aria-label');
  }
  function setDashboardTab(view) {
    state.activeDashboardTab = view === 'comparison' ? 'comparison' : 'summary';
    const isSummary = state.activeDashboardTab === 'summary';
    el('kdOverviewPanel').hidden = !isSummary;
    el('kdComparisonPanel').hidden = isSummary;
    const toggle = el('kdViewToggle');
    toggle.setAttribute('aria-pressed', String(!isSummary));
    toggle.setAttribute('aria-label', isSummary ? 'Tampilkan perbandingan Korwil dan kantor' : 'Kembali ke ringkasan');
    toggle.title = toggle.getAttribute('aria-label');
    updateRowsToggle();
  }
  function renderOverview(data) {
    const summary = data.dashboard || {};
    const cycle = data.selected_cycle;
    const branchCount = Number(summary.branch_count || 0);
    const actualCount = Number(summary.actual_branch_count || 0);
    const commitmentCount = Number(summary.commitment_branch_count || 0);
    const targetRr = cycle ? Number(cycle.target_rr) / 100 : null;
    const targetNpl = cycle ? Number(cycle.target_npl) / 100 : null;
    el('kdActualKyd').textContent = compactMoney(summary.total_actual_kyd);
    el('kdActualKydNote').textContent = actualCount === branchCount && branchCount > 0
      ? 'Data posisi lengkap'
      : `Posisi tersedia ${number.format(actualCount)}/${number.format(branchCount)} cabang`;
    el('kdActualRr').textContent = percent(summary.actual_rr);
    el('kdProjectionRr').textContent = percent(summary.projection_rr);
    el('kdActualNpl').textContent = percent(summary.actual_npl);
    el('kdProjectionNpl').textContent = percent(summary.projection_npl);
    el('kdProjectionNplBalance').textContent = compactMoney(summary.projection_npl_balance);
    el('kdRrNote').textContent = 'Proyeksi komitmen periode ini';
    el('kdTargetsMet').textContent = number.format(summary.actual_target_met_count || 0);
    el('kdActualTargetCount').textContent = `/ ${number.format(actualCount)} cabang`;
    const rrProjection = el('kdProjectionRr');
    const nplProjection = el('kdProjectionNpl');
    rrProjection.classList.toggle('is-met', targetRr != null && summary.projection_rr != null && summary.projection_rr >= targetRr);
    rrProjection.classList.toggle('is-missed', targetRr != null && summary.projection_rr != null && summary.projection_rr < targetRr);
    nplProjection.classList.toggle('is-met', targetNpl != null && summary.projection_npl != null && summary.projection_npl <= targetNpl);
    nplProjection.classList.toggle('is-missed', targetNpl != null && summary.projection_npl != null && summary.projection_npl > targetNpl);
    el('kdChartNote').textContent = cycle
      ? `Garis menandai target RR ${percent(targetRr)} untuk periode ini.`
      : 'Target RR tampil setelah input bulanan dibuka.';
    renderChart(summary.chart || []);
    renderAttention(summary.attention || []);
  }
  function render(data, request) {
    state.data = data;
    state.optionsPeriod = data.period;
    setBranchOptions(data);
    el('kdPeriod').value = data.period;
    el('kdActualDate').value = data.actual_date_selected || '';
    setDateBounds(data.period);
    state.applied = {
      period: data.period,
      branch: request.branch || (data.selected_korwil ? `KORWIL:${data.selected_korwil}` : data.selected_branch || 'ALL'),
      actualDate: data.actual_date_selected || '',
      basis: 'saldo_bank',
    };

    const cycle = data.selected_cycle;
    const cycleBadge = el('kdCycleBadge');
    cycleBadge.className = 'kd-status';
    if (cycle) {
      const isOpen = cycle.status === 'open';
      el('kdCycleTitle').textContent = `Input komitmen ${periodLabel(data.period)}`;
      cycleBadge.textContent = isOpen ? 'Terbuka' : 'Ditutup';
      cycleBadge.classList.add(isOpen ? 'is-open' : 'is-closed');
      el('kdTargetRr').textContent = percent(Number(cycle.target_rr) / 100);
      el('kdTargetNpl').textContent = percent(Number(cycle.target_npl) / 100);
    } else {
      el('kdCycleTitle').textContent = 'Input komitmen belum dibuka';
      cycleBadge.textContent = 'Belum dibuka';
      cycleBadge.classList.add('is-empty');
      el('kdTargetRr').textContent = '-';
      el('kdTargetNpl').textContent = '-';
    }
    el('kdSnapshotMeta').textContent = `Periode ${periodLabel(data.period)} · Closing ${dateLabel(data.closing_date)} · Actual s.d. ${dateLabel(data.actual_date_selected)} · Basis ${request.basis === 'baki_debet' ? 'Baki Debet' : 'Saldo Bank'}.`;
    const rows = Array.isArray(data.rows) ? data.rows : [];
    renderOverview(data);
    renderBranchComparison(data);
    const branchOnlyView = data.selected_branch !== 'ALL' && !data.selected_korwil;
    if (branchOnlyView) {
      // Saat satu cabang dipilih, tampilkan grafik bersama rincian cabang.
      state.activeDashboardTab = 'summary';
      el('kdOverviewPanel').hidden = false;
      el('kdComparisonPanel').hidden = false;
      el('kdViewToggle').setAttribute('aria-pressed', 'false');
      updateRowsToggle();
    } else if (state.branchOnlyView) {
      setDashboardTab('summary');
    }
    state.branchOnlyView = branchOnlyView;
    el('kdViewToggle').hidden = branchOnlyView;

    const branch = branchName(data, data.selected_branch || 'ALL');
    const scope = data.selected_korwil
      ? `Korwil ${data.selected_korwil.charAt(0) + data.selected_korwil.slice(1).toLowerCase()}`
      : data.selected_branch === 'ALL' ? (data.allow_branch_selection ? 'Konsolidasi' : 'Semua cabang dalam cakupan') : branch;
    el('kdAppliedContext').textContent = `${scope} · ${number.format(data.dashboard?.branch_count || rows.length)} cabang`;

    if (!rows.length) {
      setMessage('Tidak ada cabang pada cakupan filter ini.', 'empty');
    } else if (!cycle) {
      setMessage('Input komitmen bulan ini belum dibuka. Actual tetap mengikuti snapshot dan tanggal yang dipilih.', 'empty');
    } else {
      setMessage('');
    }
  }
  async function fetchList(body) {
    if (state.filterAbort) state.filterAbort.abort();
    const controller = new AbortController();
    state.filterAbort = controller;
    const response = await apiCall(`${apiBase}/list`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      cache: 'no-store',
      signal: controller.signal,
      body: JSON.stringify(body),
    });
    const json = await response.json();
    if (!response.ok || json.status !== 200) throw new Error(json.message || 'Dashboard Komitmen gagal dimuat.');
    return json.data;
  }
  async function applyFilters(event) {
    event.preventDefault();
    if (state.busy) return;
    const periodInput = el('kdPeriod');
    if (!periodInput.value || !/^\d{4}-\d{2}$/.test(periodInput.value)) {
      periodInput.reportValidity();
      return;
    }
    const dateInput = el('kdActualDate');
    if (dateInput.value && !dateInput.checkValidity()) {
      dateInput.reportValidity();
      return;
    }
    const request = {
      period: periodInput.value,
      branch: el('kdBranch').value || 'ALL',
      actualDate: dateInput.value,
      basis: 'saldo_bank',
    };
    const body = {
      period: request.period,
      kode_cabang: request.branch,
      nominal_field: request.basis,
    };
    if (request.actualDate) body.actual_date = request.actualDate;

    setFilterBusy(true);
    setMessage('Memuat actual dan komitmen untuk filter pilihan...', 'loading');
    try {
      const data = await fetchList(body);
      render(data, { ...request, basis: request.basis });
      setFilterOpen(false);
    } catch (error) {
      if (error.name === 'AbortError') return;
      const previous = state.applied ? ` Data yang tampil tetap memakai filter ${periodLabel(state.applied.period)} sebelumnya.` : '';
      setMessage(`${error.message || 'Dashboard Komitmen gagal dimuat.'}${previous}`, 'error');
    } finally {
      setFilterBusy(false);
    }
  }
  function positionFilterPanel() {
    if (!filterPanel || !filterToggle || filterPanel.classList.contains('hidden')) return;
    const anchor = filterToggle.getBoundingClientRect();
    const margin = 12;
    const width = Math.min(filterPanel.offsetWidth || 680, window.innerWidth - margin * 2);
    const left = Math.max(margin, Math.min(anchor.left, window.innerWidth - width - margin));
    const below = anchor.bottom + 8;
    const panelHeight = filterPanel.offsetHeight;
    const top = below + panelHeight <= window.innerHeight - margin
      ? below
      : Math.max(margin, anchor.top - panelHeight - 8);
    Object.assign(filterPanel.style, { left: `${left}px`, right: 'auto', top: `${top}px` });
  }
  function setFilterOpen(open, focus = false) {
    if (!filterPanel || !filterToggle) return;
    filterPanel.classList.toggle('hidden', !open);
    filterToggle.classList.toggle('is-active', open);
    filterToggle.setAttribute('aria-expanded', String(open));
    filterToggle.setAttribute('aria-label', open ? 'Tutup filter Dashboard Komitmen' : 'Buka filter Dashboard Komitmen');
    filterToggle.title = open ? 'Tutup filter Dashboard Komitmen' : 'Buka filter Dashboard Komitmen';
    if (open) {
      positionFilterPanel();
      if (focus) el('kdPeriod').focus();
    } else {
      filterPanel.style.removeProperty('left');
      filterPanel.style.removeProperty('right');
      filterPanel.style.removeProperty('top');
      if (focus) filterToggle.focus();
    }
  }
  function installFilterPanel() {
    if (!filterPanel || !filterToggle) return;
    if (filterPanel.parentElement !== document.body) document.body.append(filterPanel);
    filterToggle.addEventListener('click', event => {
      event.stopPropagation();
      setFilterOpen(filterPanel.classList.contains('hidden'), filterPanel.classList.contains('hidden'));
    });
    document.addEventListener('click', event => {
      if (filterPanel.classList.contains('hidden')) return;
      const path = typeof event.composedPath === 'function' ? event.composedPath() : [];
      if (!path.includes(filterPanel) && !filterPanel.contains(event.target) && !path.includes(filterToggle)) setFilterOpen(false);
    });
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape' && !filterPanel.classList.contains('hidden')) {
        setFilterOpen(false, true);
      }
    });
    window.addEventListener('resize', positionFilterPanel, { passive: true });
    window.addEventListener('scroll', positionFilterPanel, { passive: true, capture: true });
  }
  function mountFilterToggle() {
    const actions = document.querySelector('#komitmenDashboard .kd-header-actions');
    if (!actions) return;
    const rowsToggle = el('kdRowsToggle');
    const viewToggle = el('kdViewToggle');
    if (rowsToggle) actions.append(rowsToggle);
    if (viewToggle) actions.append(viewToggle);
    if (filterToggle) actions.append(filterToggle);
  }
  function onPeriodChange() {
    setDateBounds(el('kdPeriod').value);
  }
  function setInitialFilters() {
    const now = new Date();
    el('kdPeriod').value = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`;
    setDateBounds(el('kdPeriod').value);
  }

  mountFilterToggle();
  installFilterPanel();
  installChartControls();
  el('kdViewToggle').addEventListener('click', () => setDashboardTab(state.activeDashboardTab === 'summary' ? 'comparison' : 'summary'));
  setInitialFilters();
  filterForm.addEventListener('submit', applyFilters);
  el('kdRowsToggle').addEventListener('click', () => {
    state.showAllRows = !state.showAllRows;
    renderChart(state.chartItems, false);
    renderAttention(state.attentionItems, false);
  });
  el('kdPeriod').addEventListener('change', onPeriodChange);
  const calculatorLink = el('kdCalculatorLink');
  if (calculatorLink) {
    calculatorLink.addEventListener('click', () => {
      const data = state.data;
      const context = {
        period: state.applied?.period || el('kdPeriod').value,
        branch: data?.selected_branch && data.selected_branch !== 'ALL' ? data.selected_branch : '',
        actualDate: data?.actual_date_selected || '',
        basis: state.applied?.basis || 'saldo_bank',
        recordId: 0,
      };
      try { sessionStorage.setItem('monbis.komitmenKredit.context', JSON.stringify(context)); } catch (error) {}
    });
  }

  setMessage('Memuat actual dan komitmen...', 'loading');
  setFilterBusy(true);
  fetchList({ period: el('kdPeriod').value, kode_cabang: 'ALL', nominal_field: 'saldo_bank' })
    .then(data => render(data, { basis: 'saldo_bank' }))
    .catch(error => setMessage(error.message || 'Dashboard Komitmen gagal dimuat.', 'error'))
    .finally(() => {
      setFilterBusy(false);
    });
})();
</script>
