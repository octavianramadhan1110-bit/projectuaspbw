<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * AuthController
 * Menangani alur autentikasi pengguna (Login, Register Pelanggan, dan Logout)
 * serta pengarahan otomatis ke dashboard berdasarkan role (owner, admin, kasir, pelanggan).
 */
class AuthController extends Controller
{
    /**
     * Menampilkan halaman form login.
     */
    public function showLogin()
    {
        return view('auth.login');
    }

    /**
     * Memproses login dengan validasi spesifik:
     * 1. Cek keberadaan akun berdasarkan alamat email terlebih dahulu.
     * 2. Jika email terdaftar, verifikasi kecocokan password dengan Hash::check().
     * 3. Jika lolos, buat sesi login dan arahkan ke panel sesuai role user.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required'    => 'Alamat email wajib diisi.',
            'email.email'       => 'Format alamat email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        // Tahap 1: Cari akun berdasarkan email terlebih dahulu
        $user = User::where('email', $credentials['email'])->first();

        if (!$user) {
            return back()
                ->withErrors(['email' => 'Email tidak terdaftar atau salah.'])
                ->withInput($request->only('email'));
        }

        // Tahap 2: Verifikasi kecocokan password hash
        if (!Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withErrors(['password' => 'Password yang Anda masukkan salah.'])
                ->withInput($request->only('email'));
        }

        // Tahap 3: Login resmi & regenerasi session ID untuk mencegah session fixation
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return match ($user->role) {
            'owner'     => redirect()->route('owner.dashboard'),
            'admin'     => redirect()->route('admin.dashboard'),
            'kasir'     => redirect()->route('kasir.dashboard'),
            'pelanggan' => redirect()->route('customer.dashboard'),
            default     => redirect()->route('home'),
        };
    }

    /**
     * Menampilkan halaman form registrasi pelanggan baru.
     */
    public function showRegister()
    {
        return view('auth.register');
    }

    /**
     * Memproses pendaftaran akun baru (default role: pelanggan) lalu login otomatis.
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'unique:users,email'],
            'no_hp'    => ['required', 'string', 'max:20'],
            'password' => ['required', 'min:6', 'confirmed'],
        ]);

        $user = User::create([
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'no_hp'    => $validated['no_hp'],
            'role'     => 'pelanggan',
            'password' => Hash::make($validated['password']),
        ]);

        Auth::login($user);

        return redirect()->route('home')->with('success', 'Akun berhasil dibuat. Selamat datang, ' . $user->name . '!');
    }

    /**
     * Mengakhiri sesi login pengguna dan membersihkan token CSRF.
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Kamu berhasil keluar.');
    }
}
