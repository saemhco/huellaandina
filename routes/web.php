<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'success' => true,
        'message' => 'API de HuellaAndina. No hay frontend: la documentación interactiva está en /api/documentation.',
        'data' => [
            'documentacion' => url('/api/documentation'),
            'salud' => url('/up'),
        ],
    ]);
});
