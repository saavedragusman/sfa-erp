<?php

declare(strict_types=1);

use App\Enums\RoleName;
use App\Enums\ServiceCategory;
use App\Filament\Resources\Catalog\Pages\CreateService;
use App\Filament\Resources\Catalog\Pages\EditService;
use App\Filament\Resources\Catalog\Pages\ListServices;
use App\Models\Service;
use Filament\Facades\Filament;
use Livewire\Livewire;

require_once dirname(__DIR__).'/Settings/StaffTestHelpers.php';

beforeEach(function () {
    seedRoles();
    Filament::setCurrentPanel('vet');
});

it('BR-63 exposes services screen only to users with catalog.manage', function (RoleName $role) {
    $this->actingAs(userWithRole($role));

    $this->get('/vet/services')->assertForbidden();
    $this->get('/vet/services/create')->assertForbidden();
})->with([RoleName::Reception, RoleName::Doctor, RoleName::Owner]);

it('BR-63 shows the services screen to admin and manager', function (RoleName $role) {
    $this->actingAs(userWithRole($role));

    $this->get('/vet/services')->assertOk();
    $this->get('/vet/services/create')->assertOk();
})->with([RoleName::Admin, RoleName::Manager]);

it('BR-63 returns 404 for non-numeric service record keys', function () {
    $this->actingAs(userWithRole(RoleName::Manager));

    $this->get('/vet/services/abc/edit')->assertNotFound();
    $this->get('/vet/services/1.5/edit')->assertNotFound();
});

it('BR-63 creates, edits and archives a service through Filament using the Actions', function () {
    $manager = userWithRole(RoleName::Manager);

    Livewire::actingAs($manager)->test(CreateService::class)
        ->fillForm([
            'name' => 'Consulta general',
            'category' => ServiceCategory::Clinical->value,
            'price_usd' => '25',
            'duration_minutes' => 30,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $service = Service::query()->where('name', 'Consulta general')->sole();

    expect($service->price_usd)->toBe('25.00');

    Livewire::actingAs($manager)->test(EditService::class, ['record' => $service->getRouteKey()])
        ->fillForm(['price_usd' => '30.5', 'duration_minutes' => 45])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($service->fresh()?->price_usd)->toBe('30.50')
        ->and($service->fresh()?->duration_minutes)->toBe(45);

    Livewire::actingAs($manager)->test(ListServices::class)
        ->callTableAction('deactivate', $service);

    expect(Service::query()->whereKey($service->getKey())->exists())->toBeFalse()
        ->and(Service::withTrashed()->whereKey($service->getKey())->exists())->toBeTrue();
});

it('BR-63 finds archived services under the Archivados filter and restores them', function () {
    $manager = userWithRole(RoleName::Manager);
    $archived = Service::query()->create([
        'name' => 'Toma de muestra',
        'category' => ServiceCategory::Other,
        'price_usd' => '10.00',
        'duration_minutes' => 15,
    ]);
    $archived->delete();

    Livewire::actingAs($manager)->test(ListServices::class)
        ->assertCanNotSeeTableRecords([$archived])
        ->filterTable('trashed', false)
        ->assertTableActionVisible('restore', $archived)
        ->assertTableActionHidden('edit', $archived)
        ->callTableAction('restore', $archived);

    expect($archived->fresh()?->trashed())->toBeFalse();
});
