<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Equipment;
use App\Models\Payment;
use App\Models\Penalty;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * OwnerDashboardController
 * Panel eksekutif Owner untuk memantau KPI omzet masuk, piutang,
 * grafik tren (mingguan/bulanan/tahunan/semua waktu), kontribusi kategori,
 * performa alat, serta laporan transaksi & audit stok (Export CSV & Cetak).
 */
class OwnerDashboardController extends Controller
{
    private const CANCELLED_STATUSES = [
        Booking::DIBATALKAN,
        'cancelled',
    ];

    private const PENDING_STATUSES = [
        Booking::MENUNGGU_PEMBAYARAN,
        Booking::MENUNGGU_VERIFIKASI,
        'pending',
    ];

    private const ACTIVE_RENTAL_STATUSES = [
        Booking::DIKONFIRMASI,
        Booking::DIAMBIL,
        'confirmed',
        'ongoing',
    ];

    private const COMPLETED_STATUSES = [
        Booking::SELESAI,
        'completed',
    ];

    private const MONTH_NAMES = [
        1  => 'Januari',
        2  => 'Februari',
        3  => 'Maret',
        4  => 'April',
        5  => 'Mei',
        6  => 'Juni',
        7  => 'Juli',
        8  => 'Agustus',
        9  => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    private const MONTH_SHORT = [
        1  => 'Jan',
        2  => 'Feb',
        3  => 'Mar',
        4  => 'Apr',
        5  => 'Mei',
        6  => 'Jun',
        7  => 'Jul',
        8  => 'Agu',
        9  => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

    /**
     * Dashboard Ringkasan Eksekutif Owner (Mode Harian, Bulanan, & Tahunan Dinamis).
     */
    public function index(Request $request)
    {
        $mode = (string) $request->query('mode', 'daily');
        if (! in_array($mode, ['daily', 'monthly', 'yearly'], true)) {
            $mode = 'daily';
        }

        $availableYears = $this->resolveAvailableYears();
        $minAvailable   = min($availableYears);
        $maxAvailable   = max($availableYears);

        $selectedMonth = (int) $request->query('month', now()->month);
        if ($selectedMonth < 1 || $selectedMonth > 12) {
            $selectedMonth = (int) now()->month;
        }

        $selectedYear = (int) $request->query('year', now()->year);
        if (! in_array($selectedYear, $availableYears, true)) {
            $selectedYear = $maxAvailable;
        }

        $yearFrom = (int) $request->query('year_from', $minAvailable);
        $yearTo   = (int) $request->query('year_to', $maxAvailable);
        if (! in_array($yearFrom, $availableYears, true)) {
            $yearFrom = $minAvailable;
        }
        if (! in_array($yearTo, $availableYears, true)) {
            $yearTo = $maxAvailable;
        }
        if ($yearFrom > $yearTo) {
            [$yearFrom, $yearTo] = [$yearTo, $yearFrom];
        }

        [
            'start'     => $periodStart,
            'end'       => $periodEnd,
            'prevStart' => $prevStart,
            'prevEnd'   => $prevEnd,
            'label'     => $periodLabel,
            'prevLabel' => $prevPeriodLabel,
        ] = $this->resolveDashboardPeriod($mode, $selectedMonth, $selectedYear, $yearFrom, $yearTo);

        // 1. Omzet Masuk (Cash Terverifikasi: Sewa Valid + Denda) sesuai periode terpilih
        $periodRentalCash = (int) Payment::where('status', Payment::VALID)
            ->whereBetween('created_at', [$periodStart, $periodEnd])
            ->sum('amount');
        $periodPenaltyCash = (int) Penalty::whereBetween('created_at', [$periodStart, $periodEnd])
            ->sum('amount');
        $periodCashRevenue = $periodRentalCash + $periodPenaltyCash;

        $revenueGrowthPct = null;
        if ($prevStart && $prevEnd) {
            $prevCashRevenue = (int) Payment::where('status', Payment::VALID)
                ->whereBetween('created_at', [$prevStart, $prevEnd])
                ->sum('amount')
                + (int) Penalty::whereBetween('created_at', [$prevStart, $prevEnd])->sum('amount');
            $revenueGrowthPct = $this->calculateGrowthPercent($periodCashRevenue, $prevCashRevenue);
        }

        // 2. Booking pada periode terpilih
        $periodBookings = Booking::with(['payments', 'penalties'])
            ->whereBetween('created_at', [$periodStart, $periodEnd])
            ->get();

        $allOrdersCount      = $periodBookings->count();
        $cancelledBookings   = $periodBookings->filter(fn (Booking $b) => in_array($b->status, self::CANCELLED_STATUSES, true));
        $validBookings       = $periodBookings->reject(fn (Booking $b) => in_array($b->status, self::CANCELLED_STATUSES, true));

        $validOrderCount     = $validBookings->count();
        $cancelledOrderCount = $cancelledBookings->count();
        $completedOrderCount = $validBookings->filter(fn (Booking $b) => in_array($b->status, self::COMPLETED_STATUSES, true))->count();
        $activeOrderCount    = $validBookings->filter(fn (Booking $b) => in_array($b->status, self::ACTIVE_RENTAL_STATUSES, true))->count();
        $cancelRatePct       = $allOrdersCount > 0
            ? (int) round(($cancelledOrderCount / $allOrdersCount) * 100)
            : 0;

        $grossBookingValue = (int) $validBookings->sum('total_price');
        $averageOrderValue = $validOrderCount > 0
            ? (int) round($grossBookingValue / $validOrderCount)
            : 0;

        $ordersGrowthPct = null;
        if ($prevStart && $prevEnd) {
            $prevValidOrders = Booking::whereNotIn('status', self::CANCELLED_STATUSES)
                ->whereBetween('created_at', [$prevStart, $prevEnd])
                ->count();
            $ordersGrowthPct = $this->calculateGrowthPercent($validOrderCount, $prevValidOrders);
        }

        // 3. Piutang / Sisa Belum Lunas
        $unpaidReceivable   = 0;
        $unpaidBookingCount = 0;
        foreach ($validBookings as $booking) {
            $validPaid  = (int) $booking->payments->where('status', Payment::VALID)->sum('amount');
            $penaltySum = (int) $booking->penalties->sum('amount');
            $grandTotal = (int) $booking->total_price + $penaltySum;
            $due        = max(0, $grandTotal - $validPaid);

            if ($due > 0) {
                $unpaidReceivable += $due;
                $unpaidBookingCount++;
            }
        }

        // 4. Pelanggan Aktif & Tingkat Repeat Customer
        $activeRenterIds    = $validBookings->pluck('user_id')->filter()->unique()->values();
        $activeRentersCount = $activeRenterIds->count();
        $repeatRentersCount = 0;

        if ($activeRenterIds->isNotEmpty()) {
            $repeatRentersCount = (int) Booking::whereIn('user_id', $activeRenterIds)
                ->whereNotIn('status', self::CANCELLED_STATUSES)
                ->select('user_id')
                ->groupBy('user_id')
                ->havingRaw('COUNT(*) > 1')
                ->get()
                ->count();
        }

        $repeatRatePct = $activeRentersCount > 0
            ? (int) round(($repeatRentersCount / $activeRentersCount) * 100)
            : 0;

        $totalRegisteredCustomers = User::where('role', 'pelanggan')->count();

        // 5. Grafik Tren Omzet & Transaksi
        $trendChart = $this->buildExecutiveTrendChart(
            $mode,
            $selectedMonth,
            $selectedYear,
            $yearFrom,
            $yearTo,
            $periodStart,
            $periodEnd
        );

        // 6. Kontribusi Nilai Sewa per Kategori
        $categoryRevenue = $this->buildCategoryRevenueBreakdown($periodStart, $periodEnd);

        // 7. Performa Alat pada Periode Terpilih + Audit Stok Hari Ini
        $activeEquipments = Equipment::with('category')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
        $bookedTodayMap = Equipment::activeBookedQuantities();

        $totalStockUnits  = (int) $activeEquipments->sum('stock_total');
        $bookedUnitsToday = 0;
        foreach ($activeEquipments as $eq) {
            $bookedUnitsToday += min($eq->stock_total, (int) ($bookedTodayMap[$eq->id] ?? 0));
        }
        $utilizationTodayPct = $totalStockUnits > 0
            ? (int) round(($bookedUnitsToday / $totalStockUnits) * 100)
            : 0;

        $itemStatsMap = DB::table('booking_items')
            ->join('bookings', 'booking_items.booking_id', '=', 'bookings.id')
            ->whereNotIn('bookings.status', self::CANCELLED_STATUSES)
            ->whereBetween('bookings.created_at', [$periodStart, $periodEnd])
            ->groupBy('booking_items.equipment_id')
            ->selectRaw('
                booking_items.equipment_id,
                COUNT(DISTINCT bookings.id) as rent_count,
                SUM(booking_items.qty) as units_rented,
                SUM(booking_items.subtotal) as revenue_total
            ')
            ->get()
            ->keyBy('equipment_id');

        $totalEquipmentRevenue = max(1, (int) $itemStatsMap->sum('revenue_total'));

        $equipmentAnalytics = $activeEquipments->map(function (Equipment $eq) use ($itemStatsMap, $bookedTodayMap, $totalEquipmentRevenue) {
            $stat      = $itemStatsMap->get($eq->id);
            $bookedNow = min($eq->stock_total, (int) ($bookedTodayMap[$eq->id] ?? 0));
            $availNow  = max(0, $eq->stock_total - $bookedNow);
            $revenue   = (int) ($stat->revenue_total ?? 0);
            $rentCount = (int) ($stat->rent_count ?? 0);
            $unitsRent = (int) ($stat->units_rented ?? 0);

            return (object) [
                'id'            => $eq->id,
                'name'          => $eq->name,
                'category_name' => $eq->category?->name ?? 'Umum',
                'photo_url'     => $this->resolveEquipmentPhotoUrl($eq->photo),
                'price_per_day' => (int) $eq->price_per_day,
                'stock_total'   => (int) $eq->stock_total,
                'available_now' => $availNow,
                'rent_count'    => $rentCount,
                'units_rented'  => $unitsRent,
                'revenue_total' => $revenue,
                'share_pct'     => $revenue > 0 ? (int) round(($revenue / $totalEquipmentRevenue) * 100) : 0,
                'demand_ratio'  => $eq->stock_total > 0 ? round($unitsRent / $eq->stock_total, 1) : 0,
            ];
        });

        $topEquipments = $equipmentAnalytics
            ->filter(fn ($row) => $row->rent_count > 0)
            ->sortByDesc('revenue_total')
            ->take(5)
            ->values();

        $restockCandidates = $equipmentAnalytics
            ->filter(fn ($row) => $row->available_now <= 1 || ($row->rent_count >= 2 && $row->demand_ratio >= 0.8))
            ->sortByDesc('demand_ratio')
            ->take(3)
            ->values();

        $deadStockItems = $equipmentAnalytics
            ->filter(fn ($row) => $row->rent_count === 0)
            ->values();

        $monthOptions = self::MONTH_NAMES;

        return view('owner.dashboard', compact(
            'mode',
            'selectedMonth',
            'selectedYear',
            'yearFrom',
            'yearTo',
            'availableYears',
            'monthOptions',
            'periodLabel',
            'prevPeriodLabel',
            'periodRentalCash',
            'periodPenaltyCash',
            'periodCashRevenue',
            'revenueGrowthPct',
            'unpaidReceivable',
            'unpaidBookingCount',
            'validOrderCount',
            'cancelledOrderCount',
            'completedOrderCount',
            'activeOrderCount',
            'cancelRatePct',
            'grossBookingValue',
            'averageOrderValue',
            'ordersGrowthPct',
            'activeRentersCount',
            'repeatRentersCount',
            'repeatRatePct',
            'totalRegisteredCustomers',
            'totalStockUnits',
            'bookedUnitsToday',
            'utilizationTodayPct',
            'trendChart',
            'categoryRevenue',
            'topEquipments',
            'restockCandidates',
            'deadStockItems'
        ));
    }

    /**
     * Daftar tahun dinamis berdasarkan transaksi di database + tahun berjalan.
     */
    private function resolveAvailableYears(): array
    {
        $currentYear = (int) now()->year;

        $minDates = collect([
            Booking::min('created_at'),
            Payment::min('created_at'),
            Penalty::min('created_at'),
        ])->filter();

        $maxDates = collect([
            Booking::max('created_at'),
            Payment::max('created_at'),
            Penalty::max('created_at'),
        ])->filter();

        $earliestYear = $minDates->isNotEmpty()
            ? (int) Carbon::parse($minDates->min())->year
            : $currentYear;

        $latestYear = $maxDates->isNotEmpty()
            ? (int) Carbon::parse($maxDates->max())->year
            : $currentYear;

        $minYear = min($earliestYear, $currentYear - 1);
        $maxYear = max($latestYear, $currentYear);

        return range($maxYear, $minYear);
    }

    /**
     * Menentukan rentang tanggal konsisten untuk mode Harian, Bulanan, dan Tahunan.
     */
    private function resolveDashboardPeriod(
        string $mode,
        int $month,
        int $year,
        int $yearFrom,
        int $yearTo
    ): array {
        if ($mode === 'monthly') {
            $start = Carbon::create($year, 1, 1)->startOfDay();
            $end   = Carbon::create($year, 12, 31)->endOfDay();

            return [
                'start'     => $start,
                'end'       => $end,
                'prevStart' => $start->copy()->subYear()->startOfYear(),
                'prevEnd'   => $start->copy()->subYear()->endOfYear(),
                'label'     => 'Tahun ' . $year,
                'prevLabel' => 'tahun ' . ($year - 1),
            ];
        }

        if ($mode === 'yearly') {
            $start = Carbon::create($yearFrom, 1, 1)->startOfDay();
            $end   = Carbon::create($yearTo, 12, 31)->endOfDay();
            $label = $yearFrom === $yearTo
                ? 'Tahun ' . $yearFrom
                : 'Tahun ' . $yearFrom . ' - ' . $yearTo;

            return [
                'start'     => $start,
                'end'       => $end,
                'prevStart' => null,
                'prevEnd'   => null,
                'label'     => $label,
                'prevLabel' => null,
            ];
        }

        // Default: 'daily' (1 bulan penuh pada bulan & tahun terpilih)
        $start = Carbon::create($year, $month, 1)->startOfDay();
        $end   = $start->copy()->endOfMonth();
        $prev  = $start->copy()->subMonthNoOverflow();

        return [
            'start'     => $start,
            'end'       => $end,
            'prevStart' => $prev->copy()->startOfMonth(),
            'prevEnd'   => $prev->copy()->endOfMonth(),
            'label'     => self::MONTH_NAMES[$month] . ' ' . $year,
            'prevLabel' => self::MONTH_SHORT[(int) $prev->month] . ' ' . $prev->year,
        ];
    }

    /**
     * Membangun data Grafik Tren Omzet sesuai mode:
     * - daily   : Per tanggal (01 - 28/30/31) pada bulan & tahun terpilih
     * - monthly : Per bulan (Jan - Des) pada tahun terpilih
     * - yearly  : Per tahun pada rentang tahun terpilih
     */
    private function buildExecutiveTrendChart(
        string $mode,
        int $month,
        int $year,
        int $yearFrom,
        int $yearTo,
        Carbon $start,
        Carbon $end
    ): array {
        $payments = Payment::where('status', Payment::VALID)
            ->whereBetween('created_at', [$start, $end])
            ->get(['created_at', 'amount']);

        $penalties = Penalty::whereBetween('created_at', [$start, $end])
            ->get(['created_at', 'amount']);

        $bookings = Booking::whereNotIn('status', self::CANCELLED_STATUSES)
            ->whereBetween('created_at', [$start, $end])
            ->get(['created_at']);

        $labels        = [];
        $tooltipLabels = [];
        $revenue       = [];
        $orders        = [];

        if ($mode === 'monthly') {
            $payByMonth = $payments->groupBy(fn ($p) => (int) $p->created_at->month);
            $penByMonth = $penalties->groupBy(fn ($p) => (int) $p->created_at->month);
            $ordByMonth = $bookings->groupBy(fn ($b) => (int) $b->created_at->month);

            for ($m = 1; $m <= 12; $m++) {
                $labels[]        = self::MONTH_SHORT[$m];
                $tooltipLabels[] = self::MONTH_NAMES[$m] . ' ' . $year;
                $revenue[]       = (int) ($payByMonth->get($m)?->sum('amount') ?? 0)
                    + (int) ($penByMonth->get($m)?->sum('amount') ?? 0);
                $orders[]        = (int) ($ordByMonth->get($m)?->count() ?? 0);
            }
        } elseif ($mode === 'yearly') {
            $payByYear = $payments->groupBy(fn ($p) => (int) $p->created_at->year);
            $penByYear = $penalties->groupBy(fn ($p) => (int) $p->created_at->year);
            $ordByYear = $bookings->groupBy(fn ($b) => (int) $b->created_at->year);

            for ($y = $yearFrom; $y <= $yearTo; $y++) {
                $labels[]        = (string) $y;
                $tooltipLabels[] = 'Tahun ' . $y;
                $revenue[]       = (int) ($payByYear->get($y)?->sum('amount') ?? 0)
                    + (int) ($penByYear->get($y)?->sum('amount') ?? 0);
                $orders[]        = (int) ($ordByYear->get($y)?->count() ?? 0);
            }
        } else {
            $payByDay = $payments->groupBy(fn ($p) => (int) $p->created_at->day);
            $penByDay = $penalties->groupBy(fn ($p) => (int) $p->created_at->day);
            $ordByDay = $bookings->groupBy(fn ($b) => (int) $b->created_at->day);

            $daysInMonth = Carbon::create($year, $month, 1)->daysInMonth;

            for ($day = 1; $day <= $daysInMonth; $day++) {
                $dayStr          = str_pad((string) $day, 2, '0', STR_PAD_LEFT);
                $labels[]        = $dayStr;
                $tooltipLabels[] = $dayStr . ' ' . self::MONTH_SHORT[$month] . ' ' . $year;
                $revenue[]       = (int) ($payByDay->get($day)?->sum('amount') ?? 0)
                    + (int) ($penByDay->get($day)?->sum('amount') ?? 0);
                $orders[]        = (int) ($ordByDay->get($day)?->count() ?? 0);
            }
        }

        return [
            'mode'          => $mode,
            'labels'        => $labels,
            'tooltipLabels' => $tooltipLabels,
            'revenue'       => $revenue,
            'orders'        => $orders,
        ];
    }

    /**
     * Membangun kontribusi omzet (Rupiah) per kategori (Top 5 + Lainnya agar aman untuk 8+ kategori).
     */
    private function buildCategoryRevenueBreakdown(?Carbon $start, ?Carbon $end): array
    {
        $query = DB::table('booking_items')
            ->join('bookings', 'booking_items.booking_id', '=', 'bookings.id')
            ->join('equipment', 'booking_items.equipment_id', '=', 'equipment.id')
            ->leftJoin('categories', 'equipment.category_id', '=', 'categories.id')
            ->whereNotIn('bookings.status', self::CANCELLED_STATUSES);

        if ($start && $end) {
            $query->whereBetween('bookings.created_at', [$start, $end]);
        }

        $rows = $query
            ->groupBy('categories.id', 'categories.name')
            ->selectRaw('
                COALESCE(categories.name, "Lainnya") as name,
                SUM(booking_items.qty) as total_units,
                SUM(booking_items.subtotal) as total_revenue
            ')
            ->orderByDesc('total_revenue')
            ->get();

        $totalRevenue = (int) $rows->sum('total_revenue');
        $divisor      = max(1, $totalRevenue);
        $items        = [];

        foreach ($rows->take(5) as $idx => $row) {
            $rev     = (int) $row->total_revenue;
            $items[] = [
                'dot_index' => $idx,
                'name'      => $row->name,
                'units'     => (int) $row->total_units,
                'revenue'   => $rev,
                'percent'   => $totalRevenue > 0 ? (int) round(($rev / $divisor) * 100) : 0,
            ];
        }

        if ($rows->count() > 5) {
            $others    = $rows->slice(5);
            $otherRev  = (int) $others->sum('total_revenue');
            $otherUnit = (int) $others->sum('total_units');

            $items[] = [
                'dot_index' => 5,
                'name'      => 'Kategori Lainnya (' . $others->count() . ')',
                'units'     => $otherUnit,
                'revenue'   => $otherRev,
                'percent'   => $totalRevenue > 0 ? (int) round(($otherRev / $divisor) * 100) : 0,
            ];
        }

        return [
            'totalRevenue'    => $totalRevenue,
            'totalCategories' => $rows->count(),
            'items'           => $items,
        ];
    }

    /**
     * Halaman Laporan Minimalis (Transaksi & Audit Stok/Performa Aset).
     */
    public function report(Request $request)
    {
        // Ambil transaksi terfilter beserta metadata periode untuk dropdown & kop cetak.
        [$startDate, $endDate, $statusFilter, $periodMode, $bookings, $periodMeta] = $this->queryFilteredReport($request);

        // 3 Metrik Inti untuk Owner
        $validBookings = $bookings->reject(
            fn (Booking $b) => in_array($b->status, self::CANCELLED_STATUSES, true)
        );

        $periodVerifiedPaid = (int) $bookings->sum('valid_paid');
        $periodPenaltyTotal = (int) $bookings->sum('penalty_sum');
        $realizedIncome     = $periodVerifiedPaid + $periodPenaltyTotal;

        $unpaidReceivable = (int) $validBookings->sum(function (Booking $b) {
            return max(0, ($b->total_price + $b->penalty_sum) - $b->valid_paid);
        });

        $validOrderCount   = $validBookings->count();
        $averageOrderValue = $validOrderCount > 0
            ? (int) round($validBookings->sum('total_price') / $validOrderCount)
            : 0;

        $periodGrandTotal = (int) $bookings->sum('grand_total');

        // Performa Sewa per Alat pada Periode Terpilih
        $perfQuery = DB::table('booking_items')
            ->join('bookings', 'booking_items.booking_id', '=', 'bookings.id')
            ->whereNotIn('bookings.status', self::CANCELLED_STATUSES);

        if ($periodMode !== 'all') {
            $perfQuery->whereDate('bookings.start_date', '>=', $startDate)
                      ->whereDate('bookings.start_date', '<=', $endDate);
        }

        $equipmentPerfMap = $perfQuery
            ->groupBy('booking_items.equipment_id')
            ->selectRaw('
                booking_items.equipment_id,
                COUNT(DISTINCT bookings.id) as rent_count,
                SUM(booking_items.qty) as units_rented,
                SUM(booking_items.subtotal) as revenue_total
            ')
            ->get()
            ->keyBy('equipment_id');

        // Audit Stok & Performa Aset
        $bookedTodayMap = Equipment::activeBookedQuantities();
        $categories     = Category::with(['equipment' => function ($q) {
            $q->orderBy('name');
        }])->orderBy('name')->get();

        $stockRows = collect();
        foreach ($categories as $category) {
            foreach ($category->equipment as $eq) {
                $booked    = min($eq->stock_total, (int) ($bookedTodayMap[$eq->id] ?? 0));
                $available = max(0, $eq->stock_total - $booked);
                $readyPct  = $eq->stock_total > 0 ? (int) round(($available / $eq->stock_total) * 100) : 0;

                $perf       = $equipmentPerfMap->get($eq->id);
                $rentCount  = (int) ($perf->rent_count ?? 0);
                $unitsOut   = (int) ($perf->units_rented ?? 0);
                $revTotal   = (int) ($perf->revenue_total ?? 0);

                // Tag filter cepat untuk tabel stok
                $tags = [];
                if ($eq->is_active && $available <= 1) {
                    $tags[] = 'low';
                }
                if ($booked > 0) {
                    $tags[] = 'rented';
                }
                if ($rentCount === 0) {
                    $tags[] = 'idle';
                }

                $stockRows->push([
                    'category_name' => $category->name,
                    'name'          => $eq->name,
                    'photo_url'     => $this->resolveEquipmentPhotoUrl($eq->photo),
                    'price_per_day' => $eq->price_per_day,
                    'stock_total'   => $eq->stock_total,
                    'booked_qty'    => $booked,
                    'available_qty' => $available,
                    'ready_percent' => $readyPct,
                    'is_active'     => $eq->is_active,
                    'rent_count'    => $rentCount,
                    'units_rented'  => $unitsOut,
                    'revenue_total' => $revTotal,
                    'filter_tags'   => implode(' ', $tags),
                ]);
            }
        }

        $stockTotalAssets    = (int) $stockRows->sum('stock_total');
        $stockTotalBooked    = (int) $stockRows->sum('booked_qty');
        $stockTotalAvailable = (int) $stockRows->sum('available_qty');
        $stockTotalRevenue   = (int) $stockRows->sum('revenue_total');
        $lowStockTotalCount  = $stockRows->filter(fn ($r) => $r['is_active'] && $r['available_qty'] <= 1)->count();

        $operationalInfo = Setting::operationalInfo();
        $statusOptions   = $this->statusFilterOptions();

        $mode           = $periodMeta['mode'];
        $selectedMonth  = $periodMeta['selectedMonth'];
        $selectedYear   = $periodMeta['selectedYear'];
        $yearFrom       = $periodMeta['yearFrom'];
        $yearTo         = $periodMeta['yearTo'];
        $monthOptions   = $periodMeta['monthOptions'];
        $availableYears = $periodMeta['availableYears'];
        $periodDisplay  = $periodMeta['periodDisplay'];

        return view('owner.laporan', compact(
            'mode',
            'selectedMonth',
            'selectedYear',
            'yearFrom',
            'yearTo',
            'monthOptions',
            'availableYears',
            'periodDisplay',
            'startDate',
            'endDate',
            'statusFilter',
            'periodMode',
            'statusOptions',
            'bookings',
            'realizedIncome',
            'periodVerifiedPaid',
            'periodPenaltyTotal',
            'unpaidReceivable',
            'validOrderCount',
            'averageOrderValue',
            'periodGrandTotal',
            'stockRows',
            'stockTotalAssets',
            'stockTotalBooked',
            'stockTotalAvailable',
            'stockTotalRevenue',
            'lowStockTotalCount',
            'operationalInfo'
        ));
    }

    /**
     * Download Laporan Transaksi dalam format CSV (kompatibel Microsoft Excel).
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        // Samakan destrukturisasi 6 variabel dari queryFilteredReport() agar metadata periode ikut terbawa.
        [$startDate, $endDate, $statusFilter, $periodMode, $bookings, $periodMeta] = $this->queryFilteredReport($request);

        $fileName = sprintf('laporan-wb-adventure-%s-sd-%s.csv', $startDate, $endDate);

        return response()->streamDownload(function () use ($bookings, $startDate, $endDate, $statusFilter, $periodMeta) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            $periodText = ($periodMeta['periodDisplay'] ?? ($startDate . ' s/d ' . $endDate)) . ' (berdasarkan tanggal mulai sewa)';

            fputcsv($handle, ['LAPORAN TRANSAKSI PENYEWAAN - WB ADVENTURE']);
            fputcsv($handle, ['Periode', $periodText]);
            fputcsv($handle, ['Filter Status', $statusFilter === 'all' ? 'Semua Status' : $statusFilter]);
            fputcsv($handle, ['Dicetak Pada', now()->format('d-m-Y H:i') . ' WIB']);
            fputcsv($handle, []);

            fputcsv($handle, [
                'No',
                'Kode Booking',
                'Nama Pelanggan',
                'No HP',
                'Tanggal Ambil',
                'Tanggal Kembali',
                'Durasi (Hari)',
                'Daftar Alat Disewa',
                'Biaya Sewa (Rp)',
                'Pembayaran Valid (Rp)',
                'Denda (Rp)',
                'Total Akhir (Rp)',
                'Status',
            ]);

            $no          = 1;
            $sumRental   = 0;
            $sumVerified = 0;
            $sumPenalty  = 0;
            $sumGrand    = 0;

            foreach ($bookings as $booking) {
                $itemSummary = $booking->items->map(function ($item) {
                    $name = $item->equipment->name ?? 'Alat #' . $item->equipment_id;
                    return $name . ' (' . $item->qty . 'x)';
                })->implode('; ');

                $finalTotal   = $booking->total_price + $booking->penalty_sum;
                $sumRental   += $booking->total_price;
                $sumVerified += $booking->valid_paid;
                $sumPenalty  += $booking->penalty_sum;
                $sumGrand    += $finalTotal;

                fputcsv($handle, [
                    $no++,
                    $booking->code,
                    $booking->user->name ?? '-',
                    $booking->user->no_hp ?? '-',
                    optional($booking->start_date)->format('Y-m-d'),
                    optional($booking->end_date)->format('Y-m-d'),
                    $booking->total_days,
                    $itemSummary ?: '-',
                    $booking->total_price,
                    $booking->valid_paid,
                    $booking->penalty_sum,
                    $finalTotal,
                    $booking->status_meta['label'],
                ]);
            }

            fputcsv($handle, []);
            fputcsv($handle, [
                '',
                'TOTAL KESELURUHAN',
                $bookings->count() . ' Transaksi',
                '',
                '',
                '',
                '',
                '',
                $sumRental,
                $sumVerified,
                $sumPenalty,
                $sumGrand,
                '',
            ]);

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function calculateGrowthPercent(int $current, int $previous): ?int
    {
        if ($previous <= 0) {
            return $current > 0 ? 100 : null;
        }

        return (int) round((($current - $previous) / $previous) * 100);
    }

    private function resolveEquipmentPhotoUrl(?string $photo): ?string
    {
        if (empty($photo)) {
            return null;
        }

        if (Str::startsWith($photo, ['http://', 'https://'])) {
            return $photo;
        }

        $relativePath = Str::startsWith($photo, ['images/', 'storage/'])
            ? $photo
            : 'storage/' . ltrim($photo, '/');

        return file_exists(public_path($relativePath)) ? asset($relativePath) : null;
    }

    // Query transaksi laporan beserta metadata filter periode (Harian/Bulanan/Tahunan/Custom).
    private function queryFilteredReport(Request $request): array
    {
        $availableYears = $this->resolveAvailableYears();
        $minAvailable   = min($availableYears);
        $maxAvailable   = max($availableYears);

        $mode = (string) $request->query('mode', 'daily');
        if (! in_array($mode, ['daily', 'monthly', 'yearly', 'custom'], true)) {
            $mode = 'daily';
        }

        $selectedMonth = (int) $request->query('month', now()->month);
        if ($selectedMonth < 1 || $selectedMonth > 12) {
            $selectedMonth = (int) now()->month;
        }

        $selectedYear = (int) $request->query('year', now()->year);
        if (! in_array($selectedYear, $availableYears, true)) {
            $selectedYear = $maxAvailable;
        }

        $yearFrom = (int) $request->query('year_from', $minAvailable);
        $yearTo   = (int) $request->query('year_to', $maxAvailable);
        if (! in_array($yearFrom, $availableYears, true)) {
            $yearFrom = $minAvailable;
        }
        if (! in_array($yearTo, $availableYears, true)) {
            $yearTo = $maxAvailable;
        }
        if ($yearFrom > $yearTo) {
            [$yearFrom, $yearTo] = [$yearTo, $yearFrom];
        }

        $periodMode = (string) $request->input('period', $mode);

        if ($mode === 'custom') {
            $startDate = $request->filled('start_date')
                ? Carbon::parse($request->input('start_date'))->toDateString()
                : now()->startOfMonth()->toDateString();
            $endDate = $request->filled('end_date')
                ? Carbon::parse($request->input('end_date'))->toDateString()
                : now()->toDateString();

            if ($startDate > $endDate) {
                [$startDate, $endDate] = [$endDate, $startDate];
            }

            $periodDisplay = Carbon::parse($startDate)->format('d M Y') . ' - ' . Carbon::parse($endDate)->format('d M Y');
        } else {
            $resolved      = $this->resolveDashboardPeriod($mode, $selectedMonth, $selectedYear, $yearFrom, $yearTo);
            $startDate     = $resolved['start']->toDateString();
            $endDate       = $resolved['end']->toDateString();
            $periodDisplay = $resolved['label'];
        }

        $statusFilter = (string) $request->input('status', 'all');

        $query = Booking::with(['user', 'items.equipment', 'payments', 'penalties'])
            ->orderByDesc('start_date')
            ->orderByDesc('id');

        if ($periodMode !== 'all') {
            $query->whereDate('start_date', '>=', $startDate)
                  ->whereDate('start_date', '<=', $endDate);
        }

        if ($statusFilter !== '' && $statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }

        $bookings = $query->get()->map(function (Booking $booking) {
            $booking->status_meta = $this->formatStatusMeta($booking->status);
            $booking->valid_paid  = (int) $booking->payments->where('status', Payment::VALID)->sum('amount');
            $booking->penalty_sum = (int) $booking->penalties->sum('amount');
            $booking->grand_total = (int) $booking->total_price + $booking->penalty_sum;

            $isCancelled         = in_array($booking->status, self::CANCELLED_STATUSES, true);
            $booking->unpaid_due = $isCancelled
                ? 0
                : max(0, $booking->grand_total - $booking->valid_paid);

            $booking->items_inline = $booking->items->map(function ($item) {
                $name = $item->equipment->name ?? 'Alat #' . $item->equipment_id;
                return $name . ' ×' . $item->qty;
            })->implode(', ');

            $itemNames = $booking->items->map(fn ($i) => $i->equipment->name ?? '')->filter()->implode(' ');
            $booking->search_index = mb_strtolower(
                ($booking->code ?? '') . ' ' .
                ($booking->user->name ?? '') . ' ' .
                ($booking->user->no_hp ?? '') . ' ' .
                $itemNames
            );

            // Payload aman untuk Modal Detail Transaksi
            $booking->detail_payload = [
                'code'          => $booking->code,
                'customer'      => $booking->user->name ?? '-',
                'phone'         => $booking->user->no_hp ?? '-',
                'schedule'      => optional($booking->start_date)->format('d M Y') . ' s/d ' . optional($booking->end_date)->format('d M Y') . ' (' . $booking->total_days . ' hari)',
                'status_label'  => $booking->status_meta['label'],
                'notes'         => $booking->notes ?: 'Tidak ada catatan.',
                'rental_total'  => 'Rp ' . number_format($booking->total_price, 0, ',', '.'),
                'valid_paid'    => 'Rp ' . number_format($booking->valid_paid, 0, ',', '.'),
                'penalty_total' => 'Rp ' . number_format($booking->penalty_sum, 0, ',', '.'),
                'grand_total'   => 'Rp ' . number_format($booking->grand_total, 0, ',', '.'),
                'unpaid_due'    => 'Rp ' . number_format($booking->unpaid_due, 0, ',', '.'),
                // Nilai numerik & status batal untuk menentukan tampilan baris Sisa Tagihan di modal
                'unpaid_amount' => (int) $booking->unpaid_due,
                'is_cancelled'  => $isCancelled,
                'items'         => $booking->items->map(fn ($i) => [
                    'name'     => $i->equipment->name ?? 'Alat #' . $i->equipment_id,
                    'qty'      => $i->qty,
                    'rate'     => 'Rp ' . number_format($i->price_per_day, 0, ',', '.'),
                    'subtotal' => 'Rp ' . number_format($i->subtotal, 0, ',', '.'),
                ])->values()->all(),
                'penalties'     => $booking->penalties->map(fn ($p) => [
                    'type'   => ucfirst($p->type),
                    'amount' => 'Rp ' . number_format($p->amount, 0, ',', '.'),
                    'note'   => $p->note ?: '-',
                ])->values()->all(),
            ];

            return $booking;
        });

        $periodMeta = [
            'mode'           => $mode,
            'selectedMonth'  => $selectedMonth,
            'selectedYear'   => $selectedYear,
            'yearFrom'       => $yearFrom,
            'yearTo'         => $yearTo,
            'monthOptions'   => self::MONTH_NAMES,
            'availableYears' => $availableYears,
            'periodDisplay'  => $periodDisplay,
        ];

        return [$startDate, $endDate, $statusFilter, $periodMode, $bookings, $periodMeta];
    }

    private function statusFilterOptions(): array
    {
        return [
            'all'                        => 'Semua Status',
            Booking::MENUNGGU_PEMBAYARAN => 'Menunggu Pembayaran',
            Booking::MENUNGGU_VERIFIKASI => 'Menunggu Verifikasi',
            Booking::DIKONFIRMASI        => 'Dikonfirmasi',
            Booking::DIAMBIL             => 'Sedang Disewa',
            Booking::SELESAI             => 'Selesai',
            Booking::DIBATALKAN          => 'Dibatalkan',
        ];
    }

    private function formatStatusMeta(?string $status): array
    {
        return match ($status) {
            Booking::MENUNGGU_PEMBAYARAN, 'pending' => [
                'label' => 'Menunggu Pembayaran',
                'badge' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            ],
            Booking::MENUNGGU_VERIFIKASI => [
                'label' => 'Menunggu Verifikasi',
                'badge' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            ],
            Booking::DIKONFIRMASI, 'confirmed' => [
                'label' => 'Dikonfirmasi',
                'badge' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
            ],
            Booking::DIAMBIL, 'ongoing', 'disewa' => [
                'label' => 'Sedang Disewa',
                'badge' => 'bg-primary-subtle text-primary-emphasis border border-primary-subtle',
            ],
            Booking::SELESAI, 'completed' => [
                'label' => 'Selesai',
                'badge' => 'bg-success-subtle text-success-emphasis border border-success-subtle',
            ],
            Booking::DIBATALKAN, 'cancelled' => [
                'label' => 'Dibatalkan',
                'badge' => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
            ],
            default => [
                'label' => ucfirst(str_replace('_', ' ', (string) $status)),
                'badge' => 'bg-secondary-subtle text-secondary-emphasis',
            ],
        };
    }
}