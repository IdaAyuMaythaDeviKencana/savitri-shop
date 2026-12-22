@extends('layouts.site')
@section('title', 'Pesanan Custom Kebaya | Savitri Shop')
@section('meta_description', 'Pesan kebaya custom Savitri Shop: pilih kain, model, kerah, payet, dan ukuran.')
@push('styles') <link href="{{ asset('css/katalog.css') }}" rel="stylesheet"><link href="{{ asset('css/custom.css') }}" rel="stylesheet"> @endpush
@push('head') <meta name="robots" content="noindex, nofollow"> @endpush

@section('content')
@php
    $v = fn ($k, $def = null) => old($k, $draft[$k] ?? $def);
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $kainId = (int) old('id_kain', $kainDipilih ?? 0);
    $kat = (int) $v('id_kategori', $kategori->first()->id_kategori);
    $pil = $v('pilihan_ukuran', 'M');
    $payet = $v('payet', 'tanpa');
    $kompleks = session()->hasOldInput() ? (bool) old('kompleks') : (bool) ($draft['kompleks'] ?? false);
    $tubuh = $draft['ukuran_tubuh'] ?? [];
    $refs = $draft['refs'] ?? [];
@endphp

<div class="container kt-head" style="display:flex;justify-content:space-between;align-items:flex-end;gap:16px;flex-wrap:wrap">
    <div>
        <div class="kt-crumb"><a href="{{ url('/') }}">Beranda</a> / Pesanan Custom</div>
        <h1>Pesanan Custom</h1>
        <p>Sesuaikan kebaya dengan model dan kebutuhan Anda.</p>
    </div>
    <div class="cs-step"><span class="on"><b>1</b> Pilih Spesifikasi</span><hr><span><b>2</b> Konfirmasi Pesanan</span></div>
</div>

<div class="container">
<form method="POST" action="{{ route('custom.simpan') }}" enctype="multipart/form-data" class="cs-wrap" id="f-custom">
    @csrf
    <div class="cs-card">
        <section class="cs-sec">
            <h2>Pilihan Kain <i>*</i></h2>
            <select name="id_kain" id="id_kain" class="cs-input @error('id_kain') is-invalid @enderror" required>
                <option value="">Pilih kain</option>
                @foreach ($kain as $k)
                    <option value="{{ $k->id_kain }}" data-nama="{{ $k->nama_kain }}" data-stok="{{ (float) $k->stok_meter }}" @selected($kainId === (int) $k->id_kain)>
                        {{ $k->nama_kain }} ({{ $k->jenis_kain }}), {{ $rp($k->harga_per_meter) }}/meter
                    </option>
                @endforeach
            </select>
            @error('id_kain') <div class="cs-err">{{ $message }}</div> @enderror
            <div class="cs-hint" id="catatan-kain">Satu kebaya custom menggunakan satu jenis kain. Kain yang stoknya kurang dari kebutuhan ukuran Anda otomatis dinonaktifkan.</div>
        </section>

        <section class="cs-sec">
            <h2>Panjang Lengan <i>*</i></h2>
            <div class="cs-grid cs-g2">
                @foreach ($kategori as $k)
                    <label class="cs-opt"><input type="radio" name="id_kategori" value="{{ $k->id_kategori }}" @checked($kat === (int) $k->id_kategori)><span class="cs-t">{{ $k->nama_kategori }}</span></label>
                @endforeach
            </div>
            @error('id_kategori') <div class="cs-err">{{ $message }}</div> @enderror
        </section>

        <section class="cs-sec">
            <h2>Pilihan Model Kebaya <i>*</i></h2>
            <div class="cs-grid cs-g2">
                @foreach (config('custom.model') as $m)
                    <label class="cs-opt"><input type="radio" name="model" value="{{ $m }}" @checked($v('model', config('custom.model')[0]) === $m)><span class="cs-t">{{ $m }}</span></label>
                @endforeach
            </div>
            @error('model') <div class="cs-err">{{ $message }}</div> @enderror
        </section>

        <section class="cs-sec">
            <h2>Model Kerah <i>*</i></h2>
            <div class="cs-grid cs-g3">
                @foreach (config('custom.kerah') as $kode => $label)
                    <label class="cs-opt"><input type="radio" name="bentuk_kerah" value="{{ $kode }}" @checked($v('bentuk_kerah', 'v_neck') === $kode)><span class="cs-t">{{ $label }}</span></label>
                @endforeach
            </div>
            @error('bentuk_kerah') <div class="cs-err">{{ $message }}</div> @enderror
        </section>

        <section class="cs-sec">
            <h2>Payet <i>*</i></h2>
            <div class="cs-grid cs-g3">
                @foreach (['tanpa' => 'Tanpa payet', 'tabur' => 'Payet tabur', 'full' => 'Full payet'] as $k => $label)
                    <label class="cs-opt"><input type="radio" name="payet" value="{{ $k }}" @checked($payet === $k)><span class="cs-t">{{ $label }}</span></label>
                @endforeach
            </div>
            <label class="cs-check-line" id="row-kompleks"><input type="checkbox" name="kompleks" value="1" @checked($kompleks)> Model kompleks (potongan atau detail rumit)</label>
            <div class="cs-hint">Biaya kerumitan hanya berlaku untuk model tanpa payet. Penentuan akhir dilakukan admin.</div>
            @error('payet') <div class="cs-err">{{ $message }}</div> @enderror
        </section>

        <section class="cs-sec">
            <h2>Pilihan Ukuran <i>*</i></h2>
            <div class="cs-grid cs-g5">
                @foreach (config('custom.ukuran_standar') as $u => $ld)
                    <label class="cs-opt"><input type="radio" name="pilihan_ukuran" value="{{ $u }}" data-ld="{{ $ld }}" @checked($pil === $u)><span class="cs-t">{{ $u }}<small>LD ~{{ $ld }} cm</small></span></label>
                @endforeach
                <label class="cs-opt"><input type="radio" name="pilihan_ukuran" value="custom" @checked($pil === 'custom')><span class="cs-t">Custom<small>Ukuran pribadi</small></span></label>
            </div>
            @error('pilihan_ukuran') <div class="cs-err">{{ $message }}</div> @enderror
            <div class="cs-hint">Ukuran di atas XL dipesan lewat Custom (ukuran pribadi).</div>

            <div class="cs-ukur" id="ukur-custom" @if ($pil !== 'custom') hidden @endif>
                @foreach (config('custom.ukuran_custom') as $k => [$label, $min, $max, $wajib])
                    <div>
                        <label for="ukur_{{ $k }}">{{ $label }} (cm){{ $wajib ? ' *' : '' }}</label>
                        <input type="number" step="0.1" min="{{ $min }}" max="{{ $max }}" id="ukur_{{ $k }}" name="ukur[{{ $k }}]"
                               value="{{ old('ukur.' . $k, $tubuh[$k] ?? '') }}" class="cs-input @error('ukur.' . $k) is-invalid @enderror">
                        @error('ukur.' . $k) <div class="cs-err">{{ $message }}</div> @enderror
                    </div>
                @endforeach
            </div>
        </section>

        <section class="cs-sec">
            <h2>Catatan Tambahan (opsional) <span class="cs-count"><span id="hitung">0</span>/400</span></h2>
            <textarea name="catatan_custom" id="catatan" maxlength="400" class="cs-area @error('catatan_custom') is-invalid @enderror" placeholder="Tuliskan preferensi atau instruksi lainnya...">{{ $v('catatan_custom') }}</textarea>
            @error('catatan_custom') <div class="cs-err">{{ $message }}</div> @enderror
        </section>

        <section class="cs-sec">
            <h2>Foto Referensi (opsional) <span class="cs-count">Maks 2 foto</span></h2>
            <div class="cs-up">
                <input type="file" id="referensi" name="referensi[]" accept="image/jpeg,image/png" multiple>
                <div class="cs-hint">Format JPG atau PNG, maksimal 5 MB per foto.</div>
            </div>
            <div class="cs-files" id="daftar-file"></div>
            @if ($refs)
                <div class="cs-files">Tersimpan: {{ collect($refs)->pluck('nama')->implode(', ') }}
                    <label style="margin-left:10px"><input type="checkbox" name="hapus_referensi" value="1"> hapus</label>
                    <div class="cs-hint">Memilih foto baru akan menggantikan foto yang tersimpan.</div>
                </div>
            @endif
            @error('referensi') <div class="cs-err">{{ $message }}</div> @enderror
            @error('referensi.*') <div class="cs-err">{{ $message }}</div> @enderror
        </section>
    </div>

    <aside class="cs-side">
        <div class="cs-box info"><h3>Informasi Biaya &amp; Estimasi</h3>
            <p style="margin:0;font-size:12.5px;color:#4A3A36">Estimasi dihitung otomatis dari harga kain, ukuran, dan pilihan payet. Admin dapat menyesuaikannya saat verifikasi, dan harga final harus Anda setujui sebelum pembayaran.</p>
        </div>
        <div class="cs-box"><h3>Spesifikasi Terpilih</h3>
            <div class="cs-line"><span>Kain</span><b id="s-kain">-</b></div>
            <div class="cs-line"><span>Kebutuhan kain</span><b id="s-butuh">-</b></div>
            <div class="cs-line"><span>Lengan</span><b id="s-lengan">-</b></div>
            <div class="cs-line"><span>Model</span><b id="s-model">-</b></div>
            <div class="cs-line"><span>Kerah</span><b id="s-kerah">-</b></div>
            <div class="cs-line"><span>Payet</span><b id="s-payet">-</b></div>
            <div class="cs-line"><span>Ukuran</span><b id="s-ukuran">-</b></div>
            <div class="cs-line"><span>Lampiran</span><b id="s-ref">{{ count($refs) ? count($refs) . ' foto tersimpan' : 'Tidak ada' }}</b></div>
            <div class="cs-line cs-est"><span>Estimasi</span><b id="s-est">-</b></div>
            <p class="cs-note">Harga belum termasuk ongkos kirim.</p>
            <button type="submit" class="btn btn--primary" style="width:100%;margin-top:14px" id="btn-lanjut">Lanjutkan <i class="bi bi-arrow-right"></i></button>
            <a href="{{ route('katalog.kain') }}" class="btn btn--ghost" style="width:100%;margin-top:8px"><i class="bi bi-arrow-left"></i> Kembali</a>
        </div>
    </aside>
</form>
</div>

<script>
(function () {
    var f = document.getElementById('f-custom'), kain = document.getElementById('id_kain'),
        berkas = document.getElementById('referensi'), cat = document.getElementById('catatan'),
        csrf = '{{ csrf_token() }}', urlEst = '{{ route('custom.estimasi') }}', timer = null;

    function dipilih(n) { return f.querySelector('input[name="' + n + '"]:checked'); }
    function teks(n) { var e = dipilih(n); return e ? e.parentNode.querySelector('.cs-t').firstChild.textContent.trim() : '-'; }
    function rp(n) { return 'Rp ' + Number(n).toLocaleString('id-ID'); }
    function meter(n) { return String(n).replace('.', ',') + ' meter'; }

    function tampil() {
        var o = kain.options[kain.selectedIndex], u = dipilih('pilihan_ukuran'), p = dipilih('payet');
        var k = f.querySelector('input[name=kompleks]'), baris = document.getElementById('row-kompleks');
        document.getElementById('s-kain').textContent = o && o.value ? o.dataset.nama : '-';
        document.getElementById('s-lengan').textContent = teks('id_kategori');
        document.getElementById('s-model').textContent = teks('model');
        document.getElementById('s-kerah').textContent = teks('bentuk_kerah');
        document.getElementById('s-payet').textContent = teks('payet') + (k.checked && p && p.value === 'tanpa' ? ', kompleks' : '');
        document.getElementById('s-ukuran').textContent = !u ? '-' : (u.value === 'custom' ? 'Ukuran pribadi' : u.value + ' (LD ~' + u.dataset.ld + ' cm)');
        document.getElementById('ukur-custom').hidden = !(u && u.value === 'custom');
        document.getElementById('hitung').textContent = cat.value.length;
        var adaPayet = p && p.value !== 'tanpa';
        k.disabled = adaPayet; if (adaPayet) k.checked = false;
        baris.className = 'cs-check-line' + (adaPayet ? ' off' : '');
    }

    function estimasi() {
        var u = dipilih('pilihan_ukuran'), p = dipilih('payet'), k = f.querySelector('input[name=kompleks]'),
            ld = document.getElementById('ukur_lingkar_dada'), body = new URLSearchParams();
        if (!u) return;
        body.set('pilihan_ukuran', u.value); body.set('payet', p ? p.value : 'tanpa');
        if (kain.value) body.set('id_kain', kain.value);
        if (k.checked && !k.disabled) body.set('kompleks', '1');
        if (ld && ld.value) body.set('lingkar_dada', ld.value);

        fetch(urlEst, { method: 'POST', body: body, headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf } })
        .then(function (r) { return r.json(); })
        .then(function (j) {
            var est = document.getElementById('s-est'), butuh = document.getElementById('s-butuh');
            if (j.butuh_dada) { est.textContent = 'Isi lingkar dada'; butuh.textContent = '-'; return; }
            if (j.kebutuhan === undefined) { est.textContent = '-'; return; }
            butuh.textContent = meter(j.kebutuhan);
            Array.prototype.forEach.call(kain.options, function (o) {
                if (o.value) o.disabled = Number(o.dataset.stok) + 1e-9 < j.kebutuhan;
            });
            var cn = document.getElementById('catatan-kain');
            if (kain.value && kain.options[kain.selectedIndex].disabled) {
                kain.value = ''; cn.textContent = 'Kain yang dipilih tidak cukup untuk ukuran ini. Pilih kain lain.';
                est.textContent = '-'; return;
            }
            est.textContent = j.min === null ? '-' : (j.min === j.max ? rp(j.min) : rp(j.min) + ' - ' + rp(j.max));
        }).catch(function () { document.getElementById('s-est').textContent = '-'; });
    }

    function ubah() { tampil(); clearTimeout(timer); timer = setTimeout(estimasi, 250); }
    f.addEventListener('change', ubah); f.addEventListener('input', ubah); ubah();

    berkas.addEventListener('change', function () {
        var daftar = document.getElementById('daftar-file'), ok = true; daftar.textContent = '';
        if (berkas.files.length > 2) { alert('Maksimal 2 foto referensi.'); ok = false; }
        Array.prototype.forEach.call(berkas.files, function (x) {
            if (x.size > 5 * 1024 * 1024) { alert('"' + x.name + '" lebih dari 5 MB.'); ok = false; }
        });
        if (!ok) { berkas.value = ''; return; }
        Array.prototype.forEach.call(berkas.files, function (x) {
            var d = document.createElement('div'); d.textContent = x.name + ' (' + (x.size / 1048576).toFixed(1) + ' MB)'; daftar.appendChild(d);
        });
        document.getElementById('s-ref').textContent = berkas.files.length ? berkas.files.length + ' foto dipilih' : 'Tidak ada';
    });
    f.addEventListener('submit', function () { var b = document.getElementById('btn-lanjut'); b.disabled = true; b.textContent = 'Memproses...'; });
})();
</script>
@endsection