<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InventoryLogController;
use App\Http\Controllers\PlantingTableController;
use App\Http\Controllers\TablePlantingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', [AuthController::class, 'dashboard'])->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/inventory/laporan', [InventoryController::class, 'laporan'])->name('inventory.laporan');
    Route::resource('inventory', InventoryController::class)->only(['index', 'create', 'store']);
    Route::get('/inventory/{inventory}/stok', [InventoryController::class, 'stok'])->name('inventory.stok.edit');
    Route::post('/inventory/{inventory}/stok', [InventoryController::class, 'updateStok'])->name('inventory.stok');
    Route::get('/inventory-logs', [InventoryLogController::class, 'index'])->name('inventory.logs');
    Route::post('/inventory-logs', [InventoryLogController::class, 'store'])->name('inventory.logs.store');

    // Modul Meja Tanam & Budidaya (Anggota 2)
    Route::resource('tables', PlantingTableController::class)->except(['show']);
    Route::get('/plantings', [TablePlantingController::class, 'index'])->name('plantings.index');
    Route::post('/plantings', [TablePlantingController::class, 'store'])->name('plantings.store');
    Route::post('/plantings/{planting}/harvest', [TablePlantingController::class, 'harvest'])->name('plantings.harvest');
    Route::delete('/plantings/{planting}', [TablePlantingController::class, 'destroy'])->name('plantings.destroy');

    // Tab Pesanan & Inventaris (modul anggota lain — placeholder)
    Route::view('/pesanan', 'soon', [
        'heading' => 'Pesanan',
        'icon' => 'receipt',
        'message' => 'Modul Pesanan akan tampil di sini setelah terhubung dengan data pesanan.',
    ])->name('pesanan');

    Route::redirect('/inventaris', '/inventory')->name('inventaris');

    Route::middleware('role:owner')->group(function () {
        Route::resource('users', UserController::class)->except(['show']);
        Route::patch('/users/{user}/status', [UserController::class, 'updateStatus'])
            ->name('users.status');
        Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])
            ->name('users.reset-password');
    });
});