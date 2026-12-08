<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Equipment;
use App\Models\User;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $totalAlat     = Equipment::count();
        $totalStok     = Equipment::sum('stock_total');$totalKategori = Category::count();
        $totalUser     = User::count();$totalBooking  = Booking::count();

        $rekapKategori = Category::withCount('equipment')
            ->withSum('equipment', 'stock_total')
            ->orderBy('name')
            ->get();

        $alatTerbaru = Equipment::with('category')
            ->latest()
            ->take(5)
            ->get();

        return view('admin.dashboard', compact(
            'totalAlat',
            'totalStok',
            'totalKategori',
            'totalUser',
            'totalBooking',
            'rekapKategori',
            'alatTerbaru'
        ));
    }
}