<?php

declare(strict_types=1);

use App\Actions\Settings\CreateStaffMemberAction;
use App\Actions\Settings\DeactivateStaffMemberAction;
use App\DTOs\Settings\StaffMemberData;
use App\Enums\Permission;
use App\Enums\RoleName;
use App\Exceptions\Domain\CannotDeactivateStaffException;
use App\Exceptions\Domain\InvalidStaffRolesException;
use App\Filament\Resources\Staff\Pages\ListStaff;
use App\Models\AuditLog;
use App\Models\User;
use App\Providers\Filament\VetPanelProvider;
use App\Queries\Settings\ActiveStaffQuery;
use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

require_once __DIR__.'/StaffTestHelpers.php';

beforeEach(function () {
    seedRoles();
    Notification::fake();
});

it('BR-61 blocks login and new assignments for deactivated staff', function () {
    $admin = userWithRole(RoleName::Admin);
    $doctor = userWithRole(RoleName::Doctor);

    expect(Auth::attempt(['email' => $doctor->email, 'password' => 'password']))->toBeTrue();
    Auth::logout();

    app(DeactivateStaffMemberAction::class)->execute($admin, $doctor);

    expect(Auth::attempt(['email' => $doctor->email, 'password' => 'password']))->toBeFalse()
        ->and(app(ActiveStaffQuery::class)->builder()->whereKey($doctor->getKey())->exists())->toBeFalse()
        ->and(app(ActiveStaffQuery::class)->builder()->whereKey($admin->getKey())->exists())->toBeTrue();
});

it('BR-61 forbids deactivating staff without staff.manage', function (RoleName $role) {
    $actor = userWithRole($role);
    $target = userWithRole(RoleName::Doctor);

    expect(fn () => app(DeactivateStaffMemberAction::class)->execute($actor, $target))
        ->toThrow(AuthorizationException::class);

    expect($target->fresh()?->isActive())->toBeTrue()
        ->and(AuditLog::where('action', 'staff.deactivated')->exists())->toBeFalse();
})->with([RoleName::Reception, RoleName::Doctor, RoleName::Owner]);

it('BR-61 forbids manager from deactivating an admin without staff.manage_admins', function () {
    $manager = userWithRole(RoleName::Manager);
    $admin = userWithRole(RoleName::Admin);
    $doctor = userWithRole(RoleName::Doctor);

    expect(fn () => app(DeactivateStaffMemberAction::class)->execute($manager, $admin))
        ->toThrow(AuthorizationException::class);

    expect($admin->fresh()?->isActive())->toBeTrue();

    app(DeactivateStaffMemberAction::class)->execute($manager, $doctor);

    expect($doctor->fresh()?->isActive())->toBeFalse();
});

it('BR-61 invalidates active database sessions and remember token on deactivation', function () {
    $admin = userWithRole(RoleName::Admin);
    $doctor = userWithRole(RoleName::Doctor);
    $previousToken = $doctor->remember_token;

    DB::table('sessions')->insert([
        'id' => 'doctor-session',
        'user_id' => $doctor->getKey(),
        'ip_address' => '127.0.0.1',
        'user_agent' => 'pest',
        'payload' => 'payload',
        'last_activity' => now()->getTimestamp(),
    ]);

    DB::table('password_reset_tokens')->insert([
        'email' => $doctor->email,
        'token' => 'pending-token',
        'created_at' => now(),
    ]);

    app(DeactivateStaffMemberAction::class)->execute($admin, $doctor);

    $member = $doctor->fresh();

    expect(DB::table('sessions')->where('user_id', $doctor->getKey())->exists())->toBeFalse()
        ->and(DB::table('password_reset_tokens')->where('email', $doctor->email)->exists())->toBeFalse()
        ->and($member?->remember_token)->not->toBeNull()
        ->and($member?->remember_token)->not->toBe($previousToken);
});

it('BR-61 denies panel access immediately to a deactivated staff member', function () {
    $admin = userWithRole(RoleName::Admin);
    $doctor = userWithRole(RoleName::Doctor);
    $panel = Panel::make()->id(VetPanelProvider::ID);

    expect($doctor->canAccessPanel($panel))->toBeTrue();

    app(DeactivateStaffMemberAction::class)->execute($admin, $doctor);

    expect($doctor->fresh()?->canAccessPanel($panel))->toBeFalse();

    $this->actingAs($doctor->fresh())->get('/vet')->assertForbidden();
});

it('BR-61 preserves user record and audit history without deleting rows', function () {
    $admin = userWithRole(RoleName::Admin);
    $created = app(CreateStaffMemberAction::class)->execute($admin, new StaffMemberData(
        name: 'Iván Rojas',
        email: 'ivan@example.com',
        roles: [RoleName::Doctor],
    ));

    app(DeactivateStaffMemberAction::class)->execute($admin, $created);

    $member = User::query()->whereKey($created->getKey())->first();

    expect($member)->not->toBeNull()
        ->and($member?->deactivated_at)->not->toBeNull()
        ->and($member?->roles->pluck('name')->all())->toBe([RoleName::Doctor->value])
        ->and(AuditLog::where('action', 'staff.created')->where('entity_id', $created->getKey())->exists())->toBeTrue()
        ->and(AuditLog::where('action', 'staff.deactivated')->where('entity_id', $created->getKey())->exists())->toBeTrue();
});

it('BR-61 rejects self-deactivation, last active admin and already deactivated staff', function () {
    $action = app(DeactivateStaffMemberAction::class);
    $admin = userWithRole(RoleName::Admin);
    $secondAdmin = userWithRole(RoleName::Admin);
    $manager = userWithRole(RoleName::Manager);

    // A non-admin can hold the admin-management permission: permissions, not roles, decide.
    $manager->givePermissionTo([Permission::StaffManage->value, Permission::StaffManageAdmins->value]);

    expect(fn () => $action->execute($admin, $admin))->toThrow(CannotDeactivateStaffException::class);

    $action->execute($admin, $secondAdmin);

    expect(fn () => $action->execute($manager->fresh(), $admin))->toThrow(CannotDeactivateStaffException::class)
        ->and($admin->fresh()?->isActive())->toBeTrue();

    expect(fn () => $action->execute($admin, $secondAdmin))->toThrow(CannotDeactivateStaffException::class);

    expect(CannotDeactivateStaffException::RULE)->toBe('BR-61');
});

it('BR-61 rejects an owner as the deactivation target', function () {
    $admin = userWithRole(RoleName::Admin);
    $owner = userWithRole(RoleName::Owner);

    expect(fn () => app(DeactivateStaffMemberAction::class)->execute($admin, $owner))
        ->toThrow(InvalidStaffRolesException::class);
});

it('BR-57 audits staff deactivation with before and after values and rolls back on audit failure', function () {
    $action = app(DeactivateStaffMemberAction::class);
    $admin = userWithRole(RoleName::Admin);
    $doctor = userWithRole(RoleName::Doctor);

    $action->execute($admin, $doctor);

    $log = AuditLog::where('action', 'staff.deactivated')->where('entity_id', $doctor->getKey())->firstOrFail();

    expect($log->actor_id)->toBe($admin->getKey())
        ->and(array_key_exists('deactivated_at', (array) $log->before))->toBeTrue()
        ->and($log->before['deactivated_at'])->toBeNull()
        ->and($log->after['deactivated_at'])->not->toBeNull();

    $receiver = userWithRole(RoleName::Doctor);

    DB::unprepared("CREATE FUNCTION test_fail_deactivation_audit() RETURNS trigger AS \$\$ BEGIN RAISE EXCEPTION 'audit down'; END; \$\$ LANGUAGE plpgsql");
    DB::unprepared('CREATE TRIGGER test_fail_deactivation_audit BEFORE INSERT ON audit_logs FOR EACH ROW EXECUTE FUNCTION test_fail_deactivation_audit()');

    expect(fn () => $action->execute($admin, $receiver))->toThrow(QueryException::class, 'audit down');

    expect($receiver->fresh()?->isActive())->toBeTrue();
});

it('BR-61 rolls the deactivation column and its partial index back and applies them again', function () {
    $file = 'database/migrations/2026_12_08_000000_add_deactivated_at_to_users_table.php';
    $indexCount = fn (): int => (int) DB::selectOne("SELECT count(*) AS c FROM pg_indexes WHERE tablename = 'users' AND indexname = 'users_active_idx'")->c;

    expect(Schema::hasColumn('users', 'deactivated_at'))->toBeTrue()
        ->and($indexCount())->toBe(1);

    expect(Artisan::call('migrate:rollback', ['--path' => $file, '--force' => true]))->toBe(0);

    expect(Schema::hasColumn('users', 'deactivated_at'))->toBeFalse()
        ->and($indexCount())->toBe(0);

    expect(Artisan::call('migrate', ['--force' => true]))->toBe(0);

    expect(Schema::hasColumn('users', 'deactivated_at'))->toBeTrue();
});

it('BR-61 deactivates a staff member from the staff table action', function () {
    Filament::setCurrentPanel(VetPanelProvider::ID);

    $admin = userWithRole(RoleName::Admin);
    $doctor = userWithRole(RoleName::Doctor);

    Livewire::actingAs($admin)->test(ListStaff::class)
        ->assertTableActionVisible('deactivate', $doctor)
        ->assertTableActionHidden('deactivate', $admin)
        ->callTableAction('deactivate', $doctor);

    expect($doctor->fresh()?->isActive())->toBeFalse();
});
