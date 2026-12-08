<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Equipment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class EquipmentSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Tenda & Shelter',
            'Carrier & Tas',
            'Alat Tidur',
            'Alat Masak & Logistik',
            'Penerangan',
        ];

        $catMap = [];
        foreach ($categories as $catName) {
            $cat = Category::firstOrCreate(
                ['slug' => Str::slug($catName)],
                ['name' => $catName]
            );
            $catMap[$catName] = $cat->id;
        }

        $items = [
            [
                'category_id'   => $catMap['Tenda & Shelter'],
                'name'          => 'Tenda Kapasitas 2 Orang',
                'description'   => 'Tenda double layer anti hujan kapasitas 2-3 orang.',
                'price_per_day' => 25000,
                'stock_total'   => 8,
                'photo'         => 'images/category/tenda.jpg',
                'is_active'     => true,
            ],
            [
                'category_id'   => $catMap['Tenda & Shelter'],
                'name'          => 'Tenda Kapasitas 4 Orang',
                'description'   => 'Tenda keluarga/rombongan double layer frame alloy.',
                'price_per_day' => 35000,
                'stock_total'   => 6,
                'photo'         => 'images/category/tenda.jpg',
                'is_active'     => true,
            ],
            [
                'category_id'   => $catMap['Carrier & Tas'],
                'name'          => 'Carrier 60L',
                'description'   => 'Tas gunung 60 liter lengkap dengan rain cover.',
                'price_per_day' => 25000,
                'stock_total'   => 7,
                'photo'         => 'images/category/carrier.jpg',
                'is_active'     => true,
            ],
            [
                'category_id'   => $catMap['Alat Tidur'],
                'name'          => 'Sleeping Bag Polar',
                'description'   => 'Sleeping bag bahan polar hangat untuk suhu dingin.',
                'price_per_day' => 10000,
                'stock_total'   => 15,
                'photo'         => 'images/category/sleeping-bag.jpg',
                'is_active'     => true,
            ],
            [
                'category_id'   => $catMap['Alat Tidur'],
                'name'          => 'Matras Camping',
                'description'   => 'Matras gulung spon anti lembap.',
                'price_per_day' => 5000,
                'stock_total'   => 20,
                'photo'         => 'images/category/matras.jpg',
                'is_active'     => true,
            ],
            [
                'category_id'   => $catMap['Alat Masak & Logistik'],
                'name'          => 'Kompor Portable Mini',
                'description'   => 'Kompor windproof lipat ringan untuk pendakian.',
                'price_per_day' => 10000,
                'stock_total'   => 10,
                'photo'         => 'images/category/kompor.jpg',
                'is_active'     => true,
            ],
            [
                'category_id'   => $catMap['Penerangan'],
                'name'          => 'Headlamp LED',
                'description'   => 'Senter kepala cahaya terang hemat baterai.',
                'price_per_day' => 8000,
                'stock_total'   => 12,
                'photo'         => 'images/category/headlamp.jpg',
                'is_active'     => true,
            ],
        ];

        foreach ($items as $item) {
            Equipment::firstOrCreate(['name' => $item['name']], $item);
        }
    }
}