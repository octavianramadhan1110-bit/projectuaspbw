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

    $keranjang           = $cart ?? session('keranjang', []);
    $totalItemKeranjang  = collect($keranjang)->sum('qty');
    $totalHargaKeranjang = collect($keranjang)->sum(fn ($item) => $item['harga'] * $item['qty']);

    $categoryIcons = [
        'tenda'      => 'bi-house-door',
        'carrier'    => 'bi-backpack',
        'masak'      => 'bi-fire',
        'tidur'      => 'bi-moon-stars',
        'penerangan' => 'bi-lamp',
        'camp-gear'  => 'bi-compass',
        'pakaian'    => 'bi-shield-check',
        'beli'       => 'bi-bag-check',
    ];

    $dendaTipe   = $storeInfo['denda_tipe'] ?? 'persentase';
    $dendaLabel  = $dendaTipe === 'persentase'
        ? ($storeInfo['denda_persen'] ?? 50) . '% tarif/hari'
        : 'Rp ' . number_format($storeInfo['denda_telat_per_hari'] ?? 15000, 0, ',', '.') . '/hari';
@endphp

<!-- HERO -->
<section id="beranda" class="hero-wb-bold d-flex align-items-center">
    <div class="container hero-wb-inner">
        <div class="row align-items-center">
            <div class="col-lg-7 col-xl-6">
                <div class="hero-eyebrow-dark mb-3">
                    <span class="hero-eyebrow-dot"></span>
                    Penyewaan Alat Outdoor Terpercaya di Subang
                </div>

                <h1 class="hero-title-bold mb-3">
                    Siapkan Petualanganmu,<br>Tanpa Ribet Beli Alat
                </h1>

                <p class="hero-subtitle-bold mb-4">
                    Sewa tenda, carrier, dan perlengkapan camping siap pakai di Subang. Bersih, lengkap, dan siap langsung dipakai mendaki.
                </p>

                <div class="d-flex flex-wrap gap-2 gap-sm-3">
                    <a href="#katalog" class="btn btn-hero-orange px-4 py-2">
                        Sewa Sekarang <i class="bi bi-arrow-up-right ms-1"></i>
                    </a>
                    <a href="#cara-sewa" class="btn btn-hero-outline-light px-4 py-2">
                        Cara Sewa
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- KEUNGGULAN FLOATING STRIP -->
<section class="section-keunggulan-strip">
    <div class="container">
        <div class="keunggulan-strip-card">
            <div class="row g-0">
                <div class="col-6 col-lg-3">
                    <div class="keunggulan-strip-item">
                        <span class="keunggulan-strip-num">01</span>
                        <div>
                            <div class="keunggulan-strip-title">QC &amp; Cuci Rutin</div>
                            <div class="keunggulan-strip-desc">Bersih, wangi &amp; siap pakai</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="keunggulan-strip-item">
                        <span class="keunggulan-strip-num">02</span>
                        <div>
                            <div class="keunggulan-strip-title">Stok Real-Time</div>
                            <div class="keunggulan-strip-desc">Anti kehabisan alat</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="keunggulan-strip-item">
                        <span class="keunggulan-strip-num">03</span>
                        <div>
                            <div class="keunggulan-strip-title">Hitungan 24 Jam</div>
                            <div class="keunggulan-strip-desc">Sewa penuh tanpa rugi</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="keunggulan-strip-item border-end-0">
                        <span class="keunggulan-strip-num">04</span>
                        <div>
                            <div class="keunggulan-strip-title">Harga Transparan</div>
                            <div class="keunggulan-strip-desc">Sesuai kantong pendaki</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- KATEGORI -->
<section id="kategori" class="section-kategori-clean">
    <div class="container">
        <div class="section-eyebrow-label mb-3">Kategori Perlengkapan</div>

        <div class="row g-2 g-md-3">
            @foreach ($categories as $category)
                @php
                    $iconClass = $categoryIcons[$category->slug] ?? 'bi-grid';
                @endphp
                <div class="col-6 col-sm-4 col-lg-3">
                    <a href="#katalog" class="text-decoration-none pilih-kategori d-block h-100" data-target="{{ $category->slug }}">
                        <div class="kartu-kategori-clean h-100">
                            <div class="kategori-icon-wrap">
                                <i class="bi {{ $iconClass }}"></i>
                            </div>
                            <div class="kategori-text-wrap">
                                <div class="kategori-clean-name">{{ $category->name }}</div>
                                <div class="kategori-clean-sub">{{ $category->subtitle }}</div>
                            </div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- KATALOG -->
<section id="katalog"
         class="section-katalog-clean"
         data-logged-in="{{ auth()->check() ? '1' : '0' }}"
         data-sync-url="{{ auth()->check() && auth()->user()->role === 'pelanggan' ? route('customer.cart.sync') : '' }}"
         data-csrf-token="{{ csrf_token() }}">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-3 gap-2">
            <div>
                <h2 class="section-title-clean mb-1">Katalog Alat Populer</h2>
                <p class="section-subtitle-clean mb-0">Perlengkapan terbaik yang paling sering disewa pendaki</p>
            </div>
            @if (auth()->check() && auth()->user()->role === 'pelanggan')
                <a href="{{ route('customer.booking') }}" class="btn btn-wb btn-sm rounded-pill fw-semibold px-3 py-2">
                    <i class="bi bi-cart3 me-1"></i> Keranjang (<span id="header-cart-count">{{ $totalItemKeranjang }}</span>)
                </a>
            @else
                <a href="{{ $tujuanSewa }}" class="link-lihat-semua">
                    Lihat Semua <i class="bi bi-arrow-right ms-1"></i>
                </a>
            @endif
        </div>

        <div class="d-flex flex-wrap gap-2 mb-4" id="filter-katalog">
            <button type="button" class="btn btn-sm rounded-pill px-3 btn-filter active" data-filter="all">Semua</button>
            @foreach ($filterCategories ?? $categories as $category)
                <button type="button" class="btn btn-sm rounded-pill px-3 btn-filter" data-filter="{{ $category->slug }}">
                    {{ $category->name }}
                </button>
            @endforeach
        </div>

        <div class="row g-3 g-md-4">
            @forelse ($equipments as $equipment)
                @php
                    $key            = \Illuminate\Support\Str::slug($equipment->name);
                    $qtyDiKeranjang = $keranjang[$key]['qty'] ?? 0;
                    $categorySlug   = $equipment->filter_key ?? ($equipment->category?->slug ?? 'lainnya');
                    $categoryName   = $equipment->category?->name ?? 'Perlengkapan';
                    $rawPhoto       = $equipment->display_photo ?? $equipment->photo ?? 'images/category/tenda.jpg';

                    if (\Illuminate\Support\Str::startsWith($rawPhoto, ['http://', 'https://'])) {
                        $photoUrl = $rawPhoto;
                        $cartFoto = $rawPhoto;
                    } elseif (\Illuminate\Support\Str::startsWith($rawPhoto, ['images/', 'storage/'])) {
                        $photoUrl = asset($rawPhoto);
                        $cartFoto = $rawPhoto;
                    } else {
                        $cartFoto = 'storage/' . ltrim($rawPhoto, '/');
                        $photoUrl = asset($cartFoto);
                    }
                @endphp
                <div class="col-6 col-md-4 col-lg-3 item-katalog" data-kategori="{{ $categorySlug }}" data-category="{{ $categorySlug }}">
                    <div class="kartu-produk kartu-produk-clean h-100 d-flex flex-column">
                        <div class="foto-produk-wrap foto-produk-clean">
                            <img src="{{ $photoUrl }}" alt="{{ $equipment->name }}">
                            <span class="badge-stok badge-stok-clean">Stok: {{ $equipment->available_stock }}</span>
                        </div>
                        <div class="p-3 d-flex flex-column flex-grow-1">
                            <span class="label-kategori-clean mb-1">{{ $categoryName }}</span>
                            <h6 class="produk-title-clean mb-1">{{ $equipment->name }}</h6>
                            <p class="text-muted mb-3 produk-desc produk-desc-clean">{{ $equipment->description ?: 'Perlengkapan outdoor siap pakai.' }}</p>

                            <div class="mt-auto pt-2 border-top">
                                <div class="d-flex align-items-baseline justify-content-between gap-1 mb-2">
                                    <div>
                                        <span class="produk-price-clean">
                                            Rp {{ number_format($equipment->price_per_day, 0, ',', '.') }}
                                        </span>
                                        <small class="text-muted fs-xs">/ 24 Jam</small>
                                    </div>
                                </div>

                                @if (auth()->check() && auth()->user()->role === 'pelanggan')
                                    <div class="cart-control"
                                         data-key="{{ $key }}"
                                         data-alat="{{ $equipment->name }}"
                                         data-harga="{{ $equipment->price_per_day }}"
                                         data-tipe="sewa"
                                         data-foto="{{ $cartFoto }}"
                                         data-stok="{{ $equipment->available_stock }}"
                                         data-qty="{{ $qtyDiKeranjang }}">

                                        @if ($equipment->available_stock > 0 || $qtyDiKeranjang > 0)
                                            <button type="button"
                                                    class="btn btn-utama btn-sm rounded-3 w-100 btn-add-first {{ $qtyDiKeranjang > 0 ? 'd-none' : '' }}">
                                                + Sewa
                                            </button>

                                            <div class="d-flex align-items-center justify-content-between gap-1 qty-stepper {{ $qtyDiKeranjang > 0 ? '' : 'd-none' }}">
                                                <button type="button" class="btn btn-outline-wb btn-sm px-2 btn-minus">
                                                    <i class="bi bi-dash"></i>
                                                </button>
                                                <span class="fw-bold small qty-display">{{ $qtyDiKeranjang }}</span>
                                                <button type="button" class="btn btn-wb btn-sm px-2 btn-plus">
                                                    <i class="bi bi-plus"></i>
                                                </button>
                                            </div>
                                        @else
                                            <button type="button" class="btn btn-secondary btn-sm rounded-3 w-100" disabled>
                                                Stok Habis
                                            </button>
                                        @endif
                                    </div>
                                @else
                                    <a href="{{ $tujuanSewa }}" class="btn btn-utama btn-sm rounded-3 w-100">
                                        Sewa
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12 text-center py-5 text-muted small">
                    Belum ada alat outdoor yang tersedia di katalog saat ini.
                </div>
            @endforelse

            <div id="katalog-empty-state" class="col-12 text-center py-5 d-none">
                <div class="text-muted mb-2"><i class="bi bi-compass fs-2"></i></div>
                <h6 class="fw-bold text-dark mb-1">Belum ada alat pada kategori ini</h6>
                <p class="text-muted small mb-3">Silakan pilih kategori lain atau tampilkan semua perlengkapan yang tersedia.</p>
                <button type="button" id="katalog-reset-filter" class="btn btn-outline-wb btn-sm rounded-pill px-4 fw-semibold">
                    Tampilkan Semua Alat
                </button>
            </div>
        </div>
    </div>
</section>

{{-- Bar Keranjang Melayang Real-Time --}}
@if (auth()->check() && auth()->user()->role === 'pelanggan')
    <div id="floating-cart-bar"
         class="shadow-lg rounded-pill px-4 py-2 text-white d-flex align-items-center gap-3 floating-cart-bar {{ $totalItemKeranjang > 0 ? '' : 'd-none' }}">
        <div>
            <div class="small fw-bold"><span id="float-cart-count">{{ $totalItemKeranjang }}</span> item dipilih</div>
            <div class="text-white-50 floating-cart-sub">
                Estimasi <span id="float-cart-total" class="text-white fw-semibold">Rp {{ number_format($totalHargaKeranjang, 0, ',', '.') }}</span>
            </div>
        </div>
        <a href="{{ route('customer.booking') }}" class="btn btn-light btn-sm rounded-pill fw-semibold px-3 text-wb-green">
            Checkout <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>
@endif

<!-- CARA SEWA -->
<section id="cara-sewa" class="section-cara-sewa-clean">
    <div class="container">
        <div class="row g-4 g-lg-5 align-items-start">
            <div class="col-lg-5">
                <h2 class="section-title-clean mb-2">Cara Sewa di Website</h2>
                <div class="garis-judul mb-3"></div>
                <p class="section-subtitle-clean mb-4 text-body-relaxed">
                    Semua pemesanan dilakukan langsung lewat sistem web untuk mengunci stok secara real-time. Disarankan booking minimal H-1 sebelum berangkat.
                </p>

                <div class="aturan-sewa-clean-box">
                    <div class="aturan-sewa-clean-row">
                        <span class="text-muted">Hitungan Sewa</span>
                        <span class="fw-semibold text-dark">Per 24 Jam</span>
                    </div>
                    <div class="aturan-sewa-clean-row gap-3">
                        <span class="text-muted">Syarat Ambil Unit</span>
                        <span class="fw-semibold text-dark text-end">{{ $storeInfo['syarat_jaminan'] ?? 'KTP / SIM Asli' }}</span>
                    </div>
                    <div class="aturan-sewa-clean-row gap-3">
                        <span class="text-muted">Pembayaran</span>
                        <span class="fw-semibold text-dark text-end">Transfer / QRIS / Kasir (DP min. {{ $storeInfo['dp_minimal_persen'] ?? 50 }}%)</span>
                    </div>
                    <div class="aturan-sewa-clean-row border-bottom-0 pb-0 gap-3">
                        <span class="text-muted">Telat Kembali</span>
                        <span class="fw-semibold text-wb-orange text-end">{{ $dendaLabel }} (jika lewat hari)</span>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="step-row-clean">
                    <div class="step-num-clean">01</div>
                    <div>
                        <h6 class="step-card-title">Daftar atau Login Akun</h6>
                        <p class="step-card-desc mb-0">Buat akun penyewa dulu supaya kamu bisa memantau status booking, riwayat sewa, dan bukti pesanan.</p>
                    </div>
                </div>
                <div class="step-row-clean">
                    <div class="step-num-clean">02</div>
                    <div>
                        <h6 class="step-card-title">Pilih Alat &amp; Atur Jumlah</h6>
                        <p class="step-card-desc mb-0">Klik <strong>+ Sewa</strong> pada alat di katalog lalu atur jumlahnya langsung, kemudian tentukan jadwal di halaman checkout.</p>
                    </div>
                </div>
                <div class="step-row-clean">
                    <div class="step-num-clean">03</div>
                    <div>
                        <h6 class="step-card-title">Checkout &amp; Kunci Stok</h6>
                        <p class="step-card-desc mb-0">Konfirmasi pesanan dan selesaikan pembayaran sesuai metode yang dipilih. Stok alat langsung terkunci atas namamu.</p>
                    </div>
                </div>
                <div class="step-row-clean border-bottom-0 pb-0">
                    <div class="step-num-clean">04</div>
                    <div>
                        <h6 class="step-card-title">Ambil di Basecamp</h6>
                        <p class="step-card-desc mb-0">Datang ke basecamp Cijambe, tunjukkan bukti booking dari halaman akunmu, cek kondisi alat bareng kasir, lalu titipkan {{ $storeInfo['syarat_jaminan'] ?? 'KTP / SIM Asli' }}.</p>
                    </div>
                </div>

                <div class="pt-4 d-flex flex-wrap gap-2">
                    <a href="#katalog" class="btn btn-hero-orange btn-sm px-4 py-2">Mulai Pilih Alat</a>
                    @guest
                        <a href="{{ route('register') }}" class="btn btn-hero-outline btn-sm px-4 py-2">Daftar Akun</a>
                    @endguest
                </div>
            </div>
        </div>
    </div>
</section>

<!-- LOKASI & KONTAK -->
<section id="kontak" class="section-kontak-clean">
    <div class="container">
        <div class="lokasi-card-clean">
            <div class="row g-0 align-items-stretch">
                <div class="col-lg-5 p-4 d-flex flex-column justify-content-between gap-3">
                    <div>
                        <div class="basecamp-photo-wrap mb-3">
                            <img src="{{ asset('images/basecamp-wb.jpg') }}" alt="Tampak Depan Basecamp WB Adventure Subang" class="basecamp-photo-img">
                            <span class="basecamp-photo-badge">
                                <i class="bi bi-shop me-1"></i> Tampak Depan Basecamp
                            </span>
                        </div>

                        <h2 class="section-title-clean mb-1">Lokasi Basecamp</h2>
                        <p class="small mb-1 fw-semibold text-dark">
                            {{ $storeInfo['nama_toko'] ?? 'WB Adventure Outdoor Rental' }}
                        </p>
                        <p class="text-muted small mb-1">
                            {{ $storeInfo['alamat_basecamp'] ?? 'Cijambe, Kabupaten Subang, Jawa Barat' }}
                        </p>
                        <p class="text-muted small mb-0">
                            Buka setiap hari: <strong class="text-dark">{{ $storeInfo['jam_operasional'] ?? '08.00 – 21.00 WIB' }}</strong>
                        </p>
                    </div>

                    <div class="d-flex flex-wrap gap-2 pt-1">
                        <a href="{{ $waUrl ?? 'https://wa.me/6282151986621' }}?text=Halo%20WB%20Adventure%2C%20saya%20mau%20tanya%20soal%20sewa%20alat." target="_blank" rel="noopener" class="btn btn-hero-orange btn-sm px-3 py-2 d-inline-flex align-items-center gap-2">
                            <i class="bi bi-whatsapp"></i> Chat WhatsApp
                        </a>
                        <a href="https://maps.app.goo.gl/2LGaqQMNpSeMzhkb9" target="_blank" rel="noopener" class="btn btn-hero-outline btn-sm px-3 py-2 d-inline-flex align-items-center gap-2">
                            <i class="bi bi-geo-alt"></i> Buka Google Maps
                        </a>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="peta-wrap-clean">
                        <iframe
                            src="https://www.google.com/maps?q=WB+Adventure+Cijambe+Subang&output=embed"
                            title="Peta Lokasi Basecamp WB Adventure Subang"
                            allowfullscreen=""
                            loading="lazy">
                        </iframe>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
