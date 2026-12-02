<?php

namespace App\Models;

use App\Enums\EstadoIntegracion;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'cita_id',
    'monto',
    'moneda',
    'descripcion',
    'proveedor',
    'estado',
    'referencia_externa',
])]
class Pago extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'monto' => 'decimal:2',
            'estado' => EstadoIntegracion::class,
        ];
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function cita(): BelongsTo
    {
        return $this->belongsTo(Cita::class);
    }
}
