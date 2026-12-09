<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DangNhapSai extends Model
{
    protected $table = 'dang_nhap_sai';

    protected $fillable = [
        'phone',
        'ip_address',
        'attempts',
        'locked_until',
        'last_attempt_at',
    ];

    protected function casts(): array
    {
        return [
            'locked_until' => 'datetime',
            'last_attempt_at' => 'datetime',
        ];
    }
}
