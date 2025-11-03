<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\TodoController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AdminUserController;


Route::get('/health', fn() => response()->json(['status' => 'ok']));

Route::middleware(['auth:sanctum', 'role:admin'])
->apiResource('todos', TodoController::class);

Route::middleware(['auth:sanctum', 'role:admin'])
->post('/auth/create-user', [AdminUserController::class, 'store']);

Route::middleware(['auth:sanctum', 'role:admin,user'])
->get('/auth/me', [AuthController::class, 'me']);
