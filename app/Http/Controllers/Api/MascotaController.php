<?php

namespace App\Http\Controllers\Api;

use App\Enums\Especie;
use App\Http\Controllers\Controller;
use App\Http\Requests\Mascota\StoreMascotaRequest;
use App\Http\Requests\Mascota\UpdateMascotaRequest;
use App\Http\Resources\MascotaResource;
use App\Models\Mascota;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

/**
 * PLANTILLA DE CRUD.
 *
 * Copia este controlador junto con su Form Request, Resource, Policy,
 * modelo, migración y factory cuando agregues otra entidad de la clínica
 * (por ejemplo Vacuna o HistoriaClinica).
 *
 * Flujo: ruta apiResource → Form Request → Policy → Modelo → Resource → ApiResponse.
 */
class MascotaController extends Controller
{
    #[OA\Get(
        path: '/api/mascotas',
        operationId: 'listarMascotas',
        tags: ['Mascotas'],
        summary: 'Lista mascotas',
        description: 'El tutor ve solo las suyas. El admin ve la ficha de ambas sedes.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'q', in: 'query', description: 'Busca por nombre', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'especie', in: 'query', schema: new OA\Schema(type: 'string', enum: ['perro', 'gato', 'ave', 'conejo', 'otro'])),
            new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', default: 15)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Listado paginado en data.items y data.meta'),
            new OA\Response(response: 401, description: 'No autenticado'),
            new OA\Response(response: 403, description: 'Correo sin verificar'),
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Mascota::class);

        if ($request->filled('especie') && Especie::tryFrom($request->string('especie')->toString()) === null) {
            return $this->fail('La especie indicada no es válida.', 422);
        }

        $consulta = Mascota::query()->with('tutor');

        if (! $request->user()->esAdmin()) {
            $consulta->where('user_id', $request->user()->id);
        }

        if ($request->filled('especie')) {
            $consulta->where('especie', $request->string('especie')->toString());
        }

        if ($request->filled('q')) {
            $consulta->where('nombre', 'like', '%'.$request->string('q')->toString().'%');
        }

        $pagina = $consulta->latest('id')->paginate(min($request->integer('per_page', 15), 100));

        return $this->ok([
            'items' => MascotaResource::collection($pagina->getCollection())->resolve(),
            'meta' => [
                'current_page' => $pagina->currentPage(),
                'last_page' => $pagina->lastPage(),
                'per_page' => $pagina->perPage(),
                'total' => $pagina->total(),
            ],
        ], 'Listado de mascotas.');
    }

    #[OA\Post(
        path: '/api/mascotas',
        operationId: 'crearMascota',
        tags: ['Mascotas'],
        summary: 'Registra una mascota',
        description: 'El tutor queda como dueño. El admin debe enviar tutor_id.',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['nombre', 'especie', 'sexo'],
                properties: [
                    new OA\Property(property: 'tutor_id', type: 'integer', nullable: true, description: 'Obligatorio si el token es admin'),
                    new OA\Property(property: 'nombre', type: 'string', example: 'Luna'),
                    new OA\Property(property: 'especie', type: 'string', enum: ['perro', 'gato', 'ave', 'conejo', 'otro']),
                    new OA\Property(property: 'raza', type: 'string', nullable: true, example: 'Labrador'),
                    new OA\Property(property: 'sexo', type: 'string', enum: ['macho', 'hembra', 'desconocido']),
                    new OA\Property(property: 'fecha_nacimiento', type: 'string', format: 'date', nullable: true),
                    new OA\Property(property: 'peso_kg', type: 'number', nullable: true, example: 18.5),
                    new OA\Property(property: 'esterilizado', type: 'boolean', example: false),
                    new OA\Property(property: 'notas', type: 'string', nullable: true),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Mascota creada'),
            new OA\Response(response: 422, description: 'Datos inválidos'),
        ]
    )]
    public function store(StoreMascotaRequest $request): JsonResponse
    {
        $this->authorize('create', Mascota::class);

        $data = $request->validated();
        $tutorId = $request->user()->esAdmin() ? $data['tutor_id'] : $request->user()->id;
        unset($data['tutor_id']);

        $mascota = Mascota::query()->create([
            ...$data,
            'user_id' => $tutorId,
            'esterilizado' => $data['esterilizado'] ?? false,
        ]);

        $mascota->load('tutor');

        return $this->ok(new MascotaResource($mascota), 'Mascota registrada.', 201);
    }

    #[OA\Get(
        path: '/api/mascotas/{mascota}',
        operationId: 'verMascota',
        tags: ['Mascotas'],
        summary: 'Muestra una mascota',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'mascota', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Mascota'),
            new OA\Response(response: 403, description: 'La mascota es de otro tutor'),
            new OA\Response(response: 404, description: 'No existe'),
        ]
    )]
    public function show(Request $request, Mascota $mascota): JsonResponse
    {
        $this->authorize('view', $mascota);

        return $this->ok(new MascotaResource($mascota->load('tutor')), 'Mascota encontrada.');
    }

    #[OA\Put(
        path: '/api/mascotas/{mascota}',
        operationId: 'actualizarMascota',
        tags: ['Mascotas'],
        summary: 'Actualiza una mascota',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'mascota', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'nombre', type: 'string'),
                    new OA\Property(property: 'especie', type: 'string'),
                    new OA\Property(property: 'raza', type: 'string', nullable: true),
                    new OA\Property(property: 'sexo', type: 'string'),
                    new OA\Property(property: 'fecha_nacimiento', type: 'string', format: 'date', nullable: true),
                    new OA\Property(property: 'peso_kg', type: 'number', nullable: true),
                    new OA\Property(property: 'esterilizado', type: 'boolean'),
                    new OA\Property(property: 'notas', type: 'string', nullable: true),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Mascota actualizada'),
            new OA\Response(response: 403, description: 'Sin permiso'),
            new OA\Response(response: 422, description: 'Datos inválidos'),
        ]
    )]
    public function update(UpdateMascotaRequest $request, Mascota $mascota): JsonResponse
    {
        $mascota->fill($request->validated());
        $mascota->save();

        return $this->ok(new MascotaResource($mascota->load('tutor')), 'Mascota actualizada.');
    }

    #[OA\Delete(
        path: '/api/mascotas/{mascota}',
        operationId: 'eliminarMascota',
        tags: ['Mascotas'],
        summary: 'Elimina una mascota (borrado lógico)',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'mascota', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Mascota eliminada'),
            new OA\Response(response: 403, description: 'Sin permiso'),
        ]
    )]
    public function destroy(Request $request, Mascota $mascota): JsonResponse
    {
        $this->authorize('delete', $mascota);
        $mascota->delete();

        return $this->ok(null, 'Mascota eliminada.');
    }
}
