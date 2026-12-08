<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Equipment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index()
    {
        $bookingPending = 0;
        if (Schema::hasTable('bookings') && Schema::hasColumn('bookings', 'status')) {
            $bookingPending = DB::table('bookings')
                ->whereIn('status', ['pending', 'booking'])
                ->count();
        }

        $stats = [
            'total_equipment' => Equipment::count(),
            'total_stock'     => (int) Equipment::sum('stock_total'),
            'total_category'  => Category::count(),
            'booking_pending' => $bookingPending,
        ];

        $latestEquipment = Equipment::with('category')
            ->latest('id')
            ->limit(4)
            ->get();

        $categorySummary = Category::withCount('equipment')
            ->withSum('equipment', 'stock_total')
            ->orderBy('name')
            ->get();

        return view('admin.dashboard', compact('stats', 'latestEquipment', 'categorySummary'));
    }
}
