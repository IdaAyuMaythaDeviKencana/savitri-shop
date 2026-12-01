@extends('layouts.admin')

@section('title', 'Tambah Produk')
@section('crumb', 'Katalog Produk / Tambah Produk Baru')
@section('module', 'Modul Katalog Produk')

@section('content')
<div class="adm-head" style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap">
    <div>
        <h1>Tambah Produk Baru</h1>
        <p>Tambahkan kebaya ready stock ke katalog Savitri Shop.</p>
    </div>
    <a href="{{ route('admin.produk.index') }}" class="btn btn--ghost"><i class="bi bi-arrow-left"></i> Kembali ke Katalog</a>
</div>

@if ($errors->any())
    <div class="alert-err">Periksa kembali isian yang bertanda merah.</div>
@endif

<form method="POST" action="{{ route('admin.produk.store') }}" enctype="multipart/form-data" id="form-produk">
    @csrf

    <section class="panel">
        <div class="panel__head"><h2>Informasi Produk</h2></div>
        <div class="panel__body form-grid">
            <div class="field full">
                <label for="nama_produk">Nama Produk <span class="req">*</span></label>
                <input type="text" id="nama_produk" name="nama_produk" value="{{ old('nama_produk') }}" maxlength="150"
                       class="input @error('nama_produk') is-invalid @enderror" placeholder="Contoh: Kebaya Kartika" required>
                @error('nama_produk') <div class="err">{{ $message }}</div> @enderror
            </div>

            <div class="field">
                <label for="kode_produk">Kode Produk (SKU) <span class="req">*</span></label>
                <input type="text" id="kode_produk" name="kode_produk" value="{{ old('kode_produk') }}" maxlength="30"
                       class="input @error('kode_produk') is-invalid @enderror" placeholder="Contoh: KLP-XL-031" required>
                <div class="hint">Huruf, angka, dan tanda hubung. Harus unik.</div>
                @error('kode_produk') <div class="err">{{ $message }}</div> @enderror
            </div>

            <div class="field">
                <label for="id_kategori">Kategori <span class="req">*</span></label>
                <select id="id_kategori" name="id_kategori" class="select @error('id_kategori') is-invalid @enderror" required>
                    <option value="">Pilih kategori produk</option>
                    @foreach ($kategori as $k)
                        <option value="{{ $k->id_kategori }}" @selected((int) old('id_kategori') === $k->id_kategori)>{{ $k->nama_kategori }}</option>
                    @endforeach
                </select>
                @error('id_kategori') <div class="err">{{ $message }}</div> @enderror
            </div>

            <div class="field">
                <label for="ukuran">Ukuran <span class="req">*</span></label>
                <select id="ukuran" name="ukuran" class="select @error('ukuran') is-invalid @enderror" required>
                    <option value="">Pilih ukuran</option>
                    @foreach ($ukuran as $u)
                        <option value="{{ $u }}" @selected(old('ukuran') === $u)>{{ $u }}</option>
                    @endforeach
                </select>
                @error('ukuran') <div class="err">{{ $message }}</div> @enderror
            </div>

            <div class="field full">
                <label for="deskripsi">Deskripsi Produk <span class="req">*</span></label>
                <textarea id="deskripsi" name="deskripsi" maxlength="2000" rows="5"
                          class="textarea @error('deskripsi') is-invalid @enderror" required>{{ old('deskripsi') }}</textarea>
                <div class="hint">Maksimal 2.000 karakter. Jelaskan bahan, model, dan panduan ukuran.</div>
                @error('deskripsi') <div class="err">{{ $message }}</div> @enderror
            </div>
        </div>
    </section>

    <section class="panel">
        <div class="panel__head"><h2>Foto Produk</h2><small>JPG, PNG, WebP (maks. 2 MB)</small></div>
        <div class="panel__body">
            <div class="upload">
                <div class="upload__preview" id="preview"><i class="bi bi-image"></i></div>
                <div class="field" style="flex:1">
                    <label for="foto">Foto utama</label>
                    <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp"
                           class="input @error('foto') is-invalid @enderror" style="height:auto;padding:8px">
                    <div class="hint">Rasio 4:5 disarankan (mis. 800 x 1000 px). Jika dikosongkan, memakai gambar bawaan.</div>
                    @error('foto') <div class="err">{{ $message }}</div> @enderror

                    <label for="alt_foto" style="margin-top:14px">Teks alternatif foto</label>
                    <input type="text" id="alt_foto" name="alt_foto" value="{{ old('alt_foto') }}" maxlength="255"
                           class="input @error('alt_foto') is-invalid @enderror" placeholder="Kosongkan untuk diisi otomatis">
                    @error('alt_foto') <div class="err">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>
    </section>

    <section class="panel">
        <div class="panel__head"><h2>Harga dan Stok</h2></div>
        <div class="panel__body form-grid">
            <div class="field">
                <label for="harga">Harga Produk <span class="req">*</span></label>
                <div class="input-pre">
                    <span>Rp</span>
                    <input type="number" id="harga" name="harga" value="{{ old('harga') }}" min="1000" max="100000000" step="1"
                           class="input @error('harga') is-invalid @enderror" placeholder="450000" required>
                </div>
                <div class="hint">Tulis angka saja, tanpa titik.</div>
                @error('harga') <div class="err">{{ $message }}</div> @enderror
            </div>

            <div class="field">
                <label for="stok">Jumlah Stok <span class="req">*</span></label>
                <input type="number" id="stok" name="stok" value="{{ old('stok', 1) }}" min="0" max="9999" step="1"
                       class="input @error('stok') is-invalid @enderror" required>
                <div class="hint">Satuan: pcs.</div>
                @error('stok') <div class="err">{{ $message }}</div> @enderror
            </div>
        </div>
    </section>

    <section class="panel">
        <div class="panel__head"><h2>SEO (Opsional)</h2><small>Kosongkan untuk diisi otomatis</small></div>
        <div class="panel__body form-grid">
            <div class="field full">
                <label for="meta_title">Meta Title</label>
                <input type="text" id="meta_title" name="meta_title" value="{{ old('meta_title') }}" maxlength="60"
                       class="input @error('meta_title') is-invalid @enderror">
                <div class="hint">Maksimal 60 karakter.</div>
                @error('meta_title') <div class="err">{{ $message }}</div> @enderror
            </div>
            <div class="field full">
                <label for="meta_description">Meta Description</label>
                <textarea id="meta_description" name="meta_description" maxlength="160" rows="2"
                          class="textarea @error('meta_description') is-invalid @enderror" style="min-height:70px">{{ old('meta_description') }}</textarea>
                <div class="hint">Maksimal 160 karakter.</div>
                @error('meta_description') <div class="err">{{ $message }}</div> @enderror
            </div>
        </div>
    </section>

    <section class="panel">
        <div class="panel__head"><h2>Status Publikasi</h2></div>
        <div class="panel__body">
            <div class="field">
                <label>Status Visibilitas Katalog <span class="req">*</span></label>
                <div class="radios">
                    <label><input type="radio" name="is_aktif" value="1" @checked(old('is_aktif', '1') === '1')> Aktif</label>
                    <label><input type="radio" name="is_aktif" value="0" @checked(old('is_aktif') === '0')> Tidak Aktif</label>
                </div>
                <div class="hint">Produk aktif akan tampil di katalog pelanggan.</div>
                @error('is_aktif') <div class="err">{{ $message }}</div> @enderror
            </div>
        </div>
    </section>

    <div class="form-actions">
        <a href="{{ route('admin.produk.index') }}" class="btn btn--ghost btn--lg">Batal</a>
        <button type="submit" class="btn btn--primary btn--lg" id="btn-simpan">Simpan Produk</button>
    </div>
</form>

<script>
    // Pratinjau foto sebelum diunggah
    document.getElementById('foto').addEventListener('change', function () {
        var box = document.getElementById('preview');
        var f = this.files && this.files[0];
        if (!f) return;
        var img = document.createElement('img');
        img.src = URL.createObjectURL(f);
        img.alt = 'Pratinjau foto';
        box.innerHTML = '';
        box.appendChild(img);
    });
    // Cegah klik ganda saat menyimpan
    document.getElementById('form-produk').addEventListener('submit', function () {
        var b = document.getElementById('btn-simpan');
        b.disabled = true;
        b.textContent = 'Menyimpan...';
    });
</script>
@endsection