<div class="dashboard-header flex items-start justify-between mb-2 md:mb-3 gap-3">
  <div class="min-w-0">
    <h1 class="text-xl md:text-3xl font-semibold text-gray-900 tracking-tight">Ringkasan Portofolio</h1>
    <p id="dashboardFilterSummary" class="text-[11px] md:text-xs text-gray-500 mt-1 leading-relaxed" aria-live="polite">Memuat tanggal dan cakupan data...</p>
  </div>
  <div class="dashboard-header__tools">
    <button type="button" id="btnToggleFilter" class="dashboard-navbar-filter-toggle" aria-label="Buka filter dashboard" title="Buka filter dashboard" aria-expanded="false" aria-controls="formFilterMaster">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M21 4h-7m-4 0H3m18 8h-9m-4 0H3m18 8h-5m-4 0H3"></path>
        <path d="M14 2v4M8 10v4M16 18v4"></path>
      </svg>
    </button>
    <form id="formFilterMaster" class="dashboard-navbar-filter hidden flex-col" aria-label="Filter dashboard">
      <div class="dashboard-navbar-filter__head">
        <strong class="dashboard-navbar-filter__title">Filter dashboard</strong>
        <div class="dashboard-navbar-filter__head-actions">
          <button type="submit" id="btnApplyDashboardFilter" class="dashboard-navbar-filter__submit" aria-label="Cari dan terapkan filter" title="Terapkan filter">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="6.5"></circle><path d="m16 16 4.5 4.5"></path></svg>
          </button>
          <button type="button" id="btnCloseFilter" class="dashboard-navbar-filter__close" aria-label="Tutup filter" title="Tutup filter">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"></path></svg>
          </button>
        </div>
      </div>
      <div class="dashboard-navbar-filter__fields">
        <div class="dashboard-navbar-filter__field">
          <label for="filter_closing">Closing M-1</label>
          <input type="date" id="filter_closing" onclick="this.showPicker && this.showPicker()">
        </div>
        <div class="dashboard-navbar-filter__field">
          <label for="filter_harian">Harian / Actual</label>
          <input type="date" id="filter_harian" onclick="this.showPicker && this.showPicker()">
        </div>
        <div class="dashboard-navbar-filter__field">
          <label for="filter_nominal">Basis Nominal</label>
          <select id="filter_nominal">
            <option value="saldo_bank" selected>Saldo Bank</option>
            <option value="baki_debet">Baki Debet</option>
          </select>
        </div>
        <div class="dashboard-navbar-filter__field">
          <label for="filter_kantor_search">Area / Cabang</label>
          <div id="dashboardKantorCombo" class="dashboard-kantor-combobox" hidden>
            <input type="search" id="filter_kantor_search" placeholder="Cari kantor atau kode..." autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="filter_kantor_options" aria-label="Cari kantor atau kode">
            <div id="filter_kantor_options" class="dashboard-kantor-combobox__options" role="listbox" aria-label="Hasil kantor" hidden></div>
          </div>
          <select id="filter_kantor" aria-label="Area / Cabang" data-monbis-global-area></select>
        </div>
      </div>
    </form>
  </div>
</div>
