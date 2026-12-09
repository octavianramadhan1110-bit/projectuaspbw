@extends('layouts.owner')

@section('title', 'Dashboard Owner - WB Adventure')
@section('page-title', 'Dashboard Eksekutif')

@section('content')
{{-- Baris Header Minimalis --}}
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h5 class="fw-bold text-dark mb-0">Performa Penyewaan & Inventaris</h5>
        <small class="text-muted">Ringkasan pendapatan terverifikasi, tren transaksi, dan kesiapan stok real-time</small>
    </div>

    <div class="d-flex align-items-center gap-2">
        <span class="owner-period-pill d-none d-md-inline-flex align-items-center gap-2">
            <i class="bi bi-calendar-range text-wb-green"></i>
            <span>{{ now()->startOfMonth()->format('d M Y') }} – {{ now()->format('d M Y') }}</span>
        </span>
        <a href="{{ route('owner.report') }}" class="btn btn-wb btn-sm rounded-pill px-3 py-2 fw-semibold">
            <i class="bi bi-file-earmark-bar-graph me-1"></i> Buka Laporan
        </a>
    </div>
</div>

{{-- Baris 1: 4 Kartu KPI Ringkas dengan Sparkline --}}
<div class="row g-3 mb-3">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="owner-hero-card p-3 h-100 d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="owner-hero-icon">
                    <i class="bi bi-wallet2"></i>
                </span>
                <span class="badge rounded-pill owner-hero-badge">Terverifikasi</span>
            </div>

            <div class="my-1">
                <div class="owner-hero-label">Total Pendapatan</div>
                <div class="fs-4 fw-bold text-white lh-sm">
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
                        <span>vs bln lalu</span>
                    @else
                        <span>Booking: Rp {{ number_format($grossBookingValue, 0, ',', '.') }}</span>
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
                <div class="text-muted fs-xs fw-medium">Total Transaksi Aktif</div>
                <div class="fs-4 fw-bold text-dark lh-sm">{{ number_format($totalTransactions, 0, ',', '.') }}</div>
            </div>

            <div class="d-flex align-items-end justify-content-between gap-2 pt-1">
                <div class="fs-xs text-muted">
                    @if (! is_null($ordersGrowthPct))
                        <span class="{{ $ordersGrowthPct >= 0 ? 'text-success' : 'text-danger' }} fw-semibold">
                            <i class="bi {{ $ordersGrowthPct >= 0 ? 'bi-arrow-up-right' : 'bi-arrow-down-right' }}"></i>
                            {{ abs($ordersGrowthPct) }}%
                        </span>
                        <span>vs bln lalu</span>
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
                <span class="fs-xs text-muted">+{{ $thisMonthCustomers }} bln ini</span>
            </div>

            <div class="my-1">
                <div class="text-muted fs-xs fw-medium">Pelanggan Terdaftar</div>
                <div class="fs-4 fw-bold text-dark lh-sm">{{ number_format($totalCustomers, 0, ',', '.') }}</div>
            </div>

            <div class="d-flex align-items-end justify-content-between gap-2 pt-1">
                <div class="fs-xs text-muted">
                    @if (! is_null($customersGrowthPct))
                        <span class="{{ $customersGrowthPct >= 0 ? 'text-success' : 'text-danger' }} fw-semibold">
                            <i class="bi {{ $customersGrowthPct >= 0 ? 'bi-arrow-up-right' : 'bi-arrow-down-right' }}"></i>
                            {{ abs($customersGrowthPct) }}%
                        </span>
                        <span>pertumbuhan</span>
                    @else
                        <span>Akun menyewa</span>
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
                <span class="owner-kpi-icon bg-primary-subtle text-primary">
                    <i class="bi bi-backpack2"></i>
                </span>
                <span class="fs-xs text-muted">{{ $availableUnitsToday }}/{{ $totalStockUnits }} unit</span>
            </div>

            <div class="my-1">
                <div class="text-muted fs-xs fw-medium">Kesiapan Stok Alat</div>
                <div class="fs-4 fw-bold text-dark lh-sm">{{ $readinessPercent }}%</div>
            </div>

            <div class="d-flex align-items-end justify-content-between gap-2 pt-1">
                <div class="fs-xs text-muted">
                    @if ($lowStockCount > 0)
                        <span class="text-wb-orange fw-semibold">{{ $lowStockCount }} alat</span> menipis
                    @else
                        <span class="text-success fw-semibold">{{ $bookedUnitsToday }} unit</span> disewa hari ini
                    @endif
                </div>
                <div class="owner-sparkline-box">
                    <canvas data-sparkline='@json($sparklines["stock"])' data-sparkline-color="#1B4332"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Baris 2: Grafik Tren Pertumbuhan (8 Kolom) & Donut Kategori Minimalis (4 Kolom) --}}
<div class="row g-3 mb-3">
    <div class="col-12 col-lg-8">
        <div class="card-clean p-3 p-xl-4 h-100">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h6 class="fw-bold text-dark mb-0">Ringkasan Pertumbuhan</h6>
                    <small class="text-muted">Pergerakan pendapatan dan frekuensi transaksi</small>
                </div>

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
                <div>
                    <h6 class="fw-bold text-dark mb-0">Sewa per Kategori</h6>
                    <small class="text-muted">Distribusi unit peralatan</small>
                </div>
                <span class="badge rounded-pill bg-wb-green-soft px-2 py-1">Kategori</span>
            </div>

            <div class="my-auto py-2">
                <div class="owner-donut-wrap position-relative mx-auto mb-3">
                    <canvas id="ownerCategoryChart" data-category-series='@json($categoryChart)'></canvas>
                    <div class="owner-donut-center text-center">
                        <div class="fs-5 fw-bold text-dark lh-1">{{ $categoryChart['totalUnits'] }}</div>
                        <small class="text-muted fs-xs">Total Unit</small>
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
                                <span class="text-muted fs-xs">{{ $cat['units'] }} unit</span>
                                <span class="small fw-bold text-dark owner-cat-pct">{{ $cat['percent'] }}%</span>
                            </div>
                        </div>
                    @empty
                        <div class="small text-muted text-center py-2">Belum ada data kategori.</div>
                    @endforelse
                </div>
            </div>

            <div class="pt-2 mt-2 border-top d-flex justify-content-between align-items-center fs-xs text-muted">
                <span>Denda terkumpul</span>
                <strong class="text-wb-orange">Rp {{ number_format($totalPenaltyRevenue, 0, ',', '.') }}</strong>
            </div>
        </div>
    </div>
</div>

{{-- Baris 3: Alat Terlaris (7 Kolom) & Transaksi Terbaru (5 Kolom) --}}
<div class="row g-3">
    <div class="col-12 col-lg-7">
        <div class="card-clean p-3 p-xl-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h6 class="fw-bold text-dark mb-0">Alat Paling Sering Disewa</h6>
                    <small class="text-muted">Peringkat perlengkapan dengan volume unit tertinggi</small>
                </div>
                <a href="{{ route('owner.report') }}" class="btn btn-sm btn-outline-wb rounded-pill px-3">
                    Lihat Semua <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>

            <div class="table-responsive">
                <table class="table owner-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Peralatan</th>
                            <th class="text-center">Disewa</th>
                            <th class="text-end">Pendapatan</th>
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
                                            <span class="owner-eq-thumb-placeholder bg-wb-green-soft">
                                                <i class="bi bi-backpack2"></i>
                                            </span>
                                        @endif
                                        <div>
                                            <div class="fw-semibold text-dark">{{ $item->name }}</div>
                                            <div class="text-muted fs-xs">{{ $item->category_name }} · {{ $item->total_bookings }}x booking</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center fw-semibold text-dark">{{ $item->total_units_rented }} unit</td>
                                <td class="text-end fw-semibold text-dark">Rp {{ number_format($item->total_revenue, 0, ',', '.') }}</td>
                                <td class="text-end">
                                    <span class="badge rounded-pill bg-wb-green-soft fw-semibold">
                                        {{ $item->share_pct }}%
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">Belum ada data penyewaan alat.</td>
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
                <div>
                    <h6 class="fw-bold text-dark mb-0">Transaksi Terbaru</h6>
                    <small class="text-muted">5 pesanan terakhir masuk</small>
                </div>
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
                    <div class="text-center text-muted py-4 small">Belum ada transaksi tercatat.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection