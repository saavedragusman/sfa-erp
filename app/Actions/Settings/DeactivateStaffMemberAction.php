<?php

declare(strict_types=1);

namespace App\Actions\Settings;

use App\Enums\RoleName;
use App\Exceptions\Domain\CannotDeactivateStaffException;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Staff\StaffRoles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * BR-61: a deactivated member cannot log in, loses their sessions and never receives new assignments,
 * but keeps their clinical and audit history. The audit row is written in the same transaction (BR-57).
 */
final class DeactivateStaffMemberAction
{
    public function __construct(
        private readonly StaffRoles $roles,
        private readonly AuditLogger $audit,
    ) {}

    public function execute(User $actor, User $member): User
    {
        $gate = Gate::forUser($actor);
        $gate->authorize('deactivateStaff', $member);

        // Removing an admin is as sensitive as granting the role (DEC-11).
        if ($this->roles->holdsAdmin($member)) {
            $gate->authorize('assignAdminRole', User::class);
        }

        $this->roles->assertMemberIsStaff($member);

        if ($actor->is($member)) {
            throw CannotDeactivateStaffException::selfDeactivation();
        }

        return DB::transaction(function () use ($actor, $member): User {
            $locked = User::query()->whereKey($member->getKey())->lockForUpdate()->firstOrFail();
            $locked->load('roles');

            if (! $locked->isActive()) {
                throw CannotDeactivateStaffException::alreadyDeactivated();
            }

            if ($this->roles->holdsAdmin($locked)) {
                // Serialize the last-admin guard: locking only the target row lets two concurrent
                // deactivations of the last two admins each read a count of 2 and leave zero admins.
                DB::statement("SELECT pg_advisory_xact_lock(hashtext('staff.deactivation.admin_guard'))");

                if ($this->activeAdmins() <= 1) {
                    throw CannotDeactivateStaffException::lastActiveAdmin();
                }
            }

            $before = $this->snapshot($locked);

            $locked->forceFill([
                'deactivated_at' => now(),
                // A rotated token also kills "remember me" cookies issued before this moment.
                'remember_token' => Str::random(60),
            ])->save();

            $this->forgetSessions($locked);
            $this->forgetPasswordTokens($locked);

            $after = $this->snapshot($locked->refresh());

            $this->audit->record($actor, 'staff.deactivated', $locked, $before, $after);

            return $locked;
        });
    }

    private function activeAdmins(): int
    {
        return User::query()
            ->whereNull('deactivated_at')
            ->whereHas('roles', fn (Builder $roles) => $roles->where('name', RoleName::Admin->value))
            ->count();
    }

    private function forgetSessions(User $member): void
    {
        /** @var string $table */
        $table = config('session.table', 'sessions');

        DB::table($table)->where('user_id', $member->getKey())->delete();
    }

    private function forgetPasswordTokens(User $member): void
    {
        /** @var string $table */
        $table = config('auth.passwords.users.table', 'password_reset_tokens');

        DB::table($table)->where('email', $member->email)->delete();
    }

    /**
     * @return array{name: string, email: string, roles: list<string>, deactivated_at: string|null}
     */
    private function snapshot(User $member): array
    {
        return [
            'name' => $member->name,
            'email' => $member->email,
            'roles' => $this->roles->namesOf($member),
            'deactivated_at' => $member->deactivated_at?->toIso8601String(),
        ];
    }
}
