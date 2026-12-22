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
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\ProfilController;
use App\Http\Controllers\KatalogController;
use App\Http\Controllers\KeranjangController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\OngkirController;
use App\Http\Controllers\PesananPelangganController;
use App\Http\Controllers\ProfilPelangganController;
use App\Http\Controllers\PembayaranPelangganController;
use App\Http\Controllers\CustomController;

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
    Route::get('/admin/pesanan/manual', [PesananController::class, 'manual'])->name('admin.pesanan.manual');
    Route::post('/admin/pesanan/manual', [PesananController::class, 'simpanManual'])->name('admin.pesanan.manual.simpan');
    Route::get('/admin/pesanan/{pesanan}', [PesananController::class, 'show'])->name('admin.pesanan.show');
    Route::post('/admin/pesanan/{pesanan}/setujui', [PesananController::class, 'setujui'])->name('admin.pesanan.setujui');
    Route::post('/admin/pesanan/{pesanan}/tolak', [PesananController::class, 'tolak'])->name('admin.pesanan.tolak');
    Route::get('/admin/pembayaran', [PembayaranController::class, 'index'])->name('admin.pembayaran.index');
    Route::get('/admin/pengiriman', [PengirimanController::class, 'index'])->name('admin.pengiriman.index');
    Route::get('/admin/pengiriman/{pesanan}', [PengirimanController::class, 'show'])->name('admin.pengiriman.show');
    Route::post('/admin/pengiriman/{pesanan}', [PengirimanController::class, 'update'])->name('admin.pengiriman.update');
    Route::post('/admin/pesanan/{pesanan}/lunas', [PesananController::class, 'lunas'])->name('admin.pesanan.lunas');
    Route::get('/admin/laporan', [LaporanController::class, 'index'])->name('admin.laporan.index');
    Route::get('/admin/laporan/unduh', [LaporanController::class, 'unduh'])->middleware('throttle:20,1')->name('admin.laporan.unduh');
    Route::get('/admin/profil', [ProfilController::class, 'index'])->name('admin.profil.index');
    Route::post('/admin/profil', [ProfilController::class, 'update'])->name('admin.profil.update');
    Route::post('/admin/profil/password', [ProfilController::class, 'password'])->middleware('throttle:5,1')->name('admin.profil.password');
});


// Halaman Pelanggan
Route::middleware(['auth', 'role:pelanggan'])->group(function () {
    Route::get('/keranjang', [KeranjangController::class, 'index'])->name('keranjang.index');
    Route::post('/keranjang/tambah/{produk}', [KeranjangController::class, 'tambah'])->name('keranjang.tambah');
    Route::post('/keranjang/hapus/{produk}', [KeranjangController::class, 'hapus'])->name('keranjang.hapus');
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'simpan'])->middleware('throttle:10,1')->name('checkout.simpan');
    Route::get('/checkout/selesai/{pesanan}', [CheckoutController::class, 'selesai'])->name('checkout.selesai');
    Route::get('/ongkir/lokasi', [OngkirController::class, 'lokasi'])->middleware('throttle:30,1')->name('ongkir.lokasi');
    Route::post('/ongkir/hitung', [OngkirController::class, 'hitung'])->middleware('throttle:20,1')->name('ongkir.hitung');
    Route::post('/keranjang/pilih', [KeranjangController::class, 'pilih'])->name('keranjang.pilih');
    Route::get('/pesanan', [PesananPelangganController::class, 'index'])->name('pesanan.index');
    Route::get('/pesanan/{kode}', [PesananPelangganController::class, 'show'])
        ->where('kode', 'ORD-[0-9]{4}-[0-9]{3,}')->name('pesanan.show');
    Route::get('/profil', [ProfilPelangganController::class, 'index'])->name('profil.index');
    Route::post('/profil', [ProfilPelangganController::class, 'update'])->name('profil.update');
    Route::post('/profil/password', [ProfilPelangganController::class, 'password'])->middleware('throttle:5,1')->name('profil.password');
    Route::get('/pembayaran/{kode}', [PembayaranPelangganController::class, 'show'])
        ->where('kode', 'ORD-[0-9]{4}-[0-9]{3,}')->name('pembayaran.show');
    Route::post('/pembayaran/{kode}/token', [PembayaranPelangganController::class, 'token'])
        ->where('kode', 'ORD-[0-9]{4}-[0-9]{3,}')->middleware('throttle:10,1')->name('pembayaran.token');
    Route::post('/pembayaran/{kode}/cek', [PembayaranPelangganController::class, 'cek'])
        ->where('kode', 'ORD-[0-9]{4}-[0-9]{3,}')->middleware('throttle:20,1')->name('pembayaran.cek');
    Route::post('/custom/estimasi', [CustomController::class, 'estimasi'])->middleware('throttle:60,1')->name('custom.estimasi');
    // Pemesanan Custom Kebaya
    Route::get('/custom', [CustomController::class, 'create'])
        ->name('custom.create');
    Route::post('/custom/simpan', [CustomController::class, 'simpan'])
        ->name('custom.simpan');
    Route::get('/custom/konfirmasi', [CustomController::class, 'konfirmasi'])
        ->name('custom.konfirmasi');
    Route::post('/custom/buat', [CustomController::class, 'buat'])
    ->name('custom.buat');
});

//Halaman Katalog
Route::get('/kebaya', [KatalogController::class, 'kebaya'])->name('katalog.kebaya');
Route::get('/kebaya/{slug}', [KatalogController::class, 'show'])
    ->where('slug', '[A-Za-z0-9\-]+')->name('katalog.detail');
Route::get('/kain-kebaya', [KatalogController::class, 'kain'])->name('katalog.kain');

//Midtrans
Route::post('/midtrans/notifikasi', [PembayaranPelangganController::class, 'notifikasi'])
    ->middleware('throttle:120,1')->name('midtrans.notifikasi');