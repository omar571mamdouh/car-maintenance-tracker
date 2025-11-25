<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\MaintenanceType;
use Illuminate\Support\Facades\Validator;

class MaintenanceTypeController extends Controller
{
    // عرض جميع أنواع الصيانة
    public function index()
    {
        $types = MaintenanceType::all();
        return response()->json($types);
    }

    // عرض نوع صيانة واحد
    public function show($id)
    {
        $type = MaintenanceType::find($id);

        if (!$type) {
            return response()->json(['message' => 'Maintenance type not found'], 404);
        }

        return response()->json($type);
    }

    // إنشاء نوع صيانة جديد
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:maintenance_types',
            'description' => 'nullable|string',
            'interval_km' => 'nullable|integer',
            'interval_days' => 'nullable|integer'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $type = MaintenanceType::create($request->all());

        return response()->json([
            'message' => 'Maintenance type created successfully',
            'type' => $type
        ], 201);
    }

    // تعديل نوع الصيانة
    public function update(Request $request, $id)
    {
        $type = MaintenanceType::find($id);

        if (!$type) {
            return response()->json(['message' => 'Maintenance type not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255|unique:maintenance_types,name,' . $id,
            'description' => 'nullable|string',
            'interval_km' => 'nullable|integer',
            'interval_days' => 'nullable|integer'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $type->update($request->all());

        return response()->json([
            'message' => 'Maintenance type updated successfully',
            'type' => $type
        ]);
    }

    // حذف نوع الصيانة
    public function destroy($id)
    {
        $type = MaintenanceType::find($id);

        if (!$type) {
            return response()->json(['message' => 'Maintenance type not found'], 404);
        }

        $type->delete();

        return response()->json(['message' => 'Maintenance type deleted successfully']);
    }
}
