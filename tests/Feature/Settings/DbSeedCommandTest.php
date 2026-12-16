<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\Models\Role;

function seededPermissions(RoleName $role): array
{
    return Role::findByName($role->value)->permissions->pluck('name')->sort()->values()->all();
}

it('BR-01 seeds roles and permissions on an empty database with model events disabled, as db:seed does', function () {
    // DatabaseSeeder uses WithoutModelEvents, which also silences Spatie's cache-flush listeners.
    Model::withoutEvents(fn () => $this->seed(RolesAndPermissionsSeeder::class));

    expect(seededPermissions(RoleName::Admin))->toBe(collect(Permission::cases())->map(fn (Permission $p): string => $p->value)->sort()->values()->all())
        ->and(seededPermissions(RoleName::Manager))->toContain(Permission::StaffManage->value)->not->toContain(Permission::StaffManageAdmins->value);
});

it('BR-01 db:seed seeds all directory and catalog permissions on an empty database', function () {
    $directoryPermissions = [
        Permission::OwnersView->value,
        Permission::OwnersCreate->value,
        Permission::OwnersUpdate->value,
        Permission::PatientsView->value,
        Permission::PatientsCreate->value,
        Permission::PatientsUpdate->value,
        Permission::CatalogManage->value,
    ];

    $this->artisan('db:seed')->assertSuccessful();

    expect(PermissionModel::query()->whereIn('name', $directoryPermissions)->count())->toBe(count($directoryPermissions))
        ->and(seededPermissions(RoleName::Reception))->toContain(Permission::OwnersCreate->value, Permission::PatientsCreate->value)
        ->and(seededPermissions(RoleName::Doctor))->toContain(Permission::OwnersView->value, Permission::PatientsView->value)
        ->and(seededPermissions(RoleName::Reception))->not->toContain(Permission::CatalogManage->value);
});

it('BR-01 db:seed seeds all waiting room permissions on an empty database', function () {
    $waitingRoomPermissions = [
        Permission::PatientsViewAll->value,
        Permission::WaitingRoomView->value,
        Permission::WaitingRoomViewAll->value,
        Permission::WaitingRoomCheckIn->value,
        Permission::WaitingRoomCall->value,
        Permission::WaitingRoomReassign->value,
        Permission::WaitingRoomManage->value,
    ];

    $this->artisan('db:seed')->assertSuccessful();

    expect(PermissionModel::query()->whereIn('name', $waitingRoomPermissions)->count())->toBe(count($waitingRoomPermissions))
        ->and(seededPermissions(RoleName::Reception))->toContain(
            Permission::PatientsViewAll->value,
            Permission::WaitingRoomView->value,
            Permission::WaitingRoomViewAll->value,
            Permission::WaitingRoomCheckIn->value,
            Permission::WaitingRoomReassign->value,
            Permission::WaitingRoomManage->value,
        )
        ->and(seededPermissions(RoleName::Doctor))->toContain(
            Permission::WaitingRoomView->value,
            Permission::WaitingRoomCall->value,
            Permission::WaitingRoomReassign->value,
        )
        ->and(seededPermissions(RoleName::Doctor))->not->toContain(
            Permission::PatientsViewAll->value,
            Permission::WaitingRoomViewAll->value,
            Permission::WaitingRoomCheckIn->value,
            Permission::WaitingRoomManage->value,
        );
});

it('BR-01 db:seed works from the artisan command on an empty database', function () {
    $this->artisan('db:seed')->assertSuccessful();

    expect(Role::count())->toBe(count(RoleName::cases()))->and(User::count())->toBe(0);
});
