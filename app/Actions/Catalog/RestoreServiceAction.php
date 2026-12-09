<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * BR-63: a previously archived service can be restored without losing its identity.
 */
final class RestoreServiceAction
{
    public function execute(User $actor, Service $service): Service
    {
        Gate::forUser($actor)->authorize('restore', $service);

        $service->restore();

        return $service;
    }
}
