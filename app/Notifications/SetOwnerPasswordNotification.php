<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Support\Branding\ClinicBranding;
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
        $branding = app(ClinicBranding::class);

        $data = [
            'clinicName' => $branding->name(),
            'logoUrl' => $branding->logoUrl(),
            'primaryColor' => $branding->primaryColor(),
            'address' => $branding->address(),
            'phone' => $branding->phone(),
            'contactEmail' => $branding->contactEmail(),
            'website' => $branding->website(),
            'actionUrl' => route('owner.password.reset', [
                'token' => $this->token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ]),
            'expiresInHours' => intdiv((int) config('auth.passwords.owners.expire'), 60),
        ];

        return (new MailMessage)
            ->subject("Activa tu cuenta de Tutor — {$data['clinicName']}")
            ->view('mail.owner-activation', $data)
            ->text('mail.owner-activation-text', $data);
    }
}
