<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * BR-08: link for a tutor to define the password of their owner account.
 *
 * It points at the public Blade page of F1 (`owner.password.reset`), not at the staff panel: an owner
 * never enters `/vet`. In F2b the portal may reuse the same route without touching this notification.
 */
final class SetOwnerPasswordNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $token)
    {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(CanResetPassword $notifiable): MailMessage
    {
        $hours = intdiv((int) config('auth.passwords.owners.expire'), 60);

        return (new MailMessage)
            ->subject('Define tu contraseña')
            ->line('Se creó tu cuenta de tutor en el sistema de la clínica.')
            ->line('Define tu contraseña con el botón de abajo para entrar a tu cuenta.')
            ->action('Definir contraseña', route('owner.password.reset', [
                'token' => $this->token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ]))
            ->line("El enlace expira en {$hours} horas.");
    }
}
