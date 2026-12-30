<?php
require_once __DIR__ . '/../components/bootstrap.php';
mb_ui_assets('.');

$canExportFlowSummary = !empty($rbacInitialAccess['permissions']['page:report_flowpar']['can_export']);
$canExportFlowDetail = !empty($rbacInitialAccess['permissions']['page:report_flowpar']['can_export_detail']);

$flowHead = mb_build_grouped_thead([
    ['label'=>'Kode','class'=>'mb-code-col mb-sticky-left','sort'=>'kode','attrs'=>['style'=>'width:44px']],
    ['label'=>'Kantor','class'=>'mb-sticky-left-2 mb-text-left','sort'=>'kantor','attrs'=>['style'=>'--mb-sticky-1:44px;width:136px']],
    ['label'=>'Jatuh Tempo / Lainnya','class'=>'mb-group mb-group--blue','sort'=>'nom_jt_lain'],
    ['label'=>'DPD Pokok > 90','class'=>'mb-group mb-group--violet','sort'=>'nom_pokok_90'],
    ['label'=>'DPD Bunga > 90','class'=>'mb-group mb-group--amber','sort'=>'nom_bunga_90'],
    ['label'=>'DPD Pokok + Bunga > 90','class'=>'mb-group mb-group--red','sort'=>'nom_pokok_bunga_90'],
    ['label'=>'Total Flow','class'=>'mb-group mb-group--cyan','sort'=>'baki_debet_flow'],
]);

mb_render_report_page([
    'id'=>'reportFlowPage',
    'class'=>'mb-report-flowpar',
    'header'=>[
        'id'=>'reportFlowHeader',
        'hidden'=>true,
        'title'=>'Flow PAR',
        'subtitle'=>'Monitoring debitur yang berpindah ke kolektibilitas KL berdasarkan penyebab flow.',
        'icon'=>mb_svg('chart'),
        'info_modal_id'=>'reportFlowInfo',
        'actions'=>[],
    ],
    'toolbar'=>[
        'title'=>'Flow PAR',
        'title_id'=>'reportFlowTableTitle',
        'search'=>['id'=>'reportFlowSearch','placeholder'=>'Cari kode / kantor...'],
        'actions'=>[
            ['attrs'=>['id'=>'reportFlowFilterToggle','aria-expanded'=>'false','aria-controls'=>'reportFlowFilterPanel'],'tone'=>'neutral','icon'=>'filter','title'=>'Atur filter','aria_label'=>'Buka filter Flow PAR'],
        ],
    ],
    'table'=>[
        'wrapper_id'=>'reportFlowTableWrap',
        'table_id'=>'reportFlowTable',
        'loading_id'=>'reportFlowLoading',
        'loading_text'=>'Memuat data Flow PAR...',
        'class'=>'mb-flowpar-table',
        'colgroup_html'=>'<col style="width:44px"><col style="width:136px"><col style="width:128px"><col style="width:128px"><col style="width:128px"><col style="width:128px"><col style="width:138px">',
        'thead_html'=>$flowHead,
        'tbody_ids'=>['reportFlowTotal','reportFlowBody'],
    ],
]);

?>
<div id="reportFlowFilterPanel" class="dashboard-navbar-filter hidden" role="region" aria-label="Filter Flow PAR">
  <div class="dashboard-navbar-filter__fields" role="group" aria-label="Filter Flow PAR">
    <div class="dashboard-navbar-filter__field">
      <label for="reportFlowClosing">Closing (M-1)</label>
      <input type="date" id="reportFlowClosing" aria-label="Tanggal closing" required onclick="this.showPicker && this.showPicker()">
    </div>
    <div class="dashboard-navbar-filter__field">
      <label for="reportFlowActual">Actual (Harian)</label>
      <input type="date" id="reportFlowActual" aria-label="Tanggal actual harian" required onclick="this.showPicker && this.showPicker()">
    </div>
    <div class="dashboard-navbar-filter__field">
      <label for="reportFlowNominal">Basis Nominal</label>
      <select id="reportFlowNominal" aria-label="Basis nominal">
        <option value="saldo_bank">Saldo Bank</option>
        <option value="baki_debet">Baki Debet</option>
      </select>
    </div>
    <div class="dashboard-navbar-filter__field report-flow-area-field">
      <label for="reportFlowArea">Kantor</label>
      <select id="reportFlowArea" aria-label="Kantor"><option value="ALL">Konsolidasi</option></select>
    </div>
  </div>
  <div class="dashboard-navbar-filter__actions report-flow-filter-actions">
    <button type="button" id="reportFlowExport" class="report-flow-filter-export" aria-label="Ekspor rekap Excel" title="Ekspor rekap Excel" <?= $canExportFlowSummary ? '' : 'hidden' ?>><?= mb_svg('download') ?></button>
    <button type="button" id="reportFlowApplyFilter" class="report-flow-filter-apply">Terapkan</button>
  </div>
</div>

<?php
mb_render_info_modal([
    'id'=>'reportFlowInfo',
    'title'=>'Panduan Flow PAR',
    'subtitle'=>'Penyebab rekening masuk kolektibilitas KL.',
    'body_html'=>'
      <div class="mb-npl-brief">
        <div class="mb-npl-brief__alert"><strong>Flow PAR menunjukkan rekening yang memburuk menjadi KL pada posisi actual.</strong><span>Klik nominal atau NOA untuk melihat rekening pembentuk setiap klasifikasi.</span></div>
        <div class="mb-npl-brief__section">
          <div class="mb-npl-brief__section-title">Cara Membaca</div>
          <div class="mb-npl-brief__priority-grid">
            <div class="mb-npl-brief__priority mb-npl-brief__priority--blue"><b>1</b><div><strong>Jatuh Tempo / Lainnya</strong><span>Flow karena jatuh tempo, one obligor, atau penyebab selain DPD pokok dan bunga.</span></div></div>
            <div class="mb-npl-brief__priority mb-npl-brief__priority--red"><b>2</b><div><strong>DPD di atas 90 hari</strong><span>Bedakan penyebab pokok, bunga, atau keduanya untuk menentukan prioritas penagihan.</span></div></div>
            <div class="mb-npl-brief__priority mb-npl-brief__priority--violet"><b>3</b><div><strong>Total Flow</strong><span>Jumlah seluruh rekening Flow PAR berdasarkan basis nominal yang dipilih pada kantor terpilih.</span></div></div>
          </div>
        </div>
        <div class="mb-info-warning"><span>Catatan:</span><div>NOA ditampilkan di bawah nominal agar tabel tetap nyaman pada desktop maupun mobile.</div></div>
      </div>',
]);

mb_render_detail_modal([
    'id'=>'reportFlowDetail',
    'title'=>'Detail Debitur Flow PAR',
    'subtitle'=>'Daftar rekening pembentuk Flow PAR',
    'size'=>'xl',
    'mobile_body_id'=>'reportFlowDetailMobile',
    'search_near_close'=>true,
    'collapsible_filters'=>true,
    'toolbar_id'=>'reportFlowDetailFilters',
    'search'=>['id'=>'reportFlowDetailSearch','placeholder'=>'Cari rekening / nasabah...'],
    'filters'=>[
        ['id'=>'reportFlowDetailCommitment','label'=>'Komitmen','type'=>'select','width'=>'145px','options'=>[
            'ALL'=>'Semua Komitmen','SUDAH'=>'Sudah Komitmen','BELUM'=>'Belum Komitmen',
        ]],
        ['id'=>'reportFlowDetailKankas','label'=>'Kankas','type'=>'select','width'=>'165px','options'=>[''=>'Semua Kankas']],
    ],
]);
?>

<style>
  main:has(#reportFlowPage) { display:flex; flex-direction:column; min-height:0; padding:0 !important; overflow:hidden !important; }
  #reportFlowPage { flex:1 1 auto; width:100%; max-width:none; height:100% !important; min-height:0; margin:0 !important; padding:0 !important; gap:0 !important; box-sizing:border-box; overflow:hidden; }
  #reportFlowPage .mb-report-card--grow { flex:1 1 0%; height:auto !important; min-height:0 !important; border-radius:0 !important; }
  #reportFlowPage .mb-table-region { min-height:0; overflow:hidden; }
  #reportFlowPage .mb-table-wrap { height:100%; min-height:0; overflow:auto; border-radius:0 !important; }
  #reportFlowPage .mb-report-toolbar { align-items:center; gap:10px; padding:10px 14px; border-bottom:1px solid #e4e4e7; background:#fff; }
  #reportFlowPage .mb-report-toolbar__title { display:flex; flex-direction:column; align-items:flex-start; gap:3px; min-width:0; overflow:visible; white-space:normal; }
  #reportFlowPage .report-flow__title-line { display:flex; align-items:center; gap:6px; min-width:0; }
  #reportFlowPage .report-flow__title-line .mb-info-button,
  #reportFlowPage .report-flow__filter-toggle { display:inline-flex; align-items:center; justify-content:center; padding:0; color:#64748b; cursor:pointer; }
  #reportFlowPage .report-flow__title-line .mb-info-button { width:20px; height:20px; flex:0 0 20px; border:0 !important; border-radius:4px; background:transparent !important; box-shadow:none !important; transform:none; }
  #reportFlowPage .report-flow__filter-toggle { width:34px; height:34px; flex:0 0 34px; border:1px solid #dbe3ee; border-radius:10px; background:#fff; color:#475569; box-shadow:0 1px 2px rgba(15,23,42,.06); }
  #reportFlowPage .report-flow__title-line .mb-info-button svg { width:14px; height:14px; }
  #reportFlowPage .report-flow__filter-toggle svg { width:18px; height:18px; }
  #reportFlowPage .report-flow__title-line .mb-info-button:hover { color:#0f172a; }
  #reportFlowPage .report-flow__filter-toggle:hover,
  #reportFlowPage .report-flow__filter-toggle.is-active { color:#2563eb; border-color:#bfdbfe; background:#eff6ff; }
  #reportFlowPage .report-flow__title-line .mb-info-button:focus-visible,
  #reportFlowPage .report-flow__filter-toggle:focus-visible { outline:2px solid #64748b; outline-offset:2px; }
  #reportFlowPage .report-flow__title-text { margin:0; color:#09090b; font-size:15px; font-weight:700; line-height:1.2; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
  #reportFlowPage .report-flow__subtitle { margin:0; color:#71717a; font-size:11px; font-weight:500; line-height:1.3; white-space:normal; }
  #reportFlowPage .mb-report-toolbar__tools { display:grid; grid-template-columns:repeat(2,34px); gap:5px; }
  #reportFlowPage .mb-report-toolbar__tools.has-search-open { grid-template-columns:minmax(180px,1fr) 34px; }
  #reportFlowPage .report-flow__search-control { display:flex; align-items:center; justify-content:flex-end; gap:4px; min-width:0; }
  #reportFlowPage .report-flow__search-control .mb-search { flex:1 1 auto; width:100%; min-width:0; }
  #reportFlowPage .report-flow__search-control .mb-field-control { width:100%; }
  #reportFlowPage .report-flow__search-toggle[hidden],
  #reportFlowPage .report-flow__search-close[hidden],
  #reportFlowPage .report-flow__search-control .mb-search[hidden] { display:none !important; }
  #reportFlowPage .report-flow__search-toggle,
  #reportFlowPage .report-flow__search-close { display:inline-flex; align-items:center; justify-content:center; flex:0 0 34px; width:34px; height:34px; padding:0; border:0 !important; border-radius:7px; background:transparent !important; color:#64748b; box-shadow:none !important; cursor:pointer; }
  #reportFlowPage .report-flow__search-toggle:hover,
  #reportFlowPage .report-flow__search-close:hover { background:transparent !important; color:#18181b; }
  #reportFlowPage .report-flow__search-toggle:focus-visible,
  #reportFlowPage .report-flow__search-close:focus-visible { outline:2px solid #94a3b8; outline-offset:1px; }
  #reportFlowPage .report-flow__search-toggle svg,
  #reportFlowPage .report-flow__search-close svg { width:18px; height:18px; }
  #reportFlowPage .mb-table td.mb-code,
  #reportFlowPage .mb-table td.mb-name { color:#18181b !important; }
  #reportFlowPage .mb-table td.mb-code { font-family:inherit; font-size:inherit; font-weight:700; }
  #reportFlowPage .mb-table .mb-sticky-left-2 { border-right:0 !important; box-shadow:none !important; position:sticky; }
  #reportFlowPage .mb-table .mb-sticky-left-2::after { content:""; position:absolute; top:0; right:0; bottom:0; width:1px; background:#e8eef5; pointer-events:none; }
  #reportFlowPage .mb-table thead th,
  #reportFlowPage .mb-table thead .mb-sticky-left,
  #reportFlowPage .mb-table thead .mb-sticky-left-2,
  #reportFlowPage .mb-table .mb-group { background:#f4f4f5; color:#52525b; box-shadow:0 1px 0 #e4e4e7; }
  #reportFlowPage .mb-table .mb-total-row td,
  #reportFlowPage .mb-table .mb-total-row td.mb-sticky-left,
  #reportFlowPage .mb-table .mb-total-row td.mb-sticky-left-2 { background:#f4f4f5; color:#18181b; border-bottom:1px solid #e4e4e7; box-shadow:0 4px 8px rgba(15,23,42,.05); }
  #reportFlowPage .report-flow-total-mobile { display:none; }
  #reportFlowFilterPanel { display:flex; flex-direction:column; width:min(460px,calc(100vw - 24px)); max-width:460px; padding:12px; gap:8px; }
  #reportFlowFilterPanel.hidden { display:none !important; }
  #reportFlowFilterPanel .dashboard-navbar-filter__fields { grid-template-columns:repeat(2,minmax(0,1fr)); gap:8px; }
  #reportFlowFilterPanel .report-flow-area-field { grid-column:auto; }
  #reportFlowFilterPanel .report-flow-filter-actions { padding-top:8px; border-top:1px solid #e4e4e7; }
  #reportFlowFilterPanel .report-flow-filter-export { display:inline-flex; align-items:center; justify-content:center; width:36px; height:36px; padding:0; border:1px solid #dbe3ee; border-radius:8px; background:#fff; color:#334155; cursor:pointer; }
  #reportFlowFilterPanel .report-flow-filter-export[hidden] { display:none !important; }
  #reportFlowFilterPanel .report-flow-filter-export:hover { background:#eff6ff; border-color:#bfdbfe; color:#2563eb; }
  #reportFlowFilterPanel .report-flow-filter-export:focus-visible { outline:2px solid #64748b; outline-offset:2px; }
  #reportFlowFilterPanel .report-flow-filter-export svg { width:17px; height:17px; }
  #reportFlowFilterPanel .report-flow-filter-apply { display:inline-flex; align-items:center; justify-content:center; min-width:86px; height:36px; padding:0 14px; border:1px solid #2563eb; border-radius:8px; background:#2563eb; color:#fff; font-family:inherit; font-size:12px; font-weight:600; line-height:1; cursor:pointer; }
  #reportFlowFilterPanel .report-flow-filter-apply:hover { background:#1d4ed8; border-color:#1d4ed8; }
  #reportFlowFilterPanel .report-flow-filter-apply:focus-visible { outline:2px solid #64748b; outline-offset:2px; }
  #reportFlowFilterPanel .report-flow-filter-apply:disabled { opacity:.6; cursor:wait; }
  #reportFlowFilterPanel .dashboard-navbar-filter__field label { color:#52525b; font-size:11px; font-weight:600; }
  #reportFlowFilterPanel .dashboard-navbar-filter__field input,
  #reportFlowFilterPanel .dashboard-navbar-filter__field select { color:#09090b; font-size:13px; }
  :root[data-monbis-theme="dark"] #reportFlowPage .report-flow__title-line .mb-info-button { color:#cbd5e1; }
  :root[data-monbis-theme="dark"] #reportFlowPage .report-flow__title-line .mb-info-button:hover { color:#f8fafc; }
  :root[data-monbis-theme="dark"] #reportFlowPage .report-flow__filter-toggle { border-color:#475569; background:#111827; color:#cbd5e1; }
  :root[data-monbis-theme="dark"] #reportFlowPage .report-flow__filter-toggle:hover,
  :root[data-monbis-theme="dark"] #reportFlowPage .report-flow__filter-toggle.is-active { color:#bfdbfe; border-color:#60a5fa; background:#172554; }
  :root[data-monbis-theme="dark"] #reportFlowPage .report-flow__title-text { color:#f4f4f5; }
  :root[data-monbis-theme="dark"] #reportFlowPage .report-flow__subtitle { color:#a1a1aa; }
  :root[data-monbis-theme="dark"] #reportFlowPage .mb-report-toolbar { border-bottom-color:#30343b; background:#111318; }
  :root[data-monbis-theme="dark"] #reportFlowPage .mb-table thead th,
  :root[data-monbis-theme="dark"] #reportFlowPage .mb-table thead .mb-sticky-left,
  :root[data-monbis-theme="dark"] #reportFlowPage .mb-table thead .mb-sticky-left-2,
  :root[data-monbis-theme="dark"] #reportFlowPage .mb-table .mb-group { background:#1f2937; color:#e2e8f0; box-shadow:0 1px 0 #475569; }
  :root[data-monbis-theme="dark"] #reportFlowPage .mb-table .mb-total-row td,
  :root[data-monbis-theme="dark"] #reportFlowPage .mb-table .mb-total-row td.mb-sticky-left,
  :root[data-monbis-theme="dark"] #reportFlowPage .mb-table .mb-total-row td.mb-sticky-left-2 { background:#1b2638; color:#f4f4f5; border-top:1px solid #334155; border-bottom:1px solid #475569; box-shadow:0 4px 8px rgba(0,0,0,.18); }
  :root[data-monbis-theme="dark"] #reportFlowPage .mb-table .mb-sticky-left-2::after { background:#243044; }
  :root[data-monbis-theme="dark"] #reportFlowPage .mb-table td.mb-code,
  :root[data-monbis-theme="dark"] #reportFlowPage .mb-table td.mb-name { color:#f4f4f5 !important; }
  :root[data-monbis-theme="dark"] #reportFlowFilterPanel { border-color:#30343b; background:#111318; color:#f4f4f5; }
  :root[data-monbis-theme="dark"] #reportFlowFilterPanel .dashboard-navbar-filter__field label { color:#d4d4d8; }
  :root[data-monbis-theme="dark"] #reportFlowFilterPanel .dashboard-navbar-filter__field input,
  :root[data-monbis-theme="dark"] #reportFlowFilterPanel .dashboard-navbar-filter__field select { border-color:#3f3f46; background:#18181b; color:#f4f4f5; }
  :root[data-monbis-theme="dark"] #reportFlowFilterPanel .report-flow-filter-actions { border-top-color:#30343b; }
  :root[data-monbis-theme="dark"] #reportFlowFilterPanel .report-flow-filter-export { border-color:#475569; background:#111827; color:#cbd5e1; }
  :root[data-monbis-theme="dark"] #reportFlowFilterPanel .report-flow-filter-export:hover { border-color:#60a5fa; background:#172554; color:#bfdbfe; }
  @media (max-width:1023px) {
    #reportFlowPage .mb-report-toolbar__tools.has-search-open { grid-template-columns:minmax(132px,1fr) 34px; }
  }
  @media (max-width:767px) {
    #reportFlowPage { padding:0 !important; }
    #reportFlowPage .mb-report-toolbar { padding:8px; gap:6px; }
    #reportFlowPage .mb-report-toolbar__tools { grid-template-columns:repeat(2,29px); gap:4px; }
    #reportFlowPage .mb-report-toolbar__tools.has-search-open { grid-template-columns:minmax(148px,1fr) 29px; }
    #reportFlowPage .report-flow__title-line { gap:5px; }
    #reportFlowPage .report-flow__title-text { font-size:14px; }
    #reportFlowPage .report-flow__subtitle { font-size:10px; line-height:1.25; }
    #reportFlowPage .report-flow__filter-toggle { width:29px; height:29px; flex-basis:29px; border-radius:7px; }
    #reportFlowPage .report-flow__filter-toggle svg { width:15px; height:15px; }
    #reportFlowPage .report-flow__search-toggle,
    #reportFlowPage .report-flow__search-close { width:29px; height:29px; flex-basis:29px; }
    #reportFlowPage .mb-table { min-width:560px; }
    #reportFlowPage .mb-table tbody td.mb-name { vertical-align:top !important; padding-top:4px !important; padding-left:7px !important; line-height:1.1; }
    #reportFlowPage .report-flow-total-desktop { display:none; }
    #reportFlowPage .report-flow-total-mobile { display:inline; }
    #reportFlowFilterPanel { width:calc(100vw - 16px); max-width:460px; padding:12px; }
    #reportFlowFilterPanel .dashboard-navbar-filter__fields { grid-template-columns:repeat(2,minmax(0,1fr)); }
  }
  :root[data-monbis-theme="dark"] #reportFlowPage .report-flow__search-toggle,
  :root[data-monbis-theme="dark"] #reportFlowPage .report-flow__search-close { color:#a1a1aa; }
  :root[data-monbis-theme="dark"] #reportFlowPage .report-flow__search-toggle:hover,
  :root[data-monbis-theme="dark"] #reportFlowPage .report-flow__search-close:hover { color:#f4f4f5; }
</style>

<?php if (!$canExportFlowDetail): ?>
<style>#reportFlowDetailExport { display:none !important; }</style>
<?php endif; ?>

<script>
(() => {
  'use strict';
  const API_FLOW='./api/flow_par/', API_DATE='./api/date/', API_KODE='./api/kode/';
  const ICON_EDIT=<?= json_encode(mb_svg('edit'), JSON_UNESCAPED_SLASHES) ?>;
  const ICON_DOWNLOAD=<?= json_encode(mb_svg('download'), JSON_UNESCAPED_SLASHES) ?>;
  const CAN_EXPORT_REKAP=<?= $canExportFlowSummary ? 'true' : 'false' ?>;
  const CAN_EXPORT_DETAIL=<?= $canExportFlowDetail ? 'true' : 'false' ?>;
  const KORWIL=[['SEMARANG','Korwil Semarang'],['SOLO','Korwil Solo'],['BANYUMAS','Korwil Banyumas'],['PEKALONGAN','Korwil Pekalongan']];
  const CLASS_LABELS={jt_lain:'Jatuh Tempo / Lainnya',pokok_90:'DPD Pokok > 90',bunga_90:'DPD Bunga > 90',pokok_bunga_90:'DPD Pokok + Bunga > 90','':'Total Flow'};
  const METRICS=[
    ['noa_jt_lain','nom_jt_lain','jt_lain','blue'],['noa_pokok_90','nom_pokok_90','pokok_90','violet'],
    ['noa_bunga_90','nom_bunga_90','bunga_90','amber'],['noa_pokok_bunga_90','nom_pokok_bunga_90','pokok_bunga_90','red'],
    ['noa_flow','baki_debet_flow','','cyan']
  ];
  const state={rows:[],total:null,kantor:[],userKode:'000',sort:{column:'kode',direction:'asc'},abort:null,appliedFilters:{closing_date:'',harian_date:'',area:'ALL',basis:'saldo_bank'},detail:[],detailKode:'000',detailKorwil:'',detailClass:'',detailPage:1,detailSize:20};
  const el=id=>document.getElementById(id),ui=()=>window.MonbisUI||{},num=v=>Number(v||0);
  const esc=v=>ui().escape?ui().escape(v):String(v??'');
  const fmt=v=>ui().fmt?ui().fmt(v):new Intl.NumberFormat('id-ID').format(num(v));
  const fmtDate=value=>{if(!value)return '-';const d=new Date(String(value).length===10?value+'T00:00:00':value);return Number.isNaN(d.getTime())?'-':String(d.getDate()).padStart(2,'0')+'/'+String(d.getMonth()+1).padStart(2,'0')+'/'+d.getFullYear()};
  async function post(url,body,signal){const response=await fetch(url,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body||{}),signal});const text=await response.text();let json={};try{json=text?JSON.parse(text):{}}catch(error){throw new Error('Response API bukan JSON')};if(!response.ok||Number(json.status)!==200)throw new Error(json.message||('HTTP '+response.status));return json}
  function readUser(){if(window.getUser?.())return window.getUser();for(const key of ['dpk_user','app_user','user']){try{const value=JSON.parse(localStorage.getItem(key)||'null');if(value)return value}catch(error){}}return null}
  function userKode(){const user=readUser()||{};const raw=user.kode_kantor||user.kode||user.kode_cabang||'000';const code=String(raw).padStart(3,'0');return code==='099'?'000':code}
  function canDev(user){const fields=[user?.job_position,user?.unit_kerja,user?.branch_name,user?.role].map(v=>String(v||'').toLowerCase());return fields.some(v=>v.includes('divisi operasional'))||fields.includes('dev')}
  async function ensureAccess(){for(let i=0;i<15;i++){const user=readUser();if(user){if(canDev(user))return true;el('reportFlowPage').innerHTML='<section class="mb-report-card mb-dev-denied"><strong>Akses khusus Divisi Operasional</strong><span>Report Flow PAR berada pada menu Dev Report.</span></section>';return false}await new Promise(r=>setTimeout(r,200))}return true}
  const rowCode=row=>String(row?.kode_cabang||row?.kode_unit||'').padStart(3,'0');
  const rowName=row=>row?.nama_kantor||row?.nama_unit||'-';
  function formatFilterDate(value){if(!value)return '';const parts=String(value).split('-');return parts.length===3?parts[2]+'/'+parts[1]+'/'+parts[0]:String(value)}
  function nominalLabel(filters=state.appliedFilters){return filters.basis==='baki_debet'?'Baki Debet':'Saldo Bank'}
  function updateAppliedSubtitle(filters=state.appliedFilters){const subtitle=el('reportFlowSubtitle');if(!subtitle)return;const selected=Array.from(el('reportFlowArea')?.options||[]).find(option=>option.value===filters.area)?.textContent?.trim()||'Konsolidasi';subtitle.textContent=['Closing '+formatFilterDate(filters.closing_date),'Actual '+formatFilterDate(filters.harian_date),nominalLabel(filters),selected.replace(/^\d{3}\s*[-–]\s*/, '')].filter(Boolean).join(' · ')}
  function setFilterOpen(open){const panel=el('reportFlowFilterPanel'),toggle=el('reportFlowFilterToggle');if(!panel||!toggle)return;panel.classList.toggle('hidden',!open);toggle.setAttribute('aria-expanded',String(open));toggle.classList.toggle('is-active',open);toggle.setAttribute('aria-label',open?'Tutup filter Flow PAR':'Buka filter Flow PAR');toggle.title=open?'Tutup filter Flow PAR':'Atur filter';if(!open)return;const anchor=toggle.getBoundingClientRect(),margin=12,width=Math.min(panel.offsetWidth,window.innerWidth-margin*2),left=Math.max(margin,Math.min(anchor.left,window.innerWidth-width-margin)),below=anchor.bottom+8,top=below+panel.offsetHeight<=window.innerHeight-margin?below:Math.max(margin,anchor.top-panel.offsetHeight-8);Object.assign(panel.style,{position:'fixed',left:left+'px',right:'auto',top:top+'px'})}
  function prepareToolbar(){const pageHost=el('reportFlowPage')?.parentElement;if(pageHost?.tagName==='MAIN'){pageHost.style.setProperty('padding','0','important');pageHost.style.setProperty('overflow','hidden','important');pageHost.style.setProperty('display','flex','important');pageHost.style.setProperty('flex-direction','column','important');pageHost.style.setProperty('min-height','0','important')}const header=el('reportFlowHeader'),title=el('reportFlowTableTitle'),tools=title?.closest('.mb-report-toolbar')?.querySelector('.mb-report-toolbar__tools'),searchInput=el('reportFlowSearch'),searchLabel=searchInput?.closest('.mb-search'),filterToggle=el('reportFlowFilterToggle'),panel=el('reportFlowFilterPanel');if(title&&header){const titleText=header.querySelector('.mb-page-header__title');if(titleText){titleText.id='reportFlowTableTitleText';titleText.className='report-flow__title-text';titleText.textContent=title.textContent.trim();const info=header.querySelector('.mb-info-button'),subtitle=header.querySelector('.mb-page-header__subtitle'),line=document.createElement('span');line.className='report-flow__title-line';line.append(titleText);if(info)line.append(info);title.replaceChildren(line);if(subtitle){subtitle.className='report-flow__subtitle';subtitle.id='reportFlowSubtitle';title.append(subtitle)}header.remove()}}if(tools&&searchInput&&searchLabel&&!searchInput.dataset.disclosureReady){const control=document.createElement('div'),openButton=document.createElement('button'),closeButton=document.createElement('button');control.className='report-flow__search-control';openButton.type='button';openButton.className='report-flow__search-toggle';openButton.setAttribute('aria-controls','reportFlowSearch');openButton.setAttribute('aria-label','Buka pencarian');openButton.setAttribute('aria-expanded','false');openButton.title='Buka pencarian';openButton.innerHTML='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.2 4.2"/></svg>';closeButton.type='button';closeButton.className='report-flow__search-close';closeButton.setAttribute('aria-label','Tutup pencarian');closeButton.title='Tutup pencarian';closeButton.hidden=true;closeButton.innerHTML='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>';searchLabel.hidden=true;searchLabel.setAttribute('aria-label',searchInput.placeholder||'Cari kode atau kantor');control.append(openButton,searchLabel,closeButton);tools.insertBefore(control,filterToggle||tools.firstChild);const toggleSearch=open=>{control.classList.toggle('is-open',open);searchLabel.hidden=!open;closeButton.hidden=!open;openButton.hidden=open;tools.classList.toggle('has-search-open',open);openButton.setAttribute('aria-expanded',String(open));if(open)searchInput.focus();else{searchInput.value='';render();openButton.focus()}};openButton.addEventListener('click',()=>toggleSearch(true));closeButton.addEventListener('click',()=>toggleSearch(false));searchInput.addEventListener('keydown',event=>{if(event.key==='Escape'){event.preventDefault();toggleSearch(false)}});searchInput.dataset.disclosureReady='true'}if(filterToggle){filterToggle.classList.add('dashboard-navbar-filter-toggle','report-flow__filter-toggle');filterToggle.innerHTML='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 4h-7m-4 0H3m18 8h-9m-4 0H3m18 8h-5m-4 0H3"></path><path d="M14 2v4M8 10v4M16 18v4"></path></svg>';filterToggle.hidden=false}if(panel&&panel.parentElement!==document.body)document.body.append(panel);document.querySelectorAll('#reportFlowTable .mb-sort').forEach(cell=>{cell.tabIndex=0;cell.setAttribute('aria-label','Urutkan berdasarkan '+cell.childNodes[0].textContent.trim())})}
  function draftFilters(){return {closing_date:el('reportFlowClosing').value||'',harian_date:el('reportFlowActual').value||'',area:el('reportFlowArea').value||'ALL',basis:el('reportFlowNominal').value||'saldo_bank'}}
  function selectedScope(filters=state.appliedFilters){const value=filters.area||'ALL';return value.startsWith('KOR-')?{korwil:value.slice(4)}:value.startsWith('CAB-')?{kode_kantor:value.slice(4)}:{}}
  function mainPayload(exportAction=''){const filters=state.appliedFilters;return {type:'Flow Par',closing_date:filters.closing_date,harian_date:filters.harian_date,hitung_berdasarkan:filters.basis,...selectedScope(filters),...(exportAction?{export_action:exportAction}:{})}}
  function detailPayload(exportAction=''){const filters=state.appliedFilters;return {type:'KL Baru',kode_kantor:state.detailKode==='000'?'':state.detailKode,korwil:state.detailKorwil,kode_kankas:el('reportFlowDetailKankas')?.value||'',closing_date:filters.closing_date,harian_date:filters.harian_date,hitung_berdasarkan:filters.basis,klasifikasi_flow:state.detailClass,...(exportAction?{export_action:exportAction}:{})}}
  function applyFilters(){const filters=draftFilters();if(!filters.closing_date){el('reportFlowClosing').reportValidity();return}if(!filters.harian_date){el('reportFlowActual').reportValidity();return}state.appliedFilters=filters;state.sort={column:'kode',direction:'asc'};updateAppliedSubtitle(filters);setFilterOpen(false);loadMain()}
  async function loadDates(){try{const json=await (await fetch(API_DATE)).json();el('reportFlowClosing').value=json.data?.last_closing||'';el('reportFlowActual').value=json.data?.last_created||''}catch(error){const today=new Date().toISOString().slice(0,10);el('reportFlowClosing').value=today;el('reportFlowActual').value=today}}
  async function loadKantor(){try{const json=await post(API_KODE,{type:'kode_kantor'});state.kantor=Array.isArray(json.data)?json.data:[]}catch(error){state.kantor=[]}const select=el('reportFlowArea');if(state.userKode!=='000'){const found=state.kantor.find(x=>String(x.kode_kantor).padStart(3,'0')===state.userKode);select.innerHTML='<option value="CAB-'+state.userKode+'">'+state.userKode+' - '+esc(found?.nama_kantor||'Cabang')+'</option>';select.disabled=true;return}let html='<option value="ALL">Konsolidasi</option>';KORWIL.forEach(x=>html+='<option value="KOR-'+x[0]+'">'+x[1]+'</option>');state.kantor.filter(x=>String(x.kode_kantor).padStart(3,'0')!=='000').sort((a,b)=>String(a.kode_kantor).localeCompare(String(b.kode_kantor),'id-ID',{numeric:true})).forEach(x=>{const code=String(x.kode_kantor).padStart(3,'0');html+='<option value="CAB-'+code+'">'+code+' - '+esc(x.nama_kantor||'Cabang')+'</option>'});select.innerHTML=html}
  function metric(row,noaKey,nomKey,code,kind,tone){const noa=num(row?.[noaKey]),nom=num(row?.[nomKey]);const inner='<span class="mb-potensi-metric__value">'+fmt(nom)+'</span><span class="mb-subvalue">'+fmt(noa)+' NOA</span>';return noa>0?'<button type="button" class="mb-potensi-metric mb-potensi-metric--'+tone+'" data-detail-code="'+esc(code)+'" data-detail-kind="'+esc(kind)+'">'+inner+'</button>':'<div class="mb-potensi-metric mb-potensi-metric--'+tone+'">'+inner+'</div>'}
  function rowHtml(row,total=false){const code=total?'ALL':rowCode(row),name=total?'GRAND TOTAL':rowName(row),target=total?detailTarget():code,label=total?'<span class="report-flow-total-desktop">GRAND TOTAL</span><span class="report-flow-total-mobile">TOTAL</span>':esc(name)+'<span class="mb-potensi-mobile-code">'+code+'</span>';return '<tr'+(total?' class="mb-total-row"':'')+'><td class="mb-code-col mb-sticky-left mb-code">'+code+'</td><td class="mb-sticky-left-2 mb-name" style="--mb-sticky-1:44px" title="'+esc(name)+'">'+label+'</td>'+METRICS.map(m=>'<td class="mb-num">'+metric(row,m[0],m[1],target,m[2],m[3])+'</td>').join('')+'</tr>'}
  function detailTarget(){const scope=selectedScope();return scope.kode_kantor||'000'}
  function sortValue(row,column){if(column==='kode')return rowCode(row);if(column==='kantor')return rowName(row);return row?.[column]}
  function visibleRows(rows=state.rows){const q=String(el('reportFlowSearch').value||'').trim().toLowerCase(),dir=state.sort.direction==='asc'?1:-1;return rows.filter(r=>!q||(rowCode(r)+' '+rowName(r)).toLowerCase().includes(q)).sort((a,b)=>['kode','kantor'].includes(state.sort.column)?String(sortValue(a,state.sort.column)||'').localeCompare(String(sortValue(b,state.sort.column)||''),'id-ID',{numeric:true})*dir:(num(sortValue(a,state.sort.column))-num(sortValue(b,state.sort.column)))*dir)}
  function updateSort(){document.querySelectorAll('#reportFlowTable .mb-sort').forEach(th=>{const icon=th.querySelector('.mb-sort-icon'),active=th.dataset.sort===state.sort.column;if(icon){icon.classList.toggle('is-active',active);icon.classList.toggle('is-desc',active&&state.sort.direction==='desc')}th.setAttribute('aria-sort',active?(state.sort.direction==='asc'?'ascending':'descending'):'none')})}
  function render(){const rows=visibleRows();el('reportFlowTotal').innerHTML=state.total?rowHtml(state.total,true):'';el('reportFlowBody').innerHTML=rows.length?rows.map(r=>rowHtml(r)).join(''):'<tr><td colspan="7" class="mb-empty">Data Flow PAR tidak ditemukan.</td></tr>';updateSort()}
  async function loadMain(){if(state.abort)state.abort.abort();state.abort=new AbortController();ui().showLoading?ui().showLoading('reportFlowLoading',true):el('reportFlowLoading').classList.remove('is-hidden');el('reportFlowBody').innerHTML='';try{const json=await post(API_FLOW,mainPayload(),state.abort.signal);state.rows=Array.isArray(json.data?.data)?json.data.data:(Array.isArray(json.data)?json.data:[]);state.total=json.data?.grand_total||null;render();requestAnimationFrame(()=>{if(el('reportFlowTableWrap'))el('reportFlowTableWrap').scrollLeft=0})}catch(error){if(error.name!=='AbortError'){console.error(error);el('reportFlowBody').innerHTML='<tr><td colspan="7" class="mb-empty mb-negative">Gagal memuat data Flow PAR.</td></tr>'}}finally{ui().showLoading?ui().showLoading('reportFlowLoading',false):el('reportFlowLoading').classList.add('is-hidden')}}
  function hasCommitment(row){const text=String(row?.komitmen||'').trim().toLowerCase();return (!!text&&text!=='-'&&!['belum ada','belum komitmen','tidak ada'].includes(text))||!!row?.tgl_pembayaran||num(row?.nominal)>0}
  function filteredDetail(rows=state.detail){const q=String(el('reportFlowDetailSearch').value||'').trim().toLowerCase(),status=el('reportFlowDetailCommitment').value;return rows.filter(row=>{const committed=hasCommitment(row);if(status==='SUDAH'&&!committed)return false;if(status==='BELUM'&&committed)return false;return !q||[row.no_rekening,row.nama_nasabah,row.alamat,row.kolek_harian,row.komitmen].join(' ').toLowerCase().includes(q)})}
  function detailSummary(rows){const committed=rows.filter(hasCommitment),promise=rows.reduce((s,r)=>s+num(r.nominal),0),baki=rows.reduce((s,r)=>s+num(r.baki_debet),0);const box=el('reportFlowDetailSummary');box.classList.remove('is-hidden');box.innerHTML='<div class="mb-summary-card mb-summary-card--blue"><div class="mb-summary-card__label">Total Debitur</div><div class="mb-summary-card__value">'+fmt(rows.length)+' NOA</div></div><div class="mb-summary-card mb-summary-card--red"><div class="mb-summary-card__label">'+nominalLabel()+'</div><div class="mb-summary-card__value">Rp '+fmt(baki)+'</div></div><div class="mb-summary-card mb-summary-card--green"><div class="mb-summary-card__label">Sudah Komitmen</div><div class="mb-summary-card__value">'+fmt(committed.length)+' NOA</div></div><div class="mb-summary-card mb-summary-card--amber"><div class="mb-summary-card__label">Total Nominal Janji</div><div class="mb-summary-card__value">Rp '+fmt(promise)+'</div></div>'}
  function reportFlowSavingsState(row){
    const totung=num(row.tunggakan_pokok)+num(row.tunggakan_bunga);
    const hasBalance=row.saldo_akhir!==null&&row.saldo_akhir!==undefined&&row.saldo_akhir!=='';
    const saldoAkhir=hasBalance?Number(row.saldo_akhir):null;
    const status=saldoAkhir===null||!Number.isFinite(saldoAkhir)?'Saldo tidak tersedia':saldoAkhir>=totung?'Saldo cukup':'Saldo kurang';
    const due=String(row.tgl_jatuh_tempo||'').slice(0,10),actual=String(state.appliedFilters.harian_date||'').slice(0,10),match=due.match(/^\d{4}-\d{2}-(\d{2})$/);
    let mapped='';
    if(match&&/^\d{4}-\d{2}-\d{2}$/.test(actual)){const [year,month]=actual.split('-').map(Number),day=Math.min(Number(match[1]),new Date(Date.UTC(year,month,0)).getUTCDate());mapped=year+'-'+String(month).padStart(2,'0')+'-'+String(day).padStart(2,'0')}
    const dueStatus=!mapped?'Tanggal angsuran tidak tersedia':mapped<=actual?'Sudah jatuh tempo angsuran':'Belum jatuh tempo angsuran';
    return {totung,saldoAkhir,status,dueStatus};
  }  function detailTable(rows,all){const totals=all.reduce((sum,r)=>{const tung=num(r.tunggakan_pokok)+num(r.tunggakan_bunga);sum.baki+=num(r.baki_debet);sum.tunggakan+=tung;sum.promise+=num(r.nominal);return sum},{baki:0,tunggakan:0,tabungan:0,promise:0});const body=rows.map(r=>{const savings=reportFlowSavingsState(r),tung=savings.totung,committed=hasCommitment(r);return '<tr><td class="mb-sticky-left mb-code" style="width:120px">'+esc(r.no_rekening||'-')+'</td><td class="mb-sticky-left-2 mb-name" style="--mb-sticky-1:120px;width:170px" title="'+esc(r.nama_nasabah||'-')+'">'+esc(r.nama_nasabah||'-')+'<span class="mb-subvalue mb-detail-address" title="'+esc(r.alamat||'-')+'">'+esc(r.alamat||'-')+'</span></td><td class="mb-text-center">'+esc(r.kolek_closing||'-')+' → '+esc(r.kolek_harian||r.kolektibilitas||'-')+'</td><td class="mb-num">'+fmt(r.baki_debet)+'</td><td class="mb-num mb-negative">'+fmt(r.tunggakan_pokok)+'<span class="mb-subvalue">B: '+fmt(r.tunggakan_bunga)+' · Total: '+fmt(tung)+'</span></td><td class="mb-num mb-negative">'+fmt(tung)+'</td><td class="mb-text-center" data-totung="'+savings.totung+'" data-saldo-akhir="'+(savings.saldoAkhir===null?'':savings.saldoAkhir)+'"><strong>'+esc(savings.status)+'</strong><span class="mb-subvalue">'+esc(savings.dueStatus)+'</span></td><td class="mb-text-center">'+fmtDate(r.tgl_jatuh_tempo)+'</td><td class="mb-text-center">'+fmt(r.hari_menunggak)+'<span class="mb-subvalue">P '+fmt(r.hari_menunggak_pokok)+' · B '+fmt(r.hari_menunggak_bunga)+'</span></td><td class="mb-num">'+fmt(r.angsuran_pokok)+'<span class="mb-subvalue">B: '+fmt(r.angsuran_bunga)+'</span></td><td class="mb-text-center"><span class="mb-pill '+(committed?'mb-pill--success':'mb-pill--amber')+'">'+(committed?'Sudah':'Belum')+'</span></td><td title="'+esc(r.komitmen||'-')+'">'+esc(r.komitmen||'-')+'</td><td class="mb-text-center">'+fmtDate(r.tgl_pembayaran)+'</td><td class="mb-num">'+fmt(r.nominal)+'</td><td title="'+esc(r.alasan||'-')+'">'+esc(r.alasan||'-')+'</td></tr>'}).join('');const empty=body||'<tr><td colspan="15" class="mb-empty">Detail tidak ditemukan.</td></tr>';return '<table class="mb-table mb-detail-mini mb-flowpar-detail-table"><thead><tr><th class="mb-sticky-left" style="width:120px">Rekening</th><th class="mb-sticky-left-2 mb-text-left" style="--mb-sticky-1:120px;width:170px">Nasabah / Alamat</th><th>Kolek C → A</th><th>'+nominalLabel()+'</th><th>Tunggakan P / B</th><th>Total Tunggakan</th><th>Status Tabungan</th><th>JT</th><th>DPD / P / B</th><th>Angsuran P / B</th><th>Komitmen</th><th>Rencana</th><th>Tgl Janji</th><th>Nominal Janji</th><th>Alasan</th></tr></thead><tbody><tr class="mb-total-row"><td class="mb-sticky-left" style="width:120px">TOTAL</td><td class="mb-sticky-left-2" style="--mb-sticky-1:120px;width:170px">'+fmt(all.length)+' Debitur</td><td></td><td class="mb-num">'+fmt(totals.baki)+'</td><td></td><td class="mb-num mb-negative">'+fmt(totals.tunggakan)+'</td><td class="mb-text-center">-</td><td colspan="6"></td><td class="mb-num">'+fmt(totals.promise)+'</td><td></td></tr>'+empty+'</tbody></table>'}
  function detailCards(rows){return rows.length?rows.map(r=>{const savings=reportFlowSavingsState(r),tung=savings.totung,committed=hasCommitment(r);return '<article class="mb-detail-card"><div class="mb-detail-card__head"><div class="mb-detail-card__identity"><div class="mb-detail-card__name">'+esc(r.nama_nasabah||'-')+'</div><div class="mb-detail-card__meta">'+esc(r.no_rekening||'-')+' · '+esc(r.nama_kankas||'-')+'</div></div><span class="mb-pill '+(committed?'mb-pill--success':'mb-pill--amber')+'">'+(committed?'Sudah':'Belum')+'</span></div><div class="mb-detail-card__address"><span>Alamat</span><strong>'+esc(r.alamat||'-')+'</strong></div><div class="mb-detail-card__metrics"><div class="mb-detail-card__metric"><span>'+nominalLabel()+'</span><strong>Rp '+fmt(r.baki_debet)+'</strong></div><div class="mb-detail-card__metric"><span>Tunggakan P / B</span><strong class="mb-negative">'+fmt(r.tunggakan_pokok)+' / '+fmt(r.tunggakan_bunga)+'</strong></div><div class="mb-detail-card__metric"><span>Total Tunggakan</span><strong class="mb-negative">Rp '+fmt(tung)+'</strong></div><div class="mb-detail-card__metric" data-totung="'+savings.totung+'" data-saldo-akhir="'+(savings.saldoAkhir===null?'':savings.saldoAkhir)+'"><span>Status Saldo Tabungan</span><strong>'+esc(savings.status)+'</strong><small>'+esc(savings.dueStatus)+'</small></div><div class="mb-detail-card__metric"><span>Kolek Closing → Actual</span><strong>'+esc(r.kolek_closing||'-')+' → '+esc(r.kolek_harian||'-')+'</strong></div><div class="mb-detail-card__metric"><span>DPD / Pokok / Bunga</span><strong>'+fmt(r.hari_menunggak)+' / '+fmt(r.hari_menunggak_pokok)+' / '+fmt(r.hari_menunggak_bunga)+'</strong></div><div class="mb-detail-card__metric"><span>Jatuh Tempo</span><strong>'+fmtDate(r.tgl_jatuh_tempo)+'</strong></div><div class="mb-detail-card__metric"><span>Angsuran P / B</span><strong>'+fmt(r.angsuran_pokok)+' / '+fmt(r.angsuran_bunga)+'</strong></div></div><div class="mb-detail-card__foot"><div class="mb-detail-card__note"><span>Status Komitmen</span><strong class="'+(committed?'mb-positive':'mb-amber')+'">'+(committed?'Sudah':'Belum')+'</strong></div><div class="mb-detail-card__note"><span>Nominal Janji</span><strong>Rp '+fmt(r.nominal)+'</strong></div><div class="mb-detail-card__note"><span>Tanggal Janji</span><strong>'+fmtDate(r.tgl_pembayaran)+'</strong></div><div class="mb-detail-card__note"><span>Rencana / Alasan</span><strong title="'+esc((r.komitmen||'-')+' · '+(r.alasan||'-'))+'">'+esc(r.komitmen||r.alasan||'-')+'</strong></div></div></article>'}).join(''):'<div class="mb-empty">Detail tidak ditemukan pada filter ini.</div>'}
  function renderDetail(){const all=filteredDetail(),pages=Math.max(1,Math.ceil(all.length/state.detailSize));state.detailPage=Math.min(Math.max(1,state.detailPage),pages);const start=(state.detailPage-1)*state.detailSize,rows=all.slice(start,start+state.detailSize);detailSummary(all);el('reportFlowDetailBody').innerHTML=detailTable(rows,all);el('reportFlowDetailMobile').innerHTML=detailCards(rows);const footer=el('reportFlowDetailFooter');if(!all.length){footer.classList.add('is-hidden');footer.innerHTML='';return}footer.classList.remove('is-hidden');footer.innerHTML='<div class="mb-detail-page-info">Data '+fmt(start+1)+' - '+fmt(Math.min(start+state.detailSize,all.length))+' dari '+fmt(all.length)+'</div><div class="mb-detail-page-actions"><span class="mb-detail-footer-actions"><button type="button" class="mb-detail-footer-icon mb-detail-footer-icon--edit" id="reportFlowDetailUpdate" title="Edit komitmen" aria-label="Edit komitmen">'+ICON_EDIT+'</button><button type="button" class="mb-detail-footer-icon mb-detail-footer-icon--export" id="reportFlowDetailExport" title="Export detail" aria-label="Export detail">'+ICON_DOWNLOAD+'</button></span><span class="mb-detail-pagination"><button type="button" class="mb-detail-page-btn" data-page="prev" '+(state.detailPage<=1?'disabled':'')+'>&lsaquo; Prev</button><span class="mb-detail-page-status">Hal '+state.detailPage+' / '+pages+'</span><button type="button" class="mb-detail-page-btn" data-page="next" '+(state.detailPage>=pages?'disabled':'')+'>Next &rsaquo;</button></span></div>';el('reportFlowDetailUpdate')?.addEventListener('click',gotoUpdate);el('reportFlowDetailExport')?.addEventListener('click',()=>exportExcel(filteredDetail(),true))}
  async function loadDetailOptions(){const field=el('reportFlowDetailKankas')?.closest('.mb-field');if(state.detailKode==='000'){field?.classList.add('is-hidden');return}field?.classList.remove('is-hidden');try{const json=await post(API_KODE,{type:'kode_kankas',kode_kantor:state.detailKode});el('reportFlowDetailKankas').innerHTML='<option value="">Semua Kankas</option>'+((json.data||[]).map(x=>'<option value="'+esc(x.kode_group1)+'">'+esc(x.kode_group1)+' - '+esc(x.deskripsi_group1||'Kankas')+'</option>').join(''))}catch(error){el('reportFlowDetailKankas').innerHTML='<option value="">Semua Kankas</option>'}}
  async function fetchDetail(){el('reportFlowDetailBody').innerHTML='<div class="mb-empty">Memuat detail debitur...</div>';el('reportFlowDetailMobile').innerHTML='<div class="mb-empty">Memuat detail debitur...</div>';try{const json=await post(API_FLOW,detailPayload());state.detail=Array.isArray(json.data)?json.data:[];state.detailPage=1;renderDetail()}catch(error){console.error(error);state.detail=[];el('reportFlowDetailBody').innerHTML='<div class="mb-empty mb-negative">Gagal memuat detail Flow PAR.</div>';el('reportFlowDetailMobile').innerHTML='<div class="mb-empty mb-negative">Gagal memuat detail Flow PAR.</div>';el('reportFlowDetailSummary').classList.add('is-hidden');el('reportFlowDetailFooter').classList.add('is-hidden')}}
  async function openDetail(code,kind){const scope=selectedScope();state.detailKode=code==='000'?'000':String(code).slice(0,3);state.detailKorwil=state.detailKode==='000'?(scope.korwil||''):'';state.detailClass=kind||'';el('reportFlowDetailSearch').value='';el('reportFlowDetailCommitment').value='ALL';el('reportFlowDetailTitle').textContent='Detail Flow PAR - '+(state.detailKorwil?'Korwil '+state.detailKorwil:(state.detailKode==='000'?'Konsolidasi':state.detailKode));el('reportFlowDetailSubtitle').textContent=(CLASS_LABELS[state.detailClass]||'Total Flow')+' • '+nominalLabel()+' • '+fmtDate(state.appliedFilters.closing_date)+' vs '+fmtDate(state.appliedFilters.harian_date);ui().closeMobileFilter?.('reportFlowDetailFilters');ui().openModal('reportFlowDetail');await loadDetailOptions();fetchDetail()}
  function gotoUpdate(){sessionStorage.setItem('flowpar_update',JSON.stringify({kode_kantor:state.detailKode==='000'?'':state.detailKode,kode_kankas:el('reportFlowDetailKankas')?.value||'',korwil:state.detailKorwil,klasifikasi_flow:state.detailClass,closing_date:state.appliedFilters.closing_date,harian_date:state.appliedFilters.harian_date}));window.location.assign('/update-komitmen-flow')}
  function downloadExcel(rows,detail=false,total=state.total){if(!rows.length)return;let table;if(detail){table=detailTable(rows,rows)}else{const all=total?[{...total,kode_cabang:'ALL',nama_kantor:'GRAND TOTAL'},...rows]:rows;table='<table border="1"><thead><tr><th>Kode</th><th>Kantor</th><th>NOA JT/Lain</th><th>Nom JT/Lain</th><th>NOA Pokok 90</th><th>Nom Pokok 90</th><th>NOA Bunga 90</th><th>Nom Bunga 90</th><th>NOA Pokok+Bunga</th><th>Nom Pokok+Bunga</th><th>Total NOA</th><th>Total '+nominalLabel()+'</th></tr></thead><tbody>'+all.map(r=>'<tr><td>'+esc(r.kode_cabang||'')+'</td><td>'+esc(r.nama_kantor||'')+'</td><td>'+num(r.noa_jt_lain)+'</td><td>'+num(r.nom_jt_lain)+'</td><td>'+num(r.noa_pokok_90)+'</td><td>'+num(r.nom_pokok_90)+'</td><td>'+num(r.noa_bunga_90)+'</td><td>'+num(r.nom_bunga_90)+'</td><td>'+num(r.noa_pokok_bunga_90)+'</td><td>'+num(r.nom_pokok_bunga_90)+'</td><td>'+num(r.noa_flow)+'</td><td>'+num(r.baki_debet_flow)+'</td></tr>').join('')+'</tbody></table>'}const blob=new Blob(['\ufeff'+table],{type:'application/vnd.ms-excel;charset=utf-8'}),a=document.createElement('a');a.href=URL.createObjectURL(blob);a.download=(detail?'Detail_':'')+'Flow_PAR_'+(state.appliedFilters.harian_date||'data')+'.xls';document.body.appendChild(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(a.href),1000)}
  async function exportExcel(rowsOrDetail=false,maybeDetail=false){const detail=Array.isArray(rowsOrDetail)?maybeDetail:!!rowsOrDetail;if(detail?!CAN_EXPORT_DETAIL:!CAN_EXPORT_REKAP)return;const currentRows=detail?filteredDetail():visibleRows();if(!currentRows.length)return;const button=el(detail?'reportFlowDetailExport':'reportFlowExport');if(button){button.disabled=true;button.setAttribute('aria-busy','true')}try{const json=await post(API_FLOW,detail?detailPayload('detail'):mainPayload('rekap'));const responseRows=detail?json.data:json.data?.data;const rows=Array.isArray(responseRows)?responseRows:[];const exportRows=detail?filteredDetail(rows):visibleRows(rows);if(exportRows.length)downloadExcel(exportRows,detail,json.data?.grand_total||state.total)}catch(error){console.error(error);window.alert(error.message||('Gagal mengekspor '+(detail?'detail':'rekap')+' Flow PAR.'))}finally{if(button){button.disabled=false;button.removeAttribute('aria-busy')}}}
  function bind(){const filterPanel=el('reportFlowFilterPanel'),filterToggle=el('reportFlowFilterToggle');el('reportFlowApplyFilter')?.addEventListener('click',applyFilters);filterToggle?.addEventListener('click',event=>{event.stopPropagation();setFilterOpen(filterPanel.classList.contains('hidden'))});el('reportFlowSearch')?.addEventListener('input',ui().debounce?ui().debounce(render,160):render);el('reportFlowExport')?.addEventListener('click',()=>exportExcel(visibleRows()));el('reportFlowTable')?.addEventListener('click',event=>{const detail=event.target.closest('[data-detail-code]');if(detail)openDetail(detail.dataset.detailCode,detail.dataset.detailKind);const head=event.target.closest('[data-sort]');if(head){const column=head.dataset.sort;state.sort={column,direction:state.sort.column===column&&state.sort.direction==='asc'?'desc':'asc'};render()}});el('reportFlowTable')?.addEventListener('keydown',event=>{const head=event.target.closest('.mb-sort[data-sort]');if(head&&(event.key==='Enter'||event.key===' ')){event.preventDefault();head.click()}});['reportFlowDetailSearch','reportFlowDetailCommitment'].forEach(id=>el(id)?.addEventListener(id.includes('Search')?'input':'change',()=>{state.detailPage=1;renderDetail()}));el('reportFlowDetailKankas')?.addEventListener('change',fetchDetail);el('reportFlowDetailFooter')?.addEventListener('click',event=>{const page=event.target.closest('[data-page]')?.dataset.page;if(!page)return;state.detailPage+=page==='next'?1:-1;renderDetail()});document.addEventListener('click',event=>{if(filterPanel.classList.contains('hidden'))return;const path=typeof event.composedPath==='function'?event.composedPath():[];const insidePanel=path.includes(filterPanel)||filterPanel.contains(event.target),insideToggle=path.includes(filterToggle)||filterToggle.contains(event.target);if(!insidePanel&&!insideToggle)setFilterOpen(false)});document.addEventListener('keydown',event=>{if(event.key!=='Escape'||filterPanel.classList.contains('hidden'))return;setFilterOpen(false);filterToggle.focus()});window.addEventListener('resize',()=>{if(!filterPanel.classList.contains('hidden'))setFilterOpen(true)})}
  async function init(){if(!(await ensureAccess()))return;prepareToolbar();state.userKode=userKode();await Promise.all([loadDates(),loadKantor()]);state.appliedFilters=draftFilters();updateAppliedSubtitle();bind();loadMain()}
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
</script>
