@php $habis = $p->stok <= 0; @endphp
<article class="kt-card {{ $habis ? 'is-sold' : '' }}">
    <a href="{{ route('katalog.detail', $p->slug) }}" class="kt-media" tabindex="-1" aria-hidden="true">
        @if (is_file(public_path('images/' . $p->foto_utama)))
            <img src="{{ asset('images/' . $p->foto_utama) }}" alt="{{ $p->alt_foto ?? $p->nama_produk }}" loading="lazy">
        @else
            <div class="kt-ph"><i class="bi bi-image"></i>Foto produk</div>
        @endif
        <span class="kt-tag">Ukuran {{ $p->ukuran }}</span>
        @if ($habis) <span class="kt-tag kt-tag--sold">Habis</span> @endif
    </a>
    <div class="kt-body">
        <span class="kt-kat">{{ $p->kategori->nama_kategori ?? 'Kebaya' }}</span>
        <h2><a href="{{ route('katalog.detail', $p->slug) }}">{{ $p->nama_produk }}</a></h2>
        <div class="kt-foot">
            <span class="kt-price">Rp {{ number_format($p->harga, 0, ',', '.') }}</span>
            <a href="{{ route('katalog.detail', $p->slug) }}" class="kt-btn">Lihat Detail</a>
        </div>
    </div>
</article>