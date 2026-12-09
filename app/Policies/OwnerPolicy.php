<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Owner;
use App\Models\User;

/**
 * BR-06: reading the directory needs `owners.view`; creating and editing an owner need
 * `owners.create` and `owners.update`.
 *
 * Every standard ability is declared explicitly because Filament allows whatever a policy omits,
 * and an owner is never deleted: the patients and the audit trail point at that row forever.
 */
final class OwnerPolicy
{
    public function viewAny(User $actor): bool
    {
        return $this->can($actor, Permission::OwnersView);
    }

    public function view(User $actor, Owner $owner): bool
    {
        return $this->can($actor, Permission::OwnersView);
    }

    public function create(User $actor): bool
    {
        return $this->can($actor, Permission::OwnersCreate);
    }

    public function update(User $actor, Owner $owner): bool
    {
        return $this->can($actor, Permission::OwnersUpdate);
    }

    public function delete(User $actor, Owner $owner): bool
    {
        return false;
    }

    public function deleteAny(User $actor): bool
    {
        return false;
    }

    public function restore(User $actor, Owner $owner): bool
    {
        return false;
    }

    public function forceDelete(User $actor, Owner $owner): bool
    {
        return false;
    }

    private function can(User $actor, Permission $permission): bool
    {
        return $actor->checkPermissionTo($permission->value);
    }
}
