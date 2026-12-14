<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Mengelola halaman ringkasan utama (Dashboard) untuk role Admin.
 */
class DashboardController extends Controller
{
    /**
     * Tampilkan KPI inventaris, stok siap sewa, distribusi kategori, dan item terbaru.
     */
    public function index()
    {
        // Hitung stok yang sedang tertahan booking aktif agar angka kesiapan gudang akurat.
        $bookedQuantities = Equipment::activeBookedQuantities();
        $allEquipment     = Equipment::with('category')->get();

        $totalAlat    = $allEquipment->count();
        $alatAktif    = $allEquipment->where('is_active', true)->count();
        $alatNonaktif = $totalAlat - $alatAktif;
        $totalStok    = (int) $allEquipment->sum('stock_total');

        $allEquipmentWithAvail = $allEquipment->map(function (Equipment $item) use ($bookedQuantities) {
            $booked                = (int) ($bookedQuantities[$item->id] ?? 0);
            $item->available_stock = max(0, (int) $item->stock_total - $booked);
            $item->display_photo   = $this->resolveAdminThumb($item->photo, $item->category?->slug);

            return $item;
        });

        $totalTersedia  = (int) $allEquipmentWithAvail->where('is_active', true)->sum('available_stock');
        $totalDibooking = max(0, $totalStok - $totalTersedia);
        $stokSiapPersen = $totalStok > 0 ? (int) min(100, round(($totalTersedia / $totalStok) * 100)) : 0;

        $lowStockItems = $allEquipmentWithAvail
            ->where('is_active', true)
            ->filter(fn (Equipment $item) => $item->available_stock <= 2)
            ->sortBy('available_stock')
            ->values();

        $rekapKategori = Category::withCount('equipment')
            ->withSum('equipment', 'stock_total')
            ->orderByDesc('equipment_sum_stock_total')
            ->orderBy('name')
            ->get()
            ->map(function (Category $cat) use ($totalStok) {
                $unit             = (int) ($cat->equipment_sum_stock_total ?? 0);
                $cat->stock_share = $totalStok > 0 ? (int) min(100, round(($unit / $totalStok) * 100)) : 0;

                return $cat;
            });

        $totalKategori  = $rekapKategori->count();
        $kategoriTerisi = $rekapKategori->where('equipment_count', '>', 0)->count();

        $totalUser      = User::count();
        $totalStaf      = User::whereIn('role', ['owner', 'admin', 'kasir'])->count();
        $totalPelanggan = User::where('role', 'pelanggan')->count();
        $totalBooking   = Booking::count();

        $alatTerbaru = $allEquipmentWithAvail
            ->sortByDesc('id')
            ->take(5)
            ->values();

        return view('admin.dashboard', compact(
            'totalAlat',
            'alatAktif',
            'alatNonaktif',
            'totalStok',
            'totalTersedia',
            'totalDibooking',
            'stokSiapPersen',
            'lowStockItems',
            'totalKategori',
            'kategoriTerisi',
            'totalUser',
            'totalStaf',
            'totalPelanggan',
            'totalBooking',
            'rekapKategori',
            'alatTerbaru'
        ));
    }

    /**
     * Tentukan URL thumbnail alat dengan fallback gambar 8 kategori jika file lokal belum tersedia.
     */
    private function resolveAdminThumb(?string $photo, ?string $categorySlug): ?string
    {
        if (empty($photo)) {
            return null;
        }

        if (Str::startsWith($photo, ['http://', 'https://', 'storage/'])) {
            return $photo;
        }

        if (Str::startsWith($photo, ['images/'])) {
            if (file_exists(public_path($photo))) {
                return $photo;
            }

            $slug        = strtolower((string) $categorySlug);
            $fallbackMap = [
                'tenda'      => 'images/category/tenda.jpg',
                'carrier'    => 'images/category/carrier.jpg',
                'masak'      => 'images/category/alat-masak.jpg',
                'tidur'      => 'images/category/alat-tidur.jpg',
                'penerangan' => 'images/category/penerangan.jpg',
                'camp'       => 'images/category/camp-gear.jpg',
                'pakaian'    => 'images/category/pakaian-sepatu.jpg',
                'beli'       => 'images/category/logistik.jpg',
                'logistik'   => 'images/category/logistik.jpg',
            ];

            foreach ($fallbackMap as $keyword => $path) {
                if (str_contains($slug, $keyword) && file_exists(public_path($path))) {
                    return $path;
                }
            }

            return 'images/category/tenda.jpg';
        }

        return 'storage/' . ltrim($photo, '/');
    }
}
