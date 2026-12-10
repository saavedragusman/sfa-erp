<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;

/**
 * Staff management abilities. They only ask for permissions, never for roles.
 * Every standard ability is declared explicitly because Filament allows whatever a policy omits.
 */
final class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $this->viewAnyStaff($actor);
    }

    public function view(User $actor, User $member): bool
    {
        return $actor->checkPermissionTo(Permission::StaffManage->value);
    }

    public function create(User $actor): bool
    {
        return $this->createStaff($actor);
    }

    public function update(User $actor, User $member): bool
    {
        return $this->updateStaff($actor, $member);
    }

    public function delete(User $actor, User $member): bool
    {
        return false;
    }

    public function deleteAny(User $actor): bool
    {
        return false;
    }

    public function restore(User $actor, User $member): bool
    {
        return false;
    }

    public function forceDelete(User $actor, User $member): bool
    {
        return false;
    }

    public function viewAnyStaff(User $actor): bool
    {
        return $actor->checkPermissionTo(Permission::StaffManage->value);
    }

    public function createStaff(User $actor): bool
    {
        return $actor->checkPermissionTo(Permission::StaffManage->value);
    }

    public function updateStaff(User $actor, User $member): bool
    {
        return $actor->checkPermissionTo(Permission::StaffManage->value);
    }

    /**
     * BR-61: deactivation is staff management; removing an admin additionally needs staff.manage_admins.
     */
    public function deactivateStaff(User $actor, User $member): bool
    {
        return $actor->checkPermissionTo(Permission::StaffManage->value);
    }

    public function assignAdminRole(User $actor): bool
    {
        return $actor->checkPermissionTo(Permission::StaffManageAdmins->value);
    }
}
