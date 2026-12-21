<style>
  /* --- CUSTOM SCROLLBAR --- */
  .custom-scrollbar::-webkit-scrollbar { height: 6px; width: 6px; }
  .custom-scrollbar::-webkit-scrollbar-track { background: #f8fafc; border-radius: 4px; }
  .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
  .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
  .no-scrollbar::-webkit-scrollbar { display: none; }

  @keyframes scaleUp { from { transform: scale(0.95); opacity: 0; } to { transform: scale(1); opacity: 1; } }
  .animate-scale-up { animation: scaleUp 0.2s ease-out forwards; }

  /* --- MAGIC STICKY TABLE UTAMA (COMPACT & FREEZE) --- */
  #tabelUtama { border-collapse: separate; border-spacing: 0; width:100%; min-width:1060px; table-layout:auto; }
  #tabelUtama th, #tabelUtama td { background-clip: padding-box; background-color: #fff; }
  #tabelUtama .rkg-code-col { width:58px; min-width:58px; max-width:58px; }
  #tabelUtama .rkg-name-col { width:150px; min-width:150px; max-width:150px; }
  #tabelUtama .rkg-balance-col { width:126px; min-width:126px; }
  #tabelUtama .rkg-count-col { width:42px; min-width:42px; }
  #tabelUtama .rkg-amount-col { width:108px; min-width:108px; }
  #tabelUtama .rkg-growth-col { width:112px; min-width:112px; }
  #tabelUtama .rkg-text-left { text-align:left !important; }
  #tabelUtama .rkg-num { text-align:center !important; white-space:nowrap; }
  #tabelUtama .rkg-amount { text-align:right !important; white-space:nowrap; }
  #tabelUtama .rkg-metric { display:flex; min-width:0; flex-direction:column; align-items:flex-end; gap:2px; line-height:1.1; }
  #tabelUtama .rkg-metric strong { display:block; font-size:inherit; font-weight:800; }
  #tabelUtama .rkg-metric small { display:block; color:#64748b; font-size:8px; font-weight:700; line-height:1; }
  #tabelUtama .head-lapis-1 th.rkg-amount-col br,
  #tabelUtama .head-lapis-1 th.rkg-amount-col span.font-semibold { display:none; }
  
  /* Header Lapis 1 & 2 */
  .head-lapis-1 th { height: 54px; background-color: #f1f5f9 !important; color: #1e3a8a; font-weight: 800; position: sticky !important; top: 0 !important; z-index: 40; box-shadow: inset 0 -1px 0 #cbd5e1, inset 0 1px 0 #cbd5e1;}
  .head-lapis-2 th { top: 36px !important; height: 30px; background-color: #f8fafc !important; color: #334155; position: sticky !important; z-index: 40; box-shadow: inset 0 -1px 0 #cbd5e1;}
  
  /* Kolom Freeze Kiri (Header) */
  .head-lapis-1 th.freeze-col-1 { z-index: 60 !important; left: 0 !important; box-shadow: inset -1px -1px 0 #cbd5e1; background-color: #e0f2fe !important; border-top-left-radius: 8px; } 
  .head-lapis-1 th.freeze-col-2 { z-index: 59 !important; left: 0 !important; box-shadow: inset -1px -1px 0 #cbd5e1; background-color: #e0f2fe !important; } 
  
  /* Lapis 3 (Grand Total) - Freeze di bawah Header */
  .mob-row-tot th { top: 54px !important; z-index: 45 !important; height: 38px; box-shadow: inset 0 -2px 0 #93c5fd; background-color: #eff6ff !important; cursor: default; position: sticky !important;}
  .mob-row-tot th.freeze-col-1 { z-index: 62 !important; left: 0 !important; box-shadow: inset -1px -2px 0 #93c5fd; background-color: #dbeafe !important; }
  .mob-row-tot th.freeze-col-2 { z-index: 61 !important; left: 0 !important; box-shadow: inset -1px -2px 0 #93c5fd; background-color: #dbeafe !important; }

  @media (min-width: 768px) {
      .head-lapis-1 th { height: 58px; }
      .head-lapis-2 th { top: 40px !important; height: 34px; }
      .head-lapis-1 th.freeze-col-2 { left: 58px !important; }
      .mob-row-tot th { top: 58px !important; height: 42px; }
      .mob-row-tot th.freeze-col-2 { left: 58px !important; }
  }

  /* Freeze Kiri (Body) */
  #bodyUtama td { position: relative; z-index: 10 !important; }
  #bodyUtama td.freeze-col-1 { position: sticky !important; left: 0 !important; z-index: 30 !important; background-color: #ffffff !important; box-shadow: inset -1px 0 0 #e2e8f0; font-weight: bold; }
  #bodyUtama td.freeze-col-2 { position: sticky !important; left: 0 !important; z-index: 29 !important; background-color: #ffffff !important; box-shadow: inset -1px 0 0 #e2e8f0; font-weight: bold; }
  @media (min-width: 768px) { #bodyUtama td.freeze-col-2 { left: 58px !important; } }

  /* Hover Effects */
  .cell-hover:hover { background-color: #e0f2fe !important; cursor: pointer; transform: scale(1.05); transition: 0.1s; z-index: 35 !important; position: relative; box-shadow: 0 4px 10px rgba(0,0,0,0.1); border: 1px solid #3b82f6; border-radius: 6px; }
  #bodyUtama tr:hover td { background-color: #f8fafc !important; }
  #bodyUtama tr:hover td.freeze-col-1, #bodyUtama tr:hover td.freeze-col-2 { filter: brightness(0.98); background-color: #f8fafc !important;}

  /* --- STYLING UNTUK FORM FILTER --- */
  .inp { border:1px solid #cbd5e1; border-radius:6px; padding:0 8px; font-size:10px; background:#fff; outline:none; transition: border 0.2s; width: 100%; height: 32px;}
  .inp:focus { border-color:#2563eb; box-shadow:0 0 0 3px rgba(37,99,235,0.1); }
  .inp:disabled { background-color: #f8fafc; color: #94a3b8; cursor: not-allowed; border-color: #e2e8f0; }
  select.inp { appearance: none; background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e"); background-repeat: no-repeat; background-position: right 0.5rem center; background-size: 1em; padding-right: 1.5rem; }
  .lbl { font-size:9px; color:#475569; font-weight:800; margin-bottom:2px; text-transform:uppercase; letter-spacing:0.05em; display:block; white-space: nowrap;}
  @media (min-width: 768px) { .lbl { font-size:10px; } .inp { border-radius: 8px; padding:0 10px; font-size:12px; height: 36px;} select.inp { padding-right: 2rem; } }
  .field { display:flex; flex-direction:column; min-width: 0; }
  .btn-icon { display:inline-flex; align-items:center; justify-content:center; border:none; cursor:pointer; transition: transform 0.2s; height: 32px; border-radius: 6px;}
  @media (min-width: 768px) { .btn-icon { height: 36px; border-radius: 8px; } }
  .btn-icon:hover:not(:disabled) { transform:translateY(-1px); box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); }
  input[type="date"]::-webkit-inner-spin-button, input[type="date"]::-webkit-calendar-picker-indicator { display: none; -webkit-appearance: none; }
  input[type="date"] { -moz-appearance: textfield; }

  #realisasiGrowthPage,
  #realisasiGrowthPage * { font-family:Roboto, Arial, sans-serif; }
  #realisasiGrowthPage { min-height:100%; box-sizing:border-box; }
  #realisasiGrowthPage .rkg-table-scroll,
  #modalDetailReal .custom-scrollbar { scrollbar-width:thin; scrollbar-color:#cbd5e1 transparent; }
  #realisasiGrowthPage .rkg-table-scroll::-webkit-scrollbar,
  #modalDetailReal .custom-scrollbar::-webkit-scrollbar { width:4px; height:4px; }
  #realisasiGrowthPage .rkg-table-scroll::-webkit-scrollbar-track,
  #modalDetailReal .custom-scrollbar::-webkit-scrollbar-track { background:transparent; }
  #realisasiGrowthPage .rkg-table-scroll::-webkit-scrollbar-thumb,
  #modalDetailReal .custom-scrollbar::-webkit-scrollbar-thumb { background:#cbd5e1; border-radius:999px; }
  #realisasiGrowthPage .rkg-page-header { min-height:66px; }
  #realisasiGrowthPage .rkg-page-header__icon { flex:0 0 auto; }
  #realisasiGrowthPage .rkg-title-info { overflow:visible; }
  #realisasiGrowthPage .rkg-info-toggle {
    display:inline-flex; flex:0 0 auto; width:20px; height:20px; align-items:center; justify-content:center;
    padding:0; border:0; border-radius:999px; background:transparent; color:#2563eb; cursor:pointer;
  }
  #realisasiGrowthPage .rkg-info-toggle svg { width:18px; height:18px; }
  #realisasiGrowthPage .rkg-info-toggle:hover { background:#eff6ff; }
  #realisasiGrowthPage .rkg-info-toggle:focus-visible { outline:2px solid #60a5fa; outline-offset:2px; }
  #realisasiGrowthPage .rkg-info-popover {
    position:absolute; z-index:80; top:calc(100% + 8px); left:0; width:min(360px, calc(100vw - 40px));
    padding:12px 14px; border:1px solid #dbe4f0; border-radius:12px; background:#fff; color:#334155;
    box-shadow:0 16px 34px rgba(15,23,42,.16); font-size:12px; line-height:1.55;
  }
  #realisasiGrowthPage .rkg-info-popover.hidden { display:none; }
  #realisasiGrowthPage .rkg-info-popover strong { display:block; margin-bottom:4px; color:#0f172a; font-size:12px; }
  #realisasiGrowthPage .rkg-info-popover p { margin:0; }
  #modalDetailReal .rkg-detail-status {
    display:inline-flex; align-items:center; justify-content:center; white-space:nowrap;
    border:1px solid; border-radius:999px; padding:2px 8px; font-size:8px; font-weight:800; letter-spacing:.03em;
  }
  #modalDetailReal .rkg-detail-status--topup { border-color:#a7f3d0; background:#ecfdf5; color:#047857; }
  #modalDetailReal .rkg-detail-status--new { border-color:#bfdbfe; background:#eff6ff; color:#1d4ed8; }
  #modalDetailReal .rkg-detail-status--restruct { border-color:#ddd6fe; background:#f5f3ff; color:#6d28d9; }
  #realisasiGrowthPage .rkg-table-scroll { overscroll-behavior:contain; }

  @keyframes rkg-skeleton-shimmer {
    from { background-position:100% 0; }
    to { background-position:-100% 0; }
  }
  .rkg-skeleton-stack { display:flex; flex-direction:column; align-items:flex-end; gap:4px; min-width:0; }
  .rkg-skeleton-stack--left { align-items:flex-start; }
  .rkg-skeleton-stack--center { align-items:center; }
  .rkg-skeleton-bar {
    display:block;
    height:8px;
    border-radius:4px;
    background:linear-gradient(90deg,#e2e8f0 25%,#f1f5f9 50%,#e2e8f0 75%);
    background-size:200% 100%;
    animation:rkg-skeleton-shimmer 1.35s ease-in-out infinite;
  }
  .rkg-skeleton-bar--long { width:78%; }
  .rkg-skeleton-bar--value { width:64%; }
  .rkg-skeleton-bar--value-short { width:46%; }
  .rkg-skeleton-bar--name { width:82%; }
  .rkg-skeleton-bar--name-short { width:60%; }
  .rkg-skeleton-bar--short { width:36%; }
  .rkg-skeleton-bar--tiny { width:26%; height:6px; }
  #bodyUtama > tr.rkg-skeleton-row > td { height:38px; background:#fff; }
  #bodyModalDetail > tr.rkg-skeleton-row > td { height:42px; }
  @media (min-width:768px) {
    #bodyUtama > tr.rkg-skeleton-row > td { height:42px; }
    #bodyModalDetail > tr.rkg-skeleton-row > td { height:48px; }
  }
  @media (prefers-reduced-motion:reduce) {
    .rkg-skeleton-bar { animation:none; }
  }

  :root[data-monbis-theme="dark"] #realisasiGrowthPage .bg-white,
  :root[data-monbis-theme="dark"] #modalDetailReal .bg-white { background:#111827 !important; }
  :root[data-monbis-theme="dark"] #realisasiGrowthPage .bg-slate-50,
  :root[data-monbis-theme="dark"] #modalDetailReal .bg-slate-50 { background:#0f172a !important; }
  :root[data-monbis-theme="dark"] #realisasiGrowthPage .text-slate-900,
  :root[data-monbis-theme="dark"] #realisasiGrowthPage .text-slate-800,
  :root[data-monbis-theme="dark"] #realisasiGrowthPage .text-slate-700,
  :root[data-monbis-theme="dark"] #modalDetailReal .text-slate-900,
  :root[data-monbis-theme="dark"] #modalDetailReal .text-slate-800,
  :root[data-monbis-theme="dark"] #modalDetailReal .text-slate-700 { color:#f8fafc !important; }
  :root[data-monbis-theme="dark"] #realisasiGrowthPage .text-slate-600,
  :root[data-monbis-theme="dark"] #realisasiGrowthPage .text-slate-500,
  :root[data-monbis-theme="dark"] #modalDetailReal .text-slate-600,
  :root[data-monbis-theme="dark"] #modalDetailReal .text-slate-500 { color:#94a3b8 !important; }
  :root[data-monbis-theme="dark"] #realisasiGrowthPage .border-slate-200,
  :root[data-monbis-theme="dark"] #realisasiGrowthPage .border-slate-100,
  :root[data-monbis-theme="dark"] #modalDetailReal .border-slate-200,
  :root[data-monbis-theme="dark"] #modalDetailReal .border-slate-100 { border-color:#334155 !important; }
  :root[data-monbis-theme="dark"] #realisasiGrowthPage #tabelUtama th,
  :root[data-monbis-theme="dark"] #realisasiGrowthPage #tabelUtama td { background-color:#111827 !important; }
  :root[data-monbis-theme="dark"] #realisasiGrowthPage .head-lapis-1 th,
  :root[data-monbis-theme="dark"] #realisasiGrowthPage .head-lapis-2 th { background-color:#172554 !important; color:#dbeafe !important; }
  :root[data-monbis-theme="dark"] #realisasiGrowthPage .mob-row-tot th { background-color:#1e3a8a !important; color:#dbeafe !important; }
  :root[data-monbis-theme="dark"] #realisasiGrowthPage #bodyUtama tr:hover td { background-color:#1f2937 !important; }
  :root[data-monbis-theme="dark"] #realisasiGrowthPage .rkg-info-toggle { color:#93c5fd; }
  :root[data-monbis-theme="dark"] #realisasiGrowthPage .rkg-info-toggle:hover { background:#1e293b; }
  :root[data-monbis-theme="dark"] #realisasiGrowthPage .rkg-info-popover { border-color:#334155; background:#111827; color:#cbd5e1; }
  :root[data-monbis-theme="dark"] #realisasiGrowthPage .rkg-info-popover strong { color:#f8fafc; }
  :root[data-monbis-theme="dark"] #modalDetailReal .rkg-detail-status--topup { border-color:#065f46; background:#052e2b; color:#6ee7b7; }
  :root[data-monbis-theme="dark"] #modalDetailReal .rkg-detail-status--new { border-color:#1e40af; background:#172554; color:#93c5fd; }
  :root[data-monbis-theme="dark"] #modalDetailReal .rkg-detail-status--restruct { border-color:#5b21b6; background:#2e1065; color:#c4b5fd; }

  @media (max-width:640px) {
    #realisasiGrowthPage { padding:10px !important; gap:10px; }
    #realisasiGrowthPage .rkg-page-header { min-height:58px; padding:10px 12px; }
    #realisasiGrowthPage > .flex-1 { min-height:430px; }
    #tabelUtama { min-width:1010px; }
    #tabelUtama .rkg-code-col { width:50px; min-width:50px; max-width:50px; }
    #tabelUtama .rkg-name-col { width:112px; min-width:112px; max-width:112px; }
    #tabelUtama .rkg-balance-col { width:108px; min-width:108px; }
    #tabelUtama .rkg-count-col { width:36px; min-width:36px; }
    #tabelUtama .rkg-amount-col { width:94px; min-width:94px; }
    #tabelUtama .rkg-growth-col { width:100px; min-width:100px; }
    #tabelUtama .rkg-metric small { font-size:7px; }
  }

  /* Neutral report header and total, matching the NPL table palette. */
  #realisasiGrowthPage #tabelUtama thead th {
    background:#f4f4f5 !important;
    color:#52525b !important;
    border-color:#e4e4e7 !important;
    box-shadow:0 1px 0 #e4e4e7 !important;
  }
  #realisasiGrowthPage #tabelUtama thead tr.head-lapis-1 th {
    border-bottom:2px solid #d4d4d8 !important;
  }
  #realisasiGrowthPage #tabelUtama thead tr.head-lapis-1 th[onclick]:hover,
  #modalDetailReal #tableExportMob thead th[onclick]:hover {
    background:#e4e4e7 !important;
  }
  #realisasiGrowthPage #tabelUtama thead tr#rowTotalAtas th {
    background:#f4f4f5 !important;
    color:#18181b !important;
    border-top:1px solid #e4e4e7 !important;
    border-bottom:1px solid #e4e4e7 !important;
    box-shadow:0 4px 8px rgba(15,23,42,.05) !important;
  }
  #realisasiGrowthPage #tabelUtama thead th.freeze-col-1,
  #realisasiGrowthPage #tabelUtama thead th.freeze-col-2 {
    box-shadow:inset -1px 0 0 #e4e4e7, 0 1px 0 #e4e4e7 !important;
  }
  #realisasiGrowthPage #tabelUtama thead tr#rowTotalAtas th.freeze-col-1,
  #realisasiGrowthPage #tabelUtama thead tr#rowTotalAtas th.freeze-col-2 {
    box-shadow:inset -1px 0 0 #e4e4e7, 0 4px 8px rgba(15,23,42,.05) !important;
  }
  #realisasiGrowthPage #bodyUtama > tr > td:not(:last-child) { color:#334155 !important; }
  #realisasiGrowthPage #tabelUtama thead tr#rowTotalAtas > th:not(:last-child) { color:#18181b !important; }
  #realisasiGrowthPage #bodyUtama > tr > td:not(:last-child) .rkg-metric small { color:#334155 !important; }
  #realisasiGrowthPage #tabelUtama thead tr#rowTotalAtas > th:not(:last-child) .rkg-metric small { color:#18181b !important; }
  #realisasiGrowthPage #bodyUtama > tr > td:last-child.text-blue-700,
  #realisasiGrowthPage #tabelUtama thead tr#rowTotalAtas > th:last-child.text-blue-800 { color:#15803d !important; }
  #realisasiGrowthPage #bodyUtama > tr > td:last-child.text-red-600,
  #realisasiGrowthPage #tabelUtama thead tr#rowTotalAtas > th:last-child.text-red-700 { color:#dc2626 !important; }

  #modalDetailReal #tableExportMob thead th {
    background:#f4f4f5 !important;
    color:#52525b !important;
    border-color:#d4d4d8 !important;
    box-shadow:0 1px 0 #e4e4e7;
    vertical-align:middle;
  }
  #modalDetailReal #bodyModalDetail > tr > td {
    border-color:#e4e4e7 !important;
  }
  #modalDetailReal #bodyModalDetail > tr:nth-child(even) > td {
    background-color:#f8fafc;
  }
  #modalDetailReal #bodyModalDetail > tr:hover > td {
    background-color:#f1f5f9 !important;
  }

  :root[data-monbis-theme="dark"] #realisasiGrowthPage #tabelUtama thead th,
  :root[data-monbis-theme="dark"] #realisasiGrowthPage #tabelUtama thead tr.head-lapis-1 th {
    background:#1f2937 !important;
    color:#e2e8f0 !important;
    border-color:#475569 !important;
    box-shadow:0 1px 0 #475569 !important;
  }
  :root[data-monbis-theme="dark"] #realisasiGrowthPage #tabelUtama thead tr.head-lapis-1 th[onclick]:hover,
  :root[data-monbis-theme="dark"] #modalDetailReal #tableExportMob thead th[onclick]:hover {
    background:#273244 !important;
  }
  :root[data-monbis-theme="dark"] #realisasiGrowthPage #tabelUtama thead tr#rowTotalAtas th {
    background:#1b2638 !important;
    color:#f4f4f5 !important;
    border-color:#475569 !important;
    box-shadow:0 4px 8px rgba(0,0,0,.18) !important;
  }
  :root[data-monbis-theme="dark"] #realisasiGrowthPage #tabelUtama thead th.freeze-col-1,
  :root[data-monbis-theme="dark"] #realisasiGrowthPage #tabelUtama thead th.freeze-col-2 {
    box-shadow:inset -1px 0 0 #475569, 0 1px 0 #475569 !important;
  }
  :root[data-monbis-theme="dark"] #realisasiGrowthPage #tabelUtama thead tr#rowTotalAtas th.freeze-col-1,
  :root[data-monbis-theme="dark"] #realisasiGrowthPage #tabelUtama thead tr#rowTotalAtas th.freeze-col-2 {
    box-shadow:inset -1px 0 0 #475569, 0 4px 8px rgba(0,0,0,.18) !important;
  }
  :root[data-monbis-theme="dark"] #realisasiGrowthPage #bodyUtama > tr > td {
    background-color:#111827 !important;
    color:#cbd5e1 !important;
    border-color:#263244 !important;
  }
  :root[data-monbis-theme="dark"] #realisasiGrowthPage #bodyUtama > tr:nth-child(even) > td {
    background-color:#151e2d !important;
  }
  :root[data-monbis-theme="dark"] #realisasiGrowthPage #bodyUtama > tr:hover > td,
  :root[data-monbis-theme="dark"] #realisasiGrowthPage #bodyUtama > tr:hover > td.freeze-col-1,
  :root[data-monbis-theme="dark"] #realisasiGrowthPage #bodyUtama > tr:hover > td.freeze-col-2 {
    background-color:#1f2937 !important;
  }
  :root[data-monbis-theme="dark"] #realisasiGrowthPage #bodyUtama > tr > td:not(:last-child) { color:#cbd5e1 !important; }
  :root[data-monbis-theme="dark"] #realisasiGrowthPage #tabelUtama thead tr#rowTotalAtas > th:not(:last-child) { color:#f4f4f5 !important; }
  :root[data-monbis-theme="dark"] #realisasiGrowthPage #bodyUtama > tr > td:not(:last-child) .rkg-metric small { color:#cbd5e1 !important; }
  :root[data-monbis-theme="dark"] #realisasiGrowthPage #tabelUtama thead tr#rowTotalAtas > th:not(:last-child) .rkg-metric small { color:#f4f4f5 !important; }
  :root[data-monbis-theme="dark"] #realisasiGrowthPage #bodyUtama > tr > td:last-child.text-blue-700,
  :root[data-monbis-theme="dark"] #realisasiGrowthPage #tabelUtama thead tr#rowTotalAtas > th:last-child.text-blue-800 { color:#4ade80 !important; }
  :root[data-monbis-theme="dark"] #realisasiGrowthPage #bodyUtama > tr > td:last-child.text-red-600,
  :root[data-monbis-theme="dark"] #realisasiGrowthPage #tabelUtama thead tr#rowTotalAtas > th:last-child.text-red-700 { color:#f87171 !important; }

  :root[data-monbis-theme="dark"] #modalDetailReal > .relative,
  :root[data-monbis-theme="dark"] #modalDetailReal > .relative > div:first-of-type,
  :root[data-monbis-theme="dark"] #modalDetailReal > .relative > div:last-of-type {
    background:#111827 !important;
    border-color:#334155 !important;
  }
  :root[data-monbis-theme="dark"] #modalDetailReal .bg-slate-50 { background:#0f172a !important; }
  :root[data-monbis-theme="dark"] .rkg-skeleton-bar {
    background:linear-gradient(90deg,#334155 25%,#475569 50%,#334155 75%);
    background-size:200% 100%;
  }
  :root[data-monbis-theme="dark"] #bodyUtama > tr.rkg-skeleton-row > td,
  :root[data-monbis-theme="dark"] #bodyModalDetail > tr.rkg-skeleton-row > td { background:#111827 !important; }
  :root[data-monbis-theme="dark"] #modalDetailReal .inp,
  :root[data-monbis-theme="dark"] #modalDetailReal #search_nasabah {
    background-color:#0f172a !important;
    color:#f4f4f5 !important;
    border-color:#475569 !important;
  }
  :root[data-monbis-theme="dark"] #modalDetailReal #search_nasabah::placeholder { color:#94a3b8 !important; }
  :root[data-monbis-theme="dark"] #modalDetailReal #tableExportMob {
    background:#111827 !important;
    border-color:#334155 !important;
  }
  :root[data-monbis-theme="dark"] #modalDetailReal #tableExportMob thead th {
    background:#1f2937 !important;
    color:#e2e8f0 !important;
    border-color:#475569 !important;
    box-shadow:0 1px 0 #475569;
  }
  :root[data-monbis-theme="dark"] #modalDetailReal #bodyModalDetail > tr > td {
    background-color:#111827 !important;
    color:#cbd5e1 !important;
    border-color:#263244 !important;
  }
  :root[data-monbis-theme="dark"] #modalDetailReal #bodyModalDetail > tr:nth-child(even) > td { background-color:#151e2d !important; }
  :root[data-monbis-theme="dark"] #modalDetailReal #bodyModalDetail > tr:hover > td { background-color:#1f2937 !important; }
  :root[data-monbis-theme="dark"] #modalDetailReal #bodyModalDetail .text-blue-700,
  :root[data-monbis-theme="dark"] #modalDetailReal #bodyModalDetail .text-blue-600 { color:#93c5fd !important; }
  :root[data-monbis-theme="dark"] #modalDetailReal #pageInfoDetail { background:#1f2937 !important; color:#cbd5e1 !important; }
  :root[data-monbis-theme="dark"] #modalDetailReal #btnPrevDetail,
  :root[data-monbis-theme="dark"] #modalDetailReal #btnNextDetail {
    background:#1f2937 !important;
    color:#e2e8f0 !important;
    border-color:#475569 !important;
  }
  :root[data-monbis-theme="dark"] #modalDetailReal #btnPrevDetail:hover,
  :root[data-monbis-theme="dark"] #modalDetailReal #btnNextDetail:hover { background:#334155 !important; }

  /* Use one soft grid color and weight across the rekap and detail tables. */
  #realisasiGrowthPage > .flex-1,
  #modalDetailReal #tableExportMob { border-color:#e4e4e7 !important; }
  #realisasiGrowthPage #tabelUtama thead th,
  #realisasiGrowthPage #bodyUtama > tr > td,
  #modalDetailReal #tableExportMob thead th,
  #modalDetailReal #bodyModalDetail > tr > td {
    border-right:1px solid #e4e4e7 !important;
    border-bottom:1px solid #e4e4e7 !important;
  }
  #realisasiGrowthPage #tabelUtama thead tr.head-lapis-1 th,
  #realisasiGrowthPage #tabelUtama thead tr#rowTotalAtas th {
    border-bottom-width:1px !important;
  }
  #realisasiGrowthPage #tabelUtama thead tr#rowTotalAtas th { border-top:1px solid #e4e4e7 !important; }
  #realisasiGrowthPage #tabelUtama thead th,
  #modalDetailReal #tableExportMob thead th { box-shadow:none !important; }
  #realisasiGrowthPage #tabelUtama thead th.freeze-col-1,
  #realisasiGrowthPage #tabelUtama thead th.freeze-col-2,
  #realisasiGrowthPage #bodyUtama td.freeze-col-1,
  #realisasiGrowthPage #bodyUtama td.freeze-col-2 { box-shadow:none !important; }
  #realisasiGrowthPage #tabelUtama thead tr#rowTotalAtas th.freeze-col-1,
  #realisasiGrowthPage #tabelUtama thead tr#rowTotalAtas th.freeze-col-2 { box-shadow:none !important; }

  :root[data-monbis-theme="dark"] #realisasiGrowthPage > .flex-1,
  :root[data-monbis-theme="dark"] #modalDetailReal #tableExportMob { border-color:#334155 !important; }
  :root[data-monbis-theme="dark"] #realisasiGrowthPage #tabelUtama thead th,
  :root[data-monbis-theme="dark"] #realisasiGrowthPage #bodyUtama > tr > td,
  :root[data-monbis-theme="dark"] #modalDetailReal #tableExportMob thead th,
  :root[data-monbis-theme="dark"] #modalDetailReal #bodyModalDetail > tr > td {
    border-right:1px solid #334155 !important;
    border-bottom:1px solid #334155 !important;
  }
  :root[data-monbis-theme="dark"] #realisasiGrowthPage #tabelUtama thead tr.head-lapis-1 th,
  :root[data-monbis-theme="dark"] #realisasiGrowthPage #tabelUtama thead tr#rowTotalAtas th {
    border-bottom-width:1px !important;
  }
  :root[data-monbis-theme="dark"] #realisasiGrowthPage #tabelUtama thead tr#rowTotalAtas th {
    border-right:1px solid #334155 !important;
    border-top:1px solid #334155 !important;
    border-bottom:1px solid #334155 !important;
  }
  :root[data-monbis-theme="dark"] #realisasiGrowthPage #tabelUtama thead th,
  :root[data-monbis-theme="dark"] #modalDetailReal #tableExportMob thead th { box-shadow:none !important; }
  :root[data-monbis-theme="dark"] #realisasiGrowthPage #tabelUtama thead th.freeze-col-1,
  :root[data-monbis-theme="dark"] #realisasiGrowthPage #tabelUtama thead th.freeze-col-2,
  :root[data-monbis-theme="dark"] #realisasiGrowthPage #bodyUtama td.freeze-col-1,
  :root[data-monbis-theme="dark"] #realisasiGrowthPage #bodyUtama td.freeze-col-2 { box-shadow:none !important; }
  :root[data-monbis-theme="dark"] #realisasiGrowthPage #tabelUtama thead tr#rowTotalAtas th.freeze-col-1,
  :root[data-monbis-theme="dark"] #realisasiGrowthPage #tabelUtama thead tr#rowTotalAtas th.freeze-col-2 { box-shadow:none !important; }
</style>
