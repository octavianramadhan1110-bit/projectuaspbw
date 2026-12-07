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
            ['name' => 'Owner WB',      'email' => 'owner@wb.test',     'no_hp' => '081200000001', 'role' => 'owner'],
            ['name' => 'Admin WB',      'email' => 'admin@wb.test',     'no_hp' => '081200000002', 'role' => 'admin'],
            ['name' => 'Kasir WB',      'email' => 'kasir@wb.test',     'no_hp' => '081200000003', 'role' => 'kasir'],
            ['name' => 'Pelanggan Uji', 'email' => 'pelanggan@wb.test', 'no_hp' => '081200000004', 'role' => 'pelanggan'],
        ];

        foreach ($akun as $a) {
            User::updateOrCreate(
                ['email' => $a['email']],
                [
                    'name'              => $a['name'],
                    'no_hp'             => $a['no_hp'],
                    'role'              => $a['role'],
                    'password'          => Hash::make('password'),
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}