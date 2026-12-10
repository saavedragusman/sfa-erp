<?php

declare(strict_types=1);

namespace App\DTOs\Directory;

use App\Enums\PatientSex;
use App\Enums\PatientSpecies;
use Carbon\CarbonImmutable;

/**
 * Validated patient form state bound to its owner (BR-09). Every patient write goes through it, so the
 * owner is always explicit and never inferred from the request.
 */
final readonly class PatientData
{
    public function __construct(
        public int $ownerId,
        public string $name,
        public PatientSpecies $species,
        public ?string $breed = null,
        public PatientSex $sex = PatientSex::Unknown,
        public ?CarbonImmutable $birthdate = null,
        public ?string $color = null,
        public ?string $microchip = null,
        public ?string $notes = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data  Validated patient form state.
     */
    public static function fromForm(array $data, int $ownerId): self
    {
        return NewPatientData::fromForm($data)->toPatientData($ownerId);
    }
}
