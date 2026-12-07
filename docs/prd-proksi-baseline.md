# PRD — Dashboard Komitmen dan Penyelarasan UI MONBIS

**Status:** Acuan kanonis untuk perbaikan bertahap
**Produk:** MONBIS — halaman khusus Dashboard Komitmen dan halaman Komitmen RR & NPL
**Tanggal:** 3 Desember 2026
**Ruang lingkup:** halaman Dashboard Komitmen (`komitmen_dashboard`), `komitmen_rekap`, `komitmen_kalkulator`, serta addendum target bulanan dan pengelolaan siklus di bagian 15.
**Acuan UI wajib:** screenshot Dashboard Komitmen untuk dashboard dan menu pengelolaan siklus; screenshot pertama Report NPL dan `pages/report_npl.php` untuk Rekap/Kalkulator; `docs/prd-ui-consistency.md` untuk aksesibilitas dan responsivitas.

> Dokumen ini menggantikan draf awal `docs/prd-simulasi-proyeksi-rr-npl.md` sebagai acuan kerja untuk halaman khusus Dashboard Komitmen serta dua halaman komitmen. Dashboard utama MONBIS di luar scope dan tidak boleh diubah. Lakukan pekerjaan per tahap; berhenti pada setiap checkpoint dan lanjut hanya setelah pengguna menyatakan tahap tersebut sudah jelas.

## 1. Ringkasan

MONBIS sudah memiliki menu Report Actual Kredit, Rekap Komitmen, Komitmen Kredit, dan Proyeksi RR & NPL. Rekap Komitmen mengelola siklus serta membandingkan posisi closing, komitmen, dan actual; Komitmen Kredit memuat asumsi, hasil kalkulasi, strategi pencapaian target, dan penyimpanan draf/pengajuan. Belum ada halaman khusus yang meringkas hubungan actual dan komitmen untuk alur ini. Pekerjaan ini menambahkan satu halaman **Dashboard Komitmen** di grup menu Kalkulator, lalu merapikan Rekap Komitmen dan Komitmen Kredit sebagai halaman detail/aksi. Dashboard utama MONBIS tetap di luar scope.

Kebutuhannya adalah menyediakan overview actual dan komitmen yang belum ada sebagai satu halaman dashboard, lalu membuat Rekap Komitmen dan Komitmen Kredit lebih mudah dibaca dan digunakan. Dashboard menjadi pintu ringkasan dan tautan ke menu existing; halaman actual, rekap, dan kalkulator tetap menjadi tempat laporan detail atau aksi. Pusat dapat membuka beberapa checkpoint komitmen dalam satu periode bulanan—misalnya awal bulan, pertengahan, dan menjelang closing—agar proyeksi dapat diperbarui mengikuti actual terbaru. Gunakan data serta perhitungan existing sebisa mungkin; jangan membuat rumus bisnis baru tanpa keputusan terpisah.

## 2. Masalah dan tujuan

### Masalah

- Belum ada dashboard overview yang menyatukan ringkasan actual dan komitmen dari menu terkait.
- Tampilan halaman komitmen belum terasa konsisten dengan pola menu MONBIS yang menjadi acuan.
- Filter, posisi, asumsi, hasil, strategi, dan aksi simpan perlu ditata agar urutan kerja lebih mudah dipahami.
- Tabel lebar dan banyaknya input berisiko sulit dipakai di layar sempit atau tema gelap.
- Perubahan visual tidak boleh membuat data, hasil perhitungan, filter, siklus, atau izin berbeda dari perilaku sekarang.

### Tujuan

1. Membuat satu halaman Dashboard Komitmen untuk memantau actual dan komitmen terkait siklus, dengan tautan ke menu detail yang sudah ada.
2. Menata Dashboard Komitmen mengikuti screenshot dashboard terbaru; menyelaraskan Rekap Komitmen dan Komitmen Kredit dengan pola tabel dan kontrol `pages/report_npl.php`.
3. Memperjelas alur dari melihat actual, membuka siklus, menyusun komitmen, menyimpan draf atau mengajukan, sampai melihat rekap.
4. Menjaga sumber data actual, basis nominal, target, kalkulasi, penyimpanan, dan cakupan akses mengikuti backend MONBIS yang berlaku.
5. Memastikan tampilan dapat dipakai pada tema terang/gelap serta desktop, tablet, dan mobile.
6. Melaksanakan perubahan bertahap dengan persetujuan pengguna di setiap checkpoint.

## 3. Cakupan

### Termasuk

- Halaman baru khusus Dashboard Komitmen (`komitmen_dashboard`) di grup menu Kalkulator, sebagai ringkasan actual dan komitmen untuk alur ini.
- Menu terpisah untuk mengelola target RR/NPL bulanan dan siklus komitmen sesuai addendum bagian 15; detail halaman dan alur menjadi checkpoint desain tersendiri.
- Perbaikan UI dan alur halaman `http://localhost/monbis/komitmen_rekap`.
- Perbaikan UI dan alur halaman `http://localhost/monbis/komitmen_kalkulator`.
- Tautan dashboard menuju Report Actual Kredit, Rekap Komitmen, dan Komitmen Kredit sebagai halaman detail/aksi.
- Penyelarasan header, ringkasan filter, kontrol, tabel, status, input, hasil, dan feedback.
- Prioritaskan penggunaan snapshot actual dan API MONBIS yang tersedia; jangan menyalin data nasabah ke frontend atau ke storage baru.
- Verifikasi perilaku filter, hak akses, siklus, kalkulasi, penyimpanan, tema, serta responsivitas.

### Tidak termasuk

- Mengganti atau menduplikasi halaman detail Report Actual Kredit, Rekap Komitmen, maupun Komitmen Kredit.
- Mengubah dashboard utama MONBIS, termasuk `pages/dashboard.php`, route default, atau widget dashboard utama.
- Mengganti sumber data actual MONBIS atau menyalin data nasabah ke database lain.
- Mengubah rumus kalkulasi, definisi target, arti status, atau alur siklus di luar addendum bagian 15.
- Migrasi halaman ini ke React/`monbis-v2/`.
- Menambahkan ekspor, notifikasi, persetujuan/reviu baru, atau fitur lain di luar dashboard overview tanpa keputusan produk terpisah.
- Mengubah halaman `report_npl.php`; halaman tersebut adalah referensi, bukan target perubahan.

Dashboard boleh memakai route/menu dan permission yang diperlukan setelah rencana desain disetujui. Jika dashboard memerlukan endpoint baru, skema/data baru, rumus agregasi bisnis baru, atau perubahan aturan akses yang lebih luas, hentikan bagian tersebut dan ajukan temuan serta dampaknya sebelum implementasi.

## 4. Kondisi saat ini dan sumber kebenaran

| Bagian | Implementasi saat ini | Kontrak yang harus dipertahankan |
|---|---|---|
| Dashboard Komitmen | Halaman khusus `komitmen_dashboard` sudah dibuat. Gambar dashboard terbaru meminta header konteks/periode, empat kartu KPI, grafik RR per cabang, dan daftar cabang yang perlu perhatian. | Pertahankan filter periode, siklus, cabang, tanggal actual, dan basis nominal. Tata letak mengikuti gambar dashboard terbaru, tetapi setiap KPI, grafik, dan status perhatian harus bersumber dari definisi/API yang terverifikasi. Jangan membuat angka contoh atau agregasi bisnis di browser. Dashboard utama dan `pages/dashboard.php` tidak boleh berubah. |
| Rekap komitmen | `pages/komitmen_rekap.php`; filter periode EOM, siklus, cabang, tanggal actual, dan basis nominal. Menampilkan closing M-1, proyeksi komitmen EOM, actual, selisih, evaluasi, serta tautan ke komitmen cabang. | Filter hanya mengambil data setelah diterapkan. Cakupan kantor dan link tindakan mengikuti RBAC. Rekap membaca siklus dan komitmen melalui API MONBIS. |
| Kontrol siklus | Tab pada halaman Rekap Komitmen; pengelola berwenang menetapkan nama siklus dan target RR/NPL, membuka atau menutup siklus. Siklus tertutup tetap tersedia untuk evaluasi. | Satu periode bulanan dapat memiliki beberapa siklus berurutan/checkpoint, misalnya awal, pertengahan, dan menjelang closing. Hanya satu siklus boleh terbuka pada satu waktu; pengelola menutup siklus aktif sebelum membuka siklus berikutnya. Nomor dan histori siklus lama tetap tersimpan dan dapat dipilih. Backend saat ini sudah menerapkan aturan berurutan tersebut. |
| Kalkulator komitmen | `pages/komitmen_kalkulator.php`; memilih periode, cabang, siklus, tanggal actual, basis nominal, serta nama skenario. Menampilkan posisi closing, actual, dan proyeksi. | Posisi dan pilihan kantor dimuat dari metadata serta endpoint posisi yang sudah ada. Kantor terbatas hanya dapat memilih kantor sesuai cakupannya. |
| Asumsi dan hasil | Growth ke DPD 0/L, BTC, migrasi DPD 0, Flow PAR ke NPL, recovery/pelunasan NPL, upgrade ke DPD 0, backflow ke DP, target, rencana aksi, hasil kalkulasi, dan strategi menuju target. | Pertahankan input, tanda nilai yang diperbolehkan, validasi saldo, arti setiap arus, target siklus yang read-only, hasil RR/NPL, serta rekomendasi yang sekarang tampil. Backend `KomitmenController` adalah sumber kebenaran penyimpanan dan perhitungan. |
| Simpan komitmen | Tombol Simpan draf dan Simpan & ajukan. Rekaman lama tetap disimpan saat rekaman baru dibuat. | Status yang ada adalah `draft` dan `diajukan`; simpan hanya dapat dilakukan saat siklus terbuka dan izin create tersedia. Jangan mengganti status atau menimpa histori. |
| API dan data | `api/routes/komitmen.php`, `api/controllers/KomitmenController.php`, dan snapshot melalui `ProyeksiRrController`. Storage saat ini menggunakan `rr_npl_commitment_cycles` dan `rr_npl_commitments`; posisi aktual dibaca dari sumber MONBIS, termasuk snapshot `nominatif`. | Gunakan endpoint serta model existing. Jangan membuat query paralel di UI atau tabel/API baru untuk menyelesaikan perbaikan visual. |

Route `/api/komitmen` saat ini mencakup `metadata`, `position`, `list`, `detail`, `save`, `cycle-open`, dan `cycle-close`. Periksa source sebelum implementasi karena detail request/response tetap mengikuti kode aktif.

## 5. Pengguna dan hak akses

| Pengguna/tanggung jawab | Kebutuhan pada alur |
|---|---|
| Pembaca Dashboard Komitmen | Melihat status data actual dan komitmen untuk siklus dalam cakupan kantor/izin, lalu berpindah ke laporan atau kalkulator yang relevan. |
| Pengelola siklus di kantor pusat/divisi yang berwenang | Menetapkan target siklus, membuka siklus, melihat status, dan menutup siklus. |
| Pengguna cabang yang memiliki izin | Melihat posisi kantor yang diizinkan, menyusun asumsi, menyimpan draf, dan mengajukan komitmen saat siklus terbuka. |
| Pembaca rekap | Melihat perbandingan komitmen dan actual sesuai kantor/wilayah serta izin halaman. |

Identitas menggunakan SSO MONBIS dan permission dari matrix RBAC, termasuk permission existing `page:komitmen_rekap` dan `page:komitmen_kalkulator`. Dashboard memakai permission `page:komitmen_rekap.can_view` yang sama dengan Rekap; menu dan guard route sudah menggunakan keputusan ini. Backend tetap memeriksa `can_view`, `can_create`, cakupan kantor, dan kewenangan siklus. Jangan menambah role atau akun PROKSI.

## 6. Alur pengguna yang harus tetap jelas

1. Pengguna membuka Dashboard Komitmen dari grup menu Kalkulator untuk melihat ringkasan data pada cakupan izinnya.
2. Pengguna menerapkan periode, siklus, cabang, tanggal actual, dan basis nominal yang didukung; dashboard menunjukkan waktu/snapshot yang sedang dipakai.
3. Pengguna berpindah dari dashboard ke Report Actual Kredit untuk laporan actual, ke Rekap Komitmen untuk perbandingan/detail siklus, atau ke Komitmen Kredit untuk menyusun proyeksi.
4. Pengelola memilih periode EOM, memberi nama checkpoint dan menetapkan target RR/NPL, lalu membuka siklus pertama.
5. Pengguna cabang membuka kalkulator, memeriksa actual terbaru, lalu menyusun dan menyimpan atau mengajukan komitmen pada siklus yang sedang terbuka.
6. Pusat meninjau hasil checkpoint. Untuk membuat komitmen berikutnya pada bulan yang sama, pengelola menutup siklus aktif lalu membuka siklus baru dengan nomor berikutnya; siklus dan rekaman lama tetap tersimpan.
7. Alur tersebut dapat diulang beberapa kali dalam periode yang sama. Rekap dan Dashboard dapat memilih siklus tertentu agar hasil checkpoint tidak tercampur.
8. Sistem memuat snapshot closing M-1 dan posisi actual berdasarkan tanggal yang dipilih; arus actual yang tersedia menjadi nilai awal asumsi.
9. Pengguna mengubah asumsi, meninjau peringatan serta hasil proyeksi dan strategi menuju target.
10. Pengguna mengisi nama skenario/rencana aksi, lalu menyimpan draf atau mengajukan. Rekaman baru tidak menghapus histori.

## 7. Persyaratan fungsional dan penerimaan

| ID | Persyaratan | Kriteria penerimaan |
|---|---|---|
| FR-01 | Dashboard Komitmen menjadi overview actual dan komitmen untuk alur siklus ini; halaman existing tetap menjadi detail dan tempat aksi. | Halaman khusus `komitmen_dashboard` berada di grup Kalkulator. Pengguna bisa menuju Report Actual Kredit, Rekap Komitmen, dan Komitmen Kredit. Dashboard tidak menduplikasi laporan detail atau input komitmen. Dashboard utama MONBIS tidak berubah. |
| FR-02 | Dashboard menjelaskan actual dan komitmen yang sedang dibandingkan. | Filter hanya berisi parameter yang didukung sumber data; tanggal/snapshot dan basis nominal terlihat. Status loading, error, kosong, dan hasil ada tidak tertukar. Agregasi yang tidak tersedia di backend tidak boleh dihitung dengan rumus baru di browser. |
| FR-03 | Filter Rekap dan identitas Kalkulator mudah dipahami. | Periode, siklus, cabang, tanggal actual, dan basis nominal memiliki label jelas. Ringkasan menampilkan pilihan yang diterapkan. Loading, error, kosong, dan hasil ada tidak tertukar. |
| FR-04 | Kontrol siklus mudah ditemukan dan dibatasi izin. | Buka/tutup siklus, target, status aktif, dan siklus historis tetap mengikuti permission serta validasi server. Pengguna yang tidak berwenang tidak dapat menjalankan aksi melalui request langsung. |
| FR-05 | Posisi dan asumsi tersusun sesuai urutan kerja. | Pengguna dapat membedakan closing, actual, dan proyeksi; setiap asumsi menjelaskan efek bisnisnya; peringatan input muncul dekat field yang terkait. Tidak ada perubahan makna, default, atau rumus. |
| FR-06 | Hasil dan strategi menuju target terbaca. | Nilai KYD/RR/NPL dan perubahan yang tersedia tetap konsisten dengan kalkulasi backend. Target siklus tetap read-only di Kalkulator. Status target memakai label dan warna yang sesuai arti bisnis. |
| FR-07 | Simpan draf dan pengajuan memberi feedback yang jelas. | Aksi hanya aktif ketika data, izin, dan siklus memungkinkan. Feedback sukses/gagal menjelaskan hasil. Simpan baru tidak menghapus rekaman lama; status tersimpan tetap `draft` atau `diajukan`. |
| FR-08 | Rekap dan tabel nyaman dipindai. | Header, angka, total, cabang, status, serta kolom komitmen tidak terpotong. Tabel lebar memakai scroll lokal, sticky header/kolom hanya bila tetap sejajar. Tidak ada horizontal overflow pada halaman. |
| FR-09 | Perubahan mempertahankan fungsi dan batas akses existing. | Filter, pilihan siklus, tautan detail, rekomendasi, simpan, pengajuan, tanggal, basis nominal, session context, serta akses halaman bekerja sesuai kontrak MONBIS. |
| FR-10 | Dashboard Komitmen mengikuti alur checkpoint berulang dalam satu bulan. | Pengelola dapat meninjau siklus berurutan dalam periode yang sama dengan menutup siklus aktif sebelum membuka berikutnya. Pilihan siklus menampilkan komitmen, target, status, dan histori dari siklus terpilih; data antar-siklus tidak dicampur atau ditimpa. |
| FR-11 | Dashboard menyajikan ringkasan seperti gambar referensi. | Tampilkan KYD actual, RR actual→proyeksi EOM, NPL actual→proyeksi EOM, jumlah cabang yang mencapai kedua target, grafik RR per cabang (actual, proyeksi, target), serta daftar cabang yang perlu perhatian. Semua nilai mengikuti periode, siklus, tanggal actual, basis nominal, dan cakupan permission yang dipilih. Sebelum implementasi, telusuri definisi dan sumber backend untuk setiap angka/status; bila definisi atau data belum ada, laporkan kebutuhan rumus/API dan berhenti sebelum mengubah backend atau mengarang hitungan di browser. |

## 8. Panduan UI wajib

**Dashboard Komitmen:** ikuti gambar dashboard yang paling baru dikirim pengguna: salam dan ringkasan periode di header, kontrol periode, empat kartu ringkasan, grafik RR per cabang dengan garis target, serta daftar cabang yang perlu perhatian. Pertahankan susunan yang mudah dipindai dan gunakan token font `--mb-font` (Roboto dengan fallback lokal). Screenshot tersebut adalah referensi layout dan hierarki; angka, label, kondisi perhatian, serta agregasi hanya boleh ditampilkan bila definisi dan sumber datanya terverifikasi.

**Rekap dan Kalkulator:** ikuti screenshot pertama Report NPL (tema terang, tabel operasional padat) serta tampilan aktual `pages/report_npl.php` dan [http://localhost/monbis/report_npl](http://localhost/monbis/report_npl) untuk font, tipografi, warna/token, header, hirarki informasi, filter, tabel, tombol, badge, jarak, dan pola interaksi yang relevan. Font mengikuti token `--mb-font` yang dipakai halaman itu (saat ini Roboto dengan fallback lokal).

Keputusan ini berlaku hanya untuk `komitmen_dashboard`, `komitmen_rekap`, dan `komitmen_kalkulator`; jangan mengubah font atau komponen global MONBIS, termasuk `views/header.php` dan `assets/css/monbis-components.css`. `pages/dashboard.php` dan dashboard utama juga tidak boleh disentuh. `docs/prd-ui-consistency.md` tetap menjadi checklist untuk aksesibilitas, responsivitas, state, dan perilaku komponen. Untuk dashboard, jangan menyalin data dari gambar atau membuat angka contoh. Untuk Rekap/Kalkulator, gunakan hanya pola `report_npl` yang cocok dengan alur actual dan komitmen; jangan menyalin tabel, filter, atau aturan khusus NPL secara mentah.

- Ikuti screenshot dashboard terbaru khusus untuk hierarki Dashboard Komitmen; gunakan PRD UI untuk memastikan tema, state, aksesibilitas, dan responsivitas tetap terpenuhi.
- Untuk Dashboard Komitmen, tampilkan empat ringkasan (KYD actual, RR actual→proyeksi, NPL actual→proyeksi, dan cabang yang mencapai kedua target), grafik RR per cabang, serta daftar cabang perlu perhatian hanya setelah sumber dan definisi metriknya diverifikasi. Prioritaskan agregasi/API MONBIS yang sudah ada; jangan menghitung rasio konsolidasi atau menetapkan kriteria perhatian baru di browser. Jika backend belum menyediakan definisi tersebut, laporkan rumus/data/API/permission yang dibutuhkan dan berhenti sebelum membuatnya.
- Dashboard harus menampilkan periode serta checkpoint/siklus terpilih. Perbandingan dan daftar perhatian hanya memakai data dari siklus yang dipilih; jangan gabungkan siklus berbeda.
- Pertahankan tampilan padat dan fokus pada pekerjaan operasional. Hindari memperkecil teks/angka sampai sulit dibaca; atur prioritas informasi sebelum menambah card.
- Untuk Rekap, tata toolbar dan filter dengan pola menu report, lalu tempatkan tabel dalam area scroll yang benar. Pastikan kode/nama cabang dan nilai penting tetap dapat dikenali di mobile.
- Untuk Kalkulator, urutkan identitas periode/cabang/siklus, ringkasan posisi, input asumsi, hasil/strategi, rencana aksi, lalu aksi simpan. Jangan menyembunyikan status siklus atau target yang menentukan apakah input dapat diubah.
- Siklus bulanan bersifat berurutan: satu siklus terbuka pada satu waktu, tutup siklus aktif sebelum membuka checkpoint berikutnya, dan jaga histori tetap dapat dipilih.
- Gunakan komponen dan CSS bersama yang sudah ada bila sesuai. Perubahan pada komponen global harus memeriksa pemakai lain; utamakan scope lokal tiga halaman target.
- Periksa viewport 375px, 768px, dan 1280px, kedua tema, keyboard/focus, tabel lebar, serta state loading/error/empty/sukses.

## 9. Batasan data dan bisnis

- Basis nominal yang tersedia adalah Saldo Bank atau Baki Debet. Pilihan basis harus konsisten dari pemuatan snapshot sampai rekaman komitmen.
- Snapshot, asumsi, target siklus, posisi, dan hasil tersimpan mengikuti format yang dipakai backend saat ini. Jangan membaca label UI sebagai izin untuk mengubah rumus.
- Komitmen yang diajukan memakai target siklus. Siklus tertutup memblokir perubahan; histori tetap tersimpan.
- Simpan draf dapat memuat input yang belum valid untuk diajukan sesuai aturan backend; validasi untuk pengajuan harus tetap membedakan masalah saldo proyeksi dari error jaringan.
- Jangan menambah data rekening nasabah pada rekap/export/UI bila tidak diperlukan oleh alur komitmen yang ada.
- Jika UI dan backend saat ini tidak sependapat, catat contoh input, request/response, hasil yang diharapkan, dan hasil aktual. Jangan memperbaiki aturan bisnis diam-diam.

## 10. Kualitas, keamanan, dan responsivitas

- Semua perubahan mengikuti autentikasi, session, RBAC, validasi, dan pembatasan kantor MONBIS yang berlaku.
- Jangan memasukkan kredensial, token, atau data pribadi ke log, dokumen, screenshot, maupun prompt.
- Jangan mengubah query berat, skema, atau data production sebagai bagian dari restyle UI.
- Gunakan state loading/error/empty/success yang nyata; tombol submit tidak boleh dapat dikirim berulang saat request berjalan.
- Filter tidak boleh memuat data lama setelah parameter induk berubah. Request yang usang tidak boleh mengganti hasil filter terbaru.
- Fokus keyboard, label, nama aksesibel tombol ikon, kontras, dan ukuran target sentuh mengikuti PRD UI.

## 11. Ukuran keberhasilan

Tidak ada target angka baru yang ditetapkan. Pekerjaan dianggap berhasil bila Dashboard Komitmen membantu pengguna menemukan status actual/komitmen serta membuka halaman terkait; kedua halaman komitmen mengikuti PRD UI; semua alur existing tetap sama; data hasil UI cocok dengan response backend; batas akses tetap berlaku; serta `pages/dashboard.php` tidak berubah.

Target performa hanya boleh diklaim setelah pengukuran dengan data dan environment yang dicatat. Jangan mengubah query atau menambah indeks sebagai bagian dari pekerjaan visual tanpa bukti dan persetujuan scope.

## 12. Urutan implementasi bertahap dan checkpoint

**Aturan kerja:** selesaikan hanya tahap yang sedang disetujui. Setelah laporan tahap, berhenti dan tunggu pengguna mengatakan `jelas`, `lanjut`, atau memberi koreksi. Jangan menganggap diam sebagai persetujuan.

### Tahap 0 — Discovery tanpa edit

- Baca `AGENTS.md`, PRD ini, `docs/prd-ui-consistency.md`, `ui-ux.md` bila berlaku, halaman target, route, controller, API, RBAC, dan komponen/CSS yang dipakai.
- Catat alur dan kontrak data existing untuk dua route komitmen serta menu terkait actual; tandai perilaku yang harus dipertahankan dan masalah visual yang dapat dibuktikan dari source/browser.
- Tampilkan ringkasan temuan, file yang mungkin berubah, scope yang diusulkan, risiko, dan pertanyaan yang benar-benar mengubah perilaku.
- **Berhenti. Jangan mengedit kode sebelum pengguna menyatakan scope ini jelas.**

### Tahap 1 — Rencana desain

- Usulkan struktur halaman khusus Dashboard Komitmen (`komitmen_dashboard`) di grup menu Kalkulator, yang tidak menduplikasi Rekap; jelaskan sumber data, permission, filter, ringkasan yang benar-benar tersedia, serta tautan detail. Jangan menyentuh dashboard utama atau `pages/dashboard.php`.
- Usulkan struktur header/filter, hierarki konten, tabel Rekap, pengelolaan siklus, Kalkulator, state, dan perilaku mobile berdasarkan referensi UI.
- Pisahkan keputusan visual dari keputusan bisnis/API. Metrik agregat, API, atau permission baru yang belum terverifikasi harus ditandai sebagai keputusan; jangan mulai implementasi.
- **Berhenti dan tunggu persetujuan rencana.**

### Tahap 2 — Dashboard Komitmen

- Tata Dashboard Komitmen sesuai gambar dashboard terbaru: header konteks dan periode, empat kartu KPI, grafik RR per cabang dengan target, dan daftar perhatian. Gunakan screenshot tersebut untuk dashboard saja; Dashboard utama MONBIS tetap di luar scope.
- Pertahankan filter existing periode, siklus/checkpoint, cabang, tanggal actual, serta basis nominal. Data ringkasan dan visual harus mengikuti siklus terpilih, tidak mencampur checkpoint bulanan.
- Sebelum menambah KPI/agregasi, telusuri formula dan sumber di API/controller atau halaman MONBIS yang sudah ada. Jangan membuat rumus, kriteria perhatian, endpoint, atau storage baru tanpa persetujuan setelah kebutuhan dan dampaknya dilaporkan.
- Verifikasi sumber filter, nilai, status, deep link, batas akses kantor, responsive viewport, dan state kosong/error.
- Laporkan perubahan, file, hasil verifikasi, dan dampak akses; berhenti menunggu pengguna.

### Tahap 3 — Halaman Rekap Komitmen

- Ubah UI lokal `pages/komitmen_rekap.php` dan asset spesifik yang benar-benar diperlukan.
- Pertahankan route, endpoint, filter, permission, siklus, data, dan perilaku server.
- Verifikasi alur yang terkena perubahan, kedua tema, responsive viewport, serta `git diff --check` sesuai instruksi project.
- Laporkan perubahan, hasil verifikasi, dan hal yang belum teruji.
- **Berhenti. Tunggu pengguna menyatakan jelas sebelum menyentuh Kalkulator.**

### Tahap 4 — Halaman Kalkulator Komitmen

- Ubah UI lokal `pages/komitmen_kalkulator.php` dan asset spesifik yang diperlukan.
- Pertahankan input, urutan perhitungan, posisi/snapshot, target, rekomendasi, session context, status draf/ajukan, API, dan permission.
- Verifikasi hasil input dan simpan terhadap backend, kedua tema, responsive viewport, serta kondisi siklus/tanggal/data yang tersedia.
- Laporkan perubahan, hasil verifikasi, dan hal yang belum teruji.
- **Berhenti. Tunggu persetujuan untuk pemeriksaan integrasi akhir.**

### Tahap 5 — Integrasi dan serah-terima

- Periksa perpindahan Rekap → Kalkulator → kembali ke Rekap, filter/konteks yang dipertahankan, skenario kosong/error, serta hak akses pengguna berbeda.
- Periksa diff dan file agar hanya scope yang disetujui berubah. Jangan commit/push kecuali pengguna memintanya.
- Sampaikan ringkasan akhir dan langkah berikutnya; jangan memperluas scope otomatis.

## 13. Prompt Tahap 0 dan Tahap 1

```text
Kerjakan PRD di docs/prd-proksi-baseline.md sebagai acuan utama untuk Dashboard Komitmen dan penyelarasan halaman Komitmen RR & NPL MONBIS.

Gunakan gambar dashboard terbaru yang saya kirim sebagai acuan layout khusus Dashboard Komitmen. Untuk Rekap/Kalkulator, gunakan screenshot pertama Report NPL dan tampilan aktual pages/report_npl.php / http://localhost/monbis/report_npl sebagai acuan visual. Gunakan token font (--mb-font/Roboto dengan fallback) yang sudah dipakai MONBIS. docs/prd-ui-consistency.md menjadi checklist aksesibilitas, responsivitas, tema, state, dan perilaku komponen. Baca menu Report Actual Kredit, Proyeksi RR & NPL, Rekap Komitmen, dan Komitmen Kredit untuk konteks. Jangan mengubah pages/dashboard.php, route utama, atau widget dashboard utama.

Lakukan TAHAP 0 saja: baca instruksi, dokumen, halaman, route, controller, endpoint, CSS/komponen, data, dan permission untuk menu Actual dan Komitmen. Rangkum alur serta perilaku yang harus dipertahankan, masalah yang terverifikasi, file kandidat, risiko, dan keputusan yang masih dibutuhkan. Jangan edit file dan jangan mulai tahap desain atau implementasi.

Setelah laporan Tahap 0, berhenti dan tunggu saya mengatakan bahwa scope sudah jelas atau memberi koreksi. Di tahap berikutnya tetap kerjakan satu halaman per checkpoint dan tunggu persetujuan saya sebelum lanjut ke halaman berikutnya.
```

### Prompt Tahap 1 — Rencana desain (gunakan setelah Tahap 0 clear)

```text
Tahap 0 sudah selesai. Rancang satu halaman baru khusus bernama Dashboard Komitmen dengan route `komitmen_dashboard` di grup menu Kalkulator. Halaman ini merangkum actual dan komitmen untuk alur siklus; bukan dashboard utama MONBIS. Menu terkait yang ada adalah Report Actual Kredit, Proyeksi RR & NPL, Rekap Komitmen, dan Komitmen Kredit. Halaman existing tetap menjadi detail dan tempat aksi.

Gunakan gambar dashboard terbaru sebagai layout Dashboard Komitmen; gunakan screenshot pertama Report NPL dan pages/report_npl.php untuk pola visual Rekap/Kalkulator serta token font yang sudah dipakai. docs/prd-ui-consistency.md menjadi checklist aksesibilitas, tema, state, dan responsivitas. Jangan mengubah font atau komponen global.

Kerjakan TAHAP 1 saja. Usulkan struktur halaman khusus Dashboard Komitmen untuk desktop/tablet/mobile yang berbeda dari tabel detail Rekap, daftar metrik yang memang dapat dibuktikan dari API/snapshot existing, filter yang digunakan, tautan ke halaman existing, serta model permission. Halaman ini ditempatkan pada grup menu Kalkulator. Jangan menyentuh pages/dashboard.php, route utama, atau widget dashboard utama. Verifikasi apakah /api/komitmen/list cukup atau apakah ada kebutuhan backend; tandai rumus agregasi/API/permission baru sebagai keputusan yang perlu disetujui. Sertakan juga rencana desktop/tablet/mobile Rekap dan Kalkulator sesuai temuan Tahap 1 yang sudah saya kirim: filter Rekap diterapkan lewat Tampilkan, dan urutan Kalkulator posisi → asumsi → hasil/strategi → rencana aksi → simpan tidak berubah di semua viewport.

Jangan edit kode atau konfigurasi dan jangan mulai implementasi. Laporkan rencana, file kandidat, dan risiko. Berhenti untuk saya periksa sebelum Tahap 2.
```

### Instruksi terbaru setelah screenshot Dashboard Komitmen

Prompt Tahap 0/1 di atas adalah catatan alur awal. Untuk pekerjaan lanjutan, gunakan PRD terbaru dan prompt audit di bawah; keputusan yang sudah final tidak perlu diminta ulang. Audit metrik baru dilakukan read-only agar rumus atau perubahan backend tidak dibuat berdasarkan dugaan.

#### Prompt audit ulang Dashboard Komitmen (read-only)

```text
PRD kanonis: docs/prd-proksi-baseline.md. Periksa juga perubahan Tahap 2 yang sudah ada di pages/komitmen_dashboard.php.

Saya mengirim screenshot dashboard terbaru sebagai acuan layout Dashboard Komitmen: salam/konteks periode, empat kartu ringkasan, grafik RR per cabang dengan target, dan daftar cabang yang perlu perhatian. Ini hanya untuk route komitmen_dashboard; jangan mengubah dashboard utama MONBIS atau pages/dashboard.php. Screenshot pertama Report NPL tetap menjadi acuan tabel untuk Rekap/Kalkulator.

Lakukan audit ulang saja, READ-ONLY. Untuk setiap elemen screenshot (KYD actual; RR actual→proyeksi EOM; NPL actual→proyeksi EOM; jumlah cabang yang memenuhi kedua target; grafik actual/proyeksi/target RR; daftar perhatian), petakan field serta definisi sumbernya pada API/controller/page MONBIS yang sudah ada. Periksa juga alur siklus berulang dalam satu periode: controller mendukung beberapa siklus berurutan, hanya satu siklus terbuka, dan siklus aktif harus ditutup sebelum berikutnya dibuka; pastikan dashboard membaca siklus yang dipilih dan tidak mencampur histori.

Jangan menambah/mengubah API, controller, database, rumus, RBAC, atau file UI dalam audit ini. Jika metrik atau kriteria perhatian belum punya sumber/definisi yang jelas, jelaskan kesenjangan dan opsi paling kecil beserta dampaknya. Laporkan per file dan berhenti untuk saya periksa sebelum implementasi dashboard berikutnya.
```

## 14. Referensi repository

- Acuan fitur dan route: `pages/actual_kredit.php`, `pages/proyeksi_rr.php`, `pages/komitmen_rekap.php`, `pages/komitmen_kalkulator.php`.
- API: `api/routes/komitmen.php`, `api/controllers/KomitmenController.php`.
- Snapshot dan pergerakan: `api/controllers/ProyeksiRrController.php`.
- Kandidat menu dan permission jika route dashboard baru disetujui: `views/navbar.php`, `index.php`, `api/helpers/rbac.php`.
- Pola UI: `pages/report_npl.php`, `pages/dashboard.php`, `docs/prd-ui-consistency.md`, dan `ui-ux.md`.
- Instruksi kerja dan verifikasi: `AGENTS.md`.

## 15. Addendum — Target RR & NPL dan Kelola Siklus Komitmen

**Status:** Arah produk diperbarui pada 3 Desember 2026. Menu mengikuti contoh **Target RR & NPL**; model target per periode, riwayat, dan pembukaan ulang cabang harus diselesaikan di checkpoint desain sebelum implementasi backend.

Addendum ini memperluas PRD hanya untuk pengelolaan siklus. Tahapan Dashboard Komitmen, Rekap Komitmen, dan Komitmen Kredit tetap mengikuti bagian sebelumnya.

### Temuan kondisi saat ini

- Kontrol buka/tutup siklus berada pada tab **Kontrol Siklus** di `pages/komitmen_rekap.php`.
- Endpoint `cycle-open` dan `cycle-close` bekerja pada seluruh siklus. Backend membatasi satu siklus terbuka per periode dan menyimpan identitas serta waktu pembukaan/penutupan pada rekaman siklus.
- Target RR dan NPL saat ini disimpan pada rekaman siklus (`target_rr`, `target_npl`), sehingga nilainya dapat berbeda antar-siklus dalam periode yang sama.
- Belum ada halaman/menu riwayat aksi yang bisa ditelusuri, dan belum ada mekanisme pembukaan kembali khusus satu cabang ketika siklus sudah ditutup.
- Penyimpanan komitmen saat ini mensyaratkan siklus berstatus terbuka; pembukaan ulang per cabang akan memerlukan dukungan backend dan pencatatan riwayat, bukan sekadar perubahan UI.

### Arah produk dan UX

- Menu akhir bernama **Target RR & NPL** di grup Kalkulator, memakai susunan form dan tabel seperti contoh yang dikirim pengguna serta token/tema Dashboard Komitmen.
- Target RR, batas NPL, buffer, cakupan umum/khusus cabang, dan dasar penetapan disimpan menurut periode bulanan, tanpa membuat konfigurasi target baru per siklus. Target umum berlaku untuk semua cabang; target cabang yang lebih spesifik menimpa target umum pada periode yang sama.
- Untuk menjaga hasil siklus lama tetap dapat dievaluasi, nilai target lama pada rekaman siklus diperlakukan sebagai snapshot historis yang tidak diubah. Pengaturan per periode menjadi sumber target bagi siklus baru dan perubahan target berikutnya.
- Siklus checkpoint tetap memiliki status buka/tutup masing-masing agar pusat tetap dapat membuat beberapa komitmen dalam satu bulan. Semua siklus pada periode yang sama membaca target dari pengaturan periode tersebut.
- Pada langkah sementara, submenu **Kelola Siklus Komitmen** membuka tab Kontrol Siklus yang ada melalui `komitmen_rekap?tab=control`. Setelah halaman target/siklus baru lolos pemeriksaan pengguna, arahkan submenu ke halaman baru dan pindahkan kontrol keluar dari tab Rekap.
- Rekap Komitmen berfokus pada perbandingan dan evaluasi setelah cutover.
- `can_view` RBAC mengatur visibilitas menu; `can_create`/`can_update`/`can_delete` membatasi simpan, perubahan, dan penghapusan konfigurasi target; `can_update` membatasi aksi buka/tutup dan pembukaan ulang. Backend memeriksa hak tersebut pada setiap aksi. Hak submenu lain tetap mengikuti konfigurasi RBAC yang sudah ada dan tidak ikut berubah.

### Alur yang diusulkan

1. Pengelola membuka dan menutup siklus seperti alur sekarang. Aturan satu siklus terbuka per periode dan penyimpanan siklus lama tetap berlaku.
2. Setelah siklus ditutup, pengelola dapat membuka akses hanya untuk cabang yang perlu melengkapi input. Cabang lain tetap terkunci.
3. Pembukaan ulang cabang meminta alasan dan memiliki batas waktu atau tindakan penutupan yang jelas. Pembukaan, penutupan, pembukaan ulang, dan penguncian kembali tercatat dalam riwayat.
4. Riwayat menampilkan periode, siklus, cabang jika relevan, aksi, pelaku, waktu, dan alasan pembukaan ulang.

Konfigurasi target memiliki riwayat per periode yang menampilkan cakupan, RR minimum, NPL maksimum, buffer, dasar penetapan, dan pelaku/perubahan. Riwayat aksi siklus dicatat terpisah karena status pembukaan tetap melekat pada siklus.

**Rekomendasi awal:** pembukaan ulang dibatasi ke satu cabang dan jangka waktu yang ditetapkan pengelola, lalu akses terkunci kembali otomatis saat batas waktu habis. Pengelola juga dapat menutup akses lebih awal setelah cabang menyelesaikan input.

### Tahapan dan checkpoint

- **Tahap A — Desain:** tetapkan route/menu, form target periode, status siklus, isi riwayat, aturan pembukaan ulang, batas waktunya, dan pemetaan permission. Berhenti untuk pemeriksaan pengguna.
- **Tahap B — Data dan API:** rancang penyimpanan target per periode, kompatibilitas dengan snapshot target lama per siklus, pencatatan event, serta akses sementara per cabang; semua validasi dan otorisasi dilakukan server-side. Minta pemeriksaan sebelum implementasi.
- **Tahap C — Halaman dan menu:** bangun halaman baru mengikuti UI Dashboard Komitmen, tambahkan guard route dan RBAC, lalu periksa alur buka/tutup, riwayat, serta pembukaan ulang cabang.
- **Tahap D — Cutover:** setelah halaman baru dinyatakan jelas, pindahkan kontrol dari tab Rekap ke menu baru dan periksa bahwa tidak ada dua kontrol aktif yang membingungkan.

Perubahan skema, endpoint, route, atau permission hanya dilakukan pada checkpoint tahap terkait. Dashboard utama MONBIS, rumus proyeksi, dan definisi target tetap di luar addendum ini.
