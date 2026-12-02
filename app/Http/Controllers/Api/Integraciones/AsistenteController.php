<?php

namespace App\Http\Controllers\Api\Integraciones;

use App\Enums\EstadoIntegracion;
use App\Http\Controllers\Controller;
use App\Http\Requests\Integraciones\ConsultarAsistenteRequest;
use App\Http\Resources\ConsultaIaResource;
use App\Models\ConsultaIa;
use App\Models\Mascota;
use App\Services\Ia\AsistenteIa;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

/**
 * Triaje para recepción. Depende de AsistenteIa; el binding actual es Groq y no llama a la API.
 */
class AsistenteController extends Controller
{
    public function __construct(private AsistenteIa $asistente) {}

    #[OA\Get(
        path: '/api/integraciones/asistente',
        operationId: 'listarConsultasIa',
        tags: ['Integraciones'],
        summary: 'Lista consultas de triaje guardadas localmente',
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Listado local, sin respuesta del modelo'),
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        $consulta = ConsultaIa::query()->latest('id');

        if (! $request->user()->esAdmin()) {
            $consulta->where('user_id', $request->user()->id);
        }

        $filas = $consulta->paginate(15);

        return $this->ok([
            'items' => ConsultaIaResource::collection($filas->getCollection())->resolve(),
            'meta' => [
                'current_page' => $filas->currentPage(),
                'last_page' => $filas->lastPage(),
                'per_page' => $filas->perPage(),
                'total' => $filas->total(),
            ],
        ], 'Consultas de triaje.');
    }

    #[OA\Post(
        path: '/api/integraciones/asistente',
        operationId: 'consultarAsistente',
        tags: ['Integraciones'],
        summary: 'Pide orientación de triaje. Groq no está conectado: responde 501',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['sintomas'],
                properties: [
                    new OA\Property(property: 'mascota_id', type: 'integer', nullable: true),
                    new OA\Property(property: 'sintomas', type: 'string', example: 'Luna no come desde ayer y vomitó dos veces.'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 501, description: 'Pendiente de integrar Groq'),
            new OA\Response(response: 403, description: 'La mascota es de otro tutor'),
        ]
    )]
    public function store(ConsultarAsistenteRequest $request): JsonResponse
    {
        $mascota = null;

        if ($request->filled('mascota_id')) {
            $mascota = Mascota::query()->findOrFail($request->integer('mascota_id'));

            if (! $request->user()->esAdmin() && $mascota->user_id !== $request->user()->id) {
                return $this->fail('Solo puedes consultar por tus mascotas.', 403);
            }
        }

        $sintomas = $request->string('sintomas')->toString();

        $fila = ConsultaIa::query()->create([
            'user_id' => $request->user()->id,
            'mascota_id' => $mascota?->id,
            'prompt' => $sintomas,
            'respuesta' => null,
            'proveedor' => 'groq',
            'estado' => EstadoIntegracion::Pendiente,
        ]);

        $resultado = $this->asistente->consultar($sintomas, $mascota);

        return $this->fail($resultado->mensaje, 501, [
            'proveedor' => $resultado->proveedor,
            'consulta' => new ConsultaIaResource($fila),
            'pista' => $resultado->detalle,
        ]);
    }
}
