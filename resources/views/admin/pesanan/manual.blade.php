@extends('layouts.admin')

@section('title', 'Pesanan Manual')
@section('crumb', 'Pesanan / Pesanan Manual')
@section('module', 'Modul Manajemen Pesanan')

@section('content')
<div class="adm-head" style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap">
    <div>
        <h1>Pesanan Manual</h1>
        <p>Catat pesanan dari WhatsApp atau Marketplace. Harga dihitung otomatis oleh sistem.</p>
    </div>
    <a href="{{ route('admin.pesanan.index') }}" class="btn btn--ghost"><i class="bi bi-arrow-left"></i> Kembali</a>
</div>

@if ($errors->any())
    <div class="alert-err">Periksa kembali isian yang bertanda merah.</div>
@endif

<form method="POST" action="{{ route('admin.pesanan.manual.simpan') }}" id="form-manual">
    @csrf

    <section class="panel">
        <div class="panel__head"><h2>Data Pelanggan</h2></div>
        <div class="panel__body form-grid">
            <div class="field">
                <label for="nama">Nama <span class="req">*</span></label>
                <input type="text" id="nama" name="nama" value="{{ old('nama') }}" maxlength="100"
                       class="input @error('nama') is-invalid @enderror" required>
                @error('nama') <div class="err">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label for="no_telepon">Nomor Telepon <span class="req">*</span></label>
                <input type="text" id="no_telepon" name="no_telepon" value="{{ old('no_telepon') }}" maxlength="20"
                       class="input @error('no_telepon') is-invalid @enderror" placeholder="08xxxxxxxxxx" required>
                <div class="hint">Jika nomor sudah terdaftar, akun pelanggan itu dipakai.</div>
                @error('no_telepon') <div class="err">{{ $message }}</div> @enderror
            </div>
            <div class="field full">
                <label for="alamat">Alamat <span class="req">*</span></label>
                <textarea id="alamat" name="alamat" rows="3" maxlength="500"
                          class="textarea @error('alamat') is-invalid @enderror" required>{{ old('alamat') }}</textarea>
                @error('alamat') <div class="err">{{ $message }}</div> @enderror
            </div>
        </div>
    </section>

    <section class="panel">
        <div class="panel__head"><h2>Produk</h2><small>Maksimal 5 baris. Harga dari katalog.</small></div>
        <div class="panel__body">
            @error('items') <div class="alert-err">{{ $message }}</div> @enderror
            @for ($i = 0; $i < 5; $i++)
                <div class="form-grid" style="grid-template-columns:3fr 1fr;margin-bottom:10px">
                    <div class="field">
                        @if ($i === 0) <label>Produk <span class="req">*</span></label> @endif
                        <select name="items[{{ $i }}][id_produk]" class="select @error('items.'.$i.'.id_produk') is-invalid @enderror">
                            <option value="">{{ $i === 0 ? 'Pilih produk' : '(kosong)' }}</option>
                            @foreach ($produk as $p)
                                <option value="{{ $p->id_produk }}" @selected((string) old('items.'.$i.'.id_produk') === (string) $p->id_produk)>
                                    {{ $p->nama_produk }} ({{ $p->kode_produk }}), {{ $p->ukuran }}, Rp {{ number_format($p->harga, 0, ',', '.') }}, stok {{ $p->stok }}
                                </option>
                            @endforeach
                        </select>
                        @error('items.'.$i.'.id_produk') <div class="err">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        @if ($i === 0) <label>Jumlah</label> @endif
                        <input type="number" name="items[{{ $i }}][jumlah]" value="{{ old('items.'.$i.'.jumlah', $i === 0 ? 1 : '') }}"
                               min="1" max="99" class="input @error('items.'.$i.'.jumlah') is-invalid @enderror">
                        @error('items.'.$i.'.jumlah') <div class="err">{{ $message }}</div> @enderror
                    </div>
                </div>
            @endfor
        </div>
    </section>

    <section class="panel">
        <div class="panel__head"><h2>Pembayaran</h2></div>
        <div class="panel__body form-grid">
            <div class="field">
                <label>Status Pembayaran <span class="req">*</span></label>
                <div class="radios">
                    <label><input type="radio" name="status_bayar" value="lunas" @checked(old('status_bayar', 'lunas') === 'lunas')> Lunas</label>
                    <label><input type="radio" name="status_bayar" value="belum" @checked(old('status_bayar') === 'belum')> Belum dibayar</label>
                </div>
                @error('status_bayar') <div class="err">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label for="metode">Metode Pembayaran</label>
                <select id="metode" name="metode" class="select @error('metode') is-invalid @enderror">
                    <option value="">Pilih metode</option>
                    @foreach (['Transfer Bank', 'E-Wallet', 'Tunai'] as $m)
                        <option value="{{ $m }}" @selected(old('metode') === $m)>{{ $m }}</option>
                    @endforeach
                </select>
                <div class="hint">Wajib diisi jika sudah lunas. Ongkos kirim diisi di menu pengiriman.</div>
                @error('metode') <div class="err">{{ $message }}</div> @enderror
            </div>
        </div>
    </section>

    <div class="form-actions">
        <a href="{{ route('admin.pesanan.index') }}" class="btn btn--ghost btn--lg">Batal</a>
        <button type="submit" class="btn btn--primary btn--lg" id="btn-simpan">Simpan Pesanan</button>
    </div>
</form>

<script>
    document.getElementById('form-manual').addEventListener('submit', function () {
        var b = document.getElementById('btn-simpan');
        b.disabled = true;
        b.textContent = 'Menyimpan...';
    });
</script>
@endsection