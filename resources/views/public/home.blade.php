@extends('layouts.public')

@section('content')
<section id="beranda" class="hero-wb d-flex align-items-center">
    <div class="container">
        <div class="col-lg-7">
            <h1 class="hero-title mb-3">
                Siapkan Petualanganmu<br>Tanpa Ribet Beli Alat
            </h1>

            <p class="text-white-50 fs-5 mb-4">
                Sewa tenda, carrier, dan perlengkapan camping siap pakai di Subang.
            </p>

            <div class="d-flex flex-wrap gap-3">
    <a href="#katalog" class="btn btn-hero-utama rounded-pill px-4 py-2">
        Sewa Sekarang
    </a>
    <a href="#cara-sewa" class="btn btn-hero-kedua rounded-pill px-4 py-2">
        Lihat Katalog
    </a>
</div>
        </div>
    </div>
</section>

<!-- SECTION KATEGORI ALAT -->
<section id="kategori" class="section-kategori py-5">
    <div class="container py-3">
        <!-- Header Section -->
        <div class="text-center mb-5">
            <h2 class="fw-bold mb-2">Kategori Perlengkapan</h2>
            <div class="garis-judul mx-auto mb-3"></div>
            <p class="text-muted mb-0">Pilih jenis perlengkapan outdoor sesuai kebutuhan perjalananmu</p>
        </div>

        <!-- Grid Kartu Kategori -->
        <div class="row g-3 g-md-4 justify-content-center">
    <!-- Kategori 1: Tenda -->
    <div class="col-6 col-md-4 col-lg-2">
        <a href="#katalog" class="text-decoration-none">
            <div class="kartu-kategori text-center h-100">
                <div class="slot-foto-kategori">
                    <!-- Nanti tinggal masukkan <img src="..." alt="Tenda"> di sini -->
                </div>
                <div class="p-3">
                    <h6 class="fw-bold text-dark mb-1">Tenda</h6>
                    <small class="text-muted">Kap. 2 - 6 Orang</small>
                </div>
            </div>
        </a>
    </div>

    <!-- Kategori 2: Carrier -->
    <div class="col-6 col-md-4 col-lg-2">
        <a href="#katalog" class="text-decoration-none">
            <div class="kartu-kategori text-center h-100">
                <div class="slot-foto-kategori">
                    <!-- Nanti tinggal masukkan <img src="..." alt="Carrier"> di sini -->
                </div>
                <div class="p-3">
                    <h6 class="fw-bold text-dark mb-1">Carrier</h6>
                    <small class="text-muted">40L - 80L</small>
                </div>
            </div>
        </a>
    </div>

    <!-- Kategori 3: Alat Masak -->
    <div class="col-6 col-md-4 col-lg-2">
        <a href="#katalog" class="text-decoration-none">
            <div class="kartu-kategori text-center h-100">
                <div class="slot-foto-kategori">
                    <!-- Nanti tinggal masukkan <img src="..." alt="Alat Masak"> di sini -->
                </div>
                <div class="p-3">
                    <h6 class="fw-bold text-dark mb-1">Alat Masak</h6>
                    <small class="text-muted">Kompor & Nesting</small>
                </div>
            </div>
        </a>
    </div>

    <!-- Kategori 4: Alat Tidur -->
    <div class="col-6 col-md-4 col-lg-2">
        <a href="#katalog" class="text-decoration-none">
            <div class="kartu-kategori text-center h-100">
                <div class="slot-foto-kategori">
                    <!-- Nanti tinggal masukkan <img src="..." alt="Alat Tidur"> di sini -->
                </div>
                <div class="p-3">
                    <h6 class="fw-bold text-dark mb-1">Alat Tidur</h6>
                    <small class="text-muted">Sleeping Bag & Matras</small>
                </div>
            </div>
        </a>
    </div>

    <!-- Kategori 5: Penerangan -->
    <div class="col-6 col-md-4 col-lg-2">
        <a href="#katalog" class="text-decoration-none">
            <div class="kartu-kategori text-center h-100">
                <div class="slot-foto-kategori">
                    <!-- Nanti tinggal masukkan <img src="..." alt="Penerangan"> di sini -->
                </div>
                <div class="p-3">
                    <h6 class="fw-bold text-dark mb-1">Penerangan</h6>
                    <small class="text-muted">Headlamp & Lentera</small>
                </div>
            </div>
        </a>
    </div>

    <!-- Kategori 6: Camp Gear -->
    <div class="col-6 col-md-4 col-lg-2">
        <a href="#katalog" class="text-decoration-none">
            <div class="kartu-kategori text-center h-100">
                <div class="slot-foto-kategori">
                    <!-- Nanti tinggal masukkan <img src="..." alt="Camp Gear"> di sini -->
                </div>
                <div class="p-3">
                    <h6 class="fw-bold text-dark mb-1">Camp Gear</h6>
                    <small class="text-muted">Kursi & Meja Lipat</small>
                </div>
            </div>
        </a>
    </div>
</div>
</section>
@endsection