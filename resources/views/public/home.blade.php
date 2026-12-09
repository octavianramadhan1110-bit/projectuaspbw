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
                <h4 class="fw-bold mb-1 text-uppercase tracking-wide">Kategori Perlengkapan</h4>
                <div class="garis-judul mb-0"></div>
            </div>
        </div>

        <div class="row g-2 g-md-3 justify-content-center">
            @foreach ($categories as $category)
                <div class="col-6 col-md-4 col-lg-3">
                    <a href="#katalog" class="text-decoration-none pilih-kategori" data-target="{{ $category->slug }}">
                        <div class="kartu-kategori">
                            <img src="{{ asset($category->image) }}" alt="{{ $category->name }}">
                            <div class="konten-kategori">
                                <div>
                                    <h6>{{ $category->name }}</h6>
                                    <small>{{ $category->subtitle }}</small>
                                </div>
                                <span class="panah-kategori">&rarr;</span>
                            </div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- KEUNGGULAN -->
<section class="py-4 section-keunggulan">
    <div class="container py-2">
        <div class="row g-4 align-items-center">
            <div class="col-lg-4">
                <h4 class="fw-bold text-white text-uppercase mb-2 lh-sm">
                    Kenapa Harus Sewa di WB Adventure?
                </h4>
                <div class="garis-judul mb-3"></div>
                <p class="text-white-50 small mb-0 text-body-relaxed">
                    Standar lapangan kami memastikan setiap perlengkapan yang kamu bawa naik dalam kondisi bersih, lengkap, dan siap pakai.
                </p>
            </div>

            <div class="col-lg-8">
                <div class="row g-0 keunggulan-grid">
                    <div class="col-md-6">
                        <div class="keunggulan-item">
                            <div class="keunggulan-num">01</div>
                            <h6 class="fw-bold text-white text-uppercase mb-1 small">QC & Cuci Rutin</h6>
                            <p class="text-white-50 mb-0 keunggulan-desc">
                                Tenda, sleeping bag, dan carrier selalu dicuci bersih serta dicek kelengkapannya sebelum serah terima.
                            </p>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="keunggulan-item">
                            <div class="keunggulan-num">02</div>
                            <h6 class="fw-bold text-white text-uppercase mb-1 small">Stok Real-Time</h6>
                            <p class="text-white-50 mb-0 keunggulan-desc">
                                Cek ketersediaan unit langsung dari website dan kunci pesananmu tanpa takut kehabisan di hari H.
                            </p>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="keunggulan-item">
                            <div class="keunggulan-num">03</div>
                            <h6 class="fw-bold text-white text-uppercase mb-1 small">Hitungan 24 Jam Penuh</h6>
                            <p class="text-white-50 mb-0 keunggulan-desc">
                                Durasi sewa dihitung transparan per 24 jam sejak waktu ambil, fleksibel untuk jadwal pendakianmu.
                            </p>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="keunggulan-item">
                            <div class="keunggulan-num">04</div>
                            <h6 class="fw-bold text-white text-uppercase mb-1 small">Harga Transparan</h6>
                            <p class="text-white-50 mb-0 keunggulan-desc">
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
<section id="katalog"
         class="py-5 section-katalog"
         data-logged-in="{{ auth()->check() ? '1' : '0' }}"
         data-sync-url="{{ auth()->check() && auth()->user()->role === 'pelanggan' ? route('customer.cart.sync') : '' }}"
         data-csrf-token="{{ csrf_token() }}">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-3 gap-2">
            <div>
                <h4 class="fw-bold mb-1 text-uppercase tracking-wide">Katalog Alat Populer</h4>
                <div class="garis-judul mb-2"></div>
                <p class="text-muted small mb-0">Unit terawat, bersih, dan siap langsung dipakai mendaki atau camping</p>
            </div>
            @if (auth()->check() && auth()->user()->role === 'pelanggan')
                <a href="{{ route('customer.booking') }}" class="btn btn-wb btn-sm fw-semibold px-3">
                    <i class="bi bi-cart3 me-1"></i> Keranjang (<span id="header-cart-count">{{ $totalItemKeranjang }}</span>)
                </a>
            @else
                <a href="{{ $tujuanSewa }}" class="btn btn-outline-dark btn-sm fw-semibold px-3">Lihat Semua →</a>
            @endif
        </div>

        <div class="d-flex flex-wrap gap-2 mb-4" id="filter-katalog">
            <button type="button" class="btn btn-sm px-3 btn-filter active" data-filter="all">Semua</button>
            @foreach ($filterCategories ?? $categories as $category)
                <button type="button" class="btn btn-sm px-3 btn-filter" data-filter="{{ $category->slug }}">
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
                    <div class="kartu-produk h-100 d-flex flex-column">
                        <div class="foto-produk-wrap">
                            <img src="{{ $photoUrl }}" alt="{{ $equipment->name }}">
                            <span class="badge-stok">Stok: {{ $equipment->available_stock }}</span>
                        </div>
                        <div class="p-3 d-flex flex-column flex-grow-1">
                            <span class="label-kategori mb-1">{{ $categoryName }}</span>
                            <h6 class="fw-bold mb-1 text-dark">{{ $equipment->name }}</h6>
                            <p class="text-muted small mb-3 produk-desc">{{ $equipment->description ?: 'Perlengkapan outdoor siap pakai.' }}</p>

                            <div class="mt-auto pt-2 border-top">
                                <div class="mb-2">
                                    <span class="fw-bold text-wb-orange">
                                        Rp {{ number_format($equipment->price_per_day, 0, ',', '.') }}
                                    </span>
                                    <small class="text-muted fs-xs">
                                        /24j
                                    </small>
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
                                                    class="btn btn-utama btn-sm w-100 btn-add-first {{ $qtyDiKeranjang > 0 ? 'd-none' : '' }}">
                                                + Sewa
                                            </button>

                                            <div class="d-flex align-items-center justify-content-between gap-1 qty-stepper {{ $qtyDiKeranjang > 0 ? '' : 'd-none' }}">
                                                <button type="button" class="btn btn-outline-success btn-sm px-2 btn-minus">
                                                    <i class="bi bi-dash"></i>
                                                </button>
                                                <span class="fw-bold small qty-display">{{ $qtyDiKeranjang }}</span>
                                                <button type="button" class="btn btn-wb btn-sm px-2 btn-plus">
                                                    <i class="bi bi-plus"></i>
                                                </button>
                                            </div>
                                        @else
                                            <button type="button" class="btn btn-secondary btn-sm w-100" disabled>
                                                Stok Habis
                                            </button>
                                        @endif
                                    </div>
                                @else
                                    <a href="{{ $tujuanSewa }}" class="btn btn-utama btn-sm w-100">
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
<section id="cara-sewa" class="py-5 section-cara-sewa">
    <div class="container py-2">
        <div class="row g-5 align-items-start">
            <div class="col-lg-5">
                <h4 class="fw-bold mb-2 text-white text-uppercase tracking-wide">Cara Sewa di Website</h4>
                <div class="garis-judul mb-3"></div>
                <p class="text-white-50 small mb-0 text-body-relaxed">
                    Semua pemesanan dilakukan langsung lewat sistem web untuk mengunci stok secara real-time. Disarankan booking minimal H-1 sebelum berangkat.
                </p>

                <div class="aturan-sewa-box">
                    <div class="d-flex justify-content-between py-2 border-bottom border-white border-opacity-10 small">
                        <span class="text-white-50">Hitungan Sewa</span>
                        <span class="fw-semibold text-white">Per 24 Jam</span>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom border-white border-opacity-10 small gap-3">
                        <span class="text-white-50">Syarat Ambil Unit</span>
                        <span class="fw-semibold text-white text-end">{{ $storeInfo['syarat_jaminan'] ?? 'KTP / SIM Asli' }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom border-white border-opacity-10 small">
                        <span class="text-white-50">Pembayaran</span>
                        <span class="fw-semibold text-white">Transfer / QRIS / Kasir (DP min. {{ $storeInfo['dp_minimal_persen'] ?? 50 }}%)</span>
                    </div>
                    <div class="d-flex justify-content-between py-2 small">
                        <span class="text-white-50">Telat Kembali</span>
                        <span class="fw-semibold text-wb-orange-light">
                            @if (($storeInfo['denda_tipe'] ?? 'persentase') === 'persentase')
                                {{ $storeInfo['denda_persen'] ?? 50 }}% tarif/hari (jika lewat hari)
                            @else
                                Rp {{ number_format($storeInfo['denda_telat_per_hari'] ?? 15000, 0, ',', '.') }}/hari (jika lewat hari)
                            @endif
                        </span>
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
                <h4 class="fw-bold mb-1 text-uppercase tracking-wide">Lokasi Basecamp</h4>
                <div class="garis-judul mb-3"></div>
                <p class="text-muted small mb-4 text-body-relaxed">
                    Ambil pesanan atau cek kondisi alat langsung di basecamp WB Adventure. Ada pertanyaan soal rute atau ketersediaan? Langsung hubungi kami.
                </p>

                <div class="mb-4 small">
                    <div class="fw-bold text-dark mb-1">{{ $storeInfo['nama_toko'] ?? 'WB Adventure Outdoor Rental' }}</div>
                    <div class="text-muted">{{ $storeInfo['alamat_basecamp'] ?? 'Cijambe, Kabupaten Subang, Jawa Barat' }}</div>
                    <div class="text-muted mt-1">Buka setiap hari: <strong>{{ $storeInfo['jam_operasional'] ?? '08.00 – 21.00 WIB' }}</strong></div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ $waUrl ?? 'https://wa.me/6282151986621' }}?text=Halo%20WB%20Adventure%2C%20saya%20mau%20tanya%20soal%20sewa%20alat." target="_blank" rel="noopener" class="btn btn-wa px-4 py-2">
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
                        allowfullscreen=""
                        loading="lazy">
                    </iframe>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection