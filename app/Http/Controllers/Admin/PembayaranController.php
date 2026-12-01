<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PembayaranController extends Controller
{
    private const STATUS = [
        'success' => ['Berhasil', 'ok'],
        'pending' => ['Menunggu', 'warn'],
        'failed'  => ['Gagal', 'bad'],
        'expired' => ['Kedaluwarsa', 'neutral'],
    ];

    public function index(Request $request): View
    {
        $q = is_string($request->query('q')) ? trim(mb_substr($request->query('q'), 0, 100)) : '';
        $like = str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q);

        $status = is_string($request->query('status')) && array_key_exists($request->query('status'), self::STATUS)
            ? $request->query('status') : '';
        $metode = is_string($request->query('metode')) ? mb_substr($request->query('metode'), 0, 30) : '';
        $dari = $this->tanggal($request->query('dari'));
        $sampai = $this->tanggal($request->query('sampai'));

        $items = Pembayaran::with('pesanan.user')
            ->when($q !== '', fn ($w) => $w->where(function ($x) use ($like) {
                $x->where('order_id_gateway', 'like', '%' . $like . '%')
                  ->orWhereHas('pesanan', fn ($p) => $p->where('kode_pesanan', 'like', '%' . $like . '%'))
                  ->orWhereHas('pesanan.user', fn ($u) => $u->where('nama', 'like', '%' . $like . '%'));
            }))
            ->when($status !== '', fn ($w) => $w->where('status_transaksi', $status))
            ->when($metode !== '', fn ($w) => $w->where('metode_pembayaran', $metode))
            ->when($dari, fn ($w) => $w->whereDate('waktu_bayar', '>=', $dari))
            ->when($sampai, fn ($w) => $w->whereDate('waktu_bayar', '<=', $sampai))
            ->orderByRaw('COALESCE(waktu_bayar, created_at) DESC')
            ->orderByDesc('id_pembayaran')
            ->paginate(10)
            ->appends($request->except('detail'));

        $total = Pembayaran::count();
        $berhasil = Pembayaran::where('status_transaksi', 'success')->count();
        $stat = [
            'masuk'    => (int) Pembayaran::where('status_transaksi', 'success')->sum('jumlah_bayar'),
            'berhasil' => $berhasil,
            'persen'   => $total > 0 ? round($berhasil / $total * 100, 1) : 0,
            'menunggu' => Pembayaran::where('status_transaksi', 'pending')->count(),
            'gagal'    => Pembayaran::whereIn('status_transaksi', ['failed', 'expired'])->count(),
        ];

        $daftarMetode = Pembayaran::whereNotNull('metode_pembayaran')
            ->distinct()->orderBy('metode_pembayaran')->pluck('metode_pembayaran');

        $detailId = $request->integer('detail');
        $detail = $detailId > 0
            ? Pembayaran::with(['pesanan.user', 'pesanan.detailPesanan'])->find($detailId)
            : null;

        return view('admin.pembayaran.index', [
            'items'        => $items,
            'stat'         => $stat,
            'daftarMetode' => $daftarMetode,
            'detail'       => $detail,
            'labelStatus'  => self::STATUS,
            'q'            => $q,
            'status'       => $status,
            'metode'       => $metode,
            'dari'         => $dari,
            'sampai'       => $sampai,
        ]);
    }

    private function tanggal(mixed $nilai): ?string
    {
        if (! is_string($nilai)) {
            return null;
        }
        $d = \DateTime::createFromFormat('Y-m-d', $nilai);

        return $d && $d->format('Y-m-d') === $nilai ? $nilai : null;
    }
}