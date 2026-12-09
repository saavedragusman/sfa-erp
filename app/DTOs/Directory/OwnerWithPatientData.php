<?php

declare(strict_types=1);

namespace App\DTOs\Directory;

/**
 * Form state of the quick registration (BR-07): the tutor and its patient typed in one step, so the
 * Action can persist both inside a single transaction.
 */
final readonly class OwnerWithPatientData
{
    public function __construct(
        public OwnerData $owner,
        public NewPatientData $patient,
    ) {}

    /**
     * The quick registration form is flat: tutor fields and patient fields share one state, and each
     * DTO reads only the keys it knows.
     *
     * @param  array<string, mixed>  $data  Validated quick registration form state.
     */
    public static function fromForm(array $data): self
    {
        return new self(
            owner: OwnerData::fromForm($data),
            patient: NewPatientData::fromForm($data),
        );
    }
}
