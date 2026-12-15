@extends('layouts.public')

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
                &larr; Kembali ke Detail Pesanan {{ $booking->code }}
            </a>
            <span class="badge rounded-pill px-3 py-2 bg-warning text-dark">
                Edit Pesanan (Menunggu Pembayaran)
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
                {{-- KIRI: Form Tanggal, Jaminan, Ringkasan --}}
                <div class="col-lg-5">
                    <div class="card border-0 shadow-sm rounded-4 bg-white">
                        <div class="card-header bg-white border-bottom p-4">
                            <div class="text-muted fs-xs">Kode Booking</div>
                            <h5 class="fw-bold text-wb-green mb-0">{{ $booking->code }}</h5>
                        </div>
                        <div class="card-body p-4">
                            <div class="row g-3 mb-3">
                                <div class="col-sm-6">
                                    <label for="editTanggalSewa" class="form-label small fw-semibold text-dark">Tanggal Ambil</label>
                                    <input type="date"
                                           name="tanggal_sewa"
                                           id="editTanggalSewa"
                                           min="{{ $todayDate }}"
                                           value="{{ old('tanggal_sewa', $booking->start_date) }}"
                                           class="form-control form-control-sm"
                                           required>
                                </div>
                                <div class="col-sm-6">
                                    <label for="editTanggalKembali" class="form-label small fw-semibold text-dark">Tanggal Kembali</label>
                                    <input type="date"
                                           name="tanggal_kembali"
                                           id="editTanggalKembali"
                                           min="{{ $todayDate }}"
                                           value="{{ old('tanggal_kembali', $booking->end_date) }}"
                                           class="form-control form-control-sm"
                                           required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="editJamSewa" class="form-label small fw-semibold text-dark">Janji Jam Pengambilan</label>
                                <input type="time"
                                       name="jam_sewa"
                                       id="editJamSewa"
                                       value="{{ old('jam_sewa', $jamSewaValue ?? '09:00') }}"
                                       class="form-control form-control-sm"
                                       required>
                                <div class="form-text fs-xs">Hitungan sewa berlaku per 24 jam penuh sejak jam pengambilan.</div>
                            </div>

                            <div class="mb-3">
                                <label for="editJaminan" class="form-label small fw-semibold text-dark">Jaminan Pengambilan</label>
                                <input type="text"
                                       name="jaminan"
                                       id="editJaminan"
                                       value="{{ old('jaminan', $jaminanValue) }}"
                                       class="form-control form-control-sm"
                                       required>
                                <div class="form-text">Syarat basecamp: {{ $operational['syarat_jaminan'] ?? 'KTP Asli' }}.</div>
                            </div>

                            <div class="mb-4">
                                <label for="editCatatan" class="form-label small fw-semibold text-dark">Catatan Tambahan (Opsional)</label>
                                <textarea name="catatan"
                                          id="editCatatan"
                                          rows="2"
                                          class="form-control form-control-sm"
                                          placeholder="Contoh: ambil sore sekitar jam 16.00">{{ old('catatan', $catatanValue) }}</textarea>
                            </div>

                            <div class="p-3 rounded-3 bg-light border small mb-4">
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="text-muted">Durasi Sewa</span>
                                    <strong id="editSummaryDays">{{ $booking->total_days }} hari</strong>
                                </div>
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="text-muted">Estimasi Total Baru</span>
                                    <strong id="editSummaryTotal" class="text-wb-green">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</strong>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted">Minimal DP ({{ $dpPersen }}%)</span>
                                    <strong id="editSummaryMinDp" class="text-wb-orange">Rp {{ number_format((int) ceil($booking->total_price * ($dpPersen / 100)), 0, ',', '.') }}</strong>
                                </div>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-wb fw-semibold py-2 rounded-pill">
                                    <i class="bi bi-check2-circle me-1"></i> Simpan Perubahan Pesanan
                                </button>
                                <a href="{{ route('customer.booking.show', $booking->id) }}" class="btn btn-outline-secondary btn-sm rounded-pill py-2">
                                    Batal Mengedit
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- KANAN: Daftar Alat & Jumlah Unit --}}
                <div class="col-lg-7">
                    <div class="card border-0 shadow-sm rounded-4 bg-white">
                        <div class="card-header bg-white border-bottom p-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <h6 class="fw-bold text-dark mb-0">Ubah Alat &amp; Jumlah Unit</h6>
                                <small class="text-muted">Atur ke 0 untuk menghapus alat, atau tambah unit alat lain. Mengedit tidak mengurangi jatah pembatalan harian.</small>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table align-middle mb-0">
                                    <thead class="table-light small text-muted">
                                        <tr>
                                            <th class="ps-4">Nama Alat</th>
                                            <th>Harga / Hari</th>
                                            <th>Tersedia</th>
                                            <th class="text-end pe-4">Jumlah</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($equipments as $eq)
                                            @php
                                                $currentQty = old('items.' . $eq->id, $currentQtyMap[$eq->id] ?? 0);
                                            @endphp
                                            <tr>
                                                <td class="ps-4">
                                                    <div class="fw-semibold small text-dark">{{ $eq->name }}</div>
                                                    <div class="text-muted fs-xs">{{ $eq->category->name ?? 'Perlengkapan' }}</div>
                                                </td>
                                                <td class="small">Rp {{ number_format($eq->price_per_day, 0, ',', '.') }}</td>
                                                <td>
                                                    <span class="badge {{ $eq->available_stock > 0 ? 'bg-success bg-opacity-10 text-success' : 'bg-danger bg-opacity-10 text-danger' }}">
                                                        {{ $eq->available_stock }} unit
                                                    </span>
                                                </td>
                                                <td class="text-end pe-4">
                                                    <input type="number"
                                                           name="items[{{ $eq->id }}]"
                                                           value="{{ $currentQty }}"
                                                           min="0"
                                                           max="{{ $eq->available_stock }}"
                                                           data-price="{{ $eq->price_per_day }}"
                                                           class="form-control form-control-sm d-inline-block edit-booking-qty edit-qty-input"
                                                           {{ $eq->available_stock < 1 ? 'disabled' : '' }}>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-center text-muted small py-4">Belum ada alat aktif tersedia.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>

    </div>
</section>
@endsection
