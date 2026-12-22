@extends('layouts.site')
@section('title', 'Detail Pesanan ' . $p->kode_pesanan . ' | Savitri Shop')
@push('head') <meta name="robots" content="noindex, nofollow"> @endpush

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $bln = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $tgl = fn ($d) => $d->format('d') . ' ' . $bln[(int) $d->format('n')] . ' ' . $d->format('Y');
    [$teks, $warna] = $labelStatus[$p->status_pesanan] ?? [$p->status_pesanan, 'neutral'];
    $g = $p->pengiriman;
    $bayar = $p->pembayaran->sortByDesc('id_pembayaran')->first();
    $lblBayar = ['success' => 'Berhasil', 'pending' => 'Menunggu', 'failed' => 'Gagal', 'expired' => 'Kedaluwarsa'];
    $lblKirim = ['belum_dikirim' => 'Belum dikirim', 'dikirim' => 'Dikirim', 'dalam_perjalanan' => 'Dalam perjalanan', 'diterima' => 'Diterima', 'gagal' => 'Gagal'];
    $lblKerah = ['v_neck' => 'V-Neck', 'square_neck' => 'Square Neck', 'sweetheart' => 'Sweetheart', 'sabrina' => 'Sabrina', 'shanghai' => 'Shanghai', 'round_neck' => 'Round Neck'];
    $lblUkuran = ['lingkar_dada' => 'Dada', 'lingkar_pinggang' => 'Pinggang', 'lingkar_pinggul' => 'Pinggul', 'lebar_bahu' => 'Bahu', 'panjang_kebaya' => 'Panjang', 'panjang_lengan' => 'Lengan', 'lingkar_lengan_atas' => 'Lengan atas', 'lingkar_pergelangan' => 'Pergelangan'];
    $wa = config('services.toko.whatsapp');
@endphp

<div class="container ps-wrap" style="padding-top:18px">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px">
        <a href="{{ route('pesanan.index') }}" class="more"><i class="bi bi-arrow-left"></i> Kembali</a>
        <span class="ps-pill ps-pill--{{ $warna }}">{{ $teks }}</span>
    </div>
    <div class="ps-title"><h1>Detail Pesanan</h1><span class="ps-code">{{ $p->kode_pesanan }} &middot; {{ $tgl($p->tanggal_pesan) }}</span></div>

    @if ($p->status_pesanan === 'menunggu_verifikasi')
        <div class="ps-alert ps-alert--warn">
            Pesanan Anda sedang diverifikasi admin.
            @if ($p->detailPesanan->contains('jenis_item', 'custom_kebaya'))
                Harga kebaya custom yang tampil masih estimasi. Harga final ditetapkan admin dan harus Anda setujui sebelum pembayaran.
            @else
                Pembayaran dapat dilakukan setelah pesanan diverifikasi.
            @endif
        </div>
    @elseif ($p->status_pesanan === 'ditolak')
        <div class="ps-alert ps-alert--bad">
            Pesanan ditolak. Alasan: {{ $p->catatan_verifikasi ?: '-' }}
        </div>
    @elseif ($p->status_pesanan === 'dibatalkan')
        <div class="ps-alert ps-alert--bad">
            Pesanan ini dibatalkan.
        </div>
    @endif

    <article class="ps-card">
        <section class="ps-sec">
            <h2>Produk</h2>
            @foreach ($p->detailPesanan as $d)
                @php $c = $d->detailCustom; $uk = $c && is_array($c->ukuran_tubuh) ? $c->ukuran_tubuh : []; @endphp
                <div class="ps-item">
                    <div class="ps-line">
                        <span style="color:var(--ink);font-weight:600">{{ $d->nama_produk }}</span>
                        <b>{{ $rp($d->subtotal) }}</b>
                    </div>
                    <small class="muted">
                        {{ $d->jumlah }} pcs &times; {{ $rp($d->harga_satuan) }}
                        @if ($d->ukuran_standar) &middot; ukuran {{ $d->ukuran_standar }} @endif
                    </small>

                    @if ($c)
                        <div style="margin-top:10px;font-size:13px">
                            {{ $c->model }} &middot; kerah {{ $lblKerah[$c->bentuk_kerah] ?? '-' }} &middot; kain {{ $c->bahanKain->nama_kain ?? '-' }}
                            <br>Produksi: <strong>{{ ['belum' => 'Belum dimulai', 'diproses' => 'Diproses', 'selesai' => 'Selesai'][$c->status_produksi] ?? $c->status_produksi }}</strong>
                            @if ($c->estimasi_selesai) &middot; estimasi selesai {{ $tgl($c->estimasi_selesai) }} @endif
                        </div>
                        <div class="ps-ukuran">
                            @foreach ($lblUkuran as $kunci => $label)
                                @if (isset($uk[$kunci]) && is_scalar($uk[$kunci]))
                                    <div>{{ $label }}<strong>{{ $uk[$kunci] }} cm</strong></div>
                                @endif
                            @endforeach
                        </div>
                        @if ($c->catatan_custom) <div class="ps-more">Catatan: {{ $c->catatan_custom }}</div> @endif
                        @if ($c->referensiGambar->isNotEmpty()) <div class="ps-more">{{ $c->referensiGambar->count() }} gambar referensi terlampir</div> @endif
                    @endif
                </div>
            @endforeach
        </section>

        <section class="ps-sec">
            <h2>Pengiriman</h2>
            @if ($g)
                <div class="ps-line"><span>Penerima</span><b>{{ $g->nama_penerima }} ({{ $g->no_telepon_penerima }})</b></div>
                <div class="ps-line"><span>Alamat</span><b>{{ $g->alamat_tujuan }}, {{ $g->kota_tujuan }}, {{ $g->provinsi_tujuan }} {{ $g->kode_pos }}</b></div>
                <div class="ps-line"><span>Kurir</span><b>{{ $g->ekspedisi }} {{ $g->layanan_ekspedisi }}</b></div>
                <div class="ps-line"><span>Status</span><b>{{ $lblKirim[$g->status_pengiriman] ?? $g->status_pengiriman }}</b></div>
                <div class="ps-line"><span>Nomor resi</span><b>{{ $g->nomor_resi ?: 'Belum tersedia' }}</b></div>
            @else
                <p class="muted" style="margin:0">Data pengiriman tidak tersedia untuk pesanan ini.</p>
            @endif
        </section>

        <section class="ps-sec" id="pembayaran">
            <h2>Pembayaran</h2>
            <div class="ps-line"><span>Subtotal produk</span><b>{{ $rp($p->subtotal) }}</b></div>
            <div class="ps-line"><span>Ongkos kirim</span><b>{{ $g ? $rp($g->biaya_ongkir) : '-' }}</b></div>
            <div class="ps-line ps-sum"><span><strong>Total tagihan</strong></span><b>{{ $rp($p->total_bayar) }}</b></div>
            <div class="ps-line"><span>Status pembayaran</span>
                <b>{{ $p->status_pembayaran === 'lunas' ? 'Lunas' : 'Belum dibayar' }}@if ($bayar && $bayar->metode_pembayaran) &middot; {{ $bayar->metode_pembayaran }}@endif</b></div>
            @if ($bayar && $bayar->status_transaksi !== 'success')
                <div class="ps-line"><span>Transaksi terakhir</span><b>{{ $lblBayar[$bayar->status_transaksi] ?? $bayar->status_transaksi }}</b></div>
            @endif

            @if ($p->status_pesanan === 'menunggu_pembayaran')
                <div class="ps-alert ps-alert--ok" style="margin-top:14px">
                    Pesanan sudah diverifikasi. Silakan lakukan pembayaran sebesar
                    <strong>{{ $rp($p->total_bayar) }}</strong>.
                </div>

                <a href="{{ route('pembayaran.show', $p->kode_pesanan) }}"
                class="btn btn--primary"
                style="width:100%">
                    <i class="bi bi-lock"></i> Bayar Sekarang
                </a>
            @endif
        </section>
    </article>

    @if ($wa)
        <p style="text-align:center"><a href="https://wa.me/{{ preg_replace('/\D/', '', $wa) }}?text={{ rawurlencode('Halo Savitri Shop, saya ingin bertanya tentang pesanan ' . $p->kode_pesanan . '.') }}" target="_blank" rel="noopener" class="btn btn--ghost btn--sm"><i class="bi bi-whatsapp"></i> Bantuan WhatsApp</a></p>
    @endif
</div>
@endsection