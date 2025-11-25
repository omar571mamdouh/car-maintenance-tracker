<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id','maintenance_id','maintenance_ids',
        'amount_cents','currency','paymob_order_id',
        'paymob_payment_token','iframe_id','status','raw_response'
    ];

    protected $casts = [
        'maintenance_ids' => 'array',
        'raw_response' => 'array',
    ];

    public function maintenance()
    {
        return $this->belongsTo(\App\Models\MaintenanceRecord::class, 'maintenance_id');
    }
}
