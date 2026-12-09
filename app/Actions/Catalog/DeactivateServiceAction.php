<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * BR-63: archiving a service is a soft delete, so its history survives. Never `forceDelete()`.
 */
final class DeactivateServiceAction
{
    public function execute(User $actor, Service $service): Service
    {
        Gate::forUser($actor)->authorize('delete', $service);

        $service->delete();

        return $service;
    }
}
