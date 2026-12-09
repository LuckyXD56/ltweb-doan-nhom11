<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'role',
        'fullname',
        'phone',
        'email',
        'password',
        'landlord_id',
        'is_approved',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_approved' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function landlord(): BelongsTo
    {
        return $this->belongsTo(User::class, 'landlord_id');
    }

    public function managers(): HasMany
    {
        return $this->hasMany(User::class, 'landlord_id');
    }

    public function ownedMotels(): HasMany
    {
        return $this->hasMany(KhuTro::class, 'chu_tro_id');
    }

    public function managedMotels(): HasMany
    {
        return $this->hasMany(KhuTro::class, 'quan_ly_id');
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(HopDong::class, 'sinh_vien_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(HoaDon::class, 'sinh_vien_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(LichXemPhong::class, 'sinh_vien_id');
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(SuCo::class, 'sinh_vien_id');
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            'admin' => 'Quản trị viên',
            'chu_tro' => 'Chủ trọ',
            'quan_ly' => 'Quản lý khu trọ',
            'sinh_vien' => 'Sinh viên',
            default => $this->role,
        };
    }

    public function dashboardRoute(): string
    {
        return match ($this->role) {
            'admin' => 'admin.dashboard',
            'chu_tro' => 'landlord.dashboard',
            'quan_ly' => 'manager.dashboard',
            'sinh_vien' => 'student.dashboard',
            default => 'home',
        };
    }
}
