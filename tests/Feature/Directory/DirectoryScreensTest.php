<?php

declare(strict_types=1);

use App\Actions\Directory\RegisterOwnerAction;
use App\Actions\Directory\RegisterPatientAction;
use App\DTOs\Directory\OwnerData;
use App\DTOs\Directory\PatientData;
use App\Enums\PatientSpecies;
use App\Enums\RoleName;
use App\Filament\Resources\Directory\Pages\CreateOwner;
use App\Filament\Resources\Directory\Pages\CreatePatient;
use App\Filament\Resources\Directory\Pages\EditOwner;
use App\Filament\Resources\Directory\Pages\ListOwners;
use App\Filament\Resources\Directory\Pages\ListPatients;
use App\Filament\Resources\Directory\RelationManagers\PatientsRelationManager;
use App\Models\Owner;
use App\Models\Patient;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

require_once dirname(__DIR__).'/Settings/StaffTestHelpers.php';

beforeEach(function () {
    seedRoles();
    Filament::setCurrentPanel('vet');
});

it('BR-06 restricts OwnerResource routes by owners permissions and returns 404 for non-numeric keys', function () {
    $reception = userWithRole(RoleName::Reception);
    $this->actingAs($reception);

    $this->get('/vet/owners')->assertOk();
    $this->get('/vet/owners/create')->assertOk();
    $this->get('/vet/owners/abc/edit')->assertNotFound();

    $owner = app(RegisterOwnerAction::class)->execute(userWithRole(RoleName::Admin), new OwnerData(
        documentId: 'V-12345678',
        fullName: 'Ana Pérez',
        whatsapp: '+584141234567',
    ));

    $this->get('/vet/owners/'.$owner->getRouteKey().'/edit')->assertOk();

    $this->actingAs(userWithRole(RoleName::Owner))->get('/vet/owners')->assertForbidden();
    $this->actingAs(userWithRole(RoleName::Doctor))->get('/vet/owners')->assertOk();
});

it('BR-06 creates and edits an owner through OwnerResource with Venezuelan formatting', function () {
    $reception = userWithRole(RoleName::Reception);

    Livewire::actingAs($reception)->test(CreateOwner::class)
        ->fillForm([
            'document_id' => 'v-12.345.678',
            'full_name' => 'Ana Pérez',
            'whatsapp' => '+58 414-123-4567',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $owner = Owner::query()->sole();

    expect($owner->document_id)->toBe('V-12345678')
        ->and($owner->whatsapp)->toBe('+584141234567');

    Livewire::actingAs($reception)->test(EditOwner::class, ['record' => $owner->getRouteKey()])
        ->fillForm(['full_name' => 'Ana P. Rojas'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($owner->fresh()?->full_name)->toBe('Ana P. Rojas');
});

it('BR-07 executes quick owner+patient registration from OwnerResource header action', function () {
    $reception = userWithRole(RoleName::Reception);

    Livewire::actingAs($reception)->test(ListOwners::class)
        ->callAction('quick_register', data: [
            'document_id' => 'V-87654321',
            'full_name' => 'Beto Díaz',
            'whatsapp' => '+584149998877',
            'patient_name' => 'Michi',
            'species' => PatientSpecies::Cat->value,
        ]);

    $owner = Owner::query()->sole();
    $patient = Patient::query()->sole();

    expect($owner->document_id)->toBe('V-87654321')
        ->and($patient->owner_id)->toBe($owner->getKey())
        ->and($patient->name)->toBe('Michi');
});

it('BR-07 hides quick registration action when actor lacks patients.create', function () {
    $reception = userWithRole(RoleName::Reception);
    Role::findByName(RoleName::Reception->value)->revokePermissionTo('patients.create');
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    Livewire::actingAs($reception->fresh())->test(ListOwners::class)
        ->assertActionHidden('quick_register');

    // Give the permission back: the action must reappear for the same role, which is the exact boundary.
    Role::findByName(RoleName::Reception->value)->givePermissionTo('patients.create');
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    Livewire::actingAs(userWithRole(RoleName::Reception))->test(ListOwners::class)
        ->assertActionVisible('quick_register');
});

it('BR-09 restricts PatientResource routes by patients permissions and returns 404 for non-numeric keys', function () {
    $admin = userWithRole(RoleName::Admin);
    $owner = app(RegisterOwnerAction::class)->execute($admin, new OwnerData(
        documentId: 'V-12345678',
        fullName: 'Ana Pérez',
        whatsapp: '+584141234567',
    ));

    $this->actingAs(userWithRole(RoleName::Doctor));
    $this->get('/vet/patients')->assertOk();
    $this->get('/vet/patients/create')->assertForbidden();
    $this->get('/vet/patients/abc/edit')->assertNotFound();

    $patient = app(RegisterPatientAction::class)->execute($admin, new PatientData(
        ownerId: (int) $owner->getKey(),
        name: 'Firulais',
        species: PatientSpecies::Dog,
    ));

    $this->actingAs($admin);
    $this->get('/vet/patients/create')->assertOk();
    $this->get('/vet/patients/'.$patient->getRouteKey().'/edit')->assertOk();
    $this->get('/vet/patients/999999/edit')->assertNotFound();

    $this->actingAs(userWithRole(RoleName::Owner))->get('/vet/patients')->assertForbidden();
});

it('BR-09 registers and lists patients without N+1 queries', function () {
    $admin = userWithRole(RoleName::Admin);
    $owner = app(RegisterOwnerAction::class)->execute($admin, new OwnerData(
        documentId: 'V-12345678',
        fullName: 'Ana Pérez',
        whatsapp: '+584141234567',
    ));

    $patient = app(RegisterPatientAction::class)->execute($admin, new PatientData(
        ownerId: (int) $owner->getKey(),
        name: 'Firulais',
        species: PatientSpecies::Dog,
    ));

    Model::preventLazyLoading();

    Livewire::actingAs($admin)->test(ListPatients::class)
        ->assertCanSeeTableRecords([$patient]);
});

it('BR-09 registers a patient from the patient screen through the action', function () {
    $admin = userWithRole(RoleName::Admin);
    $owner = app(RegisterOwnerAction::class)->execute($admin, new OwnerData(
        documentId: 'V-12345678',
        fullName: 'Ana Pérez',
        whatsapp: '+584141234567',
    ));

    Livewire::actingAs($admin)->test(CreatePatient::class)
        ->fillForm([
            'name' => 'Firulais',
            'species' => PatientSpecies::Dog->value,
            'owner_id' => $owner->getKey(),
            'microchip' => '941 000 012 345 678',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Patient::query()->sole()->microchip)->toBe('941000012345678');
});

it('BR-09 registers a patient from the owner relation manager through the action', function () {
    $admin = userWithRole(RoleName::Admin);
    $owner = app(RegisterOwnerAction::class)->execute($admin, new OwnerData(
        documentId: 'V-12345678',
        fullName: 'Ana Pérez',
        whatsapp: '+584141234567',
    ));

    Livewire::actingAs($admin)->test(PatientsRelationManager::class, [
        'ownerRecord' => $owner,
        'pageClass' => EditOwner::class,
    ])
        ->callTableAction('create', data: [
            'name' => 'Michi',
            'species' => PatientSpecies::Cat->value,
        ]);

    $patient = Patient::query()->sole();

    expect($patient->name)->toBe('Michi')
        ->and($patient->owner_id)->toBe($owner->getKey());
});
