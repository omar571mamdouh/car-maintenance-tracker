<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MaintenanceRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'car_id', 'type_id', 'maintenance_date', 'mileage_at_service', 'cost', 'notes', 'attachment'
    ];

    // العلاقة مع السيارة
    public function car()
    {
        return $this->belongsTo(Car::class);
    }

    // العلاقة مع نوع الصيانة
    public function maintenanceType()
    {
        return $this->belongsTo(MaintenanceType::class, 'type_id');
    }

    public function payment()
{
    return $this->belongsTo(\App\Models\Payment::class, 'payment_id');
}

}
