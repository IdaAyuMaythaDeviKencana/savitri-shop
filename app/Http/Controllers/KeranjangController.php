<?php

namespace App\Http\Controllers;

use App\Models\Produk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KeranjangController extends Controller
{
    public function index(Request $request): View
    {
        $ids = array_keys($request->session()->get('keranjang', []));
        $items = Produk::with('kategori')->whereIn('id_produk', $ids)->where('is_aktif', true)->get();

        $subtotal = $items->where('stok', '>', 0)->sum('harga');
        $adaHabis = $items->contains(fn ($p) => $p->stok <= 0);

        return view('keranjang.index', compact('items', 'subtotal', 'adaHabis'));
    }

    public function tambah(Request $request, Produk $produk): RedirectResponse
    {
        if (! $produk->is_aktif || $produk->stok <= 0) {
            return back()->with('status', 'Maaf, produk ini sudah habis.');
        }
        if ($request->session()->has('keranjang.' . $produk->id_produk)) {
            return redirect()->route('keranjang.index')->with('status', 'Produk sudah ada di keranjang.');
        }
        $request->session()->put('keranjang.' . $produk->id_produk, true);

        return redirect()->route('keranjang.index')->with('status', '"' . $produk->nama_produk . '" ditambahkan ke keranjang.');
    }

    public function hapus(Request $request, Produk $produk): RedirectResponse
    {
        $request->session()->forget('keranjang.' . $produk->id_produk);

        return back()->with('status', 'Produk dihapus dari keranjang.');
    }
}