<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Service;
use App\Models\User;

/**
 * BR-63: only the catalog managers (`admin` and `manager`) create, edit, archive or restore services.
 * Every standard ability is declared explicitly because Filament allows whatever a policy omits, and
 * services are never destroyed physically: history must keep its `service_id`.
 */
final class ServicePolicy
{
    public function viewAny(User $actor): bool
    {
        return $this->managesCatalog($actor);
    }

    public function view(User $actor, Service $service): bool
    {
        return $this->managesCatalog($actor);
    }

    public function create(User $actor): bool
    {
        return $this->managesCatalog($actor);
    }

    public function update(User $actor, Service $service): bool
    {
        return $this->managesCatalog($actor);
    }

    public function delete(User $actor, Service $service): bool
    {
        return $this->managesCatalog($actor);
    }

    public function deleteAny(User $actor): bool
    {
        return false;
    }

    public function restore(User $actor, Service $service): bool
    {
        return $this->managesCatalog($actor);
    }

    public function forceDelete(User $actor, Service $service): bool
    {
        return false;
    }

    private function managesCatalog(User $actor): bool
    {
        return $actor->checkPermissionTo(Permission::CatalogManage->value);
    }
}
