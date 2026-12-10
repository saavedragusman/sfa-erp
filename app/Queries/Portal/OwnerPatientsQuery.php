<?php

declare(strict_types=1);

namespace App\Queries\Portal;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * BR-03: the patients of a tutor account, for the portal of F2b and for any screen that reads on behalf
 * of the owner. The filter lives in the query and in `PatientPolicy`, so a scope that forgets one of
 * them still cannot leak another owner's patient.
 */
final class OwnerPatientsQuery
{
    /**
     * @return Builder<Patient>
     */
    public function forUser(User $actor): Builder
    {
        return Patient::query()
            ->with('owner')
            ->whereHas('owner', fn (Builder $owners): Builder => $owners->where('user_id', $actor->getKey()))
            ->orderBy('name');
    }
}
