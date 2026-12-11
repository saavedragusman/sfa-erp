<?php

declare(strict_types=1);

namespace App\Actions\Settings;

use App\DTOs\Settings\ClinicalSettingsData;
use App\Models\User;
use App\Settings\ClinicalSettings;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Throwable;

/**
 * Updates ClinicalSettings under settings.manage and records transactional audit history (BR-04, BR-57, BR-62).
 */
final class UpdateClinicalSettingsAction
{
    public function __construct(
        private readonly ClinicalSettings $settings,
        private readonly AuditLogger $audit,
    ) {}

    public function execute(User $actor, ClinicalSettingsData $data): ClinicalSettings
    {
        Gate::forUser($actor)->authorize('manage', ClinicalSettings::class);

        $before = $this->settings->toArray();

        try {
            return DB::transaction(function () use ($actor, $data, $before): ClinicalSettings {
                $this->settings->doctor_patient_isolation = $data->doctorPatientIsolation;
                $this->settings->save();

                $this->audit->recordSingleton(
                    $actor,
                    'settings.updated',
                    'clinical_settings',
                    $before,
                    $this->settings->toArray(),
                );

                return $this->settings;
            });
        } catch (Throwable $exception) {
            // Keep the in-memory settings singleton aligned with the rolled-back database row.
            $this->settings->fill($before);

            throw $exception;
        }
    }
}
