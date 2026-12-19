<?php

namespace App\Http\Controllers;

use App\Models\BahanKain;
use App\Models\Kategori;
use App\Models\Produk;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KatalogController extends Controller
{
    private const URUTAN = [
        'terbaru' => 'Terbaru',
        'termurah' => 'Harga terendah',
        'termahal' => 'Harga tertinggi',
        'nama' => 'Nama A-Z',
    ];
    private const UKURAN = ['S', 'M', 'L', 'XL', 'XXL', 'XXXL'];
    private const PER_HALAMAN = 12;

    public function kebaya(Request $request): View
    {
        $q = $this->bersih($request->query('q'));
        $like = $this->escapeLike($q);
        $urut = $this->urutan($request->query('urut'));
        $tersedia = $request->boolean('tersedia');

        $kategori = Kategori::orderBy('id_kategori')->get();
        $slugKategori = is_string($request->query('kategori')) ? $request->query('kategori') : '';
        $kategoriDipilih = $slugKategori !== '' ? $kategori->firstWhere('slug', $slugKategori) : null;

        $ukuranAda = Produk::where('is_aktif', true)->distinct()->pluck('ukuran')->all();
        $daftarUkuran = array_values(array_intersect(self::UKURAN, $ukuranAda));
        $ukuran = is_string($request->query('ukuran')) && in_array($request->query('ukuran'), $daftarUkuran, true)
            ? $request->query('ukuran') : '';

        $query = Produk::with('kategori')
            ->where('is_aktif', true)
            ->when($q !== '', fn ($w) => $w->where(function ($x) use ($like) {
                $x->where('nama_produk', 'like', '%' . $like . '%')
                  ->orWhere('kode_produk', 'like', '%' . $like . '%');
            }))
            ->when($kategoriDipilih, fn ($w) => $w->where('id_kategori', $kategoriDipilih->id_kategori))
            ->when($ukuran !== '', fn ($w) => $w->where('ukuran', $ukuran))
            ->when($tersedia, fn ($w) => $w->where('stok', '>', 0))
            ->orderByRaw('(stok > 0) DESC');

        match ($urut) {
            'termurah' => $query->orderBy('harga')->orderBy('id_produk'),
            'termahal' => $query->orderByDesc('harga')->orderBy('id_produk'),
            'nama'     => $query->orderBy('nama_produk')->orderBy('id_produk'),
            default    => $query->orderByDesc('id_produk'),
        };

        return view('katalog.kebaya', [
            'items'        => $query->paginate(self::PER_HALAMAN)->withQueryString(),
            'kategori'     => $kategori,
            'daftarUkuran' => $daftarUkuran,
            'daftarUrut'   => self::URUTAN,
            'q'            => $q,
            'slugKategori' => $kategoriDipilih->slug ?? '',
            'ukuran'       => $ukuran,
            'urut'         => $urut,
            'tersedia'     => $tersedia,
            'adaFilter'    => $q !== '' || $kategoriDipilih || $ukuran !== '' || $tersedia || $urut !== 'terbaru',
        ]);
    }

    public function show(string $slug): View
    {
        $produk = Produk::with('kategori')
            ->where('slug', $slug)
            ->where('is_aktif', true)
            ->firstOrFail();

        $serupa = Produk::with('kategori')
            ->where('is_aktif', true)
            ->where('stok', '>', 0)
            ->where('id_kategori', $produk->id_kategori)
            ->where('id_produk', '<>', $produk->id_produk)
            ->orderByDesc('id_produk')
            ->limit(4)
            ->get();

        return view('katalog.detail', compact('produk', 'serupa'));
    }

    public function kain(Request $request): View
    {
        $q = $this->bersih($request->query('q'));
        $like = $this->escapeLike($q);
        $urut = $this->urutan($request->query('urut'));
        $tersedia = $request->boolean('tersedia');

        $daftarJenis = BahanKain::where('is_aktif', true)->distinct()->orderBy('jenis_kain')->pluck('jenis_kain')->all();
        $jenis = is_string($request->query('jenis')) && in_array($request->query('jenis'), $daftarJenis, true)
            ? $request->query('jenis') : '';

        $query = BahanKain::where('is_aktif', true)
            ->when($q !== '', fn ($w) => $w->where(function ($x) use ($like) {
                $x->where('nama_kain', 'like', '%' . $like . '%')
                  ->orWhere('kode_kain', 'like', '%' . $like . '%');
            }))
            ->when($jenis !== '', fn ($w) => $w->where('jenis_kain', $jenis))
            ->when($tersedia, fn ($w) => $w->where('stok_meter', '>', 0))
            ->orderByRaw('(stok_meter > 0) DESC');

        match ($urut) {
            'termurah' => $query->orderBy('harga_per_meter')->orderBy('id_kain'),
            'termahal' => $query->orderByDesc('harga_per_meter')->orderBy('id_kain'),
            'nama'     => $query->orderBy('nama_kain')->orderBy('id_kain'),
            default    => $query->orderByDesc('id_kain'),
        };

        return view('katalog.kain', [
            'items'       => $query->paginate(self::PER_HALAMAN)->withQueryString(),
            'daftarJenis' => $daftarJenis,
            'daftarUrut'  => self::URUTAN,
            'q'           => $q,
            'jenis'       => $jenis,
            'urut'        => $urut,
            'tersedia'    => $tersedia,
            'adaFilter'   => $q !== '' || $jenis !== '' || $tersedia || $urut !== 'terbaru',
        ]);
    }

    private function bersih(mixed $v): string
    {
        return is_string($v) ? trim(mb_substr($v, 0, 100)) : '';
    }

    private function escapeLike(string $v): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $v);
    }

    private function urutan(mixed $v): string
    {
        return is_string($v) && array_key_exists($v, self::URUTAN) ? $v : 'terbaru';
    }
}