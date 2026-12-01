<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pembayaran extends Model
{
    protected $table = 'pembayaran';
    protected $primaryKey = 'id_pembayaran';

    protected $fillable = [
        'id_pesanan', 'order_id_gateway', 'metode_pembayaran', 'jumlah_bayar',
        'status_transaksi', 'token_pembayaran', 'url_pembayaran',
        'waktu_bayar', 'respons_gateway',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_bayar' => 'integer',
            'waktu_bayar' => 'datetime',
            'respons_gateway' => 'array',
        ];
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan', 'id_pesanan');
    }
}