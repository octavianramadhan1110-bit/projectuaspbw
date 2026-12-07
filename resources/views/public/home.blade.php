@extends('layouts.public')

@section('content')
<!-- HERO -->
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
                    Cara Sewa
                </a>
            </div>
        </div>
    </div>
</section>

<!-- KATEGORI -->
<section id="kategori" class="section-kategori">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-3">
            <div>
                <h4 class="fw-bold mb-1 text-uppercase" style="letter-spacing: 0.5px;">Kategori Perlengkapan</h4>
                <div class="garis-judul mb-0"></div>
            </div>
        </div>

        <div class="row g-2 g-md-3 justify-content-center">
            <div class="col-6 col-md-4 col-lg-3">
                <a href="#katalog" class="text-decoration-none pilih-kategori" data-target="tenda">
                    <div class="kartu-kategori">
                        <img src="{{ asset('images/category/tenda.jpg') }}" alt="Tenda">
                        <div class="konten-kategori">
                            <div>
                                <h6>Tenda</h6>
                                <small>Kap. 2 - 6 Orang</small>
                            </div>
                            <span class="panah-kategori">→</span>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-6 col-md-4 col-lg-3">
                <a href="#katalog" class="text-decoration-none pilih-kategori" data-target="carrier">
                    <div class="kartu-kategori">
                        <img src="{{ asset('images/category/carrier.jpg') }}" alt="Tas & Carrier">
                        <div class="konten-kategori">
                            <div>
                                <h6>Tas & Carrier</h6>
                                <small>Carrier & Daypack</small>
                            </div>
                            <span class="panah-kategori">→</span>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-6 col-md-4 col-lg-3">
                <a href="#katalog" class="text-decoration-none pilih-kategori" data-target="masak">
                    <div class="kartu-kategori">
                        <img src="{{ asset('images/category/alat-masak.jpg') }}" alt="Alat Masak">
                        <div class="konten-kategori">
                            <div>
                                <h6>Alat Masak</h6>
                                <small>Kompor, Nesting, Gas</small>
                            </div>
                            <span class="panah-kategori">→</span>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-6 col-md-4 col-lg-3">
                <a href="#katalog" class="text-decoration-none pilih-kategori" data-target="tidur">
                    <div class="kartu-kategori">
                        <img src="{{ asset('images/category/alat-tidur.jpg') }}" alt="Alat Tidur">
                        <div class="konten-kategori">
                            <div>
                                <h6>Alat Tidur</h6>
                                <small>Sleeping Bag & Matras</small>
                            </div>
                            <span class="panah-kategori">→</span>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-6 col-md-4 col-lg-3">
                <a href="#katalog" class="text-decoration-none pilih-kategori" data-target="penerangan">
                    <div class="kartu-kategori">
                        <img src="{{ asset('images/category/penerangan.jpg') }}" alt="Penerangan">
                        <div class="konten-kategori">
                            <div>
                                <h6>Penerangan</h6>
                                <small>Headlamp & Lentera</small>
                            </div>
                            <span class="panah-kategori">→</span>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-6 col-md-4 col-lg-3">
                <a href="#katalog" class="text-decoration-none pilih-kategori" data-target="camp-gear">
                    <div class="kartu-kategori">
                        <img src="{{ asset('images/category/camp-gear.jpg') }}" alt="Camp Gear">
                        <div class="konten-kategori">
                            <div>
                                <h6>Camp Gear</h6>
                                <small>Kursi, Meja, Flysheet</small>
                            </div>
                            <span class="panah-kategori">→</span>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-6 col-md-4 col-lg-3">
                <a href="#katalog" class="text-decoration-none pilih-kategori" data-target="pakaian">
                    <div class="kartu-kategori">
                        <img src="{{ asset('images/category/pakaian-sepatu.jpg') }}" alt="Pakaian & Sepatu">
                        <div class="konten-kategori">
                            <div>
                                <h6>Pakaian & Sepatu</h6>
                                <small>Jaket, Sepatu, Ponco</small>
                            </div>
                            <span class="panah-kategori">→</span>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-6 col-md-4 col-lg-3">
    <a href="#katalog" class="text-decoration-none pilih-kategori" data-target="beli">
        <div class="kartu-kategori">
            <img src="{{ asset('images/category/logistik.jpg') }}" alt="Logistik & Beli">
            <div class="konten-kategori">
                <div>
                    <h6>Logistik & Beli</h6>
                    <small>Hand Warmer, Emergency Blanket</small>
                </div>
                <span class="panah-kategori">→</span>
            </div>
        </div>
    </a>
</div>
        </div>
    </div>
</section>

<!-- KEUNGGULAN -->
<section class="py-4 section-keunggulan">
    <div class="container py-2">
        <div class="row g-4 align-items-center">
            <!-- Kiri: Judul Utama -->
            <div class="col-lg-4">
                <h4 class="fw-bold text-white text-uppercase mb-2" style="line-height: 1.2;">
                    Kenapa Harus Sewa di WB Adventure?
                </h4>
                <div class="garis-judul mb-3"></div>
                <p class="text-white-50 small mb-0" style="line-height: 1.65;">
                    Standar lapangan kami memastikan setiap perlengkapan yang kamu bawa naik dalam kondisi bersih, lengkap, dan siap pakai.
                </p>
            </div>

            <!-- Kanan: Grid 2x2 Ringkas -->
            <div class="col-lg-8">
                <div class="row g-0 keunggulan-grid">
                    <div class="col-md-6">
                        <div class="keunggulan-item">
                            <div class="keunggulan-num">01</div>
                            <h6 class="fw-bold text-white text-uppercase mb-1 small">QC & Cuci Rutin</h6>
                            <p class="text-white-50 mb-0" style="font-size: 0.8rem; line-height: 1.5;">
                                Tenda, sleeping bag, dan carrier selalu dicuci bersih serta dicek kelengkapannya sebelum serah terima.
                            </p>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="keunggulan-item">
                            <div class="keunggulan-num">02</div>
                            <h6 class="fw-bold text-white text-uppercase mb-1 small">Stok Real-Time</h6>
                            <p class="text-white-50 mb-0" style="font-size: 0.8rem; line-height: 1.5;">
                                Cek ketersediaan unit langsung dari website dan kunci pesananmu tanpa takut kehabisan di hari H.
                            </p>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="keunggulan-item">
                            <div class="keunggulan-num">03</div>
                            <h6 class="fw-bold text-white text-uppercase mb-1 small">Hitungan 24 Jam Penuh</h6>
                            <p class="text-white-50 mb-0" style="font-size: 0.8rem; line-height: 1.5;">
                                Durasi sewa dihitung transparan per 24 jam sejak waktu ambil, fleksibel untuk jadwal pendakianmu.
                            </p>
                        </div>
                    </div>

                    <div class="col-md-6">
    <div class="keunggulan-item">
        <div class="keunggulan-num">04</div>
        <h6 class="fw-bold text-white text-uppercase mb-1 small">Harga Transparan</h6>
        <p class="text-white-50 mb-0" style="font-size: 0.8rem; line-height: 1.5;">
            Tarif sewa jelas sejak awal tanpa biaya tersembunyi, pas di kantong pelajar maupun pendaki umum.
        </p>
    </div>
</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- KATALOG -->
<section id="katalog" class="py-5 section-katalog">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-3 gap-2">
            <div>
                <h4 class="fw-bold mb-1 text-uppercase" style="letter-spacing: 0.5px;">Katalog Alat Populer</h4>
                <div class="garis-judul mb-2"></div>
                <p class="text-muted small mb-0">Unit terawat, bersih, dan siap langsung dipakai mendaki atau camping</p>
            </div>
            <a href="#" class="btn btn-outline-dark btn-sm fw-semibold px-3">Lihat Semua →</a>
        </div>

        <div class="d-flex flex-wrap gap-2 mb-4" id="filter-katalog">
            <button type="button" class="btn btn-sm px-3 btn-filter active" data-filter="all">Semua</button>
            <button type="button" class="btn btn-sm px-3 btn-filter" data-filter="tenda">Tenda</button>
            <button type="button" class="btn btn-sm px-3 btn-filter" data-filter="carrier">Tas & Carrier</button>
            <button type="button" class="btn btn-sm px-3 btn-filter" data-filter="masak">Alat Masak</button>
            <button type="button" class="btn btn-sm px-3 btn-filter" data-filter="tidur">Alat Tidur</button>
            <button type="button" class="btn btn-sm px-3 btn-filter" data-filter="penerangan">Penerangan</button>
            <button type="button" class="btn btn-sm px-3 btn-filter" data-filter="camp-gear">Camp Gear</button>
            <button type="button" class="btn btn-sm px-3 btn-filter" data-filter="pakaian">Pakaian & Sepatu</button>
            <button type="button" class="btn btn-sm px-3 btn-filter" data-filter="beli">Logistik & Beli</button>
        </div>

        <div class="row g-3 g-md-4">
            <div class="col-6 col-md-4 col-lg-3 item-katalog" data-kategori="tenda">
                <div class="kartu-produk h-100 d-flex flex-column">
                    <div class="foto-produk-wrap">
                        <img src="{{ asset('images/category/tenda.jpg') }}" alt="Tenda 4P">
                        <span class="badge-stok">Stok: 5</span>
                    </div>
                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <span class="label-kategori mb-1">Tenda</span>
                        <h6 class="fw-bold mb-1 text-dark">Tenda Kapasitas 4 Orang</h6>
                        <p class="text-muted small mb-3" style="font-size: 0.78rem;">Double layer tahan hujan, frame kokoh, kapasitas 4 orang.</p>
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

            <div class="col-6 col-md-4 col-lg-3 item-katalog" data-kategori="tenda">
                <div class="kartu-produk h-100 d-flex flex-column">
                    <div class="foto-produk-wrap">
                        <img src="{{ asset('images/category/tenda.jpg') }}" alt="Tenda 2P">
                        <span class="badge-stok">Stok: 7</span>
                    </div>
                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <span class="label-kategori mb-1">Tenda</span>
                        <h6 class="fw-bold mb-1 text-dark">Tenda Kapasitas 2 Orang</h6>
                        <p class="text-muted small mb-3" style="font-size: 0.78rem;">Ringan dan ringkas untuk solo atau berdua, full seam seal.</p>
                        <div class="mt-auto pt-2 border-top d-flex justify-content-between align-items-center">
                            <div>
                                <span class="fw-bold" style="color: var(--warna-tombol);">Rp 25.000</span>
                                <small class="text-muted" style="font-size: 0.72rem;">/24j</small>
                            </div>
                            <a href="#" class="btn btn-utama btn-sm px-3">Sewa</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-4 col-lg-3 item-katalog" data-kategori="carrier">
                <div class="kartu-produk h-100 d-flex flex-column">
                    <div class="foto-produk-wrap">
                        <img src="{{ asset('images/category/carrier.jpg') }}" alt="Carrier">
                        <span class="badge-stok">Stok: 8</span>
                    </div>
                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <span class="label-kategori mb-1">Tas & Carrier</span>
                        <h6 class="fw-bold mb-1 text-dark">Carrier 60L</h6>
                        <p class="text-muted small mb-3" style="font-size: 0.78rem;">Backsystem empuk rangka aluminium, sudah termasuk raincover.</p>
                        <div class="mt-auto pt-2 border-top d-flex justify-content-between align-items-center">
                            <div>
                                <span class="fw-bold" style="color: var(--warna-tombol);">Rp 25.000</span>
                                <small class="text-muted" style="font-size: 0.72rem;">/24j</small>
                            </div>
                            <a href="#" class="btn btn-utama btn-sm px-3">Sewa</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-4 col-lg-3 item-katalog" data-kategori="masak">
                <div class="kartu-produk h-100 d-flex flex-column">
                    <div class="foto-produk-wrap">
                        <img src="{{ asset('images/category/alat-masak.jpg') }}" alt="Kompor Nesting">
                        <span class="badge-stok">Stok: 10</span>
                    </div>
                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <span class="label-kategori mb-1">Alat Masak</span>
                        <h6 class="fw-bold mb-1 text-dark">Kompor Kotak + Nesting</h6>
                        <p class="text-muted small mb-3" style="font-size: 0.78rem;">Kompor windproof portable lengkap dengan set panci nesting.</p>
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

            <div class="col-6 col-md-4 col-lg-3 item-katalog" data-kategori="tidur">
                <div class="kartu-produk h-100 d-flex flex-column">
                    <div class="foto-produk-wrap">
                        <img src="{{ asset('images/category/alat-tidur.jpg') }}" alt="Sleeping Bag">
                        <span class="badge-stok">Stok: 12</span>
                    </div>
                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <span class="label-kategori mb-1">Alat Tidur</span>
                        <h6 class="fw-bold mb-1 text-dark">Sleeping Bag Polar</h6>
                        <p class="text-muted small mb-3" style="font-size: 0.78rem;">Lapisan polar tebal dan hangat, sudah dicuci wangi siap pakai.</p>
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

            <div class="col-6 col-md-4 col-lg-3 item-katalog" data-kategori="penerangan">
                <div class="kartu-produk h-100 d-flex flex-column">
                    <div class="foto-produk-wrap">
                        <img src="{{ asset('images/category/penerangan.jpg') }}" alt="Headlamp">
                        <span class="badge-stok">Stok: 15</span>
                    </div>
                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <span class="label-kategori mb-1">Penerangan</span>
                        <h6 class="fw-bold mb-1 text-dark">Headlamp LED</h6>
                        <p class="text-muted small mb-3" style="font-size: 0.78rem;">Cahaya terang jarak jauh untuk summit, mode redup & SOS.</p>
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

            <div class="col-6 col-md-4 col-lg-3 item-katalog" data-kategori="camp-gear">
                <div class="kartu-produk h-100 d-flex flex-column">
                    <div class="foto-produk-wrap">
                        <img src="{{ asset('images/category/camp-gear.jpg') }}" alt="Kursi Meja Lipat">
                        <span class="badge-stok">Stok: 6</span>
                    </div>
                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <span class="label-kategori mb-1">Camp Gear</span>
                        <h6 class="fw-bold mb-1 text-dark">Kursi & Meja Lipat</h6>
                        <p class="text-muted small mb-3" style="font-size: 0.78rem;">Rangka kokoh ringan dibawa camping ceria atau campervan.</p>
                        <div class="mt-auto pt-2 border-top d-flex justify-content-between align-items-center">
                            <div>
                                <span class="fw-bold" style="color: var(--warna-tombol);">Rp 25.000</span>
                                <small class="text-muted" style="font-size: 0.72rem;">/24j</small>
                            </div>
                            <a href="#" class="btn btn-utama btn-sm px-3">Sewa</a>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Item Beli: Hand Warmer -->
<div class="col-6 col-md-4 col-lg-3 item-katalog" data-kategori="beli">
    <div class="kartu-produk h-100 d-flex flex-column">
        <div class="foto-produk-wrap">
            <img src="{{ asset('images/category/logistik.jpg') }}" alt="Hand Warmer">
            <span class="badge-stok">Stok: 20</span>
        </div>
        <div class="p-3 d-flex flex-column flex-grow-1">
            <span class="label-kategori mb-1">Logistik & Beli</span>
            <h6 class="fw-bold mb-1 text-dark">Hand Warmer</h6>
            <p class="text-muted small mb-3" style="font-size: 0.78rem;">Penghangat tangan instan sekali pakai, tahan hingga 8–10 jam untuk suhu dingin.</p>
            <div class="mt-auto pt-2 border-top d-flex justify-content-between align-items-center">
                <div>
                    <span class="fw-bold" style="color: var(--warna-tombol);">Rp 10.000</span>
                    <small class="text-muted" style="font-size: 0.72rem;">/pcs</small>
                </div>
                <a href="#" class="btn btn-utama btn-sm px-3">Beli</a>
            </div>
        </div>
    </div>
</div>

<!-- Item Beli: Emergency Blanket -->
<div class="col-6 col-md-4 col-lg-3 item-katalog" data-kategori="beli">
    <div class="kartu-produk h-100 d-flex flex-column">
        <div class="foto-produk-wrap">
            <img src="{{ asset('images/category/logistik.jpg') }}" alt="Emergency Blanket">
            <span class="badge-stok">Stok: 15</span>
        </div>
        <div class="p-3 d-flex flex-column flex-grow-1">
            <span class="label-kategori mb-1">Logistik & Beli</span>
            <h6 class="fw-bold mb-1 text-dark">Emergency Blanket</h6>
            <p class="text-muted small mb-3" style="font-size: 0.78rem;">Selimut thermal foil penahan panas tubuh darurat, ringan dan wajib dibawa mendaki.</p>
            <div class="mt-auto pt-2 border-top d-flex justify-content-between align-items-center">
                <div>
                    <span class="fw-bold" style="color: var(--warna-tombol);">Rp 15.000</span>
                    <small class="text-muted" style="font-size: 0.72rem;">/pcs</small>
                </div>
                <a href="#" class="btn btn-utama btn-sm px-3">Beli</a>
            </div>
        </div>
    </div>
</div>
            </div>
        </div>
</section>

<!-- CARA SEWA -->
<section id="cara-sewa" class="py-5 section-cara-sewa">
    <div class="container py-2">
        <div class="row g-5 align-items-start">
            <div class="col-lg-5">
                <h4 class="fw-bold mb-2 text-white text-uppercase" style="letter-spacing: 0.5px;">Cara Sewa di Website</h4>
                <div class="garis-judul mb-3"></div>
                <p class="text-white-50 small mb-0" style="line-height: 1.7;">
                    Semua pemesanan dilakukan langsung lewat sistem web untuk mengunci stok secara real-time. Disarankan booking minimal H-1 sebelum berangkat.
                </p>

                <div class="aturan-sewa-box">
                    <div class="d-flex justify-content-between py-2 border-bottom border-white border-opacity-10 small">
                        <span class="text-white-50">Hitungan Sewa</span>
                        <span class="fw-semibold text-white">Per 24 Jam</span>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom border-white border-opacity-10 small">
                        <span class="text-white-50">Syarat Ambil Unit</span>
                        <span class="fw-semibold text-white">Titip KTP / SIM Asli</span>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom border-white border-opacity-10 small">
                        <span class="text-white-50">Pembayaran</span>
                        <span class="fw-semibold text-white">Transfer / Bayar di Kasir</span>
                    </div>
                    <div class="d-flex justify-content-between py-2 small">
                        <span class="text-white-50">Telat Kembali</span>
                        <span class="fw-semibold" style="color: #FFA06B;">Denda per jam</span>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="step-row">
                    <div class="step-num">01</div>
                    <div>
                        <h6 class="fw-bold text-white mb-1">Daftar atau Login Akun</h6>
                        <p class="small text-white-50 mb-0">Buat akun penyewa dulu supaya kamu bisa memantau status booking, riwayat sewa, dan bukti pesanan.</p>
                    </div>
                </div>
                <div class="step-row">
                    <div class="step-num">02</div>
                    <div>
                        <h6 class="fw-bold text-white mb-1">Pilih Alat & Tentukan Jadwal</h6>
                        <p class="small text-white-50 mb-0">Klik tombol <strong>Sewa</strong> pada alat di katalog, lalu isi tanggal dan jam pengambilan serta pengembalian. Total biaya otomatis terhitung.</p>
                    </div>
                </div>
                <div class="step-row">
                    <div class="step-num">03</div>
                    <div>
                        <h6 class="fw-bold text-white mb-1">Checkout & Kunci Stok</h6>
                        <p class="small text-white-50 mb-0">Konfirmasi pesanan dan selesaikan pembayaran sesuai metode yang dipilih. Stok alat langsung terkunci atas namamu.</p>
                    </div>
                </div>
                <div class="step-row">
                    <div class="step-num">04</div>
                    <div>
                        <h6 class="fw-bold text-white mb-1">Ambil di Basecamp</h6>
                        <p class="small text-white-50 mb-0">Datang ke basecamp Cijambe, tunjukkan bukti booking dari halaman akunmu, cek kondisi alat bareng admin, lalu titipkan KTP/SIM asli.</p>
                    </div>
                </div>

                <div class="pt-4 d-flex flex-wrap gap-2">
                    <a href="#katalog" class="btn btn-utama px-4">Mulai Pilih Alat</a>
                    <a href="#" class="btn btn-outline-light px-4">Daftar Akun</a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- LOKASI & KONTAK -->
<section id="kontak" class="py-5 section-kontak">
    <div class="container">
        <div class="row g-4 align-items-center">
            <div class="col-lg-5">
                <h4 class="fw-bold mb-1 text-uppercase" style="letter-spacing: 0.5px;">Lokasi Basecamp</h4>
                <div class="garis-judul mb-3"></div>
                <p class="text-muted small mb-4" style="line-height: 1.7;">
                    Ambil pesanan atau cek kondisi alat langsung di basecamp WB Adventure. Ada pertanyaan soal rute atau ketersediaan? Langsung hubungi kami.
                </p>

                <div class="mb-4 small">
                    <div class="fw-bold text-dark mb-1">WB Adventure Outdoor Rental</div>
                    <div class="text-muted">Cijambe, Kabupaten Subang, Jawa Barat</div>
                    <div class="text-muted mt-1">Buka setiap hari: <strong>08.00 – 21.00 WIB</strong></div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <a href="https://wa.me/6282151986621?text=Halo%20WB%20Adventure%2C%20saya%20mau%20tanya%20soal%20sewa%20alat." target="_blank" class="btn btn-wa px-4 py-2">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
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
                <div class="peta-wrap shadow-sm">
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
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const isLoggedIn = @json(auth()->check());
    const limitGuest = 8;

    const filterButtons = document.querySelectorAll('#filter-katalog .btn-filter');
    const categoryLinks = document.querySelectorAll('.pilih-kategori');
    const items = document.querySelectorAll('.item-katalog');
    const infoLimit = document.getElementById('info-limit-katalog');

    function applyFilter(kategori) {
        let tampil = 0;

        items.forEach((item) => {
            const itemKat = item.getAttribute('data-kategori');
            const cocok = (kategori === 'all' || itemKat === kategori);

            if (cocok) {
                if (kategori === 'all' && !isLoggedIn && tampil >= limitGuest) {
                    item.classList.add('d-none');
                } else {
                    item.classList.remove('d-none');
                    tampil++;
                }
            } else {
                item.classList.add('d-none');
            }
        });

        if (infoLimit) {
            if (kategori === 'all' && !isLoggedIn && items.length > limitGuest) {
                infoLimit.classList.remove('d-none');
            } else {
                infoLimit.classList.add('d-none');
            }
        }

        filterButtons.forEach((btn) => {
            btn.classList.toggle('active', btn.getAttribute('data-filter') === kategori);
        });
    }

    filterButtons.forEach((btn) => {
        btn.addEventListener('click', function () {
            applyFilter(this.getAttribute('data-filter'));
        });
    });

    categoryLinks.forEach((link) => {
        link.addEventListener('click', function () {
            applyFilter(this.getAttribute('data-target'));
        });
    });

    applyFilter('all');
});
</script>

@endsection