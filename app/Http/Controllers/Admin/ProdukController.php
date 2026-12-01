<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BahanKain;
use App\Models\Kategori;
use App\Models\Produk;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProdukController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('tab') === 'kain' ? 'kain' : 'kebaya';
        $q = is_string($request->query('q')) ? trim(mb_substr($request->query('q'), 0, 100)) : '';

        $kategori = Kategori::orderBy('id_kategori')->get();
        $jenisKain = BahanKain::select('jenis_kain')->distinct()->orderBy('jenis_kain')->pluck('jenis_kain');

        if ($tab === 'kebaya') {
            $items = Produk::with('kategori')
                ->when($q !== '', fn ($w) => $w->where(function ($x) use ($q) {
                    $x->where('nama_produk', 'like', '%' . $q . '%')
                      ->orWhere('kode_produk', 'like', '%' . $q . '%');
                }))
                ->when($request->integer('kategori') > 0, fn ($w) => $w->where('id_kategori', $request->integer('kategori')))
                ->orderBy('id_produk')
                ->paginate(10)
                ->withQueryString();
        } else {
            $jenis = is_string($request->query('jenis')) ? $request->query('jenis') : '';
            $items = BahanKain::query()
                ->when($q !== '', fn ($w) => $w->where(function ($x) use ($q) {
                    $x->where('nama_kain', 'like', '%' . $q . '%')
                      ->orWhere('kode_kain', 'like', '%' . $q . '%');
                }))
                ->when($jenis !== '', fn ($w) => $w->where('jenis_kain', $jenis))
                ->orderBy('id_kain')
                ->paginate(10)
                ->withQueryString();
        }

        $stat = [
            'kebaya' => Produk::where('is_aktif', true)->count(),
            'kain'   => BahanKain::where('is_aktif', true)->count(),
            'habis'  => Produk::where('stok', '<=', 0)->count() + BahanKain::where('stok_meter', '<=', 0)->count(),
        ];

        return view('admin.produk.index', compact('tab', 'q', 'items', 'kategori', 'jenisKain', 'stat'));
    }

    public function create(): View
    {
        return view('admin.produk.create', [
            'kategori' => Kategori::orderBy('id_kategori')->get(),
            'ukuran'   => ['S', 'M', 'L', 'XL', 'XXL', 'XXXL'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_kategori'      => ['required', 'integer', 'exists:kategori,id_kategori'],
            'kode_produk'      => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9\-]+$/', 'unique:produk,kode_produk'],
            'nama_produk'      => ['required', 'string', 'max:150'],
            'deskripsi'        => ['required', 'string', 'max:2000'],
            'harga'            => ['required', 'integer', 'min:1000', 'max:100000000'],
            'ukuran'           => ['required', 'in:S,M,L,XL,XXL,XXXL'],
            'stok'             => ['required', 'integer', 'min:0', 'max:9999'],
            'foto'             => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'alt_foto'         => ['nullable', 'string', 'max:255'],
            'meta_title'       => ['nullable', 'string', 'max:60'],
            'meta_description' => ['nullable', 'string', 'max:160'],
            'is_aktif'         => ['required', 'boolean'],
        ]);

        $slug = Str::slug($data['nama_produk'] . ' ' . $data['kode_produk']);
        $file = $request->file('foto');
        $fotoPath = $file
            ? 'produk/' . $slug . '.' . $file->guessExtension()
            : 'produk/default.jpg';

        $record = [
            'id_kategori'      => $data['id_kategori'],
            'kode_produk'      => $data['kode_produk'],
            'nama_produk'      => $data['nama_produk'],
            'slug'             => $slug,
            'deskripsi'        => $data['deskripsi'],
            'harga'            => $data['harga'],
            'ukuran'           => $data['ukuran'],
            'stok'             => $data['stok'],
            'foto_utama'       => $fotoPath,
            'alt_foto'         => $data['alt_foto'] ?: $data['nama_produk'] . ' Savitri Shop',
            'meta_title'       => $data['meta_title'] ?: Str::limit($data['nama_produk'] . ' | Savitri Shop', 60, ''),
            'meta_description' => $data['meta_description'] ?: Str::limit(
                $data['nama_produk'] . ', kebaya pilihan Savitri Shop untuk berbagai acara. Tersedia ukuran ' . $data['ukuran'] . '.',
                160, ''
            ),
            'is_aktif'         => (bool) $data['is_aktif'],
        ];

        try {
            DB::transaction(function () use ($record, $file) {
                Produk::create($record);
                if ($file) {
                    $file->move(public_path('images/produk'), basename($record['foto_utama']));
                }
            });
        } catch (QueryException $e) {
            // 1062 = duplikat pada kolom UNIQUE (kode_produk atau slug)
            if (($e->errorInfo[1] ?? null) === 1062) {
                return back()->withInput()->withErrors(['kode_produk' => 'Kode produk atau nama dengan kode ini sudah ada.']);
            }
            throw $e;
        }

        return redirect()->route('admin.produk.index')->with('status', 'Produk "' . $data['nama_produk'] . '" berhasil ditambahkan.');
    }
}