<?php

namespace App\Http\Controllers;

use App\Services\RajaOngkirService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OngkirController extends Controller
{
    public function lokasi(Request $request, RajaOngkirService $ro): JsonResponse
    {
        $data = $request->validate([
            'q' => ['required', 'string', 'min:3', 'max:60', 'regex:/^[\pL\pN\s\.\-]+$/u'],
        ]);

        try {
            return response()->json(['data' => $ro->cariLokasi($data['q'])]);
        } catch (\Throwable $e) {
            return response()->json(['pesan' => 'Pencarian lokasi sedang tidak tersedia.'], 503);
        }
    }

    public function hitung(Request $request, RajaOngkirService $ro): JsonResponse
    {
        $data = $request->validate(['tujuan' => ['required', 'integer', 'min:1']]);

        $jumlah = count($request->session()->get('keranjang', []));
        if ($jumlah === 0) {
            return response()->json(['pesan' => 'Keranjang kosong.'], 422);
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