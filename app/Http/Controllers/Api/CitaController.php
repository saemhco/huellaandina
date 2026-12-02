<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoCita;
use App\Enums\Sede;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cita\StoreCitaRequest;
use App\Http\Requests\Cita\UpdateCitaRequest;
use App\Http\Resources\CitaResource;
use App\Models\Cita;
use App\Models\Mascota;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use OpenApi\Attributes as OA;

/**
 * Mismo patrón que MascotaController, con una relación (la cita pertenece a una mascota).
 * El tutor agenda y cancela; la clínica confirma y marca la atención.
 */
class CitaController extends Controller
{
    #[OA\Get(
        path: '/api/citas',
        operationId: 'listarCitas',
        tags: ['Citas'],
        summary: 'Lista citas',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'estado', in: 'query', schema: new OA\Schema(type: 'string', enum: ['pendiente', 'confirmada', 'atendida', 'cancelada'])),
            new OA\Parameter(name: 'sede', in: 'query', schema: new OA\Schema(type: 'string', enum: ['miraflores', 'san_borja'])),
            new OA\Parameter(name: 'mascota_id', in: 'query', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', default: 15)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Listado paginado'),
            new OA\Response(response: 403, description: 'Correo sin verificar'),
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Cita::class);

        if ($request->filled('estado') && EstadoCita::tryFrom($request->string('estado')->toString()) === null) {
            return $this->fail('El estado indicado no es válido.', 422);
        }

        if ($request->filled('sede') && Sede::tryFrom($request->string('sede')->toString()) === null) {
            return $this->fail('La sede indicada no es válida.', 422);
        }

        $consulta = Cita::query()->with(['mascota', 'tutor']);

        if (! $request->user()->esAdmin()) {
            $consulta->where('user_id', $request->user()->id);
        }

        if ($request->filled('estado')) {
            $consulta->where('estado', $request->string('estado')->toString());
        }

        if ($request->filled('sede')) {
            $consulta->where('sede', $request->string('sede')->toString());
        }

        if ($request->filled('mascota_id')) {
            $consulta->where('mascota_id', $request->integer('mascota_id'));
        }

        $pagina = $consulta->orderBy('fecha_hora')->paginate(min($request->integer('per_page', 15), 100));

        return $this->ok([
            'items' => CitaResource::collection($pagina->getCollection())->resolve(),
            'meta' => [
                'current_page' => $pagina->currentPage(),
                'last_page' => $pagina->lastPage(),
                'per_page' => $pagina->perPage(),
                'total' => $pagina->total(),
            ],
        ], 'Listado de citas.');
    }

    #[OA\Post(
        path: '/api/citas',
        operationId: 'crearCita',
        tags: ['Citas'],
        summary: 'Agenda una cita',
        description: 'Queda en estado pendiente. El tutor solo puede agendar mascotas propias. Sedes: miraflores y san_borja.',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['mascota_id', 'fecha_hora', 'motivo', 'sede'],
                properties: [
                    new OA\Property(property: 'mascota_id', type: 'integer', example: 1),
                    new OA\Property(property: 'fecha_hora', type: 'string', format: 'date-time', example: '2026-12-20T10:30:00'),
                    new OA\Property(property: 'motivo', type: 'string', example: 'Control anual y desparasitación'),
                    new OA\Property(property: 'sede', type: 'string', enum: ['miraflores', 'san_borja']),
                    new OA\Property(property: 'notas', type: 'string', nullable: true),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Cita agendada'),
            new OA\Response(response: 403, description: 'La mascota es de otro tutor'),
            new OA\Response(response: 422, description: 'Datos inválidos'),
        ]
    )]
    public function store(StoreCitaRequest $request): JsonResponse
    {
        $this->authorize('create', Cita::class);

        $mascota = Mascota::query()->findOrFail($request->integer('mascota_id'));

        if (! $request->user()->esAdmin() && $mascota->user_id !== $request->user()->id) {
            return $this->fail('Solo puedes agendar citas para tus mascotas.', 403);
        }

        $cita = Cita::query()->create([
            ...$request->validated(),
            'user_id' => $mascota->user_id,
            'estado' => EstadoCita::Pendiente,
        ]);

        $cita->load(['mascota', 'tutor']);

        return $this->ok(new CitaResource($cita), 'Cita agendada. Queda pendiente de confirmación de recepción.', 201);
    }

    #[OA\Get(
        path: '/api/citas/{cita}',
        operationId: 'verCita',
        tags: ['Citas'],
        summary: 'Muestra una cita',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'cita', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Cita'),
            new OA\Response(response: 403, description: 'Sin permiso'),
            new OA\Response(response: 404, description: 'No existe'),
        ]
    )]
    public function show(Request $request, Cita $cita): JsonResponse
    {
        $this->authorize('view', $cita);

        return $this->ok(new CitaResource($cita->load(['mascota', 'tutor'])), 'Cita encontrada.');
    }

    #[OA\Put(
        path: '/api/citas/{cita}',
        operationId: 'actualizarCita',
        tags: ['Citas'],
        summary: 'Actualiza una cita',
        description: 'El tutor edita fecha, motivo, sede y notas solo si está pendiente, y puede cancelar si está pendiente o confirmada. El admin confirma (confirmada) o cierra (atendida).',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'cita', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'fecha_hora', type: 'string', format: 'date-time'),
                    new OA\Property(property: 'motivo', type: 'string'),
                    new OA\Property(property: 'sede', type: 'string'),
                    new OA\Property(property: 'notas', type: 'string', nullable: true),
                    new OA\Property(property: 'estado', type: 'string', enum: ['pendiente', 'confirmada', 'atendida', 'cancelada']),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Cita actualizada'),
            new OA\Response(response: 403, description: 'Sin permiso'),
            new OA\Response(response: 422, description: 'Transición de estado no permitida'),
        ]
    )]
    public function update(UpdateCitaRequest $request, Cita $cita): JsonResponse
    {
        $data = $request->validated();

        if (! $request->user()->esAdmin()) {
            $rechazo = $this->validarCambioDeTutor($cita, $data);

            if ($rechazo !== null) {
                return $rechazo;
            }
        }

        $cita->fill($data);
        $cita->save();

        return $this->ok(new CitaResource($cita->load(['mascota', 'tutor'])), 'Cita actualizada.');
    }

    #[OA\Delete(
        path: '/api/citas/{cita}',
        operationId: 'eliminarCita',
        tags: ['Citas'],
        summary: 'Elimina una cita pendiente (borrado lógico)',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'cita', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Cita eliminada'),
            new OA\Response(response: 403, description: 'Solo se puede eliminar una cita pendiente propia, o cualquiera siendo admin'),
        ]
    )]
    public function destroy(Request $request, Cita $cita): JsonResponse
    {
        $this->authorize('delete', $cita);
        $cita->delete();

        return $this->ok(null, 'Cita eliminada.');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function validarCambioDeTutor(Cita $cita, array $data): ?JsonResponse
    {
        $estado = $data['estado'] ?? null;
        $cambiaDatos = Arr::hasAny($data, ['fecha_hora', 'motivo', 'sede', 'notas']);

        if ($cambiaDatos && $cita->estado !== EstadoCita::Pendiente) {
            return $this->fail('Solo puedes modificar una cita que sigue pendiente.', 422);
        }

        if (is_string($estado) && $estado !== EstadoCita::Cancelada->value && $estado !== $cita->estado->value) {
            return $this->fail('Solo puedes cancelar tu cita. Recepción confirma o marca la atención.', 403);
        }

        if ($estado === EstadoCita::Cancelada->value && ! in_array($cita->estado, [EstadoCita::Pendiente, EstadoCita::Confirmada], true)) {
            return $this->fail('Esta cita ya no se puede cancelar.', 422);
        }

        return null;
    }
}
