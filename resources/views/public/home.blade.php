@extends('layouts.public')

@section('content')
@php
    $tujuanSewa = route('login');
    if (auth()->check()) {
        $tujuanSewa = match (auth()->user()->role) {
            'owner' => route('owner.dashboard'),
            'admin' => route('admin.dashboard'),
            'kasir' => route('kasir.dashboard'),
            default => route('customer.booking'),
        };
    }

    $produkKatalog = [
        ['kat' => 'tenda',      'label' => 'Tenda',           'nama' => 'Tenda Kapasitas 4 Orang', 'desc' => 'Double layer tahan hujan, frame kokoh, kapasitas 4 orang.',          'harga' => 35000, 'stok' => 5,  'tipe' => 'sewa', 'foto' => 'images/category/tenda.jpg'],
        ['kat' => 'tenda',      'label' => 'Tenda',           'nama' => 'Tenda Kapasitas 2 Orang', 'desc' => 'Ringan dan ringkas untuk solo atau berdua, full seam seal.',         'harga' => 25000, 'stok' => 7,  'tipe' => 'sewa', 'foto' => 'images/category/tenda.jpg'],
        ['kat' => 'carrier',    'label' => 'Tas & Carrier',   'nama' => 'Carrier 60L',             'desc' => 'Backsystem empuk rangka aluminium, sudah termasuk raincover.',       'harga' => 25000, 'stok' => 8,  'tipe' => 'sewa', 'foto' => 'images/category/carrier.jpg'],
        ['kat' => 'masak',      'label' => 'Alat Masak',      'nama' => 'Kompor Kotak + Nesting',  'desc' => 'Kompor windproof portable lengkap dengan set panci nesting.',        'harga' => 20000, 'stok' => 10, 'tipe' => 'sewa', 'foto' => 'images/category/alat-masak.jpg'],
        ['kat' => 'tidur',      'label' => 'Alat Tidur',      'nama' => 'Sleeping Bag Polar',      'desc' => 'Lapisan polar tebal dan hangat, sudah dicuci wangi siap pakai.',     'harga' => 10000, 'stok' => 12, 'tipe' => 'sewa', 'foto' => 'images/category/alat-tidur.jpg'],
        ['kat' => 'penerangan', 'label' => 'Penerangan',      'nama' => 'Headlamp LED',            'desc' => 'Cahaya terang jarak jauh untuk summit, mode redup & SOS.',           'harga' => 10000, 'stok' => 15, 'tipe' => 'sewa', 'foto' => 'images/category/penerangan.jpg'],
        ['kat' => 'camp-gear',  'label' => 'Camp Gear',       'nama' => 'Kursi & Meja Lipat',      'desc' => 'Rangka kokoh ringan dibawa camping ceria atau campervan.',           'harga' => 25000, 'stok' => 6,  'tipe' => 'sewa', 'foto' => 'images/category/camp-gear.jpg'],
        ['kat' => 'beli',       'label' => 'Logistik & Beli', 'nama' => 'Hand Warmer',             'desc' => 'Penghangat tangan instan sekali pakai, tahan hingga 8–10 jam.',      'harga' => 10000, 'stok' => 20, 'tipe' => 'beli', 'foto' => 'images/category/logistik.jpg'],
        ['kat' => 'beli',       'label' => 'Logistik & Beli', 'nama' => 'Emergency Blanket',       'desc' => 'Selimut thermal foil penahan panas tubuh darurat saat mendaki.',     'harga' => 15000, 'stok' => 15, 'tipe' => 'beli', 'foto' => 'images/category/logistik.jpg'],
    ];

    $keranjang           = session('keranjang', []);
    $totalItemKeranjang  = collect($keranjang)->sum('qty');
    $totalHargaKeranjang = collect($keranjang)->sum(fn ($item) => $item['harga'] * $item['qty']);
@endphp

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
            <div class="col-lg-4">
                <h4 class="fw-bold text-white text-uppercase mb-2" style="line-height: 1.2;">
                    Kenapa Harus Sewa di WB Adventure?
                </h4>
                <div class="garis-judul mb-3"></div>
                <p class="text-white-50 small mb-0" style="line-height: 1.65;">
                    Standar lapangan kami memastikan setiap perlengkapan yang kamu bawa naik dalam kondisi bersih, lengkap, dan siap pakai.
                </p>
            </div>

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
            @if (auth()->check() && auth()->user()->role === 'pelanggan')
                <a href="{{ route('customer.booking') }}" class="btn btn-sm fw-semibold px-3 text-white" style="background-color: #1B4332;">
                    <i class="bi bi-cart3 me-1"></i> Keranjang (<span id="header-cart-count">{{ $totalItemKeranjang }}</span>)
                </a>
            @else
                <a href="{{ $tujuanSewa }}" class="btn btn-outline-dark btn-sm fw-semibold px-3">Lihat Semua →</a>
            @endif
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
            @foreach ($produkKatalog as $p)
                @php
                    $key = \Illuminate\Support\Str::slug($p['nama']);
                    $qtyDiKeranjang = $keranjang[$key]['qty'] ?? 0;
                @endphp
                <div class="col-6 col-md-4 col-lg-3 item-katalog" data-kategori="{{ $p['kat'] }}">
                    <div class="kartu-produk h-100 d-flex flex-column">
                        <div class="foto-produk-wrap">
                            <img src="{{ asset($p['foto']) }}" alt="{{ $p['nama'] }}">
                            <span class="badge-stok">Stok: {{ $p['stok'] }}</span>
                        </div>
                        <div class="p-3 d-flex flex-column flex-grow-1">
                            <span class="label-kategori mb-1">{{ $p['label'] }}</span>
                            <h6 class="fw-bold mb-1 text-dark">{{ $p['nama'] }}</h6>
                            <p class="text-muted small mb-3" style="font-size: 0.78rem;">{{ $p['desc'] }}</p>

                            <div class="mt-auto pt-2 border-top">
                                <div class="mb-2">
                                    <span class="fw-bold" style="color: var(--warna-tombol);">
                                        Rp {{ number_format($p['harga'], 0, ',', '.') }}
                                    </span>
                                    <small class="text-muted" style="font-size: 0.72rem;">
                                        /{{ $p['tipe'] === 'beli' ? 'pcs' : '24j' }}
                                    </small>
                                </div>

                                @if (auth()->check() && auth()->user()->role === 'pelanggan')
                                    <div class="cart-control"
                                         data-key="{{ $key }}"
                                         data-alat="{{ $p['nama'] }}"
                                         data-harga="{{ $p['harga'] }}"
                                         data-tipe="{{ $p['tipe'] }}"
                                         data-foto="{{ $p['foto'] }}"
                                         data-stok="{{ $p['stok'] }}"
                                         data-qty="{{ $qtyDiKeranjang }}">

                                        <button type="button"
                                                class="btn btn-utama btn-sm w-100 btn-add-first {{ $qtyDiKeranjang > 0 ? 'd-none' : '' }}">
                                            + {{ $p['tipe'] === 'beli' ? 'Beli' : 'Sewa' }}
                                        </button>

                                        <div class="d-flex align-items-center justify-content-between gap-1 qty-stepper {{ $qtyDiKeranjang > 0 ? '' : 'd-none' }}">
                                            <button type="button" class="btn btn-outline-success btn-sm px-2 btn-minus">
                                                <i class="bi bi-dash"></i>
                                            </button>
                                            <span class="fw-bold small qty-display">{{ $qtyDiKeranjang }}</span>
                                            <button type="button" class="btn btn-success btn-sm px-2 btn-plus" style="background-color: #1B4332; border-color: #1B4332;">
                                                <i class="bi bi-plus"></i>
                                            </button>
                                        </div>
                                    </div>
                                @else
                                    <a href="{{ $tujuanSewa }}" class="btn btn-utama btn-sm w-100">
                                        {{ $p['tipe'] === 'beli' ? 'Beli' : 'Sewa' }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- Bar Keranjang Melayang Real-Time --}}
@if (auth()->check() && auth()->user()->role === 'pelanggan')
    <div id="floating-cart-bar"
         class="shadow-lg rounded-pill px-4 py-2 text-white d-flex align-items-center gap-3 {{ $totalItemKeranjang > 0 ? '' : 'd-none' }}"
         style="position: fixed; bottom: 24px; right: 24px; z-index: 1050; background-color: #1B4332;">
        <div>
            <div class="small fw-bold"><span id="float-cart-count">{{ $totalItemKeranjang }}</span> item dipilih</div>
            <div class="text-white-50" style="font-size: 0.75rem;">
                Estimasi <span id="float-cart-total" class="text-white fw-semibold">Rp {{ number_format($totalHargaKeranjang, 0, ',', '.') }}</span>
            </div>
        </div>
        <a href="{{ route('customer.booking') }}" class="btn btn-light btn-sm rounded-pill fw-semibold px-3" style="color: #1B4332;">
            Checkout <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>
@endif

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
                        <h6 class="fw-bold text-white mb-1">Pilih Alat & Atur Jumlah</h6>
                        <p class="small text-white-50 mb-0">Klik <strong>+ Sewa</strong> pada alat di katalog lalu atur jumlahnya langsung, kemudian tentukan jadwal di halaman checkout.</p>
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
                    @guest
                        <a href="{{ route('register') }}" class="btn btn-outline-light px-4">Daftar Akun</a>
                    @endguest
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

    // --- AJAX Keranjang [ - ] qty [ + ] tanpa reload ---
    const syncUrl     = @json(auth()->check() && auth()->user()->role === 'pelanggan' ? route('customer.cart.sync') : '');
    const csrfToken   = @json(csrf_token());
    const floatBar    = document.getElementById('floating-cart-bar');
    const floatCount  = document.getElementById('float-cart-count');
    const floatTotal  = document.getElementById('float-cart-total');
    const headerCount = document.getElementById('header-cart-count');

    async function updateCart(control, newQty) {
        const stok = parseInt(control.dataset.stok) || 20;
        const qty  = Math.max(0, Math.min(stok, newQty));

        control.dataset.qty = qty;
        control.querySelector('.qty-display').textContent = qty;
        control.querySelector('.btn-add-first').classList.toggle('d-none', qty > 0);
        control.querySelector('.qty-stepper').classList.toggle('d-none', qty === 0);

        const res = await fetch(syncUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
            body: JSON.stringify({
                key:   control.dataset.key,
                alat:  control.dataset.alat,
                harga: parseInt(control.dataset.harga),
                tipe:  control.dataset.tipe,
                foto:  control.dataset.foto,
                qty:   qty,
            }),
        });

        if (res.ok) {
            const data = await res.json();
            if (headerCount) headerCount.textContent = data.total_item;
            if (floatCount)  floatCount.textContent  = data.total_item;
            if (floatTotal)  floatTotal.textContent  = 'Rp ' + data.total_harga.toLocaleString('id-ID');
            if (floatBar)    floatBar.classList.toggle('d-none', data.total_item === 0);
        }
    }

    document.querySelectorAll('.cart-control').forEach((control) => {
        control.querySelector('.btn-add-first').addEventListener('click', () => {
            updateCart(control, 1);
        });
        control.querySelector('.btn-plus').addEventListener('click', () => {
            updateCart(control, (parseInt(control.dataset.qty) || 0) + 1);
        });
        control.querySelector('.btn-minus').addEventListener('click', () => {
            updateCart(control, (parseInt(control.dataset.qty) || 0) - 1);
        });
    });
});
</script>
@endsection