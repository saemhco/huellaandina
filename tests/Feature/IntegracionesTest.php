<?php

namespace Tests\Feature;

use App\Models\Cita;
use App\Models\Mascota;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IntegracionesTest extends TestCase
{
    use RefreshDatabase;

    public function test_los_stubs_no_llaman_a_ningun_servicio_externo(): void
    {
        Http::fake();

        $admin = User::factory()->admin()->create();
        $tutor = User::factory()->tutor()->create();
        $mascota = Mascota::factory()->create(['user_id' => $tutor->id]);
        $cita = Cita::factory()->para($mascota)->create();

        $this->withToken($admin->createToken('api')->plainTextToken)->postJson('/api/integraciones/correos', [
            'destinatario' => 'tutor@correo.pe',
            'asunto' => 'Recordatorio de cita',
            'cuerpo' => 'Te esperamos en Miraflores.',
        ])->assertStatus(501)->assertJsonPath('data.proveedor', 'smtp');

        $this->assertDatabaseHas('correos_salida', [
            'destinatario' => 'tutor@correo.pe',
            'estado' => 'pendiente_integracion',
        ]);

        $this->withToken($tutor->createToken('api')->plainTextToken)->postJson('/api/integraciones/pagos', [
            'cita_id' => $cita->id,
            'monto' => 70,
            'descripcion' => 'Consulta general',
            'token_culqi' => 'tkn_test_no_enviar',
        ])->assertStatus(501)->assertJsonPath('data.proveedor', 'culqi');

        $this->assertDatabaseHas('pagos', [
            'cita_id' => $cita->id,
            'estado' => 'pendiente_integracion',
            'proveedor' => 'culqi',
        ]);

        $this->withToken($tutor->createToken('api')->plainTextToken)->postJson('/api/integraciones/asistente', [
            'mascota_id' => $mascota->id,
            'sintomas' => 'No come desde ayer.',
        ])->assertStatus(501)->assertJsonPath('data.proveedor', 'groq');

        $this->withToken($admin->createToken('api')->plainTextToken)->postJson('/api/integraciones/documentos', [
            'tipo_documento' => 'dni',
            'numero' => '70123456',
        ])->assertStatus(501)->assertJsonPath('data.proveedor', 'apiperu');

        Http::assertNothingSent();
    }

    public function test_un_tutor_no_dispara_el_correo_interno_ni_paga_citas_ajenas(): void
    {
        $tutor = User::factory()->tutor()->create();
        $otro = User::factory()->tutor()->create();
        $citaAjena = Cita::factory()->create(['user_id' => $otro->id]);

        $this->withToken($tutor->createToken('api')->plainTextToken)->postJson('/api/integraciones/correos', [
            'destinatario' => 'a@b.com',
            'asunto' => 'Hola',
            'cuerpo' => 'No debería',
        ])->assertForbidden();

        $this->withToken($tutor->createToken('api')->plainTextToken)->postJson('/api/integraciones/pagos', [
            'cita_id' => $citaAjena->id,
            'monto' => 70,
            'descripcion' => 'Consulta',
        ])->assertForbidden();
    }
}
