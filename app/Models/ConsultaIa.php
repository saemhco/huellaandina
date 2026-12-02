<?php

namespace App\Models;

use App\Enums\EstadoIntegracion;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'mascota_id',
    'prompt',
    'respuesta',
    'proveedor',
    'estado',
])]
class ConsultaIa extends Model
{
    protected $table = 'consultas_ia';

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

    public function mascota(): BelongsTo
    {
        return $this->belongsTo(Mascota::class);
    }
}
