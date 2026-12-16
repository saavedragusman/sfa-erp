<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function permissionsOf(RoleName $role): array
{
    return Role::findByName($role->value)->permissions->pluck('name')->sort()->values()->all();
}

it('BR-01 seeds staff.manage to admin and manager', function () {
    expect(permissionsOf(RoleName::Admin))->toContain(Permission::StaffManage->value)
        ->and(permissionsOf(RoleName::Manager))->toContain(Permission::StaffManage->value);
});

it('BR-01 seeds staff.manage_admins only to admin', function () {
    expect(permissionsOf(RoleName::Admin))->toContain(Permission::StaffManageAdmins->value);

    foreach ([RoleName::Manager, RoleName::Reception, RoleName::Doctor, RoleName::Owner] as $role) {
        expect(permissionsOf($role))->not->toContain(Permission::StaffManageAdmins->value);
    }
});

it('BR-01 grants no staff permission to reception, doctor or owner', function () {
    $staffPermissions = [
        Permission::StaffManage->value,
        Permission::StaffManageAdmins->value,
    ];

    foreach ([RoleName::Reception, RoleName::Doctor, RoleName::Owner] as $role) {
        expect(array_intersect(permissionsOf($role), $staffPermissions))->toBe([]);
    }
});

it('BR-07 seeds owners.create and patients.create to reception, manager and admin', function () {
    foreach ([RoleName::Admin, RoleName::Manager, RoleName::Reception] as $role) {
        expect(permissionsOf($role))->toContain(Permission::OwnersCreate->value)
            ->and(permissionsOf($role))->toContain(Permission::PatientsCreate->value);
    }

    foreach ([RoleName::Doctor, RoleName::Owner] as $role) {
        expect(permissionsOf($role))->not->toContain(Permission::OwnersCreate->value)
            ->and(permissionsOf($role))->not->toContain(Permission::PatientsCreate->value);
    }
});

it('BR-63 seeds catalog.manage only to admin and manager', function () {
    expect(permissionsOf(RoleName::Admin))->toContain(Permission::CatalogManage->value)
        ->and(permissionsOf(RoleName::Manager))->toContain(Permission::CatalogManage->value);

    foreach ([RoleName::Reception, RoleName::Doctor, RoleName::Owner] as $role) {
        expect(permissionsOf($role))->not->toContain(Permission::CatalogManage->value);
    }
});

it('BR-04 seeds patients.view_all to admin, manager and reception but not doctor', function () {
    foreach ([RoleName::Admin, RoleName::Manager, RoleName::Reception] as $role) {
        expect(permissionsOf($role))->toContain(Permission::PatientsViewAll->value);
    }

    foreach ([RoleName::Doctor, RoleName::Owner] as $role) {
        expect(permissionsOf($role))->not->toContain(Permission::PatientsViewAll->value);
    }
});

it('BR-18 seeds waiting room permissions to admin, manager, reception and doctor according to matrix', function () {
    expect(permissionsOf(RoleName::Admin))->toContain(
        Permission::WaitingRoomView->value,
        Permission::WaitingRoomViewAll->value,
        Permission::WaitingRoomCheckIn->value,
        Permission::WaitingRoomCall->value,
        Permission::WaitingRoomReassign->value,
        Permission::WaitingRoomManage->value,
    );

    expect(permissionsOf(RoleName::Manager))->toContain(
        Permission::WaitingRoomView->value,
        Permission::WaitingRoomViewAll->value,
        Permission::WaitingRoomCheckIn->value,
        Permission::WaitingRoomReassign->value,
        Permission::WaitingRoomManage->value,
    )->not->toContain(Permission::WaitingRoomCall->value);

    expect(permissionsOf(RoleName::Reception))->toContain(
        Permission::WaitingRoomView->value,
        Permission::WaitingRoomViewAll->value,
        Permission::WaitingRoomCheckIn->value,
        Permission::WaitingRoomReassign->value,
        Permission::WaitingRoomManage->value,
    )->not->toContain(Permission::WaitingRoomCall->value);

    expect(permissionsOf(RoleName::Doctor))->toContain(
        Permission::WaitingRoomView->value,
        Permission::WaitingRoomCall->value,
        Permission::WaitingRoomReassign->value,
    )->not->toContain(
        Permission::WaitingRoomViewAll->value,
        Permission::WaitingRoomCheckIn->value,
        Permission::WaitingRoomManage->value,
    );

    expect(array_intersect(permissionsOf(RoleName::Owner), [
        Permission::WaitingRoomView->value,
        Permission::WaitingRoomViewAll->value,
        Permission::WaitingRoomCheckIn->value,
        Permission::WaitingRoomCall->value,
        Permission::WaitingRoomReassign->value,
        Permission::WaitingRoomManage->value,
    ]))->toBe([]);
});

it('BR-01 keeps the seeder idempotent', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    expect(Role::count())->toBe(count(RoleName::cases()))
        ->and(permissionsOf(RoleName::Admin))->toBe(collect(Permission::cases())->map(fn (Permission $p): string => $p->value)->sort()->values()->all());
});

it('BR-01 keeps user factory and password hashing unchanged', function () {
    $user = User::factory()->create(['password' => 'secret-pass']);

    expect($user->fresh()->password)->not->toBe('secret-pass')
        ->and(password_verify('secret-pass', $user->fresh()->password))->toBeTrue()
        ->and($user->roles)->toBeEmpty();
});

it('BR-01 database seeder seeds roles and permissions but creates no user', function () {
    $this->seed(DatabaseSeeder::class);

    expect(User::count())->toBe(0)
        ->and(Role::count())->toBe(count(RoleName::cases()));
});

it('BR-01 seeds roles under the default auth guard', function () {
    config([
        'auth.guards.staff' => ['driver' => 'session', 'provider' => 'users'],
        'auth.defaults.guard' => 'staff',
    ]);

    $this->seed(RolesAndPermissionsSeeder::class);

    expect(Role::where('guard_name', 'staff')->count())->toBe(count(RoleName::cases()));
});
