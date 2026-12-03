<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AnggaranController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\KategoriController;
use App\Http\Controllers\Api\LaporanController;
use App\Http\Controllers\Api\TargetTabunganController;
use App\Http\Controllers\Api\TransaksiController;
use App\Http\Controllers\Api\UtangPiutangController;
use Illuminate\Support\Facades\Route;

// Public endpoints
Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'service' => 'DompetPrioritas API',
    ], 200);
});

Route::get('/settings/public', [AdminController::class, 'publicSettings']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Endpoint simulasi 500 untuk pengujian skenario 5xx di Postman
Route::get('/simulate-500', function () {
    throw new RuntimeException('Simulasi kesalahan internal server (500).');
});

// Protected endpoints (JWT required)
Route::middleware('jwt.auth')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);
    Route::put('/profile/password', [AuthController::class, 'updatePassword']);

    // Read-only kategori untuk Admin & User
    Route::get('/kategori', [KategoriController::class, 'index']);
    Route::get('/kategori/{id}', [KategoriController::class, 'show']);

    // CRUD Kategori bawaan khusus Admin (M02 RBAC)
    Route::middleware('role:Admin')->group(function () {
        Route::post('/kategori', [KategoriController::class, 'store']);
        Route::put('/kategori/{id}', [KategoriController::class, 'update']);
        Route::delete('/kategori/{id}', [KategoriController::class, 'destroy']);

        // Admin Panel endpoints (sistem, pengguna, kategori bawaan, log, statistik agregat, pengaturan)
        Route::prefix('admin')->group(function () {
            Route::get('/dashboard', [AdminController::class, 'dashboard']);

            Route::get('/users', [AdminController::class, 'listUsers']);
            Route::post('/users', [AdminController::class, 'createUser']);
            Route::put('/users/{id}', [AdminController::class, 'updateUser']);
            Route::patch('/users/{id}/status', [AdminController::class, 'updateUserStatus']);
            Route::delete('/users/{id}', [AdminController::class, 'deleteUser']);

            Route::get('/kategori', [AdminController::class, 'listDefaultCategories']);
            Route::post('/kategori', [AdminController::class, 'storeDefaultCategory']);
            Route::put('/kategori/{id}', [AdminController::class, 'updateDefaultCategory']);
            Route::delete('/kategori/{id}', [AdminController::class, 'deleteDefaultCategory']);

            Route::get('/logs', [AdminController::class, 'listLogs']);
            Route::get('/statistik', [AdminController::class, 'statistics']);
            Route::get('/settings', [AdminController::class, 'getSettings']);
            Route::put('/settings', [AdminController::class, 'updateSettings']);
        });
    });

    // User financial management endpoints (strictly scoped to authenticated user's own data)
    Route::middleware('role:Admin,User')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index']);
        Route::get('/laporan', [LaporanController::class, 'index']);

        Route::post('/user/kategori', [KategoriController::class, 'userStore']);
        Route::put('/user/kategori/{id}', [KategoriController::class, 'userUpdate']);
        Route::delete('/user/kategori/{id}', [KategoriController::class, 'userDestroy']);

        Route::apiResource('transaksi', TransaksiController::class);
        Route::apiResource('anggaran', AnggaranController::class);

        Route::apiResource('target-tabungan', TargetTabunganController::class);
        Route::post('/target-tabungan/{id}/transaksi', [TargetTabunganController::class, 'storeTransaction']);

        Route::apiResource('utang-piutang', UtangPiutangController::class);
        Route::post('/utang-piutang/{id}/bayar', [UtangPiutangController::class, 'bayar']);
    });
});
