<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class TienIch extends Model
{
    protected $table = 'tien_ich';

    protected $fillable = ['name', 'slug', 'icon'];

    public function rooms(): BelongsToMany
    {
        return $this->belongsToMany(PhongTro::class, 'phong_tien_ich', 'tien_ich_id', 'phong_tro_id');
    }
}
