@extends('layouts.site')

@section('title', 'Savitri Shop | Kebaya dan Kain Kebaya Bali')
@section('meta_description', 'Belanja kebaya ready stock dan pesan kebaya custom di Savitri Shop, Denpasar, Bali. Tersedia pilihan kain brokat dan ukuran standar maupun ukuran sendiri.')

@push('styles')
<style>
    .hero { padding: 56px 0 40px; }
    .hero__grid { display: grid; grid-template-columns: 1.1fr .9fr; gap: 48px; align-items: center; }
    .chip {
        display: inline-block; padding: 5px 12px; border-radius: 999px;
        background: #FBDDD4; color: var(--brand);
        font-size: 10.5px; font-weight: 600; letter-spacing: .14em; text-transform: uppercase;
    }
    .hero h1 { margin: 18px 0 14px; font-family: var(--font-serif); font-size: 40px; font-weight: 500; line-height: 1.15; }
    .hero p.lead { margin: 0 0 24px; max-width: 460px; color: #4A3A36; font-size: 14.5px; }
    .hero__cta { display: flex; gap: 12px; flex-wrap: wrap; }
    .hero__stats { display: flex; gap: 40px; margin-top: 32px; padding-top: 22px; border-top: 1px solid var(--line); max-width: 460px; }
    .stat strong { display: block; font-family: var(--font-serif); font-size: 17px; font-weight: 600; }
    .stat span { font-size: 10.5px; letter-spacing: .08em; text-transform: uppercase; color: var(--muted); }

    .ph {
        display: flex; flex-direction: column; align-items: center; justify-content: center;
        background: var(--sand); color: #A08B6E; text-align: center;
        font-size: 10.5px; letter-spacing: .14em; text-transform: uppercase;
    }
    .ph i { font-size: 26px; margin-bottom: 8px; }
    .hero__visual { border-radius: 14px; overflow: hidden; aspect-ratio: 4 / 5; box-shadow: 0 12px 32px rgba(114, 43, 59, .10); }
    .hero__visual img, .hero__visual .ph { width: 100%; height: 100%; object-fit: cover; }

    .section { padding: 48px 0 0; }
    .section__head { display: flex; align-items: flex-end; justify-content: space-between; margin-bottom: 20px; }
    .eyebrow { font-size: 10.5px; letter-spacing: .16em; text-transform: uppercase; color: var(--gold); }
    .section h2 { margin: 4px 0 0; font-family: var(--font-serif); font-size: 26px; font-weight: 600; }
    .more { font-size: 12px; font-weight: 600; letter-spacing: .06em; color: var(--brand); }
    .more:hover { text-decoration: underline; }

    .cats { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
    .cat { background: #fff; border-radius: 14px; padding: 16px; box-shadow: 0 6px 20px rgba(114, 43, 59, .07); }
    .cat .ph { aspect-ratio: 16 / 9; border-radius: 10px; }
    .cat img { aspect-ratio: 16 / 9; width: 100%; object-fit: cover; border-radius: 10px; }
    .cat__row { display: flex; align-items: center; justify-content: space-between; margin-top: 14px; }
    .cat h3 { margin: 0; font-family: var(--font-serif); font-size: 20px; font-weight: 600; }
    .cat p { margin: 2px 0 0; color: var(--muted); font-size: 13px; }
    .cat__go { width: 34px; height: 34px; border-radius: 50%; background: #FBDDD4; color: var(--brand); display: flex; align-items: center; justify-content: center; }

    .grid4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; }
    .card { background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 6px 20px rgba(114, 43, 59, .07); display: flex; flex-direction: column; }
    .card__media { position: relative; aspect-ratio: 4 / 5; }
    .card__media img, .card__media .ph { width: 100%; height: 100%; object-fit: cover; }
    .badge {
        position: absolute; top: 10px; left: 10px; padding: 3px 9px; border-radius: 999px;
        background: rgba(255, 255, 255, .92); font-size: 10px; font-weight: 600; letter-spacing: .06em; text-transform: uppercase;
    }
    .card__body { padding: 14px 16px 16px; display: flex; flex-direction: column; gap: 4px; flex: 1; }
    .card h3 { margin: 0; font-family: var(--font-serif); font-size: 16px; font-weight: 600; line-height: 1.3; }
    .card__meta { color: var(--muted); font-size: 12.5px; }
    .card__foot { display: flex; align-items: center; justify-content: space-between; margin-top: auto; padding-top: 10px; }
    .price { font-family: var(--font-serif); font-size: 16px; font-weight: 600; }
    .price small { font-family: var(--font-sans); font-size: 11px; font-weight: 400; color: var(--muted); }
    .detail { font-size: 11.5px; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; color: var(--brand); }
    .detail:hover { text-decoration: underline; }

    .band { margin-top: 48px; padding: 8px 0 48px; background: #FDEEEA; }

    .features { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; background: #fff; border-radius: 14px; padding: 24px; box-shadow: 0 6px 20px rgba(114, 43, 59, .07); }
    .feature { display: flex; gap: 12px; }
    .feature i { font-size: 22px; color: var(--gold); }
    .feature h3 { margin: 0 0 4px; font-size: 12px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
    .feature p { margin: 0; color: var(--muted); font-size: 13px; }

    .cta { margin-top: 48px; padding: 44px 24px; text-align: center; border-radius: 18px; background: linear-gradient(135deg, #FDEEEA, #FBDDD4); }
    .cta h2 { margin: 8px auto 12px; max-width: 520px; font-size: 28px; }
    .cta p { margin: 0 auto 22px; max-width: 520px; color: #4A3A36; }
    .cta small { display: block; margin-top: 12px; color: var(--muted); font-size: 12px; }

    @media (max-width: 900px) {
        .hero__grid { grid-template-columns: 1fr; }
        .hero__visual { max-width: 380px; }
        .grid4 { grid-template-columns: repeat(2, 1fr); }
        .features { grid-template-columns: 1fr; }
    }
    @media (max-width: 560px) {
        .cats { grid-template-columns: 1fr; }
        .hero h1 { font-size: 32px; }
        .hero__stats { gap: 20px; }
    }
    Foto seragam
    .grid4 { align-items: stretch; }
    .card { height: 100%; }
    .card__media img, .card__media .ph {
        position: absolute; inset: 0; width: 100%; height: 100%;
        object-fit: cover; object-position: top center;
    }
    .hero__visual img { width: 100%; height: 100%; object-fit: cover; object-position: top center; }
    .cat img, .cat .ph { aspect-ratio: 16 / 9; width: 100%; object-fit: cover; 
    }
</style>
@endpush

@section('content')

{{-- HERO --}}
<section class="hero">
    <div class="container hero__grid">
        <div>
            <span class="chip">Denpasar, Bali</span>
            <h1>Elegansi Kebaya untuk Setiap Momen</h1>
            <p class="lead">Pilih kebaya ready stock atau pesan kebaya custom sesuai model, bahan kain, dan ukuran Anda. Tersedia ukuran standar maupun ukuran tubuh sendiri.</p>
            <div class="hero__cta">
                <a href="{{ url('/kebaya') }}" class="btn btn--primary">Jelajahi Koleksi <i class="bi bi-arrow-right"></i></a>
                <a href="{{ url('/custom') }}" class="btn btn--ghost">Pesan Custom</a>
            </div>
            <div class="hero__stats">
                <div class="stat"><strong>Sejak 2016</strong><span>Melayani pelanggan</span></div>
                <div class="stat"><strong>Denpasar, Bali</strong><span>Lokasi toko</span></div>
                <div class="stat"><strong>Ready Stock &amp; Custom</strong><span>Pilihan pesanan</span></div>
            </div>
        </div>

        <div class="hero__visual">
            @if (is_file(public_path('images/produk/XXLPD75/XXLPD75_1.jpg')))
                <img src="{{ asset('images/produk/XXLPD75/XXLPD75_1.jpg') }}" alt="Koleksi kebaya Savitri Shop">
            @else
                <div class="ph"><i class="bi bi-image"></i>Gambar utama (4:5)</div>
            @endif
        </div>
    </div>
</section>

{{-- KATEGORI --}}
<section class="section">
    <div class="container">
        <div class="section__head">
            <div>
                <div class="eyebrow">Kategori</div>
                <h2>Kategori Utama Savitri</h2>
            </div>
        </div>
        <div class="cats">
            <a href="{{ url('/kebaya') }}" class="cat">
                @if (is_file(public_path('images/produk/kebaya_landing_page.jpeg')))
                    <img src="{{ asset('images/produk/kebaya_landing_page.jpeg') }}" alt="Kategori kebaya">
                @else
                    <div class="ph"><i class="bi bi-image"></i>Kategori kebaya (16:9)</div>
                @endif
                <div class="cat__row">
                    <div>
                        <h3>Kebaya</h3>
                        <p>{{ $kategori->pluck('nama_kategori')->implode(' dan ') }}</p>
                    </div>
                    <span class="cat__go"><i class="bi bi-arrow-right"></i></span>
                </div>
            </a>
            <a href="{{ url('/kain-kebaya') }}" class="cat">
                @if (is_file(public_path('images/kain/kain_landing_page.jpeg')))
                    <img src="{{ asset('images/kain/kain_landing_page.jpeg') }}" alt="Kategori kain kebaya">
                @else
                    <div class="ph"><i class="bi bi-image"></i>Kategori kain (16:9)</div>
                @endif
                <div class="cat__row">
                    <div>
                        <h3>Kain Kebaya</h3>
                        <p>Premium Brokat dan Brokat motif floral</p>
                    </div>
                    <span class="cat__go"><i class="bi bi-arrow-right"></i></span>
                </div>
            </a>
        </div>
    </div>
</section>

{{-- KOLEKSI KEBAYA --}}
<section class="section">
    <div class="container">
        <div class="section__head">
            <div>
                <div class="eyebrow">Busana siap pakai</div>
                <h2>Koleksi Kebaya</h2>
            </div>
            <a href="{{ url('/kebaya') }}" class="more">Lihat Semua <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="grid4">
            @foreach ($produk as $p)
                <article class="card">
                    <div class="card__media">
                        @if (is_file(public_path('images/' . $p->foto_utama)))
                            <img src="{{ asset('images/' . $p->foto_utama) }}" alt="{{ $p->alt_foto ?? $p->nama_produk }}" loading="lazy">
                        @else
                            <div class="ph"><i class="bi bi-image"></i>Foto produk</div>
                        @endif
                        <span class="badge">{{ $p->kategori->nama_kategori }}</span>
                    </div>
                    <div class="card__body">
                        <h3>{{ $p->nama_produk }}</h3>
                        <div class="card__meta">Ukuran {{ $p->ukuran }}</div>
                        <div class="card__foot">
                            <span class="price">Rp {{ number_format($p->harga, 0, ',', '.') }}</span>
                            <a href="{{ url('/kebaya/' . $p->slug) }}" class="detail">Lihat Detail</a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>

{{-- KOLEKSI KAIN --}}
<section class="band">
    <div class="container">
        <div class="section" style="padding-top:40px">
            <div class="section__head">
                <div>
                    <div class="eyebrow">Bahan untuk kebaya custom</div>
                    <h2>Pilihan Kain Kebaya</h2>
                </div>
                <a href="{{ url('/kain-kebaya') }}" class="more">Lihat Semua <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="grid4">
                @foreach ($kain as $k)
                    @php
                        $stok = rtrim(rtrim(number_format((float) $k->stok_meter, 2, ',', '.'), '0'), ',');
                    @endphp
                    <article class="card">
                        <div class="card__media">
                            @if ($k->foto_kain && is_file(public_path('images/' . $k->foto_kain)))
                                <img src="{{ asset('images/' . $k->foto_kain) }}" alt="{{ $k->nama_kain }}" loading="lazy">
                            @else
                                <div class="ph"><i class="bi bi-layers"></i>Foto kain</div>
                            @endif
                            <span class="badge">{{ $k->jenis_kain }}</span>
                        </div>
                        <div class="card__body">
                            <h3>{{ $k->nama_kain }}</h3>
                            <div class="card__meta">Motif {{ $k->motif }} &middot; tersedia {{ $stok }} meter</div>
                            <div class="card__foot">
                                <span class="price">Rp {{ number_format($k->harga_per_meter, 0, ',', '.') }} <small>/ meter</small></span>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- KEUNGGULAN --}}
<section class="section">
    <div class="container">
        <div class="features">
            <div class="feature">
                <i class="bi bi-rulers"></i>
                <div><h3>Ukuran Fleksibel</h3><p>Pilih ukuran standar atau masukkan ukuran tubuh Anda sendiri untuk kebaya custom.</p></div>
            </div>
            <div class="feature">
                <i class="bi bi-layers"></i>
                <div><h3>Pilihan Bahan Kain</h3><p>Pilih kain brokat sesuai selera, harga per meter tertera jelas.</p></div>
            </div>
            <div class="feature">
                <i class="bi bi-calendar-check"></i>
                <div><h3>Pre-Order Custom</h3><p>Pesanan custom dikerjakan setelah diverifikasi, dan statusnya dapat dipantau.</p></div>
            </div>
        </div>
    </div>
</section>

{{-- CTA CUSTOM --}}
<section>
    <div class="container">
        <div class="cta">
            <div class="eyebrow">Layanan custom</div>
            <h2>Wujudkan Kebaya Sesuai Keinginan Anda</h2>
            <p>Tentukan model, bentuk kerah, bahan kain, dan ukuran. Anda juga dapat melampirkan gambar referensi.</p>
            <a href="{{ url('/custom#form-custom') }}" class="btn btn--primary"><i class="bi bi-scissors"></i> Pesan Custom</a>
            <small>Pesanan custom menggunakan sistem pre-order.</small>
        </div>
    </div>
</section>

@endsection