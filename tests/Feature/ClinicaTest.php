<?php

namespace Tests\Feature;

use App\Models\Cita;
use App\Models\Mascota;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClinicaTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_tutor_gestiona_sus_mascotas_y_no_las_de_otro(): void
    {
        $andres = User::factory()->tutor()->create();
        $camila = User::factory()->tutor()->create();
        $ajena = Mascota::factory()->create(['user_id' => $camila->id, 'nombre' => 'Killa']);

        $crear = $this->withToken($andres->createToken('api')->plainTextToken)->postJson('/api/mascotas', [
            'nombre' => 'Luna',
            'especie' => 'perro',
            'sexo' => 'hembra',
            'raza' => 'Labrador',
            'peso_kg' => 18.5,
            'esterilizado' => true,
        ]);

        $crear->assertCreated()->assertJsonPath('data.tutor_id', $andres->id);
        $id = $crear->json('data.id');

        $this->withToken($andres->createToken('api')->plainTextToken)
            ->getJson('/api/mascotas?q=Luna')
            ->assertOk()
            ->assertJsonPath('data.meta.total', 1)
            ->assertJsonPath('data.items.0.nombre', 'Luna');

        $this->withToken($andres->createToken('api')->plainTextToken)
            ->putJson('/api/mascotas/'.$id, ['peso_kg' => 19.2])
            ->assertOk()
            ->assertJsonPath('data.peso_kg', '19.20');

        $this->withToken($andres->createToken('api')->plainTextToken)
            ->getJson('/api/mascotas/'.$ajena->id)
            ->assertForbidden();

        $this->withToken($andres->createToken('api')->plainTextToken)
            ->deleteJson('/api/mascotas/'.$id)
            ->assertOk();

        $this->assertSoftDeleted('mascotas', ['id' => $id]);
    }

    public function test_el_admin_registra_una_mascota_para_un_tutor(): void
    {
        $admin = User::factory()->admin()->create();
        $tutor = User::factory()->tutor()->create();

        $this->withToken($admin->createToken('api')->plainTextToken)->postJson('/api/mascotas', [
            'tutor_id' => $tutor->id,
            'nombre' => 'Inti',
            'especie' => 'ave',
            'sexo' => 'desconocido',
        ])->assertCreated()->assertJsonPath('data.tutor_id', $tutor->id);

        $this->withToken($tutor->createToken('api')->plainTextToken)->postJson('/api/mascotas', [
            'tutor_id' => $admin->id,
            'nombre' => 'No',
            'especie' => 'gato',
            'sexo' => 'macho',
        ])->assertStatus(422);
    }

    public function test_un_correo_sin_verificar_no_entra_a_la_agenda(): void
    {
        $user = User::factory()->tutor()->unverified()->create();

        $this->withToken($user->createToken('api')->plainTextToken)
            ->getJson('/api/mascotas')
            ->assertForbidden()
            ->assertJsonPath('success', false);
    }

    public function test_el_tutor_agenda_y_cancela_y_el_admin_confirma(): void
    {
        $tutor = User::factory()->tutor()->create();
        $admin = User::factory()->admin()->create();
        $mascota = Mascota::factory()->create(['user_id' => $tutor->id]);
        $tokenTutor = $tutor->createToken('api')->plainTextToken;
        $tokenAdmin = $admin->createToken('api')->plainTextToken;

        $cita = $this->withToken($tokenTutor)->postJson('/api/citas', [
            'mascota_id' => $mascota->id,
            'fecha_hora' => now()->addDays(2)->setTime(11, 0)->toIso8601String(),
            'motivo' => 'Control anual',
            'sede' => 'miraflores',
        ]);

        $cita->assertCreated()->assertJsonPath('data.estado', 'pendiente');
        $id = $cita->json('data.id');

        $this->withToken($tokenTutor)->putJson('/api/citas/'.$id, [
            'estado' => 'confirmada',
        ])->assertForbidden();

        $this->withToken($tokenAdmin)->putJson('/api/citas/'.$id, [
            'estado' => 'confirmada',
        ])->assertOk()->assertJsonPath('data.estado', 'confirmada');

        $this->withToken($tokenTutor)->putJson('/api/citas/'.$id, [
            'motivo' => 'Cambio de motivo',
        ])->assertStatus(422);

        $this->withToken($tokenTutor)->putJson('/api/citas/'.$id, [
            'estado' => 'cancelada',
        ])->assertOk()->assertJsonPath('data.estado', 'cancelada');

        $ajena = Cita::factory()->create();
        $this->withToken($tokenTutor)->getJson('/api/citas/'.$ajena->id)->assertForbidden();
    }
}
