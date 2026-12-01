<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DetailCustom;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalPesanan = Pesanan::count();
        $menungguVerifikasi = Pesanan::where('status_verifikasi', 'menunggu')->count();
        $menungguKirim = Pesanan::where('status_pesanan', 'siap_dikirim')->count();
        $produksiBerlangsung = DetailCustom::where('status_produksi', 'diproses')->count();

        $bayarBerhasil = Pembayaran::where('status_transaksi', 'success')->count();
        $bayarTotal = Pembayaran::count();
        $nilaiBayar = (int) Pembayaran::where('status_transaksi', 'success')->sum('jumlah_bayar');

        $totalPenjualan = (int) Pesanan::where('status_pembayaran', 'lunas')->sum('total_bayar');

        // Penjualan aktual per bulan (hanya pesanan lunas), 6 bulan terakhir yang memiliki data
        $perBulan = Pesanan::where('status_pembayaran', 'lunas')
            ->select(
                DB::raw("DATE_FORMAT(tanggal_pesan, '%Y-%m') as bulan"),
                DB::raw('SUM(total_bayar) as total')
            )
            ->groupBy('bulan')
            ->orderBy('bulan', 'desc')
            ->limit(6)
            ->get()
            ->sortBy('bulan')
            ->values();

        $maks = (int) ($perBulan->max('total') ?? 0);

        $pesananTerbaru = Pesanan::with('user')
            ->orderByDesc('tanggal_pesan')
            ->orderByDesc('id_pesanan')
            ->limit(6)
            ->get();

        return view('admin.dashboard', compact(
            'totalPesanan', 'menungguVerifikasi', 'menungguKirim', 'produksiBerlangsung',
            'bayarBerhasil', 'bayarTotal', 'nilaiBayar', 'totalPenjualan',
            'perBulan', 'maks', 'pesananTerbaru'
        ));
    }
}