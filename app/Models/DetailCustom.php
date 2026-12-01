<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DetailCustom extends Model
{
    protected $table = 'detail_custom';
    protected $primaryKey = 'id_detail_custom';

    protected $fillable = [
        'id_detail', 'id_kain', 'id_kategori', 'kebutuhan_kain_per_unit',
        'estimasi_harga', 'model', 'bentuk_kerah', 'metode_ukuran',
        'ukuran_tubuh', 'catatan_custom', 'status_produksi', 'estimasi_selesai',
    ];

    protected function casts(): array
    {
        return [
            'kebutuhan_kain_per_unit' => 'decimal:2',
            'estimasi_harga' => 'decimal:2',
            'ukuran_tubuh' => 'array',
            'estimasi_selesai' => 'date',
        ];
    }

    public function detailPesanan(): BelongsTo
    {
        return $this->belongsTo(DetailPesanan::class, 'id_detail', 'id_detail');
    }

    public function bahanKain(): BelongsTo
    {
        return $this->belongsTo(BahanKain::class, 'id_kain', 'id_kain');
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'id_kategori', 'id_kategori');
    }

    public function referensiGambar(): HasMany
    {
        return $this->hasMany(ReferensiGambar::class, 'id_detail_custom', 'id_detail_custom');
    }
}