# Panduan Persiapan Presentasi & Tanya Jawab Dosen — WB Adventure

Dokumen ini berisi checklist teknis sebelum presentasi, alur penyampaian, skenario data dummy & live demo 4 role, serta bank pertanyaan yang paling sering diajukan dosen penguji beserta jawaban teknis sesuai kode aplikasi versi final.

---

## 1. Checklist Teknis Sebelum Demo

Jalankan checklist ini 10 menit sebelum presentasi dimulai agar tidak ada kendala teknis di depan dosen:
1. **Layanan Server:** Pastikan MySQL dan Apache/PHP di Laragon aktif.
2. **Storage Link Gambar Upload (QRIS & Bukti Bayar):**
   ```bash
   php artisan storage:link
   ```
   *(Wajib agar gambar upload di `storage/app/public` bisa diakses via `/storage/...`)*
3. **Bersihkan Cache Config, Route & Blade:**
   ```bash
   php artisan optimize:clear
   ```
4. **Pastikan Data Prototype & Akun Demo Siap:**
   - Cek katalog memiliki **8 kategori** dan **37 item** (dari `php artisan db:seed --class=EquipmentSeeder`) serta seluruh foto di `public/images/alat/` tampil tanpa 404.
   - Siapkan 4 tab/browser profile atau catat email + password untuk masing-masing role: **Pelanggan**, **Kasir**, **Admin**, dan **Owner**.

---

## 2. Poin Pembuka Presentasi (2 Menit)

- **Nama Sistem:** **WB Adventure** — Aplikasi Web Penyewaan & Penjualan Logistik Perlengkapan Outdoor berbasis Laravel.
- **Masalah yang Diselesaikan:**
  1. Pencatatan manual rentan bentrok stok (*double booking*) di tanggal pendakian yang sama.
  2. Hitungan sewa harian sering rancu antara kalender vs **24 jam penuh**.
  3. Perlu pemisahan jelas antara **alat sewa** (harus kembali + jaminan KTP) dan **logistik beli putus** (seperti Gas Portabel, Hand Warmer, Emergency Blanket).
  4. Pemilik usaha (**Owner**) butuh ringkasan omzet masuk, piutang, dan performa alat untuk keputusan restock.
- **Arsitektur & Pemisahan Role (RBAC):**
  - **Pelanggan:** Katalog, keranjang AJAX, checkout 24 jam, upload/CRUD bukti transfer, riwayat pesanan.
  - **Kasir:** Verifikasi pembayaran, input order walk-in/WA, serah terima + jaminan KTP, pengembalian + denda otomatis, cetak struk thermal 58mm.
  - **Admin:** CRUD inventaris alat (`sewa`/`jual`), kategori, akun user, serta pengaturan rekening, QRIS, DP minimal, dan skema denda.
  - **Owner:** Dashboard KPI eksekutif, grafik tren omzet (Chart.js), kontribusi kategori, performa alat, laporan & export CSV.

---

## 3. Skenario Data Dummy & Live Demo Berurutan (5–7 Menit)

1. **Beranda Publik (`/`):**
   - Tunjukkan **8 kategori** dan katalog **37 item prototype** dengan foto asli dari `public/images/alat/` (tampilan kartu bersih, angka harga rata dengan `tabular-nums`, dan badge stok aktual `Stok: X` yang otomatis menonaktifkan tombol jika sisa stok `0`).
   - Pilih 1 alat sewa (mis. *Tenda Kapasitas 2 Orang*) dan 1 item beli putus (mis. *Gas Portabel*) → klik `+ Sewa` / `+ Beli` (AJAX tanpa reload).
2. **Checkout Pelanggan (`/booking` → `/booking/{id}`):**
   - Login sebagai Pelanggan → atur Tanggal Ambil, Tanggal Kembali, dan **Janji Jam Pengambilan** (perhatikan durasi otomatis `X hari (Y jam)`).
   - Klik **Konfirmasi Pesanan** → masuk ke `/booking/{id}` → upload bukti bayar DP (lihat rekening tujuan & QRIS).
3. **Operasional Kasir (`/kasir/dashboard` → `/kasir/transaksi/{id}`):**
   - Login sebagai Kasir → buka transaksi tadi → klik thumbnail bukti bayar → klik **Terima** (status berubah menjadi *Siap Diambil*).
   - Lakukan **Serah Terima Alat** (isi catatan jaminan KTP & pelunasan sisa jika bayar di counter) → status jadi *Sedang Disewa* (stempel waktu `[Serah Terima - ...]` otomatis tercatat).
   - Buka `/kasir/pengembalian` → proses pengembalian (tunjukkan hitungan denda otomatis per blok 24 jam) → tampilkan **Struk Thermal 58mm** (`/kasir/transaksi/{id}/struk`).
4. **Panel Admin (`/admin/alat` & `/admin/pengaturan`):**
   - Tunjukkan form tambah/edit alat yang menghormati pilihan **Tipe Transaksi** (`Sewa Harian` vs `Beli Putus`) dengan fallback otomatis kategori `Logistik & Beli`.
   - Tunjukkan tab **Pengaturan** (Identitas, Aturan Sewa & Denda, Rekening & QRIS).
5. **Panel Owner (`/owner/dashboard` & `/owner/laporan`):**
   - Tunjukkan filter periode (`Harian`, `Bulanan`, `Tahunan`), 4 KPI, grafik tren omzet, donut kategori, serta tombol **Audit Stok** yang langsung membuka tab **Stok Alat** di `/owner/laporan?tab=stock` (lengkap dengan pill filter **Disewa** dan label status seragam **"Sedang Disewa"**).
   - Tunjukkan **Export CSV** (`/owner/laporan/export-csv`) dengan nama file & label periode sesuai `start_date`, serta tampilan **Cetak Laporan** resmi tanpa grid vertikal.

---

## 4. Daftar Pertanyaan Dosen & Jawaban Teknis

### Q1: Bagaimana sistem mencegah bentrok stok (*double booking*) dan menyinkronkan stok aktual di Katalog & Owner?
**Jawaban:**
Di `App\Models\Equipment::activeBookedQuantities()`, sistem memakai satu sumber konstanta terpusat `Equipment::ACTIVE_BOOKING_STATUSES` (`pending`, `confirmed`/`siap_diambil`, `ongoing`/`diambil`/`disewa`, dan padanan Bahasa Indonesia), sedangkan status `completed` dan `cancelled` otomatis membebaskan stok:
- **Stok Aktual (Beranda `/` & Owner `?tab=stock`):** Saat dipanggil tanpa rentang tanggal, sistem menghitung seluruh unit `sewa` pada transaksi aktif yang belum selesai/batal (termasuk unit `ongoing` yang belum dikembalikan), lalu menampilkannya di katalog publik (`Stok: X`) dan menonaktifkan tombol sewa (`Stok Habis`) jika sisa `0`.
- **Validasi Checkout (`storeBooking`):** Saat rentang tanggal dipilih, sistem mengecek irisan jadwal (`start_date < end AND end_date > start`) sekaligus unit `ongoing`/`diambil`/`disewa` yang belum dikembalikan di dalam `DB::transaction`.

### Q2: Bagaimana sistem membedakan barang yang disewa dan barang habis pakai (jual putus) seperti Gas Portabel?
**Jawaban:**
Di tabel `equipment` dan `booking_items` terdapat kolom `type` (`Equipment::TYPE_SEWA` atau `Equipment::TYPE_JUAL`).
- **Input Admin (`EquipmentController`):** Saat `store()` dan `update()`, sistem memprioritaskan pilihan tipe dari dropdown Admin (`$validated['type']`), dan hanya memakai fallback kategori slug `'beli'` → `'jual'` jika tipe tidak dipilih eksplisit.
- **Harga & Stok:** Item `sewa` dikalikan `total_days`, sedangkan item `jual` hanya dibayar 1× (`harga × qty`) dan stoknya berkurang permanen untuk transaksi non-batal.
- **Alur Kasir:** Jika seluruh item dalam booking bertipe `jual`, kasir tidak perlu tanggal kembali atau jaminan KTP, dan saat serah terima status langsung menjadi `completed` (*Selesai*) tanpa masuk daftar pengembalian.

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

### Q8: Bagaimana konsistensi tampilan UI, cetak struk thermal, dan laporan Owner dijaga?
**Jawaban:**
- **Design System (`DESIGN.md`):** Seluruh modul memakai token bersama di `public/css/theme.css` (kanvas `#F8FAFC`, border `#E2E8F0`, teks `#0F172A`, aksen hijau `#1B4332`), `font-variant-numeric: tabular-nums` pada angka/harga/tabel, ikon KPI transparan, dan CSS terpisah per role tanpa inline `<style>`/`<script>`.
- **Struk Kasir (`kasir/receipt.blade.php` + `kasir.css`):** Memakai `@page { size: 58mm auto; margin: 0; }`, menyembunyikan sidebar/tombol (`.no-print`), dan mengunci lebar struk `58mm` dengan font monospace agar pas di printer thermal.
- **Laporan & Export CSV Owner (`owner/laporan.blade.php` + `OwnerDashboardController@exportCsv`):** Memakai `@media print` berformat kop surat resmi tanpa garis grid vertikal, serta Export CSV dengan BOM UTF-8 yang menerima 6 variabel filter (`$periodMeta`) agar label & nama file sinkron dengan filter `start_date`.

---

## 5. Tips Singkat Saat Ditanya Dosen
- Selalu kaitkan jawaban dengan **alur bisnis nyata** (basecamp outdoor: jaminan KTP, DP minimal, hitungan 24 jam, barang habis pakai vs alat sewa).
- Jika diminta menunjukkan kode, arahkan langsung ke file utamanya sesuai peta di `DOCS_ALUR_KODE.md` (mis. `Equipment.php` untuk stok, `EquipmentController.php` untuk `type` sewa/jual, `CustomerDashboardController.php` untuk checkout, `KasirDashboardController.php` untuk 24 jam & verifikasi, `OwnerDashboardController.php` untuk KPI, grafik, & `exportCsv`).
