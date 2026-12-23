<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\CustomerDashboardController;
use App\Http\Controllers\OwnerDashboardController;
use App\Http\Controllers\KasirDashboardController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EquipmentController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\SettingController;

Route::get('/', [HomeController::class, 'index'])->name('home');

// Keranjang Pengunjung (Guest Session) & Pelanggan
Route::get('/keranjang', [CustomerDashboardController::class, 'guestCart'])->name('cart.index');
Route::post('/keranjang/sync', [CustomerDashboardController::class, 'syncKeranjang'])->name('cart.sync');
Route::delete('/keranjang/hapus/{key}', [CustomerDashboardController::class, 'hapusKeranjang'])->name('cart.remove');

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
    Route::get('/laporan', [OwnerDashboardController::class, 'report'])->name('report');
    Route::get('/laporan/export-csv', [OwnerDashboardController::class, 'exportCsv'])->name('report.export-csv');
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
Route::middleware(['auth', 'role:kasir'])
    ->prefix('kasir')
    ->name('kasir.')
    ->controller(KasirDashboardController::class)
    ->group(function () {
        Route::get('/dashboard', 'index')->name('dashboard');
        Route::get('/transaksi', 'transactions')->name('transactions.index');
        Route::get('/transaksi/buat', 'createBooking')->name('transactions.create');
        Route::post('/transaksi/buat', 'storeBooking')->name('transactions.store');
        Route::get('/transaksi/{id}', 'showTransaction')->whereNumber('id')->name('transactions.show');
        Route::get('/transaksi/{id}/edit', 'editTransaction')->whereNumber('id')->name('transactions.edit');
        Route::put('/transaksi/{id}', 'updateTransaction')->whereNumber('id')->name('transactions.update');
        Route::post('/transaksi/{id}/pembayaran/{paymentId}/verifikasi', 'verifyPayment')
            ->whereNumber(['id', 'paymentId'])
            ->name('payments.verify');
        Route::post('/transaksi/{id}/pembayaran/catat', 'recordManualPayment')
            ->whereNumber('id')
            ->name('payments.record');
        Route::post('/transaksi/{id}/serah-terima', 'handoverBooking')->whereNumber('id')->name('transactions.handover');
        Route::post('/transaksi/{id}/batal', 'cancelBooking')->whereNumber('id')->name('transactions.cancel');
        Route::get('/pengembalian', 'returns')->name('returns.index');
        Route::post('/transaksi/{id}/kembali', 'processReturn')->whereNumber('id')->name('transactions.return');
        Route::get('/transaksi/{id}/struk', 'receipt')->whereNumber('id')->name('transactions.receipt');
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
        Route::put('/booking/{id}/bayar/{paymentId}', 'updatePayment')->whereNumber(['id', 'paymentId'])->name('booking.pay.update');
        Route::delete('/booking/{id}/bayar/{paymentId}', 'deletePayment')->whereNumber(['id', 'paymentId'])->name('booking.pay.destroy');
        Route::post('/booking/{id}/pelunasan-cash', 'chooseCashSettlement')->whereNumber('id')->name('booking.choose-cash');
        Route::post('/booking/{id}/batalkan', 'cancelBooking')->whereNumber('id')->name('booking.cancel');
        Route::post('/booking/{id}/ajukan-batal', 'requestCancellation')->whereNumber('id')->name('booking.request-cancel');
    });