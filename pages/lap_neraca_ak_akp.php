<div id="akAkpCheckPage" class="akakp-page">
  <header class="akakp-header">
    <div>
      <span class="akakp-eyebrow">LAPORAN KEUANGAN</span>
      <h1>Check AK/AKP Konsol</h1>
      <p>Bandingkan saldo AKA di kantor sumber dengan saldo AKP lawan transaksinya.</p>
    </div>
    <form id="akAkpFilter" class="akakp-filter">
      <label for="akAkpDate">Tanggal posisi</label>
      <input id="akAkpDate" name="harian_date" type="date" required>
      <button type="submit">Periksa</button>
    </form>
  </header>

  <section class="akakp-summary" aria-label="Ringkasan pemeriksaan">
    <article><span>Pasangan aktif</span><strong id="akAkpActive">—</strong></article>
    <article><span>Seimbang</span><strong id="akAkpBalanced">—</strong></article>
    <article class="akakp-summary-alert"><span>Perlu dicek</span><strong id="akAkpIssues">—</strong></article>
    <article><span>Total selisih absolut</span><strong id="akAkpDifference">—</strong></article>
  </section>

  <section class="akakp-card">
    <div class="akakp-toolbar">
      <div>
        <h2 id="akAkpResultTitle">Pasangan AK/AKP</h2>
        <p id="akAkpStatus" role="status">Memuat tanggal laporan…</p>
      </div>
      <div class="akakp-controls">
        <label class="akakp-check"><input id="akAkpShowBalanced" type="checkbox"> Tampilkan yang seimbang</label>
        <input id="akAkpSearch" type="search" placeholder="Cari kantor atau kode akun" aria-label="Cari pasangan">
      </div>
    </div>
    <div class="akakp-table-wrap">
      <table class="akakp-table">
        <thead><tr>
          <th>Kantor sumber</th><th>Kantor lawan</th>
          <th>AKA</th><th class="akakp-number">Saldo AKA</th>
          <th>AKP</th><th class="akakp-number">Saldo AKP</th>
          <th class="akakp-number">Selisih</th><th>Status</th>
        </tr></thead>
        <tbody id="akAkpBody"><tr><td colspan="8" class="akakp-empty">Memuat data pemeriksaan…</td></tr></tbody>
      </table>
    </div>
  </section>
</div>

<style>
  #akAkpCheckPage{--akakp-ink:#253449;--akakp-muted:#68778b;--akakp-line:#dce4ed;--akakp-blue:#2463eb;max-width:1920px;margin:0 auto;padding:20px 24px 28px;color:var(--akakp-ink);font:14px/1.45 system-ui,-apple-system,"Segoe UI",sans-serif}
  .akakp-header{display:flex;align-items:flex-end;justify-content:space-between;gap:20px;margin-bottom:16px;padding:18px 20px;border:1px solid var(--akakp-line);border-radius:10px;background:#fff}
  .akakp-eyebrow{color:#64748b;font-size:10px;font-weight:800;letter-spacing:.1em}.akakp-header h1{margin:4px 0 2px;font-size:22px;font-weight:750;letter-spacing:-.025em}.akakp-header p,.akakp-toolbar p{margin:0;color:var(--akakp-muted);font-size:12px}
  .akakp-filter{display:flex;align-items:center;gap:8px;flex-wrap:wrap}.akakp-filter label{font-size:12px;font-weight:700}.akakp-filter input,.akakp-controls input[type=search]{height:38px;min-width:160px;padding:0 10px;border:1px solid var(--akakp-line);border-radius:7px;background:#fff;color:inherit}.akakp-filter input:focus,.akakp-controls input:focus{outline:2px solid #bfdbfe;outline-offset:1px}.akakp-filter button{height:38px;padding:0 15px;border:0;border-radius:7px;background:var(--akakp-blue);color:#fff;font-weight:700;cursor:pointer}.akakp-filter button:disabled{opacity:.65;cursor:wait}
  .akakp-summary{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-bottom:14px}.akakp-summary article{min-width:0;padding:13px 15px;border:1px solid var(--akakp-line);border-radius:9px;background:#fff}.akakp-summary span{display:block;color:var(--akakp-muted);font-size:11px;font-weight:650}.akakp-summary strong{display:block;margin-top:5px;font-size:19px;font-variant-numeric:tabular-nums}.akakp-summary-alert strong{color:#c24136}
  .akakp-card{overflow:hidden;border:1px solid var(--akakp-line);border-radius:10px;background:#fff}.akakp-toolbar{display:flex;justify-content:space-between;align-items:center;gap:16px;padding:14px 16px;border-bottom:1px solid var(--akakp-line)}.akakp-toolbar h2{margin:0 0 3px;font-size:15px;font-weight:750}.akakp-controls{display:flex;align-items:center;justify-content:flex-end;gap:12px;flex-wrap:wrap}.akakp-check{display:flex;align-items:center;gap:7px;color:#475569;font-size:12px;white-space:nowrap}.akakp-check input{accent-color:var(--akakp-blue)}.akakp-controls input[type=search]{width:min(270px,45vw);height:34px;font-size:12px}
  .akakp-table-wrap{max-height:calc(100vh - 330px);min-height:220px;overflow:auto}.akakp-table{width:100%;min-width:980px;border-collapse:separate;border-spacing:0;font-size:12px}.akakp-table th,.akakp-table td{padding:9px 11px;border-right:1px solid #e6ebf1;border-bottom:1px solid #e6ebf1;text-align:left;vertical-align:middle}.akakp-table th{position:sticky;top:0;z-index:1;background:#f3f6fa;color:#475569;font-size:10px;font-weight:800;letter-spacing:.025em}.akakp-table th:first-child,.akakp-table td:first-child{padding-left:14px}.akakp-table td.akakp-number,.akakp-table th.akakp-number{text-align:right;font-variant-numeric:tabular-nums}.akakp-table tbody tr:nth-child(even){background:#fafbfd}.akakp-table tbody tr:hover{background:#f1f6fd}.akakp-code{display:block;color:#64748b;font-size:10px;font-variant-numeric:tabular-nums}.akakp-money{font-variant-numeric:tabular-nums;white-space:nowrap}.akakp-negative{color:#b9382e;font-weight:750}.akakp-positive{color:#147d55;font-weight:750}.akakp-pill{display:inline-flex;padding:3px 7px;border-radius:999px;background:#fff0ed;color:#b9382e;font-size:10px;font-weight:800;white-space:nowrap}.akakp-pill.is-balanced{background:#e9f7ef;color:#16734e}.akakp-empty{padding:30px!important;text-align:center!important;color:var(--akakp-muted)}
  :root[data-monbis-theme="dark"] #akAkpCheckPage{--akakp-ink:#e2e8f0;--akakp-muted:#9eacbe;--akakp-line:#334155}:root[data-monbis-theme="dark"] #akAkpCheckPage .akakp-header,:root[data-monbis-theme="dark"] #akAkpCheckPage .akakp-summary article,:root[data-monbis-theme="dark"] #akAkpCheckPage .akakp-card{background:#111c2c}:root[data-monbis-theme="dark"] #akAkpCheckPage .akakp-filter input,:root[data-monbis-theme="dark"] #akAkpCheckPage .akakp-controls input[type=search]{background:#0f1928;color:#e2e8f0}:root[data-monbis-theme="dark"] #akAkpCheckPage .akakp-table th{background:#1d2a3d;color:#d5deea}:root[data-monbis-theme="dark"] #akAkpCheckPage .akakp-table th,:root[data-monbis-theme="dark"] #akAkpCheckPage .akakp-table td{border-color:#29384c}:root[data-monbis-theme="dark"] #akAkpCheckPage .akakp-table tbody tr:nth-child(even){background:#142033}:root[data-monbis-theme="dark"] #akAkpCheckPage .akakp-table tbody tr:hover{background:#1b2c44}:root[data-monbis-theme="dark"] #akAkpCheckPage .akakp-check{color:#cbd5e1}
  @media(max-width:767px){#akAkpCheckPage{padding:12px 10px 20px}.akakp-header{display:block;padding:15px;margin-bottom:10px}.akakp-header h1{font-size:19px}.akakp-filter{justify-content:flex-start;margin-top:13px}.akakp-filter label{width:100%}.akakp-filter input{flex:1;min-width:0}.akakp-summary{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin-bottom:10px}.akakp-summary article{padding:11px}.akakp-summary strong{font-size:17px}.akakp-toolbar{align-items:stretch;flex-direction:column;padding:12px}.akakp-controls{justify-content:space-between}.akakp-controls input[type=search]{flex:1;width:auto;min-width:0}.akakp-table-wrap{max-height:calc(100vh - 390px)}}
</style>

<script>
(() => {
  const api = './api/lapkeu';
  const form = document.getElementById('akAkpFilter');
  const dateInput = document.getElementById('akAkpDate');
  const body = document.getElementById('akAkpBody');
  const status = document.getElementById('akAkpStatus');
  const showBalanced = document.getElementById('akAkpShowBalanced');
  const search = document.getElementById('akAkpSearch');
  let pairs = [];
  const money = value => 'Rp ' + Number(value || 0).toLocaleString('id-ID', { maximumFractionDigits: 0 });
  const safe = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));

  function renderRows() {
    const query = search.value.trim().toLocaleLowerCase('id-ID');
    const visible = pairs.filter(row => (showBalanced.checked || row.status !== 'SEIMBANG')
      && `${row.kantor_sumber} ${row.kantor_lawan} ${row.aka_kode} ${row.aka_nama} ${row.akp_kode} ${row.akp_nama}`.toLocaleLowerCase('id-ID').includes(query));
    document.getElementById('akAkpResultTitle').textContent = `Pasangan AK/AKP · ${visible.length.toLocaleString('id-ID')} baris`;
    if (!visible.length) {
      body.innerHTML = `<tr><td colspan="8" class="akakp-empty">${pairs.length ? 'Tidak ada pasangan yang cocok dengan pencarian atau filter.' : 'Tidak ditemukan saldo AKA/AKP pada tanggal ini.'}</td></tr>`;
      return;
    }
    body.innerHTML = visible.map(row => {
      const balanced = row.status === 'SEIMBANG';
      const diffClass = row.selisih < 0 ? 'akakp-negative' : (row.selisih > 0 ? 'akakp-positive' : '');
      return `<tr>
        <td><span class="akakp-code">${safe(row.kantor_sumber_kode)}</span>${safe(row.kantor_sumber)}</td>
        <td><span class="akakp-code">${safe(row.kantor_lawan_kode)}</span>${safe(row.kantor_lawan)}</td>
        <td><span class="akakp-code">${safe(row.aka_kode)}</span>${safe(row.aka_nama)}</td>
        <td class="akakp-number akakp-money">${money(row.aka_saldo)}</td>
        <td><span class="akakp-code">${safe(row.akp_kode)}</span>${safe(row.akp_nama)}</td>
        <td class="akakp-number akakp-money">${money(row.akp_saldo)}</td>
        <td class="akakp-number akakp-money ${diffClass}">${money(row.selisih)}</td>
        <td><span class="akakp-pill ${balanced ? 'is-balanced' : ''}">${balanced ? 'SEIMBANG' : 'PERLU CEK'}</span></td>
      </tr>`;
    }).join('');
  }

  async function loadReport(date) {
    const button = form.querySelector('button[type="submit"]');
    button.disabled = true;
    status.textContent = `Memeriksa posisi ${date}…`;
    body.innerHTML = '<tr><td colspan="8" class="akakp-empty">Memeriksa saldo antar kantor…</td></tr>';
    try {
      const response = await fetch(api, {method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({type:'lap_neraca_ak_akp_check', harian_date:date})});
      const json = await response.json();
      if (!response.ok || Number(json.status) !== 200) throw new Error(json.message || 'Gagal memuat pemeriksaan.');
      const data = json.data || {};
      pairs = Array.isArray(data.pasangan) ? data.pasangan : [];
      const summary = data.ringkasan || {};
      document.getElementById('akAkpActive').textContent = Number(summary.pasangan_aktif || 0).toLocaleString('id-ID');
      document.getElementById('akAkpBalanced').textContent = Number(summary.seimbang || 0).toLocaleString('id-ID');
      document.getElementById('akAkpIssues').textContent = Number(summary.perlu_cek || 0).toLocaleString('id-ID');
      document.getElementById('akAkpDifference').textContent = money(summary.total_selisih_absolut || 0);
      status.textContent = `Posisi ${data.tanggal || date} · Selisih dihitung sebagai saldo AKA dikurangi saldo AKP pasangannya.`;
      renderRows();
    } catch (error) {
      pairs = [];
      status.textContent = error.message || 'Pemeriksaan gagal dimuat.';
      body.innerHTML = `<tr><td colspan="8" class="akakp-empty">${safe(error.message || 'Pemeriksaan gagal dimuat.')}</td></tr>`;
    } finally {
      button.disabled = false;
    }
  }

  form.addEventListener('submit', event => { event.preventDefault(); if (dateInput.value) loadReport(dateInput.value); });
  showBalanced.addEventListener('change', renderRows);
  search.addEventListener('input', renderRows);
  (async () => {
    try {
      const response = await fetch(api, {method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({type:'default_acc_history_date'})});
      const json = await response.json();
      const date = json?.data?.last_created || '';
      if (!response.ok || !date) throw new Error('Tanggal Neraca terakhir tidak tersedia. Pilih tanggal secara manual.');
      dateInput.value = date;
      await loadReport(date);
    } catch (error) {
      status.textContent = error.message || 'Gagal menentukan tanggal laporan.';
      body.innerHTML = `<tr><td colspan="8" class="akakp-empty">${safe(error.message || 'Gagal menentukan tanggal laporan.')}</td></tr>`;
    }
  })();
})();
</script>
