<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\MaintenanceRecord;
use App\Models\MaintenanceType;
use App\Models\Car;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
   // === عدد الصيانات حسب نوع الصيانة ===
public function getMaintenanceByType()
{
    $records = MaintenanceRecord::join('maintenance_types', 'maintenance_records.type_id', '=', 'maintenance_types.id')
        ->select('maintenance_types.name as label', DB::raw('COUNT(*) as total'))
        ->groupBy('maintenance_types.name')
        ->get();

    return response()->json([
        'labels' => $records->pluck('label'),
        'values' => $records->pluck('total')
    ]);
}


    // === 2. توزيع التكلفة حسب نوع الصيانة ===
    public function getCostDistribution()
    {
        $records = MaintenanceRecord::join('maintenance_types', 'maintenance_records.type_id', '=', 'maintenance_types.id')
            ->select('maintenance_types.name as type_name', DB::raw('SUM(maintenance_records.cost) as total_cost'))
            ->groupBy('maintenance_types.name')
            ->get();

        return response()->json([
            'labels' => $records->pluck('type_name'),
            'values' => $records->pluck('total_cost')
        ]);
    }


    // === 3. عدد الصيانات لكل سيارة ===
    public function getMaintenanceByVehicle()
    {
        $records = MaintenanceRecord::join('cars', 'maintenance_records.car_id', '=', 'cars.id')
            ->select('cars.model as car_model', DB::raw('COUNT(maintenance_records.id) as total_records'))
            ->groupBy('cars.model')
            ->get();

        return response()->json([
            'labels' => $records->pluck('car_model'),
            'values' => $records->pluck('total_records')
        ]);
    }

    // === متوسط تكلفة الصيانة لكل سيارة ===
    public function getAverageCostPerCar()
    {
        $records = MaintenanceRecord::join('cars', 'maintenance_records.car_id', '=', 'cars.id')
            ->select('cars.model as car_model', DB::raw('ROUND(AVG(maintenance_records.cost), 2) as average_cost'))
            ->groupBy('cars.model')
            ->get();

        return response()->json([
            'labels' => $records->pluck('car_model'),
            'values' => $records->pluck('average_cost')
        ]);
    }

    // === 5. الإحصائيات العامة للـ Cards ===
    public function getStats()
    {
        return response()->json([
            'total_maintenances' => MaintenanceRecord::count(),
            'total_cars' => Car::count(),
            'total_cost' => MaintenanceRecord::sum('cost'),
            'average_cost' => round(MaintenanceRecord::avg('cost'), 2),
        ]);
    }
}
