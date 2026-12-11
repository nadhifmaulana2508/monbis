<?php
require_once __DIR__ . '/../components/bootstrap.php';
mb_ui_assets('.');
$mutasiPermissions = $rbacInitialAccess['permissions']['page:report_mutasi_kredit'] ?? [];
$canExportMutasi = !empty($mutasiPermissions['can_export']);
$canExportMutasiDetail = !empty($mutasiPermissions['can_export_detail']);

mb_render_report_page([
    'id'=>'reportMutasiPage',
    'class'=>'mb-report-mutasi',
    'header'=>[
        'id'=>'reportMutasiHeader',
        'hidden'=>true,
        'title'=>'Mutasi Kredit',
        'subtitle'=>'Realisasi, restrukturisasi, run off, dan perubahan portofolio kredit.',
        'icon'=>mb_svg('chart'),
        'info_modal_id'=>'reportMutasiInfo',
        'actions'=>[],
    ],
    'toolbar'=>[
        'title'=>'Rekap Mutasi Kredit',
        'title_id'=>'reportMutasiTableTitle',
        'search'=>['id'=>'reportMutasiSearch','placeholder'=>'Cari kode / kantor...'],
        'actions'=>[
            ['attrs'=>['id'=>'reportMutasiFilterToggle','aria-expanded'=>'false','aria-controls'=>'reportMutasiFilterPanel'],'class'=>'report-mutasi-filter-toggle','tone'=>'neutral','icon'=>'filter','title'=>'Atur filter','aria_label'=>'Buka filter mutasi kredit'],
        ],
    ],
    'table'=>[
        'wrapper_id'=>'reportMutasiTableWrap',
        'table_id'=>'reportMutasiTable',
        'loading_id'=>'reportMutasiLoading',
        'loading_text'=>'Memuat data mutasi kredit...',
        'class'=>'mb-mutasi-table',
        'colgroup_html'=>'<col style="width:44px"><col style="width:136px"><col style="width:112px"><col style="width:112px"><col class="report-mutasi-col-restruck" style="width:112px"><col style="width:104px"><col style="width:104px"><col style="width:108px"><col style="width:112px"><col style="width:108px">',
        'thead_html'=>'<tr><th class="mb-code-col mb-sticky-left mb-sort" data-sort="kode_kantor">Kode <span class="mb-sort-icon"></span></th><th class="mb-sticky-left-2 mb-text-left mb-sort" style="--mb-sticky-1:44px" data-sort="nama_kantor">Kantor <span class="mb-sort-icon"></span></th><th class="mb-group mb-group--blue mb-sort" data-sort="portofolio_closing">Porto Closing <span class="mb-sort-icon"></span></th><th class="mb-group mb-group--green mb-sort" data-sort="total_realisasi">Realisasi <span class="mb-sort-icon"></span></th><th class="mb-group mb-group--violet mb-sort report-mutasi-col-restruck" data-sort="total_restruck">Restrukturisasi <span class="mb-sort-icon"></span></th><th class="mb-group mb-group--amber mb-sort" data-sort="pelunasan">Lunas <span class="mb-sort-icon"></span></th><th class="mb-group mb-group--blue mb-sort" data-sort="angsuran_murni">Angsuran <span class="mb-sort-icon"></span></th><th class="mb-group mb-group--amber mb-sort" data-sort="total_run_off">Total Run Off <span class="mb-sort-icon"></span></th><th class="mb-group mb-group--cyan mb-sort" data-sort="portofolio_harian">Porto Actual <span class="mb-sort-icon"></span></th><th class="mb-group mb-group--green mb-sort" data-sort="growth">Growth <span class="mb-sort-icon"></span></th></tr>',
        'tbody_ids'=>['reportMutasiTotal','reportMutasiBody'],
    ],
]);

?>
<div id="reportMutasiFilterPanel" class="dashboard-navbar-filter hidden" role="region" aria-label="Filter mutasi kredit">
  <div class="dashboard-navbar-filter__fields" role="group" aria-label="Filter mutasi kredit">
    <div class="dashboard-navbar-filter__field">
      <label for="reportMutasiClosing">Closing (M-1)</label>
      <input type="date" id="reportMutasiClosing" aria-label="Tanggal closing" required onclick="this.showPicker && this.showPicker()">
    </div>
    <div class="dashboard-navbar-filter__field">
      <label for="reportMutasiActual">Actual (Harian)</label>
      <input type="date" id="reportMutasiActual" aria-label="Tanggal actual harian" required onclick="this.showPicker && this.showPicker()">
    </div>
    <div class="dashboard-navbar-filter__field">
      <label for="reportMutasiSaldo">Basis Nominal</label>
      <select id="reportMutasiSaldo" aria-label="Basis nominal">
        <option value="saldo_bank" selected>Saldo Bank</option>
        <option value="baki_debet">Baki Debet</option>
      </select>
    </div>
    <div class="dashboard-navbar-filter__field report-mutasi-area-field">
      <label for="reportMutasiAreaSearch">Kantor</label>
      <div id="reportMutasiAreaCombo" class="report-mutasi-area-combobox" hidden>
        <input type="search" id="reportMutasiAreaSearch" placeholder="Cari kantor atau kode..." autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="reportMutasiAreaOptions" aria-label="Cari kantor atau kode">
        <div id="reportMutasiAreaOptions" class="report-mutasi-area-combobox__options" role="listbox" aria-label="Hasil kantor" hidden></div>
      </div>
      <select id="reportMutasiArea" aria-label="Kantor"><option value="ALL">Konsolidasi</option></select>
    </div>
  </div>
  <div class="dashboard-navbar-filter__actions report-mutasi-filter-actions">
    <button type="button" id="reportMutasiExport" class="report-mutasi-filter-export" aria-label="Ekspor rekap Excel" title="Ekspor rekap Excel" <?= $canExportMutasi ? '' : 'hidden' ?>><?= mb_svg('excel') ?></button>
    <button type="button" id="reportMutasiApplyFilter" class="report-mutasi-filter-apply">Terapkan</button>
  </div>
</div>

<?php
mb_render_info_modal([
    'id'=>'reportMutasiInfo',
    'title'=>'Ringkasan Mutasi Kredit',
    'subtitle'=>'Sorotan produksi, run off, dan perubahan portofolio.',
    'body_html'=>'
      <div class="mb-npl-brief">
        <div class="mb-npl-brief__alert">
          <strong id="reportMutasiInfoText">Data pada ringkasan mengikuti filter yang terakhir diterapkan.</strong>
          <span id="reportMutasiInfoDesc">Growth membandingkan produksi kredit terhadap pengurangan portofolio pada periode terpilih.</span>
        </div>
        <div class="mb-npl-brief__metrics">
          <div><span>Realisasi + Restruk</span><strong id="reportMutasiInfoProduksi">-</strong></div>
          <div><span>Total Run Off</span><strong id="reportMutasiInfoRunOff">-</strong></div>
          <div><span>Growth</span><strong id="reportMutasiInfoGrowth">-</strong></div>
        </div>
        <div class="mb-npl-brief__section">
          <div class="mb-npl-brief__section-title">Cara Membaca Mutasi Kredit</div>
          <div class="mb-npl-brief__priority-grid">
            <div class="mb-npl-brief__priority mb-npl-brief__priority--blue"><b>1</b><div><strong>Produksi Kredit</strong><span>Jumlahkan realisasi baru dan restrukturisasi untuk melihat penambahan kredit selama periode.</span></div></div>
            <div class="mb-npl-brief__priority mb-npl-brief__priority--violet"><b>2</b><div><strong>Total Run Off</strong><span>Pelunasan dan angsuran mengurangi portofolio. Bandingkan nilainya dengan produksi kredit.</span></div></div>
            <div class="mb-npl-brief__priority mb-npl-brief__priority--red"><b>3</b><div><strong>Growth</strong><span>Growth positif berarti produksi lebih besar daripada run off; growth negatif berarti portofolio lebih banyak berkurang.</span></div></div>
          </div>
        </div>
        <div class="mb-info-warning"><span>Catatan:</span><div>Nominal mengikuti hasil backend tanpa pembagian 1.000. Gunakan detail rekening untuk memeriksa transaksi pembentuk realisasi dan restrukturisasi.</div></div>
      </div>'
]);

mb_render_detail_modal([
    'id'=>'reportMutasiDetail',
    'title'=>'Detail Debitur',
    'subtitle'=>'Daftar rekening mutasi kredit',
    'size'=>'lg',
    'mobile_body_id'=>'reportMutasiDetailMobile',
    'search_near_close'=>true,
    'search'=>['id'=>'reportMutasiDetailSearch','placeholder'=>'Cari nama / rekening...'],
]);
?>
<div id="reportMutasiFeedback" class="report-mutasi-feedback" role="status" aria-live="polite" hidden></div>
<style>
  #reportMutasiInfo .mb-modal__icon { background:transparent !important; border:0 !important; box-shadow:none !important; }
  #reportMutasiPage .mb-report-toolbar__title { display:flex; flex-direction:column; align-items:flex-start; gap:3px; min-width:0; overflow:visible; white-space:normal; }
  #reportMutasiPage .report-mutasi__title-line { display:flex; align-items:center; gap:6px; min-width:0; }
  #reportMutasiPage .report-mutasi__title-line .mb-info-button,
  #reportMutasiPage .report-mutasi__filter-toggle { display:inline-flex; align-items:center; justify-content:center; padding:0; color:#64748b; cursor:pointer; }
  #reportMutasiPage .report-mutasi__title-line .mb-info-button { width:20px; height:20px; flex:0 0 20px; border:0 !important; border-radius:4px; background:transparent !important; box-shadow:none !important; transform:none; }
  #reportMutasiPage .report-mutasi__filter-toggle { width:34px; height:34px; flex:0 0 34px; border:1px solid #dbe3ee; border-radius:10px; background:#fff; color:#475569; box-shadow:0 1px 2px rgba(15,23,42,.06); }
  #reportMutasiPage .report-mutasi__title-line .mb-info-button svg { width:14px; height:14px; }
  #reportMutasiPage .report-mutasi__filter-toggle svg { width:18px; height:18px; }
  #reportMutasiPage .report-mutasi__title-line .mb-info-button:hover { color:#0f172a; }
  #reportMutasiPage .report-mutasi__filter-toggle:hover,
  #reportMutasiPage .report-mutasi__filter-toggle.is-active { color:#2563eb; border-color:#bfdbfe; background:#eff6ff; }
  #reportMutasiPage .report-mutasi__title-line .mb-info-button:focus-visible,
  #reportMutasiPage .report-mutasi__filter-toggle:focus-visible { outline:2px solid #64748b; outline-offset:2px; }
  #reportMutasiPage .report-mutasi__title-text { margin:0; color:#0f172a; font-size:13px; font-weight:900; line-height:1.1; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
  #reportMutasiPage .report-mutasi__subtitle { margin:0; color:#64748b; font-size:8px; font-weight:650; line-height:1.2; white-space:normal; }
  #reportMutasiPage .mb-table thead th,
  #reportMutasiPage .mb-table thead .mb-sticky-left,
  #reportMutasiPage .mb-table thead .mb-sticky-left-2,
  #reportMutasiPage .mb-table .mb-group { background:#f4f4f5; color:#52525b; box-shadow:0 1px 0 #e4e4e7; }
  #reportMutasiPage .mb-table .mb-group { border-top-color:#d4d4d8; }
  #reportMutasiPage .mb-table .mb-total-row td,
  #reportMutasiPage .mb-table .mb-total-row td.mb-sticky-left,
  #reportMutasiPage .mb-table .mb-total-row td.mb-sticky-left-2 { background:#f4f4f5; color:#18181b; border-bottom:1px solid #e4e4e7; box-shadow:0 4px 8px rgba(15,23,42,.05); }
  #reportMutasiFilterPanel .report-mutasi-filter-export { display:inline-flex; align-items:center; justify-content:center; width:36px; height:36px; padding:0; border:1px solid #dbe3ee; border-radius:10px; background:#fff; color:#334155; cursor:pointer; }
  #reportMutasiFilterPanel .report-mutasi-filter-export[hidden] { display:none !important; }
  #reportMutasiFilterPanel .report-mutasi-filter-export:hover { background:#eff6ff; border-color:#bfdbfe; color:#2563eb; }
  #reportMutasiFilterPanel .report-mutasi-filter-export:focus-visible { outline:2px solid #64748b; outline-offset:2px; }
  #reportMutasiFilterPanel .report-mutasi-filter-export svg { width:17px; height:17px; }
  #reportMutasiFilterPanel { display:flex; flex-direction:column; width:min(460px,calc(100vw - 24px)); max-width:460px; padding:12px; gap:8px; }
  #reportMutasiFilterPanel.hidden { display:none !important; }
  #reportMutasiFilterPanel .dashboard-navbar-filter__fields { grid-template-columns:repeat(2,minmax(0,1fr)); gap:8px; }
  #reportMutasiFilterPanel .report-mutasi-filter-actions { padding-top:8px; border-top:1px solid #e4e4e7; }
  #reportMutasiFilterPanel .report-mutasi-filter-apply { display:inline-flex; align-items:center; justify-content:center; min-width:86px; height:36px; padding:0 14px; border:1px solid #2563eb; border-radius:8px; background:#2563eb; color:#fff; font-family:inherit; font-size:11px; font-weight:700; line-height:1; cursor:pointer; }
  #reportMutasiFilterPanel .report-mutasi-filter-apply:hover { background:#1d4ed8; border-color:#1d4ed8; }
  #reportMutasiFilterPanel .report-mutasi-filter-apply:focus-visible { outline:2px solid #64748b; outline-offset:2px; }
  #reportMutasiFilterPanel .report-mutasi-filter-apply:disabled { opacity:.6; cursor:wait; }
  #reportMutasiFilterPanel .dashboard-navbar-filter__field input,
  #reportMutasiFilterPanel .dashboard-navbar-filter__field select { color:#09090b; }
  #reportMutasiFilterPanel .report-mutasi-area-combobox { position:relative; min-width:0; }
  #reportMutasiFilterPanel .report-mutasi-area-combobox[hidden] { display:none !important; }
  #reportMutasiFilterPanel .report-mutasi-area-combobox__options { position:absolute; top:calc(100% + 4px); left:0; right:0; z-index:160; max-height:220px; overflow:auto; padding:4px; border:1px solid #e4e4e7; border-radius:6px; background:#fff; box-shadow:0 8px 18px rgba(24,24,27,.12); }
  #reportMutasiFilterPanel .report-mutasi-area-combobox__option { display:block; width:100%; padding:7px 8px; border:0; border-radius:4px; background:transparent; color:#27272a; font:inherit; font-size:12px; text-align:left; cursor:pointer; }
  #reportMutasiFilterPanel .report-mutasi-area-combobox__option:hover,
  #reportMutasiFilterPanel .report-mutasi-area-combobox__option:focus-visible { background:#f4f4f5; outline:2px solid #2563eb; outline-offset:-2px; }
  #reportMutasiFilterPanel .report-mutasi-area-combobox__empty { padding:8px; color:#71717a; font-size:11px; }
  #reportMutasiFeedback { position:fixed; right:16px; bottom:16px; z-index:400; max-width:min(380px,calc(100vw - 32px)); padding:10px 12px; border:1px solid #fecaca; border-radius:8px; background:#fff; color:#991b1b; box-shadow:0 6px 18px rgba(15,23,42,.12); font-size:12px; font-weight:700; line-height:1.4; }
  #reportMutasiFeedback[hidden] { display:none !important; }
  #reportMutasiInfo .mb-npl-brief__priority,
  #reportMutasiInfo .mb-npl-brief__priority--blue,
  #reportMutasiInfo .mb-npl-brief__priority--violet,
  #reportMutasiInfo .mb-npl-brief__priority--red { --mb-priority:#a1a1aa; border-left-color:#d4d4d8; }
  #reportMutasiInfo .mb-npl-brief__priority b { background:#f4f4f5; color:#52525b; }
  #reportMutasiInfo .mb-npl-brief__alert { border-color:#e2e8f0; background:#f8fafc; color:#475569; }
  #reportMutasiInfo .mb-npl-brief__alert strong { color:#0f172a; }
  #reportMutasiInfo .mb-info-warning { border-color:#e2e8f0; background:#f8fafc; color:#475569; }
  #reportMutasiInfo .mb-info-warning span { color:#334155; }
  #reportMutasiInfo .mb-npl-brief__priority { border:1px solid #e2e8f0; background:#fff; }
  #reportMutasiInfo .mb-npl-brief__priority b { background:#f1f5f9; color:#475569; }
  :root[data-monbis-theme="dark"] #reportMutasiInfo .mb-npl-brief__alert,
  :root[data-monbis-theme="dark"] #reportMutasiInfo .mb-info-warning { border-color:#334155; background:#111827; color:#cbd5e1; }
  :root[data-monbis-theme="dark"] #reportMutasiInfo .mb-npl-brief__alert strong,
  :root[data-monbis-theme="dark"] #reportMutasiInfo .mb-info-warning span { color:#f8fafc; }
  :root[data-monbis-theme="dark"] #reportMutasiInfo .mb-npl-brief__priority { border-color:#334155; background:#111827; }
  :root[data-monbis-theme="dark"] #reportMutasiInfo .mb-npl-brief__priority b { background:#1f2937; color:#cbd5e1; }
  :root[data-monbis-theme="dark"] #reportMutasiPage .report-mutasi__title-line .mb-info-button { color:#cbd5e1; }
  :root[data-monbis-theme="dark"] #reportMutasiPage .report-mutasi__title-line .mb-info-button:hover { color:#f8fafc; }
  :root[data-monbis-theme="dark"] #reportMutasiPage .report-mutasi__filter-toggle { background:#0b1220; border-color:#475569; color:#cbd5e1; }
  :root[data-monbis-theme="dark"] #reportMutasiPage .report-mutasi__filter-toggle:hover,
  :root[data-monbis-theme="dark"] #reportMutasiPage .report-mutasi__filter-toggle.is-active { color:#bfdbfe; border-color:#60a5fa; background:#172554; }
  :root[data-monbis-theme="dark"] #reportMutasiPage .report-mutasi__title-text { color:#f4f4f5; }
  :root[data-monbis-theme="dark"] #reportMutasiPage .report-mutasi__subtitle { color:#a1a1aa; }
  :root[data-monbis-theme="dark"] #reportMutasiPage .mb-table thead th,
  :root[data-monbis-theme="dark"] #reportMutasiPage .mb-table thead .mb-sticky-left,
  :root[data-monbis-theme="dark"] #reportMutasiPage .mb-table thead .mb-sticky-left-2,
  :root[data-monbis-theme="dark"] #reportMutasiPage .mb-table .mb-group { background:#1f2937; color:#e2e8f0; box-shadow:0 1px 0 #475569; }
  :root[data-monbis-theme="dark"] #reportMutasiPage .mb-table .mb-group { border-top-color:#475569; }
  #reportMutasiPage .mb-table thead th {
    text-align:center !important;
    vertical-align:middle !important;
    padding-top:6px !important;
    padding-bottom:6px !important;
    border-right:1.5px solid #d4d4d8 !important;
    border-bottom:2px solid #d4d4d8 !important;
  }
  :root[data-monbis-theme="dark"] #reportMutasiPage .mb-table thead th {
    border-right-color:#475569 !important;
    border-bottom-color:#475569 !important;
  }
  :root[data-monbis-theme="dark"] #reportMutasiPage .mb-table .mb-total-row td,
  :root[data-monbis-theme="dark"] #reportMutasiPage .mb-table .mb-total-row td.mb-sticky-left,
  :root[data-monbis-theme="dark"] #reportMutasiPage .mb-table .mb-total-row td.mb-sticky-left-2 { background:#1b2638; color:#f4f4f5; border-top:1px solid #334155; border-bottom:1px solid #475569; box-shadow:0 4px 8px rgba(0,0,0,.18); }
  :root[data-monbis-theme="dark"] #reportMutasiFilterPanel .report-mutasi-filter-export { border-color:#475569; background:#111827; color:#cbd5e1; }
  :root[data-monbis-theme="dark"] #reportMutasiFilterPanel .report-mutasi-filter-export:hover { border-color:#60a5fa; background:#172554; color:#bfdbfe; }
  :root[data-monbis-theme="dark"] #reportMutasiFilterPanel .report-mutasi-filter-actions { border-top-color:#334155; }
  :root[data-monbis-theme="dark"] #reportMutasiFilterPanel .dashboard-navbar-filter__field input,
  :root[data-monbis-theme="dark"] #reportMutasiFilterPanel .dashboard-navbar-filter__field select { color:#f4f4f5; }
  :root[data-monbis-theme="dark"] #reportMutasiFilterPanel .report-mutasi-area-combobox__options { border-color:#3f3f46; background:#18181b; box-shadow:0 8px 18px rgba(0,0,0,.35); }
  :root[data-monbis-theme="dark"] #reportMutasiFilterPanel .report-mutasi-area-combobox__option { color:#e4e4e7; }
  :root[data-monbis-theme="dark"] #reportMutasiFilterPanel .report-mutasi-area-combobox__option:hover,
  :root[data-monbis-theme="dark"] #reportMutasiFilterPanel .report-mutasi-area-combobox__option:focus-visible { background:#27272a; outline-color:#60a5fa; }
  :root[data-monbis-theme="dark"] #reportMutasiFilterPanel .report-mutasi-area-combobox__empty { color:#a1a1aa; }
  :root[data-monbis-theme="dark"] #reportMutasiFeedback { border-color:#7f1d1d; background:#2a1018; color:#fecaca; box-shadow:0 6px 18px rgba(0,0,0,.3); }
  :root[data-monbis-theme="dark"] #reportMutasiInfo .mb-npl-brief__priority b { background:#27272a; color:#d4d4d8; }
  :root[data-monbis-theme="dark"] #reportMutasiInfo .mb-npl-brief__priority,
  :root[data-monbis-theme="dark"] #reportMutasiInfo .mb-npl-brief__priority--blue,
  :root[data-monbis-theme="dark"] #reportMutasiInfo .mb-npl-brief__priority--violet,
  :root[data-monbis-theme="dark"] #reportMutasiInfo .mb-npl-brief__priority--red { --mb-priority:#71717a; border-left-color:#52525b; }
  main:has(> #reportMutasiPage) { display:flex; flex-direction:column; min-height:0; padding:0 !important; overflow:hidden !important; }
  #reportMutasiPage { flex:1 1 auto; height:100% !important; min-height:0; padding:0 !important; gap:0 !important; box-sizing:border-box; overflow:hidden; }
  #reportMutasiPage .mb-report-card--grow { flex:1 1 0%; height:auto !important; min-height:0 !important; border-radius:0 !important; }
  #reportMutasiPage .mb-table-region { min-height:0; overflow:hidden; }
  #reportMutasiPage .mb-table-wrap { height:100%; min-height:0; overflow:auto; overscroll-behavior-x:none; border-radius:0 !important; }
  #reportMutasiPage,
  #reportMutasiPage .mb-report-card--grow,
  #reportMutasiPage .mb-table-region,
  #reportMutasiPage .mb-table-wrap { min-width:0; max-width:100%; }
  main:has(> #reportMutasiPage) { overscroll-behavior-x:none; }
  html:has(#reportMutasiPage),
  body:has(#reportMutasiPage) { overflow-x:clip !important; overscroll-behavior-x:none; }
  #reportMutasiPage .mb-report-toolbar__tools { display:grid; grid-template-columns:repeat(2,34px); gap:5px; }
  #reportMutasiPage .mb-report-toolbar__tools.has-search-open { grid-template-columns:minmax(180px,1fr) 34px; }
  #reportMutasiPage .report-mutasi__search-control { display:flex; align-items:center; justify-content:flex-end; gap:4px; min-width:0; }
  #reportMutasiPage .report-mutasi__search-control .mb-search { flex:1 1 auto; width:100%; min-width:0; }
  #reportMutasiPage .report-mutasi__search-control .mb-field-control { width:100%; }
  #reportMutasiPage .report-mutasi__search-toggle[hidden],
  #reportMutasiPage .report-mutasi__search-close[hidden],
  #reportMutasiPage .report-mutasi__search-control .mb-search[hidden] { display:none !important; }
  #reportMutasiPage .report-mutasi__search-toggle,
  #reportMutasiPage .report-mutasi__search-close { display:inline-flex; align-items:center; justify-content:center; flex:0 0 34px; width:34px; height:34px; padding:0; border:0 !important; border-radius:7px; background:transparent !important; color:#64748b; box-shadow:none !important; cursor:pointer; }
  #reportMutasiPage .report-mutasi__search-toggle:hover,
  #reportMutasiPage .report-mutasi__search-close:hover { background:transparent !important; color:#18181b; }
  #reportMutasiPage .report-mutasi__search-toggle:focus-visible,
  #reportMutasiPage .report-mutasi__search-close:focus-visible { outline:2px solid #94a3b8; outline-offset:1px; }
  #reportMutasiPage .report-mutasi__search-toggle svg,
  #reportMutasiPage .report-mutasi__search-close svg { width:16px; height:16px; }
  #reportMutasiPage .mb-table td.mb-code,
  #reportMutasiPage .mb-table td.mb-name { color:#18181b !important; }
  #reportMutasiPage .mb-table td.mb-code { font-family:inherit; font-size:inherit; font-weight:800; }
  #reportMutasiPage .mb-table .mb-sticky-left-2 { border-right:0 !important; box-shadow:none !important; position:sticky; }
  #reportMutasiPage .mb-table .mb-sticky-left-2::after { content:""; position:absolute; top:0; right:0; bottom:0; width:1px; background:#e8eef5; pointer-events:none; }
  :root[data-monbis-theme="dark"] #reportMutasiPage .mb-table .mb-sticky-left-2::after { background:#243044; }
  :root[data-monbis-theme="dark"] #reportMutasiPage .report-mutasi__search-toggle,
  :root[data-monbis-theme="dark"] #reportMutasiPage .report-mutasi__search-close { color:#a1a1aa; }
  :root[data-monbis-theme="dark"] #reportMutasiPage .report-mutasi__search-toggle:hover,
  :root[data-monbis-theme="dark"] #reportMutasiPage .report-mutasi__search-close:hover { color:#f4f4f5; }
  :root[data-monbis-theme="dark"] #reportMutasiPage .mb-table td.mb-code,
  :root[data-monbis-theme="dark"] #reportMutasiPage .mb-table td.mb-name { color:#f4f4f5 !important; }
  @media (max-width:1023px) {
    #reportMutasiPage .mb-report-toolbar__tools.has-search-open { grid-template-columns:minmax(132px,1fr) 34px; }
  }
  @media (max-width:767px) {
    #reportMutasiPage { padding-top:8px !important; }
    #reportMutasiPage .mb-report-toolbar__tools { grid-template-columns:repeat(2,29px); gap:4px; }
    #reportMutasiPage .mb-report-toolbar__tools.has-search-open { grid-template-columns:minmax(148px,1fr) 29px; }
    #reportMutasiPage .report-mutasi__title-line { gap:5px; }
    #reportMutasiPage .report-mutasi__title-text { font-size:10.5px; }
    #reportMutasiPage .report-mutasi__subtitle { font-size:7.3px; line-height:1.15; }
    #reportMutasiPage .report-mutasi__filter-toggle { width:29px; height:29px; flex-basis:29px; border-radius:7px; }
    #reportMutasiPage .report-mutasi__filter-toggle svg { width:15px; height:15px; }
    #reportMutasiFilterPanel { width:calc(100vw - 16px); max-width:460px; padding:12px; }
    #reportMutasiPage .report-mutasi__search-toggle,
    #reportMutasiPage .report-mutasi__search-close { width:29px; height:29px; flex-basis:29px; }
    #reportMutasiPage .mb-table { min-width:1060px; }
    #reportMutasiPage .mb-table tbody td.mb-name { vertical-align:top !important; padding-top:4px !important; padding-left:7px !important; line-height:1.1; }
    #reportMutasiPage .mb-table th:nth-child(2), #reportMutasiPage .mb-table td:nth-child(2) { width:88px !important; min-width:88px; max-width:88px; }
    #reportMutasiPage .mb-table-wrap { -webkit-overflow-scrolling:auto; }
  }
  @media (prefers-reduced-motion:reduce) {
    #reportMutasiPage *, #reportMutasiFilterPanel * { scroll-behavior:auto !important; transition-duration:.01ms !important; animation-duration:.01ms !important; }
  }
</style>
<script>
(() => {
  'use strict';
  const el = id => document.getElementById(id);
  const api = './api/kredit/', apiKode = './api/kode/', apiDate = './api/date/', apiRbac = './api/rbac/';
  const CAN_EXPORT = <?= $canExportMutasi ? 'true' : 'false' ?>;
  const CAN_EXPORT_DETAIL = <?= $canExportMutasiDetail ? 'true' : 'false' ?>;
  const ICON_EXCEL = <?= json_encode(mb_svg('excel'), JSON_UNESCAPED_SLASHES) ?>;
  const ui = () => window.MonbisUI || {};
  const num = value => Number(value || 0);
  const fmt = value => new Intl.NumberFormat('id-ID').format(Math.round(num(value)));
  const esc = value => ui().escape ? ui().escape(value) : String(value ?? '');
  const state = { rows:[], total:{}, offices:[], detail:[], detailPage:1, detailSize:25, detailType:'', appliedFilters:null, abort:null, sort:{ column:'kode_kantor', direction:'asc' } };

  async function post(url, body, signal) {
    if (!ui().postJson) throw new Error('Komponen MONBIS belum siap.');
    return ui().postJson(url, body || {}, signal ? { signal } : {});
  }
  function previousEnd(value) {
    const parts = String(value || '').split('-').map(Number);
    return parts[0] && parts[1] ? new Date(parts[0], parts[1] - 1, 0).toISOString().slice(0, 10) : '';
  }
  function containTableHorizontalEdge() {
    const wrap = el('reportMutasiTableWrap');
    if (!wrap) return;
    let start = null;
    wrap.addEventListener('touchstart', event => {
      if (event.touches.length !== 1) { start = null; return; }
      start = { x:event.touches[0].clientX, y:event.touches[0].clientY };
    }, { passive:true });
    wrap.addEventListener('touchmove', event => {
      if (!start || event.touches.length !== 1) return;
      const dx = event.touches[0].clientX - start.x;
      const dy = event.touches[0].clientY - start.y;
      if (Math.abs(dx) <= Math.abs(dy)) return;
      const maxScroll = Math.max(0, wrap.scrollWidth - wrap.clientWidth);
      const atStart = wrap.scrollLeft <= 1;
      const atEnd = wrap.scrollLeft >= maxScroll - 1;
      if ((atStart && dx > 0) || (atEnd && dx < 0)) event.preventDefault();
    }, { passive:false });
    const reset = () => { start = null; };
    wrap.addEventListener('touchend', reset, { passive:true });
    wrap.addEventListener('touchcancel', reset, { passive:true });
  }
  function officeName(row) {
    return row.nama_kantor || state.offices.find(item => String(item.kode_kantor).padStart(3, '0') === String(row.kode_kantor).padStart(3, '0'))?.nama_kantor || '-';
  }
  function metric(value, noa, tone) {
    return '<span class="mb-money mb-num ' + (tone || '') + '">' + fmt(value) + '</span>' +
      (noa === null || noa === undefined ? '' : '<span class="mb-subvalue">' + fmt(noa) + ' NOA</span>');
  }
  function readFilters() {
    return { closing:el('reportMutasiClosing').value, actual:el('reportMutasiActual').value, saldo:el('reportMutasiSaldo').value || 'saldo_bank', area:el('reportMutasiArea').value || 'ALL' };
  }
  function formatFilterDate(value) {
    const parts = String(value || '').split('-');
    return parts.length === 3 ? parts[2] + '/' + parts[1] + '/' + parts[0] : '';
  }
  function payload() {
    const filters = state.appliedFilters || readFilters();
    const body = { type:'rekap_realisasi_growth', closing_date:filters.closing, harian_date:filters.actual, nominal_field:filters.saldo || 'saldo_bank' };
    if (filters.area.startsWith('KOR-')) body.korwil = filters.area.slice(4);
    else if (filters.area.startsWith('CAB-')) {
      body.kode_kantor = filters.area.slice(4);
      if (body.kode_kantor === '000') body.pusat_only = true;
    }
    return body;
  }
  function filtered() {
    const query = el('reportMutasiSearch').value.trim().toLocaleLowerCase();
    const rows = state.rows.filter(row => !query || (String(row.kode_kantor) + ' ' + officeName(row)).toLocaleLowerCase().includes(query));
    const column = state.sort.column, multiplier = state.sort.direction === 'desc' ? -1 : 1;
    return rows.sort((left, right) => {
      const a = column === 'nama_kantor' ? officeName(left) : column === 'kode_kantor' ? String(left.kode_kantor || '') : num(left[column]);
      const b = column === 'nama_kantor' ? officeName(right) : column === 'kode_kantor' ? String(right.kode_kantor || '') : num(right[column]);
      return typeof a === 'string' ? a.localeCompare(b, 'id', { numeric:true }) * multiplier : (a - b) * multiplier;
    });
  }
  function rowHtml(row, total) {
    const isTotal = Boolean(total), code = isTotal ? 'ALL' : row.kode_kantor, name = isTotal ? 'GRAND TOTAL' : officeName(row);
    const growth = num(row.growth), hasReal = num(row.noa_realisasi) > 0, hasRestructure = num(row.noa_restruck) > 0;
    const realAttrs = hasReal ? ' data-kind="110" data-kode="' + esc(code) + '" data-name="' + esc(name) + '" role="button" tabindex="0" aria-label="Lihat detail realisasi ' + esc(name) + '"' : '';
    const restructureAttrs = hasRestructure ? ' data-kind="109" data-kode="' + esc(code) + '" data-name="' + esc(name) + '" role="button" tabindex="0" aria-label="Lihat detail restrukturisasi ' + esc(name) + '"' : '';
    return '<tr class="' + (isTotal ? 'mb-total-row' : '') + '">' +
      '<td class="mb-code-col mb-sticky-left mb-code">' + esc(code) + '</td>' +
      '<td class="mb-sticky-left-2 mb-name" style="--mb-sticky-1:44px" title="' + esc(name) + '">' + esc(name) + '</td>' +
      '<td class="mb-num">' + metric(row.portofolio_closing) + '</td>' +
      '<td class="mb-num ' + (hasReal ? 'mb-clickable' : '') + '"' + realAttrs + '>' + metric(row.total_realisasi, row.noa_realisasi) + '</td>' +
      '<td class="mb-num report-mutasi-col-restruck ' + (hasRestructure ? 'mb-clickable' : '') + '"' + restructureAttrs + '>' + metric(row.total_restruck, row.noa_restruck) + '</td>' +
      '<td class="mb-num">' + metric(row.pelunasan) + '</td><td class="mb-num">' + metric(row.angsuran_murni) + '</td>' +
      '<td class="mb-num">' + metric(row.total_run_off, null, 'mb-amber') + '</td><td class="mb-num">' + metric(row.portofolio_harian) + '</td>' +
      '<td class="mb-num ' + (growth < 0 ? 'mb-negative' : 'mb-positive') + '">' + (growth > 0 ? '+' : '') + fmt(growth) + '</td></tr>';
  }
  function updateSortIcons() {
    document.querySelectorAll('#reportMutasiTable .mb-sort').forEach(header => {
      const icon = header.querySelector('.mb-sort-icon'), active = header.dataset.sort === state.sort.column;
      if (icon) { icon.classList.toggle('is-active', active); icon.classList.toggle('is-desc', active && state.sort.direction === 'desc'); }
      header.setAttribute('aria-sort', active ? (state.sort.direction === 'asc' ? 'ascending' : 'descending') : 'none');
    });
  }
  function syncBasisColumns() {
    const hideRestruck = (state.appliedFilters?.saldo || 'saldo_bank') === 'saldo_bank';
    document.querySelectorAll('#reportMutasiTable .report-mutasi-col-restruck').forEach(cell => {
      cell.hidden = hideRestruck;
      cell.style.display = hideRestruck ? 'none' : '';
    });
    const emptyCell = el('reportMutasiBody')?.querySelector('.mb-empty');
    if (emptyCell) emptyCell.colSpan = hideRestruck ? 9 : 10;
  }
  function updateAppliedSubtitle(filters = state.appliedFilters || readFilters()) {
    const subtitle = el('reportMutasiSubtitle');
    if (!subtitle) return;
    const saldo = Array.from(el('reportMutasiSaldo').options).find(option => option.value === filters.saldo)?.textContent?.trim() || 'Saldo Bank';
    const selected = (Array.from(el('reportMutasiArea').options).find(option => option.value === filters.area)?.textContent?.trim() || 'Konsolidasi').replace(/^\d{3}\s*[-–]\s*/, '');
    subtitle.textContent = [formatFilterDate(filters.closing), formatFilterDate(filters.actual), saldo, selected].filter(Boolean).join(' · ');
  }
  function renderInfo() {
    const row = state.total || {}, production = num(row.total_realisasi) + num(row.total_restruck), runOff = num(row.total_run_off), growth = num(row.growth);
    const growthText = (growth > 0 ? '+Rp ' : growth < 0 ? '-Rp ' : 'Rp ') + fmt(Math.abs(growth));
    const position = state.appliedFilters?.actual || '-';
    if (el('reportMutasiInfoText')) el('reportMutasiInfoText').textContent = 'Posisi ' + position + ': growth ' + (growth > 0 ? 'positif' : growth < 0 ? 'negatif' : 'seimbang') + ' sebesar ' + growthText + '.';
    if (el('reportMutasiInfoDesc')) el('reportMutasiInfoDesc').textContent = 'Produksi Rp ' + fmt(production) + ' dibandingkan total run off Rp ' + fmt(runOff) + '.';
    if (el('reportMutasiInfoProduksi')) el('reportMutasiInfoProduksi').textContent = 'Rp ' + fmt(production);
    if (el('reportMutasiInfoRunOff')) el('reportMutasiInfoRunOff').textContent = 'Rp ' + fmt(runOff);
    if (el('reportMutasiInfoGrowth')) {
      el('reportMutasiInfoGrowth').textContent = growthText;
      el('reportMutasiInfoGrowth').className = growth < 0 ? 'mb-negative' : growth > 0 ? 'mb-positive' : '';
    }
    updateAppliedSubtitle();
  }
  function render() {
    el('reportMutasiTotal').innerHTML = state.total ? rowHtml(state.total, true) : '';
    const rows = filtered();
    el('reportMutasiBody').innerHTML = rows.length ? rows.map(row => rowHtml(row, false)).join('') : '<tr><td colspan="10" class="mb-empty">Data tidak ditemukan.</td></tr>';
    syncBasisColumns(); updateSortIcons(); renderInfo();
  }
  async function load() {
    ui().showLoading?.('reportMutasiLoading', true);
    if (state.abort) state.abort.abort();
    state.abort = new AbortController();
    try {
      const json = await post(api, payload(), state.abort.signal);
      const data = json.data?.data || json.data || [];
      state.rows = Array.isArray(data) ? data : [];
      state.total = json.data?.grand_total || json.grand_total || {};
      render();
    } catch (error) {
      if (error.name !== 'AbortError') {
        console.error('Gagal memuat rekap mutasi kredit:', error);
        state.rows = [];
        state.total = null;
        el('reportMutasiTotal').innerHTML = '';
        el('reportMutasiBody').innerHTML = '<tr><td colspan="10" class="mb-empty mb-negative">' + esc(error.message || 'Gagal memuat data.') + '</td></tr>';
        syncBasisColumns();
        renderInfo();
      }
    } finally { ui().showLoading?.('reportMutasiLoading', false); }
  }
  function syncAreaSearch() {
    const select = el('reportMutasiArea'), search = el('reportMutasiAreaSearch');
    const combo = el('reportMutasiAreaCombo'), list = el('reportMutasiAreaOptions');
    if (!select || !search || !combo || !list) return;
    const searchable = select.options.length > 10;
    combo.hidden = !searchable;
    select.hidden = searchable;
    search.value = select.selectedOptions[0]?.textContent?.trim() || '';
    search.disabled = select.disabled;
    search.setAttribute('aria-expanded', 'false');
    list.replaceChildren();
    list.hidden = true;
  }
  function buildAreaOptions() {
    const select = el('reportMutasiArea'), selectedValue = select.value || 'ALL';
    select.disabled = false;
    let html = '<option value="ALL">Konsolidasi</option><option value="KOR-SEMARANG">Korwil Semarang</option><option value="KOR-SOLO">Korwil Solo</option><option value="KOR-BANYUMAS">Korwil Banyumas</option><option value="KOR-PEKALONGAN">Korwil Pekalongan</option>';
    state.offices.filter(item => String(item.kode_kantor).padStart(3, '0') !== '000')
      .sort((a, b) => String(a.kode_kantor).localeCompare(String(b.kode_kantor), 'id-ID', { numeric:true }))
      .forEach(item => {
      const code = String(item.kode_kantor).padStart(3, '0');
      html += '<option value="CAB-' + code + '">' + code + ' - ' + esc(item.nama_kantor || 'Cabang') + '</option>';
    });
    select.innerHTML = html;
    const user = window.getUser?.() || {}, userCode = String(user.kode_kantor || user.kode || user.kode_cabang || '000').padStart(3, '0');
    if (userCode !== '000' && userCode !== '099') {
      const office = state.offices.find(item => String(item.kode_kantor).padStart(3, '0') === userCode);
      select.innerHTML = '<option value="CAB-' + userCode + '">' + userCode + ' - ' + esc(office?.nama_kantor || 'Cabang') + '</option>';
      select.disabled = true;
    }
    if (Array.from(select.options).some(option => option.value === selectedValue)) select.value = selectedValue;
    syncAreaSearch();
  }
  function renderAreaOptions() {
    const search = el('reportMutasiAreaSearch'), list = el('reportMutasiAreaOptions'), query = search.value.trim().toLocaleLowerCase();
    list.replaceChildren();
    if (!query) { list.hidden = true; search.setAttribute('aria-expanded', 'false'); return; }
    const options = Array.from(el('reportMutasiArea').options).filter(option =>
      [option.value, option.textContent].some(value => String(value || '').toLocaleLowerCase().includes(query))
    );
    if (!options.length) {
      const empty = document.createElement('div');
      empty.className = 'report-mutasi-area-combobox__empty';
      empty.textContent = 'Kantor tidak ditemukan.';
      list.append(empty);
    } else {
      options.forEach(option => {
        const item = document.createElement('button');
        item.type = 'button';
        item.className = 'report-mutasi-area-combobox__option';
        item.setAttribute('role', 'option');
        item.setAttribute('aria-selected', String(option.selected));
        item.textContent = option.textContent.trim();
        item.addEventListener('click', () => {
          el('reportMutasiArea').value = option.value;
          search.value = option.textContent.trim();
          list.replaceChildren();
          list.hidden = true;
          search.setAttribute('aria-expanded', 'false');
          el('reportMutasiArea').dispatchEvent(new Event('change', { bubbles:true }));
          search.focus();
        });
        list.append(item);
      });
    }
    list.hidden = false; search.setAttribute('aria-expanded', 'true');
  }
  function setFilterOpen(open) {
    const panel = el('reportMutasiFilterPanel'), toggle = el('reportMutasiFilterToggle');
    if (!panel || !toggle) return;
    panel.classList.toggle('hidden', !open);
    toggle.setAttribute('aria-expanded', String(open)); toggle.classList.toggle('is-active', open);
    const label = open ? 'Tutup filter mutasi kredit' : 'Buka filter mutasi kredit';
    toggle.setAttribute('aria-label', label); toggle.title = label;
    if (!open) return;
    const anchor = toggle.getBoundingClientRect(), margin = 12;
    const width = Math.min(panel.offsetWidth, window.innerWidth - margin * 2);
    const left = Math.max(margin, Math.min(anchor.left, window.innerWidth - width - margin));
    const below = anchor.bottom + 8;
    const top = below + panel.offsetHeight <= window.innerHeight - margin
      ? below
      : Math.max(margin, anchor.top - panel.offsetHeight - 8);
    Object.assign(panel.style, { position:'fixed', left:left + 'px', right:'auto', top:top + 'px' });
  }
  function prepareToolbar() {
    const header = el('reportMutasiHeader'), title = el('reportMutasiTableTitle');
    const tools = title?.closest('.mb-report-toolbar')?.querySelector('.mb-report-toolbar__tools');
    const searchInput = el('reportMutasiSearch'), searchLabel = searchInput?.closest('.mb-search'), filterToggle = el('reportMutasiFilterToggle'), panel = el('reportMutasiFilterPanel');
    if (title && header) {
      const titleText = header.querySelector('.mb-page-header__title');
      if (!titleText) return;
      titleText.id = 'reportMutasiTableTitleText';
      titleText.className = 'report-mutasi__title-text';
      titleText.textContent = title.textContent.trim();
      const info = header.querySelector('.mb-info-button'), subtitle = header.querySelector('.mb-page-header__subtitle');
      const line = document.createElement('span');
      line.className = 'report-mutasi__title-line';
      line.append(titleText);
      if (info) line.append(info);
      title.replaceChildren(line);
      if (subtitle) { subtitle.className = 'report-mutasi__subtitle'; subtitle.id = 'reportMutasiSubtitle'; title.append(subtitle); }
      header.remove();
    }
    if (tools && searchInput && searchLabel && !searchInput.dataset.disclosureReady) {
      const control = document.createElement('div'), openButton = document.createElement('button'), closeButton = document.createElement('button');
      control.className = 'report-mutasi__search-control';
      openButton.type = 'button'; openButton.className = 'report-mutasi__search-toggle'; openButton.setAttribute('aria-controls', 'reportMutasiSearch');
      openButton.setAttribute('aria-label', 'Buka pencarian'); openButton.setAttribute('aria-expanded', 'false'); openButton.title = 'Buka pencarian';
      openButton.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.2 4.2"/></svg>';
      closeButton.type = 'button'; closeButton.className = 'report-mutasi__search-close'; closeButton.setAttribute('aria-label', 'Tutup pencarian'); closeButton.title = 'Tutup pencarian'; closeButton.hidden = true;
      closeButton.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>';
      searchLabel.hidden = true; searchLabel.setAttribute('aria-label', searchInput.placeholder || 'Cari kode atau kantor');
      control.append(openButton, searchLabel, closeButton); tools.insertBefore(control, filterToggle || tools.firstChild);
      const toggleSearch = open => {
        control.classList.toggle('is-open', open); searchLabel.hidden = !open; closeButton.hidden = !open; openButton.hidden = open;
        tools.classList.toggle('has-search-open', open);
        if (open) { openButton.setAttribute('aria-expanded', 'true'); searchInput.focus(); }
        else { openButton.setAttribute('aria-expanded', 'false'); searchInput.value = ''; render(); openButton.focus(); }
      };
      openButton.addEventListener('click', () => toggleSearch(true)); closeButton.addEventListener('click', () => toggleSearch(false));
      searchInput.addEventListener('keydown', event => { if (event.key === 'Escape') { event.preventDefault(); toggleSearch(false); } });
      searchInput.dataset.disclosureReady = 'true';
    }
    if (filterToggle) {
      filterToggle.classList.add('dashboard-navbar-filter-toggle', 'report-mutasi__filter-toggle');
      filterToggle.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 4h-7m-4 0H3m18 8h-9m-4 0H3m18 8h-5m-4 0H3"></path><path d="M14 2v4M8 10v4M16 18v4"></path></svg>';
      (tools || title).append(filterToggle);
      filterToggle.hidden = false;
    }
    if (panel && panel.parentElement !== document.body) document.body.append(panel);
    document.querySelectorAll('#reportMutasiTable .mb-sort').forEach(cell => {
      cell.tabIndex = 0;
      cell.setAttribute('aria-label', 'Urutkan berdasarkan ' + cell.childNodes[0].textContent.trim());
    });
  }
  function showFeedback(message) {
    const feedback = el('reportMutasiFeedback'); feedback.textContent = message; feedback.hidden = false;
    window.clearTimeout(showFeedback.timer); showFeedback.timer = window.setTimeout(() => { feedback.hidden = true; }, 5000);
  }
  async function authorizeExport(permission) {
    await post(apiRbac, { type:'authorize_report_export', feature_key:'page:report_mutasi_kredit', permission:permission });
  }
  function downloadExcel(html, filename) {
    const blob = new Blob(['\ufeff' + html], { type:'application/vnd.ms-excel;charset=utf-8' }), link = document.createElement('a');
    link.href = URL.createObjectURL(blob); link.download = filename; document.body.appendChild(link); link.click(); document.body.removeChild(link); URL.revokeObjectURL(link.href);
  }
  async function exportTable() {
    const button = el('reportMutasiExport');
    if (!CAN_EXPORT || button.disabled) return;
    button.disabled = true;
    try {
      await authorizeExport('can_export');
      downloadExcel('<html><meta charset="utf-8"><body>' + el('reportMutasiTable').outerHTML + '</body></html>', 'Mutasi_Kredit_' + (state.appliedFilters?.actual || 'data') + '.xls');
    } catch (error) { showFeedback(error.message || 'Ekspor rekap tidak diizinkan.'); }
    finally { button.disabled = false; }
  }
  function detailRows() {
    const query = el('reportMutasiDetailSearch').value.trim().toLocaleLowerCase();
    return state.detail.filter(row => !query || (String(row.no_rekening || '') + ' ' + String(row.nama_nasabah || '') + ' ' + String(row.nama_ao || '')).toLocaleLowerCase().includes(query));
  }
  function renderDetailFooter(totalRows, totalPages) {
    const footer = el('reportMutasiDetailFooter'); if (!footer) return;
    if (!totalRows) { footer.classList.add('is-hidden'); footer.innerHTML = ''; return; }
    footer.classList.remove('is-hidden');
    const from = (state.detailPage - 1) * state.detailSize + 1, to = Math.min(totalRows, state.detailPage * state.detailSize);
    const exportButton = CAN_EXPORT_DETAIL ? '<button type="button" class="mb-detail-footer-icon mb-detail-footer-icon--export" id="reportMutasiDetailExport" title="Ekspor detail" aria-label="Ekspor detail">' + ICON_EXCEL + '</button>' : '';
    footer.innerHTML = '<div class="mb-detail-page-info">Data ' + fmt(from) + ' - ' + fmt(to) + ' dari ' + fmt(totalRows) + '</div><div class="mb-detail-page-actions">' +
      (exportButton ? '<span class="mb-detail-footer-actions">' + exportButton + '</span>' : '') +
      '<span class="mb-detail-pagination"><button type="button" class="mb-detail-page-btn" id="reportMutasiDetailPrev" ' + (state.detailPage <= 1 ? 'disabled' : '') + '>&lsaquo; Prev</button>' +
      '<span class="mb-detail-page-status">Hal ' + fmt(state.detailPage) + ' / ' + fmt(totalPages) + '</span>' +
      '<button type="button" class="mb-detail-page-btn" id="reportMutasiDetailNext" ' + (state.detailPage >= totalPages ? 'disabled' : '') + '>Next &rsaquo;</button></span></div>';
    el('reportMutasiDetailExport')?.addEventListener('click', exportDetailExcel);
    el('reportMutasiDetailPrev')?.addEventListener('click', () => { if (state.detailPage > 1) { state.detailPage--; renderDetail(); } });
    el('reportMutasiDetailNext')?.addEventListener('click', () => { if (state.detailPage < totalPages) { state.detailPage++; renderDetail(); } });
  }
  function renderDetailMobile(rows, kind) {
    const mobile = el('reportMutasiDetailMobile'); if (!mobile) return;
    if (!rows.length) { mobile.innerHTML = '<div class="mb-empty">Detail tidak ditemukan.</div>'; return; }
    mobile.innerHTML = rows.map(row => '<article class="mb-detail-card"><div class="mb-detail-card__head"><div class="mb-detail-card__identity"><div class="mb-detail-card__name">' +
      esc(row.nama_nasabah || '-') + '</div><div class="mb-detail-card__meta">' + esc(row.no_rekening || '-') + ' / ' + esc(row.nama_ao || '-') +
      '</div></div><span class="mb-pill mb-pill--blue">' + esc(kind) + '</span></div><div class="mb-detail-card__address"><span>Alamat</span><strong>' +
      esc(row.alamat || '-') + '</strong></div><div class="mb-detail-card__metrics"><div class="mb-detail-card__metric"><span>Plafond</span><strong>Rp ' + fmt(row.plafond) +
      '</strong></div><div class="mb-detail-card__metric"><span>Tgl Realisasi</span><strong>' + esc(row.tgl_realisasi || '-') +
      '</strong></div><div class="mb-detail-card__metric"><span>Kankas</span><strong>' + esc(row.nama_kankas || '-') +
      '</strong></div><div class="mb-detail-card__metric"><span>AO</span><strong>' + esc(row.nama_ao || '-') + '</strong></div></div></article>').join('');
  }
  function renderDetail() {
    const all = detailRows(), totalPlafond = state.detail.reduce((sum, row) => sum + num(row.plafond), 0);
    const average = state.detail.length ? totalPlafond / state.detail.length : 0;
    const pages = Math.max(1, Math.ceil(all.length / state.detailSize));
    state.detailPage = Math.min(Math.max(1, state.detailPage), pages);
    const rows = all.slice((state.detailPage - 1) * state.detailSize, state.detailPage * state.detailSize);
    const kind = state.detailType === '110' ? 'Realisasi Baru' : 'Restrukturisasi', summary = el('reportMutasiDetailSummary');
    summary.classList.remove('is-hidden');
    summary.innerHTML = '<div class="mb-summary-card mb-summary-card--blue"><div class="mb-summary-card__label">Total Debitur</div><div class="mb-summary-card__value">' + fmt(state.detail.length) +
      '</div></div><div class="mb-summary-card mb-summary-card--green"><div class="mb-summary-card__label">Total Plafond</div><div class="mb-summary-card__value">Rp ' + fmt(totalPlafond) +
      '</div></div><div class="mb-summary-card mb-summary-card--amber"><div class="mb-summary-card__label">Rata-rata Plafond</div><div class="mb-summary-card__value">Rp ' + fmt(average) +
      '</div></div><div class="mb-summary-card"><div class="mb-summary-card__label">Jenis Transaksi</div><div class="mb-summary-card__value">' + esc(kind) + '</div></div>';
    renderDetailMobile(rows, kind);
    el('reportMutasiDetailBody').innerHTML = '<table class="mb-table mb-detail-mini"><thead><tr><th>Rekening</th><th>Nama Nasabah</th><th>Alamat</th><th>Kankas</th><th>AO</th><th>Tgl Realisasi</th><th>Plafond</th></tr></thead><tbody>' +
      (rows.map(row => '<tr><td class="mb-code">' + esc(row.no_rekening) + '</td><td class="mb-name">' + esc(row.nama_nasabah) + '</td><td>' + esc(row.alamat || '-') +
        '</td><td>' + esc(row.nama_kankas || '-') + '</td><td>' + esc(row.nama_ao || '-') + '</td><td>' + esc(row.tgl_realisasi || '-') + '</td><td class="mb-text-right">' +
        fmt(row.plafond) + '</td></tr>').join('') || '<tr><td colspan="7" class="mb-empty">Detail tidak ditemukan.</td></tr>') + '</tbody></table>';
    renderDetailFooter(all.length, pages);
    const content = el('reportMutasiDetailBody').closest('.mb-detail-content'); if (content) content.scrollTop = 0;
  }
  async function openDetail(kind, code, name) {
    state.detail = []; state.detailPage = 1; state.detailType = kind;
    const filters = state.appliedFilters || readFilters();
    el('reportMutasiDetailTitle').textContent = (kind === '110' ? 'Realisasi Baru' : 'Restrukturisasi') + ' - ' + name;
    el('reportMutasiDetailSubtitle').textContent = 'Posisi ' + filters.actual;
    el('reportMutasiDetailSearch').value = ''; el('reportMutasiDetailSummary').classList.add('is-hidden');
    ui().openModal?.('reportMutasiDetail');
    el('reportMutasiDetailBody').innerHTML = '<div class="mb-empty">Memuat detail debitur...</div>';
    el('reportMutasiDetailMobile').innerHTML = '<div class="mb-empty">Memuat detail debitur...</div>';
    renderDetailFooter(0, 1);
    const body = { type:'detail_realisasi_growth', closing_date:filters.closing, harian_date:filters.actual, nominal_field:filters.saldo || 'saldo_bank', kode_trans:kind, page:1, limit:10000 }, area = filters.area;
    if (code !== 'ALL' && String(code).length === 3) body.kode_kantor = code;
    else if (area.startsWith('KOR-')) body.korwil = area.slice(4);
    else if (area.startsWith('CAB-')) body.kode_kantor = area.slice(4);
    if (body.kode_kantor === '000') body.pusat_only = true;
    try {
      const json = await post(api, body);
      state.detail = Array.isArray(json.data) ? json.data : (json.data?.data || []);
      renderDetail();
    } catch (error) {
      state.detail = []; el('reportMutasiDetailBody').innerHTML = '<div class="mb-empty mb-negative">Gagal mengambil detail.</div>';
      renderDetailMobile([], ''); renderDetailFooter(0, 1);
    }
  }
  async function exportDetailExcel() {
    const button = el('reportMutasiDetailExport');
    if (!CAN_EXPORT_DETAIL || !button || button.disabled) return;
    const rows = detailRows(); if (!rows.length) return;
    button.disabled = true;
    try {
      await authorizeExport('can_export_detail');
      let html = '<table border="1"><thead><tr><th>Rekening</th><th>Nama Nasabah</th><th>Alamat</th><th>Kankas</th><th>AO</th><th>Tanggal Realisasi</th><th>Plafond</th></tr></thead><tbody>';
      rows.forEach(row => { html += '<tr><td style="mso-number-format:' + "'\\@'" + '">' + esc(row.no_rekening || '') + '</td><td>' + esc(row.nama_nasabah || '') +
        '</td><td>' + esc(row.alamat || '') + '</td><td>' + esc(row.nama_kankas || '') + '</td><td>' + esc(row.nama_ao || '') + '</td><td>' +
        esc(row.tgl_realisasi || '') + '</td><td>' + num(row.plafond) + '</td></tr>'; });
      html += '</tbody></table>';
      downloadExcel(html, 'Detail_Mutasi_Kredit_' + (state.appliedFilters?.actual || 'data') + '.xls');
    } catch (error) { showFeedback(error.message || 'Ekspor detail tidak diizinkan.'); }
    finally { button.disabled = false; }
  }
  async function loadDefaultDates() {
    let data = {};
    try {
      const response = await fetch(apiDate), json = await response.json();
      if (!response.ok || Number(json.status) !== 200) throw new Error(json.message || 'Gagal memuat tanggal');
      data = json.data || {};
    } catch (error) { console.error('Gagal memuat tanggal default:', error); }
    const now = new Date(), today = [now.getFullYear(), String(now.getMonth() + 1).padStart(2, '0'), String(now.getDate()).padStart(2, '0')].join('-');
    const actual = String(data.last_created || today), closing = String(data.last_closing || previousEnd(actual));
    el('reportMutasiActual').value = actual; el('reportMutasiClosing').value = closing;
  }
  async function loadOffices() {
    const json = await post(apiKode, { type:'kode_kantor' });
    state.offices = Array.isArray(json.data) ? json.data : [];
    buildAreaOptions();
  }
  async function init() {
    prepareToolbar();
    await Promise.all([
      loadDefaultDates(),
      loadOffices().catch(error => { console.error('Gagal memuat daftar kantor:', error); state.offices = []; buildAreaOptions(); }),
    ]);
    state.appliedFilters = readFilters();
    syncBasisColumns();
    await load();
  }

  document.addEventListener('DOMContentLoaded', () => {
    containTableHorizontalEdge();
    const areaSearch = el('reportMutasiAreaSearch');
    const areaCombo = el('reportMutasiAreaCombo');
    const areaOptions = el('reportMutasiAreaOptions');
    const filterPanel = el('reportMutasiFilterPanel');
    const filterToggle = el('reportMutasiFilterToggle');

    el('reportMutasiActual').addEventListener('change', () => {
      el('reportMutasiClosing').value = previousEnd(el('reportMutasiActual').value);
    });
    el('reportMutasiArea').addEventListener('change', syncAreaSearch);
    areaSearch.addEventListener('focus', () => areaSearch.select());
    areaSearch.addEventListener('input', renderAreaOptions);
    areaSearch.addEventListener('keydown', event => {
      const firstOption = areaOptions.querySelector('[role="option"]');
      if ((event.key === 'ArrowDown' || event.key === 'Enter') && firstOption) {
        event.preventDefault();
        firstOption.focus();
      } else if (event.key === 'Escape' && !areaOptions.hidden) {
        event.preventDefault();
        event.stopPropagation();
        areaOptions.hidden = true;
        areaSearch.setAttribute('aria-expanded', 'false');
      }
    });
    areaOptions.addEventListener('keydown', event => {
      const options = Array.from(areaOptions.querySelectorAll('[role="option"]'));
      const current = options.indexOf(document.activeElement);
      const next = event.key === 'ArrowDown' ? current + 1 : event.key === 'ArrowUp' ? current - 1 : -1;
      if (next >= 0 && next < options.length) {
        event.preventDefault();
        options[next].focus();
      } else if (event.key === 'Enter' && options.includes(document.activeElement)) {
        event.preventDefault();
        document.activeElement.click();
      } else if (event.key === 'Escape') {
        event.preventDefault();
        event.stopPropagation();
        areaOptions.hidden = true;
        areaSearch.setAttribute('aria-expanded', 'false');
        areaSearch.focus();
      }
    });
    el('reportMutasiFilterToggle').addEventListener('click', event => {
      event.stopPropagation();
      setFilterOpen(filterPanel.classList.contains('hidden'));
    });
    el('reportMutasiApplyFilter').addEventListener('click', async () => {
      const draft = readFilters();
      if (!draft.actual) { el('reportMutasiActual').reportValidity(); return; }
      if (!draft.closing) { el('reportMutasiClosing').reportValidity(); return; }
      state.appliedFilters = { ...draft };
      state.sort = { column:'kode_kantor', direction:'asc' };
      syncBasisColumns();
      updateAppliedSubtitle(draft);
      setFilterOpen(false);
      await load();
    });
    el('reportMutasiSearch').addEventListener('input', ui().debounce(render, 150));
    el('reportMutasiExport').addEventListener('click', exportTable);
    el('reportMutasiDetailSearch').addEventListener('input', () => {
      state.detailPage = 1;
      renderDetail();
    });
    el('reportMutasiTable').addEventListener('click', event => {
      const header = event.target.closest('.mb-sort[data-sort]');
      if (header) {
        const column = header.dataset.sort;
        state.sort.direction = state.sort.column === column && state.sort.direction === 'asc' ? 'desc' : 'asc';
        state.sort.column = column;
        render();
        return;
      }
      const detail = event.target.closest('[data-kind]');
      if (detail) openDetail(detail.dataset.kind, detail.dataset.kode, detail.dataset.name);
    });
    el('reportMutasiTable').addEventListener('keydown', event => {
      const header = event.target.closest('.mb-sort[data-sort]');
      if (header && (event.key === 'Enter' || event.key === ' ')) {
        event.preventDefault();
        header.click();
        return;
      }
      const detail = event.target.closest('[data-kind]');
      if (detail && (event.key === 'Enter' || event.key === ' ')) {
        event.preventDefault();
        openDetail(detail.dataset.kind, detail.dataset.kode, detail.dataset.name);
      }
    });
    document.addEventListener('click', event => {
      if (!areaCombo.contains(event.target)) {
        areaOptions.hidden = true;
        areaSearch.setAttribute('aria-expanded', 'false');
      }
      if (filterPanel.classList.contains('hidden')) return;
      const path = typeof event.composedPath === 'function' ? event.composedPath() : [];
      const clickedInsidePanel = path.includes(filterPanel) || filterPanel.contains(event.target);
      const clickedToggle = path.includes(filterToggle) || filterToggle.contains(event.target);
      if (!clickedInsidePanel && !clickedToggle) setFilterOpen(false);
    });
    document.addEventListener('keydown', event => {
      if (event.key !== 'Escape' || filterPanel.classList.contains('hidden')) return;
      setFilterOpen(false);
      filterToggle.focus();
    });
    init();
  });
})();
</script>
