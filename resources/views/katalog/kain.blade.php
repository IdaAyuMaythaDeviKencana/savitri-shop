@extends('layouts.site')

@section('title', 'Kain Kebaya Brokat | Savitri Shop')
@section('meta_description', 'Pilihan kain kebaya brokat dan premium brokat motif floral di Savitri Shop, Denpasar, Bali. Harga per meter tertera jelas, bahan untuk kebaya custom.')

@push('styles')
    <link href="{{ asset('css/katalog.css') }}" rel="stylesheet">
@endpush
@push('head')
    <link rel="canonical" href="{{ route('katalog.kain') }}">
    @if ($adaFilter || request()->has('page'))
        <meta name="robots" content="noindex, follow">
    @endif
@endpush

@section('content')
<div class="container kt-head">
    <div class="kt-crumb"><a href="{{ url('/') }}">Beranda</a> / Kain Kebaya</div>
    <h1>Kain Kebaya</h1>
    <p>Bahan kain untuk pesanan kebaya custom. Harga dihitung per meter.</p>
</div>

<<div class="kt-bar">
    <div class="container">
        <div class="kt-chips" style="margin-bottom:12px">
            <a href="{{ route('katalog.kebaya') }}" class="kt-chip">Kebaya</a>
            <a href="{{ route('katalog.kain') }}" class="kt-chip is-active">Kain Kebaya</a>
        </div>
        <form method="GET" action="{{ route('katalog.kain') }}" class="kt-filter kt-filter--kain">
            <input type="text" name="q" value="{{ $q }}" class="kt-input" placeholder="Cari nama atau kode kain" maxlength="100">
            <select name="jenis" class="kt-select" aria-label="Jenis kain">
                <option value="">Semua jenis</option>
                @foreach ($daftarJenis as $j)
                    <option value="{{ $j }}" @selected($jenis === $j)>{{ $j }}</option>
                @endforeach
            </select>
            <select name="urut" class="kt-select" aria-label="Urutkan">
                @foreach ($daftarUrut as $kode => $teks)
                    <option value="{{ $kode }}" @selected($urut === $kode)>{{ $teks }}</option>
                @endforeach
            </select>
            <label class="kt-check"><input type="checkbox" name="tersedia" value="1" @checked($tersedia)> Tersedia saja</label>
            <button type="submit" class="btn btn--primary btn--sm">Terapkan</button>
            <a href="{{ route('katalog.kain') }}" class="btn btn--ghost btn--sm">Reset</a>
        </form>
    </div>
</div>

<div class="container">
    <div class="kt-count">{{ $items->total() }} kain ditemukan</div>

    @if ($items->isEmpty())
        <div class="kt-empty">Tidak ada kain yang cocok dengan pencarian Anda.</div>
    @else
        <div class="kt-grid">
            @foreach ($items as $k)
                @include('partials.kartu-kain', ['k' => $k])
            @endforeach
        </div>
        {{ $items->links('partials.pagination') }}
    @endif
</div>
@endsection