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
            <label class="kr-all"><input type="checkbox" id="pilih-semua"> Pilih semua ({{ $items->where('stok', '>', 0)->count() }} tersedia)</label>
            @foreach ($items as $p)
                @php $habis = $p->stok <= 0; @endphp
                <div class="kr-item">
                    <input type="checkbox" class="kr-chk" name="pilih[]" value="{{ $p->id_produk }}" form="f-pilih"
                           data-harga="{{ (int) $p->harga }}" aria-label="Pilih {{ $p->nama_produk }}"
                           @checked(! $habis) @disabled($habis)>
                    <div class="kr-thumb">
                        @if (is_file(public_path('images/' . $p->foto_utama)))
                            <img src="{{ asset('images/' . $p->foto_utama) }}" alt="{{ $p->alt_foto ?? $p->nama_produk }}">
                        @endif
                    </div>
                    <div class="kr-info">
                        <h3><a href="{{ route('katalog.detail', $p->slug) }}">{{ $p->nama_produk }}</a></h3>
                        <small>Ukuran {{ $p->ukuran }} &middot; 1 unit</small>
                        @if ($habis) <div class="kr-sold">Sudah terjual, tidak dapat di-checkout</div> @endif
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
            <div class="kr-row"><span>Produk dipilih</span><span id="v-n">0</span></div>
            <div class="kr-row"><span>Subtotal</span><span id="v-sub">Rp 0</span></div>
            <div class="kr-row"><span>Ongkos kirim</span><span class="muted">Dihitung di checkout</span></div>
            @error('pilih') <div class="kr-sold" style="margin:8px 0">{{ $message }}</div> @enderror
            <p class="kr-note">Produk yang tidak dicentang tetap tersimpan di keranjang. Stok baru berkurang setelah pembayaran lunas.</p>
            <form method="POST" action="{{ route('keranjang.pilih') }}" id="f-pilih">
                @csrf
                <button type="submit" class="btn btn--primary" style="width:100%" id="btn-pilih" disabled>Lanjut ke Checkout</button>
            </form>
        </aside>
    </div>
@endif
</div>

<script>
(function () {
    var boxes = Array.prototype.slice.call(document.querySelectorAll('.kr-chk:not(:disabled)'));
    var semua = document.getElementById('pilih-semua');
    if (!semua) return;
    function rp(n) { return 'Rp ' + Number(n).toLocaleString('id-ID'); }
    function hitung() {
        var n = 0, sub = 0;
        boxes.forEach(function (b) { if (b.checked) { n++; sub += Number(b.dataset.harga); } });
        document.getElementById('v-n').textContent = n;
        document.getElementById('v-sub').textContent = rp(sub);
        document.getElementById('btn-pilih').disabled = n === 0;
        semua.checked = boxes.length > 0 && n === boxes.length;
        semua.disabled = boxes.length === 0;
    }
    semua.addEventListener('change', function () { boxes.forEach(function (b) { b.checked = semua.checked; }); hitung(); });
    boxes.forEach(function (b) { b.addEventListener('change', hitung); });
    document.getElementById('f-pilih').addEventListener('submit', function () {
        document.getElementById('btn-pilih').disabled = true;
    });
    hitung();
})();
</script>
@endsection