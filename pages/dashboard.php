<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script defer src="https://unpkg.com/lenis@1.3.29/dist/lenis.min.js"></script>

<div class="dashboard-page w-full max-w-[1680px] mx-auto px-2 sm:px-3 lg:px-3 py-1 md:py-3 bg-gray-50 min-h-screen font-sans overflow-x-hidden">

    <?php include 'components/header_filter.php'; ?>

    <div id="loadingDash" class="hidden flex flex-col justify-center items-center py-16 md:py-28">
        <div class="animate-spin rounded-full h-10 w-10 md:h-14 md:w-14 border-t-4 border-b-4 border-blue-600 mb-4"></div>
        <span class="text-xs md:text-sm text-gray-500 font-medium">Memuat ringkasan portofolio...</span>
    </div>

    <div id="contentDash" class="hidden space-y-3 md:space-y-4 overflow-x-hidden">
        
        <?php include 'components/kpi_cards.php'; ?>

        <?php include 'components/chart_kredit.php'; ?>

        <?php include 'components/chart_runoff_npl.php'; ?>

        <?php include 'components/kinerja_npl.php'; ?>

        <?php include 'components/best_performance.php'; ?>

        <?php include 'components/simpanan.php'; ?>

    </div>
</div>

<style>
  @font-face {
    font-family: 'Geist Sans';
    src: url('<?= htmlspecialchars(BASE_APP . '/assets/fonts/geist-sans-variable.woff2', ENT_QUOTES, 'UTF-8') ?>') format('woff2');
    font-style: normal;
    font-weight: 100 900;
    font-display: swap;
  }
  .lenis [data-lenis-prevent] { overscroll-behavior: contain; }
  .dashboard-page,
  .dashboard-page * {
    font-family: 'Geist Sans', system-ui, 'Segoe UI', 'Roboto', Arial, sans-serif;
  }
  /* Vercel-like light palette: zinc surfaces, restrained borders, and no decorative gradients. */
  /* Let the app shell own the canvas color so the page has no visible color seam. */
  .dashboard-page { color:#09090b; background:transparent !important; }
  .dashboard-page .bg-white { background-color:#fff; }
  .dashboard-page .bg-gray-50 { background-color:#fafafa; }
  .dashboard-page .bg-gray-100 { background-color:#f4f4f5; }
  .dashboard-page .border-gray-50,
  .dashboard-page .border-gray-100,
  .dashboard-page .border-gray-200 { border-color:#e4e4e7; }
  .dashboard-page .text-gray-900,
  .dashboard-page .text-gray-800,
  .dashboard-page .text-gray-700 { color:#09090b; }
  .dashboard-page .text-gray-600 { color:#52525b; }
  .dashboard-page .text-gray-500,
  .dashboard-page .text-gray-400 { color:#71717a; }
  .dashboard-header { padding-bottom:12px; border-bottom:1px solid #e4e4e7; }
  .dashboard-header h1 { font-size:clamp(1.5rem, 2.2vw, 1.9rem); line-height:1.2; letter-spacing:-.035em; font-weight:650; }
  .dashboard-header p { max-width:70ch; font-size:14px; line-height:1.5; }
  .dashboard-header__tools { position:relative; flex:0 0 auto; align-self:flex-end; margin-bottom:-3px; }
  .dashboard-header__tools #btnToggleFilter { width:32px; height:32px; flex-basis:32px; border-radius:8px; }
  .dashboard-header__tools #btnToggleFilter svg { width:16px; height:16px; }
  .dashboard-header__tools #formFilterMaster {
    top:calc(100% + 8px);
    right:0;
    width:min(560px, calc(100vw - 24px));
  }
  #formFilterMaster .dashboard-navbar-filter__fields { grid-template-columns:repeat(2,minmax(0,1fr)); }
  .dashboard-panel { padding:14px !important; border-color:#e4e4e7 !important; border-radius:8px !important; background:#fff !important; box-shadow:none !important; }
  @media (min-width:768px) {
    .dashboard-panel { padding:18px !important; }
  }
  .dashboard-section-heading { letter-spacing:-.025em; font-size:1.125rem; line-height:1.4; font-weight:650; }
  .dashboard-rank-group { min-width:0; }
  .dashboard-rank-title { color:#18181b; border-bottom:1px solid #e4e4e7; padding-bottom:8px; font-size:14px; font-weight:600; line-height:1.4; }
  .dashboard-rank--branch { --rank-accent:#2563eb; --rank-rule:#dbeafe; }
  .dashboard-rank--npl { --rank-accent:#047857; --rank-rule:#d1fae5; }
  .dashboard-rank--decline { --rank-accent:#0f766e; --rank-rule:#ccfbf1; }
  .dashboard-rank--ao { --rank-accent:#4f46e5; --rank-rule:#e0e7ff; }
  .dashboard-rank--rr { --rank-accent:#15803d; --rank-rule:#dcfce7; }
  .dashboard-rank--insights { --rank-accent:#334155; --rank-rule:#e2e8f0; }
  .dashboard-insights-card { background:#fafafa; border-color:#e4e4e7; }
  .dashboard-kpi-grid { grid-template-columns:repeat(2,minmax(0,1fr)); gap:8px; }
  .dashboard-kpi-grid .kpi-card:last-child { grid-column:auto !important; }
  .dashboard-kpi-grid .kpi-card { min-height:118px; padding:12px !important; border-radius:8px !important; border-color:#e4e4e7 !important; background:#fff !important; box-shadow:none !important; }
  .dashboard-kpi-grid .kpi-card > .absolute { display:none; }
  .dashboard-kpi-grid .kpi-card > p:not(.kpi-date-label) { min-width:0; max-width:100%; min-height:32px; margin-bottom:8px; overflow:visible; color:#52525b; font-size:13px; font-weight:600; letter-spacing:0; line-height:1.35; text-overflow:clip; white-space:normal; text-transform:none; }
  .dashboard-kpi-grid .kpi-card--npl > p:not(.kpi-date-label),
  .dashboard-kpi-grid .kpi-card--rr > p:not(.kpi-date-label) { padding-right:92px; }
  .dashboard-kpi-grid .kpi-card--dpk > p:not(.kpi-date-label),
  .dashboard-kpi-grid .kpi-card--laba > p:not(.kpi-date-label) { padding-right:104px; }
  .dashboard-kpi-grid .kpi-card h3 { min-height:1.2em; margin-bottom:9px; overflow:hidden; font-size:clamp(1.2rem,1.7vw,1.55rem); line-height:1.2; font-weight:650; letter-spacing:-.035em; font-variant-numeric:tabular-nums; text-overflow:ellipsis; }
  .dashboard-kpi-grid .kpi-pill { gap:6px; }
  .dashboard-kpi-grid .kpi-card--saldo h3,
  .dashboard-kpi-grid .kpi-card--dpk h3,
  .dashboard-kpi-grid .kpi-card--laba h3 { color:#1d4ed8; }
  .dashboard-chart-panel { min-width:0; }
  @media (max-width:639px) {
    .dashboard-page .dashboard-runoff-trend-panel { height:420px !important; min-height:420px !important; }
  }
  @media (min-width:640px) and (max-width:1023px) {
    .dashboard-page .dashboard-runoff-trend-panel { height:460px !important; min-height:460px !important; }
  }
  .dashboard-chart-panel h3 { letter-spacing:-.02em; font-size:16px; font-weight:600; }
  .dashboard-page canvas { max-width:100%; }
  .dashboard-savings-grid { min-width:0; }
  .bar-fill { transition: height 1s cubic-bezier(0.4, 0, 0.2, 1), width 1s ease-in-out; }
  .custom-scrollbar { scrollbar-width: thin; scrollbar-color: #cbd5e1 transparent; }
  .custom-scrollbar::-webkit-scrollbar { width: 3px; height: 3px; }
  .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
  .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
  .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
  .kpi-pill { min-width: 0; max-width: 100%; overflow: visible; display: flex; flex-direction: column; gap: 4px; }
  .kpi-pill > div { min-width: 0; max-width: 100%; flex-wrap: wrap; row-gap: 2px; }
  .kpi-compare-row { display: flex; align-items: center; gap: 4px; min-width: 0; min-height: 21px; }
  .kpi-compare-badge { display: inline-flex; align-items: center; gap: 3px; min-width: 0; max-width: 100%; padding: 4px 6px; border-radius: 4px; font-size: 9px; line-height: 1.2; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .kpi-compare-badge span { font-size:11px; font-weight: 700; font-variant-numeric:tabular-nums; }
  .kpi-compare-badge--month { color: #52525b; background: #f4f4f5; border: 1px solid #e4e4e7; }
  .kpi-compare-badge--month span { color: #0f172a; }
  .kpi-compare-badge--year { color: #2563eb; background: #eff6ff; border: 1px solid #bfdbfe; }
  .kpi-compare-badge--year span { color: #1e40af; }
  .kpi-status-badge { display: inline-flex; align-items: center; gap: 4px; padding: 5px 8px; border-radius: 4px; font-size: 11px; line-height: 1.2; font-weight: 600; white-space: nowrap; }
  .kpi-status-badge span { font-weight: 700; font-variant-numeric:tabular-nums; }
  .kpi-status-badge--negative { color: #dc2626; background: #fef2f2; border: 1px solid #fecaca; }
  .kpi-status-badge--negative span { color: #b91c1c; }
  .kpi-status-badge--positive { color: #059669; background: #ecfdf5; border: 1px solid #bbf7d0; }
  .kpi-status-badge--positive span { color: #047857; }
  .kpi-date-label {
    position: absolute;
    top: 12px;
    right: 12px;
    color: #a1a1aa;
    max-width:110px;
    font-size: 9px;
    line-height: 1.2;
    font-weight: 700;
    text-align:right;
    white-space:normal;
  }
  .dashboard-kpi-grid #kpi_dpk_date,
  .dashboard-kpi-grid #kpi_laba_date { display:none !important; }
  .kpi-current-value:not([hidden]) {
    position:absolute;
    top:10px;
    right:10px;
    display:inline-flex;
    align-items:center;
    padding:4px 6px;
    border:1px solid #fecaca;
    border-radius:5px;
    color:#b91c1c;
    background:#fef2f2;
    font-size:9px;
    font-weight:700;
    font-variant-numeric:tabular-nums;
    line-height:1.1;
    white-space:nowrap;
  }
  .kpi-current-value--positive:not([hidden]) {
    border-color:#bbf7d0;
    color:#047857;
    background:#ecfdf5;
  }
  .dashboard-kantor-combobox { position:relative; min-width:0; }
  .dashboard-kantor-combobox[hidden] { display:none !important; }
  .dashboard-kantor-combobox__options { position:absolute; top:calc(100% + 4px); left:0; right:0; z-index:160; max-height:220px; overflow:auto; padding:4px; border:1px solid #e4e4e7; border-radius:6px; background:#fff; box-shadow:0 8px 18px rgba(24,24,27,.12); }
  .dashboard-kantor-combobox__option { display:block; width:100%; padding:7px 8px; border:0; border-radius:4px; background:transparent; color:#27272a; font:inherit; font-size:12px; text-align:left; cursor:pointer; }
  .dashboard-kantor-combobox__option:hover, .dashboard-kantor-combobox__option:focus-visible { background:#f4f4f5; outline:none; }
  .dashboard-kantor-combobox__empty { padding:8px; color:#71717a; font-size:11px; }
  .dashboard-page select { min-height:34px; border-color:#e4e4e7 !important; border-radius:6px !important; box-shadow:none !important; color:#3f3f46; font-size:12px; font-weight:500; }
  .dashboard-page select:focus-visible { border-color:#3b82f6 !important; outline:none; box-shadow:0 0 0 3px rgba(59,130,246,.14) !important; }
  .kpi-loading-spinner {
    display: inline-block;
    width: 1em;
    height: 1em;
    border: 2px solid currentColor;
    border-top-color: transparent;
    border-radius: 9999px;
    animation: kpi-spin 0.75s linear infinite;
    vertical-align: -0.12em;
  }
  @keyframes kpi-spin { to { transform: rotate(360deg); } }
  .kpi-compare-row .text-\[9px\] { font-size: 9px; }
  @media (max-width: 639px) {
    .dashboard-page { padding-left:8px; padding-right:8px; }
    .dashboard-header { padding-bottom:9px; margin-bottom:10px; }
    .dashboard-header h1 { font-size:clamp(1.4rem,5vw,1.65rem); }
    .dashboard-header p { max-width:100%; font-size:13px; line-height:1.45; }
    .dashboard-kpi-grid { align-items:stretch; gap:8px; }
    .dashboard-kpi-grid .kpi-card {
      display:flex;
      min-height:138px;
      flex-direction:column;
      align-items:stretch;
      padding:10px !important;
    }
    .dashboard-kpi-grid .kpi-card > p:not(.kpi-date-label) {
      min-height:28px;
      margin:0 0 7px;
      font-size:12px;
      line-height:1.3;
      overflow-wrap:anywhere;
    }
    .dashboard-kpi-grid .kpi-card--npl > p:not(.kpi-date-label),
    .dashboard-kpi-grid .kpi-card--rr > p:not(.kpi-date-label),
    .dashboard-kpi-grid .kpi-card--dpk > p:not(.kpi-date-label),
    .dashboard-kpi-grid .kpi-card--laba > p:not(.kpi-date-label) { padding-right:0; }
    .dashboard-kpi-grid .kpi-card h3 {
      min-width:0;
      min-height:1.2em;
      margin:0 0 8px;
      overflow:hidden;
      font-size:clamp(1.1rem,4.6vw,1.25rem);
      white-space:nowrap;
      text-overflow:ellipsis;
    }
    .dashboard-kpi-grid .kpi-card--laba:last-child { grid-column:1 / -1 !important; }
    .dashboard-kpi-grid .kpi-date-label {
      position:static;
      margin:0 0 6px;
      text-align:left;
      line-height:1.25;
      white-space:normal;
    }
    .dashboard-kpi-grid .kpi-pill { gap:4px; margin-top:auto; }
    .kpi-compare-row { display:grid; grid-template-columns:minmax(0,112px) max-content; min-height:0; width:100%; align-items:center; justify-content:space-between; gap:4px; }
    .kpi-compare-row > .whitespace-nowrap { min-width:0; margin-left:0; justify-self:end; }
    .kpi-status-badge { min-width:0; max-width:100%; padding:6px 8px; font-size:10.5px; }
    .kpi-compare-badge { width:100%; box-sizing:border-box; min-width:0; max-width:100%; padding:4px 6px; font-size:8.5px; overflow:hidden; text-overflow:ellipsis; }
    .kpi-compare-badge span { font-size:11px; }
    .kpi-date-label { font-size:9px; }
  }
  @media (min-width:640px) {
    .dashboard-kpi-grid { grid-template-columns:repeat(3,minmax(0,1fr)); gap:10px; }
  }
  @media (min-width:1024px) {
    .dashboard-kpi-grid { grid-template-columns:repeat(5,minmax(0,1fr)); gap:12px; }
  }
  @media (max-width:420px) {
    .dashboard-savings-grid { grid-template-columns:1fr !important; }
    .dashboard-panel { border-radius:8px !important; }
  }
  @media (max-width:359px) {
    .dashboard-kpi-grid { grid-template-columns:minmax(0,1fr); }
    .dashboard-kpi-grid .kpi-card--laba:last-child { grid-column:auto !important; }
  }
  /* Dashboard theme: keep dark mode readable without changing the light layout. */
  :root[data-monbis-theme="dark"] .dashboard-page {
    background: transparent !important;
    color: #e5e7eb;
  }
  :root[data-monbis-theme="dark"] .dashboard-page .dashboard-header {
    border-color: #334155;
  }
  :root[data-monbis-theme="dark"] .dashboard-page .dashboard-rank-title {
    color:#e5e7eb;
    border-bottom-color:#334155;
  }
  :root[data-monbis-theme="dark"] .dashboard-page .dashboard-rank--branch { --rank-accent:#8ab9ff; --rank-rule:#304b6c; }
  :root[data-monbis-theme="dark"] .dashboard-page .dashboard-rank--npl { --rank-accent:#69ddb0; --rank-rule:#244e43; }
  :root[data-monbis-theme="dark"] .dashboard-page .dashboard-rank--decline { --rank-accent:#62d9d0; --rank-rule:#234d4c; }
  :root[data-monbis-theme="dark"] .dashboard-page .dashboard-rank--ao { --rank-accent:#a5b4fc; --rank-rule:#34395e; }
  :root[data-monbis-theme="dark"] .dashboard-page .dashboard-rank--rr { --rank-accent:#86efac; --rank-rule:#274b37; }
  :root[data-monbis-theme="dark"] .dashboard-page .dashboard-rank--insights { --rank-accent:#d4deea; --rank-rule:#344253; }
  :root[data-monbis-theme="dark"] .dashboard-page .dashboard-insights-card {
    background:linear-gradient(180deg,#18222f 0%,#121a24 100%) !important;
    border-color:#354457 !important;
  }
  :root[data-monbis-theme="dark"] .dashboard-page .bg-white,
  :root[data-monbis-theme="dark"] .dashboard-page .bg-gray-50 {
    background-color: #111827 !important;
  }
  :root[data-monbis-theme="dark"] .dashboard-page .border-gray-100,
  :root[data-monbis-theme="dark"] .dashboard-page .border-gray-200 {
    border-color: #334155 !important;
  }
  :root[data-monbis-theme="dark"] .dashboard-page .border-gray-50 {
    border-color: #1e293b !important;
  }
  :root[data-monbis-theme="dark"] .dashboard-page .text-gray-900,
  :root[data-monbis-theme="dark"] .dashboard-page .text-gray-800,
  :root[data-monbis-theme="dark"] .dashboard-page .text-gray-700 {
    color: #f8fafc !important;
  }
  :root[data-monbis-theme="dark"] .dashboard-page .text-gray-600,
  :root[data-monbis-theme="dark"] .dashboard-page .text-gray-500,
  :root[data-monbis-theme="dark"] .dashboard-page .text-gray-400 {
    color: #94a3b8 !important;
  }
  :root[data-monbis-theme="dark"] .dashboard-page .bg-gray-100 {
    background-color: #1e293b !important;
  }
  :root[data-monbis-theme="dark"] .dashboard-page .bg-blue-50 {
    background-color: #172554 !important;
  }
  :root[data-monbis-theme="dark"] .dashboard-page .bg-blue-200 {
    background-color: #1e40af !important;
  }
  :root[data-monbis-theme="dark"] .dashboard-page .text-blue-700,
  :root[data-monbis-theme="dark"] .dashboard-page .text-blue-800,
  :root[data-monbis-theme="dark"] .dashboard-page .text-blue-900 {
    color: #bfdbfe !important;
  }
  :root[data-monbis-theme="dark"] .dashboard-page .text-blue-600 {
    color: #93c5fd !important;
  }
  :root[data-monbis-theme="dark"] .dashboard-page .text-indigo-700 {
    color: #c7d2fe !important;
  }
  :root[data-monbis-theme="dark"] .dashboard-page select,
  :root[data-monbis-theme="dark"] .dashboard-page input[type="date"] {
    color: #e5e7eb !important;
    background-color: #111827 !important;
    border-color: #475569 !important;
    color-scheme: dark;
  }
  :root[data-monbis-theme="dark"] .dashboard-page select:focus-visible {
    border-color:#60a5fa !important;
    box-shadow:0 0 0 3px rgba(96,165,250,.2) !important;
  }
  :root[data-monbis-theme="dark"] .dashboard-page .dashboard-kantor-combobox__options { border-color:#3f3f46; background:#18181b; box-shadow:0 8px 18px rgba(0,0,0,.35); }
  :root[data-monbis-theme="dark"] .dashboard-page .dashboard-kantor-combobox__option { color:#e4e4e7; }
  :root[data-monbis-theme="dark"] .dashboard-page .dashboard-kantor-combobox__option:hover,
  :root[data-monbis-theme="dark"] .dashboard-page .dashboard-kantor-combobox__option:focus-visible { background:#27272a; }
  :root[data-monbis-theme="dark"] .dashboard-page .dashboard-kantor-combobox__empty { color:#a1a1aa; }
  :root[data-monbis-theme="dark"] #formFilterMaster,
  :root[data-monbis-theme="dark"] #btnToggleFilter {
    background-color: #111827 !important;
    border-color: #334155 !important;
    color: #e5e7eb !important;
  }
  :root[data-monbis-theme="dark"] .dashboard-page .kpi-card {
    background:linear-gradient(180deg, #141820 0%, #0d1118 100%) !important;
    border-color:#293544 !important;
    box-shadow:inset 0 1px 0 rgba(226,237,248,.045) !important;
  }
  :root[data-monbis-theme="dark"] .dashboard-page .kpi-card:hover {
    border-color:#155e75 !important;
    box-shadow:inset 0 1px 0 rgba(226,237,248,.06), 0 0 14px rgba(34,211,238,.08) !important;
  }
  :root[data-monbis-theme="dark"] .dashboard-page .dashboard-panel {
    background:linear-gradient(180deg, #12161d 0%, #0c0f14 100%) !important;
    border-color:#29323e !important;
    box-shadow:inset 0 1px 0 rgba(226,237,248,.045) !important;
  }
  :root[data-monbis-theme="dark"] .dashboard-page .dashboard-kpi-grid .kpi-card > p:not(.kpi-date-label) {
    color:#a9b6c6 !important;
  }
  :root[data-monbis-theme="dark"] .dashboard-page .kpi-date-label {
    color:#96a6b8 !important;
  }
  :root[data-monbis-theme="dark"] .dashboard-page .kpi-card--saldo h3,
  :root[data-monbis-theme="dark"] .dashboard-page .kpi-card--dpk h3,
  :root[data-monbis-theme="dark"] .dashboard-page .kpi-card--laba h3 {
    color:#60a5fa !important;
    text-shadow:0 0 18px rgba(59,130,246,.25);
  }
  :root[data-monbis-theme="dark"] .dashboard-page .kpi-card--npl h3 {
    color:#fb7185 !important;
    text-shadow:0 0 18px rgba(244,63,94,.22);
  }
  :root[data-monbis-theme="dark"] .dashboard-page .kpi-card--rr h3 {
    color:#34d399 !important;
    text-shadow:0 0 18px rgba(16,185,129,.22);
  }
  :root[data-monbis-theme="dark"] .dashboard-page .kpi-compare-badge--month {
    color:#67e8f9;
    background:#083344;
    border-color:#0e7490;
    box-shadow:0 0 10px rgba(34,211,238,.1);
  }
  :root[data-monbis-theme="dark"] .dashboard-page .kpi-compare-badge--month span { color:#ecfeff; }
  :root[data-monbis-theme="dark"] .dashboard-page .kpi-compare-badge--year {
    color:#c4b5fd;
    background:#241247;
    border-color:#6d28d9;
    box-shadow:0 0 10px rgba(139,92,246,.1);
  }
  :root[data-monbis-theme="dark"] .dashboard-page .kpi-compare-badge--year span { color:#ede9fe; }
  :root[data-monbis-theme="dark"] .dashboard-page .kpi-status-badge--negative {
    color:#fda4af; background:#3f101c; border-color:#be123c; box-shadow:0 0 10px rgba(244,63,94,.12);
  }
  :root[data-monbis-theme="dark"] .dashboard-page .kpi-status-badge--negative span { color:#ffe4e6; }
  :root[data-monbis-theme="dark"] .dashboard-page .kpi-status-badge--positive {
    color:#6ee7b7; background:#052e2b; border-color:#059669; box-shadow:0 0 10px rgba(16,185,129,.12);
  }
  :root[data-monbis-theme="dark"] .dashboard-page .kpi-status-badge--positive span { color:#d1fae5; }
  :root[data-monbis-theme="dark"] .dashboard-page .kpi-current-value--negative:not([hidden]) {
    color:#fda4af; background:#3f101c; border-color:#be123c; box-shadow:0 0 10px rgba(244,63,94,.12);
  }
  :root[data-monbis-theme="dark"] .dashboard-page .kpi-current-value--positive:not([hidden]) {
    color:#6ee7b7; background:#052e2b; border-color:#059669; box-shadow:0 0 10px rgba(16,185,129,.12);
  }
  :root[data-monbis-theme="dark"] .dashboard-page .kpi-compare-row .text-green-600 {
    text-shadow:0 0 8px rgba(34,197,94,.3);
  }
  :root[data-monbis-theme="dark"] .dashboard-page .kpi-compare-row .text-red-600 {
    text-shadow:0 0 8px rgba(248,113,113,.3);
  }
  :root[data-monbis-theme="dark"] .dashboard-header__tools .dashboard-navbar-filter-toggle.is-active {
    color:#67e8f9;
    border-color:#0e7490;
    background:#083344;
    box-shadow:0 0 12px rgba(34,211,238,.12);
  }
  :root[data-monbis-theme="dark"] .dashboard-page .custom-scrollbar {
    scrollbar-color: #475569 transparent;
  }
  :root[data-monbis-theme="dark"] .dashboard-page .bg-red-50 {
    background-color: #450a0a !important;
    border-color: #7f1d1d !important;
  }
  :root[data-monbis-theme="dark"] .dashboard-page .bg-green-50 {
    background-color: #052e16 !important;
    border-color: #166534 !important;
  }
</style>

<script>
(() => {
  const initDashboardSmoothScroll = () => {
    const content = document.querySelector('.dashboard-page');
    const wrapper = content?.closest('main');
    if (!content || !wrapper || !window.Lenis || window.__MONBIS_DASHBOARD_LENIS__) return;

    window.__MONBIS_DASHBOARD_LENIS__ = new window.Lenis({
      wrapper,
      content,
      autoRaf: true,
      anchors: true
    });
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initDashboardSmoothScroll, { once: true });
  } else {
    initDashboardSmoothScroll();
  }
})();
</script>

<?php include 'components/scripts.php'; ?>
