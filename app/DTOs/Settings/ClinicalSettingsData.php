<?php

declare(strict_types=1);

namespace App\DTOs\Settings;

final readonly class ClinicalSettingsData
{
    public function __construct(
        public bool $doctorPatientIsolation,
    ) {}

    /**
     * @param  array<string, mixed>  $state
     */
    public static function fromForm(array $state): self
    {
        return new self(
            doctorPatientIsolation: (bool) ($state['doctor_patient_isolation'] ?? false),
        );
    }
}
