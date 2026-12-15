@extends('layouts.customer')

@section('title', 'Edit Pesanan ' . $booking->code . ' - WB Adventure')

@section('content')
@php
    $dpPersen  = (int) ($operational['dp_minimal_persen'] ?? 50);
    $todayDate = now()->toDateString();
@endphp

<section class="py-5 customer-section">
    <div class="container">

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <a href="{{ route('customer.booking.show', $booking->id) }}" class="text-decoration-none text-muted small">
                &larr; Kembali ke Detail {{ $booking->code }}
            </a>
            <span class="badge rounded-pill px-3 py-2 bg-warning text-dark">
                Edit Pesanan &bull; Belum Bayar
            </span>
        </div>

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

        <form id="customerEditBookingForm"
              action="{{ route('customer.booking.update', $booking->id) }}"
              method="POST"
              data-dp-percent="{{ $dpPersen }}">
            @csrf
            @method('PUT')

            <div class="row g-4 align-items-start">
                {{-- KIRI: Daftar Kartu Item (Seragam dengan Halaman Keranjang Pelanggan) --}}
                <div class="col-lg-7">
                    <div class="card border-0 shadow-sm rounded-4 bg-white">
                        <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                            <h6 class="fw-bold text-dark mb-0">Ubah Alat &amp; Jumlah Unit</h6>
                            <span class="text-muted fs-xs">Atur ke 0 untuk melepas item</span>
                        </div>
                        <div class="card-body p-3 p-md-4">
                            <div class="d-flex flex-column gap-2">
                                @forelse ($equipments as $eq)
                                    @php
                                        $currentQty = (int) old('items.' . $eq->id, $currentQtyMap[$eq->id] ?? 0);
                                        $isSaleEq   = ($eq->type ?? 'sewa') === 'jual';
                                        $rawPhoto   = $eq->photo ?? 'images/category/tenda.jpg';
                                        if (\Illuminate\Support\Str::startsWith($rawPhoto, ['http://', 'https://'])) {
                                            $photoUrl = $rawPhoto;
                                        } elseif (\Illuminate\Support\Str::startsWith($rawPhoto, ['images/', 'storage/'])) {
                                            $photoUrl = asset($rawPhoto);
                                        } else {
                                            $photoUrl = asset('storage/' . ltrim($rawPhoto, '/'));
                                        }
                                    @endphp
                                    <div class="edit-item-card p-3 d-flex flex-wrap align-items-center justify-content-between gap-3 {{ $currentQty > 0 ? 'is-selected' : '' }}">
                                        <div class="d-flex align-items-center gap-3 min-w-0">
                                            <img src="{{ $photoUrl }}" alt="{{ $eq->name }}" class="rounded-3 border cart-item-thumb">
                                            <div class="min-w-0">
                                                <div class="fw-semibold text-dark small text-truncate">{{ $eq->name }}</div>
                                                <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                                                    <span class="badge {{ $isSaleEq ? 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' : 'bg-success bg-opacity-10 text-success' }} fs-xs">
                                                        {{ $isSaleEq ? 'BELI PUTUS' : 'SEWA' }}
                                                    </span>
                                                    <span class="text-muted fs-xs">
                                                        Rp {{ number_format($eq->price_per_day, 0, ',', '.') }}/{{ $isSaleEq ? 'unit' : '24j' }}
                                                    </span>
                                                    <span class="text-muted fs-xs">&bull; Stok {{ $eq->available_stock }}</span>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="d-inline-flex align-items-center gap-2">
                                            <div class="d-inline-flex align-items-center border rounded-pill px-2 py-1 bg-white">
                                                <button type="button" class="btn btn-link p-0 text-dark text-decoration-none cart-qty-btn btn-edit-qty-minus" {{ $eq->available_stock < 1 ? 'disabled' : '' }}>
                                                    &minus;
                                                </button>
                                                <input type="number"
                                                       name="items[{{ $eq->id }}]"
                                                       value="{{ $currentQty }}"
                                                       min="0"
                                                       max="{{ $eq->available_stock }}"
                                                       data-price="{{ $eq->price_per_day }}"
                                                       data-type="{{ $eq->type ?? 'sewa' }}"
                                                       class="form-control form-control-sm border-0 text-center fw-bold edit-booking-qty edit-qty-stepper-input"
                                                       {{ $eq->available_stock < 1 ? 'disabled' : '' }}>
                                                <button type="button" class="btn btn-link p-0 text-wb-green text-decoration-none cart-qty-btn btn-edit-qty-plus" {{ $eq->available_stock < 1 ? 'disabled' : '' }}>
                                                    +
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="text-center text-muted small py-4">Belum ada alat aktif tersedia.</div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>

                {{-- KANAN: Ringkasan Jadwal, Jam Ambil 24 Jam, Jaminan & Simpan (Seragam dengan booking.blade.php) --}}
                <div class="col-lg-5">
                    <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
                        <div class="card-header p-4 border-0 booking-header-wb">
                            <div class="fs-5 fw-bold text-white mb-1">Ringkasan Perubahan</div>
                            <div class="small booking-subtext-light">Kode Booking {{ $booking->code }}</div>
                        </div>
                        <div class="card-body p-4">
                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label for="editTanggalSewa" class="form-label small fw-semibold text-dark">Tanggal Ambil</label>
                                    <input type="date"
                                           name="tanggal_sewa"
                                           id="editTanggalSewa"
                                           min="{{ $todayDate }}"
                                           value="{{ old('tanggal_sewa', $booking->start_date) }}"
                                           class="form-control"
                                           required>
                                </div>
                                <div class="col-6">
                                    <label for="editTanggalKembali" class="form-label small fw-semibold text-dark">Tanggal Kembali</label>
                                    <input type="date"
                                           name="tanggal_kembali"
                                           id="editTanggalKembali"
                                           min="{{ $todayDate }}"
                                           value="{{ old('tanggal_kembali', $booking->end_date) }}"
                                           class="form-control"
                                           required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="editJamSewa" class="form-label small fw-semibold text-dark">Janji Jam Pengambilan</label>
                                <input type="time"
                                       name="jam_sewa"
                                       id="editJamSewa"
                                       value="{{ old('jam_sewa', $jamSewaValue ?? '09:00') }}"
                                       class="form-control"
                                       required>
                                <div class="form-text fs-xs" id="edit-info-batas-kembali">
                                    Hitungan 1 hari = 24 jam penuh sejak jam pengambilan.
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="editJaminan" class="form-label small fw-semibold text-dark">Jaminan Pengambilan</label>
                                <input type="text"
                                       name="jaminan"
                                       id="editJaminan"
                                       value="{{ old('jaminan', $jaminanValue) }}"
                                       class="form-control"
                                       required>
                            </div>

                            <div class="mb-4">
                                <label for="editCatatan" class="form-label small fw-semibold text-dark">Catatan (Opsional)</label>
                                <input type="text"
                                       name="catatan"
                                       id="editCatatan"
                                       value="{{ old('catatan', $catatanValue) }}"
                                       class="form-control"
                                       placeholder="Contoh: Ambil sore jam 16.00">
                            </div>

                            <div class="p-3 rounded-3 mb-4 booking-rekening-box">
                                <div class="d-flex justify-content-between small text-muted mb-1">
                                    <span>Durasi Sewa</span>
                                    <strong id="editSummaryDays" class="text-dark">{{ $booking->total_days }} hari ({{ $booking->total_days * 24 }} jam)</strong>
                                </div>
                                <div class="d-flex justify-content-between small text-muted mb-2">
                                    <span>Minimal DP ({{ $dpPersen }}%)</span>
                                    <strong id="editSummaryMinDp" class="text-wb-orange">Rp {{ number_format((int) ceil($booking->total_price * ($dpPersen / 100)), 0, ',', '.') }}</strong>
                                </div>
                                <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                    <span class="fw-semibold text-wb-green">Estimasi Total</span>
                                    <h4 id="editSummaryTotal" class="fw-bold mb-0 text-wb-green">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</h4>
                                </div>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-wb fw-semibold py-2 rounded-3">
                                    Simpan Perubahan
                                </button>
                                <a href="{{ route('customer.booking.show', $booking->id) }}" class="btn btn-outline-secondary btn-sm rounded-3 py-2">
                                    Batal
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>

    </div>
</section>
@endsection
