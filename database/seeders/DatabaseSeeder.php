<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Urutan penting: kategori harus ada sebelum alat.
        $this->call([
            UserSeeder::class,
            CategorySeeder::class,
            EquipmentSeeder::class,
            SettingSeeder::class,
        ]);
    }
}
