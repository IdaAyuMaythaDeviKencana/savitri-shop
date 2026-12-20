<?php

namespace App\Http\Controllers;

use App\Models\Keranjang;
use App\Models\Produk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KeranjangController extends Controller
{
    public function index(Request $request): View
    {
        $ids = Keranjang::where('id_user', $request->user()->id_user)->pluck('id_produk');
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

        // insertOrIgnore aman terhadap klik ganda (ada UNIQUE di database)
        $baru = DB::table('keranjang')->insertOrIgnore([
            'id_user' => $request->user()->id_user,
            'id_produk' => $produk->id_produk,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($request->input('aksi') === 'checkout') {
            $request->session()->put('checkout_ids', [$produk->id_produk]);
            return redirect()->route('checkout.index');
        }
        if (! $baru) {
            return back()->with('status', 'Produk sudah ada di keranjang.');
        }

        return back()->with('keranjang_ditambah', $produk->nama_produk);
    }

    public function hapus(Request $request, Produk $produk): RedirectResponse
    {
        Keranjang::where('id_user', $request->user()->id_user)
            ->where('id_produk', $produk->id_produk)
            ->delete();

        return back()->with('status', 'Produk dihapus dari keranjang.');
    }
        public function pilih(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'pilih'   => ['required', 'array', 'max:50'],
            'pilih.*' => ['integer'],
        ], ['pilih.required' => 'Pilih minimal satu produk untuk di-checkout.']);

        $dalamKeranjang = Keranjang::where('id_user', $request->user()->id_user)
            ->whereIn('id_produk', $data['pilih'])->pluck('id_produk');

        $valid = Produk::where('is_aktif', true)->where('stok', '>', 0)
            ->whereIn('id_produk', $dalamKeranjang)->pluck('id_produk')
            ->map(fn ($v) => (int) $v)->all();

        if (! $valid) {
            return back()->with('status', 'Produk yang dipilih tidak tersedia.');
        }

        $request->session()->put('checkout_ids', $valid);

        return redirect()->route('checkout.index');
    }
}