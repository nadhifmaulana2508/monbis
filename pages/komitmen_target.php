<?php
require_once __DIR__ . '/../components/bootstrap.php';
mb_ui_assets('.');
$targetAccess = is_array($rbacInitialAccess['permissions'] ?? null) ? ($rbacInitialAccess['permissions']['page:komitmen_target'] ?? []) : [];
$canWriteTarget = !empty($targetAccess['can_create']) || !empty($targetAccess['can_update']);
$canUpdateTarget = !empty($targetAccess['can_update']);
$canDeleteTarget = !empty($targetAccess['can_delete']);
$targetPeriod = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string)($_GET['period'] ?? '')) ? (string)$_GET['period'] : date('Y-m');
?>
<style>
  @font-face {
    font-family:'Geist Sans';
    src:url('<?= htmlspecialchars(BASE_APP . '/assets/fonts/geist-sans-variable.woff2', ENT_QUOTES, 'UTF-8') ?>') format('woff2');
    font-style:normal;
    font-weight:100 900;
    font-display:swap;
  }
  #komitmenTarget { --kt-border:#e4e4e7; --kt-muted:#71717a; --kt-ink:#09090b; display:flex; flex-direction:column; gap:10px; width:100%; height:auto; min-width:0; min-height:calc(100dvh - 64px); margin:0; padding:10px; overflow:visible; color:#09090b; background:transparent; font-family:'Geist Sans',system-ui,'Segoe UI',Roboto,Arial,sans-serif; }
  #komitmenTarget * { box-sizing:border-box; }
  #komitmenTarget [hidden] { display:none !important; }
  #komitmenTarget .kt-card { min-width:0; overflow:hidden; border:1px solid var(--kt-border); border-radius:9px; background:#fff; }
  #komitmenTarget .kt-head { display:flex; flex:none; align-items:center; justify-content:space-between; gap:14px; min-height:88px; margin:0; padding:14px; }
  #komitmenTarget .kt-head-actions { display:flex; align-items:end; gap:10px; flex:none; }
  #komitmenTarget .kt-view-swap { display:inline-flex; align-items:center; justify-content:center; width:40px; height:39px; border:1px solid #d5dfeb; border-radius:7px; background:#fff; color:#0f2e4d; cursor:pointer; }
  #komitmenTarget .kt-view-swap svg { width:18px; height:18px; }
  #komitmenTarget .kt-view-swap.is-active { border-color:#2563eb; background:#2563eb; color:#fff; }
  #komitmenTarget .kt-title { display:flex; align-items:center; gap:9px; }
  #komitmenTarget .kt-title svg { flex:0 0 23px; color:#d49b12; }
  #komitmenTarget .kt-period { display:grid; gap:5px; width:min(220px,38vw); flex:none; }
  #komitmenTarget .kt-period label { color:#64748b; font-size:10px; font-weight:800; }
  #komitmenTarget .kt-period input { width:100%; min-height:39px; border:1px solid #d5dfeb; border-radius:7px; padding:0 10px; background:#f8fafc; color:#1e293b; font:inherit; font-size:12px; }
  #komitmenTarget h1,#komitmenTarget h2,#komitmenTarget p { margin:0; }
  #komitmenTarget h1 { color:var(--kt-ink); font-size:18px; font-weight:850; line-height:1.2; }
  #komitmenTarget h2 { color:var(--kt-ink); font-size:14px; font-weight:800; }
  #komitmenTarget .kt-subtitle,#komitmenTarget .kt-card-head p { margin-top:4px; color:var(--kt-muted); font-size:11px; line-height:1.45; }
  #komitmenTarget .kt-content-grid { display:grid; flex:none; grid-template-columns:minmax(290px,1fr) minmax(0,2fr); align-items:start; gap:12px; }
  #komitmenTarget .kt-side { display:grid; gap:12px; min-width:0; }
  #komitmenTarget .kt-card-head { padding:12px 14px 9px; }
  #komitmenTarget .kt-form { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px 10px; padding:14px; }
  #komitmenTarget .kt-field { display:grid; gap:5px; min-width:0; }
  #komitmenTarget .kt-field label { color:#4b5e74; font-size:10px; font-weight:800; }
  #komitmenTarget .kt-field input,#komitmenTarget .kt-field select { width:100%; min-width:0; min-height:39px; border:1px solid #d5dfeb; border-radius:7px; padding:0 10px; background:#f8fafc; color:#1e293b; font:inherit; font-size:12px; }
  #komitmenTarget .kt-field-wide,#komitmenTarget .kt-field:first-child { grid-column:1/-1; }
  #komitmenTarget .kt-actions { display:flex; align-items:end; justify-content:flex-end; gap:8px; grid-column:1/-1; }
  #komitmenTarget .kt-button { display:inline-flex; align-items:center; justify-content:center; min-height:39px; border:1px solid #0f2e4d; border-radius:7px; padding:0 15px; background:#0f2e4d; color:#fff; font:inherit; font-size:11px; font-weight:800; cursor:pointer; }
  #komitmenTarget .kt-button:disabled { opacity:.55; cursor:wait; }
  #komitmenTarget .kt-button-secondary { border-color:#d5dfeb; background:#fff; color:#334155; }
  #komitmenTarget .kt-button-danger { border-color:#fecaca; background:#fff; color:#b91c1c; }
  #komitmenTarget .kt-cycle-delete { min-height:31px; padding:0 9px; font-size:10px; }
  #komitmenTarget .kt-message { display:none; margin:0 14px 12px; border:1px solid #bfdbfe; border-left:3px solid #2563eb; border-radius:6px; padding:9px 11px; background:#eff6ff; color:#1e3a5f; font-size:11px; line-height:1.45; }
  #komitmenTarget .kt-message.is-visible { display:block; }
  #komitmenTarget .kt-message.is-error { border-color:#fecaca; border-left-color:#dc2626; background:#fef2f2; color:#991b1b; }
  #komitmenTarget .kt-table-wrap { width:100%; overflow:auto; }
  #komitmenTarget table { width:100%; min-width:0; table-layout:fixed; border-collapse:collapse; font-size:11px; }
  #komitmenTarget th,#komitmenTarget td { padding:9px 10px; border-top:1px solid #e8edf4; text-align:left; vertical-align:middle; overflow-wrap:anywhere; }
  #komitmenTarget th { background:#f5f8fc; color:#53647b; font-size:10px; font-weight:800; white-space:nowrap; }
  #komitmenTarget td.kt-number { text-align:right; font-variant-numeric:tabular-nums; white-space:nowrap; }
  #komitmenTarget .kt-targets-table th:nth-child(1) { width:16%; }
  #komitmenTarget .kt-targets-table th:nth-child(2) { width:14%; }
  #komitmenTarget .kt-targets-table th:nth-child(3),#komitmenTarget .kt-targets-table th:nth-child(4) { width:9%; }
  #komitmenTarget .kt-targets-table th:nth-child(5) { width:17%; }
  #komitmenTarget .kt-targets-table th:nth-child(6) { width:18%; }
  #komitmenTarget .kt-targets-table th:nth-child(7) { width:17%; }
  #komitmenTarget .kt-targets-table td:first-child { white-space:nowrap; }
  #komitmenTarget .kt-targets-table th:last-child,#komitmenTarget .kt-targets-table td:last-child { text-align:right; white-space:nowrap; }
  #komitmenTarget .kt-history-table th:nth-child(1) { width:15%; white-space:nowrap; }
  #komitmenTarget .kt-history-table th:nth-child(2) { width:9%; }
  #komitmenTarget .kt-history-table th:nth-child(3) { width:10%; }
  #komitmenTarget .kt-history-table th:nth-child(4),#komitmenTarget .kt-history-table th:nth-child(5) { width:7%; }
  #komitmenTarget .kt-history-table th:nth-child(6) { width:13%; }
  #komitmenTarget .kt-history-table th:nth-child(7) { width:14%; }
  #komitmenTarget .kt-history-table th:nth-child(8) { width:14%; }
  #komitmenTarget .kt-history-table th:nth-child(9) { width:11%; text-align:right; }
  #komitmenTarget .kt-row-actions { text-align:right; white-space:nowrap; }
  #komitmenTarget .kt-row-actions .kt-button { min-width:42px; min-height:30px; margin-left:4px; padding:0 6px; font-size:10px; white-space:nowrap; }
  #komitmenTarget .kt-history-disclosure { border-top:1px solid #e8edf4; }
  #komitmenTarget .kt-history-disclosure summary { display:flex; align-items:center; justify-content:space-between; gap:10px; padding:10px 14px; color:#1e293b; cursor:pointer; list-style:none; }
  #komitmenTarget .kt-history-disclosure summary::-webkit-details-marker { display:none; }
  #komitmenTarget .kt-history-title { font-size:11px; font-weight:800; }
  #komitmenTarget .kt-history-action { color:var(--kt-muted); font-size:10px; font-weight:750; white-space:nowrap; }
  #komitmenTarget .kt-history-open { display:none; }
  #komitmenTarget .kt-history-disclosure[open] .kt-history-closed { display:none; }
  #komitmenTarget .kt-history-disclosure[open] .kt-history-open { display:inline; }
  #komitmenTarget .kt-history-note { padding:0 14px 9px; color:var(--kt-muted); font-size:10px; line-height:1.45; }
  #komitmenTarget .kt-history-disclosure[open] summary { border-bottom:1px solid #e8edf4; }
  #komitmenTarget .kt-cycle-head { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; padding:12px 14px 9px; }
  #komitmenTarget .kt-cycle-head p { margin-top:4px; color:var(--kt-muted); font-size:11px; line-height:1.45; }
  #komitmenTarget .kt-cycle-badge { flex:none; border:1px solid #cbd5e1; border-radius:999px; padding:5px 9px; color:#475569; background:#f8fafc; font-size:10px; font-weight:800; }
  #komitmenTarget .kt-cycle-badge.is-open { border-color:#bbf7d0; color:#15803d; background:#f0fdf4; }
  #komitmenTarget .kt-cycle-form { display:grid; grid-template-columns:minmax(0,1fr) auto; align-items:end; gap:10px; padding:0 14px 12px; }
  #komitmenTarget .kt-cycle-list { display:grid; }
  #komitmenTarget .kt-cycle-row { display:grid; grid-template-columns:minmax(0,1fr) auto; align-items:center; gap:12px; padding:10px 14px; border-top:1px solid #e8edf4; }
  #komitmenTarget .kt-cycle-row.has-action { grid-template-columns:minmax(0,1fr) auto auto; }
  #komitmenTarget .kt-cycle-name { color:#24384f; font-size:11px; font-weight:800; }
  #komitmenTarget .kt-cycle-meta { margin-top:3px; color:var(--kt-muted); font-size:10px; line-height:1.4; }
  #komitmenTarget .kt-cycle-status { color:#64748b; font-size:10px; font-weight:800; }
  #komitmenTarget .kt-cycle-status.is-open { color:#15803d; }
  #komitmenTarget .kt-cycle-empty { padding:14px; border-top:1px solid #e8edf4; color:var(--kt-muted); font-size:11px; }
  #komitmenTarget .kt-branch-access { display:grid; gap:9px; padding:12px 14px; border-top:1px solid #e8edf4; background:#fbfcfe; }
  #komitmenTarget .kt-branch-access-title { color:var(--kt-ink); font-size:11px; font-weight:800; }
  #komitmenTarget .kt-branch-form { display:grid; grid-template-columns:minmax(0,1fr) auto; gap:8px; }
  #komitmenTarget .kt-branch-form select { min-width:0; min-height:37px; border:1px solid #d5dfeb; border-radius:7px; padding:0 9px; background:#fff; color:#1e293b; font:inherit; font-size:11px; }
  #komitmenTarget .kt-branch-open-list { display:grid; gap:6px; }
  #komitmenTarget .kt-branch-open-row { display:flex; align-items:center; justify-content:space-between; gap:10px; color:var(--kt-muted); font-size:10px; }
  #komitmenTarget .kt-branch-count { color:var(--kt-muted); font-size:10px; }
  #komitmenTarget .kt-empty { padding:18px 12px; color:var(--kt-muted); text-align:center; }
  #komitmenTarget .kt-note { padding:0 14px 13px; color:var(--kt-muted); font-size:10px; line-height:1.5; }
  #komitmenTarget :is(button,input,select,summary):focus-visible { outline:3px solid #93c5fd; outline-offset:2px; }
  @media(max-width:900px) { #komitmenTarget .kt-content-grid { grid-template-columns:1fr; } }
  @media(max-width:540px) { #komitmenTarget { padding:8px 6px calc(88px + env(safe-area-inset-bottom)); } #komitmenTarget .kt-head { min-height:0; align-items:flex-start; flex-direction:column; } #komitmenTarget .kt-head-actions { width:100%; justify-content:space-between; align-items:center; } #komitmenTarget .kt-period { width:min(220px,calc(100% - 52px)); } #komitmenTarget .kt-form { grid-template-columns:1fr 1fr; gap:10px; padding:11px; } #komitmenTarget .kt-field-wide,#komitmenTarget .kt-field:first-child,#komitmenTarget .kt-actions { grid-column:1/-1; } #komitmenTarget .kt-field input,#komitmenTarget .kt-field select,#komitmenTarget .kt-period input { min-height:43px; } #komitmenTarget .kt-actions { justify-content:stretch; } #komitmenTarget .kt-actions .kt-button { flex:1; min-height:43px; } #komitmenTarget .kt-cycle-form { grid-template-columns:1fr; } #komitmenTarget .kt-cycle-form .kt-button { width:100%; min-height:43px; } #komitmenTarget .kt-cycle-row.has-action { grid-template-columns:minmax(0,1fr) auto; } #komitmenTarget .kt-cycle-row.has-action .kt-button { grid-column:1/-1; width:100%; min-height:41px; } #komitmenTarget .kt-cycle-row .kt-cycle-meta { max-width:100%; } #komitmenTarget .kt-branch-form { grid-template-columns:1fr; } #komitmenTarget .kt-branch-form .kt-button { min-height:41px; } #komitmenTarget .kt-branch-open-row { align-items:flex-start; } }
  @media(max-width:540px) {
    #komitmenTarget .kt-table-wrap { max-width:100%; overflow-x:auto; overflow-y:hidden; -webkit-overflow-scrolling:touch; }
    #komitmenTarget .kt-targets-table { width:820px; min-width:820px; table-layout:fixed; }
    #komitmenTarget .kt-history-table { width:1120px; min-width:1120px; table-layout:fixed; }
  }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenTarget { --kt-border:#334155; --kt-muted:#a7b4c5; --kt-ink:#f8fafc; color:#d5deea; background:#0b1220; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenTarget .kt-card { border-color:#334155; background:#111827; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenTarget h1,:is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenTarget h2 { color:#e7edf5; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenTarget .kt-field label { color:#cbd5e1; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenTarget .kt-field input,:is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenTarget .kt-field select,:is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenTarget .kt-period input { border-color:#475569; background:#0f172a; color:#e7edf5; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenTarget .kt-period label { color:#cbd5e1; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenTarget th { border-color:#334155; background:#1e293b; color:#cbd5e1; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenTarget td { border-color:#334155; color:#d0d9e5; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenTarget .kt-history-disclosure { border-color:#334155; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenTarget .kt-history-disclosure summary { color:#e7edf5; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenTarget .kt-history-disclosure[open] summary { border-color:#334155; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenTarget .kt-cycle-name { color:#e7edf5; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenTarget .kt-cycle-row,:is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenTarget .kt-cycle-empty { border-color:#334155; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenTarget .kt-cycle-badge { border-color:#475569; color:#cbd5e1; background:#1e293b; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenTarget .kt-cycle-badge.is-open { border-color:#166534; color:#86efac; background:#052e16; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenTarget .kt-cycle-status.is-open { color:#86efac; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenTarget .kt-view-swap { border-color:#475569; background:#1e293b; color:#dbeafe; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenTarget .kt-view-swap.is-active { border-color:#2563eb; background:#2563eb; color:#fff; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenTarget .kt-branch-access { border-color:#334155; background:#0f172a; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenTarget .kt-branch-form select { border-color:#475569; background:#111827; color:#e7edf5; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenTarget .kt-button-secondary,:is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenTarget .kt-button-danger { border-color:#475569; background:#1e293b; color:#dbeafe; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenTarget .kt-cycle-delete { border-color:#7f1d1d; color:#fecaca; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenTarget .kt-message { border-color:#1e3a5f; border-left-color:#60a5fa; background:#172554; color:#dbeafe; }
  :is(.mb-theme-dark,:root[data-monbis-theme="dark"]) #komitmenTarget .kt-message.is-error { border-color:#7f1d1d; border-left-color:#f87171; background:#450a0a; color:#fecaca; }
</style>

<div id="komitmenTarget" class="mb-report-page">
  <header class="kt-card kt-head">
    <div><h1 class="kt-title"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><circle cx="12" cy="12" r="5"></circle><circle cx="12" cy="12" r="1"></circle></svg>Target RR &amp; NPL</h1><p class="kt-subtitle">Atur target bulanan dan buka atau tutup input komitmen.</p></div>
    <div class="kt-head-actions">
      <?php if ($canUpdateTarget): ?><button id="ktViewSwap" class="kt-view-swap" type="button" aria-label="Kelola akses input bulanan" title="Kelola akses input bulanan" aria-pressed="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 3l4 4-4 4"></path><path d="M20 7H4"></path><path d="M8 21l-4-4 4-4"></path><path d="M4 17h16"></path></svg></button><?php endif; ?>
      <div class="kt-period"><label for="ktPeriod">Periode</label><input id="ktPeriod" type="month" required value="<?= htmlspecialchars($targetPeriod, ENT_QUOTES, 'UTF-8') ?>"></div>
    </div>
  </header>

  <div id="ktTargetView" class="kt-content-grid">
  <section class="kt-card" aria-labelledby="ktFormTitle">
    <div class="kt-card-head"><h2 id="ktFormTitle">Tetapkan target periode</h2><p>Nilai target berlaku untuk seluruh input komitmen pada bulan ini.</p></div>
    <?php if ($canWriteTarget): ?>
      <form id="ktForm" class="kt-form">
        <div class="kt-field"><label for="ktScope">Berlaku untuk</label><select id="ktScope"><option value="ALL">Semua cabang (umum)</option></select></div>
        <div class="kt-field"><label for="ktTargetRr">Target RR minimal (%)</label><input id="ktTargetRr" type="number" min="0" max="100" step="0.01" value="74.00" required></div>
        <div class="kt-field"><label for="ktTargetNpl">Target NPL maksimal (%)</label><input id="ktTargetNpl" type="number" min="0" max="100" step="0.01" value="15.00" required></div>
        <div class="kt-field"><label for="ktBufferRr">Buffer RR (pp)</label><input id="ktBufferRr" type="number" min="0" max="100" step="0.01" value="0.15" required></div>
        <div class="kt-field"><label for="ktBufferNpl">Buffer NPL (pp)</label><input id="ktBufferNpl" type="number" min="0" max="100" step="0.01" value="0.10" required></div>
        <div class="kt-field kt-field-wide"><label for="ktBasisNote">Dasar penetapan</label><input id="ktBasisNote" type="text" maxlength="255" placeholder="Mis. Keputusan Direksi No. ..."></div>
        <div class="kt-actions"><button id="ktCancelEdit" class="kt-button kt-button-secondary" type="button" hidden>Batal ubah</button><button id="ktSave" class="kt-button" type="submit">Simpan target</button></div>
      </form>
    <?php else: ?>
      <p class="kt-note">Akses Anda hanya untuk melihat target. Hak pengelolaan diatur melalui RBAC.</p>
    <?php endif; ?>
    <div id="ktMessage" class="kt-message" role="status" aria-live="polite"></div>
    <p class="kt-note">Buffer adalah cadangan pengaman. Target efektif strategi dihitung sampai RR ≥ target + buffer dan NPL ≤ target − buffer.</p>
  </section>

  <div class="kt-side">
  <section class="kt-card" aria-labelledby="ktCurrentTitle">
    <div class="kt-card-head"><h2 id="ktCurrentTitle">Target periode terpilih</h2><p>Target cabang khusus menimpa nilai umum.</p></div>
    <div class="kt-table-wrap"><table class="kt-targets-table"><thead><tr><th>Periode</th><th>Berlaku</th><th>RR min</th><th>NPL maks</th><th>Buffer RR / NPL</th><th>Dasar penetapan</th><th>Aksi</th></tr></thead><tbody id="ktTargets"><tr><td class="kt-empty" colspan="7">Memuat target...</td></tr></tbody></table></div>
    <details class="kt-history-disclosure">
      <summary aria-controls="ktHistoryPanel"><span id="ktHistoryTitle" class="kt-history-title">Perubahan terakhir</span><span class="kt-history-action"><span class="kt-history-closed">Lihat riwayat</span><span class="kt-history-open">Sembunyikan</span></span></summary>
      <div id="ktHistoryPanel">
        <p class="kt-history-note">Satu catatan terbaru per cakupan.</p>
    <div class="kt-table-wrap"><table class="kt-history-table"><thead><tr><th>Waktu</th><th>Perubahan</th><th>Berlaku</th><th>RR min</th><th>NPL maks</th><th>Buffer RR / NPL</th><th>Dasar penetapan</th><th>Pengguna</th><?php if ($canDeleteTarget): ?><th>Aksi</th><?php endif; ?></tr></thead><tbody id="ktHistory"><tr><td class="kt-empty" colspan="<?= $canDeleteTarget ? '9' : '8' ?>">Memuat riwayat...</td></tr></tbody></table></div>
      </div>
    </details>
  </section>
  </div>
  </div>

  <div id="ktCycleView" class="kt-side" hidden>
    <section id="monthly-input" class="kt-card" aria-labelledby="ktCycleTitle">
      <div class="kt-cycle-head"><div><h2 id="ktCycleTitle">Akses input komitmen bulanan</h2><p id="ktCycleContext">Buka atau tutup input untuk semua cabang.</p></div><span id="ktCycleBadge" class="kt-cycle-badge">Memuat…</span></div>
      <?php if ($canUpdateTarget): ?>
        <form id="ktCycleForm" class="kt-cycle-form">
          <p id="ktCyclePeriod" class="kt-cycle-meta"></p>
          <button id="ktCycleOpen" class="kt-button" type="submit">Buka input bulanan</button>
        </form>
      <?php endif; ?>
      <div id="ktCycleMessage" class="kt-message" role="status" aria-live="polite"></div>
      <div id="ktCycles" class="kt-cycle-list"><p class="kt-cycle-empty">Memuat status input…</p></div>
    </section>
  </div>
</div>

<script>
(() => {
  const $ = id => document.getElementById(id);
  const api = (window.BASE_APP || '') + '/api/komitmen';
  const canWrite = <?= $canWriteTarget ? 'true' : 'false' ?>;
  const canUpdate = <?= $canUpdateTarget ? 'true' : 'false' ?>;
  const canDelete = <?= $canDeleteTarget ? 'true' : 'false' ?>;
  const historyColumnCount = canDelete ? 9 : 8;
  const state = { branches: [], targets: [], history: [], cycles: [], editing: false, busy: false, view: 'target' };
  const text = (tag, value, className) => { const node = document.createElement(tag); node.textContent = value == null || value === '' ? '—' : String(value); if (className) node.className = className; return node; };
  const periodLabel = value => { const match = /^(\d{4})-(\d{2})$/.exec(String(value || '')); return match ? new Date(Number(match[1]), Number(match[2]) - 1, 1).toLocaleDateString('id-ID', { month:'long', year:'numeric' }) : value; };
  const pct = value => Number(value).toLocaleString('id-ID', { minimumFractionDigits:2, maximumFractionDigits:2 }) + '%';
  const buffer = item => Number(item.buffer_rr).toLocaleString('id-ID', { minimumFractionDigits:2, maximumFractionDigits:2 }) + ' / ' + Number(item.buffer_npl).toLocaleString('id-ID', { minimumFractionDigits:2, maximumFractionDigits:2 }) + ' pp';
  function showMessage(message, error = false) { const box = $('ktMessage'); box.textContent = message; box.classList.add('is-visible'); box.classList.toggle('is-error', error); }
  function showCycleMessage(message, error = false) { const box = $('ktCycleMessage'); box.textContent = message; box.classList.add('is-visible'); box.classList.toggle('is-error', error); }
  async function request(action, method = 'GET', body = null) {
    const options = { method, headers: { 'Content-Type': 'application/json' } };
    if (body) options.body = JSON.stringify(body);
    const response = await (window.apiFetch ? window.apiFetch(api + '/' + action + (method === 'GET' ? '?period=' + encodeURIComponent($('ktPeriod').value) : ''), options) : fetch(api + '/' + action + (method === 'GET' ? '?period=' + encodeURIComponent($('ktPeriod').value) : ''), { credentials:'include', ...options }));
    let json;
    try { json = await response.json(); }
    catch { throw new Error('Server gagal mengirim data target dalam format yang benar. Coba muat ulang; jika berulang, cek error PHP.'); }
    if (!response.ok || json.status !== 200) throw new Error(json.message || 'Permintaan gagal.');
    return json.data;
  }
  function renderTargets() {
    const body = $('ktTargets'); body.replaceChildren();
    if (!state.targets.length) { const row = document.createElement('tr'); const cell = text('td', 'Belum ada target untuk periode ini.'); cell.colSpan = 7; cell.className = 'kt-empty'; row.append(cell); body.append(row); return; }
    state.targets.forEach(item => {
      const row = document.createElement('tr');
      row.append(text('td', periodLabel($('ktPeriod').value)), text('td', item.scope_name || (item.scope_code === 'ALL' ? 'Umum' : item.scope_code)), text('td', pct(item.target_rr), 'kt-number'), text('td', pct(item.target_npl), 'kt-number'), text('td', buffer(item), 'kt-number'), text('td', item.basis_note));
      const actions = document.createElement('td'); actions.className = 'kt-row-actions';
      if (canUpdate) { const edit = text('button', 'Ubah', 'kt-button kt-button-secondary'); edit.type = 'button'; edit.addEventListener('click', () => editTarget(item)); actions.append(edit); }
      if (canDelete) { const remove = text('button', 'Hapus', 'kt-button kt-button-danger'); remove.type = 'button'; remove.addEventListener('click', () => deleteTarget(item)); actions.append(remove); }
      row.append(actions); body.append(row);
    });
  }
  function dateTimeLabel(value) {
    if (!value) return '—';
    const date = new Date(String(value).replace(' ', 'T'));
    return Number.isNaN(date.valueOf()) ? String(value) : date.toLocaleString('id-ID', { day:'2-digit', month:'short', year:'numeric', hour:'2-digit', minute:'2-digit' });
  }
  function renderCycles(defaultTarget) {
    const list = $('ktCycles'); list.replaceChildren();
    const cycle = state.cycles[0] || null;
    const isOpen = cycle?.status === 'open';
    const branchStates = cycle?.branch_access || [];
    const openBranches = branchStates.filter(branch => branch.access_status === 'open');
    const pendingBranches = branchStates.filter(branch => branch.access_status !== 'open' && Number(branch.has_input) !== 1);
    const badge = $('ktCycleBadge');
    badge.textContent = isOpen ? 'Input terbuka' : (openBranches.length ? 'Ditutup · ' + openBranches.length + ' cabang dibuka' : (cycle ? 'Input ditutup' : 'Belum dibuka'));
    badge.classList.toggle('is-open', !!isOpen || openBranches.length > 0);
    $('ktCycleContext').textContent = defaultTarget
      ? 'Target RR ≥ ' + pct(defaultTarget.target_rr) + ' · NPL ≤ ' + pct(defaultTarget.target_npl) + '. Satu komitmen untuk setiap cabang per bulan.'
      : 'Tetapkan target umum periode ini sebelum membuka input komitmen.';
    $('ktCyclePeriod').textContent = 'Periode ' + periodLabel($('ktPeriod').value) + (cycle?.opened_at ? ' · dibuka ' + dateTimeLabel(cycle.opened_at) : '');
    const form = $('ktCycleForm');
    if (form) {
      $('ktCycleOpen').textContent = isOpen ? 'Tutup input bulanan' : 'Buka input bulanan';
      $('ktCycleOpen').disabled = !defaultTarget || (!isOpen && openBranches.length > 0);
    }
    if (!cycle) {
      list.append(text('p', 'Input komitmen belum dibuka untuk periode ini.', 'kt-cycle-empty'));
      return;
    }
    const row = document.createElement('div'); row.className = 'kt-cycle-row';
    const summary = document.createElement('div');
    summary.append(text('div', 'Periode ' + periodLabel($('ktPeriod').value), 'kt-cycle-name'));
    const openedBy = cycle.opened_name ? ' · oleh ' + cycle.opened_name : '';
    const closeAt = cycle.closed_at ? ' · ditutup ' + dateTimeLabel(cycle.closed_at) + (cycle.closed_name ? ' oleh ' + cycle.closed_name : '') : '';
    summary.append(text('div', 'Dibuka ' + dateTimeLabel(cycle.opened_at) + openedBy + closeAt, 'kt-cycle-meta'));
    summary.append(text('div', branchStates.filter(branch => Number(branch.has_input) === 1).length + ' cabang sudah mengisi', 'kt-branch-count'));
    row.append(summary, text('span', isOpen ? 'Terbuka' : 'Ditutup', 'kt-cycle-status' + (isOpen ? ' is-open' : '')));
    list.append(row);
    if (canUpdate && !isOpen) {
      const access = document.createElement('div'); access.className = 'kt-branch-access';
      access.append(text('div', 'Buka akses untuk cabang yang belum mengisi', 'kt-branch-access-title'));
      if (pendingBranches.length) {
        const branchForm = document.createElement('form'); branchForm.className = 'kt-branch-form';
        const select = document.createElement('select'); select.required = true; select.setAttribute('aria-label', 'Pilih cabang yang belum mengisi komitmen');
        const placeholder = text('option', 'Pilih cabang'); placeholder.value = ''; placeholder.disabled = true; placeholder.selected = true; select.append(placeholder);
        pendingBranches.forEach(branch => {
          const option = text('option', String(branch.code).padStart(3, '0') + ' · ' + branch.name);
          option.value = String(branch.code).padStart(3, '0'); select.append(option);
        });
        const open = text('button', 'Buka cabang', 'kt-button'); open.type = 'submit';
        branchForm.addEventListener('submit', event => {
          event.preventDefault();
          const selected = pendingBranches.find(branch => String(branch.code).padStart(3, '0') === select.value);
          if (selected) openCycleBranch(cycle, selected, open);
        });
        branchForm.append(select, open); access.append(branchForm);
      } else {
        access.append(text('p', 'Semua cabang sudah mengisi atau tidak ada cabang yang perlu dibuka.', 'kt-cycle-meta'));
      }
      if (openBranches.length) {
        const openList = document.createElement('div'); openList.className = 'kt-branch-open-list';
        openBranches.forEach(branch => {
          const accessRow = document.createElement('div'); accessRow.className = 'kt-branch-open-row';
          const openedByBranch = branch.opened_name ? ' · oleh ' + branch.opened_name : '';
          accessRow.append(text('span', String(branch.code).padStart(3, '0') + ' · ' + branch.name + ' · dibuka ' + dateTimeLabel(branch.opened_at) + openedByBranch));
          const closeAccess = text('button', 'Tutup akses', 'kt-button kt-button-secondary'); closeAccess.type = 'button';
          closeAccess.addEventListener('click', () => closeCycleBranch(cycle, branch, closeAccess));
          accessRow.append(closeAccess); openList.append(accessRow);
        });
        access.append(openList);
      }
      list.append(access);
    }
  }
  function setView(view) {
    state.view = view === 'cycles' && canUpdate ? 'cycles' : 'target';
    $('ktTargetView').hidden = state.view !== 'target';
    $('ktCycleView').hidden = state.view !== 'cycles';
    const swap = $('ktViewSwap');
    if (swap) {
      const showCycles = state.view === 'target';
      swap.setAttribute('aria-label', showCycles ? 'Kelola akses input bulanan' : 'Kembali ke target');
      swap.title = showCycles ? 'Kelola akses input bulanan' : 'Kembali ke target';
      swap.setAttribute('aria-pressed', String(state.view === 'cycles'));
      swap.classList.toggle('is-active', state.view === 'cycles');
    }
  }
  function renderHistory() {
    const body = $('ktHistory'); body.replaceChildren();
    if (!state.history.length) { const row = document.createElement('tr'); const cell = text('td', 'Belum ada perubahan pada periode ini.'); cell.colSpan = historyColumnCount; cell.className = 'kt-empty'; row.append(cell); body.append(row); return; }
    state.history.forEach(item => {
      const row = document.createElement('tr');
      const date = item.changed_at ? new Date(String(item.changed_at).replace(' ', 'T')) : null;
      const dateLabel = date && !Number.isNaN(date.valueOf()) ? date.toLocaleDateString('id-ID') + ' ' + date.toLocaleTimeString('id-ID', { hour:'2-digit', minute:'2-digit' }) : item.changed_at;
      row.append(text('td', dateLabel), text('td', ({ created:'Dibuat', updated:'Diubah', deleted:'Dihapus' })[item.action_type] || item.action_type), text('td', item.scope_name || item.scope_code), text('td', pct(item.target_rr), 'kt-number'), text('td', pct(item.target_npl), 'kt-number'), text('td', buffer(item), 'kt-number'), text('td', item.basis_note), text('td', item.changed_name || item.changed_by));
      if (canDelete) {
        const actions = document.createElement('td'); actions.className = 'kt-row-actions';
        const remove = text('button', 'Hapus', 'kt-button kt-button-danger'); remove.type = 'button';
        remove.setAttribute('aria-label', 'Hapus riwayat ' + dateLabel);
        remove.addEventListener('click', () => deleteHistory(item)); actions.append(remove); row.append(actions);
      }
      body.append(row);
    });
  }
  function updateScopeOptions() {
    if (!canWrite) return;
    const select = $('ktScope'); const current = select.value || 'ALL'; select.replaceChildren();
    const all = text('option', 'Semua cabang (umum)'); all.value = 'ALL'; select.append(all);
    state.branches.forEach(branch => { const option = text('option', String(branch.code).padStart(3,'0') + ' · ' + branch.name); option.value = String(branch.code).padStart(3,'0'); select.append(option); });
    select.value = current;
  }
  async function load() {
    if (state.busy) return; state.busy = true;
    $('ktMessage').classList.remove('is-visible', 'is-error'); $('ktMessage').textContent = '';
    try {
      const data = await request('target-list');
      state.targets = data.targets || []; state.history = data.history || []; state.branches = data.branches || []; state.cycles = data.cycles || [];
      updateScopeOptions(); renderTargets(); renderHistory(); renderCycles(data.default_target || null);
      if (canWrite && !state.editing && data.default_target) {
        $('ktTargetRr').value = data.default_target.target_rr; $('ktTargetNpl').value = data.default_target.target_npl;
        $('ktBufferRr').value = data.default_target.buffer_rr; $('ktBufferNpl').value = data.default_target.buffer_npl;
        $('ktBasisNote').value = data.default_target.basis_note || '';
      }
      if (!data.default_target) showMessage('Tetapkan target umum untuk periode ini sebelum input komitmen dapat dibuka.');
    } catch (error) { showMessage(error.message || 'Target gagal dimuat.', true); }
    finally { state.busy = false; }
  }
  function editTarget(item) {
    state.editing = true; $('ktScope').value = item.scope_code;
    $('ktTargetRr').value = item.target_rr; $('ktTargetNpl').value = item.target_npl;
    $('ktBufferRr').value = item.buffer_rr; $('ktBufferNpl').value = item.buffer_npl;
    $('ktBasisNote').value = item.basis_note || ''; $('ktCancelEdit').hidden = false;
    $('ktFormTitle').textContent = 'Ubah target periode'; $('ktSave').textContent = 'Simpan perubahan'; $('ktFormTitle').scrollIntoView({ block:'nearest', behavior:'smooth' });
  }
  function clearEdit() {
    state.editing = false; $('ktScope').value = 'ALL';
    $('ktTargetRr').value = '74.00'; $('ktTargetNpl').value = '15.00'; $('ktBufferRr').value = '0.15'; $('ktBufferNpl').value = '0.10';
    $('ktBasisNote').value = '';
    $('ktCancelEdit').hidden = true; $('ktFormTitle').textContent = 'Tetapkan target periode'; $('ktSave').textContent = 'Simpan target';
  }
  async function deleteTarget(item) {
    if (!window.confirm('Hapus target ' + (item.scope_name || 'ini') + ' untuk periode ' + $('ktPeriod').value + '?')) return;
    try { await request('target-delete', 'POST', { period:$('ktPeriod').value, id:item.id }); showMessage('Target berhasil dihapus.'); await load(); }
    catch (error) { showMessage(error.message || 'Target gagal dihapus.', true); }
  }
  async function deleteHistory(item) {
    if (!window.confirm('Hapus semua riwayat target untuk cakupan ini? Target aktif tetap tersimpan.')) return;
    try { await request('target-history-delete', 'POST', { period:$('ktPeriod').value, id:item.id }); showMessage('Riwayat target untuk cakupan berhasil dihapus.'); await load(); }
    catch (error) { showMessage(error.message || 'Riwayat gagal dihapus.', true); }
  }
  async function closeCycle(cycle, button) {
    if (!window.confirm('Tutup input komitmen untuk periode ' + $('ktPeriod').value + '? Semua cabang akan terkunci.')) return;
    button.disabled = true;
    try {
      await request('cycle-close', 'POST', { cycle_id:cycle.id });
      showCycleMessage('Input komitmen bulanan berhasil ditutup.');
      await load();
    } catch (error) {
      showCycleMessage(error.message || 'Input komitmen gagal ditutup.', true);
      button.disabled = false;
    }
  }
  async function openCycleBranch(cycle, branch, button) {
    button.disabled = true;
    try {
      await request('cycle-branch-open', 'POST', { cycle_id:cycle.id, branch_code:branch.code });
      showCycleMessage('Akses input cabang dibuka.'); await load();
    } catch (error) { showCycleMessage(error.message || 'Akses cabang gagal dibuka.', true); button.disabled = false; }
  }
  async function closeCycleBranch(cycle, branch, button) {
    if (!window.confirm('Tutup akses input ' + branch.name + '?')) return;
    button.disabled = true;
    try {
      await request('cycle-branch-close', 'POST', { cycle_id:cycle.id, branch_code:branch.code });
      showCycleMessage('Akses input cabang ditutup.'); await load();
    } catch (error) { showCycleMessage(error.message || 'Akses cabang gagal ditutup.', true); button.disabled = false; }
  }
  if (canUpdate) {
    $('ktCycleForm').addEventListener('submit', async event => {
      event.preventDefault();
      const active = state.cycles[0]?.status === 'open' ? state.cycles[0] : null;
      if (active) { await closeCycle(active, $('ktCycleOpen')); return; }
      $('ktCycleOpen').disabled = true;
      try {
        await request('cycle-open', 'POST', { period:$('ktPeriod').value });
        showCycleMessage('Input komitmen bulanan berhasil dibuka.');
        await load();
      } catch (error) {
        showCycleMessage(error.message || 'Input komitmen gagal dibuka.', true);
        $('ktCycleOpen').disabled = false;
      }
    });
  }
  if (canWrite) {
    $('ktForm').addEventListener('submit', async event => {
      event.preventDefault(); $('ktSave').disabled = true;
      try {
        const payload = { period:$('ktPeriod').value, scope_code:$('ktScope').value,
          target_rr:Number($('ktTargetRr').value), target_npl:Number($('ktTargetNpl').value),
          buffer_rr:Number($('ktBufferRr').value), buffer_npl:Number($('ktBufferNpl').value), basis_note:$('ktBasisNote').value.trim() };
        const result = await request('target-save', 'POST', payload);
        showMessage(result.unchanged ? 'Nilai target sama, jadi riwayat tidak ditambahkan.' : 'Target periode berhasil disimpan.');
        clearEdit(); await load();
      } catch (error) { showMessage(error.message || 'Target gagal disimpan.', true); }
      finally { $('ktSave').disabled = false; }
    });
    $('ktCancelEdit').addEventListener('click', clearEdit);
  }
  $('ktPeriod').addEventListener('change', () => { clearEditIfAvailable(); $('ktCycleMessage').classList.remove('is-visible', 'is-error'); $('ktCycleMessage').textContent = ''; load(); });
  if (canUpdate) $('ktViewSwap').addEventListener('click', () => setView(state.view === 'target' ? 'cycles' : 'target'));
  function clearEditIfAvailable() { if (canWrite) clearEdit(); }
  load();
})();
</script>
