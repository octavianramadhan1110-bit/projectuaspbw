@extends('layouts.owner')

@section('title', 'Dashboard Owner - WB Adventure')
@section('page-title', 'Ringkasan Bisnis')

@section('content')
{{-- Baris Aksi Cepat --}}
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <span class="owner-period-pill d-inline-flex align-items-center gap-2">
        <i class="bi bi-calendar-range text-wb-orange"></i>
        <span>{{ now()->startOfMonth()->format('d M') }} – {{ now()->format('d M Y') }}</span>
    </span>

    <a href="{{ route('owner.report') }}" class="btn btn-wb btn-sm rounded-pill px-3 py-2 fw-semibold">
        <i class="bi bi-file-earmark-bar-graph me-1"></i> Lihat Laporan
    </a>
</div>

{{-- Baris 1: 4 Kartu KPI Ringkas --}}
<div class="row g-3 mb-3">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="owner-hero-card p-3 h-100 d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="owner-hero-icon">
                    <i class="bi bi-wallet2"></i>
                </span>
                <span class="badge rounded-pill owner-hero-badge">Valid</span>
            </div>

            <div class="my-1">
                <div class="owner-hero-label">Pendapatan Masuk</div>
                <div class="owner-kpi-value text-white">
                    Rp {{ number_format($totalVerifiedRevenue, 0, ',', '.') }}
                </div>
            </div>

            <div class="d-flex align-items-end justify-content-between gap-2 pt-1">
                <div class="fs-xs owner-hero-sub">
                    @if (! is_null($revenueGrowthPct))
                        <span class="{{ $revenueGrowthPct >= 0 ? 'text-wb-orange-light' : 'text-danger-subtle' }} fw-semibold">
                            <i class="bi {{ $revenueGrowthPct >= 0 ? 'bi-arrow-up-right' : 'bi-arrow-down-right' }}"></i>
                            {{ abs($revenueGrowthPct) }}%
                        </span>
                        <span>bln lalu</span>
                    @else
                        <span>Booking Rp {{ number_format($grossBookingValue, 0, ',', '.') }}</span>
                    @endif
                </div>
                <div class="owner-sparkline-box">
                    <canvas data-sparkline='@json($sparklines["revenue"])' data-sparkline-color="#F26522"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card-clean owner-stat-card p-3 h-100 d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="owner-kpi-icon bg-wb-green-soft">
                    <i class="bi bi-bag-check"></i>
                </span>
                <span class="fs-xs text-muted">{{ $completedTransactions }} selesai</span>
            </div>

            <div class="my-1">
                <div class="text-muted fs-xs fw-medium">Total Transaksi</div>
                <div class="owner-kpi-value text-dark">{{ number_format($totalTransactions, 0, ',', '.') }}</div>
            </div>

            <div class="d-flex align-items-end justify-content-between gap-2 pt-1">
                <div class="fs-xs text-muted">
                    @if (! is_null($ordersGrowthPct))
                        <span class="{{ $ordersGrowthPct >= 0 ? 'text-success' : 'text-danger' }} fw-semibold">
                            <i class="bi {{ $ordersGrowthPct >= 0 ? 'bi-arrow-up-right' : 'bi-arrow-down-right' }}"></i>
                            {{ abs($ordersGrowthPct) }}%
                        </span>
                        <span>bln lalu</span>
                    @else
                        <span>{{ $activeTransactions }} berjalan</span>
                    @endif
                </div>
                <div class="owner-sparkline-box">
                    <canvas data-sparkline='@json($sparklines["orders"])' data-sparkline-color="#1B4332"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card-clean owner-stat-card p-3 h-100 d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="owner-kpi-icon bg-wb-orange-soft">
                    <i class="bi bi-people"></i>
                </span>
                <span class="fs-xs text-wb-orange fw-semibold">+{{ $thisMonthCustomers }} baru</span>
            </div>

            <div class="my-1">
                <div class="text-muted fs-xs fw-medium">Pelanggan</div>
                <div class="owner-kpi-value text-dark">{{ number_format($totalCustomers, 0, ',', '.') }}</div>
            </div>

            <div class="d-flex align-items-end justify-content-between gap-2 pt-1">
                <div class="fs-xs text-muted">
                    @if (! is_null($customersGrowthPct))
                        <span class="{{ $customersGrowthPct >= 0 ? 'text-wb-orange' : 'text-danger' }} fw-semibold">
                            <i class="bi {{ $customersGrowthPct >= 0 ? 'bi-arrow-up-right' : 'bi-arrow-down-right' }}"></i>
                            {{ abs($customersGrowthPct) }}%
                        </span>
                        <span>bln lalu</span>
                    @else
                        <span>Akun terdaftar</span>
                    @endif
                </div>
                <div class="owner-sparkline-box">
                    <canvas data-sparkline='@json($sparklines["customers"])' data-sparkline-color="#F26522"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card-clean owner-stat-card p-3 h-100 d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="owner-kpi-icon bg-wb-orange-soft">
                    <i class="bi bi-backpack2"></i>
                </span>
                <span class="fs-xs text-muted">{{ $availableUnitsToday }}/{{ $totalStockUnits }} unit</span>
            </div>

            <div class="my-1">
                <div class="text-muted fs-xs fw-medium">Stok Siap Pakai</div>
                <div class="owner-kpi-value text-dark">{{ $readinessPercent }}%</div>
            </div>

            <div class="d-flex align-items-end justify-content-between gap-2 pt-1">
                <div class="fs-xs text-muted">
                    @if ($lowStockCount > 0)
                        <span class="text-wb-orange fw-semibold">{{ $lowStockCount }} alat menipis</span>
                    @else
                        <span>{{ $bookedUnitsToday }} unit disewa</span>
                    @endif
                </div>
                <div class="owner-sparkline-box">
                    <canvas data-sparkline='@json($sparklines["stock"])' data-sparkline-color="#1B4332"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Baris 2: Grafik Tren (8 Kolom) & Kategori (4 Kolom) --}}
<div class="row g-3 mb-3">
    <div class="col-12 col-lg-8">
        <div class="card-clean p-3 p-xl-4 h-100">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h6 class="fw-bold text-dark mb-0">Grafik Penyewaan</h6>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    <div class="owner-pill-switch" role="group" aria-label="Pilih Metrik Grafik">
                        <button type="button" class="owner-switch-btn active" data-chart-metric="revenue">Pendapatan</button>
                        <button type="button" class="owner-switch-btn" data-chart-metric="orders">Transaksi</button>
                    </div>

                    <select id="ownerChartRange" class="form-select form-select-sm owner-range-select" aria-label="Rentang Waktu Grafik">
                        <option value="7d" selected>7 Hari</option>
                        <option value="30d">30 Hari</option>
                        <option value="12m">12 Bulan</option>
                    </select>
                </div>
            </div>

            <div class="owner-main-chart-wrap">
                <canvas id="ownerOverviewChart" data-chart-series='@json($chartSeries)'></canvas>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card-clean p-3 p-xl-4 h-100 d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="fw-bold text-dark mb-0">Kategori Alat</h6>
                <span class="badge rounded-pill bg-wb-orange-soft px-2 py-1 fw-semibold">Unit</span>
            </div>

            <div class="my-auto py-2">
                <div class="owner-donut-wrap position-relative mx-auto mb-3">
                    <canvas id="ownerCategoryChart" data-category-series='@json($categoryChart)'></canvas>
                    <div class="owner-donut-center text-center">
                        <div class="fs-5 fw-bold text-dark lh-1">{{ $categoryChart['totalUnits'] }}</div>
                        <small class="text-muted fs-xs mt-1">Total</small>
                    </div>
                </div>

                <div class="owner-category-list">
                    @forelse ($categoryChart['items'] as $cat)
                        <div class="owner-category-row d-flex align-items-center justify-content-between gap-2">
                            <div class="d-flex align-items-center gap-2 min-w-0">
                                <span class="owner-legend-dot owner-dot-{{ $cat['dot_index'] }}"></span>
                                <span class="small text-dark text-truncate">{{ $cat['name'] }}</span>
                            </div>
                            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                <span class="text-muted fs-xs">{{ $cat['units'] }}</span>
                                <span class="small fw-bold text-dark owner-cat-pct">{{ $cat['percent'] }}%</span>
                            </div>
                        </div>
                    @empty
                        <div class="small text-muted text-center py-2">Belum ada data.</div>
                    @endforelse
                </div>
            </div>

            <div class="pt-2 mt-2 border-top d-flex justify-content-between align-items-center fs-xs text-muted">
                <span>Total denda</span>
                <strong class="text-wb-orange">Rp {{ number_format($totalPenaltyRevenue, 0, ',', '.') }}</strong>
            </div>
        </div>
    </div>
</div>

{{-- Baris 3: Alat Terlaris (7 Kolom) & Pesanan Terbaru (5 Kolom) --}}
<div class="row g-3">
    <div class="col-12 col-lg-7">
        <div class="card-clean p-3 p-xl-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold text-dark mb-0">Alat Terlaris</h6>
                <a href="{{ route('owner.report') }}" class="btn btn-sm btn-outline-wb rounded-pill px-3">
                    Semua <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>

            <div class="table-responsive">
                <table class="table owner-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Alat</th>
                            <th class="text-center">Disewa</th>
                            <th class="text-end">Omzet</th>
                            <th class="text-end">Porsi</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        @forelse ($topEquipments as $item)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        @if ($item->photo_url)
                                            <img src="{{ $item->photo_url }}" alt="{{ $item->name }}" class="owner-eq-thumb">
                                        @else
                                            <span class="owner-eq-thumb-placeholder bg-wb-orange-soft">
                                                <i class="bi bi-backpack2"></i>
                                            </span>
                                        @endif
                                        <div>
                                            <div class="fw-semibold text-dark">{{ $item->name }}</div>
                                            <div class="text-muted fs-xs">{{ $item->category_name }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center fw-semibold text-dark">{{ $item->total_units_rented }} unit</td>
                                <td class="text-end fw-semibold text-dark">Rp {{ number_format($item->total_revenue, 0, ',', '.') }}</td>
                                <td class="text-end">
                                    <span class="badge rounded-pill bg-wb-orange-soft fw-semibold">
                                        {{ $item->share_pct }}%
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">Belum ada data penyewaan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="card-clean p-3 p-xl-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold text-dark mb-0">Pesanan Terbaru</h6>
                <a href="{{ route('owner.report') }}" class="btn btn-sm btn-outline-wb rounded-pill px-3">
                    Detail <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>

            <div class="list-group list-group-flush">
                @forelse ($recentBookings as $booking)
                    <div class="list-group-item px-0 py-2 d-flex align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <span class="owner-avatar-circle">{{ $booking->initials }}</span>
                            <div class="text-truncate">
                                <div class="fw-semibold text-dark small text-truncate">{{ $booking->customer_name }}</div>
                                <div class="text-muted fs-xs">{{ $booking->code }} · {{ $booking->total_days }} hr</div>
                            </div>
                        </div>

                        <div class="text-end flex-shrink-0">
                            <div class="fw-bold text-dark small">Rp {{ number_format($booking->grand_total, 0, ',', '.') }}</div>
                            <span class="badge rounded-pill {{ $booking->status_meta['badge'] }} fs-xs">
                                {{ $booking->status_meta['label'] }}
                            </span>
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted py-4 small">Belum ada pesanan.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection