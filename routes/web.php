<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Middleware\EnsureRole;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProdukController;
use App\Http\Controllers\Admin\PesananController;
use App\Http\Controllers\Admin\PembayaranController;
use App\Http\Controllers\Admin\PengirimanController;

Route::get('/', [HomeController::class, 'index'])->name('home');

// Registrasi
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])
        ->name('register');

    Route::post('/register', [AuthController::class, 'register'])
    ->middleware('throttle:register');

    // Login
    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:login');
});

// Logout
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Halaman Admin
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('/admin/produk', [ProdukController::class, 'index'])->name('admin.produk.index');
    Route::get('/admin/produk/tambah', [ProdukController::class, 'create'])->name('admin.produk.create');
    Route::post('/admin/produk', [ProdukController::class, 'store'])->name('admin.produk.store');
    Route::get('/admin/pesanan', [PesananController::class, 'index'])->name('admin.pesanan.index');
    Route::get('/admin/pesanan/{pesanan}', [PesananController::class, 'show'])->name('admin.pesanan.show');
    Route::post('/admin/pesanan/{pesanan}/setujui', [PesananController::class, 'setujui'])->name('admin.pesanan.setujui');
    Route::post('/admin/pesanan/{pesanan}/tolak', [PesananController::class, 'tolak'])->name('admin.pesanan.tolak');
    Route::get('/admin/pembayaran', [PembayaranController::class, 'index'])->name('admin.pembayaran.index');
    Route::get('/admin/pengiriman', [PengirimanController::class, 'index'])->name('admin.pengiriman.index');
    Route::get('/admin/pengiriman/{pesanan}', [PengirimanController::class, 'show'])->name('admin.pengiriman.show');
    Route::post('/admin/pengiriman/{pesanan}', [PengirimanController::class, 'update'])->name('admin.pengiriman.update');
});

// Halaman Pelanggan
Route::middleware(['auth', 'role:pelanggan'])->group(function () {
    Route::get('/pelanggan/dashboard', function () {
        return view('dashboard-sementara', ['judul' => 'Dashboard Pelanggan (sementara)']);
    })->name('pelanggan.dashboard');
});