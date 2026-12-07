# PRD — Konsistensi & Migrasi Halaman MONBIS React V2

- **Status:** Draft acuan implementasi bertahap
- **Tanggal:** 7 Desember 2026
- **Pemilik:** Tim MONBIS
- **Cakupan aplikasi:** `monbis-v2/`
- **Acuan implementasi:** [`monbis-v2/issue.md`](../monbis-v2/issue.md)
- **Acuan source perilaku:** halaman PHP dan endpoint MONBIS yang dipakai setiap menu

## 1. Ringkasan

MONBIS React V2 menjadi target migrasi halaman laporan secara bertahap. Pengguna perlu
mendapatkan pola navigasi, filter, tabel, grafik, dialog, tema, dan feedback yang terasa
satu aplikasi, sementara rumus, data, akses, dan hasil laporan tetap setara dengan menu
PHP yang menjadi sumbernya.

Dokumen ini menetapkan standar produk dan kriteria penerimaan lintas halaman. Panduan
`monbis-v2/issue.md` tetap menjadi instruksi teknis rinci saat mengerjakan satu menu.
Implementasi saat ini belum dianggap parity penuh hanya karena route React sudah ada.

## 2. Masalah

- Halaman laporan memiliki susunan kontrol, filter, tabel, dan state yang belum selalu
  konsisten.
- Perubahan menu perlu menjaga kontrak API, hak akses, total, sorting, dan export lama.
- Pengecekan tiap migrasi belum memakai satu checklist parity lintas halaman.
- Build berulang saat iterasi lokal memperlambat review visual; perubahan perlu dapat
  diperiksa langsung lewat Vite dev server.

## 3. Tujuan dan ukuran keberhasilan

1. Semua halaman React V2 memakai pola shell dan komponen bersama sesuai jenis tugasnya.
2. Setiap menu lulus audit parity terhadap halaman PHP sebelum dianggap selesai atau
   dijadikan route utama.
3. Pengguna dapat menyelesaikan alur lama: memilih filter, membaca data, membuka detail,
   mengurutkan, dan mengekspor jika fitur itu memang tersedia di sumber.
4. Halaman nyaman dipakai pada desktop, tablet, dan mobile, dalam tema terang maupun
   gelap.
5. Semua kriteria lintas halaman di checklist bagian 8 selesai sebelum cutover menu.

Target responsive: tidak ada horizontal overflow pada halaman di viewport 360px,
768px, dan 1280px. Scroll horizontal hanya boleh berada di dalam tabel atau visual data
yang memang membutuhkannya.

## 4. Pengguna dan kebutuhan

- **Pegawai cabang:** melihat data yang dibatasi hak kantor, dengan filter yang ringkas
  dan tetap mudah digunakan di layar sempit.
- **Pegawai wilayah/pusat:** membandingkan area, periode, dan indikator sesuai aksesnya;
  angka, satuan, tanggal, dan total harus jelas.
- **Pengelola MONBIS:** menjaga navigasi, akses, dan perilaku laporan tetap seragam saat
  halaman dipindahkan satu per satu.

## 5. Cakupan

### Termasuk

- Halaman laporan dan dashboard pada aplikasi `monbis-v2/`.
- Shell, sidebar, kontrol mobile, filter, tabel, grafik, panel ringkasan, dialog, tema,
  loading/error/empty state, keyboard/focus, dan responsive layout.
- Integrasi route, navigasi, autentikasi, otorisasi, endpoint, serta perilaku export yang
  sudah ada.
- Inventaris perilaku PHP dan perbandingan parity per menu.
- Iterasi lokal melalui Vite dev server dan pemeriksaan langsung di route React.

### Tidak termasuk tanpa keputusan dan bukti terpisah

- Mengubah rumus bisnis, query, skema database, RBAC, atau kontrak API untuk merapikan UI.
- Migrasi serentak seluruh aplikasi atau penghapusan halaman PHP sebelum cutover disetujui.
- Pekerjaan pada `kpi-tukin/`, frontend PHP `v-2/`, `rbb/`, atau `rbb-bisnis/`.
- Menyatukan PRD React ini dengan [`prd-ui-consistency.md`](prd-ui-consistency.md), yang
  mengatur aplikasi berbasis PHP.

## 6. Standar pengalaman dan desain

### Navigasi dan shell

- Desktop menggunakan sidebar sebagai navigasi utama; hindari header global kedua yang
  mengulang judul atau kontrol halaman.
- Mobile menggunakan header ringkas yang menyediakan buka/tutup sidebar, tema gelap/
  terang, dan profil. Navigasi utama tampil sebagai drawer/sidebar saat dibuka.
- Judul, ringkasan filter, dan aksi yang khusus halaman berada di area konten halaman.
- Login boleh memiliki komposisi khusus, tetapi tetap memakai token tema, tipografi,
  tombol, dan kontrol bersama.

### Visual

- Gunakan komponen shadcn/shared yang sudah tersedia di `src/components/`; periksa
  komponen existing sebelum menambah variasi.
- Gunakan permukaan netral, border tipis, tipografi konsisten, dan satu aksen utama dari
  token tema. Hindari warna-warni dekoratif pada panel, grafik, dan ranking.
- Warna semantik status hanya dipakai saat menyampaikan arti bisnis yang nyata.
- Terapkan tema melalui token; jangan menanam warna yang hanya terbaca pada satu tema.
- Gunakan ikon Lucide yang jelas, label aksi, state fokus keyboard, dan target sentuh
  yang memadai.

### Filter dan data

- Filter wajib mengubah payload/data. Tampilkan filter sesuai peran dan hak kantor user.
- Gunakan pencarian untuk daftar kantor/pegawai yang panjang dan reset filter turunan
  ketika filter induk berubah.
- Pertahankan default tanggal, perhitungan, pengelompokan, total, sorting, pagination,
  detail, satuan, serta pilihan export berdasarkan sumber lama.
- Tampilkan loading, error, empty, disabled, dan hasil aksi dengan pesan ringkas.
- Batalkan request yang sudah kedaluwarsa saat filter berubah atau halaman ditutup;
  jangan tampilkan data lama di bawah filter baru.

### Tabel, grafik, dan dialog

- Scroll vertikal/horizontal tabel berada di container tabel; header dan total mengikuti
  pola sticky yang sesuai. Kolom identitas utama dibuat sticky bila membantu pembacaan.
- Angka nominal dan persentase rata kanan, memakai format dan satuan konsisten.
- Grafik memakai palet netral; skala dan label mengikuti metrik yang dipilih. Jika sumbu
  persentase tidak dimulai dari nol, rentang nilai harus tampak jelas dan label sumbu
  harus tetap terbaca.
- Sorting memakai `ReportSortHeader`; modal detail dan informasi memakai layer/dialog
  bersama sesuai `monbis-v2/issue.md`.
- Export menggunakan helper bersama dan merefleksikan dataset, urutan, serta mode yang
  sedang terlihat. Jangan menambah aksi yang tidak tersedia di menu sumber.

## 7. Inventaris route React V2

Route berikut terdaftar pada `src/lib/routes.ts` dan dirender oleh `src/App.tsx`. Status
parity sumber PHP tiap halaman harus ditentukan melalui audit; keberadaan route bukan
bukti bahwa semua perilakunya sudah sama.

| Menu | Route |
|---|---|
| Ringkasan Portofolio | `/dashboard` |
| Realisasi Kredit & Growth | `/realisasi-kredit-growth` |
| Jatuh Tempo Kredit | `/jatuh-tempo` |
| Pipeline Kredit | `/pipeline-kredit` |
| NPL | `/npl` |
| RBB Realisasi Kredit | `/rbb-realisasi-kredit` |
| Repayment Rate | `/repayment-rate` |
| Recovery NPL | `/recovery-npl` |
| Potensi NPL | `/potensi-npl` |
| Update Komitmen Flow | `/update-komitmen-flow` |
| Flow PAR | `/flow-par` |
| Laba Rugi | `/laba-rugi` |
| Login MONBIS V2 | `/login-monbis-v2` |

Dashboard menjadi pilot konsistensi shell, token, filter, panel, dan grafik. Halaman lain
menjadi kandidat migrasi bertahap setelah kontrak dan parity masing-masing tercatat.

## 8. Alur migrasi dan checklist parity

Setiap halaman mengikuti urutan berikut:

1. **Audit sumber:** catat path PHP, pemanggil, route, endpoint/controller/query, RBAC,
   filter/default, rumus, grouping, total, sorting, pagination/detail, dan export.
2. **Kontrak data:** pastikan field/payload/response API dari source yang ada; catat
   bagian yang tidak tersedia atau ambigu tanpa mengarang perilaku.
3. **Rancang pola:** tentukan kategori halaman dan komponen bersama yang dipakai.
   Catat pengecualian visual/interaksi bila alur memang berbeda.
4. **Implementasi React:** letakkan feature di `src/features/<menu>/`, integrasikan route
   dan navigasi, pertahankan batas backend, dan gunakan base URL/helper yang tersedia.
5. **Review parity:** bandingkan React dengan PHP untuk data kosong, satu baris, banyak
   baris, filter utama, akses positif/negatif, total, mode, detail, dan export yang ada.
6. **Review UX:** periksa route langsung dan refresh, desktop/tablet/mobile, tema terang/
   gelap, scroll/sticky, keyboard, loading/error/empty, dan pesan akses.
7. **Cutover bertahap:** arahkan menu ke React hanya setelah checklist halaman lulus.
   Pertahankan fallback PHP selama masa verifikasi sesuai konfigurasi routing saat ini.

### Kriteria penerimaan per halaman

- [ ] Path PHP dan daftar perilaku sumber tercatat.
- [ ] Route React langsung, refresh, navigasi sidebar, dan kembali/maju berfungsi.
- [ ] Filter/default, payload API, opsi master, dan pembatasan akses cocok dengan sumber.
- [ ] Rumus, format nominal/persen/tanggal, grouping, total, dan urutan cocok.
- [ ] Sorting, pagination, detail, dan export tersedia hanya bila ada di sumber dan hasilnya cocok.
- [ ] Loading/error/empty, pembatalan request, serta perubahan akses/filter tidak menyisakan data lama.
- [ ] Desktop, tablet, mobile, light/dark, keyboard/focus, scroll dan sticky telah diperiksa.
- [ ] Tidak ada horizontal overflow halaman di target viewport; tabel boleh scroll di areanya.
- [ ] Komponen shared/shadcn dipakai; perubahan komponen bersama sudah diperiksa dampaknya.
- [ ] Lint dan pemeriksaan TypeScript lulus; build dilakukan saat menyiapkan rilis, bukan setiap iterasi lokal.
- [ ] Diff/status ditinjau dan hanya file yang diperlukan untuk halaman tersebut berubah.

## 9. Pengembangan dan rilis

- Source of truth adalah `monbis-v2/src/`; jangan mengedit `dist/` secara manual.
- Untuk iterasi dan review UI, jalankan Vite dev server dan buka route React langsung.
  Port/base path ambil dari konfigurasi aktif, bukan URL yang ditanam ke source.
- Jalankan lint dan pemeriksaan tipe saat perubahan perlu diverifikasi. Jalankan build
  ketika menyiapkan artefak/deploy atau ketika perubahan build/config memang perlu diuji;
  jangan rebuild hanya untuk setiap koreksi visual kecil.
- Rilis halaman bertahap setelah parity dan hak akses disetujui. Perubahan source backend,
  route production, atau strategi penghentian PHP mengikuti proses rilis MONBIS.
- Jangan commit/push tanpa instruksi eksplisit.

## 10. Risiko dan mitigasi

| Risiko | Mitigasi |
|---|---|
| Perhitungan/filter lama tertinggal saat port UI | Audit kontrak dan checklist parity sebelum cutover |
| Perubahan komponen shared merusak menu lain | Periksa seluruh pemakai komponen dan lakukan review lintas route |
| Data lama tampil saat request baru berjalan | Abort request dan ikat state response ke filter aktif |
| Layout desktop rapi tetapi mobile melebar | Cek viewport target dan izinkan overflow hanya di container data |
| Aksen warna terlalu ramai atau sulit dibaca di dark mode | Gunakan token netral dan cek kedua tema |
| Route React ada tetapi akses/API belum setara | Catat status per menu; route bukan kriteria parity |

## 11. Keputusan lanjutan

- Tentukan urutan migrasi berikutnya setelah audit parity dan prioritas pemakai.
- Tentukan kapan halaman PHP boleh dihentikan setelah semua route dan akses terkait lolos.
- Dokumentasikan pengecualian komponen bersama per kategori halaman agar tidak berubah
  menjadi variasi tanpa alasan.
