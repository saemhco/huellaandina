<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PagoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tutor_id' => $this->user_id,
            'cita_id' => $this->cita_id,
            'monto' => $this->monto,
            'moneda' => $this->moneda,
            'descripcion' => $this->descripcion,
            'proveedor' => $this->proveedor,
            'estado' => $this->estado?->value,
            'referencia_externa' => $this->referencia_externa,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
