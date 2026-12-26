<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\InventoryItemController;
use App\Http\Controllers\Api\InventoryLogController;
use App\Http\Controllers\Api\NutritionApiController;
use App\Http\Controllers\Api\OrderApiController;
use App\Http\Controllers\Api\PlantingApiController;
use App\Http\Controllers\Api\UserApiController;
use Illuminate\Support\Facades\Route;

// Public Mobile Auth Endpoints (Tanpa Token)
Route::post('/register', [AuthApiController::class, 'register']);
Route::post('/login', [AuthApiController::class, 'login']);

// Protected Mobile Endpoints (Wajib Bearer Token Sanctum)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthApiController::class, 'me']);
    Route::post('/logout', [AuthApiController::class, 'logout']);

    // Read Users (Owner & Pekerja bisa akses GET)
    Route::get('/users', [UserApiController::class, 'index']);
    Route::get('/users/{id}', [UserApiController::class, 'show']);

    // Read Inventaris & Mutasi Stok (semua user yang login bisa akses GET)
    Route::get('/inventory-items', [InventoryItemController::class, 'index']);
    Route::get('/inventory-items/{id}', [InventoryItemController::class, 'show']);
    Route::get('/inventory-logs', [InventoryLogController::class, 'index']);

    // Modul Nutrisi Tandon (mobile): catat pemakaian, stok A/B berkurang setelah konfirmasi
    Route::get('/nutrisi/tandoons', [NutritionApiController::class, 'tandoons']);
    Route::get('/nutrisi', [NutritionApiController::class, 'index']);
    Route::post('/nutrisi', [NutritionApiController::class, 'store']);
    Route::patch('/nutrisi/{usage}/batal', [NutritionApiController::class, 'void']);

    // Create, Update, Delete Users (Dikunci khusus role:owner)
    Route::middleware('role:owner')->group(function () {
        Route::post('/users', [UserApiController::class, 'store']);
        Route::put('/users/{id}', [UserApiController::class, 'update']);
        Route::delete('/users/{id}', [UserApiController::class, 'destroy']);
    });

    // Pesanan Konsumen (Owner & Pekerja)
    Route::apiResource('orders', OrderApiController::class);

    // Modul Meja Tanam & Budidaya (GET Only, Owner & Pekerja)
    Route::get('/planting-tables', [PlantingApiController::class, 'tables']);
    Route::get('/planting-tables/{id}', [PlantingApiController::class, 'table']);
    Route::get('/table-plantings', [PlantingApiController::class, 'plantings']);
});