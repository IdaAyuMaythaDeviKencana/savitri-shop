<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PesananPelangganController extends Controller
{
    private const STATUS = [
        'menunggu_verifikasi' => ['Menunggu verifikasi', 'warn'],
        'menunggu_pembayaran' => ['Menunggu pembayaran', 'warn'],
        'diproses'            => ['Diproses', 'info'],
        'siap_dikirim'        => ['Siap dikirim', 'info'],
        'selesai'             => ['Selesai', 'ok'],
        'ditolak'             => ['Ditolak', 'bad'],
        'dibatalkan'          => ['Dibatalkan', 'bad'],
    ];

    private const TAB = [
        'semua'      => ['Semua', null],
        'verifikasi' => ['Menunggu verifikasi', ['menunggu_verifikasi']],
        'bayar'      => ['Menunggu pembayaran', ['menunggu_pembayaran']],
        'proses'     => ['Diproses', ['diproses', 'siap_dikirim']],
        'selesai'    => ['Selesai', ['selesai']],
        'batal'      => ['Ditolak / Batal', ['ditolak', 'dibatalkan']],
    ];

    public function index(Request $request): View
    {
        $uid = $request->user()->id_user;
        $t = $request->query('tab');
        $tab = is_string($t) && isset(self::TAB[$t]) ? $t : 'semua';

        $hitung = Pesanan::where('id_user', $uid)
            ->selectRaw('status_pesanan, COUNT(*) as n')->groupBy('status_pesanan')->pluck('n', 'status_pesanan');

        $tabs = [];
        foreach (self::TAB as $kode => [$label, $statuses]) {
            $tabs[$kode] = [$label, $statuses === null ? $hitung->sum() : collect($statuses)->sum(fn ($s) => $hitung[$s] ?? 0)];
        }

        $items = Pesanan::with(['detailPesanan.produk', 'pengiriman'])
            ->where('id_user', $uid)
            ->when(self::TAB[$tab][1], fn ($w, $s) => $w->whereIn('status_pesanan', $s))
            ->orderByDesc('tanggal_pesan')->orderByDesc('id_pesanan')
            ->paginate(5)->withQueryString();

        return view('pesanan.index', ['items' => $items, 'tab' => $tab, 'tabs' => $tabs, 'labelStatus' => self::STATUS]);
    }

    public function show(Request $request, string $kode): View
    {
        $pesanan = Pesanan::with([
            'detailPesanan.produk', 'detailPesanan.detailCustom.bahanKain',
            'detailPesanan.detailCustom.kategori', 'detailPesanan.detailCustom.referensiGambar',
            'pengiriman', 'pembayaran',
        ])->where('id_user', $request->user()->id_user)->where('kode_pesanan', $kode)->firstOrFail();

        return view('pesanan.show', ['p' => $pesanan, 'labelStatus' => self::STATUS]);
    }
}