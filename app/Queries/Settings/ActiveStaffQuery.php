<?php

declare(strict_types=1);

namespace App\Queries\Settings;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Staff that may receive new assignments (BR-61). A deactivated member keeps their history but never
 * appears in a responsible-person selector.
 */
final class ActiveStaffQuery
{
    /**
     * @return Builder<User>
     */
    public function builder(): Builder
    {
        return User::query()
            ->with('roles')
            ->whereNull('deactivated_at')
            ->whereHas('roles', fn (Builder $roles) => $roles->whereIn('name', RoleName::staffValues()))
            ->orderBy('name');
    }
}
