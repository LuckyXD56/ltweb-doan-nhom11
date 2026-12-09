<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PhongTro extends Model
{
    protected $table = 'phong_tro';

    protected $fillable = [
        'khu_tro_id',
        'room_name',
        'search_text',
        'price',
        'area',
        'max_occupants',
        'electric_price',
        'water_price',
        'water_calc_type',
        'service_fee',
        'description',
        'status',
        'is_approved',
    ];

    protected function casts(): array
    {
        return [
            'area' => 'float',
            'is_approved' => 'boolean',
        ];
    }

    public function motel(): BelongsTo
    {
        return $this->belongsTo(KhuTro::class, 'khu_tro_id');
    }

    public function utilities(): BelongsToMany
    {
        return $this->belongsToMany(TienIch::class, 'phong_tien_ich', 'phong_tro_id', 'tien_ich_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(AnhPhong::class, 'phong_tro_id')->orderByDesc('is_primary')->orderBy('id');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(AnhPhong::class, 'phong_tro_id')->orderByDesc('is_primary')->orderBy('id');
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(HopDong::class, 'phong_tro_id');
    }

    public function activeContract(): HasOne
    {
        return $this->hasOne(HopDong::class, 'phong_tro_id')->where('status', 'active');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(LichXemPhong::class, 'phong_tro_id');
    }

    public function meterReadings(): HasMany
    {
        return $this->hasMany(ChiSoDienNuoc::class, 'phong_tro_id');
    }
}
