<script>
// --- CONFIG ---
const API_URL = './api/kredit/'; 
const API_KODE = './api/kode/';
const API_DATE = './api/date/'; 
const nfID = new Intl.NumberFormat('id-ID');
const fmt = n => nfID.format(Math.round(Number(n||0)));
const apiCall = (url, opt={}) => (window.apiFetch ? window.apiFetch(url,opt) : fetch(url,opt));

let abortMainMob;
let detailParamsMob = {}; 
let detailPageMob = 1;
let detailTotalPagesMob = 1;
let detailTotalRecordsMob = 0;
let detailAbortMob = null;
let detailRequestIdMob = 0;
const detailPageCacheMob = new Map();
let detailPageCacheKeyMob = '';
const DETAIL_PAGE_CACHE_TTL_MOB = 60000;
let rekapDataCacheMob = null; 
let mobCanExportDetail = false;
const getTipeSaldoMob = () => document.getElementById('tipe_saldo_mob')?.value || 'saldo_bank';
const getTipeSaldoLabelMob = () => getTipeSaldoMob() === 'saldo_bank' ? 'Saldo Bank' : 'Baki Debet';
const escapeHtmlMob = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
const mobDetailColumnCount = () => 12;

function renderMobMainSkeleton() {
    return Array.from({ length: 7 }, () => `
        <tr class="mob-skeleton-row" aria-hidden="true">
            ${Array.from({ length: 11 }, (_, index) => `<td class="mob-skeleton-cell ${index === 0 ? 'mob-col-bulan-real' : ''}"><span class="mob-skeleton-bar"></span></td>`).join('')}
        </tr>`).join('');
}

function renderMobDetailSkeleton() {
    return Array.from({ length: 9 }, () => `
        <tr class="mob-detail-skeleton-row" aria-hidden="true">
            ${Array.from({ length: mobDetailColumnCount() }, (_, index) => `<td class="mob-skeleton-cell"><span class="mob-skeleton-bar ${index % 4 === 0 ? 'is-short' : ''}"></span></td>`).join('')}
        </tr>`).join('');
}

function syncMobExportPermissionUi() {
    const nominatif = document.getElementById('mobNominatifExport');
    if (nominatif) {
        nominatif.hidden = !mobCanExportDetail;
        nominatif.classList.toggle('hidden', !mobCanExportDetail);
    }
    const detailExport = document.getElementById('btnExportDetailMob');
    if (detailExport) {
        detailExport.hidden = !mobCanExportDetail;
        detailExport.disabled = !mobCanExportDetail;
        detailExport.classList.toggle('hidden', !mobCanExportDetail);
    }
}

function getActiveMobFilterPayload() {
    const areaVal = document.getElementById('opt_area').value;
    const subVal = document.getElementById('opt_sub_main').value;
    const aoVal  = document.getElementById('opt_ao_main').value;
    const payload = {
        status_jatuh_tempo: document.getElementById('status_jatuh_tempo_mob')?.value || 'ALL'
    };

    if(areaVal === 'ALL') {
        if(subVal !== 'ALL') payload.korwil = subVal;
    } else {
        payload.kode_kantor = areaVal.replace('CAB-', '');
        if(subVal !== 'ALL') payload.kode_kankas = subVal;
        if(aoVal !== 'ALL') payload.kode_ao = aoVal;
    }

    return payload;
}

function toggleFilter(id) {
    const el = document.getElementById(id);
    if(el.classList.contains('hidden')) {
        el.classList.remove('hidden'); el.classList.add('flex');
    } else {
        el.classList.add('hidden'); el.classList.remove('flex');
    }
}

function toggleMobNavbarFilter() {
    const panel = document.getElementById('mobNavbarFilterPanel');
    const toggle = document.getElementById('mobNavbarFilterToggle');
    if (!panel) return;
    const willOpen = panel.classList.contains('hidden');
    panel.classList.toggle('hidden', !willOpen);
    panel.classList.toggle('flex', willOpen);
    toggle?.classList.toggle('is-active', willOpen);
    toggle?.setAttribute('aria-expanded', String(willOpen));
}

function closeMobNavbarFilter() {
    const panel = document.getElementById('mobNavbarFilterPanel');
    const toggle = document.getElementById('mobNavbarFilterToggle');
    panel?.classList.add('hidden');
    panel?.classList.remove('flex');
    toggle?.classList.remove('is-active');
    toggle?.setAttribute('aria-expanded', 'false');
}

document.getElementById('mobNavbarFilterToggle')?.addEventListener('click', toggleMobNavbarFilter);
document.getElementById('mobNavbarFilterClose')?.addEventListener('click', closeMobNavbarFilter);
['harian_date_mob', 'status_jatuh_tempo_mob', 'tipe_saldo_mob', 'opt_area', 'opt_sub_main', 'opt_ao_main'].forEach(id => {
    document.getElementById(id)?.addEventListener('change', () => {
        if (window.innerWidth < 768) setTimeout(closeMobNavbarFilter, 180);
    });
});

window.toggleExportMobMenu = function(e) {
    if (e) e.stopPropagation();
    const menu = document.getElementById('mobExportMenu');
    if (!menu) return;
    menu.classList.toggle('hidden');
}

window.downloadMobExcelChoice = function(type) {
    const menu = document.getElementById('mobExportMenu');
    if (menu) menu.classList.add('hidden');
    if (type === 'nominatif') return exportExcelNominatifMob();
    return exportExcelRekapMob();
}

document.addEventListener('click', e => {
    const wrap = document.getElementById('mobExportWrap');
    const menu = document.getElementById('mobExportMenu');
    if (wrap && menu && !wrap.contains(e.target)) menu.classList.add('hidden');
});

// --- INIT ---
window.addEventListener('DOMContentLoaded', async () => {
    const d = await getLastHarianData(); 
    document.getElementById('harian_date_mob').value = d ? d.last_created : new Date().toISOString().split('T')[0];
    await populateAreaDropdown();
    updateFilterUI(); 
});

async function getLastHarianData(){
    try{ const r=await apiCall(API_DATE); return (await r.json()).data; } catch{ return null; }
}

// DROPDOWN 1: Populate Area (Gabungan)
async function populateAreaDropdown(){
    const optArea = document.getElementById('opt_area');
    const user = (window.getUser && window.getUser()) || null;
    const userKode = (user?.kode ? String(user.kode).padStart(3,'0') : '000');

    if(userKode !== '000'){
        optArea.innerHTML = `<option value="CAB-${userKode}">CABANG ${userKode}</option>`;
        optArea.value = `CAB-${userKode}`;
        optArea.disabled = true;
        return;
    }

    try {
        const res = await apiCall(API_KODE, { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({type:'kode_kantor'}) });
        const json = await res.json();
        const list = Array.isArray(json.data) ? json.data : [];
        
        let html = `<option value="ALL">ALL KONSOLIDASI</option>`;
        list.filter(x => x.kode_kantor && x.kode_kantor !== '000')
            .sort((a,b) => String(a.kode_kantor).localeCompare(b.kode_kantor))
            .forEach(it => { 
                html += `<option value="CAB-${String(it.kode_kantor).padStart(3,'0')}">${String(it.kode_kantor).padStart(3,'0')} - ${it.nama_kantor}</option>`; 
            });
        
        optArea.innerHTML = html;
        optArea.disabled = false;
    } catch(e){ optArea.innerHTML = `<option value="ALL">Error Load Area</option>`; }
}

// UPDATE UI LOGIC (Ganti Judul Kankas/Korwil)
function updateFilterUI() {
    const areaVal = document.getElementById('opt_area').value;
    const lblSub = document.getElementById('lbl_sub');
    const optSub = document.getElementById('opt_sub_main');
    const optAo = document.getElementById('opt_ao_main');

    if(areaVal === 'ALL') {
        lblSub.innerText = "KORWIL";
        optSub.innerHTML = `
            <option value="ALL">ALL KORWIL</option>
            <option value="SEMARANG">SEMARANG</option>
            <option value="SOLO">SOLO</option>
            <option value="BANYUMAS">BANYUMAS</option>
            <option value="PEKALONGAN">PEKALONGAN</option>
        `;
        optAo.innerHTML = `<option value="ALL">PILIH CABANG DULU</option>`;
        optAo.disabled = true;
    } else {
        lblSub.innerText = "KANKAS";
        optSub.innerHTML = `<option value="ALL">ALL KANKAS</option>`;
        optAo.innerHTML = `<option value="ALL">ALL AO</option>`;
        optAo.disabled = false;
    }
    
    fetchRekapMob();
}

// Render Dropdown List Kankas & AO terpisah dari Backend
function renderSubDropdown(selectId, dataArray, defaultLabel) {
    const el = document.getElementById(selectId);
    const currentVal = el.value; 
    
    let html = `<option value="ALL">${defaultLabel}</option>`;
    if(dataArray && dataArray.length > 0) {
        dataArray.forEach(x => { html += `<option value="${x.kode}">${x.kode} - ${x.nama}</option>`; });
    }
    
    el.innerHTML = html;
    if (currentVal && html.includes(`value="${currentVal}"`)) el.value = currentVal;
}

// --- 1. FETCH REKAP MOB ---
async function fetchRekapMob(){
    const tbody  = document.getElementById('bodyMatrix');
    
    const harian = document.getElementById('harian_date_mob').value;
    const areaVal = document.getElementById('opt_area').value;
    const subVal = document.getElementById('opt_sub_main').value;
    const aoVal  = document.getElementById('opt_ao_main').value;

    if(abortMainMob) abortMainMob.abort();
    abortMainMob = new AbortController();

    tbody.setAttribute('aria-busy', 'true');
    tbody.innerHTML = renderMobMainSkeleton();
    rekapDataCacheMob = null;

    try {
        let payload = { type: "mob_vintage", harian_date: harian, rekap_by: "bulan", hitung_berdasarkan: getTipeSaldoMob() };
        
        Object.assign(payload, getActiveMobFilterPayload());
        
        const res = await apiCall(API_URL, {
            method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify(payload), signal: abortMainMob.signal
        });
        const json = await res.json();
        
        if(json.status !== 200) throw new Error(json.message);

        mobCanExportDetail = Boolean(json.data?.permissions?.can_export_detail);
        syncMobExportPermissionUi();

        if(areaVal !== 'ALL' && json.data.dropdown_lists) {
            renderSubDropdown('opt_sub_main', json.data.dropdown_lists.list_kankas, 'ALL KANKAS');
            renderSubDropdown('opt_ao_main', json.data.dropdown_lists.list_ao, 'ALL AO');
        }

        const displayData = json.data.data || [];
        const bucketsKey = json.data.buckets_order || ['0', '1 - 7', '8 - 14', '15 - 21', '22 - 30', '31 - 60', '61 - 90', '> 90'];

        if(displayData.length === 0){
            tbody.innerHTML = `<tr><td colspan="11" class="py-20 text-center text-slate-400 italic text-[10px] md:text-sm">Tidak ada data.</td></tr>`;
            document.getElementById('rowTotalMobAtas').innerHTML = '';
            return;
        }

        rekapDataCacheMob = { data: displayData, buckets: bucketsKey };

        let html = '';
        let grandTotal = { plafond: 0, buckets: {} };
        bucketsKey.forEach(b => grandTotal.buckets[b] = { os:0, noa:0 });

        displayData.forEach(r => {
            let totalPlafondRow = parseFloat(r.total_plafond || 0);
            grandTotal.plafond += totalPlafondRow;
            let cells = '';
            
            bucketsKey.forEach(key => {
                const bData = r.buckets[key] || { pct:0, noa:0, os:0 };
                let bucketOs = parseFloat(bData.os || 0);

                grandTotal.buckets[key].os  += bucketOs;
                grandTotal.buckets[key].noa += parseInt(bData.noa || 0);

                let rawPct = totalPlafondRow > 0 ? (bucketOs / totalPlafondRow) * 100 : 0;
                let textPct = rawPct.toFixed(2);

                const bgClass = 'bg-transparent';
                const textClass = 'text-slate-700';
                const isMigrationCell = Number(r.mob) === 3 && key === '22 - 30' && bucketOs > 0;
                const valueClass = isMigrationCell ? 'mob-value-alert' : textClass;
                const detailClass = isMigrationCell ? 'mob-value-alert' : textClass;
                const detailLabelClass = isMigrationCell ? 'mob-value-alert' : 'text-slate-500';

                const clickEv = (bucketOs > 0) ? `onclick="openModalMob('${r.group_id}', '${key}')"` : '';
                const cursor = (bucketOs > 0) ? 'cell-hover' : '';

                cells += `
                    <td class="px-1 md:px-2 py-1.5 border-r border-slate-200 align-middle ${bgClass}">
                        <div class="flex flex-col justify-center h-full ${cursor} transition px-0.5 rounded" ${clickEv}>
                            <div class="font-bold text-[9.5px] md:text-[11px] ${valueClass} leading-tight mb-1">${bucketOs > 0 ? fmt(bucketOs) : '-'}</div>
                            <div class="text-[7.5px] md:text-[8.5px] ${detailLabelClass} font-medium leading-tight">NOA: <span class="font-bold ${detailClass}">${bData.noa}</span> <span class="mx-0.5 opacity-50 ${isMigrationCell ? 'mob-value-alert' : ''}">|</span> <span class="font-bold ${detailClass}">${textPct}%</span></div>
                        </div>
                    </td>`;
            });

            const txtMob = Number(r.mob) === 1 ? 'FPD' : (r.mob ? r.mob : '-');

            html += `
                <tr class="hover:bg-slate-50 border-b border-slate-200 group h-[48px] md:h-[54px]">
                    <td class="mob-col-bulan-real">${r.group_name}</td>
                    <td class="mob-sticky-mob px-1 md:px-2 py-1.5 border-r border-slate-200 text-center font-bold text-[10px] md:text-xs text-slate-700 bg-slate-50 align-middle">${txtMob}</td>
                    <td class="px-2 md:px-3 py-1.5 border-r border-slate-200 text-center font-mono font-bold text-[10px] md:text-xs text-slate-700 bg-slate-50 align-middle leading-tight">${fmt(r.total_plafond)}</td>
                    ${cells}
                </tr>`;
        });
        tbody.innerHTML = html;

        // --- RENDER TOTAL STICKY ---
        let tf = `<th class="mob-col-bulan-real">TOTAL</th>
                  <th class="mob-sticky-mob border-r border-slate-200 px-1 md:px-2 text-center align-middle text-slate-700 bg-[#f4f4f5]">-</th>
                  <th class="border-r border-slate-200 px-2 md:px-3 text-center font-mono font-bold text-[10px] md:text-[12px] text-slate-700 align-middle bg-[#f4f4f5] leading-tight">${fmt(grandTotal.plafond)}</th>`;
        
        let pembagiTotal = grandTotal.plafond > 0 ? grandTotal.plafond : 1;
        
        bucketsKey.forEach(b => { 
            const bTot = grandTotal.buckets[b];
            let rawPctTotal = (bTot.os / pembagiTotal) * 100;
            const pctTotal = rawPctTotal.toFixed(2);
            
            tf += `<th class="border-r border-slate-200 align-middle bg-[#f4f4f5] px-1 md:px-2">
                      <div class="flex flex-col justify-center h-full py-1">
                          <div class="text-[9.5px] md:text-[11px] text-slate-700 font-bold leading-tight mb-0.5">${fmt(bTot.os)}</div>
                          <div class="text-[7.5px] md:text-[8.5px] text-slate-500 font-medium leading-tight">NOA: <span class="font-bold text-slate-700">${bTot.noa}</span> <span class="mx-0.5 opacity-50">|</span> <span class="font-bold text-slate-700">${pctTotal}%</span></div>
                      </div>
                   </th>` 
        });
        document.getElementById('rowTotalMobAtas').innerHTML = tf;

    } catch(err) {
        if(err.name !== 'AbortError') tbody.innerHTML = `<tr><td colspan="11" class="py-16 text-center text-red-500 font-bold tracking-widest uppercase text-[10px] md:text-sm">Error: ${escapeHtmlMob(err.message)}</td></tr>`;
    } finally { tbody.setAttribute('aria-busy', 'false'); }
}

window.exportExcelRekapMob = function() {
    if(!rekapDataCacheMob || !rekapDataCacheMob.data) return alert("Tidak ada data rekap untuk didownload.");
    const rows = rekapDataCacheMob.data;
    const bk = rekapDataCacheMob.buckets;
    const saldoLabel = getTipeSaldoLabelMob();
    let csv = "Bulan Realisasi\tMOB\tPlafond\t";
    bk.forEach(b => csv += `% ${b}\t${saldoLabel} ${b}\tNOA ${b}\t`);
    csv += "\n";

    rows.forEach(r => {
        let pembagi = parseFloat(r.total_plafond || 0);
        const mobLabel = Number(r.mob) === 1 ? 'FPD' : (r.mob || '-');
        csv += `'${r.group_name}\t${mobLabel}\t${Math.round(r.total_plafond)}\t`;
        bk.forEach(b => {
            const d = r.buckets[b];
            let rowOS = parseFloat(d.os || 0);
            let rowPct = pembagi > 0 ? ((rowOS / pembagi) * 100).toFixed(2) : 0;
            csv += `${rowPct}%\t${Math.round(rowOS)}\t${d.noa}\t`;
        });
        csv += "\n";
    });

    const blob = new Blob([csv], { type: 'application/vnd.ms-excel' });
    const a = document.createElement('a');
    a.href = window.URL.createObjectURL(blob);
    a.download = `Rekap_MOB_FPD_${document.getElementById("harian_date_mob").value}.xls`; 
    a.click();
}

// --- 2. MODAL DETAIL LOGIC ---
async function openModalMob(bulanReal, bucket){
    detailParamsMob = {
        type: "detail_mob_debitur",
        harian_date: document.getElementById('harian_date_mob').value,
        bulan_realisasi: bulanReal,
        bucket_label: bucket,
        hitung_berdasarkan: getTipeSaldoMob()
    };

    Object.assign(detailParamsMob, getActiveMobFilterPayload());

    detailPageMob = 1;
    detailTotalPagesMob = 1;
    detailTotalRecordsMob = 0;
    detailPageCacheMob.clear();
    detailPageCacheKeyMob = '';

    document.getElementById('modalDetailMob').classList.remove('hidden');
    document.getElementById('badgeBucketDetail').innerText = `Bucket ${bucket}`;
    document.getElementById('subTitleDetail').innerText = `Bulan Realisasi: ${bulanReal}`;
    document.getElementById('search_nasabah').value = '';
    
    syncMobDetailAoOptions();
    syncMobExportPermissionUi();
    renderModalHeaderMigrasi();
    fetchDetailMob();
}

function renderModalHeaderMigrasi() {
    const mHead = document.getElementById('headModalMigrasi');
    const cells = [
        ['No Rekening / Nama Nasabah', 'mob-detail-identity text-left w-[190px] md:w-[250px]'],
        ['Alamat', 'w-[180px] md:w-[250px] text-left'],
        ['No HP', 'w-[110px] md:w-[130px] text-left'],
        ['AO', 'w-[160px] md:w-[190px] text-left'],
        ['Kankas', 'w-[120px] md:w-[150px] text-left'],
        ['Tgl Realisasi', 'w-[110px] md:w-[140px] text-center'],
        ['Tgl Jatuh Tempo', 'w-[110px] md:w-[140px] text-center'],
        ['Plafond', 'w-[110px] md:w-[140px] text-right'],
        [getTipeSaldoLabelMob(), 'w-[110px] md:w-[140px] text-right'],
        ['Kol', 'w-[50px] md:w-[60px] text-center'],
        ['Tunggakan P/B/Total', 'w-[155px] md:w-[190px] text-right'],
        ['Total Bayar / Tgl Transaksi', 'w-[170px] md:w-[210px] text-right'],
    ];
    mHead.innerHTML = `<tr>${cells.map(([label, extra]) => `
        <th class="mob-detail-th ${extra}">${escapeHtmlMob(label)}</th>`).join('')}
    </tr>`;
}

function syncMobDetailAoOptions() {
    const toolbarFilters = document.getElementById('mobDetailToolbarFilters');
    const wrap = document.getElementById('mobDetailAoWrap');
    const target = document.getElementById('mobDetailAo');
    const source = document.getElementById('opt_ao_main');
    const available = document.getElementById('opt_area')?.value !== 'ALL'
        && source && !source.disabled && source.options.length > 1;

    wrap?.classList.toggle('hidden', !available);
    toolbarFilters?.classList.toggle('hidden', !available);
    if (!available || !target) return;

    target.replaceChildren(...Array.from(source.options, option => new Option(option.textContent, option.value)));
    target.value = detailParamsMob.kode_ao || source.value || 'ALL';
    if (!Array.from(target.options).some(option => option.value === target.value)) target.value = 'ALL';
}

document.getElementById('mobDetailAo')?.addEventListener('change', event => {
    if (event.target.value === 'ALL') delete detailParamsMob.kode_ao;
    else detailParamsMob.kode_ao = event.target.value;
    detailPageMob = 1;
    fetchDetailMob();
});

window.filterTableDetail = function() {
    const filter = document.getElementById("search_nasabah").value.trim().toLowerCase();
    const trs = document.getElementById("bodyModalDetail").getElementsByTagName("tr");
    for (let i = 0; i < trs.length; i++) {
        trs[i].style.display = !filter || (trs[i].dataset.search || '').includes(filter) ? "" : "none";
    }
}

async function fetchDetailMob(){
    const tbody  = document.getElementById('bodyModalDetail');
    const filterKey = JSON.stringify({ ...detailParamsMob, hitung_berdasarkan: getTipeSaldoMob() });
    if (filterKey !== detailPageCacheKeyMob) {
        detailPageCacheMob.clear();
        detailPageCacheKeyMob = filterKey;
        detailTotalPagesMob = 1;
        detailTotalRecordsMob = 0;
    }

    detailAbortMob?.abort();
    detailAbortMob = null;
    const requestId = ++detailRequestIdMob;
    const cachedPage = detailPageCacheMob.get(detailPageMob);
    let responseData = cachedPage && Date.now() - cachedPage.savedAt < DETAIL_PAGE_CACHE_TTL_MOB
        ? cachedPage.data
        : null;

    try {
        if (!responseData) {
            tbody.setAttribute('aria-busy', 'true');
            tbody.innerHTML = renderMobDetailSkeleton();
            const payload = {
                ...detailParamsMob,
                hitung_berdasarkan: getTipeSaldoMob(),
                page: detailPageMob,
                include_total: detailPageMob === 1
            };
            const requestController = new AbortController();
            detailAbortMob = requestController;
            const res = await apiCall(API_URL, {
                method: 'POST',
                headers: {'Content-Type':'application/json'},
                body: JSON.stringify(payload),
                signal: requestController.signal
            });
            const json = await res.json();
            if (requestId !== detailRequestIdMob) return;
            if (json.status !== 200) throw new Error(json.message);
            responseData = json.data || {};
            detailPageCacheMob.set(detailPageMob, { data: responseData, savedAt: Date.now() });
            while (detailPageCacheMob.size > 10) detailPageCacheMob.delete(detailPageCacheMob.keys().next().value);
        }
        if (requestId !== detailRequestIdMob) return;

        if (responseData.total_records !== null && responseData.total_records !== undefined) {
            detailTotalRecordsMob = Number(responseData.total_records) || 0;
        }
        if (responseData.total_pages !== null && responseData.total_pages !== undefined) {
            detailTotalPagesMob = Math.max(1, Number(responseData.total_pages) || 1);
        }

        mobCanExportDetail = Boolean(responseData.permissions?.can_export_detail);
        syncMobExportPermissionUi();
        renderModalHeaderMigrasi();

        const list = responseData.data || [];
        const totalRecords = detailTotalRecordsMob;
        const totalPages = detailTotalPagesMob;
        document.getElementById('pageInfoDetail').innerText = `Hal ${detailPageMob} dari ${totalPages} (${fmt(totalRecords)} Data)`;
        document.getElementById('btnPrevDetail').disabled = detailPageMob <= 1;
        document.getElementById('btnNextDetail').disabled = detailPageMob >= totalPages;

        if(list.length === 0){
            tbody.innerHTML = `<tr class="mob-detail-state-row"><td colspan="${mobDetailColumnCount()}" class="mob-detail-state">Tidak ada data detail.</td></tr>`;
            return;
        }

        let html = '';
        list.forEach(row => {
            const alamat = String(row.alamat || '-');
            const alamatPendek = alamat.length > 40 ? `${alamat.substring(0, 40)}...` : alamat;
            const tglTransaksi = row.tgl_trans || row.tgl_transaksi || '-';
            const searchable = `${row.no_rekening || ''} ${row.nama_nasabah || ''}`.toLowerCase();
            const bucketCard = row.bucket_label || detailParamsMob.bucket_label || '-';
            const branchCard = row.nama_kankas || row.kode_cabang || '-';
            const hasPayment = Number(row.transaksi || 0) > 0 || tglTransaksi !== '-';
            const paymentNote = hasPayment
                ? `<p class="mob-debtor-card__payment">Bayar ${fmt(row.transaksi)} · P ${fmt(row.total_pokok)} / B ${fmt(row.total_bunga)} · ${escapeHtmlMob(tglTransaksi)}</p>`
                : '';
            const mobileCard = `
                <article class="mob-debtor-card">
                    <header class="mob-debtor-card__head">
                        <div class="mob-debtor-card__identity">
                            <strong>${escapeHtmlMob(row.nama_nasabah || '-')}</strong>
                            <span>${escapeHtmlMob(row.no_rekening || '-')}</span>
                        </div>
                        <span class="mob-debtor-card__bucket">Bucket ${escapeHtmlMob(bucketCard)}</span>
                    </header>
                    <p class="mob-debtor-card__address" title="${escapeHtmlMob(alamat)}">${escapeHtmlMob(alamat)}</p>
                    <p class="mob-debtor-card__dates">Realisasi ${escapeHtmlMob(row.tgl_realisasi || '-')} <span>·</span> Jatuh tempo ${escapeHtmlMob(row.tgl_jatuh_tempo || '-')}</p>
                    <div class="mob-debtor-card__grid">
                        <div class="mob-debtor-card__metric">
                            <span class="mob-debtor-card__label">${escapeHtmlMob(getTipeSaldoLabelMob())} Current</span>
                            <strong class="mob-debtor-card__value">${fmt(row.os)}</strong>
                            <small>Plafond ${fmt(row.plafond)}</small>
                        </div>
                        <div class="mob-debtor-card__metric">
                            <span class="mob-debtor-card__label">AO Kredit</span>
                            <strong class="mob-debtor-card__value">${escapeHtmlMob(row.nama_ao || '-')}</strong>
                        </div>
                        <div class="mob-debtor-card__metric">
                            <span class="mob-debtor-card__label">Kolektibilitas</span>
                            <strong class="mob-debtor-card__value">${escapeHtmlMob(row.kolektibilitas || '-')}</strong>
                        </div>
                        <div class="mob-debtor-card__metric">
                            <span class="mob-debtor-card__label">Hari Menunggak</span>
                            <strong class="mob-debtor-card__value">${fmt(row.hari_menunggak)}</strong>
                        </div>
                        <div class="mob-debtor-card__metric mob-debtor-card__metric--wide">
                            <span class="mob-debtor-card__label">Tunggakan Pokok / Bunga / Total</span>
                            <strong class="mob-debtor-card__value">${fmt(row.totung)}</strong>
                            <small>Pokok ${fmt(row.tunggakan_pokok)} · Bunga ${fmt(row.tunggakan_bunga)}</small>
                        </div>
                    </div>
                    ${paymentNote}
                    <footer class="mob-debtor-card__footer">
                        <span>No HP: ${escapeHtmlMob(row.no_hp || '-')}</span>
                        <span>Kankas: ${escapeHtmlMob(branchCard)}</span>
                    </footer>
                </article>`;

            html += `
                <tr class="mob-detail-row" data-search="${escapeHtmlMob(searchable)}">
                    <td class="mob-detail-identity" data-label="No Rekening / Nama Nasabah" title="${escapeHtmlMob(row.nama_nasabah)}">
                        <strong>${escapeHtmlMob(row.nama_nasabah)}</strong>
                        <small>${escapeHtmlMob(row.no_rekening || '-')}</small>
                    </td>
                    <td class="mob-detail-address text-left" data-label="Alamat" title="${escapeHtmlMob(alamat)}">${escapeHtmlMob(alamatPendek)}</td>
                    <td class="text-left font-mono" data-label="No HP">${escapeHtmlMob(row.no_hp || '-')}</td>
                    <td class="text-left truncate" data-label="AO" title="${escapeHtmlMob(row.nama_ao)}">${escapeHtmlMob(row.nama_ao || '-')}</td>
                    <td class="text-left truncate" data-label="Kankas" title="${escapeHtmlMob(row.nama_kankas)}">${escapeHtmlMob(row.nama_kankas || '-')}</td>
                    <td class="text-center font-mono" data-label="Tgl Realisasi">${escapeHtmlMob(row.tgl_realisasi || '-')}</td>
                    <td class="text-center font-mono" data-label="Tgl Jatuh Tempo">${escapeHtmlMob(row.tgl_jatuh_tempo || '-')}</td>
                    <td class="text-right" data-label="Plafond">${fmt(row.plafond)}</td>
                    <td class="text-right font-mono font-bold" data-label="${escapeHtmlMob(getTipeSaldoLabelMob())}">${fmt(row.os)}</td>
                    <td class="text-center font-bold" data-label="Kol">${escapeHtmlMob(row.kolektibilitas || '-')}</td>
                    <td class="text-right font-mono mob-arrears-cell" data-label="Tunggakan Pokok / Bunga / Total">
                        <strong>${fmt(row.totung)}</strong>
                        <small>P ${fmt(row.tunggakan_pokok)} | B ${fmt(row.tunggakan_bunga)}</small>
                    </td>
                    <td class="text-right font-mono mob-payment-cell" data-label="Total Bayar / Tgl Transaksi">
                        <strong>${fmt(row.transaksi)}</strong>
                        <small>P ${fmt(row.total_pokok)} | B ${fmt(row.total_bunga)}</small>
                        <small>Tgl: ${escapeHtmlMob(tglTransaksi)}</small>
                    </td>
                    <td class="mob-detail-card-cell" colspan="${mobDetailColumnCount()}">${mobileCard}</td>
                </tr>`;
        });
        tbody.innerHTML = html;

        document.getElementById('pageInfoDetail').innerText = `Hal ${detailPageMob} dari ${totalPages} (${fmt(totalRecords)} Data)`;
        document.getElementById('btnPrevDetail').disabled = detailPageMob <= 1;
        document.getElementById('btnNextDetail').disabled = detailPageMob >= totalPages;
        filterTableDetail();

    } catch(e){
        if (e.name === 'AbortError' || requestId !== detailRequestIdMob) return;
        tbody.innerHTML = `<tr class="mob-detail-state-row"><td colspan="${mobDetailColumnCount()}" class="mob-detail-state is-error">Gagal mengambil detail.</td></tr>`;
    } finally {
        if (requestId === detailRequestIdMob) {
            detailAbortMob = null;
            tbody.setAttribute('aria-busy', 'false');
        }
    }
}

window.changePageDetailMob = function(step) {
    const nextPage = detailPageMob + Number(step || 0);
    if (nextPage < 1 || nextPage > detailTotalPagesMob || nextPage === detailPageMob) return;
    detailPageMob = nextPage;
    fetchDetailMob();
}

function mobTsvCell(value) {
    return String(value ?? '').replace(/[\t\r\n]+/g, ' ').trim();
}

async function fetchAllMobDetailForExport(payload) {
    const limit = 10000;
    let page = 1;
    let totalPages = 1;
    const rows = [];

    do {
        const res = await apiCall(API_URL, {
            method: 'POST',
            headers: {'Content-Type':'application/json'},
            body: JSON.stringify({ ...payload, export_action: 'detail', page, limit })
        });
        const json = await res.json();
        if (json.status !== 200) throw new Error(json.message || 'Gagal mengambil data detail');
        rows.push(...(json.data?.data || []));
        totalPages = Math.max(1, Number(json.data?.total_pages || 1));
        page += 1;
    } while (page <= totalPages);

    return rows;
}

function downloadMobTsv(headers, rows, filename) {
    const content = [headers, ...rows].map(row => row.map(mobTsvCell).join('\t')).join('\r\n');
    const blob = new Blob(['\ufeff', content], { type: 'application/vnd.ms-excel;charset=utf-8' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    a.click();
    window.URL.revokeObjectURL(url);
}

function downloadMobExcel(headers, rows, filename) {
    const tableRows = [headers, ...rows].map((row, rowIndex) => {
        const tag = rowIndex === 0 ? 'th' : 'td';
        const cells = row.map(value => {
            const numeric = typeof value === 'number' && Number.isFinite(value);
            const style = rowIndex === 0
                ? 'background:#1d4ed8;color:#ffffff;font-weight:bold;text-align:center;'
                : numeric
                    ? "mso-number-format:'#,##0';text-align:right;"
                    : "mso-number-format:'\\@';";
            return `<${tag} style="${style}">${escapeHtmlMob(value)}</${tag}>`;
        }).join('');
        return `<tr>${cells}</tr>`;
    }).join('');
    const workbook = `\ufeff<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"><style>table{border-collapse:collapse;font-family:Arial,sans-serif}th,td{border:1px solid #cbd5e1;padding:6px 8px;white-space:nowrap}</style></head><body><table>${tableRows}</table></body></html>`;
    const blob = new Blob([workbook], { type: 'application/vnd.ms-excel;charset=utf-8' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    a.click();
    window.URL.revokeObjectURL(url);
}

window.exportExcelDetailMob = async function() {
    const btn = document.getElementById('btnExportDetailMob');
    if (!mobCanExportDetail) return alert('Anda tidak memiliki izin untuk mengekspor detail MOB.');
    if (!btn) return;
    btn.disabled = true;
    btn.setAttribute('aria-busy', 'true');

    try {
        const rows = await fetchAllMobDetailForExport({ ...detailParamsMob, hitung_berdasarkan: getTipeSaldoMob() });
        if (rows.length === 0) return alert('Tidak ada data.');

        const headers = [
            'No Rekening', 'Nama Nasabah', 'Alamat', 'No HP', 'AO', 'Kankas', 'Tgl Realisasi', 'Tgl Jatuh Tempo', 'Plafond',
            getTipeSaldoLabelMob(), 'Kol', 'Tunggakan Pokok / Bunga / Total',
            'Status Tabungan', 'Total Bayar', 'Pokok Bayar', 'Bunga Bayar', 'Tgl Transaksi'
        ];

        const exportRows = rows.map(row => {
            const cells = [
                `'${row.no_rekening || ''}`, row.nama_nasabah, row.alamat, row.no_hp, row.nama_ao, row.nama_kankas,
                row.tgl_realisasi, row.tgl_jatuh_tempo, Math.round(Number(row.plafond || 0)), Math.round(Number(row.os || 0)),
                row.kolektibilitas,
                `Total ${Math.round(Number(row.totung || 0))} | Pokok ${Math.round(Number(row.tunggakan_pokok || 0))} | Bunga ${Math.round(Number(row.tunggakan_bunga || 0))}`,
                row.status_tabungan || '',
                Math.round(Number(row.transaksi || 0)), Math.round(Number(row.total_pokok || 0)),
                Math.round(Number(row.total_bunga || 0)), row.tgl_trans || row.tgl_transaksi
            ];
            return cells;
        });
        const bucket = String(detailParamsMob.bucket_label || '').replace(/[^a-z0-9_-]+/gi, '_');
        downloadMobTsv(headers, exportRows, `Detail_MOB_FPD_${detailParamsMob.bulan_realisasi}_Bucket_${bucket}.xls`);
    } catch(e) {
        alert(e.message || 'Gagal export data.');
    } finally {
        btn.removeAttribute('aria-busy');
        btn.disabled = !mobCanExportDetail;
    }
}

window.exportExcelNominatifMob = async function() {
    const harian = document.getElementById('harian_date_mob').value;
    if (!mobCanExportDetail) return alert('Anda tidak memiliki izin untuk mengekspor detail MOB.');
    const btn = document.querySelector('#mobExportWrap button');
    const oldHtml = btn ? btn.innerHTML : '';
    if (btn) { btn.innerHTML = '...'; btn.disabled = true; }

    try {
        const payload = {
            type: 'detail_mob_debitur',
            harian_date: harian,
            bulan_realisasi: 'ALL',
            bucket_label: 'ALL',
            export_all: true,
            hitung_berdasarkan: getTipeSaldoMob(),
            ...getActiveMobFilterPayload()
        };
        const rows = await fetchAllMobDetailForExport(payload);
        if (rows.length === 0) return alert('Tidak ada data nominatif untuk didownload.');

        const headers = [
            'No Rekening', 'Nama Nasabah', 'AO', 'Kankas', 'Bulan Realisasi', 'Bucket', 'Tgl Realisasi', 'Tgl Jatuh Tempo', 'Plafond',
            getTipeSaldoLabelMob(), 'Kol', 'DPD', 'Total Tunggakan', 'Status Tabungan', 'Total Bayar'
        ];

        const exportRows = rows.map(row => {
            const cells = [
                row.no_rekening || '', row.nama_nasabah, row.nama_ao, row.nama_kankas,
                row.bulan_realisasi || String(row.tgl_realisasi || '').substring(0, 7), row.bucket_label,
                row.tgl_realisasi, row.tgl_jatuh_tempo, Math.round(Number(row.plafond || 0)), Math.round(Number(row.os || 0)),
                row.kolektibilitas, Number(row.hari_menunggak || 0), Math.round(Number(row.totung || 0)),
                row.status_tabungan || '', Math.round(Number(row.transaksi || 0))
            ];
            return cells;
        });
        downloadMobExcel(headers, exportRows, `Nominatif_MOB_FPD_${harian}.xls`);
    } catch(e) {
        alert(e.message || 'Gagal export nominatif.');
    } finally {
        if (btn) { btn.innerHTML = oldHtml; btn.disabled = false; }
    }
}

window.closeModalMob = function(){ document.getElementById('modalDetailMob').classList.add('hidden'); }
document.addEventListener('keydown', e => { if(e.key === 'Escape') closeModalMob(); });
</script>
