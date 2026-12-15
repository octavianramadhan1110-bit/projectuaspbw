# Panduan Persiapan Presentasi & Tanya Jawab Dosen — WB Adventure

Dokumen ini berisi alur penyampaian presentasi, skenario live demo 4 role, dan bank pertanyaan yang paling sering diajukan dosen penguji beserta jawaban teknis yang sesuai langsung dengan implementasi kode.

---

## 1. Poin Pembuka Presentasi (2 Menit)

- **Nama Sistem:** **WB Adventure** — Aplikasi Web Penyewaan & Penjualan Logistik Perlengkapan Outdoor berbasis Laravel.
- **Masalah yang Diselesaikan:**
  1. Pencatatan manual rentan bentrok stok (*double booking*) di tanggal pendakian yang sama.
  2. Hitungan sewa harian sering rancu antara kalender vs **24 jam penuh**.
  3. Perlu pemisahan jelas antara **alat sewa** (harus kembali + jaminan KTP) dan **logistik beli putus** (seperti Gas Portabel, Hand Warmer, Emergency Blanket).
  4. Pemilik usaha (**Owner**) butuh ringkasan omzet masuk, piutang, dan performa alat untuk keputusan restock.
- **Arsitektur & Pemisahan Role (RBAC):**
  - **Pelanggan:** Katalog, keranjang AJAX, checkout 24 jam, upload/CRUD bukti transfer, riwayat pesanan.
  - **Kasir:** Verifikasi pembayaran, input order walk-in/WA, serah terima + jaminan KTP, pengembalian + denda otomatis, cetak struk thermal 58mm.
  - **Admin:** CRUD inventaris alat (sewa/jual), kategori, akun user, serta pengaturan rekening, QRIS, DP minimal, dan skema denda.
  - **Owner:** Dashboard KPI eksekutif, grafik tren omzet (Chart.js), kontribusi kategori, performa alat, laporan & export CSV.

---

## 2. Skenario Live Demo Berurutan (5–7 Menit)

1. **Beranda Publik (`/`):**
   - Tunjukkan 8 kategori & katalog 37 item dengan foto asli dari `public/images/alat/`.
   - Pilih 1 alat sewa (mis. *Tenda Kapasitas 2 Orang*) dan 1 item beli putus (mis. *Gas Portabel*) → klik `+ Sewa` / `+ Beli` (AJAX tanpa reload).
2. **Checkout Pelanggan (`/booking`):**
   - Login sebagai Pelanggan → atur Tanggal Ambil, Tanggal Kembali, dan **Janji Jam Pengambilan** (perhatikan durasi otomatis `X hari (Y jam)`).
   - Klik **Konfirmasi Pesanan** → masuk ke `/booking/{id}` → upload bukti bayar DP.
3. **Operasional Kasir (`/kasir/dashboard` → `/kasir/transaksi/{id}`):**
   - Login sebagai Kasir → buka transaksi tadi → klik thumbnail bukti bayar → klik **Terima**.
   - Lakukan **Serah Terima Alat** (isi jaminan KTP & pelunasan sisa jika bayar di counter) → status jadi `Sedang Disewa` (stempel waktu `[Serah Terima - ...]` tercatat).
   - Buka `/kasir/pengembalian` → proses pengembalian → tampilkan **Struk Thermal 58mm** (`/kasir/transaksi/{id}/struk`).
4. **Panel Admin (`/admin/alat` & `/admin/pengaturan`):**
   - Tunjukkan pembedaan jenis item **Sewa** vs **Beli Putus** dan pengaturan dinamis (rekening, QRIS, minimal DP, denda).
5. **Panel Owner (`/owner/dashboard` & `/owner/laporan`):**
   - Tunjukkan filter periode (`Mingguan`, `Bulanan`, `Tahunan`, `Semua Waktu`), grafik omzet, donut kategori, serta tombol **Export CSV** & **Cetak Laporan**.

---

## 3. Daftar Pertanyaan Dosen & Jawaban Teknis

### Q1: Bagaimana sistem mencegah bentrok stok (*double booking*) jika 2 pelanggan memesan alat yang sama?
**Jawaban:**
Di `App\Models\Equipment::activeBookedQuantities()`, sistem menghitung jumlah unit yang sedang tertahan pada rentang tanggal yang beririsan (`start_date < end AND end_date > start`) hanya untuk booking berstatus aktif (`pending`, `confirmed`, `ongoing`), sedangkan status `completed` dan `cancelled` otomatis membebaskan stok. Validasi stok ini dijalankan ulang saat pelanggan konfirmasi pesanan (`CustomerDashboardController::storeBooking`) dan saat kasir membuat transaksi manual (`KasirDashboardController::storeBooking`).

### Q2: Bagaimana sistem membedakan barang yang disewa dan barang habis pakai (jual putus) seperti Gas Portabel?
**Jawaban:**
Di tabel `equipment` dan `booking_items` terdapat kolom `type` dengan nilai `sewa` (`Equipment::TYPE_SEWA`) atau `jual` (`Equipment::TYPE_JUAL`).
- **Harga:** Item `sewa` dikalikan `total_days`; item `jual` (mis. `Gas Portabel`, `hand warmer`, `Emergency Blanket`) hanya dibayar 1× (`harga × qty`).
- **Stok:** Stok item `jual` berkurang permanen untuk booking yang tidak dibatalkan.
- **Alur Kasir:** Jika seluruh item dalam booking bertipe `jual`, kasir tidak perlu menginput tanggal kembali maupun jaminan KTP, dan saat serah terima statusnya langsung menjadi `completed` (*Selesai*) tanpa masuk antrean pengembalian.

### Q3: Bagaimana cara kerja hitungan sewa dan denda berbasis 24 jam penuh?
**Jawaban:**
- Saat checkout (Pelanggan maupun Kasir), user mengisi **Janji Jam Pengambilan (`jam_sewa`)**. Di JavaScript (`customer.js` / `kasir.js`) durasi dihitung dalam kelipatan blok 24 jam (`Math.ceil(selisihJam / 24)`).
- Saat barang diambil di basecamp (`KasirDashboardController::handoverBooking`), sistem mencatat stempel waktu aktual `[Serah Terima - dd/mm/YYYY HH:ii]` pada `bookings.notes`.
- Saat pengembalian (`KasirDashboardController::calculate24HourLateDays`), batas kembali dihitung dari `start_date + jam aktual serah terima + (total_days × 24 jam)`. Jika melewati batas tersebut, keterlambatan dihitung `ceil(menit_telat / 1440)` hari × tarif denda dari pengaturan Admin (`Setting::calculateLateFee`).

### Q4: Mengapa `jam_sewa` dan log serah terima disimpan di `bookings.notes`, bukan menambah kolom baru?
**Jawaban:**
Agar struktur migrasi database (`bookings`) tetap stabil, kompatibel dengan seluruh query yang sudah ada, dan tidak memecah skema tabel yang sudah disepakati. Data terstruktur dengan pola tetap (`Jam Ambil: HH:ii` dan `[Serah Terima - dd/mm/YYYY HH:ii]`) lalu dibaca melalui helper parser (`parseBookingNotes()`).

### Q5: Bagaimana keamanan akses antar role dan penanganan error `419 Page Expired`?
**Jawaban:**
- **RBAC:** Setiap route internal dilindungi middleware `auth` dan `role:...` (`App\Http\Middleware\RoleMiddleware`). Jika user mencoba mengakses route role lain, sistem mengembalikan `403`.
- **Login Spesifik:** `AuthController@login` mengecek email lebih dulu baru `Hash::check()` password, sehingga pesan error tepat sasaran di field yang salah.
- **Anti-419:** Di `app/Exceptions/Handler.php`, `TokenMismatchException` (saat token CSRF kedaluwarsa) ditangkap dan langsung me-redirect user ke `/login` dengan pesan ramah alih-alih menampilkan layar error mentah.

### Q6: Mengapa keranjang belanja disimpan di Session, bukan di tabel database?
**Jawaban:**
Karena keranjang bersifat sementara sebelum pelanggan mengonfirmasi pesanan. Menyimpan keranjang di Session (`session('keranjang')`) membuat interaksi `+ Sewa` / `-` di Beranda sangat cepat via AJAX (`POST /booking/sync`) tanpa mengotori tabel database dengan data yang belum tentu di-checkout.

### Q7: Bagaimana mekanisme mencegah pelanggan iseng mem-booking lalu membatalkan berulang kali untuk mengunci stok?
**Jawaban:**
Di `CustomerDashboardController::cancelBooking()`, sistem membatasi pembatalan mandiri oleh pelanggan maksimal **3 kali per hari** per akun. Selain itu, setelah pelanggan mengunggah bukti bayar, tombol edit pesanan dan pembatalan mandiri dikunci dan harus melalui verifikasi Kasir.

### Q8: Bagaimana format cetak struk thermal dan laporan Owner dibuat tanpa library PDF eksternal?
**Jawaban:**
Menggunakan CSS `@media print` murni:
- **Struk Kasir (`kasir/receipt.blade.php` + `kasir.css`):** Memakai `@page { size: 58mm auto; margin: 0; }`, menyembunyikan sidebar/tombol (`.no-print`), dan mengatur lebar struk `58mm` dengan font monospace agar langsung pas di printer thermal gulung.
- **Laporan Owner (`owner/report.blade.php` + `owner.css`):** Menggunakan `@media print` dengan format kop surat resmi dan kolom tanda tangan Owner, serta fitur **Export CSV** (`OwnerDashboardController@exportCsv`) dengan BOM UTF-8 agar rapi saat dibuka di Microsoft Excel.

---

## 4. Tips Singkat Saat Ditanya Dosen
- Selalu kaitkan jawaban dengan **alur bisnis nyata** (basecamp outdoor: jaminan KTP, DP minimal, hitungan 24 jam, barang habis pakai vs alat sewa).
- Jika diminta menunjukkan kode, arahkan langsung ke file utamanya sesuai tabel di `DOCS_ALUR_KODE.md` (mis. `Equipment.php` untuk stok, `CustomerDashboardController.php` untuk checkout, `KasirDashboardController.php` untuk 24 jam & verifikasi, `OwnerDashboardController.php` untuk KPI & grafik).
