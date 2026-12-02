<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class VerifyEmailNotification extends Notification
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addDay(),
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ],
        );

        return (new MailMessage)
            ->subject('Verifica tu correo — HuellaAndina')
            ->greeting('Hola '.$notifiable->name)
            ->line('Confirma tu correo para registrar mascotas y agendar citas en HuellaAndina.')
            ->action('Verificar correo', $url)
            ->line('Si el botón no abre, copia este enlace en el navegador:')
            ->line($url)
            ->line('El enlace vence en 24 horas.')
            ->salutation('Recepción HuellaAndina');
    }
}
