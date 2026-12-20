@extends('layouts.site')
@section('title', 'Checkout | Savitri Shop')
@push('styles') <link href="{{ asset('css/keranjang.css') }}" rel="stylesheet"> @endpush
@push('head') <meta name="robots" content="noindex, nofollow"> @endpush

@section('content')
<div class="container kt-head"><h1>Checkout</h1><p>Keranjang &rsaquo; <strong>Checkout</strong> &rsaquo; Pembayaran</p></div>
<div class="container">
<form method="POST" action="{{ route('checkout.simpan') }}" class="kr-wrap" id="f-co">
    @csrf
    <div>
        <section class="kr-box">
            <h2>Alamat Pengiriman</h2>
            <div class="kr-form">
                <div><label for="nama_penerima">Nama penerima</label>
                    <input id="nama_penerima" name="nama_penerima" maxlength="100" required value="{{ old('nama_penerima', $user->nama) }}" class="@error('nama_penerima') is-invalid @enderror">
                    @error('nama_penerima') <div class="err">{{ $message }}</div> @enderror</div>
                <div><label for="no_telepon_penerima">Telepon</label>
                    <input id="no_telepon_penerima" name="no_telepon_penerima" maxlength="20" required value="{{ old('no_telepon_penerima', $user->no_telepon) }}" class="@error('no_telepon_penerima') is-invalid @enderror">
                    @error('no_telepon_penerima') <div class="err">{{ $message }}</div> @enderror</div>
                <div class="full"><label for="cari-lokasi">Cari kelurahan, kecamatan, kota, atau kode pos</label>
                    <input id="cari-lokasi" type="text" autocomplete="off" maxlength="60" placeholder="Contoh: Sukajadi Bandung atau 40162" class="@error('id_tujuan') is-invalid @enderror">
                    <ul id="hasil-lokasi" class="kr-list" hidden></ul>
                    <div id="lokasi-terpilih" class="kr-picked"></div>
                    <input type="hidden" name="id_tujuan" id="id_tujuan" value="{{ old('id_tujuan') }}">
                    <input type="hidden" name="lokasi_label" id="lokasi_label" value="{{ old('lokasi_label') }}">
                    @error('id_tujuan') <div class="err">{{ $message }}</div> @enderror</div>
                <div class="full"><label for="alamat_tujuan">Alamat lengkap (jalan, nomor, RT/RW)</label>
                    <textarea id="alamat_tujuan" name="alamat_tujuan" maxlength="500" required class="@error('alamat_tujuan') is-invalid @enderror">{{ old('alamat_tujuan', $user->alamat) }}</textarea>
                    @error('alamat_tujuan') <div class="err">{{ $message }}</div> @enderror</div>
            </div>
        </section>
        <section class="kr-box">
            <h2>Layanan Pengiriman J&amp;T</h2>
            <div id="daftar-layanan" class="muted">Pilih lokasi tujuan untuk melihat layanan dan ongkir.</div>
            @error('layanan') <div class="err" style="margin-top:8px;font-size:12px;color:#B3261E">{{ $message }}</div> @enderror
        </section>
    </div>

    <aside class="kr-box">
        <h2>Rincian Pesanan</h2>
        @foreach ($items as $p)
            <div class="kr-row"><span>{{ $p->nama_produk }} ({{ $p->ukuran }})</span><span>Rp {{ number_format($p->harga, 0, ',', '.') }}</span></div>
        @endforeach
        <div class="kr-row"><span>Subtotal</span><span>Rp {{ number_format($subtotal, 0, ',', '.') }}</span></div>
        <div class="kr-row"><span>Ongkos kirim</span><span id="v-ongkir">Pilih layanan</span></div>
        <div class="kr-row kr-total"><span>Total</span><b id="v-total">Rp {{ number_format($subtotal, 0, ',', '.') }}</b></div>
        <p class="kr-note">Admin memverifikasi pesanan, lalu Anda membayar</p>
        <button type="submit" class="btn btn--primary" style="width:100%" id="btn-co" disabled>Buat Pesanan</button>
    </aside>
</form>
</div>

<script>
(function () {
    var f = document.getElementById('f-co'), cari = document.getElementById('cari-lokasi'),
        hasil = document.getElementById('hasil-lokasi'), idt = document.getElementById('id_tujuan'),
        lbl = document.getElementById('lokasi_label'), pilih = document.getElementById('lokasi-terpilih'),
        box = document.getElementById('daftar-layanan'), btn = document.getElementById('btn-co'),
        elOngkir = document.getElementById('v-ongkir'), elTotal = document.getElementById('v-total'),
        subtotal = {{ (int) $subtotal }}, token = f.querySelector('input[name=_token]').value,
        lama = @json(old('layanan')), timer = null;

    function rp(n) { return 'Rp ' + Number(n).toLocaleString('id-ID'); }
    function set(o) {
        elOngkir.textContent = o === null ? 'Pilih layanan' : rp(o);
        elTotal.textContent = rp(subtotal + (o || 0));
        btn.disabled = o === null;
    }
    function pesan(t) { box.className = 'muted'; box.textContent = t; set(null); }

    function pilihLokasi(d) {
        idt.value = d.id; lbl.value = d.label; pilih.textContent = 'Tujuan: ' + d.label;
        hasil.hidden = true; hasil.innerHTML = ''; cari.value = '';
        hitung(d.id);
    }

    function hitung(id) {
        pesan('Menghitung ongkir...');
        fetch('{{ route('ongkir.hitung') }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
            body: JSON.stringify({ tujuan: Number(id) })
        }).then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
        .then(function (x) {
            if (!x.ok) { pesan(x.j.pesan || 'Ongkir tidak dapat dihitung.'); return; }
            box.className = ''; box.innerHTML = ''; set(null);
            x.j.layanan.forEach(function (l) {
                var lab = document.createElement('label'); lab.className = 'kr-ship';
                var r = document.createElement('input'); r.type = 'radio'; r.name = 'layanan'; r.value = l.layanan; r.required = true;
                r.addEventListener('change', function () { set(l.biaya); });
                var t = document.createElement('span');
                t.textContent = ' ' + l.kurir + ' ' + l.layanan + (l.etd ? ' (' + l.etd + ')' : '');
                var h = document.createElement('strong'); h.textContent = rp(l.biaya);
                var kiri = document.createElement('span'); kiri.appendChild(r); kiri.appendChild(t);
                lab.appendChild(kiri); lab.appendChild(h); box.appendChild(lab);
                if (lama && lama === l.layanan) { r.checked = true; set(l.biaya); }
            });
        }).catch(function () { pesan('Layanan ongkir sedang bermasalah. Coba lagi.'); });
    }

    cari.addEventListener('input', function () {
        clearTimeout(timer);
        var v = cari.value.trim();
        if (v.length < 3) { hasil.hidden = true; return; }
        timer = setTimeout(function () {
            fetch('{{ route('ongkir.lokasi') }}?q=' + encodeURIComponent(v), { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
            .then(function (x) {
                hasil.innerHTML = ''; hasil.hidden = false;
                if (!x.ok) { var e = document.createElement('li'); e.textContent = x.j.pesan || 'Pencarian gagal.'; hasil.appendChild(e); return; }
                if (!x.j.data.length) { var n = document.createElement('li'); n.textContent = 'Lokasi tidak ditemukan.'; hasil.appendChild(n); return; }
                x.j.data.forEach(function (d) {
                    var li = document.createElement('li'); var b = document.createElement('button');
                    b.type = 'button'; b.textContent = d.label; b.addEventListener('click', function () { pilihLokasi(d); });
                    li.appendChild(b); hasil.appendChild(li);
                });
            }).catch(function () { hasil.hidden = false; hasil.innerHTML = '<li>Pencarian gagal.</li>'; });
        }, 400);
    });

    f.addEventListener('submit', function () { btn.disabled = true; btn.textContent = 'Memproses...'; });

    if (idt.value) { pilih.textContent = 'Tujuan: ' + lbl.value; hitung(idt.value); }
})();
</script>
@endsection