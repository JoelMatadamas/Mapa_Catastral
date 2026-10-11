<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TerrenoController;
use App\Http\Controllers\CiudadanoController;
use App\Http\Controllers\TomaAguaController;

// Terrenos
Route::get('/terrenos', [TerrenoController::class, 'index']);
Route::post('/terrenos', [TerrenoController::class, 'store']);
Route::put('/terrenos/{id}', [TerrenoController::class, 'update']);
Route::delete('/terrenos/{id}', [TerrenoController::class, 'destroy']);

// ─── Ciudadanos ────────────────────────────────────────
Route::get('/ciudadanos', [CiudadanoController::class, 'index']);
Route::get('/ciudadanos/buscar', [CiudadanoController::class, 'buscar']);
Route::get('/ciudadanos/{id}', [CiudadanoController::class, 'show']);
Route::post('/ciudadanos', [CiudadanoController::class, 'store']);
Route::put('/ciudadanos/{id}', [CiudadanoController::class, 'update']);
Route::delete('/ciudadanos/{id}', [CiudadanoController::class, 'destroy']);

// ─── Tomas de Agua ─────────────────────────────────────
Route::get('/toma-agua', [TomaAguaController::class, 'index']);
Route::get('/toma-agua/{id}', [TomaAguaController::class, 'show']);
Route::post('/toma-agua', [TomaAguaController::class, 'store']);
Route::put('/toma-agua/{id}', [TomaAguaController::class, 'update']);
Route::delete('/toma-agua/{id}', [TomaAguaController::class, 'destroy']);
Route::post('/toma-agua/{id}/pago', [TomaAguaController::class, 'registrarPago']);


Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
