@php
    $habis = (float) $k->stok_meter <= 0;
    $stok = rtrim(rtrim(number_format((float) $k->stok_meter, 2, ',', '.'), '0'), ',');
@endphp
<article class="kt-card {{ $habis ? 'is-sold' : '' }}">
    <div class="kt-media">
        @if ($k->foto_kain && is_file(public_path('images/' . $k->foto_kain)))
            <img src="{{ asset('images/' . $k->foto_kain) }}" alt="{{ $k->nama_kain }}" loading="lazy">
        @else
            <div class="kt-ph"><i class="bi bi-layers"></i>Foto kain</div>
        @endif
        <span class="kt-tag">{{ $k->jenis_kain }}</span>
        @if ($habis) <span class="kt-tag kt-tag--sold">Habis</span> @endif
    </div>
    <div class="kt-body">
        <span class="kt-kat">Bahan custom</span>
        <h2>{{ $k->nama_kain }}</h2>
        <div class="kt-meta">Motif {{ $k->motif ?? '-' }} &middot; tersedia {{ $stok }} meter</div>
                <div class="kt-foot kt-foot--kain">
            <span class="kt-price">Rp {{ number_format($k->harga_per_meter, 0, ',', '.') }} <small>/ meter</small></span>
            @if ($habis)
                <span class="kt-btn kt-btn--off">Habis</span>
            @else
                <a href="{{ route('custom.create', ['kain' => $k->id_kain]) }}" class="kt-btn">Pesan Custom</a>
            @endif
        </div>
    </div>
</article>