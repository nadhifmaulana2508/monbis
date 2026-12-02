<?php
require_once __DIR__ . '/../components/bootstrap.php';
require_once __DIR__ . '/../components/page-header.php';
require_once __DIR__ . '/../components/data-table.php';
require_once __DIR__ . '/../components/report-page.php';
mb_ui_assets('.');
$csCallPermissions = is_array($rbacInitialAccess ?? null)
    ? ($rbacInitialAccess['permissions']['page:cs_call'] ?? [])
    : [];
$csCallCanCreate = !empty($csCallPermissions['can_create']);
$csCallCanUpdate = !empty($csCallPermissions['can_update']);

echo '<main id="csCallPage" class="mb-report-page mb-report-standard" data-can-create="' . ($csCallCanCreate ? '1' : '0') . '" data-can-update="' . ($csCallCanUpdate ? '1' : '0') . '">';
mb_render_page_header([
    'id' => 'csCallHeader',
    'hidden' => true,
    'title' => 'CS Call Angsuran',
    'subtitle' => 'Hasil filter',
    'info_modal_id' => 'csCallInfo',
    'filter_toggle_id' => 'csCallFilterToggle',
    'filter_panel_id' => 'csCallFilters',
    'filters' => [
        ['id'=>'csCallClosing','label'=>'Closing (M-1)','type'=>'date'],
        ['id'=>'csCallActual','label'=>'Actual (Harian)','type'=>'date'],
        ['id'=>'csCallOffice','label'=>'Kantor','type'=>'select','options'=>[''=>'Semua Kantor']],
        ['id'=>'csCallKankas','label'=>'Kankas','type'=>'select','options'=>[''=>'Semua Kankas'],'attrs'=>['disabled'=>true]],
        ['id'=>'csCallWeek','label'=>'Minggu JT','type'=>'select','options'=>[''=>'Semua Minggu','1'=>'Minggu 1 (tanggal 1–7)','2'=>'Minggu 2 (tanggal 8–14)','3'=>'Minggu 3 (tanggal 15–21)','4'=>'Minggu 4 (tanggal 22–31)']],
        ['id'=>'csCallStatusFilter','label'=>'Status Follow-up','type'=>'select','options'=>['NO_CALL'=>'No Call JT',''=>'Semua Status','NC'=>'Tidak tersambung (NC)','PTP'=>'Janji bayar']],
    ],
]);

echo '<section class="mb-report-card mb-report-card--grow">';
mb_render_report_toolbar([
    'title'=>'CS Call Angsuran',
    'title_id'=>'csCallTableTitle',
    'search'=>['id'=>'csCallSearch','placeholder'=>'Cari nama / rekening...'],
    'actions'=>[
        ['attrs'=>['id'=>'csCallViewSwitch'],'variant'=>'view-switch','icon'=>'chart','title'=>'Lihat rekap','aria_label'=>'Lihat rekap'],
    ],
]);
echo '<section id="csCallSummary" class="cs-call-summary" hidden aria-live="polite"></section>';
mb_render_table_shell([
    'wrapper_id'=>'csCallTableWrap',
    'table_id'=>'csCallTable',
    'table_attrs'=>['style'=>'width:max-content;min-width:2090px;table-layout:fixed'],
    'colgroup_html'=>'<colgroup><col style="width:190px"><col style="width:180px"><col style="width:170px"><col style="width:130px"><col style="width:110px"><col style="width:125px"><col style="width:100px"><col style="width:155px"><col style="width:70px"><col style="width:150px"><col style="width:135px"><col style="width:140px"><col style="width:170px"><col style="width:160px"><col style="width:105px"></colgroup>',
    'loading_id'=>'csCallLoading',
    'loading_text'=>'Memuat daftar follow-up...',
    'thead_id'=>'csCallHead',
    'tbody_ids'=>['csCallBody'],
    'footer_html'=>'<div class="cs-call-pagination"><span id="csCallPageInfo">-</span><div><button type="button" id="csCallPrev" class="mb-icon-button mb-icon-button--quiet" aria-label="Halaman sebelumnya">‹</button><button type="button" id="csCallNext" class="mb-icon-button mb-icon-button--quiet" aria-label="Halaman berikutnya">›</button></div></div>',
]);
echo '</section></main>';

echo '<div id="csCallNavbarFilterPanel" class="dashboard-navbar-filter hidden flex-col" role="dialog" aria-label="Filter CS Call Angsuran" aria-hidden="true">
    <div class="dashboard-navbar-filter__head"><div><span class="dashboard-navbar-filter__eyebrow">Filter</span><strong class="dashboard-navbar-filter__title">Atur daftar CS Call</strong></div><button type="button" id="csCallFilterClose" class="dashboard-navbar-filter__close" aria-label="Tutup filter" title="Tutup filter"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></button></div>
    <div id="csCallNavbarFilterFields" class="dashboard-navbar-filter__fields"></div>
    <div class="dashboard-navbar-filter__actions"><button type="button" id="csCallApply" class="dashboard-navbar-filter__submit">Terapkan</button></div>
  </div>';

echo '<dialog id="csCallModal" class="cs-call-modal" aria-labelledby="csCallModalTitle">
    <form method="dialog" class="cs-call-modal__close-form"><button type="submit" class="cs-call-close" aria-label="Tutup">×</button></form>
    <div class="cs-call-modal__head"><span class="cs-call-kicker">FOLLOW-UP ANGSURAN</span><h2 id="csCallModalTitle">Pratinjau call</h2><p id="csCallModalAccount"></p></div>
    <div class="cs-call-modal__grid">
      <div class="cs-call-modal__facts" id="csCallModalFacts"></div>
      <section class="cs-call-contact"><label for="csCallPhone">Nomor telepon</label><div class="cs-call-contact__row"><input id="csCallPhone" type="tel" autocomplete="tel" inputmode="tel"><button type="button" id="csCallSavePhone" class="mb-icon-button mb-icon-button--quiet">Simpan nomor</button></div><small id="csCallPhoneHint">Nomor awal dari nominatif.hp. Perubahan tersimpan di telpon_nasabah.</small></section>
      <section class="cs-call-preview"><label for="csCallMessage">Preview WhatsApp</label><textarea id="csCallMessage" rows="4" readonly></textarea><button type="button" id="csCallOpenWhatsApp" class="mb-icon-button mb-icon-button--primary">Buka WhatsApp</button></section>
      <form id="csCallOutcomeForm" class="cs-call-outcome">
        <label for="csCallOutcome">Hasil call</label><select id="csCallOutcome" required><option value="NC">Tidak tersambung (NC)</option><option value="PTP">Janji bayar (PTP)</option></select>
        <div id="csCallPromiseFields" class="cs-call-promise" hidden>
          <label for="csCallPromiseDate">Tanggal janji bayar</label><input id="csCallPromiseDate" type="date">
          <label for="csCallPromiseAmount">Nominal komitmen</label><input id="csCallPromiseAmount" type="number" min="1" step="1000" inputmode="numeric" placeholder="Masukkan nominal">
          <div class="cs-call-allocation"><span>Alokasi bunga <b id="csCallPromiseInterest">Rp 0</b></span><span>Alokasi pokok <b id="csCallPromisePrincipal">Rp 0</b></span><small>Nominal janji dicatat penuh; alokasi mengikuti sisa kewajiban.</small></div>
        </div>
        <label for="csCallNote">Catatan (opsional)</label><textarea id="csCallNote" rows="2" maxlength="500" placeholder="Catatan singkat hasil percakapan"></textarea>
        <div class="cs-call-outcome__actions"><button type="submit" id="csCallSaveOutcome" class="mb-icon-button mb-icon-button--quiet">Simpan hasil</button><button type="submit" id="csCallSaveOutcomeOpenWhatsApp" class="mb-icon-button mb-icon-button--primary" data-open-whatsapp="1" hidden>Simpan janji &amp; buka WhatsApp</button></div>
        <p id="csCallModalMessage" role="status" aria-live="polite"></p>
      </form>
    </div>
  </dialog>';

echo '<dialog id="csCallInfo" class="cs-call-info" aria-labelledby="csCallInfoTitle"><form method="dialog"><button class="cs-call-close" aria-label="Tutup">×</button></form><h2 id="csCallInfoTitle">Istilah follow-up</h2><dl>
  <dt>PTP (Promise to Pay)</dt><dd>Janji nasabah untuk membayar pada tanggal dan nominal yang dicatat.</dd>
  <dt>Promise Kept</dt><dd>Istilah koleksi untuk janji bayar yang telah dipenuhi pada atau sebelum tanggal yang disepakati.</dd>
  <dt>Broken Promise to Pay</dt><dd>Tanggal janji terlewati tetapi pembayaran belum memenuhi nominal komitmen. Pembayaran sebagian ditandai terpisah.</dd>
  <dt>NC (No Contact)</dt><dd>Call belum berhasil tersambung. Status JT menunjukkan apakah jatuh tempo sudah tiba.</dd>
  <dt>NOA</dt><dd>Jumlah rekening dalam kelompok rekap.</dd>
  <dt>OS (Outstanding Balance)</dt><dd>Total baki debet actual dari rekening pada kelompok rekap.</dd>
  <dt>Target Collection</dt><dd>Jumlah rekening dari closing L/DP yang masuk rentang tanggal angsuran terpilih.</dd>
  <dt>Sudah bayar sesuai tanggal angsuran</dt><dd>Total tunggakan actual nol dan kebutuhan periode telah terpenuhi paling lambat pada tanggal JT.</dd>
  <dt>Bayar lewat tanggal angsuran</dt><dd>Total tunggakan actual nol, tetapi pembayaran yang memenuhi kebutuhan baru terjadi setelah JT.</dd>
  <dt>Bayar, masih kurang</dt><dd>Ada transaksi setelah closing, tetapi total tunggakan pada actual masih tersisa.</dd>
  <dt>Belum bayar</dt><dd>Total tunggakan actual masih tersisa dan tidak ada transaksi setelah closing.</dd>
  <dt>JT bulanan</dt><dd>Angka hari pada tanggal jatuh tempo menjadi tanggal angsuran setiap bulan. Daftar mengambil tanggal angsuran pada bulan actual yang berada setelah closing sampai tanggal actual.</dd>
  <dt>Perhitungan kebutuhan bayar</dt><dd>Sebelum tanggal JT: tunggakan pokok dan bunga ditambah kewajiban angsuran. Mulai tanggal JT: hanya total tunggakan karena kewajiban angsuran sudah tercakup.</dd>
</dl></dialog>';
?>

<style>
/* Design Read: dense collections worklist; ENERGY 1, RHYTHM 1, MOTION 0. */
#csCallPage{--csc-line:#dce4ed;--csc-head:#f2f5f8;--csc-text:#243247;--csc-muted:#65758b;--csc-soft:#f8fafc;--csc-accent:#1768c4;--csc-alert:#b42336}
#csCallPage .mb-page-header{margin-bottom:0;padding:8px 10px;box-shadow:none}
#csCallPage .mb-page-header__identity{min-width:0;width:100%}
#csCallPage .mb-page-header__filters{display:none!important}
#csCallPage .mb-report-card--grow{min-height:0;height:calc(100dvh - 170px)}
#csCallPage .mb-table-region{min-height:0;overflow:hidden}
#csCallPage .mb-table-wrap{max-height:none;overflow:auto}
#csCallPage .mb-report-toolbar__tools{gap:5px}
#csCallPage .mb-report-toolbar__tools.has-search-open{display:grid;grid-template-columns:minmax(150px,1fr) 34px 34px;gap:4px}
#csCallPage .cs-call-search-control{display:flex;align-items:center;justify-content:flex-end;gap:3px;min-width:0}
#csCallPage .cs-call-search-control .mb-search{flex:1 1 auto;width:100%;min-width:0}
#csCallPage .cs-call-search-control .mb-search[hidden],#csCallPage .cs-call-search-toggle[hidden],#csCallPage .cs-call-search-close[hidden]{display:none!important}
#csCallPage .cs-call-search-toggle,#csCallPage .cs-call-search-close,#csCallPage .cs-call-filter-toggle{display:grid;place-items:center;width:34px;min-width:34px;height:34px;padding:0;border:1px solid #dbe3ee;border-radius:9px;background:#fff;color:#475569;cursor:pointer}
#csCallPage .cs-call-search-toggle:hover,#csCallPage .cs-call-search-close:hover,#csCallPage .cs-call-filter-toggle:hover,#csCallPage .cs-call-filter-toggle.is-active{border-color:#bfdbfe;background:#eff6ff;color:#2563eb}
#csCallPage .cs-call-search-toggle svg,#csCallPage .cs-call-search-close svg,#csCallPage .cs-call-filter-toggle svg{display:block;width:17px;height:17px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
#csCallPage .cs-call-filter-toggle[aria-expanded="true"]{border-color:#60a5fa;background:#eff6ff;color:#1d4ed8}
#csCallTable{width:max-content;min-width:2090px;table-layout:fixed}
#csCallTable th,#csCallTable td{overflow:hidden;white-space:nowrap;text-overflow:ellipsis;vertical-align:middle}
#csCallTable th{position:sticky;top:0;z-index:4;background:var(--csc-head);box-shadow:inset 0 -2px var(--csc-line)}
#csCallTable th:first-child,#csCallTable td:first-child{position:sticky;left:0;z-index:3;background:#fff}
#csCallTable th:first-child{z-index:6;background:var(--csc-head)}
#csCallTable tbody tr:nth-child(even) td{background:var(--csc-soft)}
#csCallTable tbody tr:hover td{background:#edf4fc}
#csCallTable tbody tr:nth-child(even) td:first-child{background:var(--csc-soft)}
#csCallTable tbody tr:hover td:first-child{background:#edf4fc}
.cs-call-primary{display:block;overflow:hidden;color:var(--csc-text);font-weight:800;text-overflow:ellipsis}
.cs-call-sub{display:block;max-width:100%;margin-top:3px;overflow:hidden;color:var(--csc-muted);font-size:10px;line-height:1.25;text-overflow:ellipsis}
.cs-call-number{font-variant-numeric:tabular-nums}
.cs-call-money{font-weight:800;font-variant-numeric:tabular-nums}
.cs-call-product{display:inline-flex;max-width:100%;padding:3px 6px;overflow:hidden;border:1px solid var(--csc-line);border-radius:5px;background:var(--csc-soft);color:var(--csc-text);font-size:10px;font-weight:750;text-overflow:ellipsis;white-space:nowrap}
.cs-call-savings-status{display:inline-flex;max-width:100%;margin-top:3px;padding:3px 6px;overflow:hidden;border:1px solid var(--csc-line);border-radius:5px;background:var(--csc-soft);color:var(--csc-muted);font-size:9px;font-weight:800;text-overflow:ellipsis;white-space:nowrap}
.cs-call-savings-status.is-sufficient{border-color:#a8ddc8;background:#effaf5;color:#08775c}
.cs-call-savings-status.is-insufficient{border-color:#ffc4cb;background:#fff3f4;color:#a7192d}
.cs-call-danger{color:var(--csc-alert)}
.cs-call-good{color:#08775c}
.cs-call-status{display:inline-flex;max-width:100%;justify-content:center;padding:4px 7px;overflow:hidden;border:1px solid var(--csc-line);border-radius:6px;background:var(--csc-soft);font-size:10px;font-weight:750;line-height:1.25;text-align:center;white-space:normal}
.cs-call-status[data-status="PAID_ON_TIME"]{color:#08775c;border-color:#a8ddc8;background:#effaf5}
.cs-call-status[data-status="PAID_LATE"]{color:#8a5700;border-color:#f2d28e;background:#fff9eb}
.cs-call-status[data-status="PARTIAL"]{color:#925000;border-color:#f4c58d;background:#fff7ed}
.cs-call-status[data-status="UNPAID"]{color:#a7192d;border-color:#ffc4cb;background:#fff3f4}
.cs-call-status[data-status="PAID"],.cs-call-status[data-status="PTP_KEPT"]{color:#08775c;border-color:#a8ddc8;background:#effaf5}
.cs-call-status[data-status*="BROKEN"]{color:#a7192d;border-color:#ffc4cb;background:#fff3f4}
.cs-call-status[data-status="NO_CALL_JT"]{color:#9a5b00;border-color:#f3d296;background:#fff9eb}
.cs-call-action{min-height:32px;padding:0 9px;border:1px solid var(--csc-line);border-radius:6px;background:#fff;color:var(--csc-text);font-size:10px;font-weight:750;cursor:pointer}
.cs-call-action:hover:not(:disabled){border-color:var(--csc-accent);color:var(--csc-accent)}
.cs-call-action:disabled{cursor:not-allowed;opacity:.55}
.cs-call-empty{padding:26px!important;text-align:center!important;color:var(--csc-muted)}
.cs-call-pagination{display:flex;align-items:center;justify-content:space-between;gap:10px;min-height:42px;padding:5px 10px;border-top:1px solid #e2e8f0;background:#fff;color:var(--csc-muted);font-size:10px;font-weight:700}
.cs-call-pagination>div{display:flex;gap:6px}
.cs-call-pagination button{display:grid;place-items:center;min-width:34px;height:30px;padding:0 8px;border:1px solid #dce4ed;border-radius:7px;background:#f8fafc;color:#334155;font-size:15px;line-height:1;cursor:pointer}
.cs-call-pagination button:hover:not(:disabled){border-color:#94a3b8;background:#eef2f7;color:#172033}
.cs-call-pagination button:disabled{border-color:#e2e8f0;background:#f1f5f9;color:#94a3b8;opacity:1;cursor:not-allowed}
.cs-call-summary{display:block;flex:1 1 0;min-height:0;overflow:auto;padding:0}
.cs-call-summary[hidden]{display:none}
.cs-call-recap-wrap{width:100%;height:100%;min-height:0;overflow:auto;padding:0 8px 8px}
.cs-call-recap{width:max-content;min-width:100%;border-collapse:separate;border-spacing:0;font-size:11px}
.cs-call-recap th,.cs-call-recap td{padding:8px 10px;border-right:1px solid #e6ebf2;border-bottom:1px solid #e6ebf2;white-space:nowrap;text-align:right;font-variant-numeric:tabular-nums}
.cs-call-recap th{position:sticky;top:0;z-index:3;background:#f1f5f9;color:#344256;font-size:10px;font-weight:800;text-align:center;box-shadow:inset 0 -2px #cbd5e1}
.cs-call-recap thead tr:first-child th{height:34px}
.cs-call-recap thead tr:nth-child(2) th{top:34px;height:30px}
.cs-call-recap th:first-child,.cs-call-recap td:first-child{position:sticky;left:0;z-index:2;text-align:center;background:#fff}
.cs-call-recap th:nth-child(2),.cs-call-recap td:nth-child(2){position:sticky;left:56px;z-index:2;min-width:170px;text-align:left;background:#fff;box-shadow:5px 0 8px -7px #0f172a66}
.cs-call-recap th:first-child,.cs-call-recap th:nth-child(2){z-index:5;background:#f1f5f9}
.cs-call-recap td{color:#344256;background:#fff}
.cs-call-recap tbody tr:nth-child(even) td{background:#f8fafc}
.cs-call-recap tbody tr td:first-child,.cs-call-recap tbody tr td:nth-child(2){background:#fff}
.cs-call-recap tbody tr:nth-child(even) td:first-child,.cs-call-recap tbody tr:nth-child(even) td:nth-child(2){background:#f8fafc}
.cs-call-recap tbody tr.cs-call-recap-total td{position:sticky;top:64px;z-index:2;background:#eaf2ff!important;color:#1e3a8a;font-weight:800;box-shadow:inset 0 -1px #bfdbfe}
.cs-call-recap tbody tr.cs-call-recap-total td:first-child,.cs-call-recap tbody tr.cs-call-recap-total td:nth-child(2){z-index:4;background:#eaf2ff!important}
.cs-call-recap td.cs-call-recap-name{text-align:left}
.cs-call-recap td small{display:block;margin-top:2px;color:#64748b;font-size:9px;font-weight:650}
.cs-call-recap-note{margin:0;padding:7px 12px;border-top:1px solid var(--csc-line);color:var(--csc-muted);font-size:10px}
#csCallNavbarFilterPanel{position:fixed;right:auto;z-index:9990;width:min(640px,calc(100vw - 16px));max-width:640px;max-height:calc(100vh - 16px);max-height:calc(100dvh - 16px);padding:12px 14px;overflow-y:auto;overscroll-behavior:contain;border-radius:10px;backdrop-filter:none}
#csCallNavbarFilterPanel .dashboard-navbar-filter__head{align-items:center}
#csCallNavbarFilterPanel .dashboard-navbar-filter__title{font-size:13px}
#csCallNavbarFilterPanel .dashboard-navbar-filter__close svg{width:17px;height:17px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
#csCallNavbarFilterPanel .dashboard-navbar-filter__fields{grid-template-columns:repeat(2,minmax(0,1fr));gap:9px 10px}
#csCallNavbarFilterPanel .dashboard-navbar-filter__field{gap:4px}
#csCallNavbarFilterPanel .dashboard-navbar-filter__field>.mb-field-label{color:#64748b;font-size:9px;font-weight:850;letter-spacing:.03em}
#csCallNavbarFilterPanel .dashboard-navbar-filter__field .mb-field-control{min-height:38px;height:38px;padding:0 10px;border-radius:8px;background:#f8fafc;color:#1e3a5f;font-size:12px;font-weight:750}
#csCallNavbarFilterPanel .dashboard-navbar-filter__field .mb-field-control:focus{border-color:#60a5fa;background:#fff;box-shadow:0 0 0 3px rgba(96,165,250,.15)}
#csCallNavbarFilterPanel .dashboard-navbar-filter__actions{margin:2px -14px -12px;padding:10px 14px 12px;border-top:1px solid #e2e8f0;background:rgba(255,255,255,.98)}
#csCallNavbarFilterPanel .dashboard-navbar-filter__submit{display:inline-flex!important;min-width:112px;min-height:40px;padding:0 18px;border:1px solid #111827!important;border-radius:8px;background:#111827!important;color:#fff!important;box-shadow:none;font-size:12px;font-weight:800}
#csCallNavbarFilterPanel .dashboard-navbar-filter__submit:hover{background:#020617!important}
.cs-call-modal,.cs-call-info{position:fixed;inset:0;margin:auto;--csc-line:#dce4ed;--csc-text:#243247;--csc-muted:#65758b;--csc-soft:#f8fafc;--csc-accent:#1768c4;width:min(680px,calc(100vw - 24px));max-height:min(90vh,850px);overflow:auto;border:1px solid var(--csc-line);border-radius:10px;padding:0;background:#fff;color:var(--csc-text);box-shadow:0 18px 56px #0f172a40}
.cs-call-modal::backdrop,.cs-call-info::backdrop{background:#10182880}
.cs-call-modal__close-form,.cs-call-info>form{position:absolute;top:10px;right:10px}
.cs-call-close{width:34px;height:34px;border:1px solid var(--csc-line);border-radius:7px;background:transparent;color:inherit;font-size:22px;cursor:pointer}
.cs-call-modal__head{padding:18px 20px 12px;border-bottom:1px solid var(--csc-line)}
.cs-call-kicker{color:var(--csc-muted);font-size:10px;font-weight:800;letter-spacing:.06em}
.cs-call-modal__head h2{margin:5px 40px 2px 0;font-size:19px}
.cs-call-modal__head p{margin:0;color:var(--csc-muted);font-size:12px}
.cs-call-modal__grid{display:grid;grid-template-columns:1fr 1fr;gap:12px;padding:14px 20px 18px}
.cs-call-modal__facts{grid-column:1/-1;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:7px}
.cs-call-modal__facts>div{min-width:0;padding:8px;border:1px solid var(--csc-line);border-radius:7px;background:var(--csc-soft)}
.cs-call-modal__facts span,.cs-call-contact label,.cs-call-preview label,.cs-call-outcome label{display:block;margin-bottom:4px;color:var(--csc-muted);font-size:10px;font-weight:750}
.cs-call-modal__facts strong{display:block;overflow:hidden;font-size:12px;text-overflow:ellipsis;white-space:nowrap;font-variant-numeric:tabular-nums}
.cs-call-contact,.cs-call-preview,.cs-call-outcome{min-width:0}
.cs-call-contact__row{display:flex;gap:6px}
.cs-call-contact input,.cs-call-preview textarea,.cs-call-outcome input,.cs-call-outcome select,.cs-call-outcome textarea{width:100%;min-height:38px;border:1px solid var(--csc-line);border-radius:6px;padding:8px 9px;background:var(--csc-soft);color:var(--csc-text);font:inherit;font-size:12px}
.cs-call-contact__row button{flex:0 0 auto;padding:0 9px;font-size:11px}
.cs-call-contact small{display:block;margin-top:4px;color:var(--csc-muted);font-size:10px}
.cs-call-preview textarea{resize:vertical;line-height:1.4}
.cs-call-preview button{margin-top:7px;padding:0 12px}
.cs-call-outcome{grid-column:1/-1;display:grid;grid-template-columns:1fr 1fr;gap:8px 10px;padding-top:12px;border-top:1px solid var(--csc-line)}
.cs-call-outcome>label{grid-column:1/-1;margin:0}
.cs-call-outcome>select,.cs-call-outcome>textarea,.cs-call-outcome>.cs-call-promise,.cs-call-outcome>.cs-call-outcome__actions,.cs-call-outcome>p{grid-column:1/-1}
.cs-call-promise{display:grid;grid-template-columns:1fr 1fr;gap:8px 10px;padding:10px;border:1px solid var(--csc-line);border-radius:7px;background:var(--csc-soft)}
.cs-call-promise[hidden]{display:none}
.cs-call-promise label{margin:0;align-self:end}
.cs-call-promise input{background:#fff}
.cs-call-allocation{grid-column:1/-1;display:flex;justify-content:space-between;gap:10px;padding:7px 0 0;color:var(--csc-muted);font-size:11px}
.cs-call-allocation b{color:var(--csc-text);font-variant-numeric:tabular-nums}
.cs-call-allocation small{flex-basis:100%;font-size:10px}
.cs-call-outcome__actions{display:flex;justify-content:flex-end;gap:7px;flex-wrap:wrap}
.cs-call-outcome__actions button{min-height:36px;padding:0 12px}
#csCallModalMessage{grid-column:1/-1;margin:0;color:var(--csc-muted);font-size:11px}
.cs-call-info{padding:22px;position:relative}
.cs-call-info h2{margin:0 44px 12px 0;font-size:19px}
.cs-call-info dl{margin:0}
.cs-call-info dt{margin-top:10px;font-weight:800}
.cs-call-info dd{margin:4px 0 0;color:var(--csc-muted);line-height:1.45}
:root[data-monbis-theme="dark"] #csCallPage{--csc-line:#334155;--csc-head:#202b3a;--csc-text:#dce5ef;--csc-muted:#9aa9bd;--csc-soft:#172131;--csc-accent:#73aeff;--csc-alert:#ff858b}
:root[data-monbis-theme="dark"] #csCallPage .mb-page-header{border-color:#334155;background:#111827;color:#e2e8f0}
:root[data-monbis-theme="dark"] #csCallTable th{background:var(--csc-head);color:#e2e8f0;border-color:#334155;box-shadow:inset 0 -2px #475569}
:root[data-monbis-theme="dark"] #csCallTable td{color:#cbd5e1;border-color:#243044;background:#111827}
:root[data-monbis-theme="dark"] #csCallTable th:first-child{background:var(--csc-head)}
:root[data-monbis-theme="dark"] #csCallTable tbody tr:nth-child(even) td,:root[data-monbis-theme="dark"] #csCallTable tbody tr:nth-child(even) td:first-child{background:#172033}
:root[data-monbis-theme="dark"] #csCallTable tbody tr:hover td,:root[data-monbis-theme="dark"] #csCallTable tbody tr:hover td:first-child{background:#202d42}
:root[data-monbis-theme="dark"] #csCallPage .cs-call-search-toggle,:root[data-monbis-theme="dark"] #csCallPage .cs-call-search-close,:root[data-monbis-theme="dark"] #csCallPage .cs-call-filter-toggle{border-color:#475569;background:#0f172a;color:#cbd5e1}
:root[data-monbis-theme="dark"] #csCallPage .cs-call-search-toggle:hover,:root[data-monbis-theme="dark"] #csCallPage .cs-call-search-close:hover,:root[data-monbis-theme="dark"] #csCallPage .cs-call-filter-toggle:hover,:root[data-monbis-theme="dark"] #csCallPage .cs-call-filter-toggle.is-active,:root[data-monbis-theme="dark"] #csCallPage .cs-call-filter-toggle[aria-expanded="true"]{border-color:#60a5fa;background:#172554;color:#bfdbfe}
:root[data-monbis-theme="dark"] .cs-call-action{border-color:#475569;background:#172131;color:#dce5ef}
:root[data-monbis-theme="dark"] .cs-call-product{border-color:#334155;background:#172131;color:#dce5ef}
:root[data-monbis-theme="dark"] .cs-call-savings-status{border-color:#475569;background:#172131;color:#a9b8cc}
:root[data-monbis-theme="dark"] .cs-call-savings-status.is-sufficient{border-color:#166534;background:#102b26;color:#7ee0b7}
:root[data-monbis-theme="dark"] .cs-call-savings-status.is-insufficient{border-color:#9f1239;background:#381c27;color:#ff9ba3}
:root[data-monbis-theme="dark"] .cs-call-status[data-status="PAID"],:root[data-monbis-theme="dark"] .cs-call-status[data-status="PTP_KEPT"]{border-color:#166534;background:#102b26;color:#7ee0b7}
:root[data-monbis-theme="dark"] .cs-call-status[data-status="PAID_ON_TIME"]{border-color:#166534;background:#102b26;color:#7ee0b7}
:root[data-monbis-theme="dark"] .cs-call-status[data-status="PAID_LATE"]{border-color:#854d0e;background:#332815;color:#fcd77d}
:root[data-monbis-theme="dark"] .cs-call-status[data-status="PARTIAL"]{border-color:#9a5a16;background:#352719;color:#ffc47b}
:root[data-monbis-theme="dark"] .cs-call-status[data-status="UNPAID"]{border-color:#9f1239;background:#381c27;color:#ff9ba3}
:root[data-monbis-theme="dark"] .cs-call-status[data-status*="BROKEN"]{border-color:#9f1239;background:#381c27;color:#ff9ba3}
:root[data-monbis-theme="dark"] .cs-call-status[data-status="NO_CALL_JT"]{border-color:#b45309;background:#342817;color:#ffd17b}
:root[data-monbis-theme="dark"] .cs-call-pagination{border-color:#334155;background:#111827}
:root[data-monbis-theme="dark"] .cs-call-pagination button{border-color:#475569;background:#1e293b;color:#dbe5f0}
:root[data-monbis-theme="dark"] .cs-call-pagination button:hover:not(:disabled){border-color:#64748b;background:#273449;color:#fff}
:root[data-monbis-theme="dark"] .cs-call-pagination button:disabled{border-color:#334155;background:#172131;color:#64748b}
:root[data-monbis-theme="dark"] .cs-call-recap th{border-color:#334155;background:#202b3a;color:#dce5ef;box-shadow:inset 0 -2px #475569}
:root[data-monbis-theme="dark"] .cs-call-recap td{border-color:#243044;background:#111827;color:#cbd5e1}
:root[data-monbis-theme="dark"] .cs-call-recap th:first-child,:root[data-monbis-theme="dark"] .cs-call-recap th:nth-child(2){background:#202b3a}
:root[data-monbis-theme="dark"] .cs-call-recap th:first-child,:root[data-monbis-theme="dark"] .cs-call-recap td:first-child,:root[data-monbis-theme="dark"] .cs-call-recap th:nth-child(2),:root[data-monbis-theme="dark"] .cs-call-recap td:nth-child(2){background:#111827}
:root[data-monbis-theme="dark"] .cs-call-recap tbody tr:nth-child(even) td,:root[data-monbis-theme="dark"] .cs-call-recap tbody tr:nth-child(even) td:first-child,:root[data-monbis-theme="dark"] .cs-call-recap tbody tr:nth-child(even) td:nth-child(2){background:#172033}
:root[data-monbis-theme="dark"] .cs-call-recap tbody tr.cs-call-recap-total td,:root[data-monbis-theme="dark"] .cs-call-recap tbody tr.cs-call-recap-total td:first-child,:root[data-monbis-theme="dark"] .cs-call-recap tbody tr.cs-call-recap-total td:nth-child(2){background:#1c2b43!important;color:#bfdbfe;box-shadow:inset 0 -1px #334155}
:root[data-monbis-theme="dark"] .cs-call-recap td small{color:#9aa9bd}
:root[data-monbis-theme="dark"] .cs-call-recap-note{border-color:#334155}
:root[data-monbis-theme="dark"] #csCallNavbarFilterPanel .dashboard-navbar-filter__actions{border-color:#334155;background:rgba(15,23,42,.98)}
:root[data-monbis-theme="dark"] #csCallNavbarFilterPanel .dashboard-navbar-filter__submit{border-color:#e2e8f0!important;background:#e2e8f0!important;color:#111827!important}
:root[data-monbis-theme="dark"] #csCallNavbarFilterPanel .dashboard-navbar-filter__submit:hover{background:#fff!important}
:root[data-monbis-theme="dark"] .cs-call-modal,:root[data-monbis-theme="dark"] .cs-call-info{--csc-line:#334155;--csc-text:#dce5ef;--csc-muted:#9aa9bd;--csc-soft:#172131;--csc-accent:#73aeff;background:#111a28;color:#e2e8f0;border-color:#334155}
:root[data-monbis-theme="dark"] .cs-call-contact input,:root[data-monbis-theme="dark"] .cs-call-preview textarea,:root[data-monbis-theme="dark"] .cs-call-outcome input,:root[data-monbis-theme="dark"] .cs-call-outcome select,:root[data-monbis-theme="dark"] .cs-call-outcome textarea,:root[data-monbis-theme="dark"] .cs-call-promise input{border-color:#3b4b62;background:#172131;color:#e2e8f0}
#csCallPage button:focus-visible,#csCallPage input:focus-visible,#csCallPage select:focus-visible,.cs-call-modal button:focus-visible,.cs-call-modal input:focus-visible,.cs-call-modal select:focus-visible,.cs-call-modal textarea:focus-visible{outline:2px solid var(--csc-accent);outline-offset:2px}
@media(max-width:800px){#csCallPage .mb-report-card--grow{height:calc(100dvh - 145px)}.cs-call-modal__grid{grid-template-columns:1fr}.cs-call-modal__facts{grid-template-columns:repeat(2,minmax(0,1fr))}.cs-call-contact,.cs-call-preview,.cs-call-outcome{grid-column:1}.cs-call-outcome{grid-template-columns:1fr 1fr}#csCallNavbarFilterPanel{width:calc(100vw - 16px)}}
@media(max-width:560px){#csCallPage{padding-left:6px;padding-right:6px}#csCallPage .mb-page-header{padding:7px 8px}#csCallPage .mb-report-card--grow{height:calc(100dvh - 132px)}#csCallPage .mb-report-toolbar__tools.has-search-open{grid-template-columns:minmax(120px,1fr) 30px 30px;gap:3px}#csCallPage .cs-call-search-toggle,#csCallPage .cs-call-search-close,#csCallPage .cs-call-filter-toggle{width:30px;min-width:30px;height:30px}.cs-call-recap{font-size:10px}.cs-call-recap th,.cs-call-recap td{padding:7px 8px}.cs-call-modal__head{padding:16px 16px 11px}.cs-call-modal__grid{padding:12px 16px 16px}.cs-call-modal__facts{grid-template-columns:1fr 1fr}.cs-call-allocation{display:grid}.cs-call-contact__row{flex-direction:column}.cs-call-contact__row button{min-height:36px}#csCallNavbarFilterPanel .dashboard-navbar-filter__fields{grid-template-columns:1fr;gap:7px}#csCallNavbarFilterPanel{padding:11px 12px}#csCallNavbarFilterPanel .dashboard-navbar-filter__actions{margin:2px -12px -11px;padding:9px 12px 11px}}
main:has(> #csCallPage){display:flex;flex-direction:column;min-height:0;padding:0!important;overflow:hidden!important}
#csCallPage{display:flex;flex:1 1 auto;flex-direction:column;width:100%;height:100%!important;min-height:0;padding:0!important;gap:0!important;overflow:hidden}
#csCallPage .mb-page-header{display:none!important}
#csCallPage .mb-report-card--grow{display:flex;flex:1 1 0%;flex-direction:column;height:auto!important;min-height:0!important;border:0;border-radius:0!important;box-shadow:none;overflow:hidden}
#csCallPage .mb-report-toolbar{flex:0 0 auto;min-height:48px;padding:6px 12px}
#csCallPage .mb-table-region{display:flex;flex:1 1 0%;flex-direction:column;min-height:0;overflow:hidden}
#csCallPage .mb-table-wrap{flex:1 1 0%;height:auto;min-height:0;max-height:none;overflow:auto;border-radius:0!important}
#csCallPage .mb-report-toolbar__title{display:flex;flex-direction:column;align-items:flex-start;gap:3px;min-width:0;overflow:visible;white-space:normal}
#csCallPage .cs-call-title-line{display:flex;align-items:center;gap:6px;min-width:0}
#csCallPage .cs-call-toolbar-title{margin:0;color:#172033;font-size:13px;font-weight:900;line-height:1.1}
#csCallPage .cs-call-toolbar-subtitle{margin:0;color:#64748b;font-size:9px;font-weight:650;line-height:1.25;white-space:normal}
#csCallPage .mb-report-toolbar__tools{display:grid;grid-template-columns:34px 34px 34px;gap:5px}
#csCallPage .mb-report-toolbar__tools.has-search-open{grid-template-columns:minmax(160px,1fr) 34px 34px;gap:3px;align-items:center}
#csCallPage .mb-report-toolbar__tools.has-search-open>.cs-call-search-control{grid-column:1;width:100%;min-width:0}
#csCallPage .mb-report-toolbar__tools.has-search-open>.mb-view-switch{grid-column:2;justify-self:end}
#csCallPage .mb-report-toolbar__tools.has-search-open>.cs-call-filter-toggle{grid-column:3;justify-self:end}
#csCallPage .cs-call-search-control{gap:2px}
#csCallPage .cs-call-search-control .mb-search{flex:1 1 auto;width:100%;min-width:0}
#csCallPage .mb-report-toolbar__tools .mb-view-switch{display:grid;place-items:center;width:34px;min-width:34px;height:34px;padding:0;border:1px solid #dbe3ee;border-radius:9px;background:#fff;color:#475569;cursor:pointer}
#csCallPage .mb-report-toolbar__tools .mb-view-switch:hover{border-color:#bfdbfe;background:#eff6ff;color:#2563eb}
#csCallPage .mb-report-toolbar__tools .cs-call-filter-toggle{width:34px;min-width:34px;height:34px}
#csCallPage .cs-call-search-toggle:focus-visible,#csCallPage .cs-call-search-close:focus-visible,#csCallPage .cs-call-filter-toggle:focus-visible,#csCallPage .mb-report-toolbar__tools .mb-view-switch:focus-visible{outline:2px solid #64748b;outline-offset:2px}
#csCallPage .cs-call-title-line .mb-info-button{width:20px;min-width:20px;height:20px;padding:0}
#csCallPage .cs-call-title-line .mb-info-button svg{width:13px;height:13px}
:root[data-monbis-theme="dark"] #csCallPage .cs-call-toolbar-title{color:#e2e8f0}
:root[data-monbis-theme="dark"] #csCallPage .cs-call-toolbar-subtitle{color:#94a3b8}
:root[data-monbis-theme="dark"] #csCallPage .mb-report-toolbar__tools .mb-view-switch{border-color:#475569;background:#0f172a;color:#cbd5e1}
:root[data-monbis-theme="dark"] #csCallPage .mb-report-toolbar__tools .mb-view-switch:hover{border-color:#60a5fa;background:#172554;color:#bfdbfe}
@media(max-width:767px){#csCallPage .mb-report-toolbar{align-items:stretch;flex-direction:column;padding:7px}#csCallPage .mb-report-toolbar__title{font-size:11px}#csCallPage .mb-report-toolbar__tools{width:100%;justify-content:end}#csCallPage .mb-report-toolbar__tools.has-search-open{grid-template-columns:minmax(0,1fr) 30px 30px;gap:3px}#csCallPage .mb-report-toolbar__tools .mb-view-switch,#csCallPage .mb-report-toolbar__tools .cs-call-filter-toggle{width:30px;min-width:30px;height:30px}#csCallPage .mb-report-card--grow{height:auto!important}}
</style>

<script>
(() => {
  const API = './api/cs_call/';
  const KODE_API = './api/kode/';
  const DATE_API = './api/date/';
  const state = { page: 1, pages: 1, total: 0, rows: [], view: 'detail', current: null, offices: [], canViewSavings: false };
  const el = id => document.getElementById(id);
  const canCreate = el('csCallPage').dataset.canCreate === '1';
  const canUpdate = el('csCallPage').dataset.canUpdate === '1';
  const esc = value => String(value ?? '').replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
  const money = value => 'Rp ' + new Intl.NumberFormat('id-ID',{maximumFractionDigits:0}).format(Number(value)||0);
  const nf = value => new Intl.NumberFormat('id-ID',{maximumFractionDigits:0}).format(Number(value)||0);
  const pct = value => new Intl.NumberFormat('id-ID',{minimumFractionDigits:2,maximumFractionDigits:2}).format(Number(value)||0) + '%';
  const actualMoney = value => value === null || value === undefined || value === '' ? '—' : money(value);
  const actualNumber = value => value === null || value === undefined || value === '' ? '—' : nf(value);
  const dateText = value => value ? new Date(`${value}T00:00:00`).toLocaleDateString('id-ID',{day:'2-digit',month:'short',year:'numeric'}) : '-';
  const labels = {NO_CALL_JT:'No Call JT',NOT_DUE:'Belum jadwal',NC_BEFORE_DUE:'NC · JT belum lewat',NC_AFTER_DUE:'NC · JT lewat',NC_NO_DUE:'NC · JT belum tersedia',PTP_PENDING:'Janji bayar · menunggu',PTP_KEPT:'Promise Kept (janji dipenuhi)',PTP_BROKEN:'Broken Promise to Pay · belum bayar',PTP_BROKEN_PARTIAL:'Broken Promise to Pay · bayar sebagian',PAID:'Lunas'};
  const paymentLabels = {PAID_ON_TIME:'Sudah bayar sesuai tanggal angsuran',PAID_LATE:'Bayar lewat tanggal angsuran',PARTIAL:'Bayar, masih kurang',UNPAID:'Belum bayar'};
  async function post(type, payload={}) {
    const response = await fetch(API,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify({type,...payload})});
    const result = await response.json().catch(()=>({}));
    if(!response.ok || Number(result.status)>=400) throw new Error(result.message || 'Permintaan gagal.');
    return result.data;
  }
  function filters(){return {closing_date:el('csCallClosing').value,actual_date:el('csCallActual').value,kode_kantor:el('csCallOffice').value,kode_group1:el('csCallKankas').value,jt_week:el('csCallWeek').value,status:el('csCallStatusFilter').value,search:el('csCallSearch').value.trim(),page:state.page,limit:25}}
  function setLoading(on){el('csCallLoading')?.classList.toggle('is-hidden',!on);}
  function prepareToolbar(){
    const header=el('csCallHeader'),title=el('csCallTableTitle'),tools=title?.closest('.mb-report-toolbar')?.querySelector('.mb-report-toolbar__tools');
    const titleText=header?.querySelector('.mb-page-header__title'),subtitle=header?.querySelector('.mb-page-header__subtitle'),infoButton=header?.querySelector('.mb-info-button');
    const filterToggle=el('csCallFilterToggle'),filterSource=el('csCallFilters'),filterPanel=el('csCallNavbarFilterPanel'),filterFields=el('csCallNavbarFilterFields');
    if(filterToggle&&tools){filterToggle.removeAttribute('data-mb-filter-target');filterToggle.hidden=false;filterToggle.className='cs-call-filter-toggle';filterToggle.innerHTML='<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 4h-7m-4 0H3m18 8h-9m-4 0H3m18 8h-5m-4 0H3"/><path d="M14 2v4M8 10v4M16 18v4"/></svg>';filterToggle.setAttribute('aria-label','Buka filter CS Call');filterToggle.setAttribute('aria-controls',filterPanel.id);filterToggle.setAttribute('aria-expanded','false');filterToggle.title='Filter';tools.append(filterToggle);}
    const row=filterSource?.querySelector('.mb-filter-row');
    if(row&&filterFields){Array.from(row.children).forEach(field=>{if(field.matches('.mb-field')){field.classList.add('dashboard-navbar-filter__field');filterFields.append(field);}});}
    if(title&&titleText){
      titleText.id='csCallPageTitle';titleText.className='cs-call-toolbar-title';
      const titleLine=document.createElement('div');titleLine.className='cs-call-title-line';titleLine.append(titleText);
      if(infoButton){infoButton.classList.add('cs-call-toolbar-info');infoButton.removeAttribute('data-mb-open-modal');infoButton.addEventListener('click',()=>el('csCallInfo')?.showModal());titleLine.append(infoButton);}
      if(subtitle){subtitle.id='csCallToolbarSubtitle';subtitle.className='cs-call-toolbar-subtitle';title.replaceChildren(titleLine,subtitle);}
      else title.replaceChildren(titleLine);
    }
    filterSource?.remove();header?.remove();
    if(filterPanel&&filterPanel.parentElement!==document.body)document.body.append(filterPanel);
    const searchInput=el('csCallSearch'),searchLabel=searchInput?.closest('.mb-search');
    if(!tools||!searchInput||!searchLabel||tools.querySelector('.cs-call-search-control'))return;
    const control=document.createElement('div'),openButton=document.createElement('button'),closeButton=document.createElement('button');
    control.className='cs-call-search-control';openButton.type='button';openButton.className='cs-call-search-toggle';openButton.setAttribute('aria-controls','csCallSearch');openButton.setAttribute('aria-label','Buka pencarian');openButton.setAttribute('aria-expanded','false');openButton.title='Cari nama atau rekening';openButton.innerHTML='<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.2 4.2"/></svg>';
    closeButton.type='button';closeButton.className='cs-call-search-close';closeButton.setAttribute('aria-label','Tutup pencarian');closeButton.title='Tutup pencarian';closeButton.hidden=true;closeButton.innerHTML='<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>';
    searchLabel.hidden=true;searchInput.setAttribute('aria-label',searchInput.placeholder||'Cari nama atau rekening');control.append(openButton,searchLabel,closeButton);tools.insertBefore(control,tools.firstChild);
    const setSearchOpen=open=>{control.classList.toggle('is-open',open);tools.classList.toggle('has-search-open',open);searchLabel.hidden=!open;closeButton.hidden=!open;openButton.hidden=open;openButton.setAttribute('aria-expanded',String(open));if(open)searchInput.focus();else{searchInput.value='';state.page=1;refreshCurrentView();openButton.focus();}};
    openButton.addEventListener('click',()=>setSearchOpen(true));closeButton.addEventListener('click',()=>setSearchOpen(false));searchInput.addEventListener('keydown',event=>{if(event.key==='Escape'){event.preventDefault();setSearchOpen(false);}});
    bindFilterPopover(filterToggle,filterPanel);
  }
  function bindFilterPopover(toggle,panel){
    const close=el('csCallFilterClose'),apply=el('csCallApply');
    if(!toggle||!panel)return;
    const position=()=>{if(panel.classList.contains('hidden'))return;const margin=8,viewportWidth=document.documentElement.clientWidth||window.innerWidth,viewportHeight=window.innerHeight,anchor=toggle.getBoundingClientRect(),panelWidth=panel.getBoundingClientRect().width,panelHeight=panel.getBoundingClientRect().height,left=Math.min(Math.max(margin,anchor.right-panelWidth),Math.max(margin,viewportWidth-panelWidth-margin)),below=anchor.bottom+8,top=below+panelHeight<=viewportHeight-margin?below:Math.max(margin,anchor.top-panelHeight-8);panel.style.left=`${left}px`;panel.style.top=`${Math.min(top,Math.max(margin,viewportHeight-panelHeight-margin))}px`;};
    const setOpen=(open,restoreFocus=false)=>{panel.classList.toggle('hidden',!open);panel.classList.toggle('flex',open);panel.setAttribute('aria-hidden',String(!open));toggle.classList.toggle('is-active',open);toggle.setAttribute('aria-expanded',String(open));toggle.setAttribute('aria-label',open?'Tutup filter CS Call':'Buka filter CS Call');toggle.title=open?'Tutup filter':'Filter';if(open){position();panel.querySelector('input,select,button')?.focus({preventScroll:true});}else if(restoreFocus)toggle.focus({preventScroll:true});};
    toggle.addEventListener('click',event=>{event.stopPropagation();setOpen(panel.classList.contains('hidden'));});close?.addEventListener('click',()=>setOpen(false,true));apply?.addEventListener('click',()=>{state.page=1;refreshCurrentView();setOpen(false,true);});
    document.addEventListener('click',event=>{if(!panel.contains(event.target)&&!toggle.contains(event.target))setOpen(false);});document.addEventListener('keydown',event=>{if(event.key==='Escape'&&!panel.classList.contains('hidden')){event.preventDefault();setOpen(false,true);}});window.addEventListener('resize',position,{passive:true});window.addEventListener('scroll',position,{passive:true,capture:true});
  }
  function dueText(row){if(!row.monthly_due_date)return '-';const days=Number(row.days_to_due);let sub='';if(Number.isFinite(days)){if(days>0)sub=`${days} hari lagi`;else if(days<0){const months=Math.floor(Math.abs(days)/30);sub=`Lewat ${months?`${months} bulan`:`${Math.abs(days)} hari`}`;}else sub='Jatuh tempo hari ini';}return `<strong>${esc(dateText(row.monthly_due_date))}</strong><small class="cs-call-sub">${esc(sub)}</small>`}
  function savingsLabel(status){return ({SUFFICIENT:'Saldo cukup',INSUFFICIENT:'Saldo kurang',UNAVAILABLE:'Tabungan tidak terhubung'})[status]||'Saldo belum diketahui'}
  function savingsCell(row){const status=row.saldo_tabungan_status||'UNAVAILABLE',tone=status==='SUFFICIENT'?'is-sufficient':status==='INSUFFICIENT'?'is-insufficient':'';return `${state.canViewSavings?`<strong class="cs-call-money">${actualMoney(row.saldo_tabungan)}</strong>`:''}<span class="cs-call-savings-status ${tone}">${savingsLabel(status)}</span>`}
  function statusCell(row){const paymentStatus=row.payment_status||'UNPAID',followup=labels[row.followup_status]||row.followup_status||'Belum dicatat',detail=row.followup_status==='PTP_BROKEN_PARTIAL'?`<small class="cs-call-sub">${money(row.paid_for_promise||0)} dari ${money(row.promise_amount||0)}</small>`:(row.followup_status==='PAID'&&String(row.promise_status||'').includes('BROKEN')?`<small class="cs-call-sub">Riwayat: ${esc(labels[row.promise_status])}</small>`:'');return `<span class="cs-call-status" data-status="${esc(paymentStatus)}">${esc(paymentLabels[paymentStatus]||paymentStatus)}</span><small class="cs-call-sub">Follow-up: ${esc(followup)}</small>${detail}`}
  function renderTable(){
    const head=el('csCallHead'),body=el('csCallBody');
    if(head)head.innerHTML='<tr><th>Debitur / Rekening</th><th>Alamat</th><th>Kankas / AO</th><th>Produk</th><th>JT Bulan Ini</th><th>Baki Debet</th><th>Hari Menunggak</th><th>Tunggakan P / B</th><th>Kolek</th><th>Kebutuhan bayar</th><th>Tabungan</th><th>Bayar sejak closing</th><th>Komitmen terakhir</th><th>Status Pembayaran / Follow-up</th><th>Aksi</th></tr>';
    if(!body)return;
    if(!state.rows.length){body.innerHTML='<tr><td colspan="15" class="cs-call-empty">Tidak ada rekening untuk pilihan filter ini.</td></tr>';return;}
    body.innerHTML=state.rows.map((r,i)=>`<tr>
      <td><span class="cs-call-primary">${esc(r.nama_nasabah||'-')}</span><small class="cs-call-sub cs-call-number">${esc(r.no_rekening)}</small></td>
      <td title="${esc(r.alamat_actual||'')}">${esc(r.alamat_actual||'-')}</td>
      <td>${esc(r.nama_kankas||r.kode_group1||'-')}<small class="cs-call-sub">AO: ${esc(r.nama_ao||r.kode_group2||'-')}</small></td>
      <td title="${esc(r.nama_produk_actual||'')}"><span class="cs-call-product">${esc(r.nama_produk_actual||'-')}</span></td>
      <td>${dueText(r)}</td>
      <td><strong class="cs-call-money">${actualMoney(r.baki_debet_actual)}</strong><small class="cs-call-sub">Closing ${actualMoney(r.baki_debet_closing)}</small></td>
      <td>${actualNumber(r.hari_menunggak_actual)}${r.hari_menunggak_actual==null||r.hari_menunggak_actual===''?'':' hari'}</td>
      <td><strong class="cs-call-money">P ${actualMoney(r.tunggakan_pokok_actual)}</strong><small class="cs-call-sub">B ${actualMoney(r.tunggakan_bunga_actual)}</small></td>
      <td>${esc(r.kolektibilitas_actual||'-')}</td>
      <td><strong class="cs-call-money">${money(r.kebutuhan_bayar)}</strong><small class="cs-call-sub">${r.before_due?'Tunggakan + angsuran':'Total tunggakan'}</small><small class="cs-call-sub">Sisa ${money(r.sisa_kebutuhan)}</small></td>
      <td>${savingsCell(r)}</td>
      <td><strong class="cs-call-money">${money(r.total_bayar)}</strong><small class="cs-call-sub">Pokok ${money(r.pokok_bayar)} · Bunga ${money(r.bunga_bayar)}</small><small class="cs-call-sub">Tgl angsuran terakhir ${r.last_payment_date?esc(dateText(r.last_payment_date)):'-'}</small></td>
      <td>${r.promise_amount?`<strong>${money(r.promise_amount)}</strong><small class="cs-call-sub">${esc(dateText(r.promise_date))} · B ${money(r.promise_interest)} / P ${money(r.promise_principal)}</small>`:'-'}</td>
      <td>${statusCell(r)}</td>
      <td><button type="button" class="cs-call-action" data-open-call="${i}" ${(canUpdate||(r.can_call&&canCreate))?'':'disabled'}>${r.is_paid?(canUpdate?'Detail kontak':'Sudah bayar'):(!r.no_telp?(canUpdate?'Perbarui nomor':'Nomor kosong'):(!canCreate?(canUpdate?'Perbarui nomor':'Izin catat belum ada'):'Call'))}</button></td>
    </tr>`).join('');
  }
  async function loadList(){
    setLoading(true);el('csCallBody').innerHTML='<tr><td colspan="15" class="cs-call-empty">Memuat rekening...</td></tr>';
    try{const data=await post('list',filters());state.canViewSavings=data.permissions?.can_view_savings===true||Number(data.permissions?.can_view_savings)===1;state.rows=data.rows||[];state.total=Number(data.total)||0;state.pages=Number(data.total_pages)||1;renderTable();el('csCallPageInfo').textContent=`Hal ${state.page} / ${state.pages} · ${nf(state.total)} rekening`;el('csCallPrev').disabled=state.page<=1;el('csCallNext').disabled=state.page>=state.pages;}
    catch(error){state.rows=[];el('csCallBody').innerHTML=`<tr><td colspan="15" class="cs-call-empty">${esc(error.message)}</td></tr>`;el('csCallPageInfo').textContent='Data belum dapat dimuat';}
    finally{setLoading(false);}
  }
  async function loadSummary(){
    const summary=el('csCallSummary');summary.innerHTML='<div class="cs-call-recap-note">Memuat rekap...</div>';
    try{
      const data=await post('summary',{...filters(),status:''});
      const branches=data.rows||[];
      if(!branches.length){summary.innerHTML='<div class="cs-call-recap-note">Tidak ada rekening untuk pilihan filter ini.</div>';return;}
      const rows=[{...(data.total||{}),kode_kantor:'TOTAL',nama_kantor:'TOTAL',__total:true},...branches];
      const body=rows.map(row=>{
        const broken=Number(row.ptp_broken||0)+Number(row.ptp_broken_partial||0);
        const rate=Number(row.target_noa)>0?Number(row.called_noa||0)/Number(row.target_noa)*100:0;
        return `<tr class="${row.__total?'cs-call-recap-total':''}"><td>${esc(row.kode_kantor)}</td><td class="cs-call-recap-name">${esc(row.nama_kantor)}</td>
          <td>${nf(row.target_noa)}</td><td>${nf(row.called_noa)}</td><td>${pct(rate)}</td>
          <td>${nf(row.nc_noa)}</td><td>${money(row.nc_os)}</td>
          <td>${nf(row.ptp_noa)}</td><td>${money(row.ptp_os)}</td><td>${money(row.nominal_janji)}</td><td>${nf(row.ptp_kept)}<small>menunggu ${nf(row.ptp_pending)}</small></td><td>${nf(broken)}<small>bayar sebagian ${nf(row.ptp_broken_partial)}</small></td>
          <td>${nf(row.paid_noa)}</td><td>${money(row.paid_os)}</td><td>${money(row.paid_pokok)}</td><td>${money(row.paid_bunga)}</td><td>${money(row.paid_total)}</td></tr>`;
      }).join('');
      summary.innerHTML=`<div class="cs-call-recap-wrap"><table class="cs-call-recap" aria-label="Rekap CS Call per kantor"><thead><tr><th rowspan="2">KODE</th><th rowspan="2">NAMA KANTOR</th><th colspan="3">TARGET COLLECTION</th><th colspan="2">NOT CONTACTED (NC)</th><th colspan="5">PROMISE TO PAY (PTP)</th><th colspan="5">SUDAH ADA PEMBAYARAN</th></tr><tr><th>NOA</th><th>CALL</th><th>% CALL</th><th>NOA</th><th>OS</th><th>NOA</th><th>OS</th><th>NOMINAL JANJI</th><th>PROMISE KEPT</th><th>BROKEN PROMISE TO PAY</th><th>NOA</th><th>OS</th><th>POKOK</th><th>BUNGA</th><th>TOTAL BAYAR</th></tr></thead><tbody>${body}</tbody></table></div><p class="cs-call-recap-note">NOA = jumlah rekening · OS = total baki debet actual. Promise Kept berarti janji pembayaran dipenuhi; Broken Promise to Pay berarti nominal janji belum terpenuhi pada tanggal yang dijanjikan.</p>`;
    }
    catch(error){summary.innerHTML=`<div class="cs-call-recap-note">Rekap tidak tersedia: ${esc(error.message)}</div>`;}
  }
  function refreshCurrentView(){if(state.view==='summary')loadSummary();else loadList();}
  function toggleView(){state.view=state.view==='detail'?'summary':'detail';const summary=el('csCallSummary'),wrap=el('csCallTableWrap');summary.hidden=state.view!=='summary';wrap.hidden=state.view==='summary';el('csCallPageInfo').parentElement.hidden=state.view==='summary';const subtitle=el('csCallToolbarSubtitle');if(subtitle)subtitle.textContent=state.view==='summary'?'Rekap CS Call':'Hasil filter';const button=el('csCallViewSwitch');button.title=state.view==='summary'?'Lihat detail':'Lihat rekap';button.setAttribute('aria-label',button.title);if(state.view==='summary')loadSummary();else loadList();}
  async function loadOffices(){
    try{const response=await fetch(KODE_API,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify({type:'kode_kantor'})});const result=await response.json();state.offices=result.data||[];el('csCallOffice').innerHTML='<option value="">Semua Kantor</option>'+state.offices.map(x=>`<option value="${esc(x.kode_kantor||x.kode||'')}">${esc(x.nama_kantor||x.nama||x.kode_kantor||x.kode||'')}</option>`).join('');}
    catch(_error){/* Filter kantor tetap tersedia tanpa opsi dinamis. */}
  }
  async function loadDependentOptions(){
    const office=el('csCallOffice').value,kankas=el('csCallKankas');
    kankas.disabled=!office;kankas.innerHTML='<option value="">Semua Kankas</option>';
    if(!office)return;
    try{const response=await fetch(KODE_API,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify({type:'kode_kankas',kode_kantor:office})});const result=await response.json();
      kankas.innerHTML+=[...(result.data||[])].map(x=>`<option value="${esc(x.kode_group1)}">${esc(x.deskripsi_group1||x.kode_group1)}</option>`).join('');
    }catch(_error){kankas.innerHTML='<option value="">Kankas tidak tersedia</option>';}
  }
  function openCall(row){
    state.current=row;
    el('csCallModalAccount').textContent=`${row.nama_nasabah||'-'} - ${row.no_rekening}`;
    el('csCallPhone').value=row.no_telp||'';el('csCallPhone').readOnly=!canUpdate;el('csCallSavePhone').hidden=!canUpdate;el('csCallOutcomeForm').hidden=!canCreate||row.is_paid;
    el('csCallPhoneHint').textContent=row.phone_source==='UPDATED'?'Menggunakan nomor yang diperbarui CS.':row.no_telp?'Menggunakan nomor dari nominatif.hp. Simpan jika nomor perlu diperbarui.':'Nomor nominatif.hp kosong. Isi lalu simpan nomor yang diperbarui.';
    const savingsFacts=state.canViewSavings?[['Saldo tabungan',actualMoney(row.saldo_tabungan)],['Status saldo tabungan',savingsLabel(row.saldo_tabungan_status)]]:[['Status saldo tabungan',savingsLabel(row.saldo_tabungan_status)]];
    el('csCallModalFacts').innerHTML=[['JT bulan ini',dateText(row.monthly_due_date)],['Produk',row.nama_produk_actual||'-'],['Baki debet actual',actualMoney(row.baki_debet_actual)],['Baki debet closing',actualMoney(row.baki_debet_closing)],['Hari menunggak',actualNumber(row.hari_menunggak_actual)],['Tunggakan pokok',actualMoney(row.tunggakan_pokok_actual)],['Tunggakan bunga',actualMoney(row.tunggakan_bunga_actual)],...savingsFacts,['Kolektibilitas',row.kolektibilitas_actual||'-'],['Alamat',row.alamat_actual||'-'],['Kebutuhan bayar',money(row.kebutuhan_bayar)],['Pembayaran sejak closing',money(row.total_bayar)],['Pokok dibayar',money(row.pokok_bayar)],['Bunga dibayar',money(row.bunga_bayar)],['Tanggal angsuran terakhir',dateText(row.last_payment_date)],['Status pembayaran',paymentLabels[row.payment_status]||row.payment_status],['Status follow-up',labels[row.followup_status]||row.followup_status]].map(([label,value])=>`<div><span>${esc(label)}</span><strong>${esc(value)}</strong></div>`).join('');
    el('csCallPromiseDate').min=el('csCallActual').value;el('csCallPromiseDate').value=el('csCallActual').value;el('csCallPromiseAmount').value='';el('csCallOutcome').value='NC';el('csCallPromiseFields').hidden=true;el('csCallSaveOutcomeOpenWhatsApp').hidden=true;el('csCallNote').value='';el('csCallModalMessage').textContent='';
    updateMessage();syncWhatsAppActions();el('csCallModal').showModal();
  }
  function updateMessage(){
    const row=state.current;if(!row)return;
    const amount=Number(el('csCallPromiseAmount').value)||0;
    const promise=el('csCallOutcome').value==='PTP'&&amount>0?` Berdasarkan percakapan, Bapak/Ibu menyampaikan rencana pembayaran ${money(amount)} pada ${dateText(el('csCallPromiseDate').value)}.`:'';
    el('csCallMessage').value=`Halo Bapak/Ibu ${row.nama_nasabah||''}, kami mengingatkan angsuran yang jatuh tempo pada ${dateText(row.monthly_due_date)}. Kebutuhan pembayaran saat ini sebesar ${money(row.sisa_kebutuhan)}. Mohon konfirmasi rencana pembayarannya.${promise} Terima kasih.`;
  }
  function normalizedPhone(){const raw=el('csCallPhone').value.replace(/\D/g,'');const phone=raw.startsWith('0')?'62'+raw.slice(1):(raw.startsWith('8')?'62'+raw:raw);return phone.length>=8?phone:'';}
  function whatsAppUrl(){const phone=normalizedPhone();if(!phone){el('csCallPhoneHint').textContent='Nomor belum valid untuk WhatsApp.';return '';}return `https://wa.me/${phone}?text=${encodeURIComponent(el('csCallMessage').value)}`;}
  function syncWhatsAppActions(){const row=state.current,canOpen=!!row&&canCreate&&!row.is_paid&&!!normalizedPhone();el('csCallOpenWhatsApp').disabled=!canOpen;const saveAndOpen=el('csCallSaveOutcomeOpenWhatsApp'),promiseReady=!!el('csCallPromiseDate').value&&Number(el('csCallPromiseAmount').value)>0;if(saveAndOpen){saveAndOpen.hidden=el('csCallOutcome').value!=='PTP';saveAndOpen.disabled=!(canOpen&&promiseReady);}}
  function updateAllocation(){const row=state.current;if(!row)return;const amount=Math.max(0,Number(el('csCallPromiseAmount').value)||0);const interest=Math.max(0,Number(row.remaining_interest)||0);const principal=Math.max(0,Number(row.remaining_principal)||0);const allocatedInterest=Math.min(amount,interest);const allocatedPrincipal=Math.min(Math.max(0,amount-allocatedInterest),principal);el('csCallPromiseInterest').textContent=money(allocatedInterest);el('csCallPromisePrincipal').textContent=money(allocatedPrincipal);updateMessage();syncWhatsAppActions();}
  async function savePhone(){if(!state.current)return;const button=el('csCallSavePhone');button.disabled=true;try{await post('save_phone',{no_rekening:state.current.no_rekening,closing_date:el('csCallClosing').value,no_telp:el('csCallPhone').value.trim()});state.current.no_telp=el('csCallPhone').value.trim();state.current.phone_source='UPDATED';state.current.can_call=!state.current.is_paid&&!!normalizedPhone();el('csCallPhoneHint').textContent='Nomor berhasil diperbarui dan akan dipakai untuk WhatsApp.';syncWhatsAppActions();await loadList();}catch(error){el('csCallPhoneHint').textContent=error.message;}finally{button.disabled=false;}}
  function openWhatsApp(){if(!state.current)return;updateMessage();const url=whatsAppUrl();if(url)window.open(url,'_blank','noopener,noreferrer');}
  async function saveOutcome(event){
    event.preventDefault();if(!state.current)return;
    const openAfterSave=event.submitter?.dataset.openWhatsapp==='1';let popup=null,waUrl='';
    if(openAfterSave){updateMessage();waUrl=whatsAppUrl();if(!waUrl)return;popup=window.open('about:blank','_blank');if(popup)popup.opener=null;}
    const buttons=[el('csCallSaveOutcome'),el('csCallSaveOutcomeOpenWhatsApp')].filter(Boolean);buttons.forEach(button=>button.disabled=true);el('csCallModalMessage').textContent='Menyimpan hasil call...';
    try{const data=await post('save_outcome',{no_rekening:state.current.no_rekening,closing_date:el('csCallClosing').value,actual_date:el('csCallActual').value,outcome:el('csCallOutcome').value,promise_date:el('csCallPromiseDate').value,promise_amount:el('csCallPromiseAmount').value,note:el('csCallNote').value.trim()});
      if(data?.promise_amount){el('csCallModalMessage').textContent=`Janji tersimpan. Alokasi bunga ${money(data.promise_interest)} dan pokok ${money(data.promise_principal)}.`;if(openAfterSave){if(popup)popup.location.href=waUrl;else el('csCallModalMessage').textContent+=' Pop-up WhatsApp diblokir; pilih Buka WhatsApp di pratinjau.';}}
      else{el('csCallModalMessage').textContent='Hasil call tersimpan.';}await loadList();
    }catch(error){popup?.close();el('csCallModalMessage').textContent=error.message;}
    finally{buttons.forEach(button=>button.disabled=false);}
  }
  async function init(){
    prepareToolbar();
    el('csCallViewSwitch').addEventListener('click',toggleView);el('csCallOffice').addEventListener('change',async()=>{await loadDependentOptions();state.page=1;refreshCurrentView();});
    ['csCallKankas','csCallWeek','csCallStatusFilter'].forEach(id=>el(id).addEventListener('change',()=>{state.page=1;refreshCurrentView();}));
    let searchTimer;el('csCallSearch').addEventListener('input',()=>{clearTimeout(searchTimer);searchTimer=setTimeout(()=>{state.page=1;refreshCurrentView();},250);});
    el('csCallPrev').addEventListener('click',()=>{if(state.page>1){state.page--;loadList();}});el('csCallNext').addEventListener('click',()=>{if(state.page<state.pages){state.page++;loadList();}});
    el('csCallBody').addEventListener('click',event=>{const button=event.target.closest('[data-open-call]');if(button&&!button.disabled)openCall(state.rows[Number(button.dataset.openCall)]);});
    el('csCallOutcome').addEventListener('change',()=>{el('csCallPromiseFields').hidden=el('csCallOutcome').value!=='PTP';updateAllocation();});el('csCallPromiseAmount').addEventListener('input',updateAllocation);el('csCallPromiseDate').addEventListener('input',updateAllocation);el('csCallPhone').addEventListener('input',syncWhatsAppActions);
    el('csCallSavePhone').addEventListener('click',savePhone);el('csCallOpenWhatsApp').addEventListener('click',openWhatsApp);el('csCallOutcomeForm').addEventListener('submit',saveOutcome);
    try{const data=await fetch(DATE_API,{credentials:'same-origin'}).then(r=>r.json());el('csCallClosing').value=data.data?.last_closing||'';el('csCallActual').value=data.data?.last_created||'';}catch(_error){}
    await loadOffices();await loadList();
  }
  document.addEventListener('DOMContentLoaded',init,{once:true});
})();
</script>
