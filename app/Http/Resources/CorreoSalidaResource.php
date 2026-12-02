<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CorreoSalidaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'destinatario' => $this->destinatario,
            'asunto' => $this->asunto,
            'cuerpo' => $this->cuerpo,
            'proveedor' => $this->proveedor,
            'estado' => $this->estado?->value,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
