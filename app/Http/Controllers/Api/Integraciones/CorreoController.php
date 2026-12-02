<?php

namespace App\Http\Controllers\Api\Integraciones;

use App\Enums\EstadoIntegracion;
use App\Http\Controllers\Controller;
use App\Http\Requests\Integraciones\EnviarCorreoRequest;
use App\Http\Resources\CorreoSalidaResource;
use App\Models\CorreoSalida;
use App\Services\Correo\CorreoTransaccional;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

/**
 * Recordatorios de cita. Depende de CorreoTransaccional, no de SMTP.
 * El proveedor se elige en IntegrationServiceProvider.
 */
class CorreoController extends Controller
{
    public function __construct(private CorreoTransaccional $correo) {}

    #[OA\Get(
        path: '/api/integraciones/correos',
        operationId: 'listarCorreosSalida',
        tags: ['Integraciones'],
        summary: 'Lista recordatorios preparados (aún no enviados por SMTP)',
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Listado local'),
            new OA\Response(response: 403, description: 'Solo administración'),
        ]
    )]
    public function index(): JsonResponse
    {
        $correos = CorreoSalida::query()->latest('id')->paginate(15);

        return $this->ok([
            'items' => CorreoSalidaResource::collection($correos->getCollection())->resolve(),
            'meta' => [
                'current_page' => $correos->currentPage(),
                'last_page' => $correos->lastPage(),
                'per_page' => $correos->perPage(),
                'total' => $correos->total(),
            ],
        ], 'Recordatorios registrados en la clínica.');
    }

    #[OA\Post(
        path: '/api/integraciones/correos',
        operationId: 'enviarCorreo',
        tags: ['Integraciones'],
        summary: 'Prepara un recordatorio. SMTP no está conectado: responde 501',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['destinatario', 'asunto', 'cuerpo'],
                properties: [
                    new OA\Property(property: 'destinatario', type: 'string', format: 'email'),
                    new OA\Property(property: 'asunto', type: 'string', example: 'Recordatorio de cita — Luna'),
                    new OA\Property(property: 'cuerpo', type: 'string', example: 'Te esperamos el martes en Miraflores.'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 501, description: 'Pendiente de integrar SMTP'),
            new OA\Response(response: 422, description: 'Datos inválidos'),
        ]
    )]
    public function store(EnviarCorreoRequest $request): JsonResponse
    {
        $salida = CorreoSalida::query()->create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
            'proveedor' => 'smtp',
            'estado' => EstadoIntegracion::Pendiente,
        ]);

        $resultado = $this->correo->enviar($salida);

        return $this->fail($resultado->mensaje, 501, [
            'proveedor' => $resultado->proveedor,
            'correo' => new CorreoSalidaResource($salida),
            'pista' => $resultado->detalle,
        ]);
    }
}
