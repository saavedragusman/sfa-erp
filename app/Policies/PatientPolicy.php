<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Owner;
use App\Models\Patient;
use App\Models\User;

/**
 * BR-03 and BR-09: the staff reads and writes patients through the directory permissions, while an
 * owner only ever sees the patients of its own file. Ownership is resolved with a query against the
 * owner row, never with a role check and never by lazy loading a relation inside the policy.
 *
 * Every standard ability is declared explicitly because Filament allows whatever a policy omits, and a
 * patient is never deleted: the clinical history and the audit trail point at that row forever.
 */
final class PatientPolicy
{
    public function viewAny(User $actor): bool
    {
        return $this->canView($actor);
    }

    public function view(User $actor, Patient $patient): bool
    {
        if ($this->canView($actor)) {
            return true;
        }

        return Owner::query()
            ->whereKey($patient->owner_id)
            ->where('user_id', $actor->getKey())
            ->exists();
    }

    public function create(User $actor): bool
    {
        return $actor->checkPermissionTo(Permission::PatientsCreate->value);
    }

    public function update(User $actor, Patient $patient): bool
    {
        return $actor->checkPermissionTo(Permission::PatientsUpdate->value);
    }

    public function delete(User $actor, Patient $patient): bool
    {
        return false;
    }

    public function deleteAny(User $actor): bool
    {
        return false;
    }

    public function restore(User $actor, Patient $patient): bool
    {
        return false;
    }

    public function forceDelete(User $actor, Patient $patient): bool
    {
        return false;
    }

    private function canView(User $actor): bool
    {
        return $actor->checkPermissionTo(Permission::PatientsView->value);
    }
}
