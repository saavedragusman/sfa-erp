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

    $settings = app(ClinicSettings::class);
    $settings->name = 'Servicios Veterinarios San Francisco de Asís';
    $settings->slogan = 'Manos que sanan, Corazones que aman';
    $settings->phone = '+58 424 256 0089';
    $settings->contact_email = 'contacto@vetsanfranciscodeasis.com';
    $settings->primary_color = '#4A749C';
    $settings->save();
});

function ownerPasswordLink(?string &$token = null): string
{
    $owner = app(RegisterOwnerAction::class)->execute(userWithRole(RoleName::Admin), new OwnerData(
        documentId: 'V-12345678',
        fullName: 'Ana Pérez',
        whatsapp: '+584141234567',
        email: 'tutor@example.com',
    ));

    $user = $owner->user;

    Notification::assertSentTo($user, SetOwnerPasswordNotification::class, function (SetOwnerPasswordNotification $notification) use (&$token): bool {
        $token = $notification->token;

        return true;
    });

    return '/cuenta/definir-contrasena/'.$token.'?email='.urlencode('tutor@example.com');
}

it('BR-08 renders the owner password form with the clinic design', function () {
    $token = null;
    $url = ownerPasswordLink($token);

    $this->get($url)
        ->assertOk()
        ->assertSee('Define tu contraseña')
        ->assertSee('Activación de cuenta de tutor')
        ->assertSee('Servicios Veterinarios San Francisco de Asís')
        ->assertSee('Manos que sanan, Corazones que aman')
        ->assertSee('Tutor registrado')
        ->assertSee('Mínimo 8 caracteres.')
        ->assertSee('Si el enlace ya expiró, pide uno nuevo en la clínica.')
        ->assertSee('contacto@vetsanfranciscodeasis.com')
        ->assertSee('+58 424 256 0089')
        ->assertSee('#4A749C');
});

it('BR-08 does not confirm the account for an arbitrary token', function () {
    ownerPasswordLink();

    $this->get('/cuenta/definir-contrasena/no-es-un-token?email='.urlencode('tutor@example.com'))
        ->assertOk()
        ->assertSee('Define tu contraseña')
        ->assertDontSee('Tutor registrado');
});

it('BR-08 does not confirm the account for an email that has no tutor', function () {
    $token = null;
    ownerPasswordLink($token);

    $this->get('/cuenta/definir-contrasena/'.$token.'?email='.urlencode('desconocido@example.com'))
        ->assertOk()
        ->assertDontSee('Tutor registrado');
});

it('BR-08 hides the slogan and the contact email when the clinic has none', function () {
    $settings = app(ClinicSettings::class);
    $settings->slogan = null;
    $settings->contact_email = null;
    $settings->save();

    $token = null;
    $url = ownerPasswordLink($token);

    $this->get($url)
        ->assertOk()
        ->assertDontSee('Manos que sanan')
        ->assertDontSee('Ponte en contacto con recepción');
});
