# PRD — Simulasi Proyeksi RR & NPL untuk MONBIS

**Status:** Draf kebutuhan untuk validasi produk  
**Target:** Platform MONBIS; permukaan UI belum diputuskan  
**Tanggal:** 3 Desember 2026  
**Acuan:** Modul MONBIS yang ada dan PRD baseline aplikasi PROKSI.

## Ringkasan

MONBIS sudah memiliki halaman **Proyeksi RR & NPL** yang membandingkan snapshot closing dengan posisi aktual, menampilkan pergerakan, serta menghitung satu proyeksi sementara dari asumsi pengguna. PRD ini mengusulkan lapisan perencanaan yang belum tercakup jelas oleh halaman tersebut: menyimpan beberapa skenario EOM, membandingkannya, mengajukannya untuk reviu, dan menampilkan rekap yang sudah disetujui.

Fitur dirancang sebagai tambahan ke MONBIS. Data aktual, pengguna, kantor, autentikasi, dan hak akses tetap bersumber dari layanan yang sudah ada. Aplikasi PROKSI menjadi referensi alur dan istilah; database serta akun PROKSI tidak menjadi sumber data MONBIS.

## Kondisi MONBIS saat ini

| Kapabilitas yang ada | Bukti di repository | Dampak untuk rancangan |
|---|---|---|
| Proyeksi RR & NPL | `pages/proyeksi_rr.php`, `api/routes/proyeksi_rr.php`, `api/controllers/ProyeksiRrController.php` | Sudah menyediakan metadata kantor/tanggal, snapshot closing dan actual, ringkasan serta detail pergerakan. Basis nominal yang tersedia adalah Saldo Bank atau Baki Debet. Route yang diperiksa hanya memuat metadata/snapshot/pergerakan; workflow simpan skenario dan status reviu belum terlihat di route ini. |
| RR, NPL, dan recovery aktual | Halaman dan controller Repayment Rate, NPL, Flow PAR, serta Recovery NPL; tersedia juga halaman terkait di `monbis-v2/` | Gunakan hasil dan aturan data aktual yang sudah dipercaya; jangan membangun ulang report aktual sebagai modul terpisah. |
| Identitas dan kontrol akses | SSO MONBIS, sesi aplikasi, serta RBAC yang ada | Jangan menambah tabel pengguna/role lokal PROKSI. Izin fitur baru harus dipetakan ke akses MONBIS dan pembatasan kantor yang berlaku. |
| Data portofolio | `nominatif`, referensi `kode_kantor`, dan sumber pergerakan yang dipakai controller saat ini | Posisi awal sebaiknya dibaca dari sumber ini melalui pola/API yang ada; jangan menyalin data rekening nasabah ke tabel skenario. |

Catatan ini adalah pembacaan source repository, bukan audit kesetaraan perhitungan dengan kebijakan bisnis.

## Masalah dan tujuan

Analisis proyeksi satu kali berguna untuk melihat dampak asumsi, tetapi pengguna belum memiliki proses yang jelas untuk menyimpan beberapa alternatif, menetapkan versi yang diajukan, meninjau hasil, dan membaca konsolidasi per periode.

Tujuan fitur:

1. Membuat skenario proyeksi EOM yang dapat disimpan dan ditemukan kembali.
2. Membandingkan dampak asumsi terhadap KYD, RR, PAR, NPL, dan target.
3. Mendukung pengajuan dan reviu dengan identitas pelaku serta catatan.
4. Menyediakan rekap lintas kantor berdasarkan cakupan akses pengguna.
5. Memakai snapshot dan data aktual MONBIS sebagai dasar, tanpa mengubah data aktual.

## Bukan tujuan tahap awal

- Mengganti atau menduplikasi report NPL, Recovery NPL, Repayment Rate, Flow PAR, maupun halaman Proyeksi RR & NPL yang sekarang.
- Mengimpor data aktual ke database baru atau menyimpan data rekening nasabah dalam skenario.
- Membuat akun, login, atau matrix RBAC baru di luar MONBIS.
- Mengirim notifikasi otomatis, membuat rekomendasi AI, atau menulis hasil proyeksi kembali ke core banking.

## Pengguna dan cakupan akses

Nama berikut menggambarkan tanggung jawab bisnis, bukan role teknis baru. Hak aktual harus dihubungkan ke izin dan cakupan kantor pada SSO/RBAC MONBIS.

| Tanggung jawab | Kebutuhan |
|---|---|
| Penyusun skenario di kantor | Membuat, menyimpan, mengubah, dan membandingkan draf untuk kantor yang boleh diakses. |
| Pejabat pengaju | Mengajukan skenario final ke tahap reviu. |
| Reviewer wilayah/pusat | Melihat antrean dalam cakupannya, memberi catatan, menandai direviu, atau mengembalikan skenario. |
| Pengelola target | Mengatur sumber target RR/NPL dan buffer untuk periode, jika belum tersedia dari sumber MONBIS yang berwenang. |
| Pembaca konsolidasi | Melihat rekap sesuai matrix akses dan mengekspor dataset yang sama. |

Semua API, rekap, detail, dan export harus menerapkan pembatasan kantor di server. Menyembunyikan kontrol di frontend saja tidak cukup.

## Alur utama yang diusulkan

1. Pengguna memilih kantor, tanggal closing, tanggal actual, dan satu basis nominal. Sistem memuat snapshot melalui sumber MONBIS yang ada.
2. Pengguna membuat skenario, memberi nama, dan mengisi perubahan yang diperkirakan terjadi dari posisi awal sampai EOM. Data actual per rekening tetap hanya menjadi sumber baca.
3. Sistem menghitung hasil serta status terhadap target dan buffer yang berlaku. Pengguna dapat menyimpan draf dan menyalin skenario untuk alternatif lain.
4. Pejabat berwenang mengajukan satu skenario. Snapshot awal, basis nominal, input, dan target yang dipakai dibekukan sebagai versi pengajuan.
5. Reviewer menandai direviu atau mengembalikan skenario dengan catatan. Jika draf diubah setelah dikembalikan, sistem mempertahankan jejak status dan pelaku.
6. Dasbor/rekap menampilkan skenario yang berlaku per kantor dan periode, dengan aturan pemilihan status yang disepakati, serta menyediakan export.

## Persyaratan produk

| ID | Kebutuhan | Kriteria penerimaan |
|---|---|---|
| MB-01 | Membaca snapshot MONBIS | Pengguna hanya dapat memilih kantor yang ada dalam cakupan aksesnya. Snapshot menampilkan tanggal sumber dan basis nominal. Jika closing/actual tidak tersedia, sistem menjelaskan data yang hilang dan tidak membuat skenario dengan posisi awal kosong. |
| MB-02 | Menyusun dan menyimpan skenario | Skenario memiliki kantor, periode EOM, tanggal posisi, basis nominal, nama, pembuat, status, snapshot posisi awal, asumsi arus, serta target yang dipakai. Skenario tersimpan tidak mengubah tabel posisi atau data aktual MONBIS. |
| MB-03 | Menghitung hasil secara konsisten | Input yang sama dengan snapshot dan target yang sama menghasilkan output yang sama. Sistem menampilkan KYD, DPD 0, PAR, NPL, RR, rasio NPL, perubahan dari awal, serta ketercapaian target. Kalkulasi harus direkonsiliasi dengan halaman Proyeksi RR & NPL dan disetujui pemilik aturan sebelum rilis. |
| MB-04 | Menyalin dan membandingkan skenario | Salinan menjadi draf baru dengan identitas sendiri. Pengguna dapat membandingkan asumsi serta hasil untuk kantor dan periode yang sama. Draf, pengajuan, dan hasil reviu dibedakan jelas. |
| MB-05 | Pengajuan dan reviu | Hanya izin MONBIS yang ditetapkan dapat mengajukan atau mereviu. Reviu menyimpan pelaku, waktu, keputusan, dan catatan. Pengembalian wajib memiliki alasan; pengguna tanpa akses tidak dapat mengubah status lewat request langsung. |
| MB-06 | Rekap dan export | Rekap mendukung periode serta filter kantor/wilayah sesuai izin. Satu skenario per kantor dipilih dengan aturan prioritas status yang disepakati. File export mencerminkan filter dan dataset yang tampil, dengan nominal sebagai angka dan label periode/kantor yang jelas. |
| MB-07 | Target dan buffer | Target berasal dari satu sumber yang ditetapkan pemilik data. Nilai yang digunakan disimpan pada versi skenario agar hasil lama tidak berubah ketika target master diperbarui. |
| MB-08 | Jejak dan keamanan | Semua operasi memakai autentikasi, RBAC, parameter binding, validasi server, CSRF untuk aksi berbasis sesi, serta audit MONBIS. Tidak ada credential atau data rekening pribadi di log dan export konsolidasi. |

## Model bisnis dan penyimpanan

Acuan model dari PROKSI membagi posisi menjadi DPD 0, PAR, dan NPL:

- DPD 0 = saldo Lancar yang tidak menunggak.
- PAR = (Lancar − DPD 0) + DP.
- NPL = KL + D + M.
- KYD = DPD 0 + PAR + NPL.

Asumsi mencakup pertumbuhan kredit, angsuran, pelunasan, migrasi kualitas, back-to-current, dan recovery NPL. Rumus serta arti buffer harus diselaraskan dengan aturan MONBIS sebelum dijadikan sumber keputusan.

Data aktual tetap dibaca dari MONBIS. Penyimpanan baru, bila disetujui, hanya untuk snapshot agregat yang membekukan dasar perhitungan, asumsi skenario, target snapshot, status, dan metadata reviu. Tabel/kolom di bawah adalah model konseptual, bukan migrasi yang sudah disetujui.

```mermaid
erDiagram
    KODE_KANTOR ||--o{ SIMULASI_PROYEKSI : cakupan
    SIMULASI_PROYEKSI ||--o{ SIMULASI_ARUS : memuat
```

`SIMULASI_PROYEKSI` secara konseptual menyimpan kantor, periode EOM, tanggal snapshot, basis nominal, nama, status, snapshot posisi, target, catatan, dan metadata pembuat/pengaju/reviewer. `SIMULASI_ARUS` menyimpan kode arus dan nilai nominal. Identitas pengguna berasal dari identitas MONBIS; tidak dibuat tabel pengguna baru. Referensi snapshot aktual dan sumber target harus diputuskan setelah pemeriksaan skema serta pemilik datanya.

## Batasan teknis dan kualitas

- Ikuti arsitektur backend PHP/API, SSO, helper, RBAC, dan pola response MONBIS yang berlaku.
- UI dapat ditempatkan di PHP utama atau React MONBIS V2. Jika V2 dipilih, gunakan route, komponen bersama, helper API, tema, dan pola export yang sudah ada.
- Seluruh perhitungan memakai satu sumber rumus; jangan membuat formula berbeda di frontend, API, rekap, dan export.
- Gunakan prepared statements dan pagination server-side untuk dataset detail; filter kantor dan periode harus diterapkan di server.
- Skenario harus dapat dibaca kembali secara deterministik walaupun data actual atau target master kemudian berubah.
- Tampilan perlu memberi state loading, kosong, error, sukses, serta mendukung layar sempit dan keyboard sesuai pola MONBIS.

## Ukuran keberhasilan

Target angka belum ditetapkan. Ukuran yang dapat dipantau setelah peluncuran: cakupan kantor yang membuat skenario per periode, waktu dari pengajuan sampai keputusan, jumlah skenario yang memenuhi target, dan penggunaan export rekap. Pemilik produk perlu menentukan definisi, sumber, serta sasaran sebelum menjadikannya KPI.

## Keputusan yang perlu dikonfirmasi

1. Modul ditempatkan di halaman PHP `proyeksi_rr` atau menjadi fitur React MONBIS V2?
2. Apakah satuan proyeksi wajib Saldo Bank, Baki Debet, atau keduanya dengan pilihan terkunci per skenario?
3. Sumber target RR/NPL dan buffer mana yang menjadi master; siapa yang boleh mengubahnya?
4. Bagaimana memetakan penyusun, pengaju, reviewer, dan pembaca ke permission serta cakupan kantor MONBIS yang tersedia?
5. Apakah reviewer hanya memberi keputusan, atau boleh mengubah asumsi sebelum keputusan?
6. Status mana yang diprioritaskan dalam rekap ketika ada beberapa skenario dalam satu periode?
7. Apakah export mengikuti standar Excel XLSX React V2 atau format yang sudah dipakai halaman PHP?
8. Seberapa lama snapshot skenario, catatan reviu, dan audit harus disimpan?

## Referensi

- MONBIS: `pages/proyeksi_rr.php`, `api/routes/proyeksi_rr.php`, `api/controllers/ProyeksiRrController.php`.
- Modul aktual: `RepaymentRateController`, `NplController`, `FlowParController`, serta fitur `repayment-rate`, `recovery-npl`, `npl`, dan `flow-par` di `monbis-v2/`.
- Acuan alur dan rumus: prd-proksi-baseline.md, dokumen referensi yang dipindahkan dari repository PROKSI.