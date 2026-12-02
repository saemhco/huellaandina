<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MascotaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tutor_id' => $this->user_id,
            'nombre' => $this->nombre,
            'especie' => $this->especie?->value,
            'raza' => $this->raza,
            'sexo' => $this->sexo?->value,
            'fecha_nacimiento' => $this->fecha_nacimiento?->toDateString(),
            'peso_kg' => $this->peso_kg,
            'esterilizado' => $this->esterilizado,
            'notas' => $this->notas,
            'tutor' => $this->whenLoaded('tutor', fn () => [
                'id' => $this->tutor->id,
                'name' => $this->tutor->name,
                'email' => $this->tutor->email,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
