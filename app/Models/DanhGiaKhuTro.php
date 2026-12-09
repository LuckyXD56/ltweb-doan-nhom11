<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DanhGiaKhuTro extends Model
{
    protected $table = 'danh_gia_khu_tro';

    protected $fillable = [
        'khu_tro_id',
        'hop_dong_id',
        'sinh_vien_id',
        'rating',
        'comment',
    ];

    public function motel(): BelongsTo
    {
        return $this->belongsTo(KhuTro::class, 'khu_tro_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sinh_vien_id');
    }
}
