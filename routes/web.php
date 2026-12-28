<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DataTanamController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InventoryLogController;
use App\Http\Controllers\MejaController;
use App\Http\Controllers\NutritionUsageController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PasswordChangeController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Halaman Pembuka (Tampilan Utama)
Route::get('/', function () {
    return view('welcome');
})->name('welcome');

// Guest Routes (Belum Login)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    // Ganti password lewat halaman masuk (password saat ini / sementara)
    Route::get('/ganti-password', [PasswordChangeController::class, 'show'])->name('password.change');
    Route::post('/ganti-password', [PasswordChangeController::class, 'update'])
        ->middleware('throttle:5,1')
        ->name('password.change.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', [AuthController::class, 'dashboard'])->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Modul Inventaris & Stok (Anggota 3)
    Route::get('/inventory/laporan', [InventoryController::class, 'laporan'])->name('inventory.laporan');
    Route::resource('inventory', InventoryController::class)->only(['index', 'create', 'store']);
    Route::get('/inventory/{inventory}/stok', [InventoryController::class, 'stok'])->name('inventory.stok.edit');
    Route::post('/inventory/{inventory}/stok', [InventoryController::class, 'updateStok'])->name('inventory.stok');
    Route::get('/inventory-logs', [InventoryLogController::class, 'index'])->name('inventory.logs');
    Route::post('/inventory-logs', [InventoryLogController::class, 'store'])->name('inventory.logs.store');

    // Modul Nutrisi Tandon (pemakaian A & B, stok berkurang setelah konfirmasi)
    Route::get('/nutrisi', [NutritionUsageController::class, 'index'])->name('nutrition.index');
    Route::get('/nutrisi/catat', [NutritionUsageController::class, 'create'])->name('nutrition.create');
    Route::post('/nutrisi', [NutritionUsageController::class, 'store'])->name('nutrition.store');
    Route::get('/nutrisi/{usage}/edit', [NutritionUsageController::class, 'edit'])->name('nutrition.edit');
    Route::patch('/nutrisi/{usage}', [NutritionUsageController::class, 'update'])->name('nutrition.update');
    Route::patch('/nutrisi/{usage}/batal', [NutritionUsageController::class, 'void'])->name('nutrition.void');

    // Modul Data Tanam (batch/usia, semai + stok benih, 750 & 1.250 PPM)
    Route::get('/tables', [DataTanamController::class, 'index'])->name('tables.index');
    Route::post('/batches', [DataTanamController::class, 'storeBatch'])->name('batches.store');
    Route::patch('/batches/{batch}', [DataTanamController::class, 'updateBatch'])->name('batches.update');
    Route::delete('/batches/{batch}', [DataTanamController::class, 'destroyBatch'])->name('batches.destroy');
    Route::post('/batches/{batch}/semai', [DataTanamController::class, 'storeSemai'])->name('semai.store');
    Route::patch('/semai/{semai}', [DataTanamController::class, 'updateSemai'])->name('semai.update');
    Route::delete('/semai/{semai}', [DataTanamController::class, 'destroySemai'])->name('semai.destroy');
    Route::post('/semai/{semai}/tanam', [DataTanamController::class, 'plantSemai'])->name('semai.plant');
    Route::patch('/tanaman/{plant}', [DataTanamController::class, 'updatePlant'])->name('tanaman.update');
    Route::delete('/tanaman/{plant}', [DataTanamController::class, 'destroyPlant'])->name('tanaman.destroy');
    Route::post('/tanaman/{plant}/pindah', [DataTanamController::class, 'movePlant'])->name('tanaman.move');
    Route::post('/tanaman/{plant}/panen', [DataTanamController::class, 'harvestPlant'])->name('tanaman.harvest');

    // Meja fisik: 1 meja = 8 baris (baris 1–8)
    Route::resource('meja', MejaController::class)->except(['show']);
    Route::redirect('/plantings', '/tables');

    Route::redirect('/inventaris', '/inventory')->name('inventaris');

    // Manajemen User & Pesanan (Khusus Owner)
    Route::middleware('role:owner')->group(function () {
        // Modul Pesanan Konsumen (Anggota 1)
        Route::get('/pesanan', [OrderController::class, 'index'])->name('pesanan');
        Route::get('/pesanan/create', [OrderController::class, 'create'])->name('pesanan.create');
        Route::get('/pesanan/{order}', [OrderController::class, 'show'])->name('pesanan.show');
        Route::get('/pesanan/{order}/edit', [OrderController::class, 'edit'])->name('pesanan.edit');
        Route::post('/pesanan', [OrderController::class, 'store'])->name('pesanan.store');
        Route::patch('/pesanan/{order}', [OrderController::class, 'update'])->name('pesanan.update');
        Route::delete('/pesanan/{order}', [OrderController::class, 'destroy'])->name('pesanan.destroy');
        Route::patch('/pesanan/{order}/status', [OrderController::class, 'updateStatus'])->name('pesanan.status');

        Route::resource('users', UserController::class)->except(['show', 'destroy']);
        Route::patch('/users/{user}/status', [UserController::class, 'updateStatus'])
            ->name('users.status');
        Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])
            ->name('users.reset-password');
    });
});