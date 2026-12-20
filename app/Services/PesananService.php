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
    public function konfirmasiLunas(Pesanan $pesanan, string $metode, int $idAdmin): string
    {
        return DB::transaction(function () use ($pesanan, $metode, $idAdmin) {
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

            $bayar = Pembayaran::where('id_pesanan', $p->id_pesanan)->orderByDesc('id_pembayaran')->first();
            $nilai = [
                'metode_pembayaran' => $metode, 'jumlah_bayar' => $p->total_bayar,
                'status_transaksi' => 'success', 'waktu_bayar' => now(),
            ];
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
}