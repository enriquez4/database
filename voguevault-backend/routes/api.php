<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\AdminController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/search', [ProductController::class, 'search']);
Route::get('/products/{id}', [ProductController::class, 'show']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::post('/products', [ProductController::class, 'store']);
    Route::put('/products/{id}', [ProductController::class, 'update']);
    Route::delete('/products/{id}', [ProductController::class, 'destroy']);

    Route::get('/cart', [\App\Http\Controllers\CartController::class, 'index']);
    Route::post('/cart', [\App\Http\Controllers\CartController::class, 'store']);
    Route::delete('/cart/{id}', [\App\Http\Controllers\CartController::class, 'destroy']);

    Route::get('/orders', [\App\Http\Controllers\OrderController::class, 'index']);
    Route::post('/orders', [\App\Http\Controllers\OrderController::class, 'store']);
    Route::get('/logistics/orders', [\App\Http\Controllers\OrderController::class, 'courierOrders']);
    Route::patch('/logistics/orders/{id}/status', [\App\Http\Controllers\OrderController::class, 'updateStatus']);
    Route::get('/couriers', function () {
        return \App\Models\User::where('role', 'logistics')->select('id', 'name', 'phone')->get();
    });

    // ── Admin-only routes ─────────────────────────────────────────────────────
    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::get('/users',              [AdminController::class, 'listUsers']);
        Route::post('/users',             [AdminController::class, 'createUser']);
        Route::get('/users/{id}',         [AdminController::class, 'showUser']);
        Route::put('/users/{id}',         [AdminController::class, 'updateUser']);
        Route::patch('/users/{id}/toggle',[AdminController::class, 'toggleStatus']);
        Route::delete('/users/{id}',      [AdminController::class, 'deleteUser']);
    });
});
