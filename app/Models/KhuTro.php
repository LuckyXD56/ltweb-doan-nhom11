<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KhuTro extends Model
{
    protected $table = 'khu_tro';

    protected $fillable = [
        'chu_tro_id',
        'quan_ly_id',
        'khu_vuc_id',
        'name',
        'address',
        'search_text',
        'latitude',
        'longitude',
        'distance_to_school_km',
        'description',
        'is_approved',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'distance_to_school_km' => 'float',
            'is_approved' => 'boolean',
        ];
    }

    public function landlord(): BelongsTo
    {
        return $this->belongsTo(User::class, 'chu_tro_id');
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'quan_ly_id');
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(KhuVuc::class, 'khu_vuc_id');
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(PhongTro::class, 'khu_tro_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(DanhGiaKhuTro::class, 'khu_tro_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(HoaDon::class, 'khu_tro_id');
    }

    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        return match ($user->role) {
            'admin' => $query,
            'chu_tro' => $query->where('chu_tro_id', $user->id),
            'quan_ly' => $query->where('quan_ly_id', $user->id),
            default => $query->whereRaw('1 = 0'),
        };
    }

    public function isAccessibleBy(User $user): bool
    {
        return match ($user->role) {
            'admin' => true,
            'chu_tro' => (int) $this->chu_tro_id === (int) $user->id,
            'quan_ly' => (int) $this->quan_ly_id === (int) $user->id,
            default => false,
        };
    }
}
