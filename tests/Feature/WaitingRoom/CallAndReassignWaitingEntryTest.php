<?php

declare(strict_types=1);

use App\Actions\Catalog\DeactivateServiceAction;
use App\Actions\Catalog\UpsertServiceAction;
use App\Actions\Directory\RegisterOwnerAction;
use App\Actions\Directory\RegisterPatientAction;
use App\Actions\Settings\DeactivateStaffMemberAction;
use App\Actions\WaitingRoom\CallPatientAction;
use App\Actions\WaitingRoom\CheckInPatientAction;
use App\Actions\WaitingRoom\ReassignWaitingEntryAction;
use App\Actions\WaitingRoom\TransitionWaitingEntryAction;
use App\DTOs\Catalog\ServiceData;
use App\DTOs\Directory\OwnerData;
use App\DTOs\Directory\PatientData;
use App\DTOs\WaitingRoom\CheckInPatientData;
use App\DTOs\WaitingRoom\ReassignWaitingEntryData;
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
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

require_once dirname(__DIR__).'/Settings/StaffTestHelpers.php';

beforeEach(fn () => seedRoles());

/**
 * @return array{admin: User, reception: User, docA: User, docB: User, owner: Owner, clinicalService: Service, groomingService: Service}
 */
function wrCallFixtures(): array
{
    $admin = userWithRole(RoleName::Admin);
    $reception = userWithRole(RoleName::Reception);
    $docA = userWithRole(RoleName::Doctor);
    $docB = userWithRole(RoleName::Doctor);

    $owner = app(RegisterOwnerAction::class)->execute($admin, new OwnerData(
        documentId: 'V-50000001',
        fullName: 'Pedro Morales',
        whatsapp: '+584145000001',
    ));

    $upsert = app(UpsertServiceAction::class);

    $clinicalService = $upsert->execute($admin, new ServiceData(
        name: 'Consulta veterinaria',
        category: ServiceCategory::Clinical,
        priceUsd: '25.00',
        durationMinutes: 30,
    ));

    $groomingService = $upsert->execute($admin, new ServiceData(
        name: 'Corte canino',
        category: ServiceCategory::Grooming,
        priceUsd: '20.00',
        durationMinutes: 60,
    ));

    return compact('admin', 'reception', 'docA', 'docB', 'owner', 'clinicalService', 'groomingService');
}

function wrCallPatient(Owner $owner, string $name): Patient
{
    return app(RegisterPatientAction::class)->execute(userWithRole(RoleName::Admin), new PatientData(
        ownerId: $owner->getKey(),
        name: $name,
        species: PatientSpecies::Dog,
    ));
}

it('BR-22 prevents a doctor from having two patients in consultation', function () {
    $f = wrCallFixtures();
    $checkIn = app(CheckInPatientAction::class);
    $call = app(CallPatientAction::class);

    $p1 = wrCallPatient($f['owner'], 'Max');
    $p2 = wrCallPatient($f['owner'], 'Rocky');

    $e1 = $checkIn->execute($f['reception'], new CheckInPatientData($p1->getKey(), $f['clinicalService']->getKey(), 1, $f['docA']->getKey()));
    $e2 = $checkIn->execute($f['reception'], new CheckInPatientData($p2->getKey(), $f['clinicalService']->getKey(), 2, $f['docA']->getKey()));

    $called = $call->execute($f['docA'], $e1);
    expect($called->status)->toBe(WaitingRoomStatus::InConsultation)
        ->and($called->called_at)->not->toBeNull();

    expect(fn () => $call->execute($f['docA'], $e2))
        ->toThrow(DoctorBusyException::class);

    expect(DoctorBusyException::RULE)->toBe('BR-22')
        ->and($e2->fresh()?->status)->toBe(WaitingRoomStatus::Waiting);
});

it('BR-22 allows only the assigned doctor to call their waiting patient', function () {
    $f = wrCallFixtures();
    $p1 = wrCallPatient($f['owner'], 'Toby');

    $entry = app(CheckInPatientAction::class)->execute($f['reception'], new CheckInPatientData(
        $p1->getKey(),
        $f['clinicalService']->getKey(),
        1,
        $f['docA']->getKey(),
    ));

    $call = app(CallPatientAction::class);

    expect(fn () => $call->execute($f['docB'], $entry))->toThrow(AuthorizationException::class);
    expect(fn () => $call->execute($f['reception'], $entry))->toThrow(AuthorizationException::class);
    expect(fn () => $call->execute($f['admin'], $entry))->toThrow(AuthorizationException::class);

    $called = $call->execute($f['docA'], $entry);
    expect($called->status)->toBe(WaitingRoomStatus::InConsultation);
});

it('BR-22 atomically assigns an open urgency to the first doctor who calls it and rejects a second doctor', function () {
    $f = wrCallFixtures();
    $p1 = wrCallPatient($f['owner'], 'Kira');

    $entry = app(CheckInPatientAction::class)->execute($f['reception'], new CheckInPatientData(
        patientId: $p1->getKey(),
        serviceId: $f['clinicalService']->getKey(),
        priority: WaitingRoomPriority::Urgent->value,
        doctorId: null,
    ));

    $call = app(CallPatientAction::class);

    // An admin without doctor role cannot claim an open urgency even if they hold waiting_room.call.
    expect(fn () => $call->execute($f['admin'], $entry))->toThrow(AuthorizationException::class);

    // First doctor claims atomically.
    $claimed = $call->execute($f['docB'], $entry);
    expect($claimed->doctor_id)->toBe($f['docB']->getKey())
        ->and($claimed->status)->toBe(WaitingRoomStatus::InConsultation);

    // A second doctor calling with a stale snapshot of the same entry is rejected cleanly (never overwrites).
    expect(fn () => $call->execute($f['docA'], $entry))->toThrow(AuthorizationException::class);

    // Even if docB calls again with a stale snapshot, status transition rejects it cleanly.
    expect(fn () => $call->execute($f['docB'], $entry))->toThrow(InvalidStateTransitionException::class);
});

it('BR-22 allows reception or assigned doctor to reassign a waiting entry to an active doctor', function () {
    $f = wrCallFixtures();
    $p1 = wrCallPatient($f['owner'], 'Bruno');
    $p2 = wrCallPatient($f['owner'], 'Coco');

    $checkIn = app(CheckInPatientAction::class);
    $reassign = app(ReassignWaitingEntryAction::class);

    $e1 = $checkIn->execute($f['reception'], new CheckInPatientData($p1->getKey(), $f['clinicalService']->getKey(), 1, $f['docA']->getKey()));
    $reassignedByReception = $reassign->execute($f['reception'], $e1, new ReassignWaitingEntryData($f['docB']->getKey()));

    expect($reassignedByReception->doctor_id)->toBe($f['docB']->getKey());

    $e2 = $checkIn->execute($f['reception'], new CheckInPatientData($p2->getKey(), $f['clinicalService']->getKey(), 1, $f['docA']->getKey()));
    $reassignedByDoctor = $reassign->execute($f['docA'], $e2, new ReassignWaitingEntryData($f['docB']->getKey()));

    expect($reassignedByDoctor->doctor_id)->toBe($f['docB']->getKey());
});

it('BR-22 rejects reassigning an entry that is not in waiting status or to a deactivated doctor', function () {
    $f = wrCallFixtures();
    $p1 = wrCallPatient($f['owner'], 'Michi');
    $p2 = wrCallPatient($f['owner'], 'Nala');

    $checkIn = app(CheckInPatientAction::class);
    $reassign = app(ReassignWaitingEntryAction::class);

    $e1 = $checkIn->execute($f['reception'], new CheckInPatientData($p1->getKey(), $f['clinicalService']->getKey(), 1, $f['docA']->getKey()));
    app(CallPatientAction::class)->execute($f['docA'], $e1);

    expect(fn () => $reassign->execute($f['reception'], $e1, new ReassignWaitingEntryData($f['docB']->getKey())))
        ->toThrow(InvalidStateTransitionException::class);

    app(DeactivateStaffMemberAction::class)->execute($f['admin'], $f['docB']);

    $e2 = $checkIn->execute($f['reception'], new CheckInPatientData($p2->getKey(), $f['clinicalService']->getKey(), 1, $f['docA']->getKey()));
    expect(fn () => $reassign->execute($f['reception'], $e2, new ReassignWaitingEntryData($f['docB']->getKey())))
        ->toThrow(ValidationException::class);
});

it('BR-22 forbids a doctor from reassigning another doctor waiting entry', function () {
    $f = wrCallFixtures();
    $p1 = wrCallPatient($f['owner'], 'Zeus');

    $entry = app(CheckInPatientAction::class)->execute($f['reception'], new CheckInPatientData(
        $p1->getKey(),
        $f['clinicalService']->getKey(),
        1,
        $f['docA']->getKey(),
    ));

    expect(fn () => app(ReassignWaitingEntryAction::class)->execute($f['docB'], $entry, new ReassignWaitingEntryData($f['docB']->getKey())))
        ->toThrow(AuthorizationException::class);

    expect($entry->fresh()?->doctor_id)->toBe($f['docA']->getKey());
});

it('BR-22 denies all destructive abilities explicitly in WaitingRoomEntryPolicy', function (string $ability) {
    $f = wrCallFixtures();
    $p1 = wrCallPatient($f['owner'], 'Bobby');

    $entry = app(CheckInPatientAction::class)->execute($f['reception'], new CheckInPatientData(
        $p1->getKey(),
        $f['clinicalService']->getKey(),
        1,
        $f['docA']->getKey(),
    ));

    $target = in_array($ability, ['deleteAny'], true) ? WaitingRoomEntry::class : $entry;

    expect(Gate::forUser($f['admin'])->allows($ability, $target))->toBeFalse()
        ->and(Gate::forUser($f['reception'])->allows($ability, $target))->toBeFalse()
        ->and(Gate::forUser($f['docA'])->allows($ability, $target))->toBeFalse();
})->with(['update', 'delete', 'deleteAny', 'restore', 'forceDelete']);

it('BR-22 calls and reassigns a waiting entry even after its catalog service was soft-deleted', function () {
    $f = wrCallFixtures();
    $p1 = wrCallPatient($f['owner'], 'Toby');

    $entry = app(CheckInPatientAction::class)->execute($f['reception'], new CheckInPatientData(
        $p1->getKey(),
        $f['clinicalService']->getKey(),
        1,
        $f['docA']->getKey(),
    ));

    app(DeactivateServiceAction::class)->execute($f['admin'], $f['clinicalService']);

    $reassigned = app(ReassignWaitingEntryAction::class)->execute(
        $f['reception'],
        $entry,
        new ReassignWaitingEntryData($f['docB']->getKey()),
    );

    $called = app(CallPatientAction::class)->execute($f['docB'], $reassigned);
    $completed = app(TransitionWaitingEntryAction::class)->execute(
        $f['docB'],
        $called,
        new TransitionWaitingEntryData(WaitingRoomStatus::Completed),
    );

    expect($completed->status)->toBe(WaitingRoomStatus::Completed)
        ->and($completed->doctor_id)->toBe($f['docB']->getKey());
});

it('BR-21 prevents bypassing BR-22 busy check when TransitionWaitingEntryAction receives a stale snapshot', function () {
    $f = wrCallFixtures();
    $otherService = app(UpsertServiceAction::class)->execute($f['admin'], new ServiceData(
        name: 'Ecografía auxiliar',
        category: ServiceCategory::Other,
        priceUsd: '15.00',
        durationMinutes: 20,
    ));

    $p1 = wrCallPatient($f['owner'], 'Max');
    $p2 = wrCallPatient($f['owner'], 'Kira');

    $checkIn = app(CheckInPatientAction::class);
    $e1 = $checkIn->execute($f['reception'], new CheckInPatientData($p1->getKey(), $otherService->getKey(), 1, $f['docA']->getKey()));
    $e2 = $checkIn->execute($f['reception'], new CheckInPatientData($p2->getKey(), $otherService->getKey(), 1, null));

    app(CallPatientAction::class)->execute($f['docA'], $e1);

    // Capture a stale snapshot before reassignment while doctor_id was still null.
    $stale = WaitingRoomEntry::query()->findOrFail($e2->getKey());

    app(ReassignWaitingEntryAction::class)->execute($f['reception'], $e2, new ReassignWaitingEntryData($f['docA']->getKey()));

    expect(fn () => app(TransitionWaitingEntryAction::class)->execute(
        $f['reception'],
        $stale,
        new TransitionWaitingEntryData(WaitingRoomStatus::InConsultation),
    ))->toThrow(AuthorizationException::class);

    expect(fn () => app(TransitionWaitingEntryAction::class)->execute(
        $f['docA'],
        $stale,
        new TransitionWaitingEntryData(WaitingRoomStatus::InConsultation),
    ))->toThrow(AuthorizationException::class);

    expect($e2->fresh()?->status)->toBe(WaitingRoomStatus::Waiting)
        ->and(WaitingRoomEntry::query()->where('doctor_id', $f['docA']->getKey())->where('status', WaitingRoomStatus::InConsultation->value)->count())->toBe(1);
});
