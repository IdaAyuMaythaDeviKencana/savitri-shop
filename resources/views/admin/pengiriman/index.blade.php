@extends('layouts.admin')

@section('title', 'Pengiriman')
@section('crumb', 'Pengiriman')
@section('module', 'Modul Pengiriman')

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $bln = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $tgl = fn ($d) => $d->format('d') . ' ' . $bln[(int) $d->format('n')] . ' ' . $d->format('Y');
@endphp

<div class="adm-head">
    <h1>Pengiriman</h1>
    <p>Kelola pengiriman pesanan pelanggan Savitri Shop. Daftar ini memuat pesanan yang sudah terverifikasi dan lunas.</p>
</div>

<div class="stats stats--4">
    <div class="stat-card"><small>Perlu Diisi</small><strong>{{ $stat['perlu'] }}</strong><span>Belum ada data pengiriman</span></div>
    <div class="stat-card"><small>Belum Dikirim</small><strong>{{ $stat['belum'] }}</strong><span>Data ada, paket belum berangkat</span></div>
    <div class="stat-card"><small>Dalam Pengiriman</small><strong>{{ $stat['jalan'] }}</strong><span>Dikirim atau dalam perjalanan</span></div>
    <div class="stat-card"><small>Diterima</small><strong>{{ $stat['diterima'] }}</strong><span>Sampai ke pelanggan</span></div>
</div>

<section class="panel">
    <form method="GET" action="{{ route('admin.pengiriman.index') }}" class="filters" style="grid-template-columns:2fr 1fr auto">
        <div>
            <label for="q">Pencarian</label>
            <input type="text" id="q" name="q" value="{{ $q }}" class="input" placeholder="Cari kode pesanan atau nama pelanggan">
        </div>
        <div>
            <label for="status">Status</label>
            <select id="status" name="status" class="select">
                <option value="">Semua status</option>
                <option value="belum_ada" @selected($status === 'belum_ada')>Belum diisi</option>
                @foreach ($labelStatus as $kode => [$teks, $warna])
                    <option value="{{ $kode }}" @selected($status === $kode)>{{ $teks }}</option>
                @endforeach
            </select>
        </div>
        <div class="btns">
            <button type="submit" class="btn btn--primary" style="height:38px">Cari</button>
            <a href="{{ route('admin.pengiriman.index') }}" class="btn btn--ghost" style="height:38px">Reset</a>
        </div>
    </form>
</section>

<section class="panel">
    <div class="panel__head">
        <h2>Daftar Pengiriman <span class="muted" style="text-transform:none;letter-spacing:0">({{ $items->total() }} total)</span></h2>
        <small>Menampilkan {{ $items->firstItem() ?? 0 }} - {{ $items->lastItem() ?? 0 }}</small>
    </div>
    <div class="tbl-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Kode Pesanan</th><th>Pelanggan</th><th>Tgl Pesanan</th><th>Tujuan</th>
                    <th>Ekspedisi</th><th class="num">Ongkir</th><th>Nomor Resi</th><th>Status</th><th class="num">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($items as $p)
                @php $g = $p->pengiriman; @endphp
                <tr>
                    <td><strong>{{ $p->kode_pesanan }}</strong></td>
                    <td>{{ $p->user->nama ?? '-' }}</td>
                    <td>{{ $tgl($p->tanggal_pesan) }}</td>
                    <td>{{ $g ? $g->kota_tujuan . ', ' . $g->provinsi_tujuan : '-' }}</td>
                    <td>{{ $g ? $g->ekspedisi . ' (' . $g->layanan_ekspedisi . ')' : '-' }}</td>
                    <td class="num">{{ $g ? $rp($g->biaya_ongkir) : '-' }}</td>
                    <td>{{ $g->nomor_resi ?? '-' }}</td>
                    <td>
                        @if ($g)
                            @php [$teks, $warna] = $labelStatus[$g->status_pengiriman] ?? [$g->status_pengiriman, 'neutral']; @endphp
                            <span class="badge badge--{{ $warna }}">{{ $teks }}</span>
                        @else
                            <span class="badge badge--outline">Belum diisi</span>
                        @endif
                    </td>
                    <td class="num"><a href="{{ route('admin.pengiriman.show', $p) }}" class="btn btn--ghost">{{ $g ? 'Detail' : 'Isi' }}</a></td>
                </tr>
            @empty
                <tr><td colspan="9" class="empty">Tidak ada pesanan yang cocok.</td></tr>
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