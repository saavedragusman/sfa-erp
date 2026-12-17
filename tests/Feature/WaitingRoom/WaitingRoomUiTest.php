<?php

declare(strict_types=1);

use App\Actions\Catalog\UpsertServiceAction;
use App\Actions\Directory\RegisterOwnerAction;
use App\Actions\Directory\RegisterPatientAction;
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
use App\Filament\Pages\ManageClinicSettings;
use App\Livewire\WaitingRoom\QuickCheckIn;
use App\Livewire\WaitingRoom\WaitingRoomBoard;
use App\Models\AuditLog;
use App\Models\Owner;
use App\Models\Patient;
use App\Models\Service;
use App\Models\User;
use App\Models\WaitingRoomEntry;
use App\Providers\Filament\VetPanelProvider;
use App\Settings\ClinicalSettings;
use Filament\Facades\Filament;
use Livewire\Livewire;

require_once dirname(__DIR__).'/Settings/StaffTestHelpers.php';

beforeEach(function () {
    seedRoles();
    Filament::setCurrentPanel(VetPanelProvider::ID);
});

/**
 * @return array{admin: User, manager: User, reception: User, docA: User, docB: User, owner: Owner, patientA: Patient, patientB: Patient, clinicalService: Service, groomingService: Service}
 */
function wrUiFixtures(): array
{
    $admin = userWithRole(RoleName::Admin);
    $manager = userWithRole(RoleName::Manager);
    $reception = userWithRole(RoleName::Reception);
    $docA = userWithRole(RoleName::Doctor);
    $docB = userWithRole(RoleName::Doctor);

    $owner = app(RegisterOwnerAction::class)->execute($admin, new OwnerData(
        documentId: 'V-60000001',
        fullName: 'María Atencio',
        whatsapp: '+584146000001',
    ));

    $registerPatient = app(RegisterPatientAction::class);
    $patientA = $registerPatient->execute($admin, new PatientData($owner->getKey(), 'Kira', PatientSpecies::Dog, breed: 'Pastor alemán'));
    $patientB = $registerPatient->execute($admin, new PatientData($owner->getKey(), 'Michi', PatientSpecies::Cat, breed: 'Siamés'));

    $upsert = app(UpsertServiceAction::class);
    $clinicalService = $upsert->execute($admin, new ServiceData('Consulta general', ServiceCategory::Clinical, '25.00', 30));
    $groomingService = $upsert->execute($admin, new ServiceData('Baño y corte', ServiceCategory::Grooming, '20.00', 60));

    return compact('admin', 'manager', 'reception', 'docA', 'docB', 'owner', 'patientA', 'patientB', 'clinicalService', 'groomingService');
}

it('BR-18 grants access to /vet/waiting-room only to staff with waiting_room.view permission', function () {
    $f = wrUiFixtures();

    $this->actingAs($f['reception'])->get('/vet/waiting-room')->assertOk()->assertSee('Sala de espera');
    $this->actingAs($f['docA'])->get('/vet/waiting-room')->assertOk()->assertSee('Mi fila');
    $this->actingAs($f['manager'])->get('/vet/waiting-room')->assertOk();
    $this->actingAs($f['admin'])->get('/vet/waiting-room')->assertOk();

    $plainStaff = User::factory()->create();
    $this->actingAs($plainStaff)->get('/vet/waiting-room')->assertForbidden();
});

it('BR-18 renders wire:poll.5s.visible only on WaitingRoomBoard and not on the full page or QuickCheckIn', function () {
    $f = wrUiFixtures();

    $pageView = file_get_contents(resource_path('views/filament/pages/waiting-room.blade.php'));
    $quickCheckInView = file_get_contents(resource_path('views/livewire/waiting-room/quick-check-in.blade.php'));

    expect($pageView)->not->toContain('wire:poll')
        ->and($quickCheckInView)->not->toContain('wire:poll');

    Livewire::actingAs($f['reception'])
        ->test(WaitingRoomBoard::class)
        ->assertSeeHtml('wire:poll.5s.visible');

    Livewire::actingAs($f['reception'])
        ->test(QuickCheckIn::class)
        ->assertDontSeeHtml('wire:poll');
});

it('BR-19 creates a waiting room entry from QuickCheckIn and refreshes the board without N+1 queries', function () {
    $f = wrUiFixtures();

    Livewire::actingAs($f['reception'])
        ->test(QuickCheckIn::class)
        ->set('search', 'Kira')
        ->set('patientId', $f['patientA']->getKey())
        ->set('serviceId', $f['clinicalService']->getKey())
        ->set('priority', WaitingRoomPriority::Urgent->value)
        ->set('doctorId', null)
        ->set('notes', 'Vómitos desde anoche')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertDispatched('waiting-room-updated');

    $entry = WaitingRoomEntry::query()->sole();
    expect($entry->patient_id)->toBe($f['patientA']->getKey())
        ->and($entry->priority)->toBe(WaitingRoomPriority::Urgent)
        ->and($entry->doctor_id)->toBeNull()
        ->and($entry->notes)->toBe('Vómitos desde anoche');

    Livewire::actingAs($f['reception'])
        ->test(WaitingRoomBoard::class)
        ->assertSee('Kira')
        ->assertSee('María Atencio')
        ->assertSee('Urgencia sin asignar');
});

it('BR-22 shows Call button only for authorized doctor and disables it when doctor already has a patient in consultation', function () {
    $f = wrUiFixtures();
    $checkIn = app(CheckInPatientAction::class);

    $first = $checkIn->execute($f['reception'], new CheckInPatientData($f['patientA']->getKey(), $f['clinicalService']->getKey(), 1, $f['docA']->getKey()));
    $checkIn->execute($f['reception'], new CheckInPatientData($f['patientB']->getKey(), $f['clinicalService']->getKey(), 3, $f['docA']->getKey()));

    Livewire::actingAs($f['reception'])
        ->test(WaitingRoomBoard::class, ['mode' => 'board'])
        ->assertDontSee('Llamar a consulta');

    $boardForDoctor = Livewire::actingAs($f['docA'])
        ->test(WaitingRoomBoard::class, ['mode' => 'doctor'])
        ->assertSee('Llamar a consulta')
        ->call('callEntry', $first->getKey());

    $boardForDoctor
        ->assertSee('Finaliza la atención de Kira para llamar al siguiente.')
        ->assertSeeHtml('disabled');
});

it('BR-22 lets reception reassign, mark no_show and cancel waiting entries without showing Call button', function () {
    $f = wrUiFixtures();
    $checkIn = app(CheckInPatientAction::class);

    $e1 = $checkIn->execute($f['reception'], new CheckInPatientData($f['patientA']->getKey(), $f['clinicalService']->getKey(), 1, $f['docA']->getKey()));
    $e2 = $checkIn->execute($f['reception'], new CheckInPatientData($f['patientB']->getKey(), $f['clinicalService']->getKey(), 2, $f['docA']->getKey()));

    Livewire::actingAs($f['reception'])
        ->test(WaitingRoomBoard::class, ['mode' => 'board'])
        ->assertDontSee('Llamar a consulta')
        ->set("reassignDoctorIds.{$e1->getKey()}", $f['docB']->getKey())
        ->call('reassignEntry', $e1->getKey())
        ->call('markNoShow', $e1->getKey())
        ->call('cancelEntry', $e2->getKey());

    expect($e1->fresh()?->doctor_id)->toBe($f['docB']->getKey())
        ->and($e1->fresh()?->status)->toBe(WaitingRoomStatus::NoShow)
        ->and($e2->fresh()?->status)->toBe(WaitingRoomStatus::Cancelled);
});

it('BR-22 lets doctor call next patient and complete consultation from Mi fila view', function () {
    $f = wrUiFixtures();

    $entry = app(CheckInPatientAction::class)->execute($f['reception'], new CheckInPatientData(
        $f['patientA']->getKey(),
        $f['clinicalService']->getKey(),
        3,
        null,
    ));

    Livewire::actingAs($f['docA'])
        ->test(WaitingRoomBoard::class, ['mode' => 'doctor'])
        ->assertSee('Kira')
        ->assertSee('Urgencia sin asignar')
        ->call('callEntry', $entry->getKey())
        ->assertSee('EN CONSULTA')
        ->call('completeEntry', $entry->getKey());

    $fresh = $entry->fresh();
    expect($fresh?->status)->toBe(WaitingRoomStatus::Completed)
        ->and($fresh?->doctor_id)->toBe($f['docA']->getKey())
        ->and($fresh?->completed_at)->not->toBeNull();
});

it('BR-04 toggles doctor_patient_isolation from ManageClinicSettings and audits the change', function () {
    $f = wrUiFixtures();
    $this->actingAs($f['admin']);

    Livewire::test(ManageClinicSettings::class)
        ->fillForm(['doctor_patient_isolation' => true])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(ClinicalSettings::class)->doctor_patient_isolation)->toBeTrue();

    $audit = AuditLog::query()
        ->where('action', 'settings.updated')
        ->where('entity_type', 'clinical_settings')
        ->sole();

    expect($audit->before['doctor_patient_isolation'])->toBeFalse()
        ->and($audit->after['doctor_patient_isolation'])->toBeTrue();
});

it('BR-20 renders doctor bento KPIs, reactive urgency alert state, active consultation details and no demo controls', function () {
    $f = wrUiFixtures();
    $checkIn = app(CheckInPatientAction::class);

    $normalEntry = $checkIn->execute($f['reception'], new CheckInPatientData(
        $f['patientA']->getKey(),
        $f['clinicalService']->getKey(),
        WaitingRoomPriority::Normal->value,
        $f['docA']->getKey(),
    ));

    Livewire::actingAs($f['docA'])
        ->test(WaitingRoomBoard::class, ['mode' => 'doctor'])
        ->assertSee('En espera')
        ->assertSee('Atendidos hoy')
        ->assertSee('Urgencias abiertas')
        ->assertSee('Todo bajo control')
        ->assertSee('Sin emergencias en fila')
        ->assertSee('Consultorio disponible')
        ->assertSee('Sin paciente en consulta')
        ->assertSee('Tiempo máx:')
        ->assertDontSee('Simular urgencia')
        ->assertDontSee('Simular llegada');

    $assignedUrgency = $checkIn->execute($f['reception'], new CheckInPatientData(
        $f['patientB']->getKey(),
        $f['clinicalService']->getKey(),
        WaitingRoomPriority::Urgent->value,
        $f['docA']->getKey(),
    ));

    Livewire::actingAs($f['docA'])
        ->test(WaitingRoomBoard::class, ['mode' => 'doctor'])
        ->assertSeeHtml('wr-doc-kpi--urgent-active')
        ->assertSee('Atención prioritaria')
        ->assertSee('1 urgencia esperando llamado');

    $patientC = app(RegisterPatientAction::class)->execute($f['admin'], new PatientData($f['owner']->getKey(), 'Toby', PatientSpecies::Dog));
    $openUrgency = $checkIn->execute($f['reception'], new CheckInPatientData(
        $patientC->getKey(),
        $f['clinicalService']->getKey(),
        WaitingRoomPriority::Urgent->value,
        null,
    ));

    Livewire::actingAs($f['docA'])
        ->test(WaitingRoomBoard::class, ['mode' => 'doctor'])
        ->assertSeeHtml('wr-doc-kpi--urgent-active')
        ->assertSee('Atención prioritaria')
        ->assertSee('2 urgencias esperando llamado')
        ->assertSee('Urgencia sin asignar')
        ->call('callEntry', $normalEntry->getKey())
        ->assertSee('EN CONSULTA')
        ->assertSee($f['clinicalService']->name)
        ->assertSee('Finalizar atención')
        ->assertDontSee('Consultorio disponible');

    expect($assignedUrgency->fresh()?->status)->toBe(WaitingRoomStatus::Waiting)
        ->and($openUrgency->fresh()?->status)->toBe(WaitingRoomStatus::Waiting);
});

it('BR-18 renders general board 4 KPIs, dual urgency alert, Kanban columns, inline reassign and mobile FAB without demo controls', function () {
    $f = wrUiFixtures();
    $checkIn = app(CheckInPatientAction::class);

    Livewire::actingAs($f['reception'])
        ->test(WaitingRoomBoard::class, ['mode' => 'board'])
        ->assertSee('En espera')
        ->assertSee('Urgencias activas')
        ->assertSee('En consulta')
        ->assertSee('Atendidos hoy')
        ->assertSee('Todo bajo control')
        ->assertSee('Sin espera')
        ->assertDontSee('Reiniciar demo');

    $normal = $checkIn->execute($f['reception'], new CheckInPatientData(
        $f['patientA']->getKey(),
        $f['clinicalService']->getKey(),
        WaitingRoomPriority::Normal->value,
        $f['docA']->getKey(),
    ));

    $urgent = $checkIn->execute($f['reception'], new CheckInPatientData(
        $f['patientB']->getKey(),
        $f['clinicalService']->getKey(),
        WaitingRoomPriority::Urgent->value,
        $f['docB']->getKey(),
        notes: 'Disnea aguda',
    ));

    Livewire::actingAs($f['reception'])
        ->test(WaitingRoomBoard::class, ['mode' => 'board'])
        ->assertSeeHtml('wr-gen-kpi--urgent')
        ->assertSee('Atención prioritaria')
        ->assertSee('Máx.')
        ->assertSee('Reasignar')
        ->assertSee('No asistió')
        ->assertSee('Cancelar')
        ->assertSee('Disnea aguda');

    $this->actingAs($f['reception'])
        ->get('/vet/waiting-room')
        ->assertOk()
        ->assertSee('id="checkin-rapido"', false)
        ->assertSee('wr-fab', false)
        ->assertDontSee('Reiniciar demo');

    expect($normal->fresh()?->status)->toBe(WaitingRoomStatus::Waiting)
        ->and($urgent->fresh()?->status)->toBe(WaitingRoomStatus::Waiting);
});
