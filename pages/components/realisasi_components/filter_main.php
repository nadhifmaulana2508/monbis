<div class="rkg-page-header relative z-20 flex w-full flex-none items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-3 py-3 shadow-sm md:px-5 md:py-4">
    <div class="flex min-w-0 items-center gap-2.5 md:gap-3">
        <span class="rkg-page-header__icon flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm md:h-10 md:w-10">
            <svg class="h-5 w-5 md:h-6 md:w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M4 19V5m0 14h16M8 16v-4m4 4V8m4 8v-7"></path>
            </svg>
        </span>
        <div class="rkg-title-info relative flex min-w-0 items-center gap-2">
            <h1 class="truncate text-base font-black tracking-tight text-slate-900 md:text-xl">Realisasi Kredit &amp; Growth</h1>
            <button id="rkgGrowthInfoToggle" type="button" class="rkg-info-toggle" onclick="toggleGrowthInfo()" aria-label="Penjelasan perhitungan saldo bank" aria-controls="rkgGrowthInfoPanel" aria-expanded="false" title="Penjelasan perhitungan saldo bank">
                <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
                    <circle cx="10" cy="10" r="8" stroke="currentColor" stroke-width="1.7"></circle>
                    <path d="M10 9v4m0-6h.01" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path>
                </svg>
            </button>
            <div id="rkgGrowthInfoPanel" class="rkg-info-popover hidden" role="note">
                <strong>Perhitungan mode Saldo Bank</strong>
                <p>Growth dihitung dari saldo bank tanggal Harian / Actual dikurangi saldo bank tanggal Closing (M-1). Karena membandingkan dua snapshot saldo, hasilnya dapat berbeda dari akumulasi transaksi realisasi, restruck / top up, pelunasan, dan angsuran selama periode.</p>
            </div>
        </div>
    </div>

    <button type="button" onclick="exportExcelRekap()" class="rkg-export-btn flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-emerald-700 disabled:cursor-wait disabled:opacity-70 md:h-10 md:w-10" title="Download Excel" aria-label="Download Excel">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 3v12"></path>
            <path d="m7 10 5 5 5-5"></path>
            <path d="M5 20h14"></path>
        </svg>
    </button>
</div>
