@extends('layouts.kasir')

@section('title', 'Edit Transaksi ' . $booking->code . ' - WB Adventure')
@section('page-title', 'Edit / Revisi Transaksi ' . $booking->code)

@php
    $dpPersen = (int) ($operational['dp_minimal_persen'] ?? 50);
@endphp

@section('content')
<div class="mb-3">
    <a href="{{ route('kasir.transactions.show', $booking->id) }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Detail Transaksi
    </a>
</div>

<form id="kasirEditBookingForm"
      action="{{ route('kasir.transactions.update', $booking->id) }}"
      method="POST"
      data-dp-percent="{{ $dpPersen }}">
    @csrf
    @method('PUT')

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card-clean p-4 h-100">
                <div class="mb-3 pb-2 border-bottom">
                    <div class="fs-xs text-muted">Kode Booking</div>
                    <h6 class="fw-bold text-dark mb-0">{{ $booking->code }} &mdash; {{ $booking->customer_name }}</h6>
                    <small class="text-muted">{{ $booking->customer_phone ?: '-' }}</small>
                </div>

                <div class="crud-section-divider"><span>Perbarui Jadwal &amp; Catatan (Update)</span></div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="editStartDate" class="form-label small fw-semibold">Tanggal Ambil</label>
                        <input type="date" name="start_date" id="editStartDate"
                               value="{{ old('start_date', $booking->start_date) }}"
                               class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-6">
                        <label for="editEndDate" class="form-label small fw-semibold">Tanggal Kembali</label>
                        <input type="date" name="end_date" id="editEndDate"
                               value="{{ old('end_date', $booking->end_date) }}"
                               class="form-control form-control-sm" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="editJamSewa" class="form-label small fw-semibold">Janji Jam Pengambilan</label>
                    <input type="time" name="jam_sewa" id="editJamSewa"
                           value="{{ old('jam_sewa', $jamSewaValue ?? '09:00') }}"
                           class="form-control form-control-sm" required>
                </div>

                <div class="mb-3">
                    <label for="editCatatanKasir" class="form-label small fw-semibold">Alasan / Catatan Revisi Kasir (Opsional)</label>
                    <textarea name="catatan" id="editCatatanKasir" rows="2" class="form-control form-control-sm"
                              placeholder="Misal: Pelanggan tambah 1 sleeping bag dan geser tanggal kembali">{{ old('catatan') }}</textarea>
                </div>

                <div class="p-3 rounded-3 bg-light border small mb-4">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Durasi Sewa</span>
                        <strong id="kasirSummaryDays">{{ $booking->total_days }} hari</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Estimasi Total Baru</span>
                        <strong id="kasirSummaryTotal" class="text-wb-green">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Minimal DP ({{ $dpPersen }}%)</span>
                        <strong id="kasirSummaryMinDp">Rp {{ number_format((int) ceil($booking->total_price * ($dpPersen / 100)), 0, ',', '.') }}</strong>
                    </div>
                </div>

                <button type="submit" class="btn btn-wb w-100 rounded-pill fw-semibold">
                    <i class="bi bi-check2-circle me-1"></i> Simpan Revisi Transaksi
                </button>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card-clean p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <div>
                        <h6 class="fw-bold text-dark mb-0">Ubah Daftar Perlengkapan &amp; Item</h6>
                        <small class="text-muted">Sesuaikan jumlah unit (isi 0 untuk menghapus item)</small>
                    </div>
                    <span class="badge bg-wb-green-soft">Stok Real-Time</span>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr class="small text-muted">
                                <th>Nama Item</th>
                                <th>Kategori</th>
                                <th>Harga</th>
                                <th>Tersedia</th>
                                <th class="text-end">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($equipments as $eq)
                                @php
                                    $qtyVal   = old('items.' . $eq->id, $currentQtyMap[$eq->id] ?? 0);
                                    $isSaleEq = ($eq->type ?? 'sewa') === 'jual';
                                @endphp
                                <tr>
                                    <td class="fw-semibold small text-dark">
                                        {{ $eq->name }}
                                        @if ($isSaleEq)
                                            <span class="badge kasir-sale-badge">Beli Putus</span>
                                        @endif
                                    </td>
                                    <td><span class="text-muted fs-xs">{{ $eq->category->name ?? '-' }}</span></td>
                                    <td class="small">
                                        Rp {{ number_format($eq->price_per_day, 0, ',', '.') }}
                                        <span class="text-muted fs-xs">/{{ $isSaleEq ? 'unit' : 'hr' }}</span>
                                    </td>
                                    <td>
                                        <span class="badge {{ $eq->available_stock > 0 ? 'bg-success-subtle text-success-emphasis' : 'bg-danger-subtle text-danger-emphasis' }}">
                                            {{ $eq->available_stock }} / {{ $eq->stock_total }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <input type="number"
                                               name="items[{{ $eq->id }}]"
                                               value="{{ $qtyVal }}"
                                               min="0"
                                               max="{{ $eq->available_stock }}"
                                               data-price="{{ $eq->price_per_day }}"
                                               data-type="{{ $eq->type ?? 'sewa' }}"
                                               data-name="{{ $eq->name }}"
                                               class="form-control form-control-sm kasir-qty-input d-inline-block"
                                               {{ $eq->available_stock < 1 ? 'disabled' : '' }}>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted small py-4">Belum ada alat aktif.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
