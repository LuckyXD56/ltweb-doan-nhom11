<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnhPhong extends Model
{
    protected $table = 'anh_phong';

    protected $fillable = ['phong_tro_id', 'image_url', 'is_primary'];

    protected function casts(): array
    {
        return ['is_primary' => 'boolean'];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(PhongTro::class, 'phong_tro_id');
    }
}
