<?php

use App\Http\Middleware\EnsureEmailIsVerified;
use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'rol' => EnsureUserHasRole::class,
            'verificado' => EnsureEmailIsVerified::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $json = function (string $message, int $status, mixed $data = null) {
            return response()->json([
                'success' => false,
                'message' => $message,
                'data' => $data,
            ], $status);
        };

        $exceptions->render(function (ValidationException $e, Request $request) use ($json) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return $json('Los datos enviados no son válidos.', 422, [
                    'errors' => $e->errors(),
                ]);
            }
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) use ($json) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return $json('No autenticado. Envía el token Bearer de Sanctum.', 401);
            }
        });

        $exceptions->render(function (AuthorizationException $e, Request $request) use ($json) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return $json('No tienes permiso para esta acción.', 403);
            }
        });

        $exceptions->render(function (InvalidSignatureException $e, Request $request) use ($json) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return $json('El enlace no es válido o ya expiró.', 403);
            }
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) use ($json) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            $status = $e->getStatusCode();

            if ($status === 404) {
                return $json('Recurso no encontrado.', 404);
            }

            if ($status === 403) {
                $message = $e->getMessage() !== '' ? $e->getMessage() : 'Acción no autorizada.';

                return $json($message, 403);
            }

            return null;
        });
    })->create();
