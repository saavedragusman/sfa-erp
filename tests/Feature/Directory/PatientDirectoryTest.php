<?php

declare(strict_types=1);

use App\Actions\Directory\RegisterOwnerAction;
use App\Actions\Directory\RegisterOwnerWithPatientAction;
use App\Actions\Directory\RegisterPatientAction;
use App\Actions\Directory\UpdatePatientAction;
use App\DTOs\Directory\NewPatientData;
use App\DTOs\Directory\OwnerData;
use App\DTOs\Directory\OwnerWithPatientData;
use App\DTOs\Directory\PatientData;
use App\Enums\PatientSpecies;
use App\Enums\RoleName;
use App\Exceptions\Domain\DuplicateMicrochipException;
use App\Exceptions\Domain\InvalidMicrochipException;
use App\Exceptions\Domain\InvalidPatientBirthdateException;
use App\Exceptions\Domain\InvalidPatientDataException;
use App\Models\Owner;
use App\Models\Patient;
use App\Models\User;
use App\Notifications\SetOwnerPasswordNotification;
use App\Providers\Filament\VetPanelProvider;
use App\Queries\Portal\OwnerPatientsQuery;
use App\Settings\ClinicSettings;
use App\Support\Directory\MicrochipNormalizer;
use Carbon\CarbonImmutable;
use Filament\Panel;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

require_once dirname(__DIR__).'/Settings/StaffTestHelpers.php';

beforeEach(function () {
    seedRoles();
    Notification::fake();
});

function directoryOwnerData(string $documentId = 'V-12345678', ?string $email = null): OwnerData
{
    return new OwnerData(
        documentId: $documentId,
        fullName: 'Ana Pérez',
        whatsapp: '+584141234567',
        email: $email,
    );
}

function directoryNewPatient(
    string $name = 'Firulais',
    PatientSpecies $species = PatientSpecies::Dog,
    ?string $microchip = null,
    ?CarbonImmutable $birthdate = null,
): NewPatientData {
    return new NewPatientData(name: $name, species: $species, microchip: $microchip, birthdate: $birthdate);
}

function directoryPatientData(
    int $ownerId,
    string $name = 'Firulais',
    PatientSpecies $species = PatientSpecies::Dog,
    ?string $microchip = null,
    ?CarbonImmutable $birthdate = null,
): PatientData {
    return directoryNewPatient($name, $species, $microchip, $birthdate)->toPatientData($ownerId);
}

function directoryOwner(string $documentId = 'V-12345678', ?string $email = null): Owner
{
    return app(RegisterOwnerAction::class)->execute(userWithRole(RoleName::Admin), directoryOwnerData($documentId, $email));
}

it('BR-09 rejects microchip that is not 15 numeric digits', function (string $microchip) {
    $owner = directoryOwner();

    expect(fn () => app(RegisterPatientAction::class)->execute(
        userWithRole(RoleName::Admin),
        directoryPatientData($owner->getKey(), microchip: $microchip),
    ))->toThrow(InvalidMicrochipException::class);

    expect(Patient::query()->count())->toBe(0)
        ->and(InvalidMicrochipException::RULE)->toBe('BR-09');
})->with(['12345678901234', '1234567890123456', '12345678901234A']);

it('BR-09 normalizes the microchip into fifteen digits and formats it for the UI', function () {
    $admin = userWithRole(RoleName::Admin);
    $owner = directoryOwner();

    $patient = app(RegisterPatientAction::class)->execute($admin, directoryPatientData($owner->getKey(), microchip: '941-000-012 345 678'));

    expect($patient->microchip)->toBe('941000012345678')
        ->and(app(MicrochipNormalizer::class)->format($patient->microchip))->toBe('941 000 012 345 678');
});

it('BR-09 rejects duplicate microchip with DuplicateMicrochipException', function () {
    $admin = userWithRole(RoleName::Admin);
    $owner = directoryOwner();

    app(RegisterPatientAction::class)->execute($admin, directoryPatientData($owner->getKey(), microchip: '941000012345678'));

    expect(fn () => app(RegisterPatientAction::class)->execute(
        $admin,
        directoryPatientData($owner->getKey(), name: 'Michi', species: PatientSpecies::Cat, microchip: '941000012345678'),
    ))->toThrow(DuplicateMicrochipException::class);

    expect(Patient::query()->count())->toBe(1)
        ->and(DuplicateMicrochipException::RULE)->toBe('BR-09');
});

it('BR-09 rejects patient birthdate in the future using clinic timezone', function () {
    $admin = userWithRole(RoleName::Admin);
    $owner = directoryOwner();
    $today = CarbonImmutable::today(app(ClinicSettings::class)->timezone);

    expect(fn () => app(RegisterPatientAction::class)->execute(
        $admin,
        directoryPatientData($owner->getKey(), birthdate: $today->addDay()),
    ))->toThrow(InvalidPatientBirthdateException::class);

    $patient = app(RegisterPatientAction::class)->execute($admin, directoryPatientData($owner->getKey(), birthdate: $today));

    expect($patient->birthdate?->toDateString())->toBe($today->toDateString())
        ->and(InvalidPatientBirthdateException::RULE)->toBe('BR-09');
});

it('BR-09 rejects a blank patient name with a domain exception', function () {
    $admin = userWithRole(RoleName::Admin);
    $owner = directoryOwner();

    expect(fn () => app(RegisterPatientAction::class)->execute(
        $admin,
        directoryPatientData($owner->getKey(), name: '   '),
    ))->toThrow(InvalidPatientDataException::class);

    expect(Patient::query()->count())->toBe(0)
        ->and(InvalidPatientDataException::RULE)->toBe('BR-09');
});

it('BR-09 forbids registering patients without patients.create', function (RoleName $role) {
    $admin = userWithRole(RoleName::Admin);
    $owner = directoryOwner();
    $actor = userWithRole($role);

    expect(fn () => app(RegisterPatientAction::class)->execute($actor, directoryPatientData($owner->getKey())))
        ->toThrow(AuthorizationException::class);

    expect(Patient::query()->count())->toBe(0);
})->with([RoleName::Doctor, RoleName::Owner]);

it('BR-07 registers owner and patient in one step for reception', function () {
    $reception = userWithRole(RoleName::Reception);

    $result = app(RegisterOwnerWithPatientAction::class)->execute($reception, new OwnerWithPatientData(
        owner: directoryOwnerData('V-87654321', 'tutor@example.com'),
        patient: directoryNewPatient('Michi', PatientSpecies::Cat),
    ));

    expect($result->owner->document_id)->toBe('V-87654321')
        ->and($result->owner->user_id)->not->toBeNull()
        ->and($result->patient->owner_id)->toBe($result->owner->getKey())
        ->and($result->patient->name)->toBe('Michi')
        ->and(Owner::query()->count())->toBe(1)
        ->and(Patient::query()->count())->toBe(1);

    Notification::assertSentToTimes($result->owner->user, SetOwnerPasswordNotification::class, 1);
});

it('BR-07 forbids quick registration unless actor has both owners.create and patients.create', function () {
    $reception = userWithRole(RoleName::Reception);
    Role::findByName(RoleName::Reception->value)->revokePermissionTo('patients.create');
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    expect(fn () => app(RegisterOwnerWithPatientAction::class)->execute($reception->fresh(), new OwnerWithPatientData(
        owner: directoryOwnerData(),
        patient: directoryNewPatient(),
    )))->toThrow(AuthorizationException::class);

    expect(Owner::query()->count())->toBe(0)
        ->and(Patient::query()->count())->toBe(0)
        ->and(User::query()->where('email', '!=', $reception->email)->count())->toBe(0);
});

it('BR-07 rolls back owner, user and set-password notification if patient registration fails', function () {
    $reception = userWithRole(RoleName::Reception);

    expect(fn () => app(RegisterOwnerWithPatientAction::class)->execute($reception, new OwnerWithPatientData(
        owner: directoryOwnerData('V-87654321', 'tutor@example.com'),
        patient: directoryNewPatient(microchip: '123'),
    )))->toThrow(InvalidMicrochipException::class);

    Notification::assertNothingSent();

    expect(Owner::query()->count())->toBe(0)
        ->and(Patient::query()->count())->toBe(0)
        ->and(User::query()->where('email', 'tutor@example.com')->exists())->toBeFalse();
});

it('BR-03 prevents an owner from viewing another owner patient', function () {
    $admin = userWithRole(RoleName::Admin);
    $ana = directoryOwner('V-11111111', 'ana@example.com');
    $beto = directoryOwner('V-22222222', 'beto@example.com');
    $patient = app(RegisterPatientAction::class)->execute($admin, directoryPatientData($ana->getKey()));

    $betoUser = $beto->user ?? throw new RuntimeException('Beto needs an account.');

    expect(Gate::forUser($betoUser)->allows('view', $patient))->toBeFalse()
        ->and(Gate::forUser($ana->user)->allows('view', $patient))->toBeTrue();
});

it('BR-03 allows an owner to view only their own patients via Policy and OwnerPatientsQuery', function () {
    $admin = userWithRole(RoleName::Admin);
    $ana = directoryOwner('V-11111111', 'ana@example.com');
    $beto = directoryOwner('V-22222222', 'beto@example.com');

    $anaPatient = app(RegisterPatientAction::class)->execute($admin, directoryPatientData($ana->getKey(), 'Firulais'));
    $betoPatient = app(RegisterPatientAction::class)->execute($admin, directoryPatientData($beto->getKey(), 'Michi', PatientSpecies::Cat));

    $anaUser = $ana->user ?? throw new RuntimeException('Ana needs an account.');
    $visible = app(OwnerPatientsQuery::class)->forUser($anaUser)->pluck('name')->all();

    expect($visible)->toBe(['Firulais'])
        ->and(Gate::forUser($anaUser)->allows('view', $betoPatient))->toBeFalse()
        ->and(Gate::forUser($anaUser)->allows('view', $anaPatient))->toBeTrue();
});

it('BR-03 denies every write ability on PatientPolicy to an owner', function (string $ability) {
    $admin = userWithRole(RoleName::Admin);
    $ana = directoryOwner(email: 'ana@example.com');
    $patient = app(RegisterPatientAction::class)->execute($admin, directoryPatientData($ana->getKey()));
    $anaUser = $ana->user ?? throw new RuntimeException('Ana needs an account.');

    expect(Gate::forUser($anaUser)->allows($ability, $patient))->toBeFalse()
        ->and($anaUser->canAccessPanel(Panel::make()->id(VetPanelProvider::ID)))->toBeFalse();
})->with(['create', 'update', 'delete', 'deleteAny', 'restore', 'forceDelete', 'viewAny']);

it('BR-09 updates a patient and rejects moving it to a missing owner', function () {
    $admin = userWithRole(RoleName::Admin);
    $owner = directoryOwner();
    $patient = app(RegisterPatientAction::class)->execute($admin, directoryPatientData($owner->getKey()));
    $action = app(UpdatePatientAction::class);

    $updated = $action->execute($admin, $patient, directoryPatientData($owner->getKey(), name: 'Firulais II', microchip: '941000012345678'));

    expect($updated->fresh()?->name)->toBe('Firulais II')
        ->and($updated->fresh()?->microchip)->toBe('941000012345678');

    expect(fn () => $action->execute($admin, $patient, directoryPatientData(999999)))
        ->toThrow(ModelNotFoundException::class);
});
