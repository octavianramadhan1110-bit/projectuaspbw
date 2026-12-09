<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/**
 * Mengelola akun pengguna sistem (Owner, Admin, Kasir, dan Pelanggan).
 */
class UserController extends Controller
{
    /**
     * Tampilkan daftar pengguna beserta filter role, pencarian, dan ringkasan aktivitas booking.
     */
    public function index(Request $request)
    {
        $query = User::latest();

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('q')) {
            $search = trim((string) $request->q);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('no_hp', 'like', "%{$search}%");
            });
        }

        $users = $query->get();

        $userIds = $users->pluck('id')->all();
        $bookingCounts = empty($userIds)
            ? collect()
            : DB::table('bookings')
                ->whereIn('user_id', $userIds)
                ->selectRaw('user_id, COUNT(*) as total')
                ->groupBy('user_id')
                ->pluck('total', 'user_id');

        $cancelCounts = empty($userIds)
            ? collect()
            : DB::table('bookings')
                ->whereIn('user_id', $userIds)
                ->whereIn('status', ['cancelled', 'dibatalkan'])
                ->selectRaw('user_id, COUNT(*) as total')
                ->groupBy('user_id')
                ->pluck('total', 'user_id');

        $users = $users->map(function (User $user) use ($bookingCounts, $cancelCounts) {
            $user->booking_count = (int) ($bookingCounts[$user->id] ?? 0);
            $user->cancel_count  = (int) ($cancelCounts[$user->id] ?? 0);

            return $user;
        });

        $roleCounts = [
            'all'       => User::count(),
            'admin'     => User::where('role', 'admin')->count(),
            'kasir'     => User::where('role', 'kasir')->count(),
            'owner'     => User::where('role', 'owner')->count(),
            'pelanggan' => User::where('role', 'pelanggan')->count(),
        ];

        return view('admin.users.index', compact('users', 'roleCounts'));
    }

    /**
     * Simpan akun pengguna atau staf baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:120',
            'email'    => 'required|email|max:150|unique:users,email',
            'no_hp'    => 'nullable|string|max:20',
            'role'     => ['required', Rule::in(['owner', 'admin', 'kasir', 'pelanggan'])],
            'password' => 'required|string|min:6',
        ], [
            'email.unique' => 'Email tersebut sudah digunakan akun lain.',
            'password.min' => 'Password minimal 6 karakter.',
        ]);

        User::create([
            'name'     => trim($validated['name']),
            'email'    => trim($validated['email']),
            'no_hp'    => $validated['no_hp'] ?? null,
            'role'     => $validated['role'],
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Akun pengguna baru berhasil ditambahkan.');
    }

    /**
     * Perbarui profil, role akses, atau password pengguna.
     */
    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:120',
            'email'    => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'no_hp'    => 'nullable|string|max:20',
            'role'     => ['required', Rule::in(['owner', 'admin', 'kasir', 'pelanggan'])],
            'password' => 'nullable|string|min:6',
        ], [
            'email.unique' => 'Email tersebut sudah digunakan akun lain.',
            'password.min' => 'Password baru minimal 6 karakter.',
        ]);

        $data = [
            'name'  => trim($validated['name']),
            'email' => trim($validated['email']),
            'no_hp' => $validated['no_hp'] ?? null,
            'role'  => $validated['role'],
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        return back()->with('success', 'Data pengguna berhasil diperbarui.');
    }

    /**
     * Hapus akun jika bukan akun yang sedang login dan tidak terkait jejak transaksi.
     */
    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun yang sedang digunakan login.');
        }

        $hasTransactions = DB::table('bookings')->where('user_id', $user->id)->exists()
            || DB::table('payments')->where('verified_by', $user->id)->exists()
            || DB::table('penalties')->where('created_by', $user->id)->exists();

        if ($hasTransactions) {
            return back()->with('error', 'Akun tidak dapat dihapus karena masih terkait riwayat transaksi atau verifikasi.');
        }

        $user->delete();

        return back()->with('success', 'Akun pengguna berhasil dihapus.');
    }
}
