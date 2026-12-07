<div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-12 xl:grid-cols-10 items-stretch h-auto lg:h-[400px] gap-3 md:gap-4 overflow-x-hidden">
  
  <div class="dashboard-panel dashboard-chart-panel min-w-0 min-h-0 h-[360px] sm:h-[380px] lg:h-full overflow-hidden bg-white p-4 md:p-5 rounded-xl md:rounded-3xl shadow-sm border border-gray-100 lg:col-span-3 xl:col-span-2 flex flex-col">
    <h3 class="font-semibold text-gray-900 mb-2.5 md:mb-3 border-b border-gray-100 pb-2 text-xs md:text-sm leading-tight shrink-0">
      Realisasi &amp; Run-off
    </h3>
    <div id="box_runoff_realisasi" class="flex-grow min-h-0 mb-3 min-w-0 overflow-x-hidden custom-scrollbar pr-2" data-lenis-prevent></div>
    
    <div class="mt-auto pt-2 md:pt-3 border-t border-gray-50 flex items-center justify-center gap-3 md:gap-4 text-[10px] md:text-[11px] font-medium text-gray-500 shrink-0">
        <div class="flex items-center gap-1 md:gap-1.5">
            <span class="w-2.5 h-1.5 md:w-3 md:h-1.5 rounded-full bg-green-400"></span> Realisasi
        </div>
        <div class="flex items-center gap-1 md:gap-1.5">
            <span class="w-2.5 h-1.5 md:w-3 md:h-1.5 rounded-full bg-red-400"></span> Run Off
        </div>
    </div>
  </div>

  <div class="dashboard-panel dashboard-chart-panel min-w-0 min-h-0 h-[360px] sm:h-[380px] lg:h-full overflow-hidden bg-white p-4 md:p-5 rounded-xl md:rounded-3xl shadow-sm border border-gray-100 lg:col-span-3 xl:col-span-2 flex flex-col">
    <h3 class="font-semibold text-gray-900 mb-2.5 md:mb-3 border-b border-gray-100 pb-2 text-xs md:text-sm leading-tight shrink-0">
      Flow &amp; Recovery NPL
    </h3>
    <div id="box_flow_recovery" class="flex-grow min-h-0 mb-3 min-w-0 overflow-x-hidden custom-scrollbar pr-2" data-lenis-prevent></div>
    
    <div class="mt-auto pt-2 md:pt-3 border-t border-gray-50 flex items-center justify-center gap-3 md:gap-4 text-[10px] md:text-[11px] font-medium text-gray-500 shrink-0">
        <div class="flex items-center gap-1 md:gap-1.5">
            <span class="w-2.5 h-1.5 md:w-3 md:h-1.5 rounded-full bg-red-400"></span> Arus NPL
        </div>
        <div class="flex items-center gap-1 md:gap-1.5">
            <span class="w-2.5 h-1.5 md:w-3 md:h-1.5 rounded-full bg-green-400"></span> Pemulihan
        </div>
    </div>
  </div>

  <div class="dashboard-panel dashboard-chart-panel dashboard-runoff-trend-panel min-w-0 min-h-0 h-[420px] sm:h-[460px] lg:h-full overflow-hidden bg-white p-4 md:p-6 rounded-xl md:rounded-3xl shadow-sm border border-gray-100 sm:col-span-2 lg:col-span-6 xl:col-span-6 relative flex flex-col">
    <div id="loadingChartRunoff" class="absolute inset-0 flex justify-center items-center bg-white bg-opacity-90 z-10 hidden">
       <div class="animate-spin rounded-full h-6 w-6 md:h-8 md:w-8 border-b-2 border-blue-500"></div>
    </div>
    <div class="flex flex-col md:flex-row md:items-center justify-between mb-3 md:mb-4 border-b border-gray-100 pb-2 md:pb-3 shrink-0 gap-2 md:gap-0">
      <div class="min-w-0">
        <h3 class="font-semibold text-gray-900 text-sm md:text-base leading-tight">
          Tren Realisasi &amp; Run-off
        </h3>
        <span class="text-[9px] md:text-xs text-gray-400 font-medium" id="label_runoff_date">Tanggal: -</span>
      </div>
      
      <select id="filter_tren_runoff" class="border border-gray-200 rounded-md px-2 md:px-3 py-1 md:py-1.5 text-[10px] md:text-sm font-semibold text-gray-600 outline-none focus:ring-2 focus:ring-blue-500 cursor-pointer bg-white shadow-sm w-full md:w-auto shrink-0">
          <option value="tahunan">Periode Tahunan</option>
          <option value="bulanan" selected>Periode Bulanan</option>
          <option value="mingguan">Periode Mingguan</option>
          <option value="30_hari">30 Hari Terakhir</option>
          <option value="14_hari">14 Hari Terakhir</option>
          <option value="7_hari">7 Hari Terakhir</option>
      </select>
    </div>
    <div class="relative w-full flex-1 h-full min-h-0">
      <canvas id="canvasTrenRunoff" class="block w-full h-full"></canvas>
    </div>
  </div>

</div>
