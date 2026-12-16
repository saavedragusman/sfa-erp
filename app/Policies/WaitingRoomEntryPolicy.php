<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\ServiceCategory;
use App\Enums\WaitingRoomPriority;
use App\Enums\WaitingRoomStatus;
use App\Models\Service;
use App\Models\User;
use App\Models\WaitingRoomEntry;
use App\Support\WaitingRoom\DoctorEligibility;

/**
 * BR-18 to BR-22: every standard Filament ability is declared explicitly alongside domain abilities
 * (`call`, `reassign`, `transition`). Waiting room entries are never deleted; they transition to
 * `cancelled` or `no_show`.
 */
final class WaitingRoomEntryPolicy
{
    public function __construct(
        private readonly DoctorEligibility $eligibility,
    ) {}

    public function viewAny(User $actor): bool
    {
        return $actor->checkPermissionTo(Permission::WaitingRoomView->value);
    }

    public function view(User $actor, WaitingRoomEntry $entry): bool
    {
        if ($actor->checkPermissionTo(Permission::WaitingRoomViewAll->value)) {
            return true;
        }

        if (! $actor->checkPermissionTo(Permission::WaitingRoomView->value)) {
            return false;
        }

        if ($entry->doctor_id === $actor->getKey()) {
            return true;
        }

        return $entry->doctor_id === null
            && $entry->priority === WaitingRoomPriority::Urgent
            && $this->eligibility->isActiveDoctor($actor);
    }

    public function create(User $actor): bool
    {
        return $actor->checkPermissionTo(Permission::WaitingRoomCheckIn->value);
    }

    public function update(User $actor, WaitingRoomEntry $entry): bool
    {
        return false;
    }

    public function delete(User $actor, WaitingRoomEntry $entry): bool
    {
        return false;
    }

    public function deleteAny(User $actor): bool
    {
        return false;
    }

    public function restore(User $actor, WaitingRoomEntry $entry): bool
    {
        return false;
    }

    public function forceDelete(User $actor, WaitingRoomEntry $entry): bool
    {
        return false;
    }

    public function call(User $actor, WaitingRoomEntry $entry): bool
    {
        if (! $actor->isActive() || ! $actor->checkPermissionTo(Permission::WaitingRoomCall->value)) {
            return false;
        }

        if ($entry->doctor_id !== null) {
            return $entry->doctor_id === $actor->getKey();
        }

        return $entry->priority === WaitingRoomPriority::Urgent
            && $this->serviceCategory($entry) === ServiceCategory::Clinical
            && $this->eligibility->isActiveDoctor($actor);
    }

    public function reassign(User $actor, WaitingRoomEntry $entry): bool
    {
        if (! $actor->isActive() || ! $actor->checkPermissionTo(Permission::WaitingRoomReassign->value)) {
            return false;
        }

        if ($actor->checkPermissionTo(Permission::WaitingRoomViewAll->value)) {
            return true;
        }

        return $entry->doctor_id === $actor->getKey();
    }

    public function transition(User $actor, WaitingRoomEntry $entry, WaitingRoomStatus $target): bool
    {
        if (! $actor->isActive()) {
            return false;
        }

        return match ($target) {
            WaitingRoomStatus::InConsultation => $this->canStartConsultation($actor, $entry),
            WaitingRoomStatus::Completed => $this->canComplete($actor, $entry),
            WaitingRoomStatus::Cancelled, WaitingRoomStatus::NoShow => $actor->checkPermissionTo(Permission::WaitingRoomManage->value),
            WaitingRoomStatus::Waiting => $actor->checkPermissionTo(Permission::WaitingRoomManage->value)
                || ($actor->checkPermissionTo(Permission::WaitingRoomCall->value) && $entry->doctor_id === $actor->getKey()),
        };
    }

    private function canStartConsultation(User $actor, WaitingRoomEntry $entry): bool
    {
        if ($entry->doctor_id !== null || $this->serviceCategory($entry) === ServiceCategory::Clinical) {
            return $this->call($actor, $entry);
        }

        return $actor->checkPermissionTo(Permission::WaitingRoomManage->value);
    }

    private function canComplete(User $actor, WaitingRoomEntry $entry): bool
    {
        if ($entry->doctor_id !== null) {
            return $actor->checkPermissionTo(Permission::WaitingRoomCall->value)
                && $entry->doctor_id === $actor->getKey();
        }

        return $actor->checkPermissionTo(Permission::WaitingRoomManage->value);
    }

    private function serviceCategory(WaitingRoomEntry $entry): ?ServiceCategory
    {
        if ($entry->relationLoaded('service')) {
            return $entry->service->category;
        }

        /** @var Service|null $service */
        $service = Service::query()->withTrashed()->find($entry->service_id);

        return $service?->category;
    }
}
