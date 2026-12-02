<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Uso en rutas: middleware('rol:admin') o middleware('rol:admin,tutor').
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $rol = $request->user()?->rol?->value;

        if ($rol === null || ! in_array($rol, $roles, true)) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para esta acción.',
                'data' => null,
            ], 403);
        }

        return $next($request);
    }
}
