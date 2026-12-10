<?php

declare(strict_types=1);

use App\Actions\Catalog\DeactivateServiceAction;
use App\Actions\Catalog\RestoreServiceAction;
use App\Actions\Catalog\UpsertServiceAction;
use App\DTOs\Catalog\ServiceData;
use App\Enums\RoleName;
use App\Enums\ServiceCategory;
use App\Exceptions\Domain\InvalidServiceException;
use App\Models\Service;
use App\Queries\Catalog\ActiveServicesQuery;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

require_once dirname(__DIR__).'/Settings/StaffTestHelpers.php';

beforeEach(fn () => seedRoles());

function serviceData(
    string $name = 'Consulta general',
    ServiceCategory $category = ServiceCategory::Clinical,
    string $price = '25.00',
    int $minutes = 30,
): ServiceData {
    return new ServiceData(name: $name, category: $category, priceUsd: $price, durationMinutes: $minutes);
}

it('BR-63 rejects service with non-positive duration or negative price', function (ServiceData $data) {
    $actor = userWithRole(RoleName::Manager);

    expect(fn () => app(UpsertServiceAction::class)->execute($actor, $data))
        ->toThrow(InvalidServiceException::class);

    expect(Service::withTrashed()->count())->toBe(0)
        ->and(InvalidServiceException::RULE)->toBe('BR-63');
})->with([
    'zero duration' => [fn (): ServiceData => serviceData(minutes: 0)],
    'negative duration' => [fn (): ServiceData => serviceData(minutes: -15)],
    'negative price' => [fn (): ServiceData => serviceData(price: '-1.00')],
    'malformed price' => [fn (): ServiceData => serviceData(price: 'veinticinco')],
]);

it('BR-63 forbids managing services without catalog.manage', function (RoleName $role) {
    $actor = userWithRole($role);

    expect(fn () => app(UpsertServiceAction::class)->execute($actor, serviceData()))
        ->toThrow(AuthorizationException::class);

    expect(Service::withTrashed()->count())->toBe(0);
})->with([RoleName::Reception, RoleName::Doctor, RoleName::Owner]);

it('BR-63 grants catalog.manage to admin and manager and denies it to the rest', function () {
    foreach ([RoleName::Admin, RoleName::Manager] as $role) {
        $actor = userWithRole($role);

        expect(Gate::forUser($actor)->allows('create', Service::class))->toBeTrue();
    }

    foreach ([RoleName::Reception, RoleName::Doctor, RoleName::Owner] as $role) {
        expect(Gate::forUser(userWithRole($role))->allows('create', Service::class))->toBeFalse();
    }
});

it('BR-63 stores price_usd with brick/math scale 2 and zero price allowed', function (string $input, string $stored) {
    $service = app(UpsertServiceAction::class)->execute(userWithRole(RoleName::Manager), serviceData(price: $input));

    expect($service->price_usd)->toBe($stored)
        ->and((string) $service->getRawOriginal('price_usd'))->toContain($stored);
})->with([
    'integer price' => ['25', '25.00'],
    'one decimal' => ['25.5', '25.50'],
    'zero price' => ['0', '0.00'],
]);

it('BR-63 soft-deletes and restores a service without force deleting history', function () {
    $actor = userWithRole(RoleName::Manager);
    $service = app(UpsertServiceAction::class)->execute($actor, serviceData());
    $id = $service->getKey();

    app(DeactivateServiceAction::class)->execute($actor, $service);

    expect(Service::query()->whereKey($id)->exists())->toBeFalse()
        ->and(Service::withTrashed()->whereKey($id)->exists())->toBeTrue()
        ->and(Service::withTrashed()->whereKey($id)->sole()->deleted_at)->not->toBeNull();

    app(RestoreServiceAction::class)->execute($actor, Service::withTrashed()->whereKey($id)->sole());

    expect(Service::query()->whereKey($id)->exists())->toBeTrue();
});

it('BR-63 excludes soft-deleted services from ActiveServicesQuery', function () {
    $actor = userWithRole(RoleName::Manager);
    $upsert = app(UpsertServiceAction::class);

    $consultation = $upsert->execute($actor, serviceData(name: 'Consulta general'));
    $bath = $upsert->execute($actor, serviceData(name: 'Baño y corte', category: ServiceCategory::Grooming));
    $upsert->execute($actor, serviceData(name: 'Radiografía', category: ServiceCategory::Other));

    app(DeactivateServiceAction::class)->execute($actor, $bath);

    $active = app(ActiveServicesQuery::class)->builder()->pluck('name')->all();

    expect($active)->toBe(['Consulta general', 'Radiografía'])
        ->and(app(ActiveServicesQuery::class)->builder(ServiceCategory::Other)->pluck('name')->all())->toBe(['Radiografía'])
        ->and(app(ActiveServicesQuery::class)->builder()->whereKey($consultation->getKey())->exists())->toBeTrue();
});

it('BR-63 rejects a second active service with the same name', function () {
    $actor = userWithRole(RoleName::Manager);
    $upsert = app(UpsertServiceAction::class);
    $upsert->execute($actor, serviceData(name: 'Consulta general'));

    expect(fn () => $upsert->execute($actor, serviceData(name: 'consulta general')))
        ->toThrow(InvalidServiceException::class);

    expect(Service::withTrashed()->count())->toBe(1);
});

it('BR-63 edits an existing service without changing its identity', function () {
    $actor = userWithRole(RoleName::Manager);
    $upsert = app(UpsertServiceAction::class);
    $service = $upsert->execute($actor, serviceData());

    $updated = $upsert->execute($actor, serviceData(name: 'Consulta general', price: '30', minutes: 20), $service);

    expect($updated->getKey())->toBe($service->getKey())
        ->and($updated->price_usd)->toBe('30.00')
        ->and($updated->duration_minutes)->toBe(20)
        ->and(Service::withTrashed()->count())->toBe(1);
});

it('BR-63 denies restoring and archiving without catalog.manage', function () {
    $manager = userWithRole(RoleName::Manager);
    $reception = userWithRole(RoleName::Reception);
    $service = app(UpsertServiceAction::class)->execute($manager, serviceData());

    expect(fn () => app(DeactivateServiceAction::class)->execute($reception, $service))
        ->toThrow(AuthorizationException::class);

    app(DeactivateServiceAction::class)->execute($manager, $service);

    expect(fn () => app(RestoreServiceAction::class)->execute($reception, Service::withTrashed()->sole()))
        ->toThrow(AuthorizationException::class)
        ->and(Service::query()->exists())->toBeFalse();
});
