<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class Keranjang extends Model
{
    protected $table = 'keranjang';
    protected $primaryKey = 'id_keranjang';

    /** ID produk yang dipilih untuk checkout, disaring terhadap keranjang akun yang login. */
    public static function idTerpilih(Request $request): array
    {
        $dipilih = array_map('intval', (array) $request->session()->get('checkout_ids', []));
        if (! $dipilih) {
            return [];
        }

        return self::where('id_user', $request->user()->id_user)
            ->whereIn('id_produk', $dipilih)
            ->pluck('id_produk')
            ->map(fn ($v) => (int) $v)
            ->all();
    }
}