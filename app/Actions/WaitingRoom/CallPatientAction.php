<?php

declare(strict_types=1);

namespace App\Actions\WaitingRoom;

use App\Enums\ServiceCategory;
use App\Enums\WaitingRoomPriority;
use App\Enums\WaitingRoomStatus;
use App\Exceptions\Domain\DoctorBusyException;
use App\Exceptions\Domain\InvalidStateTransitionException;
use App\Models\User;
use App\Models\WaitingRoomEntry;
use App\Support\WaitingRoom\DoctorEligibility;
use App\Support\WaitingRoom\WaitingRoomConflict;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Moves a waiting clinical entry to `in_consultation` atomically (BR-21, BR-22, DEC-19).
 * Claims unassigned open urgencies for the calling doctor under `FOR UPDATE` + partial UNIQUE.
 */
final class CallPatientAction
{
    private const SQLSTATE_SERIALIZATION_FAILURE = '40001';

    public function __construct(
        private readonly DoctorEligibility $eligibility,
        private readonly WaitingRoomConflict $conflict,
    ) {}

    public function execute(User $actor, WaitingRoomEntry $entry): WaitingRoomEntry
    {
        Gate::forUser($actor)->authorize('call', $entry);

        if (! $actor->isActive()) {
            throw new AuthorizationException('Deactivated staff cannot call patients.');
        }

        try {
            return $this->attemptCall($actor, $entry);
        } catch (QueryException $exception) {
            if (! $this->isSerializationFailure($exception)) {
                throw $this->conflict->translate($exception, doctorId: $actor->getKey());
            }
        }

        try {
            return $this->attemptCall($actor, $entry);
        } catch (QueryException $exception) {
            throw $this->conflict->translate($exception, doctorId: $actor->getKey());
        }
    }

    private function isSerializationFailure(QueryException $exception): bool
    {
        return (string) ($exception->errorInfo[0] ?? $exception->getCode()) === self::SQLSTATE_SERIALIZATION_FAILURE;
    }

    private function attemptCall(User $actor, WaitingRoomEntry $entry): WaitingRoomEntry
    {
        return DB::transaction(function () use ($actor, $entry): WaitingRoomEntry {
            /** @var WaitingRoomEntry $locked */
            $locked = WaitingRoomEntry::query()
                ->with('service')
                ->whereKey($entry->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== WaitingRoomStatus::Waiting) {
                if ($locked->doctor_id !== null && $locked->doctor_id !== $actor->getKey()) {
                    throw new AuthorizationException('Another doctor has already claimed or holds this entry.');
                }

                throw InvalidStateTransitionException::between($locked->status, WaitingRoomStatus::InConsultation);
            }

            if ($locked->doctor_id !== null) {
                if ($locked->doctor_id !== $actor->getKey()) {
                    throw new AuthorizationException('Only the assigned doctor can call this patient.');
                }
            } else {
                $canClaimOpenUrgency = $locked->priority === WaitingRoomPriority::Urgent
                    && $locked->service->category === ServiceCategory::Clinical
                    && $this->eligibility->isActiveDoctor($actor);

                if (! $canClaimOpenUrgency) {
                    throw new AuthorizationException('Only an active doctor can claim an open urgency.');
                }

                $locked->doctor_id = $actor->getKey();
            }

            $doctorAlreadyBusy = WaitingRoomEntry::query()
                ->where('doctor_id', $actor->getKey())
                ->where('status', WaitingRoomStatus::InConsultation->value)
                ->exists();

            if ($doctorAlreadyBusy) {
                throw DoctorBusyException::forDoctor($actor->getKey());
            }

            $locked->status = WaitingRoomStatus::InConsultation;
            $locked->called_at = CarbonImmutable::now();
            $locked->save();

            return $locked;
        });
    }
}
