@extends('layouts.site')
@section('title', 'Keranjang Belanja | Savitri Shop')
@push('styles') <link href="{{ asset('css/keranjang.css') }}" rel="stylesheet"> @endpush
@push('head') <meta name="robots" content="noindex, nofollow"> @endpush

@section('content')
<div class="container kt-head"><h1>Keranjang Belanja</h1></div>
<div class="container">
@if ($items->isEmpty())
    <div class="kr-box kr-empty">Keranjang Anda kosong.<br><br><a href="{{ route('katalog.kebaya') }}" class="btn btn--primary btn--sm">Lihat Katalog Kebaya</a></div>
@else
    <div class="kr-wrap">
        <div class="kr-box">
            @foreach ($items as $p)
                <div class="kr-item">
                    <div class="kr-thumb">
                        @if (is_file(public_path('images/' . $p->foto_utama)))
                            <img src="{{ asset('images/' . $p->foto_utama) }}" alt="{{ $p->alt_foto ?? $p->nama_produk }}">
                        @endif
                    </div>
                    <div class="kr-info">
                        <h3><a href="{{ route('katalog.detail', $p->slug) }}">{{ $p->nama_produk }}</a></h3>
                        <small>Ukuran {{ $p->ukuran }} &middot; 1 unit</small>
                        @if ($p->stok <= 0) <div class="kr-sold">Sudah terjual, hapus dari keranjang</div> @endif
                    </div>
                    <div class="kr-price">Rp {{ number_format($p->harga, 0, ',', '.') }}</div>
                    <form method="POST" action="{{ route('keranjang.hapus', $p) }}">@csrf
                        <button class="kr-del" aria-label="Hapus"><i class="bi bi-trash"></i></button>
                    </form>
                </div>
            @endforeach
            <a href="{{ route('katalog.kebaya') }}" class="more" style="display:inline-block;margin-top:14px">&larr; Lanjut belanja</a>
        </div>

        <aside class="kr-box">
            <h2>Ringkasan</h2>
            <div class="kr-row"><span>Subtotal</span><span>Rp {{ number_format($subtotal, 0, ',', '.') }}</span></div>
            <div class="kr-row"><span>Ongkos kirim</span><span class="muted">Ditentukan admin</span></div>
            <div class="kr-row kr-total"><span>Total</span><b>Rp {{ number_format($subtotal, 0, ',', '.') }}</b></div>
            <p class="kr-note">Stok tidak dikurangi saat di keranjang. Produk menjadi milik pelanggan yang pembayarannya lebih dulu berhasil.</p>
            @if ($adaHabis)
                <button class="btn btn--primary" style="width:100%" disabled>Hapus produk yang habis dulu</button>
            @else
                <a href="{{ route('checkout.index') }}" class="btn btn--primary" style="width:100%">Lanjut ke Checkout</a>
            @endif
        </aside>
    </div>
@endif
</div>
@endsection