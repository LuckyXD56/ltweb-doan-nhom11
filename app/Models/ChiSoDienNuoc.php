<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChiSoDienNuoc extends Model
{
    protected $table = 'chi_so_dien_nuoc';

    protected $fillable = [
        'phong_tro_id',
        'hop_dong_id',
        'thang',
        'nam',
        'electric_old',
        'electric_new',
        'water_old',
        'water_new',
        'recorded_by',
    ];

    public function room(): BelongsTo
    {
        return $this->belongsTo(PhongTro::class, 'phong_tro_id');
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(HopDong::class, 'hop_dong_id');
    }
}
