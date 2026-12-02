<?php

namespace Database\Factories;

use App\Enums\EstadoCita;
use App\Enums\Sede;
use App\Models\Cita;
use App\Models\Mascota;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cita>
 */
class CitaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'mascota_id' => Mascota::factory(),
            'user_id' => function (array $attributes) {
                return Mascota::query()->findOrFail($attributes['mascota_id'])->user_id;
            },
            'fecha_hora' => now()->addDays(3)->setTime(10, 30),
            'motivo' => 'Consulta de control',
            'estado' => EstadoCita::Pendiente,
            'sede' => Sede::Miraflores,
            'notas' => null,
        ];
    }

    public function para(Mascota $mascota): static
    {
        return $this->state([
            'mascota_id' => $mascota->id,
            'user_id' => $mascota->user_id,
        ]);
    }
}
