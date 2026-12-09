<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HopDong extends Model
{
    protected $table = 'hop_dong';

    protected $fillable = [
        'phong_tro_id',
        'sinh_vien_id',
        'start_date',
        'end_date',
        'deposit',
        'monthly_rent',
        'electric_price',
        'water_price',
        'water_calc_type',
        'service_fee',
        'num_occupants',
        'initial_electric_index',
        'initial_water_index',
        'student_cccd',
        'note',
        'status',
        'active_flag',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(PhongTro::class, 'phong_tro_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sinh_vien_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(HoaDon::class, 'hop_dong_id');
    }

    public function meterReadings(): HasMany
    {
        return $this->hasMany(ChiSoDienNuoc::class, 'hop_dong_id');
    }
}
