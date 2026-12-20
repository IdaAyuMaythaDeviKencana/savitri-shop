<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RajaOngkirService
{
    private function http()
    {
        $key = config('services.rajaongkir.key');
        if (! $key) {
            throw new \RuntimeException('API key RajaOngkir belum diatur.');
        }

        return Http::withHeaders(['key' => $key])
            ->baseUrl(rtrim(config('services.rajaongkir.base_url'), '/'))
            ->acceptJson()
            ->timeout(8);
    }

    /** Cari lokasi tujuan. Hasil sukses disimpan 24 jam. */
    public function cariLokasi(string $kata): array
    {
        $kata = trim(mb_strtolower($kata));

        return Cache::remember('ro:lokasi:' . md5($kata), 86400, function () use ($kata) {
            $res = $this->http()->get('destination/domestic-destination', [
                'search' => $kata, 'limit' => 10, 'offset' => 0,
            ]);

            if ($res->status() === 404) {
                return [];
            }
            if (! $res->successful()) {
                Log::warning('RajaOngkir lokasi gagal', ['status' => $res->status()]);
                throw new \RuntimeException('Layanan lokasi sedang bermasalah.');
            }

            return collect($res->json('data') ?? [])->map(fn ($d) => [
                'id'       => (int) $d['id'],
                'label'    => (string) ($d['label'] ?? ''),
                'provinsi' => (string) ($d['province_name'] ?? ''),
                'kota'     => (string) ($d['city_name'] ?? ''),
                'kecamatan' => (string) ($d['district_name'] ?? ''),
                'kelurahan' => (string) ($d['subdistrict_name'] ?? ''),
                'kode_pos' => (string) ($d['zip_code'] ?? ''),
            ])->all();
        });
    }

    /** Hitung ongkir ke satu lokasi. Tidak di-cache. Mengembalikan daftar layanan. */
    public function hitungOngkir(int $tujuan, int $berat): array
    {
        $origin = config('services.rajaongkir.origin');
        if (! $origin) {
            throw new \RuntimeException('Lokasi asal toko belum diatur.');
        }
        if ($berat < 1) {
            throw new \InvalidArgumentException('Berat tidak valid.');
        }

        $res = $this->http()->asForm()->post('calculate/domestic-cost', [
            'origin'      => (int) $origin,
            'destination' => $tujuan,
            'weight'      => $berat,
            'courier'     => config('services.rajaongkir.courier', 'jnt'),
            'price'       => 'lowest',
        ]);

        if (! $res->successful()) {
            Log::warning('RajaOngkir ongkir gagal', ['status' => $res->status(), 'pesan' => $res->json('meta.message')]);
            throw new \RuntimeException('Ongkos kirim tidak dapat dihitung untuk tujuan ini.');
        }

        return collect($res->json('data') ?? [])
            ->filter(fn ($d) => isset($d['cost']) && is_numeric($d['cost']))
            ->map(fn ($d) => [
                'kurir'     => (string) ($d['name'] ?? 'J&T'),
                'kode'      => (string) ($d['code'] ?? ''),
                'layanan'   => (string) ($d['service'] ?? ''),
                'deskripsi' => (string) ($d['description'] ?? ''),
                'biaya'     => (int) $d['cost'],
                'etd'       => (string) ($d['etd'] ?? ''),
            ])
            ->values()
            ->all();
    }

    public function beratKeranjang(int $jumlahItem): int
    {
        return max(1, $jumlahItem) * max(1, (int) config('services.rajaongkir.berat', 500));
    }
}