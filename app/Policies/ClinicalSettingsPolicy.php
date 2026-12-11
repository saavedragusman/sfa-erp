<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;

/**
 * BR-62: updating ClinicalSettings requires settings.manage.
 */
final class ClinicalSettingsPolicy
{
    public function manage(User $actor): bool
    {
        return $actor->checkPermissionTo(Permission::SettingsManage->value);
    }
}
