<?php
require_once __DIR__ . '/../components/bootstrap.php';
mb_ui_assets('.');

$sdHeaderLabels = [
    'KC', 'Debitur / Rekening', 'Alamat', 'Kankas / AO Kredit', 'Kecamatan / Kelurahan',
    'Produk / Kolek', 'JT', 'DPD / HMP / HMB', 'Plafon', 'Nilai CKPN',
    'Baki Debet / M-1', 'Tunggakan', 'Kewajiban Angsuran', 'Kew. Pokok', 'Kew. Bunga',
    'VA Mandiri', 'VA Permata', 'Status Tabungan', 'Transaksi Lalu', 'Transaksi Sekarang', 'Status Bayar',
    'Pipeline', 'Tindakan', 'Plan AO Rem', 'Nom PTP', 'Tgl PTP', 'Status Bucket', 'Keterangan',
];
$sdHeaderWidths = [40, 210, 190, 176, 180, 130, 112, 112, 96, 96, 136, 152, 160, 96, 96, 144, 144, 160, 160, 128, 128, 96, 80, 112, 96, 80, 112, 128];
$sdHiddenHeaders = [12, 13, 14, 15, 16, 21, 22, 23, 24, 25, 26, 27];
$sdHeaderClasses = [
    0 => 'hide-mobile sd-col-kc',
    1 => 'sd-col-nas',
    10 => 'sd-current-nominal-col',
    17 => 'sd-savings-sensitive',
];
$sdColumns = array_map(static fn(string $label): array => ['label' => $label], $sdHeaderLabels);
foreach ($sdColumns as $index => &$column) {
    $column['attrs'] = ['style' => 'width:' . $sdHeaderWidths[$index] . 'px'];
    if (isset($sdHeaderClasses[$index])) $column['class'] = $sdHeaderClasses[$index];
    if (in_array($index, $sdHiddenHeaders, true)) $column['class'] = trim(($column['class'] ?? '') . ' sd-temporary-hidden');
    if (in_array($index, [8, 9, 10, 11, 12, 13, 14, 17, 18, 19, 24], true)) {
        $column['class'] = trim(($column['class'] ?? '') . ' sd-text-right');
    }
}
unset($column);
$sdColumns[10]['attrs']['id'] = 'SD_header_nominal';
$sdTableHead = mb_build_grouped_thead($sdColumns);
$sdPagination = '<div class="sd-pagination"><span id="SD_pageInfo">Total: 0 debitur</span><div class="sd-pagination__actions"><button type="button" onclick="SD_changePage(-1)" id="SD_btnPrev" aria-label="Halaman sebelumnya">‹ Prev</button><span id="SD_pageCurrent">Hal 1 / 1</span><button type="button" onclick="SD_changePage(1)" id="SD_btnNext" aria-label="Halaman berikutnya">Next ›</button></div></div>';

mb_render_report_page([
    'id' => 'SD_root',
    'class' => 'sd-report-page sd-hide-savings',
    'header' => [
        'id' => 'SD_header',
        'hidden' => true,
        'title' => 'Search Debitur',
        'subtitle' => 'Hasil filter',
        'filter_toggle_id' => 'SD_headerFilterToggle',
        'filter_panel_id' => 'SD_headerFilterPanel',
    ],
    'toolbar' => [
        'title' => 'Search Debitur',
        'title_id' => 'SD_tableTitle',
        'search' => ['id' => 'SD_search', 'placeholder' => 'Cari nama / rekening...'],
    ],
    'table' => [
        'wrapper_id' => 'SD_tableContainer',
        'table_id' => 'SD_table',
        'loading_id' => 'SD_tableLoading',
        'loading_text' => 'Mencari data debitur...',
        'table_attrs' => ['style' => 'width:max-content;min-width:1450px;table-layout:fixed'],
        'thead_html' => $sdTableHead,
        'thead_class' => 'sd-table-head',
        'tbody_ids' => ['SD_totalRow', 'SD_tbody'],
        'footer_html' => $sdPagination,
    ],
]);
?>

  <div id="SD_panelFilter" class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm mb-3 shrink-0 transition-all origin-top">
    <div class="grid grid-cols-2 md:grid-cols-4 xl:grid-cols-8 gap-3 items-end">

      <div class="field flex flex-col gap-1">
        <label class="text-[9px] font-bold text-slate-500 uppercase tracking-wider ml-1">Closing</label>
        <input type="date" id="SD_closing_date" class="inp w-full cursor-pointer text-slate-700 font-bold" title="Tanggal Closing Bulan Lalu">
      </div>
      <div class="field flex flex-col gap-1">
        <label class="text-[9px] font-bold text-slate-500 uppercase tracking-wider ml-1">Harian</label>
        <input type="date" id="SD_harian_date" class="inp w-full cursor-pointer text-blue-700 font-bold" title="Tanggal Data Harian">
      </div>
      
      <div class="field flex flex-col gap-1">
        <label class="text-[9px] font-bold text-slate-500 uppercase tracking-wider ml-1">Kantor</label>
        <select id="SD_optKantor" class="inp w-full cursor-pointer"><option value="">Semua</option></select>
      </div>
      <div id="SD_filterKankasField" class="field flex flex-col gap-1 hidden">
        <label class="text-[9px] font-bold text-slate-500 uppercase tracking-wider ml-1">Kankas</label>
        <select id="SD_optKankas" class="w-full cursor-pointer"><option value="">Semua</option></select>
      </div>
      <div id="SD_filterAOField" class="field flex flex-col gap-1 hidden">
        <label class="text-[9px] font-bold text-slate-500 uppercase tracking-wider ml-1">AO Kredit</label>
        <select id="SD_optAOFilter" class="w-full cursor-pointer"><option value="">Semua AO</option></select>
      </div>
      <div class="field flex flex-col gap-1">
        <label class="text-[9px] font-bold text-slate-500 uppercase tracking-wider ml-1">Minggu Tanggal Tagih</label>
        <select id="SD_optMingguTagih" class="inp w-full cursor-pointer">
          <option value="">Semua Minggu</option>
          <option value="1">Minggu 1 (tanggal 1-7)</option>
          <option value="2">Minggu 2 (tanggal 8-14)</option>
          <option value="3">Minggu 3 (tanggal 15-21)</option>
          <option value="4">Minggu 4 (tanggal 22-31)</option>
        </select>
      </div>
      <div class="field flex flex-col gap-1">
        <label class="text-[9px] font-bold text-slate-500 uppercase tracking-wider ml-1">Kecamatan</label>
        <select id="SD_optKecamatan" class="w-full cursor-pointer"><option value="">Semua</option></select>
      </div>
      <div class="field flex flex-col gap-1">
        <label class="text-[9px] font-bold text-slate-500 uppercase tracking-wider ml-1">Kelurahan</label>
        <select id="SD_optKelurahan" class="w-full cursor-pointer"><option value="">Semua</option></select>
      </div>
      
      <div class="field flex flex-col gap-1 relative z-20">
        <label class="text-[9px] font-bold text-slate-500 uppercase tracking-wider ml-1">Kolek</label>
        <select id="SD_optKolek" class="w-full cursor-pointer" multiple placeholder="Semua...">
          <option value="L">L</option><option value="DP">DP</option>
          <option value="KL">KL</option><option value="D">D</option><option value="M">M</option>
        </select>
      </div>

      <div class="field flex flex-col gap-1 relative">
        <div class="flex items-center gap-1 ml-1 mb-0.5">
          <label class="text-[9px] font-bold text-slate-500 uppercase tracking-wider">Status JT</label>
          <div class="relative group inline-block">
             <span class="cursor-help bg-blue-100 text-blue-600 rounded-full w-3.5 h-3.5 flex items-center justify-center text-[8px] font-bold border border-blue-200">!</span>
             <div class="absolute z-[99999] hidden group-hover:block w-72 bg-white text-slate-700 text-[10px] p-3 rounded-lg shadow-2xl border border-slate-200 top-full left-1/2 transform -translate-x-1/2 mt-2 pointer-events-none">
                <p class="font-bold text-blue-600 mb-2 border-b pb-1 text-center">Panduan Status Bayar Baru</p>
                <div class="flex flex-col gap-1.5 text-left">
                  <p><b>Realisasi Baru:</b> Bulan lalu belum ada, bulan ini cair.</p>
                  <p><b>Restruktur:</b> Baki debet sekarang lebih besar dari bulan lalu.</p>
                  <p><b>JT Potensi NPL:</b> Bulan lalu L/DP, bulan ini masuk radar tgl Jatuh Tempo.</p>
                  <p><b>Flow Par:</b> Turun kolek dari L/DP jadi KL/D/M.</p>
                  <p><b>Recovery NPL:</b> Angsuran masuk di akun NPL (KL/D/M).</p>
                  <p><b>Lunas:</b> Baki debet 0 atau akun sudah tutup.</p>
                  <p><b>Byr, Ada Tunggakan:</b> Udah bayar tapi Totung masih > 0.</p>
                  <p><b>OTP (Sesuai JT):</b> Nunggak 0, Kolek L, bayar <= tgl JT.</p>
                  <p><b>OTP (Tdk Sesuai):</b> Nunggak 0, Kolek L, bayar telat dari tgl JT.</p>
                  <p><b>Blm Byr, Belum JT:</b> Belum bayar krn belum waktunya.</p>
                  <p><b>Blm Byr, Lewat JT:</b> Udah lewat tgl JT tapi belum bayar.</p>
                </div>
             </div>
          </div>
        </div>
        <select id="SD_optStatusJT" class="inp w-full cursor-pointer">
          <option value="">Semua Status</option>
          <option value="realisasi_baru">🆕 Realisasi Baru</option>
          <option value="restruktur">🔄 Restruktur</option>
          <option value="jt_potensi_npl">🚨 JT Potensi NPL</option>
          <option value="flow_par">📉 Flow Par</option>
          <option value="recovery_npl">📈 Recovery NPL</option>
          <option value="lunas">🎉 Lunas</option>
          <option value="byr_tunggakan">💸 Byr, Ada Tunggakan</option>
          <option value="otp_sesuai">✅ OTP (Sesuai JT)</option>
          <option value="otp_tidak_sesuai">⚠️ OTP (Tdk Sesuai JT)</option>
          <option value="belum_bayar_belum_jt">⏳ Blm Byr, Belum JT</option>
          <option value="belum_bayar_lewat_jt">❌ Blm Byr, Lewat JT</option>
        </select>
      </div>

      <div class="field flex flex-col gap-1">
        <label class="text-[9px] font-bold text-slate-500 uppercase tracking-wider ml-1">Totung (Max)</label>
        <input type="number" id="SD_totung" placeholder="0" class="inp w-full">
      </div>

      <div class="field flex flex-col gap-1">
        <label class="text-[9px] font-bold text-slate-500 uppercase tracking-wider ml-1">Basis Nominal</label>
        <select id="SD_nominal_field" class="inp w-full cursor-pointer">
          <option value="baki_debet" selected>Baki Debet</option>
          <option value="saldo_bank">Saldo Bank</option>
        </select>
      </div>
    </div>
  </div>

  <div id="SD_modalKomitmen" class="fixed inset-0 z-[99999] hidden flex items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
      <div class="bg-white rounded-2xl shadow-xl w-full max-w-3xl overflow-hidden flex flex-col max-h-[95vh] animate-slide-up">
          <div class="bg-blue-600 px-5 py-3 flex items-center justify-between shrink-0">
              <h2 class="text-white font-bold text-sm flex items-center gap-2">
                  <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
                  Input Tindakan & Komitmen
              </h2>
              <button type="button" onclick="SD_closeModal()" class="text-white hover:text-blue-200 transition">
                  <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
              </button>
          </div>

          <div class="p-4 md:p-5 overflow-y-auto custom-scrollbar bg-slate-50 flex-1">
              
              <div class="bg-white p-3 rounded-lg border border-slate-200 shadow-sm mb-3 grid grid-cols-2 md:grid-cols-4 gap-3">
                  <div class="flex flex-col"><span class="text-[9px] font-bold text-slate-500 uppercase">No Rekening</span><span class="text-xs font-bold text-slate-800" id="mod_norek">-</span></div>
                  <div class="flex flex-col"><span class="text-[9px] font-bold text-slate-500 uppercase">Nama Debitur</span><span class="text-xs font-bold text-slate-800 truncate" id="mod_nama" title="">-</span></div>
                  <div class="flex flex-col"><span class="text-[9px] font-bold text-slate-500 uppercase">Kolek Saat Ini</span><span class="text-xs font-bold text-rose-600" id="mod_kolek">-</span></div>
                  <div class="flex flex-col"><span class="text-[9px] font-bold text-slate-500 uppercase">DPD Saat Ini</span><span class="text-xs font-bold text-rose-600" id="mod_dpd">0 Hari</span></div>
              </div>

              <div class="grid grid-cols-2 gap-3 mb-4">
                  <div class="bg-orange-50/50 p-2.5 rounded-lg border border-orange-200 flex flex-col justify-center">
                      <span class="text-[9px] font-bold text-orange-600 uppercase mb-1">Tunggakan Pokok</span>
                      <span class="text-sm font-extrabold text-orange-700" id="mod_tpokok">Rp 0</span>
                      <span class="text-[9px] font-bold text-slate-500 mt-1">HMP: <span class="text-rose-600 font-bold" id="mod_hmp">0 Hari</span></span>
                  </div>
                  <div class="bg-amber-50/50 p-2.5 rounded-lg border border-amber-200 flex flex-col justify-center">
                      <span class="text-[9px] font-bold text-amber-600 uppercase mb-1">Tunggakan Bunga</span>
                      <span class="text-sm font-extrabold text-amber-700" id="mod_tbunga">Rp 0</span>
                      <span class="text-[9px] font-bold text-slate-500 mt-1">HMB: <span class="text-rose-600 font-bold" id="mod_hmb">0 Hari</span></span>
                  </div>
              </div>

              <div class="bg-blue-50 p-3 rounded-lg border border-blue-100 mb-4 flex flex-col md:flex-row items-center justify-between gap-4">
                  <div class="flex-1 w-full text-center">
                      <span class="block text-[9px] font-bold text-blue-600 uppercase mb-1">Bucket Bulan Lalu</span>
                      <div class="bg-white border border-blue-200 px-3 py-1.5 rounded-md text-xs font-bold text-slate-700 shadow-sm" id="mod_bucket_lalu">Loading...</div>
                  </div>
                  <div class="text-blue-300 transform md:rotate-0 rotate-90">
                      <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                  </div>
                  <div class="flex-1 w-full text-center">
                      <span class="block text-[9px] font-bold text-blue-600 uppercase mb-1">Bucket Saat Ini</span>
                      <div class="bg-white border border-blue-200 px-3 py-1.5 rounded-md text-xs font-bold text-slate-700 shadow-sm" id="mod_bucket_skrg">Loading...</div>
                  </div>
                  <div class="flex-1 w-full flex flex-col items-center">
                      <span class="block text-[9px] font-bold text-slate-500 uppercase mb-1">Status Pergerakan</span>
                      <span id="mod_pergerakan" class="px-2 py-1 rounded text-[10px] font-bold bg-slate-200 text-slate-600 uppercase tracking-wider text-center">-</span>
                  </div>
              </div>

              <form id="SD_formKomitmen" class="flex flex-col gap-4">
                  <input type="hidden" id="inp_norek">
                  <input type="hidden" id="inp_kolek">
                  <input type="hidden" id="inp_kode_cabang_mod">

                  <div id="wrap_jatuh_tempo" class="hidden flex-col gap-3 p-3 bg-red-50 border border-red-200 rounded-lg shadow-sm">
                      <h3 class="text-[10px] font-bold text-red-700 uppercase tracking-wider flex items-center gap-1.5">
                          <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                          Account Jatuh Tempo (Wajib Lunas)
                      </h3>
                      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                          <div class="flex flex-col gap-1">
                              <label class="text-[10px] font-bold text-slate-600 uppercase tracking-wider ml-1">Tindakan Jatuh Tempo</label>
                              <select id="inp_jt_tindakan" class="inp w-full cursor-pointer border-red-300 focus:border-red-500">
                                  <option value="">-- Pilih --</option>
                                  <option value="LUNAS">LUNAS</option>
                                  <option value="MIGRASI">MIGRASI</option>
                                  <option value="TOP_UP">TOP UP</option>
                              </select>
                          </div>
                          <div id="wrap_plafon_baru" class="hidden flex-col gap-1">
                              <label class="text-[10px] font-bold text-slate-600 uppercase tracking-wider ml-1">Nominal Plafon Baru</label>
                              <input type="number" id="inp_plafon_baru" placeholder="0" class="inp w-full border-red-300 focus:border-red-500">
                              <span class="text-[9px] font-bold text-slate-500 mt-0.5 ml-1">Plafon Sebelumnya: <span id="txt_plafon_sebelumnya" class="text-blue-600">Rp 0</span></span>
                          </div>
                      </div>
                  </div>

                  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                      <div class="flex flex-col gap-1">
                          <label class="text-[10px] font-bold text-slate-600 uppercase tracking-wider ml-1">Pipeline Awal</label>
                          <select id="inp_pipeline" class="inp w-full cursor-pointer">
                              <option value="">-- Pilih Pipeline --</option>
                              <option value="BTC">BTC</option>
                              <option value="Back Flow">Back Flow</option>
                              <option value="STAY">STAY</option>
                              <option value="LUNAS">LUNAS</option>
                              <option value="Program LNS <10 Juta">Program LNS &lt;10 Juta</option>
                              <option value="Restruktur">Restruktur</option>
                          </select>
                          <span class="text-[9px] font-bold ml-1 italic text-slate-500" id="txt_hint_pipeline"></span>
                      </div>

                      <div class="flex flex-col gap-1">
                          <label class="text-[10px] font-bold text-slate-600 uppercase tracking-wider ml-1">Petugas (AO) <span class="text-red-500">*</span></label>
                          <select id="inp_ao" class="inp w-full cursor-pointer" placeholder="Tunggu, memuat data AO..."></select>
                          <span class="text-[9px] font-bold ml-1 italic text-slate-400" id="txt_hint_ao">...</span>
                      </div>
                  </div>

                  <div class="col-span-1 md:col-span-2 mt-1 p-3 bg-amber-50/50 border border-amber-200 rounded-lg">
                      <label class="flex items-center gap-2 text-[10px] font-bold text-amber-800 uppercase tracking-wider cursor-pointer mb-0">
                          <input type="checkbox" id="chk_pipeline_akhir" class="rounded border-amber-300 text-amber-600 focus:ring-amber-500 w-4 h-4 cursor-pointer">
                          Update Pipeline Akhir Bulan (Antisipasi Migrasi / Pemburukan / Janji Transfer)
                      </label>
                      <div id="wrap_pipeline_akhir" class="hidden grid-cols-1 md:grid-cols-2 gap-4 mt-3">
                          <div class="flex flex-col gap-1">
                              <label class="text-[10px] font-bold text-slate-600 uppercase tracking-wider ml-1">Pipeline Akhir Bulan <span class="text-red-500">*</span></label>
                              <select id="inp_pipeline_akhir" class="inp w-full cursor-pointer border-amber-300">
                                  <option value="">-- Pilih Pipeline Akhir --</option>
                                  <option value="BTC">BTC</option>
                                  <option value="Back Flow">Back Flow</option>
                                  <option value="STAY">STAY</option>
                                  <option value="LUNAS">LUNAS</option>
                                  <option value="Program LNS <10 Juta">Program LNS &lt;10 Juta</option>
                                  <option value="Restruktur">Restruktur</option>
                              </select>
                          </div>
                          <div class="flex flex-col gap-1">
                              <label class="text-[10px] font-bold text-slate-600 uppercase tracking-wider ml-1">Nominal Estimasi Masuk <span class="text-red-500">*</span></label>
                              <input type="number" id="inp_nominal_akhir" placeholder="0" class="inp w-full border-amber-300">
                          </div>
                      </div>
                  </div>

                  <div class="flex flex-col gap-1">
                      <label class="text-[10px] font-bold text-slate-600 uppercase tracking-wider ml-1">Kode Tindakan <span class="text-red-500">*</span></label>
                      <select id="inp_tindakan" class="inp w-full cursor-pointer" required>
                          <option value="">-- Pilih Tindakan --</option>
                          <optgroup label="HOPE">
                              <option value="PTP">PTP - Janji Bayar</option>
                              <option value="HPR">HPR - Hot Prospect</option>
                              <option value="ALM">ALM - Almarhum</option>
                              <option value="SKT">SKT - Sakit</option>
                              <option value="KSS">KSS - Kena Kasus</option>
                              <option value="BCN">BCN - Bencana</option>
                              <option value="PBD">PBD - Menolak Bayar</option>
                              <option value="JJA">JJA - Jual Asset</option>
                              <option value="RES">RES - Restruktur</option>
                          </optgroup>
                          <optgroup label="NO HOPE">
                              <option value="SKP">SKP - Skip Kabur</option>
                              <option value="CRA">CRA - Cerai</option>
                              <option value="PDH">PDH - Pindah Rumah</option>
                              <option value="ASA">ASA - Alamat Salah Sejak Awal</option>
                              <option value="FRD">FRD - Fraud</option>
                          </optgroup>
                      </select>
                  </div>

                  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                      <div id="wrap_input_non_dp" class="hidden flex-col gap-1 w-full">
                          <label class="text-[10px] font-bold text-slate-600 uppercase tracking-wider ml-1">Nominal Angsuran Total</label>
                          <input type="number" id="inp_angsuran_total" placeholder="0" class="inp w-full">
                      </div>

                      <div id="wrap_input_dp" class="hidden grid-cols-2 gap-3 w-full">
                          <div class="flex flex-col gap-1">
                              <label class="text-[10px] font-bold text-slate-600 uppercase tracking-wider ml-1">Nominal Pokok</label>
                              <input type="number" id="inp_pokok" placeholder="0" class="inp w-full">
                          </div>
                          <div class="flex flex-col gap-1">
                              <label class="text-[10px] font-bold text-slate-600 uppercase tracking-wider ml-1">Nominal Bunga</label>
                              <input type="number" id="inp_bunga" placeholder="0" class="inp w-full">
                          </div>
                      </div>

                      <div id="wrap_janji_bayar" class="hidden flex-col gap-1 w-full">
                          <label class="text-[10px] font-bold text-slate-600 uppercase tracking-wider ml-1">Tanggal Janji Bayar</label>
                          <input type="date" id="inp_tgl_ptp" class="inp w-full">
                      </div>
                  </div>

                  <div class="flex flex-col gap-1">
                      <label class="text-[10px] font-bold text-slate-600 uppercase tracking-wider ml-1">Keterangan / Catatan Kunjungan <span class="text-red-500">*</span></label>
                      <textarea id="inp_keterangan" rows="3" class="inp w-full py-2 h-auto" placeholder="Tulis rincian hasil kunjungan atau alasan penundaan..." required></textarea>
                  </div>
              </form>
          </div>

          <div class="bg-white px-5 py-3 border-t border-slate-200 flex items-center justify-end gap-2 shrink-0">
              <button type="button" onclick="SD_closeModal()" class="px-4 py-2 rounded-lg text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 transition">Batal</button>
              <button type="button" onclick="SD_submitKomitmen()" class="px-4 py-2 rounded-lg text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 transition flex items-center gap-2 shadow-sm">
                  <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="3"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                  Simpan Komitmen
              </button>
          </div>
      </div>
  </div>

<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>

<style>
  .custom-scrollbar { scrollbar-width:thin; scrollbar-color:#94a3b8 transparent; }
  .custom-scrollbar::-webkit-scrollbar { height: 4px; width: 4px; }
  .custom-scrollbar::-webkit-scrollbar-track { background: #f8fafc; border-radius: 4px; }
  .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
  .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
  .inp { border: 1px solid #e2e8f0; border-radius: 0.5rem; padding: 0 0.5rem; font-size: 11px; background: #fff; height: 32px; outline: none; transition: 0.2s; box-shadow: inset 0 1px 2px rgba(0,0,0,0.02); }
  .inp:focus { border-color: #3b82f6; box-shadow: 0 0 0 2px rgba(59,130,246,0.15); }
  .inp:disabled { background-color: #f1f5f9; cursor: not-allowed; color: #94a3b8; }
  #SD_table th, #SD_table td { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .sd-temporary-hidden { display:none !important; }
  .sd-compact-cell > strong { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
  .sd-cell-detail { display:block; margin-top:2px; color:#64748b; font-size:9px; font-weight:500; line-height:1.1; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
  .sd-installment-detail { display:block; margin-top:2px; color:#64748b; font-size:9px; font-weight:500; line-height:1.1; white-space:nowrap; }
  .sd-balance-status { display:inline-flex; align-items:center; margin-top:3px; padding:1px 5px; border:1px solid; border-radius:999px; font-size:9px; font-weight:700; line-height:1.25; white-space:nowrap; }
  .sd-balance-status.is-sufficient { color:#166534; background:#f0fdf4; border-color:#bbf7d0; }
  .sd-balance-status.is-insufficient { color:#9f1239; background:#fff1f2; border-color:#fecdd3; }
  :root[data-monbis-theme="dark"] .sd-balance-status.is-sufficient { color:#bbf7d0; background:#14532d; border-color:#166534; }
  :root[data-monbis-theme="dark"] .sd-balance-status.is-insufficient { color:#fecdd3; background:#881337; border-color:#9f1239; }
  .sd-debtor-account { display:block; margin-top:2px; color:#64748b; font-size:9px; font-weight:600; line-height:1.1; }
  @media (max-width: 767px) { .hide-mobile { display: none !important; } }

  .sd-col-kc { position: sticky !important; left: 0 !important; z-index: 5; background-color: #fff; width: 40px; min-width: 40px; max-width: 40px; }
  .sd-col-nas { position: sticky !important; left: 40px !important; z-index: 5; background-color: #fff; width: 210px; min-width: 210px; max-width: 210px; box-shadow:none !important; }

  #SD_table thead th.sd-col-kc, #SD_table thead th.sd-col-nas { z-index: 15 !important; background-color: #f8fafc !important; }
  #SD_totalRow td.sd-col-kc, #SD_totalRow td.sd-col-nas { z-index: 10 !important; background-color: #eff6ff !important; }
  #SD_tbody tr:hover td { background-color: #f8fafc !important; }
  #SD_tbody tr:hover td.sd-col-kc, #SD_tbody tr:hover td.sd-col-nas { filter: brightness(0.97); background-color: #f8fafc !important; }

  /* Tom Select FIX MULTI-SELECT & Z-INDEX */
  .ts-control { border: 1px solid #e2e8f0; border-radius: 0.5rem; padding: 0.35rem 0.5rem; font-size: 11px; background: #fff; box-shadow: inset 0 1px 2px rgba(0,0,0,0.02); min-height: 32px; font-family: inherit; }
  .ts-control.focus { border-color: #3b82f6; box-shadow: 0 0 0 2px rgba(59,130,246,0.15); }
  .ts-wrapper.single .ts-control { background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E"); background-size: 14px; background-position: right 8px center; background-repeat: no-repeat; padding-right: 25px; }
  .ts-wrapper.single .ts-control input { font-size: 11px; }
  .ts-dropdown { font-size: 11px; border-radius: 0.5rem; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); border-color: #cbd5e1; z-index: 9999 !important; }
  .ts-dropdown .option { padding: 6px 10px; }
  .ts-wrapper.multi .ts-control > item { background-color: #eff6ff; color: #1e3a8a; border-radius: 4px; padding: 2px 6px; font-weight: bold; border: 1px solid #bfdbfe; margin: 1px; }
  
  .animate-slide-up { animation: slideUp 0.3s cubic-bezier(0.16, 1, 0.3, 1); }
  @keyframes slideUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
  .cursor-help { cursor: help; }

  /* Table shell responsive: identitas tetap freeze, data tetap dapat digeser. */
  #SD_root { height:calc(100dvh - 64px); min-height:0; overflow:hidden; }
  #SD_tableContainer { min-height:0; overflow:auto; overscroll-behavior:contain; isolation:isolate; -webkit-overflow-scrolling:touch; }
  #SD_table { width:max-content; min-width:1450px; table-layout:fixed; }
  #SD_table thead th { position:sticky; top:0; z-index:10; background:#f5f7fa !important; color:#475569 !important; border-color:#dbe3ec !important; }
  #SD_totalRow { background:#eef3f8 !important; color:#334155 !important; }
  #SD_totalRow td { background:#eef3f8 !important; color:#334155 !important; border-color:#d5dee9 !important; }
  #SD_tbody td { background:#fff; border-color:#edf1f5 !important; background-clip:padding-box; }
  #SD_tbody tr:nth-child(even) td { background:#fbfcfd; }
  #SD_tbody tr:hover td { background:#f5f8fb !important; }
  #SD_tbody tr:hover td.sd-col-kc,
  #SD_tbody tr:hover td.sd-col-nas { background:#f5f8fb !important; filter:none; }
  #SD_table .sd-col-kc,
  #SD_table .sd-col-nas { background-clip:padding-box; }
  #SD_table .sd-hidden-nominal,
  #SD_totalRow .sd-hidden-nominal { display:none !important; }
  #SD_tableContainer { scrollbar-width:thin; scrollbar-color:#94a3b8 transparent; }
  #SD_tableContainer::-webkit-scrollbar { width:4px; height:4px; }
  #SD_tableContainer::-webkit-scrollbar-track { background:#f8fafc; }
  #SD_tableContainer::-webkit-scrollbar-thumb { background:#cbd5e1; border-radius:999px; }
  #SD_panelFilter { display:none; }
  @media (max-width:767px) {
    #SD_root { height:calc(100dvh - 54px); padding:8px; }
    #SD_table { min-width:1120px; }
    #SD_table th, #SD_table td { padding:5px 6px; font-size:9px; }
    #SD_table .sd-col-kc { display:none !important; }
    #SD_table .sd-col-nas { left:0 !important; width:145px; min-width:145px; max-width:145px; }
    #SD_table .sd-col-nas { white-space:normal !important; line-height:1.15; }
    #SD_table .sd-debtor-name,
    #SD_table .sd-debtor-account { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    #SD_table .sd-debtor-account { margin-top:2px; color:#64748b; font-size:8px; font-weight:700; }
    #SD_table thead th.sd-col-nas { z-index:16 !important; }
    #SD_totalRow { top:36px !important; }
    #SD_modalKomitmen { padding:8px; }
    #SD_modalKomitmen > div { max-height:calc(100dvh - 16px); border-radius:14px; }
  }
</style>

<style>
  main:has(> #SD_root) { display:flex; flex-direction:column; min-height:0; padding:0 !important; overflow:hidden !important; }
  #SD_root { flex:1 1 auto; width:100%; height:100% !important; min-height:0; padding:0 !important; gap:0 !important; overflow:hidden; }
  #SD_root .mb-report-card--grow { flex:1 1 0%; height:auto !important; min-height:0 !important; border-radius:0 !important; }
  #SD_root .mb-table-region { display:flex; flex-direction:column; min-height:0; overflow:hidden; }
  #SD_root .mb-table-wrap { flex:1 1 0%; height:auto; min-height:0; overflow:auto; border-radius:0 !important; }
  #SD_root .mb-report-toolbar { min-height:48px; }
  #SD_root .mb-report-toolbar__title { display:flex; flex-direction:column; align-items:flex-start; gap:3px; min-width:0; overflow:visible; white-space:normal; }
  #SD_root .sd-toolbar-title { margin:0; color:#172033; font-size:13px; font-weight:900; line-height:1.1; }
  #SD_root .sd-toolbar-subtitle { margin:0; color:#64748b; font-size:9px; font-weight:650; line-height:1.25; white-space:normal; }
  #SD_root .mb-report-toolbar__tools { display:grid; grid-template-columns:34px 34px; gap:5px; }
  #SD_root .mb-report-toolbar__tools.has-search-open { grid-template-columns:minmax(160px,1fr) 34px; gap:2px; align-items:center; }
  #SD_root .mb-report-toolbar__tools.has-search-open > .sd-search-control { grid-column:1; width:100%; min-width:0; }
  #SD_root .mb-report-toolbar__tools.has-search-open > .sd-filter-toggle { grid-column:2; justify-self:end; }
  #SD_root .sd-search-control { display:flex; align-items:center; justify-content:flex-end; gap:2px; min-width:0; }
  #SD_root .sd-search-toggle, #SD_root .sd-search-close, #SD_root .sd-filter-toggle { display:grid; place-items:center; width:34px; min-width:34px; height:34px; padding:0; color:#475569; border:1px solid #dbe3ee; border-radius:9px; background:#fff; cursor:pointer; }
  #SD_root .sd-search-toggle:hover, #SD_root .sd-search-close:hover, #SD_root .sd-filter-toggle:hover, #SD_root .sd-filter-toggle.is-active { color:#2563eb; border-color:#bfdbfe; background:#eff6ff; }
  #SD_root .sd-search-toggle:focus-visible, #SD_root .sd-search-close:focus-visible, #SD_root .sd-filter-toggle:focus-visible { outline:2px solid #64748b; outline-offset:2px; }
  #SD_root .sd-search-toggle svg, #SD_root .sd-search-close svg { width:17px; height:17px; }
  #SD_root .sd-filter-toggle svg { display:block; width:18px !important; height:18px !important; flex:none; overflow:visible; }
  #SD_root .sd-search-control .mb-search { flex:1 1 auto; width:100%; min-width:0; }
  #SD_root .sd-search-control .mb-search[hidden] { display:none !important; }
  #SD_root .sd-search-control .mb-field-control { width:100%; }
  #SD_root .sd-search-toggle[hidden], #SD_root .sd-search-close[hidden] { display:none !important; }
  #SD_table { width:max-content; min-width:1450px; table-layout:fixed; }
  #SD_table th, #SD_table td { white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  #SD_table th { height:36px; padding:5px 7px; background:#f4f4f5; color:#52525b; border-color:#e4e4e7; font-size:9px; font-weight:900; text-align:center; }
  #SD_table th.sd-text-right { text-align:right; }
  #SD_table tbody td { height:39px; padding:5px 7px; border-color:#edf1f5; font-size:10px; }
  #SD_table tbody#SD_totalRow { position:sticky; top:34px; z-index:20; background:#f4f4f5; color:#18181b; }
  #SD_table tbody#SD_totalRow td { background:#f4f4f5; color:#18181b; border-color:#e4e4e7; box-shadow:0 4px 8px rgba(15,23,42,.05); }
  #SD_table tbody#SD_tbody tr:nth-child(even) td { background:#fbfcfd; }
  #SD_table tbody#SD_tbody tr:hover td { background:#f5f8fb !important; }
  #SD_table .sd-temporary-hidden { display:none !important; }
  #SD_table th.sd-col-kc, #SD_table td.sd-col-kc { left:0 !important; }
  #SD_table th.sd-col-nas, #SD_table td.sd-col-nas { left:40px !important; width:210px; min-width:210px; max-width:210px; box-shadow:none !important; }
  #SD_root.sd-hide-savings #SD_table .sd-savings-sensitive { display:none !important; }
  #SD_table .sd-installment-detail { display:block; margin-top:2px; color:#64748b; font-size:9px; font-weight:600; line-height:1.1; white-space:nowrap; }
  #SD_table .sd-savings-need { display:block; margin-top:2px; color:#64748b; font-size:9px; font-weight:700; line-height:1.1; white-space:nowrap; }
  #SD_table .sd-due-priority { display:block; width:max-content; margin:3px auto 0; padding:2px 5px; color:#9f1239; background:#fff1f2; border:1px solid #fecdd3; border-radius:5px; font-size:8px; font-weight:800; line-height:1.1; }
  #SD_table .sd-balance-status { display:flex; width:max-content; margin:3px 0 0 auto; padding:1px 5px; border:1px solid; border-radius:999px; font-size:9px; font-weight:750; line-height:1.25; white-space:nowrap; }
  #SD_table .sd-balance-status.is-sufficient { color:#166534; background:#f0fdf4; border-color:#bbf7d0; }
  #SD_table .sd-balance-status.is-insufficient { color:#9f1239; background:#fff1f2; border-color:#fecdd3; }
  .sd-pagination { display:flex; align-items:center; justify-content:space-between; gap:10px; min-height:42px; padding:5px 10px; color:#64748b; background:#fff; border-top:1px solid #e2e8f0; font-size:10px; font-weight:700; }
  .sd-pagination__actions { display:flex; align-items:center; gap:6px; color:#334155; }
  .sd-pagination__actions button { min-height:30px; padding:4px 9px; color:#475569; border:1px solid #dbe3ee; border-radius:7px; background:#fff; font:700 10px/1 inherit; cursor:pointer; }
  .sd-pagination__actions button:hover:not(:disabled) { border-color:#bfdbfe; background:#eff6ff; color:#1d4ed8; }
  .sd-pagination__actions button:focus-visible { outline:2px solid #64748b; outline-offset:2px; }
  .sd-pagination__actions button:disabled { opacity:.45; cursor:not-allowed; }
  /* Header, total, dan garis tabel mengikuti report NPL untuk menjaga pola lintas halaman. */
  #SD_table > thead th,
  #SD_table > thead th.sd-col-kc,
  #SD_table > thead th.sd-col-nas { background:#f4f4f5 !important; color:#52525b !important; border-right:1.5px solid #d4d4d8 !important; border-bottom:2px solid #d4d4d8 !important; box-shadow:0 1px 0 #e4e4e7; }
  #SD_table tbody#SD_totalRow { background:#f4f4f5 !important; color:#18181b !important; }
  #SD_table tbody#SD_totalRow td,
  #SD_table tbody#SD_totalRow td.sd-col-kc,
  #SD_table tbody#SD_totalRow td.sd-col-nas { background:#f4f4f5 !important; color:#18181b !important; border-color:#e4e4e7 !important; border-bottom:1px solid #e4e4e7 !important; box-shadow:0 4px 8px rgba(15,23,42,.05) !important; }
  #SD_table tbody#SD_tbody td { background:#fff; border-color:#e8eef5 !important; }
  #SD_table tbody#SD_tbody tr:nth-child(even) td { background:#fff; }
  #SD_table tbody#SD_tbody tr:hover td,
  #SD_table tbody#SD_tbody tr:hover td.sd-col-kc,
  #SD_table tbody#SD_tbody tr:hover td.sd-col-nas { background:#f8fbff !important; }
  #SD_table > thead > tr > th { z-index:30 !important; border-bottom:0 !important; box-shadow:inset 0 -2px 0 #d4d4d8 !important; }
  #SD_table > thead > tr > th.sd-col-kc,
  #SD_table > thead > tr > th.sd-col-nas { z-index:35 !important; }
  #SD_table > tbody#SD_totalRow { top:36px !important; z-index:20 !important; }
  #searchDebiturNavbarFilterPanel { width:min(640px, calc(100vw - 16px)) !important; max-width:640px !important; }
  #searchDebiturNavbarFilterPanel .dashboard-navbar-filter__head { display:none !important; }
  #searchDebiturNavbarFilterPanel .dashboard-navbar-filter__fields { grid-template-columns:repeat(2, minmax(0, 1fr)) !important; }
  #searchDebiturNavbarFilterPanel .dashboard-navbar-filter__actions { position:sticky; bottom:-16px; margin:2px -16px -16px; padding:12px 16px 16px; border-top:1px solid #e2e8f0; background:rgba(255,255,255,.98); }
  #searchDebiturNavbarFilterPanel .dashboard-navbar-filter__submit { display:inline-flex !important; min-width:130px; min-height:48px; padding:0 22px; border:1px solid #111827 !important; border-radius:11px; color:#fff !important; background:#111827 !important; box-shadow:none !important; font-size:13px; }
  #searchDebiturNavbarFilterPanel .dashboard-navbar-filter__submit:hover { color:#fff !important; background:#020617 !important; }
  :root[data-monbis-theme="dark"] #searchDebiturNavbarFilterPanel .dashboard-navbar-filter__actions { border-color:#334155; background:rgba(15,23,42,.98); }
  :root[data-monbis-theme="dark"] #searchDebiturNavbarFilterPanel .dashboard-navbar-filter__submit { color:#111827 !important; background:#e2e8f0 !important; border-color:#e2e8f0 !important; }
  :root[data-monbis-theme="dark"] #searchDebiturNavbarFilterPanel .dashboard-navbar-filter__submit:hover { color:#020617 !important; background:#fff !important; }
  body > #searchDebiturNavbarFilterPanel { position:fixed !important; right:auto !important; z-index:9990; box-sizing:border-box; max-height:calc(100vh - 16px); max-height:calc(100dvh - 16px); overflow-y:auto; overscroll-behavior:contain; }
  #searchDebiturNavbarFilterPanel .dashboard-navbar-filter__field label { color:#64748b; }
  #searchDebiturNavbarFilterPanel .dashboard-navbar-filter__field select.inp { min-width:0; width:100%; }
  #searchDebiturNavbarFilterPanel .ts-control { min-height:38px; border-color:#dbe3ee; background:#f8fafc; color:#1e3a5f; }
  #searchDebiturNavbarFilterPanel .ts-control input { color:inherit; }
  #searchDebiturNavbarFilterPanel .ts-dropdown { color:#1e293b; background:#fff; }
  #searchDebiturNavbarFilterPanel #SD_filterAOField { min-width:0; position:relative; }
  #searchDebiturNavbarFilterPanel #SD_filterAOField .ts-wrapper { width:100%; min-width:0; }
  #searchDebiturNavbarFilterPanel #SD_filterAOField .ts-control { width:100%; min-width:0; height:38px; padding:0 28px 0 10px; }
  #searchDebiturNavbarFilterPanel #SD_filterAOField .ts-control input { min-width:0; }
  #searchDebiturNavbarFilterPanel #SD_filterAOField .ts-dropdown { width:100% !important; max-width:100%; max-height:230px; overflow:hidden; z-index:10020 !important; }
  #searchDebiturNavbarFilterPanel #SD_filterAOField .ts-dropdown-content { max-height:228px !important; overflow-x:hidden; overflow-y:auto !important; overscroll-behavior:contain; scrollbar-width:thin; -webkit-overflow-scrolling:touch; }
  #searchDebiturNavbarFilterPanel #SD_filterAOField .ts-dropdown .option { min-height:34px; padding:8px 10px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; cursor:pointer; }
  #searchDebiturNavbarFilterPanel #SD_filterAOField .ts-dropdown .option.active { color:#1e3a8a; background:#eff6ff; }
  @media (max-width:767px) {
    #searchDebiturNavbarFilterPanel { width:calc(100vw - 16px) !important; max-width:640px !important; }
  }
  :root[data-monbis-theme="dark"] #SD_root .sd-toolbar-title { color:#e2e8f0; }
  :root[data-monbis-theme="dark"] #SD_root .sd-toolbar-subtitle { color:#94a3b8; }
  :root[data-monbis-theme="dark"] #SD_root .sd-search-toggle,
  :root[data-monbis-theme="dark"] #SD_root .sd-search-close,
  :root[data-monbis-theme="dark"] #SD_root .sd-filter-toggle,
  :root[data-monbis-theme="dark"] .sd-pagination__actions button { color:#cbd5e1; border-color:#475569; background:#0f172a; }
  :root[data-monbis-theme="dark"] #SD_root .sd-search-toggle:hover,
  :root[data-monbis-theme="dark"] #SD_root .sd-search-close:hover,
  :root[data-monbis-theme="dark"] #SD_root .sd-filter-toggle:hover,
  :root[data-monbis-theme="dark"] #SD_root .sd-filter-toggle.is-active { color:#bfdbfe; border-color:#60a5fa; background:#172554; }
  :root[data-monbis-theme="dark"] #SD_table th,
  :root[data-monbis-theme="dark"] #SD_table tbody#SD_totalRow td { background:#1f2937; color:#e2e8f0; border-color:#334155; }
  :root[data-monbis-theme="dark"] #SD_table > thead th,
  :root[data-monbis-theme="dark"] #SD_table > thead th.sd-col-kc,
  :root[data-monbis-theme="dark"] #SD_table > thead th.sd-col-nas { background:#1f2937 !important; color:#e2e8f0 !important; border-right-color:#475569 !important; border-bottom-color:#475569 !important; box-shadow:0 1px 0 #475569; }
  :root[data-monbis-theme="dark"] #SD_table tbody#SD_totalRow { background:#1b2638 !important; color:#f4f4f5 !important; }
  :root[data-monbis-theme="dark"] #SD_table tbody#SD_totalRow td,
  :root[data-monbis-theme="dark"] #SD_table tbody#SD_totalRow td.sd-col-kc,
  :root[data-monbis-theme="dark"] #SD_table tbody#SD_totalRow td.sd-col-nas { background:#1b2638 !important; color:#f4f4f5 !important; border-color:#334155 !important; border-top:1px solid #334155 !important; border-bottom:1px solid #475569 !important; box-shadow:0 4px 8px rgba(0,0,0,.18) !important; }
  :root[data-monbis-theme="dark"] #SD_table tbody#SD_tbody td { color:#cbd5e1 !important; background:#111827 !important; border-color:#243044 !important; }
  :root[data-monbis-theme="dark"] #SD_table tbody#SD_tbody tr:nth-child(even) td { background:#111827 !important; }
  :root[data-monbis-theme="dark"] #SD_table tbody#SD_tbody tr:hover td,
  :root[data-monbis-theme="dark"] #SD_table tbody#SD_tbody tr:hover td.sd-col-kc,
  :root[data-monbis-theme="dark"] #SD_table tbody#SD_tbody tr:hover td.sd-col-nas { background:#172033 !important; }
  :root[data-monbis-theme="dark"] #SD_table > thead > tr > th { box-shadow:inset 0 -2px 0 #475569 !important; }
  :root[data-monbis-theme="dark"] #SD_table .sd-status-neutral { color:#e2e8f0 !important; background:#334155 !important; border-color:#475569 !important; }
  :root[data-monbis-theme="dark"] #SD_table .sd-status-success { color:#bbf7d0 !important; background:#14532d !important; border-color:#166534 !important; }
  :root[data-monbis-theme="dark"] #SD_table .sd-status-info { color:#bfdbfe !important; background:#1e3a8a !important; border-color:#1d4ed8 !important; }
  :root[data-monbis-theme="dark"] #SD_table .sd-status-warning { color:#fde68a !important; background:#78350f !important; border-color:#b45309 !important; }
  :root[data-monbis-theme="dark"] #SD_table .sd-status-danger { color:#fecdd3 !important; background:#881337 !important; border-color:#9f1239 !important; }
  :root[data-monbis-theme="dark"] #SD_table .sd-status-teal { color:#99f6e4 !important; background:#134e4a !important; border-color:#0f766e !important; }
  :root[data-monbis-theme="dark"] #SD_table .sd-status-indigo { color:#c7d2fe !important; background:#312e81 !important; border-color:#4338ca !important; }
  :root[data-monbis-theme="dark"] #SD_table .sd-status-orange { color:#fed7aa !important; background:#7c2d12 !important; border-color:#c2410c !important; }
   :root[data-monbis-theme="dark"] #SD_table .sd-installment-detail,
   :root[data-monbis-theme="dark"] #SD_table .sd-savings-need { color:#94a3b8; }
  :root[data-monbis-theme="dark"] #SD_table .sd-cell-detail { color:#94a3b8; }
  :root[data-monbis-theme="dark"] #SD_table .sd-due-priority { color:#fecdd3; background:#881337; border-color:#9f1239; }
  :root[data-monbis-theme="dark"] #searchDebiturNavbarFilterPanel .dashboard-navbar-filter__field label { color:#94a3b8; }
  :root[data-monbis-theme="dark"] #searchDebiturNavbarFilterPanel .ts-control { border-color:#475569; background:#111827; color:#e2e8f0; }
  :root[data-monbis-theme="dark"] #searchDebiturNavbarFilterPanel .ts-control.focus { border-color:#60a5fa; background:#0f172a; }
  :root[data-monbis-theme="dark"] #searchDebiturNavbarFilterPanel .ts-dropdown { border-color:#475569; color:#e2e8f0; background:#111827; }
  :root[data-monbis-theme="dark"] #searchDebiturNavbarFilterPanel .ts-dropdown .option { color:#e2e8f0; }
  :root[data-monbis-theme="dark"] #searchDebiturNavbarFilterPanel .ts-dropdown .active { color:#f8fafc; background:#1e3a5f; }
  :root[data-monbis-theme="dark"] #searchDebiturNavbarFilterPanel #SD_filterAOField .ts-dropdown .option.active { color:#f8fafc; background:#1e3a5f; }
  :root[data-monbis-theme="dark"] #SD_modalKomitmen > div { color:#e2e8f0; background:#111827; border:1px solid #334155; }
  :root[data-monbis-theme="dark"] #SD_modalKomitmen > div > div { border-color:#334155; }
  :root[data-monbis-theme="dark"] #SD_modalKomitmen .bg-white { color:#e2e8f0; background:#111827; }
  :root[data-monbis-theme="dark"] #SD_modalKomitmen .inp { color:#e2e8f0; border-color:#475569; background:#0f172a; }
  :root[data-monbis-theme="dark"] #SD_modalKomitmen .text-slate-600,
  :root[data-monbis-theme="dark"] #SD_modalKomitmen .text-slate-700 { color:#cbd5e1; }
  :root[data-monbis-theme="dark"] #SD_modalKomitmen .text-slate-400 { color:#94a3b8; }
  :root[data-monbis-theme="dark"] #SD_table .sd-balance-status.is-sufficient { color:#bbf7d0; background:#14532d; border-color:#166534; }
  :root[data-monbis-theme="dark"] #SD_table .sd-balance-status.is-insufficient { color:#fecdd3; background:#881337; border-color:#9f1239; }
  :root[data-monbis-theme="dark"] .sd-pagination { color:#94a3b8; background:#111827; border-color:#334155; }
  :root[data-monbis-theme="dark"] .sd-pagination__actions { color:#cbd5e1; }
  @media (max-width:767px) {
    #SD_root .mb-report-toolbar { align-items:stretch; flex-direction:column; padding:7px; }
    #SD_root .mb-report-toolbar__title { font-size:11px; }
    #SD_root .mb-report-toolbar__tools { width:100%; }
    #SD_root .mb-report-toolbar__tools.has-search-open { grid-template-columns:minmax(0,1fr) 34px; gap:2px; align-items:center; }
    #SD_root .mb-report-card--grow { height:calc(100dvh - 154px); min-height:320px; overflow:hidden; }
    #SD_root .mb-table-region { min-height:0; height:100%; overflow:hidden; }
    #SD_root .mb-table-wrap { min-height:0; height:auto; overflow:auto; }
    #SD_table { min-width:1120px; }
    #SD_table th, #SD_table td { padding:5px 6px; font-size:9px; }
    #SD_table .sd-col-kc { display:none !important; }
    #SD_table th.sd-col-nas, #SD_table td.sd-col-nas { left:0 !important; width:145px; min-width:145px; max-width:145px; white-space:normal; }
    #SD_table .sd-debtor-name, #SD_table .sd-debtor-account { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    #SD_table .sd-debtor-account { margin-top:2px; color:#64748b; font-size:8px; font-weight:700; }
    .sd-pagination { align-items:flex-start; flex-direction:column; padding:7px 9px; }
    .sd-pagination__actions { width:100%; justify-content:flex-end; }
  }
</style>

<script>
  const nf = new Intl.NumberFormat('id-ID', {
      minimumFractionDigits: 0,
      maximumFractionDigits: 0
  });
  const SD_CAN_EXPORT = false;
  let SD_currentPage = 1;
  const SD_limit = 25;
  let SD_totalPage = 1;
  const SD_pageCache = new Map();
  let SD_pageCacheFilterKey = '';
  const SD_PAGE_CACHE_TTL = 60000;
  
  let tsKankas, tsAOFilter, tsKecamatan, tsKelurahan, tsModalAO, tsKolek;
  let isUpdatingDependent = false; 
  let SD_dependentFilterRequestId = 0;
  let searchTimeout = null;
  let SD_requestController = null;
  let SD_canViewSavings = false;

  const cut = (s, n) => { s = String(s || ''); return s.length <= n ? s : (s.slice(0, n).trimEnd() + '…'); };
  const cutWords = (s, n) => {
      const words = String(s || '').trim().split(/\s+/).filter(Boolean);
      return words.length > n ? `${words.slice(0, n).join(' ')}…` : words.join(' ');
  };

  // FUNGSI KONVERSI TANGGAL KE LOKAL
  function getLocalDateString(dateObj) {
      const year = dateObj.getFullYear();
      const month = String(dateObj.getMonth() + 1).padStart(2, '0');
      const day = String(dateObj.getDate()).padStart(2, '0');
      return `${year}-${month}-${day}`;
  }

  function SD_mountNavbarFilter() {
      const target = document.getElementById('searchDebiturNavbarFilterFields');
      const source = document.getElementById('SD_panelFilter');
      if (!target || !source || source.dataset.mounted === '1') return;

      const grid = source.firstElementChild;
      if (!grid) return;

      const closing = document.getElementById('SD_closing_date')?.closest('.flex.flex-col');
      const harian = document.getElementById('SD_harian_date')?.closest('.flex.flex-col');
      [closing, harian].filter(Boolean).reverse().forEach(field => {
          field.classList.add('dashboard-navbar-filter__field');
          target.prepend(field);
      });

      Array.from(grid.children).forEach(field => {
          field.classList.add('dashboard-navbar-filter__field');
          target.appendChild(field);
      });

      source.dataset.mounted = '1';
      source.remove();
  }

  function SD_bindNavbarFilter() {
      const panel = document.getElementById('searchDebiturNavbarFilterPanel');
      const toggle = document.getElementById('searchDebiturNavbarFilterToggle');
      const close = document.getElementById('searchDebiturNavbarFilterClose');
      const apply = document.getElementById('searchDebiturNavbarFilterApply');
      if (!panel || !toggle || panel.dataset.bound === '1') return;
      panel.setAttribute('role', 'dialog');
      panel.setAttribute('aria-label', 'Filter Search Debitur Kredit');
      toggle.setAttribute('aria-controls', panel.id);

      const positionPanel = () => {
          if (panel.classList.contains('hidden')) return;
          const margin = 8;
          const viewportWidth = document.documentElement.clientWidth || window.innerWidth;
          const viewportHeight = window.innerHeight;
          const anchor = toggle.getBoundingClientRect();
          const panelRect = panel.getBoundingClientRect();
          const panelWidth = panelRect.width;
          const panelHeight = panelRect.height;
          const left = Math.min(Math.max(margin, anchor.right - panelWidth), Math.max(margin, viewportWidth - panelWidth - margin));
          const below = anchor.bottom + 8;
          const top = below + panelHeight <= viewportHeight - margin
              ? below
              : Math.max(margin, anchor.top - panelHeight - 8);
          panel.style.left = `${left}px`;
          panel.style.top = `${Math.min(top, Math.max(margin, viewportHeight - panelHeight - margin))}px`;
      };

      const setOpen = (open, restoreFocus = false) => {
          panel.classList.toggle('hidden', !open);
          panel.classList.toggle('flex', open);
          toggle.classList.toggle('is-active', open);
          toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
          toggle.setAttribute('aria-label', open ? 'Tutup filter Search Debitur Kredit' : 'Buka filter Search Debitur Kredit');
          toggle.title = open ? 'Tutup filter' : 'Filter';
          if (open) {
              positionPanel();
              panel.querySelector('#SD_closing_date, input:not([type="hidden"]), select, button')?.focus({ preventScroll: true });
          } else if (restoreFocus) {
              toggle.focus({ preventScroll: true });
          }
      };
      toggle.addEventListener('click', event => {
          event.stopPropagation();
          setOpen(panel.classList.contains('hidden'));
      });
      close?.addEventListener('click', () => setOpen(false, true));
      apply?.addEventListener('click', () => {
          clearTimeout(searchTimeout);
          fetchDataSD(1, true);
          setOpen(false, true);
      });
      document.addEventListener('click', event => {
          if (!panel.contains(event.target) && !toggle.contains(event.target)) setOpen(false);
      });
      document.addEventListener('keydown', event => {
          if (event.key === 'Escape' && !panel.classList.contains('hidden')) {
              event.preventDefault();
              setOpen(false, true);
          }
      });
      window.addEventListener('resize', positionPanel, { passive: true });
      window.addEventListener('scroll', positionPanel, { passive: true, capture: true });
      panel.dataset.bound = '1';
  }

  function SD_prepareToolbar() {
      const header = document.getElementById('SD_header');
      const title = document.getElementById('SD_tableTitle');
      const titleText = header?.querySelector('.mb-page-header__title');
      const toolbar = title?.closest('.mb-report-toolbar');
      const tools = toolbar?.querySelector('.mb-report-toolbar__tools');
      let filterToggle = document.getElementById('searchDebiturNavbarFilterToggle');
      let filterPanel = document.getElementById('searchDebiturNavbarFilterPanel');

      if (tools && !filterToggle) {
          filterToggle = document.createElement('button');
          filterToggle.type = 'button';
          filterToggle.id = 'searchDebiturNavbarFilterToggle';
          filterToggle.className = 'dashboard-navbar-filter-toggle sd-filter-toggle';
          filterToggle.setAttribute('aria-label', 'Buka filter Search Debitur Kredit');
          filterToggle.setAttribute('aria-expanded', 'false');
          filterToggle.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 4h-7M10 4H3M21 12h-9M8 12H3M21 20h-5M12 20H3"/><path d="M14 2v4M8 10v4M16 18v4"/></svg>';
      }
      if (tools && !filterPanel) {
          filterPanel = document.createElement('div');
          filterPanel.id = 'searchDebiturNavbarFilterPanel';
          filterPanel.className = 'dashboard-navbar-filter hidden flex-col';
          filterPanel.setAttribute('aria-label', 'Filter Search Debitur Kredit');
          filterPanel.innerHTML = '<div class="dashboard-navbar-filter__head"><div><span class="dashboard-navbar-filter__eyebrow">Filter</span><strong class="dashboard-navbar-filter__title">Atur filter Search Debitur</strong></div><button type="button" id="searchDebiturNavbarFilterClose" class="dashboard-navbar-filter__close" aria-label="Tutup filter" title="Tutup filter"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 6l12 12M18 6L6 18"/></svg></button></div><div class="dashboard-navbar-filter__fields" id="searchDebiturNavbarFilterFields"></div><div class="dashboard-navbar-filter__actions"><button type="button" id="searchDebiturNavbarFilterApply" class="dashboard-navbar-filter__submit">Terapkan</button></div>';
      }

      if (tools && filterToggle) {
          filterToggle.classList.add('sd-filter-toggle');
          filterToggle.setAttribute('aria-label', 'Buka filter Search Debitur Kredit');
          filterToggle.setAttribute('title', 'Filter');
          filterToggle.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 4h-7M10 4H3M21 12h-9M8 12H3M21 20h-5M12 20H3"/><path d="M14 2v4M8 10v4M16 18v4"/></svg>';
          if (filterToggle.parentElement !== tools) tools.append(filterToggle);
          filterToggle.hidden = false;
      }
      if (filterPanel && filterPanel.parentElement !== document.body) document.body.append(filterPanel);
      if (filterPanel) {
          SD_mountNavbarFilter();
          const filterTitle = filterPanel.querySelector('.dashboard-navbar-filter__title');
          if (filterTitle) filterTitle.textContent = 'Atur filter Search Debitur';
          let actions = filterPanel.querySelector('.dashboard-navbar-filter__actions');
          if (!actions) {
              actions = document.createElement('div');
              actions.className = 'dashboard-navbar-filter__actions';
              filterPanel.appendChild(actions);
          }
          if (!actions.querySelector('#searchDebiturNavbarFilterApply')) {
              const apply = document.createElement('button');
              apply.type = 'button';
              apply.id = 'searchDebiturNavbarFilterApply';
              apply.className = 'dashboard-navbar-filter__submit';
              apply.textContent = 'Terapkan';
              actions.appendChild(apply);
          }
      }

      if (titleText && title) {
          titleText.id = 'SD_pageTitle';
          titleText.className = 'sd-toolbar-title';
          titleText.textContent = title.textContent.trim();
          const subtitle = header.querySelector('.mb-page-header__subtitle');
          if (subtitle) {
              subtitle.className = 'sd-toolbar-subtitle';
              title.replaceChildren(titleText, subtitle);
          } else {
              title.replaceChildren(titleText);
          }
      }

      if (!tools) {
          header?.remove();
          return;
      }

      const searchInput = document.getElementById('SD_search');
      const searchLabel = searchInput?.closest('.mb-search');
      if (!searchInput || !searchLabel || tools.querySelector('.sd-search-control')) {
          header?.remove();
          return;
      }
      const searchControl = document.createElement('div');
      searchControl.className = 'sd-search-control';
      const searchToggle = document.createElement('button');
      searchToggle.type = 'button';
      searchToggle.className = 'sd-search-toggle';
      searchToggle.setAttribute('aria-controls', 'SD_search');
      searchToggle.setAttribute('aria-label', 'Buka pencarian');
      searchToggle.setAttribute('aria-expanded', 'false');
      searchToggle.title = 'Buka pencarian';
      searchToggle.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.2 4.2"/></svg>';
      const searchClose = document.createElement('button');
      searchClose.type = 'button';
      searchClose.className = 'sd-search-close';
      searchClose.setAttribute('aria-label', 'Tutup pencarian');
      searchClose.title = 'Tutup pencarian';
      searchClose.hidden = true;
      searchClose.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>';
      searchLabel.hidden = true;
      searchInput.setAttribute('aria-label', searchInput.placeholder || 'Cari nama atau rekening');
      searchControl.append(searchToggle, searchLabel, searchClose);
      tools.insertBefore(searchControl, tools.firstChild);

      const setSearchOpen = open => {
          searchControl.classList.toggle('is-open', open);
          tools.classList.toggle('has-search-open', open);
          searchLabel.hidden = !open;
          searchClose.hidden = !open;
          searchToggle.hidden = open;
          searchToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
          if (open) searchInput.focus();
          else {
              searchInput.value = '';
              fetchDataSD(1, true);
              searchToggle.focus();
          }
      };
      searchToggle.addEventListener('click', () => setSearchOpen(true));
      searchClose.addEventListener('click', () => setSearchOpen(false));
      searchInput.addEventListener('keydown', event => {
          if (event.key === 'Escape') {
              event.preventDefault();
              setSearchOpen(false);
          }
      });
      header?.remove();
  }

  window.addEventListener('DOMContentLoaded', async () => {
      SD_mountNavbarFilter();
      SD_prepareToolbar();
      SD_bindNavbarFilter();
      // SET DEFAULT TANGGAL HARIAN & CLOSING (MENGGUNAKAN LOCAL TIME)
      const tglSkrg = new Date();
      const akhirBulanLalu = new Date(tglSkrg.getFullYear(), tglSkrg.getMonth(), 0);
      
      document.getElementById('SD_tbody').innerHTML = '<tr><td colspan="28" class="px-4 py-12 text-center text-slate-400 font-medium">Mencari data debitur...</td></tr>';
      document.getElementById('SD_harian_date').value = getLocalDateString(tglSkrg);
      document.getElementById('SD_closing_date').value = getLocalDateString(akhirBulanLalu);

      tsKankas = new TomSelect('#SD_optKankas', { create: false, placeholder: "Cari kankas...", searchField: ['text'], sortField: {field: "text", direction: "asc"} });
      tsAOFilter = new TomSelect('#SD_optAOFilter', { create: false, placeholder: "Cari AO...", searchField: ['text'], sortField: {field: "text", direction: "asc"} });
      tsKecamatan = new TomSelect('#SD_optKecamatan', { create: false, placeholder: "Semua Kecamatan", sortField: {field: "text", direction: "asc"} });
      tsKelurahan = new TomSelect('#SD_optKelurahan', { create: false, placeholder: "Semua Kelurahan", sortField: {field: "text", direction: "asc"} });
      tsKolek = new TomSelect('#SD_optKolek', { plugins: ['remove_button'], placeholder: "Semua Kolek..." });
      
      tsModalAO = new TomSelect('#inp_ao', { 
          create: function(input) { return { value: input, text: input + ' (Ketik Manual)' }; },
          createFilter: function(input) {
              const user = (window.getUser && window.getUser()) || JSON.parse(localStorage.getItem('app_user')) || {};
              const jabatan = String(user.jabatan || '').toLowerCase();
              const isDev = user.kode_kantor === '000';
              const isKacab = jabatan.includes('kepala cabang') || jabatan.includes('pemimpin cabang');
              const isKabidKredit = jabatan.includes('kepala bidang kredit') || jabatan.includes('kabid kredit');
              const isKabidRemedial = jabatan.includes('kepala bidang remedial') || jabatan.includes('kabid remedial');
              const isKabidPemasaran = jabatan.includes('kepala bidang pemasaran') || jabatan.includes('kabid pemasaran');
              return isKacab || isKabidPemasaran || isKabidKredit || isKabidRemedial || isDev;
          },
          placeholder: "Pilih / Ketik Nama AO..." 
      });

      const kantorReady = populateKantorSD();
      const user = (window.getUser && window.getUser()) || JSON.parse(localStorage.getItem('app_user')) || {};
      const uKode = String(user?.kode || user?.kode_kantor || '').padStart(3,'0');
      
      const optKantor = document.getElementById('SD_optKantor');
      if (uKode !== '000' && uKode !== '00') {
          await kantorReady;
          optKantor.value = uKode; optKantor.disabled = true;
          optKantor.classList.add('bg-slate-100', 'cursor-not-allowed', 'text-slate-400');
      }
      
      attachAutoSearchEvents();
      SD_syncNominalBasisUI();
      fetchDataSD(1, true);
      void loadFiltersKankasKecKel(optKantor.value);
  });

  function triggerAutoSearch() {
      if(isUpdatingDependent) return;
      clearTimeout(searchTimeout);
      searchTimeout = setTimeout(() => { fetchDataSD(1, true); }, 400);
  }

  function attachAutoSearchEvents() {
      document.getElementById('SD_search').addEventListener('input', triggerAutoSearch);
      document.getElementById('SD_totung').addEventListener('input', triggerAutoSearch);
      document.getElementById('SD_optStatusJT').addEventListener('change', triggerAutoSearch);
      document.getElementById('SD_optMingguTagih').addEventListener('change', triggerAutoSearch);
      document.getElementById('SD_nominal_field').addEventListener('change', () => {
          SD_syncNominalBasisUI();
          triggerAutoSearch();
      });
      document.getElementById('SD_harian_date').addEventListener('change', triggerAutoSearch);
      document.getElementById('SD_closing_date').addEventListener('change', triggerAutoSearch);
      
      document.getElementById('SD_optKantor').addEventListener('change', async (e) => {
          await loadFiltersKankasKecKel(e.target.value);
          triggerAutoSearch();
      });

      tsKankas.on('change', () => triggerAutoSearch());
      tsAOFilter.on('change', () => triggerAutoSearch());
      tsKolek.on('change', () => triggerAutoSearch());
      
      tsKecamatan.on('change', async (val) => {
          if (isUpdatingDependent) return;
          const requestId = SD_dependentFilterRequestId;
          isUpdatingDependent = true;
          await loadKelurahan(document.getElementById('SD_optKantor').value, val, requestId);
          if (requestId !== SD_dependentFilterRequestId) return;
          isUpdatingDependent = false;
          triggerAutoSearch();
      });

      tsKelurahan.on('change', () => { if(!isUpdatingDependent) triggerAutoSearch(); });

      // SHOW/HIDE JANJI BAYAR DIBUKA UNTUK L & DP ATAU JIKA PILIH PTP
      document.getElementById('inp_tindakan').addEventListener('change', function(e) {
          const kolek = document.getElementById('inp_kolek').value;
          const wrapJanji = document.getElementById('wrap_janji_bayar');
          if(e.target.value === 'PTP' || kolek === 'DP' || kolek === 'L') {
              wrapJanji.classList.remove('hidden'); wrapJanji.classList.add('flex');
          } else {
              wrapJanji.classList.add('hidden'); wrapJanji.classList.remove('flex');
          }
      });

      // SHOW/HIDE PLAFON BARU JIKA PILIH MIGRASI/TOP_UP
      document.getElementById('inp_jt_tindakan').addEventListener('change', function(e) {
          const wrapPB = document.getElementById('wrap_plafon_baru');
          if(e.target.value === 'MIGRASI' || e.target.value === 'TOP_UP') {
              wrapPB.classList.remove('hidden'); wrapPB.classList.add('flex');
          } else {
              wrapPB.classList.add('hidden'); wrapPB.classList.remove('flex');
          }
      });

      // CHECKBOX PIPELINE AKHIR BULAN
      document.getElementById('chk_pipeline_akhir').addEventListener('change', function(e) {
          const wrapPA = document.getElementById('wrap_pipeline_akhir');
          if(e.target.checked) {
              wrapPA.classList.remove('hidden'); wrapPA.classList.add('grid');
          } else {
              wrapPA.classList.add('hidden'); wrapPA.classList.remove('grid');
          }
      });
  }

  function SD_syncNominalBasisUI() {
      const basis = document.getElementById('SD_nominal_field')?.value === 'saldo_bank' ? 'saldo_bank' : 'baki_debet';
      const header = document.getElementById('SD_header_nominal');
      if (header) header.textContent = basis === 'saldo_bank' ? 'Saldo Bank / M-1' : 'Baki Debet / M-1';
  }

  async function populateKantorSD() {
      try {
          const res = await fetch('./api/kode/', {method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({type:'kode_kantor'})});
          const json = await res.json();
          let html = `<option value="">Semua Kantor</option>`;
          (json.data || []).filter(x => x.kode_kantor !== '000').forEach(it => { html += `<option value="${it.kode_kantor}">${it.kode_kantor} — ${it.nama_kantor}</option>`; });
          document.getElementById('SD_optKantor').innerHTML = html;
      } catch(e) {}
  }

  async function loadAoKreditFilter(kodeKantor, requestId = SD_dependentFilterRequestId) {
      if (!tsAOFilter || requestId !== SD_dependentFilterRequestId) return;
      const previous = tsAOFilter.getValue();
      tsAOFilter.clear();
      tsAOFilter.clearOptions();
      tsAOFilter.addOption({ value: '', text: 'Semua AO' });
      tsAOFilter.disable();
      if (!kodeKantor) return;
      try {
          const res = await fetch('./api/kode/', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ type: 'kode_ao_kredit', kode_kantor: kodeKantor || '' })
          });
          const json = await res.json();
          if (requestId !== SD_dependentFilterRequestId) return;
          const seen = new Set();
          (json.data || []).forEach(item => {
              const office = String(item.kode_kantor || '').trim().padStart(3, '0');
              const code = String(item.kode_group2 || '').trim();
              const employeeId = String(item.id_peg || '').trim();
              const name = String(item.nama_ao || '').trim();
              if (!office || (!code && !employeeId) || !name) return;
              const value = JSON.stringify([office, code, employeeId]);
              if (seen.has(value)) return;
              seen.add(value);
              const label = `${name} (${code || employeeId})`;
              tsAOFilter.addOption({ value, text: label });
          });
          const hasPrevious = previous && tsAOFilter.options[previous];
          tsAOFilter.setValue(hasPrevious ? previous : '', true);
          tsAOFilter.enable();
      } catch (error) {
          if (requestId !== SD_dependentFilterRequestId) return;
          tsAOFilter.addOption({ value: '__unavailable__', text: 'Daftar AO tidak tersedia' });
          tsAOFilter.setValue('__unavailable__', true);
      }
  }

  async function loadKankasFilter(kodeKantor, requestId) {
      try {
          const res = await fetch('./api/kode/', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ type: 'kode_kankas', kode_kantor: kodeKantor })
          });
          const json = await res.json();
          if (requestId !== SD_dependentFilterRequestId) return;
          tsKankas.clear();
          tsKankas.clearOptions();
          tsKankas.addOption({ value: '', text: 'Semua Kankas' });
          (json.data || []).forEach(item => tsKankas.addOption({
              value: item.kode_group1,
              text: `${item.kode_group1} - ${item.deskripsi_group1 || item.nama_kankas}`
          }));
          tsKankas.setValue('', true);
          tsKankas.enable();
      } catch (error) {
          if (requestId !== SD_dependentFilterRequestId) return;
          tsKankas.clear();
          tsKankas.clearOptions();
          tsKankas.addOption({ value: '', text: 'Daftar kankas tidak tersedia' });
          tsKankas.setValue('', true);
          tsKankas.disable();
      }
  }

  async function loadFiltersKankasKecKel(kodeKantor) {
      const requestId = ++SD_dependentFilterRequestId;
      isUpdatingDependent = true;
      const hasBranch = Boolean(kodeKantor);
      document.getElementById('SD_filterKankasField')?.classList.toggle('hidden', !hasBranch);
      document.getElementById('SD_filterAOField')?.classList.toggle('hidden', !hasBranch);
      try {
          if (!hasBranch) {
              tsKankas.clear(); tsKankas.clearOptions(); tsKankas.addOption({value: "", text: "Semua Kankas"});
              tsKankas.setValue(""); tsKankas.disable();
          } else {
              tsKankas.enable();
          }
          await Promise.all([
              hasBranch ? loadKankasFilter(kodeKantor, requestId) : Promise.resolve(),
              loadKecamatan(kodeKantor, requestId),
              loadKelurahan(kodeKantor, "", requestId),
              loadAoKreditFilter(kodeKantor, requestId)
          ]);
      } finally {
          if (requestId === SD_dependentFilterRequestId) isUpdatingDependent = false;
      }
  }

  async function loadKecamatan(kodeKantor, requestId = SD_dependentFilterRequestId) {
      try {
          const res = await fetch('./api/kode/', {method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({type:'kecamatan', kode_kantor: kodeKantor})});
          const json = await res.json();
          if (requestId !== SD_dependentFilterRequestId) return;
          const currentVal = tsKecamatan.getValue(); 
          tsKecamatan.clear(); tsKecamatan.clearOptions(); tsKecamatan.addOption({value: "", text: "Semua Kecamatan"});
          (json.data || []).forEach(it => tsKecamatan.addOption({value: it.deskripsi_kode_kecamatan, text: it.deskripsi_kode_kecamatan}));
          if(currentVal) tsKecamatan.setValue(currentVal, true); 
      } catch(e) {}
  }

  async function loadKelurahan(kodeKantor, kecamatan, requestId = SD_dependentFilterRequestId) {
      try {
          const res = await fetch('./api/kode/', {method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({type:'kelurahan', kode_kantor: kodeKantor, kecamatan: kecamatan})});
          const json = await res.json();
          if (requestId !== SD_dependentFilterRequestId) return;
          const currentVal = tsKelurahan.getValue(); 
          tsKelurahan.clear(); tsKelurahan.clearOptions(); tsKelurahan.addOption({value: "", text: "Semua Kelurahan"});
          (json.data || []).forEach(it => tsKelurahan.addOption({value: it.deskripsi_kode_kelurahan, text: it.deskripsi_kode_kelurahan}));
          if(currentVal) tsKelurahan.setValue(currentVal, true);
      } catch(e) {}
  }

  async function fetchDataSD(pageTarget, forceRefresh = false) {
      SD_currentPage = pageTarget;
      SD_canViewSavings = false;
      document.getElementById('SD_root')?.classList.add('sd-hide-savings');
      document.querySelectorAll('#SD_totalRow .sd-savings-sensitive, #SD_tbody .sd-savings-sensitive').forEach(cell => cell.replaceChildren());

      const user = (window.getUser && window.getUser()) || JSON.parse(localStorage.getItem('app_user')) || {};
      const uKodeLogin = String(user?.kode || user?.kode_kantor || '000').padStart(3,'0');

      const payload = {
          type: "cari debitur", user_kode: uKodeLogin,
          kode_kantor: document.getElementById('SD_optKantor').value,
          kolek: tsKolek.getValue().join(','), 
          status_jt: document.getElementById('SD_optStatusJT').value,
          search: document.getElementById('SD_search').value.trim(),
          totung: document.getElementById('SD_totung').value,
          hitung_berdasarkan: document.getElementById('SD_nominal_field').value,
          harian_date: document.getElementById('SD_harian_date').value,
          closing_date: document.getElementById('SD_closing_date').value,
          ...SD_getAoFilterPayload(),
          jt_week: document.getElementById('SD_optMingguTagih').value,
          kode_group1: tsKankas.getValue(), kecamatan: tsKecamatan.getValue(), kelurahan: tsKelurahan.getValue(),
          page: pageTarget, limit: SD_limit, include_hidden_details: false,
          include_summary: pageTarget === 1
      };

      const filterPayload = { ...payload };
      delete filterPayload.page;
      delete filterPayload.include_summary;
      const filterKey = JSON.stringify(filterPayload);
      if (filterKey !== SD_pageCacheFilterKey || forceRefresh) {
          SD_pageCache.clear();
          SD_pageCacheFilterKey = filterKey;
      }

      // Hentikan request sebelumnya sebelum mengambil halaman dari cache juga.
      SD_requestController?.abort();
      SD_requestController = null;

      const cachedPage = SD_pageCache.get(pageTarget);
      if (cachedPage && Date.now() - cachedPage.savedAt < SD_PAGE_CACHE_TTL) {
          SD_applyPageDataSD(cachedPage.data);
          return;
      }
      if (cachedPage) SD_pageCache.delete(pageTarget);

      // Request terakhir saja yang boleh mengisi tabel.
      const requestController = new AbortController();
      SD_requestController = requestController;

      try {
          const res = await fetch('./api/flow_par/', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload), signal: requestController.signal });
          const json = await res.json();
          if (SD_requestController !== requestController) return;
          if (json.status === 200 && json.data) {
              SD_pageCache.set(pageTarget, { data: json.data, savedAt: Date.now() });
              while (SD_pageCache.size > 10) SD_pageCache.delete(SD_pageCache.keys().next().value);
              SD_applyPageDataSD(json.data);
          } else { throw new Error(json.message); }
      } catch(e) {
          if (e.name === 'AbortError') return;
          document.getElementById('SD_tbody').innerHTML = `<tr><td colspan="28" class="px-4 py-12 text-center text-red-500 font-bold">${e.message}</td></tr>`;
      } finally {
          if (SD_requestController === requestController) {
              SD_requestController = null;
          }
      }
  }

  function SD_applyPageDataSD(data) {
      SD_canViewSavings = data.permissions?.can_view_savings === true || Number(data.permissions?.can_view_savings) === 1;
      document.getElementById('SD_root')?.classList.toggle('sd-hide-savings', !SD_canViewSavings);
      renderTableSD(data.data || []);
      renderTotalRowSD(data.summary || {}, data.data || []);
      SD_syncNominalBasisUI();
      if (data.summary) updateSummarySD(data.summary);
      updatePaginationSD(data.pagination || {});
  }

  function SD_getAoFilterPayload() {
      const value = document.getElementById('SD_optAOFilter')?.value || '';
      if (!value) return { ao_kode_kantor: '', kode_group2: '', ao_id_peg: '' };
      try {
          const [office, code, employeeId] = JSON.parse(value);
          return {
              ao_kode_kantor: String(office || ''),
              kode_group2: String(code || ''),
              ao_id_peg: String(employeeId || '')
          };
      } catch (error) {
          return { ao_kode_kantor: '', kode_group2: '', ao_id_peg: '' };
      }
  }

  function renderTotalRowSD(sum, dataList) {
      const el = document.getElementById('SD_totalRow');
      if (!sum || dataList.length === 0) { el.innerHTML = ''; return; }
      
      let totalPlafon = 0, totalCkpn = 0, totalBdH1 = 0, totalBd = 0, totalSaldoBankAct = 0, totalTotung = 0, totalTab = 0, totalNeedSaldo = 0, totalTPokok = 0, totalTBunga = 0;
      let totalKewajiban = 0, totalKewajibanPokok = 0, totalKewajibanBunga = 0;
      let sumPokokLalu = 0, sumBungaLalu = 0, sumPokokSkrg = 0, sumBungaSkrg = 0, sumNomPTP = 0;

      dataList.forEach(d => {
          totalPlafon += Number(d.plafon || 0); totalCkpn += Number(d.nilai_ckpn || 0); 
          totalBdH1 += Number(d.baki_debet_m1 || 0); totalBd += Number(d.baki_debet || 0); totalSaldoBankAct += Number(d.saldo_bank_actual || 0);
          totalTotung += Number(d.totung || 0);
          if (SD_canViewSavings) {
              totalTab += Number(d.saldo_tabungan || 0);
              totalNeedSaldo += SD_getSavingsNeed(d, SD_getSavingsRule(d).dueReached);
          }
          totalTPokok += Number(d.tunggakan_pokok || 0); totalTBunga += Number(d.tunggakan_bunga || 0);
          totalKewajiban += Number(d.kewajiban_angsuran || 0);
          totalKewajibanPokok += Number(d.kewajiban_angsuran_pokok || 0);
          totalKewajibanBunga += Number(d.kewajiban_angsuran_bunga || 0);
          sumPokokLalu += Number(d.pokok_lalu || 0); sumBungaLalu += Number(d.bunga_lalu || 0);
          sumPokokSkrg += Number(d.pokok_sekarang || 0); sumBungaSkrg += Number(d.bunga_sekarang || 0);
          sumNomPTP += Number(d.nom_ptp || 0);
      });

      const basis = document.getElementById('SD_nominal_field')?.value === 'saldo_bank' ? 'saldo_bank' : 'baki_debet';
      const currentNominalTotal = basis === 'saldo_bank' ? totalSaldoBankAct : totalBd;
      const totalSaldoCukup = totalTab >= totalNeedSaldo;
      const totalSaldoStatus = totalSaldoCukup ? 'Saldo cukup' : 'Saldo kurang';
      const totalSaldoStatusClass = totalSaldoCukup ? 'is-sufficient' : 'is-insufficient';
      el.innerHTML = `
        <tr>
          <td class="px-2 py-2 border-r text-center hide-mobile sd-col-kc">ALL</td>
          <td class="px-3 py-2 border-r sd-col-nas">SUBTOTAL HALAMAN</td>
          <td colspan="6" class="border-r text-center opacity-30">-</td>
          <td class="px-3 py-2 border-r text-right bg-blue-100/50">${nf.format(totalPlafon)}</td>
          <td class="px-3 py-2 border-r text-right bg-blue-100/50">${nf.format(totalCkpn)}</td>
          <td class="sd-compact-cell sd-current-nominal-col px-3 py-2 border-r text-right"><strong>${nf.format(currentNominalTotal)}</strong><small class="sd-cell-detail">M-1: ${nf.format(totalBdH1)}</small></td>
          <td class="sd-compact-cell px-3 py-2 border-r text-right text-red-700"><strong>${nf.format(totalTotung)}</strong><small class="sd-cell-detail">P: ${nf.format(totalTPokok)} · B: ${nf.format(totalTBunga)}</small></td>
          <td class="sd-temporary-hidden px-3 py-2 border-r text-right text-indigo-700 font-bold">${nf.format(totalKewajiban)}<small class="sd-installment-detail">P ${nf.format(totalKewajibanPokok)} / B ${nf.format(totalKewajibanBunga)}</small></td>
          <td class="sd-temporary-hidden px-3 py-2 border-r text-right text-indigo-700">${nf.format(totalKewajibanPokok)}</td>
          <td class="sd-temporary-hidden px-3 py-2 border-r text-right text-indigo-700">${nf.format(totalKewajibanBunga)}</td>
          <td class="sd-temporary-hidden px-3 py-2 border-r text-center text-slate-500">-</td>
          <td class="sd-temporary-hidden px-3 py-2 border-r text-center text-slate-500">-</td>
          <td class="sd-savings-sensitive px-3 py-2 border-r text-center">${SD_canViewSavings ? `<span class="sd-balance-status ${totalSaldoStatusClass}">${totalSaldoStatus}</span>` : ''}</td>
          <td class="sd-compact-cell px-3 py-2 border-r text-right bg-slate-100/50"><strong>P: ${nf.format(sumPokokLalu)}</strong><small class="sd-cell-detail">B: ${nf.format(sumBungaLalu)}</small></td>
          <td class="sd-compact-cell px-3 py-2 border-r text-right bg-blue-50/50"><strong>P: ${nf.format(sumPokokSkrg)}</strong><small class="sd-cell-detail">B: ${nf.format(sumBungaSkrg)}</small></td>
          <td class="px-3 py-2 border-r text-center bg-blue-50/50">-</td>
          <td class="px-3 py-2 border-r text-center bg-purple-50/50 sd-temporary-hidden">-</td>
          <td class="px-3 py-2 border-r text-center bg-purple-50/50 sd-temporary-hidden">-</td>
          <td class="px-3 py-2 border-r text-center bg-purple-50/50 sd-temporary-hidden">-</td>
          <td class="px-3 py-2 border-r text-right bg-purple-50/50 sd-temporary-hidden">${nf.format(sumNomPTP)}</td>
          <td class="px-3 py-2 border-r text-center bg-purple-50/50 sd-temporary-hidden">-</td>
          <td class="px-3 py-2 border-r text-center bg-purple-50/50 sd-temporary-hidden">-</td>
          <td class="px-3 py-2 border-r text-center bg-purple-50/50 sd-temporary-hidden">-</td>
         
        </tr>`;
         // <td class="px-3 py-2 text-center bg-slate-100/50">-</td>
  }

  function SD_getDayOfMonth(value) {
      const text = String(value ?? '').trim();
      const isoDate = text.match(/^\d{4}-\d{1,2}-(\d{1,2})(?:$|[T\s])/);
      const dayFirstDate = text.match(/^(\d{1,2})[/.\-]\d{1,2}[/.\-]\d{4}$/);
      const dayOnly = text.match(/^\d{1,2}$/);
      const day = isoDate ? Number(isoDate[1]) : dayFirstDate ? Number(dayFirstDate[1]) : dayOnly ? Number(dayOnly[0]) : null;
      return day !== null && day >= 1 && day <= 31 ? day : null;
  }

  function SD_getSavingsRule(debitur) {
      const dueDate = String(debitur.tgl_jatuh_tempo || '').slice(0, 10);
      const actualDate = String(document.getElementById('SD_harian_date')?.value || '').slice(0, 10);
      const dueDay = SD_getDayOfMonth(dueDate);
      const harianDay = SD_getDayOfMonth(actualDate);
      if (dueDay === null || harianDay === null) {
          return { dueReached: false, label: 'Tanggal angsuran tidak tersedia' };
      }
      const hasIsoActual = /^\d{4}-\d{2}-\d{2}$/.test(actualDate);
      let mappedDueDate = '';
      if (hasIsoActual) {
          const [year, month] = actualDate.split('-').map(Number);
          const lastDay = new Date(Date.UTC(year, month, 0)).getUTCDate();
          const mappedDay = Math.min(dueDay, lastDay);
          mappedDueDate = `${year}-${String(month).padStart(2, '0')}-${String(mappedDay).padStart(2, '0')}`;
      }
      const dueReached = mappedDueDate ? mappedDueDate <= actualDate : dueDay <= harianDay;
      return {
          dueReached,
          label: dueReached ? 'Sudah jatuh tempo angsuran' : 'Belum jatuh tempo angsuran'
      };
  }

  function SD_getSavingsNeed(debitur, jatuhTempoSudahTiba) {
      return Number(debitur.tunggakan_pokok || 0) + Number(debitur.tunggakan_bunga || 0);
  }

  function SD_getDueStatusLabel(value) {
      const dueDate = String(value || '').slice(0, 10);
      const actualDate = String(document.getElementById('SD_harian_date')?.value || '').slice(0, 10);
      if (!/^\d{4}-\d{2}-\d{2}$/.test(dueDate) || !/^\d{4}-\d{2}-\d{2}$/.test(actualDate)) return '';
      if (actualDate < dueDate) return '';
      if (actualDate === dueDate) return 'Wajib lunas';

      const [dueYear, dueMonth, dueDay] = dueDate.split('-').map(Number);
      const [actualYear, actualMonth, actualDay] = actualDate.split('-').map(Number);
      let monthsLate = (actualYear - dueYear) * 12 + actualMonth - dueMonth;
      if (actualDay < dueDay) monthsLate--;
      if (monthsLate >= 12) {
          const yearsLate = Math.floor(monthsLate / 12);
          const remainingMonths = monthsLate % 12;
          const duration = [`${yearsLate} tahun`];
          if (remainingMonths > 0) duration.push(`${remainingMonths} bulan`);
          return `Sudah lewat ${duration.join(' ')}`;
      }
      if (monthsLate >= 1) return `Sudah lewat ${monthsLate} bulan`;

      const dueTime = Date.UTC(dueYear, dueMonth - 1, dueDay);
      const actualTime = Date.UTC(actualYear, actualMonth - 1, actualDay);
      const daysLate = Math.max(1, Math.floor((actualTime - dueTime) / 86400000));
      return `Sudah lewat ${daysLate} hari`;
  }

  function renderTableSD(list) {
      const tbody = document.getElementById('SD_tbody');
      if (!list || list.length === 0) {
          tbody.innerHTML = `<tr><td colspan="28" class="px-4 py-12 text-center text-slate-400 font-medium">Debitur tidak ditemukan.</td></tr>`;
          return;
      }
      tbody.innerHTML = list.map(d => {
        const hasSaldoTabungan = SD_canViewSavings && d.saldo_tabungan !== null && d.saldo_tabungan !== undefined && d.saldo_tabungan !== '';
        const saldoTabungan = hasSaldoTabungan ? Number(d.saldo_tabungan) : null;
        const nominalBasis = document.getElementById('SD_nominal_field')?.value === 'saldo_bank' ? 'saldo_bank' : 'baki_debet';
        const currentNominal = Number(nominalBasis === 'saldo_bank' ? d.saldo_bank_actual : d.baki_debet) || 0;
        const aturanSaldo = SD_getSavingsRule(d);
        const kebutuhanSaldo = SD_getSavingsNeed(d, aturanSaldo.dueReached);
        const saldoCukup = saldoTabungan !== null && Number.isFinite(saldoTabungan) && saldoTabungan >= kebutuhanSaldo;
        const saldoStatus = saldoTabungan === null ? 'Saldo tidak tersedia' : saldoCukup ? 'Saldo cukup' : 'Saldo kurang';
        const saldoStatusClass = saldoCukup ? 'is-sufficient' : saldoTabungan === null ? '' : 'is-insufficient';
        const dueStatus = aturanSaldo.dueReached ? 'Sudah jatuh tempo angsuran' : 'Belum jatuh tempo angsuran';
        let badgeClass = "bg-slate-100 text-slate-600 border-slate-200";
        if(d.status_bayar_berjalan === 'OTP (Sesuai JT)') badgeClass = "bg-emerald-100 text-emerald-700 border-emerald-200";
        else if(d.status_bayar_berjalan === 'Lunas' || d.status_bayar_berjalan === 'Recovery NPL') badgeClass = "bg-blue-100 text-blue-700 border-blue-200";
        else if(d.status_bayar_berjalan === 'OTP (Tidak Sesuai JT)' || d.status_bayar_berjalan === 'Flow Par') badgeClass = "bg-amber-100 text-amber-700 border-amber-200";
        else if(d.status_bayar_berjalan === 'JT Potensi NPL' || d.status_bayar_berjalan === 'Blm Byr, Lewat JT') badgeClass = "bg-rose-100 text-rose-700 border-rose-200";
        else if(d.status_bayar_berjalan === 'Blm Byr, Belum JT') badgeClass = "bg-slate-100 text-slate-700 border-slate-300";
        else if(d.status_bayar_berjalan === 'Realisasi Baru') badgeClass = "bg-teal-100 text-teal-700 border-teal-200";
        else if(d.status_bayar_berjalan === 'Restruktur') badgeClass = "bg-indigo-100 text-indigo-700 border-indigo-200";
        else if(d.status_bayar_berjalan === 'Byr, Ada Tunggakan') badgeClass = "bg-orange-100 text-orange-700 border-orange-200";

        const statusBayar = String(d.status_bayar_berjalan || '');
        const dueStatusLabel = SD_getDueStatusLabel(d.tgl_jatuh_tempo);
        const duePriority = dueStatusLabel ? `<small class="sd-due-priority">${dueStatusLabel}</small>` : '';
        const statusTone = statusBayar === 'OTP (Sesuai JT)' ? 'success'
            : statusBayar === 'Lunas' || statusBayar === 'Recovery NPL' ? 'info'
            : statusBayar === 'OTP (Tidak Sesuai JT)' || statusBayar === 'Flow Par' ? 'warning'
            : statusBayar === 'JT Potensi NPL' || statusBayar === 'Blm Byr, Lewat JT' ? 'danger'
            : statusBayar === 'Realisasi Baru' ? 'teal'
            : statusBayar === 'Restruktur' ? 'indigo'
            : statusBayar === 'Byr, Ada Tunggakan' ? 'orange' : 'neutral';
        const badgeStatus = `<span class="sd-status-badge sd-status-${statusTone} px-2 py-0.5 border ${badgeClass} rounded text-[9px] uppercase tracking-wider font-bold whitespace-nowrap">${statusBayar || '-'}</span>`;
        
        // HIGHLIGHT ROW JIKA JT POTENSI NPL (Garis Merah Pudar)
        let trClass = "transition border-b border-slate-100 hover:bg-slate-50";
        if (d.status_bayar_berjalan === 'JT Potensi NPL') {
             trClass = "transition border-b border-rose-200 bg-rose-50/30 hover:bg-rose-50/60";
        }

        return `
        <tr class="${trClass}">
          <td class="px-2 py-2 border-r text-center text-slate-400 font-mono hide-mobile sd-col-kc bg-white">${d.kode_cabang || '-'}</td>
          <td class="px-3 py-2 border-r font-bold text-slate-700 sd-col-nas bg-white" title="${d.nama_nasabah||'-'} / ${d.no_rekening||'-'}"><span class="sd-debtor-name">${cutWords(d.nama_nasabah, 3)||'-'}</span><span class="sd-debtor-account">${d.no_rekening||'-'}</span></td>
          <td class="px-3 py-2 border-r text-slate-600 truncate" title="${d.alamat||''}">${cut(d.alamat, 25)||'-'}</td>
          <td class="sd-compact-cell px-3 py-2 border-r text-slate-600" title="Kankas: ${d.nama_kankas||'-'} · AO Kredit: ${d.nama_ao||'-'}"><strong>${d.nama_kankas||'-'}</strong><small class="sd-cell-detail">AO: ${cut(d.nama_ao, 15)||'-'}</small></td>
          <td class="sd-compact-cell px-3 py-2 border-r text-slate-600" title="Kecamatan: ${d.deskripsi_kode_kecamatan||'-'} · Kelurahan: ${d.deskripsi_kode_kelurahan||'-'}"><strong>${d.deskripsi_kode_kecamatan||'-'}</strong><small class="sd-cell-detail">Kelurahan: ${d.deskripsi_kode_kelurahan||'-'}</small></td>
          <td class="sd-compact-cell px-3 py-2 border-r text-slate-600" title="Produk: ${d.nama_produk||d.kode_produk||'-'} · Kolek closing → actual: ${d.kolek_lalu||'-'} → ${d.kolek||'Lunas'}"><strong>${cut(d.nama_produk||d.kode_produk, 18)||'-'}</strong><small class="sd-cell-detail">${d.kolek_lalu||'-'} → ${d.kolek||'Lunas'}</small></td>
          <td class="px-3 py-2 border-r text-center text-slate-500 font-bold">${d.tgl_jatuh_tempo||'-'}${duePriority}</td>
          <td class="sd-compact-cell px-3 py-2 border-r text-center"><strong>${d.dpd||'0'}</strong><small class="sd-cell-detail">HMP: ${d.hmp||'0'} · HMB: ${d.hmb||'0'}</small></td>
          <td class="px-3 py-2 border-r text-right text-blue-700 font-bold bg-blue-50/20">${nf.format(d.plafon||0)}</td>
          <td class="px-3 py-2 border-r text-right text-blue-700 font-bold bg-blue-50/20">${nf.format(d.nilai_ckpn||0)}</td>
          <td class="sd-compact-cell sd-current-nominal-col px-3 py-2 border-r text-right text-emerald-700 font-bold bg-emerald-50/20"><strong>${nf.format(currentNominal)}</strong><small class="sd-cell-detail">M-1: ${nf.format(d.baki_debet_m1||0)}</small></td>
          <td class="sd-compact-cell px-3 py-2 border-r text-right text-red-600 font-bold bg-red-50/20"><strong>${nf.format(d.totung||0)}</strong><small class="sd-cell-detail">P: ${nf.format(d.tunggakan_pokok||0)} · B: ${nf.format(d.tunggakan_bunga||0)}</small></td>
          <td class="sd-temporary-hidden px-3 py-2 border-r text-right text-indigo-700 font-bold bg-indigo-50/20">${nf.format(d.kewajiban_angsuran||0)}<small class="sd-installment-detail">P ${nf.format(d.kewajiban_angsuran_pokok||0)} / B ${nf.format(d.kewajiban_angsuran_bunga||0)}</small></td>
          <td class="sd-temporary-hidden px-3 py-2 border-r text-right text-indigo-700 bg-indigo-50/20">${nf.format(d.kewajiban_angsuran_pokok||0)}</td>
          <td class="sd-temporary-hidden px-3 py-2 border-r text-right text-indigo-700 bg-indigo-50/20">${nf.format(d.kewajiban_angsuran_bunga||0)}</td>
          <td class="sd-temporary-hidden px-3 py-2 border-r text-center text-slate-600 font-mono text-[9px] bg-indigo-50/20 truncate" title="${d.va_mandiri||''}">${d.va_mandiri||'-'}</td>
          <td class="sd-temporary-hidden px-3 py-2 border-r text-center text-slate-600 font-mono text-[9px] bg-indigo-50/20 truncate" title="${d.va_permata||''}">${d.va_permata||'-'}</td>
          <td class="sd-savings-sensitive px-3 py-2 border-r text-center" data-totung="${SD_canViewSavings ? kebutuhanSaldo : ''}" data-saldo-akhir="${hasSaldoTabungan ? saldoTabungan : ''}">${SD_canViewSavings ? `<span class="sd-balance-status ${saldoStatusClass}">${saldoStatus}</span><small class="sd-cell-detail">${dueStatus}</small>` : ''}</td>
          
          <td class="sd-compact-cell px-3 py-2 border-r text-right text-slate-700 bg-slate-50/50"><strong>P ${nf.format(d.pokok_lalu||0)} · B ${nf.format(d.bunga_lalu||0)}</strong><small class="sd-cell-detail">Tgl: ${d.tgl_trans_lalu||'-'}</small></td>
          <td class="sd-compact-cell px-3 py-2 border-r text-right text-blue-700 bg-blue-50/20" title="Tgl transaksi: ${d.tgl_trans_sekarang||'-'}"><strong>P: ${nf.format(d.pokok_sekarang||0)}</strong><small class="sd-cell-detail">B: ${nf.format(d.bunga_sekarang||0)}</small><small class="sd-cell-detail">Tgl: ${d.tgl_trans_sekarang||'-'}</small></td>
          <td class="px-3 py-2 border-r text-center bg-blue-50/20">${badgeStatus}</td>
          
          <td class="px-3 py-2 border-r text-center text-slate-600 bg-purple-50/20 truncate font-bold sd-temporary-hidden">${d.pipeline||'-'}</td>
          <td class="px-3 py-2 border-r text-center text-slate-600 bg-purple-50/20 font-bold sd-temporary-hidden">${d.kode_tindakan||'-'}</td>
          <td class="px-3 py-2 border-r text-center text-slate-600 bg-purple-50/20 truncate sd-temporary-hidden">${d.plan_ao_remedial||'-'}</td>
          <td class="px-3 py-2 border-r text-right text-purple-700 font-bold bg-purple-50/20 sd-temporary-hidden">${nf.format(d.nom_ptp||0)}</td>
          <td class="px-3 py-2 border-r text-center text-slate-600 bg-purple-50/20 sd-temporary-hidden">${d.komitmen_tgl_ptp||'-'}</td>
          <td class="px-3 py-2 border-r text-center text-slate-600 bg-purple-50/20 truncate font-bold sd-temporary-hidden">${d.status_bucket||'-'}</td>
          <td class="px-3 py-2 border-r text-slate-600 bg-purple-50/20 truncate cursor-help sd-temporary-hidden" title="${d.keterangan_komitmen||''}">${cut(d.keterangan_komitmen, 10)||'-'}</td>


        </tr>`;
      }).join('');
  }

  function updateSummarySD(s) {
      const noa = document.getElementById('SD_sumNoa');
      const bd = document.getElementById('SD_sumBd');
      if (noa) noa.innerText = nf.format(s.noa || 0);
      if (bd) bd.innerText = nf.format(s.bd_act || 0);
  }
  function updatePaginationSD(p) {
      if (p.total_page !== null && p.total_page !== undefined) SD_totalPage = Number(p.total_page) || 1;
      if (p.current_page !== null && p.current_page !== undefined) SD_currentPage = Number(p.current_page) || 1;
      if (p.total_data !== null && p.total_data !== undefined) {
          document.getElementById('SD_pageInfo').innerText = `Total: ${nf.format(p.total_data || 0)} Debitur`;
      }
      document.getElementById('SD_pageCurrent').innerText = `Hal ${SD_currentPage} / ${SD_totalPage}`;
      document.getElementById('SD_btnPrev').disabled = (SD_currentPage <= 1);
      document.getElementById('SD_btnNext').disabled = (SD_currentPage >= SD_totalPage);
  }
  window.SD_changePage = (dir) => { let n = SD_currentPage + dir; if (n >= 1 && n <= SD_totalPage) fetchDataSD(n); };

  window.SD_exportExcelAll = async function() {
      if (!SD_CAN_EXPORT) return;
      const btn = document.querySelector('.sd-export-btn');
      const original = btn.innerHTML;
      btn.innerHTML = `<div class="animate-spin h-4 w-4 border-2 border-white border-t-transparent rounded-full"></div>`;
      try {
          const user = (window.getUser && window.getUser()) || JSON.parse(localStorage.getItem('app_user')) || {};
          const uKodeLogin = String(user?.kode || user?.kode_kantor || '000').padStart(3,'0');

          const payload = {
              type: "cari debitur", user_kode: uKodeLogin, kode_kantor: document.getElementById('SD_optKantor').value,
              kolek: tsKolek.getValue().join(','), status_jt: document.getElementById('SD_optStatusJT').value,
              search: document.getElementById('SD_search').value.trim(), totung: document.getElementById('SD_totung').value,
              hitung_berdasarkan: document.getElementById('SD_nominal_field').value,
              harian_date: document.getElementById('SD_harian_date').value, closing_date: document.getElementById('SD_closing_date').value,
              ...SD_getAoFilterPayload(), jt_week: document.getElementById('SD_optMingguTagih').value,
              kode_group1: tsKankas.getValue(), kecamatan: tsKecamatan.getValue(), kelurahan: tsKelurahan.getValue(),
              page: 1, limit: 1000000, include_hidden_details: true
          };
          const res = await fetch('./api/flow_par/', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
          const json = await res.json();
          if (json.status === 200 && json.data?.data) {
              let table = `<table border="1"><thead><tr><th>KANTOR</th><th>REKENING</th><th>NAMA</th><th>ALAMAT</th><th>KANKAS</th><th>AO KREDIT</th><th>KECAMATAN</th><th>KELURAHAN</th><th>PRODUK</th><th>JATUH TEMPO</th><th>KOLEK AWAL</th><th>KOLEK</th><th>DPD</th><th>HMP</th><th>HMB</th><th>PLAFON</th><th>NILAI CKPN</th><th>BAKI DEBET M-1</th><th>BAKI DEBET</th><th>SALDO BANK</th><th>T. POKOK</th><th>T. BUNGA</th><th>TOTUNG</th><th>STATUS SALDO TABUNGAN</th><th>STATUS JATUH TEMPO ANGSURAN</th><th>VA MANDIRI</th><th>VA PERMATA</th><th>TGL TRX LALU</th><th>POKOK LALU</th><th>BUNGA LALU</th><th>TGL TRX SKRG</th><th>BAYAR SKRG</th><th>STATUS BAYAR</th><th>PIPELINE</th><th>KODE TINDAKAN</th><th>PLAN AO REMEDIAL</th><th>NOM PTP</th><th>TGL PTP</th><th>STATUS BUCKET</th><th>KETERANGAN</th></tr></thead><tbody>`;
              json.data.data.forEach(d => {
                const savingsRule = SD_getSavingsRule(d);
                const totung = SD_getSavingsNeed(d, savingsRule.dueReached);
                const hasSavingsBalance = SD_canViewSavings && d.saldo_tabungan !== null && d.saldo_tabungan !== undefined && d.saldo_tabungan !== '';
                const saldoTabungan = hasSavingsBalance ? Number(d.saldo_tabungan) : null;
                const statusTabungan = saldoTabungan === null || !Number.isFinite(saldoTabungan) ? 'Saldo tidak tersedia' : saldoTabungan >= totung ? 'Saldo cukup' : 'Saldo kurang';
                table += `<tr><td>${d.kode_cabang||''}</td><td style="mso-number-format:'\\@'">${d.no_rekening||''}</td><td>${d.nama_nasabah||''}</td><td>${d.alamat||''}</td><td>${d.nama_kankas||''}</td><td>${d.nama_ao||''}</td><td>${d.deskripsi_kode_kecamatan||''}</td><td>${d.deskripsi_kode_kelurahan||''}</td><td>${d.kode_produk||''}</td><td>${d.tgl_jatuh_tempo||''}</td><td>${d.kolek_lalu||''}</td><td>${d.kolek||''}</td><td>${d.dpd||'0'}</td><td>${d.hmp||'0'}</td><td>${d.hmb||'0'}</td><td>${d.plafon||'0'}</td><td>${d.nilai_ckpn||'0'}</td><td>${d.baki_debet_m1||'0'}</td><td>${d.baki_debet||'0'}</td><td>${d.saldo_bank_actual||'0'}</td><td>${d.tunggakan_pokok||'0'}</td><td>${d.tunggakan_bunga||'0'}</td><td>${totung}</td><td>${statusTabungan}</td><td>${savingsRule.label}</td><td>${d.va_mandiri||''}</td><td>${d.va_permata||''}</td><td>${d.tgl_trans_lalu||''}</td><td>${d.pokok_lalu||'0'}</td><td>${d.bunga_lalu||'0'}</td><td>${d.tgl_trans_sekarang||''}</td><td>${d.total_bayar_sekarang||'0'}</td><td>${d.status_bayar_berjalan||'-'}</td><td>${d.pipeline||'-'}</td><td>${d.kode_tindakan||'-'}</td><td>${d.plan_ao_remedial||'-'}</td><td>${d.nom_ptp||'0'}</td><td>${d.komitmen_tgl_ptp||'-'}</td><td>${d.status_bucket||'-'}</td><td>${d.keterangan_komitmen||'-'}</td></tr>`;
              });
              table += `</tbody></table>`;
              const blob = new Blob([table], { type: 'application/vnd.ms-excel' });
              const a = document.createElement('a'); a.href = URL.createObjectURL(blob);
              a.download = `Cari_Debitur_Lengkap_${new Date().getTime()}.xls`; a.click();
          }
      } catch(e) { alert("Download gagal"); } finally { btn.innerHTML = original; }
  };

  // --- MODAL & API AO LOGIC ---
  async function SD_openModal(norek, nama, kolek, dpd, dpdLaluRaw, tpokok, hmp, tbunga, hmb, pipeline, kode_cabang, nama_ao_kredit, tgl_jatuh_tempo, plafon) {
      const targetDpd = dpdLaluRaw !== null ? dpdLaluRaw : dpd; 
      
      document.getElementById('inp_norek').value = norek;
      document.getElementById('inp_kolek').value = kolek;
      document.getElementById('inp_kode_cabang_mod').value = kode_cabang;
      document.getElementById('mod_norek').innerText = norek;
      document.getElementById('mod_nama').innerText = nama;
      document.getElementById('mod_kolek').innerText = kolek;
      document.getElementById('mod_dpd').innerText = dpd + ' Hari';
      
      document.getElementById('mod_tpokok').innerText = "Rp " + nf.format(tpokok);
      document.getElementById('mod_hmp').innerText = hmp + ' Hari';
      document.getElementById('mod_tbunga').innerText = "Rp " + nf.format(tbunga);
      document.getElementById('mod_hmb').innerText = hmb + ' Hari';

      // 💡 LOGIC KUNCI PIPELINE
      const inpPipeline = document.getElementById('inp_pipeline');
      const hintPipeline = document.getElementById('txt_hint_pipeline');
      const tglHariIni = new Date().getDate();

      if (pipeline && pipeline !== '-' && pipeline !== 'BELUM ADA PIPELINE') {
          inpPipeline.value = pipeline;
          inpPipeline.disabled = true;
          hintPipeline.innerText = "🔒 Pipeline sudah diisi bulan ini.";
          hintPipeline.className = "text-[9px] font-bold ml-1 italic text-slate-500";
      } else if (tglHariIni > 7) {
          inpPipeline.value = "";
          inpPipeline.disabled = true;
          hintPipeline.innerText = "🔒 Terkunci (Batas isi Pipeline tgl 1 - 7).";
          hintPipeline.className = "text-[9px] font-bold ml-1 italic text-rose-500";
      } else {
          inpPipeline.value = "";
          inpPipeline.disabled = false;
          hintPipeline.innerText = "Silakan isi Pipeline bulan ini.";
          hintPipeline.className = "text-[9px] font-bold ml-1 italic text-emerald-600";
      }

      // RESET CHECKBOX PIPELINE AKHIR
      const chkAkhir = document.getElementById('chk_pipeline_akhir');
      const wrapPA = document.getElementById('wrap_pipeline_akhir');
      chkAkhir.checked = false;
      wrapPA.classList.add('hidden'); wrapPA.classList.remove('grid');
      document.getElementById('inp_pipeline_akhir').value = "";
      document.getElementById('inp_nominal_akhir').value = "";

      // 💡 LOGIC JATUH TEMPO WAJIB LUNAS
      const wrapJatuhTempo = document.getElementById('wrap_jatuh_tempo');
      const wrapPB = document.getElementById('wrap_plafon_baru');
      document.getElementById('inp_jt_tindakan').value = "";
      wrapPB.classList.add('hidden'); wrapPB.classList.remove('flex');
      document.getElementById('inp_plafon_baru').value = "";

      if (tgl_jatuh_tempo && tgl_jatuh_tempo !== '-') {
          const tglJT = new Date(tgl_jatuh_tempo);
          const tglSkrg = new Date();
          const akhirBulanIni = new Date(tglSkrg.getFullYear(), tglSkrg.getMonth() + 1, 0);
          
          if (tglJT <= akhirBulanIni) {
              wrapJatuhTempo.classList.remove('hidden');
              wrapJatuhTempo.classList.add('flex');
              document.getElementById('txt_plafon_sebelumnya').innerText = "Rp " + nf.format(plafon);
          } else {
              wrapJatuhTempo.classList.add('hidden'); wrapJatuhTempo.classList.remove('flex');
          }
      } else {
          wrapJatuhTempo.classList.add('hidden'); wrapJatuhTempo.classList.remove('flex');
      }

      const hintAO = document.getElementById('txt_hint_ao');
      hintAO.classList.remove('text-red-500', 'text-emerald-600', 'text-orange-500');

      if (targetDpd <= 30) {
          tsModalAO.clear(); tsModalAO.clearOptions();
          tsModalAO.addOption({value: nama_ao_kredit, text: `${nama_ao_kredit} (AO KREDIT)`});
          tsModalAO.setValue(nama_ao_kredit);
          tsModalAO.disable();
          hintAO.innerText = "🔒 DPD <= 30 dikunci untuk AO Kredit bersangkutan.";
          hintAO.className = "text-[9px] font-bold ml-1 italic text-slate-500";
      } else {
          tsModalAO.enable();
          tsModalAO.clear(); tsModalAO.clearOptions();
          hintAO.innerText = `Menarik data AO Remedial dari SSO...`;
          hintAO.className = "text-[9px] font-bold ml-1 italic text-slate-500";

          try {
              const ssoApiUrl = `${window.MONBIS_CONFIG?.ssoApiBase || 'https://devsso.bkkjateng.co.id'}/api/ao/list`;

              // TANPA TOKEN UNTUK REMEDIAL SSO
              const resRem = await fetch(`${ssoApiUrl}?tipe=remedial&kode_cabang=${kode_cabang}`);
              const jsonRem = await resRem.json();
              
              let count = 0;
              if(jsonRem.data && jsonRem.data.length > 0) {
                  jsonRem.data.forEach(it => {
                      tsModalAO.addOption({value: it.full_name, text: `${it.full_name} (REMEDIAL)`});
                      count++;
                  });
              }

              if(count > 0) {
                  hintAO.innerText = `✅ Berhasil memuat ${count} AO Remedial`;
                  hintAO.classList.add('text-emerald-600');
              } else {
                  hintAO.innerText = `⚠️ Tidak ada AO Remedial di Cabang ini. (Ketik manual jika memiliki akses)`;
                  hintAO.classList.add('text-orange-500');
              }
          } catch(e) {
              hintAO.innerText = `❌ SSO Error. Ketik nama AO manual dan tekan Enter.`;
              hintAO.classList.add('text-red-500');
          }
      }

      const dpdLaluDisp = dpdLaluRaw !== null ? dpdLaluRaw : 0;
      const bucketLalu = getBucketName(dpdLaluDisp);
      const bucketSkrg = getBucketName(dpd);
      document.getElementById('mod_bucket_lalu').innerText = bucketLalu;
      document.getElementById('mod_bucket_skrg').innerText = bucketSkrg;

      const badgePergerakan = document.getElementById('mod_pergerakan');
      if (dpd === 0 && dpdLaluDisp > 0) {
          badgePergerakan.innerText = "BTC (Back To Current)";
          badgePergerakan.className = "px-2 py-1 rounded text-[10px] font-bold bg-emerald-100 text-emerald-700 uppercase tracking-wider text-center";
      } else if (dpd < dpdLaluDisp) {
          badgePergerakan.innerText = "Backflow";
          badgePergerakan.className = "px-2 py-1 rounded text-[10px] font-bold bg-blue-100 text-blue-700 uppercase tracking-wider text-center";
      } else if (bucketSkrg === bucketLalu) {
          badgePergerakan.innerText = "Stay";
          badgePergerakan.className = "px-2 py-1 rounded text-[10px] font-bold bg-amber-100 text-amber-700 uppercase tracking-wider text-center";
      } else if (dpd > dpdLaluDisp) {
          badgePergerakan.innerText = "Pemburukan";
          badgePergerakan.className = "px-2 py-1 rounded text-[10px] font-bold bg-rose-100 text-rose-700 uppercase tracking-wider text-center";
      }

      const wrapNonDp = document.getElementById('wrap_input_non_dp');
      const wrapDp = document.getElementById('wrap_input_dp');
      const wrapJanji = document.getElementById('wrap_janji_bayar');

      // RESET SISA INPUTAN
      document.getElementById('inp_tindakan').value = "";
      document.getElementById('inp_angsuran_total').value = "";
      document.getElementById('inp_pokok').value = "";
      document.getElementById('inp_bunga').value = "";
      document.getElementById('inp_tgl_ptp').value = "";
      document.getElementById('inp_keterangan').value = "";

      wrapNonDp.classList.add('hidden'); wrapNonDp.classList.remove('flex');
      wrapDp.classList.add('hidden'); wrapDp.classList.remove('grid');
      wrapJanji.classList.add('hidden'); wrapJanji.classList.remove('flex');

      if(kolek === 'DP' || kolek === 'L') {
          wrapDp.classList.remove('hidden'); wrapDp.classList.add('grid');
          wrapJanji.classList.remove('hidden'); wrapJanji.classList.add('flex');
      } else if (['KL', 'D', 'M'].includes(kolek)) {
          wrapNonDp.classList.remove('hidden'); wrapNonDp.classList.add('flex');
      }

      document.getElementById('SD_modalKomitmen').classList.remove('hidden');
  }

  function SD_closeModal() { document.getElementById('SD_modalKomitmen').classList.add('hidden'); }

  function getBucketName(dpd) {
      dpd = Number(dpd || 0);
      if(dpd === 0) return "Lancar (0)";
      if(dpd >= 1 && dpd <= 30) return "DPD 1 - 30";
      if(dpd >= 31 && dpd <= 60) return "DPD 31 - 60";
      if(dpd >= 61 && dpd <= 90) return "DPD 61 - 90";
      if(dpd >= 91 && dpd <= 120) return "DPD 91 - 120";
      if(dpd >= 121 && dpd <= 150) return "DPD 121 - 150";
      if(dpd >= 151 && dpd <= 180) return "DPD 151 - 180";
      if(dpd >= 181 && dpd <= 210) return "DPD 181 - 210";
      if(dpd >= 211 && dpd <= 240) return "DPD 211 - 240";
      if(dpd >= 241 && dpd <= 270) return "DPD 241 - 270";
      if(dpd >= 271 && dpd <= 300) return "DPD 271 - 300";
      if(dpd >= 301 && dpd <= 330) return "DPD 301 - 330";
      if(dpd >= 331 && dpd <= 360) return "DPD 331 - 360";
      return "DPD > 360";
  }

  function SD_submitKomitmen() {
      alert("Proses simpan komitmen debitur (API belum dipasang).");
      SD_closeModal();
  }
</script>
