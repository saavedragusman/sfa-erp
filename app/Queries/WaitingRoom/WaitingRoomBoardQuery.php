<?php

declare(strict_types=1);

namespace App\Queries\WaitingRoom;

use App\Enums\ServiceCategory;
use App\Enums\WaitingRoomStatus;
use App\Models\WaitingRoomEntry;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Queries backing the reception waiting-room board (screen 05, BR-20).
 */
final class WaitingRoomBoardQuery
{
    /**
     * @return Collection<int, WaitingRoomEntry>
     */
    public function activeEntries(?int $doctorId = null, ?ServiceCategory $category = null): Collection
    {
        return $this->applyFilters(
            WaitingRoomEntry::query()
                ->with(['patient.owner', 'service', 'doctor'])
                ->whereIn('status', [
                    WaitingRoomStatus::Waiting->value,
                    WaitingRoomStatus::InConsultation->value,
                ]),
            $doctorId,
            $category,
        )
            ->orderByDesc('priority')
            ->orderBy('checked_in_at')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return Collection<int, WaitingRoomEntry>
     */
    public function completedToday(string $timezone, ?int $doctorId = null, ?ServiceCategory $category = null): Collection
    {
        $today = CarbonImmutable::now($timezone);
        $startUtc = $today->startOfDay()->utc();
        $endUtc = $today->endOfDay()->utc();

        return $this->applyFilters(
            WaitingRoomEntry::query()
                ->with(['patient.owner', 'service', 'doctor'])
                ->where('status', WaitingRoomStatus::Completed->value)
                ->whereBetween('completed_at', [$startUtc, $endUtc]),
            $doctorId,
            $category,
        )
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->limit(50)
            ->get();
    }

    /**
     * @return array{total: int, by_doctor: array<int, int>, grooming: int, open_urgencies: int}
     */
    public function activeCountsByAssignee(): array
    {
        $rows = WaitingRoomEntry::query()
            ->selectRaw('doctor_id, groomer_name IS NOT NULL AS is_grooming, (doctor_id IS NULL AND groomer_name IS NULL AND priority = 3) AS is_open_urgency, count(*) AS total')
            ->whereIn('status', [
                WaitingRoomStatus::Waiting->value,
                WaitingRoomStatus::InConsultation->value,
            ])
            ->groupByRaw('doctor_id, (groomer_name IS NOT NULL), (doctor_id IS NULL AND groomer_name IS NULL AND priority = 3)')
            ->get();

        $total = 0;
        $byDoctor = [];
        $grooming = 0;
        $openUrgencies = 0;

        foreach ($rows as $row) {
            $count = (int) $row->getAttribute('total');
            $doctorId = $row->getAttribute('doctor_id');
            $isGrooming = (bool) $row->getAttribute('is_grooming');
            $isOpenUrgency = (bool) $row->getAttribute('is_open_urgency');

            $total += $count;

            if ($doctorId !== null) {
                $id = (int) $doctorId;
                $byDoctor[$id] = ($byDoctor[$id] ?? 0) + $count;
            } elseif ($isGrooming) {
                $grooming += $count;
            } elseif ($isOpenUrgency) {
                $openUrgencies += $count;
            }
        }

        return [
            'total' => $total,
            'by_doctor' => $byDoctor,
            'grooming' => $grooming,
            'open_urgencies' => $openUrgencies,
        ];
    }

    /**
     * @param  Builder<WaitingRoomEntry>  $query
     * @return Builder<WaitingRoomEntry>
     */
    private function applyFilters(Builder $query, ?int $doctorId, ?ServiceCategory $category): Builder
    {
        if ($doctorId !== null) {
            $query->where('doctor_id', $doctorId);
        }

        if ($category !== null) {
            $query->whereHas('service', fn (Builder $service) => $service->where('category', $category->value));
        }

        return $query;
    }
}
