# PRD — CS Call Angsuran

**Status:** Implementasi awal selesai, menunggu validasi schema database
**Tanggal:** 2 Desember 2026
**Tahap awal:** Menu Dev Report

## 1. Ringkasan

CS Call menampilkan cohort closing dengan kolektibilitas L/DP dan nilai harian actual. Daftar mengikuti tanggal angsuran bulanan pada bulan actual yang berada setelah closing date sampai dengan actual date. Pembayaran hanya dihitung pada rentang transaksi setelah closing sampai actual; tombol call dinonaktifkan bila total tunggakan actual sudah nol. Petugas tetap dapat membuka pratinjau pesan dan chat WhatsApp, tanpa pengiriman otomatis.

Jika kewajiban periode tersebut sudah dibayar penuh, tombol call dinonaktifkan. Untuk rekening yang belum lunas, daftar menampilkan prioritas berdasarkan tanggal jatuh tempo, termasuk yang sudah lewat.

## 2. Konteks implementasi saat ini

- `Search Debitur` menggabungkan snapshot closing dan harian; filter kolek closing menggunakan `c.kolektibilitas`. CS Call perlu membatasi cohort langsung ke rekening yang ada pada closing terpilih dengan kolek `L` atau `DP`, agar rekening realisasi baru tidak ikut.
- `FlowParController` sudah menghitung transaksi dan kewajiban angsuran. Kewajiban dihitung dengan `LoanInstallmentHelper::calculateMonthlyBill`.
- Nilai actual yang ditampilkan memakai `baki_debet`, `hari_menunggak`, `tunggakan_pokok`, `tunggakan_bunga`, `kolektibilitas`, dan `alamat` dari snapshot harian.
- Nomor awal dibaca dari `nominatif.hp` pada snapshot harian, dengan fallback ke snapshot closing. Jika CS menyimpan pembaruan, `telpon_nasabah.no_telp` menjadi nomor utama untuk WhatsApp.
- Menu berada di grup **Dev Report** dan terdaftar sebagai `page:cs_call` pada RBAC. API memeriksa izin `can_view`; pencatatan hasil memakai `can_create`, sedangkan pembaruan nomor memakai `can_update`.

## 3. Masalah dan tujuan

Nasabah dengan kolek L/DP perlu diingatkan sebelum jatuh tempo agar pembayaran dilakukan tepat waktu dan risiko turun kolek berkurang. Saat ini petugas belum memiliki daftar panggilan terarah yang memisahkan rekening lunas dari rekening yang masih perlu dihubungi.

Petugas juga mencatat nominal yang dijanjikan nasabah untuk ditransfer. Sistem membagi nominal komitmen ke bunga lebih dahulu, lalu pokok, dan menyimpan janji tersebut sebagai rencana follow-up, bukan transaksi pembayaran.

Tujuan tahap awal:

1. Menampilkan daftar nasabah closing L/DP yang masih perlu ditindaklanjuti.
2. Membuat kewajiban call sebelum jatuh tempo mudah terlihat dan dikerjakan, termasuk daftar JT yang belum di-call.
3. Menyediakan preview pesan yang bisa diperiksa sebelum membuka WhatsApp.
4. Mencatat hasil follow-up agar status tidak hilang setelah halaman dimuat ulang.

## 4. Pengguna dan akses

- **CS/petugas call:** mencari rekening, membuka preview WhatsApp, dan mencatat hasil follow-up.
- **Supervisor Dev Report:** melihat daftar dan status follow-up.

Untuk tahap awal, menu berada di **Dev Report**. Akses route dan API mengikuti otorisasi Dev Report/Divisi Operasional yang berlaku, dengan pemeriksaan akses pada server. Sebelum dirilis ke pengguna umum, hak akses perlu dipindahkan ke RBAC yang eksplisit.

## 5. Cakupan tahap awal

### Termasuk

- Halaman daftar CS Call dengan pola tabel dan filter yang familier dari Search Debitur.
- Tanggal closing sebagai sumber cohort, default ke closing akhir bulan sebelumnya.
- Filter wajib di backend: kolek pada snapshot closing hanya `L` dan `DP`.
- Tanggal harian/as-of untuk membaca pembayaran dan menghitung apakah call masih diperlukan.
- Daftar rekening mengikuti JT bulan actual yang berada setelah closing date sampai dengan actual date; status pembayaran memakai total tunggakan actual dan transaksi pada rentang tersebut.
- Pencarian nama/rekening, filter kantor, Kankas, AO, rentang jatuh tempo atau minggu jatuh tempo, dan status call.
- Kredit pegawai internal selalu dikecualikan dari daftar dengan aturan produk OTP yang berlaku: kode produk 127, serta kode 139 dengan `no_alternatif_1 = 1`; pengecualian diterapkan pada snapshot closing maupun actual.
- Nama produk ditampilkan dari master `produk_kredit`, mengikuti pemetaan kode produk baru yang berlaku untuk data actual.
- Saldo tabungan dicocokkan melalui `nominatif.norek_tabungan` ke `tabungan.no_rekening`. Status kecukupan ditampilkan berdasarkan kebutuhan bayar; nominal hanya dikirim ke pengguna yang memiliki izin RBAC `can_view_savings` pada menu CS Call, diatur melalui tab Per Divisi seperti Search Debitur.
- Pagination server-side; hasil tidak dimuat seluruhnya sekaligus.
- Tombol call membuka modal preview pesan dan kemudian membuka WhatsApp; hasil call dicatat sesudah percakapan.
- Pencatatan status hasil call, tanggal janji bayar, nominal komitmen, alokasi bunga/pokok, dan riwayat percobaan.
- Tombol tukar tampilan **Rekap / Detail** dengan pola switch view pada Report NPL. Rekap diringkas per kantor: target, jumlah rekening yang sudah di-call, persentase call, NC, PTP, Promise Kept, Broken Promise, dan pembayaran sejak closing; Detail menampilkan daftar rekening.
- Tampilan desktop/mobile dan tema terang/gelap mengikuti pola MONBIS.

### Tidak termasuk

- Mengirim pesan otomatis melalui WhatsApp Business/API.
- Auto-dial atau rekaman panggilan.
- Mengubah kolektibilitas atau data pinjaman.
- Memasukkan rekening yang tidak ada pada closing terpilih atau rekening dengan kolek selain L/DP.
- Peluncuran ke menu umum sebelum evaluasi tahap Dev Report.

## 6. Aturan cohort dan kewajiban

1. Satu rekening maksimal muncul satu kali untuk satu tanggal closing.
2. Anggota cohort harus ada di snapshot `nominatif` pada `closing_date` dan `kolektibilitas` closing bernilai `L` atau `DP`.
3. Snapshot harian dan transaksi hanya memperkaya cohort closing: tanggal jatuh tempo terkini, kewajiban, pembayaran, dan status lunas. Rekening yang hanya ada di snapshot harian tidak ditambahkan.
4. Pembayaran dihitung dari transaksi setelah tanggal closing sampai tanggal harian/as-of, dengan nilai pokok + bunga - diskon bunga, sesuai agregasi transaksi yang sudah ada.
5. Kewajiban menggunakan helper perhitungan angsuran yang sudah ada; jangan membuat rumus berbeda di frontend.
6. Kebutuhan bayar mengikuti aturan Search Debitur: sebelum JT, total tunggakan + kewajiban angsuran; pada/sesudah JT, total tunggakan saja karena kewajiban sudah masuk ke tunggakan. Tombol call dinonaktifkan jika pembayaran aktual pada periode tersebut sudah memenuhi kebutuhan bayar.
7. **Rentang JT yang ditagih:** ambil angka hari dari `tgl_jatuh_tempo`, bentuk tanggal pada bulan actual, lalu masukkan hanya tanggal yang `> closing_date` dan `<= actual_date`. Contoh closing 30 November dan actual 2 Desember hanya mengambil JT tanggal 1 dan 2 Desember. Tidak menambahkan JT setelah actual date.
8. Jika nomor HP kosong/tidak valid, tombol WhatsApp dinonaktifkan dan UI menjelaskan bahwa nomor kontak belum tersedia.
9. **Pembagian nominal janji bayar:** gunakan sisa kewajiban bunga dan pokok setelah pembayaran aktual; `komitmen_bunga = min(nominal_komitmen, sisa_kewajiban_bunga)`; `komitmen_pokok = min(max(nominal_komitmen - komitmen_bunga, 0), sisa_kewajiban_pokok)`. Bunga dialokasikan lebih dahulu, lalu sisanya ke pokok. Contoh tanpa pembayaran sebelumnya, sisa pokok Rp4.000.000 dan bunga Rp2.000.000 dengan komitmen Rp5.000.000 menghasilkan komitmen bunga Rp2.000.000 dan pokok Rp3.000.000.
10. Komitmen bukan pembayaran aktual: pencatatan janji tidak mengubah transaksi, baki debet, tunggakan, atau status **Bayar**. Status lunas dan tombol nonaktif hanya mengikuti transaksi aktual.

## 7. Status follow-up

Status berikut adalah rancangan awal dari istilah yang diberikan:

| Status | Cara ditetapkan | Makna |
|---|---|---|
| Belum dipanggil / No Call JT | Otomatis selama belum ada percobaan call | Belum pernah di-call pada siklus closing ini; tampil di antrean bila memenuhi jendela JT atau sudah overdue |
| NC — JT belum lewat | Dicatat petugas setelah percobaan | Belum berhasil tersambung dan JT belum lewat |
| NC — JT lewat | Dicatat petugas setelah percobaan | Belum berhasil tersambung dan JT sudah lewat |
| Janji bayar | Dicatat petugas | Petugas wajib mengisi tanggal janji dan nominal transfer; sistem menampilkan alokasi komitmen bunga/pokok |
| Bayar | Otomatis dari data transaksi | Pembayaran sudah memenuhi kebutuhan periode; tombol call dinonaktifkan |

Status “Bayar” harus bersumber dari transaksi, bukan hanya pilihan manual. Setiap percobaan tetap disimpan sebagai riwayat meskipun status terkini berubah.

### Status pembayaran

| Status | Aturan |
|---|---|
| Sudah bayar sesuai tanggal angsuran | Total tunggakan pada actual nol dan kebutuhan periode telah terpenuhi pada atau sebelum tanggal JT bulan actual. |
| Bayar lewat tanggal angsuran | Total tunggakan pada actual nol, tetapi pembayaran yang memenuhi kebutuhan baru terjadi setelah tanggal JT. |
| Bayar, masih kurang | Total tunggakan actual masih positif dan terdapat pembayaran setelah closing sampai actual. |
| Belum bayar | Total tunggakan actual masih positif dan tidak ada pembayaran pada rentang transaksi. |

Status pembayaran terpisah dari status follow-up (No Call, NC, dan Janji Bayar). Transaksi sebelum closing tidak dihitung sebagai transaksi periode; jika tidak ada transaksi setelah closing tetapi tunggakan actual nol, status tetap tidak ditandai sebagai terlambat.

## 8. Alur utama

1. Petugas membuka **Dev Report → CS Call**.
2. Halaman memuat closing terpilih dan tanggal as-of, lalu menampilkan cohort closing L/DP dengan pagination.
3. Baris diurutkan menurut jatuh tempo terdekat; rekening yang lewat JT dan belum memenuhi kewajiban diberi prioritas.
4. Petugas memilih **Call**. Modal menampilkan nama, nomor tujuan, tanggal JT, nominal kewajiban, pembayaran aktual, dan preview pesan.
5. Petugas memeriksa preview lalu memilih **Buka WhatsApp**. Aplikasi membuka chat dengan teks terisi; petugas tetap menekan tombol kirim di WhatsApp.
6. Setelah mencoba menghubungi, petugas mencatat hasil NC atau **Janji bayar**. Untuk janji bayar, petugas wajib memasukkan tanggal janji dan nominal komitmen. Sistem langsung menampilkan porsi bunga dan pokok sebelum disimpan; data tidak dapat disimpan jika salah satunya kosong atau tidak valid.
7. Sistem menyimpan waktu, petugas, hasil, dan siklus closing. Jika data transaksi aktual memenuhi kewajiban, status menjadi **Bayar** dan tombol Call tidak bisa dipakai lagi.
8. Tombol switch berganti antara **Rekap** (ringkasan per kantor) dan **Detail** (baris per rekening). Pola ikon, posisi, dan perilaku switch mengikuti `report_npl.php`; label aksesibel menjelaskan tampilan tujuan.

Klik **Buka WhatsApp** hanya mencatat bahwa chat dibuka, bukan bahwa pesan berhasil dikirim atau nasabah sudah dihubungi.

### Contoh preview pesan

> Halo Bapak/Ibu {nama}, kami dari {nama kantor} mengingatkan angsuran sebesar {nominal kewajiban} yang jatuh tempo pada {tanggal jatuh tempo}. Mohon konfirmasi rencana pembayarannya. Terima kasih.

Preview tidak memuat kolektibilitas, tunggakan historis, saldo tabungan, atau informasi internal lain. Format nama kantor, sapaan, dan isi final perlu disetujui pemilik proses.

## 9. Informasi halaman

### Filter

- Closing date
- Tanggal harian/as-of
- Kantor, Kankas, AO
- Minggu/rentang tanggal jatuh tempo
- Status follow-up
- Pencarian nama atau rekening

Kolek closing L/DP menjadi aturan cohort di backend, bukan filter yang dapat memperluas daftar ke kolek lain.

### Tampilan Rekap dan Detail

- **Rekap** menampilkan jumlah rekening dan ringkasan nominal kewajiban/komitmen menurut status follow-up. Memilih status pada Rekap membuka Detail dengan status tersebut sebagai filter.
- Rekap per kantor menampilkan **Target Collection** (NOA, Call, % Call), **Not Contacted (NC)** (NOA, OS), **Promise to Pay (PTP)** (NOA, OS, nominal janji, Promise Kept, Broken Promise to Pay), dan rekening yang sudah membayar sejak closing (NOA, OS actual, pokok, bunga, total bayar).
- **NOA** berarti jumlah rekening; **OS** berarti outstanding balance atau total baki debet actual.
- **Detail** menampilkan antrean **No Call JT** dan rekening berdasarkan filter status. Rekening yang sudah di-call tetap dapat dilihat di Detail untuk pemantauan, meski tidak lagi muncul di antrean No Call JT.
- Tombol switch mengikuti pola `reportNplViewSwitch` pada Report NPL: satu tombol ikon menukar dua tampilan, memberi nama tampilan berikutnya melalui `title` dan `aria-label`, serta menjaga filter yang masih relevan.

### Kolom daftar

- Nama debitur dan nomor rekening
- Nama produk
- Kankas/AO
- Nomor HP
- Kolek closing
- Tanggal jatuh tempo dan sisa hari/terlambat
- Kewajiban angsuran
- Total pembayaran sejak closing, dengan rincian pokok, bunga, dan tanggal transaksi terakhir; beberapa transaksi dijumlahkan.
- Baki debet actual sebagai nilai utama, dengan baki debet closing sebagai pembanding.
- Sisa kebutuhan bayar
- Status saldo tabungan; nominalnya hanya untuk pengguna berizin RBAC.
- Nominal komitmen terakhir beserta alokasi bunga/pokok
- Status follow-up
- Tombol Call

Tabel memiliki loading, error, data kosong, dan nomor HP tidak tersedia. Filter dan pagination harus benar-benar memengaruhi query.

## 10. Data follow-up konseptual

Simpan satu kasus per rekening dan siklus closing, serta banyak percobaan call per kasus. Nama tabel dan kolom final ditentukan setelah validasi skema.

```mermaid
erDiagram
    CS_CALL_CASE ||--o{ CS_CALL_ATTEMPT : has
    CS_CALL_CASE {
        bigint id PK
        string no_rekening
        date closing_date
        date tgl_jatuh_tempo
        string status_terkini
        datetime updated_at
    }
    CS_CALL_ATTEMPT {
        bigint id PK
        bigint case_id FK
        string employee_id
        datetime attempted_at
        string outcome
        date promised_payment_date
        decimal promised_amount
        decimal promised_interest_amount
        decimal promised_principal_amount
        string note
    }
```

Identitas nasabah, nomor HP, nominal, dan pembayaran dibaca dari sumber kredit; jangan menyalin data tersebut ke log jika tidak diperlukan. Terapkan binding parameter, scope kantor sesuai akses pengguna, dan audit perubahan status.

## 11. Kriteria penerimaan

- Daftar hanya memuat rekening dari closing terpilih dengan kolek closing L atau DP, tanpa duplikasi rekening.
- Rekening yang hanya ada di harian tidak muncul.
- Pembayaran dan kewajiban ditampilkan sesuai tanggal as-of dan helper angsuran yang sama dengan Search Debitur.
- Tombol Call nonaktif jika kewajiban periode sudah terpenuhi atau nomor HP tidak bisa dipakai; alasan tampil jelas.
- JT bulanan pada bulan actual dibatasi rentang `closing_date < tanggal angsuran <= actual_date`; closing 30 November dan actual 2 Desember hanya menghasilkan JT 1–2 Desember.
- Data yang tampil berasal dari snapshot actual: baki debet, hari menunggak, tunggakan pokok/bunga, kolektibilitas, dan alamat. Kolektibilitas closing L/DP tetap menjadi syarat cohort.
- Daftar dan filter minggu JT tidak mengambil tanggal angsuran di luar rentang closing sampai actual.
- Pada kewajiban pokok Rp4.000.000, bunga Rp2.000.000, dan komitmen Rp5.000.000, modal menampilkan komitmen bunga Rp2.000.000 dan pokok Rp3.000.000 sebelum simpan.
- Status **Janji bayar** wajib menyimpan tanggal janji (contoh: tanggal 5) dan nominal komitmen; form menolak simpan jika tanggal atau nominal belum valid.
- Menyimpan komitmen tidak menambah transaksi aktual dan tidak mengubah status menjadi **Bayar**.
- Tombol switch menukar Rekap dan Detail seperti Report NPL, termasuk label aksesibel untuk tampilan berikutnya.
- Produk kredit pegawai internal tidak muncul di daftar maupun rekap; saldo tabungan tersambung ke rekening tabungan, statusnya terlihat, dan nominalnya hanya terlihat untuk pengguna berizin.
- Preview menampilkan nilai yang sesuai dengan baris; tautan WhatsApp meng-encode pesan dan nomor dengan benar, tidak mengirim otomatis.
- Rekap per kantor menampilkan jumlah rekening target, jumlah dan persentase rekening yang sudah di-call, NC, PTP, Promise Kept, Broken Promise, serta pembayaran pokok/bunga sejak closing.
- Pembayaran sejak closing dijumlahkan per rekening; tanggal pada detail adalah tanggal transaksi terakhir.
- Hasil dan riwayat follow-up tetap ada setelah reload serta dibatasi ke kantor/akses pengguna.
- Pengguna tanpa izin ditolak oleh route dan endpoint meskipun membuka URL secara langsung.
- Halaman berfungsi dengan pagination, pencarian, viewport sempit, dan tema terang/gelap.

## 12. Keputusan implementasi

1. Nominal PTP disimpan penuh. Alokasi bunga lalu pokok dibatasi sisa kewajiban; selisih yang melebihi kewajiban tetap tercatat sebagai nominal janji.
2. Nomor WhatsApp memakai `telpon_nasabah.no_telp` jika CS pernah memperbaruinya; jika belum, gunakan `nominatif.hp` dari snapshot harian, lalu snapshot closing.
3. Menu mengikuti RBAC Dev Report untuk `can_view`, `can_create`, dan `can_update`.
4. Preview WhatsApp tahap awal memakai teks pengingat standar yang dapat diperiksa dan tidak dikirim otomatis.
5. Rekap menampilkan total closing L/DP, No Call JT, NC, PTP menunggu, PTP Kept, Broken PTP, dan total nominal janji; filter kantor/Kankas/AO tetap mengikuti pilihan halaman.

## 13. Implementasi dan validasi

Menu, API, izin RBAC, rekap/detail, nomor telepon, preview WhatsApp, dan pencatatan PTP sudah dibuat. Sebelum digunakan, jalankan `database/cs_call.sql` pada database DPK. Jika tabel `telpon_nasabah` sudah ada, pastikan kolom `no_rekening` dan `no_telp` cocok dengan controller sebelum migrasi dipakai.
