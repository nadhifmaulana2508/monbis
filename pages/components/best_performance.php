<div class="dashboard-panel bg-white p-4 md:p-6 rounded-xl md:rounded-3xl shadow-sm border border-gray-100">
  <div class="mb-4 md:mb-5 border-b border-gray-200 pb-3">
    <h2 class="dashboard-section-heading text-gray-900">Peringkat cabang &amp; AO</h2>
    <p class="text-[11px] md:text-xs text-gray-500 mt-1">Realisasi, NPL, dan rasio pembayaran</p>
  </div>

  <div class="dashboard-rank-grid grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-x-5 gap-y-6">
    <section class="dashboard-rank-group dashboard-rank--branch min-w-0">
      <h3 class="dashboard-rank-title mb-3 md:mb-4 text-xs md:text-sm">Realisasi tertinggi per cabang</h3>
      <div id="best_realisasi" class="space-y-3"></div>
    </section>

    <section class="dashboard-rank-group dashboard-rank--npl min-w-0">
      <h3 class="dashboard-rank-title mb-3 md:mb-4 text-xs md:text-sm">NPL terendah</h3>
      <div id="best_npl" class="space-y-3"></div>
    </section>

    <section class="dashboard-rank-group dashboard-rank--decline min-w-0">
      <h3 class="dashboard-rank-title mb-3 md:mb-4 text-xs md:text-sm">Penurunan NPL terbesar</h3>
      <div id="best_npl_turun" class="space-y-3"></div>
    </section>

    <section class="dashboard-rank-group dashboard-rank--ao min-w-0">
      <h3 class="dashboard-rank-title mb-3 md:mb-4 text-xs md:text-sm">Realisasi tertinggi per AO</h3>
      <div id="best_realisasi_ao" class="space-y-3"></div>
    </section>

    <section class="dashboard-rank-group dashboard-rank--rr min-w-0">
      <h3 class="dashboard-rank-title mb-3 md:mb-4 text-xs md:text-sm">Rasio pembayaran tertinggi</h3>
      <div id="best_rr" class="space-y-3"></div>
    </section>

    <aside class="dashboard-rank-group dashboard-rank--insights min-w-0">
      <div class="dashboard-insights-card h-full border p-4 md:p-5">
        <h3 class="dashboard-rank-title mb-3 md:mb-4 text-sm">Sorotan utama</h3>
        <div id="dynamic_insights" class="space-y-3 md:space-y-4 text-[11px] md:text-sm text-gray-600 font-medium"></div>
      </div>
    </aside>
  </div>
</div>
