<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class PembayaranPelangganController extends Controller
{
    private function milik(Request $r, string $kode): Pesanan
    {
        return Pesanan::with(['detailPesanan.produk', 'pengiriman'])
            ->where('id_user', $r->user()->id_user)->where('kode_pesanan', $kode)->firstOrFail();
    }

    private function bisaDibayar(Pesanan $p): bool
    {
        return $p->status_pembayaran !== 'lunas' && $p->status_pesanan === 'menunggu_pembayaran';
    }

    public function show(Request $r, string $kode, MidtransService $m): View|RedirectResponse
    {
        $p = $this->milik($r, $kode);
        if (! $this->bisaDibayar($p)) {
            return redirect()->route('pesanan.show', $p->kode_pesanan)->with('status', 'Pesanan ini tidak sedang menunggu pembayaran.');
        }

        return view('pembayaran.index', [
            'p' => $p, 'snapJs' => $m->snapJsUrl(), 'clientKey' => config('services.midtrans.client_key'),
        ]);
    }

    public function token(Request $r, string $kode, MidtransService $m): JsonResponse
    {
        $p = $this->milik($r, $kode);
        if (! $this->bisaDibayar($p)) {
            return response()->json(['pesan' => 'Pesanan ini tidak dapat dibayar.'], 422);
        }

        $custom = $p->detailPesanan->contains('jenis_item', 'custom_kebaya');
        if ($custom && ! $r->boolean('setuju')) {
            return response()->json(['pesan' => 'Setujui harga final dan spesifikasi pesanan terlebih dahulu.'], 422);
        }

        // Stok diperiksa sebelum pelanggan diarahkan membayar
        $habis = $p->detailPesanan->where('jenis_item', 'ready_stock')
            ->contains(fn ($d) => ! $d->produk || $d->produk->stok < $d->jumlah);
        if ($habis) {
            return response()->json(['pesan' => 'Maaf, produk dalam pesanan ini sudah terjual ke pelanggan lain.'], 409);
        }

        try {
            $b = $m->siapkanToken($p);
        } catch (\Throwable $e) {
            Log::error('Pembayaran: token gagal', ['pesanan' => $p->kode_pesanan, 'error' => $e->getMessage()]);
            return response()->json(['pesan' => 'Layanan pembayaran sedang bermasalah. Coba lagi sebentar lagi.'], 503);
        }

        return response()->json(['token' => $b->token_pembayaran]);
    }

    public function cek(Request $r, string $kode, MidtransService $m): JsonResponse
    {
        $p = $this->milik($r, $kode);

        foreach (Pembayaran::where('id_pesanan', $p->id_pesanan)->where('status_transaksi', 'pending')->get() as $b) {
            try {
                $m->sinkron($b);
            } catch (\Throwable $e) {
                Log::error('Pembayaran: cek status gagal', ['order' => $b->order_id_gateway, 'error' => $e->getMessage()]);
            }
        }

        $p->refresh();

        return response()->json([
            'lunas' => $p->status_pembayaran === 'lunas',
            'url'   => route('pesanan.show', $p->kode_pesanan),
        ]);
    }

    /** Endpoint notifikasi Midtrans (publik, tanpa login, tanpa CSRF). */
    public function notifikasi(Request $r, MidtransService $m): JsonResponse
    {
        $n = $r->json()->all();

        if (! $m->signatureValid($n)) {
            Log::warning('Midtrans notifikasi: signature tidak valid', ['ip' => $r->ip()]);
            return response()->json(['pesan' => 'invalid'], 403);
        }

        $b = Pembayaran::where('order_id_gateway', (string) $n['order_id'])->first();
        if (! $b) {
            return response()->json(['pesan' => 'order tidak dikenal'], 404);
        }

        try {
            $m->sinkron($b);
        } catch (\Throwable $e) {
            Log::error('Midtrans notifikasi gagal diproses', ['order' => $b->order_id_gateway, 'error' => $e->getMessage()]);
            return response()->json(['pesan' => 'gagal'], 500); // 500 agar Midtrans mengirim ulang
        }

        return response()->json(['pesan' => 'ok']);
    }
}