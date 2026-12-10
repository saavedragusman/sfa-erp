<?php

declare(strict_types=1);

namespace App\Queries\Catalog;

use App\Enums\ServiceCategory;
use App\Models\Service;
use Illuminate\Database\Eloquent\Builder;

/**
 * Active services available for new appointments and waiting-room entries (BR-63). Archived services
 * disappear from the selector but keep their row for history.
 *
 * Order: category, then name, both ascending (see the `005-waiting-room` selector).
 */
final class ActiveServicesQuery
{
    /**
     * @return Builder<Service>
     */
    public function builder(?ServiceCategory $category = null): Builder
    {
        $query = Service::query();

        if ($category !== null) {
            $query->where('category', $category->value);
        }

        return $query
            ->orderBy('category')
            ->orderBy('name');
    }
}
