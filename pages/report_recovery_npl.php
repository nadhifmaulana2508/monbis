<?php
require_once __DIR__ . '/../components/bootstrap.php';
mb_ui_assets('.');
$recoveryPermissions = $rbacInitialAccess['permissions']['page:report_recovery_npl'] ?? [];
$canExportRecovery = !empty($recoveryPermissions['can_export']);
$canExportRecoveryDetail = !empty($recoveryPermissions['can_export_detail']);

mb_render_report_page([
    'id'=>'reportRecoveryPage',
    'class'=>'mb-report-recovery mb-report-grouped-head',
    'header'=>[
        'id'=>'reportRecoveryHeader',
        'hidden'=>true,
        'title'=>'Recovery NPL',
        'subtitle'=>'Flow NPL, recovery, dan posisi bersih closing vs actual.',
        'info_modal_id'=>'reportRecoveryInfo',
        'filters'=>[],
        'actions'=>[],
    ],
    'toolbar'=>[
        'title'=>'Recovery NPL',
        'title_id'=>'reportRecoveryTableTitle',
        'search'=>['id'=>'reportRecoverySearch','placeholder'=>'Cari kantor...'],
        'actions'=>[],
    ],
    'table'=>[
          'wrapper_id'=>'reportRecoveryTableWrap',
          'table_id'=>'reportRecoveryTable',
          'loading_id'=>'reportRecoveryLoading',
          'loading_text'=>'Memuat data recovery...',
          'class'=>'mb-recovery-table mb-table--grouped-head',
          'colgroup_html'=>'
            <col style="width:44px">
            <col style="width:136px">
            <col style="width:94px">
            <col style="width:88px">
            <col style="width:58px">
            <col style="width:82px">
            <col style="width:82px">
            <col style="width:82px">
            <col style="width:92px">
            <col style="width:94px">
            <col style="width:92px">
          ',
          'thead_html'=>mb_build_grouped_thead([
              ['label'=>'Kode','class'=>'mb-code-col mb-sticky-left','sort'=>'kode'],
              ['label'=>'Kantor','class'=>'mb-sticky-left-2 mb-text-left','sort'=>'kantor','attrs'=>['id'=>'reportRecoveryNameHead','style'=>'--mb-sticky-1:44px']],
              ['label'=>'OSC NPL Closing','class'=>'mb-group mb-group--blue','sort'=>'npl_closing'],
              ['label'=>'Flow PAR','class'=>'mb-group mb-group--red','children'=>[
                  ['label'=>'Baki Debet','class'=>'mb-group mb-group--red','sort'=>'flow_npl'],
                  ['label'=>'%','class'=>'mb-group mb-group--red','sort'=>'flow_ratio'],
              ]],
              ['label'=>'Recovery NPL','class'=>'mb-group mb-group--green','children'=>[
                  ['label'=>'Lunas','class'=>'mb-group mb-group--green','sort'=>'lunas_npl'],
                  ['label'=>'OSC Backflow','class'=>'mb-group mb-group--green','sort'=>'backflow'],
                  ['label'=>'Angsuran','class'=>'mb-group mb-group--green','sort'=>'angsuran_npl'],
                  ['label'=>'Total','class'=>'mb-group mb-group--green','sort'=>'total_recovery'],
              ]],
              ['label'=>'OSC NPL Actual','class'=>'mb-group mb-group--blue','sort'=>'npl_actual'],
              ['label'=>'-/+ OSC NPL','class'=>'mb-group mb-group--violet','sort'=>'osc_delta'],
          ]),
          'tbody_ids'=>['reportRecoveryTotal','reportRecoveryBody'],
    ],
]);

?>
<?php
mb_render_info_modal([
    'id'=>'reportRecoveryInfo',
    'title'=>'Panduan Recovery NPL',
    'subtitle'=>'Ringkasan kolom dan arah tindak lanjut.',
    'body_html'=>'
      <div class="mb-npl-brief">
        <div class="mb-npl-brief__alert">
          <strong id="reportRecoveryInfoText">Data mengikuti filter yang sedang dibuka.</strong>
          <span id="reportRecoveryInfoDesc">Fokus utama adalah menekan Flow NPL dan memperbesar recovery melalui lunas, backflow, serta angsuran NPL.</span>
        </div>
        <div class="mb-npl-brief__metrics">
          <div><span>Total Recovery</span><strong id="reportRecoveryInfoRecovery">-</strong></div>
          <div><span>Flow NPL</span><strong id="reportRecoveryInfoFlow">-</strong></div>
          <div><span>-/+ OSC NPL</span><strong id="reportRecoveryInfoNet">-</strong></div>
        </div>
        <div class="mb-npl-brief__section">
          <div class="mb-npl-brief__section-title">Cara Membaca</div>
          <div class="mb-npl-brief__priority-grid">
            <div class="mb-npl-brief__priority mb-npl-brief__priority--red"><b>1</b><div><strong>Flow NPL</strong><span>Rekening yang memburuk dari posisi closing ke actual.</span></div></div>
            <div class="mb-npl-brief__priority mb-npl-brief__priority--blue"><b>2</b><div><strong>Total Recovery</strong><span>Lunas NPL + backflow + angsuran NPL.</span></div></div>
            <div class="mb-npl-brief__priority mb-npl-brief__priority--violet"><b>3</b><div><strong>-/+ OSC NPL</strong><span>Positif berarti OSC NPL naik karena flow lebih besar dari recovery. Negatif berarti OSC NPL berkurang; jika rasio NPL tetap naik, kemungkinan porto kredit ikut turun.</span></div></div>
          </div>
        </div>
        <div class="mb-info-warning"><span>Catatan:</span><div>Jika total recovery berbeda dengan tabel migrasi kolek, kemungkinan ada kapitalisasi atau restrukturisasi yang mempengaruhi baki debet.</div></div>
      </div>'
]);

mb_render_detail_modal([
    'id'=>'reportRecoveryDetail',
    'title'=>'Detail Debitur',
    'subtitle'=>'Daftar rekening recovery',
    'size'=>'xl',
    'mobile_body_id'=>'reportRecoveryDetailMobile',
    'search_near_close'=>true,
    'collapsible_filters'=>true,
    'toolbar_id'=>'reportRecoveryDetailFilters',
    'search'=>['id'=>'reportRecoveryDetailSearch','placeholder'=>'Cari nama / rekening...'],
    'filters'=>[
        ['id'=>'reportRecoveryDetailKind','label'=>'Jenis','type'=>'select','width'=>'150px','class'=>'is-hidden','options'=>[
            'all'=>'Semua Recovery',
            'lunas'=>'Lunas',
            'backflow'=>'Backflow',
            'angsuran'=>'Stay',
        ]],
        ['id'=>'reportRecoveryDetailJt','label'=>'Backflow','type'=>'select','width'=>'150px','class'=>'is-hidden','options'=>[
            'all'=>'Semua Backflow',
            'sudah'=>'Sudah Angsuran',
            'belum'=>'Potensi Flow',
        ]],
    ],
]);
?>

<style>
  #reportRecoveryPage .mb-report-toolbar__title { display:flex; flex-direction:column; align-items:flex-start; gap:3px; min-width:0; white-space:normal; }
  #reportRecoveryPage .report-recovery__title-line { display:flex; align-items:center; gap:6px; min-width:0; }
  #reportRecoveryPage .report-recovery__title-text { margin:0; color:#09090b; font-size:13px; font-weight:700; line-height:1.15; }
  #reportRecoveryPage .report-recovery__subtitle { margin:0; color:#71717a; font-size:11px; font-weight:500; line-height:1.25; }
  #reportRecoveryPage .report-recovery__info { display:inline-flex; width:20px; height:20px; align-items:center; justify-content:center; padding:0; border:0 !important; border-radius:0; background:transparent !important; box-shadow:none !important; color:#64748b; cursor:pointer; }
  #reportRecoveryPage .report-recovery__info svg { width:14px; height:14px; }
  #reportRecoveryPage .report-recovery__info:focus-visible,
  #reportRecoveryPage .report-recovery__filter-toggle:focus-visible { outline:2px solid #64748b; outline-offset:2px; }
  #reportRecoveryPage .report-recovery__filter-toggle { width:34px; height:34px; flex:0 0 34px; border:1px solid #dbe3ee; border-radius:8px; background:#fff; color:#475569; box-shadow:0 1px 2px rgba(15,23,42,.06); }
  #reportRecoveryPage .report-recovery__filter-toggle svg { width:18px; height:18px; }
  #reportRecoveryPage .report-recovery__search-control { display:inline-flex; align-items:center; gap:4px; min-width:0; }
  #reportRecoveryPage .report-recovery__search-toggle,
  #reportRecoveryPage .report-recovery__search-close { display:inline-flex; width:34px; height:34px; flex:0 0 34px; align-items:center; justify-content:center; padding:0; border:0; border-radius:6px; background:transparent; color:#64748b; cursor:pointer; }
  #reportRecoveryPage .report-recovery__search-toggle svg,
  #reportRecoveryPage .report-recovery__search-close svg { width:18px; height:18px; }
  #reportRecoveryPage .report-recovery__search-control .mb-search[hidden],
  #reportRecoveryPage .report-recovery__search-close[hidden],
  #reportRecoveryPage .report-recovery__search-toggle[hidden] { display:none !important; }
  #reportRecoveryPage .report-recovery__search-toggle:hover,
  #reportRecoveryPage .report-recovery__search-close:hover { color:#18181b; background:#f4f4f5; }
  @media (max-width:767px) {
    #reportRecoveryPage .mb-report-toolbar__tools { grid-template-columns:34px 34px; gap:5px; }
    #reportRecoveryPage .mb-report-toolbar__tools.has-search-open { grid-template-columns:minmax(112px,1fr) 34px; }
    #reportRecoveryPage .report-recovery__search-control { width:34px; justify-content:center; }
    #reportRecoveryPage .report-recovery__search-control.is-open { width:auto; }
    #reportRecoveryPage .report-recovery__search-control .mb-search { width:min(132px, calc(100vw - 106px)); min-width:112px; }
    #reportRecoveryPage .report-recovery__search-control .mb-search .mb-field-control { font-size:10px; }
    #reportRecoveryPage .report-recovery__filter-toggle,
    #reportRecoveryPage .report-recovery__search-toggle,
    #reportRecoveryPage .report-recovery__search-close { width:34px; height:34px; }
  }
  #reportRecoveryPage .mb-table thead th,
  #reportRecoveryPage .mb-table thead .mb-sticky-left,
  #reportRecoveryPage .mb-table thead .mb-sticky-left-2,
  #reportRecoveryPage .mb-table .mb-group { background:#f4f4f5; color:#52525b; }
  #reportRecoveryPage .mb-table .mb-group { border-top-color:#d4d4d8; }
  #reportRecoveryPage .mb-table .mb-total-row td,
  #reportRecoveryPage .mb-table .mb-total-row td.mb-sticky-left,
  #reportRecoveryPage .mb-table .mb-total-row td.mb-sticky-left-2 { background:#f4f4f5; color:#18181b; border-bottom:1px solid #e4e4e7; }
  #reportRecoveryPage .mb-table .mb-pill { min-width:44px; height:19px; padding:0 6px; font-size:7.3px; }
  #reportRecoveryNavbarFilterPanel .dashboard-navbar-filter__field input,
  #reportRecoveryNavbarFilterPanel .dashboard-navbar-filter__field select { color:#09090b; }
  #reportRecoveryNavbarFilterPanel #reportRecoveryAreaSearch { color:#09090b; background:#f8fafc; }
  :root[data-monbis-theme="dark"] #reportRecoveryPage .report-recovery__title-text { color:#f4f4f5; }
  :root[data-monbis-theme="dark"] #reportRecoveryPage .report-recovery__subtitle { color:#a1a1aa; }
  :root[data-monbis-theme="dark"] #reportRecoveryPage .report-recovery__info { color:#a1a1aa; }
  :root[data-monbis-theme="dark"] #reportRecoveryPage .report-recovery__filter-toggle { border-color:#475569; background:#0b1220; color:#cbd5e1; box-shadow:none; }
  :root[data-monbis-theme="dark"] #reportRecoveryPage .report-recovery__search-toggle,
  :root[data-monbis-theme="dark"] #reportRecoveryPage .report-recovery__search-close { color:#a1a1aa; }
  :root[data-monbis-theme="dark"] #reportRecoveryPage .report-recovery__search-toggle:hover,
  :root[data-monbis-theme="dark"] #reportRecoveryPage .report-recovery__search-close:hover { color:#f4f4f5; background:#27272a; }
  :root[data-monbis-theme="dark"] #reportRecoveryPage .mb-table thead th,
  :root[data-monbis-theme="dark"] #reportRecoveryPage .mb-table thead .mb-sticky-left,
  :root[data-monbis-theme="dark"] #reportRecoveryPage .mb-table thead .mb-sticky-left-2,
  :root[data-monbis-theme="dark"] #reportRecoveryPage .mb-table .mb-group { background:#1f2937; color:#e2e8f0; box-shadow:0 1px 0 #475569; }
  :root[data-monbis-theme="dark"] #reportRecoveryPage .mb-table .mb-group { border-top-color:#475569; }
  :root[data-monbis-theme="dark"] #reportRecoveryPage .mb-table .mb-total-row td,
  :root[data-monbis-theme="dark"] #reportRecoveryPage .mb-table .mb-total-row td.mb-sticky-left,
  :root[data-monbis-theme="dark"] #reportRecoveryPage .mb-table .mb-total-row td.mb-sticky-left-2 { background:#1b2638; color:#f4f4f5; border-top:1px solid #334155; border-bottom:1px solid #475569; box-shadow:0 4px 8px rgba(0,0,0,.18); }
  :root[data-monbis-theme="dark"] #reportRecoveryNavbarFilterPanel .dashboard-navbar-filter__field input,
  :root[data-monbis-theme="dark"] #reportRecoveryNavbarFilterPanel .dashboard-navbar-filter__field select,
  :root[data-monbis-theme="dark"] #reportRecoveryNavbarFilterPanel #reportRecoveryAreaSearch { border-color:#475569; background:#111827; color:#e2e8f0; }
  #reportRecoveryNavbarFilterPanel #reportRecoveryAreaSearch:focus { background:#fff; }
  :root[data-monbis-theme="dark"] #reportRecoveryNavbarFilterPanel #reportRecoveryAreaSearch:focus { background:#0f172a; }
  #reportRecoveryInfo .mb-npl-brief__priority,
  #reportRecoveryInfo .mb-npl-brief__priority--blue,
  #reportRecoveryInfo .mb-npl-brief__priority--violet,
  #reportRecoveryInfo .mb-npl-brief__priority--red { --mb-priority:#71717a; border-left-color:#d4d4d8; }
  #reportRecoveryInfo .mb-modal__icon { border:0; background:transparent; box-shadow:none; }
  #reportRecoveryInfo .mb-npl-brief__priority b { background:#f4f4f5; color:#52525b; }
  #reportRecoveryInfo .mb-npl-brief__alert,
  #reportRecoveryInfo .mb-info-warning { border-color:#e4e4e7; background:#fafafa; color:#52525b; }
  #reportRecoveryInfo .mb-npl-brief__alert strong,
  #reportRecoveryInfo .mb-info-warning span { color:#18181b; }
  #reportRecoveryInfo .mb-npl-brief__priority { border-color:#e4e4e7; background:#fff; }
  #reportRecoveryInfo .mb-npl-brief__priority b { background:#f4f4f5; color:#52525b; }
  #reportRecoveryDetail .mb-summary-card,
  #reportRecoveryDetail .mb-summary-card--blue,
  #reportRecoveryDetail .mb-summary-card--green,
  #reportRecoveryDetail .mb-summary-card--amber { border-color:#e4e4e7; background:#fff; color:#18181b; }
  #reportRecoveryDetail .mb-detail-mini thead th { background:#f4f4f5; color:#52525b; border-color:#e4e4e7; }
  #reportRecoveryDetail .mb-detail-mini tbody td { background:#fff; color:#27272a; }
  #reportRecoveryDetail .mb-detail-mini tbody tr:nth-child(even) td { background:#fafafa; }
  #reportRecoveryPage .mb-rec-metric--red .mb-rec-main,
  #reportRecoveryPage .mb-rec-value--red .mb-rec-main,
  #reportRecoveryPage .mb-rec-metric--blue .mb-rec-main,
  #reportRecoveryPage .mb-rec-value--blue .mb-rec-main,
  #reportRecoveryPage .mb-rec-metric--amber .mb-rec-main,
  #reportRecoveryPage .mb-rec-value--amber .mb-rec-main,
  #reportRecoveryPage .mb-rec-metric--green .mb-rec-main,
  #reportRecoveryPage .mb-rec-value--green .mb-rec-main,
  #reportRecoveryPage .mb-rec-metric--cyan .mb-rec-main,
  #reportRecoveryPage .mb-rec-value--cyan .mb-rec-main { color:#27272a; }
  #reportRecoveryPage .mb-rec-metric:hover .mb-rec-main { color:#09090b; }
  #reportRecoveryPage .mb-rec-metric:focus-visible { outline:2px solid #71717a; outline-offset:2px; border-radius:3px; }
  #reportRecoveryPage .mb-report-toolbar__title { overflow:visible; }
  #reportRecoveryPage .report-recovery__filter-toggle { display:inline-flex; align-items:center; justify-content:center; padding:0; cursor:pointer; }
  #reportRecoveryPage .report-recovery__filter-toggle:hover,
  #reportRecoveryPage .report-recovery__filter-toggle.is-active { border-color:#a1a1aa; background:#f4f4f5; color:#18181b; }
  #reportRecoveryPage .report-recovery__title-line .report-recovery__info:hover { color:#18181b; }
  #reportRecoveryPage .mb-table thead th,
  #reportRecoveryPage .mb-table thead .mb-sticky-left,
  #reportRecoveryPage .mb-table thead .mb-sticky-left-2,
  #reportRecoveryPage .mb-table .mb-group { box-shadow:0 1px 0 #e4e4e7; }
  #reportRecoveryPage .mb-table thead th { text-align:center; vertical-align:middle; padding-top:6px !important; padding-bottom:6px !important; border-right:1.5px solid #d4d4d8 !important; border-bottom:2px solid #d4d4d8 !important; }
  #reportRecoveryPage .mb-table .mb-group { border-top-color:#d4d4d8; }
  #reportRecoveryPage .mb-table .mb-total-row td,
  #reportRecoveryPage .mb-table .mb-total-row td.mb-sticky-left,
  #reportRecoveryPage .mb-table .mb-total-row td.mb-sticky-left-2 { box-shadow:0 4px 8px rgba(15,23,42,.05); }
  #reportRecoveryPage .mb-table td.mb-code,
  #reportRecoveryPage .mb-table td.mb-name { color:#18181b !important; }
  #reportRecoveryPage .mb-table td.mb-code { font-family:inherit; font-size:inherit; font-weight:700; }
  #reportRecoveryPage .mb-table .mb-sticky-left-2 { position:sticky; border-right:0 !important; box-shadow:none !important; }
  #reportRecoveryPage .mb-table .mb-sticky-left-2::after { content:""; position:absolute; top:0; right:0; bottom:0; width:1px; background:#e4e4e7; pointer-events:none; }
  #reportRecoveryNavbarFilterPanel .report-recovery-filter-export { display:inline-flex; align-items:center; justify-content:center; width:36px; height:36px; padding:0; border:1px solid #d4d4d8; border-radius:8px; background:#fff; color:#52525b; cursor:pointer; }
  #reportRecoveryNavbarFilterPanel .report-recovery-filter-export[hidden] { display:none !important; }
  #reportRecoveryNavbarFilterPanel { display:flex; flex-direction:column; width:min(460px,calc(100vw - 24px)); max-width:460px; padding:12px; gap:8px; }
  #reportRecoveryNavbarFilterPanel.hidden { display:none !important; }
  #reportRecoveryNavbarFilterPanel .dashboard-navbar-filter__fields { grid-template-columns:repeat(2,minmax(0,1fr)); gap:8px; }
  #reportRecoveryNavbarFilterPanel .report-recovery-filter-actions { padding-top:8px; border-top:1px solid #e4e4e7; }
  #reportRecoveryNavbarFilterPanel .report-recovery-filter-export:hover { border-color:#a1a1aa; background:#f4f4f5; color:#18181b; }
  #reportRecoveryNavbarFilterPanel .report-recovery-filter-export:focus-visible,
  #reportRecoveryNavbarFilterPanel .report-recovery-filter-apply:focus-visible { outline:2px solid #71717a; outline-offset:2px; }
  #reportRecoveryNavbarFilterPanel .report-recovery-filter-export svg { width:17px; height:17px; }
  #reportRecoveryNavbarFilterPanel .report-recovery-filter-apply { display:inline-flex; align-items:center; justify-content:center; min-width:86px; height:36px; padding:0 14px; border:1px solid #2563eb; border-radius:8px; background:#2563eb; color:#fff; font:inherit; font-size:11px; font-weight:700; line-height:1; cursor:pointer; }
  #reportRecoveryNavbarFilterPanel .report-recovery-filter-apply:hover { border-color:#1d4ed8; background:#1d4ed8; }
  #reportRecoveryNavbarFilterPanel .report-recovery-filter-apply:disabled { opacity:.6; cursor:wait; }
  #reportRecoveryNavbarFilterPanel .dashboard-navbar-filter__field input,
  #reportRecoveryNavbarFilterPanel .dashboard-navbar-filter__field select { color:#09090b; }
  #reportRecoveryNavbarFilterPanel .report-recovery-area-combobox { position:relative; min-width:0; }
  #reportRecoveryNavbarFilterPanel .report-recovery-area-combobox[hidden] { display:none !important; }
  #reportRecoveryNavbarFilterPanel .report-recovery-area-combobox__options { position:absolute; top:calc(100% + 4px); left:0; right:0; z-index:160; max-height:220px; overflow:auto; padding:4px; border:1px solid #e4e4e7; border-radius:6px; background:#fff; box-shadow:0 8px 18px rgba(24,24,27,.12); }
  #reportRecoveryNavbarFilterPanel .report-recovery-area-combobox__option { display:block; width:100%; padding:7px 8px; border:0; border-radius:4px; background:transparent; color:#27272a; font:inherit; font-size:12px; text-align:left; cursor:pointer; }
  #reportRecoveryNavbarFilterPanel .report-recovery-area-combobox__option:hover,
  #reportRecoveryNavbarFilterPanel .report-recovery-area-combobox__option:focus-visible { background:#f4f4f5; outline:2px solid #71717a; outline-offset:-2px; }
  #reportRecoveryNavbarFilterPanel .report-recovery-area-combobox__empty { padding:8px; color:#71717a; font-size:11px; }
  main:has(> #reportRecoveryPage) { display:flex; flex-direction:column; min-height:0; padding:0 !important; overflow:hidden !important; }
  #reportRecoveryPage { flex:1 1 auto; height:100% !important; min-height:0; padding:0 !important; gap:0 !important; box-sizing:border-box; overflow:hidden; }
  #reportRecoveryPage .mb-report-card--grow { flex:1 1 0%; height:auto !important; min-height:0 !important; border-radius:0 !important; }
  #reportRecoveryPage .mb-table-region { min-height:0; overflow:hidden; }
  #reportRecoveryPage .mb-table-wrap { height:100%; min-height:0; overflow:auto; border-radius:0 !important; }
  #reportRecoveryPage .mb-report-toolbar__tools { display:grid; grid-template-columns:repeat(2,34px); gap:5px; }
  #reportRecoveryPage .mb-report-toolbar__tools.has-search-open { grid-template-columns:minmax(180px,1fr) 34px; }
  #reportRecoveryPage .report-recovery__search-control { display:flex; align-items:center; justify-content:flex-end; gap:4px; min-width:0; }
  #reportRecoveryPage .report-recovery__search-control .mb-search { flex:1 1 auto; width:100%; min-width:0; }
  #reportRecoveryPage .report-recovery__search-control .mb-search .mb-field-control { width:100%; }
  #reportRecoveryPage .report-recovery__search-toggle,
  #reportRecoveryPage .report-recovery__search-close { background:transparent; }
  #reportRecoveryPage .report-recovery__search-toggle:focus-visible,
  #reportRecoveryPage .report-recovery__search-close:focus-visible { outline:2px solid #71717a; outline-offset:1px; }
  #reportRecoveryPage .report-recovery__search-toggle[hidden],
  #reportRecoveryPage .report-recovery__search-close[hidden],
  #reportRecoveryPage .report-recovery__search-control .mb-search[hidden] { display:none !important; }
  :root[data-monbis-theme="dark"] #reportRecoveryInfo .mb-npl-brief__priority,
  :root[data-monbis-theme="dark"] #reportRecoveryInfo .mb-npl-brief__priority--blue,
  :root[data-monbis-theme="dark"] #reportRecoveryInfo .mb-npl-brief__priority--violet,
  :root[data-monbis-theme="dark"] #reportRecoveryInfo .mb-npl-brief__priority--red { border-color:#334155; border-left-color:#52525b; background:#111827; }
  :root[data-monbis-theme="dark"] #reportRecoveryInfo .mb-modal__icon { background:transparent; }
  :root[data-monbis-theme="dark"] #reportRecoveryInfo .mb-npl-brief__priority b { background:#1f2937; color:#cbd5e1; }
  :root[data-monbis-theme="dark"] #reportRecoveryInfo .mb-npl-brief__alert,
  :root[data-monbis-theme="dark"] #reportRecoveryInfo .mb-info-warning { border-color:#334155; background:#111827; color:#cbd5e1; }
  :root[data-monbis-theme="dark"] #reportRecoveryInfo .mb-npl-brief__alert strong,
  :root[data-monbis-theme="dark"] #reportRecoveryInfo .mb-info-warning span { color:#f4f4f5; }
  :root[data-monbis-theme="dark"] #reportRecoveryDetail .mb-summary-card,
  :root[data-monbis-theme="dark"] #reportRecoveryDetail .mb-summary-card--blue,
  :root[data-monbis-theme="dark"] #reportRecoveryDetail .mb-summary-card--green,
  :root[data-monbis-theme="dark"] #reportRecoveryDetail .mb-summary-card--amber { border-color:#334155; background:#111827; color:#f4f4f5; }
  :root[data-monbis-theme="dark"] #reportRecoveryDetail .mb-detail-mini thead th { background:#1f2937; color:#e2e8f0; border-color:#475569; }
  :root[data-monbis-theme="dark"] #reportRecoveryDetail .mb-detail-mini tbody td { background:#111827; color:#d4d4d8; }
  :root[data-monbis-theme="dark"] #reportRecoveryDetail .mb-detail-mini tbody tr:nth-child(even) td { background:#172033; }
  :root[data-monbis-theme="dark"] #reportRecoveryPage .mb-rec-metric--red .mb-rec-main,
  :root[data-monbis-theme="dark"] #reportRecoveryPage .mb-rec-value--red .mb-rec-main,
  :root[data-monbis-theme="dark"] #reportRecoveryPage .mb-rec-metric--blue .mb-rec-main,
  :root[data-monbis-theme="dark"] #reportRecoveryPage .mb-rec-value--blue .mb-rec-main,
  :root[data-monbis-theme="dark"] #reportRecoveryPage .mb-rec-metric--amber .mb-rec-main,
  :root[data-monbis-theme="dark"] #reportRecoveryPage .mb-rec-value--amber .mb-rec-main,
  :root[data-monbis-theme="dark"] #reportRecoveryPage .mb-rec-metric--green .mb-rec-main,
  :root[data-monbis-theme="dark"] #reportRecoveryPage .mb-rec-value--green .mb-rec-main,
  :root[data-monbis-theme="dark"] #reportRecoveryPage .mb-rec-metric--cyan .mb-rec-main,
  :root[data-monbis-theme="dark"] #reportRecoveryPage .mb-rec-value--cyan .mb-rec-main { color:#f4f4f5; }
  :root[data-monbis-theme="dark"] #reportRecoveryPage .mb-rec-metric:hover .mb-rec-main { color:#fff; }
  :root[data-monbis-theme="dark"] #reportRecoveryPage .report-recovery__filter-toggle { border-color:#475569; background:#0b1220; color:#cbd5e1; box-shadow:none; }
  :root[data-monbis-theme="dark"] #reportRecoveryPage .report-recovery__filter-toggle:hover,
  :root[data-monbis-theme="dark"] #reportRecoveryPage .report-recovery__filter-toggle.is-active { border-color:#60a5fa; background:#172554; color:#bfdbfe; }
  :root[data-monbis-theme="dark"] #reportRecoveryPage .report-recovery__title-line .report-recovery__info:hover { color:#f4f4f5; }
  :root[data-monbis-theme="dark"] #reportRecoveryPage .mb-table thead th { border-right-color:#475569 !important; border-bottom-color:#475569 !important; }
  :root[data-monbis-theme="dark"] #reportRecoveryPage .mb-table thead th,
  :root[data-monbis-theme="dark"] #reportRecoveryPage .mb-table thead .mb-sticky-left,
  :root[data-monbis-theme="dark"] #reportRecoveryPage .mb-table thead .mb-sticky-left-2,
  :root[data-monbis-theme="dark"] #reportRecoveryPage .mb-table .mb-group { box-shadow:0 1px 0 #475569; }
  :root[data-monbis-theme="dark"] #reportRecoveryPage .mb-table .mb-total-row td,
  :root[data-monbis-theme="dark"] #reportRecoveryPage .mb-table .mb-total-row td.mb-sticky-left,
  :root[data-monbis-theme="dark"] #reportRecoveryPage .mb-table .mb-total-row td.mb-sticky-left-2 { box-shadow:0 4px 8px rgba(0,0,0,.18); }
  :root[data-monbis-theme="dark"] #reportRecoveryPage .mb-table td.mb-code,
  :root[data-monbis-theme="dark"] #reportRecoveryPage .mb-table td.mb-name { color:#f4f4f5 !important; }
  :root[data-monbis-theme="dark"] #reportRecoveryPage .mb-table .mb-sticky-left-2::after { background:#475569; }
  :root[data-monbis-theme="dark"] #reportRecoveryNavbarFilterPanel .report-recovery-filter-export { border-color:#475569; background:#111827; color:#cbd5e1; }
  :root[data-monbis-theme="dark"] #reportRecoveryNavbarFilterPanel .report-recovery-filter-actions { border-top-color:#334155; }
  :root[data-monbis-theme="dark"] #reportRecoveryNavbarFilterPanel .report-recovery-filter-export:hover { border-color:#60a5fa; background:#172554; color:#bfdbfe; }
  :root[data-monbis-theme="dark"] #reportRecoveryNavbarFilterPanel .report-recovery-filter-apply { border-color:#2563eb; background:#2563eb; color:#fff; }
  :root[data-monbis-theme="dark"] #reportRecoveryNavbarFilterPanel .report-recovery-filter-apply:hover { border-color:#1d4ed8; background:#1d4ed8; }
  :root[data-monbis-theme="dark"] #reportRecoveryNavbarFilterPanel .dashboard-navbar-filter__field input,
  :root[data-monbis-theme="dark"] #reportRecoveryNavbarFilterPanel .dashboard-navbar-filter__field select,
  :root[data-monbis-theme="dark"] #reportRecoveryNavbarFilterPanel #reportRecoveryAreaSearch { border-color:#475569; background:#111827; color:#e2e8f0; }
  :root[data-monbis-theme="dark"] #reportRecoveryNavbarFilterPanel .report-recovery-area-combobox__options { border-color:#3f3f46; background:#18181b; box-shadow:0 8px 18px rgba(0,0,0,.35); }
  :root[data-monbis-theme="dark"] #reportRecoveryNavbarFilterPanel .report-recovery-area-combobox__option { color:#e4e4e7; }
  :root[data-monbis-theme="dark"] #reportRecoveryNavbarFilterPanel .report-recovery-area-combobox__option:hover,
  :root[data-monbis-theme="dark"] #reportRecoveryNavbarFilterPanel .report-recovery-area-combobox__option:focus-visible { background:#27272a; outline-color:#71717a; }
  :root[data-monbis-theme="dark"] #reportRecoveryNavbarFilterPanel .report-recovery-area-combobox__empty { color:#a1a1aa; }
  :root[data-monbis-theme="dark"] #reportRecoveryNavbarFilterPanel #reportRecoveryAreaSearch:focus { background:#0f172a; }
  :root[data-monbis-theme="dark"] #reportRecoveryPage .report-recovery__search-toggle,
  :root[data-monbis-theme="dark"] #reportRecoveryPage .report-recovery__search-close { color:#a1a1aa; }
  :root[data-monbis-theme="dark"] #reportRecoveryPage .report-recovery__search-toggle:hover,
  :root[data-monbis-theme="dark"] #reportRecoveryPage .report-recovery__search-close:hover { color:#f4f4f5; }
  @media (max-width:1023px) {
    #reportRecoveryPage .mb-report-toolbar__tools.has-search-open { grid-template-columns:minmax(132px,1fr) 34px; }
  }
  @media (max-width:767px) {
    #reportRecoveryPage { padding-top:8px !important; }
    #reportRecoveryPage .mb-report-toolbar__tools { grid-template-columns:repeat(2,29px); gap:4px; }
    #reportRecoveryPage .mb-report-toolbar__tools.has-search-open { grid-template-columns:minmax(148px,1fr) 29px; }
    #reportRecoveryPage .report-recovery__title-line { gap:5px; }
    #reportRecoveryPage .report-recovery__title-text { font-size:10.5px; }
    #reportRecoveryPage .report-recovery__subtitle { font-size:7.3px; line-height:1.15; }
    #reportRecoveryPage .report-recovery__filter-toggle,
    #reportRecoveryPage .report-recovery__search-toggle,
    #reportRecoveryPage .report-recovery__search-close { width:29px; height:29px; flex-basis:29px; }
    #reportRecoveryPage .report-recovery__filter-toggle svg,
    #reportRecoveryPage .report-recovery__search-toggle svg,
    #reportRecoveryPage .report-recovery__search-close svg { width:15px; height:15px; }
    #reportRecoveryPage .report-recovery__search-control { width:29px; }
    #reportRecoveryPage .report-recovery__search-control.is-open { width:auto; }
    #reportRecoveryPage .report-recovery__search-control .mb-search { width:min(148px,calc(100vw - 98px)); min-width:0; }
    #reportRecoveryNavbarFilterPanel { width:calc(100vw - 16px); max-width:460px; padding:12px; }
    #reportRecoveryPage .mb-table { min-width:1060px; }
    #reportRecoveryPage .mb-table tbody td.mb-name { vertical-align:top !important; padding-top:4px !important; padding-left:7px !important; line-height:1.1; }
    #reportRecoveryPage .mb-table-wrap { -webkit-overflow-scrolling:auto; }
    #reportRecoveryDetail .mb-summary-card { min-width:0; }
  }
  @media (prefers-reduced-motion:reduce) {
    #reportRecoveryPage *, #reportRecoveryNavbarFilterPanel * { scroll-behavior:auto !important; transition-duration:.01ms !important; animation-duration:.01ms !important; }
  }
</style>

<script>
(function () {
  const API_NPL = './api/npl/';
  const API_DATE = './api/date/';
  const API_KODE = './api/kode/';
  const ICON_EXCEL = <?= json_encode(mb_svg('excel'), JSON_UNESCAPED_SLASHES) ?>;
  const CAN_EXPORT_RECOVERY = <?= $canExportRecovery ? 'true' : 'false' ?>;
  const CAN_EXPORT_RECOVERY_DETAIL = <?= $canExportRecoveryDetail ? 'true' : 'false' ?>;
  const KORWIL = [
    { key:'SEMARANG', label:'Korwil Semarang' },
    { key:'SOLO', label:'Korwil Solo' },
    { key:'BANYUMAS', label:'Korwil Banyumas' },
    { key:'PEKALONGAN', label:'Korwil Pekalongan' }
  ];

  const state = {
    rows: [],
    total: null,
    kantor: [],
    userKode: '000',
    scope: 'konsolidasi',
    abort: null,
    detailRows: [],
    detailType: '',
    detailKode: '',
    detailKind: 'all',
    detailPage: 1,
    detailPageSize: 20,
    detailTotalRows: 0,
    detailSummary: null,
    detailAbort: null,
    appliedFilters: { closing_date:'', harian_date:'', nominal_field:'saldo_bank', area:'ALL' },
    sort: { column:'kode', direction:'asc' }
  };

  const el = id => document.getElementById(id);
  const ui = () => window.MonbisUI || {};
  const num = value => Number(value || 0);
  const esc = value => ui().escape ? MonbisUI.escape(value) : String(value ?? '');
  const fmt = value => ui().fmt ? MonbisUI.fmt(value) : new Intl.NumberFormat('id-ID').format(num(value));
  const fmt2 = value => ui().fmt2 ? MonbisUI.fmt2(value) : new Intl.NumberFormat('id-ID', { minimumFractionDigits:2, maximumFractionDigits:2 }).format(num(value));
  const codeNumber = value => Number(String(value ?? '').replace(/\D/g, '') || 0);
  const fmtDate = value => {
    if (!value) return '-';
    const d = new Date(String(value).length === 10 ? value + 'T00:00:00' : value);
    if (Number.isNaN(d.getTime())) return '-';
    return String(d.getDate()).padStart(2, '0') + '/' + String(d.getMonth() + 1).padStart(2, '0') + '/' + d.getFullYear();
  };
  const fmtDay = value => {
    if (!value) return '-';
    const d = new Date(String(value).length === 10 ? value + 'T00:00:00' : value);
    if (Number.isNaN(d.getTime())) return '-';
    return String(d.getDate()).padStart(2, '0');
  };

  function currentUserKode() {
    const user = (typeof window.getUser === 'function' && window.getUser()) || {};
    const raw = user.kode_kantor || user.kode || user.kantor || '000';
    const kode = String(raw || '000').padStart(3, '0');
    return kode === '099' ? '000' : kode;
  }

  function readDevReportUser() {
    if (typeof window.getUser === 'function') {
      const direct = window.getUser();
      if (direct) return direct;
    }
    for (const key of ['dpk_user', 'app_user', 'user']) {
      try {
        const parsed = JSON.parse(localStorage.getItem(key) || 'null');
        if (parsed) return parsed;
      } catch (error) {}
    }
    return null;
  }

  function canAccessDevReport(user) {
    const fields = [user?.job_position, user?.unit_kerja, user?.branch_name, user?.role]
      .map(value => String(value || '').toLowerCase());
    return fields.some(value => value.includes('divisi operasional')) || fields.includes('dev');
  }

  function canExportRecovery(permission) {
    return permission === 'can_export_detail' ? CAN_EXPORT_RECOVERY_DETAIL : CAN_EXPORT_RECOVERY;
  }

  async function ensureDevReportAccess() {
    for (let i = 0; i < 15; i += 1) {
      const user = readDevReportUser();
      if (user) {
        if (canAccessDevReport(user)) return true;
        el('reportRecoveryPage').innerHTML = '<section class="mb-report-card mb-dev-denied"><strong>Akses khusus Divisi Operasional</strong><span>Halaman ini masih dalam area review component report.</span></section>';
        return false;
      }
      await new Promise(resolve => setTimeout(resolve, 200));
    }
    return true;
  }

  function rowCode(row) {
    return String(row?.kode_cabang || row?.kode_unit || '').padStart(state.scope === 'cabang' ? 6 : 3, '0');
  }

  function rowName(row) {
    return row?.nama_kantor || row?.nama_unit || '-';
  }

  function totalRecovery(row) {
    return num(row?.total_recovery || (num(row?.baki_debet_lunas) + num(row?.baki_debet_backflow) + num(row?.baki_debet_angsuran_npl)));
  }

  function totalRecoveryNoa(row) {
    return num(row?.total_noa_recovery || (num(row?.noa_lunas) + num(row?.noa_backflow) + num(row?.noa_angsuran_npl)));
  }

  // Alias fallback menjaga FE tetap kompatibel jika nama field API dirapikan nanti.
  function oscClosing(row) {
    return num(row?.osc_npl_closing ?? row?.npl_closing);
  }

  function oscActual(row) {
    return num(row?.osc_npl_actual ?? row?.npl_harian ?? row?.npl_closing);
  }

  function oscDelta(row) {
    return num(row?.selisih_os_npl ?? (oscActual(row) - oscClosing(row)));
  }

  function flowRatio(row) {
    const base = oscClosing(row);
    return base > 0 ? (num(row?.baki_debet_flow_npl) / base) * 100 : 0;
  }

  function metric(nom, noa, type, kode, tone) {
    if (num(nom) <= 0 && num(noa) <= 0) {
      return '<span class="mb-rec-empty">-<span class="mb-subvalue">0 NOA</span></span>';
    }
    return '<button type="button" class="mb-rec-metric mb-rec-metric--' + tone + '" data-type="' + esc(type) + '" data-kode="' + esc(kode) + '">' +
      '<span class="mb-rec-main">' + fmt(nom) + '</span><span class="mb-subvalue">' + fmt(noa) + ' NOA</span></button>';
  }

  function simpleMetric(nom, noa, tone) {
    if (num(nom) <= 0 && num(noa) <= 0) return '<span class="mb-rec-empty">-<span class="mb-subvalue">0 NOA</span></span>';
    return '<span class="mb-rec-value mb-rec-value--' + tone + '"><b class="mb-rec-main">' + fmt(nom) + '</b><span class="mb-subvalue">' + fmt(noa) + ' NOA</span></span>';
  }

  function netCell(value) {
    const n = num(value);
    const cls = n > 0 ? 'mb-negative' : (n < 0 ? 'mb-positive' : 'mb-muted');
    return '<span class="' + cls + '">' + (n > 0 ? '+' : '') + fmt(n) + '</span>';
  }

  function ratioCell(row) {
    const value = flowRatio(row);
    const cls = value <= 0 ? 'mb-pill--success' : (value > 7 ? 'mb-pill--danger' : 'mb-pill--neutral');
    return '<span class="mb-pill ' + cls + '">' + fmt2(value) + '%</span>';
  }

  function sortValue(row, column) {
    if (column === 'kode') return rowCode(row);
    if (column === 'kantor') return rowName(row);
    if (column === 'flow_npl') return row?.baki_debet_flow_npl;
    if (column === 'lunas_npl') return row?.baki_debet_lunas;
    if (column === 'backflow') return row?.baki_debet_backflow;
    if (column === 'angsuran_npl') return row?.baki_debet_angsuran_npl;
    if (column === 'total_recovery') return totalRecovery(row);
    if (column === 'flow_ratio') return flowRatio(row);
    if (column === 'npl_closing') return oscClosing(row);
    if (column === 'npl_actual') return oscActual(row);
    if (column === 'osc_delta') return oscDelta(row);
    return row?.[column];
  }

  function sortRows(rows) {
    const column = state.sort.column;
    const dir = state.sort.direction === 'asc' ? 1 : -1;
    return rows.slice().sort((a, b) => {
      const av = sortValue(a, column);
      const bv = sortValue(b, column);
      if (column === 'kode' || column === 'kantor') {
        return String(av || '').localeCompare(String(bv || ''), 'id-ID', { numeric:true }) * dir;
      }
      return (num(av) - num(bv)) * dir;
    });
  }

  function updateSortIcons() {
    document.querySelectorAll('#reportRecoveryTable .mb-sort').forEach(th => {
      const icon = th.querySelector('.mb-sort-icon');
      const active = th.dataset.sort === state.sort.column;
      if (icon) {
        icon.classList.toggle('is-active', active);
        icon.classList.toggle('is-desc', active && state.sort.direction === 'desc');
      }
    });
  }

  function bindSortHeaders() {
    document.querySelectorAll('#reportRecoveryTable .mb-sort').forEach(th => {
      th.addEventListener('click', () => {
        const column = th.dataset.sort;
        state.sort.direction = state.sort.column === column && state.sort.direction === 'asc' ? 'desc' : 'asc';
        state.sort.column = column;
        renderRows();
      });
    });
    updateSortIcons();
  }

  async function fetchJson(url, payload, signal) {
    const response = await fetch(url, {
      method:'POST',
      headers:{ 'Content-Type':'application/json' },
      body:JSON.stringify(payload || {}),
      signal
    });
    const text = await response.text();
    let json = {};
    try { json = text ? JSON.parse(text) : {}; } catch (error) {
      throw new Error('Response bukan JSON: ' + text.slice(0, 120));
    }
    if (!response.ok) throw new Error(json.message || ('HTTP ' + response.status));
    return json;
  }

  function selectedAreaPayload(areaValue = state.appliedFilters.area) {
    const value = areaValue || 'ALL';
    const payload = {};
    state.scope = 'konsolidasi';
    if (value.startsWith('CAB-')) {
      payload.kode_kantor = value.replace('CAB-', '');
      state.scope = 'cabang';
    } else if (value.startsWith('KOR-')) {
      payload.korwil = value.replace('KOR-', '');
      state.scope = 'korwil';
    }
    return payload;
  }

  function buildAreaOptions() {
    const select = el('reportRecoveryArea');
    if (!select) return;

    if (state.userKode !== '000') {
      const found = state.kantor.find(item => String(item.kode_kantor || '').padStart(3, '0') === state.userKode);
      select.innerHTML = '<option value="CAB-' + state.userKode + '">' + state.userKode + ' - ' + esc(found?.nama_kantor || 'Cabang') + '</option>';
      select.disabled = true;
      state.appliedFilters.area = 'CAB-' + state.userKode;
      syncRecoveryAreaSearch();
      return;
    }

    let html = '<option value="ALL">Konsolidasi</option>';
    KORWIL.forEach(item => { html += '<option value="KOR-' + item.key + '">' + item.label + '</option>'; });
    state.kantor
      .filter(item => String(item.kode_kantor || '').padStart(3, '0') !== '000')
      .sort((a, b) => String(a.kode_kantor).localeCompare(String(b.kode_kantor), 'id-ID', { numeric:true }))
      .forEach(item => {
        const kode = String(item.kode_kantor || '').padStart(3, '0');
        html += '<option value="CAB-' + kode + '">' + kode + ' - ' + esc(item.nama_kantor || 'Cabang') + '</option>';
      });
    select.innerHTML = html;
    if ([...select.options].some(option => option.value === state.appliedFilters.area)) select.value = state.appliedFilters.area;
    syncRecoveryAreaSearch();
  }

  function syncRecoveryAreaSearch() {
    const select = el('reportRecoveryArea');
    const combo = el('reportRecoveryAreaCombo');
    const search = el('reportRecoveryAreaSearch');
    const searchable = Boolean(select && select.options.length > 10 && state.userKode === '000');
    combo?.toggleAttribute('hidden', !searchable);
    if (select) select.hidden = searchable;
    if (searchable && search && select) search.value = select.selectedOptions[0]?.textContent || '';
  }

  function renderRecoveryAreaOptions() {
    const select = el('reportRecoveryArea');
    const search = el('reportRecoveryAreaSearch');
    const list = el('reportRecoveryAreaOptions');
    if (!select || !search || !list) return;
    const query = search.value.trim().toLocaleLowerCase('id-ID');
    if (!query) {
      list.innerHTML = '';
      list.hidden = true;
      search.setAttribute('aria-expanded', 'false');
      return;
    }
    const matches = [...select.options].filter(option => (option.textContent + ' ' + option.value).toLocaleLowerCase('id-ID').includes(query)).slice(0, 30);
    list.innerHTML = matches.length
      ? matches.map(option => '<button type="button" class="report-recovery-area-combobox__option" role="option" data-value="' + esc(option.value) + '">' + esc(option.textContent) + '</button>').join('')
      : '<div class="report-recovery-area-combobox__empty">Tidak ada kantor yang cocok.</div>';
    list.hidden = false;
    search.setAttribute('aria-expanded', 'true');
  }

  function chooseRecoveryArea(value) {
    const select = el('reportRecoveryArea');
    const search = el('reportRecoveryAreaSearch');
    const list = el('reportRecoveryAreaOptions');
    if (!select || !search || !list) return;
    select.value = value;
    search.value = select.selectedOptions[0]?.textContent || '';
    list.hidden = true;
    list.innerHTML = '';
    search.setAttribute('aria-expanded', 'false');
  }

  function updateRecoverySubtitle() {
    const subtitle = el('reportRecoverySubtitle');
    if (!subtitle) return;
    const selectedArea = [...(el('reportRecoveryArea')?.options || [])].find(option => option.value === state.appliedFilters.area);
    const areaLabel = (selectedArea?.textContent || 'Konsolidasi').replace(/^\d{3}\s*[-–]\s*/, '');
    const basis = state.appliedFilters.nominal_field === 'baki_debet' ? 'Baki Debet' : 'Saldo Bank';
    subtitle.textContent = [
      'Closing ' + fmtDate(state.appliedFilters.closing_date),
      'Actual ' + fmtDate(state.appliedFilters.harian_date),
      basis,
      areaLabel
    ].join(' · ');
  }

  function readRecoveryFilters() {
    return {
      closing_date:el('reportRecoveryClosing')?.value || '',
      harian_date:el('reportRecoveryActual')?.value || '',
      nominal_field:el('reportRecoveryNominal')?.value || 'saldo_bank',
      area:el('reportRecoveryArea')?.value || 'ALL'
    };
  }

  function prepareRecoveryToolbar() {
    const header = el('reportRecoveryHeader');
    const title = el('reportRecoveryTableTitle');
    if (!header || !title) return;
    const titleLine = document.createElement('span');
    titleLine.className = 'report-recovery__title-line';
    const titleText = document.createElement('span');
    titleText.className = 'report-recovery__title-text';
    titleText.textContent = title.textContent.trim();
    titleLine.append(titleText);
    const info = header.querySelector('.mb-info-button');
    if (info) {
      info.classList.add('report-recovery__info');
      titleLine.append(info);
    }
    const subtitle = header.querySelector('.mb-page-header__subtitle');
    if (subtitle) {
      subtitle.classList.add('report-recovery__subtitle');
      subtitle.id = 'reportRecoverySubtitle';
    }
    const tools = title.closest('.mb-report-toolbar')?.querySelector('.mb-report-toolbar__tools');
    const filterToggle = el('reportRecoveryNavbarFilterToggle');
    const filterPanel = el('reportRecoveryNavbarFilterPanel');
    const searchInput = el('reportRecoverySearch');
    const searchField = searchInput?.closest('.mb-search');
    if (tools && searchInput && searchField && !searchInput.dataset.disclosureReady) {
      const control = document.createElement('div');
      control.className = 'report-recovery__search-control';
      const toggle = document.createElement('button');
      toggle.type = 'button';
      toggle.className = 'report-recovery__search-toggle';
      toggle.setAttribute('aria-label', 'Buka pencarian kantor');
      toggle.setAttribute('aria-expanded', 'false');
      toggle.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.2 4.2"/></svg>';
      const close = document.createElement('button');
      close.type = 'button';
      close.className = 'report-recovery__search-close';
      close.setAttribute('aria-label', 'Tutup pencarian kantor');
      close.hidden = true;
      close.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>';
      searchField.hidden = true;
      searchInput.setAttribute('aria-label', searchInput.placeholder || 'Cari kantor');
      control.append(toggle, searchField, close);
      tools.prepend(control);
      const setSearchOpen = open => {
        control.classList.toggle('is-open', open);
        tools.classList.toggle('has-search-open', open);
        searchField.hidden = !open;
        close.hidden = !open;
        toggle.hidden = open;
        toggle.setAttribute('aria-expanded', String(open));
        if (open) searchInput.focus();
        else {
          searchInput.value = '';
          renderRows();
          toggle.focus();
        }
      };
      toggle.addEventListener('click', () => setSearchOpen(true));
      close.addEventListener('click', () => setSearchOpen(false));
      searchInput.addEventListener('keydown', event => {
        if (event.key === 'Escape') { event.preventDefault(); setSearchOpen(false); }
      });
      searchInput.dataset.disclosureReady = 'true';
    }
    if (filterToggle) {
      filterToggle.classList.add('report-recovery__filter-toggle');
      (tools || titleLine).append(filterToggle);
      filterToggle.hidden = false;
    }
    if (filterPanel && filterPanel.parentElement !== document.body) document.body.append(filterPanel);
    title.replaceChildren(titleLine);
    if (subtitle) title.append(subtitle);
    header.remove();
  }

  async function loadDates() {
    try {
      const response = await fetch(API_DATE);
      const json = await response.json();
      const data = json.data || {};
      el('reportRecoveryClosing').value = data.last_closing || '';
      el('reportRecoveryActual').value = data.last_created || '';
    } catch (error) {
      const today = new Date().toISOString().slice(0, 10);
      el('reportRecoveryClosing').value = today;
      el('reportRecoveryActual').value = today;
    }
  }

  async function loadKantor() {
    try {
      const json = await fetchJson(API_KODE, { type:'kode_kantor' });
      state.kantor = Array.isArray(json.data) ? json.data : [];
    } catch (error) {
      state.kantor = [];
    }
    buildAreaOptions();
  }

  function normalizeResponse(json) {
    let rows = [];
    let total = null;
    if (json?.data && json?.grand_total) {
      rows = Array.isArray(json.data?.data) ? json.data.data : (Array.isArray(json.data) ? json.data : []);
      total = json.grand_total;
    } else if (Array.isArray(json?.data)) {
      rows = json.data;
      total = rows.find(row => String(row.nama_kantor || row.nama_unit || '').toUpperCase().includes('TOTAL')) || null;
      rows = rows.filter(row => !String(row.nama_kantor || row.nama_unit || '').toUpperCase().includes('TOTAL'));
    }
    return { rows, total };
  }

  function renderInfo() {
    const total = state.total || {};
    const rec = totalRecovery(total);
    const flow = num(total.baki_debet_flow_npl);
    const net = oscDelta(total);
    if (el('reportRecoveryInfoRecovery')) el('reportRecoveryInfoRecovery').textContent = 'Rp ' + fmt(rec);
    if (el('reportRecoveryInfoFlow')) el('reportRecoveryInfoFlow').textContent = 'Rp ' + fmt(flow);
    if (el('reportRecoveryInfoNet')) {
      el('reportRecoveryInfoNet').textContent = (net > 0 ? '+Rp ' : 'Rp ') + fmt(net);
      el('reportRecoveryInfoNet').className = net > 0 ? 'mb-negative' : (net < 0 ? 'mb-positive' : '');
    }
  }

  function renderTotal() {
    const body = el('reportRecoveryTotal');
    const row = state.total;
    if (!body || !row) {
      if (body) body.innerHTML = '';
      return;
    }
    const kode = totalDetailKode();
    body.innerHTML = '<tr class="mb-total-row">' +
      '<td class="mb-code-col mb-sticky-left mb-code">ALL</td>' +
      '<td class="mb-sticky-left-2 mb-name" style="--mb-sticky-1:44px" title="GRAND TOTAL">GRAND TOTAL</td>' +
      '<td class="mb-num">' + fmt(oscClosing(row)) + '</td>' +
      '<td class="mb-num">' + simpleMetric(row.baki_debet_flow_npl, row.noa_flow_npl, 'red') + '</td>' +
      '<td class="mb-noa">' + ratioCell(row) + '</td>' +
      '<td class="mb-num">' + metric(row.baki_debet_lunas, row.noa_lunas, 'lunas', kode, 'blue') + '</td>' +
      '<td class="mb-num">' + metric(row.baki_debet_backflow, row.noa_backflow, 'backflow', kode, 'amber') + '</td>' +
      '<td class="mb-num">' + metric(row.baki_debet_angsuran_npl, row.noa_angsuran_npl, 'angsuran', kode, 'green') + '</td>' +
      '<td class="mb-num">' + metric(totalRecovery(row), totalRecoveryNoa(row), 'total_recovery', kode, 'cyan') + '</td>' +
      '<td class="mb-num">' + fmt(oscActual(row)) + '</td>' +
      '<td class="mb-num">' + netCell(oscDelta(row)) + '</td>' +
      '</tr>';
  }

  function visibleRows() {
    const q = String(el('reportRecoverySearch')?.value || '').trim().toLowerCase();
    let rows = [...state.rows];
    if (q) {
      rows = rows.filter(row => (rowCode(row) + ' ' + rowName(row)).toLowerCase().includes(q));
    }
    return sortRows(rows);
  }

  function renderRows() {
    const body = el('reportRecoveryBody');
    if (!body) return;
    const rows = visibleRows();
    if (!rows.length) {
      body.innerHTML = '<tr><td colspan="11" class="mb-empty">Tidak ada data recovery.</td></tr>';
      return;
    }

    body.innerHTML = rows.map(row => {
      const kode = rowCode(row);
      return '<tr>' +
        '<td class="mb-code-col mb-sticky-left mb-code">' + esc(kode) + '</td>' +
        '<td class="mb-sticky-left-2 mb-name" style="--mb-sticky-1:44px" title="' + esc(rowName(row)) + '">' + esc(rowName(row)) + '</td>' +
        '<td class="mb-num">' + fmt(oscClosing(row)) + '</td>' +
        '<td class="mb-num">' + simpleMetric(row.baki_debet_flow_npl, row.noa_flow_npl, 'red') + '</td>' +
        '<td class="mb-noa">' + ratioCell(row) + '</td>' +
        '<td class="mb-num">' + metric(row.baki_debet_lunas, row.noa_lunas, 'lunas', kode, 'blue') + '</td>' +
        '<td class="mb-num">' + metric(row.baki_debet_backflow, row.noa_backflow, 'backflow', kode, 'amber') + '</td>' +
        '<td class="mb-num">' + metric(row.baki_debet_angsuran_npl, row.noa_angsuran_npl, 'angsuran', kode, 'green') + '</td>' +
        '<td class="mb-num">' + metric(totalRecovery(row), totalRecoveryNoa(row), 'total_recovery', kode, 'cyan') + '</td>' +
        '<td class="mb-num">' + fmt(oscActual(row)) + '</td>' +
        '<td class="mb-num">' + netCell(oscDelta(row)) + '</td>' +
        '</tr>';
    }).join('');
    updateSortIcons();
  }

  async function loadRecovery() {
    if (state.abort) state.abort.abort();
    state.abort = new AbortController();
    MonbisUI.showLoading('reportRecoveryLoading', true);

    try {
      const payload = {
        type:'Recovery NPL',
        closing_date: state.appliedFilters.closing_date,
        harian_date: state.appliedFilters.harian_date,
        nominal_field: state.appliedFilters.nominal_field,
        ...selectedAreaPayload()
      };
      const json = await fetchJson(API_NPL, payload, state.abort.signal);
      const normalized = normalizeResponse(json);
      state.rows = normalized.rows;
      state.total = normalized.total;
      renderTotal();
      renderRows();
      renderInfo();
      updateRecoverySubtitle();
    } catch (error) {
      if (error.name !== 'AbortError') {
        console.error(error);
        el('reportRecoveryBody').innerHTML = '<tr><td colspan="11" class="mb-empty mb-negative">Gagal memuat data. Coba muat ulang halaman.</td></tr>';
      }
    } finally {
      MonbisUI.showLoading('reportRecoveryLoading', false);
    }
  }

  function totalDetailKode() {
    const area = state.appliedFilters.area || 'ALL';
    if (area.startsWith('CAB-')) return area.replace('CAB-', '');
    if (state.userKode !== '000') return state.userKode;
    return '000';
  }

  function buildDetailPayload(type, kode) {
    const payload = {
      type,
      closing_date: state.appliedFilters.closing_date,
      harian_date: state.appliedFilters.harian_date,
      nominal_field: state.appliedFilters.nominal_field
    };
    const clean = String(kode || '').trim();
    const area = state.appliedFilters.area || 'ALL';
    if (clean && clean !== '000' && clean.length > 3) {
      payload.kode_kantor = clean.substring(0, 3);
      payload.kode_kankas = clean;
    } else if (clean && clean !== '000' && clean !== 'ALL') {
      payload.kode_kantor = clean.padStart(3, '0');
    } else if (area.startsWith('CAB-')) {
      payload.kode_kantor = area.replace('CAB-', '');
    } else if (area.startsWith('KOR-')) {
      payload.korwil = area.replace('KOR-', '');
    }
    if (type === 'backflow') payload.jt_status = el('reportRecoveryDetailJt')?.value || 'all';
    return payload;
  }

  function detailTypeLabel(type) {
    if (type === 'lunas') return 'Lunas NPL';
    if (type === 'backflow') return 'Backflow';
    if (type === 'angsuran') return 'Angsuran NPL';
    if (type === 'flow_npl') return 'Flow NPL';
    return 'Total Recovery';
  }

  function recoveryKind(row) {
    const raw = String(row?.jenis_recovery || row?.status || row?.jt_status || '').toLowerCase();
    if (raw.includes('lunas')) return 'lunas';
    if (raw.includes('backflow')) return 'backflow';
    if (raw.includes('angsuran') || raw.includes('stay')) return 'angsuran';
    if (state.detailType === 'lunas') return 'lunas';
    if (state.detailType === 'backflow') return 'backflow';
    if (state.detailType === 'angsuran') return 'angsuran';
    return '';
  }

  function recoveryKindLabel(row) {
    const kind = recoveryKind(row);
    if (kind === 'lunas') return 'Lunas';
    if (kind === 'backflow') return 'Backflow';
    if (kind === 'angsuran') return 'Stay';
    return row?.jenis_recovery || '-';
  }

  function recoveryKindBadge(row) {
    return '<span class="mb-pill mb-pill--neutral">' + esc(recoveryKindLabel(row)) + '</span>';
  }

  function detailKindRows() {
    return [...state.detailRows];
  }

  function detailSearchRows() {
    return detailKindRows();
  }

  function statusBadge(status) {
    const raw = String(status || '-');
    const lower = raw.toLowerCase();
    const tone = (lower.includes('lunas') || lower.includes('sudah')) ? 'mb-pill--success' : (lower.includes('potensi') || lower.includes('belum') ? 'mb-pill--neutral' : 'mb-pill--danger');
    return '<span class="mb-pill ' + tone + '">' + esc(raw) + '</span>';
  }

  function detailDate(row) {
    return row?.tgl || row?.tanggal || row?.created || row?.tgl_jatuh_tempo;
  }

  function renderDetailFooter(totalRows, totalPages) {
    const footer = el('reportRecoveryDetailFooter');
    if (!footer) return;
    if (!totalRows) {
      footer.classList.add('is-hidden');
      footer.innerHTML = '';
      return;
    }
    footer.classList.remove('is-hidden');
    const from = ((state.detailPage - 1) * state.detailPageSize) + 1;
    const to = Math.min(totalRows, state.detailPage * state.detailPageSize);
    footer.innerHTML = '<div class="mb-detail-page-info">Data ' + fmt(from) + ' - ' + fmt(to) + ' dari ' + fmt(totalRows) + '</div>' +
      '<div class="mb-detail-page-actions">' +
        (canExportRecovery('can_export_detail') ? '<span class="mb-detail-footer-actions"><button type="button" class="mb-detail-footer-icon mb-detail-footer-icon--export" id="reportRecoveryDetailExport" title="Ekspor detail Excel" aria-label="Ekspor detail Excel">' + ICON_EXCEL + '</button></span>' : '') +
        '<span class="mb-detail-pagination"><button type="button" class="mb-detail-page-btn" id="reportRecoveryDetailPrev" ' + (state.detailPage <= 1 ? 'disabled' : '') + '>&lsaquo; Prev</button>' +
        '<span class="mb-detail-page-status">Hal ' + fmt(state.detailPage) + ' / ' + fmt(totalPages) + '</span>' +
        '<button type="button" class="mb-detail-page-btn" id="reportRecoveryDetailNext" ' + (state.detailPage >= totalPages ? 'disabled' : '') + '>Next &rsaquo;</button></span>' +
      '</div>';
    el('reportRecoveryDetailExport')?.addEventListener('click', exportDetailExcel);
    el('reportRecoveryDetailPrev')?.addEventListener('click', () => {
      if (state.detailPage > 1) {
        loadDetailPage(state.detailPage - 1);
      }
    });
    el('reportRecoveryDetailNext')?.addEventListener('click', () => {
      if (state.detailPage < totalPages) {
        loadDetailPage(state.detailPage + 1);
      }
    });
  }

  function renderDetailMobile(rows) {
    const mobile = el('reportRecoveryDetailMobile');
    if (!mobile) return;
    if (!rows.length) {
      mobile.innerHTML = '<div class="mb-empty">Detail tidak ditemukan.</div>';
      return;
    }
    mobile.innerHTML = rows.map(row => {
      const status = state.detailType === 'lunas' ? 'Lunas' : (row.jt_status || row.status || row.jenis_recovery);
      return '<article class="mb-detail-card">' +
        '<div class="mb-detail-card__head"><div class="mb-detail-card__identity">' +
          '<div class="mb-detail-card__name">' + esc(row.nama_nasabah || '-') + '</div>' +
          '<div class="mb-detail-card__meta">' + esc(row.no_rekening || row.rekening || '-') + '</div>' +
        '</div>' + statusBadge(status) + '</div>' +
        '<div class="mb-detail-card__metrics">' +
          '<div class="mb-detail-card__metric"><span>Baki Debet</span><strong>' + fmt(row.baki_debet) + '</strong></div>' +
          '<div class="mb-detail-card__metric"><span>Recovery</span><strong class="mb-positive">' + fmt(row.recovery_nominal || row.nominal || 0) + '</strong></div>' +
          '<div class="mb-detail-card__metric"><span>Jenis</span><strong>' + esc(recoveryKindLabel(row)) + '</strong></div>' +
          '<div class="mb-detail-card__metric"><span>Kolek</span><strong>' + esc(row.kolek || '-') + ' / ' + esc(row.kolek_update || '-') + '</strong></div>' +
          '<div class="mb-detail-card__metric"><span>Tanggal</span><strong>' + fmtDay(detailDate(row)) + '</strong></div>' +
          '<div class="mb-detail-card__metric"><span>Tgl Bayar</span><strong>' + fmtDate(row.tgl_trans || row.tgl_bayar) + '</strong></div>' +
          '<div class="mb-detail-card__metric"><span>Angsuran Pokok</span><strong>' + fmt(row.angsuran_pokok || row.nominal_pokok || 0) + '</strong></div>' +
          '<div class="mb-detail-card__metric"><span>Angsuran Bunga</span><strong>' + fmt(row.angsuran_bunga || row.nominal_bunga || 0) + '</strong></div>' +
        '</div></article>';
    }).join('');
  }

  function renderDetail() {
    const body = el('reportRecoveryDetailBody');
    const summary = el('reportRecoveryDetailSummary');
    const rows = detailSearchRows();
    const total = state.detailSummary || {};
    const totalPages = Math.max(1, Math.ceil(state.detailTotalRows / state.detailPageSize));

    if (summary) {
      summary.classList.remove('is-hidden');
      summary.innerHTML = '<div class="mb-summary-card"><div class="mb-summary-card__label">Total Debitur</div><div class="mb-summary-card__value">' + fmt(total.debitur) + '</div></div>' +
        '<div class="mb-summary-card"><div class="mb-summary-card__label">Recovery</div><div class="mb-summary-card__value">Rp ' + fmt(total.recovery) + '</div></div>' +
        '<div class="mb-summary-card"><div class="mb-summary-card__label">Baki Debet</div><div class="mb-summary-card__value">Rp ' + fmt(total.baki_debet) + '</div></div>' +
        '<div class="mb-summary-card"><div class="mb-summary-card__label">Pokok + Bunga</div><div class="mb-summary-card__value">Rp ' + fmt(num(total.pokok) + num(total.bunga)) + '</div></div>';
    }

    if (!rows.length) {
      body.innerHTML = '<div class="mb-empty">Detail tidak ditemukan.</div>';
      renderDetailMobile([]);
      renderDetailFooter(state.detailTotalRows, totalPages);
      return;
    }

    const pageRows = rows;
    renderDetailMobile(pageRows);

    body.innerHTML = '<table class="mb-table mb-detail-mini"><thead><tr>' +
      '<th>Rekening</th><th>Nama Nasabah</th><th>Baki Debet</th><th>Recovery</th><th>Jenis</th><th>Kolek</th><th>Status</th><th>Tgl</th><th>Tgl Bayar</th><th>Angs. Pokok</th><th>Angs. Bunga</th>' +
      '</tr></thead><tbody>' + pageRows.map(row => {
        const status = state.detailType === 'lunas' ? 'Lunas' : (row.jt_status || row.status || row.jenis_recovery);
        const tanggal = detailDate(row);
        return '<tr>' +
          '<td class="mb-code">' + esc(row.no_rekening || row.rekening || '-') + '</td>' +
          '<td class="mb-name" title="' + esc(row.nama_nasabah || '-') + '">' + esc(row.nama_nasabah || '-') + '</td>' +
          '<td class="mb-text-right">' + fmt(row.baki_debet) + '</td>' +
          '<td class="mb-text-right mb-positive">' + fmt(row.recovery_nominal || row.nominal || 0) + '</td>' +
          '<td class="mb-text-center">' + recoveryKindBadge(row) + '</td>' +
          '<td class="mb-text-center">' + esc(row.kolek || '-') + ' / ' + esc(row.kolek_update || '-') + '</td>' +
          '<td class="mb-text-center">' + statusBadge(status) + '</td>' +
          '<td class="mb-text-center">' + fmtDay(tanggal) + '</td>' +
          '<td class="mb-text-center">' + fmtDate(row.tgl_trans || row.tgl_bayar) + '</td>' +
          '<td class="mb-text-right">' + fmt(row.angsuran_pokok || row.nominal_pokok || 0) + '</td>' +
          '<td class="mb-text-right">' + fmt(row.angsuran_bunga || row.nominal_bunga || 0) + '</td>' +
        '</tr>';
      }).join('') + '</tbody></table>';
    renderDetailFooter(state.detailTotalRows, totalPages);
    const content = body.closest('.mb-detail-content');
    if (content) content.scrollTop = 0;
  }

  async function openDetail(type, kode) {
    state.detailType = type;
    state.detailKode = kode;
    const title = el('reportRecoveryDetailTitle');
    const subtitle = el('reportRecoveryDetailSubtitle');
    if (title) title.textContent = detailTypeLabel(type);
    if (subtitle) subtitle.textContent = 'Kode ' + kode + ' · Actual ' + fmtDate(state.appliedFilters.harian_date);
    if (el('reportRecoveryDetailSearch')) el('reportRecoveryDetailSearch').value = '';
    state.detailPage = 1;
    state.detailKind = 'all';
    state.detailTotalRows = 0;
    state.detailSummary = null;
    const kind = el('reportRecoveryDetailKind');
    if (kind) kind.value = 'all';
    if (kind) kind.classList.toggle('is-hidden', type !== 'total_recovery');
    if (kind) kind.closest('.mb-field')?.classList.toggle('is-hidden', type !== 'total_recovery');
    const jt = el('reportRecoveryDetailJt');
    if (jt) jt.classList.toggle('is-hidden', type !== 'backflow');
    if (jt) jt.closest('.mb-field')?.classList.toggle('is-hidden', type !== 'backflow');

    MonbisUI.closeMobileFilter('reportRecoveryDetailFilters');
    MonbisUI.openModal('reportRecoveryDetail');
    el('reportRecoveryDetailBody').innerHTML = '<div class="mb-empty">Memuat detail debitur...</div>';
    el('reportRecoveryDetailMobile').innerHTML = '<div class="mb-empty">Memuat detail debitur...</div>';
    renderDetailFooter(0, 1);
    await loadDetailPage(1);
  }

  async function loadDetailPage(page) {
    if (state.detailAbort) state.detailAbort.abort();
    state.detailAbort = new AbortController();
    state.detailPage = Math.max(1, Number(page) || 1);
    const body = el('reportRecoveryDetailBody');
    const mobile = el('reportRecoveryDetailMobile');
    if (body) body.innerHTML = '<div class="mb-empty">Memuat detail debitur...</div>';
    if (mobile) mobile.innerHTML = '<div class="mb-empty">Memuat detail debitur...</div>';
    try {
      const payload = {
        ...buildDetailPayload(state.detailType, state.detailKode),
        page:state.detailPage,
        limit:state.detailPageSize,
        detail_kind:state.detailType === 'total_recovery' ? (el('reportRecoveryDetailKind')?.value || 'all') : 'all',
        search:String(el('reportRecoveryDetailSearch')?.value || '').trim()
      };
      const json = await fetchJson(API_NPL, payload, state.detailAbort.signal);
      const result = json?.data || {};
      state.detailRows = Array.isArray(result.rows) ? result.rows : [];
      state.detailTotalRows = Math.max(0, Number(result.total_rows) || 0);
      state.detailSummary = result.summary || {};
      state.detailPage = Math.max(1, Number(result.page) || state.detailPage);
      renderDetail();
    } catch (error) {
      if (error.name === 'AbortError') return;
      console.error(error);
      state.detailRows = [];
      state.detailTotalRows = 0;
      state.detailSummary = null;
      if (body) body.innerHTML = '<div class="mb-empty mb-negative">Gagal mengambil detail.</div>';
      if (mobile) mobile.innerHTML = '<div class="mb-empty mb-negative">Gagal mengambil detail.</div>';
      renderDetailFooter(0, 1);
    }
  }

  async function exportExcel() {
    if (!canExportRecovery('can_export')) return;
    const button = el('reportRecoveryExport');
    if (button) button.disabled = true;
    try {
      const payload = {
        type:'Recovery NPL',
        export_action:'recovery_rekap',
        closing_date:state.appliedFilters.closing_date,
        harian_date:state.appliedFilters.harian_date,
        nominal_field:state.appliedFilters.nominal_field,
        ...selectedAreaPayload()
      };
      const result = normalizeResponse(await fetchJson(API_NPL, payload));
      const rows = result.rows;
      if (!rows.length) return;
      const allRows = result.total ? [{ ...result.total, kode_cabang:'ALL', nama_kantor:'TOTAL' }, ...rows] : rows;
      let html = '<table border="1"><thead><tr><th>Kode</th><th>Nama Kantor</th><th>OSC NPL Closing</th><th>NOA Flow PAR</th><th>Baki Debet Flow PAR</th><th>% Flow PAR</th><th>NOA Lunas</th><th>Lunas</th><th>NOA Backflow</th><th>OSC Backflow</th><th>NOA Angsuran</th><th>Angsuran</th><th>Total NOA Recovery</th><th>Total Recovery</th><th>OSC NPL Actual</th><th>-/+ OSC NPL</th></tr></thead><tbody>';
      allRows.forEach(row => {
        html += '<tr>' +
          '<td style="mso-number-format:\'\\@\'">' + esc(row.kode_cabang || row.kode_unit || '') + '</td>' +
          '<td>' + esc(row.nama_kantor || row.nama_unit || '') + '</td>' +
          '<td>' + oscClosing(row) + '</td>' +
          '<td>' + num(row.noa_flow_npl) + '</td><td>' + num(row.baki_debet_flow_npl) + '</td><td>' + flowRatio(row).toFixed(2) + '%</td>' +
          '<td>' + num(row.noa_lunas) + '</td><td>' + num(row.baki_debet_lunas) + '</td>' +
          '<td>' + num(row.noa_backflow) + '</td><td>' + num(row.baki_debet_backflow) + '</td>' +
          '<td>' + num(row.noa_angsuran_npl) + '</td><td>' + num(row.baki_debet_angsuran_npl) + '</td>' +
          '<td>' + totalRecoveryNoa(row) + '</td><td>' + totalRecovery(row) + '</td>' +
          '<td>' + oscActual(row) + '</td><td>' + oscDelta(row) + '</td>' +
        '</tr>';
      });
      html += '</tbody></table>';
      downloadExcel(html, 'Report_Recovery_NPL_' + (state.appliedFilters.harian_date || 'data') + '.xls');
    } catch (error) {
      console.error(error);
      alert(error.message || 'Ekspor rekap gagal.');
    } finally {
      if (button) button.disabled = false;
    }
  }

  async function exportDetailExcel() {
    if (!canExportRecovery('can_export_detail')) return;
    const button = el('reportRecoveryDetailExport');
    if (button) button.disabled = true;
    try {
      const payload = {
        ...buildDetailPayload(state.detailType, state.detailKode),
        export_action:'recovery_detail'
      };
      const response = await fetchJson(API_NPL, payload);
      const allRows = Array.isArray(response.data) ? response.data : [];
      const kind = state.detailType === 'total_recovery' ? (el('reportRecoveryDetailKind')?.value || 'all') : 'all';
      const rows = kind === 'all' ? allRows : allRows.filter(row => recoveryKind(row) === kind);
      if (!rows.length) return;
      let html = '<table border="1"><thead><tr><th>Rekening</th><th>Nama Nasabah</th><th>Baki Debet</th><th>Recovery</th><th>Jenis</th><th>Kolek</th><th>Kolek Update</th><th>Status</th><th>Tgl</th><th>Tgl Bayar</th><th>Angsuran Pokok</th><th>Angsuran Bunga</th></tr></thead><tbody>';
      rows.forEach(row => {
        const status = state.detailType === 'lunas' ? 'Lunas' : (row.jt_status || row.status || row.jenis_recovery || '');
        html += '<tr>' +
          '<td style="mso-number-format:\'\\@\'">' + esc(row.no_rekening || row.rekening || '') + '</td>' +
          '<td>' + esc(row.nama_nasabah || '') + '</td>' +
          '<td>' + num(row.baki_debet) + '</td>' +
          '<td>' + num(row.recovery_nominal || row.nominal || 0) + '</td>' +
          '<td>' + esc(recoveryKindLabel(row)) + '</td>' +
          '<td>' + esc(row.kolek || '') + '</td>' +
          '<td>' + esc(row.kolek_update || '') + '</td>' +
          '<td>' + esc(status) + '</td>' +
          '<td>' + esc(fmtDay(detailDate(row))) + '</td>' +
          '<td>' + esc(fmtDate(row.tgl_trans || row.tgl_bayar)) + '</td>' +
          '<td>' + num(row.angsuran_pokok || row.nominal_pokok || 0) + '</td>' +
          '<td>' + num(row.angsuran_bunga || row.nominal_bunga || 0) + '</td>' +
        '</tr>';
      });
      html += '</tbody></table>';
      downloadExcel(html, 'Detail_Recovery_NPL_' + detailTypeLabel(state.detailType).replace(/\s+/g, '_') + '_' + (state.appliedFilters.harian_date || 'data') + '.xls');
    } catch (error) {
      console.error(error);
      alert(error.message || 'Ekspor detail gagal.');
    } finally {
      if (button) button.disabled = false;
    }
  }

  function downloadExcel(html, filename) {
    const blob = new Blob([html], { type:'application/vnd.ms-excel' });
    const url = URL.createObjectURL(blob);
    const anchor = document.createElement('a');
    anchor.href = url;
    anchor.download = filename;
    document.body.appendChild(anchor);
    anchor.click();
    anchor.remove();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
  }

  async function init() {
    if (!(await ensureDevReportAccess())) return;
    prepareRecoveryToolbar();
    state.userKode = currentUserKode();
    await Promise.all([loadDates(), loadKantor()]);
    state.appliedFilters = readRecoveryFilters();
    updateRecoverySubtitle();

    const areaSearch = el('reportRecoveryAreaSearch');
    const areaOptions = el('reportRecoveryAreaOptions');
    areaSearch?.addEventListener('focus', () => areaSearch.select());
    areaSearch?.addEventListener('input', renderRecoveryAreaOptions);
    areaSearch?.addEventListener('keydown', event => {
      const first = areaOptions?.querySelector('[role="option"]');
      if ((event.key === 'ArrowDown' || event.key === 'Enter') && first) {
        event.preventDefault();
        first.focus();
      } else if (event.key === 'Escape' && areaOptions && !areaOptions.hidden) {
        event.preventDefault();
        event.stopPropagation();
        areaOptions.hidden = true;
        areaSearch.setAttribute('aria-expanded', 'false');
      }
    });
    areaOptions?.addEventListener('click', event => {
      const option = event.target.closest('[role="option"][data-value]');
      if (option) chooseRecoveryArea(option.dataset.value);
    });
    areaOptions?.addEventListener('keydown', event => {
      const options = Array.from(areaOptions.querySelectorAll('[role="option"]'));
      const current = options.indexOf(document.activeElement);
      const next = event.key === 'ArrowDown' ? current + 1 : event.key === 'ArrowUp' ? current - 1 : -1;
      if (next >= 0 && next < options.length) { event.preventDefault(); options[next].focus(); }
      else if (event.key === 'Escape') {
        event.preventDefault();
        event.stopPropagation();
        areaOptions.hidden = true;
        areaSearch?.setAttribute('aria-expanded', 'false');
        areaSearch?.focus();
      } else if (event.key === 'Enter' && current >= 0) {
        event.preventDefault();
        chooseRecoveryArea(options[current].dataset.value);
        areaSearch?.focus();
      }
    });
    el('reportRecoveryArea')?.addEventListener('change', syncRecoveryAreaSearch);
    document.addEventListener('click', event => {
      if (event.target instanceof Element && event.target.closest('#reportRecoveryAreaCombo')) return;
      if (areaOptions) areaOptions.hidden = true;
      areaSearch?.setAttribute('aria-expanded', 'false');
    });

    el('reportRecoverySearch')?.addEventListener('input', MonbisUI.debounce(renderRows, 180));
    el('reportRecoveryExport')?.addEventListener('click', exportExcel);
    el('reportRecoveryDetailSearch')?.addEventListener('input', MonbisUI.debounce(() => {
      loadDetailPage(1);
    }, 120));
    el('reportRecoveryDetailJt')?.addEventListener('change', () => loadDetailPage(1));
    el('reportRecoveryDetailKind')?.addEventListener('change', () => {
      loadDetailPage(1);
    });

    const filterPanel = el('reportRecoveryNavbarFilterPanel');
    const filterToggle = el('reportRecoveryNavbarFilterToggle');
    const positionFilter = () => {
      if (!filterPanel || !filterToggle || filterPanel.classList.contains('hidden')) return;
      const anchor = filterToggle.getBoundingClientRect();
      const margin = 12;
      const width = Math.min(filterPanel.offsetWidth, window.innerWidth - margin * 2);
      const left = Math.max(margin, Math.min(anchor.left, window.innerWidth - width - margin));
      const below = anchor.bottom + 8;
      const top = below + filterPanel.offsetHeight <= window.innerHeight - margin
        ? below
        : Math.max(margin, anchor.top - filterPanel.offsetHeight - 8);
      Object.assign(filterPanel.style, { position:'fixed', left:left + 'px', right:'auto', top:top + 'px' });
    };
    const setFilterOpen = open => {
      if (!filterPanel || !filterToggle) return;
      filterPanel.classList.toggle('hidden', !open);
      filterToggle.classList.toggle('is-active', open);
      filterToggle.setAttribute('aria-expanded', String(open));
      const label = open ? 'Tutup filter Recovery NPL' : 'Buka filter Recovery NPL';
      filterToggle.setAttribute('aria-label', label);
      filterToggle.title = label;
      if (open) positionFilter();
    };
    filterToggle?.addEventListener('click', () => setFilterOpen(filterPanel?.classList.contains('hidden')));
    el('reportRecoveryApplyFilter')?.addEventListener('click', async () => {
      const draft = readRecoveryFilters();
      if (!draft.closing_date) { el('reportRecoveryClosing')?.reportValidity(); return; }
      if (!draft.harian_date) { el('reportRecoveryActual')?.reportValidity(); return; }
      state.appliedFilters = draft;
      updateRecoverySubtitle();
      setFilterOpen(false);
      await loadRecovery();
    });
    document.addEventListener('click', event => {
      if (filterPanel?.classList.contains('hidden')) return;
      if (event.target instanceof Element && (event.target.closest('#reportRecoveryNavbarFilterPanel') || event.target.closest('#reportRecoveryNavbarFilterToggle'))) return;
      setFilterOpen(false);
    });
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape' && filterPanel && !filterPanel.classList.contains('hidden')) setFilterOpen(false);
    });
    window.addEventListener('resize', positionFilter);

    bindSortHeaders();
    el('reportRecoveryTable')?.addEventListener('click', event => {
      const btn = event.target.closest('[data-type][data-kode]');
      if (!btn) return;
      event.preventDefault();
      openDetail(btn.dataset.type, btn.dataset.kode);
    });
    loadRecovery();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
</script>
