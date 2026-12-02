<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    use Queueable;

    public function __construct(public string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Restablece tu contraseña — HuellaAndina')
            ->greeting('Hola '.$notifiable->name)
            ->line('Recibimos una solicitud para restablecer la contraseña de tu cuenta.')
            ->line('Token: '.$this->token)
            ->line('Correo: '.$notifiable->getEmailForPasswordReset())
            ->line('Envía un POST a /api/restablecer-contrasena con email, token, password y password_confirmation.')
            ->line('El token vence en 60 minutos. Si no fuiste tú, ignora este mensaje.')
            ->salutation('Recepción HuellaAndina');
    }
}
