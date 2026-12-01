@extends('layouts.admin')

@section('title', 'Detail Pengiriman')
@section('crumb', 'Pengiriman / Detail ' . $pesanan->kode_pesanan)
@section('module', 'Modul Pengiriman')

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $bln = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $tgl = fn ($d) => $d->format('d') . ' ' . $bln[(int) $d->format('n')] . ' ' . $d->format('Y');
    $g = $pesanan->pengiriman;
    $user = $pesanan->user;
    $statusPengiriman = $g ? [$labelStatus[$g->status_pengiriman][0] ?? '-', $labelStatus[$g->status_pengiriman][1] ?? 'neutral'] : ['Belum diisi', 'outline'];
    $labelPesanan = ['diproses' => 'Diproses', 'siap_dikirim' => 'Siap dikirim', 'selesai' => 'Selesai', 'menunggu_pembayaran' => 'Menunggu pembayaran'];
    $labelProduksi = ['belum' => ['Belum dimulai', 'neutral'], 'diproses' => ['Diproses', 'info'], 'selesai' => ['Selesai', 'ok']];
    $nilai = fn (string $f, $default = null) => old($f, $default);
    $custom = $pesanan->detailPesanan->contains('jenis_item', 'custom_kebaya');
@endphp

<div class="detail-top">
    <div>
        <h1>Detail Pengiriman</h1>
        <span class="badge badge--lg badge--{{ $statusPengiriman[1] }}">{{ $statusPengiriman[0] }}</span>
        <div class="detail-meta">
            Pesanan <strong>{{ $pesanan->kode_pesanan }}</strong> &middot;
            Dipesan {{ $tgl($pesanan->tanggal_pesan) }}, {{ $pesanan->tanggal_pesan->format('H:i') }}
        </div>
    </div>
    <a href="{{ route('admin.pengiriman.index') }}" class="btn btn--ghost"><i class="bi bi-arrow-left"></i> Kembali ke Daftar Pengiriman</a>
</div>

<div class="grid-2" style="margin-bottom:22px">
    <section class="panel" style="margin-bottom:0">
        <div class="panel__head"><h2>Informasi Pesanan</h2><small>{{ $pesanan->kode_pesanan }}</small></div>
        <div class="panel__body">
            <div class="kv"><span>Status pesanan</span><b>{{ $labelPesanan[$pesanan->status_pesanan] ?? $pesanan->status_pesanan }}</b></div>
            <div class="kv"><span>Jenis</span><b>{{ $custom ? 'Memuat item custom' : 'Ready stock' }}</b></div>
            <div class="kv"><span>Subtotal belanja</span><b>{{ $rp($pesanan->subtotal) }}</b></div>
            <div class="kv"><span>Pembayaran</span><b>Lunas</b></div>
            <p style="margin:10px 0 0"><a href="{{ route('admin.pesanan.show', $pesanan) }}" style="color:var(--brand);text-decoration:underline;font-size:12.5px">Lihat detail pesanan</a></p>
        </div>
    </section>

    <section class="panel" style="margin-bottom:0">
        <div class="panel__head"><h2>Informasi Pelanggan</h2><small>ID #{{ $pesanan->id_user }}</small></div>
        <div class="panel__body">
            <div class="kv"><span>Nama</span><b>{{ $user->nama ?? '-' }}</b></div>
            <div class="kv"><span>Email</span><b>{{ $user->email ?? '-' }}</b></div>
            <div class="kv"><span>Telepon</span><b>{{ $user->no_telepon ?? '-' }}</b></div>
            <div class="kv"><span>Alamat profil</span><b>{{ $user->alamat ?: 'Belum diisi' }}</b></div>
        </div>
    </section>
</div>

<section class="panel">
    <div class="panel__head"><h2>Rincian Produk</h2><small>{{ $pesanan->detailPesanan->count() }} item</small></div>
    <div class="tbl-wrap">
        <table class="tbl">
            <thead><tr><th>Produk</th><th class="num">Jumlah</th><th class="num">Harga Satuan</th><th class="num">Subtotal</th></tr></thead>
            <tbody>
            @foreach ($pesanan->detailPesanan as $d)
                <tr>
                    <td>
                        <strong>{{ $d->nama_produk }}</strong>
                        <span class="sku">
                            {{ $d->jenis_item === 'custom_kebaya' ? 'Custom' : 'Ready stock' }}
                            @if ($d->jenis_item === 'custom_kebaya')
                                @php [$tp, $wp] = $labelProduksi[optional($d->detailCustom)->status_produksi] ?? ['Belum ada spesifikasi', 'neutral']; @endphp
                                &middot; produksi: {{ $tp }}
                            @elseif ($d->ukuran_standar)
                                &middot; ukuran {{ $d->ukuran_standar }}
                            @endif
                        </span>
                    </td>
                    <td class="num">{{ $d->jumlah }} pcs</td>
                    <td class="num">{{ $rp($d->harga_satuan) }}</td>
                    <td class="num"><strong>{{ $rp($d->subtotal) }}</strong></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</section>

@if ($errors->any())
    <div class="alert-err">Periksa kembali isian yang bertanda merah.</div>
@endif

<form method="POST" action="{{ route('admin.pengiriman.update', $pesanan) }}" id="form-kirim">
    @csrf

    <section class="panel">
        <div class="panel__head"><h2>Alamat Pengiriman</h2></div>
        <div class="panel__body form-grid">
            <div class="field">
                <label for="nama_penerima">Nama penerima <span class="req">*</span></label>
                <input type="text" id="nama_penerima" name="nama_penerima" maxlength="100" required
                       value="{{ $nilai('nama_penerima', $g->nama_penerima ?? $user->nama ?? '') }}"
                       class="input @error('nama_penerima') is-invalid @enderror">
                @error('nama_penerima') <div class="err">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label for="no_telepon_penerima">Telepon penerima <span class="req">*</span></label>
                <input type="text" id="no_telepon_penerima" name="no_telepon_penerima" maxlength="20" required
                       value="{{ $nilai('no_telepon_penerima', $g->no_telepon_penerima ?? $user->no_telepon ?? '') }}"
                       class="input @error('no_telepon_penerima') is-invalid @enderror">
                @error('no_telepon_penerima') <div class="err">{{ $message }}</div> @enderror
            </div>
            <div class="field full">
                <label for="alamat_tujuan">Alamat lengkap <span class="req">*</span></label>
                <textarea id="alamat_tujuan" name="alamat_tujuan" rows="3" maxlength="500" required
                          class="textarea @error('alamat_tujuan') is-invalid @enderror">{{ $nilai('alamat_tujuan', $g->alamat_tujuan ?? $user->alamat ?? '') }}</textarea>
                @error('alamat_tujuan') <div class="err">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label for="kota_tujuan">Kota / kabupaten <span class="req">*</span></label>
                <input type="text" id="kota_tujuan" name="kota_tujuan" maxlength="80" required
                       value="{{ $nilai('kota_tujuan', $g->kota_tujuan ?? '') }}"
                       class="input @error('kota_tujuan') is-invalid @enderror">
                @error('kota_tujuan') <div class="err">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label for="provinsi_tujuan">Provinsi <span class="req">*</span></label>
                <input type="text" id="provinsi_tujuan" name="provinsi_tujuan" maxlength="80" required
                       value="{{ $nilai('provinsi_tujuan', $g->provinsi_tujuan ?? '') }}"
                       class="input @error('provinsi_tujuan') is-invalid @enderror">
                @error('provinsi_tujuan') <div class="err">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label for="kode_pos">Kode pos</label>
                <input type="text" id="kode_pos" name="kode_pos" maxlength="5" inputmode="numeric"
                       value="{{ $nilai('kode_pos', $g->kode_pos ?? '') }}"
                       class="input @error('kode_pos') is-invalid @enderror">
                @error('kode_pos') <div class="err">{{ $message }}</div> @enderror
            </div>
        </div>
    </section>

    <section class="panel">
        <div class="panel__head"><h2>Informasi Ekspedisi</h2><small>Diisi manual oleh admin</small></div>
        <div class="panel__body form-grid">
            <div class="field">
                <label for="ekspedisi">Ekspedisi <span class="req">*</span></label>
                <select id="ekspedisi" name="ekspedisi" class="select @error('ekspedisi') is-invalid @enderror">
                    <option value="J&T Express" selected>J&amp;T Express</option>
                </select>
                @error('ekspedisi') <div class="err">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label for="layanan_ekspedisi">Layanan <span class="req">*</span></label>
                <select id="layanan_ekspedisi" name="layanan_ekspedisi" class="select @error('layanan_ekspedisi') is-invalid @enderror">
                    @foreach ($layanan as $l)
                        <option value="{{ $l }}" @selected($nilai('layanan_ekspedisi', $g->layanan_ekspedisi ?? 'Reguler (EZ)') === $l)>{{ $l }}</option>
                    @endforeach
                </select>
                @error('layanan_ekspedisi') <div class="err">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label for="berat_total">Berat total paket <span class="req">*</span></label>
                <div class="input-pre">
                    <input type="number" id="berat_total" name="berat_total" min="1" max="100000" step="1" required
                           value="{{ $nilai('berat_total', $g->berat_total ?? '') }}"
                           class="input @error('berat_total') is-invalid @enderror" style="border-radius:8px 0 0 8px" placeholder="500">
                    <span style="border-left:0;border-right:1px solid var(--line);border-radius:0 8px 8px 0">gram</span>
                </div>
                @error('berat_total') <div class="err">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label for="biaya_ongkir">Ongkos kirim <span class="req">*</span></label>
                <div class="input-pre">
                    <span>Rp</span>
                    <input type="number" id="biaya_ongkir" name="biaya_ongkir" min="0" max="10000000" step="1" required
                           value="{{ $nilai('biaya_ongkir', isset($g) ? (int) $g->biaya_ongkir : '') }}"
                           class="input @error('biaya_ongkir') is-invalid @enderror" placeholder="15000">
                </div>
                <div class="hint">Angka saja. Ongkir tidak menambah total pesanan.</div>
                @error('biaya_ongkir') <div class="err">{{ $message }}</div> @enderror
            </div>
        </div>
    </section>

    <section class="panel">
        <div class="panel__head"><h2>Nomor Resi dan Status</h2></div>
        <div class="panel__body form-grid">
            <div class="field">
                <label for="status_pengiriman">Status pengiriman <span class="req">*</span></label>
                <select id="status_pengiriman" name="status_pengiriman" class="select @error('status_pengiriman') is-invalid @enderror">
                    @foreach ($labelStatus as $kode => [$teks, $warna])
                        <option value="{{ $kode }}" @selected($nilai('status_pengiriman', $g->status_pengiriman ?? 'belum_dikirim') === $kode)>{{ $teks }}</option>
                    @endforeach
                </select>
                @error('status_pengiriman') <div class="err">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label for="tanggal_kirim">Tanggal kirim</label>
                <input type="date" id="tanggal_kirim" name="tanggal_kirim"
                       value="{{ $nilai('tanggal_kirim', optional($g?->tanggal_kirim)->format('Y-m-d')) }}"
                       class="input @error('tanggal_kirim') is-invalid @enderror">
                <div class="hint">Kosong: diisi hari ini saat status dikirim.</div>
                @error('tanggal_kirim') <div class="err">{{ $message }}</div> @enderror
            </div>
            <div class="field full">
                <label for="nomor_resi">Nomor resi (simulasi)</label>
                <input type="text" id="nomor_resi" name="nomor_resi" maxlength="50"
                       value="{{ $nilai('nomor_resi', $g->nomor_resi ?? '') }}"
                       class="input @error('nomor_resi') is-invalid @enderror" placeholder="Kosongkan agar dibuat otomatis, contoh: SIM-JNT-2026-011">
                <div class="hint">Resi ini simulasi, belum terhubung ke API J&amp;T. Jika dikosongkan saat status dikirim, nomor dibuat otomatis berawalan SIM-JNT.</div>
                @error('nomor_resi') <div class="err">{{ $message }}</div> @enderror
            </div>
        </div>
    </section>

    <div class="form-actions">
        <span class="muted" style="margin-right:auto;font-size:12px;align-self:center">
            @if ($g) Terakhir diperbarui: {{ $g->updated_at ? $tgl($g->updated_at) . ', ' . $g->updated_at->format('H:i') : '-' }} @else Data pengiriman belum dibuat @endif
        </span>
        <a href="{{ route('admin.pengiriman.index') }}" class="btn btn--ghost btn--lg">Batal</a>
        <button type="submit" class="btn btn--primary btn--lg" id="btn-simpan">Simpan Pengiriman</button>
    </div>
</form>

<script>
    document.getElementById('form-kirim').addEventListener('submit', function () {
        var b = document.getElementById('btn-simpan');
        b.disabled = true;
        b.textContent = 'Menyimpan...';
    });
</script>
@endsection