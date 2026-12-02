<?php

namespace App\Http\Controllers\Api\Integraciones;

use App\Enums\EstadoIntegracion;
use App\Http\Controllers\Controller;
use App\Http\Requests\Integraciones\VerificarDocumentoRequest;
use App\Http\Resources\VerificacionDocumentoResource;
use App\Models\VerificacionDocumento;
use App\Services\Externos\ServicioExterno;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

/**
 * Ejemplo del patrón genérico de servicios externos.
 * Este controlador habla con ServicioExterno. Hoy está enlazado a
 * ValidadorDocumentoApiPeru; para cambiar de proveedor se edita el
 * Service Provider, no esta clase.
 */
class DocumentoController extends Controller
{
    public function __construct(private ServicioExterno $servicio) {}

    #[OA\Get(
        path: '/api/integraciones/documentos',
        operationId: 'listarVerificacionesDocumento',
        tags: ['Integraciones'],
        summary: 'Lista consultas de DNI preparadas',
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Listado local'),
            new OA\Response(response: 403, description: 'Solo administración'),
        ]
    )]
    public function index(): JsonResponse
    {
        $filas = VerificacionDocumento::query()->latest('id')->paginate(15);

        return $this->ok([
            'items' => VerificacionDocumentoResource::collection($filas->getCollection())->resolve(),
            'meta' => [
                'current_page' => $filas->currentPage(),
                'last_page' => $filas->lastPage(),
                'per_page' => $filas->perPage(),
                'total' => $filas->total(),
            ],
        ], 'Consultas de documento.');
    }

    #[OA\Post(
        path: '/api/integraciones/documentos',
        operationId: 'verificarDocumento',
        tags: ['Integraciones'],
        summary: 'Contrasta un DNI. ApiPeru no está conectado: responde 501',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['tipo_documento', 'numero'],
                properties: [
                    new OA\Property(property: 'tipo_documento', type: 'string', example: 'dni'),
                    new OA\Property(property: 'numero', type: 'string', example: '70123456'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 501, description: 'Pendiente de integrar el proveedor'),
            new OA\Response(response: 422, description: 'Datos inválidos'),
        ]
    )]
    public function store(VerificarDocumentoRequest $request): JsonResponse
    {
        $payload = $request->validated();

        $fila = VerificacionDocumento::query()->create([
            'user_id' => $request->user()->id,
            'tipo_documento' => $payload['tipo_documento'],
            'numero' => $payload['numero'],
            'proveedor' => $this->servicio->proveedor(),
            'estado' => EstadoIntegracion::Pendiente,
        ]);

        $resultado = $this->servicio->ejecutar($payload);

        return $this->fail($resultado->mensaje, 501, [
            'proveedor' => $resultado->proveedor,
            'verificacion' => new VerificacionDocumentoResource($fila),
            'pista' => $resultado->detalle,
        ]);
    }
}
