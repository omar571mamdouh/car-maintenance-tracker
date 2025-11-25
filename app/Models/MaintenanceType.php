<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MaintenanceType extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'description', 'interval_km', 'interval_days'
    ];

    // العلاقة مع سجلات الصيانة
    public function maintenanceRecords()
    {
        return $this->hasMany(MaintenanceRecord::class, 'type_id');
    }

    // العلاقة مع الصيانة القادمة
    public function upcomingMaintenances()
    {
        return $this->hasMany(UpcomingMaintenance::class, 'type_id');
    }
}
