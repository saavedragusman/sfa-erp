<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\WaitingRoomPriority;
use App\Enums\WaitingRoomStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Waiting room entry (BR-18 to BR-22, BR-04).
 *
 * @property int $id
 * @property int $patient_id
 * @property int $service_id
 * @property int|null $doctor_id
 * @property string|null $groomer_name
 * @property int $checked_in_by
 * @property WaitingRoomPriority $priority
 * @property WaitingRoomStatus $status
 * @property string|null $notes
 * @property CarbonImmutable $checked_in_at
 * @property CarbonImmutable|null $called_at
 * @property CarbonImmutable|null $completed_at
 * @property CarbonImmutable|null $cancelled_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Patient $patient
 * @property-read Service $service
 * @property-read User|null $doctor
 * @property-read User $checkedInBy
 */
#[Fillable([
    'patient_id',
    'service_id',
    'doctor_id',
    'groomer_name',
    'checked_in_by',
    'priority',
    'status',
    'notes',
    'checked_in_at',
    'called_at',
    'completed_at',
    'cancelled_at',
])]
class WaitingRoomEntry extends Model
{
    /**
     * @return BelongsTo<Patient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function checkedInBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'priority' => WaitingRoomPriority::class,
            'status' => WaitingRoomStatus::class,
            'checked_in_at' => 'immutable_datetime',
            'called_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
        ];
    }
}
