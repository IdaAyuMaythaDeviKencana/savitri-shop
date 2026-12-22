@extends('layouts.site')
@section('title', 'Konfirmasi Pesanan Custom | Savitri Shop')
@push('styles') <link href="{{ asset('css/katalog.css') }}" rel="stylesheet"><link href="{{ asset('css/keranjang.css') }}" rel="stylesheet"><link href="{{ asset('css/custom.css') }}" rel="stylesheet"> @endpush
@push('head') <meta name="robots" content="noindex, nofollow"> @endpush

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $kb = rtrim(rtrim(number_format($kebutuhan, 2, ',', '.'), '0'), ',');
    $u = $d['ukuran_tubuh'];
@endphp
<div class="container kt-head" style="display:flex;justify-content:space-between;align-items:flex-end;gap:16px;flex-wrap:wrap">
    <div><h1>Konfirmasi Pesanan Custom</h1><p>Periksa spesifikasi, lalu lengkapi alamat dan pilih pengiriman.</p></div>
    <div class="cs-step"><span><b>1</b> Pilih Spesifikasi</span><hr><span class="on"><b>2</b> Konfirmasi Pesanan</span></div>
</div>

<div class="container">
<form method="POST" action="{{ route('custom.buat') }}" class="kr-wrap" id="f-ongkir"
      data-url-lokasi="{{ route('ongkir.lokasi') }}" data-url-hitung="{{ route('ongkir.hitung') }}"
      data-subtotal="{{ $estimasi }}" data-layanan="{{ old('layanan') }}" data-mode="custom">
    @csrf
    <div>
        <section class="kr-box">
            <h2>Spesifikasi Pesanan</h2>
            <div class="kr-row"><span>Kain</span><span>{{ $kain->nama_kain }} ({{ $kain->kode_kain }}), {{ $kb }} meter</span></div>
            <div class="kr-row"><span>Lengan</span><span>{{ $kategori->nama_kategori }}</span></div>
            <div class="kr-row"><span>Model</span><span>{{ $d['model'] }}</span></div>
            <div class="kr-row"><span>Kerah</span><span>{{ config('custom.kerah')[$d['bentuk_kerah']] ?? '-' }}</span></div>
                        <div class="kr-row"><span>Payet</span><span>{{ ['tanpa' => 'Tanpa payet', 'tabur' => 'Payet tabur', 'full' => 'Full payet'][$d['payet']] }}@if ($d['kompleks']), model kompleks @endif</span></div>
            <div class="kr-row"><span>Ukuran</span><span>{{ $d['pilihan_ukuran'] === 'custom' ? 'Ukuran pribadi' : $d['pilihan_ukuran'] . ' (LD ~' . ($u['lingkar_dada'] ?? '-') . ' cm)' }}</span></div>
            @if ($d['pilihan_ukuran'] === 'custom')
                @foreach (config('custom.ukuran_custom') as $k => $def)
                    @if (isset($u[$k])) <div class="kr-row"><span>&nbsp;&nbsp;{{ $def[0] }}</span><span>{{ $u[$k] }} cm</span></div> @endif
                @endforeach
            @endif
            @if ($d['catatan_custom']) <div class="kr-row"><span>Catatan</span><span style="max-width:60%;text-align:right">{{ $d['catatan_custom'] }}</span></div> @endif
            <div class="kr-row"><span>Foto referensi</span><span>{{ count($d['refs']) ? collect($d['refs'])->pluck('nama')->implode(', ') : 'Tidak ada' }}</span></div>
            <a href="{{ route('custom.create') }}" class="more" style="display:inline-block;margin-top:10px">&larr; Ubah spesifikasi</a>
        </section>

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
                    <input type="hidden" id="lokasi_label" value="{{ old('lokasi_label') }}">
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
        @foreach ($est['baris'] as [$lbl, $a, $b])
            <div class="kr-row"><span>{{ $lbl }}</span><span>{{ $a === $b ? $rp($a) : $rp($a) . ' - ' . $rp($b) }}</span></div>
        @endforeach
        <div class="kr-row"><span>Estimasi (dibulatkan)</span><span>{{ $est['min'] === $est['max'] ? $rp($est['nilai']) : $rp($est['min']) . ' - ' . $rp($est['max']) }}</span></div>
        <div class="kr-row"><span><strong>Estimasi dipakai</strong></span><b>{{ $rp($est['nilai']) }}</b></div>
        <div class="kr-row"><span>Ongkos kirim</span><span id="v-ongkir">Pilih layanan</span></div>
        <div class="kr-row kr-total"><span>Total estimasi</span><b id="v-total">{{ $rp($estimasi) }}</b></div>
        <p class="kr-note">Harga final ditetapkan admin saat verifikasi. Setelah pesanan disetujui, Anda dapat membayar lewat halaman pesanan. Pesanan custom menggunakan sistem pre-order.</p>
        <button type="submit" class="btn btn--primary" style="width:100%" id="btn-co" disabled>Buat Pesanan</button>
    </aside>
</form>
</div>
<script src="{{ asset('js/ongkir.js') }}"></script>
@endsection