<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Equipment;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Seed 8 kategori utama WB Adventure (termasuk kategori Sale Only / Jual Putus).
     */
    public function run(): void
    {
        $categories = [
            ['slug' => 'tenda',      'name' => 'Tenda'],
            ['slug' => 'carrier',    'name' => 'Tas & Carrier'],
            ['slug' => 'masak',      'name' => 'Alat Masak'],
            ['slug' => 'tidur',      'name' => 'Alat Tidur'],
            ['slug' => 'penerangan', 'name' => 'Penerangan'],
            ['slug' => 'camp-gear',  'name' => 'Camp Gear'],
            ['slug' => 'pakaian',    'name' => 'Pakaian & Sepatu'],
            ['slug' => 'beli',       'name' => 'Logistik & Beli'],
        ];

        foreach ($categories as $cat) {
            Category::updateOrCreate(
                ['slug' => $cat['slug']],
                ['name' => $cat['name']]
            );
        }

        // Otomatis tandai item di kategori 'beli' sebagai barang jual putus (type = jual)
        $saleCategoryIds = Category::where('slug', 'like', '%beli%')
            ->orWhere('slug', 'like', '%logistik%')
            ->pluck('id');

        if ($saleCategoryIds->isNotEmpty()) {
            Equipment::whereIn('category_id', $saleCategoryIds)
                ->update(['type' => Equipment::TYPE_JUAL]);
        }
    }
}
