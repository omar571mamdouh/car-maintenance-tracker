<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class UpcomingMaintenance extends Model
{
    use HasFactory;

    protected $table = 'upcoming_maintenance';

    protected $fillable = [
        'car_id',
        'type_id',
        'due_date',              // ✅ محدث من scheduled_date
        'due_mileage',           // ✅ جديد
        'status',
        'priority',              // ✅ جديد
        'last_maintenance_id',   // ✅ جديد
        'reminder_sent',
        'notes'                  // ✅ جديد
    ];

    protected $casts = [
        'due_date' => 'date',
        'reminder_sent' => 'boolean',
    ];

    // ==================== Relationships ====================
    
    /**
     * العلاقة مع السيارة
     */
    public function car()
    {
        return $this->belongsTo(Car::class);
    }

    /**
     * العلاقة مع نوع الصيانة
     */
    public function maintenanceType()
    {
        return $this->belongsTo(MaintenanceType::class, 'type_id');
    }

    /**
     * العلاقة مع آخر صيانة (اختياري)
     */
    public function lastMaintenance()
    {
        return $this->belongsTo(MaintenanceRecord::class, 'last_maintenance_id');
    }

    // ==================== Scopes ====================
    
    /**
     * الصيانات المنتظرة
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * الصيانات المتأخرة
     */
    public function scopeOverdue($query)
    {
        return $query->where('status', 'overdue')
                    ->orWhere(function($q) {
                        $q->where('status', 'pending')
                          ->where('due_date', '<', now());
                    });
    }

    /**
     * الصيانات القريبة (خلال X أيام)
     */
    public function scopeDueSoon($query, $days = 7)
    {
        return $query->where('status', 'pending')
                    ->whereBetween('due_date', [now(), now()->addDays($days)]);
    }

    /**
     * الصيانات عالية الأولوية
     */
    public function scopeHighPriority($query)
    {
        return $query->where('priority', 'high');
    }

    /**
     * الصيانات حسب العربية
     */
    public function scopeForCar($query, $carId)
    {
        return $query->where('car_id', $carId);
    }

    // ==================== Helper Methods ====================
    
    /**
     * حساب الأولوية تلقائياً بناءً على due_date
     */
    public function calculatePriority()
    {
        if (!$this->due_date) {
            return 'medium';
        }

        $daysUntilDue = Carbon::parse($this->due_date)->diffInDays(now(), false);

        if ($daysUntilDue < 0) {
            // متأخرة (فات الموعد)
            return 'high';
        } elseif ($daysUntilDue <= 7) {
            // خلال أسبوع
            return 'high';
        } elseif ($daysUntilDue <= 30) {
            // خلال شهر
            return 'medium';
        } else {
            // أكثر من شهر
            return 'low';
        }
    }

    /**
     * تحديث الحالة إلى overdue إذا فات الموعد
     */
    public function checkAndUpdateStatus()
    {
        if ($this->status === 'pending' && $this->due_date < now()) {
            $this->update([
                'status' => 'overdue',
                'priority' => 'high'
            ]);
        }
    }

    /**
     * تحديث الأولوية بناءً على التاريخ
     */
    public function updatePriority()
    {
        $priority = $this->calculatePriority();
        if ($this->priority !== $priority) {
            $this->update(['priority' => $priority]);
        }
    }

    // ==================== Attributes ====================
    
    /**
     * حساب الأيام المتبقية
     */
    public function getDaysUntilDueAttribute()
    {
        if (!$this->due_date) {
            return null;
        }

        $days = Carbon::parse($this->due_date)->diffInDays(now(), false);
        return $days >= 0 ? $days : -$days; // قيمة موجبة دائماً
    }

    /**
     * هل الصيانة متأخرة؟
     */
    public function getIsOverdueAttribute()
    {
        return $this->due_date && 
               $this->due_date < now() && 
               in_array($this->status, ['pending', 'overdue']);
    }

    /**
     * هل الصيانة قريبة؟ (خلال 7 أيام)
     */
    public function getIsDueSoonAttribute()
    {
        if (!$this->due_date || $this->status !== 'pending') {
            return false;
        }

        $daysUntil = Carbon::parse($this->due_date)->diffInDays(now(), false);
        return $daysUntil >= 0 && $daysUntil <= 7;
    }

    /**
     * الحالة بالعربي (للعرض)
     */
    public function getStatusLabelAttribute()
    {
        return match($this->status) {
            'pending' => 'Pending',
            'done' => 'Completed',
            'canceled' => 'Cancelled',
            'overdue' => 'Overdue',
            default => 'Unknown'
        };
    }

    /**
     * الأولوية بالعربي (للعرض)
     */
    public function getPriorityLabelAttribute()
    {
        return match($this->priority) {
            'high' => 'High',
            'medium' => 'Medium',
            'low' => 'Low',
            default => 'Medium'
        };
    }

    /**
     * لون الأولوية (للعرض في Frontend)
     */
    public function getPriorityColorAttribute()
    {
        return match($this->priority) {
            'high' => 'red',
            'medium' => 'yellow',
            'low' => 'green',
            default => 'gray'
        };
    }

    // ==================== Events ====================
    
    /**
     * Events عند الحفظ
     */
    protected static function boot()
    {
        parent::boot();

        // تلقائياً حساب الأولوية عند الإنشاء
        static::creating(function ($maintenance) {
            if (!$maintenance->priority && $maintenance->due_date) {
                $maintenance->priority = $maintenance->calculatePriority();
            }
        });

        // تحديث الأولوية عند تعديل التاريخ
        static::updating(function ($maintenance) {
            if ($maintenance->isDirty('due_date') && $maintenance->due_date) {
                $maintenance->priority = $maintenance->calculatePriority();
            }
        });
    }
}