<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;

/**
 * Envelope JSON de toda la API: success, message y data.
 * Los controladores no arman el JSON a mano; usan ok() o fail().
 */
trait ApiResponse
{
    protected function ok(mixed $data = null, string $message = 'Operación exitosa.', int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    protected function fail(string $message, int $status = 400, mixed $data = null): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data' => $data,
        ], $status);
    }
}
