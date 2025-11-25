<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Car;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class CarController extends Controller
{
    // 1️⃣ عرض كل العربيات
    public function index()
    {
        $cars = Car::with('user')->get();
        
        // إضافة الـ full URL للصورة
        $cars->each(function($car) {
            if ($car->image) {
                $car->image_url = url('storage/' . $car->image);
            } else {
                $car->image_url = null;
            }
        });
        
        return response()->json($cars);
    }

    // 2️⃣ عرض عربية واحدة بالتفصيل
    public function show($id)
    {
        $car = Car::with('user')->find($id);

        if (!$car) {
            return response()->json(['message' => 'Car not found'], 404);
        }

        // إضافة الـ full URL للصورة
        if ($car->image) {
            $car->image_url = url('storage/' . $car->image);
        }

        return response()->json($car);
    }

    // 3️⃣ إضافة عربية جديدة
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id'      => 'required|exists:users,id',
            'name'         => 'required|string|max:255',
            'model'        => 'required|string|max:255',
            'year'         => 'required|integer',
            'plate_number' => 'required|string|max:50|unique:cars',
            'image'        => 'nullable|image|mimes:jpeg,jpg,png,gif|max:2048', // ← تعديل هنا
            'mileage'      => 'nullable|integer'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = $request->all();

        // رفع الصورة
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('cars', 'public');
            $data['image'] = $imagePath;
        }

        $car = Car::create($data);

        // إضافة الـ full URL
        if ($car->image) {
            $car->image_url = url('storage/' . $car->image);
        }

        return response()->json([
            'message' => 'Car created successfully',
            'car' => $car
        ], 201);
    }

    // 4️⃣ تعديل بيانات عربية
    public function update(Request $request, $id)
    {
        $car = Car::find($id);

        if (!$car) {
            return response()->json(['message' => 'Car not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'name'         => 'sometimes|string|max:255',
            'model'        => 'sometimes|string|max:255',
            'year'         => 'sometimes|integer',
            'plate_number' => 'sometimes|string|max:50|unique:cars,plate_number,' . $id,
            'image'        => 'nullable|image|mimes:jpeg,jpg,png,gif|max:2048', // ← تعديل هنا
            'mileage'      => 'nullable|integer'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = $request->except(['image']);

        // رفع صورة جديدة
        if ($request->hasFile('image')) {
            // حذف الصورة القديمة
            if ($car->image) {
                Storage::disk('public')->delete($car->image);
            }
            
            $imagePath = $request->file('image')->store('cars', 'public');
            $data['image'] = $imagePath;
        }

        $car->update($data);

        // إضافة الـ full URL
        if ($car->image) {
            $car->image_url = url('storage/' . $car->image);
        }

        return response()->json([
            'message' => 'Car updated successfully',
            'car' => $car
        ]);
    }

    // 5️⃣ حذف عربية
    public function destroy($id)
    {
        $car = Car::find($id);

        if (!$car) {
            return response()->json(['message' => 'Car not found'], 404);
        }

        // حذف الصورة من الـ storage
        if ($car->image) {
            Storage::disk('public')->delete($car->image);
        }

        $car->delete();

        return response()->json(['message' => 'Car deleted successfully']);
    }
}