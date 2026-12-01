<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Equipment;
use Illuminate\Database\Seeder;

class EquipmentSeeder extends Seeder
{
    public function run(): void
    {
        // [kategori, nama, harga per hari (rupiah), stok]
        $data = [
            ['Tenda', 'Tenda Dome Kapasitas 2 Orang', 35000, 6],
            ['Tenda', 'Tenda Dome Kapasitas 4 Orang', 55000, 4],
            ['Carrier & Tas', 'Carrier 60L', 30000, 8],
            ['Carrier & Tas', 'Daypack 25L', 15000, 8],
            ['Alat Masak', 'Kompor Portable + Gas', 15000, 10],
            ['Alat Masak', 'Nesting Set', 10000, 10],
            ['Perlengkapan Tidur', 'Sleeping Bag', 15000, 12],
            ['Perlengkapan Tidur', 'Matras Gulung', 7000, 15],
            ['Perlengkapan Tidur', 'Hammock', 12000, 6],
            ['Aksesoris', 'Headlamp', 8000, 10],
            ['Aksesoris', 'Trekking Pole (sepasang)', 15000, 6],
            ['Aksesoris', 'Rain Cover Carrier', 5000, 10],
        ];

        foreach ($data as [$kategori, $nama, $harga, $stok]) {
            Equipment::create([
                'category_id'   => Category::where('name', $kategori)->value('id'),
                'name'          => $nama,
                'description'   => 'Contoh data alat. Ganti dengan data asli toko.',
                'price_per_day' => $harga,
                'stock_total'   => $stok,
                'is_active'     => true,
            ]);
        }
    }
}
