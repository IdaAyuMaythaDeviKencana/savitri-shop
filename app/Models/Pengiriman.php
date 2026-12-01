<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pengiriman extends Model
{
    protected $table = 'pengiriman';
    protected $primaryKey = 'id_pengiriman';

    protected $fillable = [
        'id_pesanan', 'nama_penerima', 'no_telepon_penerima', 'alamat_tujuan',
        'kota_tujuan', 'provinsi_tujuan', 'kode_pos', 'id_area_tujuan',
        'berat_total', 'biaya_ongkir', 'ekspedisi', 'layanan_ekspedisi',
        'status_pengiriman', 'nomor_resi', 'tanggal_kirim',
    ];

    protected function casts(): array
    {
        return [
            'berat_total' => 'integer',
            'biaya_ongkir' => 'integer',
            'tanggal_kirim' => 'date',
        ];
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan', 'id_pesanan');
    }
}