@extends('layouts.owner')

@section('title', 'Laporan Transaksi & Stok - WB Adventure')
@section('page-title', 'Transaksi & Stok')

@section('content')
{{-- Kop Dokumen Resmi (Hanya Muncul Saat Dicetak) --}}
<div class="d-none d-print-block owner-print-letterhead pb-3 mb-4">
    <div class="d-flex justify-content-between align-items-start gap-3">
        <div class="d-flex align-items-center gap-3">
            <img src="{{ asset('images/logo-wb.png') }}" alt="WB Adventure" class="owner-print-logo">
            <div>
                <h4 class="font-display fw-bold mb-0 text-dark">{{ strtoupper($operationalInfo['nama_toko']) }}</h4>
                <div class="small text-dark">{{ $operationalInfo['alamat_basecamp'] }}</div>
                <div class="fs-xs text-muted">Jam Operasional: {{ $operationalInfo['jam_operasional'] }}</div>
            </div>
        </div>
        <div class="text-end">
            <div class="fw-bold text-dark small">LAPORAN TRANSAKSI &amp; STOK ALAT</div>
            <div class="fs-xs text-dark">Periode: <strong>{{ $periodDisplay }}</strong></div>
            <div class="fs-xs text-dark">Status: <strong>{{ $statusOptions[$statusFilter] ?? 'Semua Status' }}</strong></div>
            <div class="fs-xs text-muted">Dicetak: {{ now()->format('d/m/Y H:i') }} WIB</div>
        </div>
    </div>
</div>

{{-- Ringkasan Cetak --}}
<div class="d-none d-print-block mb-4">
    <table class="table table-bordered table-sm mb-0 owner-print-summary-table">
        <thead>
            <tr>
                <th class="text-center">Uang Masuk</th>
                <th class="text-center">Belum Lunas</th>
                <th class="text-center">Total Order</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center fw-bold">Rp {{ number_format($realizedIncome, 0, ',', '.') }}</td>
                <td class="text-center fw-bold">Rp {{ number_format($unpaidReceivable, 0, ',', '.') }}</td>
                <td class="text-center fw-bold">{{ $validOrderCount }} Order (Rata-rata Rp {{ number_format($averageOrderValue, 0, ',', '.') }})</td>
            </tr>
        </tbody>
    </table>
</div>

{{-- Baris 1: Navigasi Tab Laporan & Tombol Ekspor --}}
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
    <div class="owner-pill-switch" role="group" aria-label="Pilih Jenis Laporan">
        <button type="button" class="owner-switch-btn active" data-report-tab="transactions">
            Transaksi <span class="ms-1 opacity-75">({{ $bookings->count() }})</span>
        </button>
        <button type="button" class="owner-switch-btn" data-report-tab="stock">
            Stok Alat <span class="ms-1 opacity-75">({{ $stockRows->count() }})</span>
        </button>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="{{ route('owner.report.export-csv', ['mode' => $mode, 'month' => $selectedMonth, 'year' => $selectedYear, 'year_from' => $yearFrom, 'year_to' => $yearTo, 'start_date' => $startDate, 'end_date' => $endDate, 'status' => $statusFilter]) }}"
           class="btn btn-outline-wb btn-sm rounded-pill px-3 fw-semibold">
            <i class="bi bi-download me-1"></i> Export CSV
        </a>
        <button type="button" data-owner-print class="btn btn-wb btn-sm rounded-pill px-3 fw-semibold">
            <i class="bi bi-printer me-1"></i> Cetak Laporan
        </button>
    </div>
</div>

{{-- Baris 2: Filter Periode Seragam dengan Dashboard (Per Bulan, Per Tahun, Lintas Tahun, Pilih Tanggal) --}}
<div class="card-clean p-3 mb-4 no-print">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="owner-range-tabs" role="group" aria-label="Pilih Mode Periode Laporan">
                <a href="{{ route('owner.report', ['mode' => 'daily', 'month' => $selectedMonth, 'year' => $selectedYear, 'status' => $statusFilter]) }}"
                   class="owner-range-tab {{ $mode === 'daily' ? 'active' : '' }}">Per Bulan</a>
                <a href="{{ route('owner.report', ['mode' => 'monthly', 'year' => $selectedYear, 'status' => $statusFilter]) }}"
                   class="owner-range-tab {{ $mode === 'monthly' ? 'active' : '' }}">Per Tahun</a>
                <a href="{{ route('owner.report', ['mode' => 'yearly', 'year_from' => $yearFrom, 'year_to' => $yearTo, 'status' => $statusFilter]) }}"
                   class="owner-range-tab {{ $mode === 'yearly' ? 'active' : '' }}">Lintas Tahun</a>
                <a href="{{ route('owner.report', ['mode' => 'custom', 'start_date' => $startDate, 'end_date' => $endDate, 'status' => $statusFilter]) }}"
                   class="owner-range-tab {{ $mode === 'custom' ? 'active' : '' }}">Pilih Tanggal</a>
            </div>

            <form id="ownerReportFilterForm"
                  method="GET"
                  action="{{ route('owner.report') }}"
                  class="d-inline-flex flex-wrap align-items-center gap-2">
                <input type="hidden" name="mode" value="{{ $mode }}">

                @if ($mode === 'daily')
                    <select name="month"
                            class="form-select form-select-sm owner-period-select"
                            data-owner-auto-submit
                            aria-label="Pilih Bulan">
                        @foreach ($monthOptions as $mNum => $mLabel)
                            <option value="{{ $mNum }}" @selected($selectedMonth === $mNum)>{{ $mLabel }}</option>
                        @endforeach
                    </select>

                    <select name="year"
                            class="form-select form-select-sm owner-period-select"
                            data-owner-auto-submit
                            aria-label="Pilih Tahun">
                        @foreach ($availableYears as $yr)
                            <option value="{{ $yr }}" @selected($selectedYear === $yr)>{{ $yr }}</option>
                        @endforeach
                    </select>
                @elseif ($mode === 'monthly')
                    <select name="year"
                            class="form-select form-select-sm owner-period-select"
                            data-owner-auto-submit
                            aria-label="Pilih Tahun">
                        @foreach ($availableYears as $yr)
                            <option value="{{ $yr }}" @selected($selectedYear === $yr)>Tahun {{ $yr }}</option>
                        @endforeach
                    </select>
                @elseif ($mode === 'yearly')
                    <select name="year_from"
                            class="form-select form-select-sm owner-period-select"
                            data-owner-auto-submit
                            aria-label="Tahun Awal">
                        @foreach (array_reverse($availableYears) as $yr)
                            <option value="{{ $yr }}" @selected($yearFrom === $yr)>{{ $yr }}</option>
                        @endforeach
                    </select>
                    <span class="text-muted fs-xs fw-semibold">s/d</span>
                    <select name="year_to"
                            class="form-select form-select-sm owner-period-select"
                            data-owner-auto-submit
                            aria-label="Tahun Akhir">
                        @foreach ($availableYears as $yr)
                            <option value="{{ $yr }}" @selected($yearTo === $yr)>{{ $yr }}</option>
                        @endforeach
                    </select>
                @else
                    <input type="date"
                           id="start_date"
                           name="start_date"
                           value="{{ $startDate }}"
                           class="form-control form-control-sm owner-date-input"
                           aria-label="Tanggal Mulai">
                    <span class="text-muted fs-xs fw-semibold">s/d</span>
                    <input type="date"
                           id="end_date"
                           name="end_date"
                           value="{{ $endDate }}"
                           class="form-control form-control-sm owner-date-input"
                           aria-label="Tanggal Selesai">
                    <button type="submit" class="btn btn-wb btn-sm rounded-pill px-3 fw-semibold">Terapkan</button>
                @endif

                <select id="ownerStatusSelect"
                        name="status"
                        class="form-select form-select-sm owner-period-select"
                        data-owner-auto-submit
                        aria-label="Filter Status">
                    @foreach ($statusOptions as $val => $label)
                        <option value="{{ $val }}" @selected($statusFilter === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        <div class="owner-search-box">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                <input type="search" id="ownerReportSearch" class="form-control border-start-0" placeholder="Cari kode, pelanggan, alat...">
            </div>
        </div>
    </div>
</div>

{{-- Baris 3: 3 Kartu Ringkasan Minimalis (Seragam dengan Dashboard) --}}
<div class="row g-3 mb-4 no-print">
    <div class="col-12 col-md-4">
        <div class="card-clean owner-stat-card p-3 p-xl-4 h-100 d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <span class="owner-kpi-label">Uang Masuk</span>
                <span class="owner-kpi-icon bg-wb-green-soft">
                    <i class="bi bi-cash-stack"></i>
                </span>
            </div>
            <div class="owner-kpi-value text-dark mb-2">
                Rp {{ number_format($realizedIncome, 0, ',', '.') }}
            </div>
            <div class="pt-2 border-top fs-xs text-muted">
                Sewa Rp {{ number_format($periodVerifiedPaid, 0, ',', '.') }}
                @if ($periodPenaltyTotal > 0)
                    &middot; Denda Rp {{ number_format($periodPenaltyTotal, 0, ',', '.') }}
                @endif
            </div>
        </div>
    </div>

    <div class="col-12 col-md-4">
        <div class="card-clean owner-stat-card p-3 p-xl-4 h-100 d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <span class="owner-kpi-label">Belum Lunas</span>
                <span class="owner-kpi-icon {{ $unpaidReceivable > 0 ? 'bg-wb-orange-soft' : 'bg-wb-green-soft' }}">
                    <i class="bi bi-hourglass-split"></i>
                </span>
            </div>
            <div class="owner-kpi-value {{ $unpaidReceivable > 0 ? 'text-wb-orange' : 'text-dark' }} mb-2">
                Rp {{ number_format($unpaidReceivable, 0, ',', '.') }}
            </div>
            <div class="pt-2 border-top fs-xs {{ $unpaidReceivable > 0 ? 'text-muted' : 'text-success fw-semibold' }}">
                {{ $unpaidReceivable > 0 ? 'Menunggu pelunasan / verifikasi kasir' : 'Seluruh transaksi periode ini lunas' }}
            </div>
        </div>
    </div>

    <div class="col-12 col-md-4">
        <div class="card-clean owner-stat-card p-3 p-xl-4 h-100 d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <span class="owner-kpi-label">Total Transaksi</span>
                <span class="owner-kpi-icon owner-icon-slate">
                    <i class="bi bi-receipt"></i>
                </span>
            </div>
            <div class="d-flex align-items-baseline gap-2 mb-2">
                <span class="owner-kpi-value text-dark">{{ $validOrderCount }}</span>
                <span class="fs-xs text-muted">transaksi (di luar batal)</span>
            </div>
            <div class="pt-2 border-top fs-xs text-muted">
                Rata-rata / transaksi: <strong class="text-dark">Rp {{ number_format($averageOrderValue, 0, ',', '.') }}</strong>
            </div>
        </div>
    </div>
</div>

{{-- Tabel A: Data Transaksi --}}
<div id="sectionReportTransactions" class="card-clean p-3 p-xl-4 mb-4 owner-report-section">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h6 class="fw-bold text-dark mb-0">Data Transaksi</h6>
            <div class="fs-xs text-muted">Daftar penyewaan periode {{ $periodDisplay }}</div>
        </div>
        <span class="badge rounded-pill bg-light text-dark border px-3 py-1 fw-semibold">{{ $bookings->count() }} data</span>
    </div>

    <div class="table-responsive">
        <table id="ownerTransactionTable" class="table owner-table align-middle mb-0">
            <thead>
                <tr>
                    <th>Booking</th>
                    <th>Pelanggan &amp; Alat</th>
                    <th class="text-end">Tagihan &amp; Bayar</th>
                    <th>Status</th>
                    <th class="text-end no-print">Detail</th>
                </tr>
            </thead>
            <tbody class="small">
                @forelse ($bookings as $booking)
                    <tr data-report-row data-search="{{ $booking->search_index }}">
                        <td class="text-nowrap">
                            <div class="fw-bold text-dark">{{ $booking->code }}</div>
                            <div class="text-muted fs-xs">
                                {{ optional($booking->start_date)->format('d M') }}&ndash;{{ optional($booking->end_date)->format('d M Y') }}
                                &middot; {{ $booking->total_days }} hr
                            </div>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $booking->user->name ?? '-' }}</div>
                            <div class="text-muted fs-xs text-truncate owner-item-summary" title="{{ $booking->items_inline }}">
                                {{ $booking->items_inline ?: '-' }}
                            </div>
                        </td>
                        <td class="text-end text-nowrap">
                            <div class="fw-bold text-dark">Rp {{ number_format($booking->grand_total, 0, ',', '.') }}</div>
                            @if (in_array($booking->status, [\App\Models\Booking::DIBATALKAN, 'cancelled'], true))
                                <div class="text-muted fs-xs">Dibatalkan</div>
                            @elseif ($booking->unpaid_due > 0)
                                <div class="text-wb-orange fs-xs">Kurang Rp {{ number_format($booking->unpaid_due, 0, ',', '.') }}</div>
                            @else
                                <div class="text-success fs-xs">Lunas</div>
                            @endif
                        </td>
                        <td class="text-nowrap">
                            <span class="badge rounded-pill {{ $booking->status_meta['badge'] }} fs-xs">
                                {{ $booking->status_meta['label'] }}
                            </span>
                        </td>
                        <td class="text-end no-print">
                            <button type="button"
                                    class="btn btn-sm owner-detail-btn rounded-pill px-2"
                                    data-bs-toggle="modal"
                                    data-bs-target="#ownerBookingDetailModal"
                                    data-booking-detail='@json($booking->detail_payload)'
                                    title="Lihat Detail">
                                <i class="bi bi-eye"></i>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-5">Tidak ada transaksi ditemukan pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
            @if ($bookings->isNotEmpty())
                <tfoot class="small">
                    <tr>
                        <td colspan="2" class="text-uppercase fs-xs text-muted">
                            Total ({{ $bookings->count() }} Transaksi)
                        </td>
                        <td class="text-end text-dark text-nowrap">Rp {{ number_format($periodGrandTotal, 0, ',', '.') }}</td>
                        <td colspan="2" class="fs-xs text-muted text-nowrap">
                            Masuk: <strong class="text-wb-green">Rp {{ number_format($realizedIncome, 0, ',', '.') }}</strong>
                        </td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>

{{-- Tabel B: Stok & Performa Alat --}}
<div id="sectionReportStock" class="card-clean p-3 p-xl-4 mb-4 owner-report-section d-none">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h6 class="fw-bold text-dark mb-0">Stok &amp; Performa Alat</h6>
            <div class="fs-xs text-muted">Ketersediaan hari ini &amp; omzet periode {{ $periodDisplay }}</div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-1 no-print">
            <button type="button" class="owner-preset-btn active" data-stock-filter="all">Semua ({{ $stockRows->count() }})</button>
            <button type="button" class="owner-preset-btn" data-stock-filter="low">Menipis ({{ $lowStockTotalCount }})</button>
            <button type="button" class="owner-preset-btn" data-stock-filter="rented">Disewa</button>
            <button type="button" class="owner-preset-btn" data-stock-filter="idle">Belum Disewa</button>
        </div>
    </div>

    <div class="table-responsive">
        <table id="ownerStockTable" class="table owner-table align-middle mb-0">
            <thead>
                <tr>
                    <th>Alat</th>
                    <th>Ketersediaan</th>
                    <th>Status</th>
                    <th class="text-center">Disewa</th>
                    <th class="text-end">Omzet</th>
                </tr>
            </thead>
            <tbody class="small">
                @forelse ($stockRows as $row)
                    <tr data-stock-row
                        data-search="{{ mb_strtolower($row['name'] . ' ' . $row['category_name']) }}"
                        data-tags="{{ $row['filter_tags'] }}">
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                @if (! empty($row['photo_url']))
                                    <img src="{{ $row['photo_url'] }}" alt="{{ $row['name'] }}" class="owner-eq-thumb">
                                @else
                                    <span class="owner-eq-thumb-placeholder owner-icon-slate">
                                        <i class="bi bi-backpack2"></i>
                                    </span>
                                @endif
                                <div>
                                    <div class="fw-semibold text-dark">{{ $row['name'] }}</div>
                                    <div class="text-muted fs-xs">
                                        {{ $row['category_name'] }} &middot; Rp {{ number_format($row['price_per_day'], 0, ',', '.') }}/hr
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="owner-stock-meter-cell">
                            <div class="d-flex justify-content-between fs-xs mb-1">
                                <span class="fw-semibold text-dark">{{ $row['available_qty'] }}/{{ $row['stock_total'] }} unit</span>
                                <span class="text-muted">{{ $row['ready_percent'] }}%</span>
                            </div>
                            <div class="progress owner-progress-thin">
                                <div class="progress-bar {{ $row['available_qty'] <= 1 ? 'owner-progress-bar-warn' : 'owner-progress-bar-wb' }}"
                                     role="progressbar"
                                     aria-valuenow="{{ $row['ready_percent'] }}"
                                     aria-valuemin="0"
                                     aria-valuemax="100"
                                     data-progress="{{ $row['ready_percent'] }}"></div>
                            </div>
                        </td>
                        <td class="text-nowrap">
                            @if (! $row['is_active'])
                                <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis fs-xs">Nonaktif</span>
                            @elseif ($row['available_qty'] === 0)
                                <span class="badge rounded-pill bg-danger-subtle text-danger-emphasis fs-xs">Habis</span>
                            @elseif ($row['available_qty'] <= 1)
                                <span class="badge rounded-pill bg-wb-orange-soft fs-xs fw-semibold">Menipis</span>
                            @else
                                <span class="badge rounded-pill bg-wb-green-soft fs-xs fw-semibold">Siap</span>
                            @endif
                        </td>
                        <td class="text-center text-nowrap">
                            @if ($row['rent_count'] > 0)
                                <span class="fw-semibold text-dark">{{ $row['rent_count'] }}&times;</span>
                                <span class="text-muted fs-xs">({{ $row['units_rented'] }} unit)</span>
                            @else
                                <span class="text-muted fs-xs">-</span>
                            @endif
                        </td>
                        <td class="text-end fw-semibold text-nowrap {{ $row['revenue_total'] > 0 ? 'text-dark' : 'text-muted' }}">
                            Rp {{ number_format($row['revenue_total'], 0, ',', '.') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-5">Belum ada data alat.</td>
                    </tr>
                @endforelse
            </tbody>
            @if ($stockRows->isNotEmpty())
                <tfoot class="small">
                    <tr>
                        <td class="text-uppercase fs-xs text-muted">Total ({{ $stockRows->count() }} Alat)</td>
                        <td class="text-dark text-nowrap">{{ $stockTotalAvailable }}/{{ $stockTotalAssets }} unit siap</td>
                        <td class="text-muted fs-xs text-nowrap">{{ $stockTotalBooked }} disewa</td>
                        <td></td>
                        <td class="text-end text-wb-green text-nowrap">Rp {{ number_format($stockTotalRevenue, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>

{{-- Modal Detail Transaksi --}}
<div class="modal fade no-print" id="ownerBookingDetailModal" tabindex="-1" aria-labelledby="ownerBookingDetailLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-bottom">
                <div>
                    <h6 class="modal-title fw-bold text-dark mb-0" id="ownerBookingDetailLabel">Detail Booking</h6>
                    <small class="text-wb-green fw-semibold" id="detailModalCode">-</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body small">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <div>
                        <div class="fw-bold text-dark" id="detailModalCustomer">-</div>
                        <div class="text-muted fs-xs" id="detailModalPhone">-</div>
                    </div>
                    <span class="badge rounded-pill bg-wb-green-soft px-3 py-2" id="detailModalStatus">-</span>
                </div>

                <div class="mb-3">
                    <div class="text-muted fs-xs">Jadwal</div>
                    <div class="fw-semibold text-dark" id="detailModalSchedule">-</div>
                </div>

                <div class="mb-3">
                    <div class="text-muted fs-xs mb-1">Item Alat</div>
                    <div id="detailModalItems" class="border rounded-3 p-2 bg-light"></div>
                </div>

                <div id="detailModalPenaltiesWrap" class="mb-3 d-none">
                    <div class="text-wb-orange fs-xs fw-semibold mb-1">Denda</div>
                    <div id="detailModalPenalties" class="border border-warning-subtle rounded-3 p-2 bg-warning-subtle"></div>
                </div>

                <div class="border-top pt-2">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Biaya Sewa</span>
                        <span class="fw-semibold text-dark" id="detailModalRental">Rp 0</span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Denda</span>
                        <span class="fw-semibold text-wb-orange" id="detailModalPenaltyTotal">Rp 0</span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Terverifikasi</span>
                        <span class="fw-semibold text-wb-green" id="detailModalPaid">Rp 0</span>
                    </div>
                    <div class="d-flex justify-content-between pt-2 mt-1 border-top">
                        <span class="fw-bold text-dark">Total</span>
                        <span class="fw-bold text-dark" id="detailModalGrand">Rp 0</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Blok Pengesahan Cetak --}}
<div class="d-none d-print-block pt-3">
    <div class="row">
        <div class="col-7"></div>
        <div class="col-5 text-center small">
            <div>Subang, {{ now()->translatedFormat('d F Y') }}</div>
            <div class="fw-semibold">Owner {{ $operationalInfo['nama_toko'] }}</div>
            <div class="owner-signature-space"></div>
            <div class="fw-bold text-decoration-underline">{{ Auth::user()->name }}</div>
        </div>
    </div>
</div>
@endsection
