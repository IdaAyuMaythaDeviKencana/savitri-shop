<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BahanKain extends Model
{
    protected $table = 'bahan_kain';
    protected $primaryKey = 'id_kain';

    protected $fillable = [
        'kode_kain', 'nama_kain', 'jenis_kain', 'warna', 'motif',
        'stok_meter', 'harga_per_meter', 'foto_kain', 'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'stok_meter' => 'decimal:2',
            'harga_per_meter' => 'decimal:2',
            'is_aktif' => 'boolean',
        ];
    }

    public function detailCustom(): HasMany
    {
        return $this->hasMany(DetailCustom::class, 'id_kain', 'id_kain');
    }
}