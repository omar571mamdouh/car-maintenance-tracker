<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;  // ← ده اللي ناقص

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens;  // ← ضيف HasApiTokens هنا

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'profile_image',
        'role'
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',  // Laravel 11+ automatic hashing
        ];
    }

    // العلاقة مع السيارات
    public function cars()
    {
        return $this->hasMany(Car::class);
    }

    // العلاقة مع الإشعارات
    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }
}