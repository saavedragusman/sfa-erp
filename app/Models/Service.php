<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ServiceCategory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Catalog service (BR-63). Deactivation is a soft delete, never a physical delete, so the appointments
 * and waiting-room entries of `005-waiting-room` keep a valid `service_id` forever.
 *
 * `price_usd` is an exact decimal string with two decimals, never a float.
 *
 * @property int $id
 * @property string $name
 * @property ServiceCategory $category
 * @property string $price_usd
 * @property int $duration_minutes
 * @property string|null $description
 * @property Carbon|null $deleted_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'category', 'price_usd', 'duration_minutes', 'description'])]
class Service extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'category' => ServiceCategory::class,
            'price_usd' => 'decimal:2',
            'duration_minutes' => 'integer',
        ];
    }
}
