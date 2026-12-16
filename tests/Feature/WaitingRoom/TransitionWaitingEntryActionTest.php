<?php

declare(strict_types=1);

use App\Actions\Catalog\UpsertServiceAction;
use App\Actions\Directory\RegisterOwnerAction;
use App\Actions\Directory\RegisterPatientAction;
use App\Actions\WaitingRoom\CheckInPatientAction;
use App\Actions\WaitingRoom\TransitionWaitingEntryAction;
use App\DTOs\Catalog\ServiceData;
use App\DTOs\Directory\OwnerData;
use App\DTOs\Directory\PatientData;
use App\DTOs\WaitingRoom\CheckInPatientData;
use App\DTOs\WaitingRoom\TransitionWaitingEntryData;
use App\Enums\PatientSpecies;
use App\Enums\RoleName;
use App\Enums\ServiceCategory;
use App\Enums\WaitingRoomPriority;
use App\Enums\WaitingRoomStatus;
use App\Exceptions\Domain\DoctorBusyException;
use App\Exceptions\Domain\InvalidStateTransitionException;
use App\Models\Owner;
use App\Models\Patient;
use App\Models\Service;
use App\Models\User;
use App\Models\WaitingRoomEntry;
use Illuminate\Auth\Access\AuthorizationException;

require_once dirname(__DIR__).'/Settings/StaffTestHelpers.php';

beforeEach(fn () => seedRoles());

/**
 * @return array{admin: User, reception: User, docA: User, docB: User, owner: Owner, clinicalService: Service, groomingService: Service}
 */
function wrTransitionFixtures(): array
{
    $admin = userWithRole(RoleName::Admin);
    $reception = userWithRole(RoleName::Reception);
    $docA = userWithRole(RoleName::Doctor);
    $docB = userWithRole(RoleName::Doctor);

    $owner = app(RegisterOwnerAction::class)->execute($admin, new OwnerData(
        documentId: 'V-40000001',
        fullName: 'Lucía Fernández',
        whatsapp: '+584144000001',
    ));

    $upsert = app(UpsertServiceAction::class);

    $clinicalService = $upsert->execute($admin, new ServiceData(
        name: 'Consulta médica',
        category: ServiceCategory::Clinical,
        priceUsd: '25.00',
        durationMinutes: 30,
    ));

    $groomingService = $upsert->execute($admin, new ServiceData(
        name: 'Baño medicado',
        category: ServiceCategory::Grooming,
        priceUsd: '22.00',
        durationMinutes: 45,
    ));

    return compact('admin', 'reception', 'docA', 'docB', 'owner', 'clinicalService', 'groomingService');
}

function wrTransitionPatient(Owner $owner, string $name = 'Max'): Patient
{
    return app(RegisterPatientAction::class)->execute(userWithRole(RoleName::Admin), new PatientData(
        ownerId: $owner->getKey(),
        name: $name,
        species: PatientSpecies::Dog,
    ));
}

it('BR-21 rejects transition from completed back to waiting', function () {
    $f = wrTransitionFixtures();
    $patient = wrTransitionPatient($f['owner']);

    $entry = app(CheckInPatientAction::class)->execute($f['reception'], new CheckInPatientData(
        patientId: $patient->getKey(),
        serviceId: $f['clinicalService']->getKey(),
        priority: WaitingRoomPriority::Normal->value,
        doctorId: $f['docA']->getKey(),
    ));

    $transition = app(TransitionWaitingEntryAction::class);

    $inConsult = $transition->execute($f['docA'], $entry, new TransitionWaitingEntryData(WaitingRoomStatus::InConsultation));
    $completed = $transition->execute($f['docA'], $inConsult, new TransitionWaitingEntryData(WaitingRoomStatus::Completed));

    expect($completed->status)->toBe(WaitingRoomStatus::Completed)
        ->and($completed->completed_at)->not->toBeNull();

    expect(fn () => $transition->execute($f['reception'], $completed, new TransitionWaitingEntryData(WaitingRoomStatus::Waiting)))
        ->toThrow(InvalidStateTransitionException::class);

    expect(InvalidStateTransitionException::RULE)->toBe('BR-21');
});

it('BR-21 rejects invalid transitions from cancelled, no_show and waiting to completed', function () {
    $f = wrTransitionFixtures();
    $checkIn = app(CheckInPatientAction::class);
    $transition = app(TransitionWaitingEntryAction::class);

    $p1 = wrTransitionPatient($f['owner'], 'Toby');
    $p2 = wrTransitionPatient($f['owner'], 'Luna');
    $p3 = wrTransitionPatient($f['owner'], 'Simba');

    $e1 = $checkIn->execute($f['reception'], new CheckInPatientData($p1->getKey(), $f['clinicalService']->getKey(), 1, $f['docA']->getKey()));
    expect(fn () => $transition->execute($f['docA'], $e1, new TransitionWaitingEntryData(WaitingRoomStatus::Completed)))
        ->toThrow(InvalidStateTransitionException::class);

    $cancelled = $transition->execute($f['reception'], $e1, new TransitionWaitingEntryData(WaitingRoomStatus::Cancelled));
    expect(fn () => $transition->execute($f['docA'], $cancelled, new TransitionWaitingEntryData(WaitingRoomStatus::InConsultation)))
        ->toThrow(InvalidStateTransitionException::class);

    $e2 = $checkIn->execute($f['reception'], new CheckInPatientData($p2->getKey(), $f['clinicalService']->getKey(), 1, $f['docA']->getKey()));
    $noShow = $transition->execute($f['reception'], $e2, new TransitionWaitingEntryData(WaitingRoomStatus::NoShow));
    expect(fn () => $transition->execute($f['reception'], $noShow, new TransitionWaitingEntryData(WaitingRoomStatus::Waiting)))
        ->toThrow(InvalidStateTransitionException::class);

    $e3 = $checkIn->execute($f['reception'], new CheckInPatientData($p3->getKey(), $f['clinicalService']->getKey(), 1, $f['docA']->getKey()));
    $inConsult = $transition->execute($f['docA'], $e3, new TransitionWaitingEntryData(WaitingRoomStatus::InConsultation));
    expect(fn () => $transition->execute($f['reception'], $inConsult, new TransitionWaitingEntryData(WaitingRoomStatus::Cancelled)))
        ->toThrow(InvalidStateTransitionException::class);
});

it('BR-21 allows waiting to cancelled and no_show for authorized staff and records cancelled_at', function () {
    $f = wrTransitionFixtures();
    $checkIn = app(CheckInPatientAction::class);
    $transition = app(TransitionWaitingEntryAction::class);

    $p1 = wrTransitionPatient($f['owner'], 'Toby');
    $p2 = wrTransitionPatient($f['owner'], 'Luna');

    $e1 = $checkIn->execute($f['reception'], new CheckInPatientData($p1->getKey(), $f['clinicalService']->getKey(), 1, $f['docA']->getKey()));
    $e2 = $checkIn->execute($f['reception'], new CheckInPatientData($p2->getKey(), $f['clinicalService']->getKey(), 1, $f['docA']->getKey()));

    $cancelled = $transition->execute($f['reception'], $e1, new TransitionWaitingEntryData(WaitingRoomStatus::Cancelled));
    $noShow = $transition->execute($f['reception'], $e2, new TransitionWaitingEntryData(WaitingRoomStatus::NoShow));

    expect($cancelled->status)->toBe(WaitingRoomStatus::Cancelled)
        ->and($cancelled->cancelled_at)->not->toBeNull()
        ->and($noShow->status)->toBe(WaitingRoomStatus::NoShow)
        ->and($noShow->cancelled_at)->not->toBeNull();

    // Doctor cannot cancel an entry without waiting_room.manage.
    $p3 = wrTransitionPatient($f['owner'], 'Rocky');
    $e3 = $checkIn->execute($f['reception'], new CheckInPatientData($p3->getKey(), $f['clinicalService']->getKey(), 1, $f['docA']->getKey()));
    expect(fn () => $transition->execute($f['docA'], $e3, new TransitionWaitingEntryData(WaitingRoomStatus::Cancelled)))
        ->toThrow(AuthorizationException::class);
});

it('BR-21 allows in_consultation to completed for assigned doctor and records completed_at', function () {
    $f = wrTransitionFixtures();
    $patient = wrTransitionPatient($f['owner']);
    $entry = app(CheckInPatientAction::class)->execute($f['reception'], new CheckInPatientData(
        $patient->getKey(),
        $f['clinicalService']->getKey(),
        1,
        $f['docA']->getKey(),
    ));

    $transition = app(TransitionWaitingEntryAction::class);
    $inConsult = $transition->execute($f['docA'], $entry, new TransitionWaitingEntryData(WaitingRoomStatus::InConsultation));

    // Another doctor or reception cannot complete docA's clinical entry.
    expect(fn () => $transition->execute($f['docB'], $inConsult, new TransitionWaitingEntryData(WaitingRoomStatus::Completed)))
        ->toThrow(AuthorizationException::class);

    $completed = $transition->execute($f['docA'], $inConsult, new TransitionWaitingEntryData(WaitingRoomStatus::Completed));

    expect($completed->status)->toBe(WaitingRoomStatus::Completed)
        ->and($completed->called_at)->not->toBeNull()
        ->and($completed->completed_at)->not->toBeNull();
});

it('BR-21 does not allow bypassing BR-22 busy doctor check via TransitionWaitingEntryAction', function () {
    $f = wrTransitionFixtures();
    $checkIn = app(CheckInPatientAction::class);
    $transition = app(TransitionWaitingEntryAction::class);

    $p1 = wrTransitionPatient($f['owner'], 'Max');
    $p2 = wrTransitionPatient($f['owner'], 'Kira');

    $e1 = $checkIn->execute($f['reception'], new CheckInPatientData($p1->getKey(), $f['clinicalService']->getKey(), 1, $f['docA']->getKey()));
    $e2 = $checkIn->execute($f['reception'], new CheckInPatientData($p2->getKey(), $f['clinicalService']->getKey(), 3, $f['docA']->getKey()));

    $transition->execute($f['docA'], $e1, new TransitionWaitingEntryData(WaitingRoomStatus::InConsultation));

    expect(fn () => $transition->execute($f['docA'], $e2, new TransitionWaitingEntryData(WaitingRoomStatus::InConsultation)))
        ->toThrow(DoctorBusyException::class);

    expect($e2->fresh()?->status)->toBe(WaitingRoomStatus::Waiting);
});

it('BR-21 allows reception to start and complete grooming entries under DEC-01', function () {
    $f = wrTransitionFixtures();
    $patient = wrTransitionPatient($f['owner'], 'Nala');

    $entry = app(CheckInPatientAction::class)->execute($f['reception'], new CheckInPatientData(
        patientId: $patient->getKey(),
        serviceId: $f['groomingService']->getKey(),
        priority: WaitingRoomPriority::Normal->value,
        groomerName: 'Sofía Spa',
    ));

    $transition = app(TransitionWaitingEntryAction::class);
    $started = $transition->execute($f['reception'], $entry, new TransitionWaitingEntryData(WaitingRoomStatus::InConsultation));
    $completed = $transition->execute($f['reception'], $started, new TransitionWaitingEntryData(WaitingRoomStatus::Completed));

    expect($started->status)->toBe(WaitingRoomStatus::InConsultation)
        ->and($started->called_at)->not->toBeNull()
        ->and($completed->status)->toBe(WaitingRoomStatus::Completed)
        ->and($completed->completed_at)->not->toBeNull()
        ->and(WaitingRoomEntry::query()->whereKey($entry->getKey())->value('groomer_name'))->toBe('Sofía Spa');
});
