<?php

declare(strict_types=1);

use App\Actions\Catalog\DeactivateServiceAction;
use App\Actions\Catalog\UpsertServiceAction;
use App\Actions\Directory\RegisterOwnerAction;
use App\Actions\Directory\RegisterPatientAction;
use App\Actions\Settings\DeactivateStaffMemberAction;
use App\Actions\WaitingRoom\CheckInPatientAction;
use App\DTOs\Catalog\ServiceData;
use App\DTOs\Directory\OwnerData;
use App\DTOs\Directory\PatientData;
use App\DTOs\WaitingRoom\CheckInPatientData;
use App\Enums\PatientSpecies;
use App\Enums\RoleName;
use App\Enums\ServiceCategory;
use App\Enums\WaitingRoomPriority;
use App\Enums\WaitingRoomStatus;
use App\Exceptions\Domain\PatientAlreadyInWaitingRoomException;
use App\Models\Patient;
use App\Models\Service;
use App\Models\User;
use App\Models\WaitingRoomEntry;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

require_once dirname(__DIR__).'/Settings/StaffTestHelpers.php';

beforeEach(fn () => seedRoles());

/**
 * @return array{admin: User, reception: User, doctor: User, patient: Patient, clinicalService: Service, groomingService: Service, otherService: Service}
 */
function wrCheckInFixtures(): array
{
    $admin = userWithRole(RoleName::Admin);
    $reception = userWithRole(RoleName::Reception);
    $doctor = userWithRole(RoleName::Doctor);

    $owner = app(RegisterOwnerAction::class)->execute($admin, new OwnerData(
        documentId: 'V-12345678',
        fullName: 'Ana Pérez',
        whatsapp: '+584141234567',
    ));

    $patient = app(RegisterPatientAction::class)->execute($admin, new PatientData(
        ownerId: $owner->getKey(),
        name: 'Kira',
        species: PatientSpecies::Dog,
    ));

    $upsertService = app(UpsertServiceAction::class);

    $clinicalService = $upsertService->execute($admin, new ServiceData(
        name: 'Consulta general',
        category: ServiceCategory::Clinical,
        priceUsd: '25.00',
        durationMinutes: 30,
    ));

    $groomingService = $upsertService->execute($admin, new ServiceData(
        name: 'Baño y corte',
        category: ServiceCategory::Grooming,
        priceUsd: '20.00',
        durationMinutes: 60,
    ));

    $otherService = $upsertService->execute($admin, new ServiceData(
        name: 'Toma de muestra',
        category: ServiceCategory::Other,
        priceUsd: '10.00',
        durationMinutes: 15,
    ));

    return compact('admin', 'reception', 'doctor', 'patient', 'clinicalService', 'groomingService', 'otherService');
}

it('BR-18 rejects a second active entry for the same patient', function () {
    $f = wrCheckInFixtures();
    $action = app(CheckInPatientAction::class);

    $entry = $action->execute($f['reception'], new CheckInPatientData(
        patientId: $f['patient']->getKey(),
        serviceId: $f['clinicalService']->getKey(),
        priority: WaitingRoomPriority::Normal->value,
        doctorId: $f['doctor']->getKey(),
    ));

    expect($entry->status)->toBe(WaitingRoomStatus::Waiting)
        ->and($entry->checked_in_by)->toBe($f['reception']->getKey());

    expect(fn () => $action->execute($f['reception'], new CheckInPatientData(
        patientId: $f['patient']->getKey(),
        serviceId: $f['clinicalService']->getKey(),
        priority: WaitingRoomPriority::Priority->value,
        doctorId: $f['doctor']->getKey(),
    )))->toThrow(PatientAlreadyInWaitingRoomException::class);

    expect(PatientAlreadyInWaitingRoomException::RULE)->toBe('BR-18')
        ->and(WaitingRoomEntry::query()->count())->toBe(1);
});

it('BR-18 forbids check-in without waiting_room.check_in permission', function (RoleName $role) {
    $f = wrCheckInFixtures();
    $actor = userWithRole($role);

    expect(fn () => app(CheckInPatientAction::class)->execute($actor, new CheckInPatientData(
        patientId: $f['patient']->getKey(),
        serviceId: $f['clinicalService']->getKey(),
        priority: WaitingRoomPriority::Normal->value,
        doctorId: $f['doctor']->getKey(),
    )))->toThrow(AuthorizationException::class);

    expect(WaitingRoomEntry::query()->count())->toBe(0);
})->with([RoleName::Doctor, RoleName::Owner]);

it('BR-19 requires a doctor for clinical services and a groomer for grooming', function () {
    $f = wrCheckInFixtures();
    $action = app(CheckInPatientAction::class);

    expect(fn () => $action->execute($f['reception'], new CheckInPatientData(
        patientId: $f['patient']->getKey(),
        serviceId: $f['clinicalService']->getKey(),
        priority: WaitingRoomPriority::Normal->value,
        doctorId: null,
    )))->toThrow(ValidationException::class);

    expect(fn () => $action->execute($f['reception'], new CheckInPatientData(
        patientId: $f['patient']->getKey(),
        serviceId: $f['clinicalService']->getKey(),
        priority: WaitingRoomPriority::Priority->value,
        doctorId: $f['reception']->getKey(),
    )))->toThrow(ValidationException::class);

    expect(fn () => $action->execute($f['reception'], new CheckInPatientData(
        patientId: $f['patient']->getKey(),
        serviceId: $f['groomingService']->getKey(),
        priority: WaitingRoomPriority::Normal->value,
        groomerName: '   ',
    )))->toThrow(ValidationException::class);

    expect(fn () => $action->execute($f['reception'], new CheckInPatientData(
        patientId: $f['patient']->getKey(),
        serviceId: $f['groomingService']->getKey(),
        priority: WaitingRoomPriority::Normal->value,
        doctorId: $f['doctor']->getKey(),
        groomerName: 'Sofía Spa',
    )))->toThrow(ValidationException::class);

    $grooming = $action->execute($f['reception'], new CheckInPatientData(
        patientId: $f['patient']->getKey(),
        serviceId: $f['groomingService']->getKey(),
        priority: WaitingRoomPriority::Normal->value,
        groomerName: '  Sofía Spa  ',
    ));

    expect($grooming->groomer_name)->toBe('Sofía Spa')
        ->and($grooming->doctor_id)->toBeNull();
});

it('BR-19 allows an unassigned open urgency when priority is urgent', function () {
    $f = wrCheckInFixtures();

    $entry = app(CheckInPatientAction::class)->execute($f['reception'], new CheckInPatientData(
        patientId: $f['patient']->getKey(),
        serviceId: $f['clinicalService']->getKey(),
        priority: WaitingRoomPriority::Urgent->value,
        doctorId: null,
        notes: '  Vómitos desde anoche  ',
    ));

    expect($entry->priority)->toBe(WaitingRoomPriority::Urgent)
        ->and($entry->doctor_id)->toBeNull()
        ->and($entry->notes)->toBe('Vómitos desde anoche');
});

it('BR-19 allows optional doctor for other category services', function () {
    $f = wrCheckInFixtures();

    $entry = app(CheckInPatientAction::class)->execute($f['reception'], new CheckInPatientData(
        patientId: $f['patient']->getKey(),
        serviceId: $f['otherService']->getKey(),
        priority: WaitingRoomPriority::Normal->value,
        doctorId: null,
    ));

    expect($entry->doctor_id)->toBeNull()
        ->and($entry->groomer_name)->toBeNull()
        ->and($entry->status)->toBe(WaitingRoomStatus::Waiting);
});

it('BR-19 rejects archived services and priorities outside 1..3', function () {
    $f = wrCheckInFixtures();
    $action = app(CheckInPatientAction::class);

    app(DeactivateServiceAction::class)->execute($f['admin'], $f['clinicalService']);

    expect(fn () => $action->execute($f['reception'], new CheckInPatientData(
        patientId: $f['patient']->getKey(),
        serviceId: $f['clinicalService']->getKey(),
        priority: WaitingRoomPriority::Normal->value,
        doctorId: $f['doctor']->getKey(),
    )))->toThrow(ValidationException::class);

    expect(fn () => $action->execute($f['reception'], new CheckInPatientData(
        patientId: $f['patient']->getKey(),
        serviceId: $f['otherService']->getKey(),
        priority: 4,
    )))->toThrow(ValidationException::class);
});

it('BR-61 rejects assigning a deactivated doctor on check-in', function () {
    $f = wrCheckInFixtures();
    app(DeactivateStaffMemberAction::class)->execute($f['admin'], $f['doctor']);

    expect(fn () => app(CheckInPatientAction::class)->execute($f['reception'], new CheckInPatientData(
        patientId: $f['patient']->getKey(),
        serviceId: $f['clinicalService']->getKey(),
        priority: WaitingRoomPriority::Normal->value,
        doctorId: $f['doctor']->getKey(),
    )))->toThrow(ValidationException::class);

    expect(WaitingRoomEntry::query()->count())->toBe(0);
});
