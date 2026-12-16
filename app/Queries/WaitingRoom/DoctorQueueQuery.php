<?php

declare(strict_types=1);

namespace App\Queries\WaitingRoom;

use App\Enums\ServiceCategory;
use App\Enums\WaitingRoomPriority;
use App\Enums\WaitingRoomStatus;
use App\Models\User;
use App\Models\WaitingRoomEntry;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Deterministic waiting queue for a doctor (BR-20, BR-22, DEC-19).
 */
final class DoctorQueueQuery
{
    /**
     * @return Builder<WaitingRoomEntry>
     */
    public function waitingFor(User $doctor, bool $includeOpenUrgencies = false): Builder
    {
        $query = WaitingRoomEntry::query()
            ->with(['patient.owner', 'service', 'doctor'])
            ->where('status', WaitingRoomStatus::Waiting->value);

        if ($includeOpenUrgencies) {
            $query->where(function (Builder $sub) use ($doctor): void {
                $sub->where('doctor_id', $doctor->getKey())
                    ->orWhere(function (Builder $open): void {
                        $open->whereNull('doctor_id')
                            ->where('priority', WaitingRoomPriority::Urgent->value)
                            ->whereHas('service', fn (Builder $service) => $service->where('category', ServiceCategory::Clinical->value));
                    });
            });
        } else {
            $query->where('doctor_id', $doctor->getKey());
        }

        return $query
            ->orderByDesc('priority')
            ->orderBy('checked_in_at')
            ->orderBy('id');
    }

    public function currentInConsultationFor(User $doctor): ?WaitingRoomEntry
    {
        return WaitingRoomEntry::query()
            ->with(['patient.owner', 'service', 'doctor'])
            ->where('doctor_id', $doctor->getKey())
            ->where('status', WaitingRoomStatus::InConsultation->value)
            ->first();
    }

    public function completedTodayCountFor(User $doctor, string $timezone): int
    {
        $today = CarbonImmutable::now($timezone);
        $startUtc = $today->startOfDay()->utc();
        $endUtc = $today->endOfDay()->utc();

        return WaitingRoomEntry::query()
            ->where('doctor_id', $doctor->getKey())
            ->where('status', WaitingRoomStatus::Completed->value)
            ->whereBetween('completed_at', [$startUtc, $endUtc])
            ->count();
    }
}
