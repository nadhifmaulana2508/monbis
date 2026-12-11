# PRD — Sistem UI Konsisten MONBIS

- **Status:** Acuan UI untuk rollout bertahap; implementasi saat ini belum seluruhnya selaras
- **Tanggal:** 29 November 2026
- **Acuan:** `pages/dashboard.php`, pilot menu `pages/report_npl.php`, dan `ui-ux.md`
- **Cakupan:** aplikasi MONBIS berbasis PHP

## 1. Ringkasan

Dokumen ini menetapkan standar visual dan interaksi agar dashboard, laporan,
form, navigasi, dan modal MONBIS terasa sebagai satu aplikasi. Dashboard menjadi
referensi untuk kerapatan KPI, angka, dan panel data. `report_npl.php` menjadi
contoh implementasi pola menu MONBIS secara umum—judul dan ringkasan filter,
toolbar, kontrol, tema, tabel, serta scroll—yang akan diikuti menu lain dengan
penyesuaian sesuai fungsi dan alur masing-masing. Implementasi memakai komponen
serta aset project yang sudah ada; PHP dan API tetap menjadi sumber perilaku
bisnis.

## 2. Masalah dan tujuan

### Masalah

- Halaman memiliki pola judul, filter, card, tabel, ikon, dan tombol yang berbeda.
- Sebagian halaman mobile terlalu padat, melebar, atau memotong nilai penting.
- Tema gelap belum selalu menyelaraskan teks, kontrol, border, badge, dan chart.
- Warna dan dekorasi kadang tidak menjelaskan fungsi atau arti data.

### Tujuan

1. Menyatukan hirarki, spacing, warna, tipografi, dan perilaku komponen.
2. Menjaga halaman tetap padat dan mudah dipindai saat dipakai untuk pekerjaan
   operasional.
3. Menjamin tema terang dan gelap sama-sama terbaca dan konsisten.
4. Menjaga seluruh filter, data, permission, export, dan perhitungan tetap
   berperilaku seperti sebelumnya.
5. Menjadikan mobile bagian dari rancangan awal, bukan tahap perbaikan terakhir.

### Ukuran keberhasilan

- Halaman yang selesai memakai standar komponen pada dokumen ini.
- Tidak ada horizontal overflow pada viewport 375px, 768px, dan 1280px, selain
  scroll horizontal yang memang khusus untuk tabel atau chart.
- Informasi penting tidak terpotong, tertutup, atau hilang pada kedua tema.
- Filter, sort, export, pagination, detail, dan state data tetap bekerja.
- Tidak ada perubahan query, kontrak API, permission, atau rumus bisnis.

## 3. Prinsip desain

- Utamakan permukaan netral, hirarki teks jelas, dan border tipis.
- Dekatkan kontrol dengan judul atau data yang dikendalikannya.
- Pakai warna hanya untuk aksi utama, fokus, atau arti status bisnis.
- Pilih ukuran berdasarkan kebutuhan informasi; jangan menyeragamkan seluruh
  padding dan font bila kontennya berbeda.
- Hindari gradient, glow, shadow besar, garis putus-putus dekoratif, badge
  berlebihan, dan animasi tanpa fungsi.
- Pertahankan identitas logo dan warna brand yang sudah ada.
- `pages/dashboard.php` adalah acuan visual, bukan bukti bahwa seluruh halaman
  saat ini sudah memakai font, token, atau komponen yang sama. Periksa source
  sebelum menyatakan suatu standar sudah diterapkan.
- Komponen bersama menjadi sumber penerapan standar untuk halaman yang memakai
  komponen tersebut. Migrasi CSS bersama harus memeriksa dampak ke semua
  pemakainya dan dilakukan bertahap.

## 4. Token warna

Warna ditetapkan berdasarkan fungsi. Nilai implementasi boleh memakai token CSS
yang sudah tersedia, tetapi maknanya harus konsisten.

| Peran | Tema terang | Tema gelap | Pemakaian |
|---|---|---|---|
| Latar aplikasi | `#fafafa` | `#09090b` | Kanvas utama |
| Permukaan | `#ffffff` | `#111318` | Card, tabel, panel |
| Permukaan sekunder | `#f4f4f5` | `#18181b` | Input, header tabel, hover halus |
| Border | `#e4e4e7` | `#30343b` | Batas card dan kontrol |
| Teks utama | `#09090b` | `#f4f4f5` | Judul dan angka utama |
| Teks sekunder | `#52525b` | `#d4d4d8` | Isi, label, deskripsi |
| Teks redup | `#71717a` | `#a1a1aa` | Metadata dan petunjuk |
| Ikon netral | `#52525b` | `#a1a1aa` | Navigasi dan kontrol |
| Aksi utama | `#2563eb` | `#60a5fa` | Tombol utama dan link aksi |
| Fokus | `#3b82f6` | `#93c5fd` | Focus ring dan kontrol aktif |
| Positif | `#059669` | `#34d399` | Perbaikan, arus masuk, sukses |
| Peringatan | `#d97706` | `#fbbf24` | Perhatian yang perlu ditinjau |
| Risiko | `#dc2626` | `#fb7185` | Penurunan buruk, risiko, gagal |

Aturan warna:

- Merah, hijau, dan amber menyampaikan arti data; jangan dipakai sebagai hiasan.
- Biru menjadi aksen aksi/fokus, bukan warna default seluruh ikon.
- Warna teks dan ikon pada satu kontrol mengikuti satu sama lain.
- Jangan memakai warna status sebagai satu-satunya penanda; sertakan teks,
  simbol, atau nilai yang menjelaskan maknanya.

## 5. Tema terang dan gelap

- Tema terang menjadi default. Tema gelap menggunakan susunan dan token semantik
  yang sama dengan permukaan gelap.
- Perubahan tema tidak boleh mengubah data, akses, atau perilaku filter.
- Periksa kontras judul, teks redup, input, select, placeholder, border, focus
  ring, disabled, loading, empty state, tooltip, popover, dan modal.
- Chart harus menyesuaikan grid, tick, tooltip, legenda, dan garis agar terbaca.
- Header tabel dan baris total harus memakai permukaan yang jelas berbeda dari
  baris isi pada tema gelap, termasuk untuk header sticky dan kolom identitas.
- Scrollbar tetap tipis dan terlihat secukupnya pada kedua tema.
- Jangan menerapkan warna terang pada permukaan gelap melalui class lama yang
  mengalahkan aturan tema.
- Tidak memakai glow neon atau shadow bercahaya sebagai treatment umum.

## 6. Tipografi dan teks

### Font dan angka

- **Font acuan dan target aplikasi adalah Geist Sans lokal**, file
  `assets/fonts/geist-sans-variable.woff2`. Dashboard saat ini mendefinisikan
  font tersebut secara lokal dengan rentang bobot variabel 100–900 dan
  `font-display: swap`.
- Urutan fallback yang mengikuti dashboard:
  `"Geist Sans", system-ui, "Segoe UI", "Roboto", Arial, sans-serif`.
- **Kondisi saat ini belum seragam:** `pages/dashboard.php` memakai Geist Sans,
  sedangkan `assets/css/monbis-components.css` menetapkan Roboto pada
  `--mb-font` dan `views/header.php` masih memuat Roboto dari Google Fonts.
  Jadi font dashboard dan report bersama saat ini belum sama.
- Saat rollout, jadikan token font bersama sebagai sumber tunggal. Muat file
  lokal satu kali pada shell/aset bersama, lalu arahkan dashboard, report,
  navbar, modal, dan kontrol yang memakai tipografi aplikasi ke token itu.
  Hapus pemuatan Roboto eksternal setelah seluruh pemakainya diperiksa dan
  fallback lokal terverifikasi. Jangan menyalin `@font-face` pada setiap halaman.
- Gunakan bobot Geist Sans sesuai hirarki: isi 400–500, label dan kontrol
  500–600, judul dan nilai utama 600–700. Sesuaikan bila kepadatan atau kebutuhan
  baca halaman memerlukan bobot lain.
- Angka operasional memakai angka tabular bila tersedia agar kolom dan nilai
  perbandingan mudah disejajarkan.
- Nilai KPI lebih menonjol daripada label dan delta. Perubahan ukuran label tidak
  boleh mengecilkan nilai utama.

### Penerapan dan pemeriksaan font

- Terapkan font melalui token CSS bersama; selector halaman khusus hanya
  digunakan bila memang ada kebutuhan visual yang terukur.
- Periksa judul, teks isi, angka KPI, tabel, input, tombol, popover, tooltip,
  dan modal setelah perpindahan font. Pastikan font lokal termuat, fallback
  bekerja saat file tidak tersedia, dan tidak ada perubahan lebar yang membuat
  teks terpotong atau tabel bergeser.
- Dashboard menjadi baseline visual untuk perbandingan. Selama rollout belum
  selesai, catat halaman yang masih menggunakan Roboto atau font lain; jangan
  menyebut aplikasi sudah konsisten hanya karena dashboard sudah memakai Geist.

### Skala awal

| Elemen | Ukuran acuan | Bobot |
|---|---:|---:|
| Judul halaman desktop | 24–30px | 600–700 |
| Judul halaman mobile | 20–26px | 600–700 |
| Judul section | 16–18px | 600 |
| Judul card | 12–14px | 600 |
| Isi umum | 13–14px | 400–500 |
| Label field | 11–12px | 500–600 |
| Isi tabel padat | 11–13px | 400–600 |
| Metadata | 11–12px | 400–500 |

Skala dapat disesuaikan untuk kepadatan data, tetapi teks penting sebaiknya tidak
lebih kecil dari 11px. Hindari uppercase penuh kecuali kode atau label tabel
yang memang membutuhkan bentuk tersebut.

### Copy

- Gunakan Bahasa Indonesia yang singkat, spesifik, dan konsisten.
- Pakai sentence case pada judul, tombol, label, empty state, dan pesan error.
- Gunakan istilah bisnis MONBIS yang sudah dikenal pengguna.
- Jangan menambahkan label atau angka yang tidak berasal dari sumber data.

## 7. Layout dan spacing

- Gunakan skala jarak berbasis 4px: 4, 8, 12, 16, 24, dan 32px.
- Konten rapat di dalam satu grup; gunakan jeda lebih besar antar-section.
- Area halaman memakai lebar fluid dengan batas maksimum yang mengikuti shell.
- Acuan padding halaman: 8–12px mobile, 16px tablet, 24px desktop.
- Acuan padding card: 12px mobile dan 16–20px desktop.
- Radius card 6–8px; radius kontrol 4–6px. Gunakan bentuk pill hanya untuk
  status atau komponen yang memang membutuhkan kapsul.
- Border 1px menjadi pemisah utama. Shadow tipis hanya untuk elemen melayang.
- Hanya satu area yang menjadi pemilik scroll per kelompok data.
- Jangan memotong judul, tombol, atau nilai utama untuk mempertahankan grid.

## 8. Breakpoint dan responsivitas

Gunakan breakpoint project yang sudah tersedia: 640px, 768px, 1024px, dan
1280px. Jangan menambah breakpoint khusus tanpa kebutuhan nyata.

### Mobile, kurang dari 640px

- Header boleh membungkus; judul tetap berada sebelum kontrolnya.
- Card KPI dapat memakai satu atau dua kolom sesuai panjang label dan nilai.
- Filter memakai satu atau dua kolom jika field tetap terbaca dan dapat disentuh.
- Tombol utama tetap terlihat; aksi sekunder boleh turun baris.
- Tabel memiliki scroll lokal. Halaman tidak ikut melebar karena tabel.
- Jangan menampilkan elemen dekoratif yang menghabiskan ruang baca.

### Tablet, 640–1023px

- Gunakan grid yang dapat turun kolom mengikuti lebar konten.
- Popover filter dibatasi ke lebar viewport dan tidak menutupi pemicunya.
- Chart dan panel dapat ditumpuk jika kolom menjadi terlalu sempit.

### Desktop, 1024px ke atas

- Gunakan ruang horizontal untuk membandingkan card, chart, dan tabel.
- Pertahankan lebar minimum yang menjaga isi tabel tetap terbaca.
- Panel melayang harus tetap berada di viewport dan dekat pemicu.

## 9. Header halaman dan filter

- Judul halaman menjadi titik awal pemindaian, diikuti subtitle bila membantu.
- Filter dan info ditempatkan dekat judul atau dalam kelompok aksi yang sama.
- Tombol filter menunjukkan keadaan terbuka melalui `aria-expanded`.
- Popover dibuka dekat pemicu, dibatasi viewport, dan tidak terpotong parent.
- Filter dapat ditutup lewat tombol, klik luar, dan Escape.
- Label input selalu terlihat; jangan mengandalkan placeholder sebagai satu-satunya
  label.
- Select dengan 10 pilihan atau kurang tetap memakai select native.
- Select dengan lebih dari 10 pilihan boleh menjadi searchable combobox; hasil
  harus tertutup sebelum ada teks pencarian dan mendukung pencarian nama maupun
  kode bila keduanya tersedia.
- Searchable combobox wajib punya empty state, pilihan keyboard, label aksesibel,
  dan tetap menyimpan nilai ke kontrol/source yang digunakan halaman.
- Terapkan filter hanya setelah dipilih atau disubmit sesuai perilaku halaman;
  jangan membuat pilihan filter yang tidak memengaruhi data.
- Untuk laporan kredit yang memakai empat filter ini, urutan baku adalah
  **Closing (M-1) → Actual (Harian) → Basis Nominal → Kantor**. Jika suatu filter
  memang tidak berlaku di mode tertentu, sembunyikan sesuai perilaku halaman tanpa
  mengubah urutan relatif filter lainnya. Gunakan label “Basis Nominal” dan
  “Kantor” secara konsisten; identitas tabel tetap memakai header “Kode” dan
  “Kantor”.

## 10. Card dan KPI

- Card memakai permukaan datar, border konsisten, dan judul singkat.
- KPI utama memiliki ukuran paling besar di dalam card; jangan ubah ukuran itu
  saat label sekunder sedang dipadatkan.
- Label Bulanan/Tahunan, tanggal, dan sumber data lebih kecil daripada nilai.
- Nilai pembanding dan delta memakai angka tabular dan tidak terpotong.
- Jangan biarkan badge atau delta melebar sehingga merusak grid card.
- Card dengan data panjang menggunakan scroll di area daftar, bukan memotong
  baris terakhir.
- Total dibedakan dengan bobot teks atau permukaan halus; hindari garis putus-putus
  dekoratif.

## 11. Badge

- Badge hanya untuk status, tanggal, perbandingan, atau kategori yang membantu
  membaca data.
- Batasi tinggi, padding, dan radius. Hindari badge besar yang bersaing dengan
  angka KPI.
- Label badge boleh lebih kecil daripada nilai di dalamnya; nilai penting tetap
  terbaca dan tidak di-ellipsis.
- Gunakan satu warna status sesuai makna dan pastikan tetap terbaca pada dark mode.
- Hindari satu warna berbeda untuk tiap card atau kategori tanpa aturan data.

## 12. Ikon

- Gunakan set ikon yang sudah dipakai project. Jangan menambah dependency untuk
  mengganti beberapa ikon.
- Ikon hanya untuk navigasi, aksi, atau status yang jelas.
- Ukuran umum 16–18px dengan stroke konsisten.
- Ikon navigasi dan kontrol memakai warna netral yang konsisten; ikon di dalam
  tombol mengikuti warna teks tombol.
- Hindari latar berwarna dekoratif di belakang ikon. State aktif dibedakan dengan
  teks, garis, atau perubahan border yang ringan.
- Ikon saja wajib memiliki `aria-label`; `title` ditambahkan bila membantu mouse.
- Jangan memakai emoji sebagai pengganti ikon antarmuka.

### Sidebar dan navigasi

- Ikon menu utama dan submenu menggunakan set, ukuran, stroke, dan warna netral
  yang sama pada sidebar terbuka maupun ringkas. Ukuran navigasi mengikuti skala
  ikon umum; jangan membesarkan ikon saat halaman baru dimuat.
- Item aktif dibedakan dengan permukaan netral dan teks yang terbaca, bukan dengan
  mewarnai setiap ikon atau label biru. Chevron submenu lebih kecil daripada ikon
  menu dan sejajar konsisten di sisi kanan.
- Lebar sidebar terbuka harus cukup untuk label tetapi tidak mengambil ruang
  konten berlebihan. Pada mode ringkas, semua ikon tetap satu garis vertikal;
  area scroll sidebar tidak menyebabkan scroll horizontal halaman.

## 13. Tombol dan kontrol

- Primary: satu tombol berisi aksi utama dengan aksen brand.
- Secondary: tombol netral atau outline untuk aksi pendamping.
- Destructive: merah hanya untuk aksi yang benar-benar menghapus atau berisiko.
- Ghost/icon: tanpa latar dekoratif; hover memakai perubahan warna atau border
  ringan.
- Tinggi kontrol acuan 34–38px desktop dan 40px mobile; target sentuh sebaiknya
  mencapai 40px.
- Semua state memiliki gaya jelas: default, hover, focus-visible, active,
  disabled, loading, dan error bila relevan.
- Tombol submit/loading mencegah pengiriman berulang dan tetap memberi label
  tindakan.
- Gunakan komponen bersama dan variasinya; jangan membuat tombol duplikat.

## 14. Tabel, chart, dan scroll

### Tabel

- Header jelas dan sticky bila area tabel dapat discroll.
- Kolom identitas dapat dibuat sticky saat membantu membaca nilai di kolom jauh.
- Angka sejajar sesuai jenis data; header kolom menggunakan alignment yang sama.
- Baris total dibedakan dengan bobot dan/atau latar halus, tanpa garis dekoratif.
- Scroll vertikal dan horizontal berada di wrapper tabel. Scrollbar acuan 3–4px.

### Chart dan daftar bar

- Judul, legenda, dan satuan terlihat tanpa menutupi plot.
- Nilai label diberi ruang di dalam flow layout agar tidak keluar dari area scroll.
- Daftar panjang dapat discroll sendiri; baris terakhir harus dapat dilihat penuh.
- Warna seri mengikuti makna yang sama di legenda dan semua halaman.

### Scroll

- Mencegah nested scrolling yang tidak perlu.
- Area scroll vertikal memakai `overscroll-behavior: contain` jika mencegah scroll
  halaman yang tidak sengaja.
- Scroll horizontal tabel berhenti di batas konten; saat sudah mentok, gestur tidak
  memantul atau meneruskan scroll ke viewport/ancestor.
- Scrollbar tipis, kontras secukupnya, dan tetap dapat digunakan.

## 15. State dan aksesibilitas

- Loading, error, empty, hasil pencarian kosong, disabled, dan success state
  menyebut konteks serta langkah yang dapat dilakukan bila ada.
- Saat navigasi atau reload, gunakan skeleton yang mengikuti ukuran akhir konten
  bila data belum siap. Pertahankan dimensi header, ikon, card, dan kontrol agar
  tidak terjadi flash ikon membesar atau layout shift.
- Setiap input punya label programatik; setiap icon button punya nama aksesibel.
- Urutan Tab mengikuti urutan baca; Escape menutup popover/modal yang terbuka.
- Focus-visible harus jelas di kedua tema dan tidak mengandalkan hover.
- Warna tidak menjadi satu-satunya pembeda status.
- Animasi dibatasi untuk respons kontrol atau loading, umumnya 120–180ms.
- Hormati `prefers-reduced-motion`.

## 16. Batasan produk dan implementasi

### Termasuk

- Penyelarasan visual halaman PHP dan komponen bersama yang dibutuhkan.
- Perbaikan responsivitas, overflow, interaksi kontrol, dan kedua tema.
- Penempatan ulang kontrol bila perilaku filter dan relasi data tetap sama.
- Pengaturan izin ekspor rekap dan detail pada Matrix Akses Menu. `can_export`
  mengatur ekspor rekap, sedangkan `can_export_detail` mengatur ekspor detail;
  kolom detail ditambahkan melalui upgrade skema RBAC yang aman untuk data lama.

### Tidak termasuk

- Perubahan kontrak API laporan, sumber data, nilai, rumus, atau aturan umum
  RBAC di luar izin aksi ekspor yang dinyatakan dalam dokumen ini.
- Optimasi query yang mempertahankan hasil dan kontrak endpoint diperbolehkan bila
  ada kebutuhan performa serta dapat diverifikasi.
- Migrasi PHP ke React atau penambahan dependency UI baru.
- Perubahan `v-2/`, `rbb/`, atau `rbb-bisnis/` tanpa permintaan khusus.
- Penggantian logo atau aset identitas tanpa kebutuhan yang disepakati.

## 17. Rollout

1. **Pilot dashboard dan report NPL:** rapikan dashboard sebagai acuan KPI dan
   `report_npl.php` sebagai contoh menu, termasuk header, ringkasan filter,
   kontrol, tema, tabel, serta scroll.
2. **Font dan pola komponen bersama:** pindahkan font ke token bersama dengan
   Geist Sans sebagai target; lanjutkan dengan header, filter, badge, tombol,
   card, tabel, modal, dan state data. Periksa semua halaman yang memakai CSS
   bersama sebelum mengubah default.
3. **Menu berikutnya:** gunakan `report_npl.php` sebagai contoh struktur dan
   perilaku bersama, lalu sesuaikan komponen dengan kebutuhan tiap menu tanpa
   mengubah kontrak API.
4. **Rollout bertahap:** lanjut ke laporan dan halaman operasional setelah pola
   pilot stabil serta diperiksa pada kedua tema.
5. **Review:** bandingkan setiap halaman dengan checklist sebelum rollout selesai.

## 18. Kriteria penerimaan

- [ ] Tema terang dan gelap terbaca untuk teks, ikon, input, tabel, chart, badge,
      popover, scrollbar, dan modal.
- [ ] Judul, subtitle, filter, info, dan aksi memiliki hirarki dan posisi konsisten.
- [ ] Font tampilan memakai Geist Sans lokal sesuai token bersama; tidak ada
      pemuatan font duplikat dan tidak ada pemotongan akibat perubahan metrik font.
- [ ] Teks memakai skala yang sesuai; nilai utama tidak mengecil.
- [ ] Layout diperiksa pada lebar 375px, 768px, 1024px, dan 1280px.
- [ ] Tidak ada horizontal overflow di luar wrapper data yang memang perlu scroll.
- [ ] Scroll horizontal pada wrapper data berhenti di batas awal/akhir tanpa
      overscroll atau scroll chaining ke halaman.
- [ ] Select sampai 10 pilihan tetap native; daftar lebih panjang hanya mencari
      setelah ada input dan dapat dipilih dengan keyboard.
- [ ] Badge, ikon, dan tombol mengikuti aturan ukuran, warna, serta state dokumen.
- [ ] Tabel dan daftar bar dapat discroll tanpa memotong header atau baris terakhir.
- [ ] Loading, error, empty, search, sort, pagination, export, dan akses halaman
      tetap berfungsi.
- [ ] Ringkasan NPL menampilkan tanggal closing, tanggal actual, basis nominal,
      dan kantor sesuai pilihan filter aktif.
- [ ] Tidak ada perubahan query laporan, nilai, atau perhitungan bisnis; izin
      ekspor rekap/detail terpisah dari izin lihat halaman.

## 19. Pilot dan contoh menu: `pages/report_npl.php`

- `report_npl.php` menjadi contoh implementasi menu untuk halaman lain di
  aplikasi MONBIS, termasuk menu laporan dan operasional. Terapkan pola bersama
  yang relevan; jangan menyalin tabel atau kontrol yang tidak sesuai fungsi menu.
- Pemicu filter berada di sisi kanan toolbar laporan, memakai ikon sliders yang
  sama dengan filter dashboard.
- Popover terbuka dekat pemicu, tetap di viewport, dan dapat ditutup dengan
  tombol, klik luar, atau Escape.
- Tombol filter mengikuti bentuk tombol outline dashboard, tanpa latar ikon
  dekoratif, dengan focus ring keyboard.
- Aksi Ekspor Excel berada di dalam popover filter.
- Ekspor rekap dan ekspor detail memakai izin terpisah dari izin lihat halaman:
  `can_export` untuk rekap dan `can_export_detail` untuk detail.
- Kedua izin disimpan dan ditampilkan pada Matrix Akses Menu dengan pola yang
  sama seperti izin fitur lainnya. Pencabutan override harus tetap tercabut
  setelah simpan, reload, dan baca ulang dari API; akses ke halaman Matrix Akses
  Menu yang diwajibkan untuk admin tetap mengikuti aturan keamanan yang ada.
- Aksi ekspor hanya ditampilkan atau diaktifkan bila izin yang sesuai tersedia;
  backend tetap memeriksa izin dan tidak hanya mengandalkan penyembunyian tombol.
- Ikon ganti tampilan tetap sama pada dua mode; label aksesibel menyebut mode
  tujuan.
- Teks judul tabel, header kolom, header grup, dan baris total memakai warna
  netral. Warna status data hanya dipertahankan bila menunjukkan makna bisnis.
- Tema gelap mengikuti permukaan, border, teks, kontrol, popover, dan scrollbar
  dashboard.
- Tanggal, tipe saldo, area, dan pemicu fetch tetap mempertahankan perilaku lama.
- Mode Kolektibilitas/Perbandingan NPL, tabel, sorting, dan isi export tetap
  mempertahankan perilaku lama.
- Target fetch di bawah satu detik diukur pada environment dan data representatif;
  jangan menyatakan target tercapai tanpa angka waktu yang terukur.

### Ketentuan rinci pilot NPL

- Toolbar mempertahankan judul dan ringkasan filter di kiri. Ikon pencarian,
  ganti tampilan, dan filter berada di kanan.
- Pada halaman ini, sembunyikan pemicu filter global di navbar agar tidak ada dua
  kontrol filter. Pertahankan satu pemicu filter lokal di toolbar report; jangan
  menambahkan ikon info dekoratif di sebelah judul.
- Pencarian tabel mulai tertutup. Ikon pencarian membuka input inline; tombol
  tutup atau Escape menutupnya. Input tidak membuka modal.
- Filter memakai panel dashboard yang sama. Panel menampilkan dua kolom pada
  mobile bila ruang cukup, dan turun menjadi satu kolom bila lebar field tidak
  lagi nyaman disentuh atau dibaca.
- Popover filter NPL dibatasi maksimal 460px pada desktop, padding dan jarak
  field dibuat ringkas, serta lebarnya mengikuti viewport pada layar sempit.
- Susunan field filter adalah Closing, Actual, Basis Nominal, Kantor, dalam grid
  dua kolom. Urutan baca dan urutan Tab mengikuti susunan tersebut.
- Panel filter langsung menampilkan field tanpa eyebrow “Filter” atau judul
  “Atur filter report NPL”. Tidak ada tombol X; panel ditutup melalui toggle,
  klik di luar, atau Escape.
- Perubahan field adalah draft dan tidak memuat ulang data sebelum tombol
  Terapkan ditekan. Pindah mode tabel juga tetap memakai filter yang terakhir
  diterapkan.
- Tombol Ekspor Excel berupa ikon di baris aksi bawah. Tombol Terapkan berada di
  ujung kanan baris yang sama.
- Area/cabang dengan lebih dari sepuluh pilihan boleh memakai combobox pencarian.
  Hasil awal tidak menampilkan seluruh daftar; pencarian menerima nama dan kode.
  Memilih hasil kantor hanya mengubah draft dan panel tetap terbuka sampai
  Terapkan ditekan.
- Navbar utama tetap terlihat saat konten tabel discroll pada mobile.
- Tabel memakai scroll lokal. Header tetap terlihat; kolom kode dan kantor tetap
  membeku bila membantu membaca data. Lebar sticky mengikuti lebar kolom yang
  benar agar teks tidak menumpuk.
- Pada mobile, kode dan nama kantor memakai warna teks netral yang sama. Nama
  kantor sejajar dengan nilai nominal utama pada baris yang sama, termasuk saat
  data nominal memiliki subnilai NOA.
- Pada mobile, sembunyikan kolom kode agar lebar tersedia untuk nominal. Hilangkan
  label `ALL` pada baris total dan tampilkan `TOTAL` pada kolom kantor; di desktop
  label baris total tetap mengikuti format tabel desktop.
- Sticky header dan kolom kantor harus sejajar dengan baris serta data saat scroll
  horizontal maupun vertikal. Garis kolom sticky mengikuti border tabel lain;
  hindari bayangan berat atau garis tambahan yang membuat kolom tampak terpisah.
- Teks thead dan judul grup tidak memakai warna berbeda sebagai dekorasi. Warna
  pada nilai hanya dipertahankan bila menunjukkan status bisnis yang bermakna.
- Pada mode Perbandingan NPL, subheader grup Closing dan Actual menampilkan
  tanggal dari kontrol filter tepat di bawah nama grup. Tanggal ikut diperbarui
  saat filter berubah; garis batas kolom dan bawah thead harus cukup tegas untuk
  membedakan grup serta kolom pada layar desktop dan mobile.
- Baris ringkasan di bawah judul hanya berisi hasil filter aktif, bukan label
  generik seperti “Filter” atau judul panel filter. Tampilkan tanggal closing,
  tanggal actual, basis nominal, lalu kantor—urutannya sama dengan kontrol
  filter. Tanggal mengikuti nilai pada kontrol; keduanya tetap ditampilkan pada
  semua mode tabel. Jangan menambahkan prefix `Closing`/`Aktual` pada tanggal.
  Nama kantor ditampilkan tanpa prefix kode kantor.
- Perubahan tanggal di panel filter memperbarui baris ringkasan dan data laporan
  secara konsisten.
- Perubahan pencarian, filter, sorting, mode, dan export tidak boleh membuat
  nilai pada baris, total, atau file Excel berbeda.

## 20. Brief halaman sebelum implementasi

Lengkapi bagian ini untuk setiap halaman yang akan diseragamkan. Isi dari source
code, dokumentasi, atau konfirmasi pengguna; jangan mengarang perilaku maupun
sumber data.

| Informasi | Isi untuk halaman yang dikerjakan |
|---|---|
| Nama halaman dan route | `[...]` |
| File halaman dan komponen yang dipakai | `[...]` |
| Tujuan kerja pengguna | `[...]` |
| Keputusan yang perlu dibuat dari halaman | `[...]` |
| Alur dan perilaku saat ini | `[...]` |
| Sumber data, endpoint, dan filter | `[...]` |
| Aksi penting: cari, sort, export, detail, simpan | `[...]` |
| Permission dan batas data | `[...]` |
| Masalah visual/fungsional yang sudah diketahui | `[...]` |
| Acuan halaman atau screenshot | `[...]` |
| Target performa dan cara ukurnya | `[...]` |
| File atau area yang tidak boleh disentuh | `[...]` |

Sebelum membuat perubahan, telusuri route, pemanggil komponen, endpoint, query,
dan CSS yang mengatur halaman. Catat perilaku yang harus dipertahankan. Jika
brief belum menjelaskan aturan bisnis atau hasilnya bisa mengubah akses/data,
lanjutkan bagian UI yang independen dan minta klarifikasi hanya untuk bagian
yang bergantung pada aturan tersebut.

## 21. Prompt dasar untuk halaman lain

Salin prompt berikut, isi bagian dalam kurung siku dari Brief Halaman, lalu
berikan bersama file/screenshot yang relevan.

```text
Tolong rapikan dan selaraskan UI halaman [NAMA HALAMAN] di [ROUTE/FILE].

Ikuti `docs/prd-ui-consistency.md` sebagai PRD. Gunakan `pages/dashboard.php`
sebagai acuan KPI, angka, dan panel data; gunakan `pages/report_npl.php` sebagai
contoh struktur dan perilaku menu MONBIS secara umum. Terapkan pola yang relevan
sesuai fungsi halaman; jangan menyalin tabel atau kontrol yang tidak dibutuhkan.

Konteks halaman:
- Tujuan pengguna: [TUJUAN].
- Alur sekarang: [ALUR].
- Sumber data dan endpoint: [SUMBER DATA].
- Filter dan maknanya: [FILTER].
- Aksi yang wajib tetap berfungsi: [AKSI].
- Permission atau batas akses: [BATAS AKSES].
- Masalah yang perlu diperbaiki: [MASALAH].
- Referensi visual: [FILE/SCREENSHOT/URL YANG SUDAH DIBERIKAN].
- Area yang tidak boleh diubah: [BATAS SCOPE].

Sebelum mengedit:
1. Baca instruksi project, PRD, `ui-ux.md` bila ada, dan konteks lokal yang
   relevan.
2. Periksa file halaman, komponen bersama, route, endpoint, query, serta aturan
   CSS/theme yang benar-benar mengendalikan tampilan dan perilakunya.
3. Catat perilaku bisnis yang harus dipertahankan. Jangan menebak tabel, kolom,
   kontrak API, permission, nilai, atau rumus.
4. Tentukan perubahan terkecil yang menyelesaikan masalah. Gunakan komponen,
   ikon, font, dan token yang sudah ada sebelum membuat yang baru.

Saat mengerjakan:
- Buat UI ringkas, jelas, konsisten dengan brand MONBIS, dan berangkat dari
  kebutuhan informasi halaman ini.
- Terapkan tema terang dan gelap pada teks, permukaan, border, form, tabel,
  badge, tombol, ikon, popover, scrollbar, tooltip, serta state.
- Gunakan skala tipografi, spacing, ikon netral, dan warna status sesuai PRD.
  Jangan menambah dekorasi atau warna bila tidak membantu hirarki atau arti data.
- Atur header, filter, pencarian, aksi, card, tabel/chart, dan scroll sesuai
  konteks. Kontrol harus bekerja, punya label/focus state, dan tidak tertutup
  viewport.
- Pastikan mobile, tablet, dan desktop dapat dipakai. Tabel boleh punya scroll
  lokal; halaman tidak boleh melebar karenanya. Periksa sticky header/kolom dan
  posisi baris agar tidak bergeser saat scroll, termasuk pada mobile Safari bila
  relevan.
- Tampilkan loading, error, empty, hasil pencarian kosong, disabled, dan sukses
  sesuai alur yang memang ada. Jangan membuat kontrol atau filter palsu.
- Pertahankan data, rumus, filter, sort, pagination, export, detail, permission,
  dan route. Optimasi query hanya bila hasil dan kontrak tetap sama serta
  penyebab lambat sudah ditelusuri.
- Jangan mengubah halaman/area yang tidak diminta, membuat dependency UI baru,
  atau membuat commit/push.

Verifikasi:
- Jalankan pemeriksaan wajib project untuk file yang diubah, termasuk `php -l`
  untuk PHP dan `git diff --check`.
- Periksa tema terang/gelap dan lebar 375px, 768px, 1024px, serta 1280px.
- Pastikan filter mengubah data yang benar; uji state kosong/error/loading,
  pencarian, sort, pagination, export, akses, serta scroll yang relevan.
- Untuk target performa [TARGET], ukur kondisi [COLD/WARM], environment, jumlah
  pengulangan, waktu frontend/network/query, dan jumlah data. Jangan menyebut
  target tercapai sebelum ada angka pengukuran yang mendukungnya. Jangan membuat
  index sebelum memeriksa skema/index yang ada dan query plan.

Di akhir, laporkan file yang berubah, perilaku yang dipertahankan, verifikasi
yang dijalankan beserta hasilnya, pengukuran performa bila ada, serta batas
verifikasi yang belum bisa dilakukan. Jangan mengklaim pengujian yang tidak
dijalankan.
```

### Cara menggunakan prompt

1. Isi Brief Halaman dari hasil penelusuran source, bukan dari asumsi.
2. Lampirkan screenshot hanya sebagai rujukan masalah/arah visual; perilaku
   bisnis tetap ditentukan source dan kebutuhan yang sudah dikonfirmasi.
3. Untuk perubahan banyak menu sekaligus, isi daftar batch pada prompt berikutnya
   dan kirim maksimal 10 menu dalam satu pekerjaan. Sebutkan bila perubahan
   komponen bersama memang boleh memengaruhi halaman lain.
4. Gunakan kriteria penerimaan pada bagian 18 sebagai checklist akhir.
5. Setelah pilot disetujui, catat pola yang bisa dipakai ulang. Jangan
   memperkenalkan variasi komponen baru tanpa alasan dari kebutuhan halaman.

### Prompt batch 10 menu

Gunakan prompt ini saat menyelaraskan beberapa menu sekaligus. Isi daftar dengan
route dan file yang benar-benar ada di project.

```text
Terapkan standar UI MONBIS ke 10 menu berikut dalam satu rangkaian pekerjaan.

Acuan:
- `docs/prd-ui-consistency.md` adalah spesifikasi dan checklist utama.
- `pages/report_npl.php` adalah contoh menu MONBIS untuk struktur halaman,
  toolbar, filter, interaksi, dark mode, tabel, dan scroll.
- `pages/dashboard.php` adalah acuan khusus untuk KPI, angka, dan panel data.
- Ikuti kebutuhan tiap menu; jangan salin tabel atau kontrol yang tidak cocok.

Daftar menu yang dikerjakan:
1. [NAMA MENU] — route: [ROUTE] — file utama: [FILE PHP]
2. [NAMA MENU] — route: [ROUTE] — file utama: [FILE PHP]
3. [NAMA MENU] — route: [ROUTE] — file utama: [FILE PHP]
4. [NAMA MENU] — route: [ROUTE] — file utama: [FILE PHP]
5. [NAMA MENU] — route: [ROUTE] — file utama: [FILE PHP]
6. [NAMA MENU] — route: [ROUTE] — file utama: [FILE PHP]
7. [NAMA MENU] — route: [ROUTE] — file utama: [FILE PHP]
8. [NAMA MENU] — route: [ROUTE] — file utama: [FILE PHP]
9. [NAMA MENU] — route: [ROUTE] — file utama: [FILE PHP]
10. [NAMA MENU] — route: [ROUTE] — file utama: [FILE PHP]

Sebelum mengubah source:
1. Baca instruksi project, PRD ini, `ui-ux.md` bila ada, serta konteks lokal.
2. Periksa kesepuluh menu: route, file, komponen bersama, API/query, filter,
   aksi, permission, tema, state data, dan aturan bisnis.
3. Buat inventaris singkat per menu: pola yang sama, kebutuhan khusus, file yang
   akan berubah, dan risiko dampak pada menu lain.
4. Jadikan `report_npl.php` baseline perilaku dan layout menu. Catat perbedaan
   fungsi yang memang harus dipertahankan.

Lanjutkan implementasi untuk semua menu yang tercantum; jangan berhenti setelah
audit atau hanya menyelesaikan menu pertama. Kerjakan komponen bersama terlebih
dahulu bila memang dipakai oleh beberapa menu, kemudian terapkan pola ke setiap
halaman. Batasi perubahan pada 10 menu dan dependensi bersama yang diperlukan.

Untuk setiap menu:
- Selaraskan judul, ringkasan konteks/filter, toolbar, jarak, tipografi, ikon,
  tombol, input, badge, card, tabel/chart, scroll, loading, empty, dan error
  sesuai kebutuhan halaman serta PRD.
- Pastikan light/dark, mobile/tablet/desktop, sticky header/kolom, popover,
  pencarian, dan fokus keyboard bekerja.
- Semua aksi dan filter harus benar-benar berfungsi. Terapkan filter hanya pada
  aksi Terapkan bila pola menu memakai filter eksplisit.
- Pertahankan route, data, rumus, query result, akses/RBAC, export, sort,
  pagination, detail, dan alur bisnis yang sudah berjalan.
- Jangan menambah dependency UI, mengubah halaman di luar daftar, atau membuat
  commit/push.
- Bila aturan bisnis atau izin tidak jelas, kerjakan bagian visual yang tidak
  bergantung padanya dan catat pertanyaan/risikonya; jangan menebak perilaku.

Verifikasi semua file yang diubah sesuai instruksi project. Periksa kedua tema
serta viewport 375px, 768px, 1024px, dan 1280px. Untuk setiap menu, pastikan
filter dan aksi utamanya, akses, scroll, serta state data tetap bekerja. Jalankan
`php -l` untuk setiap file PHP dan `git diff --check`. Jangan mengklaim visual,
performa, atau perilaku teruji bila belum diperiksa.

Di akhir, laporkan hasil untuk 10 menu satu per satu: file berubah, pola yang
diterapkan, alur yang dipertahankan, verifikasi yang dilakukan, dan hal yang
belum dapat diverifikasi. Pisahkan temuan lintas-menu dari kebutuhan khusus.
```

## 22. Batas performa dan indeks

- Pisahkan waktu tunggu UI, jumlah request, latency jaringan, waktu server, dan
  waktu query sebelum memilih optimasi.
- Target satu detik adalah target pengukuran, bukan jaminan. Catat environment,
  rentang tanggal, jenis area, jumlah baris, cache dingin/hangat, serta beberapa
  pengulangan agar hasil dapat dibandingkan.
- Mulai dari request duplikat, serialisasi request yang tidak perlu, pemilihan
  kolom, filter tanggal/cabang, agregasi, pagination, dan query plan.
- Periksa indeks yang sudah ada sebelum membuat indeks. Indeks baru harus cocok
  dengan pola filter/join yang terukur, tidak menduplikasi indeks lama, dan
  mempertimbangkan biaya tulis serta ukuran tabel.
- Jangan mengubah hasil agregasi, pembatasan area, permission, atau konsistensi
  total-detail demi mengejar angka latency.
- Jika database atau environment pengukuran tidak tersedia, lakukan optimasi
  yang bisa dibuktikan dari source, lalu nyatakan bahwa target latency belum
  diverifikasi.

## 23. Checklist serah-terima per halaman

- [ ] Halaman mengikuti brief yang diisi dan PRD ini.
- [ ] Scope file, komponen bersama, route, dan API sudah diperiksa.
- [ ] Tema terang/gelap dan semua state relevan sudah diperiksa.
- [ ] Header, filter, kontrol, tabel/chart, ikon, badge, dan tombol punya fungsi
      serta hierarki yang jelas.
- [ ] Mobile tidak memotong informasi; scroll berada pada area yang tepat.
- [ ] Nilai, total, pencarian, filter, sort, pagination, export, dan permission
      sesuai perilaku sebelum perubahan.
- [ ] Lint dan `git diff --check` lulus.
- [ ] Klaim performa memiliki pengukuran dan konteks yang dicatat.
- [ ] Laporan akhir menyebut perubahan, verifikasi, serta keterbatasan yang nyata.
