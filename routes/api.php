<?php

use App\Http\Controllers\Api\AnggaranController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\KategoriController;
use App\Http\Controllers\Api\TargetTabunganController;
use App\Http\Controllers\Api\TransaksiController;
use Illuminate\Support\Facades\Route;

// Public endpoints
Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'service' => 'DompetPrioritas API',
    ], 200);
});

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Endpoint simulasi 500 untuk pengujian skenario 5xx di Postman
Route::get('/simulate-500', function () {
    throw new RuntimeException('Simulasi kesalahan internal server (500).');
});

// Protected endpoints (JWT required)
Route::middleware('jwt.auth')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);

    // Read-only kategori untuk Admin & User
    Route::get('/kategori', [KategoriController::class, 'index']);
    Route::get('/kategori/{id}', [KategoriController::class, 'show']);

    // CRUD Kategori khusus Admin (RBAC)
    Route::middleware('role:Admin')->group(function () {
        Route::post('/kategori', [KategoriController::class, 'store']);
        Route::put('/kategori/{id}', [KategoriController::class, 'update']);
        Route::delete('/kategori/{id}', [KategoriController::class, 'destroy']);

        Route::get('/admin/users', [AuthController::class, 'listUsers']);
        Route::get('/admin/logs', [AuthController::class, 'listLogs']);
    });

    // CRUD entitas utama (Admin: semua data, User: data milik sendiri)
    Route::middleware('role:Admin,User')->group(function () {
        Route::apiResource('transaksi', TransaksiController::class);
        Route::apiResource('anggaran', AnggaranController::class);
        Route::apiResource('target-tabungan', TargetTabunganController::class);
    });
});
