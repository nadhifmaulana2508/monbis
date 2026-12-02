# Panduan UI/UX Monbis

Pakai dokumen ini saat mengubah tampilan halaman Monbis. Jika user menandai atau menyebut `ui-ux.md`, baca panduan ini sebelum mengedit dan gunakan aturan yang sama di halaman terkait.

## Arah visual

- ENERGY 1/3: tenang dan berfokus pada angka operasional.
- RHYTHM 2/3: kelompokkan KPI rapat; beri jeda lebih jelas antarbagian dan chart.
- MOTION 1/3: tanpa animasi dekoratif; gerak hanya untuk loading atau respons kontrol.
- Gunakan pola komponen shadcn/ui sebagai referensi: hirarki jelas, kontrol sederhana, fokus keyboard terlihat, dan pemisahan lewat border.
- Halaman PHP tetap memakai PHP, HTML, Tailwind, dan CSS yang sudah ada. Jangan menambahkan React atau dependency baru hanya untuk meniru shadcn.
- Gunakan Geist Sans lokal dari `assets/fonts/geist-sans-variable.woff2` untuk tipografi halaman; fallback ke system UI, Segoe UI, dan Roboto. Jangan memuat font dari CDN. Pertahankan identitas warna Monbis: slate untuk struktur, biru untuk aksi utama, merah untuk risiko, dan hijau untuk perbaikan atau arus masuk.
- Utamakan permukaan datar. Panel memakai border slate tipis, radius kecil sekitar 6px, dan tanpa bayangan besar. Kontrol memakai radius 4–6px.
- Ikon hanya untuk aksi atau status yang jelas. Gunakan tombol ikon tanpa kotak warna dekoratif; sediakan `aria-label`, `title`, dan focus ring.
- Gunakan kalimat singkat, sentence case, dan label yang mudah dipindai. Hindari caption kecil berhuruf kapital penuh jika bukan label tabel.

## Layout dan data

- Susun konten sesuai pekerjaan halaman. KPI, chart, tabel, dan filter hanya ditampilkan jika membantu keputusan yang dibuat user.
- Pakai jarak yang rapat untuk elemen yang berhubungan dan jarak lebih besar antarbagian. Jangan menyeragamkan semua padding dan gap.
- Warna status harus menjelaskan makna data. Jangan memakai warna atau badge sebagai hiasan.
- Pertahankan keadaan loading, error, dan kosong dengan pesan yang menyebut data/aksi yang relevan.
- Pada layar sempit, cegah overflow; kontrol dapat turun baris dan tabel memakai scroll yang terkendali.
- Jangan mengubah perhitungan, sumber data, filter, atau perilaku export saat tugas hanya meminta UI.

## Tema gelap

- Tema terang adalah default.
- Toggle tema saat ini hanya tersedia untuk pegawai dengan `id_peg` `102-119`; simpan preferensinya terpisah dari key user lain.
- Pertahankan kontras teks, border, input, chart, dropdown, loading, dan empty state saat tema gelap aktif.
- Jangan menggunakan preferensi tema sebagai kontrol akses atau sebagai pengganti RBAC.

## Saat mengubah halaman

1. Baca file halaman, komponen yang di-include, CSS bersama, dan script yang mengisi datanya.
2. Ikuti komponen dan token yang sudah tersedia; hindari membuat sistem duplikat.
3. Batasi perubahan ke halaman dan komponen yang diperlukan, lalu pertahankan perubahan lain di working tree.
4. Periksa desktop dan viewport sempit, fokus keyboard, overflow, loading/error/kosong, dan kedua tema bila halaman mendukungnya.
5. Jalankan verifikasi yang sesuai dengan file yang diubah dan tinjau diff sebelum melaporkan hasil.
