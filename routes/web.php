<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\CustomerDashboardController;
use App\Http\Controllers\OwnerDashboardController;
use App\Http\Controllers\KasirDashboardController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\EquipmentController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\AdminDashboardController;

Route::get('/', [HomeController::class, 'index'])->name('home');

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
Route::middleware(['auth', 'role:pelanggan'])
    ->name('customer.')
    ->controller(CustomerDashboardController::class)
    ->group(function () {
        Route::get('/dashboard', 'index')->name('dashboard');
        Route::put('/dashboard/profil', 'updateProfile')->name('profile.update');

        Route::get('/booking', 'booking')->name('booking');
        Route::post('/booking/sync', 'syncKeranjang')->name('cart.sync');
        Route::delete('/booking/hapus/{key}', 'hapusKeranjang')->name('cart.remove');
        Route::post('/booking/konfirmasi', 'storeBooking')->name('booking.store');
        Route::get('/booking/{id}', 'showBooking')->whereNumber('id')->name('booking.show');
        Route::get('/booking/{id}/edit', 'editBooking')->whereNumber('id')->name('booking.edit');
        Route::put('/booking/{id}', 'updateBooking')->whereNumber('id')->name('booking.update');
        Route::post('/booking/{id}/bayar', 'uploadPayment')->whereNumber('id')->name('booking.pay');
        Route::post('/booking/{id}/pelunasan-cash', 'chooseCashSettlement')->whereNumber('id')->name('booking.choose-cash');
        Route::post('/booking/{id}/batalkan', 'cancelBooking')->whereNumber('id')->name('booking.cancel');
        Route::post('/booking/{id}/ajukan-batal', 'requestCancellation')->whereNumber('id')->name('booking.request-cancel');
    });