<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuCo extends Model
{
    protected $table = 'su_co';

    protected $fillable = [
        'phong_tro_id',
        'khu_tro_id',
        'sinh_vien_id',
        'title',
        'description',
        'image_path',
        'priority',
        'status',
        'manager_note',
    ];

    public function room(): BelongsTo
    {
        return $this->belongsTo(PhongTro::class, 'phong_tro_id');
    }

    public function motel(): BelongsTo
    {
        return $this->belongsTo(KhuTro::class, 'khu_tro_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sinh_vien_id');
    }
}
