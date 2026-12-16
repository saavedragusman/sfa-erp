<?php

declare(strict_types=1);

namespace App\Actions\WaitingRoom;

use App\DTOs\WaitingRoom\ReassignWaitingEntryData;
use App\Enums\ServiceCategory;
use App\Enums\WaitingRoomStatus;
use App\Exceptions\Domain\InvalidStateTransitionException;
use App\Models\User;
use App\Models\WaitingRoomEntry;
use App\Support\WaitingRoom\DoctorEligibility;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Reassigns a waiting entry to another active doctor (BR-22, BR-61).
 */
final class ReassignWaitingEntryAction
{
    public function __construct(
        private readonly DoctorEligibility $eligibility,
    ) {}

    public function execute(User $actor, WaitingRoomEntry $entry, ReassignWaitingEntryData $data): WaitingRoomEntry
    {
        Gate::forUser($actor)->authorize('reassign', $entry);

        return DB::transaction(function () use ($entry, $data): WaitingRoomEntry {
            /** @var WaitingRoomEntry $locked */
            $locked = WaitingRoomEntry::query()
                ->with('service')
                ->whereKey($entry->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== WaitingRoomStatus::Waiting) {
                throw InvalidStateTransitionException::notWaitingForReassignment($locked->status);
            }

            if ($locked->service->category === ServiceCategory::Grooming) {
                throw ValidationException::withMessages([
                    'doctor_id' => 'Las entradas de peluquería no se reasignan a un médico.',
                ]);
            }

            // Validate target doctor inside the transaction under row lock to prevent BR-61 TOCTOU.
            $targetDoctor = User::query()->with('roles')->whereKey($data->doctorId)->lockForUpdate()->first();

            if (! $targetDoctor instanceof User || ! $this->eligibility->isActiveDoctor($targetDoctor)) {
                throw ValidationException::withMessages([
                    'doctor_id' => 'El médico seleccionado no está activo o no tiene perfil médico.',
                ]);
            }

            $locked->doctor_id = $targetDoctor->getKey();
            $locked->save();

            return $locked;
        });
    }
}
