<?php
require_once __DIR__ . '/../components/bootstrap.php';
mb_ui_assets('.');
$isSimulationPage = in_array(($page ?? ''), ['simulasi_proyeksi_form', 'form_komitmen_proyeksi'], true);
$activeFeaturePermissions = $rbacInitialAccess['permissions'][$isSimulationPage ? 'page:form_komitmen_proyeksi' : 'page:komitmen_kalkulator'] ?? [];
$canViewSimulation = $isSimulationPage && !empty($activeFeaturePermissions['can_view']);
$canCreateCalculator = !empty($activeFeaturePermissions['can_create']) || $canViewSimulation;
$isSimulationFlow = $isSimulationPage || isset($_GET['new_simulation']) || isset($_GET['record_id']) || isset($_GET['copy_record_id']);
$isSimulationCopy = isset($_GET['copy_record_id']);
$calculatorTitle = !$isSimulationFlow ? 'Komitmen Kredit' : ($isSimulationCopy ? 'Duplikat Komitmen Proyeksi' : 'Form Komitmen Proyeksi');
$calculatorSubtitle = !$isSimulationFlow
  ? 'Masukkan asumsi; saldo akhir, RR, dan NPL dihitung otomatis sebelum disimpan.'
  : 'Isi nilai komitmen per aksi. Proyeksi memakai Closing M-1 dan actual bulan berjalan.';
$calculatorReturnUrl = rtrim((string)BASE_APP, '/') . ($isSimulationFlow ? '/simulasi_proyeksi' : '/komitmen_rekap');
$calculatorReturnLabel = $isSimulationFlow ? 'Kembali ke daftar simulasi' : 'Kembali ke Rekap Komitmen';
$simulationSaveAction = $isSimulationPage ? 'simulation-save' : 'save';
$detailAction = $isSimulationPage ? 'simulation-detail' : 'detail';
$pageContextKey = $isSimulationPage ? 'monbis.simulasiProyeksi.context' : 'monbis.komitmenKredit.context';
?>
<style>
  #komitmenKalkulator {
    --kc-bg:#f8fafc;
    --kc-surface:#fff;
    --kc-surface-muted:#f8fafc;
    --kc-border:#e2e8f0;
    --kc-border-strong:#cbd5e1;
    --kc-ink:#0f172a;
    --kc-muted:#64748b;
    --kc-primary:#123456;
    --kc-primary-hover:#1b466b;
    --kc-accent:#e3a313;
    --kc-good:#15803d;
    --kc-bad:#b42318;
    --kc-ring:rgba(37,99,235,.2);
    box-sizing:border-box;
    width:100%;
    min-width:0;
    height:auto;
    min-height:calc(100dvh - 64px);
    overflow:visible;
    flex:none;
    gap:16px;
    padding:clamp(12px,1.8vw,24px);
    color:var(--kc-ink);
    background:var(--kc-bg);
    font-family:inherit;
    font-size:14px;
  }
  #komitmenKalkulator *,
  #komitmenKalkulator *::before,
  #komitmenKalkulator *::after { box-sizing:border-box; }
  #komitmenKalkulator > .kc-head,
  #komitmenKalkulator > .kc-alert,
  #komitmenKalkulator > .kc-card,
  #komitmenKalkulator > .kc-layout { flex-shrink:0; }
  #komitmenKalkulator .kc-card {
    min-width:0;
    margin:0;
    overflow:hidden;
    border:1px solid var(--kc-border);
    border-radius:10px;
    background:var(--kc-surface);
    box-shadow:0 1px 2px rgba(15,23,42,.035);
  }
  #komitmenKalkulator .kc-head {
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:16px;
    padding:16px 18px;
  }
  #komitmenKalkulator .kc-head h2 {
    margin:0;
    color:var(--kc-ink);
    font-size:15px;
    font-weight:700;
    letter-spacing:-.015em;
    line-height:1.35;
  }
  #komitmenKalkulator .kc-head p,
  #komitmenKalkulator .kc-meta {
    margin:4px 0 0;
    color:var(--kc-muted);
    font-size:12px;
    line-height:1.5;
  }
  #komitmenKalkulator > .kc-head {
    min-height:88px;
    border-top:3px solid var(--kc-primary);
  }
  #komitmenKalkulator .kc-head > .mb-page-header__copy { min-width:0; flex:1; }
  #komitmenKalkulator .kc-head .mb-page-header__title {
    margin:0;
    color:var(--kc-ink);
    font-size:clamp(21px,2vw,28px);
    font-weight:750;
    letter-spacing:-.035em;
    line-height:1.15;
  }
  #komitmenKalkulator .kc-head .mb-page-header__subtitle {
    margin:6px 0 0;
    color:var(--kc-muted);
    font-size:13px;
    line-height:1.45;
  }
  #komitmenKalkulator .kc-status {
    flex:none;
    padding:5px 9px;
    border:1px solid #bbf7d0;
    border-radius:999px;
    background:#f0fdf4;
    color:#166534;
    font-size:10px;
    font-weight:750;
    letter-spacing:.025em;
    white-space:nowrap;
  }
  #komitmenKalkulator .kc-status.is-bad { border-color:#fecaca; background:#fef2f2; color:#991b1b; }
  #komitmenKalkulator .kc-status.is-warn { border-color:#fde68a; background:#fffbeb; color:#92400e; }
  #komitmenKalkulator .kc-status.is-muted { border-color:var(--kc-border); background:#f1f5f9; color:#475569; }
  #komitmenKalkulator .kc-head-actions { display:flex; align-items:center; gap:9px; flex:none; }
  #komitmenKalkulator .kc-role-badge { display:inline-flex; min-height:30px; align-items:center; border:1px solid #bfdbfe; border-radius:999px; padding:0 10px; background:#eff6ff; color:#1d4ed8; font-size:10px; font-weight:750; white-space:nowrap; }
  #komitmenKalkulator .kc-filter-summary { margin:5px 0 0; color:var(--kc-muted); font-size:11px; line-height:1.4; overflow-wrap:anywhere; }
  #komitmenKalkulator .kc-filter-summary:empty { display:none; }
  #komitmenKalkulator .kc-filter-toggle {
    display:grid;
    place-items:center;
    width:40px;
    height:40px;
    min-height:40px;
    padding:0;
    border:1px solid var(--kc-border);
    border-radius:8px;
    background:var(--kc-surface);
    color:#334155;
  }
  #komitmenKalkulator .kc-filter-toggle[aria-expanded="true"] { border-color:#93c5fd; background:#eff6ff; color:#1d4ed8; }
  #komitmenKalkulator .kc-filter-panel {
    position:fixed;
    z-index:160;
    display:flex;
    flex-direction:column;
    width:min(720px,calc(100vw - 24px));
    max-height:calc(100dvh - 24px);
    overflow:auto;
    padding:0;
    box-shadow:0 18px 48px rgba(15,23,42,.18);
  }
  #komitmenKalkulator .kc-filter-panel[hidden] { display:none; }
  #komitmenKalkulator .kc-filter-panel .kc-filter { grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; padding:16px; }
  #komitmenKalkulator .kc-filter-panel .kc-field[hidden] { display:none; }
  #komitmenKalkulator .kc-filter-panel .kc-scenario-field { grid-column:1/-1; }
  #komitmenKalkulator .kc-filter-panel #kcPositionMeta { margin:0 16px 12px; }
  #komitmenKalkulator .kc-filter-actions {
    position:sticky;
    bottom:0;
    display:flex;
    justify-content:flex-end;
    padding:12px 16px;
    border-top:1px solid var(--kc-border);
    background:var(--kc-surface);
  }
  #komitmenKalkulator .kc-filter-actions .kc-primary { min-width:132px; }
  #komitmenKalkulator > .kc-alert {
    position:fixed;
    z-index:220;
    right:max(16px,env(safe-area-inset-right));
    bottom:max(16px,env(safe-area-inset-bottom));
    width:min(420px,calc(100vw - 32px));
    margin:0;
    box-shadow:0 12px 32px rgba(15,23,42,.16);
  }
  #komitmenKalkulator .kc-alert {
    padding:10px 12px;
    border:1px solid #dbeafe;
    border-left:3px solid #3b82f6;
    border-radius:8px;
    background:#f8fbff;
    color:#475569;
    font-size:12px;
    line-height:1.5;
  }
  #komitmenKalkulator .kc-alert[hidden] { display:none; }
  #komitmenKalkulator .kc-alert.is-error { border-color:#fecaca; border-left-color:#dc2626; background:#fef2f2; color:#991b1b; }
  #komitmenKalkulator .kc-alert.is-warn { border-color:#fde68a; border-left-color:#d97706; background:#fffbeb; color:#92400e; }
  #komitmenKalkulator .kc-alert.is-success { border-color:#bbf7d0; border-left-color:#16a34a; background:#f0fdf4; color:#166534; }
  #komitmenKalkulator > #kcMessage:not([hidden]) { animation:kc-toast-in .16s ease-out both; }
  @keyframes kc-toast-in { from { opacity:0; transform:translateY(6px); } to { opacity:1; transform:translateY(0); } }
  #komitmenKalkulator > .kc-card[aria-label] { margin-bottom:14px; }
  #komitmenKalkulator .kc-filter {
    display:grid;
    grid-template-columns:minmax(150px,1fr) minmax(190px,1.25fr) minmax(170px,1.1fr) minmax(145px,.85fr) minmax(190px,1.15fr);
    gap:12px;
    padding:16px 18px 12px;
  }
  #komitmenKalkulator .kc-field {
    display:grid;
    align-content:start;
    gap:6px;
    min-width:0;
  }
  #komitmenKalkulator .kc-field label,
  #komitmenKalkulator .kc-note-wrap > label {
    color:#334155;
    font-size:12px;
    font-weight:650;
    line-height:1.35;
  }
  #komitmenKalkulator input,
  #komitmenKalkulator select,
  #komitmenKalkulator textarea,
  #komitmenKalkulator button {
    min-width:0;
    min-height:40px;
    border:1px solid var(--kc-border-strong);
    border-radius:7px;
    background:var(--kc-surface);
    color:var(--kc-ink);
    font:inherit;
    font-size:13px;
  }
  #komitmenKalkulator input,
  #komitmenKalkulator select,
  #komitmenKalkulator textarea { padding:0 11px; }
  #komitmenKalkulator select { cursor:pointer; }
  #komitmenKalkulator input::placeholder,
  #komitmenKalkulator textarea::placeholder { color:#94a3b8; }
  #komitmenKalkulator input:hover,
  #komitmenKalkulator select:hover,
  #komitmenKalkulator textarea:hover { border-color:#94a3b8; }
  #komitmenKalkulator :is(input,select,textarea,button,a,summary):focus-visible {
    outline:3px solid var(--kc-ring);
    outline-offset:1px;
    border-color:#60a5fa;
  }
  #komitmenKalkulator input:disabled,
  #komitmenKalkulator select:disabled,
  #komitmenKalkulator textarea:disabled {
    background:#f1f5f9;
    color:#64748b;
    cursor:not-allowed;
  }
    #komitmenKalkulator #kcPositionMeta { margin:0 18px 16px; }
  #komitmenKalkulator .kc-layout {
    display:grid;
    grid-template-columns:minmax(0,1.08fr) minmax(450px,.92fr);
    align-items:start;
    width:100%;
    gap:16px;
  }
  #komitmenKalkulator .kc-layout.is-results-wide { grid-template-columns:minmax(0,1fr); }
  #komitmenKalkulator .kc-layout.is-results-wide > .kc-left { display:none; }
  #komitmenKalkulator .kc-layout.is-results-wide > .kc-right { grid-column:1; }
  #komitmenKalkulator .kc-column {
    display:grid;
    align-content:start;
    gap:14px;
    min-width:0;
  }
  #komitmenKalkulator .kc-left #kcStartingPosition { order:1; }
  #komitmenKalkulator .kc-left #kcGrowthSection { order:2; }
  #komitmenKalkulator .kc-left #kcQualitySection { order:3; }
  #komitmenKalkulator .kc-left #kcRecoverySection { order:4; }
  #komitmenKalkulator .kc-left #kcNotesSection { order:5; }
  #komitmenKalkulator .kc-right #kcProjectionCard { order:1; }
  #komitmenKalkulator .kc-right #kcOpeningSection { order:2; }
  #komitmenKalkulator .kc-right #kcBalanceSection { order:3; }
  #komitmenKalkulator .kc-right #kcComparisonSection { order:4; }
  #komitmenKalkulator .kc-right #kcStrategySection { order:5; }
  #komitmenKalkulator .kc-right { position:sticky; top:0; max-height:calc(100dvh - 80px); overflow:auto; scrollbar-gutter:stable; }
  #komitmenKalkulator .kc-layout-toggle { display:none; width:32px; min-width:32px; height:32px; min-height:32px; padding:0; border-radius:6px; color:var(--kc-ink); font-size:18px; line-height:1; }
  #komitmenKalkulator .kc-step {
    display:flex;
    align-items:center;
    gap:9px;
    margin:0;
    color:var(--kc-ink);
    font-size:15px;
    font-weight:700;
    letter-spacing:-.01em;
  }
  #komitmenKalkulator .kc-step > span {
    display:inline-flex;
    flex:none;
    align-items:center;
    justify-content:center;
    width:24px;
    height:24px;
    border-radius:7px;
    background:#eff6ff;
    color:#1d4ed8;
    font-size:11px;
    font-weight:750;
  }
  #komitmenKalkulator .kc-step-hint { margin-left:3px; color:var(--kc-muted); font-size:11px; font-weight:500; letter-spacing:0; white-space:nowrap; }
  #komitmenKalkulator .kc-input-list { padding:0 18px 8px; }
  #komitmenKalkulator .kc-input-row {
    display:grid;
    grid-template-columns:minmax(0,1fr) minmax(185px,30%);
    align-items:center;
    gap:8px 16px;
    padding:12px 0;
    border-bottom:1px dashed var(--kc-border);
  }
  #komitmenKalkulator .kc-input-row:last-child { border-bottom:0; }
  #komitmenKalkulator .kc-input-copy { display:grid; gap:4px; min-width:0; }
  #komitmenKalkulator .kc-input-copy label { color:var(--kc-ink); font-size:13px; font-weight:550; line-height:1.4; }
  #komitmenKalkulator .kc-input-copy small { color:var(--kc-muted); font-size:11px; line-height:1.4; }
  #komitmenKalkulator .kc-input-control { display:grid; gap:4px; min-width:0; }
  #komitmenKalkulator .kc-input-control input { width:100%; background:var(--kc-surface-muted); text-align:right; font-variant-numeric:tabular-nums; }
  #komitmenKalkulator .kc-input-control input.is-modified { border-color:#e3a313; box-shadow:0 0 0 2px rgba(227,163,19,.16); }
  #komitmenKalkulator .kc-input-amount { min-height:0; color:var(--kc-muted); font-size:10px; line-height:1.3; text-align:right; }
  #komitmenKalkulator .kc-runoff-note { margin:0; padding:0 18px 14px; color:var(--kc-muted); font-size:11px; line-height:1.45; }
  #komitmenKalkulator .kc-position-date { display:flex; align-items:center; gap:8px; padding:0 18px 4px; color:var(--kc-muted); font-size:11px; }
  #komitmenKalkulator .kc-position-date strong { padding:3px 8px; border:1px solid var(--kc-border-strong); border-radius:6px; color:var(--kc-ink); font-size:11px; font-weight:600; }
  #komitmenKalkulator .kc-position-name { color:var(--kc-ink); font-size:13px; font-weight:600; line-height:1.4; }
  #komitmenKalkulator .kc-position-value { display:flex; min-height:40px; align-items:center; justify-content:flex-end; padding:0 11px; border:1px solid var(--kc-border); border-radius:7px; background:var(--kc-surface-muted); color:var(--kc-ink); font-size:14px; font-variant-numeric:tabular-nums; }
  #komitmenKalkulator .kc-position-summary { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:8px; padding:12px 18px 16px; border-top:1px solid var(--kc-border); text-align:center; }
  #komitmenKalkulator .kc-position-summary span { display:block; color:var(--kc-muted); font-size:11px; line-height:1.35; }
  #komitmenKalkulator .kc-position-summary strong { display:block; margin-top:3px; color:var(--kc-ink); font-size:12px; font-variant-numeric:tabular-nums; }
  #komitmenKalkulator .kc-position-summary .kc-position-dot { display:inline-block; width:9px; height:9px; margin-right:5px; border-radius:50%; }
  #komitmenKalkulator .kc-recovery-summary { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:8px; padding:12px 18px 16px; border-top:1px solid var(--kc-border); text-align:center; }
  #komitmenKalkulator .kc-recovery-summary span { display:block; color:var(--kc-muted); font-size:11px; line-height:1.35; }
  #komitmenKalkulator .kc-recovery-summary strong { display:block; margin-top:3px; color:var(--kc-ink); font-size:12px; font-variant-numeric:tabular-nums; }
  #komitmenKalkulator .kc-recovery-summary .is-negative { color:var(--kc-bad); }
  #komitmenKalkulator .kc-recovery-summary .is-positive { color:var(--kc-good); }
  #komitmenKalkulator #kcIssueMessage { margin:0 18px 16px; }
  #komitmenKalkulator .kc-subhead {
    margin:0;
    padding:14px 18px 0;
    color:#334155;
    font-size:12px;
    font-weight:700;
    line-height:1.4;
  }
  #komitmenKalkulator .kc-subhead + .kc-grid { padding-top:10px; }
  #komitmenKalkulator .kc-grid {
    display:grid;
    grid-template-columns:repeat(2,minmax(0,1fr));
    gap:14px 16px;
    padding:14px 18px 16px;
  }
  #komitmenKalkulator .kc-grid input { background:var(--kc-surface-muted); }
  #komitmenKalkulator .kc-grid [data-nominal] {
    text-align:right;
    font-variant-numeric:tabular-nums;
  }
  #komitmenKalkulator .kc-field small {
    min-height:0;
    color:var(--kc-muted);
    font-size:11px;
    line-height:1.45;
  }
  #komitmenKalkulator .kc-field .kc-warning { color:var(--kc-bad); font-weight:650; }
  #komitmenKalkulator .kc-table-wrap { width:100%; overflow:auto; }
  #komitmenKalkulator table {
    width:100%;
    min-width:680px;
    border-collapse:separate;
    border-spacing:0;
    font-size:12px;
    font-variant-numeric:tabular-nums;
  }
  #komitmenKalkulator .kc-comparison-table { min-width:940px; }
  #komitmenKalkulator th,
  #komitmenKalkulator td {
    padding:10px 12px;
    border-bottom:1px solid #edf1f5;
    text-align:right;
    white-space:nowrap;
  }
  #komitmenKalkulator th {
    position:sticky;
    top:0;
    z-index:2;
    background:#f8fafc;
    color:#64748b;
    font-size:10px;
    font-weight:700;
    letter-spacing:.025em;
  }
  #komitmenKalkulator th:first-child,
  #komitmenKalkulator td:first-child {
    position:sticky;
    left:0;
    z-index:1;
    background:var(--kc-surface);
    text-align:left;
    font-weight:650;
  }
  #komitmenKalkulator th:first-child { z-index:3; background:#f8fafc; }
  #komitmenKalkulator tbody tr:last-child td { border-bottom:0; }
  #komitmenKalkulator .kc-opening-table { min-width:450px; }
  #komitmenKalkulator .kc-opening-table td:first-child { min-width:145px; }
  #komitmenKalkulator .kc-comparison-head { flex-wrap:wrap; }
  #komitmenKalkulator .kc-comparison-head > div { min-width:0; }
  #komitmenKalkulator .kc-comparison-head > div p { overflow-wrap:anywhere; }
  @media (min-width:1200px) { #komitmenKalkulator .kc-layout-toggle { display:grid; } }
  #komitmenKalkulator .kc-results {
    display:grid;
    grid-template-columns:repeat(2,minmax(0,1fr));
    gap:10px;
    padding:0 16px 14px;
  }
  #komitmenKalkulator .kc-result {
    min-width:0;
    padding:13px;
    border:1px solid var(--kc-border);
    border-radius:8px;
    background:var(--kc-surface-muted);
  }
  #komitmenKalkulator .kc-result > span {
    display:block;
    color:var(--kc-muted);
    font-size:11px;
    font-weight:650;
  }
  #komitmenKalkulator .kc-result strong {
    display:block;
    margin-top:6px;
    color:var(--kc-ink);
    font-size:clamp(19px,2vw,26px);
    font-variant-numeric:tabular-nums;
    letter-spacing:-.04em;
    line-height:1.15;
    overflow-wrap:anywhere;
  }
  #komitmenKalkulator .kc-result small {
    display:block;
    margin-top:5px;
    color:var(--kc-muted);
    font-size:11px;
    line-height:1.4;
  }
  #komitmenKalkulator .kc-progress-list { display:grid; gap:13px; padding:0 16px 17px; }
  #komitmenKalkulator .kc-progress-head {
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:10px;
    margin-bottom:6px;
    color:var(--kc-muted);
    font-size:11px;
  }
  #komitmenKalkulator .kc-progress-head strong { color:#334155; font-weight:650; font-variant-numeric:tabular-nums; }
  #komitmenKalkulator .kc-meter { position:relative; height:7px; border-radius:999px; background:#e2e8f0; }
  #komitmenKalkulator .kc-meter i { display:block; width:0; height:100%; border-radius:inherit; background:#15803d; transition:width .18s ease; }
  #komitmenKalkulator .kc-meter b { position:absolute; z-index:1; top:-3px; bottom:-3px; left:0; width:2px; border-radius:1px; background:#0f172a; transform:translateX(-1px); }
  #komitmenKalkulator .kc-meter.is-warning i { background:#d97706; }
  #komitmenKalkulator .kc-projection-card { border-top:3px solid var(--kc-accent); }
  #komitmenKalkulator .kc-balance-bars { display:grid; gap:12px; padding:0 16px 12px; }
  #komitmenKalkulator .kc-bar-row { display:grid; grid-template-columns:minmax(90px,auto) minmax(0,1fr); align-items:center; gap:12px; }
  #komitmenKalkulator .kc-bar-label { color:var(--kc-muted); font-size:11px; }
  #komitmenKalkulator .kc-bar { display:flex; height:14px; overflow:hidden; border-radius:4px; background:#eef2f6; }
  #komitmenKalkulator .kc-bar span { min-width:0; transition:width .18s ease; }
  #komitmenKalkulator .kc-bar .is-l { background:#228653; }
  #komitmenKalkulator .kc-bar .is-par { background:#e5a313; }
  #komitmenKalkulator .kc-bar .is-npl { background:#c53b2e; }
  #komitmenKalkulator .kc-legend { display:flex; flex-wrap:wrap; gap:14px; padding:0 16px 15px; color:var(--kc-muted); font-size:11px; }
  #komitmenKalkulator .kc-legend span { display:inline-flex; align-items:center; gap:6px; }
  #komitmenKalkulator .kc-legend i { width:8px; height:8px; border-radius:2px; }
  #komitmenKalkulator .kc-strategies { display:grid; grid-template-columns:1fr; gap:10px; padding:0 16px 16px; }
  #komitmenKalkulator .kc-strategy {
    min-width:0;
    padding:14px;
    border:1px solid var(--kc-border);
    border-radius:8px;
    background:var(--kc-surface);
  }
  #komitmenKalkulator .kc-strategy.is-recommended { border-color:#f2cc72; background:#fffdf7; }
  #komitmenKalkulator .kc-strategy-head { display:flex; align-items:flex-start; justify-content:space-between; gap:10px; }
  #komitmenKalkulator .kc-strategy h3 { margin:0; color:var(--kc-ink); font-size:13px; font-weight:700; line-height:1.4; }
  #komitmenKalkulator .kc-strategy-status {
    flex:none;
    padding:4px 7px;
    border-radius:999px;
    background:#f1f5f9;
    color:#475569;
    font-size:9px;
    font-weight:700;
    white-space:nowrap;
  }
  #komitmenKalkulator .kc-strategy-status.is-good { background:#dcfce7; color:#166534; }
  #komitmenKalkulator .kc-strategy p { margin:8px 0; color:var(--kc-muted); font-size:12px; line-height:1.5; }
  #komitmenKalkulator .kc-strategy ul { margin:8px 0 12px; padding-left:18px; color:#475569; font-size:12px; line-height:1.6; }
  #komitmenKalkulator .kc-strategy .kc-strategy-footer {
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:10px;
    padding-top:10px;
    border-top:1px solid #edf1f5;
    color:#475569;
    font-size:11px;
  }
  #komitmenKalkulator .kc-strategy .kc-strategy-footer strong { color:var(--kc-ink); }
  #komitmenKalkulator .kc-note-wrap { display:grid; gap:7px; padding:0 18px 18px; }
  #komitmenKalkulator .kc-note {
    width:100%;
    min-height:110px;
    padding:11px;
    resize:vertical;
    background:var(--kc-surface-muted);
    line-height:1.5;
  }
  #komitmenKalkulator .kc-actions { display:flex; align-items:center; justify-content:flex-end; flex-wrap:wrap; gap:8px; padding:12px 16px; }
  #komitmenKalkulator .kc-actions[hidden] { display:none !important; }
  #komitmenKalkulator .kc-save-footer {
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:14px;
    margin-top:16px;
    padding:4px 6px 4px 16px;
  }
  #komitmenKalkulator .kc-save-footer .kc-actions { padding:8px 4px; }
  #komitmenKalkulator button {
    padding:0 14px;
    font-weight:650;
    cursor:pointer;
    transition:background-color .14s ease,border-color .14s ease,box-shadow .14s ease;
  }
  #komitmenKalkulator button:hover:not(:disabled) { border-color:#94a3b8; background:#f8fafc; }
  #komitmenKalkulator button:disabled { opacity:.56; cursor:not-allowed; }
  #komitmenKalkulator .kc-primary {
    border-color:var(--kc-primary);
    background:var(--kc-primary);
    color:#fff;
  }
  #komitmenKalkulator .kc-primary:hover:not(:disabled) { border-color:var(--kc-primary-hover); background:var(--kc-primary-hover); }
  #komitmenKalkulator .kc-danger { border-color:#fecaca; background:#fff; color:#b42318; }
  #komitmenKalkulator .kc-danger:hover:not(:disabled) { border-color:#fca5a5; background:#fef2f2; }
  #komitmenKalkulator .kc-dialog { width:min(480px,calc(100vw - 28px)); max-width:none; max-height:calc(100dvh - 28px); overflow:auto; margin:auto; padding:0; border:1px solid var(--kc-border); border-radius:12px; background:var(--kc-surface); color:var(--kc-ink); box-shadow:0 24px 70px rgba(15,23,42,.24); }
  #komitmenKalkulator .kc-dialog::backdrop { background:rgba(15,23,42,.56); backdrop-filter:blur(2px); }
  #komitmenKalkulator .kc-dialog-body { display:grid; gap:16px; padding:21px; }
  #komitmenKalkulator .kc-dialog-header { display:flex; align-items:flex-start; justify-content:space-between; gap:14px; }
  #komitmenKalkulator .kc-dialog-eyebrow { margin:0 0 5px; color:var(--kc-muted); font-size:10px; font-weight:750; letter-spacing:.06em; text-transform:uppercase; }
  #komitmenKalkulator .kc-dialog-header h2 { margin:0; color:var(--kc-ink); font-size:18px; font-weight:750; letter-spacing:-.02em; line-height:1.25; }
  #komitmenKalkulator .kc-dialog-copy { margin:-8px 0 0; color:var(--kc-muted); font-size:12px; line-height:1.5; }
  #komitmenKalkulator .kc-dialog-close { display:grid; width:34px; min-height:34px; flex:none; place-items:center; padding:0; border:1px solid var(--kc-border); border-radius:7px; background:var(--kc-surface); color:var(--kc-muted); font-size:19px; line-height:1; }
  #komitmenKalkulator .kc-dialog-field { display:grid; gap:7px; }
  #komitmenKalkulator .kc-dialog-field label { color:var(--kc-ink); font-size:12px; font-weight:650; }
  #komitmenKalkulator .kc-dialog-field textarea { width:100%; min-height:124px; padding:10px 11px; resize:vertical; background:var(--kc-surface-muted); font-size:13px; line-height:1.5; }
  #komitmenKalkulator .kc-dialog-help { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-top:-9px; color:var(--kc-muted); font-size:10px; line-height:1.4; }
  #komitmenKalkulator .kc-dialog-actions { display:flex; justify-content:flex-end; gap:8px; padding-top:3px; }
  #komitmenKalkulator .kc-dialog-cancel { background:var(--kc-surface); }
  #komitmenKalkulator .kc-link { color:#1d4ed8; font-size:12px; font-weight:650; text-decoration:none; }
  #komitmenKalkulator .kc-link:hover { text-decoration:underline; }
  @media (max-width:1199px) {
    #komitmenKalkulator .kc-layout { display:flex; flex-direction:column; align-items:stretch; gap:14px; }
    #komitmenKalkulator .kc-layout.is-results-wide { display:flex; }
    #komitmenKalkulator .kc-layout.is-results-wide > .kc-left { display:contents; }
    #komitmenKalkulator .kc-layout-toggle { display:none !important; }
    #komitmenKalkulator .kc-left,
    #komitmenKalkulator .kc-right { display:contents; position:static; max-height:none; overflow:visible; scrollbar-gutter:auto; }
    #komitmenKalkulator #kcStartingPosition { order:1; }
    #komitmenKalkulator #kcGrowthSection { order:2; }
    #komitmenKalkulator #kcQualitySection { order:3; }
    #komitmenKalkulator #kcRecoverySection { order:4; }
    #komitmenKalkulator #kcNotesSection { order:5; }
    #komitmenKalkulator #kcProjectionCard { order:6; position:static; }
    #komitmenKalkulator #kcOpeningSection { order:7; }
    #komitmenKalkulator #kcBalanceSection { order:8; }
    #komitmenKalkulator #kcComparisonSection { order:9; }
    #komitmenKalkulator #kcStrategySection { order:10; }
  }
  @media (max-width:760px) {
    #komitmenKalkulator { padding:10px 9px 18px; }
    #komitmenKalkulator > .kc-head { min-height:0; padding:14px; }
    #komitmenKalkulator .kc-head .mb-page-header__title { font-size:22px; }
    #komitmenKalkulator .kc-head .mb-page-header__subtitle { font-size:12px; }
    #komitmenKalkulator .kc-filter-panel { width:min(720px,calc(100vw - 18px)); max-height:calc(100dvh - 18px); }
    #komitmenKalkulator .kc-filter-panel .kc-filter { gap:10px; padding:13px; }
    #komitmenKalkulator .kc-filter-panel #kcPositionMeta { margin:0 13px 12px; }
    #komitmenKalkulator .kc-filter-actions { padding:10px 13px; }
    #komitmenKalkulator .kc-head:not(.mb-page-header) { padding:13px 14px; }
    #komitmenKalkulator .kc-input-list { padding-right:14px; padding-left:14px; }
    #komitmenKalkulator .kc-input-row { grid-template-columns:minmax(0,1fr) minmax(160px,32%); gap:8px 12px; }
    #komitmenKalkulator .kc-position-date { padding-right:14px; padding-left:14px; }
    #komitmenKalkulator .kc-recovery-summary { padding-right:14px; padding-left:14px; }
    #komitmenKalkulator .kc-position-summary { padding-right:14px; padding-left:14px; }
    #komitmenKalkulator #kcIssueMessage { margin-right:14px; margin-left:14px; }
    #komitmenKalkulator .kc-subhead { padding:13px 14px 0; }
    #komitmenKalkulator .kc-results { gap:8px; padding:0 12px 12px; }
    #komitmenKalkulator .kc-result { padding:11px; }
    #komitmenKalkulator .kc-result strong { font-size:clamp(19px,5vw,24px); }
    #komitmenKalkulator .kc-progress-list,
    #komitmenKalkulator .kc-balance-bars { padding-right:12px; padding-left:12px; }
    #komitmenKalkulator .kc-legend { padding-right:12px; padding-left:12px; }
    #komitmenKalkulator .kc-opening-table,
    #komitmenKalkulator .kc-comparison-table { min-width:0; }
    #komitmenKalkulator .kc-opening-table thead,
    #komitmenKalkulator .kc-comparison-table thead {
      position:absolute;
      width:1px;
      height:1px;
      overflow:hidden;
      clip-path:inset(50%);
      white-space:nowrap;
    }
    #komitmenKalkulator .kc-opening-table tbody,
    #komitmenKalkulator .kc-comparison-table tbody {
      display:grid;
      gap:8px;
      padding:10px 12px 12px;
    }
    #komitmenKalkulator .kc-opening-table tr,
    #komitmenKalkulator .kc-comparison-table tr {
      display:grid;
      grid-template-columns:repeat(3,minmax(0,1fr));
      overflow:hidden;
      border:1px solid var(--kc-border);
      border-radius:8px;
    }
    #komitmenKalkulator .kc-opening-table tr { grid-template-columns:repeat(2,minmax(0,1fr)); }
    #komitmenKalkulator .kc-opening-table td,
    #komitmenKalkulator .kc-comparison-table td {
      position:static;
      min-width:0;
      padding:9px;
      overflow-wrap:anywhere;
      white-space:normal;
      text-align:left;
    }
    #komitmenKalkulator .kc-opening-table td:first-child,
    #komitmenKalkulator .kc-comparison-table td:first-child {
      position:static;
      grid-column:1/-1;
      min-width:0;
      padding:9px 10px;
      background:#f8fafc;
      font-weight:700;
    }
    #komitmenKalkulator .kc-opening-table td:not(:first-child),
    #komitmenKalkulator .kc-comparison-table td:not(:first-child) {
      display:grid;
      align-content:start;
      gap:4px;
      border-bottom:0;
      font-variant-numeric:tabular-nums;
    }
    #komitmenKalkulator .kc-opening-table td:not(:first-child)::before,
    #komitmenKalkulator .kc-comparison-table td:not(:first-child)::before {
      content:attr(data-label);
      color:var(--kc-muted);
      font-size:10px;
      line-height:1.3;
    }
    #komitmenKalkulator .kc-comparison-table tbody { grid-template-columns:1fr; }
    #komitmenKalkulator .kc-save-footer { align-items:stretch; flex-direction:column; gap:4px; padding:10px 12px; }
    #komitmenKalkulator .kc-save-footer .kc-actions { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); padding:4px 0 0; }
    #komitmenKalkulator .kc-save-footer .kc-actions button { padding:0 8px; font-size:12px; }
    #komitmenKalkulator .kc-note-wrap { padding:0 14px 14px; }
    #komitmenKalkulator #kcPositionMeta { margin:0 13px 13px; }
  }
  @media (max-width:520px) {
    #komitmenKalkulator { padding:8px 7px 16px; font-size:13px; }
    #komitmenKalkulator > .kc-head { align-items:flex-start; gap:8px; padding:13px 12px; }
    #komitmenKalkulator .kc-head .mb-page-header__title { font-size:20px; }
    #komitmenKalkulator .kc-head .mb-page-header__subtitle { max-width:40ch; font-size:11px; }
    #komitmenKalkulator .kc-status { max-width:105px; padding:5px 7px; font-size:9px; white-space:normal; text-align:center; }
    #komitmenKalkulator .kc-head-actions { gap:6px; }
    #komitmenKalkulator .kc-filter-toggle { width:38px; height:38px; min-height:38px; }
    #komitmenKalkulator .kc-filter-panel .kc-filter { grid-template-columns:1fr; gap:10px; padding:12px; }
    #komitmenKalkulator .kc-filter-panel .kc-scenario-field { grid-column:auto; }
    #komitmenKalkulator .kc-filter-panel #kcPositionMeta { margin:0 12px 10px; }
    #komitmenKalkulator .kc-filter-actions { padding:10px 12px; }
    #komitmenKalkulator .kc-filter-actions .kc-primary { width:100%; }
    #komitmenKalkulator input,
    #komitmenKalkulator select,
    #komitmenKalkulator textarea,
    #komitmenKalkulator button { min-height:42px; font-size:14px; }
    #komitmenKalkulator .kc-input-list { padding-right:12px; padding-left:12px; }
    #komitmenKalkulator .kc-input-row { grid-template-columns:minmax(0,1fr) minmax(112px,40%); gap:8px 10px; padding:11px 0; }
    #komitmenKalkulator .kc-input-copy label { font-size:12px; }
    #komitmenKalkulator .kc-input-copy small { font-size:10px; }
    #komitmenKalkulator .kc-input-control input { min-height:40px; font-size:13px; }
    #komitmenKalkulator .kc-recovery-summary { grid-template-columns:repeat(2,minmax(0,1fr)); padding:11px 12px 13px; }
    #komitmenKalkulator .kc-position-summary { grid-template-columns:repeat(2,minmax(0,1fr)); padding:11px 12px 13px; }
    #komitmenKalkulator .kc-position-name { font-size:12px; }
    #komitmenKalkulator .kc-position-value { min-height:40px; font-size:13px; }
    #komitmenKalkulator .kc-field label { font-size:12px; }
    #komitmenKalkulator .kc-field small { font-size:11px; }
    #komitmenKalkulator .kc-subhead { padding:12px 12px 0; }
    #komitmenKalkulator .kc-head:not(.mb-page-header) { padding:12px; }
    #komitmenKalkulator .kc-step { font-size:14px; }
    #komitmenKalkulator .kc-results { gap:7px; padding:0 10px 11px; }
    #komitmenKalkulator .kc-result { padding:10px; }
    #komitmenKalkulator .kc-result > span,
    #komitmenKalkulator .kc-result small { font-size:10px; }
    #komitmenKalkulator .kc-result strong { font-size:clamp(17px,5vw,21px); }
    #komitmenKalkulator .kc-progress-list,
    #komitmenKalkulator .kc-balance-bars { padding-right:10px; padding-left:10px; }
    #komitmenKalkulator .kc-bar-row { grid-template-columns:minmax(72px,auto) minmax(0,1fr); gap:8px; }
    #komitmenKalkulator .kc-bar-label { font-size:10px; }
    #komitmenKalkulator .kc-strategy-head { flex-direction:column; }
    #komitmenKalkulator .kc-strategy-status { white-space:normal; }
    #komitmenKalkulator .kc-strategy .kc-strategy-footer { align-items:flex-start; flex-direction:column; }
    #komitmenKalkulator .kc-strategy .kc-strategy-footer button { width:100%; }
    #komitmenKalkulator .kc-details summary { align-items:flex-start; padding:13px 12px; }
    #komitmenKalkulator .kc-details summary small { display:none; }
    #komitmenKalkulator .kc-opening-table tr { grid-template-columns:repeat(2,minmax(0,1fr)); }
    #komitmenKalkulator .kc-comparison-table tr { grid-template-columns:repeat(2,minmax(0,1fr)); }
    #komitmenKalkulator .kc-comparison-table td:not(:first-child) { grid-column:1/-1; }
    #komitmenKalkulator .kc-actions { padding:10px 12px; }
    #komitmenKalkulator .kc-save-footer .kc-actions button { min-height:44px; }
  }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenKalkulator {
    --kc-bg:#0b1220;
    --kc-surface:#111827;
    --kc-surface-muted:#0f172a;
    --kc-border:#334155;
    --kc-border-strong:#475569;
    --kc-ink:#e5edf6;
    --kc-muted:#a7b6c9;
    --kc-primary:#214b72;
    --kc-primary-hover:#2d5d89;
    --kc-ring:rgba(96,165,250,.28);
    color:var(--kc-ink);
  }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenKalkulator .kc-head h2,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenKalkulator .kc-head .mb-page-header__title,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenKalkulator .kc-step,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenKalkulator .kc-result strong,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenKalkulator .kc-filter-toggle { color:#dbe6f2; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenKalkulator .kc-filter-toggle[aria-expanded="true"] { border-color:#31547a; background:#172b45; color:#93c5fd; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenKalkulator .kc-filter-panel .kc-alert { border-color:#334155; border-left-color:#3b82f6; background:#0f1b2d; color:#cbd5e1; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenKalkulator > #kcMessage { border-color:#334155; background:#172235; color:#cbd5e1; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenKalkulator > #kcMessage.is-error { border-color:#7f1d1d; border-left-color:#ef4444; background:#2b171b; color:#fecaca; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenKalkulator > #kcMessage.is-warn { border-color:#854d0e; border-left-color:#f59e0b; background:#2b2414; color:#fde68a; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenKalkulator > #kcMessage.is-success { border-color:#166534; border-left-color:#22c55e; background:#14271d; color:#bbf7d0; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenKalkulator .kc-field label,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenKalkulator .kc-note-wrap > label,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenKalkulator .kc-subhead,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenKalkulator .kc-strategy h3,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenKalkulator .kc-strategy ul,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenKalkulator .kc-progress-head strong { color:#dbe6f2; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenKalkulator th { background:#172235; color:#b6c4d5; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenKalkulator th:first-child { background:#172235; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenKalkulator td:first-child { background:var(--kc-surface); }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenKalkulator .kc-opening-table td:first-child,
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenKalkulator .kc-comparison-table td:first-child { background:#172235; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenKalkulator .kc-strategy.is-recommended { border-color:#8a6418; background:#211d13; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenKalkulator .kc-role-badge { border-color:#1e3a5f; background:#172554; color:#bfdbfe; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenKalkulator .kc-danger { border-color:#7f1d1d; background:#1f1518; color:#fca5a5; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenKalkulator .kc-danger:hover:not(:disabled) { border-color:#991b1b; background:#2b171b; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenKalkulator .kc-dialog-cancel { border-color:#475569; background:#172235; color:#dbe6f2; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenKalkulator .kc-strategy .kc-strategy-footer { border-color:#334155; color:#cbd5e1; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenKalkulator button:not(.kc-primary):hover:not(:disabled) { background:#1e293b; }
  @media (prefers-reduced-motion:reduce) {
    #komitmenKalkulator *,
    #komitmenKalkulator *::before,
    #komitmenKalkulator *::after { scroll-behavior:auto !important; transition:none !important; }
    #komitmenKalkulator > #kcMessage:not([hidden]) { animation:none; }
  }
</style>

<div id="komitmenKalkulator" class="mb-report-page">
  <header class="mb-page-header kc-card kc-head">
    <div class="mb-page-header__copy"><h1 class="mb-page-header__title"><?= htmlspecialchars($calculatorTitle, ENT_QUOTES, 'UTF-8') ?></h1><p class="mb-page-header__subtitle"><?= htmlspecialchars($calculatorSubtitle, ENT_QUOTES, 'UTF-8') ?></p><p id="kcFilterSummary" class="kc-filter-summary" aria-live="polite"></p></div>
    <div class="kc-head-actions">
      <?php if ($canViewSimulation): ?><span id="kcActingRoleBadge" class="kc-role-badge">Mode uji · Cabang</span><?php endif; ?>
      <span id="kcStatus" class="kc-status">MEMUAT POSISI</span>
      <button id="kcFilterToggle" class="kc-filter-toggle" type="button" aria-label="Buka filter form" aria-controls="kcFilterPanel" aria-expanded="false" title="Buka filter form">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3"/><path d="M2 14h4M10 8h4M18 16h4"/></svg>
      </button>
    </div>
  </header>
  <div id="kcMessage" class="kc-alert" role="status" aria-live="polite">Pilih periode dan cabang, lalu isi nilai komitmen per aksi.</div>
  <section id="kcFilterPanel" class="kc-card kc-filter-panel" role="dialog" aria-label="Filter form komitmen" hidden>
    <div class="kc-filter">
      <?php if ($canViewSimulation): ?>
      <div class="kc-field"><label for="kcActingAs">Mode uji</label><select id="kcActingAs"><option value="cabang">Kepala Cabang</option><option value="korwil">Korwil</option><option value="pusat">Kantor Pusat</option></select></div>
      <div id="kcActingKorwilField" class="kc-field" hidden><label for="kcActingKorwil">Cakupan Korwil</label><select id="kcActingKorwil"><option value="semarang">Semarang</option><option value="solo">Solo</option><option value="banyumas">Banyumas</option><option value="pekalongan">Pekalongan</option></select></div>
      <?php endif; ?>
      <div class="kc-field"><label for="kcPeriod">Periode proyeksi EOM</label><input id="kcPeriod" type="month" required></div>
      <div class="kc-field"><label for="kcBranch">Cabang</label><select id="kcBranch"><option value="">Memuat cabang…</option></select></div>
      <div class="kc-field"><label for="kcActualDate">Actual bulan berjalan s.d.</label><input id="kcActualDate" type="date" required></div>
      <div class="kc-field"><label for="kcBasis">Basis nominal</label><select id="kcBasis"><option value="saldo_bank">Saldo Bank</option><option value="baki_debet">Baki Debet</option></select></div>
      <div class="kc-field kc-scenario-field"><label for="kcScenario">Nama skenario</label><input id="kcScenario" type="text" maxlength="120" placeholder="Nama rencana cabang"></div>
    </div>
    <div id="kcPositionMeta" class="kc-alert">Posisi awal akan ditampilkan setelah cabang dan periode dimuat.</div>
    <div class="kc-filter-actions"><button id="kcApplyFilter" class="kc-primary" type="button">Terapkan</button></div>
  </section>
  <div id="kcLayout" class="kc-layout">
    <div id="kcLeftColumn" class="kc-column kc-left">
      <section id="kcStartingPosition" class="kc-card" aria-labelledby="kcStartingPositionTitle">
        <div class="kc-head"><div><h2 id="kcStartingPositionTitle" class="kc-step"><span>1</span> Posisi awal per kolektibilitas</h2><p id="kcStartingPositionMeta">Diambil dari Closing M-1.</p></div></div>
        <div class="kc-position-date"><span>Ambil dari data posisi:</span><strong id="kcStartingDate">-</strong></div>
        <div class="kc-input-list">
          <div class="kc-input-row"><div class="kc-input-copy"><span class="kc-position-name">Lancar (L) — termasuk DPD 0</span><small>Kolektibilitas 1</small></div><div class="kc-input-control"><output id="kcStartL" class="kc-position-value">-</output><small id="kcStartLApprox" class="kc-input-amount"></small></div></div>
          <div class="kc-input-row"><div class="kc-input-copy"><span class="kc-position-name">DPD 0 (bagian dari L)</span><small>Tanpa tunggakan — pembilang RR</small></div><div class="kc-input-control"><output id="kcStartDpd0" class="kc-position-value">-</output><small id="kcStartDpd0Approx" class="kc-input-amount"></small></div></div>
          <div class="kc-input-row"><div class="kc-input-copy"><span class="kc-position-name">Dalam Perhatian Khusus (DP)</span><small>Kolektibilitas 2</small></div><div class="kc-input-control"><output id="kcStartDp" class="kc-position-value">-</output><small id="kcStartDpApprox" class="kc-input-amount"></small></div></div>
          <div class="kc-input-row"><div class="kc-input-copy"><span class="kc-position-name">Kurang Lancar (KL)</span><small>NPL</small></div><div class="kc-input-control"><output id="kcStartKl" class="kc-position-value">-</output><small id="kcStartKlApprox" class="kc-input-amount"></small></div></div>
          <div class="kc-input-row"><div class="kc-input-copy"><span class="kc-position-name">Diragukan (D)</span><small>NPL</small></div><div class="kc-input-control"><output id="kcStartD" class="kc-position-value">-</output><small id="kcStartDApprox" class="kc-input-amount"></small></div></div>
          <div class="kc-input-row"><div class="kc-input-copy"><span class="kc-position-name">Macet (M)</span><small>NPL</small></div><div class="kc-input-control"><output id="kcStartM" class="kc-position-value">-</output><small id="kcStartMApprox" class="kc-input-amount"></small></div></div>
        </div>
        <div class="kc-position-summary">
          <div><span>Total KYD</span><strong id="kcStartKyd">-</strong></div>
          <div><span><i class="kc-position-dot" style="background:#16834b"></i>RR aktual</span><strong id="kcStartRr">-</strong></div>
          <div><span><i class="kc-position-dot" style="background:#e3a313"></i>PAR (L non-DPD 0 + DP)</span><strong id="kcStartPar">-</strong></div>
          <div><span><i class="kc-position-dot" style="background:#c0392b"></i>NPL aktual</span><strong id="kcStartNplRatio">-</strong></div>
        </div>
      </section>
      <section id="kcGrowthSection" class="kc-card" aria-labelledby="kcGrowthTitle">
        <div class="kc-head"><div><h2 id="kcGrowthTitle" class="kc-step"><span>2</span> Pertumbuhan &amp; angsuran <small class="kc-step-hint">sampai akhir bulan</small></h2></div></div>
        <div class="kc-input-list">
          <div class="kc-input-row"><div class="kc-input-copy"><label for="kcNewCredit">Realisasi kredit baru</label><small>DPD 0 ↑ · KYD ↑</small><small id="kcNewCreditWarning" class="kc-warning"></small></div><div class="kc-input-control"><input id="kcNewCredit" data-nominal data-allow-negative="true" type="text" inputmode="decimal" value="0"><small id="kcNewCreditApprox" class="kc-input-amount"></small></div></div>
          <div class="kc-input-row"><div class="kc-input-copy"><label for="kcNormalRunoff">Angsuran pokok normal (run off)</label><small>DPD 0 &amp; PAR ↓ proporsional · KYD ↓</small><small id="kcNormalRunoffWarning" class="kc-warning"></small></div><div class="kc-input-control"><input id="kcNormalRunoff" data-nominal type="text" inputmode="numeric" value="0"><small id="kcNormalRunoffApprox" class="kc-input-amount"></small></div></div>
          <div class="kc-input-row"><div class="kc-input-copy"><label for="kcDpd0Payoff">Pelunasan dipercepat debitur DPD 0</label><small>DPD 0 ↓ · KYD ↓</small><small id="kcDpd0PayoffWarning" class="kc-warning"></small></div><div class="kc-input-control"><input id="kcDpd0Payoff" data-nominal type="text" inputmode="numeric" value="0"><small id="kcDpd0PayoffApprox" class="kc-input-amount"></small></div></div>
          <div class="kc-input-row"><div class="kc-input-copy"><label for="kcParPayoff">Pelunasan dipercepat debitur PAR</label><small>PAR ↓ · KYD ↓</small><small id="kcParPayoffWarning" class="kc-warning"></small></div><div class="kc-input-control"><input id="kcParPayoff" data-nominal type="text" inputmode="numeric" value="0"><small id="kcParPayoffApprox" class="kc-input-amount"></small></div></div>
        </div>
        <p id="kcRunoffAllocationNote" class="kc-runoff-note" aria-live="polite">Angsuran normal dialokasikan otomatis ke DPD 0 dan PAR. NPL tidak menerima alokasi.</p>
      </section>
      <section id="kcQualitySection" class="kc-card" aria-labelledby="kcQualityTitle">
        <div class="kc-head"><div><h2 id="kcQualityTitle" class="kc-step"><span>3</span> Pergerakan kualitas non-NPL</h2></div><button id="kcSuggestRollRate" type="button" title="Ekstrapolasi migrasi DPD 0 ke PAR aktual sampai akhir bulan">Saran roll rate</button></div>
        <div class="kc-input-list">
          <div class="kc-input-row"><div class="kc-input-copy"><label for="kcMigrationDpd0Par">Migrasi DPD 0 → PAR (L tertunggak/DP)</label><small>DPD 0 ↓ · PAR ↑</small><small id="kcMigrationDpd0ParWarning" class="kc-warning"></small></div><div class="kc-input-control"><input id="kcMigrationDpd0Par" data-nominal type="text" inputmode="numeric" value="0"><small id="kcMigrationDpd0ParApprox" class="kc-input-amount"></small></div></div>
          <div class="kc-input-row"><div class="kc-input-copy"><label for="kcMigrationDpd0Npl">Migrasi langsung DPD 0 → NPL (jatuh tempo)</label><small>DPD 0 ↓ · NPL ↑</small><small id="kcMigrationDpd0NplWarning" class="kc-warning"></small></div><div class="kc-input-control"><input id="kcMigrationDpd0Npl" data-nominal type="text" inputmode="numeric" value="0"><small id="kcMigrationDpd0NplApprox" class="kc-input-amount"></small></div></div>
          <div class="kc-input-row"><div class="kc-input-copy"><label for="kcMigrationParNpl">Migrasi PAR → NPL</label><small>PAR ↓ · NPL ↑</small><small id="kcMigrationParNplWarning" class="kc-warning"></small></div><div class="kc-input-control"><input id="kcMigrationParNpl" data-nominal type="text" inputmode="numeric" value="0"><small id="kcMigrationParNplApprox" class="kc-input-amount"></small></div></div>
          <div class="kc-input-row"><div class="kc-input-copy"><label for="kcBackCurrentPar">Back to current PAR → DPD 0</label><small>PAR ↓ · DPD 0 ↑</small><small id="kcBackCurrentParWarning" class="kc-warning"></small></div><div class="kc-input-control"><input id="kcBackCurrentPar" data-nominal type="text" inputmode="numeric" value="0"><small id="kcBackCurrentParApprox" class="kc-input-amount"></small></div></div>
        </div>
      </section>
      <section id="kcRecoverySection" class="kc-card" aria-labelledby="kcRecoveryTitle">
        <div class="kc-head"><div><h2 id="kcRecoveryTitle" class="kc-step"><span>4</span> Rencana recovery NPL <small class="kc-step-hint">KL + D + M</small></h2></div></div>
        <div class="kc-input-list">
          <div class="kc-input-row"><div class="kc-input-copy"><label for="kcUpgrade">Upgrade NPL → DPD 0 (lunas tunggakan)</label><small>NPL ↓ · DPD 0 ↑</small><small id="kcUpgradeWarning" class="kc-warning"></small></div><div class="kc-input-control"><input id="kcUpgrade" data-nominal type="text" inputmode="numeric" value="0"><small id="kcUpgradeApprox" class="kc-input-amount"></small></div></div>
          <div class="kc-input-row"><div class="kc-input-copy"><label for="kcBackflow">Perbaikan NPL → PAR (belum DPD 0)</label><small>NPL ↓ · PAR ↑</small><small id="kcBackflowWarning" class="kc-warning"></small></div><div class="kc-input-control"><input id="kcBackflow" data-nominal type="text" inputmode="numeric" value="0"><small id="kcBackflowApprox" class="kc-input-amount"></small></div></div>
          <div class="kc-input-row"><div class="kc-input-copy"><label for="kcNplDeposit">Setoran pokok NPL parsial (tetap NPL)</label><small>NPL ↓ · KYD ↓</small><small id="kcNplDepositWarning" class="kc-warning"></small></div><div class="kc-input-control"><input id="kcNplDeposit" data-nominal type="text" inputmode="numeric" value="0"><small id="kcNplDepositApprox" class="kc-input-amount"></small></div></div>
          <div class="kc-input-row"><div class="kc-input-copy"><label for="kcNplPayoff">Pelunasan penuh debitur NPL</label><small>NPL ↓ · KYD ↓</small><small id="kcNplPayoffWarning" class="kc-warning"></small></div><div class="kc-input-control"><input id="kcNplPayoff" data-nominal type="text" inputmode="numeric" value="0"><small id="kcNplPayoffApprox" class="kc-input-amount"></small></div></div>
          <div class="kc-input-row"><div class="kc-input-copy"><label for="kcNplAyda">AYDA / cessie / hapus buku</label><small>NPL ↓ · KYD ↓</small><small id="kcNplAydaWarning" class="kc-warning"></small></div><div class="kc-input-control"><input id="kcNplAyda" data-nominal type="text" inputmode="numeric" value="0"><small id="kcNplAydaApprox" class="kc-input-amount"></small></div></div>
        </div>
        <div class="kc-recovery-summary">
          <div><span>Perbaikan kualitas</span><strong id="kcRecQuality">Rp 0</strong></div>
          <div><span>Recovery tunai</span><strong id="kcRecCash">Rp 0</strong></div>
          <div><span>NPL baru masuk</span><strong id="kcRecNplNew" class="is-negative">Rp 0</strong></div>
          <div><span>Recovery bersih</span><strong id="kcRecNet" class="is-positive">Rp 0</strong></div>
        </div>
        <div id="kcIssueMessage" class="kc-alert" hidden></div>
      </section>
      <div id="kcTargetData" hidden aria-hidden="true"><input id="kcTargetRr" type="number" min="0" max="100" step="0.01" value="74.15"><input id="kcTargetNpl" type="number" min="0" max="100" step="0.01" value="14.90"><span id="kcTargetRrNote"></span><span id="kcTargetNplNote"></span></div>
      <section id="kcNotesSection" class="kc-card" aria-labelledby="kcNotesTitle">
        <div class="kc-head"><div><h2 id="kcNotesTitle" class="kc-step"><span>5</span> Rencana aksi &amp; komitmen</h2></div></div>
        <div class="kc-note-wrap"><label for="kcCommitmentNote">Rencana aksi cabang</label><textarea id="kcCommitmentNote" class="kc-note" maxlength="4000" placeholder="Tulis langkah, penanggung jawab, dan hasil yang dituju sampai akhir bulan."></textarea></div>
      </section>
    </div>
    <aside class="kc-column kc-right">
      <section id="kcProjectionCard" class="kc-card kc-projection-card" aria-labelledby="kcProjectionTitle">
        <div class="kc-head"><div><h2 id="kcProjectionTitle" class="kc-step">Hasil proyeksi akhir bulan</h2><p>RR, NPL, dan KYD setelah komitmen diterapkan.</p></div></div>
        <div class="kc-results kc-results--compact">
           <div class="kc-result"><span>RR · DPD 0 / KYD</span><strong id="kcRR">-</strong><small id="kcRrTarget">Target -</small></div>
           <div class="kc-result"><span>NPL Gross</span><strong id="kcNPL">-</strong><small id="kcNplTarget">Target -</small></div>
           <div class="kc-result"><span>DPD 0</span><strong id="kcDPD0">-</strong><small>Saldo lancar tanpa tunggakan</small></div>
           <div class="kc-result"><span>Total KYD</span><strong id="kcKYD">-</strong><small>L + DP + KL + D + M</small></div>
        </div>
        <div class="kc-progress-list">
           <div><div class="kc-progress-head"><span>RR terhadap target</span><strong id="kcRRProgressLabel">-</strong></div><div id="kcRrMeter" class="kc-meter"><i id="kcRRProgress"></i><b id="kcRrTargetMarker" aria-hidden="true"></b></div></div>
           <div><div class="kc-progress-head"><span>NPL terhadap batas</span><strong id="kcNplProgressLabel">-</strong></div><div id="kcNplMeter" class="kc-meter"><i id="kcNPLProgress"></i><b id="kcNplTargetMarker" aria-hidden="true"></b></div></div>
        </div>
      </section>
      <section id="kcOpeningSection" class="kc-card" aria-labelledby="kcOpeningTitle">
        <div class="kc-head"><div><h2 id="kcOpeningTitle" class="kc-step">Closing M-1 vs proyeksi EOM</h2><p id="kcOpeningMeta">Perbandingan saldo awal dengan proyeksi akhir bulan.</p></div></div>
        <div class="kc-table-wrap"><table class="kc-opening-table"><thead><tr><th>Komponen</th><th>Closing M-1</th><th>Proyeksi EOM</th></tr></thead><tbody id="kcOpeningRows"><tr><td colspan="3" style="text-align:center;color:#64748b">Memuat posisi…</td></tr></tbody></table></div>
      </section>
      <section id="kcBalanceSection" class="kc-card" aria-labelledby="kcBalanceTitle">
        <div class="kc-head"><div><h2 id="kcBalanceTitle">Mutasi saldo</h2><p>DPD 0, PAR non-NPL, dan NPL.</p></div></div>
        <div id="kcBalanceBars" class="kc-balance-bars"></div>
        <div class="kc-legend"><span><i style="background:#4d9364"></i>DPD 0</span><span><i style="background:#d2a934"></i>PAR non-NPL</span><span><i style="background:#ad443b"></i>NPL</span></div>
      </section>
      <section id="kcComparisonSection" class="kc-card" aria-labelledby="kcComparisonTitle">
        <div class="kc-head kc-comparison-head"><div><h2 id="kcComparisonTitle">Rincian actual dan selisih</h2><p id="kcComparisonMeta">Closing, actual, dan proyeksi</p></div><button id="kcLayoutToggle" class="kc-layout-toggle" type="button" aria-controls="kcLeftColumn" aria-expanded="true" aria-label="Sembunyikan kolom input" title="Sembunyikan kolom input"><span aria-hidden="true">−</span></button></div>
        <div class="kc-table-wrap"><table class="kc-comparison-table"><thead><tr><th>Komponen</th><th>Closing M-1</th><th>Proyeksi EOM</th><th>Actual bulan berjalan</th><th>Gap actual − closing</th><th>Gap proyeksi − closing</th><th>Gap proyeksi − actual</th></tr></thead><tbody id="kcComparisonRows"><tr><td colspan="7" style="text-align:center;color:#64748b">Menunggu posisi.</td></tr></tbody></table></div>
      </section>
      <section id="kcStrategySection" class="kc-card" aria-labelledby="kcStrategyTitle">
        <div class="kc-head"><div><h2 id="kcStrategyTitle">Kebutuhan dan strategi menuju target</h2><p id="kcTargetGap">Isi asumsi untuk melihat tambahan aksi yang dibutuhkan.</p></div></div>
        <div id="kcRecommendations" class="kc-strategies" aria-live="polite"></div>
      </section>
    </aside>
  </div>
  <footer class="kc-card kc-save-footer"><a class="kc-link" href="<?= htmlspecialchars($calculatorReturnUrl, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($calculatorReturnLabel, ENT_QUOTES, 'UTF-8') ?></a><div id="kcBranchActions" class="kc-actions"><button id="kcSaveDraft" type="button" disabled>Simpan draf</button><button id="kcSubmit" class="kc-primary" type="button" disabled>Ajukan ke Korwil</button></div><div id="kcWorkflowActions" class="kc-actions" hidden><button id="kcReturnBranch" class="kc-danger" type="button" hidden>Kembalikan ke Cabang</button><button id="kcForwardHq" class="kc-primary" type="button" hidden>Teruskan ke Pusat</button><button id="kcStartReview" class="kc-primary" type="button" hidden>Mulai reviu</button><button id="kcApprove" class="kc-primary" type="button" hidden>Setujui</button></div></footer>
  <dialog id="kcReturnDialog" class="kc-dialog" aria-labelledby="kcReturnTitle" aria-describedby="kcReturnDescription">
    <div class="kc-dialog-body">
      <div class="kc-dialog-header"><div><p class="kc-dialog-eyebrow">Tindak lanjut pengajuan</p><h2 id="kcReturnTitle">Kembalikan ke Cabang</h2></div><button id="kcReturnDismiss" class="kc-dialog-close" type="button" aria-label="Tutup dialog">×</button></div>
      <p id="kcReturnDescription" class="kc-dialog-copy">Catatan ini akan terlihat oleh Cabang saat mereka membuka pengajuan untuk diperbaiki.</p>
      <div class="kc-dialog-field"><label for="kcReturnNote">Catatan perbaikan</label><textarea id="kcReturnNote" maxlength="500" required placeholder="Jelaskan bagian yang perlu diperbaiki…"></textarea></div>
      <div class="kc-dialog-help"><span>Catatan wajib diisi.</span><span id="kcReturnCount">0/500</span></div>
      <div class="kc-dialog-actions"><button id="kcReturnCancel" class="kc-dialog-cancel" type="button">Batal</button><button id="kcReturnConfirm" class="kc-danger" type="button">Kembalikan pengajuan</button></div>
    </div>
  </dialog>
</div>

<script>
(() => {
  const el=id=>document.getElementById(id);
  const layout=el('kcLayout'),layoutToggle=el('kcLayoutToggle');
  const setResultsWide=wide=>{layout.classList.toggle('is-results-wide',wide);layoutToggle.setAttribute('aria-expanded',String(!wide));const label=wide?'Tampilkan kembali kolom input':'Sembunyikan kolom input';layoutToggle.setAttribute('aria-label',label);layoutToggle.title=label;layoutToggle.firstElementChild.textContent=wide?'+':'−';};
  layoutToggle.addEventListener('click',()=>setResultsWide(!layout.classList.contains('is-results-wide')));
  window.addEventListener('resize',()=>{if(window.innerWidth<1200&&layout.classList.contains('is-results-wide'))setResultsWide(false);});
  const apiBase=`${window.BASE_APP||''}/api/komitmen`;
  const workflowAction='simulation-workflow';
  const apiCall=(url,options={})=>window.apiFetch?window.apiFetch(url,options):fetch(url,{credentials:'include',...options});
  const canCreate=<?= $canCreateCalculator ? 'true' : 'false' ?>;
  const saveAction=<?= json_encode($simulationSaveAction) ?>;
  const detailAction=<?= json_encode($detailAction) ?>;
  const contextKey=<?= json_encode($pageContextKey) ?>;
  const recordLabel=<?= json_encode($isSimulationFlow ? 'simulasi' : 'komitmen') ?>;
  const isSimulationPage=<?= $isSimulationPage ? 'true' : 'false' ?>;
  const canUseRoleMode=<?= $canViewSimulation ? 'true' : 'false' ?>;
  const initial={period:<?= json_encode(date('Y-m')) ?>,branch:'',actualDate:'',basis:'saldo_bank',recordId:0,actingAs:'cabang',actingKorwil:'semarang'};
  try{const saved=JSON.parse(sessionStorage.getItem(contextKey)||'null');if(saved&&typeof saved==='object')Object.assign(initial,saved);}catch(error){}
  // Mode pada halaman riwayat hanya untuk alur review. Setiap kali form dibuka,
  // mulai dari Cabang agar draft bisa diisi dan diajukan tanpa mewarisi mode Pusat.
  if(canUseRoleMode){initial.actingAs='cabang';initial.actingKorwil='semarang';}
  const routeParams=new URLSearchParams(location.search),routeRecordId=Number(routeParams.get('record_id')||routeParams.get('copy_record_id')||0);
  if(!['cabang','korwil','pusat'].includes(initial.actingAs))initial.actingAs='cabang';
  if(!['semarang','solo','banyumas','pekalongan'].includes(initial.actingKorwil))initial.actingKorwil='semarang';
  if(routeParams.has('new_simulation')){initial.period=routeParams.get('period')||<?= json_encode(date('Y-m')) ?>;initial.branch=routeParams.get('branch')||'';initial.actualDate='';initial.basis='saldo_bank';initial.recordId=0;initial.copyRecord=false;}
  if(routeRecordId>0){initial.period=routeParams.get('period')||initial.period;initial.branch=routeParams.get('branch')||initial.branch;initial.basis=routeParams.get('basis')||initial.basis;initial.recordId=routeRecordId;initial.copyRecord=routeParams.has('copy_record_id');}
  if(canUseRoleMode){const requestedRole=routeParams.get('acting_as'),requestedKorwil=routeParams.get('acting_korwil');if(['cabang','korwil','pusat'].includes(requestedRole))initial.actingAs=requestedRole;if(['semarang','solo','banyumas','pekalongan'].includes(requestedKorwil))initial.actingKorwil=requestedKorwil;}
  const numberFmt=new Intl.NumberFormat('id-ID',{maximumFractionDigits:0});
  const pct=v=>v==null||!Number.isFinite(Number(v))?'-':`${(Number(v)*100).toLocaleString('id-ID',{minimumFractionDigits:2,maximumFractionDigits:2})}%`;
  const periodLabel=value=>{const match=/^(\d{4})-(\d{2})/.exec(String(value||''));return match?new Date(Number(match[1]),Number(match[2])-1,1).toLocaleDateString('id-ID',{month:'long',year:'numeric'}):String(value||'');};
  const money=v=>numberFmt.format(Number(v||0));
  const compactMoney=v=>{const amount=Number(v||0),absolute=Math.abs(amount),sign=amount<0?'−':'';if(absolute>=1e9)return `Rp ${sign}${(absolute/1e9).toLocaleString('id-ID',{maximumFractionDigits:2})} M`;if(absolute>=1e6)return `Rp ${sign}${(absolute/1e6).toLocaleString('id-ID',{maximumFractionDigits:1})} Jt`;return `Rp ${sign}${money(absolute)}`;};
  const signedDifference=(value,type)=>{if(value==null||!Number.isFinite(Number(value)))return '-';const delta=Number(value),arrow=delta>0?'↑ ':delta<0?'↓ ':'→ ';return arrow+(type==='ratio'?pct(Math.abs(delta)):money(Math.abs(delta)));};
  const state={metadata:null,cycle:null,snapshot:null,projection:null,canInput:false,busy:false,recordId:Math.max(0,Number(initial.recordId)||0),recordStatus:'draft',workflowLatest:null,recommendations:{}};
  const recordCanEdit=()=>!state.recordId||['draft','perlu_revisi'].includes(state.recordStatus);
  const canActAsBranch=()=>!isSimulationPage||initial.actingAs==='cabang';
  function syncWorkflowActions(){
    const simulationMode=isSimulationPage&&canUseRoleMode&&state.recordId>0,role=initial.actingAs,status=state.recordStatus;
    const branchMode=!isSimulationPage||!canUseRoleMode||role==='cabang';
    const canForward=simulationMode&&['korwil','pusat'].includes(role)&&status==='diajukan';
    const canReturn=simulationMode&&((['korwil','pusat'].includes(role)&&status==='diajukan')||(role==='pusat'&&status==='direviu'));
    const canStartReview=simulationMode&&role==='pusat'&&status==='diajukan_pusat';
    const canApprove=simulationMode&&role==='pusat'&&status==='direviu';
    el('kcBranchActions').hidden=!branchMode;
    el('kcWorkflowActions').hidden=!(canForward||canReturn||canStartReview||canApprove);
    el('kcForwardHq').hidden=!canForward;el('kcReturnBranch').hidden=!canReturn;
    el('kcStartReview').hidden=!canStartReview;el('kcApprove').hidden=!canApprove;
    for(const id of ['kcForwardHq','kcReturnBranch','kcStartReview','kcApprove'])el(id).disabled=state.busy;
  }
  function roleRequestData(){return canUseRoleMode?{acting_as:initial.actingAs,acting_korwil:initial.actingKorwil}:{};}
  function applyRoleControls(){if(!canUseRoleMode)return;el('kcActingAs').value=initial.actingAs;el('kcActingKorwil').value=initial.actingKorwil;el('kcActingKorwilField').hidden=initial.actingAs!=='korwil';el('kcActingRoleBadge').textContent=`Mode uji · ${{cabang:'Cabang',korwil:'Korwil',pusat:'Pusat'}[initial.actingAs]||'Cabang'}`;}
  function persistPageContext(){Object.assign(initial,{period:el('kcPeriod').value,branch:el('kcBranch').value,actualDate:el('kcActualDate').value,basis:el('kcBasis').value,recordId:state.recordId});if(canUseRoleMode){initial.actingAs=el('kcActingAs').value;initial.actingKorwil=el('kcActingKorwil').value;}try{sessionStorage.setItem(contextKey,JSON.stringify(initial));}catch(error){}if(location.search||location.hash)history.replaceState(null,'',location.pathname);}
  function updateFilterSummary(){const summary=el('kcFilterSummary'),branch=el('kcBranch').selectedOptions?.[0]?.textContent?.trim(),basis=el('kcBasis').selectedOptions?.[0]?.textContent?.trim(),role=canUseRoleMode?`Mode uji ${({cabang:'Cabang',korwil:'Korwil',pusat:'Pusat'})[initial.actingAs]||'Cabang'}`:'';summary.textContent=[role,periodLabel(el('kcPeriod').value),branch,el('kcActualDate').value?`Actual s.d. ${el('kcActualDate').value}`:'',basis].filter(Boolean).join(' · ');}
  function setActualDateBounds(month){const actual=el('kcActualDate');if(!/^\d{4}-\d{2}$/.test(String(month||''))){actual.min='';actual.max='';return;}const last=new Date(Number(month.slice(0,4)),Number(month.slice(5,7)),0).getDate();actual.min=`${month}-01`;actual.max=`${month}-${String(last).padStart(2,'0')}`;}
  function positionFilterPanel(){const panel=el('kcFilterPanel'),toggle=el('kcFilterToggle');if(panel.hidden)return;const rect=toggle.getBoundingClientRect(),viewportWidth=document.documentElement.clientWidth,margin=9,width=panel.getBoundingClientRect().width,height=panel.getBoundingClientRect().height;const left=Math.max(margin,Math.min(rect.right-width,viewportWidth-width-margin));let top=rect.bottom+8;if(top+height>window.innerHeight-margin)top=rect.top-height-8;top=Math.max(margin,Math.min(top,window.innerHeight-height-margin));panel.style.left=`${left}px`;panel.style.top=`${top}px`;}
  function setFilterOpen(open,focus=false,restoreFocus=false){const panel=el('kcFilterPanel'),toggle=el('kcFilterToggle');if(open){panel.hidden=false;panel.style.visibility='hidden';toggle.setAttribute('aria-expanded','true');toggle.setAttribute('aria-label','Tutup filter form');toggle.title='Tutup filter form';positionFilterPanel();panel.style.visibility='';if(focus)el('kcPeriod').focus();}else{panel.hidden=true;toggle.setAttribute('aria-expanded','false');toggle.setAttribute('aria-label','Buka filter form');toggle.title='Buka filter form';if(restoreFocus)toggle.focus({preventScroll:true});}}
  function installFilterPanel(){const panel=el('kcFilterPanel'),toggle=el('kcFilterToggle');toggle.addEventListener('click',()=>setFilterOpen(panel.hidden,true));document.addEventListener('pointerdown',event=>{if(!panel.hidden&&!panel.contains(event.target)&&!toggle.contains(event.target))setFilterOpen(false);});document.addEventListener('keydown',event=>{if(event.key==='Escape'&&!panel.hidden){event.preventDefault();setFilterOpen(false,false,true);}});window.addEventListener('resize',positionFilterPanel);window.addEventListener('scroll',positionFilterPanel,true);}
  function clearAssumptions(){document.querySelectorAll('#komitmenKalkulator [data-nominal]').forEach(input=>{input.value='0';input.dataset.baseline='0';input.classList.remove('is-modified');});el('kcScenario').value='';el('kcCommitmentNote').value='';}
  function setInputsEnabled(enabled){enabled=enabled&&recordCanEdit()&&canActAsBranch();document.querySelectorAll('#komitmenKalkulator [data-nominal]').forEach(input=>input.disabled=!enabled);el('kcScenario').disabled=!enabled;el('kcCommitmentNote').disabled=!enabled;}
  const read=id=>{const raw=String(el(id).value||'');const digits=raw.replace(/\D/g,'');const value=digits?Number(digits):0;return el(id).dataset.allowNegative==='true'&&raw.trim().startsWith('-')?-value:value;};
  function formatNominalInput(input){const cursor=input.selectionStart??input.value.length;const digitsBefore=input.value.slice(0,cursor).replace(/\D/g,'').length;const negative=input.dataset.allowNegative==='true'&&input.value.trim().startsWith('-');const digits=input.value.replace(/\D/g,'');const formatted=digits?numberFmt.format(Number(digits)):'';input.value=(negative?'-':'')+formatted;let caret=negative?1:0,seen=0;while(caret<input.value.length&&seen<digitsBefore){if(/\d/.test(input.value[caret]))seen++;caret++;}try{input.setSelectionRange(caret,caret);}catch(error){}}
  function applyActualMovementDefaults(movements){const map={migration_dpd0_par:'kcMigrationDpd0Par',migration_dpd0_npl:'kcMigrationDpd0Npl',migration_par_npl:'kcMigrationParNpl',back_to_current_par:'kcBackCurrentPar',npl_upgrade:'kcUpgrade',npl_backflow:'kcBackflow',npl_deposit_partial:'kcNplDeposit',npl_payoff_full:'kcNplPayoff',npl_ayda:'kcNplAyda'};const aliases={migration_dpd0_par:'migration',migration_dpd0_npl:'migration_d0_npl',migration_par_npl:'flow_par',back_to_current_par:'btc'};for(const [key,id] of Object.entries(map)){let source=movements?.[key]??movements?.[aliases[key]];if(key==='npl_deposit_partial'&&source==null)source=Math.max(0,Number(movements?.recovery_npl||0)-Number(movements?.npl_upgrade||0)-Number(movements?.npl_backflow||0));const value=Number(source??0),input=el(id),rounded=Number.isFinite(value)?Math.round(value):0;input.value=money(rounded);input.dataset.baseline=String(rounded);input.classList.remove('is-modified');}for(const id of ['kcNewCredit','kcNormalRunoff','kcDpd0Payoff','kcParPayoff']){el(id).value='0';el(id).dataset.baseline='0';el(id).classList.remove('is-modified');}}
  function updateNominalHints(){document.querySelectorAll('#komitmenKalkulator [data-nominal]').forEach(input=>{const hint=el(`${input.id}Approx`);if(hint)hint.textContent=read(input.id)?`≈ ${compactMoney(read(input.id))}`:'';});}
  const apiData=async(url,options={})=>{const controller=new AbortController(),timer=setTimeout(()=>controller.abort(),60000);try{const response=await apiCall(url,{...options,signal:controller.signal});const json=await response.json();if(!response.ok||json.status!==200)throw new Error(json.message||'Permintaan gagal.');return json.data;}catch(error){if(error.name==='AbortError')throw new Error('Permintaan melewati 60 detik. Periksa koneksi lalu coba lagi.');throw error;}finally{clearTimeout(timer);}};
  let messageTimer=0;
  function message(value,type='') { const box=el('kcMessage');clearTimeout(messageTimer);box.textContent=value;box.hidden=!value;box.classList.toggle('is-error',type==='error');box.classList.toggle('is-warn',type==='warn');box.classList.toggle('is-success',type==='success');box.setAttribute('role',type==='error'?'alert':'status');box.setAttribute('aria-live',type==='error'?'assertive':'polite');if(value)messageTimer=setTimeout(()=>{box.hidden=true;},type==='error'?7000:4500); }
  function warning(id,value){el(id).textContent=value||'';}
  function addOption(select,value,label){const option=document.createElement('option');option.value=value;option.textContent=label;select.append(option);}
  function posKyd(pos){return Number(pos?.l||0)+Number(pos?.dp||0)+Number(pos?.kl||0)+Number(pos?.d||0)+Number(pos?.m||0);}
  function posNpl(pos){return Number(pos?.kl||0)+Number(pos?.d||0)+Number(pos?.m||0);}
  function ratio(val,base){return base>0?val/base:null;}
  function positionDateLabel(value,month='long'){const match=/^(\d{4})-(\d{2})-(\d{2})/.exec(String(value||''));return match?new Date(Number(match[1]),Number(match[2])-1,Number(match[3])).toLocaleDateString('id-ID',{day:'numeric',month,year:'numeric'}):String(value||'-');}
  function clearStartingPosition(){for(const id of ['kcStartingDate','kcStartL','kcStartDpd0','kcStartDp','kcStartKl','kcStartD','kcStartM','kcStartKyd','kcStartRr','kcStartPar','kcStartNplRatio'])el(id).textContent='-';for(const id of ['kcStartLApprox','kcStartDpd0Approx','kcStartDpApprox','kcStartKlApprox','kcStartDApprox','kcStartMApprox'])el(id).textContent='';el('kcStartingPositionMeta').textContent='Menunggu data posisi Closing M-1.';}
  function renderStartingPosition(){
    if(!state.snapshot)return;
    const closing=state.snapshot.closing||{},kyd=posKyd(closing),npl=posNpl(closing);
    el('kcStartingPositionMeta').textContent=`Diambil dari data posisi ${positionDateLabel(state.snapshot.closing_date)}.`;
    el('kcStartingDate').textContent=positionDateLabel(state.snapshot.closing_date,'short');
    for(const [key,value] of [['L',closing.l],['Dpd0',closing.dpd0],['Dp',closing.dp],['Kl',closing.kl],['D',closing.d],['M',closing.m]]){
      const amount=Number(value||0);el(`kcStart${key}`).textContent=money(amount);el(`kcStart${key}Approx`).textContent=`≈ ${compactMoney(amount)}`;
    }
    el('kcStartKyd').textContent=compactMoney(kyd);
    el('kcStartRr').textContent=pct(ratio(Number(closing.dpd0||0),kyd));
    el('kcStartPar').textContent=compactMoney(Number(closing.l||0)-Number(closing.dpd0||0)+Number(closing.dp||0));
    el('kcStartNplRatio').textContent=pct(ratio(npl,kyd));
  }
  function renderOpening(){
    if(!state.snapshot)return;
    const closing=state.snapshot.closing,projection=state.projection?.balances,ratios=state.projection?.ratios;
    const rows=[
      ['DPD 0',closing.dpd0,projection?.dpd0],['DPD 1–30 (L)',Number(closing.l||0)-Number(closing.dpd0||0),projection?.dpd1_30],
      ['Lancar (L)',closing.l,projection?.l],['Perhatian (DP)',closing.dp,projection?.dp],['KL',closing.kl,projection?.kl],['Diragukan (D)',closing.d,projection?.d],['Macet (M)',closing.m,projection?.m],
      ['NPL Gross',posNpl(closing),projection?.npl],['Total KYD',posKyd(closing),projection?.kyd],
      ['RR',ratio(Number(closing.dpd0||0),posKyd(closing)),ratios?.rr,'ratio'],
      ['NPL Gross (%)',ratio(posNpl(closing),posKyd(closing)),ratios?.npl,'ratio']
    ];
    const body=el('kcOpeningRows');body.replaceChildren();
    const labels=['Closing M-1','Proyeksi EOM'];
    for(const [label,closeValue,projectionValue,type] of rows){const tr=document.createElement('tr');const name=document.createElement('td');name.textContent=label;tr.append(name);for(const [index,value] of [closeValue,projectionValue].entries()){const cell=document.createElement('td');cell.dataset.label=labels[index];cell.textContent=value==null?'-':type==='ratio'?pct(value):money(value);tr.append(cell);}body.append(tr);}
  }
  function renderBalanceBars(){
    if(!state.snapshot)return;
    const closing=state.snapshot.closing,actual=state.snapshot.position,forecast=state.projection?.balances;
    const bucket=pos=>({l:Math.max(0,Number(pos?.dpd0||0)),par:Math.max(0,Number(pos?.dpd1_30??(Number(pos?.l||0)-Number(pos?.dpd0||0)))+Number(pos?.dp||0)),npl:Math.max(0,Number(pos?.kl||0)+Number(pos?.d||0)+Number(pos?.m||0))});
    const rows=[{label:`Closing ${state.snapshot.closing_date}`,values:bucket(closing)},{label:`Actual ${state.snapshot.position_date}`,values:bucket(actual)},{label:'Proyeksi EOM',values:forecast?{l:Math.max(0,Number(forecast.dpd0||0)),par:Math.max(0,Number(forecast.dpd1_30||0)+Number(forecast.dp||0)),npl:Math.max(0,Number(forecast.npl||0))}:null}];
    const host=el('kcBalanceBars');host.replaceChildren();
    for(const row of rows){const line=document.createElement('div');line.className='kc-bar-row';const label=document.createElement('span');label.className='kc-bar-label';label.textContent=row.label;const bar=document.createElement('div');bar.className='kc-bar';
      if(row.values){const total=row.values.l+row.values.par+row.values.npl;for(const [key,color] of [['l','is-l'],['par','is-par'],['npl','is-npl']]){const segment=document.createElement('span');segment.className=color;segment.style.width=`${total>0?Math.max(0,row.values[key]/total*100):0}%`;bar.append(segment);}}
      line.append(label,bar);host.append(line);
    }
  }
  function fillMetadata(data){
    state.metadata=data;
    applyRoleControls();
    const select=el('kcBranch');select.replaceChildren();
    (data.branches||[]).forEach(row=>addOption(select,String(row.code).padStart(3,'0'),`${String(row.code).padStart(3,'0')} · ${row.name}`));
    const selected=initial.branch||String(data.selected_branch||'');
    if(selected&&[...select.options].some(option=>option.value===selected))select.value=selected;
    select.disabled=!data.allow_branch_selection;
    el('kcPeriod').value=initial.period||data.period;
    el('kcBasis').value=initial.basis;
    setCycle(data.cycle);
    const actual=el('kcActualDate');setActualDateBounds(el('kcPeriod').value);actual.value=initial.actualDate||data.latest_actual_date||'';updateFilterSummary();
  }
  function setCycle(cycle){state.cycle=cycle||null;el('kcTargetRr').value=cycle?.target_rr??'';el('kcTargetNpl').value=cycle?.target_npl??'';el('kcTargetRrNote').textContent=cycle?`Target periode · buffer strategi +${Number(cycle.buffer_rr||0).toLocaleString('id-ID')} pp`:'Target ditetapkan pusat pada menu Target RR & NPL.';el('kcTargetNplNote').textContent=cycle?`Batas periode · buffer strategi −${Number(cycle.buffer_npl||0).toLocaleString('id-ID')} pp`:'Target ditetapkan pusat pada menu Target RR & NPL.';}
  function fillRecord(record){
    const copying=!!initial.copyRecord,activeCycle=copying?state.metadata?.cycles?.find(cycle=>cycle.status==='open'):null;
    state.recordId=copying?0:Number(record.id||0);state.recordStatus=copying?'draft':String(record.status||'draft');
    initial.period=String(record.period_month||'').slice(0,7);initial.branch=String(record.branch_code||'');initial.basis=record.nominal_field;
    el('kcPeriod').value=initial.period;el('kcBranch').value=initial.branch;el('kcBasis').value=record.nominal_field;el('kcScenario').value=copying?`${record.scenario_name||'Simulasi'} (salinan)`:record.scenario_name||'';el('kcActualDate').value=record.inputs?.actual_date_selected||el('kcActualDate').value;setActualDateBounds(initial.period);setCycle(activeCycle||record.cycle||state.cycle);updateFilterSummary();
    const values=record.inputs||{};
    const map={new_credit:'kcNewCredit',normal_runoff:'kcNormalRunoff',early_payoff_dpd0:'kcDpd0Payoff',early_payoff_par:'kcParPayoff',migration_dpd0_par:'kcMigrationDpd0Par',migration_dpd0_npl:'kcMigrationDpd0Npl',migration_par_npl:'kcMigrationParNpl',back_to_current_par:'kcBackCurrentPar',npl_upgrade:'kcUpgrade',npl_backflow:'kcBackflow',npl_deposit_partial:'kcNplDeposit',npl_payoff_full:'kcNplPayoff',npl_ayda:'kcNplAyda'};
    const legacyAliases={new_credit:'growth',migration_dpd0_par:'migration',migration_dpd0_npl:null,migration_par_npl:'flow_par',back_to_current_par:'btc'};
    const hasRecoveryBreakdown=['npl_deposit_partial','npl_payoff_full','npl_ayda'].some(key=>Object.prototype.hasOwnProperty.call(values,key));
    // Older records only stored one recovery total, so display that amount as partial principal recovery.
    for(const [key,id] of Object.entries(map)){const input=el(id),legacyKey=legacyAliases[key],legacyValue=key==='npl_deposit_partial'&&!hasRecoveryBreakdown?values.recovery_npl:undefined,value=Number(values[key]??(legacyKey?values[legacyKey]:undefined)??legacyValue??0);input.value=money(value);input.dataset.baseline='0';input.classList.toggle('is-modified',value!==0);}
    if(record.cycle){el('kcTargetRr').value=record.cycle.target_rr;el('kcTargetNpl').value=record.cycle.target_npl;}
    el('kcCommitmentNote').value=values.commitment_note||'';
    const latest=record.workflow_latest;state.workflowLatest=latest||null;
    message(copying?`Salinan dari rekaman #${record.id} dimuat. Simpan sebagai draf atau ajukan ke Korwil.`:state.recordStatus==='perlu_revisi'?`Komitmen dikembalikan untuk revisi${latest?.action_note?`: ${latest.action_note}`:''}. Perbarui lalu ajukan kembali ke Korwil.`:recordCanEdit()?`Draf #${record.id} dapat diperbarui sebelum diajukan.`:`Komitmen #${record.id} sudah diajukan dan hanya dapat dilihat selama proses reviu.`);
  }
  function renderTable(closing,position,projection){
    const closeKyd=posKyd(closing),positionKyd=posKyd(position),projected=projection?.balances||{};
    const values=[
      ['DPD 0',closing?.dpd0,projected.dpd0,position?.dpd0],
      ['DPD 1–30 (L)',Number(closing?.l||0)-Number(closing?.dpd0||0),projected.dpd1_30,Number(position?.l||0)-Number(position?.dpd0||0)],
      ['Lancar (L)',closing?.l,projected.l,position?.l],['Perhatian (DP)',closing?.dp,projected.dp,position?.dp],
      ['KL',closing?.kl,projected.kl,position?.kl],['Diragukan (D)',closing?.d,projected.d,position?.d],['Macet (M)',closing?.m,projected.m,position?.m],
      ['NPL Gross',posNpl(closing),projected.npl,posNpl(position)],['KYD',closeKyd,projected.kyd,positionKyd],
      ['RR',ratio(Number(closing?.dpd0||0),closeKyd),projection?.ratios?.rr,ratio(Number(position?.dpd0||0),positionKyd),'ratio'],
      ['NPL Gross (%)',ratio(posNpl(closing),closeKyd),projection?.ratios?.npl,ratio(posNpl(position),positionKyd),'ratio']
    ];
    const body=el('kcComparisonRows');body.replaceChildren();
    const columnLabels=['Closing M-1','Proyeksi EOM','Actual bulan berjalan','Actual vs closing','Proyeksi vs closing','Proyeksi vs actual'];
    for(const [label,closeValue,projectionValue,actualValue,type] of values){const tr=document.createElement('tr');const name=document.createElement('td');name.textContent=label;tr.append(name);let column=0;for(const value of [closeValue,projectionValue,actualValue]){const td=document.createElement('td');td.dataset.label=columnLabels[column++];td.textContent=value==null?'-':type==='ratio'?pct(value):money(value);tr.append(td);}for(const delta of [actualValue==null||closeValue==null?null:Number(actualValue)-Number(closeValue),projectionValue==null||closeValue==null?null:Number(projectionValue)-Number(closeValue),projectionValue==null||actualValue==null?null:Number(projectionValue)-Number(actualValue)]){const td=document.createElement('td');td.dataset.label=columnLabels[column++];td.textContent=signedDifference(delta,type);tr.append(td);}body.append(tr);}
    el('kcComparisonMeta').textContent=`Closing ${state.snapshot.closing_date} · actual ${state.snapshot.position_date} · proyeksi ${state.snapshot.projection_date}`;
  }
  function renderRecommendations(targetRr,targetNpl,base,upgradeCapacity,issues){
    const host=el('kcRecommendations');host.replaceChildren();state.recommendations={};
    if(!Number.isFinite(targetRr)||!Number.isFinite(targetNpl)||targetRr<0||targetRr>1||targetNpl<0||targetNpl>1){el('kcTargetGap').textContent='Masukkan target RR dan NPL antara 0% sampai 100%.';return;}
    if(issues.length){el('kcTargetGap').textContent='Perbaiki input yang membuat saldo proyeksi tidak valid untuk melihat kebutuhan target.';return;}
    const rrNow=base.kyd>0?base.dpd0/base.kyd:null,nplNow=base.kyd>0?base.npl/base.kyd:null;
    const rrNeed=rrNow!==null&&rrNow<targetRr-1e-10?Math.ceil(Math.max(0,targetRr*base.kyd-base.dpd0-1e-7)):0;
    const nplNeed=nplNow!==null&&nplNow>targetNpl+1e-10?Math.ceil(Math.max(0,base.npl-targetNpl*base.kyd-1e-7)):0;
    el('kcTargetGap').textContent=`Tambahan DPD 0 untuk RR: ${money(rrNeed)} · penurunan NPL untuk target: ${money(nplNeed)}.`;
    const evaluate=({upgrade=0,backflow=0,btc=0,preventMigration=0,payoff=0}={})=>{
      const kyd=base.kyd-payoff,npl=base.npl-upgrade-backflow-payoff,dpd0=base.dpd0+upgrade+btc+preventMigration;
      const rr=kyd>0?dpd0/kyd:null,nplRatio=kyd>0?npl/kyd:null;
      return {rr,nplRatio,ok:rr!==null&&nplRatio!==null&&rr+1e-10>=targetRr&&nplRatio<=targetNpl+1e-10};
    };
    const makeCard=(id,title,description,items,actions,result,capacityIssue=false,recommended=false)=>{
      const hasActions=Object.values(actions).some(value=>value>0.01);
      const card=document.createElement('article');card.className=`kc-strategy${recommended?' is-recommended':''}`;
      const head=document.createElement('div');head.className='kc-strategy-head';head.append(textNode('h3',title));
      const status=textNode('span',result.ok?'DUA TARGET TERCAPAI':capacityIssue?'CEK KAPASITAS':'BELUM DUA TARGET','kc-strategy-status');if(result.ok)status.classList.add('is-good');head.append(status);card.append(head);
      card.append(textNode('p',description));
      const list=document.createElement('ul');const active=items.filter(item=>item.amount>0.01);
      for(const item of active){const li=document.createElement('li');li.textContent=`${item.label}: ${money(item.amount)}`;list.append(li);}
      if(!active.length)list.append(textNode('li','Tidak perlu aksi tambahan.'));card.append(list);
      const footer=document.createElement('div');footer.className='kc-strategy-footer';
      const outcome=textNode('div',`Hasil: RR ${pct(result.rr)} · NPL ${pct(result.nplRatio)}`);footer.append(outcome);
      const apply=document.createElement('button');apply.type='button';apply.className='kc-primary';apply.textContent='Terapkan';apply.disabled=!hasActions||(!result.ok&&capacityIssue);apply.addEventListener('click',()=>applyRecommendation(actions));footer.append(apply);card.append(footer);
      state.recommendations[id]=actions;host.append(card);
    };
    const s1Required=Math.max(rrNeed,nplNeed),s1Upgrade=Math.min(s1Required,upgradeCapacity),s1={upgrade:s1Upgrade};
    makeCard('s1','S1 · Fokus upgrade NPL → DPD 0','Satu rupiah upgrade memperbaiki RR dan menurunkan NPL; KYD tetap.',[{label:'Upgrade NPL → DPD 0',amount:s1Required}],s1,evaluate(s1),s1Upgrade+0.01<s1Required);
    const preventMigration=Math.min(base.migration,Math.ceil(rrNeed*.35));
    const btc=Math.min(Math.max(0,base.par+preventMigration),Math.ceil(rrNeed*.30));
    const backflowRequired=Math.ceil(nplNeed*.5),backflow=Math.min(upgradeCapacity,backflowRequired);
    const s2UpgradeRequired=Math.max(Math.max(0,nplNeed-backflow),Math.max(0,rrNeed-preventMigration-btc));
    const s2Upgrade=Math.min(s2UpgradeRequired,Math.max(0,upgradeCapacity-backflow)),s2={preventMigration,btc,backflow,upgrade:s2Upgrade};
    makeCard('s2','S2 · Kombinasi tersebar','Cegah sebagian migrasi ke PAR, pulihkan PAR ke DPD 0, lalu upgrade untuk menutup sisa target.',[{label:'Cegah migrasi DPD 0 → PAR',amount:preventMigration},{label:'Pulihkan PAR → DPD 0',amount:btc},{label:'Backflow NPL → DP',amount:backflowRequired},{label:'Upgrade NPL → DPD 0',amount:s2UpgradeRequired}],s2,evaluate(s2),backflow+.01<backflowRequired||s2Upgrade+.01<s2UpgradeRequired,true);
    let s3Upgrade=Math.min(upgradeCapacity,Math.ceil(rrNeed*.5));
    const payoffNeeded=upgrade=>targetNpl<1?Math.ceil(Math.max(0,(base.npl-upgrade-targetNpl*base.kyd-1e-7)/(1-targetNpl))):0;
    const s3PayoffRequired=payoffNeeded(s3Upgrade),s3Payoff=Math.min(s3PayoffRequired,Math.max(0,upgradeCapacity-s3Upgrade));
    const rrNeedAfterPayoff=Math.ceil(Math.max(0,targetRr*(base.kyd-s3Payoff)-(base.dpd0+s3Upgrade)-1e-7));
    const s3ExtraUpgrade=Math.min(rrNeedAfterPayoff,Math.max(0,upgradeCapacity-s3Upgrade-s3Payoff));s3Upgrade+=s3ExtraUpgrade;
    const s3={upgrade:s3Upgrade,payoff:s3Payoff},s3Capacity=s3Payoff+.01<s3PayoffRequired||s3ExtraUpgrade+.01<rrNeedAfterPayoff;
    makeCard('s3','S3 · Upgrade + pelunasan NPL','Bagi perbaikan RR antara upgrade NPL dan pelunasan yang mengurangi NPL serta KYD.',[{label:'Upgrade NPL → DPD 0',amount:s3Upgrade},{label:'Pelunasan / recovery NPL',amount:s3Payoff}],s3,evaluate(s3),s3Capacity);
  }
  function textNode(tag,value,className=''){const node=document.createElement(tag);node.textContent=value;if(className)node.className=className;return node;}
  function applyRecommendation(actions){
    const update=(id,value)=>{const input=el(id),rounded=Math.max(0,Math.round(value));input.value=money(rounded);input.classList.toggle('is-modified',rounded!==Number(input.dataset.baseline||0));};
    if(actions.preventMigration)update('kcMigrationDpd0Par',read('kcMigrationDpd0Par')-actions.preventMigration);
    if(actions.btc)update('kcBackCurrentPar',read('kcBackCurrentPar')+actions.btc);
    if(actions.upgrade)update('kcUpgrade',read('kcUpgrade')+actions.upgrade);
    if(actions.backflow)update('kcBackflow',read('kcBackflow')+actions.backflow);
    if(actions.payoff)update('kcNplPayoff',read('kcNplPayoff')+actions.payoff);
    calculate();
  }
  function suggestRollRate(){
    const actualDate=String(state.snapshot?.position_date||''),match=/^(\d{4})-(\d{2})-(\d{2})$/.exec(actualDate);
    const actual=Number(state.snapshot?.actual_movements?.migration_dpd0_par??state.snapshot?.actual_movements?.migration_d0??0);
    if(!match||actual<=0){message('Belum ada migrasi aktual DPD 0 ke PAR sebagai dasar saran.','warn');return;}
    const year=Number(match[1]),month=Number(match[2]),elapsedDays=Number(match[3]),monthDays=new Date(Date.UTC(year,month,0)).getUTCDate();
    const suggested=Math.round(actual*monthDays/elapsedDays),input=el('kcMigrationDpd0Par');
    input.value=money(suggested);input.classList.toggle('is-modified',suggested!==Number(input.dataset.baseline||0));calculate();
    message(`Saran roll rate diisi ${compactMoney(suggested)}, berdasarkan migrasi aktual sampai ${actualDate}.`,'success');
  }
  function calculate(){
    if(!state.snapshot)return;
    const base=state.snapshot.closing,inputs={new_credit:read('kcNewCredit'),normal_runoff:read('kcNormalRunoff'),early_payoff_dpd0:read('kcDpd0Payoff'),early_payoff_par:read('kcParPayoff'),migration_dpd0_par:read('kcMigrationDpd0Par'),migration_dpd0_npl:read('kcMigrationDpd0Npl'),migration_par_npl:read('kcMigrationParNpl'),back_to_current_par:read('kcBackCurrentPar'),npl_upgrade:read('kcUpgrade'),npl_backflow:read('kcBackflow'),npl_deposit_partial:read('kcNplDeposit'),npl_payoff_full:read('kcNplPayoff'),npl_ayda:read('kcNplAyda'),target_rr:el('kcTargetRr').value.trim()===''?NaN:Number(el('kcTargetRr').value),target_npl:el('kcTargetNpl').value.trim()===''?NaN:Number(el('kcTargetNpl').value),buffer_rr:Number(state.cycle?.buffer_rr||0),buffer_npl:Number(state.cycle?.buffer_npl||0)};
    const issues=[];if(Number(base.negative_rows||0)>0)issues.push('Snapshot posisi mengandung saldo negatif.');
    const kyd=posKyd(base);if(kyd<=0)issues.push('KYD posisi harus lebih besar dari nol.');if(Number(base.dpd0||0)>Number(base.l||0))issues.push('DPD 0 melebihi saldo L pada posisi awal.');
    if(inputs.new_credit<0)issues.push('Realisasi kredit baru tidak boleh negatif.');
    const openingDpd0=Number(base.dpd0||0),openingDpd1=Math.max(0,Number(base.l||0)-openingDpd0),openingDp=Math.max(0,Number(base.dp||0));
    let dpd0=openingDpd0+inputs.new_credit,dpd1=openingDpd1,dp=openingDp;
    const runoffBaseDpd0=Math.max(0,dpd0),runoffBaseDpd1=Math.max(0,dpd1),runoffBaseDp=Math.max(0,dp),runoffBaseTotal=runoffBaseDpd0+runoffBaseDpd1+runoffBaseDp;
    const runoffApplied=Math.min(inputs.normal_runoff,runoffBaseTotal),runoffRemaining=Math.max(0,inputs.normal_runoff-runoffApplied);
    const runoffDpd0=runoffBaseTotal?runoffApplied*runoffBaseDpd0/runoffBaseTotal:0,runoffDpd1=runoffBaseTotal?runoffApplied*runoffBaseDpd1/runoffBaseTotal:0,runoffDp=runoffApplied-runoffDpd0-runoffDpd1;
    dpd0-=runoffDpd0;dpd1-=runoffDpd1;dp-=runoffDp;
    const payoffDpd0Applied=Math.min(inputs.early_payoff_dpd0,Math.max(0,dpd0)),payoffDpd0Remaining=Math.max(0,inputs.early_payoff_dpd0-payoffDpd0Applied);dpd0-=payoffDpd0Applied;
    const split=(requested,first,second)=>{const total=Math.max(0,first)+Math.max(0,second),applied=Math.min(requested,total),fromFirst=total?applied*Math.max(0,first)/total:0;return {applied,first:fromFirst,second:applied-fromFirst,remaining:Math.max(0,requested-applied),total};};
    const payoffPar=split(inputs.early_payoff_par,dpd1,dp);dpd1-=payoffPar.first;dp-=payoffPar.second;
    const migrationDpd0ParApplied=Math.min(inputs.migration_dpd0_par,Math.max(0,dpd0)),migrationDpd0ParRemaining=Math.max(0,inputs.migration_dpd0_par-migrationDpd0ParApplied);dpd0-=migrationDpd0ParApplied;dpd1+=migrationDpd0ParApplied;
    const migrationDpd0NplApplied=Math.min(inputs.migration_dpd0_npl,Math.max(0,dpd0)),migrationDpd0NplRemaining=Math.max(0,inputs.migration_dpd0_npl-migrationDpd0NplApplied);dpd0-=migrationDpd0NplApplied;
    const migrationParNpl=split(inputs.migration_par_npl,dpd1,dp);dpd1-=migrationParNpl.first;dp-=migrationParNpl.second;
    const backToCurrent=split(inputs.back_to_current_par,dpd1,dp);dpd1-=backToCurrent.first;dp-=backToCurrent.second;dpd0+=backToCurrent.applied;
    const nplBuckets={kl:Math.max(Number(base.kl||0),0),d:Math.max(Number(base.d||0),0),m:Math.max(Number(base.m||0),0)};
    nplBuckets.kl+=migrationDpd0NplApplied+migrationParNpl.applied;
    const allocateNpl=requested=>{let remaining=requested;const allocated={};for(const bucket of ['kl','d','m']){allocated[bucket]=Math.min(remaining,nplBuckets[bucket]);nplBuckets[bucket]-=allocated[bucket];remaining-=allocated[bucket];}return {...allocated,applied:requested-remaining,remaining};};
    const upgrade=allocateNpl(inputs.npl_upgrade),backflow=allocateNpl(inputs.npl_backflow),deposit=allocateNpl(inputs.npl_deposit_partial),payoff=allocateNpl(inputs.npl_payoff_full),ayda=allocateNpl(inputs.npl_ayda);
    const upgradeApplied=upgrade.applied,backflowApplied=backflow.applied;
    dpd0+=upgradeApplied;dp+=backflowApplied;
    const kl=nplBuckets.kl,d=nplBuckets.d,m=nplBuckets.m;
    const upgradeCapacity=nplBuckets.kl+nplBuckets.d+nplBuckets.m;
    const l=dpd0+dpd1,npl=kl+d+m,projectedKyd=l+dp+npl;
    if(runoffRemaining>.01)issues.push(`Angsuran normal melebihi saldo DPD 0 dan PAR tersedia sebesar ${money(runoffRemaining)}.`);
    if(payoffDpd0Remaining>.01)issues.push(`Pelunasan dipercepat DPD 0 melebihi saldo tersedia sebesar ${money(payoffDpd0Remaining)}.`);
    if(payoffPar.remaining>.01)issues.push(`Pelunasan dipercepat PAR melebihi saldo tersedia sebesar ${money(payoffPar.remaining)}.`);
    if(migrationDpd0ParRemaining>.01)issues.push(`Migrasi DPD 0 ke PAR melebihi saldo tersedia sebesar ${money(migrationDpd0ParRemaining)}.`);
    if(migrationDpd0NplRemaining>.01)issues.push(`Migrasi DPD 0 ke NPL melebihi saldo tersedia sebesar ${money(migrationDpd0NplRemaining)}.`);
    if(migrationParNpl.remaining>.01)issues.push(`Migrasi PAR ke NPL melebihi saldo tersedia sebesar ${money(migrationParNpl.remaining)}.`);
    if(backToCurrent.remaining>.01)issues.push(`Back to current PAR melebihi saldo tersedia sebesar ${money(backToCurrent.remaining)}.`);
    if(dpd0<-.01)issues.push('Proyeksi DPD 0 negatif; periksa realisasi dan mutasi DPD 0.');
    if(upgrade.remaining>.01)issues.push(`Upgrade NPL melebihi saldo tersedia sebesar ${money(upgrade.remaining)}.`);
    if(backflow.remaining>.01)issues.push(`Perbaikan NPL melebihi saldo tersedia sebesar ${money(backflow.remaining)}.`);
    if(deposit.remaining>.01)issues.push(`Setoran pokok NPL melebihi saldo tersedia sebesar ${money(deposit.remaining)}.`);
    if(payoff.remaining>.01)issues.push(`Pelunasan penuh NPL melebihi saldo tersedia sebesar ${money(payoff.remaining)}.`);
    if(ayda.remaining>.01)issues.push(`AYDA / cessie / hapus buku melebihi saldo tersedia sebesar ${money(ayda.remaining)}.`);
    if(projectedKyd<=0)issues.push('KYD proyeksi harus lebih besar dari nol.');
    if(!Number.isFinite(inputs.target_rr)||inputs.target_rr<0||inputs.target_rr>100)issues.push('Target RR harus berada di antara 0% dan 100%.');
    if(!Number.isFinite(inputs.target_npl)||inputs.target_npl<0||inputs.target_npl>100)issues.push('Target NPL harus berada di antara 0% dan 100%.');
    const rr=projectedKyd>0?dpd0/projectedKyd:null,nplRatio=projectedKyd>0?npl/projectedKyd:null;
    const strategyRr=Math.min(100,inputs.target_rr+inputs.buffer_rr)/100,strategyNpl=Math.max(0,inputs.target_npl-inputs.buffer_npl)/100;
    const cashRecoveryApplied=deposit.applied+payoff.applied,nonCashRecoveryApplied=ayda.applied,nplInflow=migrationDpd0NplApplied+migrationParNpl.applied;
    const projection={balances:{dpd0,dpd1_30:dpd1,l,dp,kl,d,m,npl,kyd:projectedKyd},ratios:{rr,npl:nplRatio},targets:{rr:inputs.target_rr,npl:inputs.target_npl,buffer_rr:inputs.buffer_rr,buffer_npl:inputs.buffer_npl,strategy_rr:strategyRr*100,strategy_npl:strategyNpl*100,rr_met:rr!==null&&rr>=inputs.target_rr/100,npl_met:nplRatio!==null&&nplRatio<=inputs.target_npl/100,dpd0_needed:rr===null?null:Math.max(0,strategyRr*projectedKyd-dpd0),npl_reduction_needed:nplRatio===null?null:Math.max(0,npl-strategyNpl*projectedKyd)},applied:{new_credit:inputs.new_credit,normal_runoff:runoffApplied,early_payoff_dpd0:payoffDpd0Applied,early_payoff_par:payoffPar.applied,migration_dpd0_par:migrationDpd0ParApplied,migration_dpd0_npl:migrationDpd0NplApplied,migration_par_npl:migrationParNpl.applied,back_to_current_par:backToCurrent.applied,recovery_npl:cashRecoveryApplied+nonCashRecoveryApplied,npl_upgrade:upgradeApplied,npl_backflow:backflowApplied,npl_deposit_partial:deposit.applied,npl_payoff_full:payoff.applied,npl_ayda:nonCashRecoveryApplied,flow_par:nplInflow},issues:[...new Set(issues)]};
    state.projection=projection;
    renderStartingPosition();
    renderOpening();
    updateNominalHints();
    const recoveryNet=upgradeApplied+backflowApplied+cashRecoveryApplied+nonCashRecoveryApplied-nplInflow;
    el('kcRecQuality').textContent=compactMoney(upgradeApplied+backflowApplied);
    el('kcRecCash').textContent=compactMoney(cashRecoveryApplied);
    el('kcRecNplNew').textContent=compactMoney(nplInflow);
    el('kcRecNet').textContent=compactMoney(recoveryNet);
    el('kcRecNet').classList.toggle('is-positive',recoveryNet>=0);
    el('kcRecNet').classList.toggle('is-negative',recoveryNet<0);
    el('kcRR').textContent=pct(rr);el('kcNPL').textContent=pct(nplRatio);el('kcDPD0').textContent=money(dpd0);el('kcKYD').textContent=money(projectedKyd);
    el('kcRrTarget').textContent=`Target ${pct(inputs.target_rr/100)} · ${projection.targets.rr_met?'tercapai':'belum tercapai'}`;
    el('kcNplTarget').textContent=`Target maks. ${pct(inputs.target_npl/100)} · ${projection.targets.npl_met?'tercapai':'belum tercapai'}`;
    warning('kcNewCreditWarning',inputs.new_credit<0?'Nilai realisasi kredit baru harus nol atau positif.':'');
    warning('kcNormalRunoffWarning',runoffRemaining>.01?`Angsuran normal melebihi saldo tersedia sebesar ${money(runoffRemaining)}.`:'');
    warning('kcDpd0PayoffWarning',payoffDpd0Remaining>.01?`Pelunasan melebihi saldo DPD 0 sebesar ${money(payoffDpd0Remaining)}.`:'');
    warning('kcParPayoffWarning',payoffPar.remaining>.01?`Pelunasan melebihi saldo PAR sebesar ${money(payoffPar.remaining)}.`:'');
    warning('kcMigrationDpd0ParWarning',migrationDpd0ParRemaining>.01?`Migrasi melebihi saldo DPD 0 sebesar ${money(migrationDpd0ParRemaining)}.`:'');
    warning('kcMigrationDpd0NplWarning',migrationDpd0NplRemaining>.01?`Migrasi melebihi saldo DPD 0 sebesar ${money(migrationDpd0NplRemaining)}.`:'');
    warning('kcMigrationParNplWarning',migrationParNpl.remaining>.01?`Migrasi melebihi saldo PAR sebesar ${money(migrationParNpl.remaining)}.`:'');
    warning('kcBackCurrentParWarning',backToCurrent.remaining>.01?`Pemulihan melebihi saldo PAR sebesar ${money(backToCurrent.remaining)}.`:'');
    warning('kcUpgradeWarning',upgrade.remaining>.01?`Melebihi saldo NPL tersedia sebesar ${money(upgrade.remaining)}.`:'');
    warning('kcBackflowWarning',backflow.remaining>.01?`Melebihi saldo NPL tersedia sebesar ${money(backflow.remaining)}.`:'');
    warning('kcNplDepositWarning',deposit.remaining>.01?`Melebihi saldo NPL tersedia sebesar ${money(deposit.remaining)}.`:'');
    warning('kcNplPayoffWarning',payoff.remaining>.01?`Melebihi saldo NPL tersedia sebesar ${money(payoff.remaining)}.`:'');
    warning('kcNplAydaWarning',ayda.remaining>.01?`Melebihi saldo NPL tersedia sebesar ${money(ayda.remaining)}.`:'');
    const rrProgress=rr===null?0:Math.min(100,Math.max(0,rr*100));
    const nplProgress=nplRatio===null?0:Math.min(100,Math.max(0,nplRatio*100));
    el('kcRRProgress').style.width=`${rrProgress}%`;el('kcRRProgressLabel').textContent=`${pct(rr)} / ${pct(inputs.target_rr/100)}`;
    el('kcNPLProgress').style.width=`${nplProgress}%`;el('kcNplProgressLabel').textContent=`${pct(nplRatio)} / maks. ${pct(inputs.target_npl/100)}`;
    el('kcRrTargetMarker').style.left=`${Math.min(100,Math.max(0,inputs.target_rr))}%`;el('kcNplTargetMarker').style.left=`${Math.min(100,Math.max(0,inputs.target_npl))}%`;
    const runoffDpd0Share=runoffBaseTotal?runoffBaseDpd0/runoffBaseTotal:0,runoffParShare=runoffBaseTotal?1-runoffDpd0Share:0;
    el('kcRunoffAllocationNote').textContent=`Angsuran normal dialokasikan otomatis: ${(runoffDpd0Share*100).toLocaleString('id-ID',{minimumFractionDigits:1,maximumFractionDigits:1})}% ke DPD 0 (${compactMoney(runoffApplied*runoffDpd0Share)}) dan ${(runoffParShare*100).toLocaleString('id-ID',{minimumFractionDigits:1,maximumFractionDigits:1})}% ke PAR (${compactMoney(runoffApplied*runoffParShare)}). NPL tidak menerima alokasi.`;
    el('kcRrMeter').classList.toggle('is-warning',!projection.targets.rr_met);el('kcNplMeter').classList.toggle('is-warning',!projection.targets.npl_met);
    const issueBox=el('kcIssueMessage');issueBox.hidden=issues.length===0;issueBox.classList.toggle('is-error',issues.length>0);issueBox.textContent=issues.join(' ');
    const writable=canCreate&&state.canInput&&recordCanEdit()&&canActAsBranch();el('kcStatus').textContent=issues.length?'PERIKSA INPUT':!recordCanEdit()?({diajukan:'DIAJUKAN KE KORWIL',diajukan_pusat:'DIAJUKAN KE PUSAT',direviu:'DIREVIU PUSAT',disetujui:'DISETUJUI'}[state.recordStatus]||'PERLU REVISI'):!canActAsBranch()?'MODE LIHAT / REVIU':writable?(state.cycle?.status==='open'?'INPUT BULANAN TERBUKA':'AKSES CABANG DIBUKA'):canCreate?'INPUT BULANAN DITUTUP':'LIHAT POSISI';el('kcStatus').classList.toggle('is-bad',issues.length>0||state.recordStatus==='perlu_revisi');el('kcStatus').classList.toggle('is-muted',!issues.length&&!writable);el('kcStatus').classList.remove('is-warn');
    renderRecommendations(strategyRr,strategyNpl,{dpd0,dpd1_30:dpd1,par:dpd1+dp,npl,kyd:projectedKyd,migration:inputs.migration_dpd0_par},upgradeCapacity,issues);
    renderTable(state.snapshot.closing,state.snapshot.position,projection);renderBalanceBars();
  }
  async function loadPosition(){
    if(state.busy)return;state.busy=true;syncWorkflowActions();state.snapshot=null;state.projection=null;state.canInput=false;el('kcSaveDraft').disabled=true;el('kcSubmit').disabled=true;
    setInputsEnabled(false);
    clearStartingPosition();
    for(const id of ['kcRecQuality','kcRecCash','kcRecNplNew','kcRecNet'])el(id).textContent='Rp 0';
    document.querySelectorAll('#komitmenKalkulator .kc-input-amount').forEach(hint=>hint.textContent='');
    for(const id of ['kcPeriod','kcBranch','kcActualDate','kcBasis'])el(id).disabled=true;
    el('kcOpeningRows').innerHTML='<tr><td colspan="3" style="text-align:center;color:#64748b">Memuat posisi...</td></tr>';
    el('kcComparisonRows').innerHTML='<tr><td colspan="7" style="text-align:center;color:#64748b">Memuat posisi...</td></tr>';
    el('kcBalanceBars').replaceChildren();el('kcRecommendations').replaceChildren();
    for(const id of ['kcRR','kcNPL','kcDPD0','kcKYD','kcRrTarget','kcNplTarget','kcRRProgressLabel','kcNplProgressLabel'])el(id).textContent='-';
    el('kcRRProgress').style.width='0';el('kcNPLProgress').style.width='0';el('kcRrTargetMarker').style.left='0';el('kcNplTargetMarker').style.left='0';
    el('kcStatus').textContent='MEMUAT POSISI';el('kcStatus').classList.remove('is-bad','is-warn','is-muted');
    const requestBody={period:el('kcPeriod').value,kode_cabang:el('kcBranch').value,actual_date:el('kcActualDate').value,nominal_field:el('kcBasis').value,...roleRequestData()};
    message('Memuat closing dan posisi dasar komitmen…');
    try{
      const data=await apiData(`${apiBase}/position`,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(requestBody)});state.snapshot=data;state.canInput=!!data.can_input;
      setCycle(data.cycle);el('kcActualDate').value=data.selected_actual_date;updateFilterSummary();
      el('kcPositionMeta').textContent=`Input komitmen ${periodLabel(data.period)} · target RR ${pct(Number(data.cycle.target_rr)/100)} · batas NPL ${pct(Number(data.cycle.target_npl)/100)}. Actual dipilih ${data.selected_actual_date}; snapshot yang dipakai ${data.position_date}.`;
      el('kcOpeningMeta').textContent=`Saldo awal Closing M-1 ${data.closing_date} dibandingkan proyeksi EOM.`;
      const inputSubtitle=el('kcInputSubtitle');if(inputSubtitle)inputSubtitle.textContent=`Perhitungan dimulai dari Closing M-1 ${data.closing_date}; mutasi actual sampai ${data.position_date} terisi sebagai asumsi awal.`;
      if(!state.recordId&&!initial.copyRecord)applyActualMovementDefaults(data.actual_movements);
      const writable=canCreate&&state.canInput&&recordCanEdit()&&canActAsBranch();setInputsEnabled(writable);el('kcSaveDraft').disabled=!writable;el('kcSubmit').disabled=!writable;
      const reviewNote=String(state.workflowLatest?.action_note||'').trim();
      const loadMessage=state.recordStatus==='perlu_revisi'?`Komitmen dikembalikan untuk diperbaiki.${reviewNote?` Catatan: ${reviewNote}`:''}`:!recordCanEdit()?'Komitmen sudah diajukan dan sedang diproses, jadi datanya hanya bisa dilihat.':!canActAsBranch()?`Mode ${initial.actingAs==='korwil'?'Korwil':'Kantor Pusat'} untuk melihat alur; pengajuan dilakukan lewat mode Cabang.`:writable?(data.cycle.status==='open'?'Input komitmen dibuka pusat. Angka pijakan diambil dari Closing M-1.':'Akses input cabang dibuka kembali. Angka pijakan diambil dari Closing M-1.'):canCreate?'Input bulanan ditutup pusat. Posisi dan komitmen hanya dapat dilihat.':'Akun ini hanya dapat melihat posisi komitmen.';
      message(loadMessage);renderOpening();calculate();persistPageContext();
    }catch(error){const detail=error.message||'Posisi gagal dimuat.';const noCycle=detail.includes('belum membuka input komitmen');state.canInput=false;setInputsEnabled(false);el('kcSaveDraft').disabled=true;el('kcSubmit').disabled=true;el('kcPositionMeta').textContent=noCycle?'Input komitmen belum dibuka untuk periode ini. Buka Target RR & NPL untuk melihat statusnya.':'Posisi belum dapat dihitung.';for(const [id,columns] of [['kcOpeningRows',3],['kcComparisonRows',7]]){const tr=document.createElement('tr'),td=document.createElement('td');td.colSpan=columns;td.textContent=noCycle?'Belum ada posisi. Pengelola perlu membuka input komitmen bulanan terlebih dahulu.':detail;td.style.textAlign='center';td.style.color=noCycle?'#64748b':'#991b1b';tr.append(td);el(id).replaceChildren(tr);}message(noCycle?'Input komitmen belum dibuka untuk bulan ini.':detail,noCycle?'warn':'error');el('kcStatus').textContent=noCycle?'INPUT BULANAN BELUM DIBUKA':'POSISI BELUM SIAP';el('kcStatus').classList.toggle('is-bad',!noCycle);el('kcStatus').classList.toggle('is-warn',noCycle);el('kcStatus').classList.remove('is-muted');}
    finally{state.busy=false;for(const id of ['kcPeriod','kcActualDate','kcBasis'])el(id).disabled=false;el('kcBranch').disabled=!state.metadata?.allow_branch_selection;syncWorkflowActions();}
  }
  async function loadMetadata(){
    try{
      const requestBody={period:initial.period,kode_cabang:initial.branch||'ALL',nominal_field:initial.basis,...roleRequestData()};const data=await apiData(`${apiBase}/metadata`,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(requestBody)});fillMetadata(data);
      if(state.recordId){const record=await apiData(`${apiBase}/${detailAction}`,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({id:state.recordId,...roleRequestData()})});fillRecord(record);}
      await loadPosition();
    }catch(error){message(error.message||'Filter gagal dimuat.','error');el('kcStatus').textContent='GAGAL MEMUAT';el('kcStatus').classList.add('is-bad');el('kcStatus').classList.remove('is-warn','is-muted');}
  }
  let returnDialogResolve=null;
  function collectReturnNote(){
    const dialog=el('kcReturnDialog'),field=el('kcReturnNote');
    field.value='';field.setCustomValidity('');el('kcReturnCount').textContent='0/500';dialog.returnValue='';
    return new Promise(resolve=>{returnDialogResolve=resolve;dialog.showModal();requestAnimationFrame(()=>field.focus({preventScroll:true}));});
  }
  function finishReturnDialog(value){const dialog=el('kcReturnDialog');if(dialog.open)dialog.close(value);}
  el('kcReturnNote').addEventListener('input',()=>{el('kcReturnNote').setCustomValidity('');el('kcReturnCount').textContent=`${el('kcReturnNote').value.length}/500`;});
  el('kcReturnDismiss').addEventListener('click',()=>finishReturnDialog('cancel'));
  el('kcReturnCancel').addEventListener('click',()=>finishReturnDialog('cancel'));
  el('kcReturnConfirm').addEventListener('click',()=>{const field=el('kcReturnNote');if(!field.value.trim()){field.setCustomValidity('Catatan perbaikan wajib diisi.');field.reportValidity();return;}field.setCustomValidity('');finishReturnDialog('submit');});
  el('kcReturnDialog').addEventListener('close',()=>{const resolve=returnDialogResolve;returnDialogResolve=null;resolve?.(el('kcReturnDialog').returnValue==='submit'?el('kcReturnNote').value.trim():null);});
  async function transitionWorkflow(action){
    if(!state.recordId||state.busy)return;
    let note='';
    if(['kembalikan_cabang','kembalikan'].includes(action)){
      const entered=await collectReturnNote();
      if(entered===null)return;
      note=entered;
    }
    state.busy=true;syncWorkflowActions();
    const labels={kirim_pusat:'Komitmen diteruskan ke Kantor Pusat.',kembalikan_cabang:'Komitmen dikembalikan ke Cabang dengan catatan revisi.',mulai_review:'Reviu komitmen dimulai.',setujui:'Komitmen disetujui.',kembalikan:'Komitmen dikembalikan ke Cabang dengan catatan revisi.'};
    try{
      const data=await apiData(`${apiBase}/${workflowAction}`,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({id:state.recordId,action,note,...roleRequestData()})});
      state.recordStatus=data.status;if(['kembalikan_cabang','kembalikan'].includes(action))state.workflowLatest={action_note:note};calculate();syncWorkflowActions();message(labels[action]||'Status komitmen diperbarui.','success');
    }catch(error){message(error.message||'Tahap reviu komitmen gagal disimpan.','error');}
    finally{state.busy=false;syncWorkflowActions();}
  }
  async function save(status){
    if(!state.snapshot||!state.projection||state.busy)return;
    calculate();if(status==='diajukan'&&state.projection.issues.length){message('Perbaiki asumsi yang tidak valid sebelum mengajukan.','error');return;}
    state.busy=true;setInputsEnabled(false);for(const id of ['kcPeriod','kcBranch','kcActualDate','kcBasis'])el(id).disabled=true;el('kcSaveDraft').disabled=true;el('kcSubmit').disabled=true;message(status==='draft'?`Menyimpan draf ${recordLabel}…`:`Mengajukan ${recordLabel}…`);
    const inputs={new_credit:read('kcNewCredit'),normal_runoff:read('kcNormalRunoff'),early_payoff_dpd0:read('kcDpd0Payoff'),early_payoff_par:read('kcParPayoff'),migration_dpd0_par:read('kcMigrationDpd0Par'),migration_dpd0_npl:read('kcMigrationDpd0Npl'),migration_par_npl:read('kcMigrationParNpl'),back_to_current_par:read('kcBackCurrentPar'),npl_upgrade:read('kcUpgrade'),npl_backflow:read('kcBackflow'),npl_deposit_partial:read('kcNplDeposit'),npl_payoff_full:read('kcNplPayoff'),npl_ayda:read('kcNplAyda'),target_rr:el('kcTargetRr').value.trim()===''?null:Number(el('kcTargetRr').value),target_npl:el('kcTargetNpl').value.trim()===''?null:Number(el('kcTargetNpl').value),buffer_rr:Number(state.cycle?.buffer_rr||0),buffer_npl:Number(state.cycle?.buffer_npl||0),commitment_note:el('kcCommitmentNote').value};
    try{
      const data=await apiData(`${apiBase}/${saveAction}`,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({period:el('kcPeriod').value,kode_cabang:el('kcBranch').value,actual_date:el('kcActualDate').value,nominal_field:el('kcBasis').value,scenario_name:el('kcScenario').value,status,inputs,...roleRequestData()})});
      state.recordId=data.id;state.recordStatus=data.status;initial.copyRecord=false;persistPageContext();message(status==='draft'?`Draf komitmen tersimpan (#${data.id}).`:`Komitmen diajukan ke Korwil (#${data.id}) dan menunggu diteruskan ke Kantor Pusat.`,'success');
    }catch(error){message(error.message||`${recordLabel==='simulasi'?'Simulasi':'Komitmen'} gagal disimpan.`,'error');}
    finally{state.busy=false;const writable=canCreate&&state.canInput&&!!state.snapshot&&recordCanEdit()&&canActAsBranch();setInputsEnabled(writable);for(const id of ['kcPeriod','kcActualDate','kcBasis'])el(id).disabled=false;el('kcBranch').disabled=!state.metadata?.allow_branch_selection;el('kcSaveDraft').disabled=!writable;el('kcSubmit').disabled=!writable;syncWorkflowActions();}
  }
  el('kcPeriod').addEventListener('change',()=>{const period=el('kcPeriod').value;setActualDateBounds(period);if(el('kcActualDate').value&&!el('kcActualDate').value.startsWith(period))el('kcActualDate').value='';});
  el('kcApplyFilter').addEventListener('click',async()=>{
    if(state.busy)return;
    const period=el('kcPeriod').value,branch=el('kcBranch').value,actualDate=el('kcActualDate').value,basis=el('kcBasis').value;
    const actingAs=canUseRoleMode?el('kcActingAs').value:initial.actingAs,actingKorwil=canUseRoleMode?el('kcActingKorwil').value:initial.actingKorwil;
    if(!period||!branch){message('Lengkapi periode dan cabang sebelum menerapkan filter.','error');return;}
    const periodChanged=period!==initial.period,branchChanged=branch!==initial.branch,actualChanged=actualDate!==initial.actualDate,basisChanged=basis!==initial.basis;
    const roleChanged=actingAs!==initial.actingAs,korwilChanged=actingKorwil!==initial.actingKorwil;
    if(!actualDate&&!periodChanged){message('Pilih tanggal actual sebelum menerapkan filter.','error');return;}
    setFilterOpen(false,false,true);
    if(!periodChanged&&!branchChanged&&!actualChanged&&!basisChanged&&!roleChanged&&!korwilChanged){updateFilterSummary();return;}
    if(periodChanged||branchChanged){clearAssumptions();}
    const keepRecord=state.recordId>0&&!periodChanged&&!branchChanged&&!basisChanged;
    if(!keepRecord){state.recordId=0;state.recordStatus='draft';initial.recordId=0;initial.copyRecord=false;}
    initial.period=period;initial.branch=branch;initial.actualDate=periodChanged&&(!actualDate||!actualDate.startsWith(period))?'':actualDate;initial.basis=basis;initial.actingAs=actingAs;initial.actingKorwil=actingKorwil;
    if(periodChanged&&!initial.actualDate)el('kcActualDate').value='';
    applyRoleControls();persistPageContext();updateFilterSummary();syncWorkflowActions();
    if(periodChanged||roleChanged||korwilChanged)await loadMetadata();else await loadPosition();
  });
  if(canUseRoleMode){applyRoleControls();el('kcActingAs').addEventListener('change',()=>{el('kcActingKorwilField').hidden=el('kcActingAs').value!=='korwil';});}
  installFilterPanel();
  el('kcSuggestRollRate').addEventListener('click',suggestRollRate);
  document.querySelectorAll('#komitmenKalkulator [data-nominal]').forEach(input=>{
    input.addEventListener('input',()=>{formatNominalInput(input);input.classList.toggle('is-modified',read(input.id)!==Number(input.dataset.baseline||0));calculate();});
    input.addEventListener('blur',()=>{const value=read(input.id);input.value=money(value);calculate();});
  });
  ['kcTargetRr','kcTargetNpl'].forEach(id=>el(id).addEventListener('input',calculate));
  el('kcSaveDraft').addEventListener('click',()=>save('draft'));el('kcSubmit').addEventListener('click',()=>save('diajukan'));
  el('kcForwardHq').addEventListener('click',()=>transitionWorkflow('kirim_pusat'));
  el('kcReturnBranch').addEventListener('click',()=>transitionWorkflow(state.recordStatus==='direviu'?'kembalikan':'kembalikan_cabang'));
  el('kcStartReview').addEventListener('click',()=>transitionWorkflow('mulai_review'));
  el('kcApprove').addEventListener('click',()=>transitionWorkflow('setujui'));
  if(location.search||location.hash)history.replaceState(null,'',location.pathname);
  setInputsEnabled(false);loadMetadata();
})();
</script>
