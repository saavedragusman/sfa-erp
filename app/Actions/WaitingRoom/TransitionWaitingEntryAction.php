<?php

declare(strict_types=1);

namespace App\Actions\WaitingRoom;

use App\DTOs\WaitingRoom\TransitionWaitingEntryData;
use App\Enums\ServiceCategory;
use App\Enums\WaitingRoomStatus;
use App\Exceptions\Domain\InvalidStateTransitionException;
use App\Models\Service;
use App\Models\User;
use App\Models\WaitingRoomEntry;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Enforces valid waiting room status transitions (BR-21) and delegates clinical calls to
 * `CallPatientAction` so BR-22 busy-doctor invariants can never be bypassed.
 */
final class TransitionWaitingEntryAction
{
    public function __construct(
        private readonly CallPatientAction $callPatient,
    ) {}

    public function execute(User $actor, WaitingRoomEntry $entry, TransitionWaitingEntryData $data): WaitingRoomEntry
    {
        Gate::forUser($actor)->authorize('transition', [$entry, $data->targetStatus]);

        $service = $entry->relationLoaded('service')
            ? $entry->service
            : Service::query()->withTrashed()->findOrFail($entry->service_id);

        if (
            $data->targetStatus === WaitingRoomStatus::InConsultation
            && ($entry->doctor_id !== null || $service->category === ServiceCategory::Clinical)
        ) {
            return $this->callPatient->execute($actor, $entry);
        }

        return DB::transaction(function () use ($actor, $entry, $data): WaitingRoomEntry {
            /** @var WaitingRoomEntry $locked */
            $locked = WaitingRoomEntry::query()
                ->with('service')
                ->whereKey($entry->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $data->targetStatus === WaitingRoomStatus::InConsultation
                && ($locked->doctor_id !== null || $locked->service->category === ServiceCategory::Clinical)
            ) {
                return $this->callPatient->execute($actor, $locked);
            }

            if (! $locked->status->canTransitionTo($data->targetStatus)) {
                throw InvalidStateTransitionException::between($locked->status, $data->targetStatus);
            }

            $now = CarbonImmutable::now();

            match ($data->targetStatus) {
                WaitingRoomStatus::InConsultation => $locked->called_at = $now,
                WaitingRoomStatus::Completed => $locked->completed_at = $now,
                WaitingRoomStatus::Cancelled, WaitingRoomStatus::NoShow => $locked->cancelled_at = $now,
                WaitingRoomStatus::Waiting => null,
            };

            $locked->status = $data->targetStatus;
            $locked->save();

            return $locked;
        });
    }
}
