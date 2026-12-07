<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CustomerDashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        // Placeholder sementara sebelum tabel transaksis dibuat oleh tim Kasir
        $riwayatSewa = collect([]);
        $stats = [
            'dipinjam' => 0,
            'booking'  => 0,
            'selesai'  => 0,
        ];

        return view('customer.dashboard', compact('user', 'riwayatSewa', 'stats'));
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'no_hp'    => ['required', 'string', 'max:20'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ], [
            'name.required'      => 'Nama lengkap wajib diisi.',
            'no_hp.required'     => 'Nomor WhatsApp/HP wajib diisi.',
            'password.min'       => 'Password baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $user->name  = $request->name;
        $user->no_hp = $request->no_hp;

        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        $user->save();

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function booking(Request $request)
    {
        // Jika datang dari klik tombol Sewa/Beli via query string
        if ($request->filled('alat')) {
            $keranjang = session()->get('keranjang', []);
            $nama      = $request->query('alat');
            $harga     = (int) $request->query('harga', 0);
            $tipe      = $request->query('tipe', 'sewa');
            $foto      = $request->query('foto', 'images/category/tenda.jpg');
            $key       = Str::slug($nama);

            if (isset($keranjang[$key])) {
                $keranjang[$key]['qty'] += 1;
            } else {
                $keranjang[$key] = [
                    'nama'  => $nama,
                    'harga' => $harga,
                    'tipe'  => $tipe,
                    'qty'   => 1,
                    'foto'  => $foto,
                ];
            }

            session()->put('keranjang', $keranjang);

            return redirect()->route('customer.booking')->with('success', $nama . ' ditambahkan ke keranjang.');
        }

        $user      = Auth::user();
        $keranjang = session()->get('keranjang', []);

        return view('customer.booking', compact('user', 'keranjang'));
    }

    public function syncKeranjang(Request $request)
    {
        $request->validate([
            'key'   => ['required', 'string'],
            'alat'  => ['required', 'string'],
            'harga' => ['required', 'integer', 'min:0'],
            'tipe'  => ['required', 'in:sewa,beli'],
            'qty'   => ['required', 'integer', 'min:0', 'max:20'],
            'foto'  => ['nullable', 'string'],
        ]);

        $keranjang = session()->get('keranjang', []);
        $key       = $request->key;
        $qty       = (int) $request->qty;

        if ($qty <= 0) {
            unset($keranjang[$key]);
        } else {
            $keranjang[$key] = [
                'nama'  => $request->alat,
                'harga' => (int) $request->harga,
                'tipe'  => $request->tipe,
                'qty'   => $qty,
                'foto'  => $request->foto ?? 'images/category/tenda.jpg',
            ];
        }

        session()->put('keranjang', $keranjang);

        $totalItem  = collect($keranjang)->sum('qty');
        $totalHarga = collect($keranjang)->sum(fn ($item) => $item['harga'] * $item['qty']);

        return response()->json([
            'status'      => 'ok',
            'total_item'  => $totalItem,
            'total_harga' => $totalHarga,
        ]);
    }

    public function tambahKeranjang(Request $request)
    {
        $request->validate([
            'alat'  => ['required', 'string'],
            'harga' => ['required', 'integer', 'min:0'],
            'tipe'  => ['required', 'in:sewa,beli'],
            'qty'   => ['required', 'integer', 'min:1', 'max:20'],
            'foto'  => ['nullable', 'string'],
        ]);

        $keranjang = session()->get('keranjang', []);
        $key       = Str::slug($request->alat);

        if (isset($keranjang[$key])) {
            $keranjang[$key]['qty'] += (int) $request->qty;
        } else {
            $keranjang[$key] = [
                'nama'  => $request->alat,
                'harga' => (int) $request->harga,
                'tipe'  => $request->tipe,
                'qty'   => (int) $request->qty,
                'foto'  => $request->foto ?? 'images/category/tenda.jpg',
            ];
        }

        session()->put('keranjang', $keranjang);

        $previous = url()->previous();
        if (str_contains($previous, '/booking')) {
            return redirect()->route('customer.booking')
                ->with('success', $request->qty . '× ' . $request->alat . ' berhasil ditambahkan.');
        }

        return redirect()->to(route('home') . '#katalog')
            ->with('success', $request->qty . '× ' . $request->alat . ' masuk keranjang.');
    }

    public function hapusKeranjang(string $key)
    {
        $keranjang = session()->get('keranjang', []);

        if (isset($keranjang[$key])) {
            unset($keranjang[$key]);
            session()->put('keranjang', $keranjang);
        }

        return redirect()->route('customer.booking')->with('success', 'Item dihapus dari keranjang.');
    }
}