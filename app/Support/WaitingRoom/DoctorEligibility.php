<?php

declare(strict_types=1);

namespace App\Support\WaitingRoom;

use App\Enums\RoleName;
use App\Models\User;

/**
 * Resolves doctor eligibility for waiting room assignments (BR-19, BR-22, BR-61) without using
 * role-check helpers (CONSTITUTION.md §4). F2a will extend this with an active doctor profile check.
 */
final class DoctorEligibility
{
    public function isActiveDoctor(User $user): bool
    {
        if (! $user->isActive()) {
            return false;
        }

        if ($user->relationLoaded('roles')) {
            return $user->roles->contains('name', RoleName::Doctor->value);
        }

        return $user->roles()
            ->where('name', RoleName::Doctor->value)
            ->exists();
    }
}
