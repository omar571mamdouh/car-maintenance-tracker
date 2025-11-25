<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Car extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'name', 'model', 'year', 'plate_number', 'image', 'mileage'
    ];

    // العلاقة مع المستخدم
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // العلاقة مع سجلات الصيانة
    public function maintenanceRecords()
    {
        return $this->hasMany(MaintenanceRecord::class);
    }

    // العلاقة مع الصيانة القادمة
    public function upcomingMaintenances()
    {
        return $this->hasMany(UpcomingMaintenance::class);
    }
}
