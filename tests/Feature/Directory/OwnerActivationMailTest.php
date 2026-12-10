<?php

declare(strict_types=1);

use App\Actions\Directory\RegisterOwnerAction;
use App\DTOs\Directory\OwnerData;
use App\Enums\RoleName;
use App\Notifications\SetOwnerPasswordNotification;
use App\Settings\ClinicSettings;
use Illuminate\Support\Facades\Notification;

require_once dirname(__DIR__).'/Settings/StaffTestHelpers.php';

beforeEach(function () {
    seedRoles();
    Notification::fake();

    // The settings migrations do not run inside RefreshDatabase, so the clinic values are set here.
    $settings = app(ClinicSettings::class);
    $settings->name = 'Servicios Veterinarios San Francisco de Asís';
    $settings->address = 'Av. 16, Sector Delicias, Maracaibo, Zulia';
    $settings->phone = '+58 424 256 0089';
    $settings->primary_color = '#4A749C';
    $settings->logo_path = 'clinic/logo.png';
    $settings->contact_email = 'contacto@vetsanfranciscodeasis.com';
    $settings->website = 'https://vetsanfranciscodeasis.com';
    $settings->save();
});

it('BR-08 sends the activation mail with the clinic design', function () {
    $owner = app(RegisterOwnerAction::class)->execute(userWithRole(RoleName::Admin), new OwnerData(
        documentId: 'V-12345678',
        fullName: 'Ana Pérez',
        whatsapp: '+584141234567',
        email: 'tutor@example.com',
    ));

    $user = $owner->user;

    expect($user)->not->toBeNull();

    Notification::assertSentTo($user, SetOwnerPasswordNotification::class, function (SetOwnerPasswordNotification $notification) use ($user): bool {
        $mail = $notification->toMail($user);
        $html = (string) $mail->render();
        $subject = (string) ($mail->toArray()['subject'] ?? '');

        return str_contains($subject, 'Activa tu cuenta de Tutor')
            && str_contains($subject, 'Servicios Veterinarios San Francisco de Asís')
            && str_contains($html, 'Bienvenido')
            && str_contains($html, (string) route('owner.password.reset', ['token' => $notification->token, 'email' => $user->email]))
            && str_contains($html, 'El enlace expira en 24 horas')
            && str_contains($html, '#4A749C')
            && str_contains($html, 'clinic/logo.png')
            && str_contains($html, 'Av. 16, Sector Delicias, Maracaibo, Zulia')
            && str_contains($html, 'contacto@vetsanfranciscodeasis.com')
            && str_contains($html, 'https://vetsanfranciscodeasis.com')
            && str_contains($html, 'Gestión de Citas')
            && str_contains($html, 'Historial Médico')
            && str_contains($html, 'Carnet Sanitario')
            && ! str_contains($html, 'Manos que sanan');
    });
});

it('BR-08 omits the logo image when the clinic has none', function () {
    $settings = app(ClinicSettings::class);
    $settings->logo_path = null;
    $settings->save();

    $owner = app(RegisterOwnerAction::class)->execute(userWithRole(RoleName::Admin), new OwnerData(
        documentId: 'V-12345678',
        fullName: 'Ana Pérez',
        whatsapp: '+584141234567',
        email: 'tutor@example.com',
    ));

    $user = $owner->user;

    Notification::assertSentTo($user, SetOwnerPasswordNotification::class, function (SetOwnerPasswordNotification $notification) use ($user): bool {
        $html = (string) $notification->toMail($user)->render();

        return str_contains($html, 'Bienvenido')
            && ! str_contains($html, 'clinic/logo.png')
            && ! str_contains($html, 'alt="Servicios Veterinarios San Francisco de Asís"');
    });
});
