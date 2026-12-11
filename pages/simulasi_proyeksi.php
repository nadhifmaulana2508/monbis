<?php
require_once __DIR__ . '/../components/bootstrap.php';
mb_ui_assets('.');
$simulationPermissions = is_array($rbacInitialAccess['permissions'] ?? null) ? ($rbacInitialAccess['permissions']['page:simulasi_proyeksi'] ?? []) : [];
$canOpenSimulation = !empty($simulationPermissions['can_view']);
$formPermissions = is_array($rbacInitialAccess['permissions'] ?? null) ? ($rbacInitialAccess['permissions']['page:form_komitmen_proyeksi'] ?? []) : [];
$canOpenSimulationForm = !empty($formPermissions['can_view']);
$simulationFormUrl = rtrim((string)BASE_APP, '/') . '/form_komitmen_proyeksi';
$simulationPeriod = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m');
?>
<style>
  @font-face { font-family:'Geist Sans'; src:url('<?= htmlspecialchars(BASE_APP . '/assets/fonts/geist-sans-variable.woff2', ENT_QUOTES, 'UTF-8') ?>') format('woff2'); font-style:normal; font-weight:100 900; font-display:swap; }
  #simulasiProyeksi { --sp-border:#e3e8ef; --sp-muted:#657890; --sp-ink:#102f50; display:flex; flex-direction:column; gap:12px; width:100%; min-width:0; min-height:calc(100dvh - 64px); margin:0; padding:16px 18px 22px; color:#26364c; background:#f1f3f8; font-family:'Geist Sans',system-ui,'Segoe UI',Roboto,Arial,sans-serif; }
  #simulasiProyeksi * { box-sizing:border-box; }
  #simulasiProyeksi h1,#simulasiProyeksi p { margin:0; }
  #simulasiProyeksi .sp-card { min-width:0; border:1px solid var(--sp-border); border-radius:9px; background:#fff; }
  #simulasiProyeksi .sp-header { display:flex; align-items:center; justify-content:space-between; gap:16px; padding:14px 17px; }
  #simulasiProyeksi .sp-header h1 { color:var(--sp-ink); font-size:23px; font-weight:820; letter-spacing:-.02em; line-height:1.2; }
  #simulasiProyeksi .sp-header p { margin-top:4px; color:var(--sp-muted); font-size:12px; line-height:1.45; }
  #simulasiProyeksi .sp-button { display:inline-flex; min-height:38px; align-items:center; justify-content:center; gap:7px; border:1px solid #153b61; border-radius:6px; padding:0 13px; background:#153b61; color:#fff; font:inherit; font-size:11px; font-weight:800; text-decoration:none; white-space:nowrap; cursor:pointer; }
  #simulasiProyeksi .sp-button:hover { background:#0f2e4d; }
  #simulasiProyeksi .sp-button-secondary { border-color:#d4deea; background:#fff; color:#344b65; }
  #simulasiProyeksi .sp-button-secondary:hover { background:#f5f8fc; }
  #simulasiProyeksi .sp-filter { display:grid; grid-template-columns:minmax(115px,.8fr) minmax(140px,.8fr) minmax(160px,.9fr) minmax(190px,1.2fr) minmax(140px,.8fr) auto; align-items:end; gap:10px; padding:12px 14px; }
  #simulasiProyeksi .sp-field { display:grid; min-width:0; gap:5px; }
  #simulasiProyeksi .sp-field[hidden] { display:none; }
  #simulasiProyeksi .sp-field label { color:#4d6178; font-size:10px; font-weight:750; }
  #simulasiProyeksi .sp-field input,#simulasiProyeksi .sp-field select { width:100%; min-width:0; min-height:38px; border:1px solid #d5dfeb; border-radius:6px; padding:0 10px; background:#f8fafc; color:#24384f; font:inherit; font-size:12px; }
  #simulasiProyeksi .sp-filter-actions { display:flex; align-items:center; gap:7px; }
  #simulasiProyeksi .sp-link-button { display:inline-flex; min-height:38px; align-items:center; border:0; padding:0 5px; background:transparent; color:#315b82; font:inherit; font-size:11px; font-weight:700; text-decoration:underline; text-underline-offset:3px; cursor:pointer; }
  #simulasiProyeksi .sp-message { display:none; border:1px solid #bfdbfe; border-left:3px solid #2563eb; border-radius:6px; padding:9px 11px; background:#eff6ff; color:#1e3a5f; font-size:11px; line-height:1.45; }
  #simulasiProyeksi .sp-message.is-visible { display:block; }
  #simulasiProyeksi .sp-message.is-error { border-color:#fecaca; border-left-color:#dc2626; background:#fef2f2; color:#991b1b; }
  #simulasiProyeksi .sp-results { overflow:hidden; }
  #simulasiProyeksi .sp-results-head { display:flex; align-items:center; justify-content:space-between; gap:10px; min-height:42px; padding:9px 13px; border-bottom:1px solid #e7edf4; }
  #simulasiProyeksi .sp-results-head h2 { margin:0; color:#203a56; font-size:13px; font-weight:800; }
  #simulasiProyeksi .sp-results-head span,#simulasiProyeksi .sp-pagination-summary { color:var(--sp-muted); font-size:10px; }
  #simulasiProyeksi .sp-table-wrap { width:100%; max-height:min(72vh,720px); overflow:auto; overscroll-behavior:contain; scrollbar-width:thin; }
  #simulasiProyeksi table { width:100%; min-width:1120px; border-collapse:separate; border-spacing:0; color:#30445c; font-size:11px; }
  #simulasiProyeksi th,#simulasiProyeksi td { padding:9px 10px; border-bottom:1px solid #e8edf4; text-align:left; vertical-align:middle; }
  #simulasiProyeksi th { position:sticky; top:0; z-index:1; background:#f5f8fc; color:#4e6178; font-size:9px; font-weight:850; letter-spacing:.025em; text-transform:uppercase; white-space:nowrap; }
  #simulasiProyeksi tbody tr:hover td { background:#fafbfd; }
  #simulasiProyeksi td.sp-num { text-align:right; font-variant-numeric:tabular-nums; white-space:nowrap; }
  #simulasiProyeksi .sp-main-value { color:#1f3650; font-size:11px; font-weight:750; }
  #simulasiProyeksi td small { display:block; margin-top:3px; color:#718198; font-size:9px; line-height:1.35; }
  #simulasiProyeksi .sp-ratio-pair { display:flex; align-items:center; justify-content:flex-end; gap:6px; white-space:nowrap; font-variant-numeric:tabular-nums; }
  #simulasiProyeksi .sp-ratio-pair b { color:#1f3650; font-weight:700; }
  #simulasiProyeksi .sp-ratio-pair .sp-projection { font-weight:800; }
  #simulasiProyeksi .sp-ratio-pair .sp-projection.is-met { color:#168252; }
  #simulasiProyeksi .sp-ratio-pair .sp-projection.is-missed { color:#c62828; }
  #simulasiProyeksi .sp-ratio-pair .sp-projection.is-neutral { color:#64748b; }
  #simulasiProyeksi .sp-status,#simulasiProyeksi .sp-target { display:inline-flex; min-height:23px; align-items:center; justify-content:center; border-radius:5px; padding:3px 7px; font-size:9px; font-weight:800; white-space:nowrap; }
  #simulasiProyeksi .sp-status-draft { background:#e8edf3; color:#52657a; }
  #simulasiProyeksi .sp-status-submitted { background:#e7effa; color:#285b90; }
  #simulasiProyeksi .sp-status-diajukan,#simulasiProyeksi .sp-status-diajukan_pusat { background:#e7effa; color:#285b90; }
  #simulasiProyeksi .sp-status-direviu { background:#fff4d6; color:#875f0b; }
  #simulasiProyeksi .sp-status-disetujui { background:#e4f4e9; color:#177245; }
  #simulasiProyeksi .sp-status-perlu_revisi { background:#fff0ed; color:#b83a2e; }
  #simulasiProyeksi .sp-target-met { background:#e4f4eb; color:#167044; }
  #simulasiProyeksi .sp-target-partial { background:#fff2d5; color:#8a5b00; }
  #simulasiProyeksi .sp-target-missed { background:#fcebea; color:#b42318; }
  #simulasiProyeksi .sp-target-none { background:#edf1f5; color:#5b6c7e; }
  #simulasiProyeksi .sp-actions { display:flex; align-items:center; justify-content:flex-end; gap:5px; white-space:nowrap; }
  #simulasiProyeksi .sp-actions a { display:inline-flex; min-width:35px; min-height:31px; align-items:center; justify-content:center; border:1px solid #cad6e3; border-radius:5px; padding:0 9px; background:#fff; color:#25415e; font:inherit; font-size:10px; font-weight:750; text-decoration:none; cursor:pointer; }
  #simulasiProyeksi .sp-actions a.sp-icon-button { width:35px; min-width:35px; padding:0; }
  #simulasiProyeksi .sp-actions a:hover { border-color:#7e9bb8; background:#f5f8fc; }
  #simulasiProyeksi .sp-empty { padding:30px 12px; color:#667b91; text-align:center; }
  #simulasiProyeksi .sp-pagination { display:flex; align-items:center; justify-content:space-between; gap:8px; padding:9px 12px; }
  #simulasiProyeksi .sp-pagination-controls { display:flex; gap:6px; }
  #simulasiProyeksi .sp-pagination-controls .sp-button { min-height:31px; padding:0 10px; font-size:10px; }
  #simulasiProyeksi .sp-button:disabled { opacity:.55; cursor:not-allowed; }
  #simulasiProyeksi .sp-table-wrap:focus-visible,#simulasiProyeksi :is(a,button,input,select):focus-visible { outline:3px solid #93c5fd; outline-offset:2px; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #simulasiProyeksi { --sp-border:#334155; --sp-muted:#a7b4c5; --sp-ink:#e7edf5; color:#d5deea; background:#0b1220; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #simulasiProyeksi .sp-card { border-color:#334155; background:#111827; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #simulasiProyeksi .sp-header h1,:is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #simulasiProyeksi .sp-results-head h2 { color:#e7edf5; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #simulasiProyeksi .sp-field label { color:#cbd5e1; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #simulasiProyeksi .sp-field :is(input,select) { border-color:#475569; background:#0f172a; color:#e7edf5; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #simulasiProyeksi .sp-button-secondary,:is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #simulasiProyeksi .sp-actions :is(a,button) { border-color:#475569; background:#1e293b; color:#dbeafe; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #simulasiProyeksi .sp-link-button { color:#bfdbfe; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #simulasiProyeksi .sp-results-head { border-color:#334155; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #simulasiProyeksi th { border-color:#334155; background:#1e293b; color:#cbd5e1; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #simulasiProyeksi td { border-color:#334155; color:#d0d9e5; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #simulasiProyeksi tbody tr:hover td { background:#172033; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #simulasiProyeksi .sp-main-value,:is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #simulasiProyeksi .sp-ratio-pair b { color:#e7edf5; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #simulasiProyeksi .sp-ratio-pair .sp-projection.is-met { color:#4ade80; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #simulasiProyeksi .sp-ratio-pair .sp-projection.is-missed { color:#fb7185; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #simulasiProyeksi .sp-ratio-pair .sp-projection.is-neutral { color:#94a3b8; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #simulasiProyeksi .sp-status-draft { background:#334155; color:#e2e8f0; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #simulasiProyeksi .sp-status-submitted { background:#172b45; color:#bfdbfe; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #simulasiProyeksi .sp-status-diajukan,:is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #simulasiProyeksi .sp-status-diajukan_pusat { background:#172b45; color:#bfdbfe; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #simulasiProyeksi .sp-status-direviu { background:#422f09; color:#fde68a; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #simulasiProyeksi .sp-status-disetujui { background:#063c28; color:#86efac; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #simulasiProyeksi .sp-status-perlu_revisi { background:#451a1a; color:#fca5a5; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #simulasiProyeksi .sp-target-met { background:#052e16; color:#86efac; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #simulasiProyeksi .sp-target-partial { background:#422006; color:#fde68a; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #simulasiProyeksi .sp-target-missed { background:#450a0a; color:#fca5a5; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #simulasiProyeksi .sp-target-none { background:#334155; color:#cbd5e1; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #simulasiProyeksi .sp-message { border-color:#1e3a5f; border-left-color:#60a5fa; background:#172554; color:#dbeafe; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #simulasiProyeksi .sp-message.is-error { border-color:#7f1d1d; border-left-color:#f87171; background:#450a0a; color:#fecaca; }
  @media(max-width:900px) { #simulasiProyeksi .sp-filter { grid-template-columns:repeat(2,minmax(0,1fr)); } #simulasiProyeksi .sp-filter-actions { grid-column:1/-1; justify-content:flex-end; } }
  @media(max-width:600px) { #simulasiProyeksi { gap:9px; padding:9px 8px 16px; } #simulasiProyeksi .sp-header { align-items:flex-start; flex-direction:column; padding:12px; } #simulasiProyeksi .sp-header h1 { font-size:20px; } #simulasiProyeksi .sp-filter { grid-template-columns:1fr 1fr; gap:9px; padding:11px; } #simulasiProyeksi .sp-field input,#simulasiProyeksi .sp-field select { min-height:43px; font-size:14px; } #simulasiProyeksi .sp-filter-actions { grid-column:1/-1; } #simulasiProyeksi .sp-filter-actions .sp-button { flex:1; min-height:43px; } #simulasiProyeksi .sp-results-head { align-items:flex-start; flex-direction:column; } #simulasiProyeksi .sp-pagination { align-items:flex-start; flex-direction:column; } #simulasiProyeksi .sp-pagination-controls { width:100%; } #simulasiProyeksi .sp-pagination-controls .sp-button { flex:1; min-height:40px; } }
  @media(max-width:360px) { #simulasiProyeksi .sp-filter { grid-template-columns:1fr; } }
</style>

<main id="simulasiProyeksi" class="mb-report-page"
  data-can-open="<?= $canOpenSimulation ? '1' : '0' ?>"
  data-can-open-form="<?= $canOpenSimulationForm ? '1' : '0' ?>"
  data-form-url="<?= htmlspecialchars($simulationFormUrl, ENT_QUOTES, 'UTF-8') ?>">
  <header class="sp-card sp-header">
    <div><h1>Simulasi Proyeksi</h1><p>Skenario proyeksi RR &amp; NPL akhir bulan per cabang.</p></div>
    <?php if ($canOpenSimulationForm): ?>
      <a id="spNewSimulation" class="sp-button" href="<?= htmlspecialchars($simulationFormUrl . '?new_simulation=1', ENT_QUOTES, 'UTF-8') ?>"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>Simulasi baru</a>
    <?php endif; ?>
  </header>

  <form id="spFilter" class="sp-card sp-filter">
    <?php if ($canOpenSimulation): ?>
      <div class="sp-field"><label for="spActingAs">Mode uji</label><select id="spActingAs"><option value="cabang">Kepala Cabang</option><option value="korwil">Korwil</option><option value="pusat">Kantor Pusat</option></select></div>
      <div id="spActingKorwilField" class="sp-field" hidden><label for="spActingKorwil">Cakupan Korwil</label><select id="spActingKorwil"><option value="semarang">Semarang</option><option value="solo">Solo</option><option value="banyumas">Banyumas</option><option value="pekalongan">Pekalongan</option></select></div>
    <?php endif; ?>
    <div class="sp-field"><label for="spPeriod">Periode</label><input id="spPeriod" name="period" type="month" value="<?= htmlspecialchars($simulationPeriod, ENT_QUOTES, 'UTF-8') ?>" required></div>
    <div class="sp-field"><label for="spBranch">Cabang</label><select id="spBranch" name="kode_cabang"><option value="ALL">Semua cabang</option></select></div>
    <div class="sp-field"><label for="spStatus">Status</label><select id="spStatus" name="status"><option value="all">Semua status</option><option value="draft">Draft</option><option value="diajukan">Diajukan ke Korwil</option><option value="diajukan_pusat">Diajukan ke Pusat</option><option value="direviu">Review Pusat</option><option value="disetujui">Disetujui</option><option value="perlu_revisi">Perlu revisi</option></select></div>
    <div class="sp-filter-actions"><button class="sp-button" type="submit"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m21 3-7.5 18-3.5-7-7-3.5L21 3Z"/><path d="M10 14 21 3"/></svg>Tampilkan</button><button id="spReset" class="sp-link-button" type="reset">Reset</button></div>
  </form>

  <p id="spMessage" class="sp-message" role="status" aria-live="polite"></p>
  <section class="sp-card sp-results" aria-labelledby="spResultsTitle">
    <div class="sp-results-head"><h2 id="spResultsTitle">Riwayat status periode ini</h2><span id="spResultCount">Memuat status...</span></div>
    <div class="sp-table-wrap" tabindex="0" aria-label="Riwayat status simulasi, geser tabel ke samping untuk melihat kolom lainnya">
      <table>
        <thead><tr><th>Periode</th><th>Cabang</th><th>Skenario</th><th>Status</th><th>KYD EOM</th><th>RR M-1 → EOM</th><th>NPL M-1 → EOM</th><th>Target tercapai</th><th>Aktivitas</th><th>Aksi</th></tr></thead>
        <tbody id="spRows"><tr><td class="sp-empty" colspan="10">Memuat riwayat status...</td></tr></tbody>
      </table>
    </div>
    <nav id="spPagination" class="sp-pagination" aria-label="Halaman riwayat status simulasi" hidden>
      <span id="spPaginationSummary" class="sp-pagination-summary"></span>
      <div class="sp-pagination-controls"><button id="spPrevious" class="sp-button sp-button-secondary" type="button">Sebelumnya</button><button id="spNext" class="sp-button sp-button-secondary" type="button">Berikutnya</button></div>
    </nav>
  </section>
</main>

<script>
(() => {
  const root=document.getElementById('simulasiProyeksi');
  if(!root)return;
  const $=id=>document.getElementById(id),endpoint=`${window.BASE_APP||''}/api/komitmen/simulation-list`;
  const canOpen=root.dataset.canOpen==='1',canOpenForm=root.dataset.canOpenForm==='1',formUrl=root.dataset.formUrl;
  const roleContextKey='monbis.simulasiProyeksi.roleContext',roleSelect=$('spActingAs'),korwilSelect=$('spActingKorwil');
  const roleContext={actingAs:'cabang',actingKorwil:'semarang'};
  try{Object.assign(roleContext,JSON.parse(sessionStorage.getItem(roleContextKey)||'{}'));}catch(error){}
  if(!['cabang','korwil','pusat'].includes(roleContext.actingAs))roleContext.actingAs='cabang';
  if(!['semarang','solo','banyumas','pekalongan'].includes(roleContext.actingKorwil))roleContext.actingKorwil='semarang';
  if(roleSelect){roleSelect.value=roleContext.actingAs;if(korwilSelect)korwilSelect.value=roleContext.actingKorwil;}
  function saveRoleContext(){
    if(!roleSelect)return;
    roleContext.actingAs=roleSelect.value;
    roleContext.actingKorwil=korwilSelect?.value||'semarang';
    const field=$('spActingKorwilField');
    if(field)field.hidden=roleContext.actingAs!=='korwil';
    try{sessionStorage.setItem(roleContextKey,JSON.stringify(roleContext));}catch(error){}
  }
  const state={page:1,pages:1,total:0,pageSize:100,allowBranchSelection:true,branchesReady:false,busy:false};
  const numberFmt=new Intl.NumberFormat('id-ID',{maximumFractionDigits:0});
  const decimalFmt=new Intl.NumberFormat('id-ID',{minimumFractionDigits:2,maximumFractionDigits:2});
  function setMessage(value,isError=false){const box=$('spMessage');box.textContent=value;box.classList.toggle('is-visible',!!value);box.classList.toggle('is-error',isError);}
  function pct(value){return value==null||!Number.isFinite(Number(value))?'-':`${decimalFmt.format(Number(value)*100)}%`;}
  function compactMoney(value){if(value==null||!Number.isFinite(Number(value)))return '-';const n=Number(value),abs=Math.abs(n);if(abs>=1e12)return `Rp ${decimalFmt.format(n/1e12)} T`;if(abs>=1e9)return `Rp ${decimalFmt.format(n/1e9)} M`;if(abs>=1e6)return `Rp ${decimalFmt.format(n/1e6)} jt`;return `Rp ${numberFmt.format(n)}`;}
  function monthLabel(value){const date=String(value||'').slice(0,7);if(!/^\d{4}-\d{2}$/.test(date))return '-';return new Intl.DateTimeFormat('id-ID',{month:'long',year:'numeric'}).format(new Date(`${date}-01T00:00:00`));}
  function dateLabel(value){const match=String(value||'').match(/^(\d{4})-(\d{2})-(\d{2})/);if(!match)return '-';return new Intl.DateTimeFormat('id-ID',{day:'2-digit',month:'short',year:'numeric'}).format(new Date(`${match[1]}-${match[2]}-${match[3]}T00:00:00`));}
  function dateTimeLabel(value){const match=String(value||'').match(/^(\d{4}-\d{2}-\d{2})(?:[ T](\d{2}:\d{2}))?/);return match?`${dateLabel(match[1])}${match[2]?` · ${match[2]}`:''}`:'-';}
  function roleParams(params){if(!canOpen)return params;params.set('acting_as',roleContext.actingAs);params.set('acting_korwil',roleContext.actingKorwil);return params;}
  function addTextCell(row,value,className=''){const cell=document.createElement('td');if(className)cell.className=className;cell.textContent=value==null||value===''?'-':String(value);row.append(cell);return cell;}
  function addSmall(parent,value){if(!value)return;const small=document.createElement('small');small.textContent=value;parent.append(small);}
  function makeLink(text,href,label,className=''){const link=document.createElement('a');link.href=href;link.textContent=text;link.setAttribute('aria-label',label);link.title=label;if(className)link.className=className;return link;}
  function statusLabel(status){return ({draft:'Draft',diajukan:'Diajukan ke Korwil',diajukan_pusat:'Diajukan ke Pusat',direviu:'Review Pusat',disetujui:'Disetujui',perlu_revisi:'Perlu revisi'})[status]||status;}
  function scenarioUrl(row,copy=false){const params=new URLSearchParams({period:String(row.period_month||'').slice(0,7),branch:row.branch_code,basis:row.nominal_field||'saldo_bank'});if(canOpenForm){params.set('acting_as',copy?'cabang':roleContext.actingAs);params.set('acting_korwil',roleContext.actingKorwil);}params.set(copy?'copy_record_id':'record_id',String(row.id));return `${formUrl}?${params.toString()}`;}
  function newSimulationUrl(){const params=new URLSearchParams({new_simulation:'1',period:$('spPeriod').value});const branch=$('spBranch').value;if(branch&&branch!=='ALL')params.set('branch',branch);return `${formUrl}?${params.toString()}`;}
  function fillBranches(branches,allowSelection,selected){const select=$('spBranch'),previous=select.value;select.replaceChildren();if(allowSelection){const all=document.createElement('option');all.value='ALL';all.textContent='Semua cabang';select.append(all);}for(const branch of branches||[]){const option=document.createElement('option');option.value=String(branch.code).padStart(3,'0');option.textContent=`${option.value} · ${branch.name}`;select.append(option);}select.disabled=!allowSelection;if(allowSelection){select.value=[...select.options].some(option=>option.value===previous)?previous:'ALL';}else if(selected){select.value=String(selected);}}
  function renderRows(rows){const body=$('spRows');body.replaceChildren();if(!rows.length){const tr=document.createElement('tr'),td=document.createElement('td');td.className='sp-empty';td.colSpan=10;td.textContent='Belum ada riwayat status pada periode dan filter ini.';tr.append(td);body.append(tr);return;}
    for(const item of rows){const tr=document.createElement('tr');
      const period=addTextCell(tr,monthLabel(item.period_month));addSmall(period,`Closing ${dateLabel(item.position_date)} · ${item.nominal_field==='baki_debet'?'Baki Debet':'Saldo Bank'}`);
      const branch=addTextCell(tr,`${item.branch_code} · ${item.branch_name}`);branch.className='sp-main-value';
      const scenario=addTextCell(tr,item.scenario_name||'Komitmen bulanan');scenario.className='sp-main-value';addSmall(scenario,item.stage==='h3'?'H-3':'Input bulanan');
      const statusCell=document.createElement('td'),status=document.createElement('span');status.className=`sp-status sp-status-${item.status}`;status.textContent=statusLabel(item.status);statusCell.append(status);tr.append(statusCell);
      addTextCell(tr,compactMoney(item.projection_kyd),'sp-num');
      const rr=addTextCell(tr,'','sp-num'),rrPair=document.createElement('span');rr.textContent='';rrPair.className='sp-ratio-pair';const rrActual=document.createElement('b'),rrArrow=document.createElement('span'),rrProjected=document.createElement('span');rrActual.textContent=pct(item.actual_rr);rrArrow.textContent='→';rrProjected.className=`sp-projection ${item.rr_met===null?'is-neutral':item.rr_met?'is-met':'is-missed'}`;rrProjected.textContent=pct(item.projection_rr);rrPair.append(rrActual,rrArrow,rrProjected);rr.append(rrPair);
      const npl=addTextCell(tr,'','sp-num'),nplPair=document.createElement('span');npl.textContent='';nplPair.className='sp-ratio-pair';const nplActual=document.createElement('b'),nplArrow=document.createElement('span'),nplProjected=document.createElement('span');nplActual.textContent=pct(item.actual_npl);nplArrow.textContent='→';nplProjected.className=`sp-projection ${item.npl_met===null?'is-neutral':item.npl_met?'is-met':'is-missed'}`;nplProjected.textContent=pct(item.projection_npl);nplPair.append(nplActual,nplArrow,nplProjected);npl.append(nplPair);
      const targetCell=document.createElement('td'),target=document.createElement('span'),targetCount=item.target_count;target.className=`sp-target ${targetCount===null?'sp-target-none':targetCount===2?'sp-target-met':targetCount===1?'sp-target-partial':'sp-target-missed'}`;target.textContent=targetCount===null?'Target belum ada':targetCount===0?'Belum':`${targetCount} target`;targetCell.append(target);tr.append(targetCell);
      const updated=addTextCell(tr,dateTimeLabel(item.last_action_at||item.created_at));addSmall(updated,item.last_action_by||item.created_name||'');
      const actions=addTextCell(tr,'');actions.textContent='';actions.className='sp-actions';if(canOpenForm){actions.append(makeLink('Buka',scenarioUrl(item),`Buka komitmen ${item.scenario_name||item.id}`));if(item.status===item.current_status){const copy=makeLink('',scenarioUrl(item,true),`Salin komitmen ${item.scenario_name||item.id}`,'sp-icon-button');copy.innerHTML='<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3"/></svg>';actions.append(copy);}}
      body.append(tr);
    }
  }
  function renderPagination(data){const pagination=data.pagination||{},total=Number(pagination.total||0),page=Number(pagination.page||1),pages=Number(pagination.pages||1),start=total?(page-1)*Number(pagination.page_size||state.pageSize)+1:0,end=Math.min(total,page*Number(pagination.page_size||state.pageSize));state.page=page;state.pages=pages;state.total=total;state.pageSize=Number(pagination.page_size||state.pageSize);$('spResultCount').textContent=`${numberFmt.format(total)} status`;const nav=$('spPagination');nav.hidden=pages<=1;$('spPaginationSummary').textContent=`Menampilkan ${numberFmt.format(start)}–${numberFmt.format(end)} dari ${numberFmt.format(total)} status`;$('spPrevious').disabled=page<=1;$('spNext').disabled=page>=pages;}
  async function load(page=1){if(state.busy)return;state.busy=true;state.page=page;setMessage('');$('spResultCount').textContent='Memuat status...';$('spRows').innerHTML='<tr><td class="sp-empty" colspan="10">Memuat riwayat status...</td></tr>';
    const params=roleParams(new URLSearchParams({period:$('spPeriod').value,kode_cabang:$('spBranch').value||'ALL',status:$('spStatus').value,page:String(page),page_size:String(state.pageSize)}));
    try{const response=await (window.apiFetch?window.apiFetch(`${endpoint}?${params}`):fetch(`${endpoint}?${params}`,{credentials:'include'})),json=await response.json();if(!response.ok||json.status!==200)throw new Error(json.message||'Daftar simulasi gagal dimuat.');const data=json.data||{};state.allowBranchSelection=!!data.allow_branch_selection;fillBranches(data.branches,state.allowBranchSelection,data.selected_branch);if(!state.allowBranchSelection)params.set('kode_cabang',data.selected_branch||'');renderRows(data.rows||[]);renderPagination(data);}
    catch(error){$('spRows').innerHTML='<tr><td class="sp-empty" colspan="10">Riwayat status belum dapat dimuat.</td></tr>';$('spResultCount').textContent='Gagal memuat';$('spPagination').hidden=true;setMessage(error.message||'Daftar simulasi gagal dimuat.',true);}
    finally{state.busy=false;}
  }
  $('spFilter').addEventListener('submit',event=>{event.preventDefault();load(1);});
  $('spFilter').addEventListener('reset',()=>setTimeout(()=>{saveRoleContext();load(1);},0));
  $('spNewSimulation')?.addEventListener('click',event=>{event.preventDefault();location.assign(newSimulationUrl());});
  if(roleSelect){
    saveRoleContext();
    roleSelect.addEventListener('change',()=>{saveRoleContext();$('spBranch').value='ALL';load(1);});
    korwilSelect?.addEventListener('change',()=>{saveRoleContext();$('spBranch').value='ALL';load(1);});
  }
  $('spPrevious').addEventListener('click',()=>{if(state.page>1)load(state.page-1);});
  $('spNext').addEventListener('click',()=>{if(state.page<state.pages)load(state.page+1);});
  load(1);
})();
</script>
