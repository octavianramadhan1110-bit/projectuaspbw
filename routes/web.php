<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerDashboardController;
use App\Http\Controllers\OwnerDashboardController;
use App\Http\Controllers\KasirDashboardController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\EquipmentController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\AdminDashboardController;

Route::get('/', function () {
    return view('public.home');
})->name('home');

// Auth (Guest)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

// Logout
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

// Owner
Route::middleware(['auth', 'role:owner'])->prefix('owner')->name('owner.')->group(function () {
    Route::get('/dashboard', [OwnerDashboardController::class, 'index'])->name('dashboard');
});

// Admin (Dashboard, Inventaris Alat, Kategori, Manajemen User, Pengaturan)
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::get('/kategori', [CategoryController::class, 'index'])->name('categories.index');
    Route::post('/kategori', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('/kategori/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/kategori/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

    Route::get('/alat', [EquipmentController::class, 'index'])->name('equipment.index');
    Route::post('/alat', [EquipmentController::class, 'store'])->name('equipment.store');
    Route::put('/alat/{equipment}', [EquipmentController::class, 'update'])->name('equipment.update');
    Route::delete('/alat/{equipment}', [EquipmentController::class, 'destroy'])->name('equipment.destroy');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

    Route::get('/pengaturan', [SettingController::class, 'index'])->name('settings.index');
    Route::put('/pengaturan', [SettingController::class, 'update'])->name('settings.update');
});

// Kasir
Route::middleware(['auth', 'role:kasir'])->prefix('kasir')->name('kasir.')->group(function () {
    Route::get('/dashboard', [KasirDashboardController::class, 'index'])->name('dashboard');
});

// Pelanggan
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