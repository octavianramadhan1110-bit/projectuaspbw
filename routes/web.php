<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerDashboardController;
use App\Http\Controllers\OwnerDashboardController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\KasirDashboardController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('public.home');
})->name('home');

// Auth (hanya bisa diakses kalau belum login)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

// Logout (bisa diakses semua role yang sudah login)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

// Dashboard Pelanggan
Route::middleware(['auth', 'role:pelanggan'])->group(function () {
    Route::get('/dashboard', [CustomerDashboardController::class, 'index'])->name('customer.dashboard');
    Route::put('/dashboard/profil', [CustomerDashboardController::class, 'updateProfile'])->name('customer.profile.update');
});

// Dashboard Owner
Route::middleware(['auth', 'role:owner'])->prefix('owner')->name('owner.')->group(function () {
    Route::get('/dashboard', [OwnerDashboardController::class, 'index'])->name('dashboard');
});

// Dashboard Admin (Inventaris Alat)
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
});

// Dashboard Kasir (Transaksi Sewa)
Route::middleware(['auth', 'role:kasir'])->prefix('kasir')->name('kasir.')->group(function () {
    Route::get('/dashboard', [KasirDashboardController::class, 'index'])->name('dashboard');
});


// Dashboard & Keranjang Booking Pelanggan
Route::middleware(['auth', 'role:pelanggan'])->group(function () {
    Route::get('/dashboard', [CustomerDashboardController::class, 'index'])->name('customer.dashboard');
    Route::put('/dashboard/profil', [CustomerDashboardController::class, 'updateProfile'])->name('customer.profile.update');
    Route::get('/booking', [CustomerDashboardController::class, 'booking'])->name('customer.booking');
    Route::post('/booking/sync', [CustomerDashboardController::class, 'syncKeranjang'])->name('customer.cart.sync');
    Route::delete('/booking/hapus/{key}', [CustomerDashboardController::class, 'hapusKeranjang'])->name('customer.cart.remove');
    Route::post('/booking/konfirmasi', [CustomerDashboardController::class, 'storeBooking'])->name('customer.booking.store');
Route::get('/booking/{id}', [CustomerDashboardController::class, 'showBooking'])->name('customer.booking.show');
Route::post('/booking/{id}/bayar', [CustomerDashboardController::class, 'uploadPayment'])->name('customer.booking.pay');
});