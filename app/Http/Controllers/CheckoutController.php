<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use App\Models\Produk;
use App\Services\PesananService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    private function produkKeranjang(Request $request)
    {
        $ids = array_keys($request->session()->get('keranjang', []));

        return Produk::where('is_aktif', true)->whereIn('id_produk', $ids)->get();
    }

    public function index(Request $request): View|RedirectResponse
    {
        $items = $this->produkKeranjang($request);
        if ($items->isEmpty() || $items->contains(fn ($p) => $p->stok <= 0)) {
            return redirect()->route('keranjang.index')->with('status', 'Periksa keranjang Anda terlebih dahulu.');
        }

        return view('checkout.index', ['items' => $items, 'subtotal' => $items->sum('harga'), 'user' => $request->user()]);
    }

    public function simpan(Request $request, PesananService $layanan): RedirectResponse
    {
        $data = $request->validate([
            'nama_penerima'       => ['required', 'string', 'max:100'],
            'no_telepon_penerima' => ['required', 'string', 'max:20', 'regex:/^[0-9+]{8,20}$/'],
            'alamat_tujuan'       => ['required', 'string', 'max:500'],
            'kota_tujuan'         => ['required', 'string', 'max:80'],
            'provinsi_tujuan'     => ['required', 'string', 'max:80'],
            'kode_pos'            => ['nullable', 'digits:5'],
        ], ['kode_pos.digits' => 'Kode pos harus 5 angka.']);

        $ids = array_keys($request->session()->get('keranjang', []));
        if (! $ids) {
            return redirect()->route('keranjang.index');
        }

        try {
            $pesanan = $layanan->buatCheckout($request->user(), $ids, $data);
        } catch (\DomainException $e) {
            return redirect()->route('keranjang.index')->with('status', $e->getMessage());
        }

        $request->session()->forget('keranjang');

        return redirect()->route('checkout.selesai', $pesanan);
    }

    public function selesai(Request $request, Pesanan $pesanan): View
    {
        abort_unless($pesanan->id_user === $request->user()->id_user, 403);
        $pesanan->load('detailPesanan');

        return view('checkout.selesai', compact('pesanan'));
    }
}