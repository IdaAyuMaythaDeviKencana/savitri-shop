@extends('layouts.site')

@section('title', 'Katalog Kebaya Bali | Savitri Shop')
@section('meta_description', 'Jelajahi koleksi kebaya lengan panjang dan lengan pendek ready stock Savitri Shop, Denpasar, Bali. Tersedia berbagai ukuran dan harga.')

@push('styles')
    <link href="{{ asset('css/katalog.css') }}" rel="stylesheet">
@endpush
@push('head')
    <link rel="canonical" href="{{ route('katalog.kebaya') }}">
    @if ($adaFilter || request()->has('page'))
        <meta name="robots" content="noindex, follow">
    @endif
@endpush

@section('content')
<div class="container kt-head">
    <div class="kt-crumb"><a href="{{ url('/') }}">Beranda</a> / Kebaya</div>
    <h1>Katalog Kebaya</h1>
    <p>Kebaya ready stock. Setiap model tersedia dalam satu unit.</p>
</div>

<div class="kt-bar">
    <div class="container">
        <form method="GET" action="{{ route('katalog.kebaya') }}" class="kt-form">
            <div class="kt-chips">
                <a href="{{ route('katalog.kebaya') }}" class="kt-chip is-active">Kebaya</a>
                <a href="{{ route('katalog.kain') }}" class="kt-chip">Kain Kebaya</a>
            </div>
            <input type="text" name="q" value="{{ $q }}" class="kt-input grow" style="max-width:260px" placeholder="Cari nama atau kode kebaya" maxlength="100">
            <select name="kategori" class="kt-select" aria-label="Kategori">
                <option value="">Semua kategori</option>
                @foreach ($kategori as $k)
                    <option value="{{ $k->slug }}" @selected($slugKategori === $k->slug)>{{ $k->nama_kategori }}</option>
                @endforeach
            </select>
            <select name="ukuran" class="kt-select" aria-label="Ukuran">
                <option value="">Semua ukuran</option>
                @foreach ($daftarUkuran as $u)
                    <option value="{{ $u }}" @selected($ukuran === $u)>{{ $u }}</option>
                @endforeach
            </select>
            <select name="urut" class="kt-select" aria-label="Urutkan">
                @foreach ($daftarUrut as $kode => $teks)
                    <option value="{{ $kode }}" @selected($urut === $kode)>{{ $teks }}</option>
                @endforeach
            </select>
            <label class="kt-check"><input type="checkbox" name="tersedia" value="1" @checked($tersedia)> Hanya yang tersedia</label>
            <button type="submit" class="btn btn--primary btn--sm">Terapkan</button>
            <a href="{{ route('katalog.kebaya') }}" class="btn btn--ghost btn--sm">Reset</a>
        </form>
    </div>
</div>

<div class="container">
    <div class="kt-count">{{ $items->total() }} produk ditemukan</div>

    @if ($items->isEmpty())
        <div class="kt-empty">Tidak ada kebaya yang cocok dengan pencarian Anda.</div>
    @else
        <div class="kt-grid">
            @foreach ($items as $p)
                @include('partials.kartu-produk', ['p' => $p])
            @endforeach
        </div>
        {{ $items->links('partials.pagination') }}
    @endif
</div>
@endsection