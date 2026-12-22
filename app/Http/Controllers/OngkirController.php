<?php

namespace App\Http\Controllers;

use App\Services\RajaOngkirService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\Keranjang;

class OngkirController extends Controller
{
    public function lokasi(Request $request, RajaOngkirService $ro): JsonResponse
    {
        $data = $request->validate([
            'q' => ['required', 'string', 'min:3', 'max:60', 'regex:/^[\pL\pN\s\.\-]+$/u'],
        ]);

        try {
            $hasil = $ro->cariLokasi($data['q']);

            $peta = $request->session()->get('lokasi_hasil', []);

            foreach ($hasil as $h) {
                $peta[$h['id']] = $h;
            }

            $request->session()->put(
                'lokasi_hasil',
                array_slice($peta, -60, null, true)
            );

            return response()->json(['data' => $hasil]);

        } catch (\Throwable $e) {
            return response()->json(['pesan' => 'Pencarian lokasi sedang tidak tersedia.'], 503);
        }
    }

    public function hitung(Request $request, RajaOngkirService $ro): JsonResponse
    {
        $data = $request->validate(['tujuan' => ['required', 'integer', 'min:1']]);        if (! $request->session()->has('lokasi_hasil.' . $data['tujuan'])) {
            return response()->json(['pesan' => 'Pilih lokasi dari hasil pencarian.'], 422);
        }

        // Memastikan ID tujuan berasal dari hasil pencarian RajaOngkir.
        if (! $request->session()->has('lokasi_hasil.' . $data['tujuan'])) {
            return response()->json([
                'pesan' => 'Pilih lokasi dari hasil pencarian.'
            ], 422);
        }

        if ($request->input('mode') === 'custom') {
            $jumlah = $request->session()->has('custom_draft') ? 1 : 0;
        } else {
            $jumlah = count(Keranjang::idTerpilih($request));
        }
        if ($jumlah === 0) {
            return response()->json(['pesan' => 'Tidak ada produk yang dipilih.'], 422);
        }

        $berat = $ro->beratKeranjang($jumlah);

        try {
            $layanan = $ro->hitungOngkir((int) $data['tujuan'], $berat);
        } catch (\Throwable $e) {
            return response()->json(['pesan' => $e->getMessage() ?: 'Ongkir tidak dapat dihitung.'], 503);
        }

        if (! $layanan) {
            return response()->json(['pesan' => 'Tidak ada layanan J&T untuk tujuan ini.'], 404);
        }

        return response()->json(['berat' => $berat, 'layanan' => $layanan]);
    }
}