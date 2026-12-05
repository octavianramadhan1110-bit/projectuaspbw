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
                            <img src="{{ asset('images/category/tenda.jpg') }}" alt="Tenda">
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
                            <img src="{{ asset('images/category/carrier.jpg') }}" alt="Carrier">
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
                            <img src="{{ asset('images/category/alat-masak.jpg') }}" alt="Alat Masak">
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
                            <img src="{{ asset('images/category/alat-tidur.jpg') }}" alt="Alat Tidur">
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
                            <img src="{{ asset('images/category/penerangan.jpg') }}" alt="Penerangan">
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
                            <img src="{{ asset('images/category/camp-gear.jpg') }}" alt="Camp Gear">
                        </div>
                        <div class="info-kategori">
                            <h6 class="text-dark">Camp Gear</h6>
                            <small>Kursi & Meja Lipat</small>
                        </div>
                    </div>
                </a>
            </div>
        </div>
    </div> 
</section>

<!-- SECTION KATALOG (Latar Sage Tipis biar kartu putihnya menonjol) -->
<section id="katalog" class="py-5 section-sage">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-3 gap-2">
            <div>
                <h3 class="fw-bold mb-1">Katalog Alat Populer</h3>
                <div class="garis-judul mb-2"></div>
                <p class="text-muted small mb-0">Unit terawat, bersih, dan siap langsung dipakai mendaki atau camping</p>
            </div>
            <a href="#" class="btn btn-outline-dark btn-sm fw-semibold px-3">Lihat Semua →</a>
        </div>

        <!-- Filter Kategori -->
        <div class="d-flex flex-wrap gap-2 mb-4" id="filter-katalog">
            <button type="button" class="btn btn-sm btn-utama px-3 filter-btn active" data-filter="all">Semua</button>
            <button type="button" class="btn btn-sm btn-outline-secondary bg-white px-3 filter-btn" data-filter="tenda">Tenda</button>
            <button type="button" class="btn btn-sm btn-outline-secondary bg-white px-3 filter-btn" data-filter="carrier">Carrier</button>
            <button type="button" class="btn btn-sm btn-outline-secondary bg-white px-3 filter-btn" data-filter="masak">Alat Masak</button>
            <button type="button" class="btn btn-sm btn-outline-secondary bg-white px-3 filter-btn" data-filter="tidur">Alat Tidur</button>
            <button type="button" class="btn btn-sm btn-outline-secondary bg-white px-3 filter-btn" data-filter="penerangan">Penerangan</button>
            <button type="button" class="btn btn-sm btn-outline-secondary bg-white px-3 filter-btn" data-filter="camp-gear">Camp Gear</button>
        </div>

        <!-- Grid 8 Produk -->
        <div class="row g-3 g-md-4">
            <!-- 1 -->
            <div class="col-6 col-md-4 col-lg-3 item-katalog" data-kategori="tenda">
                <div class="kartu-produk h-100 d-flex flex-column overflow-hidden">
                    <div class="position-relative" style="height: 170px;">
                        <img src="{{ asset('images/category/tenda.jpg') }}" alt="Tenda Borneo 4P" class="w-100 h-100" style="object-fit: cover;">
                        <span class="badge position-absolute top-0 start-0 m-2" style="background-color: #15291B;">Stok: 5</span>
                    </div>
                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <small class="text-muted fw-semibold mb-1" style="font-size: 0.7rem;">TENDA</small>
                        <h6 class="fw-bold mb-1 text-dark">Tenda Eiger Borneo 4P</h6>
                        <p class="text-muted small mb-3" style="font-size: 0.8rem;">Double layer tahan hujan, frame alloy, kapasitas 4 orang.</p>
                        <div class="mt-auto pt-2 border-top d-flex justify-content-between align-items-center">
                            <div>
                                <span class="fw-bold" style="color: var(--warna-tombol);">Rp 45.000</span>
                                <small class="text-muted" style="font-size: 0.72rem;">/24j</small>
                            </div>
                            <a href="#" class="btn btn-utama btn-sm px-3">Sewa</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2 -->
            <div class="col-6 col-md-4 col-lg-3 item-katalog" data-kategori="tenda">
                <div class="kartu-produk h-100 d-flex flex-column overflow-hidden">
                    <div class="position-relative" style="height: 170px;">
                        <img src="{{ asset('images/category/tenda.jpg') }}" alt="Tenda Java 2P" class="w-100 h-100" style="object-fit: cover;">
                        <span class="badge position-absolute top-0 start-0 m-2" style="background-color: #15291B;">Stok: 7</span>
                    </div>
                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <small class="text-muted fw-semibold mb-1" style="font-size: 0.7rem;">TENDA</small>
                        <h6 class="fw-bold mb-1 text-dark">Tenda Tendaki Java 2 Pro</h6>
                        <p class="text-muted small mb-3" style="font-size: 0.8rem;">Ringan dan ringkas untuk solo atau berdua, full seam seal.</p>
                        <div class="mt-auto pt-2 border-top d-flex justify-content-between align-items-center">
                            <div>
                                <span class="fw-bold" style="color: var(--warna-tombol);">Rp 30.000</span>
                                <small class="text-muted" style="font-size: 0.72rem;">/24j</small>
                            </div>
                            <a href="#" class="btn btn-utama btn-sm px-3">Sewa</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3 -->
            <div class="col-6 col-md-4 col-lg-3 item-katalog" data-kategori="carrier">
                <div class="kartu-produk h-100 d-flex flex-column overflow-hidden">
                    <div class="position-relative" style="height: 170px;">
                        <img src="{{ asset('images/category/carrier.jpg') }}" alt="Carrier 60L" class="w-100 h-100" style="object-fit: cover;">
                        <span class="badge position-absolute top-0 start-0 m-2" style="background-color: #15291B;">Stok: 8</span>
                    </div>
                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <small class="text-muted fw-semibold mb-1" style="font-size: 0.7rem;">CARRIER</small>
                        <h6 class="fw-bold mb-1 text-dark">Carrier Consina Tarebbi 60L</h6>
                        <p class="text-muted small mb-3" style="font-size: 0.8rem;">Backsystem empuk rangka aluminium, plus raincover.</p>
                        <div class="mt-auto pt-2 border-top d-flex justify-content-between align-items-center">
                            <div>
                                <span class="fw-bold" style="color: var(--warna-tombol);">Rp 30.000</span>
                                <small class="text-muted" style="font-size: 0.72rem;">/24j</small>
                            </div>
                            <a href="#" class="btn btn-utama btn-sm px-3">Sewa</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4 -->
            <div class="col-6 col-md-4 col-lg-3 item-katalog" data-kategori="masak">
                <div class="kartu-produk h-100 d-flex flex-column overflow-hidden">
                    <div class="position-relative" style="height: 170px;">
                        <img src="{{ asset('images/category/alat-masak.jpg') }}" alt="Paket Masak" class="w-100 h-100" style="object-fit: cover;">
                        <span class="badge position-absolute top-0 start-0 m-2" style="background-color: #15291B;">Stok: 10</span>
                    </div>
                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <small class="text-muted fw-semibold mb-1" style="font-size: 0.7rem;">ALAT MASAK</small>
                        <h6 class="fw-bold mb-1 text-dark">Kompor Kotak + Nesting</h6>
                        <p class="text-muted small mb-3" style="font-size: 0.8rem;">Kompor windproof portable lengkap dengan set panci nesting.</p>
                        <div class="mt-auto pt-2 border-top d-flex justify-content-between align-items-center">
                            <div>
                                <span class="fw-bold" style="color: var(--warna-tombol);">Rp 20.000</span>
                                <small class="text-muted" style="font-size: 0.72rem;">/24j</small>
                            </div>
                            <a href="#" class="btn btn-utama btn-sm px-3">Sewa</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 5 -->
            <div class="col-6 col-md-4 col-lg-3 item-katalog" data-kategori="tidur">
                <div class="kartu-produk h-100 d-flex flex-column overflow-hidden">
                    <div class="position-relative" style="height: 170px;">
                        <img src="{{ asset('images/category/alat-tidur.jpg') }}" alt="Sleeping Bag" class="w-100 h-100" style="object-fit: cover;">
                        <span class="badge position-absolute top-0 start-0 m-2" style="background-color: #15291B;">Stok: 12</span>
                    </div>
                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <small class="text-muted fw-semibold mb-1" style="font-size: 0.7rem;">ALAT TIDUR</small>
                        <h6 class="fw-bold mb-1 text-dark">Sleeping Bag Polar Bulu</h6>
                        <p class="text-muted small mb-3" style="font-size: 0.8rem;">Lapisan polar tebal dan hangat, sudah dicuci wangi siap pakai.</p>
                        <div class="mt-auto pt-2 border-top d-flex justify-content-between align-items-center">
                            <div>
                                <span class="fw-bold" style="color: var(--warna-tombol);">Rp 15.000</span>
                                <small class="text-muted" style="font-size: 0.72rem;">/24j</small>
                            </div>
                            <a href="#" class="btn btn-utama btn-sm px-3">Sewa</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 6 -->
            <div class="col-6 col-md-4 col-lg-3 item-katalog" data-kategori="penerangan">
                <div class="kartu-produk h-100 d-flex flex-column overflow-hidden">
                    <div class="position-relative" style="height: 170px;">
                        <img src="{{ asset('images/category/penerangan.jpg') }}" alt="Headlamp LED" class="w-100 h-100" style="object-fit: cover;">
                        <span class="badge position-absolute top-0 start-0 m-2" style="background-color: #15291B;">Stok: 15</span>
                    </div>
                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <small class="text-muted fw-semibold mb-1" style="font-size: 0.7rem;">PENERANGAN</small>
                        <h6 class="fw-bold mb-1 text-dark">Headlamp LED Waterproof</h6>
                        <p class="text-muted small mb-3" style="font-size: 0.8rem;">Cahaya terang jarak jauh untuk summit, mode redup & SOS.</p>
                        <div class="mt-auto pt-2 border-top d-flex justify-content-between align-items-center">
                            <div>
                                <span class="fw-bold" style="color: var(--warna-tombol);">Rp 10.000</span>
                                <small class="text-muted" style="font-size: 0.72rem;">/24j</small>
                            </div>
                            <a href="#" class="btn btn-utama btn-sm px-3">Sewa</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 7 -->
            <div class="col-6 col-md-4 col-lg-3 item-katalog" data-kategori="camp-gear">
                <div class="kartu-produk h-100 d-flex flex-column overflow-hidden">
                    <div class="position-relative" style="height: 170px;">
                        <img src="{{ asset('images/category/camp-gear.jpg') }}" alt="Kursi Meja Lipat" class="w-100 h-100" style="object-fit: cover;">
                        <span class="badge position-absolute top-0 start-0 m-2" style="background-color: #15291B;">Stok: 6</span>
                    </div>
                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <small class="text-muted fw-semibold mb-1" style="font-size: 0.7rem;">CAMP GEAR</small>
                        <h6 class="fw-bold mb-1 text-dark">Set Meja & 2 Kursi Lipat</h6>
                        <p class="text-muted small mb-3" style="font-size: 0.8rem;">Rangka kokoh ringan dibawa camping ceria atau campervan.</p>
                        <div class="mt-auto pt-2 border-top d-flex justify-content-between align-items-center">
                            <div>
                                <span class="fw-bold" style="color: var(--warna-tombol);">Rp 35.000</span>
                                <small class="text-muted" style="font-size: 0.72rem;">/24j</small>
                            </div>
                            <a href="#" class="btn btn-utama btn-sm px-3">Sewa</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 8 -->
            <div class="col-6 col-md-4 col-lg-3 item-katalog" data-kategori="tidur">
                <div class="kartu-produk h-100 d-flex flex-column overflow-hidden">
                    <div class="position-relative" style="height: 170px;">
                        <img src="{{ asset('images/category/alat-tidur.jpg') }}" alt="Matras Spons" class="w-100 h-100" style="object-fit: cover;">
                        <span class="badge position-absolute top-0 start-0 m-2" style="background-color: #15291B;">Stok: 20</span>
                    </div>
                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <small class="text-muted fw-semibold mb-1" style="font-size: 0.7rem;">ALAT TIDUR</small>
                        <h6 class="fw-bold mb-1 text-dark">Matras Spons Tebal 4mm</h6>
                        <p class="text-muted small mb-3" style="font-size: 0.8rem;">Alas tenda anti lembap dan dingin, dilengkapi tali pengikat.</p>
                        <div class="mt-auto pt-2 border-top d-flex justify-content-between align-items-center">
                            <div>
                                <span class="fw-bold" style="color: var(--warna-tombol);">Rp 5.000</span>
                                <small class="text-muted" style="font-size: 0.72rem;">/24j</small>
                            </div>
                            <a href="#" class="btn btn-utama btn-sm px-3">Sewa</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>



<!-- SECTION LOKASI & KONTAK -->
<section id="kontak" class="py-5 section-sage">
    <div class="container">
        <div class="box-kontak shadow-sm">
            <div class="row g-0 align-items-center">
                <div class="col-lg-5 p-4 p-md-5">
                    <h3 class="fw-bold mb-1">Basecamp WB Adventure</h3>
                    <div class="garis-judul mb-3"></div>
                    <p class="text-muted small mb-4" style="line-height: 1.7;">
                        Mau cek kondisi tenda langsung atau ambil pesanan? Langsung meluncur ke titik lokasi kami di Cijambe, Subang.
                    </p>

                    <div class="d-flex flex-wrap gap-2">
                        <a href="https://wa.me/6282151986621?text=Halo%20WB%20Adventure%2C%20saya%20mau%20tanya%20ketersediaan%20alat%20sewa." target="_blank" class="btn btn-wa px-4 py-2">
                            <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" fill="currentColor" viewBox="0 0 16 16">
                                <path d="M13.601 2.326A7.85 7.85 0 0 0 7.994 0C3.627 0 .068 3.558.064 7.926c0 1.399.366 2.76 1.057 3.965L0 16l4.204-1.102a7.9 7.9 0 0 0 3.79.965h.004c4.368 0 7.926-3.558 7.93-7.93A7.9 7.9 0 0 0 13.6 2.326zM7.994 14.521a6.6 6.6 0 0 1-3.356-.92l-.24-.144-2.494.654.666-2.433-.156-.251a6.56 6.56 0 0 1-1.007-3.505c0-3.626 2.957-6.584 6.591-6.584a6.56 6.56 0 0 1 4.66 1.931 6.56 6.56 0 0 1 1.928 4.66c-.004 3.639-2.961 6.592-6.592 6.592m3.615-4.934c-.197-.099-1.17-.578-1.353-.646-.182-.065-.315-.099-.445.099-.133.197-.513.646-.627.775-.114.133-.232.148-.43.05-.197-.1-.836-.308-1.592-.985-.59-.525-.985-1.175-1.103-1.372-.114-.198-.011-.304.088-.403.087-.088.197-.232.296-.346.1-.114.133-.198.198-.33.065-.134.034-.248-.015-.347-.05-.099-.445-1.076-.612-1.47-.16-.389-.323-.335-.445-.34h-.38c-.133 0-.346.05-.529.247s-.691.676-.691 1.647.707 1.913.806 2.042c.1.133 1.39 2.123 3.368 2.976.47.202.838.323 1.124.414.472.15.901.129 1.24.078.378-.056 1.17-.478 1.335-.94.165-.462.165-.858.114-.94-.05-.085-.182-.133-.38-.232"/>
                            </svg>
                            Chat WhatsApp
                        </a>
                        <a href="https://maps.app.goo.gl/2LGaqQMNpSeMzhkb9" target="_blank" class="btn btn-outline-dark px-3 py-2">
                            Buka Google Maps
                        </a>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div style="height: 290px;">
                        <iframe 
                            src="https://www.google.com/maps?q=WB+Adventure+Cijambe+Subang&output=embed" 
                            width="100%" 
                            height="100%" 
                            style="border:0;" 
                            allowfullscreen="" 
                            loading="lazy">
                        </iframe>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const buttons = document.querySelectorAll('.filter-btn');
    const items = document.querySelectorAll('.item-katalog');

    buttons.forEach(btn => {
        btn.addEventListener('click', function () {
            buttons.forEach(b => {
                b.classList.remove('btn-utama', 'active');
                b.classList.add('btn-outline-secondary', 'bg-white');
            });

            this.classList.remove('btn-outline-secondary', 'bg-white');
            this.classList.add('btn-utama', 'active');

            const filter = this.getAttribute('data-filter');
            items.forEach(item => {
                if (filter === 'all' || item.getAttribute('data-kategori') === filter) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        });
    });
});
</script>
@endsection