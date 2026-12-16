<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

// Mengelola halaman dan pembaruan pengaturan operasional, denda, rekening, dan QRIS.
class SettingController extends Controller
{
    // Ambil data pengaturan toko, rekening bank/e-wallet, dan QRIS untuk form Admin.
    public function index()
    {
        $settings = array_merge(
            Setting::operationalInfo(),
            [
                'no_wa' => Setting::get('no_wa', '6282151986621'),
            ]
        );

        $accounts = Setting::paymentAccounts();
        $qris     = Setting::qrisInfo();

        return view('admin.settings.index', compact('settings', 'accounts', 'qris'));
    }

    // Validasi input dan simpan seluruh perubahan pengaturan ke tabel settings.
    public function update(Request $request)
    {
        $validated = $request->validate([
            'nama_toko'              => 'required|string|max:120',
            'no_wa'                  => 'required|string|max:25',
            'alamat_basecamp'        => 'required|string|max:255',
            'jam_operasional'        => 'required|string|max:100',
            'denda_tipe'             => 'required|in:persentase,nominal',
            'denda_persen'           => 'required_if:denda_tipe,persentase|nullable|integer|min:1|max:500',
            'denda_telat_per_hari'   => 'required_if:denda_tipe,nominal|nullable|integer|min:0',
            'dp_minimal_persen'      => 'required|integer|min:10|max:100',
            'syarat_jaminan'         => 'required|string|max:255',
            'accounts'               => 'required|array|min:1',
            'accounts.*.bank'        => 'required|string|max:60',
            'accounts.*.nomor'       => 'required|string|max:60',
            'accounts.*.atas_nama'   => 'required|string|max:120',
            'qris_label'             => 'nullable|string|max:150',
            'qris_image'             => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'hapus_qris'             => 'nullable|boolean',
        ], [
            'denda_persen.required_if'         => 'Persentase denda per hari wajib diisi.',
            'denda_telat_per_hari.required_if' => 'Nominal denda per hari wajib diisi.',
            'accounts.required'                => 'Minimal harus ada 1 rekening tujuan pembayaran.',
            'accounts.*.bank.required'         => 'Nama bank / e-wallet pada setiap baris rekening wajib diisi.',
            'accounts.*.nomor.required'        => 'Nomor rekening / nomor e-wallet wajib diisi.',
            'accounts.*.atas_nama.required'    => 'Atas nama rekening wajib diisi.',
            'qris_image.image'                 => 'File QRIS harus berupa gambar (JPG/PNG/WEBP).',
            'qris_image.max'                   => 'Ukuran gambar QRIS maksimal 2 MB.',
        ]);

        // Simpan pengaturan teks tunggal (nama toko, kontak, aturan denda, dan DP minimal).
        $scalarKeys = [
            'nama_toko',
            'no_wa',
            'alamat_basecamp',
            'jam_operasional',
            'denda_tipe',
            'dp_minimal_persen',
            'syarat_jaminan',
        ];

        foreach ($scalarKeys as $key) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => (string) $validated[$key]]
            );
        }

        if ($request->filled('denda_persen')) {
            Setting::updateOrCreate(
                ['key' => 'denda_persen'],
                ['value' => (string) ((int) $validated['denda_persen'])]
            );
        }

        if ($request->filled('denda_telat_per_hari')) {
            Setting::updateOrCreate(
                ['key' => 'denda_telat_per_hari'],
                ['value' => (string) ((int) $validated['denda_telat_per_hari'])]
            );
        }

        // Bersihkan & simpan daftar rekening multi-bank/e-wallet sebagai JSON
        $cleanAccounts = array_values(array_map(function (array $row) {
            return [
                'bank'      => trim($row['bank']),
                'nomor'     => trim($row['nomor']),
                'atas_nama' => trim($row['atas_nama']),
            ];
        }, $validated['accounts']));

        Setting::updateOrCreate(
            ['key' => 'rekening_list'],
            ['value' => json_encode($cleanAccounts, JSON_UNESCAPED_UNICODE)]
        );

        // Sinkronkan rekening pertama ke key lama agar tetap kompatibel
        $primary = $cleanAccounts[0];
        Setting::updateOrCreate(['key' => 'bank_nama'], ['value' => $primary['bank']]);
        Setting::updateOrCreate(['key' => 'bank_rekening'], ['value' => $primary['nomor']]);
        Setting::updateOrCreate(['key' => 'bank_atas_nama'], ['value' => $primary['atas_nama']]);

        // Simpan label & gambar QRIS
        Setting::updateOrCreate(
            ['key' => 'qris_label'],
            ['value' => trim((string) ($validated['qris_label'] ?? 'QRIS WB Adventure (Semua E-Wallet & M-Banking)'))]
        );

        $currentQris = (string) Setting::get('qris_image', '');

        if ($request->boolean('hapus_qris')) {
            if ($currentQris !== '' && Storage::disk('public')->exists($currentQris)) {
                Storage::disk('public')->delete($currentQris);
            }
            Setting::updateOrCreate(['key' => 'qris_image'], ['value' => '']);
        } elseif ($request->hasFile('qris_image')) {
            if ($currentQris !== '' && Storage::disk('public')->exists($currentQris)) {
                Storage::disk('public')->delete($currentQris);
            }
            $newPath = $request->file('qris_image')->store('qris', 'public');
            Setting::updateOrCreate(['key' => 'qris_image'], ['value' => $newPath]);
        }

        return back()->with('success', 'Pengaturan operasional, rekening, dan QRIS berhasil disimpan.');
    }
}
