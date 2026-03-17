<?php
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PaymentController;
use Illuminate\Support\Facades\Route;

// ── Public ────────────────────────────────────────────
Route::post('/login', [AuthController::class, 'login']);

Route::get('/categories',     [CategoryController::class, 'index']);
Route::get('/menus',          [MenuController::class, 'index']);
Route::get('/menus/{menu}',   [MenuController::class, 'show']);
Route::post('/orders',        [OrderController::class, 'store']);

// Upload bukti transfer (tanpa login, pakai order_id sebagai identitas)
Route::post('/payments/{payment}/upload-proof', [PaymentController::class, 'uploadProof']);

// Webhook Midtrans (tanpa Sanctum, pakai signature)
Route::post('/webhook/midtrans', [PaymentController::class, 'midtransWebhook']);

// ── Protected (Admin) ─────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me',      [AuthController::class, 'me']);

    // Kategori
    Route::post('/categories',             [CategoryController::class, 'store']);
    Route::put('/categories/{category}',   [CategoryController::class, 'update']);
    Route::delete('/categories/{category}',[CategoryController::class, 'destroy']);

    // Menu
    Route::post('/menus',           [MenuController::class, 'store']);
    Route::put('/menus/{menu}',     [MenuController::class, 'update']);
    Route::delete('/menus/{menu}',  [MenuController::class, 'destroy']);

    // Order
    Route::get('/orders',                        [OrderController::class, 'index']);
    Route::get('/orders/{order}',                [OrderController::class, 'show']);
    Route::patch('/orders/{order}/status',       [OrderController::class, 'updateStatus']);

    // Payment
    Route::get('/payments/{order}/snap-token',   [PaymentController::class, 'createSnapToken']);
    Route::post('/payments/{payment}/verify',    [PaymentController::class, 'verify']);
    Route::post('/payments/{payment}/reject',    [PaymentController::class, 'reject']);
});