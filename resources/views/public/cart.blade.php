@extends('layouts.public')

@section('title', 'Keranjang Belanja - WB Adventure')

@section('content')
@php
    $totalAwal = collect($keranjang)->sum(fn ($item) => $item['harga'] * $item['qty']);
@endphp

<section id="guest-cart-container"
         class="py-5"
         data-sync-url="{{ route('cart.sync') }}"
         data-csrf-token="{{ csrf_token() }}">
    <div class="container">
        <div class="mb-3">
            <a href="{{ route('home') }}#katalog" class="text-decoration-none text-muted small">
                &larr; Kembali ke Katalog Alat
            </a>
        </div>

        @if (session('success'))
            <div class="alert alert-success border-0 shadow-sm rounded-3 small mb-4">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger border-0 shadow-sm rounded-3 small mb-4">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
            </div>
        @endif

        <div id="guest-cart-stock-alert" class="alert alert-warning border-0 shadow-sm rounded-3 small mb-4 d-none" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><span class="stock-alert-text"></span>
        </div>

        <div class="row g-4 align-items-stretch">
            <div class="col-lg-7 d-flex flex-column gap-4">
                <div class="card border-0 shadow-sm rounded-4 flex-grow-1">
                    <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0 text-dark">
                            Keranjang Pengunjung (<span id="guest-jumlah-jenis">{{ count($keranjang) }}</span> jenis)
                        </h6>
                        @if (count($keranjang) > 0)
                            <a href="{{ route('home') }}#katalog" class="btn btn-sm btn-outline-wb rounded-pill px-3">
                                + Pilih Alat Lain
                            </a>
                        @endif
                    </div>
                    <div class="card-body p-0">
                        @if (empty($keranjang))
                            <div class="text-center py-5 px-4">
                                <div class="text-muted mb-2">
                                    <i class="bi bi-cart3 fs-2"></i>
                                </div>
                                <h6 class="fw-bold text-dark mb-1">Keranjang masih kosong</h6>
                                <p class="text-muted small mb-3">Silakan pilih perlengkapan outdoor dari katalog terlebih dahulu.</p>
                                <a href="{{ route('home') }}#katalog" class="btn btn-wb btn-sm rounded-pill px-4 fw-semibold">
                                    Buka Katalog Alat
                                </a>
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table align-middle mb-0">
                                    <thead class="table-light small text-muted">
                                        <tr>
                                            <th class="ps-4">Alat / Item</th>
                                            <th>Harga</th>
                                            <th class="text-center">Qty</th>
                                            <th>Subtotal</th>
                                            <th class="text-end pe-4">Hapus</th>
                                        </tr>
                                    </thead>
                                    <tbody class="small">
                                        @foreach ($keranjang as $key => $item)
                                            @php
                                                $isBeli = in_array($item['tipe'] ?? 'sewa', ['jual', 'beli'], true);
                                                $stokAktual = (int) ($stockMap[$key] ?? 0);
                                            @endphp
                                            <tr class="baris-guest-keranjang"
                                                data-key="{{ $key }}"
                                                data-alat="{{ $item['nama'] }}"
                                                data-harga="{{ $item['harga'] }}"
                                                data-tipe="{{ $isBeli ? 'jual' : 'sewa' }}"
                                                data-foto="{{ $item['foto'] ?? 'images/category/tenda.jpg' }}"
                                                data-stok="{{ $stokAktual }}"
                                                data-qty="{{ $item['qty'] }}">
                                                <td class="ps-4 py-3">
                                                    <div class="d-flex align-items-center gap-3">
                                                        <img src="{{ asset($item['foto'] ?? 'images/category/tenda.jpg') }}"
                                                             alt="{{ $item['nama'] }}"
                                                             class="rounded-3 border"
                                                             style="width:48px;height:48px;object-fit:cover;">
                                                        <div>
                                                            <div class="fw-semibold text-dark">{{ $item['nama'] }}</div>
                                                            <div class="d-flex align-items-center gap-2 mt-1">
                                                                <span class="badge {{ $isBeli ? 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' : 'bg-success bg-opacity-10 text-success' }}">
                                                                    {{ $isBeli ? 'BELI PUTUS' : 'SEWA' }}
                                                                </span>
                                                                <span class="text-muted fs-xs">Stok: {{ $stokAktual }}</span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="text-nowrap">
                                                    Rp{{ number_format($item['harga'], 0, ',', '.') }}
                                                    <span class="text-muted">/{{ $isBeli ? 'unit' : '24j' }}</span>
                                                </td>
                                                <td class="text-center">
                                                    <div class="d-inline-flex align-items-center justify-content-center gap-1 border rounded-pill px-2 py-1 bg-white">
                                                        <button type="button" class="btn btn-link p-0 text-dark text-decoration-none btn-guest-qty-minus" aria-label="Kurangi jumlah">
                                                            &minus;
                                                        </button>
                                                        <span class="fw-bold px-2 guest-qty-value">{{ $item['qty'] }}</span>
                                                        <button type="button" class="btn btn-link p-0 text-decoration-none text-wb-green btn-guest-qty-plus" aria-label="Tambah jumlah">
                                                            +
                                                        </button>
                                                    </div>
                                                </td>
                                                <td class="fw-semibold text-dark text-nowrap guest-subtotal-baris">
                                                    Rp{{ number_format($item['harga'] * $item['qty'], 0, ',', '.') }}
                                                </td>
                                                <td class="text-end pe-4">
                                                    <form action="{{ route('cart.remove', $key) }}" method="POST">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-2 px-2 py-1">
                                                            Hapus
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100">
                    <div class="card-header p-4 border-0" style="background-color:#1E4D3B;">
                        <div class="fs-5 fw-bold text-white mb-1">Lanjutkan Pemesanan</div>
                        <div class="small text-white-50">Daftar atau masuk untuk menentukan jadwal &amp; menyelesaikan checkout.</div>
                    </div>
                    <div class="card-body p-4 d-flex flex-column justify-content-between">
                        <div>
                            <div class="p-3 rounded-3 bg-light border mb-4">
                                <div class="d-flex justify-content-between small text-muted mb-1">
                                    <span>Total Item Dipilih</span>
                                    <span id="guest-total-items" class="fw-semibold text-dark">{{ collect($keranjang)->sum('qty') }} unit</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                    <span class="fw-semibold text-wb-green">Estimasi Awal</span>
                                    <h4 class="fw-bold mb-0 text-wb-green" id="guest-total-harga">
                                        Rp{{ number_format($totalAwal, 0, ',', '.') }}
                                    </h4>
                                </div>
                            </div>

                            <div class="alert alert-info border-0 small mb-4">
                                <i class="bi bi-info-circle-fill me-2"></i>
                                Keranjang Anda tersimpan otomatis di sesi browser. Saat Anda mendaftar atau masuk, seluruh item dan jumlahnya tetap aman.
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <a href="{{ route('register') }}" class="btn btn-wb fw-semibold py-2 rounded-3 {{ empty($keranjang) ? 'disabled' : '' }}">
                                Daftar Akun &amp; Checkout
                            </a>
                            <a href="{{ route('login') }}" class="btn btn-outline-wb fw-semibold py-2 rounded-3 {{ empty($keranjang) ? 'disabled' : '' }}">
                                Sudah Punya Akun? Masuk
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
