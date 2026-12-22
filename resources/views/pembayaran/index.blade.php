@extends('layouts.site')
@section('title', 'Pembayaran ' . $p->kode_pesanan . ' | Savitri Shop')
@push('styles') <link href="{{ asset('css/keranjang.css') }}" rel="stylesheet"> @endpush
@push('head') <meta name="robots" content="noindex, nofollow"> @endpush

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $g = $p->pengiriman;
    $wa = config('services.toko.whatsapp');
    $custom = $p->detailPesanan->contains('jenis_item', 'custom_kebaya');
@endphp

<div class="container ps-wrap" style="padding-top:18px">
    <div class="kt-crumb"><a href="{{ route('pesanan.index') }}">Pesanan</a> / <a href="{{ route('pesanan.show', $p->kode_pesanan) }}">{{ $p->kode_pesanan }}</a> / Pembayaran</div>
    <div class="ps-title"><h1>Pembayaran</h1><span class="ps-code">{{ $p->kode_pesanan }}</span></div>
    <p class="muted" style="margin:-6px 0 16px">Selesaikan pembayaran untuk memproses pesanan Anda.</p>

    <div id="pesan" class="ps-alert ps-alert--warn" style="display:none"></div>

    <section class="kr-box">
        <h2>Ringkasan Pesanan</h2>
        @foreach ($p->detailPesanan as $d)
            <div class="kr-row"><span>{{ $d->nama_produk }} ({{ $d->jumlah }} pcs)</span><span>{{ $rp($d->subtotal) }}</span></div>
        @endforeach
        <div class="kr-row"><span>Ongkos kirim @if ($g) (J&amp;T {{ $g->layanan_ekspedisi }}) @endif</span><span>{{ $g ? $rp($g->biaya_ongkir) : '-' }}</span></div>
        <div class="kr-row kr-total"><span>Total pembayaran</span><b>{{ $rp($p->total_bayar) }}</b></div>
    </section>

    <section class="kr-box">
        <h2>Metode Pembayaran</h2>
        <p class="muted" style="margin:0">Pilih metode di jendela pembayaran Midtrans setelah menekan tombol di bawah, misalnya transfer bank (Virtual Account), QRIS, e-wallet, atau kartu, sesuai metode yang tersedia.</p>
    </section>

    <section class="kr-box">
        <div class="kr-row"><span>Total yang harus dibayar</span><b style="font-family:var(--font-serif);font-size:20px;color:var(--brand)">{{ $rp($p->total_bayar) }}</b></div>
        @if ($custom)
            <label style="display:flex;gap:8px;margin:12px 0;font-size:13px;cursor:pointer">
                <input type="checkbox" id="setuju" style="margin-top:3px">
                <span>Saya menyetujui harga final kebaya custom {{ $rp($p->subtotal) }} (belum termasuk ongkos kirim) dan spesifikasi pesanan ini.</span>
            </label>
        @endif
        <button type="button" id="btn-bayar" class="btn btn--primary" style="width:100%;height:46px;margin-top:10px"><i class="bi bi-lock"></i> Bayar Sekarang</button>
        <button type="button" id="btn-cek" class="btn btn--ghost" style="width:100%;margin-top:8px">Saya sudah membayar, periksa status</button>
        <p class="kr-note" style="text-align:center">Transaksi diproses melalui Midtrans. Tidak perlu mengunggah bukti transfer, status pembayaran diperbarui setelah pembayaran terkonfirmasi.</p>
    </section>

    @if ($wa)
        <p style="text-align:center;font-size:13px">Mengalami kendala? <a href="https://wa.me/{{ preg_replace('/\D/', '', $wa) }}?text={{ rawurlencode('Halo Savitri Shop, saya mengalami kendala pembayaran pesanan ' . $p->kode_pesanan . '.') }}" target="_blank" rel="noopener" style="text-decoration:underline">Hubungi WhatsApp Savitri</a></p>
    @endif
</div>

<script src="{{ $snapJs }}" data-client-key="{{ $clientKey }}"></script>
<script>
(function () {
    var csrf = '{{ csrf_token() }}',
        urlToken = '{{ route('pembayaran.token', $p->kode_pesanan) }}',
        urlCek = '{{ route('pembayaran.cek', $p->kode_pesanan) }}',
        bayar = document.getElementById('btn-bayar'), cekBtn = document.getElementById('btn-cek'),
        kotak = document.getElementById('pesan');
    var wajib = {{ $custom ? 'true' : 'false' }}, setuju = document.getElementById('setuju');

    function pesan(t) { kotak.textContent = t; kotak.style.display = t ? 'block' : 'none'; }
    function post(url, body) {
        return fetch(url, { method: 'POST', body: body || '',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/x-www-form-urlencoded' } })
            .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); });
    }
    function periksa(diam) {
        return post(urlCek).then(function (x) {
            if (x.ok && x.j.lunas) { location.href = x.j.url; return; }
            if (!diam) pesan('Pembayaran belum terkonfirmasi. Jika sudah membayar, tunggu sebentar lalu periksa kembali.');
        }).catch(function () { if (!diam) pesan('Gagal memeriksa status. Coba lagi.'); });
    }
        function aktif() { bayar.disabled = wajib && !setuju.checked; bayar.innerHTML = '<i class="bi bi-lock"></i> Bayar Sekarang'; }

    bayar.addEventListener('click', function () {
        pesan(''); bayar.disabled = true; bayar.textContent = 'Menyiapkan pembayaran...';
        post(urlToken, wajib ? 'setuju=1' : '').then(function (x)  {
            if (!x.ok) { pesan(x.j.pesan || 'Tidak dapat memulai pembayaran.'); aktif(); return; }
            window.snap.pay(x.j.token, {
                onSuccess: function () { periksa(false); },
                onPending: function () { periksa(true); pesan('Menunggu pembayaran Anda. Selesaikan pembayaran, lalu tekan tombol periksa status.'); aktif(); },
                onError:   function () { pesan('Pembayaran gagal. Silakan coba lagi.'); aktif(); },
                onClose:   function () { aktif(); periksa(true); }
            });
        }).catch(function () { pesan('Koneksi bermasalah. Coba lagi.'); aktif(); });
    });
    cekBtn.addEventListener('click', function () { pesan(''); periksa(false); });
        if (wajib) { bayar.disabled = true; setuju.addEventListener('change', aktif); }
})();
</script>
@endsection