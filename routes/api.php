<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
// User routes
Route::post('/user/register', [App\Http\Controllers\UserController::class, 'register'])->middleware('guest:sanctum');
Route::post('/user/login', [App\Http\Controllers\UserController::class, 'login'])->middleware('guest:sanctum');
Route::post('/user/logout', [App\Http\Controllers\UserController::class, 'logout'])->middleware('auth:sanctum');

// Card routes
Route::post('/card/store', [App\Http\Controllers\CardController::class, 'store'])->middleware('auth:sanctum');
Route::get('/card/show', [App\Http\Controllers\CardController::class, 'show'])->middleware('auth:sanctum');
Route::put('/card/update/{id}', [App\Http\Controllers\CardController::class, 'update'])->middleware('auth:sanctum');
Route::delete('/card/delete/{id}', [App\Http\Controllers\CardController::class, 'destroy'])->middleware('auth:sanctum');

// Payment routes
Route::post('/payment/store', [App\Http\Controllers\PaymentController::class, 'store'])->middleware(['auth:sanctum', 'idempotent']);
Route::get('/payment/show', [App\Http\Controllers\PaymentController::class, 'show'])->middleware('auth:sanctum');
Route::post('/payment/refund/{id}', [App\Http\Controllers\PaymentController::class, 'destroy'])->middleware('auth:sanctum');
