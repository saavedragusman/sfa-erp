<?php

declare(strict_types=1);

namespace App\Support\Auth;

use App\Models\User;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Blocks credentials of a deactivated staff member (BR-61). It denies at the provider so the Filament
 * login, `Auth::attempt()` and any future surface share the same rule instead of each remembering it.
 */
final class ActiveEloquentUserProvider extends EloquentUserProvider
{
    /**
     * @param  array<string, mixed>  $credentials
     */
    public function validateCredentials(Authenticatable $user, array $credentials): bool
    {
        if ($user instanceof User && ! $user->isActive()) {
            return false;
        }

        return parent::validateCredentials($user, $credentials);
    }
}
