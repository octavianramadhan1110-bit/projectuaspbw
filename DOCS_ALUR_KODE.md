# Panduan Alur Kode & Arsitektur — WB Adventure Outdoor Rental

Dokumen ini menjadi referensi teknis utama untuk memahami struktur proyek Laravel **WB Adventure**, keterkaitan antar tabel database, alur kerja 4 role (**Pelanggan**, **Kasir**, **Admin**, **Owner**), arsitektur UI/CSS, logika bisnis inti, dan daftar route aktif.

---

## 1. Peta Struktur Folder Proyek

### A. Backend (Laravel MVC)
```text
app/
├── Exceptions/
│   └── Handler.php                             # Menangani TokenMismatchException (HTTP 419) -> redirect /login
├── Http/
│   ├── Controllers/
│   │   ├── AuthController.php                  # Login (validasi spesifik email vs password), Register, Logout
│   │   ├── HomeController.php                  # Beranda publik (/), 8 kategori, katalog aktif & stok hari ini
│   │   ├── CustomerDashboardController.php     # Dashboard pelanggan, keranjang session, checkout 24 jam, upload/CRUD bukti bayar
│   │   ├── KasirDashboardController.php        # Verifikasi bayar, transaksi manual, serah terima, pengembalian 24 jam, struk thermal
│   │   ├── OwnerDashboardController.php        # KPI eksekutif, grafik tren omzet, kontribusi kategori, laporan & export CSV
│   │   └── Admin/
│   │       ├── DashboardController.php         # Ringkasan inventaris, kategori, user, dan peringatan stok menipis
│   │       ├── CategoryController.php          # CRUD 8 kategori perlengkapan
│   │       ├── EquipmentController.php         # CRUD inventaris alat (prioritas pilihan type sewa/jual + fallback kategori)
│   │       ├── UserController.php              # CRUD akun staff (owner/admin/kasir) & pelanggan
│   │       └── SettingController.php           # Pengaturan basecamp, rekening, QRIS, minimal DP, & skema denda
│   └── Middleware/
│       ├── RedirectIfAuthenticated.php         # Pengalihan user yang sudah login ke beranda sesuai RouteServiceProvider
│       └── RoleMiddleware.php                  # Proteksi route berdasarkan kolom users.role
├── Models/
│   ├── User.php                                # Akun pengguna (pelanggan, kasir, admin, owner)
│   ├── Category.php                            # Kategori perlengkapan outdoor
│   ├── Equipment.php                           # Master alat (TYPE_SEWA / TYPE_JUAL) & sumber tunggal ACTIVE_BOOKING_STATUSES
│   ├── Booking.php                             # Header pesanan / transaksi + konstanta status (tanpa konstanta stok duplikat)
│   ├── BookingItem.php                         # Detail item per booking (membedakan tipe 'sewa' vs 'jual')
│   ├── Payment.php                             # Bukti pembayaran & status verifikasi (menunggu/valid/ditolak)
│   ├── Penalty.php                             # Catatan denda keterlambatan & kerusakan alat
│   └── Setting.php                             # Konfigurasi operasional dinamis (key-value)
└── Providers/
    └── EventServiceProvider.php                # Registrasi event/listener aplikasi (import bersih tanpa use tak terpakai)
```

### B. Views (Terpisah per Role — Tanpa Inline CSS/JS)
```text
resources/views/
├── layouts/
│   ├── public.blade.php                        # Layout Beranda Publik (/) & Auth (/login, /register)
│   ├── customer.blade.php                      # Layout Khusus Pelanggan (/dashboard, /booking, /booking/{id}, edit)
│   ├── admin.blade.php                         # Layout Panel Admin (sidebar putih + semantic shell classes)
│   ├── kasir.blade.php                         # Layout Panel Kasir (sidebar putih + mode cetak thermal)
│   └── owner.blade.php                         # Layout Panel Owner (sidebar putih + Chart.js)
├── public/                                     # Beranda / Storefront & Katalog Alat (komentar Blade {{-- ... --}})
├── Auth/                                       # login.blade.php & register.blade.php
├── customer/                                   # dashboard, booking (keranjang), booking-detail, booking-edit
├── kasir/                                      # dashboard, transactions (index, create, show, edit), returns, receipt (thermal)
├── admin/                                      # dashboard, equipment, categories, users, settings
└── owner/                                      # dashboard (KPI & Chart), laporan (Transaksi & Stok + cetak)
```

### C. Aset Frontend & Foto Produk (`public/`)
Seluruh pemanggilan CSS/JS di layout menggunakan cache-busting `?v={{ filemtime(...) }}`:
```text
public/
├── css/
│   ├── theme.css                               # Design tokens global (DESIGN.md: #F8FAFC, #E2E8F0, #0F172A, tabular-nums)
│   ├── admin/admin.css                         # Styling Panel Admin, ikon KPI transparan, & class semantik ekstraksi Blade
│   ├── kasir/kasir.css                         # Styling Panel Kasir, nested box datar, thumbnail 180px, & @media print 58mm
│   ├── owner/owner.css                         # Styling Panel Owner, chart, tabel cetak tanpa grid vertikal, & class semantik
│   ├── customer/customer.css                   # Styling Area Pelanggan, ikon KPI transparan, & nested box datar
│   └── public/public.css                       # Styling Beranda publik (.foto-produk-wrap, .foto-produk-clean), tabular-nums, & Auth
├── js/
│   ├── admin/admin.js                          # Interaksi modal & form Admin
│   ├── kasir/kasir.js                          # Kalkulator transaksi manual/edit, serah terima, pengembalian, cetak struk
│   ├── owner/owner.js                          # Chart.js tren omzet, donut kontribusi kategori, filter laporan, tab ?tab=stock & modal
│   ├── customer/customer.js                    # Hitungan 24 jam (lokal WIB), keranjang AJAX, stepper edit, modal bukti bayar
│   └── public/public.js                        # Filter katalog beranda, keranjang AJAX beranda, toggle password login/register
└── images/alat/                                # 71 foto PNG terstruktur dalam 13 subfolder huruf kecil kebab-case
    ├── alat-masak/, carrier/, chill/, daypack/, flysheet/, hiking/, jaket/,
    ├── penerangan/, sale-only/, sarung-tangan/, sleep/, tenda/, topi/
    └── for-free.png, power-bank.png
```

---

## 2. Struktur Katalog & Kategori Aktif (`EquipmentSeeder.php`)

Database memiliki **8 kategori** dan **37 item prototype** (terdiri dari item sewa dan beli putus) dengan foto dari `public/images/alat/...`:

| Kategori (`slug`) | Jenis Item (`type`) | Contoh Item Aktif |
| :--- | :--- | :--- |
| **Tenda** (`tenda`) | `sewa` | Tenda Kapasitas 2 Orang, Tenda Kapasitas 4 Orang, Tenda 4 Orang (Blue), Flysheet Outdoor, Tiang Flysheet |
| **Tas & Carrier** (`carrier`) | `sewa` | Carrier 60L, Irco Gatotkaca 50+10L, Arei Sentani 55L, Sportex 65L, Daypack Kingfisher 10L / Orivesi 25L / Pandora 10L |
| **Alat Masak** (`masak`) | `sewa` | Kompor Portable Mini, Cooking Set Nesting, Kompor Kembang, Kompor Koper, Kompor Ultralight, Grill Pan BBQ |
| **Alat Tidur** (`tidur`) | `sewa` | Sleeping Bag Polar, Matras Camping, Matras Alumunium Foil |
| **Penerangan** (`penerangan`) | `sewa` | Headlamp LED, Lampu Tenda Emergency, Senter LED TaffLED, Power Bank 10.000 mAh |
| **Camp Gear** (`camp-gear`) | `sewa` | Kursi Lipat, Hammock Outdoor, Meja Lipat, Trekking Pole |
| **Pakaian & Sepatu** (`pakaian`) | `sewa` | Sepatu Gunung, Jaket Outdoor, Sarung Tangan Polar, Topi Rimba |
| **Logistik & Beli** (`beli`) | `jual` *(Beli Putus)* | **Gas Portabel**, hand warmer, Emergency Blanket, Body Warmer |

---

## 3. Alur Kerja (Workflow) Lengkap per Role

### 1. Role Pelanggan (`pelanggan`)
1. **Jelajah Katalog (`/`):** Memilih alat dari katalog publik; tombol `+ Sewa` / stepper `[- qty +]` menyinkronkan keranjang ke session secara AJAX (`POST /booking/sync`).
2. **Keranjang & Checkout (`/booking`):**
   - Menampilkan badge pembeda `SEWA` vs `BELI PUTUS`.
   - Jika ada item sewa, wajib mengisi **Tanggal Ambil**, **Tanggal Kembali**, dan **Janji Jam Pengambilan (`jam_sewa`)**. JS (`customer.js`) menghitung durasi blok **24 jam penuh** (`X hari (Y jam)`) secara waktu lokal WIB.
   - Konfirmasi (`POST /booking/konfirmasi`) → menyimpan ke `bookings` & `booking_items` dengan status awal `pending` (*Belum Bayar*).
3. **Pembayaran & Pengelolaan (`/booking/{id}`):**
   - Upload bukti transfer/QRIS (nominal maks. sebesar sisa tagihan; tidak boleh upload ganda jika masih ada bukti `pending`).
   - Selama bukti berstatus `pending`, pelanggan bisa **Edit** atau **Hapus** bukti bayar.
   - Selama belum ada bukti terunggah, pelanggan bisa **Edit Pesanan** (`/booking/{id}/edit`) atau **Batalkan Pesanan** (dibatasi maks. 3×/hari untuk mencegah penyalahgunaan stok).
4. **Pengambilan & Pelunasan:** Datang ke basecamp sesuai jam ambil untuk serah terima alat + jaminan KTP/SIM asli dan melunasi sisa tagihan di kasir.

### 2. Role Kasir (`kasir`)
1. **Dashboard Kasir (`/kasir/dashboard`):** Memantau antrean verifikasi bayar, sewa aktif, dan peringatan keterlambatan 24 jam.
2. **Verifikasi Pembayaran (`/kasir/transaksi/{id}`):**
   - Memeriksa thumbnail bukti bayar (klik gambar untuk lihat penuh), klik **Terima** (status booking naik ke `confirmed` / *Siap Diambil*) atau **Tolak** dengan alasan.
   - Dapat mencatat pembayaran manual di counter/WA (Tunai, Transfer, QRIS), termasuk pelunasan sisa DP.
3. **Input Transaksi Manual (`/kasir/transaksi/buat`):** Diakses langsung melalui menu sidebar Kasir untuk mencatat transaksi walk-in/WA beserta `jam_sewa` dan membuat/memilih akun pelanggan.
4. **Serah Terima Alat (`POST /kasir/transaksi/{id}/serah-terima`):**
   - Menulis stempel waktu aktual `[Serah Terima - dd/mm/YYYY HH:ii]` ke `bookings.notes`.
   - Item sewa → status berubah menjadi `ongoing` (*Sedang Disewa*).
   - Transaksi murni **Beli Putus (`sale only`)** → langsung berstatus `completed` (*Selesai*) tanpa masuk daftar pengembalian.
5. **Pengembalian & Denda (`/kasir/pengembalian` & `POST /kasir/transaksi/{id}/kembali`):**
   - `calculate24HourLateDays()` menghitung keterlambatan otomatis per blok 24 jam penuh sejak jam serah terima aktual.
   - Kasir mengecek kondisi alat, mencatat denda telat/rusak (`penalties`), memproses pelunasan akhir, dan menutup transaksi menjadi `completed`.
6. **Cetak Struk Thermal (`/kasir/transaksi/{id}/struk`):** Format struk vertikal **58mm / 80mm** siap cetak pada printer thermal.

### 3. Role Admin (`admin`)
1. **Dashboard (`/admin/dashboard`):** Ringkasan total alat, kategori, akun pengguna, dan indikator stok menipis.
2. **Inventaris Alat (`/admin/alat`):** CRUD alat, foto (`images/alat/...` atau upload baru), stok, harga, status aktif, dan jenis (`sewa` / `jual`). Pada `EquipmentController::store()` dan `update()`, field `type` memprioritaskan pilihan admin (`$validated['type']`) terlebih dahulu, dengan fallback ke slug kategori `'beli'` → `'jual'` atau default `'sewa'`.
3. **Kategori (`/admin/kategori`):** CRUD kategori yang tampil sebagai filter di Beranda.
4. **User (`/admin/users`):** CRUD akun `owner`, `admin`, `kasir`, dan `pelanggan`.
5. **Pengaturan (`/admin/pengaturan`):** Nama toko, alamat basecamp, jam buka, WhatsApp, rekening bank, gambar QRIS, % minimal DP, syarat jaminan, dan skema denda.

### 4. Role Owner (`owner`)
1. **Dashboard Eksekutif (`/owner/dashboard`):**
   - Filter periode global: **Harian** (per bulan), **Bulanan** (per tahun), dan **Tahunan** (lintas tahun).
   - 4 KPI: **Omzet Masuk**, **Piutang / Belum Lunas**, **Total Transaksi & AOV**, **Penyewa Aktif & Retensi (Repeat Rate)**.
   - Grafik **Tren Omzet** (Chart.js), Donut **Kontribusi Omzet per Kategori**, dan Tabel **Performa Alat** (*Terlaris* & *Belum Disewa*, lengkap dengan pintasan **Audit Stok** menuju `/owner/laporan?tab=stock`).
2. **Laporan Transaksi & Stok (`/owner/laporan`):**
   - Filter periode (**Per Bulan**, **Per Tahun**, **Lintas Tahun**, **Pilih Tanggal** custom berbasis `bookings.start_date`), status transaksi (memakai istilah seragam **"Sedang Disewa"**), dan pencarian cepat.
   - Tab **Stok Alat** (`?tab=stock`) menampilkan stok siap aktual dari `Equipment::activeBookedQuantities()` beserta pill filter **Disewa** untuk menyaring alat yang unitnya sedang aktif disewa.
   - **Export CSV** (`/owner/laporan/export-csv`) melakukan destrukturisasi 6 variabel dari `queryFilteredReport()` (`$startDate`, `$endDate`, `$statusFilter`, `$periodMode`, `$bookings`, `$periodMeta`) sehingga nama file dan label periode CSV sinkron dengan filter `start_date`.
   - **Cetak Laporan** resmi (`@media print` tanpa grid vertikal) dengan kop surat dan kolom tanda tangan Owner.

---

## 4. Penjelasan Teknis Fitur Inti

### A. Arsitektur CSS & Standar Visual (`DESIGN.md`)
- **Palet & Tipografi Global (`public/css/theme.css`):** Menggunakan latar kanvas `#F8FAFC`, permukaan kartu `#FFFFFF`, border `#E2E8F0`, teks utama `#0F172A`, primary Deep Forest Green `#1B4332`, dan status semantik (`#15803D` valid, `#D97706` peringatan, `#DC2626` denda/batal).
- **Angka Sejajar (`tabular-nums`):** Diterapkan di seluruh modul (`theme.css`, `admin.css`, `owner.css`, `kasir.css`, `customer.css`, `public.css`) untuk KPI, tarif sewa, subtotal, dan tabel agar kolom angka rata kanan secara presisi.
- **Anti-Slop & Clean Blade:** Ikon KPI pada Admin, Kasir, Owner, dan Pelanggan memakai `background: transparent` tanpa kotak warna berlebihan; struktur *nested box* pada pengaturan multi-rekening, detail transaksi kasir, riwayat bayar pelanggan, dan modal owner dihaluskan menjadi pemisah garis tipis; serta utility class Bootstrap yang berulang diekstrak ke CSS eksternal per role.

### B. Validasi Login Spesifik & Anti-419 (`AuthController` & `Handler.php`)
- **Cek Bertahap:** `User::where('email', ...)->first()` dicek lebih dulu; jika tidak ada → error di `email` (*"Email dan Password salah."*). Jika email ada tapi `Hash::check()` gagal → error di `password` (*"Password yang Anda masukkan salah."*) dengan input email tetap dipertahankan.
- **Anti-419 (`app/Exceptions/Handler.php`):** Menangkap `TokenMismatchException` agar saat sesi kedaluwarsa (mis. klik Logout terlalu lama), user langsung diarahkan ke `/login` dengan pesan ramah.

### C. Standar Alur Label Status Seragam (Pelanggan & Kasir)
`Belum Bayar` (`pending` tanpa bukti) → `Menunggu Cek Kasir` (`pending` ada bukti) → `Siap Diambil` (`confirmed`) → `Sedang Disewa` (`ongoing`) → `Selesai` (`completed`) / `Dibatalkan` (`cancelled`).

### D. Pemisahan Item Sewa vs Beli Putus & Manajemen Stok Terpusat
- **Harga:** Item `sewa` = `price_per_day × qty × total_days`; Item `jual` = `price_per_day × qty` (1× bayar).
- **Stok Aktif (`Equipment::activeBookedQuantities`):**
  - Konstanta duplikat `Booking::STATUS_MENAHAN_STOK` telah dihapus dari `Booking.php`, sehingga pengecekan status aktif terpusat sepenuhnya di `Equipment::ACTIVE_BOOKING_STATUSES` (`pending`, `confirmed`/`siap_diambil`, `ongoing`/`diambil`/`disewa`, dan padanan status Bahasa Indonesia).
  - Item `sewa`:
    - Tanpa parameter tanggal (untuk stok aktual di Beranda Katalog `/`, Admin, dan Tab Stok Owner `?tab=stock`), menghitung seluruh unit aktif yang belum `completed`/`cancelled` (termasuk unit `ongoing` yang belum dikembalikan). Pada `public/home.blade.php`, tombol sewa otomatis nonaktif (`Stok Habis`) bagi tamu maupun pelanggan jika `available_stock <= 0`.
    - Dengan rentang tanggal (validasi checkout/edit), mengecek irisan jadwal (`start_date < end AND end_date > start`) sekaligus unit berstatus `ongoing`/`diambil`/`disewa` yang belum kembali.
  - Item `jual` (seperti **Gas Portabel**, **hand warmer**, **Emergency Blanket**): mengurangi stok secara permanen untuk semua booking yang tidak dibatalkan.

### E. Hitungan Durasi & Denda Berbasis Blok 24 Jam Penuh
- `jam_sewa` (`HH:ii`) disimpan pada `bookings.notes` sebagai `Jam Ambil: HH:ii` tanpa mengubah skema tabel `bookings`.
- Saat serah terima, Kasir menambah stempel `[Serah Terima - dd/mm/YYYY HH:ii]`.
- `calculate24HourLateDays($booking)`: Batas kembali = `(start_date + jam aktual [Serah Terima ...] atau fallback Jam Ambil) + (total_days × 24 jam)`. Lewat batas = `ceil(lateMinutes / 1440)` hari × tarif denda (`Setting::calculateLateFee`).

### F. Struk Printer Thermal 58mm / 80mm
- `kasir/receipt.blade.php` + `public/css/kasir/kasir.css` memakai `@page { size: 58mm auto; margin: 0; }`, menyembunyikan elemen navigasi (`.no-print`), dan mengunci `.receipt-thermal-paper` selebar `58mm` dengan font monospace & garis `dashed`.

---

## 5. Daftar Route Utama Aplikasi (`routes/web.php`)

| Role / Grup | Method & URI | Nama Route | Controller & Method |
| :--- | :--- | :--- | :--- |
| **Publik** | `GET /` | `home` | `HomeController@index` |
| **Auth** | `GET/POST /login` | `login` | `AuthController@showLogin`, `login` |
| **Auth** | `GET/POST /register` | `register` | `AuthController@showRegister`, `register` |
| **Auth** | `POST /logout` | `logout` | `AuthController@logout` |
| **Pelanggan** | `GET /dashboard` | `customer.dashboard` | `CustomerDashboardController@index` |
| **Pelanggan** | `PUT /dashboard/profil` | `customer.profile.update` | `CustomerDashboardController@updateProfile` |
| **Pelanggan** | `GET /booking` | `customer.booking` | `CustomerDashboardController@booking` |
| **Pelanggan** | `POST /booking/sync` | `customer.cart.sync` | `CustomerDashboardController@syncKeranjang` |
| **Pelanggan** | `DELETE /booking/hapus/{key}` | `customer.cart.remove` | `CustomerDashboardController@hapusKeranjang` |
| **Pelanggan** | `POST /booking/konfirmasi` | `customer.booking.store` | `CustomerDashboardController@storeBooking` |
| **Pelanggan** | `GET /booking/{id}` | `customer.booking.show` | `CustomerDashboardController@showBooking` |
| **Pelanggan** | `GET/PUT /booking/{id}/edit` | `customer.booking.edit`, `update` | `CustomerDashboardController@editBooking`, `updateBooking` |
| **Pelanggan** | `POST/PUT/DELETE /booking/{id}/bayar` | `customer.booking.pay*` | `CustomerDashboardController@uploadPayment`, `updatePayment`, `deletePayment` |
| **Pelanggan** | `POST /booking/{id}/batalkan` | `customer.booking.cancel` | `CustomerDashboardController@cancelBooking` |
| **Kasir** | `GET /kasir/dashboard` | `kasir.dashboard` | `KasirDashboardController@index` |
| **Kasir** | `GET /kasir/transaksi` | `kasir.transactions.index` | `KasirDashboardController@transactions` |
| **Kasir** | `GET/POST /kasir/transaksi/buat` | `kasir.transactions.create`, `store` | `KasirDashboardController@createBooking`, `storeBooking` |
| **Kasir** | `GET /kasir/transaksi/{id}` | `kasir.transactions.show` | `KasirDashboardController@showTransaction` |
| **Kasir** | `GET/PUT /kasir/transaksi/{id}/edit` | `kasir.transactions.edit`, `update` | `KasirDashboardController@editTransaction`, `updateTransaction` |
| **Kasir** | `POST /kasir/transaksi/{id}/pembayaran/{paymentId}/verifikasi` | `kasir.payments.verify` | `KasirDashboardController@verifyPayment` |
| **Kasir** | `POST /kasir/transaksi/{id}/pembayaran/catat` | `kasir.payments.record` | `KasirDashboardController@recordManualPayment` |
| **Kasir** | `POST /kasir/transaksi/{id}/serah-terima` | `kasir.transactions.handover` | `KasirDashboardController@handoverBooking` |
| **Kasir** | `GET /kasir/pengembalian` | `kasir.returns.index` | `KasirDashboardController@returns` |
| **Kasir** | `POST /kasir/transaksi/{id}/kembali` | `kasir.transactions.return` | `KasirDashboardController@processReturn` |
| **Kasir** | `GET /kasir/transaksi/{id}/struk` | `kasir.transactions.receipt` | `KasirDashboardController@receipt` |
| **Admin** | `GET /admin/dashboard` | `admin.dashboard` | `Admin\DashboardController@index` |
| **Admin** | `GET/POST/PUT/DELETE /admin/kategori` | `admin.categories.*` | `Admin\CategoryController` |
| **Admin** | `GET/POST/PUT/DELETE /admin/alat` | `admin.equipment.*` | `Admin\EquipmentController` |
| **Admin** | `GET/POST/PUT/DELETE /admin/users` | `admin.users.*` | `Admin\UserController` |
| **Admin** | `GET/PUT /admin/pengaturan` | `admin.settings.*` | `Admin\SettingController` |
| **Owner** | `GET /owner/dashboard` | `owner.dashboard` | `OwnerDashboardController@index` |
| **Owner** | `GET /owner/laporan` | `owner.report` | `OwnerDashboardController@report` |
| **Owner** | `GET /owner/laporan/export-csv` | `owner.report.export-csv` | `OwnerDashboardController@exportCsv` |
