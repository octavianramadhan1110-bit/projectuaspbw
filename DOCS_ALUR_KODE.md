# Panduan Alur Kode & Arsitektur — WB Adventure Outdoor Rental

Dokumen ini disusun sebagai panduan teknis dan referensi presentasi untuk memahami struktur folder, alur kerja tiap role (**Pelanggan**, **Kasir**, **Admin**, **Owner**), logika bisnis inti, serta peta route aplikasi Laravel **WB Adventure**.

---

## 1. Peta Struktur Folder Proyek

### A. Backend (Laravel MVC)
```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── AuthController.php                  # Login (validasi spesifik email vs password), Register, Logout
│   │   ├── HomeController.php                  # Beranda publik, katalog aktif & stok real-time
│   │   ├── CustomerDashboardController.php     # Dashboard pelanggan, keranjang, checkout 24 jam, upload/CRUD bukti bayar
│   │   ├── KasirDashboardController.php        # Operasional kasir: verifikasi bayar, serah terima, pengembalian 24 jam, struk thermal
│   │   ├── OwnerDashboardController.php        # Dashboard eksekutif owner, grafik tren omzet, laporan transaksi & stok, export CSV
│   │   └── Admin/
│   │       ├── DashboardController.php         # Ringkasan inventaris & sistem admin
│   │       ├── CategoryController.php          # CRUD kategori perlengkapan
│   │       ├── EquipmentController.php         # CRUD inventaris alat (sewa vs beli putus)
│   │       ├── UserController.php              # Manajemen akun staff & pelanggan
│   │       └── SettingController.php           # Pengaturan toko, rekening, QRIS, DP minimal, dan skema denda
│   └── Middleware/
│       └── RoleMiddleware.php                  # Proteksi akses berdasarkan kolom users.role
└── Models/
    ├── User.php                                # Akun pengguna (pelanggan, kasir, admin, owner)
    ├── Category.php                            # Kategori perlengkapan outdoor
    ├── Equipment.php                           # Master alat + helper activeBookedQuantities() & isSaleOnly()
    ├── Booking.php                             # Header pesanan / transaksi + konstanta status
    ├── BookingItem.php                         # Detail item per booking (membedakan tipe 'sewa' vs 'jual')
    ├── Payment.php                             # Bukti pembayaran & status verifikasi (pending/valid/ditolak)
    ├── Penalty.php                             # Catatan denda keterlambatan & kerusakan
    └── Setting.php                             # Konfigurasi operasional dinamis (key-value)
```

### B. Views (Terpisah per Role)
```text
resources/views/
├── layouts/
│   ├── public.blade.php                        # Layout Beranda, Auth, & Halaman Pelanggan
│   ├── admin.blade.php                         # Layout Panel Admin (sidebar putih)
│   ├── kasir.blade.php                         # Layout Panel Kasir (sidebar putih + mode cetak)
│   └── owner.blade.php                         # Layout Panel Owner (sidebar putih + Chart.js)
├── public/                                     # Beranda / Company Profile & Katalog
├── Auth/                                       # login.blade.php & register.blade.php
├── customer/                                   # dashboard, booking (keranjang), booking-detail, booking-edit
├── kasir/                                      # dashboard, transactions (index, create, show, edit), returns, receipt (thermal)
├── admin/                                      # dashboard, equipment, categories, users, settings
└── owner/                                      # dashboard (KPI & Chart), laporan (Transaksi & Stok + cetak)
```

### C. Aset Frontend (CSS & JS Terpisah per Role)
```text
public/
├── css/
│   ├── theme.css                               # Design tokens global (--wb-green, --wb-orange, tipografi, tombol brand)
│   ├── admin/admin.css                         # Styling khusus Panel Admin
│   ├── kasir/kasir.css                         # Styling Panel Kasir, thumbnail bukti bayar, & @media print thermal 58mm
│   ├── owner/owner.css                         # Styling Panel Owner, chart, & format cetak laporan
│   └── public/public.css                       # Styling Beranda publik, Auth (Login/Register), & Pelanggan
└── js/
    ├── admin/admin.js                          # Interaksi modal & tabel Admin
    ├── kasir/kasir.js                          # Kalkulator booking manual, serah terima, pengembalian & denda, tombol cetak struk
    ├── owner/owner.js                          # Chart.js tren omzet, donut kontribusi kategori, filter laporan & modal detail
    └── public/public.js                        # Filter katalog, keranjang AJAX, hitungan blok 24 jam, toggle password login/register
```

---

## 2. Alur Kerja (Workflow) Lengkap per Role

### 1. Role Pelanggan (`pelanggan`)
1. **Jelajah Katalog (`/`):** Memilih perlengkapan dari katalog publik; tombol `+ Sewa` / stepper `[- qty +]` menyinkronkan keranjang ke session secara AJAX (`POST /booking/sync`).
2. **Keranjang & Checkout (`/booking`):**
   - Meninjau item yang dipilih (membedakan label `SEWA` vs `BELI PUTUS`).
   - Memilih **Tanggal Ambil**, **Tanggal Kembali**, dan **Janji Jam Pengambilan (`jam_sewa`)**. JavaScript otomatis menghitung blok **24 jam penuh** (`X hari (Y jam)`) serta menampilkan tanggal & jam batas pengembalian secara real-time.
   - Mengonfirmasi pesanan (`POST /booking/konfirmasi`) → status awal `pending`.
3. **Pembayaran (`/booking/{id}`):**
   - Mengunggah bukti transfer/QRIS (nominal maksimal sebesar sisa tagihan; tidak bisa upload ganda selama masih ada bukti berstatus `pending`).
   - Selama bukti masih `pending`, pelanggan dapat **mengedit** atau **menghapus** bukti pembayaran tersebut.
   - Selama belum ada bukti bayar terunggah, pelanggan juga bisa **mengedit pesanan** (`/booking/{id}/edit`) atau **membatalkan pesanan** (dibatasi maks. 3×/hari untuk mencegah spam).
4. **Pengambilan & Pelunasan:** Jika baru membayar DP, pelanggan datang ke basecamp sesuai jam ambil untuk serah terima alat + jaminan KTP/SIM asli dan melunasi sisa di kasir.

### 2. Role Kasir (`kasir`)
1. **Dashboard Kasir (`/kasir/dashboard`):** Memantau transaksi menunggu verifikasi, pesanan berjalan, dan peringatan keterlambatan berbasis 24 jam.
2. **Verifikasi Pembayaran (`/kasir/transaksi/{id}`):**
   - Memeriksa thumbnail bukti pembayaran (klik gambar untuk ukuran penuh), lalu klik **Terima** (status booking naik ke `confirmed`) atau **Tolak** dengan alasan.
   - Dapat mencatat pembayaran manual di counter/WA (Tunai, Transfer, QRIS) termasuk pelunasan sisa DP.
3. **Input Booking Manual (`/kasir/transaksi/buat`):** Mencatat pesanan walk-in atau via WhatsApp lengkap dengan `jam_sewa` (janji jam pengambilan) dan pilihan pelanggan terdaftar / buat akun walk-in otomatis.
4. **Serah Terima Alat (`POST /kasir/transaksi/{id}/serah-terima`):**
   - Mencatat stempel waktu aktual `[Serah Terima - dd/mm/YYYY HH:ii]` pada `bookings.notes`.
   - Untuk transaksi sewa, status berubah ke `ongoing` (*Sedang Disewa*).
   - Untuk transaksi murni **Beli Putus (`sale only`)**, status langsung selesai (`completed`) tanpa proses pengembalian.
5. **Pengembalian & Denda (`/kasir/pengembalian` & `POST /kasir/transaksi/{id}/kembali`):**
   - Sistem menghitung keterlambatan otomatis per blok 24 jam penuh sejak waktu serah terima aktual (`calculate24HourLateDays()`).
   - Kasir memeriksa kondisi alat, mengisi denda telat/rusak (bila ada), mencatat pelunasan akhir, lalu menyelesaikan transaksi (`completed`).
6. **Cetak Struk Thermal (`/kasir/transaksi/{id}/struk`):** Mencetak struk format gulung thermal **58mm/80mm** dengan font monospace dan garis putus-putus.

### 3. Role Admin (`admin`)
1. **Dashboard Admin (`/admin/dashboard`):** Memantau ringkasan jumlah inventaris, kategori, pengguna, dan status stok.
2. **Inventaris Alat (`/admin/alat`):** CRUD alat outdoor, mengatur foto, harga, stok total, status aktif, serta jenis item (**Sewa** vs **Beli Putus / Jual**).
3. **Kategori Alat (`/admin/kategori`):** CRUD kategori perlengkapan yang menyuplai filter katalog publik.
4. **Manajemen User (`/admin/users`):** CRUD akun `owner`, `admin`, `kasir`, dan `pelanggan`.
5. **Pengaturan Sistem (`/admin/pengaturan`):** Mengatur nama toko, alamat basecamp, jam buka, nomor WhatsApp, daftar rekening transfer, gambar QRIS, persentase minimal DP, syarat jaminan, dan skema denda keterlambatan (persentase atau nominal tetap).

### 4. Role Owner (`owner`)
1. **Dashboard Bisnis (`/owner/dashboard`):**
   - Filter periode global (`Mingguan`, `Bulanan`, `Tahunan`, `Semua Waktu`) yang menyaring seluruh KPI, grafik, dan performa alat secara konsisten.
   - 4 KPI inti: **Omzet Masuk**, **Piutang / Belum Lunas**, **Total Transaksi & AOV**, serta **Penyewa Aktif & Retensi (Repeat Rate)**.
   - Grafik **Tren Omzet** (Chart.js) dan Donut **Kontribusi Omzet per Kategori** (dalam Rupiah).
   - Tabel **Performa Alat** dengan tab *Terlaris* dan *Belum Disewa*.
2. **Laporan Transaksi & Stok (`/owner/laporan`):**
   - Filter berdasarkan periode (termasuk rentang tanggal custom), status transaksi, dan pencarian cepat.
   - Tab **Transaksi** (lengkap dengan modal detail) dan Tab **Stok Alat** (audit ketersediaan & omzet tiap item).
   - Mendukung **Export CSV** (`/owner/laporan/export-csv`) yang kompatibel dengan Microsoft Excel serta **Cetak Laporan** berformat kop surat resmi & kolom tanda tangan Owner.

---

## 3. Penjelasan Teknis Fitur Inti

### A. Autentikasi & Validasi Login Spesifik (`AuthController::login`)
- Sistem tidak lagi memberi pesan generik *"Email atau password salah"*.
- Langkah 1: Mencari user dengan `User::where('email', $credentials['email'])->first()`. Jika kosong → error pada field `email`: *"Email tidak terdaftar atau salah."*
- Langkah 2: Memverifikasi hash dengan `Hash::check($credentials['password'], $user->password)`. Jika salah → error pada field `password`: *"Password yang Anda masukkan salah."* dengan mempertahankan nilai input email (`withInput($request->only('email'))`).
- Langkah 3: `Auth::login($user, $remember)` + `$request->session()->regenerate()`, lalu redirect sesuai `role`.

### B. Pemisahan Item Sewa vs Beli Putus (`Equipment::TYPE_SEWA` vs `TYPE_JUAL`)
- **Perhitungan Harga:**
  - Item `sewa`: `subtotal = harga_per_hari × qty × total_days`
  - Item `jual` (Beli Putus): `subtotal = harga_satuan × qty` (dibayar 1×, tidak dikali jumlah hari).
- **Perhitungan Stok Aktif (`Equipment::activeBookedQuantities`):**
  - Item `sewa`: stok tertahan hanya selama status booking aktif (`pending`, `confirmed`, `ongoing`, dst.) pada rentang tanggal yang beririsan (`start_date < end AND end_date > start`), dan otomatis kembali tersedia saat `completed` atau `cancelled`.
  - Item `jual`: stok berkurang permanen untuk setiap transaksi yang **tidak dibatalkan**.
- **Alur Transaksi:** Pesanan murni beli putus tidak meminta tanggal kembali, tidak mewajibkan jaminan KTP, tidak masuk daftar pengembalian alat, dan langsung berstatus `completed` saat serah terima barang.

### C. Hitungan Durasi & Denda Berbasis Blok 24 Jam Penuh
- **Saat Checkout (Pelanggan & Kasir):**
  - Input `jam_sewa` (`HH:ii`) disimpan pada kolom `bookings.notes` dalam format `Jam Ambil: HH:ii` tanpa mengubah struktur migrasi tabel `bookings`.
  - Durasi dihitung dari blok 24 jam penuh (`ceil(selisihJam / 24)` minimal 1 hari / 24 jam).
- **Saat Serah Terima (`KasirDashboardController::handoverBooking`):**
  - Kasir mencatat stempel waktu aktual `[Serah Terima - dd/mm/YYYY HH:ii]` ke `bookings.notes`.
- **Saat Pengembalian (`KasirDashboardController::calculate24HourLateDays`):**
  - Batas kembali = `(start_date + jam aktual dari [Serah Terima ...] atau fallback Jam Ambil: HH:ii, default 09:00) + (total_days × 24 jam)`.
  - Jika waktu sekarang masih `<= batas kembali` → terlambat `0` hari.
  - Jika melewati batas jam tersebut → keterlambatan dihitung per blok 24 jam dibulatkan ke atas (`ceil(lateMinutes / 1440)`), lalu dikalikan tarif denda dari pengaturan Admin (`Setting::calculateLateFee`).

### D. Struk Printer Thermal 58mm / 80mm
- Layout di `resources/views/kasir/receipt.blade.php` menggunakan format struk vertikal ringkas (header toko, garis `dashed`, meta transaksi, daftar item 2 baris per item, rincian denda, total, dan footer).
- Di `public/css/kasir/kasir.css`, aturan `@page { size: 58mm auto; margin: 0; }` dan `@media print` menyembunyikan sidebar/topbar/tombol layar (`.no-print`) serta mengunci lebar `.receipt-thermal-paper` ke `58mm` agar hasil cetak pas di kertas gulung thermal tanpa terpotong atau melebar ke A4.

---

## 4. Daftar Route Utama Aplikasi (`routes/web.php`)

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
