<?php

namespace App\Services;

use App\Models\DetailPesanan;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\User;
use App\Models\Pengiriman;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\BahanKain;
use App\Models\DetailCustom;
use App\Models\ReferensiGambar;

class PesananService
{
    /**
     * @param array $pelanggan ['nama','no_telepon','alamat']
     * @param array $baris     [['id_produk'=>..,'jumlah'=>..], ...]
     * @throws \DomainException jika produk tidak tersedia atau stok kurang
     */
    public function buatManualReadyStock(array $pelanggan, array $baris, string $statusBayar, ?string $metode, int $idAdmin): Pesanan
    {
        for ($i = 1; $i <= 3; $i++) {
            try {
                return DB::transaction(fn () => $this->simpan($pelanggan, $baris, $statusBayar, $metode, $idAdmin));
            } catch (QueryException $e) {
                // 1062 = bentrok kode unik (dua pesanan dibuat bersamaan), coba lagi
                if (($e->errorInfo[1] ?? null) !== 1062 || $i === 3) {
                    throw $e;
                }
            }
        }

        throw new \RuntimeException('Gagal membuat pesanan.');
    }

    private function simpan(array $pelanggan, array $baris, string $statusBayar, ?string $metode, int $idAdmin): Pesanan
    {
        // Gabungkan baris yang memilih produk sama
        $jumlahPerProduk = [];
        foreach ($baris as $b) {
            $id = (int) $b['id_produk'];
            $jumlahPerProduk[$id] = ($jumlahPerProduk[$id] ?? 0) + (int) $b['jumlah'];
        }
        ksort($jumlahPerProduk);

        // Kunci baris produk (urutan tetap agar tidak saling menunggu)
        $produk = Produk::whereIn('id_produk', array_keys($jumlahPerProduk))
            ->orderBy('id_produk')
            ->lockForUpdate()
            ->get()
            ->keyBy('id_produk');

        $subtotal = 0;
        $item = [];
        foreach ($jumlahPerProduk as $id => $jumlah) {
            $p = $produk->get($id);
            if (! $p || ! $p->is_aktif) {
                throw new \DomainException('Ada produk yang tidak tersedia.');
            }
            if ($p->stok < $jumlah) {
                throw new \DomainException('Stok "' . $p->nama_produk . '" tidak cukup (tersisa ' . $p->stok . ').');
            }
            $sub = (int) $p->harga * $jumlah;
            $subtotal += $sub;
            $item[] = [$p, $jumlah, $sub];
        }

        // Pelanggan: pakai akun yang nomor teleponnya sama, atau buat akun baru
        $user = User::where('no_telepon', $pelanggan['no_telepon'])->where('role', 'pelanggan')->first();
        if (! $user) {
            $user = new User();
            $user->forceFill([
                'nama'       => $pelanggan['nama'],
                'email'      => 'manual-' . Str::lower(Str::random(16)) . '@savitri.invalid',
                'password'   => Str::random(40),
                'no_telepon' => $pelanggan['no_telepon'],
                'alamat'     => $pelanggan['alamat'],
                'role'       => 'pelanggan',
            ])->save();
        }

        // Kode pesanan berikutnya
        $tahun = now()->format('Y');
        $terakhir = Pesanan::where('kode_pesanan', 'like', 'ORD-' . $tahun . '-%')
            ->lockForUpdate()
            ->orderByDesc('kode_pesanan')
            ->value('kode_pesanan');
        $nomor = $terakhir ? ((int) explode('-', $terakhir)[2]) + 1 : 1;
        $urut = sprintf('%s-%03d', $tahun, $nomor);

        $lunas = $statusBayar === 'lunas';

        $pesanan = Pesanan::create([
            'kode_pesanan'       => 'ORD-' . $urut,
            'id_user'            => $user->id_user,
            'id_admin'           => $idAdmin,
            'tanggal_pesan'      => now(),
            'subtotal'           => $subtotal,
            'total_bayar'        => $subtotal,
            'status_verifikasi'  => 'terverifikasi',
            'status_pembayaran'  => $lunas ? 'lunas' : 'belum_dibayar',
            'status_pesanan'     => $lunas ? 'diproses' : 'menunggu_pembayaran',
            'catatan_verifikasi' => null,
        ]);

        foreach ($item as [$p, $jumlah, $sub]) {
            DetailPesanan::create([
                'id_pesanan'     => $pesanan->id_pesanan,
                'id_produk'      => $p->id_produk,
                'nama_produk'    => $p->nama_produk,
                'jenis_item'     => 'ready_stock',
                'jumlah'         => $jumlah,
                'harga_satuan'   => $p->harga,
                'subtotal'       => $sub,
                'ukuran_standar' => $p->ukuran,
            ]);
            if ($lunas) {
                $p->decrement('stok', $jumlah);
            }
        }

        Pembayaran::create([
            'id_pesanan'        => $pesanan->id_pesanan,
            'order_id_gateway'  => 'MAN-' . $urut,
            'metode_pembayaran' => $metode,
            'jumlah_bayar'      => $subtotal,
            'status_transaksi'  => $lunas ? 'success' : 'pending',
            'waktu_bayar'       => $lunas ? now() : null,
        ]);

        return $pesanan->load('user');
    }
        public function buatCheckout(User $user, array $ids, array $alamat, array $lokasi, array $ongkir): Pesanan
    {
        for ($i = 1; $i <= 3; $i++) {
            try {
                return DB::transaction(function () use ($user, $ids, $alamat, $lokasi, $ongkir) {
                    $produk = Produk::whereIn('id_produk', $ids)->orderBy('id_produk')->get();
                    if ($produk->count() !== count($ids)) {
                        throw new \DomainException('Ada produk di keranjang yang tidak tersedia.');
                    }
                    foreach ($produk as $p) {
                        // Stok hanya diperiksa di sini. Pengurangan terjadi saat pembayaran lunas.
                        if (! $p->is_aktif || $p->stok <= 0) {
                            throw new \DomainException('"' . $p->nama_produk . '" sudah habis terjual.');
                        }
                    }

                    $subtotal = (int) $produk->sum('harga');
                    $pesanan = Pesanan::create([
                        'kode_pesanan'      => $this->kodeBerikut(),
                        'id_user'           => $user->id_user,
                        'id_admin'          => null,
                        'tanggal_pesan'     => now(),
                        'subtotal'          => $subtotal,
                        'total_bayar'       => $subtotal + (int) $ongkir['biaya'],
                        'status_verifikasi' => 'menunggu',
                        'status_pembayaran' => 'belum_dibayar',
                        'status_pesanan'    => 'menunggu_verifikasi',
                    ]);

                    foreach ($produk as $p) {
                        DetailPesanan::create([
                            'id_pesanan' => $pesanan->id_pesanan, 'id_produk' => $p->id_produk,
                            'nama_produk' => $p->nama_produk, 'jenis_item' => 'ready_stock',
                            'jumlah' => 1, 'harga_satuan' => $p->harga, 'subtotal' => $p->harga,
                            'ukuran_standar' => $p->ukuran,
                        ]);
                    }

                    $pos = preg_match('/^\d{5}$/', (string) ($lokasi['kode_pos'] ?? '')) ? $lokasi['kode_pos'] : null;
                    Pengiriman::create([
                        'id_pesanan'          => $pesanan->id_pesanan,
                        'nama_penerima'       => $alamat['nama'],
                        'no_telepon_penerima' => $alamat['telepon'],
                        'alamat_tujuan'       => $alamat['alamat'],
                        'kota_tujuan'         => mb_substr($lokasi['kota'], 0, 80),
                        'provinsi_tujuan'     => mb_substr($lokasi['provinsi'], 0, 80),
                        'kode_pos'            => $pos,
                        'id_area_tujuan'      => (string) $lokasi['id'],
                        'berat_total'         => $ongkir['berat'],
                        'biaya_ongkir'        => $ongkir['biaya'],
                        'ekspedisi'           => 'J&T Express',
                        'layanan_ekspedisi'   => mb_substr($ongkir['layanan'], 0, 50),
                        'status_pengiriman'   => 'belum_dikirim',
                    ]);

                    return $pesanan;
                });
            } catch (QueryException $e) {
                if (($e->errorInfo[1] ?? null) !== 1062 || $i === 3) {
                    throw $e;
                }
            }
        }
        throw new \RuntimeException('Gagal membuat pesanan.');
    }

    private function kodeBerikut(): string
    {
        $tahun = now()->format('Y');
        $akhir = Pesanan::where('kode_pesanan', 'like', 'ORD-' . $tahun . '-%')
            ->lockForUpdate()->orderByDesc('kode_pesanan')->value('kode_pesanan');

        return sprintf('ORD-%s-%03d', $tahun, $akhir ? ((int) explode('-', $akhir)[2]) + 1 : 1);
    }
    /** Konfirmasi lunas. Stok divalidasi ulang dan dikurangi dalam satu transaksi terkunci. */
    public function konfirmasiLunas(Pesanan $pesanan, string $metode, int $idAdmin, ?int $idPembayaran = null, ?array $respons = null): string
    {
        return DB::transaction(function () use ($pesanan, $metode, $idAdmin, $idPembayaran, $respons) {
            $p = Pesanan::with('detailPesanan')->whereKey($pesanan->getKey())->lockForUpdate()->first();

            if ($p->status_pembayaran === 'lunas') {
                return 'sudah'; // idempoten: tidak mengurangi stok dua kali
            }
            if ($p->status_verifikasi !== 'terverifikasi' || in_array($p->status_pesanan, ['ditolak', 'dibatalkan'], true)) {
                throw new \DomainException('Pesanan harus terverifikasi dan tidak ditolak atau dibatalkan.');
            }

            $jumlah = $p->detailPesanan->where('jenis_item', 'ready_stock')->groupBy('id_produk')
                ->map(fn ($g) => (int) $g->sum('jumlah'));

            $produk = Produk::whereIn('id_produk', $jumlah->keys())->orderBy('id_produk')->lockForUpdate()->get()->keyBy('id_produk');
            foreach ($jumlah as $id => $n) {
                $pr = $produk->get($id);
                if (! $pr || $pr->stok < $n) {
                    throw new \DomainException('Stok "' . ($pr->nama_produk ?? 'produk') . '" tidak cukup, produk sudah terjual ke pelanggan lain. Pesanan tidak ditandai lunas.');
                }
            }
            foreach ($jumlah as $id => $n) {
                $produk->get($id)->decrement('stok', $n);
            }

                $bayar = $idPembayaran
                ? Pembayaran::where('id_pesanan', $p->id_pesanan)->whereKey($idPembayaran)->first()
                : Pembayaran::where('id_pesanan', $p->id_pesanan)->orderByDesc('id_pembayaran')->first();
            $nilai = [
                'metode_pembayaran' => $metode, 'jumlah_bayar' => $p->total_bayar,
                'status_transaksi' => 'success', 'waktu_bayar' => now(),
            ];
            if ($respons) {
                $nilai['respons_gateway'] = $respons;
            }
            if ($bayar) {
                $bayar->update($nilai);
            } else {
                Pembayaran::create($nilai + [
                    'id_pesanan' => $p->id_pesanan,
                    'order_id_gateway' => str_replace('ORD-', 'MAN-', $p->kode_pesanan),
                ]);
            }

            $p->status_pembayaran = 'lunas';
            $p->status_pesanan = 'diproses';
            $p->save();

            return 'ok';
        });
    }
    
    public function buatCustom(User $user, array $d, array $alamat, array $lokasi, array $ongkir): Pesanan
    {
        for ($i = 1; $i <= 3; $i++) {
            try {
                return DB::transaction(function () use ($user, $d, $alamat, $lokasi, $ongkir) {
                    $e = app(EstimasiCustomService::class);
                    $kel = $e->kelompok($d['pilihan_ukuran'], (float) ($d['ukuran_tubuh']['lingkar_dada'] ?? 0));
                    $kebutuhan = $e->kebutuhan($kel);

                    // Kain dikunci dan diperiksa. Stok kain baru dikurangi saat pembayaran lunas.
                    $kain = BahanKain::whereKey($d['id_kain'])->lockForUpdate()->first();
                    if (! $kain || ! $kain->is_aktif || (float) $kain->stok_meter < $kebutuhan) {
                        throw new \DomainException('Kain yang dipilih sudah tidak tersedia. Silakan pilih kain lain.');
                    }

                    $payet = $d['payet'] ?? 'tanpa';
                    $kompleks = (bool) ($d['kompleks'] ?? false);
                    $harga = $e->hitung($kain, $kel, $payet, $kompleks)['nilai'];
                    $custom = $d['pilihan_ukuran'] === 'custom';
                    $teksModel = $d['model'] . match (true) {
                        $payet === 'tabur'                 => ' | Payet tabur',
                        $payet === 'full'                  => ' | Full payet',
                        $kompleks                          => ' | Model kompleks',
                        default                            => '',
                    };

                    $pesanan = Pesanan::create([
                        'kode_pesanan'      => $this->kodeBerikut(),
                        'id_user'           => $user->id_user,
                        'id_admin'          => null,
                        'tanggal_pesan'     => now(),
                        'subtotal'          => $harga,
                        'total_bayar'       => $harga + (int) $ongkir['biaya'],
                        'status_verifikasi' => 'menunggu',
                        'status_pembayaran' => 'belum_dibayar',
                        'status_pesanan'    => 'menunggu_verifikasi',
                    ]);

                    $detail = DetailPesanan::create([
                        'id_pesanan' => $pesanan->id_pesanan, 'id_produk' => null,
                        'nama_produk' => 'Kebaya Custom', 'jenis_item' => 'custom_kebaya',
                        'jumlah' => 1, 'harga_satuan' => $harga, 'subtotal' => $harga,
                        'ukuran_standar' => $custom ? null : $d['pilihan_ukuran'],
                    ]);

                    $dc = DetailCustom::create([
                        'id_detail'               => $detail->id_detail,
                        'id_kain'                 => $kain->id_kain,
                        'id_kategori'             => $d['id_kategori'],
                        'kebutuhan_kain_per_unit' => $kebutuhan,
                        'estimasi_harga'          => $harga,
                        'model'                   => mb_substr($teksModel, 0, 100),
                        'bentuk_kerah'            => $d['bentuk_kerah'],
                        'metode_ukuran'           => $custom ? 'custom' : 'standar',
                        'ukuran_tubuh'            => $d['ukuran_tubuh'],
                        'catatan_custom'          => $d['catatan_custom'],
                        'status_produksi'         => 'belum',
                        'estimasi_selesai'        => null,
                    ]);

                    foreach ($d['refs'] as $r) {
                        ReferensiGambar::create(['id_detail_custom' => $dc->id_detail_custom, 'path_gambar' => $r['path']]);
                    }

                    $pos = preg_match('/^\d{5}$/', (string) ($lokasi['kode_pos'] ?? '')) ? $lokasi['kode_pos'] : null;
                    Pengiriman::create([
                        'id_pesanan' => $pesanan->id_pesanan, 'nama_penerima' => $alamat['nama'],
                        'no_telepon_penerima' => $alamat['telepon'], 'alamat_tujuan' => $alamat['alamat'],
                        'kota_tujuan' => mb_substr($lokasi['kota'], 0, 80), 'provinsi_tujuan' => mb_substr($lokasi['provinsi'], 0, 80),
                        'kode_pos' => $pos, 'id_area_tujuan' => (string) $lokasi['id'],
                        'berat_total' => $ongkir['berat'], 'biaya_ongkir' => $ongkir['biaya'],
                        'ekspedisi' => 'J&T Express', 'layanan_ekspedisi' => mb_substr($ongkir['layanan'], 0, 50),
                        'status_pengiriman' => 'belum_dikirim',
                    ]);

                    return $pesanan;
                });
            } catch (QueryException $e) {
                if (($e->errorInfo[1] ?? null) !== 1062 || $i === 3) {
                    throw $e;
                }
            }
        }
        throw new \RuntimeException('Gagal membuat pesanan.');
    }
}