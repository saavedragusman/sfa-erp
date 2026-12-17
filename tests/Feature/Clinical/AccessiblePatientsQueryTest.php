<?php

declare(strict_types=1);

use App\Actions\Catalog\UpsertServiceAction;
use App\Actions\Directory\RegisterOwnerAction;
use App\Actions\Directory\RegisterPatientAction;
use App\Actions\Settings\UpdateClinicalSettingsAction;
use App\DTOs\Catalog\ServiceData;
use App\DTOs\Directory\OwnerData;
use App\DTOs\Directory\PatientData;
use App\DTOs\Settings\ClinicalSettingsData;
use App\Enums\PatientSpecies;
use App\Enums\RoleName;
use App\Enums\ServiceCategory;
use App\Enums\WaitingRoomPriority;
use App\Enums\WaitingRoomStatus;
use App\Filament\Resources\Directory\PatientResource;
use App\Filament\Resources\Directory\Pages\ListPatients;
use Filament\Facades\Filament;
use Livewire\Livewire;
use App\Models\Patient;
use App\Models\Service;
use App\Models\User;
use App\Models\WaitingRoomEntry;
use App\Queries\Clinical\AccessiblePatientsQuery;
use Illuminate\Support\Facades\Gate;

require_once dirname(__DIR__).'/Settings/StaffTestHelpers.php';

beforeEach(fn () => seedRoles());

/**
 * @return array{admin: User, manager: User, reception: User, docA: User, docB: User, ownerUserA: User, service: Service, pWaiting: Patient, pInConsult: Patient, pCompleted: Patient, pCancelled: Patient, pNoShow: Patient, pOtherDoc: Patient, pNeverVisited: Patient}
 */
function br04Fixtures(): array
{
    $admin = userWithRole(RoleName::Admin);
    $manager = userWithRole(RoleName::Manager);
    $reception = userWithRole(RoleName::Reception);
    $docA = userWithRole(RoleName::Doctor);
    $docB = userWithRole(RoleName::Doctor);

    $ownerA = app(RegisterOwnerAction::class)->execute($admin, new OwnerData(
        documentId: 'V-30000001',
        fullName: 'Tutor A',
        whatsapp: '+584143000001',
        email: 'tutor-a@example.com',
    ));

    $ownerB = app(RegisterOwnerAction::class)->execute($admin, new OwnerData(
        documentId: 'V-30000002',
        fullName: 'Tutor B',
        whatsapp: '+584143000002',
    ));

    $registerPatient = app(RegisterPatientAction::class);

    $pWaiting = $registerPatient->execute($admin, new PatientData($ownerA->getKey(), 'P-Waiting', PatientSpecies::Dog));
    $pInConsult = $registerPatient->execute($admin, new PatientData($ownerA->getKey(), 'P-Consult', PatientSpecies::Dog));
    $pCompleted = $registerPatient->execute($admin, new PatientData($ownerA->getKey(), 'P-Completed', PatientSpecies::Cat));
    $pCancelled = $registerPatient->execute($admin, new PatientData($ownerA->getKey(), 'P-Cancelled', PatientSpecies::Cat));
    $pNoShow = $registerPatient->execute($admin, new PatientData($ownerA->getKey(), 'P-NoShow', PatientSpecies::Dog));
    $pOtherDoc = $registerPatient->execute($admin, new PatientData($ownerB->getKey(), 'P-OtherDoc', PatientSpecies::Dog));
    $pNeverVisited = $registerPatient->execute($admin, new PatientData($ownerB->getKey(), 'P-Never', PatientSpecies::Cat));

    $service = app(UpsertServiceAction::class)->execute($admin, new ServiceData(
        name: 'Consulta clínica',
        category: ServiceCategory::Clinical,
        priceUsd: '25.00',
        durationMinutes: 30,
    ));

    $base = now()->subHour();

    WaitingRoomEntry::create([
        'patient_id' => $pWaiting->getKey(),
        'service_id' => $service->getKey(),
        'doctor_id' => $docA->getKey(),
        'checked_in_by' => $reception->getKey(),
        'priority' => WaitingRoomPriority::Normal,
        'status' => WaitingRoomStatus::Waiting,
        'checked_in_at' => $base,
    ]);

    WaitingRoomEntry::create([
        'patient_id' => $pInConsult->getKey(),
        'service_id' => $service->getKey(),
        'doctor_id' => $docA->getKey(),
        'checked_in_by' => $reception->getKey(),
        'priority' => WaitingRoomPriority::Normal,
        'status' => WaitingRoomStatus::InConsultation,
        'checked_in_at' => $base,
        'called_at' => $base->copy()->addMinutes(5),
    ]);

    WaitingRoomEntry::create([
        'patient_id' => $pCompleted->getKey(),
        'service_id' => $service->getKey(),
        'doctor_id' => $docA->getKey(),
        'checked_in_by' => $reception->getKey(),
        'priority' => WaitingRoomPriority::Normal,
        'status' => WaitingRoomStatus::Completed,
        'checked_in_at' => $base,
        'called_at' => $base->copy()->addMinutes(5),
        'completed_at' => $base->copy()->addMinutes(20),
    ]);

    WaitingRoomEntry::create([
        'patient_id' => $pCancelled->getKey(),
        'service_id' => $service->getKey(),
        'doctor_id' => $docA->getKey(),
        'checked_in_by' => $reception->getKey(),
        'priority' => WaitingRoomPriority::Normal,
        'status' => WaitingRoomStatus::Cancelled,
        'checked_in_at' => $base,
        'cancelled_at' => $base->copy()->addMinutes(2),
    ]);

    WaitingRoomEntry::create([
        'patient_id' => $pNoShow->getKey(),
        'service_id' => $service->getKey(),
        'doctor_id' => $docA->getKey(),
        'checked_in_by' => $reception->getKey(),
        'priority' => WaitingRoomPriority::Normal,
        'status' => WaitingRoomStatus::NoShow,
        'checked_in_at' => $base,
        'cancelled_at' => $base->copy()->addMinutes(10),
    ]);

    WaitingRoomEntry::create([
        'patient_id' => $pOtherDoc->getKey(),
        'service_id' => $service->getKey(),
        'doctor_id' => $docB->getKey(),
        'checked_in_by' => $reception->getKey(),
        'priority' => WaitingRoomPriority::Normal,
        'status' => WaitingRoomStatus::Waiting,
        'checked_in_at' => $base,
    ]);

    /** @var User $ownerUserA */
    $ownerUserA = $ownerA->user;

    return compact(
        'admin',
        'manager',
        'reception',
        'docA',
        'docB',
        'ownerUserA',
        'service',
        'pWaiting',
        'pInConsult',
        'pCompleted',
        'pCancelled',
        'pNoShow',
        'pOtherDoc',
        'pNeverVisited',
    );
}

it('BR-04 hides unassigned patients from doctor when isolation mode is on', function () {
    $f = br04Fixtures();
    app(UpdateClinicalSettingsAction::class)->execute($f['admin'], new ClinicalSettingsData(true));

    $visible = app(AccessiblePatientsQuery::class)
        ->forUser($f['docA'])
        ->pluck('name')
        ->all();

    expect($visible)->not->toContain('P-OtherDoc', 'P-Never', 'P-Cancelled', 'P-NoShow');
});

it('BR-04 shows assigned patients in waiting, in_consultation and completed to doctor when isolation mode is on', function () {
    $f = br04Fixtures();
    app(UpdateClinicalSettingsAction::class)->execute($f['admin'], new ClinicalSettingsData(true));

    $visible = app(AccessiblePatientsQuery::class)
        ->forUser($f['docA'])
        ->orderBy('name')
        ->pluck('name')
        ->all();

    expect($visible)->toBe(['P-Completed', 'P-Consult', 'P-Waiting']);
});

it('BR-04 shows all patients to doctor when isolation mode is off', function () {
    $f = br04Fixtures();

    $visible = app(AccessiblePatientsQuery::class)
        ->forUser($f['docA'])
        ->orderBy('name')
        ->pluck('name')
        ->all();

    expect($visible)->toHaveCount(7);
});

it('BR-04 never hides patients from reception, manager or admin when isolation mode is on', function () {
    $f = br04Fixtures();
    app(UpdateClinicalSettingsAction::class)->execute($f['admin'], new ClinicalSettingsData(true));

    $query = app(AccessiblePatientsQuery::class);

    expect($query->forUser($f['reception'])->count())->toBe(7)
        ->and($query->forUser($f['manager'])->count())->toBe(7)
        ->and($query->forUser($f['admin'])->count())->toBe(7);

    // DEC-10: multi-role staff holding manager + doctor keeps patients.view_all.
    $multiRole = userWithRole(RoleName::Manager, RoleName::Doctor);
    expect($query->forUser($multiRole)->count())->toBe(7);
});

it('BR-04 enforces patient isolation in PatientPolicy view and PatientResource query while preserving BR-03 owner access', function () {
    $f = br04Fixtures();
    app(UpdateClinicalSettingsAction::class)->execute($f['admin'], new ClinicalSettingsData(true));

    expect(Gate::forUser($f['docA'])->allows('view', $f['pWaiting']))->toBeTrue()
        ->and(Gate::forUser($f['docA'])->allows('view', $f['pCompleted']))->toBeTrue()
        ->and(Gate::forUser($f['docA'])->allows('view', $f['pCancelled']))->toBeFalse()
        ->and(Gate::forUser($f['docA'])->allows('view', $f['pOtherDoc']))->toBeFalse()
        ->and(Gate::forUser($f['docA'])->allows('view', $f['pNeverVisited']))->toBeFalse()
        ->and(Gate::forUser($f['reception'])->allows('view', $f['pNeverVisited']))->toBeTrue()
        ->and(Gate::forUser($f['ownerUserA'])->allows('view', $f['pWaiting']))->toBeTrue()
        ->and(Gate::forUser($f['ownerUserA'])->allows('view', $f['pOtherDoc']))->toBeFalse();

    $this->actingAs($f['docA']);
    $resourceNames = PatientResource::getEloquentQuery()->orderBy('name')->pluck('name')->all();

    expect($resourceNames)->toBe(['P-Completed', 'P-Consult', 'P-Waiting']);
});

it('BR-04 hides unassigned patients in the Mascotas table when isolation mode is on', function () {
    $f = br04Fixtures();
    app(UpdateClinicalSettingsAction::class)->execute($f['admin'], new ClinicalSettingsData(true));
    Filament::setCurrentPanel('vet');

    Livewire::actingAs($f['docA'])->test(ListPatients::class)
        ->assertCanSeeTableRecords([$f['pWaiting'], $f['pInConsult'], $f['pCompleted']])
        ->assertCanNotSeeTableRecords([$f['pCancelled'], $f['pNoShow'], $f['pOtherDoc'], $f['pNeverVisited']]);
});
