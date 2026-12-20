@extends('layouts.site')
@section('title', 'Riwayat Pesanan | Savitri Shop')
@push('styles') <link href="{{ asset('css/katalog.css') }}" rel="stylesheet"> @endpush
@push('head') <meta name="robots" content="noindex, nofollow"> @endpush

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $bln = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $tgl = fn ($d) => $d->format('d') . ' ' . $bln[(int) $d->format('n')] . ' ' . $d->format('Y');
@endphp

<div class="container kt-head"><h1>Riwayat Pesanan</h1><p>Kelola dan pantau seluruh transaksi pembelian Anda.</p></div>
<div class="container">
    <nav class="ps-tabs" aria-label="Filter status">
        @foreach ($tabs as $k => [$label, $n])
            <a href="{{ route('pesanan.index', $k === 'semua' ? [] : ['tab' => $k]) }}" class="ps-tab {{ $tab === $k ? 'is-active' : '' }}">{{ $label }} <span>{{ $n }}</span></a>
        @endforeach
    </nav>

    @forelse ($items as $p)
        @php
            [$teks, $warna] = $labelStatus[$p->status_pesanan] ?? [$p->status_pesanan, 'neutral'];
            $d = $p->detailPesanan->first();
            $lain = $p->detailPesanan->count() - 1;
            $ongkir = $p->pengiriman ? (int) $p->pengiriman->biaya_ongkir : 0;
            $custom = $d && $d->jenis_item === 'custom_kebaya';
        @endphp
        <article class="ps-card">
            <div class="ps-head">
                <span>{{ $tgl($p->tanggal_pesan) }} &middot; <b>{{ $p->kode_pesanan }}</b></span>
                <span class="ps-pill ps-pill--{{ $warna }}">{{ $teks }}</span>
            </div>
            <div class="ps-body">
                <div class="ps-thumb">
                    @if ($d && $d->produk && is_file(public_path('images/' . $d->produk->foto_utama)))
                        <img src="{{ asset('images/' . $d->produk->foto_utama) }}" alt="{{ $d->nama_produk }}" loading="lazy">
                    @else
                        <i class="bi {{ $custom ? 'bi-scissors' : 'bi-bag' }}"></i>
                    @endif
                </div>
                <div class="ps-info">
                    <h3>{{ $d->nama_produk ?? '-' }}</h3>
                    <small>
                        {{ $custom ? 'Kebaya custom' : 'Ukuran ' . ($d->ukuran_standar ?? '-') }}
                        &middot; {{ $d->jumlah ?? 1 }} pcs &times; {{ $rp($d->harga_satuan ?? 0) }}
                    </small>
                    @if ($lain > 0) <div class="ps-more">dan {{ $lain }} produk lainnya</div> @endif
                    @if ($p->status_pesanan === 'menunggu_verifikasi')
                        <div class="ps-more" style="margin-top:6px">Pesanan sedang diverifikasi admin.</div>
                    @elseif ($p->status_pesanan === 'ditolak')
                        <div class="ps-more" style="margin-top:6px">Alasan: {{ $p->catatan_verifikasi ?: '-' }}</div>
                    @endif
                </div>
            </div>
            <div class="ps-foot">
                <div class="ps-total">
                    <small>{{ $p->status_pesanan === 'menunggu_pembayaran' ? 'Total tagihan' : 'Total pembayaran' }}{{ $ongkir > 0 ? ' (termasuk ongkir)' : '' }}</small>
                    <strong>{{ $rp($p->total_bayar) }}</strong>
                </div>
                <div class="ps-act">
                    <a href="{{ route('pesanan.show', $p->kode_pesanan) }}" class="btn btn--ghost btn--sm">Lihat Detail</a>
                    @if ($p->status_pesanan === 'menunggu_pembayaran')
                        <a href="{{ route('pesanan.show', $p->kode_pesanan) }}#pembayaran" class="btn btn--primary btn--sm">Bayar Sekarang</a>
                    @endif
                </div>
            </div>
        </article>
    @empty
        <div class="ps-empty">Belum ada pesanan pada kategori ini.<br><br><a href="{{ route('katalog.kebaya') }}" class="btn btn--primary btn--sm">Lihat Katalog Kebaya</a></div>
    @endforelse

    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin:18px 0">
        <span class="muted" style="font-size:13px">Menampilkan {{ $items->firstItem() ?? 0 }}&ndash;{{ $items->lastItem() ?? 0 }} dari {{ $items->total() }} pesanan</span>
        {{ $items->links('partials.pagination') }}
    </div>
</div>
@endsection