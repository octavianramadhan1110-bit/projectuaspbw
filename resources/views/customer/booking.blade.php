@extends('layouts.public')

@section('title', 'Keranjang & Booking - WB Adventure')

@section('content')
@php
    $adaItemSewa = collect($keranjang)->contains(fn ($item) => $item['tipe'] === 'sewa');
@endphp

<section class="py-5" style="background-color: #f4f6f8; min-height: calc(100vh - 80px);">
    <div class="container">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <a href="{{ route('customer.dashboard') }}" class="text-decoration-none text-muted small">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
            </a>
            <a href="{{ route('home') }}#katalog" class="text-decoration-none small fw-semibold" style="color: #1B4332;">
                <i class="bi bi-plus-circle me-1"></i> Tambah Alat di Katalog
            </a>
        </div>

        @if (session('success'))
            <div class="alert alert-success border-0 shadow-sm rounded-3 small mb-4">
                <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            </div>
        @endif

        <div class="row g-4">
            {{-- KIRI: Daftar Isi Keranjang --}}
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0">
                            <i class="bi bi-cart3 me-2" style="color: #1B4332;"></i>Alat Dipilih ({{ count($keranjang) }} jenis)
                        </h6>
                        <a href="{{ route('home') }}#katalog" class="btn btn-sm btn-outline-success rounded-pill px-3">
                            + Pilih Alat Lain
                        </a>
                    </div>
                    <div class="card-body p-0">
                        @if (empty($keranjang))
                            <div class="text-center py-5 px-3">
                                <i class="bi bi-cart-x fs-1 text-muted opacity-50"></i>
                                <h6 class="fw-semibold mt-3 mb-1">Keranjang masih kosong</h6>
                                <p class="text-muted small mb-3">Pilih alat langsung dari katalog bergambar di beranda.</p>
                                <a href="{{ route('home') }}#katalog" class="btn btn-auth btn-sm px-4">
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
                                            <th style="width: 85px;">Qty</th>
                                            <th>Subtotal</th>
                                            <th class="text-end pe-4">Hapus</th>
                                        </tr>
                                    </thead>
                                    <tbody class="small">
                                        @foreach ($keranjang as $key => $item)
                                            <tr class="baris-keranjang"
                                                data-harga="{{ $item['harga'] }}"
                                                data-tipe="{{ $item['tipe'] }}">
                                                <td class="ps-4">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <img src="{{ asset($item['foto'] ?? 'images/category/tenda.jpg') }}"
                                                             alt="{{ $item['nama'] }}"
                                                             class="rounded-2 object-fit-cover"
                                                             style="width: 44px; height: 44px;">
                                                        <div>
                                                            <div class="fw-semibold text-dark">{{ $item['nama'] }}</div>
                                                            <span class="badge {{ $item['tipe'] === 'beli' ? 'bg-info bg-opacity-10 text-info' : 'bg-success bg-opacity-10 text-success' }}">
                                                                {{ strtoupper($item['tipe']) }}
                                                            </span>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    Rp {{ number_format($item['harga'], 0, ',', '.') }}
                                                    <span class="text-muted">/{{ $item['tipe'] === 'beli' ? 'pcs' : '24j' }}</span>
                                                </td>
                                                <td>
                                                    <input type="number"
                                                           class="form-control form-control-sm input-qty-keranjang text-center"
                                                           value="{{ $item['qty'] }}"
                                                           min="1" max="20">
                                                </td>
                                                <td class="fw-semibold subtotal-baris">
                                                    Rp {{ number_format($item['harga'] * $item['qty'], 0, ',', '.') }}
                                                </td>
                                                <td class="text-end pe-4">
                                                    <form action="{{ route('customer.cart.remove', $key) }}" method="POST">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                                            <i class="bi bi-trash"></i>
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

            {{-- KANAN: Form Checkout & Total --}}
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                    <div class="card-header text-white p-4" style="background-color: #1B4332;">
                        <h5 class="fw-bold mb-1">Ringkasan Pesanan</h5>
                        <div class="text-white-50 small">Lengkapi jadwal pengambilan alat kamu.</div>
                    </div>
                    <div class="card-body p-4">
                        <form action="#" method="POST" onsubmit="event.preventDefault(); alert('Keranjang siap checkout! Tinggal sambungkan ke tabel transaksis dari tim Kasir.');">
                            @csrf

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Nama Penyewa</label>
                                <input type="text" class="form-control bg-light" value="{{ $user->name }}" readonly>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">No. WhatsApp</label>
                                <input type="text" class="form-control bg-light" value="{{ $user->no_hp }}" readonly>
                            </div>

                            @if ($adaItemSewa)
                                <div class="row g-2 mb-3">
                                    <div class="col-6">
                                        <label class="form-label small fw-semibold">Tanggal Ambil</label>
                                        <input type="date" id="tgl_sewa" name="tanggal_sewa" class="form-control" value="{{ date('Y-m-d') }}" min="{{ date('Y-m-d') }}" required>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small fw-semibold">Tanggal Kembali</label>
                                        <input type="date" id="tgl_kembali" name="tanggal_kembali" class="form-control" value="{{ date('Y-m-d', strtotime('+1 day')) }}" min="{{ date('Y-m-d', strtotime('+1 day')) }}" required>
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label small fw-semibold">Jaminan Saat Pengambilan</label>
                                    <select name="jaminan" class="form-select" required>
                                        <option value="KTP Asli">KTP Asli</option>
                                        <option value="SIM Asli">SIM Asli</option>
                                        <option value="KTM / Kartu Pelajar Asli">KTM / Kartu Pelajar Asli</option>
                                    </select>
                                </div>
                            @endif

                            <div class="p-3 rounded-3 mb-4" style="background-color: rgba(27, 67, 50, 0.08);">
                                @if ($adaItemSewa)
                                    <div class="d-flex justify-content-between small text-muted mb-1">
                                        <span>Durasi Sewa</span>
                                        <span id="label-durasi" class="fw-semibold text-dark">1 hari</span>
                                    </div>
                                @endif
                                <div class="d-flex justify-content-between align-items-center {{ $adaItemSewa ? 'pt-2 border-top' : '' }}">
                                    <span class="fw-semibold" style="color: #1B4332;">Total Estimasi</span>
                                    <h4 class="fw-bold mb-0" id="total-harga" style="color: #1B4332;">Rp 0</h4>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-auth w-100 fw-semibold py-2" {{ empty($keranjang) ? 'disabled' : '' }}>
                                Konfirmasi Pesanan
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const tglSewaEl    = document.getElementById('tgl_sewa');
    const tglKembaliEl = document.getElementById('tgl_kembali');
    const totalEl      = document.getElementById('total-harga');
    const labelDurasi  = document.getElementById('label-durasi');
    const barisItems   = document.querySelectorAll('.baris-keranjang');

    function hitungKeranjang() {
        let durasi = 1;
        if (tglSewaEl && tglKembaliEl) {
            const d1 = new Date(tglSewaEl.value);
            const d2 = new Date(tglKembaliEl.value);
            const diff = Math.ceil((d2 - d1) / (1000 * 60 * 60 * 24));
            durasi = diff > 0 ? diff : 1;
        }

        if (labelDurasi) {
            labelDurasi.textContent = durasi + ' hari';
        }

        let grandTotal = 0;

        barisItems.forEach((baris) => {
            const harga = parseInt(baris.getAttribute('data-harga')) || 0;
            const tipe  = baris.getAttribute('data-tipe');
            const qty   = Math.max(1, parseInt(baris.querySelector('.input-qty-keranjang').value) || 1);

            const subtotal = tipe === 'sewa' ? (harga * qty * durasi) : (harga * qty);
            baris.querySelector('.subtotal-baris').textContent = 'Rp ' + subtotal.toLocaleString('id-ID');
            grandTotal += subtotal;
        });

        totalEl.textContent = 'Rp ' + grandTotal.toLocaleString('id-ID');
    }

    document.querySelectorAll('.input-qty-keranjang').forEach(el => {
        el.addEventListener('input', hitungKeranjang);
    });
    if (tglSewaEl) tglSewaEl.addEventListener('change', hitungKeranjang);
    if (tglKembaliEl) tglKembaliEl.addEventListener('change', hitungKeranjang);

    hitungKeranjang();
});
</script>
@endsection