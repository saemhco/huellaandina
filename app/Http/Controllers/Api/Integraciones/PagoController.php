<?php

namespace App\Http\Controllers\Api\Integraciones;

use App\Enums\EstadoIntegracion;
use App\Http\Controllers\Controller;
use App\Http\Requests\Integraciones\CrearPagoRequest;
use App\Http\Resources\PagoResource;
use App\Models\Cita;
use App\Models\Pago;
use App\Services\Pagos\PasarelaPago;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

/**
 * Cobro de una cita (consulta S/ 70, emergencia S/ 140).
 * Depende de PasarelaPago. Hoy el binding es Culqi y no cobra de verdad.
 */
class PagoController extends Controller
{
    public function __construct(private PasarelaPago $pasarela) {}

    #[OA\Get(
        path: '/api/integraciones/pagos',
        operationId: 'listarPagos',
        tags: ['Integraciones'],
        summary: 'Lista intentos de cobro locales',
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'El tutor ve los suyos; el admin ve todos'),
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        $consulta = Pago::query()->latest('id');

        if (! $request->user()->esAdmin()) {
            $consulta->where('user_id', $request->user()->id);
        }

        $pagos = $consulta->paginate(15);

        return $this->ok([
            'items' => PagoResource::collection($pagos->getCollection())->resolve(),
            'meta' => [
                'current_page' => $pagos->currentPage(),
                'last_page' => $pagos->lastPage(),
                'per_page' => $pagos->perPage(),
                'total' => $pagos->total(),
            ],
        ], 'Intentos de cobro.');
    }

    #[OA\Post(
        path: '/api/integraciones/pagos',
        operationId: 'crearPago',
        tags: ['Integraciones'],
        summary: 'Registra un cobro. Culqi no está conectado: responde 501',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['cita_id', 'monto', 'descripcion'],
                properties: [
                    new OA\Property(property: 'cita_id', type: 'integer'),
                    new OA\Property(property: 'monto', type: 'number', example: 70),
                    new OA\Property(property: 'descripcion', type: 'string', example: 'Consulta general'),
                    new OA\Property(property: 'token_culqi', type: 'string', nullable: true, description: 'Token de Culqi (tkn_...). No se envía a ningún lado todavía.'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 501, description: 'Pendiente de integrar Culqi'),
            new OA\Response(response: 403, description: 'La cita es de otro tutor'),
        ]
    )]
    public function store(CrearPagoRequest $request): JsonResponse
    {
        $cita = Cita::query()->findOrFail($request->integer('cita_id'));

        if (! $request->user()->esAdmin() && $cita->user_id !== $request->user()->id) {
            return $this->fail('Solo puedes pagar tus propias citas.', 403);
        }

        $pago = Pago::query()->create([
            'user_id' => $cita->user_id,
            'cita_id' => $cita->id,
            'monto' => $request->input('monto'),
            'moneda' => 'PEN',
            'descripcion' => $request->string('descripcion')->toString(),
            'proveedor' => 'culqi',
            'estado' => EstadoIntegracion::Pendiente,
        ]);

        $token = $request->filled('token_culqi') ? $request->string('token_culqi')->toString() : null;
        $resultado = $this->pasarela->cobrar($pago, $token);

        return $this->fail($resultado->mensaje, 501, [
            'proveedor' => $resultado->proveedor,
            'pago' => new PagoResource($pago),
            'pista' => $resultado->detalle,
        ]);
    }
}
