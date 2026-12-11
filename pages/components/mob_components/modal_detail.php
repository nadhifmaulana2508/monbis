<div id="modalDetailMob" class="fixed inset-0 hidden z-[9999] flex items-end md:items-center justify-center p-0 md:p-4">
  <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" onclick="closeModalMob()"></div>
  <div class="relative bg-white w-full h-[95vh] md:h-[92vh] max-w-[1700px] rounded-t-xl md:rounded-2xl shadow-2xl flex flex-col overflow-hidden animate-scale-up">
    <div class="mob-detail-toolbar shrink-0">
        <div class="mob-detail-toolbar__title-row">
            <div class="min-w-0">
                <h3 class="mob-detail-title">
                    <span class="mob-detail-title__accent" aria-hidden="true"></span>
                    <span class="truncate">Detail Debitur MOB / FPD</span>
                    <span id="badgeBucketDetail" class="mob-detail-badge">Bucket ?</span>
                </h3>
                <p id="subTitleDetail" class="mob-detail-subtitle">Loading...</p>
            </div>
            <label class="mob-detail-search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-4-4"></path></svg>
                <input type="search" id="search_nasabah" oninput="filterTableDetail()" placeholder="Cari nama / rekening..." aria-label="Cari nama atau rekening">
            </label>
            <div class="mob-detail-actions">
                <button id="btnExportDetailMob" type="button" onclick="exportExcelDetailMob()" class="mob-detail-export hidden" title="Export detail" aria-label="Export detail" hidden>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><path d="m7 10 5 5 5-5"></path><path d="M12 15V3"></path></svg>
                </button>
                <button type="button" onclick="closeModalMob()" class="mob-detail-close" aria-label="Tutup detail" title="Tutup">&times;</button>
            </div>
        </div>
        <div id="mobDetailToolbarFilters" class="mob-detail-toolbar__filters hidden">
            <label id="mobDetailAoWrap" class="mob-detail-ao hidden">
                <span class="sr-only">Filter AO</span>
                <select id="mobDetailAo" class="inp" aria-label="Filter AO"></select>
            </label>
        </div>
    </div>

    <div id="mobModalDetailScroll" class="flex-1 min-h-0 overflow-auto bg-slate-50 relative p-0 md:p-3 custom-scrollbar">
        <table class="w-max min-w-full text-center md:text-left text-slate-700 border-separate border-spacing-0 md:border border-slate-200 md:rounded-xl shadow-sm bg-white table-fixed" id="tableExportMob">
            <thead id="headModalMigrasi" class="text-slate-600 font-extrabold select-none text-[9px] md:text-xs uppercase tracking-wider">
                </thead>
            <tbody id="bodyModalDetail" class="divide-y divide-slate-100 bg-white text-[9.5px] md:text-[12px]" aria-live="polite"></tbody>
        </table>
    </div>

    <div class="px-3 py-2.5 md:px-6 md:py-4 border-t bg-white flex justify-between items-center shrink-0">
        <span id="pageInfoDetail" class="text-[9px] md:text-xs font-bold text-slate-600 bg-slate-100 px-2 md:px-3 py-1 rounded-md md:rounded-lg">0 Data</span>
        <div class="flex gap-1.5 md:gap-2">
            <button id="btnPrevDetail" onclick="changePageDetailMob(-1)" class="px-3 md:px-4 py-1.5 md:py-2 bg-white border border-slate-300 rounded-md md:rounded-lg text-[9px] md:text-sm font-bold text-slate-600 hover:bg-slate-50 hover:border-slate-400 disabled:opacity-50 transition shadow-sm">« Prev</button>
            <button id="btnNextDetail" onclick="changePageDetailMob(1)" class="px-3 md:px-4 py-1.5 md:py-2 bg-white border border-slate-300 rounded-md md:rounded-lg text-[9px] md:text-sm font-bold text-slate-600 hover:bg-slate-50 hover:border-slate-400 disabled:opacity-50 transition shadow-sm">Next »</button>
        </div>
    </div>
  </div>
</div>
