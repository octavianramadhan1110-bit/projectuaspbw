<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Equipment;
use App\Models\Setting;
use Illuminate\Support\Str;

/**
 * HomeController
 * Menangani halaman beranda publik (`/`), tampilan profil basecamp,
 * 8 kategori utama, dan katalog alat aktif beserta sisa stok hari ini.
 */
class HomeController extends Controller
{
    /**
     * 8 kategori utama pada beranda agar layout grid 4x2 dan filter katalog tetap konsisten.
     */
    private const DEFAULT_HOME_CATEGORIES = [
        [
            'slug'     => 'tenda',
            'name'     => 'Tenda',
            'subtitle' => 'Kap. 2 - 6 Orang',
            'image'    => 'images/category/tenda.jpg',
        ],
        [
            'slug'     => 'carrier',
            'name'     => 'Tas & Carrier',
            'subtitle' => 'Carrier & Daypack',
            'image'    => 'images/category/carrier.jpg',
        ],
        [
            'slug'     => 'masak',
            'name'     => 'Alat Masak',
            'subtitle' => 'Kompor, Nesting, Gas',
            'image'    => 'images/category/alat-masak.jpg',
        ],
        [
            'slug'     => 'tidur',
            'name'     => 'Alat Tidur',
            'subtitle' => 'Sleeping Bag & Matras',
            'image'    => 'images/category/alat-tidur.jpg',
        ],
        [
            'slug'     => 'penerangan',
            'name'     => 'Penerangan',
            'subtitle' => 'Headlamp & Lentera',
            'image'    => 'images/category/penerangan.jpg',
        ],
        [
            'slug'     => 'camp-gear',
            'name'     => 'Camp Gear',
            'subtitle' => 'Kursi, Meja, Flysheet',
            'image'    => 'images/category/camp-gear.jpg',
        ],
        [
            'slug'     => 'pakaian',
            'name'     => 'Pakaian & Sepatu',
            'subtitle' => 'Jaket, Sepatu, Ponco',
            'image'    => 'images/category/pakaian-sepatu.jpg',
        ],
        [
            'slug'     => 'beli',
            'name'     => 'Logistik & Beli',
            'subtitle' => 'Hand Warmer, Emergency Blanket',
            'image'    => 'images/category/logistik.jpg',
        ],
    ];

    /**
     * Menampilkan halaman beranda dengan 8 kategori beranda & katalog alat aktif dari database.
     */
    public function index()
    {
        $dbCategories = Category::withCount([
            'equipment' => fn ($query) => $query->where('is_active', true),
        ])
            ->orderBy('name')
            ->get();

        $categories = collect(self::DEFAULT_HOME_CATEGORIES)->map(function (array $cat) {
            return (object) $cat;
        });

        $defaultSlugs = $categories->pluck('slug')->all();
        $extraFilterCategories = $dbCategories
            ->filter(fn (Category $cat) => !in_array($this->resolveFilterKey($cat->slug), $defaultSlugs, true))
            ->map(fn (Category $cat) => (object) ['slug' => $cat->slug, 'name' => $cat->name]);

        $filterCategories = $categories->concat($extraFilterCategories)->values();

        $bookedQuantities = Equipment::activeBookedQuantities();

        $equipments = Equipment::with('category')
            ->where('is_active', true)
            ->orderBy('category_id')
            ->orderBy('name')
            ->get()
            ->map(function (Equipment $equipment) use ($bookedQuantities) {
                $booked = (int) ($bookedQuantities[$equipment->id] ?? 0);
                $categorySlug = $equipment->category?->slug;

                $equipment->available_stock = max(0, (int) $equipment->stock_total - $booked);
                $equipment->filter_key      = $this->resolveFilterKey($categorySlug);
                $equipment->is_sale_only    = $equipment->isSaleOnly();
                $equipment->display_photo   = $this->resolveEquipmentPhoto(
                    $equipment->photo,
                    $categorySlug
                );

                return $equipment;
            });

        $cart      = session('keranjang', []);
        $storeInfo = Setting::operationalInfo();
        $waUrl     = Setting::whatsappUrl();

        return view('public.home', compact('categories', 'filterCategories', 'equipments', 'cart', 'storeInfo', 'waUrl'));
    }

    /**
     * Menyelaraskan slug kategori database dengan key filter 8 kategori beranda.
     */
    private function resolveFilterKey(?string $slug): string
    {
        $slug = strtolower((string) $slug);

        $keywordMap = [
            'tenda'      => 'tenda',
            'carrier'    => 'carrier',
            'tas'        => 'carrier',
            'masak'      => 'masak',
            'tidur'      => 'tidur',
            'penerangan' => 'penerangan',
            'lampu'      => 'penerangan',
            'camp'       => 'camp-gear',
            'pakaian'    => 'pakaian',
            'sepatu'     => 'pakaian',
            'beli'       => 'beli',
            'logistik'   => 'beli',
        ];

        foreach ($keywordMap as $keyword => $target) {
            if (str_contains($slug, $keyword)) {
                return $target;
            }
        }

        return $slug !== '' ? $slug : 'lainnya';
    }

    /**
     * Memastikan foto lokal `images/...` yang belum tersedia di public fallback ke gambar kategori.
     */
    private function resolveEquipmentPhoto(?string $photo, ?string $categorySlug): string
    {
        $fallback = $this->resolveCategoryCoverImage($categorySlug);

        if (empty($photo)) {
            return $fallback;
        }

        if (Str::startsWith($photo, ['http://', 'https://'])) {
            return $photo;
        }

        if (Str::startsWith($photo, ['images/']) && !file_exists(public_path($photo))) {
            return $fallback;
        }

        return $photo;
    }

    /**
     * Memetakan slug kategori ke gambar kategori yang tersedia di `public/images/category/`.
     */
    private function resolveCategoryCoverImage(?string $slug): string
    {
        $filterKey = $this->resolveFilterKey($slug);

        foreach (self::DEFAULT_HOME_CATEGORIES as $cat) {
            if ($cat['slug'] === $filterKey && file_exists(public_path($cat['image']))) {
                return $cat['image'];
            }
        }

        return 'images/category/tenda.jpg';
    }
}
