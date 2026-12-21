<style>
  #realisasiAoPage,
  #realisasiAoPage * { font-family:Roboto, Arial, sans-serif; }
  main:has(> #realisasiAoPage) {
    min-height:0;
    overflow:hidden;
    padding-top:8px;
    padding-bottom:8px;
  }
  #realisasiAoPage { height:100%; min-height:0; }
  #realisasiAoPage > div { height:100%; min-height:0; }
  #realisasiAoPage .rao-scroll,
  #modalDetail .rao-scroll { scrollbar-width:thin; scrollbar-color:#cbd5e1 transparent; }
  #realisasiAoPage .rao-scroll::-webkit-scrollbar,
  #modalDetail .rao-scroll::-webkit-scrollbar { width:4px; height:4px; }
  #realisasiAoPage .rao-scroll::-webkit-scrollbar-track,
  #modalDetail .rao-scroll::-webkit-scrollbar-track { background:transparent; }
  #realisasiAoPage .rao-scroll::-webkit-scrollbar-thumb,
  #modalDetail .rao-scroll::-webkit-scrollbar-thumb { background:#cbd5e1; border-radius:999px; }
  :root[data-monbis-theme="dark"] #realisasiAoPage .bg-white,
  :root[data-monbis-theme="dark"] #modalDetail .bg-white { background:#111827 !important; }
  :root[data-monbis-theme="dark"] #realisasiAoPage .bg-slate-50,
  :root[data-monbis-theme="dark"] #modalDetail .bg-slate-50 { background:#0f172a !important; }
  :root[data-monbis-theme="dark"] #realisasiAoPage .bg-sky-50,
  :root[data-monbis-theme="dark"] #modalDetail .bg-sky-50 { background:#172554 !important; color:#dbeafe !important; }
  :root[data-monbis-theme="dark"] #realisasiAoPage .bg-blue-100 { background:#1e3a8a !important; color:#dbeafe !important; }
  :root[data-monbis-theme="dark"] #realisasiAoPage .bg-purple-50 { background:#2e1d45 !important; color:#f3e8ff !important; }
  :root[data-monbis-theme="dark"] #realisasiAoPage .bg-purple-100 { background:#3b2850 !important; color:#f3e8ff !important; }
  :root[data-monbis-theme="dark"] #realisasiAoPage .text-purple-800 { color:#e9d5ff !important; }
  :root[data-monbis-theme="dark"] #realisasiAoPage .text-purple-700 { color:#d8b4fe !important; }
  :root[data-monbis-theme="dark"] #modalDetail .bg-purple-50 { background:#38264b !important; color:#e9d5ff !important; }
  :root[data-monbis-theme="dark"] #modalDetail .bg-blue-50 { background:#1e3a8a !important; color:#dbeafe !important; }
  :root[data-monbis-theme="dark"] #realisasiAoPage .text-slate-900,
  :root[data-monbis-theme="dark"] #realisasiAoPage .text-slate-800,
  :root[data-monbis-theme="dark"] #modalDetail .text-slate-900,
  :root[data-monbis-theme="dark"] #modalDetail .text-slate-800 { color:#f8fafc !important; }
  :root[data-monbis-theme="dark"] #realisasiAoPage .border-slate-200,
  :root[data-monbis-theme="dark"] #realisasiAoPage .border-slate-100,
  :root[data-monbis-theme="dark"] #modalDetail .border-slate-200 { border-color:#334155 !important; }
  #realisasiAoPage thead th,
  #modalDetail thead th {
    background:#f4f4f5 !important;
    color:#52525b !important;
    border-color:#d4d4d8 !important;
    border-right:1.5px solid #d4d4d8 !important;
    border-bottom:2px solid #d4d4d8 !important;
    box-shadow:0 1px 0 #e4e4e7;
    padding-top:6px !important;
    padding-bottom:6px !important;
    line-height:1.2;
  }
  #realisasiAoPage #totalRow th {
    top:26px !important;
    background:#f4f4f5 !important;
    color:#18181b !important;
    border-top:1px solid #e4e4e7 !important;
    border-bottom:1px solid #e4e4e7 !important;
    box-shadow:0 4px 8px rgba(15,23,42,.05);
  }
  #realisasiAoPage .rao-sort {
    display:flex;
    align-items:center;
    gap:4px;
    width:100%;
    border:0;
    background:transparent;
    padding:0;
    color:inherit;
    font:inherit;
    line-height:inherit;
    text-align:inherit;
    cursor:pointer;
  }
  #realisasiAoPage .rao-sort:hover { color:#1d4ed8; }
  #realisasiAoPage .rao-sort:focus-visible,
  #realisasiAoPage .rao-detail-trigger:focus-visible {
    outline:2px solid #3b82f6;
    outline-offset:2px;
    border-radius:3px;
  }
  #realisasiAoPage .rao-sort-icon { color:#a1a1aa; font-size:9px; }
  #realisasiAoPage .rao-sort-icon.is-active { color:#4f46e5; }
  #realisasiAoPage .rao-detail-trigger {
    display:block;
    width:100%;
    border:0;
    background:transparent;
    padding:0;
    cursor:pointer;
  }
  #realisasiAoPage .rao-detail-trigger:hover { text-decoration:underline; }
  .rao-skeleton-bar {
    display:block;
    height:8px;
    border-radius:4px;
    background:#e4e4e7;
    animation:rao-skeleton-pulse 1.35s ease-in-out infinite;
  }
  @keyframes rao-skeleton-pulse {
    0%, 100% { opacity:.45; }
    50% { opacity:.9; }
  }
  :root[data-monbis-theme="dark"] .rao-skeleton-bar { background:#334155; }
  @media (prefers-reduced-motion:reduce) {
    .rao-skeleton-bar { animation:none; }
  }
  :root[data-monbis-theme="dark"] #realisasiAoPage .rao-sort:hover { color:#bfdbfe; }
  :root[data-monbis-theme="dark"] #realisasiAoPage .rao-sort-icon.is-active { color:#a5b4fc; }
  :root[data-monbis-theme="dark"] #realisasiAoPage .rao-detail-trigger { color:#93c5fd; }
  :root[data-monbis-theme="dark"] #realisasiAoPage thead th.bg-sky-50,
  :root[data-monbis-theme="dark"] #modalDetail thead th.bg-sky-50 {
    background:#1f2937 !important;
    color:#e2e8f0 !important;
    border-right-color:#475569 !important;
    border-bottom-color:#475569 !important;
    box-shadow:0 1px 0 #475569;
  }
  :root[data-monbis-theme="dark"] #realisasiAoPage #totalRow th.bg-blue-100 {
    background:#1b2638 !important;
    color:#f4f4f5 !important;
    border-right-color:#475569 !important;
    border-top:1px solid #334155 !important;
    border-bottom:1px solid #475569 !important;
    box-shadow:0 4px 8px rgba(0,0,0,.18);
  }
  @media (max-width:640px) {
    #realisasiAoPage { padding:6px !important; }
    #realisasiAoPage > div { height:100% !important; min-height:0; }
  }
</style>

<div id="realisasiAoPage" class="h-full min-h-0 w-full bg-slate-50 p-2 md:p-3 font-sans text-slate-900">
  <div class="mx-auto flex h-full min-h-0 w-full max-w-7xl flex-col gap-3 md:gap-4">

    <!-- HEADER -->
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
      <div class="flex items-center justify-between gap-3 px-3 py-3 md:px-4">

        <!-- TITLE -->
        <div class="flex min-w-0 items-center gap-2 md:gap-3">
          <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-600 text-white shadow-md md:h-10 md:w-10">
            <svg class="h-5 w-5 md:h-6 md:w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M3 13h4v8H3v-8zm7-6h4v14h-4V7zm7-4h4v18h-4V3z"></path>
            </svg>
          </div>

          <div class="flex min-w-0 items-center gap-2">
            <h1 class="truncate text-base font-black leading-tight tracking-tight text-slate-900 md:text-xl">
              Realisasi AO
            </h1>

            <button
              type="button"
              onclick="toggleInfoPanel(event)"
              onmouseenter="showInfoPanel()"
              onmouseleave="scheduleCloseInfoPanel()"
              class="flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-blue-500 text-[10px] font-black text-white hover:bg-blue-600"
              title="Panduan kolom"
            >
              i
            </button>
          </div>
        </div>

        <!-- DESKTOP FILTER -->
        <div id="legacyRealisasiFilter" class="hidden">
          <div class="flex flex-col gap-1">
            <label class="text-[9px] font-black uppercase tracking-widest text-slate-700">Closing (M-1)</label>
            <input
              type="date"
              id="legacy_tgl_awal"
              onchange="fetchTopData(1)"
              class="h-9 w-32 rounded-lg border border-slate-300 bg-white px-3 text-xs font-bold text-slate-800 outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
            >
          </div>

          <div class="flex flex-col gap-1">
            <label class="text-[9px] font-black uppercase tracking-widest text-slate-700">Harian (Actual)</label>
            <input
              type="date"
              id="legacy_tgl_akhir"
              onchange="syncClosingFromHarian(); syncMobileFiltersFromDesktop(); fetchTopData(1)"
              class="h-9 w-32 rounded-lg border border-slate-300 bg-white px-3 text-xs font-bold text-slate-800 outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
            >
          </div>

          <div class="flex flex-col gap-1">
              <label class="text-[9px] font-black uppercase tracking-widest text-slate-700">Area/Cabang</label>
            <select
              id="legacy_filter_kantor"
              onchange="syncMobileFiltersFromDesktop(); fetchTopData(1)"
              class="h-9 w-48 rounded-lg border border-slate-300 bg-white px-3 text-xs font-bold text-slate-800 outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
            ></select>
          </div>

          <button
            onclick="exportFullData()"
            class="flex h-9 w-10 items-center justify-center rounded-lg bg-emerald-600 text-white transition hover:bg-emerald-700 disabled:cursor-wait disabled:opacity-70"
            title="Export Excel"
          >
            <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2.2">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
              <path d="M14 2v6h6"></path>
              <path d="M8 13l4 4"></path>
              <path d="M12 13l-4 4"></path>
              <path d="M15 13h2"></path>
              <path d="M15 17h2"></path>
            </svg>
          </button>
        </div>

        <!-- MOBILE FILTER BUTTON -->
        <button
          type="button"
          onclick="toggleMobileFilter()"
          class="hidden"
        >
          <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.5">
            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
          </svg>
          Filter
        </button>

        <button
          type="button"
          onclick="exportFullData()"
          class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-600 text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-wait disabled:opacity-70"
          title="Export Excel"
          aria-label="Export Excel"
        >
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2">
            <path d="M12 3v12"></path>
            <path d="m7 10 5 5 5-5"></path>
            <path d="M5 20h14"></path>
          </svg>
        </button>
      </div>

      <!-- MOBILE FILTER PANEL -->
      <div id="mobileFilterPanel" class="hidden border-t border-slate-200 px-3 pb-3 lg:hidden">
        <div class="grid grid-cols-2 gap-2 pt-3">

          <div class="flex flex-col gap-1">
            <label class="text-[9px] font-black uppercase tracking-widest text-slate-700">Closing</label>
            <input
              type="date"
              id="legacy_tgl_awal_mobile"
              onchange="syncDateFromMobile(); fetchTopData(1)"
              class="h-9 w-full rounded-lg border border-slate-300 bg-white px-2 text-[11px] font-bold text-slate-800 outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
            >
          </div>

          <div class="flex flex-col gap-1">
            <label class="text-[9px] font-black uppercase tracking-widest text-slate-700">Harian</label>
            <input
              type="date"
              id="legacy_tgl_akhir_mobile"
              onchange="syncDateFromMobile(); fetchTopData(1)"
              class="h-9 w-full rounded-lg border border-slate-300 bg-white px-2 text-[11px] font-bold text-slate-800 outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
            >
          </div>

          <div class="col-span-2 grid grid-cols-[1fr_44px] gap-2">
            <div class="flex min-w-0 flex-col gap-1">
            <label class="text-[9px] font-black uppercase tracking-widest text-slate-700">Area/Cabang</label>
              <select
                id="legacy_filter_kantor_mobile"
                onchange="syncKantorFromMobile(); fetchTopData(1)"
                class="h-9 w-full rounded-lg border border-slate-300 bg-white px-2 text-[11px] font-bold text-slate-800 outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
              ></select>
            </div>

            <div class="flex flex-col justify-end">
              <button
                onclick="exportFullData()"
                class="flex h-9 w-11 items-center justify-center rounded-lg bg-emerald-600 text-white transition hover:bg-emerald-700 disabled:cursor-wait disabled:opacity-70"
                title="Export Excel"
              >
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2">
                  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                  <path d="M14 2v6h6"></path>
                  <path d="M8 13l4 4"></path>
                  <path d="M12 13l-4 4"></path>
                  <path d="M15 13h2"></path>
                  <path d="M15 17h2"></path>
                </svg>
              </button>
            </div>
          </div>

        </div>
      </div>
    </div>

    <!-- INFO PANEL -->
    <div
      id="infoPanel"
      onmouseenter="cancelCloseInfoPanel()"
      onmouseleave="scheduleCloseInfoPanel()"
      class="fixed left-3 right-3 top-16 z-[9998] hidden rounded-xl border border-slate-200 bg-white p-4 shadow-2xl md:left-auto md:right-auto md:top-24 md:w-[360px]"
    >
      <div class="mb-3 flex items-center justify-between border-b border-slate-200 pb-2">
        <div class="flex items-center gap-2">
          <span class="text-base">💡</span>
          <h3 class="text-sm font-black text-slate-800">Panduan Kamus Kolom</h3>
        </div>

        <button onclick="closeInfoPanel()" class="text-sm font-black text-slate-400 hover:text-red-500">
          ✕
        </button>
      </div>

      <div class="space-y-2 text-[11px] leading-relaxed text-slate-600">
        <p>
          <b class="text-slate-800">Closing (M-1):</b>
          tanggal penutupan bulan sebelumnya sebagai batas awal monitoring realisasi.
        </p>

        <p>
          <b class="text-slate-800">Harian (Actual):</b>
          posisi data harian yang digunakan dari tabel nominatif.
        </p>

        <p>
          <b class="text-slate-800">Area/Cabang:</b>
          filter kantor cabang. Pilih <b>Konsolidasi</b> untuk melihat seluruh cabang.
        </p>

        <p>
          <b class="text-slate-800">Realisasi Kredit:</b>
          transaksi dengan <b>kode_trans 110</b>.
        </p>

        <p>
          <b class="text-slate-800">Top Up:</b>
          transaksi dengan <b>kode_trans 080</b>. NOA dan nominalnya ditampilkan terpisah.
        </p>

        <p>
          <b class="text-slate-800">Nama AO:</b>
          klik angka NOA atau nominal pada kategori transaksi untuk membuka detailnya.
        </p>

        <div class="rounded-lg border border-blue-200 bg-blue-50 p-3 text-blue-900">
          <div class="mb-1 text-[11px] font-black">Sumber Perhitungan</div>
          <div class="text-[10px]">
            Jumlah NOA dan SUM(realisasi_pokok) dihitung terpisah untuk kode_trans 110 dan 080.
          </div>
        </div>
      </div>
    </div>

    <!-- TABLE CARD -->
    <div class="relative flex min-h-0 flex-1 flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

      <!-- MAIN TABLE -->
      <div class="rao-scroll min-h-0 flex-1 overflow-auto">
        <table class="w-full min-w-[600px] border-separate border-spacing-0 text-[11px] md:min-w-[980px]">

          <thead>
            <tr>
              <th class="hidden md:table-cell sticky top-0 z-30 border-b border-r border-slate-200 bg-sky-50 px-3 py-3 text-center text-[10px] font-black uppercase tracking-wider text-blue-950">
                NO
              </th>

              <th class="hidden md:table-cell sticky top-0 z-30 border-b border-r border-slate-200 bg-sky-50 px-3 py-3 text-left text-[10px] font-black uppercase tracking-wider text-blue-950" aria-sort="none">
                <button type="button" class="rao-sort justify-start" data-sort-key="nama_kantor" aria-label="Urutkan berdasarkan kantor cabang">
                  <span>KANTOR CABANG</span><span class="rao-sort-icon" aria-hidden="true">↕</span>
                </button>
              </th>

              <th class="sticky left-0 top-0 z-40 w-[190px] max-w-[190px] border-b border-r border-slate-200 bg-sky-50 px-3 py-3 text-left text-[10px] font-black uppercase tracking-wider text-blue-950 md:left-auto md:w-auto md:max-w-none" aria-sort="none">
                <button type="button" class="rao-sort justify-start" data-sort-key="nama_ao" aria-label="Urutkan berdasarkan nama AO">
                  <span>NAMA AO</span><span class="rao-sort-icon" aria-hidden="true">↕</span>
                </button>
              </th>

              <th class="sticky top-0 z-30 w-[68px] border-b border-r border-slate-200 bg-sky-50 px-2 py-3 text-center text-[10px] font-black uppercase tracking-wider text-blue-950 md:w-auto md:px-3" aria-sort="none">
                <button type="button" class="rao-sort justify-center" data-sort-key="total_noa" aria-label="Urutkan berdasarkan NOA">
                  <span>NOA REALISASI</span><span class="rao-sort-icon" aria-hidden="true">↕</span>
                </button>
              </th>

              <th class="sticky top-0 z-30 w-[112px] border-b border-r border-slate-200 bg-sky-50 px-2 py-3 text-right text-[10px] font-black uppercase tracking-wider text-blue-950 md:w-auto md:px-3" aria-sort="descending">
                <button type="button" class="rao-sort justify-end" data-sort-key="total_realisasi" aria-label="Urutkan berdasarkan nominal">
                  <span>NOMINAL REALISASI</span><span class="rao-sort-icon is-active" aria-hidden="true">↓</span>
                </button>
              </th>
              <th class="sticky top-0 z-30 w-[68px] border-b border-r border-slate-200 bg-purple-50 px-2 py-3 text-center text-[10px] font-black uppercase tracking-wider text-purple-950 md:w-auto md:px-3" aria-sort="none">
                <button type="button" class="rao-sort justify-center" data-sort-key="total_noa_topup" aria-label="Urutkan berdasarkan NOA Top Up">
                  <span>NOA TOP UP</span><span class="rao-sort-icon" aria-hidden="true">&#8597;</span>
                </button>
              </th>

              <th class="sticky top-0 z-30 w-[112px] border-b border-slate-200 bg-purple-50 px-2 py-3 text-right text-[10px] font-black uppercase tracking-wider text-purple-950 md:w-auto md:px-3" aria-sort="none">
                <button type="button" class="rao-sort justify-end" data-sort-key="total_topup" aria-label="Urutkan berdasarkan nominal Top Up">
                  <span>NOMINAL TOP UP</span><span class="rao-sort-icon" aria-hidden="true">&#8597;</span>
                </button>
              </th>
            </tr>

            <!-- TOTAL ROW -->
            <tr id="totalRow" class="hidden">
              <th class="hidden md:table-cell sticky top-[41px] z-20 border-b border-r border-blue-300 bg-blue-100 px-3 py-3 text-center text-[10px] font-black uppercase text-blue-950">
                ALL
              </th>

              <th class="hidden md:table-cell sticky top-[41px] z-20 border-b border-r border-blue-300 bg-blue-100 px-3 py-3 text-left text-[11px] font-black uppercase text-blue-950">
                GRAND TOTAL
              </th>

              <th class="sticky left-0 top-[41px] z-30 w-[190px] max-w-[190px] border-b border-r border-blue-300 bg-blue-100 px-3 py-3 text-left text-[10px] font-black uppercase text-blue-950 md:left-auto md:w-auto md:max-w-none">
                <span id="totalAO">0 AO</span>
              </th>

              <th class="sticky top-[41px] z-20 w-[68px] border-b border-r border-blue-300 bg-blue-100 px-2 py-3 text-center text-[11px] font-black text-blue-700 md:w-auto md:px-3">
                <span id="totalNOA">0</span>
              </th>

              <th class="sticky top-[41px] z-20 w-[112px] border-b border-r border-blue-300 bg-blue-100 px-2 py-3 text-right text-[11px] font-black text-blue-700 md:w-auto md:px-3">
                <span id="totalRealisasi">0</span>
              </th>

              <th class="sticky top-[41px] z-20 w-[68px] border-b border-r border-blue-300 bg-purple-100 px-2 py-3 text-center text-[11px] font-black text-purple-800 md:w-auto md:px-3">
                <span id="totalNOATopUp">0</span>
              </th>

              <th class="sticky top-[41px] z-20 w-[112px] border-b border-blue-300 bg-purple-100 px-2 py-3 text-right text-[11px] font-black text-purple-800 md:w-auto md:px-3">
                <span id="totalTopUp">0</span>
              </th>
            </tr>
          </thead>

          <tbody id="tbodyAO" class="divide-y divide-slate-100" aria-busy="false"></tbody>
        </table>
      </div>

      <!-- PAGINATION -->
      <div id="paginationWrap" class="hidden items-center justify-between border-t border-slate-200 bg-slate-50 p-3">
        <span id="pageInfo" class="text-[10px] font-black uppercase text-slate-500">Hal 1 / 1</span>
        <div class="flex gap-1">
          <button
            id="btnPrev"
            onclick="changePage(-1)"
            class="h-8 rounded-lg border border-slate-300 bg-white px-3 text-[10px] font-black text-slate-600 disabled:opacity-30"
          >
            PREV
          </button>
          <button
            id="btnNext"
            onclick="changePage(1)"
            class="h-8 rounded-lg border border-slate-300 bg-white px-3 text-[10px] font-black text-slate-600 disabled:opacity-30"
          >
            NEXT
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- MODAL DETAIL -->
<div id="modalDetail" class="fixed inset-0 z-[9999] hidden items-center justify-center bg-slate-900/60 p-3 backdrop-blur-sm">
  <div class="flex max-h-[88vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">

    <div class="flex items-center justify-between border-b border-slate-200 bg-slate-50 p-4">
      <div class="min-w-0">
        <h3 id="modalSub" class="truncate font-black text-slate-900">Detail Realisasi AO</h3>
        <p id="modalSummary" class="truncate text-[10px] font-bold text-slate-500">-</p>
      </div>

      <button onclick="closeModal()" class="ml-3 shrink-0 text-xl font-black text-slate-400 hover:text-red-500">
        ✕
      </button>
    </div>

    <div class="rao-scroll overflow-auto">
      <table class="w-full min-w-[520px] border-separate border-spacing-0 text-xs md:min-w-[800px]">
        <thead>
          <tr>
            <th class="hidden md:table-cell sticky top-0 z-20 border-b bg-sky-50 px-4 py-3 text-center text-[10px] font-black uppercase text-blue-950">
              NO
            </th>

            <th class="sticky left-0 top-0 z-30 w-[170px] max-w-[170px] border-b border-r border-slate-200 bg-sky-50 px-3 py-3 text-left text-[10px] font-black uppercase text-blue-950 md:left-auto md:w-auto md:max-w-none md:px-4">
              NAMA
            </th>

            <th class="sticky top-0 z-20 border-b border-r border-slate-200 bg-sky-50 px-3 py-3 text-center text-[10px] font-black uppercase text-blue-950 md:px-4">
              STATUS
            </th>

            <th class="hidden md:table-cell sticky top-0 z-20 border-b bg-sky-50 px-4 py-3 text-center text-[10px] font-black uppercase text-blue-950">
              REKENING
            </th>

            <th class="sticky right-[105px] top-0 z-30 w-[95px] border-b border-r border-slate-200 bg-sky-50 px-2 py-3 text-center text-[10px] font-black uppercase text-blue-950 md:right-auto md:w-auto md:px-4">
              TANGGAL
            </th>

            <th class="sticky right-0 top-0 z-30 w-[105px] border-b bg-sky-50 px-2 py-3 text-right text-[10px] font-black uppercase text-blue-950 md:right-auto md:w-auto md:px-4">
              PLAFON
            </th>
          </tr>
        </thead>

        <tbody id="modalBody" class="divide-y divide-slate-100" aria-busy="false"></tbody>
      </table>
    </div>
  </div>
</div>

<script>
  let currentPage = 1;
  let totalPage = 1;
  let aoSort = { key: "total_realisasi", direction: "desc" };
  let lastTopData = [];
  let infoCloseTimer = null;
  let activeTopRequest = null;
  let topRequestSequence = 0;

  const id = (x) => document.getElementById(x);
  const fmt = (n) => new Intl.NumberFormat("id-ID").format(+n || 0);
  const formatLocalDate = (date) => {
    const y = date.getFullYear();
    const m = String(date.getMonth() + 1).padStart(2, "0");
    const d = String(date.getDate()).padStart(2, "0");
    return `${y}-${m}-${d}`;
  };

  window.addEventListener("DOMContentLoaded", async () => {
    renderRaoSkeletonRows(id("tbodyAO"), 7);
    const latestDates = await fetchLatestDates();
    setDefaultDates(latestDates);
    await populateKantor();
    bindNavbarFilters();
    bindAoSorting();
    await fetchTopData(1);
  });

  async function fetchLatestDates() {
    try {
      const r = await fetch("./api/date/", { cache: "no-store" });
      const j = await r.json();
      if (!r.ok || Number(j.status) !== 200) throw new Error(j.message || "Tanggal data tidak tersedia");
      return j.data || {};
    } catch (e) {
      console.warn("Gagal mengambil tanggal data terakhir, gunakan tanggal lokal.", e);
      return {};
    }
  }

  function setDefaultDates(latest = {}) {
    const now = new Date();
    const actual = latest.last_created || formatLocalDate(now);
    const closing = latest.last_closing || formatLocalDate(new Date(
      Number(actual.slice(0, 4)),
      Number(actual.slice(5, 7)) - 1,
      0
    ));

    id("tgl_akhir").value = actual;
    id("tgl_awal").value = closing;
  }

  function syncClosingFromHarian() {
    const harian = id("tgl_akhir").value;
    if (!harian) return;

    const [year, month] = harian.split("-").map(Number);
    if (!year || !month) return;

    id("tgl_awal").value = formatLocalDate(new Date(year, month - 1, 0));
  }

  function toggleMobileFilter() {
    const toggle = id("realisasiAoNavbarFilterToggle");
    const panel = id("realisasiAoNavbarFilterPanel");
    if (!toggle || !panel) return;
    const hidden = panel.classList.toggle("hidden");
    panel.classList.toggle("flex", !hidden);
    toggle.classList.toggle("is-active", !hidden);
    toggle.setAttribute("aria-expanded", String(!hidden));
  }

  function closeNavbarFilter() {
    const panel = id("realisasiAoNavbarFilterPanel");
    const toggle = id("realisasiAoNavbarFilterToggle");
    if (!panel) return;
    panel.classList.add("hidden");
    panel.classList.remove("flex");
    toggle?.classList.remove("is-active");
    toggle?.setAttribute("aria-expanded", "false");
  }

  function bindNavbarFilters() {
    const toggle = id("realisasiAoNavbarFilterToggle");
    const close = id("realisasiAoNavbarFilterClose");
    const panel = id("realisasiAoNavbarFilterPanel");
    toggle?.addEventListener("click", toggleMobileFilter);
    close?.addEventListener("click", closeNavbarFilter);
    document.addEventListener("click", event => {
      if (panel && !panel.classList.contains("hidden") && !panel.contains(event.target) && !toggle?.contains(event.target)) {
        closeNavbarFilter();
      }
    });

    let timer = null;
    const schedule = () => {
      clearTimeout(timer);
      timer = setTimeout(() => fetchTopData(1), 160);
    };
    id("tgl_awal")?.addEventListener("change", schedule);
    id("tgl_akhir")?.addEventListener("change", () => {
      syncClosingFromHarian();
      schedule();
    });
    id("filter_kantor")?.addEventListener("change", schedule);
  }

  function showInfoPanel() {
    cancelCloseInfoPanel();
    id("infoPanel").classList.remove("hidden");
  }

  function toggleInfoPanel(event) {
    if (event) event.stopPropagation();

    const panel = id("infoPanel");
    if (panel.classList.contains("hidden")) {
      showInfoPanel();
    } else {
      closeInfoPanel();
    }
  }

  function scheduleCloseInfoPanel() {
    cancelCloseInfoPanel();
    infoCloseTimer = setTimeout(() => {
      closeInfoPanel();
    }, 180);
  }

  function cancelCloseInfoPanel() {
    if (infoCloseTimer) {
      clearTimeout(infoCloseTimer);
      infoCloseTimer = null;
    }
  }

  function closeInfoPanel() {
    id("infoPanel").classList.add("hidden");
  }

  document.addEventListener("click", function(e) {
    const panel = id("infoPanel");
    if (!panel || panel.classList.contains("hidden")) return;

    if (!panel.contains(e.target)) {
      panel.classList.add("hidden");
    }
  });

  function getCurrentKantor() {
    const val = String(id("filter_kantor").value || "ALL");
    if (val === "ALL" || val.startsWith("KOR-")) return "000";
    return val.replace("CAB-", "").padStart(3, "0");
  }

  function getCurrentKorwil() {
    const val = String(id("filter_kantor").value || "ALL");
    return val.startsWith("KOR-") ? val.replace("KOR-", "") : "";
  }

  async function populateKantor() {
    const desktop = id("filter_kantor");
    if (!desktop) return;

    const user =
      (window.getUser && window.getUser()) ||
      JSON.parse(localStorage.getItem("user") || "{}") ||
      { kode: "000" };

    const userKode = String(user.kode || user.kode_kantor || "000").padStart(3, "0");

    try {
      const r = await fetch("./api/kode/", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ type: "kode_kantor" })
      });

      const j = await r.json();
      const listKantor = j.data || [];

      let html = "";

      if (userKode === "000") {
        html = `
          <option value="ALL">Konsolidasi</option>
          <option value="KOR-SEMARANG">Korwil Semarang</option>
          <option value="KOR-SOLO">Korwil Solo</option>
          <option value="KOR-BANYUMAS">Korwil Banyumas</option>
          <option value="KOR-PEKALONGAN">Korwil Pekalongan</option>
        `;

        listKantor
          .filter(x => String(x.kode_kantor).padStart(3, "0") !== "000")
          .forEach(x => {
            const kode = String(x.kode_kantor).padStart(3, "0");
            html += `<option value="CAB-${escapeAttr(kode)}">${kode} - ${x.nama_kantor}</option>`;
          });

        desktop.innerHTML = html;
        desktop.disabled = false;
      } else {
        const cabangUser = listKantor.find(x => String(x.kode_kantor).padStart(3, "0") === userKode);

        if (cabangUser) {
          html = `<option value="CAB-${escapeAttr(userKode)}">${userKode} - ${cabangUser.nama_kantor}</option>`;
        } else {
          html = `<option value="CAB-${escapeAttr(userKode)}">Cabang ${userKode}</option>`;
        }

        desktop.innerHTML = html;
        desktop.disabled = true;
      }
    } catch (e) {
      const html = `<option value="ALL">Konsolidasi</option>`;
      desktop.innerHTML = html;
    }
  }

  function syncMobileFiltersFromDesktop() {
    return true;
  }

  function syncDateFromMobile() {
    return true;
  }

  function syncKantorFromMobile() {
    return true;
  }

  function syncAoSortUI() {
    document.querySelectorAll("#realisasiAoPage .rao-sort").forEach(button => {
      const active = button.dataset.sortKey === aoSort.key;
      const icon = button.querySelector(".rao-sort-icon");
      const header = button.closest("th");

      if (icon) {
        icon.textContent = active ? (aoSort.direction === "asc" ? "↑" : "↓") : "↕";
        icon.classList.toggle("is-active", active);
      }
      header?.setAttribute("aria-sort", active ? (aoSort.direction === "asc" ? "ascending" : "descending") : "none");
    });
  }

  function bindAoSorting() {
    document.querySelectorAll("#realisasiAoPage .rao-sort").forEach(button => {
      button.addEventListener("click", () => {
        const key = button.dataset.sortKey;
        if (aoSort.key === key) {
          aoSort.direction = aoSort.direction === "asc" ? "desc" : "asc";
        } else {
          aoSort = { key, direction: key.startsWith("total_") ? "desc" : "asc" };
        }
        syncAoSortUI();
        fetchTopData(1);
      });
    });
    syncAoSortUI();
  }

  function buildPayload(page = 1, customLimit = null) {
    const payload = {
      type: "top realisasi",
      closing_date: id("tgl_awal").value,
      harian_date: id("tgl_akhir").value,
      page: page,
      limit: customLimit || 10,
      sort_by: aoSort.key,
      sort_direction: aoSort.direction
    };

    const kodeKantor = getCurrentKantor();
    const korwil = getCurrentKorwil();

    if (kodeKantor !== "000") payload.kode_kantor = kodeKantor;
    if (korwil) payload.korwil = korwil;

    return payload;
  }

  function renderRaoSkeletonRows(tbody, count = 6, detail = false) {
    const mainRow = `
      <tr aria-hidden="true">
        <td class="hidden md:table-cell border-r border-slate-100 bg-white px-3 py-3"><span class="rao-skeleton-bar mx-auto w-4"></span></td>
        <td class="hidden md:table-cell border-r border-slate-100 bg-white px-3 py-3"><span class="rao-skeleton-bar w-24"></span><span class="rao-skeleton-bar mt-2 w-8"></span></td>
        <td class="sticky left-0 z-10 w-[190px] max-w-[190px] border-r border-slate-100 bg-white px-3 py-3 md:static md:z-auto md:w-auto md:max-w-none"><span class="rao-skeleton-bar h-3 w-3/4"></span><span class="rao-skeleton-bar mt-2 w-1/3"></span></td>
        <td class="w-[68px] border-r border-slate-100 bg-white px-2 py-3 md:w-auto md:px-3"><span class="rao-skeleton-bar mx-auto w-5"></span></td>
        <td class="w-[112px] border-r border-slate-100 bg-white px-2 py-3 md:w-auto md:px-3"><span class="rao-skeleton-bar ml-auto w-20"></span></td>
        <td class="w-[68px] border-r border-slate-100 bg-white px-2 py-3 md:w-auto md:px-3"><span class="rao-skeleton-bar mx-auto w-5"></span></td>
        <td class="w-[112px] bg-white px-2 py-3 md:w-auto md:px-3"><span class="rao-skeleton-bar ml-auto w-20"></span></td>
      </tr>`;
    const detailRow = `
      <tr aria-hidden="true">
        <td class="hidden md:table-cell px-4 py-3"><span class="rao-skeleton-bar mx-auto w-4"></span></td>
        <td class="sticky left-0 z-10 w-[170px] max-w-[170px] border-r border-slate-100 bg-white px-3 py-3 md:static md:z-auto md:w-auto md:max-w-none md:px-4"><span class="rao-skeleton-bar h-3 w-3/4"></span><span class="rao-skeleton-bar mt-2 w-1/2 md:hidden"></span></td>
        <td class="border-r border-slate-100 px-3 py-3 md:px-4"><span class="rao-skeleton-bar mx-auto w-16"></span></td>
        <td class="hidden md:table-cell px-4 py-3"><span class="rao-skeleton-bar mx-auto w-28"></span></td>
        <td class="sticky right-[105px] z-10 w-[95px] border-r border-slate-100 bg-white px-2 py-3 md:static md:z-auto md:w-auto md:px-4"><span class="rao-skeleton-bar mx-auto w-16"></span></td>
        <td class="sticky right-0 z-10 w-[105px] bg-white px-2 py-3 md:static md:z-auto md:w-auto md:px-4"><span class="rao-skeleton-bar ml-auto w-20"></span></td>
      </tr>`;

    tbody.setAttribute("aria-busy", "true");
    tbody.innerHTML = (detail ? detailRow : mainRow).repeat(count);
  }

  async function fetchTopData(page) {
    currentPage = page;
    syncMobileFiltersFromDesktop();
    const requestId = ++topRequestSequence;

    if (activeTopRequest) activeTopRequest.abort();
    activeTopRequest = new AbortController();

    renderRaoSkeletonRows(id("tbodyAO"), 7);
    updateTotalRow([]);

    try {
      const r = await fetch("./api/kredit/", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(buildPayload(page)),
        signal: activeTopRequest.signal
      });

      const res = await r.json();
      if (!r.ok || Number(res.status) !== 200) {
        throw new Error(res.message || `HTTP ${r.status}`);
      }

      const wrapper = res.data && !Array.isArray(res.data) ? res.data : {};
      const list = Array.isArray(wrapper.data)
        ? wrapper.data
        : (Array.isArray(res.data) ? res.data : []);
      const pag = wrapper.pagination || {};
      const summary = wrapper.summary || {};

      if (requestId !== topRequestSequence) return;

      lastTopData = list;

      renderTable(list, (page - 1) * 10, summary);
      updatePaginationUI(pag);
    } catch (e) {
      if (e.name === "AbortError" || requestId !== topRequestSequence) return;
      id("tbodyAO").innerHTML = `
        <tr>
          <td colspan="7" class="py-16 text-center text-xs font-black text-red-500">
            Gagal load data
          </td>
        </tr>
      `;
      updateTotalRow([]);
    } finally {
      if (requestId === topRequestSequence) {
        id("tbodyAO").setAttribute("aria-busy", "false");
      }
    }
  }

  function renderTable(rows, startIdx, summary) {
    const tbody = id("tbodyAO");
    rows = rows || [];

    updateTotalRow(summary);

    if (!rows.length) {
      tbody.innerHTML = `
        <tr>
          <td colspan="7" class="py-16 text-center text-xs font-black text-slate-500">
            DATA KOSONG
          </td>
        </tr>
      `;
      return;
    }

    tbody.innerHTML = "";

    rows.forEach((row, i) => {
      const kodeKantor = row.kode_kantor || row.kode_cabang || "-";
      const namaKantor = row.nama_kantor || row.nama_cabang || "CABANG";
      const kodeAO = row.kode_ao || row.kode_group2 || "";
      const aoTerdaftar = Number(row.is_ao_master ?? 1) === 1;
      const idPeg = String(row.id_peg || "").trim();
      const idPegValid = idPeg && idPeg.toLocaleLowerCase() !== String(kodeAO).toLocaleLowerCase();
      const namaAOMaster = String(row.nama_ao || "").trim();
      const namaAOIsCode = !namaAOMaster || [kodeAO, idPeg].some(value => value && namaAOMaster.toLocaleLowerCase() === value.toLocaleLowerCase());
      const namaAO = aoTerdaftar && namaAOMaster && !namaAOIsCode ? namaAOMaster : (kodeAO || "TANPA AO");
      const aoIdentifier = idPegValid ? idPeg : kodeAO;
      const aoIdentifierInline = aoIdentifier ? `<span>${escapeExcel(aoIdentifier)}</span>` : "";
      const realisasiDetailAction = `openDetailAO('${escapeAttr(kodeAO)}', '${escapeAttr(namaAO)}', '110')`;
      const topUpDetailAction = `openDetailAO('${escapeAttr(kodeAO)}', '${escapeAttr(namaAO)}', '080')`;

      tbody.insertAdjacentHTML("beforeend", `
        <tr class="transition hover:bg-blue-50/40">

          <td class="hidden md:table-cell border-r border-slate-100 bg-white px-3 py-3 text-center font-mono text-[11px] text-slate-500">
            ${startIdx + i + 1}
          </td>

          <td class="hidden md:table-cell border-r border-slate-100 bg-white px-3 py-3 text-[11px] font-black uppercase text-slate-800">
            <div class="max-w-[220px] truncate" title="${escapeAttr(kodeKantor + ' - ' + namaKantor)}">
              ${namaKantor}
            </div>
            <div class="mt-0.5 font-mono text-[9px] font-bold text-slate-400">
              ${kodeKantor}
            </div>
          </td>

          <td class="sticky left-0 z-10 w-[190px] max-w-[190px] border-r border-slate-100 bg-white px-3 py-3 md:static md:z-auto md:w-auto md:max-w-none">
            <span class="block max-w-[165px] truncate text-left text-[11px] font-black uppercase text-slate-800 md:max-w-[360px] lg:max-w-none" title="${escapeAttr(namaAO)}">
              ${escapeExcel(namaAO)}
            </span>

            <div class="mt-0.5 flex items-center gap-1 font-mono text-[9px] font-bold text-slate-400">
              ${aoIdentifierInline}
              <span class="md:hidden">•</span>
              <span class="max-w-[80px] truncate md:hidden" title="${escapeAttr(namaKantor)}">${namaKantor}</span>
            </div>
          </td>

          <td class="w-[68px] border-r border-slate-100 bg-white px-2 py-3 text-center font-mono text-[11px] font-black text-blue-700 md:w-auto md:px-3">
            <button type="button" onclick="${realisasiDetailAction}" class="rao-detail-trigger text-blue-700" aria-label="Lihat detail realisasi ${escapeAttr(namaAO)} berdasarkan NOA" title="Lihat detail realisasi kredit">
              ${fmt(row.total_noa || 0)}
            </button>
          </td>

          <td class="w-[112px] border-r border-slate-100 bg-white px-2 py-3 text-right font-mono text-[11px] font-black text-blue-700 md:w-auto md:px-3">
            <button type="button" onclick="${realisasiDetailAction}" class="rao-detail-trigger text-blue-700 text-right" aria-label="Lihat nominal realisasi ${escapeAttr(namaAO)}" title="Lihat detail realisasi kredit">
              ${fmt(row.total_realisasi || 0)}
            </button>
          </td>

          <td class="w-[68px] border-r border-slate-100 bg-white px-2 py-3 text-center font-mono text-[11px] font-black text-purple-700 md:w-auto md:px-3">
            <button type="button" onclick="${topUpDetailAction}" class="rao-detail-trigger text-purple-700" aria-label="Lihat detail Top Up ${escapeAttr(namaAO)} berdasarkan NOA" title="Lihat detail Top Up">
              ${fmt(row.total_noa_topup || 0)}
            </button>
          </td>

          <td class="w-[112px] bg-white px-2 py-3 text-right font-mono text-[11px] font-black text-purple-700 md:w-auto md:px-3">
            <button type="button" onclick="${topUpDetailAction}" class="rao-detail-trigger text-purple-700 text-right" aria-label="Lihat nominal Top Up ${escapeAttr(namaAO)}" title="Lihat detail Top Up">
              ${fmt(row.total_topup || 0)}
            </button>
          </td>
        </tr>
      `);
    });
  }

  function updateTotalRow(summary) {
    const totalRow = id("totalRow");

    if (!summary || Number(summary.total_ao || 0) <= 0) {
      totalRow.classList.add("hidden");
      return;
    }

    totalRow.classList.remove("hidden");

    id("totalAO").innerText = `${fmt(summary.total_ao || 0)} AO`;
    id("totalNOA").innerText = fmt(summary.total_noa || 0);
    id("totalRealisasi").innerText = fmt(summary.total_realisasi || 0);
    id("totalNOATopUp").innerText = fmt(summary.total_noa_topup || 0);
    id("totalTopUp").innerText = fmt(summary.total_topup || 0);
  }

  async function openDetailAO(kodeAO, namaAO, kodeTrans = "110") {
    id("modalDetail").classList.remove("hidden");
    id("modalDetail").classList.add("flex");

    const isTopUp = String(kodeTrans) === "080";
    const transactionLabel = isTopUp ? "Top Up" : "Realisasi Kredit";
    id("modalSub").innerText = `Detail ${transactionLabel} AO - ${namaAO}`;
    id("modalSummary").innerText = `Kode AO: ${kodeAO} | ${transactionLabel}`;

    const body = id("modalBody");
    renderRaoSkeletonRows(body, 5, true);

    try {
      const payload = {
        type: "detail realisasi ao",
        kode_ao: kodeAO,
        kode_trans: kodeTrans,
        closing_date: id("tgl_awal").value,
        harian_date: id("tgl_akhir").value,
      };

      const kodeKantor = getCurrentKantor();
      const korwil = getCurrentKorwil();
      if (kodeKantor !== "000") payload.kode_kantor = kodeKantor;
      if (korwil) payload.korwil = korwil;

      const r = await fetch("./api/kredit/", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(payload)
      });

      const j = await r.json();
      if (!r.ok || Number(j.status) !== 200) {
        throw new Error(j.message || `HTTP ${r.status}`);
      }

      const wrapper = j.data || {};
      const list = Array.isArray(wrapper) ? wrapper : (wrapper.data || []);
      const summary = wrapper.summary || null;

      if (summary) {
        id("modalSummary").innerText =
          `Kode AO: ${kodeAO} | ${transactionLabel}: ${fmt(summary.total_noa || 0)} rekening | Nominal: ${fmt(summary.total_realisasi || 0)}`;
      }

      if (!list.length) {
        body.innerHTML = `
          <tr>
            <td colspan="6" class="py-12 text-center text-xs font-black text-slate-500">
              DETAIL KOSONG
            </td>
          </tr>
        `;
        return;
      }

      body.innerHTML = list.map((d, i) => `
        <tr class="transition hover:bg-blue-50/40">

          <td class="hidden md:table-cell px-4 py-3 text-center font-mono text-slate-500">
            ${i + 1}
          </td>

          <td class="sticky left-0 z-10 w-[170px] max-w-[170px] border-r border-slate-100 bg-white px-3 py-3 md:static md:z-auto md:w-auto md:max-w-none md:px-4">
            <div class="max-w-[150px] truncate font-black uppercase text-slate-800 md:max-w-[320px]" title="${escapeAttr(d.nama_nasabah || "-")}">
              ${d.nama_nasabah || "-"}
            </div>
            <div class="mt-0.5 font-mono text-[9px] font-bold text-slate-400 md:hidden">
              ${d.no_rekening || "-"}
            </div>
          </td>

          <td class="border-r border-slate-100 px-3 py-3 text-center md:px-4">
            <span class="inline-flex rounded-md px-2 py-1 text-[10px] font-bold ${String(d.kode_trans) === "080" ? "bg-purple-50 text-purple-700" : "bg-blue-50 text-blue-700"}">
              ${escapeExcel(d.status_transaksi || (String(d.kode_trans) === "080" ? "TOP UP" : "REALISASI KREDIT"))}
            </span>
          </td>

          <td class="hidden md:table-cell px-4 py-3 text-center font-mono text-slate-600">
            ${d.no_rekening || "-"}
          </td>

          <td class="sticky right-[105px] z-10 w-[95px] border-r border-slate-100 bg-white px-2 py-3 text-center font-mono text-[11px] text-slate-600 md:static md:z-auto md:w-auto md:px-4">
            ${formatDateOnly(d.tanggal_realisasi)}
          </td>

          <td class="sticky right-0 z-10 w-[105px] bg-white px-2 py-3 text-right font-mono text-[11px] font-black text-blue-700 md:static md:z-auto md:w-auto md:px-4">
            ${fmt(d.plafond || 0)}
          </td>
        </tr>
      `).join("");
    } catch (e) {
      body.innerHTML = `
        <tr>
          <td colspan="6" class="py-12 text-center text-xs font-black text-red-500">
            Error load detail
          </td>
        </tr>
      `;
    } finally {
      body.setAttribute("aria-busy", "false");
    }
  }

  async function exportFullData() {
    const btns = document.querySelectorAll('button[onclick="exportFullData()"]');

    btns.forEach(btn => {
      btn.dataset.original = btn.innerHTML;
      btn.innerHTML = "...";
      btn.disabled = true;
    });

    try {
      const payload = buildPayload(1, 10000);

      const r = await fetch("./api/kredit/", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(payload)
      });

      const res = await r.json();
      if (!r.ok || Number(res.status) !== 200) {
        throw new Error(res.message || `HTTP ${r.status}`);
      }
      const list = Array.isArray(res.data?.data)
        ? res.data.data
        : (Array.isArray(res.data) ? res.data : []);

      const totalNOA = list.reduce((sum, row) => sum + Number(row.total_noa || 0), 0);
      const totalRealisasi = list.reduce((sum, row) => sum + Number(row.total_realisasi || 0), 0);
      const totalNOATopUp = list.reduce((sum, row) => sum + Number(row.total_noa_topup || 0), 0);
      const totalTopUp = list.reduce((sum, row) => sum + Number(row.total_topup || 0), 0);

      let rowsHtml = "";

      rowsHtml += `
        <tr>
          <td style="font-weight:bold;background:#dbeafe;text-align:center;">ALL</td>
          <td style="font-weight:bold;background:#dbeafe;">GRAND TOTAL</td>
          <td style="font-weight:bold;background:#dbeafe;">${list.length} AO</td>
          <td style="font-weight:bold;background:#dbeafe;text-align:center;">${totalNOA}</td>
          <td style="font-weight:bold;background:#dbeafe;text-align:right;">${totalRealisasi}</td>
          <td style="font-weight:bold;background:#ede9fe;text-align:center;">${totalNOATopUp}</td>
          <td style="font-weight:bold;background:#ede9fe;text-align:right;">${totalTopUp}</td>
        </tr>
      `;

      list.forEach((row, index) => {
        const kodeKantor = row.kode_kantor || row.kode_cabang || "";
        const namaKantor = row.nama_kantor || row.nama_cabang || "";
        const kodeAO = row.kode_ao || row.kode_group2 || "";
        const idPeg = String(row.id_peg || "").trim();
        const idPegValid = idPeg && idPeg.toLocaleLowerCase() !== String(kodeAO).toLocaleLowerCase();
        const aoIdentifier = idPegValid ? idPeg : kodeAO;
        const namaAO = String(row.nama_ao || "").trim();
        const namaAOIsCode = [kodeAO, idPeg].some(value => value && namaAO.toLocaleLowerCase() === value.toLocaleLowerCase());
        const namaAOValid = namaAO && !namaAOIsCode;
        const aoNameLabel = namaAOValid && aoIdentifier
          ? `${aoIdentifier} - ${namaAO}`
          : (namaAOValid || aoIdentifier || kodeAO);
        const labelAO = aoNameLabel;
        const noa = Number(row.total_noa || 0);
        const realisasi = Number(row.total_realisasi || 0);
        const noaTopUp = Number(row.total_noa_topup || 0);
        const topUp = Number(row.total_topup || 0);

        rowsHtml += `
          <tr>
            <td style="text-align:center;">${index + 1}</td>
            <td>${escapeExcel(kodeKantor)} - ${escapeExcel(namaKantor)}</td>
            <td>${escapeExcel(labelAO)}</td>
            <td style="text-align:center;">${noa}</td>
            <td style="text-align:right;">${realisasi}</td>
            <td style="text-align:center;">${noaTopUp}</td>
            <td style="text-align:right;">${topUp}</td>
          </tr>
        `;
      });

      const htmlExcel = `
        <html>
          <head>
            <meta charset="UTF-8">
            <style>
              table {
                border-collapse: collapse;
                font-family: Arial, sans-serif;
                font-size: 11px;
              }
              th {
                background: #e0f2fe;
                color: #172554;
                font-weight: bold;
                text-align: center;
                border: 1px solid #94a3b8;
                padding: 8px;
              }
              td {
                border: 1px solid #cbd5e1;
                padding: 7px;
              }
              .text {
                mso-number-format: "\\@";
              }
              .num {
                mso-number-format: "#,##0";
              }
              .title {
                font-size: 16px;
                font-weight: bold;
                color: #0f172a;
              }
              .subtitle {
                font-size: 11px;
                color: #475569;
              }
            </style>
          </head>
          <body>
            <table>
              <tr>
                <td colspan="7" class="title">Realisasi Kredit dan Top Up AO</td>
              </tr>
              <tr>
                <td colspan="7" class="subtitle">
                  Closing: ${escapeExcel(id("tgl_awal").value)} | Harian: ${escapeExcel(id("tgl_akhir").value)} | Kantor: ${escapeExcel(getCurrentKantor())}
                </td>
              </tr>
              <tr></tr>
              <tr>
                <th>NO</th>
                <th>KANTOR CABANG</th>
                <th>NAMA AO</th>
                <th>NOA REALISASI KREDIT</th>
                <th>NOMINAL REALISASI KREDIT</th>
                <th>NOA TOP UP</th>
                <th>NOMINAL TOP UP</th>
              </tr>
              ${rowsHtml}
            </table>
          </body>
        </html>
      `;

      const blob = new Blob(["\ufeff" + htmlExcel], {
        type: "application/vnd.ms-excel;charset=utf-8;"
      });

      const a = document.createElement("a");
      a.href = URL.createObjectURL(blob);
      a.download = `REKAP_REALISASI_AO_${id("tgl_akhir").value}.xls`;
      a.click();
      URL.revokeObjectURL(a.href);
    } finally {
      btns.forEach(btn => {
        btn.innerHTML = btn.dataset.original || "";
        btn.disabled = false;
      });
    }
  }

  function updatePaginationUI(p) {
    const wrap = id("paginationWrap");

    if (!p || !p.is_konsolidasi) {
      wrap.classList.add("hidden");
      wrap.classList.remove("flex");
      return;
    }

    wrap.classList.remove("hidden");
    wrap.classList.add("flex");

    totalPage = Number(p.total_page || 1);
    currentPage = Number(p.current_page || 1);

    id("pageInfo").innerText = `Hal ${currentPage} / ${totalPage}`;
    id("btnPrev").disabled = currentPage <= 1;
    id("btnNext").disabled = currentPage >= totalPage;
  }

  function changePage(dir) {
    const target = currentPage + dir;

    if (target >= 1 && target <= totalPage) {
      fetchTopData(target);
    }
  }

  function closeModal() {
    id("modalDetail").classList.add("hidden");
    id("modalDetail").classList.remove("flex");
  }

  function formatDateOnly(value) {
    if (!value) return "-";
    return String(value).split(" ")[0];
  }

  function escapeAttr(value) {
    return String(value || "")
      .replace(/\\/g, "\\\\")
      .replace(/'/g, "\\'")
      .replace(/"/g, "&quot;");
  }

  function escapeExcel(value) {
    return String(value ?? "")
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }
</script>
