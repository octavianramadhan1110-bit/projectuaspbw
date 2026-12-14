@extends('layouts.owner')

@section('title', 'Dashboard Bisnis Owner - WB Adventure')
@section('page-title', 'Dashboard Bisnis')

@section('content')
{{-- Filter Periode Global (Harian per Bulan, Bulanan per Tahun, Tahunan Lintas Tahun) --}}
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="owner-range-tabs" role="group" aria-label="Pilih Mode Analisis">
            <a href="{{ route('owner.dashboard', ['mode' => 'daily', 'month' => $selectedMonth, 'year' => $selectedYear]) }}"
               class="owner-range-tab {{ $mode === 'daily' ? 'active' : '' }}">Harian</a>
            <a href="{{ route('owner.dashboard', ['mode' => 'monthly', 'year' => $selectedYear]) }}"
               class="owner-range-tab {{ $mode === 'monthly' ? 'active' : '' }}">Bulanan</a>
            <a href="{{ route('owner.dashboard', ['mode' => 'yearly', 'year_from' => $yearFrom, 'year_to' => $yearTo]) }}"
               class="owner-range-tab {{ $mode === 'yearly' ? 'active' : '' }}">Tahunan</a>
        </div>

        <form id="ownerDashboardFilterForm"
              method="GET"
              action="{{ route('owner.dashboard') }}"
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
            @else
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
            @endif
        </form>
    </div>

    <a href="{{ route('owner.report', ['mode' => $mode, 'month' => $selectedMonth, 'year' => $selectedYear, 'year_from' => $yearFrom, 'year_to' => $yearTo]) }}"
       class="btn btn-wb btn-sm rounded-pill px-3 py-2 fw-semibold">
        <i class="bi bi-file-earmark-bar-graph me-1"></i> Laporan &amp; Ekspor
    </a>
</div>

{{-- Baris 1: 4 Kartu KPI Minimalis --}}
<div class="row g-3 mb-4">
    {{-- KPI 1: Omzet Masuk --}}
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card-clean owner-stat-card p-3 p-xl-4 h-100 d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <span class="owner-kpi-label">Omzet Masuk</span>
                <span class="owner-kpi-icon bg-wb-green-soft">
                    <i class="bi bi-cash-stack"></i>
                </span>
            </div>

            <div class="owner-kpi-value text-dark mb-2">
                Rp {{ number_format($periodCashRevenue, 0, ',', '.') }}
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 pt-2 border-top fs-xs">
                <span class="text-muted">
                    Sewa Rp {{ number_format($periodRentalCash, 0, ',', '.') }}
                    @if ($periodPenaltyCash > 0)
                        &middot; Denda Rp {{ number_format($periodPenaltyCash, 0, ',', '.') }}
                    @endif
                </span>
                @if (! is_null($revenueGrowthPct) && $prevPeriodLabel)
                    <span class="fw-semibold {{ $revenueGrowthPct >= 0 ? 'text-success' : 'text-danger' }}"
                          title="Dibanding {{ $prevPeriodLabel }}">
                        <i class="bi {{ $revenueGrowthPct >= 0 ? 'bi-arrow-up-right' : 'bi-arrow-down-right' }}"></i>
                        {{ abs($revenueGrowthPct) }}%
                    </span>
                @endif
            </div>
        </div>
    </div>

    {{-- KPI 2: Piutang / Belum Lunas --}}
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card-clean owner-stat-card p-3 p-xl-4 h-100 d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <span class="owner-kpi-label">Piutang / Belum Lunas</span>
                <span class="owner-kpi-icon {{ $unpaidReceivable > 0 ? 'bg-wb-orange-soft' : 'bg-wb-green-soft' }}">
                    <i class="bi bi-hourglass-split"></i>
                </span>
            </div>

            <div class="owner-kpi-value {{ $unpaidReceivable > 0 ? 'text-wb-orange' : 'text-dark' }} mb-2">
                Rp {{ number_format($unpaidReceivable, 0, ',', '.') }}
            </div>

            <div class="d-flex justify-content-between align-items-center gap-1 pt-2 border-top fs-xs">
                @if ($unpaidBookingCount > 0)
                    <span class="text-muted">{{ $unpaidBookingCount }} booking belum lunas</span>
                    <span class="text-wb-orange fw-semibold">Menunggu</span>
                @else
                    <span class="text-success fw-semibold"><i class="bi bi-check-circle me-1"></i>Semua lunas</span>
                    <span class="text-muted">Aman</span>
                @endif
            </div>
        </div>
    </div>

    {{-- KPI 3: Total Transaksi & AOV --}}
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card-clean owner-stat-card p-3 p-xl-4 h-100 d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <span class="owner-kpi-label">Total Transaksi</span>
                <span class="owner-kpi-icon owner-icon-slate">
                    <i class="bi bi-receipt"></i>
                </span>
            </div>

            <div class="d-flex align-items-baseline gap-2 mb-2">
                <span class="owner-kpi-value text-dark">{{ number_format($validOrderCount, 0, ',', '.') }}</span>
                <span class="fs-xs text-muted">transaksi</span>
                @if ($cancelledOrderCount > 0)
                    <span class="badge rounded-pill {{ $cancelRatePct >= 25 ? 'bg-danger-subtle text-danger-emphasis' : 'bg-light text-muted border' }} ms-auto fs-xs">
                        Batal {{ $cancelRatePct }}%
                    </span>
                @endif
            </div>

            <div class="d-flex justify-content-between align-items-center gap-1 pt-2 border-top fs-xs">
                <span class="text-muted">Rata-rata / transaksi</span>
                <strong class="text-dark">Rp {{ number_format($averageOrderValue, 0, ',', '.') }}</strong>
            </div>
        </div>
    </div>

    {{-- KPI 4: Penyewa Aktif & Retensi --}}
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card-clean owner-stat-card p-3 p-xl-4 h-100 d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <span class="owner-kpi-label">Penyewa Aktif &amp; Retensi</span>
                <span class="owner-kpi-icon owner-icon-slate">
                    <i class="bi bi-people"></i>
                </span>
            </div>

            <div class="d-flex align-items-baseline gap-2 mb-2">
                <span class="owner-kpi-value text-dark">{{ number_format($activeRentersCount, 0, ',', '.') }}</span>
                <span class="fs-xs text-muted">penyewa</span>
                <span class="badge rounded-pill bg-wb-green-soft ms-auto fs-xs fw-semibold">
                    Repeat {{ $repeatRatePct }}%
                </span>
            </div>

            <div class="d-flex justify-content-between align-items-center gap-1 pt-2 border-top fs-xs">
                <span class="text-muted">Utilisasi stok hari ini</span>
                <strong class="text-dark">{{ $utilizationTodayPct }}% ({{ $bookedUnitsToday }}/{{ $totalStockUnits }})</strong>
            </div>
        </div>
    </div>
</div>

{{-- Baris 2: Grafik Tren (8 Kolom) & Kontribusi Nilai Sewa per Kategori (4 Kolom) --}}
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-8">
        <div class="card-clean p-3 p-xl-4 h-100">
            @php
                $trendMeta = match ($mode) {
                    'monthly' => ['title' => 'Tren Omzet Bulanan', 'unit' => 'Per Bulan'],
                    'yearly'  => ['title' => 'Tren Omzet Tahunan', 'unit' => 'Per Tahun'],
                    default   => ['title' => 'Tren Omzet Harian', 'unit' => 'Per Hari'],
                };
            @endphp
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h6 class="fw-bold text-dark mb-0">{{ $trendMeta['title'] }}</h6>
                    <div class="fs-xs text-muted">Pemasukan terverifikasi ({{ $periodLabel }})</div>
                </div>

                <span class="badge rounded-pill bg-wb-green-soft px-3 py-1 fs-xs fw-semibold">
                    {{ $trendMeta['unit'] }}
                </span>
            </div>

            <div class="owner-main-chart-wrap">
                <canvas id="ownerTrendChart" data-trend-series='@json($trendChart)'></canvas>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card-clean p-3 p-xl-4 h-100 d-flex flex-column justify-content-between">
            <div class="mb-2">
                <h6 class="fw-bold text-dark mb-0">Kontribusi Nilai Sewa</h6>
                <div class="fs-xs text-muted">Berdasarkan nilai sewa per kategori (Rp)</div>
            </div>

            <div class="my-auto py-2">
                @if (count($categoryRevenue['items']) > 0)
                    <div class="owner-donut-wrap position-relative mx-auto mb-3">
                        <canvas id="ownerCategoryRevenueChart" data-category-revenue='@json($categoryRevenue)'></canvas>
                        <div class="owner-donut-center text-center">
                            <div class="fw-bold text-dark small lh-1">
                                {{ $categoryRevenue['totalCategories'] ?? count($categoryRevenue['items']) }} Kat.
                            </div>
                            <small class="text-muted fs-xs mt-1">Aktif</small>
                        </div>
                    </div>

                    <div class="owner-category-list">
                        @foreach ($categoryRevenue['items'] as $cat)
                            <div class="owner-category-row d-flex align-items-center justify-content-between gap-3">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <span class="owner-legend-dot owner-dot-{{ $cat['dot_index'] }}"></span>
                                    <span class="small text-dark text-truncate" title="{{ $cat['name'] }}">{{ $cat['name'] }}</span>
                                </div>
                                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                    <span class="text-muted fs-xs text-nowrap">Rp {{ number_format($cat['revenue'], 0, ',', '.') }}</span>
                                    <span class="small fw-bold text-dark owner-cat-pct">{{ $cat['percent'] }}%</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center text-muted py-5 small">
                        <i class="bi bi-pie-chart fs-3 d-block mb-2 opacity-50"></i>
                        Belum ada omzet sewa pada periode ini.
                    </div>
                @endif
            </div>

            <div class="pt-2 mt-2 border-top d-flex justify-content-between align-items-center fs-xs text-muted">
                <span>Total nilai booking</span>
                <strong class="text-dark">Rp {{ number_format($grossBookingValue, 0, ',', '.') }}</strong>
            </div>
        </div>
    </div>
</div>

{{-- Baris 3: Performa Alat Full-Width (Tab Terlaris & Belum Disewa) --}}
<div class="card-clean p-3 p-xl-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h6 class="fw-bold text-dark mb-0">Performa Alat</h6>
            <div class="fs-xs text-muted">Evaluasi penyumbang omzet terbesar &amp; alat belum bergerak periode {{ $periodLabel }}</div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="owner-pill-switch" role="group" aria-label="Filter Performa Alat">
                <button type="button" class="owner-switch-btn active" data-perf-tab="terlaris">
                    Terlaris ({{ $topEquipments->count() }})
                </button>
                <button type="button" class="owner-switch-btn" data-perf-tab="idle">
                    Belum Disewa ({{ $deadStockItems->count() }})
                </button>
            </div>

            <a href="{{ route('owner.report', ['mode' => $mode, 'month' => $selectedMonth, 'year' => $selectedYear, 'year_from' => $yearFrom, 'year_to' => $yearTo]) }}"
               class="btn btn-sm btn-outline-wb rounded-pill px-3">
                Audit Stok <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
    </div>

    {{-- Tab 1: Alat Terlaris --}}
    <div id="ownerPerfTerlaris" class="table-responsive">
        <table class="table owner-table align-middle mb-0">
            <thead>
                <tr>
                    <th>Alat</th>
                    <th class="text-center">Frekuensi Sewa</th>
                    <th class="text-center">Stok Hari Ini</th>
                    <th class="text-end">Omzet</th>
                    <th class="owner-share-col">Porsi Omzet</th>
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
                                    <div class="text-muted fs-xs">{{ $item->category_name }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="text-center text-nowrap">
                            <span class="fw-semibold text-dark">{{ $item->rent_count }}&times;</span>
                            <span class="text-muted fs-xs">({{ $item->units_rented }} unit)</span>
                        </td>
                        <td class="text-center text-nowrap">
                            <span class="badge rounded-pill {{ $item->available_now <= 1 ? 'bg-wb-orange-soft fw-semibold' : 'bg-light text-dark border' }} fs-xs">
                                {{ $item->available_now }}/{{ $item->stock_total }} unit
                            </span>
                        </td>
                        <td class="text-end fw-semibold text-dark text-nowrap">
                            Rp {{ number_format($item->revenue_total, 0, ',', '.') }}
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="progress owner-progress-thin flex-grow-1">
                                    <div class="progress-bar owner-progress-bar-wb"
                                         role="progressbar"
                                         aria-valuenow="{{ $item->share_pct }}"
                                         aria-valuemin="0"
                                         aria-valuemax="100"
                                         data-progress="{{ $item->share_pct }}"></div>
                                </div>
                                <span class="fw-semibold text-dark fs-xs owner-share-pct text-end">{{ $item->share_pct }}%</span>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">Belum ada penyewaan alat pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Tab 2: Alat Belum Disewa (0x pada periode ini) --}}
    <div id="ownerPerfIdle" class="table-responsive d-none">
        <table class="table owner-table align-middle mb-0">
            <thead>
                <tr>
                    <th>Alat</th>
                    <th>Kategori</th>
                    <th class="text-end">Tarif / Hari</th>
                    <th class="text-center">Stok Siap</th>
                    <th class="text-end">Status Periode</th>
                </tr>
            </thead>
            <tbody class="small">
                @forelse ($deadStockItems as $item)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                @if ($item->photo_url)
                                    <img src="{{ $item->photo_url }}" alt="{{ $item->name }}" class="owner-eq-thumb">
                                @else
                                    <span class="owner-eq-thumb-placeholder owner-icon-slate">
                                        <i class="bi bi-backpack2"></i>
                                    </span>
                                @endif
                                <span class="fw-semibold text-dark">{{ $item->name }}</span>
                            </div>
                        </td>
                        <td class="text-muted">{{ $item->category_name }}</td>
                        <td class="text-end text-dark fw-semibold text-nowrap">
                            Rp {{ number_format($item->price_per_day, 0, ',', '.') }}
                        </td>
                        <td class="text-center text-nowrap">
                            <span class="badge rounded-pill bg-light text-dark border fs-xs">
                                {{ $item->available_now }}/{{ $item->stock_total }} unit
                            </span>
                        </td>
                        <td class="text-end">
                            <span class="badge rounded-pill bg-light text-muted border fs-xs">0&times; disewa</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">Seluruh alat aktif sudah tersewa pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
