@extends('layouts.owner')

@section('title', 'Laporan Transaksi & Stok - WB Adventure')
@section('page-title', 'Laporan Transaksi & Stok')

@section('content')
@php
    $periodDisplay = $periodMode === 'all'
        ? 'Semua Periode Transaksi'
        : \Carbon\Carbon::parse($startDate)->format('d M Y') . ' – ' . \Carbon\Carbon::parse($endDate)->format('d M Y');
@endphp

{{-- Kop Dokumen Resmi (Hanya Muncul Saat Dicetak / Save PDF) --}}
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
            <div class="fw-bold text-dark small">LAPORAN REKAPITULASI TRANSAKSI & STOK</div>
            <div class="fs-xs text-dark">Periode: <strong>{{ $periodDisplay }}</strong></div>
            <div class="fs-xs text-dark">Status: <strong>{{ $statusOptions[$statusFilter] ?? 'Semua Status' }}</strong></div>
            <div class="fs-xs text-muted">Dicetak: {{ now()->format('d/m/Y H:i') }} WIB</div>
        </div>
    </div>
</div>

{{-- Ringkasan Eksekutif Khusus Cetak (4 Kolom Berbingkai Rapi di Kertas) --}}
<div class="d-none d-print-block mb-4">
    <table class="table table-bordered table-sm mb-0 owner-print-summary-table">
        <thead>
            <tr>
                <th class="text-center">Total Booking (Non-Batal)</th>
                <th class="text-center">Pembayaran Terverifikasi</th>
                <th class="text-center">Akumulasi Denda</th>
                <th class="text-center">Total Pemasukan Bersih</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center fw-bold">Rp {{ number_format($periodBookingTotal, 0, ',', '.') }}</td>
                <td class="text-center fw-bold">Rp {{ number_format($periodVerifiedPaid, 0, ',', '.') }}</td>
                <td class="text-center fw-bold">Rp {{ number_format($periodPenaltyTotal, 0, ',', '.') }}</td>
                <td class="text-center fw-bold">Rp {{ number_format($periodNetIncome, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>
</div>

{{-- Panel Kontrol Filter, Pintasan Periode, & Ekspor (Screen Only) --}}
<div class="card-clean p-3 p-xl-4 mb-3 no-print">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-3 border-bottom">
        <div class="d-flex flex-wrap align-items-center gap-1">
            <span class="fs-xs text-muted fw-semibold me-1">Periode Cepat:</span>
            <button type="button" class="owner-preset-btn {{ $periodMode === 'range' && $startDate === now()->startOfMonth()->toDateString() && $endDate === now()->toDateString() ? 'active' : '' }}" data-report-preset="month" data-start="{{ now()->startOfMonth()->toDateString() }}" data-end="{{ now()->toDateString() }}">
                Bulan Ini
            </button>
            <button type="button" class="owner-preset-btn {{ $periodMode === 'range' && $startDate === now()->subDays(6)->toDateString() && $endDate === now()->toDateString() ? 'active' : '' }}" data-report-preset="7d" data-start="{{ now()->subDays(6)->toDateString() }}" data-end="{{ now()->toDateString() }}">
                7 Hari
            </button>
            <button type="button" class="owner-preset-btn {{ $periodMode === 'range' && $startDate === now()->subDays(29)->toDateString() && $endDate === now()->toDateString() ? 'active' : '' }}" data-report-preset="30d" data-start="{{ now()->subDays(29)->toDateString() }}" data-end="{{ now()->toDateString() }}">
                30 Hari
            </button>
            <button type="button" class="owner-preset-btn {{ $periodMode === 'all' ? 'active' : '' }}" data-report-preset="all" data-start="{{ $startDate }}" data-end="{{ $endDate }}">
                Semua Data
            </button>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('owner.report.export-csv', ['period' => $periodMode, 'start_date' => $startDate, 'end_date' => $endDate, 'status' => $statusFilter]) }}" class="btn btn-outline-wb btn-sm rounded-pill px-3 fw-semibold">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export CSV
            </a>
            <button type="button" data-owner-print class="btn btn-wb btn-sm rounded-pill px-3 fw-semibold">
                <i class="bi bi-printer me-1"></i> Cetak Laporan
            </button>
        </div>
    </div>

    <form id="ownerReportFilterForm" method="GET" action="{{ route('owner.report') }}" class="row g-2 align-items-end">
        <input type="hidden" id="period_mode" name="period" value="{{ $periodMode }}">

        <div class="col-12 col-sm-6 col-lg-3">
            <label for="start_date" class="form-label fs-xs fw-semibold text-muted mb-1">Dari Tanggal</label>
            <input type="date" id="start_date" name="start_date" value="{{ $startDate }}" class="form-control form-control-sm">
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
            <label for="end_date" class="form-label fs-xs fw-semibold text-muted mb-1">Sampai Tanggal</label>
            <input type="date" id="end_date" name="end_date" value="{{ $endDate }}" class="form-control form-control-sm">
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
            <label for="status" class="form-label fs-xs fw-semibold text-muted mb-1">Status Transaksi</label>
            <select id="status" name="status" class="form-select form-select-sm">
                @foreach ($statusOptions as $val => $label)
                    <option value="{{ $val }}" {{ $statusFilter === $val ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-12 col-sm-6 col-lg-3 d-flex gap-2">
            <button type="submit" class="btn btn-wb btn-sm flex-grow-1 fw-semibold">
                <i class="bi bi-funnel me-1"></i> Terapkan Filter
            </button>
            <a href="{{ route('owner.report') }}" class="btn btn-outline-secondary btn-sm" title="Reset Filter">
                <i class="bi bi-arrow-counterclockwise"></i>
            </a>
        </div>
    </form>
</div>

{{-- 4 Kartu Ringkasan Keuangan Periode (Screen Only) --}}
<div class="row g-3 mb-3 no-print">
    <div class="col-6 col-xl-3">
        <div class="card-clean p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="fs-xs text-muted fw-medium">Omzet Booking (Non-Batal)</span>
                <span class="owner-mini-icon bg-light text-dark"><i class="bi bi-receipt"></i></span>
            </div>
            <div class="fs-5 fw-bold text-dark">Rp {{ number_format($periodBookingTotal, 0, ',', '.') }}</div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card-clean p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="fs-xs text-muted fw-medium">Pembayaran Terverifikasi</span>
                <span class="owner-mini-icon bg-wb-green-soft"><i class="bi bi-check2-circle"></i></span>
            </div>
            <div class="fs-5 fw-bold text-wb-green">Rp {{ number_format($periodVerifiedPaid, 0, ',', '.') }}</div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card-clean p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="fs-xs text-muted fw-medium">Total Denda Periode</span>
                <span class="owner-mini-icon bg-wb-orange-soft"><i class="bi bi-exclamation-circle"></i></span>
            </div>
            <div class="fs-5 fw-bold text-wb-orange">Rp {{ number_format($periodPenaltyTotal, 0, ',', '.') }}</div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="owner-hero-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="fs-xs owner-hero-label">Total Pemasukan Bersih</span>
                <span class="owner-mini-icon owner-hero-badge"><i class="bi bi-wallet2"></i></span>
            </div>
            <div class="fs-5 fw-bold text-white">Rp {{ number_format($periodNetIncome, 0, ',', '.') }}</div>
        </div>
    </div>
</div>

{{-- Navigasi Tampilan & Pencarian Cepat (Screen Only) --}}
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
    <div class="owner-pill-switch" role="group" aria-label="Tampilan Bagian Laporan">
        <button type="button" class="owner-switch-btn active" data-report-tab="all">Semua Bagian</button>
        <button type="button" class="owner-switch-btn" data-report-tab="transactions">Transaksi ({{ $bookings->count() }})</button>
        <button type="button" class="owner-switch-btn" data-report-tab="stock">Stok Alat ({{ $stockRows->count() }})</button>
    </div>

    <div class="owner-search-box">
        <div class="input-group input-group-sm">
            <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
            <input type="search" id="ownerReportSearch" class="form-control border-start-0" placeholder="Cari kode, pelanggan, atau alat...">
        </div>
    </div>
</div>

{{-- Bagian 1: Tabel Rincian Transaksi Penyewaan --}}
<div id="sectionReportTransactions" class="card-clean p-3 p-xl-4 mb-4 owner-report-section">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h6 class="fw-bold text-dark mb-0">A. Rincian Transaksi Penyewaan</h6>
            <small class="text-muted">Periode: {{ $periodDisplay }}</small>
        </div>
        <span class="badge rounded-pill bg-wb-green-soft px-3 py-2">{{ $bookings->count() }} Transaksi</span>
    </div>

    <div class="table-responsive">
        <table id="ownerTransactionTable" class="table owner-table align-middle mb-0">
            <thead>
                <tr>
                    <th class="col-no text-center">No</th>
                    <th>Kode & Pelanggan</th>
                    <th>Jadwal Sewa</th>
                    <th>Perlengkapan</th>
                    <th class="text-end">Biaya Sewa</th>
                    <th class="text-end">Bayar Valid</th>
                    <th class="text-end">Denda</th>
                    <th class="text-end">Total Akhir</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody class="small">
                @forelse ($bookings as $idx => $booking)
                    <tr data-report-row data-search="{{ $booking->search_index }}">
                        <td class="text-center text-muted">{{ $idx + 1 }}</td>
                        <td>
                            <div class="fw-bold text-dark">{{ $booking->code }}</div>
                            <div class="text-dark">{{ $booking->user->name ?? '-' }}</div>
                            <div class="text-muted fs-xs">{{ $booking->user->no_hp ?? '-' }}</div>
                        </td>
                        <td>
                            <div class="text-dark">{{ optional($booking->start_date)->format('d M Y') }}</div>
                            <div class="text-muted fs-xs">s/d {{ optional($booking->end_date)->format('d M Y') }} ({{ $booking->total_days }} hr)</div>
                        </td>
                        <td>
                            @if ($booking->items->isEmpty())
                                <span class="text-muted">-</span>
                            @else
                                @foreach ($booking->items as $item)
                                    <div class="text-dark">
                                        {{ $item->equipment->name ?? 'Alat #' . $item->equipment_id }}
                                        <span class="text-muted fw-semibold">×{{ $item->qty }}</span>
                                    </div>
                                @endforeach
                            @endif
                        </td>
                        <td class="text-end text-dark">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</td>
                        <td class="text-end text-wb-green fw-semibold">Rp {{ number_format($booking->valid_paid, 0, ',', '.') }}</td>
                        <td class="text-end {{ $booking->penalty_sum > 0 ? 'text-wb-orange fw-semibold' : 'text-muted' }}">
                            Rp {{ number_format($booking->penalty_sum, 0, ',', '.') }}
                        </td>
                        <td class="text-end fw-bold text-dark">Rp {{ number_format($booking->grand_total, 0, ',', '.') }}</td>
                        <td>
                            <span class="badge rounded-pill {{ $booking->status_meta['badge'] }} fs-xs">
                                {{ $booking->status_meta['label'] }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center text-muted py-4">
                            Tidak ada data transaksi untuk filter tanggal atau status yang dipilih.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if ($bookings->isNotEmpty())
                <tfoot class="small">
                    <tr>
                        <td colspan="4" class="text-end text-uppercase fs-xs text-muted">Total Keseluruhan ({{ $bookings->count() }} Transaksi)</td>
                        <td class="text-end text-dark">Rp {{ number_format($periodDisplayedRental, 0, ',', '.') }}</td>
                        <td class="text-end text-wb-green">Rp {{ number_format($periodVerifiedPaid, 0, ',', '.') }}</td>
                        <td class="text-end text-wb-orange">Rp {{ number_format($periodPenaltyTotal, 0, ',', '.') }}</td>
                        <td class="text-end text-dark">Rp {{ number_format($periodGrandTotal, 0, ',', '.') }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>

{{-- Bagian 2: Tabel Ringkasan Stok Inventaris --}}
<div id="sectionReportStock" class="card-clean p-3 p-xl-4 mb-4 owner-report-section">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h6 class="fw-bold text-dark mb-0">B. Ringkasan Kesiapan Stok Inventaris</h6>
            <small class="text-muted">Posisi stok aset fisik per {{ now()->format('d M Y') }}</small>
        </div>
        <span class="badge rounded-pill bg-wb-green-soft px-3 py-2">{{ $stockRows->count() }} Jenis Alat</span>
    </div>

    <div class="table-responsive">
        <table id="ownerStockTable" class="table owner-table align-middle mb-0">
            <thead>
                <tr>
                    <th class="col-no text-center">No</th>
                    <th>Nama Peralatan</th>
                    <th>Kategori</th>
                    <th class="text-end">Tarif / Hari</th>
                    <th class="text-center">Total Aset</th>
                    <th class="text-center">Disewa</th>
                    <th class="text-center">Tersedia</th>
                    <th class="text-center">Kesiapan</th>
                </tr>
            </thead>
            <tbody class="small">
                @forelse ($stockRows as $idx => $row)
                    <tr data-stock-row data-search="{{ mb_strtolower($row['name'] . ' ' . $row['category_name']) }}">
                        <td class="text-center text-muted">{{ $idx + 1 }}</td>
                        <td class="fw-semibold text-dark">{{ $row['name'] }}</td>
                        <td class="text-muted">{{ $row['category_name'] }}</td>
                        <td class="text-end text-dark">Rp {{ number_format($row['price_per_day'], 0, ',', '.') }}</td>
                        <td class="text-center fw-semibold text-dark">{{ $row['stock_total'] }}</td>
                        <td class="text-center text-wb-orange fw-semibold">{{ $row['booked_qty'] }}</td>
                        <td class="text-center text-wb-green fw-bold">{{ $row['available_qty'] }}</td>
                        <td class="text-center">
                            @if (! $row['is_active'])
                                <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis fs-xs">Nonaktif</span>
                            @elseif ($row['available_qty'] === 0)
                                <span class="badge rounded-pill bg-danger-subtle text-danger-emphasis fs-xs">Habis</span>
                            @elseif ($row['available_qty'] <= 1)
                                <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis fs-xs">Menipis</span>
                            @else
                                <span class="badge rounded-pill bg-success-subtle text-success-emphasis fs-xs">Siap ({{ $row['ready_percent'] }}%)</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Belum ada data peralatan terdaftar.</td>
                    </tr>
                @endforelse
            </tbody>
            @if ($stockRows->isNotEmpty())
                <tfoot class="small">
                    <tr>
                        <td colspan="4" class="text-end text-uppercase fs-xs text-muted">Total Keseluruhan Unit Inventaris</td>
                        <td class="text-center text-dark">{{ $stockTotalAssets }}</td>
                        <td class="text-center text-wb-orange">{{ $stockTotalBooked }}</td>
                        <td class="text-center text-wb-green">{{ $stockTotalAvailable }}</td>
                        <td class="text-center text-dark">
                            {{ $stockTotalAssets > 0 ? round(($stockTotalAvailable / $stockTotalAssets) * 100) : 0 }}%
                        </td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>

{{-- Blok Pengesahan Tanda Tangan (Hanya Muncul Saat Dicetak / Save PDF) --}}
<div class="d-none d-print-block pt-3">
    <div class="row">
        <div class="col-7">
            <div class="fs-xs text-muted">
                Catatan: Dokumen ini dihasilkan secara otomatis oleh Sistem Informasi Penyewaan {{ $operationalInfo['nama_toko'] }}.
            </div>
        </div>
        <div class="col-5 text-center small">
            <div>Subang, {{ now()->translatedFormat('d F Y') }}</div>
            <div class="fw-semibold">Mengetahui, Owner WB Adventure</div>
            <div class="owner-signature-space"></div>
            <div class="fw-bold text-decoration-underline">{{ Auth::user()->name }}</div>
        </div>
    </div>
</div>
@endsection