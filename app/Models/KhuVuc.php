<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KhuVuc extends Model
{
    protected $table = 'khu_vuc';

    protected $fillable = ['name', 'slug'];

    public function motels(): HasMany
    {
        return $this->hasMany(KhuTro::class, 'khu_vuc_id');
    }
}
