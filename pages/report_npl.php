<?php
require_once __DIR__ . '/../components/bootstrap.php';
mb_ui_assets('.');

$reportNplTabs = '<div class="mb-segmented" role="tablist" aria-label="Jenis report NPL">'
    . '<button type="button" id="btnReportKolek" class="mb-segmented__btn is-active" data-report-view="kolek" title="Kolektibilitas" aria-label="Kolektibilitas">' . mb_svg('file') . '</button>'
    . '<button type="button" id="btnReportNpl" class="mb-segmented__btn" data-report-view="npl" title="Perbandingan NPL" aria-label="Perbandingan NPL">' . mb_svg('chart') . '</button>'
    . '</div>';

$reportNplCompareHead = mb_build_grouped_thead([
    ['label'=>'Kode','class'=>'mb-code-col mb-sticky-left','sort'=>'kode_unit','attrs'=>['style'=>'width:44px']],
    ['label'=>'Kantor','class'=>'mb-sticky-left-2 mb-text-left','sort'=>'nama_unit','attrs'=>['style'=>'--mb-sticky-1:44px;width:136px']],
    ['label'=>'Closing','class'=>'mb-group','children'=>[
        ['label'=>'Baki Debet','class'=>'mb-group','sort'=>'npl_closing','attrs'=>['style'=>'width:118px']],
        ['label'=>'%','class'=>'mb-group','sort'=>'npl_closing_persen','attrs'=>['style'=>'width:58px']],
    ]],
    ['label'=>'Actual','class'=>'mb-group','children'=>[
        ['label'=>'Baki Debet','class'=>'mb-group','sort'=>'npl_harian','attrs'=>['style'=>'width:118px']],
        ['label'=>'%','class'=>'mb-group','sort'=>'npl_harian_persen','attrs'=>['style'=>'width:58px']],
    ]],
    ['label'=>'Growth','class'=>'mb-group','children'=>[
        ['label'=>'Baki Debet','class'=>'mb-group','sort'=>'selisih_npl','attrs'=>['style'=>'width:112px']],
        ['label'=>'%','class'=>'mb-group','sort'=>'selisih_npl_persen','attrs'=>['style'=>'width:58px']],
    ]],
    ['label'=>'Status','class'=>'mb-group','attrs'=>['style'=>'width:58px']],
]);

mb_render_report_page([
    'id'=>'reportNplPage',
    'class'=>'mb-report-npl',
    'header'=>[
        'id'=>'reportNplHeader',
        'hidden'=>true,
        'title'=>'Monitoring Kredit',
        'subtitle'=>'Rekap kolektibilitas kredit dan perbandingan NPL closing vs actual.',
        'actions'=>[],
    ],
    'toolbar'=>[
        'title'=>'Kolektibilitas',
        'title_id'=>'reportNplTableTitle',
        'before_html'=>$reportNplTabs,
        'search'=>['id'=>'reportNplSearch','placeholder'=>'Cari kode / kantor...'],
        'actions'=>[
            ['attrs'=>['id'=>'reportNplViewSwitch'],'variant'=>'view-switch','icon'=>'list','title'=>'Ganti tampilan','aria_label'=>'Ganti tampilan'],
        ],
    ],
    'table'=>[
        'wrapper_id'=>'reportNplTableWrap',
        'table_id'=>'reportNplTable',
        'loading_id'=>'reportNplLoading',
        'loading_text'=>'Memuat data kredit...',
        'thead_html'=>'',
        'tbody_ids'=>['reportNplTotal','reportNplBody'],
    ],
]);

mb_render_info_modal([
    'id'=>'reportNplInfo',
    'title'=>'Ringkasan Kondisi NPL',
    'subtitle'=>'Sorotan posisi saat ini dan prioritas tindak lanjut.',
    'body_html'=>'
      <div class="mb-npl-brief">
        <div class="mb-npl-brief__alert">
          <strong id="reportNplInfoText">Data mengikuti filter yang sedang dibuka.</strong>
          <span id="reportNplInfoDesc">Gunakan report kolektibilitas untuk melihat komposisi kredit, lalu cek perbandingan NPL untuk membaca perubahan dari closing ke actual.</span>
        </div>
        <div class="mb-npl-brief__metrics">
          <div><span>% NPL Saat Ini</span><strong id="reportNplInfoPct">-</strong></div>
          <div><span>Nominal NPL</span><strong id="reportNplInfoNom">-</strong></div>
          <div><span id="reportNplInfoThirdLabel">NOA NPL</span><strong id="reportNplInfoNoa">-</strong></div>
        </div>
        <div class="mb-npl-brief__section">
          <div class="mb-npl-brief__section-title" id="reportNplInfoSectionTitle">Urutan Prioritas Tindak Lanjut</div>
          <div class="mb-npl-brief__priority-grid">
            <div class="mb-npl-brief__priority mb-npl-brief__priority--blue"><b>1</b><div><strong id="reportNplInfoP1Title">Potensi NPL</strong><span id="reportNplInfoP1Text">Cek debitur berisiko masuk NPL dan follow-up rekening yang masih bisa dicegah.</span></div></div>
            <div class="mb-npl-brief__priority mb-npl-brief__priority--violet"><b>2</b><div><strong id="reportNplInfoP2Title">Flow PAR</strong><span id="reportNplInfoP2Text">Pastikan komitmen pembayaran dan perubahan kolektibilitas dipantau pada posisi harian berikutnya.</span></div></div>
            <div class="mb-npl-brief__priority mb-npl-brief__priority--red"><b>3</b><div><strong id="reportNplInfoP3Title">Selesaikan NPL Terbesar</strong><span id="reportNplInfoP3Text">Fokus pada exposure terbesar, status hukum, agunan, restrukturisasi, dan jalur penyelesaian.</span></div></div>
          </div>
        </div>
        <div class="mb-info-warning"><span>Catatan:</span><div>Keputusan tindak lanjut tetap mengikuti detail rekening, kondisi debitur, dan ketentuan internal yang berlaku.</div></div>
      </div>'
]);
?>

<style>
  #reportNplInfo .mb-modal__icon {
    background:transparent !important;
    border:0 !important;
    box-shadow:none !important;
  }
  #reportNplPage .mb-report-toolbar__title {
    display:flex;
    flex-direction:column;
    align-items:flex-start;
    gap:3px;
    min-width:0;
    overflow:visible;
    white-space:normal;
  }
  #reportNplPage .report-npl__title-line { display:flex; align-items:center; gap:6px; min-width:0; }
  #reportNplPage .report-npl__title-line .mb-info-button,
  #reportNplPage .report-npl__filter-toggle {
    display:inline-flex;
    align-items:center;
    justify-content:center;
    padding:0;
    color:#64748b;
    cursor:pointer;
  }
  #reportNplPage .report-npl__title-line .mb-info-button {
    width:20px;
    height:20px;
    flex:0 0 20px;
    border:0 !important;
    border-radius:4px;
    background:transparent !important;
    box-shadow:none !important;
    transform:none;
  }
  #reportNplPage .report-npl__filter-toggle {
    width:34px;
    height:34px;
    flex:0 0 34px;
    border:1px solid #dbe3ee;
    border-radius:10px;
    background:#fff;
    color:#475569;
    box-shadow:0 1px 2px rgba(15,23,42,.06);
  }
  #reportNplPage .report-npl__title-line .mb-info-button svg { width:14px; height:14px; }
  #reportNplPage .report-npl__filter-toggle svg { width:18px; height:18px; }
  #reportNplPage .report-npl__title-line .mb-info-button:hover { color:#0f172a; }
  #reportNplPage .report-npl__filter-toggle:hover,
  #reportNplPage .report-npl__filter-toggle.is-active { color:#2563eb; border-color:#bfdbfe; background:#eff6ff; }
  #reportNplPage .report-npl__title-line .mb-info-button:focus-visible,
  #reportNplPage .report-npl__filter-toggle:focus-visible { outline:2px solid #64748b; outline-offset:2px; }
  #reportNplPage .report-npl__title-text { margin:0; color:#0f172a; font-size:13px; font-weight:900; line-height:1.1; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
  #reportNplPage .report-npl__subtitle { margin:0; color:#64748b; font-size:8px; font-weight:650; line-height:1.2; white-space:normal; }
  #reportNplPage .mb-table thead th,
  #reportNplPage .mb-table thead .mb-sticky-left,
  #reportNplPage .mb-table thead .mb-sticky-left-2,
  #reportNplPage .mb-table .mb-group {
    background:#f4f4f5;
    color:#52525b;
    box-shadow:0 1px 0 #e4e4e7;
  }
  #reportNplPage .mb-table .mb-group { border-top-color:#d4d4d8; }
  #reportNplPage .mb-table .mb-total-row td,
  #reportNplPage .mb-table .mb-total-row td.mb-sticky-left,
  #reportNplPage .mb-table .mb-total-row td.mb-sticky-left-2 {
    background:#f4f4f5;
    color:#18181b;
    border-bottom:1px solid #e4e4e7;
    box-shadow:0 4px 8px rgba(15,23,42,.05);
  }
  #reportNplNavbarFilterPanel .report-npl-filter-export {
    display:inline-flex;
    align-items:center;
    justify-content:center;
    width:36px;
    height:36px;
    padding:0;
    border:1px solid #dbe3ee;
    border-radius:10px;
    background:#fff;
    color:#334155;
    cursor:pointer;
  }
  #reportNplNavbarFilterPanel .report-npl-filter-export[hidden] { display:none !important; }
  #reportNplNavbarFilterPanel .report-npl-filter-export:hover { background:#eff6ff; border-color:#bfdbfe; color:#2563eb; }
  #reportNplNavbarFilterPanel .report-npl-filter-export:focus-visible { outline:2px solid #64748b; outline-offset:2px; }
  #reportNplNavbarFilterPanel .report-npl-filter-export svg { width:17px; height:17px; }
  #reportNplNavbarFilterPanel .dashboard-navbar-filter__field input,
  #reportNplNavbarFilterPanel .dashboard-navbar-filter__field select { color:#09090b; }
  #reportNplNavbarFilterPanel .report-npl-area-combobox { position:relative; min-width:0; }
  #reportNplNavbarFilterPanel .report-npl-area-combobox[hidden] { display:none !important; }
  #reportNplNavbarFilterPanel .report-npl-area-combobox__options { position:absolute; top:calc(100% + 4px); left:0; right:0; z-index:160; max-height:220px; overflow:auto; padding:4px; border:1px solid #e4e4e7; border-radius:6px; background:#fff; box-shadow:0 8px 18px rgba(24,24,27,.12); }
  #reportNplNavbarFilterPanel .report-npl-area-combobox__option { display:block; width:100%; padding:7px 8px; border:0; border-radius:4px; background:transparent; color:#27272a; font:inherit; font-size:12px; text-align:left; cursor:pointer; }
  #reportNplNavbarFilterPanel .report-npl-area-combobox__option:hover,
  #reportNplNavbarFilterPanel .report-npl-area-combobox__option:focus-visible { background:#f4f4f5; outline:2px solid #2563eb; outline-offset:-2px; }
  #reportNplNavbarFilterPanel .report-npl-area-combobox__empty { padding:8px; color:#71717a; font-size:11px; }
  #reportNplInfo .mb-npl-brief__priority,
  #reportNplInfo .mb-npl-brief__priority--blue,
  #reportNplInfo .mb-npl-brief__priority--violet,
  #reportNplInfo .mb-npl-brief__priority--red { --mb-priority:#a1a1aa; border-left-color:#d4d4d8; }
  #reportNplInfo .mb-npl-brief__priority b { background:#f4f4f5; color:#52525b; }
  #reportNplInfo .mb-npl-brief__alert { border-color:#e2e8f0; background:#f8fafc; color:#475569; }
  #reportNplInfo .mb-npl-brief__alert strong { color:#0f172a; }
  #reportNplInfo .mb-info-warning { border-color:#e2e8f0; background:#f8fafc; color:#475569; }
  #reportNplInfo .mb-info-warning span { color:#334155; }
  #reportNplInfo .mb-npl-brief__priority { border:1px solid #e2e8f0; background:#fff; }
  #reportNplInfo .mb-npl-brief__priority b { background:#f1f5f9; color:#475569; }
  :root[data-monbis-theme="dark"] #reportNplInfo .mb-npl-brief__alert,
  :root[data-monbis-theme="dark"] #reportNplInfo .mb-info-warning { border-color:#334155; background:#111827; color:#cbd5e1; }
  :root[data-monbis-theme="dark"] #reportNplInfo .mb-npl-brief__alert strong,
  :root[data-monbis-theme="dark"] #reportNplInfo .mb-info-warning span { color:#f8fafc; }
  :root[data-monbis-theme="dark"] #reportNplInfo .mb-npl-brief__priority { border-color:#334155; background:#111827; }
  :root[data-monbis-theme="dark"] #reportNplInfo .mb-npl-brief__priority b { background:#1f2937; color:#cbd5e1; }
  :root[data-monbis-theme="dark"] #reportNplPage .report-npl__title-line .mb-info-button { color:#cbd5e1; }
  :root[data-monbis-theme="dark"] #reportNplPage .report-npl__title-line .mb-info-button:hover { color:#f8fafc; }
  :root[data-monbis-theme="dark"] #reportNplPage .report-npl__filter-toggle { background:#0b1220; border-color:#475569; color:#cbd5e1; }
  :root[data-monbis-theme="dark"] #reportNplPage .report-npl__filter-toggle:hover,
  :root[data-monbis-theme="dark"] #reportNplPage .report-npl__filter-toggle.is-active { color:#bfdbfe; border-color:#60a5fa; background:#172554; }
  :root[data-monbis-theme="dark"] #reportNplPage .report-npl__title-text { color:#f4f4f5; }
  :root[data-monbis-theme="dark"] #reportNplPage .report-npl__subtitle { color:#a1a1aa; }
  :root[data-monbis-theme="dark"] #reportNplPage .mb-table thead th,
  :root[data-monbis-theme="dark"] #reportNplPage .mb-table thead .mb-sticky-left,
  :root[data-monbis-theme="dark"] #reportNplPage .mb-table thead .mb-sticky-left-2,
  :root[data-monbis-theme="dark"] #reportNplPage .mb-table .mb-group { background:#1f2937; color:#e2e8f0; box-shadow:0 1px 0 #475569; }
  :root[data-monbis-theme="dark"] #reportNplPage .mb-table .mb-group { border-top-color:#475569; }
  :root[data-monbis-theme="dark"] #reportNplPage .mb-table .mb-total-row td,
  :root[data-monbis-theme="dark"] #reportNplPage .mb-table .mb-total-row td.mb-sticky-left,
  :root[data-monbis-theme="dark"] #reportNplPage .mb-table .mb-total-row td.mb-sticky-left-2 { background:#1b2638; color:#f4f4f5; border-top:1px solid #334155; border-bottom:1px solid #475569; box-shadow:0 4px 8px rgba(0,0,0,.18); }
  :root[data-monbis-theme="dark"] #reportNplNavbarFilterPanel .report-npl-filter-export { border-color:#475569; background:#111827; color:#cbd5e1; }
  :root[data-monbis-theme="dark"] #reportNplNavbarFilterPanel .report-npl-filter-export:hover { border-color:#60a5fa; background:#172554; color:#bfdbfe; }
  :root[data-monbis-theme="dark"] #reportNplNavbarFilterPanel .dashboard-navbar-filter__field input,
  :root[data-monbis-theme="dark"] #reportNplNavbarFilterPanel .dashboard-navbar-filter__field select { color:#f4f4f5; }
  :root[data-monbis-theme="dark"] #reportNplNavbarFilterPanel .report-npl-area-combobox__options { border-color:#3f3f46; background:#18181b; box-shadow:0 8px 18px rgba(0,0,0,.35); }
  :root[data-monbis-theme="dark"] #reportNplNavbarFilterPanel .report-npl-area-combobox__option { color:#e4e4e7; }
  :root[data-monbis-theme="dark"] #reportNplNavbarFilterPanel .report-npl-area-combobox__option:hover,
  :root[data-monbis-theme="dark"] #reportNplNavbarFilterPanel .report-npl-area-combobox__option:focus-visible { background:#27272a; outline-color:#60a5fa; }
  :root[data-monbis-theme="dark"] #reportNplNavbarFilterPanel .report-npl-area-combobox__empty { color:#a1a1aa; }
  :root[data-monbis-theme="dark"] #reportNplInfo .mb-npl-brief__priority b { background:#27272a; color:#d4d4d8; }
  :root[data-monbis-theme="dark"] #reportNplInfo .mb-npl-brief__priority,
  :root[data-monbis-theme="dark"] #reportNplInfo .mb-npl-brief__priority--blue,
  :root[data-monbis-theme="dark"] #reportNplInfo .mb-npl-brief__priority--violet,
  :root[data-monbis-theme="dark"] #reportNplInfo .mb-npl-brief__priority--red { --mb-priority:#71717a; border-left-color:#52525b; }
  #reportNplPage .mb-table thead th,
  #reportNplPage.mb-report-grouped-head .mb-table thead th {
    text-align:center !important;
    vertical-align:middle !important;
    padding-top:6px !important;
    padding-bottom:6px !important;
    border-right:1.5px solid #d4d4d8 !important;
    border-bottom:2px solid #d4d4d8 !important;
  }
  #reportNplPage .report-npl__group-date {
    display:block;
    margin-top:2px;
    color:#71717a;
    font-size:8px;
    font-weight:650;
    line-height:1;
    letter-spacing:0;
    text-transform:none;
    white-space:nowrap;
  }
  :root[data-monbis-theme="dark"] #reportNplPage .mb-table thead th {
    border-right-color:#475569 !important;
    border-bottom-color:#475569 !important;
  }
  :root[data-monbis-theme="dark"] #reportNplPage .report-npl__group-date { color:#a1a1aa; }
  main:has(> #reportNplPage) {
    display:flex;
    flex-direction:column;
    min-height:0;
    padding:0 !important;
    overflow:hidden !important;
  }
  #reportNplPage {
    flex:1 1 auto;
    height:100% !important;
    min-height:0;
    padding:0 !important;
    gap:0 !important;
    box-sizing:border-box;
    overflow:hidden;
  }
  #reportNplPage .mb-report-card--grow {
    flex:1 1 0%;
    height:auto !important;
    min-height:0 !important;
    border-radius:0 !important;
  }
  #reportNplPage .mb-table-region { min-height:0; overflow:hidden; }
  #reportNplPage .mb-table-wrap { height:100%; min-height:0; overflow:auto; border-radius:0 !important; }
  #reportNplPage .mb-report-toolbar__tools { display:grid; grid-template-columns:repeat(3,34px); gap:5px; }
  #reportNplPage .mb-report-toolbar__tools.has-search-open { grid-template-columns:minmax(180px,1fr) 34px 34px; }
  #reportNplPage .report-npl__search-control { display:flex; align-items:center; justify-content:flex-end; gap:4px; min-width:0; }
  #reportNplPage .report-npl__search-control .mb-search { flex:1 1 auto; width:100%; min-width:0; }
  #reportNplPage .report-npl__search-control .mb-field-control { width:100%; }
  #reportNplPage .report-npl__search-toggle[hidden],
  #reportNplPage .report-npl__search-close[hidden],
  #reportNplPage .report-npl__search-control .mb-search[hidden] { display:none !important; }
  #reportNplPage .report-npl__search-toggle,
  #reportNplPage .report-npl__search-close,
  #reportNplPage .report-npl__view-toggle {
    display:inline-flex; align-items:center; justify-content:center; flex:0 0 34px; width:34px; height:34px;
    padding:0; border:0 !important; border-radius:7px; background:transparent !important; color:#64748b;
    box-shadow:none !important; cursor:pointer;
  }
  #reportNplPage .report-npl__search-toggle:hover,
  #reportNplPage .report-npl__search-close:hover,
  #reportNplPage .report-npl__view-toggle:hover { background:transparent !important; color:#18181b; }
  #reportNplPage .report-npl__search-toggle:focus-visible,
  #reportNplPage .report-npl__search-close:focus-visible,
  #reportNplPage .report-npl__view-toggle:focus-visible { outline:2px solid #94a3b8; outline-offset:1px; }
  #reportNplPage .report-npl__search-toggle svg,
  #reportNplPage .report-npl__search-close svg,
  #reportNplPage .report-npl__view-toggle svg { width:16px; height:16px; }
  #reportNplPage .mb-table td.mb-code,
  #reportNplPage .mb-table td.mb-name { color:#18181b !important; }
  #reportNplPage .mb-table td.mb-code { font-family:inherit; font-size:inherit; font-weight:800; }
  #reportNplPage .mb-table .mb-sticky-left-2 {
    border-right:0 !important;
    box-shadow:none !important;
    position:sticky;
  }
  #reportNplPage .mb-table .mb-sticky-left-2::after {
    content:"";
    position:absolute;
    top:0;
    right:0;
    bottom:0;
    width:1px;
    background:#e8eef5;
    pointer-events:none;
  }
  :root[data-monbis-theme="dark"] #reportNplPage .mb-table .mb-sticky-left-2::after { background:#243044; }
  #reportNplPage .report-npl-total-label--mobile { display:none; }
  :root[data-monbis-theme="dark"] #reportNplPage .report-npl__search-toggle,
  :root[data-monbis-theme="dark"] #reportNplPage .report-npl__search-close,
  :root[data-monbis-theme="dark"] #reportNplPage .report-npl__view-toggle { color:#a1a1aa; }
  :root[data-monbis-theme="dark"] #reportNplPage .report-npl__search-toggle:hover,
  :root[data-monbis-theme="dark"] #reportNplPage .report-npl__search-close:hover,
  :root[data-monbis-theme="dark"] #reportNplPage .report-npl__view-toggle:hover { color:#f4f4f5; }
  :root[data-monbis-theme="dark"] #reportNplPage .mb-table td.mb-code,
  :root[data-monbis-theme="dark"] #reportNplPage .mb-table td.mb-name { color:#f4f4f5 !important; }
  @media (max-width:1023px) {
    #reportNplPage .mb-report-toolbar__tools.has-search-open { grid-template-columns:minmax(132px,1fr) 34px 34px; }
  }
  @media (max-width:767px) {
    #reportNplPage { padding-top:8px !important; }
    #reportNplPage .mb-report-toolbar__tools { grid-template-columns:repeat(3,29px); gap:4px; }
    #reportNplPage .mb-report-toolbar__tools.has-search-open { grid-template-columns:minmax(148px,1fr) 29px 29px; }
    #reportNplPage .report-npl__title-line { gap:5px; }
    #reportNplPage .report-npl__title-text { font-size:10.5px; }
    #reportNplPage .report-npl__subtitle { font-size:7.3px; line-height:1.15; }
    #reportNplPage .report-npl__filter-toggle { width:29px; height:29px; flex-basis:29px; border-radius:7px; }
    #reportNplPage .report-npl__filter-toggle svg { width:15px; height:15px; }
    #reportNplPage .report-npl__search-toggle,
    #reportNplPage .report-npl__search-close { width:29px; height:29px; flex-basis:29px; }
    #reportNplPage .report-npl-total-label--desktop { display:none; }
    #reportNplPage .report-npl-total-label--mobile { display:inline; }
    #reportNplPage .mb-table tbody td.mb-name {
      vertical-align:top !important;
      padding-top:4px !important;
      padding-left:7px !important;
      line-height:1.1;
    }
    #reportNplPage.mb-report-grouped-head .mb-table { min-width:500px; }
    #reportNplPage.mb-report-grouped-head .mb-table thead tr:first-child th:nth-child(2),
    #reportNplPage.mb-report-grouped-head .mb-table tbody td:nth-child(2) { width:88px !important; }
    #reportNplPage.mb-report-grouped-head .mb-table thead tr:first-child th:nth-child(3),
    #reportNplPage.mb-report-grouped-head .mb-table thead tr:first-child th:nth-child(4) { width:108px !important; }
    #reportNplPage.mb-report-grouped-head .mb-table thead tr:first-child th:nth-child(5) { width:100px !important; }
    #reportNplPage.mb-report-grouped-head .mb-table thead tr:first-child th:nth-child(6) { width:38px !important; }
    #reportNplPage.mb-report-grouped-head .mb-table thead tr:nth-child(2) th:nth-child(odd) { width:64px !important; }
    #reportNplPage.mb-report-grouped-head .mb-table thead tr:nth-child(2) th:nth-child(even) { width:44px !important; }
    #reportNplPage.mb-report-grouped-head .mb-table thead tr:nth-child(2) th:nth-child(5) { width:56px !important; }
    #reportNplPage.mb-report-grouped-head .mb-table tbody td:nth-child(4),
    #reportNplPage.mb-report-grouped-head .mb-table tbody td:nth-child(6),
    #reportNplPage.mb-report-grouped-head .mb-table tbody td:nth-child(8) { width:44px !important; }
    #reportNplPage.mb-report-grouped-head .mb-table tbody td:nth-child(3),
    #reportNplPage.mb-report-grouped-head .mb-table tbody td:nth-child(5) { width:64px !important; }
    #reportNplPage.mb-report-grouped-head .mb-table tbody td:nth-child(7) { width:56px !important; }
    #reportNplPage.mb-report-grouped-head .mb-table tbody td:nth-child(9) { width:38px !important; }
    #reportNplPage.mb-report-grouped-head .mb-table th,
    #reportNplPage.mb-report-grouped-head .mb-table td { padding:3px 2px; }
    #reportNplPage .mb-table-wrap { -webkit-overflow-scrolling:auto; }
  }
</style>

<script>
(function () {
  const API_NPL = './api/npl/';
  const API_KOLEK = './api/kredit/';
  const API_DATE = './api/date/';
  const API_KODE = './api/kode/';
  const NPL_COMPARE_HEAD = <?= json_encode($reportNplCompareHead, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  const KORWIL = [
    { key:'SEMARANG', label:'Korwil Semarang' },
    { key:'SOLO', label:'Korwil Solo' },
    { key:'BANYUMAS', label:'Korwil Banyumas' },
    { key:'PEKALONGAN', label:'Korwil Pekalongan' },
  ];

  const state = {
    view: 'kolek',
    kantor: [],
    rows: [],
    total: null,
    userKode: '000',
    appliedFilters: null,
    sort: { column:'kode_unit', direction:'asc' },
    abort: null,
  };

  const el = id => document.getElementById(id);
  const num = value => Number(value || 0);
  const esc = value => (window.MonbisUI ? MonbisUI.escape(value) : String(value ?? ''));
  const fmt = value => (window.MonbisUI ? MonbisUI.fmt(value) : new Intl.NumberFormat('id-ID').format(num(value)));
  const fmt2 = value => (window.MonbisUI ? MonbisUI.fmt2(value) : new Intl.NumberFormat('id-ID', { minimumFractionDigits:2, maximumFractionDigits:2 }).format(num(value)));
  const signed = value => {
    const n = num(value);
    if (n > 0) return '+' + fmt(n);
    if (n < 0) return '(' + fmt(Math.abs(n)) + ')';
    return fmt(0);
  };
  const signedPct = value => {
    const n = num(value);
    if (n > 0) return '+' + fmt2(n) + '%';
    if (n < 0) return '-' + fmt2(Math.abs(n)) + '%';
    return fmt2(0) + '%';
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

  async function ensureDevReportAccess() {
    for (let i = 0; i < 15; i += 1) {
      const user = readDevReportUser();
      if (user) {
        if (canAccessDevReport(user)) return true;
        el('reportNplPage').innerHTML = '<section class="mb-report-card mb-dev-denied"><strong>Akses khusus Divisi Operasional</strong><span>Halaman ini masih dalam area review component report.</span></section>';
        return false;
      }
      await new Promise(resolve => setTimeout(resolve, 200));
    }
    return true;
  }

  function codeOf(row) {
    return String(row?.kode_unit || row?.kode_cabang || '').padStart(3, '0');
  }

  function nameOf(row) {
    return row?.nama_unit || row?.nama_kantor || '-';
  }

  function toneClass(value, reverse = false) {
    const n = num(value);
    if (n === 0) return 'mb-muted';
    const bad = reverse ? n < 0 : n > 0;
    return bad ? 'mb-negative' : 'mb-positive';
  }

  function readReportNplFilters() {
    return {
      closing: el('reportNplClosing')?.value || '',
      actual: el('reportNplActual')?.value || '',
      saldo: el('reportNplSaldo')?.value || 'baki_debet',
      area: el('reportNplArea')?.value || 'ALL',
    };
  }

  function selectedAreaPayload(filters = state.appliedFilters) {
    const value = filters?.area || el('reportNplArea')?.value || 'ALL';
    const payload = { kode_kantor:'', korwil:'' };
    if (value.startsWith('CAB-')) payload.kode_kantor = value.replace('CAB-', '');
    if (value.startsWith('KOR-')) payload.korwil = value.replace('KOR-', '');
    return payload;
  }

  function formatFilterDate(value) {
    const parts = String(value || '').split('-');
    return parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : '-';
  }

  function updateReportSubtitle(filters = state.appliedFilters || readReportNplFilters()) {
    const subtitle = el('reportNplSubtitle');
    if (!subtitle) return;
    const closingValue = filters.closing || '';
    const actualValue = filters.actual || '';
    const saldo = Array.from(el('reportNplSaldo')?.options || [])
      .find(option => option.value === filters.saldo)?.textContent?.trim() || 'Baki Debet';
    const areaLabel = Array.from(el('reportNplArea')?.options || [])
      .find(option => option.value === filters.area)?.textContent?.trim() || 'Konsolidasi';
    const area = areaLabel.replace(/^\d{3}\s*[-–]\s*/, '');
    const parts = [];
    if (closingValue) parts.push(formatFilterDate(closingValue));
    if (actualValue) parts.push(formatFilterDate(actualValue));
    parts.push(saldo, area);
    subtitle.textContent = parts.join(' · ');
  }

  function prepareReportNplToolbar() {
    const header = el('reportNplHeader');
    const title = el('reportNplTableTitle');
    if (!header || !title) return;

    const titleText = header.querySelector('.mb-page-header__title');
    if (!titleText) return;
    titleText.id = 'reportNplTableTitleText';
    titleText.className = 'report-npl__title-text';
    titleText.textContent = title.textContent.trim();
    const titleLine = document.createElement('span');
    titleLine.className = 'report-npl__title-line';
    titleLine.append(titleText);

    const filterToggle = el('reportNplNavbarFilterToggle');
    const filterPanel = el('reportNplNavbarFilterPanel');
    const toolbarTools = title.closest('.mb-report-toolbar')?.querySelector('.mb-report-toolbar__tools');
    const switchButton = el('reportNplViewSwitch');
    const searchInput = el('reportNplSearch');
    const searchLabel = searchInput?.closest('.mb-search');
    if (toolbarTools && searchInput && searchLabel && !searchInput.dataset.disclosureReady) {
      const searchControl = document.createElement('div');
      searchControl.className = 'report-npl__search-control';
      const searchToggle = document.createElement('button');
      searchToggle.type = 'button';
      searchToggle.className = 'report-npl__search-toggle';
      searchToggle.title = 'Buka pencarian';
      searchToggle.setAttribute('aria-controls', 'reportNplSearch');
      searchToggle.setAttribute('aria-label', 'Buka pencarian');
      searchToggle.setAttribute('aria-expanded', 'false');
      searchToggle.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.2 4.2"/></svg>';
      const searchClose = document.createElement('button');
      searchClose.type = 'button';
      searchClose.className = 'report-npl__search-close';
      searchClose.title = 'Tutup pencarian';
      searchClose.setAttribute('aria-label', 'Tutup pencarian');
      searchClose.hidden = true;
      searchClose.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>';
      searchLabel.hidden = true;
      searchInput.setAttribute('aria-label', searchInput.placeholder || 'Cari kode atau kantor');
      searchControl.append(searchToggle, searchLabel, searchClose);
      toolbarTools.insertBefore(searchControl, switchButton || toolbarTools.firstChild);

      const setSearchOpen = open => {
        searchControl.classList.toggle('is-open', open);
        toolbarTools.classList.toggle('has-search-open', open);
        searchLabel.hidden = !open;
        searchClose.hidden = !open;
        searchToggle.hidden = open;
        if (open) {
          searchToggle.setAttribute('aria-expanded', 'true');
          searchInput.focus();
        } else {
          searchToggle.setAttribute('aria-expanded', 'false');
          searchInput.value = '';
          renderTable();
          searchToggle.focus();
        }
      };
      searchToggle.addEventListener('click', () => setSearchOpen(true));
      searchClose.addEventListener('click', () => setSearchOpen(false));
      searchInput.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
          event.preventDefault();
          setSearchOpen(false);
        }
      });
      searchInput.dataset.disclosureReady = 'true';
    }
    if (switchButton) {
      switchButton.classList.add('report-npl__view-toggle');
      switchButton.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M9 3v18M13 8h5M13 12h5M13 16h5"/></svg>';
    }
    if (filterToggle) {
      filterToggle.classList.add('report-npl__filter-toggle');
      (toolbarTools || titleLine).append(filterToggle);
      filterToggle.hidden = false;
    }
    if (filterPanel && filterPanel.parentElement !== document.body) document.body.append(filterPanel);
    title.replaceChildren(titleLine);

    const subtitle = header.querySelector('.mb-page-header__subtitle');
    if (subtitle) {
      subtitle.classList.add('report-npl__subtitle');
      subtitle.id = 'reportNplSubtitle';
      title.append(subtitle);
    }
    header.remove();
  }

  function buildAreaOptions() {
    const select = el('reportNplArea');
    if (!select) return;
    const selectedValue = select.value || 'ALL';
    if (state.userKode !== '000') {
      const found = state.kantor.find(item => String(item.kode_kantor).padStart(3, '0') === state.userKode);
      select.innerHTML = `<option value="CAB-${state.userKode}">${state.userKode} - ${esc(found?.nama_kantor || 'Cabang')}</option>`;
      select.disabled = true;
      syncReportNplAreaSearch();
      return;
    }

    let html = '<option value="ALL">Konsolidasi</option>';
    KORWIL.forEach(item => { html += `<option value="KOR-${item.key}">${item.label}</option>`; });
    state.kantor
      .filter(item => String(item.kode_kantor).padStart(3, '0') !== '000')
      .sort((a, b) => String(a.kode_kantor).localeCompare(String(b.kode_kantor), 'id-ID', { numeric:true }))
      .forEach(item => {
        const kode = String(item.kode_kantor).padStart(3, '0');
        html += `<option value="CAB-${kode}">${kode} - ${esc(item.nama_kantor || 'Cabang')}</option>`;
      });
    select.innerHTML = html;
    if (Array.from(select.options).some(option => option.value === selectedValue)) select.value = selectedValue;
    syncReportNplAreaSearch();
  }

  function syncReportNplAreaSearch() {
    const select = el('reportNplArea');
    const combo = el('reportNplAreaCombo');
    const search = el('reportNplAreaSearch');
    const list = el('reportNplAreaOptions');
    if (!select || !combo || !search || !list) return;
    const searchable = select.options.length > 10;
    combo.hidden = !searchable;
    select.hidden = searchable;
    search.disabled = select.disabled;
    search.value = select.selectedOptions[0]?.textContent?.trim() || '';
    list.replaceChildren();
    list.hidden = true;
    search.setAttribute('aria-expanded', 'false');
  }

  function renderReportNplAreaSearch() {
    const select = el('reportNplArea');
    const search = el('reportNplAreaSearch');
    const list = el('reportNplAreaOptions');
    if (!select || !search || !list) return;
    const query = search.value.trim().toLocaleLowerCase();
    list.replaceChildren();
    if (!query) {
      list.hidden = true;
      search.setAttribute('aria-expanded', 'false');
      return;
    }
    const matches = Array.from(select.options).filter(option =>
      [option.value, option.textContent].some(value => String(value || '').toLocaleLowerCase().includes(query))
    );
    if (!matches.length) {
      const empty = document.createElement('div');
      empty.className = 'report-npl-area-combobox__empty';
      empty.textContent = 'Kantor tidak ditemukan.';
      list.append(empty);
    } else {
      matches.forEach(option => {
        const item = document.createElement('button');
        item.type = 'button';
        item.className = 'report-npl-area-combobox__option';
        item.setAttribute('role', 'option');
        item.setAttribute('aria-selected', String(option.selected));
        item.textContent = option.textContent.trim();
        item.addEventListener('click', () => {
          select.value = option.value;
          search.value = option.textContent.trim();
          list.replaceChildren();
          list.hidden = true;
          search.setAttribute('aria-expanded', 'false');
          select.dispatchEvent(new Event('change', { bubbles:true }));
          search.focus();
        });
        list.append(item);
      });
    }
    list.hidden = false;
    search.setAttribute('aria-expanded', 'true');
  }

  function moneyWithNoa(value, noa, cls = '') {
    return `<span class="${cls}">${fmt(value)}</span><span class="mb-subvalue">${fmt(noa)} NOA</span>`;
  }

  function pctBadge(value) {
    const pct = num(value);
    let cls = 'mb-pill--success';
    if (pct > 5) cls = 'mb-pill--danger';
    else if (pct >= 3) cls = 'mb-pill--neutral';
    return `<span class="mb-pill ${cls}">${fmt2(pct)}%</span>`;
  }

  function trendIcon(value) {
    const n = num(value);
    if (n > 0) return '<span class="mb-trend-icon mb-trend-icon--up" title="Naik" aria-label="Naik"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19V5M6 11l6-6 6 6"/></svg></span>';
    if (n < 0) return '<span class="mb-trend-icon mb-trend-icon--down" title="Turun" aria-label="Turun"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M6 13l6 6 6-6"/></svg></span>';
    return '<span class="mb-trend-icon mb-trend-icon--flat" title="Tetap" aria-label="Tetap"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/></svg></span>';
  }

  function setHead(html) {
    const head = document.querySelector('#reportNplTable thead');
    if (head) head.innerHTML = html;
    bindSortHeaders();
  }

  function updateInfoSummary() {
    const t = state.total || {};
    const pct = state.view === 'kolek' ? t.persentase_npl : t.npl_harian_persen;
    const nom = state.view === 'kolek' ? t.bd_npl : t.npl_harian;
    const thirdValue = state.view === 'kolek' ? t.noa_npl : t.selisih_npl;
    const infoText = el('reportNplInfoText');
    const infoPct = el('reportNplInfoPct');
    const infoNom = el('reportNplInfoNom');
    const infoNoa = el('reportNplInfoNoa');
    const infoThirdLabel = el('reportNplInfoThirdLabel');
    if (infoPct) infoPct.textContent = `${fmt2(pct)}%`;
    if (infoNom) infoNom.textContent = `Rp ${fmt(nom)}`;
    if (infoThirdLabel) infoThirdLabel.textContent = state.view === 'kolek' ? 'NOA NPL' : 'Kenaikan NPL';
    if (infoNoa) {
      infoNoa.textContent = state.view === 'kolek'
        ? (thirdValue === undefined || thirdValue === null ? '-' : `${fmt(thirdValue)} NOA`)
        : `Rp ${signed(thirdValue)}`;
      infoNoa.className = state.view === 'npl' ? toneClass(thirdValue) : '';
    }
    if (infoText) {
      const area = el('reportNplArea')?.selectedOptions?.[0]?.textContent || 'Konsolidasi';
      infoText.textContent = state.view === 'kolek'
        ? `Komposisi kolektibilitas ${area}: NPL saat ini ${fmt2(pct)}%.`
        : `Perbandingan NPL ${area}: NPL actual ${fmt2(pct)}%.`;
    }
    const copy = state.view === 'kolek'
      ? {
          desc:'Report ini membaca posisi kredit per kolektibilitas pada tanggal actual. Fokus utama ada di DPK, KL, D, M, total NPL, portofolio, dan rasio NPL.',
          section:'Cara Membaca Kolektibilitas',
          p1:['DPK dan KL','Pantau rekening DPK dan KL sebelum turun menjadi NPL. Prioritaskan follow-up rekening bernominal besar.'],
          p2:['Diragukan dan Macet','Kelompok D dan M adalah sumber utama nominal NPL. Cek agunan, komitmen bayar, restrukturisasi, dan jalur penyelesaian.'],
          p3:['Portofolio dan % NPL','Bandingkan total NPL dengan portofolio agar cabang yang rasio NPL tinggi langsung terlihat.']
        }
      : {
          desc:'Report ini membandingkan posisi NPL closing dengan actual. Icon merah berarti NPL naik, icon hijau berarti NPL turun.',
          section:'Cara Membaca Perbandingan NPL',
          p1:['NPL Naik','Jika selisih positif, cek cabang dan rekening penyumbang kenaikan terbesar sebelum akhir bulan.'],
          p2:['NPL Turun','Jika selisih negatif, pastikan penurunan berasal dari recovery, pelunasan, atau perbaikan kolektibilitas yang valid.'],
          p3:['Tindak Lanjut','Gunakan report kolektibilitas, flow PAR, dan detail NPL untuk menentukan PIC dan langkah penyelesaian.']
        };
    const setText = (id, value) => { const node = el(id); if (node) node.textContent = value; };
    setText('reportNplInfoDesc', copy.desc);
    setText('reportNplInfoSectionTitle', copy.section);
    setText('reportNplInfoP1Title', copy.p1[0]);
    setText('reportNplInfoP1Text', copy.p1[1]);
    setText('reportNplInfoP2Title', copy.p2[0]);
    setText('reportNplInfoP2Text', copy.p2[1]);
    setText('reportNplInfoP3Title', copy.p3[0]);
    setText('reportNplInfoP3Text', copy.p3[1]);
  }

  function renderKolekHead() {
    setHead(`
      <tr>
        <th class="mb-code-col mb-sticky-left mb-sort" data-sort="kode_unit" style="width:44px">Kode <span class="mb-sort-icon"></span></th>
        <th class="mb-sticky-left-2 mb-sort" data-sort="nama_unit" style="--mb-sticky-1:44px;width:136px;text-align:left">Kantor <span class="mb-sort-icon"></span></th>
        <th class="mb-group mb-sort" data-sort="bd_L" style="width:104px">Lancar <span class="mb-sort-icon"></span></th>
        <th class="mb-group mb-sort" data-sort="bd_DP" style="width:100px">DPK <span class="mb-sort-icon"></span></th>
        <th class="mb-group mb-sort" data-sort="bd_KL" style="width:106px">KL <span class="mb-sort-icon"></span></th>
        <th class="mb-group mb-sort" data-sort="bd_D" style="width:104px">D <span class="mb-sort-icon"></span></th>
        <th class="mb-group mb-sort" data-sort="bd_M" style="width:104px">M <span class="mb-sort-icon"></span></th>
        <th class="mb-group mb-sort" data-sort="bd_npl" style="width:106px">NPL <span class="mb-sort-icon"></span></th>
        <th class="mb-group mb-sort" data-sort="total_bd" style="width:112px">Porto <span class="mb-sort-icon"></span></th>
        <th class="mb-group mb-sort" data-sort="persentase_npl" style="width:58px">% <span class="mb-sort-icon"></span></th>
      </tr>`);
  }

  function renderNplHead() {
    setHead(NPL_COMPARE_HEAD);
    const groupedHeaders = document.querySelectorAll('#reportNplTable thead tr:first-child th[colspan="2"]');
    const filters = state.appliedFilters || readReportNplFilters();
    [filters.closing, filters.actual].forEach((value, index) => {
      const header = groupedHeaders[index];
      if (!header) return;
      const label = header.textContent.trim();
      const date = document.createElement('span');
      date.className = 'report-npl__group-date';
      date.textContent = formatFilterDate(value);
      header.replaceChildren(document.createTextNode(label), date);
    });
  }

  function renderKolekRow(row, isTotal = false) {
    const trClass = isTotal ? ' class="mb-total-row"' : '';
    const nameLabel = isTotal
      ? '<span class="report-npl-total-label--desktop">GRAND TOTAL</span><span class="report-npl-total-label--mobile">TOTAL</span>'
      : esc(nameOf(row));
    return `
      <tr${trClass}>
        <td class="mb-code-col mb-sticky-left mb-code">${isTotal ? 'ALL' : esc(codeOf(row))}</td>
        <td class="mb-sticky-left-2 mb-name" style="--mb-sticky-1:44px" title="${esc(isTotal ? 'GRAND TOTAL' : nameOf(row))}">${nameLabel}</td>
        <td class="mb-num">${moneyWithNoa(row.bd_L, row.noa_L)}</td>
        <td class="mb-num">${moneyWithNoa(row.bd_DP, row.noa_DP)}</td>
        <td class="mb-num mb-negative">${moneyWithNoa(row.bd_KL, row.noa_KL, 'mb-negative')}</td>
        <td class="mb-num mb-negative">${moneyWithNoa(row.bd_D, row.noa_D, 'mb-negative')}</td>
        <td class="mb-num mb-negative">${moneyWithNoa(row.bd_M, row.noa_M, 'mb-negative')}</td>
        <td class="mb-num mb-negative">${moneyWithNoa(row.bd_npl, row.noa_npl, 'mb-negative')}</td>
        <td class="mb-num">${moneyWithNoa(row.total_bd, row.total_noa)}</td>
        <td class="mb-noa">${pctBadge(row.persentase_npl)}</td>
      </tr>`;
  }

  function renderNplRow(row, isTotal = false) {
    const diffClass = toneClass(row.selisih_npl);
    const pctClass = toneClass(row.selisih_npl_persen);
    const trClass = isTotal ? ' class="mb-total-row"' : '';
    const nameLabel = isTotal
      ? '<span class="report-npl-total-label--desktop">GRAND TOTAL</span><span class="report-npl-total-label--mobile">TOTAL</span>'
      : esc(nameOf(row));
    return `
      <tr${trClass}>
        <td class="mb-code-col mb-sticky-left mb-code">${isTotal ? 'ALL' : esc(codeOf(row))}</td>
        <td class="mb-sticky-left-2 mb-name" style="--mb-sticky-1:44px" title="${esc(isTotal ? 'GRAND TOTAL' : nameOf(row))}">${nameLabel}</td>
        <td class="mb-num">${fmt(row.npl_closing)}</td>
        <td class="mb-num">${fmt2(row.npl_closing_persen)}%</td>
        <td class="mb-num">${fmt(row.npl_harian)}</td>
        <td class="mb-num">${fmt2(row.npl_harian_persen)}%</td>
        <td class="mb-num ${diffClass}">${signed(row.selisih_npl)}</td>
        <td class="mb-num ${pctClass}">${signedPct(row.selisih_npl_persen)}</td>
        <td class="mb-noa">${trendIcon(row.selisih_npl_persen)}</td>
      </tr>`;
  }

  function sortValue(row, column) {
    if (column === 'kode_unit') return codeOf(row);
    if (column === 'nama_unit') return nameOf(row);
    return row?.[column];
  }

  function sortRows(rows) {
    const column = state.sort.column;
    const dir = state.sort.direction === 'asc' ? 1 : -1;
    return rows.slice().sort((a, b) => {
      const av = sortValue(a, column);
      const bv = sortValue(b, column);
      if (column === 'nama_unit' || column === 'kode_unit') {
        return String(av || '').localeCompare(String(bv || ''), 'id-ID', { numeric:true }) * dir;
      }
      return (num(av) - num(bv)) * dir;
    });
  }

  function renderTable() {
    const q = (el('reportNplSearch')?.value || '').trim().toLowerCase();
    const filtered = state.rows.filter(row => !q || (codeOf(row) + ' ' + nameOf(row)).toLowerCase().includes(q));
    const totalHtml = state.total
      ? (state.view === 'kolek' ? renderKolekRow(state.total, true) : renderNplRow(state.total, true))
      : '';
    const bodyHtml = filtered.length
      ? sortRows(filtered).map(row => state.view === 'kolek' ? renderKolekRow(row) : renderNplRow(row)).join('')
      : `<tr><td colspan="${state.view === 'kolek' ? 10 : 9}" class="mb-empty">Data tidak ditemukan.</td></tr>`;
    el('reportNplTotal').innerHTML = totalHtml;
    el('reportNplBody').innerHTML = bodyHtml;
    updateSortIcons();
  }

  function setView(view) {
    state.view = view;
    state.sort = { column:'kode_unit', direction:'asc' };
    el('reportNplPage')?.classList.toggle('mb-report-grouped-head', view === 'npl');
    el('reportNplTable')?.classList.toggle('mb-table--grouped-head', view === 'npl');
    document.querySelectorAll('[data-report-view]').forEach(btn => btn.classList.toggle('is-active', btn.dataset.reportView === view));
    const switchBtn = el('reportNplViewSwitch');
    if (switchBtn) {
      switchBtn.title = view === 'kolek' ? 'Ganti ke Perbandingan NPL' : 'Ganti ke Kolektibilitas';
      switchBtn.setAttribute('aria-label', switchBtn.title);
    }
    el('reportNplClosingField')?.classList.toggle('hidden', view === 'kolek');
    const titleText = el('reportNplTableTitleText');
    if (titleText) {
      titleText.textContent = view === 'kolek' ? 'Kolektibilitas' : 'Perbandingan NPL';
    }
    if (view === 'kolek') renderKolekHead();
    else renderNplHead();
    fetchData();
  }

  function updateSortIcons() {
    document.querySelectorAll('#reportNplTable .mb-sort').forEach(th => {
      const icon = th.querySelector('.mb-sort-icon');
      const active = th.dataset.sort === state.sort.column;
      if (icon) {
        icon.classList.toggle('is-active', active);
        icon.classList.toggle('is-desc', active && state.sort.direction === 'desc');
      }
    });
  }

  function bindSortHeaders() {
    document.querySelectorAll('#reportNplTable .mb-sort').forEach(th => {
      th.addEventListener('click', () => {
        const column = th.dataset.sort;
        state.sort.direction = state.sort.column === column && state.sort.direction === 'asc' ? 'desc' : 'asc';
        state.sort.column = column;
        renderTable();
      });
    });
    updateSortIcons();
  }

  async function fetchData() {
    const filters = state.appliedFilters || readReportNplFilters();
    const actual = filters.actual;
    const closing = filters.closing;
    if (!actual || (state.view === 'npl' && !closing)) return;
    updateReportSubtitle(filters);
    if (state.abort) state.abort.abort();
    state.abort = new AbortController();
    MonbisUI.showLoading('reportNplLoading', true);
    try {
      const area = selectedAreaPayload(filters);
      const common = {
        harian_date: actual,
        hitung_berdasarkan: filters.saldo,
        kode_kantor: area.kode_kantor,
        korwil: area.korwil,
      };
      const json = state.view === 'kolek'
        ? await MonbisUI.postJson(API_KOLEK, { type:'kolektibilitas', ...common }, { signal:state.abort.signal })
        : await MonbisUI.postJson(API_NPL, { type:'NPL', closing_date:closing, ...common }, { signal:state.abort.signal });

      state.rows = Array.isArray(json.data?.data) ? json.data.data : [];
      state.total = json.data?.grand_total || null;
      updateInfoSummary();
      renderTable();
    } catch (error) {
      if (error.name !== 'AbortError') {
        console.error(error);
        state.rows = [];
        state.total = null;
        updateInfoSummary();
        el('reportNplTotal').innerHTML = '';
        el('reportNplBody').innerHTML = `<tr><td colspan="${state.view === 'kolek' ? 10 : 9}" class="mb-empty mb-negative">Gagal memuat data.</td></tr>`;
      }
    } finally {
      MonbisUI.showLoading('reportNplLoading', false);
    }
  }

  function canExportReportNpl() {
    if (window.__USER?.rbac && window.MonbisRbac?.can) {
      return window.MonbisRbac.can(window.__USER, 'page:report_npl', 'can_export') === true;
    }
    const initial = window.__RBAC_INITIAL__;
    return Boolean(initial?.admin || Number(initial?.permissions?.['page:report_npl']?.can_export) === 1);
  }

  function exportTable() {
    if (!canExportReportNpl()) return;
    const rows = [state.total ? { ...state.total, kode_unit:'ALL', nama_unit:'GRAND TOTAL' } : null, ...sortRows(state.rows)].filter(Boolean);
    const headers = state.view === 'kolek'
      ? ['Kode','Nama Kantor','Lancar','Noa Lancar','DPK','Noa DPK','KL','Noa KL','D','Noa D','M','Noa M','Total NPL','Noa NPL','Portofolio','Noa Portofolio','% NPL']
      : ['Kode','Nama Kantor','Closing Baki Debet','Closing %','Actual Baki Debet','Actual %','Growth Baki Debet','Growth %','Status'];
    const lines = [headers.join('\t')].concat(rows.map(row => state.view === 'kolek'
      ? [row.kode_unit || codeOf(row), row.nama_unit || nameOf(row), row.bd_L, row.noa_L, row.bd_DP, row.noa_DP, row.bd_KL, row.noa_KL, row.bd_D, row.noa_D, row.bd_M, row.noa_M, row.bd_npl, row.noa_npl, row.total_bd, row.total_noa, fmt2(row.persentase_npl)].join('\t')
      : [row.kode_unit || codeOf(row), row.nama_unit || nameOf(row), row.npl_closing, fmt2(row.npl_closing_persen), row.npl_harian, fmt2(row.npl_harian_persen), row.selisih_npl, fmt2(row.selisih_npl_persen), num(row.selisih_npl) > 0 ? 'Naik' : (num(row.selisih_npl) < 0 ? 'Turun' : 'Tetap')].join('\t')
    ));
    const blob = new Blob([lines.join('\n')], { type:'application/vnd.ms-excel;charset=utf-8' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = `${state.view === 'kolek' ? 'Kolektibilitas' : 'Perbandingan_NPL'}_${state.appliedFilters?.actual || 'actual'}.xls`;
    a.click();
    URL.revokeObjectURL(a.href);
  }

  async function init() {
    prepareReportNplToolbar();
    if (!(await ensureDevReportAccess())) return;
    state.userKode = currentUserKode();
    const kantorRequest = MonbisUI.postJson(API_KODE, { type:'kode_kantor' }).then(kodeJson => {
      state.kantor = Array.isArray(kodeJson.data) ? kodeJson.data : [];
      buildAreaOptions();
      updateReportSubtitle();
    }).catch(error => {
      console.warn('Gagal memuat pilihan kantor report NPL', error);
    });
    try {
      const dateJson = await fetch(API_DATE).then(r => r.json());
      const today = new Date().toISOString().slice(0, 10);
      el('reportNplClosing').value = dateJson.data?.last_closing || today;
      el('reportNplActual').value = dateJson.data?.last_created || today;
    } catch (error) {
      console.warn('Gagal memuat default report NPL', error);
      const today = new Date().toISOString().slice(0, 10);
      el('reportNplClosing').value ||= today;
      el('reportNplActual').value ||= today;
    }
    buildAreaOptions();
    state.appliedFilters = readReportNplFilters();
    updateReportSubtitle(state.appliedFilters);
    renderKolekHead();
    updateInfoSummary();
    await fetchData();
    await kantorRequest;
  }

  document.addEventListener('DOMContentLoaded', () => {
    const areaSearch = el('reportNplAreaSearch');
    const areaOptions = el('reportNplAreaOptions');
    areaSearch?.addEventListener('focus', () => areaSearch.select());
    areaSearch?.addEventListener('input', renderReportNplAreaSearch);
    areaSearch?.addEventListener('keydown', event => {
      const firstOption = areaOptions?.querySelector('[role="option"]');
      if ((event.key === 'ArrowDown' || event.key === 'Enter') && firstOption) {
        event.preventDefault();
        firstOption.focus();
      } else if (event.key === 'Escape' && areaOptions && !areaOptions.hidden) {
        event.preventDefault();
        event.stopPropagation();
        areaOptions.hidden = true;
        areaSearch.setAttribute('aria-expanded', 'false');
      }
    });
    areaOptions?.addEventListener('keydown', event => {
      const options = Array.from(areaOptions.querySelectorAll('[role="option"]'));
      const current = options.indexOf(document.activeElement);
      const next = event.key === 'ArrowDown' ? current + 1 : event.key === 'ArrowUp' ? current - 1 : -1;
      if (next >= 0 && next < options.length) {
        event.preventDefault();
        options[next].focus();
      } else if (event.key === 'Escape') {
        event.preventDefault();
        event.stopPropagation();
        areaOptions.hidden = true;
        areaSearch?.setAttribute('aria-expanded', 'false');
        areaSearch?.focus();
      }
    });
    el('reportNplArea')?.addEventListener('change', syncReportNplAreaSearch);
    document.addEventListener('click', event => {
      if (event.target instanceof Element && event.target.closest('#reportNplAreaCombo')) return;
      if (areaOptions) areaOptions.hidden = true;
      areaSearch?.setAttribute('aria-expanded', 'false');
    });
    document.querySelectorAll('[data-report-view]').forEach(btn => {
      btn.addEventListener('click', () => setView(btn.dataset.reportView));
    });
    el('reportNplViewSwitch')?.addEventListener('click', () => setView(state.view === 'kolek' ? 'npl' : 'kolek'));
    el('reportNplSearch')?.addEventListener('input', MonbisUI.debounce(renderTable, 150));
    el('reportNplExport')?.addEventListener('click', exportTable);
    const navbarFilter = el('reportNplNavbarFilterPanel');
    const navbarFilterToggle = el('reportNplNavbarFilterToggle');
    const setNavbarFilterOpen = open => {
      if (!navbarFilter || !navbarFilterToggle) return;
      navbarFilter.classList.toggle('hidden', !open);
      navbarFilterToggle.classList.toggle('is-active', open);
      navbarFilterToggle.setAttribute('aria-expanded', String(open));
      const label = open ? 'Tutup filter report NPL' : 'Buka filter report NPL';
      navbarFilterToggle.setAttribute('aria-label', label);
      navbarFilterToggle.title = label;
      if (open) {
        const anchor = navbarFilterToggle.getBoundingClientRect();
        const margin = 12;
        const width = Math.min(navbarFilter.offsetWidth, window.innerWidth - margin * 2);
        const left = Math.max(margin, Math.min(anchor.left, window.innerWidth - width - margin));
        const below = anchor.bottom + 8;
        const top = below + navbarFilter.offsetHeight <= window.innerHeight - margin
          ? below
          : Math.max(margin, anchor.top - navbarFilter.offsetHeight - 8);
        Object.assign(navbarFilter.style, { position:'fixed', left:`${left}px`, right:'auto', top:`${top}px` });
      }
    };
    el('reportNplApplyFilter')?.addEventListener('click', async () => {
      const draft = readReportNplFilters();
      if (!draft.actual) {
        el('reportNplActual')?.reportValidity();
        return;
      }
      if (state.view === 'npl' && !draft.closing) {
        el('reportNplClosing')?.reportValidity();
        return;
      }
      state.appliedFilters = draft;
      updateReportSubtitle(draft);
      if (state.view === 'npl') renderNplHead();
      setNavbarFilterOpen(false);
      await fetchData();
    });
    navbarFilterToggle?.addEventListener('click', event => {
      event.stopPropagation();
      setNavbarFilterOpen(navbarFilter?.classList.contains('hidden'));
    });
    document.addEventListener('click', event => {
      if (!navbarFilter || navbarFilter.classList.contains('hidden')) return;
      const path = typeof event.composedPath === 'function' ? event.composedPath() : [];
      const clickedInsidePanel = path.includes(navbarFilter) || navbarFilter.contains(event.target);
      const clickedToggle = path.includes(navbarFilterToggle) || navbarFilterToggle?.contains(event.target);
      if (!clickedInsidePanel && !clickedToggle) setNavbarFilterOpen(false);
    });
    document.addEventListener('keydown', event => {
      if (event.key !== 'Escape' || !navbarFilter || navbarFilter.classList.contains('hidden')) return;
      setNavbarFilterOpen(false);
      navbarFilterToggle?.focus();
    });
    init();
  });
})();
</script>
