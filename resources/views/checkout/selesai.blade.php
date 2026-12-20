@extends('layouts.site')
@section('title', 'Pesanan Dibuat | Savitri Shop')
@push('styles') <link href="{{ asset('css/keranjang.css') }}" rel="stylesheet"> @endpush
@push('head') <meta name="robots" content="noindex, nofollow"> @endpush

@section('content')
<div class="container" style="padding-top:30px">
    <div class="kr-box" style="max-width:560px;margin:0 auto">
        <h2>Pesanan berhasil dibuat</h2>
        <div class="kr-row"><span>Kode pesanan</span><strong>{{ $pesanan->kode_pesanan }}</strong></div>
        @foreach ($pesanan->detailPesanan as $d)
            <div class="kr-row"><span>{{ $d->nama_produk }}</span><span>Rp {{ number_format($d->subtotal, 0, ',', '.') }}</span></div>
        @endforeach
                <div class="kr-row"><span>Subtotal</span><span>Rp {{ number_format($pesanan->subtotal, 0, ',', '.') }}</span></div>
        <div class="kr-row"><span>Ongkos kirim (J&amp;T {{ $pesanan->pengiriman->layanan_ekspedisi ?? '' }})</span><span>Rp {{ number_format($pesanan->pengiriman->biaya_ongkir ?? 0, 0, ',', '.') }}</span></div>
        <div class="kr-row kr-total"><span>Total</span><b>Rp {{ number_format($pesanan->total_bayar, 0, ',', '.') }}</b></div>
        <p class="kr-note">Pesanan menunggu verifikasi admin. Ongkir akan ditambahkan, lalu Anda dapat melanjutkan pembayaran. Simpan kode pesanan ini.</p>
                <a href="{{ route('pesanan.show', $pesanan->kode_pesanan) }}" class="btn btn--primary btn--sm">Lihat Pesanan</a>
        <a href="{{ route('katalog.kebaya') }}" class="btn btn--ghost btn--sm">Kembali ke Katalog</a>
    </div>
</div>
@endsection