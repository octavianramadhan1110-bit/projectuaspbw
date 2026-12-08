@extends('layouts.public')

@section('title', 'Keranjang - WB Adventure')

@section('content')
@php
    $adaItemSewa = collect($keranjang)->contains(fn ($item) => $item['tipe'] === 'sewa');
    $totalAwal   = collect($keranjang)->sum(fn ($item) => $item['harga'] * $item['qty']);
@endphp

<section class="py-5" style="background-color: #f4f6f8; min-height: calc(100vh - 80px);">
    <div class="container">

        <div class="mb-3">
            <a href="{{ route('customer.dashboard') }}" class="text-decoration-none text-muted small">
                ← Kembali ke Riwayat Sewa
            </a>
        </div>

        @if (session('success'))
            <div class="alert alert-success border-0 shadow-sm rounded-3 small mb-4">
                {{ session('success') }}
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

        <div class="row g-4 align-items-stretch">
            {{-- KIRI: Daftar Isi Keranjang + Catatan Sewa --}}
            <div class="col-lg-7 d-flex flex-column gap-4">
                <div class="card border-0 shadow-sm rounded-4 flex-grow-1">
                    <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0 text-dark">
                            Alat Dipilih (<span id="jumlah-jenis-item">{{ count($keranjang) }}</span> jenis)
                        </h6>
                        <a href="{{ route('home') }}#katalog" class="btn btn-sm btn-outline-success rounded-pill px-3">
                            + Pilih Alat Lain
                        </a>
                    </div>
                    <div class="card-body p-0">
                        @if (empty($keranjang))
                            <div class="text-center py-5 px-3">
                                <h6 class="fw-semibold text-dark mt-2 mb-1">Keranjang masih kosong</h6>
                                <p class="text-muted small mb-3">Pilih alat langsung dari katalog bergambar di beranda.</p>
                                <a href="{{ route('home') }}#katalog" class="btn btn-sm text-white rounded-pill px-4" style="background-color: #1B4332;">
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
                                            <th class="text-center" style="width: 120px;">Qty</th>
                                            <th>Subtotal</th>
                                            <th class="text-end pe-4">Hapus</th>
                                        </tr>
                                    </thead>
                                    <tbody class="small">
                                        @foreach ($keranjang as $key => $item)
                                            <tr class="baris-keranjang"
                                                data-key="{{ $key }}"
                                                data-alat="{{ $item['nama'] }}"
                                                data-harga="{{ $item['harga'] }}"
                                                data-tipe="{{ $item['tipe'] }}"
                                                data-foto="{{ $item['foto'] ?? 'images/category/tenda.jpg' }}"
                                                data-qty="{{ $item['qty'] }}">
                                                <td class="ps-4 py-3">
                                                    <div class="d-flex align-items-center gap-3">
                                                        <img src="{{ asset($item['foto'] ?? 'images/category/tenda.jpg') }}"
                                                             alt="{{ $item['nama'] }}"
                                                             class="rounded-3 object-fit-cover border"
                                                             style="width: 48px; height: 48px;">
                                                        <div>
                                                            <div class="fw-semibold text-dark">{{ $item['nama'] }}</div>
                                                            <span class="badge {{ $item['tipe'] === 'beli' ? 'bg-info bg-opacity-10 text-info' : 'bg-success bg-opacity-10 text-success' }}">
                                                                {{ strtoupper($item['tipe']) }}
                                                            </span>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="text-nowrap">
                                                    Rp {{ number_format($item['harga'], 0, ',', '.') }}
                                                    <span class="text-muted">/{{ $item['tipe'] === 'beli' ? 'pcs' : '24j' }}</span>
                                                </td>
                                                <td class="text-center">
                                                    <div class="d-inline-flex align-items-center justify-content-center gap-1 border rounded-pill px-2 py-1 bg-white">
                                                        <button type="button" class="btn btn-link p-0 text-dark text-decoration-none btn-qty-minus" style="width: 22px; height: 22px; line-height: 1;">
                                                            −
                                                        </button>
                                                        <span class="fw-bold px-2 qty-value">{{ $item['qty'] }}</span>
                                                        <button type="button" class="btn btn-link p-0 text-decoration-none btn-qty-plus" style="width: 22px; height: 22px; line-height: 1; color: #1B4332;">
                                                            +
                                                        </button>
                                                    </div>
                                                </td>
                                                <td class="fw-semibold text-dark text-nowrap subtotal-baris">
                                                    Rp {{ number_format($item['harga'] * $item['qty'], 0, ',', '.') }}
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

                {{-- Panel informasi pendukung di bawah tabel agar kiri-kanan seimbang --}}
                <div class="card border-0 shadow-sm rounded-4 bg-white">
                    <div class="card-body p-4">
                        <div class="fw-bold small text-dark mb-2">Ketentuan Singkat Pengambilan</div>
                        <div class="row g-3 small text-muted">
                            <div class="col-md-4">
                                <div class="fw-semibold text-dark">Durasi Sewa</div>
                                <div>Dihitung per 24 jam sejak jadwal ambil di basecamp.</div>
                            </div>
                            <div class="col-md-4">
                                <div class="fw-semibold text-dark">Identitas Jaminan</div>
                                <div>Wajib membawa KTP / SIM / KTM asli saat serah terima.</div>
                            </div>
                            <div class="col-md-4">
                                <div class="fw-semibold text-dark">Pengembalian</div>
                                <div>Keterlambatan pengembalian dikenakan biaya per jam.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- KANAN: Form Checkout & Total --}}
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100">
                    <div class="card-header p-4 border-0" style="background-color: #1B4332;">
                        <div class="fs-5 fw-bold mb-1" style="color: #ffffff !important;">Ringkasan Pesanan</div>
                        <div class="small" style="color: rgba(255, 255, 255, 0.78) !important;">Lengkapi jadwal pengambilan alat kamu.</div>
                    </div>
                    <div class="card-body p-4 d-flex flex-column justify-content-between">
                        <form action="{{ route('customer.booking.store') }}" method="POST">
                            @csrf

                            <div class="mb-3">
                                <label class="form-label small fw-semibold text-dark">Nama Penyewa</label>
                                <input type="text" class="form-control bg-light" value="{{ $user->name }}" readonly>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold text-dark">No. WhatsApp</label>
                                <input type="text" class="form-control bg-light" value="{{ $user->no_hp }}" readonly>
                            </div>

                            @if ($adaItemSewa)
                                <div class="row g-2 mb-3">
                                    <div class="col-6">
                                        <label class="form-label small fw-semibold text-dark">Tanggal Ambil</label>
                                        <input type="date" id="tgl_sewa" name="tanggal_sewa" class="form-control" value="{{ old('tanggal_sewa', date('Y-m-d')) }}" min="{{ date('Y-m-d') }}" required>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small fw-semibold text-dark">Tanggal Kembali</label>
                                        <input type="date" id="tgl_kembali" name="tanggal_kembali" class="form-control" value="{{ old('tanggal_kembali', date('Y-m-d', strtotime('+1 day'))) }}" min="{{ date('Y-m-d', strtotime('+1 day')) }}" required>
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
                            @endif

                            <div class="mb-4">
                                <label class="form-label small fw-semibold text-dark">Catatan Tambahan (Opsional)</label>
                                <input type="text" name="catatan" class="form-control" placeholder="Contoh: Ambil jam 16.00 sore" value="{{ old('catatan') }}">
                            </div>

                            <div class="p-3 rounded-3 mb-4" style="background-color: rgba(27, 67, 50, 0.08);">
                                @if ($adaItemSewa)
                                    <div class="d-flex justify-content-between small text-muted mb-1">
                                        <span>Durasi Sewa</span>
                                        <span id="label-durasi" class="fw-semibold text-dark">1 hari</span>
                                    </div>
                                @endif
                                <div class="d-flex justify-content-between align-items-center {{ $adaItemSewa ? 'pt-2 border-top' : '' }}">
                                    <span class="fw-semibold" style="color: #1B4332;">Total Estimasi</span>
                                    <h4 class="fw-bold mb-0" id="total-harga" style="color: #1B4332;">
                                        Rp {{ number_format($totalAwal, 0, ',', '.') }}
                                    </h4>
                                </div>
                            </div>

                            <button type="submit" class="btn w-100 fw-semibold py-2 text-white rounded-3"
                                    style="background-color: #1B4332;"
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

<script>
document.addEventListener('DOMContentLoaded', function () {
    const syncUrl      = @json(route('customer.cart.sync'));
    const csrfToken    = @json(csrf_token());
    const tglSewaEl    = document.getElementById('tgl_sewa');
    const tglKembaliEl = document.getElementById('tgl_kembali');
    const totalEl      = document.getElementById('total-harga');
    const labelDurasi  = document.getElementById('label-durasi');
    const barisItems   = document.querySelectorAll('.baris-keranjang');

    function sinkronBatasTanggal() {
        if (!tglSewaEl || !tglKembaliEl || !tglSewaEl.value) return;
        const ambil = new Date(tglSewaEl.value);
        ambil.setDate(ambil.getDate() + 1);
        const minKembali = ambil.toISOString().split('T')[0];
        tglKembaliEl.min = minKembali;
        if (tglKembaliEl.value < minKembali) {
            tglKembaliEl.value = minKembali;
        }
    }

    function hitungKeranjang() {
        sinkronBatasTanggal();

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
            if (baris.classList.contains('d-none')) return;
            const harga = parseInt(baris.dataset.harga) || 0;
            const tipe  = baris.dataset.tipe;
            const qty   = Math.max(1, parseInt(baris.dataset.qty) || 1);

            const subtotal = tipe === 'sewa' ? (harga * qty * durasi) : (harga * qty);
            baris.querySelector('.subtotal-baris').textContent = 'Rp ' + subtotal.toLocaleString('id-ID');
            grandTotal += subtotal;
        });

        totalEl.textContent = 'Rp ' + grandTotal.toLocaleString('id-ID');
    }

    async function syncQty(baris, newQty) {
        const qty = Math.max(0, Math.min(20, newQty));
        baris.dataset.qty = qty;
        baris.querySelector('.qty-value').textContent = qty;

        if (qty === 0) {
            baris.classList.add('d-none');
        }

        hitungKeranjang();

        await fetch(syncUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
            body: JSON.stringify({
                key:   baris.dataset.key,
                alat:  baris.dataset.alat,
                harga: parseInt(baris.dataset.harga),
                tipe:  baris.dataset.tipe,
                foto:  baris.dataset.foto,
                qty:   qty,
            }),
        });
    }

    barisItems.forEach((baris) => {
        baris.querySelector('.btn-qty-plus').addEventListener('click', () => {
            syncQty(baris, (parseInt(baris.dataset.qty) || 1) + 1);
        });
        baris.querySelector('.btn-qty-minus').addEventListener('click', () => {
            syncQty(baris, (parseInt(baris.dataset.qty) || 1) - 1);
        });
    });

    if (tglSewaEl) tglSewaEl.addEventListener('change', hitungKeranjang);
    if (tglKembaliEl) tglKembaliEl.addEventListener('change', hitungKeranjang);

    hitungKeranjang();
});
</script>
@endsection