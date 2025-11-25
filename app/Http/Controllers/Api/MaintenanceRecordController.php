<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\MaintenanceRecord;
use Illuminate\Support\Facades\Validator;

class MaintenanceRecordController extends Controller
{
    // عرض كل السجلات
    public function index()
    {
        $records = MaintenanceRecord::with(['car', 'maintenanceType'])->get();
        return response()->json($records);
    }

    // عرض سجل واحد
    public function show($id)
    {
        $record = MaintenanceRecord::with(['car', 'maintenanceType'])->find($id);

        if (!$record) {
            return response()->json(['message' => 'Maintenance record not found'], 404);
        }

        return response()->json($record);
    }

    // إنشاء سجل جديد
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'car_id' => 'required|exists:cars,id',
            'type_id' => 'required|exists:maintenance_types,id',
            'maintenance_date' => 'required|date',
            'mileage_at_service' => 'nullable|integer',
            'cost' => 'nullable|numeric',
            'notes' => 'nullable|string',
            'attachment' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $record = MaintenanceRecord::create($request->all());

        return response()->json([
            'message' => 'Maintenance record added successfully',
            'record' => $record
        ], 201);
    }

    // تعديل سجل
    public function update(Request $request, $id)
    {
        $record = MaintenanceRecord::find($id);

        if (!$record) {
            return response()->json(['message' => 'Maintenance record not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'maintenance_date' => 'sometimes|date',
            'mileage_at_service' => 'nullable|integer',
            'cost' => 'nullable|numeric',
            'notes' => 'nullable|string',
            'attachment' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $record->update($request->all());

        return response()->json([
            'message' => 'Maintenance record updated successfully',
            'record' => $record
        ]);
    }

    // حذف سجل
    public function destroy($id)
    {
        $record = MaintenanceRecord::find($id);

        if (!$record) {
            return response()->json(['message' => 'Maintenance record not found'], 404);
        }

        $record->delete();

        return response()->json(['message' => 'Maintenance record deleted successfully']);
    }
}
