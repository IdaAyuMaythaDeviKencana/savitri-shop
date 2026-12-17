<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DetailPesanan;
use App\Models\Pembayaran;
use App\Models\Pengiriman;
use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    private const JENIS = [
        'penjualan'  => 'Laporan Penjualan',
        'pembayaran' => 'Laporan Pembayaran',
        'pengiriman' => 'Laporan Pengiriman',
    ];

    public function index(Request $request): View
    {
        [$dari, $sampai, $jenis] = $this->filter($request);
        $b = $this->bangun($jenis, $dari, $sampai);

        return view('admin.laporan.index', [
            'jenis'       => $jenis,
            'daftarJenis' => self::JENIS,
            'dari'        => $dari,
            'sampai'      => $sampai,
            'kolom'       => $b['kolom'],
            'cards'       => $b['cards'],
            'items'       => $b['query']->paginate(10)->withQueryString()->through($b['baris']),
        ]);
    }

    public function unduh(Request $request): StreamedResponse
    {
        [$dari, $sampai, $jenis] = $this->filter($request);
        $b = $this->bangun($jenis, $dari, $sampai);
        $rows = $b['query']->limit(5000)->get()->map($b['baris']);

        $aman = function ($v) {
            if (is_string($v) && preg_match('/^[=+\-@\t\r]/', $v)) {
                return "'" . $v;
            }
            return $v;
        };

        return response()->streamDownload(function () use ($b, $rows, $aman) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_map(fn ($k) => $k[0], $b['kolom']), ';');
            foreach ($rows as $r) {
                $line = [];
                foreach ($b['kolom'] as $i => [$label, $tipe]) {
                    $v = $r[$i];
                    $line[] = $tipe === 'tgl' ? ($v ? $v->format('Y-m-d H:i') : '') : $aman($v);
                }
                fputcsv($out, $line, ';');
            }
            fclose($out);
        }, 'laporan-' . $jenis . '-' . $dari . '_sd_' . $sampai . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function filter(Request $r): array
    {
        $tgl = function ($v, $default) {
            if (is_string($v)) {
                $d = \DateTime::createFromFormat('Y-m-d', $v);
                if ($d && $d->format('Y-m-d') === $v) {
                    return $v;
                }
            }
            return $default;
        };

        $dari = $tgl($r->query('dari'), now()->startOfYear()->toDateString());
        $sampai = $tgl($r->query('sampai'), now()->toDateString());
        if ($dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        $j = $r->query('jenis');
        $jenis = is_string($j) && isset(self::JENIS[$j]) ? $j : 'penjualan';

        return [$dari, $sampai, $jenis];
    }

    private function bangun(string $jenis, string $dari, string $sampai): array
    {
        $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');

        if ($jenis === 'pembayaran') {
            $q = Pembayaran::where('status_transaksi', 'success')
                ->whereDate('waktu_bayar', '>=', $dari)->whereDate('waktu_bayar', '<=', $sampai);
            $top = (clone $q)->selectRaw('metode_pembayaran, COUNT(*) as n')
                ->groupBy('metode_pembayaran')->orderByDesc('n')->first();

            return [
                'cards' => [
                    ['Total Pembayaran Masuk', $rp((clone $q)->sum('jumlah_bayar')), 'Transaksi berhasil pada periode'],
                    ['Jumlah Transaksi', (string) (clone $q)->count(), 'Pembayaran berhasil'],
                    ['Metode Terbanyak', $top->metode_pembayaran ?? '-', $top ? $top->n . ' transaksi' : 'Belum ada data'],
                ],
                'kolom' => [['ID Transaksi', 'txt'], ['Tanggal Bayar', 'tgl'], ['Kode Pesanan', 'txt'],
                            ['Pelanggan', 'txt'], ['Metode', 'txt'], ['Jumlah', 'rp']],
                'query' => (clone $q)->with('pesanan.user')->orderByDesc('waktu_bayar')->orderByDesc('id_pembayaran'),
                'baris' => fn ($b) => [$b->order_id_gateway, $b->waktu_bayar, $b->pesanan->kode_pesanan ?? '-',
                                       $b->pesanan->user->nama ?? '-', $b->metode_pembayaran ?? '-', (int) $b->jumlah_bayar],
            ];
        }

        if ($jenis === 'pengiriman') {
            $q = Pengiriman::whereHas('pesanan', fn ($p) => $p
                ->whereDate('tanggal_pesan', '>=', $dari)->whereDate('tanggal_pesan', '<=', $sampai));
            $label = ['belum_dikirim' => 'Belum dikirim', 'dikirim' => 'Dikirim',
                      'dalam_perjalanan' => 'Dalam perjalanan', 'diterima' => 'Diterima', 'gagal' => 'Gagal'];

            return [
                'cards' => [
                    ['Total Ongkos Kirim', $rp((clone $q)->sum('biaya_ongkir')), 'Dari data pengiriman pada periode'],
                    ['Jumlah Pengiriman', (string) (clone $q)->count(), 'Pesanan yang sudah memiliki data pengiriman'],
                    ['Sudah Diterima', (string) (clone $q)->where('status_pengiriman', 'diterima')->count(), 'Sampai ke pelanggan'],
                ],
                'kolom' => [['Kode Pesanan', 'txt'], ['Tanggal Pesanan', 'tgl'], ['Penerima', 'txt'],
                            ['Tujuan', 'txt'], ['Nomor Resi', 'txt'], ['Status', 'txt'], ['Ongkir', 'rp']],
                'query' => (clone $q)->with('pesanan')->orderByDesc('id_pengiriman'),
                'baris' => fn ($g) => [$g->pesanan->kode_pesanan ?? '-', $g->pesanan->tanggal_pesan ?? null, $g->nama_penerima,
                                       $g->kota_tujuan . ', ' . $g->provinsi_tujuan, $g->nomor_resi ?? '-',
                                       $label[$g->status_pengiriman] ?? $g->status_pengiriman, (int) $g->biaya_ongkir],
            ];
        }

        // Penjualan
        $q = Pesanan::where('status_pembayaran', 'lunas')
            ->whereNotIn('status_pesanan', ['ditolak', 'dibatalkan'])
            ->whereDate('tanggal_pesan', '>=', $dari)->whereDate('tanggal_pesan', '<=', $sampai);
        $ids = (clone $q)->select('id_pesanan');
        $terjual = (int) DetailPesanan::whereIn('id_pesanan', $ids)->sum('jumlah');
        $top = DetailPesanan::whereIn('id_pesanan', $ids)->selectRaw('nama_produk, SUM(jumlah) as total')
            ->groupBy('nama_produk')->orderByDesc('total')->first();

        return [
            'cards' => [
                ['Total Penjualan', $rp((clone $q)->sum('total_bayar')), 'Pesanan lunas pada periode'],
                ['Total Pesanan', (string) (clone $q)->count(), 'Tidak termasuk ditolak dan dibatalkan'],
                ['Total Produk Terjual', $terjual . ' pcs', 'Terlaris: ' . ($top->nama_produk ?? '-')],
            ],
            'kolom' => [['Kode Pesanan', 'txt'], ['Tanggal', 'tgl'], ['Pelanggan', 'txt'],
                        ['Jumlah Produk', 'txt'], ['Total Penjualan', 'rp']],
            'query' => (clone $q)->with(['user', 'detailPesanan'])->orderByDesc('tanggal_pesan')->orderByDesc('id_pesanan'),
            'baris' => function ($p) {
                $n = $p->detailPesanan->count();
                $c = $p->detailPesanan->where('jenis_item', 'custom_kebaya')->count();
                $tipe = $c === 0 ? 'Ready' : ($c === $n ? 'Custom' : 'Campuran');

                return [$p->kode_pesanan, $p->tanggal_pesan, $p->user->nama ?? '-',
                        $p->detailPesanan->sum('jumlah') . ' pcs (' . $tipe . ')', (int) $p->total_bayar];
            },
        ];
    }
}