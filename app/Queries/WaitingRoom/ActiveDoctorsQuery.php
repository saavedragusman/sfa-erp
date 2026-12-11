<?php

declare(strict_types=1);

namespace App\Queries\WaitingRoom;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Active doctors eligible to receive waiting room assignments (BR-19, BR-61).
 */
final class ActiveDoctorsQuery
{
    /**
     * @return Builder<User>
     */
    public function builder(): Builder
    {
        return User::query()
            ->whereNull('deactivated_at')
            ->whereHas('roles', fn (Builder $roles) => $roles->where('name', RoleName::Doctor->value))
            ->orderBy('name');
    }
}
