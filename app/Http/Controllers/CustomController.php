<?php

namespace App\Http\Controllers;

use App\Models\BahanKain;
use App\Models\Kategori;
use App\Services\EstimasiCustomService;
use App\Services\PesananService;
use App\Services\RajaOngkirService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomController extends Controller
{
    private function hapusBerkas(array $refs): void
    {
        foreach ($refs as $r) {
            if (isset($r['path']) && str_starts_with($r['path'], 'referensi/')) {
                Storage::disk('local')->delete($r['path']);
            }
        }
    }

    private function pilihanUkuran(): array
    {
        return array_merge(array_keys(config('custom.ukuran_standar')), ['custom']);
    }

    public function create(Request $request): View
    {
        $draft = $request->session()->get('custom_draft', []);
        $kain = BahanKain::where('is_aktif', true)
            ->where('stok_meter', '>=', min(config('custom.kebutuhan_kain')))
            ->orderBy('jenis_kain')->orderBy('id_kain')->get();

        $pilih = (int) $request->query('kain', $draft['id_kain'] ?? 0);

        return view('custom.form', [
            'kain'        => $kain,
            'kainDipilih' => $kain->firstWhere('id_kain', $pilih)?->id_kain,
            'kategori'    => Kategori::orderBy('id_kategori')->get(),
            'draft'       => $draft,
        ]);
    }

    /** Perhitungan estimasi langsung untuk form. Rumusnya hanya ada di server. */
    public function estimasi(Request $request, EstimasiCustomService $e): JsonResponse
    {
        $d = $request->validate([
            'id_kain'        => ['nullable', 'integer'],
            'pilihan_ukuran' => ['required', Rule::in($this->pilihanUkuran())],
            'lingkar_dada'   => ['nullable', 'numeric', 'between:0,300'],
            'payet'          => ['required', Rule::in(['tanpa', 'tabur', 'full'])],
            'kompleks'       => ['nullable', 'boolean'],
        ]);

        if ($d['pilihan_ukuran'] === 'custom' && empty($d['lingkar_dada'])) {
            return response()->json(['butuh_dada' => true]);
        }

        $kel = $e->kelompok($d['pilihan_ukuran'], isset($d['lingkar_dada']) ? (float) $d['lingkar_dada'] : null);
        $out = ['kebutuhan' => $e->kebutuhan($kel), 'min' => null, 'max' => null, 'nilai' => null];

        $kain = ! empty($d['id_kain']) ? BahanKain::where('is_aktif', true)->find($d['id_kain']) : null;
        if ($kain) {
            $out = array_merge($out, Arr::only($e->hitung($kain, $kel, $d['payet'], (bool) ($d['kompleks'] ?? false)), ['min', 'max', 'nilai']));
        }

        return response()->json($out);
    }

    public function simpan(Request $request, EstimasiCustomService $e): RedirectResponse
    {
        $rules = [
            'id_kain'        => ['required', 'integer'],
            'id_kategori'    => ['required', Rule::in(Kategori::pluck('id_kategori')->all())],
            'model'          => ['required', Rule::in(config('custom.model'))],
            'bentuk_kerah'   => ['required', Rule::in(array_keys(config('custom.kerah')))],
            'pilihan_ukuran' => ['required', Rule::in($this->pilihanUkuran())],
            'payet'          => ['required', Rule::in(['tanpa', 'tabur', 'full'])],
            'kompleks'       => ['nullable', 'boolean'],
            'catatan_custom' => ['nullable', 'string', 'max:400'],
            'referensi'      => ['nullable', 'array', 'max:2'],
            'referensi.*'    => ['image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ];
        $nama = [];
        $custom = $request->input('pilihan_ukuran') === 'custom';
        if ($custom) {
            foreach (config('custom.ukuran_custom') as $k => [$label, $min, $max, $wajib]) {
                $rules["ukur.$k"] = [$wajib ? 'required' : 'nullable', 'numeric', "between:$min,$max"];
                $nama["ukur.$k"] = mb_strtolower($label);
            }
        }

        $data = $request->validate($rules, [
            'id_kain.required'        => 'Pilih kain terlebih dahulu.',
            'pilihan_ukuran.required' => 'Pilih ukuran.',
            'referensi.max'           => 'Maksimal 2 foto referensi.',
            'referensi.*.image'       => 'Berkas referensi harus berupa gambar.',
            'referensi.*.mimes'       => 'Format foto harus JPG atau PNG.',
            'referensi.*.max'         => 'Ukuran tiap foto maksimal 5 MB.',
            'referensi.*.uploaded'    => 'Foto gagal diunggah. Ukurannya terlalu besar atau koneksi terputus.',
        ], $nama);

        // Data ukuran tubuh (JSON)
        $ukuran = ['metode' => $custom ? 'custom' : 'standar'];
        if (! $custom) {
            $ukuran['ukuran'] = $data['pilihan_ukuran'];
            $ukuran['lingkar_dada'] = config('custom.ukuran_standar')[$data['pilihan_ukuran']];
        } else {
            foreach (array_keys(config('custom.ukuran_custom')) as $k) {
                $v = $request->input("ukur.$k");
                if ($v !== null && $v !== '') {
                    $f = (float) $v;
                    $ukuran[$k] = floor($f) == $f ? (int) $f : $f;
                }
            }
        }

        $kel = $e->kelompok($data['pilihan_ukuran'], (float) ($ukuran['lingkar_dada'] ?? 0));
        $kebutuhan = $e->kebutuhan($kel);
        $kain = BahanKain::where('is_aktif', true)->find($data['id_kain']);
        if (! $kain || (float) $kain->stok_meter < $kebutuhan) {
            return back()->withInput()->withErrors(['id_kain' => 'Kain ini tidak cukup untuk ukuran yang dipilih (butuh ' . rtrim(rtrim(number_format($kebutuhan, 2, ',', ''), '0'), ',') . ' meter). Pilih kain lain.']);
        }

        // Foto referensi disimpan privat (tidak dapat dibuka lewat URL publik)
        $lama = $request->session()->get('custom_draft.refs', []);
        $refs = $lama;
        $files = array_filter((array) $request->file('referensi', []));
        if ($files) {
            $this->hapusBerkas($lama);
            $refs = [];
            foreach ($files as $f) {
                $path = $f->storeAs('referensi', Str::uuid() . '.' . $f->guessExtension(), 'local');
                $refs[] = ['path' => $path, 'nama' => mb_substr($f->getClientOriginalName(), 0, 80), 'kb' => (int) round($f->getSize() / 1024)];
            }
        } elseif ($request->boolean('hapus_referensi')) {
            $this->hapusBerkas($lama);
            $refs = [];
        }

        $request->session()->put('custom_draft', [
            'id_kain'        => (int) $kain->id_kain,
            'id_kategori'    => (int) $data['id_kategori'],
            'model'          => $data['model'],
            'bentuk_kerah'   => $data['bentuk_kerah'],
            'pilihan_ukuran' => $data['pilihan_ukuran'],
            'payet'          => $data['payet'],
            'kompleks'       => $data['payet'] === 'tanpa' && $request->boolean('kompleks'),
            'ukuran_tubuh'   => $ukuran,
            'catatan_custom' => $data['catatan_custom'] ?? null,
            'refs'           => $refs,
        ]);

        return redirect()->route('custom.konfirmasi');
    }

    public function konfirmasi(Request $request, EstimasiCustomService $e): View|RedirectResponse
    {
        $d = $request->session()->get('custom_draft');
        if (! $d) {
            return redirect()->route('custom.create');
        }

        $kel = $e->kelompok($d['pilihan_ukuran'], (float) ($d['ukuran_tubuh']['lingkar_dada'] ?? 0));
        $kain = BahanKain::where('is_aktif', true)->find($d['id_kain']);
        if (! $kain || (float) $kain->stok_meter < $e->kebutuhan($kel)) {
            return redirect()->route('custom.create')->with('status', 'Kain yang Anda pilih sudah tidak tersedia. Silakan pilih kain lain.');
        }

        $est = $e->hitung($kain, $kel, $d['payet'], $d['kompleks']);

        return view('custom.konfirmasi', [
            'd' => $d, 'kain' => $kain, 'kategori' => Kategori::find($d['id_kategori']),
            'kebutuhan' => $est['kebutuhan'], 'estimasi' => $est['nilai'], 'est' => $est,
            'user' => $request->user(),
        ]);
    }

    public function buat(Request $request, PesananService $layanan, RajaOngkirService $ro): RedirectResponse
    {
        $d = $request->session()->get('custom_draft');
        if (! $d) {
            return redirect()->route('custom.create');
        }

        $data = $request->validate([
            'nama_penerima'       => ['required', 'string', 'max:100'],
            'no_telepon_penerima' => ['required', 'string', 'max:20', 'regex:/^[0-9+]{8,20}$/'],
            'alamat_tujuan'       => ['required', 'string', 'max:500'],
            'id_tujuan'           => ['required', 'integer'],
            'layanan'             => ['required', 'string', 'max:50'],
        ], [
            'id_tujuan.required' => 'Cari dan pilih lokasi tujuan.',
            'layanan.required'   => 'Pilih layanan pengiriman.',
        ]);

        $lokasi = $request->session()->get('lokasi_hasil.' . $data['id_tujuan']);
        if (! $lokasi) {
            return back()->withInput()->withErrors(['id_tujuan' => 'Lokasi tidak valid. Cari dan pilih ulang lokasi tujuan.']);
        }

        $berat = $ro->beratKeranjang(1);
        try {
            $pilihan = collect($ro->hitungOngkir((int) $data['id_tujuan'], $berat))->firstWhere('layanan', $data['layanan']);
        } catch (\Throwable $e) {
            return back()->withInput()->withErrors(['layanan' => 'Ongkir belum dapat dihitung saat ini. Silakan coba lagi.']);
        }
        if (! $pilihan) {
            return back()->withInput()->withErrors(['layanan' => 'Layanan tidak tersedia. Pilih layanan lain.']);
        }

        try {
            $pesanan = $layanan->buatCustom(
                $request->user(), $d,
                ['nama' => $data['nama_penerima'], 'telepon' => $data['no_telepon_penerima'], 'alamat' => $data['alamat_tujuan']],
                $lokasi,
                ['biaya' => $pilihan['biaya'], 'layanan' => $pilihan['layanan'], 'berat' => $berat]
            );
        } catch (\DomainException $e) {
            return redirect()->route('custom.create')->with('status', $e->getMessage());
        }

        $request->session()->forget('custom_draft');

        return redirect()->route('checkout.selesai', $pesanan);
    }
}