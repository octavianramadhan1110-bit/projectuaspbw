<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            'denda_per_hari'  => '20000',                 // contoh, sesuaikan PRD
            'nama_rekening'   => 'WB Adventure',
            'no_rekening'     => '0000000000',            // ganti dengan rekening asli
            'bank'            => 'BCA',
            'jam_operasional' => '08.00 - 20.00 WIB',
        ];

        foreach ($data as $key => $value) {
            Setting::create(['key' => $key, 'value' => $value]);
        }
    }
}
