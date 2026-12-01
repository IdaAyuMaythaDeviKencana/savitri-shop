<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengiriman;
use App\Models\Pesanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PengirimanController extends Controller
{
    private const STATUS = [
        'belum_dikirim'    => ['Belum dikirim', 'warn'],
        'dikirim'          => ['Dikirim', 'info'],
        'dalam_perjalanan' => ['Dalam perjalanan', 'info'],
        'diterima'         => ['Diterima', 'ok'],
        'gagal'            => ['Gagal', 'bad'],
    ];

    private const DIKIRIM = ['dikirim', 'dalam_perjalanan', 'diterima'];
    private const LAYANAN = ['Reguler (EZ)', 'Ekonomi', 'Express'];

    private function layak()
    {
        return Pesanan::where('status_verifikasi', 'terverifikasi')
            ->where('status_pembayaran', 'lunas');
    }

    private function pastikanLayak(Pesanan $pesanan): void
    {
        abort_unless(
            $pesanan->status_verifikasi === 'terverifikasi' && $pesanan->status_pembayaran === 'lunas',
            404
        );
    }

    public function index(Request $request): View
    {
        $q = is_string($request->query('q')) ? trim(mb_substr($request->query('q'), 0, 100)) : '';
        $like = str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q);
        $status = is_string($request->query('status')) ? $request->query('status') : '';
        if ($status !== 'belum_ada' && ! array_key_exists($status, self::STATUS)) {
            $status = '';
        }

        $items = $this->layak()
            ->with(['user', 'pengiriman'])
            ->when($q !== '', fn ($w) => $w->where(function ($x) use ($like) {
                $x->where('kode_pesanan', 'like', '%' . $like . '%')
                  ->orWhereHas('user', fn ($u) => $u->where('nama', 'like', '%' . $like . '%'));
            }))
            ->when($status === 'belum_ada', fn ($w) => $w->whereDoesntHave('pengiriman'))
            ->when($status !== '' && $status !== 'belum_ada',
                fn ($w) => $w->whereHas('pengiriman', fn ($g) => $g->where('status_pengiriman', $status)))
            ->orderByDesc('tanggal_pesan')
            ->orderByDesc('id_pesanan')
            ->paginate(10)
            ->withQueryString();

        $stat = [
            'perlu'    => $this->layak()->whereDoesntHave('pengiriman')->count(),
            'belum'    => Pengiriman::where('status_pengiriman', 'belum_dikirim')->count(),
            'jalan'    => Pengiriman::whereIn('status_pengiriman', ['dikirim', 'dalam_perjalanan'])->count(),
            'diterima' => Pengiriman::where('status_pengiriman', 'diterima')->count(),
        ];

        return view('admin.pengiriman.index', [
            'items'       => $items,
            'stat'        => $stat,
            'labelStatus' => self::STATUS,
            'q'           => $q,
            'status'      => $status,
        ]);
    }

    public function show(Pesanan $pesanan): View
    {
        $this->pastikanLayak($pesanan);
        $pesanan->load(['user', 'pengiriman', 'detailPesanan.detailCustom']);

        return view('admin.pengiriman.show', [
            'pesanan'     => $pesanan,
            'labelStatus' => self::STATUS,
            'layanan'     => self::LAYANAN,
        ]);
    }

    public function update(Request $request, Pesanan $pesanan): RedirectResponse
    {
        $this->pastikanLayak($pesanan);

        $data = $request->validate([
            'nama_penerima'       => ['required', 'string', 'max:100'],
            'no_telepon_penerima' => ['required', 'string', 'max:20', 'regex:/^[0-9+]{8,20}$/'],
            'alamat_tujuan'       => ['required', 'string', 'max:500'],
            'kota_tujuan'         => ['required', 'string', 'max:80'],
            'provinsi_tujuan'     => ['required', 'string', 'max:80'],
            'kode_pos'            => ['nullable', 'digits:5'],
            'berat_total'         => ['required', 'integer', 'min:1', 'max:100000'],
            'biaya_ongkir'        => ['required', 'integer', 'min:0', 'max:10000000'],
            'ekspedisi'           => ['required', Rule::in(['J&T Express'])],
            'layanan_ekspedisi'   => ['required', Rule::in(self::LAYANAN)],
            'status_pengiriman'   => ['required', Rule::in(array_keys(self::STATUS))],
            'nomor_resi'          => ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9\-]+$/'],
            'tanggal_kirim'       => ['nullable', 'date_format:Y-m-d'],
        ], [
            'berat_total.min'   => 'Berat minimal 1 gram.',
            'kode_pos.digits'   => 'Kode pos harus 5 angka.',
            'nomor_resi.regex'  => 'Nomor resi hanya boleh huruf, angka, dan tanda hubung.',
        ]);

        $galat = DB::transaction(function () use ($pesanan, $data) {
            $p = Pesanan::with('detailPesanan.detailCustom')
                ->whereKey($pesanan->getKey())
                ->lockForUpdate()
                ->first();

            $ada = Pengiriman::where('id_pesanan', $p->id_pesanan)->first();
            $status = $data['status_pengiriman'];
            $dikirim = in_array($status, self::DIKIRIM, true);

            if ($ada && $ada->status_pengiriman === 'diterima' && $status !== 'diterima') {
                return 'Pengiriman yang sudah diterima tidak dapat diubah kembali.';
            }

            $customBelumSelesai = $p->detailPesanan->contains(
                fn ($d) => $d->jenis_item === 'custom_kebaya'
                    && optional($d->detailCustom)->status_produksi !== 'selesai'
            );
            if ($dikirim && $customBelumSelesai) {
                return 'Pesanan custom belum selesai diproduksi, belum dapat dikirim.';
            }

            $tanggal = $data['tanggal_kirim'] ?? null;
            if ($dikirim && ! $tanggal) {
                $tanggal = now()->toDateString();
            }
            if ($tanggal && $tanggal < $p->tanggal_pesan->toDateString()) {
                return 'Tanggal kirim tidak boleh sebelum tanggal pesanan.';
            }

            $resi = $data['nomor_resi'] ?? null;
            if ($dikirim && ! $resi) {
                $resi = 'SIM-JNT-' . str_replace('ORD-', '', $p->kode_pesanan);
            }

            Pengiriman::updateOrCreate(
                ['id_pesanan' => $p->id_pesanan],
                [
                    'nama_penerima'       => $data['nama_penerima'],
                    'no_telepon_penerima' => $data['no_telepon_penerima'],
                    'alamat_tujuan'       => $data['alamat_tujuan'],
                    'kota_tujuan'         => $data['kota_tujuan'],
                    'provinsi_tujuan'     => $data['provinsi_tujuan'],
                    'kode_pos'            => $data['kode_pos'] ?? null,
                    'id_area_tujuan'      => $ada->id_area_tujuan ?? 'MANUAL',
                    'berat_total'         => $data['berat_total'],
                    'biaya_ongkir'        => $data['biaya_ongkir'],
                    'ekspedisi'           => $data['ekspedisi'],
                    'layanan_ekspedisi'   => $data['layanan_ekspedisi'],
                    'status_pengiriman'   => $status,
                    'nomor_resi'          => $resi,
                    'tanggal_kirim'       => $tanggal,
                ]
            );

            // Sinkron ke status pesanan (hanya jika masih diproses / siap dikirim)
            if (in_array($p->status_pesanan, ['diproses', 'siap_dikirim'], true) && $status !== 'gagal') {
                $p->status_pesanan = $status === 'diterima' ? 'selesai' : 'siap_dikirim';
                $p->save();
            }

            return null;
        });

        if ($galat) {
            return back()->withInput()->withErrors(['status_pengiriman' => $galat]);
        }

        return redirect()->route('admin.pengiriman.show', $pesanan)
            ->with('status', 'Data pengiriman ' . $pesanan->kode_pesanan . ' berhasil disimpan.');
    }
}