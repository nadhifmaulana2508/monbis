<?php
require_once __DIR__ . '/../components/bootstrap.php';
mb_ui_assets('.');

$recapPermissions = is_array($rbacInitialAccess['permissions'] ?? null)
    ? ($rbacInitialAccess['permissions']['page:rekap_proyeksi'] ?? [])
    : [];
$canExportRecap = !empty($recapPermissions['can_export']);
$simulationPermissions = is_array($rbacInitialAccess['permissions'] ?? null)
    ? ($rbacInitialAccess['permissions']['page:simulasi_proyeksi'] ?? [])
    : [];
$canOpenSimulation = !empty($simulationPermissions['can_view']);
$simulationFormUrl = rtrim((string)BASE_APP, '/') . '/form_komitmen_proyeksi';
$recapPeriod = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m');
?>
<style>
  @font-face { font-family:'Geist Sans'; src:url('<?= htmlspecialchars(BASE_APP . '/assets/fonts/geist-sans-variable.woff2', ENT_QUOTES, 'UTF-8') ?>') format('woff2'); font-style:normal; font-weight:100 900; font-display:swap; }
  #rekapProyeksi { --rp-border:#e3e8ef; --rp-muted:#657890; --rp-ink:#102f50; display:flex; flex-direction:column; gap:12px; width:100%; min-width:0; min-height:calc(100dvh - 64px); margin:0; padding:16px 18px 22px; color:#26364c; background:#f1f3f8; font-family:'Geist Sans',system-ui,'Segoe UI',Roboto,Arial,sans-serif; }
  #rekapProyeksi * { box-sizing:border-box; }
  #rekapProyeksi h1,#rekapProyeksi h2,#rekapProyeksi p { margin:0; }
  #rekapProyeksi .rp-card { min-width:0; border:1px solid var(--rp-border); border-radius:9px; background:#fff; }
  #rekapProyeksi .rp-header { display:flex; align-items:center; justify-content:space-between; gap:16px; padding:14px 17px; }
  #rekapProyeksi .rp-header-actions { display:flex; flex:0 0 auto; align-items:center; gap:7px; }
  #rekapProyeksi .rp-header h1 { color:var(--rp-ink); font-size:23px; font-weight:820; letter-spacing:-.02em; line-height:1.2; }
  #rekapProyeksi .rp-header p { margin-top:4px; color:var(--rp-muted); font-size:12px; line-height:1.45; }
  #rekapProyeksi .rp-period-note { margin-top:5px; color:#77869a; font-size:10px; }
  #rekapProyeksi .rp-filter { display:grid; grid-template-columns:minmax(190px,250px) minmax(220px,1fr) auto; align-items:end; gap:10px; padding:12px 14px; }
  #rekapProyeksi .rp-filter[hidden],#rekapProyeksi .rp-kpis[hidden] { display:none !important; }
  #rekapProyeksi .rp-field { display:grid; min-width:0; gap:5px; }
  #rekapProyeksi .rp-field[hidden] { display:none; }
  #rekapProyeksi .rp-field label { color:#4d6178; font-size:10px; font-weight:750; }
  #rekapProyeksi .rp-field input,#rekapProyeksi .rp-field select { width:100%; min-width:0; min-height:38px; border:1px solid #d5dfeb; border-radius:6px; padding:0 10px; background:#f8fafc; color:#24384f; font:inherit; font-size:12px; }
  #rekapProyeksi .rp-filter-actions { display:flex; align-items:center; gap:7px; }
  #rekapProyeksi .rp-button { display:inline-flex; min-height:38px; align-items:center; justify-content:center; gap:7px; border:1px solid #153b61; border-radius:6px; padding:0 13px; background:#153b61; color:#fff; font:inherit; font-size:11px; font-weight:800; text-decoration:none; white-space:nowrap; cursor:pointer; }
  #rekapProyeksi .rp-button:hover { background:#0f2e4d; }
  #rekapProyeksi .rp-button-secondary { border-color:#cbd8e6; background:#fff; color:#315b82; }
  #rekapProyeksi .rp-button-secondary:hover { background:#f5f8fc; }
  #rekapProyeksi .rp-link-button { display:inline-flex; min-height:38px; align-items:center; border:0; padding:0 5px; background:transparent; color:#315b82; font:inherit; font-size:11px; font-weight:700; text-decoration:underline; text-underline-offset:3px; cursor:pointer; }
  #rekapProyeksi .rp-message { display:none; border:1px solid #bfdbfe; border-left:3px solid #2563eb; border-radius:6px; padding:9px 11px; background:#eff6ff; color:#1e3a5f; font-size:11px; line-height:1.45; }
  #rekapProyeksi .rp-message.is-visible { display:block; }
  #rekapProyeksi .rp-message.is-error { border-color:#fecaca; border-left-color:#dc2626; background:#fef2f2; color:#991b1b; }
  #rekapProyeksi .rp-kpis { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:10px; }
  #rekapProyeksi .rp-kpi { min-width:0; padding:13px 15px 12px; box-shadow:0 1px 2px #102f500d; }
  #rekapProyeksi .rp-kpi:first-child { border-left:4px solid #e8a313; }
  #rekapProyeksi .rp-kpi-label { color:#647890; font-size:10px; font-weight:800; letter-spacing:.035em; text-transform:uppercase; }
  #rekapProyeksi .rp-kpi-value { margin-top:3px; color:#123a60; font-size:25px; font-weight:850; letter-spacing:-.025em; line-height:1.2; font-variant-numeric:tabular-nums; overflow-wrap:anywhere; }
  #rekapProyeksi .rp-kpi-note { margin-top:2px; color:#6d8097; font-size:10px; line-height:1.4; }
  #rekapProyeksi .rp-results { overflow:hidden; }
  #rekapProyeksi .rp-results-head { display:flex; align-items:center; justify-content:space-between; gap:10px; min-height:42px; padding:9px 13px; border-bottom:1px solid #e7edf4; }
  #rekapProyeksi .rp-results-head h2 { color:#203a56; font-size:13px; font-weight:800; }
  #rekapProyeksi .rp-results-head span { color:var(--rp-muted); font-size:10px; }
  #rekapProyeksi .rp-table-wrap { width:100%; max-height:min(68vh,680px); overflow:auto; overscroll-behavior:contain; scrollbar-width:thin; }
  #rekapProyeksi table { width:100%; min-width:1120px; border-collapse:separate; border-spacing:0; color:#30445c; font-size:11px; }
  #rekapProyeksi th,#rekapProyeksi td { padding:9px 10px; border-bottom:1px solid #e8edf4; text-align:left; vertical-align:middle; }
  #rekapProyeksi th { position:sticky; top:0; z-index:1; background:#f5f8fc; color:#4e6178; font-size:9px; font-weight:850; letter-spacing:.025em; text-transform:uppercase; white-space:nowrap; }
  #rekapProyeksi tbody tr:hover td { background:#fafbfd; }
  #rekapProyeksi td.rp-num { text-align:right; font-variant-numeric:tabular-nums; white-space:nowrap; }
  #rekapProyeksi .rp-branch { min-width:145px; color:#1f3650; font-size:11px; font-weight:750; white-space:nowrap; }
  #rekapProyeksi td small { display:block; margin-top:3px; color:#718198; font-size:9px; line-height:1.35; }
  #rekapProyeksi .rp-group-row td { padding:7px 10px; background:#edf1f5; color:#26435f; font-size:10px; font-weight:850; }
  #rekapProyeksi .rp-group-total td { border-top:2px solid #d6e0eb; background:#f8fafc; color:#203a56; font-weight:800; }
  #rekapProyeksi .rp-group-total .rp-branch { color:#203a56; }
  #rekapProyeksi .rp-status,#rekapProyeksi .rp-target { display:inline-flex; min-height:23px; align-items:center; justify-content:center; border-radius:5px; padding:3px 7px; font-size:9px; font-weight:800; white-space:nowrap; }
  #rekapProyeksi .rp-status-default,#rekapProyeksi .rp-target-none { background:#edf1f5; color:#5b6c7e; }
  #rekapProyeksi .rp-status-draft { background:#e8edf3; color:#52657a; }
  #rekapProyeksi .rp-status-diajukan,#rekapProyeksi .rp-status-diajukan_pusat { background:#e7effa; color:#285b90; }
  #rekapProyeksi .rp-status-direviu,#rekapProyeksi .rp-target-partial { background:#fff2d5; color:#8a5b00; }
  #rekapProyeksi .rp-status-disetujui,#rekapProyeksi .rp-target-met { background:#e4f4e9; color:#177245; }
  #rekapProyeksi .rp-status-perlu_revisi,#rekapProyeksi .rp-target-missed { background:#fcebea; color:#b42318; }
  #rekapProyeksi .rp-status-link { text-decoration:none; cursor:pointer; }
  #rekapProyeksi .rp-status-link:hover { filter:brightness(.96); }
  #rekapProyeksi .rp-status-link:focus-visible,#rekapProyeksi .rp-branch-link:focus-visible { outline:3px solid #93c5fd; outline-offset:2px; }
  #rekapProyeksi .rp-branch-link { color:inherit; text-decoration:none; }
  #rekapProyeksi .rp-branch-link:hover { text-decoration:underline; text-underline-offset:2px; }
  #rekapProyeksi .rp-positive { color:#168252; font-weight:750; }
  #rekapProyeksi .rp-empty { padding:30px 12px; color:#667b91; text-align:center; }
  #rekapProyeksi .rp-table-wrap:focus-visible,#rekapProyeksi :is(button,input,select):focus-visible { outline:3px solid #93c5fd; outline-offset:2px; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi { --rp-border:#334155; --rp-muted:#a7b4c5; --rp-ink:#e7edf5; color:#d5deea; background:#0b1220; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi .rp-card { background:#111c2d; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi .rp-period-note { color:#94a3b8; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi .rp-field label { color:#cbd5e1; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi .rp-kpi-value { color:#dbeafe; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi .rp-kpi-label { color:#a9b8cb; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi .rp-kpi-note { color:#a7b4c5; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi .rp-results-head h2 { color:#dbeafe; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi .rp-field input,:is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi .rp-field select { border-color:#334155; background:#0f172a; color:#e2e8f0; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi .rp-link-button { color:#93c5fd; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi .rp-button-secondary { border-color:#475569; background:#1e293b; color:#dbeafe; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi .rp-button-secondary:hover { background:#29384c; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi .rp-results-head { border-color:#334155; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi table { color:#d5deea; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi th { background:#1e293b; color:#cbd5e1; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi th,:is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi td { border-color:#293548; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi .rp-branch { color:#e2e8f0; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi td small { color:#94a3b8; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi tbody tr:hover td { background:#172335; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi .rp-group-row td { background:#1e293b; color:#dbeafe; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi .rp-group-total td { border-top-color:#475569; background:#172335; color:#e2e8f0; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi .rp-group-total .rp-branch { color:#e2e8f0; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi .rp-empty { color:#a7b4c5; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi .rp-status-default,:is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi .rp-target-none { background:#334155; color:#cbd5e1; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi .rp-status-draft { background:#334155; color:#e2e8f0; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi .rp-status-diajukan,:is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi .rp-status-diajukan_pusat { background:#172b45; color:#bfdbfe; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi .rp-status-direviu,:is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi .rp-target-partial { background:#422f09; color:#fde68a; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi .rp-status-disetujui,:is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi .rp-target-met { background:#063c28; color:#86efac; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi .rp-status-perlu_revisi,:is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi .rp-target-missed { background:#451a1a; color:#fca5a5; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi .rp-message { border-color:#1e3a5f; border-left-color:#60a5fa; background:#172554; color:#dbeafe; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #rekapProyeksi .rp-message.is-error { border-color:#7f1d1d; border-left-color:#f87171; background:#450a0a; color:#fecaca; }
  @media(max-width:900px) { #rekapProyeksi .rp-kpis { grid-template-columns:repeat(2,minmax(0,1fr)); } }
  @media(max-width:900px) { #rekapProyeksi .rp-filter { grid-template-columns:minmax(170px,.8fr) minmax(200px,1fr) auto; } }
  @media(max-width:700px) { #rekapProyeksi .rp-filter { grid-template-columns:repeat(2,minmax(0,1fr)); } #rekapProyeksi .rp-filter-actions { grid-column:1/-1; justify-content:flex-end; } }
  @media(max-width:600px) { #rekapProyeksi { gap:9px; padding:9px 8px 16px; } #rekapProyeksi .rp-header { align-items:flex-start; flex-direction:column; padding:12px; } #rekapProyeksi .rp-header h1 { font-size:20px; } #rekapProyeksi .rp-header-actions { width:100%; flex-wrap:wrap; } #rekapProyeksi .rp-header-actions .rp-button { flex:1; } #rekapProyeksi .rp-filter { gap:9px; padding:11px; } #rekapProyeksi .rp-field input,#rekapProyeksi .rp-field select { min-height:43px; font-size:14px; } #rekapProyeksi .rp-filter-actions { grid-column:1/-1; } #rekapProyeksi .rp-filter-actions .rp-button { flex:1; min-height:43px; } #rekapProyeksi .rp-results-head { align-items:flex-start; flex-direction:column; } #rekapProyeksi .rp-table-wrap { max-height:min(58vh,560px); } #rekapProyeksi .rp-kpi { padding:11px; } #rekapProyeksi .rp-kpi-value { font-size:21px; } }
  @media(max-width:360px) { #rekapProyeksi .rp-filter,#rekapProyeksi .rp-kpis { grid-template-columns:1fr; } }
</style>

<main id="rekapProyeksi" class="mb-report-page" data-can-open="<?= $canOpenSimulation ? '1' : '0' ?>" data-form-url="<?= htmlspecialchars($simulationFormUrl, ENT_QUOTES, 'UTF-8') ?>">
  <header class="rp-card rp-header">
    <div>
      <h1 id="rpTitle">Rekap Proyeksi</h1>
      <p>Satu baris per cabang memakai simulasi terbaru. Actual memakai Closing M-1.</p>
      <div id="rpPeriodNote" class="rp-period-note">Pilih periode untuk melihat posisi dan status simulasi.</div>
    </div>
    <div class="rp-header-actions">
      <button id="rpFilterToggle" class="rp-button rp-button-secondary" type="button" aria-expanded="false" aria-controls="rpFilter"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 5h16l-6 7v5l-4 2v-7L4 5Z"/></svg><span id="rpFilterToggleLabel">Buka filter</span></button>
      <button id="rpSummaryToggle" class="rp-button rp-button-secondary" type="button" aria-expanded="true" aria-controls="rpSummary"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 19V5m0 14h16M8 15l3-4 3 2 5-7"/></svg><span id="rpSummaryToggleLabel">Sembunyikan ringkasan</span></button>
    </div>
  </header>

  <form id="rpFilter" class="rp-card rp-filter" hidden>
    <div class="rp-field"><label for="rpPeriod">Periode</label><input id="rpPeriod" name="period" type="month" value="<?= htmlspecialchars($recapPeriod, ENT_QUOTES, 'UTF-8') ?>" required></div>
    <div id="rpRegionField" class="rp-field"><label for="rpRegion">Wilayah</label><select id="rpRegion" name="wilayah"><option value="ALL">Semua wilayah</option><option value="KORWIL:SEMARANG">Korwil Semarang</option><option value="KORWIL:SOLO">Korwil Solo</option><option value="KORWIL:BANYUMAS">Korwil Banyumas</option><option value="KORWIL:PEKALONGAN">Korwil Pekalongan</option></select></div>
    <div class="rp-filter-actions">
      <button class="rp-button" type="submit"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m21 3-7.5 18-3.5-7-7-3.5L21 3Z"/><path d="M10 14 21 3"/></svg>Tampilkan</button>
      <?php if ($canExportRecap): ?><button id="rpExport" class="rp-button rp-button-secondary" type="button"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3v12m0 0 4-4m-4 4-4-4M5 16v4h14v-4"/></svg>Unduh CSV</button><?php endif; ?>
      <button id="rpReset" class="rp-link-button" type="reset">Reset</button>
    </div>
  </form>

  <p id="rpMessage" class="rp-message" role="status" aria-live="polite"></p>

  <section id="rpSummary" class="rp-kpis" aria-label="Ringkasan simulasi periode">
    <article class="rp-card rp-kpi"><div class="rp-kpi-label">KYD Konsolidasi (Simulasi)</div><div id="rpKyd" class="rp-kpi-value">—</div><div id="rpKydNote" class="rp-kpi-note">Menunggu data.</div></article>
    <article class="rp-card rp-kpi"><div class="rp-kpi-label">RR Konsolidasi</div><div id="rpRr" class="rp-kpi-value">—</div><div id="rpRrNote" class="rp-kpi-note">Menunggu data.</div></article>
    <article class="rp-card rp-kpi"><div class="rp-kpi-label">NPL Konsolidasi</div><div id="rpNpl" class="rp-kpi-value">—</div><div id="rpNplNote" class="rp-kpi-note">Menunggu data.</div></article>
    <article class="rp-card rp-kpi"><div class="rp-kpi-label">Kelengkapan</div><div id="rpCoverage" class="rp-kpi-value">—</div><div id="rpCoverageNote" class="rp-kpi-note">Menunggu data.</div></article>
  </section>

  <section class="rp-card rp-results" aria-labelledby="rpResultsTitle">
    <div class="rp-results-head"><h2 id="rpResultsTitle">Rekap cabang</h2><span id="rpResultCount">Memuat data...</span></div>
    <div class="rp-table-wrap" tabindex="0" aria-label="Rekap proyeksi cabang, geser tabel ke samping untuk melihat semua kolom">
      <table>
        <thead><tr><th>Cabang</th><th>RR Aktual M-1</th><th>NPL Aktual M-1</th><th>Status simulasi</th><th>KYD EOM</th><th>RR EOM</th><th>NPL EOM</th><th>Recovery NPL</th><th>Kebutuhan ↑ DPD 0</th><th>Kebutuhan ↓ NPL</th><th>Target</th></tr></thead>
        <tbody id="rpRows"><tr><td class="rp-empty" colspan="11">Memuat rekap proyeksi...</td></tr></tbody>
      </table>
    </div>
  </section>
</main>

<script>
(() => {
  const root = document.getElementById('rekapProyeksi');
  if (!root) return;
  const $ = id => document.getElementById(id);
  const form = $('rpFilter');
  const period = $('rpPeriod');
  const region = $('rpRegion');
  const endpoint = `${window.BASE_APP || ''}/api/komitmen/projection-recap`;
  const canOpenSimulation = root.dataset.canOpen === '1';
  const simulationFormUrl = root.dataset.formUrl;
  const numberFormat = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
  const decimalFormat = new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const state = { rows: [], busy: false, allowRegion: true };

  function num(value) {
    const parsed = Number(value);
    return value !== null && value !== '' && Number.isFinite(parsed) ? parsed : null;
  }
  function compactMoney(value, includeRp = false) {
    const amount = num(value);
    if (amount === null) return '—';
    const prefix = includeRp ? 'Rp ' : '';
    const abs = Math.abs(amount);
    if (abs >= 1e12) return `${prefix}${decimalFormat.format(amount / 1e12)} T`;
    if (abs >= 1e9) return `${prefix}${decimalFormat.format(amount / 1e9)} M`;
    if (abs >= 1e6) return `${prefix}${decimalFormat.format(amount / 1e6)} jt`;
    return `${prefix}${numberFormat.format(amount)}`;
  }
  function pct(value) {
    const ratio = num(value);
    return ratio === null ? '—' : `${decimalFormat.format(ratio * 100)}%`;
  }
  function monthLabel(value) {
    const match = String(value || '').match(/^(\d{4})-(\d{2})/);
    return match ? new Intl.DateTimeFormat('id-ID', { month: 'long', year: 'numeric' }).format(new Date(Number(match[1]), Number(match[2]) - 1, 1)) : '—';
  }
  function dateLabel(value) {
    const match = String(value || '').match(/^(\d{4})-(\d{2})-(\d{2})/);
    return match ? new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }).format(new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]))) : '—';
  }
  function setMessage(message, isError = false) {
    const box = $('rpMessage');
    box.textContent = message;
    box.classList.toggle('is-visible', !!message);
    box.classList.toggle('is-error', !!isError);
  }
  function closingMetrics(row) {
    const closing = row && row.closing;
    if (!closing || !num(closing.row_count ?? 1)) return null;
    const l = num(closing.l) || 0;
    const dp = num(closing.dp) || 0;
    const kl = num(closing.kl) || 0;
    const doubtful = num(closing.d) || 0;
    const loss = num(closing.m) || 0;
    const kyd = l + dp + kl + doubtful + loss;
    const npl = kl + doubtful + loss;
    return { kyd, dpd0: num(closing.dpd0) || 0, npl, rr: kyd > 0 ? (num(closing.dpd0) || 0) / kyd : null, nplRatio: kyd > 0 ? npl / kyd : null };
  }
  function projectionOf(row) {
    const projection = row && row.commitment && row.commitment.projection;
    if (!projection || typeof projection !== 'object') return null;
    const balances = projection.balances || {};
    if (num(balances.kyd) === null) return null;
    return { balances, ratios: projection.ratios || {}, targets: projection.targets || {}, applied: projection.applied || {} };
  }
  function targetCount(targets) {
    if (!targets || typeof targets.rr_met !== 'boolean' || typeof targets.npl_met !== 'boolean') return null;
    return Number(targets.rr_met) + Number(targets.npl_met);
  }
  function statusText(status) {
    return ({ draft: 'Draft', diajukan: 'Diajukan ke Korwil', diajukan_pusat: 'Diajukan ke Pusat', direviu: 'Review Pusat', disetujui: 'Disetujui', perlu_revisi: 'Perlu revisi' })[status] || status || 'Belum ada simulasi';
  }
  function addCell(row, value, className = '') {
    const cell = document.createElement('td');
    if (className) cell.className = className;
    cell.textContent = value === null || value === undefined || value === '' ? '—' : String(value);
    row.append(cell);
    return cell;
  }
  function addBadge(row, label, className) {
    const cell = document.createElement('td');
    const badge = document.createElement('span');
    badge.className = className;
    badge.textContent = label;
    cell.append(badge);
    row.append(cell);
  }
  function addStatusLink(row, label, className, href, description) {
    const cell = document.createElement('td');
    const link = document.createElement('a');
    link.className = `${className} rp-status-link`;
    link.href = href;
    link.textContent = label;
    link.title = description;
    link.setAttribute('aria-label', description);
    cell.append(link);
    row.append(cell);
  }
  function simulationUrl(item, create = false) {
    const record = item.commitment || {};
    const params = new URLSearchParams({
      period: String(record.period_month || period.value).slice(0, 7),
      branch: String(item.branch_code || ''),
      basis: record.nominal_field || 'saldo_bank',
    });
    if (create) {
      params.set('new_simulation', '1');
      params.set('acting_as', 'cabang');
    } else {
      params.set('record_id', String(record.id));
      const role = record.status === 'diajukan' ? 'korwil'
        : ['diajukan_pusat', 'direviu', 'disetujui'].includes(record.status) ? 'pusat' : 'cabang';
      params.set('acting_as', role);
    }
    const korwil = String(item.korwil_code || 'semarang').toLowerCase();
    params.set('acting_korwil', ['semarang', 'solo', 'banyumas', 'pekalongan'].includes(korwil) ? korwil : 'semarang');
    return `${simulationFormUrl}?${params.toString()}`;
  }
  function renderKpis(rows, totalBranches = rows.length) {
    const projected = rows.map(row => ({ row, projection: projectionOf(row), closing: closingMetrics(row) })).filter(item => item.projection);
    const initial = projected.reduce((sum, item) => {
      if (item.closing) {
        sum.kyd += item.closing.kyd;
        sum.dpd0 += item.closing.dpd0;
        sum.npl += item.closing.npl;
      }
      return sum;
    }, { kyd: 0, dpd0: 0, npl: 0 });
    const final = projected.reduce((sum, item) => {
      const balance = item.projection.balances;
      sum.kyd += num(balance.kyd) || 0;
      sum.dpd0 += num(balance.dpd0) || 0;
      sum.npl += num(balance.npl) || 0;
      return sum;
    }, { kyd: 0, dpd0: 0, npl: 0 });
    const initialRr = initial.kyd > 0 ? initial.dpd0 / initial.kyd : null;
    const finalRr = final.kyd > 0 ? final.dpd0 / final.kyd : null;
    const initialNpl = initial.kyd > 0 ? initial.npl / initial.kyd : null;
    const finalNpl = final.kyd > 0 ? final.npl / final.kyd : null;
    const complete = projected.filter(item => targetCount(item.projection.targets) === 2).length;
    const pp = (current, previous) => current === null || previous === null ? '—' : `${current - previous > 0 ? '+' : ''}${decimalFormat.format((current - previous) * 100)} pp`;
    $('rpKyd').textContent = projected.length ? compactMoney(final.kyd, true) : '—';
    $('rpKydNote').textContent = projected.length ? `Closing M-1 ${compactMoney(initial.kyd, true)} · ${projected.length} cabang disimulasi` : 'Belum ada simulasi untuk periode ini.';
    $('rpRr').textContent = pct(finalRr);
    $('rpRrNote').textContent = initialRr === null ? 'Actual M-1 belum tersedia.' : `M-1 ${pct(initialRr)} · ${pp(finalRr, initialRr)} · cabang disimulasi`;
    $('rpNpl').textContent = pct(finalNpl);
    $('rpNplNote').textContent = initialNpl === null ? 'Actual M-1 belum tersedia.' : `M-1 ${pct(initialNpl)} · ${pp(finalNpl, initialNpl)} · cabang disimulasi`;
    $('rpCoverage').textContent = `${projected.length}/${totalBranches}`;
    $('rpCoverageNote').textContent = `${complete} cabang mencapai dua target`;
  }
  function renderKorwilTotal(body, group, rows) {
    const total = {
      inputs: 0, closingKyd: 0, closingDpd0: 0, closingNpl: 0, hasClosing: false,
      kyd: 0, dpd0: 0, npl: 0, hasProjection: false, recovery: 0,
      dpd0Needed: 0, hasDpd0Need: false, nplNeeded: 0, hasNplNeed: false,
      targetMet: 0, targetCount: 0
    };
    for (const row of rows) {
      if (!row.commitment) continue;
      total.inputs++;
      const closing = closingMetrics(row);
      if (closing) {
        total.hasClosing = true;
        total.closingKyd += closing.kyd;
        total.closingDpd0 += closing.dpd0;
        total.closingNpl += closing.npl;
      }
      const projection = projectionOf(row);
      if (!projection) continue;
      total.hasProjection = true;
      total.kyd += num(projection.balances.kyd) || 0;
      total.dpd0 += num(projection.balances.dpd0) || 0;
      total.npl += num(projection.balances.npl) || 0;
      total.recovery += ['recovery_npl', 'npl_upgrade', 'npl_backflow'].reduce((sum, key) => sum + (num(projection.applied[key]) || 0), 0);
      const dpd0Need = num(projection.targets.dpd0_needed);
      const nplNeed = num(projection.targets.npl_reduction_needed);
      if (dpd0Need !== null) { total.dpd0Needed += dpd0Need; total.hasDpd0Need = true; }
      if (nplNeed !== null) { total.nplNeeded += nplNeed; total.hasNplNeed = true; }
      const passed = targetCount(projection.targets);
      if (passed !== null) { total.targetMet += passed; total.targetCount += 2; }
    }

    const tr = document.createElement('tr');
    tr.className = 'rp-group-total';
    addCell(tr, `Total ${group}`, 'rp-branch');
    addCell(tr, total.hasClosing && total.closingKyd > 0 ? pct(total.closingDpd0 / total.closingKyd) : '', 'rp-num');
    addCell(tr, total.hasClosing && total.closingKyd > 0 ? pct(total.closingNpl / total.closingKyd) : '', 'rp-num');
    addCell(tr, total.inputs ? `${total.inputs} input` : '', 'rp-num');
    addCell(tr, total.hasProjection ? compactMoney(total.kyd) : '', 'rp-num');
    addCell(tr, total.hasProjection && total.kyd > 0 ? pct(total.dpd0 / total.kyd) : '', 'rp-num');
    addCell(tr, total.hasProjection && total.kyd > 0 ? pct(total.npl / total.kyd) : '', 'rp-num');
    addCell(tr, total.hasProjection ? compactMoney(total.recovery) : '', 'rp-num');
    addCell(tr, total.hasDpd0Need ? compactMoney(total.dpd0Needed) : '', 'rp-num');
    addCell(tr, total.hasNplNeed ? compactMoney(total.nplNeeded) : '', 'rp-num');
    if (total.targetCount) {
      const targetClass = total.targetMet === total.targetCount ? 'rp-target rp-target-met' : total.targetMet > 0 ? 'rp-target rp-target-partial' : 'rp-target rp-target-missed';
      addBadge(tr, `${total.targetMet}/${total.targetCount} target`, targetClass);
    } else addCell(tr, '');
    body.append(tr);
  }

  function renderRows(rows) {
    const body = $('rpRows');
    body.replaceChildren();
    if (!rows.length) {
      const tr = document.createElement('tr');
      const td = document.createElement('td');
      td.colSpan = 11;
      td.className = 'rp-empty';
      td.textContent = 'Tidak ada cabang pada periode atau wilayah ini.';
      tr.append(td);
      body.append(tr);
      return;
    }
    let currentGroup = null;
    let currentGroupRows = [];
    for (const item of rows) {
      const group = item.korwil_name || 'Wilayah belum ditetapkan';
      if (group !== currentGroup) {
        if (currentGroup !== null) renderKorwilTotal(body, currentGroup, currentGroupRows);
        currentGroup = group;
        currentGroupRows = [];
        const groupRow = document.createElement('tr');
        groupRow.className = 'rp-group-row';
        const groupCell = document.createElement('td');
        groupCell.colSpan = 11;
        groupCell.textContent = group;
        groupRow.append(groupCell);
        body.append(groupRow);
      }
      currentGroupRows.push(item);
      const tr = document.createElement('tr');
      const hasData = !!item.commitment;
      const branch = addCell(tr, `${item.branch_code} · ${item.branch_name}`, 'rp-branch');
      if (!hasData && canOpenSimulation) {
        const link = document.createElement('a');
        link.className = 'rp-branch-link';
        link.href = simulationUrl(item, true);
        link.textContent = `${item.branch_code} · ${item.branch_name}`;
        link.setAttribute('aria-label', `Buat simulasi untuk ${item.branch_code} ${item.branch_name} periode ${monthLabel(period.value)}`);
        branch.replaceChildren(link);
      }
      const closing = hasData ? closingMetrics(item) : null;
      const projection = hasData ? projectionOf(item) : null;
      if (closing && item.closing.snapshot_date) {
        const small = document.createElement('small');
        small.textContent = `Closing ${dateLabel(item.closing.snapshot_date)}`;
        branch.append(small);
      }
      addCell(tr, hasData && closing ? pct(closing.rr) : (hasData ? '—' : ''), 'rp-num');
      addCell(tr, hasData && closing ? pct(closing.nplRatio) : (hasData ? '—' : ''), 'rp-num');
      const status = item.commitment && item.commitment.status;
      if (hasData && canOpenSimulation) addStatusLink(tr, statusText(status), `rp-status rp-status-${status || 'default'}`, simulationUrl(item), `Buka form ${statusText(status)} untuk ${item.branch_code} ${item.branch_name}`);
      else if (hasData) addBadge(tr, statusText(status), `rp-status rp-status-${status || 'default'}`);
      else addCell(tr, '');
      addCell(tr, projection ? compactMoney(projection.balances.kyd) : (hasData ? '—' : ''), 'rp-num');
      addCell(tr, projection ? pct(projection.ratios.rr) : (hasData ? '—' : ''), 'rp-num');
      addCell(tr, projection ? pct(projection.ratios.npl) : (hasData ? '—' : ''), 'rp-num');
      const applied = projection ? projection.applied : null;
      const recovery = applied ? ['recovery_npl', 'npl_upgrade', 'npl_backflow'].reduce((total, key) => total + (num(applied[key]) || 0), 0) : null;
      addCell(tr, recovery === null ? (hasData ? '—' : '') : compactMoney(recovery), 'rp-num');
      addCell(tr, projection ? compactMoney(projection.targets.dpd0_needed) : (hasData ? '—' : ''), 'rp-num');
      addCell(tr, projection ? compactMoney(projection.targets.npl_reduction_needed) : (hasData ? '—' : ''), 'rp-num');
      const count = projection ? targetCount(projection.targets) : null;
      const targetLabel = count === null ? 'Belum ada' : count === 2 ? '2 target' : count === 1 ? '1 target' : 'Belum';
      const targetClass = count === null ? 'rp-target rp-target-none' : count === 2 ? 'rp-target rp-target-met' : count === 1 ? 'rp-target rp-target-partial' : 'rp-target rp-target-missed';
      if (hasData) addBadge(tr, targetLabel, targetClass);
      else addCell(tr, '');
      body.append(tr);
    }
    if (currentGroup !== null) renderKorwilTotal(body, currentGroup, currentGroupRows);
  }
  function updateRegionAccess(data) {
    state.allowRegion = !!data.allow_korwil_selection;
    $('rpRegionField').hidden = !state.allowRegion;
    if (data.selected_korwil) region.value = `KORWIL:${data.selected_korwil}`;
    else if (data.selected_korwil === null && !state.allowRegion) region.value = 'ALL';
  }
  async function load() {
    if (state.busy) return;
    if (!period.value) return;
    state.busy = true;
    setMessage('');
    $('rpResultCount').textContent = 'Memuat data...';
    $('rpRows').innerHTML = '<tr><td class="rp-empty" colspan="11">Memuat rekap proyeksi...</td></tr>';
    const query = new URLSearchParams({ period: period.value, kode_cabang: region.value || 'ALL', nominal_field: 'saldo_bank' });
    try {
      const response = window.apiFetch
        ? await window.apiFetch(`${endpoint}?${query}`)
        : await fetch(`${endpoint}?${query}`, { credentials: 'include' });
      const json = await response.json();
      if (!response.ok || json.status !== 200) throw new Error(json.message || 'Rekap proyeksi gagal dimuat.');
      const data = json.data || {};
      const allRows = data.rows || [];
      updateRegionAccess(data);
      const isKorwilView = !!data.selected_korwil && (!data.allow_korwil_selection || region.value === `KORWIL:${data.selected_korwil}`);
      state.rows = isKorwilView ? allRows.filter(row => !!row.commitment) : allRows;
      renderKpis(state.rows, allRows.length);
      renderRows(state.rows);
      $('rpResultsTitle').textContent = `Rekap Proyeksi ${monthLabel(data.period)}`;
      $('rpTitle').textContent = `Rekap Proyeksi ${monthLabel(data.period)}`;
      $('rpPeriodNote').textContent = `Closing M-1 ${dateLabel(data.closing_date)} · Saldo Bank · Satu status terbaru per cabang`;
      $('rpResultCount').textContent = isKorwilView
        ? `${numberFormat.format(state.rows.length)} input · ${numberFormat.format(allRows.length)} cabang di ${region.options[region.selectedIndex]?.textContent || 'Korwil'}`
        : `${numberFormat.format(allRows.length)} cabang · ${numberFormat.format(state.rows.filter(row => projectionOf(row)).length)} simulasi`;
    } catch (error) {
      $('rpRows').innerHTML = '<tr><td class="rp-empty" colspan="11">Rekap proyeksi belum dapat dimuat.</td></tr>';
      $('rpResultCount').textContent = 'Gagal memuat';
      setMessage(error.message || 'Rekap proyeksi gagal dimuat.', true);
    } finally {
      state.busy = false;
    }
  }
  $('rpFilterToggle').addEventListener('click', () => {
    const open = form.hidden;
    form.hidden = !open;
    $('rpFilterToggle').setAttribute('aria-expanded', String(open));
    $('rpFilterToggleLabel').textContent = open ? 'Tutup filter' : 'Buka filter';
  });
  $('rpSummaryToggle').addEventListener('click', () => {
    const open = $('rpSummary').hidden;
    $('rpSummary').hidden = !open;
    $('rpSummaryToggle').setAttribute('aria-expanded', String(open));
    $('rpSummaryToggleLabel').textContent = open ? 'Sembunyikan ringkasan' : 'Tampilkan ringkasan';
  });
  form.addEventListener('submit', event => { event.preventDefault(); load(); });
  form.addEventListener('reset', () => setTimeout(load, 0));
  $('rpExport')?.addEventListener('click', () => {
    const headers = ['Periode', 'Wilayah', 'Kode Cabang', 'Cabang', 'Status simulasi', 'RR Aktual M-1', 'NPL Aktual M-1', 'KYD EOM', 'RR EOM', 'NPL EOM', 'Recovery NPL', 'Kebutuhan DPD 0', 'Kebutuhan pengurangan NPL', 'Target tercapai'];
    const quote = value => `"${String(value ?? '').replace(/"/g, '""')}"`;
    const safeText = value => {
      const text = String(value ?? '');
      return /^[=+\-@\t\r]/.test(text) ? `'${text}` : text;
    };
    const records = state.rows.map(row => {
      const hasData = !!row.commitment;
      const closing = hasData ? closingMetrics(row) : null;
      const projection = hasData ? projectionOf(row) : null;
      const applied = projection ? projection.applied : {};
      const recovery = projection ? ['recovery_npl', 'npl_upgrade', 'npl_backflow'].reduce((total, key) => total + (num(applied[key]) || 0), 0) : null;
      const count = projection ? targetCount(projection.targets) : null;
      const values = [
        monthLabel(period.value), safeText(row.korwil_name || ''), safeText(row.branch_code || ''),
        safeText(row.branch_name || ''), safeText(hasData ? statusText(row.commitment.status) : ''),
        closing ? pct(closing.rr) : '', closing ? pct(closing.nplRatio) : '',
        projection ? numberFormat.format(num(projection.balances.kyd) || 0) : '',
        projection ? pct(projection.ratios.rr) : '', projection ? pct(projection.ratios.npl) : '',
        recovery === null ? '' : numberFormat.format(recovery),
        projection ? numberFormat.format(num(projection.targets.dpd0_needed) || 0) : '',
        projection ? numberFormat.format(num(projection.targets.npl_reduction_needed) || 0) : '',
        !hasData ? '' : count === null ? 'Belum ada' : count === 2 ? '2 target' : count === 1 ? '1 target' : 'Belum'
      ];
      return values.map(quote).join(',');
    });
    const csv = `\uFEFF${[headers.map(quote).join(','), ...records].join('\r\n')}`;
    const url = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
    const link = document.createElement('a');
    link.href = url;
    link.download = `rekap-proyeksi-${period.value || 'periode'}.csv`;
    link.click();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
  });
  load();
})();
</script>
