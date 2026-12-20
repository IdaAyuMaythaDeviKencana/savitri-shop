@extends('layouts.admin')

@section('title', 'Pesanan')
@section('crumb', 'Pesanan')
@section('module', 'Modul Manajemen Pesanan')

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $bln = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $tgl = fn ($d) => $d->format('d') . ' ' . $bln[(int) $d->format('n')] . ' ' . $d->format('Y');
@endphp

<div class="adm-head" style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap">
    <div>
        <h1>Pesanan</h1>
        <p>Kelola dan pantau seluruh pesanan pelanggan, verifikasi pesanan, dan koordinasi produksi custom.</p>
    </div>
    <a href="{{ route('admin.pesanan.manual') }}" class="btn btn--primary"><i class="bi bi-plus-lg"></i> Pesanan Manual</a>
</div>

<section class="panel">
    <form method="GET" action="{{ route('admin.pesanan.index') }}" class="filters">
        <div>
            <label for="q">Pencarian</label>
            <input type="text" id="q" name="q" value="{{ $q }}" class="input" placeholder="Cari kode pesanan atau nama pelanggan">
        </div>
        <div>
            <label for="jenis">Jenis Pesanan</label>
            <select id="jenis" name="jenis" class="select">
                <option value="">Semua</option>
                <option value="ready_stock" @selected($jenis === 'ready_stock')>Ready Stock</option>
                <option value="custom_kebaya" @selected($jenis === 'custom_kebaya')>Custom</option>
            </select>
        </div>
        <div>
            <label for="status">Status</label>
            <select id="status" name="status" class="select">
                <option value="">Semua status</option>
                @foreach ($labelStatus as $kode => [$teks, $warna])
                    <option value="{{ $kode }}" @selected($status === $kode)>{{ $teks }}</option>
                @endforeach
            </select>
        </div>
        <div class="btns">
            <button type="submit" class="btn btn--primary" style="height:38px">Cari</button>
            <a href="{{ route('admin.pesanan.index') }}" class="btn btn--ghost" style="height:38px">Reset</a>
        </div>
    </form>
</section>

<section class="panel">
    <div class="panel__head">
        <h2>Daftar Pesanan <span class="muted" style="text-transform:none;letter-spacing:0">({{ $items->total() }} total)</span></h2>
        <small>Menampilkan {{ $items->firstItem() ?? 0 }} - {{ $items->lastItem() ?? 0 }} pesanan</small>
    </div>
    <div class="tbl-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Kode Pesanan</th><th>Tanggal</th><th>Pelanggan</th><th>Jenis</th>
                    <th class="num">Total</th><th>Status</th><th class="num">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($items as $p)
                @php
                    $custom = $p->detailPesanan->contains('jenis_item', 'custom_kebaya');
                    [$teks, $warna] = $labelStatus[$p->status_pesanan] ?? [$p->status_pesanan, 'neutral'];
                @endphp
                <tr>
                    <td><strong>{{ $p->kode_pesanan }}</strong></td>
                    <td>{{ $tgl($p->tanggal_pesan) }}<span class="sku">{{ $p->tanggal_pesan->format('H:i') }}</span></td>
                    <td>{{ $p->user->nama ?? '-' }}</td>
                    <td><span class="badge {{ $custom ? 'badge--dark' : 'badge--outline' }}">{{ $custom ? 'Custom' : 'Ready Stock' }}</span></td>
                    <td class="num">{{ $rp($p->total_bayar) }}</td>
                    <td><span class="badge badge--{{ $warna }}">{{ $teks }}</span></td>
                    <td class="num"><a href="{{ route('admin.pesanan.show', $p) }}" class="btn btn--ghost">Detail <i class="bi bi-arrow-right"></i></a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty">Tidak ada pesanan yang cocok.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="table-foot">
        <span>Halaman {{ $items->currentPage() }} dari {{ $items->lastPage() }} (total {{ $items->total() }} data)</span>
        {{ $items->links('admin.pagination') }}
    </div>
</section>
@endsection