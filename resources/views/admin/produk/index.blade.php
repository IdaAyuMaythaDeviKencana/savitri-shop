@extends('layouts.admin')

@section('title', 'Katalog Produk')
@section('crumb', 'Katalog Produk')
@section('module', 'Modul Katalog Produk')

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $meter = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
@endphp

<div class="adm-head" style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap">
    <div>
        <h1>Katalog Produk</h1>
        <p>Kelola kebaya ready stock dan bahan kain untuk pesanan custom.</p>
    </div>
    @if ($tab === 'kebaya')
        <a href="{{ route('admin.produk.create') }}" class="btn btn--primary"><i class="bi bi-plus-lg"></i> Tambah Produk</a>
    @endif
</div>

<div class="stats">
    <div class="stat-card"><small>Kebaya Aktif</small><strong>{{ $stat['kebaya'] }}</strong><span>Produk ready stock</span></div>
    <div class="stat-card"><small>Kain Aktif</small><strong>{{ $stat['kain'] }}</strong><span>Bahan untuk custom</span></div>
    <div class="stat-card"><small>Stok Habis</small><strong>{{ $stat['habis'] }}</strong><span>Kebaya dan kain</span></div>
</div>

<div class="tabs">
    <a href="{{ route('admin.produk.index', ['tab' => 'kebaya']) }}" class="tab {{ $tab === 'kebaya' ? 'is-active' : '' }}">Kebaya</a>
    <a href="{{ route('admin.produk.index', ['tab' => 'kain']) }}" class="tab {{ $tab === 'kain' ? 'is-active' : '' }}">Kain Kebaya</a>
</div>

<section class="panel">
    <div class="panel__head">
        <h2>Filter &amp; Pencarian</h2>
        <form method="GET" action="{{ route('admin.produk.index') }}" class="toolbar" style="flex:1;justify-content:flex-end">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <input type="text" name="q" value="{{ $q }}" class="input grow" style="max-width:280px"
                   placeholder="{{ $tab === 'kebaya' ? 'Cari nama atau kode produk' : 'Cari nama atau kode kain' }}">
            @if ($tab === 'kebaya')
                <select name="kategori" class="select" style="width:190px">
                    <option value="">Semua kategori</option>
                    @foreach ($kategori as $k)
                        <option value="{{ $k->id_kategori }}" @selected((int) request('kategori') === $k->id_kategori)>{{ $k->nama_kategori }}</option>
                    @endforeach
                </select>
            @else
                <select name="jenis" class="select" style="width:190px">
                    <option value="">Semua jenis</option>
                    @foreach ($jenisKain as $j)
                        <option value="{{ $j }}" @selected(request('jenis') === $j)>{{ $j }}</option>
                    @endforeach
                </select>
            @endif
            <button class="btn btn--primary" type="submit">Cari</button>
            <a href="{{ route('admin.produk.index', ['tab' => $tab]) }}" class="btn btn--ghost">Reset</a>
        </form>
    </div>

    <div class="tbl-wrap">
        <table class="tbl">
            <thead>
            @if ($tab === 'kebaya')
                <tr><th>Foto</th><th>Nama Produk</th><th>Kategori</th><th>Ukuran</th><th class="num">Harga</th><th class="num">Stok</th><th>Status</th></tr>
            @else
                <tr><th>Foto</th><th>Nama Kain</th><th>Jenis</th><th>Motif</th><th class="num">Harga / meter</th><th class="num">Stok (meter)</th><th>Status</th></tr>
            @endif
            </thead>
            <tbody>
            @forelse ($items as $it)
                <tr>
                @if ($tab === 'kebaya')
                    <td>
                        <div class="thumb">
                            @if (is_file(public_path('images/' . $it->foto_utama)))
                                <img src="{{ asset('images/' . $it->foto_utama) }}" alt="{{ $it->alt_foto ?? $it->nama_produk }}" loading="lazy">
                            @else
                                <i class="bi bi-image"></i>
                            @endif
                        </div>
                    </td>
                    <td><strong>{{ $it->nama_produk }}</strong><span class="sku">{{ $it->kode_produk }}</span></td>
                    <td>{{ $it->kategori->nama_kategori ?? '-' }}</td>
                    <td>{{ $it->ukuran }}</td>
                    <td class="num">{{ $rp($it->harga) }}</td>
                    <td class="num">{{ $it->stok }} pcs</td>
                    <td><span class="badge badge--{{ $it->is_aktif ? 'ok' : 'neutral' }}">{{ $it->is_aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                @else
                    <td>
                        <div class="thumb">
                            @if ($it->foto_kain && is_file(public_path('images/' . $it->foto_kain)))
                                <img src="{{ asset('images/' . $it->foto_kain) }}" alt="{{ $it->nama_kain }}" loading="lazy">
                            @else
                                <i class="bi bi-layers"></i>
                            @endif
                        </div>
                    </td>
                    <td><strong>{{ $it->nama_kain }}</strong><span class="sku">{{ $it->kode_kain }}</span></td>
                    <td>{{ $it->jenis_kain }}</td>
                    <td>{{ $it->motif ?? '-' }}</td>
                    <td class="num">{{ $rp($it->harga_per_meter) }}</td>
                    <td class="num">{{ $meter($it->stok_meter) }} m</td>
                    <td><span class="badge badge--{{ $it->is_aktif ? 'ok' : 'neutral' }}">{{ $it->is_aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                @endif
                </tr>
            @empty
                <tr><td colspan="7" class="empty">Tidak ada data yang cocok.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="table-foot">
        <span>Menampilkan {{ $items->firstItem() ?? 0 }} - {{ $items->lastItem() ?? 0 }} dari {{ $items->total() }} data</span>
        {{ $items->links('admin.pagination') }}
    </div>
</section>
@endsection