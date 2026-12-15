# WB Adventure — Outdoor Equipment Rental Management System

![Laravel](https://img.shields.io/badge/Laravel-10.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.2+-777BB4?style=for-the-badge&logo=php&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white)

**WB Adventure** adalah aplikasi sistem informasi penyewaan perlengkapan *outdoor* dan penjualan logistik pendakian berbasis web yang dibangun menggunakan **Laravel 10**, **Bootstrap 5**, dan **MySQL**. Sistem ini dirancang untuk mendigitalisasi seluruh alur operasional—mulai dari pemesanan mandiri pelanggan berbasis blok **24 jam**, manajemen stok dinamis, operasional kasir dengan struk thermal, hingga analitik pendapatan bagi pemilik usaha.

---

## Fitur Utama

### 1. Portal Publik & Pelanggan (`pelanggan`)
- **Katalog Alat & Filter Kategori:** 8 kategori perlengkapan (37 item aktif lengkap dengan foto produk) beserta indikator ketersediaan stok secara *real-time*.
- **Keranjang Sewa Interaktif (AJAX):** Penambahan dan penyesuaian kuantitas alat tanpa *reload* halaman penuh, dengan pemisahan otomatis antara item **Sewa** (per blok 24 jam) dan **Beli Putus** (seperti Gas Portabel, Hand Warmer, dan Emergency Blanket).
- **Manajemen Booking & Pembayaran:** Pembuatan pesanan dengan pilihan **Janji Jam Pengambilan**, unggah/edit/hapus bukti transfer atau QRIS, serta alur status seragam (`Belum Bayar` → `Menunggu Cek Kasir` → `Siap Diambil` → `Sedang Disewa` → `Selesai` / `Dibatalkan`).
- **Detail Pesanan & Pembatalan Terkontrol:**
  - Edit pesanan dan pembatalan mandiri (dibatasi maks. 3×/hari) sebelum bukti bayar diunggah, yang otomatis mengembalikan alokasi stok.
  - Alur koordinasi terintegrasi WhatsApp Admin untuk pesanan yang sudah terkonfirmasi.

### 2. Panel Kasir (`kasir`)
- **Verifikasi & Pencatatan Pembayaran:** Validasi bukti transfer/QRIS pelanggan (Terima/Tolak) serta pencatatan pembayaran manual (Tunai, Transfer, QRIS) termasuk pelunasan sisa DP.
- **Transaksi Manual (Walk-in / WA):** Input pesanan langsung di basecamp beserta janji jam pengambilan.
- **Serah Terima & Pengembalian 24 Jam:** Pencatatan stempel waktu serah terima aktual, jaminan identitas (KTP/SIM), dan perhitungan denda keterlambatan otomatis per blok 24 jam penuh.
- **Cetak Struk Thermal:** Format struk vertikal siap cetak untuk printer thermal **58mm / 80mm**.

### 3. Panel Administrator (`admin`)
- **Dashboard Statistik:** Ringkasan metrik inventaris, kategori, pengguna, dan peringatan stok menipis.
- **Manajemen Inventaris Alat (CRUD):** Pengelolaan data perlengkapan (tipe `sewa` vs `jual`), harga harian, stok, deskripsi, serta *live image preview* sebelum unggah foto.
- **Manajemen Kategori & Pengguna:** Pengelolaan 8 kategori peralatan serta akun pengguna berdasarkan peran (*Role-Based Access Control*).
- **Pengaturan Sistem:** Konfigurasi profil basecamp, rekening bank, gambar QRIS, persentase minimal DP, syarat jaminan, dan skema denda.

### 4. Panel Owner (`owner`)
- **Dashboard Eksekutif & Grafik (Chart.js):** 4 KPI utama (Omzet Masuk, Piutang/Belum Lunas, Total Transaksi & AOV, Penyewa Aktif & Retensi), grafik tren omzet, donut kontribusi kategori, dan performa alat dengan filter periode (`Mingguan`, `Bulanan`, `Tahunan`, `Semua Waktu`).
- **Laporan & Export:** Filter laporan transaksi & stok, **Export CSV** (UTF-8 siap buka di Excel), serta format cetak laporan resmi.

---

## Arsitektur & Standar Kode

Proyek ini menerapkan pemisahan tanggung jawab (*Separation of Concerns*) yang ketat antara logika backend, struktur tampilan, dan aset frontend:

- **Modular 1-on-1 Asset Architecture:** Setiap peran memiliki folder aset CSS dan JS tersendiri (`public/`, `customer/`, `admin/`, `kasir/`, `owner/`) yang mewarisi variabel warna dan tipografi dari satu *design system* global (`theme.css`) dengan *cache-busting* `?v={{ filemtime(...) }}`.
- **Clean Blade Templates:** Seluruh file `.blade.php` bebas dari tag `<style>`, `<script>`, maupun *inline style* guna mempermudah pemeliharaan kode.
- **Keamanan & Integritas Data:**
  - Proteksi route per peran via `RoleMiddleware` dan validasi kepemilikan transaksi antar-pelanggan.
  - Penanganan `TokenMismatchException` (HTTP 419) pada `app/Exceptions/Handler.php` agar sesi kedaluwarsa langsung diarahkan ke `/login` dengan aman.
  - Penggunaan `DB::transaction()` dan perhitungan kuota stok aktif dinamis (`activeBookedQuantities`) untuk mencegah *double booking*.

---

## Struktur Direktori

```text
projectuaspbw/
├── app/
│   ├── Exceptions/
│   │   └── Handler.php                         # Penanganan anti-419 (TokenMismatchException)
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/
│   │   │   │   ├── CategoryController.php      # CRUD kategori peralatan
│   │   │   │   ├── DashboardController.php     # Statistik panel admin
│   │   │   │   ├── EquipmentController.php     # CRUD alat (sewa/jual) & foto
│   │   │   │   ├── SettingController.php       # Pengaturan basecamp, QRIS, DP & denda
│   │   │   │   └── UserController.php          # Manajemen user & role
│   │   │   ├── AuthController.php              # Autentikasi & validasi login spesifik
│   │   │   ├── HomeController.php              # Beranda publik & katalog aktif
│   │   │   ├── CustomerDashboardController.php # Keranjang, checkout 24 jam, & bukti bayar
│   │   │   ├── KasirDashboardController.php    # Verifikasi, serah terima, denda & struk thermal
│   │   │   └── OwnerDashboardController.php    # KPI eksekutif, grafik, laporan & export CSV
│   │   └── Middleware/
│   │       └── RoleMiddleware.php              # Proteksi akses berbasis role
│   └── Models/                                 # Eloquent ORM & relasi tabel
├── database/
│   ├── migrations/                             # Skema database relasional
│   └── seeders/
│       └── EquipmentSeeder.php                 # Data awal 8 kategori & 37 item produk
├── public/
│   ├── css/
│   │   ├── theme.css                           # Design system global (warna brand & tipografi)
│   │   ├── public/public.css                   # Styling beranda publik & auth
│   │   ├── customer/customer.css               # Styling area pelanggan
│   │   ├── admin/admin.css                     # Styling panel admin
│   │   ├── kasir/kasir.css                     # Styling panel kasir & print thermal 58mm
│   │   └── owner/owner.css                     # Styling panel owner & print laporan
│   ├── js/
│   │   ├── public/public.js                    # Filter katalog beranda & keranjang AJAX
│   │   ├── customer/customer.js                # Hitungan 24 jam (WIB), keranjang & modal bayar
│   │   ├── admin/admin.js                      # Interaksi form & live preview foto inventaris
│   │   ├── kasir/kasir.js                      # Kalkulator transaksi, serah terima & struk
│   │   └── owner/owner.js                      # Chart.js tren omzet, donut & filter laporan
│   └── images/alat/                            # 71 foto produk terstruktur per kategori
├── resources/views/
│   ├── layouts/                                # Master layout (public, customer, admin, kasir, owner)
│   ├── public/                                 # Halaman beranda & katalog
│   ├── Auth/                                   # Halaman login & registrasi
│   ├── customer/                               # Dashboard, keranjang, detail & edit booking
│   ├── kasir/                                  # Dashboard, transaksi, pengembalian & struk thermal
│   ├── admin/                                  # Dashboard, inventaris, kategori, user & pengaturan
│   └── owner/                                  # Dashboard eksekutif & laporan
└── routes/
    └── web.php                                 # Definisi rute berbasis middleware role
```

---

## Teknologi yang Digunakan

| Komponen | Teknologi |
| :--- | :--- |
| **Backend Framework** | Laravel 10 (PHP 8.2+) |
| **Frontend & UI** | Bootstrap 5, Custom Modular CSS3, Vanilla JavaScript (ES6+), Chart.js |
| **Database** | MySQL / MariaDB |
| **Authentication** | Laravel Session Auth & Role Middleware |
| **Version Control** | Git & GitHub (Feature-Branch Workflow) |

---

## Instalasi & Menjalankan Secara Lokal

1. **Clone repository**
   ```bash
   git clone [https://github.com/octavianramadhan1110-bit/projectuaspbw.git](https://github.com/octavianramadhan1110-bit/projectuaspbw.git)
   cd projectuaspbw
   ```

2. **Install dependensi PHP**
   ```bash
   composer install
   ```

3. **Konfigurasi environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan konfigurasi koneksi database (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) pada file `.env`.

4. **Migrasi database & seeder data awal**
   ```bash
   php artisan migrate:fresh --seed
   ```

5. **Buat symbolic link untuk penyimpanan gambar**
   ```bash
   php artisan storage:link
   ```

6. **Jalankan server pengembangan**
   ```bash
   php artisan serve
   ```
   Akses aplikasi melalui browser di `http://127.0.0.1:8000` (atau melalui virtual host Laragon).

---

## Tim Pengembang

**Program Studi Sistem Informasi — Universitas Subang**

| Nama | Peran & Fokus Pengerjaan | Profil |
| :--- | :--- | :--- |
| **Muhamad Octavian Ramadhan** | Inisiasi Proyek, Arsitektur Sistem & Database, Halaman Publik, Modul Pelanggan (Customer), Panel Admin, serta Modularisasi UI (`theme.css`) | [GitHub](https://github.com/octavianramadhan1110-bit) · [LinkedIn](https://www.linkedin.com/in/octavian-ramadhan-a8a237312) |
| **Fadli Fadillah** | Modul Kasir (Verifikasi Pembayaran, Proses Pengambilan & Pengembalian Alat, serta Perhitungan Denda) | — |
| **Rizkiansyah Kusuma Putra** | Modul Owner (Dashboard Eksekutif, Laporan Pendapatan, & Analitik Penyewaan) | — |
