<?php

namespace App\Observers;

use App\Models\MaintenanceRecord;
use App\Models\Notification;
use Illuminate\Support\Facades\Auth;

class MaintenanceRecordObserver
{
    /**
     * Handle the MaintenanceRecord "created" event.
     */
    public function created(MaintenanceRecord $record): void
    {
        Notification::create([
            'user_id' => Auth::id(), // أو أي مستخدم عايز تبعتهله
            'title' => 'New Maintenance Record',
            'message' => "You added a new maintenance record for car #{$record->car_id}",
        ]);
    }

    /**
     * Handle the MaintenanceRecord "updated" event.
     */
    public function updated(MaintenanceRecord $record): void
    {
        Notification::create([
            'user_id' => Auth::id(), 
            'title' => 'Maintenance Record Updated',
            'message' => "Maintenance record #{$record->id} was updated.",
        ]);
    }

    /**
     * Handle the MaintenanceRecord "deleted" event.
     */
    public function deleted(MaintenanceRecord $record): void
    {
        Notification::create([
            'user_id' =>  Auth::id(), 
            'title' => 'Maintenance Record Deleted',
            'message' => "Maintenance record #{$record->id} was deleted.",
        ]);
    }
}
