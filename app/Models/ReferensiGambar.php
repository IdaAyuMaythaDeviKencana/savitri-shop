<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferensiGambar extends Model
{
    protected $table = 'referensi_gambar';
    protected $primaryKey = 'id_referensi';

    protected $fillable = ['id_detail_custom', 'path_gambar'];

    public function detailCustom(): BelongsTo
    {
        return $this->belongsTo(DetailCustom::class, 'id_detail_custom', 'id_detail_custom');
    }
}