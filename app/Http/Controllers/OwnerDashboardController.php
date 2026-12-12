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
     * Dashboard Ringkasan Eksekutif Owner.
     */
    public function index()
    {
        $now            = now();
        $startThisMonth = $now->copy()->startOfMonth();
        $startLastMonth = $now->copy()->subMonthNoOverflow()->startOfMonth();
        $endLastMonth   = $now->copy()->subMonthNoOverflow()->endOfMonth();

        // 1. Pendapatan Terverifikasi (Sewa Valid + Denda) & Perbandingan Bulan Lalu
        $verifiedRentalRevenue = (int) Payment::where('status', Payment::VALID)->sum('amount');
        $totalPenaltyRevenue   = (int) Penalty::sum('amount');
        $totalVerifiedRevenue  = $verifiedRentalRevenue + $totalPenaltyRevenue;
        $grossBookingValue     = (int) Booking::whereNotIn('status', self::CANCELLED_STATUSES)->sum('total_price');

        $thisMonthRevenue = (int) Payment::where('status', Payment::VALID)
            ->where('created_at', '>=', $startThisMonth)
            ->sum('amount')
            + (int) Penalty::where('created_at', '>=', $startThisMonth)->sum('amount');

        $lastMonthRevenue = (int) Payment::where('status', Payment::VALID)
            ->whereBetween('created_at', [$startLastMonth, $endLastMonth])
            ->sum('amount')
            + (int) Penalty::whereBetween('created_at', [$startLastMonth, $endLastMonth])->sum('amount');

        $revenueGrowthPct = $this->calculateGrowthPercent($thisMonthRevenue, $lastMonthRevenue);

        // 2. Transaksi & Pertumbuhan Bulan Ini
        $totalTransactions     = Booking::whereNotIn('status', self::CANCELLED_STATUSES)->count();
        $allBookingsCount      = Booking::count();
        $pendingTransactions   = Booking::whereIn('status', self::PENDING_STATUSES)->count();
        $activeTransactions    = Booking::whereIn('status', self::ACTIVE_RENTAL_STATUSES)->count();
        $completedTransactions = Booking::whereIn('status', self::COMPLETED_STATUSES)->count();

        $thisMonthOrders = Booking::whereNotIn('status', self::CANCELLED_STATUSES)
            ->where('created_at', '>=', $startThisMonth)
            ->count();
        $lastMonthOrders = Booking::whereNotIn('status', self::CANCELLED_STATUSES)
            ->whereBetween('created_at', [$startLastMonth, $endLastMonth])
            ->count();
        $ordersGrowthPct = $this->calculateGrowthPercent($thisMonthOrders, $lastMonthOrders);

        // 3. Pelanggan Terdaftar
        $totalCustomers = User::where('role', 'pelanggan')->count();
        $thisMonthCustomers = User::where('role', 'pelanggan')
            ->where('created_at', '>=', $startThisMonth)
            ->count();
        $lastMonthCustomers = User::where('role', 'pelanggan')
            ->whereBetween('created_at', [$startLastMonth, $endLastMonth])
            ->count();
        $customersGrowthPct = $this->calculateGrowthPercent($thisMonthCustomers, $lastMonthCustomers);

        // 4. Kesiapan Stok Alat Hari Ini
        $activeEquipments = Equipment::where('is_active', true)->get();
        $bookedTodayMap   = Equipment::activeBookedQuantities();

        $totalStockUnits     = (int) $activeEquipments->sum('stock_total');
        $bookedUnitsToday    = 0;
        $availableUnitsToday = 0;
        $lowStockCount       = 0;

        foreach ($activeEquipments as $item) {
            $booked    = min($item->stock_total, (int) ($bookedTodayMap[$item->id] ?? 0));
            $available = max(0, $item->stock_total - $booked);

            $bookedUnitsToday    += $booked;
            $availableUnitsToday += $available;

            if ($available <= 1) {
                $lowStockCount++;
            }
        }

        $readinessPercent = $totalStockUnits > 0
            ? (int) round(($availableUnitsToday / $totalStockUnits) * 100)
            : 0;

        // 5. Data Sparkline 7 Hari Terakhir untuk 4 Kartu KPI
        $sparklines = $this->buildKpiSparklines($totalStockUnits);

        // 6. Data Grafik Utama (7 Hari, 30 Hari, 12 Bulan)
        $chartSeries = $this->buildOverviewChartSeries($totalVerifiedRevenue === 0 && $grossBookingValue > 0);

        // 7. Donut Chart Proporsi Penyewaan per Kategori
        $categoryChart = $this->buildCategoryBreakdown();

        // 8. Top 5 Alat Paling Sering Disewa
        $topEquipmentsRaw = DB::table('booking_items')
            ->join('bookings', 'booking_items.booking_id', '=', 'bookings.id')
            ->join('equipment', 'booking_items.equipment_id', '=', 'equipment.id')
            ->leftJoin('categories', 'equipment.category_id', '=', 'categories.id')
            ->whereNotIn('bookings.status', self::CANCELLED_STATUSES)
            ->groupBy('equipment.id', 'equipment.name', 'equipment.photo', 'equipment.stock_total', 'categories.name')
            ->selectRaw('
                equipment.id,
                equipment.name,
                equipment.photo,
                equipment.stock_total,
                COALESCE(categories.name, "Tanpa Kategori") as category_name,
                COUNT(DISTINCT bookings.id) as total_bookings,
                SUM(booking_items.qty) as total_units_rented,
                SUM(booking_items.subtotal) as total_revenue
            ')
            ->orderByDesc('total_units_rented')
            ->orderByDesc('total_revenue')
            ->limit(5)
            ->get();

        $totalTopUnits = max(1, (int) $topEquipmentsRaw->sum('total_units_rented'));
        $topEquipments = $topEquipmentsRaw->map(function ($row) use ($totalTopUnits) {
            $row->photo_url = $this->resolveEquipmentPhotoUrl($row->photo);
            $row->share_pct = (int) round(($row->total_units_rented / $totalTopUnits) * 100);
            return $row;
        });

        // 9. Transaksi Terbaru (5 Pesanan Terakhir)
        $recentBookings = Booking::with(['user', 'payments', 'penalties'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(function (Booking $booking) {
                $customerName           = $booking->user->name ?? 'Pelanggan';
                $booking->customer_name = $customerName;
                $booking->initials      = $this->makeInitials($customerName);
                $booking->status_meta   = $this->formatStatusMeta($booking->status);
                $booking->penalty_sum   = (int) $booking->penalties->sum('amount');
                $booking->grand_total   = (int) $booking->total_price + $booking->penalty_sum;
                return $booking;
            });

        return view('owner.dashboard', compact(
            'verifiedRentalRevenue',
            'totalPenaltyRevenue',
            'totalVerifiedRevenue',
            'grossBookingValue',
            'revenueGrowthPct',
            'totalTransactions',
            'allBookingsCount',
            'pendingTransactions',
            'activeTransactions',
            'completedTransactions',
            'ordersGrowthPct',
            'totalCustomers',
            'thisMonthCustomers',
            'customersGrowthPct',
            'totalStockUnits',
            'bookedUnitsToday',
            'availableUnitsToday',
            'lowStockCount',
            'readinessPercent',
            'sparklines',
            'chartSeries',
            'categoryChart',
            'topEquipments',
            'recentBookings'
        ));
    }

    /**
     * Halaman Lihat & Cetak Laporan Transaksi serta Stok.
     */
    public function report(Request $request)
    {
        [$startDate, $endDate, $statusFilter, $periodMode, $bookings] = $this->queryFilteredReport($request);

        $nonCancelledBookings = $bookings->reject(
            fn (Booking $b) => in_array($b->status, self::CANCELLED_STATUSES, true)
        );

        $periodBookingTotal    = (int) $nonCancelledBookings->sum('total_price');
        $periodDisplayedRental = (int) $bookings->sum('total_price');
        $periodVerifiedPaid    = (int) $bookings->sum('valid_paid');
        $periodPenaltyTotal    = (int) $bookings->sum('penalty_sum');
        $periodNetIncome       = $periodVerifiedPaid + $periodPenaltyTotal;
        $periodGrandTotal      = $periodDisplayedRental + $periodPenaltyTotal;

        // Ringkasan Stok per Kategori & Alat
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

                $stockRows->push([
                    'category_name' => $category->name,
                    'name'          => $eq->name,
                    'price_per_day' => $eq->price_per_day,
                    'stock_total'   => $eq->stock_total,
                    'booked_qty'    => $booked,
                    'available_qty' => $available,
                    'ready_percent' => $readyPct,
                    'is_active'     => $eq->is_active,
                ]);
            }
        }

        $stockTotalAssets    = (int) $stockRows->sum('stock_total');
        $stockTotalBooked    = (int) $stockRows->sum('booked_qty');
        $stockTotalAvailable = (int) $stockRows->sum('available_qty');

        $operationalInfo = Setting::operationalInfo();
        $statusOptions   = $this->statusFilterOptions();

        return view('owner.laporan', compact(
            'startDate',
            'endDate',
            'statusFilter',
            'periodMode',
            'statusOptions',
            'bookings',
            'periodBookingTotal',
            'periodDisplayedRental',
            'periodVerifiedPaid',
            'periodPenaltyTotal',
            'periodNetIncome',
            'periodGrandTotal',
            'stockRows',
            'stockTotalAssets',
            'stockTotalBooked',
            'stockTotalAvailable',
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

        return asset('storage/' . ltrim($photo, '/'));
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
        $periodMode = (string) $request->input('period', 'range');
        if (! in_array($periodMode, ['range', 'all'], true)) {
            $periodMode = 'range';
        }

        $startDate = $request->filled('start_date')
            ? Carbon::parse($request->input('start_date'))->toDateString()
            : now()->startOfMonth()->toDateString();

        $endDate = $request->filled('end_date')
            ? Carbon::parse($request->input('end_date'))->toDateString()
            : now()->toDateString();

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

            $itemNames = $booking->items->map(fn ($i) => $i->equipment->name ?? '')->filter()->implode(' ');
            $booking->search_index = mb_strtolower(
                ($booking->code ?? '') . ' ' .
                ($booking->user->name ?? '') . ' ' .
                ($booking->user->no_hp ?? '') . ' ' .
                $itemNames
            );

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