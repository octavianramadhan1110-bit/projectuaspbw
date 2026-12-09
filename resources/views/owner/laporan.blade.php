@extends('layouts.owner')

@section('title', 'Laporan Transaksi & Stok - WB Adventure')
@section('page-title', 'Laporan Transaksi & Stok')

@section('content')
<div class="d-none d-print-block owner-print-header pb-3 mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-3">
            <img src="{{ asset('images/logo-wb.png') }}" alt="WB Adventure" class="owner-print-logo">
            <div>
                <h4 class="font-display fw-bold mb-0">{{ strtoupper($operationalInfo['nama_toko']) }}</h4>
                <div class="small">{{ $operationalInfo['alamat_basecamp'] }}</div>
            </div>
        </div>
        <div class="text-end small">
            <div class="fw-bold">LAPORAN TRANSAKSI & STOK INVENTARIS</div>
            <div>Periode: {{ \Carbon\Carbon::parse($startDate)->format('d M Y') }} – {{ \Carbon\Carbon::parse($endDate)->format('d M Y') }}</div>
            <div>Dicetak: {{ now()->format('d M Y H:i') }} WIB ({{ Auth::user()->name }})</div>
        </div>
    </div>
</div>

<div class="card-clean p-4 mb-4 no-print">
    <form method="GET" action="{{ route('owner.report') }}" class="row g-3 align-items-end">
        <div class="col-12 col-sm-6 col-md-3">
            <label for="start_date" class="form-label small fw-semibold text-muted">Dari Tanggal</label>
            <input type="date" id="start_date" name="start_date" value="{{ $startDate }}" class="form-control">
        </div>

        <div class="col-12 col-sm-6 col-md-3">
            <label for="end_date" class="form-label small fw-semibold text-muted">Sampai Tanggal</label>
            <input type="date" id="end_date" name="end_date" value="{{ $endDate }}" class="form-control">
        </div>

        <div class="col-12 col-sm-6 col-md-3">
            <label for="status" class="form-label small fw-semibold text-muted">Status Transaksi</label>
            <select id="status" name="status" class="form-select">
                @foreach ($statusOptions as $val => $label)
                    <option value="{{ $val }}" {{ $statusFilter === $val ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-12 col-sm-6 col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-wb flex-grow-1 fw-semibold">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
            <a href="{{ route('owner.report') }}" class="btn btn-outline-secondary" title="Reset Filter">
                <i class="bi bi-arrow-counterclockwise"></i>
            </a>
        </div>
    </form>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-3 mt-3 border-top">
        <div class="small text-muted">
            Menampilkan <strong>{{ $bookings->count() }}</strong> transaksi pada periode
            <strong>{{ \Carbon\Carbon::parse($startDate)->format('d M Y') }}</strong> s/d
            <strong>{{ \Carbon\Carbon::parse($endDate)->format('d M Y') }}</strong>
        </div>

        <div class="d-flex gap-2">
            <a href="{{ route('owner.report.export-csv', ['start_date' => $startDate, 'end_date' => $endDate, 'status' => $statusFilter]) }}" class="btn btn-outline-wb btn-sm rounded-pill px-3 fw-semibold">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export CSV
            </a>
            <button type="button" data-owner-print class="btn btn-wb btn-sm rounded-pill px-3 fw-semibold">
                <i class="bi bi-printer me-1"></i> Cetak Laporan
            </button>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card-clean p-3 h-100">
            <div class="small text-muted mb-1">Nilai Booking (Non-Batal)</div>
            <div class="fs-5 fw-bold text-dark">Rp {{ number_format($periodBookingTotal, 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card-clean p-3 h-100">
            <div class="small text-muted mb-1">Pembayaran Terverifikasi</div>
            <div class="fs-5 fw-bold text-wb-green">Rp {{ number_format($periodVerifiedPaid, 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card-clean p-3 h-100">
            <div class="small text-muted mb-1">Total Denda Periode</div>
            <div class="fs-5 fw-bold text-wb-orange">Rp {{ number_format($periodPenaltyTotal, 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card-clean p-3 h-100">
            <div class="small text-muted mb-1">Total Pemasukan Bersih</div>
            <div class="fs-5 fw-bold text-dark">Rp {{ number_format($periodNetIncome, 0, ',', '.') }}</div>
        </div>
    </div>
</div>

<div class="card-clean p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold text-dark mb-0">Rincian Transaksi Penyewaan</h6>
        <span class="badge bg-light text-dark border">{{ $bookings->count() }} Transaksi</span>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th class="col-no text-center">No</th>
                    <th>Kode Booking</th>
                    <th>Pelanggan</th>
                    <th>Tanggal Sewa</th>
                    <th>Item Alat</th>
                    <th class="text-end">Biaya Sewa</th>
                    <th class="text-end">Bayar Valid</th>
                    <th class="text-end">Denda</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody class="small">
                @forelse ($bookings as $idx => $booking)
                    <tr>
                        <td class="text-center text-muted">{{ $idx + 1 }}</td>
                        <td class="fw-semibold text-dark">{{ $booking->code }}</td>
                        <td>
                            <div class="fw-semibold">{{ $booking->user->name ?? '-' }}</div>
                            <div class="text-muted fs-xs">{{ $booking->user->no_hp ?? '-' }}</div>
                        </td>
                        <td>
                            {{ optional($booking->start_date)->format('d/m/Y') }} – {{ optional($booking->end_date)->format('d/m/Y') }}
                            <div class="text-muted fs-xs">({{ $booking->total_days }} hari)</div>
                        </td>
                        <td>
                            @if ($booking->items->isEmpty())
                                <span class="text-muted">-</span>
                            @else
                                <ul class="mb-0 ps-3">
                                    @foreach ($booking->items as $item)
                                        <li>{{ $item->equipment->name ?? 'Alat #' . $item->equipment_id }} ({{ $item->qty }}x)</li>
                                    @endforeach
                                </ul>
                            @endif
                        </td>
                        <td class="text-end">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</td>
                        <td class="text-end text-wb-green fw-semibold">Rp {{ number_format($booking->valid_paid, 0, ',', '.') }}</td>
                        <td class="text-end {{ $booking->penalty_sum > 0 ? 'text-wb-orange fw-semibold' : 'text-muted' }}">
                            Rp {{ number_format($booking->penalty_sum, 0, ',', '.') }}
                        </td>
                        <td>
                            <span class="badge rounded-pill {{ $booking->status_meta['badge'] }}">
                                {{ $booking->status_meta['label'] }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center text-muted py-4">
                            Tidak ada data transaksi untuk filter tanggal/status yang dipilih.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card-clean p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h6 class="fw-bold text-dark mb-0">Ringkasan Kesiapan Stok Inventaris (Real-Time)</h6>
            <small class="text-muted">Perbandingan total aset fisik terhadap unit yang sedang dibooking hari ini</small>
        </div>
        <span class="badge bg-wb-green-soft px-3 py-2">{{ $stockRows->count() }} Jenis Alat</span>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th class="col-no text-center">No</th>
                    <th>Kategori</th>
                    <th>Nama Peralatan</th>
                    <th class="text-end">Tarif / Hari</th>
                    <th class="text-center">Total Aset</th>
                    <th class="text-center">Disewa Hari Ini</th>
                    <th class="text-center">Tersedia</th>
                    <th class="text-center">Status Stok</th>
                </tr>
            </thead>
            <tbody class="small">
                @forelse ($stockRows as $idx => $row)
                    <tr>
                        <td class="text-center text-muted">{{ $idx + 1 }}</td>
                        <td>{{ $row['category_name'] }}</td>
                        <td class="fw-semibold text-dark">{{ $row['name'] }}</td>
                        <td class="text-end">Rp {{ number_format($row['price_per_day'], 0, ',', '.') }}</td>
                        <td class="text-center fw-semibold">{{ $row['stock_total'] }}</td>
                        <td class="text-center text-wb-orange fw-semibold">{{ $row['booked_qty'] }}</td>
                        <td class="text-center text-wb-green fw-bold">{{ $row['available_qty'] }}</td>
                        <td class="text-center">
                            @if (! $row['is_active'])
                                <span class="badge bg-secondary-subtle text-secondary-emphasis">Nonaktif</span>
                            @elseif ($row['available_qty'] === 0)
                                <span class="badge bg-danger-subtle text-danger-emphasis">Habis Terbooking</span>
                            @elseif ($row['available_qty'] <= 1)
                                <span class="badge bg-warning-subtle text-warning-emphasis">Menipis</span>
                            @else
                                <span class="badge bg-success-subtle text-success-emphasis">Siap ({{ $row['ready_percent'] }}%)</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Belum ada data peralatan terdaftar.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection