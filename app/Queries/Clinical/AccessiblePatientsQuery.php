<?php

declare(strict_types=1);

namespace App\Queries\Clinical;

use App\Enums\Permission;
use App\Enums\WaitingRoomStatus;
use App\Models\Patient;
use App\Models\User;
use App\Settings\ClinicalSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as BaseBuilder;

/**
 * BR-04 (incremental F1 — waiting room): enforces `ClinicalSettings::$doctor_patient_isolation`.
 * Users holding `patients.view_all` see every patient; users holding `patients.view` without
 * `patients.view_all` see only patients linked via `waiting_room_entries` (`waiting`,
 * `in_consultation`, `completed`) when isolation is enabled. F2a and F3 will union appointments
 * and consultations here.
 */
final class AccessiblePatientsQuery
{
    public function __construct(
        private readonly ClinicalSettings $clinicalSettings,
    ) {}

    /**
     * @return Builder<Patient>
     */
    public function forUser(User $actor): Builder
    {
        $query = Patient::query()->with('owner');

        if (! $actor->checkPermissionTo(Permission::PatientsView->value)) {
            return $query->whereHas('owner', fn (Builder $owner) => $owner->where('user_id', $actor->getKey()));
        }

        if ($actor->checkPermissionTo(Permission::PatientsViewAll->value) || ! $this->clinicalSettings->doctor_patient_isolation) {
            return $query;
        }

        return $query->whereExists(function (BaseBuilder $sub) use ($actor): void {
            $sub->selectRaw('1')
                ->from('waiting_room_entries')
                ->whereColumn('waiting_room_entries.patient_id', 'patients.id')
                ->where('waiting_room_entries.doctor_id', $actor->getKey())
                ->whereIn('waiting_room_entries.status', self::grantingStatuses());
        });
    }

    /**
     * @return list<string>
     */
    public static function grantingStatuses(): array
    {
        return [
            WaitingRoomStatus::Waiting->value,
            WaitingRoomStatus::InConsultation->value,
            WaitingRoomStatus::Completed->value,
        ];
    }
}
