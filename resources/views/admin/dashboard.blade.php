@extends('layouts.admin')

@section('title', 'Dashboard')
@section('crumb', 'Dashboard')
@section('module', 'Modul Dashboard')

@php
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $namaBulan = ['01'=>'Jan','02'=>'Feb','03'=>'Mar','04'=>'Apr','05'=>'Mei','06'=>'Jun',
                  '07'=>'Jul','08'=>'Agu','09'=>'Sep','10'=>'Okt','11'=>'Nov','12'=>'Des'];
    $labelStatus = [
        'menunggu_verifikasi' => ['Menunggu verifikasi', 'warn'],
        'menunggu_pembayaran' => ['Menunggu pembayaran', 'warn'],
        'diproses'            => ['Diproses', 'info'],
        'siap_dikirim'        => ['Siap dikirim', 'info'],
        'selesai'             => ['Selesai', 'ok'],
        'ditolak'             => ['Ditolak', 'bad'],
        'dibatalkan'          => ['Dibatalkan', 'bad'],
    ];
@endphp

@section('content')
<div class="adm-head">
    <h1>Dashboard Admin</h1>
    <p>Ringkasan penjualan dan operasional toko Savitri Shop.</p>
</div>

<div class="stats">
    <div class="stat-card"><small>Total Pesanan</small><strong>{{ number_format($totalPesanan, 0, ',', '.') }}</strong><span>Seluruh transaksi</span></div>
    <div class="stat-card"><small>Menunggu Verifikasi</small><strong>{{ $menungguVerifikasi }}</strong><span>Perlu ditinjau admin</span></div>
    <div class="stat-card"><small>Pembayaran Berhasil</small><strong>{{ $bayarBerhasil }}</strong><span>dari {{ $bayarTotal }} pembayaran &middot; {{ $rp($nilaiBayar) }}</span></div>
    <div class="stat-card"><small>Produksi Berlangsung</small><strong>{{ $produksiBerlangsung }}</strong><span>Pesanan custom diproses</span></div>
    <div class="stat-card"><small>Menunggu Kirim</small><strong>{{ $menungguKirim }}</strong><span>Siap dikemas dan dikirim</span></div>
    <div class="stat-card"><small>Total Penjualan</small><strong>{{ $rp($totalPenjualan) }}</strong><span>Pesanan lunas</span></div>
</div>

<section class="panel">
    <div class="panel__head">
        <h2>Penjualan per Bulan</h2>
        <small>Nilai aktual pesanan lunas</small>
    </div>
    <div class="panel__body">
        @if ($perBulan->isEmpty())
            <div class="empty">Belum ada data penjualan.</div>
        @else
            <div class="bars">
                @foreach ($perBulan as $b)
                    @php
                        [$thn, $bln] = explode('-', $b->bulan);
                        $tinggi = $maks > 0 ? max(2, round(((float) $b->total / $maks) * 150)) : 2;
                    @endphp
                    <div class="bar">
                        <div class="bar__val">{{ $rp($b->total) }}</div>
                        <div class="bar__fill" style="height: {{ $tinggi }}px"></div>
                        <div class="bar__lbl">{{ $namaBulan[$bln] ?? $bln }} {{ substr($thn, 2) }}</div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>

<section class="panel">
    <div class="panel__head">
        <h2>Pesanan Terbaru</h2>
        <small>6 transaksi terakhir</small>
    </div>
    <div class="tbl-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Kode Pesanan</th>
                    <th>Pelanggan</th>
                    <th>Tanggal</th>
                    <th class="num">Total</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pesananTerbaru as $p)
                    @php [$teks, $warna] = $labelStatus[$p->status_pesanan] ?? [$p->status_pesanan, 'neutral']; @endphp
                    <tr>
                        <td><strong>{{ $p->kode_pesanan }}</strong></td>
                        <td>{{ $p->user->nama ?? '-' }}</td>
                        <td>{{ $p->tanggal_pesan->format('d M Y') }}</td>
                        <td class="num">{{ $rp($p->total_bayar) }}</td>
                        <td><span class="badge badge--{{ $warna }}">{{ $teks }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">Belum ada pesanan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection