<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdatePasswordRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use OpenApi\Attributes as OA;

class PerfilController extends Controller
{
    #[OA\Get(
        path: '/api/perfil',
        operationId: 'verPerfil',
        tags: ['Autenticación'],
        summary: 'Devuelve el perfil del token actual',
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Perfil'),
            new OA\Response(response: 401, description: 'No autenticado'),
        ]
    )]
    public function show(Request $request): JsonResponse
    {
        return $this->ok(new UserResource($request->user()), 'Perfil obtenido.');
    }

    #[OA\Put(
        path: '/api/perfil',
        operationId: 'actualizarPerfil',
        tags: ['Autenticación'],
        summary: 'Actualiza nombre, teléfono o DNI',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Andrés Salazar'),
                    new OA\Property(property: 'telefono', type: 'string', example: '987654321'),
                    new OA\Property(property: 'dni', type: 'string', example: '45678912'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Perfil actualizado'),
            new OA\Response(response: 422, description: 'Datos inválidos'),
        ]
    )]
    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->fill($request->validated());
        $user->save();

        return $this->ok(new UserResource($user), 'Perfil actualizado.');
    }

    #[OA\Put(
        path: '/api/perfil/contrasena',
        operationId: 'cambiarContrasena',
        tags: ['Autenticación'],
        summary: 'Cambia la contraseña del usuario autenticado',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['current_password', 'password', 'password_confirmation'],
                properties: [
                    new OA\Property(property: 'current_password', type: 'string', format: 'password'),
                    new OA\Property(property: 'password', type: 'string', format: 'password'),
                    new OA\Property(property: 'password_confirmation', type: 'string', format: 'password'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Contraseña actualizada'),
            new OA\Response(response: 422, description: 'La contraseña actual no coincide o los datos son inválidos'),
        ]
    )]
    public function updatePassword(UpdatePasswordRequest $request): JsonResponse
    {
        $user = $request->user();

        if (! Hash::check($request->string('current_password')->toString(), $user->password)) {
            return $this->fail('La contraseña actual no coincide.', 422, [
                'errors' => [
                    'current_password' => ['La contraseña actual no coincide.'],
                ],
            ]);
        }

        $user->forceFill(['password' => $request->string('password')->toString()])->save();

        $tokenActual = $user->currentAccessToken();
        $user->tokens()->when($tokenActual, fn ($query) => $query->whereKeyNot($tokenActual->id))->delete();

        return $this->ok(null, 'Contraseña actualizada.');
    }
}
