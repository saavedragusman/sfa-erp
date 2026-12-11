<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PatientSex;
use App\Enums\PatientSpecies;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Patient of an owner (BR-09). The owner is mandatory (`owner_id` NOT NULL) and the database restricts
 * deleting that owner, so the clinical history never loses its tutor.
 *
 * The microchip is optional, but when it exists it is exactly fifteen numeric digits and unique. The
 * birthdate is never in the future and is read as an immutable date, because it is a calendar day and
 * not an instant.
 *
 * @property int $id
 * @property int $owner_id
 * @property string $name
 * @property PatientSpecies $species
 * @property string|null $breed
 * @property PatientSex $sex
 * @property CarbonImmutable|null $birthdate
 * @property string|null $color
 * @property string|null $microchip
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Owner $owner
 */
#[Fillable(['owner_id', 'name', 'species', 'breed', 'sex', 'birthdate', 'color', 'microchip', 'notes'])]
class Patient extends Model
{
    /**
     * @return BelongsTo<Owner, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    /**
     * @return HasMany<WaitingRoomEntry, $this>
     */
    public function waitingRoomEntries(): HasMany
    {
        return $this->hasMany(WaitingRoomEntry::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'species' => PatientSpecies::class,
            'sex' => PatientSex::class,
            'birthdate' => 'immutable_date',
        ];
    }
}
