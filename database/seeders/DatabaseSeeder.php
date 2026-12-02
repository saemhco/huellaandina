<?php

namespace Database\Seeders;

use App\Enums\Especie;
use App\Enums\EstadoCita;
use App\Enums\Sede;
use App\Enums\SexoMascota;
use App\Models\Cita;
use App\Models\Mascota;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $admin = User::factory()->admin()->create([
            'name' => 'Lucía Quispe',
            'email' => 'admin@huellaandina.pe',
            'telefono' => '999111222',
            'dni' => '70123456',
        ]);

        $andres = User::factory()->tutor()->create([
            'name' => 'Andrés Salazar',
            'email' => 'tutor@huellaandina.pe',
            'telefono' => '987654321',
            'dni' => '45678912',
        ]);

        $camila = User::factory()->tutor()->create([
            'name' => 'Camila Ríos',
            'email' => 'camila@huellaandina.pe',
            'telefono' => '912345678',
            'dni' => '40876543',
        ]);

        $diego = User::factory()->tutor()->unverified()->create([
            'name' => 'Diego Paredes',
            'email' => 'nuevo@huellaandina.pe',
            'telefono' => '987000111',
            'dni' => '71234567',
        ]);

        $diego->sendEmailVerificationNotification();

        $luna = Mascota::query()->create([
            'user_id' => $andres->id,
            'nombre' => 'Luna',
            'especie' => Especie::Perro,
            'raza' => 'Labrador',
            'sexo' => SexoMascota::Hembra,
            'fecha_nacimiento' => '2022-04-11',
            'peso_kg' => 24.5,
            'esterilizado' => true,
            'notas' => 'Alérgica al pollo. Vacuna séxtuple al día en la sede de Miraflores.',
        ]);

        $mishi = Mascota::query()->create([
            'user_id' => $andres->id,
            'nombre' => 'Mishi',
            'especie' => Especie::Gato,
            'raza' => 'Criollo',
            'sexo' => SexoMascota::Hembra,
            'fecha_nacimiento' => '2024-01-20',
            'peso_kg' => 3.8,
            'esterilizado' => false,
            'notas' => null,
        ]);

        Mascota::query()->create([
            'user_id' => $camila->id,
            'nombre' => 'Killa',
            'especie' => Especie::Gato,
            'raza' => 'Siamés',
            'sexo' => SexoMascota::Macho,
            'fecha_nacimiento' => '2021-09-02',
            'peso_kg' => 4.6,
            'esterilizado' => true,
            'notas' => 'Viene a San Borja. No se deja revisar las orejas.',
        ]);

        Cita::query()->create([
            'mascota_id' => $luna->id,
            'user_id' => $andres->id,
            'fecha_hora' => now()->addDays(2)->setTime(10, 30),
            'motivo' => 'Control anual y desparasitación',
            'estado' => EstadoCita::Pendiente,
            'sede' => Sede::Miraflores,
            'notas' => 'Pedir muestra de heces.',
        ]);

        Cita::query()->create([
            'mascota_id' => $mishi->id,
            'user_id' => $andres->id,
            'fecha_hora' => now()->addDays(4)->setTime(16, 0),
            'motivo' => 'Esterilización',
            'estado' => EstadoCita::Confirmada,
            'sede' => Sede::SanBorja,
            'notas' => 'Ayuno de 8 horas. Confirmada por '.$admin->name.'.',
        ]);
    }
}
