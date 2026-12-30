<?php
require_once __DIR__ . '/../components/bootstrap.php';
mb_ui_assets('.');

$potensiPermissions = $rbacInitialAccess['permissions']['page:report_potensi_npl'] ?? [];
$canExportPotensiRekap = !empty($rbacInitialAccess['admin']) || !empty($potensiPermissions['can_export']);
$canExportPotensiDetail = !empty($rbacInitialAccess['admin']) || !empty($potensiPermissions['can_export_detail']);
$potensiFilterActions = [];
if ($canExportPotensiRekap) {
    $potensiFilterActions[] = [
        'attrs'=>['id'=>'reportPotensiExport','title'=>'Ekspor rekap Excel','aria-label'=>'Ekspor rekap Excel'],
        'tone'=>'neutral','icon'=>'download','class'=>'report-potensi-export',
    ];
}
$potensiFilterActions[] = [
    'attrs'=>['id'=>'reportPotensiApplyFilter'],
    'tone'=>'neutral','icon'=>'filter','label'=>'Terapkan','class'=>'report-potensi-apply',
];

?>
<style>
  main:has(> #reportPotensiPage) { display:flex; flex-direction:column; min-height:0; padding:0 !important; overflow:hidden !important; }
  #reportPotensiPage { --potensi-surface:#fff; --potensi-border:#d4d4d8; --potensi-text:#18181b; --potensi-muted:#71717a; flex:1 1 auto; height:100% !important; min-height:0; padding:0 !important; gap:0 !important; box-sizing:border-box; overflow:hidden; background:#fff; }
  #reportPotensiPage .mb-report-card--grow { flex:1 1 0%; height:auto !important; min-height:0 !important; border:0; border-radius:0 !important; box-shadow:none; }
  #reportPotensiPage .mb-report-toolbar { min-height:62px; padding:7px 12px; border-bottom:1px solid #d4d4d8; }
  #reportPotensiPage .mb-report-toolbar__title { display:flex; flex-direction:column; align-items:flex-start; gap:3px; min-width:0; overflow:visible; white-space:normal; }
  #reportPotensiPage .report-potensi__title-line { display:flex; align-items:center; gap:6px; min-width:0; }
  #reportPotensiPage .report-potensi__title-text { margin:0; color:var(--potensi-text); font-size:13px; font-weight:900; line-height:1.1; white-space:nowrap; }
  #reportPotensiPage .report-potensi__subtitle { margin:0; color:var(--potensi-muted); font-size:8px; font-weight:650; line-height:1.2; white-space:normal; }
  #reportPotensiPage .report-potensi__info { display:inline-flex; width:20px; height:20px; align-items:center; justify-content:center; padding:0; border:0 !important; border-radius:0; background:transparent !important; box-shadow:none !important; color:#64748b; cursor:pointer; }
  #reportPotensiPage .report-potensi__info svg { width:14px; height:14px; }
  #reportPotensiPage .mb-table-region { min-height:0; overflow:hidden; }
  #reportPotensiPage .mb-table-wrap { height:100%; min-height:0; overflow:auto; border-radius:0 !important; scrollbar-width:thin; scrollbar-color:#a1a1aa #f4f4f5; }
  #reportPotensiPage .mb-table-wrap::-webkit-scrollbar { width:6px; height:6px; }
  #reportPotensiPage .mb-table-wrap::-webkit-scrollbar-track { background:#f4f4f5; }
  #reportPotensiPage .mb-table-wrap::-webkit-scrollbar-thumb { border-color:#f4f4f5; background:#a1a1aa; }
  #reportPotensiPage .mb-report-toolbar__tools { display:grid; grid-template-columns:34px 34px; gap:5px; flex:0 0 auto; }
  #reportPotensiPage .mb-report-toolbar__tools.has-search-open { grid-template-columns:minmax(160px,1fr) 34px; }
  #reportPotensiPage .report-potensi__search-control { display:flex; align-items:center; justify-content:flex-end; gap:4px; min-width:0; }
  #reportPotensiPage .report-potensi__search-control .mb-search { flex:1 1 auto; width:100%; min-width:0; }
  #reportPotensiPage .report-potensi__search-control .mb-field-control { width:100%; }
  #reportPotensiPage .report-potensi__search-toggle[hidden],
  #reportPotensiPage .report-potensi__search-close[hidden],
  #reportPotensiPage .report-potensi__search-control .mb-search[hidden] { display:none !important; }
  #reportPotensiPage .report-potensi__search-toggle,
  #reportPotensiPage .report-potensi__search-close { display:inline-flex; align-items:center; justify-content:center; flex:0 0 34px; width:34px; height:34px; padding:0; border:0; border-radius:7px; background:transparent; color:#64748b; box-shadow:none; cursor:pointer; }
  #reportPotensiPage .report-potensi__filter-toggle { display:inline-flex; align-items:center; justify-content:center; flex:0 0 34px; width:34px; height:34px; padding:0; border:1px solid #dbe3ee; border-radius:10px; background:#fff; color:#475569; box-shadow:0 1px 2px rgba(15,23,42,.06); cursor:pointer; }
  #reportPotensiPage .report-potensi__search-toggle:hover,
  #reportPotensiPage .report-potensi__search-close:hover,
  #reportPotensiPage .report-potensi__filter-toggle:hover,
  #reportPotensiPage .report-potensi__filter-toggle.is-active { border-color:#a1a1aa; background:#f4f4f5; color:#18181b; }
  #reportPotensiPage .report-potensi__search-toggle:focus-visible,
  #reportPotensiPage .report-potensi__search-close:focus-visible,
  #reportPotensiPage .report-potensi__filter-toggle:focus-visible,
  #reportPotensiHeaderFilters button:focus-visible,
  #reportPotensiHeaderFilters .mb-field-control:focus-visible,
  #reportPotensiHeaderFilters .report-potensi-area-combobox__option:focus-visible { outline:2px solid #64748b; outline-offset:2px; }
  #reportPotensiPage .report-potensi__search-toggle svg,
  #reportPotensiPage .report-potensi__search-close svg { width:16px; height:16px; }
  #reportPotensiPage .report-potensi__filter-toggle svg { width:18px; height:18px; }
  #reportPotensiHeaderFilters { position:fixed; top:0; left:12px; z-index:1200; display:none; width:min(460px,calc(100vw - 24px)); max-width:460px; max-height:calc(100dvh - 24px); overflow:auto; padding:12px; border:1px solid #e4e4e7; border-radius:8px; background:#fff; box-shadow:0 8px 18px rgba(24,24,27,.14); }
  #reportPotensiHeaderFilters.is-open { display:block; }
  #reportPotensiHeaderFilters .mb-filter-row { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); align-items:end; gap:8px; }
  #reportPotensiHeaderFilters .mb-field-label { margin-bottom:4px; color:#52525b; font-size:10px; font-weight:650; letter-spacing:0; text-transform:none; }
  #reportPotensiHeaderFilters .mb-field-control { height:36px; border-color:#d4d4d8; border-radius:6px; background:#fff; color:#18181b; font-size:12px; font-weight:450; }
  #reportPotensiHeaderFilters .mb-header-actions { grid-column:1 / -1; justify-content:space-between; padding-top:8px; border-top:1px solid #e4e4e7; }
  #reportPotensiHeaderFilters .mb-icon-button { min-width:36px; height:36px; border:1px solid #d4d4d8; border-radius:8px; background:#fff; color:#3f3f46; box-shadow:none; }
  #reportPotensiHeaderFilters .mb-icon-button:hover { border-color:#a1a1aa; background:#f4f4f5; color:#18181b; }
  #reportPotensiHeaderFilters .mb-icon-button svg { width:16px; height:16px; }
  #reportPotensiHeaderFilters .report-potensi-apply { min-width:86px; padding:0 14px; background:#27272a; color:#fff; font-size:11px; font-weight:700; }
  #reportPotensiHeaderFilters .report-potensi-apply:hover { border-color:#18181b; background:#18181b; color:#fff; }
  #reportPotensiHeaderFilters .report-potensi-apply svg { display:none; }
  #reportPotensiPage .mb-table thead th,
  #reportPotensiPage .mb-table thead .mb-sticky-left,
  #reportPotensiPage .mb-table thead .mb-sticky-left-2,
  #reportPotensiPage .mb-table .mb-group { background:#f4f4f5; color:#52525b; box-shadow:0 1px 0 #d4d4d8; }
  #reportPotensiPage .mb-table .mb-group { border-top:2px solid #d4d4d8; }
  #reportPotensiPage .mb-table thead th { padding-top:6px !important; padding-bottom:6px !important; border-right:1px solid #d4d4d8 !important; border-bottom:2px solid #d4d4d8 !important; text-align:center !important; vertical-align:middle !important; }
  #reportPotensiPage .mb-table .mb-total-row td,
  #reportPotensiPage .mb-table .mb-total-row td.mb-sticky-left,
  #reportPotensiPage .mb-table .mb-total-row td.mb-sticky-left-2 { background:#f4f4f5; color:#18181b; border-bottom:1px solid #d4d4d8; box-shadow:0 4px 8px rgba(15,23,42,.05); }
  #reportPotensiPage .mb-table .mb-sticky-left-2 { border-right:0 !important; box-shadow:none !important; position:sticky; }
  #reportPotensiPage .mb-table .mb-sticky-left-2::after { content:""; position:absolute; top:0; right:0; bottom:0; width:1px; background:#e4e4e7; pointer-events:none; }
  #reportPotensiPage .mb-table td.mb-code,
  #reportPotensiPage .mb-table td.mb-name { color:#18181b !important; }
  #reportPotensiPage .mb-table td.mb-code { font-size:inherit; font-weight:800; }
  #reportPotensiPage .mb-table tbody tr:hover td { background:#fafafa; }
  #reportPotensiPage .mb-table .mb-total-row:hover td { background:#f4f4f5; }
  #reportPotensiPage .mb-potensi-metric--blue .mb-potensi-metric__value,
  #reportPotensiPage .mb-potensi-metric--green .mb-potensi-metric__value,
  #reportPotensiPage .mb-potensi-metric--amber .mb-potensi-metric__value,
  #reportPotensiPage .mb-potensi-metric--violet .mb-potensi-metric__value { color:#334155; }
  #reportPotensiPage .mb-potensi-metric--red .mb-potensi-metric__value { color:#dc2626; }
  #reportPotensiPage .mb-sort:hover,
  #reportPotensiPage .mb-sort-icon.is-active { color:#52525b; }
  #reportPotensiPage .mb-potensi-mobile-code { color:#71717a; }
  #reportPotensiHeaderFilters .report-potensi-area-combobox { position:relative; min-width:0; }
  #reportPotensiHeaderFilters .report-potensi-area-combobox[hidden] { display:none !important; }
  #reportPotensiHeaderFilters .report-potensi-area-combobox__options { position:absolute; top:calc(100% + 4px); left:0; right:0; z-index:160; max-height:220px; overflow:auto; padding:4px; border:1px solid #e4e4e7; border-radius:6px; background:#fff; box-shadow:0 8px 18px rgba(24,24,27,.12); }
  #reportPotensiHeaderFilters .report-potensi-area-combobox__option { display:block; width:100%; padding:7px 8px; border:0; border-radius:4px; background:transparent; color:#27272a; font:inherit; font-size:12px; text-align:left; cursor:pointer; }
  #reportPotensiHeaderFilters .report-potensi-area-combobox__option:hover,
  #reportPotensiHeaderFilters .report-potensi-area-combobox__option:focus-visible,
  #reportPotensiHeaderFilters .report-potensi-area-combobox__option[aria-selected="true"] { background:#f4f4f5; outline-color:#64748b; }
  #reportPotensiHeaderFilters .report-potensi-area-combobox__empty { padding:8px; color:#71717a; font-size:11px; }
  #reportPotensiHeaderFilters .report-potensi-export-message { display:block; margin-top:8px; color:#b91c1c; font-size:11px; }
  #reportPotensiHeaderFilters .report-potensi-export-message[hidden] { display:none; }
  #reportPotensiInfo .mb-npl-brief__priority,
  #reportPotensiInfo .mb-npl-brief__priority--blue,
  #reportPotensiInfo .mb-npl-brief__priority--violet,
  #reportPotensiInfo .mb-npl-brief__priority--red { --mb-priority:#a1a1aa; border-left-color:#d4d4d8; }
  #reportPotensiInfo .mb-npl-brief__priority b { background:#f4f4f5; color:#52525b; }
  #reportPotensiInfo .mb-npl-brief__alert,
  #reportPotensiInfo .mb-info-warning { border-color:#e4e4e7; background:#fafafa; color:#52525b; }
  #reportPotensiInfo .mb-npl-brief__alert strong,
  #reportPotensiInfo .mb-info-warning span { color:#18181b; }
  #reportPotensiInfo .mb-npl-brief__priority { border-color:#e4e4e7; background:#fff; }
  #reportPotensiDetail .mb-detail-card__name { font-size:14px; }
  #reportPotensiDetail .mb-detail-card__meta { font-size:11px; }
  #reportPotensiDetail .mb-detail-card__address span,
  #reportPotensiDetail .mb-detail-card__metric span,
  #reportPotensiDetail .mb-detail-card__note span { font-size:10px; }
  #reportPotensiDetail .mb-detail-card__address strong,
  #reportPotensiDetail .mb-detail-card__metric strong,
  #reportPotensiDetail .mb-detail-card__note strong { font-size:12px; }
  #reportPotensiDetail .mb-detail-mini thead th { background:#f4f4f5; color:#52525b; border-color:#d4d4d8; }
  #reportPotensiDetail .mb-detail-mini .mb-total-row td { background:#f4f4f5; color:#18181b; border-color:#d4d4d8; }
  #reportPotensiDetail .mb-detail-mini tbody tr:hover td { background:#fafafa; }
  #reportPotensiDetail .mb-summary-card,
  #reportPotensiDetail .mb-summary-card--blue,
  #reportPotensiDetail .mb-summary-card--green,
  #reportPotensiDetail .mb-summary-card--amber { border-color:#e4e4e7; background:#fafafa; }
  #reportPotensiDetail .mb-summary-card__value,
  #reportPotensiDetail .mb-summary-card--blue .mb-summary-card__value,
  #reportPotensiDetail .mb-summary-card--green .mb-summary-card__value,
  #reportPotensiDetail .mb-summary-card--amber .mb-summary-card__value { color:#27272a; }
  #reportPotensiDetail .mb-positive { color:#334155 !important; }
  #reportPotensiDetail .mb-pill--success,
  #reportPotensiDetail .mb-pill--amber,
  #reportPotensiDetail .mb-pill--neutral { border-color:#e4e4e7; background:#f4f4f5; color:#52525b; }
  #reportPotensiDetail .mb-pill--danger { border-color:#fecaca; background:#fef2f2; color:#dc2626; }
  #reportPotensiDetail .mb-detail-footer-icon { border:1px solid #d4d4d8; background:#fff; color:#52525b; }
  #reportPotensiDetail .mb-detail-footer-icon:hover { border-color:#a1a1aa; background:#f4f4f5; color:#18181b; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage { --potensi-surface:#111318; --potensi-border:#30343b; --potensi-text:#f4f4f5; --potensi-muted:#a1a1aa; background:#09090b; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .mb-report-card--grow,
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .mb-table-wrap { border-color:#30343b; background:#111318; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .mb-report-toolbar { border-bottom-color:#3f3f46; background:#111318; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .report-potensi__title-text { color:#f4f4f5; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .report-potensi__subtitle { color:#a1a1aa; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .report-potensi__info { color:#a1a1aa; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .report-potensi__search-toggle,
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .report-potensi__search-close { color:#a1a1aa; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .report-potensi__search-toggle:hover,
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .report-potensi__search-close:hover { background:transparent; color:#f4f4f5; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .report-potensi__filter-toggle { border-color:#3f3f46; background:#111318; color:#d4d4d8; box-shadow:none; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .report-potensi__filter-toggle:hover,
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .report-potensi__filter-toggle.is-active { border-color:#71717a; background:#27272a; color:#f4f4f5; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .mb-table thead th,
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .mb-table thead .mb-sticky-left,
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .mb-table thead .mb-sticky-left-2,
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .mb-table .mb-group { background:#18181b; color:#d4d4d8; box-shadow:0 1px 0 #3f3f46; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .mb-table .mb-group { border-top-color:#52525b; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .mb-table .mb-total-row td,
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .mb-table .mb-total-row td.mb-sticky-left,
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .mb-table .mb-total-row td.mb-sticky-left-2 { background:#202024; color:#f4f4f5; border-color:#3f3f46; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .mb-table .mb-sticky-left,
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .mb-table .mb-sticky-left-2 { background:#111318; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .mb-sort:hover,
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .mb-sort-icon.is-active { color:#a1a1aa; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .mb-table .mb-sticky-left-2::after { background:#3f3f46; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .mb-table td.mb-code,
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .mb-table td.mb-name { color:#f4f4f5 !important; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .mb-table tbody tr:hover td { background:#18181b; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .mb-table .mb-total-row:hover td { background:#202024; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .mb-potensi-metric--blue .mb-potensi-metric__value,
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .mb-potensi-metric--green .mb-potensi-metric__value,
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .mb-potensi-metric--amber .mb-potensi-metric__value,
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .mb-potensi-metric--violet .mb-potensi-metric__value { color:#e4e4e7; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .mb-potensi-metric--red .mb-potensi-metric__value { color:#f87171; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .mb-table-wrap { scrollbar-color:#52525b #18181b; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .mb-table-wrap::-webkit-scrollbar-track { background:#18181b; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiPage .mb-table-wrap::-webkit-scrollbar-thumb { border-color:#18181b; background:#52525b; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiHeaderFilters { border-color:#3f3f46; background:#111318; box-shadow:0 8px 18px rgba(0,0,0,.35); }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiHeaderFilters .mb-field-label { color:#d4d4d8; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiHeaderFilters .mb-field-control { border-color:#52525b; background:#111318; color:#f4f4f5; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiHeaderFilters .mb-header-actions { border-top-color:#3f3f46; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiHeaderFilters .mb-icon-button { border-color:#52525b; background:#111318; color:#d4d4d8; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiHeaderFilters .mb-icon-button:hover { border-color:#71717a; background:#27272a; color:#fff; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiHeaderFilters .report-potensi-apply { border-color:#d4d4d8; background:#e4e4e7; color:#18181b; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiHeaderFilters .report-potensi-apply:hover { background:#fff; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiHeaderFilters .report-potensi-area-combobox__options { border-color:#3f3f46; background:#18181b; box-shadow:0 8px 18px rgba(0,0,0,.35); }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiHeaderFilters .report-potensi-area-combobox__option { color:#e4e4e7; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiHeaderFilters .report-potensi-area-combobox__option:hover,
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiHeaderFilters .report-potensi-area-combobox__option[aria-selected="true"] { background:#27272a; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiHeaderFilters .report-potensi-export-message { color:#fca5a5; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiInfo .mb-npl-brief__priority,
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiInfo .mb-npl-brief__priority--blue,
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiInfo .mb-npl-brief__priority--violet,
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiInfo .mb-npl-brief__priority--red { --mb-priority:#71717a; border-color:#3f3f46; border-left-color:#52525b; background:#18181b; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiInfo .mb-npl-brief__alert,
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiInfo .mb-info-warning { border-color:#3f3f46; background:#18181b; color:#d4d4d8; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiInfo .mb-npl-brief__alert strong,
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiInfo .mb-info-warning span { color:#f4f4f5; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiInfo .mb-npl-brief__priority b { background:#27272a; color:#d4d4d8; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiDetail .mb-summary-card,
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiDetail .mb-summary-card--blue,
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiDetail .mb-summary-card--green,
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiDetail .mb-summary-card--amber { border-color:#3f3f46; background:#18181b; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiDetail .mb-summary-card__value,
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiDetail .mb-summary-card--blue .mb-summary-card__value,
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiDetail .mb-summary-card--green .mb-summary-card__value,
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiDetail .mb-summary-card--amber .mb-summary-card__value { color:#f4f4f5; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiDetail .mb-positive { color:#e4e4e7 !important; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiDetail .mb-pill--success,
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiDetail .mb-pill--amber,
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiDetail .mb-pill--neutral { border-color:#3f3f46; background:#27272a; color:#d4d4d8; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiDetail .mb-pill--danger { border-color:#7f1d1d; background:#2a1018; color:#fca5a5; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiDetail .mb-detail-mini thead th { background:#18181b; color:#d4d4d8; border-color:#3f3f46; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiDetail .mb-detail-mini tbody td { background:#111318; color:#e4e4e7; border-color:#30343b; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiDetail .mb-detail-mini tbody tr:hover td { background:#18181b; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiDetail .mb-detail-mini .mb-total-row td { background:#202024; color:#f4f4f5; border-color:#3f3f46; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiDetail .mb-detail-footer-icon { border-color:#52525b; background:#18181b; color:#d4d4d8; }
  :is(.mb-theme-dark, :root[data-monbis-theme="dark"]) #reportPotensiDetail .mb-detail-footer-icon:hover { border-color:#71717a; background:#27272a; color:#fff; }
  @media (max-width:1023px) {
    #reportPotensiPage .mb-report-toolbar__tools.has-search-open { grid-template-columns:minmax(132px,1fr) 34px; }
    #reportPotensiPage .mb-table { width:max-content; min-width:760px; }
  }
  @media (max-width:767px) {
    #reportPotensiPage { padding-top:8px !important; }
    #reportPotensiPage .mb-report-toolbar { display:grid; grid-template-columns:minmax(74px,1fr) auto; align-items:center; gap:6px; padding:6px 8px; }
    #reportPotensiPage .mb-report-toolbar__title { font-size:10.5px; }
    #reportPotensiPage .report-potensi__title-text { font-size:10.5px; }
    #reportPotensiPage .report-potensi__title-line { gap:4px; }
    #reportPotensiPage .report-potensi__subtitle { font-size:7.3px; line-height:1.15; }
    #reportPotensiPage .mb-report-toolbar__tools { display:grid; grid-template-columns:29px 29px; gap:4px; }
    #reportPotensiPage .mb-report-toolbar__tools.has-search-open { grid-template-columns:minmax(108px,1fr) 29px; }
    #reportPotensiPage .report-potensi__search-toggle,
    #reportPotensiPage .report-potensi__search-close,
    #reportPotensiPage .report-potensi__filter-toggle { width:29px; height:29px; flex-basis:29px; border-radius:7px; }
    #reportPotensiPage .report-potensi__search-toggle svg,
    #reportPotensiPage .report-potensi__search-close svg,
    #reportPotensiPage .report-potensi__filter-toggle svg { width:15px; height:15px; }
    #reportPotensiPage .report-potensi__search-control .mb-search { min-width:0; }
    #reportPotensiPage .report-potensi__search-control .mb-search svg { left:8px; width:12px; height:12px; }
    #reportPotensiPage .report-potensi__search-control .mb-field-control { height:29px; padding-left:24px; padding-right:5px; font-size:8px; }
    #reportPotensiPage .mb-table { min-width:590px; }
    #reportPotensiPage .mb-table col:nth-child(1) { width:38px !important; }
    #reportPotensiPage .mb-table col:nth-child(2) { width:100px !important; }
    #reportPotensiPage .mb-table col:nth-child(n+3) { width:90px !important; }
    #reportPotensiPage .mb-table th,
    #reportPotensiPage .mb-table td { padding:3px 3px; }
    #reportPotensiPage .mb-table tbody td.mb-name { padding-left:7px; }
    #reportPotensiHeaderFilters { width:calc(100vw - 16px); max-height:calc(100dvh - 24px); padding:10px; }
    #reportPotensiHeaderFilters .mb-filter-row { grid-template-columns:repeat(2,minmax(0,1fr)); gap:8px; }
    #reportPotensiHeaderFilters .mb-field-control { height:40px; }
    #reportPotensiHeaderFilters .mb-header-actions button { min-height:40px; }
  }
</style>
<?php

$potensiHead = mb_build_grouped_thead([
    ['label'=>'Kode','class'=>'mb-code-col mb-sticky-left','sort'=>'kode','attrs'=>['style'=>'width:44px']],
    ['label'=>'Kantor','class'=>'mb-sticky-left-2 mb-text-left','sort'=>'kantor','attrs'=>['id'=>'reportPotensiNameHead','style'=>'--mb-sticky-1:44px;width:136px']],
    ['label'=>'Total Potensi NPL','class'=>'mb-group mb-group--blue','sort'=>'total_baki'],
    ['label'=>'Aman / Lunas','class'=>'mb-group mb-group--green','sort'=>'baki_aman'],
    ['label'=>'Jatuh Tempo','class'=>'mb-group mb-group--amber','sort'=>'baki_jt'],
    ['label'=>'Flow (KL/D/M)','class'=>'mb-group mb-group--red','sort'=>'baki_flow'],
    ['label'=>'Masih Potensi','class'=>'mb-group mb-group--violet','sort'=>'baki_potensi'],
]);

mb_render_report_page([
    'id'=>'reportPotensiPage',
    'class'=>'mb-report-potensi',
    'header'=>[
        'id'=>'reportPotensiHeader',
        'hidden'=>true,
        'title'=>'Potensi NPL',
        'subtitle'=>'Monitoring kandidat NPL, status penyelamatan, dan komitmen pembayaran.',
        'icon'=>mb_svg('warning'),
        'info_modal_id'=>'reportPotensiInfo',
        'filter_panel_id'=>'reportPotensiHeaderFilters',
        'filter_toggle_id'=>'reportPotensiFilterToggle',
        'filters'=>[
            ['id'=>'reportPotensiClosing','label'=>'Closing (M-1)','type'=>'date','width'=>'126px','attrs'=>['onclick'=>'this.showPicker && this.showPicker()']],
            ['id'=>'reportPotensiActual','label'=>'Actual (Harian)','type'=>'date','width'=>'126px','attrs'=>['onclick'=>'this.showPicker && this.showPicker()']],
            ['id'=>'reportPotensiNominal','label'=>'Basis Nominal','type'=>'select','width'=>'140px','value'=>'baki_debet','options'=>['baki_debet'=>'Baki Debet','saldo_bank'=>'Saldo Bank']],
            ['id'=>'reportPotensiArea','label'=>'Kantor','type'=>'select','field_class'=>'report-potensi-area-field','options'=>['ALL'=>'Konsolidasi']],
        ],
        'actions'=>$potensiFilterActions,
    ],
    'toolbar'=>[
        'title'=>'Potensi NPL',
        'title_id'=>'reportPotensiToolbarTitle',
        'search'=>['id'=>'reportPotensiSearch','placeholder'=>'Cari kode / kantor...'],
        'actions'=>[],
        'after_html'=>'<span id="reportPotensiExportMessage" class="report-potensi-export-message" role="status" aria-live="polite" hidden></span>',
    ],
    'table'=>[
        'wrapper_id'=>'reportPotensiTableWrap',
        'table_id'=>'reportPotensiTable',
        'loading_id'=>'reportPotensiLoading',
        'loading_text'=>'Memuat data potensi NPL...',
        'class'=>'mb-potensi-table mb-table--grouped-head',
        'colgroup_html'=>'<col style="width:44px"><col style="width:136px"><col style="width:116px"><col style="width:116px"><col style="width:116px"><col style="width:116px"><col style="width:116px">',
        'thead_html'=>$potensiHead,
        'tbody_ids'=>['reportPotensiTotal','reportPotensiBody'],
    ],
]);

mb_render_info_modal([
    'id'=>'reportPotensiInfo',
    'title'=>'Panduan Potensi NPL',
    'subtitle'=>'Kamus status dan cara membaca proyeksi NPL.',
    'body_html'=>'
      <div class="mb-npl-brief">
        <div class="mb-npl-brief__alert">
          <strong>Potensi NPL adalah rekening Lancar/DPK pada closing yang perlu dipantau sampai posisi actual.</strong>
          <span>Klik angka NOA untuk membuka rekening pembentuk setiap kelompok.</span>
        </div>
        <div class="mb-npl-brief__section">
          <div class="mb-npl-brief__section-title">Cara Membaca Potensi NPL</div>
          <div class="mb-npl-brief__priority-grid">
            <div class="mb-npl-brief__priority mb-npl-brief__priority--blue"><b>1</b><div><strong>Total Potensi</strong><span>Seluruh kandidat yang dipantau dari closing sampai actual.</span></div></div>
            <div class="mb-npl-brief__priority mb-npl-brief__priority--red"><b>2</b><div><strong>Flow dan Jatuh Tempo</strong><span>Prioritaskan rekening yang sudah masuk KL/D/M atau segera jatuh tempo.</span></div></div>
            <div class="mb-npl-brief__priority mb-npl-brief__priority--violet"><b>3</b><div><strong>Masih Potensi</strong><span>Lengkapi komitmen, tanggal janji, nominal, dan alasan untuk proyeksi penyelamatan.</span></div></div>
          </div>
        </div>
        <div class="mb-info-warning"><span>Catatan:</span><div>Aman/Lunas mencakup rekening yang tetap aman, membaik, backflow, atau sudah lunas sesuai hasil backend.</div></div>
      </div>'
]);

mb_render_detail_modal([
    'id'=>'reportPotensiDetail',
    'title'=>'Detail Potensi NPL',
    'subtitle'=>'Daftar rekening kandidat NPL',
    'size'=>'xl',
    'mobile_body_id'=>'reportPotensiDetailMobile',
    'search_near_close'=>true,
    'collapsible_filters'=>true,
    'toolbar_id'=>'reportPotensiDetailFilters',
    'search'=>['id'=>'reportPotensiDetailSearch','placeholder'=>'Cari detail...'],
    'filters'=>[
        ['id'=>'reportPotensiDetailStatus','label'=>'Status','type'=>'select','width'=>'145px','options'=>[
            'ALL'=>'Semua Status','AMAN'=>'Aman / Lunas','JATUH TEMPO'=>'Jatuh Tempo','FLOW KOLEK'=>'Flow Kolek','MASIH POTENSI'=>'Masih Potensi',
        ]],
        ['id'=>'reportPotensiDetailCommitment','label'=>'Komitmen','type'=>'select','width'=>'135px','options'=>[
            'ALL'=>'Semua Komitmen','SUDAH'=>'Sudah Komitmen','BELUM'=>'Belum Komitmen',
        ]],
        ['id'=>'reportPotensiDetailKankas','label'=>'Kankas','type'=>'select','width'=>'145px','options'=>[''=>'Semua Kankas']],
        ['id'=>'reportPotensiDetailAo','label'=>'AO','type'=>'select','width'=>'145px','options'=>[''=>'Semua AO']],
    ],
]);
?>

<script>
(() => {
  'use strict';
  const API_NPL='./api/npl/', API_DATE='./api/date/', API_KODE='./api/kode/';
  const CAN_EXPORT_REKAP=<?= json_encode($canExportPotensiRekap) ?>,CAN_EXPORT_DETAIL=<?= json_encode($canExportPotensiDetail) ?>;
  const ICON_EDIT=<?= json_encode(mb_svg('edit'), JSON_UNESCAPED_SLASHES) ?>,ICON_DOWNLOAD=<?= json_encode(mb_svg('download'), JSON_UNESCAPED_SLASHES) ?>;
  const KORWIL=[['SEMARANG','Korwil Semarang'],['SOLO','Korwil Solo'],['BANYUMAS','Korwil Banyumas'],['PEKALONGAN','Korwil Pekalongan']];
  const el=id=>document.getElementById(id), ui=()=>window.MonbisUI||{}, num=v=>Number(v||0);
  const esc=v=>ui().escape?ui().escape(v):String(v??'');
  const fmt=v=>ui().fmt?ui().fmt(v):new Intl.NumberFormat('id-ID').format(num(v));
  const fmtDate=value=>{if(!value)return '-';const d=new Date(String(value).length===10?value+'T00:00:00':value);return Number.isNaN(d.getTime())?'-':String(d.getDate()).padStart(2,'0')+'/'+String(d.getMonth()+1).padStart(2,'0')+'/'+d.getFullYear()};
  const state={rows:[],total:null,kantor:[],userKode:'000',sort:{column:'kode',direction:'asc'},abort:null,filters:{applied:{closing:'',actual:'',nominal:'baki_debet',area:'ALL'},draft:{closing:'',actual:'',nominal:'baki_debet',area:'ALL'}},detail:[],detailSummary:null,detailPagination:null,detailComplete:false,detailVisibleRows:[],detailAbort:null,detailRequest:0,detailKode:'000',detailKorwil:'',detailKankas:'',detailStatus:'ALL',detailPage:1,detailSize:20};

  async function post(url,body,signal){const response=await fetch(url,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body||{}),signal});const text=await response.text();let json={};try{json=text?JSON.parse(text):{}}catch(error){throw new Error('Response API bukan JSON')};if(!response.ok||Number(json.status)!==200)throw new Error(json.message||('HTTP '+response.status));return json}
  function currentUserKode(){const user=window.getUser?.()||{};const raw=user.kode_kantor||user.kode||user.kode_cabang||'000';const kode=String(raw).padStart(3,'0');return kode==='099'?'000':kode}
  function readDevUser(){if(window.getUser?.())return window.getUser();for(const key of ['dpk_user','app_user','user']){try{const user=JSON.parse(localStorage.getItem(key)||'null');if(user)return user}catch(error){}}return null}
  function canAccessDev(user){const fields=[user?.job_position,user?.unit_kerja,user?.branch_name,user?.role].map(value=>String(value||'').toLowerCase());return fields.some(value=>value.includes('divisi operasional'))||fields.includes('dev')}
  async function ensureDevAccess(){for(let attempt=0;attempt<15;attempt++){const user=readDevUser();if(user){if(canAccessDev(user))return true;el('reportPotensiPage').innerHTML='<section class="mb-report-card mb-dev-denied"><strong>Akses khusus Divisi Operasional</strong><span>Report Potensi NPL component masih berada di menu Dev Report.</span></section>';return false}await new Promise(resolve=>setTimeout(resolve,200))}return true}
  const rowCode=row=>String(row?.kode_cabang||row?.kode_unit||'').padStart(state.userKode==='000'?3:6,'0');
  const rowName=row=>row?.nama_cabang||row?.nama_kantor||'-';
  async function loadDates(){try{const response=await fetch(API_DATE);const json=await response.json();el('reportPotensiClosing').value=json.data?.last_closing||'';el('reportPotensiActual').value=json.data?.last_created||''}catch(error){const today=new Date().toISOString().slice(0,10);el('reportPotensiClosing').value=today;el('reportPotensiActual').value=today}}
  async function loadKantor(){
    try{const json=await post(API_KODE,{type:'kode_kantor'});state.kantor=Array.isArray(json.data)?json.data:[]}catch(error){state.kantor=[]}
    const select=el('reportPotensiArea');
    if(state.userKode!=='000'){
      const found=state.kantor.find(x=>String(x.kode_kantor).padStart(3,'0')===state.userKode);
      select.innerHTML='<option value="'+state.userKode+'">'+state.userKode+' - '+esc(found?.nama_kantor||'Cabang')+'</option>';
      select.disabled=true;
      return;
    }
    let html='<option value="ALL">Konsolidasi</option>';
    KORWIL.forEach(item=>{html+='<option value="KOR-'+item[0]+'">'+item[1]+'</option>'});
    state.kantor.filter(x=>String(x.kode_kantor).padStart(3,'0')!=='000')
      .sort((a,b)=>String(a.kode_kantor).localeCompare(String(b.kode_kantor),'id-ID',{numeric:true}))
      .forEach(x=>{const kode=String(x.kode_kantor).padStart(3,'0');html+='<option value="'+kode+'">'+kode+' - '+esc(x.nama_kantor||'Cabang')+'</option>'});
    select.innerHTML=html;
    mountAreaCombobox();
  }

  function mountAreaCombobox(){
    const select=el('reportPotensiArea');
    if(!select||select.options.length<=10||select.disabled||el('reportPotensiAreaSearch'))return;
    const field=select.closest('.mb-field'),label=field?.querySelector('.mb-field-label');
    if(!field)return;
    if(label)label.id='reportPotensiAreaLabel';
    const wrapper=document.createElement('div');
    wrapper.className=field.className;
    wrapper.style.cssText=field.style.cssText;
    if(label)wrapper.append(label);
    select.hidden=true;
    select.tabIndex=-1;
    select.setAttribute('aria-hidden','true');
    wrapper.append(select);
    const combo=document.createElement('div');
    combo.id='reportPotensiAreaCombo';
    combo.className='report-potensi-area-combobox';
    combo.innerHTML='<input id="reportPotensiAreaSearch" class="mb-field-control" type="search" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="reportPotensiAreaOptions" placeholder="Cari kode atau kantor..." autocomplete="off"><div id="reportPotensiAreaOptions" class="report-potensi-area-combobox__options" role="listbox" aria-label="Hasil kantor" hidden></div>';
    wrapper.append(combo);
    field.replaceWith(wrapper);
    const search=el('reportPotensiAreaSearch'),list=el('reportPotensiAreaOptions');
    search.setAttribute('aria-labelledby','reportPotensiAreaLabel');
    const sync=()=>{search.value=select.selectedOptions[0]?.textContent?.trim()||'';search.setAttribute('aria-expanded','false');list.hidden=true;list.replaceChildren()};
    const render=()=>{
      const query=search.value.trim().toLocaleLowerCase();
      list.replaceChildren();
      if(!query){list.hidden=true;search.setAttribute('aria-expanded','false');return}
      const matches=Array.from(select.options).filter(option=>[option.value,option.textContent].some(value=>String(value||'').toLocaleLowerCase().includes(query))).slice(0,12);
      if(!matches.length){const empty=document.createElement('div');empty.className='report-potensi-area-combobox__empty';empty.textContent='Kantor tidak ditemukan.';list.append(empty)}
      matches.forEach((option,index)=>{
        const item=document.createElement('button');
        item.type='button';item.className='report-potensi-area-combobox__option';item.setAttribute('role','option');
        item.setAttribute('aria-selected',index===0?'true':'false');item.id='reportPotensiAreaOption'+index;item.dataset.value=option.value;item.textContent=option.textContent.trim();
        item.addEventListener('mousedown',event=>event.preventDefault());
        item.addEventListener('click',()=>{
          select.value=option.value;state.filters.draft.area=option.value;sync();
          select.dispatchEvent(new Event('change',{bubbles:true}));
        });
        list.append(item);
      });
      list.hidden=false;search.setAttribute('aria-expanded','true');
    };
    let active=-1;
    search.addEventListener('input',()=>{active=-1;render()});
    search.addEventListener('focus',()=>search.select());
    search.addEventListener('keydown',event=>{
      const options=Array.from(list.querySelectorAll('[role="option"]'));
      if(event.key==='ArrowDown'||event.key==='ArrowUp'){
        event.preventDefault();if(list.hidden)render();
        const next=event.key==='ArrowDown'?Math.min(active+1,options.length-1):Math.max(active-1,0);active=options.length?next:-1;
        options.forEach((option,index)=>option.setAttribute('aria-selected',index===active?'true':'false'));
        if(active>=0)search.setAttribute('aria-activedescendant',options[active].id);
      }else if(event.key==='Enter'&&!list.hidden&&options.length){
        event.preventDefault();const target=options[Math.max(active,0)];target.click();active=-1;
      }else if(event.key==='Escape'&&!list.hidden){
        event.preventDefault();event.stopPropagation();list.hidden=true;search.setAttribute('aria-expanded','false');active=-1;
      }
    });
    document.addEventListener('click',event=>{if(!combo.contains(event.target)){sync();active=-1}});
    sync();
  }

  function nominalBasisLabel(value){return value==='saldo_bank'?'Saldo Bank':'Baki Debet'}
  function applyNominalLabels(markup){const label=nominalBasisLabel(state.filters.applied.nominal);return String(markup).replaceAll('BD Closing',label+' Closing').replaceAll('BD Actual',label+' Actual').replaceAll('Total Baki','Total '+label).replaceAll('Baki Aman',label+' Aman').replaceAll('Baki JT',label+' JT').replaceAll('Baki Flow',label+' Flow').replaceAll('Baki Potensi',label+' Potensi')}
  function readFilterDraft(){return {closing:el('reportPotensiClosing').value,actual:el('reportPotensiActual').value,nominal:el('reportPotensiNominal')?.value==='saldo_bank'?'saldo_bank':'baki_debet',area:el('reportPotensiArea').value||'ALL'}}
  function areaFilterLabel(value){const select=el('reportPotensiArea'),option=Array.from(select?.options||[]).find(item=>item.value===value);return option?.textContent?.trim()||'Konsolidasi'}
  function updateFilterSummary(){
    const summary=el('reportPotensiFilterSummary');if(!summary)return;
    const filters=state.filters.applied;
    summary.textContent=['Closing '+fmtDate(filters.closing),'Actual '+fmtDate(filters.actual),nominalBasisLabel(filters.nominal),areaFilterLabel(filters.area).replace(/^\d{3}\s*[-–]\s*/, '')].filter(value=>value&&value!=='-').join(' · ');
  }
  function preparePotensiToolbar(){
    const header=el('reportPotensiHeader'),toolbarTitle=el('reportPotensiToolbarTitle');
    const titleText=header?.querySelector('.mb-page-header__title'),subtitle=header?.querySelector('.mb-page-header__subtitle'),info=header?.querySelector('.mb-info-button');
    const toolbarTools=toolbarTitle?.closest('.mb-report-toolbar')?.querySelector('.mb-report-toolbar__tools');
    const filterToggle=el('reportPotensiFilterToggle'),filterPanel=el('reportPotensiHeaderFilters');
    if(!header||!toolbarTitle||!titleText||!subtitle||!toolbarTools||!filterToggle||!filterPanel||toolbarTitle.dataset.prepared)return;
    titleText.id='reportPotensiToolbarTitleText';titleText.className='report-potensi__title-text';titleText.textContent=toolbarTitle.textContent.trim();
    subtitle.id='reportPotensiFilterSummary';subtitle.className='report-potensi__subtitle';subtitle.textContent='Memuat filter...';
    const titleLine=document.createElement('span');titleLine.className='report-potensi__title-line';titleLine.append(titleText);
    if(info){info.classList.add('report-potensi__info');titleLine.append(info)}
    toolbarTitle.replaceChildren(titleLine,subtitle);

    const searchInput=el('reportPotensiSearch'),searchLabel=searchInput?.closest('.mb-search');
    if(searchInput&&searchLabel){
      const searchControl=document.createElement('div');searchControl.className='report-potensi__search-control';
      const searchToggle=document.createElement('button');searchToggle.type='button';searchToggle.className='report-potensi__search-toggle';searchToggle.title='Buka pencarian';searchToggle.setAttribute('aria-controls','reportPotensiSearch');searchToggle.setAttribute('aria-label','Buka pencarian');searchToggle.setAttribute('aria-expanded','false');
      searchToggle.innerHTML='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.2 4.2"/></svg>';
      const searchClose=document.createElement('button');searchClose.type='button';searchClose.className='report-potensi__search-close';searchClose.title='Tutup pencarian';searchClose.setAttribute('aria-label','Tutup pencarian');searchClose.hidden=true;
      searchClose.innerHTML='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>';
      searchLabel.hidden=true;searchInput.setAttribute('aria-label',searchInput.placeholder||'Cari kode atau kantor');
      searchControl.append(searchToggle,searchLabel,searchClose);toolbarTools.insertBefore(searchControl,toolbarTools.firstChild);
      const setSearchOpen=open=>{searchControl.classList.toggle('is-open',open);toolbarTools.classList.toggle('has-search-open',open);searchLabel.hidden=!open;searchClose.hidden=!open;searchToggle.hidden=open;searchToggle.setAttribute('aria-expanded',String(open));if(open)searchInput.focus();else{searchInput.value='';render();searchToggle.focus()}};
      searchToggle.addEventListener('click',()=>setSearchOpen(true));searchClose.addEventListener('click',()=>setSearchOpen(false));
      searchInput.addEventListener('keydown',event=>{if(event.key==='Escape'){event.preventDefault();setSearchOpen(false)}});
    }
    filterToggle.classList.add('report-potensi__filter-toggle');filterToggle.hidden=false;filterToggle.removeAttribute('data-mb-filter-target');
    filterToggle.innerHTML='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 4h-7m-4 0H3m18 8h-9m-4 0H3m18 8h-5m-4 0H3"/><path d="M14 2v4M8 10v4M16 18v4"/></svg>';
    toolbarTools.append(filterToggle);
    if(filterPanel.parentElement!==document.body)document.body.append(filterPanel);
    header.remove();toolbarTitle.dataset.prepared='true';
  }
  function setHeaderFiltersOpen(open){
    const panel=el('reportPotensiHeaderFilters'),toggle=el('reportPotensiFilterToggle');if(!panel||!toggle)return;
    panel.classList.toggle('is-open',open);toggle.classList.toggle('is-active',open);toggle.setAttribute('aria-expanded',String(open));
    const label=open?'Tutup filter Potensi NPL':'Buka filter Potensi NPL';toggle.setAttribute('aria-label',label);toggle.title=label;
    if(!open)return;
    const anchor=toggle.getBoundingClientRect(),margin=8,width=Math.min(panel.offsetWidth,window.innerWidth-margin*2);
    const left=Math.max(margin,Math.min(anchor.right-width,window.innerWidth-width-margin));
    const below=anchor.bottom+8,top=below+panel.offsetHeight<=window.innerHeight-margin?below:Math.max(margin,anchor.top-panel.offsetHeight-8);
    Object.assign(panel.style,{left:left+'px',right:'auto',top:top+'px'});
  }
  function closeHeaderFilters(){setHeaderFiltersOpen(false)}
  function bindHeaderFilters(){
    const panel=el('reportPotensiHeaderFilters'),toggle=el('reportPotensiFilterToggle');
    toggle?.setAttribute('aria-controls','reportPotensiHeaderFilters');
    toggle?.setAttribute('aria-label','Buka filter Potensi NPL');
    toggle?.addEventListener('click',event=>{event.preventDefault();event.stopPropagation();setHeaderFiltersOpen(!panel?.classList.contains('is-open'))});
    const exportMessage=el('reportPotensiExportMessage');if(panel&&exportMessage)panel.append(exportMessage);
    ['reportPotensiClosing','reportPotensiActual','reportPotensiNominal','reportPotensiArea'].forEach(id=>el(id)?.addEventListener('change',()=>{state.filters.draft=readFilterDraft()}));
    document.addEventListener('click',event=>{
      if(!panel?.classList.contains('is-open'))return;
      if(panel.contains(event.target)||toggle?.contains(event.target))return;
      closeHeaderFilters();
    });
    document.addEventListener('keydown',event=>{
      if(event.key!=='Escape'||!panel?.classList.contains('is-open'))return;
      if(el('reportPotensiDetail')?.classList.contains('is-open')||el('reportPotensiInfo')?.classList.contains('is-open'))return;
      closeHeaderFilters();toggle?.focus();
    });
    el('reportPotensiApplyFilter')?.addEventListener('click',async event=>{
      const button=event.currentTarget;button.disabled=true;button.setAttribute('aria-busy','true');
      state.filters.applied=readFilterDraft();state.filters.draft={...state.filters.applied};
      updateFilterSummary();closeHeaderFilters();
      try{await loadRekap()}finally{button.disabled=false;button.removeAttribute('aria-busy')}
    });
  }

  function sortValue(row,column){if(column==='kode')return rowCode(row);if(column==='kantor')return rowName(row);return row?.[column]}
  function visibleRows(){const query=String(el('reportPotensiSearch')?.value||'').trim().toLowerCase();const direction=state.sort.direction==='asc'?1:-1;return state.rows.filter(row=>!query||(rowCode(row)+' '+rowName(row)).toLowerCase().includes(query)).sort((a,b)=>{const av=sortValue(a,state.sort.column),bv=sortValue(b,state.sort.column);return ['kode','kantor'].includes(state.sort.column)?String(av||'').localeCompare(String(bv||''),'id-ID',{numeric:true})*direction:(num(av)-num(bv))*direction})}
  function updateSortIcons(){document.querySelectorAll('#reportPotensiTable .mb-sort').forEach(th=>{const icon=th.querySelector('.mb-sort-icon'),active=th.dataset.sort===state.sort.column;if(icon){icon.classList.toggle('is-active',active);icon.classList.toggle('is-desc',active&&state.sort.direction==='desc')}})}
  function bindSort(){document.querySelectorAll('#reportPotensiTable .mb-sort').forEach(th=>th.addEventListener('click',()=>{const column=th.dataset.sort;state.sort.direction=state.sort.column===column&&state.sort.direction==='asc'?'desc':'asc';state.sort.column=column;render()}));updateSortIcons()}
  function noaButton(value,status,kode,tone,korwil=''){const n=num(value);if(n<=0)return '<span class="mb-muted">0</span>';return '<button type="button" class="mb-potensi-noa mb-'+tone+'" data-status="'+esc(status)+'" data-kode="'+esc(kode)+'" data-korwil="'+esc(korwil)+'">'+fmt(n)+'</button>'}
  function potensiMetric(nominal,noa,status,kode,tone,korwil=''){const n=num(noa),content='<span class="mb-potensi-metric__value">'+(num(nominal)>0?fmt(nominal):'-')+'</span><span class="mb-subvalue">'+fmt(n)+' NOA</span>';return n>0?'<button type="button" class="mb-potensi-metric mb-potensi-metric--'+tone+'" data-status="'+esc(status)+'" data-kode="'+esc(kode)+'" data-korwil="'+esc(korwil)+'">'+content+'</button>':'<span class="mb-potensi-metric mb-potensi-metric--'+tone+'">'+content+'</span>'}
  function rowHtml(row,isTotal=false){const kode=isTotal?'ALL':rowCode(row),area=state.filters.applied.area||'ALL',isKorwil=isTotal&&area.startsWith('KOR-'),detailKorwil=isKorwil?area.slice(4):'',detailKode=isTotal?(area==='ALL'||isKorwil?'000':area):kode,name=isTotal?'GRAND TOTAL':rowName(row);return '<tr class="'+(isTotal?'mb-total-row':'')+'"><td class="mb-code-col mb-sticky-left mb-code">'+kode+'</td><td class="mb-sticky-left-2 mb-name" style="--mb-sticky-1:44px" title="'+esc(name)+'">'+esc(name)+'<span class="mb-potensi-mobile-code">'+kode+'</span></td><td class="mb-num">'+potensiMetric(row.total_baki,row.total_noa,'ALL',detailKode,'blue',detailKorwil)+'</td><td class="mb-num">'+potensiMetric(row.baki_aman,row.noa_aman,'AMAN',detailKode,'green',detailKorwil)+'</td><td class="mb-num">'+potensiMetric(row.baki_jt,row.noa_jt,'JATUH TEMPO',detailKode,'amber',detailKorwil)+'</td><td class="mb-num">'+potensiMetric(row.baki_flow,row.noa_flow,'FLOW KOLEK',detailKode,'red',detailKorwil)+'</td><td class="mb-num">'+potensiMetric(row.baki_potensi,row.noa_potensi,'MASIH POTENSI',detailKode,'violet',detailKorwil)+'</td></tr>'}
  function render(){el('reportPotensiTotal').innerHTML=state.total?rowHtml(state.total,true):'';const rows=visibleRows();el('reportPotensiBody').innerHTML=rows.length?rows.map(row=>rowHtml(row)).join(''):'<tr><td colspan="7" class="mb-empty">Data tidak ditemukan.</td></tr>';updateSortIcons()}

  async function loadRekap(){
    if(state.abort)state.abort.abort();
    const controller=new AbortController();state.abort=controller;ui().showLoading('reportPotensiLoading',true);
    try{
      const area=state.filters.applied.area||'ALL',isKorwil=area.startsWith('KOR-');
      const json=await post(API_NPL,{type:'Potensi NPL',closing_date:state.filters.applied.closing,harian_date:state.filters.applied.actual,hitung_berdasarkan:state.filters.applied.nominal,kode_kantor:area==='ALL'||isKorwil?'':area,korwil:isKorwil?area.slice(4):''},controller.signal);
      state.rows=Array.isArray(json.data?.data)?json.data.data:[];state.total=json.data?.grand_total||null;
      el('reportPotensiNameHead').firstChild.textContent=area!=='ALL'&&!isKorwil?'Kankas ':'Kantor ';render();
      requestAnimationFrame(()=>{const wrap=el('reportPotensiTableWrap');if(wrap)wrap.scrollLeft=0});
    }catch(error){
      if(error.name!=='AbortError'){
        console.error(error);state.rows=[];state.total=null;el('reportPotensiTotal').innerHTML='';
        el('reportPotensiBody').innerHTML='<tr><td colspan="7" class="mb-empty mb-negative">Gagal memuat data potensi NPL.</td></tr>';
      }
    }finally{if(state.abort===controller)ui().showLoading('reportPotensiLoading',false)}
  }

  function normalizeStatus(row){const raw=String(row?.status_potensi||row?.status||'').trim().toUpperCase().replace(/[_-]+/g,' ');if(raw.includes('LUNAS')||raw.includes('AMAN')||raw.includes('BACKFLOW')||num(row?.baki_debet_harian)<=0)return 'AMAN';if(raw.includes('FLOW')||raw.includes('NPL'))return 'FLOW KOLEK';if(raw.includes('JATUH TEMPO')||raw==='JT')return 'JATUH TEMPO';return 'MASIH POTENSI'}
  function statusLabel(row){const kind=normalizeStatus(row);return kind==='AMAN'?'Aman / Lunas':kind==='FLOW KOLEK'?'Flow Kolek':kind==='JATUH TEMPO'?'Jatuh Tempo':'Masih Potensi'}
  function statusBadge(row){const kind=normalizeStatus(row),tone=kind==='AMAN'?'success':kind==='FLOW KOLEK'?'danger':kind==='JATUH TEMPO'?'amber':'neutral';return '<span class="mb-pill mb-pill--'+tone+'">'+statusLabel(row)+'</span>'}
  function commitment(row){return {text:row?.komitmen||row?.komitmen_dpd||'',date:row?.tgl_pembayaran||row?.tgl_janji_bayar||'',nominal:num(row?.nominal??row?.nominal_janji_bayar),reason:row?.alasan||row?.alasan_keterlambatan||''}}
  function hasCommitment(row){const c=commitment(row);return !!(String(c.text).trim()||String(c.date).trim()||c.nominal>0)}
  function filteredDetail(){const query=String(el('reportPotensiDetailSearch')?.value||'').trim().toLowerCase(),status=el('reportPotensiDetailStatus').value,commit=el('reportPotensiDetailCommitment').value;return state.detail.filter(row=>{const c=commitment(row),has=hasCommitment(row),haystack=(String(row.no_rekening||'')+' '+String(row.nama_nasabah||'')+' '+String(row.nama_ao||'')+' '+String(row.alamat||'')+' '+c.text+' '+c.reason).toLowerCase();return(status==='ALL'||normalizeStatus(row)===status)&&(commit==='ALL'||(commit==='SUDAH'?has:!has))&&(!query||haystack.includes(query))})}
  function detailSummary(rows){const safe=rows.filter(row=>normalizeStatus(row)==='AMAN').length,committed=rows.filter(hasCommitment).length,promise=rows.reduce((sum,row)=>sum+commitment(row).nominal,0);el('reportPotensiDetailSummary').classList.remove('is-hidden');el('reportPotensiDetailSummary').innerHTML='<div class="mb-summary-card mb-summary-card--blue"><div class="mb-summary-card__label">Data Terfilter</div><div class="mb-summary-card__value">'+fmt(rows.length)+'</div></div><div class="mb-summary-card mb-summary-card--green"><div class="mb-summary-card__label">Aman / Lunas</div><div class="mb-summary-card__value">'+fmt(safe)+'</div></div><div class="mb-summary-card mb-summary-card--amber"><div class="mb-summary-card__label">Sudah Komitmen</div><div class="mb-summary-card__value">'+fmt(committed)+'</div></div><div class="mb-summary-card"><div class="mb-summary-card__label">Nominal Janji</div><div class="mb-summary-card__value">Rp '+fmt(promise)+'</div></div>'}
  function renderDetailFooter(total,pages){const footer=el('reportPotensiDetailFooter');if(!total){footer.classList.add('is-hidden');footer.innerHTML='';return}footer.classList.remove('is-hidden');const from=(state.detailPage-1)*state.detailSize+1,to=Math.min(total,state.detailPage*state.detailSize);footer.innerHTML='<div class="mb-detail-page-info">Data '+fmt(from)+' - '+fmt(to)+' dari '+fmt(total)+'</div><div class="mb-detail-page-actions"><span class="mb-detail-footer-actions"><button type="button" class="mb-detail-footer-icon mb-detail-footer-icon--edit" id="reportPotensiDetailUpdate" title="Edit komitmen" aria-label="Edit komitmen">'+ICON_EDIT+'</button><button type="button" class="mb-detail-footer-icon mb-detail-footer-icon--export" id="reportPotensiDetailExport" title="Export detail" aria-label="Export detail">'+ICON_DOWNLOAD+'</button></span><span class="mb-detail-pagination"><button type="button" class="mb-detail-page-btn" id="reportPotensiPrev" '+(state.detailPage<=1?'disabled':'')+'>&lsaquo; Prev</button><span class="mb-detail-page-status">Hal '+state.detailPage+' / '+pages+'</span><button type="button" class="mb-detail-page-btn" id="reportPotensiNext" '+(state.detailPage>=pages?'disabled':'')+'>Next &rsaquo;</button></span></div>';el('reportPotensiDetailUpdate')?.addEventListener('click',gotoUpdate);el('reportPotensiDetailExport')?.addEventListener('click',()=>exportRows(filteredDetail(),true));el('reportPotensiPrev')?.addEventListener('click',()=>{state.detailPage--;renderDetail()});el('reportPotensiNext')?.addEventListener('click',()=>{state.detailPage++;renderDetail()})}
  function reportPotensiSavingsState(row){
    const totung=Number(row.tunggakan_pokok||0)+Number(row.tunggakan_bunga||0);
    const hasBalance=row.saldo_akhir!==null&&row.saldo_akhir!==undefined&&row.saldo_akhir!=='';
    const saldoAkhir=hasBalance?Number(row.saldo_akhir):null;
    const status=saldoAkhir===null||!Number.isFinite(saldoAkhir)?'Saldo tidak tersedia':saldoAkhir>=totung?'Saldo cukup':'Saldo kurang';
    const due=String(row.jt_harian||row.tgl_jatuh_tempo||'').slice(0,10),actual=String(el('reportPotensiActual')?.value||'').slice(0,10),match=due.match(/^\d{4}-\d{2}-(\d{2})$/);
    let mapped='';
    if(match&&/^\d{4}-\d{2}-\d{2}$/.test(actual)){const [year,month]=actual.split('-').map(Number),day=Math.min(Number(match[1]),new Date(Date.UTC(year,month,0)).getUTCDate());mapped=year+'-'+String(month).padStart(2,'0')+'-'+String(day).padStart(2,'0')}
    const dueStatus=!mapped?'Tanggal angsuran tidak tersedia':mapped<=actual?'Sudah jatuh tempo angsuran':'Belum jatuh tempo angsuran';
    return {totung,saldoAkhir,status,dueStatus};
  }  function renderDetailMobile(rows){const mobile=el('reportPotensiDetailMobile');if(!mobile)return;if(!rows.length){mobile.innerHTML='<div class="mb-empty">Data tidak ditemukan pada filter ini.</div>';return}mobile.innerHTML=rows.map(row=>{const c=commitment(row),has=hasCommitment(row),savings=reportPotensiSavingsState(row);return '<article class="mb-detail-card"><div class="mb-detail-card__head"><div class="mb-detail-card__identity"><div class="mb-detail-card__name">'+esc(row.nama_nasabah||'-')+'</div><div class="mb-detail-card__meta">'+esc(row.no_rekening||'-')+' · '+esc(row.nama_ao||'-')+'</div></div>'+statusBadge(row)+'</div><div class="mb-detail-card__metrics"><div class="mb-detail-card__metric"><span>BD Closing</span><strong>'+fmt(row.baki_debet_closing)+'</strong></div><div class="mb-detail-card__metric"><span>BD Actual</span><strong>'+fmt(row.baki_debet_harian)+'</strong></div><div class="mb-detail-card__metric"><span>Tunggakan P / B</span><strong>'+fmt(row.tunggakan_pokok)+' / '+fmt(row.tunggakan_bunga)+'</strong></div><div class="mb-detail-card__metric"><span>Total Tunggakan</span><strong>'+fmt(savings.totung)+'</strong></div><div class="mb-detail-card__metric" data-totung="'+savings.totung+'" data-saldo-akhir="'+(savings.saldoAkhir===null?'':savings.saldoAkhir)+'"><span>Status Saldo Tabungan</span><strong>'+esc(savings.status)+'</strong><small>'+esc(savings.dueStatus)+'</small></div><div class="mb-detail-card__metric"><span>Kolek Closing → Actual</span><strong>'+esc(row.kolek_closing||'-')+' → '+esc(row.kolek_harian||'-')+'</strong></div><div class="mb-detail-card__metric"><span>DPD / Pokok / Bunga</span><strong>'+fmt(row.hm_harian)+' / '+fmt(row.hmp_harian)+' / '+fmt(row.hmb_harian)+'</strong></div><div class="mb-detail-card__metric"><span>Jatuh Tempo</span><strong>'+fmtDate(row.jt_harian)+'</strong></div><div class="mb-detail-card__metric"><span>Angsuran P / B</span><strong>'+fmt(row.angsuran_pokok)+' / '+fmt(row.angsuran_bunga)+'</strong></div></div><div class="mb-detail-card__foot"><div class="mb-detail-card__note"><span>Status Komitmen</span><strong class="'+(has?'mb-positive':'mb-amber')+'">'+(has?'Sudah':'Belum')+'</strong></div><div class="mb-detail-card__note"><span>Nominal Janji</span><strong>'+fmt(c.nominal)+'</strong></div><div class="mb-detail-card__note"><span>Tanggal Janji</span><strong>'+fmtDate(c.date)+'</strong></div><div class="mb-detail-card__note"><span>Rencana / Alasan</span><strong title="'+esc((c.text||'-')+' · '+(c.reason||'-'))+'">'+esc(c.text||c.reason||'-')+'</strong></div></div></article>'}).join('')}
  function addDetailAddresses(rows){const mobile=el('reportPotensiDetailMobile');mobile?.querySelectorAll('.mb-detail-card').forEach((card,index)=>{const head=card.querySelector('.mb-detail-card__head');if(head&&!card.querySelector('.mb-detail-card__address'))head.insertAdjacentHTML('afterend','<div class="mb-detail-card__address"><span>Alamat</span><strong>'+esc(rows[index]?.alamat||'-')+'</strong></div>')});const desktopRows=Array.from(el('reportPotensiDetailBody')?.querySelectorAll('tbody tr')||[]).slice(1);desktopRows.forEach((tr,index)=>{const identity=tr.children[1];if(identity&&!identity.querySelector('.mb-detail-address'))identity.insertAdjacentHTML('beforeend','<span class="mb-subvalue mb-detail-address" title="'+esc(rows[index]?.alamat||'-')+'">'+esc(rows[index]?.alamat||'-')+'</span>')})}
  function syncDetailMobile(){const all=filteredDetail(),pages=Math.max(1,Math.ceil(all.length/state.detailSize));state.detailPage=Math.min(Math.max(1,state.detailPage),pages);const rows=all.slice((state.detailPage-1)*state.detailSize,state.detailPage*state.detailSize);renderDetailMobile(rows);addDetailAddresses(rows)}
  function renderDetail(){const all=filteredDetail(),pages=Math.max(1,Math.ceil(all.length/state.detailSize));state.detailPage=Math.min(Math.max(1,state.detailPage),pages);const rows=all.slice((state.detailPage-1)*state.detailSize,state.detailPage*state.detailSize);detailSummary(all);const totals=all.reduce((sum,row)=>{sum.closing+=num(row.baki_debet_closing);sum.actual+=num(row.baki_debet_harian);sum.promise+=commitment(row).nominal;return sum},{closing:0,actual:0,promise:0});const bodyRows=rows.map(row=>{const c=commitment(row),savings=reportPotensiSavingsState(row);return '<tr><td class="mb-sticky-left mb-code" style="width:120px">'+esc(row.no_rekening||'-')+'</td><td class="mb-sticky-left-2 mb-name" style="--mb-sticky-1:120px;width:170px" title="'+esc(row.nama_nasabah||'-')+'">'+esc(row.nama_nasabah||'-')+'<span class="mb-subvalue">'+esc(row.nama_ao||'-')+'</span></td><td class="mb-text-center">'+statusBadge(row)+'</td><td class="mb-text-center">'+esc(row.kolek_closing||'-')+' → '+esc(row.kolek_harian||'-')+'</td><td class="mb-num">'+fmt(row.baki_debet_closing)+'</td><td class="mb-num">'+fmt(row.baki_debet_harian)+'</td><td class="mb-num">'+fmt(row.tunggakan_pokok)+'<span class="mb-subvalue">B: '+fmt(row.tunggakan_bunga)+'</span></td><td class="mb-num">'+fmt(savings.totung)+'</td><td class="mb-text-center" data-totung="'+savings.totung+'" data-saldo-akhir="'+(savings.saldoAkhir===null?'':savings.saldoAkhir)+'"><strong>'+esc(savings.status)+'</strong><span class="mb-subvalue">'+esc(savings.dueStatus)+'</span></td><td class="mb-text-center">'+fmtDate(row.jt_harian)+'</td><td class="mb-text-center">'+fmt(row.hm_harian)+'<span class="mb-subvalue">P '+fmt(row.hmp_harian)+' · B '+fmt(row.hmb_harian)+'</span></td><td class="mb-num">'+fmt(row.angsuran_pokok)+'<span class="mb-subvalue">B: '+fmt(row.angsuran_bunga)+'</span></td><td class="mb-text-center"><span class="mb-pill '+(hasCommitment(row)?'mb-pill--success':'mb-pill--amber')+'">'+(hasCommitment(row)?'Sudah':'Belum')+'</span></td><td title="'+esc(c.text)+'">'+esc(c.text||'-')+'</td><td class="mb-text-center">'+fmtDate(c.date)+'</td><td class="mb-num">'+fmt(c.nominal)+'</td><td title="'+esc(c.reason)+'">'+esc(c.reason||'-')+'</td></tr>'}).join('');el('reportPotensiDetailBody').innerHTML='<table class="mb-table mb-detail-mini mb-potensi-detail-table"><thead><tr><th class="mb-sticky-left" style="width:120px">Rekening</th><th class="mb-sticky-left-2 mb-text-left" style="--mb-sticky-1:120px;width:170px">Nasabah / AO</th><th>Status</th><th>Kolek C → H</th><th>BD Closing</th><th>BD Actual</th><th>Tunggakan P / B</th><th>Total Tunggakan</th><th>Status Tabungan</th><th>JT</th><th>DPD / P / B</th><th>Angsuran P / B</th><th>Komitmen</th><th>Rencana</th><th>Tgl Janji</th><th>Nominal Janji</th><th>Alasan</th></tr></thead><tbody><tr class="mb-total-row"><td class="mb-sticky-left" style="width:120px">TOTAL</td><td class="mb-sticky-left-2" style="--mb-sticky-1:120px;width:170px">'+fmt(all.length)+' Debitur</td><td colspan="2"></td><td class="mb-num">'+fmt(totals.closing)+'</td><td class="mb-num">'+fmt(totals.actual)+'</td><td colspan="9"></td><td class="mb-num">'+fmt(totals.promise)+'</td><td></td></tr>'+bodyRows+'</tbody></table>';renderDetailFooter(all.length,pages)}

  function toggleDetailOfficeFilters(show){['reportPotensiDetailKankas','reportPotensiDetailAo'].forEach(id=>el(id)?.closest('.mb-field')?.classList.toggle('is-hidden',!show))}
  async function loadDetailOptions(){const show=state.detailKode!=='000';toggleDetailOfficeFilters(show);if(!show)return;const [kankas,ao]=await Promise.all([post(API_KODE,{type:'kode_kankas',kode_kantor:state.detailKode}).catch(()=>({data:[]})),post(API_KODE,{type:'kode_ao_kredit',kode_kantor:state.detailKode}).catch(()=>({data:[]}))]);el('reportPotensiDetailKankas').innerHTML='<option value="">Semua Kankas</option>'+((kankas.data||[]).map(x=>'<option value="'+esc(x.kode_group1)+'">'+esc(x.kode_group1)+' - '+esc(x.deskripsi_group1||'Kankas')+'</option>').join(''));el('reportPotensiDetailAo').innerHTML='<option value="">Semua AO</option>'+((ao.data||[]).map(x=>'<option value="'+esc(x.kode_group2)+'">'+esc(x.nama_ao||x.kode_group2)+'</option>').join(''));el('reportPotensiDetailKankas').value=state.detailKankas}
  async function fetchDetail(){el('reportPotensiDetailBody').innerHTML='<div class="mb-empty">Memuat detail debitur...</div>';try{const json=await post(API_NPL,{type:'Debitur Potensi NPL',kode_kantor:state.detailKode==='000'?'':state.detailKode,korwil:state.detailKorwil,kode_kankas:el('reportPotensiDetailKankas')?.value||state.detailKankas,kode_ao:el('reportPotensiDetailAo')?.value||'',closing_date:el('reportPotensiClosing').value,harian_date:el('reportPotensiActual').value,status_filter:'ALL',include_lunas:1,include_aman_backflow:1});state.detail=Array.isArray(json.data)?json.data:[];state.detailPage=1;renderDetail()}catch(error){console.error(error);state.detail=[];el('reportPotensiDetailBody').innerHTML='<div class="mb-empty mb-negative">Gagal memuat detail potensi NPL.</div>';renderDetailFooter(0,1)}}
  async function openDetail(kode,status,korwil=''){const clean=String(kode||'000'),isKankas=clean.length>3;state.detailKode=clean==='ALL'?'000':(isKankas?clean.slice(0,3):clean);state.detailKorwil=String(korwil||'');state.detailKankas=isKankas?clean:'';state.detailStatus=status||'ALL';el('reportPotensiDetailStatus').value=state.detailStatus;el('reportPotensiDetailCommitment').value='ALL';el('reportPotensiDetailSearch').value='';const scope=state.detailKorwil?'Korwil '+state.detailKorwil:(clean==='000'?'Konsolidasi':clean);el('reportPotensiDetailTitle').textContent='Detail Potensi NPL - '+scope;el('reportPotensiDetailSubtitle').textContent='Posisi '+fmtDate(el('reportPotensiClosing').value)+' vs '+fmtDate(el('reportPotensiActual').value);ui().closeMobileFilter('reportPotensiDetailFilters');ui().openModal('reportPotensiDetail');await loadDetailOptions();fetchDetail()}

  function exportRows(rows,detail=false){if(!rows.length)return;let html;if(detail){html='<table border="1"><thead><tr><th>Rekening</th><th>Nasabah</th><th>AO</th><th>Status</th><th>Kolek Closing</th><th>BD Closing</th><th>Kolek Actual</th><th>BD Actual</th><th>Tunggakan Pokok</th><th>Tunggakan Bunga</th><th>Total Tunggakan</th><th>Status Saldo Tabungan</th><th>Status Jatuh Tempo Angsuran</th><th>Jatuh Tempo</th><th>DPD</th><th>DPD Pokok</th><th>DPD Bunga</th><th>Angsuran Pokok</th><th>Angsuran Bunga</th><th>Komitmen</th><th>Tgl Janji</th><th>Nominal Janji</th><th>Alasan</th></tr></thead><tbody>'+rows.map(row=>{const c=commitment(row),savings=reportPotensiSavingsState(row);return '<tr><td style="mso-number-format:\'\\@\'">'+esc(row.no_rekening||'')+'</td><td>'+esc(row.nama_nasabah||'')+'</td><td>'+esc(row.nama_ao||'')+'</td><td>'+statusLabel(row)+'</td><td>'+esc(row.kolek_closing||'')+'</td><td>'+num(row.baki_debet_closing)+'</td><td>'+esc(row.kolek_harian||'')+'</td><td>'+num(row.baki_debet_harian)+'</td><td>'+num(row.tunggakan_pokok)+'</td><td>'+num(row.tunggakan_bunga)+'</td><td>'+savings.totung+'</td><td>'+esc(savings.status)+'</td><td>'+esc(savings.dueStatus)+'</td><td>'+esc(row.jt_harian||'')+'</td><td>'+num(row.hm_harian)+'</td><td>'+num(row.hmp_harian)+'</td><td>'+num(row.hmb_harian)+'</td><td>'+num(row.angsuran_pokok)+'</td><td>'+num(row.angsuran_bunga)+'</td><td>'+esc(c.text)+'</td><td>'+esc(c.date)+'</td><td>'+c.nominal+'</td><td>'+esc(c.reason)+'</td></tr>'}).join('')+'</tbody></table>'}else{const all=state.total?[{...state.total,kode_cabang:'ALL',nama_cabang:'GRAND TOTAL'},...rows]:rows;html='<table border="1"><thead><tr><th>Kode</th><th>Kantor</th><th>Total NOA</th><th>Total Baki</th><th>NOA Aman</th><th>Baki Aman</th><th>NOA JT</th><th>Baki JT</th><th>NOA Flow</th><th>Baki Flow</th><th>NOA Potensi</th><th>Baki Potensi</th></tr></thead><tbody>'+all.map(row=>'<tr><td>'+esc(row.kode_cabang||'')+'</td><td>'+esc(row.nama_cabang||'')+'</td><td>'+num(row.total_noa)+'</td><td>'+num(row.total_baki)+'</td><td>'+num(row.noa_aman)+'</td><td>'+num(row.baki_aman)+'</td><td>'+num(row.noa_jt)+'</td><td>'+num(row.baki_jt)+'</td><td>'+num(row.noa_flow)+'</td><td>'+num(row.baki_flow)+'</td><td>'+num(row.noa_potensi)+'</td><td>'+num(row.baki_potensi)+'</td></tr>').join('')+'</tbody></table>'}html=applyNominalLabels(html);const blob=new Blob(['\ufeff'+html],{type:'application/vnd.ms-excel;charset=utf-8'}),a=document.createElement('a');a.href=URL.createObjectURL(blob);a.download=(detail?'Detail_':'')+'Potensi_NPL_'+(el('reportPotensiActual').value||'data')+'.xls';document.body.appendChild(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(a.href),1000)}
  function gotoUpdate(){sessionStorage.setItem('flowpar_update',JSON.stringify({source:'potensi_npl',kode_kantor:state.detailKode==='000'?'':state.detailKode,korwil:state.detailKorwil,kode_kankas:el('reportPotensiDetailKankas')?.value||'',kode_ao:el('reportPotensiDetailAo')?.value||'',status_filter:el('reportPotensiDetailStatus').value,commitment_filter:el('reportPotensiDetailCommitment').value,closing_date:el('reportPotensiClosing').value,harian_date:el('reportPotensiActual').value}));sessionStorage.removeItem('potensinpl_update');window.location.assign('/update-komitmen-flow')}

  function summarizeDetailRows(rows){return {candidates:rows.length,safe:rows.filter(row=>normalizeStatus(row)==='AMAN').length,committed:rows.filter(hasCommitment).length,promise:rows.reduce((sum,row)=>sum+commitment(row).nominal,0),closing:rows.reduce((sum,row)=>sum+num(row.baki_debet_closing),0),actual:rows.reduce((sum,row)=>sum+num(row.baki_debet_harian),0)}}
  function renderPagedDetailSummary(){
    const summary=state.detailSummary||{},total=Number(state.detailPagination?.total??state.detail.length)||0;
    el('reportPotensiDetailSummary').classList.remove('is-hidden');
    el('reportPotensiDetailSummary').innerHTML='<div class="mb-summary-card mb-summary-card--blue"><div class="mb-summary-card__label">Data Terfilter</div><div class="mb-summary-card__value">'+fmt(total)+'</div></div><div class="mb-summary-card mb-summary-card--green"><div class="mb-summary-card__label">Aman / Lunas</div><div class="mb-summary-card__value">'+fmt(summary.safe||0)+'</div></div><div class="mb-summary-card mb-summary-card--amber"><div class="mb-summary-card__label">Sudah Komitmen</div><div class="mb-summary-card__value">'+fmt(summary.committed||0)+'</div></div><div class="mb-summary-card"><div class="mb-summary-card__label">Nominal Janji</div><div class="mb-summary-card__value">Rp '+fmt(summary.promise||0)+'</div></div>';
  }
  function renderPagedDetailFooter(total,pages){
    const footer=el('reportPotensiDetailFooter');
    if(!total){footer.classList.add('is-hidden');footer.innerHTML='';return}
    footer.classList.remove('is-hidden');
    const from=(state.detailPage-1)*state.detailSize+1,to=Math.min(total,state.detailPage*state.detailSize);
    const exportAction=CAN_EXPORT_DETAIL?'<button type="button" class="mb-detail-footer-icon mb-detail-footer-icon--export" id="reportPotensiDetailExport" title="Ekspor detail Excel" aria-label="Ekspor detail Excel">'+ICON_DOWNLOAD+'</button>':'';
    footer.innerHTML='<div id="reportPotensiDetailExportMessage" class="report-potensi-export-message" role="status" aria-live="polite" hidden></div><div class="mb-detail-page-info">Data '+fmt(from)+' - '+fmt(to)+' dari '+fmt(total)+'</div><div class="mb-detail-page-actions"><span class="mb-detail-footer-actions"><button type="button" class="mb-detail-footer-icon mb-detail-footer-icon--edit" id="reportPotensiDetailUpdate" title="Edit komitmen" aria-label="Edit komitmen">'+ICON_EDIT+'</button>'+exportAction+'</span><span class="mb-detail-pagination"><button type="button" class="mb-detail-page-btn" id="reportPotensiPrev" '+(state.detailPage<=1?'disabled':'')+'>&lsaquo; Prev</button><span class="mb-detail-page-status">Hal '+state.detailPage+' / '+pages+'</span><button type="button" class="mb-detail-page-btn" id="reportPotensiNext" '+(state.detailPage>=pages?'disabled':'')+'>Next &rsaquo;</button></span></div>';
    el('reportPotensiDetailUpdate')?.addEventListener('click',gotoUpdate);
    el('reportPotensiDetailExport')?.addEventListener('click',exportDetail);
    el('reportPotensiPrev')?.addEventListener('click',()=>{if(state.detailPage>1){state.detailPage--;fetchDetail(state.detailPage)}});
    el('reportPotensiNext')?.addEventListener('click',()=>{if(state.detailPage<pages){state.detailPage++;fetchDetail(state.detailPage)}});
  }
  function renderPagedDetail(){
    const all=state.detail||[],total=Number(state.detailPagination?.total??all.length)||0,pages=Math.max(1,Math.ceil(total/state.detailSize));
    state.detailPage=Math.min(Math.max(1,state.detailPage),pages);
    const start=(state.detailPage-1)*state.detailSize,rows=state.detailComplete?all.slice(start,start+state.detailSize):all;
    state.detailVisibleRows=rows;renderPagedDetailSummary();
    const summary=state.detailSummary||{},bodyRows=rows.map(row=>{const c=commitment(row),savings=reportPotensiSavingsState(row);return '<tr><td class="mb-sticky-left mb-code" style="width:120px">'+esc(row.no_rekening||'-')+'</td><td class="mb-sticky-left-2 mb-name" style="--mb-sticky-1:120px;width:170px" title="'+esc(row.nama_nasabah||'-')+'">'+esc(row.nama_nasabah||'-')+'<span class="mb-subvalue">'+esc(row.nama_ao||'-')+'</span></td><td class="mb-text-center">'+statusBadge(row)+'</td><td class="mb-text-center">'+esc(row.kolek_closing||'-')+' → '+esc(row.kolek_harian||'-')+'</td><td class="mb-num">'+fmt(row.baki_debet_closing)+'</td><td class="mb-num">'+fmt(row.baki_debet_harian)+'</td><td class="mb-num">'+fmt(row.tunggakan_pokok)+'<span class="mb-subvalue">B: '+fmt(row.tunggakan_bunga)+'</span></td><td class="mb-num">'+fmt(savings.totung)+'</td><td class="mb-text-center" data-totung="'+savings.totung+'" data-saldo-akhir="'+(savings.saldoAkhir===null?'':savings.saldoAkhir)+'"><strong>'+esc(savings.status)+'</strong><span class="mb-subvalue">'+esc(savings.dueStatus)+'</span></td><td class="mb-text-center">'+fmtDate(row.jt_harian)+'</td><td class="mb-text-center">'+fmt(row.hm_harian)+'<span class="mb-subvalue">P '+fmt(row.hmp_harian)+' · B '+fmt(row.hmb_harian)+'</span></td><td class="mb-num">'+fmt(row.angsuran_pokok)+'<span class="mb-subvalue">B: '+fmt(row.angsuran_bunga)+'</span></td><td class="mb-text-center"><span class="mb-pill '+(hasCommitment(row)?'mb-pill--success':'mb-pill--amber')+'">'+(hasCommitment(row)?'Sudah':'Belum')+'</span></td><td title="'+esc(c.text)+'">'+esc(c.text||'-')+'</td><td class="mb-text-center">'+fmtDate(c.date)+'</td><td class="mb-num">'+fmt(c.nominal)+'</td><td title="'+esc(c.reason)+'">'+esc(c.reason||'-')+'</td></tr>'}).join('');
    const emptyRow=rows.length?'':'<tr><td colspan="16" class="mb-empty">Data tidak ditemukan pada filter ini.</td></tr>';
    el('reportPotensiDetailBody').innerHTML='<table class="mb-table mb-detail-mini mb-potensi-detail-table"><thead><tr><th class="mb-sticky-left" style="width:120px">Rekening</th><th class="mb-sticky-left-2 mb-text-left" style="--mb-sticky-1:120px;width:170px">Nasabah / AO</th><th>Status</th><th>Kolek C → H</th><th>BD Closing</th><th>BD Actual</th><th>Tunggakan P / B</th><th>Total Tunggakan</th><th>Status Tabungan</th><th>JT</th><th>DPD / P / B</th><th>Angsuran P / B</th><th>Komitmen</th><th>Rencana</th><th>Tgl Janji</th><th>Nominal Janji</th><th>Alasan</th></tr></thead><tbody><tr class="mb-total-row"><td class="mb-sticky-left" style="width:120px">TOTAL</td><td class="mb-sticky-left-2" style="--mb-sticky-1:120px;width:170px">'+fmt(total)+' Debitur</td><td colspan="2"></td><td class="mb-num">'+fmt(summary.closing||0)+'</td><td class="mb-num">'+fmt(summary.actual||0)+'</td><td colspan="9"></td><td class="mb-num">'+fmt(summary.promise||0)+'</td><td></td></tr>'+emptyRow+bodyRows+'</tbody></table>';
    renderDetailMobile(rows);addDetailAddresses(rows);renderPagedDetailFooter(total,pages);
  }
  function syncPagedDetailMobile(){
    const mobile=el('reportPotensiDetailMobile'),body=el('reportPotensiDetailBody');
    if(!mobile||!body)return;
    if(!body.querySelector('table')){mobile.innerHTML=body.querySelector('.mb-empty')?.outerHTML||'';return}
    renderDetailMobile(state.detailVisibleRows||[]);addDetailAddresses(state.detailVisibleRows||[]);
  }
  async function fetchPagedDetail(page=state.detailPage){
    if(state.detailAbort)state.detailAbort.abort();
    const controller=new AbortController(),request=++state.detailRequest;state.detailAbort=controller;state.detailPage=page;state.detailComplete=false;
    const body=el('reportPotensiDetailBody'),mobile=el('reportPotensiDetailMobile');
    body.innerHTML='<div class="mb-empty">Memuat detail debitur...</div>';mobile.innerHTML='<div class="mb-empty">Memuat detail debitur...</div>';el('reportPotensiDetailSummary').classList.add('is-hidden');
    renderPagedDetailFooter(0,1);
    try{
      const status=el('reportPotensiDetailStatus').value||'ALL';
      const json=await post(API_NPL,{type:'Debitur Potensi NPL',kode_kantor:state.detailKode==='000'?'':state.detailKode,korwil:state.detailKorwil,kode_kankas:el('reportPotensiDetailKankas')?.value||state.detailKankas,kode_ao:el('reportPotensiDetailAo')?.value||'',closing_date:state.filters.applied.closing,harian_date:state.filters.applied.actual,hitung_berdasarkan:state.filters.applied.nominal,status_potensi:status,commitment_filter:el('reportPotensiDetailCommitment').value||'ALL',search:el('reportPotensiDetailSearch').value||'',server_pagination:true,page,page_size:state.detailSize,include_lunas:1,include_aman_backflow:1},controller.signal);
      if(request!==state.detailRequest)return;
      state.detail=Array.isArray(json.data?.rows)?json.data.rows:[];state.detailPagination=json.data?.pagination||{page:1,page_size:state.detailSize,total:0,total_pages:1};state.detailSummary=json.data?.summary||{candidates:0,safe:0,committed:0,promise:0,closing:0,actual:0};
      renderPagedDetail();
    }catch(error){
      if(error.name==='AbortError'||request!==state.detailRequest)return;
      console.error(error);state.detail=[];state.detailPagination={total:0,total_pages:1};state.detailSummary={};
      body.innerHTML='<div class="mb-empty mb-negative">Gagal memuat detail potensi NPL.</div>';mobile.innerHTML=body.innerHTML;renderPagedDetailFooter(0,1);
    }
  }
  async function openPagedDetail(kode,status,korwil=''){
    if(state.detailAbort)state.detailAbort.abort();state.detailRequest++;
    const clean=String(kode||'000'),isKankas=clean.length>3;
    state.detailKode=clean==='ALL'?'000':(isKankas?clean.slice(0,3):clean);state.detailKorwil=String(korwil||'');state.detailKankas=isKankas?clean:'';state.detailStatus=status||'ALL';state.detailPage=1;
    el('reportPotensiDetailStatus').value=state.detailStatus;el('reportPotensiDetailCommitment').value='ALL';el('reportPotensiDetailSearch').value='';
    const scope=state.detailKorwil?'Korwil '+state.detailKorwil:(clean==='000'?'Konsolidasi':clean);
    el('reportPotensiDetailTitle').textContent='Detail Potensi NPL - '+scope;
    el('reportPotensiDetailSubtitle').textContent='Posisi '+fmtDate(state.filters.applied.closing)+' vs '+fmtDate(state.filters.applied.actual)+' · '+nominalBasisLabel(state.filters.applied.nominal);
    state.detail=[];state.detailComplete=false;state.detailSummary=null;state.detailPagination={total:0,total_pages:1};state.detailVisibleRows=[];
    el('reportPotensiDetailBody').innerHTML='<div class="mb-empty">Memuat detail debitur...</div>';el('reportPotensiDetailMobile').innerHTML=el('reportPotensiDetailBody').innerHTML;el('reportPotensiDetailSummary').classList.add('is-hidden');renderPagedDetailFooter(0,1);
    ui().closeMobileFilter('reportPotensiDetailFilters');ui().openModal('reportPotensiDetail');
    await loadDetailOptions();fetchDetail(1);
  }
  function gotoUpdateApplied(){
    sessionStorage.setItem('flowpar_update',JSON.stringify({source:'potensi_npl',kode_kantor:state.detailKode==='000'?'':state.detailKode,korwil:state.detailKorwil,kode_kankas:el('reportPotensiDetailKankas')?.value||'',kode_ao:el('reportPotensiDetailAo')?.value||'',status_filter:el('reportPotensiDetailStatus').value,commitment_filter:el('reportPotensiDetailCommitment').value,closing_date:state.filters.applied.closing,harian_date:state.filters.applied.actual}));
    sessionStorage.removeItem('potensinpl_update');window.location.assign('/update-komitmen-flow');
  }
  function withAppliedExportDate(rows,detail=false){
    const input=el('reportPotensiActual'),draft=input?.value;
    if(input)input.value=state.filters.applied.actual||draft||'';
    try{exportRows(rows,detail)}finally{if(input)input.value=draft||''}
  }
  function showExportError(error){const detailOpen=el('reportPotensiDetail')?.classList.contains('is-open'),message=el(detailOpen?'reportPotensiDetailExportMessage':'reportPotensiExportMessage');if(!message)return;message.hidden=false;message.textContent=error?.message||'Ekspor gagal. Coba lagi.'}
  async function exportRekap(){
    if(!CAN_EXPORT_REKAP||!visibleRows().length)return;
    const button=el('reportPotensiExport'),message=el('reportPotensiExportMessage');if(message){message.hidden=true;message.textContent=''}
    if(button){button.disabled=true;button.setAttribute('aria-busy','true')}
    try{
      const area=state.filters.applied.area||'ALL',isKorwil=area.startsWith('KOR-');
      const json=await post(API_NPL,{type:'Potensi NPL',export_action:'rekap',closing_date:state.filters.applied.closing,harian_date:state.filters.applied.actual,hitung_berdasarkan:state.filters.applied.nominal,kode_kantor:area==='ALL'||isKorwil?'':area,korwil:isKorwil?area.slice(4):''});
      state.rows=Array.isArray(json.data?.data)?json.data.data:[];state.total=json.data?.grand_total||null;render();
      withAppliedExportDate(visibleRows());
    }catch(error){showExportError(error)}finally{if(button){button.disabled=false;button.removeAttribute('aria-busy')}}
  }
  async function exportDetail(){
    if(!CAN_EXPORT_DETAIL||!Number(state.detailPagination?.total||0))return;
    const button=el('reportPotensiDetailExport');if(button){button.disabled=true;button.setAttribute('aria-busy','true')}
    try{
      const json=await post(API_NPL,{type:'Debitur Potensi NPL',export_action:'detail',kode_kantor:state.detailKode==='000'?'':state.detailKode,korwil:state.detailKorwil,kode_kankas:el('reportPotensiDetailKankas')?.value||state.detailKankas,kode_ao:el('reportPotensiDetailAo')?.value||'',closing_date:state.filters.applied.closing,harian_date:state.filters.applied.actual,hitung_berdasarkan:state.filters.applied.nominal,status_potensi:el('reportPotensiDetailStatus').value||'ALL',commitment_filter:el('reportPotensiDetailCommitment').value||'ALL',search:el('reportPotensiDetailSearch').value||'',server_pagination:true,export_all:true,include_lunas:1,include_aman_backflow:1});
      const rows=Array.isArray(json.data)?json.data:[];
      state.detail=rows;state.detailComplete=true;state.detailPagination={total:rows.length,total_pages:Math.max(1,Math.ceil(rows.length/state.detailSize))};state.detailSummary=summarizeDetailRows(rows);renderPagedDetail();
      withAppliedExportDate(rows,true);
    }catch(error){showExportError(error)}finally{if(button){button.disabled=false;button.removeAttribute('aria-busy')}}
  }
  detailSummary=renderPagedDetailSummary;
  renderDetailFooter=renderPagedDetailFooter;
  const renderDetailMobileBase=renderDetailMobile;
  renderDetailMobile=rows=>{renderDetailMobileBase(rows);const mobile=el('reportPotensiDetailMobile');if(mobile)mobile.innerHTML=applyNominalLabels(mobile.innerHTML)};
  const renderPagedDetailBase=renderPagedDetail;
  renderPagedDetail=()=>{renderPagedDetailBase();const body=el('reportPotensiDetailBody');if(body)body.innerHTML=applyNominalLabels(body.innerHTML)};
  renderDetail=renderPagedDetail;
  syncDetailMobile=syncPagedDetailMobile;
  fetchDetail=fetchPagedDetail;
  openDetail=openPagedDetail;
  gotoUpdate=gotoUpdateApplied;

  async function init(){
    if(!(await ensureDevAccess()))return;
    preparePotensiToolbar();
    state.userKode=currentUserKode();
    await Promise.all([loadDates(),loadKantor()]);
    state.filters.applied=readFilterDraft();state.filters.draft={...state.filters.applied};updateFilterSummary();bindHeaderFilters();
    el('reportPotensiSearch')?.addEventListener('input',ui().debounce?ui().debounce(render,160):render);
    el('reportPotensiExport')?.addEventListener('click',exportRekap);
    el('reportPotensiTable')?.addEventListener('click',event=>{const button=event.target.closest('[data-status][data-kode]');if(button)openDetail(button.dataset.kode,button.dataset.status,button.dataset.korwil)});
    const searchDetail=ui().debounce?ui().debounce(()=>{state.detailPage=1;fetchDetail(1)},240):()=>{state.detailPage=1;fetchDetail(1)};
    el('reportPotensiDetailSearch')?.addEventListener('input',searchDetail);
    ['reportPotensiDetailStatus','reportPotensiDetailCommitment','reportPotensiDetailKankas','reportPotensiDetailAo'].forEach(id=>el(id)?.addEventListener('change',()=>{state.detailPage=1;fetchDetail(1)}));
    bindSort();loadRekap();
  }
  const boot=()=>{const desktop=el('reportPotensiDetailBody');if(desktop)new MutationObserver(syncDetailMobile).observe(desktop,{childList:true});init()};
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',boot);else boot();
})();
</script>
