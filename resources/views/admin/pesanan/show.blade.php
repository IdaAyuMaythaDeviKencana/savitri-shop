@extends('layouts.admin')

@section('title', 'Detail Pesanan')
@section('crumb', 'Pesanan / Detail ' . $pesanan->kode_pesanan)
@section('module', 'Modul Manajemen Pesanan')

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $bln = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $tgl = fn ($d) => $d->format('d') . ' ' . $bln[(int) $d->format('n')] . ' ' . $d->format('Y');

    $custom = $pesanan->detailPesanan->contains('jenis_item', 'custom_kebaya');
    [$teksStatus, $warnaStatus] = $labelStatus[$pesanan->status_pesanan] ?? [$pesanan->status_pesanan, 'neutral'];

    $labelUkuran = [
        'lingkar_dada' => 'Lingkar dada', 'lingkar_pinggang' => 'Lingkar pinggang',
        'lingkar_pinggul' => 'Lingkar pinggul', 'lebar_bahu' => 'Lebar bahu',
        'panjang_kebaya' => 'Panjang kebaya', 'panjang_lengan' => 'Panjang lengan',
        'lingkar_lengan_atas' => 'Lingkar lengan atas', 'lingkar_pergelangan' => 'Lingkar pergelangan',
    ];
    $labelKerah = [
        'v_neck' => 'V-Neck', 'square_neck' => 'Square Neck', 'sweetheart' => 'Sweetheart',
        'sabrina' => 'Sabrina', 'shanghai' => 'Shanghai', 'round_neck' => 'Round Neck',
    ];
    $labelProduksi = ['belum' => ['Belum dimulai', 'neutral'], 'diproses' => ['Diproses', 'info'], 'selesai' => ['Selesai', 'ok']];
    $labelBayar = ['success' => ['Berhasil', 'ok'], 'pending' => ['Menunggu', 'warn'], 'failed' => ['Gagal', 'bad'], 'expired' => ['Kedaluwarsa', 'neutral']];
    $ongkir = $pesanan->pengiriman ? (float) $pesanan->pengiriman->biaya_ongkir : null;
@endphp

<div class="detail-top">
    <div>
        <h1>Detail Pesanan</h1>
        <span class="badge badge--lg {{ $custom ? 'badge--dark' : 'badge--outline' }}">{{ $custom ? 'Custom' : 'Ready Stock' }}</span>
        <span class="badge badge--lg badge--{{ $warnaStatus }}">{{ $teksStatus }}</span>
        <div class="detail-meta">
            Kode: <strong>{{ $pesanan->kode_pesanan }}</strong> &middot;
            Tanggal: <strong>{{ $tgl($pesanan->tanggal_pesan) }}, {{ $pesanan->tanggal_pesan->format('H:i') }}</strong>
        </div>
    </div>
    <a href="{{ route('admin.pesanan.index') }}" class="btn btn--ghost"><i class="bi bi-arrow-left"></i> Kembali ke Daftar Pesanan</a>
</div>

<div class="grid-2" style="margin-bottom:22px">
    <section class="panel" style="margin-bottom:0">
        <div class="panel__head"><h2>Informasi Pelanggan</h2><small>ID #{{ $pesanan->id_user }}</small></div>
        <div class="panel__body">
            <div class="kv"><span>Nama lengkap</span><b>{{ $pesanan->user->nama ?? '-' }}</b></div>
            <div class="kv"><span>Nomor telepon</span><b>{{ $pesanan->user->no_telepon ?? '-' }}</b></div>
            <div class="kv"><span>Email</span><b>{{ $pesanan->user->email ?? '-' }}</b></div>
        </div>
    </section>

    <section class="panel" style="margin-bottom:0">
        <div class="panel__head"><h2>Alamat Pengiriman</h2></div>
        <div class="panel__body">
            @if ($pesanan->pengiriman)
                @php $g = $pesanan->pengiriman; @endphp
                <div class="kv"><span>Penerima</span><b>{{ $g->nama_penerima }}</b></div>
                <div class="kv"><span>Telepon</span><b>{{ $g->no_telepon_penerima }}</b></div>
                <div class="kv"><span>Alamat</span><b>{{ $g->alamat_tujuan }}, {{ $g->kota_tujuan }}, {{ $g->provinsi_tujuan }}</b></div>
                <div class="kv"><span>Kurir</span><b>{{ $g->ekspedisi ?? '-' }} {{ $g->layanan_ekspedisi }}</b></div>
                <div class="kv"><span>Nomor resi</span><b>{{ $g->nomor_resi ?? 'Belum diterbitkan' }}</b></div>
            @else
                <div class="kv"><span>Alamat profil</span><b>{{ $pesanan->user->alamat ?: 'Belum diisi pelanggan' }}</b></div>
                <p class="muted" style="margin:10px 0 0;font-size:12px">Data pengiriman belum dibuat untuk pesanan ini.</p>
            @endif
        </div>
    </section>
</div>

<section class="panel">
    <div class="panel__head"><h2>Detail Produk &amp; Spesifikasi</h2><small>{{ $pesanan->detailPesanan->count() }} item</small></div>
    <div class="panel__body">
        @foreach ($pesanan->detailPesanan as $d)
            <div class="item">
                <div class="item__row">
                    <div>
                        <h3>{{ $d->nama_produk }}</h3>
                        <span class="badge {{ $d->jenis_item === 'custom_kebaya' ? 'badge--dark' : 'badge--outline' }}">
                            {{ $d->jenis_item === 'custom_kebaya' ? 'Custom' : 'Ready Stock' }}
                        </span>
                        @if ($d->ukuran_standar) <span class="muted" style="font-size:12px">Ukuran {{ $d->ukuran_standar }}</span> @endif
                    </div>
                    <div class="item__nums">
                        <div><small>Jumlah</small>{{ $d->jumlah }} pcs</div>
                        <div><small>Harga satuan</small>{{ $rp($d->harga_satuan) }}</div>
                        <div><small>Subtotal</small><strong>{{ $rp($d->subtotal) }}</strong></div>
                    </div>
                </div>

                @if ($d->jenis_item === 'custom_kebaya')
                    @php
                        $c = $d->detailCustom;
                        $ukuran = $c && is_array($c->ukuran_tubuh) ? $c->ukuran_tubuh : [];
                    @endphp
                    @if (! $c)
                        <div class="alert-warn" style="margin:14px 0 0">Item custom ini belum memiliki spesifikasi.</div>
                    @else
                        <div class="sub-title">Spesifikasi Custom</div>
                        <div class="kv"><span>Model</span><b>{{ $c->model }}</b></div>
                        <div class="kv"><span>Kategori</span><b>{{ $c->kategori->nama_kategori ?? '-' }}</b></div>
                        <div class="kv"><span>Bentuk kerah</span><b>{{ $labelKerah[$c->bentuk_kerah] ?? '-' }}</b></div>
                        <div class="kv"><span>Bahan kain</span><b>{{ $c->bahanKain->nama_kain ?? '-' }} ({{ $c->bahanKain->kode_kain ?? '-' }})</b></div>
                        <div class="kv"><span>Kebutuhan kain</span><b>{{ rtrim(rtrim(number_format((float) $c->kebutuhan_kain_per_unit, 2, ',', '.'), '0'), ',') }} meter</b></div>
                        <div class="kv"><span>Estimasi harga</span><b>{{ $rp($c->estimasi_harga) }}</b></div>
                        <div class="kv"><span>Metode ukuran</span><b>{{ $c->metode_ukuran === 'standar' ? 'Ukuran standar' . (isset($ukuran['ukuran']) && is_scalar($ukuran['ukuran']) ? ' (' . $ukuran['ukuran'] . ')' : '') : 'Ukuran sendiri' }}</b></div>
                        @php [$tp, $wp] = $labelProduksi[$c->status_produksi] ?? [$c->status_produksi, 'neutral']; @endphp
                        <div class="kv"><span>Status produksi</span><b><span class="badge badge--{{ $wp }}">{{ $tp }}</span></b></div>
                        <div class="kv"><span>Estimasi selesai</span><b>{{ $c->estimasi_selesai ? $tgl($c->estimasi_selesai) : '-' }}</b></div>

                        <div class="sub-title">Ukuran Tubuh (cm)</div>
                        <div class="specs">
                            @foreach ($labelUkuran as $kunci => $label)
                                @if (isset($ukuran[$kunci]) && is_scalar($ukuran[$kunci]))
                                    <div class="spec"><small>{{ $label }}</small><strong>{{ $ukuran[$kunci] }}</strong> cm</div>
                                @endif
                            @endforeach
                        </div>

                        @if ($c->catatan_custom)
                            <div class="note">{{ $c->catatan_custom }}</div>
                        @endif

                        <div class="sub-title">Gambar Referensi</div>
                        @if ($c->referensiGambar->isEmpty())
                            <p class="muted" style="margin:0;font-size:13px">Pelanggan tidak melampirkan gambar referensi.</p>
                        @else
                            <p style="margin:0;font-size:13px">{{ $c->referensiGambar->count() }} gambar: {{ $c->referensiGambar->map(fn ($g) => basename($g->path_gambar))->implode(', ') }}</p>
                        @endif
                    @endif
                @endif
            </div>
        @endforeach
    </div>
</section>

<section class="panel">
    <div class="panel__head"><h2>Informasi Pembayaran</h2></div>
    <div class="panel__body grid-2">
        <div>
            @forelse ($pesanan->pembayaran as $b)
                @php [$tb, $wb] = $labelBayar[$b->status_transaksi] ?? [$b->status_transaksi, 'neutral']; @endphp
                <div class="kv"><span>Metode</span><b>{{ $b->metode_pembayaran ?? '-' }}</b></div>
                <div class="kv"><span>Status</span><b><span class="badge badge--{{ $wb }}">{{ $tb }}</span></b></div>
                <div class="kv"><span>ID transaksi</span><b>{{ $b->order_id_gateway }}</b></div>
                <div class="kv"><span>Jumlah dibayar</span><b>{{ $rp($b->jumlah_bayar) }}</b></div>
                <div class="kv"><span>Waktu bayar</span><b>{{ $b->waktu_bayar ? $tgl($b->waktu_bayar) : '-' }}</b></div>
            @empty
                <p class="muted" style="margin:0">Belum ada data pembayaran.</p>
            @endforelse
        </div>
        <div>
            <div class="kv"><span>Subtotal produk</span><b>{{ $rp($pesanan->subtotal) }}</b></div>
            <div class="kv"><span>Ongkos kirim</span><b>{{ $ongkir === null ? 'Belum ada data' : $rp($ongkir) }}</b></div>
            <div class="kv"><span><strong>Total pembayaran</strong></span><b style="font-size:17px">{{ $rp($pesanan->total_bayar) }}</b></div>
            <div class="kv"><span>Status pembayaran</span><b>{{ $pesanan->status_pembayaran === 'lunas' ? 'Lunas' : 'Belum dibayar' }}</b></div>
        </div>
    </div>
</section>

<section class="panel">
    <div class="panel__head"><h2>Verifikasi Pesanan</h2></div>
    <div class="panel__body">
        @if ($pesanan->status_verifikasi === 'menunggu' && $pesanan->status_pesanan === 'menunggu_verifikasi')
            <div class="alert-warn">Periksa pesanan{{ $custom ? ', termasuk kelayakan spesifikasi custom,' : '' }} sebelum diproses.</div>
            <div class="verify">
                <form method="POST" action="{{ route('admin.pesanan.setujui', $pesanan) }}" data-once>
                    @csrf
                    @if ($custom)
                        @php $itemC = $pesanan->detailPesanan->firstWhere('jenis_item', 'custom_kebaya'); @endphp
                        <div class="field" style="margin-bottom:10px">
                            <label for="harga_final">Harga final kebaya custom (Rp)</label>
                            <input type="number" id="harga_final" name="harga_final" min="50000" max="5000000" step="1000" required
                                   value="{{ old('harga_final', (int) ($itemC->harga_satuan ?? 0)) }}" class="input @error('harga_final') is-invalid @enderror">
                            <div class="hint">Estimasi sistem: {{ $rp($itemC->detailCustom->estimasi_harga ?? 0) }}. Pelanggan harus menyetujui harga ini sebelum membayar.</div>
                            @error('harga_final') <div class="err">{{ $message }}</div> @enderror
                        </div>
                    @endif
                    <button type="submit" class="btn btn--primary btn--block"><i class="bi bi-check-lg"></i> Setujui Pesanan</button>
                </form>
                <form method="POST" action="{{ route('admin.pesanan.tolak', $pesanan) }}" data-once>
                    @csrf
                    <textarea name="catatan_verifikasi" class="textarea @error('catatan_verifikasi') is-invalid @enderror"
                              style="min-height:70px;margin-bottom:8px" maxlength="500" placeholder="Alasan penolakan (wajib)" required>{{ old('catatan_verifikasi') }}</textarea>
                    @error('catatan_verifikasi') <div class="err" style="margin:-4px 0 8px;font-size:12px;color:var(--danger)">{{ $message }}</div> @enderror
                    <button type="submit" class="btn btn--danger btn--block"><i class="bi bi-x-lg"></i> Tolak Pesanan</button>
                </form>
            </div>
        @else
            <div class="kv"><span>Status verifikasi</span><b>{{ ['menunggu' => 'Menunggu', 'terverifikasi' => 'Terverifikasi', 'ditolak' => 'Ditolak'][$pesanan->status_verifikasi] ?? $pesanan->status_verifikasi }}</b></div>
            <div class="kv"><span>Ditangani oleh</span><b>{{ $pesanan->admin->nama ?? 'Tidak tercatat' }}</b></div>
            @if ($pesanan->catatan_verifikasi)
                <div class="kv"><span>Catatan</span><b>{{ $pesanan->catatan_verifikasi }}</b></div>
            @endif
            @if ($pesanan->status_verifikasi === 'terverifikasi' && $pesanan->status_pembayaran === 'belum_dibayar' && ! in_array($pesanan->status_pesanan, ['ditolak', 'dibatalkan']))
                <form method="POST"
                      action="{{ route('admin.pesanan.lunas', $pesanan) }}"
                      data-once
                      style="margin-top:14px;display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap">
                    @csrf

                    <div class="field" style="min-width:210px">
                        <label for="metode">Metode pembayaran diterima</label>
                        <select id="metode" name="metode" class="select" required>
                            @foreach (['Transfer Bank', 'E-Wallet', 'Tunai'] as $m)
                                <option value="{{ $m }}">{{ $m }}</option>
                            @endforeach
                        </select>
                    </div>

                    <button type="submit" class="btn btn--primary">
                        Tandai Lunas
                    </button>
                </form>

                <p class="muted" style="font-size:12px;margin:8px 0 0">
                    Stok produk dikurangi saat ditandai lunas.
                </p>
            @endif
        @endif
    </div>
</section>

<script>
    // Cegah kirim ganda pada tombol setujui/tolak
    document.querySelectorAll('form[data-once]').forEach(function (f) {
        f.addEventListener('submit', function () {
            f.querySelectorAll('button[type="submit"]').forEach(function (b) { b.disabled = true; });
        });
    });
</script>
@endsection