<style>
  /* Custom Scrollbar */
  #mobPage { font-family:'Roboto', Arial, sans-serif; }
  #mobHeaderCard { padding-bottom:6px !important; }
  .custom-scrollbar { scrollbar-width:thin; scrollbar-color:#cbd5e1 transparent; }
  .custom-scrollbar::-webkit-scrollbar { height: 4px; width: 4px; }
  .custom-scrollbar::-webkit-scrollbar-track { background: #f8fafc; border-radius: 4px; }
  .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
  .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
  .no-scrollbar::-webkit-scrollbar { display: none; }
  .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

  /* Animasi Modal */
  @keyframes scaleUp { from { transform: scale(0.95); opacity: 0; } to { transform: scale(1); opacity: 1; } }
  .animate-scale-up { animation: scaleUp 0.2s ease-out forwards; }

  /* ========================================================
     🔥 MAGIC STICKY TABLE UTAMA (COMPACT) 🔥
     ======================================================== */
  #tabelMob { border-collapse: separate; border-spacing: 0; }
  #tabelMob th, #tabelMob td { background-clip: padding-box; background-color: #fff; }
  
  #tabelMob thead th { position: sticky !important; z-index: 40; box-shadow: inset 0 -1px 0 #cbd5e1, inset 0 1px 0 #cbd5e1; }

  /* Hanya kolom MOB/FPD yang tetap terlihat saat tabel digeser horizontal. */
  .mob-col-bulan-real { display:none !important; }
  .mob-sticky-mob { position:sticky !important; left:0 !important; z-index:45 !important; box-shadow:2px 0 5px -3px rgba(15,23,42,.35); }
  #tabelMob thead .mob-sticky-mob { z-index:62 !important; background-color:#e0f2fe !important; }
  #rowTotalMobAtas .mob-sticky-mob { z-index:63 !important; background-color:#dbeafe !important; }
  
  .mob-row-1 th { top: 0 !important; height: 36px; background-color: #f1f5f9 !important; color: #1e3a8a; font-weight: 800; }
  .mob-row-2 th { top: 36px !important; height: 30px; background-color: #f8fafc !important; color: #334155; }
  .mob-row-1 th.sticky-left { z-index: 60 !important; left: 0 !important; box-shadow: inset -1px -1px 0 #cbd5e1; background-color: #e0f2fe !important; border-top-left-radius: 8px; } 
  
  .mob-row-tot th { top: 66px !important; z-index: 45 !important; height: 38px; box-shadow: inset 0 -2px 0 #93c5fd; background-color: #eff6ff !important; cursor: default; }
  .mob-row-tot th.sticky-left { z-index: 62 !important; left: 0 !important; box-shadow: inset -1px -2px 0 #93c5fd; background-color: #dbeafe !important; }

  @media (min-width: 768px) {
      .mob-row-1 th { height: 40px; }
      .mob-row-2 th { top: 40px !important; height: 34px; }
      .mob-row-tot th { top: 74px !important; height: 42px; }
  }

  #bodyMatrix td { position: relative; z-index: 10 !important; }
  .sticky-left { position: sticky !important; left: 0 !important; }
  #bodyMatrix td.sticky-left { z-index: 30 !important; background-color: #ffffff !important; box-shadow: inset -1px 0 0 #e2e8f0; font-weight: bold; }
  #bodyMatrix td.mob-sticky-mob { z-index:31 !important; background-color:#eff6ff !important; }
  
  .cell-hover:hover { background-color: #e0f2fe !important; cursor: pointer; transform: scale(1.05); transition: 0.1s; z-index: 35 !important; position: relative; box-shadow: 0 4px 10px rgba(0,0,0,0.1); border: 1px solid #3b82f6; border-radius: 6px; }
  #bodyMatrix tr:hover td { background-color: #f8fafc !important; }
  #bodyMatrix tr:hover td.mob-sticky-mob { background-color:#eff6ff !important; }
  #bodyMatrix tr:hover td.sticky-left { background-color: #f8fafc !important; filter: brightness(0.98); }

  /* ========================================================
     🔥 TABEL MODAL DETAIL MOB 🔥
     ======================================================== */
  #tableExportMob { border-collapse: separate; border-spacing: 0; }
  #tableExportMob th, #tableExportMob td { background-clip: padding-box; background-color: #fff; }
  
  #tableExportMob thead th { height: 40px; background-color: #f1f5f9 !important; box-shadow: inset 0 -1px 0 #cbd5e1, 0 1px 0 #cbd5e1; top: 0 !important; position: sticky !important; z-index: 40 !important; color: #475569; }
  #mobModalDetailScroll { position:relative; z-index:0; min-height:0; padding-top:0 !important; isolation:isolate; overscroll-behavior:contain; }
  #mobModalDetailScroll #tableExportMob thead th { top:0 !important; z-index:80 !important; background:#f4f4f5 !important; background-clip:border-box !important; }
  #mobModalDetailScroll #bodyModalDetail td { z-index:1 !important; }
  #mobModalDetailScroll #bodyModalDetail td.mob-detail-identity { --mob-sticky-bg:#fff; z-index:50 !important; background:var(--mob-sticky-bg) !important; background-clip:border-box !important; box-shadow:2px 0 5px -3px rgba(15,23,42,.22) !important; isolation:isolate; }
  #mobModalDetailScroll #bodyModalDetail td.mob-detail-identity::before,
  #mobModalDetailScroll #tableExportMob thead th.mob-detail-identity::before {
    content:"";
    position:absolute;
    z-index:-1;
    top:0;
    right:100%;
    bottom:0;
    width:100vw;
    background:var(--mob-sticky-bg,#fff);
    pointer-events:none;
  }
  #mobModalDetailScroll #bodyModalDetail tr:nth-child(even) td.mob-detail-identity { --mob-sticky-bg:#f8fafc; background:var(--mob-sticky-bg) !important; }
  #mobModalDetailScroll #bodyModalDetail tr:hover td.mob-detail-identity { --mob-sticky-bg:#f1f5f9; background:var(--mob-sticky-bg) !important; }
  #mobModalDetailScroll #tableExportMob thead th.mob-detail-identity { --mob-sticky-bg:#f4f4f5; z-index:90 !important; isolation:isolate; background:var(--mob-sticky-bg) !important; }

  #bodyModalDetail td { position: relative; z-index: 10; }
  #tableExportMob th.mod-td-rek, #bodyModalDetail td.mod-td-rek { position: sticky !important; left: 0 !important; z-index: 31 !important; background-color: #fff !important; box-shadow: inset -1px 0 0 #e2e8f0; min-width: 100px; max-width: 100px; }
  #tableExportMob th.mod-td-nas, #bodyModalDetail td.mod-td-nas { position: sticky !important; left: 0 !important; z-index: 30 !important; background-color: #fff !important; box-shadow: 2px 0 4px -2px rgba(0,0,0,0.1); min-width: 160px; max-width: 160px; }
  
  @media (min-width: 768px) { 
      #tableExportMob th.mod-td-rek, #bodyModalDetail td.mod-td-rek { min-width: 120px; max-width: 120px; }
      #tableExportMob th.mod-td-nas, #bodyModalDetail td.mod-td-nas { left: 120px !important; min-width: 250px; max-width: 250px; } 
  }
  #tableExportMob thead th.mod-td-rek, #tableExportMob thead th.mod-td-nas { z-index: 60 !important; background-color: #e2e8f0 !important; }
  #bodyModalDetail tr:hover td { background-color: #f8fafc !important; }
  #bodyModalDetail tr:hover td.mod-td-rek, #bodyModalDetail tr:hover td.mod-td-nas { filter: brightness(0.98); background-color: #f8fafc !important; }

  /* Form Inputs */
  .inp { border:1px solid #cbd5e1; border-radius:6px; padding:0 8px; background:#fff; outline:none; transition: border 0.2s; width: 100%;}
  .inp:focus { border-color:#2563eb; box-shadow:0 0 0 3px rgba(37,99,235,0.1); }
  .inp:disabled { background-color: #f8fafc; color: #94a3b8; cursor: not-allowed; border-color: #e2e8f0; }
  select.inp { appearance: none; background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e"); background-repeat: no-repeat; background-position: right 0.5rem center; background-size: 1em; padding-right: 1.8rem; }
  .lbl { font-size:9px; color:#475569; font-weight:800; margin-bottom:4px; text-transform:uppercase; letter-spacing:0.05em; display:block; white-space: nowrap;}
  @media (min-width: 768px) { .lbl { font-size:10px; } .inp { border-radius: 8px; padding:0 10px; } select.inp { padding-right: 2rem; } }
  .field { display:flex; flex-direction:column; min-width: 0; }
  .btn-icon { display:inline-flex; align-items:center; justify-content:center; border:none; cursor:pointer; transition: transform 0.2s;}
  .btn-icon:hover:not(:disabled) { transform:translateY(-1px); box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); }
  input[type="date"]::-webkit-inner-spin-button, input[type="date"]::-webkit-calendar-picker-indicator { display: none; -webkit-appearance: none; }
  input[type="date"] { -moz-appearance: textfield; }

  @media (max-width: 767px) {
      #mobPage { height:calc(100vh - 96px) !important; min-height:420px; padding:8px !important; }
      #mobHeaderCard { margin-bottom:0 !important; padding:8px 8px 4px !important; border-radius:12px !important; }
      #mobHeaderCard h1 { font-size:14px !important; }
      #mobHeaderCard .btn-icon { width:32px !important; height:30px !important; border-radius:8px !important; }
  }

  :root[data-monbis-theme="dark"] #mobPage { background:#0f172a !important; color:#e2e8f0 !important; }
  :root[data-monbis-theme="dark"] #mobHeaderCard,
  :root[data-monbis-theme="dark"] #mobPage .bg-white { background:#111827 !important; border-color:#334155 !important; }
  :root[data-monbis-theme="dark"] #mobHeaderCard h1,
  :root[data-monbis-theme="dark"] #mobPage .text-slate-800,
  :root[data-monbis-theme="dark"] #mobPage .text-slate-700 { color:#f8fafc !important; }
  :root[data-monbis-theme="dark"] #tabelMob th,
  :root[data-monbis-theme="dark"] #tabelMob td,
  :root[data-monbis-theme="dark"] #tableExportMob th,
  :root[data-monbis-theme="dark"] #tableExportMob td { background-color:#111827 !important; border-color:#334155 !important; color:#e2e8f0; }

  /* Palette shared with the report tables: soft zinc lines, one neutral header tone. */
  #tabelMob, #tableExportMob { border-collapse:separate; border-spacing:0; }
  #tabelMob th, #tabelMob td, #tableExportMob th, #tableExportMob td { border-color:#e4e4e7 !important; }
  #tabelMob thead th,
  #tabelMob thead .mob-sticky-mob,
  #tabelMob thead .mob-row-tot th,
  #tableExportMob thead th {
    background:#f4f4f5 !important;
    color:#52525b !important;
    box-shadow:inset 0 -1px 0 #e4e4e7 !important;
    border-color:#e4e4e7 !important;
  }
  #tabelMob .mob-row-1 th { height:36px; padding-top:0; padding-bottom:0; }
  #tabelMob .mob-row-2 th { height:30px; padding-top:0; padding-bottom:0; }
  @media (min-width:768px) {
    #tabelMob .mob-row-1 th { height:40px; }
    #tabelMob .mob-row-2 th { height:34px; }
  }
  #tabelMob .mob-row-tot th, #tabelMob #rowTotalMobAtas th {
    background:#f4f4f5 !important;
    color:#52525b !important;
    border-color:#e4e4e7 !important;
    box-shadow:inset 0 -1px 0 #e4e4e7 !important;
  }
  #tabelMob thead .mob-sticky-mob, #tabelMob #rowTotalMobAtas .mob-sticky-mob { background:#f4f4f5 !important; }
  #bodyMatrix td {
    background:#fff !important;
    color:#334155;
    border-right:1px solid #f1f1f3 !important;
    border-bottom:1px solid #e4e4e7 !important;
  }
  #bodyMatrix tr:nth-child(even) td { background:#f8fafc !important; }
  #bodyMatrix tr:hover td { background:#f1f5f9 !important; }
  #bodyMatrix td.sticky-left, #bodyMatrix td.mob-sticky-mob {
    box-shadow:none !important;
    border-right:1px solid #e4e4e7 !important;
  }
  #bodyMatrix tr:hover td.sticky-left, #bodyMatrix tr:hover td.mob-sticky-mob { background:#f1f5f9 !important; }
  #bodyMatrix .mob-value-alert { color:#dc2626 !important; }
  #tabelMob .cell-hover:hover { transform:none; box-shadow:none; border:0; border-radius:0; }

  .mob-detail-toolbar { background:#fff; border-bottom:1px solid #e4e4e7; padding:12px 16px; }
  .mob-detail-toolbar__title-row, .mob-detail-toolbar__filters { display:flex; align-items:center; justify-content:space-between; gap:12px; }
  .mob-detail-toolbar__title-row { min-height:38px; gap:12px; }
  .mob-detail-toolbar__title-row > .min-w-0 { flex:1 1 auto; }
  .mob-detail-toolbar__filters { justify-content:flex-end; margin-top:8px; }
  #mobDetailToolbarFilters.hidden { display:none !important; }
  .mob-detail-title { display:flex; align-items:center; gap:9px; margin:0; color:#1f2937; font-size:16px; font-weight:850; line-height:1.2; }
  .mob-detail-title__accent { width:5px; height:22px; flex:0 0 auto; border-radius:999px; background:#2563eb; }
  .mob-detail-badge { flex:0 0 auto; border-radius:6px; background:#2563eb; color:#fff; padding:3px 8px; font:700 11px/1.2 ui-monospace,monospace; }
  .mob-detail-subtitle { margin:4px 0 0 14px; color:#64748b; font:600 11px/1.3 ui-monospace,monospace; }
  .mob-detail-actions { display:flex; align-items:center; gap:8px; }
  .mob-detail-export, .mob-detail-close { width:36px; height:36px; display:inline-flex; align-items:center; justify-content:center; border:0; border-radius:9px; cursor:pointer; transition:background .15s,color .15s,transform .15s; }
  .mob-detail-export { background:#059669; color:#fff; }
  .mob-detail-export.hidden, #mobNominatifExport.hidden { display:none !important; }
  .mob-detail-export:hover:not(:disabled) { background:#047857; transform:translateY(-1px); }
  .mob-detail-export:disabled { cursor:not-allowed; opacity:.45; }
  .mob-detail-export svg { width:17px; height:17px; }
  .mob-detail-close { background:#fef2f2; color:#ef4444; font-size:22px; font-weight:700; line-height:1; }
  .mob-detail-close:hover { background:#ef4444; color:#fff; }
  .mob-detail-search { display:flex; align-items:center; gap:8px; flex:0 1 260px; width:260px; min-width:0; max-width:260px; height:36px; padding:0 10px; border:1px solid #e4e4e7; border-radius:9px; background:#f8fafc; color:#94a3b8; }
  .mob-detail-search:focus-within { border-color:#60a5fa; background:#fff; box-shadow:0 0 0 3px rgba(37,99,235,.1); }
  .mob-detail-search svg { width:16px; height:16px; flex:0 0 auto; stroke-width:2; }
  .mob-detail-search input { width:100%; min-width:0; border:0; outline:0; background:transparent; color:#334155; font-size:12px; font-weight:600; }
  .mob-detail-search input::placeholder { color:#94a3b8; }
  .mob-detail-ao { width:min(240px,40%); flex:0 1 240px; }
  .mob-detail-ao .inp { height:36px; font-size:12px; }
  .mob-detail-th { position:sticky !important; top:0 !important; z-index:40 !important; padding:7px 8px; border-right:1px solid #e4e4e7 !important; border-bottom:1px solid #e4e4e7 !important; background:#f4f4f5 !important; color:#52525b !important; white-space:nowrap; }
  #tableExportMob .mob-detail-identity, #bodyModalDetail .mob-detail-identity {
    position:sticky !important;
    left:0 !important;
    z-index:31 !important;
    min-width:190px;
    max-width:190px;
    border-right:1px solid #e4e4e7 !important;
    background-clip:padding-box;
    box-shadow:none !important;
    text-align:left;
  }
  @media (min-width:768px) {
    #tableExportMob .mob-detail-identity, #bodyModalDetail .mob-detail-identity { min-width:250px; max-width:250px; }
  }
  #tableExportMob thead .mob-detail-identity { z-index:60 !important; background:#f4f4f5 !important; }
  #bodyModalDetail .mob-detail-row td { padding:7px 8px; border-right:1px solid #f1f1f3 !important; border-bottom:1px solid #e4e4e7 !important; background:#fff; color:#334155; white-space:nowrap; }
  #bodyModalDetail .mob-detail-row:nth-child(even) td { background:#f8fafc !important; }
  #bodyModalDetail .mob-detail-row:hover td { background:#f1f5f9 !important; }
  #bodyModalDetail .mob-detail-row .mob-detail-identity { background:#fff !important; }
  #bodyModalDetail .mob-detail-row:nth-child(even) .mob-detail-identity { background:#f8fafc !important; }
  #bodyModalDetail .mob-detail-row:hover .mob-detail-identity { background:#f1f5f9 !important; }
  .mob-detail-identity strong { display:block; overflow:hidden; text-overflow:ellipsis; font-weight:800; }
  .mob-detail-identity small { display:block; margin-top:3px; color:#64748b; font:600 9px/1.2 ui-monospace,monospace; }
  .mob-detail-card-cell { display:none !important; }
  .mob-installment-cell strong, .mob-payment-cell strong { display:block; font-weight:800; }
  .mob-installment-cell small, .mob-payment-cell small { display:block; margin-top:2px; color:#64748b; font:600 9px/1.2 ui-sans-serif,sans-serif; }
  .mob-arrears-cell strong { display:block; font-weight:800; }
  .mob-arrears-cell small { display:block; margin-top:2px; color:#64748b; font:600 9px/1.2 ui-sans-serif,sans-serif; }
  .mob-status { display:inline-flex; align-items:center; border:1px solid transparent; border-radius:999px; padding:3px 8px; font-size:10px; font-weight:750; }
  .mob-status--good { border-color:#bbf7d0; background:#f0fdf4; color:#15803d; }
  .mob-status--low { border-color:#fecaca; background:#fef2f2; color:#b91c1c; }
  .mob-status--missing { border-color:#e4e4e7; background:#fafafa; color:#71717a; }
  .mob-detail-state { padding:36px 12px !important; color:#64748b !important; text-align:center; font-size:12px; font-weight:650; }
  .mob-detail-state.is-error { color:#dc2626 !important; }
  .mob-skeleton-cell { height:46px; padding:8px !important; }
  .mob-skeleton-bar { display:block; width:72%; height:10px; margin:0 auto; border-radius:999px; background:linear-gradient(90deg,#e4e4e7 20%,#f4f4f5 45%,#e4e4e7 70%); background-size:220% 100%; animation:mobSkeletonPulse 1.25s ease-in-out infinite; }
  .mob-skeleton-bar.is-short { width:42%; }
  .mob-detail-skeleton-row .mob-skeleton-cell:nth-child(odd) .mob-skeleton-bar { width:55%; }
  @keyframes mobSkeletonPulse { to { background-position:-220% 0; } }
  @media (max-width:767px) {
    .mob-detail-toolbar { padding:10px 12px; }
    .mob-detail-toolbar__title-row { display:grid; grid-template-columns:minmax(0,1fr) auto; align-items:start; min-height:0; gap:9px 8px; }
    .mob-detail-toolbar__title-row > .min-w-0 { grid-column:1; grid-row:1; min-width:0; flex:none; }
    .mob-detail-actions { grid-column:2; grid-row:1; width:auto; justify-content:flex-end; }
    .mob-detail-title { gap:7px; font-size:13px; }
    .mob-detail-title .truncate { min-width:0; }
    .mob-detail-title__accent { height:18px; }
    .mob-detail-subtitle { margin-left:12px; font-size:9px; }
    .mob-detail-actions { gap:6px; }
    .mob-detail-export, .mob-detail-close { width:32px; height:32px; border-radius:8px; }
    .mob-detail-toolbar__filters { gap:8px; margin-top:8px; }
    .mob-detail-search, .mob-detail-ao .inp { height:34px; }
    .mob-detail-search input, .mob-detail-ao .inp { font-size:11px; }
    .mob-detail-search { grid-column:1 / -1; grid-row:2; flex:none; width:100%; max-width:none; height:38px; padding:0 10px; border-radius:10px; background:#fff; box-shadow:0 1px 2px rgba(15,23,42,.05); }
    .mob-detail-ao { width:42%; flex-basis:42%; }
    #modalDetailMob .custom-scrollbar { padding:8px !important; }
    #tableExportMob { display:block !important; width:100% !important; min-width:0 !important; table-layout:auto !important; border:0 !important; box-shadow:none !important; background:transparent !important; }
    #tableExportMob thead { display:none !important; }
    #tableExportMob tbody#bodyModalDetail { display:flex; flex-direction:column; gap:7px; background:transparent !important; }
    #bodyModalDetail tr.mob-detail-row { display:block !important; width:100%; margin:0; overflow:visible; border:0; background:transparent !important; box-shadow:none; }
    #bodyModalDetail .mob-detail-row > td:not(.mob-detail-card-cell) { display:none !important; }
    #bodyModalDetail .mob-detail-row > td.mob-detail-card-cell {
      display:block !important;
      width:100% !important;
      min-width:0 !important;
      max-width:none !important;
      padding:0 !important;
      border:0 !important;
      background:transparent !important;
      white-space:normal !important;
    }
    .mob-debtor-card { padding:9px; border:1px solid #e4e9f0; border-radius:12px; background:#fff; box-shadow:0 1px 4px rgba(15,23,42,.04); color:#1e293b; text-align:left; }
    .mob-debtor-card * { text-align:left; }
    .mob-debtor-card__head { display:flex; align-items:flex-start; justify-content:space-between; gap:7px; text-align:left; }
    .mob-debtor-card__identity { min-width:0; }
    .mob-debtor-card__identity strong { display:block; overflow:hidden; color:#1e293b; font-size:11px; font-weight:800; line-height:1.2; text-align:left; text-overflow:ellipsis; white-space:nowrap; }
    .mob-debtor-card__identity span { display:block; margin-top:2px; overflow:hidden; color:#718096; font:600 8px/1.2 ui-monospace,monospace; text-align:left; text-overflow:ellipsis; white-space:nowrap; }
    .mob-debtor-card__bucket { flex:0 0 auto; padding:3px 6px; border:1px solid #dbeafe; border-radius:999px; background:#eff6ff; color:#2563eb; font-size:7px; font-weight:750; line-height:1.2; text-align:left; }
    .mob-debtor-card__address { display:-webkit-box; margin:6px 0 0; overflow:hidden; color:#64748b; font-size:8px; line-height:1.25; text-align:left; -webkit-box-orient:vertical; -webkit-line-clamp:1; }
    .mob-debtor-card__dates { margin:3px 0 0; color:#718096; font-size:7px; line-height:1.2; text-align:left; }
    .mob-debtor-card__grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:4px; margin-top:6px; text-align:left; }
    .mob-debtor-card__metric--wide { grid-column:1 / -1; }
    .mob-debtor-card__metric { min-width:0; padding:5px 6px; border:1px solid #edf1f5; border-radius:8px; background:#f8fafc; text-align:left; }
    .mob-debtor-card__label { display:block; overflow:hidden; color:#718096; font-size:6px; font-weight:800; line-height:1.1; letter-spacing:.04em; text-align:left; text-overflow:ellipsis; text-transform:uppercase; white-space:nowrap; }
    .mob-debtor-card__value { display:block; margin-top:2px; overflow:hidden; color:#1e293b; font-size:9px; font-weight:750; line-height:1.15; text-align:left; text-overflow:ellipsis; white-space:nowrap; }
    .mob-debtor-card__value--multiline { overflow:visible; white-space:normal; }
    .mob-debtor-card__metric small { display:block; margin-top:2px; overflow:hidden; color:#718096; font-size:7px; line-height:1.15; text-align:left; text-overflow:ellipsis; white-space:nowrap; }
    .mob-debtor-card__metric .mob-status { margin-top:3px; padding:2px 6px; font-size:7px; text-align:left; }
    .mob-debtor-card__payment { margin:5px 1px 0; overflow:hidden; color:#64748b; font-size:7px; line-height:1.2; text-align:left; text-overflow:ellipsis; white-space:nowrap; }
    .mob-debtor-card__footer { display:flex; justify-content:space-between; gap:8px; margin-top:5px; padding-top:5px; border-top:1px solid #edf1f5; color:#718096; font-size:7px; line-height:1.2; text-align:left; }
    .mob-debtor-card__footer span { min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    #bodyModalDetail tr.mob-detail-skeleton-row {
      display:grid !important;
      grid-template-columns:repeat(2,minmax(0,1fr));
      gap:4px;
      width:100%;
      padding:8px;
      border:1px solid #e4e4e7;
      border-radius:12px;
      background:#fff;
    }
    #bodyModalDetail tr.mob-detail-skeleton-row td.mob-skeleton-cell { display:block !important; height:30px; padding:8px !important; border:0 !important; background:transparent !important; }
    #bodyModalDetail tr.mob-detail-skeleton-row td.mob-skeleton-cell:nth-child(n+5) { display:none !important; }
    #bodyModalDetail tr.mob-detail-skeleton-row td.mob-skeleton-cell:first-child { grid-column:1 / -1; }
    #bodyModalDetail tr.mob-detail-state-row { display:block; width:100%; }
    #bodyModalDetail tr.mob-detail-state-row td.mob-detail-state { display:block; width:100%; }
  }
  @media (prefers-reduced-motion:reduce) {
    .mob-skeleton-bar { animation:none; }
    .mob-detail-export, .mob-detail-close { transition:none; }
  }

  :root[data-monbis-theme="dark"] #mobPage { background:#0f172a !important; color:#e2e8f0 !important; }
  :root[data-monbis-theme="dark"] #mobHeaderCard,
  :root[data-monbis-theme="dark"] #mobPage > .flex-1 { background:#111827 !important; border-color:#334155 !important; }
  :root[data-monbis-theme="dark"] #mobHeaderCard h1,
  :root[data-monbis-theme="dark"] #mobPage .text-slate-800,
  :root[data-monbis-theme="dark"] #mobPage .text-slate-700 { color:#f4f4f5 !important; }
  :root[data-monbis-theme="dark"] #mobPage .text-slate-500,
  :root[data-monbis-theme="dark"] #mobPage .text-slate-400 { color:#a1a1aa !important; }
  :root[data-monbis-theme="dark"] #mobPage .group > div { background:#18181b; border-color:#3f3f46; color:#d4d4d8; }
  :root[data-monbis-theme="dark"] #mobPage .group > div strong { color:#f4f4f5; border-color:#3f3f46; }
  :root[data-monbis-theme="dark"] #mobPage .inp { background:#111827; border-color:#475569; color:#e2e8f0; }
  :root[data-monbis-theme="dark"] #mobPage .inp option { background:#111827; color:#e2e8f0; }
  :root[data-monbis-theme="dark"] #mobExportMenu { background:#111827; border-color:#334155; }
  :root[data-monbis-theme="dark"] #mobExportMenu button { color:#d1d5db; border-color:#334155; }
  :root[data-monbis-theme="dark"] #mobExportMenu button:hover { background:#064e3b; color:#a7f3d0; }
  :root[data-monbis-theme="dark"] #tabelMob,
  :root[data-monbis-theme="dark"] #tableExportMob { background:#111827; }
  :root[data-monbis-theme="dark"] #tabelMob thead th,
  :root[data-monbis-theme="dark"] #tabelMob thead .mob-sticky-mob,
  :root[data-monbis-theme="dark"] #tabelMob .mob-row-tot th,
  :root[data-monbis-theme="dark"] #tabelMob #rowTotalMobAtas th,
  :root[data-monbis-theme="dark"] #tableExportMob thead th {
    background:#1f2937 !important;
    color:#e2e8f0 !important;
    border-color:#475569 !important;
    box-shadow:inset 0 -1px 0 #475569 !important;
  }
  :root[data-monbis-theme="dark"] #mobModalDetailScroll #tableExportMob thead th {
    background:#1f2937 !important;
    color:#e2e8f0 !important;
    border-color:#475569 !important;
    box-shadow:inset 0 -1px 0 #475569 !important;
  }
  :root[data-monbis-theme="dark"] #tabelMob #rowTotalMobAtas th { color:#e2e8f0 !important; }
  :root[data-monbis-theme="dark"] #bodyMatrix td { background:#111827 !important; color:#d1d5db; border-color:#334155 !important; }
  :root[data-monbis-theme="dark"] #bodyMatrix tr:nth-child(even) td { background:#172033 !important; }
  :root[data-monbis-theme="dark"] #bodyMatrix tr:hover td { background:#1e293b !important; }
  :root[data-monbis-theme="dark"] #bodyMatrix tr:hover td.sticky-left,
  :root[data-monbis-theme="dark"] #bodyMatrix tr:hover td.mob-sticky-mob { background:#1e293b !important; }
  :root[data-monbis-theme="dark"] #bodyMatrix .text-slate-500 { color:#94a3b8 !important; }
  :root[data-monbis-theme="dark"] #bodyMatrix .text-slate-700 { color:#cbd5e1 !important; }
  :root[data-monbis-theme="dark"] #modalDetailMob > div.relative { background:#111827 !important; border-color:#334155 !important; }
  :root[data-monbis-theme="dark"] #modalDetailMob .mob-detail-toolbar,
  :root[data-monbis-theme="dark"] #modalDetailMob > div.relative > div:last-child { background:#111827 !important; border-color:#334155 !important; }
  :root[data-monbis-theme="dark"] #modalDetailMob #pageInfoDetail { background:#1f2937 !important; color:#e2e8f0 !important; }
  :root[data-monbis-theme="dark"] #modalDetailMob #btnPrevDetail,
  :root[data-monbis-theme="dark"] #modalDetailMob #btnNextDetail { background:#111827 !important; color:#d1d5db !important; border-color:#475569 !important; }
  :root[data-monbis-theme="dark"] #modalDetailMob #btnPrevDetail:hover:not(:disabled),
  :root[data-monbis-theme="dark"] #modalDetailMob #btnNextDetail:hover:not(:disabled) { background:#1f2937 !important; }
  :root[data-monbis-theme="dark"] #modalDetailMob .mob-detail-title { color:#f4f4f5; }
  :root[data-monbis-theme="dark"] #modalDetailMob .mob-detail-subtitle { color:#a1a1aa; }
  :root[data-monbis-theme="dark"] #modalDetailMob .mob-detail-search,
  :root[data-monbis-theme="dark"] #modalDetailMob .mob-detail-ao .inp { background:#0f172a; border-color:#475569; color:#e2e8f0; }
  :root[data-monbis-theme="dark"] #modalDetailMob .mob-detail-search input { color:#e2e8f0; }
  :root[data-monbis-theme="dark"] #modalDetailMob .mob-detail-close { background:#3f1d24; color:#fca5a5; }
  :root[data-monbis-theme="dark"] #modalDetailMob .mob-detail-close:hover { background:#b91c1c; color:#fff; }
  :root[data-monbis-theme="dark"] #modalDetailMob .custom-scrollbar { background:#0f172a !important; }
  :root[data-monbis-theme="dark"] #tableExportMob,
  :root[data-monbis-theme="dark"] #bodyModalDetail { background:#111827 !important; }
  :root[data-monbis-theme="dark"] #bodyModalDetail .mob-detail-row td { background:#111827; color:#d1d5db; border-color:#334155 !important; }
  :root[data-monbis-theme="dark"] #bodyModalDetail .mob-detail-row:nth-child(even) td { background:#172033 !important; }
  :root[data-monbis-theme="dark"] #bodyModalDetail .mob-detail-row:hover td { background:#1e293b !important; }
  :root[data-monbis-theme="dark"] #bodyModalDetail .mob-detail-row .mob-detail-identity { background:#111827 !important; }
  :root[data-monbis-theme="dark"] #bodyModalDetail .mob-detail-row:nth-child(even) .mob-detail-identity { background:#172033 !important; }
  :root[data-monbis-theme="dark"] #bodyModalDetail .mob-detail-row:hover .mob-detail-identity { background:#1e293b !important; }
  :root[data-monbis-theme="dark"] #mobModalDetailScroll #bodyModalDetail td.mob-detail-identity { --mob-sticky-bg:#111827; background:var(--mob-sticky-bg) !important; border-color:#334155 !important; }
  :root[data-monbis-theme="dark"] #mobModalDetailScroll #bodyModalDetail tr:nth-child(even) td.mob-detail-identity { --mob-sticky-bg:#172033; background:var(--mob-sticky-bg) !important; }
  :root[data-monbis-theme="dark"] #mobModalDetailScroll #bodyModalDetail tr:hover td.mob-detail-identity { --mob-sticky-bg:#1e293b; background:var(--mob-sticky-bg) !important; }
  :root[data-monbis-theme="dark"] #mobModalDetailScroll #tableExportMob thead th.mob-detail-identity { --mob-sticky-bg:#1f2937; background:var(--mob-sticky-bg) !important; }
  :root[data-monbis-theme="dark"] .mob-detail-identity small { color:#94a3b8; }
  :root[data-monbis-theme="dark"] #bodyMatrix .mob-value-alert { color:#fca5a5 !important; }
  @media (max-width:767px) {
    :root[data-monbis-theme="dark"] #modalDetailMob .custom-scrollbar { background:#0f172a !important; }
    :root[data-monbis-theme="dark"] #tableExportMob,
    :root[data-monbis-theme="dark"] #bodyModalDetail { background:transparent !important; }
    :root[data-monbis-theme="dark"] #bodyModalDetail .mob-detail-row > td.mob-detail-card-cell { background:transparent !important; }
    :root[data-monbis-theme="dark"] .mob-debtor-card { border-color:#334155; background:#111827; box-shadow:none; color:#e2e8f0; }
    :root[data-monbis-theme="dark"] .mob-debtor-card__identity strong,
    :root[data-monbis-theme="dark"] .mob-debtor-card__value { color:#e2e8f0; }
    :root[data-monbis-theme="dark"] .mob-debtor-card__identity span,
    :root[data-monbis-theme="dark"] .mob-debtor-card__address,
    :root[data-monbis-theme="dark"] .mob-debtor-card__dates,
    :root[data-monbis-theme="dark"] .mob-debtor-card__metric small,
    :root[data-monbis-theme="dark"] .mob-debtor-card__payment,
    :root[data-monbis-theme="dark"] .mob-debtor-card__footer { color:#94a3b8; }
    :root[data-monbis-theme="dark"] .mob-debtor-card__bucket { border-color:#1e3a8a; background:#172554; color:#93c5fd; }
    :root[data-monbis-theme="dark"] .mob-debtor-card__metric { border-color:#334155; background:#172033; }
    :root[data-monbis-theme="dark"] .mob-debtor-card__label { color:#94a3b8; }
    :root[data-monbis-theme="dark"] .mob-debtor-card__footer { border-color:#334155; }
    :root[data-monbis-theme="dark"] #bodyModalDetail tr.mob-detail-skeleton-row { border-color:#334155; background:#111827; }
  }
  :root[data-monbis-theme="dark"] .mob-arrears-cell small,
  :root[data-monbis-theme="dark"] .mob-installment-cell small,
  :root[data-monbis-theme="dark"] .mob-payment-cell small { color:#a1a1aa; }
  :root[data-monbis-theme="dark"] .mob-status--good { border-color:#166534; background:#052e16; color:#86efac; }
  :root[data-monbis-theme="dark"] .mob-status--low { border-color:#7f1d1d; background:#450a0a; color:#fca5a5; }
  :root[data-monbis-theme="dark"] .mob-status--missing { border-color:#3f3f46; background:#27272a; color:#d4d4d8; }
  :root[data-monbis-theme="dark"] .mob-detail-state { color:#a1a1aa !important; }
  :root[data-monbis-theme="dark"] .mob-detail-state.is-error { color:#fca5a5 !important; }
  :root[data-monbis-theme="dark"] .mob-skeleton-bar { background:linear-gradient(90deg,#273244 20%,#374151 45%,#273244 70%); background-size:220% 100%; }
  :root[data-monbis-theme="dark"] #mobPage .custom-scrollbar::-webkit-scrollbar-track,
  :root[data-monbis-theme="dark"] #modalDetailMob .custom-scrollbar::-webkit-scrollbar-track { background:#0f172a; }
  :root[data-monbis-theme="dark"] #mobPage .custom-scrollbar::-webkit-scrollbar-thumb,
  :root[data-monbis-theme="dark"] #modalDetailMob .custom-scrollbar::-webkit-scrollbar-thumb { background:#475569; }
</style>
