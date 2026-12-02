<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AutenticacionTest extends TestCase
{
    use RefreshDatabase;

    public function test_registro_ingreso_perfil_contrasena_y_salida(): void
    {
        Notification::fake();

        $registro = $this->postJson('/api/registro', [
            'name' => 'Rosa Mendoza',
            'email' => 'rosa@correo.pe',
            'password' => 'secreto123',
            'password_confirmation' => 'secreto123',
            'telefono' => '987111222',
            'dni' => '44556677',
        ]);

        $registro->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.usuario.rol', 'tutor')
            ->assertJsonPath('data.usuario.email_verificado', false);

        $token = $registro->json('data.token');
        $user = User::query()->where('email', 'rosa@correo.pe')->firstOrFail();

        Notification::assertSentTo($user, VerifyEmailNotification::class);

        $this->postJson('/api/ingreso', [
            'email' => 'rosa@correo.pe',
            'password' => 'mala-clave',
        ])->assertUnauthorized()->assertJsonPath('success', false);

        $ingreso = $this->postJson('/api/ingreso', [
            'email' => 'rosa@correo.pe',
            'password' => 'secreto123',
        ])->assertOk();

        $token = $ingreso->json('data.token');

        $this->withToken($token)->getJson('/api/perfil')
            ->assertOk()
            ->assertJsonPath('data.email', 'rosa@correo.pe');

        $this->withToken($token)->putJson('/api/perfil', [
            'name' => 'Rosa M. Mendoza',
            'telefono' => '987111333',
        ])->assertOk()->assertJsonPath('data.name', 'Rosa M. Mendoza');

        $this->withToken($token)->putJson('/api/perfil/contrasena', [
            'current_password' => 'incorrecta',
            'password' => 'otraClave1',
            'password_confirmation' => 'otraClave1',
        ])->assertStatus(422);

        $this->withToken($token)->putJson('/api/perfil/contrasena', [
            'current_password' => 'secreto123',
            'password' => 'otraClave1',
            'password_confirmation' => 'otraClave1',
        ])->assertOk();

        $this->assertTrue(Hash::check('otraClave1', $user->fresh()->password));

        $this->withToken($token)->postJson('/api/salida')->assertOk();
        $this->withToken($token)->getJson('/api/perfil')->assertUnauthorized();
    }

    public function test_restablece_la_contrasena_con_el_token_de_la_notificacion(): void
    {
        Notification::fake();

        $user = User::factory()->tutor()->create([
            'email' => 'olvido@correo.pe',
        ]);

        $this->postJson('/api/olvide-contrasena', [
            'email' => 'olvido@correo.pe',
        ])->assertOk()->assertJsonPath('success', true);

        $token = null;
        Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) use (&$token, $user) {
            $token = $notification->token;
            $mail = $notification->toMail($user);

            return str_contains(implode("\n", $mail->introLines), $notification->token);
        });

        $this->postJson('/api/restablecer-contrasena', [
            'email' => 'olvido@correo.pe',
            'token' => $token,
            'password' => 'nuevaClave1',
            'password_confirmation' => 'nuevaClave1',
        ])->assertOk();

        $this->assertTrue(Hash::check('nuevaClave1', $user->fresh()->password));
    }

    public function test_el_correo_de_verificacion_queda_en_el_log_y_el_enlace_verifica(): void
    {
        $path = storage_path('logs/mail-test.log');
        @unlink($path);

        config([
            'mail.default' => 'log',
            'mail.mailers.log.channel' => 'mailtest',
            'logging.channels.mailtest' => [
                'driver' => 'single',
                'path' => $path,
                'level' => 'debug',
            ],
        ]);

        $this->postJson('/api/registro', [
            'name' => 'Nora Quispe',
            'email' => 'nora@correo.pe',
            'password' => 'secreto123',
            'password_confirmation' => 'secreto123',
            'telefono' => '956000111',
            'dni' => '22334455',
        ])->assertCreated();

        $this->assertFileExists($path);
        $contenido = file_get_contents($path);
        $this->assertIsString($contenido);
        $this->assertStringContainsString('Verifica tu correo', $contenido);

        preg_match_all('#https?://[^\s"<]+#', $contenido, $coincidencias);
        $url = collect($coincidencias[0] ?? [])->first(fn (string $candidata) => str_contains($candidata, '/api/email/verificar/'));
        $this->assertNotNull($url);

        $url = html_entity_decode(rtrim($url, '>.'));

        $this->getJson($url)
            ->assertOk()
            ->assertJsonPath('data.email_verificado', true);

        $user = User::query()->where('email', 'nora@correo.pe')->firstOrFail();
        $token = $user->createToken('api')->plainTextToken;

        $this->withToken($token)->postJson('/api/mascotas', [
            'nombre' => 'Puma',
            'especie' => 'perro',
            'sexo' => 'macho',
        ])->assertCreated()->assertJsonPath('data.nombre', 'Puma');
    }
}
