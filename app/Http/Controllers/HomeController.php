<?php

namespace App\Http\Controllers;

use App\Models\BahanKain;
use App\Models\Kategori;
use App\Models\Produk;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $kategori = Kategori::orderBy('id_kategori')->get();

        // Dua kebaya lengan panjang + dua lengan pendek, urut tetap (bukan acak)
        $ambil = fn (int $idKategori) => Produk::with('kategori')
            ->where('is_aktif', true)
            ->where('stok', '>', 0)
            ->where('id_kategori', $idKategori)
            ->orderBy('id_produk')
            ->take(2)
            ->get();
        $produk = $ambil(1)->concat($ambil(2));

        // Dua kain Premium Brokat + dua Brokat biasa
        $ambilKain = fn (string $jenis) => BahanKain::where('is_aktif', true)
            ->where('stok_meter', '>', 0)
            ->where('jenis_kain', $jenis)
            ->orderBy('id_kain')
            ->take(2)
            ->get();
        $kain = $ambilKain('Premium Brokat')->concat($ambilKain('Brokat'));

        return view('home', compact('kategori', 'produk', 'kain'));
    }
}