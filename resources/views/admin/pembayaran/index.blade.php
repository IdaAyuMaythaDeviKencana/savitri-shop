@extends('layouts.admin')

@section('title', 'Pembayaran')
@section('crumb', 'Pembayaran')
@section('module', 'Modul Pembayaran')

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $bln = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $tgl = fn ($d) => $d->format('d') . ' ' . $bln[(int) $d->format('n')] . ' ' . $d->format('Y') . ', ' . $d->format('H:i');
    $tutup = route('admin.pembayaran.index', request()->except('detail'));
@endphp

<div class="adm-head">
    <h1>Pembayaran</h1>
    <p>Pantau seluruh transaksi pembayaran masuk toko Savitri Shop.</p>
</div>

<div class="stats stats--4">
    <div class="stat-card"><small>Total Pembayaran Masuk</small><strong style="font-size:22px">{{ $rp($stat['masuk']) }}</strong><span>Transaksi berhasil</span></div>
    <div class="stat-card"><small>Pembayaran Berhasil</small><strong>{{ $stat['berhasil'] }}</strong><span>{{ str_replace('.', ',', (string) $stat['persen']) }}% tingkat sukses</span></div>
    <div class="stat-card"><small>Menunggu Pembayaran</small><strong>{{ $stat['menunggu'] }}</strong><span>Status pending</span></div>
    <div class="stat-card"><small>Gagal / Kedaluwarsa</small><strong>{{ $stat['gagal'] }}</strong><span>Transaksi tidak selesai</span></div>
</div>

<section class="panel">
    <form method="GET" action="{{ route('admin.pembayaran.index') }}" class="filters filters--pay">
        <div>
            <label for="q">Pencarian</label>
            <input type="text" id="q" name="q" value="{{ $q }}" class="input" placeholder="ID transaksi, kode pesanan, nama">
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
        <div>
            <label for="metode">Metode</label>
            <select id="metode" name="metode" class="select">
                <option value="">Semua metode</option>
                @foreach ($daftarMetode as $m)
                    <option value="{{ $m }}" @selected($metode === $m)>{{ $m }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="dari">Dari tanggal</label>
            <input type="date" id="dari" name="dari" value="{{ $dari }}" class="input">
        </div>
        <div>
            <label for="sampai">Sampai tanggal</label>
            <input type="date" id="sampai" name="sampai" value="{{ $sampai }}" class="input">
        </div>
        <div class="btns">
            <button type="submit" class="btn btn--primary" style="height:38px">Cari</button>
            <a href="{{ route('admin.pembayaran.index') }}" class="btn btn--ghost" style="height:38px">Reset</a>
        </div>
    </form>
</section>

<section class="panel">
    <div class="panel__head">
        <h2>Daftar Transaksi <span class="muted" style="text-transform:none;letter-spacing:0">({{ $items->total() }} total)</span></h2>
        <small>Menampilkan {{ $items->firstItem() ?? 0 }} - {{ $items->lastItem() ?? 0 }}</small>
    </div>
    <div class="tbl-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th>ID Transaksi</th><th>Kode Pesanan</th><th>Pelanggan</th><th>Tanggal</th>
                    <th class="num">Total</th><th>Metode</th><th>Status</th><th class="num">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($items as $b)
                @php
                    [$teks, $warna] = $labelStatus[$b->status_transaksi] ?? [$b->status_transaksi, 'neutral'];
                    $waktu = $b->waktu_bayar ?? $b->created_at;
                @endphp
                <tr class="row-link">
                    <td><strong>{{ $b->order_id_gateway }}</strong></td>
                    <td>{{ $b->pesanan->kode_pesanan ?? '-' }}</td>
                    <td>{{ $b->pesanan->user->nama ?? '-' }}</td>
                    <td>{{ $waktu ? $tgl($waktu) : '-' }}</td>
                    <td class="num">{{ $rp($b->jumlah_bayar) }}</td>
                    <td>{{ $b->metode_pembayaran ?? '-' }}</td>
                    <td><span class="badge badge--{{ $warna }}">{{ $teks }}</span></td>
                    <td class="num">
                        <a href="{{ route('admin.pembayaran.index', array_merge(request()->query(), ['detail' => $b->id_pembayaran])) }}" class="btn btn--ghost">Detail</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="empty">Tidak ada transaksi yang cocok.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="table-foot">
        <span>Halaman {{ $items->currentPage() }} dari {{ $items->lastPage() }} (total {{ $items->total() }} data)</span>
        {{ $items->links('admin.pagination') }}
    </div>
</section>

@if ($detail)
    @php
        [$tD, $wD] = $labelStatus[$detail->status_transaksi] ?? [$detail->status_transaksi, 'neutral'];
        $ps = $detail->pesanan;
    @endphp
    <a href="{{ $tutup }}" class="drawer-overlay" aria-label="Tutup detail"></a>
    <aside class="drawer" role="dialog" aria-label="Detail transaksi">
        <div class="drawer__head">
            <div>
                <h2>Detail Transaksi</h2>
                <span class="badge badge--{{ $wD }}">{{ $tD }}</span>
                <span class="muted" style="font-size:12px;margin-left:6px">{{ $detail->order_id_gateway }}</span>
            </div>
            <a href="{{ $tutup }}" class="drawer__close" aria-label="Tutup"><i class="bi bi-x-lg"></i></a>
        </div>

        <div class="drawer__body">
            @if (str_starts_with($detail->order_id_gateway, 'SIM-'))
                <div class="note" style="margin:0 0 16px">Data simulasi. Payment gateway belum terintegrasi, sehingga status tidak berasal dari webhook.</div>
            @endif

            <div class="total-box">
                <small>Total pembayaran</small>
                <strong>{{ $rp($detail->jumlah_bayar) }}</strong>
            </div>

            <div class="sub-title">Metode dan Waktu</div>
            <div class="kv"><span>Metode</span><b>{{ $detail->metode_pembayaran ?? '-' }}</b></div>
            <div class="kv"><span>Waktu bayar</span><b>{{ $detail->waktu_bayar ? $tgl($detail->waktu_bayar) : 'Belum dibayar' }}</b></div>
            <div class="kv"><span>Dicatat</span><b>{{ $detail->created_at ? $tgl($detail->created_at) : '-' }}</b></div>

            <div class="sub-title">Pesanan Terkait</div>
            @if ($ps)
                <div class="kv"><span>Kode pesanan</span><b><a href="{{ route('admin.pesanan.show', $ps) }}" style="color:var(--brand);text-decoration:underline">{{ $ps->kode_pesanan }}</a></b></div>
                <div class="kv"><span>Pelanggan</span><b>{{ $ps->user->nama ?? '-' }}</b></div>
                <div class="kv"><span>Kontak</span><b>{{ $ps->user->email ?? '-' }}<br>{{ $ps->user->no_telepon ?? '' }}</b></div>
                <div class="item" style="margin-top:12px">
                    @foreach ($ps->detailPesanan as $d)
                        <div class="kv" style="border:0;padding:4px 0">
                            <span>{{ $d->jumlah }}x {{ $d->nama_produk }}</span><b>{{ $rp($d->subtotal) }}</b>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="muted">Pesanan tidak ditemukan.</p>
            @endif
        </div>

        <div class="drawer__foot">
            <a href="{{ $tutup }}" class="btn btn--ghost btn--block" style="display:flex">Tutup</a>
        </div>
    </aside>
@endif
@endsection