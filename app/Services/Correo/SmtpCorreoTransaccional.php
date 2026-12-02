<?php

namespace App\Services\Correo;

use App\Models\CorreoSalida;
use App\Services\Integraciones\ResultadoIntegracion;

/**
 * Implementación prevista: SMTP real.
 *
 * NO está conectada. El registro, la verificación y el reseteo de contraseña
 * sí envían correo, pero por el canal nativo de Laravel (Notifications) con
 * MAIL_MAILER=log. Esta clase es el módulo de negocio que los estudiantes
 * deben terminar para los recordatorios de cita.
 */
class SmtpCorreoTransaccional implements CorreoTransaccional
{
    public function enviar(CorreoSalida $correo): ResultadoIntegracion
    {
        // TODO(SMTP): conectar el envío real. Hoy no se llama a Mail a propósito.
        //
        // 1. En .env cambia el mailer y completa las credenciales:
        //      MAIL_MAILER=smtp
        //      MAIL_HOST=smtp.gmail.com
        //      MAIL_PORT=587
        //      MAIL_SCHEME=smtp
        //      MAIL_USERNAME=recepcion@huellaandina.pe
        //      MAIL_PASSWORD=la-clave-de-aplicacion
        //      MAIL_FROM_ADDRESS=recepcion@huellaandina.pe
        //      MAIL_FROM_NAME=HuellaAndina
        // 2. Descomenta el envío. Cuando responda bien, marca el correo como enviado
        //    (hoy el estado se queda en pendiente_integracion).
        //
        // \Illuminate\Support\Facades\Mail::mailer('smtp')->raw($correo->cuerpo, function ($message) use ($correo): void {
        //     $message->to($correo->destinatario)->subject($correo->asunto);
        // });

        return ResultadoIntegracion::pendiente(
            'smtp',
            'El correo SMTP está pendiente de integrar. Completa el TODO en app/Services/Correo/SmtpCorreoTransaccional.php y las variables MAIL_* del .env.',
            [
                'archivo' => 'app/Services/Correo/SmtpCorreoTransaccional.php',
                'configuracion' => '.env (MAIL_MAILER, MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM_ADDRESS)',
                'destinatario' => $correo->destinatario,
                'asunto' => $correo->asunto,
            ],
        );
    }
}
