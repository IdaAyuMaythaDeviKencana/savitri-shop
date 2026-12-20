@extends('layouts.site')

@php
    $habis = $produk->stok <= 0;
    $judul = $produk->meta_title ?: $produk->nama_produk . ' | Savitri Shop';
    $deskripsiMeta = $produk->meta_description ?: \Illuminate\Support\Str::limit($produk->deskripsi, 155, '');
    $adaFoto = is_file(public_path('images/' . $produk->foto_utama));
    $urlFoto = $adaFoto ? asset('images/' . $produk->foto_utama) : null;
    $urlProduk = route('katalog.detail', $produk->slug);

    $skema = [
        '@context' => 'https://schema.org',
        '@type'    => 'Product',
        'name'     => $produk->nama_produk,
        'sku'      => $produk->kode_produk,
        'description' => \Illuminate\Support\Str::limit($produk->deskripsi, 300, ''),
        'brand'    => ['@type' => 'Brand', 'name' => 'Savitri Shop'],
        'offers'   => [
            '@type'         => 'Offer',
            'url'           => $urlProduk,
            'priceCurrency' => 'IDR',
            'price'         => (string) (int) $produk->harga,
            'availability'  => $habis ? 'https://schema.org/OutOfStock' : 'https://schema.org/InStock',
        ],
    ];
    if ($urlFoto) { $skema['image'] = [$urlFoto]; }

    $remah = [
        '@context' => 'https://schema.org',
        '@type'    => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Kebaya', 'item' => route('katalog.kebaya')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $produk->nama_produk, 'item' => $urlProduk],
        ],
    ];
@endphp

@section('title', $judul)
@section('meta_description', $deskripsiMeta)

@push('styles')
    <link href="{{ asset('css/katalog.css') }}" rel="stylesheet">
@endpush
@push('head')
    <link rel="canonical" href="{{ $urlProduk }}">
    <meta property="og:type" content="product">
    <meta property="og:title" content="{{ $judul }}">
    <meta property="og:description" content="{{ $deskripsiMeta }}">
    <meta property="og:url" content="{{ $urlProduk }}">
    @if ($urlFoto) <meta property="og:image" content="{{ $urlFoto }}"> @endif
    <script type="application/ld+json">@json($skema, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE)</script>
    <script type="application/ld+json">@json($remah, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE)</script>
@endpush

@section('content')
<div class="container kt-head" style="padding-bottom:8px">
    <div class="kt-crumb">
        <a href="{{ url('/') }}">Beranda</a> /
        <a href="{{ route('katalog.kebaya') }}">Kebaya</a> /
        {{ $produk->nama_produk }}
    </div>
</div>

<div class="container">
    <div class="dt">
        <div class="dt-media">
            @if ($adaFoto)
                <img src="{{ $urlFoto }}" alt="{{ $produk->alt_foto ?? $produk->nama_produk }}">
            @else
                <div class="kt-ph"><i class="bi bi-image"></i>Foto produk</div>
            @endif
        </div>

        <div class="dt-info">
            <div class="dt-top">
                <span class="kt-kat">{{ $produk->kategori->nama_kategori ?? 'Kebaya' }}</span>
                <span>Kode: {{ $produk->kode_produk }}</span>
            </div>
            <h1>{{ $produk->nama_produk }}</h1>
            <div class="dt-price">Rp {{ number_format($produk->harga, 0, ',', '.') }}</div>

            <p class="dt-desc">{{ $produk->deskripsi }}</p>

            <div class="dt-spec">
                <div><small>Kategori</small><b>{{ $produk->kategori->nama_kategori ?? '-' }}</b></div>
                <div><small>Status stok</small>
                    <b class="{{ $habis ? 'dt-bad' : 'dt-ok' }}">{{ $habis ? 'Stok habis' : 'Tersedia (ready stock)' }}</b>
                </div>
            </div>

            <div style="margin-bottom:6px;font-weight:600">Ukuran</div>
            <span class="dt-size">{{ $produk->ukuran }}</span>
            <p class="dt-note">Setiap model tersedia dalam satu ukuran dan satu unit. Butuh ukuran lain? Pesan kebaya custom.</p>

                        <div class="dt-actions">
                @if ($habis)
                    <button type="button" class="btn btn--ghost" disabled>Stok Habis</button>
                @elseif (auth()->check() && ! auth()->user()->isAdmin())
                    <form method="POST" action="{{ route('keranjang.tambah', $produk) }}" class="dt-pair">
                        @csrf
                        <button type="submit" name="aksi" value="keranjang" class="btn btn--ghost"><i class="bi bi-cart"></i> Keranjang</button>
                        <button type="submit" name="aksi" value="checkout" class="btn btn--primary">Checkout</button>
                    </form>
                @elseif (! auth()->check())
                    <a href="{{ route('login') }}" class="btn btn--primary">Masuk untuk membeli</a>
                @endif
            </div>
            <p class="dt-hint"><a href="{{ url('/custom') }}" style="text-decoration:underline">Butuh ukuran lain? Pesan kebaya custom</a></p>
        </div>
    </div>

    @if ($serupa->isNotEmpty())
        <section class="kt-section">
            <h2>Kebaya Serupa</h2>
            <div class="kt-grid">
                @foreach ($serupa as $p)
                    @include('partials.kartu-produk', ['p' => $p])
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection