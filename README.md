# WB Adventure — Outdoor Equipment Rental Management System

![Laravel](https://img.shields.io/badge/Laravel-10.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.2+-777BB4?style=for-the-badge&logo=php&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white)

**WB Adventure** adalah aplikasi sistem informasi penyewaan perlengkapan *outdoor* berbasis web yang dibangun menggunakan **Laravel 10** dan **Bootstrap 5**. Sistem ini dirancang untuk mendigitalisasi alur operasional penyewaan—mulai dari pemesanan mandiri oleh pelanggan, manajemen stok dinamis, verifikasi pembayaran, hingga pengelolaan inventaris oleh administrator.

---

## Fitur Utama

### 1. Portal Publik & Pelanggan (Customer)
* **Katalog Alat & Filter Kategori:** Pencarian perlengkapan *outdoor* berdasarkan kategori dengan indikator ketersediaan stok secara *real-time*.
* **Keranjang Sewa Interaktif (AJAX):** Penambahan dan penyesuaian kuantitas alat tanpa *reload* halaman penuh.
* **Manajemen Booking & Pembayaran:** Pembuatan pesanan berdasarkan rentang tanggal sewa, unggah bukti pembayaran, serta pemantauan status transaksi (`Pending`, `Confirmed`, `Completed`, `Cancelled`).
* **Detail Pesanan & Pembatalan Terkontrol:**
  * Rincian item sewa, durasi hari, subtotal, dan status verifikasi pembayaran.
  * Pembatalan mandiri untuk pesanan berstatus `Pending` yang otomatis mengembalikan alokasi stok.
  * Alur pengajuan pembatalan terintegrasi WhatsApp Admin untuk pesanan yang sudah terkonfirmasi (`Confirmed`).

### 2. Panel Administrator (Admin)
* **Dashboard Statistik:** Ringkasan metrik inventaris, kategori, pengguna, dan status penyewaan aktif.
* **Manajemen Inventaris Alat (CRUD):** Pengelolaan data perlengkapan, harga sewa harian, stok, deskripsi, serta fitur *live image preview* sebelum unggah foto.
* **Manajemen Kategori & Pengguna:** Pengelompokan jenis peralatan serta pengelolaan akun berdasarkan peran (*Role-Based Access Control*).
* **Pengaturan Sistem:** Konfigurasi informasi operasional dan kontak layanan toko.

### 3. Modul Operasional & Manajemen (Kasir & Owner)
* **Panel Kasir:** Validasi bukti transfer pelanggan, pencatatan serah-terima dan pengembalian perlengkapan, serta kalkulasi denda keterlambatan.
* **Panel Owner:** Pemantauan grafik pendapatan, rekapitulasi transaksi penyewaan, dan evaluasi performa inventaris secara menyeluruh.

---

## Arsitektur & Standar Kode

Proyek ini menerapkan pemisahan tanggung jawab (*Separation of Concerns*) yang ketat antara logika backend, struktur tampilan, dan aset frontend:

* **Modular 1-on-1 Asset Architecture:** Setiap aktor memiliki pasangan file CSS dan JS tersendiri (`public`, `admin`, `kasir`, `owner`) yang mewarisi variabel warna dan tipografi dari satu *design system* global (`theme.css`).
* **Clean Blade Templates:** Seluruh file `.blade.php` bebas dari tag `<style>`, `<script>`, maupun *inline style* berulang guna mempermudah pemeliharaan kode.
* **Data Integrity & Ownership Security:**
  * Validasi kepemilikan transaksi (`findOwnedBookingOrFail`) untuk mencegah akses tidak sah antar-pelanggan.
  * Penggunaan `DB::transaction()` dan *pessimistic locking* (`lockForUpdate`) pada proses pembatalan dan perhitungan kuota stok dinamis.

---

## Struktur Direktori

```text
wb-adventure/
├── app/
│   ├── Http/Controllers/
│   │   ├── Admin/
│   │   │   ├── CategoryController.php       # CRUD kategori peralatan
│   │   │   ├── DashboardController.php      # Statistik panel admin
│   │   │   ├── EquipmentController.php      # CRUD alat & manajemen foto
│   │   │   ├── SettingController.php        # Pengaturan toko
│   │   │   └── UserController.php           # Manajemen user & role
│   │   ├── AdminDashboardController.php
│   │   ├── AuthController.php               # Autentikasi pengguna
│   │   └── CustomerDashboardController.php  # Riwayat sewa, detail, & pembatalan
│   └── Models/                              # Eloquent ORM & relasi tabel
├── database/
│   ├── migrations/                          # Skema database relasional
│   └── seeders/
│       └── EquipmentSeeder.php              # Data awal kategori & peralatan
├── public/
│   ├── css/
│   │   ├── theme.css                        # Design system global (warna brand & tipografi)
│   │   ├── public.css                       # Styling halaman publik, auth, & customer
│   │   ├── admin.css                        # Styling panel admin
│   │   ├── kasir.css                        # Styling modul kasir
│   │   └── owner.css                        # Styling modul owner
│   └── js/
│       ├── public.js                        # Filter katalog, keranjang AJAX, & modal aksi
│       ├── admin.js                         # Live preview upload foto inventaris
│       ├── kasir.js                         # Script modul kasir
│       └── owner.js                         # Script modul owner
├── resources/views/
│   ├── layouts/                             # Master layout (public & admin)
│   ├── public/                              # Halaman beranda & katalog
│   ├── Auth/                                # Halaman login & registrasi
│   ├── customer/                            # Dashboard, keranjang, & detail booking
│   └── admin/                               # Manajemen dashboard, alat, kategori, & user
└── routes/
    └── web.php                              # Definisi rute berbasis middleware role
```

---

## Teknologi yang Digunakan

| Komponen | Teknologi |
| :--- | :--- |
| **Backend Framework** | Laravel 10 (PHP 8.2+) |
| **Frontend & UI** | Bootstrap 5, Custom Modular CSS3, Vanilla JavaScript (ES6+) |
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
   php artisan migrate --seed
   ```

5. **Buat symbolic link untuk penyimpanan gambar**
   ```bash
   php artisan storage:link
   ```

6. **Jalankan server pengembangan**
   ```bash
   php artisan serve
   ```
   Akses aplikasi melalui browser di `http://127.0.0.1:8000`.

---

## Tim Pengembang

**Program Studi Sistem Informasi — Universitas Subang**

| Nama | Peran & Fokus Pengerjaan | Profil |
| :--- | :--- | :--- |
| **Muhamad Octavian Ramadhan** | Inisiasi Proyek, Arsitektur Sistem & Database, Halaman Publik, Modul Pelanggan (Customer), Panel Admin, serta Modularisasi UI (`theme.css`) | [GitHub](https://github.com/octavianramadhan1110-bit) · [LinkedIn](https://www.linkedin.com/in/octavian-ramadhan-a8a237312) |
| **Fadli Fadillah** | Modul Kasir (Verifikasi Pembayaran, Proses Pengambilan & Pengembalian Alat, serta Perhitungan Denda) | — |
| **Rizkiansyah Kusuma Putra** | Modul Owner (Dashboard Eksekutif, Laporan Pendapatan, & Analitik Penyewaan) | — |

