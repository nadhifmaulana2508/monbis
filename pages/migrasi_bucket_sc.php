<?php
$migrasiPermissions = $rbacInitialAccess['permissions']['page:migrasi_bucket_sc'] ?? [];
$canExportMigrasi = !empty($migrasiPermissions['can_export']);
$canExportMigrasiDetail = !empty($migrasiPermissions['can_export_detail']);
$canViewMigrasiSavings = !empty($migrasiPermissions['can_view_savings']);
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
  /* Custom Scrollbar */
  .custom-scrollbar::-webkit-scrollbar { height: 8px; width: 8px; }
  .custom-scrollbar::-webkit-scrollbar-track { background: #f8fafc; border-radius: 4px; }
  .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
  .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
  .no-scrollbar::-webkit-scrollbar { display: none; }
  .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

  /* Animasi Modal */
  @keyframes scaleUp { from { transform: scale(0.95); opacity: 0; } to { transform: scale(1); opacity: 1; } }
  .animate-scale-up { animation: scaleUp 0.2s ease-out forwards; }

  /* ========================================================
     🔥 MAGIC STICKY TABLE (ANTI BOCOR / OVERLAP) 🔥
     ======================================================== */
  
  /* Kunci Background Murni Biar Gak Tembus Pandang Saat Scroll */
  #tabelMigrasiSC, #tableExportMigrasi { border-collapse: separate; border-spacing: 0; }
  #tabelMigrasiSC th, #tabelMigrasiSC td, #tableExportMigrasi th, #tableExportMigrasi td { background-clip: padding-box; }
  
  /* --- Tabel Utama Migrasi --- */
  #tabelMigrasiSC thead th { position: sticky !important; z-index: 40 !important; box-shadow: inset 0 -1px 0 #cbd5e1; }
  
  /* Header bertingkat: grup bucket, lalu subkolom bucket/run-off. */
  .mig-row-1 th { top: 0 !important; height: 31px; background-color: #f8fafc !important;}
  .mig-row-1 th[rowspan="2"] { height: 62px; }
  .mig-row-2 th { top: 31px !important; height: 31px; background-color: #f8fafc !important; }
  #tabelMigrasiSC thead th.sticky-left { z-index: 60 !important; left: 0 !important; box-shadow: inset -1px -1px 0 #cbd5e1; background-color: #dcedc8 !important; } 
  
  /* Grand total berada setelah dua baris header. */
  .mig-row-tot th { top: 62px !important; z-index: 45 !important; height: 50px; box-shadow: inset 0 -2px 0 #93c5fd; background-color: #eff6ff !important; }
  #tabelMigrasiSC thead tr.mig-row-tot th.sticky-left { z-index: 62 !important; left: 0 !important; box-shadow: inset -1px -2px 0 #93c5fd; background-color: #e2e8f0 !important; }

  /* Freeze Kiri Body Utama */
  .sticky-left { position: sticky !important; left: 0 !important; z-index: 30 !important; background-color: #ffffff !important; box-shadow: inset -1px 0 0 #e2e8f0; }
  
  /* Hover Effects Utama */
  #bodyMatrix tr:hover td,
  #bodyMatrix tr:hover th { background-color: #f8fafc !important; cursor: pointer; }
  #bodyMatrix tr:hover th.sticky-left { background-color: #f8fafc !important; filter: brightness(0.98); }

  /* ========================================================
     🔥 TABEL MODAL DETAIL MIGRASI (FIX FREEZE & OVERLAP) 🔥
     ======================================================== */
  #tableExportMigrasi thead th { height: 46px; background-color: #f1f5f9 !important; box-shadow: inset 0 -1px 0 #cbd5e1, 0 1px 0 #cbd5e1; top: 0 !important; position: sticky !important; z-index: 50 !important; }
  @media (min-width: 768px) { #tableExportMigrasi thead th { height: 48px; } }

  /* Kunci Lebar & Z-Index Modal Sticky (Responsif) 
     🔥 DITAMBAHKAN ID TABEL AGAR CSS LEBIH KUAT DARI TH BIASA 🔥 */
  #tableExportMigrasi thead th.mod-freeze-nas { position: sticky !important; left: 0 !important; z-index: 70 !important; box-shadow: inset -1px 0 0 #cbd5e1; background-color: #f1f5f9 !important; min-width: 160px; max-width: 160px;}
  #tableExportMigrasi thead th.mod-freeze-nas-lunas { position: sticky !important; left: 0 !important; z-index: 70 !important; box-shadow: inset -1px 0 0 #cbd5e1; background-color: #f1f5f9 !important; min-width: 160px; max-width: 160px;}
  
  .mod-td-nas { position: sticky !important; left: 0 !important; z-index: 30 !important; background-color: #ffffff !important; box-shadow: inset -1px 0 0 #e2e8f0; min-width: 160px; max-width: 160px;}
  .mod-td-nas-lunas { position: sticky !important; left: 0 !important; z-index: 30 !important; background-color: #ffffff !important; box-shadow: inset -1px 0 0 #e2e8f0; min-width: 160px; max-width: 160px;}
  
  @media (min-width: 768px) { 
      #tableExportMigrasi thead th.mod-freeze-nas { left: 0 !important; min-width: 250px; max-width: 250px; box-shadow: inset -1px 0 0 #cbd5e1 !important; }
      .mod-td-nas { left: 0 !important; min-width: 250px; max-width: 250px; box-shadow: inset -1px 0 0 #e2e8f0 !important; }

      /* Lunas tidak ada rekening, jadi tetap nempel di left 0 */
      #tableExportMigrasi thead th.mod-freeze-nas-lunas { min-width: 250px; max-width: 250px; }
      .mod-td-nas-lunas { min-width: 250px; max-width: 250px; }
  }

  #modalDetail #headModalMigrasi th.mod-freeze-nas,
  #modalDetail #bodyDetail td.mod-td-nas { position: sticky !important; left: 0 !important; }
  @media (min-width: 768px) {
      #modalDetail #headModalMigrasi th.mod-freeze-nas,
      #modalDetail #bodyDetail td.mod-td-nas { left: 0 !important; }
  }

  /* Hover Effect Modal Detail */
  #bodyDetail tr:hover td { background-color: #f8fafc !important; }
  #bodyDetail tr:hover td.mod-td-nas, #bodyDetail tr:hover td.mod-td-nas-lunas { filter: brightness(0.98); }

  /* Form Inputs */
  .inp { border:1px solid #cbd5e1; border-radius:6px; padding:0 8px; background:#fff; outline:none; transition: border 0.2s;}
  .inp:focus { border-color:#2563eb; box-shadow:0 0 0 3px rgba(37,99,235,0.1); }
  .lbl { font-size:9px; color:#475569; font-weight:800; margin-bottom:2px; text-transform:uppercase; letter-spacing:0.05em; display:block; white-space: nowrap;}
  @media (min-width: 768px) { .lbl { font-size:11px; margin-bottom:4px; } .inp { border-radius: 8px; padding:0 12px; } }
  .field { display:flex; flex-direction:column; }
  
  .btn-icon { display:inline-flex; align-items:center; justify-content:center; border:none; cursor:pointer; transition: transform 0.2s;}
  .btn-icon:hover { transform:translateY(-1px); box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); }
  input[type="date"]::-webkit-inner-spin-button, input[type="date"]::-webkit-calendar-picker-indicator { display: none; -webkit-appearance: none; }
  input[type="date"] { -moz-appearance: textfield; }


  /* ========================================================
     TEMPLATE HEADER MIGRASI SC - STYLE OTP
     ======================================================== */
  .mig-filter-card {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 14px;
      box-shadow: 0 1px 3px rgba(15, 23, 42, 0.08);
  }

  .mig-mini-card {
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 10px;
      padding: 8px 12px;
      min-width: 145px;
  }

  .info-popover-migrasi {
      position: absolute;
      left: 168px;
      top: 64px;
      width: 390px;
      max-width: calc(100vw - 32px);
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 14px;
      box-shadow: 0 20px 40px rgba(15, 23, 42, 0.16);
      z-index: 999;
      overflow: hidden;
  }

  @media (max-width: 768px) {
      .info-popover-migrasi {
          left: 12px;
          top: 66px;
          width: calc(100vw - 32px);
      }
  }


  /* ========================================================
     RESPONSIVE REFINEMENT - MOBILE FRIENDLY STYLE
     ======================================================== */
  .mig-filter-card { overflow: visible; }

  .mig-main-title { font-size: 13px; line-height: 1; }
  @media (min-width: 768px) { .mig-main-title { font-size: 20px; } }

  .mig-action-btn {
      height: 34px;
      width: 38px;
      min-width: 38px;
      border-radius: 10px;
      font-size: 10px;
      font-weight: 900;
  }
  @media (min-width: 768px) {
      .mig-action-btn { height: 38px; width: 42px; min-width: 42px; }
  }

  .mig-flow-toggle.active {
      background: #2563eb !important;
      color: #ffffff !important;
      border-color: #2563eb !important;
  }

  #summaryCheck {
      width: 100%;
      overflow-x: auto;
      scrollbar-width: none;
      -ms-overflow-style: none;
  }
  #summaryCheck::-webkit-scrollbar { display: none; }

  .mig-mini-card {
      min-width: 142px;
      padding: 7px 10px;
      border-radius: 10px;
  }
  @media (max-width: 480px) {
      .mig-mini-card { min-width: 128px; padding: 6px 8px; }
      .mig-mini-card span:first-child { font-size: 8px !important; letter-spacing: .12em; }
  }

  #tabelMigrasiSC {
      font-size: 9px;
      line-height: 1.15;
  }
  #tabelMigrasiSC th,
  #tabelMigrasiSC td {
      padding-left: 6px !important;
      padding-right: 6px !important;
  }
  #tabelMigrasiSC thead th:not(.sticky-left),
  #tabelMigrasiSC tbody td:not(.sticky-left) {
      min-width: 84px !important;
      width: 84px !important;
      max-width: 84px !important;
  }
  #tabelMigrasiSC .sticky-left {
      min-width: 82px !important;
      width: 82px !important;
      max-width: 82px !important;
  }
  #tabelMigrasiSC .mig-val {
      font-size: 10px;
      font-weight: 900;
      letter-spacing: -0.015em;
  }
  #tabelMigrasiSC .mig-noa {
      font-size: 8px;
      margin-top: 2px;
      font-weight: 600;
  }

  @media (min-width: 640px) {
      #tabelMigrasiSC { font-size: 10px; }
      #tabelMigrasiSC thead th:not(.sticky-left),
      #tabelMigrasiSC tbody td:not(.sticky-left) {
          min-width: 98px !important;
          width: 98px !important;
          max-width: 98px !important;
      }
      #tabelMigrasiSC .sticky-left {
          min-width: 96px !important;
          width: 96px !important;
          max-width: 96px !important;
      }
      #tabelMigrasiSC .mig-val { font-size: 11px; }
      #tabelMigrasiSC .mig-noa { font-size: 8.5px; }
  }

  @media (min-width: 1024px) {
      #tabelMigrasiSC { font-size: 11px; }
      #tabelMigrasiSC thead th:not(.sticky-left),
      #tabelMigrasiSC tbody td:not(.sticky-left) {
          min-width: 120px !important;
          width: 120px !important;
          max-width: 120px !important;
      }
      #tabelMigrasiSC .sticky-left {
          min-width: 118px !important;
          width: 118px !important;
          max-width: 118px !important;
      }
      #tabelMigrasiSC .mig-val { font-size: 13px; }
      #tabelMigrasiSC .mig-noa { font-size: 10px; }
  }

  @media (max-width: 640px) {
      .mig-row-1 th { height: 40px; }
      .mig-row-tot th { top: 40px !important; height: 44px; }
      .mig-filter-card { padding: 10px !important; }
      .field { min-width: 112px; }
  }


  /* ========================================================
     MOBILE HEADER + DETAIL REFINEMENT V3
     ======================================================== */
  @media (max-width: 767px) {
      .mig-filter-card {
          padding: 8px !important;
          border-radius: 10px !important;
      }

      .mig-mobile-head {
          min-height: 34px;
      }

      .mig-main-title {
          font-size: 11px !important;
          letter-spacing: -0.01em;
      }

      .mig-title-icon {
          width: 28px !important;
          height: 28px !important;
          padding: 6px !important;
          border-radius: 7px !important;
      }

      .mig-mobile-filter-btn {
          height: 28px;
          padding: 0 10px;
          border-radius: 7px;
          border: 1px solid #e2e8f0;
          background: #ffffff;
          color: #475569;
          font-size: 9px;
          font-weight: 900;
          display: inline-flex;
          align-items: center;
          justify-content: center;
          gap: 5px;
          box-shadow: 0 1px 2px rgba(15,23,42,.05);
      }

      .mig-mobile-filter-btn.active {
          border-color: #2563eb;
          background: #eff6ff;
          color: #1d4ed8;
      }

      #filterWrapperMigrasi {
          margin-top: 8px;
          padding-top: 8px;
          border-top: 1px solid #e2e8f0;
      }

      #filterWrapperMigrasi form {
          display: grid !important;
          grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
          gap: 7px !important;
          overflow: visible !important;
      }

      #filterWrapperMigrasi .field {
          width: 100% !important;
          min-width: 0 !important;
      }

      #filterWrapperMigrasi .field:nth-of-type(3) {
          grid-column: span 2;
      }

      #filterWrapperMigrasi .inp {
          height: 31px !important;
          font-size: 10px !important;
          padding: 0 8px !important;
          border-radius: 7px !important;
      }

      #filterWrapperMigrasi .lbl {
          font-size: 7.5px !important;
          margin-bottom: 2px !important;
          color: #1e293b !important;
      }

      .mig-mobile-actions {
          grid-column: span 2;
          display: flex;
          align-items: center;
          gap: 7px;
      }

      .mig-action-btn {
          height: 31px !important;
          width: 34px !important;
          min-width: 34px !important;
          border-radius: 8px !important;
      }

      #summaryCheck {
          margin-top: 8px !important;
          padding-top: 8px !important;
      }

      .mig-mini-card {
          min-width: 136px !important;
      }

      #tabelMigrasiSC {
          font-size: 8.5px !important;
      }

      #tabelMigrasiSC .mig-val {
          font-size: 10px !important;
      }

      #tabelMigrasiSC .mig-noa {
          font-size: 7.5px !important;
      }

      #tabelMigrasiSC th,
      #tabelMigrasiSC td {
          text-align: left !important;
      }

      #tabelMigrasiSC td:not(.sticky-left),
      #tabelMigrasiSC th:not(.sticky-left) {
          text-align: center !important;
      }

      #modalDetail > .relative {
          height: 94vh !important;
          border-radius: 12px 12px 0 0 !important;
      }

      #modalDetail .modal-detail-topbar {
          align-items: flex-start !important;
          gap: 7px !important;
      }

      #modalDetail .modal-detail-title {
          font-size: 11px !important;
          line-height: 1 !important;
      }

      #modalDetail .modal-detail-controls {
          width: 100% !important;
          margin-left: 0 !important;
          justify-content: flex-start !important;
          overflow-x: auto !important;
          padding-bottom: 1px;
      }

      #modalDetail #modalFilterWrapper {
          display: flex;
          justify-content: flex-start !important;
          gap: 6px !important;
      }

      #modalDetail #search_nasabah {
          width: 100% !important;
      }

      #modalDetail .modal-search-box {
          width: 145px !important;
          flex: 0 0 145px !important;
      }

      #tableExportMigrasi {
          text-align: left !important;
      }

      #tableExportMigrasi thead th,
      #tableExportMigrasi tbody td {
          text-align: left !important;
          font-size: 8.5px !important;
          line-height: 1.2 !important;
          padding-top: 7px !important;
          padding-bottom: 7px !important;
      }

      #tableExportMigrasi .mod-td-nas,
      #tableExportMigrasi .mod-td-nas-lunas {
          min-width: 125px !important;
          max-width: 125px !important;
          width: 125px !important;
      }

      #tableExportMigrasi thead th.mod-freeze-nas,
      #tableExportMigrasi thead th.mod-freeze-nas-lunas {
          min-width: 125px !important;
          max-width: 125px !important;
          width: 125px !important;
      }

      #tableExportMigrasi thead th.mod-freeze-nas,
      #tableExportMigrasi .mod-td-nas {
          left: 0 !important;
      }
  }



  /* ========================================================
     MOBILE REFINEMENT V4 - compact header, 2-row filters, neat detail
     ======================================================== */
  @media (max-width: 767px) {
      .mig-filter-card {
          padding: 8px 10px !important;
      }

      .mig-mobile-head {
          display: grid !important;
          grid-template-columns: 30px minmax(0, 1fr) auto;
          align-items: center !important;
          column-gap: 8px !important;
          min-height: 32px !important;
      }

      .mig-title-icon {
          width: 28px !important;
          height: 28px !important;
          padding: 6px !important;
          justify-self: start !important;
      }

      .mig-title-wrap {
          min-width: 0 !important;
          text-align: left !important;
      }

      .mig-main-title {
          font-size: 11px !important;
          font-weight: 900 !important;
          text-align: left !important;
          white-space: nowrap !important;
          overflow: hidden !important;
          text-overflow: ellipsis !important;
      }

      .mig-mobile-filter-btn {
          justify-self: end !important;
          height: 28px !important;
      }

      #filterWrapperMigrasi form {
          display: grid !important;
          grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
          gap: 7px !important;
      }

      #filterWrapperMigrasi .field:nth-of-type(3) {
          grid-column: span 1 !important;
      }

      .mig-mobile-actions {
          grid-column: span 1 !important;
          display: grid !important;
          grid-template-columns: 34px 34px;
          justify-content: start !important;
          align-items: end !important;
          gap: 7px !important;
          padding-top: 12px !important;
      }

      .mig-flow-toggle,
      .mig-flow-toggle.active {
          background: #2563eb !important;
          border-color: #2563eb !important;
          color: #ffffff !important;
      }

      .mig-flow-toggle:hover {
          background: #1d4ed8 !important;
      }

      #summaryCheck {
          overflow-x: auto !important;
          flex-wrap: nowrap !important;
          padding-bottom: 2px !important;
      }

      .mig-mini-card {
          min-width: 132px !important;
          padding: 7px 9px !important;
      }

      /* Detail modal mobile */
      #modalDetail > .relative {
          height: 95vh !important;
          border-radius: 14px 14px 0 0 !important;
      }

      #modalDetail .modal-detail-topbar {
          display: grid !important;
          grid-template-columns: minmax(0, 1fr) auto !important;
          align-items: center !important;
          gap: 8px !important;
          padding: 10px 10px 7px 10px !important;
      }

      #modalDetail .modal-detail-title {
          font-size: 11px !important;
          align-items: center !important;
          min-width: 0 !important;
      }

      #modalDetail #badgeMigrasi {
          font-size: 8px !important;
          padding: 2px 6px !important;
          border-radius: 999px !important;
          max-width: 72px !important;
          overflow: hidden !important;
          text-overflow: ellipsis !important;
          white-space: nowrap !important;
      }

      #modalDetail .modal-detail-controls {
          width: auto !important;
          margin: 0 !important;
          justify-content: flex-end !important;
          overflow: visible !important;
          padding: 0 !important;
      }

      #modalDetail .modal-search-box {
          grid-column: 1 / -1 !important;
          width: 100% !important;
          flex: none !important;
          order: 9 !important;
      }

      #modalDetail .modal-search-box input {
          height: 31px !important;
          border-radius: 8px !important;
          font-size: 9.5px !important;
      }

      #modalDetail .modal-detail-controls {
          display: grid !important;
          grid-template-columns: minmax(0, 1fr) 30px !important;
          grid-column: 1 / -1 !important;
      }

      #modalDetail .modal-detail-controls .modal-search-box {
          display: block !important;
          width: 100% !important;
          flex: none !important;
      }

      #modalDetail .modal-detail-controls button[title="Filter Lanjutan"] {
          display: none !important;
      }

      #modalFilterWrapper {
          display: grid !important;
          grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) 34px !important;
          align-items: center !important;
          gap: 6px !important;
          padding: 7px 10px 9px 10px !important;
          overflow: visible !important;
      }

      #modalFilterWrapper select {
          width: 100% !important;
          height: 31px !important;
          font-size: 9px !important;
          border-radius: 8px !important;
      }

      #modalFilterWrapper button {
          width: 34px !important;
          height: 31px !important;
          padding: 0 !important;
          margin-left: 0 !important;
      }

      #tableExportMigrasi {
          table-layout: fixed !important;
          font-size: 8.5px !important;
      }

      #tableExportMigrasi thead th,
      #tableExportMigrasi tbody td {
          text-align: left !important;
          vertical-align: middle !important;
          padding: 7px 8px !important;
          line-height: 1.18 !important;
          white-space: nowrap !important;
      }

      #tableExportMigrasi thead th {
          font-size: 8px !important;
          letter-spacing: .02em !important;
          background: #f8fafc !important;
      }

      #tableExportMigrasi .mod-td-nas,
      #tableExportMigrasi .mod-td-nas-lunas {
          width: 132px !important;
          min-width: 132px !important;
          max-width: 132px !important;
          white-space: normal !important;
      }

      #tableExportMigrasi td:nth-child(3),
      #tableExportMigrasi th:nth-child(3) {
          width: 150px !important;
          min-width: 150px !important;
      }

      #bodyDetail tr {
          height: 40px !important;
      }

      #bodyDetail td {
          color: #334155 !important;
      }
  }

  @media (min-width: 768px) {
      #modalSearchRowMobile { display: none !important; }
  }

  /* === Shared responsive shell === */
  #migrasiScPage,
  #migrasiScPage *,
  #modalDetail,
  #modalDetail * {
      font-family:Roboto,Arial,system-ui,sans-serif !important;
  }
  #migrasiScPage { min-width:0; }
  #legacyFilterWrapperMigrasi,
  #btnToggleMainFilterMigrasi { display:none !important; }
  .mig-header-actions {
      position:absolute;
      top:14px;
      right:16px;
      z-index:5;
  }
  .mig-title-wrap { padding-right:92px; }
  #migrasiScPage .custom-scrollbar {
      scrollbar-width:thin;
      scrollbar-color:#94a3b8 transparent;
  }
  #migrasiScPage .custom-scrollbar::-webkit-scrollbar { width:5px; height:5px; }
  #migrasiScPage .custom-scrollbar::-webkit-scrollbar-track { background:transparent; }
  #migrasiScPage .custom-scrollbar::-webkit-scrollbar-thumb { background:#94a3b8; border-radius:999px; }
  #migrasiScPage .mig-filter-card { border-color:#dbe3ee; box-shadow:0 8px 24px rgba(15,23,42,.06); }

  :root[data-monbis-theme="dark"] #migrasiScPage { background:#0f172a !important; color:#e2e8f0 !important; }
  :root[data-monbis-theme="dark"] #migrasiScPage .mig-filter-card,
  :root[data-monbis-theme="dark"] #migrasiScPage > div:last-child,
  :root[data-monbis-theme="dark"] #modalDetail > div.relative { background:#111827 !important; border-color:#334155 !important; }
  :root[data-monbis-theme="dark"] #migrasiScPage h1,
  :root[data-monbis-theme="dark"] #migrasiScPage .mig-title-wrap,
  :root[data-monbis-theme="dark"] #migrasiScPage .mig-main-title { color:#f8fafc !important; }
  :root[data-monbis-theme="dark"] #migrasiScPage .mig-filter-card,
  :root[data-monbis-theme="dark"] #migrasiScPage #summaryCheck,
  :root[data-monbis-theme="dark"] #migrasiScPage #infoMigrasiSC { border-color:#334155 !important; }
  :root[data-monbis-theme="dark"] #migrasiScPage #bodyMatrix,
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC .sticky-left,
  :root[data-monbis-theme="dark"] #migrasiScPage #tableExportMigrasi,
  :root[data-monbis-theme="dark"] #migrasiScPage #bodyDetail { background:#111827 !important; }
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC td,
  :root[data-monbis-theme="dark"] #migrasiScPage #tableExportMigrasi td,
  :root[data-monbis-theme="dark"] #migrasiScPage #bodyDetail td { border-color:#334155 !important; }
  :root[data-monbis-theme="dark"] #migrasiScPage #infoMigrasiSC,
  :root[data-monbis-theme="dark"] #modalDetail > div.relative { color:#cbd5e1 !important; }

  @media (max-width:767px) {
      #migrasiScPage { padding:8px !important; }
      #migrasiScPage .mig-filter-card { padding:10px !important; border-radius:12px !important; }
      .mig-header-actions { top:9px; right:10px; }
      .mig-title-wrap { padding-right:82px; }
      #migrasiScPage .mig-main-title { max-width:calc(100vw - 126px); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
      #migrasiScPage #tabelMigrasiSC { min-width:940px; }
  }

  /* Final table polish: neutral header, semantic movement backgrounds, compact typography */
  #migrasiScPage #tabelMigrasiSC thead th,
  #migrasiScPage #tabelMigrasiSC thead tr.mig-row-1 th {
      background:#f8fafc !important;
      color:#334155 !important;
      border-color:#dbe3ee !important;
      font-size:10px !important;
      font-weight:700 !important;
      letter-spacing:.025em !important;
      line-height:1.2 !important;
  }
  #migrasiScPage #tabelMigrasiSC thead tr.mig-row-tot th {
      background:#f1f5f9 !important;
      color:#334155 !important;
      border-color:#dbe3ee !important;
      font-size:10px !important;
      font-weight:700 !important;
  }
  #migrasiScPage #tabelMigrasiSC thead th.sticky-left,
  #migrasiScPage #tabelMigrasiSC thead tr.mig-row-tot th.sticky-left {
      background:#eef2f7 !important;
      color:#334155 !important;
      box-shadow:inset -1px -1px 0 #cbd5e1 !important;
  }
  #migrasiScPage #tabelMigrasiSC .mig-empty {
      color:#94a3b8 !important;
      font-weight:600 !important;
  }
  #migrasiScPage #tabelMigrasiSC .mig-pct {
      display:inline-block;
      margin-left:4px;
      color:#64748b;
      font-size:.9em;
      font-weight:600;
      white-space:nowrap;
  }
  #migrasiScPage #summaryCheck .mig-mini-card {
      background:#f8fafc;
      border-color:#dbe3ee;
  }
  /* Total run off diringkas di summary; tabel menampilkan komponen Angsuran dan Lunas. */
  #migrasiScPage #tabelMigrasiSC th:nth-child(12),
  #migrasiScPage #tabelMigrasiSC td:nth-child(12) {
      display:none !important;
  }
  #migrasiScPage #tabelMigrasiSC thead tr.mig-row-2 th {
      background:#f8fafc !important;
      color:#334155 !important;
      font-size:10px !important;
      font-weight:700 !important;
  }
  @media (min-width:768px) {
      #migrasiScPage #tabelMigrasiSC thead th,
      #migrasiScPage #tabelMigrasiSC thead tr.mig-row-tot th { font-size:11px !important; }
  }
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC thead th,
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC thead tr.mig-row-1 th {
      background:#1e293b !important;
      color:#e2e8f0 !important;
      border-color:#475569 !important;
  }
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC thead tr.mig-row-tot th {
      background:#243247 !important;
      color:#e2e8f0 !important;
      border-color:#475569 !important;
  }
  :root[data-monbis-theme="dark"] #migrasiScPage #summaryCheck .mig-mini-card {
      background:#1e293b !important;
      border-color:#475569 !important;
  }
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC .mig-pct { color:#94a3b8 !important; }

  /* Keep the first two context columns visible like migrasi_bucket.php. */
  #migrasiScPage { --mig-first-col:10%; }
  #migrasiScPage #tabelMigrasiSC .sticky-left-2 {
      position:sticky !important;
      left:var(--mig-first-col) !important;
      z-index:29 !important;
      background:#f8fafc !important;
      box-shadow:inset -1px 0 0 #dbe3ee;
  }
  #migrasiScPage #tabelMigrasiSC thead .sticky-left-2 { z-index:59 !important; background:#f8fafc !important; }
  #migrasiScPage #tabelMigrasiSC thead tr.mig-row-tot .sticky-left-2 { z-index:61 !important; background:#f1f5f9 !important; }
  #migrasiScPage #tabelMigrasiSC tbody .sticky-left-2 { background:#ffffff !important; }
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC .sticky-left-2 { background:#1e293b !important; box-shadow:inset -1px 0 0 #475569; }
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC thead .sticky-left-2 { background:#1e293b !important; }
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC tbody .sticky-left-2 { background:#111827 !important; }

  /* Main matrix fits its container without horizontal scroll. */
  #migrasiScPage #matrixScrollArea {
      overflow-x:hidden !important;
      overflow-y:auto !important;
  }
  #migrasiScPage #tabelMigrasiSC {
      width:min(100%, 1440px) !important;
      min-width:min(100%, 1180px) !important;
      max-width:1440px !important;
      table-layout:fixed !important;
  }
  #migrasiScPage #tabelMigrasiSC th,
  #migrasiScPage #tabelMigrasiSC td {
      min-width:0 !important;
      max-width:none !important;
      white-space:normal !important;
      overflow:visible !important;
      text-overflow:clip !important;
      word-break:normal !important;
  }
  /* Nilai nominal dan NOA tidak boleh pecah per digit. */
  #migrasiScPage #tabelMigrasiSC .mig-val,
  #migrasiScPage #tabelMigrasiSC .mig-noa,
  #migrasiScPage #tabelMigrasiSC .mig-pct,
  #migrasiScPage #tabelMigrasiSC .mig-empty {
      white-space:nowrap !important;
      word-break:normal !important;
      overflow:visible !important;
      text-overflow:clip !important;
  }
  #migrasiScPage #tabelMigrasiSC th:nth-child(1),
  #migrasiScPage #tabelMigrasiSC td:nth-child(1) { width:10% !important; }
  #migrasiScPage #tabelMigrasiSC th:nth-child(2),
  #migrasiScPage #tabelMigrasiSC td:nth-child(2) { width:10% !important; }
  #migrasiScPage #tabelMigrasiSC th:nth-child(3),
  #migrasiScPage #tabelMigrasiSC td:nth-child(3),
  #migrasiScPage #tabelMigrasiSC th:nth-child(4),
  #migrasiScPage #tabelMigrasiSC td:nth-child(4),
  #migrasiScPage #tabelMigrasiSC th:nth-child(5),
  #migrasiScPage #tabelMigrasiSC td:nth-child(5),
  #migrasiScPage #tabelMigrasiSC th:nth-child(6),
  #migrasiScPage #tabelMigrasiSC td:nth-child(6),
  #migrasiScPage #tabelMigrasiSC th:nth-child(7),
  #migrasiScPage #tabelMigrasiSC td:nth-child(7),
  #migrasiScPage #tabelMigrasiSC th:nth-child(8),
  #migrasiScPage #tabelMigrasiSC td:nth-child(8),
  #migrasiScPage #tabelMigrasiSC th:nth-child(9),
  #migrasiScPage #tabelMigrasiSC td:nth-child(9) { width:9% !important; }
  #migrasiScPage #tabelMigrasiSC th:nth-child(10),
  #migrasiScPage #tabelMigrasiSC td:nth-child(10),
  #migrasiScPage #tabelMigrasiSC th:nth-child(11),
  #migrasiScPage #tabelMigrasiSC td:nth-child(11) { width:8.5% !important; }
  #migrasiScPage #tabelMigrasiSC .sticky-left { width:10% !important; left:0 !important; }
  #migrasiScPage #tabelMigrasiSC .sticky-left-2 { width:10% !important; left:10% !important; }
  #migrasiScPage #tabelMigrasiSC tbody td:not(.sticky-left) {
      padding-left:2px !important;
      padding-right:2px !important;
  }
  #migrasiScPage #rowTotalMigrasiAtas th:not(.sticky-left) {
      padding-left:2px !important;
      padding-right:2px !important;
  }
  #migrasiScPage #tabelMigrasiSC .mig-val { font-size:clamp(8px, .72vw, 12px) !important; }
  #migrasiScPage #tabelMigrasiSC .mig-noa { font-size:clamp(7px, .55vw, 10px) !important; }
  #migrasiScPage #tabelMigrasiSC .mig-pct { display:block; margin-left:0; }
  #migrasiScPage #tabelMigrasiSC .mig-val,
  #migrasiScPage #tabelMigrasiSC .mig-noa,
  #migrasiScPage #tabelMigrasiSC .mig-pct { text-align:right !important; }

  @media (max-width:767px) {
      /* Matriks padat tetap terbaca di layar kecil melalui scroll internal,
         tanpa membuat seluruh halaman ikut melebar. */
      #migrasiScPage #matrixScrollArea { overflow-x:auto !important; }
      #migrasiScPage #tabelMigrasiSC {
          width:754px !important;
          min-width:754px !important;
          max-width:none !important;
      }
      #migrasiScPage #tabelMigrasiSC .mig-val { font-size:7.5px !important; }
      #migrasiScPage #tabelMigrasiSC .mig-noa { font-size:6.5px !important; }

      /* Di mobile hanya DPD yang dikunci. M-1 harus ikut bergeser agar tidak
         menutupi bucket actual ketika tabel di-swipe ke kanan. */
      #migrasiScPage #tabelMigrasiSC .sticky-left-2 {
          left:auto !important;
          z-index:auto !important;
          position:static !important;
          box-shadow:none !important;
      }
  }

  /* Modal detail: compact desktop toolbar + card layout on mobile */
  #modalDetail .modal-detail-shell {
      width:min(1480px, calc(100vw - 24px)) !important;
      height:min(92vh, 900px) !important;
      max-height:calc(100vh - 24px) !important;
      border:1px solid #dbe3ee;
      border-radius:18px !important;
  }
  #modalDetail .modal-detail-header { border-color:#e2e8f0 !important; }
  #modalDetail .modal-detail-topbar {
      min-height:62px;
      padding:13px 18px !important;
  }
  #modalDetail .modal-detail-title {
      color:#1e293b !important;
      font-size:18px !important;
      letter-spacing:-.02em;
  }
  #modalDetail .modal-detail-toolbar {
      display:flex;
      align-items:center;
      justify-content:space-between;
      gap:10px;
      padding:0 18px 12px;
  }
  #modalDetail .modal-detail-search-row {
      flex:1 1 280px;
      padding:0 !important;
  }
  #modalDetail .modal-detail-search-row > div { width:min(100%, 360px) !important; }
  #modalDetail .modal-detail-controls {
      width:auto !important;
      flex:0 0 auto;
      border:0 !important;
      padding:0 !important;
      overflow:visible !important;
  }
  #modalDetail .modal-detail-controls select {
      width:140px !important;
      height:36px !important;
      border-radius:9px !important;
      background:#f8fafc !important;
      color:#334155 !important;
      border-color:#dbe3ee !important;
      font-size:11px !important;
  }
  #modalDetail .modal-detail-controls button {
      height:36px !important;
      min-width:42px;
      border-radius:9px !important;
  }
  #modalDetail .modal-detail-body {
      padding:12px !important;
      background:#f8fafc !important;
  }
  #modalDetail #tableExportMigrasi {
      width:max-content;
      min-width:100%;
      border:1px solid #dbe3ee;
      border-radius:12px;
      overflow:visible;
      box-shadow:0 2px 8px rgba(15,23,42,.04);
  }
  #modalDetail #headModalMigrasi th {
      background:#f1f5f9 !important;
      color:#475569 !important;
      border-color:#dbe3ee !important;
      font-size:10px !important;
      font-weight:600 !important;
      letter-spacing:.03em !important;
      white-space:nowrap;
  }
  #modalDetail #bodyDetail td {
      color:#334155;
      border-color:#e2e8f0 !important;
      background:#fff;
      font-size:11px !important;
      font-weight:400 !important;
  }
  #modalDetail #bodyDetail td .font-bold,
  #modalDetail #bodyDetail td.font-bold { font-weight:500 !important; }
  #modalDetail #bodyDetail tr:hover td { background:#f8fafc !important; }
  #modalDetail #pageInfo { color:#475569 !important; background:#f1f5f9 !important; }
  #mobileDetailMigrasi { display:none; }
  .mig-mobile-detail-card {
      padding:12px;
      border:1px solid #dbe3ee;
      border-radius:13px;
      background:#fff;
      box-shadow:0 2px 8px rgba(15,23,42,.04);
  }
  .mig-mobile-detail-head {
      display:flex;
      align-items:flex-start;
      justify-content:space-between;
      gap:8px;
      padding-bottom:9px;
      border-bottom:1px solid #eef2f7;
  }
  .mig-mobile-detail-name { color:#1e293b; font-size:12px; font-weight:600; line-height:1.25; }
  .mig-mobile-detail-meta { margin-top:3px; color:#64748b; font-size:9px; line-height:1.3; }
  .mig-mobile-detail-status {
      flex:0 0 auto;
      padding:4px 7px;
      border:1px solid #bfdbfe;
      border-radius:999px;
      background:#eff6ff;
      color:#1d4ed8;
      font-size:8px;
      font-weight:600;
      white-space:nowrap;
  }
  .mig-mobile-detail-address { margin:9px 0; color:#64748b; font-size:9px; line-height:1.35; }
  .mig-mobile-detail-grid {
      display:grid;
      grid-template-columns:repeat(2, minmax(0, 1fr));
      gap:7px;
  }
  .mig-mobile-detail-item {
      min-width:0;
      padding:8px;
      border:1px solid #eef2f7;
      border-radius:8px;
      background:#f8fafc;
  }
  .mig-mobile-detail-item span {
      display:block;
      margin-bottom:3px;
      color:#64748b;
      font-size:8px;
      font-weight:700;
      text-transform:uppercase;
      letter-spacing:.04em;
  }
  .mig-mobile-detail-item strong {
      display:block;
      overflow:hidden;
      color:#1e293b;
      font-size:10px;
      font-weight:800;
      text-overflow:ellipsis;
      white-space:nowrap;
  }
  .mig-mobile-detail-foot {
      display:flex;
      justify-content:space-between;
      gap:8px;
      margin-top:9px;
      color:#64748b;
      font-size:9px;
  }
  :root[data-monbis-theme="dark"] #modalDetail .modal-detail-shell,
  :root[data-monbis-theme="dark"] #modalDetail .modal-detail-header,
  :root[data-monbis-theme="dark"] #modalDetail .modal-detail-toolbar,
  :root[data-monbis-theme="dark"] #modalDetail .modal-detail-search-row,
  :root[data-monbis-theme="dark"] #modalDetail .modal-detail-controls,
  :root[data-monbis-theme="dark"] #modalDetail .modal-detail-footer { background:#111827 !important; border-color:#334155 !important; }
  :root[data-monbis-theme="dark"] #modalDetail .modal-detail-title,
  :root[data-monbis-theme="dark"] #modalDetail #bodyDetail td { color:#e2e8f0 !important; }
  :root[data-monbis-theme="dark"] #modalDetail .modal-detail-body { background:#0f172a !important; }
  :root[data-monbis-theme="dark"] #modalDetail #tableExportMigrasi,
  :root[data-monbis-theme="dark"] #modalDetail #bodyDetail td { border-color:#334155 !important; }
  :root[data-monbis-theme="dark"] #modalDetail #headModalMigrasi th { background:#1e293b !important; color:#cbd5e1 !important; border-color:#475569 !important; }
  :root[data-monbis-theme="dark"] .mig-mobile-detail-card { background:#111827; border-color:#334155; }
  :root[data-monbis-theme="dark"] .mig-mobile-detail-name,
  :root[data-monbis-theme="dark"] .mig-mobile-detail-item strong { color:#e2e8f0; }
  :root[data-monbis-theme="dark"] .mig-mobile-detail-item { background:#1e293b; border-color:#334155; }

  @media (max-width:767px) {
      #modalDetail { padding:0 !important; }
      #modalDetail .modal-detail-shell {
          width:100% !important;
          height:100dvh !important;
          max-height:none !important;
          border:0 !important;
          border-radius:0 !important;
      }
      #modalDetail .modal-detail-topbar { min-height:54px; padding:10px 12px !important; }
      #modalDetail .modal-detail-title { font-size:15px !important; }
      #modalDetail .modal-detail-toolbar {
          display:grid;
          grid-template-columns:minmax(0, 1fr);
          gap:8px;
          padding:0 12px 10px;
      }
      #modalDetail .modal-detail-search-row { width:100%; }
      #modalDetail .modal-detail-search-row > div { width:100% !important; }
      #modalDetail .modal-detail-controls {
          display:grid !important;
          grid-template-columns:minmax(0, 1fr) minmax(0, 1fr) 40px;
          gap:6px !important;
          width:100% !important;
      }
      #modalDetail .modal-detail-controls select { width:100% !important; height:34px !important; font-size:10px !important; }
      #modalDetail .modal-detail-controls button { width:40px !important; height:34px !important; padding:0 !important; }
      #modalDetail .modal-detail-controls button span { display:none !important; }
      #modalDetail .modal-detail-body { padding:9px !important; }
      #modalDetail #tableExportMigrasi { display:none !important; }
      #modalDetail #mobileDetailMigrasi { display:grid !important; gap:8px; }
      #modalDetail .modal-detail-body:has(#mobileDetailMigrasi) { overflow-y:auto !important; overflow-x:hidden !important; }
      #modalDetail .modal-detail-footer { padding:9px 12px !important; }
  }

  /* Modal detail polish: clean surface, calmer table, and better mobile cards. */
  body.modal-detail-open { overflow:hidden !important; }
  #modalDetail > .absolute {
      background:rgba(15,23,42,.64) !important;
      backdrop-filter:blur(5px);
  }
  #modalDetail .modal-detail-shell {
      width:min(1520px, calc(100vw - 32px)) !important;
      height:min(90vh, 860px) !important;
      max-height:calc(100vh - 32px) !important;
      background:#fff !important;
      border:1px solid #d9e2ee !important;
      border-radius:20px !important;
      box-shadow:0 24px 70px rgba(15,23,42,.24) !important;
  }
  #modalDetail .modal-detail-header {
      background:#fff !important;
      border-bottom:1px solid #e8eef5 !important;
      box-shadow:0 2px 10px rgba(15,23,42,.035);
  }
  #modalDetail .modal-detail-topbar {
      min-height:68px !important;
      padding:16px 20px 13px !important;
      border-bottom:0 !important;
  }
  #modalDetail .modal-detail-title {
      color:#172033 !important;
      font-size:19px !important;
      line-height:1.15 !important;
      letter-spacing:-.025em !important;
  }
  #modalDetail .modal-detail-title > span:first-child {
      display:block !important;
      width:6px !important;
      height:24px !important;
      background:#2563eb !important;
      border-radius:999px !important;
  }
  #modalDetail #badgeMigrasi {
      border:1px solid #bfdbfe !important;
      background:#eff6ff !important;
      color:#1d4ed8 !important;
      border-radius:999px !important;
      box-shadow:none !important;
      font-family:inherit !important;
      font-weight:700 !important;
      line-height:1.2 !important;
  }
  #modalDetail .modal-detail-topbar > button {
      width:34px !important;
      height:34px !important;
      border:1px solid #fee2e2 !important;
      background:#fff7f7 !important;
      color:#ef4444 !important;
      border-radius:10px !important;
      font-size:18px !important;
  }
  #modalDetail .modal-detail-topbar > button:hover {
      background:#ef4444 !important;
      border-color:#ef4444 !important;
      color:#fff !important;
  }
  #modalDetail .modal-detail-toolbar {
      display:grid !important;
      grid-template-columns:minmax(240px,1fr) auto !important;
      align-items:center !important;
      gap:14px !important;
      padding:0 20px 15px !important;
      background:#fff !important;
  }
  #modalDetail .modal-detail-search-row {
      min-width:0 !important;
      padding:0 !important;
      background:transparent !important;
  }
  #modalDetail .modal-detail-search-row > div { width:min(100%,420px) !important; }
  #modalDetail #search_nasabah {
      height:38px !important;
      padding-left:36px !important;
      border:1px solid #d7e1ee !important;
      border-radius:10px !important;
      background:#f8fafc !important;
      color:#1e293b !important;
      font-size:11px !important;
      box-shadow:none !important;
  }
  #modalDetail #search_nasabah:focus {
      background:#fff !important;
      border-color:#93c5fd !important;
      box-shadow:0 0 0 3px rgba(37,99,235,.10) !important;
  }
  #modalDetail .modal-detail-controls {
      display:flex !important;
      align-items:center !important;
      justify-content:flex-end !important;
      gap:8px !important;
      width:auto !important;
      padding:0 !important;
      border:0 !important;
      overflow:visible !important;
  }
  #modalDetail .modal-detail-controls select {
      width:156px !important;
      height:38px !important;
      padding:0 30px 0 11px !important;
      border:1px solid #d7e1ee !important;
      border-radius:10px !important;
      background:#fff !important;
      color:#334155 !important;
      font-size:11px !important;
      font-weight:600 !important;
      box-shadow:none !important;
  }
  #modalDetail .modal-detail-controls select:focus {
      border-color:#93c5fd !important;
      box-shadow:0 0 0 3px rgba(37,99,235,.10) !important;
  }
  #modalDetail .modal-detail-controls button {
      width:42px !important;
      min-width:42px !important;
      height:38px !important;
      padding:0 !important;
      border-radius:10px !important;
      box-shadow:0 5px 12px rgba(5,150,105,.16) !important;
  }
  #modalDetail .modal-detail-controls button svg { width:17px !important; height:17px !important; }
  #modalDetail .modal-detail-body {
      padding:16px !important;
      background:#f6f8fb !important;
  }
  #modalDetail #tableExportMigrasi {
      width:max-content !important;
      min-width:100% !important;
      border:1px solid #dbe4ef !important;
      border-radius:13px !important;
      border-collapse:separate !important;
      border-spacing:0 !important;
      overflow:visible !important;
      box-shadow:0 5px 16px rgba(15,23,42,.045) !important;
  }
  #modalDetail #headModalMigrasi th {
      height:44px !important;
      padding:9px 10px !important;
      background:#eef3f8 !important;
      color:#475569 !important;
      border-color:#dbe4ef !important;
      font-size:10px !important;
      font-weight:700 !important;
      letter-spacing:.025em !important;
      line-height:1.2 !important;
      white-space:nowrap !important;
  }
  #modalDetail #headModalMigrasi th:first-child { border-top-left-radius:12px; }
  #modalDetail #headModalMigrasi th:last-child { border-top-right-radius:12px; }
  #modalDetail #bodyDetail td {
      height:48px !important;
      padding:8px 10px !important;
      color:#334155 !important;
      background:#fff !important;
      border-color:#e8eef5 !important;
      font-size:11px !important;
      font-weight:500 !important;
      line-height:1.25 !important;
      vertical-align:middle !important;
  }
  #modalDetail #bodyDetail tr:nth-child(even) td { background:#fbfdff !important; }
  #modalDetail #bodyDetail tr:hover td { background:#f1f7ff !important; }
  #modalDetail #bodyDetail td .font-bold,
  #modalDetail #bodyDetail td.font-bold { font-weight:650 !important; }
  #modalDetail .modal-detail-footer {
      min-height:64px !important;
      padding:12px 20px !important;
      background:#fff !important;
      border-top:1px solid #e8eef5 !important;
  }
  #modalDetail #pageInfo {
      padding:7px 10px !important;
      border:1px solid #e2e8f0 !important;
      border-radius:8px !important;
      background:#f8fafc !important;
      color:#64748b !important;
      font-size:10px !important;
      font-weight:600 !important;
  }
  #modalDetail .modal-detail-footer button {
      min-width:78px;
      height:34px;
      border-radius:9px;
      font-size:11px;
  }
  #modalDetail .modal-detail-footer button:not(:disabled):hover {
      border-color:#93c5fd !important;
      background:#eff6ff !important;
      color:#1d4ed8 !important;
  }
  #mobileDetailMigrasi { display:none; }
  #mobileDetailMigrasi .mig-mobile-detail-card {
      padding:14px !important;
      border:1px solid #dce5ef !important;
      border-radius:14px !important;
      background:#fff !important;
      box-shadow:0 4px 12px rgba(15,23,42,.045) !important;
  }
  #mobileDetailMigrasi .mig-mobile-detail-head {
      padding-bottom:11px !important;
      border-bottom:1px solid #edf2f7 !important;
  }
  #mobileDetailMigrasi .mig-mobile-detail-name {
      color:#1e293b !important;
      font-size:13px !important;
      font-weight:700 !important;
  }
  #mobileDetailMigrasi .mig-mobile-detail-meta,
  #mobileDetailMigrasi .mig-mobile-detail-address,
  #mobileDetailMigrasi .mig-mobile-detail-foot { color:#64748b !important; font-size:10px !important; }
  #mobileDetailMigrasi .mig-mobile-detail-address { margin:11px 0 !important; line-height:1.45 !important; }
  #mobileDetailMigrasi .mig-mobile-detail-status {
      padding:5px 8px !important;
      border:1px solid #bfdbfe !important;
      background:#eff6ff !important;
      color:#1d4ed8 !important;
      font-size:9px !important;
  }
  #mobileDetailMigrasi .mig-mobile-detail-grid { gap:8px !important; }
  #mobileDetailMigrasi .mig-mobile-detail-item {
      padding:9px !important;
      border:1px solid #edf2f7 !important;
      border-radius:9px !important;
      background:#f8fafc !important;
  }
  #mobileDetailMigrasi .mig-mobile-detail-item span { color:#64748b !important; font-size:8px !important; }
  #mobileDetailMigrasi .mig-mobile-detail-item strong { color:#1e293b !important; font-size:10px !important; }

  :root[data-monbis-theme="dark"] #modalDetail .modal-detail-shell,
  :root[data-monbis-theme="dark"] #modalDetail .modal-detail-header,
  :root[data-monbis-theme="dark"] #modalDetail .modal-detail-toolbar,
  :root[data-monbis-theme="dark"] #modalDetail .modal-detail-search-row,
  :root[data-monbis-theme="dark"] #modalDetail .modal-detail-footer { background:#111827 !important; border-color:#263449 !important; }
  :root[data-monbis-theme="dark"] #modalDetail .modal-detail-title { color:#f1f5f9 !important; }
  :root[data-monbis-theme="dark"] #modalDetail #search_nasabah,
  :root[data-monbis-theme="dark"] #modalDetail .modal-detail-controls select { background:#172236 !important; border-color:#334155 !important; color:#e2e8f0 !important; }
  :root[data-monbis-theme="dark"] #modalDetail .modal-detail-body { background:#0b1220 !important; }
  :root[data-monbis-theme="dark"] #modalDetail #tableExportMigrasi { border-color:#334155 !important; }
  :root[data-monbis-theme="dark"] #modalDetail #headModalMigrasi th { background:#1c2a3d !important; color:#cbd5e1 !important; border-color:#334155 !important; }
  :root[data-monbis-theme="dark"] #modalDetail #bodyDetail td { background:#111827 !important; color:#e2e8f0 !important; border-color:#263449 !important; }
  :root[data-monbis-theme="dark"] #modalDetail #bodyDetail tr:nth-child(even) td { background:#142033 !important; }
  :root[data-monbis-theme="dark"] #modalDetail #bodyDetail tr:hover td { background:#1a3150 !important; }
  :root[data-monbis-theme="dark"] #modalDetail #pageInfo { background:#172236 !important; border-color:#334155 !important; color:#cbd5e1 !important; }
  :root[data-monbis-theme="dark"] #mobileDetailMigrasi .mig-mobile-detail-card { background:#111827 !important; border-color:#334155 !important; }
  :root[data-monbis-theme="dark"] #mobileDetailMigrasi .mig-mobile-detail-name,
  :root[data-monbis-theme="dark"] #mobileDetailMigrasi .mig-mobile-detail-item strong { color:#f1f5f9 !important; }
  :root[data-monbis-theme="dark"] #mobileDetailMigrasi .mig-mobile-detail-item { background:#172236 !important; border-color:#334155 !important; }

  @media (max-width:767px) {
      #modalDetail .modal-detail-shell {
          width:100% !important;
          height:100dvh !important;
          max-height:none !important;
          border:0 !important;
          border-radius:0 !important;
      }
      #modalDetail .modal-detail-topbar { min-height:58px !important; padding:12px 14px 10px !important; }
      #modalDetail .modal-detail-title { font-size:16px !important; }
      #modalDetail .modal-detail-title > span:first-child { width:5px !important; height:20px !important; }
      #modalDetail .modal-detail-toolbar {
          grid-template-columns:minmax(0,1fr) !important;
          gap:9px !important;
          padding:0 14px 12px !important;
      }
      #modalDetail #search_nasabah { height:36px !important; font-size:10px !important; }
      #modalDetail .modal-detail-controls {
          display:grid !important;
          grid-template-columns:minmax(0,1fr) minmax(0,1fr) 40px !important;
          gap:6px !important;
          width:100% !important;
      }
      #modalDetail .modal-detail-controls select { width:100% !important; height:34px !important; font-size:10px !important; }
      #modalDetail .modal-detail-controls button { width:40px !important; min-width:40px !important; height:34px !important; }
      #modalDetail .modal-detail-controls button span { display:none !important; }
      #modalDetail .modal-detail-body { padding:10px !important; }
      #modalDetail #tableExportMigrasi { display:none !important; }
      #modalDetail #mobileDetailMigrasi { display:grid !important; gap:9px !important; }
      #modalDetail .modal-detail-footer { min-height:58px !important; padding:9px 12px !important; }
      #modalDetail .modal-detail-footer button { min-width:68px; height:32px; font-size:10px; }
  }

  /* Header satu baris di desktop, turun rapi hanya saat layar sempit. */
  #modalDetail .modal-detail-heading { min-width:0; }
  #modalDetail .modal-detail-subtitle {
      margin:5px 0 0 15px;
      color:#64748b;
      font-size:10px;
      line-height:1.2;
  }
  #modalDetail .modal-detail-inline-actions {
      display:flex;
      align-items:center;
      justify-content:flex-end;
      gap:8px;
      min-width:0;
  }
  #modalDetail .modal-detail-inline-actions .modal-detail-toolbar {
      display:flex !important;
      align-items:center !important;
      gap:8px !important;
      padding:0 !important;
      background:transparent !important;
  }
  #modalDetail .modal-detail-inline-actions .modal-detail-search-row {
      width:232px !important;
      flex:0 0 232px !important;
  }
  #modalDetail .modal-detail-inline-actions .modal-detail-controls {
      display:flex !important;
      width:auto !important;
      gap:8px !important;
  }
  #modalDetail .modal-detail-inline-actions .modal-detail-controls select {
      width:142px !important;
  }
  #modalDetail .modal-detail-inline-actions > button {
      width:34px !important;
      min-width:34px !important;
      height:34px !important;
  }

  @media (max-width:767px) {
      #modalDetail .modal-detail-topbar {
          position:relative;
          display:flex !important;
          flex-wrap:wrap !important;
          align-items:center !important;
          padding:12px 14px 11px !important;
      }
      #modalDetail .modal-detail-heading {
          width:100%;
          padding-right:90px;
      }
      #modalDetail .modal-detail-subtitle { margin-left:11px; font-size:9px; }
      #modalDetail .modal-detail-inline-actions {
          display:contents !important;
      }
      #modalDetail .modal-detail-inline-actions .modal-detail-toolbar {
          display:grid !important;
          grid-template-columns:minmax(0,1fr) !important;
          gap:8px !important;
          width:100% !important;
          margin-top:10px;
      }
      #modalDetail .modal-detail-inline-actions .modal-detail-search-row {
          width:100% !important;
          flex:none !important;
      }
      #modalDetail .modal-detail-inline-actions .modal-detail-controls {
          display:grid !important;
          grid-template-columns:minmax(0,1fr) minmax(0,1fr) !important;
          width:100% !important;
          gap:6px !important;
      }
      #modalDetail .modal-detail-inline-actions .modal-detail-controls select { width:100% !important; }
      #modalDetail .modal-detail-controls button[onclick^="exportExcelDetailMigrasi"] {
          position:absolute;
          top:11px;
          right:54px;
          width:34px !important;
          min-width:34px !important;
          height:34px !important;
          margin:0 !important;
          padding:0 !important;
      }
      #modalDetail .modal-detail-inline-actions > button {
          position:absolute;
          top:12px;
          right:14px;
          width:32px !important;
          min-width:32px !important;
          height:32px !important;
      }
  }

  #modalDetail .modal-detail-body #tableExportMigrasi thead th {
      position:sticky !important;
      top:0 !important;
      z-index:60 !important;
  }
  #modalDetail .modal-detail-body #tableExportMigrasi thead th.mod-freeze-nas,
  #modalDetail .modal-detail-body #tableExportMigrasi thead th.mod-freeze-nas-lunas {
      left:0 !important;
      z-index:80 !important;
  }
  #modalDetail .modal-detail-body #tableExportMigrasi tbody td.mod-td-nas,
  #modalDetail .modal-detail-body #tableExportMigrasi tbody td.mod-td-nas-lunas {
      position:sticky !important;
      left:0 !important;
      z-index:30 !important;
  }

  /* Keep the matrix inside its own touch-scroll area on narrow screens. */
  .mig-mobile-scroll-hint { display:none; }
  #mobileMatrixView { display:none; }
  #migrasiScPage #matrixScrollArea {
      min-width:0;
      max-width:100%;
      overscroll-behavior:contain;
      -webkit-overflow-scrolling:touch;
      scrollbar-width:thin;
      scrollbar-color:#cbd5e1 #f1f5f9;
  }
  #migrasiScPage #tabelMigrasiSC th,
  #migrasiScPage #tabelMigrasiSC td {
      overflow:hidden !important;
      text-overflow:ellipsis !important;
  }
  #migrasiScPage #tabelMigrasiSC .mig-val,
  #migrasiScPage #tabelMigrasiSC .mig-noa,
  #migrasiScPage #tabelMigrasiSC .mig-pct,
  #migrasiScPage #tabelMigrasiSC .mig-empty { overflow:hidden !important; text-overflow:ellipsis !important; }
  #migrasiScPage #matrixScrollArea::-webkit-scrollbar { height:7px; width:7px; }
  #migrasiScPage #matrixScrollArea::-webkit-scrollbar-thumb { background:#cbd5e1; border-radius:999px; }

  /* One scrollport owns both sticky table axes in the detail modal. */
  #modalDetail .modal-detail-body {
      display:flex !important;
      flex-direction:column;
      min-height:0;
      overflow:hidden !important;
      padding:0 !important;
  }
  #modalDetail .modal-detail-table-scroll {
      position:relative;
      flex:1 1 auto;
      min-width:0;
      min-height:0;
      max-width:100%;
      overflow:auto;
      overscroll-behavior:contain;
      -webkit-overflow-scrolling:touch;
      isolation:isolate;
      scrollbar-width:thin;
  }
  #modalDetail #tableExportMigrasi { margin:0; border-collapse:separate; border-spacing:0; }
  #modalDetail #headModalMigrasi th {
      position:sticky !important;
      top:0 !important;
      z-index:20 !important;
      background:#f1f5f9 !important;
  }
  #modalDetail #headModalMigrasi th.mod-freeze-nas,
  #modalDetail #headModalMigrasi th.mod-freeze-nas-lunas {
      left:0 !important;
      z-index:40 !important;
      background:#f1f5f9 !important;
  }
  #modalDetail #bodyDetail td.mod-td-nas,
  #modalDetail #bodyDetail td.mod-td-nas-lunas {
      position:sticky !important;
      left:0 !important;
      z-index:10 !important;
      background:#fff !important;
  }
  #modalDetail #bodyDetail tr:nth-child(even) td.mod-td-nas,
  #modalDetail #bodyDetail tr:nth-child(even) td.mod-td-nas-lunas { background:#f8fafc !important; }
  #modalDetail #bodyDetail tr:hover td.mod-td-nas,
  #modalDetail #bodyDetail tr:hover td.mod-td-nas-lunas { background:#f1f5f9 !important; }
  :root[data-monbis-theme="dark"] #modalDetail #headModalMigrasi th,
  :root[data-monbis-theme="dark"] #modalDetail #headModalMigrasi th.mod-freeze-nas,
  :root[data-monbis-theme="dark"] #modalDetail #headModalMigrasi th.mod-freeze-nas-lunas { background:#1e293b !important; }
  :root[data-monbis-theme="dark"] #modalDetail #bodyDetail td.mod-td-nas,
  :root[data-monbis-theme="dark"] #modalDetail #bodyDetail td.mod-td-nas-lunas { background:#111827 !important; }
  :root[data-monbis-theme="dark"] #modalDetail #bodyDetail tr:nth-child(even) td.mod-td-nas,
  :root[data-monbis-theme="dark"] #modalDetail #bodyDetail tr:nth-child(even) td.mod-td-nas-lunas { background:#1e293b !important; }

  @media (max-width:767px) {
      #migrasiScPage {
          width:100%;
          max-width:100vw;
          height:calc(100dvh - 60px) !important;
          min-height:0;
          padding:6px !important;
      }
      #migrasiScPage .mig-mobile-scroll-hint,
      #migrasiScPage #matrixScrollArea { display:none !important; }
      #migrasiScPage #mobileMatrixView {
          display:flex !important;
          flex:1 1 auto;
          flex-direction:column;
          min-width:0;
          min-height:0;
          width:100%;
          overflow:hidden;
          border:1px solid #dce5ef;
          border-radius:12px;
          background:#f5f8fc;
          overscroll-behavior:contain;
      }
      #migrasiScPage #mobileMatrixTableScroll {
          flex:1 1 auto;
          min-width:0;
          min-height:0;
          width:100%;
          overflow:auto;
          overscroll-behavior:contain;
          -webkit-overflow-scrolling:touch;
          scrollbar-width:thin;
          scrollbar-color:#cbd5e1 #f1f5f9;
      }

      #modalDetail .modal-detail-body {
          display:block !important;
          overflow:auto !important;
          padding:10px !important;
      }
      #modalDetail .modal-detail-table-scroll { display:none !important; }
      #modalDetail .modal-detail-controls {
          grid-template-columns:minmax(0,1fr) minmax(0,1fr) !important;
      }
      #modalDetail .modal-detail-controls button[onclick^="exportExcelDetailMigrasi"] {
          width:34px !important;
          min-width:34px !important;
          height:34px !important;
          padding-left:0 !important;
          padding-right:0 !important;
      }
  }

  #migrasiScPage { padding-top:8px !important; }
  main:has(> #migrasiScPage) { padding-top:4px !important; }

  @media (max-width:767px) {
      #migrasiScPage { padding-top:6px !important; }
      #migrasiScPage #mobileMatrixTable {
          width:778px;
          min-width:778px;
          max-width:none;
          table-layout:fixed;
          border-collapse:separate;
          border-spacing:0;
          color:#334155;
          font-size:8px;
      }
      #migrasiScPage #mobileMatrixTable th,
      #migrasiScPage #mobileMatrixTable td {
          box-sizing:border-box;
          height:54px;
          min-width:0;
          padding:4px 3px;
          overflow:hidden;
          border-right:1px solid #e2e8f0;
          border-bottom:1px solid #e5ebf2;
          background:#fff;
          vertical-align:middle;
      }
      #migrasiScPage #mobileMatrixTable thead th {
          position:sticky;
          z-index:40;
          padding:4px 3px;
          color:#475569;
          background:#f1f5f9;
          text-align:center;
          text-transform:uppercase;
          font-size:7px;
          font-weight:800;
          line-height:1.15;
      }
      #migrasiScPage #mobileMatrixTable thead tr:first-child th { top:0; height:32px; }
      #migrasiScPage #mobileMatrixTable thead tr:nth-child(2) th { top:32px; height:30px; z-index:39; }
      #migrasiScPage #mobileMatrixTable thead th[rowspan="2"] { top:0; z-index:50; }
      #migrasiScPage #mobileMatrixTable .mobile-dpd-cell {
          position:relative !important;
          left:auto !important;
          z-index:30 !important;
          width:76px;
          min-width:76px;
          max-width:76px;
          color:#334155;
          background:#fff;
          text-align:left;
          white-space:nowrap;
          font-size:8px;
          font-weight:800;
          isolation:isolate;
          transform:translate3d(var(--mobile-dpd-offset, 0px), 0, 0);
          box-shadow:inset -1px 0 #d7e0ea;
      }
      #migrasiScPage #mobileMatrixTable .mobile-dpd-label {
          display:block;
          position:relative;
          z-index:1;
          overflow:visible;
          color:inherit;
          white-space:nowrap;
      }
      #migrasiScPage #mobileMatrixTable thead .mobile-dpd-cell {
          position:sticky !important;
          top:0 !important;
          left:auto !important;
          z-index:60 !important;
          background:#eaf0f6;
      }
      #migrasiScPage #mobileMatrixTable tbody tr:nth-child(even) td { background:#f8fafc; }
      #migrasiScPage #mobileMatrixTable tbody tr:nth-child(even) .mobile-dpd-cell { background:#f3f6fa; }
      #migrasiScPage #mobileMatrixTable tbody .mobile-matrix-total > * {
          background:#eaf0f6;
          font-weight:800;
      }
      #migrasiScPage #mobileMatrixTable tbody .mobile-matrix-total .mobile-dpd-cell { background:#e1e9f2; }
      #migrasiScPage #mobileMatrixTable td { text-align:right; }
      #migrasiScPage #mobileMatrixTable .mig-val { margin:0; text-align:right; white-space:nowrap; font-size:7.5px; font-weight:750; line-height:1.15; }
      #migrasiScPage #mobileMatrixTable .mig-noa,
      #migrasiScPage #mobileMatrixTable .mig-pct { margin-top:2px; color:#718096; text-align:right; white-space:nowrap; font-size:6.5px; line-height:1.1; }
      #migrasiScPage #mobileMatrixTable .mobile-matrix-empty { color:#94a3b8; text-align:center; }
      #migrasiScPage #mobileMatrixTable .mobile-matrix-spread { color:#94a3b8; text-align:center; font-size:7px; font-style:italic; }
      #migrasiScPage #mobileMatrixTable .mobile-matrix-detail { padding:0; }
      #migrasiScPage #mobileMatrixTable .mobile-matrix-detail button {
          display:flex;
          width:100%;
          height:100%;
          flex-direction:column;
          align-items:flex-end;
          justify-content:center;
          padding:4px 3px;
          border:0;
          background:transparent;
          color:inherit;
          font:inherit;
          text-align:right;
          cursor:pointer;
      }
      #migrasiScPage #mobileMatrixTable .mobile-matrix-detail:hover { filter:brightness(.97); }
      #migrasiScPage #mobileMatrixTable button:focus-visible { position:relative; z-index:35; outline:2px solid #2563eb; outline-offset:-2px; }
      #migrasiScPage #mobileMatrixTable .mobile-matrix-better { background:#d1fae5 !important; }
      #migrasiScPage #mobileMatrixTable .mobile-matrix-worse { background:#fee2e2 !important; }
      #migrasiScPage #mobileMatrixTable .mobile-matrix-message { height:100px; color:#dc2626; text-align:center; font-weight:700; }
      :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixView { border-color:#334155; background:#0f172a; }
      :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable th,
      :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable td { border-color:#334155; background:#111827; color:#e2e8f0; }
      :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable thead th { background:#1e293b; color:#cbd5e1; }
      :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable .mobile-dpd-cell { background:#111827; color:#e2e8f0; }
      :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable thead .mobile-dpd-cell { background:#243247; }
      :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable tbody .mobile-matrix-total > * { background:#243247; }
      :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable tbody .mobile-matrix-total .mobile-dpd-cell { background:#2c3c52; }
      :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable tbody tr:nth-child(even) td { background:#172236; }
      :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable tbody tr:nth-child(even) .mobile-dpd-cell { background:#1c2a3d; }
      :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable .mig-noa,
      :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable .mig-pct { color:#a8b6c8; }
      :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable .mobile-matrix-better { background:#12352f !important; }
      :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable .mobile-matrix-worse { background:#3b2028 !important; }
  }
  @media (max-width:359px) {
      #migrasiScPage #mobileMatrixTable { width:770px; min-width:770px; }
      #migrasiScPage #mobileMatrixTable col:first-child { width:68px !important; }
      #migrasiScPage #mobileMatrixTable .mobile-dpd-cell { width:68px; min-width:68px; max-width:68px; }
  }

  :root[data-monbis-theme="dark"] #migrasiScPage .mig-mobile-filter-btn {
      border-color:#475569;
      background:#0b1220;
      color:#cbd5e1;
      box-shadow:none;
  }
  :root[data-monbis-theme="dark"] #migrasiScPage .mig-mobile-filter-btn.active {
      border-color:#60a5fa;
      background:#172554;
      color:#bfdbfe;
  }
  :root[data-monbis-theme="dark"] #migrasiBucketScNavbarFilterPanel .dashboard-navbar-filter__eyebrow,
  :root[data-monbis-theme="dark"] #migrasiBucketScNavbarFilterPanel .dashboard-navbar-filter__field label { color:#a1a1aa; }
  :root[data-monbis-theme="dark"] #migrasiBucketScNavbarFilterPanel .dashboard-navbar-filter__field input,
  :root[data-monbis-theme="dark"] #migrasiBucketScNavbarFilterPanel .dashboard-navbar-filter__field select { color:#f4f4f5; }
  :root[data-monbis-theme="dark"] #modalDetail .modal-detail-subtitle { color:#a1a1aa !important; }
  :root[data-monbis-theme="dark"] #modalDetail .modal-detail-controls select,
  :root[data-monbis-theme="dark"] #modalDetail #search_nasabah {
      border-color:#475569 !important;
      background:#111827 !important;
      color:#f4f4f5 !important;
  }
  :root[data-monbis-theme="dark"] #modalDetail .modal-detail-controls select option { background:#111827; color:#e2e8f0; }
  :root[data-monbis-theme="dark"] #modalDetail .modal-detail-body { background:#0f172a !important; }

  /* Keep the dark report on the app's slate surfaces, with visible row contrast. */
  :root[data-monbis-theme="dark"] #migrasiScPage { background:#0f172a !important; color:#e2e8f0 !important; }
  :root[data-monbis-theme="dark"] #migrasiScPage .mig-filter-card,
  :root[data-monbis-theme="dark"] #migrasiScPage > div:last-child,
  :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixView,
  :root[data-monbis-theme="dark"] #modalDetail > div.relative {
      background:#111827 !important; border-color:#334155 !important; color:#e2e8f0 !important;
      box-shadow:0 1px 2px rgba(0,0,0,.22);
  }
  :root[data-monbis-theme="dark"] #migrasiScPage .mig-filter-card { box-shadow:0 1px 2px rgba(0,0,0,.22) !important; }
  :root[data-monbis-theme="dark"] #migrasiScPage h1,
  :root[data-monbis-theme="dark"] #migrasiScPage .mig-title-wrap,
  :root[data-monbis-theme="dark"] #migrasiScPage .mig-main-title { color:#f8fafc !important; }
  :root[data-monbis-theme="dark"] #migrasiScPage #matrixScrollArea,
  :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTableScroll,
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC,
  :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable { background:#0f172a !important; color:#e2e8f0 !important; }
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC th,
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC td,
  :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable th,
  :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable td { border-color:#334155 !important; color:#e2e8f0 !important; }
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC thead th,
  :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable thead th { background:#1e293b !important; color:#e2e8f0 !important; border-color:#334155 !important; }
  :root[data-monbis-theme="dark"] #migrasiScPage #rowTotalMigrasiAtas th,
  :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable tbody .mobile-matrix-total > * { background:#243247 !important; color:#f8fafc !important; border-color:#334155 !important; }
  :root[data-monbis-theme="dark"] #migrasiScPage #bodyMatrix tr > td,
  :root[data-monbis-theme="dark"] #migrasiScPage #bodyMatrix tr > th,
  :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable tbody tr > td { background:#111827 !important; color:#e2e8f0 !important; border-color:#334155 !important; }
  :root[data-monbis-theme="dark"] #migrasiScPage #bodyMatrix tr:nth-child(even) > td,
  :root[data-monbis-theme="dark"] #migrasiScPage #bodyMatrix tr:nth-child(even) > th,
  :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable tbody tr:nth-child(even) > td { background:#172236 !important; }
  :root[data-monbis-theme="dark"] #migrasiScPage #bodyMatrix tr:hover > td,
  :root[data-monbis-theme="dark"] #migrasiScPage #bodyMatrix tr:hover > th,
  :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable tbody tr:hover > td { background:#1e293b !important; }
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC .sticky-left,
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC .sticky-left-2,
  :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable .mobile-dpd-cell { background:#111827 !important; color:#f8fafc !important; box-shadow:inset -1px 0 #475569 !important; }
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC tbody tr:nth-child(even) .sticky-left,
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC tbody tr:nth-child(even) .sticky-left-2,
  :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable tbody tr:nth-child(even) .mobile-dpd-cell { background:#172236 !important; }
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC thead .sticky-left,
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC thead .sticky-left-2,
  :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable thead .mobile-dpd-cell { background:#1e293b !important; }
  :root[data-monbis-theme="dark"] #migrasiScPage #rowTotalMigrasiAtas .sticky-left,
  :root[data-monbis-theme="dark"] #migrasiScPage #rowTotalMigrasiAtas .sticky-left-2 { background:#243247 !important; }
  :root[data-monbis-theme="dark"] #migrasiScPage #bodyMatrix tr > td[class~="bg-red-100/80"],
  :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable tbody tr > td.mobile-matrix-worse { background:#4c222b !important; }
  :root[data-monbis-theme="dark"] #migrasiScPage #bodyMatrix tr > td[class~="bg-emerald-100/80"],
  :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable tbody tr > td.mobile-matrix-better { background:#103c33 !important; }
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC .mig-val,
  :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable .mig-val { color:#fafafa !important; }
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC .mig-noa,
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC .mig-pct,
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC .mig-empty,
  :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable .mig-noa,
  :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable .mig-pct,
  :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable .mig-empty,
  :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable .mobile-matrix-empty,
  :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable .mobile-matrix-spread { color:#a1a1aa !important; }
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC td.bg-slate-50\/30 { background:#172236 !important; }
  :root[data-monbis-theme="dark"] #migrasiScPage .mig-mobile-scroll-hint { color:#a1a1aa !important; }
  :root[data-monbis-theme="dark"] #migrasiScPage .mig-mobile-filter-btn { background:#111827 !important; color:#cbd5e1 !important; border-color:#475569 !important; }
  :root[data-monbis-theme="dark"] #migrasiScPage .mig-mobile-filter-btn.active { background:#1e293b !important; color:#f8fafc !important; border-color:#64748b !important; }
  :root[data-monbis-theme="dark"] #migrasiScPage #summaryCheck .mig-mini-card,
  :root[data-monbis-theme="dark"] #migrasiScPage #infoMigrasiSC { background:#111827 !important; border-color:#334155 !important; color:#cbd5e1 !important; }
  :root[data-monbis-theme="dark"] #migrasiScPage .custom-scrollbar::-webkit-scrollbar-thumb { background:#64748b !important; }
  :root[data-monbis-theme="dark"] #modalDetail .modal-detail-shell,
  :root[data-monbis-theme="dark"] #modalDetail .modal-detail-header,
  :root[data-monbis-theme="dark"] #modalDetail .modal-detail-topbar,
  :root[data-monbis-theme="dark"] #modalDetail .modal-detail-toolbar,
  :root[data-monbis-theme="dark"] #modalDetail .modal-detail-search-row,
  :root[data-monbis-theme="dark"] #modalDetail .modal-detail-controls,
  :root[data-monbis-theme="dark"] #modalDetail .modal-detail-footer { background:#111827 !important; border-color:#334155 !important; color:#e2e8f0 !important; }
  :root[data-monbis-theme="dark"] #modalDetail .modal-detail-title { color:#f8fafc !important; }
  :root[data-monbis-theme="dark"] #modalDetail .modal-detail-body,
  :root[data-monbis-theme="dark"] #modalDetail #tableExportMigrasi { background:#111827 !important; border-color:#334155 !important; }
  :root[data-monbis-theme="dark"] #modalDetail #headModalMigrasi th { background:#1e293b !important; color:#e2e8f0 !important; border-color:#334155 !important; }
  :root[data-monbis-theme="dark"] #modalDetail #bodyDetail td { background:#111827 !important; color:#e2e8f0 !important; border-color:#334155 !important; }
  :root[data-monbis-theme="dark"] #modalDetail #bodyDetail tr:nth-child(even) td { background:#172236 !important; }
  :root[data-monbis-theme="dark"] #modalDetail #bodyDetail tr:hover td { background:#1e293b !important; }
  :root[data-monbis-theme="dark"] #modalDetail #bodyDetail td.mod-td-nas,
  :root[data-monbis-theme="dark"] #modalDetail #bodyDetail td.mod-td-nas-lunas { background:#111827 !important; }
  :root[data-monbis-theme="dark"] #modalDetail #bodyDetail tr:nth-child(even) td.mod-td-nas,
  :root[data-monbis-theme="dark"] #modalDetail #bodyDetail tr:nth-child(even) td.mod-td-nas-lunas { background:#172236 !important; }
  :root[data-monbis-theme="dark"] #modalDetail #search_nasabah,
  :root[data-monbis-theme="dark"] #modalDetail .modal-detail-controls select,
  :root[data-monbis-theme="dark"] #migrasiBucketScNavbarFilterPanel .dashboard-navbar-filter__field input,
  :root[data-monbis-theme="dark"] #migrasiBucketScNavbarFilterPanel .dashboard-navbar-filter__field select { background:#0b1220 !important; border-color:#475569 !important; color:#f8fafc !important; }
  :root[data-monbis-theme="dark"] #modalDetail .modal-detail-controls select option { background:#0b1220; color:#e2e8f0; }
  :root[data-monbis-theme="dark"] #modalDetail .modal-detail-subtitle,
  :root[data-monbis-theme="dark"] #migrasiBucketScNavbarFilterPanel .dashboard-navbar-filter__eyebrow,
  :root[data-monbis-theme="dark"] #migrasiBucketScNavbarFilterPanel .dashboard-navbar-filter__field label { color:#a1a1aa !important; }
  :root[data-monbis-theme="dark"] #modalDetail #pageInfo { background:#1e293b !important; border-color:#334155 !important; color:#cbd5e1 !important; }
  :root[data-monbis-theme="dark"] #mobileDetailMigrasi .mig-mobile-detail-card { background:#111827 !important; border-color:#334155 !important; }
  :root[data-monbis-theme="dark"] #mobileDetailMigrasi .mig-mobile-detail-item { background:#172033 !important; border-color:#334155 !important; }
  :root[data-monbis-theme="dark"] #mobileDetailMigrasi .mig-mobile-detail-name,
  :root[data-monbis-theme="dark"] #mobileDetailMigrasi .mig-mobile-detail-item strong { color:#fafafa !important; }
  :root[data-monbis-theme="dark"] #mobileDetailMigrasi .mig-mobile-detail-meta,
  :root[data-monbis-theme="dark"] #mobileDetailMigrasi .mig-mobile-detail-address,
  :root[data-monbis-theme="dark"] #mobileDetailMigrasi .mig-mobile-detail-foot,
  :root[data-monbis-theme="dark"] #mobileDetailMigrasi .mig-mobile-detail-item span { color:#a1a1aa !important; }
  :root[data-monbis-theme="dark"] #modalDetail .modal-detail-footer button {
      background:#1e293b !important; border-color:#334155 !important; color:#cbd5e1 !important;
  }
  :root[data-monbis-theme="dark"] #modalDetail .modal-detail-footer button:not(:disabled):hover { background:#27364b !important; }
  :root[data-monbis-theme="dark"] #modalDetail #bodyDetail .bg-emerald-50 { background:#103c33 !important; color:#6ee7b7 !important; border-color:#0f766e !important; }
  :root[data-monbis-theme="dark"] #modalDetail #bodyDetail .bg-rose-50 { background:#4c222b !important; color:#fda4af !important; border-color:#9f1239 !important; }
  :root[data-monbis-theme="dark"] #modalDetail #bodyDetail .bg-slate-100 { background:#243247 !important; color:#cbd5e1 !important; border-color:#475569 !important; }

  /* Keep header, sticky total, and detail-table grid lines on the same pixel. */
  #migrasiScPage #tabelMigrasiSC thead tr.mig-row-1 th,
  #migrasiScPage #tabelMigrasiSC thead tr.mig-row-2 th,
  #migrasiScPage #tabelMigrasiSC thead tr.mig-row-tot th {
      border-right:1px solid #dbe3ee !important;
      border-bottom:1px solid #dbe3ee !important;
      box-shadow:none !important;
  }
  #migrasiScPage #tabelMigrasiSC thead tr.mig-row-tot th { border-top:0 !important; }
  #modalDetail #tableExportMigrasi th,
  #modalDetail #tableExportMigrasi td { border-right:1px solid #dbe3ee !important; border-bottom:1px solid #dbe3ee !important; }
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC thead tr.mig-row-1 th,
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC thead tr.mig-row-2 th,
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC thead tr.mig-row-tot th {
      border-right:1px solid #334155 !important;
      border-bottom:1px solid #334155 !important;
      box-shadow:none !important;
  }
  :root[data-monbis-theme="dark"] #migrasiScPage #rowTotalMigrasiAtas th { border-color:#334155 !important; }
  :root[data-monbis-theme="dark"] #modalDetail #tableExportMigrasi th,
  :root[data-monbis-theme="dark"] #modalDetail #tableExportMigrasi td { border-right:1px solid #334155 !important; border-bottom:1px solid #334155 !important; }
  @media (min-width:768px) {
      #migrasiScPage #tabelMigrasiSC thead th:not(.sticky-left),
      #migrasiScPage #tabelMigrasiSC tbody td:not(.sticky-left),
      #migrasiScPage #rowTotalMigrasiAtas th:not(.sticky-left) {
          padding-left:8px !important;
          padding-right:8px !important;
      }
  }
  #loadingMatrix,
  #loadingDetail { padding:10px; overflow:auto; background:rgba(248,250,252,.96); backdrop-filter:blur(2px); }
  .mig-skeleton-content { min-width:850px; overflow:hidden; border:1px solid #dbe3ee; border-radius:10px; background:#fff; }
  .mig-skeleton-caption { display:flex; align-items:center; gap:8px; padding:10px 12px; color:#475569; font-size:11px; font-weight:700; }
  .mig-skeleton-dot { width:7px; height:7px; border-radius:50%; background:#3b82f6; }
  .mig-skeleton-grid { display:grid; grid-template-columns:minmax(80px,1fr) minmax(86px,1fr) repeat(9,minmax(60px,1fr)); }
  .mig-skeleton-grid--detail { grid-template-columns:repeat(8,minmax(96px,1fr)); min-width:850px; }
  .mig-skeleton-cell { min-width:0; height:54px; display:flex; flex-direction:column; justify-content:center; gap:6px; padding:8px; border-right:1px solid #e2e8f0; border-bottom:1px solid #e2e8f0; }
  .mig-skeleton-grid--head .mig-skeleton-cell { height:38px; background:#f1f5f9; }
  .mig-skeleton-grid--total .mig-skeleton-cell { height:48px; background:#eaf0f6; }
  .mig-skeleton-bar { display:block; width:68%; height:8px; border-radius:999px; background:linear-gradient(90deg,#e2e8f0 20%,#f8fafc 45%,#e2e8f0 70%); background-size:220% 100%; animation:mig-skeleton-shimmer 1.35s ease-in-out infinite; }
  .mig-skeleton-cell:nth-child(3n) .mig-skeleton-bar { width:48%; }
  .mig-skeleton-grid--head .mig-skeleton-bar { width:54%; height:7px; }
  .mig-skeleton-grid--total .mig-skeleton-bar:first-child { width:78%; }
  .mig-skeleton-bar--short { width:38%; height:6px; }
  @keyframes mig-skeleton-shimmer { to { background-position:-220% 0; } }
  @media (prefers-reduced-motion:reduce) { .mig-skeleton-bar { animation:none; } }
  :root[data-monbis-theme="dark"] #loadingMatrix,
  :root[data-monbis-theme="dark"] #loadingDetail { background:rgba(15,23,42,.96); }
  :root[data-monbis-theme="dark"] .mig-skeleton-content { background:#111827; border-color:#334155; }
  :root[data-monbis-theme="dark"] .mig-skeleton-caption { color:#cbd5e1; }
  :root[data-monbis-theme="dark"] .mig-skeleton-dot { background:#60a5fa; }
  :root[data-monbis-theme="dark"] .mig-skeleton-cell { border-color:#334155; }
  :root[data-monbis-theme="dark"] .mig-skeleton-grid--head .mig-skeleton-cell { background:#1e293b; }
  :root[data-monbis-theme="dark"] .mig-skeleton-grid--total .mig-skeleton-cell { background:#243247; }
  :root[data-monbis-theme="dark"] .mig-skeleton-bar { background:linear-gradient(90deg,#334155 20%,#475569 45%,#334155 70%); background-size:220% 100%; }

  /* Samakan header dan separator matriks dengan tabel report NPL. */
  #migrasiScPage #tabelMigrasiSC thead tr.mig-row-1 th,
  #migrasiScPage #tabelMigrasiSC thead tr.mig-row-2 th,
  #migrasiScPage #tabelMigrasiSC thead tr.mig-row-1 th.sticky-left,
  #migrasiScPage #tabelMigrasiSC thead tr.mig-row-1 th.sticky-left-2,
  #migrasiScPage #tabelMigrasiSC thead tr.mig-row-2 th.sticky-left,
  #migrasiScPage #tabelMigrasiSC thead tr.mig-row-2 th.sticky-left-2,
  #migrasiScPage #mobileMatrixTable thead th,
  #migrasiScPage #mobileMatrixTable thead th.mobile-dpd-cell {
      background:#f4f4f5 !important;
      color:#52525b !important;
      border-right:1px solid #d4d4d8 !important;
      border-bottom:1px solid #e4e4e7 !important;
      box-shadow:0 1px 0 #e4e4e7 !important;
  }
  #migrasiScPage #tabelMigrasiSC thead tr.mig-row-tot th,
  #migrasiScPage #tabelMigrasiSC thead tr.mig-row-tot th.sticky-left,
  #migrasiScPage #tabelMigrasiSC thead tr.mig-row-tot th.sticky-left-2,
  #migrasiScPage #mobileMatrixTable tbody .mobile-matrix-total > *,
  #migrasiScPage #mobileMatrixTable tbody .mobile-matrix-total .mobile-dpd-cell {
      background:#f4f4f5 !important;
      color:#18181b !important;
      border-color:#e4e4e7 !important;
      box-shadow:0 1px 0 #e4e4e7 !important;
  }
  #migrasiScPage #tabelMigrasiSC .sticky-left,
  #migrasiScPage #tabelMigrasiSC .sticky-left-2 {
      border-right:0 !important;
      box-shadow:none !important;
  }
  #migrasiScPage #tabelMigrasiSC .sticky-left::after,
  #migrasiScPage #tabelMigrasiSC .sticky-left-2::after {
      content:"";
      position:absolute;
      top:0;
      right:0;
      bottom:0;
      width:1px;
      background:#e8eef5;
      pointer-events:none;
  }
  #migrasiScPage #mobileMatrixTable .mobile-dpd-cell { box-shadow:inset -1px 0 #e8eef5 !important; }
  #migrasiScPage #tabelMigrasiSC tbody td,
  #migrasiScPage #tabelMigrasiSC tbody th,
  #migrasiScPage #mobileMatrixTable tbody td {
      border-color:#e4e4e7 !important;
  }
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC thead tr.mig-row-1 th,
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC thead tr.mig-row-2 th,
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC thead tr.mig-row-1 th.sticky-left,
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC thead tr.mig-row-1 th.sticky-left-2,
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC thead tr.mig-row-2 th.sticky-left,
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC thead tr.mig-row-2 th.sticky-left-2,
  :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable thead th,
  :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable thead th.mobile-dpd-cell {
      background:#1f2937 !important;
      color:#e2e8f0 !important;
      border-right-color:#475569 !important;
      border-bottom-color:#475569 !important;
      box-shadow:0 1px 0 #475569 !important;
  }
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC thead tr.mig-row-tot th,
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC thead tr.mig-row-tot th.sticky-left,
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC thead tr.mig-row-tot th.sticky-left-2,
  :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable tbody .mobile-matrix-total > *,
  :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable tbody .mobile-matrix-total .mobile-dpd-cell {
      background:#1f2937 !important;
      color:#f4f4f5 !important;
      border-color:#475569 !important;
      box-shadow:0 1px 0 #475569 !important;
  }
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC tbody td,
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC tbody th,
  :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable tbody td { border-color:#334155 !important; }
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC .sticky-left::after,
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC .sticky-left-2::after { background:#243044; }
  :root[data-monbis-theme="dark"] #migrasiScPage #mobileMatrixTable .mobile-dpd-cell { box-shadow:inset -1px 0 #243044 !important; }
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC .sticky-left,
  :root[data-monbis-theme="dark"] #migrasiScPage #tabelMigrasiSC .sticky-left-2 { border-right:0 !important; box-shadow:none !important; }
</style>

<div id="migrasiScPage" class="max-w-[1920px] mx-auto px-2 md:px-4 py-4 md:py-6 h-[calc(100vh-60px)] md:h-[calc(100vh-80px)] flex flex-col font-sans text-slate-800 bg-slate-50 overflow-hidden">
  
  <!-- =========================================================
       HEADER / FILTER MIGRASI SC - STYLE OTP
  ========================================================= -->
  <div class="flex-none mb-3 md:mb-4 w-full shrink-0">
    <div class="relative mig-filter-card px-3 md:px-5 py-3 md:py-4">

        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3 w-full">

            <!-- TITLE -->
            <div class="mig-mobile-head flex items-center justify-between gap-3 shrink-0 min-w-0 xl:min-w-[210px] w-full xl:w-auto">
                <span class="mig-title-icon p-2 bg-blue-600 rounded-lg text-white shadow-sm shrink-0">
                    <svg class="w-4 h-4 md:w-5 md:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                    </svg>
                </span>

                <div class="mig-title-wrap min-w-0">
                    <div class="flex items-center gap-2">
                        <h1 class="mig-main-title font-extrabold text-slate-900 tracking-tight leading-none">Migrasi Soft Collection</h1>
                        <span id="titleCabangMigrasi" class="sr-only">ALL</span>

                        <button
                            type="button"
                            onclick="toggleInfoMigrasiSC(event)"
                            class="w-4 h-4 rounded-full bg-blue-600 text-white flex items-center justify-center text-[10px] font-black hover:bg-blue-700 transition shrink-0"
                        title="Informasi Migrasi Soft Collection"
                        >
                            i
                        </button>
                    </div>

                </div>

                <button
                    type="button"
                    id="btnToggleMainFilterMigrasi"
                    onclick="toggleMainFilterMigrasi(event)"
                    class="mig-mobile-filter-btn xl:hidden shrink-0"
                    title="Buka / tutup filter"
                >
                    <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 4h18l-7 8v6l-4 2v-8L3 4z"></path>
                    </svg>
                    Filter
                </button>
            </div>

            <!-- FILTER -->
            <div id="legacyFilterWrapperMigrasi" class="hidden xl:block w-full xl:w-auto">
                <form
                    id="legacyFormFilterMigrasi"
                    class="flex flex-row items-end gap-2 w-full overflow-x-auto no-scrollbar"
                    onsubmit="event.preventDefault(); fetchMatrix();"
                >

                    <div class="field shrink-0 w-[120px] md:w-[130px]">
                        <label class="lbl text-slate-700">CLOSING (M-1)</label>
                        <input
                            type="date"
                            id="legacy_closing_date"
                            onchange="fetchMatrix()"
                            class="inp w-full text-[10px] md:text-sm font-semibold h-[34px] md:h-[38px] text-slate-800 cursor-pointer"
                            required
                            onclick="try{this.showPicker()}catch(e){}"
                        >
                    </div>

                    <div class="field shrink-0 w-[120px] md:w-[130px]">
                        <label class="lbl text-slate-700">ACTUAL (HARIAN)</label>
                        <input
                            type="date"
                            id="legacy_harian_date"
                            onchange="fetchMatrix()"
                            class="inp w-full text-[10px] md:text-sm font-semibold h-[34px] md:h-[38px] text-slate-800 cursor-pointer"
                            required
                            onclick="try{this.showPicker()}catch(e){}"
                        >
                    </div>

                    <div class="w-px h-7 bg-slate-200 shrink-0 mb-0.5 hidden md:block"></div>

                    <div class="field shrink-0 w-[170px] md:w-[220px]">
                        <label class="lbl text-slate-700">CABANG</label>
                        <select
                            id="legacy_opt_kantor"
                            class="inp w-full text-[10px] md:text-sm font-bold h-[34px] md:h-[38px] text-slate-700 bg-slate-50 cursor-pointer truncate"
                            onchange="updateTitleCabangMigrasi(); fetchMatrix();"
                        >
                            <option>Loading...</option>
                        </select>
                    </div>

                    <div class="mig-mobile-actions">
                    <button
                        type="button"
                        id="legacy_btnToggleSummaryMigrasi"
                        onclick="toggleSummaryMigrasiSC(event)"
                        class="mig-action-btn mig-flow-toggle btn-icon bg-blue-600 hover:bg-blue-700 text-white border border-blue-600 shadow-sm shrink-0"
                        title="Buka / Tutup Flow Summary"
                    >
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 17l6-6 4 4 8-8"></path>
                            <path d="M14 7h7v7"></path>
                        </svg>
                    </button>

                    <button
                        type="button"
                        onclick="exportExcelRekapMigrasi(event)"
                        class="mig-action-btn btn-icon bg-emerald-600 hover:bg-emerald-700 disabled:hover:bg-emerald-600 disabled:opacity-50 disabled:cursor-not-allowed text-white shadow-sm shrink-0"
                        title="<?= $canExportMigrasi ? 'Ekspor rekap Excel' : 'Izin ekspor rekap belum diberikan' ?>"
                        aria-label="Ekspor rekap Migrasi Soft Collection"
                        <?= $canExportMigrasi ? '' : 'disabled aria-disabled="true"' ?>
                    >
                        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="#fff" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" class="md:w-[18px] md:h-[18px]" aria-hidden="true">
                            <path d="M12 3v12"></path>
                            <path d="m7 10 5 5 5-5"></path>
                            <path d="M5 20h14"></path>
                        </svg>
                    </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="mig-header-actions flex items-center gap-2 shrink-0">
            <button
                type="button"
                id="btnToggleSummaryMigrasi"
                onclick="toggleSummaryMigrasiSC(event)"
                class="mig-action-btn mig-flow-toggle btn-icon bg-blue-600 hover:bg-blue-700 text-white border border-blue-600 shadow-sm shrink-0"
                title="Buka / Tutup Flow Summary"
            >
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 17l6-6 4 4 8-8"></path>
                    <path d="M14 7h7v7"></path>
                </svg>
            </button>

            <button
                type="button"
                onclick="exportExcelRekapMigrasi(event)"
                class="mig-action-btn btn-icon bg-emerald-600 hover:bg-emerald-700 disabled:hover:bg-emerald-600 disabled:opacity-50 disabled:cursor-not-allowed text-white shadow-sm shrink-0"
                title="<?= $canExportMigrasi ? 'Ekspor rekap Excel' : 'Izin ekspor rekap belum diberikan' ?>"
                aria-label="Ekspor rekap Migrasi Soft Collection"
                <?= $canExportMigrasi ? '' : 'disabled aria-disabled="true"' ?>
            >
                        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 3v12"></path>
                            <path d="m7 10 5 5 5-5"></path>
                            <path d="M5 20h14"></path>
                        </svg>
            </button>
        </div>

        <!-- SUMMARY MINI CARD -->
        <div id="summaryCheck" class="hidden flex flex-nowrap items-center gap-2 md:gap-3 mt-3 pt-3 border-t border-slate-100">

            <div class="mig-mini-card">
                <span class="text-[9px] md:text-[10px] font-black text-slate-500 uppercase tracking-widest mb-1 block">
                    FLOW SC ➔ FE/BE
                </span>
                <div class="flex items-center gap-2">
                    <span class="text-[10px] md:text-xs font-black bg-red-100 text-red-600 px-1.5 py-0.5 rounded" id="flowBadPct">0.00%</span>
                    <span class="text-[11px] md:text-sm font-black text-red-600 font-mono tracking-tight" id="flowBadVal">0</span>
                </div>
            </div>

            <div class="mig-mini-card">
                <span class="text-[9px] md:text-[10px] font-black text-slate-500 uppercase tracking-widest mb-1 block">
                    FLOW FE/BE ➔ SC
                </span>
                <div class="flex items-center gap-2">
                    <span class="text-[10px] md:text-xs font-black bg-green-100 text-green-700 px-1.5 py-0.5 rounded" id="flowGoodPct">0.00%</span>
                    <span class="text-[11px] md:text-sm font-black text-green-700 font-mono tracking-tight" id="flowGoodVal">0</span>
                </div>
            </div>

            <div class="mig-mini-card">
                <span class="text-[9px] md:text-[10px] font-black text-slate-500 uppercase tracking-widest mb-1 block">
                    GROWTH (ACT - M1)
                </span>
                <div class="flex items-center gap-2" id="growthContainer"></div>
            </div>

            <div class="mig-mini-card">
                <span class="text-[9px] md:text-[10px] font-black text-slate-500 uppercase tracking-widest mb-1 block">
                    RUN OFF ANGSURAN
                </span>
                <div class="flex items-center gap-2">
                    <span class="text-[11px] md:text-sm font-black text-slate-700 font-mono tracking-tight" id="runoffAngsuranSummaryVal">-</span>
                    <span class="text-[9px] md:text-[10px] font-semibold text-slate-500" id="runoffAngsuranSummaryNoa">NOA: -</span>
                </div>
            </div>

            <div class="mig-mini-card">
                <span class="text-[9px] md:text-[10px] font-black text-slate-500 uppercase tracking-widest mb-1 block">
                    RUN OFF PELUNASAN
                </span>
                <div class="flex items-center gap-2">
                    <span class="text-[11px] md:text-sm font-black text-slate-700 font-mono tracking-tight" id="runoffPelunasanSummaryVal">-</span>
                    <span class="text-[9px] md:text-[10px] font-semibold text-slate-500" id="runoffPelunasanSummaryNoa">NOA: -</span>
                </div>
            </div>

            <div class="mig-mini-card">
                <span class="text-[9px] md:text-[10px] font-black text-slate-500 uppercase tracking-widest mb-1 block">
                    TOTAL RUN OFF
                </span>
                <div class="flex items-center gap-2">
                    <span class="text-[11px] md:text-sm font-black text-slate-700 font-mono tracking-tight" id="runoffTotalSummaryVal">-</span>
                    <span class="text-[9px] md:text-[10px] font-semibold text-slate-500" id="runoffTotalSummaryNoa">NOA: -</span>
                </div>
            </div>
        </div>

        <!-- INFO PANEL -->
        <div id="infoMigrasiSC" class="info-popover-migrasi hidden">
            <div class="px-4 py-3 border-b border-slate-100">
                <h3 class="text-sm font-black text-slate-900">Informasi Migrasi Soft Collection</h3>
            </div>

            <div class="px-4 py-3 text-[11px] md:text-xs text-slate-700 leading-relaxed space-y-2">
                <p>
                    <b>Migrasi Soft Collection</b> adalah monitoring perpindahan posisi bucket DPD debitur dari posisi
                    <b>Closing M-1</b> ke posisi <b>Actual/Harian</b>.
                </p>

                <div class="border border-slate-200 rounded-lg p-2 bg-slate-50">
                    <b>DPD M-1:</b> posisi bucket debitur pada tanggal closing bulan sebelumnya.
                </div>

                <div class="border border-slate-200 rounded-lg p-2 bg-slate-50">
                    <b>Bucket 0, 1-7, 8-14, 15-21, 22-30:</b> posisi keterlambatan debitur pada tanggal actual.
                </div>

                <div class="border border-slate-200 rounded-lg p-2 bg-slate-50">
                    <b>FE (31-180):</b> debitur dengan keterlambatan 31 sampai 180 hari.
                </div>

                <div class="border border-slate-200 rounded-lg p-2 bg-slate-50">
                    <b>BE (&gt;180):</b> debitur dengan keterlambatan lebih dari 180 hari.
                </div>

                <div class="border border-slate-200 rounded-lg p-2 bg-slate-50">
                    <b>Flow SC ➔ FE/BE:</b> debitur dari bucket lancar/SC yang memburuk ke FE atau BE.
                </div>

                <div class="border border-slate-200 rounded-lg p-2 bg-slate-50">
                    <b>Flow FE/BE ➔ SC:</b> debitur dari FE/BE yang membaik ke bucket lancar/SC.
                </div>

                <div class="border-t border-slate-200 pt-2 font-bold text-slate-900">
                    Growth menunjukkan perubahan outstanding posisi Actual dibanding Closing M-1.
                </div>
            </div>
        </div>

    </div>
  </div>

  <div class="flex-1 min-h-0 overflow-hidden bg-white rounded-xl shadow-sm border border-slate-200 relative flex flex-col">
    <div id="loadingMatrix" class="hidden absolute inset-0 z-[100]" role="status" aria-live="polite" aria-label="Memuat matriks"></div>
    
    <div class="mig-mobile-scroll-hint" aria-hidden="true">Geser tabel ke samping untuk melihat bucket lainnya</div>
    <div id="matrixScrollArea" class="flex-1 w-full h-full overflow-auto custom-scrollbar relative">
      <table class="w-max min-w-full text-center border-separate border-spacing-0 text-slate-700 table-fixed" id="tabelMigrasiSC">
        <colgroup>
          <col style="width:10%">
          <col style="width:10%">
          <col style="width:9%">
          <col style="width:9%">
          <col style="width:9%">
          <col style="width:9%">
          <col style="width:9%">
          <col style="width:9%">
          <col style="width:9%">
          <col style="width:8.5%">
          <col style="width:8.5%">
        </colgroup>
        <thead class="text-slate-800 font-bold tracking-wider text-[9px] md:text-xs">
          <tr class="mig-row-1">
            <th rowspan="2" class="sticky-left px-2 md:px-3 text-center uppercase align-middle bg-slate-50 border-r border-slate-200 text-blue-900">DPD</th>
            <th rowspan="2" class="sticky-left-2 px-2 md:px-3 border-r border-slate-200 uppercase align-middle bg-slate-50 text-slate-700">M-1</th>
            <th colspan="7" class="px-2 md:px-3 border-r border-slate-200 uppercase align-middle bg-slate-50 text-slate-700">Actual DPD / Bucket</th>
            <th colspan="2" class="px-2 md:px-3 uppercase align-middle bg-slate-50 text-slate-700">Run off</th>
          </tr>
          <tr class="mig-row-2">
            <th class="px-2 md:px-3 border-r border-slate-200 align-middle">0</th>
            <th class="px-2 md:px-3 border-r border-slate-200 align-middle">'1-7</th>
            <th class="px-2 md:px-3 border-r border-slate-200 align-middle">'8-14</th>
            <th class="px-2 md:px-3 border-r border-slate-200 align-middle">'15-21</th>
            <th class="px-2 md:px-3 border-r border-slate-200 align-middle">'22-30</th>
            <th class="px-2 md:px-3 border-r border-slate-200 align-middle">31-180</th>
            <th class="px-2 md:px-3 border-r border-slate-200 align-middle">180+</th>
            <th class="px-2 md:px-3 border-r border-slate-200 uppercase align-middle">Angsuran</th>
            <th class="px-2 md:px-3 uppercase align-middle">Lunas</th>
          </tr>
          <tr id="rowTotalMigrasiAtas" class="mig-row-tot text-sm md:text-base font-extrabold tracking-wide"></tr>
        </thead>
        <tbody id="bodyMatrix" class="divide-y divide-slate-100 bg-white text-[10px] md:text-sm"></tbody>
      </table>
    </div>
    <div id="mobileMatrixView" aria-label="Rekap migrasi soft collection versi mobile">
      <div id="mobileMatrixTableScroll">
        <table id="mobileMatrixTable" aria-label="Matriks migrasi bucket">
          <colgroup>
            <col style="width:76px"><col style="width:82px">
            <col span="7" style="width:68px"><col span="2" style="width:72px">
          </colgroup>
          <thead>
            <tr>
              <th class="mobile-dpd-cell" rowspan="2">DPD</th>
              <th rowspan="2">M-1</th>
              <th colspan="7">Actual DPD / Bucket</th>
              <th colspan="2">Run off</th>
            </tr>
            <tr>
              <th>0</th><th>1-7</th><th>8-14</th><th>15-21</th><th>22-30</th><th>31-180</th><th>180+</th>
              <th>Angsuran</th><th>Lunas</th>
            </tr>
          </thead>
          <tbody id="mobileMatrixBody"></tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div id="modalDetail" class="fixed inset-0 hidden z-[9999] flex items-end md:items-center justify-center p-0 md:p-4">
  <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" onclick="closeModal()"></div>
  <div class="modal-detail-shell relative bg-white w-full h-[95vh] md:h-[92vh] max-w-[1700px] rounded-t-xl md:rounded-2xl shadow-2xl flex flex-col overflow-hidden animate-scale-up">
    
    <div class="modal-detail-header flex flex-col bg-white border-b shrink-0 w-full z-50">
        <div class="modal-detail-topbar flex flex-row items-center justify-between px-3 py-2.5 md:px-4 md:py-3 gap-2 w-full overflow-hidden">
            <div class="modal-detail-heading flex-1 min-w-0 shrink">
                <h3 class="modal-detail-title font-bold text-slate-800 flex items-center gap-1.5 md:gap-2 text-[12px] md:text-xl leading-none min-w-0">
                    <span class="w-1.5 md:w-2 h-4 md:h-6 bg-blue-600 rounded-full hidden md:block"></span>
                    <span class="truncate">Detail Nasabah</span>
                    <span id="badgeMigrasi" class="text-[9px] md:text-sm bg-blue-600 text-white px-2 py-0.5 md:px-2.5 rounded-md md:rounded-full shadow-sm ml-1 md:ml-2 font-mono shrink-0">...</span>
                </h3>
                <div class="modal-detail-subtitle">Area: <span id="modalAreaMigrasi">-</span></div>
            </div>

            <div class="modal-detail-inline-actions shrink-0">
                <div class="modal-detail-toolbar">
                    <div class="modal-detail-search-row">
                        <div class="relative w-full">
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                            </div>
                            <input type="text" id="search_nasabah" onkeyup="filterTableDetail()" class="w-full pl-8 pr-3 py-1.5 h-[31px] md:h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-[10px] md:text-xs outline-none focus:border-blue-500 focus:bg-white transition-all placeholder-slate-400 font-medium" placeholder="Cari nama / rekening...">
                        </div>
                    </div>

                    <div id="modalFilterWrapper" class="modal-detail-controls">
                        <select id="opt_kankas_modal" hidden class="inp px-1 md:px-2 h-[30px] md:h-[34px] w-[85px] md:w-[130px] text-[9px] md:text-xs font-bold text-blue-800 bg-blue-50/50 border-blue-200 outline-none shrink-0 cursor-pointer" onchange="loadDetail()">
                            <option value="">Semua Kankas</option>
                        </select>

                        <select id="opt_ao_modal" hidden class="inp px-1 md:px-2 h-[30px] md:h-[34px] w-[85px] md:w-[130px] text-[9px] md:text-xs font-bold text-slate-700 bg-slate-50 border-slate-200 outline-none shrink-0 cursor-pointer" onchange="loadDetail()">
                            <option value="">Semua AO</option>
                        </select>
                        
                        <button onclick="exportExcelDetailMigrasi(event)" class="btn-icon bg-emerald-600 hover:bg-emerald-700 disabled:hover:bg-emerald-600 disabled:opacity-50 disabled:cursor-not-allowed w-10 min-w-[40px] h-10 md:h-[34px] rounded-lg shadow-sm shrink-0 flex items-center justify-center ml-auto md:ml-0" aria-label="Ekspor detail Excel" title="<?= $canExportMigrasiDetail ? 'Ekspor detail Excel' : 'Izin ekspor detail belum diberikan' ?>" <?= $canExportMigrasiDetail ? '' : 'disabled aria-disabled="true"' ?>>
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="#fff" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 3v12"></path>
                                <path d="m7 10 5 5 5-5"></path>
                                <path d="M5 20h14"></path>
                            </svg>
                        </button>
                    </div>
                </div>
                <button onclick="closeModal()" class="w-[30px] h-[30px] md:w-[34px] md:h-[34px] flex items-center justify-center rounded-lg bg-red-50 hover:bg-red-500 hover:text-white text-red-500 transition font-bold text-lg md:text-xl leading-none shrink-0" aria-label="Tutup modal">&times;</button>
            </div>
        </div>
    </div>

    <div class="modal-detail-body flex-1 overflow-auto bg-slate-50 relative p-0 md:p-3 custom-scrollbar">
        <div id="loadingDetail" class="hidden absolute inset-0 z-40" role="status" aria-live="polite" aria-label="Memuat detail nasabah"></div>
        
        <div class="modal-detail-table-scroll">
            <table class="w-max min-w-full text-left text-slate-700 border-separate border-spacing-0 md:border border-slate-200 md:rounded-xl shadow-sm bg-white table-fixed" id="tableExportMigrasi">
                <thead id="headModalMigrasi" class="bg-slate-100 text-slate-600 font-extrabold uppercase tracking-wider select-none text-[9px] md:text-xs">
                    </thead>
                <tbody id="bodyDetail" class="divide-y divide-slate-100 bg-white text-[9.5px] md:text-[12px]"></tbody>
            </table>
        </div>
        <div id="mobileDetailMigrasi" class="hidden"></div>
    </div>

    <div class="modal-detail-footer px-3 py-2.5 md:px-6 md:py-4 border-t bg-white flex justify-between items-center shrink-0">
        <span id="pageInfo" class="text-[9px] md:text-xs font-bold text-slate-600 bg-slate-100 px-2 md:px-3 py-1 rounded-md md:rounded-lg">0 Data</span>
        <div class="flex gap-1.5 md:gap-2">
            <button id="btnPrev" onclick="changePageDetail(-1)" class="px-3 md:px-4 py-1.5 md:py-2 bg-white border border-slate-300 rounded-md md:rounded-lg text-[9px] md:text-sm font-bold text-slate-600 hover:bg-slate-50 hover:border-slate-400 disabled:opacity-50 transition shadow-sm">« Prev</button>
            <button id="btnNext" onclick="changePageDetail(1)" class="px-3 md:px-4 py-1.5 md:py-2 bg-white border border-slate-300 rounded-md md:rounded-lg text-[9px] md:text-sm font-bold text-slate-600 hover:bg-slate-50 hover:border-slate-400 disabled:opacity-50 transition shadow-sm">Next »</button>
        </div>
    </div>
  </div>
</div>

<script>
// --- KONFIGURASI PINTU ---
const API_ENDPOINT = './api/bucket_fe/'; 
const API_KODE = './api/kode/';
const API_DATE = './api/date/'; 
const API_RBAC = './api/rbac/';
const CAN_EXPORT_MIGRASI = <?= $canExportMigrasi ? 'true' : 'false' ?>;
const CAN_EXPORT_MIGRASI_DETAIL = <?= $canExportMigrasiDetail ? 'true' : 'false' ?>;
const CAN_VIEW_MIGRASI_SAVINGS = <?= $canViewMigrasiSavings ? 'true' : 'false' ?>;
const nfID = new Intl.NumberFormat('id-ID');

// 🔥 FORMAT DIBAGI 1000 (Tabel Utama) & MURNI (Detail) 🔥
const fmtK = n => nfID.format(Math.round(Number(n||0)));
const fmt  = n => nfID.format(Math.round(Number(n||0)));

const apiCall = (u,o) => window.apiFetch ? window.apiFetch(u,o) : fetch(u,o);
async function authorizeMigrasiExport(permission) {
    const response = await apiCall(API_RBAC, { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({ type:'authorize_report_export', feature_key:'page:migrasi_bucket_sc', permission }) });
    const result = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(result.message || 'Anda tidak memiliki izin untuk mengekspor data ini.');
}
const BUCKETS = ['0','1-7','8-14','15-21','22-30','FE','BE'];

let modalState = {from:'', to:'', page:1, limit:50};
let rekapDataCache = null;
let migrasiMatrixReady = false;
let summaryMigrasiOpen = false;

function displayAmount(n) {
    return Number(n || 0) === 0 ? '-' : fmtK(n);
}

function displayCount(n) {
    return Number(n || 0) === 0 ? '-' : fmt(n);
}

function migrationPct(value, source) {
    const sourceValue = Number(source || 0);
    return sourceValue > 0 ? (Number(value || 0) / sourceValue) * 100 : null;
}

function matrixPair(os, noa, pct = null, valueClass = 'text-slate-800', noaClass = 'text-slate-500') {
    const amount = Number(os || 0);
    const count = Number(noa || 0);
    if (amount === 0 && count === 0) return '<div class="mig-empty">-</div>';

    const percentage = pct !== null && Number.isFinite(Number(pct))
        ? `<span class="mig-pct">${Number(pct).toFixed(2)}%</span>`
        : '';

    return `<div class="mig-val ${valueClass}">${displayAmount(amount)}</div>
            <div class="mig-noa ${noaClass} font-medium">NOA: <span class="font-bold">${displayCount(count)}</span>${percentage}</div>`;
}

// 🔥 FUNGSI TOGGLE FILTER (BISA DIPAKAI MAIN & MODAL) 🔥
function toggleFilter(id) {
    const el = document.getElementById(id);
    if (!el) return;

    if (el.classList.contains('hidden')) {
        el.classList.remove('hidden');
        el.classList.add('flex');
    } else {
        el.classList.add('hidden');
        el.classList.remove('flex');
    }
}

function toggleMainFilterMigrasi(e) {
    if (e) e.stopPropagation();
    const box = document.getElementById('filterWrapperMigrasi');
    const btn = document.getElementById('btnToggleMainFilterMigrasi');
    if (!box) return;

    const willOpen = box.classList.contains('hidden');
    if (willOpen) {
        box.classList.remove('hidden');
        btn?.classList.add('active');
    } else {
        box.classList.add('hidden');
        btn?.classList.remove('active');
    }
}

function syncMainFilterByViewport() {
    const box = document.getElementById('filterWrapperMigrasi');
    const btn = document.getElementById('btnToggleMainFilterMigrasi');
    if (!box) return;

    if (window.innerWidth >= 1280) {
        box.classList.remove('hidden');
        btn?.classList.remove('active');
    } else {
        box.classList.add('hidden');
        btn?.classList.remove('active');
    }
}


function toggleInfoMigrasiSC(e) {
    if (e) e.stopPropagation();
    const el = document.getElementById('infoMigrasiSC');
    if (!el) return;
    el.classList.toggle('hidden');
}

function applySummaryMigrasiVisibility() {
    const box = document.getElementById('summaryCheck');
    const btn = document.getElementById('btnToggleSummaryMigrasi');
    if (!box) return;

    if (summaryMigrasiOpen) {
        box.classList.remove('hidden');
        box.classList.add('flex');
        btn?.classList.add('active');
    } else {
        box.classList.add('hidden');
        box.classList.remove('flex');
        btn?.classList.remove('active');
    }
}

function toggleSummaryMigrasiSC(e) {
    if (e) e.stopPropagation();
    summaryMigrasiOpen = !summaryMigrasiOpen;
    applySummaryMigrasiVisibility();
}

function updateTitleCabangMigrasi() {
    const title = document.getElementById('titleCabangMigrasi');
    const opt = document.getElementById('opt_kantor');

    if (!title || !opt) return;

    const val = opt.value;
    const text = opt.options?.[opt.selectedIndex]?.text || '';

    if (!val || val === '000') {
        title.innerText = 'ALL';
        return;
    }

    if (val.indexOf('KORWIL:') === 0) {
        title.innerText = val.replace('KORWIL:', 'KORWIL ');
        return;
    }

    const matchKode = text.match(/\d{3}/);
    title.innerText = matchKode ? `CABANG ${matchKode[0]}` : text;
}

function getMigrasiNominalField() {
    const value = document.getElementById('migrasiScNominal')?.value;
    return value === 'baki_debet' ? 'baki_debet' : 'saldo_bank';
}

function getMigrasiNominalLabel() {
    return getMigrasiNominalField() === 'baki_debet' ? 'Baki Debet' : 'Saldo Bank';
}

function getMigrasiBranchCode() {
    const value = String(document.getElementById('opt_kantor')?.value || '');
    return value.indexOf('CABANG:') === 0 ? value.substring(7) : (/^\d{1,3}$/.test(value) ? value : '');
}

function bindMigrasiNavbarFilter() {
    const toggle = document.getElementById('migrasiBucketScNavbarFilterToggle');
    const panel = document.getElementById('migrasiBucketScNavbarFilterPanel');
    const close = document.getElementById('migrasiBucketScNavbarFilterClose');
    if (!toggle || !panel || toggle.dataset.bound === '1') return;

    const closePanel = () => {
        panel.classList.add('hidden');
        panel.classList.remove('flex');
        toggle.classList.remove('is-active');
        toggle.setAttribute('aria-expanded', 'false');
    };
    toggle.addEventListener('click', e => {
        e.stopPropagation();
        const opening = panel.classList.contains('hidden');
        document.querySelectorAll('.dashboard-navbar-filter').forEach(item => {
            if (item !== panel) item.classList.add('hidden');
        });
        if (opening) {
            panel.classList.remove('hidden');
            panel.classList.add('flex');
            toggle.classList.add('is-active');
            toggle.setAttribute('aria-expanded', 'true');
        } else closePanel();
    });
    close?.addEventListener('click', closePanel);
    document.addEventListener('click', e => {
        if (!panel.contains(e.target) && !toggle.contains(e.target)) closePanel();
    });
    toggle.dataset.bound = '1';
}

document.addEventListener('click', function(e) {
    const info = document.getElementById('infoMigrasiSC');
    if (!info) return;

    const isInfoButton = e.target.closest('[onclick^="toggleInfoMigrasiSC"]');
    const isInsideInfo = e.target.closest('#infoMigrasiSC');

    if (!isInfoButton && !isInsideInfo) {
        info.classList.add('hidden');
    }
});

// --- INIT ---
window.addEventListener('DOMContentLoaded', async () => {
    bindMigrasiNavbarFilter();
    const initialLoader = document.getElementById('loadingMatrix');
    renderMigrasiSkeleton(initialLoader, 'matrix');
    initialLoader?.classList.remove('hidden');

    const user = (window.getUser && window.getUser()) || null;
    const uKode = (user?.kode ? String(user.kode).padStart(3,'0') : '000');
    
    await populateKantor(uKode);
    
    const d = await getLastHarianData();
    const asDateInputValue = value => {
        const match = String(value || '').match(/^\d{4}-\d{2}-\d{2}/);
        return match ? match[0] : '';
    };
    const now = new Date();
    const localToday = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
    const closingDate = asDateInputValue(d?.last_closing);
    const harianDate = asDateInputValue(d?.last_created);
    document.getElementById('closing_date').value = closingDate && harianDate ? closingDate : localToday;
    document.getElementById('harian_date').value = closingDate && harianDate ? harianDate : localToday;
    
    updateTitleCabangMigrasi();
    syncMainFilterByViewport();
    migrasiMatrixReady = true;
    fetchMatrix();
});

async function getLastHarianData(){ 
    try{ const r = await apiCall(API_DATE); const j = await r.json(); return j.data; }
    catch{ return null; }
}

async function populateKantor(uKode){
    const el = document.getElementById('opt_kantor');
    if (!el) return;

    if(uKode !== '000'){
        el.innerHTML = `<option value="CABANG:${uKode}">CABANG ${uKode}</option>`; 
        el.value = `CABANG:${uKode}`;
        el.disabled = true;
        updateTitleCabangMigrasi();
        return;
    }

    try{ 
        const r = await apiCall(API_KODE,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({type:'kode_kantor'})}); 
        const j = await r.json();
        let h = '<option value="">Konsolidasi</option>';
        ['SEMARANG','SOLO','BANYUMAS','PEKALONGAN'].forEach(name => {
            const label = name.charAt(0) + name.slice(1).toLowerCase();
            h += `<option value="KORWIL:${name}">Korwil ${label}</option>`;
        });
        (j.data||[]).filter(x => x.kode_kantor !== '000')
            .sort((a,b) => a.kode_kantor.localeCompare(b.kode_kantor))
            .forEach(x => h += `<option value="CABANG:${x.kode_kantor}">${x.kode_kantor} - ${x.nama_kantor}</option>`);
        el.innerHTML = h;
        updateTitleCabangMigrasi();
    } catch{
        el.innerHTML = '<option value="">Gagal load area</option>';
        updateTitleCabangMigrasi();
    }
}

async function loadKankasModalDropdown() {
    const elKankas = document.getElementById('opt_kankas_modal');
    const branch = getMigrasiBranchCode();
    const hasBranch = Boolean(branch && branch !== '000');
    elKankas.hidden = !hasBranch;
    elKankas.innerHTML = '<option value="">Semua Kankas</option>';
    if (!hasBranch) return;
    
    try {
        const r = await apiCall(API_KODE, { method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({type: 'kode_kankas', kode_kantor: branch}) });
        const j = await r.json();
        let h = '<option value="">Semua Kankas</option>';
        if(j.data && Array.isArray(j.data)) {
            j.data.forEach(x => { 
                const namaKankas = x.deskripsi_group1 || x.kode_group1;
                h += `<option value="${x.kode_group1}">${namaKankas}</option>`; 
            });
        }
        elKankas.innerHTML = h;
    } catch(err) { console.error("Gagal load kankas dropdown", err); }
}

async function loadAOModalDropdown(kode_cabang) {
    const elAO = document.getElementById('opt_ao_modal');
    const hasBranch = Boolean(kode_cabang && kode_cabang !== '000');
    elAO.hidden = !hasBranch;
    elAO.innerHTML = '<option value="">Semua AO</option>';
    if(!hasBranch) return;

    try {
        const payload = { type: 'kode_ao_kredit', kode_kantor: kode_cabang };
        const r = await apiCall(API_KODE, { method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify(payload) });
        const j = await r.json();
        
        let h = '<option value="">Semua AO</option>';
        if(j.data && Array.isArray(j.data)) {
            j.data.forEach(x => { 
                const rawName = x.nama_ao || x.kode_group2;
                const idPeg = x.id_peg == null ? '' : String(x.id_peg).trim();
                if (idPeg) h += `<option value="${escapeMigrasiHtml(idPeg)}">${escapeMigrasiHtml(rawName)}</option>`;
            });
        }
        elAO.innerHTML = h;
    } catch(err) { }
}

function renderMigrasiSkeleton(target, type) {
    if (!target) return;
    const detail = type === 'detail';
    const columnCount = detail ? 8 : 11;
    const gridClass = detail ? 'mig-skeleton-grid--detail' : '';
    const makeRow = (rowClass = '') => `<div class="mig-skeleton-grid ${gridClass} ${rowClass}" aria-hidden="true">${Array.from({length:columnCount}, (_, index) => `
        <div class="mig-skeleton-cell"><i class="mig-skeleton-bar"></i>${rowClass === 'mig-skeleton-grid--head' || index === 0 ? '' : '<i class="mig-skeleton-bar mig-skeleton-bar--short"></i>'}</div>`).join('')}</div>`;
    target.innerHTML = `<div class="mig-skeleton-content ${detail ? 'mig-skeleton-grid--detail' : ''}">
        <div class="mig-skeleton-caption"><span class="mig-skeleton-dot" aria-hidden="true"></span>${detail ? 'Memuat detail nasabah…' : 'Menyiapkan matriks…'}</div>
        ${makeRow('mig-skeleton-grid--head')}${makeRow('mig-skeleton-grid--total')}${Array.from({length:6}, () => makeRow()).join('')}
    </div>`;
}

// --- CORE LOGIC FETCH MATRIX ---
async function fetchMatrix(){
    // Navbar bersama bisa memicu fetch saat restore filter, sebelum tanggal halaman ini siap.
    if (!migrasiMatrixReady) return;

    const l = document.getElementById('loadingMatrix'); 
    const tb = document.getElementById('bodyMatrix');
    const mobileBody = document.getElementById('mobileMatrixBody');
    const trTotal = document.getElementById('rowTotalMigrasiAtas');
    renderMigrasiSkeleton(l, 'matrix');
    const skeletonTimer = window.setTimeout(() => l.classList.remove('hidden'), 160);

    updateTitleCabangMigrasi();

    tb.innerHTML = '';
    if (mobileBody) mobileBody.innerHTML = '';
    trTotal.innerHTML = '';
    rekapDataCache = null;

    try{
        const pl = { 
            type: "rekap_migrasi_bucket", 
            closing_date: document.getElementById('closing_date').value, 
            harian_date: document.getElementById('harian_date').value, 
            kode_kantor: document.getElementById('opt_kantor').value || null,
            nominal_field: getMigrasiNominalField()
        };
        let result = null;
        for (let attempt = 0; attempt < 2; attempt++) {
            try {
                const r = await apiCall(API_ENDPOINT, { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(pl) });
                const j = await r.json();
                if (!r.ok) {
                    const error = new Error(j.message || `Gagal memuat rekap (${r.status}).`);
                    error.retryable = r.status >= 500;
                    throw error;
                }
                if (!j?.data?.grand_total || !j?.data?.matrix || !j?.data?.summary_m1) {
                    throw new Error(j?.message || 'Respons rekap tidak lengkap.');
                }
                result = j.data;
                break;
            } catch (error) {
                const retryable = error.retryable || error instanceof TypeError || error instanceof SyntaxError;
                if (attempt === 0 && retryable) {
                    await new Promise(resolve => window.setTimeout(resolve, 350));
                    continue;
                }
                throw error;
            }
        }

        rekapDataCache = result;
        renderMatrix(result);
    } catch(e){ 
        console.error(e); 
        tb.innerHTML = `<tr><td colspan="12" class="py-16 text-center text-red-500 font-bold uppercase tracking-widest text-[10px] md:text-sm">Gagal memuat matriks</td></tr>`;
        if (mobileBody) mobileBody.innerHTML = '<tr><td colspan="11" class="mobile-matrix-message">Gagal memuat matriks</td></tr>';
    } 
    finally{ window.clearTimeout(skeletonTimer); l.classList.add('hidden'); }
}

function renderMatrix(data){
    const GT = data.grand_total;
    const real = data.realisasi;
    
    // --- 1. HITUNG GROWTH ---
    const osM1 = parseFloat(GT.m1.os || 0);
    let totalOsCurrent = 0;
    Object.values(GT.buckets).forEach(b => totalOsCurrent += parseFloat(b.os || 0));
    const osCurr = totalOsCurrent + parseFloat(real.os || 0);

    const diffVal = osCurr - osM1;
    const diffPct = osM1 > 0 ? (diffVal / osM1) * 100 : 0;
    
    // --- 2. HITUNG FLOW ---
    const goodBuckets = ['0', '1-7', '8-14', '15-21', '22-30'];
    const badBuckets = ['FE', 'BE'];

    let flowBadOS = 0;   let totalGoodM1 = 0;
    let flowGoodOS = 0;  let totalBadM1 = 0;

    goodBuckets.forEach(b => { if(data.summary_m1[b]) totalGoodM1 += parseFloat(data.summary_m1[b].os_m1 || 0); });
    badBuckets.forEach(b => { if(data.summary_m1[b]) totalBadM1 += parseFloat(data.summary_m1[b].os_m1 || 0); });

    goodBuckets.forEach(src => { badBuckets.forEach(tgt => { if(data.matrix[src] && data.matrix[src][tgt]) flowBadOS += parseFloat(data.matrix[src][tgt].os || 0); }); });
    badBuckets.forEach(src => { goodBuckets.forEach(tgt => { if(data.matrix[src] && data.matrix[src][tgt]) flowGoodOS += parseFloat(data.matrix[src][tgt].os || 0); }); });

    const flowBadPct = totalGoodM1 > 0 ? (flowBadOS / totalGoodM1) * 100 : 0;
    const flowGoodPct = totalBadM1 > 0 ? (flowGoodOS / totalBadM1) * 100 : 0;

    // --- RENDER HEADER SUMMARY (DEFAULT TERTUTUP, BISA DIBUKA VIA TOMBOL FLOW) ---
    applySummaryMigrasiVisibility();

    const isUp = diffVal >= 0;
    const colorGrowth = isUp ? 'text-green-700' : 'text-red-700';
    const bgGrowth = isUp ? 'bg-green-100' : 'bg-red-100';
    
    document.getElementById('growthContainer').innerHTML = `
        <span class="text-[9px] md:text-[10px] font-bold ${bgGrowth} ${colorGrowth} px-1.5 py-0.5 rounded">${Math.abs(diffPct).toFixed(2)}%</span>
        <span class="text-[11px] md:text-sm font-bold font-mono ${colorGrowth} tracking-tight">${displayAmount(diffVal)}</span>
    `;

    document.getElementById('flowBadPct').innerText = flowBadPct.toFixed(2) + '%';
    document.getElementById('flowBadVal').innerText = displayAmount(flowBadOS);

    document.getElementById('flowGoodPct').innerText = flowGoodPct.toFixed(2) + '%';
    document.getElementById('flowGoodVal').innerText = displayAmount(flowGoodOS);

    const runoffAngsuran = GT.runoff_angsuran || { os: GT.angsuran || 0, noa: GT.angsuran_noa || 0 };
    const runoffPelunasan = GT.runoff_pelunasan || GT.lunas || {};
    const runoffTotal = GT.runoff_total || {};
    document.getElementById('runoffAngsuranSummaryVal').innerText = displayAmount(runoffAngsuran.os);
    document.getElementById('runoffAngsuranSummaryNoa').innerText = `NOA: ${displayCount(runoffAngsuran.noa)}`;
    document.getElementById('runoffPelunasanSummaryVal').innerText = displayAmount(runoffPelunasan.os);
    document.getElementById('runoffPelunasanSummaryNoa').innerText = `NOA: ${displayCount(runoffPelunasan.noa)}`;
    document.getElementById('runoffTotalSummaryVal').innerText = displayAmount(runoffTotal.os);
    document.getElementById('runoffTotalSummaryNoa').innerText = `NOA: ${displayCount(runoffTotal.noa)}`;

    // --- RENDER TOTAL STICKY (GABUNG NOA DIBANWAH OS PAKAI FMTK) 🔥 ---
    let tf = `<th class="sticky-left px-2 md:px-3 text-left uppercase tracking-widest align-middle">TOTAL</th>
              <th class="sticky-left-2 border-r px-2 md:px-3 text-center align-middle">
                 ${matrixPair(GT.m1.os, GT.m1.noa)}
              </th>`;
    
    BUCKETS.forEach(b => { 
        tf += `<th class="border-r px-2 md:px-3 text-center align-middle">
                  ${matrixPair(GT.buckets[b].os, GT.buckets[b].noa)}
               </th>` 
    });
    
    tf += `<th class="border-r text-center px-2 md:px-3 align-middle">
              <div class="mig-val">${displayAmount(GT.angsuran)}</div>
           </th>
           <th class="px-2 md:px-3 text-center align-middle">
              ${matrixPair(GT.lunas.os, GT.lunas.noa)}
           </th>`;
    
    const rowTot = document.getElementById('rowTotalMigrasiAtas');
    if(rowTot) rowTot.innerHTML = tf;

    // --- RENDER TABEL BODY ---
    const tb = document.getElementById('bodyMatrix'); 
    let h = '';
    
    // Baris Realisasi
    h += `<tr class="bg-white hover:bg-slate-50 border-b border-slate-200 h-[48px] md:h-[52px]">
            <th scope="row" class="sticky-left px-2 md:px-3 text-left font-bold text-slate-700 bg-white border-r border-slate-200 text-[10px] md:text-sm align-middle leading-tight min-w-[90px] md:min-w-[130px] shadow-[inset_-1px_0_0_#e2e8f0]">REALISASI</th>
            <td class="sticky-left-2 border-r border-slate-200 text-slate-400 align-middle text-center">-</td>
            <td class="border-r border-slate-200 px-2 md:px-3 align-middle text-center">
                <div class="cursor-pointer flex flex-col justify-center h-full" onclick="openDetail('REALISASI','0')">
                    ${matrixPair(real.os, real.noa)}
                </div>
            </td>
            <td class="text-[9px] md:text-xs italic text-slate-400 border-r border-slate-200 align-middle text-center">Detail Tersebar</td>
            <td class="border-r border-slate-200 text-slate-400 align-middle text-center">-</td>
            <td class="border-r border-slate-200 text-slate-400 align-middle text-center">-</td>
            <td class="border-r border-slate-200 text-slate-400 align-middle text-center">-</td>
            <td class="border-r border-slate-200 text-slate-400 align-middle text-center">-</td>
            <td class="border-r border-slate-200 text-slate-400 align-middle text-center">-</td>
            <td class="border-r border-slate-200 text-slate-400 align-middle text-center">-</td>
            <td class="border-r border-slate-200 text-slate-400 align-middle text-center">-</td>
          </tr>`;

    // Loop Matrix Bucket
    BUCKETS.forEach((f, i) => {
        const m1 = data.summary_m1[f];
        h += `<tr class="hover:bg-slate-50 border-b border-slate-200 h-[48px] md:h-[52px]">
                <th scope="row" class="sticky-left px-2 md:px-3 text-left font-bold text-slate-700 bg-white border-r border-slate-200 text-[11px] md:text-sm align-middle min-w-[90px] md:min-w-[130px] shadow-[inset_-1px_0_0_#e2e8f0]">${f}</th>
                <td class="sticky-left-2 border-r border-slate-200 text-center px-2 md:px-3 align-middle bg-white">
                    ${matrixPair(m1.os_m1, m1.noa_m1)}
                </td>`;
        
        let ar = 0;
        BUCKETS.forEach((t, j) => {
            const c = data.matrix[f][t]; 
            ar += parseFloat(c.angsuran || 0);
            
            let bgClass = 'bg-white';

            if(c.os > 0 && m1.os_m1 > 0){
                if (j > i) { 
                    bgClass = 'bg-red-100/80 border-red-200';
                } else if (j < i) {
                    bgClass = 'bg-emerald-100/80 border-emerald-200';
                }
            }

            let clickEv = (c.os > 0) ? `onclick="openDetail('${f}','${t}')"` : '';
            let cursor = (c.os > 0) ? 'cursor-pointer hover:brightness-95 hover:shadow-inner' : '';

            h += `<td class="border-r border-slate-200 px-2 md:px-3 align-middle text-center ${bgClass}">
                    <div class="h-full flex flex-col justify-center ${cursor}" ${clickEv}>
                        ${matrixPair(c.os, c.noa, migrationPct(c.os, m1.os_m1))}
                    </div>
                  </td>`;
        });
        
        const l = data.matrix[f]['O'];
        h += `<td class="border-r border-slate-200 align-middle px-2 md:px-3 text-center bg-slate-50/30">
                <div class="mig-val text-blue-700">${fmtK(ar)}</div>
              </td>
              <td class="px-2 md:px-3 text-center align-middle bg-slate-50/30">
                <div class="h-full flex flex-col justify-center cursor-pointer hover:bg-blue-50" onclick="openDetail('${f}','O')">
                    <div class="mig-val text-blue-800">${fmtK(l.pelunasan)}</div>
                    <div class="mig-noa text-blue-500">NOA: <span class="font-bold text-blue-700">${fmt(l.noa)}</span></div>
                </div>
              </td>
            </tr>`;
    });
    tb.innerHTML = h;
    renderMobileMatrix(data);
}

function renderMobileMatrix(data) {
    const body = document.getElementById('mobileMatrixBody');
    if (!body) return;
    const scroll = document.getElementById('mobileMatrixTableScroll');
    if (scroll && scroll.dataset.dpdFreezeBound !== '1') {
        const syncFrozenBucket = () => scroll.style.setProperty('--mobile-dpd-offset', `${scroll.scrollLeft}px`);
        scroll.addEventListener('scroll', syncFrozenBucket, {passive: true});
        scroll.dataset.dpdFreezeBound = '1';
    }

    const GT = data.grand_total;
    const real = data.realisasi;
    const mobileBucketRows = [
        ['0', '0'],
        ['1-7', '1-7'],
        ['8-14', '8-14'],
        ['15-21', '15-21'],
        ['22-30', '22-30'],
        ['FE', 'FE'],
        ['BE', 'BE'],
    ];
    const pairCell = (amount, noa, pct = null) => `<div class="mig-val">${displayAmount(amount)}</div>
        <div class="mig-noa">NOA: <strong>${displayCount(noa)}</strong></div>${pct !== null && Number.isFinite(Number(pct)) ? `<div class="mig-pct">${Number(pct).toFixed(2)}%</div>` : ''}`;
    const emptyCell = '<span class="mobile-matrix-empty">-</span>';

    let html = `<tr class="mobile-matrix-total">
        <td role="rowheader" class="mobile-dpd-cell"><span class="mobile-dpd-label">TOTAL</span></td>
        <td>${pairCell(GT.m1.os, GT.m1.noa)}</td>
        ${BUCKETS.map(bucket => {
            const total = GT.buckets[bucket] || {};
            return `<td>${pairCell(total.os, total.noa)}</td>`;
        }).join('')}
        <td><div class="mig-val">${displayAmount(GT.angsuran)}</div></td>
        <td>${pairCell(GT.lunas.os, GT.lunas.noa)}</td>
    </tr>
    <tr class="mobile-matrix-realisasi">
        <td role="rowheader" class="mobile-dpd-cell"><span class="mobile-dpd-label">REALISASI</span></td>
        <td>${emptyCell}</td>
        <td class="mobile-matrix-detail"><button type="button" onclick="openDetail('REALISASI','0')" aria-label="Detail realisasi">${pairCell(real.os, real.noa)}</button></td>
        <td><span class="mobile-matrix-spread">Detail tersebar</span></td>
        ${BUCKETS.slice(2).map(() => `<td>${emptyCell}</td>`).join('')}
        <td>${emptyCell}</td><td>${emptyCell}</td>
    </tr>`;

    mobileBucketRows.forEach(([from, label], i) => {
        const m1 = data.summary_m1?.[from] || { os_m1: 0, noa_m1: 0 };
        let angsuran = 0;
        const movements = BUCKETS.map((to, j) => {
            const amount = data.matrix?.[from]?.[to] || {};
            angsuran += Number(amount.angsuran || 0);
            let tone = 'mobile-matrix-detail';
            if (Number(amount.os || 0) > 0 && Number(m1.os_m1 || 0) > 0) {
                if (j > i) tone += ' mobile-matrix-worse';
                else if (j < i) tone += ' mobile-matrix-better';
            }
            const pct = migrationPct(amount.os, m1.os_m1);
            return Number(amount.os || 0) > 0
                ? `<td class="${tone}"><button type="button" onclick="openDetail('${from}','${to}')" aria-label="Detail DPD ${from} ke ${to}">${pairCell(amount.os, amount.noa, pct)}</button></td>`
                : `<td>${emptyCell}</td>`;
        }).join('');

        const lunas = data.matrix?.[from]?.O || {};
        html += `<tr>
            <td role="rowheader" class="mobile-dpd-cell" data-bucket="${from}"><span class="mobile-dpd-label">${label}</span></td>
            <td>${pairCell(m1.os_m1, m1.noa_m1)}</td>
            ${movements}
            <td><div class="mig-val">${displayAmount(angsuran)}</div></td>
            <td class="mobile-matrix-detail"><button type="button" onclick="openDetail('${from}','O')" aria-label="Detail pelunasan DPD ${from}">${pairCell(lunas.pelunasan, lunas.noa)}</button></td>
        </tr>`;
    });

    body.innerHTML = html;
    if (scroll) scroll.style.setProperty('--mobile-dpd-offset', `${scroll.scrollLeft}px`);
}

/* EXPORT EXCEL REKAP UTAMA (Nilai Asli) */
window.exportExcelRekapMigrasi = async function(event) {
    if (!CAN_EXPORT_MIGRASI) return;
    const button = event?.currentTarget || event?.target?.closest('button');
    const originalLabel = button?.innerHTML;
    if (button) button.disabled = true;
    try {
        await authorizeMigrasiExport('can_export');
        if (!rekapDataCache?.matrix) await fetchMatrix();
        if (!rekapDataCache?.matrix) throw new Error('Data rekap belum tersedia. Muat ulang filter lalu coba lagi.');

    let csv = "DPD M-1\tNOA M-1\tOS M-1\tNOA 0\tOS 0\tNOA 1-7\tOS 1-7\tNOA 8-14\tOS 8-14\tNOA 15-21\tOS 15-21\tNOA 22-30\tOS 22-30\tNOA FE\tOS FE\tNOA BE\tOS BE\tAngsuran\tNOA Lunas\tOS Lunas\tTotal Run Off\n";
    
    const real = rekapDataCache.realisasi;
    csv += `Realisasi Baru\t-\t-\t${real.noa}\t${Math.round(real.os)}\t-\t-\t-\t-\t-\t-\t-\t-\t-\t-\t-\t-\t-\t-\t-\t-\n`;

    BUCKETS.forEach(f => {
        const m1 = rekapDataCache.summary_m1[f];
        let rowStr = `'${f}\t${m1.noa_m1}\t${Math.round(m1.os_m1)}\t`;
        
        let ar = 0;
        BUCKETS.forEach(t => {
            const c = rekapDataCache.matrix[f][t];
            ar += parseFloat(c.angsuran || 0);
            rowStr += `${c.noa}\t${Math.round(c.os)}\t`;
        });
        
        const l = rekapDataCache.matrix[f]['O'];
        const totalRunOff = ar + parseFloat(l.pelunasan || 0);
        
        rowStr += `${Math.round(ar)}\t${l.noa}\t${Math.round(l.pelunasan)}\t${Math.round(totalRunOff)}\n`;
        csv += rowStr;
    });

    const GT = rekapDataCache.grand_total;
    csv += `TOTAL\t${GT.m1.noa}\t${Math.round(GT.m1.os)}\t`;
    BUCKETS.forEach(b => { csv += `${GT.buckets[b].noa}\t${Math.round(GT.buckets[b].os)}\t`; });
    csv += `${Math.round(GT.angsuran)}\t${GT.lunas.noa}\t${Math.round(GT.lunas.os)}\t${Math.round(GT.runoff_total.os)}\n`;

    const blob = new Blob(['\ufeff', csv], { type: 'application/vnd.ms-excel;charset=utf-8' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `Rekap_Migrasi_SC_${document.getElementById("harian_date").value}.xls`;
    a.style.display = 'none';
    document.body.appendChild(a);
    a.click();
    window.setTimeout(() => {
        a.remove();
        window.URL.revokeObjectURL(url);
    }, 1000);
    } catch (error) {
        console.error(error);
        alert(error.message || 'Gagal export data.');
    } finally {
        if (button) { button.disabled = false; button.innerHTML = originalLabel; }
    }
}

// 🔥 FUNGSI TAMPIL NOMOR HP TANPA TOMBOL WA 🔥
function createWABtn(phone) {
    if (!phone || phone.trim() === '') {
        return `<span class="text-slate-400 font-mono text-[9px] md:text-[11px]">-</span>`;
    }
    return `<span class="text-slate-600 font-mono font-bold text-[9px] md:text-[11px] tracking-wider">${phone}</span>`;
}

function escapeMigrasiHtml(value) {
    return String(value ?? '-').replace(/[&<>"']/g, char => ({
        '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#039;'
    }[char]));
}

function formatDateMigrasi(value) {
    if (!value) return '-';
    const raw = String(value).slice(0, 10);
    const parts = raw.split('-');
    return parts.length === 3 ? `${parts[2]}-${parts[1]}-${parts[0]}` : raw;
}

function formatModalAmount(value) {
    return Number(value || 0) === 0 ? '-' : fmt(value);
}

function migrasiSavingsState(row) {
    const totung = Number(row.totung ?? (Number(row.tunggakan_pokok || 0) + Number(row.tunggakan_bunga || 0)));
    const hasBalance = CAN_VIEW_MIGRASI_SAVINGS && row.tabungan !== null && row.tabungan !== undefined && row.tabungan !== '';
    const saldoAkhir = hasBalance ? Number(row.tabungan) : null;
    const status = row.status_tabungan || (saldoAkhir === null
        ? 'Data tabungan tidak tersedia'
        : saldoAkhir >= totung ? 'Saldo cukup' : 'Saldo kurang');
    const dueStatus = row.status_jatuh_tempo_angsuran || 'Tanggal angsuran tidak tersedia';
    const attrs = `data-totung="${totung}" data-saldo-akhir="${saldoAkhir === null ? '' : saldoAkhir}"`;
    return { totung, saldoAkhir, status, dueStatus, attrs };
}

function migrasiSavingsStatusMarkup(row, className = '') {
    const savings = migrasiSavingsState(row);
    return `<span class="${className}">${escapeMigrasiHtml(savings.status)}</span><small class="block mt-0.5 text-[8px] md:text-[10px] leading-tight text-slate-500">${escapeMigrasiHtml(savings.dueStatus)}</small>`;
}

function renderMobileDetailMigrasi(rows) {
    const el = document.getElementById('mobileDetailMigrasi');
    if (!el) return;

    if (!rows.length) {
        el.innerHTML = '<div class="mig-mobile-detail-card text-center text-slate-400 text-[10px]">Tidak ada data detail.</div>';
        return;
    }

    if (modalState.to === 'O') {
        el.innerHTML = rows.map(x => `
            <article class="mig-mobile-detail-card" data-search="${escapeMigrasiHtml(`${x.nama_nasabah || ''} ${x.no_rekening || ''} ${x.alamat || ''}`.toLowerCase())}">
                <div class="mig-mobile-detail-head">
                    <div>
                        <div class="mig-mobile-detail-name">${escapeMigrasiHtml(x.nama_nasabah)}</div>
                        <div class="mig-mobile-detail-meta">${escapeMigrasiHtml(x.no_rekening)} · ${escapeMigrasiHtml(x.nama_ao || '-')}</div>
                    </div>
                    <span class="mig-mobile-detail-status">${escapeMigrasiHtml(x.status_migrasi || 'LUNAS')}</span>
                </div>
                <div class="mig-mobile-detail-address">${escapeMigrasiHtml(x.alamat || '-')}</div>
                <div class="mig-mobile-detail-grid">
                    <div class="mig-mobile-detail-item"><span>Plafon Pinjaman</span><strong>${formatModalAmount(x.jml_pinjaman)}</strong></div>
                    <div class="mig-mobile-detail-item"><span>Total Pembayaran</span><strong>${formatModalAmount(x.total_bayar)}</strong></div>
                    <div class="mig-mobile-detail-item"><span>Pembayaran Terakhir</span><strong>${formatDateMigrasi(x.tgl_bayar_terakhir)}</strong></div>
                    <div class="mig-mobile-detail-item" ${migrasiSavingsState(x).attrs}><span>Totung</span><strong>${formatModalAmount(migrasiSavingsState(x).totung)}</strong></div>
                    <div class="mig-mobile-detail-item" ${migrasiSavingsState(x).attrs}><span>Status Tabungan</span><strong>${migrasiSavingsStatusMarkup(x)}</strong></div>
                </div>
            </article>`).join('');
        return;
    }

    el.innerHTML = rows.map(x => `
        <article class="mig-mobile-detail-card" data-search="${escapeMigrasiHtml(`${x.nama_nasabah || ''} ${x.no_rekening || ''} ${x.alamat || ''}`.toLowerCase())}">
            <div class="mig-mobile-detail-head">
                <div>
                    <div class="mig-mobile-detail-name">${escapeMigrasiHtml(x.nama_nasabah)}</div>
                    <div class="mig-mobile-detail-meta">${escapeMigrasiHtml(x.no_rekening)} · ${escapeMigrasiHtml(x.kankas || '-')}</div>
                </div>
                <span class="mig-mobile-detail-status">${escapeMigrasiHtml(x.status_migrasi || '-')}</span>
            </div>
            <div class="mig-mobile-detail-address">${escapeMigrasiHtml(x.alamat || '-')}</div>
            <div class="mig-mobile-detail-grid">
                <div class="mig-mobile-detail-item"><span>${escapeMigrasiHtml(getMigrasiNominalLabel())} Current</span><strong>${formatModalAmount(x.baki_debet)}</strong></div>
                <div class="mig-mobile-detail-item"><span>AO Kredit</span><strong>${escapeMigrasiHtml(x.nama_ao || '-')}</strong></div>
                <div class="mig-mobile-detail-item"><span>Kolektibilitas</span><strong>${escapeMigrasiHtml(x.kolektibilitas || '-')}</strong></div>
                <div class="mig-mobile-detail-item"><span>Hari Menunggak</span><strong>${formatModalAmount(x.hari_menunggak)}</strong></div>
                <div class="mig-mobile-detail-item"><span>Tunggakan Pokok / Bunga</span><strong><small class="block">Pokok ${formatModalAmount(x.tunggakan_pokok)}</small><small class="block">Bunga ${formatModalAmount(x.tunggakan_bunga)}</small></strong></div>
                <div class="mig-mobile-detail-item" ${migrasiSavingsState(x).attrs}><span>Totung</span><strong>${formatModalAmount(migrasiSavingsState(x).totung)}</strong></div>
                <div class="mig-mobile-detail-item" ${migrasiSavingsState(x).attrs}><span>Status Tabungan</span><strong>${migrasiSavingsStatusMarkup(x)}</strong></div>
                <div class="mig-mobile-detail-item"><span>Pembayaran Terakhir</span><strong>${formatModalAmount(x.total_bayar)}<small class="block text-[8px] md:text-[10px] font-medium text-slate-500">${formatDateMigrasi(x.tgl_bayar_terakhir)}</small></strong></div>
            </div>
            <div class="mig-mobile-detail-foot"><span>No HP: ${escapeMigrasiHtml(x.no_hp || '-')}</span><span>Kankas: ${escapeMigrasiHtml(x.kankas || '-')}</span></div>
        </article>`).join('');
}

// 🔥 PERBAIKAN 2: Panggil fungsi load Kankas bersamaan dengan AO saat klik open detail
function openDetail(f,t){ 
    modalState={from:f,to:t,page:1,limit:50}; 
    document.getElementById('modalDetail').classList.remove('hidden'); 
    document.body.classList.add('modal-detail-open');
    document.getElementById('search_nasabah').value = '';
    
    let badgeText = `${f} ➔ ${t}`;
    if (f === 'REALISASI') badgeText = `NEW REALISASI`;
    else if (t === 'O') badgeText = `LUNAS / RUN OFF (${f})`;
    
    document.getElementById('badgeMigrasi').innerText = badgeText; 
    const areaLabel = document.getElementById('modalAreaMigrasi');
    const areaTitle = document.getElementById('titleCabangMigrasi');
    if (areaLabel) areaLabel.innerText = areaTitle?.innerText?.trim() || 'ALL';
    
    const branch = getMigrasiBranchCode();
    
    // Panggil dua dropdown filter secara pararel, lalu render tabelnya
    Promise.all([
        loadKankasModalDropdown(),
        loadAOModalDropdown(branch)
    ]).then(() => {
        renderModalHeaderMigrasi();
        loadDetail(); 
    });
}

// 🔥 HEADER MODAL SESUAI MODE (UBAH HEADER JADI No HP) 🔥
function renderModalHeaderMigrasi() {
    const mHead = document.getElementById('headModalMigrasi');
    if (modalState.to !== 'O') {
        mHead.innerHTML = `
            <tr>
                <th class="mod-freeze-nas px-2 md:px-4 py-1.5 md:py-2 border-b border-r border-slate-300 w-[200px] md:w-[250px] rounded-tl-xl text-blue-900 text-left">Nama Nasabah / Rekening</th>
                <th class="px-2 md:px-4 py-1.5 md:py-2 border-b border-r border-slate-300 w-[180px] md:w-[250px] text-left">Alamat</th>
                <th class="px-2 md:px-3 py-1.5 md:py-2 border-b border-r border-slate-300 w-[110px] md:w-[130px] text-left">No HP</th>
                <th class="px-2 md:px-3 py-1.5 md:py-2 border-b border-r border-slate-300 w-[100px] md:w-[120px] text-left">Kankas</th>
                <th class="px-2 md:px-4 py-1.5 md:py-2 border-b border-r border-slate-300 w-[130px] md:w-[170px] text-left text-blue-700">AO Kredit</th>
                <th class="px-2 md:px-4 py-1.5 md:py-2 border-b border-r border-slate-300 w-[110px] md:w-[140px] text-right">${getMigrasiNominalLabel()} Current</th>
                <th class="px-2 md:px-3 py-1.5 md:py-2 border-b border-r border-slate-300 w-[100px] md:w-[110px] text-center">Status</th>
                <th class="px-2 md:px-3 py-1.5 md:py-2 border-b border-r border-slate-300 w-[50px] md:w-[60px] text-center">Kol</th>
                <th class="px-2 md:px-3 py-1.5 md:py-2 border-b border-r border-slate-300 w-[75px] md:w-[90px] text-right">Hari Menunggak</th>
                <th class="px-2 md:px-4 py-1.5 md:py-2 border-b border-r border-slate-300 w-[145px] md:w-[165px] text-right">Tunggakan Pokok / Bunga</th>
                <th class="px-2 md:px-4 py-1.5 md:py-2 border-b border-r border-slate-300 w-[100px] md:w-[120px] text-right">Totung</th>
                <th class="px-2 md:px-3 py-1.5 md:py-2 border-b border-r border-slate-300 w-[110px] md:w-[130px] text-center">Status Tabungan</th>
                <th class="px-2 md:px-4 py-1.5 md:py-2 border-b border-slate-300 w-[130px] md:w-[150px] text-right">Pembayaran Terakhir</th>
            </tr>
        `;
    } else {
        mHead.innerHTML = `
            <tr>
                <th class="mod-freeze-nas-lunas px-2 md:px-4 py-1.5 md:py-2 border-b border-r border-slate-300 w-[200px] md:w-[250px] text-left text-blue-900 rounded-tl-xl">Nama Nasabah / Rekening</th>
                <th class="px-2 md:px-4 py-1.5 md:py-2 border-b border-r border-slate-300 w-[180px] md:w-[240px] text-left">Alamat</th>
                <th class="px-2 md:px-4 py-1.5 md:py-2 border-b border-r border-slate-300 w-[130px] md:w-[170px] text-left text-blue-700">AO Kredit</th>
                <th class="px-2 md:px-4 py-1.5 md:py-2 border-b border-r border-slate-300 w-[100px] md:w-[120px] text-right">Totung</th>
                <th class="px-2 md:px-3 py-1.5 md:py-2 border-b border-r border-slate-300 w-[110px] md:w-[130px] text-center">Status Tabungan</th>
                <th class="px-2 md:px-4 py-1.5 md:py-2 border-b border-r border-slate-300 w-[120px] md:w-[150px] text-right">Plafon Pinjaman</th>
                <th class="px-2 md:px-4 py-1.5 md:py-2 border-b border-r border-slate-300 w-[120px] md:w-[150px] text-right">Total Pembayaran</th>
                <th class="px-2 md:px-3 py-1.5 md:py-2 border-b border-slate-300 w-[120px] md:w-[150px] text-center">Pembayaran Terakhir</th>
            </tr>
        `;
    }
}

window.filterTableDetail = function() {
    const input = document.getElementById("search_nasabah");
    const filter = input.value.toLowerCase();
    const tbody = document.getElementById("bodyDetail");
    const trs = tbody.getElementsByTagName("tr");

    for (let i = 0; i < trs.length; i++) {
        const tdName = trs[i].getElementsByTagName("td")[0];
        if (tdName) {
            const txtValue = tdName.textContent || tdName.innerText;
            if (txtValue.toLowerCase().indexOf(filter) > -1) {
                trs[i].style.display = "";
            } else {
                trs[i].style.display = "none";
            }
        }
    }

    document.querySelectorAll('#mobileDetailMigrasi .mig-mobile-detail-card').forEach(card => {
        const text = (card.dataset.search || card.textContent || '').toLowerCase();
        card.style.display = text.indexOf(filter) > -1 ? '' : 'none';
    });
}

async function loadDetail(){
    const l=document.getElementById('loadingDetail'); const tb=document.getElementById('bodyDetail'); 
    const info = document.getElementById('pageInfo');
    renderMigrasiSkeleton(l, 'detail');
    const skeletonTimer = window.setTimeout(() => l.classList.remove('hidden'), 160);
    tb.innerHTML='';
    try{
        const kankasModal = document.getElementById('opt_kankas_modal').value;
        const aoModal = document.getElementById('opt_ao_modal').value;

        const pl={
            type: modalState.to === 'O' ? 'detail_lunas_migrasi' : 'detail_migrasi_bucket',
            closing_date:document.getElementById('closing_date').value,
            harian_date:document.getElementById('harian_date').value,
            kode_kantor:document.getElementById('opt_kantor').value||null,
            nominal_field:getMigrasiNominalField(),
            kode_kankas:kankasModal,
            id_peg:aoModal,
            from_bucket:modalState.from,
            to_bucket:modalState.to,
            page:modalState.page,
            limit:modalState.limit
        };
        const r=await apiCall(API_ENDPOINT,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(pl)}); 
        const j=await r.json(); 
        
        const d=j.data.data||[]; 
        const m=j.data.pagination || { total_records:0, total_pages:1 };
        
        if(d.length===0){
            const emptyColspan = modalState.to === 'O'
                ? 8
                : 13;
            tb.innerHTML=`<tr><td colspan="${emptyColspan}" class="py-20 text-center text-slate-400 italic text-[10px] md:text-sm">Tidak ada data detail.</td></tr>`;
            renderMobileDetailMigrasi([]);
            info.innerText='0 Data'; 
            return;
        }
        
        let h = '';
        d.forEach(x=>{
            const aoName = String(x.nama_ao || '-');
            const savings = migrasiSavingsState(x);
            const savingsStatusClass = savings.status === 'Saldo cukup'
                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                : savings.status === 'Saldo kurang'
                    ? 'bg-rose-50 text-rose-700 border-rose-200'
                    : 'bg-slate-100 text-slate-600 border-slate-200';
            // 🔥 ALAMAT MAX 25 KARAKTER SAJA 🔥
            const alamatLengkap = x.alamat || '-';
            const alamatPendek = alamatLengkap.length > 25 ? alamatLengkap.substring(0, 25) + '...' : alamatLengkap;

            if(modalState.to !== 'O') {
                const btnWa = createWABtn(x.no_hp);
                let bgStat = 'bg-blue-50 text-blue-700 border-blue-200';
                if(x.status_migrasi === 'Lunas') bgStat = 'bg-slate-100 text-slate-600 border-slate-300';
                else if(x.status_migrasi === 'New') bgStat = 'bg-emerald-50 text-emerald-700 border-emerald-200';

                // 🔥 NILAI ASLI MURNI (TANPA DIBAGI 1000) 🔥
                h+=`<tr class="border-b border-slate-100 hover:bg-slate-50 h-[40px] md:h-[48px]">
                      <td class="mod-td-nas px-2 md:px-4 py-1.5 md:py-2 text-[9.5px] md:text-[11px] text-slate-700" title="${escapeMigrasiHtml(x.nama_nasabah)} · ${escapeMigrasiHtml(x.no_rekening)}"><span class="block truncate font-bold">${escapeMigrasiHtml(x.nama_nasabah)}</span><small class="block truncate font-mono font-normal text-slate-500">Rek: ${escapeMigrasiHtml(x.no_rekening)}</small></td>
                      <td class="px-2 md:px-4 py-1.5 md:py-2 text-left text-slate-500 text-[9.5px] md:text-[11px] border-r border-slate-100 whitespace-nowrap" title="${alamatLengkap}">${alamatPendek}</td>
                      <td class="px-2 md:px-3 py-1.5 md:py-2 text-left border-r border-slate-100">${btnWa}</td>
                      <td class="px-2 md:px-3 py-1.5 md:py-2 text-left font-mono text-[9px] md:text-[11px] text-slate-500 border-r border-slate-100">${x.kankas||'-'}</td>
                      <td class="px-2 md:px-4 py-1.5 md:py-2 text-left font-bold text-[9.5px] md:text-[11px] text-blue-700 border-r border-slate-100 truncate" title="${escapeMigrasiHtml(aoName)}">${escapeMigrasiHtml(aoName)}</td>
                       <td class="px-2 md:px-4 py-1.5 md:py-2 text-right font-mono font-bold text-[9.5px] md:text-sm text-slate-800 border-r border-slate-100">${formatModalAmount(x.baki_debet)}</td>
                       <td class="px-2 md:px-3 py-1.5 md:py-2 text-center border-r border-slate-100"><span class="${bgStat} px-1.5 md:px-2.5 py-0.5 md:py-1 rounded-md md:rounded-lg text-[9px] md:text-[10px] font-bold border uppercase tracking-wider">${x.status_migrasi}</span></td>
                       <td class="px-2 md:px-3 py-1.5 md:py-2 text-center font-bold text-[9.5px] md:text-sm text-slate-600 border-r border-slate-100">${x.kolektibilitas||'-'}</td>
                       <td class="px-2 md:px-3 py-1.5 md:py-2 text-right font-mono text-[9.5px] md:text-sm text-slate-600 border-r border-slate-100">${formatModalAmount(x.hari_menunggak)}</td>
                       <td class="px-2 md:px-4 py-1.5 md:py-2 text-right border-r border-slate-100"><small class="block text-[8px] md:text-[10px] font-medium text-slate-500">Pokok</small><strong class="block font-mono font-bold text-[9.5px] md:text-sm text-slate-700">${formatModalAmount(x.tunggakan_pokok)}</strong><small class="block text-[8px] md:text-[10px] font-medium text-slate-500">Bunga</small><strong class="block font-mono font-bold text-[9.5px] md:text-sm text-slate-700">${formatModalAmount(x.tunggakan_bunga)}</strong></td>
                       <td class="px-2 md:px-4 py-1.5 md:py-2 text-right font-mono font-bold text-[9.5px] md:text-sm text-slate-800 border-r border-slate-100">${formatModalAmount(x.totung)}</td>
                        <td class="px-2 md:px-3 py-1.5 md:py-2 text-center" ${savings.attrs}>${migrasiSavingsStatusMarkup(x, `inline-flex flex-col items-center px-1.5 md:px-2.5 py-0.5 md:py-1 rounded-md md:rounded-lg text-[9px] md:text-[10px] font-bold border whitespace-nowrap ${savingsStatusClass}`)}</td>
                       <td class="px-2 md:px-4 py-1.5 md:py-2 text-right"><strong class="block font-mono font-bold text-[9.5px] md:text-sm text-slate-800">${formatModalAmount(x.total_bayar)}</strong><small class="block text-[8px] md:text-[10px] font-medium text-slate-500">${formatDateMigrasi(x.tgl_bayar_terakhir)}</small></td>
                    </tr>`;
            } else {
                h += `<tr class="border-b border-slate-100 hover:bg-slate-50 h-[40px] md:h-[48px]">
                      <td class="mod-td-nas-lunas px-2 md:px-4 py-1.5 md:py-2 font-bold text-slate-700 text-[9.5px] md:text-sm">
                          <span class="block truncate">${escapeMigrasiHtml(x.nama_nasabah)}</span>
                          <div class="text-[8px] md:text-xs text-slate-500 font-mono mt-0.5 font-normal">Rek: ${escapeMigrasiHtml(x.no_rekening || '-')}</div>
                          <div class="text-[8px] md:text-xs text-slate-400 font-mono font-normal">ID: ${escapeMigrasiHtml(x.nasabah_id)}</div>
                      </td>
                      <td class="px-2 md:px-4 py-1.5 md:py-2 border-r border-slate-100 text-left text-slate-500 text-[9.5px] md:text-sm truncate" title="${alamatLengkap}">${alamatPendek}</td>
                      <td class="px-2 md:px-4 py-1.5 md:py-2 border-r border-slate-100 text-left font-bold text-[9.5px] md:text-sm text-blue-700 truncate" title="${escapeMigrasiHtml(aoName)}">${escapeMigrasiHtml(aoName)}</td>
                      <td class="px-2 md:px-4 py-1.5 md:py-2 border-r border-slate-100 text-right font-mono font-bold text-[9.5px] md:text-sm" ${savings.attrs}>${formatModalAmount(savings.totung)}</td>
                      <td class="px-2 md:px-3 py-1.5 md:py-2 border-r border-slate-100 text-center" ${savings.attrs}>${migrasiSavingsStatusMarkup(x, `inline-flex flex-col items-center px-1.5 md:px-2.5 py-0.5 md:py-1 rounded-md md:rounded-lg text-[9px] md:text-[10px] font-bold border whitespace-nowrap ${savingsStatusClass}`)}</td>
                       <td class="px-2 md:px-4 py-1.5 md:py-2 border-r border-slate-100 text-right font-medium text-slate-600 bg-slate-50/50 text-[9.5px] md:text-sm">${formatModalAmount(x.jml_pinjaman)}</td>
                       <td class="px-2 md:px-4 py-1.5 md:py-2 border-r border-slate-100 text-right font-mono font-bold text-[9.5px] md:text-sm">${formatModalAmount(x.total_bayar)}</td>
                       <td class="px-2 md:px-3 py-1.5 md:py-2 text-center text-[9.5px] md:text-sm font-medium text-slate-600">${formatDateMigrasi(x.tgl_bayar_terakhir)}</td>
                  </tr>`;
            }
        }); 
        tb.innerHTML=h; 
        renderMobileDetailMigrasi(d);
        filterTableDetail();
        
        info.innerText=`Hal ${modalState.page} dari ${m.total_pages} (${fmt(m.total_records)} Data)`;
        
        const p=document.getElementById('btnPrev'); const n=document.getElementById('btnNext');
        p.disabled=modalState.page<=1; n.disabled=modalState.page>=m.total_pages;
    } catch(e){
        console.error(e);
        const errorColspan = modalState.to === 'O'
            ? 8
            : 13;
        tb.innerHTML = `<tr><td colspan="${errorColspan}" class="py-16 text-center text-red-500 font-bold uppercase tracking-widest text-[10px] md:text-sm">Gagal memuat detail</td></tr>`;
    } 
    finally{window.clearTimeout(skeletonTimer); l.classList.add('hidden');}
}

/* EXPORT EXCEL DETAIL MIGRASI (HILANGKAN OS M-1) */
async function exportExcelDetailMigrasi(event) {
    if (!CAN_EXPORT_MIGRASI_DETAIL) return;
    const btn = event?.currentTarget || event?.target?.closest('button'); const txt = btn?.innerHTML;
    if (btn) { btn.innerHTML = `<span class="animate-spin inline-block h-4 w-4 border-2 border-white border-t-transparent rounded-full md:mr-2"></span>...`; btn.disabled = true; }

    try {
        const kankasModal = document.getElementById('opt_kankas_modal').value;
        const aoModal = document.getElementById('opt_ao_modal').value;
        const pl={
            type: modalState.to === 'O' ? 'detail_lunas_migrasi' : 'detail_migrasi_bucket',
            export_action: 'detail',
            closing_date:document.getElementById('closing_date').value,
            harian_date:document.getElementById('harian_date').value,
            kode_kantor:document.getElementById('opt_kantor').value||null,
            nominal_field:getMigrasiNominalField(),
            kode_kankas:kankasModal,
            id_peg: aoModal,
            from_bucket:modalState.from,
            to_bucket:modalState.to,
            page: 1,
            limit: 10000 
        };
        const r=await apiCall(API_ENDPOINT,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(pl)}); 
        const j=await r.json(); 
        const rows=j.data.data||[]; 
        
        if(rows.length === 0) { alert("Tidak ada data detail untuk diexport"); return; }

        let csv = "";
        if (modalState.to !== 'O') {
            csv = `No Rekening\tNama Nasabah\tAlamat\tNo HP\tKankas\tAO Kredit\t${getMigrasiNominalLabel()} Current\tStatus Migrasi\tKol\tHari Menunggak\tT. Pokok\tT. Bunga\tTotung\tStatus Tabungan\tStatus Jatuh Tempo Angsuran\tTotal Bayar\tTgl Bayar\n`;
            rows.forEach(x => {
                const noRekeningText = `="${String(x.no_rekening ?? '').replace(/"/g, '""')}"`;
                const savings = migrasiSavingsState(x);
                csv += `${noRekeningText}\t${x.nama_nasabah}\t${x.alamat||''}\t'${x.no_hp||''}\t${x.kankas||''}\t${x.nama_ao||''}\t${Math.round(x.baki_debet)}\t${x.status_migrasi}\t${x.kolektibilitas||''}\t${Math.round(x.hari_menunggak||0)}\t${Math.round(x.tunggakan_pokok)}\t${Math.round(x.tunggakan_bunga)}\t${Math.round(savings.totung)}\t${savings.status}\t${savings.dueStatus}\t${Math.round(x.total_bayar||0)}\t${x.tgl_bayar_terakhir||''}\n`;
            });
        } else {
            csv = `Nama Nasabah\tNo Rekening\tID Nasabah\tAlamat\tAO Kredit\tTotung\tStatus Tabungan\tStatus Jatuh Tempo Angsuran\tPlafon Pinjaman\tTotal Pembayaran\tPembayaran Terakhir\n`;
            rows.forEach(x => {
                const noRekeningText = `="${String(x.no_rekening ?? '').replace(/"/g, '""')}"`;
                const nasabahIdText = `="${String(x.nasabah_id ?? '').replace(/"/g, '""')}"`;
                const savings = migrasiSavingsState(x);
                csv += `${x.nama_nasabah}\t${noRekeningText}\t${nasabahIdText}\t${x.alamat||''}\t${x.nama_ao||''}\t${Math.round(savings.totung)}\t${savings.status}\t${savings.dueStatus}\t${Math.round(x.jml_pinjaman||0)}\t${Math.round(x.total_bayar||0)}\t${x.tgl_bayar_terakhir||''}\n`;
            });
        }

        const blob = new Blob([csv], { type: 'application/vnd.ms-excel' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `Detail_Migrasi_${modalState.from}_to_${modalState.to}.xls`;
        document.body.appendChild(a); a.click(); document.body.removeChild(a);

    } catch(e) { console.error(e); alert(e.message || "Gagal export data."); }
    finally { if (btn) { btn.innerHTML = txt; btn.disabled = false; } }
}

function changePageDetail(step) {
    modalState.page += step;
    loadDetail();
}

function closeModal(){
    document.getElementById('modalDetail').classList.add('hidden');
    document.body.classList.remove('modal-detail-open');
}
window.addEventListener('resize', syncMainFilterByViewport);
document.addEventListener('keydown',e=>{if(e.key==='Escape')closeModal();});
</script>
