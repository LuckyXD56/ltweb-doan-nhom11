<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HoaDon extends Model
{
    protected $table = 'hoa_don';

    protected $fillable = [
        'hop_dong_id',
        'phong_tro_id',
        'khu_tro_id',
        'sinh_vien_id',
        'thang',
        'nam',
        'total_amount',
        'status',
        'paid_at',
        'payment_method',
        'note',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'paid_at' => 'datetime',
        ];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(HopDong::class, 'hop_dong_id');
    }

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

    public function items(): HasMany
    {
        return $this->hasMany(ChiTietHoaDon::class, 'hoa_don_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(GiaoDichThanhToan::class, 'hoa_don_id');
    }
}
