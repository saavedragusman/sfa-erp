<?php

declare(strict_types=1);

use App\Actions\Settings\UpdateClinicSettingsAction;
use App\DTOs\Settings\ClinicSettingsData;
use App\Enums\RoleName;
use App\Settings\ClinicSettings;
use Illuminate\Validation\ValidationException;

require_once __DIR__.'/StaffTestHelpers.php';

beforeEach(fn () => seedRoles());

function contactData(?string $email, ?string $website): ClinicSettingsData
{
    return new ClinicSettingsData(
        name: 'Clínica Nueva',
        rif: null,
        address: 'Av. 5 de Julio',
        phone: '0261-0000000',
        primaryColor: '#4A749C',
        timezone: 'America/Caracas',
        logoPath: null,
        contactEmail: $email,
        website: $website,
    );
}

it('stores the clinic contact email and website in the settings', function () {
    app(UpdateClinicSettingsAction::class)->execute(
        userWithRole(RoleName::Admin),
        contactData('contacto@clinica.test', 'https://clinica.test'),
    );

    $settings = app(ClinicSettings::class);

    expect($settings->contact_email)->toBe('contacto@clinica.test')
        ->and($settings->website)->toBe('https://clinica.test');
});

it('keeps the contact fields optional and empty is stored as null', function () {
    app(UpdateClinicSettingsAction::class)->execute(userWithRole(RoleName::Admin), contactData('  ', null));

    expect(app(ClinicSettings::class)->contact_email)->toBeNull()
        ->and(app(ClinicSettings::class)->website)->toBeNull();
});

it('rejects a malformed contact email or website', function (string $field, ?string $email, ?string $website) {
    expect(fn () => app(UpdateClinicSettingsAction::class)->execute(
        userWithRole(RoleName::Admin),
        contactData($email, $website),
    ))->toThrow(ValidationException::class);
})->with([
    'bad email' => ['contact_email', 'no-es-un-correo', null],
    'bad website' => ['website', null, 'clinica.test'],
]);
