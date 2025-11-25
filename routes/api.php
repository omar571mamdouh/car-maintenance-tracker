<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\CarController;
use App\Http\Controllers\Api\MaintenanceTypeController;
use App\Http\Controllers\Api\MaintenanceRecordController;
use App\Http\Controllers\Api\UpcomingMaintenanceController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\PaymobController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| هتكون كل الـ API routes تحت /api وممكن Angular تتعامل معاها
|
*/

// === Auth Routes ===
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::post('/paymob/transaction-callback', [PaymobController::class, 'callback']);


Route::post('/paymob/webhook', [PaymobController::class, 'webhook']);
Route::post('/paymob/create-payment', [PaymobController::class, 'createPayment']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/dashboard-stats', [DashboardController::class, 'getStats']);
    Route::get('/maintenance-by-type', [DashboardController::class, 'getMaintenanceByType']);
    Route::get('/average-cost-per-car', [DashboardController::class, 'getAverageCostPerCar']);
    Route::get('/cost-distribution', [DashboardController::class, 'getCostDistribution']);
    Route::get('/maintenance-by-vehicle', [DashboardController::class, 'getMaintenanceByVehicle']);
    Route::get('/maintenance-status', [DashboardController::class, 'getMaintenanceStatus']);

    // === Users Routes ===
    Route::get('/users', [UserController::class, 'index']);
    Route::get('/users/{id}', [UserController::class, 'show']);
    Route::post('/users', [UserController::class, 'store']);
    Route::put('/users/{id}', [UserController::class, 'update']);
    Route::delete('/users/{id}', [UserController::class, 'destroy']);

    Route::get('/user', [UserController::class, 'currentUser']); // بيانات المستخدم الحالي
    Route::put('/user/update-name', [UserController::class, 'updateName']); // تعديل الاسم
    Route::post('/user/change-password', [UserController::class, 'changePassword']); // تغيير الباسورد

    // === Cars Routes ===
    Route::get('/cars', [CarController::class, 'index']);
    Route::get('/cars/{id}', [CarController::class, 'show']);
    Route::post('/cars', [CarController::class, 'store']);
    Route::put('/cars/{id}', [CarController::class, 'update']);
    Route::delete('/cars/{id}', [CarController::class, 'destroy']);

    // === Maintenance Types Routes ===
    Route::get('/maintenance-types', [MaintenanceTypeController::class, 'index']);
    Route::get('/maintenance-types/{id}', [MaintenanceTypeController::class, 'show']);
    Route::post('/maintenance-types', [MaintenanceTypeController::class, 'store']);
    Route::put('/maintenance-types/{id}', [MaintenanceTypeController::class, 'update']);
    Route::delete('/maintenance-types/{id}', [MaintenanceTypeController::class, 'destroy']);

    // === Maintenance Records Routes ===
    Route::get('/maintenance-records', [MaintenanceRecordController::class, 'index']);
    Route::get('/maintenance-records/{id}', [MaintenanceRecordController::class, 'show']);
    Route::post('/maintenance-records', [MaintenanceRecordController::class, 'store']);
    Route::put('/maintenance-records/{id}', [MaintenanceRecordController::class, 'update']);
    Route::delete('/maintenance-records/{id}', [MaintenanceRecordController::class, 'destroy']);

    // === Upcoming Maintenance Routes ===
    Route::get('/upcoming-maintenance', [UpcomingMaintenanceController::class, 'index']);
    Route::get('/upcoming-maintenance/{id}', [UpcomingMaintenanceController::class, 'show']);
    Route::post('/upcoming-maintenance', [UpcomingMaintenanceController::class, 'store']);
    Route::put('/upcoming-maintenance/{id}', [UpcomingMaintenanceController::class, 'update']);
    Route::delete('/upcoming-maintenance/{id}', [UpcomingMaintenanceController::class, 'destroy']);
    Route::get('/upcoming-maintenance-count', [UpcomingMaintenanceController::class, 'count']);
    Route::get('/maintenance/upcoming', [MaintenanceRecordController::class, 'getUpcoming']);


    // === Notifications Routes ===
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/{id}', [NotificationController::class, 'show']);
    Route::post('/notifications', [NotificationController::class, 'store']);
    Route::put('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
    Route::delete('/notifications/{id}', [NotificationController::class, 'destroy']);
});
