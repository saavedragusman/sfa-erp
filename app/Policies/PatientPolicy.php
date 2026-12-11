<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Owner;
use App\Models\Patient;
use App\Models\User;
use App\Models\WaitingRoomEntry;
use App\Queries\Clinical\AccessiblePatientsQuery;
use App\Settings\ClinicalSettings;

/**
 * BR-03, BR-04 and BR-09: staff holding `patients.view_all` always read patients, staff with
 * `patients.view` only respect `ClinicalSettings::$doctor_patient_isolation`, and owners see only
 * their own file. Ownership and isolation are resolved with targeted existence queries, never
 * role checks or lazy loading.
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
        if ($actor->checkPermissionTo(Permission::PatientsViewAll->value)) {
            return true;
        }

        if ($this->canView($actor)) {
            if (! app(ClinicalSettings::class)->doctor_patient_isolation) {
                return true;
            }

            return WaitingRoomEntry::query()
                ->where('patient_id', $patient->getKey())
                ->where('doctor_id', $actor->getKey())
                ->whereIn('status', AccessiblePatientsQuery::grantingStatuses())
                ->exists();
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
