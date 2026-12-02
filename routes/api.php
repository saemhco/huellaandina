<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CitaController;
use App\Http\Controllers\Api\Integraciones\AsistenteController;
use App\Http\Controllers\Api\Integraciones\CorreoController;
use App\Http\Controllers\Api\Integraciones\DocumentoController;
use App\Http\Controllers\Api\Integraciones\PagoController;
use App\Http\Controllers\Api\MascotaController;
use App\Http\Controllers\Api\PerfilController;
use Illuminate\Support\Facades\Route;

Route::post('/registro', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/ingreso', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('/olvide-contrasena', [AuthController::class, 'forgotPassword'])->middleware('throttle:6,1');
Route::post('/restablecer-contrasena', [AuthController::class, 'resetPassword'])->middleware('throttle:6,1');
Route::get('/email/verificar/{id}/{hash}', [AuthController::class, 'verifyEmail'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/salida', [AuthController::class, 'logout']);
    Route::post('/email/reenviar', [AuthController::class, 'resendVerification'])->middleware('throttle:6,1');
    Route::get('/perfil', [PerfilController::class, 'show']);
    Route::put('/perfil', [PerfilController::class, 'update']);
    Route::put('/perfil/contrasena', [PerfilController::class, 'updatePassword']);

    Route::middleware('verificado')->group(function () {
        Route::apiResource('mascotas', MascotaController::class)->parameters(['mascotas' => 'mascota']);
        Route::apiResource('citas', CitaController::class)->parameters(['citas' => 'cita']);

        Route::get('/integraciones/pagos', [PagoController::class, 'index']);
        Route::post('/integraciones/pagos', [PagoController::class, 'store']);
        Route::get('/integraciones/asistente', [AsistenteController::class, 'index']);
        Route::post('/integraciones/asistente', [AsistenteController::class, 'store']);

        Route::middleware('rol:admin')->group(function () {
            Route::get('/integraciones/correos', [CorreoController::class, 'index']);
            Route::post('/integraciones/correos', [CorreoController::class, 'store']);
            Route::get('/integraciones/documentos', [DocumentoController::class, 'index']);
            Route::post('/integraciones/documentos', [DocumentoController::class, 'store']);
        });
    });
});
