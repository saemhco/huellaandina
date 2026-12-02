<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CitaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'mascota_id' => $this->mascota_id,
            'tutor_id' => $this->user_id,
            'fecha_hora' => $this->fecha_hora?->toIso8601String(),
            'motivo' => $this->motivo,
            'estado' => $this->estado?->value,
            'sede' => $this->sede?->value,
            'notas' => $this->notas,
            'mascota' => $this->whenLoaded('mascota', fn () => [
                'id' => $this->mascota->id,
                'nombre' => $this->mascota->nombre,
                'especie' => $this->mascota->especie?->value,
            ]),
            'tutor' => $this->whenLoaded('tutor', fn () => [
                'id' => $this->tutor->id,
                'name' => $this->tutor->name,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
