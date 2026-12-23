@extends('layouts.customer')

@section('title', 'Keranjang - WB Adventure')

@section('content')
@php
    $adaItemSewa = collect($keranjang)->contains(fn ($item) => !in_array($item['tipe'] ?? 'sewa', ['jual', 'beli'], true));
    $totalAwal   = collect($keranjang)->sum(fn ($item) => $item['harga'] * $item['qty']);
@endphp

<section id="cart-page-container"
         class="py-5 customer-section"
         data-sync-url="{{ route('customer.cart.sync') }}"
         data-csrf-token="{{ csrf_token() }}">
    <div class="container">

        <div class="mb-3">
            <a href="{{ route('customer.dashboard') }}" class="text-decoration-none text-muted small">
                &larr; Kembali ke Riwayat Sewa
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

        @if ($errors->any())
            <div class="alert alert-danger border-0 shadow-sm rounded-3 small mb-4">
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div id="cart-stock-alert" class="alert alert-warning border-0 shadow-sm rounded-3 small mb-4 d-none" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><span class="stock-alert-text"></span>
        </div>

        <div class="row g-4 align-items-stretch">
            {{-- KIRI: Daftar Isi Keranjang + Catatan Sewa --}}
            <div class="col-lg-7 d-flex flex-column gap-4">
                <div class="card border-0 shadow-sm rounded-4 flex-grow-1">
                    <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0 text-dark">
                            Alat &amp; Item Dipilih (<span id="jumlah-jenis-item">{{ count($keranjang) }}</span> jenis)
                        </h6>
                        @if (count($keranjang) > 0)
                            <a href="{{ route('home') }}#katalog" id="btn-pilih-alat-lain" class="btn btn-sm btn-outline-wb rounded-pill px-3">
                                + Pilih Alat Lain
                            </a>
                        @endif
                    </div>
                    <div class="card-body p-0">
                        @if (empty($keranjang))
                            {{-- Empty state bersih tanpa tombol ganda --}}
                            <div class="text-center py-5 px-4">
                                <div class="text-muted mb-2">
                                    <i class="bi bi-cart3 fs-2"></i>
                                </div>
                                <h6 class="fw-bold text-dark mb-1">Keranjang masih kosong</h6>
                                <p class="text-muted small mb-3">Belum ada perlengkapan dipilih. Silakan pilih alat dari katalog.</p>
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
                                            <th class="text-center cart-col-qty">Qty</th>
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
                                            <tr class="baris-keranjang"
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
                                                             class="rounded-3 border cart-item-thumb">
                                                        <div>
                                                            <div class="fw-semibold text-dark">{{ $item['nama'] }}</div>
                                                            <div class="d-flex align-items-center gap-2 mt-1">
                                                                <span class="badge {{ $isBeli ? 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' : 'bg-success bg-opacity-10 text-success' }}">
                                                                    {{ $isBeli ? 'BELI PUTUS' : 'SEWA' }}
                                                                </span>
                                                                <span class="text-muted fs-xs">Stok tersedia: {{ $stokAktual }}</span>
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
                                                        <button type="button" class="btn btn-link p-0 text-dark text-decoration-none btn-qty-minus cart-qty-btn">
                                                            &minus;
                                                        </button>
                                                        <span class="fw-bold px-2 qty-value">{{ $item['qty'] }}</span>
                                                        <button type="button" class="btn btn-link p-0 text-decoration-none text-wb-green btn-qty-plus cart-qty-btn">
                                                            +
                                                        </button>
                                                    </div>
                                                </td>
                                                <td class="fw-semibold text-dark text-nowrap subtotal-baris">
                                                    Rp{{ number_format($item['harga'] * $item['qty'], 0, ',', '.') }}
                                                </td>
                                                <td class="text-end pe-4">
                                                    <form action="{{ route('customer.cart.remove', $key) }}" method="POST">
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

                {{-- Ketentuan Ringkas 1 Baris --}}
                <div class="card border-0 shadow-sm rounded-4 bg-white">
                    <div class="card-body p-3 px-4">
                        <div class="row g-2 small text-muted">
                            <div class="col-md-4">
                                <strong class="text-dark d-block">Hitungan 24 Jam</strong>
                                Sewa per 24 jam penuh; Beli Putus 1× bayar.
                            </div>
                            <div class="col-md-4">
                                <strong class="text-dark d-block">Syarat Jaminan</strong>
                                {{ $operational['syarat_jaminan'] ?? 'KTP / SIM asli' }} (khusus alat sewa).
                            </div>
                            <div class="col-md-4">
                                <strong class="text-dark d-block">Denda Keterlambatan</strong>
                                @if (($operational['denda_tipe'] ?? 'persentase') === 'persentase')
                                    {{ $operational['denda_persen'] ?? 50 }}% tarif/hari per blok 24 jam lewat batas.
                                @else
                                    Rp{{ number_format($operational['denda_telat_per_hari'] ?? 15000, 0, ',', '.') }}/hari per blok 24 jam lewat batas.
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- KANAN: Form Checkout & Total --}}
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100">
                    <div class="card-header p-4 border-0 booking-header-wb">
                        <div class="fs-5 fw-bold text-white mb-1">Ringkasan Pesanan</div>
                        <div class="small booking-subtext-light">Tentukan jadwal &amp; jam pengambilan.</div>
                    </div>
                    <div class="card-body p-4 d-flex flex-column justify-content-between">
                        <form action="{{ route('customer.booking.store') }}" method="POST">
                            @csrf

                            <div class="crud-section-divider"><span>Data Pemesan (Read)</span></div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold text-dark">Nama Pemesan</label>
                                <input type="text" class="form-control bg-light" value="{{ $user->name }}" readonly>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold text-dark">No. WhatsApp</label>
                                <input type="text" class="form-control bg-light" value="{{ $user->no_hp }}" readonly>
                            </div>

                            <div class="crud-section-divider"><span>Jadwal &amp; Checkout (Create)</span></div>

                            @if ($adaItemSewa)
                                {{-- Jadwal Sewa Berbasis Blok 24 Jam Penuh --}}
                                <div class="row g-2 mb-3">
                                    <div class="col-6">
                                        <label for="tgl_sewa" class="form-label small fw-semibold text-dark">Tanggal Ambil</label>
                                        <input type="date" id="tgl_sewa" name="tanggal_sewa" class="form-control" value="{{ old('tanggal_sewa', date('Y-m-d')) }}" min="{{ date('Y-m-d') }}" required>
                                    </div>
                                    <div class="col-6">
                                        <label for="tgl_kembali" class="form-label small fw-semibold text-dark">Tanggal Kembali</label>
                                        <input type="date" id="tgl_kembali" name="tanggal_kembali" class="form-control" value="{{ old('tanggal_kembali', date('Y-m-d', strtotime('+1 day'))) }}" min="{{ date('Y-m-d', strtotime('+1 day')) }}" required>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="jam_sewa" class="form-label small fw-semibold text-dark">Janji Jam Pengambilan</label>
                                    <input type="time" id="jam_sewa" name="jam_sewa" class="form-control" value="{{ old('jam_sewa', '09:00') }}" required>
                                    <div class="form-text fs-xs" id="info-batas-kembali">
                                        Hitungan 1 hari = 24 jam penuh sejak jam pengambilan.
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label small fw-semibold text-dark">Jaminan Saat Pengambilan</label>
                                    <select name="jaminan" class="form-select" required>
                                        <option value="KTP Asli" {{ old('jaminan') === 'KTP Asli' ? 'selected' : '' }}>KTP Asli</option>
                                        <option value="SIM Asli" {{ old('jaminan') === 'SIM Asli' ? 'selected' : '' }}>SIM Asli</option>
                                        <option value="KTM / Kartu Pelajar Asli" {{ old('jaminan') === 'KTM / Kartu Pelajar Asli' ? 'selected' : '' }}>KTM / Kartu Pelajar Asli</option>
                                    </select>
                                </div>
                            @else
                                {{-- Jadwal Pengambilan Khusus Item Beli Putus --}}
                                <div class="row g-2 mb-3">
                                    <div class="col-7">
                                        <label for="tgl_sewa" class="form-label small fw-semibold text-dark">Rencana Tanggal Ambil</label>
                                        <input type="date" id="tgl_sewa" name="tanggal_sewa" class="form-control" value="{{ old('tanggal_sewa', date('Y-m-d')) }}" min="{{ date('Y-m-d') }}">
                                    </div>
                                    <div class="col-5">
                                        <label for="jam_sewa" class="form-label small fw-semibold text-dark">Jam Ambil</label>
                                        <input type="time" id="jam_sewa" name="jam_sewa" class="form-control" value="{{ old('jam_sewa', '09:00') }}">
                                    </div>
                                </div>
                                <div class="form-text fs-xs mb-3">Pesanan khusus <strong>Beli Putus</strong> tidak memerlukan jadwal pengembalian maupun jaminan KTP.</div>
                            @endif

                            <div class="mb-4">
                                <label class="form-label small fw-semibold text-dark">Catatan Tambahan (Opsional)</label>
                                <input type="text" name="catatan" class="form-control" placeholder="Contoh: Ambil jam 16.00 sore" value="{{ old('catatan') }}">
                            </div>

                            <div class="p-3 rounded-3 mb-4 booking-rekening-box">
                                @if ($adaItemSewa)
                                    <div class="d-flex justify-content-between small text-muted mb-1">
                                        <span>Durasi Sewa</span>
                                        <span id="label-durasi" class="fw-semibold text-dark">1 hari (24 jam)</span>
                                    </div>
                                @endif
                                <div class="d-flex justify-content-between align-items-center {{ $adaItemSewa ? 'pt-2 border-top' : '' }}">
                                    <span class="fw-semibold text-wb-green">Total Estimasi</span>
                                    <h4 class="fw-bold mb-0 text-wb-green" id="total-harga">
                                        Rp{{ number_format($totalAwal, 0, ',', '.') }}
                                    </h4>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-wb w-100 fw-semibold py-2 rounded-3"
                                    {{ empty($keranjang) ? 'disabled' : '' }}>
                                Konfirmasi Pesanan
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>
@endsection
