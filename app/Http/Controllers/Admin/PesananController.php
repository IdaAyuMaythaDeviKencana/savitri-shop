<?php

namespace App\Http\Controllers\Admin;

use App\Models\Produk;
use App\Services\PesananService;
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

        public function manual(): View
    {
        $produk = Produk::where('is_aktif', true)
            ->where('stok', '>', 0)
            ->orderBy('nama_produk')
            ->get(['id_produk', 'kode_produk', 'nama_produk', 'ukuran', 'harga', 'stok']);

        return view('admin.pesanan.manual', compact('produk'));
    }

    public function simpanManual(Request $request, PesananService $layanan): RedirectResponse
    {
        $data = $request->validate([
            'nama'              => ['required', 'string', 'max:100'],
            'no_telepon'        => ['required', 'string', 'max:20', 'regex:/^[0-9+]{8,20}$/'],
            'alamat'            => ['required', 'string', 'max:500'],
            'items'             => ['required', 'array', 'max:5'],
            'items.*.id_produk' => ['nullable', 'integer', 'exists:produk,id_produk'],
            'items.*.jumlah'    => ['nullable', 'integer', 'min:1', 'max:99', 'required_with:items.*.id_produk'],
            'status_bayar'      => ['required', 'in:lunas,belum'],
            'metode'            => ['nullable', 'in:Transfer Bank,E-Wallet,Tunai', 'required_if:status_bayar,lunas'],
        ], [
            'metode.required_if' => 'Pilih metode pembayaran untuk pesanan yang sudah lunas.',
        ]);

        $baris = collect($data['items'])
            ->filter(fn ($b) => ! empty($b['id_produk']))
            ->values()
            ->all();

        if (count($baris) === 0) {
            return back()->withInput()->withErrors(['items' => 'Pilih minimal satu produk.']);
        }

        try {
            $pesanan = $layanan->buatManualReadyStock(
                ['nama' => $data['nama'], 'no_telepon' => $data['no_telepon'], 'alamat' => $data['alamat']],
                $baris,
                $data['status_bayar'],
                $data['metode'] ?? null,
                $request->user()->id_user
            );
        } catch (\DomainException $e) {
            return back()->withInput()->withErrors(['items' => $e->getMessage()]);
        }

        $pesan = 'Pesanan ' . $pesanan->kode_pesanan . ' berhasil dibuat.';
        if ($pesanan->user->nama !== $data['nama']) {
            $pesan .= ' Nomor telepon ini sudah terdaftar atas nama "' . $pesanan->user->nama . '", akun itu yang dipakai.';
        }

        return redirect()->route('admin.pesanan.show', $pesanan)->with('status', $pesan);
    }

    public function setujui(Request $request, Pesanan $pesanan): RedirectResponse
    {
        $request->validate(['harga_final' => ['nullable', 'integer', 'min:50000', 'max:5000000']]);
        $adminId = $request->user()->id_user;
        $hargaFinal = $request->filled('harga_final') ? (int) $request->input('harga_final') : null;

        $hasil = DB::transaction(function () use ($pesanan, $adminId, $hargaFinal) {
            $p = Pesanan::with(['detailPesanan.detailCustom', 'pengiriman'])
                ->whereKey($pesanan->getKey())->lockForUpdate()->first();

            if ($p->status_verifikasi !== 'menunggu' || $p->status_pesanan !== 'menunggu_verifikasi') {
                return 'sudah';
            }

            $itemCustom = $p->detailPesanan->where('jenis_item', 'custom_kebaya');
            if ($itemCustom->contains(fn ($d) => $d->detailCustom === null)) {
                return 'spesifikasi';
            }

            if ($itemCustom->count() === 1) {
                if ($hargaFinal === null) {
                    return 'harga';
                }
                // Penyesuaian harga custom. estimasi_harga (hitungan sistem) dibiarkan sebagai arsip.
                $item = $itemCustom->first();
                $item->harga_satuan = $hargaFinal;
                $item->subtotal = $hargaFinal * $item->jumlah;
                $item->save();

                $subtotal = (int) $p->detailPesanan->sum('subtotal');
                $p->subtotal = $subtotal;
                $p->total_bayar = $subtotal + (int) optional($p->pengiriman)->biaya_ongkir;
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
        if ($hasil === 'harga') {
            return back()->withErrors(['harga_final' => 'Isi harga final kebaya custom.']);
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
        public function lunas(Request $request, Pesanan $pesanan, PesananService $layanan): RedirectResponse
    {
        $data = $request->validate(['metode' => ['required', 'in:Transfer Bank,E-Wallet,Tunai']]);

        try {
            $hasil = $layanan->konfirmasiLunas($pesanan, $data['metode'], $request->user()->id_user);
        } catch (\DomainException $e) {
            return back()->with('status', $e->getMessage());
        }

        return back()->with('status', $hasil === 'sudah' ? 'Pesanan ini sudah lunas.' : 'Pembayaran dikonfirmasi. Stok diperbarui.');
    }
}