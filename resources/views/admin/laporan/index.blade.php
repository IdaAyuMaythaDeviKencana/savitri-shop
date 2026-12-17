@extends('layouts.admin')

@section('title', 'Laporan')
@section('crumb', 'Laporan')
@section('module', 'Modul Pelaporan')

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $bln = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $tgl = fn ($d) => $d ? $d->format('d') . ' ' . $bln[(int) $d->format('n')] . ' ' . $d->format('Y') . ', ' . $d->format('H:i') : '-';
    $fmt = fn ($s) => \Carbon\Carbon::parse($s)->format('d') . ' ' . $bln[(int) \Carbon\Carbon::parse($s)->format('n')] . ' ' . \Carbon\Carbon::parse($s)->format('Y');
@endphp

<div class="adm-head">
    <h1>Laporan</h1>
    <p>Pantau laporan penjualan, pembayaran, dan pengiriman Savitri Shop.</p>
</div>

<section class="panel no-print">
    <form method="GET" action="{{ route('admin.laporan.index') }}" class="filters filters--lap">
        <div>
            <label for="dari">Tanggal awal</label>
            <input type="date" id="dari" name="dari" value="{{ $dari }}" class="input">
        </div>
        <div>
            <label for="sampai">Tanggal akhir</label>
            <input type="date" id="sampai" name="sampai" value="{{ $sampai }}" class="input">
        </div>
        <div>
            <label for="jenis">Jenis laporan</label>
            <select id="jenis" name="jenis" class="select">
                @foreach ($daftarJenis as $k => $teks)
                    <option value="{{ $k }}" @selected($jenis === $k)>{{ $teks }}</option>
                @endforeach
            </select>
        </div>
        <div class="btns">
            <button type="submit" class="btn btn--primary" style="height:38px"><i class="bi bi-search"></i> Tampilkan</button>
        </div>
    </form>
</section>

<div class="stats">
    @foreach ($cards as [$label, $nilai, $ket])
        <div class="stat-card"><small>{{ $label }}</small><strong style="font-size:22px">{{ $nilai }}</strong><span>{{ $ket }}</span></div>
    @endforeach
</div>

<section class="panel">
    <div class="panel__head">
        <div>
            <h2>Data {{ $daftarJenis[$jenis] }}</h2>
            <small>Periode: {{ $fmt($dari) }} - {{ $fmt($sampai) }} &middot; {{ $items->total() }} baris</small>
        </div>
        <div class="no-print" style="display:flex;gap:8px">
            <button type="button" class="btn btn--ghost" onclick="window.print()"><i class="bi bi-printer"></i> Cetak</button>
            <a href="{{ route('admin.laporan.unduh', ['dari' => $dari, 'sampai' => $sampai, 'jenis' => $jenis]) }}" class="btn btn--primary"><i class="bi bi-download"></i> Unduh CSV</a>
        </div>
    </div>
    <div class="tbl-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    @foreach ($kolom as [$label, $tipe])
                        <th class="{{ $tipe === 'rp' ? 'num' : '' }}">{{ $label }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
            @forelse ($items as $r)
                <tr>
                    @foreach ($kolom as $i => [$label, $tipe])
                        <td class="{{ $tipe === 'rp' ? 'num' : '' }}">
                            @if ($tipe === 'rp') {{ $rp($r[$i]) }}
                            @elseif ($tipe === 'tgl') {{ $tgl($r[$i]) }}
                            @else {{ $r[$i] }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($kolom) }}" class="empty">Tidak ada data pada periode ini.</td></tr>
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