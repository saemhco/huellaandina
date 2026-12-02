<?php

namespace Database\Factories;

use App\Enums\Especie;
use App\Enums\SexoMascota;
use App\Models\Mascota;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Mascota>
 */
class MascotaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->tutor(),
            'nombre' => fake()->randomElement(['Luna', 'Killa', 'Mishi', 'Puma', 'Coco', 'Inti']),
            'especie' => fake()->randomElement(Especie::cases()),
            'raza' => fake()->optional()->word(),
            'sexo' => fake()->randomElement(SexoMascota::cases()),
            'fecha_nacimiento' => fake()->optional()->date(),
            'peso_kg' => fake()->randomFloat(2, 0.4, 40),
            'esterilizado' => fake()->boolean(),
            'notas' => fake()->optional()->sentence(),
        ];
    }
}
