<?php

namespace App\Models;

use App\Enums\Especie;
use App\Enums\SexoMascota;
use Database\Factories\MascotaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'user_id',
    'nombre',
    'especie',
    'raza',
    'sexo',
    'fecha_nacimiento',
    'peso_kg',
    'esterilizado',
    'notas',
])]
class Mascota extends Model
{
    /** @use HasFactory<MascotaFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'especie' => Especie::class,
            'sexo' => SexoMascota::class,
            'fecha_nacimiento' => 'date',
            'peso_kg' => 'decimal:2',
            'esterilizado' => 'boolean',
        ];
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function citas(): HasMany
    {
        return $this->hasMany(Cita::class);
    }
}
