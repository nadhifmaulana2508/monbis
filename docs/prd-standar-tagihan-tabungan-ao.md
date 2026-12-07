# PRD — Standar Tagihan Bulanan, Tabungan, dan AO Kredit Lintas Menu

**Status:** Draf acuan implementasi lintas-menu | **Tanggal:** 5 Desember 2026
**Cakupan:** Menu kredit/debitur yang menampilkan kewajiban angsuran, saldo tabungan, status kecukupan saldo, atau AO Kredit.

## 1. Ringkasan

Beberapa menu MONBIS belum menampilkan kewajiban tagihan bulanan, saldo akhir tabungan, dan status tabungan dengan aturan yang sama. Nama AO juga dapat kosong atau keliru ketika nilai `nominatif.kode_group2` sebenarnya merujuk ke `ao_kredit.id_peg`, bukan `ao_kredit.kode_group2`. Perbedaan query dan perhitungan setelah cleansing membuat angka untuk satu rekening berpotensi berbeda antar-menu.

Dokumen ini menetapkan satu kontrak data dan aturan hitung yang bisa diterapkan bertahap. `Search Debitur` menjadi acuan perilaku yang diminta; perhitungan bulanan memakai helper yang sudah ada, `LoanInstallmentHelper`. API menjadi sumber hasil hitung; halaman menampilkan nilai yang sama dan tidak menghitung ulang status di JavaScript.

## 2. Masalah, tujuan, dan batas

### Masalah

- Tidak semua menu menampilkan kewajiban bulanan, saldo akhir tabungan, dan status kecukupan saldo.
- Ada menu yang memakai status lama `Aman/Belum Aman` dengan ambang berbeda dari `Search Debitur`.
- Status `Search Debitur` saat ini dihitung di browser, sehingga aturan dapat berbeda dari API atau halaman lain.
- Join AO yang hanya memakai `kode_group2` gagal ketika data hasil cleansing menyimpan `id_peg` pada `nominatif.kode_group2`.
- Join satu-ke-banyak dapat menggandakan baris/total jika tabel referensi tidak unik.

### Tujuan

1. Untuk rekening, tanggal data, dan basis nominal yang sama, semua menu dalam cakupan menampilkan angka kewajiban dan status tabungan yang sama.
2. Menggunakan `tabungan.saldo_akhir` sebagai nilai saldo, melalui hubungan rekening tabungan debitur.
3. Menemukan nama AO dengan mencocokkan `nominatif.kode_group2` terhadap `ao_kredit.kode_group2` **atau** `ao_kredit.id_peg`, dengan kantor yang sesuai.
4. Menjaga hak akses nominal tabungan per menu dengan checklist RBAC yang default-nya tidak dicentang; nilai mentah tidak bocor melalui API atau export.
5. Menyediakan checklist yang dapat dipakai saat menu lain ditambahkan ke batch.

### Di luar cakupan

- Mengubah skema bisnis `ao_kredit`, tabel snapshot, atau rumus produk tanpa verifikasi sumber data dan persetujuan aturan bisnis.
- Menyamakan label status transaksi kredit seperti OTP, Flow PAR, atau Recovery NPL dengan status tabungan.
- Mengubah angka, cakupan data, filter, pagination, export, atau RBAC menu yang tidak masuk batch implementasi.
- Menetapkan target performa tanpa pengukuran.

## 3. Kondisi saat ini yang ditemukan di source

| Menu / backend | Perilaku saat ini | Implikasi untuk penyelarasan |
|---|---|---|
| Search Debitur — `pages/search_debitur.php`, `FlowParController::searchDebiturKredit` | Memakai `LoanInstallmentHelper`; saldo dibaca dari `tabungan.saldo_akhir` melalui `norek_tabungan`. UI membentuk kebutuhan saldo dari tunggakan dan tagihan bulanan sesuai aturan tanggal jatuh tempo. Akses nominal memakai RBAC. | Jadi acuan perilaku yang terlihat pengguna, tetapi status sebaiknya dipindahkan ke API agar hasilnya tidak dihitung ulang di halaman. |
| Migrasi Bucket SC — `BucketFeController::getMigrasiDetail` | Sudah memakai helper tagihan, saldo `saldo_akhir`, status `Saldo cukup/Saldo kurang`, dan lookup AO untuk `kode_group2`/`id_peg`. Nilai saldo dapat disembunyikan menurut permission. | Pertahankan konsepnya; pastikan kontrak field, status data kosong, due date, dan join sama dengan standar ini. |
| CS Call — `CsCallController` | Sudah membaca `saldo_akhir` dan memakai helper tagihan. Status internalnya `SUFFICIENT`, `INSUFFICIENT`, atau `UNAVAILABLE`. | Map status API ke label tampilan yang seragam; jangan mengubah arti status transaksi CS Call. |
| Menu Repayment Rate dan menu kredit terkait — `RepaymentRateController`, `KreditController` | Sebagian status tabungan memakai perbandingan seperti saldo × 1,5% terhadap tunggakan dan label `Aman/Belum Aman`. | Kandidat migrasi; formula ini berbeda dari acuan Search Debitur dan tidak boleh dianggap setara tanpa migrasi aturan. |

Referensi source utama: [Search Debitur](../pages/search_debitur.php), [LoanInstallmentHelper](../api/helpers/LoanInstallmentHelper.php), [FlowParController](../api/controllers/FlowParController.php), [BucketFeController](../api/controllers/BucketFeController.php), [CsCallController](../api/controllers/CsCallController.php), [RepaymentRateController](../api/controllers/RepaymentRateController.php), dan [KreditController](../api/controllers/KreditController.php).

## 4. Kontrak data kanonis

Semua API menu dalam batch harus menyediakan field dengan arti yang sama. Nama properti boleh dipetakan untuk kompatibilitas UI lama, tetapi nilai dan sumbernya harus sama.

| Field kanonis | Sumber / arti |
|---|---|
| `kewajiban_angsuran_pokok` | Pokok tagihan untuk satu rekening pada bulan `harian_date`, dari `LoanInstallmentHelper`. |
| `kewajiban_angsuran_bunga` | Bunga tagihan untuk bulan yang sama, dari helper yang sama. |
| `kewajiban_angsuran` | Jumlah pokok dan bunga tagihan bulanan. |
| `saldo_tabungan` | `tabungan.saldo_akhir` dari rekening yang dirujuk `nominatif.norek_tabungan`; nominal hanya dikirim/ditampilkan bila checklist RBAC `can_view_savings` untuk menu dan scope terkait dicentang. Default permission adalah `false`. |
| `status_tabungan` | Status hasil perbandingan saldo dengan kebutuhan saldo; dihitung di backend. Nilai tampilan kanonis: `Saldo cukup`, `Saldo kurang`, atau `Data tabungan tidak tersedia`. |
| `kebutuhan_saldo` | Tunggakan pokok + bunga, ditambah tagihan bulanan bila jatuh tempo bulan berjalan belum tiba. Nilai ini boleh dipakai internal untuk menghitung status; kirim ke UI hanya bila memang dibutuhkan dan diizinkan. |
| `nama_ao` | Nama AO dari lookup `ao_kredit` dengan kantor dan pencocokan `kode_group2` atau `id_peg`. |

## 5. Aturan bisnis yang menjadi acuan

### 5.1 Tagihan bulanan

- Periode tagihan adalah bulan dari `harian_date`; tanggal diproses sebagai awal bulan.
- Input pinjaman mengikuti data nominatif: `jml_pinjaman`, `jml_angsuran`, `suku_bunga_per_tahun`, `type_kredit`, dan `tgl_realisasi`.
- Semua menu memakai `LoanInstallmentHelper::calculateMonthlyBill`; tidak membuat rumus lokal baru di PHP atau JavaScript.
- Tagihan bernilai nol jika data pokok/tenor tidak valid, periode masih bulan realisasi, periode di luar tenor, atau input tanggal tidak dapat dibaca.
- Mapping tipe kredit yang sudah ada di helper menjadi mapping acuan awal: `100`, `310`, `350` flat; `200`, `320` declining; `300` bullet flat; `500` bullet effective; `700`, `710` annuity effective; tipe yang belum dikenal memakai fallback flat yang sudah ada. Perubahan mapping harus menjadi keputusan bisnis terpisah dan diuji terhadap rekening contoh.

### 5.2 Kebutuhan saldo dan status

- Tunggakan dihitung dari komponen pokok dan bunga; nilai negatif tidak menurunkan kebutuhan saldo di bawah nol.
- Ikuti aturan tanggal jatuh tempo yang dipakai Search Debitur: sebelum jatuh tempo, kebutuhan saldo mencakup tunggakan ditambah tagihan bulanan; setelah jatuh tempo, kebutuhan mencakup tunggakan saja karena tagihan jatuh tempo diharapkan tercermin pada tunggakan snapshot.
- `Saldo cukup` jika saldo yang tersedia sama dengan atau lebih besar dari kebutuhan saldo; selain itu `Saldo kurang`.
- Rekening tabungan yang tidak terhubung, saldo snapshot tidak tersedia, atau saldo bukan angka menghasilkan `Data tabungan tidak tersedia`, bukan otomatis dianggap saldo nol. Jika ada baris tabungan dengan saldo numerik nol, status tetap dihitung sebagai saldo tersedia.
- Backend mengembalikan status final. Frontend hanya menampilkan status dan tidak menghitung ulang dari `saldo_tabungan`.
- Perilaku due date perlu dicocokkan dengan contoh data bisnis sebelum batch pertama: source saat ini menerima format tanggal penuh maupun hari-bulan, dan menu berbeda dapat menggunakan helper due-date yang berbeda.

### 5.3 Snapshot saldo tabungan

- Hubungkan pinjaman melalui `norek_tabungan` ke `tabungan.no_rekening`; jangan menganggap nomor rekening kredit sama dengan nomor rekening tabungan.
- Gunakan saldo akhir yang sepadan dengan tanggal snapshot laporan jika tabel menyediakan snapshot per tanggal.
- Source saat ini pada beberapa menu menggabungkan `tabungan` hanya berdasarkan nomor rekening. Grain dan tanggal efektif tabel `tabungan` belum didokumentasikan di repo; sebelum implementasi batch, verifikasi skema serta pastikan query mengambil satu saldo yang benar untuk tanggal laporan.
- Join tabungan tidak boleh menggandakan rekening kredit. Jika tabel dapat memuat lebih dari satu baris per rekening/periode, tetapkan pemilihan snapshot sebelum rollout.

### 5.4 Lookup AO Kredit

- Nilai sumber dari nominatif adalah `kode_group2`; nilai itu harus dicocokkan sebagai string terhadap `ao_kredit.kode_group2` atau `ao_kredit.id_peg`.
- Cocokkan kantor nominatif dengan `ao_kredit.kode_kantor` setelah normalisasi string kode kantor (termasuk leading zero). Jangan mengubah kode pegawai atau group menjadi angka.
- Gunakan `LEFT JOIN`/lookup setara agar data debitur tetap muncul walaupun AO belum terpetakan.
- Pilih satu mapping secara deterministik: kantor yang sama lebih dulu; di kantor yang sama, kecocokan `kode_group2` lalu `id_peg`; mapping global hanya sebagai fallback bila memang tersedia. Jika beberapa baris memiliki prioritas sama, tandai sebagai data ambigu dan jangan menggandakan rekening/total.
- Jika tidak ada mapping, tampilkan `-` atau label `AO belum terpetakan`; jangan menampilkan `kode_group2` sebagai nama AO.

## 6. RBAC dan tampilan

- Pertahankan permission existing pada setiap menu; jangan menyimpulkan akses dari menu lain.
- `can_view_savings` adalah izin nominal per menu dan scope RBAC yang didukung (pegawai, jabatan, divisi); checkbox selalu tidak dicentang secara default.
- Permission yang tidak ada, bernilai `NULL`, atau belum pernah disetel diperlakukan sebagai `false`. Tanpa grant eksplisit, nominal saldo tidak muncul di UI, detail, total/rekap, export, atau elemen tersembunyi; API tidak mengirim nominalnya.
- Sebelum rollout, audit grant lama. Set default atau grant yang sifatnya luas ke `false`; pertahankan hanya grant eksplisit yang memang disetujui untuk menu dan scope tersebut.
- Status tabungan tidak mensyaratkan nominal ditampilkan. Jika akses halaman mengizinkan status, backend menghitungnya dengan saldo internal dan mengirim status saja; jika status tidak diizinkan, hilangkan status juga.
- Jangan mengirim angka rahasia hanya agar frontend dapat menghitung status.
- Nilai tagihan bulanan dan komponen pokok/bunga mengikuti permission data kredit pada menu tersebut.
- Filter, pagination, hitungan total, dan export harus memakai query/source data yang sama dengan tabel agar angka ringkas dan detail tidak berbeda.

## 7. Pola implementasi lintas-menu

1. **Audit menu:** catat route, file PHP, endpoint/controller, field snapshot, nama kolom saldo, join AO, rumus, RBAC, export, dan bentuk pagination.
2. **Konsolidasikan aturan:** gunakan helper tagihan existing; tambahkan helper status/due-date bersama setelah kontrak bagian 5 dikonfirmasi. Hindari perhitungan status di JS.
3. **Rapikan data access:** pastikan satu row per rekening, binding parameter untuk filter, join `ao_kredit` dengan kedua key, scope kantor, dan saldo snapshot yang benar.
4. **Adaptasi API/UI:** pertahankan route/field yang dibutuhkan caller lama; tambahkan field kanonis dan render label/status sama. Nilai saldo tetap mengikuti RBAC.
5. **Rollout bertahap:** mulai dengan Search Debitur sebagai baseline, lalu Migrasi Bucket SC dan CS Call sebagai pemeriksaan parity. Menu Repayment Rate/Kredit menjadi kandidat berikutnya setelah formula `Aman/Belum Aman` diganti dengan aturan yang disepakati.
6. **Checklist setiap menu:** nilai rekening yang sama, tanggal yang sama, basis yang sama, status data kosong, join AO, export, RBAC, pagination, dan tampilan desktop/mobile.

Menu lain hanya masuk batch setelah route dan sumber datanya diperiksa. Perubahan komponen/helper bersama dapat memengaruhi semua caller, sehingga daftar caller harus dicari sebelum mengubah kontrak helper.

## 8. Kriteria penerimaan

- [ ] Untuk rekening dan `harian_date` yang sama, pokok, bunga, dan total tagihan bulanan identik pada semua menu dalam batch.
- [ ] Nilai tagihan sesuai mapping `type_kredit`, masa tenor, bulan realisasi, dan batas akhir tenor.
- [ ] Status kecukupan menggunakan aturan due date dan kebutuhan saldo yang sama di API; browser tidak menghasilkan status berbeda.
- [ ] Saldo nol yang valid dibedakan dari rekening tabungan/snapshot yang tidak tersedia.
- [ ] Join AO berhasil saat `kode_group2` cocok dan saat nilai `nominatif.kode_group2` justru cocok ke `ao_kredit.id_peg`.
- [ ] Join AO mempertahankan baris tanpa AO, menghormati kantor, dan tidak menggandakan rekening, row count, atau total.
- [ ] User tanpa izin nominal tidak menerima `saldo_tabungan` dalam response atau export; hak akses tiap menu tetap diuji positif dan negatif.
- [ ] Checkbox `can_view_savings` tidak dicentang pada menu/scope tanpa grant; permission kosong atau `NULL` menghasilkan nominal tersembunyi pada UI, response API, dan export.
- [ ] Grant eksplisit pada satu menu tidak membuka nominal pada menu lain; grant eksplisit menampilkan nominal hanya pada menu/scope tersebut.
- [ ] Filter tanggal/kantor/AO, pagination, total, dan export konsisten dengan baris yang ditampilkan.
- [ ] Perilaku diperiksa untuk tanggal jatuh tempo sebelum/pada/setelah tanggal laporan, rekening tanpa tunggakan, tunggakan pokok/bunga, dan data snapshot kosong.

## 9. Keputusan yang harus dikunci sebelum implementasi batch

1. **Tanggal saldo:** apakah `tabungan.saldo_akhir` adalah saldo snapshot per `harian_date`, atau saldo terbaru tanpa histori? Source repo belum cukup untuk memastikan grain tabel.
2. **Missing mapping:** konfirmasi label status saat rekening tabungan atau AO tidak ditemukan. Dokumen mengusulkan `Data tabungan tidak tersedia` dan `AO belum terpetakan` agar tidak menyamarkan data hilang sebagai nol.
3. **Jatuh tempo:** verifikasi dengan contoh rekening bisnis bahwa setelah tanggal jatuh tempo, tagihan bulan berjalan tidak ditambahkan lagi karena sudah masuk tunggakan snapshot.
4. **Tipe kredit:** mapping existing menjadi baseline; konfirmasi kode yang fallback flat sebelum rollout ke menu tambahan.
5. **Status vs nominal:** status boleh tampil tanpa nominal sesuai akses menu; implementasi tetap menghitung status di backend tanpa mengirim nominal.
6. **Grant RBAC lama:** audit grant `can_view_savings` sebelum rollout; cabut grant bawaan/luas dan pertahankan hanya akses eksplisit yang memang disetujui.

## 10. Pengukuran hasil

Keberhasilan utama adalah parity angka: untuk data contoh yang sama, semua menu batch menghasilkan nilai tagihan, saldo, status, dan nama AO yang sama. Waktu response dapat dicatat saat implementasi, tetapi dokumen ini tidak menetapkan target latency sebelum ada baseline pengukuran.
