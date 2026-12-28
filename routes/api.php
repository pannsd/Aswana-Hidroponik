<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\InventoryItemController;
use App\Http\Controllers\Api\InventoryLogController;
use App\Http\Controllers\Api\NutritionApiController;
use App\Http\Controllers\Api\OrderApiController;
use App\Http\Controllers\Api\PlantingApiController;
use App\Http\Controllers\Api\UserApiController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthApiController::class, 'register']);
Route::post('/login', [AuthApiController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthApiController::class, 'me']);
    Route::post('/logout', [AuthApiController::class, 'logout']);

    Route::get('/users', [UserApiController::class, 'index']);
    Route::get('/users/{id}', [UserApiController::class, 'show']);

    Route::get('/inventory-items', [InventoryItemController::class, 'index']);
    Route::get('/inventory-items/{id}', [InventoryItemController::class, 'show']);
    Route::get('/inventory-logs', [InventoryLogController::class, 'index']);

    Route::get('/nutrisi/tandoons', [NutritionApiController::class, 'tandoons']);
    Route::get('/nutrisi', [NutritionApiController::class, 'index']);
    Route::post('/nutrisi', [NutritionApiController::class, 'store']);
    Route::patch('/nutrisi/{usage}/batal', [NutritionApiController::class, 'void']);

    Route::middleware('role:owner')->group(function () {
        Route::post('/users', [UserApiController::class, 'store']);
        Route::put('/users/{id}', [UserApiController::class, 'update']);
        Route::delete('/users/{id}', [UserApiController::class, 'destroy']);
    });

    Route::apiResource('orders', OrderApiController::class);

    Route::get('/planting-tables', [PlantingApiController::class, 'tables']);
    Route::get('/planting-tables/{id}', [PlantingApiController::class, 'table']);
    Route::get('/table-plantings', [PlantingApiController::class, 'plantings']);
});
