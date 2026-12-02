<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConsultaIaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'mascota_id' => $this->mascota_id,
            'prompt' => $this->prompt,
            'respuesta' => $this->respuesta,
            'proveedor' => $this->proveedor,
            'estado' => $this->estado?->value,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
