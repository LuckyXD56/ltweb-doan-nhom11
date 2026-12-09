<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GiaoDichThanhToan extends Model
{
    protected $table = 'giao_dich_thanh_toan';

    protected $fillable = [
        'hoa_don_id',
        'txn_ref',
        'provider',
        'amount',
        'bank_code',
        'provider_txn_no',
        'response_code',
        'status',
        'raw_payload',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(HoaDon::class, 'hoa_don_id');
    }
}
