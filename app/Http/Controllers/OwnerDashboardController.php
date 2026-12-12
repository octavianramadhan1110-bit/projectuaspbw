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

    /**
     * Dashboard Ringkasan Eksekutif Owner (Berbasis Periode Konsisten & Sinyal Keputusan).
     */
    public function index(Request $request)
    {
        $range = (string) $request->query('range', 'month');
        if (! in_array($range, ['week', 'month', 'year', 'all'], true)) {
            $range = 'month';
        }

        [
            'start'      => $periodStart,
            'end'        => $periodEnd,
            'prevStart'  => $prevStart,
            'prevEnd'    => $prevEnd,
            'label'      => $periodLabel,
            'prevLabel'  => $prevPeriodLabel,
        ] = $this->resolveDashboardRange($range);

        // 1. Omzet Masuk (Cash Terverifikasi: Sewa Valid + Denda) sesuai periode terpilih
        $rentalCashQuery  = Payment::where('status', Payment::VALID);
        $penaltyCashQuery = Penalty::query();
        if ($periodStart && $periodEnd) {
            $rentalCashQuery->whereBetween('created_at', [$periodStart, $periodEnd]);
            $penaltyCashQuery->whereBetween('created_at', [$periodStart, $periodEnd]);
        }

        $periodRentalCash  = (int) $rentalCashQuery->sum('amount');
        $periodPenaltyCash = (int) $penaltyCashQuery->sum('amount');
        $periodCashRevenue = $periodRentalCash + $periodPenaltyCash;

        $revenueGrowthPct = null;
        if ($prevStart && $prevEnd) {
            $prevCashRevenue = (int) Payment::where('status', Payment::VALID)
                ->whereBetween('created_at', [$prevStart, $prevEnd])
                ->sum('amount')
                + (int) Penalty::whereBetween('created_at', [$prevStart, $prevEnd])->sum('amount');
            $revenueGrowthPct = $this->calculateGrowthPercent($periodCashRevenue, $prevCashRevenue);
        }

        // 2. Booking pada periode terpilih (untuk Piutang, Order Valid, AOV, Cancel Rate)
        $bookingsQuery = Booking::with(['payments', 'penalties']);
        if ($periodStart && $periodEnd) {
            $bookingsQuery->whereBetween('created_at', [$periodStart, $periodEnd]);
        }
        $periodBookings = $bookingsQuery->get();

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

        // 3. Piutang / Sisa Belum Lunas (dari order valid pada periode terpilih)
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

        // 5. Grafik Tren Omzet & Transaksi (mengikuti filter periode terpilih)
        $trendChart = $this->buildExecutiveTrendChart($range, $periodStart, $periodEnd);

        // 6. Kontribusi Omzet per Kategori (dalam Rupiah, mengikuti periode terpilih)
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

        $itemStatsQuery = DB::table('booking_items')
            ->join('bookings', 'booking_items.booking_id', '=', 'bookings.id')
            ->whereNotIn('bookings.status', self::CANCELLED_STATUSES);

        if ($periodStart && $periodEnd) {
            $itemStatsQuery->whereBetween('bookings.created_at', [$periodStart, $periodEnd]);
        }

        $itemStatsMap = $itemStatsQuery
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

        // 8. Sinyal Keputusan Bisnis (Restock Candidates & Dead Stock)
        $restockCandidates = $equipmentAnalytics
            ->filter(fn ($row) => $row->available_now <= 1 || ($row->rent_count >= 2 && $row->demand_ratio >= 0.8))
            ->sortByDesc('demand_ratio')
            ->take(3)
            ->values();

        $deadStockItems = $equipmentAnalytics
            ->filter(fn ($row) => $row->rent_count === 0)
            ->values();

        return view('owner.dashboard', compact(
            'range',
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
     * Menentukan rentang tanggal konsisten untuk Dashboard Owner.
     */
    private function resolveDashboardRange(string $range): array
    {
        $now = now();

        return match ($range) {
            'week' => [
                'start'     => $now->copy()->subDays(6)->startOfDay(),
                'end'       => $now->copy()->endOfDay(),
                'prevStart' => $now->copy()->subDays(13)->startOfDay(),
                'prevEnd'   => $now->copy()->subDays(7)->endOfDay(),
                'label'     => $now->copy()->subDays(6)->format('d M') . ' – ' . $now->format('d M Y'),
                'prevLabel' => 'mgg lalu',
            ],
            'year' => [
                'start'     => $now->copy()->startOfYear(),
                'end'       => $now->copy()->endOfDay(),
                'prevStart' => $now->copy()->subYear()->startOfYear(),
                'prevEnd'   => $now->copy()->subYear()->endOfYear(),
                'label'     => 'Jan – ' . $now->format('M Y'),
                'prevLabel' => 'tahun lalu',
            ],
            'all' => [
                'start'     => null,
                'end'       => null,
                'prevStart' => null,
                'prevEnd'   => null,
                'label'     => 'Semua Waktu',
                'prevLabel' => null,
            ],
            default => [
                'start'     => $now->copy()->startOfMonth(),
                'end'       => $now->copy()->endOfDay(),
                'prevStart' => $now->copy()->subMonthNoOverflow()->startOfMonth(),
                'prevEnd'   => $now->copy()->subMonthNoOverflow()->endOfMonth(),
                'label'     => $now->copy()->startOfMonth()->format('d M') . ' – ' . $now->format('d M Y'),
                'prevLabel' => 'bln lalu',
            ],
        };
    }

    /**
     * Membangun data Grafik Tren Omzet sesuai periode atas:
     * - week  : Harian (7 hari terakhir)
     * - month : Mingguan (Mgg 1 - Mgg 4/5 bulan ini)
     * - year  : Bulanan (Jan - bulan berjalan)
     * - all   : Bulanan (12 bulan terakhir)
     */
    private function buildExecutiveTrendChart(string $range, ?Carbon $start, ?Carbon $end): array
    {
        $labels  = [];
        $revenue = [];
        $orders  = [];

        if ($range === 'week') {
            $cursor = ($start ?? now()->copy()->subDays(6))->copy()->startOfDay();
            $limit  = ($end ?? now())->copy()->startOfDay();

            while ($cursor->lte($limit)) {
                $dayStr    = $cursor->toDateString();
                $labels[]  = $cursor->format('D, d M');
                $revenue[] = (int) Payment::where('status', Payment::VALID)
                    ->whereDate('created_at', $dayStr)
                    ->sum('amount')
                    + (int) Penalty::whereDate('created_at', $dayStr)->sum('amount');
                $orders[]  = Booking::whereNotIn('status', self::CANCELLED_STATUSES)
                    ->whereDate('created_at', $dayStr)
                    ->count();

                $cursor->addDay();
            }
        } elseif (in_array($range, ['year', 'all'], true)) {
            $months = $range === 'year'
                ? max(1, (int) now()->month)
                : 12;
            $base = $range === 'year'
                ? now()->copy()->startOfYear()
                : now()->copy()->startOfMonth()->subMonths(11);

            for ($i = 0; $i < $months; $i++) {
                $mStart = $base->copy()->addMonths($i)->startOfMonth();
                $mEnd   = $mStart->copy()->endOfMonth();

                $labels[]  = $mStart->format('M y');
                $revenue[] = (int) Payment::where('status', Payment::VALID)
                    ->whereBetween('created_at', [$mStart, $mEnd])
                    ->sum('amount')
                    + (int) Penalty::whereBetween('created_at', [$mStart, $mEnd])->sum('amount');
                $orders[]  = Booking::whereNotIn('status', self::CANCELLED_STATUSES)
                    ->whereBetween('created_at', [$mStart, $mEnd])
                    ->count();
            }
        } else {
            // Bulanan: kelompokkan per pekan (Mgg 1, Mgg 2, ...)
            $cursor = ($start ?? now()->copy()->startOfMonth())->copy()->startOfDay();
            $limit  = ($end ?? now())->copy()->endOfDay();
            $weekNo = 1;

            while ($cursor->lte($limit)) {
                $bucketStart = $cursor->copy()->startOfDay();
                $bucketEnd   = $cursor->copy()->addDays(6)->endOfDay();
                if ($bucketEnd->gt($limit)) {
                    $bucketEnd = $limit->copy();
                }

                $labels[]  = 'Mgg ' . $weekNo . ' (' . $bucketStart->format('d') . '–' . $bucketEnd->format('d M') . ')';
                $revenue[] = (int) Payment::where('status', Payment::VALID)
                    ->whereBetween('created_at', [$bucketStart, $bucketEnd])
                    ->sum('amount')
                    + (int) Penalty::whereBetween('created_at', [$bucketStart, $bucketEnd])->sum('amount');
                $orders[]  = Booking::whereNotIn('status', self::CANCELLED_STATUSES)
                    ->whereBetween('created_at', [$bucketStart, $bucketEnd])
                    ->count();

                $cursor = $bucketEnd->copy()->addSecond()->startOfDay();
                $weekNo++;
            }
        }

        return [
            'labels'  => $labels,
            'revenue' => $revenue,
            'orders'  => $orders,
        ];
    }

    /**
     * Membangun kontribusi omzet (Rupiah) per kategori sesuai periode terpilih.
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

        return [
            'totalRevenue' => $totalRevenue,
            'items'        => $items,
        ];
    }

    /**
     * Halaman Laporan Minimalis (Transaksi & Audit Stok/Performa Aset).
     */
    public function report(Request $request)
    {
        [$startDate, $endDate, $statusFilter, $periodMode, $bookings] = $this->queryFilteredReport($request);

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

        return view('owner.laporan', compact(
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
        [$startDate, $endDate, $statusFilter, $periodMode, $bookings] = $this->queryFilteredReport($request);

        $fileName = $periodMode === 'all'
            ? sprintf('laporan-wb-adventure-semua-periode-%s.csv', now()->format('Ymd'))
            : sprintf('laporan-wb-adventure-%s-sd-%s.csv', $startDate, $endDate);

        return response()->streamDownload(function () use ($bookings, $startDate, $endDate, $statusFilter, $periodMode) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            $periodText = $periodMode === 'all'
                ? 'Semua Periode Transaksi'
                : ($startDate . ' s/d ' . $endDate);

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

    private function buildKpiSparklines(int $totalStockUnits): array
    {
        $days = collect();
        for ($i = 6; $i >= 0; $i--) {
            $days->push(now()->subDays($i)->toDateString());
        }

        $start = $days->first() . ' 00:00:00';

        $paymentsByDay = Payment::where('status', Payment::VALID)
            ->where('created_at', '>=', $start)
            ->get()
            ->groupBy(fn ($p) => $p->created_at->toDateString());

        $penaltiesByDay = Penalty::where('created_at', '>=', $start)
            ->get()
            ->groupBy(fn ($p) => $p->created_at->toDateString());

        $bookingsByDay = Booking::whereNotIn('status', self::CANCELLED_STATUSES)
            ->where('created_at', '>=', $start)
            ->get()
            ->groupBy(fn ($b) => $b->created_at->toDateString());

        $customersByDay = User::where('role', 'pelanggan')
            ->where('created_at', '>=', $start)
            ->get()
            ->groupBy(fn ($u) => $u->created_at->toDateString());

        $revSeries  = [];
        $ordSeries  = [];
        $custSeries = [];
        $utilSeries = [];

        foreach ($days as $day) {
            $rev = (int) ($paymentsByDay->get($day)?->sum('amount') ?? 0)
                 + (int) ($penaltiesByDay->get($day)?->sum('amount') ?? 0);
            $ord = (int) ($bookingsByDay->get($day)?->count() ?? 0);
            $cus = (int) ($customersByDay->get($day)?->count() ?? 0);

            $revSeries[]  = $rev;
            $ordSeries[]  = $ord;
            $custSeries[] = $cus;
            $utilSeries[] = $totalStockUnits > 0 ? min(100, $ord * 15 + 40) : 0;
        }

        return [
            'revenue'   => $revSeries,
            'orders'    => $ordSeries,
            'customers' => $custSeries,
            'stock'     => $utilSeries,
        ];
    }

    private function buildOverviewChartSeries(bool $fallbackToBookingPrice): array
    {
        $since30 = now()->subDays(29)->startOfDay();

        $validPayments30 = Payment::where('status', Payment::VALID)
            ->where('created_at', '>=', $since30)
            ->get()
            ->groupBy(fn ($p) => $p->created_at->toDateString());

        $penalties30 = Penalty::where('created_at', '>=', $since30)
            ->get()
            ->groupBy(fn ($p) => $p->created_at->toDateString());

        $bookings30 = Booking::whereNotIn('status', self::CANCELLED_STATUSES)
            ->where('created_at', '>=', $since30)
            ->get()
            ->groupBy(fn ($b) => $b->created_at->toDateString());

        $labels7  = [];
        $rev7     = [];
        $ord7     = [];
        $labels30 = [];
        $rev30    = [];
        $ord30    = [];

        for ($i = 29; $i >= 0; $i--) {
            $dateObj = now()->subDays($i);
            $key     = $dateObj->toDateString();
            $label   = $dateObj->format('d M');

            $verified = (int) ($validPayments30->get($key)?->sum('amount') ?? 0)
                      + (int) ($penalties30->get($key)?->sum('amount') ?? 0);
            $booked   = (int) ($bookings30->get($key)?->sum('total_price') ?? 0);
            $count    = (int) ($bookings30->get($key)?->count() ?? 0);

            $revenuePoint = $fallbackToBookingPrice ? $booked : $verified;

            $labels30[] = $label;
            $rev30[]    = $revenuePoint;
            $ord30[]    = $count;

            if ($i < 7) {
                $labels7[] = $label;
                $rev7[]    = $revenuePoint;
                $ord7[]    = $count;
            }
        }

        $since12m = now()->subMonths(11)->startOfMonth();

        $validPayments12 = Payment::where('status', Payment::VALID)
            ->where('created_at', '>=', $since12m)
            ->get()
            ->groupBy(fn ($p) => $p->created_at->format('Y-m'));

        $penalties12 = Penalty::where('created_at', '>=', $since12m)
            ->get()
            ->groupBy(fn ($p) => $p->created_at->format('Y-m'));

        $bookings12 = Booking::whereNotIn('status', self::CANCELLED_STATUSES)
            ->where('created_at', '>=', $since12m)
            ->get()
            ->groupBy(fn ($b) => $b->created_at->format('Y-m'));

        $labels12 = [];
        $rev12    = [];
        $ord12    = [];

        for ($m = 11; $m >= 0; $m--) {
            $monthObj   = now()->subMonths($m);
            $mKey       = $monthObj->format('Y-m');
            $labels12[] = $monthObj->format('M Y');

            $verified = (int) ($validPayments12->get($mKey)?->sum('amount') ?? 0)
                      + (int) ($penalties12->get($mKey)?->sum('amount') ?? 0);
            $booked   = (int) ($bookings12->get($mKey)?->sum('total_price') ?? 0);
            $count    = (int) ($bookings12->get($mKey)?->count() ?? 0);

            $rev12[] = $fallbackToBookingPrice ? $booked : $verified;
            $ord12[] = $count;
        }

        return [
            'revenueLabel' => $fallbackToBookingPrice ? 'Nilai Sewa (Rp)' : 'Pendapatan Terverifikasi (Rp)',
            'ranges'       => [
                '7d'  => ['labels' => $labels7, 'revenue' => $rev7, 'orders' => $ord7],
                '30d' => ['labels' => $labels30, 'revenue' => $rev30, 'orders' => $ord30],
                '12m' => ['labels' => $labels12, 'revenue' => $rev12, 'orders' => $ord12],
            ],
        ];
    }

    private function buildCategoryBreakdown(): array
    {
        $rows = DB::table('booking_items')
            ->join('bookings', 'booking_items.booking_id', '=', 'bookings.id')
            ->join('equipment', 'booking_items.equipment_id', '=', 'equipment.id')
            ->leftJoin('categories', 'equipment.category_id', '=', 'categories.id')
            ->whereNotIn('bookings.status', self::CANCELLED_STATUSES)
            ->groupBy('categories.id', 'categories.name')
            ->selectRaw('
                COALESCE(categories.name, "Lainnya") as name,
                SUM(booking_items.qty) as total_units,
                SUM(booking_items.subtotal) as total_value
            ')
            ->orderByDesc('total_units')
            ->get();

        if ($rows->isEmpty()) {
            $rows = DB::table('equipment')
                ->leftJoin('categories', 'equipment.category_id', '=', 'categories.id')
                ->where('equipment.is_active', true)
                ->groupBy('categories.id', 'categories.name')
                ->selectRaw('
                    COALESCE(categories.name, "Lainnya") as name,
                    SUM(equipment.stock_total) as total_units,
                    SUM(equipment.stock_total * equipment.price_per_day) as total_value
                ')
                ->orderByDesc('total_units')
                ->get();
        }

        $grandUnits = max(1, (int) $rows->sum('total_units'));
        $items      = [];

        foreach ($rows->take(5) as $idx => $row) {
            $units   = (int) $row->total_units;
            $items[] = [
                'dot_index' => $idx,
                'name'      => $row->name,
                'units'     => $units,
                'value'     => (int) $row->total_value,
                'percent'   => (int) round(($units / $grandUnits) * 100),
            ];
        }

        return [
            'totalUnits' => (int) $rows->sum('total_units'),
            'items'      => $items,
        ];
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

    private function makeInitials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $first = mb_substr($parts[0] ?? 'P', 0, 1);
        $last  = count($parts) > 1 ? mb_substr($parts[count($parts) - 1], 0, 1) : '';

        return mb_strtoupper($first . $last);
    }

    private function queryFilteredReport(Request $request): array
    {
        $periodMode = (string) $request->input('period', 'month');
        if (! in_array($periodMode, ['month', '7d', '30d', 'all', 'custom'], true)) {
            $periodMode = 'month';
        }

        if ($periodMode === '7d') {
            $startDate = now()->subDays(6)->toDateString();
            $endDate   = now()->toDateString();
        } elseif ($periodMode === '30d') {
            $startDate = now()->subDays(29)->toDateString();
            $endDate   = now()->toDateString();
        } elseif ($periodMode === 'custom') {
            $startDate = $request->filled('start_date')
                ? Carbon::parse($request->input('start_date'))->toDateString()
                : now()->startOfMonth()->toDateString();
            $endDate = $request->filled('end_date')
                ? Carbon::parse($request->input('end_date'))->toDateString()
                : now()->toDateString();
        } else {
            // 'month' atau 'all'
            $startDate = now()->startOfMonth()->toDateString();
            $endDate   = now()->toDateString();
        }

        if ($startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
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

        return [$startDate, $endDate, $statusFilter, $periodMode, $bookings];
    }

    private function statusFilterOptions(): array
    {
        return [
            'all'                        => 'Semua Status',
            Booking::MENUNGGU_PEMBAYARAN => 'Menunggu Pembayaran',
            Booking::MENUNGGU_VERIFIKASI => 'Menunggu Verifikasi',
            Booking::DIKONFIRMASI        => 'Dikonfirmasi',
            Booking::DIAMBIL             => 'Sedang Dipinjam',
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
            Booking::DIAMBIL, 'ongoing' => [
                'label' => 'Sedang Dipinjam',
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