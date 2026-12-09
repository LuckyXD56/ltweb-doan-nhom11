<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LichXemPhong extends Model
{
    protected $table = 'lich_xem_phong';

    protected $fillable = [
        'phong_tro_id',
        'sinh_vien_id',
        'appointment_date',
        'appointment_time',
        'note',
        'status',
    ];

    protected function casts(): array
    {
        return ['appointment_date' => 'date'];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(PhongTro::class, 'phong_tro_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sinh_vien_id');
    }
}
