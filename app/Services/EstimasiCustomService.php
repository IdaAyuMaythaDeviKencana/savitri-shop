<?php

namespace App\Services;

use App\Models\BahanKain;

class EstimasiCustomService
{
    public function kelompok(string $pilihan, ?float $lingkarDada = null): string
    {
        $std = config('custom.kelompok_standar');
        if (isset($std[$pilihan])) {
            return $std[$pilihan];
        }

        $batas = config('custom.batas_dada');
        $ld = $lingkarDada ?? 0;

        return $ld <= $batas['kecil'] ? 'kecil' : ($ld <= $batas['sedang'] ? 'sedang' : 'besar');
    }

    public function kebutuhan(string $kelompok): float
    {
        return (float) config('custom.kebutuhan_kain')[$kelompok];
    }

    /** @return array{kebutuhan:float,kelompok:string,baris:array,min:int,max:int,nilai:int} */
    public function hitung(BahanKain $kain, string $kelompok, string $payet = 'tanpa', bool $kompleks = false): array
    {
        $c = config('custom.biaya');
        $kebutuhan = $this->kebutuhan($kelompok);
        $kompleks = $kompleks && $payet === 'tanpa'; // kerumitan tidak ditambahkan pada model berpayet

        $hargaKain = (int) round((float) $kain->harga_per_meter * $kebutuhan);
        $baris = [
            ['Kain (' . $this->fmt($kebutuhan) . ' meter)', $hargaKain, $hargaKain],
            ['Biaya jahit', $c['jahit'], $c['jahit']],
            ['Biaya operasional', $c['operasional'], $c['operasional']],
            ['Keuntungan dasar', $c['untung_dasar'][$kelompok], $c['untung_dasar'][$kelompok]],
        ];

        if ($payet !== 'tanpa') {
            $biayaPayet = $c['payet'][$payet][$kelompok];
            $baris[] = [$payet === 'full' ? 'Full payet' : 'Payet tabur', $biayaPayet, $biayaPayet];
            $baris[] = ['Keuntungan tambahan payet', $c['untung_payet'][0], $c['untung_payet'][1]];
        } elseif ($kompleks) {
            $baris[] = ['Kerumitan model', $c['kompleks'][0], $c['kompleks'][1]];
        }

        $min = (int) array_sum(array_column($baris, 1));
        $max = (int) array_sum(array_column($baris, 2));
        $bulat = fn (int $n) => (int) (ceil($n / $c['pembulatan']) * $c['pembulatan']);
        $pilih = match (config('custom.titik_estimasi')) {
            'min'   => $min,
            'tengah' => (int) round(($min + $max) / 2),
            default => $max,
        };

        return [
            'kebutuhan' => $kebutuhan, 'kelompok' => $kelompok, 'baris' => $baris,
            'min' => $bulat($min), 'max' => $bulat($max), 'nilai' => $bulat($pilih),
        ];
    }

    private function fmt(float $n): string
    {
        return rtrim(rtrim(number_format($n, 2, ',', ''), '0'), ',');
    }
}