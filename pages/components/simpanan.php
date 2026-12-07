<div class="dashboard-panel bg-white p-4 md:p-6 rounded-xl md:rounded-3xl shadow-sm border border-gray-100">
  <div class="mb-4 md:mb-5 border-b border-gray-200 pb-3">
    <h2 class="dashboard-section-heading text-gray-900">Simpanan</h2>
    <p class="text-[11px] md:text-xs text-gray-500 mt-1">Deposito dan tabungan per <span data-simpanan-date="summary">-</span></p>
  </div>
  <div class="space-y-6 md:space-y-8">
    
    <div>
      <h3 class="font-semibold text-gray-900 mb-3 md:mb-4 text-sm">Deposito <span class="font-normal text-gray-500">· <span data-simpanan-date="deposito">-</span></span></h3>
      <div class="dashboard-savings-grid grid grid-cols-2 md:grid-cols-4 gap-4 md:gap-6">
        <div><h3 class="font-semibold text-gray-700 mb-2 md:mb-3 text-[11px] md:text-xs">Saldo tertinggi</h3><div id="list_dep_saldo_top" class="space-y-2 md:space-y-2.5"></div></div>
        <div><h3 class="font-semibold text-gray-700 mb-2 md:mb-3 text-[11px] md:text-xs">Saldo terendah</h3><div id="list_dep_saldo_bot" class="space-y-2 md:space-y-2.5"></div></div>
        <div><h3 class="font-semibold text-green-700 mb-2 md:mb-3 text-[11px] md:text-xs">Dana masuk</h3><div id="list_dep_baru" class="space-y-2 md:space-y-2.5"></div></div>
        <div><h3 class="font-semibold text-red-700 mb-2 md:mb-3 text-[11px] md:text-xs">Dana dicairkan</h3><div id="list_dep_cair" class="space-y-2 md:space-y-2.5"></div></div>
      </div>
    </div>

    <div class="border-t border-gray-200"></div>
    
    <div>
      <h3 class="font-semibold text-gray-900 mb-3 md:mb-4 text-sm">Tabungan <span class="font-normal text-gray-500">· <span data-simpanan-date="tabungan">-</span></span></h3>
      <div class="dashboard-savings-grid grid grid-cols-2 md:grid-cols-4 gap-4 md:gap-6">
        <div><h3 class="font-semibold text-gray-700 mb-2 md:mb-3 text-[11px] md:text-xs">Saldo tertinggi</h3><div id="list_tab_saldo_top" class="space-y-2 md:space-y-2.5"></div></div>
        <div><h3 class="font-semibold text-gray-700 mb-2 md:mb-3 text-[11px] md:text-xs">Saldo terendah</h3><div id="list_tab_saldo_bot" class="space-y-2 md:space-y-2.5"></div></div>
        <div><h3 class="font-semibold text-green-700 mb-2 md:mb-3 text-[11px] md:text-xs">Dana masuk</h3><div id="list_tab_baru" class="space-y-2 md:space-y-2.5"></div></div>
        <div><h3 class="font-semibold text-red-700 mb-2 md:mb-3 text-[11px] md:text-xs">Dana ditarik</h3><div id="list_tab_cair" class="space-y-2 md:space-y-2.5"></div></div>
      </div>
    </div>

  </div>
</div>
