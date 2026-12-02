<?php

namespace App\Models;

use App\Enums\EstadoIntegracion;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'tipo_documento',
    'numero',
    'proveedor',
    'estado',
    'resultado',
])]
class VerificacionDocumento extends Model
{
    protected $table = 'verificaciones_documento';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'estado' => EstadoIntegracion::class,
            'resultado' => 'array',
        ];
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
