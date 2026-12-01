<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PesananController extends Controller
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

    public function index(Request $request): View
    {
        $q = is_string($request->query('q')) ? trim(mb_substr($request->query('q'), 0, 100)) : '';
        $like = str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q);

        $jenis = in_array($request->query('jenis'), ['ready_stock', 'custom_kebaya'], true)
            ? $request->query('jenis') : '';
        $status = is_string($request->query('status')) && array_key_exists($request->query('status'), self::STATUS)
            ? $request->query('status') : '';

        $items = Pesanan::with(['user', 'detailPesanan'])
            ->when($q !== '', fn ($w) => $w->where(function ($x) use ($like) {
                $x->where('kode_pesanan', 'like', '%' . $like . '%')
                  ->orWhereHas('user', fn ($u) => $u->where('nama', 'like', '%' . $like . '%'));
            }))
            ->when($jenis === 'custom_kebaya', fn ($w) => $w->whereHas('detailPesanan',
                fn ($d) => $d->where('jenis_item', 'custom_kebaya')))
            ->when($jenis === 'ready_stock', fn ($w) => $w->whereDoesntHave('detailPesanan',
                fn ($d) => $d->where('jenis_item', 'custom_kebaya')))
            ->when($status !== '', fn ($w) => $w->where('status_pesanan', $status))
            ->orderByDesc('tanggal_pesan')
            ->orderByDesc('id_pesanan')
            ->paginate(10)
            ->withQueryString();

        return view('admin.pesanan.index', [
            'items'       => $items,
            'q'           => $q,
            'jenis'       => $jenis,
            'status'      => $status,
            'labelStatus' => self::STATUS,
        ]);
    }

    public function show(Pesanan $pesanan): View
    {
        $pesanan->load([
            'user', 'admin', 'pembayaran', 'pengiriman',
            'detailPesanan.detailCustom.bahanKain',
            'detailPesanan.detailCustom.kategori',
            'detailPesanan.detailCustom.referensiGambar',
        ]);

        return view('admin.pesanan.show', [
            'pesanan'     => $pesanan,
            'labelStatus' => self::STATUS,
        ]);
    }

    public function setujui(Request $request, Pesanan $pesanan): RedirectResponse
    {
        $adminId = $request->user()->id_user;

        $hasil = DB::transaction(function () use ($pesanan, $adminId) {
            $p = Pesanan::with('detailPesanan.detailCustom')
                ->whereKey($pesanan->getKey())
                ->lockForUpdate()
                ->first();

            if ($p->status_verifikasi !== 'menunggu' || $p->status_pesanan !== 'menunggu_verifikasi') {
                return 'sudah';
            }

            $customTanpaSpesifikasi = $p->detailPesanan->contains(
                fn ($d) => $d->jenis_item === 'custom_kebaya' && $d->detailCustom === null
            );
            if ($customTanpaSpesifikasi) {
                return 'spesifikasi';
            }

            $p->status_verifikasi = 'terverifikasi';
            $p->status_pesanan = $p->status_pembayaran === 'lunas' ? 'diproses' : 'menunggu_pembayaran';
            $p->id_admin = $adminId;
            $p->catatan_verifikasi = null;
            $p->save();

            return 'ok';
        });

        if ($hasil === 'sudah') {
            return back()->with('status', 'Pesanan ini sudah diproses sebelumnya.');
        }
        if ($hasil === 'spesifikasi') {
            return back()->with('status', 'Pesanan custom belum memiliki spesifikasi, tidak dapat disetujui.');
        }

        return redirect()->route('admin.pesanan.show', $pesanan)->with('status', 'Pesanan ' . $pesanan->kode_pesanan . ' disetujui.');
    }

    public function tolak(Request $request, Pesanan $pesanan): RedirectResponse
    {
        $data = $request->validate([
            'catatan_verifikasi' => ['required', 'string', 'max:500'],
        ], [
            'catatan_verifikasi.required' => 'Alasan penolakan wajib diisi.',
        ]);
        $adminId = $request->user()->id_user;

        $berhasil = DB::transaction(function () use ($pesanan, $data, $adminId) {
            $p = Pesanan::whereKey($pesanan->getKey())->lockForUpdate()->first();

            if ($p->status_verifikasi !== 'menunggu' || $p->status_pesanan !== 'menunggu_verifikasi') {
                return false;
            }

            $p->status_verifikasi = 'ditolak';
            $p->status_pesanan = 'ditolak';
            $p->id_admin = $adminId;
            $p->catatan_verifikasi = $data['catatan_verifikasi'];
            $p->save();

            return true;
        });

        if (! $berhasil) {
            return back()->with('status', 'Pesanan ini sudah diproses sebelumnya.');
        }

        return redirect()->route('admin.pesanan.show', $pesanan)->with('status', 'Pesanan ' . $pesanan->kode_pesanan . ' ditolak.');
    }
}