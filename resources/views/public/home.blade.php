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
<section id="kategori" class="section-kategori">
    <div class="container">
        <!-- Header Section (Dirapatkan dari mb-5 ke mb-4) -->
        <div class="text-center mb-4">
            <h3 class="fw-bold mb-1">Kategori Perlengkapan</h3>
            <div class="garis-judul mx-auto mb-2"></div>
            <p class="text-muted small mb-0">Pilih jenis perlengkapan outdoor sesuai kebutuhan perjalananmu</p>
        </div>

        <!-- Grid Kartu Kategori (Gap dirapatkan ke g-2 g-md-3) -->
        <div class="row g-2 g-md-3 justify-content-center">
            <!-- Kategori 1: Tenda -->
            <div class="col-6 col-md-4 col-lg-2">
                <a href="#katalog" class="text-decoration-none">
                    <div class="kartu-kategori text-center h-100">
                        <div class="slot-foto-kategori">
                            <img src="{{ asset('images/catalog/tenda.jpg') }}" alt="Tenda">
                        </div>
                        <div class="info-kategori">
                            <h6 class="text-dark">Tenda</h6>
                            <small>Kap. 2 - 6 Orang</small>
                        </div>
                    </div>
                </a>
            </div>

            <!-- Kategori 2: Carrier -->
            <div class="col-6 col-md-4 col-lg-2">
                <a href="#katalog" class="text-decoration-none">
                    <div class="kartu-kategori text-center h-100">
                        <div class="slot-foto-kategori">
                            <img src="{{ asset('images/catalog/carrier.jpg') }}" alt="Carrier">
                        </div>
                        <div class="info-kategori">
                            <h6 class="text-dark">Carrier</h6>
                            <small>40L - 80L</small>
                        </div>
                    </div>
                </a>
            </div>

            <!-- Kategori 3: Alat Masak -->
            <div class="col-6 col-md-4 col-lg-2">
                <a href="#katalog" class="text-decoration-none">
                    <div class="kartu-kategori text-center h-100">
                        <div class="slot-foto-kategori">
                            <img src="{{ asset('images/catalog/alat-masak.jpg') }}" alt="Alat Masak">
                        </div>
                        <div class="info-kategori">
                            <h6 class="text-dark">Alat Masak</h6>
                            <small>Kompor & Nesting</small>
                        </div>
                    </div>
                </a>
            </div>

            <!-- Kategori 4: Alat Tidur -->
            <div class="col-6 col-md-4 col-lg-2">
                <a href="#katalog" class="text-decoration-none">
                    <div class="kartu-kategori text-center h-100">
                        <div class="slot-foto-kategori">
                            <img src="{{ asset('images/catalog/alat-tidur.jpg') }}" alt="Alat Tidur">
                        </div>
                        <div class="info-kategori">
                            <h6 class="text-dark">Alat Tidur</h6>
                            <small>Sleeping Bag & Matras</small>
                        </div>
                    </div>
                </a>
            </div>

            <!-- Kategori 5: Penerangan -->
            <div class="col-6 col-md-4 col-lg-2">
                <a href="#katalog" class="text-decoration-none">
                    <div class="kartu-kategori text-center h-100">
                        <div class="slot-foto-kategori">
                            <img src="{{ asset('images/catalog/penerangan.jpg') }}" alt="Penerangan">
                        </div>
                        <div class="info-kategori">
                            <h6 class="text-dark">Penerangan</h6>
                            <small>Headlamp & Lentera</small>
                        </div>
                    </div>
                </a>
            </div>

            <!-- Kategori 6: Camp Gear -->
            <div class="col-6 col-md-4 col-lg-2">
                <a href="#katalog" class="text-decoration-none">
                    <div class="kartu-kategori text-center h-100">
                        <div class="slot-foto-kategori">
                            <img src="{{ asset('images/catalog/camp-gear.jpg') }}" alt="Camp Gear">
                        </div>
                        <div class="info-kategori">
                            <h6 class="text-dark">Camp Gear</h6>
                            <small>Kursi & Meja Lipat</small>
                        </div>
                    </div>
                </a>
            </div>
        </div>
    </div> <!-- Penutup .container yang tadi sempat kurang -->
</section>
@endsection