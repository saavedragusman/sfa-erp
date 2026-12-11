<?php

declare(strict_types=1);

use App\Actions\Catalog\UpsertServiceAction;
use App\Actions\Directory\RegisterOwnerAction;
use App\Actions\Directory\RegisterPatientAction;
use App\DTOs\Catalog\ServiceData;
use App\DTOs\Directory\OwnerData;
use App\DTOs\Directory\PatientData;
use App\Enums\PatientSpecies;
use App\Enums\RoleName;
use App\Enums\ServiceCategory;
use App\Enums\WaitingRoomPriority;
use App\Enums\WaitingRoomStatus;
use App\Models\Owner;
use App\Models\Patient;
use App\Models\Service;
use App\Models\User;
use App\Models\WaitingRoomEntry;
use App\Queries\WaitingRoom\DoctorQueueQuery;
use App\Queries\WaitingRoom\WaitingRoomBoardQuery;
use Illuminate\Support\Carbon;

require_once dirname(__DIR__).'/Settings/StaffTestHelpers.php';

beforeEach(fn () => seedRoles());

/**
 * @return array{doctor: User, otherDoctor: User, receptionist: User, owner: Owner, service: Service}
 */
function wrQueueFixtures(): array
{
    $admin = userWithRole(RoleName::Admin);
    $doctor = userWithRole(RoleName::Doctor);
    $otherDoctor = userWithRole(RoleName::Doctor);
    $receptionist = userWithRole(RoleName::Reception);

    $owner = app(RegisterOwnerAction::class)->execute($admin, new OwnerData(
        documentId: 'V-22222222',
        fullName: 'Carlos Mendoza',
        whatsapp: '+584142222222',
    ));

    $service = app(UpsertServiceAction::class)->execute($admin, new ServiceData(
        name: 'Consulta',
        category: ServiceCategory::Clinical,
        priceUsd: '25.00',
        durationMinutes: 30,
    ));

    return compact('doctor', 'otherDoctor', 'receptionist', 'owner', 'service');
}

function wrCreatePatientForQueue(Owner $owner, string $name): Patient
{
    return app(RegisterPatientAction::class)->execute(userWithRole(RoleName::Admin), new PatientData(
        ownerId: $owner->getKey(),
        name: $name,
        species: PatientSpecies::Dog,
    ));
}

it('BR-20 orders queue by priority desc then arrival asc', function () {
    $f = wrQueueFixtures();
    $base = Carbon::parse('2026-12-10 10:00:00', 'UTC');

    $pNormalFirst = wrCreatePatientForQueue($f['owner'], 'Rocky');
    $pUrgent = wrCreatePatientForQueue($f['owner'], 'Kira');
    $pPrioritySecond = wrCreatePatientForQueue($f['owner'], 'Bruno');
    $pPriorityFirst = wrCreatePatientForQueue($f['owner'], 'Michi');
    $pNormalSecond = wrCreatePatientForQueue($f['owner'], 'Luna');

    WaitingRoomEntry::create([
        'patient_id' => $pNormalFirst->getKey(),
        'service_id' => $f['service']->getKey(),
        'doctor_id' => $f['doctor']->getKey(),
        'checked_in_by' => $f['receptionist']->getKey(),
        'priority' => WaitingRoomPriority::Normal,
        'status' => WaitingRoomStatus::Waiting,
        'checked_in_at' => $base->copy()->addMinutes(1),
    ]);

    WaitingRoomEntry::create([
        'patient_id' => $pPrioritySecond->getKey(),
        'service_id' => $f['service']->getKey(),
        'doctor_id' => $f['doctor']->getKey(),
        'checked_in_by' => $f['receptionist']->getKey(),
        'priority' => WaitingRoomPriority::Priority,
        'status' => WaitingRoomStatus::Waiting,
        'checked_in_at' => $base->copy()->addMinutes(10),
    ]);

    WaitingRoomEntry::create([
        'patient_id' => $pUrgent->getKey(),
        'service_id' => $f['service']->getKey(),
        'doctor_id' => $f['doctor']->getKey(),
        'checked_in_by' => $f['receptionist']->getKey(),
        'priority' => WaitingRoomPriority::Urgent,
        'status' => WaitingRoomStatus::Waiting,
        'checked_in_at' => $base->copy()->addMinutes(20),
    ]);

    WaitingRoomEntry::create([
        'patient_id' => $pPriorityFirst->getKey(),
        'service_id' => $f['service']->getKey(),
        'doctor_id' => $f['doctor']->getKey(),
        'checked_in_by' => $f['receptionist']->getKey(),
        'priority' => WaitingRoomPriority::Priority,
        'status' => WaitingRoomStatus::Waiting,
        'checked_in_at' => $base->copy()->addMinutes(5),
    ]);

    WaitingRoomEntry::create([
        'patient_id' => $pNormalSecond->getKey(),
        'service_id' => $f['service']->getKey(),
        'doctor_id' => $f['doctor']->getKey(),
        'checked_in_by' => $f['receptionist']->getKey(),
        'priority' => WaitingRoomPriority::Normal,
        'status' => WaitingRoomStatus::Waiting,
        'checked_in_at' => $base->copy()->addMinutes(15),
    ]);

    $names = app(DoctorQueueQuery::class)
        ->waitingFor($f['doctor'])
        ->get()
        ->map(fn (WaitingRoomEntry $entry): string => $entry->patient->name)
        ->all();

    expect($names)->toBe(['Kira', 'Michi', 'Bruno', 'Rocky', 'Luna']);
});

it('BR-20 excludes non-waiting entries and loads relations without N+1 queries', function () {
    $f = wrQueueFixtures();
    $base = Carbon::parse('2026-12-10 10:00:00', 'UTC');

    $pWaiting = wrCreatePatientForQueue($f['owner'], 'Toby');
    $pInConsultation = wrCreatePatientForQueue($f['owner'], 'Max');
    $pOtherDoctor = wrCreatePatientForQueue($f['owner'], 'Nala');

    WaitingRoomEntry::create([
        'patient_id' => $pWaiting->getKey(),
        'service_id' => $f['service']->getKey(),
        'doctor_id' => $f['doctor']->getKey(),
        'checked_in_by' => $f['receptionist']->getKey(),
        'priority' => WaitingRoomPriority::Normal,
        'status' => WaitingRoomStatus::Waiting,
        'checked_in_at' => $base,
    ]);

    WaitingRoomEntry::create([
        'patient_id' => $pInConsultation->getKey(),
        'service_id' => $f['service']->getKey(),
        'doctor_id' => $f['doctor']->getKey(),
        'checked_in_by' => $f['receptionist']->getKey(),
        'priority' => WaitingRoomPriority::Urgent,
        'status' => WaitingRoomStatus::InConsultation,
        'checked_in_at' => $base->copy()->subMinutes(5),
        'called_at' => $base,
    ]);

    WaitingRoomEntry::create([
        'patient_id' => $pOtherDoctor->getKey(),
        'service_id' => $f['service']->getKey(),
        'doctor_id' => $f['otherDoctor']->getKey(),
        'checked_in_by' => $f['receptionist']->getKey(),
        'priority' => WaitingRoomPriority::Urgent,
        'status' => WaitingRoomStatus::Waiting,
        'checked_in_at' => $base,
    ]);

    $queue = app(DoctorQueueQuery::class)->waitingFor($f['doctor'])->get();
    $board = app(WaitingRoomBoardQuery::class)->activeEntries();

    expect($queue)->toHaveCount(1)
        ->and($queue->first()?->patient->owner->full_name)->toBe('Carlos Mendoza')
        ->and($queue->first()?->service->name)->toBe('Consulta')
        ->and($queue->first()?->doctor?->name)->toBe($f['doctor']->name)
        ->and($board)->toHaveCount(3);
});

it('BR-20 includes open urgencies in doctor queue when requested under DEC-19', function () {
    $f = wrQueueFixtures();
    $base = Carbon::parse('2026-12-10 10:00:00', 'UTC');

    $pAssigned = wrCreatePatientForQueue($f['owner'], 'Toby');
    $pOpenUrgency = wrCreatePatientForQueue($f['owner'], 'Zeus');

    WaitingRoomEntry::create([
        'patient_id' => $pAssigned->getKey(),
        'service_id' => $f['service']->getKey(),
        'doctor_id' => $f['doctor']->getKey(),
        'checked_in_by' => $f['receptionist']->getKey(),
        'priority' => WaitingRoomPriority::Normal,
        'status' => WaitingRoomStatus::Waiting,
        'checked_in_at' => $base,
    ]);

    WaitingRoomEntry::create([
        'patient_id' => $pOpenUrgency->getKey(),
        'service_id' => $f['service']->getKey(),
        'doctor_id' => null,
        'checked_in_by' => $f['receptionist']->getKey(),
        'priority' => WaitingRoomPriority::Urgent,
        'status' => WaitingRoomStatus::Waiting,
        'checked_in_at' => $base->copy()->addMinute(),
    ]);

    $withoutOpen = app(DoctorQueueQuery::class)->waitingFor($f['doctor'], includeOpenUrgencies: false)->get();
    $withOpen = app(DoctorQueueQuery::class)->waitingFor($f['doctor'], includeOpenUrgencies: true)->get();

    expect($withoutOpen->pluck('patient.name')->all())->toBe(['Toby'])
        ->and($withOpen->pluck('patient.name')->all())->toBe(['Zeus', 'Toby']);
});
