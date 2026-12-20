<?php

namespace App\Http\Controllers;

use App\Models\Keranjang;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Services\PesananService;
use App\Services\RajaOngkirService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $ids = Keranjang::idTerpilih($request);
        $items = Produk::where('is_aktif', true)->whereIn('id_produk', $ids)->get();

        if (! $ids || $items->count() !== count($ids) || $items->contains(fn ($p) => $p->stok <= 0)) {
            return redirect()->route('keranjang.index')->with('status', 'Pilih produk yang tersedia di keranjang terlebih dahulu.');
        }

        return view('checkout.index', ['items' => $items, 'subtotal' => $items->sum('harga'), 'user' => $request->user()]);
    }

    public function simpan(Request $request, PesananService $layanan, RajaOngkirService $ro): RedirectResponse
    {
        $data = $request->validate([
            'nama_penerima'       => ['required', 'string', 'max:100'],
            'no_telepon_penerima' => ['required', 'string', 'max:20', 'regex:/^[0-9+]{8,20}$/'],
            'alamat_tujuan'       => ['required', 'string', 'max:500'],
            'id_tujuan'           => ['required', 'integer'],
            'layanan'             => ['required', 'string', 'max:50'],
        ], [
            'id_tujuan.required' => 'Cari dan pilih lokasi tujuan.',
            'layanan.required'   => 'Pilih layanan pengiriman.',
        ]);

        $lokasi = $request->session()->get('lokasi_hasil.' . $data['id_tujuan']);
        if (! $lokasi) {
            return back()->withInput()->withErrors(['id_tujuan' => 'Lokasi tidak valid. Cari dan pilih ulang lokasi tujuan.']);
        }

        $ids = Keranjang::idTerpilih($request);
        if (! $ids) {
            return redirect()->route('keranjang.index')->with('status', 'Pilih produk di keranjang terlebih dahulu.');
        }

        // Ongkir dihitung ulang di server. Angka dari browser tidak dipercaya.
        $berat = $ro->beratKeranjang(count($ids));
        try {
            $pilihan = collect($ro->hitungOngkir((int) $data['id_tujuan'], $berat))->firstWhere('layanan', $data['layanan']);
        } catch (\Throwable $e) {
            return back()->withInput()->withErrors(['layanan' => 'Ongkir belum dapat dihitung saat ini. Silakan coba lagi.']);
        }
        if (! $pilihan) {
            return back()->withInput()->withErrors(['layanan' => 'Layanan tidak tersedia. Pilih layanan lain.']);
        }

        try {
            $pesanan = $layanan->buatCheckout(
                $request->user(), $ids,
                ['nama' => $data['nama_penerima'], 'telepon' => $data['no_telepon_penerima'], 'alamat' => $data['alamat_tujuan']],
                $lokasi,
                ['biaya' => $pilihan['biaya'], 'layanan' => $pilihan['layanan'], 'berat' => $berat]
            );
        } catch (\DomainException $e) {
            return redirect()->route('keranjang.index')->with('status', $e->getMessage());
        }

        // Hanya produk yang di-checkout yang dihapus. Produk lain tetap tersimpan.
        Keranjang::where('id_user', $request->user()->id_user)->whereIn('id_produk', $ids)->delete();
        $request->session()->forget('checkout_ids');

        return redirect()->route('checkout.selesai', $pesanan);
    }

    public function selesai(Request $request, Pesanan $pesanan): View
    {
        abort_unless($pesanan->id_user === $request->user()->id_user, 403);
        $pesanan->load('detailPesanan', 'pengiriman');

        return view('checkout.selesai', compact('pesanan'));
    }
}