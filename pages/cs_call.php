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
        ['id'=>'csCallStatusFilter','label'=>'Status Follow-up','type'=>'select','options'=>[''=>'Semua Status','NO_CALL'=>'Belum pernah dihubungi','NC'=>'Tidak tersambung (NC)','PTP'=>'Janji bayar']],
    ],
]);

echo '<section class="mb-report-card mb-report-card--grow">';
mb_render_report_toolbar([
    'title'=>'CS Call Angsuran',
    'title_id'=>'csCallTableTitle',
    'search'=>['id'=>'csCallSearch','placeholder'=>'Cari nama / rekening...'],
    'actions'=>[
        ['attrs'=>['id'=>'csCallViewSwitch'],'variant'=>'view-switch','icon'=>'chart','title'=>'Lihat breakdown per kantor','aria_label'=>'Lihat breakdown per kantor'],
    ],
]);
echo '<section id="csCallSummary" class="cs-call-summary mb-report-npl mb-report-grouped-head" hidden aria-live="polite"></section>';
mb_render_table_shell([
    'wrapper_id'=>'csCallTableWrap',
    'table_id'=>'csCallTable',
    'table_attrs'=>['style'=>'width:max-content;min-width:2035px;table-layout:fixed'],
    'colgroup_html'=>'<colgroup><col style="width:190px"><col style="width:125px"><col style="width:170px"><col style="width:130px"><col style="width:110px"><col style="width:125px"><col style="width:100px"><col style="width:155px"><col style="width:70px"><col style="width:150px"><col style="width:135px"><col style="width:140px"><col style="width:170px"><col style="width:160px"><col style="width:105px"></colgroup>',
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
    <div class="cs-call-modal__tabs" role="tablist" aria-label="Informasi dan riwayat debitur"><button type="button" id="csCallTabContact" role="tab" aria-controls="csCallContactPanel" aria-selected="true" tabindex="0">Call &amp; kontak</button><button type="button" id="csCallTabHistory" role="tab" aria-controls="csCallHistoryPanel" aria-selected="false" tabindex="-1">Riwayat kontak</button></div>
    <div class="cs-call-modal__grid" id="csCallContactPanel" role="tabpanel" aria-labelledby="csCallTabContact" tabindex="0">
      <div class="cs-call-modal__facts" id="csCallModalFacts"></div>
      <section class="cs-call-contact"><label for="csCallPhone">Nomor telepon</label><div class="cs-call-contact__row"><input id="csCallPhone" type="tel" autocomplete="tel" inputmode="tel"><button type="button" id="csCallSavePhone" class="mb-icon-button mb-icon-button--quiet">Simpan kontak</button></div><label for="csCallContactStatus">Status nomor</label><select id="csCallContactStatus"><option value="CONTACTABLE">Aktif dan dapat dihubungi</option><option value="INACTIVE">Nomor tidak aktif</option><option value="WRONG">Nomor salah</option><option value="NO_PHONE">Tidak memiliki nomor</option><option value="UNREACHABLE">Tidak dapat dihubungi</option></select><small id="csCallPhoneHint">Perubahan nomor disimpan di telpon_nasabah; status kontak tersimpan terpisah dari nominatif.</small></section>
      <section class="cs-call-preview"><label for="csCallMessage">Preview WhatsApp</label><textarea id="csCallMessage" rows="4" readonly></textarea><button type="button" id="csCallOpenWhatsApp" class="mb-icon-button mb-icon-button--primary">Buka WhatsApp</button></section>
      <form id="csCallOutcomeForm" class="cs-call-outcome">
        <div class="cs-call-evidence"><label for="csCallEvidenceFile">Bukti screenshot percakapan <span class="cs-call-evidence__required">Wajib sebelum simpan</span></label><div id="csCallEvidencePaste" class="cs-call-evidence__paste" tabindex="0"><p>Tempel screenshot dengan Ctrl+V di modal ini, atau pilih gambar.</p><button type="button" id="csCallEvidenceChoose" class="mb-icon-button mb-icon-button--quiet">Pilih gambar</button><input id="csCallEvidenceFile" type="file" accept="image/png,image/jpeg,image/webp" hidden><div id="csCallEvidencePreview" class="cs-call-evidence__preview" hidden></div></div><small id="csCallEvidenceHint" role="status" aria-live="polite">PNG, JPG, atau WebP · maksimal 3 MB.</small></div>
        <label for="csCallOutcome">Hasil call</label><select id="csCallOutcome" required><option value="NC">Tidak tersambung (NC)</option><option value="PTP">Janji bayar (PTP)</option></select>
        <div id="csCallPromiseFields" class="cs-call-promise" hidden>
          <div class="cs-call-promise__field"><label for="csCallPromiseDate">Tanggal janji bayar</label><input id="csCallPromiseDate" type="date"></div>
          <div class="cs-call-promise__field"><label for="csCallPromiseAmount">Nominal komitmen</label><div class="cs-call-money-input"><span aria-hidden="true">Rp</span><input id="csCallPromiseAmount" type="text" inputmode="numeric" autocomplete="off" placeholder="0" aria-describedby="csCallPromiseAmountHint csCallPromiseAllocationNote"></div><small id="csCallPromiseAmountHint">Nominal otomatis diisi dari sisa kebutuhan bayar.</small></div>
          <div class="cs-call-allocation"><span id="csCallAllocationInterest">Alokasi bunga <b id="csCallPromiseInterest">Rp 0</b></span><span id="csCallAllocationPrincipal">Alokasi pokok <b id="csCallPromisePrincipal">Rp 0</b></span><small id="csCallPromiseAllocationNote">Nominal maksimal mengikuti sisa pokok dan bunga.</small></div>
        </div>
        <label for="csCallNote">Catatan (opsional)</label><textarea id="csCallNote" rows="2" maxlength="500" placeholder="Catatan singkat hasil percakapan"></textarea>
        <div class="cs-call-outcome__actions"><button type="submit" id="csCallSaveOutcome" class="mb-icon-button mb-icon-button--primary">Simpan hasil dan bukti</button></div>
        <p id="csCallModalMessage" role="status" aria-live="polite"></p>
      </form>
    </div>
    <section id="csCallHistoryPanel" class="cs-call-history" role="tabpanel" aria-labelledby="csCallTabHistory" tabindex="0" hidden><div id="csCallHistoryList" class="cs-call-history__list" aria-live="polite"></div></section>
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
  <dt>JT bulanan</dt><dd>Daftar menampilkan tanggal angsuran setelah closing sampai akhir bulan berjalan. Tombol Call aktif saat JT tiba; pengingat PTP dimulai tiga hari sebelum tanggal janji.</dd>
  <dt>Perhitungan kebutuhan bayar</dt><dd>Sebelum tanggal JT: tunggakan pokok dan bunga ditambah kewajiban angsuran. Mulai tanggal JT: hanya total tunggakan karena kewajiban angsuran sudah tercakup.</dd>
</dl></dialog>';
?>

<style>
/* Design Read: CS follow-up worklist for branch staff; ENERGY 1, RHYTHM 1, MOTION 1. */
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
#csCallTable{width:max-content;min-width:2035px;table-layout:fixed}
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
.cs-call-prospect{display:inline-flex;margin:0 0 4px;padding:3px 6px;border:1px solid #9bd9c2;border-radius:999px;background:#effaf5;color:#08775c;font-size:9px;font-weight:800;line-height:1.2}
.cs-call-action{min-height:32px;padding:0 9px;border:1px solid var(--csc-line);border-radius:6px;background:#fff;color:var(--csc-text);font-size:10px;font-weight:750;cursor:pointer}
.cs-call-action:hover:not(:disabled){border-color:var(--csc-accent);color:var(--csc-accent)}
.cs-call-action:disabled{cursor:not-allowed;opacity:.55}
.cs-call-empty{padding:26px!important;text-align:center!important;color:var(--csc-muted)}
.cs-call-pagination{display:flex;align-items:center;justify-content:space-between;gap:10px;min-height:42px;padding:5px 10px;border-top:1px solid #e2e8f0;background:#fff;color:var(--csc-muted);font-size:10px;font-weight:700}
.cs-call-pagination>div{display:flex;gap:6px}
.cs-call-pagination button{display:grid;place-items:center;min-width:34px;height:30px;padding:0 8px;border:1px solid #dce4ed;border-radius:7px;background:#f8fafc;color:#334155;font-size:15px;line-height:1;cursor:pointer}
.cs-call-pagination button:hover:not(:disabled){border-color:#94a3b8;background:#eef2f7;color:#172033}
.cs-call-pagination button:disabled{border-color:#e2e8f0;background:#f1f5f9;color:#94a3b8;opacity:1;cursor:not-allowed}
.cs-call-summary{display:flex;flex:1 1 0;min-width:0;min-height:0;flex-direction:column;overflow:hidden;padding:0;--mb-head-height:82px}
.cs-call-summary[hidden],#csCallPage .mb-table-region[hidden]{display:none!important}
.cs-call-summary-strip{display:grid;flex:0 0 auto;grid-template-columns:repeat(5,minmax(0,1fr));gap:7px;padding:8px 10px;border-bottom:1px solid var(--csc-line);background:#fff}
.cs-call-summary-strip article{display:grid;min-width:0;gap:3px;padding:7px 9px;border:1px solid var(--csc-line);border-radius:7px;background:var(--csc-soft)}
.cs-call-summary-strip span,.cs-call-summary-strip small{overflow:hidden;color:var(--csc-muted);font-size:9px;text-overflow:ellipsis;white-space:nowrap}
.cs-call-summary-strip strong{overflow:hidden;color:var(--csc-text);font-size:13px;text-overflow:ellipsis;white-space:nowrap;font-variant-numeric:tabular-nums}
.cs-call-recap-wrap{flex:1 1 auto;width:100%;height:auto;min-width:0;min-height:0;overflow:auto;padding:0;overscroll-behavior:contain}
#csCallSummary .cs-call-recap{width:100%;min-width:1520px;table-layout:fixed;border-collapse:separate;border-spacing:0;font-size:10px}
#csCallSummary .cs-call-recap th,#csCallSummary .cs-call-recap td{height:34px;padding:4px 5px;border-right:1px solid #e4e4e7;border-bottom:1px solid #e4e4e7;white-space:nowrap;text-align:right;font-variant-numeric:tabular-nums}
#csCallSummary .cs-call-recap thead th{position:sticky;top:0;z-index:30;background:#f4f4f5;color:#52525b;font-size:9px;font-weight:900;line-height:1.15;text-align:center;box-shadow:0 1px 0 #d4d4d8}
#csCallSummary .cs-call-recap thead tr:first-child th{height:34px}
#csCallSummary .cs-call-recap thead tr:nth-child(2) th{top:34px;z-index:31;height:34px;background:#f4f4f5;color:#52525b}
#csCallSummary .cs-call-recap .mb-group{border-top:0;background:#f4f4f5;color:#52525b}
#csCallSummary .cs-call-recap th.mb-sticky-left,#csCallSummary .cs-call-recap td.mb-sticky-left{position:sticky;left:0;z-index:20;text-align:center;background:#fff}
#csCallSummary .cs-call-recap th.mb-sticky-left-2,#csCallSummary .cs-call-recap td.mb-sticky-left-2{position:sticky;left:50px;z-index:19;min-width:0;text-align:left;background:#fff;box-shadow:5px 0 8px -7px #0f172a33}
#csCallSummary .cs-call-recap thead .mb-sticky-left,#csCallSummary .cs-call-recap thead .mb-sticky-left-2{z-index:45;background:#f4f4f5}
#csCallSummary .cs-call-recap tbody tr:not(.mb-total-row) td{background:#fff;color:#334155}
#csCallSummary .cs-call-recap tbody tr:nth-child(even) td{background:#f8fafc}
#csCallSummary .cs-call-recap tbody tr:not(.mb-total-row) td.mb-sticky-left,#csCallSummary .cs-call-recap tbody tr:not(.mb-total-row) td.mb-sticky-left-2{background:#fff}
#csCallSummary .cs-call-recap tbody tr:nth-child(even):not(.mb-total-row) td.mb-sticky-left,#csCallSummary .cs-call-recap tbody tr:nth-child(even):not(.mb-total-row) td.mb-sticky-left-2{background:#f8fafc}
#csCallSummary .cs-call-recap tbody tr.mb-total-row td{top:68px;z-index:25;background:#f4f4f5!important;color:#18181b;font-weight:900;border-bottom:1px solid #e4e4e7;box-shadow:0 4px 8px rgba(15,23,42,.05)}
#csCallSummary .cs-call-recap tbody tr.mb-total-row td.mb-sticky-left{z-index:38}
#csCallSummary .cs-call-recap tbody tr.mb-total-row td.mb-sticky-left-2{z-index:37}
#csCallSummary .cs-call-recap td.cs-call-recap-name{text-align:left;font-weight:800}
#csCallSummary .cs-call-recap td small{display:block;margin-top:1px;color:#71717a;font-size:8px;font-weight:650;line-height:1.2}
.cs-call-recap-note{flex:0 0 auto;margin:0;padding:6px 8px;border-top:1px solid #e4e4e7;color:#71717a;font-size:10px;line-height:1.35}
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
.cs-call-modal,.cs-call-info{position:fixed;inset:0;margin:auto;--csc-line:#dce4ed;--csc-text:#243247;--csc-muted:#65758b;--csc-soft:#f8fafc;--csc-accent:#1768c4;max-height:min(90vh,850px);overflow:auto;border:1px solid var(--csc-line);border-radius:10px;padding:0;background:#fff;color:var(--csc-text);box-shadow:0 18px 56px #0f172a40}
.cs-call-modal[open]{z-index:2147483647;display:flex;flex-direction:column;width:min(1120px,calc(100vw - 40px));max-height:min(92dvh,960px);overflow:hidden;border-radius:12px;box-shadow:0 24px 72px #0f172a38}
.cs-call-info{width:min(680px,calc(100vw - 24px))}
.cs-call-modal::backdrop,.cs-call-info::backdrop{background:rgba(15,23,42,.58)}
.cs-call-modal__close-form,.cs-call-info>form{position:absolute;top:14px;right:16px;z-index:2}
.cs-call-close{width:34px;height:34px;border:1px solid var(--csc-line);border-radius:7px;background:transparent;color:inherit;font-size:22px;cursor:pointer}
.cs-call-modal__head{flex:0 0 auto;padding:24px 28px 18px;border-bottom:1px solid var(--csc-line)}
.cs-call-kicker{color:var(--csc-muted);font-size:10px;font-weight:800;letter-spacing:.06em}
.cs-call-modal__head h2{margin:5px 48px 3px 0;font-size:21px;line-height:1.25}
.cs-call-modal__head p{margin:0;padding-right:34px;color:var(--csc-muted);font-size:13px;line-height:1.45;overflow-wrap:anywhere}
.cs-call-modal__tabs{position:relative;z-index:1;display:flex;flex:0 0 auto;gap:6px;padding:10px 28px 0;border-bottom:1px solid var(--csc-line);background:#fff}
.cs-call-modal__tabs button{min-height:40px;padding:0 14px;border:0;border-bottom:2px solid transparent;background:transparent;color:var(--csc-muted);font:inherit;font-size:12px;font-weight:750;cursor:pointer}
.cs-call-modal__tabs button[aria-selected="true"]{border-bottom-color:var(--csc-accent);color:var(--csc-text)}
.cs-call-modal__grid{display:grid;flex:1 1 auto;min-height:0;grid-template-columns:repeat(2,minmax(0,1fr));align-content:start;gap:14px;padding:20px 28px 24px;overflow:auto;overscroll-behavior:contain}
.cs-call-modal__grid[hidden],.cs-call-history[hidden]{display:none}
.cs-call-modal__facts{grid-column:1/-1;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
.cs-call-modal__facts>div{min-width:0;padding:10px;border:1px solid var(--csc-line);border-radius:8px;background:var(--csc-soft)}
.cs-call-modal__facts span,.cs-call-contact label,.cs-call-preview label,.cs-call-outcome label{display:block;margin-bottom:4px;color:var(--csc-muted);font-size:10px;font-weight:750}
.cs-call-modal__facts strong{display:block;overflow:hidden;font-size:12px;text-overflow:ellipsis;white-space:nowrap;font-variant-numeric:tabular-nums}
.cs-call-contact,.cs-call-preview,.cs-call-outcome{min-width:0}
.cs-call-contact,.cs-call-preview{padding:16px;border:1px solid var(--csc-line);border-radius:10px;background:var(--csc-soft)}
.cs-call-contact__row{display:flex;gap:8px}
.cs-call-contact input,.cs-call-contact select,.cs-call-preview textarea,.cs-call-outcome input,.cs-call-outcome select,.cs-call-outcome textarea{width:100%;min-height:42px;border:1px solid var(--csc-line);border-radius:7px;padding:9px 11px;background:#fff;color:var(--csc-text);font:inherit;font-size:13px}
.cs-call-contact input{min-width:0}
.cs-call-modal .mb-icon-button--quiet{border:1px solid var(--csc-line);background:#f1f5f9;color:var(--csc-text)}
.cs-call-modal .mb-icon-button--quiet:hover{background:#e2e8f0}
.cs-call-history{flex:1 1 auto;min-height:0;padding:20px 28px 24px;overflow:auto;overscroll-behavior:contain}
.cs-call-history__list{display:grid;gap:8px}
.cs-call-history__item{padding:13px 15px;border:1px solid var(--csc-line);border-radius:9px;background:var(--csc-soft)}
.cs-call-history__item header{display:flex;justify-content:space-between;gap:10px;color:var(--csc-text);font-size:11px;font-weight:800}
.cs-call-history__item p{margin:6px 0 0;color:var(--csc-muted);font-size:11px;line-height:1.45;overflow-wrap:anywhere}
.cs-call-history__empty{padding:18px;border:1px dashed var(--csc-line);border-radius:8px;color:var(--csc-muted);font-size:12px;text-align:center}
.cs-call-contact__row button{flex:0 0 auto;padding:0 9px;font-size:11px}
.cs-call-contact small{display:block;margin-top:4px;color:var(--csc-muted);font-size:10px}
.cs-call-preview textarea{resize:vertical;line-height:1.4}
.cs-call-preview button{margin-top:7px;padding:0 12px}
.cs-call-outcome{grid-column:1/-1;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px 12px;margin:0;padding:16px;border:1px solid var(--csc-line);border-radius:10px;background:#fff}
.cs-call-outcome>label{grid-column:1/-1;margin:0}
.cs-call-outcome>select,.cs-call-outcome>textarea,.cs-call-outcome>.cs-call-promise,.cs-call-outcome>.cs-call-outcome__actions,.cs-call-outcome>p{grid-column:1/-1}
.cs-call-promise{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px 12px;padding:12px;border:1px solid var(--csc-line);border-radius:8px;background:var(--csc-soft)}
.cs-call-promise[hidden]{display:none}
.cs-call-promise label{margin:0;align-self:end}
.cs-call-promise input{background:#fff}
.cs-call-evidence{grid-column:1/-1;display:grid;gap:7px;padding:12px;border:1px solid var(--csc-line);border-radius:8px;background:var(--csc-soft)}
.cs-call-evidence>label{display:flex;align-items:center;justify-content:space-between;gap:8px;margin:0;color:var(--csc-text);font-size:11px;font-weight:800}
.cs-call-evidence__required{color:#a7192d;font-size:10px;font-weight:700}
.cs-call-evidence__paste{display:flex;align-items:center;gap:10px;min-height:54px;padding:10px 12px;border:1px dashed #9aabc0;border-radius:7px;background:#fff}
.cs-call-evidence__paste:focus-visible{outline:2px solid var(--csc-accent);outline-offset:2px}
.cs-call-evidence__paste p{flex:1;margin:0;color:var(--csc-muted);font-size:11px}
.cs-call-evidence__paste button{min-height:34px;padding:0 10px;white-space:nowrap}
.cs-call-evidence__preview{display:flex;align-items:center;gap:10px;min-width:0;color:var(--csc-muted);font-size:10px}
.cs-call-evidence__preview[hidden]{display:none}
.cs-call-evidence__preview img{width:auto;max-width:180px;height:auto;max-height:120px;border:1px solid var(--csc-line);border-radius:6px;object-fit:contain}
.cs-call-evidence__preview span{flex:1;min-width:0;overflow-wrap:anywhere}
.cs-call-evidence small{color:var(--csc-muted);font-size:10px}
.cs-call-evidence-link{margin-top:8px;padding:0;border:0;background:transparent;color:var(--csc-accent);font:inherit;font-size:11px;font-weight:750;text-decoration:underline;cursor:pointer}
.cs-call-evidence-link:disabled{opacity:.6;cursor:wait}
.cs-call-history__evidence{margin-top:8px}
.cs-call-history__evidence[hidden]{display:none}
.cs-call-history__image{display:block;width:auto;max-width:min(100%,720px);max-height:480px;border:1px solid var(--csc-line);border-radius:8px;object-fit:contain;background:#fff}
.cs-call-history__no-evidence{display:block;margin-top:7px;color:var(--csc-muted);font-size:10px}
.cs-call-allocation{grid-column:1/-1;display:flex;justify-content:space-between;gap:10px;padding:7px 0 0;color:var(--csc-muted);font-size:11px}
.cs-call-allocation b{color:var(--csc-text);font-variant-numeric:tabular-nums}
.cs-call-allocation small{flex-basis:100%;font-size:10px}
.cs-call-allocation.is-invalid small{color:#b42318;font-weight:750}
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
:root[data-monbis-theme="dark"] .cs-call-prospect{border-color:#166534;background:#102b26;color:#7ee0b7}
:root[data-monbis-theme="dark"] .cs-call-pagination{border-color:#334155;background:#111827}
:root[data-monbis-theme="dark"] .cs-call-pagination button{border-color:#475569;background:#1e293b;color:#dbe5f0}
:root[data-monbis-theme="dark"] .cs-call-pagination button:hover:not(:disabled){border-color:#64748b;background:#273449;color:#fff}
:root[data-monbis-theme="dark"] .cs-call-pagination button:disabled{border-color:#334155;background:#172131;color:#64748b}
:root[data-monbis-theme="dark"] #csCallSummary .cs-call-recap th,:root[data-monbis-theme="dark"] #csCallSummary .cs-call-recap .mb-group{border-color:#475569;background:#1f2937;color:#e2e8f0;box-shadow:0 1px 0 #475569}
:root[data-monbis-theme="dark"] #csCallSummary .cs-call-recap td{border-color:#30343b;background:#111318;color:#d4d4d8}
:root[data-monbis-theme="dark"] #csCallSummary .cs-call-recap tbody tr:nth-child(even):not(.mb-total-row) td,:root[data-monbis-theme="dark"] #csCallSummary .cs-call-recap tbody tr:nth-child(even):not(.mb-total-row) td.mb-sticky-left,:root[data-monbis-theme="dark"] #csCallSummary .cs-call-recap tbody tr:nth-child(even):not(.mb-total-row) td.mb-sticky-left-2{background:#18181b}
:root[data-monbis-theme="dark"] #csCallSummary .cs-call-recap tbody tr:not(.mb-total-row) td.mb-sticky-left,:root[data-monbis-theme="dark"] #csCallSummary .cs-call-recap tbody tr:not(.mb-total-row) td.mb-sticky-left-2{background:#111318}
:root[data-monbis-theme="dark"] #csCallSummary .cs-call-recap thead .mb-sticky-left,:root[data-monbis-theme="dark"] #csCallSummary .cs-call-recap thead .mb-sticky-left-2{background:#1f2937}
:root[data-monbis-theme="dark"] #csCallSummary .cs-call-recap tbody tr.mb-total-row td{background:#1b2638!important;color:#f4f4f5;border-color:#475569;box-shadow:0 4px 8px rgba(0,0,0,.18)}
:root[data-monbis-theme="dark"] #csCallSummary .cs-call-recap td small{color:#a1a1aa}
:root[data-monbis-theme="dark"] #csCallSummary .cs-call-summary-strip{border-color:#334155;background:#111827}
:root[data-monbis-theme="dark"] #csCallSummary .cs-call-summary-strip article{border-color:#334155;background:#172131}
:root[data-monbis-theme="dark"] #csCallSummary .cs-call-recap-note{border-color:#30343b;color:#a1a1aa}
:root[data-monbis-theme="dark"] #csCallNavbarFilterPanel .dashboard-navbar-filter__actions{border-color:#334155;background:rgba(15,23,42,.98)}
:root[data-monbis-theme="dark"] #csCallNavbarFilterPanel .dashboard-navbar-filter__submit{border-color:#e2e8f0!important;background:#e2e8f0!important;color:#111827!important}
:root[data-monbis-theme="dark"] #csCallNavbarFilterPanel .dashboard-navbar-filter__submit:hover{background:#fff!important}
:root[data-monbis-theme="dark"] .cs-call-modal,:root[data-monbis-theme="dark"] .cs-call-info{--csc-line:#334155;--csc-text:#dce5ef;--csc-muted:#9aa9bd;--csc-soft:#172131;--csc-accent:#73aeff;background:#111a28;color:#e2e8f0;border-color:#334155}
:root[data-monbis-theme="dark"] .cs-call-modal__tabs,:root[data-monbis-theme="dark"] .cs-call-outcome{background:#111a28}
:root[data-monbis-theme="dark"] .cs-call-evidence__paste{border-color:#475569;background:#172131}
:root[data-monbis-theme="dark"] .cs-call-allocation.is-invalid small{color:#fca5a5}
:root[data-monbis-theme="dark"] .cs-call-evidence__preview img,:root[data-monbis-theme="dark"] .cs-call-history__image{background:#0f172a}
:root[data-monbis-theme="dark"] .cs-call-modal .mb-icon-button--quiet{border-color:#475569;background:#172131;color:#dce5ef}
:root[data-monbis-theme="dark"] .cs-call-modal .mb-icon-button--quiet:hover{background:#273449}
:root[data-monbis-theme="dark"] .cs-call-contact input,:root[data-monbis-theme="dark"] .cs-call-contact select,:root[data-monbis-theme="dark"] .cs-call-preview textarea,:root[data-monbis-theme="dark"] .cs-call-outcome input,:root[data-monbis-theme="dark"] .cs-call-outcome select,:root[data-monbis-theme="dark"] .cs-call-outcome textarea,:root[data-monbis-theme="dark"] .cs-call-promise input{border-color:#3b4b62;background:#172131;color:#e2e8f0}
#csCallPage button:focus-visible,#csCallPage input:focus-visible,#csCallPage select:focus-visible,.cs-call-modal button:focus-visible,.cs-call-modal input:focus-visible,.cs-call-modal select:focus-visible,.cs-call-modal textarea:focus-visible{outline:2px solid var(--csc-accent);outline-offset:2px}
@media(max-width:900px){.cs-call-modal{width:calc(100vw - 32px);max-height:min(94dvh,920px)}.cs-call-modal__facts{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:800px){#csCallPage .mb-report-card--grow{height:calc(100dvh - 145px)}#csCallNavbarFilterPanel{width:calc(100vw - 16px)}}
@media(max-width:800px){.cs-call-summary-strip{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:640px){#csCallPage{padding-left:6px;padding-right:6px}#csCallPage .mb-page-header{padding:7px 8px}#csCallPage .mb-report-card--grow{height:calc(100dvh - 132px)}#csCallPage .mb-report-toolbar__tools.has-search-open{grid-template-columns:minmax(120px,1fr) 30px 30px;gap:3px}#csCallPage .cs-call-search-toggle,#csCallPage .cs-call-search-close,#csCallPage .cs-call-filter-toggle{width:30px;min-width:30px;height:30px}#csCallSummary .cs-call-recap{font-size:9px}#csCallSummary .cs-call-recap th,#csCallSummary .cs-call-recap td{padding:4px 3px}.cs-call-modal{width:calc(100vw - 12px);max-height:calc(100dvh - 12px);border-radius:10px}.cs-call-modal__head{padding:18px 16px 14px}.cs-call-modal__head h2{font-size:19px}.cs-call-modal__tabs{padding:6px 12px 0}.cs-call-modal__grid{grid-template-columns:minmax(0,1fr);gap:10px;padding:12px 12px 18px}.cs-call-modal__facts{grid-template-columns:repeat(2,minmax(0,1fr));gap:6px}.cs-call-modal__facts>div{padding:8px}.cs-call-contact,.cs-call-preview,.cs-call-outcome{grid-column:1;padding:12px}.cs-call-outcome{grid-template-columns:minmax(0,1fr)}.cs-call-promise{grid-template-columns:minmax(0,1fr)}.cs-call-allocation{display:grid}.cs-call-contact__row{flex-direction:column}.cs-call-contact__row button{width:100%;min-height:40px}.cs-call-outcome__actions{display:grid;grid-template-columns:minmax(0,1fr)}.cs-call-outcome__actions button{width:100%;min-height:42px}.cs-call-history{padding:12px}.cs-call-history__item header{display:grid;gap:2px}#csCallNavbarFilterPanel .dashboard-navbar-filter__fields{grid-template-columns:1fr;gap:7px}#csCallNavbarFilterPanel{padding:11px 12px}#csCallNavbarFilterPanel .dashboard-navbar-filter__actions{margin:2px -12px -11px;padding:9px 12px 11px}}
/* Call modal: compact sections, readable money fields, and a stable scroll area. */
.cs-call-modal[open]{width:min(1040px,calc(100vw - 32px));max-height:min(92dvh,900px);border-radius:16px;background:#f8fafc;box-shadow:0 28px 88px rgba(15,23,42,.28)}
.cs-call-modal::backdrop{background:rgba(15,23,42,.56);backdrop-filter:blur(3px)}
.cs-call-modal__head{padding:20px 24px 16px;background:#fff}
.cs-call-kicker{display:inline-flex;align-items:center;min-height:22px;padding:0 9px;border-radius:999px;background:#eef5ff;color:#315f93;font-size:9px;letter-spacing:.055em}
.cs-call-modal__head h2{margin-top:8px;font-size:22px;font-weight:760;letter-spacing:-.02em}
.cs-call-modal__tabs{gap:4px;padding:8px 24px 0;background:#fff}
.cs-call-modal__tabs button{min-height:42px;padding:0 12px}
.cs-call-modal__grid{gap:12px;padding:16px 20px 22px;background:#f8fafc}
.cs-call-modal__facts{grid-template-columns:repeat(4,minmax(0,1fr));gap:7px}
.cs-call-modal__facts>div{padding:9px 10px;border-radius:10px;background:#fff;box-shadow:0 1px 2px rgba(15,23,42,.035)}
.cs-call-contact,.cs-call-preview{padding:14px;border-radius:12px;background:#fff;box-shadow:0 1px 3px rgba(15,23,42,.045)}
.cs-call-outcome{gap:11px 12px;padding:16px;border-radius:12px;box-shadow:0 1px 3px rgba(15,23,42,.045)}
.cs-call-promise{grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;padding:14px;border-radius:11px;background:#f7f9fc}
.cs-call-promise__field{display:grid;min-width:0;gap:6px}
.cs-call-promise__field label{margin:0!important;color:var(--csc-text);font-size:11px;font-weight:750}
.cs-call-promise__field>input{min-width:0;min-height:44px!important;border-radius:9px!important;font-variant-numeric:tabular-nums}
.cs-call-promise__field>small{color:var(--csc-muted);font-size:10px;line-height:1.4}
.cs-call-money-input{display:flex;min-width:0;min-height:44px;overflow:hidden;border:1px solid var(--csc-line);border-radius:9px;background:#fff}
.cs-call-money-input>span{display:grid;place-items:center;flex:0 0 42px;border-right:1px solid var(--csc-line);background:#f8fafc;color:var(--csc-muted);font-size:12px;font-weight:750}
.cs-call-money-input input{min-width:0;min-height:42px!important;border:0!important;border-radius:0!important;background:transparent!important;font-variant-numeric:tabular-nums;font-weight:700}
.cs-call-money-input:focus-within{border-color:#60a5fa;box-shadow:0 0 0 3px rgba(96,165,250,.14)}
.cs-call-money-input:focus-within input{outline:0!important}
.cs-call-allocation{display:grid;grid-column:1/-1;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;padding:0}
.cs-call-allocation>span{display:grid;gap:4px;min-width:0;padding:10px 11px;border:1px solid var(--csc-line);border-radius:9px;background:#fff;font-size:10px}
.cs-call-allocation>span b{font-size:13px;line-height:1.2}
.cs-call-allocation>small{grid-column:1/-1;padding:1px 2px;color:var(--csc-muted);font-size:10px;line-height:1.4}
.cs-call-allocation.is-invalid>small{color:#b42318;font-weight:750}
.cs-call-outcome__actions button{min-height:40px;padding:0 15px;border-radius:9px}
.cs-call-modal__close-form{top:16px;right:18px}
.cs-call-close{width:38px;height:38px;border-radius:10px;background:#fff;color:#334155;font-size:20px}
:root[data-monbis-theme="dark"] .cs-call-modal[open]{background:#101827}
:root[data-monbis-theme="dark"] .cs-call-modal__head,:root[data-monbis-theme="dark"] .cs-call-modal__tabs{background:#111a28}
:root[data-monbis-theme="dark"] .cs-call-modal__grid{background:#101827}
:root[data-monbis-theme="dark"] .cs-call-kicker{background:#172b46;color:#9fc7f7}
:root[data-monbis-theme="dark"] .cs-call-modal__facts>div,:root[data-monbis-theme="dark"] .cs-call-contact,:root[data-monbis-theme="dark"] .cs-call-preview,:root[data-monbis-theme="dark"] .cs-call-promise__field>input,:root[data-monbis-theme="dark"] .cs-call-money-input,:root[data-monbis-theme="dark"] .cs-call-allocation>span{border-color:#334155;background:#172131;color:#dce5ef}
:root[data-monbis-theme="dark"] .cs-call-outcome{border-color:#334155;background:#111a28}
:root[data-monbis-theme="dark"] .cs-call-money-input>span{border-color:#334155;background:#111a28;color:#aab8ca}
:root[data-monbis-theme="dark"] .cs-call-money-input input{border:0!important;background:transparent!important;color:#e2e8f0}
:root[data-monbis-theme="dark"] .cs-call-close{border-color:#334155;background:#172131;color:#dce5ef}
@media(max-width:900px){.cs-call-modal[open]{width:min(900px,calc(100vw - 24px));max-height:94dvh}.cs-call-modal__facts{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:640px){.cs-call-modal[open]{width:calc(100vw - 12px);max-height:calc(100dvh - 12px);border-radius:13px}.cs-call-modal__head{padding:18px 16px 14px}.cs-call-modal__head h2{font-size:19px}.cs-call-modal__tabs{padding:6px 12px 0}.cs-call-modal__grid{grid-template-columns:minmax(0,1fr);gap:10px;padding:12px 12px 16px}.cs-call-modal__facts{grid-template-columns:repeat(2,minmax(0,1fr));gap:6px}.cs-call-contact,.cs-call-preview,.cs-call-outcome{grid-column:1;padding:12px}.cs-call-promise{grid-template-columns:minmax(0,1fr);gap:10px;padding:12px}.cs-call-allocation{grid-template-columns:repeat(2,minmax(0,1fr))}.cs-call-contact__row{flex-direction:row}.cs-call-contact__row button{width:auto;min-width:104px;min-height:40px}.cs-call-outcome__actions{display:flex;justify-content:stretch}.cs-call-outcome__actions button{width:100%;min-height:42px}.cs-call-history{padding:12px}}
:root[data-monbis-theme="dark"] .cs-call-promise{border-color:#334155;background:#131e2d}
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
/* Wider recap columns keep amounts and grouped headings readable; horizontal scroll preserves all metrics on narrow screens. */
#csCallSummary .cs-call-recap{width:1960px;min-width:1960px;table-layout:fixed}
#csCallSummary .cs-call-recap th,#csCallSummary .cs-call-recap td{padding:6px 8px}
#csCallSummary .cs-call-recap thead tr:first-child th{height:38px;white-space:normal;overflow-wrap:anywhere}
#csCallSummary .cs-call-recap thead tr:nth-child(2) th{top:38px;height:44px;white-space:normal;overflow-wrap:anywhere}
#csCallSummary .cs-call-recap th.mb-sticky-left,#csCallSummary .cs-call-recap td.mb-sticky-left{width:60px;min-width:60px}
#csCallSummary .cs-call-recap th.mb-sticky-left-2,#csCallSummary .cs-call-recap td.mb-sticky-left-2{left:60px;width:180px;min-width:180px}
#csCallSummary .cs-call-recap tbody tr.mb-total-row td{top:82px}
#csCallSummary .cs-call-recap td.cs-call-recap-name{white-space:normal}
.cs-call-recap-drill{display:grid;gap:3px;width:100%;padding:2px 0;border:0;background:transparent;color:inherit;font:inherit;font-weight:800;text-align:left;cursor:pointer}
.cs-call-recap-drill span{color:#1768c4;font-size:9px;font-weight:750}
.cs-call-recap-drill:hover span{text-decoration:underline}
.cs-call-recap-drill:focus-visible{outline:2px solid #1768c4;outline-offset:2px;border-radius:3px}
:root[data-monbis-theme="dark"] .cs-call-recap-drill span{color:#8fc2ff}
@media(max-width:640px){.cs-call-summary-strip{grid-template-columns:repeat(2,minmax(0,1fr))}#csCallSummary .cs-call-recap th,#csCallSummary .cs-call-recap td{padding:6px 7px}#csCallSummary .cs-call-recap thead th{font-size:9px}}
</style>

<script>
(() => {
  const API = './api/cs_call/';
  const KODE_API = './api/kode/';
  const DATE_API = './api/date/';
  const state = { page: 1, pages: 1, total: 0, rows: [], view: 'detail', current: null, offices: [], drillReturn: null, summaryTarget: false };
  let callEvidenceFile = null;
  let callEvidenceUrl = '';
  const el = id => document.getElementById(id);
  const canCreate = el('csCallPage').dataset.canCreate === '1';
  const canUpdate = el('csCallPage').dataset.canUpdate === '1';
  const esc = value => String(value ?? '').replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
  const money = value => 'Rp ' + new Intl.NumberFormat('id-ID',{maximumFractionDigits:0}).format(Number(value)||0);
  const nf = value => new Intl.NumberFormat('id-ID',{maximumFractionDigits:0}).format(Number(value)||0);
  const readNominal = value => Number(String(value??'').replace(/\D/g,''))||0;
  const remainingPromiseLimit = row => Math.max(0,Number(row?.remaining_interest)||0)+Math.max(0,Number(row?.remaining_principal)||0);
  function formatPromiseAmount(input){
    const caret=input.selectionStart??input.value.length,digitsBefore=input.value.slice(0,caret).replace(/\D/g,'').length;
    const digits=input.value.replace(/\D/g,'').replace(/^0+(?=\d)/,'');
    input.value=digits?nf(Number(digits)):'';
    let nextCaret=0,seen=0;while(nextCaret<input.value.length&&seen<digitsBefore){if(/\d/.test(input.value[nextCaret]))seen++;nextCaret++;}
    input.setSelectionRange(nextCaret,nextCaret);
  }
  const pct = value => new Intl.NumberFormat('id-ID',{minimumFractionDigits:2,maximumFractionDigits:2}).format(Number(value)||0) + '%';
  const actualMoney = value => value === null || value === undefined || value === '' ? '—' : money(value);
  const actualNumber = value => value === null || value === undefined || value === '' ? '—' : nf(value);
  const dateText = value => value ? new Date(`${value}T00:00:00`).toLocaleDateString('id-ID',{day:'2-digit',month:'short',year:'numeric'}) : '-';
  function setCallEvidence(file){
    const preview=el('csCallEvidencePreview'),hint=el('csCallEvidenceHint');
    if(callEvidenceUrl)URL.revokeObjectURL(callEvidenceUrl);
    callEvidenceUrl='';callEvidenceFile=null;preview.replaceChildren();preview.hidden=true;
    if(!file){hint.textContent='PNG, JPG, atau WebP · maksimal 3 MB.';el('csCallEvidenceFile').value='';syncWhatsAppActions();return;}
    const allowed=['image/png','image/jpeg','image/webp'];
    if(!allowed.includes(file.type)||file.size<=0||file.size>3*1024*1024){hint.textContent='Pilih gambar PNG, JPG, atau WebP maksimal 3 MB.';el('csCallEvidenceFile').value='';syncWhatsAppActions();return;}
    callEvidenceFile=file;callEvidenceUrl=URL.createObjectURL(file);preview.hidden=false;
    const image=document.createElement('img');image.src=callEvidenceUrl;image.alt='Pratinjau bukti percakapan';
    const name=document.createElement('span');name.textContent=`${file.name||'Screenshot clipboard'} · ${nf(Math.ceil(file.size/1024))} KB`;
    const remove=document.createElement('button');remove.type='button';remove.className='mb-icon-button mb-icon-button--quiet';remove.textContent='Hapus gambar';remove.addEventListener('click',()=>setCallEvidence(null));
    preview.append(image,name,remove);hint.textContent='Bukti siap disimpan bersama hasil percakapan.';el('csCallEvidenceFile').value='';syncWhatsAppActions();
  }
  function callEvidenceDataUrl(file){return new Promise((resolve,reject)=>{const reader=new FileReader();reader.onload=()=>resolve(String(reader.result||''));reader.onerror=()=>reject(new Error('Screenshot gagal dibaca.'));reader.readAsDataURL(file);});}
  const labels = {NO_CALL_JT:'No Call JT',NOT_DUE:'Belum jadwal',NC_BEFORE_DUE:'NC · JT belum lewat',NC_AFTER_DUE:'NC · JT lewat',NC_NO_DUE:'NC · JT belum tersedia',PTP_PENDING:'Janji bayar · menunggu',PTP_KEPT:'Promise Kept (janji dipenuhi)',PTP_BROKEN:'Broken Promise to Pay · belum bayar',PTP_BROKEN_PARTIAL:'Broken Promise to Pay · bayar sebagian',PAID:'Lunas'};
  const paymentLabels = {PAID_ON_TIME:'Sudah bayar sesuai tanggal angsuran',PAID_LATE:'Bayar lewat tanggal angsuran',PARTIAL:'Bayar, masih kurang',UNPAID:'Belum bayar'};
  const prospectLabels = {CANDIDATE:'Pinjaman closing lunas; tidak ada kredit aktif pada CIF',OTHER_CREDIT_ACTIVE:'Pinjaman closing lunas; CIF masih memiliki kredit aktif',LOAN_NOT_PAID:'Pinjaman closing masih berjalan',LOAN_BALANCE_UNKNOWN:'Saldo actual belum tersedia',CIF_MISSING:'Belum bisa dinilai · CIF tidak tersedia',CLOSING_NO_BALANCE:'Saldo closing nol'};
  const contactLabels = {CONTACTABLE:'Aktif dan dapat dihubungi',INACTIVE:'Nomor tidak aktif',WRONG:'Nomor salah',NO_PHONE:'Tidak memiliki nomor',UNREACHABLE:'Tidak dapat dihubungi'};
  async function post(type, payload={}, options={}) {
    const response = await fetch(API,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify({type,...payload}),signal:options.signal});
    const result = await response.json().catch(()=>({}));
    if(!response.ok || Number(result.status)>=400) throw new Error(result.message || 'Permintaan gagal.');
    return result.data;
  }
  function filters(){return {closing_date:el('csCallClosing').value,actual_date:el('csCallActual').value,kode_kantor:el('csCallOffice').value,kode_group1:el('csCallKankas').value,jt_week:el('csCallWeek').value,status:state.summaryTarget?'':el('csCallStatusFilter').value,summary_target:state.summaryTarget?'1':'0',search:el('csCallSearch').value.trim(),page:state.page,limit:25}}
  function detailRangeLabel(){
    const parts=String(el('csCallActual').value||'').split('-').map(Number);
    if(parts.length!==3||parts.some(value=>!value))return 'Target call sampai tiga hari setelah tanggal actual';
    const actual=new Date(parts[0],parts[1]-1,parts[2]),through=new Date(parts[0],parts[1]-1,parts[2]+3);
    const monthName=date=>date.toLocaleDateString('id-ID',{month:'short'});
    if(actual.getMonth()===through.getMonth())return `Target JT 1–${through.getDate()} ${monthName(actual)}`;
    return `Target JT 1–${new Date(parts[0],parts[1],0).getDate()} ${monthName(actual)} + 1–${through.getDate()} ${monthName(through)}`;
  }
  function summaryRangeLabel(){
    const parts=String(el('csCallActual').value||'').split('-').map(Number);
    if(parts.length!==3||parts.some(value=>!value))return 'Rekap satu bulan penuh';
    const date=new Date(parts[0],parts[1]-1,1),lastDay=new Date(parts[0],parts[1],0).getDate();
    return `Rekap JT 1–${lastDay} ${date.toLocaleDateString('id-ID',{month:'short'})}`;
  }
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
    toggle.addEventListener('click',event=>{event.stopPropagation();setOpen(panel.classList.contains('hidden'));});close?.addEventListener('click',()=>setOpen(false,true));apply?.addEventListener('click',()=>{state.drillReturn=null;state.page=1;refreshCurrentView();setOpen(false,true);});
    document.addEventListener('click',event=>{if(!panel.contains(event.target)&&!toggle.contains(event.target))setOpen(false);});document.addEventListener('keydown',event=>{if(event.key==='Escape'&&!panel.classList.contains('hidden')){event.preventDefault();setOpen(false,true);}});window.addEventListener('resize',position,{passive:true});window.addEventListener('scroll',position,{passive:true,capture:true});
  }
  function dueText(row){if(!row.monthly_due_date)return '-';const days=Number(row.days_to_due);let sub='';if(Number.isFinite(days)){if(days>0)sub=`${days} hari lagi`;else if(days<0){const months=Math.floor(Math.abs(days)/30);sub=`Lewat ${months?`${months} bulan`:`${Math.abs(days)} hari`}`;}else sub='Jatuh tempo hari ini';}return `<strong>${esc(dateText(row.monthly_due_date))}</strong><small class="cs-call-sub">${esc(sub)}</small>`}
  function savingsLabel(status){return ({SUFFICIENT:'Saldo cukup',INSUFFICIENT:'Saldo kurang',UNAVAILABLE:'Tabungan tidak terhubung'})[status]||'Saldo belum diketahui'}
  function savingsCell(row){const status=row.saldo_tabungan_status||'UNAVAILABLE',tone=status==='SUFFICIENT'?'is-sufficient':status==='INSUFFICIENT'?'is-insufficient':'',totung=Number(row.totung??(Number(row.tunggakan_pokok||0)+Number(row.tunggakan_bunga||0))),hasBalance=row.saldo_tabungan!==null&&row.saldo_tabungan!==undefined&&row.saldo_tabungan!=='',saldoAkhir=hasBalance?Number(row.saldo_tabungan):'',due=row.status_jatuh_tempo_angsuran||'Tanggal angsuran tidak tersedia';return `<div data-totung="${totung}" data-saldo-akhir="${saldoAkhir}"><span class="cs-call-savings-status ${tone}">${savingsLabel(status)}</span><small class="cs-call-sub">${esc(due)}</small></div>`}
  function statusCell(row){
    const paymentStatus=row.payment_status||'UNPAID';
    const followup=labels[row.followup_status]||row.followup_status||'Belum dicatat';
    const detail=row.followup_status==='PTP_BROKEN_PARTIAL'?`<small class="cs-call-sub">${money(row.paid_for_promise||0)} dari ${money(row.promise_amount||0)}</small>`:'';
    const prospect=row.prospect_cohort?'<span class="cs-call-prospect">Calon prospek · closing L/DP</span>':'';
    const contactLabels={INACTIVE:'Nomor tidak aktif',WRONG:'Nomor salah',NO_PHONE:'Tidak ada nomor',UNREACHABLE:'Tidak dapat dihubungi'};
    const contact=row.contact_status&&row.contact_status!=='CONTACTABLE'?`<small class="cs-call-sub">${esc(contactLabels[row.contact_status]||'Kontak tidak tersedia')}</small>`:'';
    const count=`<small class="cs-call-sub">Call bulan ini ${nf(row.call_count_month||0)}/${nf(row.call_limit_month||5)}</small>`;
    const reason=row.call_reason?`<small class="cs-call-sub">${esc(row.call_reason)}</small>`:'';
    return `${prospect}<span class="cs-call-status" data-status="${esc(paymentStatus)}">${esc(paymentLabels[paymentStatus]||paymentStatus)}</span><small class="cs-call-sub">Follow-up: ${esc(followup)}</small>${count}${contact}${reason}${detail}`;
  }
  function renderTable(){
    const head=el('csCallHead'),body=el('csCallBody');
    if(head)head.innerHTML='<tr><th>Debitur / Rekening</th><th>Alamat</th><th>Kankas / AO</th><th>Produk</th><th>JT Aktual</th><th>Baki Debet</th><th>Hari Menunggak</th><th>Tunggakan P / B</th><th>Kolek</th><th>Kebutuhan bayar</th><th>Status Tabungan</th><th>Bayar sejak closing</th><th>Komitmen terakhir</th><th>Status Pembayaran / Follow-up</th><th>Aksi</th></tr>';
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
      <td><button type="button" class="cs-call-action" data-open-call="${i}" title="${esc(r.call_reason||'Buka detail kontak')}">${r.can_call&&canCreate?'Call':canUpdate?'Kelola kontak':'Lihat detail'}</button></td>
    </tr>`).join('');
  }
  async function loadList(){
    setLoading(true);el('csCallBody').innerHTML='<tr><td colspan="15" class="cs-call-empty">Memuat rekening...</td></tr>';
    try{const data=await post('list',filters());state.rows=data.rows||[];state.total=Number(data.total)||0;state.pages=Number(data.total_pages)||1;renderTable();el('csCallPageInfo').textContent=`Hal ${state.page} / ${state.pages} · ${nf(state.total)} rekening`;el('csCallPrev').disabled=state.page<=1;el('csCallNext').disabled=state.page>=state.pages;}
    catch(error){state.rows=[];el('csCallBody').innerHTML=`<tr><td colspan="15" class="cs-call-empty">${esc(error.message)}</td></tr>`;el('csCallPageInfo').textContent='Data belum dapat dimuat';}
    finally{setLoading(false);}
  }
  async function loadSummary(){
    const summary=el('csCallSummary');summary.innerHTML='<div class="cs-call-recap-note">Memuat rekap...</div>';
    const controller=new AbortController(),timeout=window.setTimeout(()=>controller.abort(),20000);
    try{
      const data=await post('summary',{...filters(),status:''},{signal:controller.signal});
      const branches=data.rows||[];
      if(!branches.length){summary.innerHTML='<div class="cs-call-recap-note">Tidak ada rekening untuk pilihan filter ini.</div>';return;}
      const renderRow=(row,isTotal=false)=>{
        const targetOs=Number(row.target_os||0),calledOs=Number(row.called_os||0),paidBilledOs=Number(row.paid_billed_os||0);
        const callRate=targetOs>0?calledOs/targetOs*100:null;
        const paidRate=targetOs>0?paidBilledOs/targetOs*100:null;
        const broken=Number(row.ptp_broken||0)+Number(row.ptp_broken_partial||0);
        const branchName=isTotal?'TOTAL':`<button type="button" class="cs-call-recap-drill" data-open-branch="${esc(row.kode_kantor)}" aria-label="Lihat debitur target ${esc(row.nama_kantor)}">${esc(row.nama_kantor)}<span>Lihat debitur</span></button>`;
        return `<tr${isTotal?' class="mb-total-row"':''}><td class="mb-sticky-left">${isTotal?'TOTAL':esc(row.kode_kantor)}</td><td class="mb-sticky-left-2 cs-call-recap-name" style="--mb-sticky-1:60px">${branchName}</td>
          <td class="mb-num">${money(targetOs)}</td><td class="mb-num">${money(calledOs)}</td><td class="mb-noa">${callRate===null?'-':pct(callRate)}</td>
          <td class="mb-noa">${nf(row.nc_noa)}</td><td class="mb-num">${money(row.nc_os)}</td>
          <td class="mb-noa">${nf(row.ptp_noa)}</td><td class="mb-num">${money(row.ptp_os)}</td><td class="mb-num">${money(row.nominal_janji)}</td><td class="mb-noa">${nf(row.ptp_kept)}<small>menunggu ${nf(row.ptp_pending)}</small></td><td class="mb-noa">${nf(broken)}<small>bayar sebagian ${nf(row.ptp_broken_partial)}</small></td>
          <td class="mb-num" title="OS rekening yang sudah melunasi tunggakan pokok dan bunga pada data actual">${money(paidBilledOs)}<small>${nf(row.paid_billed_noa)} rekening</small></td><td class="mb-noa">${paidRate===null?'-':pct(paidRate)}</td><td class="mb-num">${money(row.paid_total)}<small>P: ${money(row.paid_pokok)} · B: ${money(row.paid_bunga)}</small></td></tr>`;
      };
      const totalRow=renderRow({...data.total,kode_kantor:'TOTAL',nama_kantor:'TOTAL'},true);
      const branchRows=branches.map(row=>renderRow(row)).join('');
      summary.innerHTML=`<div class="cs-call-recap-wrap"><table class="mb-table cs-call-recap" aria-label="Breakdown CS Call per kantor"><colgroup><col style="width:60px"><col style="width:180px"><col style="width:150px"><col style="width:150px"><col style="width:100px"><col style="width:80px"><col style="width:135px"><col style="width:80px"><col style="width:135px"><col style="width:145px"><col style="width:130px"><col style="width:150px"><col style="width:160px"><col style="width:115px"><col style="width:190px"></colgroup><thead><tr><th rowspan="2" class="mb-sticky-left">KODE</th><th rowspan="2" class="mb-sticky-left-2" style="--mb-sticky-1:60px;text-align:left">KANTOR</th><th colspan="3" class="mb-group">TARGET COLLECTION</th><th colspan="2" class="mb-group">NOT CONTACTED (NC)</th><th colspan="5" class="mb-group">PROMISE TO PAY (PTP)</th><th colspan="2" class="mb-group">TAGIHAN TERPENUHI</th><th class="mb-group">PEMBAYARAN SEJAK CLOSING</th></tr><tr><th>TARGET OS</th><th>OS DIHUBUNGI</th><th>% DIHUBUNGI</th><th>NOA</th><th>OS</th><th>NOA</th><th>OS</th><th>NOMINAL JANJI</th><th>PROMISE KEPT</th><th>BROKEN PROMISE TO PAY</th><th>OS TERPENUHI</th><th>% TARGET OS</th><th>TOTAL BAYAR</th></tr></thead><tbody>${totalRow}</tbody><tbody>${branchRows}</tbody></table></div><p class="cs-call-recap-note">Rekap memakai seluruh tanggal jatuh tempo pada bulan actual. Pilih nama kantor untuk melihat debitur yang dihitung dalam rekap bulan ini.</p>`;
      const total=data.total||{};
      summary.insertAdjacentHTML('afterbegin',`<div class="cs-call-summary-strip"><article><span>Rekening target</span><strong>${nf(total.target_noa)}</strong></article><article><span>Target OS actual</span><strong>${money(total.target_os)}</strong></article><article><span>Sudah dihubungi</span><strong>${nf(total.called_noa)}</strong><small>${money(total.called_os)} OS</small></article><article><span>Rekening PTP</span><strong>${nf(total.ptp_noa)}</strong><small>${money(total.nominal_janji)} komitmen</small></article><article><span>Tagihan terpenuhi</span><strong>${nf(total.paid_billed_noa)}</strong><small>${money(total.paid_billed_os)} OS</small></article></div>`);
    }
    catch(error){const message=error.name==='AbortError'?'Waktu muat rekap habis. Ubah filter atau buka ulang rekap untuk mencoba lagi.':error.message;summary.innerHTML=`<div class="cs-call-recap-note">Rekap tidak tersedia: ${esc(message)}</div>`;}
    finally{window.clearTimeout(timeout);}
  }
  function refreshCurrentView(){
    const subtitle=el('csCallToolbarSubtitle');
    if(subtitle)subtitle.textContent=state.view==='summary'?summaryRangeLabel():(state.summaryTarget?'Debitur target yang dihitung pada rekap bulan penuh':detailRangeLabel());
    if(state.view==='summary')loadSummary();else loadList();
  }
  async function openBranchDetails(code){
    const office=el('csCallOffice'),normalized=String(code||'').trim().padStart(3,'0');
    if(!office||!normalized)return;
    const previousOffice=office.value,previousKankas=el('csCallKankas').value;
    state.drillReturn={office:previousOffice,kankas:previousKankas,summaryTarget:state.summaryTarget};
    state.summaryTarget=true;
    const option=Array.from(office.options).find(item=>String(item.value).trim().padStart(3,'0')===normalized);
    office.value=option?.value||code;
    await loadDependentOptions();
    el('csCallKankas').value=String(previousOffice).trim().padStart(3,'0')===normalized?previousKankas:'';
    state.page=1;
    await toggleView();
  }
  async function toggleView(){
    if(state.view==='detail'&&state.drillReturn){
      const restore=state.drillReturn;state.drillReturn=null;state.summaryTarget=restore.summaryTarget;
      el('csCallOffice').value=restore.office;
      await loadDependentOptions();
      el('csCallKankas').value=restore.kankas;
    }else if(state.view==='detail')state.summaryTarget=false;
    state.view=state.view==='detail'?'summary':'detail';
    const isSummary=state.view==='summary';
    const summary=el('csCallSummary');
    const tableRegion=el('csCallTableWrap')?.closest('.mb-table-region');
    summary.hidden=!isSummary;
    if(tableRegion)tableRegion.hidden=isSummary;
    el('csCallPageInfo').parentElement.hidden=isSummary;
    const subtitle=el('csCallToolbarSubtitle');
    if(subtitle)subtitle.textContent=isSummary?summaryRangeLabel():(state.summaryTarget?'Debitur target yang dihitung pada rekap bulan penuh':detailRangeLabel());
    const button=el('csCallViewSwitch');
    button.title=isSummary?'Lihat daftar detail':'Lihat breakdown per kantor';
    button.setAttribute('aria-label',button.title);
    if(isSummary)loadSummary();else loadList();
  }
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
  function setCallModalTab(tab,focus=false){
    const history=tab==='history';
    const tabContact=el('csCallTabContact'),tabHistory=el('csCallTabHistory');
    const contactPanel=el('csCallContactPanel'),historyPanel=el('csCallHistoryPanel');
    tabContact.setAttribute('aria-selected',String(!history));tabContact.tabIndex=history?-1:0;
    tabHistory.setAttribute('aria-selected',String(history));tabHistory.tabIndex=history?0:-1;
    contactPanel.hidden=history;historyPanel.hidden=!history;
    if(focus)(history?tabHistory:tabContact).focus();
    if(history)loadCallHistory();
  }
  async function loadCallHistory(){
    const host=el('csCallHistoryList');
    if(!state.current||!host)return;
    host.innerHTML='<div class="cs-call-history__empty">Memuat riwayat kontak...</div>';
    const controller=new AbortController(),timeout=window.setTimeout(()=>controller.abort(),20000);
    try{
      const data=await post('history',{...filters(),no_rekening:state.current.no_rekening},{signal:controller.signal});
      const rows=data.rows||[];
      if(!rows.length){host.innerHTML='<div class="cs-call-history__empty">Belum ada percobaan kontak pada siklus closing ini.</div>';return;}
      host.innerHTML=rows.map(row=>{
        const outcome=row.outcome==='PTP'?'Janji bayar (PTP)':'Tidak tersambung (NC)';
        const promise=row.outcome==='PTP'?`<p>Janji ${esc(dateText(row.promise_date))} · ${money(row.promise_amount)} (bunga ${money(row.promise_interest)}, pokok ${money(row.promise_principal)}).</p>`:'';
        const note=row.note?`<p>${esc(row.note)}</p>`:'';
        const attempted=String(row.attempted_at||'').replace('T',' ').slice(0,16);
        const evidence=Number(row.has_evidence)===1?`<button type="button" class="cs-call-evidence-link" data-evidence-attempt="${Number(row.id)}">Lihat bukti percakapan</button><div class="cs-call-history__evidence" hidden></div>`:'<small class="cs-call-history__no-evidence">Tidak ada bukti tersimpan.</small>';
        return `<article class="cs-call-history__item"><header><span>${esc(outcome)}</span><time>${esc(attempted)}</time></header><p>Petugas ${esc(row.employee_id||'-')}</p>${promise}${note}${evidence}</article>`;
      }).join('');
    }catch(error){const message=error.name==='AbortError'?'Waktu muat riwayat habis. Klik tab Riwayat kontak untuk mencoba lagi.':error.message;host.innerHTML=`<div class="cs-call-history__empty">Riwayat belum dapat dimuat: ${esc(message)}</div>`;}
    finally{window.clearTimeout(timeout);}
  }
  async function toggleCallEvidence(button){
    const article=button.closest('.cs-call-history__item'),host=article?.querySelector('.cs-call-history__evidence');
    if(!host||!state.current)return;
    if(host.dataset.loaded==='1'){host.hidden=!host.hidden;button.textContent=host.hidden?'Lihat bukti percakapan':'Sembunyikan bukti';return;}
    button.disabled=true;button.textContent='Memuat bukti...';
    try{
      const evidence=await post('evidence',{...filters(),no_rekening:state.current.no_rekening,attempt_id:Number(button.dataset.evidenceAttempt)});
      const image=document.createElement('img');image.className='cs-call-history__image';image.alt='Screenshot bukti percakapan';image.src=`data:${evidence.mime_type};base64,${evidence.image_data}`;
      host.replaceChildren(image);host.dataset.loaded='1';host.hidden=false;button.textContent='Sembunyikan bukti';
    }catch(error){button.textContent='Bukti gagal dimuat';el('csCallModalMessage').textContent=error.message;}
    finally{button.disabled=false;}
  }
  function openCall(row){
    state.current=row;
    el('csCallModalAccount').textContent=`${row.nama_nasabah||'-'} - ${row.no_rekening}`;
    el('csCallPhone').value=row.no_telp||'';el('csCallPhone').readOnly=!canUpdate;el('csCallContactStatus').value=row.contact_status||'CONTACTABLE';el('csCallContactStatus').disabled=!canUpdate;el('csCallSavePhone').hidden=!canUpdate;el('csCallOutcomeForm').hidden=!canCreate||!row.can_call;
    const contactHints={INACTIVE:'Nomor ditandai tidak aktif; rekening tidak masuk target call.',WRONG:'Nomor ditandai salah; rekening tidak masuk target call.',NO_PHONE:'Debitur ditandai tidak memiliki nomor; rekening tidak masuk target call.',UNREACHABLE:'Nomor ditandai tidak dapat dihubungi; rekening tidak masuk target call.'};
    el('csCallPhoneHint').textContent=contactHints[row.contact_status]||(row.phone_source==='UPDATED'?'Menggunakan nomor yang diperbarui CS. Perubahan disimpan di telpon_nasabah.':row.no_telp?'Menggunakan nomor dari nominatif.hp; perubahan akan disimpan di telpon_nasabah.':'Nomor nominatif.hp kosong. Masukkan nomor aktif atau pilih status kontak.');
    const savingsFacts=[['Totung',money(row.totung)],['Status saldo tabungan',savingsLabel(row.saldo_tabungan_status)],['Status jatuh tempo angsuran',row.status_jatuh_tempo_angsuran||'Tanggal angsuran tidak tersedia']];
    el('csCallModalFacts').innerHTML=[['JT aktual',dateText(row.monthly_due_date)],['Produk',row.nama_produk_actual||'-'],['Baki debet actual',actualMoney(row.baki_debet_actual)],['Baki debet closing',actualMoney(row.baki_debet_closing)],['Calon prospek',row.prospect_cohort?'Ya · closing L/DP, JT bulan ini':'Tidak'],['Status kontak',contactLabels[row.contact_status]||contactLabels.CONTACTABLE],['Frekuensi call',`${nf(row.call_count_month||0)} dari ${nf(row.call_limit_month||5)} bulan ini`],['Status pinjaman closing',prospectLabels[row.prospect_status]||'Belum dinilai'],['Hari menunggak',actualNumber(row.hari_menunggak_actual)],['Tunggakan pokok',actualMoney(row.tunggakan_pokok_actual)],['Tunggakan bunga',actualMoney(row.tunggakan_bunga_actual)],...savingsFacts,['Kolektibilitas',row.kolektibilitas_actual||'-'],['Alamat',row.alamat_actual||'-'],['Kebutuhan bayar',money(row.kebutuhan_bayar)],['Pembayaran sejak closing',money(row.total_bayar)],['Pokok dibayar',money(row.pokok_bayar)],['Bunga dibayar',money(row.bunga_bayar)],['Tanggal angsuran terakhir',dateText(row.last_payment_date)],['Status pembayaran',paymentLabels[row.payment_status]||row.payment_status],['Status follow-up',labels[row.followup_status]||row.followup_status],['Alasan status call',row.call_reason||'-']].map(([label,value])=>`<div><span>${esc(label)}</span><strong>${esc(value)}</strong></div>`).join('');
    el('csCallPromiseDate').min=el('csCallActual').value;el('csCallPromiseDate').value=el('csCallActual').value;el('csCallPromiseDate').required=false;
    const promiseLimit=remainingPromiseLimit(row),promiseDefault=Math.floor(Math.min(Math.max(0,Number(row.sisa_kebutuhan)||0),promiseLimit));
    el('csCallPromiseAmount').value=promiseDefault?nf(promiseDefault):'';el('csCallPromiseAmount').required=false;
    el('csCallPromiseAmountHint').textContent=promiseDefault?`Terisi otomatis dari sisa kebutuhan ${money(promiseDefault)}. Sesuaikan jika nominal janji berbeda.`:'Belum ada sisa kebutuhan untuk dijadikan komitmen.';
    el('csCallOutcome').value='NC';el('csCallPromiseFields').hidden=true;el('csCallNote').value='';el('csCallModalMessage').textContent='';setCallEvidence(null);
    setCallModalTab('contact');updateAllocation();updateMessage();syncWhatsAppActions();el('csCallModal').showModal();
  }
  function syncCallModalFacts(){
    if(!state.current)return;
    const values={'Status kontak':contactLabels[state.current.contact_status]||contactLabels.CONTACTABLE,'Frekuensi call':`${nf(state.current.call_count_month||0)} dari ${nf(state.current.call_limit_month||5)} bulan ini`,'Alasan status call':state.current.call_reason||'-'};
    for(const fact of el('csCallModalFacts').children){const label=fact.querySelector('span')?.textContent;if(Object.prototype.hasOwnProperty.call(values,label))fact.querySelector('strong').textContent=values[label];}
  }
  async function refreshCurrentAccountRow(){
    const account=state.current?.no_rekening;if(!account)return;
    const data=await post('list',{...filters(),status:'',search:account,page:1,limit:100});
    const row=(data.rows||[]).find(item=>item.no_rekening===account);
    if(row)state.current=row;
    el('csCallContactStatus').value=state.current.contact_status||'CONTACTABLE';
    syncCallModalFacts();syncWhatsAppActions();
  }
  function updateMessage(){
    const row=state.current;if(!row)return;
    const amount=readNominal(el('csCallPromiseAmount').value);
    const promise=el('csCallOutcome').value==='PTP'&&amount>0?` Berdasarkan percakapan, Bapak/Ibu menyampaikan rencana pembayaran ${money(amount)} pada ${dateText(el('csCallPromiseDate').value)}.`:'';
    const greeting=`Halo Bapak/Ibu ${row.nama_nasabah||''}, kami dari PT BPR BKK JATENG Cabang Rembang.`;
    if(String(row.kolektibilitas_actual||'').trim().toUpperCase()==='KL'){
      const basis=row.before_due?'kewajiban angsuran bulan ini dan tunggakan':'tunggakan';
      el('csCallMessage').value=`${greeting} Kami menghubungi terkait pinjaman Bapak/Ibu yang perlu segera diselesaikan. Mohon melunasi ${basis} sebesar ${money(row.sisa_kebutuhan)}. Terima kasih.`;return;
    }
    if(row.last_outcome==='PTP'&&row.promise_date){el('csCallMessage').value=`${greeting} Kami mengingatkan rencana pembayaran ${money(row.promise_amount)} yang Bapak/Ibu sampaikan untuk tanggal ${dateText(row.promise_date)}. Saat ini pembayaran tersebut belum terpenuhi. Mohon konfirmasi rencana pembayarannya. Terima kasih.`;return;}
    el('csCallMessage').value=`${greeting} Kami mengingatkan angsuran yang jatuh tempo pada ${dateText(row.monthly_due_date)}. Kebutuhan pembayaran saat ini sebesar ${money(row.sisa_kebutuhan)}. Mohon konfirmasi rencana pembayarannya.${promise} Terima kasih.`;
  }
  function normalizedPhone(){const source=el('csCallPhone').value.trim();if(!/^\+?[0-9() .-]+$/.test(source))return '';const raw=source.replace(/\D/g,'');if(raw.length<8||raw.length>15)return '';const phone=raw.startsWith('0')?'62'+raw.slice(1):(raw.startsWith('8')?'62'+raw:raw);return phone;}
  function whatsAppUrl(){const phone=normalizedPhone();if(!phone){el('csCallPhoneHint').textContent='Nomor belum valid untuk WhatsApp.';return '';}return `https://wa.me/${phone}?text=${encodeURIComponent(el('csCallMessage').value)}`;}
  function syncWhatsAppActions(){
    const row=state.current,contactStatus=el('csCallContactStatus').value;
    const canOpen=!!row&&canCreate&&row.can_call===true&&row.contact_status==='CONTACTABLE'&&contactStatus==='CONTACTABLE'&&!!normalizedPhone();
    el('csCallOpenWhatsApp').disabled=!canOpen;
    el('csCallOutcomeForm').hidden=!canCreate||!row?.can_call||contactStatus!=='CONTACTABLE'||!normalizedPhone();
    const amount=readNominal(el('csCallPromiseAmount').value);
    const limit=remainingPromiseLimit(row);
    const promiseReady=el('csCallOutcome').value!=='PTP'||(!!el('csCallPromiseDate').value&&amount>0&&amount<=limit+0.01);
    el('csCallSaveOutcome').disabled=!canOpen||!callEvidenceFile||!promiseReady;
  }
  function updateAllocation(){
    const row=state.current;if(!row)return;
    const input=el('csCallPromiseAmount'),amount=readNominal(input.value);
    const interest=Math.max(0,Number(row.remaining_interest)||0),principal=Math.max(0,Number(row.remaining_principal)||0),limit=interest+principal;
    const isKl=String(row.kolektibilitas_actual||'').trim().toUpperCase()==='KL';
    input.dataset.max=String(limit);input.setCustomValidity(amount>limit+0.01?`Maksimal ${money(limit)}.`:'');
    const allocationNote=el('csCallPromiseAllocationNote'),allocation=allocationNote.parentElement;
    const firstAllocation=el(isKl?'csCallAllocationPrincipal':'csCallAllocationInterest');
    const secondAllocation=el(isKl?'csCallAllocationInterest':'csCallAllocationPrincipal');
    allocation.insertBefore(firstAllocation,allocationNote);allocation.insertBefore(secondAllocation,allocationNote);
    const overLimit=amount>limit+0.01;allocation.classList.toggle('is-invalid',overLimit);
    let allocatedInterest,allocatedPrincipal;
    if(isKl){allocatedPrincipal=Math.min(amount,principal);allocatedInterest=Math.min(Math.max(0,amount-allocatedPrincipal),interest);}
    else{allocatedInterest=Math.min(amount,interest);allocatedPrincipal=Math.min(Math.max(0,amount-allocatedInterest),principal);}
    el('csCallPromiseInterest').textContent=money(allocatedInterest);el('csCallPromisePrincipal').textContent=money(allocatedPrincipal);
    allocationNote.textContent=overLimit?`Maksimal ${money(limit)}; nominal janji tidak boleh melebihi sisa pokok dan bunga.`:`Kolek ${isKl?'KL':'L/DP'}: alokasi ${isKl?'pokok lalu bunga':'bunga lalu pokok'}. Nominal maksimal ${money(limit)}.`;
    updateMessage();syncWhatsAppActions();
  }
  async function savePhone(){
    if(!state.current)return;
    const button=el('csCallSavePhone');button.disabled=true;
    try{
      const account=state.current.no_rekening,phone=el('csCallPhone').value.trim(),contactStatus=el('csCallContactStatus').value;
      const phoneToSave=contactStatus==='CONTACTABLE'||phone!==(state.current.no_telp||'')?phone:'';
      await post('save_phone',{no_rekening:account,closing_date:el('csCallClosing').value,no_telp:phoneToSave,contact_status:contactStatus});
      await loadList();
      await refreshCurrentAccountRow();
      el('csCallPhone').value=state.current.no_telp||phone;
      el('csCallContactStatus').value=state.current.contact_status||contactStatus;
      el('csCallPhoneHint').textContent='Kontak tersimpan terpisah dari nominatif. Jika status nomor tidak dapat dihubungi, rekening tidak masuk target call.';
      syncWhatsAppActions();
    }catch(error){el('csCallPhoneHint').textContent=error.message;}
    finally{button.disabled=false;}
  }
  function openWhatsApp(){if(!state.current)return;updateMessage();const url=whatsAppUrl();if(url)window.open(url,'_blank','noopener,noreferrer');}
  async function saveOutcome(event){
    event.preventDefault();if(!state.current)return;
    if(!callEvidenceFile){el('csCallEvidenceHint').textContent='Tempel screenshot percakapan sebelum menyimpan.';el('csCallModalMessage').textContent='Bukti screenshot wajib dilampirkan.';return;}
    if(!el('csCallOutcomeForm').reportValidity())return;
    const button=el('csCallSaveOutcome');button.disabled=true;el('csCallModalMessage').textContent='Menyimpan hasil call dan bukti...';
    try{
      const evidenceData=await callEvidenceDataUrl(callEvidenceFile);
      const data=await post('save_outcome',{no_rekening:state.current.no_rekening,closing_date:el('csCallClosing').value,actual_date:el('csCallActual').value,outcome:el('csCallOutcome').value,promise_date:el('csCallPromiseDate').value,promise_amount:String(readNominal(el('csCallPromiseAmount').value)),note:el('csCallNote').value.trim(),evidence_data:evidenceData});
      if(data?.promise_amount){const isKl=String(state.current.kolektibilitas_actual||'').trim().toUpperCase()==='KL';el('csCallModalMessage').textContent=`Janji dan bukti tersimpan. Alokasi ${isKl?'pokok':'bunga'} ${money(isKl?data.promise_principal:data.promise_interest)}, lalu ${isKl?'bunga':'pokok'} ${money(isKl?data.promise_interest:data.promise_principal)}.`;}
      else{el('csCallModalMessage').textContent='Hasil percakapan dan bukti berhasil disimpan.';}
      setCallEvidence(null);await loadList();await refreshCurrentAccountRow();updateMessage();await loadCallHistory();
    }catch(error){el('csCallModalMessage').textContent=error.message;}
    finally{syncWhatsAppActions();}
  }
  async function init(){
    const callModal=el('csCallModal');
    if(callModal){if(callModal.open)callModal.close();document.body.append(callModal);}
    prepareToolbar();
    el('csCallViewSwitch').addEventListener('click',toggleView);el('csCallOffice').addEventListener('change',async()=>{state.drillReturn=null;await loadDependentOptions();state.page=1;refreshCurrentView();});
    ['csCallKankas','csCallWeek','csCallStatusFilter'].forEach(id=>el(id).addEventListener('change',()=>{state.drillReturn=null;state.page=1;refreshCurrentView();}));
    let searchTimer;el('csCallSearch').addEventListener('input',()=>{state.drillReturn=null;clearTimeout(searchTimer);searchTimer=setTimeout(()=>{state.page=1;refreshCurrentView();},250);});
    el('csCallPrev').addEventListener('click',()=>{if(state.page>1){state.page--;loadList();}});el('csCallNext').addEventListener('click',()=>{if(state.page<state.pages){state.page++;loadList();}});
    el('csCallBody').addEventListener('click',event=>{const button=event.target.closest('[data-open-call]');if(button&&!button.disabled)openCall(state.rows[Number(button.dataset.openCall)]);});
    el('csCallSummary').addEventListener('click',event=>{const button=event.target.closest('[data-open-branch]');if(button)openBranchDetails(button.dataset.openBranch);});
    el('csCallOutcome').addEventListener('change',()=>{const isPtp=el('csCallOutcome').value==='PTP';el('csCallPromiseFields').hidden=!isPtp;el('csCallPromiseDate').required=isPtp;el('csCallPromiseAmount').required=isPtp;updateAllocation();});el('csCallPromiseAmount').addEventListener('input',event=>{formatPromiseAmount(event.currentTarget);updateAllocation();});el('csCallPromiseDate').addEventListener('input',updateAllocation);el('csCallPhone').addEventListener('input',()=>{if(state.current&&el('csCallPhone').value.trim()&&el('csCallPhone').value.trim()!==(state.current.no_telp||''))el('csCallContactStatus').value='CONTACTABLE';syncWhatsAppActions();});
    el('csCallEvidenceChoose').addEventListener('click',()=>el('csCallEvidenceFile').click());el('csCallEvidenceFile').addEventListener('change',event=>setCallEvidence(event.target.files?.[0]||null));
    el('csCallModal').addEventListener('paste',event=>{if(!el('csCallModal').open)return;const imageItem=Array.from(event.clipboardData?.items||[]).find(item=>item.kind==='file'&&['image/png','image/jpeg','image/webp'].includes(item.type));const file=imageItem?.getAsFile();if(file){event.preventDefault();setCallEvidence(file);}});
    el('csCallHistoryList').addEventListener('click',event=>{const button=event.target.closest('[data-evidence-attempt]');if(button)toggleCallEvidence(button);});
    el('csCallSavePhone').addEventListener('click',savePhone);el('csCallOpenWhatsApp').addEventListener('click',openWhatsApp);el('csCallOutcomeForm').addEventListener('submit',saveOutcome);
    el('csCallContactStatus').addEventListener('change',syncWhatsAppActions);
    [[el('csCallTabContact'),'contact'],[el('csCallTabHistory'),'history']].forEach(([button,tab])=>{
      button.addEventListener('click',()=>setCallModalTab(tab));
      button.addEventListener('keydown',event=>{if(event.key==='ArrowLeft'||event.key==='ArrowRight'){event.preventDefault();setCallModalTab(tab==='contact'?'history':'contact',true);}});
    });
    try{const data=await fetch(DATE_API,{credentials:'same-origin'}).then(r=>r.json());el('csCallClosing').value=data.data?.last_closing||'';el('csCallActual').value=data.data?.last_created||'';}catch(_error){}
    await loadOffices();
    const subtitle=el('csCallToolbarSubtitle');if(subtitle)subtitle.textContent=detailRangeLabel();
    await loadList();
  }
  const closeCallModalOnPageTransition=()=>{const dialog=el('csCallModal');if(dialog?.open)dialog.close();};
  window.addEventListener('pagehide',closeCallModalOnPageTransition);
  window.addEventListener('pageshow',closeCallModalOnPageTransition);
  document.addEventListener('DOMContentLoaded',init,{once:true});
})();
</script>
