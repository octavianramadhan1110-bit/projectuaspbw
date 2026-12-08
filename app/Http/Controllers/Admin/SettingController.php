<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        $settings = [
            'nama_toko'            => Setting::get('nama_toko', 'WB Adventure Outdoor Rental'),
            'no_wa'                => Setting::get('no_wa', '6282151986621'),
            'alamat_basecamp'      => Setting::get('alamat_basecamp', 'Cijambe, Kabupaten Subang, Jawa Barat'),
            'jam_operasional'      => Setting::get('jam_operasional', '08.00 - 21.00 WIB'),
            'bank_nama'            => Setting::get('bank_nama', 'BCA / SeaBank'),
            'bank_rekening'        => Setting::get('bank_rekening', '1234567890'),
            'bank_atas_nama'       => Setting::get('bank_atas_nama', 'WB Adventure Subang'),
            'denda_telat_per_hari' => Setting::get('denda_telat_per_hari', '15000'),
            'syarat_jaminan'       => Setting::get('syarat_jaminan', 'KTP / SIM Asli yang masih berlaku'),
        ];

        return view('admin.settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'nama_toko'            => 'required|string|max:120',
            'no_wa'                => 'required|string|max:25',
            'alamat_basecamp'      => 'required|string|max:255',
            'jam_operasional'      => 'required|string|max:100',
            'bank_nama'            => 'required|string|max:80',
            'bank_rekening'        => 'required|string|max:80',
            'bank_atas_nama'       => 'required|string|max:120',
            'denda_telat_per_hari' => 'required|integer|min:0',
            'syarat_jaminan'       => 'required|string|max:255',
        ]);

        foreach ($validated as $key => $value) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => (string) $value]
            );
        }

        return back()->with('success', 'Pengaturan sistem berhasil disimpan.');
    }
}