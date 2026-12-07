<?php
require_once __DIR__ . '/../components/bootstrap.php';
if (($_GET['tab'] ?? '') === 'control') {
  $legacyPeriod = preg_match('/^\d{4}-\d{2}$/', (string)($_GET['period'] ?? '')) ? '?period=' . rawurlencode((string)$_GET['period']) : '';
  header('Location: ' . rtrim((string)BASE_APP, '/') . '/komitmen_target' . $legacyPeriod . '#monthly-input', true, 302);
  exit;
}
mb_ui_assets('.');
$canOpenCalculator = !empty($rbacInitialAccess['permissions']['page:komitmen_kalkulator']['can_view']);
$canCreateCalculator = !empty($rbacInitialAccess['permissions']['page:komitmen_kalkulator']['can_create']);
$calculatorUrl = rtrim((string)BASE_APP, '/') . '/komitmen_kalkulator';
?>
<style>
  #komitmenRekap { --km-border:#dce5ef; --km-muted:#64748b; --km-ink:#17243a; width:100%; min-width:0; height:auto; min-height:calc(100dvh - 64px); overflow:visible; padding:10px; color:#334155; background:#f7f9fc; }
  #komitmenRekap * { box-sizing:border-box; }
  #komitmenRekap .km-card { min-width:0; margin-bottom:10px; overflow:hidden; border:1px solid var(--km-border); border-radius:9px; background:#fff; }
  #komitmenRekap .km-head { display:flex; align-items:center; justify-content:space-between; gap:10px; }
  #komitmenRekap .km-tabs { display:flex; gap:4px; margin:0 0 10px; padding:4px; border:1px solid var(--km-border); border-radius:9px; background:#eef3f9; }
  #komitmenRekap .km-tab { min-height:34px; padding:0 13px; border:0; border-radius:7px; background:transparent; color:#52627a; font-size:11px; font-weight:800; }
  #komitmenRekap .km-tabs .km-tab[aria-selected="true"] { background:#fff; color:#1d4ed8; box-shadow:0 1px 3px #0f172a14; }
  #komitmenRekap .km-tab-panel[hidden] { display:none !important; }
  #komitmenRekap .km-head h2 { margin:0; color:var(--km-ink); font-size:14px; font-weight:850; }
  #komitmenRekap .km-head p,#komitmenRekap .km-meta { margin:3px 0 0; color:var(--km-muted); font-size:11px; line-height:1.45; }
  #komitmenRekap .km-toolbar { display:grid; grid-template-columns:repeat(5,minmax(120px,1fr)) auto; gap:9px; padding:12px; }
  #komitmenRekap .km-field { min-width:0; display:grid; gap:4px; }
  #komitmenRekap .km-field label { color:#475569; font-size:10px; font-weight:800; }
  #komitmenRekap input,#komitmenRekap select,#komitmenRekap button { min-width:0; min-height:38px; border:1px solid #d5dfeb; border-radius:8px; padding:0 10px; background:#fff; color:#1e293b; font:inherit; font-size:12px; }
  #komitmenRekap button { align-self:end; padding:0 15px; border-color:#2563eb; background:#2563eb; color:#fff; font-weight:800; cursor:pointer; }
  #komitmenRekap button:disabled { opacity:.55; cursor:wait; }
  #komitmenRekap .km-kpis { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:8px; padding:10px 12px; }
  #komitmenRekap .km-kpi { padding:10px; border:1px solid #e4eaf2; border-radius:9px; background:#fbfcfe; }
  #komitmenRekap .km-kpi span { display:block; color:var(--km-muted); font-size:10px; font-weight:700; }
  #komitmenRekap .km-kpi strong { display:block; margin-top:3px; color:var(--km-ink); font-size:19px; line-height:1.2; }
  #komitmenRekap .km-table-wrap { width:100%; overflow:auto; }
  #komitmenRekap table { width:100%; min-width:1320px; border-collapse:separate; border-spacing:0; font-size:10px; }
  #komitmenRekap th,#komitmenRekap td { padding:9px 8px; border-bottom:1px solid #e9eef5; text-align:right; vertical-align:middle; white-space:nowrap; }
  #komitmenRekap th { position:sticky; top:0; z-index:2; background:#f5f8fc; color:#475569; font-size:9px; font-weight:850; }
  #komitmenRekap th:first-child,#komitmenRekap td:first-child { position:sticky; left:0; z-index:1; background:#fff; text-align:left; }
  #komitmenRekap th:first-child { z-index:3; background:#f5f8fc; }
  #komitmenRekap tbody tr:last-child td { border-bottom:0; }
  #komitmenRekap .km-branch { min-width:145px; color:#1e293b; font-weight:800; }
  #komitmenRekap .km-pair { display:flex; justify-content:flex-end; gap:7px; }
  #komitmenRekap .km-pair span { color:#475569; }
  #komitmenRekap .km-record-meta { display:block; margin-top:3px; color:#64748b; font-size:10px; line-height:1.3; }
  #komitmenRekap .km-muted { color:#64748b; }
  #komitmenRekap .km-actions { display:flex; justify-content:flex-end; gap:5px; }
  #komitmenRekap .km-actions a { display:inline-flex; align-items:center; min-height:30px; padding:0 8px; border:1px solid #d5dfeb; border-radius:7px; color:#2455bd; font-size:10px; font-weight:800; text-decoration:none; }
  #komitmenRekap .km-alert { margin:0 0 10px; padding:10px 12px; border:1px solid #bfdbfe; border-left:3px solid #2563eb; border-radius:8px; background:#eff6ff; color:#334155; font-size:11px; line-height:1.5; }
  #komitmenRekap .km-alert.is-error { border-color:#fecaca; border-left-color:#dc2626; background:#fef2f2; color:#991b1b; }
  #komitmenRekap .km-cycle-admin { padding:12px; }
  #komitmenRekap .km-cycle-admin[hidden] { display:none; }
  #komitmenRekap .km-cycle-readonly { padding:12px; }
  #komitmenRekap .km-cycle-readonly h2 { margin:0; color:var(--km-ink); font-size:13px; }
  #komitmenRekap .km-cycle-readonly p { margin:5px 0 0; color:var(--km-muted); font-size:11px; line-height:1.5; }
  #komitmenRekap .km-cycle-admin-head { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:10px; }
  #komitmenRekap .km-cycle-admin-head h2 { margin:0; color:var(--km-ink); font-size:13px; }
  #komitmenRekap .km-cycle-admin-head p { margin:3px 0 0; color:var(--km-muted); font-size:11px; }
  #komitmenRekap .km-cycle-form { display:grid; grid-template-columns:minmax(180px,1fr) minmax(180px,1.6fr) auto; align-items:end; gap:8px; }
  #komitmenRekap .km-cycle-target-context { align-self:center; margin:0; color:var(--km-muted); font-size:11px; line-height:1.5; }
  #komitmenRekap .km-cycle-target-context a { color:#2563eb; font-weight:750; }
  #komitmenRekap .km-cycle-state { margin-top:9px; color:var(--km-muted); font-size:11px; }
  #komitmenRekap .km-pill { display:inline-flex; align-items:center; min-height:22px; padding:0 8px; border:1px solid #dce5ef; border-radius:6px; color:#475569; font-size:10px; font-weight:800; }
  #komitmenRekap .km-pill.is-open { border-color:#bbf7d0; background:#f0fdf4; color:#166534; }
  #komitmenRekap .km-pill.is-closed { background:#f8fafc; }
  #komitmenRekap .km-result-good { color:#15803d; font-weight:800; }
  #komitmenRekap .km-result-gap { color:#b45309; font-weight:800; }
  #komitmenRekap .km-result-pending { color:#64748b; font-weight:750; }
  #komitmenRekap .km-mobile-list { display:none; padding:9px; }
  #komitmenRekap .km-mobile-row { margin-bottom:8px; padding:10px; border:1px solid #e5eaf1; border-radius:9px; background:#fff; }
  #komitmenRekap .km-mobile-row:last-child { margin-bottom:0; }
  #komitmenRekap .km-mobile-row h3 { margin:0 0 8px; color:#17243a; font-size:12px; }
  #komitmenRekap .km-mobile-metric { display:grid; grid-template-columns:1fr auto; gap:8px; padding:5px 0; border-top:1px solid #eff2f6; font-size:10px; }
  #komitmenRekap .km-mobile-metric span:first-child { color:#64748b; }
  #komitmenRekap .km-mobile-metric strong { text-align:right; font-weight:750; }
  #komitmenRekap :is(button,input,select,a):focus-visible { outline:3px solid #93c5fd; outline-offset:2px; }
  @media(max-width:760px) {
    #komitmenRekap { padding:8px 6px 16px; }
    #komitmenRekap .km-toolbar { grid-template-columns:repeat(2,minmax(0,1fr)); }
    #komitmenRekap .km-cycle-form { grid-template-columns:repeat(2,minmax(0,1fr)); }
    #komitmenRekap .km-toolbar button { width:100%; }
    #komitmenRekap .km-kpis { grid-template-columns:repeat(2,minmax(0,1fr)); }
  }
  @media(max-width:560px) {
    #komitmenRekap .km-head { align-items:flex-start; flex-direction:column; }
    #komitmenRekap .km-tab { min-height:40px; }
    #komitmenRekap .km-toolbar { grid-template-columns:1fr 1fr; gap:7px; padding:9px; }
    #komitmenRekap .km-field:first-child { grid-column:1 / -1; }
    #komitmenRekap input,#komitmenRekap select,#komitmenRekap button { min-height:44px; font-size:14px; }
    #komitmenRekap .km-actions a { min-height:44px; }
    #komitmenRekap .km-table-wrap { display:none; }
    #komitmenRekap .km-mobile-list { display:block; }
    #komitmenRekap .km-kpi { padding:8px; }
    #komitmenRekap .km-kpi strong { font-size:17px; }
    #komitmenRekap .km-toolbar button { grid-column:1/-1; }
    #komitmenRekap .km-mobile-metric { grid-template-columns:minmax(78px,.7fr) minmax(0,1.3fr); }
    #komitmenRekap .km-mobile-metric strong { max-width:100%; overflow-wrap:anywhere; }
  }
  #komitmenRekap .km-card { border-radius:8px; box-shadow:none; }
  #komitmenRekap th:not(:first-child),#komitmenRekap td:not(:first-child),#komitmenRekap .km-kpi strong { font-variant-numeric:tabular-nums; }
  #komitmenRekap :is(button,a,select,label) { cursor:pointer; }
  #komitmenRekap :is(button,input,select):disabled { cursor:not-allowed; }
  #komitmenRekap button:not(:disabled):hover { filter:brightness(.96); }
  #komitmenRekap .km-actions a { cursor:pointer; }
  #komitmenRekap .km-actions a:hover { border-color:#93b4ef; background:#f5f8ff; color:#1746a2; }
  #komitmenRekap .km-actions a.is-disabled { color:#475569; background:#f8fafc; cursor:not-allowed; }
  #komitmenRekap .km-field label,#komitmenRekap .km-kpi span,#komitmenRekap .km-mobile-metric,
  #komitmenRekap .km-cycle-state,#komitmenRekap .km-actions a { font-size:11px; }
  #komitmenRekap table { font-size:11px; }
  #komitmenRekap th { font-size:10px; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap { --km-border:#334155; --km-muted:#a7b4c5; --km-ink:#f8fafc; color:#e2e8f0; background:#0b1220; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-card { border-color:#334155; background:#111827; color:#e2e8f0; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-tabs { border-color:#334155; background:#0f172a; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-tabs .km-tab { color:#cbd5e1; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-tabs .km-tab[aria-selected="true"] { background:#1e293b; color:#93c5fd; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-head h2,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-cycle-admin-head h2,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-cycle-readonly h2,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-branch,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-kpi strong,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-mobile-row h3 { color:#f8fafc; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-field label,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-head p,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-meta,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-cycle-admin-head p,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-cycle-readonly p,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-cycle-state,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-kpi span,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-mobile-metric span:first-child { color:#cbd5e1; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap input,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap select { border-color:#475569; background:#0f172a; color:#e2e8f0; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap th { border-color:#334155; background:#1e293b; color:#cbd5e1; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap td { border-color:#334155; color:#cbd5e1; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap th:first-child,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap td:first-child { background:#111827; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-kpi,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-mobile-row { border-color:#334155; background:#0f172a; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-alert { border-color:#1e3a5f; border-left-color:#60a5fa; background:#172554; color:#dbeafe; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-alert.is-error { border-color:#7f1d1d; border-left-color:#f87171; background:#450a0a; color:#fecaca; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-pill.is-open { border-color:#166534; background:#052e16; color:#86efac; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-pill.is-closed { border-color:#334155; background:#1e293b; color:#cbd5e1; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-result-good { color:#86efac; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-result-gap { color:#fcd34d; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-result-pending { color:#cbd5e1; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-actions a { border-color:#475569; color:#93c5fd; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-record-meta,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-muted { color:#a7b4c5; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-actions a.is-disabled { color:#a7b4c5; background:#1e293b; }
  @media(prefers-reduced-motion:reduce) { #komitmenRekap *,#komitmenRekap *::before,#komitmenRekap *::after { scroll-behavior:auto !important; transition:none !important; animation:none !important; } }
  #komitmenRekap { padding:12px; color:#26364c; background:#f1f3f8; }
  #komitmenRekap .km-card { border-color:#e3e8ef; border-radius:9px; box-shadow:0 1px 2px rgba(15,23,42,.04); }
  #kmPageHeader { display:flex; align-items:center; min-height:68px; padding:10px 14px !important; }
  #kmPageHeader .mb-page-header__title { color:#182f4a; font-size:19px; font-weight:800; }
  #kmPageHeader .mb-page-header__subtitle { margin-top:3px; color:#687c94; font-size:11px; }
  #komitmenRekap .km-draft-state { display:inline-flex; align-items:center; min-height:26px; padding:4px 8px; border:1px solid #ecd79e; border-radius:5px; background:#fff8e7; color:#85620f; font-size:10px; font-weight:750; white-space:nowrap; }
  #komitmenRekap .km-draft-state[hidden] { display:none !important; }
  #komitmenRekap .km-tabs { gap:18px; margin:0 0 10px; padding:0 4px; border:0; border-bottom:1px solid #dce3ec; border-radius:0; background:transparent; }
  #komitmenRekap .km-tab { min-height:38px; padding:0 5px; border-radius:0; border-bottom:2px solid transparent; color:#65768a; font-size:11px; }
  #komitmenRekap .km-tabs .km-tab[aria-selected="true"] { border-bottom-color:#2563eb; background:transparent; color:#174b7d; box-shadow:none; }
  #komitmenRekap .km-table-wrap { max-height:calc(100dvh - 350px); min-height:260px; overscroll-behavior:contain; -webkit-overflow-scrolling:touch; scrollbar-width:thin; }
  #komitmenRekap .km-table-wrap table { color:#27384e; }
  #komitmenRekap .km-table-wrap th { background:#f1f2f4; color:#505763; font-size:10px; }
  #komitmenRekap .km-table-wrap td { font-size:11px; }
  #kmFilter:not(.hidden) { position:fixed; z-index:160; width:min(720px,calc(100vw - 24px)); max-height:calc(100dvh - 24px); overflow:auto; }
  #kmFilter .dashboard-navbar-filter__fields { grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px 16px; }
  #kmFilter .dashboard-navbar-filter__field { min-width:0; display:grid; gap:4px; }
  #kmFilter .dashboard-navbar-filter__field label { color:#4b5e74; font-size:10px; font-weight:750; }
  #kmFilter input,#kmFilter select { width:100%; min-width:0; min-height:38px; border:1px solid #d5dfeb; border-radius:6px; padding:0 9px; background:#fff; color:#1e293b; font:inherit; font-size:12px; }
  #kmFilter input:focus-visible,#kmFilter select:focus-visible,#kmFilter button:focus-visible { outline:2px solid #2563eb; outline-offset:2px; }
  #kmFilter .km-filter-hint { margin:0; color:#946d16; font-size:10px; line-height:1.45; }
  #kmFilter .km-filter-hint[hidden] { display:none !important; }
  #kmFilter .dashboard-navbar-filter__actions { display:flex; justify-content:flex-end; margin:0 -16px -16px; padding:14px 16px 16px; border-top:1px solid #e2e8f0; background:#fff; }
  #kmFilter .dashboard-navbar-filter__submit { display:inline-flex !important; min-height:54px; min-width:146px; border:0; border-radius:0; padding:0 18px; background:#111827; color:#fff; font:inherit; font-size:13px; font-weight:800; cursor:pointer; }
  #kmFilter .dashboard-navbar-filter__submit:hover { background:#020617; }
  #kmFilter .dashboard-navbar-filter__submit:disabled { opacity:.55; cursor:wait; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #kmFilter .dashboard-navbar-filter__actions { border-color:#334155; background:#0f172a; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #kmFilter .dashboard-navbar-filter__submit { background:#e2e8f0; color:#111827; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap { color:#d5deea; background:#0b1220; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-card { border-color:#334155; background:#111827; box-shadow:none; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #kmPageHeader .mb-page-header__title { color:#e7edf5; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #kmPageHeader .mb-page-header__subtitle { color:#a7b6c9; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-tabs { border-color:#334155; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-tabs .km-tab[aria-selected="true"] { color:#93c5fd; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-table-wrap th { background:#1b2533; color:#cbd5e1; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenRekap .km-table-wrap td { color:#d0d9e5; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #kmFilter .dashboard-navbar-filter__field label { color:#cbd5e1; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #kmFilter input,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #kmFilter select { border-color:#475569; background:#0f172a; color:#e7edf5; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #kmFilter .km-filter-hint { color:#fbbf24; }
  @media(max-width:1023px) {
    #kmFilter .dashboard-navbar-filter__fields { grid-template-columns:repeat(2,minmax(0,1fr)); }
    #komitmenRekap .km-table-wrap { max-height:calc(100dvh - 310px); }
  }
  @media(max-width:760px) {
    #komitmenRekap { padding:8px 7px 16px; }
    #kmPageHeader { align-items:flex-start; flex-direction:column; gap:6px; }
    #komitmenRekap .km-kpis { gap:7px; padding:8px; }
    #komitmenRekap .km-kpi { border-radius:7px; }
    #komitmenRekap .km-table-wrap { max-height:none; min-height:0; }
    #kmFilter:not(.hidden) { right:8px; width:calc(100vw - 16px); padding:12px; }
    #kmFilter .dashboard-navbar-filter__actions { margin:0 -12px -12px; padding:12px; justify-content:flex-end; }
  }
  @media(max-width:380px) { #kmFilter .dashboard-navbar-filter__fields { grid-template-columns:1fr; } }
</style>

<div id="komitmenRekap" class="mb-report-page">
  <header id="kmPageHeader" class="mb-page-header km-card" style="padding:12px">
    <div class="mb-page-header__copy">
      <h1 class="mb-page-header__title">Rekap Komitmen</h1>
      <p id="kmAppliedContext" class="mb-page-header__subtitle">Memuat periode dan posisi aktual.</p>
    </div>
    <span id="kmDraftState" class="km-draft-state" hidden>Filter belum diterapkan</span>
  </header>
  <section id="kmPanelRecap">
    <div id="kmMessage" class="km-alert" role="status" aria-live="polite">Memuat rekap komitmen...</div>
    <form id="kmFilter" class="dashboard-navbar-filter hidden flex-col" aria-label="Filter Rekap Komitmen">
      <div class="dashboard-navbar-filter__fields">
        <div class="dashboard-navbar-filter__field"><label for="kmPeriod">Periode EOM</label><input id="kmPeriod" type="month" required></div>
        <div class="dashboard-navbar-filter__field"><label for="kmBranch">Cabang</label><select id="kmBranch"><option value="ALL">Semua wilayah</option></select></div>
        <div class="dashboard-navbar-filter__field"><label for="kmActualDate">Tanggal actual sampai</label><input id="kmActualDate" type="date" required></div>
        <div class="dashboard-navbar-filter__field"><label for="kmBasis">Basis nominal</label><select id="kmBasis"><option value="saldo_bank">Saldo Bank</option><option value="baki_debet">Baki Debet</option></select></div>
      </div>
      <div class="dashboard-navbar-filter__actions"><button id="kmShow" class="dashboard-navbar-filter__submit" type="submit" disabled>Terapkan</button></div>
    </form>
    <section class="km-card" aria-label="Ringkasan komitmen">
      <div class="km-kpis">
        <div class="km-kpi"><span>Cabang ditampilkan</span><strong id="kmCountBranches">-</strong></div>
        <div class="km-kpi"><span>Cabang berkomitmen</span><strong id="kmCountCommitted">-</strong></div>
        <div class="km-kpi"><span>Cabang dengan actual</span><strong id="kmCountActual">-</strong></div>
      </div>
    </section>
    <section class="km-card">
      <div class="km-head" style="padding:12px 12px 9px">
        <div><h2>Perbandingan posisi per cabang</h2><p id="kmPeriodLabel" class="km-meta"></p></div>
      </div>
      <div class="km-table-wrap"><table><thead><tr>
        <th>Cabang</th><th>Closing M-1</th><th>Proyeksi komitmen EOM</th><th>Actual s.d. tanggal pilihan</th><th>Actual vs komitmen</th><th>Actual vs closing M-1</th><th>Evaluasi</th><th>Komitmen</th>
      </tr></thead><tbody id="kmRows"><tr><td colspan="8" class="km-muted" style="text-align:center">Memuat data...</td></tr></tbody></table></div>
      <div id="kmMobileRows" class="km-mobile-list" aria-live="polite"></div>
    </section>
  </section>
</div>

<script>
(() => {
  const el = id => document.getElementById(id);
  const apiBase = (window.BASE_APP || '') + '/api/komitmen';
  const calcBase = <?= json_encode($calculatorUrl, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  const canOpenCalculator = <?= $canOpenCalculator ? 'true' : 'false' ?>;
  const canCreateCalculator = <?= $canCreateCalculator ? 'true' : 'false' ?>;
  const number = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
  const percent = value => value == null ? '-' : (Number(value) * 100).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '%';
  const money = value => value == null ? '-' : number.format(Number(value));
  const signedMoney = value => (value > 0 ? '↑ ' : value < 0 ? '↓ ' : '→ ') + money(Math.abs(value));
  const signedPp = value => (value > 0 ? '↑ ' : value < 0 ? '↓ ' : '→ ') + (Math.abs(value) * 100).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '%';
  const text = (tag, value, className) => {
    const node = document.createElement(tag);
    node.textContent = value;
    if (className) node.className = className;
    return node;
  };
  const state = { cycle: null, rows: [], allowBranchSelection: false, busy: false, applied: null };
  const filterPanel = el('kmFilter');
  const filterToggle = el('komitmenRekapNavbarFilterToggle');
  const today = new Date();
  const currentMonth = today.getFullYear() + '-' + String(today.getMonth() + 1).padStart(2, '0');
  const paramsOnLoad = new URLSearchParams(location.search);
  el('kmPeriod').value = paramsOnLoad.get('period') || currentMonth;
  function showMessage(value, error) {
    const box = el('kmMessage');
    box.textContent = value;
    box.hidden = !value;
    box.classList.toggle('is-error', !!error);
  }
  function setDateBounds(month) {
    if (!/^\d{4}-\d{2}$/.test(month)) return;
    const last = new Date(Number(month.slice(0, 4)), Number(month.slice(5, 7)), 0).getDate();
    const end = month + '-' + String(last).padStart(2, '0');
    const input = el('kmActualDate');
    input.min = month + '-01';
    input.max = end;
    if (input.value && input.value.slice(0, 7) !== month) input.value = '';
  }
  function updateFilterDraft() {
    const draft = {
      period: el('kmPeriod').value,
      branch: el('kmBranch').value || 'ALL',
      actualDate: el('kmActualDate').value,
      basis: el('kmBasis').value,
    };
    const applied = state.applied;
    const dirty = !applied || draft.period !== applied.period || draft.branch !== applied.branch || draft.actualDate !== applied.actualDate || draft.basis !== applied.basis;
    el('kmDraftState').hidden = !dirty;
  }
  function setFilterBusy(busy) {
    state.busy = busy;
    for (const id of ['kmPeriod','kmBranch','kmActualDate','kmBasis']) {
      const field = el(id);
      field.disabled = busy || (id === 'kmBranch' && !state.allowBranchSelection);
    }
    el('kmShow').disabled = busy;
    if (filterToggle) filterToggle.disabled = busy;
  }
  function summary(position) {
    if (!position || !Number(position.row_count)) return null;
    const kyd = Number(position.l || 0) + Number(position.dp || 0) + Number(position.kl || 0) + Number(position.d || 0) + Number(position.m || 0);
    const npl = Number(position.kl || 0) + Number(position.d || 0) + Number(position.m || 0);
    return { kyd, rr: kyd > 0 ? Number(position.dpd0 || 0) / kyd : null, npl: kyd > 0 ? npl / kyd : null };
  }
  function projectionSummary(record) {
    const balances = record && record.projection && record.projection.balances;
    const ratios = record && record.projection && record.projection.ratios;
    return balances && ratios ? { kyd: Number(balances.kyd), rr: ratios.rr, npl: ratios.npl } : null;
  }
  function metric(value) {
    return value ? money(value.kyd) + ' · RR ' + percent(value.rr) + ' · NPL ' + percent(value.npl) : '-';
  }
  function difference(actual, commitment) {
    if (!actual || !commitment) return '-';
    return signedMoney(actual.kyd - commitment.kyd) + ' · RR ' + (actual.rr == null || commitment.rr == null ? '-' : signedPp(actual.rr - commitment.rr)) + ' · NPL ' + (actual.npl == null || commitment.npl == null ? '-' : signedPp(actual.npl - commitment.npl));
  }
  function makeLink(row) {
    const wrap = text('div', '', 'km-actions');
    if (!canOpenCalculator || !state.cycle) return wrap;
    const link = document.createElement('a');
    const record = row.commitment;
    link.textContent = record ? (canCreateCalculator && state.cycle.status === 'open' ? 'Revisi komitmen' : 'Lihat komitmen') : (canCreateCalculator && state.cycle.status === 'open' ? 'Input komitmen' : 'Belum diisi');
    link.href = calcBase;
    link.addEventListener('click', () => {
      try {
        sessionStorage.setItem('monbis.komitmenKredit.context', JSON.stringify({
          period: state.applied?.period || el('kmPeriod').value,
          branch: row.branch_code,
          actualDate: state.applied?.actualDate || el('kmActualDate').value,
          basis: state.applied?.basis || el('kmBasis').value,
          recordId: Number(record?.id || 0)
        }));
      } catch (error) {}
    });
    if (!record && (state.cycle.status !== 'open' || !canCreateCalculator)) {
      link.removeAttribute('href');
      link.setAttribute('aria-disabled', 'true');
      link.classList.add('is-disabled');
      link.style.pointerEvents = 'none';
    }
    wrap.append(link);
    return wrap;
  }
  function buildStatus(row, isFinalActual) {
    const commitment = projectionSummary(row.commitment);
    const actual = summary(row.actual);
    const box = document.createElement('div');
    if (!commitment) {
      box.append(text('strong', 'Belum ada komitmen', 'km-result-pending'));
      return box;
    }
    if (commitment.rr == null || commitment.npl == null) {
      box.append(text('strong', 'Proyeksi belum bisa dievaluasi', 'km-result-pending'));
      box.append(text('small', 'Periksa asumsi pada Komitmen Kredit.'));
      return box;
    }
    if (!actual || actual.rr == null || actual.npl == null) {
      box.append(text('strong', 'Pantauan berjalan', 'km-result-pending'));
      box.append(text('small', 'Snapshot actual belum tersedia untuk tanggal pilihan.'));
      return box;
    }
    if (!isFinalActual) {
      box.append(text('strong', 'Pantauan berjalan', 'km-result-pending'));
      box.append(text('small', 'Evaluasi akhir muncul saat snapshot tanggal EOM tersedia.'));
      return box;
    }
    const commitmentMet = actual.rr >= commitment.rr && actual.npl <= commitment.npl;
    box.append(text('strong', commitmentMet ? 'Komitmen sesuai / lebih baik' : 'Masih ada gap komitmen', commitmentMet ? 'km-result-good' : 'km-result-gap'));
    if (state.cycle) {
      const targetMet = actual.rr >= Number(state.cycle.target_rr) / 100 && actual.npl <= Number(state.cycle.target_npl) / 100;
      box.append(text('small', targetMet ? 'Target pusat tercapai' : 'Target pusat belum tercapai', targetMet ? 'km-result-good' : 'km-result-gap'));
    }
    box.append(text('small', 'Snapshot EOM dibanding proyeksi komitmen bulan ini.'));
    return box;
  }
  function appendCell(row, value, muted) {
    row.append(text('td', value, muted ? 'km-muted' : ''));
  }
  function render(data, request) {
    state.rows = data.rows || [];
    state.cycle = data.selected_cycle || null;
    state.allowBranchSelection = !!data.allow_branch_selection;
    el('kmPeriod').value = data.period;
    el('kmBasis').value = request.basis;
    const branch = el('kmBranch');
    const wantedBranch = data.selected_branch || (state.allowBranchSelection ? 'ALL' : '');
    branch.replaceChildren();
    if (state.allowBranchSelection) {
      const all = text('option', 'Semua wilayah');
      all.value = 'ALL';
      branch.append(all);
    }
    for (const item of (data.branches || [])) {
      const option = text('option', String(item.code).padStart(3, '0') + ' · ' + item.name);
      option.value = String(item.code).padStart(3, '0');
      branch.append(option);
    }
    branch.value = Array.from(branch.options).some(option => option.value === wantedBranch) ? wantedBranch : (state.allowBranchSelection ? 'ALL' : (branch.options[0] ? branch.options[0].value : ''));
    branch.disabled = !state.allowBranchSelection;

    setDateBounds(data.period);
    el('kmActualDate').value = data.actual_date_selected || '';
    state.applied = {
      period: data.period,
      branch: data.selected_branch || 'ALL',
      actualDate: data.actual_date_selected || '',
      basis: request.basis,
    };
    const targetLabel = state.cycle ? ' · target RR ' + percent(Number(state.cycle.target_rr) / 100) + ', NPL ' + percent(Number(state.cycle.target_npl) / 100) : ' · target belum ditetapkan';
    el('kmPeriodLabel').textContent = 'Closing ' + data.closing_date + ' · actual sampai ' + data.actual_date_selected + targetLabel + (data.projection_date <= new Date().toISOString().slice(0, 10) ? ' · EOM ' + data.projection_date : ' · EOM belum tiba');
    const selectedBranchName = branch.options[branch.selectedIndex]?.textContent || 'Cakupan cabang';
    const inputStatus = !state.cycle ? 'Input belum dibuka' : state.cycle.status === 'open' ? 'Input dibuka' : 'Input ditutup';
    el('kmAppliedContext').textContent = data.period + ' · ' + inputStatus + ' · ' + selectedBranchName + ' · Actual s.d. ' + data.actual_date_selected + ' · ' + (request.basis === 'baki_debet' ? 'Baki Debet' : 'Saldo Bank');
    el('kmCountBranches').textContent = String(state.rows.length);
    el('kmCountCommitted').textContent = String(state.rows.filter(row => row.commitment).length);
    el('kmCountActual').textContent = String(state.rows.filter(row => summary(row.actual)).length);
    updateFilterDraft();

    const table = document.querySelector('#komitmenRekap .km-table-wrap table');
    const header = table.querySelector('thead tr');
    header.replaceChildren();
    for (const label of ['Cabang', 'Closing M-1', 'Proyeksi komitmen EOM', 'Actual s.d. ' + (data.actual_date_selected || 'tanggal pilihan'), 'Actual vs komitmen', 'Actual vs closing M-1', 'Evaluasi', 'Komitmen']) header.append(text('th', label));
    const body = el('kmRows');
    const mobile = el('kmMobileRows');
    body.replaceChildren();
    mobile.replaceChildren();
    for (const item of state.rows) {
      const closing = summary(item.closing);
      const commitment = projectionSummary(item.commitment);
      const actual = summary(item.actual);
      const isFinalActual = item.actual_date === data.projection_date;
      const tr = document.createElement('tr');
      tr.append(text('td', item.branch_code + ' · ' + item.branch_name, 'km-branch'));
      appendCell(tr, metric(closing), !closing);
      const commitmentCell = text('td', metric(commitment), !commitment);
      if (item.commitment) commitmentCell.append(text('small', 'Disimpan ' + (item.commitment.created_at || 'bulan ini'), 'km-record-meta'));
      tr.append(commitmentCell);
      const actualCell = text('td', metric(actual), !actual);
      if (item.actual_date && item.actual_date !== data.actual_date_selected) actualCell.append(text('small', 'Snapshot ' + item.actual_date, 'km-record-meta'));
      tr.append(actualCell);
      appendCell(tr, difference(actual, commitment), !actual || !commitment);
      appendCell(tr, difference(actual, closing), !actual || !closing);
      const statusCell = text('td', '');
      statusCell.append(buildStatus(item, isFinalActual));
      tr.append(statusCell);
      const action = text('td', '');
      action.append(makeLink(item));
      tr.append(action);
      body.append(tr);

      const card = text('article', '', 'km-mobile-row');
      card.append(text('h3', item.branch_code + ' · ' + item.branch_name));
      const addMetric = (label, value) => {
        const line = text('div', '', 'km-mobile-metric');
        line.append(text('span', label), text('strong', value));
        card.append(line);
      };
      addMetric('Closing M-1', metric(closing));
      addMetric('Proyeksi komitmen EOM', metric(commitment));
      const actualSnapshotNote = item.actual_date && item.actual_date !== data.actual_date_selected ? ' · snapshot ' + item.actual_date : '';
      addMetric('Actual s.d. ' + (data.actual_date_selected || 'tanggal pilihan'), metric(actual) + actualSnapshotNote);
      addMetric('Actual vs komitmen', difference(actual, commitment));
      addMetric('Actual vs closing M-1', difference(actual, closing));
      const statusLine = text('div', '', 'km-mobile-metric');
      statusLine.append(text('span', 'Evaluasi'), buildStatus(item, isFinalActual));
      card.append(statusLine, makeLink(item));
      mobile.append(card);
    }
    if (!state.rows.length) {
      const empty = document.createElement('tr');
      const cell = text('td', 'Tidak ada cabang untuk filter ini.', 'km-muted');
      cell.colSpan = 8;
      cell.style.textAlign = 'center';
      empty.append(cell);
      body.append(empty);
      mobile.append(text('p', 'Tidak ada cabang untuk filter ini.', 'km-meta'));
    }
  }
  async function loadList(filters = null) {
    if (state.busy) return;
    const request = filters || {
      period: el('kmPeriod').value,
      branch: el('kmBranch').value || 'ALL',
      actualDate: el('kmActualDate').value,
      basis: el('kmBasis').value,
    };
    setFilterBusy(true);
    showMessage('Memuat rekap dan actual…');
    try {
      const body = { period: request.period, kode_cabang: request.branch, nominal_field: request.basis };
      if (request.actualDate) body.actual_date = request.actualDate;
      const options = { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) };
      const fetchRequest = window.apiFetch ? window.apiFetch(apiBase + '/list', options) : fetch(apiBase + '/list', { credentials: 'include', ...options });
      const response = await fetchRequest;
      const json = await response.json();
      if (!response.ok || json.status !== 200) throw new Error(json.message || 'Rekap komitmen gagal dimuat.');
      render(json.data, filters || { ...request, basis: body.nominal_field });
      if (!state.cycle) showMessage('Input bulanan belum dibuka. Kelola target dan akses input di menu Target RR & NPL.');
      else if (state.cycle.status === 'open') showMessage('Input bulan ini terbuka. Cabang dapat menyimpan komitmen.');
      else showMessage('Input bulanan ditutup. Actual tetap dapat dibandingkan dengan proyeksi.');
      setFilterOpen(false);
    } catch (error) {
      showMessage(error.message || 'Rekap komitmen gagal dimuat.', true);
    } finally {
      setFilterBusy(false);
      updateFilterDraft();
    }
  }
  function positionFilterPanel() {
    if (!filterPanel || !filterToggle || filterPanel.classList.contains('hidden')) return;
    const anchor = filterToggle.getBoundingClientRect();
    const margin = 12;
    const width = Math.min(filterPanel.offsetWidth || 680, window.innerWidth - margin * 2);
    const left = Math.max(margin, Math.min(anchor.left, window.innerWidth - width - margin));
    const below = anchor.bottom + 8;
    const top = below + filterPanel.offsetHeight <= window.innerHeight - margin ? below : Math.max(margin, anchor.top - filterPanel.offsetHeight - 8);
    Object.assign(filterPanel.style, { left: `${left}px`, right: 'auto', top: `${top}px` });
  }
  function setFilterOpen(open, focus = false) {
    if (!filterPanel || !filterToggle) return;
    filterPanel.classList.toggle('hidden', !open);
    filterToggle.classList.toggle('is-active', open);
    filterToggle.setAttribute('aria-expanded', String(open));
    filterToggle.setAttribute('aria-label', open ? 'Tutup filter Rekap Komitmen' : 'Buka filter Rekap Komitmen');
    filterToggle.title = open ? 'Tutup filter Rekap Komitmen' : 'Buka filter Rekap Komitmen';
    if (open) {
      positionFilterPanel();
      if (focus) el('kmPeriod').focus();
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
      if (event.key === 'Escape' && !filterPanel.classList.contains('hidden')) setFilterOpen(false, true);
    });
    window.addEventListener('resize', positionFilterPanel, { passive: true });
    window.addEventListener('scroll', positionFilterPanel, { passive: true, capture: true });
  }
  el('kmFilter').addEventListener('submit', event => { event.preventDefault(); loadList(); });
  el('kmPeriod').addEventListener('change', () => {
    el('kmActualDate').value = '';
    setDateBounds(el('kmPeriod').value);
    updateFilterDraft();
  });
  for (const id of ['kmBranch', 'kmActualDate', 'kmBasis']) {
    el(id).addEventListener('change', updateFilterDraft);
    el(id).addEventListener('input', updateFilterDraft);
  }
  installFilterPanel();
  loadList();
})();
</script>
