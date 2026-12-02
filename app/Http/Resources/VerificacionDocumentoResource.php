<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VerificacionDocumentoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tipo_documento' => $this->tipo_documento,
            'numero' => $this->numero,
            'proveedor' => $this->proveedor,
            'estado' => $this->estado?->value,
            'resultado' => $this->resultado,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
