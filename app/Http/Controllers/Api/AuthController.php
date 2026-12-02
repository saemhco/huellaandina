<?php

namespace App\Http\Controllers\Api;

use App\Enums\RolUsuario;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use OpenApi\Attributes as OA;

class AuthController extends Controller
{
    #[OA\Post(
        path: '/api/registro',
        operationId: 'registro',
        tags: ['Autenticación'],
        summary: 'Registra un tutor',
        description: 'Crea la cuenta con rol tutor y envía la verificación de correo. Con MAIL_MAILER=log el mensaje queda en storage/logs/laravel.log.',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'email', 'password', 'password_confirmation', 'telefono', 'dni'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Andrés Salazar'),
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'andres@correo.pe'),
                    new OA\Property(property: 'password', type: 'string', format: 'password', example: 'secreto123'),
                    new OA\Property(property: 'password_confirmation', type: 'string', format: 'password', example: 'secreto123'),
                    new OA\Property(property: 'telefono', type: 'string', example: '987654321'),
                    new OA\Property(property: 'dni', type: 'string', example: '45678912'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Tutor registrado. El token ya sirve para reenviar la verificación; mascotas y citas exigen correo verificado.'),
            new OA\Response(response: 422, description: 'Datos inválidos'),
        ]
    )]
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'telefono' => $data['telefono'],
            'dni' => $data['dni'],
            'rol' => RolUsuario::Tutor,
        ]);

        $user->sendEmailVerificationNotification();

        return $this->ok([
            'token' => $user->createToken('api')->plainTextToken,
            'token_type' => 'Bearer',
            'usuario' => new UserResource($user),
        ], 'Cuenta creada. Revisa el correo de verificación (en local, storage/logs/laravel.log).', 201);
    }

    #[OA\Post(
        path: '/api/ingreso',
        operationId: 'ingreso',
        tags: ['Autenticación'],
        summary: 'Inicia sesión y devuelve un token Bearer',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['email', 'password'],
                properties: [
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'tutor@huellaandina.pe'),
                    new OA\Property(property: 'password', type: 'string', format: 'password', example: 'password'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Sesión iniciada'),
            new OA\Response(response: 401, description: 'Credenciales incorrectas'),
            new OA\Response(response: 422, description: 'Datos inválidos'),
        ]
    )]
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::query()->where('email', $request->string('email'))->first();

        if ($user === null || ! Hash::check($request->string('password')->toString(), $user->password)) {
            return $this->fail('Correo o contraseña incorrectos.', 401);
        }

        return $this->ok([
            'token' => $user->createToken('api')->plainTextToken,
            'token_type' => 'Bearer',
            'usuario' => new UserResource($user),
        ], 'Sesión iniciada.');
    }

    #[OA\Post(
        path: '/api/salida',
        operationId: 'salida',
        tags: ['Autenticación'],
        summary: 'Cierra la sesión actual (revoca el token)',
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Token revocado'),
            new OA\Response(response: 401, description: 'No autenticado'),
        ]
    )]
    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()?->currentAccessToken();

        if (is_object($token) && method_exists($token, 'delete')) {
            $token->delete();
        }

        return $this->ok(null, 'Sesión cerrada.');
    }

    #[OA\Get(
        path: '/api/email/verificar/{id}/{hash}',
        operationId: 'verificarCorreo',
        tags: ['Autenticación'],
        summary: 'Verifica el correo con el enlace firmado',
        description: 'El enlace llega en el correo (o en el log). No requiere token Bearer; la firma de la URL es la autorización.',
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'hash', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'expires', in: 'query', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'signature', in: 'query', required: true, schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Correo verificado'),
            new OA\Response(response: 403, description: 'Enlace inválido o hash incorrecto'),
        ]
    )]
    public function verifyEmail(Request $request, int $id, string $hash): JsonResponse
    {
        $user = User::query()->findOrFail($id);

        if (! hash_equals($hash, sha1($user->getEmailForVerification()))) {
            return $this->fail('El enlace de verificación no corresponde a este usuario.', 403);
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return $this->ok(new UserResource($user->fresh()), 'Correo verificado correctamente.');
    }

    #[OA\Post(
        path: '/api/email/reenviar',
        operationId: 'reenviarVerificacion',
        tags: ['Autenticación'],
        summary: 'Reenvía el correo de verificación',
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Correo reenviado o ya estaba verificado'),
            new OA\Response(response: 401, description: 'No autenticado'),
        ]
    )]
    public function resendVerification(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return $this->ok(null, 'Tu correo ya está verificado.');
        }

        $user->sendEmailVerificationNotification();

        return $this->ok(null, 'Enviamos otro enlace de verificación. En local está en storage/logs/laravel.log.');
    }

    #[OA\Post(
        path: '/api/olvide-contrasena',
        operationId: 'olvideContrasena',
        tags: ['Autenticación'],
        summary: 'Solicita el token de restablecimiento',
        description: 'La respuesta no revela si el correo existe. El token viaja en el cuerpo del correo y, con el mailer log, se lee en storage/logs/laravel.log.',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['email'],
                properties: [
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'tutor@huellaandina.pe'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Solicitud aceptada'),
            new OA\Response(response: 429, description: 'Demasiados intentos'),
        ]
    )]
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $status = Password::sendResetLink($request->only('email'));

        if ($status === Password::RESET_THROTTLED) {
            return $this->fail('Espera un momento antes de solicitar otro correo.', 429);
        }

        return $this->ok(null, 'Si el correo está registrado, enviamos las instrucciones. En local el mensaje queda en storage/logs/laravel.log.');
    }

    #[OA\Post(
        path: '/api/restablecer-contrasena',
        operationId: 'restablecerContrasena',
        tags: ['Autenticación'],
        summary: 'Restablece la contraseña con el token del correo',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['email', 'token', 'password', 'password_confirmation'],
                properties: [
                    new OA\Property(property: 'email', type: 'string', format: 'email'),
                    new OA\Property(property: 'token', type: 'string'),
                    new OA\Property(property: 'password', type: 'string', format: 'password'),
                    new OA\Property(property: 'password_confirmation', type: 'string', format: 'password'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Contraseña actualizada'),
            new OA\Response(response: 422, description: 'Token inválido o datos incorrectos'),
        ]
    )]
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                $user->forceFill(['password' => $password])->save();
                $user->tokens()->delete();
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return $this->fail($this->mensajeReset($status), 422);
        }

        return $this->ok(null, 'Contraseña actualizada. Vuelve a iniciar sesión.');
    }

    private function mensajeReset(string $status): string
    {
        return match ($status) {
            Password::INVALID_TOKEN => 'El token de restablecimiento no es válido o ya expiró.',
            Password::INVALID_USER => 'No encontramos un usuario con ese correo.',
            Password::RESET_THROTTLED => 'Espera un momento antes de solicitar otro correo.',
            default => 'No se pudo restablecer la contraseña.',
        };
    }
}
