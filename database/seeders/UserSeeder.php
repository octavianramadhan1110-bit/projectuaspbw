<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // PASSWORD SEMENTARA, hanya untuk pengembangan. Ganti sebelum dipakai sungguhan.
        $akun = [
            ['name' => 'Owner WB',      'email' => 'owner@wb.test',     'phone' => '081200000001', 'role' => 'owner'],
            ['name' => 'Admin WB',      'email' => 'admin@wb.test',     'phone' => '081200000002', 'role' => 'admin'],
            ['name' => 'Pelanggan Uji', 'email' => 'pelanggan@wb.test', 'phone' => '081200000003', 'role' => 'pelanggan'],
        ];

        foreach ($akun as $a) {
            User::forceCreate($a + [
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
        }
    }
}
