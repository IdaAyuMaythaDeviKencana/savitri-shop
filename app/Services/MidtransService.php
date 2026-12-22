<?php

namespace App\Services;

use App\Models\Pembayaran;
use App\Models\Pesanan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MidtransService
{
    public function __construct(private PesananService $pesanan) {}

    private function prod(): bool
    {
        return (bool) config('services.midtrans.production');
    }

    public function snapJsUrl(): string
    {
        return $this->prod() ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    private function snapUrl(): string
    {
        return $this->prod() ? 'https://app.midtrans.com/snap/v1/transactions' : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    private function statusUrl(string $orderId): string
    {
        $base = $this->prod() ? 'https://api.midtrans.com/v2' : 'https://api.sandbox.midtrans.com/v2';

        return $base . '/' . rawurlencode($orderId) . '/status';
    }

    private function http()
    {
        $key = config('services.midtrans.server_key');
        if (! $key) {
            throw new \RuntimeException('Server key Midtrans belum diatur.');
        }

        // Basic Auth: username = Server Key, password kosong (sesuai dokumentasi)
        return Http::withBasicAuth($key, '')->acceptJson()->timeout(15);
    }

    /** Ambil token Snap. Memakai ulang token yang masih berlaku agar tidak ada dua tagihan terbuka. */
    public function siapkanToken(Pesanan $p): Pembayaran
    {
        return DB::transaction(function () use ($p) {
            $kunci = Pesanan::with(['detailPesanan', 'pengiriman', 'user'])
                ->whereKey($p->getKey())->lockForUpdate()->first();
            $total = (int) $kunci->total_bayar;

            $ada = Pembayaran::where('id_pesanan', $kunci->id_pesanan)
                ->where('status_transaksi', 'pending')
                ->whereNotNull('token_pembayaran')
                ->where('created_at', '>=', now()->subHours(23))
                ->where('jumlah_bayar', $total)
                ->orderByDesc('id_pembayaran')->first();
            if ($ada) {
                return $ada;
            }

            $orderId = $kunci->kode_pesanan . '-' . time();

            $items = [];
            foreach ($kunci->detailPesanan as $d) {
                $items[] = [
                    'id' => (string) $d->id_detail, 'price' => (int) $d->harga_satuan,
                    'quantity' => (int) $d->jumlah, 'name' => mb_substr($d->nama_produk, 0, 50),
                ];
            }
            $ongkir = (int) optional($kunci->pengiriman)->biaya_ongkir;
            if ($ongkir > 0) {
                $items[] = ['id' => 'ONGKIR', 'price' => $ongkir, 'quantity' => 1, 'name' => 'Ongkos kirim J&T'];
            }

            $u = $kunci->user;
            $cust = ['first_name' => mb_substr($u->nama, 0, 50)];
            if (filter_var($u->email, FILTER_VALIDATE_EMAIL) && ! str_ends_with($u->email, '.invalid')) {
                $cust['email'] = $u->email;
            }
            if ($u->no_telepon) {
                $cust['phone'] = mb_substr($u->no_telepon, 0, 19);
            }

            $param = [
                'transaction_details' => ['order_id' => $orderId, 'gross_amount' => $total],
                'customer_details'    => $cust,
            ];
            // Rincian item hanya dikirim bila jumlahnya cocok dengan total (syarat Midtrans)
            if (collect($items)->sum(fn ($i) => $i['price'] * $i['quantity']) === $total) {
                $param['item_details'] = $items;
            }

            $res = $this->http()->post($this->snapUrl(), $param);
            if (! $res->successful() || ! $res->json('token')) {
                Log::error('Midtrans: gagal membuat token', ['status' => $res->status(), 'order' => $orderId]);
                throw new \RuntimeException('Gagal membuat transaksi pembayaran.');
            }

            return Pembayaran::create([
                'id_pesanan'        => $kunci->id_pesanan,
                'order_id_gateway'  => $orderId,
                'metode_pembayaran' => null,
                'jumlah_bayar'      => $total,
                'status_transaksi'  => 'pending',
                'token_pembayaran'  => $res->json('token'),
                'url_pembayaran'    => $res->json('redirect_url'),
            ]);
        });
    }

    /** Validasi signature notifikasi: SHA512(order_id + status_code + gross_amount + kunci rahasia). */
    public function signatureValid(array $n): bool
    {
        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $f) {
            if (! isset($n[$f]) || ! is_scalar($n[$f])) {
                return false;
            }
        }
        $data = $n['order_id'] . $n['status_code'] . $n['gross_amount'];
        $kunci = array_filter([config('services.midtrans.signature_key'), config('services.midtrans.server_key')]);

        foreach ($kunci as $k) {
            if (hash_equals(hash('sha512', $data . $k), strtolower((string) $n['signature_key']))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Tanyakan status ke Midtrans (sumber kebenaran) lalu perbarui pembayaran dan pesanan.
     * Aman dipanggil berulang (idempoten).
     */
    public function sinkron(Pembayaran $b): string
    {
        $res = $this->http()->get($this->statusUrl($b->order_id_gateway));
        $s = $res->json();

        Log::info('Midtrans Status API Debug', [
            'http_status' => $res->status(),
            'response_body' => $res->body(),
        ]);
        if (! is_array($s) || ! isset($s['transaction_status']) || ($s['order_id'] ?? null) !== $b->order_id_gateway) {
            return 'tidak_ada';
        }

        $ts = (string) $s['transaction_status'];
        $fraud = $s['fraud_status'] ?? null;
        $metode = $this->labelMetode($s['payment_type'] ?? null);

        $terbayar = $ts === 'settlement' || ($ts === 'capture' && $fraud === 'accept');
        if ($terbayar) {
            $pesanan = Pesanan::findOrFail($b->id_pesanan);

            // Nominal dari Midtrans harus sama dengan tagihan di database
            if ((int) round((float) ($s['gross_amount'] ?? 0)) !== (int) $pesanan->total_bayar) {
                Log::warning('Midtrans: nominal tidak cocok', ['order' => $b->order_id_gateway]);
                return 'nominal_beda';
            }

            try {
                $hasil = $this->pesanan->konfirmasiLunas($pesanan, $metode ?? 'Midtrans', 0, $b->id_pembayaran, $s);
                if ($hasil === 'sudah' && $b->status_transaksi !== 'success') {
                    // Pesanan sudah lunas lewat jalur lain: catat sebagai pembayaran ganda untuk ditangani
                    $b->update(['status_transaksi' => 'success', 'metode_pembayaran' => $metode,
                                'waktu_bayar' => now(), 'respons_gateway' => $s]);
                    Log::warning('Midtrans: pembayaran ganda', ['order' => $b->order_id_gateway]);
                }

                return 'lunas';
            } catch (\DomainException $e) {
                // Dana masuk, tetapi pesanan tidak dapat diproses (mis. stok sudah habis)
                $b->update(['status_transaksi' => 'success', 'metode_pembayaran' => $metode,
                            'waktu_bayar' => now(), 'respons_gateway' => $s]);
                Log::warning('Midtrans: dana masuk tetapi pesanan tidak diproses, perlu pengembalian dana manual', [
                    'order' => $b->order_id_gateway, 'alasan' => $e->getMessage(),
                ]);

                return 'perlu_penanganan';
            }
        }

        $peta = ['pending' => 'pending', 'deny' => 'failed', 'cancel' => 'failed', 'failure' => 'failed', 'expire' => 'expired'];
        $baru = $ts === 'capture' ? 'pending' : ($peta[$ts] ?? null); // capture non-accept = menunggu tinjauan

        // Status berhasil tidak pernah diturunkan
        if ($baru && $b->status_transaksi !== 'success') {
            $b->update(['status_transaksi' => $baru, 'metode_pembayaran' => $metode ?? $b->metode_pembayaran, 'respons_gateway' => $s]);
        }

        return $baru ?? 'diabaikan';
    }

    private function labelMetode(?string $tipe): ?string
    {
        return match ($tipe) {
            'bank_transfer', 'echannel', 'permata' => 'Transfer Bank',
            'gopay', 'shopeepay', 'qris', 'dana'   => 'E-Wallet',
            'credit_card'                          => 'Kartu Kredit',
            null                                   => null,
            default                                => mb_substr($tipe, 0, 30),
        };
    }
}