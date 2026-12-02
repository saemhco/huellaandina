<?php

namespace App\Models;

use App\Enums\EstadoIntegracion;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'destinatario',
    'asunto',
    'cuerpo',
    'proveedor',
    'estado',
])]
class CorreoSalida extends Model
{
    protected $table = 'correos_salida';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'estado' => EstadoIntegracion::class,
        ];
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
