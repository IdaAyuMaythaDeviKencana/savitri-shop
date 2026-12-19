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
                @php $v = fn ($k, $d = '') => old($k, $d); @endphp
                <div><label for="nama_penerima">Nama penerima</label>
                    <input id="nama_penerima" name="nama_penerima" maxlength="100" required value="{{ $v('nama_penerima', $user->nama) }}" class="@error('nama_penerima') is-invalid @enderror">
                    @error('nama_penerima') <div class="err">{{ $message }}</div> @enderror</div>
                <div><label for="no_telepon_penerima">Telepon</label>
                    <input id="no_telepon_penerima" name="no_telepon_penerima" maxlength="20" required value="{{ $v('no_telepon_penerima', $user->no_telepon) }}" class="@error('no_telepon_penerima') is-invalid @enderror">
                    @error('no_telepon_penerima') <div class="err">{{ $message }}</div> @enderror</div>
                <div class="full"><label for="alamat_tujuan">Alamat lengkap</label>
                    <textarea id="alamat_tujuan" name="alamat_tujuan" maxlength="500" required class="@error('alamat_tujuan') is-invalid @enderror">{{ $v('alamat_tujuan', $user->alamat) }}</textarea>
                    @error('alamat_tujuan') <div class="err">{{ $message }}</div> @enderror</div>
                <div><label for="kota_tujuan">Kota / kabupaten</label>
                    <input id="kota_tujuan" name="kota_tujuan" maxlength="80" required value="{{ $v('kota_tujuan') }}" class="@error('kota_tujuan') is-invalid @enderror">
                    @error('kota_tujuan') <div class="err">{{ $message }}</div> @enderror</div>
                <div><label for="provinsi_tujuan">Provinsi</label>
                    <input id="provinsi_tujuan" name="provinsi_tujuan" maxlength="80" required value="{{ $v('provinsi_tujuan') }}" class="@error('provinsi_tujuan') is-invalid @enderror">
                    @error('provinsi_tujuan') <div class="err">{{ $message }}</div> @enderror</div>
                <div><label for="kode_pos">Kode pos (opsional)</label>
                    <input id="kode_pos" name="kode_pos" maxlength="5" inputmode="numeric" value="{{ $v('kode_pos') }}" class="@error('kode_pos') is-invalid @enderror">
                    @error('kode_pos') <div class="err">{{ $message }}</div> @enderror</div>
            </div>
        </section>
        <section class="kr-box">
            <h2>Metode Pengiriman</h2>
            <div class="kr-ship"><strong>J&amp;T Express (Reguler)</strong><span class="muted">Ongkir ditentukan admin</span></div>
        </section>
    </div>

    <aside class="kr-box">
        <h2>Rincian Pesanan</h2>
        @foreach ($items as $p)
            <div class="kr-row"><span>{{ $p->nama_produk }} ({{ $p->ukuran }})</span><span>Rp {{ number_format($p->harga, 0, ',', '.') }}</span></div>
        @endforeach
        <div class="kr-row kr-total"><span>Total</span><b>Rp {{ number_format($subtotal, 0, ',', '.') }}</b></div>
        <p class="kr-note">Admin akan memverifikasi pesanan dan menambahkan ongkir. Stok baru berkurang setelah pembayaran lunas.</p>
        <button type="submit" class="btn btn--primary" style="width:100%" id="btn-co">Buat Pesanan</button>
    </aside>
</form>
</div>
<script>document.getElementById('f-co').addEventListener('submit',function(){var b=document.getElementById('btn-co');b.disabled=true;b.textContent='Memproses...';});</script>
@endsection